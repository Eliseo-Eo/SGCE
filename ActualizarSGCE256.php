<?php
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'El actualizador necesita PHP 8.1 o una versión posterior.';
    exit;
}
if (!in_array(PHP_SAPI, ['fpm-fcgi', 'apache2handler', 'cgi-fcgi', 'cli-server'], true)) {
    http_response_code(404);
    exit;
}
define('SGCE256_ACTUALIZADOR', true);
define('SGCE_WEB_256', true);
define('SGCE256_RAIZ', __DIR__);
require __DIR__ . '/install/actualizador-web-1.0.256/motor.php';
Sgce256Atender();
