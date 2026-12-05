<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/ConductaService.php';
require_once dirname(__DIR__) . '/services/AsistenciaService.php';
require_once dirname(__DIR__) . '/includes/SGCE_CapturaExcel.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession || !SgceTienePermiso($UserSession, 'asistencia')) { header('Location: index.php'); exit; }

$Hoy = date('Y-m-d');
$PuedeHistorico = SgcePuedeCorregirAsistenciaHistorica($UserSession);
$FechaConsulta = trim((string)($_GET['Fecha'] ?? ($_POST['Fecha'] ?? $Hoy)));
if (!SgceFechaYmdValida($FechaConsulta)) { $FechaConsulta = $Hoy; }
if (!$PuedeHistorico && $FechaConsulta !== $Hoy) { $FechaConsulta = $Hoy; }
if ($FechaConsulta > $Hoy) { $FechaConsulta = $Hoy; }

$AsignacionId = (int)($_GET['id'] ?? ($_GET['AsignacionId'] ?? ($_POST['asignacion_id'] ?? 0)));
if ($AsignacionId <= 0) { SgceSalirConError('Asignación inválida.', 400); }

$InfoClase = SgceAsistenciaObtenerAsignacionActiva($Pdo, $AsignacionId);
if (!$InfoClase) {
    $AsignacionContexto = SgceAsistenciaObtenerAsignacionContexto($Pdo, $AsignacionId);
    if ($AsignacionContexto) {
        $CicloNombreError = trim((string)($AsignacionContexto['CicloNombre'] ?? ''));
        $EstadoCicloError = (int)($AsignacionContexto['CicloActivo'] ?? 0) === 1 ? 'activo' : 'no activo';
        $EstadoAsignacionError = (int)($AsignacionContexto['AsignacionActiva'] ?? 0) === 1 ? 'activa' : 'inactiva';
        SgceSalirConError('No se puede tomar asistencia con esta asignación. Pertenece al ciclo ' . ($CicloNombreError !== '' ? $CicloNombreError : 'registrado') . ', el ciclo está ' . $EstadoCicloError . ' y la asignación está ' . $EstadoAsignacionError . '. Activa el ciclo correcto o revisa la migración antes de capturar asistencia.', 400);
    }
    SgceSalirConError('Asignación no encontrada. Revisa que exista, que esté activa y que pertenezca al ciclo escolar activo.', 404);
}

$CicloClaseId = (int)$InfoClase['CicloId'];
if (!empty($InfoClase['FechaInicio']) && !empty($InfoClase['FechaFin']) && ($FechaConsulta < $InfoClase['FechaInicio'] || $FechaConsulta > $InfoClase['FechaFin'])) {
    $FechaInicioFormato = !empty($InfoClase['FechaInicio'])
        ? date('d/m/Y', strtotime($InfoClase['FechaInicio'])) : 'sin definir';
    $FechaFinFormato = !empty($InfoClase['FechaFin'])
        ? date('d/m/Y', strtotime($InfoClase['FechaFin'])) : 'sin definir';
    SgceSalirConError(
        'La fecha ' . date('d/m/Y', strtotime($FechaConsulta)) .
        ' está fuera del ciclo escolar activo (' .
        $FechaInicioFormato . ' al ' . $FechaFinFormato . '). ' .
        'Si necesitas registrar fuera de esas fechas, pide al administrador ' .
        'que ajuste las fechas del ciclo en Configuración.',
        400
    );
}

if (SgceTieneRol($UserSession, ['maestro']) && (int)$UserSession['Id'] !== (int)$InfoClase['MaestroId']) { SgceSalirConError('Acceso denegado.', 403); }

