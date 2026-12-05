document.addEventListener('DOMContentLoaded', function () {
    const AccionesFormato = {
        pdf: { icono: 'fa-file-pdf', texto: 'Descargar PDF' },
        excel: { icono: 'fa-file-excel', texto: 'Descargar Excel' },
        imprimir: { icono: 'fa-print', texto: 'Imprimir' }
    };

    document.querySelectorAll('.SgceReportsPage select[data-sgce-select-palette="formato"]').forEach(function (Select) {
        const Boton = Select.form?.querySelector('button.SgceReportBtn[type="submit"]');
        const Icono = Boton?.querySelector('i');
        const Etiqueta = Boton?.querySelector('span');
        if (!Icono || !Etiqueta) return;

        const TextoOriginal = Etiqueta.textContent;
        const IconoOriginal = Icono.className;
        function ActualizarFormato() {
            const Formato = Select.value.toLowerCase();
            const Accion = AccionesFormato[Formato];
            Boton.dataset.formatoReporte = Formato;
            Icono.className = Accion ? 'fa-solid ' + Accion.icono : IconoOriginal;
            Etiqueta.textContent = Accion?.texto ?? TextoOriginal;
        }

        Select.addEventListener('change', ActualizarFormato);
        ActualizarFormato();
    });

    document.querySelectorAll('.SgceReportForm').forEach(function (Form) {
        Form.addEventListener('submit', function (Evento) {
            var Inicio = Form.querySelector('input[name="FechaInicio"]');
            var Fin = Form.querySelector('input[name="FechaFin"]');
            if (Inicio && Fin && Inicio.value && Fin.value && Inicio.value > Fin.value) {
                Evento.preventDefault();
                alert('La fecha de inicio no puede ser mayor que la fecha fin.');
                var CampoVisible = Inicio.classList.contains('SgceFechaFuente')
                    ? Inicio.nextElementSibling?.querySelector('.SgceFechaTexto')
                    : Inicio;
                CampoVisible?.focus();
            }
        });
    });
});
