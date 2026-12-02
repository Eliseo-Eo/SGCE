<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceRepoReporteAcademicoCicloId(PDO $Pdo, array $Entrada): int {
    $C=SgceCicloActivo($Pdo); return max(0,(int)($Entrada['CicloId']??($C['Id']??0)));
}

function SgceRepoReporteCargaDocente(PDO $Pdo,array $Entrada):array{
    $C=SgceRepoReporteAcademicoCicloId($Pdo,$Entrada);$M=max(0,(int)($Entrada['MaestroId']??0));$T=SgceNormalizarTurno($Entrada['Turno']??'');
    $W=['A.Activo=1','U.Activo=1','G.Activo=1'];$P=[];if($C){$W[]='A.CicloId=?';$P[]=$C;}if($M){$W[]='A.MaestroId=?';$P[]=$M;}if($T!==''){$W[]='G.Turno=?';$P[]=$T;}
    $Sql="SELECT U.NombreCompleto AS Docente,U.Username,A.MateriaNombre,G.Grado,G.Grupo,G.Turno,A.HorasSemana,EA.Orden AS EtapaOrden FROM Asignaciones A JOIN Usuarios U ON U.Id=A.MaestroId JOIN Grupos G ON G.Id=A.GrupoId AND G.CicloId=A.CicloId LEFT JOIN EtapasAcademicas EA ON EA.Id=G.EtapaId WHERE ".implode(' AND ',$W)." ORDER BY U.NombreCompleto,G.Turno,COALESCE(EA.Orden,CAST(G.Grado AS UNSIGNED)),G.Grado,G.Grupo,A.MateriaNombre";
    $St=$Pdo->prepare($Sql);$St->execute($P);return $St->fetchAll();
}

function SgceRepoReporteCargaGrupo(PDO $Pdo,array $Entrada,bool $SoloVacantes=false):array{
    $C=SgceRepoReporteAcademicoCicloId($Pdo,$Entrada);$Gid=max(0,(int)($Entrada['GrupoId']??0));$T=SgceNormalizarTurno($Entrada['Turno']??'');$Et=max(0,(int)($Entrada['Etapa']??0));
    $W=['MG.Activo=1','G.Activo=1'];$P=[];if($C){$W[]='MG.CicloId=?';$P[]=$C;}if($Gid){$W[]='G.Id=?';$P[]=$Gid;}if($T!==''){$W[]='G.Turno=?';$P[]=$T;}if($Et){$W[]='EA.Orden=?';$P[]=$Et;}if($SoloVacantes)$W[]='A.Id IS NULL';
    $Sql="SELECT G.Id AS GrupoId,G.Grado,G.Grupo,G.Turno,EA.Nombre AS EtapaNombre,EA.Orden AS EtapaOrden,MG.MateriaNombre,MG.HorasSemana,COALESCE(U.NombreCompleto,'SIN DOCENTE') AS Docente,CASE WHEN A.Id IS NULL THEN 'VACANTE' ELSE 'CUBIERTA' END AS Estado FROM MateriasGrupo MG JOIN Grupos G ON G.Id=MG.GrupoId AND G.CicloId=MG.CicloId LEFT JOIN EtapasAcademicas EA ON EA.Id=G.EtapaId LEFT JOIN Asignaciones A ON A.MateriaGrupoId=MG.Id AND A.Activo=1 LEFT JOIN Usuarios U ON U.Id=A.MaestroId AND U.Activo=1 WHERE ".implode(' AND ',$W)." ORDER BY G.Turno,COALESCE(EA.Orden,CAST(G.Grado AS UNSIGNED)),G.Grado,G.Grupo,MG.MateriaNombre";
    $St=$Pdo->prepare($Sql);$St->execute($P);return $St->fetchAll();
}

function SgceRepoReporteCobertura(PDO $Pdo,array $Entrada):array{
    $C=SgceRepoReporteAcademicoCicloId($Pdo,$Entrada);$T=SgceNormalizarTurno($Entrada['Turno']??'');$W=['MG.Activo=1','G.Activo=1'];$P=[];if($C){$W[]='MG.CicloId=?';$P[]=$C;}if($T!==''){$W[]='G.Turno=?';$P[]=$T;}
    $Sql="SELECT G.Id AS GrupoId,G.Grado,G.Grupo,G.Turno,EA.Orden AS EtapaOrden,COUNT(MG.Id) AS MateriasRequeridas,SUM(CASE WHEN A.Id IS NULL THEN 0 ELSE 1 END) AS MateriasCubiertas,SUM(CASE WHEN A.Id IS NULL THEN 1 ELSE 0 END) AS MateriasVacantes,COALESCE(SUM(MG.HorasSemana),0) AS HorasRequeridas,COALESCE(SUM(CASE WHEN A.Id IS NULL THEN 0 ELSE MG.HorasSemana END),0) AS HorasCubiertas,COALESCE(SUM(CASE WHEN A.Id IS NULL THEN MG.HorasSemana ELSE 0 END),0) AS HorasFaltantes FROM MateriasGrupo MG JOIN Grupos G ON G.Id=MG.GrupoId AND G.CicloId=MG.CicloId LEFT JOIN EtapasAcademicas EA ON EA.Id=G.EtapaId LEFT JOIN Asignaciones A ON A.MateriaGrupoId=MG.Id AND A.Activo=1 WHERE ".implode(' AND ',$W)." GROUP BY G.Id,G.Grado,G.Grupo,G.Turno,EA.Orden ORDER BY G.Turno,COALESCE(EA.Orden,CAST(G.Grado AS UNSIGNED)),G.Grado,G.Grupo";
    $St=$Pdo->prepare($Sql);$St->execute($P);return $St->fetchAll();
}
