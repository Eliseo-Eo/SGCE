<?php
declare(strict_types=1);

if (!defined('SGCE_ACTUALIZADOR_WEB')) {
    http_response_code(404);
    exit;
}

/** Comprueba el mismo esquema que el migrador CLI de SGCE 1.0.253. */
function SgceWebVerificarEsquema(PDO $Pdo): string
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
        throw new RuntimeException('Faltan tablas InnoDB del esquema de origen: ' . implode(', ', $Faltantes) . '.');
    }
    $Origen = $Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'VersionSistema'")->fetchColumn();
    if (!in_array($Origen, ['1.0.251', '1.0.252', '1.0.253'], true)) {
        throw new RuntimeException('La versión de origen debe ser 1.0.251 o 1.0.252. Se admite reintentar sobre 1.0.253.');
    }

    // Inicio depende de este índice, que forma parte del esquema oficial de 1.0.251.
    $IndiceAsistencia = $Pdo->query("SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX)
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Asistencias'
            AND INDEX_NAME = 'idx_asistencias_rango_reporte' AND INDEX_TYPE = 'BTREE'")->fetchColumn();
    if ($IndiceAsistencia !== 'CicloId,FechaDia,AsignacionId,Estado,AlumnoId') {
        throw new RuntimeException('El esquema de Asistencias no tiene el índice de reportes de SGCE 1.0.251.');
    }
    $Pdo->query('SELECT AlumnoId,CicloId,FechaIncidente,Id FROM ConductaRegistros LIMIT 0')->closeCursor();
    $Indice = $Pdo->query("SELECT INDEX_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ConductaRegistros' AND INDEX_TYPE = 'BTREE'
        GROUP BY INDEX_NAME
        HAVING SUBSTRING_INDEX(GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX), ',', 4) = 'AlumnoId,CicloId,FechaIncidente,Id'
        LIMIT 1")->fetchColumn();
    if ($Indice === false) {
        throw new RuntimeException('Falta el índice de Conducta del esquema oficial de SGCE 1.0.251.');
    }
    return $Origen;
}

/** Se ejecuta bajo el bloqueo de actualización, después de verificar los archivos. */
function SgceWebRegistrarVersion(PDO $Pdo, string $Origen): void
{
    if (!in_array($Origen, ['1.0.251', '1.0.252', '1.0.253'], true)) {
        throw new RuntimeException('La versión de origen no es compatible con esta actualización.');
    }

    if ($Origen !== '1.0.253') {
        $Actualizar = $Pdo->prepare("UPDATE ConfiguracionSistema SET Valor = ? WHERE Clave = 'VersionSistema' AND Valor = ?");
        $Actualizar->execute(['1.0.253', $Origen]);
        if ($Actualizar->rowCount() !== 1) {
            throw new RuntimeException('La versión de la base cambió durante la actualización.');
        }
    }
}
