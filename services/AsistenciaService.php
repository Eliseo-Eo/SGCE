<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/repositories/AsistenciaRepository.php';

function SgceAsistenciaResumenHoy(PDO $Pdo): array {
    $Ciclo = SgceCicloActivo($Pdo);
    $CicloId = (int)($Ciclo['Id'] ?? 0);
    if ($CicloId <= 0) { return ['Total' => 0, 'Faltas' => 0]; }
    $Stmt = $Pdo->prepare("\n        SELECT\n            COUNT(*) AS Total,\n            SUM(CASE WHEN Asi.Estado = 'F' THEN 1 ELSE 0 END) AS Faltas\n        FROM Asistencias Asi\n        INNER JOIN Asignaciones A ON A.Id = Asi.AsignacionId AND A.Activo = 1 AND A.CicloId = Asi.CicloId\n        INNER JOIN Usuarios U ON U.Id = A.MaestroId AND U.Activo = 1\n        INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.Activo = 1 AND G.CicloId = Asi.CicloId\n        INNER JOIN AlumnoInscripciones AI ON AI.AlumnoId = Asi.AlumnoId AND AI.CicloId = Asi.CicloId AND AI.GrupoId = A.GrupoId AND AI.Estado = 'INSCRITO'\n        INNER JOIN Alumnos Al ON Al.Id = Asi.AlumnoId AND Al.Activo = 1\n        WHERE Asi.CicloId = ? AND Asi.FechaDia = CURDATE()\n    ");
    $Stmt->execute([$CicloId]);
    $Row = $Stmt->fetch() ?: [];
    return [
        'Total' => (int)($Row['Total'] ?? 0),
        'Faltas' => (int)($Row['Faltas'] ?? 0),
    ];
}


function SgceAsistenciaEstadosPermitidos(): array {
    return ['A', 'F', 'R', 'J'];
}

function SgceAsistenciaEstadoSeguro($Estado): string {
    $Estado = SgceNormalizarMayusculas((string)$Estado);
    return in_array($Estado, SgceAsistenciaEstadosPermitidos(), true) ? $Estado : 'A';
}

function SgceAsistenciaMensajeResultado(string $Tipo): string {
    $Tipo = strtolower(trim($Tipo));
    if ($Tipo === 'actualizada') {
        return 'Pase de lista actualizado correctamente. Los cambios quedaron guardados para la fecha seleccionada.';
    }
    if ($Tipo === 'registrada') {
        return 'Pase de lista registrado correctamente para la fecha seleccionada.';
    }
    return 'Pase de lista guardado correctamente.';
}

function SgceAsistenciaObtenerAsignacionActiva(PDO $Pdo, int $AsignacionId): ?array {
    return function_exists('SgceAsistenciaRepoObtenerAsignacionActiva')
        ? SgceAsistenciaRepoObtenerAsignacionActiva($Pdo, $AsignacionId)
        : null;
}


function SgceAsistenciaObtenerAsignacionContexto(PDO $Pdo, int $AsignacionId): ?array {
    return function_exists('SgceAsistenciaRepoObtenerAsignacionContexto')
        ? SgceAsistenciaRepoObtenerAsignacionContexto($Pdo, $AsignacionId)
        : null;
}

function SgceAsistenciaObtenerAlumnos(PDO $Pdo, int $GrupoId, int $CicloId): array {
    return function_exists('SgceAsistenciaRepoObtenerAlumnos')
        ? SgceAsistenciaRepoObtenerAlumnos($Pdo, $GrupoId, $CicloId)
        : [];
}

function SgceAsistenciaExisteFecha(PDO $Pdo, int $CicloId, int $AsignacionId, string $Fecha): bool {
    return function_exists('SgceAsistenciaRepoExisteFecha')
        ? SgceAsistenciaRepoExisteFecha($Pdo, $CicloId, $AsignacionId, $Fecha)
        : false;
}

