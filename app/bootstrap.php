<?php
/**
 * SGCE - Bootstrap mínimo de aplicación.
 *
 * Prepara las rutas base y el cargador de clases con namespace Sgce\.
 */
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli' && !defined('SGCE_INSTALLER')) {
    http_response_code(403);
    exit('Acceso directo no permitido.');
}

if (!defined('SGCE_APP_ROOT')) { define('SGCE_APP_ROOT', dirname(__DIR__)); }
if (!defined('SGCE_APP_SRC')) { define('SGCE_APP_SRC', SGCE_APP_ROOT . '/src'); }
if (!defined('SGCE_APP_STORAGE')) { define('SGCE_APP_STORAGE', SGCE_APP_ROOT . '/storage'); }

require_once __DIR__ . '/autoload.php';

if (defined('SGCE_APP') && !defined('SGCE_INSTALLER')) {
    \Sgce\Foundation\EstadoInstalacion::verificarEntradaWeb();
}
