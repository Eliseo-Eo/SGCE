<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($TabActual === 'alumnos'): ?>
<div class="tab-pane fade show active SgceActivePane" id="alumnos">
            <div class="row MaestrosLayoutRow AlumnosLayoutRow">

                <div class="col-xl-3 col-lg-4 MaestrosSideCol AlumnosSideCol">

                    <div class="card card-custom MaestrosSideCard AlumnosSideCard AlumnosRegisterCard mb-3">
                        <div class="card-header-custom MaestrosCardTitle AlumnosCardTitle">
                            <span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">🧒</span> Inscribir Alumno
                        </div>

                        <div class="card-body">
                            <form method="POST" class="MaestrosFormStack AlumnosFormStack">
                    <?php echo CampoCsrf(); ?>
                                <input type="hidden" name="AltaAlumno">
                                <input type="hidden" name="Tab" value="alumnos">

                                <div class="MaestrosFieldGroup AlumnosFieldGroup">
                                    <label>Nombre completo</label>
                                    <input type="text"
                                           name="Nombre"
                                           class="form-control form-control-sm MaestrosInput AlumnosInput SoloLetrasMayus"
                                           placeholder="NOMBRE COMPLETO"
                                           maxlength="160"
                                           required
                                           pattern="^[A-ZÁÉÍÓÚÜÑ\s]+$"
                                           title="Solo letras y espacios"
                                           autocomplete="off">
                                </div>

                                <div class="MaestrosFieldGroup AlumnosFieldGroup">
                                    <label>Grupo</label>
                                    <select data-sgce-select="neutral" name="GrupoId" class="form-select form-select-sm MaestrosInput AlumnosInput" required>
                                        <option value="">SELECCIONAR...</option>
                                        <?php foreach($Grupos as $G): ?>
                                            <option value="<?= (int)$G['Id'] ?>">
                                                <?= htmlspecialchars(SgceGrupoNombreVisual($G, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <button type="submit" id="BtnGuardarAlumnoVerdeMetalico" class="BtnAlumnoGuardarMetalico w-100">
                                    <span class="SgceColorIcon" aria-hidden="true">✅</span> Registrar Alumno
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="card card-custom MaestrosSideCard AlumnosSideCard AlumnosImportCard SgceImportCard">
                        <div class="card-header-custom MaestrosCardTitle AlumnosCardTitle AlumnosImportTitle">
                            <span class="SgceColorIcon SgceTitleIcon" aria-hidden="true"><i class="fa-solid fa-file-import"></i></span> IMPORTAR DATOS
                        </div>

                        <div class="card-body SgceImportBody">
                            <form action="Importar.php" method="POST" enctype="multipart/form-data" class="SgceImportForm MaestrosFormStack AlumnosFormStack" data-sgce-confirm="import" data-sgce-confirm-title="CONFIRMAR IMPORTACIÓN" data-sgce-confirm-subtitle="IMPORTAR ALUMNOS" data-sgce-confirm-message="¿REALMENTE DESEAS IMPORTAR ESTE ARCHIVO DE ALUMNOS?" data-sgce-confirm-detail="Si el archivo trae columnas AÑO, GRUPO y TURNO, SGCE importará cada alumno en su grupo. Si solo trae nombres, usará el grupo destino seleccionado." data-sgce-confirm-button="SÍ, IMPORTAR ALUMNOS" data-sgce-confirm-loading="IMPORTANDO ALUMNOS..." data-sgce-confirm-icon="fa-users">
                    <?php echo CampoCsrf(); ?>
                                <input type="hidden" name="ImportarAlumnos" value="1">
                                <input type="hidden" name="Tab" value="alumnos">


                                <div class="SgceImportFormat"><span class="SgceImportFormatLabel">FORMATO</span><div class="SgceImportChips"><span>NOMBRE</span><span>AÑO</span><span>GRUPO</span><span>TURNO</span></div><p><strong>EJEMPLO</strong> ANA LÓPEZ, 1, A, MATUTINO</p></div>
                                <div class="MaestrosFieldGroup AlumnosFieldGroup">
                                    <label>GRUPO DESTINO (OPCIONAL)</label>
                                    <select data-sgce-select="neutral" name="GrupoId" class="form-select form-select-sm MaestrosInput AlumnosInput">
                                        <option value="">USAR GRUPO DEL ARCHIVO...</option>
                                        <?php foreach($Grupos as $G): ?>
                                            <option value="<?= (int)$G['Id'] ?>">
                                                <?= htmlspecialchars(SgceGrupoNombreVisual($G, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="SgceImportDrop"><input type="file" name="CsvAlumnos" class="form-control form-control-sm MaestrosInput MaestrosFileInput AlumnosInput AlumnosFileInput" accept=".csv,.xlsx" required></div>

                                <div class="SgceImportActions">
<button type="submit" id="BtnImportarAlumnoAzulMetalico" class="BtnAlumnoImportarMetalico SgceImportMainBtn SgceSemanticBtn SgceBtnUtility"><i class="fa-solid fa-file-import" aria-hidden="true"></i><span>IMPORTAR ARCHIVO</span></button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>

                <div class="col-xl-9 col-lg-8 MaestrosTableCol AlumnosTableCol">

                    <div class="card card-custom p-3 AlumnosTableCard">

                        <div class="SgceTableHeaderStack mb-3 AlumnosTableTop">
                            <div class="SgceTableHeaderTitle">
                                <h6 class="mb-0 text-muted SgceInlineTitle"><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">🎓</span><span>Padrón de Alumnos</span></h6>
                            </div>

                            <form method="GET" class="SgceFilterBar SgceFilterBarAlumnos SgceServerFilterBar" data-sgce-server-filter="1">
                                <input type="hidden" name="Tab" value="alumnos">
                                <input type="hidden" name="PagAlumnos" value="1">
                                <div class="input-group input-group-sm search-container SgceFilterSearch">
                                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                                    <input type="text" id="SearchAlumnos" name="BuscarAlumnos" value="<?= htmlspecialchars((string)($FiltroAlumnos['buscar'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="form-control" placeholder="Buscar alumno...">
                                </div>

                                <select data-sgce-select="neutral" name="EtapaFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar alumnos por etapa">
                                    <option value="">Etapa</option>
                                    <?php foreach($FiltroAlumnosEtapas as $O): ?>
                                        <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroAlumnos['etapa'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <select data-sgce-select="neutral" name="GrupoFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar alumnos por grupo">
                                    <option value="">Grupo</option>
                                    <?php foreach($FiltroAlumnosLetras as $O): ?>
                                        <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroAlumnos['grupo'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <select data-sgce-select="neutral" name="TurnoFiltro" class="form-select form-select-sm SgceQuickFilter" aria-label="Filtrar alumnos por turno">
                                    <option value="">Turno</option>
                                    <?php foreach($FiltroAlumnosTurnos as $O): ?>
                                        <option value="<?= htmlspecialchars($O['Value'], ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroAlumnos['turno'] ?? '', $O['Value']) ?>><?= htmlspecialchars($O['Label'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>

                                <div class="SgceToolbarActions">
                                    <a class="SgceClearFiltersBtn" href="Admin.php?Tab=alumnos" title="Limpiar filtros"><i class="fa-solid fa-eraser" aria-hidden="true"></i><span>Limpiar</span></a>
                                                                    <?= SgceReporteBotones('alumnos', [
                                                                        'BuscarAlumnos'=>$FiltroAlumnos['buscar']??'', 'GrupoIdFiltro'=>$FiltroAlumnos['grupo_id']??0,
                                                                        'EtapaFiltro'=>$FiltroAlumnos['etapa']??0, 'GrupoFiltro'=>$FiltroAlumnos['grupo']??'',
                                                                        'TurnoFiltro'=>$FiltroAlumnos['turno']??'', 'CicloIdFiltro'=>$FiltroAlumnos['ciclo_id']??0
                                                                    ]) ?>
                                </div>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="TableAlumnos" data-sgce-server-paged="1">

                                <thead>
                                    <tr>
                                        <th>Matrícula</th>
                                        <th>Nombre del Alumno</th>
                                        <th class="text-center">Grupo</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>

                                <tbody data-sgce-partial-tbody="alumnos">
                                    <?php foreach($Alumnos as $Al): ?>
                                    <tr data-etapa="<?= htmlspecialchars((string)($Al['Grado'] ?? $Al['EtapaOrden'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-grupo="<?= htmlspecialchars(SgceNormalizarMayusculas((string)($Al['Grupo'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" data-turno="<?= htmlspecialchars(SgceNormalizarMayusculas((string)($Al['Turno'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                                        <td class="searchable"><span class="badge bg-light text-dark border"><?= htmlspecialchars($Al['Matricula'] ?: 'AUTOMÁTICA', ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="searchable"><?= htmlspecialchars($Al['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?></td>

                                        <td class="searchable text-center">
                                            <?= $Al['Grado']
                                                ? "<span class='badge AlumnosGroupBadge'>".htmlspecialchars(SgceGrupoNombreVisual($Al, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8')."</span>"
                                                : '<span class="text-danger small fw-bold">Sin Grupo</span>' ?>
                                        </td>

                                        <td class="text-center">
                                            <div class="AdminActions AlumnosActions SgceAccionesFila">
                                                <a class="ActionBtn BtnStudentFile SgceAccionFila" href="HistorialAlumno.php?AlumnoId=<?= (int)$Al['Id'] ?>">
                                                    <span class="SgceColorIcon" aria-hidden="true">🗂️</span><span>Expediente</span>
                                                </a>

                                                <button class="ActionBtn BtnStudentEdit SgceAccionFila SgceAccionEditar" data-bs-toggle="modal" data-bs-target="#EAl<?= (int)$Al['Id'] ?>">
                                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>Editar</span>
                                                </button>

                                                <form method="POST" class="m-0 p-0" data-sgce-confirm="delete" data-sgce-confirm-record="<?= htmlspecialchars($Al['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>" data-sgce-confirm-title="DAR DE BAJA ALUMNO" data-sgce-confirm-subtitle="BAJA ADMINISTRATIVA" data-sgce-confirm-message="¿DESEAS DAR DE BAJA A ESTE ALUMNO?" data-sgce-confirm-detail="La baja afecta la inscripción del ciclo activo; su historial se conserva." data-sgce-confirm-button="SÍ, DAR DE BAJA" data-sgce-confirm-loading="DANDO DE BAJA..." data-sgce-confirm-icon="fa-user-minus">
                    <?php echo CampoCsrf(); ?>
                                                    <input type="hidden" name="Tab" value="alumnos">
                                                    <button type="submit" name="DelAlumno" value="<?= (int)$Al['Id'] ?>" class="ActionBtn BtnStudentDelete SgceAccionFila SgceAccionBaja">
                                                        <i class="fa-solid fa-user-minus" aria-hidden="true"></i><span>Dar de baja</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>

                            </table>
                        </div>

                        <div class="SgcePartialPager" data-sgce-partial-pager="alumnos">


                            <?= SgceRenderPager('PagAlumnos', $PagAlumnos, $TotalAlumnosTabla, $PageSizeAlumnos, ['Tab' => 'alumnos']) ?>


                        </div>

                    </div>

                </div>

            </div>
        </div>

        <div class="SgceAjaxModals" data-sgce-partial-modals="alumnos">
        <?php foreach($Alumnos as $Al): ?>
        <div class="modal fade MaestroEdicion" aria-label="Editar alumno" id="EAl<?= (int)$Al['Id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
            <header class="MaestroCabecera"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><h2>Editar alumno</h2></header>

                    <form method="POST">
                    <?php echo CampoCsrf(); ?>
                        <div class="modal-body">

                            <input type="hidden" name="EditAlumno">
                            <input type="hidden" name="Tab" value="alumnos">
                            <input type="hidden" name="Id" value="<?= (int)$Al['Id'] ?>">

                            <div class="mb-3">
                                <label class="small">Nombre</label>
                                <input type="text"
                                       name="Nombre"
                                       value="<?= htmlspecialchars($Al['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?>"
                                       class="form-control SoloLetrasMayus"
                                       maxlength="160"
                                       required
                                       pattern="^[A-ZÁÉÍÓÚÜÑ\s]+$"
                                       title="Solo letras y espacios"
                                       autocomplete="off">
                            </div>

                            <div class="mb-3">
                                <label class="small">Grupo</label>
                                <select data-sgce-select="neutral" name="GrupoId" class="form-select" required>
                                    <?php foreach($Grupos as $G): ?>
                                        <option value="<?= (int)$G['Id'] ?>" <?= (int)$G['Id'] === (int)$Al['GrupoId'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(SgceGrupoNombreVisual($G, $TipoPeriodizacionAdmin), ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            </div>
                        <div class="MaestroPie">
                            <button type="button" class="SgceSemanticBtn SgceBtnCancel" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="SgceSemanticBtn SgceBtnEdit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>Guardar cambios</span></button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>

        

        
<?php endif; ?>
