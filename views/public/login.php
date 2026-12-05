<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= SgceLayoutHeadBase($NombreEscuelaLogin . ' | Sistema escolar', $Pdo, ['assets/css/cuenta-seguridad.css']) ?>
</head>
<body class="SgceLoginPage">
<main id="contenido-principal" class="SgceLoginMain">
    <div class="SgceLoginShell">
        <section class="SgceLoginIntro" aria-labelledby="SgceLoginSchool">
            <div class="SgceLoginBrand">
                <span class="SgceLoginBrandIcon" aria-hidden="true"><i class="fa-solid fa-school"></i></span>
                <span><strong>SGCE</strong><small>COMUNIDAD ESCOLAR</small></span>
            </div>
            <div class="SgceLoginIntroText">
                <p class="SgceLoginIntroKicker">TU ESCUELA, EN UN SOLO LUGAR</p>
                <h1 id="SgceLoginSchool"><?= HGlobal($NombreEscuelaLogin) ?></h1>
                <p class="SgceLoginIntroSubtitle">Sistema Integral de Gestión Escolar</p>
                <p class="SgceLoginIntroDescription">Una forma clara de dar seguimiento a la vida académica de tu comunidad.</p>
            </div>
            <div class="SgceLoginFeatures" aria-label="Herramientas escolares">
                <div class="SgceLoginFeature"><span class="SgceLoginFeatureIcon SgceLoginFeatureIcon--blue" aria-hidden="true"><i class="fa-solid fa-book-open"></i></span><span><strong>Calificaciones</strong><small>Seguimiento académico</small></span></div>
                <div class="SgceLoginFeature"><span class="SgceLoginFeatureIcon SgceLoginFeatureIcon--green" aria-hidden="true"><i class="fa-solid fa-calendar-check"></i></span><span><strong>Asistencias</strong><small>Registro de clase</small></span></div>
                <div class="SgceLoginFeature"><span class="SgceLoginFeatureIcon SgceLoginFeatureIcon--amber" aria-hidden="true"><i class="fa-solid fa-chart-simple"></i></span><span><strong>Reportes</strong><small>Información escolar</small></span></div>
                <div class="SgceLoginFeature"><span class="SgceLoginFeatureIcon SgceLoginFeatureIcon--shield" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span><span><strong>Seguridad</strong><small>Acceso protegido</small></span></div>
            </div>
            <p class="SgceLoginIntroFoot"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Acceso para la comunidad educativa</p>
        </section>

        <section class="SgceLoginAccess" aria-labelledby="SgceLoginTitle">
            <div class="SgceLoginAccessHeading">
                <span class="SgceLoginWelcomeIcon" aria-hidden="true"><i class="fa-solid fa-graduation-cap"></i></span>
                <p class="SgceLoginAccessKicker"><?= $RecuperarServicio ? 'MANTENIMIENTO' : 'BIENVENIDO A SGCE' ?></p>
                <h2 id="SgceLoginTitle"><?= $ConfirmarRecuperacion ? 'Reabrir SGCE' : ($RecuperarServicio ? 'Acceso administrativo' : 'Iniciar sesión') ?></h2>
                <p><?= $ConfirmarRecuperacion ? 'Confirma que concluyó la revisión de datos y que el servicio puede volver a recibir usuarios.' : ($RecuperarServicio ? 'Valida tu cuenta de administrador para reabrir el servicio.' : 'Ingresa con tu cuenta de la escuela.') ?></p>
            </div>
            <?php if ($Error !== ''): ?>
                <div class="SgceLoginError" id="SgceLoginError" role="alert" tabindex="-1"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span><?= HGlobal($Error) ?></span></div>
            <?php endif; ?>
            <?php if ($ConfirmarRecuperacion): ?>
                <form class="SgceLoginForm" method="post" action="index.php?RecuperarServicio=1">
                    <?= CampoCsrf() ?>
                    <button type="submit" name="ReabrirServicio" value="1" class="SgceLoginSubmit SgceSemanticBtn SgceBtnSave"><i class="fa-solid fa-unlock" aria-hidden="true"></i><span>Confirmar y reabrir SGCE</span></button>
                </form>
                <div class="SgceLoginRecovery"><a href="index.php">Volver al estado del servicio</a></div>
            <?php else: ?>
            <form class="SgceLoginForm" method="post" action="<?= $RecuperarServicio ? 'index.php?RecuperarServicio=1' : 'index.php' ?>">
                <?= CampoCsrf() ?>
                <div class="SgceLoginField">
                    <label for="SgceLoginUsername">Usuario</label>
                    <div class="SgceLoginControl">
                        <i class="fa-regular fa-user SgceLoginControlIcon" aria-hidden="true"></i>
                        <input type="text" name="Username" id="SgceLoginUsername" value="<?= HGlobal($Username) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Escribe tu usuario" required>
                    </div>
                </div>
                <div class="SgceLoginField">
                    <label for="PasswordLogin">Contraseña</label>
                    <div class="SgceLoginControl">
                        <i class="fa-solid fa-lock SgceLoginControlIcon" aria-hidden="true"></i>
                        <input type="password" name="Password" id="PasswordLogin" autocomplete="current-password" placeholder="Escribe tu contraseña" required>
                        <button type="button" class="SgceLoginPasswordToggle" id="TogglePasswordLogin" hidden aria-controls="PasswordLogin" aria-pressed="false" aria-label="Mostrar contraseña" title="Mostrar contraseña"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="SgceLoginRecovery"><a href="<?= $RecuperarServicio ? 'index.php' : 'RecuperarPassword.php' ?>"><?= $RecuperarServicio ? 'Volver al estado del servicio' : '¿Olvidaste tu contraseña?' ?></a></div>
                <button type="submit" class="SgceLoginSubmit"><i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i><span><?= $RecuperarServicio ? 'Validar cuenta' : 'Iniciar sesión' ?></span></button>
            </form>
            <?php endif; ?>
            <?php if (!$RecuperarServicio): ?>
            <section class="SgceLoginFamily" aria-labelledby="SgceLoginFamilyTitle">
                <div class="SgceLoginDivider" aria-hidden="true"></div>
                <div class="SgceLoginFamilyHeading"><span class="SgceLoginFamilyIcon" aria-hidden="true"><i class="fa-solid fa-people-roof"></i></span><div><h3 id="SgceLoginFamilyTitle">Consulta para familias</h3><p>Revisa la información académica de tu alumno.</p></div></div>
                <div class="SgceLoginFamilyActions">
                    <a class="SgceLoginFamilyButton SgceLoginFamilyButton--attendance" href="ConsultaPadre.php"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i><span>Asistencias</span><i class="fa-solid fa-arrow-right SgceLoginFamilyArrow" aria-hidden="true"></i></a>
                    <a class="SgceLoginFamilyButton SgceLoginFamilyButton--grades" href="ConsultaCalificaciones.php"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i><span>Calificaciones</span><i class="fa-solid fa-arrow-right SgceLoginFamilyArrow" aria-hidden="true"></i></a>
                </div>
            </section>
            <?php endif; ?>
            <p class="SgceLoginFoot"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Plataforma de gestión escolar</p>
        </section>
    </div>
</main>
<?= SgceLayoutSharedJs(['assets/js/index.js'], false, false, []) ?>
</body>
</html>
