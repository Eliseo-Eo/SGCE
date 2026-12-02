<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

function DetectarDelimitadorCsv($RutaArchivo) {
    $Handle = fopen($RutaArchivo, 'rb');
    if (!$Handle) { throw new RuntimeException('No se pudo leer el archivo CSV.'); }

    try {
        $Mejor = ',';
        $Columnas = 1;
        foreach ([',', ';', "\t"] as $Delimitador) {
            rewind($Handle);
            BomStrip($Handle);
            do { $Fila = fgetcsv($Handle, 0, $Delimitador, '"', ''); }
            while ($Fila !== false && $Fila === [null]);
            if ($Fila !== false && count($Fila) > $Columnas) {
                $Mejor = $Delimitador;
                $Columnas = count($Fila);
            }
        }
        return $Mejor;
    } finally {
        fclose($Handle);
    }
}

function LeerFilasCsv($RutaArchivo, ?callable $Progreso = null) {
    return iterator_to_array(SgceIterarFilasCsv($RutaArchivo, $Progreso), false);
}

function SgceIterarFilasCsv(string $RutaArchivo, ?callable $Progreso = null): Generator {
    $Delimitador = DetectarDelimitadorCsv($RutaArchivo);
    $Handle = fopen($RutaArchivo, 'rb');
    if (!$Handle) { throw new RuntimeException('No se pudo leer el archivo CSV.'); }

    try {
        BomStrip($Handle);
        $Leidas = 0;
        $Tamano = $Progreso !== null ? (int)(fstat($Handle)['size'] ?? 0) : 0;
        if ($Progreso !== null) { $Progreso('Leyendo el archivo CSV', 0, $Tamano); }
        while (($Datos = fgetcsv($Handle, 0, $Delimitador, '"', '')) !== false) {
            if ($Progreso !== null && $Leidas % 128 === 0) {
                $Posicion = ftell($Handle);
                if ($Posicion !== false) { $Progreso('Leyendo el archivo CSV', $Posicion, $Tamano); }
            }
            yield $Leidas++ => $Datos;
        }
        if (!feof($Handle)) { throw new RuntimeException('No se pudo leer todo el archivo CSV.'); }
        if ($Progreso !== null) { $Progreso('Archivo CSV leído', 1, 1); }
    } finally {
        fclose($Handle);
    }
}
