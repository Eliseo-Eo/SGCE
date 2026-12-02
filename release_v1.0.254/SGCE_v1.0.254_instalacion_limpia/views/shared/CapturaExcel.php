<?php if (!defined('SGCE_APP')) { http_response_code(403); exit; }
$EstadoExcel = $_SESSION['SgceCapturaExcelMensaje'] ?? null;
if (is_array($EstadoExcel) && $EstadoExcel[0] === $ContextoExcel) {
    unset($_SESSION['SgceCapturaExcelMensaje']);
    echo SgceComponenteAlerta((int)$EstadoExcel[1] . ' cambio(s) guardado(s) desde Excel.', 'success', 'fa-circle-check');
}
if ($CapturaExcel['mensaje'] !== '') {
    echo SgceComponenteAlerta($CapturaExcel['mensaje'], $CapturaExcel['error'] ? 'danger' : 'info', 'fa-circle-info');
}
?>
<?php if ($PermitidaExcel && $Alumnos): ?>
<section class="card card-custom mb-3 SgceCapturaExcel" aria-labelledby="TituloCapturaExcel">
    <header class="SgceCapturaExcelHeader">
        <span class="SgceCapturaExcelIcono" aria-hidden="true"><i class="fa-solid fa-file-excel"></i></span>
        <div>
            <h2 id="TituloCapturaExcel"><?= $EsCalificarExcel ? 'Calificaciones con Excel' : 'Asistencia con Excel' ?></h2>
            <p>Llena la plantilla del grupo y revisa los cambios antes de guardarlos.</p>
        </div>
    </header>
    <form method="post" enctype="multipart/form-data" action="<?= HGlobal($UrlExcel) ?>">
        <?= CampoCsrf() ?>
        <ol class="SgceCapturaExcelPasos" role="list">
            <li>
                <h3>Descarga la plantilla</h3>
                <p>Incluye la lista del grupo para <?= $EsCalificarExcel ? 'el periodo elegido' : 'la fecha elegida' ?>, en el mismo orden que ves en pantalla.</p>
                <a class="btn SgceSemanticBtn SgceBtnUtility SgceCapturaExcelBtn" href="<?= HGlobal($UrlExcel . '&CapturaExcel=descargar') ?>"><i class="fa-solid fa-download" aria-hidden="true"></i> Descargar plantilla</a>
            </li>
            <li>
                <h3>Llena y guarda en Excel</h3>
                <?php if ($EsCalificarExcel): ?>
                    <p>En la columna <strong>Calificación</strong>, escribe <?= !empty($ConfigCalificacion['Decimales']) ? 'un número con hasta dos decimales' : 'un número entero' ?>. Rango permitido <strong><?= HGlobal($TextoRangoCalificacion) ?></strong>.</p>
                <?php else: ?>
                    <p>En la columna <strong>Asistencia</strong>, escribe <strong>A</strong> (asistencia), <strong>F</strong> (falta), <strong>R</strong> (retardo) o <strong>J</strong> (justificada).</p>
                <?php endif; ?>
                <p>Deja en blanco las celdas que quieras conservar. Mantén los nombres, las matrículas y el orden de las filas.</p>
            </li>
            <li>
                <h3>Sube el archivo y revisa</h3>
                <p>Selecciona el archivo <strong>.xlsx</strong> que llenaste. Confirma en <strong>Guardar cambios</strong> cuando hayas revisado la vista previa.</p>
                <div class="SgceCapturaExcelCarga">
                    <input type="file" id="ArchivoCapturaExcel" name="ArchivoCapturaExcel" class="form-control" aria-label="Seleccionar archivo de Excel" accept=".xlsx" required>
                    <button class="btn SgceSemanticBtn SgceBtnUtility SgceCapturaExcelBtn" type="submit" name="CapturaExcel" value="vista-previa"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Revisar Excel</button>
                </div>
            </li>
        </ol>
    </form>
    <?php if ($CapturaExcel['vista']): ?>
    <form class="SgceCapturaExcelVista" aria-labelledby="TituloVistaExcel" method="post" action="<?= HGlobal($UrlExcel) ?>">
        <?= CampoCsrf() ?>
        <input type="hidden" name="TokenExcel" value="<?= HGlobal($CapturaExcel['token']) ?>">
        <h3 id="TituloVistaExcel">Vista previa · <?= count($CapturaExcel['vista']) ?> cambio(s)</h3>
        <p>Compara los valores actuales con los nuevos y confirma si son correctos.</p>
        <div class="table-responsive">
            <table class="table mb-0"><thead><tr><th scope="col">Alumno</th><th scope="col">Actual</th><th scope="col">Nuevo</th></tr></thead>
                <tbody>
                <?php foreach ($CapturaExcel['vista'] as [$Nombre, $Anterior, $Nuevo]): ?>
                    <tr><th scope="row"><?= HGlobal($Nombre) ?></th><td><?= HGlobal($Anterior === '' ? 'Sin captura' : $Anterior) ?></td><td><?= HGlobal((string)$Nuevo) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="SgceCapturaExcelAcciones">
            <a class="btn SgceSemanticBtn SgceBtnCancel SgceCapturaExcelBtn" href="<?= HGlobal($UrlExcel) ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Volver sin guardar</a>
            <button class="btn SgceSemanticBtn SgceBtnSave SgceCapturaExcelBtn" type="submit" name="CapturaExcel" value="confirmar"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar cambios</button>
        </div>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>
