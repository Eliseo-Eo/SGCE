<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

/** Seguimiento de actividad con datos mínimos: no almacena tokens, IP ni agente de usuario en claro. */

function SgceActividadEsquemaDisponible(PDO $Pdo): bool {
    try {
        return SgceDbTablaExiste($Pdo, 'UsuariosSesionesActividad')
            && SgceDbTablaExiste($Pdo, 'UsuariosActividadDiaria');
    } catch (Throwable $E) {
        return false;
    }
}

function SgceActividadClaveSesion(string $TokenHash): string {
    $TokenHash = trim($TokenHash);
    return $TokenHash === '' ? '' : hash('sha256', 'SGCE-ACTIVIDAD|' . $TokenHash);
}

function SgceActividadHashPrivado(string $Valor): ?string {
    $Valor = trim($Valor);
    if ($Valor === '') { return null; }
    $Llave = defined('SGCE_BACKUP_SIGNING_KEY') ? trim((string)SGCE_BACKUP_SIGNING_KEY) : '';
    // Sin una llave privada no se conserva el dato; un hash simple de IPv4 sería enumerable.
    return $Llave !== '' ? hash_hmac('sha256', $Valor, $Llave) : null;
}

function SgceActividadRutaActual(?string $Ruta = null): string {
    $Ruta = $Ruta ?? (string)($_SERVER['SCRIPT_NAME'] ?? '');
    $Ruta = basename(parse_url($Ruta, PHP_URL_PATH) ?: '');
    return mb_substr($Ruta, 0, 120, 'UTF-8');
}

function SgceActividadIniciarSesion(PDO $Pdo, int $UsuarioId, string $TokenHash, ?string $Ruta = null): void {
    if ($UsuarioId <= 0 || !SgceActividadEsquemaDisponible($Pdo)) { return; }
    $Clave = SgceActividadClaveSesion($TokenHash);
    if ($Clave === '') { return; }
    $TransaccionPropia = !$Pdo->inTransaction();
    try {
        if ($TransaccionPropia) {
            // Evita bloquear el hueco donde se inserta el primer acceso de otros usuarios.
            $Pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $Pdo->beginTransaction();
        }

        // Serializa el registro de un mismo usuario y descarta un acceso ya sustituido.
        $Sesion = $Pdo->prepare('SELECT SessionToken FROM Usuarios WHERE Id=? AND Activo=1 AND SessionTokenExpira>=NOW() FOR UPDATE');
        $Sesion->execute([$UsuarioId]);
        $TokenVigente = $Sesion->fetchColumn();
        if (!is_string($TokenVigente) || !hash_equals($TokenVigente, $TokenHash)) {
            if ($TransaccionPropia) { $Pdo->rollBack(); }
            return;
        }

        $Registrada = $Pdo->prepare('SELECT 1 FROM UsuariosSesionesActividad WHERE ClaveSesion=? AND UsuarioId=?');
        $Registrada->execute([$Clave, $UsuarioId]);
        if ($Registrada->fetchColumn()) {
            if ($TransaccionPropia) { $Pdo->commit(); }
            return;
        }

        $Cerrar = $Pdo->prepare("UPDATE UsuariosSesionesActividad SET Estado='REEMPLAZADA', Fin=COALESCE(Fin,NOW()) WHERE UsuarioId=? AND Estado='ACTIVA'");
        $Cerrar->execute([$UsuarioId]);
        $Stmt = $Pdo->prepare("INSERT INTO UsuariosSesionesActividad (UsuarioId,ClaveSesion,Inicio,UltimaActividad,Estado,UltimaRuta,IpHash,UserAgentHash) VALUES (?,?,NOW(),NOW(),'ACTIVA',?,?,?) ON DUPLICATE KEY UPDATE UsuarioId=VALUES(UsuarioId), Inicio=NOW(), UltimaActividad=NOW(), Fin=NULL, Estado='ACTIVA', UltimaRuta=VALUES(UltimaRuta), IpHash=VALUES(IpHash), UserAgentHash=VALUES(UserAgentHash)");
        $Stmt->execute([
            $UsuarioId, $Clave, SgceActividadRutaActual($Ruta),
            SgceActividadHashPrivado((string)($_SERVER['REMOTE_ADDR'] ?? '')),
            SgceActividadHashPrivado((string)($_SERVER['HTTP_USER_AGENT'] ?? '')),
        ]);
        $Diario = $Pdo->prepare("INSERT INTO UsuariosActividadDiaria (Fecha,UsuarioId,PrimerAcceso,UltimaActividad,SegundosActivos,IniciosSesion,Pulsos) VALUES (?,?,NOW(),NOW(),0,1,0) ON DUPLICATE KEY UPDATE UltimaActividad=NOW(), IniciosSesion=IniciosSesion+1");
        $Diario->execute([date('Y-m-d'), $UsuarioId]);
        if ($TransaccionPropia) { $Pdo->commit(); }
    } catch (Throwable $E) {
        if ($TransaccionPropia && $Pdo->inTransaction()) { $Pdo->rollBack(); }
        if (function_exists('SgceRegistrarErrorTecnico')) { SgceRegistrarErrorTecnico('ACTIVIDAD_INICIAR', $E); }
    }
}

