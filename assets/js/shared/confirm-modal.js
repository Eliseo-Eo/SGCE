/* SGCE - Módulo compartido: confirm-modal.js */
document.addEventListener('DOMContentLoaded', function(){
    var ModalActual = null;
    var FormularioPendiente = null;
    var EnlacePendiente = null;
    var BotonSubmitPendiente = null;

    function TextoSeguro(Valor, Predeterminado) {
        Valor = String(Valor || '').trim();
        return Valor !== '' ? Valor : Predeterminado;
    }

    function CrearModalConfirmacion() {
        var Existente = document.getElementById('SgceConfirmModalGlobal');
        if (Existente) {
            return Existente;
        }

        var Modal = document.createElement('div');
        Modal.className = 'modal fade SgceConfirmModal SgceModal SgceModal--small';
        Modal.id = 'SgceConfirmModalGlobal';
        Modal.tabIndex = -1;
        Modal.setAttribute('aria-hidden', 'true');
        Modal.setAttribute('role', 'dialog');
        Modal.setAttribute('aria-modal', 'true');
        Modal.setAttribute('aria-labelledby', 'SgceConfirmTitle');
        Modal.innerHTML = '' +
            '<div class="modal-dialog modal-dialog-centered SgceConfirmDialog SgceModalDialog">' +
                '<div class="modal-content SgceConfirmContent SgceModalContent">' +
                    '<div class="SgceConfirmHeader SgceModalHeader">' +
                        '<div class="SgceConfirmIcon SgceModalIcon" aria-hidden="true"><i class="fa-solid fa-triangle-exclamation"></i></div>' +
                        '<div class="SgceModalHeading">' +
                            '<p class="SgceModalEyebrow" id="SgceConfirmSubtitle">REVISIÓN NECESARIA</p>' +
                            '<h4 class="SgceModalTitle" id="SgceConfirmTitle">CONFIRMAR ACCIÓN</h4>' +
                            '<p class="SgceModalContext">Revisa la información antes de continuar</p>' +
                        '</div>' +
                        '<button type="button" class="SgceModalClose" data-bs-dismiss="modal" aria-label="Cerrar"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>' +
                    '</div>' +
                    '<div class="SgceConfirmBody SgceModalBody">' +
                        '<div class="SgceModalBanner">' +
                            '<i class="fa-solid fa-triangle-exclamation SgceModalBannerIcon" aria-hidden="true"></i>' +
                            '<div><p class="SgceConfirmMessage" id="SgceConfirmMessage">¿DESEAS CONTINUAR?</p></div>' +
                        '</div>' +
                        '<div class="SgceModalRecord" hidden><i class="fa-solid fa-file-lines" aria-hidden="true"></i><strong></strong></div>' +
                        '<div class="SgceConfirmDetail SgceModalNote"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span id="SgceConfirmDetail">Revisa la información antes de confirmar.</span></div>' +
                    '</div>' +
                    '<div class="SgceConfirmActions SgceModalFooter">' +
                        '<button type="button" class="SgceConfirmCancel SgceModalButton SgceModalButton--cancel" data-bs-dismiss="modal"><i class="fa-solid fa-xmark" aria-hidden="true"></i><span>CANCELAR</span></button>' +
                        '<button type="button" class="SgceConfirmAccept SgceModalButton SgceModalButton--primary" id="SgceConfirmAccept"><i class="fa-solid fa-check" aria-hidden="true"></i> CONFIRMAR</button>' +
                    '</div>' +
                '</div>' +
            '</div>';
        Modal.addEventListener('keydown', function(Evento) {
            if (Evento.key !== 'Tab' || !Modal.classList.contains('show')) return;
            var Controles = Array.from(Modal.querySelectorAll(
                'button:not(:disabled), a[href], input:not(:disabled):not([type="hidden"]), select:not(:disabled), textarea:not(:disabled), [tabindex]'
            )).filter(function(Control) {
                return Control.tabIndex >= 0 && Control.getClientRects().length > 0
                    && getComputedStyle(Control).visibility === 'visible' && !Control.closest('[inert]');
            });
            Evento.preventDefault();
            if (!Controles.length) { Modal.focus(); return; }
            var Indice = Controles.indexOf(document.activeElement);
            var Incremento = Evento.shiftKey ? -1 : 1;
            var Siguiente = Indice < 0 ? (Evento.shiftKey ? Controles.length - 1 : 0)
                : (Indice + Incremento + Controles.length) % Controles.length;
            Controles[Siguiente].focus({preventScroll: true});
        });
        Modal.addEventListener('hide.bs.modal', function(Evento) {
            if (Modal.dataset.sgceOperacionActiva === '1') Evento.preventDefault();
        });
        document.body.appendChild(Modal);
        return Modal;
    }

    function ConfigurarModalDesde(Elemento) {
        var Modal = CrearModalConfirmacion();
        Modal.dataset.sgceConfirmContext = Elemento.dataset.sgceConfirmContext || '';
        Modal.querySelector('.SgceOperacionEstado')?.remove();
        var TipoConfirmacion = TextoSeguro(Elemento.dataset.sgceConfirm, 'normal').toLowerCase();
        var EsLogout = TipoConfirmacion === 'logout' || TipoConfirmacion === 'salir' || TipoConfirmacion === 'cerrar-sesion';
        var TiposPeligrosos = ['danger', 'delete', 'remove', 'trash', 'eliminar', 'borrar', 'destroy'];
        var EsPeligroso = TiposPeligrosos.indexOf(TipoConfirmacion) !== -1;
        Modal.classList.toggle('SgceConfirmModalLogout', EsLogout);
        if (EsLogout) Modal.setAttribute('aria-describedby', 'SgceConfirmDetail');
        else Modal.removeAttribute('aria-describedby');
        Modal.classList.toggle('SgceConfirmModalDanger', EsPeligroso && !EsLogout);
        Modal.classList.toggle('SgceModal--danger', EsPeligroso && !EsLogout);
        var Registro = Modal.querySelector('.SgceModalRecord');
        var NombreRegistro = TextoSeguro(Elemento.dataset.sgceConfirmRecord, '');
        Registro.hidden = !NombreRegistro;
        Registro.querySelector('strong').textContent = NombreRegistro;
        Modal.querySelector('.SgceConfirmCancel span').textContent = TextoSeguro(Elemento.dataset.sgceConfirmCancel, EsLogout ? 'Cancelar' : 'CANCELAR');
        var Icono = TextoSeguro(Elemento.dataset.sgceConfirmIcon, EsLogout ? 'fa-right-from-bracket' : 'fa-file-import');
        var Titulo = TextoSeguro(Elemento.dataset.sgceConfirmTitle, 'CONFIRMAR ACCIÓN');
        var Subtitulo = TextoSeguro(Elemento.dataset.sgceConfirmSubtitle, Elemento.dataset.sgceConfirm === 'logout' ? 'SALIDA DEL SISTEMA' : 'IMPORTACIÓN DE DATOS');
        var Mensaje = TextoSeguro(Elemento.dataset.sgceConfirmMessage, '¿DESEAS CONTINUAR?');
        var Detalle = TextoSeguro(Elemento.dataset.sgceConfirmDetail, 'Revisa la información antes de confirmar.');
        var Boton = TextoSeguro(Elemento.dataset.sgceConfirmButton, 'SÍ, CONTINUAR');

        Modal.querySelector('.SgceConfirmIcon i').className = 'fa-solid ' + Icono;
        Modal.querySelector('#SgceConfirmTitle').textContent = EsLogout ? '¿Cerrar sesión?' : Titulo;
        Modal.querySelector('#SgceConfirmSubtitle').textContent = EsLogout ? 'Sesión de SGCE' : Subtitulo;
        Modal.querySelector('#SgceConfirmMessage').textContent = Mensaje;
        Modal.querySelector('#SgceConfirmDetail').textContent = EsLogout ? 'Para volver a entrar a SGCE, inicia sesión de nuevo.' : Detalle;

        var BotonAceptar = Modal.querySelector('#SgceConfirmAccept');
        BotonAceptar.disabled = false;
        var IconoAceptar = document.createElement('i');
        IconoAceptar.className = EsLogout ? 'fa-solid fa-right-from-bracket' : 'fa-solid fa-check';
        IconoAceptar.setAttribute('aria-hidden', 'true');
        BotonAceptar.replaceChildren(IconoAceptar, ' ' + (EsLogout ? 'Cerrar sesión' : Boton));
        BotonAceptar.dataset.loadingText = TextoSeguro(Elemento.dataset.sgceConfirmLoading, 'PROCESANDO...');

        return Modal;
    }

    function AbrirConfirmacionSinBootstrap(ModalElemento) {
        var Disparador = document.activeElement;
        var Fondo = document.createElement('div');
        Fondo.className = 'modal-backdrop fade show SgceModalFallbackBackdrop';
        document.body.appendChild(Fondo);
        var BodyYaBloqueado = document.body.classList.contains('modal-open');
        document.body.classList.add('modal-open', 'SgceModalFallbackOpen');
        ModalElemento.classList.add('SgceModalFallback');
        ModalElemento.style.display = 'block';
        ModalElemento.classList.add('show');
        ModalElemento.removeAttribute('aria-hidden');
        ModalElemento.setAttribute('aria-modal', 'true');
        var Cerrada = false;
        function Cerrar() {
            if (Cerrada || ModalElemento.dataset.sgceOperacionActiva === '1') return;
            Cerrada = true;
            ModalElemento.classList.remove('show', 'SgceModalFallback');
            ModalElemento.style.display = 'none';
            ModalElemento.setAttribute('aria-hidden', 'true');
            ModalElemento.removeAttribute('aria-modal');
            ModalElemento.removeEventListener('keydown', Teclado);
            ModalElemento.removeEventListener('click', Cancelar);
            Fondo.remove();
            document.body.classList.remove('SgceModalFallbackOpen');
            if (!BodyYaBloqueado) document.body.classList.remove('modal-open');
            if (Disparador && Disparador.isConnected && !Disparador.disabled && typeof Disparador.focus === 'function') Disparador.focus({preventScroll:true});
        }
        function Cancelar(Evento) {
            if (Evento.target.closest && Evento.target.closest('[data-bs-dismiss="modal"]')) Cerrar();
        }
        function Teclado(Evento) {
            if (Evento.key === 'Escape') { Evento.preventDefault(); Cerrar(); return; }

        }
        ModalElemento.addEventListener('click', Cancelar);
        ModalElemento.addEventListener('keydown', Teclado);
        ModalActual = {hide: Cerrar};
        var BotonCancelar = ModalElemento.querySelector('.SgceConfirmCancel');
        if (BotonCancelar) BotonCancelar.focus();
    }

    function AbrirConfirmacion(Elemento) {
        var ModalElemento = ConfigurarModalDesde(Elemento);

        if (window.bootstrap && bootstrap.Modal) {
            document.body.classList.add('SgceConfirmBackdropHelper');
            ModalElemento.addEventListener('hidden.bs.modal', function(){
                document.body.classList.remove('SgceConfirmBackdropHelper');
            }, { once: true });
            var Disparador = document.activeElement;
            ModalElemento.addEventListener('shown.bs.modal', function(){
                var Cancelar = ModalElemento.querySelector('.SgceConfirmCancel');
                if (Cancelar) { Cancelar.focus(); }
            }, { once: true });
            ModalElemento.addEventListener('hidden.bs.modal', function(){
                if (Disparador && Disparador.isConnected && typeof Disparador.focus === 'function' && !Disparador.disabled) {
                    Disparador.focus({ preventScroll: true });
                }
            }, { once: true });
            ModalActual = bootstrap.Modal.getOrCreateInstance(ModalElemento, { backdrop: 'static', keyboard: true });
            ModalActual.show();
        } else {
            AbrirConfirmacionSinBootstrap(ModalElemento);
        }
    }

    function AgregarSubmitter(Formulario, Boton) {
        if (!Boton || !Boton.name) {
            return;
        }
        var YaExiste = Formulario.querySelector('input[type="hidden"][data-sgce-submit-clone="1"][name="' + Boton.name + '"]');
        if (YaExiste) {
            YaExiste.value = Boton.value;
            return;
        }
        var Campo = document.createElement('input');
        Campo.type = 'hidden';
        Campo.name = Boton.name;
        Campo.value = Boton.value;
        Campo.dataset.sgceSubmitClone = '1';
        Formulario.appendChild(Campo);
    }

    function ConfirmacionOmiteValidacion(Formulario, Boton) {
        if (!Formulario) {
            return false;
        }

        if (Formulario.noValidate || Formulario.hasAttribute('novalidate')) {
            return true;
        }

        if (Boton && (Boton.formNoValidate || Boton.hasAttribute('formnovalidate'))) {
            return true;
        }

        var Tipo = TextoSeguro(Formulario.dataset.sgceConfirm, '').toLowerCase();
        var TiposSinValidacion = ['danger', 'delete', 'remove', 'trash', 'eliminar', 'borrar', 'destroy'];
        return TiposSinValidacion.indexOf(Tipo) !== -1;
    }

    function FormularioConfirmacionValido(Formulario, Boton) {
        if (!Formulario) {
            return false;
        }

        if (ConfirmacionOmiteValidacion(Formulario, Boton)) {
            return true;
        }

        if (typeof Formulario.checkValidity === 'function' && !Formulario.checkValidity()) {
            if (typeof Formulario.reportValidity === 'function') {
                Formulario.reportValidity();
            }
            return false;
        }

        var CamposArchivo = Formulario.querySelectorAll('input[type="file"][required]');
        for (var I = 0; I < CamposArchivo.length; I++) {
            var CampoArchivo = CamposArchivo[I];
            if (!CampoArchivo.files || CampoArchivo.files.length === 0) {
                CampoArchivo.focus();
                if (typeof CampoArchivo.reportValidity === 'function') {
                    CampoArchivo.reportValidity();
                }
                return false;
            }
        }

        return true;
    }

    function EnviarFormularioConfirmado() {
        if (!FormularioPendiente) {
            return;
        }

        const ModalElemento = document.getElementById('SgceConfirmModalGlobal');
        if (window.SgceIniciarImportacion?.(FormularioPendiente, BotonSubmitPendiente, ModalElemento)) return;

        FormularioPendiente.dataset.sgceConfirmado = '1';
        AgregarSubmitter(FormularioPendiente, BotonSubmitPendiente);

        if (ModalActual && typeof ModalActual.hide === 'function') {
            try { ModalActual.hide(); } catch (ErrorModal) {}
        }

        if (FormularioPendiente.querySelector('input[type="file"]')) {
            FormularioPendiente.setAttribute('enctype', 'multipart/form-data');
            FormularioPendiente.setAttribute('method', 'POST');
        }
        FormularioPendiente.submit();
    }

    function ConfirmarAccion() {
        var ModalElemento = document.getElementById('SgceConfirmModalGlobal');
        var BotonAceptar = ModalElemento ? ModalElemento.querySelector('#SgceConfirmAccept') : null;
        if (BotonAceptar) {
            BotonAceptar.disabled = true;
            BotonAceptar.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' + TextoSeguro(BotonAceptar.dataset.loadingText, 'PROCESANDO...');
        }

        if (FormularioPendiente) {
            EnviarFormularioConfirmado();
            return;
        }

        if (EnlacePendiente) {
            if (EnlacePendiente.dataset.sgceConfirm === 'logout') {
                var Token = document.querySelector('[data-sgce-csrf-token], input[name="CsrfToken"]');
                if (Token) {
                    var FormularioSalida = document.createElement('form');
                    FormularioSalida.method = 'post';
                    FormularioSalida.action = 'Logout.php';
                    var Campo = document.createElement('input');
                    Campo.type = 'hidden';
                    Campo.name = 'CsrfToken';
                    Campo.value = Token.dataset.sgceCsrfToken || Token.value;
                    FormularioSalida.appendChild(Campo);
                    document.body.appendChild(FormularioSalida);
                    FormularioSalida.submit();
                    return;
                }
            }
            window.location.href = EnlacePendiente.href;
        }
    }

    document.body.addEventListener('submit', function(Evento){
        var Formulario = Evento.target;
        if (!Formulario || !Formulario.matches || !Formulario.matches('form')) {
            return;
        }
        if (Formulario.dataset.sgceConfirmado === '1') {
            return;
        }

        var SubmitterActual = Evento.submitter || document.activeElement || null;
        if (SubmitterActual && SubmitterActual.dataset && SubmitterActual.dataset.sgceSkipConfirm === '1') {
            return;
        }

        var ElementoConfirmacion = null;
        if (SubmitterActual && SubmitterActual.closest) {
            var BotonConfirmacion = SubmitterActual.closest('[data-sgce-confirm]');
            if (BotonConfirmacion && BotonConfirmacion.form === Formulario) {
                ElementoConfirmacion = BotonConfirmacion;
            }
        }
        if (!ElementoConfirmacion && Formulario.matches('form[data-sgce-confirm]')) {
            ElementoConfirmacion = Formulario;
        }
        if (!ElementoConfirmacion) {
            return;
        }

        if (!FormularioConfirmacionValido(Formulario, SubmitterActual)) {
            Evento.preventDefault();
            return;
        }

        Evento.preventDefault();
        FormularioPendiente = Formulario;
        EnlacePendiente = null;
        BotonSubmitPendiente = SubmitterActual;
        AbrirConfirmacion(ElementoConfirmacion);
    }, true);

    document.body.addEventListener('click', function(Evento){
        var Enlace = Evento.target.closest ? Evento.target.closest('a[data-sgce-confirm]') : null;
        if (!Enlace) {
            return;
        }
        Evento.preventDefault();
        EnlacePendiente = Enlace;
        FormularioPendiente = null;
        BotonSubmitPendiente = null;
        AbrirConfirmacion(Enlace);
    });

    document.body.addEventListener('click', function(Evento){
        var Boton = Evento.target.closest ? Evento.target.closest('#SgceConfirmAccept') : null;
        if (!Boton) {
            return;
        }
        Evento.preventDefault();
        ConfirmarAccion();
    });
});
