<?php

use Sgce\Foundation\CapacidadesServidor;
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_Progreso.php';
require_once dirname(__DIR__) . '/includes/SGCE_AvisosAcademicos.php';
IniciarSesionSegura();
$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'respaldos', 'Solo el administrador puede entrar a respaldos y restauración.');

$Mensaje = $_SESSION['MensajeRestaurarBD'] ?? '';
$TipoMensaje = $_SESSION['TipoRestaurarBD'] ?? 'info';
unset($_SESSION['MensajeRestaurarBD'], $_SESSION['TipoRestaurarBD']);

function HRest($Texto) { return htmlspecialchars((string)$Texto, ENT_QUOTES, 'UTF-8'); }

function InfoServidorSubidasRestaurar(): string {
    return 'PHP informa upload_max_filesize=' . (string)ini_get('upload_max_filesize') .
        ' y post_max_size=' . (string)ini_get('post_max_size') . '.';
}

function MensajeErrorSubidaRest($CodigoError) {
    $CodigoError = (int)$CodigoError;
    $InfoServidor = InfoServidorSubidasRestaurar();
    $MapaErrores = [
        UPLOAD_ERR_INI_SIZE => 'El respaldo supera el tamaño máximo permitido por el servidor. Sube un archivo más pequeño o aumenta upload_max_filesize/post_max_size. ' . $InfoServidor,
        UPLOAD_ERR_FORM_SIZE => 'El respaldo supera el tamaño máximo permitido por el formulario.',
        UPLOAD_ERR_PARTIAL => 'El respaldo se subió incompleto. Intenta subirlo nuevamente.',
        UPLOAD_ERR_NO_FILE => 'No se recibió ningún archivo SQL. Selecciona nuevamente el respaldo y vuelve a importar.',
        UPLOAD_ERR_NO_TMP_DIR => 'El respaldo no llegó a SGCE porque PHP no tiene una carpeta temporal válida para recibir subidas. Corrige /tmp o upload_tmp_dir en el servidor. ' . $InfoServidor,
        UPLOAD_ERR_CANT_WRITE => 'PHP recibió el respaldo, pero no pudo escribirlo en la carpeta temporal del servidor. Revisa permisos de la carpeta temporal. ' . $InfoServidor,
        UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la subida del respaldo.',
    ];

    if ($CodigoError !== UPLOAD_ERR_OK) {
        error_log('SGCE restaurar respaldo: error de subida código ' . $CodigoError . ' | ' . $InfoServidor);
    }

    return $MapaErrores[$CodigoError] ?? 'Error al subir el respaldo. Código de subida: ' . $CodigoError . '. ' . $InfoServidor;
}

function RedirectRestaurar($Mensaje, $Tipo = 'success') {
    $_SESSION['MensajeRestaurarBD'] = $Mensaje;
    $_SESSION['TipoRestaurarBD'] = $Tipo;
    SgceRedirigirOperacion('RestaurarBD.php');
}

// El bloqueo termina al cerrarse la conexión de esta solicitud, incluso si se responde con redirección.
function BloquearEnvioDuranteRestauracion(PDO $Pdo): void {
    if (!\Sgce\Foundation\Restauracion::activo()) {
        RedirectRestaurar('Abre una ventana de mantenimiento antes de restaurar o limpiar datos.', 'danger');
    }
    if (!\Sgce\Foundation\Restauracion::reservar()) {
        RedirectRestaurar('Aún hay solicitudes en curso. Espera a que terminen y vuelve a intentar.', 'danger');
    }
    try {
        $Llave = SgceAvisosAcademicosLlaveRestauracion($Pdo);
        if (SgceAvisosAcademicosTomarBloqueo($Pdo, $Llave, 3)) { return; }
    } catch (Throwable $Error) {
        SgceRegistrarErrorTecnico('RESTAURAR_BD_BLOQUEO_AVISOS', $Error);
    }
    RedirectRestaurar('No se pudo pausar el envío de avisos. Espera unos segundos y vuelve a intentar.', 'danger');
}

function QTablaRest($Tabla) { return '`' . str_replace('`','``',$Tabla) . '`'; }

