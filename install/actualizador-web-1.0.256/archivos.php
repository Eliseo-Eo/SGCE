<?php
declare(strict_types=1);

if (!defined('SGCE256_ACTUALIZADOR')) { http_response_code(404); exit; }

const SGCE256_PREFIJO_ZIP = '<?php http_response_code(404); exit; __halt_compiler();';
const SGCE256_DIRECTORIOS_PRESERVADOS = ['storage', '.well-known'];
const SGCE256_CONFIG_PRESERVADA = ['config/database.php', 'config/database.local.php', 'config/backup_signing.local.php', 'php.ini'];

function Sgce256Ruta(string $raiz, string $relativa): string
{
    $partes = explode('/', $relativa);
    if ($relativa === '' || str_contains($relativa, '\\') || preg_match('/[\x00-\x1f\x7f:]/', $relativa)
        || array_intersect($partes, ['', '.', '..'])) {
        throw new RuntimeException('Una ruta del paquete no es válida.');
    }
    $destino = $raiz;
    foreach ($partes as $i => $parte) {
        $destino .= '/' . $parte;
        if (is_link($destino) || ($i < count($partes) - 1 && file_exists($destino) && !is_dir($destino))) {
            throw new RuntimeException('La ruta no es un archivo regular seguro: ' . $relativa);
        }
    }
    if (file_exists($destino) && !is_file($destino)) {
        throw new RuntimeException('La ruta de archivo está ocupada: ' . $relativa);
    }
    return $destino;
}

function Sgce256Huella(string $ruta): ?string
{
    clearstatcache(true, $ruta);
    if (!is_file($ruta)) { return null; }
    $huella = hash_file('sha256', $ruta);
    if ($huella === false) { throw new RuntimeException('No se pudo leer la huella de un archivo.'); }
    return $huella;
}

function Sgce256MismoDispositivo(string $origen, string $destino): bool
{
    $a = @stat($origen);
    $b = @stat($destino);
    return $a !== false && $b !== false && $a['dev'] === $b['dev'];
}

function Sgce256Escribir(string $ruta, string $datos, int $modo, ?string $directorioPrivado = null): void
{
    $padre = dirname($ruta);
    if (!is_dir($padre) && !mkdir($padre, 0755, true) && !is_dir($padre)) {
        throw new RuntimeException('No se pudo preparar el directorio de escritura.');
    }
    $staging = $directorioPrivado ?? $padre;
    if ($directorioPrivado !== null && (is_link($staging) || !is_dir($staging) || !Sgce256MismoDispositivo($staging, $padre))) {
        throw new RuntimeException('La publicación atómica requiere que los temporales privados y el sitio estén en el mismo dispositivo.');
    }
    $temporal = tempnam($staging, '.sgce-');
    if ($temporal === false) { throw new RuntimeException('El servidor no permite una escritura temporal.'); }
    try {
        if (dirname($temporal) !== $staging) {
            throw new RuntimeException('El servidor desvió la escritura fuera del directorio temporal previsto.');
        }
        $flujo = fopen($temporal, 'wb');
        if ($flujo === false) { throw new RuntimeException('No se pudo abrir la escritura temporal.'); }
        try {
            if (fwrite($flujo, $datos) !== strlen($datos) || !fflush($flujo) || !fsync($flujo)) {
                throw new RuntimeException('No se pudo grabar el archivo completo.');
            }
        } finally { fclose($flujo); }
        if (!chmod($temporal, $modo) || !rename($temporal, $ruta)) {
            throw new RuntimeException('No se pudo publicar el archivo de forma atómica.');
        }
    } finally {
        if (is_file($temporal)) { unlink($temporal); }
    }
    clearstatcache(true, $ruta);
}

