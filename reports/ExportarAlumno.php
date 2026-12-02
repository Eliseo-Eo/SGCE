<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_Pdf.php';
require_once dirname(__DIR__) . '/includes/SGCE_Reportes.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'reportes', 'No tienes permiso para exportar boletas administrativas.');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

$AlumnoId = (int)($_GET['AlumnoId'] ?? 0);
$PeriodoId = (int)($_GET['PeriodoId'] ?? 0);
if ($PeriodoId <= 0) { $PeriodoId = SgcePeriodoActualId($Pdo, 0); }
if ($AlumnoId <= 0) { http_response_code(400); exit('Alumno inválido.'); }

$StmtPeriodoInfo = $Pdo->prepare('SELECT P.Id, P.Nombre, P.Orden, P.CicloId, P.OfertaId, C.Nombre AS CicloNombre, C.FechaInicio, C.FechaFin FROM PeriodosEvaluacion P INNER JOIN CiclosEscolares C ON C.Id = P.CicloId WHERE P.Id = ? AND P.Activo = 1 LIMIT 1');
$StmtPeriodoInfo->execute([$PeriodoId]);
$PeriodoInfo = $StmtPeriodoInfo->fetch();
if (!$PeriodoInfo) { http_response_code(400); exit('Selecciona un periodo válido para generar la boleta.'); }
$CicloId = (int)$PeriodoInfo['CicloId'];
$FechaInicioCiclo = $PeriodoInfo['FechaInicio'] ?? date('Y-01-01');
$FechaFinCiclo = $PeriodoInfo['FechaFin'] ?? date('Y-12-31');
$Periodo = ['Nombre' => $PeriodoInfo['Nombre'] ?? 'PARCIAL ACTUAL', 'Ciclo' => $PeriodoInfo['CicloNombre'] ?? ''];

$StmtAlumno = $Pdo->prepare("\n    SELECT Al.Id, Al.NombreCompleto, AI.GrupoId, AI.CicloId, AI.Estado AS EstadoInscripcion,\n           G.Grado, G.Grupo, G.Turno\n    FROM AlumnoInscripciones AI\n    INNER JOIN Alumnos Al ON Al.Id = AI.AlumnoId\n    INNER JOIN Grupos G ON G.Id = AI.GrupoId AND G.CicloId = AI.CicloId\n    WHERE AI.AlumnoId = ?\n      AND AI.CicloId = ?\n    LIMIT 1\n");
$StmtAlumno->execute([$AlumnoId, $CicloId]);
$Alumno = $StmtAlumno->fetch();
if (!$Alumno) { http_response_code(404); exit('Alumno no encontrado en el ciclo seleccionado.'); }

$StmtCal = $Pdo->prepare("\n    SELECT Asg.MateriaNombre, U.NombreCompleto AS Maestro, C.Calificacion\n    FROM Asignaciones Asg\n    JOIN Usuarios U ON Asg.MaestroId = U.Id\n    LEFT JOIN Calificaciones C ON C.AsignacionId = Asg.Id AND C.AlumnoId = ? AND C.PeriodoId = ?\n    WHERE Asg.CicloId = ?\n      AND Asg.GrupoId = ?\n      AND Asg.Activo = 1\n    ORDER BY Asg.MateriaNombre ASC\n");
$StmtCal->execute([$AlumnoId, $PeriodoId, $CicloId, (int)$Alumno['GrupoId']]);
$Calificaciones = $StmtCal->fetchAll();

$Promedio = SgcePromedioDesdeFilas($Calificaciones, 'Calificacion', 2);

$TablaAsistencia = SgceAsistenciaOrigenLectura($Pdo, $CicloId, AlumnoId: $AlumnoId, Desde: $FechaInicioCiclo, Hasta: $FechaFinCiclo);
$StmtAsis = $Pdo->prepare("\n    SELECT Asis.Estado, COUNT(*) AS Total\n    FROM {$TablaAsistencia} Asis\n    INNER JOIN Asignaciones Asg ON Asg.Id = Asis.AsignacionId AND Asg.CicloId = Asis.CicloId\n    WHERE Asis.AlumnoId = ?\n      AND Asis.CicloId = ?\n      AND Asg.GrupoId = ?\n      AND Asis.FechaDia BETWEEN ? AND ?\n    GROUP BY Asis.Estado\n");
$StmtAsis->execute([$AlumnoId, $CicloId, (int)$Alumno['GrupoId'], $FechaInicioCiclo, $FechaFinCiclo]);
$Conteos = ['A' => 0, 'F' => 0, 'R' => 0, 'J' => 0];
foreach ($StmtAsis->fetchAll() as $Fila) {
    if (isset($Conteos[$Fila['Estado']])) { $Conteos[$Fila['Estado']] = (int)$Fila['Total']; }
}

RegistrarBitacora($Pdo, $UserSession, 'EXPORTAR_BOLETA', 'Alumnos', $AlumnoId, 'BOLETA INDIVIDUAL GENERADA POR CICLO');

function SgcePdfValidarBoletaIndividualLigera(array $Filas): void {
    if (count($Filas) <= 80) { return; }
    http_response_code(413);
    exit('La boleta individual tiene demasiadas materias para PDF. Revisa la configuración del grupo o exporta el historial.');
}

$FilasPdf = [];
foreach ($Calificaciones as $C) {
    $FilasPdf[] = [
        (string)$C['MateriaNombre'],
        (string)$C['Maestro'],
        $C['Calificacion'] !== null ? number_format((float)$C['Calificacion'], 2) : '-'
    ];
}
SgcePdfValidarBoletaIndividualLigera($FilasPdf);
$GrupoTexto = trim(($Alumno['Grado'] ?? '') . ' ' . ($Alumno['Grupo'] ?? '') . ' ' . ($Alumno['Turno'] ?? ''));
$SubtituloPdf = 'Alumno: ' . $Alumno['NombreCompleto'] . ' | Grupo: ' . $GrupoTexto . ' | Periodo: ' . $Periodo['Nombre'] . ' ' . $Periodo['Ciclo'] . ' | Promedio: ' . ($Promedio !== null ? number_format($Promedio, 2) : '-') . ' | Asistencia: A ' . $Conteos['A'] . ' / F ' . $Conteos['F'] . ' / R ' . $Conteos['R'] . ' / J ' . $Conteos['J'];
if (isset($_GET['Formato']) && SgceReporteFormato($_GET['Formato']) !== 'Pdf') {
    $CabecerasExport = ['Materia','Docente','Calificación'];
    $ColumnasExport = [];
    foreach ($CabecerasExport as $Indice => $Nombre) { $ColumnasExport[] = ['key'=>(string)$Indice, 'label'=>$Nombre]; }
    SgceReporteResponder($Pdo, $UserSession, $_GET['Formato'], 'Boleta individual', $SubtituloPdf, $ColumnasExport, $FilasPdf, 'Boleta_' . $Alumno['NombreCompleto'], 'P');
}
SgcePdfRespuestaTabla($Pdo, 'Boleta individual', $SubtituloPdf, ['Materia', 'Docente', 'Calificación'], $FilasPdf, 'Boleta_' . $Alumno['NombreCompleto'], 'P', [245, 210, 85]);