function TablasSistemaRest($Pdo) {
    $Preferidas = ['AvisosAcademicosCorreo','UsuariosTokensSeguridad','IntentosSeguridad','MetricasSistema','UsuariosActividadDiaria','UsuariosSesionesActividad','CumplimientoCalificaciones','MigracionesCiclo','BitacoraMovimientosArchivo','BitacoraMovimientos','PlaneacionesProrrogas','PlaneacionesVersiones','PlaneacionesVentanas','Planeaciones','Avisos','AsistenciasArchivo','Asistencias','Calificaciones','ConductaRegistros','KardexDetalle','KardexAlumno','AsignacionDocenteHistorial','PeriodosEvaluacion','Asignaciones','MateriasGrupo','AlumnoInscripciones','Alumnos','Grupos','EtapasAcademicas','ProgramasEducativos','ConfiguracionesAcademicas','OfertasEducativas','MateriasCatalogo','CiclosEscolares','Usuarios','ConfiguracionSistema'];
    $Existentes = array_map(function($R){ return $R[0]; }, $Pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM));
    $Tablas = [];
    foreach ($Preferidas as $Tabla) {
        if (in_array($Tabla, $Existentes, true)) { $Tablas[] = $Tabla; }
    }
    return $Tablas;
}

function VaciarTablasRest($Pdo, $IncluirUsuarios = false, $ConservarCicloPeriodo = true) {
    $Tablas = TablasSistemaRest($Pdo);
    $ConservarEscolar = $ConservarCicloPeriodo
        ? ['Usuarios', 'ConfiguracionSistema', 'CiclosEscolares', 'OfertasEducativas', 'ConfiguracionesAcademicas', 'ProgramasEducativos', 'EtapasAcademicas', 'PeriodosEvaluacion', 'MigracionesCiclo', 'IntentosSeguridad']
        : ['Usuarios', 'ConfiguracionSistema', 'IntentosSeguridad'];

    $Pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    try {
        foreach ($Tablas as $Tabla) {
            if (!$IncluirUsuarios && in_array($Tabla, $ConservarEscolar, true)) { continue; }
            $Pdo->exec('DELETE FROM ' . QTablaRest($Tabla));
        }
    } finally {
        $Pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }
}

function SgceRestBloquearVersion(PDO $Pdo): string {
    $Version = $Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'VersionSistema' FOR UPDATE")->fetchColumn();
    if ($Version === false) {
        throw new RuntimeException('La versión instalada debe estar registrada antes de cambiar los datos escolares.');
    }
    return (string)$Version;
}

function SgceRestConfirmacionesVentana(PDO $Pdo, ?string $Ventana): array {
    if ($Ventana === null) { return []; }
    $Valor = $Pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave = 'RestauracionesConfirmadasVentanaJson'")->fetchColumn();
    $Estado = json_decode((string)$Valor, true);
    return ($Estado['ventana'] ?? null) === $Ventana && is_array($Estado['confirmadas'] ?? null)
        ? $Estado['confirmadas'] : [];
}

function GarantizarSesionDespuesRestaurar($Pdo, $UserSession, bool $ConservarCuentas) {
    $Token = SgceNormalizarTokenSesion($_COOKIE['AuthToken'] ?? '');
    $TokenHash = SgceHashTokenSesion($Token);
    $Username = (string)($UserSession['Username'] ?? '');
    if (!$ConservarCuentas && $TokenHash !== '' && $Username !== '') {
        $Stmt = $Pdo->prepare('UPDATE Usuarios SET SessionToken = ?, SessionTokenExpira = DATE_ADD(NOW(), INTERVAL 1 DAY) WHERE Username = ? AND Rol = ? AND Activo = 1 LIMIT 1');
        $Stmt->execute([$TokenHash, $Username, $UserSession['Rol']]);
    }

    if (!$Pdo->query("SELECT 1 FROM Usuarios WHERE Rol = 'admin' AND Activo = 1 LIMIT 1")->fetchColumn()) {
        throw new RuntimeException('El respaldo debe conservar al menos un administrador activo.');
    }

    // Los enlaces de activación/recuperación nunca sobreviven a una restauración.
    if (SgceDbTablaExiste($Pdo, 'UsuariosTokensSeguridad')) {
        $Pdo->exec('DELETE FROM UsuariosTokensSeguridad');
    }
    // Las sesiones de presencia restauradas no deben reaparecer como conectadas.
    if (SgceDbTablaExiste($Pdo, 'UsuariosSesionesActividad')) {
        $Pdo->exec("UPDATE UsuariosSesionesActividad SET Estado='EXPIRADA', Fin=COALESCE(Fin,UltimaActividad) WHERE Estado='ACTIVA'");
    }

    // Las columnas ausentes en respaldos compatibles toman sus valores por
    // defecto. Se conserva únicamente el acceso del
    // administrador que está ejecutando la restauración para no bloquearlo.
    if (!$ConservarCuentas && $Username !== '' && SgceDbColumnaExiste($Pdo, 'Usuarios', 'DebeCompletarCuenta')) {
        $StmtAdmin = $Pdo->prepare("UPDATE Usuarios SET DebeCompletarCuenta = 0 WHERE Username = ? AND Rol = 'admin' AND Activo = 1 LIMIT 1");
        $StmtAdmin->execute([$Username]);
    }
}

