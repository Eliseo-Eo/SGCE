<?php
define('SGCE_APP', true);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/SGCE_Progreso.php';

header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

// La petición que escribe el progreso ya valida permisos y CSRF donde corresponde.
// La lectura exige la misma cookie y el identificador aleatorio de la operación.
$Ruta = SgceRutaEstadoOperacion();
$Estado = $Ruta === null ? false : @file_get_contents($Ruta);
if ($Estado === false) {
    http_response_code(204);
    exit;
}
echo $Estado;
