<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Referrer-Policy: no-referrer');
}

// Limpiar el token de la barra de direcciones sin consumirlo. Esto evita que
// termine en historial/referers de recursos cargados por la página.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $TokenEntrada = strtolower(trim((string)$_GET['token']));
    $InfoEntrada = SgceCuentaSeguridadEsquemaDisponible($Pdo)
        ? SgceCuentaTokenObtener($Pdo, $TokenEntrada, 'CAMBIAR_CORREO')
        : null;
    if ($InfoEntrada) {
        $_SESSION['SgceTokenConfirmarCorreo'] = $TokenEntrada;
    } else {
        unset($_SESSION['SgceTokenConfirmarCorreo']);
        $_SESSION['SgceTokenConfirmarCorreoInvalido'] = 1;
    }
    header('Location: ConfirmarCorreo.php', true, 303);
    exit;
}

$Token = strtolower(trim((string)($_SESSION['SgceTokenConfirmarCorreo'] ?? '')));
$InfoToken = SgceCuentaSeguridadEsquemaDisponible($Pdo) && $Token !== ''
    ? SgceCuentaTokenObtener($Pdo, $Token, 'CAMBIAR_CORREO')
    : null;
$Error=''; $Exito='';
if (!$InfoToken && !empty($_SESSION['SgceTokenConfirmarCorreoInvalido'])) {
    unset($_SESSION['SgceTokenConfirmarCorreoInvalido']);
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    RequerirCsrfPost();
    try {
        if (!$InfoToken) { throw new Exception('El enlace es inválido, ya fue utilizado o ha vencido.'); }
        SgceCuentaConfirmarCorreo($Pdo,$Token);
        unset($_SESSION['SgceTokenConfirmarCorreo'], $_SESSION['SgceTokenConfirmarCorreoInvalido']);
        $InfoToken=null; $Exito='Correo actualizado y verificado correctamente.';
    } catch(Throwable $E) {
        if ($E instanceof PDOException) {
            $Codigo=function_exists('SgceRegistrarErrorTecnico')?SgceRegistrarErrorTecnico('CONFIRMAR_CORREO',$E):'';
            $Error='No fue posible confirmar el correo en este momento.' . ($Codigo!==''?' Código: '.$Codigo:'');
        } else { $Error=$E->getMessage(); }
        $InfoToken=$Token!==''?SgceCuentaTokenObtener($Pdo,$Token,'CAMBIAR_CORREO'):null;
        if (!$InfoToken) { unset($_SESSION['SgceTokenConfirmarCorreo']); }
    }
}
require dirname(__DIR__) . '/views/cuenta/ConfirmarCorreo.php';
