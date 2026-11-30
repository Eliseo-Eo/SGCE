<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceLayoutFaviconTags(): string {
    return "    <link rel=\"icon\" type=\"image/x-icon\" href=\"assets/media/img/favicon.ico\">\n" .
           "    <link rel=\"shortcut icon\" type=\"image/x-icon\" href=\"assets/media/img/favicon.ico\">\n" .
           "    <link rel=\"apple-touch-icon\" href=\"assets/media/img/favicon.png\">";
}


function SgceLayoutPreloadTags(): string {
    $Recursos = [
        ['assets/vendor/poppins/5.0.8/files/poppins-latin-400-normal.woff2', 'font', 'font/woff2'],
        ['assets/vendor/fontawesome/6.5.2/webfonts/fa-solid-900.woff2', 'font', 'font/woff2'],
    ];
    $Tags = [];
    foreach ($Recursos as $Recurso) {
        [$Ruta, $As, $Tipo] = $Recurso;
        // La precarga debe usar la misma URL declarada en @font-face.
        $Url = htmlspecialchars($Ruta, ENT_QUOTES, 'UTF-8');
        $Tags[] = '<link rel="preload" href="' . $Url . '" as="' . $As . '" type="' . $Tipo . '" crossorigin>';
    }
    return implode("\n", $Tags);
}

function SgceLayoutMetaDescription(string $Descripcion = ''): string {
    $Texto = trim($Descripcion) !== ''
        ? trim($Descripcion)
        : 'Sistema Gestor de Control Escolar para administración escolar, asistencia, calificaciones, reportes y seguimiento académico.';
    return '<meta name="description" content="' . htmlspecialchars($Texto, ENT_QUOTES, 'UTF-8') . '">';
}

function SgceLayoutCdnCssTags(bool $ConBootstrap = true, bool $ConFontAwesome = true, bool $ConPoppins = true): string {
    $Tags = [];
    if ($ConBootstrap) { $Tags[] = SgceCss('assets/vendor/bootstrap/5.3.3/css/bootstrap.min.css'); }
    if ($ConFontAwesome) { $Tags[] = SgceCss('assets/vendor/fontawesome/6.5.2/css/all.min.css'); }
    if ($ConPoppins) { $Tags[] = SgceCss('assets/vendor/poppins/5.0.8/poppins-local.css'); }
    return implode("\n", $Tags);
}

function SgceLayoutCdnJsTags(bool $ConBootstrap = true): string {
    return $ConBootstrap ? SgceJs('assets/vendor/bootstrap/5.3.3/js/bootstrap.bundle.min.js') : '';
}

function SgceLayoutNormalizarAssets(array $Assets): array {
    $Normalizados = [];
    foreach ($Assets as $Asset) {
        $Asset = trim((string)$Asset);
        if ($Asset === '' || isset($Normalizados[$Asset])) { continue; }
        $Normalizados[$Asset] = $Asset;
    }
    return array_values($Normalizados);
}


