<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/migracion/MigracionService.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'periodos', 'Solo el administrador puede modificar ciclos y periodos.');

function HPeriodo($Texto) {
    return htmlspecialchars((string)$Texto, ENT_QUOTES, 'UTF-8');
}

$Mensaje = $_SESSION['MensajePeriodos'] ?? '';
unset($_SESSION['MensajePeriodos']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    RequerirCsrfPost();

    if (isset($_POST['GuardarCalendarioCompleto'])) {
        try {
            $ResultadoCalendario=SgceCalificacionesCalendarioGuardarCompleto($Pdo,is_array($_POST['Ventanas']??null)?$_POST['Ventanas']:[],isset($_POST['CalendarioCalificacionesActivo']),(int)$UserSession['Id']);
            RegistrarBitacora($Pdo,$UserSession,'CONFIGURAR_CALENDARIO_ACADEMICO','ConfiguracionSistema',null,'PERIODOS='.$ResultadoCalendario['Periodos'].'; CONFIGURADOS='.$ResultadoCalendario['Configurados'].'; SIN_CALENDARIO='.$ResultadoCalendario['SinCalendario'].'; ACTIVO='.(isset($_POST['CalendarioCalificacionesActivo'])?'1':'0'));
            $_SESSION['MensajePeriodos']='Calendario y control de captura guardados en una sola operación. Periodos configurados: '.$ResultadoCalendario['Configurados'].'; sin calendario: '.$ResultadoCalendario['SinCalendario'].'.';
        } catch(Throwable $E){$_SESSION['MensajePeriodos']='No se pudo guardar el calendario: '.$E->getMessage();}
        header('Location: PeriodosAdmin.php'); exit;
    }

    if (isset($_POST['AltaCiclo'])) {
        $Nombre = trim((string)($_POST['Nombre'] ?? ''));
        $FechaInicio = trim((string)($_POST['FechaInicio'] ?? ''));
        $FechaFin = trim((string)($_POST['FechaFin'] ?? ''));
        $Activo = isset($_POST['Activo']) ? 1 : 0;

        if ($Nombre !== '' && SgceFechaYmdValida($FechaInicio) && SgceFechaYmdValida($FechaFin) && $FechaFin >= $FechaInicio) {
            try {
                $CicloActivoAnterior = SgceCicloActivo($Pdo);
                $CicloActivoAnteriorId = (int)($CicloActivoAnterior['Id'] ?? 0);
                $Pdo->beginTransaction();
                $NuevoCicloId = (int)($_POST['EditarCiclo'] ?? 0);
                if ($NuevoCicloId) {
                    $Buscar = $Pdo->prepare('SELECT Activo FROM CiclosEscolares WHERE Id = ? FOR UPDATE');
                    $Buscar->execute([$NuevoCicloId]);
                    $Estado = $Buscar->fetchColumn();
                    if ($Estado === false) { throw new RuntimeException('El ciclo ya no existe.'); }
                    if ($Estado) { $Activo = 1; }
                    $Stmt = $Pdo->prepare('UPDATE CiclosEscolares SET Nombre=?, FechaInicio=?, FechaFin=? WHERE Id=?');
                    $Stmt->execute([$Nombre, $FechaInicio, $FechaFin, $NuevoCicloId]);
                } else {
                    $Stmt = $Pdo->prepare('INSERT INTO CiclosEscolares (Nombre, FechaInicio, FechaFin, Activo) VALUES (?, ?, ?, 0)');
                    $Stmt->execute([$Nombre, $FechaInicio, $FechaFin]);
                    $NuevoCicloId = (int)$Pdo->lastInsertId();
                }
                $PeriodosCopiadosTexto = '';
                if ($Activo === 1 && $NuevoCicloId > 0) {
                    SgceActivarCicloUnico($Pdo, $NuevoCicloId);
                    if ($CicloActivoAnteriorId > 0 && $CicloActivoAnteriorId !== $NuevoCicloId) {
                        try {
                            $CopiaPeriodos = SgceMigracionCopiarPeriodosDesdeOrigen($Pdo, $CicloActivoAnteriorId, $NuevoCicloId);
                            $TotalCopiados = (int)$CopiaPeriodos['Creados'] + (int)$CopiaPeriodos['Actualizados'];
                            if ($TotalCopiados > 0) { $PeriodosCopiadosTexto = ' Periodos copiados automáticamente: ' . $TotalCopiados . '.'; }
                        } catch (Throwable $EPeriodos) {
                            $PeriodosCopiadosTexto = ' No se pudieron copiar periodos automáticamente: ' . $EPeriodos->getMessage();
                        }
                    }
                }
                RegistrarBitacora($Pdo, $UserSession, 'GUARDAR_CICLO_ESCOLAR', 'CiclosEscolares', $NuevoCicloId, $Nombre . $PeriodosCopiadosTexto);
                $Pdo->commit();
                $_SESSION['MensajePeriodos'] = 'Ciclo escolar guardado correctamente.' . $PeriodosCopiadosTexto;
            } catch (Throwable $E) {
                if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
                $_SESSION['MensajePeriodos'] = 'No se pudo guardar el ciclo escolar: ' . $E->getMessage();
            }
        } else {
            $_SESSION['MensajePeriodos'] = 'Revisa el nombre y las fechas. El fin del ciclo debe ser igual o posterior al inicio.';
        }

        header('Location: PeriodosAdmin.php');
        exit;
    }

    if (isset($_POST['AltaPeriodo'])) {
        $CicloId = (int)($_POST['CicloId'] ?? 0);
        $OfertaId = (int)($_POST['OfertaId'] ?? 0);
        if ($OfertaId <= 0 && empty($_POST['EditarPeriodo'])) { $Oferta = SgceOfertaActiva($Pdo); $OfertaId = (int)($Oferta['Id'] ?? 0); }
        $NombrePeriodo = function_exists('mb_strtoupper') ? mb_strtoupper(trim((string)($_POST['NombrePeriodo'] ?? '')), 'UTF-8') : strtoupper(trim((string)($_POST['NombrePeriodo'] ?? '')));
        $OrdenRaw = trim((string)($_POST['OrdenPeriodo'] ?? ''));
        $PeriodoId = (int)($_POST['EditarPeriodo'] ?? 0);
        try {
            $Pdo->beginTransaction();
            if ($PeriodoId) {
                $Buscar = $Pdo->prepare('SELECT CicloId, OfertaId FROM PeriodosEvaluacion WHERE Id=? FOR UPDATE');
                $Buscar->execute([$PeriodoId]);
                $Origen = $Buscar->fetch();
                if (!$Origen) { throw new RuntimeException('El periodo ya no existe.'); }
                $CicloId = (int)$Origen['CicloId'];
                $OfertaId = (int)$Origen['OfertaId'];
            }
            if (!$CicloId || !$OfertaId || $NombrePeriodo === '' || mb_strlen($NombrePeriodo, 'UTF-8') > 80) {
                throw new RuntimeException('Revisa el ciclo, la oferta y el nombre del periodo.');
            }
            if (SgceCicloOfertaTieneCalificaciones($Pdo, $CicloId, $OfertaId)) {
                throw new RuntimeException('La estructura está protegida porque este ciclo y oferta ya tienen calificaciones.');
            }
            $Buscar = $Pdo->prepare('SELECT Orden FROM PeriodosEvaluacion WHERE CicloId=? AND OfertaId=? AND Id<>? ORDER BY Orden FOR UPDATE');
            $Buscar->execute([$CicloId, $OfertaId, $PeriodoId]);
            $Disponibles = array_diff(range(1, 12), $Buscar->fetchAll(PDO::FETCH_COLUMN));
            if (!$Disponibles) { throw new RuntimeException('Ya hay 12 periodos registrados.'); }
            $Orden = $OrdenRaw === '' ? min($Disponibles) : filter_var($OrdenRaw, FILTER_VALIDATE_INT);
            if (!in_array($Orden, $Disponibles, true)) { throw new RuntimeException('Elige un orden disponible del 1 al 12.'); }
            $Activo = isset($_POST['ActivoPeriodo']) ? 1 : 0;
            if ($PeriodoId) {
                $Stmt = $Pdo->prepare('UPDATE PeriodosEvaluacion SET Nombre=?, Orden=?, Activo=? WHERE Id=?');
                $Stmt->execute([$NombrePeriodo, $Orden, $Activo, $PeriodoId]);
            } else {
                $Stmt = $Pdo->prepare('INSERT INTO PeriodosEvaluacion (CicloId, OfertaId, Nombre, Orden, Activo) VALUES (?, ?, ?, ?, ?)');
                $Stmt->execute([$CicloId, $OfertaId, $NombrePeriodo, $Orden, $Activo]);
                $PeriodoId = (int)$Pdo->lastInsertId();
            }
            RegistrarBitacora($Pdo, $UserSession, 'GUARDAR_PERIODO_EVALUACION', 'PeriodosEvaluacion', $PeriodoId, $NombrePeriodo);
            $Pdo->commit();
            $_SESSION['MensajePeriodos'] = 'Periodo guardado correctamente.';
        } catch (Throwable $E) {
            if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
            $_SESSION['MensajePeriodos'] = $E instanceof PDOException ? 'No se pudo guardar. Comprueba que el nombre y el orden estén disponibles.' : $E->getMessage();
        }

        header('Location: PeriodosAdmin.php');
        exit;
    }
}

