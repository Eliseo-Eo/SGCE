<?php
date_default_timezone_set('America/Mexico_City');
$Host = (string) getenv('SGCE_DB_HOST');
$Db   = (string) getenv('SGCE_DB_NAME');
$User = (string) getenv('SGCE_DB_USER'); 
$Pass = (string) getenv('SGCE_DB_PASS');     
$Charset = 'utf8mb4';

$Dsn = "mysql:host=$Host;dbname=$Db;charset=$Charset";
$Options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $Pdo = new PDO($Dsn, $User, $Pass, $Options);
} catch (\PDOException $E) {
     die("Error De Conexión: " . $E->getMessage());
}

// Función global con inicial en mayúscula para verificar cookies
function VerificarSesionCookie($Pdo) {
    if (isset($_COOKIE['AuthToken'])) {
        $Token = $_COOKIE['AuthToken'];
        $Stmt = $Pdo->prepare("SELECT Id, Username, NombreCompleto, Rol FROM Usuarios WHERE SessionToken = ?");
        $Stmt->execute([$Token]);
        return $Stmt->fetch();
    }
    return false;
}
?>