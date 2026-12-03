<?php
if (!defined('SGCE_APP') && PHP_SAPI !== 'cli') { http_response_code(403); exit; }

function SgceActividadOpciones(array $Q): array {
    $pick = static function ($value, array $allowed, $fallback) {
        return is_scalar($value) && in_array((string)$value, $allowed, true) ? (string)$value : $fallback;
    };
    return [
        'Estado'=>$pick($Q['Estado']??'', ['', 'EN_LINEA','INACTIVO','FUERA','NUNCA'], ''),
        'CuentaEstado'=>$pick($Q['CuentaEstado']??'', ['', 'PENDIENTE','SIN_VERIFICAR','COMPLETA'], ''),
        'PlaneacionesEstado'=>$pick($Q['PlaneacionesEstado']??'', ['', 'SIN_CALENDARIO','AL_DIA','VENCIDAS'], ''),
        'CalificacionesEstado'=>$pick($Q['CalificacionesEstado']??'', ['', 'SIN_CALENDARIO','AL_DIA','VENCIDAS'], ''),
        'Orden'=>$pick($Q['Orden']??'', ['NombreCompleto','UltimaConexion','SegundosActivos','AsistenciaPct','PlaneacionesPct','CalificacionesPct'], 'NombreCompleto'),
        'Direccion'=>$pick($Q['Direccion']??'', ['asc','desc'], 'asc'),
        'PorPagina'=>(int)$pick($Q['PorPagina']??'', ['7','12','25','50','100','250'], '12'),
        'Pagina'=>max(1, min(100000, (int)($Q['Pagina']??1))),
        'Grafica'=>$pick($Q['Grafica']??'', ['24h','7d','30d'], '24h'),
    ];
}

function SgceActividadPorcentaje($numerador, $denominador): ?float {
    return $denominador > 0 ? round(100*$numerador/$denominador, 1) : null;
}

function SgceActividadSerie(PDO $Pdo, string $Rango): array {
    $Dias=['24h'=>1,'7d'=>7,'30d'=>30][$Rango]??1;
    $Segundos=$Dias===1?300:($Dias===7?3600:21600);
    // Aggregation retains peak values without sending thousands of rows to the browser.
    $Q=$Pdo->prepare("SELECT MIN(FechaRegistro) Fecha, AVG(UsuariosEnLinea) UsuariosPromedio, MAX(UsuariosEnLinea) UsuariosPico, AVG(CpuPorcentaje) CpuPromedio, MAX(CpuPorcentaje) CpuMaximo, AVG(CASE WHEN MemoriaTotalBytes>0 THEN MemoriaUsadaBytes*100/MemoriaTotalBytes END) RamPromedio, MAX(CASE WHEN MemoriaTotalBytes>0 THEN MemoriaUsadaBytes*100/MemoriaTotalBytes END) RamMaxima, AVG(CASE WHEN DiscoTotalBytes>0 THEN DiscoUsadoBytes*100/DiscoTotalBytes END) DiscoPromedio, MAX(ConexionesDb) ConexionesMaximas, COUNT(*) Muestras FROM MetricasSistema WHERE FechaRegistro>=DATE_SUB(NOW(),INTERVAL ? DAY) GROUP BY FLOOR(UNIX_TIMESTAMP(FechaRegistro)/?) ORDER BY MIN(FechaRegistro)");
    $Q->execute([$Dias,$Segundos]);
    return $Q->fetchAll(PDO::FETCH_ASSOC);
}

function SgceActividadResumenServidor(PDO $Pdo, string $Rango): array {
    $Dias=['24h'=>1,'7d'=>7,'30d'=>30][$Rango]??1;
    $Q=$Pdo->prepare("SELECT COUNT(*) Muestras,AVG(CpuPorcentaje) CpuPromedio,MAX(CpuPorcentaje) CpuMaximo,AVG(UsuariosEnLinea) UsuariosPromedio,MAX(UsuariosEnLinea) UsuariosMaximo,AVG(CASE WHEN MemoriaTotalBytes>0 THEN MemoriaUsadaBytes*100/MemoriaTotalBytes END) RamPromedio,MAX(CASE WHEN MemoriaTotalBytes>0 THEN MemoriaUsadaBytes*100/MemoriaTotalBytes END) RamMaxima,AVG(CASE WHEN DiscoTotalBytes>0 THEN DiscoUsadoBytes*100/DiscoTotalBytes END) DiscoPromedio,MAX(CASE WHEN DiscoTotalBytes>0 THEN DiscoUsadoBytes*100/DiscoTotalBytes END) DiscoMaximo,AVG(ConexionesDb) ConexionesPromedio,MAX(ConexionesDb) ConexionesMaximas FROM MetricasSistema WHERE FechaRegistro>=DATE_SUB(NOW(),INTERVAL ? DAY)");
    $Q->execute([$Dias]); return $Q->fetch(PDO::FETCH_ASSOC)?:[];
}

