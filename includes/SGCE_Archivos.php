<?php

use Sgce\Foundation\CapacidadesServidor;
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceContenidoHtaccessDenegacion() {
    return "Options -Indexes\n" .
        "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n" .
        "<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n" .
        "<FilesMatch \"\\.(php|phtml|phar|cgi|pl|py|sh|sql|log|bak|backup|old|orig|tmp|zip|tar|gz|7z|dm)$\">\n" .
        "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n" .
        "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n" .
        "</FilesMatch>\n";
}


function SgceAsegurarCarpetaProtegida($Dir) {
    $Dir = (string)$Dir;
    if ($Dir === '') { return false; }
    if (!is_dir($Dir)) { @mkdir($Dir, 0755, true); }
    if (!is_dir($Dir)) { return false; }
    $Htaccess = rtrim($Dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '.htaccess';
    $Contenido = SgceContenidoHtaccessDenegacion();
    if (!is_file($Htaccess) || trim((string)@file_get_contents($Htaccess)) !== trim($Contenido)) {
        @file_put_contents($Htaccess, $Contenido, LOCK_EX);
    }
    $Index = rtrim($Dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'index.html';
    if (!is_file($Index)) { @file_put_contents($Index, "<!doctype html><meta charset=\"utf-8\"><title>SGCE</title>\n", LOCK_EX); }
    @chmod($Htaccess, 0644);
    @chmod($Index, 0644);
    return true;
}


function SgcePrepararDirectoriosSeguros() {
    static $PreparadoEnRequest = false;
    $Raiz = dirname(__DIR__);
    if (defined('SGCE_LOG_DIR') && is_dir(SGCE_LOG_DIR) && is_writable(SGCE_LOG_DIR)) {
        @ini_set('error_log', rtrim(SGCE_LOG_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'php-runtime.log');
    }
    if ($PreparadoEnRequest) { return; }
    $PreparadoEnRequest = true;

    $StorageDir = $Raiz . '/storage';
    if (!is_dir($StorageDir)) { @mkdir($StorageDir, 0775, true); }
    $VersionSegura = defined('SGCE_VERSION') ? preg_replace('/[^A-Za-z0-9._-]/', '_', SGCE_VERSION) : 'actual';
    $Marcador = $StorageDir . '/.sgce_directorios_protegidos_' . $VersionSegura . '.ok';
    if (is_file($Marcador)) { return; }

    $LockDir = $StorageDir . '/locks';
    if (!is_dir($LockDir)) { @mkdir($LockDir, 0775, true); }
    $LockPath = $LockDir . '/directorios_seguros.lock';
    $Lock = @fopen($LockPath, 'c');
    if ($Lock) { @flock($Lock, LOCK_EX); }
    try {
        if (is_file($Marcador)) { return; }
        $Dirs = [
            $StorageDir,
            defined('SGCE_BACKUP_DIR') ? SGCE_BACKUP_DIR : $Raiz . '/storage/backups',
            defined('SGCE_LOG_DIR') ? SGCE_LOG_DIR : $Raiz . '/storage/logs',
            defined('SGCE_PLANEACIONES_DIR') ? SGCE_PLANEACIONES_DIR : $Raiz . '/storage/planeaciones',
            $Raiz . '/storage/tmp_uploads',
            $Raiz . '/storage/tmp_uploads/import_reports',
            $Raiz . '/storage/tmp_uploads/import_assignments',
            $Raiz . '/config',
            $Raiz . '/includes',
            $Raiz . '/modules',
            $Raiz . '/views',
            $Raiz . '/reports',
            $Raiz . '/repositories',
            $Raiz . '/services',
            $Raiz . '/public',
            $Raiz . '/cron',
        ];
        $ToolsDir = $Raiz . '/tools';
        if (is_dir($ToolsDir)) { $Dirs[] = $ToolsDir; }
        foreach (array_unique($Dirs) as $Dir) { SgceAsegurarCarpetaProtegida($Dir); }
        @file_put_contents($Marcador, 'SGCE directorios protegidos ' . date('c') . PHP_EOL, LOCK_EX);
        @chmod($Marcador, 0644);
    } finally {
        if ($Lock) { @flock($Lock, LOCK_UN); @fclose($Lock); }
    }
}


function SgceCarpetaPlaneaciones() {
    $Dir = defined('SGCE_PLANEACIONES_DIR') ? SGCE_PLANEACIONES_DIR : dirname(__DIR__) . '/storage/planeaciones';
    if (!is_dir($Dir)) { @mkdir($Dir, 0775, true); }
    return $Dir;
}


function SgcePrepararCarpetaDocentePlaneaciones($MaestroId, $Username) {
    $Base = SgceCarpetaPlaneaciones();
    $Dir = $Base . '/M' . (int)$MaestroId . '_' . SgceNombreArchivoSeguro($Username);
    if (!is_dir($Dir)) { @mkdir($Dir, 0775, true); }
    return $Dir;
}


function SgceExtensionesPlaneacionPermitidas() {
    return ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
}


function SgceMimePlaneacionPermitido($Extension, $Mime) {
    $Extension = strtolower(trim((string)$Extension));
    $Mime = strtolower(trim((string)$Mime));
    if ($Extension === '' || $Mime === '') { return false; }

    $Permitidos = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/msexcel', 'application/x-msexcel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/mspowerpoint', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/x-zip', 'application/x-zip-compressed', 'application/octet-stream'],
    ];

    return isset($Permitidos[$Extension]) && in_array($Mime, $Permitidos[$Extension], true);
}


function SgceArchivoPdfValido($Ruta) {
    $Firma = @file_get_contents($Ruta, false, null, 0, 5);
    return $Firma === '%PDF-';
}


function SgceArchivoOfficeBinarioValido($Ruta) {
    $Firma = @file_get_contents($Ruta, false, null, 0, 8);
    return $Firma === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
}


function SgceArchivoOoxmlValido($Ruta, $Extension) {
    // Validación estricta: Un OOXML moderno es un ZIP real.
    // Si el servidor no tiene ZipArchive, no se acepta por seguridad.
    if (!class_exists('ZipArchive')) { return false; }

    $Extension = strtolower((string)$Extension);
    $ArchivoPrincipal = [
        'docx' => 'word/document.xml',
        'xlsx' => 'xl/workbook.xml',
        'pptx' => 'ppt/presentation.xml',
    ][$Extension] ?? '';
    if ($ArchivoPrincipal === '') { return false; }

    $Zip = new ZipArchive();
    if ($Zip->open($Ruta) !== true) { return false; }

    $Valido = $Zip->locateName('[Content_Types].xml') !== false
        && $Zip->locateName('_rels/.rels') !== false
        && $Zip->locateName($ArchivoPrincipal) !== false;

    $MaxEntradas = 200;
    $MaxEntradaDescomprimida = 80 * 1024 * 1024;
    $MaxTotalDescomprimido = 160 * 1024 * 1024;
    $TotalDescomprimido = 0;
    if ($Zip->numFiles <= 0 || $Zip->numFiles > $MaxEntradas) { $Valido = false; }

    for ($I = 0; $Valido && $I < $Zip->numFiles; $I++) {
        $Nombre = (string)$Zip->getNameIndex($I);
        $Stat = $Zip->statIndex($I);
        $Size = is_array($Stat) ? (int)($Stat['size'] ?? 0) : 0;
        $CompSize = is_array($Stat) ? (int)($Stat['comp_size'] ?? 0) : 0;
        $TotalDescomprimido += max(0, $Size);
        if ($Nombre === '' || strpos($Nombre, "\0") !== false || str_starts_with($Nombre, '/') || str_contains($Nombre, '../')) {
            $Valido = false;
            break;
        }
        if ($Size > $MaxEntradaDescomprimida || $TotalDescomprimido > $MaxTotalDescomprimido) {
            $Valido = false;
            break;
        }
        if ($CompSize > 0 && $Size > 0 && ($Size / max(1, $CompSize)) > 120) {
            $Valido = false;
            break;
        }
    }

    $Zip->close();
    return $Valido;
}


function SgceArchivoPlaneacionFirmaValida($Ruta, $Extension) {
    $Extension = strtolower((string)$Extension);
    if ($Extension === 'pdf') { return SgceArchivoPdfValido($Ruta); }
    if (in_array($Extension, ['doc', 'xls', 'ppt'], true)) { return SgceArchivoOfficeBinarioValido($Ruta); }
    if (in_array($Extension, ['docx', 'xlsx', 'pptx'], true)) { return SgceArchivoOoxmlValido($Ruta, $Extension); }
    return false;
}


function SgceValidarArchivoPlaneacion($Archivo) {
    if (!isset($Archivo['error']) || $Archivo['error'] !== UPLOAD_ERR_OK) { return 'Selecciona un archivo válido.'; }
    if (!is_uploaded_file($Archivo['tmp_name'] ?? '')) { return 'La carga del archivo no es válida.'; }

    $Max = 25 * 1024 * 1024;
    if ((int)($Archivo['size'] ?? 0) <= 0 || (int)$Archivo['size'] > $Max) { return 'El archivo no debe superar 25 MB.'; }

    $Nombre = trim((string)($Archivo['name'] ?? ''));
    $LongitudNombre = function_exists('mb_strlen') ? mb_strlen($Nombre, 'UTF-8') : strlen($Nombre);
    if ($Nombre === '' || $LongitudNombre > 255) { return 'El nombre del archivo es inválido o demasiado largo.'; }
    $Ext = strtolower(pathinfo($Nombre, PATHINFO_EXTENSION));
    if (!in_array($Ext, SgceExtensionesPlaneacionPermitidas(), true)) { return 'Formato no permitido. Usa PDF, Word, Excel o PowerPoint.'; }

    if (function_exists('finfo_open')) {
        $Finfo = finfo_open(FILEINFO_MIME_TYPE);
        $Mime = $Finfo ? (string)finfo_file($Finfo, $Archivo['tmp_name']) : '';
        if (!SgceMimePlaneacionPermitido($Ext, $Mime)) {
            return 'El tipo real del archivo no coincide con su extensión. Sube un PDF, Word, Excel o PowerPoint válido.';
        }
    }

    if (!SgceArchivoPlaneacionFirmaValida($Archivo['tmp_name'], $Ext)) {
        return 'La firma interna del archivo no coincide con un documento válido. Sube un PDF, Word, Excel o PowerPoint real.';
    }

    return true;
}


function SgceNombrePlaneacionEstandar($CicloNombre, $MaestroNombre, $MateriaNombre, $Numero, $Extension = '', $VersionArchivo = 1) {
    $Ciclo = substr(SgceNombreArchivoSeguro((string)$CicloNombre), 0, 16);
    $Materia = substr(SgceNombreArchivoSeguro((string)$MateriaNombre), 0, 30);
    $Maestro = substr(SgceNombreArchivoSeguro((string)$MaestroNombre), 0, 30);
    $NumeroTxt = 'P' . str_pad((string)max(1, (int)$Numero), 2, '0', STR_PAD_LEFT);
    $Version = max(1, (int)$VersionArchivo);
    $VersionTxt = $Version > 1 ? '_V' . str_pad((string)$Version, 2, '0', STR_PAD_LEFT) : '';
    $Base = trim($Ciclo . '_' . $NumeroTxt . $VersionTxt . '_' . $Materia . '_' . $Maestro, '_');
    $Base = preg_replace('/_+/', '_', $Base);
    $Extension = strtolower(trim((string)$Extension, '. '));
    if ($Extension !== '' && preg_match('/^[a-z0-9]{2,8}$/', $Extension)) {
        return $Base . '.' . $Extension;
    }
    return $Base;
}


function SgceNombrePlaneacionInterno($CicloNombre, $MaestroNombre, $MateriaNombre, $Numero, $Extension = '', $VersionArchivo = 1) {
    $Base = pathinfo(SgceNombrePlaneacionEstandar($CicloNombre, $MaestroNombre, $MateriaNombre, $Numero, $Extension, $VersionArchivo), PATHINFO_FILENAME);
    $Extension = strtolower(trim((string)$Extension, '. '));
    $Sufijo = date('Ymd_His') . '_' . bin2hex(random_bytes(3));
    return $Base . '_' . $Sufijo . ($Extension !== '' ? '.' . $Extension : '');
}


function SgceTablasRespaldoSoloDatos(): array {
    return [
        'ConfiguracionSistema', 'Usuarios', 'UsuariosSesionesActividad', 'UsuariosActividadDiaria', 'MetricasSistema',
        'CiclosEscolares', 'OfertasEducativas', 'ConfiguracionesAcademicas', 'ProgramasEducativos', 'EtapasAcademicas',
        'Grupos', 'Alumnos', 'AlumnoInscripciones', 'MateriasCatalogo', 'MateriasGrupo', 'Asignaciones',
        'AsignacionDocenteHistorial', 'PeriodosEvaluacion', 'MigracionesCiclo', 'Calificaciones', 'CumplimientoCalificaciones',
        'Asistencias', 'AsistenciasArchivo', 'ConductaRegistros', 'KardexAlumno', 'KardexDetalle', 'Avisos',
        'Planeaciones', 'PlaneacionesVentanas', 'PlaneacionesVersiones', 'PlaneacionesProrrogas',
        'BitacoraMovimientos', 'BitacoraMovimientosArchivo', 'IntentosSeguridad',
    ];
}

function SgceColumnasInsertablesBackup($Pdo, $Tabla) {
    $Stmt = $Pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '``', $Tabla) . '`');
    $Columnas = [];
    while ($Col = $Stmt->fetch(PDO::FETCH_ASSOC)) {
        $Extra = strtolower((string)($Col['Extra'] ?? ''));
        if (strpos($Extra, 'generated') !== false) { continue; }
        $Columnas[] = $Col['Field'];
    }
    return $Columnas;
}


