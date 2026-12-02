<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($ExpedienteGrupoId > 0): ?>
<?php if ($TotalExpedientesTabla > 0): ?>
    <div class="ExpedientesPagerInfo" role="status">
        <?= HGlobal(SgcePagerResumenTexto($PagExpedientes, $TotalExpedientesTabla, $PageSizeExpedientes, count($AlumnosExpedientes))) ?>
    </div>
    <?= SgceRenderPager('PagExpedientes', $PagExpedientes, $TotalExpedientesTabla, $PageSizeExpedientes, ['Tab' => 'expedientes', 'ExpGrupoId' => $ExpedienteGrupoId], false) ?>
<?php endif; ?>
<?php endif; ?>
