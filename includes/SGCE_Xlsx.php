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
    return htmlspecialchars($Texto, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
}

function SgceXlsxNombreHoja(string $Nombre): string {
    $Nombre = preg_replace('~[\\/\?\*\[\]:]+~u', ' ', trim($Nombre));
    $Nombre = trim((string)preg_replace('/\s+/u', ' ', (string)$Nombre));
    if ($Nombre === '') { $Nombre = 'Reporte'; }
    return mb_substr($Nombre, 0, 31, 'UTF-8');
}

function SgceXlsxAnchoSeguro($Ancho): float {
    return max(9, min(96, (float)$Ancho));
}

function SgceXlsxCelda(string $Ref, $Valor, int $Estilo = 0): string {
    if ($Valor === null) { return '<c r="' . $Ref . '" s="' . $Estilo . '"/>'; }
    if (is_int($Valor) && ($Valor > 999999999999999 || $Valor < -999999999999999)) { $Valor = (string)$Valor; }
    if (is_int($Valor) || is_float($Valor)) {
        $Numero = is_float($Valor) && is_finite($Valor) ? (string)json_encode($Valor) : (string)(is_float($Valor) ? '' : $Valor);
        if ($Numero === '') { return '<c r="' . $Ref . '" s="' . $Estilo . '"/>'; }
        return '<c r="' . $Ref . '" s="' . $Estilo . '"><v>' . $Numero . '</v></c>';
    }
    if (is_bool($Valor)) {
        return '<c r="' . $Ref . '" s="' . $Estilo . '" t="b"><v>' . ($Valor ? '1' : '0') . '</v></c>';
    }
    // Siempre inlineStr: los datos del usuario nunca se interpretan como fórmulas.
    $Texto = str_replace(["\r\n", "\r"], "\n", (string)$Valor);
    return '<c r="' . $Ref . '" s="' . $Estilo . '" t="inlineStr"><is><t xml:space="preserve">' . SgceXlsxXml($Texto) . '</t></is></c>';
}

// Divide únicamente texto que no puede verse en una sola fila por el límite de altura de Excel.
function SgceXlsxPartesVisibles($Valor, float $Ancho, int $LineasMaximas = 26): array {
    if (!is_string($Valor) || $Valor === '') { return [[$Valor, 1]]; }
    $Valor = mb_scrub(str_replace(["\r\n", "\r"], "\n", $Valor), 'UTF-8');
    $Capacidad = max(4, (int)floor($Ancho * .82) - 2);
    if (!str_contains($Valor, "\n") && mb_strwidth($Valor, 'UTF-8') <= $Capacidad) { return [[$Valor, 1]]; }
    $Partes = [];
    $Texto = '';
    $Lineas = 1;
    $Ocupado = 0;
    preg_match_all('/\n|[^\S\n]+|[^\s]+/u', $Valor, $Tokens);
    foreach ($Tokens[0] as $Token) {
        if ($Token !== "\n" && mb_strwidth($Token, 'UTF-8') > $Capacidad) {
            $Piezas = preg_split('//u', $Token, -1, PREG_SPLIT_NO_EMPTY);
        } else { $Piezas = [$Token]; }
        foreach ($Piezas as $Pieza) {
            $AnchoPieza = mb_strwidth($Pieza, 'UTF-8');
            if ($Pieza === "\n" || $Ocupado + $AnchoPieza > $Capacidad) {
                if ($Lineas === $LineasMaximas) {
                    $Partes[] = [$Texto, $Lineas];
                    $Texto = '';
                    $Lineas = 1;
                } else { $Lineas++; }
                $Ocupado = 0;
            }
            $Texto .= $Pieza;
            if ($Pieza !== "\n") { $Ocupado += $AnchoPieza; }
        }
    }
    $Partes[] = [$Texto, $Lineas];
    return $Partes;
}

