<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceMaestroContarActivos(PDO $Pdo): int {
    return (int)$Pdo->query("SELECT COUNT(*) FROM Usuarios WHERE Rol='maestro' AND Activo = 1")->fetchColumn();
}

function SgceMaestroListarActivos(PDO $Pdo): array {
    return $Pdo->query("SELECT Id, NombreCompleto, Username FROM Usuarios WHERE Rol='maestro' AND Activo = 1 ORDER BY NombreCompleto ASC")->fetchAll();
}

function SgceMaestroExisteActivo(PDO $Pdo, int $MaestroId): bool {
    $Stmt = $Pdo->prepare("SELECT COUNT(*) FROM Usuarios WHERE Id = ? AND Rol = 'maestro' AND Activo = 1");
    $Stmt->execute([$MaestroId]);
    return (int)$Stmt->fetchColumn() > 0;
}

function SgceMaestroWhereListado(string $Buscar, array &$Parametros): string {
    $Where = "U.Rol = 'maestro' AND U.Activo = 1";
    if ($Buscar !== '') {
        $Where .= " AND (U.NombreCompleto LIKE ? ESCAPE '!' OR U.Username LIKE ? ESCAPE '!')";
        $Like = SgceLikeContieneLiteral($Buscar);
        array_push($Parametros, $Like, $Like);
    }
    return $Where;
}

function SgceMaestroContarFiltrados(PDO $Pdo, string $Buscar): int {
    $Parametros = [];
    $Where = SgceMaestroWhereListado($Buscar, $Parametros);
    $Stmt = $Pdo->prepare("SELECT COUNT(*) FROM Usuarios U WHERE {$Where}");
    $Stmt->execute($Parametros);
    return (int)$Stmt->fetchColumn();
}

