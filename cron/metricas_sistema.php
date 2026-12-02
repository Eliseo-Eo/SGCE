<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

define('SGCE_APP', true);
require_once dirname(__DIR__) . '/config/Conexion.php';

$LockDir = defined('SGCE_STORAGE_DIR') ? SGCE_STORAGE_DIR . '/locks' : dirname(__DIR__) . '/storage/locks';
if (!is_dir($LockDir) && !@mkdir($LockDir,0775,true) && !is_dir($LockDir)) { fwrite(STDERR,"SGCE: no se pudo crear carpeta de locks.\n"); exit(1); }
$LockHandle = fopen($LockDir . '/metricas_sistema.lock','c');
if (!$LockHandle) { fwrite(STDERR,"SGCE: no se pudo abrir el lock de métricas.\n"); exit(1); }
if (!flock($LockHandle,LOCK_EX|LOCK_NB)) { echo "SGCE: métricas ya se están ejecutando.\n"; exit(0); }
$CronEstado = SgceCronEstadoIniciar($Pdo,'metricas_sistema');
try {
    $Resultado = SgceMetricasCapturar($Pdo);
    SgceCronEstadoFinalizar($Pdo,'metricas_sistema',$CronEstado,true,$Resultado,'Métricas registradas correctamente.');
    echo json_encode($Resultado,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $E) {
    SgceCronEstadoFinalizar($Pdo,'metricas_sistema',$CronEstado,false,null,$E->getMessage());
    $Codigo = function_exists('SgceRegistrarErrorTecnico') ? SgceRegistrarErrorTecnico('CRON_METRICAS_SISTEMA',$E) : 'sin-log';
    fwrite(STDERR,'SGCE: falló el cron de métricas. Código: ' . $Codigo . PHP_EOL);
    exit(1);
} finally {
    flock($LockHandle,LOCK_UN);
    fclose($LockHandle);
}
