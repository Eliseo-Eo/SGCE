<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php foreach($MaestrosTabla as $M): ?>
            <div class="modal fade MaestroEdicion" aria-label="Editar docente" id="EM<?= (int)$M['Id'] ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <header class="MaestroCabecera"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><h2>Editar docente</h2></header>

                        <form method="POST">
                    <?php echo CampoCsrf(); ?>
                            <div class="modal-body">



                                <input type="hidden" name="EditMaestro">
                                <input type="hidden" name="Tab" value="maestros">
                                <input type="hidden" name="Id" value="<?= (int)$M['Id'] ?>">

                                <label class="small text-muted" for="EditarNombre<?= (int)$M['Id'] ?>">Nombre</label>
                                <input type="text"
                                       id="EditarNombre<?= (int)$M['Id'] ?>" name="Nombre"
                                       value="<?= htmlspecialchars($M['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>"
                                       class="form-control form-control-sm mb-2 SoloLetrasMayus"
                                       required
                                       pattern="^[A-ZÁÉÍÓÚÜÑ\s]+$"
                                       title="Solo letras y espacios"
                                       autocomplete="off">

                                <label class="small text-muted" for="EditarUser<?= (int)$M['Id'] ?>">Usuario</label>
                                <input type="text"
                                       id="EditarUser<?= (int)$M['Id'] ?>" name="User"
                                       value="<?= htmlspecialchars($M['Username'], ENT_QUOTES, 'UTF-8') ?>"
                                       class="form-control form-control-sm mb-2 TextoLibre"
                                       required
                                       autocomplete="off">

                                <p class="small text-body-secondary bg-light border rounded-3 p-3 mb-0">El docente puede cambiar su contraseña desde <strong>Mi cuenta</strong> con su correo verificado. Para ayudarle a recuperar el acceso, usa <strong>Reiniciar acceso</strong> en <strong>Usuarios y Roles</strong>.</p>

                                </div>
                            <div class="MaestroPie"><button type="button" class="MaestroBoton MaestroCancelar" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="MaestroBoton MaestroActualizar"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Actualizar docente</button>

                            </div>
                        </form>

                    </div>
                </div>
            </div>
            <?php endforeach; ?>
