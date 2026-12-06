<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

/** Registra el primer momento en que una asignación queda completamente calificada. */
function SgceCumplimientoCalificacionesSincronizar(PDO $Pdo, int $AsignacionId, int $PeriodoId, bool $Estimado = false): void {
    if ($AsignacionId <= 0 || $PeriodoId <= 0 || !SgceDbTablaExiste($Pdo, 'CumplimientoCalificaciones')) { return; }
    $Info = $Pdo->prepare("SELECT A.CicloId,A.MaestroId,A.GrupoId,G.OfertaId FROM Asignaciones A INNER JOIN Grupos G ON G.Id=A.GrupoId INNER JOIN PeriodosEvaluacion P ON P.Id=? AND P.CicloId=A.CicloId AND P.OfertaId=G.OfertaId WHERE A.Id=? LIMIT 1");
    $Info->execute([$PeriodoId,$AsignacionId]);
    $Fila = $Info->fetch(PDO::FETCH_ASSOC);
    if (!$Fila) { return; }
    $Esperados = $Pdo->prepare("SELECT COUNT(*) FROM AlumnoInscripciones AI INNER JOIN Alumnos Al ON Al.Id=AI.AlumnoId AND Al.Activo=1 WHERE AI.CicloId=? AND AI.GrupoId=? AND AI.Estado='INSCRITO'");
    $Esperados->execute([(int)$Fila['CicloId'],(int)$Fila['GrupoId']]);
    $TotalEsperados = (int)$Esperados->fetchColumn();
    $Capturados = $Pdo->prepare('SELECT COUNT(DISTINCT C.AlumnoId) FROM Calificaciones C INNER JOIN AlumnoInscripciones AI ON AI.AlumnoId=C.AlumnoId AND AI.CicloId=? AND AI.GrupoId=? AND AI.Estado=\'INSCRITO\' WHERE C.AsignacionId=? AND C.PeriodoId=?');
    $Capturados->execute([(int)$Fila['CicloId'],(int)$Fila['GrupoId'],$AsignacionId,$PeriodoId]);
    $TotalCapturados = (int)$Capturados->fetchColumn();
    $Completa = $TotalEsperados > 0 && $TotalCapturados >= $TotalEsperados;
    $FechaCompleta = null;
    if ($Completa) {
        $FechaCompleta = date('Y-m-d H:i:s');
        if ($Estimado) {
            $Consulta = $Pdo->prepare('SELECT MAX(UNIX_TIMESTAMP(FechaActualizacion)) FROM Calificaciones WHERE AsignacionId=? AND PeriodoId=?');
            $Consulta->execute([$AsignacionId, $PeriodoId]);
            $Epoch = $Consulta->fetchColumn();
            if ($Epoch !== null && $Epoch !== false) {
                $FechaCompleta = date('Y-m-d H:i:s', (int)$Epoch);
            }
        }
    }
    $Sql = "INSERT INTO CumplimientoCalificaciones (CicloId,OfertaId,PeriodoId,AsignacionId,MaestroId,TotalEsperados,TotalCapturados,PrimeraCompletadaEn,UltimaEvaluacion,Estado,Estimado) VALUES (?,?,?,?,?,?,?,?,NOW(),?,?) ON DUPLICATE KEY UPDATE CicloId=VALUES(CicloId),OfertaId=VALUES(OfertaId),MaestroId=VALUES(MaestroId),TotalEsperados=VALUES(TotalEsperados),TotalCapturados=VALUES(TotalCapturados),PrimeraCompletadaEn=CASE WHEN VALUES(Estado)='COMPLETA' THEN COALESCE(PrimeraCompletadaEn,VALUES(PrimeraCompletadaEn)) ELSE PrimeraCompletadaEn END,UltimaEvaluacion=NOW(),Estado=VALUES(Estado),Estimado=LEAST(Estimado,VALUES(Estimado))";
    $Stmt = $Pdo->prepare($Sql);
    $Stmt->execute([(int)$Fila['CicloId'],(int)$Fila['OfertaId'],$PeriodoId,$AsignacionId,(int)$Fila['MaestroId'],$TotalEsperados,$TotalCapturados,$FechaCompleta,$Completa?'COMPLETA':'PENDIENTE',$Estimado?1:0]);
}

/** Crea una línea base conservadora para calificaciones sin seguimiento previo. */
function SgceCumplimientoCalificacionesReconstruir(PDO $Pdo): int {
    if (!SgceDbTablaExiste($Pdo, 'CumplimientoCalificaciones')) { return 0; }
    $Ids = $Pdo->query("SELECT A.Id AsignacionId,P.Id PeriodoId FROM Asignaciones A INNER JOIN Grupos G ON G.Id=A.GrupoId AND G.CicloId=A.CicloId INNER JOIN PeriodosEvaluacion P ON P.CicloId=A.CicloId AND P.OfertaId=G.OfertaId AND P.Activo=1 LEFT JOIN CumplimientoCalificaciones C ON C.AsignacionId=A.Id AND C.PeriodoId=P.Id WHERE A.Activo=1 AND G.Activo=1 AND C.Id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($Ids as $Id) { SgceCumplimientoCalificacionesSincronizar($Pdo,(int)$Id['AsignacionId'],(int)$Id['PeriodoId'],true); }
    return count($Ids);
}
