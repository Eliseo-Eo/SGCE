<?php

use Sgce\Foundation\CapacidadesServidor;

if (!defined('SGCE_INSTALLER')) { http_response_code(403); exit('Acceso directo no permitido.'); }


function InstalarScriptTag(string $Ruta): string {
    return '<script src="' . htmlspecialchars(InstalarAssetUrl($Ruta), ENT_QUOTES, 'UTF-8') . '"></script>';
}

function InstalarFooterAssets(): string {
    return implode("\n", [
        InstalarScriptTag('assets/js/shared/theme.js'),
        InstalarScriptTag('assets/js/Instalar.js'),
    ]);
}

function InstalarRutaRaizAplicacion() {
    return dirname(__DIR__, 2);
}

function InstalarRutaInstalador() {
    return dirname(__DIR__);
}

function InstalarNormalizarUrlBaseSistema($Url): string {
    $Url = trim((string)$Url);
    if ($Url === '') { return ''; }
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $Url) && !preg_match('#^https?://#i', $Url)) { return ''; }
    if (preg_match('#^https?://#i', $Url)) {
        $Partes = parse_url($Url);
        if (empty($Partes['host'])) { return ''; }
        $Scheme = strtolower((string)($Partes['scheme'] ?? 'https'));
        $Host = strtolower((string)$Partes['host']);
        $Puerto = isset($Partes['port']) ? ':' . (int)$Partes['port'] : '';
        $Path = '/' . trim((string)($Partes['path'] ?? ''), '/');
        $Path = $Path === '/' ? '/' : $Path . '/';
        return $Scheme . '://' . $Host . $Puerto . $Path;
    }
    $Url = '/' . trim($Url, '/');
    return $Url === '/' ? '/' : $Url . '/';
}

function InstalarDetectarUrlBaseSistema(): string {
    $Https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
    $Scheme = $Https ? 'https' : 'http';
    $Host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $Dir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
    $Dir = '/' . trim($Dir, '/');
    $Path = $Dir === '/' ? '/' : $Dir . '/';
    return InstalarNormalizarUrlBaseSistema($Scheme . '://' . ($Host ?: 'localhost') . $Path);
}

function InstalarFormatoPermisos($Path) {
    if (!file_exists($Path)) { return 'NO EXISTE'; }
    $Permisos = substr(sprintf('%o', fileperms($Path)), -4);
    $Propietario = function_exists('posix_getpwuid') ? (posix_getpwuid(fileowner($Path))['name'] ?? fileowner($Path)) : fileowner($Path);
    $Grupo = function_exists('posix_getgrgid') ? (posix_getgrgid(filegroup($Path))['name'] ?? filegroup($Path)) : filegroup($Path);
    return $Permisos . ' ' . $Propietario . ':' . $Grupo;
}

function InstalarUsuarioPhp() {
    if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
        $Info = posix_getpwuid(posix_geteuid());
        if (is_array($Info) && !empty($Info['name'])) { return $Info['name']; }
    }
    return get_current_user();
}

function InstalarVerificarEscritura($RutaArchivo) {
    $Dir = dirname($RutaArchivo);
    if (!is_dir($Dir)) {
        if (!mkdir($Dir, 0775, true) && !is_dir($Dir)) {
            throw new Exception('No se pudo crear la carpeta de configuración: ' . $Dir);
        }
    }
    $RealDir = realpath($Dir) ?: $Dir;
    if (!is_writable($Dir)) {
        throw new Exception('La carpeta config no tiene permisos de escritura para PHP. Ruta: ' . $RealDir . ' | Permisos: ' . InstalarFormatoPermisos($Dir) . ' | Usuario PHP: ' . InstalarUsuarioPhp());
    }
    $Prueba = $Dir . '/.sgce_write_test_' . bin2hex(random_bytes(4));
    $Ok = file_put_contents($Prueba, 'ok', LOCK_EX);
    if ($Ok === false) {
        $Error = error_get_last();
        throw new Exception('PHP no pudo escribir archivo de prueba en config. Ruta: ' . $RealDir . ' | Usuario PHP: ' . InstalarUsuarioPhp() . ' | Detalle: ' . (($Error['message'] ?? 'sin detalle')));
    }
    @unlink($Prueba);
    return true;
}

