<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceUsuariosAdminPreparar(PDO $Pdo, array $UserSession): array {
    $Roles = SgceRolesSistema();
    $CicloActivoUsuarios = SgceCicloActivo($Pdo);
    $CicloActivoUsuariosId = (int)($CicloActivoUsuarios['Id'] ?? 0);
    $Mensaje = trim((string)($_GET['M'] ?? ''));
    $Error = '';
    $AccesoTemporal = $_SESSION['SgceAccesoTemporal'] ?? null;
    unset($_SESSION['SgceAccesoTemporal']);


    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        RequerirCsrfPost();
        $Accion = (string)($_POST['Accion'] ?? '');

        $CambioProtegido = in_array($Accion, ['EditarUsuario', 'DesactivarUsuario', 'ReactivarUsuario'], true);
        try {
            if ($CambioProtegido) {
                // Todas las bajas y cambios de rol pasan por la misma fila de control.
                $Pdo->beginTransaction();
                $VersionBloqueada = $Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'VersionSistema' FOR UPDATE")->fetchColumn();
                if ($VersionBloqueada === false) {
                    throw new RuntimeException('La versión del sistema no está registrada. Vuelve a cargar la página.');
                }
                $AdminsActivos = $Pdo->query("SELECT Id FROM Usuarios WHERE Rol = 'admin' AND Activo = 1")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array((int)$UserSession['Id'], array_map('intval', $AdminsActivos), true)) {
                    $Pdo->rollBack();
                    SgceDenegarAcceso('Tu cuenta ya no tiene permiso para gestionar usuarios.');
                }
            }
            if ($Accion === 'CrearUsuario') {
                $NombreCompleto = SgceNormalizarTextoUsuarios($_POST['NombreCompleto'] ?? '');
                $Username = trim((string)($_POST['Username'] ?? ''));
                $Password = (string)($_POST['Password'] ?? '');
                $Rol = SgceNormalizarRolSistema($_POST['Rol'] ?? '');

                if ($NombreCompleto === '' || SgceLongitudTexto($NombreCompleto) > 140 || $Username === '' || $Password === '' || !SgceValidarRolUsuario($Rol, $Roles)) {
                    throw new Exception('Completa nombre, usuario, contraseña y rol válido. El nombre no debe superar 140 caracteres.');
                }

                $ValidacionPassword = SgceValidarPasswordFuerte($Password);
                if ($ValidacionPassword !== true) { throw new Exception($ValidacionPassword); }

                if (!preg_match('/^[a-zA-Z0-9._@-]{3,80}$/', $Username)) {
                    throw new Exception('El usuario debe tener de 3 a 80 caracteres y solo puede usar letras, números, punto, guion, guion bajo o @.');
                }

                $StmtExiste = $Pdo->prepare("SELECT Id, Rol, Activo FROM Usuarios WHERE Username = ? LIMIT 1");
                $StmtExiste->execute([$Username]);
                $UsuarioExistente = $StmtExiste->fetch();

                if ($UsuarioExistente) {
                    $UsuarioExistenteId = (int)$UsuarioExistente['Id'];

                    if ((int)$UsuarioExistente['Activo'] === 1) {
                        throw new Exception('Ya existe un usuario activo con ese nombre de acceso.');
                    }

                    if ((string)$UsuarioExistente['Rol'] === 'maestro' && $Rol !== 'maestro') {
                        $StmtAsignaciones = $Pdo->prepare("SELECT COUNT(*) FROM Asignaciones WHERE MaestroId = ? AND Activo = 1 AND (? = 0 OR CicloId = ?)");
                        $StmtAsignaciones->execute([$UsuarioExistenteId, $CicloActivoUsuariosId, $CicloActivoUsuariosId]);
                        if ((int)$StmtAsignaciones->fetchColumn() > 0) {
                            throw new Exception('Ese username pertenece a un docente inactivo con asignaciones. Reactívalo como maestro o reasigna primero sus materias.');
                        }
                    }

                    $Stmt = $Pdo->prepare("
                        UPDATE Usuarios
                        SET Password = ?, NombreCompleto = ?, NombreBusqueda = ?, Rol = ?, Activo = 1,
                            Correo = NULL, CorreoPendiente = NULL, CorreoVerificadoEn = NULL,
                            DebeCompletarCuenta = 1, PasswordCambiadaEn = NOW(), SessionToken = NULL, SessionTokenExpira = NULL
                        WHERE Id = ?
                    " );
                    $Stmt->execute([SgcePasswordHash($Password), $NombreCompleto, SgceTextoBusquedaNormalizado($NombreCompleto), $Rol, $UsuarioExistenteId]);
                    RegistrarBitacora($Pdo, $UserSession, 'REACTIVAR_USUARIO', 'Usuarios', $UsuarioExistenteId, 'USUARIO REACTIVADO CON ROL: ' . strtoupper($Rol));
                    header('Location: UsuariosAdmin.php?M=' . urlencode('Usuario reactivado correctamente'));
                    exit;
                }

                $Stmt = $Pdo->prepare("INSERT INTO Usuarios (Username, Password, NombreCompleto, NombreBusqueda, Rol, Activo, DebeCompletarCuenta, PasswordCambiadaEn, SessionToken) VALUES (?, ?, ?, ?, ?, 1, 1, NOW(), NULL)");
                $Stmt->execute([$Username, SgcePasswordHash($Password), $NombreCompleto, SgceTextoBusquedaNormalizado($NombreCompleto), $Rol]);
                RegistrarBitacora($Pdo, $UserSession, 'CREAR_USUARIO', 'Usuarios', (int)$Pdo->lastInsertId(), 'ALTA DE USUARIO CON ROL: ' . strtoupper($Rol));
                header('Location: UsuariosAdmin.php?M=' . urlencode('Usuario creado correctamente'));
                exit;
            }

            if ($Accion === 'EditarUsuario') {
                $Id = (int)($_POST['Id'] ?? 0);
                $NombreCompleto = SgceNormalizarTextoUsuarios($_POST['NombreCompleto'] ?? '');
                $Username = trim((string)($_POST['Username'] ?? ''));
                $Rol = SgceNormalizarRolSistema($_POST['Rol'] ?? '');

                if ($Id <= 0 || $NombreCompleto === '' || SgceLongitudTexto($NombreCompleto) > 140 || $Username === '' || !SgceValidarRolUsuario($Rol, $Roles)) {
                    throw new Exception('Datos incompletos o rol inválido. El nombre no debe superar 140 caracteres.');
                }

                if (!preg_match('/^[a-zA-Z0-9._@-]{3,80}$/', $Username)) {
                    throw new Exception('El usuario debe tener de 3 a 80 caracteres y solo puede usar letras, números, punto, guion, guion bajo o @.');
                }

                $StmtActual = $Pdo->prepare("SELECT Id, Username, Rol, Activo FROM Usuarios WHERE Id = ? LIMIT 1");
                $StmtActual->execute([$Id]);
                $Actual = $StmtActual->fetch();
                if (!$Actual) { throw new Exception('El usuario no existe.'); }
                $Activo = (int)$Actual['Activo'];

                if ($Id === (int)$UserSession['Id'] && $Rol !== 'admin') {
                    throw new Exception('No puedes quitarte a ti mismo el acceso de administrador ni desactivarte.');
                }

                if ($Actual['Rol'] === 'admin' && $Activo === 1 && $Rol !== 'admin' && count($AdminsActivos) <= 1) {
                    throw new Exception('Debe existir al menos un administrador activo.');
                }

                if ($Actual['Rol'] === 'maestro' && $Rol !== 'maestro') {
                    $StmtAsignaciones = $Pdo->prepare("SELECT COUNT(*) FROM Asignaciones WHERE MaestroId = ? AND Activo = 1 AND (? = 0 OR CicloId = ?)");
                    $StmtAsignaciones->execute([$Id, $CicloActivoUsuariosId, $CicloActivoUsuariosId]);
                    if ((int)$StmtAsignaciones->fetchColumn() > 0) {
                        throw new Exception('No puedes cambiar el rol de un docente con asignaciones activas. Primero desactiva o reasigna sus materias.');
                    }
                }

                $StmtExiste = $Pdo->prepare("SELECT COUNT(*) FROM Usuarios WHERE Username = ? AND Id <> ?");
                $StmtExiste->execute([$Username, $Id]);
                if ((int)$StmtExiste->fetchColumn() > 0) {
                    throw new Exception('Ya existe otro usuario con ese nombre de acceso.');
                }

                $DebeCerrarSesiones = ((string)$Actual['Username'] !== $Username)
                    || ((string)$Actual['Rol'] !== $Rol)
                    || ($Activo === 0);
                $SessionSql = $DebeCerrarSesiones ? ', SessionToken = NULL, SessionTokenExpira = NULL' : '';
                $Params = [$Username, $NombreCompleto, SgceTextoBusquedaNormalizado($NombreCompleto), $Rol, $Id];
                $Stmt = $Pdo->prepare("UPDATE Usuarios SET Username = ?, NombreCompleto = ?, NombreBusqueda = ?, Rol = ? $SessionSql WHERE Id = ?");
                $Stmt->execute($Params);
                if ($DebeCerrarSesiones && SgceCuentaSeguridadEsquemaDisponible($Pdo)) { SgceCuentaInvalidarTokensUsuario($Pdo, $Id); }
                RegistrarBitacora($Pdo, $UserSession, 'EDITAR_USUARIO', 'Usuarios', $Id, 'EDICIÓN DE USUARIO. ROL: ' . strtoupper($Rol));
                $Pdo->commit();
                header('Location: UsuariosAdmin.php?M=' . urlencode('Usuario actualizado correctamente'));
                exit;
            }

            if ($Accion === 'ReiniciarAcceso') {
                $Id = (int)($_POST['Id'] ?? 0);
                if (!SgceCuentaSeguridadEsquemaDisponible($Pdo)) { throw new Exception('Primero aplica la actualización de seguridad de cuentas.'); }
                $ResultadoReset = SgceCuentaReiniciarAccesoAdmin($Pdo, $UserSession, $Id);
                $_SESSION['SgceAccesoTemporal'] = [
                    'Username' => (string)$ResultadoReset['Usuario']['Username'],
                    'NombreCompleto' => (string)$ResultadoReset['Usuario']['NombreCompleto'],
                    'PasswordTemporal' => (string)$ResultadoReset['PasswordTemporal'],
                ];
                header('Location: UsuariosAdmin.php?M=' . urlencode('Acceso reiniciado. Entrega la contraseña temporal al usuario; se mostrará una sola vez.'));
                exit;
            }

            if (in_array($Accion, ['DesactivarUsuario', 'ReactivarUsuario'], true)) {
                $Id = (int)($_POST['Id'] ?? 0);
                if ($Id <= 0) { throw new Exception('Usuario inválido.'); }

                $Activar = $Accion === 'ReactivarUsuario';
                if (!$Activar && $Id === (int)$UserSession['Id']) {
                    throw new Exception('No puedes desactivar tu propio usuario.');
                }
                $StmtActual = $Pdo->prepare('SELECT Username, Rol, Activo FROM Usuarios WHERE Id = ? FOR UPDATE');
                $StmtActual->execute([$Id]);
                $Actual = $StmtActual->fetch();
                if (!$Actual) { throw new Exception('El usuario no existe.'); }

                if ((bool)$Actual['Activo'] !== $Activar) {
                    if (!$Activar && $Actual['Rol'] === 'admin' && count($AdminsActivos) <= 1) {
                        throw new Exception('Debe existir al menos un administrador activo.');
                    }
                    $SesionSql = $Activar ? '' : ', SessionToken = NULL, SessionTokenExpira = NULL';
                    $Pdo->prepare("UPDATE Usuarios SET Activo = ? {$SesionSql} WHERE Id = ?")->execute([(int)$Activar, $Id]);
                    if (!$Activar && SgceCuentaSeguridadEsquemaDisponible($Pdo)) {
                        SgceCuentaInvalidarTokensUsuario($Pdo, $Id);
                    }
                    RegistrarBitacora($Pdo, $UserSession, $Activar ? 'REACTIVAR_USUARIO' : 'DESACTIVAR_USUARIO', 'Usuarios', $Id,
                        $Activar ? 'USUARIO ACTIVADO DESDE MÓDULO DE USUARIOS' : 'USUARIO DESACTIVADO; SESIÓN Y ENLACES DE SEGURIDAD INVALIDADOS');
                }
                $Pdo->commit();
                $Destino = http_build_query([
                    'Estado' => 'todos',
                    'UsuarioActualizado' => $Id,
                    'M' => $Activar ? 'Usuario activo' : 'Usuario inactivo',
                ]);
                header('Location: UsuariosAdmin.php?' . $Destino . '#usuario-' . $Id, true, 303);
                exit;
            }
        } catch (PDOException $E) {
            if ($CambioProtegido && $Pdo->inTransaction()) { $Pdo->rollBack(); }
            $Codigo = SgceRegistrarErrorTecnico('USUARIOS_ADMIN', $E);
            $Error = 'No se pudo guardar la operación. Código de seguimiento: ' . $Codigo;
        } catch (Exception $E) {
            if ($CambioProtegido && $Pdo->inTransaction()) { $Pdo->rollBack(); }
            $Error = $E->getMessage();
        }
    }

    $FiltroRol = SgceNormalizarRolSistema($_GET['Rol'] ?? '');
    $FiltroEstado = trim((string)($_GET['Estado'] ?? 'activos'));
    $Buscar = trim((string)($_GET['Buscar'] ?? ''));
    $Pagina = SgcePaginaActual('PagUsuarios', 1);
    $PorPagina = SGCE_FILAS_POR_PAGINA_ADMIN;

    $Where = [];
    $Params = [];
    if ($FiltroRol !== '' && SgceValidarRolUsuario($FiltroRol, $Roles)) { $Where[] = 'Rol = ?'; $Params[] = $FiltroRol; }
    if ($FiltroEstado === 'activos') { $Where[] = 'Activo = 1'; }
    elseif ($FiltroEstado === 'inactivos') { $Where[] = 'Activo = 0'; }
    if ($Buscar !== '') {
        $Where[] = '(NombreCompleto LIKE ? OR Username LIKE ? OR Correo LIKE ?)';
        $Params[] = '%' . $Buscar . '%';
        $Params[] = '%' . $Buscar . '%';
        $Params[] = '%' . $Buscar . '%';
    }
    $UsuarioActualizado = (int)($_GET['UsuarioActualizado'] ?? 0);
    if ($UsuarioActualizado > 0) {
        $Where[] = 'Id = ?';
        $Params[] = $UsuarioActualizado;
    }
    $WhereSql = $Where ? ('WHERE ' . implode(' AND ', $Where)) : '';

    $StmtTotal = $Pdo->prepare("SELECT COUNT(*) FROM Usuarios $WhereSql");
    $StmtTotal->execute($Params);
    $TotalUsuarios = (int)$StmtTotal->fetchColumn();
    $Pagina = SgcePaginaAcotada($Pagina, $TotalUsuarios, $PorPagina);
    [$Offset, $Limit] = SgceLimitOffset($Pagina, $PorPagina);

    // El resumen usa los mismos filtros que el listado, antes de paginar.
    $StmtResumen = $Pdo->prepare("SELECT
        COALESCE(SUM(Rol = 'admin'), 0) AS Administradores,
        COALESCE(SUM(Rol = 'administrativo'), 0) AS Administrativos,
        COALESCE(SUM(Rol = 'maestro'), 0) AS Maestros,
        COALESCE(SUM(Activo = 1), 0) AS Activos,
        COALESCE(SUM(Activo = 0), 0) AS Inactivos
        FROM Usuarios $WhereSql");
    $StmtResumen->execute($Params);
    $ResumenUsuarios = $StmtResumen->fetch(PDO::FETCH_ASSOC) ?: [];

    $Stmt = $Pdo->prepare("SELECT Id, Username, NombreCompleto, Rol, Activo, Correo, CorreoPendiente, CorreoVerificadoEn, DebeCompletarCuenta FROM Usuarios $WhereSql ORDER BY Activo DESC, FIELD(Rol,'admin','administrativo','maestro'), NombreCompleto ASC, Id ASC LIMIT $Limit OFFSET $Offset");
    $Stmt->execute($Params);
    $Usuarios = $Stmt->fetchAll();

    $Stats = [];
    $StmtStats = $Pdo->prepare("
        SELECT Rol, COUNT(*) AS Total
        FROM Usuarios
        WHERE Activo = 1 AND Rol IN ('admin','administrativo','maestro')
        GROUP BY Rol
    ");
    $StmtStats->execute();
    $StatsRaw = $StmtStats->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach (array_keys($Roles) as $Key) {
        $Stats[$Key] = (int)($StatsRaw[$Key] ?? 0);
    }

    return compact('Roles', 'CicloActivoUsuarios', 'CicloActivoUsuariosId', 'Mensaje', 'Error', 'AccesoTemporal', 'FiltroRol', 'FiltroEstado', 'Buscar', 'Pagina', 'PorPagina', 'Offset', 'Limit', 'TotalUsuarios', 'Usuarios', 'Stats', 'ResumenUsuarios');
}
