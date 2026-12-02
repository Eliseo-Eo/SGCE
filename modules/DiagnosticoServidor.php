<?php

use Sgce\Foundation\EstadoInstalacion;
use Sgce\Foundation\Path;
use Sgce\Foundation\Version;

if (!defined('SGCE_APP')) { http_response_code(403); exit; }
SgceExigirPermiso($UserSession ?? null, 'configuracion');
header('Cache-Control: no-store, private');
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    return;
}

$Resultados = [];
$Agregar = static function (string $Grupo, string $Verificacion, string $Estado, string $Resultado) use (&$Resultados): void {
    $Resultados[$Grupo][] = [
        'verificacion' => $Verificacion,
        'estado' => $Estado,
        'resultado' => $Resultado,
    ];
};
$Instalada = EstadoInstalacion::estado() === EstadoInstalacion::INSTALADA;
$EnMantenimiento = EstadoInstalacion::mantenimientoActivo()
    || is_file(Path::storage('restauracion.flag'));
$Agregar('SGCE', 'Versión del código', 'verde', Version::current());
$Agregar('SGCE', 'Integridad del arranque', $Instalada ? 'verde' : 'rojo', $Instalada
    ? 'Configuración identificada y marca de instalación presente.'
    : 'La configuración o la marca de instalación requieren revisión.');
$Agregar('SGCE', 'Mantenimiento', $EnMantenimiento ? 'amarillo' : 'verde', $EnMantenimiento ? 'Activo' : 'Inactivo');

$VersionSql = null;
try {
    $VersionSql = (string)$Pdo->query('SELECT VERSION()')->fetchColumn();
    $VersionBase = $Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'VersionSistema'")->fetchColumn();
    $Coincide = $VersionBase === Version::current();
    $Agregar('Base de datos', 'Conexión y versión registrada', $Coincide ? 'verde' : 'rojo', $Coincide
        ? 'Conexión activa y versión ' . Version::current() . ' confirmada.'
        : 'La versión registrada en la base requiere revisión.');
} catch (PDOException) {
    $Agregar('Base de datos', 'Conexión y versión registrada', 'rojo', 'La conexión dejó de responder durante el diagnóstico.');
}
if (is_string($VersionSql) && preg_match('/^(?:5\.5\.5-)?(\d+\.\d+\.\d+)/', $VersionSql, $CoincidenciasSql) === 1) {
    $MariaDb = stripos($VersionSql, 'mariadb') !== false;
    $Compatible = version_compare($CoincidenciasSql[1], $MariaDb ? '10.4.0' : '8.0.16', '>=');
    $Agregar('Base de datos', 'Motor y compatibilidad', $Compatible ? 'verde' : 'rojo', ($MariaDb ? 'MariaDB ' : 'MySQL ') . $CoincidenciasSql[1]);
} else {
    $Agregar('Base de datos', 'Motor y compatibilidad', 'gris', 'Versión sin identificar.');
}

$Agregar('PHP', 'Versión de PHP', PHP_VERSION_ID >= 80100 ? 'verde' : 'rojo', PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION);
foreach (['pdo', 'pdo_mysql', 'mbstring', 'zip', 'simplexml', 'fileinfo', 'iconv', 'json'] as $Extension) {
    $Cargada = extension_loaded($Extension);
    $Agregar('PHP', 'Extensión ' . $Extension, $Cargada ? 'verde' : 'rojo', $Cargada ? 'Disponible' : 'Falta habilitarla.');
}
foreach (['openssl', 'gd', 'dom', 'xml', 'ctype'] as $Extension) {
    $Cargada = extension_loaded($Extension);
    $Agregar('PHP', 'Extensión ' . $Extension, $Cargada ? 'verde' : 'amarillo', $Cargada ? 'Disponible' : 'No disponible.');
}
$Agregar('PHP', 'SAPI', 'verde', PHP_SAPI);

$EstadoOpcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
$OpcacheActivo = is_array($EstadoOpcache) && !empty($EstadoOpcache['opcache_enabled']);
$OpcachePuedeConsultarse = !extension_loaded('Zend OPcache') || !filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOL);
$Agregar('Rendimiento', 'OPcache', $OpcacheActivo ? 'verde' : ($OpcachePuedeConsultarse ? 'amarillo' : 'gris'), $OpcacheActivo
    ? 'Activo para PHP web.'
    : ($OpcachePuedeConsultarse ? 'Desactivado o sin extensión.' : 'PHP no permite consultar su estado.'));
