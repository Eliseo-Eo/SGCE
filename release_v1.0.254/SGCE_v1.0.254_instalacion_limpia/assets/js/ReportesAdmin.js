document.addEventListener('DOMContentLoaded', function () {
    const IconosFormato = {
        pdf: 'fa-file-pdf',
        excel: 'fa-file-excel',
        imprimir: 'fa-print'
    };
    document.querySelectorAll('select[data-sgce-select-palette="formato"]').forEach(function (Select) {
        const Boton = Select.form.querySelector('button.SgceReportBtn[type="submit"]');
        if (!Boton) return;
        const Icono = Boton.querySelector('i');
        function ActualizarFormato() {
            const Formato = Select.value.toLowerCase();
            if (Icono && IconosFormato[Formato]) Icono.className = 'fa-solid ' + IconosFormato[Formato];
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
                Inicio.focus();
            }
        });
    });
});
