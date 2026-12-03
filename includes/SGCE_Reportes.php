<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once __DIR__ . '/SGCE_Pdf.php';
require_once __DIR__ . '/SGCE_Progreso.php';

function SgceReporteFormato($Valor): string {
    $V = strtolower(trim((string)$Valor));
    if (in_array($V, ['xlsx','excel'], true)) { return 'Excel'; }
    if (in_array($V, ['imprimir','print','html'], true)) { return 'Imprimir'; }
    return 'Pdf';
}

function SgceReporteSubtituloCiclo(PDO $Pdo, string $Extra = '', int $CicloId = 0): string {
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $Ciclo = [];
    if ($CicloId > 0) {
        $St = $Pdo->prepare('SELECT Id, Nombre FROM CiclosEscolares WHERE Id = ? LIMIT 1');
        $St->execute([$CicloId]);
        $Ciclo = $St->fetch() ?: [];
    }
    if (!$Ciclo) { $Ciclo = SgceCicloActivo($Pdo); }
    $Partes = [];
    if (!empty($Ciclo['Nombre'])) { $Partes[] = 'Ciclo ' . $Ciclo['Nombre']; }
    if ($Extra !== '') { $Partes[] = $Extra; }
    if (!empty($Cfg['ClaveCentroTrabajo'])) { $Partes[] = 'CCT ' . $Cfg['ClaveCentroTrabajo']; }
    return implode(' · ', $Partes);
}

function SgceReporteFilasPdf(array $Columnas, array $Filas): array {
    $Salida = [];
    foreach ($Filas as $Fila) {
        $R = [];
        foreach ($Columnas as $Col) {
            $Key = (string)($Col['key'] ?? '');
            $Valor = is_array($Fila) ? ($Fila[$Key] ?? '') : '';
            $R[] = (string)$Valor;
        }
        $Salida[] = $R;
    }
    return $Salida;
}

