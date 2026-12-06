document.addEventListener('DOMContentLoaded', function(){
    let SgceServerFilterAbort = null;
    const SgceModalesTrasladadas = new WeakMap();
    const SgceModalesEnUso = new WeakSet();

    document.addEventListener('show.bs.modal', function(Evento){
        const Modal = Evento.target;
        // El evento conserva el contenedor de origen aunque la modal ya se haya movido al body.
        const Contenedor = Evento.composedPath().find(Nodo => Nodo.matches?.('[data-sgce-partial-modals]'));
        if (Contenedor) {
            if (!SgceModalesTrasladadas.has(Contenedor)) SgceModalesTrasladadas.set(Contenedor, new Set());
            SgceModalesTrasladadas.get(Contenedor).add(Modal);
        }
        queueMicrotask(function(){
            if (!Evento.defaultPrevented) SgceModalesEnUso.add(Modal);
        });
    }, true);

    document.addEventListener('hidden.bs.modal', function(Evento){
        SgceModalesEnUso.delete(Evento.target);
    }, true);

    function SgceServerRegion(Elemento) {
        if (!Elemento) return null;
        return Elemento.closest('[data-sgce-server-region], .AlumnosTableCard, .MateriasTableCard, .AsignacionesTableCard, .SgceBitacoraCard');
    }

    function SgceServerTab(Form) {
        const TabControl = Form ? Form.querySelector('input[name="Tab"]') : null;
        return TabControl ? (TabControl.value || '').toLowerCase() : '';
    }

    function SgceAdminEndpointPorTab(Tab) {
        const Mapa = {
            maestros: 'api/admin/maestros.php',
            grupos: 'api/admin/grupos.php',
            expedientes: 'api/admin/expedientes.php',
            alumnos: 'api/admin/alumnos.php',
            materias: 'api/admin/materias.php',
            asignaciones: 'api/admin/asignaciones.php',
            bitacora: 'api/admin/bitacora.php'
        };
        return Mapa[Tab] || '';
    }

    function SgceBuscarControlPorNombre(Root, Nombre) {
        if (!Root || !Nombre) return null;
        const Controles = Root.querySelectorAll('input, select, textarea');
        for (let I = 0; I < Controles.length; I++) {
            const Control = Controles[I];
            if (Control.name !== Nombre) continue;
            if (Control.classList.contains('SgceFechaFuente')) {
                return Control.nextElementSibling?.querySelector('.SgceFechaTexto') || Control;
            }
            return Control;
        }
        return null;
    }

    function SgceActualizarSearchableSelectVisual(Select) {
        if (!Select) return;
        const Wrapper = Select.nextElementSibling && Select.nextElementSibling.classList && Select.nextElementSibling.classList.contains('SgceSearchableSelectWrap')
            ? Select.nextElementSibling
            : null;
        if (!Wrapper) return;

        const Texto = Wrapper.querySelector('.SgceSearchableSelectText');
        const Input = Wrapper.querySelector('.SgceSearchableSelectInput');
        const Opcion = Select.options[Select.selectedIndex] || Select.options[0] || null;

        if (Texto) Texto.textContent = Opcion ? (Opcion.textContent || '').trim() : 'Seleccionar...';
        if (Input) Input.value = '';
        Wrapper.classList.remove('is-open');
        Wrapper.classList.toggle('SgceSearchableSelectEmpty', Select.value === '');
        const Button = Wrapper.querySelector('.SgceSearchableSelectButton');
        if (Button) Button.setAttribute('aria-expanded', 'false');
    }

    function SgceRestablecerControlFiltro(Control) {
        if (!Control) return;

        const Tag = (Control.tagName || '').toUpperCase();
        const Tipo = (Control.type || '').toLowerCase();
        const Nombre = (Control.name || '').toLowerCase();

        if (Tipo === 'hidden') {
            if (Nombre.indexOf('pag') === 0) Control.value = '1';
            return;
        }

        if (Tag === 'SELECT') {
            let IndiceVacio = -1;
            Array.from(Control.options || []).some(function(Opcion, Indice){
                if ((Opcion.value || '') === '') {
                    IndiceVacio = Indice;
                    return true;
                }
                return false;
            });

            if (IndiceVacio >= 0) {
                Control.selectedIndex = IndiceVacio;
                Control.value = '';
            } else if (Control.options && Control.options.length) {
                Control.selectedIndex = 0;
                Control.value = Control.options[0].value;
            } else {
                Control.selectedIndex = -1;
                Control.value = '';
            }

            SgceActualizarSearchableSelectVisual(Control);
            return;
        }

        if (Tipo === 'checkbox' || Tipo === 'radio') {
            Control.checked = false;
            return;
        }

        Control.value = '';
    }

    function SgceLimpiarFormularioServidor(Form) {
        if (!Form) return;

        Form.querySelectorAll('input, select, textarea').forEach(function(Control){
            SgceRestablecerControlFiltro(Control);
        });
    }

    function SgceUrlDesdeFormulario(Form, BaseUrl) {
        const Url = new URL(BaseUrl || Form.getAttribute('action') || window.location.href, window.location.href);
        Url.search = '';
        const Datos = new FormData(Form);
        Datos.forEach(function(Valor, Clave){
            Url.searchParams.set(Clave, Valor);
        });
        return Url;
    }


    function SgceReiniciarComponentesParciales(Region) {
        if (window.SgceAdminCore && typeof window.SgceAdminCore.Inicializar === 'function') window.SgceAdminCore.Inicializar(document);
        if (window.SgceInicializarSearchableSelects) window.SgceInicializarSearchableSelects(document);
        InicializarServerFilters(Region || document);
    }

    function SgceNotificarTablaActualizada(Region) {
        const Detalle = {region: Region || document};
        const Refrescar = function(){
            if (window.SgceResponsiveTablesRefresh) window.SgceResponsiveTablesRefresh();
            window.dispatchEvent(new CustomEvent('sgce:table-updated', {detail: Detalle}));
        };

        Refrescar();
        window.requestAnimationFrame(Refrescar);
        window.setTimeout(Refrescar, 90);
    }

    function SgceAplicarRespuestaParcial(Json, RegionActual, AdminUrl, FocusInfo, Signal) {
        const Tab = SgceServerTab(RegionActual?.querySelector('form[data-sgce-server-filter="1"]'));
        const Campos = ['tbody', 'pager', 'modals', 'count', 'url'];
        if (!Tab || !Json || Json.ok !== true || Json.tab !== Tab ||
            !Campos.every(Campo => typeof Json[Campo] === 'string') || !Json.url) {
            window.location.href = AdminUrl.toString();
            return;
        }

        const Destino = new URL(Json.url, AdminUrl);
        if (Destino.origin !== AdminUrl.origin || Destino.pathname !== AdminUrl.pathname || Destino.searchParams.get('Tab') !== Tab) {
            window.location.href = AdminUrl.toString();
            return;
        }

        const Tbody = RegionActual.querySelector('tbody[data-sgce-partial-tbody]');
        const Pager = RegionActual.querySelector('[data-sgce-partial-pager]');
        const Count = RegionActual.querySelector('.SgceCountPill');
        const Modals = Tab ? document.querySelector('[data-sgce-partial-modals="' + Tab + '"]') : null;

        function AplicarTabla() {
            if (Signal.aborted) return;
            const ModalesPrevias = Modals ? new Set([
                ...Modals.querySelectorAll('.modal'), ...(SgceModalesTrasladadas.get(Modals) || [])
            ]) : new Set();
            const ModalEnUso = Array.from(ModalesPrevias).find(Modal => SgceModalesEnUso.has(Modal));
            if (ModalEnUso) {
                ModalEnUso.addEventListener('hidden.bs.modal', () => window.requestAnimationFrame(AplicarTabla),
                    {once: true, signal: Signal});
                return;
            }
            if (Tbody) Tbody.innerHTML = Json.tbody;
            if (Pager) Pager.innerHTML = Json.pager;
            if (Count && Json.count) Count.outerHTML = Json.count;
            if (Modals) {
                ModalesPrevias.forEach(function(Modal){
                    window.bootstrap?.Modal?.getInstance(Modal)?.dispose();
                    if (!Modals.contains(Modal)) Modal.remove();
                });
                SgceModalesTrasladadas.delete(Modals);
                Modals.innerHTML = Json.modals;
            }
            if (Tab === 'expedientes' && Tbody) {
                const TablaDesplazable = Tbody.closest('.ExpedientesTableWrap');
                if (TablaDesplazable) TablaDesplazable.scrollTop = 0;
            }

            history.replaceState({}, '', Destino.toString());
            SgceReiniciarComponentesParciales(RegionActual);

            const FormActual = RegionActual.querySelector('form[data-sgce-server-filter="1"]');
            if (FormActual && FormActual.dataset.sgceClearPending === '1') {
                SgceLimpiarFormularioServidor(FormActual);
                delete FormActual.dataset.sgceClearPending;
            }

            if (FocusInfo && FocusInfo.Nombre) {
                const NuevoControl = SgceBuscarControlPorNombre(RegionActual, FocusInfo.Nombre);
                if (NuevoControl) {
                    NuevoControl.focus({preventScroll: true});
                    if (NuevoControl.setSelectionRange && typeof FocusInfo.Cursor === 'number') {
                        const Largo = (NuevoControl.value || '').length;
                        const Pos = Math.min(FocusInfo.Cursor, Largo);
                        NuevoControl.setSelectionRange(Pos, Pos);
                    }
                }
            }

            SgceNotificarTablaActualizada(RegionActual);
        }
        window.requestAnimationFrame(AplicarTabla);
    }

    function SgceEnviarFiltroServidor(Form, ControlOrigen, UrlForzada) {
        const Region = SgceServerRegion(Form || ControlOrigen);
        if (!Region || !Form) return;

        const Tab = SgceServerTab(Form);
        const Endpoint = SgceAdminEndpointPorTab(Tab);
        const AdminUrl = UrlForzada ? new URL(UrlForzada, window.location.href) : SgceUrlDesdeFormulario(Form, 'Admin.php');
        const ApiUrl = Endpoint ? (UrlForzada ? new URL(Endpoint, window.location.href) : SgceUrlDesdeFormulario(Form, Endpoint)) : AdminUrl;

        if (UrlForzada && Endpoint) {
            const Limpia = new URL(UrlForzada, window.location.href);
            ApiUrl.search = '';
            Limpia.searchParams.forEach(function(Valor, Clave){ ApiUrl.searchParams.set(Clave, Valor); });
            ApiUrl.searchParams.set('Tab', Tab);
        }

        const FocusInfo = ControlOrigen ? {
            Nombre: ControlOrigen.name || '',
            Cursor: typeof ControlOrigen.selectionStart === 'number' ? ControlOrigen.selectionStart : null
        } : null;

        if (!Endpoint) {
            window.location.href = AdminUrl.toString();
            return;
        }

        if (SgceServerFilterAbort) {
            SgceServerFilterAbort.abort();
        }
        SgceServerFilterAbort = new AbortController();
        const Signal = SgceServerFilterAbort.signal;
        Region.classList.add('SgceServerFilterLoading');

        fetch(ApiUrl.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
            signal: Signal
        })
        .then(function(Respuesta){
            if (!Respuesta.ok) throw new Error('HTTP ' + Respuesta.status);
            return Respuesta.json();
        })
        .then(function(Json){
            if (!Signal.aborted) SgceAplicarRespuestaParcial(Json, Region, AdminUrl, FocusInfo, Signal);
        })
        .catch(function(Error){
            if (Signal.aborted || (Error && Error.name === 'AbortError')) return;
            window.location.href = AdminUrl.toString();
        })
        .finally(function(){
            if (!Signal.aborted) Region.classList.remove('SgceServerFilterLoading');
        });
    }


    function SgceBusquedaServidorLista(Control) {
        if (!Control || (Control.type || '').toLowerCase() !== 'text') return true;
        const Valor = (Control.value || '').trim();
        const Nombre = (Control.name || '').toLowerCase();
        const Minimo = Number.parseInt(Control.dataset.sgceMinLength || (Nombre === 'buscarasignaciones' ? '1' : '2'), 10) || 2;
        return Valor.length === 0 || Valor.length >= Minimo;
    }

    function InicializarServerFilters(Root) {
        (Root || document).querySelectorAll('form[data-sgce-server-filter="1"]').forEach(function(Form){
            if (Form.dataset.sgceServerFilterBound === '1') return;
            Form.dataset.sgceServerFilterBound = '1';
            let Timer = null;

            const Enviar = function(ControlOrigen){
                if (Timer) clearTimeout(Timer);
                if (ControlOrigen && !SgceBusquedaServidorLista(ControlOrigen)) return;
                SgceEnviarFiltroServidor(Form, ControlOrigen || null, null);
            };

            Form.addEventListener('submit', function(Evento){
                Evento.preventDefault();
                Enviar(document.activeElement && Form.contains(document.activeElement) ? document.activeElement : null);
            });

            Form.querySelectorAll('select, input[type="date"]').forEach(function(Control){
                Control.addEventListener('change', function(){ Enviar(Control); });
            });
            Form.querySelectorAll('input[type="text"]:not(.SgceFechaTexto)').forEach(function(Control){
                Control.addEventListener('input', function(){
                    if (Timer) clearTimeout(Timer);
                    if (!SgceBusquedaServidorLista(Control)) return;
                    Timer = setTimeout(function(){ SgceEnviarFiltroServidor(Form, Control, null); }, 450);
                });
                Control.addEventListener('keydown', function(Evento){
                    if (Evento.key === 'Enter') {
                        Evento.preventDefault();
                        Enviar(Control);
                    }
                });
            });
        });

        (Root || document).querySelectorAll('.SgceClearFiltersBtn:not([data-sgce-full-navigation])').forEach(function(Enlace){
            if (Enlace.dataset.sgceClearAjaxBound === '1') return;
            Enlace.dataset.sgceClearAjaxBound = '1';
            Enlace.addEventListener('click', function(Evento){
                const Region = SgceServerRegion(Enlace);
                if (!Region) return;
                Evento.preventDefault();
                const Form = Region.querySelector('form[data-sgce-server-filter="1"]');
                if (Form) {
                    Form.dataset.sgceClearPending = '1';
                    SgceLimpiarFormularioServidor(Form);
                }
                SgceEnviarFiltroServidor(Form, null, Enlace.href);
            });
        });

        (Root || document).querySelectorAll('.SgcePagerServer a.page-link').forEach(function(Enlace){
            if (Enlace.dataset.sgcePagerAjaxBound === '1') return;
            const VistaPrevia = Enlace.closest('[data-sgce-preview-pagination]');
            if (VistaPrevia) {
                Enlace.hash = VistaPrevia.id;
                return;
            }
            Enlace.dataset.sgcePagerAjaxBound = '1';
            Enlace.addEventListener('click', function(Evento){
                const Region = SgceServerRegion(Enlace);
                if (!Region) return;
                Evento.preventDefault();
                const Form = Region.querySelector('form[data-sgce-server-filter="1"]');
                SgceEnviarFiltroServidor(Form, null, Enlace.href);
            });
        });
    }

    InicializarServerFilters(document);
});
