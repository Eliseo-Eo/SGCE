<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?= SgceRenderPager('PagMaestros', $PagMaestros, $TotalMaestrosTabla, $PageSizeMaestros, ['Tab' => 'maestros']) ?>
