<?php

use Sgce\Foundation\CapacidadesServidor;
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_Progreso.php';
$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'respaldos', 'Solo el administrador puede generar respaldos completos.');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    exit('El servidor no tiene disponible la extensión ZIP requerida para este respaldo.');
}

$TmpSql = tempnam(sys_get_temp_dir(), 'sgce_full_sql_');
$TmpZip = tempnam(sys_get_temp_dir(), 'sgce_full_zip_');
if ($TmpSql === false || $TmpZip === false) {
    if (is_string($TmpSql)) { @unlink($TmpSql); }
    if (is_string($TmpZip)) { @unlink($TmpZip); }
    http_response_code(500);
    exit('No se pudo preparar el respaldo temporal.');
}

$Zip = null;
$LecturaPropia = false;
try {
    SgcePublicarProgreso('Preparando tablas del respaldo…');
    $LecturaPropia = SgceIniciarLecturaRespaldo($Pdo);
    $Referencias = $Pdo->query("SELECT ArchivoGuardado FROM Planeaciones WHERE ArchivoGuardado <> ''
        UNION SELECT ArchivoGuardado FROM PlaneacionesVersiones WHERE ArchivoGuardado <> ''")->fetchAll(PDO::FETCH_COLUMN);
    if (!SgceCrearRespaldoSql($Pdo, $TmpSql, false, 'SgcePublicarProgreso')) {
        throw new RuntimeException('No se pudo generar la copia SQL del sistema.');
    }
    if ($LecturaPropia) { $Pdo->commit(); }

    $Zip = new ZipArchive();
    if ($Zip->open($TmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No se pudo crear el paquete ZIP de respaldo.');
    }

    $RutaSqlZip = 'database/Respaldo_SGCE.sql';
    $HuellaSql = hash_file('sha256', $TmpSql);
    if ($HuellaSql === false || !$Zip->addFile($TmpSql, $RutaSqlZip)) {
        throw new RuntimeException('No se pudo incorporar el SQL al respaldo ZIP.');
    }
    $Huellas = [$RutaSqlZip => $HuellaSql];

    SgcePublicarProgreso('Recopilando documentos de planeaciones…');
    $BasePlaneaciones = realpath(SgceCarpetaPlaneaciones());
    $Archivos = 0;
    $Bytes = 0;
    $BytesAlmacenados = 0;
    $LibreTemporal = CapacidadesServidor::espacioLibre(dirname($TmpZip));
    if ($BasePlaneaciones && is_dir($BasePlaneaciones)) {
        $Iterador = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($BasePlaneaciones, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        $BaseSeguro = rtrim($BasePlaneaciones, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach ($Iterador as $Info) {
            if (!$Info instanceof SplFileInfo || !$Info->isFile() || $Info->isLink()) { continue; }
            $Ruta = $Info->getRealPath();
            if (!$Ruta || strpos($Ruta, $BaseSeguro) !== 0) { continue; }
            $NombreBase = $Info->getFilename();
            if (in_array($NombreBase, ['.htaccess', 'index.html', '.sgce_protected'], true)) { continue; }
            $Relativa = str_replace(DIRECTORY_SEPARATOR, '/', substr($Ruta, strlen($BaseSeguro)));
            if ($Relativa === '' || in_array('..', explode('/', $Relativa), true)) { continue; }
            $Tamano = (int)$Info->getSize();
            $Bytes += max(0, $Tamano);
            $Archivos++;
            if ($Archivos > 20000 || $Bytes > 3 * 1024 * 1024 * 1024) {
                throw new RuntimeException('El respaldo documental supera el límite de seguridad (20,000 archivos o 3 GB). Usa el respaldo del servidor/VM para este volumen.');
            }
            $RutaZip = 'planeaciones/' . $Relativa;
            $Huella = hash_file('sha256', $Ruta);
            if ($Huella === false || !$Zip->addFile($Ruta, $RutaZip)) {
                throw new RuntimeException('No se pudo agregar un documento al respaldo completo.');
            }
            // OOXML contiene un ZIP. Almacenarlo directamente evita comprimirlo de nuevo.
            if (in_array(strtolower($Info->getExtension()), ['docx', 'xlsx', 'pptx'], true)) {
                $BytesAlmacenados += max(0, $Tamano);
                if ($LibreTemporal !== null && $BytesAlmacenados >= $LibreTemporal) {
                    throw new RuntimeException('El espacio temporal no alcanza para guardar los documentos del respaldo ZIP.');
                }
                if (!$Zip->setCompressionName($RutaZip, ZipArchive::CM_STORE)) {
                    throw new RuntimeException('No se pudo configurar el almacenamiento de un documento en el ZIP.');
                }
            }
            $Huellas[$RutaZip] = $Huella;
        }
    }

    foreach ($Referencias as $Referencia) {
        $Ruta = SgceResolverRutaPlaneacion((string)$Referencia);
        if ($Ruta === null || !isset($Huellas['planeaciones/' . SgceRutaPlaneacionRelativa($Ruta)])) {
            throw new RuntimeException('Falta al menos un documento registrado en la instantánea de la base.');
        }
    }

    $Manifest = [
        'producto' => 'SGCE',
        'version' => class_exists('Sgce\\Foundation\\Version') ? \Sgce\Foundation\Version::current() : (trim((string)@file_get_contents(dirname(__DIR__) . '/VERSION.txt')) ?: 'desconocida'),
        'generado' => date('c'),
        'tipo' => 'RESPALDO_COMPLETO_CONTINGENCIA',
        'documentos_planeaciones' => $Archivos,
        'bytes_planeaciones' => $Bytes,
        'incluye' => ['database/Respaldo_SGCE.sql', 'planeaciones/'],
        'seguridad' => 'Omite los enlaces de seguridad, tokens de sesión activos y filas de la cola de correo.',
        'nota_restauracion' => 'Este ZIP es un respaldo de contingencia. La pantalla RestaurarBD.php acepta el respaldo SOLO DATOS; para una recuperación total del servidor conserva también tus respaldos de VM/Hestia.',
    ];
    $JsonManifest = json_encode($Manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $Control = '';
    foreach ($Huellas as $Nombre => $Huella) {
        if (str_contains($Nombre, "\n") || str_contains($Nombre, "\r")) {
            throw new RuntimeException('El respaldo contiene una ruta incompatible con el manifiesto.');
        }
        $Control .= $Huella . '  ' . $Nombre . "\n";
    }
    if (!$Zip->addFromString('MANIFEST.json', $JsonManifest)
        || !$Zip->addFromString('CHECKSUMS.sha256', $Control)
        || !$Zip->addFromString('LEEME_RESTAURACION.txt', "SGCE · Respaldo completo de contingencia\n\nVerifica CHECKSUMS.sha256 después de extraer. Restaura el SQL en una base aislada y recupera los documentos desde planeaciones/. Guarda la configuración privada y la clave de firma por separado.\n\nLa restauración escolar de la aplicación utiliza un SQL firmado de solo datos. Este ZIP es para recuperación total.\n")) {
        throw new RuntimeException('No se pudieron agregar los metadatos del respaldo.');
    }

    SgcePublicarProgreso('Comprimiendo el archivo ZIP…');
    if (method_exists($Zip, 'registerProgressCallback')) {
        $Zip->registerProgressCallback(0.01, static function (float $Fraccion): void {
            SgcePublicarProgreso('Compresión del archivo ZIP', (int)floor($Fraccion * 1000), 1000);
        });
    }
    if (!$Zip->close()) { throw new RuntimeException('No se pudo finalizar el respaldo ZIP.'); }
    $Zip = null;

    SgcePublicarProgreso('Verificando las huellas del respaldo…');
    $Verificacion = new ZipArchive();
    if ($Verificacion->open($TmpZip, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
        throw new RuntimeException('No se pudo volver a abrir el respaldo.');
    }
    try {
        foreach ($Huellas as $Nombre => $Esperada) {
            $Flujo = $Verificacion->getStream($Nombre);
            if ($Flujo === false) { throw new RuntimeException('Falta un archivo dentro del respaldo.'); }
            try {
                $Hash = hash_init('sha256');
                $Leidos = hash_update_stream($Hash, $Flujo);
                $Info = $Verificacion->statName($Nombre);
                if ($Info === false || $Leidos !== $Info['size'] || !hash_equals($Esperada, hash_final($Hash))) {
                    throw new RuntimeException('Un archivo cambió mientras se generaba el respaldo. Repite la operación.');
                }
            } finally {
                fclose($Flujo);
            }
        }
    } finally {
        $Verificacion->close();
    }
    RegistrarBitacora($Pdo, $UserSession, 'GENERAR_RESPALDO_COMPLETO', 'BASE_DE_DATOS', null, 'RESPALDO ZIP: BD + ' . $Archivos . ' DOCUMENTO(S) DE PLANEACIONES');

    SgcePublicarProgreso('Archivo ZIP generado', 1, 1);
    $Nombre = 'Respaldo_Completo_SGCE_' . date('Ymd_His') . '.zip';
    if (ob_get_length()) { @ob_end_clean(); }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $Nombre . '"');
    header('Content-Length: ' . filesize($TmpZip));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    readfile($TmpZip);
} catch (Throwable $E) {
    if ($LecturaPropia && $Pdo->inTransaction()) { $Pdo->rollBack(); }
    if ($Zip instanceof ZipArchive) { @$Zip->close(); }
    $Codigo = function_exists('SgceRegistrarErrorTecnico') ? SgceRegistrarErrorTecnico('RESPALDO_COMPLETO', $E) : '';
    http_response_code(500);
    echo 'No se pudo generar el respaldo completo.' . ($Codigo !== '' ? ' Código: ' . htmlspecialchars($Codigo, ENT_QUOTES, 'UTF-8') : '');
} finally {
    @unlink($TmpSql);
    @unlink($TmpZip);
}
exit;
