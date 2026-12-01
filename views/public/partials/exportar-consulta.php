<form class="ConsultaPublicActions mt-4" method="GET" action="<?= htmlspecialchars($RutaExportacion, ENT_QUOTES, 'UTF-8') ?>"
      target="_blank" rel="noopener noreferrer" aria-label="Exportar resultado completo">
    <input type="hidden" name="ConsultaToken" value="<?= htmlspecialchars($ConsultaToken, ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" class="ConsultaPublicExportButton ConsultaPublicExportPdf" name="Formato" value="pdf">
        <i class="fa-solid fa-file-pdf" aria-hidden="true"></i> PDF
    </button>
    <button type="submit" class="ConsultaPublicExportButton ConsultaPublicExportExcel" name="Formato" value="excel">
        <i class="fa-solid fa-file-excel" aria-hidden="true"></i> Excel
    </button>
    <button type="submit" class="ConsultaPublicExportButton" name="Formato" value="imprimir">
        <i class="fa-solid fa-print" aria-hidden="true"></i> Imprimir
    </button>
</form>
