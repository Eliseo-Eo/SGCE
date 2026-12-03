<?php
declare(strict_types=1);

if (!defined('SGCE256_ACTUALIZADOR')) { http_response_code(404); exit; }

function Sgce256Estado(string $privado): ?array
{
    if (!is_dir($privado)) { return null; }
    $ruta = Sgce256Ruta($privado, 'operacion.json');
    if (!is_file($ruta)) { return null; }
    $estado = json_decode((string)file_get_contents($ruta), true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($estado) || !preg_match('/\A[a-f0-9]{32}\z/D', $estado['id'] ?? '')) {
        throw new RuntimeException('El registro de recuperación no es válido.');
    }
    return $estado;
}

function Sgce256GuardarEstado(string $privado, array $estado): void
{
    Sgce256Escribir(Sgce256Ruta($privado, 'operacion.json'), json_encode($estado, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 0600);
}

function Sgce256Punto(string $privado, array &$estado, string $fase): void
{
    $estado['fase'] = $fase;
    $estado['fecha_fase'] = time();
    $estado['historial'][] = ['fecha' => date('c'), 'fase' => $fase];
    Sgce256GuardarEstado($privado, $estado);
}

function Sgce256BajoBloqueos(PDO $pdo, string $privado, string $servidor, callable $accion): void
{
    Sgce256PrepararPrivado($privado);
    $ruta = Sgce256Ruta($privado, 'actualizador.lock');
    $flujo = fopen($ruta, 'c+');
    if ($flujo === false || !chmod($ruta, 0600) || !flock($flujo, LOCK_EX | LOCK_NB)) {
        throw new DomainException('Otra solicitud del actualizador está trabajando. Vuelve a intentar.', 409);
    }
    try {
        $nombre = 'sgce:actualizacion:' . substr(hash('sha256', strtolower((string)$pdo->query('SELECT DATABASE()')->fetchColumn())), 0, 40);
        $bloqueo = $pdo->prepare('SELECT GET_LOCK(?,0)');
        $bloqueo->execute([$nombre]);
        $obtenido = (int)$bloqueo->fetchColumn() === 1;
        $bloqueo->closeCursor();
        if (!$obtenido) { throw new DomainException('Ya hay otra actualización sobre esta base de datos.', 409); }
        try { $accion($servidor); }
        finally { $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$nombre]); }
    } finally { fclose($flujo); }
}

function Sgce256DirOperacion(string $privado, array $estado): string
{
    $ruta = $privado . '/' . $estado['id'];
    if (is_link($ruta) || !is_dir($ruta)) { throw new RuntimeException('Falta el directorio privado de la operación.'); }
    return $ruta;
}

function Sgce256PrefijoCorte(array $estado): string
{
    return '# SGCE256 ' . $estado['id'] . "\n"
        . "<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule ^ActualizarSGCE256[.]php$ - [END]\n"
        . 'RewriteCond %{HTTP:X-SGCE-Prueba} =' . $estado['smoke'] . "\nRewriteCond %{REQUEST_METHOD} ^(GET|HEAD)$\n"
        . "RewriteRule ^(?:index|Admin|ReportesAdmin|MigracionAdmin|ConfiguracionAdmin|ActividadAdmin)[.]php$ - [E=SGCE256_PRUEBA_LECTURA:1,END]\n"
        . "RewriteRule ^ - [R=503,L]\n</IfModule>\n<IfModule mod_headers.c>\n"
        . 'Header always set X-SGCE-Corte "' . $estado['corte'] . "\" \"expr=%{REQUEST_STATUS} == 503\"\n"
        . "Header always set Retry-After \"120\" \"expr=%{REQUEST_STATUS} == 503\"\n"
        . "Header always set Cache-Control \"no-store\" \"expr=%{REQUEST_STATUS} == 503\"\n</IfModule>\n"
        . 'ErrorDocument 503 "<h1>SGCE en mantenimiento</h1><p>La plataforma est&aacute; realizando una actualizaci&oacute;n programada.</p><p>Vuelve a intentar en unos minutos.</p>"'
        . "\n# Fin SGCE256\n\n";
}

function Sgce256Htaccess(string $sitio): string
{
    $ruta = Sgce256Ruta($sitio, '.htaccess');
    $datos = is_file($ruta) ? file_get_contents($ruta) : false;
    if ($datos === false) { throw new RuntimeException('El sitio requiere un archivo .htaccess verificable.'); }
    return $datos;
}

