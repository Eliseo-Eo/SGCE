<?php
declare(strict_types=1);

if (!defined('SGCE256_ACTUALIZADOR')) { http_response_code(404); exit; }

function Sgce256Privado(): array
{
    $sitio = realpath(SGCE256_RAIZ);
    $docroot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($sitio === false || $docroot === false || $docroot === '/' || !is_dir($sitio)) {
        throw new RuntimeException('No se pudo ubicar un directorio privado fuera del sitio servido.');
    }
    $base = dirname($docroot);
    if ($sitio === $base || str_starts_with($base . '/', $sitio . '/')) {
        throw new RuntimeException('El directorio de respaldos quedaría dentro de la aplicación.');
    }
    $privado = $base . '/.sgce-256-' . substr(hash('sha256', $sitio), 0, 20);
    if (is_link($privado) || (file_exists($privado) && (!is_dir($privado) || (fileperms($privado) & 0777) !== 0700
        || (function_exists('posix_geteuid') && fileowner($privado) !== posix_geteuid())))) {
        throw new RuntimeException('El directorio destinado al respaldo no cumple los permisos privados requeridos.');
    }
    return [$sitio, $privado];
}

function Sgce256PrepararPrivado(string $privado): void
{
    if (!is_dir($privado) && !mkdir($privado, 0700)) {
        throw new RuntimeException('La cuenta de PHP necesita un directorio privado escribible fuera de public_html.');
    }
}

