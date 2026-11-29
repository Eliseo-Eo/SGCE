window.SgceInicializarSearchableSelects = (function(){
    window.SgceSearchableSelectInstances = window.SgceSearchableSelectInstances || [];

    function InicializarSearchableSelects(Root) {
        (Root || document).querySelectorAll('select[data-sgce-searchable-select="1"]').forEach(function(Select){
            if (Select.dataset.sgceSearchableBound === '1') return;
            Select.dataset.sgceSearchableBound = '1';
            Select.classList.add('SgceNativeSelectHidden');
            const ModoChoice = Select.dataset.sgceSelectMode === 'choice';
            const Paleta = Select.dataset.sgceSelectPalette;
            const Modal = Select.closest('.modal');

            const Wrapper = document.createElement('div');
            Wrapper.className = 'SgceSearchableSelectWrap' + (ModoChoice ? ' SgceChoiceSelectWrap' : '');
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
            let Search = null;
            if (!ModoChoice) {
                Search = document.createElement('input');
                Search.type = 'text';
                Search.className = 'SgceSearchableSelectInput';
                Search.placeholder = Select.dataset.sgceSearchPlaceholder || 'Buscar...';
                Search.setAttribute('autocomplete', 'off');
                Search.style.flexShrink = '0';
                Panel.appendChild(Search);
            }
            const List = document.createElement('div');
            List.className = 'SgceSearchableSelectList';
            if (Paleta) {
                Wrapper.dataset.sgceSelectPalette = Paleta;
                Panel.dataset.sgceSelectPalette = Paleta;
            }
            const Etiqueta = ModoChoice ? Select.labels[0] : null;
            const NombreCampo = Etiqueta ? Etiqueta.textContent.trim() : '';
            if (ModoChoice) {
                List.id = (Select.id || 'SgceChoice' + window.SgceSearchableSelectInstances.length) + '-opciones';
                List.setAttribute('role', 'listbox');
                Button.setAttribute('aria-controls', List.id);
                Select.tabIndex = -1;
                Select.setAttribute('aria-hidden', 'true');
                if (Etiqueta) {
                    List.setAttribute('aria-label', NombreCampo);
                    Etiqueta.addEventListener('click', function(Evento){
                        Evento.preventDefault();
                        Button.focus();
                    });
                }
            }
            Panel.appendChild(List);
            Wrapper.appendChild(Button);
            Wrapper.appendChild(Panel);
            Select.insertAdjacentElement('afterend', Wrapper);

            function NormalizarSelect(Texto) {
                let Valor = (Texto || '').toString();
                try { Valor = Valor.normalize('NFD').replace(/[\u0300-\u036f]/g, ''); } catch (Error) {}
                return Valor.toLowerCase().replace(/\s+/g, ' ').trim();
            }

            const UmbralCatalogoGrande = Math.max(80, parseInt(Select.dataset.sgceSearchLargeThreshold || '180', 10) || 180);
            const TamanoLote = Math.max(20, parseInt(Select.dataset.sgceSearchMaxResults || '100', 10) || 100);
            let Coincidencias = [];
            let Mostradas = 0;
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
                if (NombreCampo) Button.setAttribute('aria-label', NombreCampo + ': ' + Texto);
                if (Select.value === '') Wrapper.classList.add('SgceSearchableSelectEmpty');
                else Wrapper.classList.remove('SgceSearchableSelectEmpty');
            }

            function DebeUsarPanelFlotante() {
                return Select.dataset.sgceSearchableFixed === '1' || !Modal;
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
                Panel.style.left = Left + 'px';
                Panel.style.right = 'auto';
                Panel.style.width = AnchoPanel + 'px';
                Panel.style.zIndex = '2147483000';
                Panel.style.setProperty('max-height', '280px', 'important');
                const AltoDeseado = Panel.getBoundingClientRect().height;
                const AbrirArriba = AltoDisponibleAbajo < AltoDeseado && AltoDisponibleArriba > AltoDisponibleAbajo;
                Panel.dataset.sgceDirection = AbrirArriba ? 'up' : 'down';
                Panel.style.setProperty('max-height', Math.min(280, AbrirArriba ? AltoDisponibleArriba : AltoDisponibleAbajo) + 'px', 'important');
                const AltoPanel = Panel.getBoundingClientRect().height;
                const Top = AbrirArriba ? Rect.top - Separacion - AltoPanel : Rect.bottom + Separacion;
                Panel.style.top = Top + 'px';
            }

            function Cerrar() {
                Wrapper.classList.remove('is-open');
                Button.setAttribute('aria-expanded', 'false');
                if (Search && Search.value) {
                    Search.value = '';
                    RenderOpciones('');
                }
                ResetPanelFlotante();
            }

            window.SgceSearchableSelectInstances.push({
                wrapper: Wrapper,
                panel: Panel,
                button: Button,
                select: Select,
                close: Cerrar
            });

            function Elegir(Opcion) {
                Select.selectedIndex = Opcion.index;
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
                if (ModoChoice) {
                    Item.setAttribute('role', 'option');
                    Item.setAttribute('aria-selected', String(Opcion.selected));
                }
                Item.disabled = Opcion.disabled || (Opcion.parentElement.tagName === 'OPTGROUP' && Opcion.parentElement.disabled);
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

            function RenderOpciones(Filtro) {
                const Terminos = NormalizarSelect(Filtro).split(' ').filter(Boolean);
                Coincidencias = Array.from(Select.options).filter(function(Opcion){
                    if (Opcion.hidden || Opcion.parentElement.hidden) return false;
                    const Texto = NormalizarSelect(Opcion.label);
                    return Terminos.every(function(Termino){ return Texto.includes(Termino); });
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

            MostrarMas.addEventListener('click', function(){ MostrarSiguienteLote(true); });
            List.addEventListener('scroll', function(){
                if (List.clientHeight && List.scrollHeight - List.scrollTop - List.clientHeight < 48) MostrarSiguienteLote();
            }, {passive:true});

            Button.addEventListener('click', function(){
                const Abierto = Wrapper.classList.contains('is-open');
                (window.SgceSearchableSelectInstances || []).forEach(function(Instancia){
                    if (Instancia && Instancia.wrapper !== Wrapper && typeof Instancia.close === 'function') {
                        Instancia.close();
                    }
                });
                if (Abierto) { Cerrar(); return; }
                Wrapper.classList.add('is-open');
                Button.setAttribute('aria-expanded', 'true');
                RenderOpciones('');
                setTimeout(function(){
                    if (!Wrapper.classList.contains('is-open')) return;
                    PosicionarPanelFlotante();
                    if (!Wrapper.classList.contains('is-open')) return;
                    if (Search) Search.focus({preventScroll:true});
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
                    if (Evento.key === 'Escape') { Evento.preventDefault(); Cerrar(); }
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
            document.addEventListener('click', function(Evento){
                if (!Wrapper.contains(Evento.target) && !Panel.contains(Evento.target) && Evento.target !== Select) Cerrar();
            });
            window.addEventListener('resize', PosicionarPanelFlotante);
            window.addEventListener('scroll', function(Evento){
                if (Evento.target !== List) PosicionarPanelFlotante();
            }, true);
            if (window.visualViewport) window.visualViewport.addEventListener('resize', PosicionarPanelFlotante);

            ActualizarEtiqueta();
            RenderOpciones('');
        });
    }
    function CerrarSearchableSelects(Root) {
        const Contexto = Root || document;
        (window.SgceSearchableSelectInstances || []).forEach(function(Instancia){
            if (!Instancia || typeof Instancia.close !== 'function') return;
            const Wrapper = Instancia.wrapper;
            const Panel = Instancia.panel;
            if (!Root || (Wrapper && Contexto.contains(Wrapper)) || (Panel && Contexto.contains(Panel))) {
                Instancia.close();
            }
        });

        const Activo = document.activeElement;
        if (Activo && typeof Activo.blur === 'function') {
            if (!Root || Root.contains(Activo) || (Activo.closest && Activo.closest('.SgceSearchableSelectPanel,.SgceSearchableSelectWrap'))) {
                Activo.blur();
            }
        }
    }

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
