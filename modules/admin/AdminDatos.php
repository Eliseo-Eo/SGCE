<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

$PageSizeMaestros = SGCE_FILAS_POR_PAGINA_ADMIN;
$PageSizeGrupos = SGCE_FILAS_POR_PAGINA_ADMIN;
$PageSizeExpedientes = SGCE_FILAS_POR_PAGINA_ADMIN;
$PageSizeAlumnos = SgcePageSizeSeguro($_GET['PageSizeAlumnos'] ?? SGCE_FILAS_POR_PAGINA_ADMIN, SGCE_FILAS_POR_PAGINA_ADMIN, 7, 100);
$PageSizeMaterias = SgcePageSizeSeguro($_GET['PageSizeMaterias'] ?? SGCE_FILAS_POR_PAGINA_ADMIN, SGCE_FILAS_POR_PAGINA_ADMIN, 7, 100);
$PageSizeAsignaciones = SgcePageSizeSeguro($_GET['PageSizeAsignaciones'] ?? SGCE_FILAS_POR_PAGINA_ADMIN, SGCE_FILAS_POR_PAGINA_ADMIN, 11, 100);
$PageSizeBitacora = SgcePageSizeSeguro($_GET['PageSizeBitacora'] ?? SGCE_FILAS_POR_PAGINA_ADMIN, SGCE_FILAS_POR_PAGINA_ADMIN, 10, 100);
$BuscarMaestros = SgceParametroBusqueda($_GET, 'BuscarMaestros');
$BuscarExpedientes = SgceParametroBusqueda($_GET, 'BuscarExpedientes');
$FiltroGrupos = SgceGrupoFiltrosListado($_GET);
$FiltroAlumnos = SgceRepoAlumnoFiltros($_GET);
$FiltroMaterias = SgceRepoMateriaFiltros($_GET);
$FiltroAsignaciones = SgceRepoAsignacionFiltros($_GET);
$FiltroBitacora = SgceRepoBitacoraFiltros($_GET);

$Grupos = [];
$MaestrosTabla = [];
$GruposTabla = [];
$OpcionesGrupos = [];
$Alumnos = [];
$MateriasGrupo = [];
$Asignaciones = [];
$AlumnosExpedientes = [];
$GrupoExpedienteSeleccionado = null;
$TotalMaestrosTabla = 0;
$TotalGruposTabla = 0;
$TotalExpedientesTabla = 0;
$TotalAlumnosTabla = 0;
$TotalMateriasTabla = 0;
$TotalAsignacionesTabla = 0;
$TotalAlumnosActivos = 0;
$TotalMaestrosActivos = 0;
$TotalGruposActivos = 0;
$AsistenciasHoy = 0;
$FaltasHoy = 0;
$ConductaHoy = 0;
$ConductaPendientesHoy = 0;
$PromedioGeneral = '0.0';
$AlumnosRiesgo = [];
$BitacoraReciente = [];
$EnlacesBitacora = [];
$TotalBitacoraTabla = 0;
$BitacoraUsuariosFiltro = [];
$BitacoraAccionesFiltro = [];

$CicloActivo = SgceCicloActivo($Pdo);
$CicloActivoId = (int)($CicloActivo['Id'] ?? 0);
$QueryCicloActivoAsistencia = '';
$CicloFechaInicio = $CicloActivo['FechaInicio'] ?? date('Y-01-01');
$CicloFechaFin = $CicloActivo['FechaFin'] ?? date('Y-12-31');
$ReporteFechaFinDefault = min(date('Y-m-d'), (string)$CicloFechaFin);
$ReporteFechaInicioDefault = max((string)$CicloFechaInicio, date('Y-m-d', strtotime($ReporteFechaFinDefault . ' -30 days')));
if (!empty($CicloActivo['FechaInicio']) && !empty($CicloActivo['FechaFin'])) {
    $QueryCicloActivoAsistencia = '&FechaInicio=' . urlencode($ReporteFechaInicioDefault) . '&FechaFin=' . urlencode($ReporteFechaFinDefault) . '&CicloId=' . urlencode((string)$CicloActivoId);
}
$OfertaActiva = SgceOfertaActiva($Pdo);
$OfertaActivaId = (int)($OfertaActiva['Id'] ?? 0);
$EtapasAcademicas = [];
$ProgramasActivos = [];
if ($TabActual === 'grupos' && $OfertaActivaId > 0) {
    $EtapasAcademicas = SgceEtapasAcademicasListar($Pdo, $OfertaActivaId, true);
    if (!empty($OfertaActiva['UsaProgramas'])) {
        $ProgramasActivos = SgceProgramasEducativosListar($Pdo, true);
    }
}

