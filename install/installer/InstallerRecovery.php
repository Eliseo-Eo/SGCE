<?php
if (!defined('SGCE_INSTALLER')) { http_response_code(404); exit; }

function InstalarTomarBloqueoLocal() {
    $Ruta = \Sgce\Foundation\Path::storage('locks/instalacion.en-curso.lock');
    $Bloqueo = @fopen($Ruta, 'c');
    if ($Bloqueo === false || !flock($Bloqueo, LOCK_EX | LOCK_NB)) {
        if (is_resource($Bloqueo)) { fclose($Bloqueo); }
        throw new InstalarMensajeUsuario('No fue posible tomar el bloqueo de instalación. Comprueba permisos o espera a que termine otro intento.');
    }
    clearstatcache();
    return $Bloqueo;
}

function InstalarTomarBloqueoBase(PDO $Pdo): void {
    $Base = (string)$Pdo->query('SELECT DATABASE()')->fetchColumn();
    $Stmt = $Pdo->prepare('SELECT GET_LOCK(?, 0)');
    $Stmt->execute(['sgce:instalar:' . substr(hash('sha256', strtolower($Base)), 0, 40)]);
    if ($Base === '' || (int)$Stmt->fetchColumn() !== 1) {
        throw new InstalarMensajeUsuario('Hay otra instalación usando esta base de datos.');
    }
}

function InstalarVerificarBaseParaReparacion(PDO $Pdo, string $SqlFile, string $Version): void {
    $Sql = file_get_contents($SqlFile);
    if ($Sql === false) { throw new InstalarMensajeUsuario('No se encontró el esquema incluido con esta versión de SGCE.'); }

    $Esperadas = [];
    foreach (InstalarSepararSql($Sql) as $Sentencia) {
        if (!preg_match('/^CREATE\s+TABLE\s+`?([A-Za-z0-9_]+)`?\s*(?:\(|LIKE\s)/i', $Sentencia, $Nombre)) {
            throw new InstalarMensajeUsuario('No fue posible comprobar el esquema incluido con esta versión de SGCE.');
        }
        $Esperadas[] = $Nombre[1];
    }
    $Existentes = $Pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    $Faltantes = array_diff($Esperadas, $Existentes);
    if ($Esperadas === [] || $Faltantes !== []) {
        throw new InstalarMensajeUsuario('La estructura está incompleta. Restaura una copia verificada de la base desde el panel del alojamiento.');
    }
    $VersionBase = $Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'VersionSistema'")->fetchColumn();
    if ($VersionBase !== $Version) {
        throw new InstalarMensajeUsuario('La versión de la base difiere del código. Verifica el parche correspondiente antes de reactivar.');
    }

    $Admin = $Pdo->query("SELECT 1 FROM Usuarios WHERE Rol = 'admin' AND Activo = 1 AND Password IS NOT NULL AND Password <> '' LIMIT 1")->fetchColumn();
    $Ciclo = $Pdo->query('SELECT 1 FROM CiclosEscolares WHERE Activo = 1 LIMIT 1')->fetchColumn();
    if ($Admin === false || $Ciclo === false) {
        throw new InstalarMensajeUsuario('Faltan datos iniciales de administración o del ciclo escolar. Conserva el respaldo y completa la recuperación antes de reactivar.');
    }
}

function InstalarRutaClaveRecuperacion(): ?string {
    $DocumentRoot = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
    $RaizPublica = str_starts_with($DocumentRoot, '/') ? realpath($DocumentRoot) : false;
    if ($RaizPublica === false || dirname($RaizPublica) === $RaizPublica) {
        return null;
    }

    $CarpetaPrivada = dirname($RaizPublica) . '/sgce_private';
    if (realpath($CarpetaPrivada) !== $CarpetaPrivada) {
        return null;
    }
    return $CarpetaPrivada . '/recuperar-instalacion.txt';
}

function InstalarAtenderRecuperacionWeb(bool $Enviar): never {
    $Estado = \Sgce\Foundation\EstadoInstalacion::REPARACION;
    $Codigo = 503;
    $Mensaje = '';
    try {
        if ($Enviar) {
            $Clave = $_POST['ClaveRecuperacion'] ?? '';
            $RutaClave = InstalarRutaClaveRecuperacion();
            $Guardada = $RutaClave !== null && is_file($RutaClave) && !is_link($RutaClave)
                ? @file_get_contents($RutaClave, false, null, 0, 130)
                : false;
            if (!InstalarValidarCsrf($_POST['InstalarCsrfToken'] ?? '')
                || !is_string($Clave) || !preg_match('/^[0-9a-zA-Z_-]{32,128}$/D', $Clave)
                || !is_string($Guardada) || !hash_equals(trim($Guardada), $Clave)) {
                $Codigo = 403;
                throw new InstalarMensajeUsuario('No se pudo validar la solicitud. Comprueba la clave privada y vuelve a abrir esta pantalla.');
            }

            $Bloqueo = InstalarTomarBloqueoLocal();
            if (\Sgce\Foundation\EstadoInstalacion::mantenimientoActivo()) {
                \Sgce\Foundation\EstadoInstalacion::responder(\Sgce\Foundation\EstadoInstalacion::MANTENIMIENTO);
            }
            if (\Sgce\Foundation\EstadoInstalacion::estado() !== $Estado
                || !\Sgce\Foundation\EntradasConfiguracion::identificada()
                || file_exists(\Sgce\Foundation\Path::storage('install.lock'))
                || is_link(\Sgce\Foundation\Path::storage('install.lock'))) {
                throw new InstalarMensajeUsuario('Restaura la configuración privada desde el panel del alojamiento y vuelve a comprobar el acceso.');
            }

            $Config = require InstalarRutaRaizAplicacion() . '/config/database.php';
            $Pdo = InstalarCrearConexionMysql(SgceMysqlDsn($Config), $Config['username'], $Config['password']);
            InstalarTomarBloqueoBase($Pdo);
            InstalarVerificarBaseParaReparacion($Pdo, InstalarRutaInstalador() . '/SGCE.sql', (string)SGCE_VERSION);
            InstalarEscribirArchivoSeguro(\Sgce\Foundation\Path::storage('install.lock'), 'SGCE REACTIVADO: ' . date('c') . PHP_EOL);
            @unlink(\Sgce\Foundation\Path::storage('install.pending'));
            @unlink($RutaClave);
            $_SESSION = [];
            session_destroy();
            header('Location: ' . (\Sgce\Foundation\EstadoInstalacion::ruta('index.php') ?? 'index.php'), true, 303);
            exit;
        }
    } catch (InstalarMensajeUsuario $Error) {
        $Mensaje = $Error->getMessage();
    } catch (Throwable $Error) {
        InstalarRegistrarError($Error, 'RECUPERACION_WEB');
        $Mensaje = 'No se pudo comprobar la recuperación. Verifica la configuración privada, la base y los permisos.';
    } finally {
        if (isset($Bloqueo)) { fclose($Bloqueo); }
    }

    \Sgce\Foundation\EstadoInstalacion::responder($Estado, $Codigo, [
        'csrf' => InstalarCsrfToken(),
        'mensaje' => $Mensaje,
    ]);
}
