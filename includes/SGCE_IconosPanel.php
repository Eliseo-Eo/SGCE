<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit; }

function SgceHeadConIconosPanel(string $Html): string
{
    return strtr($Html, [
        'assets/vendor/fontawesome/6.5.2/css/all.min.css' => 'assets/vendor/fontawesome/6.5.2/css/sgce-panel-96c98412e71f.min.css',
        'assets/vendor/fontawesome/6.5.2/webfonts/fa-solid-900.woff2' => 'assets/vendor/fontawesome/6.5.2/webfonts/sgce-panel-34cbc0379866.woff2',
    ]);
}
