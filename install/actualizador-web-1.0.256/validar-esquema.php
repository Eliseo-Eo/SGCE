<?php
declare(strict_types=1);

if (!defined('SGCE_WEB_256')) {
    http_response_code(404);
    exit;
}

function SgceVerificarEsquemaOrigen(PDO $Pdo): void
{
    $Tablas = $Pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'InnoDB'")->fetchAll(PDO::FETCH_COLUMN);
    $Requeridas = [
        'AlumnoInscripciones', 'Alumnos', 'AsignacionDocenteHistorial', 'Asignaciones',
        'Asistencias', 'AsistenciasArchivo', 'Avisos', 'BitacoraMovimientos',
        'BitacoraMovimientosArchivo', 'Calificaciones', 'CiclosEscolares', 'ConductaRegistros',
        'ConfiguracionSistema', 'ConfiguracionesAcademicas', 'CumplimientoCalificaciones',
        'EtapasAcademicas', 'Grupos', 'IntentosSeguridad', 'KardexAlumno', 'KardexDetalle',
        'MateriasCatalogo', 'MateriasGrupo', 'MetricasSistema', 'MigracionesCiclo',
        'OfertasEducativas', 'PeriodosEvaluacion', 'Planeaciones', 'PlaneacionesProrrogas',
        'PlaneacionesVentanas', 'PlaneacionesVersiones', 'ProgramasEducativos', 'Usuarios',
        'UsuariosActividadDiaria', 'UsuariosSesionesActividad', 'UsuariosTokensSeguridad',
    ];
    $Faltantes = array_diff($Requeridas, $Tablas);
    if ($Faltantes) {
        throw new RuntimeException('Faltan tablas InnoDB requeridas: ' . implode(', ', $Faltantes) . '.');
    }

    $ConsultaIndice = $Pdo->query("SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE,
        GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS Columnas
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND INDEX_TYPE = 'BTREE'
          AND TABLE_NAME IN ('AlumnoInscripciones', 'Asistencias', 'AsistenciasArchivo', 'Calificaciones', 'ConductaRegistros', 'ConfiguracionSistema')
        GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
        HAVING SUM(SUB_PART IS NOT NULL OR COLUMN_NAME IS NULL) = 0");
    $Indices = [];
    foreach ($ConsultaIndice->fetchAll(PDO::FETCH_ASSOC) as $Indice) {
        $Indices[$Indice['TABLE_NAME']][$Indice['INDEX_NAME']] = [(int)$Indice['NON_UNIQUE'], $Indice['Columnas']];
    }

    // Inicio usa FORCE INDEX en la lectura de asistencia vigente.
    $IndiceReporte = $Indices['Asistencias']['idx_asistencias_rango_reporte'][1] ?? null;
    if ($IndiceReporte !== 'CicloId,FechaDia,AsignacionId,Estado,AlumnoId') {
        throw new RuntimeException('Asistencias requiere idx_asistencias_rango_reporte con el orden de columnas oficial.');
    }
    $Pdo->query('EXPLAIN SELECT AlumnoId FROM Asistencias FORCE INDEX (idx_asistencias_rango_reporte)
        WHERE CicloId = 0 AND FechaDia IS NULL')->closeCursor();

    $Unicos = [
        'ConfiguracionSistema' => 'Clave',
        'AlumnoInscripciones' => 'AlumnoId,CicloId',
        'Calificaciones' => 'AlumnoId,AsignacionId,PeriodoId',
        'Asistencias' => 'CicloId,AsignacionId,AlumnoId,FechaDia',
        'AsistenciasArchivo' => 'CicloId,AsignacionId,AlumnoId,FechaDia',
    ];
    foreach ($Unicos as $Tabla => $Columnas) {
        if (!in_array([0, $Columnas], $Indices[$Tabla] ?? [], true)) {
            throw new RuntimeException("Falta un índice único de {$Tabla} para ({$Columnas}).");
        }
    }

    $HistorialConducta = 'AlumnoId,CicloId,FechaIncidente,Id';
    $IndicesConducta = array_column($Indices['ConductaRegistros'] ?? [], 1);
    $TieneHistorial = array_filter($IndicesConducta, static fn(string $Columnas): bool =>
        $Columnas === $HistorialConducta || str_starts_with($Columnas, $HistorialConducta . ','));
    if (!$TieneHistorial) {
        throw new RuntimeException('Falta el índice cronológico por alumno y ciclo de ConductaRegistros.');
    }

    $Fechas = $Pdo->query("SELECT TABLE_NAME, DATA_TYPE, GENERATION_EXPRESSION
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'FechaDia'
          AND TABLE_NAME IN ('Asistencias', 'AsistenciasArchivo')")->fetchAll(PDO::FETCH_ASSOC);
    if (count($Fechas) !== 2) {
        throw new RuntimeException('Falta FechaDia en las tablas de asistencia.');
    }
    foreach ($Fechas as $Fecha) {
        $Expresion = preg_replace('/[\s`\x22]/', '', strtolower((string)$Fecha['GENERATION_EXPRESSION']));
        if ($Fecha['DATA_TYPE'] !== 'date' || !in_array($Expresion, ['date(fecha)', 'cast(fechaasdate)'], true)) {
            throw new RuntimeException($Fecha['TABLE_NAME'] . ' requiere FechaDia derivada de la fecha registrada.');
        }
    }
}