$EsPeticionParcialAdmin = isset($TabEsperada);
if (in_array($TabActual, ['alumnos', 'materias'], true)
    || (!$EsPeticionParcialAdmin && in_array($TabActual, ['expedientes', 'asignaciones'], true))) {
    $Grupos = SgceGrupoListarActivos($Pdo);
}

if ($TabActual === 'maestros') {
    $TotalMaestrosTabla = SgceMaestroContarFiltrados($Pdo, $BuscarMaestros);
    $PagMaestros = SgcePaginaAcotada(SgcePaginaActual('PagMaestros'), $TotalMaestrosTabla, $PageSizeMaestros);
    [$OffsetMaestros, $LimitMaestros] = SgceLimitOffset($PagMaestros, $PageSizeMaestros);
    $MaestrosTabla = SgceMaestroPagina($Pdo, $BuscarMaestros, $LimitMaestros, $OffsetMaestros);
}

if ($TabActual === 'grupos') {
    $TotalGruposTabla = SgceGrupoContarFiltrados($Pdo, $CicloActivoId, $FiltroGrupos);
    $PagGrupos = SgcePaginaAcotada(SgcePaginaActual('PagGrupos'), $TotalGruposTabla, $PageSizeGrupos);
    [$OffsetGrupos, $LimitGrupos] = SgceLimitOffset($PagGrupos, $PageSizeGrupos);
    $GruposTabla = SgceGrupoPagina($Pdo, $CicloActivoId, $FiltroGrupos, $LimitGrupos, $OffsetGrupos);
    if (!$EsPeticionParcialAdmin) { $OpcionesGrupos = SgceGrupoOpcionesFiltro($Pdo, $CicloActivoId); }
}

if ($TabActual === 'alumnos') {
    $TotalAlumnosTabla = SgceAlumnoContarFiltrado($Pdo, $FiltroAlumnos);
    $PagAlumnos = SgcePaginaAcotada(SgcePaginaActual('PagAlumnos'), $TotalAlumnosTabla, $PageSizeAlumnos);
    [$OffsetAlumnos, $LimitAlumnos] = SgceLimitOffset($PagAlumnos, $PageSizeAlumnos);
    $Alumnos = SgceAlumnoListarFiltrado($Pdo, $FiltroAlumnos, $LimitAlumnos, $OffsetAlumnos);
}

if ($TabActual === 'materias') {
    $TotalMateriasTabla = SgceMateriaGrupoContarFiltradas($Pdo, $FiltroMaterias);
    $PagMaterias = SgcePaginaAcotada(SgcePaginaActual('PagMaterias'), $TotalMateriasTabla, $PageSizeMaterias);
    [$OffsetMaterias, $LimitMaterias] = SgceLimitOffset($PagMaterias, $PageSizeMaterias);
    $MateriasGrupo = SgceMateriaGrupoListarFiltradas($Pdo, $FiltroMaterias, $LimitMaterias, $OffsetMaterias);
}

if ($TabActual === 'asignaciones') {
    $TotalAsignacionesTabla = SgceAsignacionContarFiltradas($Pdo, $FiltroAsignaciones);
    $PagAsig = SgcePaginaAcotada(SgcePaginaActual('PagAsig'), $TotalAsignacionesTabla, $PageSizeAsignaciones);
    [$OffsetAsig, $LimitAsig] = SgceLimitOffset($PagAsig, $PageSizeAsignaciones);
    $Asignaciones = SgceAsignacionListarFiltradas($Pdo, $FiltroAsignaciones, $LimitAsig, $OffsetAsig);
}

$ExpedienteGrupoId = 0;
if ($TabActual === 'expedientes') {
    $GrupoSolicitado = max(0, (int)($_GET['ExpGrupoId'] ?? 0));
    if ($GrupoSolicitado > 0) { $GrupoExpedienteSeleccionado = SgceGrupoObtenerActivoPorId($Pdo, $GrupoSolicitado); }
    if ($GrupoExpedienteSeleccionado) {
        $ExpedienteGrupoId = $GrupoSolicitado;
        $FiltroExpedientes = ['grupo_id' => $ExpedienteGrupoId, 'ciclo_id' => $CicloActivoId, 'buscar' => $BuscarExpedientes];
        $TotalExpedientesTabla = SgceAlumnoContarFiltrado($Pdo, $FiltroExpedientes);
        $PagExpedientes = SgcePaginaAcotada(SgcePaginaActual('PagExpedientes'), $TotalExpedientesTabla, $PageSizeExpedientes);
        [$OffsetExpedientes, $LimitExpedientes] = SgceLimitOffset($PagExpedientes, $PageSizeExpedientes);
        $AlumnosExpedientes = SgceAlumnoListarFiltrado($Pdo, $FiltroExpedientes, $LimitExpedientes, $OffsetExpedientes);
    }
}

