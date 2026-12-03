<?php

namespace Sgce\Foundation;

/**
 * Instantánea de las capacidades visibles al proceso PHP actual.
 * Los recursos del sistema se consultan bajo demanda y una vez por petición.
 */
final class CapacidadesServidor
{
    public static function directiva(string $nombre): ?string
    {
        $valor = function_exists('ini_get') ? ini_get($nombre) : false;
        return $valor === false ? null : trim($valor);
    }

    public static function cantidadBytes(?string $valor): ?int
    {
        if ($valor === null || !preg_match('/^(-1|0|[1-9][0-9]*)([KMG]?)$/iD', trim($valor), $partes)) {
            return null;
        }
        $factor = match (strtoupper($partes[2])) {
            'K' => 1024,
            'M' => 1024 ** 2,
            'G' => 1024 ** 3,
            default => 1,
        };
        $base = filter_var($partes[1], FILTER_VALIDATE_INT);
        if ($base === false || $base > intdiv(PHP_INT_MAX, $factor) || ($base < 0 && $factor !== 1)) {
            return null;
        }
        return $base * $factor;
    }

    /**
     * El techo por archivo no reserva bytes para la envoltura multipart.
     * post_bytes es nulo para post_max_size=0 o cuando no se puede interpretar.
     */
    public static function subidaPhp(): array
    {
        $maxArchivos = self::cantidadBytes(self::directiva('max_file_uploads'));
        $archivo = self::cantidadBytes(self::directiva('upload_max_filesize'));
        $post = self::cantidadBytes(self::directiva('post_max_size'));
        $carga = self::directiva('file_uploads');
        $lectura = self::directiva('enable_post_data_reading');
        $habilitada = ($carga === null || filter_var($carga, FILTER_VALIDATE_BOOLEAN))
            && ($lectura === null || filter_var($lectura, FILTER_VALIDATE_BOOLEAN))
            && ($maxArchivos === null || $maxArchivos > 0);
        $postBytes = $post > 0 ? $post : null;
        $archivoBytes = $archivo > 0 ? $archivo : null;
        $limite = $archivoBytes === null ? $postBytes : min($archivoBytes, $postBytes ?? $archivoBytes);

        return [
            'habilitada' => $habilitada,
            'archivo_bytes' => $archivoBytes,
            'post_bytes' => $postBytes,
            'limite_bytes' => $habilitada ? $limite : 0,
            'archivos_por_peticion' => $maxArchivos,
        ];
    }

    public static function memoriaProcesoDisponible(): ?int
    {
        $limite = self::cantidadBytes(self::directiva('memory_limit'));
        if ($limite === null || $limite < 0 || !function_exists('memory_get_usage')) {
            return null;
        }
        return max(0, $limite - memory_get_usage(true));
    }

    public static function espacioLibre(string $ruta): ?int
    {
        $libre = function_exists('disk_free_space') ? @disk_free_space($ruta) : false;
        return $libre === false || $libre >= PHP_INT_MAX ? null : (int)$libre;
    }

    public static function espacioTemporalSubida(): ?int
    {
        $ruta = self::directiva('upload_tmp_dir');
        if ($ruta === null || $ruta === '' || !@is_dir($ruta) || !@is_writable($ruta)) {
            $ruta = function_exists('sys_get_temp_dir') ? sys_get_temp_dir() : '';
        }
        return $ruta !== '' && @is_writable($ruta) ? self::espacioLibre($ruta) : null;
    }

    public static function formatoBytes(int $bytes): string
    {
        foreach (['GiB' => 1024 ** 3, 'MiB' => 1024 ** 2, 'KiB' => 1024] as $unidad => $factor) {
            if ($bytes >= $factor) {
                return number_format($bytes / $factor, 2, ',', '.') . ' ' . $unidad;
            }
        }
        return $bytes . ' bytes';
    }

    public static function recursosSistema(): array
    {
        static $recursos = null;
        if ($recursos !== null) {
            return $recursos;
        }

        $memoria = self::leer('/proc/meminfo');
        preg_match_all('/^(MemTotal|MemAvailable):\h+([0-9]+) kB$/m', $memoria, $partes, PREG_SET_ORDER);
        $memoriaBytes = [];
        foreach ($partes as [, $nombre, $cantidad]) {
            $memoriaBytes[$nombre] = self::cantidadBytes($cantidad . 'K');
        }

        $cpus = null;
        if (preg_match('/^Cpus_allowed_list:\h*([0-9,-]+)$/m', self::leer('/proc/self/status'), $afinidad)) {
            $cpus = 0;
            foreach (explode(',', $afinidad[1]) as $rango) {
                [$primero, $ultimo] = array_pad(explode('-', $rango, 2), 2, null);
                $cpus += (int)($ultimo ?? $primero) - (int)$primero + 1;
            }
        }

        $recursos = [
            'cpus_logicas' => $cpus,
            'ram_entorno_bytes' => $memoriaBytes['MemTotal'] ?? null,
            'ram_disponible_entorno_bytes' => $memoriaBytes['MemAvailable'] ?? null,
            'cuota_cpu' => null,
            'ram_cgroup_bytes' => null,
            'margen_cgroup_bytes' => null,
        ];

        $base = '/sys/fs/cgroup';
        if (!preg_match('~^0::(/[A-Za-z0-9_./:@+\\\\-]*)$~m', self::leer('/proc/self/cgroup'), $grupo)
            || !@is_file($base . '/cgroup.controllers')
            || in_array('..', explode('/', $grupo[1]), true)) {
            return $recursos;
        }

        $ruta = $base . rtrim($grupo[1], '/');
        $margenVerificable = true;
        while (str_starts_with($ruta, $base . '/') || $ruta === $base) {
            if (preg_match('/^([0-9]+) +([1-9][0-9]*)$/D', trim(self::leer($ruta . '/cpu.max')), $cuota)) {
                $cpusCuota = (float)$cuota[1] / (float)$cuota[2];
                $recursos['cuota_cpu'] = min($cpusCuota, $recursos['cuota_cpu'] ?? $cpusCuota);
            }

            $tope = self::cantidadBytes(trim(self::leer($ruta . '/memory.max')));
            if ($tope !== null && $tope >= 0) {
                $recursos['ram_cgroup_bytes'] = min($tope, $recursos['ram_cgroup_bytes'] ?? $tope);
                $uso = self::cantidadBytes(trim(self::leer($ruta . '/memory.current')));
                if ($uso === null) {
                    $margenVerificable = false;
                } else {
                    $margen = max(0, $tope - $uso);
                    $recursos['margen_cgroup_bytes'] = min($margen, $recursos['margen_cgroup_bytes'] ?? $margen);
                }
            }
            $ruta = dirname($ruta);
        }
        if (!$margenVerificable) {
            $recursos['margen_cgroup_bytes'] = null;
        }
        return $recursos;
    }

    private static function leer(string $ruta): string
    {
        return function_exists('file_get_contents')
            ? (string)@file_get_contents($ruta, false, null, 0, 65536)
            : '';
    }
}