$GrupoExcel = (int)$InfoClase['GrupoId'];
$ContextoExcel = [(int)$UserSession['Id'], $AsignacionId, $CicloClaseId, $GrupoExcel, (int)$InfoClase['MaestroId'], $FechaConsulta];
$ErrorPase = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar'])) {
    RequerirCsrfPost();
    $ConductaPost = $_POST['conducta'] ?? [];
    try {
        if (!is_array($_POST['estado'] ?? null) || !is_array($ConductaPost) || ($_POST['FinCaptura'] ?? '') !== '1') {
            throw new InvalidArgumentException('La captura llegó incompleta. Recarga la página antes de volver a guardar.');
        }
        $Pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $Pdo->beginTransaction();
        SgceCapturaBloquearAsignacion($Pdo, $InfoClase, $FechaConsulta);
        $Alumnos = SgceAsistenciaObtenerAlumnos($Pdo, $GrupoExcel, $CicloClaseId);
        $EstadosRegistrados = SgceAsistenciaEstadosRegistrados($Pdo, $CicloClaseId, $AsignacionId, $FechaConsulta);
        $ConductaPaseLista = SgceConductaPaseListaPorFecha($Pdo, $CicloClaseId, $AsignacionId, $FechaConsulta);
        $Padron = SgceCapturaExcelPadron($Alumnos, $EstadosRegistrados, false);
        SgceCapturaExigirHuellaWeb($_POST['HuellaCaptura'] ?? null, $ContextoExcel, $Padron, $ConductaPaseLista);
        if (SgceConductaPaseListaMotivoFaltante($Alumnos, $ConductaPost)) {
            throw new InvalidArgumentException('Para registrar conducta debes capturar el motivo corto del reporte.');
        }
        $YaSeRegistro = $EstadosRegistrados !== [];
        SgceAsistenciaGuardarPase($Pdo, $CicloClaseId, $AsignacionId, $FechaConsulta, $Alumnos, $_POST['estado']);
        if ($ConductaPost) {
            SgceConductaGuardarDesdePaseLista($Pdo, $CicloClaseId, $InfoClase, $FechaConsulta, $Alumnos, $ConductaPost, $UserSession);
        }
        $Pdo->commit();
        RegistrarBitacora($Pdo, $UserSession, $YaSeRegistro ? 'EDITAR_ASISTENCIA' : 'REGISTRAR_ASISTENCIA', 'Asistencias', $AsignacionId, ($YaSeRegistro ? 'PASE DE LISTA ACTUALIZADO: ' : 'PASE DE LISTA REGISTRADO: ') . $FechaConsulta);
        SgceCapturaConfirmadaWeb($ContextoExcel, 'Asistencia.php?' . http_build_query(['id' => $AsignacionId, 'Fecha' => $FechaConsulta, 'Success' => 1, 'Tipo' => $YaSeRegistro ? 'actualizada' : 'registrada']));
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        if ($E instanceof RuntimeException && !($E instanceof PDOException) || $E instanceof InvalidArgumentException) {
            $ErrorPase = $E->getMessage();
        } else {
            SgceRegistrarErrorTecnico('GUARDAR_ASISTENCIA', $E);
            $ErrorPase = 'No se pudo guardar el pase de lista. Revisa los datos e intenta de nuevo.';
        }
        if (SgceCapturaIdEnvioWeb() !== null) {
            SgceCapturaRespuestaWeb(['estado' => 'error', 'mensaje' => $ErrorPase], 409);
        }
        http_response_code(409);
    }
}

$Alumnos = SgceAsistenciaObtenerAlumnos($Pdo, $GrupoExcel, $CicloClaseId);
$ConductaPaseLista = SgceConductaPaseListaPorFecha($Pdo, $CicloClaseId, $AsignacionId, $FechaConsulta);
$EstadosRegistrados = SgceAsistenciaEstadosRegistrados($Pdo, $CicloClaseId, $AsignacionId, $FechaConsulta);
$YaSeRegistro = $EstadosRegistrados !== [];
$HuellaCaptura = SgceCapturaHuellaWeb($ContextoExcel, SgceCapturaExcelPadron($Alumnos, $EstadosRegistrados, false), $ConductaPaseLista);
$ExitoCaptura = SgceCapturaVerificarWeb($ContextoExcel, $HuellaCaptura);
$EstadosBorrador = [];
$ReportesBorrador = [];
if ($ErrorPase !== '') {
    $IdsModificados = $_POST['CambiosAsistencia'] ?? '';
    $IdsModificados = is_string($IdsModificados) ? json_decode($IdsModificados, true, 4) : null;
    $IdsModificados = is_array($IdsModificados) ? array_filter($IdsModificados, 'is_int') : [];
    $IdsModificados = array_fill_keys($IdsModificados, true);
    foreach ($Alumnos as $Alumno) {
        $AlumnoId = (int)$Alumno['Id'];
        $Estado = $_POST['estado'][$AlumnoId] ?? null;
        if (isset($IdsModificados[$AlumnoId]) && in_array($Estado, SgceAsistenciaEstadosPermitidos(), true)) {
            $EstadosBorrador[$AlumnoId] = $Estado;
        }
        $Reporte = $ConductaPost[$AlumnoId] ?? null;
        if (!is_array($Reporte) || !in_array($Reporte['registrar'] ?? null, ['0', '1'], true)) { continue; }

        $Reporte = array_filter($Reporte, 'is_string');
        $Actual = $ConductaPaseLista[$AlumnoId] ?? null;
        $HuellaAnterior = $Reporte['huella'] ?? '';
        $EsEditable = in_array($Actual['Estado'] ?? 'PENDIENTE', ['PENDIENTE', 'CANCELADO'], true);
        $HuellaCoincide = is_string($HuellaAnterior) && hash_equals(hash('sha256', serialize($Actual)), $HuellaAnterior);
        $ReportesBorrador[$AlumnoId] = [
            'Aplicable' => $EsEditable && $HuellaCoincide,
            'Registrar' => $Reporte['registrar'],
            'Tipo' => SgceConductaTipoSeguroDefault($Reporte['tipo'] ?? ''),
            'Severidad' => SgceConductaSeveridadSeguroDefault($Reporte['severidad'] ?? ''),
            'Categoria' => SgceConductaLimpiarTexto($Reporte['categoria'] ?? '', 80),
            'MotivoCorto' => SgceConductaLimpiarTexto($Reporte['motivo'] ?? '', 180),
            'Detalle' => SgceConductaLimpiarTexto($Reporte['detalle'] ?? '', 1200),
            'AccionTomada' => SgceConductaLimpiarTexto($Reporte['accion'] ?? '', 800),
            'VisiblePadre' => ($Reporte['visible_padre'] ?? '') === '1',
        ];
    }
}

