<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_Pdf.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { http_response_code(403); exit('Acceso denegado.'); }
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

$AsignacionId = (int)($_GET['AsignacionId'] ?? 0);
$GrupoId = (int)($_GET['GrupoId'] ?? 0);
$Tipo = SgceReporteFormato($_GET['Formato'] ?? $_GET['Tipo'] ?? 'Excel');
$FechaInicio = trim((string)($_GET['FechaInicio'] ?? ''));
$FechaFin = trim((string)($_GET['FechaFin'] ?? ''));
$RangoParam = (string)($_GET['Rango'] ?? '');

$Rango = ($RangoParam === 'Hoy' || ($RangoParam === '' && $FechaInicio === '' && $FechaFin === '')) ? 'Hoy' : 'Todas';
$CicloId = (int)($_GET['CicloId'] ?? 0);
if ($CicloId > 0 && ($FechaInicio === '' || $FechaFin === '')) {
    $StmtCicloFiltro = $Pdo->prepare('SELECT FechaInicio, FechaFin FROM CiclosEscolares WHERE Id = ? LIMIT 1');
    $StmtCicloFiltro->execute([$CicloId]);
    $CicloFiltro = $StmtCicloFiltro->fetch();
    if ($CicloFiltro) { $FechaInicio = $CicloFiltro['FechaInicio']; $FechaFin = $CicloFiltro['FechaFin']; }
}
$TieneRango = SgceFechaYmdValida($FechaInicio) && SgceFechaYmdValida($FechaFin);
if ($Rango !== 'Hoy' && !$TieneRango) { http_response_code(400); exit('Selecciona fecha de inicio y fecha fin válidas.'); }
if ($TieneRango && $FechaInicio > $FechaFin) { http_response_code(400); exit('La fecha de inicio no puede ser mayor que la fecha fin.'); }
if ($Rango !== 'Hoy' && $TieneRango && !SgceValidarRangoFechaYmd($FechaInicio, $FechaFin, 370)) {
    http_response_code(400);
    exit('El rango del reporte de asistencia no puede superar 370 días. Divide el reporte por ciclo o por periodos más pequeños.');
}
if ($AsignacionId <= 0 && $GrupoId <= 0) { http_response_code(400); exit('Selecciona un grupo o una asignación.'); }

function ArchivoSeguroAsis($Texto) { return SgcePdfArchivoSeguro((string)$Texto); }
function EstadoAsis($E) { return ['A'=>'ASISTENCIA','F'=>'FALTA','R'=>'RETARDO','J'=>'JUSTIFICANTE'][$E] ?? $E; }

$FiltroSql = '';$ParamsFecha=[];$TextoRango='TODAS LAS FECHAS';
if ($Rango === 'Hoy') {
    $FechaInicio = $FechaFin = date('Y-m-d');
    $FiltroSql = ' AND Asis.FechaDia = ? ';
    $ParamsFecha = [$FechaInicio];
    $TextoRango = 'HOY';
} elseif ($TieneRango) {
    $FiltroSql = ' AND Asis.FechaDia BETWEEN ? AND ? ';
    $ParamsFecha = [$FechaInicio, $FechaFin];
    $TextoRango = $FechaInicio . ' A ' . $FechaFin;
}