function SgceMaestroPagina(PDO $Pdo, string $Buscar, int $Limite, int $Offset): array {
    $Parametros = [];
    $Where = SgceMaestroWhereListado($Buscar, $Parametros);
    $Stmt = $Pdo->prepare("SELECT U.Id, U.NombreCompleto, U.Username FROM Usuarios U
        WHERE {$Where} ORDER BY U.NombreCompleto, U.Id LIMIT ? OFFSET ?");
    foreach ($Parametros as $Indice => $Valor) { $Stmt->bindValue($Indice + 1, $Valor); }
    SgceBindLimitOffset($Stmt, count($Parametros) + 1, $Limite, $Offset);
    $Stmt->execute();
    return $Stmt->fetchAll();
}

function SgceMaestroPeriodosPortal(PDO $Pdo, string $Hoy): array {
    $Periodos = $Pdo->query("
        SELECT P.Id, P.CicloId, P.OfertaId, P.Nombre, P.Orden
        FROM PeriodosEvaluacion P
        INNER JOIN CiclosEscolares C ON C.Id = P.CicloId AND C.Activo = 1
        WHERE P.Activo = 1
        ORDER BY P.OfertaId, P.Orden, P.Id
    ")->fetchAll(PDO::FETCH_ASSOC);
    if (!$Periodos) { return []; }

    $Config = SgceObtenerConfiguracion($Pdo);
    $CalendarioActivo = $Config['CalendarioCalificacionesActivo'] === '1';
    $Ventanas = $CalendarioActivo ? SgceCalificacionesCalendarioDecodificar($Config['CalendarioCalificacionesJson']) : [];
    $Seleccion = [];
    $Prioridades = [];
    foreach ($Periodos as $Periodo) {
        $OfertaId = (int)$Periodo['OfertaId'];
        $Clave = SgceCalificacionesVentanaClave((int)$Periodo['CicloId'], $OfertaId, (int)$Periodo['Id']);
        $Ventana = $Ventanas[$Clave] ?? null;
        $Estado = $CalendarioActivo ? SgceCalificacionesEstadoVentana($Ventana, $Hoy) : 'DESACTIVADO';
        // Ante ventanas simultáneas, prioriza el cierre más cercano.
        $Prioridad = match ($Estado) {
            'ABIERTA' => [0, $Ventana['FechaCierre']],
            'PROXIMA' => [1, $Ventana['FechaApertura']],
            'CERRADA' => [2, -(int)str_replace('-', '', $Ventana['FechaCierre'])],
            default => [3, 0],
        };
        if (isset($Prioridades[$OfertaId]) && $Prioridad >= $Prioridades[$OfertaId]) { continue; }

        $Prioridades[$OfertaId] = $Prioridad;
        $Seleccion[$OfertaId] = $Periodo + ['Estado' => $Estado, 'Ventana' => $Ventana];
    }
    return $Seleccion;
}

function SgceMaestroClasesPortal(PDO $Pdo, int $MaestroId, string $Hoy, array $Periodos): array {
    $Casos = [];
    $Parametros = [];
    foreach ($Periodos as $OfertaId => $Periodo) {
        $Casos[] = 'WHEN ? THEN ?';
        array_push($Parametros, $OfertaId, (int)$Periodo['Id']);
    }
    $PeriodoSql = $Casos ? 'CASE A.OfertaId ' . implode(' ', $Casos) . ' END' : 'NULL';

    $Stmt = $Pdo->prepare("
        WITH Clases AS (
            SELECT A.Id AS AsignacionId, A.CicloId, G.Id AS GrupoId, G.OfertaId, G.ProgramaId, A.MateriaNombre,
                   G.Grado, G.Grupo, G.Turno
            FROM Asignaciones A
            JOIN CiclosEscolares C ON C.Id = A.CicloId AND C.Activo = 1
            JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId AND G.Activo = 1
            WHERE A.MaestroId = ? AND A.Activo = 1
        ), Resumen AS (
            SELECT A.AsignacionId, COUNT(Al.Id) AS Alumnos, COUNT(Cal.Calificacion) AS Calificados,
                   COUNT(Asi.Id) AS PaseCapturado,
                   COUNT(CASE WHEN Asi.Estado = 'A' THEN 1 END) AS Asistencias,
                   COUNT(CASE WHEN Asi.Estado = 'F' THEN 1 END) AS Faltas,
                   COUNT(CASE WHEN Asi.Estado = 'R' THEN 1 END) AS Retardos,
                   COUNT(CASE WHEN Asi.Estado = 'J' THEN 1 END) AS Justificantes
            FROM Clases A
            LEFT JOIN AlumnoInscripciones AI ON AI.CicloId = A.CicloId AND AI.GrupoId = A.GrupoId AND AI.Estado = 'INSCRITO'
            LEFT JOIN Alumnos Al ON Al.Id = AI.AlumnoId AND Al.Activo = 1
            LEFT JOIN Calificaciones Cal ON Cal.AsignacionId = A.AsignacionId AND Cal.PeriodoId = {$PeriodoSql} AND Cal.AlumnoId = Al.Id
            LEFT JOIN Asistencias Asi ON Asi.CicloId = A.CicloId AND Asi.AsignacionId = A.AsignacionId AND Asi.AlumnoId = Al.Id AND Asi.FechaDia = ?
            GROUP BY A.AsignacionId
        )
        SELECT A.AsignacionId, A.MateriaNombre, A.Grado, A.Grupo, A.Turno, A.ProgramaId, A.OfertaId,
               R.Alumnos, R.Calificados, R.PaseCapturado, R.Asistencias, R.Faltas, R.Retardos, R.Justificantes
        FROM Clases A
        JOIN Resumen R ON R.AsignacionId = A.AsignacionId
        ORDER BY A.Turno, CAST(A.Grado AS UNSIGNED), A.Grado, A.Grupo, A.AsignacionId
    ");
    $Stmt->execute([$MaestroId, ...$Parametros, $Hoy]);
    return $Stmt->fetchAll(PDO::FETCH_ASSOC);
}

function SgceMaestroPlaneacionesPortal(PDO $Pdo, int $MaestroId, int $OfertaId, int $Cantidad): array {
    if ($Cantidad <= 0 || $OfertaId <= 0) { return []; }
    $Stmt = $Pdo->prepare("
        SELECT P.ProgramaId, P.MateriaNombre,
               COUNT(CASE WHEN Estado = 'SUBIDA' THEN 1 END) AS PorRevisar,
               COUNT(CASE WHEN Estado = 'APROBADA' THEN 1 END) AS Aprobadas,
               COUNT(CASE WHEN Estado = 'DEVUELTA' THEN 1 END) AS Devueltas
        FROM Planeaciones P
        JOIN CiclosEscolares C ON C.Id = P.CicloId AND C.Activo = 1
        WHERE P.OfertaId = ? AND P.MaestroId = ? AND P.Numero BETWEEN 1 AND ?
        GROUP BY P.ProgramaId, P.MateriaNombre
    ");
    $Stmt->execute([$OfertaId, $MaestroId, $Cantidad]);
    $Planeaciones = [];
    foreach ($Stmt->fetchAll(PDO::FETCH_ASSOC) as $Fila) {
        $Llave = (int)$Fila['ProgramaId'] . '|' . $Fila['MateriaNombre'];
        $Planeaciones[$Llave] = [
            'PorEnviar' => max(0, $Cantidad - (int)$Fila['PorRevisar'] - (int)$Fila['Aprobadas'] - (int)$Fila['Devueltas']),
            'PorRevisar' => (int)$Fila['PorRevisar'],
            'Aprobadas' => (int)$Fila['Aprobadas'],
            'Devueltas' => (int)$Fila['Devueltas'],
        ];
    }
    return $Planeaciones;
}