function SgceReporteImprimir(PDO $Pdo, string $Titulo, string $Subtitulo, array $Columnas, iterable $Filas, string $Orientacion = 'L', array $Fijas = [], ?int $Total = null, bool $SinCache = false): void {
    require_once __DIR__ . '/SGCE_Pdf.php';
    $Titulos = array_map(static fn($Col) => (string)($Col['label'] ?? $Col['key'] ?? ''), $Columnas);
    $Anchos = SgcePdfAnchosColumnas($Titulos, array_map(static fn($C) => $C['pdf_width'] ?? 0, $Columnas));
    $Disponible = $Orientacion === 'P' ? 540 : 720;
    [$Anchos, $Bloques] = SgceReporteDistribuirColumnas($Anchos, $Disponible, $Fijas);
    if (count($Bloques) > 1 && !is_array($Filas)) { $Filas = iterator_to_array($Filas, false); }
    $TotalReal = 0;
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $Esc = static fn($V) => htmlspecialchars((string)$V, ENT_QUOTES, 'UTF-8');
    $Asset = static function(string $Ruta): string {
        $Url = function_exists('SgceAssetUrl') ? SgceAssetUrl($Ruta) : $Ruta;
        return htmlspecialchars((string)$Url, ENT_QUOTES, 'UTF-8');
    };
    if (ob_get_length()) { ob_end_clean(); }
    header('Content-Type: text/html; charset=UTF-8');
    header($SinCache ? 'Cache-Control: private, no-store' : 'Cache-Control: private, max-age=0, must-revalidate');
    ?><!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $Esc($Titulo) ?></title>
    <link rel="stylesheet" href="<?= $Asset('assets/vendor/poppins/5.0.8/poppins-local.css') ?>">
    <link rel="stylesheet" href="<?= $Asset('assets/vendor/fontawesome/6.5.2/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= $Asset('assets/css/sgce-report-print.css') ?>">
    <?= function_exists('SgceEstilosTema') ? SgceEstilosTema($Pdo) : '' ?>
</head>
<body class="SgcePrintBody <?= $Orientacion === 'P' ? 'SgcePrintVertical' : 'SgcePrintHorizontal' ?>">
    <div class="SgcePrintScreenActions" role="toolbar" aria-label="Acciones del reporte">
        <button type="button" class="SgcePrintAction SgcePrintActionSecondary" data-sgce-print-close>
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>Cerrar</span>
        </button>
        <button type="button" class="SgcePrintAction SgcePrintActionPrimary" data-sgce-print-start>
            <i class="fa-solid fa-print" aria-hidden="true"></i><span>Imprimir</span>
        </button>
    </div>

    <main class="SgcePrintSheet">
        <header class="SgcePrintHeader">
            <div class="SgcePrintHeaderAccent" aria-hidden="true"></div>
            <div class="SgcePrintHeaderContent">
                <div class="SgcePrintBrand">SGCE · SISTEMA GESTOR DE CONTROL ESCOLAR</div>
                <h1><?= $Esc($Titulo) ?></h1>
                <div class="SgcePrintSchool"><?= $Esc($Cfg['NombreEscuela'] ?? 'SGCE') ?></div>
                <?php if ($Subtitulo !== ''): ?><div class="SgcePrintSubtitle"><?php foreach (explode(' | ', $Subtitulo) as $Detalle): ?><span><?= $Esc($Detalle) ?></span><?php endforeach; ?></div><?php endif; ?>
                <div class="SgcePrintMeta">Generado el <?= $Esc(date('d/m/Y H:i')) ?></div>
            </div>
        </header>

        <?php foreach ($Bloques as $Indice => $Bloque): ?>
        <div class="SgcePrintTableWrap<?= $Indice > 0 ? ' SgcePrintNextBlock' : '' ?>"<?= count($Bloque) >= 6 ? ' tabindex="0" role="region" aria-label="Tabla del reporte"' : '' ?>>
            <?php if (count($Bloques) > 1): ?><h2><?= $Esc($Titulo) ?> · Columnas <?= $Indice + 1 ?> de <?= count($Bloques) ?></h2><?php endif; ?>
            <table class="SgcePrintTable<?= count($Bloque) >= 6 ? ' SgcePrintTableAncha' : '' ?>">
                <colgroup>
                    <?php $AnchoBloque = array_sum(array_intersect_key($Anchos, array_flip($Bloque))); foreach ($Bloque as $I): ?>
                        <col width="<?= max(1, round(100 * $Anchos[$I] / $AnchoBloque, 2)) ?>%">
                    <?php endforeach; ?>
                </colgroup>
                <thead><tr><?php foreach ($Bloque as $I): ?><th scope="col"><?= $Esc($Columnas[$I]['label'] ?? $Columnas[$I]['key'] ?? '') ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php $FilasImpresas = 0; foreach ($Filas as $Fila): $FilasImpresas++; ?>
                    <tr><?php foreach ($Bloque as $I): $K = $Columnas[$I]['key'] ?? $I; ?><td><?= $Esc($Fila[$K] ?? '') ?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
                <?php if ($FilasImpresas === 0): ?>
                    <tr><td class="SgcePrintEmpty" colspan="<?= max(1, count($Bloque)) ?>"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Sin registros disponibles.</span></td></tr>
                <?php endif; ?>
                <?php if ($Indice === 0) { $TotalReal = $FilasImpresas; } ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>

        <footer class="SgcePrintFooter">
            <span>Total: <?= $TotalReal ?> registro(s).</span>
            <span>SGCE · CheoSoft</span>
        </footer>
    </main>
    <script src="<?= $Asset('assets/js/shared/sgce-report-print.js') ?>" defer></script>
</body>
</html><?php
    exit;
}