$EsCalificarExcel = false;
$PermitidaExcel = true;
$UrlExcel = 'Asistencia.php?' . http_build_query(['id'=>$AsignacionId, 'Fecha'=>$FechaConsulta]);
$CapturaExcel = SgceCapturaExcelProcesar($Pdo, $UserSession, $InfoClase, $FechaConsulta,
    implode(' · ', [$InfoClase['Grado'], $InfoClase['Grupo'], $InfoClase['Turno'], $InfoClase['MateriaNombre'], $FechaConsulta]),
    $UrlExcel, $PermitidaExcel,
    static fn() => SgceCapturaExcelPadron(SgceAsistenciaObtenerAlumnos($Pdo, $GrupoExcel, $CicloClaseId),
        SgceAsistenciaEstadosRegistrados($Pdo, $CicloClaseId, $AsignacionId, $FechaConsulta), false),
    static function (array $Cambios) use ($Pdo, $GrupoExcel, $CicloClaseId, $AsignacionId, $FechaConsulta): void {
        $Filas = array_filter(SgceAsistenciaObtenerAlumnos($Pdo, $GrupoExcel, $CicloClaseId),
            static fn(array $Alumno): bool => isset($Cambios[(int)$Alumno['Id']]));
        SgceAsistenciaGuardarPase($Pdo, $CicloClaseId, $AsignacionId, $FechaConsulta, $Filas, $Cambios);
    });

$ResumenAsistencia = SgceAsistenciaResumenAlumnos($Alumnos, $EstadosBorrador + $EstadosRegistrados);
$Mensaje = '';
if ($ErrorPase === '' && $ExitoCaptura) { $Mensaje = SgceComponenteAlerta(SgceAsistenciaMensajeResultado(strtolower(trim((string)($_GET['Tipo'] ?? '')))), 'success', 'fa-circle-check'); }
if (isset($_GET['ErrorConducta'])) { $Mensaje = SgceComponenteAlerta('Para registrar conducta debes capturar el motivo corto del reporte. Si no hubo incidencia, deja desmarcada la casilla.', 'danger', 'fa-circle-xmark'); }
if ($ErrorPase !== '') {
    $Mensaje = SgceComponenteAlerta($ErrorPase, 'danger', 'fa-circle-xmark');
    if ($EstadosBorrador || $ReportesBorrador) {
        $Mensaje .= SgceComponenteAlerta('Se recuperaron los cambios para revisión. Compara con los datos guardados antes de volver a enviar el pase.', 'info', 'fa-circle-info');
    }
} elseif (isset($_GET['Error'])) {
    $Mensaje = SgceComponenteAlerta((string)($_SESSION['MensajeAsistencia'] ?? 'Error al guardar la asistencia. Recarga la página e intenta nuevamente.'), 'danger', 'fa-circle-xmark');
    unset($_SESSION['MensajeAsistencia']);
}

require dirname(__DIR__) . '/views/asistencia/PaseLista.php';
