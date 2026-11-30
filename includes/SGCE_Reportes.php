<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once __DIR__ . '/SGCE_Pdf.php';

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
            if (is_float($Valor)) { $Valor = rtrim(rtrim(number_format($Valor, 2, '.', ''), '0'), '.'); }
            $R[] = (string)$Valor;
        }
        $Salida[] = $R;
    }
    return $Salida;
}

function SgceReporteImprimir(PDO $Pdo, string $Titulo, string $Subtitulo, array $Columnas, array $Filas): void {
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $Esc = static fn($V) => htmlspecialchars((string)$V, ENT_QUOTES, 'UTF-8');
    $Asset = static function(string $Ruta): string {
        $Url = function_exists('SgceAssetUrl') ? SgceAssetUrl($Ruta) : $Ruta;
        return htmlspecialchars((string)$Url, ENT_QUOTES, 'UTF-8');
    };
    if (ob_get_length()) { ob_end_clean(); }
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: private, max-age=0, must-revalidate');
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
<body class="SgcePrintBody">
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

        <div class="SgcePrintTableWrap">
            <table class="SgcePrintTable">
                <thead><tr><?php foreach ($Columnas as $Col): ?><th><?= $Esc($Col['label'] ?? $Col['key'] ?? '') ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php if (!$Filas): ?>
                    <tr><td class="SgcePrintEmpty" colspan="<?= max(1, count($Columnas)) ?>"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Sin registros disponibles.</span></td></tr>
                <?php else: foreach ($Filas as $Fila): ?>
                    <tr><?php foreach ($Columnas as $Col): $K = (string)($Col['key'] ?? ''); ?><td><?= $Esc($Fila[$K] ?? '') ?></td><?php endforeach; ?></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <footer class="SgcePrintFooter">
            <span>Total: <?= count($Filas) ?> registro(s).</span>
            <span>SGCE · CheoSoft</span>
        </footer>
    </main>
    <script src="<?= $Asset('assets/js/shared/sgce-report-print.js') ?>" defer></script>
</body>
</html><?php
    exit;
}

function SgceReporteResponder(PDO $Pdo, array $UserSession, string $Formato, string $Titulo, string $Subtitulo, array $Columnas, array $Filas, string $Archivo, string $Orientacion = 'L', string $Hoja = 'Reporte', string $EntidadBitacora = 'REPORTE'): void {
    $Formato = SgceReporteFormato($Formato);
    $Detalle = strtoupper($Formato) . ' · ' . $Titulo . ' · ' . count($Filas) . ' registro(s)';
    if (function_exists('RegistrarBitacora')) { RegistrarBitacora($Pdo, $UserSession, 'EXPORTAR_REPORTE', $EntidadBitacora, null, $Detalle); }

    if ($Formato === 'Excel') {
        require_once __DIR__ . '/SGCE_Xlsx.php';
        $CfgReporte = SgceObtenerConfiguracion($Pdo);
        $ColorReporte = (string)($CfgReporte['ColorInstitucional'] ?? '#97051E');
        SgceXlsxRespuestaTabla($Titulo, $Subtitulo, $Columnas, $Filas, $Archivo, $Hoja, $ColorReporte);
    }
    if ($Formato === 'Imprimir') {
        SgceReporteImprimir($Pdo, $Titulo, $Subtitulo, $Columnas, $Filas);
    }
    $Headers = array_map(static fn($C) => (string)($C['label'] ?? $C['key'] ?? ''), $Columnas);
    $Rows = SgceReporteFilasPdf($Columnas, $Filas);
    $Anchos = [];
    foreach ($Columnas as $C) { $Anchos[] = (float)($C['pdf_width'] ?? 0); }
    if (array_sum($Anchos) <= 0) { $Anchos = []; }
    SgcePdfRespuestaTabla($Pdo, $Titulo, $Subtitulo, $Headers, $Rows, $Archivo, $Orientacion, $Anchos);
}

function SgceReporteBotones(string $Entidad, array $Params = [], string $DynamicTable = ''): string {
    $Base = ['Entidad' => $Entidad];
    $DynamicAttr = $DynamicTable !== ''
        ? ' data-sgce-report-dynamic="' . htmlspecialchars($DynamicTable, ENT_QUOTES, 'UTF-8') . '"'
        : '';
    $Id = 'SgceExport_' . substr(hash('sha256', $Entidad . '|' . $DynamicTable . '|' . json_encode($Params)), 0, 10);
    $Html = '<div class="dropdown SgceReportExportMenu" data-sgce-report-entity="' . htmlspecialchars($Entidad, ENT_QUOTES, 'UTF-8') . '">';
    $Html .= '<button class="SgceReportExportTrigger dropdown-toggle" type="button" id="' . $Id . '" data-bs-toggle="dropdown" data-bs-boundary="viewport" data-bs-offset="0,8" aria-expanded="false">'
          . '<i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Exportar</span></button>';
    $Html .= '<ul class="dropdown-menu dropdown-menu-end SgceReportExportDropdown" aria-labelledby="' . $Id . '">';
    foreach ([['Excel','fa-file-excel','Excel (.xlsx)'],['Pdf','fa-file-pdf','PDF'],['Imprimir','fa-print','Imprimir']] as $Item) {
        [$Formato,$Icono,$Texto] = $Item;
        $Url = 'ExportarListado.php?' . http_build_query(array_merge($Base, $Params, ['Formato'=>$Formato]));
        $Target = $Formato === 'Imprimir' ? ' target="_blank" rel="noopener noreferrer"' : '';
        $Html .= '<li><a class="dropdown-item SgceReportExportOption SgceReportExport' . $Formato . '" href="'
              . htmlspecialchars($Url, ENT_QUOTES, 'UTF-8') . '" data-sgce-report-link="1" data-sgce-report-format="'
              . htmlspecialchars($Formato, ENT_QUOTES, 'UTF-8') . '"' . $DynamicAttr . $Target . '>'
              . '<span class="SgceReportExportOptionIcon"><i class="fa-solid ' . $Icono . '" aria-hidden="true"></i></span>'
              . '<span class="SgceReportExportOptionText"><strong>' . $Texto . '</strong><small>'
              . ($Formato === 'Excel' ? 'Hoja de cálculo editable' : ($Formato === 'Pdf' ? 'Documento listo para compartir' : 'Vista optimizada para impresora'))
              . '</small></span></a></li>';
    }
    $Html .= '</ul></div>';
    return $Html;
}
