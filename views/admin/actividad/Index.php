<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit; }
function HActividad($V){return htmlspecialchars((string)$V,ENT_QUOTES,'UTF-8');}
$Params=array_merge($Opciones,['Desde'=>$Desde,'Hasta'=>$Hasta,'Buscar'=>$Buscar]);
$Url=static fn(array $Extra=[])=>'ActividadAdmin.php?'.http_build_query(array_merge($Params,$Extra));
function ActividadExportar(array $P,string $S,string $Etiqueta='Exportar'):void {
    $Formatos = [
        'Excel' => ['Excel (.xlsx)', 'Hoja de cálculo editable', 'fa-file-excel'],
        'Pdf' => ['PDF', 'Documento listo para compartir', 'fa-file-pdf'],
        'Imprimir' => ['Imprimir', 'Vista optimizada para impresión', 'fa-print'],
    ]; ?>
<div class="dropdown SgceReportExportMenu"><button class="SgceReportExportTrigger dropdown-toggle SgceActionExport" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span><?=HActividad($Etiqueta)?></span></button><ul class="dropdown-menu dropdown-menu-end SgceReportExportDropdown">
<?php foreach($Formatos as $F=>$D):?><li><a class="dropdown-item SgceReportExportOption SgceReportExport<?=HActividad($F)?>" target="_blank" rel="noopener noreferrer" href="ExportarActividad.php?<?=HActividad(http_build_query(array_merge($P,['Seccion'=>$S,'Formato'=>$F])))?>"><span class="SgceReportExportOptionIcon"><i class="fa-solid <?=HActividad($D[2])?>" aria-hidden="true"></i></span><span class="SgceReportExportOptionText"><strong><?=HActividad($D[0])?></strong><small><?=HActividad($D[1])?></small></span></a></li><?php endforeach;?></ul></div>
<?php }
$M=$UltimaMetrica?:[];
$Edad=!empty($M['FechaRegistro'])?max(0,time()-strtotime($M['FechaRegistro'])):null;
$EstadoM=$Edad===null?'Sin muestras':($Edad<=180?'Muestra reciente':($Edad<=600?'Muestra atrasada':'Sin muestra reciente'));
$Ram=SgceActividadPorcentaje($M['MemoriaUsadaBytes']??0,$M['MemoriaTotalBytes']??0);
$Disco=SgceActividadPorcentaje($M['DiscoUsadoBytes']??0,$M['DiscoTotalBytes']??0);
$Bytes=static function($V):string{$V=(float)$V;if($V<=0)return 'Sin dato';return number_format($V/1073741824,1).' GiB';};
$RamLibre=max(0,(int)($M['MemoriaTotalBytes']??0)-(int)($M['MemoriaUsadaBytes']??0));
$DiscoLibre=max(0,(int)($M['DiscoTotalBytes']??0)-(int)($M['DiscoUsadoBytes']??0));
?>
<!doctype html><html lang="es"><head><?=SgceLayoutHeadBase('Actividad y cumplimiento | SGCE',$Pdo,array_merge(SgceLayoutAdminCssList(),['assets/css/modules/actividad-admin.css']))?></head><body>
<main class="SgcePageWrap SgceModuleWrap SgceAdminShell container-fluid px-4 py-4 SgceActivityPage">
<header class="SgceHero mb-4"><div class="SgceHeroInfo"><div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">📊</span></div><div><h1>Actividad y cumplimiento</h1><p>Presencia, activación de cuentas, seguimiento docente y salud del servidor.</p></div></div><div class="SgceHeroActions"><?php ActividadExportar($Params,'completo','Reporte completo');?><a class="SgceBtnVolverInicio SgceActionNeutral" data-actividad-refresh href="<?=HActividad($Url())?>"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Actualizar</a><a class="SgceBtnVolverInicio SgceActionNeutral" href="Admin.php?Tab=inicio"><i class="fa-solid fa-house" aria-hidden="true"></i> Volver al inicio</a></div></header>
<p class="activity-meta">Consulta: <?=HActividad(date('d/m/Y H:i:s'))?> · <?=HActividad(date_default_timezone_get())?> · Totales generales, independientes del filtro docente.</p>
<section class="SgceActivityKpis" aria-label="Resumen general">
<?php foreach ([
    ['📡', 'Usuarios en línea', $EnLinea, 'Todos los roles · últimos '.$OnlineMin.' min'],
    ['⏳', 'Usuarios inactivos', $Inactivos, 'Sin pulso de '.$OnlineMin.' a '.$IdleMin.' min'],
    ['👩‍🏫', 'Docentes activos hoy', $ActivosHoy, 'Con actividad registrada hoy'],
    ['📋', 'Cuentas pendientes', $CuentasPendientes, 'Aún no completan activación'],
    ['📩', 'Correo sin verificar', $CorreosSinVerificar, 'Cuenta iniciada, correo pendiente'],
    ['✅', 'Cuentas completas', $CuentasCompletas, 'Activación y correo verificados'],
    ['🔒', 'Docentes sin ingreso', $Nunca, 'Sin acceso en historial disponible'],
] as [$Icono, $Etiqueta, $Cantidad, $Descripcion]): ?>
    <article>
        <span class="SgceColorIcon ActivityPictogram" aria-hidden="true"><?=HActividad($Icono)?></span>
        <strong><?=HActividad($Cantidad)?></strong>
        <span><?=HActividad($Etiqueta)?></span>
        <small><?=HActividad($Descripcion)?></small>
    </article>
