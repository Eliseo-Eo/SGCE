<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html><html lang="es"><head>
<?= SgceLayoutHeadBase('SGCE | Pase De Lista', $Pdo, ['assets/css/asistencia-botones-metalicos.css', 'assets/css/captura-excel.css', 'assets/css/modules/area-docente.css']) ?>
</head><body class="SgcePaseListaPage">
<main class="SgcePageWrap SgceModuleWrap SgceDocenteShell">
<?php require __DIR__ . '/partials/Header.php'; ?>
<?php require __DIR__ . '/partials/FiltroFecha.php'; ?>
<?= $Mensaje ?>
<?php require __DIR__ . '/partials/AvisoExistente.php'; ?>
<?php if ($YaSeRegistro) { require __DIR__ . '/partials/Resumen.php'; } ?>
<?php require __DIR__ . '/partials/Formulario.php'; ?>
<?php if ($PermitidaExcel && $Alumnos): ?>
    <?php $ExcelAbierto = $CapturaExcel['mensaje'] !== '' || $CapturaExcel['vista']
        || ($_SESSION['SgceCapturaExcelMensaje'][0] ?? null) === $ContextoExcel; ?>
    <details class="SgcePaseExcel" id="SgcePaseExcel"<?= $ExcelAbierto ? ' open data-sgce-excel-resultado' : '' ?>>
        <summary><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Capturar asistencia con Excel</summary>
        <?php require dirname(__DIR__) . '/shared/CapturaExcel.php'; ?>
    </details>
<?php endif; ?>
</main>
<?= SgceLayoutSharedJs(['assets/js/admin/AdminSearchableSelects.js', 'assets/js/shared/file-picker.js', 'assets/js/shared/captura-web.js', 'assets/js/Asistencia.js', 'assets/js/shared/fecha.js'], true, true) ?>
</body></html>
