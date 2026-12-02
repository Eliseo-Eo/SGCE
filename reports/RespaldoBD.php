<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/config/Conexion.php';
$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'respaldos', 'Solo el administrador puede generar respaldos de la base de datos.');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

RegistrarBitacora($Pdo, $UserSession, 'GENERAR_RESPALDO', 'BASE_DE_DATOS', null, 'RESPALDO SQL DESCARGADO DESDE ADMIN');

require_once dirname(__DIR__) . '/includes/SGCE_Progreso.php';

$NombreArchivo = 'Respaldo_SGCE_' . date('Ymd_His') . '.sql';
$RutaTemporal = tempnam(sys_get_temp_dir(), 'sgce_sql_');
if ($RutaTemporal === false) { http_response_code(500); exit('No se pudo preparar el respaldo temporal.'); }

try {
    $Progreso = SgceRutaEstadoOperacion() !== null ? 'SgcePublicarProgreso' : null;
    if (!SgceCrearRespaldoSql($Pdo, $RutaTemporal, false, $Progreso)) {
        throw new RuntimeException('No se pudo generar el respaldo.');
    }
    clearstatcache(true, $RutaTemporal);
    $Tamano = filesize($RutaTemporal);
    $Flujo = fopen($RutaTemporal, 'rb');
    if ($Tamano === false || $Tamano <= 0 || $Flujo === false) {
        throw new RuntimeException('No se pudo abrir el respaldo generado.');
    }
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $NombreArchivo . '"');
    header('Content-Length: ' . $Tamano);
    header('Cache-Control: private, no-store');
    fpassthru($Flujo);
    fclose($Flujo);
} catch (Throwable $Error) {
    SgceRegistrarErrorTecnico('RESPALDO_SQL', $Error);
    if (!headers_sent()) { http_response_code(500); echo 'No se pudo generar un respaldo completo.'; }
} finally {
    @unlink($RutaTemporal);
}
