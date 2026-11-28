<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

class SgcePdfSimple {
    // Anchos de los glifos WinAnsi (bytes 32 a 255), en milésimas de em.
    private const HELVETICA = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584, 350,
        556, 350, 222, 556, 333, 1000, 556, 556, 333, 1000, 667, 333, 1000, 350, 611, 350,
        350, 222, 222, 333, 333, 350, 556, 1000, 333, 1000, 500, 333, 944, 350, 500, 667,
        278, 333, 556, 556, 556, 556, 260, 556, 333, 737, 370, 556, 584, 333, 737, 333,
        400, 584, 333, 333, 333, 556, 537, 278, 333, 333, 365, 556, 834, 834, 834, 611,
        667, 667, 667, 667, 667, 667, 1000, 722, 667, 667, 667, 667, 278, 278, 278, 278,
        722, 722, 778, 778, 778, 778, 778, 584, 778, 722, 722, 722, 722, 667, 667, 611,
        556, 556, 556, 556, 556, 556, 889, 500, 556, 556, 556, 556, 278, 278, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 584, 611, 556, 556, 556, 556, 500, 556, 500,
    ];
    private const HELVETICA_BOLD = [
        278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611,
        975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556,
        333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611,
        611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584, 350,
        556, 350, 278, 556, 500, 1000, 556, 556, 333, 1000, 667, 333, 1000, 350, 611, 350,
        350, 278, 278, 500, 500, 350, 556, 1000, 333, 1000, 556, 333, 944, 350, 500, 667,
        278, 333, 556, 556, 556, 556, 280, 556, 333, 737, 370, 556, 584, 333, 737, 333,
        400, 584, 333, 333, 333, 611, 556, 278, 333, 333, 365, 556, 834, 834, 834, 611,
        722, 722, 722, 722, 722, 722, 1000, 722, 667, 667, 667, 667, 278, 278, 278, 278,
        722, 722, 778, 778, 778, 778, 778, 584, 778, 722, 722, 722, 722, 667, 667, 611,
        556, 556, 556, 556, 556, 556, 889, 556, 556, 556, 556, 556, 278, 278, 278, 278,
        611, 611, 611, 611, 611, 611, 611, 584, 611, 611, 611, 611, 611, 556, 611, 556,
    ];

    private array $Pages = [];
    private array $Current = [];
    private int $Width = 612;
    private int $Height = 792;
    private string $Orientation = 'P';
    private float $X = 36;
    private float $Y = 36;
    private float $Margin = 36;
    private int $FontSize = 10;
    private string $Font = 'F1';
    private array $Stroke = [0, 0, 0];
    private array $Fill = [0, 0, 0];

    public function __construct(string $Orientation = 'P', private float $AnchoMinimoTabla = 0) {
        $this->AddPage($Orientation);
    }

    public function AddPage(string $Orientation = 'P'): void {
        if ($this->Current) { $this->Pages[] = $this->Current; }
        $this->Orientation = strtoupper($Orientation) === 'L' ? 'L' : 'P';
        $this->Width = $this->Orientation === 'L' ? 792 : 612;
        $this->Height = $this->Orientation === 'L' ? 612 : 792;
        $AnchoNecesario = (int)ceil($this->AnchoMinimoTabla + $this->Margin * 2);
        if ($this->Orientation === 'L' && $AnchoNecesario > $this->Width) {
            if ($AnchoNecesario <= 1008) {
                $this->Width = 1008; // Legal horizontal.
            } else {
                $this->Width = min(14400, max(1224, $AnchoNecesario)); // Tabloide horizontal o mayor.
                $this->Height = 792;
            }
        }
        $this->X = $this->Margin;
        $this->Y = $this->Margin;
        $this->Current = ['w' => $this->Width, 'h' => $this->Height, 'ops' => []];
    }

    public function Width(): int { return $this->Width; }
    public function Margin(): float { return $this->Margin; }

    private function Op(string $Op): void { $this->Current['ops'][] = $Op; }

    private function PdfY(float $Y): float { return $this->Height - $Y; }

    private function TextoWinAnsi(string $Text): string {
        $Text = str_replace(["\r\n", "\r"], "\n", (string)$Text);
        $Codificado = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $Text);
        return $Codificado === false ? '' : $Codificado;
    }

    private function Enc(string $Text): string {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->TextoWinAnsi($Text));
    }

    private function AnchoTexto(string $Texto, int $Size, bool $Bold): float {
        $Anchos = $Bold ? self::HELVETICA_BOLD : self::HELVETICA;
        $Total = 0;
        foreach (str_split($this->TextoWinAnsi($Texto)) as $Byte) {
            $Total += $Anchos[ord($Byte) - 32] ?? 0;
        }
        return $Total * $Size / 1000;
    }

    private function HexToRgb(string $Hex): array {
        $Hex = ltrim(trim($Hex), '#');
        if (!preg_match('/^[0-9A-Fa-f]{6}$/', $Hex)) { $Hex = '000000'; }
        return [hexdec(substr($Hex,0,2)), hexdec(substr($Hex,2,2)), hexdec(substr($Hex,4,2))];
    }

    private function Color(array $Rgb, bool $Fill = true): string {
        $Vals = array_map(fn($V) => number_format(max(0, min(255, (int)$V)) / 255, 3, '.', ''), $Rgb);
        return implode(' ', $Vals) . ($Fill ? ' rg' : ' RG');
    }

    public function Text(float $X, float $Y, string $Text, int $Size = 10, bool $Bold = false, string $ColorHex = '#111827'): void {
        $Font = $Bold ? 'F2' : 'F1';
        $Rgb = $this->HexToRgb($ColorHex);
        $this->Op('BT ' . $this->Color($Rgb, true) . " /{$Font} {$Size} Tf 1 0 0 1 " . $this->Fmt($X) . ' ' . $this->Fmt($this->PdfY($Y)) . ' Tm (' . $this->Enc($Text) . ') Tj ET');
    }

    public function Line(float $X1, float $Y1, float $X2, float $Y2, string $ColorHex = '#111827', float $Width = 1): void {
        $Rgb = $this->HexToRgb($ColorHex);
        $this->Op($this->Color($Rgb, false) . ' ' . $this->Fmt($Width) . ' w ' . $this->Fmt($X1) . ' ' . $this->Fmt($this->PdfY($Y1)) . ' m ' . $this->Fmt($X2) . ' ' . $this->Fmt($this->PdfY($Y2)) . ' l S');
    }

    public function Rect(float $X, float $Y, float $W, float $H, string $FillHex = '#FFFFFF', string $StrokeHex = '#E5E7EB', float $LineWidth = .6): void {
        $Fill = $this->HexToRgb($FillHex);
        $Stroke = $this->HexToRgb($StrokeHex);
        $this->Op($this->Color($Fill, true) . ' ' . $this->Color($Stroke, false) . ' ' . $this->Fmt($LineWidth) . ' w ' . $this->Fmt($X) . ' ' . $this->Fmt($this->PdfY($Y + $H)) . ' ' . $this->Fmt($W) . ' ' . $this->Fmt($H) . ' re B');
    }

    private function ULen(string $Text): int { return function_exists('mb_strlen') ? mb_strlen($Text, 'UTF-8') : strlen($Text); }

    private function USubstr(string $Text, int $Start, ?int $Length = null): string {
        if (function_exists('mb_substr')) { return $Length === null ? mb_substr($Text, $Start, null, 'UTF-8') : mb_substr($Text, $Start, $Length, 'UTF-8'); }
        return $Length === null ? substr($Text, $Start) : substr($Text, $Start, $Length);
    }

    public function WrapText(string $Text, float $MaxWidth, int $Size = 10, bool $Bold = false): array {
        $Text = trim(preg_replace('/\s+/u', ' ', $Text) ?? '');
        if ($Text === '') { return ['']; }
        $Words = preg_split('/\s+/u', $Text) ?: [];
        $Lines = [];
        $Line = '';
        foreach ($Words as $Word) {
            $Candidate = trim($Line . ' ' . $Word);
            if ($this->AnchoTexto($Candidate, $Size, $Bold) <= $MaxWidth) {
                $Line = $Candidate;
                continue;
            }
            if ($Line !== '') {
                $Lines[] = $Line;
                $Line = '';
            }
            if ($this->AnchoTexto($Word, $Size, $Bold) <= $MaxWidth) {
                $Line = $Word;
                continue;
            }
            foreach (preg_split('//u', $Word, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $Letra) {
                if ($Line !== '' && $this->AnchoTexto($Line . $Letra, $Size, $Bold) > $MaxWidth) {
                    $Lines[] = $Line;
                    $Line = '';
                }
                $Line .= $Letra;
            }
        }
        if ($Line !== '') { $Lines[] = $Line; }
        return $Lines ?: [''];
    }

    public function MultiText(float $X, float $Y, float $MaxWidth, string $Text, int $Size = 10, bool $Bold = false, string $ColorHex = '#111827', float $LineHeight = 13, int $MaxLines = 0): float {
        $Lines = $this->WrapText($Text, $MaxWidth, $Size, $Bold);
        if ($MaxLines > 0 && count($Lines) > $MaxLines) {
            $Lines = array_slice($Lines, 0, $MaxLines);
            $Last = count($Lines) - 1;
            $TextoFinal = $Lines[$Last];
            while ($TextoFinal !== '' && $this->AnchoTexto($TextoFinal . '...', $Size, $Bold) > $MaxWidth) {
                $TextoFinal = rtrim($this->USubstr($TextoFinal, 0, $this->ULen($TextoFinal) - 1));
            }
            $Lines[$Last] = $TextoFinal . '...';
        }
        foreach ($Lines as $I => $Line) { $this->Text($X, $Y + ($I * $LineHeight), $Line, $Size, $Bold, $ColorHex); }
        return max($LineHeight, count($Lines) * $LineHeight);
    }

    public function HeaderBlock(string $Title, string $Subtitle, string $School, string $ColorHex = '#97051E'): void {
        $X = $this->Margin;
        $Y = 30;
        $W = $this->Width - ($this->Margin * 2);
        $this->Rect($X, $Y, $W, 76, $ColorHex, $ColorHex, 0);
        $this->Text($X + 18, $Y + 25, $Title, 22, true, '#FFFFFF');
        if ($School !== '') { $this->MultiText($X + 18, $Y + 45, $W - 36, $School, 9, true, '#FFFFFF', 11, 1); }
        $this->MultiText($X + 18, $Y + 58, $W - 36, $Subtitle, 9, false, '#FFFFFF', 11, 2);
        $this->Y = $Y + 96;
    }

    public function Table(array $Headers, array $Rows, array $Widths, string $ColorHex = '#97051E', array $Options = []): void {
        if (!$Headers) { return; }
        $X = $this->Margin;
        $AnchoDisponible = $this->Width - ($this->Margin * 2);
        $AnchoPredeterminado = $AnchoDisponible / count($Headers);
        $Widths = array_map(static function ($I) use ($Widths, $AnchoPredeterminado) {
            $Ancho = (float)($Widths[$I] ?? 0);
            return $Ancho > 0 ? $Ancho : $AnchoPredeterminado;
        }, array_keys($Headers));
        $AnchoTabla = array_sum($Widths);
        if ($AnchoTabla > $AnchoDisponible || !empty($Options['fill_width'])) {
            $Escala = $AnchoDisponible / $AnchoTabla;
            $Widths = array_map(static fn($Ancho) => $Ancho * $Escala, $Widths);
        }
        $MinRowHeight = $Options['row_height'] ?? 18;
        $FontSize = $Options['font_size'] ?? 8;
        $LineHeight = max(9, $FontSize + 2);
        $PaddingVertical = 9;
        $MaxY = $this->Height - 46;
        $HeaderLines = [];
        foreach ($Headers as $I => $Head) {
            $HeaderLines[$I] = $this->WrapText((string)$Head, $Widths[$I] - 8, 7, true);
        }
        $HeaderHeight = max($Options['header_height'] ?? 22, 9 + max(array_map('count', $HeaderLines)) * 8);
        $RepeatHeader = function() use ($X, $HeaderLines, $Widths, $HeaderHeight, $ColorHex) {
            $Cx = $X;
            foreach ($HeaderLines as $I => $Lineas) {
                $this->Rect($Cx, $this->Y, $Widths[$I], $HeaderHeight, $ColorHex, $ColorHex, .5);
                foreach ($Lineas as $J => $Linea) {
                    $this->Text($Cx + 4, $this->Y + 10 + $J * 8, $Linea, 7, true, '#FFFFFF');
                }
                $Cx += $Widths[$I];
            }
            $this->Y += $HeaderHeight;
        };
        $NuevaPagina = function() use ($RepeatHeader, $Options) {
            $this->AddFooter();
            $this->AddPage($this->Orientation);
            if (isset($Options['page_header'])) { $Options['page_header'](); }
            $RepeatHeader();
        };
        $RepeatHeader();
        $Index = 0;
        $FilasEnPagina = 0;
        foreach ($Rows as $Row) {
            $LineasFila = [];
            foreach ($Headers as $I => $_) {
                $LineasFila[$I] = $this->WrapText((string)($Row[$I] ?? ''), $Widths[$I] - 8, $FontSize);
            }
            $TotalLineas = max(array_map('count', $LineasFila));
            $AltoFila = max($MinRowHeight, $PaddingVertical + $TotalLineas * $LineHeight);
            if ($FilasEnPagina > 0 && $this->Y + $AltoFila > $MaxY) {
                $NuevaPagina();
                $FilasEnPagina = 0;
            }
            $Fill = ($Index % 2 === 0) ? '#FFFFFF' : '#F9FAFB';
            $Offset = 0;
            while ($Offset < $TotalLineas) {
                $Disponible = $MaxY - $this->Y;
                $Capacidad = (int)floor(($Disponible - $PaddingVertical) / $LineHeight);
                if ($Capacidad < 1 || $Disponible < $MinRowHeight) {
                    throw new RuntimeException('Los encabezados del PDF no dejan espacio para una fila.');
                }
                $Cantidad = min($Capacidad, $TotalLineas - $Offset);
                $AltoParte = max($MinRowHeight, $PaddingVertical + $Cantidad * $LineHeight);
                $Cx = $X;
                foreach ($LineasFila as $I => $Lineas) {
                    $this->Rect($Cx, $this->Y, $Widths[$I], $AltoParte, $Fill, '#E5E7EB', .35);
                    foreach (array_slice($Lineas, $Offset, $Cantidad) as $J => $Linea) {
                        $this->Text($Cx + 4, $this->Y + 4 + $FontSize + $J * $LineHeight, $Linea, $FontSize);
                    }
                    $Cx += $Widths[$I];
                }
                $this->Y += $AltoParte;
                $Offset += $Cantidad;
                if ($Offset < $TotalLineas) {
                    $NuevaPagina();
                    $FilasEnPagina = 0;
                }
            }
            $FilasEnPagina++;
            $Index++;
        }
        if (!$Rows) {
            $W = array_sum($Widths);
            $this->Rect($X, $this->Y, $W, 28, '#FFFFFF', '#E5E7EB', .35);
            $this->Text($X + 8, $this->Y + 18, 'Sin registros disponibles.', 9, true, '#6B7280');
            $this->Y += 28;
        }
    }

    public function AddFooter(): void {
        $PageNumber = count($this->Pages) + 1;
        $this->Line($this->Margin, $this->Height - 28, $this->Width - $this->Margin, $this->Height - 28, '#E5E7EB', .5);
        $this->Text($this->Margin, $this->Height - 14, 'SGCE - Generado el ' . date('d/m/Y H:i'), 7, false, '#6B7280');
        $this->Text($this->Width - $this->Margin - 50, $this->Height - 14, 'Página ' . $PageNumber, 7, false, '#6B7280');
    }

    private function Fmt(float $Number): string { return rtrim(rtrim(number_format($Number, 2, '.', ''), '0'), '.'); }

    public function Output(string $Filename): void {
        if ($this->Current) { $this->AddFooter(); $this->Pages[] = $this->Current; $this->Current = []; }
        $Objects = [];
        $Objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $Kids = [];
        $PageObjNumbers = [];
        $ContentObjNumbers = [];
        $Base = 3;
        foreach ($this->Pages as $I => $Page) {
            $PageObjNumbers[] = $Base + ($I * 2);
            $ContentObjNumbers[] = $Base + ($I * 2) + 1;
            $Kids[] = ($Base + ($I * 2)) . ' 0 R';
        }
        $Objects[] = '<< /Type /Pages /Kids [' . implode(' ', $Kids) . '] /Count ' . count($Kids) . ' >>';
        foreach ($this->Pages as $I => $Page) {
            $Content = implode("\n", $Page['ops']);
            $Objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . (int)$Page['w'] . ' ' . (int)$Page['h'] . '] /Resources << /Font << /F1 ' . (count($this->Pages) * 2 + 3) . ' 0 R /F2 ' . (count($this->Pages) * 2 + 4) . ' 0 R >> >> /Contents ' . $ContentObjNumbers[$I] . ' 0 R >>';
            $Objects[] = '<< /Length ' . strlen($Content) . " >>\nstream\n" . $Content . "\nendstream";
        }
        $Objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $Objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $Pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $Offsets = [0];
        foreach ($Objects as $I => $Obj) {
            $Offsets[] = strlen($Pdf);
            $Pdf .= ($I + 1) . " 0 obj\n" . $Obj . "\nendobj\n";
        }
        $Xref = strlen($Pdf);
        $Pdf .= "xref\n0 " . (count($Objects) + 1) . "\n0000000000 65535 f \n";
        for ($I = 1; $I <= count($Objects); $I++) { $Pdf .= sprintf('%010d 00000 n ', $Offsets[$I]) . "\n"; }
        $Pdf .= "trailer\n<< /Size " . (count($Objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $Xref . "\n%%EOF";
        if (ob_get_length()) { ob_end_clean(); }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($Filename) . '"');
        header('Content-Length: ' . strlen($Pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $Pdf;
        exit;
    }
}

function SgcePdfArchivoSeguro(string $Texto): string {
    $Texto = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $Texto);
    $Texto = preg_replace('/[^A-Za-z0-9_\-]+/', '_', (string)$Texto);
    $Texto = trim($Texto, '_');
    return $Texto !== '' ? $Texto : 'Reporte_SGCE';
}

function SgcePdfBloquesColumnas(array $Anchos, float $Disponible, array $ColumnasFijas): array {
    $Indices = array_keys($Anchos);
    $Fijas = array_intersect_key($Anchos, array_flip($ColumnasFijas));
    $AnchoFijas = array_sum($Fijas);
    if (!$Fijas || $AnchoFijas >= $Disponible || array_sum($Anchos) <= $Disponible) { return [$Indices]; }

    $Bloques = [];
    $Bloque = [];
    $Ocupado = $AnchoFijas;
    foreach (array_diff_key($Anchos, $Fijas) as $I => $Ancho) {
        if ($Bloque && $Ocupado + $Ancho > $Disponible) {
            $Bloques[] = $Bloque;
            $Bloque = [];
            $Ocupado = $AnchoFijas;
        }
        $Bloque[$I] = $Ancho;
        $Ocupado += $Ancho;
    }
    if ($Bloque) { $Bloques[] = $Bloque; }
    return array_map(static function ($Bloque) use ($Fijas) {
        $Columnas = $Fijas + $Bloque;
        ksort($Columnas);
        return array_keys($Columnas);
    }, $Bloques);
}

function SgcePdfRespuestaTabla(PDO $Pdo, string $Titulo, string $Subtitulo, array $Columnas, array $Filas, string $Archivo, string $Orientacion = 'P', array $Anchos = [], array $ColumnasFijas = [], bool $HojaAdaptable = false): void {
    $Config = SgceObtenerConfiguracion($Pdo);
    $Color = SgceColorInstitucional($Pdo);
    $Pdf = new SgcePdfSimple($Orientacion, $HojaAdaptable ? array_sum($Anchos) : 0);
    $Escuela = (string)($Config['NombreEscuela'] ?? '');
    $Disponible = $Pdf->Width() - ($Pdf->Margin() * 2);
    if (!$Anchos) {
        $Anchos = array_fill(0, count($Columnas), $Disponible / max(1, count($Columnas)));
    }
    $Bloques = SgcePdfBloquesColumnas($Anchos, $Disponible, $ColumnasFijas);
    $Opciones = ['font_size' => $Orientacion === 'L' ? 7 : 8];
    if (count($Bloques) === 1) {
        $Encabezado = static fn() => $Pdf->HeaderBlock($Titulo, $Subtitulo, $Escuela, $Color);
        if ($HojaAdaptable) {
            $Opciones['font_size'] = 8;
            $Opciones['fill_width'] = $Pdf->Width() > 792;
            $Opciones['page_header'] = $Encabezado;
        }
        $Encabezado();
        $Pdf->Table($Columnas, $Filas, $Anchos, $Color, $Opciones);
    } else {
        foreach ($Bloques as $I => $Bloque) {
            if ($I > 0) {
                $Pdf->AddFooter();
                $Pdf->AddPage($Orientacion);
            }
            $Detalle = 'Bloque ' . ($I + 1) . ' de ' . count($Bloques) . ' | ' . $Subtitulo;
            $Encabezado = static fn() => $Pdf->HeaderBlock($Titulo, $Detalle, $Escuela, $Color);
            $Encabezado();
            $TitulosBloque = array_map(static fn($J) => $Columnas[$J], $Bloque);
            $AnchosBloque = array_map(static fn($J) => $Anchos[$J], $Bloque);
            $FilasBloque = array_map(static fn($Fila) => array_map(static fn($J) => $Fila[$J] ?? '', $Bloque), $Filas);
            $Pdf->Table($TitulosBloque, $FilasBloque, $AnchosBloque, $Color, $Opciones + ['fill_width' => true, 'page_header' => $Encabezado]);
        }
    }
    $Pdf->Output(SgcePdfArchivoSeguro($Archivo) . '.pdf');
}
