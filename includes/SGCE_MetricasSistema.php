<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceMetricasCpuLectura(): ?array {
    $Lineas = @file('/proc/stat', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$Lineas || !isset($Lineas[0])) { return null; }
    $Partes = preg_split('/\s+/', trim((string)$Lineas[0]));
    if (!$Partes || array_shift($Partes) !== 'cpu') { return null; }
    // guest and guest_nice are already included in user and nice.
    $Valores = array_map('intval', array_slice($Partes, 0, 8));
    $Total = array_sum($Valores);
    $Inactivo = (int)($Valores[3] ?? 0) + (int)($Valores[4] ?? 0);
    return ['Total'=>$Total,'Inactivo'=>$Inactivo];
}

function SgceMetricasCpuPorcentaje(?array $Anterior, ?array $Actual, ?int $Lapso): ?float {
    if (!$Anterior || !$Actual || $Lapso === null || $Lapso <= 0 || $Lapso > 600) { return null; }
    $DeltaTotal = $Actual['Total'] - $Anterior['Total'];
    $DeltaInactivo = $Actual['Inactivo'] - $Anterior['Inactivo'];
    if ($DeltaTotal <= 0 || $DeltaInactivo < 0 || $DeltaInactivo > $DeltaTotal) { return null; }
    return round(100 * ($DeltaTotal - $DeltaInactivo) / $DeltaTotal, 2);
}

function SgceMetricasMetadatosCron(PDO $Pdo): array {
    $Valor = $Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'MetricasUltimaMuestraJson'")->fetchColumn();
    $Datos = json_decode((string)$Valor, true);
    return is_array($Datos) ? $Datos : [];
}

