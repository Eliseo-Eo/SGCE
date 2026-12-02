<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';

$Mensaje = '';
$Error = '';
$ConfigCuenta = SgceObtenerConfiguracion($Pdo);
$RespuestaGenerica = 'Si el usuario existe, está activo y tiene un correo verificado, recibirá un enlace de recuperación.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    RequerirCsrfPost();
    $Username = trim((string)($_POST['Username'] ?? ''));
    $Ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if ($Username === '' || strlen($Username) > 80 || !preg_match('/^[a-zA-Z0-9._@-]{3,80}$/', $Username)) {
        $Mensaje = $RespuestaGenerica;
    } elseif (!RateLimitDisponible($Pdo, 'recuperar_password', $Username) || !RateLimitDisponible($Pdo, 'recuperar_password_ip', $Ip)) {
        $Mensaje = $RespuestaGenerica;
    } else {
        try {
            if (SgceCuentaSeguridadEsquemaDisponible($Pdo)) {
                $Stmt = $Pdo->prepare('SELECT Id, Username, NombreCompleto, Rol, Activo, Correo, CorreoVerificadoEn, DebeCompletarCuenta FROM Usuarios WHERE Username = ? AND Activo = 1 LIMIT 1');
                $Stmt->execute([$Username]);
                $Usuario = $Stmt->fetch();
                if ($Usuario && (int)$Usuario['DebeCompletarCuenta'] === 0 && SgceCuentaCorreoVerificado($Usuario) && SgceCuentaPuedeEmitirToken($Pdo, (int)$Usuario['Id'], 'RECUPERAR_PASSWORD', 4, 60)) {
                    SgceCuentaEnviarRecuperacion($Pdo, $Usuario);
                }
            }
        } catch (Throwable $E) {
            if (function_exists('SgceRegistrarErrorTecnico')) { SgceRegistrarErrorTecnico('RECUPERAR_PASSWORD_ENVIO', $E); }
        }
        RateLimitRegistrarFallo($Pdo, 'recuperar_password', $Username, 4, 15);
        RateLimitRegistrarFallo($Pdo, 'recuperar_password_ip', $Ip, 16, 15);
        $Mensaje = $RespuestaGenerica;
    }
}
require dirname(__DIR__) . '/views/cuenta/RecuperarPassword.php';
