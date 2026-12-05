document.addEventListener("DOMContentLoaded", function() {

    const Alertas = document.querySelectorAll('.alert-success');

    Alertas.forEach(function (Alerta) {
        setTimeout(function () { Alerta.remove(); }, 3000);
    });

    const FormCalificaciones = document.getElementById('FormCalificaciones');
    const CalMin = FormCalificaciones ? parseFloat(FormCalificaciones.getAttribute('data-calificacion-min') || '5') : 5;
    const CalMax = FormCalificaciones ? parseFloat(FormCalificaciones.getAttribute('data-calificacion-max') || '10') : 10;
    const CalAprobatoria = FormCalificaciones ? parseFloat(FormCalificaciones.getAttribute('data-calificacion-aprobatoria') || '6') : 6;
    const Inputs = document.querySelectorAll('.InputNota');

    function PintarCalificacion(Input) {
        const Valor = parseFloat(Input.value);

        Input.classList.remove(
            'border-success',
            'border-warning',
            'border-danger'
        );

        if (Input.value === '' || Number.isNaN(Valor)) {
            return;
        }

        if (Valor >= Math.max(CalAprobatoria, CalMax - ((CalMax - CalMin) * 0.25))) {
            Input.classList.add('border-success');
        } else if (Valor >= CalAprobatoria) {
            Input.classList.add('border-warning');
        } else {
            Input.classList.add('border-danger');
        }
    }

    Inputs.forEach(function(Input) {
        PintarCalificacion(Input);

        Input.addEventListener('input', function() {
            PintarCalificacion(this);
        });
    });

    if (FormCalificaciones) {
        FormCalificaciones.addEventListener('submit', function(Evento) {
            const Alerta = document.getElementById('JsAlert');
            let TieneCalificacionInvalida = false;

            Inputs.forEach(function(Input) {
                const ValorTexto = String(Input.value || '').trim();

                if (ValorTexto === '') {
                    return;
                }

                const ValorNumero = parseFloat(ValorTexto);

                if (Number.isNaN(ValorNumero) || ValorNumero < CalMin || ValorNumero > CalMax) {
                    TieneCalificacionInvalida = true;
                }
            });

            if (TieneCalificacionInvalida) {
                Evento.preventDefault();

                if (Alerta) {
                    Alerta.innerHTML = `
                        <i class="fa-solid fa-circle-exclamation me-2"></i>
                        <strong>Calificación inválida:</strong>
                        Usa valores de ${CalMin} a ${CalMax} o deja el campo vacío para borrar la calificación.
                    `;

                    Alerta.classList.remove('d-none');
                }

                window.scrollTo({top: 0});
            }
        });
    }

    document.querySelectorAll('input:not([type="password"]):not([type="file"]):not([type="hidden"]), textarea').forEach(function(Control) {
        if (Control.placeholder) {
            Control.placeholder = Control.placeholder.toUpperCase();
        }
    });

    document.querySelectorAll('select option').forEach(function(Opcion) {
        Opcion.textContent = (Opcion.textContent || '').toUpperCase();
    });

    const HayCambios = () => Array.from(Inputs).some(Input => !Input.disabled && Input.value !== Input.dataset.original);
    const ConfirmarSalida = FormCalificaciones && window.SgcePrepararCapturaWeb(FormCalificaciones, HayCambios);
    const SelectorPeriodo = document.getElementById('PeriodoIdSelect');

    if (SelectorPeriodo) {
        const PeriodoInicial = SelectorPeriodo.value;
        SelectorPeriodo.addEventListener('change', function() {
            if (SelectorPeriodo.value === PeriodoInicial) return;
            if (ConfirmarSalida && !ConfirmarSalida()) {
                SelectorPeriodo.value = PeriodoInicial;
                SelectorPeriodo.dispatchEvent(new Event('change', {bubbles: true}));
                return;
            }
            const AsignacionId = SelectorPeriodo.getAttribute('data-asignacion-id') || '';
            window.location.href = 'Calificar.php?AsignacionId=' + encodeURIComponent(AsignacionId) + '&PeriodoId=' + encodeURIComponent(SelectorPeriodo.value);
        });
    }

    const Excel = document.getElementById('SgceCalificarExcel');
    if (Excel) {
        document.querySelector('.SgcePaseExcelAcceso')?.addEventListener('click', function () {
            Excel.open = true;
            Excel.querySelector('summary').focus({preventScroll: true});
        });
        if (Excel.hasAttribute('data-sgce-excel-resultado')) Excel.scrollIntoView({block: 'start'});
    }

});
