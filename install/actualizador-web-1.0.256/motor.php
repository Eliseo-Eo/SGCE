<?php
declare(strict_types=1);

if (!defined('SGCE256_ACTUALIZADOR')) { http_response_code(404); exit; }
require_once __DIR__ . '/archivos.php';
require_once __DIR__ . '/acceso.php';
require_once __DIR__ . '/operacion.php';
require_once __DIR__ . '/respaldo.php';
require_once __DIR__ . '/vista.php';

function Sgce256Diagnostico(string $sitio, string $privado, array $paquete, array $base): array
{
    $local = Sgce256ArchivosLocales($sitio);
    $htaccess = is_file($sitio . '/.htaccess') ? Sgce256Htaccess($sitio) : '';
    [$indice, $variaciones] = Sgce256Perfil($paquete['plan'], $base['version'], $local, $htaccess);
    $origen = $indice === null ? null : $paquete['plan']['origenes'][$indice];
    $cambios = ['agregar' => [], 'modificar' => [], 'retirar' => [], 'conservar' => []];
    $publicable = false;
    if ($origen !== null) {
        $ajustes = Sgce256AjustesServidor($paquete, $indice, $local, $htaccess);
        [$objetivo] = Sgce256Objetivo($paquete['plan'], $indice, $ajustes['objetivo']);
        $cambios['agregar'] = array_keys(array_diff_key($objetivo, $local));
        $cambios['retirar'] = array_keys(array_diff_key($local, $objetivo));
        $cambios['modificar'] = array_keys(array_diff_assoc(array_intersect_key($objetivo, $local), $local));
        $cambios['conservar'] = array_merge($origen['conservar'] ?? [], $ajustes['conservar']);
        $publicable = Sgce256RutasPublicables($sitio, $privado, array_merge(
            ['.htaccess'], $cambios['agregar'], $cambios['modificar'], $cambios['retirar']));
    }
    $espacio = disk_free_space(dirname($privado));
    $espacio = $espacio === false ? null : (int)$espacio;
    $requerido = max(128 * 1024 ** 2, 3 * $base['bytes'] + 4 * $paquete['total']);
    $escribible = is_writable(is_dir($privado) ? $privado : dirname($privado)) && is_writable($sitio)
        && is_writable($sitio . '/.htaccess');
    foreach (['storage', 'config', 'install', 'assets', 'includes'] as $ruta) {
        $escribible = $escribible && is_dir($sitio . '/' . $ruta) && is_writable($sitio . '/' . $ruta);
    }
    $version_archivos = trim((string)@file_get_contents(Sgce256Ruta($sitio, 'VERSION.txt')));
    $pendiente = is_file(Sgce256Ruta($sitio, 'storage/install.pending'));
    $mantenimiento = Sgce256OtroMantenimiento($sitio);
    return ['version_archivos' => $version_archivos, 'version_base' => $base['version'], 'motor' => $base['motor'],
        'php' => PHP_VERSION, 'espacio' => $espacio, 'requerido' => $requerido, 'escribible' => $escribible,
        'huella' => $paquete['sha'], 'origen' => $origen['origen_revision'] ?? null, 'perfil' => $origen['variante'] ?? null,
        'variaciones' => $variaciones, 'cambios' => $cambios, 'marca' => is_file(Sgce256Ruta($sitio, 'storage/install.lock')),
        'pendiente' => $pendiente, 'mantenimiento' => $mantenimiento, 'cola' => $base['cola'], 'publicable' => $publicable,
        'puede_iniciar' => $origen !== null && $escribible && $publicable && !$pendiente && !$mantenimiento && $espacio !== null && $espacio >= $requerido,
    ];
}

function Sgce256LoteBd(PDO $pdo, string $dir, array &$estado, string $modo, string $version, bool $cola): bool
{
    $hasta = microtime(true) + 0.75;
    do {
        $paso = $modo === 'respaldo' ? SgceWeb256DbRespaldar($pdo, $dir, $estado['bd'])
            : SgceWeb256DbComprobar($pdo, $dir, $estado['bd'], $version, $cola);
        $estado['bd'] = $paso['avance'];
        if ($paso['verificado']) { return true; }
    } while (microtime(true) < $hasta);
    return false;
}