function SgceActividadTocar(PDO $Pdo, int $UsuarioId, string $TokenHash, ?string $Ruta = null): void {
    if (defined('SGCE_PRUEBA_SOLO_LECTURA') || $UsuarioId <= 0 || !SgceActividadEsquemaDisponible($Pdo)) { return; }
    $Clave = SgceActividadClaveSesion($TokenHash);
    if ($Clave === '') { return; }
    try {
        $RutaSegura = SgceActividadRutaActual($Ruta);
        $Stmt = $Pdo->prepare("UPDATE UsuariosSesionesActividad SET UltimaActividad=NOW(), Estado='ACTIVA', Fin=NULL, UltimaRuta=? WHERE ClaveSesion=? AND UsuarioId=? AND (UltimaActividad < DATE_SUB(NOW(), INTERVAL 55 SECOND) OR Estado<>'ACTIVA')");
        $Stmt->execute([$RutaSegura, $Clave, $UsuarioId]);
        if ($Stmt->rowCount() === 0) {
            $Existe = $Pdo->prepare('SELECT 1 FROM UsuariosSesionesActividad WHERE ClaveSesion=? AND UsuarioId=? LIMIT 1');
            $Existe->execute([$Clave,$UsuarioId]);
            if (!$Existe->fetchColumn()) {
                SgceActividadIniciarSesion($Pdo,$UsuarioId,$TokenHash,$RutaSegura);
            }
            return;
        }
        $Diario = $Pdo->prepare("INSERT INTO UsuariosActividadDiaria (Fecha,UsuarioId,PrimerAcceso,UltimaActividad,SegundosActivos,IniciosSesion,Pulsos) VALUES (?,?,NOW(),NOW(),60,0,1) ON DUPLICATE KEY UPDATE UltimaActividad=NOW(), SegundosActivos=SegundosActivos+60, Pulsos=Pulsos+1");
        $Diario->execute([date('Y-m-d'), $UsuarioId]);
    } catch (Throwable $E) {
        if (function_exists('SgceRegistrarErrorTecnico')) { SgceRegistrarErrorTecnico('ACTIVIDAD_PULSO', $E); }
    }
}

function SgceActividadCerrarSesion(PDO $Pdo, string $TokenHash): void {
    if (!SgceActividadEsquemaDisponible($Pdo)) { return; }
    $Clave = SgceActividadClaveSesion($TokenHash);
    if ($Clave === '') { return; }
    try {
        $Stmt = $Pdo->prepare("UPDATE UsuariosSesionesActividad SET Estado='CERRADA', Fin=NOW(), UltimaActividad=NOW() WHERE ClaveSesion=? AND Estado IN ('ACTIVA','EXPIRADA')");
        $Stmt->execute([$Clave]);
    } catch (Throwable $E) {}
}

function SgceActividadCerrarExpiradas(PDO $Pdo, int $Minutos = 10): int {
    if (!SgceActividadEsquemaDisponible($Pdo)) { return 0; }
    $Minutos = max(3, min(120, $Minutos));
    $Stmt = $Pdo->prepare("UPDATE UsuariosSesionesActividad SET Estado='EXPIRADA', Fin=COALESCE(Fin,UltimaActividad) WHERE Estado='ACTIVA' AND UltimaActividad < DATE_SUB(NOW(), INTERVAL ? MINUTE)");
    $Stmt->bindValue(1, $Minutos, PDO::PARAM_INT);
    $Stmt->execute();
    return (int)$Stmt->rowCount();
}

function SgceActividadConteosActuales(PDO $Pdo): array {
    $Salida = ['EnLinea'=>0,'Inactivos'=>0];
    if (!SgceActividadEsquemaDisponible($Pdo)) { return $Salida; }
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $EnLinea = max(1, min(10, (int)($Cfg['ActividadEnLineaMinutos'] ?? 3)));
    $Inactivo = max($EnLinea + 1, min(120, (int)($Cfg['ActividadInactivaMinutos'] ?? 10)));
    $Stmt = $Pdo->prepare("SELECT COUNT(DISTINCT CASE WHEN UltimaActividad>=DATE_SUB(NOW(), INTERVAL ? MINUTE) THEN UsuarioId END) EnLinea, COUNT(DISTINCT CASE WHEN UltimaActividad<DATE_SUB(NOW(), INTERVAL ? MINUTE) AND UltimaActividad>=DATE_SUB(NOW(), INTERVAL ? MINUTE) THEN UsuarioId END) Inactivos FROM UsuariosSesionesActividad WHERE Estado='ACTIVA'");
    $Stmt->execute([$EnLinea,$EnLinea,$Inactivo]);
    $Fila = $Stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    return ['EnLinea'=>(int)($Fila['EnLinea'] ?? 0),'Inactivos'=>(int)($Fila['Inactivos'] ?? 0)];
}

function SgceActividadMarcadorHtml(): string {
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['UsuarioId'])) { return ''; }
    return '<span hidden data-sgce-actividad="1" data-sgce-actividad-url="ActividadPing.php" data-sgce-actividad-csrf="' . HGlobal(ObtenerCsrfToken()) . '"></span>';
}
