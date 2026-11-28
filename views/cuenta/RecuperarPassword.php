<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html><html lang="es"><head><?= SgceLayoutHeadBase('Recuperar contraseña | SGCE', $Pdo, ['assets/css/cuenta-seguridad.css']) ?></head><body class="SgceAccountPage">
<main class="container py-5"><div class="SgceAccountShell"><section class="SgceAccountCard">
<div class="SgceAccountHead"><h1><i class="fa-solid fa-key me-2"></i> Recuperar contraseña</h1><p>El enlace se enviará al correo verificado de la cuenta indicada.</p></div>
<div class="SgceAccountBody">
<?php if ($Mensaje): ?><div class="SgceAccountAlert SgceAccountAlertSuccess"><?= HGlobal($Mensaje) ?></div><?php endif; ?>
<?php if ($Error): ?><div class="SgceAccountAlert SgceAccountAlertDanger"><?= HGlobal($Error) ?></div><?php endif; ?>
<div class="SgceAccountAlert SgceAccountAlertInfo">Escribe el <strong>usuario</strong>, por ejemplo <strong>Docente_KASM</strong> o <strong>Coordinador_KASM</strong>. Si ambas cuentas usan el mismo correo, cada enlace solo cambiará la cuenta solicitada.</div>
<form method="post" autocomplete="off"><?= CampoCsrf() ?><div><label class="form-label">Usuario SGCE</label><input class="form-control" name="Username" maxlength="80" required autocomplete="username" placeholder="Docente_TUS_SIGLAS"></div><button class="SgceAccountBtn SgceAccountBtnPrimary mt-3" type="submit"><i class="fa-solid fa-paper-plane"></i> Enviar enlace</button></form>
<div class="SgceAccountFooter"><a class="SgceAccountBtn SgceAccountBtnSecondary" href="index.php"><i class="fa-solid fa-arrow-left"></i> Volver al login</a></div>
</div></section></div></main><?= SgceLayoutSharedJs() ?></body></html>
