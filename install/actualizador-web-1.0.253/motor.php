<?php
declare(strict_types=1);

if (!defined('SGCE_ACTUALIZADOR_WEB')) {
    http_response_code(404);
    exit;
}

final class SgceWebActualizador
{
    public const DESTINO = '1.0.253';
    private const HUELLA = '81e0db02ad77cbd7c8639d4cd14b71a97a670a54d0e37240a5de3699dcaca2ef';
    private const CABECERA = '<?php http_response_code(404); exit; __halt_compiler();';
    private const CONEXION = 'config/Conexion.php';

    private string $Privado;
    private $Candado;
    private $Temporal;
    private ?ZipArchive $Zip = null;
    private array $Huellas = [];

    public function __construct(private string $Raiz)
    {
        $Documento = realpath($_SERVER['DOCUMENT_ROOT'] ?? $Raiz) ?: $Raiz;
        $Respaldos = defined('SGCE_BACKUP_DIR') ? realpath(SGCE_BACKUP_DIR) : false;
        if ($Respaldos === false || !is_writable($Respaldos)
            || $Respaldos === $Documento || str_starts_with($Respaldos, $Documento . '/')
            || $Respaldos === $Raiz || str_starts_with($Respaldos, $Raiz . '/')) {
            $Respaldos = $Raiz . '/storage/locks';
            if (is_link($Raiz . '/storage') || is_link($Respaldos) || !is_dir($Respaldos)) {
                throw new RuntimeException('No está disponible el almacenamiento protegido de SGCE.');
            }
        }
        $this->Privado = $Respaldos . '/sgce-actualizador-' . substr(hash('sha256', $Raiz), 0, 24);
        if (!is_dir($this->Privado) && !@mkdir($this->Privado, 0700) && !is_dir($this->Privado)) {
            throw new RuntimeException('No se pudo preparar el directorio de recuperación.');
        }
        if (is_link($this->Privado) || (fileperms($this->Privado) & 0077) !== 0 || !is_writable($this->Privado)
            || (function_exists('posix_geteuid') && fileowner($this->Privado) !== posix_geteuid())) {
            throw new RuntimeException('El directorio de recuperación debe ser privado y escribible por PHP.');
        }
        if (!is_file($this->Privado . '/.htaccess')) {
            $this->EscribirAtomico($this->Privado . '/.htaccess', "Require all denied\n", 0600);
        }
        $this->Candado = @fopen($this->Privado . '/candado', 'c');
        if (!$this->Candado || !flock($this->Candado, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Hay otra actualización en curso. Espera a que termine y vuelve a cargar la página.');
        }
    }

    public function __destruct()
    {
        if ($this->Zip !== null) { $this->Zip->close(); }
        if (is_resource($this->Temporal)) { fclose($this->Temporal); }
        if (is_resource($this->Candado)) { fclose($this->Candado); }
    }

    public function EstadoPendiente(): ?array
    {
        $Ruta = $this->Privado . '/estado.json';
        if (!is_file($Ruta)) { return null; }
        return json_decode((string)file_get_contents($Ruta), true, 32, JSON_THROW_ON_ERROR);
    }

    public function Preverificar(string $Origen): array
    {
        $this->AbrirPaquete();
        $Plan = [];
        foreach ($this->Huellas as $Ruta => $Huella) {
            $Destino = $this->RutaEnSitio($Ruta);
            $Actual = is_file($Destino) ? hash_file('sha256', $Destino) : null;
            if ($Actual === false) {
                throw new RuntimeException('PHP no pudo leer ' . $Ruta . '. Revisa los permisos.');
            }
            if ($Actual !== $Huella) {
                $Modo = $Actual === null ? 0644 : fileperms($Destino) & 0777;
                $Plan[$Ruta] = ['antes' => $Actual, 'despues' => $Huella, 'modo' => $Modo];
            }
        }
        if ($Plan && !isset($Plan[self::CONEXION])) {
            $Destino = $this->RutaEnSitio(self::CONEXION);
            $Plan[self::CONEXION] = [
                'antes' => $this->Huellas[self::CONEXION],
                'despues' => $this->Huellas[self::CONEXION],
                'modo' => fileperms($Destino) & 0777,
            ];
        }
        if ($Plan) {
            foreach ($Plan as $Ruta => $Cambio) { $this->ComprobarEscritura($Ruta); }
            $DatosConexion = $this->LeerArchivo($this->RutaEnSitio(self::CONEXION));
            if (!preg_match('/\A<\?php\r?\n/', $DatosConexion) || preg_match('/\A<\?php\s*declare\b/i', $DatosConexion)) {
                throw new RuntimeException('La conexión local usa una cabecera PHP incompatible con el mantenimiento automático.');
            }
            $this->ComprobarOpcache();
        }
        return [
            'plan' => $Plan,
            'huella' => hash('sha256', json_encode([$Origen, $Plan], JSON_THROW_ON_ERROR)),
        ];
    }

    public function Aplicar(PDO $Pdo, string $Origen, array $Plan): ?string
    {
        if ($this->EstadoPendiente() !== null) {
            throw new RuntimeException('Primero resuelve la actualización interrumpida.');
        }
        if (!$Plan) {
            $this->RegistrarEnTransaccion($Pdo, $Origen);
            return null;
        }

        $Id = 'copia-' . date('Ymd-His') . '-' . bin2hex(random_bytes(6));
        if (!mkdir($this->Privado . '/' . $Id, 0700)) {
            throw new RuntimeException('No se pudo preparar el respaldo del código.');
        }
        foreach ($Plan as $Ruta => $Cambio) {
            if ($Cambio['antes'] === null) { continue; }
            $Datos = $this->LeerArchivo($this->RutaEnSitio($Ruta));
            if (!hash_equals($Cambio['antes'], hash('sha256', $Datos))) {
                throw new RuntimeException('Cambió un archivo desde la revisión. Vuelve a verificar el parche.');
            }
            $this->EscribirAtomico($this->Copia($Id, $Ruta), $Datos, 0600);
        }
        $Gate = $this->PuertaMantenimiento($this->LeerArchivo($this->Copia($Id, self::CONEXION)));
        $Estado = [
            'id' => $Id, 'origen' => $Origen, 'plan' => $Plan, 'fase' => 'escritura',
            'mantenimiento' => hash('sha256', $Gate),
        ];
        $this->GuardarEstado($Estado);

        try {
            $this->PublicarArchivo(self::CONEXION, $Gate, $Plan[self::CONEXION]['modo'], $Plan[self::CONEXION]['antes']);
            foreach ($Plan as $Ruta => $Cambio) {
                if ($Ruta !== self::CONEXION) {
                    $this->PublicarArchivo($Ruta, $this->DatosPaquete($Ruta), $Cambio['modo'], $Cambio['antes']);
                }
            }
            $this->ConfirmarArchivos($Estado);
            $Estado['fase'] = 'verificado';
            $this->GuardarEstado($Estado);
            $this->RegistrarEnTransaccion($Pdo, $Origen);
            $this->TerminarPublicacion($Estado);
        } catch (Throwable $Error) {
            try {
                $this->Recuperar($Pdo);
            } catch (Throwable $ErrorRecuperacion) {
                SgceRegistrarErrorTecnico('ACTUALIZACION_WEB_RECUPERACION', $ErrorRecuperacion);
                throw new RuntimeException('Hay una actualización pendiente. Usa Recuperar actualización antes de reabrir SGCE.', 0, $Error);
            }
            if ($Estado['fase'] === 'verificado' && $this->VersionActual($Pdo) === self::DESTINO) {
                return $Id;
            }
            throw new RuntimeException('No se completó la actualización. Se restauraron los archivos anteriores.', 0, $Error);
        }

        return $Id;
    }

    public function Recuperar(PDO $Pdo): bool
    {
        $Estado = $this->EstadoPendiente();
        if ($Estado === null) { return false; }
        $Version = $this->VersionActual($Pdo);

        if ($Estado['fase'] === 'verificado' && $Version === self::DESTINO) {
            $this->AbrirPaquete();
            $this->ConfirmarArchivos($Estado);
            $this->TerminarPublicacion($Estado);
            return true;
        }
        if ($Version !== $Estado['origen']) {
            throw new RuntimeException('La versión de la base cambió fuera de este actualizador. Recupera el respaldo original.');
        }

        // La conexión se restaura al final para mantener cerrado el sitio.
        $Plan = $Estado['plan'];
        $Conexion = $Plan[self::CONEXION];
        unset($Plan[self::CONEXION]);
        $Plan[self::CONEXION] = $Conexion;
        foreach ($Plan as $Ruta => $Cambio) {
            $Destino = $this->RutaEnSitio($Ruta);
            $Actual = is_file($Destino) ? hash_file('sha256', $Destino) : null;
            if ($Actual === $Cambio['antes']) { continue; }
            $Permitidas = $Ruta === self::CONEXION ? [$Cambio['despues'], $Estado['mantenimiento']] : [$Cambio['despues']];
            if (!in_array($Actual, $Permitidas, true)) {
                throw new RuntimeException('Se detectó un cambio ajeno al parche en ' . $Ruta . '. Recupera el respaldo original.');
            }
            if ($Cambio['antes'] === null) {
                if (!unlink($Destino)) { throw new RuntimeException('No se pudo retirar ' . $Ruta . '.'); }
                $this->Invalidar($Destino);
                continue;
            }
            $Original = $this->LeerArchivo($this->Copia($Estado['id'], $Ruta));
            if (!hash_equals($Cambio['antes'], hash('sha256', $Original))) {
                throw new RuntimeException('El respaldo del archivo ' . $Ruta . ' no coincide.');
            }
            $this->PublicarArchivo($Ruta, $Original, $Cambio['modo'], $Actual);
        }
        $this->QuitarEstado();
        return false;
    }

    public function VersionActual(PDO $Pdo): string
    {
        return (string)$Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'VersionSistema'")->fetchColumn();
    }

    private function RegistrarEnTransaccion(PDO $Pdo, string $Origen): void
    {
        $Pdo->beginTransaction();
        try {
            SgceWebRegistrarVersion($Pdo, $Origen);
            $Pdo->commit();
        } catch (Throwable $Error) {
            if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
            throw $Error;
        }
    }

    private function ConfirmarArchivos(array $Estado): void
    {
        foreach ($this->Huellas as $Ruta => $Huella) {
            $Destino = $this->RutaEnSitio($Ruta);
            $Act = is_file($Destino) ? hash_file('sha256', $Destino) : null;
            if ($Act !== $Huella && !($Ruta === self::CONEXION && $Act === $Estado['mantenimiento'])) {
                throw new RuntimeException('La verificación final del archivo ' . $Ruta . ' falló.');
            }
        }
    }

    private function TerminarPublicacion(array $Estado): void
    {
        $Ruta = $this->RutaEnSitio(self::CONEXION);
        $Actual = hash_file('sha256', $Ruta);
        if ($Actual !== $this->Huellas[self::CONEXION]) {
            $this->PublicarArchivo(self::CONEXION, $this->DatosPaquete(self::CONEXION),
                $Estado['plan'][self::CONEXION]['modo'], $Estado['mantenimiento']);
        }
        $this->QuitarEstado();
    }

    private function GuardarEstado(array $Estado): void
    {
        $this->EscribirAtomico($this->Privado . '/estado.json', json_encode($Estado, JSON_THROW_ON_ERROR), 0600);
    }

    private function QuitarEstado(): void
    {
        if (!unlink($this->Privado . '/estado.json')) {
            throw new RuntimeException('No se pudo cerrar el registro de la actualización.');
        }
    }

    private function Copia(string $Id, string $Ruta): string
    {
        return $this->Privado . '/' . $Id . '/' . hash('sha256', $Ruta) . '.bak';
    }

    private function PuertaMantenimiento(string $Conexion): string
    {
        $Guardia = <<<'GUARDIA'
$SgceAccesoAlInicio = PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === dirname(__DIR__) . '/index.php';
if (!defined('SGCE_ACTUALIZADOR_WEB') && !$SgceAccesoAlInicio) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "SGCE está en actualización.\n");
        exit(75);
    }
    http_response_code(503);
    header('Retry-After: 60');
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=utf-8');
    exit('<!doctype html><html lang="es"><meta charset="utf-8"><title>SGCE en actualización</title><h1>SGCE se está actualizando</h1><p>Vuelve a intentar en unos minutos.</p></html>');
}

