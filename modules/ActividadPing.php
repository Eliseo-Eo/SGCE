<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit; }
require_once dirname(__DIR__) . '/config/Conexion.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo '{"ok":false}'; exit; }
if (!ValidarCsrfToken($_POST['CsrfToken'] ?? '')) { http_response_code(403); echo '{"ok":false}'; exit; }
$Usuario = VerificarSesionCookie($Pdo);
if (!$Usuario) { http_response_code(401); echo '{"ok":false}'; exit; }
echo json_encode(['ok'=>true,'serverTime'=>date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
