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
$ConfigSistema = SgceObtenerConfiguracion($Pdo);
$NombreEscuelaLogin = trim((string)($ConfigSistema['NombreEscuela'] ?? 'SGCE'));

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    RequerirCsrfPost();

    $Username = trim((string)($_POST['Username'] ?? ''));
    $Ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $Password = (string)($_POST['Password'] ?? '');

    if (!empty($Username) && !empty($Password)) {

        if (!RateLimitDisponible($Pdo, 'login', $Username) ||
            !RateLimitDisponible($Pdo, 'login_ip', $Ip, 20, 15)) {
            $Error = 'Demasiados intentos. Espera 15 minutos e intenta nuevamente.';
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

            RateLimitRegistrarFallo($Pdo, 'login', $Username, 5, 15);
            RateLimitRegistrarFallo($Pdo, 'login_ip', $Ip, 20, 15);
            $Error = 'Usuario o contraseña incorrectos';

        }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
<?= SgceLayoutHeadBase($NombreEscuelaLogin . ' | Sistema escolar', $Pdo, ['assets/css/cuenta-seguridad.css']) ?>
</head>

<body class="LoginPage">

<div class="Overlay"></div>

<main id="contenido-principal" class="ContainerPrincipal">

    <div class="GridLogin">

        

        <div class="PanelIzquierdo">

            <div class="LogoSistema">
                <span class="SgceColorIcon" aria-hidden="true">🏫</span>
            </div>

            <h1 class="TituloSistema">
                <?= HGlobal($NombreEscuelaLogin) ?>
            </h1>

            <p class="SubtituloSistema">
                Sistema Integral de Gestión Escolar
            </p>

            <p class="DescripcionSistema">

                Plataforma profesional para la administración académica,
                control escolar, asistencia, evaluación de alumnos,
                generación de reportes y seguimiento docente.

            </p>

            <div class="Caracteristicas">

                <div class="CardCaracteristica">

                    <div class="IconoCaracteristica">
                        <span class="SgceColorIcon" aria-hidden="true">🎓</span>
                    </div>

                    <div class="TituloCaracteristica">
                        Calificaciones
                    </div>

                    <div class="TextoCaracteristica">
                        Control y evaluación académica en tiempo real.
                    </div>

                </div>

                <div class="CardCaracteristica">

                    <div class="IconoCaracteristica">
                        <span class="SgceColorIcon" aria-hidden="true">📅</span>
                    </div>

                    <div class="TituloCaracteristica">
                        Asistencias
                    </div>

                    <div class="TextoCaracteristica">
                        Registro rápido e intuitivo de asistencia.
                    </div>

                </div>

                <div class="CardCaracteristica">

                    <div class="IconoCaracteristica">
                        <span class="SgceColorIcon" aria-hidden="true">📄</span>
                    </div>

                    <div class="TituloCaracteristica">
                        Reportes PDF
                    </div>

                    <div class="TextoCaracteristica">
                        Exportaciones profesionales automáticas.
                    </div>

                </div>

                <div class="CardCaracteristica">

                    <div class="IconoCaracteristica">
                        <span class="SgceColorIcon" aria-hidden="true">🛡️</span>
                    </div>

                    <div class="TituloCaracteristica">
                        Seguridad
                    </div>

                    <div class="TextoCaracteristica">
                        Acceso protegido y sesiones seguras.
                    </div>

                </div>

            </div>

        </div>

        

        <div class="PanelDerecho">

            <div class="LoginHeader">

                <div class="LoginIcon">
                    <span class="SgceColorIcon" aria-hidden="true">🎓</span>
                </div>

                <h2 class="TituloLogin">
                    Bienvenido
                </h2>

                <p class="SubtituloLogin">
                    Inicia sesión para acceder al sistema
                </p>

            </div>

            <?php if($Error): ?>

                <div class="AlertError">

                    <i class="fa-solid fa-circle-exclamation me-2" aria-hidden="true"></i>

                    <?= HGlobal($Error) ?>

                </div>

            <?php endif; ?>

            <form method="POST">
                    <?php echo CampoCsrf(); ?>

                <div class="InputContainer">

                    <label class="InputLabel">
                        Usuario
                    </label>

                    <div class="input-group InputGroupCustom">

                        <span class="InputIcon">
                            <span class="SgceColorIcon" aria-hidden="true">👤</span>
                        </span>

                        <input
                            type="text"
                            name="Username"
                            class="form-control InputCustom TextoLibre"
                            placeholder="INGRESA TU USUARIO"
                            required
                        >

                    </div>

                </div>

                <div class="InputContainer">

                    <label class="InputLabel">
                        Contraseña
                    </label>

                    <div class="input-group InputGroupCustom">

                        <span class="InputIcon">
                            <span class="SgceColorIcon" aria-hidden="true">🔒</span>
                        </span>

                        <input
                            type="password"
                            name="Password"
                            id="PasswordLogin"
                            class="form-control InputCustom TextoLibre"
                            placeholder="CONTRASEÑA"
                            required
                        >

                        <button
                            type="button"
                            class="BtnVerPassword"
                            id="TogglePasswordLogin"
                            title="MOSTRAR U OCULTAR CONTRASEÑA"
                            aria-label="MOSTRAR U OCULTAR CONTRASEÑA"
                        >
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>

                    </div>

                </div>

                <button type="submit" class="btn BtnLogin w-100">

                    <span class="SgceColorIcon me-2" aria-hidden="true">➡️</span>

                    ACCEDER AL SISTEMA

                </button>

                <div class="text-center mt-3">
                    <a href="RecuperarPassword.php" class="SgceLoginRecoveryLink"><i class="fa-solid fa-key me-1" aria-hidden="true"></i> ¿Olvidaste tu contraseña?</a>
                </div>

            </form>

            <div class="BtnConsultaPublicaGrid">
                <a href="ConsultaPadre.php" class="BtnConsultaPadre BtnConsultaAsistencia">
                    <span class="SgceColorIcon" aria-hidden="true">📅</span>
                    <span>ASISTENCIAS</span>
                </a>
                <a href="ConsultaCalificaciones.php" class="BtnConsultaPadre BtnConsultaCalificaciones">
                    <span class="SgceColorIcon" aria-hidden="true">⭐</span>
                    <span>CALIFICACIONES</span>
                </a>
            </div>

            <div class="FooterLogin">

                <span class="SgceColorIcon" aria-hidden="true">💻</span>

                Plataforma Escolar Profesional · <?= HGlobal($NombreEscuelaLogin) ?>

            </div>

        </div>

    </div>

</main>






<?= SgceLayoutSharedJs(['assets/js/index.js'], true, true) ?>
</body>

</html>
