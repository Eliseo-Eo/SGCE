<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }



require_once dirname(__DIR__) . '/config/Conexion.php';

$UserSession = VerificarSesionCookie($Pdo);

if (!$UserSession || $UserSession['Rol'] !== 'maestro') {
    header('Location: index.php');
    exit;
}

$MaestroId = (int)$UserSession['Id'];
$HoyDocente = date('Y-m-d');
$Stmt = $Pdo->prepare("
    SELECT A.Id AS AsignacionId, A.MateriaNombre, G.Grado, G.Grupo, G.Turno, G.ProgramaId,
           P.Id AS PeriodoId, P.Nombre AS PeriodoNombre,
           COUNT(Al.Id) AS Alumnos, COUNT(Cal.Calificacion) AS Calificados,
           COUNT(CASE WHEN Asi.Estado = 'A' THEN 1 END) AS Asistencias,
           COUNT(CASE WHEN Asi.Estado = 'F' THEN 1 END) AS Faltas,
           COUNT(CASE WHEN Asi.Estado = 'R' THEN 1 END) AS Retardos,
           COUNT(CASE WHEN Asi.Estado = 'J' THEN 1 END) AS Justificantes
    FROM Asignaciones A
    JOIN Grupos G ON A.GrupoId = G.Id AND G.CicloId = A.CicloId
    JOIN CiclosEscolares C ON C.Id = A.CicloId AND C.Activo = 1
    LEFT JOIN PeriodosEvaluacion P ON P.Id = (
        SELECT PE.Id FROM PeriodosEvaluacion PE
        WHERE PE.CicloId = A.CicloId AND PE.OfertaId = G.OfertaId AND PE.Activo = 1
        ORDER BY PE.Orden, PE.Id LIMIT 1
    )
    LEFT JOIN AlumnoInscripciones AI ON AI.CicloId = A.CicloId AND AI.GrupoId = G.Id AND AI.Estado = 'INSCRITO'
    LEFT JOIN Alumnos Al ON Al.Id = AI.AlumnoId AND Al.Activo = 1
    LEFT JOIN Calificaciones Cal ON Cal.AsignacionId = A.Id AND Cal.PeriodoId = P.Id AND Cal.AlumnoId = Al.Id
    LEFT JOIN Asistencias Asi ON Asi.CicloId = A.CicloId AND Asi.AsignacionId = A.Id AND Asi.AlumnoId = Al.Id AND Asi.FechaDia = ?
    WHERE A.MaestroId = ? AND A.Activo = 1 AND G.Activo = 1
    GROUP BY A.Id, A.MateriaNombre, G.Grado, G.Grupo, G.Turno, G.ProgramaId, P.Id, P.Nombre
    ORDER BY G.Turno, CAST(G.Grado AS UNSIGNED), G.Grado, G.Grupo, A.Id
");
$Stmt->execute([$HoyDocente, $MaestroId]);
$MisClases = $Stmt->fetchAll(PDO::FETCH_ASSOC);

$CantidadPlaneacionesDocente = $MisClases ? SgceCantidadPlaneaciones($Pdo) : 0;
$PlaneacionesPorMateria = [];
if ($CantidadPlaneacionesDocente > 0) {
    $CicloActivoDocente = SgceCicloActivo($Pdo);
    $OfertaPlaneacionesDocente = SgceOfertaActiva($Pdo);
    $StmtPlaneacionesDocente = $Pdo->prepare("
        SELECT ProgramaId, MateriaNombre, COUNT(DISTINCT Numero) AS Entregas
        FROM Planeaciones
        WHERE CicloId = ? AND OfertaId = ? AND MaestroId = ?
          AND Numero BETWEEN 1 AND ? AND Estado IN ('SUBIDA', 'APROBADA', 'DEVUELTA')
        GROUP BY ProgramaId, MateriaNombre
    ");
    $StmtPlaneacionesDocente->execute([(int)($CicloActivoDocente['Id'] ?? 0),
        (int)($OfertaPlaneacionesDocente['Id'] ?? 0), $MaestroId, $CantidadPlaneacionesDocente]);
    foreach ($StmtPlaneacionesDocente as $FilaPlaneacion) {
        $PlaneacionesPorMateria[(int)$FilaPlaneacion['ProgramaId'] . '|' . $FilaPlaneacion['MateriaNombre']] = (int)$FilaPlaneacion['Entregas'];
    }
}

$StmtAvisosMaestro = $Pdo->query("SELECT Titulo, Mensaje, FechaCreacion FROM Avisos WHERE Activo = 1 AND Publico IN ('TODOS','MAESTROS') ORDER BY FechaCreacion DESC LIMIT 3");
$AvisosMaestro = $StmtAvisosMaestro ? $StmtAvisosMaestro->fetchAll() : [];
$ConfigSistema = SgceObtenerConfiguracion($Pdo);
$NombreEscuelaMaestro = trim((string)($ConfigSistema['NombreEscuela'] ?? 'SGCE'));
?>

<!DOCTYPE html>
<html lang="es">

<head>
<?= SgceLayoutHeadBase($NombreEscuelaMaestro . ' - Portal docente', $Pdo, ['assets/css/modules/area-docente.css']) ?>
</head>

<body class="SgcePortalDocentePage">

<div class="SgcePageWrap SgceModuleWrap SgceDocenteShell">

    <section class="SgceHero MaestroHero SgceDocenteHero">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">👨‍🏫</span></div>
            <div>
                <h1>Portal Docente</h1>
                <p>Bienvenido profesor <?= htmlspecialchars($UserSession['NombreCompleto']) ?></p>
            </div>
        </div>

        <div class="SgceHeroActions">
            <a href="MiCuenta.php" class="SgceHeroBtn SgceHeroAccountBtn" title="Mi cuenta"><span class="SgceHeroAccountIcon"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span><span>Mi cuenta</span><i class="fa-solid fa-chevron-right SgceHeroAccountChevron" aria-hidden="true"></i></a>

            <a href="Logout.php" class="SgceHeroBtn SgceHeroLogout" title="Cerrar sesión" aria-label="Cerrar sesión" data-sgce-confirm="logout" data-sgce-confirm-title="CERRAR SESIÓN" data-sgce-confirm-subtitle="SALIDA DEL SISTEMA" data-sgce-confirm-message="¿REALMENTE DESEAS CERRAR SESIÓN?" data-sgce-confirm-detail="Se cerrará tu sesión actual y tendrás que iniciar sesión nuevamente para entrar al sistema." data-sgce-confirm-button="SÍ, CERRAR SESIÓN" data-sgce-confirm-loading="CERRANDO SESIÓN..." data-sgce-confirm-icon="fa-right-from-bracket">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span>Cerrar sesión</span>
            </a>
        </div>
    </section>




    <?php if(!empty($AvisosMaestro)): ?>
        <section class="card card-custom MaestroAvisosPanel p-4 mb-4" aria-label="Avisos importantes">
            <div class="MaestroAvisosHeader">
                <div class="MaestroAvisosTitleBlock">
                    <span class="MaestroAvisosIcon"><span class="SgceColorIcon" aria-hidden="true">📣</span></span>
                    <div>
                        <span class="MaestroAvisosEyebrow">Comunicación escolar</span>
                        <h5>Avisos importantes</h5>
                    </div>
                </div>
                <span class="MaestroAvisosBadge"><?= count($AvisosMaestro) ?> <?= count($AvisosMaestro) === 1 ? 'aviso' : 'avisos' ?></span>
            </div>

            <div class="MaestroAvisosGrid">
                <?php foreach($AvisosMaestro as $Aviso): ?>
                    <article class="MaestroAvisoItem">
                        <div class="MaestroAvisoItemIcon"><i class="fa-solid fa-bell" aria-hidden="true"></i></div>
                        <div class="MaestroAvisoItemBody">
                            <h6><?= htmlspecialchars($Aviso['Titulo'], ENT_QUOTES, 'UTF-8') ?></h6>
                            <div class="MaestroAvisoFecha">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                <?= htmlspecialchars(date('d/m/Y H:i', strtotime($Aviso['FechaCreacion'])), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <p><?= nl2br(htmlspecialchars($Aviso['Mensaje'], ENT_QUOTES, 'UTF-8')) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <div class="MaestroClasesGrid">

        <?php if(empty($MisClases)): ?>

            <div class="MaestroEmptyState">
                <div class="MaestroEmptyNotice" role="status" aria-live="polite">

                    <div class="MaestroEmptyIcon">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    </div>

                    <div class="MaestroEmptyContent">
                        <span class="MaestroEmptyLabel">Aviso del sistema</span>
                        <h5>Sin materias asignadas</h5>
                        <p>Actualmente no tienes materias vinculadas. Cuando administración te asigne un grupo, aparecerá aquí automáticamente.</p>
                    </div>

                    <button type="button" class="MaestroEmptyClose" aria-label="Cerrar aviso" data-maestro-empty-close="true">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>

                </div>
            </div>

        <?php else: ?>

            <?php foreach($MisClases as $Clase): ?>
                <?php
                $ClaseId = (int)$Clase['AsignacionId'];
                $PeriodoClase = (int)$Clase['PeriodoId'];
                $LlaveMateria = (int)$Clase['ProgramaId'] . '|' . $Clase['MateriaNombre'];
                $EntregasClase = $PlaneacionesPorMateria[$LlaveMateria] ?? 0;
                ?>

                <div class="MaestroClaseItem">

                    <div class="card CardClase h-100">

                        <div class="CardHeader">

                            <div class="MaestroCardTop">

                                <div class="MaestroMateriaInfo">

                                    <h4>
                                        <?= htmlspecialchars($Clase['MateriaNombre']) ?>
                                    </h4>

                                    <span class="BadgeTurno">

                                        <i class="fa-solid <?= strtoupper((string)$Clase['Turno']) === 'MATUTINO' ? 'fa-sun' : 'fa-moon' ?>" aria-hidden="true"></i>

                                        <?= htmlspecialchars($Clase['Turno']) ?>

                                    </span>

                                </div>

                                <div class="MateriaIcon">
                                    <span class="SgceEmojiIcon" aria-hidden="true">📚</span>
                                </div>

                            </div>

                        </div>

                        <div class="card-body">

                            <div class="InfoGrupo mb-3">

                                <?php $TurnoClase = strtoupper((string)$Clase['Turno']); ?>
                                <div class="InfoGrupoLabel">Grupo asignado</div>

                                <div class="GrupoTurnoBadge <?= $TurnoClase === 'MATUTINO' ? 'GrupoTurnoMatutino' : 'GrupoTurnoVespertino' ?>">
                                    <i class="fa-solid <?= $TurnoClase === 'MATUTINO' ? 'fa-sun' : 'fa-moon' ?>" aria-hidden="true"></i>
                                    <?= htmlspecialchars($Clase['Grado'], ENT_QUOTES, 'UTF-8') ?> "<?= htmlspecialchars($Clase['Grupo'], ENT_QUOTES, 'UTF-8') ?>" - <?= htmlspecialchars($TurnoClase, ENT_QUOTES, 'UTF-8') ?>
                                </div>

                            </div>

                            <div class="MaestroAccionesGrid">

                                <a href="Calificar.php?AsignacionId=<?= $ClaseId ?><?= $PeriodoClase > 0 ? '&amp;PeriodoId=' . $PeriodoClase : '' ?>"
                                   class="btn BotonAccion BtnCalificaciones">

                                    <span class="SgceEmojiIcon" aria-hidden="true">📊</span>
                                    <span class="MaestroAccionTexto">
                                        <strong>Calificaciones</strong>
                                        <small><?= $PeriodoClase > 0 ? (int)$Clase['Calificados'] . ' de ' . (int)$Clase['Alumnos'] . ' calificados' : 'Sin periodo activo' ?></small>
                                        <?php if ($PeriodoClase > 0): ?><small><?= HGlobal($Clase['PeriodoNombre']) ?></small><?php endif; ?>
                                    </span>

                                </a>

                                <a href="Asistencia.php?id=<?= $Clase['AsignacionId'] ?>"
                                   class="btn BotonAccion BtnAsistencia">

                                    <span class="SgceEmojiIcon" aria-hidden="true">✅</span>
                                    <span class="MaestroAccionTexto">
                                        <strong>Asistencia de hoy</strong>
                                        <small>Asistencias <?= (int)$Clase['Asistencias'] ?> · Faltas <?= (int)$Clase['Faltas'] ?></small>
                                        <small>Retardos <?= (int)$Clase['Retardos'] ?> · Justificadas <?= (int)$Clase['Justificantes'] ?></small>
                                    </span>

                                </a>

                                <a href="Planeaciones.php?Materia=<?= urlencode($Clase['MateriaNombre']) ?>&amp;ProgramaId=<?= (int)$Clase['ProgramaId'] ?>"
                                   class="btn BotonAccion BtnPlaneacionesDocente">

                                    <span class="SgceEmojiIcon" aria-hidden="true">🗂️</span>
                                    <span class="MaestroAccionTexto">
                                        <strong>Planeaciones</strong>
                                        <small><?= $CantidadPlaneacionesDocente > 0 ? $EntregasClase . ' de ' . $CantidadPlaneacionesDocente . ' subidas' : 'Entregas desactivadas' ?></small>
                                    </span>

                                </a>

                            </div>

                            <hr class="MaestroSeparador">

                            <div class="SeccionExportar">

                                <h6 class="fw-bold mb-3">
                                    <span class="SgceEmojiIcon" aria-hidden="true">📤</span>
                                    Exportaciones
                                </h6>

                                <div class="MaestroExportGrid">

                                    <div>

                                        <a href="ExportarCalificaciones.php?AsignacionId=<?= $Clase['AsignacionId'] ?>&Tipo=Excel&TodosPeriodos=1"
                                           class="btn BtnExport ExportCalifExcel w-100">

                                            <span class="SgceEmojiIcon" aria-hidden="true">📗</span>
                                            Kardex Excel

                                        </a>

                                    </div>

                                    <div>

                                        <a href="ExportarCalificaciones.php?AsignacionId=<?= $Clase['AsignacionId'] ?>&Tipo=Pdf&TodosPeriodos=1"
                                           target="_blank" rel="noopener noreferrer"
                                           class="btn BtnExport ExportCalifPdf w-100">

                                            <span class="SgceEmojiIcon" aria-hidden="true">📕</span>
                                            Kardex PDF

                                        </a>

                                    </div>

                                    <div>

                                        <a href="ExportarAsistencia.php?AsignacionId=<?= $Clase['AsignacionId'] ?>&Tipo=Excel&Rango=Hoy"
                                           class="btn BtnExport ExportAsisExcel w-100">

                                            <span class="SgceEmojiIcon" aria-hidden="true">📗</span>
                                            Asist. hoy Excel

                                        </a>

                                    </div>

                                    <div>

                                        <a href="ExportarAsistencia.php?AsignacionId=<?= $Clase['AsignacionId'] ?>&Tipo=Pdf&Rango=Hoy"
                                           target="_blank" rel="noopener noreferrer"
                                           class="btn BtnExport ExportAsisPdf w-100">

                                            <span class="SgceEmojiIcon" aria-hidden="true">📕</span>
                                            Asist. hoy PDF

                                        </a>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>




<?= SgceLayoutSharedJs(['assets/js/shared/maestro-empty-state.js']) ?>
</body>
</html>
