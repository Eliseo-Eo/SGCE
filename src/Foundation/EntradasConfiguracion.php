<?php

declare(strict_types=1);

namespace Sgce\Foundation;

final class EntradasConfiguracion
{
    public static function archivos(): array
    {
        $externa = trim((string)(getenv('SGCE_CONFIG_FILE') ?: ''));
        $locales = [
            Path::root() . '/config/database.local.php',
            dirname(Path::root()) . '/sgce_private/database.local.php',
        ];

        return $externa === '' ? $locales : [$externa, ...$locales];
    }

    public static function identificada(): bool
    {
        if (trim((string)(getenv('SGCE_CONFIG_FILE') ?: '')) !== '') {
            return true;
        }
        foreach (self::archivos() as $ruta) {
            if (file_exists($ruta) || is_link($ruta)) {
                return true;
            }
        }
        foreach (['SGCE_DB_NAME', 'SGCE_DB_USER', 'SGCE_DB_PASS', 'SGCE_DB_HOST', 'SGCE_DB_SOCKET', 'SGCE_DB_PORT'] as $clave) {
            if (getenv($clave) !== false) {
                return true;
            }
        }

        return false;
    }
}