<?php endforeach; ?>
</section>
<?php
$CargaCron = [];
foreach (['Carga1', 'Carga5', 'Carga15'] as $ClaveCarga) {
    $CargaCron[] = isset($M[$ClaveCarga]) ? number_format((float)$M[$ClaveCarga], 2) : '—';
}
$CronTarjetas = [
    ['💻', 'CPU', isset($M['CpuPorcentaje']) ? number_format((float)$M['CpuPorcentaje'], 1).'%' : 'Sin dato', (isset($MetadatosServidor['LapsoCpuSegundos']) ? 'Intervalo de CPU: '.$MetadatosServidor['LapsoCpuSegundos'].' s · ' : '').'Carga 1/5/15 min: '.implode(' / ', $CargaCron)],
    ['🧩', 'Memoria RAM', $Ram === null ? 'Sin dato' : number_format($Ram, 1).'%', $Bytes($M['MemoriaUsadaBytes'] ?? 0).' usados · '.$Bytes($M['MemoriaTotalBytes'] ?? 0).' totales'],
    ['💾', 'Almacenamiento SGCE', $Disco === null ? 'Sin dato' : number_format($Disco, 1).'%', $Bytes($M['DiscoTotalBytes'] ?? 0).' totales · '.(isset($M['DiscoTotalBytes'], $M['DiscoUsadoBytes']) ? $Bytes($DiscoLibre) : 'Sin dato').' disponibles'],
    ['🖥️', 'Infraestructura',
        isset($MetadatosServidor['NucleosLogicos']) ? (int)$MetadatosServidor['NucleosLogicos'].' procesadores lógicos' : 'Sin dato',
        isset($MetadatosServidor['PhpVersion']) ? ($MetadatosServidor['Sistema'] ?? '').' · PHP CLI '.$MetadatosServidor['PhpVersion'] : 'Pendiente de una muestra con infraestructura'],
    ['🗄️', 'Conexiones BD',
        isset($M['ConexionesDb']) ? $M['ConexionesDb'].(isset($MetadatosServidor['DbMaxConexiones']) ? ' / '.$MetadatosServidor['DbMaxConexiones'] : '') : 'Sin dato',
        isset($MetadatosServidor['DbHilosActivos']) ? 'Abiertas / límite · '.$MetadatosServidor['DbHilosActivos'].' hilos en ejecución' : 'Conexiones abiertas'],
];
if (isset($MetadatosServidor['UptimeSegundos'])) {
    $Segundos = (int)$MetadatosServidor['UptimeSegundos'];
    $CronTarjetas[] = ['⏱️','Tiempo encendido', intdiv($Segundos, 86400).' d '.intdiv($Segundos % 86400, 3600).' h', 'Desde el último arranque'];
}
if (isset($MetadatosServidor['SwapTotalBytes'], $MetadatosServidor['SwapUsadaBytes']) && $MetadatosServidor['SwapTotalBytes'] > 0) {
    $SwapTotal = (int)$MetadatosServidor['SwapTotalBytes'];
    $SwapUsada = (int)$MetadatosServidor['SwapUsadaBytes'];
    $CronTarjetas[] = ['🔁','Memoria de intercambio', $SwapUsada === 0 ? '0 GiB usados' : $Bytes($SwapUsada).' usados', $Bytes($SwapTotal).' totales'];
}
if (isset($MetadatosServidor['DbVersion'])) {
    $CronTarjetas[] = ['🗃️','Motor de base de datos', $MetadatosServidor['DbVersion'], 'Versión registrada por el cron'];
}
$MostrarLectura = static function(array $Tarjetas): void { ?>
<div class="SgceActivityServerGrid activity-current-grid"><?php foreach($Tarjetas as $Tarjeta): ?><article><span><span class="SgceColorIcon ActivityPictogram" aria-hidden="true"><?=HActividad($Tarjeta[0])?></span> <?=HActividad($Tarjeta[1])?></span><strong><?=HActividad($Tarjeta[2])?></strong><small><?=HActividad($Tarjeta[3])?></small></article><?php endforeach; ?></div>
<?php }; ?>
<section class="SgceActivityPanel activity-live"><div class="activity-heading"><div><h2><span class="SgceColorIcon ActivityPictogram" aria-hidden="true">⏱️</span>Última lectura del cron</h2><p><?=HActividad($EstadoM)?> · <?=HActividad($M['FechaRegistro']??'Sin registro')?></p></div><a href="ConfiguracionAdmin.php#EstadoCron" class="SgceBtnVolverInicio">Ver tareas programadas</a></div>
<?php $MostrarLectura($CronTarjetas); ?>
<p class="SgceActivityNotice">El cron toma las muestras del servidor. Si la última aparece atrasada, revisa las tareas programadas.</p></section>
<section class="SgceActivityPanel"><div class="activity-heading"><div><h2><span class="SgceColorIcon ActivityPictogram" aria-hidden="true">📈</span>Evolución del servidor</h2><p>Resumen y gráficas de las muestras guardadas por el cron en el periodo elegido.</p></div><div class="activity-actions"><?php foreach(['24h'=>'24 horas','7d'=>'7 días','30d'=>'30 días'] as $K=>$T):?><a class="activity-range <?=$Opciones['Grafica']===$K?'selected':''?>" href="<?=HActividad($Url(['Grafica'=>$K]))?>"><?=HActividad($T)?></a><?php endforeach;?><?php ActividadExportar($Params,'servidor','Exportar servidor');?></div></div><div class="SgceActivityPeriodSummary"><?php foreach([['Muestras',$ResumenServidor['Muestras']??0],['CPU promedio',isset($ResumenServidor['CpuPromedio'])?number_format((float)$ResumenServidor['CpuPromedio'],1).'%':'Sin dato'],['CPU máxima',isset($ResumenServidor['CpuMaximo'])?number_format((float)$ResumenServidor['CpuMaximo'],1).'%':'Sin dato'],['Usuarios máximo',$ResumenServidor['UsuariosMaximo']??0],['RAM promedio',isset($ResumenServidor['RamPromedio'])?number_format((float)$ResumenServidor['RamPromedio'],1).'%':'Sin dato'],['Disco promedio',isset($ResumenServidor['DiscoPromedio'])?number_format((float)$ResumenServidor['DiscoPromedio'],1).'%':'Sin dato'],['Conexiones BD máximas',$ResumenServidor['ConexionesMaximas']??'Sin dato']] as $I=>$R):?><span><span class="SgceColorIcon ActivityPictogram" aria-hidden="true"><?=HActividad(['📊','💻','⚡','👥','🧩','💾','🗄️'][$I])?></span><small><?=HActividad($R[0])?></small><strong><?=HActividad($R[1])?></strong></span><?php endforeach;?></div>
<?php if(!$SerieGrafica):?><p class="activity-empty">Todavía no hay muestras en este rango.</p><?php else:?>
<div class="activity-charts" data-activity-series="<?=HActividad(json_encode($SerieGrafica,JSON_INVALID_UTF8_SUBSTITUTE))?>"><figure><figcaption>Usuarios simultáneos · máximo</figcaption><canvas data-series-key="UsuariosPico" aria-label="Usuarios simultáneos" role="img"></canvas></figure><figure><figcaption>CPU · promedio (%)</figcaption><canvas data-series-key="CpuPromedio" aria-label="CPU" role="img"></canvas></figure></div>
<details><summary>Ver datos accesibles de la gráfica</summary><div class="SgceActivityTableWrap"><table><thead><tr><th>Inicio intervalo</th><th>Usuarios máximo</th><th>CPU promedio %</th><th>Muestras</th></tr></thead><tbody><?php foreach($SerieGrafica as $R):?><tr><td><?=HActividad($R['Fecha'])?></td><td><?=HActividad($R['UsuariosPico'])?></td><td><?=HActividad($R['CpuPromedio']===null?'Sin dato':number_format((float)$R['CpuPromedio'],1))?></td><td><?=HActividad($R['Muestras'])?></td></tr><?php endforeach;?></tbody></table></div></details><?php endif;?></section>
<section class="SgceActivityPanel"><div class="activity-heading"><div><h2><span class="SgceColorIcon ActivityPictogram" aria-hidden="true">👩‍🏫</span>Uso, activación y seguimiento docente</h2><p><?=HActividad($TotalFiltrados)?> de <?=HActividad($TotalDocentes)?> docentes · Se exportan todos los resultados filtrados.</p></div><?php ActividadExportar($Params,'docentes','Exportar docentes');?></div>
<form class="SgceActivityFilters" method="get"><input type="hidden" name="Grafica" value="<?=HActividad($Opciones['Grafica'])?>"><label>Buscar<input name="Buscar" maxlength="100" value="<?=HActividad($Buscar)?>" placeholder="Nombre, usuario o correo"></label><label>Desde<input type="date" name="Desde" value="<?=HActividad($Desde)?>"></label><label>Hasta<input type="date" name="Hasta" value="<?=HActividad($Hasta)?>"></label>
<?php foreach(['Estado'=>[''=>'Toda conexión','EN_LINEA'=>'En línea','INACTIVO'=>'Inactivo','FUERA'=>'Fuera','NUNCA'=>'Sin registro de acceso'],'CuentaEstado'=>[''=>'Todas las cuentas','PENDIENTE'=>'Activación pendiente','SIN_VERIFICAR'=>'Correo sin verificar','COMPLETA'=>'Cuenta completa'],'PlaneacionesEstado'=>[''=>'Todas las planeaciones','VENCIDAS'=>'Con pendientes vencidas','AL_DIA'=>'Sin pendientes vencidas','SIN_CALENDARIO'=>'Sin calendario'],'CalificacionesEstado'=>[''=>'Todas las calificaciones','VENCIDAS'=>'Con pendientes vencidas','AL_DIA'=>'Sin pendientes vencidas','SIN_CALENDARIO'=>'Sin línea base'],'Orden'=>['NombreCompleto'=>'Nombre','UltimaConexion'=>'Última actividad','SegundosActivos'=>'Tiempo aproximado','AsistenciaPct'=>'Asistencia mismo día','PlaneacionesPct'=>'Planeaciones a tiempo','CalificacionesPct'=>'Calificaciones a tiempo'],'Direccion'=>['asc'=>'Ascendente','desc'=>'Descendente'],'PorPagina'=>['7'=>'7 registros','25'=>'25 registros','50'=>'50 registros','100'=>'100 registros','250'=>'250 registros']] as $K=>$Lista):?><label><?=HActividad((['Estado'=>'Conexión','CuentaEstado'=>'Estado de cuenta','PlaneacionesEstado'=>'Planeaciones','CalificacionesEstado'=>'Calificaciones','Orden'=>'Ordenar por','Direccion'=>'Dirección','PorPagina'=>'Mostrar'][$K] ?? $K))?><select data-sgce-select="neutral" name="<?=HActividad($K)?>"><?php foreach($Lista as $V=>$T):?><option value="<?=HActividad($V)?>" <?=(string)$Opciones[$K]===(string)$V?'selected':''?>><?=HActividad($T)?></option><?php endforeach;?></select></label><?php endforeach;?><div class="activity-actions"><button class="BtnFilter SgceActionApply" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i><span>Aplicar filtros</span></button><a href="ActividadAdmin.php" class="activity-range SgceClearFiltersBtn SgceActionClear"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i><span>Limpiar</span></a></div></form>
<p class="SgceActivityNotice">Las fechas filtran actividad y asistencia. Planeaciones y calificaciones corresponden al ciclo activo completo, incluidas ventanas futuras: un porcentaje bajo no significa por sí solo atraso. Sin calendario o línea base no significa incumplimiento.</p>
<div class="SgceActivityPeriodSummary" aria-label="Totales filtrados"><span><small class="activity-summary-label"><span class="SgceColorIcon ActivityPictogram" aria-hidden="true">⏱️</span>Horas aproximadas</small><strong><?=HActividad(number_format($ResumenFiltrado['Horas'],1))?></strong></span><span><small class="activity-summary-label"><span class="SgceColorIcon ActivityPictogram" aria-hidden="true">🚪</span>Accesos</small><strong><?=HActividad($ResumenFiltrado['Accesos'])?></strong></span><span><small class="activity-summary-label"><span class="SgceColorIcon ActivityPictogram" aria-hidden="true">🗓️</span>Planeaciones vencidas pendientes</small><strong><?=HActividad($ResumenFiltrado['PlaneacionesPendientesVencidas'])?></strong></span><span><small class="activity-summary-label"><span class="SgceColorIcon ActivityPictogram" aria-hidden="true">📝</span>Calificaciones vencidas pendientes</small><strong><?=HActividad($ResumenFiltrado['CalificacionesPendientesVencidas'])?></strong></span></div>
<?php if (!empty($DetalleActividad)): ?>
    <?php
    $EsAsistencia = $DetalleActividad['Tipo'] === 'asistencia';
    $EsPlaneacion = $DetalleActividad['Tipo'] === 'planeaciones';
    $DocenteDetalle = $DetalleActividad['Docente'];
    ?>
    <section id="detalle-actividad" class="activity-detail" aria-labelledby="titulo-detalle-actividad" tabindex="-1">
        <div class="activity-detail-heading">
            <div>
                <h3 id="titulo-detalle-actividad"><?=HActividad($DetalleActividad['Titulo'])?> · <?=HActividad($DocenteDetalle['NombreCompleto'])?></h3>
                <?php if ($EsAsistencia): ?>
                    <p><?=HActividad($Desde)?> al <?=HActividad($Hasta)?>. «Sin pases en el rango» indica que la asignación no tiene registros en esas fechas. Este indicador no compara contra un horario de clases.</p>
                <?php else: ?>
                    <p><?=count($DetalleActividad['Filas'])?> pendiente(s) vencida(s) del ciclo activo. <?=$EsPlaneacion ? 'Cada planeación corresponde a una materia y programa.' : 'Cada captura corresponde a una materia, grupo y periodo.'?></p>
                <?php endif; ?>
            </div>
            <a class="activity-detail-link" href="<?=HActividad($Url())?>#docente-<?=$DocenteDetalle['Id']?>">Cerrar detalle</a>
        </div>
        <?php if ($DetalleActividad['Filas']): ?>
            <div class="activity-detail-scroll" tabindex="0" role="region" aria-label="Registros del detalle">
                <table class="activity-detail-table">
                    <thead><tr><th scope="col"><?=$EsPlaneacion ? 'Oferta y programa' : 'Grupo'?></th><th scope="col">Materia</th>
                        <th scope="col"><?=$EsAsistencia ? 'Fecha del pase' : ($EsPlaneacion ? 'Planeación' : 'Periodo')?></th>
                        <th scope="col"><?=$EsAsistencia ? 'Fecha de captura' : 'Fecha límite'?></th><th scope="col">Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($DetalleActividad['Filas'] as $Registro): ?>
                        <tr><td><?=HActividad($Registro['Contexto'])?></td><td><?=HActividad($Registro['Materia'])?></td>
                            <td><?=HActividad($Registro['Referencia'] ?? '—')?></td><td><?=HActividad($Registro['Fecha'] ?? '—')?></td>
                            <td><?=HActividad($Registro['Estado'])?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p><?=$EsAsistencia ? 'No hay asignaciones ni pases en el rango seleccionado.' : 'No hay pendientes vencidos para este docente.'?></p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<div class="SgceActivityTableWrap"><table class="activity-teachers"><thead><tr><th>Docente</th><th>Conexión</th><th>Uso del rango</th><th>Asistencia</th><th>Planeaciones</th><th>Calificaciones</th></tr></thead><tbody>
