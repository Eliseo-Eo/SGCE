<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceRepoReporteDocentes(PDO $Pdo, array $Entrada): array {
    $Buscar = trim((string)($Entrada['BuscarMaestros'] ?? ''));
    $Where = ["U.Rol='maestro'", 'U.Activo=1'];
    $Params = [];
    if ($Buscar !== '') {
        $Where[] = '(U.NombreCompleto LIKE ? OR U.Username LIKE ?)';
        $Like = '%' . $Buscar . '%'; $Params[] = $Like; $Params[] = $Like;
    }
    $Ciclo = SgceCicloActivo($Pdo); $CicloId=(int)($Ciclo['Id']??0);
    $Sql = "SELECT U.Id, U.NombreCompleto, U.Username,
                   COUNT(A.Id) AS Asignaciones,
                   COALESCE(SUM(A.HorasSemana),0) AS HorasSemana
            FROM Usuarios U
            LEFT JOIN Asignaciones A ON A.MaestroId=U.Id AND A.Activo=1 AND (?=0 OR A.CicloId=?)
            WHERE " . implode(' AND ', $Where) . "
            GROUP BY U.Id, U.NombreCompleto, U.Username
            ORDER BY U.NombreCompleto";
    $Stmt=$Pdo->prepare($Sql); $Stmt->execute(array_merge([$CicloId,$CicloId],$Params)); return $Stmt->fetchAll();
}

function SgceRepoReporteGrupos(PDO $Pdo, array $Entrada): array {
    $Ciclo = SgceCicloActivo($Pdo); $CicloId=(int)($Entrada['CicloIdFiltro']??($Ciclo['Id']??0));
    $Buscar=trim((string)($Entrada['BuscarGrupos']??'')); $Etapa=max(0,(int)($Entrada['EtapaFiltro']??0));
    $Grupo=SgceNormalizarGrupo($Entrada['GrupoFiltro']??''); $Turno=SgceNormalizarTurno($Entrada['TurnoFiltro']??'');
    $Where=['G.Activo=1']; $Params=[];
    if($CicloId>0){$Where[]='G.CicloId=?';$Params[]=$CicloId;}
    if($Buscar!==''){ $Where[]='(G.Grado LIKE ? OR G.Grupo LIKE ? OR G.Turno LIKE ? OR EA.Nombre LIKE ? OR PE.Nombre LIKE ?)'; $L='%'.$Buscar.'%'; for($i=0;$i<5;$i++)$Params[]=$L; }
    if($Etapa>0){$Where[]='EA.Orden=?';$Params[]=$Etapa;}
    if($Grupo!==''){$Where[]='G.Grupo=?';$Params[]=$Grupo;}
    if($Turno!==''){$Where[]='G.Turno=?';$Params[]=$Turno;}
    $Sql="SELECT G.Id,G.Grado,G.Grupo,G.Turno,EA.Nombre AS EtapaNombre,EA.Orden AS EtapaOrden,PE.Nombre AS ProgramaNombre,
          (SELECT COUNT(*) FROM AlumnoInscripciones AI WHERE AI.GrupoId=G.Id AND AI.CicloId=G.CicloId AND AI.Estado='INSCRITO') AS Alumnos,
          (SELECT COUNT(*) FROM MateriasGrupo MG WHERE MG.GrupoId=G.Id AND MG.CicloId=G.CicloId AND MG.Activo=1) AS Materias,
          (SELECT COALESCE(SUM(MG.HorasSemana),0) FROM MateriasGrupo MG WHERE MG.GrupoId=G.Id AND MG.CicloId=G.CicloId AND MG.Activo=1) AS Horas
          FROM Grupos G LEFT JOIN EtapasAcademicas EA ON EA.Id=G.EtapaId LEFT JOIN ProgramasEducativos PE ON PE.Id=G.ProgramaId
          WHERE ".implode(' AND ',$Where)." ORDER BY G.Turno,COALESCE(EA.Orden,CAST(G.Grado AS UNSIGNED)),G.Grado,G.Grupo";
    $St=$Pdo->prepare($Sql);$St->execute($Params);return $St->fetchAll();
}

function SgceRepoReporteAlumnos(PDO $Pdo, array $Entrada): array {
    $F=SgceRepoAlumnoFiltros($Entrada); $Params=[]; $Where=SgceRepoAlumnoWhere($Pdo,$F,$Params);
    $Sql="SELECT A.Id,A.Matricula,A.NombreCompleto,G.Grado,G.Grupo,G.Turno,EA.Nombre AS EtapaNombre,EA.Orden AS EtapaOrden,C.Nombre AS CicloNombre
          FROM AlumnoInscripciones AI INNER JOIN Alumnos A ON A.Id=AI.AlumnoId INNER JOIN Grupos G ON G.Id=AI.GrupoId AND G.CicloId=AI.CicloId
          INNER JOIN CiclosEscolares C ON C.Id=AI.CicloId LEFT JOIN EtapasAcademicas EA ON EA.Id=G.EtapaId
          WHERE {$Where} ORDER BY G.Turno,COALESCE(EA.Orden,CAST(G.Grado AS UNSIGNED)),G.Grado,G.Grupo,A.NombreCompleto,A.Id";
    $St=$Pdo->prepare($Sql);$St->execute($Params);return $St->fetchAll();
}