function Sgce256CancelarPrevio(PDO $pdo, string $sitio, string $privado, array &$estado): void
{
    $dir = Sgce256DirOperacion($privado, $estado);
    $original = file_get_contents($dir . '/htaccess-origen');
    $actual = Sgce256Htaccess($sitio);
    if ($original === false || ($actual !== $original && $actual !== Sgce256PrefijoCorte($estado) . $original)) {
        throw new RuntimeException('No se pudo verificar el archivo de configuración anterior al corte.');
    }
    if (SgceWeb256DbVersion($pdo) !== $estado['version_origen']) {
        throw new RuntimeException('La base cambió durante una operación aún sin publicar.');
    }
    Sgce256Punto($privado, $estado, 'reapertura_anterior');
    Sgce256AbrirSitio($sitio, $dir, $estado);
    Sgce256Punto($privado, $estado, 'revertida');
}

function Sgce256PrepararReversion(PDO $pdo, string $sitio, string $privado, array &$estado, array $objetivo): void
{
    if (($_POST['confirmacion'] ?? '') !== 'RESTAURAR VERSION') {
        throw new DomainException('Escribe RESTAURAR VERSION para confirmar la reversión.', 400);
    }
    if ($estado['fase'] === 'completada') {
        if (($_POST['crons'] ?? '') !== '1') {
            throw new DomainException('Vuelve a pausar los cinco crons antes de abrir el respaldo de reversión.', 400);
        }
        if (Sgce256OtroMantenimiento($sitio)) {
            throw new DomainException('Concluye el mantenimiento o la restauración anterior antes de revertir.', 409);
        }
        Sgce256EstadoArchivos($sitio, $estado, $objetivo);
        $dirOperacion = Sgce256DirOperacion($privado, $estado);
        $dir = $dirOperacion . '/despues';
        foreach ([$dir, $dir . '/archivos', $dir . '/base'] as $ruta) {
            if (!is_dir($ruta) && !mkdir($ruta, 0700)) { throw new RuntimeException('Falta espacio o permiso para el respaldo adicional.'); }
            if (is_link($ruta)) { throw new RuntimeException('La ruta del respaldo adicional no es segura.'); }
        }
        $estado['cursor'] = 0;
        $estado['bd'] = null;
        $estado['abierto'] = true;
        Sgce256Punto($privado, $estado, 'corte_reversion');
        Sgce256Escribir($sitio . '/.htaccess', Sgce256PrefijoCorte($estado) . Sgce256Htaccess($sitio), $estado['modo_htaccess'], $dirOperacion);
        return;
    }
    if (in_array($estado['fase'], ['corte', 'respaldo_archivos', 'respaldo_bd', 'verificar_respaldo', 'respaldo_verificado'], true)) {
        Sgce256CancelarPrevio($pdo, $sitio, $privado, $estado);
        return;
    }
    if (!in_array($estado['fase'], ['publicar_archivos', 'publicar_bd', 'verificar_nuevo', 'pruebas_web'], true)) {
        throw new DomainException('La operación ya está finalizada o en proceso de recuperación.', 409);
    }
    Sgce256AcreditarCorte($pdo, $sitio, $estado);
    $estado['cursor'] = 0;
    $estado['bd'] = null;
    Sgce256Punto($privado, $estado, 'revertir_bd');
}

