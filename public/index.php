<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';

$RecuperarServicio = \Sgce\Foundation\Restauracion::recuperacionActiva();
$ConfirmarRecuperacion = false;
$Error = '';

if ($RecuperarServicio) {
    $Ventana = \Sgce\Foundation\Restauracion::identidadVentana();
    $Autorizacion = $_SESSION['SgceRecuperarServicio'] ?? null;
    $ConfirmarRecuperacion = $Ventana !== null && is_array($Autorizacion)
        && $Autorizacion['ventana'] === $Ventana && $Autorizacion['vence'] >= time();
    if (!$ConfirmarRecuperacion) {
        unset($_SESSION['SgceRecuperarServicio']);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ReabrirServicio'])) {
        RequerirCsrfPost();
        if ($ConfirmarRecuperacion) {
            try {
                if (!\Sgce\Foundation\Restauracion::reservar()) {
                    throw new RuntimeException('Espera a que terminen las solicitudes y vuelve a intentar.');
                }
                $Stmt = $Pdo->prepare('SELECT Id, Rol, NombreCompleto, Password FROM Usuarios WHERE Id = ? AND Activo = 1');
                $Stmt->execute([$Autorizacion['id']]);
                $Administrador = $Stmt->fetch();
                if (!$Administrador || !SgcePuedeRespaldos($Administrador)
                    || !hash_equals($Autorizacion['credencial'], hash('sha256', (string)$Administrador['Password']))) {
                    unset($_SESSION['SgceRecuperarServicio']);
                    $ConfirmarRecuperacion = false;
                } else {
                    \Sgce\Foundation\Restauracion::cambiarVentana(false, $Ventana);
                    unset($_SESSION['SgceRecuperarServicio']);
                    RegistrarBitacora($Pdo, $Administrador, 'CERRAR_MANTENIMIENTO', 'SISTEMA', null, 'SERVICIO REABIERTO DESDE ACCESO ADMINISTRATIVO');
                    header('Location: index.php', true, 303);
                    exit;
                }
            } catch (PDOException $Excepcion) {
                http_response_code(503);
                $Error = 'No se pudo comprobar la autorización. Vuelve a intentar.';
                error_log('SGCE: no se pudo revalidar al administrador para la reapertura.');
            } catch (RuntimeException $Excepcion) {
                http_response_code(503);
                $Error = $Excepcion->getMessage();
            }
        }
        if (!$ConfirmarRecuperacion) {
            $Error = 'Vuelve a autenticarte para confirmar la reapertura.';
        }
    }
}

$UsuarioActivo = $RecuperarServicio ? false : VerificarSesionCookie($Pdo, true);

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

$Username = '';
$ConfigSistema = SgceObtenerConfiguracion($Pdo);
$NombreEscuelaLogin = trim((string)($ConfigSistema['NombreEscuela'] ?? 'SGCE'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!$RecuperarServicio || !isset($_POST['ReabrirServicio']))) {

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

            if ($User && SgcePasswordVerify($Password, $User['Password'])
                && (!$RecuperarServicio || SgcePuedeRespaldos($User))) {
                if ($RecuperarServicio) {
                    if ($Ventana === null) {
                        http_response_code(503);
                        $Error = 'La ventana de mantenimiento está cambiando. Vuelve a intentar.';
                        require dirname(__DIR__) . '/views/public/login.php';
                        exit;
                    }
                    RateLimitLimpiar($Pdo, 'login', $Username);
                    session_regenerate_id(true);
                    $_SESSION['SgceRecuperarServicio'] = [
                        'ventana' => $Ventana,
                        'id' => (int)$User['Id'],
                        'credencial' => hash('sha256', (string)$User['Password']),
                        'vence' => time() + 300,
                    ];
                    RegistrarBitacora($Pdo, $User, 'AUTENTICAR_MANTENIMIENTO', 'SISTEMA', null, 'CREDENCIALES ADMINISTRATIVAS VALIDADAS PARA LA REAPERTURA');
                    header('Location: index.php?RecuperarServicio=1', true, 303);
                    exit;
                }

                RateLimitLimpiar($Pdo, 'login', $Username);

                $Token = bin2hex(random_bytes(32));
                $TokenHash = SgceHashTokenSesion($Token);
                $HashVerificado = (string)$User['Password'];
                $HashActual = password_needs_rehash($HashVerificado, PASSWORD_DEFAULT)
                    ? SgcePasswordHash($Password) : $HashVerificado;
                // La cuenta puede cambiar mientras PHP verifica la contraseña.
                $Stmt = $Pdo->prepare('UPDATE Usuarios
                    SET Password = ?, SessionToken = ?, SessionTokenExpira = DATE_ADD(NOW(), INTERVAL 1 DAY)
                    WHERE Id = ? AND Activo = 1 AND BINARY Password = BINARY ? AND Rol = ?');
                $Stmt->execute([$HashActual, $TokenHash, (int)$User['Id'], $HashVerificado, $User['Rol']]);
                if ($Stmt->rowCount() !== 1) {
                    $Error = 'La cuenta cambió durante el acceso. Vuelve a iniciar sesión.';
                    require dirname(__DIR__) . '/views/public/login.php';
                    exit;
                }
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }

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
