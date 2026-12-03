<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit; }

$TotalesEstado = array_fill_keys(array_keys($EtiquetasEstado), 0);
foreach ($Resultados as $Comprobaciones) {
    foreach ($Comprobaciones as $Comprobacion) {
        $TotalesEstado[$Comprobacion['estado']]++;
    }
}
$Php = array_filter($Resultados['PHP'], static fn($Item) => !str_starts_with($Item['verificacion'], 'Extensión '));
$Extensiones = array_diff_key($Resultados['PHP'], $Php);
$ExtensionesActivas = count(array_filter($Extensiones, static fn($Item) => $Item['estado'] === 'verde'));
$MostrarFilas = static function (array $Comprobaciones, bool $NombresExtension = false) use ($EtiquetasEstado): void { ?>
    <dl class="SgceDiagnosticoLista">
        <?php foreach ($Comprobaciones as $Comprobacion): ?>
            <div class="SgceDiagnosticoFila">
                <dt><?= HGlobal($NombresExtension ? substr($Comprobacion['verificacion'], strlen('Extensión ')) : $Comprobacion['verificacion']) ?></dt>
                <dd class="SgceDiagnosticoResultado"><?= HGlobal($Comprobacion['resultado']) ?></dd>
                <dd class="SgceDiagnosticoEstado SgceDiagnosticoEstado--<?= HGlobal($Comprobacion['estado']) ?>"><?= HGlobal($EtiquetasEstado[$Comprobacion['estado']]) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
<?php };
?>
<!doctype html>
<html lang="es">
<head>
    <?= SgceLayoutHeadBase('Diagnóstico del servidor | SGCE', $Pdo, ['assets/css/sgce-reporting-ui.css', 'assets/css/sgce-diagnostico.css']) ?>
</head>
<body class="SgceConfigPage">
<main class="SgcePageWrap SgceModuleWrap container-fluid px-4 py-4">
    <section class="SgceHero mb-4">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><i class="fa-solid fa-stethoscope" aria-hidden="true"></i></div>
            <div>
                <h1>Diagnóstico del servidor</h1>
                <p>Estado de SGCE, PHP, la base de datos y las tareas programadas.</p>
            </div>
        </div>
        <div class="SgceHeroActions SgceDiagnosticoAcciones">
            <details class="SgceDiagnosticoExportar">
                <summary class="SgceReportExportTrigger"><i class="fa-solid fa-file-export" aria-hidden="true"></i><span>Exportar</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
                <ul class="SgceDiagnosticoMenu" aria-label="Formatos de exportación">
                    <?php foreach ([
                        ['excel', 'Excel', 'fa-file-excel', 'Exportar Excel'],
                        ['pdf', 'Pdf', 'fa-file-pdf', 'Exportar PDF'],
                        ['json', 'Json', 'fa-file-code', 'Exportar JSON'],
                        ['imprimir', 'Imprimir', 'fa-print', 'Imprimir'],
                    ] as [$Formato, $Estilo, $Icono, $Etiqueta]): ?>
                        <li><a class="SgceReportExportOption SgceReportExport<?= HGlobal($Estilo) ?>" href="?DiagnosticoServidor=<?= HGlobal($Formato) ?>"<?= $Formato === 'imprimir' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                            <span class="SgceReportExportOptionIcon"><i class="fa-solid <?= HGlobal($Icono) ?>" aria-hidden="true"></i></span>
                            <span class="SgceReportExportOptionText"><strong><?= HGlobal($Etiqueta) ?></strong></span>
                        </a></li>
                    <?php endforeach; ?>
                </ul>
            </details>
            <a href="ConfiguracionAdmin.php" class="SgceBtnVolverInicio"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>Volver a configuración</span></a>
        </div>
    </section>

    <ul class="SgceDiagnosticoResumen" aria-label="Resumen de comprobaciones">
        <?php foreach ($EtiquetasEstado as $Estado => $Etiqueta): ?>
            <li class="SgceDiagnosticoEstado--<?= HGlobal($Estado) ?>"><strong><?= $TotalesEstado[$Estado] ?></strong><span><?= HGlobal($Etiqueta) ?></span></li>
        <?php endforeach; ?>
    </ul>

    <div class="SgceDiagnosticoGrupos">
        <?php foreach (['Tareas programadas', 'Rendimiento', 'SGCE', 'Base de datos'] as $Grupo): ?>
            <section class="SgceDiagnosticoGrupo">
                <h2><?= HGlobal($Grupo) ?></h2>
                <?php if (isset($Resultados[$Grupo])): ?>
                    <?php $MostrarFilas($Resultados[$Grupo]); ?>
                <?php else: ?>
                    <p>Sin comprobaciones registradas.</p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>

    <h2 class="SgceDiagnosticoSeccion">Detalle técnico</h2>
    <div class="SgceDiagnosticoGrupos">
        <section class="SgceDiagnosticoGrupo">
            <h3>PHP</h3>
            <?php $MostrarFilas($Php); ?>
            <details class="SgceDiagnosticoExtensiones"<?= $ExtensionesActivas < count($Extensiones) ? ' open' : '' ?>>
                <summary>Extensiones · <?= $ExtensionesActivas ?> de <?= count($Extensiones) ?> disponibles</summary>
                <?php $MostrarFilas($Extensiones, true); ?>
            </details>
        </section>
        <section class="SgceDiagnosticoGrupo">
            <h3>Límites efectivos</h3>
            <?php $MostrarFilas($Resultados['Límites efectivos']); ?>
        </section>
        <?php foreach (['Carga de archivos', 'Recursos del entorno'] as $Grupo): ?>
            <section class="SgceDiagnosticoGrupo">
                <h3><?= HGlobal($Grupo) ?></h3>
                <?php $MostrarFilas($Resultados[$Grupo]); ?>
            </section>
        <?php endforeach; ?>
    </div>
</main>
</body>
</html>