function SgceRepoReporteMaterias(PDO $Pdo, array $Entrada): array {
    $F=SgceRepoMateriaFiltros($Entrada); $Params=[]; $Where=SgceRepoMateriaWhere($Pdo,$F,$Params);
    $Sql="SELECT MG.Id,MG.MateriaNombre,MG.HorasSemana,G.Grado,G.Grupo,G.Turno,EA.Nombre AS EtapaNombre,EA.Orden AS EtapaOrden,
                 CASE WHEN A.Id IS NULL THEN 'VACANTE' ELSE 'ASIGNADA' END AS Estado,
                 COALESCE(U.NombreCompleto,'SIN DOCENTE') AS Docente
          FROM MateriasGrupo MG INNER JOIN Grupos G ON G.Id=MG.GrupoId AND G.CicloId=MG.CicloId
          LEFT JOIN EtapasAcademicas EA ON EA.Id=G.EtapaId
          LEFT JOIN Asignaciones A ON A.MateriaGrupoId=MG.Id AND A.Activo=1
          LEFT JOIN Usuarios U ON U.Id=A.MaestroId AND U.Activo=1
          WHERE {$Where} ORDER BY G.Turno,COALESCE(EA.Orden,CAST(G.Grado AS UNSIGNED)),G.Grado,G.Grupo,MG.MateriaNombre";
    $St=$Pdo->prepare($Sql);$St->execute($Params);return $St->fetchAll();
}

function SgceRepoReporteAsignaciones(PDO $Pdo, array $Entrada): array {
    $F=SgceRepoAsignacionFiltros($Entrada); $Params=[]; $Where=SgceRepoAsignacionWhere($Pdo,$F,$Params);
    $Sql="SELECT Asn.Id,U.NombreCompleto AS Maestro,U.Username,Asn.MateriaNombre,Asn.HorasSemana,G.Grado,G.Grupo,G.Turno,EA.Nombre AS EtapaNombre,EA.Orden AS EtapaOrden,C.Nombre AS CicloNombre
          FROM Asignaciones Asn INNER JOIN Usuarios U ON U.Id=Asn.MaestroId INNER JOIN Grupos G ON G.Id=Asn.GrupoId AND G.CicloId=Asn.CicloId
          INNER JOIN CiclosEscolares C ON C.Id=Asn.CicloId LEFT JOIN EtapasAcademicas EA ON EA.Id=G.EtapaId
          WHERE {$Where} ORDER BY U.NombreCompleto,G.Turno,COALESCE(EA.Orden,CAST(G.Grado AS UNSIGNED)),G.Grado,G.Grupo,Asn.MateriaNombre";
    $St=$Pdo->prepare($Sql);$St->execute($Params);return $St->fetchAll();
}

function SgceRepoReporteUsuarios(PDO $Pdo, array $Entrada): array {
    $Rol=SgceNormalizarRolSistema($Entrada['Rol']??''); $Estado=trim((string)($Entrada['Estado']??'activos')); $Buscar=trim((string)($Entrada['Buscar']??''));
    $Where=[];$Params=[];
    if($Rol!==''){$Where[]='Rol=?';$Params[]=$Rol;}
    if($Estado==='activos')$Where[]='Activo=1'; elseif($Estado==='inactivos')$Where[]='Activo=0';
    if($Buscar!==''){ $Where[]='(NombreCompleto LIKE ? OR Username LIKE ? OR Correo LIKE ?)';$L='%'.$Buscar.'%';$Params= array_merge($Params,[$L,$L,$L]); }
    $W=$Where?'WHERE '.implode(' AND ',$Where):'';
    $St=$Pdo->prepare("SELECT Id,NombreCompleto,Username,Rol,Activo,Correo,CorreoVerificadoEn,DebeCompletarCuenta FROM Usuarios {$W} ORDER BY Activo DESC,FIELD(Rol,'admin','administrativo','maestro'),NombreCompleto");
    $St->execute($Params);return $St->fetchAll();
}

function SgceRepoReporteBitacora(PDO $Pdo, array $Entrada, int $Max=5000): array {
    $F=SgceRepoBitacoraFiltros($Entrada);$Params=[];$Where=SgceRepoBitacoraWhere($F,$Params);
    $Sql="SELECT B.FechaRegistro,COALESCE(U.NombreCompleto,'SISTEMA') AS Usuario,COALESCE(B.Rol,'-') AS Rol,B.Accion,COALESCE(B.TablaAfectada,'-') AS TablaAfectada,COALESCE(B.RegistroId,'-') AS RegistroId,COALESCE(B.Detalle,'-') AS Detalle,COALESCE(B.Ip,'-') AS Ip FROM BitacoraMovimientos B LEFT JOIN Usuarios U ON U.Id=B.UsuarioId WHERE {$Where} ORDER BY B.Id DESC LIMIT ".max(1,min(5000,$Max));
    $St=$Pdo->prepare($Sql);$St->execute($Params);return $St->fetchAll();
}
