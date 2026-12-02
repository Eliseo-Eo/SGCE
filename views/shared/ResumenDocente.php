<?php if (!defined('SGCE_APP')) { exit; } ?>
<section class="SgceDocenteStats" aria-label="<?= HGlobal($EtiquetaResumenDocente) ?>">
    <?php foreach ($ContadoresDocente as [$Icono, $Etiqueta, $Valor, $Color, $Id]): ?>
        <div class="SgceDocenteStat">
            <span class="SgceDocenteStatIcon SgceDocenteStatIcon--<?= HGlobal($Color) ?>" aria-hidden="true"><?= HGlobal($Icono) ?></span>
            <div>
                <small><?= HGlobal($Etiqueta) ?></small>
                <strong<?= $Id !== '' ? ' id="' . HGlobal($Id) . '"' : '' ?>><?= HGlobal((string)$Valor) ?></strong>
            </div>
        </div>
    <?php endforeach; ?>
</section>
