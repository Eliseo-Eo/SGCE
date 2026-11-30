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

function LeerFilasCsv($RutaArchivo) {
    $Delimitador = DetectarDelimitadorCsv($RutaArchivo);
    $Handle = fopen($RutaArchivo, 'rb');
    if (!$Handle) { throw new RuntimeException('No se pudo leer el archivo CSV.'); }

    try {
        BomStrip($Handle);
        $Filas = [];
        while (($Datos = fgetcsv($Handle, 0, $Delimitador, '"', '')) !== false) {
            $Filas[] = $Datos;
        }
        return $Filas;
    } finally {
        fclose($Handle);
    }
}
