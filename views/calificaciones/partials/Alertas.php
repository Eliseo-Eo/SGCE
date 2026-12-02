<?php if (!defined('SGCE_APP')) { exit; } ?>
<?php if(isset($_GET['Success'])): ?><?= SgceComponenteAlerta('Calificaciones guardadas correctamente.', 'success', 'fa-circle-check') ?><?php endif; ?>
<?php if ($MensajeCalificar !== ''): ?><?= SgceComponenteAlerta($MensajeCalificar, 'danger', 'fa-lock') ?><?php endif; ?>
<div class="SgceCaptureStatus <?= HGlobal((string)$PermisoCalificaciones['InfoVentana']['Clase']) ?>"><i class="fa-solid <?= $PermisoCalificaciones['Permitida'] ? 'fa-calendar-check' : 'fa-lock' ?>" aria-hidden="true"></i><div><strong><?= HGlobal((string)$PermisoCalificaciones['InfoVentana']['Etiqueta']) ?></strong><span><?= HGlobal((string)$PermisoCalificaciones['InfoVentana']['Mensaje']) ?></span></div></div>
<div id="JsAlert" class="alert alert-warning border-0 shadow-sm d-none mb-4"></div>
