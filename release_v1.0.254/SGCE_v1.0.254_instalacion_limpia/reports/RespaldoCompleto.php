<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_Progreso.php';
$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'respaldos', 'Solo el administrador puede generar respaldos completos.');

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
@unlink($TmpZip); // ZipArchive crea el archivo.

$Zip = null;
try {
    SgcePublicarProgreso('Preparando tablas del respaldo…');
    if (!SgceCrearRespaldoSql($Pdo, $TmpSql, false, 'SgcePublicarProgreso')) {
        throw new RuntimeException('No se pudo generar la copia SQL del sistema.');
    }

    $Zip = new ZipArchive();
    if ($Zip->open($TmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No se pudo crear el paquete ZIP de respaldo.');
    }

    $Zip->addFile($TmpSql, 'database/Respaldo_SGCE.sql');

    SgcePublicarProgreso('Recopilando documentos de planeaciones…');
    $BasePlaneaciones = realpath(SgceCarpetaPlaneaciones());
    $Archivos = 0;
    $Bytes = 0;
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
            if ($Relativa === '' || str_contains($Relativa, '..')) { continue; }
            $Tamano = (int)$Info->getSize();
            $Bytes += max(0, $Tamano);
            $Archivos++;
            if ($Archivos > 20000 || $Bytes > 3 * 1024 * 1024 * 1024) {
                throw new RuntimeException('El respaldo documental supera el límite de seguridad (20,000 archivos o 3 GB). Usa el respaldo del servidor/VM para este volumen.');
            }
            if (!$Zip->addFile($Ruta, 'planeaciones/' . $Relativa)) {
                throw new RuntimeException('No se pudo agregar un documento al respaldo completo.');
            }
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
        'seguridad' => 'No incluye filas de UsuariosTokensSeguridad ni tokens de sesión activos.',
        'nota_restauracion' => 'Este ZIP es un respaldo de contingencia. La pantalla RestaurarBD.php acepta el respaldo SOLO DATOS; para una recuperación total del servidor conserva también tus respaldos de VM/Hestia.',
    ];
    $Zip->addFromString('MANIFEST.json', json_encode($Manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $Zip->addFromString('LEEME_RESTAURACION.txt', "SGCE - RESPALDO COMPLETO DE CONTINGENCIA\n\nIncluye:\n- database/Respaldo_SGCE.sql: estructura + datos de la base.\n- planeaciones/: archivos físicos históricos de planeaciones.\n\nIMPORTANTE:\nLa opción Importar respaldo de datos dentro de SGCE utiliza archivos SOLO DATOS firmados, no este ZIP. Este paquete está pensado para contingencia/archivo externo y debe conservarse junto con los respaldos de tu servidor o VM.\nLos enlaces de activación/recuperación activos no se incluyen.\n");

    SgcePublicarProgreso('Comprimiendo el archivo ZIP…');
    if (method_exists($Zip, 'registerProgressCallback')) {
        $Zip->registerProgressCallback(0.01, static function (float $Fraccion): void {
            SgcePublicarProgreso('Compresión del archivo ZIP', (int)floor($Fraccion * 1000), 1000);
        });
    }
    if (!$Zip->close()) { throw new RuntimeException('No se pudo finalizar el respaldo ZIP.'); }
    $Zip = null;

    if (!is_file($TmpZip) || filesize($TmpZip) <= 0) { throw new RuntimeException('El respaldo ZIP quedó vacío.'); }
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
    if ($Zip instanceof ZipArchive) { @$Zip->close(); }
    $Codigo = function_exists('SgceRegistrarErrorTecnico') ? SgceRegistrarErrorTecnico('RESPALDO_COMPLETO', $E) : '';
    http_response_code(500);
    echo 'No se pudo generar el respaldo completo.' . ($Codigo !== '' ? ' Código: ' . htmlspecialchars($Codigo, ENT_QUOTES, 'UTF-8') : '');
} finally {
    @unlink($TmpSql);
    @unlink($TmpZip);
}
exit;
