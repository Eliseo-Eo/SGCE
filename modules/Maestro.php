<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }



require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_CalificacionesCalendario.php';
require_once dirname(__DIR__) . '/services/MaestroService.php';

$UserSession = VerificarSesionCookie($Pdo);

if (!$UserSession || $UserSession['Rol'] !== 'maestro') {
    header('Location: index.php');
    exit;
}

$MaestroId = (int)$UserSession['Id'];
$HoyDocente = date('Y-m-d');
$PeriodosDocente = SgceMaestroPeriodosPortal($Pdo, $HoyDocente);
$MisClases = SgceMaestroClasesPortal($Pdo, $MaestroId, $HoyDocente, $PeriodosDocente);
$CantidadPlaneacionesDocente = $MisClases ? SgceCantidadPlaneaciones($Pdo) : 0;
$PlaneacionesPorMateria = [];
if ($CantidadPlaneacionesDocente > 0) {
    $OfertaId = (int)(SgceOfertaActiva($Pdo)['Id'] ?? 0);
    $PlaneacionesPorMateria = SgceMaestroPlaneacionesPortal($Pdo, $MaestroId, $OfertaId, $CantidadPlaneacionesDocente);
}

$StmtAvisosMaestro = $Pdo->query("SELECT Titulo, Mensaje, FechaCreacion FROM Avisos WHERE Activo = 1 AND Publico IN ('TODOS','MAESTROS') ORDER BY FechaCreacion DESC LIMIT 3");
$AvisosMaestro = $StmtAvisosMaestro ? $StmtAvisosMaestro->fetchAll() : [];
$ConfigSistema = SgceObtenerConfiguracion($Pdo);
$NombreEscuelaMaestro = trim((string)($ConfigSistema['NombreEscuela'] ?? 'SGCE'));
?>

<!DOCTYPE html>
<html lang="es">

