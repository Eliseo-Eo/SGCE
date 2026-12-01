<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession || $UserSession['Rol'] !== 'maestro') { header('Location: index.php'); exit; }
RequerirCsrfPost();

function HPlan($Texto) { return htmlspecialchars((string)$Texto, ENT_QUOTES, 'UTF-8'); }
function PlaneacionEstadoClase($Estado) {
    return match ($Estado) {
        'APROBADA' => 'EstadoAprobada',
        'DEVUELTA' => 'EstadoDevuelta',
        'SUBIDA' => 'EstadoSubida',
        default => 'EstadoPendiente',
    };
}

$MaestroId = (int)$UserSession['Id'];
$CicloActivo = SgceCicloActivo($Pdo);
$CicloId = (int)($CicloActivo['Id'] ?? 0);
$CantidadPlaneaciones = SgceCantidadPlaneaciones($Pdo);
$OfertaActivaPlaneacion = SgceOfertaActiva($Pdo);
$OfertaIdPlaneacion = (int)($OfertaActivaPlaneacion['Id'] ?? 0);
$ConfigAcademicaPlaneacion = SgceConfiguracionAcademicaPorOferta($Pdo, $OfertaIdPlaneacion);
$TipoPlaneacionActiva = SgceTipoPlaneacionValido((string)($ConfigAcademicaPlaneacion['TipoPlaneacion'] ?? 'CICLO'));
$PeriodosPlaneacion = [];
if ($CicloId > 0 && $OfertaIdPlaneacion > 0) {
    $StmtPeriodosPlaneacion = $Pdo->prepare('SELECT Id, Orden FROM PeriodosEvaluacion WHERE CicloId = ? AND OfertaId = ? AND Activo = 1 ORDER BY Orden ASC');
    $StmtPeriodosPlaneacion->execute([$CicloId, $OfertaIdPlaneacion]);
    foreach ($StmtPeriodosPlaneacion->fetchAll() as $PeriodoPlaneacion) { $PeriodosPlaneacion[(int)$PeriodoPlaneacion['Orden']] = (int)$PeriodoPlaneacion['Id']; }
}
$MateriasDocente = SgceMateriasDocente($Pdo, $MaestroId);
$MateriasPermitidas = [];
foreach ($MateriasDocente as $Mdoc) {
    $MateriasPermitidas[(int)($Mdoc['ProgramaId'] ?? 0) . '|' . (string)$Mdoc['MateriaNombre']] = $Mdoc;
}
$MateriaSeleccionada = SgceNormalizarMateriaPlaneacion($_GET['Materia'] ?? '');
$ProgramaSeleccionado = (int)($_GET['ProgramaId'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['SubirPlaneacion'])) {
    $RutaDestinoNueva = null;
    $TransaccionAbierta = false;
    $LlaveCargaPlaneacion = null;
    try {
        if ($CicloId <= 0) { throw new Exception('No hay ciclo escolar activo.'); }
        if ($OfertaIdPlaneacion <= 0) { throw new Exception('No hay oferta educativa activa.'); }
        $Materia = SgceNormalizarMateriaPlaneacion($_POST['MateriaNombre'] ?? '');
        $ProgramaIdPlaneacion = (int)($_POST['ProgramaId'] ?? 0);
        $Numero = (int)($_POST['Numero'] ?? 0);
        $Titulo = trim(preg_replace('/\s+/u', ' ', (string)($_POST['Titulo'] ?? '')));
        $LlaveMateriaPrograma = $ProgramaIdPlaneacion . '|' . $Materia;
        if (!isset($MateriasPermitidas[$LlaveMateriaPrograma])) { throw new Exception('La materia y programa seleccionados no están asignados a tu usuario.'); }
        if ($Numero < 1 || $Numero > $CantidadPlaneaciones) { throw new Exception('Número de planeación inválido.'); }
        if ((function_exists('mb_strlen') ? mb_strlen($Titulo, 'UTF-8') : strlen($Titulo)) > 180) { throw new Exception('El título no debe superar 180 caracteres.'); }

        $ValidacionArchivo = SgceValidarArchivoPlaneacion($_FILES['ArchivoPlaneacion'] ?? []);
        if ($ValidacionArchivo !== true) { throw new Exception($ValidacionArchivo); }
        $Archivo = $_FILES['ArchivoPlaneacion'];
        $NombreOriginal = (string)$Archivo['name'];
        $Ext = strtolower(pathinfo($NombreOriginal, PATHINFO_EXTENSION));

        // Serializa por entrega lógica antes de abrir la transacción. Esto cubre
        // también dos primeras cargas V1 simultáneas, donde todavía no hay fila
        // que SELECT ... FOR UPDATE pueda bloquear.
        $LlaveCargaPlaneacion = SgcePlaneacionAdquirirLock($Pdo, $CicloId, $OfertaIdPlaneacion, $ProgramaIdPlaneacion, $MaestroId, $Materia, $Numero);

        $Pdo->beginTransaction();
        $TransaccionAbierta = true;

        // La ventana se bloquea durante la decisión de subida para impedir que
        // coordinación la elimine/cambie a mitad de una carga ya validada.
        $StmtVentana = $Pdo->prepare('SELECT Id, CicloId, OfertaId, Numero, FechaApertura, FechaCierre, ConfiguradoPor, FechaActualizacion FROM PlaneacionesVentanas WHERE CicloId = ? AND OfertaId = ? AND Numero = ? LIMIT 1 FOR UPDATE');
        $StmtVentana->execute([$CicloId, $OfertaIdPlaneacion, $Numero]);
        $VentanaNumero = $StmtVentana->fetch(PDO::FETCH_ASSOC) ?: null;

        $StmtAnterior = $Pdo->prepare('SELECT Id, ArchivoGuardado, VersionArchivo, Estado, Titulo, ArchivoOriginal, MimeType, TamanoBytes, NotaRevision, RevisadoPor, FechaRevision, FechaActualizacion FROM Planeaciones WHERE CicloId = ? AND OfertaId = ? AND ProgramaId = ? AND MaestroId = ? AND MateriaNombre = ? AND Numero = ? LIMIT 1 FOR UPDATE');
        $StmtAnterior->execute([$CicloId, $OfertaIdPlaneacion, $ProgramaIdPlaneacion, $MaestroId, $Materia, $Numero]);
        $RegistroAnterior = $StmtAnterior->fetch(PDO::FETCH_ASSOC) ?: null;

        $PermisoSubida = SgcePlaneacionPermisoSubida($Pdo, $CicloId, $OfertaIdPlaneacion, $Numero, $RegistroAnterior, $VentanaNumero);
        if (empty($PermisoSubida['Permitida'])) { throw new Exception((string)$PermisoSubida['Mensaje']); }

        if ($RegistroAnterior) {
            SgcePlaneacionSincronizarVersionActual($Pdo, (int)$RegistroAnterior['Id'], (int)($RegistroAnterior['VersionArchivo'] ?? 1));
        }
        $VersionArchivo = $RegistroAnterior ? ((int)($RegistroAnterior['VersionArchivo'] ?? 1) + 1) : 1;
        $PeriodoIdPlaneacion = ($TipoPlaneacionActiva === 'PERIODO' && isset($PeriodosPlaneacion[$Numero])) ? (int)$PeriodosPlaneacion[$Numero] : 0;

        $BaseDir = SgceCarpetaPlaneaciones();
        $SubDir = $BaseDir . '/M' . $MaestroId . '_' . SgceNombreArchivoSeguro($UserSession['Username']) . '/C' . $CicloId . '/P' . $ProgramaIdPlaneacion . '/' . SgceNombreArchivoSeguro($Materia) . '/N' . $Numero;
        if (!is_dir($SubDir) && !@mkdir($SubDir, 0775, true) && !is_dir($SubDir)) { throw new Exception('No se pudo crear la carpeta de planeaciones.'); }
        if (!is_writable($SubDir)) { throw new Exception('La carpeta de planeaciones no tiene permisos de escritura.'); }

        $NombreGuardado = SgceNombrePlaneacionInterno($CicloActivo['Nombre'] ?? 'CICLO', $UserSession['NombreCompleto'] ?? $UserSession['Username'], $Materia, $Numero, $Ext, $VersionArchivo);
        $RutaDestino = $SubDir . '/' . $NombreGuardado;
        $RutaDestinoNueva = $RutaDestino;
        if (!move_uploaded_file($Archivo['tmp_name'], $RutaDestino)) { throw new Exception('No se pudo guardar el archivo de planeación.'); }
        @chmod($RutaDestino, 0640);
        $RutaGuardada = SgceRutaPlaneacionRelativa($RutaDestino);

        $Mime = '';
        if (function_exists('finfo_open')) {
            $Finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($Finfo) {
                $Mime = (string)finfo_file($Finfo, $RutaDestino);
                finfo_close($Finfo);
            }
        }
        $TamanoBytes = (int)filesize($RutaDestino);

        if ($RegistroAnterior) {
            $Stmt = $Pdo->prepare("UPDATE Planeaciones SET OfertaId = ?, ProgramaId = ?, PeriodoId = NULLIF(?,0), TipoPlaneacion = ?, VersionArchivo = ?, Titulo = ?, ArchivoOriginal = ?, ArchivoGuardado = ?, MimeType = ?, TamanoBytes = ?, Estado = 'SUBIDA', NotaRevision = NULL, RevisadoPor = NULL, FechaRevision = NULL, FechaActualizacion = CURRENT_TIMESTAMP WHERE Id = ?");
            $Stmt->execute([$OfertaIdPlaneacion, $ProgramaIdPlaneacion, $PeriodoIdPlaneacion, $TipoPlaneacionActiva, $VersionArchivo, $Titulo !== '' ? $Titulo : null, $NombreOriginal, $RutaGuardada, $Mime, $TamanoBytes, (int)$RegistroAnterior['Id']]);
            $PlaneacionId = (int)$RegistroAnterior['Id'];
        } else {
            $Stmt = $Pdo->prepare("INSERT INTO Planeaciones (CicloId, OfertaId, ProgramaId, PeriodoId, TipoPlaneacion, MaestroId, MateriaNombre, Numero, VersionArchivo, Titulo, ArchivoOriginal, ArchivoGuardado, MimeType, TamanoBytes, Estado, NotaRevision, RevisadoPor, FechaRevision) VALUES (?, ?, ?, NULLIF(?,0), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'SUBIDA', NULL, NULL, NULL)");
            $Stmt->execute([$CicloId, $OfertaIdPlaneacion, $ProgramaIdPlaneacion, $PeriodoIdPlaneacion, $TipoPlaneacionActiva, $MaestroId, $Materia, $Numero, $VersionArchivo, $Titulo !== '' ? $Titulo : null, $NombreOriginal, $RutaGuardada, $Mime, $TamanoBytes]);
            $PlaneacionId = (int)$Pdo->lastInsertId();
        }

        $StmtVersion = $Pdo->prepare("INSERT INTO PlaneacionesVersiones (PlaneacionId, VersionArchivo, Titulo, ArchivoOriginal, ArchivoGuardado, MimeType, TamanoBytes, Estado, NotaRevision, RevisadoPor, FechaRevision, FechaSubida) VALUES (?, ?, ?, ?, ?, ?, ?, 'SUBIDA', NULL, NULL, NULL, NOW())");
        $StmtVersion->execute([$PlaneacionId, $VersionArchivo, $Titulo !== '' ? $Titulo : null, $NombreOriginal, $RutaGuardada, $Mime, $TamanoBytes]);

        $Pdo->commit();
        $TransaccionAbierta = false;
        SgcePlaneacionLiberarLock($Pdo, $LlaveCargaPlaneacion);
        $LlaveCargaPlaneacion = null;
        $RutaDestinoNueva = null;
        RegistrarBitacora($Pdo, $UserSession, $RegistroAnterior ? 'NUEVA_VERSION_PLANEACION' : 'SUBIR_PLANEACION', 'Planeaciones', $PlaneacionId, 'PLANEACIÓN ' . $Numero . ' - ' . $Materia . ' - VERSIÓN ' . $VersionArchivo . ' - ' . ($PermisoSubida['Modo'] ?? 'VENTANA'));
        $_SESSION['MensajePlaneacion'] = $RegistroAnterior ? 'Nueva versión guardada correctamente. El historial anterior se conserva.' : 'Planeación enviada correctamente.';
        $_SESSION['MensajePlaneacionTipo'] = 'success';
        header('Location: Planeaciones.php?Materia=' . urlencode($Materia));
        exit;
    } catch (Throwable $E) {
        if ($TransaccionAbierta && $Pdo->inTransaction()) { $Pdo->rollBack(); }
        SgcePlaneacionLiberarLock($Pdo, $LlaveCargaPlaneacion);
        $LlaveCargaPlaneacion = null;
        if (!empty($RutaDestinoNueva) && is_string($RutaDestinoNueva) && is_file($RutaDestinoNueva)) { @unlink($RutaDestinoNueva); }
        $_SESSION['MensajePlaneacion'] = $E->getMessage();
        $_SESSION['MensajePlaneacionTipo'] = 'danger';
        header('Location: Planeaciones.php');
        exit;
    }
}

