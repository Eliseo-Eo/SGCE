<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
if (!SgceCuentaSeguridadEsquemaDisponible($Pdo)) { http_response_code(503); exit('La actualización de seguridad de cuentas todavía no ha sido aplicada.'); }
$UsuarioCuenta = SgceCuentaUsuarioPorId($Pdo, (int)$UserSession['Id']);
if (!$UsuarioCuenta) { header('Location: Logout.php'); exit; }
$Mensaje=''; $Error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    RequerirCsrfPost();
    $Accion=(string)($_POST['Accion'] ?? '');
    try {
        if ($Accion==='CambiarCorreo') {
            $Correo=trim((string)($_POST['Correo'] ?? ''));
            $Confirmar=trim((string)($_POST['CorreoConfirmar'] ?? ''));
            $PasswordActual=(string)($_POST['PasswordActual'] ?? '');
            if (!filter_var($Correo,FILTER_VALIDATE_EMAIL) || strlen($Correo)>190) { throw new InvalidArgumentException('Escribe un correo electrónico válido.'); }
            if (strcasecmp($Correo,$Confirmar)!==0) { throw new InvalidArgumentException('Los dos correos no coinciden.'); }
            if (!RateLimitDisponible($Pdo,'cambiar_correo_password',(string)$UsuarioCuenta['Id'])) { throw new RuntimeException('Se realizaron demasiados intentos. Espera unos minutos e intenta nuevamente.'); }
            if (!SgceCuentaPasswordActualValida($Pdo,(int)$UsuarioCuenta['Id'],$PasswordActual)) {
                RateLimitRegistrarFallo($Pdo,'cambiar_correo_password',(string)$UsuarioCuenta['Id'],5,15);
                throw new InvalidArgumentException('La contraseña actual no es correcta.');
            }
            RateLimitLimpiar($Pdo,'cambiar_correo_password',(string)$UsuarioCuenta['Id']);
            if (!RateLimitDisponible($Pdo,'cambiar_correo',(string)$UsuarioCuenta['Id']) || !SgceCuentaPuedeEmitirToken($Pdo,(int)$UsuarioCuenta['Id'],'CAMBIAR_CORREO',4,60)) { throw new RuntimeException('Se solicitaron demasiados cambios de correo. Espera antes de intentar nuevamente.'); }
            SgceCuentaEnviarCambioCorreo($Pdo,$UsuarioCuenta,$Correo);
            RateLimitRegistrarFallo($Pdo,'cambiar_correo',(string)$UsuarioCuenta['Id'],4,15);
            $Mensaje='Enviamos una verificación a ' . SgceCuentaCorreoMascara($Correo) . '. Tu correo actual no cambiará hasta que confirmes el nuevo.';
        } elseif ($Accion==='CambiarPassword') {
            if (!SgceCuentaCorreoVerificado($UsuarioCuenta)) { throw new Exception('Primero registra y verifica un correo electrónico.'); }
            if (!RateLimitDisponible($Pdo,'cambiar_password',(string)$UsuarioCuenta['Id']) || !SgceCuentaPuedeEmitirToken($Pdo,(int)$UsuarioCuenta['Id'],'CAMBIAR_PASSWORD',4,60)) { throw new Exception('Se solicitaron demasiados enlaces. Espera antes de intentar nuevamente.'); }
            SgceCuentaEnviarCambioPassword($Pdo,$UsuarioCuenta);
            RateLimitRegistrarFallo($Pdo,'cambiar_password',(string)$UsuarioCuenta['Id'],4,15);
            $Mensaje='Enviamos un enlace para cambiar la contraseña a ' . SgceCuentaCorreoMascara((string)$UsuarioCuenta['Correo']) . '.';
        } else { throw new Exception('Acción de cuenta inválida.'); }
        $UsuarioCuenta=SgceCuentaUsuarioPorId($Pdo,(int)$UserSession['Id']);
    } catch(Throwable $E) {
        $Codigo=function_exists('SgceRegistrarErrorTecnico')?SgceRegistrarErrorTecnico('MI_CUENTA_SEGURIDAD',$E):'';
        if ($E instanceof PDOException) {
            $Error='No fue posible completar la operación de cuenta en este momento.' . ($Codigo!==''?' Código: '.$Codigo:'');
        } else {
            $Error=$E->getMessage();
            if ($Codigo!=='' && str_contains(strtolower($Error),'servidor')) { $Error.=' Código: '.$Codigo; }
        }
    }
}
$Volver=SgceUrlInicioPorRol($UserSession);
require dirname(__DIR__) . '/views/cuenta/MiCuenta.php';
