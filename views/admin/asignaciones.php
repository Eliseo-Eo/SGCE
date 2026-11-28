<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($TabActual === 'asignaciones'): ?>
<div class="tab-pane fade show active SgceActivePane" id="asignaciones">
            <div class="card card-custom shadow-sm border-0 AsignacionesTableCard">

                <div class="card-header bg-white py-3 border-bottom AsignacionesHeaderCard">
                    <h6 class="mb-0 fw-bold text-dark">
                        <span class="SgceColorIcon SgceTitleIcon me-2" aria-hidden="true">🔗</span>
                        Nueva Asignación Académica
                    </h6>
                </div>

                <div class="card-body p-4 AsignacionesCardBody">

                    <form method="POST" class="row g-3 align-items-end mb-3 AsignacionForm">
                    <?php echo CampoCsrf(); ?>
                        <input type="hidden" name="AltaAsignacion">
                        <input type="hidden" name="Tab" value="asignaciones">

                        <div class="col-md-4">
                            <label class="small fw-bold text-muted">Seleccionar Docente</label>
                            <select name="MaestroId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar docente..." required>
                                <option value="">Elegir profesor...</option>
                                <?php foreach($Maestros as $M): ?>
                                    <option value="<?= (int)$M['Id'] ?>"><?= htmlspecialchars($M['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="small fw-bold text-muted">Materia disponible</label>
                            <select name="MateriaGrupoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar materia, grupo o etapa..." required>
                                <option value="">Elegir materia registrada...</option>
                                <?php foreach($MateriasDisponiblesAsignacion as $MD): ?>
                                    <option value="<?= (int)$MD['Id'] ?>">
                                        <?= htmlspecialchars($MD['MateriaNombre'].' · '.SgceGrupoNombreVisual($MD, $TipoPeriodizacionAdmin).' · '.$MD['HorasSemana'].' h', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-2 AsignacionButtonCol">
                            <button type="submit" id="BtnVincularAsignacionVerdeMetalico" class="w-100 fw-bold BtnAsignacionVincularMetalico" aria-label="Vincular asignación académica">
                                <i class="fa-solid fa-link" aria-hidden="true"></i><span>Vincular</span>
                            </button>
                        </div>
                    </form>

                    <?php if (SgcePuedeImportarCatalogos($UserSession)): ?>
                    <?php $PreviaAsignaciones = function_exists('SgceImportacionAsignacionesPreviaSesion') ? SgceImportacionAsignacionesPreviaSesion() : []; ?>
                    <div class="border-top pt-4 mt-2 mb-4">
                        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-3">
                            <div>
                                <h6 class="mb-1 fw-bold text-dark"><span class="SgceColorIcon me-2" aria-hidden="true">📥</span>Importación masiva de asignaciones</h6>
                                <p class="small text-muted mb-0">Analiza primero el archivo. SGCE no modifica la base de datos hasta que confirmes una vista previa sin errores.</p>
                            </div>
                            <span class="badge text-bg-light border align-self-start">Hoja esperada: <strong>Asignaciones</strong></span>
                        </div>

                        <form action="Importar.php" method="POST" enctype="multipart/form-data" class="row g-3 align-items-end bg-light rounded-3 p-3 border SgceAsignacionesImportForm">
                            <?php echo CampoCsrf(); ?>
                            <input type="hidden" name="AnalizarImportarAsignaciones" value="1">
                            <input type="hidden" name="Tab" value="asignaciones">
                            <div class="col-lg-8 SgceAsignacionesFileCol">
                                <label class="small fw-bold text-muted SgceAsignacionesFileLabel">Archivo CSV o Excel</label>
                                <input type="file" name="CsvAsignaciones" class="form-control SgceAsignacionesFileInput" accept=".csv,.xlsx" required>
                            </div>
                            <div class="col-lg-4 d-flex align-items-end SgceAsignacionesAnalyzeCol">
                                <button type="submit" class="SgceSemanticBtn SgceBtnUtility w-100 SgceAsignacionesAnalyzeBtn"><i class="fa-solid fa-magnifying-glass-chart me-2" aria-hidden="true"></i>Analizar archivo</button>
                            </div>
                            <div class="col-12 pt-0">
                                <div class="form-text mt-0">Formato exacto: <code>USUARIO, DOCENTE, MATERIA, GRADO, GRUPO, TURNO</code>. En Excel se buscará automáticamente la pestaña <strong>Asignaciones</strong>.</div>
                            </div>
                        </form>

                        <?php if ($PreviaAsignaciones): ?>
                        <?php
                            $ResumenPrevia = (array)($PreviaAsignaciones['Resumen'] ?? []);
                            $ErroresPrevia = (int)($ResumenPrevia['Errores'] ?? 0);
                            $ResultadosPrevia = (array)($PreviaAsignaciones['Resultados'] ?? []);
                            $ListaErroresPrevia = (array)($PreviaAsignaciones['Errores'] ?? []);
                        ?>
                        <div class="card border-0 shadow-sm mt-3">
                            <div class="card-header bg-white border-bottom py-3 d-flex flex-column flex-lg-row justify-content-between gap-2 align-items-lg-center">
                                <div>
                                    <div class="fw-bold">Vista previa: <?= htmlspecialchars((string)($PreviaAsignaciones['Archivo'] ?? 'archivo'), ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small text-muted">Caduca a las <?= htmlspecialchars(date('H:i:s', (int)($PreviaAsignaciones['Expira'] ?? time())), ENT_QUOTES, 'UTF-8') ?>. Si cambian docentes, grupos, materias o asignaciones antes de confirmar, SGCE volverá a validar todo.</div>
                                </div>
                                <span class="badge <?= $ErroresPrevia > 0 ? 'text-bg-danger' : 'text-bg-success' ?>"><?= $ErroresPrevia > 0 ? 'REQUIERE CORRECCIÓN' : 'LISTA PARA CONFIRMAR' ?></span>
                            </div>
                            <div class="card-body">
                                <div class="row g-2 mb-3 text-center">
                                    <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">Filas</div><div class="fw-bold fs-5"><?= (int)($ResumenPrevia['Filas'] ?? 0) ?></div></div></div>
                                    <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">Nuevas</div><div class="fw-bold fs-5 text-success"><?= (int)($ResumenPrevia['Nuevas'] ?? 0) ?></div></div></div>
                                    <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">Reactivar</div><div class="fw-bold fs-5 text-warning"><?= (int)($ResumenPrevia['Reactivar'] ?? 0) ?></div></div></div>
                                    <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">Ya existentes</div><div class="fw-bold fs-5"><?= (int)($ResumenPrevia['Ya existentes'] ?? 0) ?></div></div></div>
                                    <div class="col-6 col-md"><div class="border rounded p-2"><div class="small text-muted">Errores</div><div class="fw-bold fs-5 <?= $ErroresPrevia > 0 ? 'text-danger' : 'text-success' ?>"><?= $ErroresPrevia ?></div></div></div>
                                </div>

                                <?php if ($ResultadosPrevia): ?>
                                <div class="table-responsive mb-3">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead class="table-light"><tr><th>Fila</th><th>Estado</th><th>Docente / usuario</th><th>Materia</th><th>Grupo</th><th>Detalle</th></tr></thead>
                                        <tbody>
                                        <?php foreach ($ResultadosPrevia as $R): ?>
                                            <?php if (!empty($R['Ok'])): ?>
                                            <?php $EstadoR = (string)($R['Estado'] ?? ''); $BadgeR = $EstadoR === 'NUEVA' ? 'text-bg-success' : ($EstadoR === 'REACTIVAR' ? 'text-bg-warning' : 'text-bg-secondary'); ?>
                                            <tr>
                                                <td><?= (int)($R['Fila'] ?? 0) ?></td>
                                                <td><span class="badge <?= $BadgeR ?>"><?= htmlspecialchars($EstadoR, ENT_QUOTES, 'UTF-8') ?></span></td>
                                                <td><strong><?= htmlspecialchars((string)($R['Docente'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong><br><small class="text-muted"><?= htmlspecialchars((string)($R['Usuario'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small></td>
                                                <td><?= htmlspecialchars((string)($R['Materia'] ?? ''), ENT_QUOTES, 'UTF-8') ?> <small class="text-muted">· <?= (int)($R['HorasSemana'] ?? 0) ?> h</small></td>
                                                <td><?= htmlspecialchars((string)($R['Grado'] ?? '') . (string)($R['Grupo'] ?? '') . ' · ' . (string)($R['Turno'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="small text-muted"><?= htmlspecialchars((string)($R['Detalle'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                            </tr>
                                            <?php else: ?>
                                            <tr class="table-danger">
                                                <td><?= (int)($R['Fila'] ?? 0) ?></td><td><span class="badge text-bg-danger">ERROR</span></td><td colspan="4" class="small"><?= htmlspecialchars((string)($R['Motivo'] ?? 'Error de validación.'), ENT_QUOTES, 'UTF-8') ?></td>
                                            </tr>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endif; ?>

                                <?php if ($ErroresPrevia > 0 && $ListaErroresPrevia): ?>
                                <div class="alert alert-danger mb-3">
                                    <div class="fw-bold mb-2"><i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>No se puede confirmar mientras existan errores.</div>
                                    <ul class="mb-0 small">
                                    <?php foreach (array_slice($ListaErroresPrevia, 0, 12) as $Err): ?>
                                        <li>Fila <?= (int)($Err['Fila'] ?? 0) ?>: <?= htmlspecialchars((string)($Err['Motivo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                    </ul>
                                    <?php if (count($ListaErroresPrevia) > 12): ?><div class="small mt-2">Se muestran los primeros 12 errores de la vista previa.</div><?php endif; ?>
                                </div>
                                <?php endif; ?>

                                <div class="d-flex flex-column flex-sm-row gap-2 justify-content-end SgceAsignacionesPreviewActions">
                                    <form action="Importar.php" method="POST" class="m-0 SgceAsignacionesPreviewAction">
                                        <?php echo CampoCsrf(); ?>
                                        <input type="hidden" name="CancelarImportacionAsignaciones" value="1">
                                        <input type="hidden" name="Tab" value="asignaciones">
                                        <button type="submit" class="SgceSemanticBtn SgceBtnGhost SgceAsignacionesPreviewBtn"><i class="fa-solid fa-xmark me-2" aria-hidden="true"></i>Descartar vista previa</button>
                                    </form>
                                    <?php if ($ErroresPrevia === 0): ?>
                                    <form action="Importar.php" method="POST" class="m-0 SgceAsignacionesPreviewAction" data-sgce-confirm="import" data-sgce-confirm-title="CONFIRMAR IMPORTACIÓN" data-sgce-confirm-subtitle="ASIGNACIONES ACADÉMICAS" data-sgce-confirm-message="¿DESEAS IMPORTAR LAS ASIGNACIONES VALIDADAS?" data-sgce-confirm-detail="SGCE revalidará el ciclo, docentes, grupos, materias y conflictos dentro de una transacción. Si algo cambió, no se guardará ninguna fila." data-sgce-confirm-button="SÍ, IMPORTAR ASIGNACIONES" data-sgce-confirm-loading="IMPORTANDO ASIGNACIONES..." data-sgce-confirm-icon="fa-link">
                                        <?php echo CampoCsrf(); ?>
                                        <input type="hidden" name="ConfirmarImportarAsignaciones" value="1">
                                        <input type="hidden" name="TokenPreviaAsignaciones" value="<?= htmlspecialchars((string)($PreviaAsignaciones['Token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="Tab" value="asignaciones">
                                        <button type="submit" class="SgceSemanticBtn SgceBtnSave SgceAsignacionesPreviewBtn"><i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i>Confirmar importación</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>


                    <div class="SgceAsignacionesFilterHead mb-3 pt-2">
                        <h6 class="mb-0 fw-bold text-secondary">Cargas Académicas Activas</h6>
                        <form method="GET" class="SgceFilterBar SgceFilterBarAsignaciones SgceServerFilterBar" data-sgce-server-filter="1">
                            <input type="hidden" name="Tab" value="asignaciones">
                            <input type="hidden" name="PagAsig" value="1">
                            <div class="input-group search-container SgceFilterSearch">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                                <input type="text" id="SearchAsig" name="BuscarAsignaciones" data-sgce-min-length="1" value="<?= htmlspecialchars((string)($FiltroAsignaciones['buscar'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="form-control border-start-0" placeholder="Buscar carga...">
                            </div>
                            <select name="MateriaFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar asignaciones por materia">
                                <option value="">Materia</option>
                                <?php foreach($FiltroMateriasBase as $O): ?>
                                    <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroAsignaciones['materia'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="EtapaFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar asignaciones por etapa">
                                <option value="">Etapa</option>
                                <?php foreach($FiltroMateriasEtapas as $O): ?>
                                    <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroAsignaciones['etapa'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="GrupoFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar asignaciones por grupo">
                                <option value="">Grupo</option>
                                <?php foreach($FiltroMateriasLetras as $O): ?>
                                    <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroAsignaciones['grupo'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="TurnoFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar asignaciones por turno">
                                <option value="">Turno</option>
                                <?php foreach($FiltroMateriasTurnos as $O): ?>
                                    <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroAsignaciones['turno'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="SgceToolbarActions">
                                <a class="SgceClearFiltersBtn" href="Admin.php?Tab=asignaciones" title="Limpiar filtros"><i class="fa-solid fa-eraser" aria-hidden="true"></i><span>Limpiar</span></a>
                                                            <?= SgceReporteBotones('asignaciones', [
                                                                'BuscarAsignaciones'=>$FiltroAsignaciones['buscar']??'', 'MaestroIdFiltro'=>$FiltroAsignaciones['maestro_id']??0,
                                                                'GrupoIdFiltro'=>$FiltroAsignaciones['grupo_id']??0, 'EtapaFiltro'=>$FiltroAsignaciones['etapa']??0,
                                                                'GrupoFiltro'=>$FiltroAsignaciones['grupo']??'', 'TurnoFiltro'=>$FiltroAsignaciones['turno']??'',
                                                                'MateriaFiltro'=>$FiltroAsignaciones['materia']??'', 'CicloIdFiltro'=>$FiltroAsignaciones['ciclo_id']??0
                                                            ]) ?>
                            </div>
                        </form>
                    </div>

                    <div class="table-responsive AsignacionesTableWrap">
                        <table class="table table-hover align-middle" id="TableAsig" data-sgce-server-paged="1">

                            <thead class="table-light">
                                <tr>
                                    <th>Docente</th>
                                    <th>Materia</th>
                                    <th>Grupo</th>
                                    <th class="text-center">Horas</th>
                                    <th class="text-center">Calif.</th>
                                    <th class="text-center">Asis. Hoy</th>
                                    <th class="text-center">Asis. Todas</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>

                            <tbody data-sgce-partial-tbody="asignaciones">
        <?php foreach($Asignaciones as $Asg): ?>
                                <tr>
                                    <td data-label="Docente" class="searchable fw-medium"><?= htmlspecialchars($Asg['Maestro'], ENT_QUOTES, 'UTF-8') ?></td>

                                    <td data-label="Materia" class="searchable">
                                        <span class="AsignacionMateriaTexto" title="<?= htmlspecialchars($Asg['MateriaNombre'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($Asg['MateriaNombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>

                                    <td data-label="Grupo" class="searchable AsignacionGrupoTd">
                                        <?php
                                            $TurnoAsignacion = strtoupper((string)$Asg['Turno']);
                                            $GrupoAsignacionEtiqueta = SgceGrupoNombreVisual($Asg, $TipoPeriodizacionAdmin);
                                        ?>
                                        <span class="AsignacionGrupoBadgeFull" title="<?= htmlspecialchars($GrupoAsignacionEtiqueta, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($GrupoAsignacionEtiqueta, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <td data-label="Horas" class="text-center"><span class="badge rounded-pill text-bg-light"><?= (int)($Asg['HorasSemana'] ?? 0) ?> h</span></td>

                                    
                                    <td data-label="Calificaciones" class="text-center">
                                        <div class="ExportIcons">
                                            <a class="ExportIcon ExportExcel"
                                               target="_blank" rel="noopener noreferrer"
                                               title="Exportar calificaciones en Excel"
                                               href="ExportarCalificaciones.php?AsignacionId=<?= (int)$Asg['Id'] ?>&Tipo=Excel">
                                                <i class="fa-solid fa-file-excel" aria-hidden="true"></i><span class="ExportText">Excel</span>
                                            </a>

                                            <a class="ExportIcon ExportPdf"
                                               target="_blank" rel="noopener noreferrer"
                                               title="Exportar calificaciones en PDF"
                                               href="ExportarCalificaciones.php?AsignacionId=<?= (int)$Asg['Id'] ?>&Tipo=Pdf">
                                                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i><span class="ExportText">PDF</span>
                                            </a>
                                        </div>
                                    </td>

                                    
                                    <td data-label="Asistencia de hoy" class="text-center">
                                        <div class="ExportIcons">
                                            <a class="ExportIcon ExportExcel ExportHoy"
                                               target="_blank" rel="noopener noreferrer"
                                               title="Exportar asistencias de hoy en Excel"
                                               href="ExportarAsistencia.php?AsignacionId=<?= (int)$Asg['Id'] ?>&Tipo=Excel&Rango=Hoy">
                                                <i class="fa-solid fa-file-excel" aria-hidden="true"></i><span class="ExportText">Excel</span>
                                            </a>

                                            <a class="ExportIcon ExportPdf ExportHoy"
                                               target="_blank" rel="noopener noreferrer"
                                               title="Exportar asistencias de hoy en PDF"
                                               href="ExportarAsistencia.php?AsignacionId=<?= (int)$Asg['Id'] ?>&Tipo=Pdf&Rango=Hoy">
                                                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i><span class="ExportText">PDF</span>
                                            </a>
                                        </div>
                                    </td>

                                    
                                    <td data-label="Todas las asistencias" class="text-center">
                                        <div class="ExportIcons">
                                            <a class="ExportIcon ExportExcel ExportTodas"
                                               target="_blank" rel="noopener noreferrer"
                                               title="Exportar todas las asistencias en Excel"
                                               href="ExportarAsistencia.php?AsignacionId=<?= (int)$Asg['Id'] ?>&Tipo=Excel&Rango=Todas<?= $QueryCicloActivoAsistencia ?>">
                                                <i class="fa-solid fa-file-excel" aria-hidden="true"></i><span class="ExportText">Excel</span>
                                            </a>

                                            <a class="ExportIcon ExportPdf ExportTodas"
                                               target="_blank" rel="noopener noreferrer"
                                               title="Exportar todas las asistencias en PDF"
                                               href="ExportarAsistencia.php?AsignacionId=<?= (int)$Asg['Id'] ?>&Tipo=Pdf&Rango=Todas<?= $QueryCicloActivoAsistencia ?>">
                                                <i class="fa-solid fa-file-pdf" aria-hidden="true"></i><span class="ExportText">PDF</span>
                                            </a>
                                        </div>
                                    </td>

                                    <td data-label="Acciones" class="text-center">
                                            <div class="AdminActions">
<button type="button" class="ActionBtn ActionEdit BtnAsignacionEdit" data-bs-toggle="modal" data-bs-target="#EAsg<?= (int)$Asg['Id'] ?>">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>Editar</span>
                                        </button>

                                        <form method="POST" novalidate class="m-0 p-0" data-sgce-confirm="delete" data-sgce-confirm-title="DESACTIVAR ASIGNACIÓN" data-sgce-confirm-subtitle="CONTROL ACADÉMICO" data-sgce-confirm-message="¿DESEAS DESACTIVAR ESTA ASIGNACIÓN? SI YA TIENE CALIFICACIONES O ASISTENCIAS EL SISTEMA LA PROTEGERÁ." data-sgce-confirm-detail="Si ya tiene calificaciones o asistencias, el sistema protegerá la información relacionada." data-sgce-confirm-button="SÍ, DESACTIVAR" data-sgce-confirm-loading="DESACTIVANDO..." data-sgce-confirm-icon="fa-link-slash">
                    <?php echo CampoCsrf(); ?>
                                            <input type="hidden" name="Tab" value="asignaciones">
                                            <button type="button" formnovalidate data-sgce-asignacion-delete="1" name="DelAsignacion" value="<?= (int)$Asg['Id'] ?>" class="ActionBtn ActionDelete BtnAsignacionDelete">
                                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i><span>Eliminar</span>
                                            </button>
                                        </form>
                                            </div>
                                        </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>

                        </table>
                    </div>

                    
                    <div class="SgcePartialPager" data-sgce-partial-pager="asignaciones">


                    
                        <?= SgceRenderPager('PagAsig', $PagAsig, $TotalAsignacionesTabla, $PageSizeAsignaciones, ['Tab' => 'asignaciones']) ?>


                    
                    </div>

                </div>
            </div>
        </div>

        <div class="SgceAjaxModals" data-sgce-partial-modals="asignaciones">
        <?php foreach($Asignaciones as $Asg): ?>
        <div class="modal fade SgceAsignacionEditModal" id="EAsg<?= (int)$Asg['Id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered ModalEditarPro SgceAsignacionEditDialog">
                <div class="modal-content">

                    <form method="POST">
                    <?php echo CampoCsrf(); ?>
                        <div class="modal-body">

                            <h6 class="mb-3 border-bottom pb-2">Editar Asignación</h6>

                            <input type="hidden" name="EditAsignacion">
                            <input type="hidden" name="Tab" value="asignaciones">
                            <input type="hidden" name="Id" value="<?= (int)$Asg['Id'] ?>">

                            <label class="small text-muted">Docente</label>
                            <select name="MaestroId" class="form-select mb-2 SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar docente..." required>
                                <?php foreach($Maestros as $M): ?>
                                    <option value="<?= (int)$M['Id'] ?>" <?= (int)$M['Id'] === (int)$Asg['MaestroId'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($M['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <label class="small text-muted">Motivo del relevo/interinato</label>
                            <input type="text" name="MotivoRelevo" class="form-control mb-3" maxlength="255" placeholder="Escribe el motivo del cambio docente, relevo o interinato." autocomplete="off" required>
                            <button type="submit" class="SgceSemanticBtn SgceBtnSave w-100"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar Cambios</button>

                        </div>
                    </form>

                </div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>


        
        
<?php endif; ?>
