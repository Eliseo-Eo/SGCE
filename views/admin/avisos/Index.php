<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require_once dirname(__DIR__, 3) . '/includes/SGCE_IconosPanel.php'; ?><?= SgceHeadConIconosPanel(SgceLayoutHeadBase('SGCE | Avisos', $Pdo, ['assets/css/sgce-admin-bundle.min.css'])) ?>
</head>
<body class="AvisosBody">

<main class="SgcePageWrap SgceModuleWrap SgceAdminShell AvisosWrap">

    <section class="SgceHero AvisosHero">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">📣</span></div>
            <div>
                <h1>AVISOS Y COMUNICADOS</h1>
                <p>Publica avisos para maestros, padres o todo el sistema.</p>
            </div>
        </div>
        <div class="SgceHeroActions">
            <a href="Admin.php?Tab=inicio" class="SgceBtnVolverInicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Volver al inicio</span></a>
        </div>
    </section>

    <?php if (isset($_SESSION['Mensaje'])): ?>
        <div class="alert alert-<?= HGlobal($_SESSION['MensajeTipo'] ?? 'success') ?> alert-dismissible fade show mb-4">
            <i class="fa-solid fa-circle-info me-2" aria-hidden="true"></i>
            <?= HGlobal($_SESSION['Mensaje']) ?>
            <?php unset($_SESSION['Mensaje'], $_SESSION['MensajeTipo']); ?>
            <button class="btn-close" data-bs-dismiss="alert" type="button" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <section class="AvisosLayout">
        <div class="SgceCard AvisosFormCard">
            <div class="SgceCardHeaderLine">
                <div class="SgceMiniIcon"><span class="SgceColorIcon" aria-hidden="true">➕</span></div>
                <div>
                    <h2>NUEVO AVISO</h2>
                    <p>Captura un comunicado y define a quién se mostrará.</p>
                </div>
            </div>

            <form method="POST" class="AvisosForm">
                <?php echo CampoCsrf(); ?>
                <input type="hidden" name="CrearAviso" value="1">

                <label for="CrearAvisoTitulo">TÍTULO</label>
                <input id="CrearAvisoTitulo" name="Titulo" maxlength="160" class="form-control" required placeholder="TÍTULO DEL AVISO" autocomplete="off">

                <label for="CrearAvisoPublico">PÚBLICO</label>
                <select id="CrearAvisoPublico" name="Publico" class="form-select" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-select-palette="publico">
                    <option value="TODOS">TODOS</option>
                    <option value="MAESTROS">MAESTROS</option>
                    <option value="PADRES">PADRES</option>
                </select>

                <label for="CrearAvisoMensaje">MENSAJE</label>
                <textarea id="CrearAvisoMensaje" name="Mensaje" class="form-control" rows="6" required placeholder="ESCRIBE EL COMUNICADO"></textarea>

                <p id="AvisoDestinoPublicacion" class="AvisoDestinoPublicacion" role="status" hidden></p>
                <button type="submit" class="SgceSemanticBtn BtnAvisoPublicar">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span>PUBLICAR AVISO</span>
                </button>
            </form>
        </div>

        <div class="SgceCard AvisosTableCard">
            <div class="SgceCardHeaderLine AvisosTableHeader AvisosTableHeaderClean">
                <div class="SgceMiniIcon"><span class="SgceColorIcon" aria-hidden="true">📋</span></div>
                <div>
                    <h2>AVISOS REGISTRADOS</h2>
                </div>
            </div>

            <div class="table-responsive AvisosTableResponsive">
                <table class="table align-middle AvisosTable">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Título</th>
                            <th>Público</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($Avisos as $A): ?>
                            <?php $AvisoId = (int)$A['Id']; ?>
                            <tr>
                                <td class="AvisoFecha"><?= HGlobal(date('d/m/Y H:i', strtotime($A['FechaCreacion']))) ?></td>
                                <td class="AvisoTituloTabla"><?= HGlobal($A['Titulo']) ?></td>
                                <td class="AvisoPublico">
                                    <span class="BadgePublico" data-publico="<?= HGlobal($A['Publico']) ?>"><?= HGlobal($A['Publico']) ?></span>
                                </td>
                                <td>
                                    <div class="SgceAccionesFila">
                                        <button type="button" class="SgceAccionFila SgceAccionEditar" data-bs-toggle="modal" data-bs-target="#ModalEditarAviso<?= $AvisoId ?>">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>EDITAR</span>
                                        </button>
                                        <button type="button" class="SgceAccionFila SgceAccionBaja" data-bs-toggle="modal" data-bs-target="#ModalEliminarAviso<?= $AvisoId ?>">
                                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i><span>ELIMINAR</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($Avisos)): ?>
                            <tr>
                                <td colspan="4" class="py-5 text-center text-muted fw-bold">SIN AVISOS REGISTRADOS.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?= SgceRenderPager('PagAvisos', $PaginaAvisos, $TotalAvisos, $PorPaginaAvisos) ?>
        </div>
    </section>
</main>
<?php foreach ($Avisos as $A): ?>
<?php
    $AvisoId = (int)$A['Id'];
?>

