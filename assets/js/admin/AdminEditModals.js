window.SgceAdminEditModals = (function(){
    function DecorarModalesEdicion(Root) {
        (Root || document).querySelectorAll('.modal[id^="EM"], .modal[id^="EG"], .modal[id^="EAl"], .modal[id^="EAsg"]').forEach(function(Modal){
            const Content = Modal.querySelector('.modal-content');
            const Body = Modal.querySelector('.modal-body');
            const Title = Body ? Body.querySelector('h5, h6') : null;
            if(!Content || !Body || !Title || Body.dataset.editDecorated === '1') return;
            let Titulo = (Title.textContent || 'MODIFICAR REGISTRO').trim().toUpperCase();
            let Subtitulo = 'REVISA LOS DATOS ANTES DE GUARDAR';
            if(Modal.id.indexOf('EMat') === 0) Subtitulo = 'ACTUALIZAR MATERIA DEL GRUPO';
            else if(Modal.id.indexOf('EM') === 0) Subtitulo = 'ACTUALIZAR INFORMACIÓN DEL DOCENTE';
            if(Modal.id.indexOf('EG') === 0) Subtitulo = 'ACTUALIZAR INFORMACIÓN DEL GRUPO';
            if(Modal.id.indexOf('EAl') === 0) Subtitulo = 'ACTUALIZAR INFORMACIÓN DEL ALUMNO';
            if(Modal.id.indexOf('EAsg') === 0) Subtitulo = 'ACTUALIZAR ASIGNACIÓN ACADÉMICA';
            Content.classList.add('EditModalContent');
            Body.classList.add('EditModalBody');
            Body.dataset.editDecorated = '1';
            const Header = document.createElement('div');
            Header.className = 'EditModalHeader';
            const IconoHeader = document.createElement('div');
            IconoHeader.className = 'EditIcon';
            IconoHeader.innerHTML = '<i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>';
            const TituloHeader = document.createElement('h4');
            TituloHeader.className = 'fw-bold mb-1';
            TituloHeader.textContent = Titulo;
            const SubtituloHeader = document.createElement('p');
            SubtituloHeader.className = 'mb-0 opacity-75';
            SubtituloHeader.textContent = Subtitulo;
            Header.appendChild(IconoHeader);
            Header.appendChild(TituloHeader);
            Header.appendChild(SubtituloHeader);
            const Info = document.createElement('div');
            Info.className = 'EditInfoBox';
            Info.innerHTML = '<i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i> LOS CAMBIOS SE GUARDARÁN AL CONFIRMAR.';
            Title.remove();
            Content.insertBefore(Header, Content.firstChild);
            Body.insertBefore(Info, Body.firstChild);
            const SubmitBtn = Body.querySelector('button[type="submit"], button:not([type])');
            if(SubmitBtn){
                SubmitBtn.className = 'BtnSaveEdit';
                SubmitBtn.innerHTML = '<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> GUARDAR CAMBIOS';
                const BtnRow = document.createElement('div'); BtnRow.className = 'row g-2 mt-2';
                const ColCancel = document.createElement('div'); ColCancel.className = 'col-12 col-sm-5';
                ColCancel.innerHTML = '<button type="button" class="BtnCancelEdit" data-bs-dismiss="modal"><i class="fa-solid fa-xmark" aria-hidden="true"></i> CANCELAR</button>';
                const ColSave = document.createElement('div'); ColSave.className = 'col-12 col-sm-7';
                SubmitBtn.parentNode.insertBefore(BtnRow, SubmitBtn); BtnRow.appendChild(ColCancel); BtnRow.appendChild(ColSave); ColSave.appendChild(SubmitBtn);
            }
        });
    }

    function DesenfocarSiEstaEnModalOculta() {
        var Activo = document.activeElement;
        if (!Activo || !Activo.closest) return;
        var Modal = Activo.closest('.modal');
        if (Modal && !Modal.classList.contains('show') && typeof Activo.blur === 'function') {
            try { Activo.blur(); } catch (ErrorBlur) {}
        }
    }

    function PrepararModalAsignacion(Modal) {
        if (!Modal) return;
        Modal.removeAttribute('aria-hidden');
        Modal.style.removeProperty('display');
        Modal.style.removeProperty('pointer-events');
        Modal.style.removeProperty('visibility');
        if (window.SgceCerrarSearchableSelects) {
            try { window.SgceCerrarSearchableSelects(Modal); } catch (ErrorCerrar) {}
        }
    }

    function AbrirModalAsignacion(Boton) {
        if (!Boton) return;
        var Selector = Boton.getAttribute('data-bs-target') || Boton.getAttribute('href') || '';
        if (!Selector || Selector.charAt(0) !== '#') return;
        var Modal = document.querySelector(Selector);
        if (!Modal) return;
        DesenfocarSiEstaEnModalOculta();
        PrepararModalAsignacion(Modal);
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(Modal, {backdrop:true, keyboard:true}).show();
        } else {
            Modal.classList.add('show');
            Modal.style.display = 'block';
            Modal.removeAttribute('aria-hidden');
            Modal.setAttribute('aria-modal', 'true');
        }
    }

    function ObtenerSubmitterOcultoAsignacion(Formulario, BotonVisible) {
        if (!Formulario || !BotonVisible) return null;
        var Nombre = BotonVisible.getAttribute('name') || 'DelAsignacion';
        var Valor = BotonVisible.getAttribute('value') || BotonVisible.value || '';
        var Submitter = null;
        var Candidatos = Formulario.querySelectorAll('button[data-sgce-asignacion-submitter="1"]');
        for (var I = 0; I < Candidatos.length; I++) {
            if (Candidatos[I].getAttribute('name') === Nombre) {
                Submitter = Candidatos[I];
                break;
            }
        }
        if (!Submitter) {
            Submitter = document.createElement('button');
            Submitter.type = 'submit';
            Submitter.hidden = true;
            Submitter.tabIndex = -1;
            Submitter.setAttribute('aria-hidden', 'true');
            Submitter.setAttribute('data-sgce-asignacion-submitter', '1');
            Submitter.setAttribute('formnovalidate', 'formnovalidate');
            Formulario.appendChild(Submitter);
        }
        Submitter.name = Nombre;
        Submitter.value = Valor;
        Submitter.formNoValidate = true;
        return Submitter;
    }

    function SolicitarConfirmacionEliminacion(Boton) {
        if (!Boton) return;
        var Formulario = Boton.closest('form');
        if (!Formulario) return;
        DesenfocarSiEstaEnModalOculta();
        Formulario.noValidate = true;
        Formulario.setAttribute('novalidate', 'novalidate');
        Boton.formNoValidate = true;
        Boton.setAttribute('formnovalidate', 'formnovalidate');
        var Submitter = ObtenerSubmitterOcultoAsignacion(Formulario, Boton);
        if (typeof Formulario.requestSubmit === 'function' && Submitter) {
            Formulario.requestSubmit(Submitter);
            return;
        }
        try { Boton.focus({preventScroll:true}); } catch (ErrorFocus) {}
        var EventoSubmit;
        if (typeof SubmitEvent === 'function') {
            EventoSubmit = new SubmitEvent('submit', {bubbles:true, cancelable:true, submitter:Submitter || Boton});
        } else {
            EventoSubmit = new Event('submit', {bubbles:true, cancelable:true});
        }
        if (Formulario.dispatchEvent(EventoSubmit)) {
            var Hidden = document.createElement('input');
            Hidden.type = 'hidden';
            Hidden.name = Boton.getAttribute('name') || 'DelAsignacion';
            Hidden.value = Boton.getAttribute('value') || Boton.value || '';
            Formulario.appendChild(Hidden);
            Formulario.submit();
        }
    }



    function EventoPunto(Evento) {
        var Fuente = Evento;
        if (Evento && Evento.changedTouches && Evento.changedTouches.length) Fuente = Evento.changedTouches[0];
        else if (Evento && Evento.touches && Evento.touches.length) Fuente = Evento.touches[0];
        if (!Fuente || typeof Fuente.clientX !== 'number' || typeof Fuente.clientY !== 'number') return null;
        return {x: Fuente.clientX, y: Fuente.clientY};
    }

    function HayModalVisible() {
        return !!document.querySelector('.modal.show,.modal-backdrop.show');
    }

    function AccionAsignacionVisibleEnPunto(Evento) {
        if (HayModalVisible()) return null;
        var Punto = EventoPunto(Evento);
        if (!Punto) return null;
        var Selector = '#TableAsig .ExportIcon,#TableAsig .BtnAsignacionEdit,#TableAsig .BtnAsignacionDelete';
        var Acciones = document.querySelectorAll(Selector);
        for (var I = Acciones.length - 1; I >= 0; I--) {
            var Accion = Acciones[I];
            if (!Accion || typeof Accion.getBoundingClientRect !== 'function') continue;
            var Rect = Accion.getBoundingClientRect();
            if (!Rect || Rect.width <= 0 || Rect.height <= 0) continue;
            var Estilo = window.getComputedStyle ? window.getComputedStyle(Accion) : null;
            if (Estilo && (Estilo.visibility === 'hidden' || Estilo.display === 'none' || Estilo.pointerEvents === 'none')) continue;
            if (Punto.x >= Rect.left && Punto.x <= Rect.right && Punto.y >= Rect.top && Punto.y <= Rect.bottom) {
                return Accion;
            }
        }
        return null;
    }

    var UltimaAccionAsignacion = null;
    var UltimaAccionAsignacionTiempo = 0;

    function DebeIgnorarAccionDuplicada(Accion) {
        var Ahora = Date.now ? Date.now() : new Date().getTime();
        if (UltimaAccionAsignacion === Accion && (Ahora - UltimaAccionAsignacionTiempo) < 420) return true;
        UltimaAccionAsignacion = Accion;
        UltimaAccionAsignacionTiempo = Ahora;
        return false;
    }

    function AbrirExportacionAsignacion(Enlace) {
        if (!Enlace || !Enlace.href) return;
        DesenfocarSiEstaEnModalOculta();
        var Destino = (Enlace.getAttribute('target') || '').toLowerCase();
        if (Destino === '_blank') {
            var Ventana = null;
            try { Ventana = window.open(Enlace.href, '_blank', 'noopener'); } catch (ErrorOpen) {}
            if (!Ventana) { window.location.href = Enlace.href; }
            return;
        }
        window.location.href = Enlace.href;
    }

    function EjecutarAccionAsignacion(Accion) {
        if (!Accion || DebeIgnorarAccionDuplicada(Accion)) return;
        if (Accion.classList && Accion.classList.contains('ExportIcon')) {
            AbrirExportacionAsignacion(Accion);
            return;
        }
        if (Accion.classList && Accion.classList.contains('BtnAsignacionEdit')) {
            AbrirModalAsignacion(Accion);
            return;
        }
        if (Accion.classList && Accion.classList.contains('BtnAsignacionDelete')) {
            SolicitarConfirmacionEliminacion(Accion);
        }
    }

    function CapturarAccionAsignacionPorPunto(Evento) {
        var Accion = (Evento.target && Evento.target.closest)
            ? Evento.target.closest('#TableAsig .ExportIcon,#TableAsig .BtnAsignacionEdit,#TableAsig .BtnAsignacionDelete')
            : null;
        if (!Accion) Accion = AccionAsignacionVisibleEnPunto(Evento);
        if (!Accion) return;
        Evento.preventDefault();
        Evento.stopPropagation();
        if (typeof Evento.stopImmediatePropagation === 'function') Evento.stopImmediatePropagation();
        EjecutarAccionAsignacion(Accion);
    }

    function InstalarAccionesAsignaciones() {
        if (document.documentElement.dataset.sgceAsignacionesActionsBound === '1') return;
        document.documentElement.dataset.sgceAsignacionesActionsBound = '1';

        document.addEventListener('click', CapturarAccionAsignacionPorPunto, true);
        document.addEventListener('pointerup', CapturarAccionAsignacionPorPunto, true);
        document.addEventListener('touchend', CapturarAccionAsignacionPorPunto, {capture:true, passive:false});

        document.addEventListener('hide.bs.modal', function(Evento){
            var Modal = Evento.target;
            var Activo = document.activeElement;
            if (Modal && Activo && Modal.contains(Activo) && typeof Activo.blur === 'function') {
                try { Activo.blur(); } catch (ErrorBlur) {}
            }
        }, true);
    }

    InstalarAccionesAsignaciones();
    return {DecorarModalesEdicion:DecorarModalesEdicion,InstalarAccionesAsignaciones:InstalarAccionesAsignaciones};
})();