function InstalarRutaRespaldo($Valor): string {
    $Ruta = trim((string)$Valor);
    return $Ruta !== '' ? $Ruta : InstalarRutaRaizAplicacion() . '/storage/backups';
}

function InstalarEscribirArchivoSeguro($RutaArchivo, $Contenido): void {
    InstalarVerificarEscritura($RutaArchivo);
    $Temporal = tempnam(dirname($RutaArchivo), '.sgce-');
    if ($Temporal === false) { throw new RuntimeException('No se pudo crear el archivo temporal de configuración.'); }
    try {
        if (!chmod($Temporal, 0600) || file_put_contents($Temporal, $Contenido, LOCK_EX) !== strlen($Contenido)
            || !link($Temporal, $RutaArchivo)) {
            throw new RuntimeException('No se pudo guardar de forma segura ' . basename($RutaArchivo) . '.');
        }
    } finally {
        if (is_file($Temporal)) { @unlink($Temporal); }
    }
}

function InstalarGuardarConfiguracion($PdoDb, $Datos) {
    $Stmt = $PdoDb->prepare('INSERT INTO ConfiguracionSistema (Clave, Valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE Valor = VALUES(Valor), FechaActualizacion = CURRENT_TIMESTAMP');
    foreach ($Datos as $Clave => $Valor) {
        $Stmt->execute([$Clave, $Valor]);
    }
}


function InstalarContenidoHtaccessDenegacion() {
    return "Options -Indexes\n" .
        "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n" .
        "<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n" .
        "<FilesMatch \"\\.(php|phtml|phar|cgi|pl|py|sh|sql|log|bak|backup|old|orig|tmp|zip|tar|gz|7z|dm)$\">\n" .
        "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n" .
        "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n" .
        "</FilesMatch>\n";
}

