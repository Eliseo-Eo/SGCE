<?php

use Sgce\Foundation\CapacidadesServidor;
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
$Agregar('SGCE', 'Revisión de entrega', 'verde', Version::REVISION);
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
foreach (['openssl', 'gd', 'dom', 'xml', 'ctype', 'zlib', 'bz2'] as $Extension) {
    $Cargada = extension_loaded($Extension);
    $Agregar('PHP', 'Extensión ' . $Extension, $Cargada ? 'verde' : 'neutro', $Cargada ? 'Disponible' : 'La extensión opcional está ausente.');
}
$Agregar('PHP', 'SAPI', 'verde', PHP_SAPI);

$EstadoOpcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
$OpcacheActivo = is_array($EstadoOpcache) && !empty($EstadoOpcache['opcache_enabled']);
$OpcacheHabilitado = filter_var(CapacidadesServidor::directiva('opcache.enable'), FILTER_VALIDATE_BOOLEAN);
$Agregar('Rendimiento', 'OPcache', $OpcacheActivo ? 'optimo' : ($OpcacheHabilitado ? 'gris' : 'neutro'), $OpcacheActivo
    ? 'Caché de código activa para esta petición.'
    : ($OpcacheHabilitado ? 'Habilitado en PHP. Estado de la caché sin verificar.' : 'Desactivado o sin extensión.'));
$ApcuActivo = function_exists('apcu_enabled') && apcu_enabled();
$EstadoApcu = $ApcuActivo ? 'verde' : (extension_loaded('apcu') && !function_exists('apcu_enabled') ? 'gris' : 'neutro');
$Agregar('Rendimiento', 'APCu', $EstadoApcu, $ApcuActivo
    ? 'Disponible en esta SAPI. La aplicación funciona sin APCu.'
    : 'Activación de APCu en esta SAPI sin confirmar.');
$ClienteRedis = extension_loaded('redis');
$Agregar('Rendimiento', 'Redis', 'gris', $ClienteRedis
    ? 'Extensión PHP disponible. Servicio y uso sin verificar.'
    : 'Extensión PHP ausente. Disponibilidad del servicio sin verificar.');
$Zlib = filter_var(CapacidadesServidor::directiva('zlib.output_compression'), FILTER_VALIDATE_BOOLEAN);
$Agregar('Rendimiento', 'Compresión HTTP', $Zlib ? 'verde' : 'gris', $Zlib
    ? 'Compresión zlib habilitada en PHP. Comprueba Content-Encoding en una respuesta.'
    : 'El servidor HTTP o proxy puede comprimir la respuesta. Comprueba Content-Encoding.');
$Agregar('Rendimiento', 'Caché HTTP', 'gris', 'Comprueba Cache-Control y Age en recursos estáticos desde el navegador.');
if (PHP_SAPI === 'fpm-fcgi') {
    $Agregar('PHP', 'Configuración del pool PHP-FPM', 'gris', 'PHP informa sus valores activos. Confirma el límite de trabajadores y el tiempo máximo del pool en el panel del servidor.');
}

foreach (['upload_max_filesize', 'post_max_size', 'memory_limit', 'max_file_uploads',
    'max_execution_time', 'max_input_time'] as $Parametro) {
    $Original = CapacidadesServidor::directiva($Parametro);
    $Valor = CapacidadesServidor::cantidadBytes($Original);
    $Detalle = match (true) {
        $Valor === null => 'Valor sin interpretar.',
        $Parametro === 'memory_limit' && $Valor === -1 => 'Sin tope por proceso en PHP (-1).',
        in_array($Parametro, ['post_max_size', 'upload_max_filesize', 'max_execution_time', 'max_input_time'], true) && $Valor === 0
            => 'Sin tope en esta directiva de PHP (0).',
        $Parametro === 'max_input_time' && $Valor === -1 => 'Usa el valor de max_execution_time (-1).',
        default => $Original,
    };
    $Agregar('Límites efectivos', $Parametro, $Valor === null ? 'gris' : 'verde', $Detalle);
}

$Subida = CapacidadesServidor::subidaPhp();
$Techo = $Subida['limite_bytes'];
$EstadoSubida = !$Subida['habilitada'] ? 'rojo' : ($Techo === null ? 'gris' : 'verde');
$Agregar('Carga de archivos', 'Techo teórico por archivo en PHP', $EstadoSubida, match (true) {
    !$Subida['habilitada'] => 'La carga multipart está deshabilitada en PHP.',
    $Techo === null => 'No se pudo determinar un techo finito para el archivo en PHP.',
    default => CapacidadesServidor::formatoBytes($Techo) . '. El cuerpo multipart requiere margen adicional dentro de post_max_size.',
});
if ($Subida['post_bytes'] !== null && $Subida['post_bytes'] <= ($Subida['archivo_bytes'] ?? 0)) {
    $Agregar('Carga de archivos', 'Margen para multipart', 'amarillo', 'El techo del cuerpo POST es igual o inferior al techo por archivo. Ajusta los valores si necesitas subir un archivo del tamaño máximo.');
}
$Agregar('Carga de archivos', 'Límite de toda la cadena HTTP', 'gris', 'Confirma el límite del sitio en Apache, Nginx y cualquier proxy o Cloudflare. Algunas operaciones tienen requisitos propios.');

