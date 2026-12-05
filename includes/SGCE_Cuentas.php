<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceCuentaSeguridadEsquemaDisponible(PDO $Pdo): bool {
    static $Disponible;
    $Disponible ??= new WeakMap();
    if (isset($Disponible[$Pdo])) { return $Disponible[$Pdo]; }

    try {
        $Stmt = $Pdo->query("SELECT COUNT(*) = 5 AND EXISTS (
                SELECT 1 FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'UsuariosTokensSeguridad'
            )
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Usuarios'
            AND COLUMN_NAME IN ('Correo', 'CorreoPendiente', 'CorreoVerificadoEn', 'DebeCompletarCuenta', 'PasswordCambiadaEn')");
        return $Disponible[$Pdo] = (bool)$Stmt->fetchColumn();
    } catch (Exception $E) {
        return $Disponible[$Pdo] = false;
    }
}

function SgceCuentaRequiereActivacion($Usuario): bool {
    return is_array($Usuario) && (int)($Usuario['DebeCompletarCuenta'] ?? 0) === 1;
}

function SgceCuentaCorreoVerificado($Usuario): bool {
    return is_array($Usuario)
        && trim((string)($Usuario['Correo'] ?? '')) !== ''
        && !empty($Usuario['CorreoVerificadoEn']);
}

function SgceCuentaCorreoMascara(string $Correo): string {
    $Correo = trim($Correo);
    if (!filter_var($Correo, FILTER_VALIDATE_EMAIL)) { return 'SIN CORREO VERIFICADO'; }
    [$Local, $Dominio] = array_pad(explode('@', $Correo, 2), 2, '');
    $Len = strlen($Local);
    if ($Len <= 1) { $LocalMasc = '*'; }
    elseif ($Len === 2) { $LocalMasc = substr($Local, 0, 1) . '*'; }
    else { $LocalMasc = substr($Local, 0, 1) . str_repeat('*', max(3, min(8, $Len - 2))) . substr($Local, -1); }
    return $LocalMasc . '@' . $Dominio;
}

function SgceCuentaPerfilEtiqueta(array $Usuario): string {
    $Username = strtoupper(trim((string)($Usuario['Username'] ?? '')));
    if (str_starts_with($Username, 'DOCENTE_')) { return 'DOCENTE'; }
    if (str_starts_with($Username, 'COORDINADOR_')) { return 'COORDINADOR'; }
    if (str_starts_with($Username, 'ADMINISTRATIVO_')) { return 'ADMINISTRATIVO'; }
    $Rol = SgceNormalizarRolSistema((string)($Usuario['Rol'] ?? ''));
    if ($Rol === 'admin') { return 'ADMINISTRADOR'; }
    if ($Rol === 'maestro') { return 'DOCENTE'; }
    if ($Rol === 'administrativo') { return 'ADMINISTRATIVO'; }
    return strtoupper($Rol !== '' ? $Rol : 'USUARIO');
}

function SgceCuentaTipoTokenValido(string $Tipo): bool {
    return in_array($Tipo, ['ACTIVACION','RECUPERAR_PASSWORD','CAMBIAR_PASSWORD','CAMBIAR_CORREO'], true);
}

function SgceCuentaTokenHash(string $Token): string {
    $Token = strtolower(trim($Token));
    if (!preg_match('/^[a-f0-9]{64}$/', $Token)) { return ''; }
    return hash('sha256', $Token);
}

function SgceCuentaPuedeEmitirToken(PDO $Pdo, int $UsuarioId, string $Tipo, int $Maximo = 3, int $VentanaMinutos = 60): bool {
    if ($UsuarioId <= 0 || !SgceCuentaTipoTokenValido($Tipo)) { return false; }
    $Maximo = max(1, min(20, $Maximo));
    $VentanaMinutos = max(5, min(1440, $VentanaMinutos));
    // En activación contamos únicamente enlaces todavía vigentes. Las
    // solicitudes antiguas que ya fueron invalidadas (por ejemplo por reenvíos
    // de versiones anteriores) no deben bloquear al docente durante una hora.
    $FiltroVigente = $Tipo === 'ACTIVACION' ? ' AND UsadoEn IS NULL AND ExpiraEn >= NOW()' : '';
    $Stmt = $Pdo->prepare('SELECT COUNT(*) FROM UsuariosTokensSeguridad WHERE UsuarioId = ? AND Tipo = ? AND FechaCreacion >= DATE_SUB(NOW(), INTERVAL ? MINUTE)' . $FiltroVigente);
    $Stmt->bindValue(1, $UsuarioId, PDO::PARAM_INT);
    $Stmt->bindValue(2, $Tipo, PDO::PARAM_STR);
    $Stmt->bindValue(3, $VentanaMinutos, PDO::PARAM_INT);
    $Stmt->execute();
    return (int)$Stmt->fetchColumn() < $Maximo;
}

