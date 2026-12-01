<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }



require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/ConductaService.php';
require_once dirname(__DIR__) . '/includes/SGCE_PublicConsultas.php';
SgcePublicoEnviarHeaders();

$ConfigSistema = SgceObtenerConfiguracion($Pdo);
$NombreEscuelaConsulta = trim((string)($ConfigSistema['NombreEscuela'] ?? 'SGCE'));
$UrlInicioProyecto = SgcePublicoUrlRaizProyecto();
$Hoy = date('Y-m-d');
$Resultado = null;
$PaginaAsistencia = SgcePublicoPaginaSolicitada('AsistenciaPagina');
$PaginaConducta = SgcePublicoPaginaSolicitada('ConductaPagina');
$Error = '';

$StmtAvisosPadres = $Pdo->query("SELECT Titulo, Mensaje, FechaCreacion FROM Avisos WHERE Activo = 1 AND Publico IN ('TODOS','PADRES') ORDER BY FechaCreacion DESC LIMIT 3");
$AvisosPadres = $StmtAvisosPadres ? $StmtAvisosPadres->fetchAll() : [];
[$ProgramasDisponibles, $GradosDisponibles, $GruposDisponibles, $UsaProgramasPublico] = SgcePublicoCatalogos($Pdo);
$EtiquetaEtapaPublica = SgceEtiquetaEtapaActual($Pdo);

$NombreAlumno = '';
$ProgramaId = 0;
$Grado = '';
$Grupo = '';
$Turno = '';
$FechaInicio = $Hoy;
$FechaFin = $Hoy;

