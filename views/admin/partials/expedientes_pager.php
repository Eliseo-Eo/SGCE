<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($ExpedienteGrupoId > 0): ?>
<?= SgceRenderPager('PagExpedientes', $PagExpedientes, $TotalExpedientesTabla, $PageSizeExpedientes, ['Tab' => 'expedientes', 'ExpGrupoId' => $ExpedienteGrupoId]) ?>
<?php endif; ?>