<head>
<?= SgceLayoutHeadBase($NombreEscuelaMaestro . ' - Portal docente', $Pdo, ['assets/css/modules/area-docente.css', 'assets/css/sgce-reporting-ui.css']) ?>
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

        <div class="SgceHeroActions SgceSesionAcciones">
            <a href="MiCuenta.php" class="SgceSesionBoton" title="Mi cuenta">
                <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                <span>Mi cuenta</span>
            </a>

            <a href="Logout.php" class="SgceSesionBoton SgceSesionSalir" title="Cerrar sesión" aria-label="Cerrar sesión" data-sgce-confirm="logout" data-sgce-confirm-title="CERRAR SESIÓN" data-sgce-confirm-subtitle="SALIDA DEL SISTEMA" data-sgce-confirm-message="¿REALMENTE DESEAS CERRAR SESIÓN?" data-sgce-confirm-detail="Se cerrará tu sesión actual y tendrás que iniciar sesión nuevamente para entrar al sistema." data-sgce-confirm-button="SÍ, CERRAR SESIÓN" data-sgce-confirm-loading="CERRANDO SESIÓN..." data-sgce-confirm-icon="fa-right-from-bracket">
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

    <div class="MaestroClasesGrid SgcePortalClases">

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

            <?php foreach ($MisClases as $Clase): ?>
                <?php
                $ClaseId = (int)$Clase['AsignacionId'];
                $Periodo = $PeriodosDocente[(int)$Clase['OfertaId']] ?? null;
                $Alumnos = (int)$Clase['Alumnos'];
                $Pase = (int)$Clase['PaseCapturado'];
                $EstadoPase = match (true) {
                    $Alumnos === 0 => 'Sin alumnos inscritos',
                    $Pase === 0 => 'Sin captura',
                    $Pase < $Alumnos => 'Captura parcial',
                    default => 'Pase completo',
                };
                $DetallePase = $Pase > 0 ? sprintf('%d asist. · %d faltas · %d retardos · %d justificadas',
                    $Clase['Asistencias'], $Clase['Faltas'], $Clase['Retardos'], $Clase['Justificantes']) : '';
                $EstadoPeriodo = $Periodo ? match ($Periodo['Estado']) {
                    'ABIERTA' => $Periodo['Ventana']['FechaCierre'] === $HoyDocente
                        ? 'Cierra hoy' : 'Cierra ' . date('d/m/Y', strtotime($Periodo['Ventana']['FechaCierre'])),
                    'PROXIMA' => 'Abre ' . date('d/m/Y', strtotime($Periodo['Ventana']['FechaApertura'])),
                    'CERRADA' => 'Captura cerrada',
                    'DESACTIVADO' => 'Captura disponible',
                    default => 'Sin calendario de captura',
                } : 'Sin periodo activo';
                $LlaveMateria = (int)$Clase['ProgramaId'] . '|' . $Clase['MateriaNombre'];
                $Planeacion = $PlaneacionesPorMateria[$LlaveMateria] ?? [
                    'PorEnviar' => $CantidadPlaneacionesDocente, 'PorRevisar' => 0, 'Aprobadas' => 0, 'Devueltas' => 0,
                ];
                $Reportes = [];
                if ($Periodo) {
                    $Reportes[] = ['Kardex', 'ExportarCalificaciones.php', [
                        'AsignacionId' => $ClaseId, 'TodosPeriodos' => 1, 'PeriodoId' => (int)$Periodo['Id'],
                    ]];
                }
                $Reportes[] = ['Asistencia de hoy', 'ExportarAsistencia.php', ['AsignacionId' => $ClaseId, 'Rango' => 'Hoy']];
                ?>
                <article class="MaestroClaseItem SgcePortalClase">
                    <header class="SgcePortalClaseCabecera">
                        <div>
                            <h2><?= HGlobal($Clase['MateriaNombre']) ?></h2>
                            <p><?= HGlobal($Clase['Grado']) ?> «<?= HGlobal($Clase['Grupo']) ?>» · <?= HGlobal($Clase['Turno']) ?></p>
                        </div>
                        <?= SgceReporteMenuAgrupado('SgcePortalExportar_' . $ClaseId, $Reportes) ?>
                    </header>

                    <div class="SgcePortalAcciones">
                        <a href="Asistencia.php?id=<?= $ClaseId ?>" class="SgcePortalAccion SgcePortalAsistencia">
                            <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                            <span>
                                <strong>Asistencia de hoy</strong>
                                <small><?= $EstadoPase ?><?= $Alumnos > 0 ? ' · ' . $Pase . '/' . $Alumnos . ' registrados' : '' ?></small>
                                <?php if ($DetallePase !== ''): ?><small><?= $DetallePase ?></small><?php endif; ?>
                            </span>
                        </a>

                        <?php if ($Periodo): ?>
                            <a href="Calificar.php?AsignacionId=<?= $ClaseId ?>&amp;PeriodoId=<?= (int)$Periodo['Id'] ?>" class="SgcePortalAccion SgcePortalNotas">
                                <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                                <span>
                                    <strong>Calificaciones</strong>
                                    <small><?= HGlobal($Periodo['Nombre']) ?> · <?= (int)$Clase['Calificados'] ?>/<?= $Alumnos ?> capturadas</small>
                                    <small><?= HGlobal($EstadoPeriodo) ?></small>
                                </span>
                            </a>
                        <?php else: ?>
                            <div class="SgcePortalAccion SgcePortalNotas">
                                <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                                <span><strong>Calificaciones</strong><small><?= HGlobal($EstadoPeriodo) ?></small></span>
                            </div>
                        <?php endif; ?>

                        <a href="Planeaciones.php?Materia=<?= urlencode($Clase['MateriaNombre']) ?>&amp;ProgramaId=<?= (int)$Clase['ProgramaId'] ?>" class="SgcePortalAccion SgcePortalPlaneaciones">
                            <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
                            <span>
                                <strong>Planeaciones</strong>
                                <?php if ($CantidadPlaneacionesDocente > 0): ?>
                                    <small><?= $Planeacion['PorEnviar'] ?> por enviar · <?= $Planeacion['PorRevisar'] ?> por revisar</small>
                                    <small><?= $Planeacion['Aprobadas'] ?> <?= $Planeacion['Aprobadas'] === 1 ? 'aprobada' : 'aprobadas' ?> · <span class="<?= $Planeacion['Devueltas'] > 0 ? 'SgcePortalDevueltas' : '' ?>"><?= $Planeacion['Devueltas'] ?> <?= $Planeacion['Devueltas'] === 1 ? 'devuelta' : 'devueltas' ?></span></small>
                                <?php else: ?>
                                    <small>Entregas desactivadas</small>
                                <?php endif; ?>
                            </span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>




<?= SgceLayoutSharedJs(['assets/js/shared/maestro-empty-state.js']) ?>
</body>
</html>
