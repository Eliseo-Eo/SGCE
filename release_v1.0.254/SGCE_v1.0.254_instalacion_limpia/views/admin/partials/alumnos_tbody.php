<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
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
