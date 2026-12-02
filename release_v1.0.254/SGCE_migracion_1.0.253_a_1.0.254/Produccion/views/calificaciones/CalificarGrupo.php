<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html><html lang="es"><head>
<?= SgceLayoutHeadBase('SGCE | Evaluar Grupo', $Pdo, ['assets/css/calificar-botones-metalicos.css', 'assets/css/calendario-academico.css', 'assets/css/captura-excel.css', 'assets/css/modules/area-docente.css']) ?>
</head><body><main class="SgcePageWrap SgceModuleWrap SgceDocenteShell">
<?php require __DIR__ . '/partials/Header.php'; ?>
<?php require __DIR__ . '/partials/Resumen.php'; ?>
<?php require __DIR__ . '/partials/Alertas.php'; ?>
<?php require dirname(__DIR__) . '/shared/CapturaExcel.php'; ?>
<?php require __DIR__ . '/partials/Formulario.php'; ?>
</main>
<?= SgceLayoutSharedJs(['assets/js/shared/file-picker.js', 'assets/js/shared/captura-web.js', 'assets/js/Calificar.js'], true, true) ?></body></html>
