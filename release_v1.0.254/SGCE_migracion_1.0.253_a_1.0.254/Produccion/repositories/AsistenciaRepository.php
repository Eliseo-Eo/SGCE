<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceAsistenciaRepoObtenerAsignacionActiva(PDO $Pdo, int $AsignacionId): ?array {
    if ($AsignacionId <= 0) { return null; }
    $Stmt = $Pdo->prepare("
        SELECT A.Id, A.MaestroId, A.GrupoId, A.CicloId, A.MateriaNombre,
               G.Grado, G.Grupo, G.Turno, C.Nombre AS CicloNombre, C.FechaInicio, C.FechaFin
        FROM Asignaciones A
        JOIN Grupos G ON A.GrupoId = G.Id AND G.CicloId = A.CicloId
        JOIN CiclosEscolares C ON C.Id = A.CicloId
        WHERE A.Id = ? AND A.Activo = 1 AND G.Activo = 1 AND C.Activo = 1
        LIMIT 1
    ");
    $Stmt->execute([$AsignacionId]);
    $Info = $Stmt->fetch(PDO::FETCH_ASSOC);
    return $Info ?: null;
}


function SgceAsistenciaRepoObtenerAsignacionContexto(PDO $Pdo, int $AsignacionId): ?array {
    if ($AsignacionId <= 0) { return null; }
    $Stmt = $Pdo->prepare("
        SELECT A.Id, A.MaestroId, A.GrupoId, A.CicloId, A.MateriaNombre, A.Activo AS AsignacionActiva,
               G.Grado, G.Grupo, G.Turno, G.Activo AS GrupoActivo,
               C.Nombre AS CicloNombre, C.FechaInicio, C.FechaFin, C.Activo AS CicloActivo
        FROM Asignaciones A
        JOIN Grupos G ON A.GrupoId = G.Id AND G.CicloId = A.CicloId
        JOIN CiclosEscolares C ON C.Id = A.CicloId
        WHERE A.Id = ?
        LIMIT 1
    ");
    $Stmt->execute([$AsignacionId]);
    $Info = $Stmt->fetch(PDO::FETCH_ASSOC);
    return $Info ?: null;
}

function SgceAsistenciaRepoObtenerAlumnos(PDO $Pdo, int $GrupoId, int $CicloId): array {
    $Stmt = $Pdo->prepare("
        SELECT A.Id, A.Matricula, A.NombreCompleto
        FROM AlumnoInscripciones AI
        INNER JOIN Alumnos A ON A.Id = AI.AlumnoId
        WHERE AI.GrupoId = ? AND AI.CicloId = ? AND AI.Estado = 'INSCRITO' AND A.Activo = 1
        ORDER BY A.NombreCompleto ASC, A.Id ASC
    ");
    $Stmt->execute([$GrupoId, $CicloId]);
    return $Stmt->fetchAll(PDO::FETCH_ASSOC);
}

function SgceAsistenciaRepoExisteFecha(PDO $Pdo, int $CicloId, int $AsignacionId, string $Fecha): bool {
    $Stmt = $Pdo->prepare('SELECT 1 FROM Asistencias WHERE CicloId = ? AND AsignacionId = ? AND FechaDia = ? LIMIT 1');
    $Stmt->execute([$CicloId, $AsignacionId, $Fecha]);
    return $Stmt->fetchColumn() !== false;
}

function SgceAsistenciaRepoCapturasDia(PDO $Pdo, int $CicloId, int $AsignacionId, string $Fecha): array {
    $Stmt = $Pdo->prepare("SELECT AlumnoId, Estado, 1 AS Vigente FROM Asistencias
        WHERE CicloId = ? AND AsignacionId = ? AND FechaDia = ?
        UNION ALL
        SELECT Hist.AlumnoId, Hist.Estado, 0 AS Vigente FROM AsistenciasArchivo Hist
        WHERE Hist.CicloId = ? AND Hist.AsignacionId = ? AND Hist.FechaDia = ?
          AND NOT EXISTS (SELECT 1 FROM Asistencias Viva
              WHERE Viva.CicloId = Hist.CicloId AND Viva.AsignacionId = Hist.AsignacionId
                AND Viva.AlumnoId = Hist.AlumnoId AND Viva.FechaDia = Hist.FechaDia)");
    $Stmt->execute([$CicloId, $AsignacionId, $Fecha, $CicloId, $AsignacionId, $Fecha]);
    $Capturas = [];
    while ($Fila = $Stmt->fetch(PDO::FETCH_ASSOC)) {
        $Capturas[(int)$Fila['AlumnoId']] = $Fila;
    }
    return $Capturas;
}

function SgceAsistenciaRepoEstadosRegistrados(PDO $Pdo, int $CicloId, int $AsignacionId, string $Fecha): array {
    return array_map(static fn(array $Fila): string => SgceAsistenciaEstadoSeguro($Fila['Estado']),
        SgceAsistenciaRepoCapturasDia($Pdo, $CicloId, $AsignacionId, $Fecha));
}

function SgceAsistenciaRepoPaginaHistorial(
    PDO $Pdo, int $AlumnoId, int $CicloId, int $GrupoId, string $Desde, string $Hasta,
    int $Limite, int $Offset, ?array $Cursor = null
): array {
    $Limite = max(1, min(100, $Limite));
    $Offset = $Cursor === null ? max(0, $Offset) : 0;
    $LimiteRama = $Offset + $Limite;
    $Invertir = $Cursor['antes'] ?? false;
    $Orden = $Invertir ? 'ASC' : 'DESC';
    $Comparar = $Invertir ? '>' : '<';
    $ParametrosRama = [$AlumnoId, $CicloId, $GrupoId, $Desde, $Hasta];
    $Buscar = '';
    if (isset($Cursor['fecha'])) {
        $Fecha = $Cursor['fecha'];
        $Asignacion = $Cursor['asignacion'];
        $Buscar = "AND (Pase.FechaDia {$Comparar} ? OR (Pase.FechaDia = ? AND
            (Pase.AsignacionId {$Comparar} CAST(? AS UNSIGNED) OR
            (Pase.AsignacionId = CAST(? AS UNSIGNED) AND Pase.Id {$Comparar} CAST(? AS UNSIGNED)))))";
        array_push($ParametrosRama, $Fecha, $Fecha, $Asignacion, $Asignacion, $Cursor['id']);
    }

    $Tablas = ['Asistencias'];
    if (SgceDbTablaExiste($Pdo, 'AsistenciasArchivo')) { $Tablas[] = 'AsistenciasArchivo'; }
    $Ramas = [];
    $Parametros = [];
    foreach ($Tablas as $Tabla) {
        $SinCopia = $Tabla === 'AsistenciasArchivo' ? SgceAsistenciaExcluirCopiaArchivada('Pase') : '';
        $Ramas[] = "(SELECT Pase.Id, Pase.FechaDia, Pase.AsignacionId, Pase.Estado,
                DATE_FORMAT(Pase.FechaDia, '%d/%m/%Y') AS FechaTexto,
                Asg.MateriaNombre, U.NombreCompleto AS Maestro
            FROM {$Tabla} Pase
            JOIN Asignaciones Asg ON Asg.Id = Pase.AsignacionId AND Asg.CicloId = Pase.CicloId
            JOIN Usuarios U ON U.Id = Asg.MaestroId
            WHERE Pase.AlumnoId = ? AND Pase.CicloId = ? AND Asg.GrupoId = ?
              AND Pase.FechaDia BETWEEN ? AND ? {$Buscar} {$SinCopia}
            ORDER BY Pase.FechaDia {$Orden}, Pase.AsignacionId {$Orden}, Pase.Id {$Orden}
            LIMIT {$LimiteRama})";
        array_push($Parametros, ...$ParametrosRama);
    }
    // El orden del cursor permite tomar solo los candidatos necesarios de cada tabla.
    $Origen = implode(' UNION ALL ', $Ramas);
    $Salto = $Offset > 0 ? "OFFSET {$Offset}" : '';
    $Pagina = $Pdo->prepare("SELECT Id, FechaDia, AsignacionId, Estado, FechaTexto, MateriaNombre, Maestro
        FROM ({$Origen}) AS Historial
        ORDER BY FechaDia {$Orden}, AsignacionId {$Orden}, Id {$Orden}
        LIMIT {$Limite} {$Salto}");
    $Pagina->execute($Parametros);
    $Filas = $Pagina->fetchAll(PDO::FETCH_ASSOC);
    return $Invertir ? array_reverse($Filas) : $Filas;
}
