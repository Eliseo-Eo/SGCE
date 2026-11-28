<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceActividadAdminDatos(PDO $Pdo, string $Desde, string $Hasta, string $Buscar = ''): array {
    $Hoy = date('Y-m-d');
    if (!SgceFechaYmdValida($Hasta) || $Hasta > $Hoy) { $Hasta = $Hoy; }
    if (!SgceFechaYmdValida($Desde) || $Desde > $Hasta || strtotime($Desde) < strtotime($Hasta . ' -366 days')) { $Desde = date('Y-m-d', strtotime($Hasta . ' -29 days')); }
    $Ciclo = SgceCicloActivo($Pdo) ?: [];
    $CicloId = (int)($Ciclo['Id'] ?? 0);
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $OnlineMin = max(1,min(10,(int)($Cfg['ActividadEnLineaMinutos'] ?? 3)));
    $IdleMin = max($OnlineMin+1,min(120,(int)($Cfg['ActividadInactivaMinutos'] ?? 10)));
    $LoginArchivoSql = SgceDbTablaExiste($Pdo,'BitacoraMovimientosArchivo')
        ? "(SELECT MAX(BA.FechaRegistro) FROM BitacoraMovimientosArchivo BA WHERE BA.UsuarioId=U.Id AND BA.Accion='INICIO_SESION')"
        : 'NULL';

    $Sql = "SELECT U.Id,U.NombreCompleto,U.Username,U.Correo,U.CorreoPendiente,U.CorreoVerificadoEn,U.DebeCompletarCuenta,
        (SELECT MAX(S.UltimaActividad) FROM UsuariosSesionesActividad S WHERE S.UsuarioId=U.Id) UltimaActividadNueva,
        (SELECT MAX(S.UltimaActividad) FROM UsuariosSesionesActividad S WHERE S.UsuarioId=U.Id AND S.Estado='ACTIVA') UltimaActividadActiva,
        (SELECT COALESCE(SUM(D.SegundosActivos),0) FROM UsuariosActividadDiaria D WHERE D.UsuarioId=U.Id AND D.Fecha BETWEEN ? AND ?) SegundosActivos,
        (SELECT COALESCE(SUM(D.IniciosSesion),0) FROM UsuariosActividadDiaria D WHERE D.UsuarioId=U.Id AND D.Fecha BETWEEN ? AND ?) IniciosSesion,
        (SELECT COUNT(*) FROM UsuariosActividadDiaria D WHERE D.UsuarioId=U.Id AND D.Fecha BETWEEN ? AND ?) DiasActivos,
        (SELECT MAX(B.FechaRegistro) FROM BitacoraMovimientos B WHERE B.UsuarioId=U.Id AND B.Accion='INICIO_SESION') UltimoLoginHistorico,
        {$LoginArchivoSql} UltimoLoginArchivado
      FROM Usuarios U
      WHERE U.Rol='maestro' AND U.Activo=1";
    $Params = [$Desde,$Hasta,$Desde,$Hasta,$Desde,$Hasta];
    if ($Buscar !== '') { $Sql .= ' AND (U.NombreCompleto LIKE ? OR U.Username LIKE ? OR U.Correo LIKE ?)'; $Q='%'.$Buscar.'%'; array_push($Params,$Q,$Q,$Q); }
    $Sql .= ' ORDER BY U.NombreCompleto';
    $Stmt=$Pdo->prepare($Sql); $Stmt->execute($Params); $Docentes=$Stmt->fetchAll(PDO::FETCH_ASSOC);
    $PorId=[]; foreach($Docentes as $I=>$D){$PorId[(int)$D['Id']]=$I; foreach(['Asistencias','AsistenciasMismoDia','PlaneacionesEsperadas','PlaneacionesEntregadas','PlaneacionesATiempo','PlaneacionesVencidas','PlaneacionesPendientesVencidas','CalificacionesEsperadas','CalificacionesCompletas','CalificacionesATiempo','CalificacionesVencidas','CalificacionesPendientesVencidas'] as $Campo){$Docentes[$I][$Campo]=0;}}

    if ($CicloId > 0 && $Docentes) {
        // Este tablero es de consulta. La reconstrucción histórica solo pertenece a migraciones/mantenimiento.
        $Asis=$Pdo->prepare("SELECT A.MaestroId,COUNT(*) Total,SUM(CASE WHEN DATE(X.PrimerRegistro)=X.FechaDia THEN 1 ELSE 0 END) MismoDia FROM (SELECT Asg.MaestroId,Asi.AsignacionId,Asi.FechaDia,MIN(Asi.FechaRegistro) PrimerRegistro FROM Asistencias Asi INNER JOIN Asignaciones Asg ON Asg.Id=Asi.AsignacionId WHERE Asi.CicloId=? AND Asi.FechaDia BETWEEN ? AND ? GROUP BY Asg.MaestroId,Asi.AsignacionId,Asi.FechaDia) X INNER JOIN Asignaciones A ON A.Id=X.AsignacionId GROUP BY A.MaestroId");
        $Asis->execute([$CicloId,$Desde,$Hasta]); foreach($Asis->fetchAll(PDO::FETCH_ASSOC) as $R){$Id=(int)$R['MaestroId'];if(isset($PorId[$Id])){$Docentes[$PorId[$Id]]['Asistencias']=(int)$R['Total'];$Docentes[$PorId[$Id]]['AsistenciasMismoDia']=(int)$R['MismoDia'];}}

        $Plan=$Pdo->prepare("SELECT C.MaestroId,COUNT(*) Esperadas,SUM(P.Id IS NOT NULL) Entregadas,SUM(P.Id IS NOT NULL AND DATE(COALESCE((SELECT MIN(V.FechaSubida) FROM PlaneacionesVersiones V WHERE V.PlaneacionId=P.Id),P.FechaSubida))<=COALESCE(DATE(CASE WHEN PR.Activo=1 THEN PR.FechaLimite END),W.FechaCierre)) ATiempo,SUM(COALESCE(DATE(CASE WHEN PR.Activo=1 THEN PR.FechaLimite END),W.FechaCierre)<CURDATE()) Vencidas,SUM((P.Id IS NULL OR P.Estado='DEVUELTA') AND COALESCE(DATE(CASE WHEN PR.Activo=1 THEN PR.FechaLimite END),W.FechaCierre)<CURDATE()) PendientesVencidas FROM (SELECT DISTINCT A.MaestroId,G.OfertaId,G.ProgramaId,A.MateriaNombre FROM Asignaciones A INNER JOIN Grupos G ON G.Id=A.GrupoId WHERE A.CicloId=? AND A.Activo=1 AND G.Activo=1) C INNER JOIN PlaneacionesVentanas W ON W.CicloId=? AND W.OfertaId=C.OfertaId LEFT JOIN Planeaciones P ON P.CicloId=? AND P.OfertaId=C.OfertaId AND P.ProgramaId=C.ProgramaId AND P.MaestroId=C.MaestroId AND P.MateriaNombre=C.MateriaNombre AND P.Numero=W.Numero LEFT JOIN PlaneacionesProrrogas PR ON PR.PlaneacionId=P.Id GROUP BY C.MaestroId");
        $Plan->execute([$CicloId,$CicloId,$CicloId]); foreach($Plan->fetchAll(PDO::FETCH_ASSOC) as $R){$Id=(int)$R['MaestroId'];if(isset($PorId[$Id])){foreach(['Esperadas'=>'PlaneacionesEsperadas','Entregadas'=>'PlaneacionesEntregadas','ATiempo'=>'PlaneacionesATiempo','Vencidas'=>'PlaneacionesVencidas','PendientesVencidas'=>'PlaneacionesPendientesVencidas'] as $A=>$B)$Docentes[$PorId[$Id]][$B]=(int)$R[$A];}}

        if (SgceDbTablaExiste($Pdo,'CumplimientoCalificaciones')) {
            $Ventanas=SgceCalificacionesCalendarioConfiguracion($Pdo,false)['Ventanas'];
            $Cal=$Pdo->prepare('SELECT MaestroId,OfertaId,PeriodoId,Estado,PrimeraCompletadaEn FROM CumplimientoCalificaciones WHERE CicloId=?');$Cal->execute([$CicloId]);
            foreach($Cal->fetchAll(PDO::FETCH_ASSOC) as $R){$Id=(int)$R['MaestroId'];if(!isset($PorId[$Id]))continue;$K=SgceCalificacionesVentanaClave($CicloId,(int)$R['OfertaId'],(int)$R['PeriodoId']);$Cierre=$Ventanas[$K]['FechaCierre']??'';if($Cierre==='')continue;$I=$PorId[$Id];$Docentes[$I]['CalificacionesEsperadas']++;if($Cierre<$Hoy){$Docentes[$I]['CalificacionesVencidas']++;if($R['Estado']!=='COMPLETA')$Docentes[$I]['CalificacionesPendientesVencidas']++;}if($R['Estado']==='COMPLETA'){$Docentes[$I]['CalificacionesCompletas']++;if(substr((string)$R['PrimeraCompletadaEn'],0,10)<=$Cierre)$Docentes[$I]['CalificacionesATiempo']++;}}
        }
    }

    $Ahora=time();$EnLinea=0;$Inactivos=0;$ActivosHoy=0;$Nunca=0;$CuentasPendientes=0;$CorreosSinVerificar=0;$CuentasCompletas=0;
    foreach($Docentes as &$D){
        $UltimaNueva=(int)strtotime((string)$D['UltimaActividadNueva']);$Ultima=max($UltimaNueva,(int)strtotime((string)$D['UltimoLoginHistorico']),(int)strtotime((string)$D['UltimoLoginArchivado']));$Activa=(int)strtotime((string)$D['UltimaActividadActiva']);$D['UltimaConexion']=$Ultima?date('Y-m-d H:i:s',$Ultima):null;$Edad=$Activa?($Ahora-$Activa):PHP_INT_MAX;$D['EstadoConexion']=$Edad<=($OnlineMin*60)?'EN_LINEA':($Edad<=($IdleMin*60)?'INACTIVO':'FUERA');
        $D['CuentaEstado']=(int)$D['DebeCompletarCuenta']===1?'PENDIENTE':(empty($D['CorreoVerificadoEn'])?'SIN_VERIFICAR':'COMPLETA');
        if($D['CuentaEstado']==='PENDIENTE')$CuentasPendientes++;elseif($D['CuentaEstado']==='SIN_VERIFICAR')$CorreosSinVerificar++;else $CuentasCompletas++;
        if($D['EstadoConexion']==='EN_LINEA')$EnLinea++;elseif($D['EstadoConexion']==='INACTIVO')$Inactivos++;if($Ultima && date('Y-m-d',$Ultima)===$Hoy)$ActivosHoy++;if(!$Ultima)$Nunca++;
    }unset($D);
    $ConteosGlobales=SgceActividadConteosActuales($Pdo);$EnLinea=(int)$ConteosGlobales['EnLinea'];$Inactivos=(int)$ConteosGlobales['Inactivos'];
    $UltimaMetrica=SgceDbTablaExiste($Pdo,'MetricasSistema')?$Pdo->query('SELECT * FROM MetricasSistema ORDER BY FechaRegistro DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC):false;
    $Pico=0;$Serie=[];if(SgceDbTablaExiste($Pdo,'MetricasSistema')){$Q=$Pdo->prepare('SELECT DATE_FORMAT(FechaRegistro,\'%H:%i\') Etiqueta,UsuariosEnLinea,CpuPorcentaje FROM MetricasSistema WHERE FechaRegistro>=DATE_SUB(NOW(),INTERVAL 24 HOUR) ORDER BY FechaRegistro');$Q->execute();$Serie=$Q->fetchAll(PDO::FETCH_ASSOC);foreach($Serie as $M)$Pico=max($Pico,(int)$M['UsuariosEnLinea']);}
    $Pico=max($Pico,$EnLinea);
    return compact('Desde','Hasta','Buscar','Ciclo','Docentes','EnLinea','Inactivos','ActivosHoy','Nunca','CuentasPendientes','CorreosSinVerificar','CuentasCompletas','Pico','UltimaMetrica','Serie','OnlineMin','IdleMin');
}
