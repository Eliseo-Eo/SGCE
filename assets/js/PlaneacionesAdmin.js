document.addEventListener('DOMContentLoaded', function () {
    var MenuAbierto = null;
    document.querySelectorAll('.PlaneacionOpciones').forEach(function (Contenedor) {
        var Menu = Contenedor.querySelector('.PlaneacionAdminActions');
        var Boton = Contenedor.querySelector('.PlaneacionOpcionesTrigger');
        if (!Menu || !Boton) return;
        function Posicionar() {
            var Rect = Boton.getBoundingClientRect();
            var Ancho = Math.min(220, window.innerWidth - 24);
            var Izquierda = Math.max(12, Math.min(Rect.right - Ancho, window.innerWidth - Ancho - 12));
            var Arriba = Rect.bottom + 6;
            if (Arriba + Menu.offsetHeight > window.innerHeight - 12 && Rect.top - Menu.offsetHeight - 6 >= 12) Arriba = Rect.top - Menu.offsetHeight - 6;
            Menu.style.left = Math.round(Izquierda) + 'px';
            Menu.style.top = Math.round(Arriba) + 'px';
            Menu.style.width = Ancho + 'px';
        }
        function Cerrar() {
            if (MenuAbierto !== Cerrar) return;
            MenuAbierto = null;
            Boton.setAttribute('aria-expanded', 'false');
            Menu.classList.remove('show', 'PlaneacionMenuFlotante');
            Menu.removeAttribute('style');
            Contenedor.appendChild(Menu);
            window.removeEventListener('resize', Posicionar);
            window.removeEventListener('scroll', Posicionar, true);
        }
        Boton.addEventListener('click', function () {
            if (MenuAbierto === Cerrar) { Cerrar(); return; }
            if (MenuAbierto) MenuAbierto();
            document.body.appendChild(Menu);
            Menu.classList.add('show', 'PlaneacionMenuFlotante');
            Boton.setAttribute('aria-expanded', 'true');
            MenuAbierto = Cerrar;
            Posicionar();
            window.addEventListener('resize', Posicionar);
            window.addEventListener('scroll', Posicionar, true);
        });
        document.addEventListener('click', function (Evento) {
            if (MenuAbierto === Cerrar && !Contenedor.contains(Evento.target) && !Menu.contains(Evento.target)) Cerrar();
            else if (MenuAbierto === Cerrar && Menu.contains(Evento.target)) Cerrar();
        });
        document.addEventListener('keydown', function (Evento) {
            if (Evento.key === 'Escape' && MenuAbierto === Cerrar) { Cerrar(); Boton.focus(); }
        });
    });

    /* Calendario progresivo: una sola planeación por operación. */
    var CalendarModal = document.getElementById('PlaneacionesCalendarioModal');
    if (CalendarModal) {
        var NumeroInput = document.getElementById('PlaneacionesCalendarioNumero');
        var TituloModal = document.getElementById('PlaneacionesCalendarioModalTitulo');
        var EstadoModal = document.getElementById('PlaneacionesCalendarioEstado');
        var AperturaInput = document.getElementById('PlaneacionesCalendarioApertura');
        var CierreInput = document.getElementById('PlaneacionesCalendarioCierre');
        var EliminarBtn = document.getElementById('PlaneacionesCalendarioEliminar');
        var ClasesEstado = ['PlaneacionVentanaSinConfigurar', 'PlaneacionVentanaProxima', 'PlaneacionVentanaAbierta', 'PlaneacionVentanaCerrada'];
        var CierreMinOriginal = CierreInput ? (CierreInput.getAttribute('min') || '') : '';

        var SincronizarMinimoCierre = function () {
            if (!AperturaInput || !CierreInput) { return; }
            var Minimo = AperturaInput.value || CierreMinOriginal;
            if (CierreMinOriginal && (!Minimo || CierreMinOriginal > Minimo)) { Minimo = CierreMinOriginal; }
            CierreInput.setAttribute('min', Minimo || '');
            if (AperturaInput.value && CierreInput.value && CierreInput.value < AperturaInput.value) {
                CierreInput.value = AperturaInput.value;
            }
        };

        CalendarModal.addEventListener('show.bs.modal', function (Evento) {
            var Trigger = Evento.relatedTarget;
            if (!Trigger || !Trigger.matches('[data-planeacion-calendar-edit]')) { return; }
            var Numero = Trigger.dataset.numero || '1';
            var Apertura = Trigger.dataset.apertura || '';
            var Cierre = Trigger.dataset.cierre || '';
            var Estado = Trigger.dataset.estado || 'SIN CALENDARIO';
            var EstadoClase = Trigger.dataset.estadoClase || 'PlaneacionVentanaSinConfigurar';
            var Configurado = Trigger.dataset.configurado === '1';

            if (NumeroInput) { NumeroInput.value = Numero; }
            if (TituloModal) { TituloModal.textContent = 'Planeación ' + Numero; }
            if (AperturaInput) { AperturaInput.value = Apertura; }
            if (CierreInput) { CierreInput.value = Cierre; }
            if (EstadoModal) {
                ClasesEstado.forEach(function (Clase) { EstadoModal.classList.remove(Clase); });
                if (ClasesEstado.indexOf(EstadoClase) === -1) { EstadoClase = 'PlaneacionVentanaSinConfigurar'; }
                EstadoModal.classList.add(EstadoClase);
                EstadoModal.textContent = Estado;
            }
            if (EliminarBtn) { EliminarBtn.hidden = !Configurado; }
            SincronizarMinimoCierre();
        });

        if (AperturaInput) { AperturaInput.addEventListener('change', SincronizarMinimoCierre); }
    }

    var Estados = {
        SUBIDA: {
            Clase: 'EstadoSubida',
            Icono: 'fa-clock',
            Titulo: 'Planeación en revisión',
            Texto: 'La planeación queda marcada como pendiente de análisis o seguimiento.',
            Placeholder: 'Puedes dejar una nota opcional de seguimiento para el docente.'
        },
        APROBADA: {
            Clase: 'EstadoAprobada',
            Icono: 'fa-circle-check',
            Titulo: 'Planeación aprobada',
            Texto: 'La entrega cumple con la revisión y quedará registrada como aprobada.',
            Placeholder: 'Puedes escribir una felicitación, comentario o dejar la nota vacía.'
        },
        DEVUELTA: {
            Clase: 'EstadoDevuelta',
            Icono: 'fa-triangle-exclamation',
            Titulo: 'Planeación devuelta para corrección',
            Texto: 'La entrega será regresada al docente. La nota debe explicar qué corregir.',
            Placeholder: 'Indica con claridad qué fecha, contenido, formato o evidencia debe corregirse.'
        }
    };

    document.querySelectorAll('.PlaneacionReviewModal').forEach(function (Modal) {
        var Select = Modal.querySelector('.PlaneacionReviewSelect');
        var Icon = Modal.querySelector('.PlaneacionReviewPreviewIcon i');
        var Titulo = Modal.querySelector('.PlaneacionReviewPreviewTitle');
        var Texto = Modal.querySelector('.PlaneacionReviewPreviewText');
        var Nota = Modal.querySelector('.PlaneacionReviewNote');
        var ProrrogaBlock = Modal.querySelector('[data-planeacion-prorroga-block]');
        var ProrrogaInput = Modal.querySelector('.PlaneacionProrrogaInput');
        if (!Select || !Icon || !Titulo || !Texto || !Nota) { return; }

        var AplicarEstado = function () {
            var Actual = Estados[Select.value] || Estados.SUBIDA;
            Modal.classList.remove('EstadoSubida', 'EstadoAprobada', 'EstadoDevuelta', 'EstadoPendiente');
            Modal.classList.add(Actual.Clase);
            Icon.className = 'fa-solid ' + Actual.Icono;
            Titulo.textContent = Actual.Titulo;
            Texto.textContent = Actual.Texto;
            Nota.placeholder = Actual.Placeholder;
            Nota.required = Select.value === 'DEVUELTA';
            if (ProrrogaBlock) {
                var MostrarProrroga = Select.value === 'DEVUELTA';
                ProrrogaBlock.hidden = !MostrarProrroga;
                if (ProrrogaInput) {
                    var VentanaCerrada = (ProrrogaBlock.dataset.windowState || '') === 'CERRADA';
                    ProrrogaInput.required = MostrarProrroga && VentanaCerrada;
                }
            }
        };
        Select.addEventListener('change', AplicarEstado);
        AplicarEstado();
    });
});
