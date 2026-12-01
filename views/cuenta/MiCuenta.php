<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= SgceLayoutHeadBase('Mi cuenta | SGCE', $Pdo, ['assets/css/cuenta-seguridad.css', 'assets/css/modules/area-docente.css']) ?>
</head>
<body class="SgceAccountPage">
<main class="SgcePageWrap SgceModuleWrap SgceDocenteShell">
    <header class="SgceHero SgceDocenteHero">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></div>
            <div>
                <h1>Mi cuenta</h1>
                <p>Correo, contraseña y recuperación de acceso.</p>
            </div>
        </div>
        <div class="SgceHeroActions SgceSesionAcciones">
            <a class="SgceSesionBoton" href="<?= HGlobal($Volver) ?>">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Volver</span>
            </a>
            <a class="SgceSesionBoton SgceSesionSalir" href="Logout.php" data-sgce-confirm="logout" data-sgce-confirm-title="CERRAR SESIÓN" data-sgce-confirm-subtitle="SALIDA DEL SISTEMA" data-sgce-confirm-message="¿REALMENTE DESEAS CERRAR SESIÓN?" data-sgce-confirm-detail="Se cerrará tu sesión actual y tendrás que iniciar sesión nuevamente para entrar al sistema." data-sgce-confirm-button="SÍ, CERRAR SESIÓN" data-sgce-confirm-loading="CERRANDO SESIÓN..." data-sgce-confirm-icon="fa-right-from-bracket">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span>Cerrar sesión</span>
            </a>
        </div>
    </header>
    <div class="SgceAccountCard">
        <div class="SgceAccountBody">
<?php if($Mensaje): ?><div class="SgceAccountAlert SgceAccountAlertSuccess"><?= HGlobal($Mensaje) ?></div><?php endif; ?><?php if($Error): ?><div class="SgceAccountAlert SgceAccountAlertDanger"><?= HGlobal($Error) ?></div><?php endif; ?>
<div class="SgceAccountIdentity"><div class="SgceAccountIdentityItem"><span>Usuario</span><strong><?= HGlobal($UsuarioCuenta['Username']) ?></strong></div><div class="SgceAccountIdentityItem"><span>Rol</span><strong><?= HGlobal(SgceCuentaPerfilEtiqueta($UsuarioCuenta)) ?></strong></div><div class="SgceAccountIdentityItem"><span>Nombre</span><strong><?= HGlobal($UsuarioCuenta['NombreCompleto']) ?></strong></div><div class="SgceAccountIdentityItem"><span>Correo</span><strong class="SgceAccountEmail"><?= HGlobal($UsuarioCuenta['Correo'] ?: 'SIN REGISTRAR') ?></strong><div class="mt-2"><?php if(SgceCuentaCorreoVerificado($UsuarioCuenta)): ?><span class="SgceAccountStatus SgceAccountStatusOk"><i class="fa-solid fa-circle-check"></i> Verificado</span><?php else: ?><span class="SgceAccountStatus SgceAccountStatusPending"><i class="fa-solid fa-clock"></i> Sin verificar</span><?php endif; ?></div></div></div>
<?php if(!empty($UsuarioCuenta['CorreoPendiente'])): ?><div class="SgceAccountAlert SgceAccountAlertInfo">Correo pendiente de confirmar: <strong><?= HGlobal(SgceCuentaCorreoMascara($UsuarioCuenta['CorreoPendiente'])) ?></strong>. El correo verificado actual seguirá vigente hasta confirmar el nuevo.</div><?php endif; ?>
<div class="SgceAccountSections"><section class="SgceAccountSection SgceAccountMail"><h2><i class="fa-solid fa-envelope me-2"></i><?= SgceCuentaCorreoVerificado($UsuarioCuenta)?'Cambiar correo':'Registrar correo' ?></h2><p>El nuevo correo reemplazará al actual después de verificar el enlace. Confirma el cambio con tu contraseña actual.</p><form method="post" autocomplete="off"><?= CampoCsrf() ?><input type="hidden" name="Accion" value="CambiarCorreo"><div class="SgceAccountGrid2"><div><label class="form-label">Nuevo correo</label><input class="form-control" type="email" name="Correo" maxlength="190" required autocomplete="email"></div><div><label class="form-label">Confirmar nuevo correo</label><input class="form-control" type="email" name="CorreoConfirmar" maxlength="190" required autocomplete="email"></div></div><div class="mt-3"><label class="form-label">Contraseña actual</label><input class="form-control" type="password" name="PasswordActual" required autocomplete="current-password" maxlength="255"><div class="SgceSecurityHint">Se utiliza únicamente para autorizar el cambio de correo; nunca se almacena en texto plano.</div></div><button class="SgceAccountBtn SgceAccountBtnPrimary mt-3" type="submit"><i class="fa-solid fa-paper-plane"></i> Enviar verificación</button></form></section>
<section class="SgceAccountSection SgceAccountPassword"><h2><i class="fa-solid fa-key me-2"></i>Cambiar contraseña</h2><p>Recibirás un enlace de un solo uso en tu correo verificado.</p><?php if(SgceCuentaCorreoVerificado($UsuarioCuenta)): ?><form method="post"><?= CampoCsrf() ?><input type="hidden" name="Accion" value="CambiarPassword"><button class="SgceAccountBtn SgceAccountBtnPrimary" type="submit"><i class="fa-solid fa-envelope-circle-check"></i> Enviar enlace para cambiar contraseña</button></form><?php else: ?><span class="SgceAccountStatus SgceAccountStatusDanger">Primero verifica un correo</span><?php endif; ?></section>
</div>
        </div>
    </div>
</main>
<?= SgceLayoutSharedJs() ?>
</body>
</html>
