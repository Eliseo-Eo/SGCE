<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

$Argumentos = $argv ?? [];
$Simulacion = in_array('--dry-run',$Argumentos,true);
$Fecha = null;
foreach ($Argumentos as $Argumento) {
    if (str_starts_with((string)$Argumento,'--date=')) { $Fecha = substr((string)$Argumento,7); }
}
if ($Fecha !== null && !$Simulacion) {
    fwrite(STDERR,'SGCE: --date solo puede utilizarse junto con --dry-run.' . PHP_EOL);
    exit(2);
}
if (in_array('--self-check',$Argumentos,true)) {
    $Base = dirname(__DIR__);
    foreach (['config/Conexion.php','includes/SGCE_RecordatoriosAcademicos.php','includes/SGCE_CalificacionesCalendario.php','storage/locks'] as $Ruta) {
        if (!file_exists($Base . '/' . $Ruta)) { fwrite(STDERR,'SGCE recordatorios: falta ' . $Ruta . PHP_EOL); exit(1); }
    }
    echo 'SGCE recordatorios: self-check OK' . PHP_EOL;
    exit(0);
}

define('SGCE_APP',true);
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_AvisosAcademicos.php';
$CronEstado = null;

$LockDir = dirname(__DIR__) . '/storage/locks';
if (!is_dir($LockDir) && !@mkdir($LockDir,0775,true) && !is_dir($LockDir)) { fwrite(STDERR,'SGCE: no se pudo crear storage/locks.' . PHP_EOL); exit(1); }
$Handle = fopen($LockDir . '/recordatorios_academicos.lock','c');
if (!$Handle) { fwrite(STDERR,'SGCE: no se pudo abrir el lock de recordatorios.' . PHP_EOL); exit(1); }
if (!flock($Handle,LOCK_EX|LOCK_NB)) { echo 'SGCE: recordatorios ya están en ejecución.' . PHP_EOL; exit(0); }
$DbLock = false;
$CodigoSalida = 0;
try {
    $StmtLock = $Pdo->query("SELECT GET_LOCK('sgce:cron:recordatorios',0)");
    $DbLock = ((string)$StmtLock->fetchColumn() === '1');
    if (!$DbLock) { throw new RuntimeException('Otra instancia ejecuta los recordatorios.'); }
    if (!$Simulacion) { $CronEstado = SgceCronEstadoIniciar($Pdo, 'recordatorios'); }
    $Resultado = SgceRecordatoriosEjecutar($Pdo,$Simulacion,$Fecha);
    if (!$Simulacion) {
        $Resultado['AvisosAcademicos'] = SgceAvisosAcademicosProcesar($Pdo);
        $Resultado['Fallidos'] += $Resultado['AvisosAcademicos']['Fallidos'];
    }
    if (!$Simulacion) { SgceCronEstadoFinalizar($Pdo, 'recordatorios', $CronEstado, (($Resultado['Fallidos'] ?? 0) === 0), $Resultado, (($Resultado['Fallidos'] ?? 0) > 0 ? 'La ejecución terminó con envíos fallidos.' : 'Recordatorios procesados correctamente.')); }
    echo json_encode($Resultado,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) . PHP_EOL;
    $CodigoSalida = (($Resultado['Fallidos'] ?? 0) > 0 ? 1 : 0);
} catch (Throwable $E) {
    if (!$Simulacion && is_array($CronEstado)) { SgceCronEstadoFinalizar($Pdo, 'recordatorios', $CronEstado, false, null, $E->getMessage()); }
    $Codigo = function_exists('SgceRegistrarErrorTecnico') ? SgceRegistrarErrorTecnico('CRON_RECORDATORIOS_ACADEMICOS',$E) : 'sin-log';
    fwrite(STDERR,'SGCE: falló el cron de recordatorios. Código: ' . $Codigo . PHP_EOL);
    $CodigoSalida = 1;
} finally {
    if ($DbLock) { try { $Pdo->query("SELECT RELEASE_LOCK('sgce:cron:recordatorios')"); } catch (Throwable $Ignore) {} }
    flock($Handle,LOCK_UN);
    fclose($Handle);
}
exit($CodigoSalida);
