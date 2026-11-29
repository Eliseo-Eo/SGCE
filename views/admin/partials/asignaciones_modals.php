<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php foreach($Asignaciones as $Asg): ?>
<div class="modal fade MaestroEdicion SgceAsignacionEditModal" aria-label="Editar asignación" id="EAsg<?= (int)$Asg['Id'] ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered ModalEditarPro SgceAsignacionEditDialog">
        <div class="modal-content">
                    <header class="MaestroCabecera"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><h2>Editar asignación</h2></header>
            <form method="POST">
                <?php echo CampoCsrf(); ?>
                <div class="modal-body">
                    <input type="hidden" name="EditAsignacion">
                    <input type="hidden" name="Tab" value="asignaciones">
                    <input type="hidden" name="Id" value="<?= (int)$Asg['Id'] ?>">
                    <label class="small text-muted">Docente</label>
                    <select data-sgce-select="neutral" name="MaestroId" class="form-select mb-2 SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar docente..." required>
                        <?php foreach($Maestros as $M): ?>
                            <option value="<?= (int)$M['Id'] ?>" <?= (int)$M['Id'] === (int)$Asg['MaestroId'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($M['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <label class="small text-muted">Motivo del relevo/interinato</label>
                    <input type="text" name="MotivoRelevo" class="form-control mb-3" maxlength="255" placeholder="Escribe el motivo del cambio docente, relevo o interinato." autocomplete="off" required>
                    </div>
                        <div class="MaestroPie">
                            <button type="button" class="SgceSemanticBtn SgceBtnCancel" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="SgceSemanticBtn SgceBtnEdit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i><span>Guardar</span></button>
                        </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>
