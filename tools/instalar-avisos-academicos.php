<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

define('SGCE_APP', true);
require dirname(__DIR__) . '/config/Conexion.php';

try {
    $Sql = file_get_contents(dirname(__DIR__) . '/install/avisos-academicos.sql');
    if ($Sql === false) { throw new RuntimeException('No se encontró el esquema de avisos académicos.'); }
    $Pdo->exec($Sql);
    $Pdo->query('SELECT Evento, UsuarioId, Destino, ReintentarEn, CerradoEn FROM AvisosAcademicosCorreo LIMIT 0')->closeCursor();
    echo "Cola de avisos académicos disponible.\n";
} catch (Throwable $Error) {
    $Codigo = SgceRegistrarErrorTecnico('INSTALAR_AVISOS_ACADEMICOS', $Error);
    fwrite(STDERR, "No se pudo preparar la cola de avisos académicos. Código: {$Codigo}\n");
    exit(1);
}