function Sgce256AbrirPaquete(): array
{
    if (!class_exists(ZipArchive::class)) { throw new RuntimeException('La extensión ZIP de PHP es necesaria.'); }
    $payload = __DIR__ . '/paquete.php';
    $suma = require __DIR__ . '/integridad.php';
    $maximo = 64 * 1024 ** 2;
    if (!is_string($suma) || !preg_match('/\A[a-f0-9]{64}\z/D', $suma)
        || !is_file($payload) || filesize($payload) > $maximo) {
        throw new RuntimeException('El paquete interno no es válido o excede 64 MiB.');
    }
    $tmp = tmpfile();
    $entrada = fopen($payload, 'rb');
    if ($tmp === false || $entrada === false) { throw new RuntimeException('No se pudo abrir el paquete temporalmente.'); }
    $prefijo = strlen(SGCE256_PREFIJO_ZIP);
    $hash = hash_init('sha256');
    $leidos = $prefijo;
    try {
        if (fread($entrada, $prefijo) !== SGCE256_PREFIJO_ZIP) {
            throw new RuntimeException('La cabecera del paquete interno no es válida.');
        }
        while (!feof($entrada)) {
            $bloque = fread($entrada, 1024 * 1024);
            if ($bloque === false || ($leidos += strlen($bloque)) > $maximo
                || fwrite($tmp, $bloque) !== strlen($bloque)) {
                throw new RuntimeException('No se pudo verificar y copiar el paquete temporalmente.');
            }
            hash_update($hash, $bloque);
        }
        if (!hash_equals($suma, hash_final($hash))) { throw new RuntimeException('La huella general del paquete difiere.'); }
        if (!fflush($tmp)) { throw new RuntimeException('No se pudo grabar el paquete temporal.'); }
    } finally {
        fclose($entrada);
    }
    $zip = new ZipArchive();
    if ($zip->open(stream_get_meta_data($tmp)['uri'], ZipArchive::RDONLY) !== true || $zip->numFiles > 2500) {
        throw new RuntimeException('El ZIP interno no es válido o contiene demasiadas entradas.');
    }
    $archivos = [];
    $total = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entrada = $zip->statIndex($i);
        $ruta = $entrada['name'] ?? '';
        Sgce256NombreInterno($ruta);
        if (!$entrada || isset($archivos[$ruta]) || !is_int($entrada['size']) || $entrada['size'] < 0
            || $entrada['size'] > 16 * 1024 ** 2 || ($total += $entrada['size']) > 128 * 1024 ** 2) {
            throw new RuntimeException('Una entrada del archivo comprimido excede los límites permitidos.');
        }
        $sistema = 0;
        $atributos = 0;
        if (!$zip->getExternalAttributesIndex($i, $sistema, $atributos)
            || ($sistema === ZipArchive::OPSYS_UNIX && (($atributos >> 16) & 0170000) !== 0100000)) {
            throw new RuntimeException('El paquete solo admite archivos ordinarios, sin enlaces.');
        }
        $archivos[$ruta] = $entrada['size'];
    }
    $manifiesto = [];
    foreach (explode("\n", rtrim(Sgce256Entrada($zip, 'CHECKSUMS.sha256'), "\n")) as $linea) {
        if (!preg_match('/\A([a-f0-9]{64})  ([^\r\n]+)\z/D', $linea, $partes)
            || isset($manifiesto[$partes[2]]) || $partes[2] === 'CHECKSUMS.sha256'
            || !isset($archivos[$partes[2]])) {
            throw new RuntimeException('El manifiesto interno no enumera archivos únicos válidos.');
        }
        $manifiesto[$partes[2]] = $partes[1];
    }
    if (count($archivos) !== count($manifiesto) + 1) {
        throw new RuntimeException('El contenido del ZIP difiere de su inventario.');
    }
    foreach ($manifiesto as $ruta => $hash) {
        Sgce256Entrada($zip, $ruta, $hash);
    }
    $plan = json_decode(Sgce256Entrada($zip, 'CAMBIOS.json'), true, 64, JSON_THROW_ON_ERROR);
    if (($plan['formato'] ?? null) !== 2 || ($plan['destino'] ?? null) !== '1.0.256'
        || !is_array($plan['objetivo'] ?? null) || !is_array($plan['origenes'] ?? null)) {
        throw new RuntimeException('El plan no corresponde al parche web universal.');
    }
    $nombres = [];
    foreach ($plan['origenes'] as $perfil) {
        if (!in_array($perfil['origen'] ?? null, ['1.0.253', '1.0.254', '1.0.255'], true)
            || !is_array($perfil['archivos'] ?? null) || !is_array($perfil['conservar'] ?? [])) {
            throw new RuntimeException('Un perfil histórico del parche no es válido.');
        }
        $nombres[$perfil['origen']] = true;
        foreach ($perfil['archivos'] as $ruta => $hash) { Sgce256ValidarEntradaPlan($ruta, $hash); }
        foreach ($perfil['conservar'] ?? [] as $ruta) { Sgce256NombreInterno($ruta); }
    }
    if (count($nombres) !== 3) { throw new RuntimeException('El paquete debe contener los tres orígenes.'); }
    foreach ($plan['objetivo'] as $ruta => $hash) {
        Sgce256ValidarEntradaPlan($ruta, $hash);
        if ($ruta !== 'CHECKSUMS.sha256' && ($manifiesto['Produccion/' . $ruta] ?? null) !== $hash) {
            throw new RuntimeException('El plan y el ZIP discrepan en: ' . $ruta);
        }
    }
    if (!isset($plan['objetivo']['.htaccess'], $plan['objetivo']['VERSION.txt'])) {
        throw new RuntimeException('El paquete no incluye los controles de configuración y versión.');
    }
    return ['zip' => $zip, 'tmp' => $tmp, 'sha' => $suma, 'plan' => $plan, 'total' => $total];
}

