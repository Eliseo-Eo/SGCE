(function () {
    'use strict';

    window.SgcePrepararCapturaWeb = function (Formulario, HayCambios) {
        const Estado = Formulario.querySelector('[data-sgce-captura-estado]');
        const Boton = Formulario.querySelector('button[type="submit"]');
        const Url = new URL(Formulario.action);
        for (const nombre of ['Success', 'Tipo', 'Error']) Url.searchParams.delete(nombre);
        if (Formulario.elements.PeriodoId) Url.searchParams.set('PeriodoId', Formulario.elements.PeriodoId.value);
        if (Formulario.elements.Fecha) Url.searchParams.set('Fecha', Formulario.elements.Fecha.value);
        const Revisar = document.createElement('a');
        Revisar.href = Url.href;
        Revisar.target = '_blank';
        Revisar.rel = 'noopener';
        Revisar.textContent = 'Consultar la captura en otra pestaña';
        Revisar.hidden = true;
        Estado.after(Revisar);
        let Ocupado = false;
        let Envio = '';
        let SalidaConfirmada = false;
        let Controles = [];

        function ActualizarEstado() {
            if (!Ocupado && !Envio) Estado.textContent = HayCambios() ? 'Cambios sin guardar.' : '';
        }

        function MostrarRevision(Mensaje) {
            Revisar.hidden = false;
            Estado.textContent = Mensaje;
        }

        function Terminar(Destino) {
            SalidaConfirmada = true;
            location.assign(Destino);
        }

        async function Verificar() {
            Estado.textContent = 'Comprobando el resultado…';
            const Respuesta = await fetch(Url, {headers: {'X-SGCE-Captura': Envio}, cache: 'no-store'});
            if (!Respuesta.ok || !Respuesta.headers.get('content-type')?.includes('application/json')) {
                MostrarRevision('Abre la captura en otra pestaña, inicia sesión si corresponde y vuelve a comprobar el guardado.');
                return;
            }
            const Resultado = await Respuesta.json();
            if (Resultado.estado === 'guardado') {
                Terminar(Resultado.destino);
            } else if (Resultado.estado === 'sin_recibo' && Resultado.huella === Formulario.elements.HuellaCaptura.value) {
                // La consulta no reenvía el formulario. El docente decide si intenta guardar.
                Formulario.elements.CsrfToken.value = Resultado.csrf;
                Envio = '';
                Estado.textContent = 'Sin confirmación. Los datos guardados coinciden con la versión que abriste. Puedes volver a guardar.';
                Revisar.hidden = true;
            } else {
                MostrarRevision('Los datos guardados cambiaron. Consulta la captura actual y compara tus cambios antes de aplicarlos allí.');
            }
        }

        Formulario.addEventListener('input', ActualizarEstado);
        Formulario.addEventListener('change', ActualizarEstado);
        Formulario.addEventListener('sgce:captura-modificada', ActualizarEstado);
        if (Boton) {
            const ContenidoBoton = Boton.innerHTML;
            Formulario.addEventListener('submit', async function (Evento) {
                if (Evento.defaultPrevented) return;
                Evento.preventDefault();
                if (Ocupado) return;
                Ocupado = true;
                const Datos = new URLSearchParams(new FormData(Formulario));
                if (!Envio) Controles = Array.from(Formulario.elements).filter(Control => !Control.disabled);
                Controles.forEach(Control => { Control.disabled = true; });
                try {
                    if (Envio) {
                        await Verificar();
                        return;
                    }
                    Envio = Array.from(crypto.getRandomValues(new Uint8Array(16)), Byte => Byte.toString(16).padStart(2, '0')).join('');
                    Estado.textContent = 'Guardando…';
                    const Respuesta = await fetch(Url, {method: 'POST', body: Datos, headers: {'X-SGCE-Captura': Envio}, cache: 'no-store'});
                    if (Respuesta.headers.get('content-type')?.includes('application/json')) {
                        const Resultado = await Respuesta.json();
                        if (Respuesta.ok && Resultado.estado === 'guardado') {
                            Terminar(Resultado.destino);
                            return;
                        }
                        if (Resultado.mensaje) {
                            MostrarRevision(Resultado.mensaje + ' Comprueba la captura antes de volver a guardar.');
                            return;
                        }
                    }
                    MostrarRevision('No se confirmó el guardado. Comprueba el resultado y, si caducó la sesión, vuelve a iniciarla en otra pestaña.');
                } catch {
                    MostrarRevision('No se pudo confirmar el guardado. Conserva esta pestaña y comprueba el resultado cuando tengas conexión.');
                } finally {
                    if (!SalidaConfirmada) {
                        Ocupado = false;
                        Boton.disabled = false;
                        if (Envio) {
                            Boton.textContent = 'Comprobar guardado';
                        } else {
                            Controles.forEach(Control => { Control.disabled = false; });
                            Boton.innerHTML = ContenidoBoton;
                        }
                    }
                }
            });
        }

        window.addEventListener('pageshow', function (Evento) {
            SalidaConfirmada = false;
            if (Evento.persisted && Ocupado) {
                // Un regreso desde la caché puede recuperar el DOM posterior al envío.
                location.reload();
            }
            ActualizarEstado();
        });
        window.addEventListener('beforeunload', function (Evento) {
            if (!SalidaConfirmada && (Ocupado || Envio || HayCambios())) {
                Evento.preventDefault();
                Evento.returnValue = '';
            }
        });

        return function () {
            SalidaConfirmada = !(Ocupado || Envio || HayCambios()) || window.confirm('Tienes cambios pendientes. ¿Quieres salir de esta captura?');
            return SalidaConfirmada;
        };
    };
}());