GUARDIA;
        $Posicion = strpos($Conexion, "\n") + 1;
        return substr($Conexion, 0, $Posicion) . $Guardia . "\n" . substr($Conexion, $Posicion);
    }

    private function AbrirPaquete(): void
    {
        if ($this->Zip !== null) { return; }
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZIP de PHP debe estar habilitada.');
        }
        $Origen = @fopen(__DIR__ . '/paquete.php', 'rb');
        if ($Origen === false) { throw new RuntimeException('Falta el paquete del actualizador web.'); }
        try {
            $Meta = fstat($Origen);
            if ($Meta === false || $Meta['size'] > 4 * 1024 * 1024 || fread($Origen, strlen(self::CABECERA)) !== self::CABECERA) {
                throw new RuntimeException('El formato del paquete web no es válido.');
            }
            $this->Temporal = tmpfile();
            if (!$this->Temporal || stream_copy_to_stream($Origen, $this->Temporal) !== $Meta['size'] - strlen(self::CABECERA)) {
                throw new RuntimeException('No se pudo preparar el paquete web.');
            }
        } finally {
            fclose($Origen);
        }
        $Ruta = stream_get_meta_data($this->Temporal)['uri'];
        if (!hash_equals(self::HUELLA, (string)hash_file('sha256', $Ruta))) {
            throw new RuntimeException('La huella del paquete no coincide. Extrae de nuevo el ZIP oficial.');
        }
        $Zip = new ZipArchive();
        if ($Zip->open($Ruta, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('No se pudo leer el paquete oficial.');
        }
        $this->Zip = $Zip;
        $Manifiesto = $Zip->getFromName('Produccion/CHECKSUMS.sha256');
        if (!is_string($Manifiesto)) { throw new RuntimeException('Falta el manifiesto de integridad.'); }
        foreach (explode("\n", rtrim($Manifiesto, "\n")) as $Linea) {
            if (!preg_match('~\A([a-f0-9]{64})  ([a-zA-Z0-9_./-]{1,160})\z~', $Linea, $M)) {
                throw new RuntimeException('El manifiesto del paquete no es válido.');
            }
            $this->RutaEnSitio($M[2]);
            $this->Huellas[$M[2]] = $M[1];
            $this->DatosPaquete($M[2]);
        }
        if (count($this->Huellas) + 1 !== $Zip->numFiles || !isset($this->Huellas[self::CONEXION])) {
            throw new RuntimeException('El manifiesto no coincide con el contenido del paquete.');
        }
    }

    private function DatosPaquete(string $Ruta): string
    {
        $Datos = $this->Zip->getFromName('Produccion/' . $Ruta, 1024 * 1024);
        if (!is_string($Datos) || !hash_equals($this->Huellas[$Ruta], hash('sha256', $Datos))) {
            throw new RuntimeException('No pasó la verificación de integridad de ' . $Ruta . '.');
        }
        return $Datos;
    }

    private function RutaEnSitio(string $Ruta): string
    {
        $Segmentos = explode('/', $Ruta);
        if (array_intersect(['', '.', '..'], $Segmentos) || str_starts_with($Ruta, 'storage/')
            || $Ruta === 'config/database.local.php' || $Ruta === 'Instalar.php'
            || str_starts_with($Ruta, 'install/actualizador-web-') || $Ruta === 'ActualizarSGCE.php') {
            throw new RuntimeException('El paquete contiene una ruta excluida.');
        }
        $Destino = $this->Raiz;
        $Ultimo = count($Segmentos) - 1;
        foreach ($Segmentos as $I => $Segmento) {
            $Destino .= '/' . $Segmento;
            clearstatcache(true, $Destino);
            if (is_link($Destino) || (file_exists($Destino) && ($I === $Ultimo ? !is_file($Destino) : !is_dir($Destino)))) {
                throw new RuntimeException('La ruta ' . $Ruta . ' no es un archivo normal dentro de SGCE.');
            }
        }
        return $Destino;
    }

    private function ComprobarEscritura(string $Ruta): void
    {
        $Padre = dirname($this->RutaEnSitio($Ruta));
        while (!is_dir($Padre)) { $Padre = dirname($Padre); }
        $Destino = $this->RutaEnSitio($Ruta);
        if (!is_writable($Padre) || (is_file($Destino) && function_exists('posix_geteuid') && fileowner($Destino) !== posix_geteuid())) {
            throw new RuntimeException('PHP necesita un directorio escribible y ser propietario de los archivos que va a reemplazar. Revisa ' . $Ruta . ' con tu alojamiento.');
        }
    }

    private function LeerArchivo(string $Ruta): string
    {
        $Datos = @file_get_contents($Ruta);
        if ($Datos === false) { throw new RuntimeException('No se pudo leer un archivo necesario para actualizar.'); }
        return $Datos;
    }

    private function EscribirAtomico(string $Destino, string $Datos, int $Modo): void
    {
        $Padre = dirname($Destino);
        if (!is_dir($Padre) && !@mkdir($Padre, 0755, true) && !is_dir($Padre)) {
            throw new RuntimeException('PHP no pudo crear una carpeta de actualización.');
        }
        $Nuevo = tempnam($Padre, '.sgce-web-');
        if ($Nuevo === false || dirname($Nuevo) !== $Padre) {
            if (is_string($Nuevo)) { @unlink($Nuevo); }
            throw new RuntimeException('PHP no pudo preparar la escritura en la carpeta del destino.');
        }
        try {
            if (is_file($Destino) && filegroup($Nuevo) !== filegroup($Destino) && !@chgrp($Nuevo, filegroup($Destino))) {
                throw new RuntimeException('PHP no pudo conservar el grupo de un archivo.');
            }
            if (file_put_contents($Nuevo, $Datos) !== strlen($Datos) || !chmod($Nuevo, $Modo) || !rename($Nuevo, $Destino)) {
                throw new RuntimeException('PHP no pudo publicar un archivo del parche.');
            }
        } finally {
            if (is_file($Nuevo)) { @unlink($Nuevo); }
        }
    }

    private function PublicarArchivo(string $Ruta, string $Datos, int $Modo, ?string $Esperada): void
    {
        $Destino = $this->RutaEnSitio($Ruta);
        if ((is_file($Destino) ? hash_file('sha256', $Destino) : null) !== $Esperada) {
            throw new RuntimeException('Cambió ' . $Ruta . ' durante la operación.');
        }
        $this->EscribirAtomico($Destino, $Datos, $Modo);
        $this->Invalidar($Destino);
        if (!hash_equals(hash('sha256', $Datos), (string)hash_file('sha256', $Destino))) {
            throw new RuntimeException('La copia de ' . $Ruta . ' no pasó el control de integridad.');
        }
    }

    private function ComprobarOpcache(): void
    {
        $Habilitado = filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOL);
        if (in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
            $Habilitado = $Habilitado && filter_var(ini_get('opcache.enable_cli'), FILTER_VALIDATE_BOOL);
        }
        if ($Habilitado && (!function_exists('opcache_get_status') || !@opcache_get_status(false)
            || !function_exists('opcache_invalidate'))) {
            throw new RuntimeException('PHP tiene OPcache activo y el actualizador no puede comprobar el acceso a la caché.');
        }
    }

    private function Invalidar(string $Ruta): void
    {
        if (str_ends_with($Ruta, '.php') && function_exists('opcache_invalidate')) {
            if (function_exists('opcache_is_script_cached') && @opcache_is_script_cached($Ruta) && !@opcache_invalidate($Ruta, true)) {
                throw new RuntimeException('PHP no pudo invalidar un archivo de su caché.');
            }
        }
    }
}
