<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/CalificacionService.php';
require_once dirname(__DIR__) . '/includes/SGCE_CapturaExcel.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession || !SgcePuedeCapturarCalificaciones($UserSession)) { header('Location: index.php'); exit; }

$AsignacionId = (int)($_GET['AsignacionId'] ?? ($_POST['AsignacionId'] ?? 0));
$ConfigCalificacion = SgceCalificacionConfig($Pdo);
$TextoRangoCalificacion = SgceCalificacionTextoRango($Pdo);

$InfoClase = SgceCalificarObtenerAsignacionDocente($Pdo, $AsignacionId, (int)$UserSession['Id']);
if (!$InfoClase) { SgceSalirConError('Acceso denegado o grupo no encontrado en el ciclo activo.', 404); }

$CicloClaseId = (int)$InfoClase['CicloId'];
$OfertaClaseId = (int)($InfoClase['OfertaId'] ?? 0);
$PeriodoId = SgcePeriodoActualId($Pdo, $_GET['PeriodoId'] ?? ($_POST['PeriodoId'] ?? 0), $OfertaClaseId);
$PeriodosDisponibles = SgcePeriodosDisponibles($Pdo, $OfertaClaseId);
$PeriodoInfoCalificar = SgcePeriodoInfo($Pdo, $PeriodoId, $OfertaClaseId);
if (!$PeriodoInfoCalificar || (int)$PeriodoInfoCalificar['CicloId'] !== $CicloClaseId) { SgceSalirConError('El periodo seleccionado no pertenece al ciclo activo de esta asignación.', 400); }
$CalendarioCalificaciones = SgceCalificacionesCalendarioConfiguracion($Pdo);
$PermisoCalificaciones = SgceCalificacionesPermisoDeConfiguracion($CalendarioCalificaciones, $CicloClaseId, $OfertaClaseId, $PeriodoId);
$EstadosPeriodosCalificar = [];
foreach ($PeriodosDisponibles as $PeriodoDisponible) {
    $PermisoPeriodo = SgceCalificacionesPermisoDeConfiguracion($CalendarioCalificaciones, (int)$PeriodoDisponible['CicloId'], (int)$PeriodoDisponible['OfertaId'], (int)$PeriodoDisponible['Id']);
    $EstadosPeriodosCalificar[(int)$PeriodoDisponible['Id']] = (string)$PermisoPeriodo['InfoVentana']['Etiqueta'];
}

