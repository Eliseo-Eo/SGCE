<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<div class="SgceCountPill SgceBitacoraCount" aria-live="polite">
    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
    <span><strong><?= (int)$TotalBitacoraTabla ?></strong> <?= (int)$TotalBitacoraTabla === 1 ? 'registro' : 'registros' ?></span>
</div>
