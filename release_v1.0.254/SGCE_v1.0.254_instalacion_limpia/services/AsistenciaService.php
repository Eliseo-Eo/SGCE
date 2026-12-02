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
    if (!$Pdo->inTransaction()) { throw new LogicException('La captura debe guardarse dentro de una transacción autorizada.'); }
    $Momento = $Fecha . ' ' . date('H:i:s');
    $Pase = [];
    foreach ($Alumnos as $Alumno) {
        $AlumnoId = (int)$Alumno['Id'];
        $Estado = $Estados[$AlumnoId] ?? null;
        if (!is_string($Estado) || !in_array($Estado, SgceAsistenciaEstadosPermitidos(), true)) {
            throw new InvalidArgumentException('El formulario llegó incompleto o contiene un estado de asistencia inválido.');
        }
        $Pase[$AlumnoId] = $Estado;
    }
    if (count($Pase) !== count($Estados)) {
        throw new InvalidArgumentException('El pase contiene alumnos ajenos a la captura.');
    }
    $Capturas = SgceAsistenciaRepoCapturasDia($Pdo, $CicloId, $AsignacionId, $Fecha);
    $Actualizar = [];
    $Insertar = [];
    foreach ($Pase as $AlumnoId => $Estado) {
        $Fila = $Capturas[$AlumnoId] ?? null;
        if ($Fila !== null && $Fila['Estado'] === $Estado) { continue; }
        if ($Fila !== null && (int)$Fila['Vigente'] === 1) {
            $Actualizar[$AlumnoId] = $Estado;
        } else {
            $Insertar[$AlumnoId] = $Estado;
        }
    }
    foreach (array_chunk($Actualizar, 250, true) as $Lote) {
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
    foreach (array_chunk($Insertar, 250, true) as $Lote) {
        $Valores = implode(',', array_fill(0, count($Lote), '(?,?,?,?,?)'));
        $Parametros = [];
        foreach ($Lote as $AlumnoId => $Estado) {
            array_push($Parametros, $CicloId, $AsignacionId, $AlumnoId, $Momento, $Estado);
        }
        $Stmt = $Pdo->prepare("INSERT INTO Asistencias (CicloId, AsignacionId, AlumnoId, Fecha, Estado) VALUES {$Valores}");
        $Stmt->execute($Parametros);
    }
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