$CiclosTodos = $Pdo->query("SELECT Id, Nombre, FechaInicio, FechaFin, Activo, FechaCreacion FROM CiclosEscolares ORDER BY FechaInicio DESC, Id DESC")->fetchAll();
$CicloEdit = null;
$PeriodoEdit = null;
$Vigente = SgceCicloActivo($Pdo);
foreach ($CiclosTodos as $Ciclo) {
    if ((int)$Ciclo['Id'] === (int)($_GET['EditarCiclo'] ?? 0)) { $CicloEdit = $Ciclo; }
}
if (!empty($_GET['EditarPeriodo'])) {
    $Buscar = $Pdo->prepare('SELECT * FROM PeriodosEvaluacion WHERE Id=?');
    $Buscar->execute([(int)$_GET['EditarPeriodo']]);
    $PeriodoEdit = $Buscar->fetch() ?: null;
}
$OfertasPeriodos = $Pdo->prepare("SELECT Id, Nombre FROM OfertasEducativas WHERE Activo = 1 OR Id = ? ORDER BY Nombre ASC");
$OfertasPeriodos->execute([(int)($PeriodoEdit['OfertaId'] ?? 0)]);
$OfertasPeriodos = $OfertasPeriodos->fetchAll();

$PaginaCiclos = SgcePaginaActual('PagCiclos', 1);
$PorPaginaCiclos = SGCE_FILAS_POR_PAGINA_ADMIN;
$TotalCiclos = (int)$Pdo->query("SELECT COUNT(*) FROM CiclosEscolares")->fetchColumn();
$PaginaCiclos = SgcePaginaAcotada($PaginaCiclos, $TotalCiclos, $PorPaginaCiclos);
[$OffsetCiclos, $LimitCiclos] = SgceLimitOffset($PaginaCiclos, $PorPaginaCiclos);
$StmtCiclos = $Pdo->prepare("SELECT Id, Nombre, FechaInicio, FechaFin, Activo, FechaCreacion FROM CiclosEscolares ORDER BY FechaInicio DESC, Id DESC LIMIT $LimitCiclos OFFSET $OffsetCiclos");
$StmtCiclos->execute();
$Ciclos = $StmtCiclos->fetchAll();

