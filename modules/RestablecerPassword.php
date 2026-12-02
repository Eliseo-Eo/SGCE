<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';

// Los enlaces de seguridad no deben almacenarse en caché ni propagarse como
// Referer. El token se valida directamente en la petición que lo trae y no
// depende de sobrevivir a una redirección mediante la sesión PHP.
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
}

$Permitidos = ['ACTIVACION','RECUPERAR_PASSWORD','CAMBIAR_PASSWORD'];
$Error = '';
$Exito = '';
$Token = '';
$Tipo = '';
$InfoToken = null;
$DiagnosticoToken = null;

$ResolverToken = static function (PDO $Pdo, string $TokenEntrada) use ($Permitidos): array {
    $TokenEntrada = strtolower(trim($TokenEntrada));
    if ($TokenEntrada === '') { return ['Token'=>'','Tipo'=>'','Info'=>null,'Diagnostico'=>null]; }

    $Diagnostico = SgceCuentaTokenDiagnosticar($Pdo, $TokenEntrada);
    $Info = SgceCuentaSeguridadEsquemaDisponible($Pdo) ? SgceCuentaTokenObtener($Pdo, $TokenEntrada, null) : null;
    $TipoResuelto = '';
    if (is_array($Info) && in_array((string)($Info['Tipo'] ?? ''), $Permitidos, true)) {
        if ((string)$Info['Tipo'] === 'ACTIVACION') {
            $Pendiente = trim((string)($Info['CorreoPendiente'] ?? ''));
            if ($Pendiente === '' || strcasecmp($Pendiente, (string)($Info['CorreoDestino'] ?? '')) !== 0) { $Info = null; }
        }
        if ($Info) { $TipoResuelto = (string)$Info['Tipo']; }
    }
    if ($TipoResuelto === '' && is_array($Diagnostico['Info'] ?? null) && in_array((string)($Diagnostico['Info']['Tipo'] ?? ''), $Permitidos, true)) {
        // Solo se usa como contexto visual/diagnóstico; jamás vuelve válido un token.
        $TipoResuelto = (string)$Diagnostico['Info']['Tipo'];
    }
    if ($Info && $TipoResuelto === '') { $Info = null; }
    return ['Token'=>$TokenEntrada,'Tipo'=>$TipoResuelto,'Info'=>$Info,'Diagnostico'=>$Diagnostico];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    RequerirCsrfPost();
    $Resuelto = $ResolverToken($Pdo, (string)($_POST['TokenSeguridad'] ?? ''));
    $Token = $Resuelto['Token'];
    $Tipo = $Resuelto['Tipo'];
    $InfoToken = $Resuelto['Info'];
    $DiagnosticoToken = $Resuelto['Diagnostico'];

    $Password = (string)($_POST['Password'] ?? '');
    $Confirmar = (string)($_POST['ConfirmarPassword'] ?? '');
    try {
        if (!$InfoToken || !in_array($Tipo, $Permitidos, true)) {
            if (is_array($DiagnosticoToken)) { SgceCuentaRegistrarTokenRechazado($Pdo, $DiagnosticoToken); }
            throw new Exception('El enlace es inválido, ya fue utilizado o ha vencido. Solicita uno nuevo.');
        }
        if ($Password !== $Confirmar) { throw new InvalidArgumentException('Las contraseñas no coinciden.'); }

        // La función vuelve a bloquear/validar el token dentro de transacción;
        // abrir la página nunca lo consume.
        SgceCuentaRestablecerPassword($Pdo, $Token, $Tipo, $Password);
        unset($_SESSION['SgceTokenRestablecerPassword'], $_SESSION['SgceTokenRestablecerPasswordInvalido']);
        if (isset($_COOKIE['AuthToken'])) {
            setcookie('AuthToken', '', ['expires'=>time()-3600,'path'=>SgceCookiePath(),'httponly'=>true,'samesite'=>'Strict','secure'=>SgceCookieSecureObligatoria()]);
        }
        SgceCerrarSesionPhpCompleta();
        $InfoToken = null;
        $Exito = $Tipo === 'ACTIVACION'
            ? 'Cuenta activada correctamente. Ya puedes iniciar sesión con tu nueva contraseña.'
            : 'Contraseña actualizada correctamente. Inicia sesión nuevamente.';
    } catch (Throwable $E) {
        if ($E instanceof PDOException) {
            $Codigo = function_exists('SgceRegistrarErrorTecnico') ? SgceRegistrarErrorTecnico('RESTABLECER_PASSWORD',$E) : '';
            $Error = 'No fue posible actualizar la contraseña en este momento.' . ($Codigo !== '' ? ' Código: ' . $Codigo : '');
        } else {
            $Error = $E->getMessage();
        }
        $Resuelto = $ResolverToken($Pdo, $Token);
        $Tipo = $Resuelto['Tipo'] !== '' ? $Resuelto['Tipo'] : $Tipo;
        $InfoToken = $Resuelto['Info'];
    }
} else {
    // Los enlaces que incluyen &tipo=... siguen funcionando; la base de datos
    // siempre es la fuente de verdad para el tipo de operación.
    $TokenEntrada = isset($_GET['token']) ? (string)$_GET['token'] : '';
    if ($TokenEntrada !== '') {
        unset($_SESSION['SgceTokenRestablecerPassword'], $_SESSION['SgceTokenRestablecerPasswordInvalido']);
        $Resuelto = $ResolverToken($Pdo, $TokenEntrada);
        $Token = $Resuelto['Token'];
        $Tipo = $Resuelto['Tipo'];
        $InfoToken = $Resuelto['Info'];
        $DiagnosticoToken = $Resuelto['Diagnostico'];
        // `tipo` jamás valida el token, pero puede conservar el título correcto
        // si el registro ya fue
        // purgado por mantenimiento.
        $TipoHint = strtoupper(trim((string)($_GET['tipo'] ?? '')));
        if ($Tipo === '' && in_array($TipoHint, $Permitidos, true)) { $Tipo = $TipoHint; }
        if (!$InfoToken && is_array($DiagnosticoToken)) {
            SgceCuentaRegistrarTokenRechazado($Pdo, $DiagnosticoToken);
        }
        if ($InfoToken) {
            // Compatibilidad con una pestaña que después pierda el query string;
            // no es necesaria para el flujo principal y nunca es la única fuente.
            $_SESSION['SgceTokenRestablecerPassword'] = ['Token'=>$Token,'Tipo'=>$Tipo];
        }
    } else {
        // Compatibilidad con pestañas abiertas que perdieron el query string.
        // Las nuevas activaciones no dependen de este respaldo de sesión.
        $TokenSesion = $_SESSION['SgceTokenRestablecerPassword'] ?? [];
        $Resuelto = $ResolverToken($Pdo, (string)($TokenSesion['Token'] ?? ''));
        $Token = $Resuelto['Token'];
        $Tipo = $Resuelto['Tipo'];
        $InfoToken = $Resuelto['Info'];
        $DiagnosticoToken = $Resuelto['Diagnostico'];
    }
}

require dirname(__DIR__) . '/views/cuenta/RestablecerPassword.php';
