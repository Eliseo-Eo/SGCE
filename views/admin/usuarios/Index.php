<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require_once dirname(__DIR__, 3) . '/includes/SGCE_IconosPanel.php'; ?><?= SgceHeadConIconosPanel(SgceLayoutHeadBase('Usuarios y Roles | SGCE', $Pdo, ['assets/css/usuarios-botones-metalicos.css', 'assets/css/components/pagination.css', 'assets/css/components/filter-bars.css', 'assets/css/modules/config-users-layout.css', 'assets/css/components/admin-table-layout.css', 'assets/css/cuenta-seguridad.css', 'assets/css/sgce-reporting-ui.css'])) ?>
</head>
<body>
<div class="SgcePageWrap SgceModuleWrap SgceAdminShell SgceUsersPage">
    <div class="SgceHero mb-4">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">👥</span></div>
            <div>
                <h1>Usuarios y Roles</h1>
                <p>Alta, edición y control de acceso para administradores, maestros y personal escolar.</p>
            </div>
        </div>
        <div class="SgceHeroActions">
            <a href="Admin.php?Tab=inicio" class="SgceBtnVolverInicio" title="Volver al inicio" aria-label="Volver al inicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Volver al inicio</span></a>
        </div>
    </div>

    <?php if ($Mensaje !== ''): ?><div class="alert alert-success shadow-sm"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?= htmlspecialchars($Mensaje) ?></div><?php endif; ?>
    <?php if ($Error !== ''): ?><div class="alert alert-danger shadow-sm"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> <?= htmlspecialchars($Error) ?></div><?php endif; ?>
    <?php if (is_array($AccesoTemporal)): ?>
        <div class="alert alert-warning shadow-sm border-0 rounded-4">
            <div class="fw-black mb-1"><i class="fa-solid fa-key me-2" aria-hidden="true"></i> CONTRASEÑA TEMPORAL — SE MUESTRA UNA SOLA VEZ</div>
            <div class="mb-2"><?= htmlspecialchars($AccesoTemporal['NombreCompleto'] ?? '') ?> · <strong><?= htmlspecialchars($AccesoTemporal['Username'] ?? '') ?></strong></div>
            <code class="SgceTempPassword"><?= htmlspecialchars($AccesoTemporal['PasswordTemporal'] ?? '') ?></code>
            <div class="small mt-2 fw-semibold">Entrégala al usuario. Al iniciar sesión deberá registrar/verificar su correo y crear una contraseña personal.</div>
        </div>
    <?php endif; ?>

    <div class="StatsGrid SgceUsersStats">
        <?php foreach ($Roles as $Key => $Label): ?>
            <?php
                $IconoRol = match (strtolower((string)$Key)) {
                    'admin' => 'fa-user-gear',
                    'administrativo' => 'fa-briefcase',
                    'maestro' => 'fa-chalkboard-user',
                    default => 'fa-users',
                };
            ?>
            <div class="StatCard SgceUserRoleStat SgceUserRoleStat--<?= htmlspecialchars((string)$Key, ENT_QUOTES, 'UTF-8') ?>">
                <span><i class="fa-solid <?= htmlspecialchars($IconoRol, ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i><?= htmlspecialchars($Label) ?></span>
                <strong><?= (int)$Stats[$Key] ?></strong>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="CardPanel SgceUsersCreateCard">
        <h2><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">👤</span> Nuevo usuario</h2>
        <form method="POST" class="row g-3 SgceUsersCreateForm">
            <?= CampoCsrf() ?>
            <input type="hidden" name="Accion" value="CrearUsuario">
            <div class="col-lg-4">
                <label class="form-label">Nombre completo</label>
                <input type="text" name="NombreCompleto" class="form-control UpperInput" maxlength="140" required placeholder="NOMBRE COMPLETO">
            </div>
            <div class="col-lg-2">
                <label class="form-label">Usuario</label>
                <input type="text" name="Username" class="form-control" maxlength="80" required placeholder="usuario">
            </div>
            <div class="col-lg-2">
                <label class="form-label">Contraseña</label>
                <input type="password" name="Password" class="form-control" required placeholder="contraseña" autocomplete="new-password">
            </div>
            <div class="col-lg-2">
                <label class="form-label">Rol</label>
                <select name="Rol" class="form-select" data-sgce-select="neutral" aria-label="Rol del nuevo usuario" required>
                    <?php foreach ($Roles as $Key => $Label): ?>
                        <option value="<?= htmlspecialchars($Key) ?>"><?= htmlspecialchars($Label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 d-flex align-items-end">
                <button id="BtnGuardarUsuarioVerdeMetalico" class="BtnUserCreateSave BtnUsuarioGuardarMetalico w-100" type="submit"><span class="SgceColorIcon" aria-hidden="true">💾</span> Guardar</button>
            </div>
        </form>
    </div>

    <div class="CardPanel SgceUsersTableCard">
        <div class="SgceUsersTableHeader">
            <h2 class="mb-0"><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">📋</span> Usuarios registrados</h2>
            <form method="GET" class="FilterBar SgceUsersFilterBar">
                <input type="text" name="Buscar" value="<?= htmlspecialchars($Buscar) ?>" class="form-control" placeholder="Buscar nombre o usuario">
                <select name="Rol" class="form-select" data-sgce-select="neutral" aria-label="Filtrar por rol">
                    <option value="">Todos los roles</option>
                    <?php foreach ($Roles as $Key => $Label): ?>
                        <option value="<?= htmlspecialchars($Key) ?>" <?= $FiltroRol===$Key?'selected':'' ?>><?= htmlspecialchars($Label) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="Estado" class="form-select" data-sgce-select="neutral" aria-label="Filtrar por estado">
                    <option value="activos" <?= $FiltroEstado==='activos'?'selected':'' ?>>Activos</option>
                    <option value="inactivos" <?= $FiltroEstado==='inactivos'?'selected':'' ?>>Inactivos</option>
                    <option value="todos" <?= $FiltroEstado==='todos'?'selected':'' ?>>Todos</option>
                </select>
                <div class="SgceToolbarActions">
                    <button class="BtnFilter SgceActionApply" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i><span>Filtrar</span></button>
                    <?= SgceReporteBotones('usuarios', ['Buscar'=>$Buscar,'Rol'=>$FiltroRol,'Estado'=>$FiltroEstado]) ?>
                </div>
            </form>
        </div>

        <div class="SgceUsersSummary" aria-label="Resumen de resultados filtrados">
            <span class="SgceUsersSummaryTitle">Resultados filtrados</span>
            <span class="SgceUsersSummaryChip SgceUsersSummaryBlue"><i class="fa-solid fa-user-gear" aria-hidden="true"></i><strong><?= (int)($ResumenUsuarios['Administradores'] ?? 0) ?></strong> administradores</span>
            <span class="SgceUsersSummaryChip SgceUsersSummaryAmber"><i class="fa-solid fa-briefcase" aria-hidden="true"></i><strong><?= (int)($ResumenUsuarios['Administrativos'] ?? 0) ?></strong> administrativos</span>
            <span class="SgceUsersSummaryChip SgceUsersSummaryTeal"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i><strong><?= (int)($ResumenUsuarios['Maestros'] ?? 0) ?></strong> maestros</span>
            <span class="SgceUsersSummaryChip SgceUsersSummaryGreen"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><strong><?= (int)($ResumenUsuarios['Activos'] ?? 0) ?></strong> activos</span>
            <span class="SgceUsersSummaryChip SgceUsersSummaryGray"><i class="fa-solid fa-circle-minus" aria-hidden="true"></i><strong><?= (int)($ResumenUsuarios['Inactivos'] ?? 0) ?></strong> inactivos</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle UsuariosTable SgceUsersTable">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Cuenta</th>
                        <th>Rol</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($Usuarios as $U): ?>
                    <?php $FormEditar = 'FormEditarUsuario' . (int)$U['Id']; ?>
                    <tr>
                        <td>
                            <input form="<?= $FormEditar ?>" name="NombreCompleto" class="form-control form-control-sm UpperInput" maxlength="140" value="<?= htmlspecialchars($U['NombreCompleto']) ?>" required>
                        </td>
                        <td>
                            <input form="<?= $FormEditar ?>" name="Username" class="form-control form-control-sm" maxlength="80" value="<?= htmlspecialchars($U['Username']) ?>" required>
                        </td>
                        <td>
                            <?php if (!empty($U['Correo']) && !empty($U['CorreoVerificadoEn'])): ?>
                                <span class="SgceAccountStatus SgceAccountStatusOk" title="Correo verificado: <?= htmlspecialchars(SgceCuentaCorreoMascara((string)$U['Correo']), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Verificado</span>
                            <?php elseif ((int)($U['DebeCompletarCuenta'] ?? 0) === 1): ?>
                                <span class="SgceAccountStatus SgceAccountStatusPending" title="Activación de cuenta pendiente"><i class="fa-solid fa-clock" aria-hidden="true"></i> Pendiente</span>
                            <?php else: ?>
                                <span class="SgceAccountStatus SgceAccountStatusPending"><i class="fa-solid fa-envelope" aria-hidden="true"></i> Sin correo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <select form="<?= $FormEditar ?>" name="Rol" class="form-select form-select-sm" data-sgce-select="neutral" aria-label="Rol de <?= htmlspecialchars($U['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>" <?= ((int)$U['Id'] === (int)$UserSession['Id']) ? 'disabled' : '' ?>>
                                <?php foreach ($Roles as $Key => $Label): ?>
                                    <option value="<?= htmlspecialchars($Key) ?>" <?= $U['Rol']===$Key?'selected':'' ?>><?= htmlspecialchars($Label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ((int)$U['Id'] === (int)$UserSession['Id']): ?>
                                <input form="<?= $FormEditar ?>" type="hidden" name="Rol" value="<?= htmlspecialchars($U['Rol']) ?>">
                            <?php endif; ?>
                        </td>
                        <td class="text-center SgceUserStatusCell">
                            <label class="SgceSwitch <?= ((int)$U['Id'] === (int)$UserSession['Id']) ? 'IsDisabled' : '' ?>" title="<?= ((int)$U['Activo'] === 1) ? 'Usuario activo' : 'Usuario inactivo' ?>">
                                <input form="<?= $FormEditar ?>" class="SgceSwitchInput" type="checkbox" name="Activo" <?= ((int)$U['Activo'] === 1) ? 'checked' : '' ?> <?= ((int)$U['Id'] === (int)$UserSession['Id']) ? 'disabled' : '' ?>>
                                <span class="SgceSwitchSlider" aria-hidden="true"></span>
                                <span class="SgceSwitchText"><?= ((int)$U['Activo'] === 1) ? 'Activo' : 'Inactivo' ?></span>
                                <?php if ((int)$U['Id'] === (int)$UserSession['Id']): ?>
                                    <input form="<?= $FormEditar ?>" type="hidden" name="Activo" value="1">
                                <?php endif; ?>
                            </label>
                        </td>
                        <td class="text-center">
                            <div class="ActionsInline">
                                <form id="<?= $FormEditar ?>" method="POST">
                                    <?= CampoCsrf() ?>
                                    <input type="hidden" name="Accion" value="EditarUsuario">
                                    <input type="hidden" name="Id" value="<?= (int)$U['Id'] ?>">
                                    <button type="submit" class="BtnSmall BtnUserSave"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Modificar</button>
                                </form>
                                <?php if ((int)$U['Activo'] === 1 && (int)$U['Id'] !== (int)$UserSession['Id']): ?>
                                    <form method="POST">
                                        <?= CampoCsrf() ?>
                                        <input type="hidden" name="Accion" value="ReiniciarAcceso">
                                        <input type="hidden" name="Id" value="<?= (int)$U['Id'] ?>">
                                        <button type="submit" class="BtnSmall BtnReactivate SgceBtnWarning" title="Reiniciar acceso" data-sgce-confirm="delete" data-sgce-confirm-record="<?= htmlspecialchars($U['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>" data-sgce-confirm-title="REINICIAR ACCESO" data-sgce-confirm-subtitle="SEGURIDAD DE CUENTA" data-sgce-confirm-message="¿REINICIAR EL ACCESO DE ESTE USUARIO?" data-sgce-confirm-detail="Se invalidarán correo verificado, sesiones y enlaces pendientes. SGCE generará una contraseña temporal que se mostrará una sola vez." data-sgce-confirm-button="SÍ, REINICIAR" data-sgce-confirm-loading="REINICIANDO..." data-sgce-confirm-icon="fa-key"><i class="fa-solid fa-key" aria-hidden="true"></i> Reiniciar</button>
                                    </form>
                                <?php elseif ((int)$U['Activo'] === 1): ?>
                                    <button type="button" class="BtnSmall BtnReactivate SgceBtnWarning" disabled title="No puedes reiniciar el acceso de tu propia cuenta" aria-label="Reiniciar acceso: no disponible para tu propia cuenta"><i class="fa-solid fa-key" aria-hidden="true"></i> Reiniciar</button>
                                <?php endif; ?>
                                <?php if ((int)$U['Activo'] === 1): ?>
                                    <?php $FormBaja = 'FormBajaUsuario' . (int)$U['Id']; ?>
                                    <form id="<?= $FormBaja ?>" method="POST">
                                        <?= CampoCsrf() ?>
                                        <input type="hidden" name="Accion" value="DesactivarUsuario">
                                        <input type="hidden" name="Id" value="<?= (int)$U['Id'] ?>">
                                        <button type="submit" class="BtnSmall BtnDisable" data-sgce-confirm="delete" data-sgce-confirm-record="<?= htmlspecialchars($U['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>" data-sgce-confirm-title="DESACTIVAR USUARIO" data-sgce-confirm-subtitle="CONTROL DE ACCESO" data-sgce-confirm-message="¿DESEAS DESACTIVAR ESTE USUARIO?" data-sgce-confirm-detail="El usuario dejará de poder iniciar sesión, pero sus registros se conservarán en el sistema." data-sgce-confirm-button="SÍ, DESACTIVAR" data-sgce-confirm-loading="DESACTIVANDO..." data-sgce-confirm-icon="fa-user-slash" <?= ((int)$U['Id'] === (int)$UserSession['Id']) ? 'disabled' : '' ?>><i class="fa-solid fa-user-slash" aria-hidden="true"></i> Desactivar</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST">
                                        <?= CampoCsrf() ?>
                                        <input type="hidden" name="Accion" value="ReactivarUsuario">
                                        <input type="hidden" name="Id" value="<?= (int)$U['Id'] ?>">
                                        <button type="submit" class="BtnSmall BtnReactivate"><i class="fa-solid fa-user-check" aria-hidden="true"></i> Reactivar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$Usuarios): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No hay usuarios con esos filtros.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?= SgceRenderPager('PagUsuarios', $Pagina, $TotalUsuarios, $PorPagina) ?>
    </div>
</div>

<?= SgceLayoutSharedJs(['assets/js/admin/AdminSearchableSelects.js']) ?>
</body>
</html>
