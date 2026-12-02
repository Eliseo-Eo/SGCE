<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';

$UserSession = VerificarSesionCookie($Pdo, true);
if (!$UserSession) { header('Location: index.php'); exit; }
if (!SgceCuentaSeguridadEsquemaDisponible($Pdo)) { http_response_code(503); exit('La actualización de seguridad de cuentas todavía no ha sido aplicada.'); }
if (!SgceCuentaRequiereActivacion($UserSession)) { header('Location: ' . SgceUrlInicioPorRol($UserSession)); exit; }

$UsuarioCuenta = SgceCuentaUsuarioPorId($Pdo, (int)$UserSession['Id']);
if (!$UsuarioCuenta) { header('Location: Logout.php'); exit; }
$Mensaje = '';
$Error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    RequerirCsrfPost();
    $Correo = trim((string)($_POST['Correo'] ?? ''));
    $CorreoConfirmar = trim((string)($_POST['CorreoConfirmar'] ?? ''));
    try {
        if (!filter_var($Correo, FILTER_VALIDATE_EMAIL) || strlen($Correo) > 190) { throw new Exception('Escribe un correo electrónico válido.'); }
        if (strcasecmp($Correo, $CorreoConfirmar) !== 0) { throw new Exception('Los dos correos no coinciden.'); }
        $RateKey = (string)$UsuarioCuenta['Id'];
        if (!RateLimitDisponible($Pdo, 'activar_cuenta', $RateKey) || !RateLimitDisponible($Pdo, 'activar_cuenta_ip', '')) {
            throw new Exception('Se solicitaron demasiados correos. Espera unos minutos e intenta nuevamente.');
        }
        if (!SgceCuentaPuedeEmitirToken($Pdo, (int)$UsuarioCuenta['Id'], 'ACTIVACION', 4, 60)) {
            throw new Exception('Ya se enviaron varios enlaces de activación durante la última hora. Espera antes de solicitar otro.');
        }
        SgceCuentaEnviarActivacion($Pdo, $UsuarioCuenta, $Correo);
        RateLimitRegistrarFallo($Pdo, 'activar_cuenta', $RateKey, 4, 15);
        RateLimitRegistrarFallo($Pdo, 'activar_cuenta_ip', '', 12, 15);
        $UsuarioCuenta = SgceCuentaUsuarioPorId($Pdo, (int)$UserSession['Id']);
        $Mensaje = 'Enviamos el enlace a ' . SgceCuentaCorreoMascara($Correo) . '. Revisa también la carpeta de correo no deseado.';
    } catch (Throwable $E) {
        $Codigo = function_exists('SgceRegistrarErrorTecnico') ? SgceRegistrarErrorTecnico('ACTIVAR_CUENTA_CORREO', $E) : '';
        if ($E instanceof PDOException) {
            $Error = 'No fue posible procesar la activación en este momento.' . ($Codigo !== '' ? ' Código: ' . $Codigo : '');
        } else {
            $Error = $E->getMessage() !== '' ? $E->getMessage() : 'No fue posible enviar el correo.';
            if ($Codigo !== '' && str_contains(strtolower($Error), 'servidor')) { $Error .= ' Código: ' . $Codigo; }
        }
    }
}

$ConfigCuenta = SgceObtenerConfiguracion($Pdo);
require dirname(__DIR__) . '/views/cuenta/Activar.php';
