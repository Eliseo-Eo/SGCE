<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($TabActual === 'materias'): ?>
<div class="tab-pane fade show active SgceActivePane" id="materias">
            <div class="row MaestrosLayoutRow GruposLayoutRow MateriasLayoutRow">

                <div class="col-xl-3 col-lg-4 MaestrosSideCol GruposSideCol MateriasSideCol">

                    <div class="card card-custom MaestrosSideCard GruposSideCard MateriasSideCard MateriasRegisterCard mb-3">
                        <div class="card-header-custom MaestrosCardTitle GruposCardTitle MateriasCardTitle">
                            <span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">📖</span> Crear Materia
                        </div>

                        <div class="card-body">
                            <form method="POST" class="MaestrosFormStack GruposFormStack MateriasFormStack">
                                <?php echo CampoCsrf(); ?>
                                <input type="hidden" name="AltaMateriaGrupo">
                                <input type="hidden" name="Tab" value="materias">

                                <div class="MaestrosFieldGroup GruposFieldGroup MateriasFieldGroup">
                                    <label>Grupo</label>
                                    <select data-sgce-select="neutral" name="GrupoId" class="form-select form-select-sm MaestrosInput GruposInput MateriasInput" required>
                                        <option value="">SELECCIONA GRUPO...</option>
                                        <?php foreach($Grupos as $G): ?>
                                            <option value="<?= (int)$G['Id'] ?>"><?= htmlspecialchars(SgceGrupoNombreVisual($G, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="MaestrosFieldGroup GruposFieldGroup MateriasFieldGroup">
                                    <label>Materia</label>
                                    <input type="text" name="Materia" class="form-control form-control-sm MaestrosInput GruposInput MateriasInput InputUpper" placeholder="Ej.: Español" maxlength="140" required autocomplete="off">
                                </div>

                                <div class="MaestrosFieldGroup GruposFieldGroup MateriasFieldGroup">
                                    <label>Horas semanales</label>
                                    <input type="number" name="HorasSemana" class="form-control form-control-sm MaestrosInput GruposInput MateriasInput" min="1" max="40" placeholder="EJ: 8" required>
                                </div>

                                <button type="submit" id="BtnGuardarMateriaVerdeMetalico" class="BtnMateriaGuardarMetalico w-100">
                                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i><span>Guardar materia</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="card card-custom MaestrosSideCard GruposSideCard MateriasSideCard MateriasImportCard SgceImportCard">
                        <div class="card-header-custom MaestrosCardTitle MaestrosImportTitle GruposCardTitle GruposImportTitle MateriasCardTitle MateriasImportTitle">
                            <span class="SgceColorIcon SgceTitleIcon" aria-hidden="true"><i class="fa-solid fa-file-import"></i></span> IMPORTAR DATOS
                        </div>

                        <div class="card-body SgceImportBody">
                            <form action="Importar.php" method="POST" enctype="multipart/form-data" class="SgceImportForm MaestrosFormStack GruposFormStack MateriasFormStack" data-sgce-confirm="import" data-sgce-confirm-title="CONFIRMAR IMPORTACIÓN" data-sgce-confirm-subtitle="IMPORTAR MATERIAS" data-sgce-confirm-message="¿REALMENTE DESEAS IMPORTAR ESTE ARCHIVO DE MATERIAS?" data-sgce-confirm-detail="Se procesará el archivo seleccionado para registrar materias por grupo. Revisa materia, etapa, grupo, turno y horas antes de continuar." data-sgce-confirm-button="SÍ, IMPORTAR MATERIAS" data-sgce-confirm-loading="IMPORTANDO MATERIAS..." data-sgce-confirm-icon="fa-file-excel">
                                <?php echo CampoCsrf(); ?>
                                <input type="hidden" name="ImportarMateriasGrupo" value="1">
                                <input type="hidden" name="Tab" value="materias">

                                <div class="SgceImportFormat"><span class="SgceImportFormatLabel">FORMATO</span><div class="SgceImportChips"><span>MATERIA</span><span>AÑO</span><span>GRUPO</span><span>TURNO</span><span>HORAS</span></div><p><strong>EJEMPLO</strong> ESPAÑOL, 1, C, MATUTINO, 5</p></div>

                                <div class="SgceImportDrop"><input type="file" name="CsvMaterias" class="form-control form-control-sm MaestrosInput MaestrosFileInput GruposInput MateriasInput" accept=".csv,.xlsx" required></div>

                                <div class="SgceImportActions">
<button type="submit" id="BtnImportarMateriaAzulMetalico" class="BtnMateriaImportarMetalico SgceImportMainBtn SgceSemanticBtn SgceBtnUtility"><i class="fa-solid fa-file-import" aria-hidden="true"></i><span>IMPORTAR ARCHIVO</span></button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>

                <div class="col-xl-9 col-lg-8 MaestrosTableCol GruposTableCol MateriasTableCol">
                    <div class="card card-custom p-3 MaestrosTableCard GruposTableCard MateriasTableCard">

                        <div class="SgceTableHeaderStack mb-3 MaestrosTableTop GruposTableTop MateriasTableTop">
                            <div class="SgceTableHeaderTitle">
                                <h6 class="mb-0 text-muted SgceInlineTitle"><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">📋</span><span>Materias Existentes</span></h6>
                            </div>

                            <form method="GET" class="SgceFilterBar SgceFilterBarMaterias MateriasTopTools SgceServerFilterBar" data-sgce-server-filter="1">
                                <input type="hidden" name="Tab" value="materias">
                                <input type="hidden" name="PagMaterias" value="1">
                                <div class="input-group input-group-sm search-container SgceFilterSearch">
                                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                                    <input type="text" id="SearchMaterias" name="BuscarMaterias" value="<?= htmlspecialchars((string)($FiltroMaterias['buscar'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="form-control" placeholder="Buscar materia...">
                                </div>
                                <select data-sgce-select="neutral" name="MateriaFiltro" class="form-select form-select-sm SgceQuickFilter SgceQuickFilterMateria" aria-label="Filtrar por materia">
                                    <option value="">Materia</option>
                                    <?php foreach($FiltroMateriasBase as $O): ?>
                                        <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroMaterias['materia'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select data-sgce-select="neutral" name="EtapaFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar materias por etapa">
                                    <option value="">Etapa</option>
                                    <?php foreach($FiltroMateriasEtapas as $O): ?>
                                        <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroMaterias['etapa'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select data-sgce-select="neutral" name="GrupoFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar materias por grupo">
                                    <option value="">Grupo</option>
                                    <?php foreach($FiltroMateriasLetras as $O): ?>
                                        <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroMaterias['grupo'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select data-sgce-select="neutral" name="TurnoFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar materias por turno">
                                    <option value="">Turno</option>
                                    <?php foreach($FiltroMateriasTurnos as $O): ?>
                                        <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroMaterias['turno'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="SgceToolbarActions">
                                    <a class="SgceClearFiltersBtn" href="Admin.php?Tab=materias" title="Limpiar filtros"><i class="fa-solid fa-eraser" aria-hidden="true"></i><span>Limpiar</span></a>
                                                                    <?= SgceReporteBotones('materias', [
                                                                        'BuscarMaterias'=>$FiltroMaterias['buscar']??'', 'MateriaFiltro'=>$FiltroMaterias['materia']??'',
                                                                        'EtapaFiltro'=>$FiltroMaterias['etapa']??0, 'GrupoFiltro'=>$FiltroMaterias['grupo']??'',
                                                                        'TurnoFiltro'=>$FiltroMaterias['turno']??'', 'EstadoFiltro'=>$FiltroMaterias['estado']??'',
                                                                        'CicloIdFiltro'=>$FiltroMaterias['ciclo_id']??0
                                                                    ]) ?>
                                </div>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover text-center align-middle" id="TableMaterias" data-sgce-server-paged="1">
                                <thead>
                                    <tr>
                                        <th class="text-start">Materia</th>
                                        <th>Etapa</th>
                                        <th>Grupo</th>
                                        <th>Turno</th>
                                        <?php if (!empty($OfertaActiva['UsaProgramas'])): ?><th>Programa</th><?php endif; ?>
                                        <th class="text-center">Horas</th>
                                        <th class="text-center">Estado</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>

                                <tbody data-sgce-partial-tbody="materias">
                                    <?php require __DIR__ . '/partials/materias_tbody.php'; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="SgcePartialPager" data-sgce-partial-pager="materias">


                            <?= SgceRenderPager('PagMaterias', $PagMaterias, $TotalMateriasTabla, $PageSizeMaterias, ['Tab' => 'materias']) ?>


                        </div>

                    </div>
                </div>

                <div class="SgceAjaxModals" data-sgce-partial-modals="materias">
        <?php foreach($MateriasGrupo as $Mat): ?>
                <div class="modal fade MaestroEdicion" aria-label="Editar materia" id="EMat<?= (int)$Mat['Id'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <header class="MaestroCabecera"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><h2>Editar materia</h2></header>
                            <form method="POST">
                                <?php echo CampoCsrf(); ?>
                                <div class="modal-body">

                                    <input type="hidden" name="EditMateriaGrupo">
                                    <input type="hidden" name="Tab" value="materias">
                                    <input type="hidden" name="Id" value="<?= (int)$Mat['Id'] ?>">

                                    <label class="small text-muted">Grupo</label>
                                    <select data-sgce-select="neutral" name="GrupoId" class="form-select form-select-sm mb-2" required>
                                        <?php foreach($Grupos as $G): ?>
                                            <option value="<?= (int)$G['Id'] ?>" <?= (int)$G['Id'] === (int)$Mat['GrupoId'] ? 'selected' : '' ?>><?= htmlspecialchars(SgceGrupoNombreVisual($G, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <label class="small text-muted">Materia</label>
                                    <input type="text" name="Materia" value="<?= htmlspecialchars($Mat['MateriaNombre'], ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm mb-2 InputUpper" maxlength="140" required>

                                    <label class="small text-muted">Horas semanales</label>
                                    <input type="number" name="HorasSemana" value="<?= (int)$Mat['HorasSemana'] ?>" class="form-control form-control-sm mb-3" min="1" max="40" required>

                                    </div>
                                <div class="MaestroPie">
                                    <button type="button" class="SgceSemanticBtn SgceBtnCancel" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" class="SgceSemanticBtn SgceBtnEdit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>Actualizar materia</span></button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
        </div>

            </div>
        </div>

<?php endif; ?>