$ConsultaToken = SgcePublicoTokenDesdeGet();
if ($ConsultaToken !== '' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $ConsultaToken !== '') {
    $ConsultaGuardada = SgcePublicoLeerTokenConsulta($ConsultaToken, 'asistencia');
    if (!$ConsultaGuardada) {
        $Error = 'LA CONSULTA EXPIRÓ O YA NO ES VÁLIDA. REALIZA LA BÚSQUEDA NUEVAMENTE.';
    } else {
        $Datos = $ConsultaGuardada['Datos'] ?? [];
        $NombreAlumno = SgceNormalizarMayusculas($Datos['NombreAlumno'] ?? '');
        $ProgramaId = (int)($Datos['ProgramaId'] ?? 0);
        $Grado = SgceNormalizarMayusculas($Datos['Grado'] ?? '');
        $Grupo = SgcePublicoNormalizarGrupo($Datos['Grupo'] ?? '');
        $Turno = SgceNormalizarMayusculas($Datos['Turno'] ?? '');
        $FechaInicio = SgcePublicoNormalizarFecha($Datos['FechaInicio'] ?? $Hoy, $Hoy);
        $FechaFin = SgcePublicoNormalizarFecha($Datos['FechaFin'] ?? $Hoy, $Hoy);
        [$FechaInicio, $FechaFin] = SgcePublicoValidarRangoFechas($FechaInicio, $FechaFin, $Error, 60);

        if ($Error === '') {
            $DatosAlumno = SgcePublicoBuscarAlumno($Pdo, $NombreAlumno, $ProgramaId, $Grado, $Grupo, $Turno, $Error);
            if ($DatosAlumno) {
                $Alumno = $DatosAlumno['Alumno'];
                $InfoGrupo = $DatosAlumno['Grupo'];
                $Resumen = SgcePublicoResumenAsistencia($Pdo, (int)$Alumno['Id'], (int)$InfoGrupo['Id'], $FechaInicio, $FechaFin, $PaginaAsistencia);
                $ConductaResumen = SgcePublicoResumenConducta($Pdo, (int)$Alumno['Id'], (int)$InfoGrupo['Id'], $FechaInicio, $FechaFin, $PaginaConducta);

                $Resultado = [
                    'Alumno' => $Alumno['NombreCompleto'],
                    'AlumnoId' => (int)$Alumno['Id'],
                    'ProgramaId' => (int)($InfoGrupo['ProgramaId'] ?? 0),
                    'Programa' => $InfoGrupo['ProgramaNombre'] ?? '',
                    'Grado' => $InfoGrupo['Grado'],
                    'Grupo' => $InfoGrupo['Grupo'],
                    'Turno' => $InfoGrupo['Turno'],
                    'FechaInicio' => $FechaInicio,
                    'FechaFin' => $FechaFin,
                    'Conducta' => $ConductaResumen,
                ] + $Resumen;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    RequerirCsrfPost();

    $NombreAlumno = SgceNormalizarMayusculas($_POST['NombreAlumno'] ?? '');
    $ProgramaId = (int)($_POST['ProgramaId'] ?? 0);
    $Grado = SgceNormalizarMayusculas($_POST['Grado'] ?? '');
    $Grupo = SgcePublicoNormalizarGrupo($_POST['Grupo'] ?? '');
    $Turno = SgceNormalizarMayusculas($_POST['Turno'] ?? '');
    $FechaInicio = SgcePublicoNormalizarFecha($_POST['FechaInicio'] ?? $Hoy, $Hoy);
    $FechaFin = SgcePublicoNormalizarFecha($_POST['FechaFin'] ?? $Hoy, $Hoy);

    $RateKey = SgcePublicoRateKey($NombreAlumno, $ProgramaId, $Grado, $Grupo, $Turno);
    if (SgcePublicoHoneypotActivado()) {
        SgcePublicoRegistrarFallo($Pdo, 'consulta_padre', $RateKey, 4, 12, 30);
        $Error = 'NO FUE POSIBLE PROCESAR LA CONSULTA. REVISA LOS DATOS E INTENTA NUEVAMENTE.';
    } elseif (!SgcePublicoRateDisponible($Pdo, 'consulta_padre', $RateKey)) {
        $Error = 'DEMASIADOS INTENTOS DE CONSULTA. ESPERA 15 MINUTOS E INTENTA NUEVAMENTE.';
    } else {
        [$FechaInicio, $FechaFin] = SgcePublicoValidarRangoFechas($FechaInicio, $FechaFin, $Error, 60);
        if ($Error === '') {
            $DatosAlumno = SgcePublicoBuscarAlumno($Pdo, $NombreAlumno, $ProgramaId, $Grado, $Grupo, $Turno, $Error);
            if (!$DatosAlumno) {
                SgcePublicoRegistrarFallo($Pdo, 'consulta_padre', $RateKey, 8, 24, 15);
            } else {
                $Alumno = $DatosAlumno['Alumno'];
                SgcePublicoLimpiarFalloExacto($Pdo, 'consulta_padre', $RateKey);
                RegistrarBitacora($Pdo, ['Id' => null, 'Rol' => 'publico'], 'CONSULTA_PADRE_ASISTENCIA', 'Alumnos', (int)$Alumno['Id'], 'CONSULTA PÚBLICA DE ASISTENCIA');

                $ConsultaToken = SgcePublicoCrearTokenConsulta('asistencia', [
                    'NombreAlumno' => $NombreAlumno,
                    'ProgramaId' => $ProgramaId,
                    'Grado' => $Grado,
                    'Grupo' => $Grupo,
                    'Turno' => $Turno,
                    'FechaInicio' => $FechaInicio,
                    'FechaFin' => $FechaFin,
                ]);
                header('Location: ConsultaPadre.php?ConsultaToken=' . urlencode($ConsultaToken));
                exit;
            }
        }
    }
}

function HCP($Texto) { return htmlspecialchars((string)$Texto, ENT_QUOTES, 'UTF-8'); }
function FechaHumanaCP($Fecha) { return date('d/m/Y', strtotime((string)$Fecha)); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= SgceLayoutHeadBase($NombreEscuelaConsulta . ' | Consulta de asistencia y conducta', $Pdo, ['assets/css/consulta-publica-botones-metalicos.css']) ?>
</head>
<body class="ConsultaPublicaBody SgceConsultaAsistenciaPage">

<main class="ConsultaPublicaWrap">

    <section class="ConsultaHero ConsultaHeroCompact">
        <div class="ConsultaHeroMain">
            <div class="ConsultaHeroIcon"><span class="SgceColorIcon" aria-hidden="true">📅</span></div>
            <div class="ConsultaHeroText">
                <div class="ConsultaSchoolName"><?= HCP($NombreEscuelaConsulta) ?></div>
                <h1>Consulta de asistencia y conducta</h1>
                <p>Consulta asistencia, faltas, retardos y reportes de conducta visibles para padres. Solo se muestra el alumno que coincida exactamente con los datos capturados.</p>
            </div>
        </div>
        <div class="ConsultaHeroActions">
            <a href="<?= HCP($UrlInicioProyecto) ?>" class="SgceBtnVolverInicio" title="Regresar al inicio" aria-label="Regresar al inicio" id="SgceConsultaBack"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Regresar al inicio</span></a>
        </div>
    </section>

    <?php if(!empty($AvisosPadres)): ?>
        <section class="ConsultaAvisosCard ConsultaPadresAvisosPanel mb-4">
            <div class="ConsultaPadresAvisosHeader">
                <div class="ConsultaPadresAvisosTitleBlock">
                    <div class="ConsultaPadresAvisosIcon"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i></div>
                    <div>
                        <span class="ConsultaPadresAvisosEyebrow">Comunicación escolar</span>
                        <h5>Avisos para padres</h5>
                    </div>
                </div>
                <span class="ConsultaPadresAvisosBadge"><?= count($AvisosPadres) === 1 ? '1 aviso' : count($AvisosPadres) . ' avisos' ?></span>
            </div>
            <div class="ConsultaPadresAvisosGrid">
                <?php foreach($AvisosPadres as $Aviso): ?>
                    <article class="ConsultaPadresAvisoItem">
                        <div class="ConsultaPadresAvisoItemIcon"><i class="fa-solid fa-bell" aria-hidden="true"></i></div>
                        <div class="ConsultaPadresAvisoItemBody">
                            <h6><?= HCP($Aviso['Titulo']) ?></h6>
                            <div class="ConsultaPadresAvisoFecha"><i class="fa-regular fa-clock" aria-hidden="true"></i><?= HCP(date('d/m/Y H:i', strtotime($Aviso['FechaCreacion']))) ?></div>
                            <p><?= nl2br(HCP($Aviso['Mensaje'])) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <div class="ConsultaFamiliasGrid ConsultaGrid">
        <div>
            <div class="ConsultaCard">
                <h4 class="fw-bold mb-1"><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">🔎</span>Buscar alumno</h4>
                <p class="text-muted mb-4">Escribe el nombre completo y selecciona etapa académica, grupo, turno y rango de fechas.</p>

                <?php if($Error): ?>
                    <div class="alert alert-danger mb-4"><i class="fa-solid fa-circle-exclamation me-2" aria-hidden="true"></i><?= HCP($Error) ?></div>
                <?php endif; ?>

                <form method="POST" autocomplete="off" class="SgceConsultaCompactForm">
                    <?php echo CampoCsrf(); ?>
                    <?php echo SgcePublicoCampoHoneypot(); ?>
                    <div class="mb-3">
                        <label>Nombre completo del alumno</label>
                        <input type="text" name="NombreAlumno" class="form-control SoloLetrasMayus" placeholder="NOMBRE COMPLETO" value="<?= HCP($NombreAlumno) ?>" required>
                    </div>

                    <?php if($UsaProgramasPublico): ?>
                        <div class="mb-3">
                            <label>Programa educativo</label>
                            <select name="ProgramaId" class="form-select" data-sgce-select="neutral" data-sgce-search-placeholder="Buscar programa educativo..." aria-label="Seleccionar programa educativo" required>
                                <option value="">PROGRAMA EDUCATIVO</option>
                                <?php foreach($ProgramasDisponibles as $Prog): ?>
                                    <option value="<?= (int)$Prog['Id'] ?>" <?= $ProgramaId === (int)$Prog['Id'] ? 'selected' : '' ?>><?= HCP($Prog['Nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label><?= HCP($EtiquetaEtapaPublica) ?></label>
                            <select name="Grado" class="form-select" data-sgce-select="neutral" data-sgce-search-placeholder="Buscar año o etapa..." aria-label="Seleccionar año o etapa" required>
                                <option value=""><?= HCP(SgceNormalizarMayusculas($EtiquetaEtapaPublica)) ?></option>
                                <?php foreach($GradosDisponibles as $G): ?>
                                    <option value="<?= HCP($G['Grado']) ?>" <?= $Grado === $G['Grado'] ? 'selected' : '' ?>><?= HCP($G['Grado']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label>Grupo</label>
                            <select name="Grupo" class="form-select" data-sgce-select="neutral" data-sgce-search-placeholder="Buscar grupo..." aria-label="Seleccionar grupo" required>
                                <option value="">GRUPO</option>
                                <?php foreach($GruposDisponibles as $G): ?>
                                    <option value="<?= HCP($G['Grupo']) ?>" <?= $Grupo === $G['Grupo'] ? 'selected' : '' ?>><?= HCP($G['Grupo']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label>Turno</label>
                            <select name="Turno" class="form-select" data-sgce-select="neutral" data-sgce-search-placeholder="Buscar turno..." aria-label="Seleccionar turno" required>
                                <option value="">TURNO</option>
                                <option value="MATUTINO" <?= $Turno === 'MATUTINO' ? 'selected' : '' ?>>MATUTINO</option>
                                <option value="VESPERTINO" <?= $Turno === 'VESPERTINO' ? 'selected' : '' ?>>VESPERTINO</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label>Desde</label>
                            <input type="date" name="FechaInicio" class="form-control" max="<?= HCP($Hoy) ?>" value="<?= HCP($FechaInicio) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label>Hasta</label>
                            <input type="date" name="FechaFin" class="form-control" max="<?= HCP($Hoy) ?>" value="<?= HCP($FechaFin) ?>" required>
                        </div>
                    </div>

                    <div class="ConsultaQuickRanges" aria-label="Rangos rápidos">
                        <button type="button" data-range="hoy">Hoy</button>
                        <button type="button" data-range="semana">Últimos 7 días</button>
                        <button type="button" data-range="mes">Mes actual</button>
                    </div>

                    <button type="submit" id="BtnConsultaPublicaAsistenciaVerdeMetalico" class="BtnPrincipal BtnConsultaPublicaVerdeMetalico mt-4"><span class="SgceColorIcon" aria-hidden="true">📅</span>CONSULTAR ASISTENCIA Y CONDUCTA</button>
                </form>

                <div class="AvisoPrivacidad mt-4"><i class="fa-solid fa-shield-halved me-2" aria-hidden="true"></i>Por seguridad, la consulta requiere coincidencia exacta y no muestra listas completas.</div>
            </div>
        </div>

        <div>
            <div class="ResultadoCard<?= $Resultado ? '' : ' ConsultaPublicResultEmpty' ?>"<?= $Resultado ? ' tabindex="0" role="region" aria-label="Resultados de la consulta"' : '' ?>>
                <?php if($Resultado): ?>
                    <?php
                    $ParametrosPagina = [
                        'ConsultaToken' => $ConsultaToken,
                        'AsistenciaPagina' => $Resultado['Paginacion']['Actual'],
                        'ConductaPagina' => $Resultado['Conducta']['Paginacion']['Actual'],
                    ];
                    ?>
                    <div class="EstadoBox <?= HCP($Resultado['ClaseEstado']) ?> mb-4">
                        <div class="EstadoIcon"><span class="SgceColorIcon" aria-hidden="true"><?= HCP($Resultado['IconoEmoji'] ?? '📋') ?></span></div>
                        <h3 class="fw-bold mb-2"><?= HCP($Resultado['EstatusGeneral']) ?></h3>
                        <p class="mb-0"><?= HCP($Resultado['Descripcion']) ?></p>
                    </div>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-2"><i class="fa-solid fa-user-graduate text-danger me-2" aria-hidden="true"></i><?= HCP($Resultado['Alumno']) ?></h5>
                        <div class="text-muted fw-semibold"><?= !empty($Resultado['Programa']) ? HCP($Resultado['Programa']) . ' · ' : '' ?><?= HCP($Resultado['Grado']) ?> "<?= HCP($Resultado['Grupo']) ?>" · <?= HCP($Resultado['Turno']) ?> · <?= HCP(FechaHumanaCP($Resultado['FechaInicio']) . ' al ' . FechaHumanaCP($Resultado['FechaFin'])) ?></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)$Resultado['Conteos']['A'] ?></div><div class="Texto">ASISTENCIAS</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)$Resultado['Conteos']['F'] ?></div><div class="Texto">FALTAS</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)$Resultado['Conteos']['R'] ?></div><div class="Texto">RETARDOS</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)$Resultado['Conteos']['J'] ?></div><div class="Texto">JUSTIFICANTES</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)$Resultado['RegistrosCapturados'] ?></div><div class="Texto">REGISTROS</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)$Resultado['TotalMaterias'] ?></div><div class="Texto">MATERIAS</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)($Resultado['Conducta']['Total'] ?? 0) ?></div><div class="Texto">REPORTES CONDUCTA</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)($Resultado['Conducta']['Graves'] ?? 0) ?></div><div class="Texto">REPORTES GRAVES</div></div></div>
                    </div>

                    <?php if($Resultado['SinCapturarHoy'] !== null): ?>
                        <div class="AvisoPrivacidad mt-4"><strong>Pendientes de hoy:</strong> <?= (int)$Resultado['SinCapturarHoy'] ?> materia(s) sin pase de lista capturado.</div>
                    <?php endif; ?>

                    <?php
                    $RutaExportacion = 'ExportarConsultaAsistencia.php';
                    require dirname(__DIR__) . '/views/public/partials/exportar-consulta.php';
                    ?>

                    <div class="ConsultaDetalleTable mt-4" id="asistencias">
                        <div class="ConsultaDetalleHeader"><h4><i class="fa-solid fa-list-check" aria-hidden="true"></i>Detalle de asistencias</h4><span><?= $Resultado['Paginacion']['Total'] ?> registros</span></div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Fecha</th><th>Materia</th><th>Docente</th><th>Estado</th></tr></thead>
                                <tbody>
                                    <?php foreach($Resultado['Detalle'] as $D): ?>
                                        <tr>
                                            <td><?= HCP($D['FechaTexto']) ?></td>
                                            <td><?= HCP($D['MateriaNombre']) ?></td>
                                            <td><?= HCP($D['Maestro']) ?></td>
                                            <td><span class="ExpedienteEstadoBadge Estado<?= HCP($D['Estado']) ?>"><?= HCP(SgcePublicoTextoEstado($D['Estado'])) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if(empty($Resultado['Detalle'])): ?>
                                        <tr><td colspan="4"><div class="ExpedienteEmptyState"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Sin registros capturados en el rango seleccionado.</span></div></td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php
                        $CampoPagina = 'AsistenciaPagina';
                        $IdTabla = 'asistencias';
                        $EtiquetaPaginador = 'Paginación de asistencias';
                        $Pagina = $Resultado['Paginacion'];
                        require dirname(__DIR__) . '/views/public/partials/paginador-consulta.php';
                        ?>
                    </div>

                    <div class="ConsultaDetalleTable mt-4" id="conducta">
                        <div class="ConsultaDetalleHeader"><h4><i class="fa-solid fa-compass" aria-hidden="true"></i>Conducta y disciplina</h4><span><?= (int)($Resultado['Conducta']['Total'] ?? 0) ?> reportes visibles</span></div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Fecha</th><th>Materia/Área</th><th>Tipo</th><th>Motivo</th><th>Estado</th></tr></thead>
                                <tbody>
                                    <?php foreach(($Resultado['Conducta']['Detalle'] ?? []) as $C): ?>
                                        <tr>
                                            <td><?= HCP($C['FechaTexto']) ?></td>
                                            <td><?= HCP($C['MateriaNombre'] ?: $C['Origen']) ?></td>
                                            <td><?= HCP(SgceConductaTextoTipo((string)$C['Tipo'])) ?> · <?= HCP(SgceConductaTextoSeveridad((string)$C['Severidad'])) ?></td>
                                            <td><?= HCP($C['MotivoCorto']) ?><br><small class="text-muted"><?= HCP($C['AccionTomada'] ?? '') ?></small></td>
                                            <td><?= HCP(SgceConductaTextoEstado((string)$C['Estado'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if(empty($Resultado['Conducta']['Detalle'])): ?>
                                        <tr><td colspan="5"><div class="ExpedienteEmptyState"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Sin reportes de conducta visibles en el rango seleccionado.</span></div></td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php
                        $CampoPagina = 'ConductaPagina';
                        $IdTabla = 'conducta';
                        $EtiquetaPaginador = 'Paginación de conducta';
                        $Pagina = $Resultado['Conducta']['Paginacion'];
                        require dirname(__DIR__) . '/views/public/partials/paginador-consulta.php';
                        ?>
                    </div>
                <?php else: ?>
                    <div class="text-center ConsultaPublicEmptyState">
                        <div class="EstadoIcon mb-3"><span class="SgceColorIcon" aria-hidden="true">📋</span></div>
                        <h3 class="fw-bold">Resultado de la consulta</h3>
                        <p class="text-muted mb-0">Aquí aparecerá la asistencia del alumno consultado.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?= SgceLayoutSharedJs(
    ['assets/js/admin/AdminSearchableSelects.js', 'assets/js/ConsultaPadre.js'],
    false,
    false,
    ['assets/js/shared/notifications.js', 'assets/js/shared/responsive-tables.js']
) ?>
</body>
</html>
