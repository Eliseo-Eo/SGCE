<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceRepoReporteDocentes(PDO $Pdo, array $Entrada): array {
    $Params = [];
    $Where = SgceMaestroWhereListado(SgceParametroBusqueda($Entrada, 'BuscarMaestros'), $Params);
    $Ciclo = SgceCicloActivo($Pdo); $CicloId=(int)($Ciclo['Id']??0);
    $Sql = "SELECT U.Id, U.NombreCompleto, U.Username,
                   COUNT(A.Id) AS Asignaciones,
                   COALESCE(SUM(A.HorasSemana),0) AS HorasSemana
            FROM Usuarios U
            LEFT JOIN Asignaciones A ON A.MaestroId=U.Id AND A.Activo=1 AND (?=0 OR A.CicloId=?)
            WHERE {$Where}
            GROUP BY U.Id, U.NombreCompleto, U.Username
            ORDER BY U.NombreCompleto, U.Id";
    $Stmt=$Pdo->prepare($Sql); $Stmt->execute(array_merge([$CicloId,$CicloId],$Params)); return $Stmt->fetchAll();
}

function SgceRepoReporteGrupos(PDO $Pdo, array $Entrada): array {
    $Ciclo = SgceCicloActivo($Pdo); $CicloId=(int)($Entrada['CicloIdFiltro']??($Ciclo['Id']??0));
    $Params = [];
    $Where = SgceGrupoWhereListado($CicloId, SgceGrupoFiltrosListado($Entrada), $Params);
    $Sql="SELECT G.Id,G.Grado,G.Grupo,G.Turno,EA.Nombre AS EtapaNombre,EA.Orden AS EtapaOrden,PE.Nombre AS ProgramaNombre,
          (SELECT COUNT(*) FROM AlumnoInscripciones AI WHERE AI.GrupoId=G.Id AND AI.CicloId=G.CicloId AND AI.Estado='INSCRITO') AS Alumnos,
          (SELECT COUNT(*) FROM MateriasGrupo MG WHERE MG.GrupoId=G.Id AND MG.CicloId=G.CicloId AND MG.Activo=1) AS Materias,
          (SELECT COALESCE(SUM(MG.HorasSemana),0) FROM MateriasGrupo MG WHERE MG.GrupoId=G.Id AND MG.CicloId=G.CicloId AND MG.Activo=1) AS Horas
          " . SgceGrupoDesdeListado() . "
          WHERE {$Where} ORDER BY G.Turno, COALESCE(EA.Orden, CAST(G.Grado AS UNSIGNED)), PE.Nombre, G.Grupo, G.Id";
    $St=$Pdo->prepare($Sql);$St->execute($Params);return $St->fetchAll();
}