function SgceReporteResponder(PDO $Pdo, array $UserSession, string $Formato, string $Titulo, string $Subtitulo, array $Columnas, iterable $Filas, string $Archivo, string $Orientacion = 'L', string $Hoja = 'Reporte', string $EntidadBitacora = 'REPORTE', array $ColumnasFijas = [], ?int $Total = null): void {
    $Formato = SgceReporteFormato($Formato);
    $Total ??= is_countable($Filas) ? count($Filas) : null;
    if ($Total === null) { throw new InvalidArgumentException('Falta el total del reporte generado en flujo.'); }
    $Detalle = strtoupper($Formato) . ' · ' . $Titulo . ' · ' . $Total . ' registro(s)';
    if (function_exists('RegistrarBitacora') && !$Pdo->inTransaction()) {
        RegistrarBitacora($Pdo, $UserSession, 'EXPORTAR_REPORTE', $EntidadBitacora, null, $Detalle);
    }

    $Progreso = SgceRutaEstadoOperacion() !== null ? 'SgcePublicarProgreso' : null;
    SgceReporteSalida($Pdo, $Formato, $Titulo, $Subtitulo, $Columnas, $Filas, $Archivo, $Orientacion,
        $Hoja, $ColumnasFijas, $Total, $Progreso);
}

function SgceReporteSalida(PDO $Pdo, string $Formato, string $Titulo, string $Subtitulo, array $Columnas,
    iterable $Filas, string $Archivo, string $Orientacion = 'L', string $Hoja = 'Reporte', array $ColumnasFijas = [],
    ?int $Total = null, ?callable $Progreso = null, bool $SinCache = false): void {
    if ($Formato === 'Excel') {
        require_once __DIR__ . '/SGCE_Xlsx.php';
        $CfgReporte = SgceObtenerConfiguracion($Pdo);
        $ColorReporte = (string)($CfgReporte['ColorInstitucional'] ?? '#97051E');
        $Escuela = (string)($CfgReporte['NombreEscuela'] ?? '');
        $Detalle = implode(' | ', array_filter([$Escuela, $Subtitulo], static fn($Texto) => $Texto !== ''));
        SgceXlsxRespuestaTabla($Titulo, $Detalle, $Columnas, $Filas, $Archivo, $Hoja, $ColorReporte, $Total, $Progreso,
            ColumnasFijas: $ColumnasFijas, Orientacion: $Orientacion);
    }
    if ($Formato === 'Imprimir') {
        SgceReporteImprimir($Pdo, $Titulo, $Subtitulo, $Columnas, $Filas, $Orientacion, $ColumnasFijas, $Total, $SinCache);
    }
    $Headers = array_map(static fn($C) => (string)($C['label'] ?? $C['key'] ?? ''), $Columnas);
    $Rows = (static function () use ($Columnas, $Filas): Generator {
        foreach ($Filas as $Fila) { yield SgceReporteFilasPdf($Columnas, [$Fila])[0]; }
    })();
    $Anchos = [];
    foreach ($Columnas as $C) { $Anchos[] = (float)($C['pdf_width'] ?? 0); }
    if (array_sum($Anchos) <= 0) { $Anchos = []; }
    SgcePdfRespuestaTabla($Pdo, $Titulo, $Subtitulo, $Headers, $Rows, $Archivo, $Orientacion, $Anchos, $ColumnasFijas, Total: $Total, Progreso: $Progreso);
}

function SgceReportePosicional(PDO $Pdo, array $Usuario, string $Formato, string $Titulo, string $Subtitulo,
    array $Cabeceras, iterable $Filas, string $Archivo, string $Orientacion, array $Anchos, array $Fijas = [], ?int $Total = null): void {
    $Columnas = SgceReporteColumnasPosicionales($Cabeceras, $Anchos);
    SgceReporteResponder($Pdo, $Usuario, $Formato, $Titulo, $Subtitulo, $Columnas, $Filas, $Archivo, $Orientacion, ColumnasFijas: $Fijas, Total: $Total);
}

function SgceReporteColumnasPosicionales(array $Cabeceras, array $Anchos): array {
    $Columnas = [];
    foreach ($Cabeceras as $I => $Etiqueta) {
        $Ancho = (float)($Anchos[$I] ?? 85);
        $Columnas[] = ['key' => $I, 'label' => $Etiqueta, 'pdf_width' => $Ancho, 'excel_width' => max(10, $Ancho / 5)];
    }
    return $Columnas;
}

