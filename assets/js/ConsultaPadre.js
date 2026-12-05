document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.SoloLetrasMayus').forEach(function (Input) {
        Input.addEventListener('input', function () {
            var Pos = Input.selectionStart;
            Input.value = Input.value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚüÜñÑ\s]/g, '').toUpperCase();
            try { Input.setSelectionRange(Pos, Pos); } catch (Error) {}
        });
    });


    var FechaInicio = document.querySelector('input[name="FechaInicio"]');
    var FechaFin = document.querySelector('input[name="FechaFin"]');
    var RangoRapido = document.querySelector('input[name="RangoRapido"]');
    var BotonesRango = document.querySelectorAll('.ConsultaQuickRanges button[data-range]');

    if (!FechaInicio || !FechaFin || !RangoRapido) return;

    function MarcarRango(Clave) {
        RangoRapido.value = Clave;
        BotonesRango.forEach(function (Boton) {
            Boton.setAttribute('aria-pressed', String(Boton.dataset.range === Clave));
        });
    }

    BotonesRango.forEach(function (Boton) {
        Boton.addEventListener('click', function () {
            FechaInicio.value = Boton.dataset.inicio;
            FechaFin.value = FechaFin.max;
            [FechaInicio, FechaFin].forEach(Campo => Campo.dispatchEvent(new Event('sgce:fecha-sincronizar')));
            MarcarRango(Boton.dataset.range);
        });
    });

    [FechaInicio, FechaFin].forEach(function (Campo) {
        Campo.addEventListener('input', function () { MarcarRango(''); });
    });
});
