<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html><html lang="es"><head><?= SgceLayoutHeadBase('Nueva contraseña | SGCE', $Pdo, ['assets/css/cuenta-seguridad.css']) ?></head><body class="SgceAccountPage">
<main class="container py-5"><div class="SgceAccountShell"><section class="SgceAccountCard">
<div class="SgceAccountHead"><h1><i class="fa-solid fa-lock me-2"></i><?= $Tipo==='ACTIVACION'?'Activa tu cuenta':'Establece una nueva contraseña' ?></h1><p>El enlace solo se consume cuando confirmas el formulario.</p></div><div class="SgceAccountBody">
<?php if ($Exito): ?><div class="SgceAccountAlert SgceAccountAlertSuccess"><i class="fa-solid fa-circle-check me-2"></i><?= HGlobal($Exito) ?></div><a class="SgceAccountBtn SgceAccountBtnPrimary" href="index.php">Ir al inicio de sesión</a>
<?php elseif (!$InfoToken): ?><div class="SgceAccountAlert SgceAccountAlertDanger">El enlace es inválido, ya fue utilizado o ha vencido. Solicita uno nuevo.</div><a class="SgceAccountBtn SgceAccountBtnPrimary" href="<?= $Tipo==='ACTIVACION'?'index.php':'RecuperarPassword.php' ?>">Volver</a>
<?php else: ?>
<?php if ($Error): ?><div class="SgceAccountAlert SgceAccountAlertDanger"><?= HGlobal($Error) ?></div><?php endif; ?>
<div class="SgceAccountIdentity"><div class="SgceAccountIdentityItem"><span>Usuario</span><strong><?= HGlobal($InfoToken['Username']) ?></strong></div><div class="SgceAccountIdentityItem"><span>Correo verificado por el enlace</span><strong class="SgceAccountEmail"><?= HGlobal(SgceCuentaCorreoMascara($InfoToken['CorreoDestino'])) ?></strong></div></div>
<form method="post" action="RestablecerPassword.php" autocomplete="off" data-sgce-single-submit="1"><?= CampoCsrf() ?><input type="hidden" name="TokenSeguridad" value="<?= HGlobal($Token) ?>">
<div class="SgceAccountGrid2"><div><label class="form-label">Nueva contraseña</label><input class="form-control" type="password" name="Password" required minlength="8" autocomplete="new-password"></div><div><label class="form-label">Confirmar contraseña</label><input class="form-control" type="password" name="ConfirmarPassword" required minlength="8" autocomplete="new-password"></div></div>
<p class="SgceSecurityHint">Mínimo 8 caracteres, con mayúscula, minúscula, número y carácter especial.</p><button class="SgceAccountBtn SgceAccountBtnPrimary mt-3" type="submit"><i class="fa-solid fa-shield-halved"></i> Guardar contraseña</button></form>
<?php endif; ?>
</div></section></div></main><?= SgceLayoutSharedJs(['assets/js/cuenta-seguridad.js'], false, false, []) ?></body></html>
