<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_AvisosAcademicos.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'planeaciones', 'No tienes permiso para revisar planeaciones.');
if (SgceTieneRol($UserSession, ['maestro'])) { SgceDenegarAcceso('Los maestros solo pueden consultar sus propias planeaciones desde el portal docente.'); }
RequerirCsrfPost();

function HPlanAdmin($Texto) { return htmlspecialchars((string)$Texto, ENT_QUOTES, 'UTF-8'); }
function PlanAdminEstadoClase($Estado) {
    return match ($Estado) {
        'APROBADA' => 'EstadoAprobada',
        'DEVUELTA' => 'EstadoDevuelta',
        'SUBIDA' => 'EstadoSubida',
        default => 'EstadoPendiente',
    };
}

function PlanAdminFechaCorta(?string $Fecha): string {
    $Fecha = trim((string)$Fecha);
    if ($Fecha === '' || !SgcePlaneacionValidarFecha($Fecha)) { return '—'; }
    return date('d/m/Y', strtotime($Fecha));
}

$CicloActivo = SgceCicloActivo($Pdo);
$CicloId = (int)($CicloActivo['Id'] ?? 0);
$CantidadPlaneaciones = SgceCantidadPlaneaciones($Pdo);
$OfertaActivaPlaneacionesAdmin = SgceOfertaActiva($Pdo);
$OfertaIdPlaneacionesAdmin = (int)($OfertaActivaPlaneacionesAdmin['Id'] ?? 0);
$PuedeConfigurarCalendario = SgcePuedeConfigurarCalendarioPlaneaciones($UserSession);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['GuardarCalendarioPlaneacion']) || isset($_POST['EliminarCalendarioPlaneacion']))) {
    try {
        if (!$PuedeConfigurarCalendario) { throw new Exception('Solo administrador o una cuenta Coordinador_* puede configurar el calendario de entregas.'); }
        if ($CicloId <= 0 || $OfertaIdPlaneacionesAdmin <= 0 || $CantidadPlaneaciones <= 0) { throw new Exception('No hay ciclo, oferta o estructura de planeaciones activa.'); }

        $Numero = (int)($_POST['NumeroPlaneacionCalendario'] ?? 0);
        if ($Numero < 1 || $Numero > $CantidadPlaneaciones) { throw new Exception('La planeación seleccionada no es válida.'); }

        if (isset($_POST['EliminarCalendarioPlaneacion'])) {
            $Pdo->beginTransaction();
            $StmtEliminarVentana = $Pdo->prepare('DELETE FROM PlaneacionesVentanas WHERE CicloId = ? AND OfertaId = ? AND Numero = ?');
            $StmtEliminarVentana->execute([$CicloId, $OfertaIdPlaneacionesAdmin, $Numero]);
            $Pdo->commit();
            RegistrarBitacora($Pdo, $UserSession, 'ELIMINAR_CALENDARIO_PLANEACION', 'PlaneacionesVentanas', null, 'PLANEACIÓN ' . $Numero . ' · CICLO ' . ($CicloActivo['Nombre'] ?? $CicloId));
            $_SESSION['MensajePlaneacionesAdmin'] = 'La Planeación ' . $Numero . ' quedó sin calendario. Los archivos históricos se conservan y las nuevas subidas generales quedan bloqueadas hasta volver a programarla; una prórroga individual vigente conserva su efecto.';
            $_SESSION['MensajePlaneacionesAdminTipo'] = 'success';
        } else {
            $Apertura = trim((string)($_POST['FechaApertura'] ?? ''));
            $Cierre = trim((string)($_POST['FechaCierre'] ?? ''));
            $InicioCiclo = (string)($CicloActivo['FechaInicio'] ?? '');
            $FinCiclo = (string)($CicloActivo['FechaFin'] ?? '');

            if (!SgcePlaneacionValidarFecha($Apertura) || !SgcePlaneacionValidarFecha($Cierre)) { throw new Exception('Completa fechas válidas para la Planeación ' . $Numero . '.'); }
            if ($Apertura > $Cierre) { throw new Exception('La fecha de apertura no puede ser posterior al cierre.'); }
            if ($InicioCiclo !== '' && $Apertura < $InicioCiclo) { throw new Exception('La apertura no puede ser anterior al inicio del ciclo escolar.'); }
            if ($FinCiclo !== '' && $Cierre > $FinCiclo) { throw new Exception('El cierre no puede superar la fecha final del ciclo escolar.'); }

            $Pdo->beginTransaction();
            $StmtVentana = $Pdo->prepare("INSERT INTO PlaneacionesVentanas (CicloId, OfertaId, Numero, FechaApertura, FechaCierre, ConfiguradoPor) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE FechaApertura = VALUES(FechaApertura), FechaCierre = VALUES(FechaCierre), ConfiguradoPor = VALUES(ConfiguradoPor), FechaActualizacion = CURRENT_TIMESTAMP");
            $StmtVentana->execute([$CicloId, $OfertaIdPlaneacionesAdmin, $Numero, $Apertura, $Cierre, (int)$UserSession['Id']]);
            $Pdo->commit();
            RegistrarBitacora($Pdo, $UserSession, 'CONFIGURAR_CALENDARIO_PLANEACION', 'PlaneacionesVentanas', null, 'PLANEACIÓN ' . $Numero . ' · ' . $Apertura . ' → ' . $Cierre . ' · CICLO ' . ($CicloActivo['Nombre'] ?? $CicloId));
            $_SESSION['MensajePlaneacionesAdmin'] = 'Planeación ' . $Numero . ' programada correctamente del ' . PlanAdminFechaCorta($Apertura) . ' al ' . PlanAdminFechaCorta($Cierre) . '.';
            $_SESSION['MensajePlaneacionesAdminTipo'] = 'success';
        }
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        $_SESSION['MensajePlaneacionesAdmin'] = $E->getMessage();
        $_SESSION['MensajePlaneacionesAdminTipo'] = 'danger';
    }
    header('Location: PlaneacionesAdmin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['RevisarPlaneacion'])) {
    try {
        $Id = (int)($_POST['PlaneacionId'] ?? 0);
        $Estado = strtoupper(trim((string)($_POST['EstadoRevision'] ?? 'SUBIDA')));
        $Nota = trim((string)($_POST['NotaRevision'] ?? ''));
        $ProrrogaHasta = trim((string)($_POST['ProrrogaHasta'] ?? ''));
        if ($Id <= 0) { throw new Exception('Planeación inválida.'); }
        if (!in_array($Estado, ['SUBIDA', 'APROBADA', 'DEVUELTA'], true)) { throw new Exception('Estado de revisión inválido.'); }
        if ($Estado === 'DEVUELTA' && $Nota === '') { throw new Exception('Escribe una nota para devolver la planeación.'); }
        if ((function_exists('mb_strlen') ? mb_strlen($Nota, 'UTF-8') : strlen($Nota)) > 1200) { throw new Exception('La nota no debe superar 1200 caracteres.'); }

        $Pdo->beginTransaction();
        $StmtActual = $Pdo->prepare('SELECT Id, CicloId, OfertaId, ProgramaId, MaestroId, MateriaNombre, Numero, VersionArchivo, Estado, ArchivoOriginal FROM Planeaciones WHERE Id = ? AND CicloId = ? AND OfertaId = ? LIMIT 1 FOR UPDATE');
        $StmtActual->execute([$Id, $CicloId, $OfertaIdPlaneacionesAdmin]);
        $Actual = $StmtActual->fetch(PDO::FETCH_ASSOC);
        if (!$Actual) { throw new Exception('La planeación no pertenece al ciclo y oferta activos.'); }

        $VentanasActuales = SgcePlaneacionVentanas($Pdo, $CicloId, $OfertaIdPlaneacionesAdmin, $CantidadPlaneaciones);
        $Ventana = $VentanasActuales[(int)$Actual['Numero']] ?? null;
        $EstadoVentana = SgcePlaneacionEstadoVentana($Ventana);
        $FechaLimiteSql = null;
        if ($Estado === 'DEVUELTA') {
            if ($ProrrogaHasta !== '') {
                if (!SgcePlaneacionValidarFecha($ProrrogaHasta)) { throw new Exception('La fecha de prórroga no es válida.'); }
                if ($ProrrogaHasta < date('Y-m-d')) { throw new Exception('La prórroga no puede vencer antes de hoy.'); }
                $FinCiclo = (string)($CicloActivo['FechaFin'] ?? '');
                if ($FinCiclo !== '' && $ProrrogaHasta > $FinCiclo) { throw new Exception('La prórroga no puede superar la fecha final del ciclo escolar.'); }
                $FechaLimiteSql = $ProrrogaHasta . ' 23:59:59';
            } elseif ($EstadoVentana === 'CERRADA') {
                throw new Exception('La ventana general ya está cerrada. Indica una fecha de prórroga para que el docente pueda corregir.');
            }
        }

        $Stmt = $Pdo->prepare('UPDATE Planeaciones SET Estado = ?, NotaRevision = ?, RevisadoPor = ?, FechaRevision = NOW() WHERE Id = ?');
        $Stmt->execute([$Estado, $Nota !== '' ? $Nota : null, (int)$UserSession['Id'], $Id]);
        SgcePlaneacionSincronizarVersionActual($Pdo, $Id, (int)$Actual['VersionArchivo']);
        $Pdo->prepare('UPDATE PlaneacionesVersiones SET Estado = ?, NotaRevision = ?, RevisadoPor = ?, FechaRevision = NOW() WHERE PlaneacionId = ? AND VersionArchivo = ?')->execute([$Estado, $Nota !== '' ? $Nota : null, (int)$UserSession['Id'], $Id, (int)$Actual['VersionArchivo']]);

        if ($Estado === 'DEVUELTA' && $FechaLimiteSql !== null) {
            $StmtProrroga = $Pdo->prepare("INSERT INTO PlaneacionesProrrogas (PlaneacionId, FechaLimite, ConcedidaPor, Motivo, Activo) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE FechaLimite = VALUES(FechaLimite), ConcedidaPor = VALUES(ConcedidaPor), Motivo = VALUES(Motivo), Activo = 1, FechaActualizacion = CURRENT_TIMESTAMP");
            $StmtProrroga->execute([$Id, $FechaLimiteSql, (int)$UserSession['Id'], $Nota !== '' ? $Nota : 'Corrección solicitada']);
        } elseif ($Estado !== 'DEVUELTA') {
            $Pdo->prepare('UPDATE PlaneacionesProrrogas SET Activo = 0 WHERE PlaneacionId = ?')->execute([$Id]);
        }
        if ($Estado !== $Actual['Estado'] && $Estado !== 'SUBIDA') {
            $Aprobada = $Estado === 'APROBADA';
            $Version = (int)$Actual['VersionArchivo'];
            SgceAvisoAcademicoIntentar(static fn() => SgceAvisoAcademicoEncolar($Pdo,
                "revision:{$Id}:{$Version}:" . bin2hex(random_bytes(12)), 'docente', (int)$Actual['MaestroId'],
                'Planeación ' . (int)$Actual['Numero'] . ($Aprobada ? ' aprobada' : ' devuelta para corrección'),
                $Aprobada ? 'La revisión de tu planeación terminó y la versión fue aprobada.'
                    : 'Revisa las observaciones para preparar una nueva versión.',
                array_filter(['Materia' => $Actual['MateriaNombre'], 'Versión' => $Version,
                    'Archivo' => $Actual['ArchivoOriginal'], 'Revisó' => $UserSession['NombreCompleto'] ?? $UserSession['Username'],
                    'Observaciones' => $Nota,
                    'Prórroga hasta' => $FechaLimiteSql ? date('d/m/Y H:i', strtotime($FechaLimiteSql)) : ''],
                    static fn($Valor) => $Valor !== ''),
                'Planeaciones.php', ['Materia' => $Actual['MateriaNombre'], 'ProgramaId' => $Actual['ProgramaId']],
                'Ver mi planeación', $Aprobada ? 'verde' : 'ambar'));
        }
        $Pdo->commit();
        RegistrarBitacora($Pdo, $UserSession, 'REVISAR_PLANEACION', 'Planeaciones', $Id, 'ESTADO: ' . $Estado . ($FechaLimiteSql ? ' · PRÓRROGA: ' . $FechaLimiteSql : ''));
        $_SESSION['MensajePlaneacionesAdmin'] = 'Revisión guardada correctamente.';
        $_SESSION['MensajePlaneacionesAdminTipo'] = 'success';
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        $_SESSION['MensajePlaneacionesAdmin'] = $E->getMessage();
        $_SESSION['MensajePlaneacionesAdminTipo'] = 'danger';
    }
    header('Location: PlaneacionesAdmin.php');
    exit;
}

$FiltroMaestro = (int)($_GET['MaestroId'] ?? 0);
$FiltroGrupo = (int)($_GET['GrupoId'] ?? 0);
$FiltroMateria = SgceNormalizarMateriaPlaneacion($_GET['Materia'] ?? '');
$FiltroEstado = strtoupper(trim((string)($_GET['Estado'] ?? '')));
$FiltroNumero = (int)($_GET['Numero'] ?? 0);
if (!in_array($FiltroEstado, ['', 'PENDIENTE', 'SUBIDA', 'APROBADA', 'DEVUELTA'], true)) { $FiltroEstado = ''; }
if ($FiltroNumero < 1 || $FiltroNumero > $CantidadPlaneaciones) { $FiltroNumero = 0; }

$Maestros = [];
if ($FiltroMaestro > 0) {
    $StmtMaestroFiltro = $Pdo->prepare("SELECT Id, NombreCompleto FROM Usuarios WHERE Id = ? AND Rol = 'maestro' AND Activo = 1");
    $StmtMaestroFiltro->execute([$FiltroMaestro]);
    $Maestros = $StmtMaestroFiltro->fetchAll();
}
$Grupos = [];
$Materias = [];
if ($CicloId > 0) {
    $StmtGruposPlan = $Pdo->prepare("SELECT Id, CONCAT(Grado, ' ', Grupo, ' - ', Turno) AS Nombre FROM Grupos WHERE CicloId = ? AND Activo = 1 ORDER BY Turno, Grado, Grupo");
    $StmtGruposPlan->execute([$CicloId]);
    $Grupos = $StmtGruposPlan->fetchAll();

    $StmtMateriasPlan = $Pdo->prepare("SELECT DISTINCT A.MateriaNombre FROM Asignaciones A INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId WHERE A.CicloId = ? AND G.OfertaId = ? AND A.Activo = 1 AND G.Activo = 1 ORDER BY A.MateriaNombre");
    $StmtMateriasPlan->execute([$CicloId, $OfertaIdPlaneacionesAdmin]);
    $Materias = $StmtMateriasPlan->fetchAll(PDO::FETCH_COLUMN);
}

$Params = [$CicloId, $OfertaIdPlaneacionesAdmin];
$Where = ["A.CicloId = ?", "G.OfertaId = ?", "A.Activo = 1", "G.Activo = 1", "G.CicloId = A.CicloId", "U.Rol = 'maestro'", "U.Activo = 1"];
if ($FiltroMaestro > 0) { $Where[] = 'U.Id = ?'; $Params[] = $FiltroMaestro; }
if ($FiltroGrupo > 0) { $Where[] = 'G.Id = ?'; $Params[] = $FiltroGrupo; }
if ($FiltroMateria !== '') { $Where[] = 'A.MateriaNombre = ?'; $Params[] = $FiltroMateria; }

$SqlCombosBase = "SELECT U.Id AS MaestroId, U.NombreCompleto, A.MateriaNombre, G.ProgramaId, PE.Nombre AS ProgramaNombre,
    GROUP_CONCAT(DISTINCT CONCAT(G.Grado, ' ', G.Grupo, ' - ', G.Turno) ORDER BY G.Turno, G.Grado, G.Grupo SEPARATOR ', ') AS Grupos
    FROM Asignaciones A
    INNER JOIN Usuarios U ON U.Id = A.MaestroId
    INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId
    INNER JOIN ProgramasEducativos PE ON PE.Id = G.ProgramaId
    WHERE " . implode(' AND ', $Where) . "
    GROUP BY U.Id, U.NombreCompleto, A.MateriaNombre, G.ProgramaId, PE.Nombre";

$StmtTotalCombos = $Pdo->prepare('SELECT COUNT(*) FROM (' . $SqlCombosBase . ') C');
$StmtTotalCombos->execute($Params);
$TotalCombos = (int)$StmtTotalCombos->fetchColumn();
$TotalRequeridas = $CantidadPlaneaciones > 0 ? ($TotalCombos * $CantidadPlaneaciones) : 0;

$NumerosSqlPartes = [];
if ($CantidadPlaneaciones > 0) {
    for ($I = 1; $I <= $CantidadPlaneaciones; $I++) { $NumerosSqlPartes[] = 'SELECT ' . $I . ' AS Numero'; }
}
$SqlNumeros = $NumerosSqlPartes ? implode(' UNION ALL ', $NumerosSqlPartes) : 'SELECT 0 AS Numero WHERE 1 = 0';

$OuterWhere = [];
$OuterParams = [];
if ($FiltroNumero > 0) { $OuterWhere[] = 'N.Numero = ?'; $OuterParams[] = $FiltroNumero; }
if ($FiltroEstado !== '') { $OuterWhere[] = "COALESCE(P.Estado, 'PENDIENTE') = ?"; $OuterParams[] = $FiltroEstado; }
$SqlOuterWhere = $OuterWhere ? (' WHERE ' . implode(' AND ', $OuterWhere)) : '';

$SqlPlaneacionesBase = ' FROM (' . $SqlCombosBase . ') C
    CROSS JOIN (' . $SqlNumeros . ') N
    LEFT JOIN Planeaciones P ON P.CicloId = ? AND P.OfertaId = ? AND P.ProgramaId = C.ProgramaId AND P.MaestroId = C.MaestroId AND P.MateriaNombre = C.MateriaNombre AND P.Numero = N.Numero
    LEFT JOIN Usuarios R ON R.Id = P.RevisadoPor' . $SqlOuterWhere;
$ParamsPlaneaciones = array_merge($Params, [$CicloId, $OfertaIdPlaneacionesAdmin], $OuterParams);

$StmtStats = $Pdo->prepare("SELECT
        COUNT(*) AS TotalFilas,
        SUM(CASE WHEN P.Id IS NOT NULL THEN 1 ELSE 0 END) AS TotalSubidas,
        SUM(CASE WHEN COALESCE(P.Estado, 'PENDIENTE') = 'PENDIENTE' THEN 1 ELSE 0 END) AS TotalPendientes,
        COUNT(DISTINCT CASE WHEN P.Id IS NOT NULL THEN C.MaestroId END) AS DocentesConEntrega,
        SUM(CASE WHEN P.Estado = 'SUBIDA' THEN 1 ELSE 0 END) AS PorRevisar,
        SUM(CASE WHEN P.Estado = 'APROBADA' THEN 1 ELSE 0 END) AS Aprobadas,
        SUM(CASE WHEN P.Estado = 'DEVUELTA' THEN 1 ELSE 0 END) AS Devueltas
    " . $SqlPlaneacionesBase);
$StmtStats->execute($ParamsPlaneaciones);
$StatsPlaneaciones = $StmtStats->fetch() ?: [];
$TotalFilas = (int)($StatsPlaneaciones['TotalFilas'] ?? 0);
$TotalSubidas = (int)($StatsPlaneaciones['TotalSubidas'] ?? 0);
$TotalPendientes = (int)($StatsPlaneaciones['TotalPendientes'] ?? 0);

$PaginaPlaneaciones = SgcePaginaActual('PagPlan', 1);
$PorPaginaPlaneaciones = SGCE_FILAS_POR_PAGINA_ADMIN;
$PaginaPlaneaciones = SgcePaginaAcotada($PaginaPlaneaciones, $TotalFilas, $PorPaginaPlaneaciones);
[$OffsetPlaneaciones, $LimitPlaneaciones] = SgceLimitOffset($PaginaPlaneaciones, $PorPaginaPlaneaciones);

$SqlPlaneaciones = "SELECT
        C.MaestroId,
        C.NombreCompleto,
        C.MateriaNombre,
        C.ProgramaId,
        C.ProgramaNombre,
        C.Grupos,
        N.Numero,
        COALESCE(P.Estado, 'PENDIENTE') AS EstadoCalculado,
        P.Id,
        P.ArchivoGuardado,
        P.ArchivoOriginal,
        P.VersionArchivo,
        P.FechaSubida,
        P.FechaActualizacion,
        P.NotaRevision,
        P.RevisadoPor,
        P.FechaRevision,
        R.NombreCompleto AS RevisorNombre
    " . $SqlPlaneacionesBase . "
    ORDER BY C.NombreCompleto, C.MateriaNombre, N.Numero, C.MaestroId, C.ProgramaId, P.Id
    LIMIT ? OFFSET ?";
$StmtFilas = $Pdo->prepare($SqlPlaneaciones);
$IndiceParametro = 1;
foreach ($ParamsPlaneaciones as $Valor) { $StmtFilas->bindValue($IndiceParametro++, $Valor); }
$StmtFilas->bindValue($IndiceParametro++, $LimitPlaneaciones, PDO::PARAM_INT);
$StmtFilas->bindValue($IndiceParametro, $OffsetPlaneaciones, PDO::PARAM_INT);
$StmtFilas->execute();

$Filas = [];
foreach ($StmtFilas->fetchAll() as $FilaDb) {
    $Registro = null;
    if (!empty($FilaDb['Id'])) {
        $Registro = [
            'Id' => $FilaDb['Id'],
            'ArchivoGuardado' => $FilaDb['ArchivoGuardado'],
            'ArchivoOriginal' => $FilaDb['ArchivoOriginal'],
            'VersionArchivo' => $FilaDb['VersionArchivo'],
            'FechaSubida' => $FilaDb['FechaSubida'],
            'FechaActualizacion' => $FilaDb['FechaActualizacion'],
            'Estado' => $FilaDb['EstadoCalculado'],
            'NotaRevision' => $FilaDb['NotaRevision'],
            'RevisadoPor' => $FilaDb['RevisadoPor'],
            'FechaRevision' => $FilaDb['FechaRevision'],
            'RevisorNombre' => $FilaDb['RevisorNombre'],
        ];
    }
    $Filas[] = [
        'combo' => [
            'MaestroId' => $FilaDb['MaestroId'],
            'NombreCompleto' => $FilaDb['NombreCompleto'],
            'MateriaNombre' => $FilaDb['MateriaNombre'],
            'ProgramaId' => $FilaDb['ProgramaId'],
            'ProgramaNombre' => $FilaDb['ProgramaNombre'],
            'Grupos' => $FilaDb['Grupos'],
        ],
        'numero' => (int)$FilaDb['Numero'],
        'estado' => $FilaDb['EstadoCalculado'],
        'registro' => $Registro,
    ];
}
$VentanasPlaneacionesAdmin = SgcePlaneacionVentanas($Pdo, $CicloId, $OfertaIdPlaneacionesAdmin, $CantidadPlaneaciones);
$ResumenVentanasPlaneaciones = ['SIN_CONFIGURAR'=>0, 'PROXIMA'=>0, 'ABIERTA'=>0, 'CERRADA'=>0];
for ($NumeroResumen = 1; $NumeroResumen <= $CantidadPlaneaciones; $NumeroResumen++) {
    $EstadoResumen = SgcePlaneacionEstadoVentana($VentanasPlaneacionesAdmin[$NumeroResumen] ?? null);
    if (isset($ResumenVentanasPlaneaciones[$EstadoResumen])) { $ResumenVentanasPlaneaciones[$EstadoResumen]++; }
}
$PlaneacionIdsAdmin = [];
foreach ($Filas as $FilaTmp) { if (!empty($FilaTmp['registro']['Id'])) { $PlaneacionIdsAdmin[] = (int)$FilaTmp['registro']['Id']; } }
$VersionesPlaneacionesAdmin = SgcePlaneacionVersionesPorIds($Pdo, $PlaneacionIdsAdmin);
$Mensaje = $_SESSION['MensajePlaneacionesAdmin'] ?? '';
$MensajeTipo = $_SESSION['MensajePlaneacionesAdminTipo'] ?? 'success';
unset($_SESSION['MensajePlaneacionesAdmin'], $_SESSION['MensajePlaneacionesAdminTipo']);
$ParametrosExportacionPlaneaciones = [
    'MaestroId' => $FiltroMaestro,
    'GrupoId' => $FiltroGrupo,
    'Materia' => $FiltroMateria,
    'Estado' => $FiltroEstado,
    'Numero' => $FiltroNumero,
];
$QueryExportacionPlaneaciones = http_build_query($ParametrosExportacionPlaneaciones);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require_once dirname(__DIR__) . '/includes/SGCE_IconosPanel.php'; ?><?= SgceHeadConIconosPanel(SgceLayoutHeadBase('Planeaciones | SGCE', $Pdo, ['assets/css/planeaciones-botones-metalicos.css', 'assets/css/modules/planeaciones-admin-review-modal.css', 'assets/css/admin-paginacion-busqueda.css'])) ?>
</head>
<body class="PlaneacionesAdminPage">
<div class="SgcePageWrap SgceModuleWrap container-fluid px-4 py-4">
    <section class="SgceHero mb-4">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">☁️</span></div>
            <div><h1>Planeaciones</h1><p>Revisa, descarga y da seguimiento a las planeaciones docentes.</p></div>
        </div>
        <div class="SgceHeroActions"><a href="Admin.php?Tab=inicio" class="SgceBtnVolverInicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Volver al inicio</span></a></div>
    </section>

    <?php if ($Mensaje !== ''): ?>
        <div class="alert alert-<?= HPlanAdmin($MensajeTipo) ?> alert-dismissible fade show shadow-sm border-0 rounded-4" role="alert">
            <i class="fa-solid <?= $MensajeTipo === 'success' ? 'fa-circle-check' : 'fa-circle-xmark' ?> me-2" aria-hidden="true"></i><?= HPlanAdmin($Mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <section class="PlaneacionesStatsGrid mb-4">
        <div class="PlaneacionStatCard"><span><span class="SgceColorIcon" aria-hidden="true">👨‍🏫</span></span><div><strong><?= $TotalCombos ?></strong><small>Docente-programa-materia</small></div></div>
        <div class="PlaneacionStatCard"><span><span class="SgceColorIcon" aria-hidden="true">📝</span></span><div><strong><?= $CantidadPlaneaciones ?></strong><small>Entregas por materia</small></div></div>
        <div class="PlaneacionStatCard"><span><span class="SgceColorIcon" aria-hidden="true">☁️</span></span><div><strong><?= $TotalSubidas ?>/<?= $TotalRequeridas ?></strong><small>Subidas</small></div></div>
        <div class="PlaneacionStatCard"><span><span class="SgceColorIcon" aria-hidden="true">⏰</span></span><div><strong><?= $TotalPendientes ?></strong><small>Pendientes filtradas</small></div></div>
    </section>

    <section class="SgceConfigCard p-4 mb-4 PlaneacionesCalendarioCard">
        <div class="SgceConfigHead"><span><span class="SgceColorIcon" aria-hidden="true">🗓️</span></span><div><h2>Calendario de entregas</h2><p>Abre cada planeación únicamente cuando la necesites durante el ciclo <?= HPlanAdmin($CicloActivo['Nombre'] ?? '') ?>.</p></div></div>
        <?php if ($CantidadPlaneaciones <= 0): ?>
            <div class="alert alert-warning border-0 rounded-4 mb-0">Las planeaciones están desactivadas en la configuración académica.</div>
        <?php else: ?>
            <div class="PlaneacionesCalendarIntro">
                <p class="PlaneacionesCalendarIntroText">Cada entrega es independiente. Una planeación sin calendario permanece bloqueada; al programarla, SGCE aplica las fechas también en servidor.</p>
                <div class="PlaneacionesCalendarSummary" aria-label="Resumen del calendario">
                    <span><?= (int)$ResumenVentanasPlaneaciones['ABIERTA'] ?> abierta(s)</span>
                    <span><?= (int)$ResumenVentanasPlaneaciones['PROXIMA'] ?> programada(s)</span>
                    <span><?= (int)$ResumenVentanasPlaneaciones['CERRADA'] ?> cerrada(s)</span>
                    <span><?= (int)$ResumenVentanasPlaneaciones['SIN_CONFIGURAR'] ?> sin calendario</span>
                </div>
            </div>
            <div class="PlaneacionesCalendarioGrid">
                <?php for ($NumeroCal = 1; $NumeroCal <= $CantidadPlaneaciones; $NumeroCal++):
                    $VentCal = $VentanasPlaneacionesAdmin[$NumeroCal] ?? null;
                    $InfoCal = SgcePlaneacionEtiquetaVentana($VentCal);
                    $TieneCalendario = is_array($VentCal) && !empty($VentCal['FechaApertura']) && !empty($VentCal['FechaCierre']);
                ?>
                <article class="PlaneacionesCalendarioItem" data-planeacion-calendar-card="<?= $NumeroCal ?>">
                    <div class="PlaneacionesCalendarioItemHead">
                        <strong>Planeación <?= $NumeroCal ?></strong>
                        <span class="PlaneacionVentanaBadge <?= HPlanAdmin($InfoCal['Clase']) ?>"><?= HPlanAdmin($InfoCal['Etiqueta']) ?></span>
                    </div>
                    <div class="PlaneacionesCalendarPeriod">
                        <?php if ($TieneCalendario): ?>
                            <strong><?= HPlanAdmin(PlanAdminFechaCorta((string)$VentCal['FechaApertura'])) ?> → <?= HPlanAdmin(PlanAdminFechaCorta((string)$VentCal['FechaCierre'])) ?></strong>
                            <small><?= HPlanAdmin($InfoCal['Mensaje']) ?></small>
                        <?php else: ?>
                            <strong>Aún no disponible</strong>
                            <small>Configúrala cuando coordinación decida abrir esta entrega.</small>
                        <?php endif; ?>
                    </div>
                    <?php if ($PuedeConfigurarCalendario): ?>
                        <button type="button" class="PlaneacionesCalendarConfigure" data-bs-toggle="modal" data-bs-target="#PlaneacionesCalendarioModal"
                            data-planeacion-calendar-edit="1"
                            data-numero="<?= $NumeroCal ?>"
                            data-apertura="<?= HPlanAdmin($VentCal['FechaApertura'] ?? '') ?>"
                            data-cierre="<?= HPlanAdmin($VentCal['FechaCierre'] ?? '') ?>"
                            data-estado="<?= HPlanAdmin($InfoCal['Etiqueta']) ?>"
                            data-estado-clase="<?= HPlanAdmin($InfoCal['Clase']) ?>"
                            data-configurado="<?= $TieneCalendario ? '1' : '0' ?>">
                            <i class="fa-solid <?= $TieneCalendario ? 'fa-pen-to-square' : 'fa-calendar-plus' ?>" aria-hidden="true"></i><span><?= $TieneCalendario ? 'Editar fechas' : 'Configurar fechas' ?></span>
                        </button>
                    <?php else: ?>
                        <div class="PlaneacionesCalendarReadOnly"><i class="fa-solid fa-lock me-1" aria-hidden="true"></i>Solo lectura</div>
                    <?php endif; ?>
                </article>
                <?php endfor; ?>
            </div>
            <?php if (!$PuedeConfigurarCalendario): ?>
                <div class="PlaneacionesCalendarioReadOnly mt-3"><i class="fa-solid fa-lock" aria-hidden="true"></i><span>Solo administrador o una cuenta Coordinador_* puede modificar estas fechas.</span></div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if ($CantidadPlaneaciones > 0 && $PuedeConfigurarCalendario): ?>
    <div class="modal fade PlaneacionesCalendarModal SgceModal" id="PlaneacionesCalendarioModal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="PlaneacionesCalendarTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered SgceModalDialog">
            <form method="post" class="modal-content SgceModalContent" id="PlaneacionesCalendarioIndividualForm">
                <?= CampoCsrf() ?>
                <input type="hidden" name="NumeroPlaneacionCalendario" id="PlaneacionesCalendarioNumero" value="1">
                <div class="modal-header PlaneacionesCalendarModalHeader SgceModalHeader">
                    <div class="PlaneacionesCalendarModalIcon SgceModalIcon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></div>
                    <div class="PlaneacionesCalendarModalTitle SgceModalHeading"><span class="SgceModalEyebrow">Planeaciones</span><h5 class="SgceModalTitle" id="PlaneacionesCalendarTitle">Calendario de entrega</h5><span class="SgceModalContext" id="PlaneacionesCalendarioModalTitulo">Planeación 1</span></div>
                    <button type="button" class="SgceModalClose" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </div>
                <div class="modal-body SgceModalBody">
                    <div class="PlaneacionesCalendarModalState SgceModalBanner"><small>Estado actual</small><span id="PlaneacionesCalendarioEstado" class="PlaneacionVentanaBadge PlaneacionVentanaSinConfigurar">SIN CALENDARIO</span></div>
                    <div class="PlaneacionesCalendarDateGrid">
                        <div><label class="SgceFieldLabel" for="PlaneacionesCalendarioApertura">Apertura</label><input type="date" data-sgce-fecha class="form-control FormControl" id="PlaneacionesCalendarioApertura" name="FechaApertura" min="<?= HPlanAdmin($CicloActivo['FechaInicio'] ?? '') ?>" max="<?= HPlanAdmin($CicloActivo['FechaFin'] ?? '') ?>" required></div>
                        <div><label class="SgceFieldLabel" for="PlaneacionesCalendarioCierre">Cierre</label><input type="date" data-sgce-fecha class="form-control FormControl" id="PlaneacionesCalendarioCierre" name="FechaCierre" min="<?= HPlanAdmin($CicloActivo['FechaInicio'] ?? '') ?>" max="<?= HPlanAdmin($CicloActivo['FechaFin'] ?? '') ?>" required></div>
                    </div>
                    <p class="PlaneacionesCalendarHelp SgceModalNote"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>Fuera de este periodo la subida se bloquea en servidor. El día de cierre permanece disponible hasta las 23:59.</span></p>
                </div>
                <div class="modal-footer PlaneacionesCalendarModalFooter SgceModalFooter">
                    <button type="submit" name="EliminarCalendarioPlaneacion" value="1" id="PlaneacionesCalendarioEliminar" class="PlaneacionesCalendarDelete SgceModalButton SgceModalButton--danger" formnovalidate
                        data-sgce-confirm="delete" data-sgce-confirm-title="QUITAR CALENDARIO" data-sgce-confirm-subtitle="PLANEACIONES" data-sgce-confirm-message="¿DESEAS DEJAR ESTA PLANEACIÓN SIN CALENDARIO?" data-sgce-confirm-detail="Las nuevas subidas generales quedarán bloqueadas. Los archivos e historial existentes no se eliminarán; una prórroga individual vigente seguirá siendo válida." data-sgce-confirm-button="SÍ, QUITAR CALENDARIO" data-sgce-confirm-loading="ACTUALIZANDO..." data-sgce-confirm-icon="fa-calendar-xmark"><i class="fa-solid fa-calendar-xmark me-1" aria-hidden="true"></i>Quitar calendario</button>
                    <button type="button" class="PlaneacionesCalendarCancel SgceBtnCancel SgceModalButton SgceModalButton--cancel" data-bs-dismiss="modal"><i class="fa-solid fa-xmark" aria-hidden="true"></i>Cancelar</button>
                    <button type="submit" name="GuardarCalendarioPlaneacion" value="1" class="PlaneacionesCalendarSave SgceBtnSave SgceModalButton SgceModalButton--primary"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i>Guardar fechas</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <section class="SgceConfigCard p-4 mb-4 PlaneacionesFiltroCard">
        <div class="SgceConfigHead"><span><span class="SgceColorIcon" aria-hidden="true">🔍</span></span><div><h2>Filtros de búsqueda</h2><p>Consulta por docente, materia, grupo, entrega o estado.</p></div></div>
        <form method="get" class="PlaneacionesFiltroForm">
            <div class="col-md-3"><label class="SgceFieldLabel">Docente</label><select data-sgce-select="neutral" class="form-select FormControl SgceSearchableSelect" name="MaestroId" data-sgce-remote-options="planeaciones-docentes" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar docente..." data-sgce-searchable-fixed="1" data-sgce-search-panel-width="340"><option value="0">TODOS</option><?php foreach($Maestros as $M): ?><option value="<?= (int)$M['Id'] ?>" <?= $FiltroMaestro === (int)$M['Id'] ? 'selected' : '' ?>><?= HPlanAdmin($M['NombreCompleto']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="SgceFieldLabel">Materia</label><select data-sgce-select="neutral" class="form-select FormControl SgceSearchableSelect" name="Materia" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar materia..." data-sgce-searchable-fixed="1" data-sgce-search-panel-width="320"><option value="">TODAS</option><?php foreach($Materias as $Mat): ?><option value="<?= HPlanAdmin($Mat) ?>" <?= $FiltroMateria === $Mat ? 'selected' : '' ?>><?= HPlanAdmin($Mat) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2 PlaneacionesGrupoCol"><label class="SgceFieldLabel">Grupo</label><select data-sgce-select="neutral" class="form-select FormControl SgceSearchableSelect" name="GrupoId" data-sgce-searchable-select="1" data-sgce-search-placeholder="Buscar grupo..." data-sgce-searchable-fixed="1" data-sgce-search-panel-width="280"><option value="0">TODOS</option><?php foreach($Grupos as $G): ?><option value="<?= (int)$G['Id'] ?>" <?= $FiltroGrupo === (int)$G['Id'] ? 'selected' : '' ?>><?= HPlanAdmin($G['Nombre']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2 PlaneacionesEstadoCol"><label class="SgceFieldLabel">Estado</label><select data-sgce-select="neutral" class="form-select FormControl SgceSearchableSelect" name="Estado" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="220"><option value="">TODOS</option><?php foreach(SgceEstadosPlaneacion() as $E): ?><option value="<?= HPlanAdmin($E) ?>" <?= $FiltroEstado === $E ? 'selected' : '' ?>><?= HPlanAdmin($E) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-1 PlaneacionesNumeroCol"><label class="SgceFieldLabel">No.</label><select data-sgce-select="neutral" class="form-select FormControl PlaneacionesNumeroSelect SgceSearchableSelect" name="Numero" data-sgce-searchable-select="1" data-sgce-select-mode="choice" data-sgce-searchable-fixed="1" data-sgce-search-panel-width="180"><option value="0">TODAS</option><?php for($I=1;$I<=$CantidadPlaneaciones;$I++): ?><option value="<?= $I ?>" <?= $FiltroNumero === $I ? 'selected' : '' ?>><?= $I ?></option><?php endfor; ?></select></div>
            <div class="col-md-1 PlaneacionesBuscarCol"><button id="BtnBuscarPlaneacionesVerdeMetalico" class="BtnPlaneacionesBuscarVerdeMetalico SgceBtnUtility w-100" type="submit" title="Buscar" aria-label="Buscar"><i class="fa-solid fa-filter" aria-hidden="true"></i><span>Filtrar</span></button></div><div class="PlaneacionesLimpiarCol"><a class="SgceClearFiltersBtn" href="PlaneacionesAdmin.php"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i><span>Limpiar</span></a></div>
        </form>
    </section>

    <section class="SgceConfigCard p-4 PlaneacionesSeguimientoCard">
        <div class="SgceConfigHead"><span><span class="SgceColorIcon" aria-hidden="true">📋</span></span><div><h2>Seguimiento de planeaciones</h2><p>Descarga archivos y registra observaciones de revisión.</p></div></div>
        <div class="PlaneacionesExportToolbar">
            <div class="PlaneacionesExportToolbarText">
                <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
                <div><strong>Exportación y descarga masiva</strong><small>Respeta los filtros de docente, materia, grupo, estado y número.</small></div>
            </div>
            <div class="PlaneacionesExportActions">
                <div class="dropdown SgceReportExportMenu">
                    <button class="SgceReportExportTrigger dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Exportar reporte</span></button>
                    <ul class="dropdown-menu dropdown-menu-end SgceReportExportDropdown">
                        <?php foreach ([['Excel','fa-file-excel','Excel (.xlsx)'],['Pdf','fa-file-pdf','PDF'],['Imprimir','fa-print','Imprimir']] as $OpcionExportacion): ?>
                            <li><a class="dropdown-item SgceReportExportOption SgceReportExport<?= HPlanAdmin($OpcionExportacion[0]) ?>" <?= $OpcionExportacion[0] === 'Imprimir' ? 'target="_blank" rel="noopener noreferrer"' : '' ?> data-sgce-descarga href="ExportarPlaneaciones.php?<?= HPlanAdmin($QueryExportacionPlaneaciones . '&Formato=' . rawurlencode($OpcionExportacion[0])) ?>"><span class="SgceReportExportOptionIcon"><i class="fa-solid <?= HPlanAdmin($OpcionExportacion[1]) ?>" aria-hidden="true"></i></span><span class="SgceReportExportOptionText"><strong><?= HPlanAdmin($OpcionExportacion[2]) ?></strong><small>Todos los resultados filtrados</small></span></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <a class="PlaneacionesZipBtn" data-sgce-descarga href="DescargarPlaneacionesZip.php?<?= HPlanAdmin($QueryExportacionPlaneaciones) ?>"><i class="fa-solid fa-file-zipper" aria-hidden="true"></i><span>ZIP · <?= $FiltroNumero > 0 ? 'Planeación ' . (int)$FiltroNumero : 'Todas las planeaciones' ?></span></a>
            </div>
        </div>
        <div class="PlaneacionesResumenEstados" aria-label="Resumen de resultados filtrados">
            <span class="PlaneacionesResumenTitulo">Resultados filtrados</span>
            <span class="PlaneacionesResumenDocentes"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i><strong><?= (int)($StatsPlaneaciones['DocentesConEntrega'] ?? 0) ?></strong> docentes con al menos una entrega</span>
            <span class="PlaneacionesResumenSubidas"><i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i><strong><?= $TotalSubidas ?></strong> planeaciones subidas</span>
            <span class="PlaneacionesResumenPendientes"><i class="fa-solid fa-file-circle-minus" aria-hidden="true"></i><strong><?= $TotalPendientes ?></strong> sin subir</span>
            <span class="PlaneacionesResumenRevision"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><strong><?= (int)($StatsPlaneaciones['PorRevisar'] ?? 0) ?></strong> por revisar</span>
            <span class="PlaneacionesResumenAprobadas"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><strong><?= (int)($StatsPlaneaciones['Aprobadas'] ?? 0) ?></strong> aprobadas</span>
            <span class="PlaneacionesResumenDevueltas"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i><strong><?= (int)($StatsPlaneaciones['Devueltas'] ?? 0) ?></strong> devueltas</span>
        </div>
        <div class="table-responsive PlaneacionesSeguimientoTableWrap">
            <table class="table align-middle SgceTablePro">
                <thead><tr><th>Docente</th><th>Materia y grupos</th><th>Planeación</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php foreach($Filas as $Index => $Fila): $C=$Fila['combo']; $R=$Fila['registro']; $Estado=$Fila['estado']; $VentanaFila=$VentanasPlaneacionesAdmin[(int)$Fila['numero']] ?? null; $InfoVentanaFila=SgcePlaneacionEtiquetaVentana($VentanaFila); $HistorialFila=$R ? ($VersionesPlaneacionesAdmin[(int)$R['Id']] ?? []) : []; $ProrrogaFila=$R ? SgcePlaneacionProrrogaActiva($Pdo,(int)$R['Id']) : null; ?>
                    <tr>
                        <td data-label="Docente"><?= HPlanAdmin($C['NombreCompleto']) ?><small class="PlaneacionesDatoSecundario"><?= HPlanAdmin($C['ProgramaNombre'] ?? 'GENERAL') ?></small></td>
                        <td data-label="Materia y grupos"><span class="SgceChipInstitucional"><?= HPlanAdmin($C['MateriaNombre']) ?></span><?php $ListaGrupos = array_values(array_filter(array_map('trim', explode(', ', (string)($C['Grupos'] ?? ''))))); ?><details class="PlaneacionesGruposDetalle"><summary><?= count($ListaGrupos) ?> grupo(s)</summary><span class="PlaneacionesGroupsText"><?= HPlanAdmin($C['Grupos'] ?? '') ?></span></details></td>
                        <td data-label="Planeación"><strong>Entrega <?= (int)$Fila['numero'] ?></strong><?php if($R): ?><small class="PlaneacionesDatoSecundario">Versión <?= (int)($R['VersionArchivo'] ?? 1) ?></small><?php endif; ?><small class="PlaneacionesDatoSecundario">Captura: <?= HPlanAdmin($InfoVentanaFila['Etiqueta']) ?></small><?php if($ProrrogaFila): ?><div class="PlaneacionProrrogaMini">Prórroga: <?= HPlanAdmin(date('d/m/Y H:i', strtotime((string)$ProrrogaFila['FechaLimite']))) ?></div><?php endif; ?></td>
                        <td data-label="Estado"><span class="PlaneacionEstadoBadge <?= PlanAdminEstadoClase($Estado) ?>"><?= HPlanAdmin($Estado) ?></span></td>
                        <td data-label="Acciones">
                            <?php if($R): ?>
                                <div class="dropdown PlaneacionOpciones"><button type="button" class="PlaneacionOpcionesTrigger" aria-controls="PlaneacionOpciones<?= (int)$R['Id'] ?>" aria-expanded="false"><span>Opciones</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button><div class="dropdown-menu PlaneacionAdminActions" id="PlaneacionOpciones<?= (int)$R['Id'] ?>"><a class="BtnPlaneacionDownload" href="DescargarPlaneacion.php?Id=<?= (int)$R['Id'] ?>"><i class="fa-solid fa-download" aria-hidden="true"></i><span>Descargar</span></a><button type="button" class="ActionBtn BtnTeacherEdit" data-bs-toggle="modal" data-bs-target="#ModalRevision<?= (int)$R['Id'] ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>Revisar</span></button><button type="button" class="BtnPlaneacionHistory" data-bs-toggle="modal" data-bs-target="#ModalHistorialAdmin<?= (int)$R['Id'] ?>"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i><span>Historial</span></button></div></div><small class="PlaneacionesDatoSecundario">Actualizado: <?= HPlanAdmin(date('d/m/Y H:i', strtotime($R['FechaActualizacion']))) ?></small>
                                <div class="modal fade SgceModal SgceModal--large" id="ModalRevision<?= (int)$R['Id'] ?>" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="PlaneacionRevisionTitulo<?= (int)$R['Id'] ?>" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg SgceModalDialog"><form method="post" class="modal-content SgceModalContent PlaneacionReviewModal <?= PlanAdminEstadoClase($Estado) ?>">
                                        <?= CampoCsrf() ?>
                                        <input type="hidden" name="PlaneacionId" value="<?= (int)$R['Id'] ?>">
                                        <div class="modal-header PlaneacionReviewHeader SgceModalHeader">
                                            <div class="PlaneacionReviewIcon SgceModalIcon"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></div>
                                            <div class="PlaneacionReviewTitle SgceModalHeading">
                                                <span class="PlaneacionReviewKicker SgceModalEyebrow">Revisión académica</span>
                                                <h5 class="modal-title SgceModalTitle" id="PlaneacionRevisionTitulo<?= (int)$R['Id'] ?>">Analizar planeación</h5>
                                                <small class="SgceModalContext"><?= HPlanAdmin($C['NombreCompleto']) ?> · <?= HPlanAdmin($C['MateriaNombre']) ?> · Planeación No. <?= (int)$Fila['numero'] ?></small>
                                            </div>
                                            <button type="button" class="PlaneacionReviewClose SgceModalClose" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                        </div>
                                        <div class="modal-body PlaneacionReviewBody SgceModalBody">
                                            <div class="PlaneacionReviewPreview SgceModalBanner">
                                                <div class="PlaneacionReviewPreviewIcon"><i class="fa-solid fa-clock" aria-hidden="true"></i></div>
                                                <div>
                                                    <strong class="PlaneacionReviewPreviewTitle">Planeación en revisión</strong>
                                                    <p class="PlaneacionReviewPreviewText">Selecciona el resultado de la revisión y agrega una nota clara para el docente.</p>
                                                </div>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-12">
                                                    <div class="PlaneacionReviewMetaGrid">
                                                        <div class="PlaneacionReviewFieldBlock">
                                                            <label class="SgceFieldLabel">Resultado de la revisión</label>
                                                            <select class="form-select FormControl PlaneacionReviewSelect" name="EstadoRevision" required>
                                                                <option value="SUBIDA" <?= $Estado==='SUBIDA'?'selected':'' ?>>EN REVISIÓN / PENDIENTE</option>
                                                                <option value="APROBADA" <?= $Estado==='APROBADA'?'selected':'' ?>>APROBADA</option>
                                                                <option value="DEVUELTA" <?= $Estado==='DEVUELTA'?'selected':'' ?>>DEVUELTA PARA CORRECCIÓN</option>
                                                            </select>
                                                        </div>
                                                        <div class="PlaneacionReviewFileBlock">
                                                            <label class="SgceFieldLabel">Archivo cargado</label>
                                                            <div class="PlaneacionReviewInfoBox">
                                                                <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                                                                <div><b>Archivo:</b> <span class="PlaneacionReviewFileName"><?= HPlanAdmin($R['ArchivoOriginal'] ?? 'Planeación cargada') ?></span><span>Última actualización: <?= HPlanAdmin(date('d/m/Y H:i', strtotime($R['FechaActualizacion']))) ?></span></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <label class="SgceFieldLabel">Nota para el docente</label>
                                                    <textarea class="form-control FormControl PlaneacionReviewNote" name="NotaRevision" rows="5" maxlength="1200" placeholder="Escribe una observación clara. Si devuelves la planeación, indica exactamente qué debe corregirse."><?= HPlanAdmin($R['NotaRevision'] ?? '') ?></textarea>
                                                    <div class="PlaneacionReviewHint SgceModalNote"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Cuando el estado sea devuelto, la nota será obligatoria para que el docente sepa qué corregir.</span></div>
                                                    <div class="PlaneacionProrrogaReview" data-planeacion-prorroga-block data-window-state="<?= HPlanAdmin(SgcePlaneacionEstadoVentana($VentanaFila)) ?>">
                                                        <label class="SgceFieldLabel" for="PlaneacionProrroga<?= (int)$R['Id'] ?>">Prórroga para corrección</label>
                                                        <input type="date" data-sgce-fecha class="form-control FormControl PlaneacionProrrogaInput" id="PlaneacionProrroga<?= (int)$R['Id'] ?>" name="ProrrogaHasta" min="<?= HPlanAdmin(date('Y-m-d')) ?>" max="<?= HPlanAdmin($CicloActivo['FechaFin'] ?? '') ?>" value="<?= HPlanAdmin($ProrrogaFila ? substr((string)$ProrrogaFila['FechaLimite'],0,10) : '') ?>">
                                                        <small>Si la ventana general ya cerró y devuelves la planeación, esta fecha será obligatoria. El docente podrá corregir hasta las 23:59 del día indicado.</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer PlaneacionReviewFooter SgceModalFooter"><button type="button" class="PlaneacionReviewCancel SgceBtnCancel SgceModalButton SgceModalButton--cancel" data-bs-dismiss="modal"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Cancelar</button><button type="submit" name="RevisarPlaneacion" value="1" class="PlaneacionReviewSave SgceBtnSave SgceModalButton SgceModalButton--save"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar revisión</button></div>
                                    </form></div>
                                </div>
                                <div class="modal fade SgceModal" id="ModalHistorialAdmin<?= (int)$R['Id'] ?>" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="PlaneacionHistorialTitulo<?= (int)$R['Id'] ?>" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered SgceModalDialog"><div class="modal-content PlaneacionHistoryModal SgceModalContent">
                                        <div class="modal-header PlaneacionHistoryHeader SgceModalHeader"><span class="PlaneacionHistoryIcon SgceModalIcon" aria-hidden="true"><i class="fa-solid fa-clock-rotate-left"></i></span><div class="SgceModalHeading"><span class="SgceModalEyebrow">Planeaciones</span><h5 class="modal-title SgceModalTitle" id="PlaneacionHistorialTitulo<?= (int)$R['Id'] ?>">Historial de entregas</h5><span class="SgceModalContext" title="<?= HPlanAdmin($C['NombreCompleto'] . ' · ' . $C['MateriaNombre']) ?>"><?= HPlanAdmin($C['NombreCompleto']) ?> · <?= HPlanAdmin($C['MateriaNombre']) ?> · Planeación <?= (int)$Fila['numero'] ?></span></div><button type="button" class="SgceModalClose" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
                                        <div class="modal-body PlaneacionHistoryList SgceModalBody">
                                        <?php foreach($HistorialFila as $IndiceVersion => $VersionHist): ?>
                                            <article class="PlaneacionHistoryItem <?= PlanAdminEstadoClase((string)$VersionHist['Estado']) ?>">
                                                <div class="PlaneacionHistoryItemHead"><strong>Versión <?= (int)$VersionHist['VersionArchivo'] ?></strong><span class="PlaneacionEstadoBadge <?= PlanAdminEstadoClase((string)$VersionHist['Estado']) ?>"><?= HPlanAdmin($VersionHist['Estado'] === 'SUBIDA' ? 'EN REVISIÓN' : $VersionHist['Estado']) ?></span><time><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= HPlanAdmin(date('d/m/Y H:i', strtotime((string)$VersionHist['FechaSubida']))) ?></time></div>
                                                <div class="PlaneacionHistoryMeta"><span><i class="fa-solid fa-user-check" aria-hidden="true"></i> <strong>Revisor:</strong> <?= HPlanAdmin($VersionHist['RevisorNombre'] ?? '—') ?></span><span><i class="fa-solid fa-file-lines" aria-hidden="true"></i> <?= HPlanAdmin($VersionHist['ArchivoOriginal']) ?></span><a class="BtnPlaneacionDownload" href="DescargarPlaneacion.php?VersionId=<?= (int)$VersionHist['Id'] ?>"><i class="fa-solid fa-download" aria-hidden="true"></i> Descargar</a></div>
                                                <?php if(!empty($VersionHist['NotaRevision'])): ?><details class="PlaneacionHistoryDetails" <?= $IndiceVersion === 0 ? 'open' : '' ?>><summary>Ver observaciones de revisión</summary><div class="PlaneacionHistoryNote"><?= HPlanAdmin($VersionHist['NotaRevision']) ?></div></details><?php endif; ?>
                                            </article>
                                        <?php endforeach; ?>
                                        <?php if (!$HistorialFila): ?><div class="SgceModalEmpty"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i><p>No hay versiones registradas para esta planeación.</p></div><?php endif; ?>
                                        </div>
                                        <div class="SgceModalFooter"><button type="button" class="SgceModalButton SgceModalButton--cancel" data-bs-dismiss="modal"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Cerrar</button></div>
                                    </div></div>
                                </div>
                            <?php else: ?>
                                <span class="text-muted">Sin archivo</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($Filas)): ?><tr class="PlaneacionesEmptyRow"><td colspan="5" class="text-center fw-bold text-muted py-4">No hay registros con los filtros seleccionados.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="PlaneacionesPagerWrap mt-3">
            <?= SgceRenderPager('PagPlan', $PaginaPlaneaciones, $TotalFilas, $PorPaginaPlaneaciones, ['MaestroId' => $FiltroMaestro, 'GrupoId' => $FiltroGrupo, 'Materia' => $FiltroMateria, 'Estado' => $FiltroEstado, 'Numero' => $FiltroNumero]) ?>
        </div>
    </section>
</div>
<?= SgceLayoutSharedJs(['assets/js/admin/AdminSearchableSelects.js', 'assets/js/PlaneacionesAdmin.js', 'assets/js/shared/fecha.js']) ?>
</body>
</html>
