<?php

use Sgce\Foundation\CapacidadesServidor;
use Sgce\Foundation\Path;

define('SGCE_APP', true);
require_once __DIR__ . '/config/Conexion.php';
require_once __DIR__ . '/includes/SGCE_PlaneacionesExport.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'planeaciones', 'No tienes permiso para descargar planeaciones.');
if (SgceTieneRol($UserSession, ['maestro'])) { SgceDenegarAcceso('Los maestros solo pueden descargar sus propias planeaciones.'); }
if (!class_exists('ZipArchive')) { http_response_code(500); exit('El servidor requiere la extensión PHP zip.'); }
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

$Ciclo = SgceCicloActivo($Pdo);
$Oferta = SgceOfertaActiva($Pdo);
$CicloId = (int)($Ciclo['Id'] ?? 0);
$OfertaId = (int)($Oferta['Id'] ?? 0);
$Cantidad = SgceCantidadPlaneaciones($Pdo);
$Filtro = SgcePlaneacionesExportFiltros($_GET, $Cantidad);
$MaxArchivos = 2500;
$Filas = SgcePlaneacionesExportFilas($Pdo, $CicloId, $OfertaId, $Cantidad, $Filtro, true, $MaxArchivos + 1);
if (!$Filas) { http_response_code(404); exit('No existen archivos entregados con los filtros seleccionados.'); }
if (count($Filas) > $MaxArchivos) { http_response_code(413); exit('La descarga supera 2500 archivos. Reduce los filtros.'); }

$Rutas = [];
$Bytes = 0;
foreach ($Filas as $Indice => $Fila) {
    $Ruta = SgceResolverRutaPlaneacion((string)$Fila['ArchivoGuardado']);
    $Tamano = $Ruta === null ? false : @filesize($Ruta);
    if ($Tamano === false) { continue; }
    $Rutas[$Indice] = $Ruta;
    $Bytes += $Tamano;
    if ($Bytes > 1024 ** 3) {
        http_response_code(413);
        exit('Los archivos seleccionados superan 1 GiB. Reduce los filtros.');
    }
}

