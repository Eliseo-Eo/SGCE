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

    if (isset($_POST['GuardarAjustesCalendario'])) {
        try {
            $CalendarioActivo = isset($_POST['CalendarioCalificacionesActivo']) ? '1' : '0';
            SgceGuardarConfiguracion($Pdo, [
                'CalendarioCalificacionesActivo'=>$CalendarioActivo,
            ]);
            RegistrarBitacora($Pdo, $UserSession, 'CONFIGURAR_CALENDARIO_ACADEMICO', 'ConfiguracionSistema', null, 'CALIFICACIONES=' . $CalendarioActivo);
            $_SESSION['MensajePeriodos'] = 'Configuración del calendario académico guardada correctamente.';
        } catch (Throwable $E) {
            $_SESSION['MensajePeriodos'] = 'No se pudo activar la configuración: ' . $E->getMessage();
        }
        header('Location: PeriodosAdmin.php');
        exit;
    }

    if (isset($_POST['GuardarVentanaCalificaciones'])) {
        $PeriodoVentanaId = (int)($_POST['PeriodoId'] ?? 0);
        $CicloVentanaId = (int)($_POST['CicloId'] ?? 0);
        $OfertaVentanaId = (int)($_POST['OfertaId'] ?? 0);
        try {
            SgceCalificacionesVentanaGuardar(
                $Pdo, $CicloVentanaId, $OfertaVentanaId, $PeriodoVentanaId,
                trim((string)($_POST['FechaApertura'] ?? '')),
                trim((string)($_POST['FechaCierre'] ?? '')),
                (int)$UserSession['Id']
            );
            RegistrarBitacora($Pdo, $UserSession, 'GUARDAR_VENTANA_CALIFICACIONES', 'PeriodosEvaluacion', $PeriodoVentanaId, 'VENTANA DE CAPTURA ACTUALIZADA');
            $_SESSION['MensajePeriodos'] = 'Ventana de calificaciones guardada correctamente.';
        } catch (Throwable $E) {
            $_SESSION['MensajePeriodos'] = 'No se pudo guardar la ventana: ' . $E->getMessage();
        }
        header('Location: PeriodosAdmin.php');
        exit;
    }

    if (isset($_POST['EliminarVentanaCalificaciones'])) {
        $PeriodoVentanaId = (int)($_POST['PeriodoId'] ?? 0);
        try {
            SgceCalificacionesVentanaEliminar($Pdo, (int)($_POST['CicloId'] ?? 0), (int)($_POST['OfertaId'] ?? 0), $PeriodoVentanaId);
            RegistrarBitacora($Pdo, $UserSession, 'ELIMINAR_VENTANA_CALIFICACIONES', 'PeriodosEvaluacion', $PeriodoVentanaId, 'VENTANA DE CAPTURA ELIMINADA');
            $_SESSION['MensajePeriodos'] = 'Ventana eliminada. El periodo quedará bloqueado si el control está activo.';
        } catch (Throwable $E) {
            $_SESSION['MensajePeriodos'] = 'No se pudo eliminar la ventana: ' . $E->getMessage();
        }
        header('Location: PeriodosAdmin.php');
        exit;
    }

    if (isset($_POST['AltaCiclo'])) {
        $Nombre = trim((string)($_POST['Nombre'] ?? ''));
        $FechaInicio = trim((string)($_POST['FechaInicio'] ?? ''));
        $FechaFin = trim((string)($_POST['FechaFin'] ?? ''));
        $Activo = isset($_POST['Activo']) ? 1 : 0;

        if ($Nombre !== '' && SgceFechaYmdValida($FechaInicio) && SgceFechaYmdValida($FechaFin)) {
            try {
                $CicloActivoAnterior = SgceCicloActivo($Pdo);
                $CicloActivoAnteriorId = (int)($CicloActivoAnterior['Id'] ?? 0);
                $Pdo->beginTransaction();
                $Stmt = $Pdo->prepare("
                INSERT INTO CiclosEscolares (Nombre, FechaInicio, FechaFin, Activo)
                VALUES (?, ?, ?, 0)
                ON DUPLICATE KEY UPDATE
                    FechaInicio = VALUES(FechaInicio),
                    FechaFin = VALUES(FechaFin)
            ");
            $Stmt->execute([$Nombre, $FechaInicio, $FechaFin]);
                $NuevoCicloId = (int)$Pdo->lastInsertId();
                if ($NuevoCicloId <= 0) {
                    $StmtCicloBuscar = $Pdo->prepare('SELECT Id FROM CiclosEscolares WHERE Nombre = ? LIMIT 1');
                    $StmtCicloBuscar->execute([$Nombre]);
                    $NuevoCicloId = (int)$StmtCicloBuscar->fetchColumn();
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
            $_SESSION['MensajePeriodos'] = 'Datos de ciclo inválidos.';
        }

        header('Location: PeriodosAdmin.php');
        exit;
    }

    if (isset($_POST['AltaPeriodo'])) {
        $CicloId = (int)($_POST['CicloId'] ?? 0);
        $OfertaId = (int)($_POST['OfertaId'] ?? 0);
        if ($OfertaId <= 0) { $Oferta = SgceOfertaActiva($Pdo); $OfertaId = (int)($Oferta['Id'] ?? 0); }
        $NombrePeriodo = function_exists('mb_strtoupper') ? mb_strtoupper(trim((string)($_POST['NombrePeriodo'] ?? '')), 'UTF-8') : strtoupper(trim((string)($_POST['NombrePeriodo'] ?? '')));
        $OrdenRaw = trim((string)($_POST['OrdenPeriodo'] ?? ''));
        if ($OrdenRaw === '') {
            $StmtOrdenAutomatico = $Pdo->prepare('SELECT COALESCE(MAX(Orden), 0) + 1 FROM PeriodosEvaluacion WHERE CicloId = ? AND OfertaId = ?');
            $StmtOrdenAutomatico->execute([$CicloId, $OfertaId]);
            $Orden = (int)$StmtOrdenAutomatico->fetchColumn();
        } else {
            $Orden = (int)$OrdenRaw;
        }
        $Orden = max(1, min(12, $Orden));
        $Activo = isset($_POST['ActivoPeriodo']) ? 1 : 0;

        if ($CicloId > 0 && $OfertaId > 0 && $NombrePeriodo !== '' && mb_strlen($NombrePeriodo, 'UTF-8') <= 80 && SgceValidarParcial($Orden)) {
            if (SgceCicloOfertaTieneCalificaciones($Pdo, $CicloId, $OfertaId)) {
                $_SESSION['MensajePeriodos'] = 'No se puede modificar la estructura de periodos porque ya existen calificaciones en ese ciclo y oferta educativa.';
                header('Location: PeriodosAdmin.php');
                exit;
            }
            $Stmt = $Pdo->prepare("INSERT INTO PeriodosEvaluacion (CicloId, OfertaId, Nombre, Orden, Activo)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE Nombre = VALUES(Nombre), Activo = VALUES(Activo)");
            $Stmt->execute([$CicloId, $OfertaId, $NombrePeriodo, $Orden, $Activo]);
            RegistrarBitacora($Pdo, $UserSession, 'GUARDAR_PERIODO_EVALUACION', 'PeriodosEvaluacion', null, $NombrePeriodo);
            $_SESSION['MensajePeriodos'] = 'Periodo guardado correctamente.';
        } else {
            $_SESSION['MensajePeriodos'] = 'Datos de periodo inválidos.';
        }

        header('Location: PeriodosAdmin.php');
        exit;
    }
}

$CiclosTodos = $Pdo->query("SELECT Id, Nombre, FechaInicio, FechaFin, Activo, FechaCreacion FROM CiclosEscolares ORDER BY FechaInicio DESC, Id DESC")->fetchAll();
$OfertaActivaPeriodos = SgceOfertaActiva($Pdo);
$OfertasPeriodos = $Pdo->query("SELECT Id, Nombre FROM OfertasEducativas WHERE Activo = 1 ORDER BY Nombre ASC")->fetchAll();

$PaginaCiclos = SgcePaginaActual('PagCiclos', 1);
$PorPaginaCiclos = 4;
[$OffsetCiclos, $LimitCiclos] = SgceLimitOffset($PaginaCiclos, $PorPaginaCiclos);
$TotalCiclos = (int)$Pdo->query("SELECT COUNT(*) FROM CiclosEscolares")->fetchColumn();
$StmtCiclos = $Pdo->prepare("SELECT Id, Nombre, FechaInicio, FechaFin, Activo, FechaCreacion FROM CiclosEscolares ORDER BY FechaInicio DESC, Id DESC LIMIT $LimitCiclos OFFSET $OffsetCiclos");
$StmtCiclos->execute();
$Ciclos = $StmtCiclos->fetchAll();

$PaginaPeriodos = SgcePaginaActual('PagPeriodos', 1);
$PorPaginaPeriodos = 3;
[$OffsetPeriodos, $LimitPeriodos] = SgceLimitOffset($PaginaPeriodos, $PorPaginaPeriodos);
$TotalPeriodos = (int)$Pdo->query("SELECT COUNT(*) FROM PeriodosEvaluacion")->fetchColumn();
$StmtPeriodos = $Pdo->prepare("\n    SELECT P.*, C.Nombre AS CicloNombre, OE.Nombre AS OfertaNombre\n    FROM PeriodosEvaluacion P\n    JOIN CiclosEscolares C ON P.CicloId = C.Id\n    LEFT JOIN OfertasEducativas OE ON OE.Id = P.OfertaId\n    ORDER BY C.FechaInicio DESC, OE.Nombre ASC, P.Orden ASC, P.Id ASC\n    LIMIT $LimitPeriodos OFFSET $OffsetPeriodos\n");
$StmtPeriodos->execute();
$Periodos = $StmtPeriodos->fetchAll();

$ConfiguracionCalendario = SgceObtenerConfiguracion($Pdo, true);
$CalendarioCalificacionesActivo = (string)($ConfiguracionCalendario['CalendarioCalificacionesActivo'] ?? '0') === '1';
$CalendarioVentanas = SgceCalificacionesCalendarioConfiguracion($Pdo, false)['Ventanas'];
$StmtCalendarioPeriodos = $Pdo->query("SELECT P.Id,P.CicloId,P.OfertaId,P.Nombre,P.Orden,C.Nombre AS CicloNombre,C.FechaInicio AS CicloInicio,C.FechaFin AS CicloFin,O.Nombre AS OfertaNombre FROM PeriodosEvaluacion P INNER JOIN CiclosEscolares C ON C.Id=P.CicloId AND C.Activo=1 INNER JOIN OfertasEducativas O ON O.Id=P.OfertaId AND O.Activo=1 WHERE P.Activo=1 ORDER BY O.Nombre,P.Orden,P.Id");
$PeriodosCalendario = $StmtCalendarioPeriodos->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= SgceLayoutHeadBase('SGCE | Ciclos y periodos', $Pdo, ['assets/css/periodos-verde-metalico.css', 'assets/css/admin-paginacion-busqueda.css', 'assets/css/calendario-academico.css']) ?>
</head>
<body>
<div class="SgceModuleWrap SgcePeriodosWrap">
    <div class="Top SgcePeriodosHero">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">📅</span></div>
            <div>
                <h1>Ciclos escolares y periodos</h1>
                <p>Administra ciclos activos y periodos para separar calificaciones por evaluación.</p>
            </div>
        </div>
        <a href="Admin.php?Tab=inicio" class="SgceBtnVolverInicio" title="Volver al inicio" aria-label="Volver al inicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Volver al inicio</span></a>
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
            <span class="SgceCalendarPill <?= $CalendarioCalificacionesActivo ? 'IsOn' : 'IsOff' ?>"><?= $CalendarioCalificacionesActivo ? 'BLOQUEO ACTIVO' : 'BLOQUEO INACTIVO' ?></span>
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
                        <label>Apertura<input type="date" name="Ventanas[<?= (int)$PeriodoCalendario['Id'] ?>][FechaApertura]" min="<?= HPeriodo($PeriodoCalendario['CicloInicio']) ?>" max="<?= HPeriodo($PeriodoCalendario['CicloFin']) ?>" value="<?= HPeriodo($VentanaCalendario['FechaApertura'] ?? '') ?>"></label>
                        <label>Cierre<input type="date" name="Ventanas[<?= (int)$PeriodoCalendario['Id'] ?>][FechaCierre]" min="<?= HPeriodo($PeriodoCalendario['CicloInicio']) ?>" max="<?= HPeriodo($PeriodoCalendario['CicloFin']) ?>" value="<?= HPeriodo($VentanaCalendario['FechaCierre'] ?? '') ?>"></label>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$PeriodosCalendario): ?><div class="SgceCalendarEmpty">Primero crea y activa el ciclo, la oferta y sus periodos de evaluación.</div><?php endif; ?>
        </div>
        <?php if ($PeriodosCalendario): ?><div class="SgceCalendarUnifiedActions"><button class="btn BtnPeriodoVerdeMetalico" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar calendario y controles</button></div><?php endif; ?>
        </form>
    </section>

    <section class="SgcePeriodosGrid">
        <article class="SgcePeriodCard SgcePeriodFormCard">
            <div class="SgcePeriodCardTitle">
                <span><span class="SgceColorIcon" aria-hidden="true">🗓️</span></span>
                <div>
                    <h2>Nuevo / editar ciclo</h2>
                    <p>Registra el rango de fechas del ciclo escolar.</p>
                </div>
            </div>
            <form method="POST" class="SgcePeriodForm">
                <?= CampoCsrf() ?>
                <input type="hidden" name="AltaCiclo">

                <label class="SgceFieldLabel">Nombre del ciclo</label>
                <input name="Nombre" class="form-control" placeholder="2026-2027" required>

                <div class="SgceTwoCols">
                    <div>
                        <label class="SgceFieldLabel">Inicio</label>
                        <input type="date" name="FechaInicio" class="form-control" required>
                    </div>
                    <div>
                        <label class="SgceFieldLabel">Fin</label>
                        <input type="date" name="FechaFin" class="form-control" required>
                    </div>
                </div>

                <label class="SgceSwitch">
                    <input type="checkbox" name="Activo" checked>
                    <span></span>
                    <strong>Activo</strong>
                </label>

                <button id="BtnGuardarCicloVerdeMetalico" class="BtnPeriodoVerdeMetalico BtnVerdeMetalicoForzado w-100" type="submit"><span class="SgceColorIcon" aria-hidden="true">💾</span> Guardar ciclo</button>
            </form>
        </article>

        <article class="SgcePeriodCard SgcePeriodFormCard">
            <div class="SgcePeriodCardTitle">
                <span><span class="SgceColorIcon" aria-hidden="true">📚</span></span>
                <div>
                    <h2>Nuevo / editar periodo</h2>
                    <p>Define los periodos oficiales del ciclo escolar. Pueden ser 1 a 12 según la oferta educativa.</p>
                </div>
            </div>
            <form method="POST" class="SgcePeriodForm">
                <?= CampoCsrf() ?>
                <input type="hidden" name="AltaPeriodo">

                <div class="SgcePeriodTopGrid">
                    <div>
                        <label class="SgceFieldLabel">Ciclo</label>
                        <select name="CicloId" class="form-select" required>
                            <?php foreach ($CiclosTodos as $C): ?>
                                <option value="<?= (int)$C['Id'] ?>"><?= HPeriodo($C['Nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="SgceFieldLabel">Oferta</label>
                        <select name="OfertaId" class="form-select" required>
                            <?php foreach ($OfertasPeriodos as $O): ?>
                                <option value="<?= (int)$O['Id'] ?>"><?= HPeriodo($O['Nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="SgcePeriodNameOrderGrid">
                    <div>
                        <label class="SgceFieldLabel">Nombre del periodo</label>
                        <input name="NombrePeriodo" class="form-control InputUpper" placeholder="PARCIAL 1 / ORDINARIO" required maxlength="80">
                    </div>
                    <div>
                        <label class="SgceFieldLabel">Orden</label>
                        <input name="OrdenPeriodo" class="form-control InputDigits" placeholder="Automático" min="1" max="12" maxlength="2" inputmode="numeric">
                        <small class="SgcePeriodAutoHint">Automático si lo dejas vacío.</small>
                    </div>
                </div>

                <label class="SgceSwitch">
                    <input type="checkbox" name="ActivoPeriodo" checked>
                    <span></span>
                    <strong>Activo</strong>
                </label>

                <button id="BtnGuardarPeriodoVerdeMetalico" class="BtnPeriodoVerdeMetalico BtnVerdeMetalicoForzado SgcePeriodSubmit" type="submit"><span class="SgceColorIcon" aria-hidden="true">➕</span> Guardar periodo</button>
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
                        <tr><th>Ciclo</th><th>Fechas</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($Ciclos as $C): ?>
                            <tr>
                                <td><?= HPeriodo($C['Nombre']) ?></td>
                                <td><?= HPeriodo($C['FechaInicio']) ?> a <?= HPeriodo($C['FechaFin']) ?></td>
                                <td><span class="SgceStatusBadge <?= $C['Activo'] ? 'IsActive' : 'IsInactive' ?>"><?= $C['Activo'] ? 'ACTIVO' : 'INACTIVO' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$Ciclos): ?><tr><td colspan="3" class="text-center text-muted py-3">No hay ciclos registrados.</td></tr><?php endif; ?>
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
                        <tr><th>Ciclo</th><th>Oferta</th><th>Periodo</th><th>Orden</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($Periodos as $P): ?>
                            <tr>
                                <td><?= HPeriodo($P['CicloNombre']) ?></td>
                                <td><?= HPeriodo($P['OfertaNombre'] ?? 'GENERAL') ?></td>
                                <td><?= HPeriodo($P['Nombre']) ?></td>
                                <td><?= (int)$P['Orden'] ?></td>
                                <td><span class="SgceStatusBadge <?= $P['Activo'] ? 'IsActive' : 'IsInactive' ?>"><?= $P['Activo'] ? 'ACTIVO' : 'INACTIVO' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$Periodos): ?><tr><td colspan="5" class="text-center text-muted py-3">No hay periodos registrados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?= SgceRenderPager('PagPeriodos', $PaginaPeriodos, $TotalPeriodos, $PorPaginaPeriodos) ?>
        </article>
    </section>
</div>
<?= SgceLayoutSharedJs() ?>
</body>
</html>
