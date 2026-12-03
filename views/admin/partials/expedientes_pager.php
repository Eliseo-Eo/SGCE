<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
if ($ExpedienteGrupoId > 0) {
    echo SgceRenderPager('PagExpedientes', $PagExpedientes, $TotalExpedientesTabla, $PageSizeExpedientes,
        ['Tab' => 'expedientes', 'ExpGrupoId' => $ExpedienteGrupoId]);
}