function Sgce256Avanzar(PDO $pdo, string $sitio, string $privado, array $paquete, array &$estado, string $accion): void
{
    $dir = Sgce256DirOperacion($privado, $estado);
    $anterior = Sgce256HuellasConfiguracion($paquete['plan']['origenes'][$estado['perfil']]['archivos'], $estado['config_origen'] ?? []);
    [$objetivo, $manifesto] = Sgce256Objetivo($paquete['plan'], $estado['perfil'], $estado['config_objetivo'] ?? []);
    Sgce256ComprobarConfiguracion($estado);
    if ($accion === 'restaurar') { Sgce256PrepararReversion($pdo, $sitio, $privado, $estado, $objetivo); return; }
    $fase = $estado['fase'];
    $origen = $estado['version_origen'];
    $cola = $estado['cola_original'];
    $baseReversion = $estado['abierto'] ? $dir . '/despues/base' : $dir . '/base';
    if ($accion === 'reponer_corte') {
        $esperado = match ($fase) {
            'corte' => $anterior['.htaccess'],
            'corte_reversion' => $objetivo['.htaccess'],
            default => throw new DomainException('La fase actual no requiere preparar el mantenimiento.', 409),
        };
        if (Sgce256OtroMantenimiento($sitio)) {
            throw new DomainException('Existe otro mantenimiento sobre el sitio. Conclúyelo antes de continuar.', 409);
        }
        Sgce256ReponerCorte($sitio, $dir, $estado, $esperado);
        return;
    }
    if (in_array($fase, ['reapertura', 'reapertura_anterior', 'cancelar_reversion'], true)) {
        $vuelta = $fase === 'reapertura_anterior';
        Sgce256EstadoArchivos($sitio, $estado, $vuelta ? $anterior : $objetivo);
        if (SgceWeb256DbVersion($pdo) !== ($vuelta ? $origen : '1.0.256')) {
            throw new RuntimeException('No se puede reabrir. La base registra otra versión.');
        }
        Sgce256AbrirSitio($sitio, $dir, $estado);
        Sgce256Punto($privado, $estado, $vuelta ? 'revertida' : 'completada');
        return;
    }
    if (in_array($fase, ['completada', 'revertida'], true)) { return; }
    Sgce256AcreditarCorte($pdo, $sitio, $estado);
    switch ($fase) {
        case 'corte':
            Sgce256Punto($privado, $estado, 'respaldo_archivos');
            return;
        case 'respaldo_archivos':
            if (Sgce256RespaldarArchivos($sitio, $dir, $anterior, $estado, false)) {
                Sgce256Punto($privado, $estado, 'respaldo_bd');
                return;
            }
            break;
        case 'respaldo_bd':
            if (Sgce256LoteBd($pdo, $dir . '/base', $estado, 'respaldo', $origen, $cola)) {
                $estado['bd'] = null;
                Sgce256Punto($privado, $estado, 'verificar_respaldo');
                return;
            }
            break;
        case 'verificar_respaldo':
            if (Sgce256LoteBd($pdo, $dir . '/base', $estado, 'verificar', $origen, $cola)) {
                Sgce256EstadoArchivos($sitio, $estado, $anterior);
                Sgce256Punto($privado, $estado, 'respaldo_verificado');
                return;
            }
            break;
        case 'respaldo_verificado':
            if ($accion !== 'aplicar') { return; }
            $estado['cursor'] = 0;
            Sgce256EstadoArchivos($sitio, $estado, $anterior);
            Sgce256Punto($privado, $estado, 'publicar_archivos');
            return;
        case 'publicar_archivos':
            if (Sgce256PublicarArchivos($sitio, $dir, $anterior, $objetivo, $manifesto, $paquete, $estado, false)) {
                Sgce256EstadoArchivos($sitio, $estado, $objetivo);
                Sgce256Punto($privado, $estado, 'publicar_bd');
                return;
            }
            break;
        case 'publicar_bd':
            SgceWeb256DbAplicar($pdo, $origen, $estado['id'], Sgce256Entrada($paquete['zip'], 'avisos-academicos.sql'));
            Sgce256Marca($sitio, $estado, true);
            $estado['bd'] = null;
            Sgce256Punto($privado, $estado, 'verificar_nuevo');
            return;
        case 'verificar_nuevo':
            if (Sgce256LoteBd($pdo, $dir . '/base', $estado, 'verificar', '1.0.256', true)) {
                Sgce256EstadoArchivos($sitio, $estado, $objetivo);
                Sgce256Punto($privado, $estado, 'pruebas_web');
                return;
            }
            break;
        case 'pruebas_web':
            if ($accion !== 'finalizar') { return; }
            $comprobadas = $_POST['comprobaciones'] ?? '';
            if ($comprobadas !== 'login,inicio,reportes,migracion,configuracion,actividad') {
                throw new DomainException('El navegador no ha confirmado las seis pantallas de comprobación.', 409);
            }
            Sgce256EstadoArchivos($sitio, $estado, $objetivo);
            SgceWeb256DbVerificar($pdo, '1.0.256', true, $dir . '/base');
            $estado['pantallas'] = explode(',', $comprobadas);
            $estado['duracion'] = time() - $estado['inicio'];
            Sgce256Punto($privado, $estado, 'reapertura');
            return;
        case 'corte_reversion':
            Sgce256Punto($privado, $estado, 'respaldo_posterior_archivos');
            return;
        case 'respaldo_posterior_archivos':
            if (Sgce256RespaldarArchivos($sitio, $dir . '/despues', $objetivo, $estado, true)) {
                Sgce256Punto($privado, $estado, 'respaldo_posterior_bd');
                return;
            }
            break;
        case 'respaldo_posterior_bd':
            if (Sgce256LoteBd($pdo, $dir . '/despues/base', $estado, 'respaldo', '1.0.256', true)) {
                $estado['bd'] = null;
                Sgce256Punto($privado, $estado, 'verificar_posterior');
                return;
            }
            break;
        case 'verificar_posterior':
            if (Sgce256LoteBd($pdo, $dir . '/despues/base', $estado, 'verificar', '1.0.256', true)) {
                if (!$cola && $pdo->query('SELECT Id FROM AvisosAcademicosCorreo LIMIT 1')->fetchColumn() !== false) {
                    $estado['aviso_reversion'] = 'La cola de avisos contiene registros posteriores a la actualización y se conservó. El sitio vuelve a abrir en 1.0.256.';
                    Sgce256Punto($privado, $estado, 'cancelar_reversion');
                    return;
                }
                unset($estado['aviso_reversion']);
                $estado['cursor'] = 0;
                Sgce256Punto($privado, $estado, 'revertir_bd');
                return;
            }
            break;
        case 'revertir_bd':
            SgceWeb256DbRevertir($pdo, $origen, $cola, $estado['id'], $baseReversion);
            Sgce256Marca($sitio, $estado, false);
            $estado['cursor'] = 0;
            $estado['bd'] = null;
            Sgce256Punto($privado, $estado, 'revertir_archivos');
            return;
        case 'revertir_archivos':
            if (Sgce256PublicarArchivos($sitio, $dir, $anterior, $objetivo, $manifesto, $paquete, $estado, true)) {
                Sgce256EstadoArchivos($sitio, $estado, $anterior);
                Sgce256Punto($privado, $estado, 'verificar_anterior');
                return;
            }
            break;
        case 'verificar_anterior':
            if (!Sgce256LoteBd($pdo, $baseReversion, $estado, 'verificar', $origen, $cola)) { break; }
            SgceWeb256DbVerificar($pdo, $origen, $cola, $baseReversion);
            Sgce256EstadoArchivos($sitio, $estado, $anterior);
            Sgce256Punto($privado, $estado, 'reapertura_anterior');
            return;
        default:
            throw new RuntimeException('La operación se encuentra en un estado desconocido.');
    }
    Sgce256GuardarEstado($privado, $estado);
}

