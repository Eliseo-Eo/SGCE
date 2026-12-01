<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/SGCE_ServiceLoader.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'reportes', 'No tienes permiso para entrar al centro de reportes.');

$CicloActivo = SgceCicloActivo($Pdo) ?: ['Id'=>0,'Nombre'=>'','FechaInicio'=>'','FechaFin'=>''];
$Ciclos = [];
if (SgceDbTablaExiste($Pdo, 'CiclosEscolares')) {
    $StmtCiclos = $Pdo->query("SELECT Id, Nombre, FechaInicio, FechaFin, Activo FROM CiclosEscolares ORDER BY FechaInicio DESC, Id DESC");
    $Ciclos = $StmtCiclos ? $StmtCiclos->fetchAll() : [];
}
$CicloReporteId = (int)($_GET['CicloReporteId'] ?? ($CicloActivo['Id'] ?? 0));
$CicloReporte = null;
foreach ($Ciclos as $CicloFila) {
    if ((int)$CicloFila['Id'] === $CicloReporteId) { $CicloReporte = $CicloFila; break; }
}
if (!$CicloReporte && $Ciclos) {
    foreach ($Ciclos as $CicloFila) {
        if ((int)$CicloFila['Id'] === (int)($CicloActivo['Id'] ?? 0)) { $CicloReporte = $CicloFila; break; }
    }
    if (!$CicloReporte) { $CicloReporte = $Ciclos[0]; }
    $CicloReporteId = (int)$CicloReporte['Id'];
}
if (!$CicloReporte) { $CicloReporte = ['Id'=>0,'Nombre'=>'','FechaInicio'=>date('Y-m-d'),'FechaFin'=>date('Y-m-d'),'Activo'=>0]; }

$ReporteFechaFinCiclo = SgceFechaYmdValida((string)($CicloReporte['FechaFin'] ?? '')) ? (string)$CicloReporte['FechaFin'] : date('Y-m-d');
$ReporteFechaFinDefault = min(date('Y-m-d'), $ReporteFechaFinCiclo);
$ReporteFechaInicioCiclo = SgceFechaYmdValida((string)($CicloReporte['FechaInicio'] ?? '')) ? (string)$CicloReporte['FechaInicio'] : SgceFechaYmdSumarDias($ReporteFechaFinDefault, -30);
$ReporteFechaInicioDefault = max($ReporteFechaInicioCiclo, SgceFechaYmdSumarDias($ReporteFechaFinDefault, -30));
$Grupos = [];
$Asignaciones = [];
$Periodos = [];
$MaestrosReporte = function_exists('SgceMaestroListarActivos') ? SgceMaestroListarActivos($Pdo) : [];
if ($CicloReporteId > 0) {
    $StmtGrupos = $Pdo->prepare("SELECT Id, CicloId, Grado, Grupo, Turno FROM Grupos WHERE CicloId = ? AND Activo = 1 ORDER BY Turno, Grado, Grupo");
    $StmtGrupos->execute([$CicloReporteId]);
    $Grupos = $StmtGrupos->fetchAll();

    $StmtAsignaciones = $Pdo->prepare("SELECT Asg.Id, Asg.CicloId, Asg.MateriaNombre, G.Grado, G.Grupo, G.Turno, U.NombreCompleto AS Maestro FROM Asignaciones Asg JOIN Grupos G ON Asg.GrupoId = G.Id AND G.CicloId = Asg.CicloId JOIN Usuarios U ON Asg.MaestroId = U.Id WHERE Asg.CicloId = ? AND Asg.Activo = 1 AND G.Activo = 1 AND U.Activo = 1 ORDER BY G.Turno, G.Grado, G.Grupo, Asg.MateriaNombre");
    $StmtAsignaciones->execute([$CicloReporteId]);
    $Asignaciones = $StmtAsignaciones->fetchAll();

    $StmtPeriodos = $Pdo->prepare("SELECT P.Id, P.Nombre, P.Orden, P.OfertaId, C.Nombre AS CicloNombre, C.Id AS CicloId FROM PeriodosEvaluacion P INNER JOIN CiclosEscolares C ON C.Id = P.CicloId WHERE P.CicloId = ? AND P.Activo = 1 ORDER BY P.OfertaId ASC, P.Orden ASC, P.Id ASC");
    $StmtPeriodos->execute([$CicloReporteId]);
    $Periodos = $StmtPeriodos->fetchAll();
}

