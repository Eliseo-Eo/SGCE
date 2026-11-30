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
$Buscar=trim((string)($_GET['Buscar']??''));
if((function_exists('mb_strlen')?mb_strlen($Buscar,'UTF-8'):strlen($Buscar))>100){$Buscar=substr($Buscar,0,100);}
$Datos=SgceActividadAdminDatos($Pdo,$Desde,$Hasta,'');
$Datos['Buscar']=$Buscar;
$Datos=SgceActividadPreparar($Datos,$_GET);
$Datos['SerieGrafica']=SgceActividadSerie($Pdo,$Datos['Opciones']['Grafica']);
$Datos['ResumenServidor']=SgceActividadResumenServidor($Pdo,$Datos['Opciones']['Grafica']);
$Datos['AlertasServidor']=SgceActividadAlertasServidor($Datos['UltimaMetrica']?:[],$Datos['SerieGrafica']);
$Datos['Infraestructura']=function_exists('SgceMetricasInfraestructura')?SgceMetricasInfraestructura($Pdo):[];
$RutaMetricas = defined('SGCE_STORAGE_DIR') ? SGCE_STORAGE_DIR : dirname(__DIR__) . '/storage';
$MemoriaActual = function_exists('SgceMetricasMemoria') ? SgceMetricasMemoria() : ['Total'=>0, 'Usada'=>0];
$DiscoActualTotal = @disk_total_space($RutaMetricas);
$DiscoActualLibre = @disk_free_space($RutaMetricas);
$ConexionesActuales = null;
try {
    $FilaConexiones = $Pdo->query("SHOW GLOBAL STATUS LIKE 'Threads_connected'")->fetch(PDO::FETCH_NUM);
    $ConexionesActuales = isset($FilaConexiones[1]) ? (int)$FilaConexiones[1] : null;
} catch (Throwable $E) {}
$Datos['LecturaActual'] = [
    'Sistema' => PHP_OS_FAMILY,
    'Conexiones' => $ConexionesActuales,
    'Carga' => function_exists('sys_getloadavg') ? (sys_getloadavg() ?: []) : [],
    'Ruta' => $RutaMetricas,
    'Cpu' => function_exists('SgceMetricasCpuPorcentaje') ? SgceMetricasCpuPorcentaje() : null,
    'Memoria' => $MemoriaActual,
    'DiscoTotal' => $DiscoActualTotal === false ? null : $DiscoActualTotal,
    'DiscoLibre' => $DiscoActualLibre === false ? null : $DiscoActualLibre,
];
extract($Datos,EXTR_OVERWRITE);
require dirname(__DIR__) . '/views/admin/actividad/Index.php';
