<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= SgceLayoutHeadBase('Mi cuenta | SGCE', $Pdo, ['assets/css/cuenta-seguridad.css', 'assets/css/modules/area-docente.css', 'assets/css/modules/mi-cuenta.css']) ?>
</head>
<body class="SgceAccountPage SgceMiCuentaPage">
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
    <?php $CorreoVerificado = SgceCuentaCorreoVerificado($UsuarioCuenta); ?>
    <?php if ($Mensaje): ?>
        <div class="SgceAccountAlert SgceAccountAlertSuccess" role="status"><?= HGlobal($Mensaje) ?></div>
    <?php endif; ?>
    <?php if ($Error): ?>
        <div class="SgceAccountAlert SgceAccountAlertDanger" role="alert"><?= HGlobal($Error) ?></div>
    <?php endif; ?>

    <div class="SgceMiCuentaPaneles">
        <div class="SgceMiCuentaPerfilColumna">
            <section class="SgceAccountSection SgceMiCuentaPerfil" aria-labelledby="MiCuentaPerfilTitulo">
                <h2 id="MiCuentaPerfilTitulo"><i class="fa-solid fa-user" aria-hidden="true"></i> Perfil</h2>
                <?php
                $NombrePerfil = trim((string)$UsuarioCuenta['NombreCompleto']) ?: $UsuarioCuenta['Username'];
                preg_match_all('/(?:^|\s)(\p{L})/u', $NombrePerfil, $LetrasPerfil);
                $InicialesPerfil = mb_strtoupper(implode('', array_slice($LetrasPerfil[1] ?? [], 0, 2)), 'UTF-8');
                ?>
                <div class="SgceMiCuentaIdentidad">
                    <span class="SgceMiCuentaAvatar" aria-hidden="true">
                        <?php if ($InicialesPerfil !== ''): ?>
                            <?= HGlobal($InicialesPerfil) ?>
                        <?php else: ?>
                            <i class="fa-solid fa-user"></i>
                        <?php endif; ?>
                    </span>
                    <div class="SgceMiCuentaIdentidadDatos">
                        <strong class="SgceMiCuentaNombre"><?= HGlobal($NombrePerfil) ?></strong>
                        <dl class="SgceMiCuentaDatos">
                            <div>
                                <dt class="visually-hidden">Usuario</dt>
                                <dd><?= HGlobal($UsuarioCuenta['Username']) ?></dd>
                            </div>
                            <div>
                                <dt class="visually-hidden">Rol</dt>
                                <dd><span class="SgceMiCuentaRol"><?= HGlobal(SgceCuentaPerfilEtiqueta($UsuarioCuenta)) ?></span></dd>
                            </div>
                        </dl>
                    </div>
                </div>
                <dl class="SgceMiCuentaCorreoActual">
                    <dt><i class="fa-solid fa-envelope" aria-hidden="true"></i> Correo actual</dt>
                    <dd>
                        <span class="SgceAccountEmail"><?= HGlobal($UsuarioCuenta['Correo'] ?: 'Sin registrar') ?></span>
                        <?php if ($CorreoVerificado): ?>
                            <span class="SgceAccountStatus SgceAccountStatusOk"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verificado</span>
                        <?php else: ?>
                            <span class="SgceAccountStatus SgceAccountStatusPending"><i class="fa-solid fa-clock" aria-hidden="true"></i> Sin verificar</span>
                        <?php endif; ?>
                    </dd>
                </dl>
            </section>

            <section class="SgceAccountSection SgceAccountPassword" aria-labelledby="MiCuentaPasswordTitulo">
                <h2 id="MiCuentaPasswordTitulo"><i class="fa-solid fa-key" aria-hidden="true"></i> Cambiar contraseña</h2>
                <?php if ($CorreoVerificado): ?>
                    <p>Recibirás un enlace de un solo uso en tu correo verificado.</p>
                    <form method="post">
                        <?= CampoCsrf() ?>
                        <input type="hidden" name="Accion" value="CambiarPassword">
                        <button class="SgceAccountBtn SgceAccountBtnPrimary" type="submit">
                            <i class="fa-solid fa-envelope-circle-check" aria-hidden="true"></i> Enviar enlace
                        </button>
                    </form>
                <?php else: ?>
                    <p>Para recibir el enlace, primero registra y verifica un correo.</p>
                <?php endif; ?>
            </section>
        </div>

        <section class="SgceAccountSection SgceAccountMail" aria-labelledby="MiCuentaCorreoTitulo">
            <h2 id="MiCuentaCorreoTitulo"><i class="fa-solid fa-envelope" aria-hidden="true"></i> <?= $CorreoVerificado ? 'Cambiar correo' : 'Registrar correo' ?></h2>
            <p>Confirma la solicitud con tu contraseña actual. El nuevo correo quedará activo cuando verifiques el enlace que recibirás allí.</p>
            <?php if (!empty($UsuarioCuenta['CorreoPendiente'])): ?>
                <div class="SgceAccountAlert SgceAccountAlertInfo">
                    Correo pendiente de confirmar <strong><?= HGlobal(SgceCuentaCorreoMascara($UsuarioCuenta['CorreoPendiente'])) ?></strong>.
                    El correo actual seguirá vigente hasta que confirmes el nuevo.
                </div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
                <?= CampoCsrf() ?>
                <input type="hidden" name="Accion" value="CambiarCorreo">
                <div class="SgceAccountGrid2">
                    <div>
                        <label class="form-label" for="MiCuentaCorreo">Nuevo correo</label>
                        <input class="form-control" type="email" id="MiCuentaCorreo" name="Correo" maxlength="190" required autocomplete="email">
                    </div>
                    <div>
                        <label class="form-label" for="MiCuentaCorreoConfirmar">Confirmar nuevo correo</label>
                        <input class="form-control" type="email" id="MiCuentaCorreoConfirmar" name="CorreoConfirmar" maxlength="190" required autocomplete="email">
                    </div>
                </div>
                <div>
                    <label class="form-label" for="MiCuentaPasswordActual">Contraseña actual</label>
                    <input class="form-control" type="password" id="MiCuentaPasswordActual" name="PasswordActual" required autocomplete="current-password" maxlength="255">
                </div>
                <div class="SgceMiCuentaFormAcciones">
                    <button class="SgceAccountBtn SgceAccountBtnPrimary" type="submit">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Enviar verificación
                    </button>
                </div>
            </form>
        </section>
    </div>
</main>
<?= SgceLayoutSharedJs() ?>
</body>
</html>