function SgceMetricasMemoria(): array {
    $Datos = [];
    foreach (@file('/proc/meminfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $Linea) {
        if (preg_match('/^([A-Za-z_]+):\s+(\d+)\s+kB$/', $Linea, $M)) { $Datos[$M[1]] = (int)$M[2] * 1024; }
    }
    $Total = (int)($Datos['MemTotal'] ?? 0);
    $Disponible = (int)($Datos['MemAvailable'] ?? ($Datos['MemFree'] ?? 0));
    return [
        'Total'=>$Total, 'Usada'=>max(0, $Total-$Disponible),
        'SwapTotal'=>$Datos['SwapTotal'] ?? null,
        'SwapUsada'=>isset($Datos['SwapTotal'], $Datos['SwapFree']) ? max(0, $Datos['SwapTotal']-$Datos['SwapFree']) : null,
    ];
}

function SgceMetricasInfraestructura(PDO $Pdo): array {
    $Nucleos = null;
    $CpuInfo = @file('/proc/cpuinfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($CpuInfo) { $Nucleos = count(array_filter($CpuInfo, static fn($L) => preg_match('/^processor\s*:/', (string)$L) === 1)); }
    $Uptime = null;
    $RawUptime = @file_get_contents('/proc/uptime');
    if (is_string($RawUptime) && preg_match('/^([0-9.]+)/', $RawUptime, $M)) { $Uptime = (int)$M[1]; }
    $Db = [];
    try { $Db = $Pdo->query('SELECT @@max_connections AS Limite, VERSION() AS Motor')->fetch(PDO::FETCH_ASSOC) ?: []; }
    catch (PDOException $Error) {}
    return [
        'NucleosLogicos'=>$Nucleos ?: null, 'UptimeSegundos'=>$Uptime, 'PhpVersion'=>PHP_VERSION,
        'Sistema'=>PHP_OS_FAMILY, 'DbMaxConexiones'=>isset($Db['Limite']) ? (int)$Db['Limite'] : null,
        'DbVersion'=>$Db['Motor'] ?? null,
    ];
}

function SgceMetricasCapturar(PDO $Pdo): array {
    if (!SgceDbTablaExiste($Pdo, 'MetricasSistema')) { throw new RuntimeException('Falta la tabla MetricasSistema. Verifica que la instalación de SGCE esté completa.'); }
    $Conteos = SgceActividadConteosActuales($Pdo);
    $Anterior = SgceMetricasMetadatosCron($Pdo);
    $Infraestructura = SgceMetricasInfraestructura($Pdo);
    $ContadoresCpu = SgceMetricasCpuLectura();
    $BootId = @file_get_contents('/proc/sys/kernel/random/boot_id');
    // Un reinicio invalida los contadores acumulados de /proc/stat.
    $LapsoCpu = is_string($BootId) && trim($BootId) !== ''
        && hash('sha256', trim($BootId)) === ($Anterior['Arranque'] ?? null)
        && isset($Infraestructura['UptimeSegundos'], $Anterior['UptimeSegundos'])
        ? $Infraestructura['UptimeSegundos'] - (int)$Anterior['UptimeSegundos'] : null;
    $Cpu = SgceMetricasCpuPorcentaje($Anterior['ContadoresCpu'] ?? null, $ContadoresCpu, $LapsoCpu);
    $Carga = function_exists('sys_getloadavg') ? (sys_getloadavg() ?: [null,null,null]) : [null,null,null];
    $Memoria = SgceMetricasMemoria();
    $RutaDisco = defined('SGCE_STORAGE_DIR') ? SGCE_STORAGE_DIR : dirname(__DIR__) . '/storage';
    $DiscoTotal = @disk_total_space($RutaDisco);
    $DiscoLibre = @disk_free_space($RutaDisco);
    $EstadoDb = [];
    try {
        $EstadoDb = $Pdo->query("SHOW GLOBAL STATUS WHERE Variable_name IN ('Threads_connected', 'Threads_running')")->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException $Error) {}
    $ConexionesDb = isset($EstadoDb['Threads_connected']) ? (int)$EstadoDb['Threads_connected'] : null;

    $Resultado = [
        'UsuariosEnLinea'=>(int)$Conteos['EnLinea'], 'UsuariosInactivos'=>(int)$Conteos['Inactivos'],
        'CpuPorcentaje'=>$Cpu, 'Carga1'=>$Carga[0] ?? null, 'Carga5'=>$Carga[1] ?? null, 'Carga15'=>$Carga[2] ?? null,
        'MemoriaTotalBytes'=>(int)$Memoria['Total'], 'MemoriaUsadaBytes'=>(int)$Memoria['Usada'],
        'DiscoTotalBytes'=>$DiscoTotal === false ? null : (int)$DiscoTotal,
        'DiscoUsadoBytes'=>($DiscoTotal === false || $DiscoLibre === false) ? null : max(0,(int)$DiscoTotal-(int)$DiscoLibre),
        'ConexionesDb'=>$ConexionesDb,
    ];
    $Pdo->beginTransaction();
    try {
        $Stmt = $Pdo->prepare('INSERT INTO MetricasSistema (FechaRegistro,UsuariosEnLinea,UsuariosInactivos,CpuPorcentaje,Carga1,Carga5,Carga15,MemoriaTotalBytes,MemoriaUsadaBytes,DiscoTotalBytes,DiscoUsadoBytes,ConexionesDb) VALUES (NOW(),?,?,?,?,?,?,?,?,?,?,?)');
        $Stmt->execute([$Resultado['UsuariosEnLinea'],$Resultado['UsuariosInactivos'],$Resultado['CpuPorcentaje'],$Resultado['Carga1'],$Resultado['Carga5'],$Resultado['Carga15'],$Resultado['MemoriaTotalBytes'],$Resultado['MemoriaUsadaBytes'],$Resultado['DiscoTotalBytes'],$Resultado['DiscoUsadoBytes'],$Resultado['ConexionesDb']]);
        $Metadatos = $Infraestructura + [
            'MuestraId'=>$Pdo->lastInsertId(),
            'Arranque'=>is_string($BootId) ? hash('sha256', trim($BootId)) : null,
            'ContadoresCpu'=>$ContadoresCpu, 'LapsoCpuSegundos'=>$Cpu !== null ? $LapsoCpu : null,
            'SwapTotalBytes'=>$Memoria['SwapTotal'], 'SwapUsadaBytes'=>$Memoria['SwapUsada'],
            'DbHilosActivos'=>isset($EstadoDb['Threads_running']) ? (int)$EstadoDb['Threads_running'] : null,
        ];
        $Guardar = $Pdo->prepare("INSERT INTO ConfiguracionSistema (Clave, Valor) VALUES ('MetricasUltimaMuestraJson', ?)
            ON DUPLICATE KEY UPDATE Valor = ?, FechaActualizacion = CURRENT_TIMESTAMP");
        $Json = json_encode($Metadatos, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $Guardar->execute([$Json, $Json]);
        $Pdo->commit();
    } catch (Throwable $Error) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $Error;
    }
    $Resultado['Infraestructura'] = $Infraestructura;
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $Retencion = max(7,min(365,(int)($Cfg['MetricasRetencionDias'] ?? 90)));
    $Limpiar = $Pdo->prepare('DELETE FROM MetricasSistema WHERE FechaRegistro < DATE_SUB(NOW(), INTERVAL ? DAY)');
    $Limpiar->bindValue(1,$Retencion,PDO::PARAM_INT);
    $Limpiar->execute();
    $Resultado['Depuradas'] = (int)$Limpiar->rowCount();
    return $Resultado;
}
