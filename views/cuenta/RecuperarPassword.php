<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html><html lang="es"><head><?= SgceLayoutHeadBase('Recuperar contraseña | SGCE', $Pdo, ['assets/css/cuenta-seguridad.css']) ?></head><body class="SgceAccountPage SgceRecoveryPage">
<main class="container py-5"><div class="SgceAccountShell"><section class="SgceAccountCard">
<div class="SgceAccountHead"><span class="SgceRecoveryIcon"><i class="fa-solid fa-key" aria-hidden="true"></i></span><div><h1>Recuperar contraseña</h1><p>Te enviaremos un enlace al correo verificado de tu cuenta.</p></div></div>
<div class="SgceAccountBody">
<?php if ($Mensaje): ?><div class="SgceAccountAlert SgceAccountAlertSuccess"><?= HGlobal($Mensaje) ?></div><?php endif; ?>
<?php if ($Error): ?><div class="SgceAccountAlert SgceAccountAlertDanger"><?= HGlobal($Error) ?></div><?php endif; ?>
<form method="post" autocomplete="off">
    <?= CampoCsrf() ?>
    <div>
        <label class="form-label" for="SgceRecoveryUsername">Usuario SGCE</label>
        <input class="form-control" id="SgceRecoveryUsername" name="Username" maxlength="80" required
               autocomplete="username" aria-describedby="SgceRecoveryUsernameHint">
        <div class="SgceRecoveryHint" id="SgceRecoveryUsernameHint">Ejemplo: <strong>Docente_TUS_SIGLAS</strong></div>
    </div>
    <div class="SgceRecoveryActions">
        <a class="SgceAccountBtn SgceAccountBtnSecondary" href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al login</a>
        <button class="SgceAccountBtn SgceAccountBtnPrimary" type="submit"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Enviar enlace</button>
    </div>
</form>
</div></section></div></main><?= SgceLayoutSharedJs([], false, false, []) ?></body></html>