function SgceEscribirRespaldo($Flujo, string $Texto): void {
    if (fwrite($Flujo, $Texto) !== strlen($Texto)) { throw new RuntimeException('No se pudo escribir el respaldo SQL completo.'); }
}

function SgceIniciarLecturaRespaldo(PDO $Pdo): bool {
    if ($Pdo->inTransaction()) { return false; }
    $Pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $Pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    return true;
}

function SgcePresupuestoLoteRespaldo(PDO $Pdo): int {
    $Paquete = (int)$Pdo->query('SELECT @@session.max_allowed_packet')->fetchColumn();
    $Memoria = CapacidadesServidor::memoriaProcesoDisponible();
    return max(1, min(1048576, $Paquete > 0 ? $Paquete - 1024 : 1048576,
        $Memoria === null ? 1048576 : intdiv($Memoria, 8)));
}

function SgceCrearRespaldoSql($Pdo, $RutaArchivo, $SoloDatos = false, ?callable $Progreso = null) {
    SgcePrepararDirectoriosSeguros();
    $Directorio = realpath(dirname($RutaArchivo));
    if ($Directorio === false) { return false; }
    $Tmp = @tempnam($Directorio, '.sgce-respaldo-');
    if ($Tmp === false) { return false; }
    // tempnam puede usar el directorio global como respaldo. La publicación requiere el mismo directorio.
    if (dirname($Tmp) !== $Directorio) { @unlink($Tmp); return false; }
    $Handle = fopen($Tmp, 'r+b');
    if (!$Handle) { @unlink($Tmp); return false; }

    $LecturaPropia = false;
    $AtributoBuffer = class_exists(\Pdo\Mysql::class)
        ? \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY;
    try {
        $Ctx = hash_init('sha256', HASH_HMAC, SgceBackupSigningKey());
        $Cabecera = '-- SGCE_HMAC=';
        SgceEscribirRespaldo($Handle, $Cabecera . str_repeat('0', 64) . "\n");
        $Escribir = static function (string $Texto) use ($Handle, $Ctx): void {
            SgceEscribirRespaldo($Handle, $Texto);
            hash_update($Ctx, $Texto);
        };
        $LecturaPropia = SgceIniciarLecturaRespaldo($Pdo);
        $PresupuestoLote = SgcePresupuestoLoteRespaldo($Pdo);
        $Escribir("-- SGCE respaldo automatico\n-- Fecha: " . date('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n");
        $Tablas = $Pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if ($SoloDatos) {
            $Tablas = array_intersect(SgceTablasRespaldoSoloDatos(), $Tablas);
        }
        $TotalTablas = count($Tablas);
        $NumeroTabla = 0;
        foreach ($Tablas as $Tabla) {
            $NumeroTabla++;
            $Etapa = "Generando SQL · tabla {$NumeroTabla} de {$TotalTablas}";
            $Progreso && $Progreso($Etapa, $NumeroTabla - 1, $TotalTablas);
            $TablaSql = '`' . str_replace('`', '``', $Tabla) . '`';
            if (!$SoloDatos) {
                $Create = $Pdo->query('SHOW CREATE TABLE ' . $TablaSql)->fetch(PDO::FETCH_ASSOC);
                $CreateSql = $Create['Create Table'] ?? array_values($Create)[1];
                $Escribir("DROP TABLE IF EXISTS {$TablaSql};\n" . $CreateSql . ";\n\n");
            }
            if (in_array($Tabla, ['UsuariosTokensSeguridad', 'AvisosAcademicosCorreo'], true)) {
                $Escribir("-- Se omite el estado de seguridad o de envíos de esta tabla.\n\n");
                continue;
            }
            $Columnas = SgceColumnasInsertablesBackup($Pdo, $Tabla);
            if (!$Columnas) { continue; }
            $ColumnasSql = array_map(fn($C) => '`' . str_replace('`', '``', $C) . '`', $Columnas);
            $Prefijo = 'INSERT INTO ' . $TablaSql . ' (' . implode(',', $ColumnasSql) . ') VALUES ';
            $BaseBytes = strlen($Prefijo) + 2;
            $Lote = [];
            $Bytes = $BaseBytes;
            $BufferAnterior = $Pdo->getAttribute($AtributoBuffer);
            $Pdo->setAttribute($AtributoBuffer, false);
            $Stmt = null;
            try {
                $Stmt = $Pdo->query('SELECT ' . implode(',', $ColumnasSql) . ' FROM ' . $TablaSql);
                while ($Row = $Stmt->fetch(PDO::FETCH_ASSOC)) {
                    $Vals = [];
                    foreach ($Columnas as $Col) {
                        if ($Tabla === 'Usuarios' && in_array($Col, ['SessionToken','SessionTokenExpira'], true)) { $Vals[] = 'NULL'; continue; }
                        $Valor = $Row[$Col] ?? null;
                        if ($Col === 'ArchivoGuardado' && is_string($Valor)
                            && in_array($Tabla, ['Planeaciones', 'PlaneacionesVersiones'], true)) {
                            $Valor = SgceRutaPlaneacionRelativa($Valor);
                        }
                        $Vals[] = $Valor === null ? 'NULL' : $Pdo->quote((string)$Valor);
                    }
                    $Tupla = '(' . implode(',', $Vals) . ')';
                    $Largo = strlen($Tupla);
                    if ($Lote && (count($Lote) >= 200 || $Bytes + 1 + $Largo > $PresupuestoLote)) {
                        $Escribir($Prefijo . implode(',', $Lote) . ";\n");
                        $Lote = [];
                        $Bytes = $BaseBytes;
                    }
                    $Bytes += $Largo + ($Lote ? 1 : 0);
                    $Lote[] = $Tupla;
                }
                if ($Lote) { $Escribir($Prefijo . implode(',', $Lote) . ";\n"); }
                $Escribir("\n");
                $Progreso && $Progreso($Etapa, $NumeroTabla, $TotalTablas);
            } finally {
                if ($Stmt instanceof PDOStatement) { $Stmt->closeCursor(); }
                $Pdo->setAttribute($AtributoBuffer, $BufferAnterior);
            }
        }
        $Escribir("SET FOREIGN_KEY_CHECKS=1;\n");
        if ($LecturaPropia) { $Pdo->commit(); }
        $Progreso && $Progreso('Finalizando la firma del archivo SQL…');
        if (fseek($Handle, strlen($Cabecera), SEEK_SET) !== 0) { return false; }
        SgceEscribirRespaldo($Handle, hash_final($Ctx));
        if (!fflush($Handle)) { throw new RuntimeException('No se pudo completar el SQL temporal.'); }
        fclose($Handle);
        $Handle = null;
        if (!rename($Tmp, $RutaArchivo)) { return false; }
        @chmod($RutaArchivo, 0640);
        return true;
    } finally {
        if (is_resource($Handle)) { fclose($Handle); }
        if ($LecturaPropia && $Pdo->inTransaction()) { $Pdo->rollBack(); }
        @unlink($Tmp);
    }
}


function SgceGenerarBackupAutomatico($Pdo, $Frecuencia = 'diario', $Retener = 14) {
    $Frecuencia = in_array($Frecuencia, ['diario', 'semanal'], true) ? $Frecuencia : 'diario';
    $Retener = max(3, min(60, (int)$Retener));
    $Dir = defined('SGCE_BACKUP_DIR') ? SGCE_BACKUP_DIR : dirname(__DIR__) . '/storage/backups';
    if (!is_dir($Dir) && !@mkdir($Dir, 0775, true) && !is_dir($Dir)) {
        throw new RuntimeException('No se pudo crear la carpeta de respaldos automáticos.');
    }
    if (!is_writable($Dir)) {
        throw new RuntimeException('La carpeta de respaldos automáticos no tiene permisos de escritura.');
    }
    $Bloqueo = fopen($Dir . '/.backup-programado.lock', 'c');
    if (!$Bloqueo) { throw new RuntimeException('No se pudo abrir el candado de los respaldos programados.'); }
    try {
        if (!flock($Bloqueo, LOCK_EX)) { throw new RuntimeException('No se pudo adquirir el candado de los respaldos programados.'); }
        $Sufijo = $Frecuencia === 'semanal' ? date('o_W') : date('Ymd');
        $Archivo = $Dir . '/AutoBackup_' . ucfirst($Frecuencia) . '_' . $Sufijo . '.sql';
        if (is_file($Archivo) && SgceFirmaArchivoRespaldoValida($Archivo)) { return $Archivo; }
        if (!SgceCrearRespaldoSql($Pdo, $Archivo, false)) {
            throw new RuntimeException('No se pudo generar el archivo de respaldo automático.');
        }
        $Archivos = glob($Dir . '/AutoBackup_' . ucfirst($Frecuencia) . '_*.sql') ?: [];
        rsort($Archivos);
        foreach (array_slice($Archivos, $Retener) as $Viejo) { @unlink($Viejo); }
        return $Archivo;
    } finally {
        fclose($Bloqueo);
    }
}


function SgceBackupSigningKeyEsPlaceholder(string $Key): bool {
    $Key = strtolower(trim($Key));
    return in_array($Key, [
        'cambia_este_valor_por_64_bytes_hexadecimales_generados_con_random_bytes',
        'change_me',
        'changeme',
    ], true);
}

function SgceBackupSigningKeyHexValida(string $Key): bool {
    return preg_match('/^[a-f0-9]{128}$/i', trim($Key)) === 1 && hex2bin(trim($Key)) !== false;
}

function SgceLeerBackupSigningKeyPersistida(): string {
    $Rutas = [
        dirname(__DIR__) . '/config/backup_signing.local.php',
        dirname(__DIR__) . '/storage/keys/backup_signing.key',
    ];

    foreach ($Rutas as $Ruta) {
        if (!is_file($Ruta) || !is_readable($Ruta)) { continue; }
        $Valor = '';
        if (str_ends_with($Ruta, '.php')) {
            $Leido = require $Ruta;
            $Valor = is_string($Leido) ? trim($Leido) : '';
        } else {
            $Valor = trim((string)file_get_contents($Ruta));
        }
        if (SgceBackupSigningKeyHexValida($Valor)) { return $Valor; }
    }

    return '';
}

function SgcePersistirBackupSigningKeyGenerada(string $Key): void {
    $Rutas = [
        dirname(__DIR__) . '/config/backup_signing.local.php' => "<?php\nreturn '" . $Key . "';\n",
        dirname(__DIR__) . '/storage/keys/backup_signing.key' => $Key . "\n",
    ];

    foreach ($Rutas as $Ruta => $Contenido) {
        $Dir = dirname($Ruta);
        if (!is_dir($Dir) && !@mkdir($Dir, 0775, true) && !is_dir($Dir)) { continue; }
        if (!is_writable($Dir)) { continue; }
        $Tmp = $Ruta . '.tmp.' . bin2hex(random_bytes(6));
        if (@file_put_contents($Tmp, $Contenido, LOCK_EX) === false) { @unlink($Tmp); continue; }
        @chmod($Tmp, 0600);
        if (@rename($Tmp, $Ruta)) {
            @chmod($Ruta, 0600);
            error_log('SGCE: backup_signing_key ausente en una instalación existente; se generó una clave persistente para respaldos HMAC. Conserva este archivo junto con tus respaldos.');
            return;
        }
        @unlink($Tmp);
    }

    throw new RuntimeException('No fue posible persistir la clave privada de respaldos. Revisa permisos en config/ o storage/keys/.');
}

function SgceObtenerOGenerarBackupSigningKeyHex(): string {
    $Persistida = SgceLeerBackupSigningKeyPersistida();
    if ($Persistida !== '') { return $Persistida; }

    $LockPath = dirname(__DIR__) . '/storage/keys/.backup_signing.lock';
    $LockDir = dirname($LockPath);
    if (!is_dir($LockDir) && !@mkdir($LockDir, 0775, true) && !is_dir($LockDir)) {
        throw new RuntimeException('No fue posible preparar el bloqueo de clave privada de respaldos.');
    }

    $Lock = @fopen($LockPath, 'c');
    if (!$Lock) {
        throw new RuntimeException('No fue posible abrir el bloqueo de clave privada de respaldos.');
    }

    if (!flock($Lock, LOCK_EX)) {
        fclose($Lock);
        throw new RuntimeException('No fue posible bloquear la generación de clave privada de respaldos.');
    }

    try {
        $Persistida = SgceLeerBackupSigningKeyPersistida();
        if ($Persistida !== '') { return $Persistida; }

        $Nueva = bin2hex(random_bytes(64));
        SgcePersistirBackupSigningKeyGenerada($Nueva);
        return $Nueva;
    } finally {
        flock($Lock, LOCK_UN);
        fclose($Lock);
    }
}

function SgceBackupSigningKey(): string {
    $Key = defined('SGCE_BACKUP_SIGNING_KEY') ? trim((string)SGCE_BACKUP_SIGNING_KEY) : '';
    if ($Key === '') { $Key = trim((string)(getenv('SGCE_BACKUP_SIGNING_KEY') ?: '')); }

    if ($Key === '') {
        $Key = SgceObtenerOGenerarBackupSigningKeyHex();
    }

    if (SgceBackupSigningKeyEsPlaceholder($Key)) {
        throw new RuntimeException('La clave backup_signing_key conserva un valor placeholder. Genérala con: bin2hex(random_bytes(64)).');
    }

    if (!SgceBackupSigningKeyHexValida($Key)) {
        throw new RuntimeException('La clave backup_signing_key debe ser hexadecimal de 64 bytes. Genérala con: bin2hex(random_bytes(64)).');
    }

    $Binaria = hex2bin(trim($Key));
    if ($Binaria === false || strlen($Binaria) !== 64) {
        throw new RuntimeException('La clave backup_signing_key no se pudo interpretar como hexadecimal válido.');
    }
    return $Binaria;
}

function SgceCalcularFirmaRespaldo(string $Ruta, ?callable $Progreso = null): string|false {
    if ($Progreso === null) { return hash_hmac_file('sha256', $Ruta, SgceBackupSigningKey()); }
    $Entrada = fopen($Ruta, 'rb');
    if (!$Entrada) { return false; }
    try {
        $Ctx = hash_init('sha256', HASH_HMAC, SgceBackupSigningKey());
        $Total = (int)(fstat($Entrada)['size'] ?? 0);
        $Leidos = 0;
        $Progreso('Calculando la firma del archivo SQL', 0, $Total);
        while (!feof($Entrada)) {
            $Chunk = fread($Entrada, 1024 * 1024);
            if ($Chunk === false) { return false; }
            if ($Chunk !== '') {
                hash_update($Ctx, $Chunk);
                $Leidos += strlen($Chunk);
                $Progreso('Calculando la firma del archivo SQL', $Leidos, $Total);
            }
        }
        return hash_final($Ctx);
    } finally {
        fclose($Entrada);
    }
}

function SgceFirmarArchivoRespaldo(string $RutaOrigen, string $RutaDestino, ?callable $Progreso = null): bool {
    if (!is_file($RutaOrigen) || !is_readable($RutaOrigen)) { return false; }
    $Firma = SgceCalcularFirmaRespaldo($RutaOrigen, $Progreso);
    if ($Firma === false) { return false; }
    $In = fopen($RutaOrigen, 'rb');
    $Out = fopen($RutaDestino, 'wb');
    if (!$In || !$Out) {
        if ($In) { fclose($In); }
        if ($Out) { fclose($Out); }
        return false;
    }
    $Cabecera = '-- SGCE_HMAC=' . $Firma . "\n";
    if (fwrite($Out, $Cabecera) !== strlen($Cabecera)) { fclose($In); fclose($Out); return false; }
    $Total = (int)(fstat($In)['size'] ?? 0);
    $Escritos = 0;
    $Progreso && $Progreso('Escribiendo el SQL firmado', 0, $Total);
    while (!feof($In)) {
        $Chunk = fread($In, 1024 * 1024);
        if ($Chunk === false) { fclose($In); fclose($Out); return false; }
        if ($Chunk !== '') {
            $Tamano = strlen($Chunk);
            if (fwrite($Out, $Chunk) !== $Tamano) { fclose($In); fclose($Out); return false; }
            $Escritos += $Tamano;
            $Progreso && $Progreso('Escribiendo el SQL firmado', $Escritos, $Total);
        }
    }
    fclose($In);
    fclose($Out);
    return true;
}

function SgceEnviarArchivoSqlFirmado(string $RutaSqlSinFirma, string $NombreArchivo, ?callable $Progreso = null): void {
    if (!is_file($RutaSqlSinFirma) || !is_readable($RutaSqlSinFirma)) {
        throw new RuntimeException('No se pudo leer el respaldo temporal.');
    }
    $Firma = SgceCalcularFirmaRespaldo($RutaSqlSinFirma, $Progreso);
    if ($Firma === false) { throw new RuntimeException('No se pudo firmar el respaldo temporal.'); }
    $In = fopen($RutaSqlSinFirma, 'rb');
    if (!$In) { throw new RuntimeException('No se pudo abrir el respaldo temporal.'); }
    $CabeceraFirma = '-- SGCE_HMAC=' . $Firma . "\n";
    $Tamano = fstat($In);
    SgceHeaderDescarga($NombreArchivo, 'application/sql; charset=utf-8');
    SgceEnviarHeadersNoCacheDescarga();
    if ($Tamano !== false && !headers_sent()) {
        header('Content-Length: ' . ($Tamano['size'] + strlen($CabeceraFirma)));
    }
    $Progreso && $Progreso('Archivo SQL generado', 1, 1);
    echo $CabeceraFirma;
    while (!feof($In)) {
        $Chunk = fread($In, 1024 * 1024);
        if ($Chunk === false) { break; }
        if ($Chunk !== '') { echo $Chunk; }
        if (function_exists('flush')) { flush(); }
    }
    fclose($In);
}

function SgceLeerCabeceraFirmaRespaldo($Flujo): ?string {
    // Encabezado ASCII de 77 bytes y salto de línea LF o CRLF.
    $Linea = fgets($Flujo, 80);
    return is_string($Linea) && preg_match('/\A-- SGCE_HMAC=([a-f0-9]{64})(?:\r?\n)?\z/i', $Linea, $M)
        ? strtolower($M[1]) : null;
}

function SgceFirmaArchivoRespaldoValida(string $RutaArchivo, ?callable $Progreso = null): bool {
    if (!is_file($RutaArchivo) || !is_readable($RutaArchivo)) { return false; }
    $Handle = fopen($RutaArchivo, 'rb');
    if (!$Handle) { return false; }
    try {
        $Firma = SgceLeerCabeceraFirmaRespaldo($Handle);
        if ($Firma === null) { return false; }
        $Ctx = hash_init('sha256', HASH_HMAC, SgceBackupSigningKey());
        $TotalBytes = (int)(fstat($Handle)['size'] ?? 0);
        $Progreso && $Progreso('Comprobando la firma del respaldo', 0, $TotalBytes);
        while (!feof($Handle)) {
            $Chunk = fread($Handle, 1024 * 1024);
            if ($Chunk === false) { return false; }
            if ($Chunk !== '') {
                hash_update($Ctx, $Chunk);
                $Progreso && $Progreso('Comprobando la firma del respaldo', (int)ftell($Handle), $TotalBytes);
            }
        }
        return hash_equals($Firma, hash_final($Ctx));
    } catch (Throwable $E) {
        return false;
    } finally {
        fclose($Handle);
    }
}


/** Convierte rutas de documentos de planeaciones a una representación portable. */
function SgceRutaPlaneacionRelativa(string $Ruta): string {
    $Ruta = trim($Ruta);
    if ($Ruta === '') { return ''; }
    $Base = realpath(SgceCarpetaPlaneaciones());
    $Real = realpath($Ruta);
    if ($Base && $Real) {
        $BaseSeguro = rtrim($Base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($Real, $BaseSeguro) === 0) {
            return str_replace(DIRECTORY_SEPARATOR, '/', substr($Real, strlen($BaseSeguro)));
        }
    }
    return $Ruta;
}

function SgceResolverRutaPlaneacion(string $RutaGuardada): ?string {
    $RutaGuardada = trim($RutaGuardada);
    if ($RutaGuardada === '' || strpos($RutaGuardada, "\0") !== false) { return null; }
    $Base = realpath(SgceCarpetaPlaneaciones());
    if (!$Base) { return null; }
    $BaseSeguro = rtrim($Base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    $EsAbsoluta = str_starts_with($RutaGuardada, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\\\\\/]/', $RutaGuardada) === 1;
    $Candidato = $EsAbsoluta ? $RutaGuardada : $BaseSeguro . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($RutaGuardada, '/\\'));
    $Real = realpath($Candidato);
    if (!$Real || strpos($Real, $BaseSeguro) !== 0 || !is_file($Real)) { return null; }
    return $Real;
}