function SgceAsistenciaGuardarPase(PDO $Pdo, int $CicloId, int $AsignacionId, string $Fecha, array $Alumnos, array $Estados): void {
    $Momento = $Fecha . ' ' . date('H:i:s');
    $Pase = [];
    foreach ($Alumnos as $Alumno) {
        $AlumnoId = (int)$Alumno['Id'];
        if (!array_key_exists($AlumnoId, $Estados)) {
            throw new RuntimeException(
                'El formulario llegó incompleto: falta el estado del alumno ID ' .
                $AlumnoId . '. Recarga la página e intenta de nuevo.'
            );
        }
        $Pase[$AlumnoId] = SgceAsistenciaEstadoSeguro($Estados[$AlumnoId] ?? 'A');
    }
    if ($Pdo->inTransaction()) {
        $Bloqueo = $Pdo->prepare('SELECT Id FROM Asignaciones WHERE Id = ? AND CicloId = ? AND Activo = 1 FOR UPDATE');
        $Bloqueo->execute([$AsignacionId, $CicloId]);
        if (!$Bloqueo->fetchColumn()) { throw new RuntimeException('La asignación dejó de estar disponible.'); }
    }
    $StmtExistentes = $Pdo->prepare('SELECT AlumnoId FROM Asistencias WHERE CicloId = ? AND AsignacionId = ? AND FechaDia = ?');
    $StmtExistentes->execute([$CicloId, $AsignacionId, $Fecha]);
    $Registrados = array_fill_keys($StmtExistentes->fetchAll(PDO::FETCH_COLUMN), true);
    foreach (array_chunk(array_intersect_key($Pase, $Registrados), 250, true) as $Lote) {
        $Casos = implode(' ', array_fill(0, count($Lote), 'WHEN ? THEN ?'));
        $Ids = array_keys($Lote);
        $Marcadores = implode(',', array_fill(0, count($Lote), '?'));
        $Parametros = [];
        foreach ($Lote as $AlumnoId => $Estado) { array_push($Parametros, $AlumnoId, $Estado); }
        $Stmt = $Pdo->prepare("UPDATE Asistencias
            SET Estado = CASE AlumnoId {$Casos} ELSE Estado END, Fecha = ?
            WHERE CicloId = ? AND AsignacionId = ? AND FechaDia = ? AND AlumnoId IN ({$Marcadores})");
        $Stmt->execute(array_merge($Parametros, [$Momento, $CicloId, $AsignacionId, $Fecha], $Ids));
    }
    foreach (array_chunk(array_diff_key($Pase, $Registrados), 250, true) as $Lote) {
        $Valores = implode(',', array_fill(0, count($Lote), '(?,?,?,?,?)'));
        $Parametros = [];
        foreach ($Lote as $AlumnoId => $Estado) {
            array_push($Parametros, $CicloId, $AsignacionId, $AlumnoId, $Momento, $Estado);
        }
        $Stmt = $Pdo->prepare("INSERT INTO Asistencias (CicloId, AsignacionId, AlumnoId, Fecha, Estado) VALUES {$Valores}");
        $Stmt->execute($Parametros);
    }
    $StmtLimpiarDuplicados = $Pdo->prepare("\n        DELETE AsiDuplicada\n        FROM Asistencias AsiDuplicada\n        INNER JOIN Asistencias AsiBase\n            ON AsiBase.CicloId = AsiDuplicada.CicloId\n            AND AsiBase.AsignacionId = AsiDuplicada.AsignacionId\n            AND AsiBase.AlumnoId = AsiDuplicada.AlumnoId\n            AND AsiBase.FechaDia = AsiDuplicada.FechaDia\n            AND AsiBase.Id < AsiDuplicada.Id\n        WHERE AsiDuplicada.CicloId = ?\n        AND AsiDuplicada.AsignacionId = ?\n        AND AsiDuplicada.FechaDia = ?\n    ");
    $StmtLimpiarDuplicados->execute([$CicloId, $AsignacionId, $Fecha]);
}

function SgceAsistenciaEstadosRegistrados(PDO $Pdo, int $CicloId, int $AsignacionId, string $Fecha): array {
    return function_exists('SgceAsistenciaRepoEstadosRegistrados')
        ? SgceAsistenciaRepoEstadosRegistrados($Pdo, $CicloId, $AsignacionId, $Fecha)
        : [];
}

function SgceAsistenciaResumenAlumnos(array $Alumnos, array $EstadosRegistrados): array {
    $Resumen = ['A' => 0, 'F' => 0, 'R' => 0, 'J' => 0];
    foreach ($Alumnos as $Alumno) {
        $Estado = $EstadosRegistrados[(int)$Alumno['Id']] ?? 'A';
        if (!array_key_exists($Estado, $Resumen)) { $Estado = 'A'; }
        $Resumen[$Estado]++;
    }
    return $Resumen;
}
