<dl class="ConsultaPublicIndicadores">
    <?php foreach ($Indicadores as [$Etiqueta, $Valor, $Icono, $Color]): ?>
        <div class="ConsultaIndicador">
            <dt><i class="fa-solid <?= HGlobal($Icono) ?> ConsultaIndicadorIcono <?= HGlobal($Color) ?>" aria-hidden="true"></i><?= HGlobal($Etiqueta) ?></dt>
            <dd><?= HGlobal((string)$Valor) ?></dd>
        </div>
    <?php endforeach; ?>
</dl>
