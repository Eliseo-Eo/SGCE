(function () {
    'use strict';

    let EnCurso = false;

    function UrlLocal(Direccion) {
        const Url = new URL(Direccion, document.baseURI);
        return Url.origin === location.origin ? Url : null;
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
            Peticion = new AbortController();
            try {
                const Respuesta = await fetch(new URL('api/admin/progreso-operacion.php', document.baseURI), {
                    cache: 'no-store',
                    headers: {'X-SGCE-Progreso': Token},
                    signal: Peticion.signal
                });
                if (Respuesta.status === 200) {
                    const Datos = await Respuesta.json();
                    if (Activo && typeof Datos.etapa === 'string') {
                        Estado.actualizar(Datos.etapa, Number.isInteger(Datos.porcentaje)
                            ? {lengthComputable: true, loaded: Datos.porcentaje, total: 100} : null);
                    }
                }
            } catch (Error) {
                // Los errores del canal de estado no detienen el trabajo principal.
            } finally {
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
                const Medible = Evento && Evento.lengthComputable && Evento.total > 0;
                Barra.hidden = !Medible;
                Porcentaje.textContent = '';
                if (Medible) {
                    const Valor = Math.min(100, Math.floor(Evento.loaded * 100 / Evento.total));
                    Barra.value = Valor;
                    Barra.setAttribute('aria-label', Texto);
                    Porcentaje.textContent = Valor + '%';
                }
            },
            terminar(Texto, Error) {
                this.actualizar(Texto);
                Estado.dataset.resultado = Error ? 'error' : 'listo';
            }
        };
    }

    function CrearDialogo(Estado) {
        const Dialogo = document.createElement('dialog');
        Dialogo.className = 'SgceOperacionDialogo';
        Dialogo.setAttribute('aria-label', Estado.nodo.querySelector('strong').textContent);
        if (typeof Dialogo.showModal !== 'function') return null;
        const Cerrar = document.createElement('button');
        Cerrar.type = 'button';
        Cerrar.className = 'SgceOperacionCerrar';
        const IconoCerrar = document.createElement('i');
        IconoCerrar.className = 'fa-solid fa-xmark';
        IconoCerrar.setAttribute('aria-hidden', 'true');
        Cerrar.append(IconoCerrar, 'Cerrar');
        Cerrar.hidden = true;
        Cerrar.addEventListener('click', () => Dialogo.close());
        Dialogo.addEventListener('cancel', Evento => {
            if (Cerrar.hidden) Evento.preventDefault();
        });
        Dialogo.addEventListener('close', () => Dialogo.remove(), {once: true});
        Dialogo.append(Estado.nodo, Cerrar);
        document.body.appendChild(Dialogo);
        Dialogo.showModal();
        return function () {
            Cerrar.hidden = false;
            Cerrar.focus();
        };
    }

    function IniciarImportacion(Formulario, Boton, Modal) {
        const Url = UrlLocal(Formulario.action);
        const EsAnalisis = Formulario.classList.contains('SgceAsignacionesImportForm');
        if (!Url || !/\/(Importar|RestaurarBD)\.php$/i.test(Url.pathname)
            || Formulario.method.toLowerCase() !== 'post'
            || (!EsAnalisis && Formulario.dataset.sgceConfirm !== 'import')) return false;
        if (EnCurso) return true;

        const Datos = new FormData(Formulario);
        if (Boton && Boton.form === Formulario && Boton.name) Datos.append(Boton.name, Boton.value);
        const Estado = CrearEstado(EsAnalisis ? 'Analizando archivo'
            : (Url.pathname.endsWith('/RestaurarBD.php') ? 'Importando respaldo' : 'Importando datos'));
        const Procesando = EsAnalisis ? 'Revisando el contenido del archivo…' : 'Procesando la importación en el servidor…';
        let Liberar;
        if (Modal) {
            const Cuerpo = Modal.querySelector('.SgceConfirmBody');
            Cuerpo.appendChild(Estado.nodo);
            const Salidas = Modal.querySelectorAll('[data-bs-dismiss="modal"]');
            Salidas.forEach(BotonCerrar => { BotonCerrar.disabled = true; });
            Modal.dataset.sgceOperacionActiva = '1';
            Modal.focus({preventScroll: true});
            Liberar = function () {
                delete Modal.dataset.sgceOperacionActiva;
                Salidas.forEach(BotonCerrar => { BotonCerrar.disabled = false; });
                Modal.querySelector('.SgceConfirmCancel').focus();
            };
        } else {
            Liberar = CrearDialogo(Estado);
            if (!Liberar) return false;
        }

        const TieneArchivo = Array.from(Datos.values()).some(Valor => Valor instanceof File && Valor.size > 0);
        Estado.actualizar(TieneArchivo ? 'Subiendo archivo…' : Procesando);
        const Solicitud = new XMLHttpRequest();
        Solicitud.open('POST', Url);
        Solicitud.setRequestHeader('X-SGCE-Operacion', '1');
        Solicitud.setRequestHeader('Accept', 'application/json');
        Solicitud.responseType = 'json';
        const Servidor = SeguirServidor(Solicitud, Estado);
        Solicitud.addEventListener('loadend', Servidor.detener);
        if (TieneArchivo) {
            Solicitud.upload.onprogress = Evento => Estado.actualizar('Subiendo archivo…', Evento);
            Solicitud.upload.onload = () => {
                Estado.actualizar(Procesando);
                Servidor.iniciar();
            };
        } else {
            Servidor.iniciar();
        }
        function ErrorImportacion() {
            EnCurso = false;
            Estado.terminar(Solicitud.status === 413
                ? 'El archivo supera el límite de tamaño del servidor.'
                : 'No se pudo confirmar el resultado. Revisa el listado antes de repetir la operación.', true);
            Liberar();
        }
        Solicitud.onerror = ErrorImportacion;
        Solicitud.onload = function () {
            const Respuesta = Solicitud.response;
            const Destino = Respuesta && typeof Respuesta.redirect === 'string' && UrlLocal(Respuesta.redirect);
            if (Solicitud.status === 200 && Destino) {
                EnCurso = false;
                Estado.terminar('Mostrando el resultado…');
                Liberar();
                location.assign(Destino.href);
            } else {
                ErrorImportacion();
            }
        };
        EnCurso = true;
        Solicitud.send(Datos);
        return true;
    }

    function Descargar(Url) {
        if (EnCurso) return true;
        const Estado = CrearEstado('Exportando archivo');
        const Liberar = CrearDialogo(Estado);
        if (!Liberar) return false;
        Estado.actualizar('Preparando el archivo en el servidor…');
        const Solicitud = new XMLHttpRequest();
        Solicitud.open('GET', Url);
        Solicitud.responseType = 'blob';
        const EsRespaldo = /\/(?:ExportarDatosBD|RespaldoCompleto)\.php$/i.test(Url.pathname);
        const Servidor = EsRespaldo ? SeguirServidor(Solicitud, Estado) : null;
        if (Servidor) Solicitud.addEventListener('loadend', Servidor.detener);
        Solicitud.onprogress = Evento => {
            Servidor?.detener();
            Estado.actualizar('Descargando archivo…', Evento);
        };
        function Terminar(Texto, Error) {
            EnCurso = false;
            Estado.terminar(Texto, Error);
            Liberar();
        }
        Solicitud.onerror = () => Terminar('Se interrumpió la descarga. Intenta nuevamente.', true);
        Solicitud.onload = function () {
            const Disposicion = Solicitud.getResponseHeader('Content-Disposition') || '';
            const Archivo = Disposicion.match(/(?:^|;)\s*filename="([^"]+)"/i);
            if (Solicitud.status === 413) {
                Terminar('El archivo supera el límite de esta exportación. Reduce el rango o, para reportes, elige Excel si está disponible.', true);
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
        Servidor?.iniciar();
        Solicitud.send();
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
