<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__) . '/src/Foundation/Version.php';

use Sgce\Foundation\Version;

$Destino = '1.0.251';
try {
    if (Version::current() !== $Destino || trim((string)file_get_contents(dirname(__DIR__) . '/VERSION.txt')) !== $Destino) {
        throw new RuntimeException('Los archivos del paquete deben corresponder a SGCE ' . $Destino . '.');
    }

    $Config = require dirname(__DIR__) . '/config/database.php';
    $Pdo = new PDO(
        'mysql:host=' . $Config['host'] . ';dbname=' . $Config['database'] . ';charset=utf8mb4',
        $Config['username'],
        $Config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $Pdo->exec('SET SESSION lock_wait_timeout = 5');
    $Bloqueo = $Pdo->prepare('SELECT GET_LOCK(?, 0)');
    $Bloqueo->execute(['sgce:actualizacion:' . substr(hash('sha256', strtolower($Config['database'])), 0, 40)]);
    if ((int)$Bloqueo->fetchColumn() !== 1) {
        throw new RuntimeException('Ya se está ejecutando una actualización para esta base.');
    }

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
    if (!in_array($Origen, ['1.0.250', $Destino], true)) {
        throw new RuntimeException('La versión de origen debe ser 1.0.250 o 1.0.251.');
    }

    $Indice = $Pdo->query("SELECT INDEX_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ConductaRegistros' AND INDEX_TYPE = 'BTREE'
        GROUP BY INDEX_NAME
        HAVING SUBSTRING_INDEX(GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX), ',', 4) = 'AlumnoId,CicloId,FechaIncidente,Id'
        LIMIT 1")->fetchColumn();
    if ($Indice === false) {
        $Pdo->exec("ALTER TABLE ConductaRegistros
            ADD INDEX idx_conducta_historial_incidente (AlumnoId, CicloId, FechaIncidente, Id),
            ALGORITHM=INPLACE, LOCK=NONE");
    }

    // MySQL confirma el DDL independientemente. Registrar la versión al final permite reintentar.
    if ($Origen !== $Destino) {
        $Actualizar = $Pdo->prepare("UPDATE ConfiguracionSistema SET Valor = ? WHERE Clave = 'VersionSistema' AND Valor = ?");
        $Actualizar->execute([$Destino, $Origen]);
        if ($Actualizar->rowCount() !== 1) {
            throw new RuntimeException('La versión de la base cambió durante la actualización.');
        }
    }
    echo "Base de datos verificada para SGCE {$Destino}.\n";
} catch (PDOException $Error) {
    fwrite(STDERR, 'Falló la actualización de base de datos. SQLSTATE: ' . $Error->getCode() . PHP_EOL);
    exit(1);
} catch (RuntimeException $Error) {
    fwrite(STDERR, $Error->getMessage() . PHP_EOL);
    exit(1);
}