function SgceReporteBotones(string $Entidad, array $Params = [], string $DynamicTable = '', string $Ruta = 'ExportarListado.php'): string {
    $EsListado = $Ruta === 'ExportarListado.php';
    $Base = $EsListado ? ['Entidad' => $Entidad] : [];
    $DynamicAttr = $DynamicTable !== ''
        ? ' data-sgce-report-dynamic="' . htmlspecialchars($DynamicTable, ENT_QUOTES, 'UTF-8') . '"'
        : '';
    $Id = 'SgceExport_' . substr(hash('sha256', $Entidad . '|' . $DynamicTable . '|' . json_encode($Params)), 0, 10);
    return SgceReporteAbrirMenu($Entidad, $Id)
        . SgceReporteOpciones($Ruta, array_merge($Base, $Params), $DynamicAttr, !$EsListado, true)
        . '</ul></div>';
}

function SgceReporteMenuAgrupado(string $Id, array $Reportes): string {
    $Html = SgceReporteAbrirMenu('reportes-docente', $Id);
    foreach ($Reportes as [$Titulo, $Ruta, $Parametros]) {
        $Html .= '<li><span class="dropdown-header">' . htmlspecialchars($Titulo, ENT_QUOTES, 'UTF-8') . '</span></li>';
        $Html .= SgceReporteOpciones($Ruta, $Parametros, '', true, false);
    }
    return $Html . '</ul></div>';
}

function SgceReporteAbrirMenu(string $Entidad, string $Id): string {
    $Id = htmlspecialchars($Id, ENT_QUOTES, 'UTF-8');
    $Html = '<div class="dropdown SgceReportExportMenu" data-sgce-report-entity="' . htmlspecialchars($Entidad, ENT_QUOTES, 'UTF-8') . '">';
    $Html .= '<button class="SgceReportExportTrigger dropdown-toggle" type="button" id="' . $Id . '" data-bs-toggle="dropdown" data-bs-boundary="viewport" data-bs-offset="0,8" aria-expanded="false">'
          . '<i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Exportar</span></button>';
    $Html .= '<ul class="dropdown-menu dropdown-menu-end SgceReportExportDropdown" aria-labelledby="' . $Id . '">';
    return $Html;
}

function SgceReporteOpciones(string $Ruta, array $Params, string $DynamicAttr, bool $AbrirNuevaPestana, bool $Describir): string {
    $Html = '';
    $Descripciones = ['Excel' => 'Hoja de cálculo editable', 'Pdf' => 'Documento listo para compartir', 'Imprimir' => 'Vista optimizada para impresora'];
    foreach ([['Excel','fa-file-excel','Excel (.xlsx)'],['Pdf','fa-file-pdf','PDF'],['Imprimir','fa-print','Imprimir']] as $Item) {
        [$Formato,$Icono,$Texto] = $Item;
        $Url = $Ruta . '?' . http_build_query(array_merge($Params, ['Formato' => $Formato]));
        $Target = $Formato === 'Imprimir' || $AbrirNuevaPestana ? ' target="_blank" rel="noopener noreferrer"' : '';
        $Html .= '<li><a class="dropdown-item SgceReportExportOption SgceReportExport' . $Formato . '" href="'
              . htmlspecialchars($Url, ENT_QUOTES, 'UTF-8') . '" data-sgce-report-link="1" data-sgce-report-format="'
              . htmlspecialchars($Formato, ENT_QUOTES, 'UTF-8') . '"' . $DynamicAttr . $Target . '>'
              . '<span class="SgceReportExportOptionIcon"><i class="fa-solid ' . $Icono . '" aria-hidden="true"></i></span>'
              . '<span class="SgceReportExportOptionText"><strong>' . $Texto . '</strong>'
              . ($Describir ? '<small>' . $Descripciones[$Formato] . '</small>' : '')
              . '</span></a></li>';
    }
    return $Html;
}