function SgceRestValidarRelaciones(PDO $Pdo): void {
    $Columnas = $Pdo->query('
        SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_SCHEMA = DATABASE()
        ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION
    ')->fetchAll(PDO::FETCH_NUM);
    $Relaciones = [];
    foreach ($Columnas as [$Tabla, $Clave, $Columna, $Padre, $ColumnaPadre]) {
        $Relaciones[$Tabla][$Clave][$Padre][] = [$Columna, $ColumnaPadre];
    }
    // Reactivar FOREIGN_KEY_CHECKS no revisa las filas importadas previamente.
    foreach ($Relaciones as $Tabla => $Claves) {
        foreach ($Claves as $Destino) {
            foreach ($Destino as $Padre => $Pares) {
                $NoNulos = $Iguales = [];
                foreach ($Pares as [$Columna, $ColumnaPadre]) {
                    $Hijo = 'H.' . QTablaRest($Columna);
                    $NoNulos[] = $Hijo . ' IS NOT NULL';
                    $Iguales[] = 'P.' . QTablaRest($ColumnaPadre) . ' = ' . $Hijo;
                }
                $Sql = 'SELECT 1 FROM ' . QTablaRest($Tabla) . ' H WHERE ' . implode(' AND ', $NoNulos)
                    . ' AND NOT EXISTS (SELECT 1 FROM ' . QTablaRest($Padre) . ' P WHERE '
                    . implode(' AND ', $Iguales) . ') LIMIT 1';
                if ($Pdo->query($Sql)->fetchColumn() !== false) {
                    throw new RuntimeException("El respaldo dejó registros de {$Tabla} sin referencia en {$Padre}.");
                }
            }
        }
    }
}

function SgceRestLeerSqlSinFirma($Handle): string {
    $Firma = SgceLeerCabeceraFirmaRespaldo($Handle);
    if ($Firma === null) {
        throw new RuntimeException('El archivo no tiene encabezado de firma SGCE válido.');
    }
    return $Firma;
}

function SentenciaSetPermitidaRest($Sql): bool {
    $Normalizada = strtoupper(trim(preg_replace('/\s+/', ' ', (string)$Sql)));
    $Normalizada = rtrim($Normalizada, ';');
    return preg_match('/^SET FOREIGN_KEY_CHECKS\s*=\s*[01]$/', $Normalizada) === 1
        || preg_match('/^SET NAMES UTF8MB4$/', $Normalizada) === 1;
}

function SgceRestTablaSentenciaDatos(string $Sql): string {
    return preg_match('/^(?:INSERT|REPLACE)\s+INTO\s+(`?)([A-Za-z0-9_]+)\1(?=\s|\()/i', ltrim($Sql), $Coincidencia)
        ? $Coincidencia[2]
        : '';
}

function SentenciaPermitidaRest($Sql) {
    $Limpia = ltrim($Sql);
    if (preg_match('/^SET\s+/i', $Limpia)) { return SentenciaSetPermitidaRest($Limpia); }
    return in_array(SgceRestTablaSentenciaDatos($Limpia), SgceTablasRespaldoSoloDatos(), true);
}

function SgceRestAgregarChunkAParser(string $Chunk, array &$Estado, callable $AlCompletarSentencia): void {
    $Len = strlen($Chunk);
    for ($I = 0; $I < $Len;) {
        if ($Estado['ComentarioBloque']) {
            $Fin = strpos($Chunk, '*/', $I);
            if ($Fin === false) { return; }
            $Estado['ComentarioBloque'] = false;
            $I = $Fin + 2;
            continue;
        }

        if ($Estado['Comilla'] !== null) {
            if ($Estado['Escape']) {
                $Largo = 1;
                $Estado['Escape'] = false;
            } else {
                $Largo = strcspn($Chunk, $Estado['Comilla'] . '\\', $I);
                if ($I + $Largo < $Len) {
                    $Fin = $Chunk[$I + $Largo];
                    $Largo++;
                    if ($Fin === '\\') { $Estado['Escape'] = true; }
                    else { $Estado['Comilla'] = null; }
                }
            }
        } else {
            $Largo = strcspn($Chunk, "-#/'\"`;", $I);
            if ($Largo === 0) {
                $Ch = $Chunk[$I];
                $Next = $Chunk[$I + 1] ?? '';
                if (($Ch === '-' && $Next === '-') || $Ch === '#') {
                    $Salto = strpos($Chunk, "\n", $I);
                    if ($Salto === false) { return; }
                    $I = $Salto + 1;
                    continue;
                }
                if ($Ch === ';') {
                    $Sentencia = trim($Estado['Actual']);
                    $Estado['Actual'] = '';
                    if ($Sentencia !== '') { $AlCompletarSentencia($Sentencia); }
                    $I++;
                    continue;
                }
                if ($Ch === '/' && $Next === '*') {
                    $Estado['ComentarioBloque'] = true;
                    $Estado['Actual'] .= ' ';
                    $I += 2;
                    continue;
                }
                if ($Ch === "'" || $Ch === '"' || $Ch === '`') { $Estado['Comilla'] = $Ch; }
                $Largo = 1;
            }
        }
        if ($Largo > $Estado['MaxSentenciaBytes'] - strlen($Estado['Actual'])) {
            throw new RuntimeException('Una sentencia SQL del respaldo supera el tamaño máximo permitido.');
        }
        $Estado['Actual'] .= substr($Chunk, $I, $Largo);
        $I += $Largo;
    }
}

function SgceRestLeerSentencias($Handle, callable $AlCompletarSentencia, ?callable $AlAvanzar = null): void {
    $MaxBytes = 4 * 1024 * 1024;
    $Estado = [
        'Actual' => '',
        'Comilla' => null,
        'Escape' => false,
        'ComentarioBloque' => false,
        'MaxSentenciaBytes' => $MaxBytes,
    ];
    // El exportador pone una sentencia por línea. Leer líneas conserva el alcance de los comentarios.
    while (($Linea = fgets($Handle, $MaxBytes + 2)) !== false) {
        if (strlen($Linea) > $MaxBytes + 1 || (!str_ends_with($Linea, "\n") && !feof($Handle))) {
            throw new RuntimeException('Una línea del respaldo supera el tamaño máximo permitido.');
        }
        SgceRestAgregarChunkAParser($Linea, $Estado, $AlCompletarSentencia);
        if ($AlAvanzar !== null) { $AlAvanzar((int)ftell($Handle)); }
    }
    if (!feof($Handle) || $Estado['Comilla'] !== null || $Estado['ComentarioBloque']) {
        throw new RuntimeException('No se pudo leer el respaldo completo.');
    }
    $Resto = trim($Estado['Actual']);
    if ($Resto !== '') { $AlCompletarSentencia($Resto); }
}

function SgceRestValidarArchivoSqlSeguro(string $RutaArchivo, int $MaxSentencias = 250000): array {
    if (!SgceFirmaArchivoRespaldoValida($RutaArchivo, 'SgcePublicarProgreso')) {
        throw new Exception('El archivo no tiene una firma criptográfica SGCE válida para esta instalación.');
    }

    $Handle = fopen($RutaArchivo, 'rb');
    if (!$Handle) { throw new Exception('No se pudo leer el respaldo SQL.'); }
    $Contador = 0;
    $Validador = static function (string $Sentencia) use (&$Contador, $MaxSentencias): void {
        $Contador++;
        if ($Contador > $MaxSentencias) { throw new Exception('El respaldo supera el límite seguro de sentencias.'); }
        if (!SentenciaPermitidaRest($Sentencia)) {
            throw new Exception('El respaldo contiene una sentencia ajena al formato de solo datos de SGCE.');
        }
    };

    $TotalBytes = (int)(fstat($Handle)['size'] ?? 0);
    SgcePublicarProgreso('Validando el contenido SQL', 0, $TotalBytes);
    try {
        $Firma = SgceRestLeerSqlSinFirma($Handle);
        SgceRestLeerSentencias($Handle, $Validador, static function (int $Leidos) use ($TotalBytes): void {
            SgcePublicarProgreso('Validando el contenido SQL', $Leidos, $TotalBytes);
        });
    } finally {
        fclose($Handle);
    }
    if ($Contador === 0) {
        throw new RuntimeException('El respaldo no contiene sentencias SQL.');
    }
    return ['sentencias' => $Contador, 'firma' => $Firma];
}

function ImportarSqlRestArchivo($Pdo, string $RutaArchivo, int $TotalSentencias, bool $ConservarCuentas): int {
    $Handle = fopen($RutaArchivo, 'rb');
    if (!$Handle) { throw new Exception('No se pudo abrir el respaldo SQL para importación.'); }
    $Ejecutadas = 0;
    $Procesadas = 0;
    SgcePublicarProgreso('Procesando sentencias SQL', 0, $TotalSentencias);
    $Ejecutar = static function (string $Sentencia) use ($Pdo, &$Ejecutadas, &$Procesadas, $TotalSentencias, $ConservarCuentas): void {
        if (!SentenciaPermitidaRest($Sentencia)) {
            throw new Exception('El respaldo contiene una sentencia ajena al formato de solo datos de SGCE.');
        }
        if (!$ConservarCuentas || SgceRestTablaSentenciaDatos($Sentencia) !== 'Usuarios') {
            $Pdo->exec($Sentencia);
            $Ejecutadas++;
        }
        SgcePublicarProgreso('Procesando sentencias SQL', ++$Procesadas, $TotalSentencias);
    };

    try {
        SgceRestLeerSqlSinFirma($Handle);
        SgceRestLeerSentencias($Handle, $Ejecutar);
    } finally {
        fclose($Handle);
    }
    return $Ejecutadas;
}


$SubidaPhp = CapacidadesServidor::subidaPhp();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // PHP descarta todos los campos, incluido el CSRF, si el cuerpo supera post_max_size.
    // En esta rama solo se comunica el error y no se ejecuta ninguna acción.
    $PostBytes = $SubidaPhp['post_bytes'];
    if ($PostBytes !== null && !$_POST && !$_FILES
        && str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'multipart/form-data')
        && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $PostBytes) {
        http_response_code(413);
        header('Content-Type: text/plain; charset=utf-8');
        exit('El cuerpo de la solicitud supera el tamaño POST permitido por PHP. ' . InfoServidorSubidasRestaurar());
    }
    RequerirCsrfPost();

    if (isset($_POST['VentanaRestauracion'])) {
        if ($_POST['VentanaRestauracion'] !== 'abrir') {
            RedirectRestaurar('Acción de mantenimiento no reconocida.', 'danger');
        }
        try {
            if (\Sgce\Foundation\Restauracion::cambiarVentana(true)) {
                RegistrarBitacora($Pdo, $UserSession, 'ABRIR_MANTENIMIENTO', 'SISTEMA', null, 'SERVICIO SUSPENDIDO PARA OPERACIONES CRÍTICAS');
            }
            if (isset($_POST['RegresarMigracion']) && SgcePuedeMigrarCicloEscolar($UserSession)) {
                header('Location: MigracionAdmin.php', true, 303);
                exit;
            }
            RedirectRestaurar('Ventana de mantenimiento abierta.');
        } catch (RuntimeException $Error) {
            RedirectRestaurar($Error->getMessage(), 'danger');
        }
    }

    if (isset($_POST['VaciarEscolar'])) {
        $Confirmar = trim((string)($_POST['Confirmar'] ?? ''));
        if ($Confirmar !== 'BORRAR DATOS ESCOLARES') {
            RedirectRestaurar('Para borrar debes escribir exactamente: BORRAR DATOS ESCOLARES', 'danger');
        }
        BloquearEnvioDuranteRestauracion($Pdo);
        try {
            $Pdo->beginTransaction();
            SgceRestBloquearVersion($Pdo);
            VaciarTablasRest($Pdo, false, true);
            $Pdo->prepare("INSERT INTO Avisos (Titulo, Mensaje, Publico, Activo) VALUES (?, ?, 'TODOS', 1)")
                ->execute(['SISTEMA REINICIADO', 'LOS DATOS ESCOLARES FUERON BORRADOS. PUEDES CAPTURAR NUEVOS REGISTROS O IMPORTAR UN RESPALDO DE DATOS.']);
            SgceRestValidarRelaciones($Pdo);
            RegistrarBitacora($Pdo, $UserSession, 'VACIAR_DATOS_ESCOLARES', 'BASE_DE_DATOS', null, 'SE BORRARON DATOS ESCOLARES, CONSERVANDO USUARIOS');
            $Pdo->commit();
            RedirectRestaurar('Datos escolares borrados correctamente. Los usuarios se conservaron.', 'success');
        } catch (Throwable $E) {
            if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
            $CodigoError = SgceRegistrarErrorTecnico('RESTAURAR_BD_VACIAR_ESCOLAR', $E);
            RedirectRestaurar('No se pudieron borrar los datos escolares. Código de seguimiento: ' . $CodigoError, 'danger');
        }
    }

    if (isset($_POST['ImportarRespaldo'])) {
        $ArchivoSql = $_FILES['ArchivoSql'] ?? null;
        if (!isset($ArchivoSql) || !is_array($ArchivoSql)) {
            RedirectRestaurar(MensajeErrorSubidaRest(UPLOAD_ERR_NO_FILE), 'danger');
        }

        $CodigoErrorSubida = $ArchivoSql['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!is_int($CodigoErrorSubida) || !is_string($ArchivoSql['tmp_name'] ?? null)) {
            RedirectRestaurar('Selecciona un solo archivo de respaldo SQL.', 'danger');
        }
        if ($CodigoErrorSubida !== UPLOAD_ERR_OK) {
            RedirectRestaurar(MensajeErrorSubidaRest($CodigoErrorSubida), 'danger');
        }

        if (!is_uploaded_file($ArchivoSql['tmp_name'] ?? '')) {
            RedirectRestaurar('No se pudo validar el archivo temporal. Selecciona nuevamente el respaldo SQL e intenta otra vez.', 'danger');
        }

        if ((int)$ArchivoSql['size'] <= 0) {
            RedirectRestaurar('El archivo de respaldo está vacío.', 'danger');
        }
        $Nombre = (string)($ArchivoSql['name'] ?? '');
        if (strtolower(pathinfo($Nombre, PATHINFO_EXTENSION)) !== 'sql') {
            RedirectRestaurar('El archivo debe tener extensión .sql.', 'danger');
        }
        if (function_exists('finfo_open') && function_exists('finfo_file')) {
            $Finfo = finfo_open(FILEINFO_MIME_TYPE);
            $Mime = $Finfo ? (string)finfo_file($Finfo, $ArchivoSql['tmp_name']) : '';
            $MimesSql = ['text/plain', 'text/x-sql', 'application/sql', 'application/octet-stream'];
            if ($Mime !== '' && !in_array($Mime, $MimesSql, true)) {
                RedirectRestaurar('El archivo no parece ser un respaldo SQL válido.', 'danger');
            }
        }
        $Modo = $_POST['ModoImportacion'] ?? 'fusionar';
        if (!in_array($Modo, ['fusionar','reemplazar_escolar','reemplazar_todo'], true)) {
            $Modo = 'fusionar';
        }
        BloquearEnvioDuranteRestauracion($Pdo);
        try {
            $Ventana = \Sgce\Foundation\Restauracion::identidadVentana();
            if ($Ventana === null) {
                throw new RuntimeException('La ventana de mantenimiento no tiene una identidad verificable.');
            }
            $Validacion = SgceRestValidarArchivoSqlSeguro((string)$ArchivoSql['tmp_name']);
        } catch (Exception $E) {
            RedirectRestaurar($E->getMessage(), 'danger');
        }

        try {
            $Pdo->beginTransaction();
            $VersionInstalada = SgceRestBloquearVersion($Pdo);
            $Confirmadas = SgceRestConfirmacionesVentana($Pdo, $Ventana);
            $Huella = hash('sha256', $Ventana . '|' . $Modo . '|' . $Validacion['firma']);
            if (isset($Confirmadas[$Huella])) {
                $Pdo->rollBack();
                RedirectRestaurar('El respaldo ya se restauró en esta ventana con el modo seleccionado. Se conservaron los datos actuales.', 'info');
            }

            $ConservarCuentas = $Modo === 'reemplazar_escolar';
            if ($ConservarCuentas) {
                VaciarTablasRest($Pdo, false, false);
            } elseif ($Modo === 'reemplazar_todo') {
                VaciarTablasRest($Pdo, true, false);
            } elseif (SgceDbTablaExiste($Pdo, 'AvisosAcademicosCorreo')) {
                $Pdo->exec('DELETE FROM AvisosAcademicosCorreo WHERE CerradoEn IS NULL');
            }

            $Pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            $Ejecutadas = ImportarSqlRestArchivo($Pdo, (string)$ArchivoSql['tmp_name'], $Validacion['sentencias'], $ConservarCuentas);
            SgcePublicarProgreso('Verificando referencias del respaldo…');
            $Version = $Pdo->prepare("INSERT INTO ConfiguracionSistema (Clave, Valor) VALUES ('VersionSistema', ?) ON DUPLICATE KEY UPDATE Valor = ?");
            $Version->execute([$VersionInstalada, $VersionInstalada]);
            GarantizarSesionDespuesRestaurar($Pdo, $UserSession, $ConservarCuentas);
            SgceRestValidarRelaciones($Pdo);
            $Pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            // Persiste junto con los datos aunque el cliente pierda la respuesta de la operación.
            $Confirmadas[$Huella] = ['fecha' => date('Y-m-d H:i:s'), 'sentencias' => $Ejecutadas];
            $Estado = json_encode(['ventana' => $Ventana, 'confirmadas' => $Confirmadas], JSON_THROW_ON_ERROR);
            $GuardarConfirmacion = $Pdo->prepare("INSERT INTO ConfiguracionSistema (Clave, Valor)
                VALUES ('RestauracionesConfirmadasVentanaJson', ?) ON DUPLICATE KEY UPDATE Valor = ?");
            $GuardarConfirmacion->execute([$Estado, $Estado]);
            $Pdo->commit();

            SgcePublicarProgreso('Restauración confirmada', 1, 1);
            RegistrarBitacora($Pdo, $UserSession, 'IMPORTAR_RESPALDO_DATOS', 'BASE_DE_DATOS', null, 'MODO: ' . $Modo . ' | SENTENCIAS: ' . $Ejecutadas);
            $DetalleCuentas = $ConservarCuentas ? ' Las cuentas actuales se conservaron.' : '';
            RedirectRestaurar('Importación terminada correctamente. Sentencias ejecutadas: ' . $Ejecutadas . '.' . $DetalleCuentas, 'success');
        } catch (Throwable $E) {
            try {
                if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
            } catch (Throwable $ErrorRollback) {
                SgceRegistrarErrorTecnico('RESTAURAR_BD_ROLLBACK', $ErrorRollback);
            }
            try { $Pdo->exec('SET FOREIGN_KEY_CHECKS=1'); } catch (Throwable $Ex) {}
            $CodigoError = SgceRegistrarErrorTecnico('RESTAURAR_BD_IMPORTAR', $E);
            RedirectRestaurar('No se pudo importar el respaldo. Código de seguimiento: ' . $CodigoError, 'danger');
        }
    }
}
$Confirmadas = SgceRestConfirmacionesVentana($Pdo, \Sgce\Foundation\Restauracion::identidadVentana());
$UltimaRestauracion = end($Confirmadas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require_once dirname(__DIR__) . '/includes/SGCE_IconosPanel.php'; ?><?= SgceHeadConIconosPanel(SgceLayoutHeadBase('SGCE | Respaldos e importación', $Pdo, ['assets/css/respaldos-botones-metalicos.css'])) ?>
</head>
<body class="SgceRestorePage">
<div class="SgcePageWrap SgceModuleWrap SgceAdminShell SgceRestoreWrap">
    <section class="SgceHero mb-4">
        <div class="SgceHeroInfo"><div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">🗄️</span></div><div><h1>Respaldos e importación</h1><p>Respalda, restaura o limpia los datos del sistema desde un solo lugar.</p></div></div>
        <div class="SgceHeroActions"><a href="Admin.php?Tab=inicio" class="SgceBtnVolverInicio" title="Volver al inicio" aria-label="Volver al inicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Volver al inicio</span></a></div>
    </section>

    <?php
    $PanelMigracion = false;
    require dirname(__DIR__) . '/views/admin/partials/mantenimiento.php';
    ?>

    <?php if ($Mensaje !== ''): ?>
        <div class="alert alert-<?= HRest($TipoMensaje) ?> border-0 shadow-sm rounded-4 fw-semibold"><?= HRest($Mensaje) ?></div>
    <?php endif; ?>
    <?php if (is_array($UltimaRestauracion)): ?>
        <div class="alert alert-info border-0" role="status">
            Última restauración confirmada en esta ventana: <?= HRest($UltimaRestauracion['fecha'] ?? '') ?>.
            Sentencias ejecutadas: <?= (int)($UltimaRestauracion['sentencias'] ?? 0) ?>.
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="Card SgceRestoreCard p-4 h-100">
                <div class="SgceRestoreCardHead"><div class="IconBox"><span class="SgceColorIcon" aria-hidden="true">📤</span></div><div><h4>Exportar respaldos</h4><p>Usa este respaldo para restaurar desde esta misma pantalla. No toca la estructura de la base de datos.</p></div></div>
                <div class="SgceRestoreInfo mb-3"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span><strong>Recomendado:</strong> “Solo datos” respalda las tablas de SGCE y se puede volver a importar desde esta pantalla. Las tablas externas se incluyen en el respaldo completo.</span></div>
                <div class="d-grid gap-3">
                    <a id="BtnExportarSoloDatosVerdeMetalico" data-sgce-descarga href="ExportarDatosBD.php" class="ActionBtn BtnRespaldosExportarVerdeMetalico SgceBtnUtility"><i class="fa-solid fa-file-export" aria-hidden="true"></i> EXPORTAR SOLO DATOS</a>
                    <a data-sgce-descarga href="RespaldoCompleto.php" class="ActionBtn BtnRespaldosImportarAzulMetalico SgceBtnUtility"><i class="fa-solid fa-box-archive" aria-hidden="true"></i> RESPALDO COMPLETO ZIP</a>
                </div>
                <div class="SgceRestoreInfo mt-3 mb-0"><i class="fa-solid fa-hard-drive" aria-hidden="true"></i><span>El ZIP completo añade la base de datos y los archivos físicos históricos de <strong>storage/planeaciones</strong>. Es un respaldo de contingencia; conserva también tus copias de seguridad de VM/Hestia.</span></div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="Card SgceRestoreCard p-4 h-100">
                <div class="SgceRestoreCardHead"><div class="IconBox"><span class="SgceColorIcon" aria-hidden="true">📥</span></div><div><h4>Importar respaldo de datos</h4><p>Sube un .sql generado por “Exportar solo datos”. SGCE valida una firma criptográfica propia de esta instalación antes de importar.</p></div></div>
                <form method="POST" enctype="multipart/form-data" data-sgce-confirm="import" data-sgce-confirm-title="CONFIRMAR IMPORTACIÓN" data-sgce-confirm-subtitle="IMPORTAR RESPALDO" data-sgce-confirm-message="¿REALMENTE DESEAS IMPORTAR ESTE RESPALDO?" data-sgce-confirm-detail="Esta acción puede fusionar, reemplazar datos escolares o reemplazar todo según el modo seleccionado. Revisa el archivo SQL y el modo antes de continuar." data-sgce-confirm-button="SÍ, IMPORTAR RESPALDO" data-sgce-confirm-loading="IMPORTANDO RESPALDO..." data-sgce-confirm-icon="fa-database">
                    <?= CampoCsrf() ?>
                    <div class="mb-3">
                        <label class="fw-bold mb-2" for="ArchivoSql">Archivo SQL</label>
                        <input type="file" name="ArchivoSql" id="ArchivoSql" accept=".sql" class="form-control FormControl" aria-describedby="CapacidadRespaldoSql" required>
                        <p id="CapacidadRespaldoSql" class="form-text mb-0">
                            <?php if (!$SubidaPhp['habilitada']): ?>
                                Las subidas están deshabilitadas en PHP.
                            <?php elseif ($SubidaPhp['limite_bytes'] !== null): ?>
                                Tope informado por PHP: <?= HRest(CapacidadesServidor::formatoBytes($SubidaPhp['limite_bytes'])) ?>.
                                El formulario necesita espacio adicional en el POST. El servidor web o el proxy pueden reducir el tamaño admitido.
                            <?php else: ?>
                                El servidor web, el proxy y el almacenamiento temporal pueden limitar el tamaño admitido.
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold mb-2">Modo de importación</label>
                        <select name="ModoImportacion" class="form-select FormControl" data-sgce-select="neutral" aria-label="Modo de importación">
                            <option value="fusionar">Fusionar/agregar datos sin borrar primero</option>
                            <option value="reemplazar_escolar">Borrar datos escolares y luego importar, conservando usuarios</option>
                            <option value="reemplazar_todo">Borrar TODO y luego importar, incluyendo usuarios</option>
                        </select>
                    </div>
                    <button id="BtnImportarRespaldoAzulMetalico" class="ActionBtn BtnRespaldosImportarAzulMetalico SgceBtnUtility w-100 border-0" name="ImportarRespaldo" value="1" type="submit"><i class="fa-solid fa-file-import" aria-hidden="true"></i> IMPORTAR RESPALDO</button>
                </form>
            </div>
        </div>

        <div class="col-12">
            <div class="Card SgceRestoreCard SgceDangerCard p-4">
                <div class="SgceRestoreCardHead SgceDangerHead"><div class="IconBox"><span class="SgceColorIcon" aria-hidden="true">⚠️</span></div><div><h4>Borrar datos escolares</h4><p>Esto borra grupos, alumnos, asignaciones, asistencias, calificaciones, avisos y bitácora. Conserva usuarios para que no pierdas acceso.</p></div></div>
                <form method="POST" class="row g-3 align-items-end" data-sgce-confirm="danger" data-sgce-confirm-title="CONFIRMAR BORRADO" data-sgce-confirm-subtitle="DATOS ESCOLARES" data-sgce-confirm-message="¿REALMENTE DESEAS BORRAR LOS DATOS ESCOLARES?" data-sgce-confirm-detail="Esta acción eliminará datos escolares y conservará usuarios. Debes escribir la frase solicitada para que el servidor acepte la operación." data-sgce-confirm-button="SÍ, BORRAR DATOS" data-sgce-confirm-loading="BORRANDO DATOS..." data-sgce-confirm-icon="fa-trash-can">
                    <?= CampoCsrf() ?>
                    <div class="col-lg-8">
                        <label class="fw-bold mb-2">Confirmación</label>
                        <input type="text" name="Confirmar" class="form-control FormControl" placeholder="Escribe: BORRAR DATOS ESCOLARES">
                    </div>
                    <div class="col-lg-4">
                        <button id="BtnBorrarDatosRojoFijo" class="ActionBtn BtnRespaldosBorrarRojoFijo w-100 border-0" type="submit" name="VaciarEscolar" value="1"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> BORRAR DATOS</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= SgceLayoutSharedJs(['assets/js/shared/file-picker.js', 'assets/js/admin/AdminSearchableSelects.js'], true, true) ?>
</body>
</html>