$PaginaPeriodos = SgcePaginaActual('PagPeriodos', 1);
$PorPaginaPeriodos = SGCE_FILAS_POR_PAGINA_ADMIN;
$TotalPeriodos = (int)$Pdo->query("SELECT COUNT(*) FROM PeriodosEvaluacion")->fetchColumn();
$PaginaPeriodos = SgcePaginaAcotada($PaginaPeriodos, $TotalPeriodos, $PorPaginaPeriodos);
[$OffsetPeriodos, $LimitPeriodos] = SgceLimitOffset($PaginaPeriodos, $PorPaginaPeriodos);
$StmtPeriodos = $Pdo->prepare("\n    SELECT P.*, C.Nombre AS CicloNombre, OE.Nombre AS OfertaNombre\n    FROM PeriodosEvaluacion P\n    JOIN CiclosEscolares C ON P.CicloId = C.Id\n    LEFT JOIN OfertasEducativas OE ON OE.Id = P.OfertaId\n    ORDER BY C.FechaInicio DESC, OE.Nombre ASC, P.Orden ASC, P.Id ASC\n    LIMIT $LimitPeriodos OFFSET $OffsetPeriodos\n");
$StmtPeriodos->execute();
$Periodos = $StmtPeriodos->fetchAll();

$ProteccionPeriodos = [];
foreach ($Periodos as $PeriodoRegistrado) {
    $IdCiclo = (int)$PeriodoRegistrado['CicloId'];
    $IdOferta = (int)$PeriodoRegistrado['OfertaId'];
    $ProteccionPeriodos[$IdCiclo][$IdOferta] ??= SgceCicloOfertaTieneCalificaciones($Pdo, $IdCiclo, $IdOferta);
}