function Sgce256NombreInterno(string $ruta): void
{
    if (!preg_match('/\A(?:[A-Za-z0-9._-]+\/)*[A-Za-z0-9._-]+\z/D', $ruta)
        || array_intersect(explode('/', $ruta), ['.', '..'])) {
        throw new RuntimeException('El inventario utiliza una ruta interna no válida.');
    }
}

function Sgce256ValidarEntradaPlan(string $ruta, string $hash): void
{
    Sgce256NombreInterno($ruta);
    if (!preg_match('/\A[a-f0-9]{64}\z/D', $hash) || in_array($ruta, SGCE256_CONFIG_PRESERVADA, true)
        || in_array(explode('/', $ruta, 2)[0], SGCE256_DIRECTORIOS_PRESERVADOS, true)) {
        throw new RuntimeException('El plan incluye una ruta privada o una huella no válida: ' . $ruta);
    }
}

function Sgce256Entrada(ZipArchive $zip, string $ruta, ?string $esperada = null): string
{
    $datos = $zip->getFromName($ruta);
    if ($datos === false || ($esperada !== null && !hash_equals($esperada, hash('sha256', $datos)))) {
        throw new RuntimeException('El archivo interno falta o cambió: ' . $ruta);
    }
    return $datos;
}

function Sgce256ArchivosLocales(string $raiz): array
{
    $director = new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS);
    $entradas = new RecursiveCallbackFilterIterator($director, static function (SplFileInfo $ruta) use ($raiz): bool {
        $relativa = substr($ruta->getPathname(), strlen($raiz) + 1);
        return !in_array(explode('/', $relativa, 2)[0], SGCE256_DIRECTORIOS_PRESERVADOS, true)
            && $relativa !== 'install/actualizador-web-1.0.256';
    });
    $archivos = [];
    foreach (new RecursiveIteratorIterator($entradas, RecursiveIteratorIterator::SELF_FIRST) as $ficha) {
        if ($ficha->isDir() && !$ficha->isLink()) { continue; }
        $ruta = substr($ficha->getPathname(), strlen($raiz) + 1);
        if (in_array($ruta, SGCE256_CONFIG_PRESERVADA, true) || $ruta === 'ActualizarSGCE256.php') { continue; }
        $archivos[$ruta] = !$ficha->isLink() && $ficha->isFile() ? Sgce256Huella($ficha->getPathname()) : '!no-regular';
    }
    ksort($archivos, SORT_STRING);
    return $archivos;
}