function Sgce256AjustesServidor(array $paquete, int $perfil, array $local, string $htaccess): array
{
    $plan = $paquete['plan'];
    $origen = $plan['origenes'][$perfil]['archivos'];
    $sufijo = Sgce256SufijoHtaccess($htaccess, $origen['.htaccess']);
    if ($sufijo === null || hash('sha256', $htaccess) !== $local['.htaccess']) {
        throw new RuntimeException('La configuración de Apache cambió desde la verificación.');
    }
    $destino = Sgce256Entrada($paquete['zip'], 'Produccion/.htaccess', $plan['objetivo']['.htaccess']) . $sufijo;
    $ini = $local['.user.ini'] ?? null;
    $personalizado = $ini !== ($origen['.user.ini'] ?? null);
    return [
        'origen' => ['.htaccess' => $local['.htaccess'], '.user.ini' => $ini],
        'objetivo' => ['.htaccess' => hash('sha256', $destino),
            '.user.ini' => $personalizado ? $ini : ($plan['objetivo']['.user.ini'] ?? null)],
        'htaccess' => $destino,
        'conservar' => array_merge($sufijo !== '' ? ['Reglas locales añadidas a .htaccess'] : [],
            $personalizado ? ['.user.ini local, incluida su ausencia'] : []),
    ];
}

function Sgce256OtroMantenimiento(string $sitio): bool
{
    $personalizado = trim((string)getenv('SGCE_MAINTENANCE_FILE'));
    foreach ([$sitio . '/storage/restauracion.flag', $sitio . '/storage/mantenimiento.flag', $personalizado] as $ruta) {
        if ($ruta === '') { continue; }
        clearstatcache(true, $ruta);
        if (file_exists($ruta) || is_link($ruta)) { return true; }
    }
    return false;
}

function Sgce256ReponerCorte(string $sitio, string $dir, array $estado, string $esperado): void
{
    $actual = Sgce256Htaccess($sitio);
    $prefijo = Sgce256PrefijoCorte($estado);
    if (str_starts_with($actual, $prefijo)) {
        throw new DomainException('La barrera ya existe. El servidor debe devolver la página de mantenimiento antes de continuar.', 409);
    }
    if (!hash_equals($esperado, hash('sha256', $actual))) {
        throw new RuntimeException('El archivo del servidor cambió. No se reactivó el mantenimiento.');
    }
    Sgce256Escribir($sitio . '/.htaccess', $prefijo . $actual, $estado['modo_htaccess'], $dir);
}

function Sgce256RutasPublicables(string $sitio, string $privado, array $rutas): bool
{
    $basePrivada = is_dir($privado) ? $privado : dirname($privado);
    $directorios = array_unique(array_map('dirname', $rutas));
    foreach ($directorios as $directorio) {
        $padre = $directorio === '.' ? $sitio : $sitio . '/' . $directorio;
        while (!is_dir($padre) && $padre !== $sitio) {
            $padre = dirname($padre);
        }
        if (!is_writable($padre) || !Sgce256MismoDispositivo($basePrivada, $padre)) {
            return false;
        }
    }
    return true;
}

function Sgce256SesionesEnCurso(PDO $pdo): void
{
    $activas = (int)$pdo->query('SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE DB=DATABASE() AND ID<>CONNECTION_ID()')->fetchColumn();
    if ($activas > 0) {
        throw new DomainException('Quedan ' . $activas . ' conexiones a esta base. Espera a que finalicen las peticiones y tareas activas.', 409);
    }
}

function Sgce256AcreditarCorte(PDO $pdo, string $sitio, array $estado): void
{
    $atestacion = $_POST['corte'] ?? null;
    if (!is_string($atestacion) || !hash_equals($estado['corte'], $atestacion)
        || !str_starts_with(Sgce256Htaccess($sitio), Sgce256PrefijoCorte($estado))) {
        throw new DomainException('Apache no está confirmando el mantenimiento. El actualizador mantiene los datos y archivos sin publicar.', 409);
    }
    Sgce256SesionesEnCurso($pdo);
}

