<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceXlsxColumnaLetra(int $Numero): string {
    $Numero = max(1, $Numero);
    $Resultado = '';
    while ($Numero > 0) {
        $Numero--;
        $Resultado = chr(65 + ($Numero % 26)) . $Resultado;
        $Numero = intdiv($Numero, 26);
    }
    return $Resultado;
}

function SgceXlsxXml(string $Texto): string {
    return htmlspecialchars($Texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function SgceXlsxNombreHoja(string $Nombre): string {
    $Nombre = preg_replace('~[\\/\?\*\[\]:]+~u', ' ', trim($Nombre));
    $Nombre = trim((string)preg_replace('/\s+/u', ' ', (string)$Nombre));
    if ($Nombre === '') { $Nombre = 'Reporte'; }
    if (function_exists('mb_substr')) { return mb_substr($Nombre, 0, 31, 'UTF-8'); }
    return substr($Nombre, 0, 31);
}

function SgceXlsxAnchoSeguro($Ancho): float {
    return max(8, min(60, (float)$Ancho));
}

function SgceXlsxCelda(string $Ref, $Valor, int $Estilo = 0): string {
    if ($Valor === null) { return '<c r="' . $Ref . '" s="' . $Estilo . '"/>'; }
    if (is_int($Valor) || is_float($Valor)) {
        $Numero = is_float($Valor) ? rtrim(rtrim(number_format($Valor, 6, '.', ''), '0'), '.') : (string)$Valor;
        return '<c r="' . $Ref . '" s="' . $Estilo . '"><v>' . $Numero . '</v></c>';
    }
    if (is_bool($Valor)) {
        return '<c r="' . $Ref . '" s="' . $Estilo . '" t="b"><v>' . ($Valor ? '1' : '0') . '</v></c>';
    }
    // Siempre inlineStr: los datos del usuario nunca se interpretan como fórmulas.
    $Texto = str_replace(["\r\n", "\r"], "\n", (string)$Valor);
    return '<c r="' . $Ref . '" s="' . $Estilo . '" t="inlineStr"><is><t xml:space="preserve">' . SgceXlsxXml($Texto) . '</t></is></c>';
}

function SgceXlsxCrearArchivo(string $Ruta, string $Titulo, string $Subtitulo, array $Columnas, array $Filas, string $Hoja = 'Reporte', string $ColorHex = '#97051E'): void {
    if (!class_exists('ZipArchive')) { throw new RuntimeException('El servidor requiere la extensión PHP zip para generar archivos Excel .xlsx.'); }
    if (!$Columnas) { throw new RuntimeException('El reporte no contiene columnas para exportar.'); }

    $Color = strtoupper(ltrim(trim($ColorHex), '#'));
    if (!preg_match('/^[0-9A-F]{6}$/', $Color)) { $Color = '97051E'; }
    $ColorArgb = 'FF' . $Color;
    $Zip = new ZipArchive();
    if ($Zip->open($Ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('No fue posible crear el archivo Excel temporal.');
    }

    $Hoja = SgceXlsxNombreHoja($Hoja);
    $TotalColumnas = count($Columnas);
    $UltimaCol = SgceXlsxColumnaLetra($TotalColumnas);
    $HeaderRow = 5;
    $PrimeraData = 6;
    $UltimaData = max($HeaderRow, $HeaderRow + count($Filas));

    $ContentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
        . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
        . '</Types>';

    $Rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
        . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
        . '</Relationships>';

    $Workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . SgceXlsxXml($Hoja) . '" sheetId="1" r:id="rId1"/></sheets></workbook>';

    $WorkbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $Styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="4">'
        . '<font><sz val="10"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><b/><sz val="16"/><color rgb="' . $ColorArgb . '"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><sz val="9"/><color rgb="FF6B7280"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="' . $ColorArgb . '"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFE5E7EB"/></left><right style="thin"><color rgb="FFE5E7EB"/></right><top style="thin"><color rgb="FFE5E7EB"/></top><bottom style="thin"><color rgb="FFE5E7EB"/></bottom><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="7">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $ColXml = '<cols>';
    foreach ($Columnas as $I => $Col) {
        $Ancho = SgceXlsxAnchoSeguro($Col['excel_width'] ?? $Col['width'] ?? 18);
        $N = $I + 1;
        $ColXml .= '<col min="' . $N . '" max="' . $N . '" width="' . number_format($Ancho, 2, '.', '') . '" customWidth="1"/>';
    }
    $ColXml .= '</cols>';

    $RowsXml = '';
    $RowsXml .= '<row r="1" ht="24" customHeight="1">' . SgceXlsxCelda('A1', $Titulo, 1) . '</row>';
    $RowsXml .= '<row r="2" ht="18" customHeight="1">' . SgceXlsxCelda('A2', $Subtitulo, 2) . '</row>';
    $RowsXml .= '<row r="3" ht="18" customHeight="1">' . SgceXlsxCelda('A3', 'Generado por SGCE · ' . date('d/m/Y H:i'), 3) . '</row>';
    $RowsXml .= '<row r="4"/>';
    $RowsXml .= '<row r="5" ht="28" customHeight="1">';
    foreach ($Columnas as $I => $Col) {
        $RowsXml .= SgceXlsxCelda(SgceXlsxColumnaLetra($I + 1) . '5', (string)($Col['label'] ?? $Col['key'] ?? ''), 4);
    }
    $RowsXml .= '</row>';

    foreach ($Filas as $RI => $Fila) {
        $R = $PrimeraData + $RI;
        $Style = ($RI % 2 === 0) ? 5 : 6;
        $RowsXml .= '<row r="' . $R . '" ht="24" customHeight="1">';
        foreach ($Columnas as $CI => $Col) {
            $Key = (string)($Col['key'] ?? $CI);
            $Valor = is_array($Fila) ? ($Fila[$Key] ?? ($Fila[$CI] ?? '')) : '';
            $RowsXml .= SgceXlsxCelda(SgceXlsxColumnaLetra($CI + 1) . $R, $Valor, $Style);
        }
        $RowsXml .= '</row>';
    }

    $Merge = $TotalColumnas > 1
        ? '<mergeCells count="3"><mergeCell ref="A1:' . $UltimaCol . '1"/><mergeCell ref="A2:' . $UltimaCol . '2"/><mergeCell ref="A3:' . $UltimaCol . '3"/></mergeCells>'
        : '';

    $Sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>' . $ColXml
        . '<sheetData>' . $RowsXml . '</sheetData>' . $Merge
        . '<autoFilter ref="A5:' . $UltimaCol . $UltimaData . '"/>'
        . '<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
        . '</worksheet>';

    $Ahora = gmdate('Y-m-d\TH:i:s\Z');
    $Core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
        . '<dc:creator>SGCE</dc:creator><cp:lastModifiedBy>SGCE</cp:lastModifiedBy><dc:title>' . SgceXlsxXml($Titulo) . '</dc:title>'
        . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $Ahora . '</dcterms:created><dcterms:modified xsi:type="dcterms:W3CDTF">' . $Ahora . '</dcterms:modified></cp:coreProperties>';
    $App = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes"><Application>SGCE</Application></Properties>';

    $Zip->addFromString('[Content_Types].xml', $ContentTypes);
    $Zip->addFromString('_rels/.rels', $Rels);
    $Zip->addFromString('xl/workbook.xml', $Workbook);
    $Zip->addFromString('xl/_rels/workbook.xml.rels', $WorkbookRels);
    $Zip->addFromString('xl/styles.xml', $Styles);
    $Zip->addFromString('xl/worksheets/sheet1.xml', $Sheet);
    $Zip->addFromString('docProps/core.xml', $Core);
    $Zip->addFromString('docProps/app.xml', $App);
    $Zip->close();
}

function SgceXlsxRespuestaTabla(string $Titulo, string $Subtitulo, array $Columnas, array $Filas, string $Archivo, string $Hoja = 'Reporte', string $ColorHex = '#97051E'): void {
    $Base = function_exists('SgcePdfArchivoSeguro') ? SgcePdfArchivoSeguro($Archivo) : preg_replace('/[^A-Za-z0-9_-]+/', '_', $Archivo);
    $Tmp = tempnam(sys_get_temp_dir(), 'sgce_xlsx_');
    if ($Tmp === false) { throw new RuntimeException('No se pudo reservar un archivo temporal para Excel.'); }
    $Ruta = $Tmp . '.xlsx';
    @unlink($Tmp);
    try {
        SgceXlsxCrearArchivo($Ruta, $Titulo, $Subtitulo, $Columnas, $Filas, $Hoja, $ColorHex);
        if (!is_file($Ruta) || filesize($Ruta) <= 0) { throw new RuntimeException('El archivo Excel no pudo generarse correctamente.'); }
        if (ob_get_length()) { ob_end_clean(); }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . basename((string)$Base) . '.xlsx"');
        header('Content-Length: ' . filesize($Ruta));
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($Ruta);
    } finally {
        @unlink($Ruta);
    }
    exit;
}
