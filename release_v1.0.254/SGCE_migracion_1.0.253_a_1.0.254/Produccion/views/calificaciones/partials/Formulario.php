<?php if (!defined('SGCE_APP')) { exit; } ?>
<div class="card MainCard">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div><h5 class="fw-bold mb-1">Lista de evaluación</h5><span class="text-muted small">Captura las calificaciones del grupo · Escala <?= HGlobal($TextoRangoCalificacion) ?></span></div>
        <div class="badge bg-dark px-3 py-2 rounded-pill"><?= (int)$TotalAlumnos ?> Alumnos</div>
    </div>
    <div class="card-body p-0">
        <form method="POST" id="FormCalificaciones" data-calificacion-min="<?= HGlobal((string)$ConfigCalificacion['Minima']) ?>" data-calificacion-max="<?= HGlobal((string)$ConfigCalificacion['Maxima']) ?>" data-calificacion-aprobatoria="<?= HGlobal((string)$ConfigCalificacion['Aprobatoria']) ?>">
            <input type="hidden" name="AsignacionId" value="<?= (int)$AsignacionId ?>">
            <input type="hidden" name="PeriodoId" value="<?= (int)$PeriodoId ?>">
            <div class="SgcePeriodoBox mb-3">
                <label for="PeriodoIdSelect"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Periodo de evaluación</label>
                <select id="PeriodoIdSelect" class="form-select" data-asignacion-id="<?= (int)$AsignacionId ?>">
                    <?php foreach ($PeriodosDisponibles as $Periodo): ?>
                        <option value="<?= (int)$Periodo['Id'] ?>" <?= (int)$Periodo['Id'] === (int)$PeriodoId ? 'selected' : '' ?>><?= HGlobal($Periodo['CicloNombre'] . ' - ' . $Periodo['Nombre'] . ' · ' . ($EstadosPeriodosCalificar[(int)$Periodo['Id']] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?= CampoCsrf() ?>
            <input type="hidden" name="GuardarNotes" value="1">
            <input type="hidden" name="HuellaCaptura" value="<?= HGlobal($HuellaCaptura) ?>">
            <p class="small text-muted px-3 my-2" role="status" data-sgce-captura-estado></p>
            <?php
            $ConteoNotas = array_fill_keys(range(5, 10), 0);
            $OtrasNotas = 0;
            $SinNota = 0;
            foreach ($Alumnos as $AlumnoResumen) {
                $NotaResumen = $AlumnoResumen['Calificacion'];
                if ($NotaResumen === null || $NotaResumen === '') { $SinNota++; continue; }
                $NotaNumero = (float)$NotaResumen;
                if ($NotaNumero >= 5 && $NotaNumero <= 10 && floor($NotaNumero) === $NotaNumero) {
                    $ConteoNotas[(int)$NotaNumero]++;
                } else { $OtrasNotas++; }
            }
            ?>
            <div class="SgceCalificacionesResumen" aria-label="Resumen de calificaciones guardadas del periodo">
                <span class="SgceCalificacionesResumenTitulo">Calificaciones guardadas</span>
                <?php foreach ($ConteoNotas as $Nota => $Cantidad): ?>
                    <span><strong><?= (int)$Cantidad ?></strong> con <?= (int)$Nota ?></span>
                <?php endforeach; ?>
                <?php if ($OtrasNotas > 0): ?><span><strong><?= (int)$OtrasNotas ?></strong> otras calificaciones</span><?php endif; ?>
                <span><strong><?= (int)$SinNota ?></strong> sin calificar</span>
            </div>
            <div class="table-responsive"><table class="table align-middle mb-0 SgceTable SgceGradesMobileTable">
                <thead><tr><th>Alumno</th><th class="text-center SgceCalificacionValorCol">Calificación</th></tr></thead>
                <tbody>
                <?php if(empty($Alumnos)): ?><tr><td colspan="2"><?= SgceComponenteTablaVacia('No hay alumnos registrados') ?></td></tr>
                <?php else: foreach($Alumnos as $Al): ?>
                    <tr class="AlumnoRow"><td><div class="d-flex align-items-center gap-3"><div class="AlumnoAvatar AlumnoAvatarEmoji"><span class="SgceAlumnoEmoji" aria-hidden="true">🧑‍🎓</span></div><div><div class="AlumnoNombre"><?= HGlobal($Al['NombreCompleto']) ?></div></div></div></td>
                    <td><input type="number" inputmode="<?= !empty($ConfigCalificacion['Decimales']) ? 'decimal' : 'numeric' ?>" aria-label="Calificación de <?= HGlobal($Al['NombreCompleto']) ?>" name="Notas[<?= (int)$Al['AlumnoId'] ?>]" class="form-control text-center InputNota" step="<?= !empty($ConfigCalificacion['Decimales']) ? '0.01' : '1' ?>" min="<?= HGlobal((string)$ConfigCalificacion['Minima']) ?>" max="<?= HGlobal((string)$ConfigCalificacion['Maxima']) ?>" placeholder="<?= HGlobal($TextoRangoCalificacion) ?>" data-original="<?= HGlobal($Al['Calificacion'] !== null ? $Al['Calificacion'] : '') ?>" value="<?= HGlobal($Al['Calificacion'] !== null ? $Al['Calificacion'] : '') ?>" <?= $PermisoCalificaciones['Permitida'] ? '' : 'disabled' ?>></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table></div>
            <?php if(!empty($Alumnos)): ?><div class="SgceStickyActions border-top d-flex justify-content-end">
                <?php if ($PermisoCalificaciones['Permitida']): ?><button type="submit" id="BtnGuardarCalificacionesVerdeMetalico" class="btn BtnGuardar BtnGuardarCalificacionesVerdeMetalico text-white"><span class="SgceColorIcon me-2" aria-hidden="true">💾</span><span>Guardar calificaciones</span></button>
                <?php else: ?><div class="SgceCaptureLockedHint"><i class="fa-solid fa-lock" aria-hidden="true"></i> Captura bloqueada por calendario académico</div><?php endif; ?>
            </div><?php endif; ?>
            <input type="hidden" name="FinCaptura" value="1">
        </form>
    </div>
</div>
