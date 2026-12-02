<?php if (!defined('SGCE_APP')) { exit; } ?>
<header class="SgceHero SgceDocenteHero">
    <div class="SgceHeroInfo">
        <div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true"><?= HGlobal($IconoDocente) ?></span></div>
        <div>
            <h1><?= HGlobal($TituloDocente) ?></h1>
            <p><?= HGlobal($DetalleDocente) ?></p>
        </div>
    </div>
    <div class="SgceHeroActions">
        <a href="<?= HGlobal($RegresoDocente) ?>" class="SgceBtnVolverInicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span><?= HGlobal($TextoRegresoDocente ?? 'Volver al portal') ?></span></a>
    </div>
</header>
