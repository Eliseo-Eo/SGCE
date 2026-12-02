<?php
if ($Pagina['Total'] === 0) { return; }
$Actual = $Pagina['Actual'];
$Paginas = $Pagina['Paginas'];
$UrlPagina = static function (int $Numero) use ($ParametrosPagina, $CampoPagina, $IdTabla): string {
    $ParametrosPagina[$CampoPagina] = $Numero;
    return htmlspecialchars('?' . http_build_query($ParametrosPagina) . '#' . $IdTabla, ENT_QUOTES, 'UTF-8');
};
?>
<nav class="ConsultaPublicPager" aria-label="<?= htmlspecialchars($EtiquetaPaginador, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($Paginas > 1): ?>
        <div class="ConsultaPublicPagerControls">
            <?php if ($Actual > 1): ?><a href="<?= $UrlPagina($Actual - 1) ?>" rel="prev">Anterior</a><?php endif; ?>
            <span aria-current="page">Página <?= $Actual ?> de <?= $Paginas ?></span>
            <?php if ($Actual < $Paginas): ?><a href="<?= $UrlPagina($Actual + 1) ?>" rel="next">Siguiente</a><?php endif; ?>
        </div>
    <?php endif; ?>
    <small>Mostrando <?= $Pagina['Inicio'] + 1 ?>–<?= min($Pagina['Total'], $Pagina['Inicio'] + $Pagina['Limite']) ?> de <?= $Pagina['Total'] ?></small>
</nav>
