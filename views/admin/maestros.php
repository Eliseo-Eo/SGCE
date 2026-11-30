<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($TabActual === 'maestros'): ?>
<div class="tab-pane fade show active SgceActivePane" id="maestros">
            <div class="row MaestrosLayoutRow GruposLayoutRow">

                <div class="col-xl-3 col-lg-4 MaestrosSideCol GruposSideCol">

                    <div class="card card-custom MaestrosSideCard GruposSideCard MaestrosRegisterCard GruposRegisterCard mb-3">
                        <div class="card-header-custom MaestrosCardTitle GruposCardTitle">
                            <span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">📝</span> Registrar Maestro
                        </div>

                        <div class="card-body">
                            <form method="POST" class="MaestrosFormStack GruposFormStack">
                    <?php echo CampoCsrf(); ?>
                                <input type="hidden" name="AltaMaestro">
                                <input type="hidden" name="Tab" value="maestros">

                                <div class="MaestrosFieldGroup GruposFieldGroup">
                                    <label for="AltaDocenteNombre">Nombre completo</label>
                                    <input type="text"
                                           id="AltaDocenteNombre" name="Nombre"
                                           class="form-control form-control-sm SoloLetrasMayus MaestrosInput GruposInput"
                                           placeholder="NOMBRE COMPLETO"
                                           maxlength="140"
                                           required
                                           pattern="^[A-ZÁÉÍÓÚÜÑ\s]+$"
                                           title="Solo letras y espacios"
                                           autocomplete="off">
                                </div>

                                <div class="MaestrosFieldGroup GruposFieldGroup">
                                    <label for="AltaDocenteUsuario">Usuario</label>
                                    <input type="text" id="AltaDocenteUsuario" name="User" class="form-control form-control-sm TextoLibre MaestrosInput GruposInput" placeholder="USUARIO" maxlength="80" required autocomplete="off">
                                </div>

                                <div class="MaestrosFieldGroup GruposFieldGroup">
                                    <label for="AltaDocenteClave">Contraseña</label>
                                    <input type="password" id="AltaDocenteClave" name="Pass" class="form-control form-control-sm TextoLibre MaestrosInput GruposInput" placeholder="CONTRASEÑA" required autocomplete="off">
                                </div>

                                <button type="submit" class="MaestroBoton MaestroGuardar w-100">
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar Maestro
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="card card-custom MaestrosSideCard GruposSideCard MaestrosImportCard GruposImportCard SgceImportCard">
                        <div class="card-header-custom MaestrosCardTitle MaestrosImportTitle GruposCardTitle GruposImportTitle">
                            <span class="SgceColorIcon SgceTitleIcon" aria-hidden="true"><i class="fa-solid fa-file-import"></i></span> IMPORTAR DATOS
                        </div>

                        <div class="card-body SgceImportBody">
                            <form action="Importar.php" method="POST" enctype="multipart/form-data" class="SgceImportForm MaestrosFormStack GruposFormStack" data-sgce-confirm="import" data-sgce-confirm-title="CONFIRMAR IMPORTACIÓN" data-sgce-confirm-subtitle="IMPORTAR DOCENTES" data-sgce-confirm-message="¿REALMENTE DESEAS IMPORTAR ESTE ARCHIVO DE DOCENTES?" data-sgce-confirm-detail="Se procesará el archivo seleccionado para registrar docentes. Revisa que el formato sea NOMBRE, USUARIO, CONTRASEÑA antes de continuar." data-sgce-confirm-button="SÍ, IMPORTAR DOCENTES" data-sgce-confirm-loading="IMPORTANDO DOCENTES..." data-sgce-confirm-icon="fa-file-excel">
                    <?php echo CampoCsrf(); ?>
                                <input type="hidden" name="ImportarDocentes" value="1">
                                <input type="hidden" name="Tab" value="maestros">

                                <div class="SgceImportFormat"><span class="SgceImportFormatLabel">FORMATO</span><div class="SgceImportChips"><span>NOMBRE</span><span>USUARIO</span><span>CONTRASEÑA</span></div><p><strong>EJEMPLO</strong> ANA LÓPEZ, ana, contraseña</p></div>

                                <div class="SgceImportDrop"><input type="file" id="AltaDocenteArchivo" name="CsvDocentes" class="form-control form-control-sm MaestrosInput MaestrosFileInput GruposInput" accept=".csv,.xlsx" required></div>

                                <div class="SgceImportActions">
