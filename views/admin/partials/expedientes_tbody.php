<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php foreach($AlumnosExpedientes as $Al): ?>
                                    <tr>
                                        <td class="searchable ExpedientesAlumnoNombre"><?= htmlspecialchars($Al['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="searchable text-center">
                                            <span class="ExpedientesGroupBadge"><?= htmlspecialchars(SgceGrupoNombreVisual($Al, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?></span>
                                        </td>
                                        <td class="searchable text-center">
                                            <span class="ExpedientesTurnBadge" data-turno="<?= htmlspecialchars(SgceNormalizarMayusculas(trim((string)$Al['Turno'])), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($Al['Turno'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </td>
                                        <td class="text-center">
                                            <a class="ActionBtn BtnExpedienteOpen" href="HistorialAlumno.php?AlumnoId=<?= (int)$Al['Id'] ?>">
                                                <i class="fa-solid fa-folder-open" aria-hidden="true"></i><span>Abrir expediente</span>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>

                                    <?php if(count($AlumnosExpedientes) === 0): ?>
                                    <tr>
                                        <td colspan="4" class="ExpedientesNoData">Sin expedientes para los filtros seleccionados.</td>
                                    </tr>
                                    <?php endif; ?>
