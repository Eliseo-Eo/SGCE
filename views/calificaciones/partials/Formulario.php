<?php if (!defined('SGCE_APP')) { exit; } ?>
<div class="card MainCard SgcePaseCard">
    <div class="card-header SgceCapturaCabecera">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="SgceCapturaTitulo">
                <span class="SgceCapturaIcono SgceColorIcon" aria-hidden="true">📊</span>
                <div>
                    <h4 class="fw-bold mb-1">Lista de evaluación</h4>
                    <div class="text-muted">Captura las calificaciones del grupo · Escala <?= HGlobal($TextoRangoCalificacion) ?></div>
                </div>
            </div>
            <?php if ($PermitidaExcel && $Alumnos): ?>
                <a class="SgcePaseExcelAcceso" href="#SgceCalificarExcel"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Capturar con Excel</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <form method="POST" id="FormCalificaciones" data-calificacion-min="<?= HGlobal((string)$ConfigCalificacion['Minima']) ?>" data-calificacion-max="<?= HGlobal((string)$ConfigCalificacion['Maxima']) ?>" data-calificacion-aprobatoria="<?= HGlobal((string)$ConfigCalificacion['Aprobatoria']) ?>">
            <input type="hidden" name="AsignacionId" value="<?= (int)$AsignacionId ?>">
            <input type="hidden" name="PeriodoId" value="<?= (int)$PeriodoId ?>">
            <?= CampoCsrf() ?>
            <input type="hidden" name="GuardarNotes" value="1">
            <input type="hidden" name="HuellaCaptura" value="<?= HGlobal($HuellaCaptura) ?>">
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
            <?php if(!empty($Alumnos)): ?><div class="SgceStickyActions border-top d-flex align-items-center">
                <div class="SgceCapturaPieInfo">
                    <p class="SgceCapturaConteo"><?= count($Alumnos) ?> <?= count($Alumnos) === 1 ? 'alumno' : 'alumnos' ?></p>
                    <p class="small text-muted mb-0" role="status" data-sgce-captura-estado></p>
                </div>
                <?php if ($PermisoCalificaciones['Permitida']): ?><button type="submit" id="BtnGuardarCalificacionesVerdeMetalico" class="btn BtnGuardar BtnGuardarCalificacionesVerdeMetalico text-white"><span class="SgceColorIcon me-2" aria-hidden="true">💾</span><span>Guardar calificaciones</span></button>
                <?php else: ?><div class="SgceCaptureLockedHint"><i class="fa-solid fa-lock" aria-hidden="true"></i> Captura bloqueada por calendario académico</div><?php endif; ?>
            </div><?php else: ?>
                <p class="visually-hidden" role="status" data-sgce-captura-estado></p>
            <?php endif; ?>
            <input type="hidden" name="FinCaptura" value="1">
        </form>
    </div>
</div>
