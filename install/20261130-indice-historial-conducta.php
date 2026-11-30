<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$Config = require dirname(__DIR__) . '/config/database.php';
try {
    $Pdo = new PDO(
        'mysql:host=' . $Config['host'] . ';dbname=' . $Config['database'] . ';charset=utf8mb4',
        $Config['username'],
        $Config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $Pdo->exec('SET SESSION lock_wait_timeout = 5');
    $TieneIndice = $Pdo->query("SELECT INDEX_NAME FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ConductaRegistros'
        GROUP BY INDEX_NAME
        HAVING SUBSTRING_INDEX(GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX), ',', 4) = 'AlumnoId,CicloId,FechaIncidente,Id'
        LIMIT 1")->fetchColumn();
    if ($TieneIndice !== false) {
        echo "El índice para el historial de conducta ya está disponible.\n";
        exit;
    }
    $Pdo->exec("ALTER TABLE ConductaRegistros
        ADD INDEX idx_conducta_historial_incidente (AlumnoId, CicloId, FechaIncidente, Id),
        ALGORITHM=INPLACE, LOCK=NONE");
    echo "Índice para el historial de conducta creado.\n";
} catch (PDOException $Error) {
    fwrite(STDERR, 'No se pudo aplicar el índice de conducta. SQLSTATE: ' . $Error->getCode() . PHP_EOL);
    exit(1);
}
