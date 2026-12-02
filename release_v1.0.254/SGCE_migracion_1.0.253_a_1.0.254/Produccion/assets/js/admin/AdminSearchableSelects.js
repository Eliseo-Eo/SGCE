window.SgceInicializarSearchableSelects = (function(){
    let InstanciaAbierta = null;
    let SiguienteId = 0;
    let ReposicionPendiente = false;

    function ReposicionarAbierto() {
        if (!InstanciaAbierta || ReposicionPendiente) return;
        ReposicionPendiente = true;
        window.requestAnimationFrame(function(){
            ReposicionPendiente = false;
            if (!InstanciaAbierta) return;
            if (InstanciaAbierta.wrapper.isConnected) InstanciaAbierta.position();
            else InstanciaAbierta.close();
        });
    }

    function InicializarSearchableSelects(Root) {
        if (InstanciaAbierta && !InstanciaAbierta.wrapper.isConnected) InstanciaAbierta.close();
        (Root || document).querySelectorAll('select[data-sgce-searchable-select="1"], select[data-sgce-select="neutral"]').forEach(function(Select){
            if (Select.dataset.sgceSearchableBound === '1') return;
            Select.dataset.sgceSearchableBound = '1';
            Select.classList.add('SgceNativeSelectHidden');
            const CatalogoRemoto = Select.dataset.sgceRemoteOptions || '';
            const Neutral = Select.dataset.sgceSelect === 'neutral';
            const ModoChoice = Neutral || Select.dataset.sgceSelectMode === 'choice';
            const Paleta = Select.dataset.sgceSelectPalette || (Neutral ? 'neutral' : '');
            const Modal = Select.closest('.modal');

            const Wrapper = document.createElement('div');
            Wrapper.className = 'SgceSearchableSelectWrap' + (ModoChoice ? ' SgceChoiceSelectWrap' : '');
            if (Neutral && Select.classList.contains('SgceQuickFilter')) Wrapper.classList.add('SgceNeutralFilter');
            const Button = document.createElement('button');
            Button.type = 'button';
            Button.className = 'SgceSearchableSelectButton';
            Button.setAttribute('aria-haspopup', 'listbox');
            Button.setAttribute('aria-expanded', 'false');
            const ButtonText = document.createElement('span');
            ButtonText.className = 'SgceSearchableSelectText';
            const Icon = document.createElement('i');
            Icon.className = 'fa-solid fa-chevron-down';
            Button.appendChild(ButtonText);
            Button.appendChild(Icon);

            const Panel = document.createElement('div');
            Panel.className = 'SgceSearchableSelectPanel';
            const Search = document.createElement('input');
            Search.type = 'text';
            Search.className = 'SgceSearchableSelectInput';
            Search.placeholder = Select.dataset.sgceSearchPlaceholder || 'Buscar...';
            Search.setAttribute('aria-label', Select.dataset.sgceSearchPlaceholder || 'Buscar opciones');
            Search.setAttribute('autocomplete', 'off');
            Search.style.flexShrink = '0';
            Search.hidden = Select.dataset.sgceSearchless === '1' && !CatalogoRemoto;
            Panel.appendChild(Search);
            const List = document.createElement('div');
            List.className = 'SgceSearchableSelectList';
            if (Paleta) {
                Wrapper.dataset.sgceSelectPalette = Paleta;
                Panel.dataset.sgceSelectPalette = Paleta;
            }
            const Etiqueta = Select.labels?.[0] || null;
            const NombreCampo = Etiqueta ? Etiqueta.textContent.trim() : Select.getAttribute('aria-label') || '';
            if (!Etiqueta && NombreCampo) Button.setAttribute('aria-label', NombreCampo);
            if (ModoChoice) {
                List.id = (Select.id || 'SgceChoice' + SiguienteId++) + '-opciones';
                List.setAttribute('role', 'listbox');
                Button.setAttribute('aria-controls', List.id);
                Select.tabIndex = -1;
                Select.setAttribute('aria-hidden', 'true');
                if (NombreCampo) List.setAttribute('aria-label', NombreCampo);
            }
            if (Etiqueta) {
                Etiqueta.addEventListener('click', function(Evento){
                    Evento.preventDefault();
                    Button.focus();
                });
            }
            Panel.appendChild(List);
            Wrapper.appendChild(Button);
            Wrapper.appendChild(Panel);
            Select.insertAdjacentElement('afterend', Wrapper);

            function NormalizarSelect(Texto) {
                let Valor = (Texto || '').toString();
                try { Valor = Valor.normalize('NFD').replace(/[\u0300-\u036f]/g, ''); } catch (Error) {}
                return Valor.toLowerCase().replace(/[º°ª]/g, ' ').replace(/[^\p{L}\p{N}]+/gu, ' ').trim().replace(/\s+/g, ' ');
            }

            function AliasGrupo(Texto) {
                const Grupos = [];
                const Patron = /\b(\d+)\s*(?:(?:ano|grado|semestre|cuatrimestre|trimestre|modulo)\s+)?([a-z]{1,2})\b/g;
                let Grupo;
                while ((Grupo = Patron.exec(Texto)) !== null) {
                    Grupos.push(Grupo[1] + Grupo[2]);
                }
                return Grupos.join(' ');
            }

            const UmbralCatalogoGrande = Math.max(80, parseInt(Select.dataset.sgceSearchLargeThreshold || '180', 10) || 180);
            const TamanoLote = Math.max(20, parseInt(Select.dataset.sgceSearchMaxResults || '100', 10) || 100);
            let Coincidencias = [];
            let Mostradas = 0;
            let TemporizadorRemoto = null;
            let PeticionRemota = null;
            let PaginaRemota = null;
            const MostrarMas = document.createElement('button');
            MostrarMas.type = 'button';
            MostrarMas.className = 'SgceSearchableSelectOption';
            MostrarMas.textContent = 'Mostrar más opciones';

            function OpcionActualTexto() {
                const Opcion = Select.options[Select.selectedIndex];
                return Opcion ? (Opcion.textContent || '').trim() : '';
            }

            function ActualizarEtiqueta() {
                const Texto = OpcionActualTexto() || (Select.options[0] ? Select.options[0].textContent.trim() : 'Seleccionar...');
                ButtonText.textContent = Texto;
                if (Paleta) ButtonText.dataset.sgceOptionValue = Select.value;
                if (!Etiqueta && NombreCampo) Button.setAttribute('aria-label', NombreCampo + ': ' + ButtonText.textContent);
                if (NombreCampo) Button.setAttribute('aria-label', NombreCampo + ': ' + Texto);
                if (Select.value === '') Wrapper.classList.add('SgceSearchableSelectEmpty');
                else Wrapper.classList.remove('SgceSearchableSelectEmpty');
            }

            function DebeUsarPanelFlotante() {
                return Neutral || Select.dataset.sgceSearchableFixed === '1' || !Modal;
            }

            function ResetPanelFlotante() {
                if (!DebeUsarPanelFlotante()) return;
                Panel.classList.remove('SgceSearchableSelectPanelPortal');
                Panel.style.position = '';
                Panel.style.left = '';
                Panel.style.top = '';
                Panel.style.right = '';
                Panel.style.width = '';
                Panel.style.zIndex = '';
                Panel.style.maxHeight = '';
                Panel.style.display = '';
                Panel.style.flexDirection = '';
                Panel.style.pointerEvents = '';
                List.style.minHeight = '';
                if (Panel.parentNode !== Wrapper) { Wrapper.appendChild(Panel); }
            }

            function PosicionarPanelFlotante() {
                if (!DebeUsarPanelFlotante() || !Wrapper.classList.contains('is-open')) return;
                const Contenedor = Modal || document.body;
                if (Panel.parentNode !== Contenedor) { Contenedor.appendChild(Panel); }
                Panel.classList.add('SgceSearchableSelectPanelPortal');
                Panel.style.setProperty('display', 'flex', 'important');
                Panel.style.flexDirection = 'column';
                Panel.style.pointerEvents = 'auto';
                List.style.minHeight = '0';
                const Rect = Button.getBoundingClientRect();
                const Margen = 12;
                const Separacion = 6;
                const Vista = window.visualViewport;
                const InicioY = Vista ? Vista.offsetTop : 0;
                const InicioX = Vista ? Vista.offsetLeft : 0;
                const AnchoVista = Vista ? Vista.width : window.innerWidth;
                const FinY = InicioY + (Vista ? Vista.height : window.innerHeight);
                if (Rect.bottom <= InicioY || Rect.top >= FinY) { Cerrar(); return; }
                const AltoDisponibleAbajo = Math.max(0, FinY - Rect.bottom - Margen - Separacion);
                const AltoDisponibleArriba = Math.max(0, Rect.top - InicioY - Margen - Separacion);
                const AnchoSolicitado = parseInt(Select.dataset.sgceSearchPanelWidth || '0', 10) || 0;
                const AnchoCatalogoGrande = Select.options.length > UmbralCatalogoGrande ? 320 : 0;
                const AnchoPanel = Math.min(
                    Math.max(0, AnchoVista - (Margen * 2)),
                    Math.max(180, Rect.width, AnchoSolicitado, AnchoCatalogoGrande)
                );
                const Left = Math.max(InicioX + Margen, Math.min(Rect.left, InicioX + AnchoVista - AnchoPanel - Margen));

                Panel.style.position = 'fixed';
                Panel.style.setProperty('left', Left + 'px', 'important');
                Panel.style.setProperty('right', 'auto', 'important');
                Panel.style.setProperty('width', AnchoPanel + 'px', 'important');
                Panel.style.setProperty('z-index', '2147483000', 'important');
                Panel.style.setProperty('max-height', '280px', 'important');
                const AltoDeseado = Panel.getBoundingClientRect().height;
                const AbrirArriba = AltoDisponibleAbajo < AltoDeseado && AltoDisponibleArriba > AltoDisponibleAbajo;
                Panel.dataset.sgceDirection = AbrirArriba ? 'up' : 'down';
                Panel.style.setProperty('max-height', Math.min(280, AbrirArriba ? AltoDisponibleArriba : AltoDisponibleAbajo) + 'px', 'important');
                const AltoPanel = Panel.getBoundingClientRect().height;
                const Top = AbrirArriba ? Rect.top - Separacion - AltoPanel : Rect.bottom + Separacion;
                Panel.style.setProperty('top', Top + 'px', 'important');
            }

            function Cerrar() {
                if (!Wrapper.classList.contains('is-open')) return;
                if (InstanciaAbierta === Instancia) InstanciaAbierta = null;
                Wrapper.classList.remove('is-open');
                Button.setAttribute('aria-expanded', 'false');
                if (CatalogoRemoto) CancelarBusquedaRemota();
                Search.value = '';
                ResetPanelFlotante();
            }

            const Instancia = {
                wrapper: Wrapper,
                panel: Panel,
                select: Select,
                list: List,
                close: Cerrar,
                position: PosicionarPanelFlotante
            };

            function Elegir(Opcion) {
                if (CatalogoRemoto) {
                    const Placeholder = Select.options[0];
                    if (Opcion !== Placeholder && Opcion.value !== Placeholder.value) {
                        const Nueva = new Option(Opcion.label, Opcion.value);
                        Select.replaceChildren(Placeholder, Nueva);
                    } else {
                        Select.replaceChildren(Placeholder);
                    }
                    Select.value = Opcion.value;
                } else {
                    Select.selectedIndex = Opcion.index;
                }
                Select.dispatchEvent(new Event('change', {bubbles:true}));
                ActualizarEtiqueta();
                Cerrar();
                Button.focus({preventScroll:true});
            }

            function CrearMensajeLista(Texto, ClaseExtra) {
                const Mensaje = document.createElement('div');
                Mensaje.className = 'SgceSearchableSelectNoResults' + (ClaseExtra ? ' ' + ClaseExtra : '');
                Mensaje.textContent = Texto;
                List.appendChild(Mensaje);
            }

            function CrearOpcionRenderizada(Opcion) {
                const Item = document.createElement('button');
                Item.type = 'button';
                Item.className = 'SgceSearchableSelectOption';
                if (Opcion.selected) Item.classList.add('is-selected');
                if (Paleta) Item.dataset.sgceOptionValue = Opcion.value;
                if (Neutral && Opcion.value === '') Item.classList.add('SgceNeutralPlaceholder');
                if (ModoChoice) {
                    Item.setAttribute('role', 'option');
                    Item.setAttribute('aria-selected', String(Opcion.selected));
                }
                Item.disabled = Opcion.disabled || (Opcion.parentElement?.tagName === 'OPTGROUP' && Opcion.parentElement.disabled);
                Item.textContent = Opcion.label.trim() || 'Seleccionar...';
                if (Paleta && Opcion.selected) {
                    const Marca = document.createElement('i');
                    Marca.className = 'fa-solid fa-check SgceSearchableSelectCheck';
                    Marca.setAttribute('aria-hidden', 'true');
                    Item.appendChild(Marca);
                }
                Item.addEventListener('click', function(){ Elegir(Opcion); });
                return Item;
            }

            function MostrarSiguienteLote(EnfocarNuevaOpcion = false) {
                if (Mostradas >= Coincidencias.length) return;
                const Lote = Coincidencias.slice(Mostradas, Mostradas + TamanoLote);
                const Fragmento = document.createDocumentFragment();
                Lote.forEach(function(Opcion){ Fragmento.appendChild(CrearOpcionRenderizada(Opcion)); });
                const PrimeraNueva = Fragmento.querySelector('button:not(:disabled)');
                List.insertBefore(Fragmento, MostrarMas.parentNode === List ? MostrarMas : null);
                Mostradas += Lote.length;
                if (Mostradas < Coincidencias.length) List.appendChild(MostrarMas);
                else MostrarMas.remove();
                if (EnfocarNuevaOpcion && PrimeraNueva) PrimeraNueva.focus();
            }

            function CancelarBusquedaRemota() {
                clearTimeout(TemporizadorRemoto);
                PeticionRemota?.abort();
                PeticionRemota = null;
                PaginaRemota = null;
                List.removeAttribute('aria-busy');
            }

            async function ConsultarOpcionesRemotas(Filtro, Pagina) {
                if (!Wrapper.classList.contains('is-open')) return;
                const Control = new AbortController();
                PeticionRemota = Control;
                MostrarMas.remove();
                List.setAttribute('aria-busy', 'true');
                const Url = new URL('api/admin/opciones.php', document.baseURI);
                Url.search = new URLSearchParams({Catalogo: CatalogoRemoto, Buscar: Filtro, Pagina}).toString();
                const Grupo = Select.form?.elements.namedItem(Select.dataset.sgceRemoteGrupo || '');
                if (Grupo?.value) Url.searchParams.set('GrupoId', Grupo.value);
                if (Select.dataset.sgceRemoteCiclo) Url.searchParams.set('CicloId', Select.dataset.sgceRemoteCiclo);
                try {
                    const Respuesta = await fetch(Url, {
                        signal: Control.signal,
                        headers: {Accept: 'application/json'},
                        credentials: 'same-origin'
                    });
                    if (!Respuesta.ok) throw new Error('No se pudieron cargar opciones');
                    const Datos = await Respuesta.json();
                    if (Datos.ok !== true || !Array.isArray(Datos.opciones)) throw new Error('Respuesta no válida');
                    if (Control.signal.aborted) return;
                    const Fragmento = document.createDocumentFragment();
                    if (Pagina === 1) {
                        List.replaceChildren();
                        const Placeholder = Select.options[0];
                        if (!Filtro && Placeholder && !Placeholder.disabled) Fragmento.appendChild(CrearOpcionRenderizada(Placeholder));
                    }
                    for (const Dato of Datos.opciones) {
                        const Valor = String(Dato.valor);
                        const Opcion = new Option(Dato.etiqueta, Valor, false, Select.value === Valor);
                        Fragmento.appendChild(CrearOpcionRenderizada(Opcion));
                    }
                    const PrimeraNueva = Pagina > 1 ? Fragmento.firstElementChild : null;
                    List.appendChild(Fragmento);
                    if (Datos.opciones.length === 0 && Pagina === 1) CrearMensajeLista('Sin coincidencias', '');
                    PaginaRemota = Datos.siguiente;
                    if (PaginaRemota) List.appendChild(MostrarMas);
                    if (PrimeraNueva && document.activeElement === document.body) PrimeraNueva.focus({preventScroll:true});
                    PosicionarPanelFlotante();
                } catch (Error) {
                    if (Control.signal.aborted) return;
                    if (Pagina === 1) List.replaceChildren();
                    CrearMensajeLista('No se pudieron cargar opciones. Cierra y vuelve a abrir el selector.', '');
                } finally {
                    if (PeticionRemota === Control) {
                        PeticionRemota = null;
                        List.removeAttribute('aria-busy');
                    }
                }
            }

            function RenderOpciones(Filtro) {
                if (CatalogoRemoto) {
                    if (!Wrapper.classList.contains('is-open')) return;
                    CancelarBusquedaRemota();
                    List.replaceChildren();
                    CrearMensajeLista('Cargando opciones…', '');
                    TemporizadorRemoto = setTimeout(function () {
                        ConsultarOpcionesRemotas(Filtro.trim(), 1);
                    }, Filtro ? 270 : 0);
                    return;
                }
                const Terminos = NormalizarSelect(Filtro).split(' ').filter(Boolean);
                Coincidencias = Array.from(Select.options).filter(function(Opcion){
                    if (Opcion.hidden || Opcion.parentElement.hidden) return false;
                    const Texto = NormalizarSelect(Opcion.label);
                    const Alias = AliasGrupo(Texto);
                    return Terminos.every(function(Termino){ return Texto.includes(Termino) || Alias.split(' ').includes(Termino); });
                });
                Mostradas = 0;
                List.replaceChildren();
                if (Coincidencias.length === 0) {
                    CrearMensajeLista('Sin coincidencias', '');
                    return;
                }
                MostrarSiguienteLote();
                List.scrollTop = 0;
            }

            MostrarMas.addEventListener('click', function(){
                if (CatalogoRemoto) {
                    if (PaginaRemota && !PeticionRemota) ConsultarOpcionesRemotas(Search.value.trim(), PaginaRemota);
                } else {
                    MostrarSiguienteLote(true);
                }
            });
            List.addEventListener('scroll', function(){
                if (!CatalogoRemoto && List.clientHeight && List.scrollHeight - List.scrollTop - List.clientHeight < 48) MostrarSiguienteLote();
            }, {passive:true});

            Button.addEventListener('click', function(){
                if (Neutral) ActualizarEtiqueta();
                if (InstanciaAbierta === Instancia) { Cerrar(); return; }
                if (InstanciaAbierta) InstanciaAbierta.close();
                InstanciaAbierta = Instancia;
                Wrapper.classList.add('is-open');
                Button.setAttribute('aria-expanded', 'true');
                RenderOpciones('');
                setTimeout(function(){
                    if (!Wrapper.classList.contains('is-open')) return;
                    PosicionarPanelFlotante();
                    if (!Wrapper.classList.contains('is-open')) return;
                    if (!Search.hidden) Search.focus({preventScroll:true});
                    else {
                        const Opcion = List.querySelector('.is-selected:not(:disabled)') || List.querySelector('button:not(:disabled)');
                        if (Opcion) Opcion.focus({preventScroll:true});
                    }
                }, 0);
            });

            if (Search) {
                Search.addEventListener('input', function(){
                    RenderOpciones(Search.value);
                    PosicionarPanelFlotante();
                });
                Search.addEventListener('keydown', function(Evento){
                    if (Evento.key === 'Escape') {
                        Evento.preventDefault();
                        Evento.stopPropagation();
                        Cerrar();
                        Button.focus({preventScroll:true});
                        return;
                    }
                    if (Evento.isComposing) return;
                    if (Evento.key === 'ArrowDown' || Evento.key === 'ArrowUp') {
                        const Opciones = Array.from(List.querySelectorAll('.SgceSearchableSelectOption:not(:disabled)'))
                            .filter(function(Opcion){ return Opcion !== MostrarMas; });
                        const Opcion = Evento.key === 'ArrowDown' ? Opciones[0] : Opciones[Opciones.length - 1];
                        if (Opcion) {
                            Evento.preventDefault();
                            Opcion.focus({preventScroll:true});
                        }
                    } else if (Evento.key === 'Enter') {
                        Evento.preventDefault();
                        const PrimeraOpcion = List.querySelector('.SgceSearchableSelectOption:not(:disabled)');
                        if (PrimeraOpcion && PrimeraOpcion !== MostrarMas) PrimeraOpcion.click();
                    }
                });
            }
            Button.addEventListener('keydown', function(Evento){
                if (Evento.key === 'Escape' && Wrapper.classList.contains('is-open')) {
                    Evento.preventDefault();
                    if (ModoChoice) Evento.stopPropagation();
                    Cerrar();
                }
                if (ModoChoice && (Evento.key === 'ArrowDown' || Evento.key === 'ArrowUp')) {
                    Evento.preventDefault();
                    if (!Wrapper.classList.contains('is-open')) Button.click();
                }
            });
            if (ModoChoice) {
                List.addEventListener('keydown', function(Evento){
                    if (Evento.key === 'Escape' || Evento.key === 'Tab') {
                        if (Evento.key === 'Escape') {
                            Evento.preventDefault();
                            Evento.stopPropagation();
                        }
                        Cerrar();
                        Button.focus({preventScroll:true});
                        return;
                    }
                    const Opciones = Array.from(List.querySelectorAll('button:not(:disabled)'));
                    const Actual = Opciones.indexOf(Evento.target);
                    let Nuevo;
                    switch (Evento.key) {
                        case 'ArrowDown': Nuevo = Math.min(Actual + 1, Opciones.length - 1); break;
                        case 'ArrowUp': Nuevo = Math.max(Actual - 1, 0); break;
                        case 'Home': Nuevo = 0; break;
                        case 'End': Nuevo = Opciones.length - 1; break;
                        default: return;
                    }
                    Evento.preventDefault();
                    if (Opciones[Nuevo]) Opciones[Nuevo].focus();
                });
            }
            Select.addEventListener('change', ActualizarEtiqueta);
            if (Neutral) {
                function Sincronizar() {
                    Button.disabled = Select.disabled;
                    ActualizarEtiqueta();
                    if (Wrapper.classList.contains('is-open')) {
                        if (Select.disabled) Cerrar();
                        else if (!CatalogoRemoto) { RenderOpciones(Search.value); PosicionarPanelFlotante(); }
                    }
                }
                const PropiedadValor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
                Object.defineProperty(Select, 'value', {
                    configurable: true,
                    get: function() { return PropiedadValor.get.call(this); },
                    set: function(Valor) { PropiedadValor.set.call(this, Valor); Sincronizar(); }
                });
                const PropiedadIndice = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
                Object.defineProperty(Select, 'selectedIndex', {
                    configurable: true,
                    get: function() { return PropiedadIndice.get.call(this); },
                    set: function(Indice) { PropiedadIndice.set.call(this, Indice); Sincronizar(); }
                });
                new MutationObserver(Sincronizar).observe(Select, {
                    childList: true, subtree: true, attributes: true, characterData: true
                });
                if (Select.form) Select.form.addEventListener('reset', function(){ setTimeout(Sincronizar, 0); });
                Select.addEventListener('invalid', function(Evento){
                    Evento.preventDefault();
                    Button.focus();
                });
                Sincronizar();
            }
            ActualizarEtiqueta();
        });
    }
    function CerrarSearchableSelects(Root) {
        if (InstanciaAbierta && (!Root || Root.contains(InstanciaAbierta.wrapper) || Root.contains(InstanciaAbierta.panel))) {
            InstanciaAbierta.close();
        }

        const Activo = document.activeElement;
        if (Activo && typeof Activo.blur === 'function') {
            if (!Root || Root.contains(Activo) || (Activo.closest && Activo.closest('.SgceSearchableSelectPanel,.SgceSearchableSelectWrap'))) {
                Activo.blur();
            }
        }
    }

    document.addEventListener('click', function(Evento){
        if (!InstanciaAbierta) return;
        const {wrapper, panel, select, close} = InstanciaAbierta;
        if (!wrapper.contains(Evento.target) && !panel.contains(Evento.target) && Evento.target !== select) close();
    });
    window.addEventListener('resize', ReposicionarAbierto);
    window.addEventListener('scroll', function(Evento){
        if (InstanciaAbierta && Evento.target !== InstanciaAbierta.list) ReposicionarAbierto();
    }, {capture:true, passive:true});
    window.visualViewport?.addEventListener('resize', ReposicionarAbierto);

    window.SgceCerrarSearchableSelects = CerrarSearchableSelects;

    document.addEventListener('hide.bs.modal', function(Evento){
        if (Evento && Evento.target) CerrarSearchableSelects(Evento.target);
    }, true);

    document.addEventListener('hidden.bs.modal', function(Evento){
        if (Evento && Evento.target) CerrarSearchableSelects(Evento.target);
    }, true);

    return InicializarSearchableSelects;
})();

document.addEventListener('DOMContentLoaded', function(){ window.SgceInicializarSearchableSelects(document); });