<button type="submit" class="MaestroBoton MaestroImportar w-100 SgceSemanticBtn SgceBtnUtility SgceImportMainBtn"><i class="fa-solid fa-file-import" aria-hidden="true"></i><span>IMPORTAR ARCHIVO</span></button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>

                <div class="col-xl-9 col-lg-8 MaestrosTableCol GruposTableCol">

                    <div class="card card-custom p-3 MaestrosTableCard GruposTableCard">

                        <div class="SgceTableHeaderStack mb-3 MaestrosTableTop GruposTableTop">
                            <div class="SgceTableHeaderTitle"><h6 class="mb-0 text-muted SgceInlineTitle"><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">👥</span><span>Docentes Registrados</span></h6></div>
                            <div class="SgceReportToolbarRow">
                                <div class="input-group input-group-sm search-container SgceReportToolbarSearch">
                                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                                    <input type="text" aria-label="Buscar docente o usuario" id="SearchMaestros" class="form-control" placeholder="Buscar docente o usuario...">
                                </div>
                                <div class="SgceToolbarActions">
                                    <?= SgceReporteBotones('docentes', [], 'TableMaestros') ?>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">

                            <table class="table table-hover text-center align-middle" id="TableMaestros">

                                <thead>
                                    <tr>
                                        <th class="text-start">Nombre</th>
                                        <th>Usuario</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php foreach($MaestrosTabla as $M): ?>
                                    <tr>
                                        <td data-label="Nombre" class="text-start searchable"><?= htmlspecialchars($M['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td data-label="Usuario" class="searchable"><?= htmlspecialchars($M['Username'], ENT_QUOTES, 'UTF-8') ?></td>

                                        <td data-label="Acciones" class="text-center">
                                            <div class="SgceAccionesFila">
<button type="button" class="SgceAccionFila SgceAccionEditar" data-bs-toggle="modal" data-bs-target="#EM<?= (int)$M['Id'] ?>">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>Editar</span>
                                            </button>

                                            <form method="POST" class="m-0 p-0" data-sgce-confirm="delete" data-sgce-confirm-record="<?= htmlspecialchars($M['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>" data-sgce-confirm-title="DESACTIVAR DOCENTE" data-sgce-confirm-subtitle="CONTROL DE DOCENTES" data-sgce-confirm-message="¿Desactivar la cuenta de <?= htmlspecialchars($M['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>?" data-sgce-confirm-detail="Si tiene asignaciones activas, el sistema bloqueará la acción hasta hacer relevo o interinato." data-sgce-confirm-button="SÍ, DESACTIVAR" data-sgce-confirm-loading="DESACTIVANDO..." data-sgce-confirm-icon="fa-user-slash">
                    <?php echo CampoCsrf(); ?>
                                                <input type="hidden" name="Tab" value="maestros">
                                                <button type="submit" name="DelMaestro" value="<?= (int)$M['Id'] ?>" class="SgceAccionFila SgceAccionBaja">
                                                    <i class="fa-solid fa-user-slash" aria-hidden="true"></i><span>Desactivar</span>
                                                </button>
                                            </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                        
                        <div id="PagerMaestros" class="SgcePagerServer SgceClientPager"></div>

                    </div>

                </div>

            </div>

            <?php foreach($MaestrosTabla as $M): ?>
            <div class="modal fade MaestroEdicion" aria-label="Editar docente" id="EM<?= (int)$M['Id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <header class="MaestroCabecera"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><h2>Editar docente</h2></header>

                        <form method="POST">
                    <?php echo CampoCsrf(); ?>
                            <div class="modal-body">



                                <input type="hidden" name="EditMaestro">
                                <input type="hidden" name="Tab" value="maestros">
                                <input type="hidden" name="Id" value="<?= (int)$M['Id'] ?>">

                                <label class="small text-muted" for="EditarNombre<?= (int)$M['Id'] ?>">Nombre</label>
                                <input type="text"
                                       id="EditarNombre<?= (int)$M['Id'] ?>" name="Nombre"
                                       value="<?= htmlspecialchars($M['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>"
                                       class="form-control form-control-sm mb-2 SoloLetrasMayus"
                                       required
                                       pattern="^[A-ZÁÉÍÓÚÜÑ\s]+$"
                                       title="Solo letras y espacios"
                                       autocomplete="off">

                                <label class="small text-muted" for="EditarUser<?= (int)$M['Id'] ?>">Usuario</label>
                                <input type="text"
                                       id="EditarUser<?= (int)$M['Id'] ?>" name="User"
                                       value="<?= htmlspecialchars($M['Username'], ENT_QUOTES, 'UTF-8') ?>"
                                       class="form-control form-control-sm mb-2 TextoLibre"
                                       required
                                       autocomplete="off">

                                <p class="small text-body-secondary bg-light border rounded-3 p-3 mb-0">El docente puede cambiar su contraseña desde <strong>Mi cuenta</strong> con su correo verificado. Para ayudarle a recuperar el acceso, usa <strong>Reiniciar acceso</strong> en <strong>Usuarios y Roles</strong>.</p>

                                </div>
                            <div class="MaestroPie"><button type="button" class="MaestroBoton MaestroCancelar" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="MaestroBoton MaestroActualizar"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Actualizar docente</button>

                            </div>
                        </form>

                    </div>
                </div>
            </div>
            <?php endforeach; ?>

        </div>

        

        
<?php endif; ?>