function SgceXlsxCrearArchivo(string $Ruta, string $Titulo, string $Subtitulo, array $Columnas, iterable $Filas, string $Hoja = 'Reporte', string $ColorHex = '#97051E', ?int $Total = null, ?callable $Progreso = null, array $ColumnasFijas = [], ?string $Orientacion = null): void {
    if (!class_exists('ZipArchive')) { throw new RuntimeException('El servidor requiere la extensión PHP zip para generar archivos Excel .xlsx.'); }
    if (!$Columnas) { throw new RuntimeException('El reporte no contiene columnas para exportar.'); }
    if ($Total !== null && $Total > 1048571) {
        throw new OverflowException('El reporte supera el máximo de filas por hoja de Excel. Aplica más filtros.');
    }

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
    if ($TotalColumnas > 16384) { throw new RuntimeException('El número de columnas supera el límite de Excel.'); }
    $Anchos = array_map(static fn($Col) => SgceXlsxAnchoSeguro($Col['excel_width'] ?? $Col['width'] ?? 18), $Columnas);
    $Horizontal = $Orientacion === 'L' || count($Anchos) > 5 || array_sum($Anchos) > 110;
    $MuyAncho = count($Anchos) > 14 || array_sum($Anchos) > 190;
    $Identificacion = in_array(0, $ColumnasFijas, true) && in_array(1, $ColumnasFijas, true)
        && isset($Anchos[1]) && $Anchos[0] + $Anchos[1] <= 75 ? 'B' : 'A';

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
        . '<sheets><sheet name="' . SgceXlsxXml($Hoja) . '" sheetId="1" r:id="rId1"/></sheets>'
        . '<definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">'
        . SgceXlsxXml("'" . str_replace("'", "''", $Hoja) . "'!\$5:\$5"
            . ($MuyAncho ? ",'" . str_replace("'", "''", $Hoja) . "'!\$A:\$" . $Identificacion : ''))
        . '</definedName></definedNames></workbook>';

    $WorkbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $Styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.0%"/></numFmts><fonts count="4">'
        . '<font><sz val="10"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><b/><sz val="16"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><sz val="9"/><color rgb="FF6B7280"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="' . $ColorArgb . '"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFE5E7EB"/></left><right style="thin"><color rgb="FFE5E7EB"/></right><top style="thin"><color rgb="FFE5E7EB"/></top><bottom style="thin"><color rgb="FFE5E7EB"/></bottom><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="11">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1" indent="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1" indent="1"/></xf>'
        . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
        . '<xf numFmtId="164" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $Temporal = tmpfile();
    if ($Temporal === false) { throw new RuntimeException('No se pudo preparar la hoja de Excel.'); }
    $Escribir = static function (string $Xml) use ($Temporal): void {
        if (fwrite($Temporal, $Xml) !== strlen($Xml)) { throw new RuntimeException('No se pudo escribir la hoja de Excel.'); }
    };
    $Escribir('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetPr><pageSetUpPr fitToPage="' . ($MuyAncho ? '0' : '1') . '"/></sheetPr>'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/><cols>');
    foreach ($Anchos as $I => $Ancho) {
        $N = $I + 1;
        $Escribir('<col min="' . $N . '" max="' . $N . '" width="' . number_format($Ancho, 2, '.', '') . '" customWidth="1"/>');
    }
    $Escribir('</cols><sheetData>');
    $ColumnasEncabezado = $TotalColumnas;
    $AnchoUnido = array_sum($Anchos);
    if ($MuyAncho) {
        // Mantiene la franja del título dentro de la primera página horizontal.
        $ColumnasEncabezado = 1;
        $AnchoUnido = $Anchos[0];
        while ($ColumnasEncabezado < $TotalColumnas && $AnchoUnido + $Anchos[$ColumnasEncabezado] <= 110) {
            $AnchoUnido += $Anchos[$ColumnasEncabezado++];
        }
    }
    foreach ([$Titulo, $Subtitulo, 'Generado por SGCE · ' . date('d/m/Y H:i')] as $I => $Texto) {
        $N = $I + 1;
        $Partes = SgceXlsxPartesVisibles($Texto, $N === 1 ? $AnchoUnido * .65 : $AnchoUnido, 26);
        $Lineas = array_sum(array_column($Partes, 1));
        $Altura = min(409, 6 + $Lineas * ($N === 1 ? 21 : 15));
        $Escribir('<row r="' . $N . '" ht="' . $Altura . '" customHeight="1">' . SgceXlsxCelda('A' . $N, $Texto, $N) . '</row>');
    }
    $Celdas = '';
    $LineasCabecera = 1;
    foreach ($Columnas as $I => $Col) {
        $Texto = (string)($Col['label'] ?? $Col['key'] ?? '');
        $LineasCabecera = max($LineasCabecera, array_sum(array_column(SgceXlsxPartesVisibles($Texto, $Anchos[$I]), 1)));
        $Celdas .= SgceXlsxCelda(SgceXlsxColumnaLetra($I + 1) . '5', $Texto, 4);
    }
    $Escribir('<row r="4"/><row r="5" ht="' . min(409, max(25, $LineasCabecera * 15 + 6)) . '" customHeight="1">' . $Celdas . '</row>');
    $R = $PrimeraData;
    $Style = 5;
    $Procesadas = 0;
    if ($Progreso !== null) { $Progreso('Generando filas del Excel', 0, $Total); }
    $Letras = array_map(static fn($I) => SgceXlsxColumnaLetra($I + 1), array_keys($Columnas));
    foreach ($Filas as $Fila) {
        $PartesFila = [];
        $Cantidad = 1;
        foreach ($Columnas as $CI => $Col) {
            $Key = $Col['key'] ?? $CI;
            $Valor = $Fila[$Key] ?? ($Fila[$CI] ?? '');
            $PartesFila[$CI] = SgceXlsxPartesVisibles($Valor, $Anchos[$CI]);
            $Cantidad = max($Cantidad, count($PartesFila[$CI]));
        }
        for ($Parte = 0; $Parte < $Cantidad; $Parte++, $R++) {
            if ($R > 1048576) { throw new OverflowException('El reporte supera el máximo de filas por hoja de Excel. Aplica más filtros.'); }
            $Celdas = '';
            $Lineas = 1;
            foreach ($PartesFila as $CI => $Partes) {
                [$Valor, $LineasCelda] = $Partes[$Parte] ?? [null, 1];
                $Lineas = max($Lineas, $LineasCelda);
                $ConMargenNumerico = (is_int($Valor) || is_float($Valor)) && strlen((string)$Valor) + 3 <= $Anchos[$CI];
                $Estilo = $ConMargenNumerico ? $Style + 2 : $Style;
                if (!empty($Columnas[$CI]['excel_porcentaje']) && (is_int($Valor) || is_float($Valor))) {
                    $Estilo = $Style + 4;
                }
                $Celdas .= SgceXlsxCelda($Letras[$CI] . $R, $Valor, $Estilo);
            }
            $Escribir('<row r="' . $R . '" ht="' . ($Lineas * 15 + 6) . '" customHeight="1">' . $Celdas . '</row>');
        }
        $Style = $Style === 5 ? 6 : 5;
        if ($Progreso !== null) { $Progreso('Generando filas del Excel', ++$Procesadas, $Total); }
    }

    $UltimaColEncabezado = SgceXlsxColumnaLetra($ColumnasEncabezado);
    $Merge = $ColumnasEncabezado > 1
        ? '<mergeCells count="3"><mergeCell ref="A1:' . $UltimaColEncabezado . '1"/><mergeCell ref="A2:' . $UltimaColEncabezado . '2"/><mergeCell ref="A3:' . $UltimaColEncabezado . '3"/></mergeCells>'
        : '';
    $Escribir('</sheetData><autoFilter ref="A5:' . $UltimaCol . max($HeaderRow, $R - 1) . '"/>' . $Merge
        . '<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
        . '<pageSetup paperSize="1" orientation="' . ($Horizontal ? 'landscape' : 'portrait') . '" '
        . ($MuyAncho ? 'scale="100"' : 'fitToWidth="1" fitToHeight="0"') . '/></worksheet>');
    fflush($Temporal);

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
    if (!$Zip->addFile(stream_get_meta_data($Temporal)['uri'], 'xl/worksheets/sheet1.xml')) {
        throw new RuntimeException('No se pudo incorporar la hoja al libro de Excel.');
    }
    $Zip->addFromString('docProps/core.xml', $Core);
    $Zip->addFromString('docProps/app.xml', $App);
    if ($Progreso !== null) {
        $Progreso('Comprimiendo el archivo Excel…');
        if (method_exists($Zip, 'registerProgressCallback')) {
            $Zip->registerProgressCallback(0.02, static function (float $Fraccion) use ($Progreso): void {
                $Progreso('Comprimiendo el archivo Excel', (int)floor($Fraccion * 1000), 1000);
            });
        }
    }
    if (!$Zip->close()) { throw new RuntimeException('No se pudo cerrar el libro de Excel.'); }
    if ($Progreso !== null) { $Progreso('Excel generado', 1, 1); }
    fclose($Temporal);
}

function SgceXlsxRespuestaTabla(string $Titulo, string $Subtitulo, array $Columnas, iterable $Filas, string $Archivo, string $Hoja = 'Reporte', string $ColorHex = '#97051E', ?int $Total = null, ?callable $Progreso = null, array $ColumnasFijas = [], ?string $Orientacion = null): void {
    $Base = function_exists('SgcePdfArchivoSeguro') ? SgcePdfArchivoSeguro($Archivo) : preg_replace('/[^A-Za-z0-9_-]+/', '_', $Archivo);
    $Tmp = tempnam(sys_get_temp_dir(), 'sgce_xlsx_');
    if ($Tmp === false) { throw new RuntimeException('No se pudo reservar un archivo temporal para Excel.'); }
    $Ruta = $Tmp . '.xlsx';
    @unlink($Tmp);
    try {
        SgceXlsxCrearArchivo($Ruta, $Titulo, $Subtitulo, $Columnas, $Filas, $Hoja, $ColorHex, $Total, $Progreso,
            $ColumnasFijas, $Orientacion);
        if (!is_file($Ruta) || filesize($Ruta) <= 0) { throw new RuntimeException('El archivo Excel no pudo generarse correctamente.'); }
        if (ob_get_length()) { ob_end_clean(); }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . basename((string)$Base) . '.xlsx"');
        header('Content-Length: ' . filesize($Ruta));
        header('Cache-Control: private, no-store');
        readfile($Ruta);
    } catch (OverflowException $Error) {
        http_response_code(413);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $Error->getMessage();
    } finally {
        @unlink($Ruta);
    }
    exit;
}
