<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit; }
$VentanaActiva = \Sgce\Foundation\Restauracion::activo();
?>
<section class="Card SgceMaintenancePanel mb-4" aria-labelledby="SgceMaintenanceTitle">
    <div class="SgceMaintenanceCopy">
        <div class="SgceMaintenanceIcon" aria-hidden="true"><i class="fa-solid fa-screwdriver-wrench"></i></div>
        <div>
            <h2 id="SgceMaintenanceTitle">Ventana de mantenimiento</h2>
            <span class="SgceMaintenanceState <?= $VentanaActiva ? 'is-maintenance' : '' ?>" role="status"><?= $VentanaActiva ? 'Mantenimiento activo' : 'Servicio disponible' ?></span>
            <?php if ($VentanaActiva): ?>
                <p>Los usuarios y las tareas programadas están en pausa. Al terminar y verificar los datos, autentícate para reabrir SGCE.</p>
            <?php elseif ($PanelMigracion): ?>
                <p>Abre una ventana para copiar periodos o migrar grupos y ciclos. Puedes consultar el diagnóstico y simular la migración con el servicio abierto.</p>
            <?php else: ?>
                <p>Abre una ventana para importar, restaurar o borrar datos. Puedes descargar respaldos con el servicio abierto.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="SgceMaintenanceActions">
        <?php if ($VentanaActiva): ?>
            <?php if (!$PanelMigracion && SgcePuedeMigrarCicloEscolar($UserSession)): ?>
                <a class="btn SgceMaintenanceSecondary" href="MigracionAdmin.php"><i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i> Ir a migración</a>
            <?php endif; ?>
            <a class="btn SgceSemanticBtn SgceBtnSave SgceMaintenanceButton" href="index.php?RecuperarServicio=1"><i class="fa-solid fa-unlock" aria-hidden="true"></i> Reabrir SGCE</a>
        <?php else: ?>
            <form method="post" action="RestaurarBD.php">
                <?= CampoCsrf() ?>
                <?php if ($PanelMigracion): ?><input type="hidden" name="RegresarMigracion" value="1"><?php endif; ?>
                <button type="submit" name="VentanaRestauracion" value="abrir" class="btn SgceSemanticBtn SgceBtnDanger SgceMaintenanceButton"
                    data-sgce-confirm="delete" data-sgce-confirm-title="ABRIR MANTENIMIENTO"
                    data-sgce-confirm-message="¿Deseas suspender temporalmente el acceso a SGCE?"
                    data-sgce-confirm-detail="Se bloquearán nuevas solicitudes de los usuarios y las tareas programadas hasta que reabras el servicio."
                    data-sgce-confirm-button="SÍ, ABRIR MANTENIMIENTO" data-sgce-confirm-loading="ABRIENDO…">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i> Abrir mantenimiento
                </button>
            </form>
        <?php endif; ?>
    </div>
</section>