function Sgce256SufijoHtaccess(string $datos, string $esperada): ?string
{
    if (hash_equals($esperada, hash('sha256', $datos))) { return ''; }
    // Solo se traslada contenido añadido después del bloque oficial completo.
    $hash = hash_init('sha256');
    $inicio = 0;
    while (($linea = strpos($datos, "\n", $inicio)) !== false) {
        $fin = $linea + 1;
        hash_update($hash, substr($datos, $inicio, $fin - $inicio));
        if (hash_equals($esperada, hash_final(hash_copy($hash)))) { return substr($datos, $fin); }
        $inicio = $fin;
    }
    return null;
}

function Sgce256Perfil(array $plan, string $versionBd, array $local, string $htaccess): array
{
    $candidatos = [];
    $mejor = null;
    if (($local['.user.ini'] ?? null) !== '!no-regular') { unset($local['.user.ini']); }
    $huellaHtaccess = hash('sha256', $htaccess);
    $sufijos = [];
    foreach ($plan['origenes'] as $indice => $perfil) {
        if ($perfil['origen'] !== $versionBd) { continue; }
        $esperado = $perfil['archivos'];
        unset($esperado['.user.ini']);
        $observado = $local;
        $huellaOrigen = $esperado['.htaccess'] ?? '';
        if (($local['.htaccess'] ?? null) === $huellaHtaccess) {
            if (!array_key_exists($huellaOrigen, $sufijos)) {
                $sufijos[$huellaOrigen] = Sgce256SufijoHtaccess($htaccess, $huellaOrigen);
            }
            if ($sufijos[$huellaOrigen] !== null) { $observado['.htaccess'] = $huellaOrigen; }
        }
        $faltantes = array_keys(array_diff_key($esperado, $observado));
        $extras = array_keys(array_diff_key($observado, $esperado));
        $modificados = array_keys(array_diff_assoc(array_intersect_key($observado, $esperado), $esperado));
        $total = count($faltantes) + count($extras) + count($modificados);
        if ($total === 0) { $candidatos[] = $indice; }
        if ($mejor === null || $total < $mejor['total']) {
            $mejor = ['total' => $total, 'faltantes' => $faltantes, 'extras' => $extras, 'modificados' => $modificados];
        }
    }
    if (count($candidatos) === 1) { return [$candidatos[0], null]; }
    if ($mejor !== null) { unset($mejor['total']); }
    return [null, $mejor];
}

function Sgce256HuellasConfiguracion(array $archivos, array $ajustes): array
{
    foreach ($ajustes as $ruta => $huella) {
        if ($huella === null) { unset($archivos[$ruta]); }
        else { $archivos[$ruta] = $huella; }
    }
    return $archivos;
}

function Sgce256Objetivo(array $plan, int $indice, array $ajustes = []): array
{
    $perfil = $plan['origenes'][$indice];
    $objetivo = $plan['objetivo'];
    unset($objetivo['CHECKSUMS.sha256']);
    foreach ($perfil['conservar'] ?? [] as $ruta) {
        if (array_key_exists($ruta, $perfil['archivos'])) {
            $objetivo[$ruta] = $perfil['archivos'][$ruta];
        } else { unset($objetivo[$ruta]); }
    }
    $objetivo = Sgce256HuellasConfiguracion($objetivo, $ajustes);
    ksort($objetivo, SORT_STRING);
    $manifiesto = '';
    foreach ($objetivo as $ruta => $sha) { $manifiesto .= $sha . '  ' . $ruta . "\n"; }
    $objetivo['CHECKSUMS.sha256'] = hash('sha256', $manifiesto);
    return [$objetivo, $manifiesto];
}