function InstalarAsegurarCarpetaProtegida($Dir) {
    $Dir = (string)$Dir;
    if ($Dir === '') { return false; }
    if (!is_dir($Dir)) { @mkdir($Dir, 0755, true); }
    if (!is_dir($Dir)) { return false; }
    $Htaccess = rtrim($Dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($Htaccess) && @file_put_contents($Htaccess, InstalarContenidoHtaccessDenegacion(), LOCK_EX) === false) {
        return false;
    }
    $Index = rtrim($Dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'index.html';
    return is_file($Index) || @file_put_contents($Index, "<!doctype html><meta charset=\"utf-8\"><title>SGCE</title>\n", LOCK_EX) !== false;
}

function InstalarAsegurarProteccionesIniciales($BackupDir) {
    $RootDir = InstalarRutaRaizAplicacion();
    foreach ([$RootDir . '/storage', $RootDir . '/storage/logs', $RootDir . '/storage/planeaciones', $RootDir . '/storage/tmp_uploads', $RootDir . '/storage/tmp_uploads/import_reports', $RootDir . '/storage/tmp_uploads/import_assignments', $BackupDir, $RootDir . '/config', $RootDir . '/includes', $RootDir . '/modules', $RootDir . '/reports', $RootDir . '/repositories', $RootDir . '/services', $RootDir . '/views', $RootDir . '/app', $RootDir . '/src', $RootDir . '/install', $RootDir . '/tools', $RootDir . '/public', $RootDir . '/cron'] as $Dir) {
        if (!InstalarAsegurarCarpetaProtegida($Dir)) {
            throw new RuntimeException('No se pudo completar la protección de ' . basename($Dir) . '.');
        }
    }
}

function InstalarLogDir() {
    return InstalarRutaRaizAplicacion() . '/storage/logs';
}

function InstalarRegistrarError($Error, $Contexto = 'INSTALADOR') {
    $Dir = InstalarLogDir();
    if (!is_dir($Dir)) { @mkdir($Dir, 0775, true); }
    $Id = date('YmdHis') . '-' . bin2hex(random_bytes(4));
    $Linea = [
        'id' => $Id,
        'fecha' => date('c'),
        'contexto' => $Contexto,
        'mensaje' => $Error instanceof Throwable ? $Error->getMessage() : (string)$Error,
        'archivo' => $Error instanceof Throwable ? $Error->getFile() : null,
        'linea' => $Error instanceof Throwable ? $Error->getLine() : null,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'CLI',
    ];
    @file_put_contents($Dir . '/instalador-' . date('Y-m-d') . '.log', json_encode($Linea, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
    return $Id;
}

function InstalarAddCheck(&$Checks, $Clave, $Titulo, $Estado, $Detalle) {
    $Checks[] = ['clave' => $Clave, 'titulo' => $Titulo, 'estado' => $Estado, 'detalle' => $Detalle];
}

function InstalarSessionSavePathReal() {
    $Ruta = trim((string)session_save_path());
    if ($Ruta === '') { return sys_get_temp_dir(); }
    if (strpos($Ruta, ';') !== false) {
        $Partes = explode(';', $Ruta);
        $Ruta = trim((string)end($Partes));
    }
    return $Ruta !== '' ? $Ruta : sys_get_temp_dir();
}

function InstalarMotorBaseDatosInfo(PDO $Pdo): array {
    $VersionRaw = trim((string)$Pdo->query('SELECT VERSION()')->fetchColumn());
    $Comentario = '';
    try { $Comentario = trim((string)$Pdo->query('SELECT @@version_comment')->fetchColumn()); } catch (Throwable $E) {}
    $Texto = $VersionRaw . ' ' . $Comentario;
    $EsMariaDb = stripos($Texto, 'mariadb') !== false;
    $VersionNumerica = '0.0.0';
    if (preg_match('/(\d+\.\d+\.\d+)/', $VersionRaw, $M)) { $VersionNumerica = $M[1]; }
    $Motor = $EsMariaDb ? 'MariaDB' : 'MySQL';
    $Minima = $EsMariaDb ? '10.4.0' : '8.0.16';
    $Compatible = version_compare($VersionNumerica, $Minima, '>=');
    return [
        'motor' => $Motor,
        'version' => $VersionNumerica,
        'version_raw' => $VersionRaw,
        'comentario' => $Comentario,
        'minima' => $Minima,
        'compatible' => $Compatible,
    ];
}

function InstalarUrlBaseEsLocal(string $Url): bool {
    $Partes = @parse_url($Url);
    $Host = is_array($Partes) ? strtolower(trim((string)($Partes['host'] ?? ''))) : '';
    return in_array($Host, ['localhost','127.0.0.1','::1'], true);
}

function InstalarVerificacionesServidor($Valores = [], $ProbarMysql = false) {
    $Checks = [];
    InstalarAddCheck($Checks, 'php', 'Versión PHP', PHP_VERSION_ID >= 80100 ? 'ok' : 'error', 'Versión detectada: ' . PHP_VERSION . '. SGCE requiere PHP 8.1 o superior.');
    foreach (['pdo', 'pdo_mysql', 'mbstring', 'zip', 'simplexml', 'fileinfo', 'iconv', 'json'] as $Ext) {
        InstalarAddCheck($Checks, 'ext_' . $Ext, 'Extensión ' . $Ext, extension_loaded($Ext) ? 'ok' : 'error', extension_loaded($Ext) ? 'Disponible.' : 'No disponible. Debe activarse en PHP.');
    }

    $MailDisponible = function_exists('mail');
    InstalarAddCheck(
        $Checks,
        'php_mail',
        'Correo saliente PHP / MTA local',
        $MailDisponible ? 'ok' : 'error',
        $MailDisponible
            ? 'mail() está disponible. Comprueba el envío desde Configuración una vez que termine la instalación.'
            : 'PHP mail() no está disponible. SGCE necesita un MTA local funcional para verificación, recuperación y recordatorios académicos.'
    );

    $Subida = CapacidadesServidor::subidaPhp();
    $Techo = $Subida['limite_bytes'];
    $Post = $Subida['post_bytes'];
    $Memoria = CapacidadesServidor::directiva('memory_limit');
    $Ejecucion = CapacidadesServidor::directiva('max_execution_time');
    $DetalleSubida = match (true) {
        !$Subida['habilitada'] => 'La carga multipart está deshabilitada en PHP.',
        $Techo === null => 'El techo de carga de PHP no se pudo verificar.',
        default => 'Techo teórico por archivo en PHP: ' . CapacidadesServidor::formatoBytes($Techo) . '.',
    };
    $DetalleSubida .= ' Memoria por proceso: ' . ($Memoria ?? 'no verificable')
        . '. Ejecución PHP: ' . ($Ejecucion === null ? 'no verificable' : $Ejecucion . ' s (0 indica sin tope PHP)')
        . '. El cuerpo multipart necesita margen. El servidor HTTP o proxy puede aplicar límites adicionales.';
    $Temporal = CapacidadesServidor::espacioTemporalSubida();
    $DetalleSubida .= $Temporal === null
        ? ' Espacio temporal sin verificar.'
        : ' Espacio libre temporal observado: ' . CapacidadesServidor::formatoBytes($Temporal) . '.';
    $MemoriaBytes = CapacidadesServidor::cantidadBytes($Memoria);
    $EjecucionSegundos = CapacidadesServidor::cantidadBytes($Ejecucion);
    $RevisarLimites = !$Subida['habilitada'] || $Techo === null || $Techo < 25 * 1024 ** 2
        || ($Post !== null && $Post <= ($Subida['archivo_bytes'] ?? 0))
        || ($Temporal !== null && $Techo !== null && $Temporal < $Techo)
        || ($MemoriaBytes !== null && $MemoriaBytes >= 0 && $MemoriaBytes < 64 * 1024 ** 2)
        || ($EjecucionSegundos !== null && $EjecucionSegundos > 0 && $EjecucionSegundos < 30);
    InstalarAddCheck(
        $Checks,
        'php_upload_limits',
        'Límites de subida y ejecución PHP',
        $RevisarLimites ? 'warning' : 'ok',
        $DetalleSubida . ' Estos valores pueden limitar restauraciones, importaciones y reportes grandes.'
    );
    $Zona = date_default_timezone_get() ?: '';
    InstalarAddCheck($Checks, 'timezone', 'Zona horaria PHP', $Zona === 'America/Mexico_City' ? 'ok' : 'warning', 'Zona horaria detectada: ' . ($Zona !== '' ? $Zona : 'sin definir') . '. SGCE se configura para America/Mexico_City.');

    $UrlBaseChequeo = InstalarNormalizarUrlBaseSistema((string)($Valores['UrlBaseSistema'] ?? InstalarDetectarUrlBaseSistema()));
    $EsHttpsBase = str_starts_with(strtolower($UrlBaseChequeo), 'https://');
    $EsLocalBase = InstalarUrlBaseEsLocal($UrlBaseChequeo);
    InstalarAddCheck(
        $Checks,
        'https_base',
        'HTTPS de producción',
        ($EsHttpsBase || $EsLocalBase) ? 'ok' : 'error',
        $EsHttpsBase ? 'URL base segura: ' . $UrlBaseChequeo : ($EsLocalBase ? 'Entorno local detectado. En producción usa HTTPS.' : 'La URL base no usa HTTPS. Configura el certificado/TLS antes de instalar en producción.')
    );

    $ServerSoftware = strtolower((string)($_SERVER['SERVER_SOFTWARE'] ?? ''));
    if (str_contains($ServerSoftware, 'nginx')) {
        InstalarAddCheck($Checks, 'nginx_private_paths', 'Protección Nginx/Hestia', 'warning', 'Nginx detectado. .htaccess no protege rutas estáticas. Antes del Go-Live aplica docs/nginx/sgce-production.conf y verifica que /storage/, /config/, /includes/ y demás rutas privadas respondan 403/404.');
    }
    $RutaSesionReal = InstalarSessionSavePathReal();
    $SesionOk = is_dir($RutaSesionReal) && is_writable($RutaSesionReal);
    InstalarAddCheck($Checks, 'session_path', 'Sesiones PHP', $SesionOk ? 'ok' : 'error', 'La carpeta de sesiones debe ser escribible por PHP.');
    $RutaBloqueo = InstalarRutaRaizAplicacion() . '/storage/locks';
    InstalarAddCheck($Checks, 'installer_lock_dir', 'Carpeta de bloqueos', is_dir($RutaBloqueo) && is_writable($RutaBloqueo) ? 'ok' : 'error', 'La carpeta storage/locks debe existir y ser escribible por PHP.');

    $Rutas = [
        'config' => InstalarRutaRaizAplicacion() . '/config',
        'storage' => InstalarRutaRaizAplicacion() . '/storage',
        'backups' => InstalarRutaRespaldo($Valores['BackupDir'] ?? ''),
        'logs' => InstalarRutaRaizAplicacion() . '/storage/logs',
        'planeaciones' => InstalarRutaRaizAplicacion() . '/storage/planeaciones',
        'tmp_uploads' => InstalarRutaRaizAplicacion() . '/storage/tmp_uploads',
    ];
    foreach ($Rutas as $Clave => $Ruta) {
        $Existente = $Ruta;
        if ($Clave !== 'config' && $Clave !== 'storage') {
            while (!file_exists($Existente) && !is_link($Existente) && dirname($Existente) !== $Existente) {
                $Existente = dirname($Existente);
            }
        }
        $Ok = str_starts_with($Ruta, '/') && is_dir($Existente) && is_writable($Existente);
        InstalarAddCheck($Checks, 'dir_' . $Clave, 'Carpeta ' . $Clave, $Ok ? 'ok' : 'error', $Ok ? 'Puede usarse durante la instalación.' : 'Requiere permisos de escritura para PHP.');
    }

    $ConfigLocal = InstalarRutaRaizAplicacion() . '/config/database.local.php';
    $ConfigDir = dirname($ConfigLocal);
    InstalarAddCheck($Checks, 'config_local_write', 'Escritura de configuración', is_dir($ConfigDir) && is_writable($ConfigDir) ? 'ok' : 'error', 'La configuración privada requiere escritura en la carpeta config.');
    $LockDir = InstalarRutaRaizAplicacion() . '/storage';
    InstalarAddCheck($Checks, 'install_lock_write', 'Bloqueo de instalador', is_dir($LockDir) && is_writable($LockDir) ? 'ok' : 'error', 'Se escribirá la marca de instalación en storage al finalizar.');

    $TmpUpload = trim((string)ini_get('upload_tmp_dir'));
    $TmpSistema = function_exists('sys_get_temp_dir') ? trim((string)sys_get_temp_dir()) : '';
    $TmpDetectado = $TmpUpload !== '' ? $TmpUpload : $TmpSistema;
    $TmpOk = $TmpDetectado !== '' && is_dir($TmpDetectado) && is_writable($TmpDetectado);
    InstalarAddCheck(
        $Checks,
        'php_upload_tmp',
        'Temporal de subidas PHP',
        $TmpOk ? 'ok' : 'error',
        $TmpOk ? 'PHP puede escribir en el directorio temporal de subidas.' : 'Verifica el directorio temporal de subidas desde el panel del alojamiento.'
    );

    $SqlInstalacion = InstalarRutaInstalador() . '/SGCE.sql';
    InstalarAddCheck($Checks, 'sql', 'Archivo SQL de instalación', is_file($SqlInstalacion) ? 'ok' : 'error', is_file($SqlInstalacion) ? 'Esquema incluido en el paquete.' : 'No se encontró el esquema incluido en el paquete.');
    if ($ProbarMysql) {
        $ConfigMysql = InstalarConfigConexionMysql($Valores);
        $Usuario = trim((string)($Valores['UsuarioMysql'] ?? ''));
        $Password = (string)($Valores['PasswordMysql'] ?? '');
        if (($ConfigMysql['host'] !== '' || $ConfigMysql['unix_socket'] !== '') && $Usuario !== '') {
            try {
                $BaseDatos = $ConfigMysql['database'];
                $PdoServidor = InstalarCrearConexionMysql(InstalarDsnServidorMysql($ConfigMysql), $Usuario, $Password);
                InstalarAddCheck($Checks, 'mysql', 'Conexión MySQL', 'ok', 'Usuario y contraseña validados contra el servidor MySQL.');
                $MotorInfo = InstalarMotorBaseDatosInfo($PdoServidor);
                InstalarAddCheck(
                    $Checks,
                    'mysql_version',
                    'Motor de base de datos',
                    !empty($MotorInfo['compatible']) ? 'ok' : 'error',
                    $MotorInfo['motor'] . ' ' . $MotorInfo['version_raw'] . '. Mínimo soportado por esta edición: ' . $MotorInfo['motor'] . ' ' . $MotorInfo['minima'] . '.'
                );
                if ($BaseDatos !== '') {
                    if (!InstalarNombreBaseValido($BaseDatos)) {
                        InstalarAddCheck($Checks, 'mysql_db_name', 'Nombre de base de datos', 'error', 'Solo letras, números y guion bajo.');
                    } elseif (InstalarBaseDatosExiste($PdoServidor, $BaseDatos)) {
                        InstalarAddCheck($Checks, 'mysql_db_exists', 'Base de datos', 'ok', 'La base existe. Se usará para instalar SGCE.');
                        try {
                            $PdoCheck = InstalarCrearConexionMysql(SgceMysqlDsn($ConfigMysql), $Usuario, $Password);
                            $TablasCheck = $PdoCheck->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                            InstalarAddCheck($Checks, 'mysql_empty', 'Base de datos vacía', empty($TablasCheck) ? 'ok' : 'error', empty($TablasCheck) ? 'Lista para instalar.' : 'La base seleccionada ya contiene tablas. Usa una base exclusiva y vacía.');
                        } catch (Throwable $EPermiso) {
                            InstalarRegistrarError($EPermiso, 'VERIFICACION_MYSQL_BASE');
                            InstalarAddCheck($Checks, 'mysql_db_access', 'Permisos sobre la base', 'error', 'El usuario conecta a MySQL, pero no tiene permisos sobre la base indicada.');
                        }
                    } else {
                        InstalarAddCheck($Checks, 'mysql_db_exists', 'Base de datos', 'warning', 'La base no existe. En local se intentará crear automáticamente al instalar; en HestiaCP/Plesk normalmente debes crearla primero desde el panel.');
                    }
                }
            } catch (Throwable $E) {
                InstalarRegistrarError($E, 'VERIFICACION_MYSQL');
                InstalarAddCheck($Checks, 'mysql', 'Conexión MySQL', 'error', 'No fue posible conectar al servidor MySQL. Revisa host, puerto o socket, usuario y contraseña.');
            }
        } else {
            InstalarAddCheck($Checks, 'mysql', 'Conexión MySQL', 'warning', 'Captura el host o socket y el usuario MySQL para probar la conexión.');
        }
    }
    return $Checks;
}

function InstalarResumenChecks($Checks) {
    $Resumen = ['ok' => 0, 'warning' => 0, 'error' => 0, 'total' => 0];
    foreach ((array)$Checks as $Check) {
        $Estado = (string)($Check['estado'] ?? 'warning');
        if (!isset($Resumen[$Estado])) { $Estado = 'warning'; }
        $Resumen[$Estado]++;
        $Resumen['total']++;
    }
    return $Resumen;
}

function InstalarChecksCriticosOk($Checks) {
    foreach ($Checks as $Check) {
        if (($Check['estado'] ?? '') === 'error') { return false; }
    }
    return true;
}