if ($TabActual === 'inicio') {
    $TotalAlumnosActivos = SgceAlumnoContarActivos($Pdo);
    $TotalMaestrosActivos = SgceMaestroContarActivos($Pdo);
    $TotalGruposActivos = SgceGrupoContarActivos($Pdo);
    $ResumenAsistenciaHoy = SgceAsistenciaResumenHoy($Pdo);
    $AsistenciasHoy = $ResumenAsistenciaHoy['Total'];
    $FaltasHoy = $ResumenAsistenciaHoy['Faltas'];
    $ResumenConductaHoy = SgceConductaResumenHoy($Pdo, $CicloActivoId);
    $ConductaHoy = $ResumenConductaHoy['Total'];
    $ConductaPendientesHoy = $ResumenConductaHoy['Pendientes'];
    $PromedioGeneral = SgceCalificacionPromedioGeneralCiclo($Pdo, $CicloActivoId);
    $AlumnosRiesgo = SgceReporteAlumnosRiesgo($Pdo, $CicloActivoId, $CicloFechaInicio, $CicloFechaFin, 10);
}

if ($TabActual === 'bitacora' && $PuedeVerBitacora) {
    $PagBitacora = 1;
    try {
        $TotalBitacoraTabla = SgceReporteBitacoraContar($Pdo, $FiltroBitacora);
        $PagBitacora = SgcePaginaAcotada(SgcePaginaActual('PagBitacora'), $TotalBitacoraTabla, $PageSizeBitacora);
        [$OffsetBitacora, $LimitBitacora] = SgceLimitOffset($PagBitacora, $PageSizeBitacora);
        $ContextoBitacora = substr(hash('sha256', serialize(['bitacora', $PageSizeBitacora, $FiltroBitacora])), 0, 16);
        $CursorBitacora = SgceCursorHistorialLeer($_GET['CursorBitacora'] ?? null, $ContextoBitacora, $PagBitacora);
        [$VentanaBitacora, $LimiteBitacora] = SgceCursorHistorialVentana($CursorBitacora, $PagBitacora, $TotalBitacoraTabla, $LimitBitacora);
        $BitacoraReciente = SgceReporteBitacoraPaginada($Pdo, $FiltroBitacora, $LimiteBitacora, $OffsetBitacora, $VentanaBitacora);
        if ($CursorBitacora !== null && count($BitacoraReciente) < min($LimiteBitacora, $TotalBitacoraTabla - $OffsetBitacora)) {
            [$VentanaBitacora, $LimiteBitacora] = SgceCursorHistorialVentana(null, $PagBitacora, $TotalBitacoraTabla, $LimitBitacora);
            $BitacoraReciente = SgceReporteBitacoraPaginada($Pdo, $FiltroBitacora, $LimiteBitacora, $OffsetBitacora, $VentanaBitacora);
        }
        $UltimaBitacora = max(1, (int)ceil($TotalBitacoraTabla / $PageSizeBitacora));
        $EnlacesBitacora = SgceCursorHistorialEnlaces(
            $BitacoraReciente, 'CursorBitacora', $ContextoBitacora, $PagBitacora, $UltimaBitacora, CampoFecha: 'FechaRegistro'
        );
        if (!$EsPeticionParcialAdmin) {
            $UsuarioIdFiltro = (int)($FiltroBitacora['usuario_id'] ?? 0);
            if ($UsuarioIdFiltro > 0) {
                $BitacoraUsuariosFiltro = SgceBitacoraUsuariosOpciones($Pdo, '', 1, 0, $UsuarioIdFiltro);
            }
            $BitacoraAccionesFiltro = SgceBitacoraAccionesDisponibles($Pdo);
        }
    } catch (Exception $E) {
        $BitacoraReciente = [];
        $TotalBitacoraTabla = 0;
    }
}

?>
