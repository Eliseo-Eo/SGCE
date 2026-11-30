<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($TabActual === 'grupos'): ?>
<div class="tab-pane fade show active SgceActivePane" id="grupos">
            <div class="row MaestrosLayoutRow GruposLayoutRow">

                <div class="col-xl-3 col-lg-4 MaestrosSideCol GruposSideCol">

                    <div class="card card-custom MaestrosSideCard GruposSideCard GruposRegisterCard mb-3">
                        <div class="card-header-custom MaestrosCardTitle GruposCardTitle">
                            <span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">🧩</span> Crear Grupo
                        </div>

                        <div class="card-body">
                            <form method="POST" class="MaestrosFormStack GruposFormStack">
                    <?php echo CampoCsrf(); ?>
                                <input type="hidden" name="AltaGrupo">
                                <input type="hidden" name="Tab" value="grupos">

                                <?php if (!empty($EtapasAcademicas)): ?>
                                <div class="MaestrosFieldGroup GruposFieldGroup">
                                    <label>Etapa académica</label>
                                    <select data-sgce-select="neutral" name="EtapaId" class="form-select form-select-sm MaestrosInput GruposInput" required>
                                        <option value="">SELECCIONA...</option>
                                        <?php foreach($EtapasAcademicas as $Et): ?>
                                            <?php $NombreEtapaOpcion = SgceEtapaNombreVisual($Et, $TipoPeriodizacionAdmin); ?>
                                            <option value="<?= (int)$Et['Id'] ?>"><?= htmlspecialchars($NombreEtapaOpcion, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php else: ?>
                                <div class="MaestrosFieldGroup GruposFieldGroup">
                                    <label><?= htmlspecialchars($EtiquetaEtapaAdmin, ENT_QUOTES, 'UTF-8') ?></label>
                                    <input type="text" name="Grado" maxlength="40" class="form-control form-control-sm MaestrosInput GruposInput InputUpper" placeholder="EJ: AÑO 1, SEMESTRE 1, MÓDULO 1" required autocomplete="off">
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($OfertaActiva['UsaProgramas'])): ?>
                                <div class="MaestrosFieldGroup GruposFieldGroup">
                                    <label>Programa educativo</label>
                                    <select data-sgce-select="neutral" name="ProgramaId" class="form-select form-select-sm MaestrosInput GruposInput" required>
                                        <option value="">SELECCIONA PROGRAMA...</option>
                                        <?php foreach($ProgramasActivos as $Ca): ?>
                                            <option value="<?= (int)$Ca['Id'] ?>"><?= htmlspecialchars($Ca['Nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>

                                <div class="MaestrosFieldGroup GruposFieldGroup">
                                    <label>Grupo</label>
                                    <input type="text"
                                           name="Grupo"
                                           class="form-control form-control-sm MaestrosInput GruposInput InputUpperAscii"
                                           placeholder="GRUPO (EJ: A)"
                                           required
                                           pattern="^[A-Z]+$"
                                           autocomplete="off">
                                </div>

                                <div class="MaestrosFieldGroup GruposFieldGroup">
                                    <label>Turno</label>
                                    <select data-sgce-select="neutral" name="Turno" class="form-select form-select-sm MaestrosInput GruposInput" required>
                                        <option value="">SELECCIONA TURNO...</option>
                                        <?php foreach($TurnosDisponiblesAdmin as $TurnoOpcion): ?>
                                            <option value="<?= htmlspecialchars($TurnoOpcion, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($TurnoOpcion, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <button type="submit" id="BtnGuardarGrupoVerdeMetalico" class="SgceSemanticBtn SgceBtnSave w-100">
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i><span>Guardar Grupo</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="card card-custom MaestrosSideCard GruposSideCard GruposImportCard SgceImportCard">
                        <div class="card-header-custom MaestrosCardTitle MaestrosImportTitle GruposCardTitle GruposImportTitle">
                            <span class="SgceColorIcon SgceTitleIcon" aria-hidden="true"><i class="fa-solid fa-file-import"></i></span> IMPORTAR DATOS
                        </div>

                        <div class="card-body SgceImportBody">
                            <form action="Importar.php" method="POST" enctype="multipart/form-data" class="SgceImportForm MaestrosFormStack GruposFormStack" data-sgce-confirm="import" data-sgce-confirm-title="CONFIRMAR IMPORTACIÓN" data-sgce-confirm-subtitle="IMPORTAR GRUPOS" data-sgce-confirm-message="¿REALMENTE DESEAS IMPORTAR ESTE ARCHIVO DE GRUPOS?" data-sgce-confirm-detail="Se procesará el archivo seleccionado para registrar grupos. Revisa etapa académica, grupo y turno antes de continuar." data-sgce-confirm-button="SÍ, IMPORTAR GRUPOS" data-sgce-confirm-loading="IMPORTANDO GRUPOS..." data-sgce-confirm-icon="fa-file-excel">
                    <?php echo CampoCsrf(); ?>
                                <input type="hidden" name="ImportarGrupos" value="1">
                                <input type="hidden" name="Tab" value="grupos">

                                <div class="SgceImportFormat"><span class="SgceImportFormatLabel">FORMATO</span><div class="SgceImportChips"><span><?= htmlspecialchars($EtiquetaEtapaAdminMayus, ENT_QUOTES, 'UTF-8') ?></span><span>GRUPO</span><span>TURNO</span></div><p><strong>EJEMPLO</strong> <?= htmlspecialchars($EjemploEtapaImportacion, ENT_QUOTES, 'UTF-8') ?>, C, VESPERTINO</p></div>

                                <div class="SgceImportDrop"><input type="file" name="CsvGrupos" class="form-control form-control-sm MaestrosInput MaestrosFileInput GruposInput" accept=".csv,.xlsx" required></div>

                                <div class="SgceImportActions">
<button type="submit" id="BtnImportarGrupoAzulMetalico" class="SgceSemanticBtn SgceBtnUtility w-100 SgceImportMainBtn"><i class="fa-solid fa-file-import" aria-hidden="true"></i><span>IMPORTAR ARCHIVO</span></button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>

                <div class="col-xl-9 col-lg-8 MaestrosTableCol GruposTableCol">
                    <div class="card card-custom p-3 MaestrosTableCard GruposTableCard" data-sgce-server-region>

                        <div class="SgceTableHeaderStack mb-3 MaestrosTableTop GruposTableTop">
                            <div class="SgceTableHeaderTitle">
                                <h6 class="mb-0 text-muted SgceInlineTitle"><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">🗂️</span><span>Grupos Existentes</span></h6>
                            </div>

                            <form method="get" action="Admin.php" class="SgceFilterBar SgceFilterBarGrupos" data-sgce-server-filter="1">
                                <input type="hidden" name="Tab" value="grupos">
                                <div class="input-group input-group-sm search-container SgceFilterSearch">
                                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                                    <input type="text" id="SearchGrupos" name="BuscarGrupos"
                                        class="form-control" placeholder="Buscar grupo o turno..." data-sgce-min-length="1"
                                        aria-label="Buscar grupo o turno" value="<?= HGlobal($FiltroGrupos['buscar']) ?>">
                                </div>

                                <select data-sgce-select="neutral" class="form-select form-select-sm SgceQuickFilter" name="EtapaFiltro" aria-label="Filtrar grupos por etapa">
                                    <option value="">Etapa</option>
                                    <?php foreach($FiltroGruposEtapas as $O): ?>
                                        <option value="<?= HGlobal($O['Value']) ?>"<?= $SgceSelected($FiltroGrupos['etapa'], $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <select data-sgce-select="neutral" class="form-select form-select-sm SgceQuickFilter" name="GrupoFiltro" aria-label="Filtrar grupos por letra">
                                    <option value="">Grupo</option>
                                    <?php foreach($FiltroGruposLetras as $O): ?>
                                        <option value="<?= HGlobal($O['Value']) ?>"<?= $SgceSelected($FiltroGrupos['grupo'], $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <select data-sgce-select="neutral" class="form-select form-select-sm SgceQuickFilter" name="TurnoFiltro" aria-label="Filtrar grupos por turno">
                                    <option value="">Turno</option>
                                    <?php foreach($FiltroGruposTurnos as $O): ?>
                                        <option value="<?= HGlobal($O['Value']) ?>"<?= $SgceSelected($FiltroGrupos['turno'], $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <div class="SgceToolbarActions">
                                    <a href="Admin.php?Tab=grupos" class="SgceClearFiltersBtn" title="Limpiar filtros">
                                        <i class="fa-solid fa-eraser" aria-hidden="true"></i><span>Limpiar</span>
                                    </a>
                                    <?= SgceReporteBotones('grupos', [
                                        'BuscarGrupos' => $FiltroGrupos['buscar'], 'EtapaFiltro' => $FiltroGrupos['etapa'],
                                        'GrupoFiltro' => $FiltroGrupos['grupo'], 'TurnoFiltro' => $FiltroGrupos['turno'],
                                    ]) ?>
                                </div>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover text-center align-middle" id="TableGrupos" data-sgce-server-paged="1">
                                <thead>
                                    <tr>
                                        <th>Etapa</th>
                                        <?php if (!empty($OfertaActiva['UsaProgramas'])): ?><th>Programa</th><?php endif; ?>
                                        <th>Grupo</th>
                                        <th>Turno</th>
                                        <th class="text-center">Calif.</th>
                                        <th class="text-center">Asistencias</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>

                                <tbody data-sgce-partial-tbody><?php require __DIR__ . '/partials/grupos_tbody.php'; ?></tbody>
                            </table>
                        </div>

                        <div id="PagerGrupos" class="SgceClientPager" data-sgce-partial-pager><?php require __DIR__ . '/partials/grupos_pager.php'; ?></div>

                    </div>
                </div>

                <div data-sgce-partial-modals="grupos"><?php require __DIR__ . '/partials/grupos_modals.php'; ?></div>

            </div>
        </div>

        

        
<?php endif; ?>
