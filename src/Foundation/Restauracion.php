<?php
declare(strict_types=1);

namespace Sgce\Foundation;

final class Restauracion
{
    private static $candado;
    private static bool $recuperacion = false;

    public static function recuperacionActiva(): bool
    {
        return self::$recuperacion;
    }

    public static function identidadVentana(): ?string
    {
        $marca = self::marca();
        if (!self::activo() || is_link($marca)) {
            return null;
        }
        $identidad = @file_get_contents($marca, false, null, 0, 32);
        if (is_string($identidad) && preg_match('/^[a-f0-9]{32}$/D', $identidad)) {
            return $identidad;
        }
        // Compatibilidad con ventanas abiertas por la revisión anterior.
        $datos = $identidad === '' ? @stat($marca) : false;
        return $datos ? hash('sha256', $datos['dev'] . ':' . $datos['ino'] . ':' . $datos['ctime']) : null;
    }

    public static function activo(): bool
    {
        $marca = self::marca();
        clearstatcache(true, $marca);
        return file_exists($marca) || is_link($marca);
    }

    private static function marca(): string
    {
        return Path::storage('restauracion.flag');
    }

    public static function admitir(): void
    {
        $entrada = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $esCron = PHP_SAPI === 'cli' && basename(dirname($entrada)) === 'cron';
        if (PHP_SAPI === 'cli' && !$esCron) {
            return;
        }

        $directorio = dirname(__DIR__, 2) . '/storage/locks';
        if (!is_dir($directorio) && !@mkdir($directorio, 0770, true) && !is_dir($directorio)) {
            self::responderOcupado();
        }
        $ruta = $directorio . '/admisiones-restauracion.lock';
        $archivo = is_link($ruta) ? false : @fopen($ruta, 'c');
        if ($archivo === false || !@flock($archivo, LOCK_SH | LOCK_NB)) {
            self::responderOcupado();
        }
        // La referencia vive hasta el fin de la solicitud, incluidos los callbacks de cierre.
        self::$candado = $archivo;
        if (!self::activo()) {
            return;
        }
        $ruta = realpath($entrada);
        $raiz = Path::root();
        self::$recuperacion = !$esCron && $ruta === $raiz . '/index.php'
            && ($_GET['RecuperarServicio'] ?? null) === '1';
        if (!self::$recuperacion && !in_array($ruta, [$raiz . '/RestaurarBD.php', $raiz . '/MigracionAdmin.php'], true)) {
            self::responderOcupado();
        }
    }

    public static function reservar(): bool
    {
        if (!self::activo() || !is_resource(self::$candado)) {
            return false;
        }
        // La conversión puede soltar el bloqueo compartido antes de conseguir el exclusivo.
        // Se vuelve a verificar la marca con exclusividad y ningún cambio ocurre al fallar.
        return @flock(self::$candado, LOCK_EX | LOCK_NB) && self::activo();
    }

    public static function cambiarVentana(bool $activar, ?string $identidad = null): bool
    {
        $marca = self::marca();
        if (is_link($marca)) {
            throw new \RuntimeException('La marca de mantenimiento no es un archivo válido.');
        }
        if ($activar) {
            if (self::activo()) {
                return false;
            }
            $nuevaIdentidad = bin2hex(random_bytes(16));
            $temporal = @tempnam(dirname($marca), '.sgce-ventana-');
            if ($temporal === false) {
                throw new \RuntimeException('No se pudo preparar la ventana de mantenimiento.');
            }
            try {
                if (@file_put_contents($temporal, $nuevaIdentidad) !== strlen($nuevaIdentidad)) {
                    throw new \RuntimeException('No se pudo registrar la ventana de mantenimiento.');
                }
                if (@link($temporal, $marca)) {
                    return true;
                }
                if (self::activo()) {
                    return false;
                }
                throw new \RuntimeException('No se pudo abrir la ventana de mantenimiento.');
            } finally {
                @unlink($temporal);
            }
        }
        if (!self::reservar()) {
            throw new \RuntimeException('Espera a que terminen las solicitudes y vuelve a intentar.');
        }
        if ($identidad !== null && $identidad !== self::identidadVentana()) {
            throw new \RuntimeException('La ventana de mantenimiento cambió. Vuelve a autenticarte.');
        }
        if (!@unlink($marca)) {
            throw new \RuntimeException('No se pudo retirar la marca de mantenimiento. Verifica los permisos de almacenamiento.');
        }
        return true;
    }

    private static function responderOcupado(): void
    {
        $mensaje = 'SGCE está en mantenimiento para una restauración. Intenta de nuevo en unos minutos.';
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $mensaje . PHP_EOL);
            exit(75);
        }
        EstadoInstalacion::responder(EstadoInstalacion::MANTENIMIENTO, 503, [
            'accesoAdministrativo' => self::activo() && !EstadoInstalacion::mantenimientoActivo(),
        ]);
    }
}