<?php foreach($Docentes as $D):?><tr id="docente-<?=(int)$D['Id']?>"><td data-label="Docente"><strong><?=HActividad($D['NombreCompleto'])?></strong><small><?=HActividad($D['Username'])?></small><span class="SgceStatus account-<?=HActividad(strtolower($D['CuentaEstado']))?>"><?=HActividad(['PENDIENTE'=>'Activación pendiente','SIN_VERIFICAR'=>'Correo sin verificar','COMPLETA'=>'Cuenta completa'][$D['CuentaEstado']]??$D['CuentaEstado'])?></span></td><td data-label="Conexión"><span class="SgceStatus <?=strtolower(HActividad($D['EstadoConexion']))?>"><?=HActividad(str_replace('_',' ',$D['EstadoConexion']))?></span><small><?=HActividad($D['UltimaConexion']??'Sin registro')?></small></td><td data-label="Uso del rango"><strong><?=HActividad(number_format($D['SegundosActivos']/3600,1))?> h aprox.</strong><small><?=(int)$D['IniciosSesion']?> accesos · <?=(int)$D['DiasActivos']?> días</small></td>
<?php foreach([['Asistencia','AsistenciaPct','AsistenciasMismoDia','Asistencias','Sin registros',''],['Planeaciones','PlaneacionesPct','PlaneacionesATiempo','PlaneacionesEsperadas','Sin calendario evaluable','PlaneacionesPendientesVencidas'],['Calificaciones','CalificacionesPct','CalificacionesATiempo','CalificacionesEsperadas','Sin calendario / línea base','CalificacionesPendientesVencidas']] as $C):?><td data-label="<?=HActividad($C[0])?>"><strong><?=$D[$C[1]]===null?HActividad($C[4]):HActividad($D[$C[1]]).'%'?></strong><?php if($D[$C[1]]!==null):?><progress max="100" value="<?=HActividad(min(100,$D[$C[1]]))?>" aria-label="<?=HActividad($C[0])?>"></progress><small><?=(int)$D[$C[2]]?> / <?=(int)$D[$C[3]]?> <?=$C[0]==='Asistencia'?'pases el mismo día':'a tiempo / programadas'?></small><?php if($C[5]!=='' && (int)$D[$C[5]]>0):?><span class="SgceStatus activity-overdue"><?=(int)$D[$C[5]]?> pendiente(s) vencida(s)</span><?php endif;?><?php endif;?>
<?php $TipoColumna = ['Asistencia' => 'asistencia', 'Planeaciones' => 'planeaciones', 'Calificaciones' => 'calificaciones'][$C[0]]; ?>
<a class="activity-detail-link" href="<?=HActividad($Url(['Detalle' => $TipoColumna, 'DocenteDetalle' => (int)$D['Id']]))?>#detalle-actividad"
    aria-label="<?=HActividad('Ver detalle de '.$C[0].' de '.$D['NombreCompleto'])?>"><i class="fa-solid fa-list" aria-hidden="true"></i> Ver detalle</a>
</td><?php endforeach;?></tr><?php endforeach;?><?php if(!$Docentes):?><tr><td colspan="6">No hay docentes para estos filtros.</td></tr><?php endif;?></tbody></table></div>
<?=SgceRenderPager('Pagina',$Opciones['Pagina'],$TotalFiltrados,$Opciones['PorPagina'],array_diff_key($Params,['Pagina'=>true]))?>
<p class="SgceActivityNotice">El tiempo es aproximado: una pestaña visible no demuestra trabajo efectivo. La asistencia mide registro el mismo día, no puntualidad por clase. El historial anterior a la activación del seguimiento puede ser incompleto.</p></section>
</main><?=SgceLayoutSharedJs(['assets/js/admin/AdminSearchableSelects.js', 'assets/js/modules/actividad-admin.js'])?></body></html>
