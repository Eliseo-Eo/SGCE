<?php if (!defined('SGCE_APP')) { http_response_code(403); exit; } ?>
<!doctype html>
<html lang="es">
<head>
    <?= SgceLayoutHeadBase('Diagnóstico del servidor | SGCE', $Pdo, ['assets/css/sgce-diagnostico.css']) ?>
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
        <div class="SgceHeroActions">
            <a href="ConfiguracionAdmin.php?DiagnosticoServidor=json" class="SgceBtnVolverInicio"><i class="fa-solid fa-download" aria-hidden="true"></i><span>Descargar JSON</span></a>
            <a href="ConfiguracionAdmin.php" class="SgceBtnVolverInicio"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>Volver a configuración</span></a>
        </div>
    </section>
    <div class="SgceDiagnosticoGrupos">
        <?php $EtiquetasEstado = ['verde' => 'Correcto', 'amarillo' => 'Advertencia', 'rojo' => 'Problema', 'gris' => 'No verificable']; ?>
        <?php foreach ($Resultados as $Grupo => $Comprobaciones): ?>
            <section class="SgceDiagnosticoGrupo">
                <h2><?= HGlobal($Grupo) ?></h2>
                <dl>
                    <?php foreach ($Comprobaciones as $Comprobacion): ?>
                        <div class="SgceDiagnosticoFila">
                            <dt><?= HGlobal($Comprobacion['verificacion']) ?></dt>
                            <dd><?= HGlobal($Comprobacion['resultado']) ?></dd>
                            <dd class="SgceDiagnosticoEstado SgceDiagnosticoEstado--<?= HGlobal($Comprobacion['estado']) ?>"><?= HGlobal($EtiquetasEstado[$Comprobacion['estado']]) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
        <?php endforeach; ?>
    </div>
</main>
</body>
</html>