$ConfiguracionCalendario = SgceCalificacionesCalendarioConfiguracion($Pdo);
$CalendarioCalificacionesActivo = $ConfiguracionCalendario['Activo'];
$CalendarioVentanas = $ConfiguracionCalendario['Ventanas'];
$StmtCalendarioPeriodos = $Pdo->query("SELECT P.Id,P.CicloId,P.OfertaId,P.Nombre,P.Orden,C.Nombre AS CicloNombre,C.FechaInicio AS CicloInicio,C.FechaFin AS CicloFin,O.Nombre AS OfertaNombre FROM PeriodosEvaluacion P INNER JOIN CiclosEscolares C ON C.Id=P.CicloId AND C.Activo=1 INNER JOIN OfertasEducativas O ON O.Id=P.OfertaId AND O.Activo=1 WHERE P.Activo=1 ORDER BY O.Nombre,P.Orden,P.Id");
$PeriodosCalendario = $StmtCalendarioPeriodos->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require_once dirname(__DIR__) . '/includes/SGCE_IconosPanel.php'; ?><?= SgceHeadConIconosPanel(SgceLayoutHeadBase('SGCE | Ciclos y periodos', $Pdo, ['assets/css/periodos-verde-metalico.css', 'assets/css/admin-paginacion-busqueda.css', 'assets/css/calendario-academico.css', 'assets/css/periodos-acciones.css'])) ?>
</head>
<body>
<div id="PanelPeriodos" class="SgceModuleWrap SgceAdminShell SgcePeriodosWrap">
    <div class="SgceHero SgcePeriodosHero">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">📅</span></div>
            <div>
                <h1>Ciclos escolares y periodos</h1>
                <p>Administra ciclos activos y periodos para separar calificaciones por evaluación.</p>
            </div>
        </div>
        <div class="SgceHeroActions"><a href="Admin.php?Tab=inicio" class="SgceBtnVolverInicio" title="Volver al inicio" aria-label="Volver al inicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Volver al inicio</span></a></div>
    </div>

    <?php if ($Mensaje): ?>
        <div class="SgceNoticeInfo"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span><?= HPeriodo($Mensaje) ?></span></div>
    <?php endif; ?>

    <section class="SgceAcademicCalendar" aria-labelledby="TituloCalendarioAcademico">
        <div class="SgceAcademicCalendarHead">
            <div>
                <span class="SgceEyebrow">CONTROL ACADÉMICO</span>
                <h2 id="TituloCalendarioAcademico">Calendario de calificaciones</h2>
                <p>Define cuándo pueden capturar los docentes. El bloqueo se valida también en el servidor y no puede evadirse modificando la pantalla.</p>
            </div>
            <span class="SgceCalendarPill <?= $CalendarioCalificacionesActivo ? 'IsOn' : 'IsOff' ?>"><?= $CalendarioCalificacionesActivo ? 'Captura restringida por fechas' : 'Captura sin restricción de fechas' ?></span>
        </div>

        <form method="POST" class="SgceCalendarUnifiedForm">
            <?= CampoCsrf() ?><input type="hidden" name="GuardarCalendarioCompleto" value="1">
        <div class="SgceCalendarSettings">
            <label class="SgceCalendarToggle"><input type="checkbox" name="CalendarioCalificacionesActivo" <?= $CalendarioCalificacionesActivo ? 'checked' : '' ?>><span><strong>Restringir captura por fechas</strong><small>Solo permite guardar durante una ventana abierta.</small></span></label>
            <p class="SgceCalendarSaveHint"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Deja ambas fechas en blanco si todavía no las conoces. Con el control activo, ese periodo permanecerá bloqueado.</p>
        </div>

        <div class="SgceCalendarWindows">
            <?php foreach ($PeriodosCalendario as $PeriodoCalendario):
                $ClaveCalendario = SgceCalificacionesVentanaClave((int)$PeriodoCalendario['CicloId'], (int)$PeriodoCalendario['OfertaId'], (int)$PeriodoCalendario['Id']);
                $VentanaCalendario = $CalendarioVentanas[$ClaveCalendario] ?? null;
                $EstadoCalendario = SgceCalificacionesEtiquetaVentana($VentanaCalendario);
            ?>
                <article class="SgceCalendarWindow">
                    <div class="SgceCalendarWindowTitle"><div><strong><?= HPeriodo($PeriodoCalendario['Nombre']) ?></strong><small><?= HPeriodo($PeriodoCalendario['OfertaNombre'] . ' · ' . $PeriodoCalendario['CicloNombre']) ?></small></div><span class="SgceCalendarBadge <?= HPeriodo($EstadoCalendario['Clase']) ?>"><?= HPeriodo($EstadoCalendario['Etiqueta']) ?></span></div>
                    <div class="SgceCalendarDateForm">
                        <div><label for="PeriodoApertura<?= (int)$PeriodoCalendario['Id'] ?>">Apertura</label><input type="date" data-sgce-fecha id="PeriodoApertura<?= (int)$PeriodoCalendario['Id'] ?>" name="Ventanas[<?= (int)$PeriodoCalendario['Id'] ?>][FechaApertura]" min="<?= HPeriodo($PeriodoCalendario['CicloInicio']) ?>" max="<?= HPeriodo($PeriodoCalendario['CicloFin']) ?>" value="<?= HPeriodo($VentanaCalendario['FechaApertura'] ?? '') ?>"></div>
                        <div><label for="PeriodoCierre<?= (int)$PeriodoCalendario['Id'] ?>">Cierre</label><input type="date" data-sgce-fecha id="PeriodoCierre<?= (int)$PeriodoCalendario['Id'] ?>" name="Ventanas[<?= (int)$PeriodoCalendario['Id'] ?>][FechaCierre]" min="<?= HPeriodo($PeriodoCalendario['CicloInicio']) ?>" max="<?= HPeriodo($PeriodoCalendario['CicloFin']) ?>" value="<?= HPeriodo($VentanaCalendario['FechaCierre'] ?? '') ?>"></div>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$PeriodosCalendario): ?><div class="SgceCalendarEmpty">Primero crea y activa el ciclo, la oferta y sus periodos de evaluación.</div><?php endif; ?>
        </div>
        <?php if ($PeriodosCalendario): ?><div class="SgceCalendarUnifiedActions"><button class="SgceSemanticBtn PeriodoAccion Guardar" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar calendario y controles</button></div><?php endif; ?>
        </form>
    </section>

    <section class="SgcePeriodosGrid">
        <article class="SgcePeriodCard SgcePeriodFormCard">
            <div class="SgcePeriodCardTitle">
                <span><span class="SgceColorIcon" aria-hidden="true">🗓️</span></span>
                <div>
                    <h2 id="formCiclo"><?= $CicloEdit ? 'Editar ciclo' : 'Nuevo ciclo' ?></h2>
                    <p>Registra el rango de fechas del ciclo escolar.</p>
                </div>
            </div>
            <form method="POST" class="SgcePeriodForm">
                <?= CampoCsrf() ?>
                <input type="hidden" name="AltaCiclo">
                <?php if ($CicloEdit): ?><input type="hidden" name="EditarCiclo" value="<?= (int)$CicloEdit['Id'] ?>"><?php endif; ?>

                <label class="SgceFieldLabel">Nombre del ciclo</label>
                <input name="Nombre" value="<?= HPeriodo($CicloEdit['Nombre'] ?? '') ?>" class="form-control" placeholder="2026-2027" required>

                <div class="SgceTwoCols">
                    <div>
                        <label class="SgceFieldLabel" for="CicloFechaInicio">Inicio</label>
                        <input type="date" data-sgce-fecha id="CicloFechaInicio" name="FechaInicio" value="<?= HPeriodo($CicloEdit['FechaInicio'] ?? '') ?>" class="form-control" required>
                    </div>
                    <div>
                        <label class="SgceFieldLabel" for="CicloFechaFin">Fin</label>
                        <input type="date" data-sgce-fecha id="CicloFechaFin" name="FechaFin" value="<?= HPeriodo($CicloEdit['FechaFin'] ?? '') ?>" class="form-control" required>
                    </div>
                </div>

                <label class="SgceSwitch">
                    <input type="checkbox" name="Activo" <?= (!$CicloEdit || $CicloEdit['Activo']) ? 'checked' : '' ?> <?= !empty($CicloEdit['Activo']) ? 'disabled' : '' ?>>
                    <span></span>
                    <strong>Activo</strong>
                </label>

                <?php if ($Vigente): ?><small>El ciclo vigente es <?= HPeriodo($Vigente['Nombre']) ?>. Activar otro ciclo lo sustituye.</small><?php endif; ?>
                <div class="AccionesFormularioPeriodo">
                    <?php if ($CicloEdit): ?><a class="PeriodoAccion Cancelar" href="PeriodosAdmin.php#formCiclo"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Cancelar edición</a><?php endif; ?>
                    <button class="SgceSemanticBtn PeriodoAccion Guardar" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar ciclo</button>
                </div>
            </form>
        </article>

        <article class="SgcePeriodCard SgcePeriodFormCard">
            <div class="SgcePeriodCardTitle">
                <span><span class="SgceColorIcon" aria-hidden="true">📚</span></span>
                <div>
                    <h2 id="formPeriodo"><?= $PeriodoEdit ? 'Editar periodo' : 'Nuevo periodo' ?></h2>
                    <p>Define los periodos oficiales del ciclo escolar. Pueden ser 1 a 12 según la oferta educativa.</p>
                </div>
            </div>
            <form method="POST" class="SgcePeriodForm">
                <?= CampoCsrf() ?>
                <input type="hidden" name="AltaPeriodo">
                <?php if ($PeriodoEdit): ?><input type="hidden" name="EditarPeriodo" value="<?= (int)$PeriodoEdit['Id'] ?>"><?php endif; ?>

                <div class="SgcePeriodTopGrid">
                    <div>
                        <label class="SgceFieldLabel">Ciclo</label>
                        <select name="CicloId" <?= $PeriodoEdit ? 'disabled' : '' ?> class="form-select" required>
                            <?php foreach ($CiclosTodos as $C): ?>
                                <option value="<?= (int)$C['Id'] ?>" <?= (int)($PeriodoEdit['CicloId'] ?? 0) === (int)$C['Id'] ? 'selected' : '' ?>><?= HPeriodo($C['Nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="SgceFieldLabel">Oferta</label>
                        <select name="OfertaId" <?= $PeriodoEdit ? 'disabled' : '' ?> class="form-select" required>
                            <?php foreach ($OfertasPeriodos as $O): ?>
                                <option value="<?= (int)$O['Id'] ?>" <?= (int)($PeriodoEdit['OfertaId'] ?? 0) === (int)$O['Id'] ? 'selected' : '' ?>><?= HPeriodo($O['Nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="SgcePeriodNameOrderGrid">
                    <div>
                        <label class="SgceFieldLabel">Nombre del periodo</label>
                        <input name="NombrePeriodo" value="<?= HPeriodo($PeriodoEdit['Nombre'] ?? '') ?>" class="form-control InputUpper" placeholder="PARCIAL 1 / ORDINARIO" required maxlength="80">
                    </div>
                    <div>
                        <label class="SgceFieldLabel">Orden</label>
                        <input name="OrdenPeriodo" value="<?= HPeriodo($PeriodoEdit['Orden'] ?? '') ?>" class="form-control InputDigits" placeholder="Automático" min="1" max="12" maxlength="2" inputmode="numeric">
                        <small class="SgcePeriodAutoHint">Automático si lo dejas vacío.</small>
                    </div>
                </div>

                <label class="SgceSwitch">
                    <input type="checkbox" name="ActivoPeriodo" <?= (!$PeriodoEdit || $PeriodoEdit['Activo']) ? 'checked' : '' ?>>
                    <span></span>
                    <strong>Activo</strong>
                </label>

                <div class="AccionesFormularioPeriodo">
                    <?php if ($PeriodoEdit): ?><a class="PeriodoAccion Cancelar" href="PeriodosAdmin.php#formPeriodo"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Cancelar edición</a><?php endif; ?>
                    <button class="SgceSemanticBtn PeriodoAccion Guardar" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar periodo</button>
                </div>
            </form>
        </article>

        <article class="SgcePeriodCard SgcePeriodTableCard">
            <div class="SgcePeriodCardTitle">
                <span><span class="SgceColorIcon" aria-hidden="true">📋</span></span>
                <div>
                    <h2>Ciclos registrados</h2>
                    <p>Consulta los ciclos disponibles en el sistema.</p>
                </div>
            </div>
            <div class="table-responsive SgcePeriodTableBox">
                <table class="table align-middle SgcePeriodTable">
                    <thead>
                        <tr><th>Ciclo</th><th>Fechas</th><th>Estado</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($Ciclos as $C): ?>
                            <tr>
                                <td><?= HPeriodo($C['Nombre']) ?></td>
                                <td><?= HPeriodo($C['FechaInicio']) ?> a <?= HPeriodo($C['FechaFin']) ?></td>
                                <td><span class="SgceStatusBadge <?= $C['Activo'] ? 'IsActive' : 'IsInactive' ?>"><?= $C['Activo'] ? 'ACTIVO' : 'INACTIVO' ?></span></td>
                                <td><a class="PeriodoAccion Editar" href="?EditarCiclo=<?= (int)$C['Id'] ?>#formCiclo"><i class="fa-solid fa-pen" aria-hidden="true"></i> Editar</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$Ciclos): ?><tr><td colspan="4" class="text-center text-muted py-3">No hay ciclos registrados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?= SgceRenderPager('PagCiclos', $PaginaCiclos, $TotalCiclos, $PorPaginaCiclos) ?>
        </article>

        <article class="SgcePeriodCard SgcePeriodTableCard">
            <div class="SgcePeriodCardTitle">
                <span><span class="SgceColorIcon" aria-hidden="true">📑</span></span>
                <div>
                    <h2>Periodos registrados</h2>
                    <p>Controla el orden y estado de cada periodo.</p>
                </div>
            </div>
            <div class="table-responsive SgcePeriodTableBox">
                <table class="table align-middle SgcePeriodTable">
                    <thead>
                        <tr><th>Ciclo</th><th>Oferta</th><th>Periodo</th><th>Orden</th><th>Estado</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($Periodos as $P): ?>
                            <tr>
                                <td><?= HPeriodo($P['CicloNombre']) ?></td>
                                <td><?= HPeriodo($P['OfertaNombre'] ?? 'GENERAL') ?></td>
                                <td><?= HPeriodo($P['Nombre']) ?></td>
                                <td><?= (int)$P['Orden'] ?></td>
                                <td><span class="SgceStatusBadge <?= $P['Activo'] ? 'IsActive' : 'IsInactive' ?>"><?= $P['Activo'] ? 'ACTIVO' : 'INACTIVO' ?></span></td>
                                <td><?php if ($ProteccionPeriodos[(int)$P['CicloId']][(int)$P['OfertaId']]): ?><small>Protegido por calificaciones</small><?php else: ?><a class="PeriodoAccion Editar" href="?EditarPeriodo=<?= (int)$P['Id'] ?>#formPeriodo"><i class="fa-solid fa-pen" aria-hidden="true"></i> Editar</a><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$Periodos): ?><tr><td colspan="6" class="text-center text-muted py-3">No hay periodos registrados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?= SgceRenderPager('PagPeriodos', $PaginaPeriodos, $TotalPeriodos, $PorPaginaPeriodos) ?>
        </article>
    </section>
</div>
<?= SgceLayoutSharedJs(['assets/js/shared/fecha.js']) ?>
</body>
</html>
