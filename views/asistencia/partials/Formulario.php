<?php if (!defined('SGCE_APP')) { exit; } ?>
<div class="card MainCard SgcePaseCard">
    <div class="card-header SgceCapturaCabecera">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="SgceCapturaTitulo">
                <span class="SgceCapturaIcono SgceColorIcon" aria-hidden="true">📋</span>
                <div>
                    <h4 class="fw-bold mb-1">Lista de alumnos</h4>
                    <div class="text-muted">Selecciona asistencia y registra conducta solo cuando exista una incidencia.</div>
                </div>
            </div>
            <?php if ($PermitidaExcel && $Alumnos): ?>
                <a class="SgcePaseExcelAcceso" href="#SgcePaseExcel"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Capturar con Excel</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <form method="POST" id="FormPaseLista">
            <?= CampoCsrf() ?>
            <input type="hidden" name="asignacion_id" value="<?= (int)$AsignacionId ?>">
            <input type="hidden" name="Fecha" value="<?= HGlobal($FechaConsulta) ?>">
            <input type="hidden" name="guardar" value="1">
            <input type="hidden" name="CambiosAsistencia" value="[]" id="SgcePaseCambios">
            <input type="hidden" name="HuellaCaptura" value="<?= HGlobal($HuellaCaptura) ?>">
            <div class="SgcePaseBarra">
                <?php if ($Alumnos): ?>
                    <div class="SgcePaseFiltros" hidden>
                        <div>
                            <label for="SgcePaseBuscar">Buscar alumno</label>
                            <input type="search" class="form-control" id="SgcePaseBuscar" placeholder="Buscar por nombre" autocomplete="off">
                        </div>
                        <div>
                            <label for="SgcePaseFiltro">Mostrar</label>
                            <select class="form-select" id="SgcePaseFiltro" data-sgce-select="neutral"
                                    data-sgce-searchless="1" data-sgce-search-panel-width="232">
                                <option value="">Todo el grupo</option>
                                <option value="F">Faltas</option>
                                <option value="R">Retardos</option>
                                <option value="J">Justificantes</option>
                                <option value="conducta">Reportes de conducta</option>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="SgceAsistenciaResumen" aria-label="Resumen de estados en la lista">
                    <span class="SgceAsistenciaResumenTitulo" id="SgcePaseResumenTitulo"><?= $YaSeRegistro ? 'Selección de la lista' : 'Pase sin guardar' ?></span>
                    <span class="SgceResumenA"><strong id="ResumenListaAsistencia"><?= (int)$ResumenAsistencia['A'] ?></strong> asistencias</span>
                    <span class="SgceResumenF"><strong id="ResumenListaFalta"><?= (int)$ResumenAsistencia['F'] ?></strong> faltas</span>
                    <span class="SgceResumenR"><strong id="ResumenListaRetardo"><?= (int)$ResumenAsistencia['R'] ?></strong> retardos</span>
                    <span class="SgceResumenJ"><strong id="ResumenListaJustificante"><?= (int)$ResumenAsistencia['J'] ?></strong> justificantes</span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 SgceTable SgceAttendanceMobileTable SgceConductaTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Alumno</th>
                            <th class="text-center SgceAsistenciaEstadoCol">Estado</th>
                            <th class="SgceConductaCol">Conducta y disciplina</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(empty($Alumnos)): ?>
                        <tr><td colspan="3"><?= SgceComponenteTablaVacia('No hay alumnos registrados') ?></td></tr>
                    <?php else: foreach($Alumnos as $a): ?>
                        <?php
                            $AlumnoIdFila = (int)$a['Id'];
                            $EstadoGuardado = $EstadosRegistrados[$AlumnoIdFila] ?? '';
                            $EstadoBase = $EstadoGuardado ?: 'A';
                            $EstadoActual = $EstadosBorrador[$AlumnoIdFila] ?? $EstadoBase;
                            $NombresEstado = ['A' => 'Asistencia', 'F' => 'Falta', 'R' => 'Retardo', 'J' => 'Justificante'];
                            $ConductaActual = $ConductaPaseLista[$AlumnoIdFila] ?? null;
                            $TieneConducta = is_array($ConductaActual) && (($ConductaActual['Estado'] ?? '') !== 'CANCELADO');
                            if (!$TieneConducta) { $ConductaActual = null; }
                            $ConductaBloqueada = $TieneConducta && (($ConductaActual['Estado'] ?? 'PENDIENTE') !== 'PENDIENTE');
                            $TipoActual = $ConductaActual['Tipo'] ?? 'REPORTE';
                            $SeveridadActual = $ConductaActual['Severidad'] ?? 'LEVE';
                            $RegistrarActual = ($TieneConducta && !$ConductaBloqueada) ? '1' : '0';
                            $TextoBotonConducta = $TieneConducta ? ($ConductaBloqueada ? 'Ver reporte' : 'Editar reporte') : 'Registrar reporte';
                            $TextoEstadoConducta = $TieneConducta ? ('Reporte guardado · ' . SgceConductaTextoEstado((string)$ConductaActual['Estado'])) : 'Conducta normal por defecto.';
                            $ClaseEstadoConducta = $TieneConducta ? 'text-success fw-bold' : 'text-muted';
                            $BorradorReporte = $ReportesBorrador[$AlumnoIdFila] ?? null;
                            $Recuperado = !empty($BorradorReporte['Aplicable']);
                            $DatosReporte = $Recuperado ? $BorradorReporte : $ConductaActual;
                            if ($Recuperado) { $RegistrarActual = $BorradorReporte['Registrar']; }
                            $AtributoDeshabilitado = $Recuperado ? '' : ' disabled';

                        ?>
                        <tr class="SgceConductaAlumnoRow" data-alumno-id="<?= $AlumnoIdFila ?>">
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="AlumnoAvatar AlumnoAvatarEmoji"><span class="SgceAlumnoEmoji" aria-hidden="true">🧑‍🎓</span></div>
                                    <div>
                                        <div class="AlumnoNombre"><?= HGlobal($a['NombreCompleto']) ?></div>
                                        <small class="SgceConductaFilaEstado <?= HGlobal($ClaseEstadoConducta) ?>"><?= HGlobal($TextoEstadoConducta) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <label class="visually-hidden" for="EstadoAsistencia<?= $AlumnoIdFila ?>">Asistencia de <?= HGlobal($a['NombreCompleto']) ?></label>
                                <select id="EstadoAsistencia<?= $AlumnoIdFila ?>" name="estado[<?= $AlumnoIdFila ?>]" data-estado-base="<?= HGlobal($EstadoBase) ?>" class="form-select EstadoSelect" data-sgce-select="neutral" data-sgce-searchless="1" data-sgce-search-panel-width="188">
                                    <option value="A" <?= $EstadoActual==='A'?'selected':'' ?>>✅ Asistencia</option>
                                    <option value="F" <?= $EstadoActual==='F'?'selected':'' ?>>❌ Falta</option>
                                    <option value="R" <?= $EstadoActual==='R'?'selected':'' ?>>⏰ Retardo</option>
                                    <option value="J" <?= $EstadoActual==='J'?'selected':'' ?>>📄 Justificante</option>
                                </select>
                                <?php if (isset($EstadosBorrador[$AlumnoIdFila]) && $EstadoActual !== $EstadoGuardado): ?>
                                    <small class="d-block text-muted">Guardado: <?= HGlobal($NombresEstado[$EstadoGuardado] ?? 'Sin captura') ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="SgceConductaCell">
                                <input type="hidden" class="ConductaHuella"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][huella]" value="<?= hash('sha256', serialize($ConductaPaseLista[$AlumnoIdFila] ?? null)) ?>">
                                <input type="hidden" class="ConductaRegistrar"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][registrar]" value="<?= HGlobal($RegistrarActual) ?>">
                                <input type="hidden" class="ConductaTipo"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][tipo]" value="<?= HGlobal($DatosReporte['Tipo'] ?? $TipoActual) ?>">
                                <input type="hidden" class="ConductaSeveridad"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][severidad]" value="<?= HGlobal($DatosReporte['Severidad'] ?? $SeveridadActual) ?>">
                                <input type="hidden" class="ConductaCategoria"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][categoria]" value="<?= HGlobal($DatosReporte['Categoria'] ?? '') ?>">
                                <input type="hidden" class="ConductaMotivo"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][motivo]" value="<?= HGlobal($DatosReporte['MotivoCorto'] ?? '') ?>">
                                <input type="hidden" class="ConductaDetalle"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][detalle]" value="<?= HGlobal($DatosReporte['Detalle'] ?? '') ?>">
                                <input type="hidden" class="ConductaAccion"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][accion]" value="<?= HGlobal($DatosReporte['AccionTomada'] ?? '') ?>">
                                <input type="hidden" class="ConductaVisiblePadre"<?= $AtributoDeshabilitado ?> name="conducta[<?= $AlumnoIdFila ?>][visible_padre]" value="<?= !empty($DatosReporte['VisiblePadre']) ? '1' : '0' ?>">
                                <button type="button"
                                        class="btn SgceConductaModalBtn <?= $TieneConducta ? 'is-registered' : '' ?>"
                                        data-alumno-id="<?= $AlumnoIdFila ?>"
                                        data-alumno-nombre="<?= HGlobal($a['NombreCompleto']) ?>"
                                        data-conducta-guardada="<?= $TieneConducta ? '1' : '0' ?>"
                                        data-conducta-bloqueada="<?= $ConductaBloqueada ? '1' : '0' ?>"
                                        data-conducta-estado="<?= HGlobal($ConductaActual['Estado'] ?? 'PENDIENTE') ?>"
                                        data-conducta-visible-padre="<?= !empty($ConductaActual['VisiblePadre']) ? '1' : '0' ?>"
                                        data-clase-contexto="<?= HGlobal(($InfoClase['Grado'] ?? '') . '° ' . ($InfoClase['Grupo'] ?? '') . ' · ' . ($InfoClase['MateriaNombre'] ?? '')) ?>">
                                    <span class="SgceConductaBtnIcon" aria-hidden="true"><?= $TieneConducta ? '✅' : '📝' ?></span>
                                    <span class="SgceConductaBtnText"><?= HGlobal($TextoBotonConducta) ?></span>
                                </button>
                                <?php if ($BorradorReporte && !$Recuperado): ?>
                                    <details class="small mt-1">
                                        <summary>El reporte cambió. Ver borrador sin aplicar</summary>
                                        <?php if ($BorradorReporte['Registrar'] === '0'): ?>
                                            <p class="mb-0">Se había solicitado quitar el reporte.</p>
                                        <?php else: ?>
                                            <p class="mb-0"><?= HGlobal(SgceConductaTextoTipo($BorradorReporte['Tipo'])) ?> · <?= HGlobal(SgceConductaTextoSeveridad($BorradorReporte['Severidad'])) ?><?= $BorradorReporte['VisiblePadre'] ? ' · Compartir tras la revisión' : ' · Solo personal escolar' ?></p>
                                            <?php foreach (['Categoria' => 'Categoría', 'MotivoCorto' => 'Motivo', 'Detalle' => 'Detalle', 'AccionTomada' => 'Acción tomada'] as $Campo => $Etiqueta): ?>
                                                <?php if ($BorradorReporte[$Campo] !== ''): ?>
                                                    <p class="mb-0"><strong><?= $Etiqueta ?></strong> <?= HGlobal($BorradorReporte[$Campo]) ?></p>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </details>
                                <?php endif; ?>
                                <?php if($ConductaBloqueada): ?>
                                    <div class="small text-muted mt-1">Revisado por administración.</div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    <?php if ($Alumnos): ?>
                        <tr id="SgcePaseSinCoincidencias" hidden><td colspan="3">No hay alumnos que coincidan con el filtro.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="modal fade SgceModal SgceModal--large" id="ModalConductaPaseLista" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="ModalConductaPaseListaTitulo" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg SgceConductaModalDialog SgceModalDialog">
                    <div class="modal-content SgceConductaModalContent SgceModalContent">
                        <div class="modal-header SgceConductaModalHeader SgceModalHeader">
                            <div class="SgceConductaModalIcon SgceModalIcon" aria-hidden="true"><i class="fa-solid fa-clipboard-check"></i></div>
                            <div class="SgceConductaModalTitleText SgceModalHeading">
                                <span class="SgceModalEyebrow">Conducta y disciplina</span>
                                <h5 class="modal-title SgceModalTitle" id="ModalConductaPaseListaTitulo">Reporte de conducta</h5>
                                <div class="SgceConductaAlumnoPill SgceModalContext" aria-live="polite"><span class="SgceConductaAlumnoLabel" id="ModalConductaAlumnoNombre">Selecciona un alumno.</span> <span class="SgceConductaContextLabel" id="ModalConductaClaseContexto"></span></div>
                            </div>
                            <button type="button" class="SgceModalClose" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        </div>
                        <div class="modal-body SgceModalBody">
                            <div class="SgceConductaModalNotice small SgceModalBanner" id="ModalConductaAviso">
                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                <span>Agrega el reporte al pase. Quedará guardado cuando confirmes el pase de lista.</span>
                            </div>
                            <label class="SgceConductaPadreBox mb-3" for="ModalConductaVisiblePadre">
                                <input type="checkbox" id="ModalConductaVisiblePadre" value="1">
                                <span class="SgceConductaPadreIcon" aria-hidden="true"><i class="fa-solid fa-eye-slash" aria-hidden="true"></i></span>
                                <span class="SgceConductaPadreText">
                                    <strong>Compartir con familias tras la revisión</strong>
                                    <small>El reporte se muestra a las familias cuando administración lo valida o cambia su estado a seguimiento o cerrado.</small>
                                    <span class="SgceConductaPadreEstado" id="ModalConductaVisiblePadreEstado">Solo personal escolar</span>
                                </span>
                            </label>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="ModalConductaTipo">Tipo</label>
                                    <select class="form-select" id="ModalConductaTipo">
                                        <?php foreach(SgceConductaTipos() as $TipoConducta): ?>
                                            <option value="<?= HGlobal($TipoConducta) ?>"><?= HGlobal(SgceConductaTextoTipo($TipoConducta)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ModalConductaSeveridad">Severidad</label>
                                    <select class="form-select" id="ModalConductaSeveridad">
                                        <?php foreach(SgceConductaSeveridades() as $SeveridadConducta): ?>
                                            <option value="<?= HGlobal($SeveridadConducta) ?>"><?= HGlobal(SgceConductaTextoSeveridad($SeveridadConducta)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ModalConductaCategoria">Categoría</label>
                                    <input type="text" class="form-control SgceConductaUppercase" id="ModalConductaCategoria" maxlength="80" placeholder="DISCIPLINA">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="ModalConductaMotivo">Motivo corto <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control SgceConductaUppercase" id="ModalConductaMotivo" maxlength="180" placeholder="EJ. INTERRUMPE LA CLASE">
                                    <div class="invalid-feedback">Captura el motivo corto del reporte.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="ModalConductaDetalle">Detalle opcional</label>
                                    <textarea class="form-control SgceConductaUppercase" id="ModalConductaDetalle" rows="4" maxlength="1200" placeholder="DESCRIBE BREVEMENTE LO OCURRIDO"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="ModalConductaAccion">Acción tomada</label>
                                    <textarea class="form-control SgceConductaUppercase" id="ModalConductaAccion" rows="4" maxlength="800" placeholder="DIÁLOGO, CANALIZACIÓN, AVISO A PREFECTURA"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer SgceModalFooter">
                            <button type="button" class="btn SgceConductaRemoveBtn SgceModalButton SgceModalButton--danger" id="ModalConductaQuitar" hidden><i class="fa-solid fa-trash" aria-hidden="true"></i><span>Quitar reporte</span></button>
                            <button type="button" class="btn SgceConductaCancelBtn SgceModalButton SgceModalButton--cancel" id="ModalConductaCancelar" data-bs-dismiss="modal"><i class="fa-solid fa-xmark" aria-hidden="true"></i><span>Cancelar</span></button>
                            <button type="button" class="btn SgceConductaSaveBtn SgceModalButton SgceModalButton--save" id="ModalConductaGuardar"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i><span>Agregar al pase</span></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!empty($Alumnos)): ?>
                <div class="SgceStickyActions border-top">
                    <div class="SgceCapturaPieInfo">
                        <p class="SgceCapturaConteo" id="SgcePaseVisibles" role="status"><?= count($Alumnos) ?> de <?= count($Alumnos) ?> alumnos</p>
                        <p class="small text-muted mb-0" role="status" data-sgce-captura-estado></p>
                    </div>
                    <button type="submit" id="BtnGuardarAsistenciaVerdeMetalico" class="btn BtnGuardar BtnAsistenciaVerdeMetalico">
                        <span class="me-2" aria-hidden="true">💾</span><?= $YaSeRegistro ? 'Actualizar pase de lista' : 'Guardar pase de lista' ?>
                    </button>
                </div>
            <?php else: ?>
                <span hidden data-sgce-captura-estado></span>
            <?php endif; ?>
            <input type="hidden" name="FinCaptura" value="1">
        </form>
    </div>
</div>
