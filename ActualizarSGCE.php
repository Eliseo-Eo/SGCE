<?php
declare(strict_types=1);

$Metodo = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($Metodo, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

define('SGCE_APP', true);
define('SGCE_ACTUALIZADOR_WEB', true);
require __DIR__ . '/config/Conexion.php';
$Usuario = VerificarSesionCookie($Pdo);
if (!$Usuario) {
    header('Location: index.php', true, 303);
    exit;
}
if (!SgceTieneRol($Usuario, ['admin']) || !SgceTienePermiso($Usuario, 'respaldos')) {
    SgceSalirConError('Solo la cuenta administradora puede actualizar SGCE.', 403);
}
header('Cache-Control: no-store');

$Componentes = __DIR__ . '/install/actualizador-web-1.0.253';
require $Componentes . '/esquema.php';
require $Componentes . '/motor.php';

$Pantalla = [
    'actual' => '—',
    'destino' => SgceWebActualizador::DESTINO,
    'modo' => 'inicio',
    'mensaje' => '',
    'revision' => [],
    'csrf' => ObtenerCsrfToken(),
    'operacion' => '',
    'respaldo' => null,
];

$Accion = '';
if ($Metodo === 'POST') {
    RequerirCsrfPost();
    $Accion = $_POST['Accion'] ?? '';
    if (!in_array($Accion, ['verificar', 'aplicar', 'recuperar'], true)) {
        SgceSalirConError('Acción de actualización inválida.', 400);
    }
}

$Motor = null;
$Bloqueo = null;
try {
    $Motor = new SgceWebActualizador(__DIR__);
    $Pantalla['actual'] = $Motor->VersionActual($Pdo) ?: '—';
    $Pendiente = $Motor->EstadoPendiente();
    if ($Pendiente && $Accion !== 'recuperar') {
        $Pantalla['modo'] = 'recuperacion';
        $Pantalla['mensaje'] = 'Se detectó una actualización interrumpida. Recupera el sitio antes de continuar.';
    } elseif ($Accion === 'verificar' || $Accion === 'aplicar') {
        $Origen = SgceWebVerificarEsquema($Pdo);
        $Pantalla['revision'][] = ['nombre' => 'Base de datos', 'estado' => true, 'detalle' => 'Tablas e índices compatibles.'];
        $Plan = $Motor->Preverificar($Origen);
        $Pantalla['revision'][] = ['nombre' => 'Integridad del parche', 'estado' => true, 'detalle' => 'Huella del ZIP y de todos los archivos verificada.'];
        $Cantidad = count($Plan['plan']);
        $Pantalla['revision'][] = ['nombre' => 'Archivos del sitio', 'estado' => true,
            'detalle' => $Cantidad ? $Cantidad . ' archivos preparados para publicar.' : 'El código coincide con el paquete.'];

        if ($Accion === 'verificar') {
            if ($Origen === SgceWebActualizador::DESTINO && !$Cantidad) {
                $Pantalla['modo'] = 'exito';
                $Pantalla['mensaje'] = 'SGCE ya está actualizado a la versión 1.0.253.';
            } else {
                $Operacion = [
                    'id' => bin2hex(random_bytes(32)),
                    'huella' => $Plan['huella'],
                    'usuario' => (int)$Usuario['Id'],
                    'vence' => time() + 900,
                ];
                $_SESSION['SgceActualizacionWeb253'] = $Operacion;
                $Pantalla['modo'] = 'listo';
                $Pantalla['operacion'] = $Operacion['id'];
                $Pantalla['mensaje'] = 'El sistema está listo para actualizar.';
            }
        }
    }

    if ($Accion === 'aplicar' && !$Pendiente) {
        $Operacion = $_SESSION['SgceActualizacionWeb253'] ?? [];
        unset($_SESSION['SgceActualizacionWeb253']);
        $Recibida = $_POST['Operacion'] ?? '';
        if (($_POST['Confirmar'] ?? '') !== '1' || !is_string($Recibida) || !isset($Operacion['id'])
            || !hash_equals($Operacion['id'], $Recibida) || $Operacion['vence'] < time()
            || (int)$Usuario['Id'] !== $Operacion['usuario'] || !hash_equals($Operacion['huella'], $Plan['huella'])) {
            http_response_code(409);
            throw new RuntimeException('Confirma que tienes el respaldo y repite la verificación antes de actualizar.');
        }
    }

    if (($Accion === 'aplicar' && !$Pendiente) || ($Accion === 'recuperar' && $Pendiente)) {
        $Base = $Pdo->query('SELECT DATABASE()')->fetchColumn();
        $Llave = 'sgce:actualizacion:' . substr(hash('sha256', strtolower((string)$Base)), 0, 40);
        $Stmt = $Pdo->prepare('SELECT GET_LOCK(?, 0)');
        $Stmt->execute([$Llave]);
        if ((int)$Stmt->fetchColumn() !== 1) {
            http_response_code(409);
            throw new RuntimeException('Hay una actualización en curso en esta base de datos.');
        }
        $Bloqueo = $Llave;
        session_write_close();
        if (function_exists('set_time_limit')) { set_time_limit(120); }

        if ($Accion === 'recuperar') {
            $Finalizada = $Motor->Recuperar($Pdo);
            $Pantalla['modo'] = $Finalizada ? 'exito' : 'inicio';
            $Pantalla['mensaje'] = $Finalizada ? 'Actualización completada. Se recuperó la publicación de SGCE.'
                : 'Se recuperó el código anterior. Ya puedes verificar el parche otra vez.';
        } else {
            if ($Motor->VersionActual($Pdo) !== $Origen) {
                http_response_code(409);
                throw new RuntimeException('La versión de la base cambió. Vuelve a verificar.');
            }
            $Pantalla['respaldo'] = $Motor->Aplicar($Pdo, $Origen, $Plan['plan']);
            $Pantalla['modo'] = 'exito';
            $Pantalla['mensaje'] = 'Actualización completada. SGCE ya está en la versión 1.0.253.';
        }
        $Pantalla['actual'] = $Motor->VersionActual($Pdo);
    }
} catch (Throwable $Error) {
    if (http_response_code() < 400) { http_response_code(409); }
    $Codigo = SgceRegistrarErrorTecnico('ACTUALIZADOR_WEB', $Error);
    $Pendiente = false;
    try { $Pendiente = $Motor !== null && $Motor->EstadoPendiente() !== null; } catch (Throwable $Ignorado) {}
    $Pantalla['modo'] = $Pendiente ? 'recuperacion' : 'error';
    $Pantalla['mensaje'] = ($Error instanceof RuntimeException && !($Error instanceof PDOException)
        ? $Error->getMessage() : 'No se pudo completar la operación. Revisa el registro de SGCE.') . ' Folio ' . $Codigo . '.';
} finally {
    if ($Bloqueo !== null) {
        try { $Pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$Bloqueo]); } catch (Throwable $Ignorado) {}
    }
}

$pantalla = $Pantalla;
require $Componentes . '/vista.php';