$Modo = $GrupoId > 0 ? 'Grupo' : 'Asignacion';
if ($Modo === 'Grupo') {
    if (!SgcePuedeAdministrarReportes($UserSession)) { http_response_code(403); exit('No tienes permiso.'); }
    $Stmt=$Pdo->prepare("SELECT Id, CicloId, Grado, Grupo, Turno FROM Grupos WHERE Id=? AND Activo=1 LIMIT 1");$Stmt->execute([$GrupoId]);$Info=$Stmt->fetch(); if(!$Info){ http_response_code(404); exit('Grupo no encontrado.'); }
    $CicloReporteId = (int)$Info['CicloId'];
    if ($CicloId > 0 && $CicloReporteId !== $CicloId) { http_response_code(400); exit('El grupo no pertenece al ciclo solicitado.'); }
    $TablaAsistencia = SgceAsistenciaOrigenLectura($Pdo, $CicloReporteId, AsignacionId: $Modo === 'Asignacion' ? $AsignacionId : 0, Desde: $FechaInicio, Hasta: $FechaFin);
    $Sql="SELECT Asis.FechaDia, DATE_FORMAT(Asis.FechaDia,'%d/%m/%Y') AS FechaTexto, Al.NombreCompleto, Asg.MateriaNombre, U.NombreCompleto AS Maestro, Asis.Estado FROM {$TablaAsistencia} Asis JOIN AlumnoInscripciones AI ON AI.AlumnoId=Asis.AlumnoId AND AI.CicloId=Asis.CicloId JOIN Alumnos Al ON Asis.AlumnoId=Al.Id JOIN Asignaciones Asg ON Asis.AsignacionId=Asg.Id AND Asg.CicloId=Asis.CicloId JOIN Usuarios U ON Asg.MaestroId=U.Id WHERE Asis.CicloId=? AND Asg.GrupoId=? AND AI.GrupoId=Asg.GrupoId AND Al.Activo=1 AND Asg.Activo=1 AND U.Activo=1 $FiltroSql ORDER BY Asis.FechaDia DESC, Al.NombreCompleto ASC, Asg.MateriaNombre ASC";
    $TituloArchivo='Asistencia_Grupo_'.ArchivoSeguroAsis($Info['Grado'].$Info['Grupo'].'_'.$Info['Turno']);
    $Params=array_merge([$CicloReporteId,$GrupoId],$ParamsFecha);
} else {
    $Stmt=$Pdo->prepare("SELECT A.Id, A.CicloId, A.GrupoId, A.MateriaNombre, A.MaestroId, G.Grado, G.Grupo, G.Turno FROM Asignaciones A JOIN Grupos G ON A.GrupoId=G.Id AND G.CicloId=A.CicloId JOIN Usuarios U ON A.MaestroId=U.Id WHERE A.Id=? AND A.Activo=1 AND G.Activo=1 AND U.Activo=1 LIMIT 1");$Stmt->execute([$AsignacionId]);$Info=$Stmt->fetch(); if(!$Info){ http_response_code(404); exit('Asignación no encontrada.'); }
    $CicloReporteId = (int)$Info['CicloId'];
    if ($CicloId > 0 && $CicloReporteId !== $CicloId) { http_response_code(400); exit('La asignación no pertenece al ciclo solicitado.'); }
    if(SgceTieneRol($UserSession, ['maestro'])){ if((int)$UserSession['Id'] !== (int)$Info['MaestroId']){ http_response_code(403); exit('No tienes permiso.'); } }
    elseif(!SgcePuedeAdministrarReportes($UserSession)){ http_response_code(403); exit('No tienes permiso.'); }
    $TablaAsistencia = SgceAsistenciaOrigenLectura($Pdo, $CicloReporteId, AsignacionId: $Modo === 'Asignacion' ? $AsignacionId : 0, Desde: $FechaInicio, Hasta: $FechaFin);
    $Sql="SELECT Asis.FechaDia, DATE_FORMAT(Asis.FechaDia,'%d/%m/%Y') AS FechaTexto, Al.NombreCompleto, Asis.Estado FROM {$TablaAsistencia} Asis JOIN AlumnoInscripciones AI ON AI.AlumnoId=Asis.AlumnoId AND AI.CicloId=Asis.CicloId AND AI.GrupoId=? JOIN Alumnos Al ON Asis.AlumnoId=Al.Id WHERE Asis.CicloId=? AND Asis.AsignacionId=? AND Al.Activo=1 $FiltroSql ORDER BY Asis.FechaDia DESC, Al.NombreCompleto ASC";
    $TituloArchivo='Asistencia_'.ArchivoSeguroAsis($Info['MateriaNombre'].'_'.$Info['Grado'].$Info['Grupo']);
    $Params=array_merge([(int)$Info['GrupoId'],$CicloReporteId,$AsignacionId],$ParamsFecha);
}
$Stmt = $Pdo->prepare($Sql);
$Stmt->execute($Params);
$Total = $Stmt->rowCount();
$EsGrupo = $Modo === 'Grupo';
$Filas = (static function () use ($Stmt, $EsGrupo): Generator {
    while ($Fila = $Stmt->fetch(PDO::FETCH_ASSOC)) {
        yield $EsGrupo
            ? [$Fila['FechaTexto'], $Fila['NombreCompleto'], $Fila['MateriaNombre'], $Fila['Maestro'], EstadoAsis($Fila['Estado'])]
            : [$Fila['FechaTexto'], $Fila['NombreCompleto'], EstadoAsis($Fila['Estado'])];
    }
})();
$GrupoTexto = $Info['Grado'] . ' ' . $Info['Grupo'] . ' ' . $Info['Turno'];
$Subtitulo = ($EsGrupo ? '' : 'Asignación: ' . $Info['MateriaNombre'] . ' | ')
    . 'Grupo: ' . $GrupoTexto . ' | Rango: ' . $TextoRango;
SgceReportePosicional($Pdo, $UserSession, $Tipo, 'Reporte de asistencia', $Subtitulo,
    $EsGrupo ? ['Fecha', 'Alumno', 'Materia', 'Docente', 'Estado'] : ['Fecha', 'Alumno', 'Estado'],
    $Filas, $TituloArchivo, $EsGrupo ? 'L' : 'P',
    $EsGrupo ? [78, 210, 150, 170, 90] : [95, 340, 100], Total: $Total);
