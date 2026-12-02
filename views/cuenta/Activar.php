<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html><html lang="es"><head>
<?= SgceLayoutHeadBase('Activar cuenta | SGCE', $Pdo, ['assets/css/cuenta-seguridad.css']) ?>
</head><body class="SgceAccountPage">
<main class="container py-5"><div class="SgceAccountShell"><section class="SgceAccountCard">
<div class="SgceAccountHead"><h1><i class="fa-solid fa-shield-halved me-2" aria-hidden="true"></i> Protege tu cuenta</h1><p>Antes de continuar debes verificar un correo y crear tu contraseña personal.</p></div>
<div class="SgceAccountBody">
<?php if ($Mensaje): ?><div class="SgceAccountAlert SgceAccountAlertSuccess"><i class="fa-solid fa-circle-check me-2"></i><?= HGlobal($Mensaje) ?></div><?php endif; ?>
<?php if ($Error): ?><div class="SgceAccountAlert SgceAccountAlertDanger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= HGlobal($Error) ?></div><?php endif; ?>
<div class="SgceAccountIdentity"><div class="SgceAccountIdentityItem"><span>Usuario</span><strong><?= HGlobal($UsuarioCuenta['Username']) ?></strong></div><div class="SgceAccountIdentityItem"><span>Nombre</span><strong><?= HGlobal($UsuarioCuenta['NombreCompleto']) ?></strong></div></div>
<div class="SgceAccountAlert SgceAccountAlertInfo"><strong>¿Por qué te lo pedimos?</strong> El correo será tu medio de verificación para cambiar o recuperar la contraseña. Un mismo correo puede usarse en más de una cuenta SGCE.</div>
<?php $MotivoCorreo=''; if (!SgceCorreoDisponible($Pdo,$MotivoCorreo)): ?><div class="SgceAccountAlert SgceAccountAlertDanger">El envío de correo aún no está listo: <?= HGlobal($MotivoCorreo) ?> Contacta al administrador.</div><?php endif; ?>
<form method="post" autocomplete="off" data-sgce-single-submit="1"><?= CampoCsrf() ?>
<div class="SgceAccountGrid2"><div><label class="form-label">Correo electrónico</label><input class="form-control" type="email" name="Correo" maxlength="190" required autocomplete="email" value="<?= HGlobal($UsuarioCuenta['CorreoPendiente'] ?? '') ?>" placeholder="tu.correo@dominio.com"></div><div><label class="form-label">Confirma el correo</label><input class="form-control" type="email" name="CorreoConfirmar" maxlength="190" required autocomplete="email" value="<?= HGlobal($UsuarioCuenta['CorreoPendiente'] ?? '') ?>" placeholder="repite tu correo"></div></div>
<p class="SgceSecurityHint">No se considerará válido hasta que abras el enlace recibido. El enlace vence en 24 horas y no cambia nada solo por abrirlo.</p>
<button class="SgceAccountBtn SgceAccountBtnPrimary mt-3" type="submit" <?= !SgceCorreoDisponible($Pdo,$MotivoCorreo)?'disabled':'' ?>><i class="fa-solid fa-envelope-circle-check"></i> Enviar enlace de verificación</button>
</form>
<div class="SgceAccountFooter"><span></span><a class="SgceAccountBtn SgceAccountBtnSecondary" href="Logout.php" data-sgce-confirm="logout" data-sgce-confirm-title="CERRAR SESIÓN" data-sgce-confirm-subtitle="SALIDA DEL SISTEMA" data-sgce-confirm-message="¿REALMENTE DESEAS CERRAR SESIÓN?" data-sgce-confirm-detail="Se cerrará tu sesión actual y tendrás que iniciar sesión nuevamente para entrar al sistema." data-sgce-confirm-button="SÍ, CERRAR SESIÓN" data-sgce-confirm-loading="CERRANDO SESIÓN..." data-sgce-confirm-icon="fa-right-from-bracket"><i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión</a></div>
</div></section></div></main><?= SgceLayoutSharedJs(['assets/js/cuenta-seguridad.js']) ?></body></html>