$TurnosReporte = array_unique(array_filter(array_column($Grupos, 'Turno')));
$Alumnos = [];
if ($CicloReporteId > 0) {
    $SqlAlumnos = "SELECT Al.Id, Al.NombreCompleto, AI.Estado, G.Grado, G.Grupo, G.Turno
            FROM AlumnoInscripciones AI
            JOIN Alumnos Al ON Al.Id = AI.AlumnoId
            JOIN Grupos G ON G.Id = AI.GrupoId AND G.CicloId = AI.CicloId
            WHERE AI.CicloId = ?
            ORDER BY G.Turno, G.Grado, G.Grupo, Al.NombreCompleto";
    $StmtAlumnos = $Pdo->prepare($SqlAlumnos);
    $StmtAlumnos->execute([$CicloReporteId]);
    $Alumnos = $StmtAlumnos->fetchAll();
}
function HRpt($Texto) { return htmlspecialchars((string)$Texto, ENT_QUOTES, 'UTF-8'); }
function RptOpcionAlumno(array $Al): string {
    $Estado = (string)($Al['Estado'] ?? '');
    $EstadoTxt = $Estado !== '' ? ' - ' . $Estado : '';
    return $Al['NombreCompleto'] . ' - ' . $Al['Grado'] . ' ' . $Al['Grupo'] . ' ' . $Al['Turno'] . $EstadoTxt;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= SgceLayoutHeadBase('SGCE | Reportes', $Pdo, ['assets/css/components/searchable-selects.css', 'assets/css/reportes-botones-metalicos.css']) ?>
<?= SgceLayoutCssTags(['assets/css/reportes-centro.css']) ?>
</head>
<body class="SgceReportsPage">
<div class="SgcePageWrap SgceModuleWrap SgceAdminShell SgceReportsWrap">
    <section class="SgceHero mb-4">
        <div class="SgceHeroInfo"><div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">📊</span></div><div><h1>Centro de reportes</h1><p>Genera reportes por ciclo escolar en PDF, Excel o para imprimir.</p></div></div>
        <div class="SgceHeroActions"><a href="Admin.php?Tab=inicio" class="SgceBtnVolverInicio" title="Volver al inicio" aria-label="Volver al inicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Volver al inicio</span></a></div>
    </section>

    <section class="SgceReportCyclePanel mb-4">
        <div class="SgceReportCycleText">
            <span><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Ciclo de trabajo</span>
            <strong><?= HRpt($CicloReporte['Nombre'] ?: 'SIN CICLO') ?></strong>
            <small>Los grupos, asignaciones, alumnos y periodos de abajo corresponden al ciclo seleccionado.</small>
        </div>
        <form method="GET" class="SgceReportCycleForm">
            <select data-sgce-select="neutral" name="CicloReporteId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar ciclo..." data-sgce-auto-submit="1">
                <?php foreach($Ciclos as $C): ?>
                    <option value="<?= (int)$C['Id'] ?>" <?= (int)$C['Id'] === $CicloReporteId ? 'selected' : '' ?>><?= HRpt($C['Nombre'] . ((int)$C['Activo'] === 1 ? ' - ACTIVO' : '')) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </section>


    <nav class="SgceReportSectionNav" aria-label="Secciones de reportes">
        <a href="#reportes-carga"><span class="SgceColorIcon" aria-hidden="true">🏫</span>Carga y padrón</a>
        <a href="#reportes-asistencia"><span class="SgceColorIcon" aria-hidden="true">📅</span>Asistencia</a>
        <a href="#reportes-calificaciones"><span class="SgceColorIcon" aria-hidden="true">📝</span>Calificaciones</a>
    </nav>

    <h2 id="reportes-carga" class="SgceReportSectionTitle">Carga académica y padrón</h2>
    <div class="SgceAcademicReportsGrid mb-4">
        <section class="SgceAcademicReportCard">
            <h3><span class="SgceColorIcon" aria-hidden="true">👩‍🏫</span>Carga por docente</h3>
            <p>Materias, grupos, turno y horas de un docente o de toda la plantilla.</p>
            <form action="ExportarCargaAcademica.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceAcademicReportFilters">
                <input type="hidden" name="Reporte" value="docente"><input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo1">Docente</label>
                <select data-sgce-select="neutral" id="ReporteAcademicoCampo1" name="MaestroId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar docente..." data-sgce-search-panel-width="340"><option value="0">TODOS LOS DOCENTES</option><?php foreach($MaestrosReporte as $M): ?><option value="<?= (int)$M['Id'] ?>"><?= HRpt($M['NombreCompleto']) ?></option><?php endforeach; ?></select>
                <div class="SgceReportOutput">
                    <div class="SgceReportFormatField">
                        <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo2">Formato</label>
                        <select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" id="ReporteAcademicoCampo2" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL .XLSX</option><option value="Imprimir">IMPRIMIR</option></select>
                    </div>
                    <button class="SgceReportBtn SgceBtnGenerate" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Generar</span></button>
                </div>
            </form>
        </section>
        <section class="SgceAcademicReportCard">
            <h3><span class="SgceColorIcon" aria-hidden="true">🏫</span>Carga por grupo</h3>
            <p>Plan completo del grupo, incluyendo materias que todavía están sin docente.</p>
            <form action="ExportarCargaAcademica.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceAcademicReportFilters">
                <input type="hidden" name="Reporte" value="grupo"><input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo3">Grupo</label>
                <select data-sgce-select="neutral" id="ReporteAcademicoCampo3" name="GrupoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar grupo..." data-sgce-search-panel-width="300"><option value="0">TODOS LOS GRUPOS</option><?php foreach($Grupos as $G): ?><option value="<?= (int)$G['Id'] ?>"><?= HRpt($G['Grado'].' '.$G['Grupo'].' '.$G['Turno']) ?></option><?php endforeach; ?></select>
                <div class="SgceReportOutput">
                    <div class="SgceReportFormatField">
                        <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo4">Formato</label>
                        <select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" id="ReporteAcademicoCampo4" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL .XLSX</option><option value="Imprimir">IMPRIMIR</option></select>
                    </div>
                    <button class="SgceReportBtn SgceBtnGenerate" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Generar</span></button>
                </div>
            </form>
        </section>
        <section class="SgceAcademicReportCard">
            <h3><span class="SgceColorIcon" aria-hidden="true">🌇</span>Carga por turno</h3>
            <p>Panorama completo por turno con docente, materia, grupo, horas y estado.</p>
            <form action="ExportarCargaAcademica.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceAcademicReportFilters">
                <input type="hidden" name="Reporte" value="turno"><input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo5">Turno</label>
                <select data-sgce-select="neutral" id="ReporteAcademicoCampo5" name="Turno" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar turno..." data-sgce-search-panel-width="240"><option value="">TODOS LOS TURNOS</option><?php foreach ($TurnosReporte as $Turno): ?><option value="<?= HRpt($Turno) ?>"><?= HRpt($Turno) ?></option><?php endforeach; ?></select>
                <div class="SgceReportOutput">
                    <div class="SgceReportFormatField">
                        <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo6">Formato</label>
                        <select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" id="ReporteAcademicoCampo6" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL .XLSX</option><option value="Imprimir">IMPRIMIR</option></select>
                    </div>
                    <button class="SgceReportBtn SgceBtnGenerate" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Generar</span></button>
                </div>
            </form>
        </section>
        <section class="SgceAcademicReportCard">
            <h3><span class="SgceColorIcon" aria-hidden="true">⚠️</span>Vacantes</h3>
            <p>Materias sin docente y total de horas pendientes, filtrables por turno.</p>
            <form action="ExportarCargaAcademica.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceAcademicReportFilters">
                <input type="hidden" name="Reporte" value="vacantes"><input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo7">Turno</label>
                <select data-sgce-select="neutral" id="ReporteAcademicoCampo7" name="Turno" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar turno..." data-sgce-search-panel-width="240"><option value="">TODOS LOS TURNOS</option><?php foreach ($TurnosReporte as $Turno): ?><option value="<?= HRpt($Turno) ?>"><?= HRpt($Turno) ?></option><?php endforeach; ?></select>
                <div class="SgceReportOutput">
                    <div class="SgceReportFormatField">
                        <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo8">Formato</label>
                        <select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" id="ReporteAcademicoCampo8" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL .XLSX</option><option value="Imprimir">IMPRIMIR</option></select>
                    </div>
                    <button class="SgceReportBtn SgceBtnGenerate" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Generar</span></button>
                </div>
            </form>
        </section>
        <section class="SgceAcademicReportCard">
            <h3><span class="SgceColorIcon" aria-hidden="true">📝</span>Lista de alumnos por grupo</h3>
            <p>Padrón limpio de un grupo completo para impresión, PDF o Excel real.</p>
            <form action="ExportarListado.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceAcademicReportFilters">
                <input type="hidden" name="Entidad" value="alumnos"><input type="hidden" name="CicloIdFiltro" value="<?= (int)$CicloReporteId ?>">
                <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo9">Grupo</label>
                <select data-sgce-select="neutral" id="ReporteAcademicoCampo9" name="GrupoIdFiltro" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar grupo..." data-sgce-search-panel-width="300" required><option value="">SELECCIONA GRUPO</option><?php foreach($Grupos as $G): ?><option value="<?= (int)$G['Id'] ?>"><?= HRpt($G['Grado'].' '.$G['Grupo'].' '.$G['Turno']) ?></option><?php endforeach; ?></select>
                <div class="SgceReportOutput">
                    <div class="SgceReportFormatField">
                        <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo10">Formato</label>
                        <select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" id="ReporteAcademicoCampo10" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL .XLSX</option><option value="Imprimir">IMPRIMIR</option></select>
                    </div>
                    <button class="SgceReportBtn SgceBtnGenerate" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Generar</span></button>
                </div>
            </form>
        </section>
        <section class="SgceAcademicReportCard">
            <h3><span class="SgceColorIcon" aria-hidden="true">📊</span>Cobertura académica</h3>
            <p>Materias y horas cubiertas/faltantes por grupo, con porcentaje de cobertura.</p>
            <form action="ExportarCargaAcademica.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceAcademicReportFilters">
                <input type="hidden" name="Reporte" value="cobertura"><input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo11">Turno</label>
                <select data-sgce-select="neutral" id="ReporteAcademicoCampo11" name="Turno" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar turno..." data-sgce-search-panel-width="240"><option value="">TODOS LOS TURNOS</option><?php foreach ($TurnosReporte as $Turno): ?><option value="<?= HRpt($Turno) ?>"><?= HRpt($Turno) ?></option><?php endforeach; ?></select>
                <div class="SgceReportOutput">
                    <div class="SgceReportFormatField">
                        <label class="SgceReportFieldLabel" for="ReporteAcademicoCampo12">Formato</label>
                        <select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" id="ReporteAcademicoCampo12" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL .XLSX</option><option value="Imprimir">IMPRIMIR</option></select>
                    </div>
                    <button class="SgceReportBtn SgceBtnGenerate" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Generar</span></button>
                </div>
            </form>
        </section>
    </div>

    <h2 id="reportes-asistencia" class="SgceReportSectionTitle">Asistencia</h2>
    <div class="SgceReportCards">
        <section class="SgceReportCard AccentBlue">
            <div class="SgceReportCardHead"><span class="SgceReportIcon"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></span><div><h3>Avance de asistencia por docente</h3><p>Consulta los pases registrados por grupo y materia.</p></div></div>
            <form action="AvanceAsistenciaDocente.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceReportForm">
                <input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <div class="SgceFormField Full"><label for="AvanceAsistenciaMaestro">Docente</label><select data-sgce-select="neutral" id="AvanceAsistenciaMaestro" name="MaestroId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar docente..." required><option value="">BUSCA Y SELECCIONA...</option><?php foreach($MaestrosReporte as $M): ?><option value="<?= (int)$M['Id'] ?>"><?= HRpt($M['NombreCompleto']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceReportTwoCols"><div class="SgceFormField"><label for="AvanceAsistenciaDesde">Fecha inicio</label><input id="AvanceAsistenciaDesde" type="date" name="FechaInicio" class="form-control" value="<?= HRpt($ReporteFechaInicioDefault) ?>" required></div><div class="SgceFormField"><label for="AvanceAsistenciaHasta">Fecha fin</label><input id="AvanceAsistenciaHasta" type="date" name="FechaFin" class="form-control" value="<?= HRpt($ReporteFechaFinDefault) ?>" required></div></div>
                <div class="SgceReportOutput">
                    <div class="SgceFormField Full"><label>Formato</label><select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1"><option value="Pdf">PDF</option><option value="Excel">EXCEL</option><option value="Imprimir">IMPRIMIR</option></select></div>
                    <button class="SgceReportBtn BtnReportExport SgceBtnUtility" type="submit"><i class="fa-solid fa-chart-bar" aria-hidden="true"></i><span>Consultar avance</span></button>
                </div>
            </form>
        </section>
        <section class="SgceReportCard AccentRed">
            <div class="SgceReportCardHead"><span class="SgceReportIcon"><span class="SgceColorIcon" aria-hidden="true">📅</span></span><div><h3>Asistencia por grupo</h3><p>Lista de asistencia por grupo y rango de fechas.</p></div></div>
            <form action="ExportarAsistencia.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceReportForm">
                <input type="hidden" name="Rango" value="Todas"><input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <div class="SgceFormField Full"><label>Grupo</label><select data-sgce-select="neutral" name="GrupoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar grupo..." required><option value="">SELECCIONA...</option><?php foreach($Grupos as $G): ?><option value="<?= (int)$G['Id'] ?>"><?= HRpt($G['Grado'].' '.$G['Grupo'].' '.$G['Turno']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceReportTwoCols"><div class="SgceFormField"><label>Fecha inicio</label><input type="date" name="FechaInicio" class="form-control" value="<?= HRpt($ReporteFechaInicioDefault) ?>" required></div><div class="SgceFormField"><label>Fecha fin</label><input type="date" name="FechaFin" class="form-control" value="<?= HRpt($ReporteFechaFinDefault) ?>" required></div></div>
                <div class="SgceReportOutput">
                    <div class="SgceFormField Full"><label>Formato</label><select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" name="Tipo" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL</option><option value="Imprimir">IMPRIMIR</option></select></div>
                    <button id="BtnExportarAsistenciaGrupoVerdeMetalico" class="SgceReportBtn BtnReportExport SgceBtnUtility" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Exportar asistencia</span></button>
                </div>
            </form>
        </section>

        <section class="SgceReportCard AccentBlue">
            <div class="SgceReportCardHead"><span class="SgceReportIcon"><span class="SgceColorIcon" aria-hidden="true">✅</span></span><div><h3>Asistencia por asignación</h3><p>Asistencia por materia, docente y grupo.</p></div></div>
            <form action="ExportarAsistencia.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceReportForm">
                <input type="hidden" name="Rango" value="Todas"><input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <div class="SgceFormField Full"><label>Asignación</label><select data-sgce-select="neutral" name="AsignacionId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar asignación, materia, docente o grupo..." required><option value="">SELECCIONA...</option><?php foreach($Asignaciones as $A): ?><option value="<?= (int)$A['Id'] ?>"><?= HRpt($A['Grado'].' '.$A['Grupo'].' '.$A['Turno'].' - '.$A['MateriaNombre'].' - '.$A['Maestro']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceReportTwoCols"><div class="SgceFormField"><label>Fecha inicio</label><input type="date" name="FechaInicio" class="form-control" value="<?= HRpt($ReporteFechaInicioDefault) ?>" required></div><div class="SgceFormField"><label>Fecha fin</label><input type="date" name="FechaFin" class="form-control" value="<?= HRpt($ReporteFechaFinDefault) ?>" required></div></div>
                <div class="SgceReportOutput">
                    <div class="SgceFormField Full"><label>Formato</label><select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" name="Tipo" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL</option><option value="Imprimir">IMPRIMIR</option></select></div>
                    <button id="BtnExportarAsistenciaAsignacionVerdeMetalico" class="SgceReportBtn BtnReportExport SgceBtnUtility" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Exportar asistencia</span></button>
                </div>
            </form>
        </section>

        <section class="SgceReportCard AccentCyan">
            <div class="SgceReportCardHead"><span class="SgceReportIcon"><span class="SgceColorIcon" aria-hidden="true">👤</span></span><div><h3>Asistencia individual</h3><p>Historial de asistencia de un alumno en el ciclo seleccionado.</p></div></div>
            <form action="ExportarAsistenciaIndividual.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceReportForm">
                <input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <div class="SgceFormField Full"><label>Alumno</label><select data-sgce-select="neutral" name="AlumnoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Escribe el nombre del alumno..." required><option value="">BUSCA Y SELECCIONA...</option><?php foreach($Alumnos as $Al): ?><option value="<?= (int)$Al['Id'] ?>"><?= HRpt(RptOpcionAlumno($Al)) ?></option><?php endforeach; ?></select></div>
                <div class="SgceReportTwoCols"><div class="SgceFormField"><label>Fecha inicio</label><input type="date" name="FechaInicio" class="form-control" value="<?= HRpt($ReporteFechaInicioDefault) ?>" required></div><div class="SgceFormField"><label>Fecha fin</label><input type="date" name="FechaFin" class="form-control" value="<?= HRpt($ReporteFechaFinDefault) ?>" required></div></div>
                <div class="SgceReportOutput">
                    <div class="SgceFormField Full"><label>Formato</label><select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1"><option value="Pdf">PDF</option><option value="Excel">EXCEL</option><option value="Imprimir">IMPRIMIR</option></select></div>
                    <button id="BtnExportarAsistenciaIndividualVerdeMetalico" class="SgceReportBtn BtnReportExport SgceBtnUtility" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Exportar individual</span></button>
                </div>
            </form>
        </section>



    </div>
    <h2 id="reportes-calificaciones" class="SgceReportSectionTitle">Calificaciones</h2>
    <div class="SgceReportCards">
        <section class="SgceReportCard AccentBlue">
            <div class="SgceReportCardHead"><span class="SgceReportIcon"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></span><div><h3>Avance de calificaciones por docente</h3><p>Consulta la captura por grupo y materia.</p></div></div>
            <form action="AvanceCalificacionesDocente.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceReportForm">
                <input type="hidden" name="CicloId" value="<?= (int)$CicloReporteId ?>">
                <div class="SgceFormField Full"><label for="AvanceDocentePeriodo">Periodo</label><select data-sgce-select="neutral" id="AvanceDocentePeriodo" name="PeriodoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar periodo..." required><option value="">SELECCIONA PERIODO...</option><?php foreach($Periodos as $P): ?><option value="<?= (int)$P['Id'] ?>"><?= HRpt($P['CicloNombre'].' - '.$P['Nombre']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceFormField Full"><label for="AvanceDocenteMaestro">Docente</label><select data-sgce-select="neutral" id="AvanceDocenteMaestro" name="MaestroId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar docente..." required><option value="">BUSCA Y SELECCIONA...</option><?php foreach($MaestrosReporte as $M): ?><option value="<?= (int)$M['Id'] ?>"><?= HRpt($M['NombreCompleto']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceReportOutput">
                    <div class="SgceFormField Full"><label>Formato</label><select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1"><option value="Pdf">PDF</option><option value="Excel">EXCEL</option><option value="Imprimir">IMPRIMIR</option></select></div>
                    <button class="SgceReportBtn BtnReportExport SgceBtnUtility" type="submit"><i class="fa-solid fa-chart-bar" aria-hidden="true"></i><span>Consultar avance</span></button>
                </div>
            </form>
        </section>

        <section class="SgceReportCard AccentGreen">
            <div class="SgceReportCardHead"><span class="SgceReportIcon"><span class="SgceColorIcon" aria-hidden="true">⭐</span></span><div><h3>Calificaciones por periodo</h3><p>Reporte por periodo, grupo, asignación o resumen general.</p></div></div>
            <form action="ExportarCalificaciones.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceReportForm">
                <div class="SgceFormField Full"><label>Periodo</label><select data-sgce-select="neutral" name="PeriodoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar periodo..." required><?php foreach($Periodos as $P): ?><option value="<?= (int)$P['Id'] ?>"><?= HRpt($P['CicloNombre'].' - '.$P['Nombre']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceFormField Full"><label>Grupo</label><select data-sgce-select="neutral" name="GrupoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar grupo..."><option value="">GENERAL / TODOS</option><?php foreach($Grupos as $G): ?><option value="<?= (int)$G['Id'] ?>"><?= HRpt($G['Grado'].' '.$G['Grupo'].' '.$G['Turno']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceFormField Full"><label>Asignación</label><select data-sgce-select="neutral" name="AsignacionId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar asignación o materia..."><option value="">GENERAL / TODAS</option><?php foreach($Asignaciones as $A): ?><option value="<?= (int)$A['Id'] ?>"><?= HRpt($A['MateriaNombre'].' - '.$A['Grado'].' '.$A['Grupo'].' '.$A['Turno'].' - '.$A['Maestro']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceReportOutput">
                    <div class="SgceFormField Full"><label>Formato</label><select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" name="Tipo" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL</option><option value="Imprimir">IMPRIMIR</option></select></div>
                    <button id="BtnExportarCalificacionesVerdeMetalico" class="SgceReportBtn BtnReportExport SgceBtnUtility" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Exportar calificaciones</span></button>
                </div>
            </form>
        </section>

        <section class="SgceReportCard AccentOrange">
            <div class="SgceReportCardHead"><span class="SgceReportIcon"><span class="SgceColorIcon" aria-hidden="true">📄</span></span><div><h3>Boleta individual</h3><p>Boleta de un alumno por periodo del ciclo seleccionado.</p></div></div>
            <form action="ExportarAlumno.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceReportForm">
                <div class="SgceFormField Full"><label>Periodo</label><select data-sgce-select="neutral" name="PeriodoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar periodo..." required><?php foreach($Periodos as $P): ?><option value="<?= (int)$P['Id'] ?>"><?= HRpt($P['CicloNombre'].' - '.$P['Nombre']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceFormField Full"><label>Alumno</label><select data-sgce-select="neutral" name="AlumnoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Escribe el nombre del alumno..." required><option value="">BUSCA Y SELECCIONA...</option><?php foreach($Alumnos as $Al): ?><option value="<?= (int)$Al['Id'] ?>"><?= HRpt(RptOpcionAlumno($Al)) ?></option><?php endforeach; ?></select></div>
                <div class="SgceReportOutput">
                    <div class="SgceFormField Full"><label>Formato</label><select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" name="Formato" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1"><option value="Pdf">PDF</option><option value="Excel">EXCEL</option><option value="Imprimir">IMPRIMIR</option></select></div>
                    <p class="SgceReportHint"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> La boleta usa el periodo seleccionado y puede imprimirse de ciclos anteriores.</p>
                    <button id="BtnGenerarBoletaRojoMetalico" class="SgceReportBtn BtnReportExport SgceBtnUtility" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Generar boleta</span></button>
                </div>
            </form>
        </section>

        <section class="SgceReportCard AccentPurple">
            <div class="SgceReportCardHead"><span class="SgceReportIcon"><span class="SgceColorIcon" aria-hidden="true">🗂️</span></span><div><h3>Kardex individual</h3><p>Historial del alumno por ciclo escolar: primero, segundo, tercero o todos.</p></div></div>
            <form action="ExportarKardexAlumno.php" method="GET" target="_blank" rel="noopener noreferrer" class="SgceReportForm">
                <div class="SgceFormField Full"><label>Alumno</label><select data-sgce-select="neutral" name="AlumnoId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Escribe el nombre del alumno..." required><option value="">BUSCA Y SELECCIONA...</option><?php foreach($Alumnos as $Al): ?><option value="<?= (int)$Al['Id'] ?>"><?= HRpt(RptOpcionAlumno($Al)) ?></option><?php endforeach; ?></select></div>
                <div class="SgceFormField Full"><label>Ciclo</label><select data-sgce-select="neutral" name="CicloId" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar ciclo..."><option value="0">TODOS LOS CICLOS DEL ALUMNO</option><?php foreach($Ciclos as $C): ?><option value="<?= (int)$C['Id'] ?>" <?= (int)$C['Id'] === $CicloReporteId ? 'selected' : '' ?>><?= HRpt($C['Nombre']) ?></option><?php endforeach; ?></select></div>
                <div class="SgceReportOutput">
                    <div class="SgceFormField Full"><label>Formato</label><select data-sgce-select="neutral" data-sgce-select-palette="formato" data-sgce-searchless="0" data-sgce-search-placeholder="Buscar formato..." aria-label="Formato" name="Tipo" class="form-select SgceSearchableSelect" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="Pdf">PDF</option><option value="Excel">EXCEL</option><option value="Imprimir">IMPRIMIR</option></select></div>
                    <p class="SgceReportHint"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Si eliges todos los ciclos, el kardex muestra el historial completo conservado del alumno.</p>
                    <button id="BtnExportarKardexAzulMetalico" class="SgceReportBtn BtnReportExport SgceBtnUtility" type="submit"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Generar kardex</span></button>
                </div>
            </form>
        </section>
    </div>

</div>

<?= SgceLayoutSharedJs(['assets/js/shared/autosubmit.js', 'assets/js/admin/AdminSearchableSelects.js', 'assets/js/ReportesAdmin.js']) ?>
</body>
</html>