$DirTemporal = realpath(Path::storage('tmp_uploads'));
if ($DirTemporal === false || !is_writable($DirTemporal)) {
    http_response_code(500);
    exit('El almacenamiento temporal de SGCE requiere revisión.');
}
$Espacio = CapacidadesServidor::espacioLibre($DirTemporal);
// La reserva contempla documentos incompresibles y la estructura del ZIP.
if ($Espacio !== null && $Espacio < $Bytes + 8 * 1024 ** 2) {
    http_response_code(507);
    exit('El espacio temporal disponible es insuficiente. Reduce los filtros e intenta de nuevo.');
}
$RutaZip = @tempnam($DirTemporal, 'sgce_plan_zip_');
if ($RutaZip === false || dirname($RutaZip) !== $DirTemporal) {
    if (is_string($RutaZip)) { @unlink($RutaZip); }
    http_response_code(500);
    exit('No se pudo reservar el archivo temporal.');
}
register_shutdown_function(static function () use ($RutaZip): void { if (is_file($RutaZip)) { @unlink($RutaZip); } });
$Zip = new ZipArchive();
if ($Zip->open($RutaZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { @unlink($RutaZip); http_response_code(500); exit('No se pudo crear el ZIP temporal.'); }
$Manifest = fopen('php://temp', 'w+b');
fputcsv($Manifest, ['Planeación','Docente','Programa','Materia','Grupos','Estado','Fecha de entrega','Archivo','Resultado'], escape: '');
$Agregados = 0; $Omitidos = 0; $Usados = [];
foreach ($Filas as $Indice => $R) {
    $Ruta = $Rutas[$Indice] ?? null;
    if (!$Ruta) { $Omitidos++; fputcsv($Manifest, array_map('SgcePlaneacionesCsvSeguro', [$R['Numero'],$R['NombreCompleto'],$R['ProgramaNombre'],$R['MateriaNombre'],$R['Grupos'],$R['Estado'],$R['FechaActualizacion'],$R['ArchivoOriginal'],'ARCHIVO NO ENCONTRADO']), escape: ''); continue; }
    $Ext = strtolower((string)pathinfo((string)$R['ArchivoOriginal'], PATHINFO_EXTENSION));
    $Base = SgcePlaneacionesNombreSeguro((string)pathinfo((string)$R['ArchivoOriginal'], PATHINFO_FILENAME), 'planeacion');
    $Carpeta = 'Planeacion_' . str_pad((string)$R['Numero'], 2, '0', STR_PAD_LEFT) . '/'
        . SgcePlaneacionesNombreSeguro((string)$R['NombreCompleto'], 'Docente') . '/'
        . SgcePlaneacionesNombreSeguro((string)$R['MateriaNombre'], 'Materia') . '/';
    $Destino = $Carpeta . $Base . ($Ext !== '' ? '.' . preg_replace('/[^a-z0-9]+/', '', $Ext) : '');
    $N = 2;
    $ClaveDestino = static fn(string $V): string => function_exists('mb_strtolower') ? mb_strtolower($V, 'UTF-8') : strtolower($V);
    while (isset($Usados[$ClaveDestino($Destino)])) { $Destino = $Carpeta . $Base . '_' . $N++ . ($Ext !== '' ? '.' . preg_replace('/[^a-z0-9]+/', '', $Ext) : ''); }
    $Usados[$ClaveDestino($Destino)] = true;
    $FilaManifest = array_map('SgcePlaneacionesCsvSeguro', [$R['Numero'],$R['NombreCompleto'],$R['ProgramaNombre'],$R['MateriaNombre'],$R['Grupos'],$R['Estado'],$R['FechaActualizacion'],$R['ArchivoOriginal']]);
    if ($Zip->addFile($Ruta, $Destino)) {
        if (in_array($Ext, ['docx', 'xlsx', 'pptx'], true)) {
            $Zip->setCompressionName($Destino, ZipArchive::CM_STORE);
        }
        $Agregados++;
        fputcsv($Manifest, array_merge($FilaManifest, ['INCLUIDO']), escape: '');
    }
    else { $Omitidos++; fputcsv($Manifest, array_merge($FilaManifest, ['NO SE PUDO AGREGAR']), escape: ''); }
}
rewind($Manifest); $Zip->addFromString('MANIFIESTO.csv', (string)stream_get_contents($Manifest)); fclose($Manifest);
$Zip->addFromString('LEEME.txt', "SGCE " . \Sgce\Foundation\Version::current() . "\nCiclo: " . ($Ciclo['Nombre'] ?? 'activo') . "\nArchivos incluidos: {$Agregados}\nOmitidos: {$Omitidos}\nGenerado: " . date('d/m/Y H:i:s') . "\n");
if (!$Zip->close()) { @unlink($RutaZip); http_response_code(500); exit('No se pudo finalizar el ZIP. Intenta con menos archivos.'); }
if ($Agregados <= 0 || !is_file($RutaZip) || filesize($RutaZip) <= 0) { @unlink($RutaZip); http_response_code(404); exit('No fue posible incluir archivos válidos en el ZIP. Revisa el manifiesto y el almacenamiento.'); }
RegistrarBitacora($Pdo, $UserSession, 'DESCARGAR_PLANEACIONES_ZIP', 'Planeaciones', null, 'INCLUIDOS=' . $Agregados . '; OMITIDOS=' . $Omitidos . '; NUMERO=' . ($Filtro['Numero'] ?: 'TODAS'));
$Nombre = 'SGCE_Planeaciones_' . ($Filtro['Numero'] ? 'No_' . $Filtro['Numero'] : 'Todas') . '_' . date('Ymd_His') . '.zip';
if (ob_get_length()) { ob_end_clean(); }
header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="' . $Nombre . '"'); header('Content-Length: ' . filesize($RutaZip)); header('Cache-Control: private, no-store, max-age=0');
readfile($RutaZip); @unlink($RutaZip); exit;