function Sgce256Iniciar(PDO $pdo, string $sitio, string $privado, string $servidor, ?string $config, array $paquete, array $base): array
{
    if (($_POST['crons'] ?? '') !== '1') {
        throw new DomainException('Confirma que pausaste los cinco crons de SGCE desde el panel y que concluyeron las tareas activas.', 400);
    }
    $local = Sgce256ArchivosLocales($sitio);
    $original = Sgce256Htaccess($sitio);
    [$perfil] = Sgce256Perfil($paquete['plan'], $base['version'], $local, $original);
    if ($perfil === null || ($base['version'] !== '1.0.253' && !$base['cola'])) {
        throw new DomainException('La base y los archivos deben corresponder a un origen conocido. Revisa la simulación.', 409);
    }
    if ($config && str_starts_with($config, $sitio . '/') && !in_array(substr($config, strlen($sitio) + 1), SGCE256_CONFIG_PRESERVADA, true)) {
        throw new DomainException('La configuración de conexión está en una ruta no reservada para configuraciones privadas.', 409);
    }
    if (is_file(Sgce256Ruta($sitio, 'storage/install.pending'))) {
        throw new DomainException('Hay una instalación sin terminar. Resuélvela antes de actualizar.', 409);
    }
    if (Sgce256OtroMantenimiento($sitio)) {
        throw new DomainException('Concluye el mantenimiento o la restauración anterior antes de actualizar.', 409);
    }
    if (function_exists('opcache_get_status') && filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOLEAN)
        && (!function_exists('opcache_invalidate') || !@opcache_get_status(false)) && PHP_SAPI !== 'cli-server') {
        throw new RuntimeException('PHP no permite validar e invalidar OPcache durante el cambio de código.');
    }
    $ajustes = Sgce256AjustesServidor($paquete, $perfil, $local, $original);
    $id = bin2hex(random_bytes(16));
    $dir = $privado . '/' . $id;
    if (!mkdir($dir, 0700) || !mkdir($dir . '/archivos', 0700) || !mkdir($dir . '/base', 0700)
        || !mkdir($dir . '/configuracion', 0700)) {
        throw new RuntimeException('No se pudo preparar el respaldo privado.');
    }
    Sgce256Escribir($dir . '/htaccess-origen', $original, 0600);
    Sgce256Escribir($dir . '/htaccess-objetivo', $ajustes['htaccess'], 0600);
    if (Sgce256Huella($dir . '/htaccess-origen') !== $ajustes['origen']['.htaccess']
        || Sgce256Huella($dir . '/htaccess-objetivo') !== $ajustes['objetivo']['.htaccess']
        || Sgce256Htaccess($sitio) !== $original) {
        throw new RuntimeException('El archivo de configuración del servidor cambió durante el inicio.');
    }
    $configuraciones = array_map(static fn(string $ruta): string => $sitio . '/' . $ruta, SGCE256_CONFIG_PRESERVADA);
    $configuraciones = array_values(array_unique(array_filter(array_merge([$config], $configuraciones))));
    $configuraciones = array_values(array_filter($configuraciones, 'is_file'));
    $huellas = [];
    foreach ($configuraciones as $i => $ruta) {
        $datos = file_get_contents($ruta);
        if ($datos === false) { throw new RuntimeException('No se pudo respaldar la configuración privada.'); }
        Sgce256Escribir($dir . '/configuracion/' . $i . '.php', $datos, 0600);
        $huella = hash('sha256', $datos);
        if (Sgce256Huella($dir . '/configuracion/' . $i . '.php') !== $huella) {
            throw new RuntimeException('La relectura de la configuración respaldada difiere.');
        }
        $huellas[$ruta] = $huella;
    }
    $marca = Sgce256Ruta($sitio, 'storage/install.lock');
    $archivosOrigen = Sgce256HuellasConfiguracion($paquete['plan']['origenes'][$perfil]['archivos'], $ajustes['origen']);
    [$archivosObjetivo] = Sgce256Objetivo($paquete['plan'], $perfil, $ajustes['objetivo']);
    $estado = ['id' => $id, 'perfil' => $perfil, 'paquete' => $paquete['sha'], 'servidor' => $servidor,
        'version_origen' => $base['version'], 'cola_original' => $base['cola'], 'inicio' => time(),
        'corte' => bin2hex(random_bytes(24)), 'smoke' => bin2hex(random_bytes(24)), 'historial' => [],
        'config' => $huellas, 'config_origen' => $ajustes['origen'], 'config_objetivo' => $ajustes['objetivo'],
        'modo_htaccess' => fileperms($sitio . '/.htaccess') & 0777,
        'marca_previa' => Sgce256Huella($marca), 'cursor' => 0, 'bd' => null, 'modos' => [], 'abierto' => false,
        'archivos_origen' => count($archivosOrigen), 'archivos_objetivo' => count($archivosObjetivo),
        'archivos_union' => count($archivosOrigen + $archivosObjetivo),
        'cambios' => ['agregados' => count(array_diff_key($archivosObjetivo, $archivosOrigen)),
            'actualizados' => count(array_diff_assoc(array_intersect_key($archivosObjetivo, $archivosOrigen), $archivosOrigen)),
            'retirados' => count(array_diff_key($archivosOrigen, $archivosObjetivo))],
        'revision_origen' => $paquete['plan']['origenes'][$perfil]['origen_revision'], 'variante_origen' => $paquete['plan']['origenes'][$perfil]['variante']];
    Sgce256Punto($privado, $estado, 'corte');
    Sgce256Escribir($sitio . '/.htaccess', Sgce256PrefijoCorte($estado) . $original, $estado['modo_htaccess'], $dir);
    return $estado;
}

