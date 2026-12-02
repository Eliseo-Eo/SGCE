<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($TabActual === 'expedientes'): ?>
<div class="tab-pane fade show active SgceActivePane" id="expedientes">
            <div class="card card-custom ExpedientesCard" data-sgce-server-region>
                <div class="card-body ExpedientesCardBody">

                    <div class="ExpedientesTop">
                        <div class="ExpedientesTitleBlock">
                            <span class="ExpedientesTitleIcon"><span class="SgceColorIcon" aria-hidden="true">🔎</span></span>
                            <div>
                                <h4>Expedientes de Alumnos</h4>
                                <p>Selecciona un grupo para consultar solo el padrón correspondiente y abrir el historial individual.</p>
                            </div>
                        </div>
                    </div>

                    <form method="GET" action="Admin.php" class="ExpedientesFilterForm">
                        <input type="hidden" name="Tab" value="expedientes">
                        <div class="ExpedientesFilterGrid <?= $ExpedienteGrupoId > 0 ? 'HasCleanButton' : '' ?>">
                            <div class="ExpedientesGroupField">
                                <label for="ExpedientesGrupo"><?= htmlspecialchars($EtiquetaEtapaAdmin, ENT_QUOTES, 'UTF-8') ?> / Grupo / Turno</label>
                                <select id="ExpedientesGrupo" name="ExpGrupoId" class="form-select" data-sgce-select="neutral" data-sgce-search-placeholder="Buscar grupo..." required>
                                    <option value="">SELECCIONA GRUPO...</option>
                                    <?php foreach($Grupos as $GExp): ?>
                                        <option value="<?= (int)$GExp['Id'] ?>" <?= ((int)$ExpedienteGrupoId === (int)$GExp['Id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(SgceGrupoNombreVisual($GExp, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="ExpedientesActionField">
                                <label>Acción</label>
                                <button type="submit" id="BtnCargarExpedientesVerdeMetalico" class="BtnExpedienteLoadVerdeMetalico">
                                    <span aria-hidden="true">📑</span><span>Cargar Expedientes</span>
                                </button>
                            </div>

                            <?php if($ExpedienteGrupoId > 0): ?>
                            <div class="ExpedientesActionField">
                                <label>Restablecer</label>
                                <a href="Admin.php?Tab=expedientes" class="ActionBtn BtnExpedienteClean SgceClearFiltersBtn" data-sgce-full-navigation>
                                    <i class="fa-solid fa-eraser" aria-hidden="true"></i><span>Limpiar</span>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </form>

                    <?php if($ExpedienteGrupoId <= 0): ?>
                        <div class="ExpedientesEmptyState">
                            <span><i class="fa-solid fa-circle-info" aria-hidden="true"></i></span>
                            <div>
                                <strong>Selecciona un grupo para cargar expedientes.</strong>
                                <p>Así el sistema evita consultar todos los alumnos y mantiene la pantalla rápida y ordenada.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="ExpedientesTools">
                            <div class="ExpedientesSelectedGroup">
                                <i class="fa-solid fa-users" aria-hidden="true"></i>
                                <span>Grupo seleccionado:</span>
                                <strong>
                                    <?= $GrupoExpedienteSeleccionado
                                        ? htmlspecialchars(SgceGrupoNombreVisual($GrupoExpedienteSeleccionado, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8')
                                        : 'NO DISPONIBLE' ?>
                                </strong>
                            </div>

                            <form method="get" action="Admin.php" class="input-group search-container ExpedientesSearch" data-sgce-server-filter="1">
                                <input type="hidden" name="Tab" value="expedientes">
                                <input type="hidden" name="ExpGrupoId" value="<?= (int)$ExpedienteGrupoId ?>">
                                <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                                <input type="text" id="SearchExpedientes" name="BuscarExpedientes" class="form-control"
                                    aria-label="Buscar expediente por alumno o matrícula" placeholder="Buscar expediente..."
                                    value="<?= HGlobal($BuscarExpedientes) ?>" data-sgce-min-length="1">
                            </form>
                        </div>

                        <div class="table-responsive ExpedientesTableWrap" tabindex="0" role="region" aria-label="Tabla de expedientes">
                            <table class="table table-hover align-middle" id="TableExpedientes" data-sgce-server-paged="1">
                                <thead>
                                    <tr>
                                        <th>Alumno</th>
                                        <th class="text-center">Grupo</th>
                                        <th class="text-center">Turno</th>
                                        <th class="text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody data-sgce-partial-tbody><?php require __DIR__ . '/partials/expedientes_tbody.php'; ?></tbody>
                            </table>
                        </div>

                        <div id="PagerExpedientes" class="ExpedientesPager" data-sgce-partial-pager><?php require __DIR__ . '/partials/expedientes_pager.php'; ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        

        
<?php endif; ?>
