<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__) . '/src/Foundation/Version.php';

use Sgce\Foundation\Version;

const SGCE_254_ORIGEN = '1.0.253';
const SGCE_254_DESTINO = '1.0.254';

function Sgce254Conexion(): PDO
{
    $Ruta = trim((string)getenv('SGCE_CONFIG_FILE'));
    if ($Ruta === '' || !is_file($Ruta) || !is_readable($Ruta)) {
        throw new RuntimeException('Define SGCE_CONFIG_FILE con el archivo privado de la base que deseas actualizar.');
    }
    $Config = require $Ruta;
    if (!is_array($Config)) {
        throw new RuntimeException('El archivo privado debe devolver un arreglo de conexión.');
    }
    $Base = $Config['database'] ?? null;
    $Usuario = $Config['username'] ?? null;
    $Clave = $Config['password'] ?? null;
    $Socket = $Config['unix_socket'] ?? '';
    $Host = $Config['host'] ?? 'localhost';
    $Puerto = filter_var($Config['port'] ?? 3306, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if (!is_string($Base) || $Base === '' || str_contains($Base, ';')
        || !is_string($Usuario) || $Usuario === '' || !is_string($Clave)
        || !is_string($Socket) || str_contains($Socket, ';')
        || ($Socket === '' && (!is_string($Host) || $Host === '' || str_contains($Host, ';') || $Puerto === false))) {
        throw new RuntimeException('La configuración de la base es incompleta o inválida.');
    }

    $Servidor = $Socket !== '' ? "unix_socket={$Socket}" : "host={$Host};port={$Puerto}";
    return new PDO("mysql:{$Servidor};dbname={$Base};charset=utf8mb4", $Usuario, $Clave, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);
}

function Sgce254VerificarEsquema(PDO $Pdo): void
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

function Sgce254Ejecutar(string $Accion): void
{
    $ArchivoVersion = dirname(__DIR__) . '/VERSION.txt';
    if (Version::current() !== SGCE_254_DESTINO || !is_readable($ArchivoVersion)
        || trim((string)file_get_contents($ArchivoVersion)) !== SGCE_254_DESTINO) {
        throw new RuntimeException('Ejecuta el asistente CLI desde el árbol completo de SGCE ' . SGCE_254_DESTINO . '.');
    }

    $Pdo = Sgce254Conexion();
    $Pdo->exec('SET SESSION lock_wait_timeout = 5');
    $Pdo->exec('SET SESSION innodb_lock_wait_timeout = 5');
    $Base = $Pdo->query('SELECT DATABASE()')->fetchColumn();
    $NombreBloqueo = 'sgce:actualizacion:' . substr(hash('sha256', strtolower((string)$Base)), 0, 40);
    $Bloqueo = $Pdo->prepare('SELECT GET_LOCK(?, 0)');
    $Bloqueo->execute([$NombreBloqueo]);
    if ((int)$Bloqueo->fetchColumn() !== 1) {
        throw new RuntimeException('Ya se está ejecutando una actualización para esta base.');
    }

    Sgce254VerificarEsquema($Pdo);

    $Registrada = $Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'VersionSistema'")->fetchColumn();
    if (!in_array($Registrada, [SGCE_254_ORIGEN, SGCE_254_DESTINO], true)) {
        throw new RuntimeException('La base debe registrar la versión 1.0.253 o 1.0.254.');
    }
    if ($Accion === '--verificar') {
        echo "Preverificación correcta. Base en {$Registrada}. El parche no requiere cambios de esquema.\n";
        return;
    }

    $Objetivo = $Accion === '--revertir' ? SGCE_254_ORIGEN : SGCE_254_DESTINO;
    if ($Registrada === $Objetivo) {
        echo "La base ya registra SGCE {$Objetivo}. No se modificó.\n";
        return;
    }
    $Actualizar = $Pdo->prepare("UPDATE ConfiguracionSistema SET Valor = ? WHERE Clave = 'VersionSistema' AND Valor = ?");
    $Actualizar->execute([$Objetivo, $Registrada]);
    if ($Actualizar->rowCount() !== 1) {
        throw new RuntimeException('La versión de la base cambió durante la operación.');
    }
    echo "La base registra SGCE {$Objetivo}. No se modificó el esquema.\n";
}

try {
    $Accion = $argv[1] ?? '';
    if ($argc > 2 || !in_array($Accion, ['', '--verificar', '--revertir'], true)) {
        throw new RuntimeException('Uso: php install/actualizar-1.0.254.php [--verificar|--revertir]');
    }
    Sgce254Ejecutar($Accion);
} catch (PDOException $Error) {
    fwrite(STDERR, 'Falló la verificación o actualización de la base. SQLSTATE: ' . $Error->getCode() . PHP_EOL);
    exit(1);
} catch (RuntimeException $Error) {
    fwrite(STDERR, $Error->getMessage() . PHP_EOL);
    exit(1);
}
