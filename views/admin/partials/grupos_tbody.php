<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php foreach($GruposTabla as $G): ?>
                                    <tr data-etapa="<?= htmlspecialchars((string)($G['Grado'] ?? $G['EtapaOrden'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-grupo="<?= htmlspecialchars(SgceNormalizarMayusculas((string)($G['Grupo'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" data-turno="<?= htmlspecialchars(SgceNormalizarMayusculas((string)($G['Turno'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                                        <td class="searchable"><?= htmlspecialchars(SgceEtapaNombreVisual($G, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?></td>
                                        <?php if (!empty($OfertaActiva['UsaProgramas'])): ?><td class="searchable"><?= htmlspecialchars($G['ProgramaNombre'] ?? 'GENERAL', ENT_QUOTES, 'UTF-8') ?></td><?php endif; ?>
                                        <td class="searchable"><span class="GruposGrupoBadge"><?= htmlspecialchars($G['Grupo'], ENT_QUOTES, 'UTF-8') ?></span></td>

                                        <td class="searchable">
                                            <span class="GruposTurnoBadge">
                                                <?= htmlspecialchars($G['Turno'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>

                                        <td class="text-center">
                                            <div class="ExportIcons">
                                                <a class="ExportIcon ExportExcel" target="_blank" rel="noopener noreferrer" title="Calificaciones del grupo en Excel" href="ExportarCalificaciones.php?GrupoId=<?= (int)$G['Id'] ?>&Tipo=Excel">
                                                    <i class="fa-solid fa-file-excel" aria-hidden="true"></i><span class="ExportText">Excel</span>
                                                </a>
                                                <a class="ExportIcon ExportPdf" target="_blank" rel="noopener noreferrer" title="Calificaciones del grupo en PDF" href="ExportarCalificaciones.php?GrupoId=<?= (int)$G['Id'] ?>&Tipo=Pdf">
                                                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i><span class="ExportText">PDF</span>
                                                </a>
                                            </div>
                                        </td>

                                        <td class="text-center">
                                            <div class="ExportIcons">
                                                <a class="ExportIcon ExportExcel ExportTodas" target="_blank" rel="noopener noreferrer" title="Todas las asistencias del grupo en Excel" href="ExportarAsistencia.php?GrupoId=<?= (int)$G['Id'] ?>&Tipo=Excel&Rango=Todas<?= $QueryCicloActivoAsistencia ?>">
                                                    <i class="fa-solid fa-file-excel" aria-hidden="true"></i><span class="ExportText">Excel</span>
                                                </a>
                                                <a class="ExportIcon ExportPdf ExportTodas" target="_blank" rel="noopener noreferrer" title="Todas las asistencias del grupo en PDF" href="ExportarAsistencia.php?GrupoId=<?= (int)$G['Id'] ?>&Tipo=Pdf&Rango=Todas<?= $QueryCicloActivoAsistencia ?>">
                                                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i><span class="ExportText">PDF</span>
                                                </a>
                                            </div>
                                        </td>

                                        <td class="text-center">
                                            <div class="SgceAccionesFila">
                                                <button type="button" class="SgceAccionFila SgceAccionEditar" data-bs-toggle="modal" data-bs-target="#EG<?= (int)$G['Id'] ?>">
                                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>Editar</span>
                                                </button>

                                                <form method="POST" class="m-0 p-0" data-sgce-confirm="delete" data-sgce-confirm-record="<?= htmlspecialchars(SgceGrupoNombreVisual($G, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?>" data-sgce-confirm-title="DESACTIVAR GRUPO" data-sgce-confirm-subtitle="CATÁLOGO DE GRUPOS" data-sgce-confirm-message="¿DESEAS DESACTIVAR ESTE GRUPO?" data-sgce-confirm-detail="El grupo se conserva. No se puede desactivar si tiene alumnos o datos académicos asociados." data-sgce-confirm-button="SÍ, DESACTIVAR" data-sgce-confirm-loading="DESACTIVANDO..." data-sgce-confirm-icon="fa-people-group">
                    <?php echo CampoCsrf(); ?>
                                                    <input type="hidden" name="Tab" value="grupos">
                                                    <button type="submit" name="DelGrupo" value="<?= (int)$G['Id'] ?>" class="SgceAccionFila SgceAccionBaja">
                                                        <i class="fa-solid fa-user-slash" aria-hidden="true"></i><span>Desactivar</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                
                                    <?php if (!$GruposTabla): ?>
                                    <tr><td colspan="<?= !empty($OfertaActiva['UsaProgramas']) ? 7 : 6 ?>" class="text-center text-muted py-3">Sin registros para los filtros seleccionados.</td></tr>
                                    <?php endif; ?>