function Sgce256ResponderJson(array $datos, int $estado = 200): void
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($datos, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

function Sgce256Atender(): void
{
    ini_set('display_errors', '0');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    $nonce = base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'nonce-$nonce'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($metodo, ['GET', 'POST'], true)) { header('Allow: GET, POST'); http_response_code(405); return; }
    $ajax = $metodo === 'POST' && ($_SERVER['HTTP_X_SGCE_ACTUALIZADOR'] ?? '') === '1';
    $admin = null;
    $estado = null;
    $diagnostico = null;
    $error = null;
    try {
        [$sitio, $privado] = Sgce256Privado();
        Sgce256Sesion();
        [$pdo, $config, $servidor] = Sgce256Conexion($sitio);
        $estado = Sgce256Estado($privado);
        if ($metodo === 'POST') {
            Sgce256Csrf();
            if (($_POST['accion'] ?? null) === 'sesion') { Sgce256RecuperarSesion($pdo, $privado); }
        }
        $admin = Sgce256Administrador($pdo);
        if ($admin === null) {
            http_response_code(403);
            if ($ajax) { Sgce256ResponderJson(['error' => 'Inicia sesión como administrador o recupera una operación activa.'], 403); return; }
            Sgce256Vista($nonce, null, $estado, null, null, false);
            return;
        }
        $paquete = Sgce256AbrirPaquete();
        $base = SgceWeb256DbEstado($pdo);
        if ($estado !== null && ($estado['paquete'] !== $paquete['sha'] || $estado['servidor'] !== $servidor)) {
            throw new RuntimeException('La operación pertenece a otro paquete o a otra configuración de base.');
        }
        if ($metodo === 'POST') {
            $accion = $_POST['accion'] ?? '';
            if (!is_string($accion) || !in_array($accion, ['sesion', 'preparar', 'avanzar', 'aplicar', 'finalizar', 'restaurar', 'reponer_corte'], true)) {
                throw new DomainException('La acción web no está disponible.', 400);
            }
            if ($accion !== 'sesion') {
                session_write_close();
                Sgce256BajoBloqueos($pdo, $privado, $servidor, function () use ($pdo, $sitio, $privado, $servidor, $config, $paquete, $base, $accion, &$estado): void {
                    $estado = Sgce256Estado($privado);
                    $base = SgceWeb256DbEstado($pdo);
                    if ($accion === 'preparar') {
                        if ($estado && $estado['fase'] !== 'revertida') { throw new DomainException('Ya existe una operación de actualización.', 409); }
                        if (!Sgce256Diagnostico($sitio, $privado, $paquete, $base)['puede_iniciar']) {
                            throw new DomainException('La instalación no supera el diagnóstico previo. Consulta la simulación.', 409);
                        }
                        $estado = Sgce256Iniciar($pdo, $sitio, $privado, $servidor, $config, $paquete, $base);
                    } else {
                        if ($estado === null || $estado['paquete'] !== $paquete['sha'] || $estado['servidor'] !== $servidor) {
                            throw new DomainException('No hay una operación de esta instalación que pueda continuar.', 409);
                        }
                        try {
                            Sgce256Avanzar($pdo, $sitio, $privado, $paquete, $estado, $accion);
                        } catch (RuntimeException $fallo) {
                            if ($accion === 'avanzar' && in_array($estado['fase'], ['respaldo_archivos', 'respaldo_bd', 'verificar_respaldo'], true)) {
                                Sgce256CancelarPrevio($pdo, $sitio, $privado, $estado);
                            }
                            throw $fallo;
                        }
                    }
                });
            }
            if ($ajax) { Sgce256ResponderJson(['estado' => Sgce256Publico($estado, $admin)]); return; }
        }
        if (($_GET['registro'] ?? '') === '1' && $estado !== null) {
            header('Content-Disposition: attachment; filename="SGCE-1.0.256-actualizacion.json"');
            Sgce256ResponderJson(Sgce256Publico($estado, $admin, true));
            return;
        }
        if ($estado === null || $estado['fase'] === 'revertida') {
            $diagnostico = Sgce256Diagnostico($sitio, $privado, $paquete, $base);
        }
    } catch (Throwable $e) {
        $codigo = $e instanceof DomainException && in_array($e->getCode(), [400, 403, 409, 429], true) ? $e->getCode() : 503;
        $error = ($e instanceof PDOException || !($e instanceof RuntimeException || $e instanceof DomainException))
            ? 'El actualizador no pudo comprobar el servidor o la base de datos. Mantén la instalación en su estado actual.' : $e->getMessage();
        if ($ajax) { Sgce256ResponderJson(['error' => $error, 'estado' => Sgce256Publico($estado, $admin)], $codigo); return; }
        http_response_code($codigo);
    }
    Sgce256Vista($nonce, $admin, $estado, $diagnostico, $error, ($_GET['simular'] ?? '') === '1');
}
