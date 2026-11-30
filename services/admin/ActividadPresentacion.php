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
        'PorPagina'=>(int)$pick($Q['PorPagina']??'', ['7','25','50','100','250'], '7'),
        'Pagina'=>max(1, min(100000, (int)($Q['Pagina']??1))),
        'Grafica'=>$pick($Q['Grafica']??'', ['24h','7d','30d'], '24h'),
    ];
}

function SgceActividadPorcentaje($numerador, $denominador): ?float {
    return $denominador > 0 ? round(100*$numerador/$denominador, 1) : null;
}

function SgceActividadPreparar(array $Datos, array $Q): array {
    $O = SgceActividadOpciones($Q);
    $Todos = $Datos['Docentes'];
    $Filas = [];
    foreach ($Todos as $D) {
        $D['AsistenciaPct']=SgceActividadPorcentaje($D['AsistenciasMismoDia'],$D['Asistencias']);
        $D['PlaneacionesPct']=SgceActividadPorcentaje($D['PlaneacionesATiempo'],$D['PlaneacionesEsperadas']);
        $D['CalificacionesPct']=SgceActividadPorcentaje($D['CalificacionesATiempo'],$D['CalificacionesEsperadas']);
        $D['PlaneacionesEstado']=$D['PlaneacionesEsperadas']<=0?'SIN_CALENDARIO':($D['PlaneacionesPendientesVencidas']>0?'VENCIDAS':'AL_DIA');
        $D['CalificacionesEstado']=$D['CalificacionesEsperadas']<=0?'SIN_CALENDARIO':($D['CalificacionesPendientesVencidas']>0?'VENCIDAS':'AL_DIA');
        if (!$D['UltimaConexion']) { $D['EstadoConexion']='NUNCA'; }
        $Texto=implode(' ',[$D['NombreCompleto'],$D['Username'],$D['Correo']??'']);
        if ($Datos['Buscar'] !== '' && mb_stripos($Texto,$Datos['Buscar'],0,'UTF-8') === false) { continue; }
        if ($O['Estado'] !== '' && $D['EstadoConexion'] !== $O['Estado']) { continue; }
        if ($O['CuentaEstado'] !== '' && $D['CuentaEstado'] !== $O['CuentaEstado']) { continue; }
        if ($O['PlaneacionesEstado'] !== '' && $D['PlaneacionesEstado'] !== $O['PlaneacionesEstado']) { continue; }
        if ($O['CalificacionesEstado'] !== '' && $D['CalificacionesEstado'] !== $O['CalificacionesEstado']) { continue; }
        $Filas[]=$D;
    }
    usort($Filas, static function ($A,$B) use($O) {
        $a=$A[$O['Orden']]??null; $b=$B[$O['Orden']]??null;
        if ($a===null || $b===null) { return $a===$b ? ((int)$A['Id']<=>(int)$B['Id']) : ($a===null?1:-1); }
        $c=is_numeric($a)&&is_numeric($b)?($a<=>$b):strnatcasecmp((string)$a,(string)$b);
        return ($O['Direccion']==='desc'?-$c:$c) ?: ((int)$A['Id']<=>(int)$B['Id']);
    });
    $Total=count($Filas);
    $O['Pagina']=min($O['Pagina'],max(1,(int)ceil($Total/$O['PorPagina'])));
    $Resumen=['Horas'=>0.0,'Accesos'=>0,'Dias'=>0,'Asistencias'=>0,'AsistenciasMismoDia'=>0,'PlaneacionesEsperadas'=>0,'PlaneacionesATiempo'=>0,'PlaneacionesPendientesVencidas'=>0,'CalificacionesEsperadas'=>0,'CalificacionesATiempo'=>0,'CalificacionesPendientesVencidas'=>0];
    foreach($Filas as $D){$Resumen['Horas']+=$D['SegundosActivos']/3600;$Resumen['Accesos']+=(int)$D['IniciosSesion'];$Resumen['Dias']+=(int)$D['DiasActivos'];foreach(['Asistencias','AsistenciasMismoDia','PlaneacionesEsperadas','PlaneacionesATiempo','PlaneacionesPendientesVencidas','CalificacionesEsperadas','CalificacionesATiempo','CalificacionesPendientesVencidas'] as $K)$Resumen[$K]+=(int)$D[$K];}
    return array_merge($Datos,['Opciones'=>$O,'Filtrados'=>$Filas,'TotalDocentes'=>count($Todos),'TotalFiltrados'=>$Total,'ResumenFiltrado'=>$Resumen,
        'Docentes'=>array_slice($Filas,($O['Pagina']-1)*$O['PorPagina'],$O['PorPagina'])]);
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
