<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este diagnóstico solo puede ejecutarse desde CLI.');
}

define('SGCE_APP', true);
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/includes/SGCE_CronEstado.php';
require_once dirname(__DIR__) . '/includes/SGCE_Configuracion.php';
require_once dirname(__DIR__) . '/includes/SGCE_RecordatoriosAcademicos.php';
require_once dirname(__DIR__) . '/includes/SGCE_Archivos.php';

$Root = dirname(__DIR__);
$Checks = [];
$Info = [];

$add = static function (string $Nivel, string $Clave, string $Detalle) use (&$Checks): void {
    $Checks[] = ['nivel' => $Nivel, 'clave' => $Clave, 'detalle' => $Detalle];
};

$bytesIni = static function (string $Valor): int {
    $Valor = trim($Valor);
    if ($Valor === '-1') { return PHP_INT_MAX; }
    if (!preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*([KMGTP]?)(?:B)?$/i', $Valor, $M)) { return (int)$Valor; }
    $Potencias = [''=>0,'K'=>1,'M'=>2,'G'=>3,'T'=>4,'P'=>5];
    $Numero = (float)$M[1];
    $Potencia = $Potencias[strtoupper((string)($M[2] ?? ''))] ?? 0;
    $Bytes = $Numero * (1024 ** $Potencia);
    return $Bytes >= PHP_INT_MAX ? PHP_INT_MAX : (int)round($Bytes);
};

$versionMotor = static function (PDO $Pdo): array {
    $Raw = trim((string)$Pdo->query('SELECT VERSION()')->fetchColumn());
    $Comentario = '';
    try { $Comentario = trim((string)$Pdo->query('SELECT @@version_comment')->fetchColumn()); } catch (Throwable $E) {}
    $EsMaria = stripos($Raw . ' ' . $Comentario, 'mariadb') !== false;
    $Num = preg_match('/(\d+\.\d+\.\d+)/', $Raw, $M) ? $M[1] : '0.0.0';
    $Motor = $EsMaria ? 'MariaDB' : 'MySQL';
    $Min = $EsMaria ? '10.4.0' : '8.0.16';
    return [$Motor, $Raw, $Num, $Min, version_compare($Num, $Min, '>=')];
};

$Version = class_exists('Sgce\\Foundation\\Version') ? \Sgce\Foundation\Version::current() : trim((string)@file_get_contents($Root . '/VERSION.txt'));
$Info['Version SGCE'] = $Version;
$add(version_compare(PHP_VERSION, '8.1.0', '>=') ? 'OK' : 'ERROR', 'PHP', 'PHP ' . PHP_VERSION . ' (mínimo 8.1).');

foreach (['pdo','pdo_mysql','mbstring','zip','simplexml','fileinfo','iconv','json'] as $Ext) {
    $add(extension_loaded($Ext) ? 'OK' : 'ERROR', 'Extensión ' . $Ext, extension_loaded($Ext) ? 'Disponible.' : 'No disponible.');
}

try {
    $Config = require $Root . '/config/database.php';
    if (!is_array($Config)) { throw new RuntimeException('Configuración local inválida.'); }
    date_default_timezone_set((string)($Config['timezone'] ?? 'America/Mexico_City'));
    $Dsn = 'mysql:host=' . (string)$Config['host'] . ';dbname=' . (string)$Config['database'] . ';charset=' . (string)($Config['charset'] ?? 'utf8mb4');
    $Pdo = new PDO($Dsn, (string)$Config['username'], (string)$Config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $add('OK', 'Base de datos', 'Conexión correcta a ' . (string)$Config['database'] . '.');

    $PermisosGlobales = false;
    foreach ($Pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN) as $Permiso) {
        if (preg_match('/^GRANT (?!USAGE ON )[^\r\n]+ ON \*\.\* TO /i', (string)$Permiso)
            || (stripos((string)$Permiso, ' ON *.* TO ') !== false && stripos((string)$Permiso, ' WITH GRANT OPTION') !== false)) {
            $PermisosGlobales = true;
            break;
        }
    }
    $add($PermisosGlobales ? 'WARN' : 'OK', 'Privilegios MySQL directos', $PermisosGlobales
        ? 'La cuenta tiene concesiones globales. Limita la cuenta de la aplicación al esquema de SGCE.'
        : 'Sin concesiones globales directas. Revisa también los roles asignados en el servidor.');

    [$Motor, $Raw, $Num, $Min, $Compatible] = $versionMotor($Pdo);
    $add($Compatible ? 'OK' : 'ERROR', 'Motor BD', $Motor . ' ' . $Raw . ' (mínimo ' . $Min . ').');

    $Tablas = $Pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $Requeridas = [
        'ConfiguracionSistema','Usuarios','UsuariosSesionesActividad','UsuariosActividadDiaria','MetricasSistema','CiclosEscolares','OfertasEducativas','ConfiguracionesAcademicas','ProgramasEducativos','EtapasAcademicas','Grupos','Alumnos','AlumnoInscripciones','MateriasCatalogo','MateriasGrupo','Asignaciones','PeriodosEvaluacion','Calificaciones','CumplimientoCalificaciones','Asistencias','AsistenciasArchivo','ConductaRegistros','AsignacionDocenteHistorial','KardexAlumno','KardexDetalle','MigracionesCiclo','Avisos','Planeaciones','PlaneacionesVentanas','PlaneacionesVersiones','PlaneacionesProrrogas','BitacoraMovimientos','BitacoraMovimientosArchivo','UsuariosTokensSeguridad','IntentosSeguridad'
    ];
    $Faltantes = array_values(array_diff($Requeridas, $Tablas));
    $add(!$Faltantes ? 'OK' : 'ERROR', 'Esquema SQL', !$Faltantes ? count($Tablas) . ' tablas detectadas; esquema base completo.' : 'Faltan: ' . implode(', ', $Faltantes));

    $ConfigSistema = [];
    foreach ($Pdo->query('SELECT Clave, Valor FROM ConfiguracionSistema')->fetchAll() as $Fila) {
        $ConfigSistema[(string)$Fila['Clave']] = (string)$Fila['Valor'];
    }
    $VersionDb = (string)($ConfigSistema['VersionSistema'] ?? '');
    $add($VersionDb === $Version ? 'OK' : 'ERROR', 'Versión BD', 'VersionSistema=' . ($VersionDb !== '' ? $VersionDb : 'sin definir') . ' | código=' . $Version . '.');

    $ActivosCiclo = (int)$Pdo->query('SELECT COUNT(*) FROM CiclosEscolares WHERE Activo=1')->fetchColumn();
    $add($ActivosCiclo === 1 ? 'OK' : 'ERROR', 'Ciclo activo', 'Ciclos activos: ' . $ActivosCiclo . '.');
    $CicloId = (int)($Pdo->query('SELECT Id FROM CiclosEscolares WHERE Activo=1 ORDER BY Id DESC LIMIT 1')->fetchColumn() ?: 0);

    $OfertasActivas = (int)$Pdo->query('SELECT COUNT(*) FROM OfertasEducativas WHERE Activo=1')->fetchColumn();
    $add($OfertasActivas === 1 ? 'OK' : 'ERROR', 'Oferta activa', 'Ofertas activas: ' . $OfertasActivas . '.');
    $OfertaId = (int)($Pdo->query('SELECT Id FROM OfertasEducativas WHERE Activo=1 ORDER BY Id DESC LIMIT 1')->fetchColumn() ?: 0);

    $Admins = (int)$Pdo->query("SELECT COUNT(*) FROM Usuarios WHERE Rol='admin' AND Activo=1")->fetchColumn();
    $add($Admins >= 1 ? 'OK' : 'ERROR', 'Administrador', 'Administradores activos: ' . $Admins . '.');

    $Periodos = 0;
    if ($CicloId > 0 && $OfertaId > 0) {
        $Stmt = $Pdo->prepare('SELECT COUNT(*) FROM PeriodosEvaluacion WHERE CicloId=? AND OfertaId=? AND Activo=1');
        $Stmt->execute([$CicloId, $OfertaId]);
        $Periodos = (int)$Stmt->fetchColumn();
    }
    $add($Periodos >= 1 ? 'OK' : 'ERROR', 'Periodos', 'Periodos activos del ciclo/oferta: ' . $Periodos . '.');

    $ArchivosCron = [
        'Métricas del sistema' => 'cron/metricas_sistema.php',
        'Recordatorios académicos' => 'cron/recordatorios_academicos.php',
        'Respaldo diario' => 'cron/backup_diario.php',
        'Mantenimiento diario' => 'cron/mantenimiento_diario.php',
        'Respaldo semanal' => 'cron/backup_semanal.php',
    ];
    foreach ($ArchivosCron as $NombreCron => $RutaCron) {
        $ExisteCron = is_file($Root . '/' . $RutaCron);
        $add($ExisteCron ? 'OK' : 'ERROR', $NombreCron, $ExisteCron ? 'Archivo disponible: ' . $RutaCron . '.' : 'Falta ' . $RutaCron . '.');
    }
    $CronCatalogo = SgceCronCatalogo();
    $DirRespaldos = rtrim((string)($Config['backup_dir'] ?? $Root . '/storage/backups'), DIRECTORY_SEPARATOR);
    foreach (['backup_diario' => 'Diario', 'backup_semanal' => 'Semanal'] as $Proceso => $Frecuencia) {
        $Def = $CronCatalogo[$Proceso];
        $Estado = SgceCronEstadoLeerValor($ConfigSistema[$Def['Clave']] ?? null);
        $Fin = strtotime((string)($Estado['Fin'] ?? ''));
        $Reciente = ($Estado['Estado'] ?? '') === 'CORRECTO' && $Fin !== false && $Fin >= time() - $Def['MaxSegundos'];
        $UltimoArchivo = 0;
        foreach (glob($DirRespaldos . '/AutoBackup_' . $Frecuencia . '_*.sql') ?: [] as $Archivo) {
            if (is_file($Archivo) && is_readable($Archivo) && filesize($Archivo) > 0) {
                $UltimoArchivo = max($UltimoArchivo, (int)filemtime($Archivo));
            }
        }
        $ArchivoReciente = $UltimoArchivo >= time() - $Def['MaxSegundos'];
        $add($Reciente && $ArchivoReciente ? 'OK' : 'WARN', 'Ejecución de respaldo ' . strtolower($Frecuencia),
            $Reciente && $ArchivoReciente ? 'Ejecución correcta y SQL reciente en el directorio configurado.'
                : 'Falta una ejecución correcta reciente o su archivo SQL. Revisa el cron y el almacenamiento.');
    }

    $DirPlaneaciones = (string)($Config['planeaciones_dir'] ?? $Root . '/storage/planeaciones');
    $Adjuntos = $Pdo->query('SELECT ArchivoGuardado FROM Planeaciones UNION SELECT ArchivoGuardado FROM PlaneacionesVersiones');
    if (is_dir($DirPlaneaciones) && !defined('SGCE_PLANEACIONES_DIR')) {
        define('SGCE_PLANEACIONES_DIR', $DirPlaneaciones);
    }
    $TotalAdjuntos = 0;
    $AdjuntosFaltantes = 0;
    while (($Referencia = $Adjuntos->fetchColumn()) !== false) {
        $TotalAdjuntos++;
        $RutaAdjunto = is_dir($DirPlaneaciones) ? SgceResolverRutaPlaneacion((string)$Referencia) : null;
        if ($RutaAdjunto === null || !is_readable($RutaAdjunto)) { $AdjuntosFaltantes++; }
    }
    $add($AdjuntosFaltantes === 0 ? 'OK' : 'ERROR', 'Archivos de planeaciones',
        $AdjuntosFaltantes . ' referencias faltantes o ilegibles de ' . $TotalAdjuntos . ' rutas distintas.');

    $DiasRecordatorios = implode(',', SgceRecordatoriosDias($ConfigSistema));
    $add($DiasRecordatorios === SGCE_DIAS_RECORDATORIOS_ACADEMICOS ? 'OK' : 'WARN', 'Momentos de aviso',
        'Calendario efectivo: ' . $DiasRecordatorios . '; esperado: ' . SGCE_DIAS_RECORDATORIOS_ACADEMICOS . '.');
    $CalendarioActivo = (string)($ConfigSistema['CalendarioCalificacionesActivo'] ?? '0') === '1';
    $RecordatoriosActivos = (string)($ConfigSistema['RecordatoriosAcademicosActivos'] ?? '0') === '1';
    $VentanasCalendario = json_decode((string)($ConfigSistema['CalendarioCalificacionesJson'] ?? '{}'), true);
    $VentanasCalendario = is_array($VentanasCalendario) ? $VentanasCalendario : [];
    if ($CalendarioActivo && $CicloId > 0 && $OfertaId > 0) {
        $StmtVentanas = $Pdo->prepare('SELECT Id FROM PeriodosEvaluacion WHERE CicloId=? AND OfertaId=? AND Activo=1');
        $StmtVentanas->execute([$CicloId,$OfertaId]);
        $FaltanVentanas = 0;
        foreach ($StmtVentanas->fetchAll(PDO::FETCH_COLUMN) as $PeriodoVentanaId) {
            if (empty($VentanasCalendario[$CicloId . ':' . $OfertaId . ':' . (int)$PeriodoVentanaId])) { $FaltanVentanas++; }
        }
        $add($FaltanVentanas === 0 ? 'OK' : 'WARN', 'Ventanas de calificación', $FaltanVentanas === 0 ? 'Todos los periodos activos tienen fechas.' : 'Periodos activos sin ventana: ' . $FaltanVentanas . '; permanecen bloqueados mientras el control esté activo.');
    } else {
        $add('WARN', 'Ventanas de calificación', 'Control de fechas desactivado; la captura permanece abierta.');
    }
    if ($RecordatoriosActivos) {
        $UltimaEjecucion = trim((string)($ConfigSistema['RecordatoriosUltimaEjecucionEn'] ?? ''));
        $EjecucionReciente = $UltimaEjecucion !== '' && strtotime($UltimaEjecucion) >= time() - 7200;
        $add($EjecucionReciente ? 'OK' : 'WARN', 'Ejecución de recordatorios', $EjecucionReciente ? 'Última ejecución: ' . $UltimaEjecucion . '.' : 'Recordatorios activos sin ejecución registrada en las últimas 2 horas. Revisa el cron.');
    } else {
        $add('WARN', 'Recordatorios académicos', 'Envío automático desactivado.');
    }

    $Conteos = [
        'Docentes activos' => "SELECT COUNT(*) FROM Usuarios WHERE Rol='maestro' AND Activo=1",
        'Docentes activación pendiente' => "SELECT COUNT(*) FROM Usuarios WHERE Rol='maestro' AND Activo=1 AND DebeCompletarCuenta=1",
        'Docentes correo sin verificar' => "SELECT COUNT(*) FROM Usuarios WHERE Rol='maestro' AND Activo=1 AND DebeCompletarCuenta=0 AND CorreoVerificadoEn IS NULL",
        'Docentes cuenta completa' => "SELECT COUNT(*) FROM Usuarios WHERE Rol='maestro' AND Activo=1 AND DebeCompletarCuenta=0 AND CorreoVerificadoEn IS NOT NULL",
        'Administrativos activos' => "SELECT COUNT(*) FROM Usuarios WHERE Rol='administrativo' AND Activo=1",
        'Grupos activos' => 'SELECT COUNT(*) FROM Grupos WHERE Activo=1',
        'Alumnos activos' => 'SELECT COUNT(*) FROM Alumnos WHERE Activo=1',
        'Materias catálogo activas' => 'SELECT COUNT(*) FROM MateriasCatalogo WHERE Activo=1',
        'Asignaciones activas' => 'SELECT COUNT(*) FROM Asignaciones WHERE Activo=1',
    ];
    foreach ($Conteos as $Etiqueta => $Sql) { $Info[$Etiqueta] = (int)$Pdo->query($Sql)->fetchColumn(); }

    $Duplicadas = (int)$Pdo->query("SELECT COUNT(*) FROM (SELECT Matricula FROM Alumnos WHERE Matricula IS NOT NULL AND TRIM(Matricula)<>'' GROUP BY Matricula HAVING COUNT(*)>1) D")->fetchColumn();
    $add($Duplicadas === 0 ? 'OK' : 'ERROR', 'Matrículas duplicadas', 'Duplicados no vacíos: ' . $Duplicadas . '.');

    $AlumnosGrupoHuerfano = (int)$Pdo->query('SELECT COUNT(*) FROM Alumnos A LEFT JOIN Grupos G ON G.Id=A.GrupoId WHERE A.GrupoId IS NOT NULL AND G.Id IS NULL')->fetchColumn();
    $add($AlumnosGrupoHuerfano === 0 ? 'OK' : 'ERROR', 'Relación alumno-grupo', 'Alumnos con GrupoId inexistente: ' . $AlumnosGrupoHuerfano . '.');

    if ($CicloId > 0) {
        $Stmt = $Pdo->prepare('SELECT COUNT(*) FROM AlumnoInscripciones AI JOIN Alumnos A ON A.Id=AI.AlumnoId WHERE AI.CicloId=? AND A.GrupoId IS NOT NULL AND A.GrupoId<>AI.GrupoId');
        $Stmt->execute([$CicloId]);
        $Drift = (int)$Stmt->fetchColumn();
        $add($Drift === 0 ? 'OK' : 'WARN', 'Consistencia inscripción', 'Inscripciones del ciclo cuyo GrupoId difiere del registro actual del alumno: ' . $Drift . '.');
    }

    $CorreoPrueba = trim((string)($ConfigSistema['CorreoPruebaExitosaEn'] ?? ''));
    $add($CorreoPrueba !== '' ? 'OK' : 'WARN', 'Correo de prueba', $CorreoPrueba !== '' ? 'Última prueba exitosa: ' . $CorreoPrueba . '.' : 'Aún no se ha registrado una prueba de correo exitosa. Hazla antes del Go-Live.');

    $BaseUrl = trim((string)($Config['base_url'] ?? ''));
    $EsLocal = preg_match('#^https?://(?:localhost|127\.0\.0\.1|\[?::1\]?)(?::\d+)?/#i', $BaseUrl) === 1;
    $add((str_starts_with(strtolower($BaseUrl), 'https://') || $EsLocal) ? 'OK' : 'ERROR', 'URL/HTTPS', 'base_url=' . ($BaseUrl !== '' ? $BaseUrl : 'vacía') . '.');
    $add(!empty($Config['production']) ? 'OK' : 'ERROR', 'Modo producción', 'production=' . (!empty($Config['production']) ? 'true' : 'false') . '.');
    $add(!empty($Config['force_https']) || $EsLocal ? 'OK' : 'ERROR', 'Forzar HTTPS', 'force_https=' . (!empty($Config['force_https']) ? 'true' : 'false') . '.');

    $Key = trim((string)($Config['backup_signing_key'] ?? ''));
    $add(preg_match('/^[a-f0-9]{128}$/i', $Key) ? 'OK' : 'ERROR', 'Firma de respaldos', preg_match('/^[a-f0-9]{128}$/i', $Key) ? 'Clave HMAC válida.' : 'Clave HMAC ausente o inválida.');
} catch (Throwable $E) {
    $add('ERROR', 'Base de datos', 'El diagnóstico de la base no pudo completarse. Revisa la conexión y el esquema.');
    $Config = $Config ?? [];
}

$Directorios = [
    'storage' => $Root . '/storage',
    'respaldos' => $Config['backup_dir'] ?? $Root . '/storage/backups',
    'logs' => $Config['log_dir'] ?? $Root . '/storage/logs',
    'planeaciones' => $Config['planeaciones_dir'] ?? $Root . '/storage/planeaciones',
    'storage/tmp_uploads' => $Root . '/storage/tmp_uploads',
    'storage/locks' => $Root . '/storage/locks',
];
foreach ($Directorios as $Rel => $Ruta) {
    $add(is_dir($Ruta) && is_writable($Ruta) ? 'OK' : 'ERROR', 'Directorio ' . $Rel, is_dir($Ruta) ? (is_writable($Ruta) ? 'Existe y es escribible.' : 'Existe pero no es escribible.') : 'No existe.');
}

$ConfigLocal = null;
foreach ([trim((string)getenv('SGCE_CONFIG_FILE')), $Root . '/config/database.local.php', dirname($Root) . '/sgce_private/database.local.php'] as $Candidato) {
    if ($Candidato !== '' && is_file($Candidato)) { $ConfigLocal = $Candidato; break; }
}
if ($ConfigLocal !== null) {
    $Perm = fileperms($ConfigLocal);
    $Modo = $Perm !== false ? substr(sprintf('%o', $Perm), -4) : '????';
    $Seguro = in_array($Modo, ['0600','0640'], true);
    $add($Seguro ? 'OK' : 'WARN', 'Permisos database.local.php', 'Modo ' . $Modo . ' (recomendado 0640 o 0600).');
} else {
    $add($Config ? 'OK' : 'ERROR', 'Configuración de conexión', $Config
        ? 'Configuración de base de datos por variables de entorno.'
        : 'No se encontró configuración de conexión válida.');
}

$add(is_file($Root . '/storage/install.lock') ? 'OK' : 'ERROR', 'install.lock', is_file($Root . '/storage/install.lock') ? 'Presente.' : 'No existe.');
$AsistenteDisponible = is_file($Root . '/Instalar.php');
$add($AsistenteDisponible ? 'WARN' : 'OK', 'Asistente de instalación',
    $AsistenteDisponible ? 'Está presente. Comprueba por HTTP que el bloqueo devuelve 403 o 404 tras instalar.' : 'No está incluido en este sitio.');

$UserIni = $Root . '/.user.ini';
if (is_file($UserIni)) {
    $Ini = parse_ini_file($UserIni, false, INI_SCANNER_RAW) ?: [];
    $Upload = (string)($Ini['upload_max_filesize'] ?? '0');
    $Post = (string)($Ini['post_max_size'] ?? '0');
    $Memory = (string)($Ini['memory_limit'] ?? '0');
    $Execution = (int)($Ini['max_execution_time'] ?? 0);
    $OkIni = $bytesIni($Upload) >= 512*1024*1024 && $bytesIni($Post) >= 520*1024*1024 && ($Memory === '-1' || $bytesIni($Memory) >= 192*1024*1024) && ($Execution === 0 || $Execution >= 180);
    $add($OkIni ? 'OK' : 'ERROR', '.user.ini', 'upload=' . $Upload . ', post=' . $Post . ', memory=' . $Memory . ', execution=' . $Execution . 's.');
} else {
    $add('WARN', '.user.ini', 'No existe; verifica límites en PHP-FPM manualmente.');
}

$add('WARN', 'Nginx/Hestia', 'Prueba externa obligatoria: /storage/, /config/, /includes/, /modules/, /services/, /repositories/, /views/, /app/, /src/ y /tools/ deben responder 403/404. Aplica docs/nginx/sgce-production.conf.');

$Iconos = ['OK'=>'✅','WARN'=>'⚠️','ERROR'=>'❌'];
$Errores = 0; $Warnings = 0;
echo "SGCE {$Version} — HEALTH CHECK DE PRODUCCIÓN\n";
echo str_repeat('=', 68) . "\n\n";
foreach ($Checks as $C) {
    $Nivel = $C['nivel'];
    if ($Nivel === 'ERROR') $Errores++;
    if ($Nivel === 'WARN') $Warnings++;
    printf("%s %-28s %s\n", $Iconos[$Nivel] ?? '•', $C['clave'] . ':', $C['detalle']);
}
if ($Info) {
    echo "\nCONTEOS INFORMATIVOS\n" . str_repeat('-', 68) . "\n";
    foreach ($Info as $K=>$V) { printf("%-30s %s\n", $K . ':', (string)$V); }
}

echo "\n" . str_repeat('=', 68) . "\n";
if ($Errores > 0) {
    echo "NO-GO: {$Errores} error(es) crítico(s), {$Warnings} advertencia(s). Corrige antes de producción.\n";
    exit(2);
}
if ($Warnings > 0) {
    echo "GO CON ADVERTENCIAS: 0 errores, {$Warnings} advertencia(s). Revisa antes de abrir a usuarios.\n";
    exit(1);
}
echo "GO: todas las comprobaciones automatizables pasaron.\n";
exit(0);
