<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?= SgceRenderPager('PagGrupos', $PagGrupos, $TotalGruposTabla, $PageSizeGrupos, ['Tab' => 'grupos']) ?>