function SgceLayoutCssConsolidationMap(): array {
    return [
        'assets/css/admin-paginacion-busqueda.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/asignaciones-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/asistencia-botones-metalicos.css' => 'assets/css/sgce-docente-bundle.min.css',
        'assets/css/avisos-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/base/layout.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/base/motion.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/base/variables.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/calificar-botones-metalicos.css' => 'assets/css/sgce-docente-bundle.min.css',
        'assets/css/components/admin-table-layout.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/components/badges-alerts.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/components/buttons.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/components/confirm-modal.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/components/filter-bars.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/components/filters.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/components/mobile-buttons.css' => 'assets/css/sgce-responsive-bundle.min.css',
        'assets/css/components/pagination.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/components/searchable-selects.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/components/tables.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/conducta-disciplina.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/configuracion-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/consulta-publica-botones-metalicos.css' => 'assets/css/sgce-public-bundle.min.css',
        'assets/css/dashboard-colores-suaves.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/expediente-alumno.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/expedientes-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/grupos-alumnos-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/maestros-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/materias-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/migracion-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/modules/admin-motion.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/modules/asignaciones-edit-modal.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/modules/bitacora-layout.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/modules/config-users-layout.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/modules/login-motion.css' => 'assets/css/sgce-public-bundle.min.css',
        'assets/css/modules/planeaciones-admin-review-modal.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/modules/planeaciones-docente.css' => 'assets/css/sgce-docente-bundle.min.css',
        'assets/css/periodos-verde-metalico.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/planeaciones-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/reportes-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/respaldos-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/responsive/mobile-actions.css' => 'assets/css/sgce-responsive-bundle.min.css',
        'assets/css/responsive/mobile-admin.css' => 'assets/css/sgce-responsive-bundle.min.css',
        'assets/css/responsive/mobile-core.css' => 'assets/css/sgce-responsive-bundle.min.css',
        'assets/css/responsive/mobile-dashboard.css' => 'assets/css/sgce-responsive-bundle.min.css',
        'assets/css/responsive/mobile-docente.css' => 'assets/css/sgce-responsive-bundle.min.css',
        'assets/css/responsive/mobile-modals.css' => 'assets/css/sgce-responsive-bundle.min.css',
        'assets/css/responsive/mobile-public.css' => 'assets/css/sgce-responsive-bundle.min.css',
        'assets/css/sgce-admin-extra.css' => 'assets/css/sgce-admin-bundle.min.css',
        'assets/css/sgce-base.min.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/sgce-buttons.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/sgce-soft-motion.css' => 'assets/css/sgce-bundle.min.css',
        'assets/css/usuarios-botones-metalicos.css' => 'assets/css/sgce-admin-bundle.min.css',
        // Capas visuales históricas consolidadas en el Design System canónico.
        'assets/css/sgce-admin-v227.css' => 'assets/css/sgce-design-system.css',
        'assets/css/sgce-admin-v228.css' => 'assets/css/sgce-design-system.css',
        'assets/css/sgce-ux-v229.css' => 'assets/css/sgce-design-system.css',
    ];
}

function SgceLayoutNormalizarCssConsolidado(array $Assets): array {
    $Mapa = SgceLayoutCssConsolidationMap();
    $Normalizados = [];
    foreach ($Assets as $Asset) {
        $Asset = trim((string)$Asset);
        if ($Asset === '') { continue; }
        $Asset = $Mapa[$Asset] ?? $Asset;
        if (isset($Normalizados[$Asset])) { continue; }
        $Normalizados[$Asset] = $Asset;
    }
    return array_values($Normalizados);
}

function SgceLayoutCssTags(array $RutasCss): string {
    $Tags = [];
    foreach (SgceLayoutNormalizarCssConsolidado($RutasCss) as $RutaCss) { $Tags[] = SgceCss($RutaCss); }
    return implode("\n", $Tags);
}

function SgceLayoutJsTags(array $RutasJs): string {
    $Tags = [];
    foreach (SgceLayoutNormalizarAssets($RutasJs) as $RutaJs) { $Tags[] = SgceJs($RutaJs); }
    return implode("\n", $Tags);
}

function SgceLayoutCsrfScript(): string {
    if (!function_exists('ImprimirCsrfScript')) { return ''; }
    ob_start();
    ImprimirCsrfScript();
    return trim((string)ob_get_clean());
}

function SgceLayoutBaseCssList(): array {
    return [
        'assets/css/sgce-bundle.min.css',
    ];
}

function SgceLayoutResponsiveCssList(): array {
    return [
        'assets/css/sgce-responsive-bundle.min.css',
    ];
}

function SgceLayoutAdminCssList(): array {
    return [
        'assets/css/sgce-admin-bundle.min.css',
        'assets/css/sgce-reporting-ui.css',
    ];
}

function SgceLayoutBaseCss(PDO $Pdo): string {
    return SgceLayoutCssTags(SgceLayoutBaseCssList()) . "\n" . SgceEstilosTema($Pdo);
}

function SgceLayoutResponsiveCss(): string {
    return SgceLayoutCssTags(SgceLayoutResponsiveCssList());
}

