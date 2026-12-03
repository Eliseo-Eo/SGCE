<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/admin/ActividadAdminService.php';
require_once dirname(__DIR__) . '/services/admin/ActividadPresentacion.php';
$UserSession=VerificarSesionCookie($Pdo);
if(!$UserSession){header('Location: index.php');exit;}
if(!SgcePuedeVerActividad($UserSession)){SgceDenegarAcceso('Solo el administrador puede consultar actividad y rendimiento.');}
$Desde=trim((string)($_GET['Desde']??date('Y-m-d',strtotime('-29 days'))));
$Hasta=trim((string)($_GET['Hasta']??date('Y-m-d')));
$SoloDetalle = ($_GET['VistaDetalle'] ?? '') === 'fragmento';
$Datos = SgceActividadAdminDatos($Pdo, $Desde, $Hasta, $_GET, SoloDetalle: $SoloDetalle);
$DetalleActividad = SgceActividadDetalleSeleccionado($Pdo, $Datos, $_GET);
if ($SoloDetalle) {
    header('Cache-Control: no-store');
    if ($DetalleActividad === null) {
        http_response_code(404);
        exit;
    }
    $Desde = $Datos['Desde'];
    $Hasta = $Datos['Hasta'];
    require dirname(__DIR__) . '/views/admin/actividad/Detalle.php';
    exit;
}
$Datos['SerieGrafica']=SgceActividadSerie($Pdo,$Datos['Opciones']['Grafica']);
$Datos['ResumenServidor']=SgceActividadResumenServidor($Pdo,$Datos['Opciones']['Grafica']);
$Datos['AlertasServidor']=SgceActividadAlertasServidor($Datos['UltimaMetrica']?:[],$Datos['SerieGrafica']);
$MetadatosServidor = SgceMetricasMetadatosCron($Pdo);
$Datos['MetadatosServidor'] = (string)($MetadatosServidor['MuestraId'] ?? '') === (string)($Datos['UltimaMetrica']['Id'] ?? '')
    ? $MetadatosServidor : [];
extract($Datos,EXTR_OVERWRITE);
require dirname(__DIR__) . '/views/admin/actividad/Index.php';