function Sgce256ComprobarConfiguracion(array $estado): void
{
    foreach ($estado['config'] as $ruta => $huella) {
        if (Sgce256Huella($ruta) !== $huella) {
            throw new RuntimeException('La configuración privada cambió durante la actualización.');
        }
    }
}

function Sgce256RespaldarArchivos(string $sitio, string $dir, array $esperado, array &$estado, bool $posterior): bool
{
    $rutas = array_keys($esperado);
    $prefijo = Sgce256PrefijoCorte($estado);
    $corte = microtime(true) + 0.7;
    $archivos = $dir . '/archivos';
    while (isset($rutas[$estado['cursor']]) && microtime(true) < $corte) {
        $ruta = $rutas[$estado['cursor']];
        $archivo = Sgce256Ruta($sitio, $ruta);
        $datos = file_get_contents($archivo);
        if ($datos === false) { throw new RuntimeException('No se pudo respaldar un archivo gestionado: ' . $ruta); }
        if ($ruta === '.htaccess' && str_starts_with($datos, $prefijo)) { $datos = substr($datos, strlen($prefijo)); }
        if (!hash_equals($esperado[$ruta], hash('sha256', $datos))) {
            throw new RuntimeException('Un archivo cambió mientras se generaba el respaldo: ' . $ruta);
        }
        $copia = Sgce256Ruta($archivos, $ruta);
        Sgce256Escribir($copia, $datos, 0600);
        if (Sgce256Huella($copia) !== $esperado[$ruta]) {
            throw new RuntimeException('No coincide la copia privada del archivo: ' . $ruta);
        }
        if (!$posterior) { $estado['modos'][$ruta] = fileperms($archivo) & 0777; }
        $estado['cursor']++;
    }
    return $estado['cursor'] >= count($rutas);
}

function Sgce256EstadoArchivos(string $sitio, array $estado, array $esperado): void
{
    $observado = Sgce256ArchivosLocales($sitio);
    $htaccess = Sgce256Htaccess($sitio);
    $prefijo = Sgce256PrefijoCorte($estado);
    if (str_starts_with($htaccess, $prefijo)) { $observado['.htaccess'] = hash('sha256', substr($htaccess, strlen($prefijo))); }
    ksort($esperado, SORT_STRING);
    ksort($observado, SORT_STRING);
    if ($esperado !== $observado) {
        $diferencias = array_unique(array_merge(array_keys(array_diff_assoc($esperado, $observado)),
            array_keys(array_diff_assoc($observado, $esperado))));
        throw new RuntimeException('Los archivos del sitio difieren del estado previsto: ' . implode(', ', array_slice($diferencias, 0, 10)));
    }
}

function Sgce256Invalidar(string $ruta): void
{
    if (str_ends_with($ruta, '.php') && function_exists('opcache_is_script_cached') && @opcache_is_script_cached($ruta)
        && !@opcache_invalidate($ruta, true)) {
        throw new RuntimeException('OPcache conserva un archivo de la revisión anterior.');
    }
}

