<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }



require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_PublicConsultas.php';
SgcePublicoEnviarHeaders();

$ConfigSistema = SgceObtenerConfiguracion($Pdo);
$NombreEscuelaConsulta = trim((string)($ConfigSistema['NombreEscuela'] ?? 'SGCE'));
$UrlInicioProyecto = SgcePublicoUrlRaizProyecto();
$Resultado = null;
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

$ConsultaToken = SgcePublicoTokenDesdeGet();
if ($ConsultaToken !== '' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $ConsultaToken !== '') {
    $ConsultaGuardada = SgcePublicoLeerTokenConsulta($ConsultaToken, 'calificaciones');
    if (!$ConsultaGuardada) {
        $Error = 'LA CONSULTA EXPIRÓ O YA NO ES VÁLIDA. REALIZA LA BÚSQUEDA NUEVAMENTE.';
    } else {
        $Datos = $ConsultaGuardada['Datos'] ?? [];
        $NombreAlumno = SgceNormalizarMayusculas($Datos['NombreAlumno'] ?? '');
        $ProgramaId = (int)($Datos['ProgramaId'] ?? 0);
        $Grado = SgceNormalizarMayusculas($Datos['Grado'] ?? '');
        $Grupo = SgcePublicoNormalizarGrupo($Datos['Grupo'] ?? '');
        $Turno = SgceNormalizarMayusculas($Datos['Turno'] ?? '');

        $DatosAlumno = SgcePublicoBuscarAlumno($Pdo, $NombreAlumno, $ProgramaId, $Grado, $Grupo, $Turno, $Error);
        if ($DatosAlumno) {
            $Alumno = $DatosAlumno['Alumno'];
            $InfoGrupo = $DatosAlumno['Grupo'];
            $Calificaciones = SgcePublicoCalificacionesCiclo($Pdo, (int)$Alumno['Id'], (int)$InfoGrupo['Id']);
            $Resultado = [
                'Alumno' => $Alumno['NombreCompleto'],
                'AlumnoId' => (int)$Alumno['Id'],
                'ProgramaId' => (int)($InfoGrupo['ProgramaId'] ?? 0),
                    'Programa' => $InfoGrupo['ProgramaNombre'] ?? '',
                    'Grado' => $InfoGrupo['Grado'],
                'Grupo' => $InfoGrupo['Grupo'],
                'Turno' => $InfoGrupo['Turno'],
            ] + $Calificaciones;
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

    $RateKey = SgcePublicoRateKey($NombreAlumno, $ProgramaId, $Grado, $Grupo, $Turno);
    if (SgcePublicoHoneypotActivado()) {
        SgcePublicoRegistrarFallo($Pdo, 'consulta_calificaciones', $RateKey, 4, 12, 30);
        $Error = 'NO FUE POSIBLE PROCESAR LA CONSULTA. REVISA LOS DATOS E INTENTA NUEVAMENTE.';
    } elseif (!SgcePublicoRateDisponible($Pdo, 'consulta_calificaciones', $RateKey)) {
        $Error = 'DEMASIADOS INTENTOS DE CONSULTA. ESPERA 15 MINUTOS E INTENTA NUEVAMENTE.';
    } else {
        $DatosAlumno = SgcePublicoBuscarAlumno($Pdo, $NombreAlumno, $ProgramaId, $Grado, $Grupo, $Turno, $Error);
        if (!$DatosAlumno) {
            SgcePublicoRegistrarFallo($Pdo, 'consulta_calificaciones', $RateKey, 8, 24, 15);
        } else {
            $Alumno = $DatosAlumno['Alumno'];
            SgcePublicoLimpiarFalloExacto($Pdo, 'consulta_calificaciones', $RateKey);
            RegistrarBitacora($Pdo, ['Id' => null, 'Rol' => 'publico'], 'CONSULTA_PADRE_CALIFICACIONES', 'Alumnos', (int)$Alumno['Id'], 'CONSULTA PÚBLICA DE CALIFICACIONES');

            $ConsultaToken = SgcePublicoCrearTokenConsulta('calificaciones', [
                'NombreAlumno' => $NombreAlumno,
                'ProgramaId' => $ProgramaId,
                'Grado' => $Grado,
                'Grupo' => $Grupo,
                'Turno' => $Turno,
            ]);
            header('Location: ConsultaCalificaciones.php?ConsultaToken=' . urlencode($ConsultaToken));
            exit;
        }
    }
}

function HCC($Texto) { return htmlspecialchars((string)$Texto, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= SgceLayoutHeadBase($NombreEscuelaConsulta . ' | Consulta de calificaciones', $Pdo, ['assets/css/consulta-publica-botones-metalicos.css']) ?>
</head>
<body class="ConsultaPublicaBody ConsultaCalificacionesBody">

<main class="ConsultaPublicaWrap">

    <section class="ConsultaHero ConsultaHeroCompact ConsultaHeroCalificaciones">
        <div class="ConsultaHeroMain">
            <div class="ConsultaHeroIcon"><span class="SgceColorIcon" aria-hidden="true">📈</span></div>
            <div class="ConsultaHeroText">
                <div class="ConsultaSchoolName"><?= HCC($NombreEscuelaConsulta) ?></div>
                <h1>Consulta de calificaciones</h1>
                <p>Consulta calificaciones por materia y parcial del ciclo activo. También puedes exportar la boleta en PDF, Excel o para imprimir.</p>
            </div>
        </div>
        <div class="ConsultaHeroActions">
            <a href="<?= HCC($UrlInicioProyecto) ?>" class="SgceBtnVolverInicio" title="Regresar al inicio" aria-label="Regresar al inicio" id="SgceConsultaBack"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Regresar al inicio</span></a>
        </div>
    </section>

    <?php if(!empty($AvisosPadres)): ?>
        <section class="ConsultaAvisosCard ConsultaPadresAvisosPanel mb-4">
            <div class="ConsultaPadresAvisosHeader">
                <div class="ConsultaPadresAvisosTitleBlock">
                    <div class="ConsultaPadresAvisosIcon"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i></div>
                    <div><span class="ConsultaPadresAvisosEyebrow">Comunicación escolar</span><h5>Avisos para padres</h5></div>
                </div>
                <span class="ConsultaPadresAvisosBadge"><?= count($AvisosPadres) === 1 ? '1 aviso' : count($AvisosPadres) . ' avisos' ?></span>
            </div>
            <div class="ConsultaPadresAvisosGrid">
                <?php foreach($AvisosPadres as $Aviso): ?>
                    <article class="ConsultaPadresAvisoItem">
                        <div class="ConsultaPadresAvisoItemIcon"><i class="fa-solid fa-bell" aria-hidden="true"></i></div>
                        <div class="ConsultaPadresAvisoItemBody">
                            <h6><?= HCC($Aviso['Titulo']) ?></h6>
                            <div class="ConsultaPadresAvisoFecha"><i class="fa-regular fa-clock" aria-hidden="true"></i><?= HCC(date('d/m/Y H:i', strtotime($Aviso['FechaCreacion']))) ?></div>
                            <p><?= nl2br(HCC($Aviso['Mensaje'])) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <div class="ConsultaFamiliasGrid ConsultaGrid ConsultaGridCalificaciones">
        <div>
            <div class="ConsultaCard">
                <h4 class="fw-bold mb-1"><span class="SgceColorIcon SgceTitleIcon" aria-hidden="true">🔎</span>Buscar alumno</h4>
                <p class="text-muted mb-4">Escribe el nombre completo y selecciona etapa académica, grupo y turno. No se muestran listas completas por privacidad.</p>

                <?php if($Error): ?>
                    <div class="alert alert-danger mb-4"><i class="fa-solid fa-circle-exclamation me-2" aria-hidden="true"></i><?= HCC($Error) ?></div>
                <?php endif; ?>

                <form method="POST" autocomplete="off" class="SgceConsultaCompactForm">
                    <?php echo CampoCsrf(); ?>
                    <?php echo SgcePublicoCampoHoneypot(); ?>
                    <div class="mb-3">
                        <label>Nombre completo del alumno</label>
                        <input type="text" name="NombreAlumno" class="form-control SoloLetrasMayus" placeholder="NOMBRE COMPLETO" value="<?= HCC($NombreAlumno) ?>" required>
                    </div>
                    <?php if($UsaProgramasPublico): ?>
                        <div class="mb-3">
                            <label>Programa educativo</label>
                            <select name="ProgramaId" class="form-select" data-sgce-select="neutral" data-sgce-search-placeholder="Buscar programa educativo..." aria-label="Seleccionar programa educativo" required>
                                <option value="">PROGRAMA EDUCATIVO</option>
                                <?php foreach($ProgramasDisponibles as $Prog): ?>
                                    <option value="<?= (int)$Prog['Id'] ?>" <?= $ProgramaId === (int)$Prog['Id'] ? 'selected' : '' ?>><?= HCC($Prog['Nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label><?= HCC($EtiquetaEtapaPublica) ?></label>
                            <select name="Grado" class="form-select" data-sgce-select="neutral" data-sgce-search-placeholder="Buscar año o etapa..." aria-label="Seleccionar año o etapa" required>
                                <option value=""><?= HCC(SgceNormalizarMayusculas($EtiquetaEtapaPublica)) ?></option>
                                <?php foreach($GradosDisponibles as $G): ?>
                                    <option value="<?= HCC($G['Grado']) ?>" <?= $Grado === $G['Grado'] ? 'selected' : '' ?>><?= HCC($G['Grado']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label>Grupo</label>
                            <select name="Grupo" class="form-select" data-sgce-select="neutral" data-sgce-search-placeholder="Buscar grupo..." aria-label="Seleccionar grupo" required>
                                <option value="">GRUPO</option>
                                <?php foreach($GruposDisponibles as $G): ?>
                                    <option value="<?= HCC($G['Grupo']) ?>" <?= $Grupo === $G['Grupo'] ? 'selected' : '' ?>><?= HCC($G['Grupo']) ?></option>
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
                    <button type="submit" id="BtnConsultaPublicaCalificacionesVerdeMetalico" class="BtnPrincipal BtnConsultaPublicaVerdeMetalico mt-4"><span class="SgceColorIcon" aria-hidden="true">⭐</span>CONSULTAR CALIFICACIONES</button>
                </form>

                <div class="AvisoPrivacidad mt-4"><i class="fa-solid fa-shield-halved me-2" aria-hidden="true"></i>Por seguridad, la consulta requiere coincidencia exacta; no muestra listas completas ni permite navegar alumnos.</div>
            </div>
        </div>

        <div>
            <div class="ResultadoCard ResultadoCalificacionesCard<?= $Resultado ? '' : ' ConsultaPublicResultEmpty' ?>"<?= $Resultado ? ' tabindex="0" role="region" aria-label="Resultados de la consulta"' : '' ?>>
                <?php if($Resultado): ?>
                    <?php
                    $PaginaMaterias = SgcePublicoPagina(count($Resultado['Filas']), SgcePublicoPaginaSolicitada('MateriaPagina'));
                    $FilasPagina = array_slice($Resultado['Filas'], $PaginaMaterias['Inicio'], $PaginaMaterias['Limite']);
                    $ParametrosPagina = ['ConsultaToken' => $ConsultaToken];
                    ?>
                    <?php $PromedioTexto = $Resultado['PromedioGeneral'] !== null ? number_format((float)$Resultado['PromedioGeneral'], 2) : '-'; ?>
                    <div class="EstadoBox <?= $Resultado['PromedioGeneral'] !== null ? 'success' : 'secondary' ?> mb-4">
                        <div class="EstadoIcon"><span class="SgceColorIcon" aria-hidden="true">📊</span></div>
                        <h3 class="fw-bold mb-2">PROMEDIO GENERAL: <?= HCC($PromedioTexto) ?></h3>
                        <p class="mb-0">Calificaciones capturadas del ciclo activo <?= HCC($Resultado['Ciclo']['Nombre'] ?? 'sin ciclo activo') ?>.</p>
                    </div>

                    <div class="mb-4">
                        <h5 class="fw-bold mb-2"><i class="fa-solid fa-user-graduate text-danger me-2" aria-hidden="true"></i><?= HCC($Resultado['Alumno']) ?></h5>
                        <div class="text-muted fw-semibold"><?= !empty($Resultado['Programa']) ? HCC($Resultado['Programa']) . ' · ' : '' ?><?= HCC($Resultado['Grado']) ?> "<?= HCC($Resultado['Grupo']) ?>" · <?= HCC($Resultado['Turno']) ?> · <?= HCC($Resultado['Ciclo']['Nombre'] ?? 'SIN CICLO ACTIVO') ?></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= HCC($PromedioTexto) ?></div><div class="Texto">PROMEDIO</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)$Resultado['Materias'] ?></div><div class="Texto">MATERIAS</div></div></div>
                        <div class="col-6 col-md-4"><div class="MetricCard"><div class="Numero"><?= (int)$Resultado['Capturadas'] ?></div><div class="Texto">CALIFICACIONES</div></div></div>
                    </div>

                    <?php
                    $RutaExportacion = 'ExportarBoletaPublica.php';
                    require dirname(__DIR__) . '/views/public/partials/exportar-consulta.php';
                    ?>

                    <div class="ConsultaDetalleTable mt-4" id="calificaciones">
                        <div class="ConsultaDetalleHeader"><h4><i class="fa-solid fa-table-list" aria-hidden="true"></i>Calificaciones por materia</h4><span><?= count($Resultado['Filas']) ?> materias</span></div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 ConsultaCalificacionesTable">
                                <thead>
                                    <tr>
                                        <th>Materia</th>
                                        <?php foreach($Resultado['Periodos'] as $P): ?><th class="text-center"><?= HCC($P['Nombre']) ?></th><?php endforeach; ?>
                                        <th class="text-center">Promedio</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($FilasPagina as $Fila): ?>
                                        <tr>
                                            <td><strong><?= HCC($Fila['MateriaNombre']) ?></strong><br><small class="text-muted"><?= HCC($Fila['Maestro']) ?></small></td>
                                            <?php foreach($Resultado['Periodos'] as $P): ?>
                                                <td class="text-center"><span class="ExpedienteGradeBadge"><?= HCC(SgcePublicoFormatoCalificacion($Fila['Valores'][(int)$P['Id']] ?? null)) ?></span></td>
                                            <?php endforeach; ?>
                                            <td class="text-center"><span class="ExpedienteGradeBadge PromedioBadge"><?= HCC(SgcePublicoFormatoCalificacion($Fila['PromedioMateria'])) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if(empty($Resultado['Filas'])): ?>
                                        <tr><td colspan="<?= 2 + count($Resultado['Periodos']) ?>"><div class="ExpedienteEmptyState"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Sin materias o calificaciones capturadas en el ciclo activo.</span></div></td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php
                        $CampoPagina = 'MateriaPagina';
                        $IdTabla = 'calificaciones';
                        $EtiquetaPaginador = 'Paginación de materias';
                        $Pagina = $PaginaMaterias;
                        require dirname(__DIR__) . '/views/public/partials/paginador-consulta.php';
                        ?>
                    </div>
                <?php else: ?>
                    <div class="text-center ConsultaPublicEmptyState">
                        <div class="EstadoIcon mb-3"><span class="SgceColorIcon" aria-hidden="true">📈</span></div>
                        <h3 class="fw-bold">Resultado de la consulta</h3>
                        <p class="text-muted mb-0">Aquí aparecerán las calificaciones del alumno consultado.</p>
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