function SgceLayoutHeadBase(string $Titulo, PDO $Pdo, array $CssExtra = []): string {
    $TituloSeguro = htmlspecialchars($Titulo, ENT_QUOTES, 'UTF-8');
    $CssExtraNormalizado = SgceLayoutNormalizarAssets($CssExtra);
    $Html = [];
    $Html[] = '<meta charset="UTF-8">';
    $Html[] = '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    $Html[] = SgceLayoutMetaDescription();
    $Html[] = SgceLayoutFaviconTags();
    $Html[] = SgceLayoutPreloadTags();
    $Html[] = '<title>' . $TituloSeguro . '</title>';
    $Html[] = SgceLayoutCdnCssTags();
    $Html[] = SgceLayoutBaseCss($Pdo);
    $Html[] = SgceLayoutCssTags($CssExtraNormalizado);
    $Html[] = SgceLayoutResponsiveCss();
    // Sistema de diseño canónico y ajustes consolidados de producción.
    $Html[] = SgceLayoutCssTags(['assets/css/sgce-design-system.css']);
    $Html[] = SgceLayoutCssTags(['assets/css/sgce-release.css']);
    return implode("\n", array_filter($Html, static fn($Linea) => trim((string)$Linea) !== ''));
}

function SgceLayoutAdminCss(PDO $Pdo, array $CssModulo = []): string {
    return SgceLayoutHeadBase('SGCE - Administrador', $Pdo, array_merge(SgceLayoutAdminCssList(), $CssModulo));
}

function SgceLayoutSharedJsList(): array {
    return [
        'assets/js/shared/notifications.js',
        'assets/js/shared/bootstrap-modals.js',
        'assets/js/shared/confirm-modal.js',
        'assets/js/shared/responsive-tables.js',
    ];
}

function SgceLayoutSharedJs(array $JsModulo = [], bool $ConBootstrap = true, bool $ConCsrf = false, ?array $JsCompartido = null): string {
    $Html = [];
    $Scripts = $JsCompartido ?? SgceLayoutSharedJsList();
    if ($ConBootstrap) { $Html[] = SgceLayoutCdnJsTags(true); }

    $MarcadorCsrf = $ConCsrf ? SgceLayoutCsrfScript() : '';
    if ($MarcadorCsrf !== '') {
        $Html[] = $MarcadorCsrf;
        $Scripts[] = 'assets/js/shared/csrf.js';
    }

    $MarcadorActividad = function_exists('SgceActividadMarcadorHtml') ? SgceActividadMarcadorHtml() : '';
    if ($MarcadorActividad !== '') {
        $Html[] = $MarcadorActividad;
        $Scripts[] = 'assets/js/shared/actividad.js';
    }

    $Html[] = SgceLayoutJsTags(array_merge($Scripts, $JsModulo));
    return implode("\n", array_filter($Html, static fn($Linea) => trim((string)$Linea) !== ''));
}

function SgceLayoutAdminApplicationList(string $Tab): array {
    $Editables = ['maestros', 'grupos', 'alumnos', 'materias', 'asignaciones'];
    $PaginacionCliente = ['maestros', 'grupos', 'expedientes'];
    $PaginacionServidor = ['alumnos', 'materias', 'asignaciones', 'bitacora'];
    $Scripts = [];

    if (in_array($Tab, $PaginacionCliente, true)) {
        $Scripts[] = 'assets/js/admin/AdminUtils.js';
    }
    if (in_array($Tab, ['grupos', 'alumnos', 'asignaciones', 'bitacora', 'expedientes'], true)) {
        $Scripts[] = 'assets/js/admin/AdminTableLayout.js';
    }
    if (in_array($Tab, $Editables, true)) {
        $Scripts[] = 'assets/js/shared/file-picker.js';
        $Scripts[] = 'assets/js/admin/AdminEditModals.js';
    }
    if ($Tab !== 'inicio') {
        $Scripts[] = 'assets/js/admin/AdminInputs.js';
        $Scripts[] = 'assets/js/admin/AdminCore.js';
    }
    if (in_array($Tab, ['grupos', 'alumnos', 'materias', 'asignaciones', 'expedientes', 'bitacora'], true)) {
        $Scripts[] = 'assets/js/admin/AdminSearchableSelects.js';
    }
    if (in_array($Tab, $PaginacionCliente, true)) {
        $Scripts[] = 'assets/js/admin/AdminClientPagination.js';
    }
    if (in_array($Tab, $PaginacionServidor, true)) {
        $Scripts[] = 'assets/js/admin/AdminServerFilters.js';
    }
    if (in_array($Tab, [...$Editables, 'bitacora'], true)) {
        $Scripts[] = 'assets/js/admin/AdminReportExports.js';
    }
    return $Scripts;
}

function SgceLayoutAdminAppJs(string $Tab): string {
    return SgceLayoutSharedJs(SgceLayoutAdminApplicationList($Tab), true, $Tab !== 'inicio');
}
