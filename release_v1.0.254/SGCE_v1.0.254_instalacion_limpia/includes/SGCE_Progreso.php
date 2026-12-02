<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit; }

function SgceRutaEstadoOperacion(): ?string {
    $Operacion = $_SERVER['HTTP_X_SGCE_PROGRESO'] ?? '';
    $Sesion = $_COOKIE['AuthToken'] ?? '';
    if (!is_string($Operacion) || !preg_match('/\A[a-f0-9]{64}\z/', $Operacion)
        || !is_string($Sesion) || !preg_match('/\A[a-f0-9]{64}\z/i', $Sesion)) {
        return null;
    }
    $Directorio = sys_get_temp_dir() . '/sgce-operaciones-' . substr(hash('sha256', dirname(__DIR__)), 0, 24);
    $Nombre = hash_hmac('sha256', $Operacion, strtolower($Sesion));
    return $Directorio . '/' . $Nombre . '.json';
}

function SgcePublicarProgreso(string $Etapa, ?int $Completado = null, ?int $Total = null): void {
    static $Ruta, $Preparado = false, $UltimaEtapa = '', $UltimoPorcentaje = null, $UltimaEscritura = 0.0;
    if (!$Preparado) {
        $Preparado = true;
        $Ruta = SgceRutaEstadoOperacion();
        if ($Ruta === null) return;
        $Directorio = dirname($Ruta);
        if (is_link($Directorio) || (!is_dir($Directorio) && !@mkdir($Directorio, 0700) && !is_dir($Directorio))
            || !is_writable($Directorio) || ((int)@fileperms($Directorio) & 0077) !== 0) {
            $Ruta = null;
            return;
        }
        register_shutdown_function(static function () use ($Ruta): void { @unlink($Ruta); });
        // Retira archivos huérfanos tras un cierre forzado del proceso.
        foreach (@glob($Directorio . '/*', GLOB_NOSORT) ?: [] as $Anterior) {
            if (!preg_match('/\A(?:[a-f0-9]{64}\.json|avance-[a-zA-Z0-9]+)\z/', basename($Anterior))) continue;
            $Modificado = @filemtime($Anterior);
            if ($Modificado !== false && $Modificado < time() - 86400) @unlink($Anterior);
        }
    }
    if ($Ruta === null) return;
    $Porcentaje = $Total > 0 && $Completado !== null
        ? (int)min(100, max(0, floor(100 * $Completado / $Total)))
        : null;
    $Ahora = microtime(true);
    if ($Etapa === $UltimaEtapa && ($Porcentaje === $UltimoPorcentaje
        || ($Porcentaje !== 100 && $Ahora - $UltimaEscritura < 0.25))) return;

    $Temporal = @tempnam(dirname($Ruta), 'avance-');
    if ($Temporal === false) return;
    $Contenido = json_encode(['etapa' => $Etapa, 'porcentaje' => $Porcentaje], JSON_UNESCAPED_UNICODE);
    if (is_string($Contenido) && @file_put_contents($Temporal, $Contenido) === strlen($Contenido)
        && @rename($Temporal, $Ruta)) {
        $UltimaEtapa = $Etapa;
        $UltimoPorcentaje = $Porcentaje;
        $UltimaEscritura = $Ahora;
    } else {
        @unlink($Temporal);
    }
}
