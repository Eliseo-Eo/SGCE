<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }



require_once dirname(__DIR__) . '/config/Conexion.php';


$UsuarioActivoLogout = VerificarSesionCookie($Pdo, true);
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$UsuarioActivoLogout) { header('Location: index.php'); exit; }
    header('Cache-Control: private, no-store');
    ?>
<!doctype html>
<html lang="es"><head><?= SgceLayoutHeadBase('Cerrar sesión | SGCE', $Pdo) ?></head>
<body><main class="container py-4"><h1>Cerrar sesión</h1>
<form method="post" action="Logout.php"><?= CampoCsrf() ?>
<a class="btn btn-light" href="index.php">Volver</a>
<button class="btn btn-danger" type="submit">Cerrar sesión</button>
</form></main></body></html>
    <?php
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
RequerirCsrfPost();

if (isset($_COOKIE['AuthToken'])) {

    $Token = SgceNormalizarTokenSesion($_COOKIE['AuthToken']);

    if ($Token !== '') {

        $TokenHash = SgceHashTokenSesion($Token);
        if (function_exists('SgceActividadCerrarSesion')) { SgceActividadCerrarSesion($Pdo, $TokenHash); }
        $Stmt = $Pdo->prepare("
            UPDATE Usuarios
            SET SessionToken = NULL, SessionTokenExpira = NULL
            WHERE SessionToken = ?
        ");

        $Stmt->execute([$TokenHash]);

        
        if ($UsuarioActivoLogout) {
            RegistrarBitacora($Pdo, $UsuarioActivoLogout, 'CIERRE_SESION', 'Usuarios', $UsuarioActivoLogout['Id'], 'USUARIO CERRÓ SESIÓN');
        }
    }

    

    setcookie(
        'AuthToken',
        '',
        [
            'expires' => time() - 3600,
            'path' => SgceCookiePath(),
            'httponly' => true,
            'samesite' => 'Strict',
            'secure' => EsHttps()
        ]
    );
}


SgceCerrarSesionPhpCompleta();


header('Location: index.php');

exit;

?>
