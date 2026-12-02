<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html><html lang="es"><head>
<?= SgceLayoutHeadBase('SGCE | Evaluar Grupo', $Pdo, ['assets/css/calificar-botones-metalicos.css', 'assets/css/calendario-academico.css', 'assets/css/captura-excel.css', 'assets/css/components/searchable-selects.css', 'assets/css/modules/area-docente.css']) ?>
</head><body class="SgceCalificarPage"><main class="SgcePageWrap SgceModuleWrap SgceDocenteShell">
<?php require __DIR__ . '/partials/Header.php'; ?>
<div class="Card p-3 mb-4 SgceCalificarPeriodo">
    <label class="fw-bold small text-muted" for="PeriodoIdSelect">PERIODO DE EVALUACIÓN</label>
    <select id="PeriodoIdSelect" class="form-select" data-sgce-select="neutral"
            data-sgce-search-placeholder="Buscar ciclo, trimestre o estado" data-asignacion-id="<?= (int)$AsignacionId ?>">
        <?php foreach ($PeriodosDisponibles as $Periodo): ?>
            <option value="<?= (int)$Periodo['Id'] ?>" <?= (int)$Periodo['Id'] === (int)$PeriodoId ? 'selected' : '' ?>><?= HGlobal($Periodo['CicloNombre'] . ' - ' . $Periodo['Nombre'] . ' · ' . ($EstadosPeriodosCalificar[(int)$Periodo['Id']] ?? '')) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php require __DIR__ . '/partials/Alertas.php'; ?>
<?php require __DIR__ . '/partials/Resumen.php'; ?>
<?php require __DIR__ . '/partials/Formulario.php'; ?>
<?php if ($PermitidaExcel && $Alumnos): ?>
    <?php $ExcelAbierto = $CapturaExcel['mensaje'] !== '' || $CapturaExcel['vista']
        || ($_SESSION['SgceCapturaExcelMensaje'][0] ?? null) === $ContextoExcel; ?>
    <details class="SgcePaseExcel" id="SgceCalificarExcel"<?= $ExcelAbierto ? ' open data-sgce-excel-resultado' : '' ?>>
        <summary><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Capturar calificaciones con Excel</summary>
        <?php require dirname(__DIR__) . '/shared/CapturaExcel.php'; ?>
    </details>
<?php else: ?>
    <?php require dirname(__DIR__) . '/shared/CapturaExcel.php'; ?>
<?php endif; ?>
</main>
<?= SgceLayoutSharedJs(['assets/js/admin/AdminSearchableSelects.js', 'assets/js/shared/file-picker.js', 'assets/js/shared/captura-web.js', 'assets/js/Calificar.js'], true, true) ?></body></html>