$Planeaciones = [];
if ($CicloId > 0) {
    $Stmt = $Pdo->prepare('SELECT Id, ProgramaId, MateriaNombre, Numero, VersionArchivo, Titulo, ArchivoOriginal, Estado, NotaRevision, FechaActualizacion FROM Planeaciones WHERE CicloId = ? AND OfertaId = ? AND MaestroId = ? ORDER BY ProgramaId, MateriaNombre, Numero');
    $Stmt->execute([$CicloId, $OfertaIdPlaneacion, $MaestroId]);
    while ($Row = $Stmt->fetch(PDO::FETCH_ASSOC)) {
        $Llave = (int)($Row['ProgramaId'] ?? 0) . '|' . (string)$Row['MateriaNombre'];
        $Planeaciones[$Llave][(int)$Row['Numero']] = $Row;
    }
}
$VentanasPlaneacion = SgcePlaneacionVentanas($Pdo, $CicloId, $OfertaIdPlaneacion, $CantidadPlaneaciones);
$PlaneacionIds = [];
foreach ($Planeaciones as $PorMateriaTmp) { foreach ($PorMateriaTmp as $RegistroTmp) { if (!empty($RegistroTmp['Id'])) { $PlaneacionIds[] = (int)$RegistroTmp['Id']; } } }
$VersionesPorPlaneacion = SgcePlaneacionVersionesPorIds($Pdo, $PlaneacionIds);
$TotalRequeridas = count($MateriasDocente) * $CantidadPlaneaciones;
$TotalSubidas = 0;
$TotalAprobadas = 0;
$TotalDevueltas = 0;
$EntregasPorMateria = [];
$PermisosPorMateria = [];
$TotalDisponibles = 0;
foreach ($MateriasPermitidas as $Llave => $MateriaPermitida) {
    $EntregasPorMateria[$Llave] = 0;
    for ($Numero = 1; $Numero <= $CantidadPlaneaciones; $Numero++) {
        $Registro = $Planeaciones[$Llave][$Numero] ?? null;
        $Permiso = SgcePlaneacionPermisoSubida($Pdo, $CicloId, $OfertaIdPlaneacion, $Numero, $Registro, $VentanasPlaneacion[$Numero] ?? null);
        $PermisosPorMateria[$Llave][$Numero] = $Permiso;
        $TotalDisponibles += (int)$Permiso['Permitida'];
        $Estado = $Registro['Estado'] ?? 'PENDIENTE';
        if (!in_array($Estado, ['SUBIDA', 'APROBADA', 'DEVUELTA'], true)) { continue; }
        $EntregasPorMateria[$Llave]++;
        $TotalSubidas++;
        if ($Estado === 'APROBADA') { $TotalAprobadas++; }
        if ($Estado === 'DEVUELTA') { $TotalDevueltas++; }
    }
}
$Mensaje = $_SESSION['MensajePlaneacion'] ?? '';
$MensajeTipo = $_SESSION['MensajePlaneacionTipo'] ?? 'success';
unset($_SESSION['MensajePlaneacion'], $_SESSION['MensajePlaneacionTipo']);
$ConfigSistema = SgceObtenerConfiguracion($Pdo);
$NombreEscuela = trim((string)($ConfigSistema['NombreEscuela'] ?? 'SGCE'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= SgceLayoutHeadBase($NombreEscuela . ' - Planeaciones', $Pdo, ['assets/css/modules/planeaciones-docente.css', 'assets/css/modules/area-docente.css', 'assets/css/modules/planeaciones-captura-docente.css']) ?>
</head>
<body class="SgcePlaneacionesDocentePage">
<div class="SgcePageWrap SgceModuleWrap SgceDocenteShell">
    <?php
    $IconoDocente = '☁️';
    $TituloDocente = 'Planeaciones docentes';
    $DetalleDocente = 'Sube y consulta tus planeaciones por materia durante el ciclo activo.';
    $RegresoDocente = 'Maestro.php';
    require dirname(__DIR__) . '/views/shared/EncabezadoDocente.php';
    ?>

    <?php if ($Mensaje !== ''): ?>
        <div class="alert alert-<?= HPlan($MensajeTipo) ?> alert-dismissible fade show shadow-sm border-0 rounded-4" role="alert">
            <i class="fa-solid <?= $MensajeTipo === 'success' ? 'fa-circle-check' : 'fa-circle-xmark' ?> me-2" aria-hidden="true"></i><?= HPlan($Mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <?php
    $EtiquetaResumenDocente = 'Resumen de planeaciones del ciclo';
    $ContadoresDocente = [
        ['☁️', 'Planeaciones subidas', $TotalSubidas . ' de ' . $TotalRequeridas, 'azul', ''],
        ['📝', 'Sin entregar', $TotalRequeridas - $TotalSubidas, 'naranja', ''],
        ['✅', 'Aprobadas', $TotalAprobadas, 'verde', ''],
        ['↩️', 'Devueltas', $TotalDevueltas, 'rojo', ''],
    ];
    require dirname(__DIR__) . '/views/shared/ResumenDocente.php';
    ?>

    <?php if ($CantidadPlaneaciones <= 0): ?>
        <section class="SgceConfigCard p-4"><div class="SgceConfigHead"><span><span class="SgceColorIcon" aria-hidden="true">🔒</span></span><div><h2>Planeaciones desactivadas</h2><p>La entrega de planeaciones no está habilitada para la oferta educativa activa. Coordinación o administración puede activarla desde la configuración académica.</p></div></div></section>
    <?php elseif (empty($MateriasDocente)): ?>
        <section class="SgceConfigCard p-4"><div class="SgceConfigHead"><span><span class="SgceColorIcon" aria-hidden="true">ℹ️</span></span><div><h2>Sin materias asignadas</h2><p>Cuando administración te asigne materias, aquí podrás subir tus planeaciones.</p></div></div></section>
    <?php else: ?>
        <?php
        $MateriasParaMostrar = $MateriasDocente;
        if ($MateriaSeleccionada !== '') {
            $MateriasCoincidentes = [];
            $MateriasRestantes = [];
            foreach ($MateriasParaMostrar as $MateriaOrden) {
                if (SgceNormalizarMateriaPlaneacion($MateriaOrden['MateriaNombre'] ?? '') === $MateriaSeleccionada
                    && ($ProgramaSeleccionado === 0 || (int)$MateriaOrden['ProgramaId'] === $ProgramaSeleccionado)) {
                    $MateriasCoincidentes[] = $MateriaOrden;
                } else {
                    $MateriasRestantes[] = $MateriaOrden;
                }
            }
            $MateriasParaMostrar = array_merge($MateriasCoincidentes, $MateriasRestantes);
        }
        ?>
        <div class="SgcePlaneacionHerramientas" id="PlaneacionHerramientas">
            <div class="SgcePlaneacionDisponibilidad">
                <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
                <span><strong><?= $TotalDisponibles ?></strong> <?= $TotalDisponibles === 1 ? 'entrega disponible para carga' : 'entregas disponibles para carga' ?></span>
            </div>
            <div class="SgcePlaneacionControles" id="PlaneacionControles" hidden>
                <?php if ($TotalDisponibles > 0): ?>
                    <button type="button" id="PlaneacionSoloDisponibles" aria-pressed="false">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i> Solo disponibles
                    </button>
                <?php endif; ?>
                <?php if (count($MateriasParaMostrar) > 1): ?>
                    <div>
                        <label for="PlaneacionIrMateria">Ir a materia</label>
                        <select id="PlaneacionIrMateria" class="form-select">
                            <option value="">Elige una materia</option>
                            <?php foreach ($MateriasParaMostrar as $OpcionMateria): ?>
                                <?php $OpcionId = (int)($OpcionMateria['ProgramaId'] ?? 0) . '|' . $OpcionMateria['MateriaNombre']; ?>
                                <option value="Materia<?= md5($OpcionId) ?>"><?= HPlan(implode(' · ', array_filter([$OpcionMateria['MateriaNombre'], $OpcionMateria['ProgramaNombre'] ?? '', $OpcionMateria['Grupos'] ?? '']))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </div>
            <span class="visually-hidden" id="PlaneacionFiltroEstado" role="status"></span>
        </div>
        <div class="PlaneacionesMateriaGrid">
            <?php foreach ($MateriasParaMostrar as $MateriaInfo): ?>
                <?php $Materia = (string)$MateriaInfo['MateriaNombre']; $ProgramaIdMateria = (int)($MateriaInfo['ProgramaId'] ?? 0); $LlavePlaneacion = $ProgramaIdMateria . '|' . $Materia; ?>
                <section class="PlaneacionMateriaCard" id="Materia<?= md5($LlavePlaneacion) ?>" tabindex="-1">
                    <div class="PlaneacionMateriaHeader">
                        <span class="PlaneacionMateriaIcon"><span class="SgceColorIcon" aria-hidden="true">📘</span></span>
                        <div>
                            <h2><?= HPlan($Materia) ?></h2>
                            <p><?= HPlan((($MateriaInfo['ProgramaNombre'] ?? '') !== 'GENERAL' ? (($MateriaInfo['ProgramaNombre'] ?? '') . ' · ') : '') . ($MateriaInfo['Grupos'] ?? '')) ?></p>
                        </div>
                    </div>
                    <div class="SgcePlaneacionAvance">
                        <p class="SgceDocenteEntregas"><?= $EntregasPorMateria[$LlavePlaneacion] ?> de <?= $CantidadPlaneaciones ?> entregas subidas</p>
                        <progress aria-hidden="true" value="<?= $EntregasPorMateria[$LlavePlaneacion] ?>" max="<?= $CantidadPlaneaciones ?>"></progress>
                    </div>
                    <div class="PlaneacionesEntregaGrid">
                        <?php for ($Numero = 1; $Numero <= $CantidadPlaneaciones; $Numero++): ?>
                            <?php
                                $Registro = $Planeaciones[$LlavePlaneacion][$Numero] ?? null;
                                $Estado = $Registro['Estado'] ?? 'PENDIENTE';
                                $IconoEstado = match ($Estado) {
                                    'APROBADA' => '✅',
                                    'DEVUELTA' => '↩️',
                                    'SUBIDA' => '📤',
                                    default => '⏳',
                                };
                                $VentanaActual = $VentanasPlaneacion[$Numero] ?? null;
                                $PermisoActual = $PermisosPorMateria[$LlavePlaneacion][$Numero];
                                $Disponible = $PermisoActual['Permitida'];
                                $ModoEntrega = $PermisoActual['Modo'];
                                $EstadoVisible = $Estado === 'SUBIDA' ? 'En revisión' : $Estado;
                                $TextoPlazo = match ($ModoEntrega) {
                                    'CERRADA' => 'Plazo cerrado el ' . date('d/m/Y', strtotime((string)$VentanaActual['FechaCierre'])) . '.',
                                    'SIN_CONFIGURAR' => 'Sin fecha de entrega asignada.',
                                    default => $PermisoActual['Mensaje'],
                                };
                                $VersionesActuales = $Registro ? ($VersionesPorPlaneacion[(int)$Registro['Id']] ?? []) : [];
                            ?>
                            <article class="PlaneacionEntregaItem <?= PlaneacionEstadoClase($Estado) ?>" data-planeacion-disponible="<?= (int)$Disponible ?>">
                                <div class="PlaneacionEntregaTop">
                                    <div><strong>Planeación <?= $Numero ?></strong><small><?= HPlan($EstadoVisible) ?></small></div>
                                    <span class="PlaneacionEstadoIcono" aria-hidden="true"><?= HPlan($IconoEstado) ?></span>
                                </div>
                                <div class="SgcePlaneacionPlazo">
                                    <i class="fa-solid <?= $Disponible ? 'fa-calendar-check' : ($ModoEntrega === 'CERRADA' ? 'fa-lock' : 'fa-calendar') ?>" aria-hidden="true"></i>
                                    <span><?= HPlan($TextoPlazo) ?></span>
                                </div>
                                <?php if ($Registro): ?>
                                    <div class="PlaneacionArchivoInfo">
                                        <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                                        <span><?= HPlan($Registro['ArchivoOriginal']) ?></span>
                                    </div>
                                    <div class="PlaneacionFecha">Subida: <?= HPlan(date('d/m/Y H:i', strtotime($Registro['FechaActualizacion']))) ?> · Versión <?= (int)($Registro['VersionArchivo'] ?? 1) ?></div>
                                    <?php if (!empty($Registro['NotaRevision'])): ?>
                                        <div class="PlaneacionNota"><strong>Nota:</strong> <?= nl2br(HPlan($Registro['NotaRevision'])) ?></div>
                                    <?php endif; ?>
                                    <div class="PlaneacionFileActions">
                                        <a class="BtnPlaneacionDownload" href="DescargarPlaneacion.php?Id=<?= (int)$Registro['Id'] ?>"><i class="fa-solid fa-download" aria-hidden="true"></i> Descargar actual</a>
                                        <button type="button" class="BtnPlaneacionHistory" data-bs-toggle="modal" data-bs-target="#HistorialPlaneacion<?= (int)$Registro['Id'] ?>"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Historial (<?= count($VersionesActuales) ?>)</button>
                                    </div>
                                    <div class="modal fade SgceModal" id="HistorialPlaneacion<?= (int)$Registro['Id'] ?>" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="HistorialDocenteTitulo<?= (int)$Registro['Id'] ?>" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered SgceModalDialog"><div class="modal-content PlaneacionHistoryModal SgceModalContent">
                                            <div class="modal-header PlaneacionHistoryHeader SgceModalHeader"><span class="PlaneacionHistoryIcon SgceModalIcon" aria-hidden="true"><i class="fa-solid fa-clock-rotate-left"></i></span><div class="SgceModalHeading"><span class="SgceModalEyebrow">Planeaciones</span><h5 class="modal-title SgceModalTitle" id="HistorialDocenteTitulo<?= (int)$Registro['Id'] ?>">Historial de entregas</h5><span class="SgceModalContext"><?= HPlan($Materia) ?> · Planeación <?= (int)$Numero ?></span></div><button type="button" class="SgceModalClose" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
                                            <div class="modal-body PlaneacionHistoryList SgceModalBody">
                                            <?php foreach ($VersionesActuales as $IndiceVersion => $VersionHist): ?>
                                                <article class="PlaneacionHistoryItem <?= PlaneacionEstadoClase((string)$VersionHist['Estado']) ?>">
                                                    <div class="PlaneacionHistoryItemHead"><strong>Versión <?= (int)$VersionHist['VersionArchivo'] ?></strong><span class="PlaneacionEstadoBadge <?= PlaneacionEstadoClase((string)$VersionHist['Estado']) ?>"><?= HPlan($VersionHist['Estado'] === 'SUBIDA' ? 'EN REVISIÓN' : $VersionHist['Estado']) ?></span><time><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= HPlan(date('d/m/Y H:i', strtotime((string)$VersionHist['FechaSubida']))) ?></time></div>
                                                    <div class="PlaneacionHistoryMeta"><span><i class="fa-solid fa-user-check" aria-hidden="true"></i> <strong>Revisor:</strong> <?= HPlan($VersionHist['RevisorNombre'] ?? '—') ?></span><span><i class="fa-solid fa-file-lines" aria-hidden="true"></i> <?= HPlan($VersionHist['ArchivoOriginal']) ?></span><a class="BtnPlaneacionDownload" href="DescargarPlaneacion.php?VersionId=<?= (int)$VersionHist['Id'] ?>"><i class="fa-solid fa-download" aria-hidden="true"></i> Descargar</a></div>
                                                    <?php if (!empty($VersionHist['NotaRevision'])): ?><details class="PlaneacionHistoryDetails" <?= $IndiceVersion === 0 ? 'open' : '' ?>><summary>Ver observaciones de revisión</summary><div class="PlaneacionHistoryNote"><?= HPlan($VersionHist['NotaRevision']) ?></div></details><?php endif; ?>
                                                </article>
                                            <?php endforeach; ?>
                                            <?php if (!$VersionesActuales): ?><div class="SgceModalEmpty"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i><p>No hay versiones registradas para esta planeación.</p></div><?php endif; ?>
                                            </div>
                                            <div class="SgceModalFooter"><button type="button" class="SgceModalButton SgceModalButton--cancel" data-bs-dismiss="modal"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Cerrar</button></div>
                                        </div></div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($Disponible): ?>
                                    <form method="post" enctype="multipart/form-data" class="PlaneacionUploadForm">
                                        <?= CampoCsrf() ?>
                                        <input type="hidden" name="MateriaNombre" value="<?= HPlan($Materia) ?>">
                                        <input type="hidden" name="ProgramaId" value="<?= (int)$ProgramaIdMateria ?>">
                                        <input type="hidden" name="Numero" value="<?= $Numero ?>">
                                        <input type="text" name="Titulo" class="form-control FormControl" maxlength="180" placeholder="Título opcional" value="<?= HPlan($Registro['Titulo'] ?? '') ?>">
                                        <input type="file" name="ArchivoPlaneacion" class="form-control FormControl" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx" required>
                                        <button type="submit" name="SubirPlaneacion" value="1" class="BtnPrimary PlaneacionUploadBtn"><span class="SgceColorIcon" aria-hidden="true">☁️</span> <?= $Registro ? 'Subir nueva versión' : 'Subir planeación' ?></button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endfor; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= SgceLayoutSharedJs(['assets/js/shared/file-picker.js', 'assets/js/PlaneacionesDocente.js']) ?>
</body>
</html>