$ApcuActivo = function_exists('apcu_enabled') && apcu_enabled();
$Agregar('Rendimiento', 'APCu', $ApcuActivo ? 'verde' : 'gris', $ApcuActivo ? 'Disponible en PHP web.' : 'No disponible en PHP web.');
$ClienteRedis = extension_loaded('redis');
$Agregar('Rendimiento', 'Redis', 'gris', $ClienteRedis ? 'Extensión disponible. Servicio y uso sin verificar.' : 'Extensión PHP ausente. Servicio sin verificar.');
$Zlib = filter_var(ini_get('zlib.output_compression'), FILTER_VALIDATE_BOOL);
$Agregar('Rendimiento', 'Compresión HTTP', $Zlib ? 'verde' : 'gris', $Zlib ? 'PHP tiene zlib activo.' : 'El proxy o servidor HTTP puede comprimir la respuesta.');
$Agregar('Rendimiento', 'Caché de HTTP', 'gris', 'Las cabeceras efectivas del proxy y de los recursos estáticos se comprueban desde el navegador.');

foreach ([
    'post_max_size' => 520 * 1024 * 1024,
    'upload_max_filesize' => 512 * 1024 * 1024,
    'memory_limit' => 192 * 1024 * 1024,
    'max_execution_time' => 180,
    'max_input_time' => 0,
] as $Parametro => $Minimo) {
    $Limite = ini_get($Parametro);
    if (!is_string($Limite) || preg_match('/^(-?[0-9]+)\s*([kmgt]?)$/iD', trim($Limite), $PartesLimite) !== 1) {
        $Agregar('Límites efectivos', $Parametro, 'gris', 'Sin valor comprobable.');
        continue;
    }
    $Factor = match (strtolower($PartesLimite[2])) {
        'k' => 1024,
        'm' => 1048576,
        'g' => 1073741824,
        't' => 1099511627776,
        default => 1,
    };
    $Valor = (int)$PartesLimite[1] * $Factor;
    $SinLimite = ($Parametro === 'memory_limit' && $Valor === -1)
        || (in_array($Parametro, ['post_max_size', 'max_execution_time'], true) && $Valor === 0);
    $Bajo = $Minimo > 0 && !$SinLimite && $Valor < $Minimo;
    $Agregar('Límites efectivos', $Parametro, $Bajo ? 'amarillo' : 'verde', $Bajo ? $Limite . ' · Por debajo del valor recomendado.' : $Limite);
}
$Espacio = @disk_free_space(Path::storage());
$Agregar('Límites efectivos', 'Almacenamiento de SGCE', $Espacio === false ? 'gris' : ($Espacio < 1073741824 ? 'amarillo' : 'verde'), $Espacio === false
    ? 'Espacio sin verificar.'
    : number_format($Espacio / 1073741824, 2, ',', '.') . ' GiB libres.');

foreach (SgceCronEstadosPanel($Pdo) as $Tarea) {
    [$Color, $Etiqueta] = match ($Tarea['EstadoVisual']) {
        'CORRECTO' => ['verde', 'Correcto'],
        'FALLO' => ['rojo', 'Falló'],
        'EJECUTANDO' => ['amarillo', 'En ejecución'],
        'ATRASADO' => ['amarillo', 'Atrasado'],
        default => ['gris', 'Sin ejecuciones'],
    };
    $Ultima = $Tarea['Datos']['Fin'] ?? $Tarea['Datos']['Inicio'] ?? '';
    $Marca = is_string($Ultima) && $Ultima !== '' ? strtotime($Ultima) : false;
    $Agregar('Tareas programadas', $Tarea['Nombre'], $Color, $Marca === false ? $Etiqueta : $Etiqueta . ' · ' . date('d/m/Y H:i:s', $Marca));
}

if (($_GET['DiagnosticoServidor'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="SGCE-diagnostico.json"');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
        echo json_encode(['generado_en' => date(DATE_ATOM), 'verificaciones' => $Resultados], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    return;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
    require dirname(__DIR__) . '/views/admin/configuracion/DiagnosticoServidor.php';
}