function SgceCuentaTokenCrear(PDO $Pdo, int $UsuarioId, string $Tipo, string $CorreoDestino, int $Minutos, bool $InvalidarPrevios = true): array {
    if ($UsuarioId <= 0 || !SgceCuentaTipoTokenValido($Tipo)) { throw new InvalidArgumentException('Solicitud de seguridad inválida.'); }
    $CorreoDestino = trim($CorreoDestino);
    if (!filter_var($CorreoDestino, FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('El correo electrónico no es válido.'); }
    $Minutos = max(5, min(1440, $Minutos));

    // Para activación permitimos que varios enlaces recientes del mismo correo
    // convivan hasta que uno se complete. Esto evita que un segundo clic o un
    // reenvío deje inválido el mensaje anterior antes de que el docente lo abra.
    if ($InvalidarPrevios) {
        $Pdo->prepare('UPDATE UsuariosTokensSeguridad SET UsadoEn = NOW() WHERE UsuarioId = ? AND Tipo = ? AND UsadoEn IS NULL')->execute([$UsuarioId, $Tipo]);
    }
    $Token = bin2hex(random_bytes(32));
    $Hash = hash('sha256', $Token);
    // La vigencia se calcula con el reloj de MariaDB. Así creación,
    // validación y limpieza usan la misma referencia temporal aunque PHP y
    // MySQL tengan configuraciones de zona horaria diferentes.
    $Stmt = $Pdo->prepare('INSERT INTO UsuariosTokensSeguridad (UsuarioId, Tipo, TokenHash, CorreoDestino, ExpiraEn, IpSolicitud) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), ?)');
    $Stmt->bindValue(1, $UsuarioId, PDO::PARAM_INT);
    $Stmt->bindValue(2, $Tipo, PDO::PARAM_STR);
    $Stmt->bindValue(3, $Hash, PDO::PARAM_STR);
    $Stmt->bindValue(4, $CorreoDestino, PDO::PARAM_STR);
    $Stmt->bindValue(5, $Minutos, PDO::PARAM_INT);
    $Stmt->bindValue(6, ObtenerIpCliente(), PDO::PARAM_STR);
    $Stmt->execute();
    $TokenId = (int)$Pdo->lastInsertId();
    $StmtExpira = $Pdo->prepare('SELECT ExpiraEn FROM UsuariosTokensSeguridad WHERE Id = ? LIMIT 1');
    $StmtExpira->execute([$TokenId]);
    $Expira = (string)$StmtExpira->fetchColumn();
    return ['Id'=>$TokenId,'Token'=>$Token,'ExpiraEn'=>$Expira,'CorreoDestino'=>$CorreoDestino,'Tipo'=>$Tipo];
}

function SgceCuentaTokenInvalidar(PDO $Pdo, int $TokenId): void {
    if ($TokenId <= 0) { return; }
    $Pdo->prepare('UPDATE UsuariosTokensSeguridad SET UsadoEn = COALESCE(UsadoEn, NOW()) WHERE Id = ?')->execute([$TokenId]);
}

function SgceCuentaTokenActivacionReciente(PDO $Pdo, int $UsuarioId, string $CorreoDestino, int $Segundos = 20): bool {
    if ($UsuarioId <= 0 || !filter_var($CorreoDestino, FILTER_VALIDATE_EMAIL)) { return false; }
    $Segundos = max(5, min(120, $Segundos));
    $Sql = "SELECT COUNT(*) FROM UsuariosTokensSeguridad
            WHERE UsuarioId = ? AND Tipo = 'ACTIVACION' AND CorreoDestino = ?
              AND UsadoEn IS NULL AND ExpiraEn >= NOW()
              AND FechaCreacion >= DATE_SUB(NOW(), INTERVAL {$Segundos} SECOND)";
    $Stmt = $Pdo->prepare($Sql);
    $Stmt->execute([$UsuarioId, trim($CorreoDestino)]);
    return (int)$Stmt->fetchColumn() > 0;
}

function SgceCuentaTokenDiagnosticar(PDO $Pdo, string $Token): array {
    $Hash = SgceCuentaTokenHash($Token);
    if ($Hash === '') { return ['Estado'=>'FORMATO_INVALIDO','Info'=>null]; }
    $Stmt = $Pdo->prepare('SELECT T.Id AS TokenId, T.UsuarioId, T.Tipo, T.CorreoDestino, T.ExpiraEn, T.UsadoEn, T.FechaCreacion, CASE WHEN T.ExpiraEn < NOW() THEN 1 ELSE 0 END AS EstaVencido, U.Username, U.NombreCompleto, U.Rol, U.Activo, U.CorreoPendiente FROM UsuariosTokensSeguridad T INNER JOIN Usuarios U ON U.Id = T.UsuarioId WHERE T.TokenHash = ? LIMIT 1');
    $Stmt->execute([$Hash]);
    $Row = $Stmt->fetch();
    if (!$Row) { return ['Estado'=>'NO_ENCONTRADO','Info'=>null]; }
    if ((int)($Row['Activo'] ?? 0) !== 1) { return ['Estado'=>'USUARIO_INACTIVO','Info'=>$Row]; }
    if (!empty($Row['UsadoEn'])) { return ['Estado'=>'USADO_O_INVALIDADO','Info'=>$Row]; }
    if ((int)($Row['EstaVencido'] ?? 0) === 1) { return ['Estado'=>'VENCIDO','Info'=>$Row]; }
    if ((string)($Row['Tipo'] ?? '') === 'ACTIVACION') {
        $Pendiente = trim((string)($Row['CorreoPendiente'] ?? ''));
        if ($Pendiente === '' || strcasecmp($Pendiente, (string)($Row['CorreoDestino'] ?? '')) !== 0) {
            return ['Estado'=>'CORREO_PENDIENTE_CAMBIO','Info'=>$Row];
        }
    }
    return ['Estado'=>'VALIDO','Info'=>$Row];
}

function SgceCuentaRegistrarTokenRechazado(PDO $Pdo, array $Diagnostico): void {
    $Estado = (string)($Diagnostico['Estado'] ?? 'DESCONOCIDO');
    $Info = is_array($Diagnostico['Info'] ?? null) ? $Diagnostico['Info'] : null;
    if (!$Info || empty($Info['UsuarioId'])) { return; }
    $Usuario = [
        'Id'=>(int)$Info['UsuarioId'],
        'Username'=>(string)($Info['Username'] ?? ''),
        'NombreCompleto'=>(string)($Info['NombreCompleto'] ?? ''),
        'Rol'=>(string)($Info['Rol'] ?? ''),
    ];
    RegistrarBitacora($Pdo, $Usuario, 'ENLACE_SEGURIDAD_RECHAZADO', 'Usuarios', (int)$Info['UsuarioId'], 'TIPO=' . (string)($Info['Tipo'] ?? '') . ' · ESTADO=' . $Estado);
}

function SgceCuentaTokenObtener(PDO $Pdo, string $Token, ?string $Tipo = null): ?array {
    $Hash = SgceCuentaTokenHash($Token);
    if ($Hash === '') { return null; }
    $Params = [$Hash];
    $SqlTipo = '';
    if ($Tipo !== null) {
        if (!SgceCuentaTipoTokenValido($Tipo)) { return null; }
        $SqlTipo = ' AND T.Tipo = ?';
        $Params[] = $Tipo;
    }
    $Stmt = $Pdo->prepare("SELECT T.Id AS TokenId, T.UsuarioId, T.Tipo, T.CorreoDestino, T.ExpiraEn, T.UsadoEn, U.Username, U.NombreCompleto, U.Rol, U.Activo, U.Correo, U.CorreoPendiente, U.CorreoVerificadoEn, U.DebeCompletarCuenta FROM UsuariosTokensSeguridad T INNER JOIN Usuarios U ON U.Id = T.UsuarioId WHERE T.TokenHash = ? {$SqlTipo} AND T.UsadoEn IS NULL AND T.ExpiraEn >= NOW() LIMIT 1");
    $Stmt->execute($Params);
    $Row = $Stmt->fetch();
    if (!$Row || (int)$Row['Activo'] !== 1) { return null; }
    return $Row;
}

function SgceCuentaTokenBloquear(PDO $Pdo, string $Token, string $Tipo): ?array {
    $Hash = SgceCuentaTokenHash($Token);
    if ($Hash === '' || !SgceCuentaTipoTokenValido($Tipo)) { return null; }
    $Stmt = $Pdo->prepare('SELECT T.Id AS TokenId, T.UsuarioId, T.Tipo, T.CorreoDestino, T.ExpiraEn, T.UsadoEn, U.Username, U.NombreCompleto, U.Rol, U.Activo, U.Password AS PasswordHash, U.Correo, U.CorreoPendiente, U.CorreoVerificadoEn, U.DebeCompletarCuenta FROM UsuariosTokensSeguridad T INNER JOIN Usuarios U ON U.Id = T.UsuarioId WHERE T.TokenHash = ? AND T.Tipo = ? AND T.UsadoEn IS NULL AND T.ExpiraEn >= NOW() LIMIT 1 FOR UPDATE');
    $Stmt->execute([$Hash, $Tipo]);
    $Row = $Stmt->fetch();
    if (!$Row || (int)$Row['Activo'] !== 1) { return null; }
    return $Row;
}

function SgceCuentaInvalidarTokensUsuario(PDO $Pdo, int $UsuarioId, ?int $ExceptoTokenId = null): void {
    if ($UsuarioId <= 0) { return; }
    if ($ExceptoTokenId !== null && $ExceptoTokenId > 0) {
        $Pdo->prepare('UPDATE UsuariosTokensSeguridad SET UsadoEn = COALESCE(UsadoEn, NOW()) WHERE UsuarioId = ? AND Id <> ? AND UsadoEn IS NULL')->execute([$UsuarioId, $ExceptoTokenId]);
    } else {
        $Pdo->prepare('UPDATE UsuariosTokensSeguridad SET UsadoEn = COALESCE(UsadoEn, NOW()) WHERE UsuarioId = ? AND UsadoEn IS NULL')->execute([$UsuarioId]);
    }
}

function SgceCuentaUsuarioPorId(PDO $Pdo, int $UsuarioId): ?array {
    if ($UsuarioId <= 0) { return null; }
    $Stmt = $Pdo->prepare('SELECT Id, Username, NombreCompleto, Rol, Activo, Correo, CorreoPendiente, CorreoVerificadoEn, DebeCompletarCuenta, PasswordCambiadaEn FROM Usuarios WHERE Id = ? LIMIT 1');
    $Stmt->execute([$UsuarioId]);
    $Row = $Stmt->fetch();
    return $Row ?: null;
}

function SgceCuentaPasswordActualValida(PDO $Pdo, int $UsuarioId, string $Password): bool {
    if ($UsuarioId <= 0 || $Password === '') { return false; }
    $Stmt = $Pdo->prepare('SELECT Password FROM Usuarios WHERE Id = ? AND Activo = 1 LIMIT 1');
    $Stmt->execute([$UsuarioId]);
    $Hash = $Stmt->fetchColumn();
    return is_string($Hash) && SgcePasswordVerify($Password, $Hash);
}

function SgceCuentaHtmlSaludo(array $Usuario): string {
    return '<p>Hola <strong>' . HGlobal((string)($Usuario['NombreCompleto'] ?? 'usuario')) . '</strong>.</p>';
}

function SgceCuentaEnviarActivacion(PDO $Pdo, array $Usuario, string $Correo): void {
    $UsuarioId = (int)($Usuario['Id'] ?? 0);
    $Correo = trim($Correo);
    if (!filter_var($Correo, FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('Escribe un correo electrónico válido.'); }
    if ($UsuarioId <= 0) { throw new InvalidArgumentException('Usuario inválido.'); }

    $LockNombre = 'sgce:cuenta:activacion:' . $UsuarioId;
    $Lock = false;
    $TokenInfo = null;
    $CorreoPendienteAnterior = null;
    try {
        $StmtLock = $Pdo->prepare('SELECT GET_LOCK(?, 5)');
        $StmtLock->execute([$LockNombre]);
        $Lock = ((string)$StmtLock->fetchColumn() === '1');
        if (!$Lock) { throw new RuntimeException('Hay otra solicitud de activación en proceso. Espera unos segundos e intenta nuevamente.'); }

        // Un doble clic no debe generar dos correos ni invalidar el primero.
        if (SgceCuentaTokenActivacionReciente($Pdo, $UsuarioId, $Correo, 20)) {
            throw new RuntimeException('Ya enviamos un enlace a ese correo hace unos segundos. Revisa tu bandeja antes de solicitar otro.');
        }

        $StmtAnterior = $Pdo->prepare('SELECT CorreoPendiente FROM Usuarios WHERE Id = ? AND Activo = 1 LIMIT 1');
        $StmtAnterior->execute([$UsuarioId]);
        $ValorAnterior = $StmtAnterior->fetchColumn();
        $CorreoPendienteAnterior = $ValorAnterior === false ? null : ($ValorAnterior === null ? null : (string)$ValorAnterior);

        $Pdo->beginTransaction();
        $Pdo->prepare('UPDATE Usuarios SET CorreoPendiente = ? WHERE Id = ? AND Activo = 1')->execute([$Correo, $UsuarioId]);
        // En ACTIVACION no se matan enlaces anteriores del mismo correo. Todos
        // quedarán invalidados en bloque cuando uno complete la activación.
        $TokenInfo = SgceCuentaTokenCrear($Pdo, $UsuarioId, 'ACTIVACION', $Correo, 1440, false);
        $Pdo->commit();

        try {
            // El tipo se obtiene del registro del token; no dependemos de un
            // parámetro adicional que clientes de correo puedan alterar.
            $Url = SgceUrlSistema($Pdo, 'RestablecerPassword.php', ['token'=>$TokenInfo['Token']]);
            $Contenido = SgceCuentaHtmlSaludo($Usuario)
                . '<p>Confirma que este correo pertenece a la cuenta <strong>' . HGlobal((string)$Usuario['Username']) . '</strong> (perfil <strong>' . HGlobal(SgceCuentaPerfilEtiqueta($Usuario)) . '</strong>) y crea tu contraseña personal.</p>'
                . '<p>Este enlace vence en <strong>24 horas</strong>. Si solicitaste más de uno, cualquiera de los enlaces vigentes para este mismo correo funcionará hasta que completes la activación.</p>'
                . SgceCorreoBoton($Url, 'VERIFICAR CORREO Y ACTIVAR CUENTA');
            SgceCorreoEnviar($Pdo, $Correo, 'Activa tu cuenta SGCE', SgceCorreoPlantilla($Pdo, 'Activa tu cuenta', $Contenido));
        } catch (Throwable $EnvioError) {
            if (is_array($TokenInfo) && !empty($TokenInfo['Id'])) {
                try { SgceCuentaTokenInvalidar($Pdo, (int)$TokenInfo['Id']); } catch (Throwable $Ignore) {}
            }
            // Si el envío falla, restauramos el correo pendiente anterior solo
            // si ninguna solicitud más nueva lo cambió mientras tanto.
            try {
                $StmtRestaurar = $Pdo->prepare('UPDATE Usuarios SET CorreoPendiente = ? WHERE Id = ? AND Activo = 1 AND CorreoPendiente = ?');
                $StmtRestaurar->execute([$CorreoPendienteAnterior, $UsuarioId, $Correo]);
            } catch (Throwable $Ignore) {}
            throw $EnvioError;
        }

        RegistrarBitacora($Pdo, $Usuario, 'ENVIAR_ACTIVACION_CUENTA', 'Usuarios', $UsuarioId, 'ENLACE DE ACTIVACIÓN ENVIADO A ' . SgceCuentaCorreoMascara($Correo));
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $E;
    } finally {
        if ($Lock) {
            try {
                $StmtRelease = $Pdo->prepare('SELECT RELEASE_LOCK(?)');
                $StmtRelease->execute([$LockNombre]);
            } catch (Throwable $Ignore) {}
        }
    }
}

function SgceCuentaEnviarRecuperacion(PDO $Pdo, array $Usuario): void {
    $UsuarioId = (int)($Usuario['Id'] ?? 0);
    $Correo = trim((string)($Usuario['Correo'] ?? ''));
    if ($UsuarioId <= 0 || !filter_var($Correo, FILTER_VALIDATE_EMAIL) || empty($Usuario['CorreoVerificadoEn'])) {
        throw new RuntimeException('La cuenta no tiene un correo verificado.');
    }
    $TokenInfo = SgceCuentaTokenCrear($Pdo, $UsuarioId, 'RECUPERAR_PASSWORD', $Correo, 30);
    try {
        $Url = SgceUrlSistema($Pdo, 'RestablecerPassword.php', ['token'=>$TokenInfo['Token']]);
        $Contenido = SgceCuentaHtmlSaludo($Usuario)
            . '<p>Se solicitó restablecer la contraseña de la cuenta <strong>' . HGlobal((string)$Usuario['Username']) . '</strong> (' . HGlobal(SgceCuentaPerfilEtiqueta($Usuario)) . ').</p>'
            . '<p>El enlace vence en <strong>30 minutos</strong> y solo puede utilizarse una vez.</p>'
            . SgceCorreoBoton($Url, 'RESTABLECER CONTRASEÑA');
        SgceCorreoEnviar($Pdo, $Correo, 'Recuperación de contraseña SGCE', SgceCorreoPlantilla($Pdo, 'Recupera tu contraseña', $Contenido));
        RegistrarBitacora($Pdo, $Usuario, 'SOLICITAR_RECUPERACION_PASSWORD', 'Usuarios', $UsuarioId, 'RECUPERACIÓN ENVIADA A CORREO VERIFICADO');
    } catch (Throwable $E) {
        SgceCuentaTokenInvalidar($Pdo, (int)$TokenInfo['Id']);
        throw $E;
    }
}

function SgceCuentaEnviarCambioPassword(PDO $Pdo, array $Usuario): void {
    $UsuarioId = (int)($Usuario['Id'] ?? 0);
    $Correo = trim((string)($Usuario['Correo'] ?? ''));
    if ($UsuarioId <= 0 || !filter_var($Correo, FILTER_VALIDATE_EMAIL) || empty($Usuario['CorreoVerificadoEn'])) {
        throw new RuntimeException('Primero registra y verifica un correo electrónico.');
    }
    $TokenInfo = SgceCuentaTokenCrear($Pdo, $UsuarioId, 'CAMBIAR_PASSWORD', $Correo, 30);
    try {
        $Url = SgceUrlSistema($Pdo, 'RestablecerPassword.php', ['token'=>$TokenInfo['Token']]);
        $Contenido = SgceCuentaHtmlSaludo($Usuario)
            . '<p>Solicitaste cambiar la contraseña de <strong>' . HGlobal((string)$Usuario['Username']) . '</strong> (perfil <strong>' . HGlobal(SgceCuentaPerfilEtiqueta($Usuario)) . '</strong>).</p>'
            . '<p>El enlace vence en <strong>30 minutos</strong>. La contraseña actual seguirá funcionando hasta que completes el cambio.</p>'
            . SgceCorreoBoton($Url, 'CAMBIAR MI CONTRASEÑA');
        SgceCorreoEnviar($Pdo, $Correo, 'Cambio de contraseña SGCE', SgceCorreoPlantilla($Pdo, 'Cambia tu contraseña', $Contenido));
        RegistrarBitacora($Pdo, $Usuario, 'SOLICITAR_CAMBIO_PASSWORD', 'Usuarios', $UsuarioId, 'ENLACE DE CAMBIO DE CONTRASEÑA ENVIADO');
    } catch (Throwable $E) {
        SgceCuentaTokenInvalidar($Pdo, (int)$TokenInfo['Id']);
        throw $E;
    }
}

function SgceCuentaEnviarCambioCorreo(PDO $Pdo, array $Usuario, string $CorreoNuevo): void {
    $UsuarioId = (int)($Usuario['Id'] ?? 0);
    $CorreoNuevo = trim($CorreoNuevo);
    if ($UsuarioId <= 0 || !filter_var($CorreoNuevo, FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('Escribe un correo electrónico válido.'); }
    if (strcasecmp($CorreoNuevo, trim((string)($Usuario['Correo'] ?? ''))) === 0 && !empty($Usuario['CorreoVerificadoEn'])) {
        throw new InvalidArgumentException('Ese correo ya está verificado en esta cuenta.');
    }

    $TokenInfo = null;
    try {
        $Pdo->beginTransaction();
        $Pdo->prepare('UPDATE Usuarios SET CorreoPendiente = ? WHERE Id = ? AND Activo = 1')->execute([$CorreoNuevo, $UsuarioId]);
        $TokenInfo = SgceCuentaTokenCrear($Pdo, $UsuarioId, 'CAMBIAR_CORREO', $CorreoNuevo, 1440);
        $Pdo->commit();

        $Url = SgceUrlSistema($Pdo, 'ConfirmarCorreo.php', ['token'=>$TokenInfo['Token']]);
        $Contenido = SgceCuentaHtmlSaludo($Usuario)
            . '<p>Se solicitó asociar este correo con la cuenta <strong>' . HGlobal((string)$Usuario['Username']) . '</strong> (perfil <strong>' . HGlobal(SgceCuentaPerfilEtiqueta($Usuario)) . '</strong>).</p>'
            . '<p>Tu correo anterior no cambiará hasta que confirmes el nuevo. El enlace vence en <strong>24 horas</strong>.</p>'
            . SgceCorreoBoton($Url, 'CONFIRMAR NUEVO CORREO');
        SgceCorreoEnviar($Pdo, $CorreoNuevo, 'Confirma tu nuevo correo SGCE', SgceCorreoPlantilla($Pdo, 'Confirma tu nuevo correo', $Contenido));
        RegistrarBitacora($Pdo, $Usuario, 'SOLICITAR_CAMBIO_CORREO', 'Usuarios', $UsuarioId, 'VERIFICACIÓN ENVIADA A ' . SgceCuentaCorreoMascara($CorreoNuevo));
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        if (is_array($TokenInfo) && !empty($TokenInfo['Id'])) { try { SgceCuentaTokenInvalidar($Pdo, (int)$TokenInfo['Id']); } catch (Throwable $Ignore) {} }
        throw $E;
    }
}

function SgceCuentaRestablecerPassword(PDO $Pdo, string $Token, string $Tipo, string $Password): array {
    if (!in_array($Tipo, ['ACTIVACION','RECUPERAR_PASSWORD','CAMBIAR_PASSWORD'], true)) { throw new InvalidArgumentException('El enlace no corresponde a un cambio de contraseña válido.'); }
    $Validacion = SgceValidarPasswordFuerte($Password);
    if ($Validacion !== true) { throw new InvalidArgumentException($Validacion); }

    $Pdo->beginTransaction();
    try {
        $Info = SgceCuentaTokenBloquear($Pdo, $Token, $Tipo);
        if (!$Info) { throw new RuntimeException('El enlace es inválido, ya fue utilizado o ha vencido. Solicita uno nuevo.'); }
        $UsuarioId = (int)$Info['UsuarioId'];
        $TokenId = (int)$Info['TokenId'];
        if (!empty($Info['PasswordHash']) && SgcePasswordVerify($Password, (string)$Info['PasswordHash'])) {
            throw new InvalidArgumentException('La nueva contraseña debe ser diferente de la contraseña actual o temporal.');
        }

        if ($Tipo === 'ACTIVACION') {
            $Pendiente = trim((string)($Info['CorreoPendiente'] ?? ''));
            if ($Pendiente === '' || strcasecmp($Pendiente, (string)$Info['CorreoDestino']) !== 0) {
                throw new RuntimeException('El correo pendiente cambió. Solicita un enlace de activación nuevo.');
            }
            $Stmt = $Pdo->prepare('UPDATE Usuarios SET Password = ?, PasswordCambiadaEn = NOW(), Correo = ?, CorreoPendiente = NULL, CorreoVerificadoEn = NOW(), DebeCompletarCuenta = 0, SessionToken = NULL, SessionTokenExpira = NULL WHERE Id = ? AND Activo = 1');
            $Stmt->execute([SgcePasswordHash($Password), (string)$Info['CorreoDestino'], $UsuarioId]);
            $Accion = 'ACTIVAR_CUENTA';
            $Detalle = 'CORREO VERIFICADO Y CONTRASEÑA PERSONAL CREADA';
        } else {
            if (empty($Info['CorreoVerificadoEn']) || strcasecmp(trim((string)$Info['Correo']), (string)$Info['CorreoDestino']) !== 0) {
                throw new RuntimeException('El correo de recuperación ya no coincide con el correo verificado de la cuenta.');
            }
            $Stmt = $Pdo->prepare('UPDATE Usuarios SET Password = ?, PasswordCambiadaEn = NOW(), SessionToken = NULL, SessionTokenExpira = NULL WHERE Id = ? AND Activo = 1');
            $Stmt->execute([SgcePasswordHash($Password), $UsuarioId]);
            $Accion = $Tipo === 'RECUPERAR_PASSWORD' ? 'RECUPERAR_PASSWORD' : 'CAMBIAR_PASSWORD';
            $Detalle = 'CONTRASEÑA ACTUALIZADA MEDIANTE ENLACE DE CORREO VERIFICADO';
        }

        if ($Stmt->rowCount() !== 1) { throw new RuntimeException('No fue posible actualizar la cuenta.'); }
        $Pdo->prepare('UPDATE UsuariosTokensSeguridad SET UsadoEn = NOW() WHERE Id = ? AND UsadoEn IS NULL')->execute([$TokenId]);
        SgceCuentaInvalidarTokensUsuario($Pdo, $UsuarioId, $TokenId);
        $Pdo->commit();

        $UsuarioBitacora = ['Id'=>$UsuarioId,'Username'=>$Info['Username'],'NombreCompleto'=>$Info['NombreCompleto'],'Rol'=>$Info['Rol']];
        RegistrarBitacora($Pdo, $UsuarioBitacora, $Accion, 'Usuarios', $UsuarioId, $Detalle);
        return $UsuarioBitacora;
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $E;
    }
}

function SgceCuentaConfirmarCorreo(PDO $Pdo, string $Token): array {
    $Pdo->beginTransaction();
    try {
        $Info = SgceCuentaTokenBloquear($Pdo, $Token, 'CAMBIAR_CORREO');
        if (!$Info) { throw new RuntimeException('El enlace es inválido, ya fue utilizado o ha vencido. Solicita uno nuevo.'); }
        $Pendiente = trim((string)($Info['CorreoPendiente'] ?? ''));
        if ($Pendiente === '' || strcasecmp($Pendiente, (string)$Info['CorreoDestino']) !== 0) {
            throw new RuntimeException('El correo pendiente cambió. Solicita un enlace nuevo.');
        }
        $UsuarioId = (int)$Info['UsuarioId'];
        $TokenId = (int)$Info['TokenId'];
        $CorreoAnterior = trim((string)($Info['Correo'] ?? ''));
        $Stmt = $Pdo->prepare('UPDATE Usuarios SET Correo = ?, CorreoPendiente = NULL, CorreoVerificadoEn = NOW() WHERE Id = ? AND Activo = 1');
        $Stmt->execute([(string)$Info['CorreoDestino'], $UsuarioId]);
        if ($Stmt->rowCount() !== 1) { throw new RuntimeException('No fue posible actualizar el correo.'); }
        $Pdo->prepare('UPDATE UsuariosTokensSeguridad SET UsadoEn = NOW() WHERE Id = ? AND UsadoEn IS NULL')->execute([$TokenId]);
        $Pdo->prepare("UPDATE UsuariosTokensSeguridad SET UsadoEn = COALESCE(UsadoEn, NOW()) WHERE UsuarioId = ? AND Tipo IN ('CAMBIAR_CORREO','RECUPERAR_PASSWORD','CAMBIAR_PASSWORD') AND UsadoEn IS NULL")->execute([$UsuarioId]);
        $Pdo->commit();
        $UsuarioBitacora = ['Id'=>$UsuarioId,'Username'=>$Info['Username'],'NombreCompleto'=>$Info['NombreCompleto'],'Rol'=>$Info['Rol']];
        RegistrarBitacora($Pdo, $UsuarioBitacora, 'CONFIRMAR_CAMBIO_CORREO', 'Usuarios', $UsuarioId, 'NUEVO CORREO VERIFICADO: ' . SgceCuentaCorreoMascara((string)$Info['CorreoDestino']));
        // Aviso de seguridad al correo anterior. El cambio ya fue confirmado
        // con contraseña actual + enlace en el correo nuevo; un fallo de este
        // aviso informativo no debe revertir la actualización.
        if (filter_var($CorreoAnterior, FILTER_VALIDATE_EMAIL) && strcasecmp($CorreoAnterior, (string)$Info['CorreoDestino']) !== 0) {
            try {
                $ContenidoAviso = SgceCuentaHtmlSaludo($UsuarioBitacora)
                    . '<p>El correo verificado de la cuenta <strong>' . HGlobal((string)$Info['Username']) . '</strong> fue actualizado.</p>'
                    . '<p>Nuevo correo: <strong>' . HGlobal(SgceCuentaCorreoMascara((string)$Info['CorreoDestino'])) . '</strong>.</p>'
                    . '<p>Si no realizaste este cambio, comunícate de inmediato con la administración de tu escuela para reiniciar el acceso.</p>';
                SgceCorreoEnviar($Pdo, $CorreoAnterior, 'Aviso de cambio de correo SGCE', SgceCorreoPlantilla($Pdo, 'Tu correo de recuperación cambió', $ContenidoAviso));
            } catch (Throwable $AvisoError) {
                if (function_exists('SgceRegistrarErrorTecnico')) { SgceRegistrarErrorTecnico('AVISO_CAMBIO_CORREO',$AvisoError); }
            }
        }
        return $UsuarioBitacora;
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $E;
    }
}

function SgceCuentaPasswordTemporal(): string {
    $Mayus = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $Minus = 'abcdefghijkmnopqrstuvwxyz';
    $Numeros = '23456789';
    $Especial = '!@#$%_-';
    $Todo = $Mayus . $Minus . $Numeros . $Especial;
    $Chars = [
        $Mayus[random_int(0, strlen($Mayus)-1)],
        $Minus[random_int(0, strlen($Minus)-1)],
        $Numeros[random_int(0, strlen($Numeros)-1)],
        $Especial[random_int(0, strlen($Especial)-1)],
    ];
    while (count($Chars) < 14) { $Chars[] = $Todo[random_int(0, strlen($Todo)-1)]; }
    for ($I=count($Chars)-1; $I>0; $I--) { $J=random_int(0,$I); [$Chars[$I],$Chars[$J]]=[$Chars[$J],$Chars[$I]]; }
    return implode('', $Chars);
}

function SgceCuentaReiniciarAccesoAdmin(PDO $Pdo, array $Admin, int $UsuarioId): array {
    if ($UsuarioId <= 0) { throw new InvalidArgumentException('Usuario inválido.'); }
    if ((int)($Admin['Id'] ?? 0) === $UsuarioId) { throw new RuntimeException('No puedes reiniciar tu propia cuenta desde administración. Usa Mi cuenta.'); }

    $Temporal = SgceCuentaPasswordTemporal();
    $Pdo->beginTransaction();
    try {
        $Stmt = $Pdo->prepare('SELECT Id, Username, NombreCompleto, Rol, Activo FROM Usuarios WHERE Id = ? LIMIT 1 FOR UPDATE');
        $Stmt->execute([$UsuarioId]);
        $Usuario = $Stmt->fetch();
        if (!$Usuario) { throw new RuntimeException('El usuario no existe.'); }
        if ((int)$Usuario['Activo'] !== 1) { throw new RuntimeException('Reactiva primero la cuenta antes de reiniciar su acceso.'); }

        $Pdo->prepare('UPDATE Usuarios SET Password = ?, PasswordCambiadaEn = NOW(), Correo = NULL, CorreoPendiente = NULL, CorreoVerificadoEn = NULL, DebeCompletarCuenta = 1, SessionToken = NULL, SessionTokenExpira = NULL WHERE Id = ?')->execute([SgcePasswordHash($Temporal), $UsuarioId]);
        SgceCuentaInvalidarTokensUsuario($Pdo, $UsuarioId);
        $Pdo->commit();
        RegistrarBitacora($Pdo, $Admin, 'REINICIAR_ACCESO_USUARIO', 'Usuarios', $UsuarioId, 'SE INVALIDÓ CORREO, SESIONES Y TOKENS. SE GENERÓ CONTRASEÑA TEMPORAL DE UN SOLO PROCESO DE ACTIVACIÓN.');
        return ['Usuario'=>$Usuario,'PasswordTemporal'=>$Temporal];
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $E;
    }
}
