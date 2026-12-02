<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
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

                                
                                    <?php if (!$MaestrosTabla): ?>
                                    <tr><td colspan="<?= 3 ?>" class="text-center text-muted py-3">Sin registros para los filtros seleccionados.</td></tr>
                                    <?php endif; ?>