<div class="modal fade AvisoModal AvisoModalEdicion SgceModal" role="dialog" aria-modal="true" id="ModalEditarAviso<?= $AvisoId ?>" tabindex="-1" aria-hidden="true" aria-labelledby="TituloEditarAviso<?= $AvisoId ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable SgceModalDialog">
        <form method="POST" class="modal-content AvisoModalPanel SgceModalContent">
            <?= CampoCsrf() ?>
            <input type="hidden" name="EditarAviso" value="1">
            <input type="hidden" name="AvisoId" value="<?= $AvisoId ?>">

            <div class="modal-header AvisoModalHeader SgceModalHeader">
                <span class="AvisoModalIcono SgceModalIcon" aria-hidden="true"><i class="fa-solid fa-bullhorn"></i></span>
                <div class="SgceModalHeading"><span class="SgceModalEyebrow">Avisos y comunicados</span><h2 id="TituloEditarAviso<?= $AvisoId ?>" class="modal-title SgceModalTitle">Editar aviso</h2><span class="SgceModalContext"><?= HGlobal($A['Titulo']) ?></span></div>
                <button type="button" class="SgceModalClose" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>

            <div class="modal-body AvisoModalBody SgceModalBody">
                <div class="AvisoModalCampos">
                    <div class="AvisoModalCampo">
                        <label for="EditarAvisoTitulo<?= $AvisoId ?>">Título</label>
                        <input id="EditarAvisoTitulo<?= $AvisoId ?>" name="Titulo" class="form-control" maxlength="160" required value="<?= HGlobal($A['Titulo']) ?>">
                    </div>
                    <div class="AvisoModalCampo">
                        <label for="EditarAvisoPublico<?= $AvisoId ?>">Público</label>
                        <select id="EditarAvisoPublico<?= $AvisoId ?>" name="Publico" class="form-select" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-select-palette="publico">
                            <option value="TODOS" <?= $A['Publico'] === 'TODOS' ? 'selected' : '' ?>>TODOS</option>
                            <option value="MAESTROS" <?= $A['Publico'] === 'MAESTROS' ? 'selected' : '' ?>>MAESTROS</option>
                            <option value="PADRES" <?= $A['Publico'] === 'PADRES' ? 'selected' : '' ?>>PADRES</option>
                        </select>
                    </div>
                    <div class="AvisoModalCampo">
                        <label for="EditarAvisoMensaje<?= $AvisoId ?>">Mensaje</label>
                        <textarea id="EditarAvisoMensaje<?= $AvisoId ?>" name="Mensaje" class="form-control" rows="4" required><?= HGlobal($A['Mensaje']) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer AvisoModalFooter SgceModalFooter">
                <div class="AccionesModalAviso">
                    <button type="button" class="SgceSemanticBtn BtnAvisoCancelar SgceModalButton SgceModalButton--cancel" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>CANCELAR</span>
                    </button>
                    <button type="submit" class="SgceSemanticBtn BtnAvisoGuardar SgceModalButton SgceModalButton--primary">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <span>GUARDAR</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade AvisoModal AvisoModalBorrado SgceModal SgceModal--small SgceModal--danger" role="dialog" aria-modal="true" id="ModalEliminarAviso<?= $AvisoId ?>" tabindex="-1" aria-hidden="true" aria-labelledby="TituloEliminarAviso<?= $AvisoId ?>" aria-describedby="DetalleEliminarAviso<?= $AvisoId ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable SgceModalDialog">
        <form method="POST" class="modal-content AvisoModalPanel SgceModalContent">
            <?= CampoCsrf() ?>
            <input type="hidden" name="EliminarAviso" value="<?= $AvisoId ?>">

            <div class="modal-header AvisoModalHeader SgceModalHeader">
                <span class="AvisoModalIcono SgceModalIcon" aria-hidden="true"><i class="fa-solid fa-trash"></i></span>
                <div class="SgceModalHeading"><span class="SgceModalEyebrow">Avisos y comunicados</span><h2 id="TituloEliminarAviso<?= $AvisoId ?>" class="modal-title SgceModalTitle">Eliminar aviso</h2><span class="SgceModalContext">Revisa el aviso antes de confirmar.</span></div>
                <button type="button" class="SgceModalClose" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>

            <div class="modal-body AvisoModalBody SgceModalBody">
                <div id="DetalleEliminarAviso<?= $AvisoId ?>" class="AvisoModalDetalle">
                    <div class="SgceModalBanner"><i class="fa-solid fa-triangle-exclamation SgceModalBannerIcon" aria-hidden="true"></i><p class="AvisoModalAdvertencia">El aviso se borrará permanentemente de la lista y de los comunicados.</p></div>
                    <div class="SgceModalRecord"><i class="fa-solid fa-file-lines" aria-hidden="true"></i><strong class="AvisoModalNombre"><?= HGlobal($A['Titulo']) ?></strong></div>
                </div>
            </div>

            <div class="modal-footer AvisoModalFooter SgceModalFooter">
                <div class="AccionesModalAviso">
                    <button type="button" class="SgceSemanticBtn BtnAvisoCancelar SgceModalButton SgceModalButton--cancel" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>CANCELAR</span>
                    </button>
                    <button type="submit" class="SgceSemanticBtn BtnAvisoEliminar SgceModalButton SgceModalButton--primary">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        <span>SÍ, ELIMINAR</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>
<?= SgceLayoutSharedJs(['assets/js/admin/AdminSearchableSelects.js', 'assets/js/AvisosAdmin.js'], true, true) ?>
</body>
</html>
