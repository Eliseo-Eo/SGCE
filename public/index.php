<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';

$UsuarioActivo = VerificarSesionCookie($Pdo, true);

if ($UsuarioActivo) {
    if (function_exists('SgceCuentaRequiereActivacion') && SgceCuentaRequiereActivacion($UsuarioActivo)) {
        header('Location: ActivarCuenta.php');
        exit;
    }
    if (SgceTieneRol($UsuarioActivo, ['maestro'])) {
        header('Location: Maestro.php');
        exit;
    }

    if (SgceTieneRol($UsuarioActivo, ['admin','administrativo'])) {
        header('Location: Admin.php?Tab=inicio');
        exit;
    }
}

$Error = '';
$Username = '';
$ConfigSistema = SgceObtenerConfiguracion($Pdo);
$NombreEscuelaLogin = trim((string)($ConfigSistema['NombreEscuela'] ?? 'SGCE'));

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    RequerirCsrfPost();

    $Username = trim((string)($_POST['Username'] ?? ''));
    $Ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $Password = (string)($_POST['Password'] ?? '');

    if ($Username !== '' && $Password !== '') {
        $PermiteAcceso = false;
        try {
            $PermiteAcceso = RateLimitDisponible($Pdo, 'login', $Username, true)
                && RateLimitDisponible($Pdo, 'login_ip', $Ip, true);
            if ($PermiteAcceso) { RateLimitComprobarEscritura($Pdo, 'login_ip', $Ip); }
        } catch (Throwable $E) {
            $PermiteAcceso = false;
            error_log('SGCE: no fue posible comprobar el límite de intentos del inicio de sesión.');
            http_response_code(503);
            $Error = 'No fue posible comprobar la seguridad del acceso. Intenta más tarde o contacta a la escuela.';
        }

        if (!$PermiteAcceso) {
            if ($Error === '') { $Error = 'Demasiados intentos. Espera 15 minutos e intenta nuevamente.'; }
        } else {

            $TieneSeguridadCuentaLogin = function_exists('SgceCuentaSeguridadEsquemaDisponible') && SgceCuentaSeguridadEsquemaDisponible($Pdo);
            $CamposCuentaLogin = $TieneSeguridadCuentaLogin ? ', Correo, CorreoPendiente, CorreoVerificadoEn, DebeCompletarCuenta, PasswordCambiadaEn' : '';
            $Stmt = $Pdo->prepare('SELECT Id, Username, Password, NombreCompleto, Rol' . $CamposCuentaLogin . ' FROM Usuarios WHERE Username = ? AND Activo = 1 LIMIT 1');
            $Stmt->execute([$Username]);

            $User = $Stmt->fetch();

            if ($User && SgcePasswordVerify($Password, $User['Password'])) {

                RateLimitLimpiar($Pdo, 'login', $Username);

                if (password_needs_rehash((string)$User['Password'], PASSWORD_DEFAULT)) {
                    $NuevoHash = SgcePasswordHash($Password);
                    $StmtRehash = $Pdo->prepare('UPDATE Usuarios SET Password = ? WHERE Id = ? LIMIT 1');
                    $StmtRehash->execute([$NuevoHash, (int)$User['Id']]);
                }


                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }

                $Token = bin2hex(random_bytes(32));
                $TokenHash = SgceHashTokenSesion($Token);

                $Stmt = $Pdo->prepare("
                    UPDATE Usuarios
                    SET SessionToken = ?, SessionTokenExpira = DATE_ADD(NOW(), INTERVAL 1 DAY)
                    WHERE Id = ?
                ");

                $Stmt->execute([$TokenHash, $User['Id']]);

                if (function_exists('SgceActividadIniciarSesion')) {
                    SgceActividadIniciarSesion($Pdo, (int)$User['Id'], $TokenHash, 'index.php');
                }

                setcookie('AuthToken', $Token, [
                    'expires' => time() + 86400,
                    'path' => SgceCookiePath(),
                    'httponly' => true,
                    'samesite' => 'Strict',
                    'secure' => SgceCookieSecureObligatoria()
                ]);


                RegistrarBitacora($Pdo, $User, 'INICIO_SESION', 'Usuarios', $User['Id'], 'USUARIO INICIÓ SESIÓN');

                $RolDestino = SgceNormalizarRolSistema($User['Rol'] ?? '');
                if ($TieneSeguridadCuentaLogin && (int)($User['DebeCompletarCuenta'] ?? 0) === 1) {
                    header('Location: ActivarCuenta.php');
                } elseif ($RolDestino === 'maestro') {
                    header('Location: Maestro.php');
                } elseif (in_array($RolDestino, ['admin', 'administrativo'], true)) {
                    header('Location: Admin.php?Tab=inicio');
                } else {
                    header('Location: Logout.php');
                }

                exit;

            } else {

                try {
                    RateLimitRegistrarFallo($Pdo, 'login', $Username, 5, 15, true);
                    RateLimitRegistrarFallo($Pdo, 'login_ip', $Ip, 20, 15, true);
                    $Error = 'Usuario o contraseña incorrectos.';
                } catch (Throwable $E) {
                    error_log('SGCE: no fue posible registrar un intento de inicio de sesión.');
                    http_response_code(503);
                    $Error = 'No fue posible comprobar la seguridad del acceso. Intenta más tarde o contacta a la escuela.';
                }

            }
        }
    } else {
        $Error = 'Completa tu usuario y contraseña para continuar.';
    }
}

require dirname(__DIR__) . '/views/public/login.php';