function Sgce256Conexion(string $sitio): array
{
    if (!class_exists(PDO::class) || !in_array('mysql', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('La extensión PDO MySQL es necesaria.');
    }
    if (!function_exists('gzencode') || !function_exists('gzdecode')) {
        throw new RuntimeException('La extensión zlib de PHP es necesaria.');
    }
    $archivo = null;
    $config = null;
    foreach ([(string)getenv('SGCE_CONFIG_FILE'), $sitio . '/config/database.local.php', dirname($sitio) . '/sgce_private/database.local.php',
        $sitio . '/config/database.php'] as $candidato) {
        if ($candidato === '' || !is_file($candidato)) { continue; }
        $archivo = realpath($candidato);
        if ($archivo === false) { throw new RuntimeException('La ruta de configuración privada no es válida.'); }
        $config = require $archivo;
        if (!is_array($config)) { throw new RuntimeException('La configuración privada de SGCE no es válida.'); }
        break;
    }
    $config ??= ['unix_socket' => getenv('SGCE_DB_SOCKET') ?: '', 'host' => getenv('SGCE_DB_HOST') ?: 'localhost',
                'port' => getenv('SGCE_DB_PORT') ?: '3306', 'charset' => getenv('SGCE_DB_CHARSET') ?: 'utf8mb4',
                'database' => getenv('SGCE_DB_NAME') ?: '', 'username' => getenv('SGCE_DB_USER') ?: '',
                'password' => getenv('SGCE_DB_PASS') ?: ''];
    $base = $config['database'] ?? '';
    $socket = $config['unix_socket'] ?? '';
    $host = $config['host'] ?? 'localhost';
    $puerto = filter_var($config['port'] ?? 3306, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $charset = $config['charset'] ?? 'utf8mb4';
    if (!is_string($base) || !preg_match('/\A[A-Za-z0-9_.$-]{1,64}\z/D', $base)
        || !is_string($charset) || !preg_match('/\A[A-Za-z0-9_]+\z/D', $charset)
        || !is_string($socket) || preg_match('/[;\x00-\x1f\x7f]/', $socket)
        || !is_string($host) || !preg_match('/\A[A-Za-z0-9_.:\[\]-]+\z/D', $host)
        || $puerto === false || !is_string($config['username'] ?? null) || !is_string($config['password'] ?? null)) {
        throw new RuntimeException('La conexión privada no contiene opciones válidas.');
    }
    $servidor = $socket !== '' ? 'unix_socket=' . $socket : 'host=' . $host . ';port=' . $puerto;
    $pdo = new PDO('mysql:' . $servidor . ';dbname=' . $base . ';charset=' . $charset, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 5,
    ]);
    return [$pdo, $archivo, hash('sha256', $servidor . ':' . $base)];
}

function Sgce256Sesion(): void
{
    $loopback = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/D', $_SERVER['HTTP_HOST'] ?? '');
    $segura = !$loopback || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $ruta = rtrim(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
    if (!str_starts_with($ruta, '/') || str_contains($ruta, ';') || str_contains($ruta, ',') || preg_match('/[\x00-\x1f\x7f]/', $ruta)) {
        $ruta = '/';
    }
    session_name('SGCE256ACT');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['lifetime' => 0, 'path' => $ruta, 'secure' => $segura, 'httponly' => true, 'samesite' => 'Strict']);
    if (!session_start()) { throw new RuntimeException('PHP no pudo abrir la sesión privada del actualizador.'); }
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function Sgce256Csrf(): void
{
    $csrf = $_POST['csrf'] ?? null;
    if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
        throw new DomainException('Solicitud vencida o sin comprobación de seguridad.', 403);
    }
}

function Sgce256Administrador(PDO $pdo): ?array
{
    $token = $_COOKIE['AuthToken'] ?? '';
    if (is_string($token) && preg_match('/\A[a-fA-F0-9]{64}\z/D', $token)) {
        $consulta = $pdo->prepare("SELECT Id,Username FROM Usuarios WHERE Rol='admin' AND Activo=1
            AND DebeCompletarCuenta=0 AND SessionToken=? AND SessionTokenExpira>=NOW() LIMIT 1");
        $consulta->execute([hash('sha256', strtolower($token))]);
        $usuario = $consulta->fetch(PDO::FETCH_ASSOC);
        if ($usuario) { return $usuario + ['sesion_sgce' => true]; }
    }
    $anterior = $_SESSION['admin_recuperacion'] ?? null;
    if (!is_array($anterior) || $anterior['expira'] < time()) { return null; }
    $consulta = $pdo->prepare("SELECT Id,Username,Password FROM Usuarios WHERE Id=? AND Rol='admin'
        AND Activo=1 AND DebeCompletarCuenta=0 LIMIT 1");
    $consulta->execute([$anterior['id']]);
    $usuario = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$usuario || !hash_equals($anterior['huella'], hash('sha256', $usuario['Password']))) { return null; }
    return ['Id' => $usuario['Id'], 'Username' => $usuario['Username'], 'sesion_sgce' => false];
}

function Sgce256RecuperarSesion(PDO $pdo, string $privado): void
{
    $operacion = Sgce256Estado($privado);
    if ($operacion === null || in_array($operacion['fase'], ['completada', 'revertida'], true)) {
        throw new DomainException('Primero inicia sesión en SGCE con una cuenta administradora.', 403);
    }
    $nombre = $_POST['usuario'] ?? '';
    $clave = $_POST['clave'] ?? '';
    if (!is_string($nombre) || !is_string($clave) || strlen($nombre) > 80 || strlen($clave) > 1024) {
        throw new DomainException('El acceso de recuperación no es válido.', 403);
    }
    $identificador = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'local'));
    $ruta = Sgce256Ruta($privado, 'acceso-' . $identificador . '.json');
    $flujo = fopen($ruta, 'c+');
    if ($flujo === false || !chmod($ruta, 0600) || !flock($flujo, LOCK_EX)) {
        throw new RuntimeException('No se pudo comprobar el límite de intentos de recuperación.');
    }
    try {
        $actual = json_decode(stream_get_contents($flujo) ?: '{}', true, 8, JSON_THROW_ON_ERROR);
        $ventanaActiva = is_int($actual['hasta'] ?? null) && $actual['hasta'] >= time();
        $hasta = $ventanaActiva ? $actual['hasta'] : time() + 300;
        $intentos = $ventanaActiva ? (int)($actual['intentos'] ?? 0) : 0;
        if ($intentos >= 6) { throw new DomainException('Espera cinco minutos antes de otro intento de recuperación.', 429); }
        $q = $pdo->prepare("SELECT Id,Password FROM Usuarios WHERE Username=? AND Rol='admin' AND Activo=1
            AND DebeCompletarCuenta=0 LIMIT 1");
        $q->execute([$nombre]);
        $usuario = $q->fetch(PDO::FETCH_ASSOC);
        $hash = $usuario['Password'] ?? '$2y$10$XH3obT5wMDSbnozlBdjyxekg96npksGeY1omMc5j89VP9fo4Y0a7O';
        $valida = password_verify($clave, $hash) && $usuario;
        rewind($flujo);
        $estado = json_encode(['hasta' => $hasta, 'intentos' => $valida ? 0 : $intentos + 1], JSON_THROW_ON_ERROR);
        if (!ftruncate($flujo, 0) || fwrite($flujo, $estado) !== strlen($estado) || !fflush($flujo)) {
            throw new RuntimeException('No se pudo grabar el límite de intentos.');
        }
        if (!$valida) { throw new DomainException('El acceso de recuperación no es válido.', 403); }
    } finally { fclose($flujo); }
    if (!session_regenerate_id(true)) { throw new RuntimeException('PHP no pudo renovar la sesión de recuperación.'); }
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['admin_recuperacion'] = ['id' => $usuario['Id'], 'huella' => hash('sha256', $hash), 'expira' => time() + 1800];
}
