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

                    <div class="card card-custom p-3 MaestrosTableCard GruposTableCard" data-sgce-server-region>

                        <div class="SgceTableHeaderStack mb-3 MaestrosTableTop GruposTableTop">
                            <div class="SgceTableHeaderTitle"><h6 class="mb-0 text-muted SgceInlineTitle"><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">👥</span><span>Docentes Registrados</span></h6></div>
                            <form method="get" action="Admin.php" class="SgceReportToolbarRow" data-sgce-server-filter="1">
                                <input type="hidden" name="Tab" value="maestros">
                                <div class="input-group input-group-sm search-container SgceReportToolbarSearch">
                                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                                    <input type="text" aria-label="Buscar docente o usuario" id="SearchMaestros" name="BuscarMaestros"
                                        class="form-control" placeholder="Buscar docente o usuario..." data-sgce-min-length="1"
                                        value="<?= HGlobal($BuscarMaestros) ?>">
                                </div>
                                <div class="SgceToolbarActions">
                                    <a href="Admin.php?Tab=maestros" class="SgceClearFiltersBtn" aria-label="Limpiar búsqueda"><i class="fa-solid fa-eraser" aria-hidden="true"></i><span>Limpiar</span></a>
                                    <?= SgceReporteBotones('docentes', ['BuscarMaestros' => $BuscarMaestros]) ?>
                                </div>
                            </form>
                        </div>

                        <div class="table-responsive">

                            <table class="table table-hover text-center align-middle" id="TableMaestros" data-sgce-server-paged="1">

                                <thead>
                                    <tr>
                                        <th class="text-start">Nombre</th>
                                        <th>Usuario</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>

                                <tbody data-sgce-partial-tbody><?php require __DIR__ . '/partials/maestros_tbody.php'; ?></tbody>

                            </table>

                        </div>

                        
                        <div id="PagerMaestros" class="SgceClientPager" data-sgce-partial-pager><?php require __DIR__ . '/partials/maestros_pager.php'; ?></div>

                    </div>

                </div>

            </div>

            <div data-sgce-partial-modals="maestros"><?php require __DIR__ . '/partials/maestros_modals.php'; ?></div>

        </div>

        

        
<?php endif; ?>
