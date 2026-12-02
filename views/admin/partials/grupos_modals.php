<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php foreach($GruposTabla as $G): ?>
                <div class="modal fade MaestroEdicion" aria-label="Editar grupo" id="EG<?= (int)$G['Id'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">
                            <header class="MaestroCabecera"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><h2>Editar grupo</h2></header>

                            <form method="POST">
                    <?php echo CampoCsrf(); ?>
                                <div class="modal-body">

                                    <input type="hidden" name="EditGrupo">
                                    <input type="hidden" name="Tab" value="grupos">
                                    <input type="hidden" name="Id" value="<?= (int)$G['Id'] ?>">

                                    <?php if (!empty($EtapasAcademicas)): ?>
                                    <label class="small text-muted">Etapa académica</label>
                                    <select data-sgce-select="neutral" name="EtapaId" class="form-select form-select-sm mb-2" required>
                                        <?php foreach($EtapasAcademicas as $Et): ?>
                                            <?php $NombreEtapaOpcion = SgceEtapaNombreVisual($Et, $TipoPeriodizacionAdmin); ?>
                                            <option value="<?= (int)$Et['Id'] ?>" <?= (int)($G['EtapaId'] ?? 0) === (int)$Et['Id'] ? 'selected' : '' ?>><?= htmlspecialchars($NombreEtapaOpcion, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php else: ?>
                                    <label class="small text-muted"><?= htmlspecialchars($EtiquetaEtapaAdmin, ENT_QUOTES, 'UTF-8') ?></label>
                                    <input type="text" name="Grado" value="<?= htmlspecialchars($G['Grado']) ?>" class="form-control form-control-sm mb-2 InputUpper" required maxlength="40">
                                    <?php endif; ?>

                                    <?php if (!empty($OfertaActiva['UsaProgramas'])): ?>
                                    <label class="small text-muted">Programa educativo</label>
                                    <select data-sgce-select="neutral" name="ProgramaId" class="form-select form-select-sm mb-2" required>
                                        <?php foreach($ProgramasActivos as $Ca): ?>
                                            <option value="<?= (int)$Ca['Id'] ?>" <?= (int)($G['ProgramaId'] ?? 0) === (int)$Ca['Id'] ? 'selected' : '' ?>><?= htmlspecialchars($Ca['Nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php endif; ?>

                                    <label class="small text-muted">Grupo</label>
                                    <input type="text"
                                           name="Grupo"
                                           value="<?= htmlspecialchars($G['Grupo'], ENT_QUOTES, 'UTF-8') ?>"
                                           class="form-control form-control-sm mb-2 InputUpperAscii"
                                           required
                                           pattern="^[A-Z]+$">

                                    <label class="small text-muted">Turno</label>
                                    <select data-sgce-select="neutral" name="Turno" class="form-select form-select-sm mb-2" required>
                                        <?php foreach($TurnosDisponiblesAdmin as $TurnoOpcion): ?>
                                            <option value="<?= htmlspecialchars($TurnoOpcion, ENT_QUOTES, 'UTF-8') ?>" <?= strtoupper((string)$G['Turno']) === $TurnoOpcion ? 'selected' : '' ?>><?= htmlspecialchars($TurnoOpcion, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                </div>
                                <div class="MaestroPie">
                                    <button type="button" class="SgceSemanticBtn SgceBtnCancel" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" class="SgceSemanticBtn SgceBtnEdit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>Actualizar grupo</span></button>
                                </div>
                            </form>

                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
