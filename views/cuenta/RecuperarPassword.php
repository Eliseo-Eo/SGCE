<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html><html lang="es"><head><?= SgceLayoutHeadBase('Recuperar contraseña | SGCE', $Pdo, ['assets/css/cuenta-seguridad.css']) ?></head><body class="SgceAccountPage SgceRecoveryPage">
<main class="container py-5">
    <div class="SgceAccountShell">
        <section class="SgceAccountCard" aria-labelledby="SgceRecoveryTitle">
            <header class="SgceAccountHead">
                <span class="SgceRecoveryIcon" aria-hidden="true"><i class="fa-solid fa-key"></i></span>
                <div>
                    <h1 id="SgceRecoveryTitle">Recuperar contraseña</h1>
                    <p>Te enviaremos un enlace al correo verificado de tu cuenta.</p>
                </div>
            </header>

            <div class="SgceAccountBody">
                <?php if ($Mensaje): ?><div class="SgceAccountAlert SgceAccountAlertSuccess" role="status"><?= HGlobal($Mensaje) ?></div><?php endif; ?>
                <?php if ($Error): ?><div class="SgceAccountAlert SgceAccountAlertDanger" role="alert"><?= HGlobal($Error) ?></div><?php endif; ?>

                <div class="SgceAccountAlert SgceAccountAlertInfo SgceRecoveryGuide" id="SgceRecoveryUsernameHint">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <div>
                        <strong>Escribe tu usuario de SGCE</strong>
                        <p>Por ejemplo, <strong>Docente_KASM</strong>. El enlace corresponde únicamente a la cuenta solicitada.</p>
                    </div>
                </div>

                <form method="post" autocomplete="off">
                    <?= CampoCsrf() ?>
                    <label class="form-label" for="SgceRecoveryUsername">Usuario SGCE</label>
                    <div class="SgceRecoveryField">
                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                        <input class="form-control" id="SgceRecoveryUsername" name="Username" maxlength="80" required
                               autocomplete="username" placeholder="Docente_TUS_SIGLAS" aria-describedby="SgceRecoveryUsernameHint">
                    </div>
                    <div class="SgceRecoveryActions">
                        <a class="SgceAccountBtn SgceAccountBtnSecondary" href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio de sesión</a>
                        <button class="SgceAccountBtn SgceAccountBtnPrimary" type="submit"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Enviar enlace</button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</main>
<?= SgceLayoutSharedJs([], false, false, []) ?></body></html>