$GrupoExcel = (int)$InfoClase['GrupoId'];
$ContextoExcel = [(int)$UserSession['Id'], $AsignacionId, $CicloClaseId, $GrupoExcel, (int)$InfoClase['MaestroId'], $PeriodoId];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['GuardarNotes'])) {
    RequerirCsrfPost();
    $UrlError = 'Calificar.php?' . http_build_query(['AsignacionId' => $AsignacionId, 'PeriodoId' => $PeriodoId, 'Error' => 1]);
    $Notas = $_POST['Notas'] ?? [];
    try {
        if (!is_array($Notas) || ($_POST['FinCaptura'] ?? '') !== '1') {
            throw new InvalidArgumentException('La captura llegó incompleta. Recarga la página antes de volver a guardar.');
        }
        $Pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $Pdo->beginTransaction();
        SgceCalificacionesExigirCaptura($Pdo, $PeriodoId, $CicloClaseId, true);
        SgceCapturaBloquearAsignacion($Pdo, $InfoClase);
        $Padron = SgceCapturaExcelPadron(SgceCalificarAlumnosConCalificacion($Pdo, $AsignacionId, $PeriodoId, $GrupoExcel, $CicloClaseId), [], true);
        SgceCapturaExigirHuellaWeb($_POST['HuellaCaptura'] ?? null, $ContextoExcel, $Padron);
        $NotasBase = array_column($Padron, 3, 0);
        if (array_diff_key($NotasBase, $Notas) || array_diff_key($Notas, $NotasBase)) {
            throw new InvalidArgumentException('La captura no coincide con el padrón actual.');
        }
        $Cambios = [];
        foreach ($Notas as $AlumnoId => $Nota) {
            if (!is_string($Nota)) { throw new InvalidArgumentException('El formulario contiene una calificación inválida.'); }
            if ($Nota !== $NotasBase[$AlumnoId]) { $Cambios[$AlumnoId] = $Nota; }
        }
        if ($Cambios) {
            SgceCalificarGuardarCalificaciones($Pdo, $AsignacionId, $PeriodoId, $GrupoExcel, $CicloClaseId, $Cambios);
        }
        $Pdo->commit();
        RegistrarBitacora($Pdo, $UserSession, 'GUARDAR_CALIFICACIONES', 'Calificaciones', $AsignacionId, 'CALIFICACIONES ACTUALIZADAS EN PERIODO ID ' . $PeriodoId);
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        if ($E instanceof RuntimeException && !($E instanceof PDOException) || $E instanceof InvalidArgumentException) {
            $_SESSION['MensajeCalificar'] = $E->getMessage();
        } else {
            SgceRegistrarErrorTecnico('GUARDAR_CALIFICACIONES', $E);
            $_SESSION['MensajeCalificar'] = 'No se pudo guardar la captura. Revisa los datos e intenta de nuevo.';
        }
        if (SgceCapturaIdEnvioWeb() !== null) {
            $Mensaje = $_SESSION['MensajeCalificar'];
            unset($_SESSION['MensajeCalificar']);
            SgceCapturaRespuestaWeb(['estado' => 'error', 'mensaje' => $Mensaje], 409);
        }
        header('Location: ' . $UrlError); exit;
    }
    SgceCapturaConfirmadaWeb($ContextoExcel, 'Calificar.php?' . http_build_query(['AsignacionId' => $AsignacionId, 'PeriodoId' => $PeriodoId, 'Success' => 1]));
}

$Alumnos = SgceCalificarAlumnosConCalificacion($Pdo, $AsignacionId, $PeriodoId, $GrupoExcel, $CicloClaseId);
$HuellaCaptura = SgceCapturaHuellaWeb($ContextoExcel, SgceCapturaExcelPadron($Alumnos, [], true));
$ExitoCaptura = SgceCapturaVerificarWeb($ContextoExcel, $HuellaCaptura);
$EsCalificarExcel = true;
$PermitidaExcel = $PermisoCalificaciones['Permitida'];
$UrlExcel = 'Calificar.php?' . http_build_query(['AsignacionId'=>$AsignacionId, 'PeriodoId'=>$PeriodoId]);
$CapturaExcel = SgceCapturaExcelProcesar($Pdo, $UserSession, $InfoClase, $PeriodoId,
    implode(' · ', [$InfoClase['Grado'], $InfoClase['Grupo'], $InfoClase['Turno'], $InfoClase['MateriaNombre'], $PeriodoInfoCalificar['Nombre']]),
    $UrlExcel, $PermitidaExcel,
    static fn() => SgceCapturaExcelPadron(SgceCalificarAlumnosConCalificacion($Pdo, $AsignacionId, $PeriodoId, $GrupoExcel, $CicloClaseId), [], true),
    static fn(array $Cambios) => SgceCalificarGuardarCalificaciones($Pdo, $AsignacionId, $PeriodoId, $GrupoExcel, $CicloClaseId, $Cambios));

$ResumenCalificar = SgceCalificarResumen($Alumnos);
$TotalAlumnos = $ResumenCalificar['TotalAlumnos'];
$Calificados = $ResumenCalificar['Calificados'];
$PromedioGrupo = $ResumenCalificar['PromedioGrupo'];
$MensajeCalificar = trim((string)($_SESSION['MensajeCalificar'] ?? ''));
unset($_SESSION['MensajeCalificar']);

require dirname(__DIR__) . '/views/calificaciones/CalificarGrupo.php';