$Recursos = CapacidadesServidor::recursosSistema();
$Cpus = $Recursos['cpus_logicas'];
$Cuota = $Recursos['cuota_cpu'];
$Agregar('Recursos del entorno', 'CPU lógicas por afinidad', $Cpus === null ? 'gris' : 'verde',
    $Cpus === null ? 'Afinidad del proceso sin verificar.' : (string)$Cpus);
$Agregar('Recursos del entorno', 'Cuota CPU visible en cgroups v2', $Cuota === null ? 'gris' : 'verde',
    $Cuota === null ? 'Sin cuota finita comprobada.' : number_format($Cuota, 2, ',', '.') . ' CPU equivalentes.');
foreach ([
    'RAM total visible en /proc' => $Recursos['ram_entorno_bytes'],
    'RAM estimada disponible en /proc' => $Recursos['ram_disponible_entorno_bytes'],
    'Tope de memoria visible en cgroups v2' => $Recursos['ram_cgroup_bytes'],
    'Margen de memoria observado en cgroups v2' => $Recursos['margen_cgroup_bytes'],
    'Espacio libre de almacenamiento de SGCE' => CapacidadesServidor::espacioLibre(Path::storage()),
    'Espacio libre para temporales de carga' => CapacidadesServidor::espacioTemporalSubida(),
] as $Recurso => $Bytes) {
    $Agregar('Recursos del entorno', $Recurso, $Bytes === null ? 'gris' : ($Bytes === 0 ? 'rojo' : 'verde'),
        $Bytes === null ? 'Valor sin verificar.' : CapacidadesServidor::formatoBytes($Bytes));
}
$Agregar('Recursos del entorno', 'Disponibilidad de memoria y disco', 'gris', 'El sistema, los demás servicios y las peticiones concurrentes comparten estos recursos. Puede haber cuotas adicionales.');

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

$EtiquetasEstado = ['optimo' => 'Óptimo', 'verde' => 'Adecuado', 'amarillo' => 'Mejorable',
    'rojo' => 'Limitado', 'neutro' => 'No disponible', 'gris' => 'No verificable'];
$Formato = $_GET['DiagnosticoServidor'] ?? '';
$Generado = new DateTimeImmutable();
$Archivo = 'SGCE-diagnostico';
$TiposExportacion = [
    'json' => ['application/json; charset=utf-8', '.json'],
    'pdf' => ['application/pdf', '.pdf'],
    'excel' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', '.xlsx'],
];

if (is_string($Formato) && isset($TiposExportacion[$Formato])) {
    [$Tipo, $Extension] = $TiposExportacion[$Formato];
    header('Content-Type: ' . $Tipo);
    header('Content-Disposition: attachment; filename="' . $Archivo . $Extension . '"');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') { return; }

if ($Formato === 'json') {
    echo json_encode(
        ['generado_en' => $Generado->format(DATE_ATOM), 'verificaciones' => $Resultados],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );
    return;
}

if (in_array($Formato, ['pdf', 'excel', 'imprimir'], true)) {
    $Titulo = 'Diagnóstico del servidor';
    $Subtitulo = 'SGCE ' . Version::current() . ' | Generado el ' . $Generado->format('d/m/Y H:i T');
    $Columnas = [
        ['key' => 0, 'label' => 'Sección', 'pdf_width' => 112, 'excel_width' => 24],
        ['key' => 1, 'label' => 'Comprobación', 'pdf_width' => 174, 'excel_width' => 34],
        ['key' => 2, 'label' => 'Estado', 'pdf_width' => 89, 'excel_width' => 19],
        ['key' => 3, 'label' => 'Resultado', 'pdf_width' => 345, 'excel_width' => 64],
    ];
    $Filas = [];
    foreach ($Resultados as $Grupo => $Comprobaciones) {
        foreach ($Comprobaciones as $Comprobacion) {
            $Filas[] = [
                $Grupo, $Comprobacion['verificacion'], $EtiquetasEstado[$Comprobacion['estado']], $Comprobacion['resultado'],
            ];
        }
    }
    $FormatoReporte = SgceReporteFormato($Formato);
    if ($FormatoReporte === 'Excel' && !class_exists(ZipArchive::class)) {
        header_remove('Content-Disposition');
        header('Content-Type: text/plain; charset=utf-8');
        http_response_code(503);
        echo 'Habilita la extensión ZIP de PHP para descargar el diagnóstico en Excel.';
        return;
    }
    SgceReporteSalida($Pdo, $FormatoReporte, $Titulo, $Subtitulo, $Columnas, $Filas, $Archivo,
        Hoja: 'Diagnóstico', SinCache: true);
}

require dirname(__DIR__) . '/views/admin/configuracion/DiagnosticoServidor.php';
