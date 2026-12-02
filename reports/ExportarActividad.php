<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit; }
require_once dirname(__DIR__).'/config/Conexion.php';
require_once dirname(__DIR__).'/services/admin/ActividadAdminService.php';
require_once dirname(__DIR__).'/services/admin/ActividadPresentacion.php';
require_once dirname(__DIR__).'/includes/SGCE_Reportes.php';
$UserSession=VerificarSesionCookie($Pdo);
if (!$UserSession || !SgcePuedeVerActividad($UserSession)) { http_response_code(403); exit('Solo el administrador puede exportar actividad.'); }
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$Texto=static fn($K,$Def='')=>isset($_GET[$K])&&is_string($_GET[$K])?mb_substr($_GET[$K],0,100,'UTF-8'):$Def;
$Seccion=$Texto('Seccion','docentes');
if ($Seccion !== 'servidor') {
    $D = SgceActividadAdminDatos($Pdo, $Texto('Desde'), $Texto('Hasta'), $_GET, !in_array($Seccion, ['resumen', 'detalle'], true));
}
$Formato=SgceReporteFormato($Texto('Formato','Pdf'));
$Columnas=[]; $Filas=[];
if ($Seccion === 'detalle') {
    $Detalle = SgceActividadDetalleSeleccionado($Pdo, $D, $_GET);
    if ($Detalle === null) {
        http_response_code(404);
        exit('No se encontró el detalle solicitado.');
    }
    $Titulo = $Detalle['Titulo'] . ' · ' . $Detalle['Docente']['NombreCompleto'];
    $Columnas = $Detalle['Columnas'];
    $Filas = $Detalle['Filas'];
    $Extra = $Detalle['Tipo'] === 'asistencia'
        ? 'Rango: ' . $D['Desde'] . ' a ' . $D['Hasta'] . ' · Sin pases: sin registros en el rango. No se compara contra un horario.'
        : count($Filas) . ' pendiente(s) vencido(s) del ciclo activo.';
} elseif ($Seccion==='resumen' || $Seccion==='completo') {
    $ResumenServidor=SgceActividadResumenServidor($Pdo,$D['Opciones']['Grafica']);
    $Columnas=[['key'=>'Indicador','label'=>'Indicador','excel_width'=>38],['key'=>'Valor','label'=>'Valor','excel_width'=>22],['key'=>'Alcance','label'=>'Alcance','excel_width'=>54]];
    $R=$D['ResumenFiltrado'];
    $Filas=[
        ['Indicador'=>'Docentes filtrados','Valor'=>$D['TotalFiltrados'],'Alcance'=>'De '.$D['TotalDocentes'].' docentes activos'],
        ['Indicador'=>'Usuarios en línea','Valor'=>$D['EnLinea'],'Alcance'=>'Todos los roles · últimos '.$D['OnlineMin'].' minutos'],
        ['Indicador'=>'Usuarios inactivos','Valor'=>$D['Inactivos'],'Alcance'=>'Sin pulso reciente, dentro de la ventana de '.$D['IdleMin'].' minutos'],
        ['Indicador'=>'Cuentas con activación pendiente','Valor'=>$D['CuentasPendientes'],'Alcance'=>'Docentes activos que todavía deben completar su cuenta'],
        ['Indicador'=>'Cuentas con correo sin verificar','Valor'=>$D['CorreosSinVerificar'],'Alcance'=>'Docentes activos con activación iniciada'],
        ['Indicador'=>'Cuentas completas','Valor'=>$D['CuentasCompletas'],'Alcance'=>'Docentes activos con correo verificado'],
        ['Indicador'=>'Docentes sin ingreso registrado','Valor'=>$D['Nunca'],'Alcance'=>'Historial disponible desde la instalación del seguimiento'],
        ['Indicador'=>'Horas aproximadas','Valor'=>round($R['Horas'],1),'Alcance'=>'Rango de actividad '.$D['Desde'].' a '.$D['Hasta']],
        ['Indicador'=>'Accesos','Valor'=>$R['Accesos'],'Alcance'=>'Rango de actividad seleccionado'],
        ['Indicador'=>'Planeaciones pendientes vencidas','Valor'=>$R['PlaneacionesPendientesVencidas'],'Alcance'=>'Ciclo activo completo'],
        ['Indicador'=>'Calificaciones pendientes vencidas','Valor'=>$R['CalificacionesPendientesVencidas'],'Alcance'=>'Ciclo activo completo'],
        ['Indicador'=>'Usuarios simultáneos máximos','Valor'=>$ResumenServidor['UsuariosMaximo']??0,'Alcance'=>'Servidor · '.$D['Opciones']['Grafica']],
        ['Indicador'=>'CPU promedio','Valor'=>isset($ResumenServidor['CpuPromedio'])?round((float)$ResumenServidor['CpuPromedio'],1).'%':'Sin dato','Alcance'=>'Máquina virtual completa · '.$D['Opciones']['Grafica']],
        ['Indicador'=>'RAM promedio','Valor'=>isset($ResumenServidor['RamPromedio'])?round((float)$ResumenServidor['RamPromedio'],1).'%':'Sin dato','Alcance'=>'Máquina virtual completa · '.$D['Opciones']['Grafica']],
        ['Indicador'=>'Disco promedio','Valor'=>isset($ResumenServidor['DiscoPromedio'])?round((float)$ResumenServidor['DiscoPromedio'],1).'%':'Sin dato','Alcance'=>'Volumen de la aplicación · '.$D['Opciones']['Grafica']],
        ['Indicador'=>'Conexiones BD máximas','Valor'=>$ResumenServidor['ConexionesMaximas']??'Sin dato','Alcance'=>'Servidor de base de datos · '.$D['Opciones']['Grafica']],
    ];
    if ($Seccion==='completo') {
        foreach ($D['Filtrados'] as $R) {
            $Filas[]=['Indicador'=>'Docente · '.$R['NombreCompleto'],'Valor'=>$R['CuentaEstado'],'Alcance'=>'Usuario '.$R['Username'].' · conexión '.$R['EstadoConexion'].' · última actividad '.($R['UltimaConexion']??'sin registro').' · planeaciones vencidas pendientes '.(int)$R['PlaneacionesPendientesVencidas'].' · calificaciones vencidas pendientes '.(int)$R['CalificacionesPendientesVencidas']];
        }
    }
    $Titulo=$Seccion==='completo'?'REPORTE EJECUTIVO COMPLETO':'RESUMEN EJECUTIVO DE ACTIVIDAD';
    $Extra='Filtros aplicados · actividad/asistencia '.$D['Desde'].' a '.$D['Hasta'].' · académicos: ciclo activo';
} elseif ($Seccion==='servidor') {
    $Grafica = SgceActividadOpciones($_GET)['Grafica'];
    $Serie = SgceActividadSerie($Pdo, $Grafica);
    foreach (['Fecha'=>'Inicio intervalo','UsuariosPromedio'=>'Usuarios promedio','UsuariosPico'=>'Usuarios máximo','CpuPromedio'=>'CPU promedio %','CpuMaximo'=>'CPU máximo %','RamPromedio'=>'RAM promedio %','RamMaxima'=>'RAM máxima %','DiscoPromedio'=>'Disco promedio %','ConexionesMaximas'=>'Conexiones BD máximas','Muestras'=>'Muestras'] as $K=>$Label) {
        $Columnas[]=['key'=>$K,'label'=>$Label,'excel_width'=>24];
    }
    foreach ($Serie as $R) {
        foreach (['UsuariosPromedio','UsuariosPico','CpuPromedio','CpuMaximo','RamPromedio','RamMaxima','DiscoPromedio','ConexionesMaximas','Muestras'] as $K) { if(isset($R[$K])&&$R[$K]!==null)$R[$K]=round((float)$R[$K],2); }
        $Filas[]=$R;
    }
    $Titulo='ACTIVIDAD DEL SERVIDOR';
    $Extra='Ventana '.$Grafica.' · CPU de toda la VM · Intervalos agregados, no monitoreo continuo';
} else {
    $Titulo='ACTIVIDAD Y CUMPLIMIENTO DOCENTE';
    $Mapa=['Docente'=>'Docente','Cuenta'=>'Cuenta','Estado'=>'Conexión','Conexion'=>'Última actividad','Planeaciones'=>'Planeaciones a tiempo','Calificaciones'=>'Calificaciones a tiempo'];
    if ($Formato==='Excel') {
        $Mapa=['Docente'=>'Docente','Usuario'=>'Usuario','Correo'=>'Correo','Cuenta'=>'Estado de cuenta','CorreoVerificado'=>'Correo verificado','Estado'=>'Conexión','Conexion'=>'Última actividad','Horas'=>'Horas aprox.','Accesos'=>'Accesos','Dias'=>'Días activos','Asistencias'=>'Pases registrados','MismoDia'=>'Pases mismo día','PlanesEstado'=>'Estado planeaciones','PlanesEsperados'=>'Planes programados','PlanesEntregados'=>'Planes entregados','PlanesATiempo'=>'Planes a tiempo','PlanesPendientesVencidas'=>'Planes pendientes vencidos','CalEstado'=>'Estado calificaciones','CalEsperadas'=>'Evaluaciones programadas','CalCompletas'=>'Evaluaciones completas','CalATiempo'=>'Evaluaciones a tiempo','CalPendientesVencidas'=>'Evaluaciones pendientes vencidas'];
    }
    foreach($Mapa as $K=>$Label)$Columnas[]=['key'=>$K,'label'=>$Label,'excel_width'=>$K==='Docente'?42:24];
    foreach ($D['Filtrados'] as $R) {
        $Filas[]=['Docente'=>$R['NombreCompleto'],'Usuario'=>$R['Username'],'Correo'=>$R['Correo']?:'Sin registrar','Cuenta'=>$R['CuentaEstado'],'CorreoVerificado'=>!empty($R['CorreoVerificadoEn'])?'Sí':'No','Estado'=>$R['EstadoConexion'],'Conexion'=>$R['UltimaConexion']??'Sin registro',
            'Horas'=>round($R['SegundosActivos']/3600,2),'Accesos'=>(int)$R['IniciosSesion'],'Dias'=>(int)$R['DiasActivos'],
            'Asistencia'=>$R['AsistenciasMismoDia'].' / '.$R['Asistencias'],'Planeaciones'=>$R['PlaneacionesATiempo'].' / '.$R['PlaneacionesEsperadas'],
            'Calificaciones'=>$R['CalificacionesATiempo'].' / '.$R['CalificacionesEsperadas'],
            'Asistencias'=>(int)$R['Asistencias'],'MismoDia'=>(int)$R['AsistenciasMismoDia'],'PlanesEstado'=>$R['PlaneacionesEstado'],'PlanesEsperados'=>(int)$R['PlaneacionesEsperadas'],
            'PlanesEntregados'=>(int)$R['PlaneacionesEntregadas'],'PlanesATiempo'=>(int)$R['PlaneacionesATiempo'],
            'PlanesPendientesVencidas'=>(int)$R['PlaneacionesPendientesVencidas'],'CalEstado'=>$R['CalificacionesEstado'],
            'CalEsperadas'=>(int)$R['CalificacionesEsperadas'],'CalCompletas'=>(int)$R['CalificacionesCompletas'],'CalATiempo'=>(int)$R['CalificacionesATiempo'],'CalPendientesVencidas'=>(int)$R['CalificacionesPendientesVencidas']];
    }
    $Extra='Actividad/asistencia: '.$D['Desde'].' a '.$D['Hasta'].' · Planeaciones/calificaciones: ciclo activo completo (incluye ventanas futuras). Sin registro no implica incumplimiento. Búsqueda: '.($D['Buscar']?:'todas').' · Conexión: '.($D['Opciones']['Estado']?:'todos').' · Cuenta: '.($D['Opciones']['CuentaEstado']?:'todas').' · Planeaciones: '.($D['Opciones']['PlaneacionesEstado']?:'todas').' · Calificaciones: '.($D['Opciones']['CalificacionesEstado']?:'todas');
}
if ($Formato==='Pdf' && count($Filas)>1800) { http_response_code(413); exit('Reduce el rango o exporta Excel.'); }
$Archivo = $Seccion === 'detalle'
    ? 'SGCE_Actividad_' . $Detalle['Tipo'] . '_docente_' . (int)$Detalle['Docente']['Id']
    : 'SGCE_Actividad_' . $Seccion;
SgceReporteResponder($Pdo,$UserSession,$Formato,$Titulo,SgceReporteSubtituloCiclo($Pdo,$Extra),$Columnas,$Filas,$Archivo,'L','Actividad','ACTIVIDAD');
