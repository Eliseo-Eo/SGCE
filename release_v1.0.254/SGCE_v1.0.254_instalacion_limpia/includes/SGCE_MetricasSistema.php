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

function SgceMetricasCpuPorcentaje(): ?float {
    $A = SgceMetricasCpuLectura();
    if (!$A) { return null; }
    usleep(100000);
    $B = SgceMetricasCpuLectura();
    if (!$B) { return null; }
    $DeltaTotal = $B['Total'] - $A['Total'];
    $DeltaInactivo = $B['Inactivo'] - $A['Inactivo'];
    if ($DeltaTotal <= 0) { return null; }
    return round(max(0, min(100, (($DeltaTotal - $DeltaInactivo) / $DeltaTotal) * 100)), 2);
}

function SgceMetricasMemoria(): array {
    $Datos = [];
    foreach (@file('/proc/meminfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $Linea) {
        if (preg_match('/^([A-Za-z_]+):\s+(\d+)\s+kB$/', $Linea, $M)) { $Datos[$M[1]] = (int)$M[2] * 1024; }
    }
    $Total = (int)($Datos['MemTotal'] ?? 0);
    $Disponible = (int)($Datos['MemAvailable'] ?? ($Datos['MemFree'] ?? 0));
    return ['Total'=>$Total,'Usada'=>max(0,$Total-$Disponible)];
}

function SgceMetricasInfraestructura(PDO $Pdo): array {
    $Nucleos = null;
    $CpuInfo = @file('/proc/cpuinfo', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($CpuInfo) { $Nucleos = count(array_filter($CpuInfo, static fn($L) => preg_match('/^processor\s*:/', (string)$L) === 1)); }
    $Uptime = null;
    $RawUptime = @file_get_contents('/proc/uptime');
    if (is_string($RawUptime) && preg_match('/^([0-9.]+)/', $RawUptime, $M)) { $Uptime = (int)$M[1]; }
    $MaxConexiones = null;
    try { $Fila=$Pdo->query("SHOW VARIABLES LIKE 'max_connections'")->fetch(PDO::FETCH_NUM); $MaxConexiones=isset($Fila[1])?(int)$Fila[1]:null; } catch (Throwable $E) {}
    return ['NucleosLogicos'=>$Nucleos?:null,'UptimeSegundos'=>$Uptime,'PhpVersion'=>PHP_VERSION,'DbMaxConexiones'=>$MaxConexiones];
}

function SgceMetricasCapturar(PDO $Pdo): array {
    if (!SgceDbTablaExiste($Pdo, 'MetricasSistema')) { throw new RuntimeException('Falta la tabla MetricasSistema. Verifica que la instalación de SGCE esté completa.'); }
    $Conteos = SgceActividadConteosActuales($Pdo);
    $Cpu = SgceMetricasCpuPorcentaje();
    $Carga = function_exists('sys_getloadavg') ? (sys_getloadavg() ?: [null,null,null]) : [null,null,null];
    $Memoria = SgceMetricasMemoria();
    $RutaDisco = defined('SGCE_STORAGE_DIR') ? SGCE_STORAGE_DIR : dirname(__DIR__) . '/storage';
    $DiscoTotal = @disk_total_space($RutaDisco);
    $DiscoLibre = @disk_free_space($RutaDisco);
    $ConexionesDb = null;
    try {
        $FilaDb = $Pdo->query("SHOW GLOBAL STATUS LIKE 'Threads_connected'")->fetch(PDO::FETCH_NUM);
        $ConexionesDb = isset($FilaDb[1]) ? (int)$FilaDb[1] : null;
    } catch (Throwable $E) {}

    $Resultado = [
        'UsuariosEnLinea'=>(int)$Conteos['EnLinea'], 'UsuariosInactivos'=>(int)$Conteos['Inactivos'],
        'CpuPorcentaje'=>$Cpu, 'Carga1'=>$Carga[0] ?? null, 'Carga5'=>$Carga[1] ?? null, 'Carga15'=>$Carga[2] ?? null,
        'MemoriaTotalBytes'=>(int)$Memoria['Total'], 'MemoriaUsadaBytes'=>(int)$Memoria['Usada'],
        'DiscoTotalBytes'=>$DiscoTotal === false ? null : (int)$DiscoTotal,
        'DiscoUsadoBytes'=>($DiscoTotal === false || $DiscoLibre === false) ? null : max(0,(int)$DiscoTotal-(int)$DiscoLibre),
        'ConexionesDb'=>$ConexionesDb,
    ];
    $Stmt = $Pdo->prepare('INSERT INTO MetricasSistema (FechaRegistro,UsuariosEnLinea,UsuariosInactivos,CpuPorcentaje,Carga1,Carga5,Carga15,MemoriaTotalBytes,MemoriaUsadaBytes,DiscoTotalBytes,DiscoUsadoBytes,ConexionesDb) VALUES (NOW(),?,?,?,?,?,?,?,?,?,?,?)');
    $Stmt->execute([$Resultado['UsuariosEnLinea'],$Resultado['UsuariosInactivos'],$Resultado['CpuPorcentaje'],$Resultado['Carga1'],$Resultado['Carga5'],$Resultado['Carga15'],$Resultado['MemoriaTotalBytes'],$Resultado['MemoriaUsadaBytes'],$Resultado['DiscoTotalBytes'],$Resultado['DiscoUsadoBytes'],$Resultado['ConexionesDb']]);
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $Retencion = max(7,min(365,(int)($Cfg['MetricasRetencionDias'] ?? 90)));
    $Limpiar = $Pdo->prepare('DELETE FROM MetricasSistema WHERE FechaRegistro < DATE_SUB(NOW(), INTERVAL ? DAY)');
    $Limpiar->bindValue(1,$Retencion,PDO::PARAM_INT);
    $Limpiar->execute();
    $Resultado['Depuradas'] = (int)$Limpiar->rowCount();
    return $Resultado;
}