function SgceRepoReporteOpcionesAlumnos(PDO $Pdo, int $CicloId, string $Buscar, int $Limite, int $Offset): array {
    if ($CicloId <= 0) { return []; }
    $Where = ['AI.CicloId = ?'];
    $Params = [$CicloId];
    $Terminos = preg_split('/[^\p{L}\p{N}]+/u', $Buscar, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    foreach ($Terminos as $Termino) {
        $Where[] = "CONCAT_WS(' ', Al.NombreCompleto, Al.Matricula, G.Grado, G.Grupo, G.Turno, AI.Estado) LIKE ? ESCAPE '!'";
        $Params[] = SgceLikeContieneLiteral($Termino);
    }
    $Sql = "SELECT Al.Id, Al.NombreCompleto, AI.Estado, G.Grado, G.Grupo, G.Turno
        FROM AlumnoInscripciones AI
        INNER JOIN Alumnos Al ON Al.Id = AI.AlumnoId
        INNER JOIN Grupos G ON G.Id = AI.GrupoId AND G.CicloId = AI.CicloId
        WHERE " . implode(' AND ', $Where) . "
        ORDER BY G.Turno, G.Grado, G.Grupo, Al.NombreCompleto, Al.Id
        LIMIT ? OFFSET ?";
    $Stmt = $Pdo->prepare($Sql);
    foreach ($Params as $Indice => $Valor) { $Stmt->bindValue($Indice + 1, $Valor); }
    SgceBindLimitOffset($Stmt, count($Params) + 1, $Limite, $Offset);
    $Stmt->execute();
    return $Stmt->fetchAll();
}

function SgceRepoReporteOpcionesAsignaciones(PDO $Pdo, int $CicloId, string $Buscar, int $Limite, int $Offset): array {
    if ($CicloId <= 0) { return []; }
    $Filtros = ['A.CicloId = ?', 'A.Activo = 1', 'G.Activo = 1', 'U.Activo = 1'];
    $Parametros = [$CicloId];
    $Terminos = preg_split('/[^\p{L}\p{N}]+/u', $Buscar, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    foreach ($Terminos as $Termino) {
        $Filtros[] = "CONCAT_WS(' ', A.MateriaNombre, G.Grado, G.Grupo, G.Turno, U.NombreCompleto, CONCAT(REGEXP_SUBSTR(G.Grado, '^[0-9]+'), G.Grupo)) LIKE ? ESCAPE '!'";
        $Parametros[] = SgceLikeContieneLiteral($Termino);
    }

    $Sql = "SELECT A.Id, A.MateriaNombre, G.Grado, G.Grupo, G.Turno, U.NombreCompleto AS Maestro
        FROM Asignaciones A
        INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId
        INNER JOIN Usuarios U ON U.Id = A.MaestroId
        WHERE " . implode(' AND ', $Filtros) . "
        ORDER BY G.Turno, G.Grado, G.Grupo, A.MateriaNombre, A.Id
        LIMIT ? OFFSET ?";
    $Stmt = $Pdo->prepare($Sql);
    foreach ($Parametros as $Indice => $Valor) { $Stmt->bindValue($Indice + 1, $Valor); }
    SgceBindLimitOffset($Stmt, count($Parametros) + 1, $Limite, $Offset);
    $Stmt->execute();
    return $Stmt->fetchAll();
}

function SgceRepoReporteAlumnos(PDO $Pdo, array $Entrada): Generator {
    $Filtros = SgceRepoAlumnoFiltros($Entrada);
    $Params = [];
    $Where = SgceRepoAlumnoWhere($Pdo, $Filtros, $Params);
    $Sql = "SELECT A.Matricula, A.NombreCompleto AS Alumno, COALESCE(NULLIF(EA.Nombre,''), G.Grado) AS Etapa,
                   G.Grupo, G.Turno
            FROM AlumnoInscripciones AI
            INNER JOIN Alumnos A ON A.Id = AI.AlumnoId
            INNER JOIN Grupos G ON G.Id = AI.GrupoId AND G.CicloId = AI.CicloId
            LEFT JOIN EtapasAcademicas EA ON EA.Id = G.EtapaId
            WHERE {$Where}
            ORDER BY G.Turno, COALESCE(EA.Orden, CAST(G.Grado AS UNSIGNED)), G.Grado, G.Grupo, A.NombreCompleto, A.Id, AI.Id";

    $AtributoBuffer = class_exists(\Pdo\Mysql::class)
        ? \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY;
    $BufferAnterior = $Pdo->getAttribute($AtributoBuffer);
    $Pdo->setAttribute($AtributoBuffer, false);
    $Stmt = null;
    try {
        $Stmt = $Pdo->prepare($Sql);
        $Stmt->execute($Params);
        while ($Fila = $Stmt->fetch(PDO::FETCH_ASSOC)) {
            $Fila['Matricula'] ??= '';
            yield $Fila;
        }
    } finally {
        if ($Stmt instanceof PDOStatement) { $Stmt->closeCursor(); }
        $Pdo->setAttribute($AtributoBuffer, $BufferAnterior);
    }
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

function SgceRepoReporteBitacora(PDO $Pdo, array $Filtros, string $TopeId, ?array $Cursor): array {
    $Params = [];
    $Where = SgceRepoBitacoraWhere($Filtros, $Params);
    $Where .= ' AND B.Id <= CAST(? AS UNSIGNED)';
    $Params[] = $TopeId;
    if ($Cursor !== null) {
        $Where .= ' AND (B.FechaRegistro < ? OR (B.FechaRegistro = ? AND B.Id < CAST(? AS UNSIGNED)))';
        array_push($Params, $Cursor['fecha'], $Cursor['fecha'], $Cursor['id']);
    }

    $Columnas = "B.Id, B.FechaRegistro, COALESCE(U.NombreCompleto, 'SISTEMA') AS Usuario,
        COALESCE(B.Rol, '-') AS Rol, B.Accion, COALESCE(B.TablaAfectada, '-') AS TablaAfectada,
        COALESCE(B.RegistroId, '-') AS RegistroId, COALESCE(B.Detalle, '-') AS Detalle, COALESCE(B.Ip, '-') AS Ip";
    if (!empty($Filtros['usuario_id']) && empty($Filtros['buscar'])) {
        // Acota la página por fecha e ID antes de leer el detalle y consultar al usuario.
        $Sql = "SELECT {$Columnas}
            FROM (
                SELECT B.Id, B.FechaRegistro
                FROM BitacoraMovimientos B
                WHERE {$Where}
                ORDER BY B.FechaRegistro DESC, B.Id DESC LIMIT 500
            ) Pagina
            INNER JOIN BitacoraMovimientos B ON B.Id = Pagina.Id
            LEFT JOIN Usuarios U ON U.Id = B.UsuarioId
            ORDER BY Pagina.FechaRegistro DESC, Pagina.Id DESC";
    } else {
        $Sql = "SELECT {$Columnas}
            FROM BitacoraMovimientos B LEFT JOIN Usuarios U ON U.Id = B.UsuarioId
            WHERE {$Where}
            ORDER BY B.FechaRegistro DESC, B.Id DESC LIMIT 500";
    }
    $Stmt = $Pdo->prepare($Sql);
    $Stmt->execute($Params);
    return $Stmt->fetchAll();
}