function SgceActividadAlertasServidor(array $Ultima, array $Serie): array {
    $Salida=[];$Recientes=array_slice($Serie,-3);
    $Edad=!empty($Ultima['FechaRegistro'])?time()-strtotime($Ultima['FechaRegistro']):PHP_INT_MAX;
    $Salida[]=['Nivel'=>$Edad<=180?'OK':($Edad<=600?'WARN':'CRIT'),'Titulo'=>'Captura de métricas','Detalle'=>$Edad===PHP_INT_MAX?'Sin ejecuciones':($Edad<=180?'Actualizada':('Última muestra hace '.(int)floor($Edad/60).' min'))];
    $CpuAlta=count($Recientes)===3 && count(array_filter($Recientes,static fn($R)=>(float)($R['CpuPromedio']??0)>=90))===3;
    $Salida[]=['Nivel'=>$CpuAlta?'CRIT':'OK','Titulo'=>'CPU sostenida','Detalle'=>$CpuAlta?'Tres intervalos consecutivos sobre 90%':'Sin señal crítica sostenida'];
    $RamPct=!empty($Ultima['MemoriaTotalBytes'])?100*(float)$Ultima['MemoriaUsadaBytes']/(float)$Ultima['MemoriaTotalBytes']:null;
    $DiskPct=!empty($Ultima['DiscoTotalBytes'])?100*(float)$Ultima['DiscoUsadoBytes']/(float)$Ultima['DiscoTotalBytes']:null;
    foreach([['RAM',$RamPct],['Disco',$DiskPct]] as [$Nombre,$Pct])$Salida[]=['Nivel'=>$Pct===null?'NONE':($Pct>=90?'CRIT':($Pct>=75?'WARN':'OK')),'Titulo'=>$Nombre,'Detalle'=>$Pct===null?'Sin dato':number_format($Pct,1).'% utilizado'];
    return $Salida;
}

function SgceActividadDetalleSeleccionado(PDO $Pdo, array $Datos, array $Consulta): ?array {
    $Titulos = ['asistencia' => 'Asistencia', 'planeaciones' => 'Planeaciones', 'calificaciones' => 'Calificaciones'];
    $Tipo = $Consulta['Detalle'] ?? '';
    $Id = filter_var($Consulta['DocenteDetalle'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_string($Tipo) || !isset($Titulos[$Tipo]) || $Id === false) { return null; }

    foreach ($Datos['Docentes'] as $Docente) {
        if ((int)$Docente['Id'] !== $Id) { continue; }
        $Columnas = [
            ['key' => 'Contexto', 'label' => $Tipo === 'planeaciones' ? 'Oferta y programa' : 'Grupo', 'excel_width' => 36, 'pdf_width' => 185],
            ['key' => 'Materia', 'label' => 'Materia', 'excel_width' => 28, 'pdf_width' => 145],
            ['key' => 'Referencia', 'label' => match ($Tipo) {
                'asistencia' => 'Fecha del pase', 'planeaciones' => 'Planeación', default => 'Periodo',
            }, 'excel_width' => 22, 'pdf_width' => 110],
            ['key' => 'Fecha', 'label' => $Tipo === 'asistencia' ? 'Fecha de captura' : 'Fecha límite', 'excel_width' => 20, 'pdf_width' => 100],
            ['key' => 'Estado', 'label' => 'Estado', 'excel_width' => 32, 'pdf_width' => 150],
        ];
        $Filas = SgceActividadDetalle($Pdo, (int)($Datos['Ciclo']['Id'] ?? 0), $Id, $Tipo, $Datos['Desde'], $Datos['Hasta']);
        $Titulo = $Titulos[$Tipo];
        return compact('Docente', 'Tipo', 'Titulo', 'Columnas', 'Filas');
    }

    return null;
}
