<?php

declare(strict_types=1);

namespace Sgce\Foundation;

use PDO;
use PDOException;

final class EstadoInstalacion
{
    public const NUEVA = 'instalacion_requerida';
    public const REPARACION = 'instalacion_incompleta';
    public const INSTALADA = 'instalada';
    public const SIN_BASE = 'base_no_disponible';
    public const ACTUALIZACION = 'actualizacion_pendiente';
    public const MANTENIMIENTO = 'mantenimiento';

    public static function estado(): string
    {
        $marca = Path::storage('install.lock');
        $configuracion = EntradasConfiguracion::identificada();
        if (is_file($marca) && !is_link($marca)) {
            $legada = Path::root() . '/config/database.php';
            if ($configuracion || (is_file($legada) && !is_link($legada))) {
                return self::INSTALADA;
            }
        }
        if ($configuracion || self::presente($marca) || self::presente(Path::storage('install.pending'))) {
            return self::REPARACION;
        }

        return self::NUEVA;
    }

    public static function mantenimientoActivo(): bool
    {
        $ruta = trim((string)(getenv('SGCE_MAINTENANCE_FILE') ?: ''));
        return self::presente($ruta !== '' ? $ruta : Path::storage('mantenimiento.flag'));
    }

    public static function pruebaSoloLectura(): bool
    {
        $acreditada = ($_SERVER['SGCE256_PRUEBA_LECTURA'] ?? $_SERVER['REDIRECT_SGCE256_PRUEBA_LECTURA'] ?? '') === '1';
        return $acreditada && in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)
            && in_array(self::entrada(), ['index.php', 'Admin.php', 'ReportesAdmin.php',
                'MigracionAdmin.php', 'ConfiguracionAdmin.php', 'ActividadAdmin.php'], true);
    }

    public static function verificarEntradaWeb(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        if (self::mantenimientoActivo()) {
            self::responder(self::MANTENIMIENTO);
        }

        $estado = self::estado();
        if ($estado === self::INSTALADA) {
            return;
        }

        if (self::esJson() || $estado === self::REPARACION) {
            self::responder($estado);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            self::cabeceras();
            header('Allow: GET, HEAD, OPTIONS');
            http_response_code(204);
            exit;
        }

        $instalador = self::ruta('Instalar.php');
        if ($instalador !== null && is_file(Path::root() . '/Instalar.php')) {
            self::cabeceras();
            header('Location: ' . $instalador, true, 302);
            exit;
        }

        self::responder($estado);
    }

    public static function verificarVersion(PDO $pdo, bool $cargarConfiguracion): array
    {
        try {
            if ($cargarConfiguracion) {
                $configuracion = $pdo->query('SELECT Clave, Valor FROM ConfiguracionSistema')->fetchAll(PDO::FETCH_KEY_PAIR);
            } else {
                $configuracion = ['VersionSistema' => $pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'VersionSistema'")->fetchColumn()];
            }
        } catch (PDOException $error) {
            // Una estructura inexistente no debe interpretarse como base nueva.
            if ($error->getCode() === '42S02') {
                self::responder(self::ACTUALIZACION);
            }
            throw $error;
        }

        if (($configuracion['VersionSistema'] ?? '') !== Version::current()) {
            self::responder(self::ACTUALIZACION);
        }

        return $configuracion;
    }

    public static function esJson(): bool
    {
        $entrada = self::entrada();
        if ($entrada !== null && str_starts_with($entrada, 'api/')) {
            return true;
        }
        if ($entrada === 'ActividadPing.php') {
            return true;
        }
        if (strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
            return true;
        }

        return (bool)preg_match('~(?:application/(?:[a-z0-9.-]+\+)?json)(?=[,;\s]|$)~i', (string)($_SERVER['HTTP_ACCEPT'] ?? ''))
            || (bool)preg_match('~^application/(?:[a-z0-9.-]+\+)?json(?:\s*;|$)~i', (string)($_SERVER['CONTENT_TYPE'] ?? ''));
    }

    public static function esConsultaFamiliar(): bool
    {
        return in_array(self::entrada(), [
            'ConsultaPadre.php',
            'ConsultaCalificaciones.php',
            'ExportarBoletaPublica.php',
            'ExportarConsultaAsistencia.php',
        ], true);
    }

    public static function ruta(string $relativa): ?string
    {
        $entrada = self::entrada();
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if ($entrada === null || !is_string($script) || !str_starts_with($script, '/')) {
            return null;
        }

        $segmentos = explode('/', substr($script, 1));
        $entradaUrl = $segmentos;
        foreach ($segmentos as $indice => $segmento) {
            $normalizado = rawurldecode($segmento);
            if ($normalizado === '' || $normalizado === '.' || $normalizado === '..'
                || preg_match('~[\\x00-\\x1F\\x7F/\\\\\\\\]~', $normalizado)) {
                return null;
            }
            $entradaUrl[$indice] = $normalizado;
        }
        $sufijo = explode('/', $entrada);
        $cantidad = count($sufijo);
        if (array_slice($entradaUrl, -$cantidad) !== $sufijo) {
            return null;
        }

        $prefijo = array_map('rawurlencode', array_slice($entradaUrl, 0, -$cantidad));
        return '/' . implode('/', [...$prefijo, $relativa]);
    }

    public static function cabeceras(): void
    {
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: no-referrer');
        header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'self'");
    }

    public static function responder(string $estado, int $codigo = 503, array $recuperacion = []): never
    {
        self::cabeceras();
        http_response_code($codigo);
        if ($estado === self::SIN_BASE) {
            header('Retry-After: 30');
        }
        if ($estado === self::MANTENIMIENTO) {
            header('Retry-After: 120');
            header('X-SGCE-Mantenimiento: 1');
        }
        [$titulo, $mensaje] = match ($estado) {
            self::NUEVA => ['Instalación requerida', 'Abre el instalador para configurar SGCE por primera vez.'],
            self::REPARACION => ['Instalación incompleta', 'Hay señales de una instalación previa. Se conserva la configuración y cualquier dato existente.'],
            self::ACTUALIZACION => ['Actualización pendiente', 'El esquema o la versión registrados en la base requieren revisión antes de abrir SGCE.'],
            self::MANTENIMIENTO => ['SGCE en mantenimiento', 'El acceso volverá cuando termine la operación de mantenimiento.'],
            self::INSTALADA => ['Instalador bloqueado', 'El sistema ya está instalado. Puedes entrar desde la pantalla de acceso.'],
            default => ['Servicio temporalmente no disponible', 'La base de datos no está disponible. Intenta nuevamente en unos momentos.'],
        };

        if (self::esJson()) {
            header('Content-Type: application/json; charset=utf-8');
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
                echo json_encode(['ok' => false, 'codigo' => $estado, 'message' => $mensaje], JSON_UNESCAPED_UNICODE);
            }
            exit;
        }

        header('Content-Type: text/html; charset=utf-8');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
            $estilo = self::ruta('assets/css/sgce-estado.css');
            $inicio = self::ruta('index.php');
            $accesoAdministrativo = !empty($recuperacion['accesoAdministrativo']) && $inicio !== null
                ? $inicio . '?RecuperarServicio=1'
                : null;
            $instalador = is_file(Path::root() . '/Instalar.php') && !self::presente(Path::storage('install.lock'))
                ? self::ruta('Instalar.php')
                : null;
            $actualizador = is_file(Path::root() . '/ActualizarSGCE256.php') ? self::ruta('ActualizarSGCE256.php') : null;
            require Path::root() . '/views/estado-operativo.php';
        }
        exit;
    }

    private static function entrada(): ?string
    {
        $ruta = realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $raiz = Path::root() . DIRECTORY_SEPARATOR;
        return $ruta !== false && str_starts_with($ruta, $raiz) ? substr($ruta, strlen($raiz)) : null;
    }

    private static function presente(string $ruta): bool
    {
        return file_exists($ruta) || is_link($ruta);
    }
}
