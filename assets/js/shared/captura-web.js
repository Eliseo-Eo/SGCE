(function () {
    'use strict';

    window.SgcePrepararCapturaWeb = function (Formulario, HayCambios) {
        const Estado = Formulario.querySelector('[data-sgce-captura-estado]');
        const Boton = Formulario.querySelector('button[type="submit"]');
        let Guardando = false;
        let SalidaConfirmada = false;

        function ActualizarEstado() {
            Estado.textContent = Guardando ? 'Guardando…' : (HayCambios() ? 'Cambios sin guardar.' : '');
        }

        Formulario.addEventListener('input', ActualizarEstado);
        Formulario.addEventListener('change', ActualizarEstado);
        Formulario.addEventListener('sgce:captura-modificada', ActualizarEstado);
        Formulario.addEventListener('submit', function (Evento) {
            if (Evento.defaultPrevented) return;
            if (Guardando) {
                Evento.preventDefault();
                return;
            }
            Guardando = true;
            if (Boton) Boton.disabled = true;
            ActualizarEstado();
        });

        window.addEventListener('pageshow', function () {
            Guardando = false;
            SalidaConfirmada = false;
            if (Boton) Boton.disabled = false;
            ActualizarEstado();
        });
        window.addEventListener('beforeunload', function (Evento) {
            if (!Guardando && !SalidaConfirmada && HayCambios()) {
                Evento.preventDefault();
                Evento.returnValue = '';
            }
        });

        return function () {
            SalidaConfirmada = !HayCambios() || window.confirm('Tienes cambios sin guardar. ¿Quieres salir de esta captura?');
            return SalidaConfirmada;
        };
    };
}());
