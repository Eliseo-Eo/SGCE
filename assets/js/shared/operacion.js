(function () {
    'use strict';

    const TIEMPO_SOLICITUD = 10 * 60 * 1000;
    const TIEMPO_CONSULTA = 4000;
    const RESULTADO_INCIERTO = 'El servidor pudo haber guardado cambios. Recarga la página y revisa el listado o el historial antes de volver a enviar.';
    let EnCurso = false;
    let EscrituraSinConfirmar = false;

    function UrlLocal(Direccion) {
        try {
            const Url = new URL(Direccion, document.baseURI);
            return Url.origin === location.origin ? Url : null;
        } catch (Error) {
            return null;
        }
    }

    function SeguirServidor(Solicitud, Estado) {
        const Token = Array.from(crypto.getRandomValues(new Uint8Array(32)),
            Byte => Byte.toString(16).padStart(2, '0')).join('');
        Solicitud.setRequestHeader('X-SGCE-Progreso', Token);
        let Activo = false;
        let Detenido = false;
        let Temporizador;
        let Peticion;

        async function Consultar() {
            const Control = new AbortController();
            Peticion = Control;
            const Limite = setTimeout(() => Control.abort(), TIEMPO_CONSULTA);
            try {
                const Respuesta = await fetch(new URL('api/admin/progreso-operacion.php', document.baseURI), {
                    cache: 'no-store',
                    headers: {'X-SGCE-Progreso': Token},
                    signal: Control.signal
                });
                if (Respuesta.status === 200) {
                    const Datos = await Respuesta.json();
                    if (Activo && !Control.signal.aborted && typeof Datos.etapa === 'string') {
                        Estado.actualizar(Datos.etapa, Number.isInteger(Datos.porcentaje)
                            ? {lengthComputable: true, loaded: Datos.porcentaje, total: 100} : null);
                    }
                }
            } catch (Error) {
                // Los errores del canal de estado no detienen el trabajo principal.
            } finally {
                clearTimeout(Limite);
                Peticion = null;
                if (Activo) Temporizador = setTimeout(Consultar, 650);
            }
        }
        return {
            iniciar() {
                if (Activo || Detenido) return;
                Activo = true;
                Consultar();
            },
            detener() {
                Activo = false;
                Detenido = true;
                clearTimeout(Temporizador);
                Peticion?.abort();
            }
        };
    }

    function CrearEstado(Titulo) {
        const Estado = document.createElement('div');
        Estado.className = 'SgceOperacionEstado';
        Estado.innerHTML = '<span class="SgceOperacionSpinner" aria-hidden="true"></span>'
            + '<div class="SgceOperacionTexto"><strong></strong><span role="status"></span>'
            + '<progress hidden max="100"></progress></div><span class="SgceOperacionPorcentaje" aria-hidden="true"></span>';
        Estado.querySelector('strong').textContent = Titulo;
        const Mensaje = Estado.querySelector('[role="status"]');
        const Barra = Estado.querySelector('progress');
        const Porcentaje = Estado.querySelector('.SgceOperacionPorcentaje');

        return {
            nodo: Estado,
            actualizar(Texto, Evento) {
                if (Mensaje.textContent !== Texto) Mensaje.textContent = Texto;
                const Medible = Evento?.lengthComputable && Number.isFinite(Evento.loaded)
                    && Number.isFinite(Evento.total) && Evento.total > 0;
                Barra.hidden = !Medible;
                if (Medible) {
                    const Valor = Math.max(0, Math.min(100, Math.floor(Evento.loaded * 100 / Evento.total)));
                    Barra.value = Valor;
                    Barra.setAttribute('aria-label', Texto);
                    Porcentaje.textContent = Valor + '%';
                } else {
                    Porcentaje.textContent = '';
                }
            },
            terminar(Texto, Error) {
                this.actualizar(Texto);
                Estado.dataset.resultado = Error ? 'error' : 'listo';
            }
        };
    }

    function BotonSalida(Texto) {
        const Boton = document.createElement('button');
        Boton.type = 'button';
        Boton.className = 'SgceOperacionCerrar';
        const Icono = document.createElement('i');
        Icono.className = 'fa-solid fa-xmark';
        Icono.setAttribute('aria-hidden', 'true');
        const Etiqueta = document.createElement('span');
        Etiqueta.textContent = Texto;
        Boton.append(Icono, Etiqueta);
        return {Boton, Etiqueta};
    }

    function PresentarEstado(Estado, Modal, TextoSalida, Cancelar) {
        const {Boton, Etiqueta} = BotonSalida(TextoSalida);
        if (Modal) {
            const Cuerpo = Modal.querySelector('.SgceConfirmBody');
            if (!Cuerpo) return null;
            Cuerpo.querySelector('.SgceOperacionEstado')?.remove();
            Cuerpo.appendChild(Estado.nodo);
            Estado.nodo.appendChild(Boton);
            if (Cancelar) Boton.addEventListener('click', Cancelar, {once: true});
            const Salidas = Array.from(Modal.querySelectorAll('[data-bs-dismiss="modal"]'));
            const Deshabilitados = Salidas.map(Salida => Salida.disabled);
            Salidas.forEach(Salida => { Salida.disabled = true; });
            Modal.dataset.sgceOperacionActiva = '1';
            Modal.focus({preventScroll: true});
            return function () {
                Boton.remove();
                delete Modal.dataset.sgceOperacionActiva;
                Salidas.forEach((Salida, I) => { Salida.disabled = Deshabilitados[I]; });
                Modal.querySelector('.SgceConfirmCancel')?.focus();
            };
        }

        const Dialogo = document.createElement('dialog');
        Dialogo.className = 'SgceOperacionDialogo';
        Dialogo.setAttribute('aria-label', Estado.nodo.querySelector('strong').textContent);
        if (typeof Dialogo.showModal !== 'function') return null;
        Boton.addEventListener('click', () => {
            if (Cancelar) Cancelar();
            else Dialogo.close();
        });
        Dialogo.addEventListener('cancel', Evento => {
            if (!Cancelar) return;
            Evento.preventDefault();
            Cancelar();
        });
        Dialogo.addEventListener('close', () => Dialogo.remove(), {once: true});
        Dialogo.append(Estado.nodo, Boton);
        document.body.appendChild(Dialogo);
        Dialogo.showModal();
        return function () {
            Cancelar = null;
            Etiqueta.textContent = 'Cerrar';
            Boton.focus();
        };
    }

    function IniciarImportacion(Formulario, Boton, Modal) {
        const Url = UrlLocal(Formulario.action);
        const EsAnalisis = Formulario.classList.contains('SgceAsignacionesImportForm');
        if (!Url || !/\/(Importar|RestaurarBD)\.php$/i.test(Url.pathname)
            || Formulario.method.toLowerCase() !== 'post'
            || (!EsAnalisis && Formulario.dataset.sgceConfirm !== 'import')) return false;
        if (EnCurso) return true;

        const Estado = CrearEstado(EsAnalisis ? 'Analizando archivo'
            : (Url.pathname.endsWith('/RestaurarBD.php') ? 'Importando respaldo' : 'Importando datos'));
        if (EscrituraSinConfirmar && !EsAnalisis) {
            const Cerrar = PresentarEstado(Estado, Modal, 'Cerrar', null);
            Estado.terminar(RESULTADO_INCIERTO, true);
            Cerrar?.();
            return true;
        }

        const Datos = new FormData(Formulario);
        if (Boton && Boton.form === Formulario && Boton.name) Datos.append(Boton.name, Boton.value);
        const Procesando = EsAnalisis ? 'Revisando el contenido del archivo…' : 'Procesando la importación en el servidor…';
        const TieneArchivo = Array.from(Datos.values()).some(Valor => Valor instanceof File && Valor.size > 0);
        Estado.actualizar(TieneArchivo ? 'Subiendo archivo…' : Procesando);

        const Solicitud = new XMLHttpRequest();
        Solicitud.open('POST', Url);
        Solicitud.timeout = TIEMPO_SOLICITUD;
        Solicitud.setRequestHeader('X-SGCE-Operacion', '1');
        Solicitud.setRequestHeader('Accept', 'application/json');
        Solicitud.responseType = 'json';
        const Servidor = SeguirServidor(Solicitud, Estado);
        const Liberar = PresentarEstado(Estado, Modal, 'Dejar de esperar', () => Solicitud.abort());
        if (!Liberar) return false;
        Solicitud.addEventListener('loadend', Servidor.detener);

        function Terminar(Texto, Error) {
            EnCurso = false;
            Servidor.detener();
            Estado.terminar(Texto, Error);
            Liberar();
        }

        function SinConfirmar(Texto) {
            if (!EsAnalisis) EscrituraSinConfirmar = true;
            Terminar(EsAnalisis ? Texto : Texto + ' ' + RESULTADO_INCIERTO, true);
        }

        Solicitud.onerror = () => SinConfirmar('Se interrumpió la conexión.');
        Solicitud.ontimeout = () => SinConfirmar('El servidor excedió el tiempo de espera.');
        Solicitud.onabort = () => SinConfirmar('Se dejó de esperar la respuesta.');
        Solicitud.onload = function () {
            const Respuesta = Solicitud.response;
            const Destino = Respuesta && typeof Respuesta.redirect === 'string' && UrlLocal(Respuesta.redirect);
            if (Solicitud.status === 200 && Destino) {
                Terminar('Mostrando el resultado…', false);
                location.assign(Destino.href);
            } else if (Solicitud.status === 413) {
                Terminar('El archivo supera el límite de tamaño del servidor.', true);
            } else {
                SinConfirmar('No se pudo confirmar el resultado.');
            }
        };
        if (TieneArchivo) {
            Solicitud.upload.onprogress = Evento => Estado.actualizar('Subiendo archivo…', Evento);
            Solicitud.upload.onload = () => {
                Estado.actualizar(Procesando);
                Servidor.iniciar();
            };
        } else {
            Servidor.iniciar();
        }
        EnCurso = true;
        try {
            Solicitud.send(Datos);
        } catch (Error) {
            SinConfirmar('No se pudo iniciar la importación.');
        }
        return true;
    }

    function Descargar(Url) {
        if (EnCurso) return true;
        const Estado = CrearEstado('Exportando archivo');
        Estado.actualizar('Preparando el archivo en el servidor…');
        const Solicitud = new XMLHttpRequest();
        Solicitud.open('GET', Url);
        Solicitud.timeout = TIEMPO_SOLICITUD;
        Solicitud.responseType = 'blob';
        const Servidor = SeguirServidor(Solicitud, Estado);
        const Liberar = PresentarEstado(Estado, null, 'Cancelar descarga', () => Solicitud.abort());
        if (!Liberar) return false;
        Solicitud.addEventListener('loadend', Servidor.detener);
        Solicitud.onprogress = Evento => {
            if (Evento.loaded <= 0) return;
            Servidor.detener();
            Estado.actualizar('Descargando archivo…', Evento);
        };
        function Terminar(Texto, Error) {
            EnCurso = false;
            Servidor.detener();
            Estado.terminar(Texto, Error);
            Liberar();
        }
        Solicitud.onerror = () => Terminar('Se interrumpió la descarga. Intenta nuevamente.', true);
        Solicitud.ontimeout = () => Terminar('La descarga excedió el tiempo de espera. Reduce el rango o inténtalo de nuevo.', true);
        Solicitud.onabort = () => Terminar('Descarga cancelada.', true);
        Solicitud.onload = function () {
            const Disposicion = Solicitud.getResponseHeader('Content-Disposition') || '';
            const Archivo = Disposicion.match(/(?:^|;)\s*filename="([^"]+)"/i);
            if (Solicitud.status === 413) {
                Terminar('El archivo supera el límite de esta exportación. Reduce el rango o aplica más filtros.', true);
                return;
            }
            if (Solicitud.status !== 200 || !/^attachment\b/i.test(Disposicion) || !Solicitud.response) {
                Terminar('El servidor no entregó el archivo. Revisa los filtros o vuelve a iniciar sesión si expiró.', true);
                return;
            }
            const BlobUrl = URL.createObjectURL(Solicitud.response);
            const Enlace = document.createElement('a');
            Enlace.href = BlobUrl;
            Enlace.download = Archivo ? Archivo[1].split(/[\\/]/).pop() : 'reporte';
            Enlace.hidden = true;
            document.body.appendChild(Enlace);
            Enlace.click();
            Enlace.remove();
            setTimeout(() => URL.revokeObjectURL(BlobUrl), 60000);
            Terminar('Archivo entregado al navegador.');
        };
        EnCurso = true;
        Servidor.iniciar();
        try {
            Solicitud.send();
        } catch (Error) {
            Terminar('No se pudo iniciar la descarga. Intenta nuevamente.', true);
        }
        return true;
    }

    window.SgceIniciarImportacion = IniciarImportacion;
    document.addEventListener('submit', function (Evento) {
        if (Evento.defaultPrevented || !(Evento.target instanceof HTMLFormElement)) return;
        const Formulario = Evento.target;
        if (Formulario.classList.contains('SgceAsignacionesImportForm')) {
            if (IniciarImportacion(Formulario, Evento.submitter)) Evento.preventDefault();
            return;
        }
        if (!Formulario.matches('.SgceReportForm, .SgceAcademicReportFilters')) return;
        const Formato = Formulario.querySelector('[data-sgce-select-palette="formato"]')?.value;
        const Url = UrlLocal(Formulario.action);
        if (!Url || !/^(pdf|excel)$/i.test(Formato || '')) return;
        Url.search = new URLSearchParams(new FormData(Formulario));
        if (Descargar(Url)) Evento.preventDefault();
    });

    document.addEventListener('click', function (Evento) {
        if (Evento.defaultPrevented || Evento.button !== 0 || Evento.ctrlKey || Evento.metaKey
            || Evento.shiftKey || Evento.altKey) return;
        const Enlace = Evento.target.closest?.('a[data-sgce-descarga], a[data-sgce-report-link="1"]');
        if (!Enlace || Enlace.dataset.sgceReportFormat === 'Imprimir') return;
        const Url = UrlLocal(Enlace.href);
        if (Url && Descargar(Url)) Evento.preventDefault();
    });
}());
