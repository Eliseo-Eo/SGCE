<?php
declare(strict_types=1);

namespace Sgce\Foundation;

final class Restauracion
{
    private static $candado;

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
        $esPantallaRestauracion = PHP_SAPI !== 'cli' && basename($entrada) === 'RestaurarBD.php';
        if (self::activo() && !$esPantallaRestauracion) {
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

    public static function cambiarVentana(bool $activar): void
    {
        $marca = self::marca();
        if (is_link($marca)) {
            throw new \RuntimeException('La marca de mantenimiento no es un archivo válido.');
        }
        if ($activar) {
            if (!self::activo()) {
                $archivo = @fopen($marca, 'x');
                if ($archivo === false && !self::activo()) {
                    throw new \RuntimeException('No se pudo abrir la ventana de mantenimiento.');
                }
                if (is_resource($archivo)) {
                    fclose($archivo);
                }
            }
            return;
        }
        if (self::activo() && (!self::reservar() || !@unlink($marca))) {
            throw new \RuntimeException('Espera a que terminen las solicitudes antes de reabrir SGCE.');
        }
    }

    private static function responderOcupado(): void
    {
        $mensaje = 'SGCE está en mantenimiento para una restauración. Intenta de nuevo en unos minutos.';
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $mensaje . PHP_EOL);
            exit(75);
        }
        EstadoInstalacion::responder(EstadoInstalacion::MANTENIMIENTO);
    }
}
