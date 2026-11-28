<?php
define('SGCE_APP', true);
require_once __DIR__ . '/config/Conexion.php';
require_once __DIR__ . '/includes/SGCE_Reportes.php';
require_once __DIR__ . '/includes/SGCE_PlaneacionesExport.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'planeaciones', 'No tienes permiso para exportar planeaciones.');
if (SgceTieneRol($UserSession, ['maestro'])) { SgceDenegarAcceso('Los maestros solo pueden consultar sus propias planeaciones.'); }

$Ciclo = SgceCicloActivo($Pdo);
$Oferta = SgceOfertaActiva($Pdo);
$CicloId = (int)($Ciclo['Id'] ?? 0);
$OfertaId = (int)($Oferta['Id'] ?? 0);
$Cantidad = SgceCantidadPlaneaciones($Pdo);
$Filtro = SgcePlaneacionesExportFiltros($_GET, $Cantidad);
$FilasDb = SgcePlaneacionesExportFilas($Pdo, $CicloId, $OfertaId, $Cantidad, $Filtro, false);
$Filas = [];
foreach ($FilasDb as $R) {
    $FechaLimite = trim((string)($R['FechaCierre'] ?? ''));
    $FechaEntrega = trim((string)($R['FechaActualizacion'] ?? $R['FechaSubida'] ?? ''));
    $DiaEntrega = $FechaEntrega !== '' ? substr($FechaEntrega, 0, 10) : '';
    $DiaLimite = $FechaLimite !== '' ? substr($FechaLimite, 0, 10) : '';
    $Puntualidad = empty($R['Id']) ? 'PENDIENTE' : (($DiaLimite !== '' && $DiaEntrega > $DiaLimite) ? 'FUERA DE TIEMPO' : ($DiaLimite === '' ? 'SIN CALENDARIO' : 'A TIEMPO'));
    $Filas[] = [
        'Docente' => $R['NombreCompleto'], 'Programa' => $R['ProgramaNombre'], 'Materia' => $R['MateriaNombre'],
        'Grupos' => $R['Grupos'], 'Numero' => (int)$R['Numero'], 'Estado' => $R['Estado'],
        'Puntualidad' => $Puntualidad, 'Entrega' => $FechaEntrega ?: 'Sin entrega',
        'Archivo' => $R['ArchivoOriginal'] ?: 'Sin archivo', 'Version' => !empty($R['Id']) ? (int)$R['VersionArchivo'] : '',
        'Revisor' => $R['RevisorNombre'] ?: '—',
    ];
}
$Columnas = [
    ['key'=>'Docente','label'=>'Docente','excel_width'=>38,'pdf_width'=>125],
    ['key'=>'Programa','label'=>'Programa','excel_width'=>30,'pdf_width'=>75],
    ['key'=>'Materia','label'=>'Materia','excel_width'=>32,'pdf_width'=>100],
    ['key'=>'Grupos','label'=>'Grupos','excel_width'=>38,'pdf_width'=>115],
    ['key'=>'Numero','label'=>'No.','excel_width'=>9,'pdf_width'=>28],
    ['key'=>'Estado','label'=>'Estado','excel_width'=>16,'pdf_width'=>62],
    ['key'=>'Puntualidad','label'=>'Puntualidad','excel_width'=>20,'pdf_width'=>75],
    ['key'=>'Entrega','label'=>'Última entrega','excel_width'=>22,'pdf_width'=>82],
    ['key'=>'Archivo','label'=>'Archivo','excel_width'=>34,'pdf_width'=>100],
];
$Formato = SgceReporteFormato((string)($_GET['Formato'] ?? 'Pdf'));
if ($Formato === 'Pdf' && count($Filas) > 1800) { http_response_code(413); exit('El reporte es demasiado grande para PDF. Reduce los filtros o usa Excel.'); }
$Detalle = 'Ciclo ' . ($Ciclo['Nombre'] ?? 'activo') . ' · Planeación ' . ($Filtro['Numero'] ?: 'todas') . ' · ' . count($Filas) . ' registro(s)';
SgceReporteResponder($Pdo, $UserSession, $Formato, 'SEGUIMIENTO DE PLANEACIONES', SgceReporteSubtituloCiclo($Pdo, $Detalle), $Columnas, $Filas, 'SGCE_Planeaciones', 'L', 'Planeaciones', 'PLANEACIONES');