function Sgce256PublicarArchivos(string $sitio, string $dir, array $anterior, array $objetivo, string $manifesto, array $paquete, array &$estado, bool $revertir): bool
{
    $rutas = array_keys($anterior + $objetivo);
    sort($rutas, SORT_STRING);
    $rutas = array_values(array_diff($rutas, ['VERSION.txt', '.htaccess']));
    array_push($rutas, '.htaccess', 'VERSION.txt');
    $corte = microtime(true) + 0.7;
    $prefijo = Sgce256PrefijoCorte($estado);
    while (isset($rutas[$estado['cursor']]) && microtime(true) < $corte) {
        $ruta = $rutas[$estado['cursor']];
        $de = $revertir ? ($objetivo[$ruta] ?? null) : ($anterior[$ruta] ?? null);
        $a = $revertir ? ($anterior[$ruta] ?? null) : ($objetivo[$ruta] ?? null);
        $archivo = Sgce256Ruta($sitio, $ruta);
        $actual = Sgce256Huella($archivo);
        if ($ruta === '.htaccess') {
            $datos = Sgce256Htaccess($sitio);
            if (!str_starts_with($datos, $prefijo)) { throw new RuntimeException('Falta la barrera de mantenimiento.'); }
            $actual = hash('sha256', substr($datos, strlen($prefijo)));
        }
        if ($actual !== $a && $actual !== $de) {
            throw new RuntimeException('Se encontró una modificación ajena a esta operación: ' . $ruta);
        }
        if ($actual !== $a) {
            if ($a === null) {
                if (!unlink($archivo)) { throw new RuntimeException('No se pudo retirar un archivo: ' . $ruta); }
            } else {
                if ($revertir) {
                    $datos = file_get_contents(Sgce256Ruta($dir . '/archivos', $ruta));
                } elseif ($ruta === '.htaccess' && isset($estado['config_objetivo'])) {
                    $datos = file_get_contents(Sgce256Ruta($dir, 'htaccess-objetivo'));
                } else {
                    $datos = $ruta === 'CHECKSUMS.sha256' ? $manifesto : Sgce256Entrada($paquete['zip'], 'Produccion/' . $ruta, $a);
                }
                if ($datos === false || !hash_equals($a, hash('sha256', $datos))) {
                    throw new RuntimeException('Los bytes a publicar difieren de la huella: ' . $ruta);
                }
                Sgce256Escribir($archivo, ($ruta === '.htaccess' ? $prefijo : '') . $datos, $estado['modos'][$ruta] ?? 0644, $dir);
                if (Sgce256Huella($archivo) !== hash('sha256', ($ruta === '.htaccess' ? $prefijo : '') . $datos)) {
                    throw new RuntimeException('La publicación del archivo no se pudo verificar: ' . $ruta);
                }
            }
        }
        Sgce256Invalidar($archivo);
        $estado['cursor']++;
    }
    return $estado['cursor'] >= count($rutas);
}

function Sgce256Marca(string $sitio, array $estado, bool $activar): void
{
    $ruta = Sgce256Ruta($sitio, 'storage/install.lock');
    $actual = Sgce256Huella($ruta);
    $generada = 'SGCE 1.0.256 ' . $estado['id'] . "\n";
    if ($estado['marca_previa'] !== null) {
        if ($actual !== $estado['marca_previa']) { throw new RuntimeException('La marca de instalación original cambió.'); }
        return;
    }
    if ($actual !== null && $actual !== hash('sha256', $generada)) {
        throw new RuntimeException('La instalación contiene una marca diferente de la que puede retirar el parche.');
    }
    if ($activar && $actual === null) { Sgce256Escribir($ruta, $generada, 0600); }
    if (!$activar && $actual !== null && !unlink($ruta)) { throw new RuntimeException('La marca no se pudo retirar al revertir.'); }
}

function Sgce256AbrirSitio(string $sitio, string $dir, array $estado): void
{
    $archivo = Sgce256Htaccess($sitio);
    $prefijo = Sgce256PrefijoCorte($estado);
    if (str_starts_with($archivo, $prefijo)) {
        Sgce256Escribir($sitio . '/.htaccess', substr($archivo, strlen($prefijo)), $estado['modo_htaccess'], $dir);
    }
}
