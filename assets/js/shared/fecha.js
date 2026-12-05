(function () {
    'use strict';

    if (typeof HTMLElement.prototype.showPopover !== 'function') return;
    const fuentes = Array.from(document.querySelectorAll('input[type="date"][data-sgce-fecha]'));
    if (!fuentes.length) return;

    const formatoMes = new Intl.DateTimeFormat('es-MX', {month: 'long', timeZone: 'UTC'});
    const formatoDia = new Intl.DateTimeFormat('es-MX', {dateStyle: 'full', timeZone: 'UTC'});
    const dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
    const dos = numero => String(numero).padStart(2, '0');
    const iso = fecha => fecha.toISOString().slice(0, 10);
    const fechaUTC = (año, mes, dia) => {
        const fecha = new Date(0);
        fecha.setUTCFullYear(año, mes, dia);
        return fecha;
    };
    const moverDia = (fecha, avance) => fechaUTC(fecha.getUTCFullYear(), fecha.getUTCMonth(), fecha.getUTCDate() + avance);
    const primeraMayuscula = texto => texto.charAt(0).toLocaleUpperCase('es-MX') + texto.slice(1);

    function hoy() {
        const ahora = new Date();
        return fechaUTC(ahora.getFullYear(), ahora.getMonth(), ahora.getDate());
    }

    function leerFecha(texto) {
        const partes = texto.trim().match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        if (!partes || Number(partes[3]) < 1) return '';
        const valor = partes[3] + '-' + dos(partes[2]) + '-' + dos(partes[1]);
        const fecha = new Date(valor + 'T00:00:00Z');
        return Number.isFinite(fecha.getTime()) && iso(fecha) === valor ? valor : '';
    }

    function mostrar(valor) {
        return valor ? valor.split('-').reverse().join('/') : '';
    }

    const panel = document.createElement('div');
    panel.id = 'SgceCalendarioFecha';
    panel.className = 'SgceFechaPanel';
    panel.popover = 'manual';
    panel.setAttribute('role', 'dialog');
    panel.innerHTML = `
        <div class="SgceFechaCabecera">
            <button type="button" data-anterior aria-label="Mes anterior">‹</button>
            <select aria-label="Mes"></select>
            <select aria-label="Año"></select>
            <button type="button" data-siguiente aria-label="Mes siguiente">›</button>
        </div>
        <table class="SgceFechaDias">
            <thead><tr>${dias.map(dia => '<th scope="col" abbr="' + dia + '">' + dia.slice(0, 2) + '</th>').join('')}</tr></thead>
            <tbody></tbody>
        </table>
        <div class="SgceFechaPie">
            <p class="SgceFechaEstado" role="status"></p>
            <button type="button" data-hoy>Hoy</button>
            <button type="button" data-limpiar>Limpiar fecha</button>
        </div>`;
    const [mes, año] = panel.querySelectorAll('select');
    const tabla = panel.querySelector('table');
    const cuerpo = tabla.tBodies[0];
    const anterior = panel.querySelector('[data-anterior]');
    const siguiente = panel.querySelector('[data-siguiente]');
    const saltarHoy = panel.querySelector('[data-hoy]');
    const limpiar = panel.querySelector('[data-limpiar]');
    const estado = panel.querySelector('.SgceFechaEstado');
    let activo;
    let cursor;
    let cierrePendiente;
    let rangoAños;
    let cuadroPosicion;

    function permitido(valor, fuente) {
        return (!fuente.min || valor >= fuente.min) && (!fuente.max || valor <= fuente.max);
    }

    function acotar(fecha) {
        if (fecha.getUTCFullYear() < 1) fecha = fechaUTC(1, 0, 1);
        if (fecha.getUTCFullYear() > 9999) fecha = fechaUTC(9999, 11, 31);
        const valor = iso(fecha);
        if (activo.fuente.min && valor < activo.fuente.min) return new Date(activo.fuente.min + 'T00:00:00Z');
        if (activo.fuente.max && valor > activo.fuente.max) return new Date(activo.fuente.max + 'T00:00:00Z');
        return fecha;
    }

    function pintar(enfocar = false) {
        const {fuente} = activo;
        const añoVisible = cursor.getUTCFullYear();
        const mesVisible = cursor.getUTCMonth();
        const primerDia = fechaUTC(añoVisible, mesVisible, 1);
        const ultimoDia = fechaUTC(añoVisible, mesVisible + 1, 0);
        const comienzo = moverDia(primerDia, -((primerDia.getUTCDay() + 6) % 7));
        const actual = iso(hoy());
        const mínimo = Number(fuente.min.slice(0, 4)) || Math.max(1, Math.min(1900, añoVisible));
        const máximo = Number(fuente.max.slice(0, 4)) || Math.min(9999, Math.max(hoy().getUTCFullYear() + 100, añoVisible));
        mes.replaceChildren(...Array.from({length: 12}, (_, indice) => {
            const opcion = new Option(primeraMayuscula(formatoMes.format(fechaUTC(añoVisible, indice, 1))), indice);
            opcion.disabled = !mesDisponible(añoVisible, indice);
            return opcion;
        }));
        const rango = mínimo + ':' + máximo;
        if (rangoAños !== rango) {
            año.replaceChildren(...Array.from({length: Math.max(0, máximo - mínimo + 1)}, (_, indice) => new Option(mínimo + indice)));
            rangoAños = rango;
        }
        mes.value = mesVisible;
        año.value = añoVisible;
        anterior.disabled = Boolean(fuente.min && iso(primerDia) <= fuente.min) || añoVisible === 1 && mesVisible === 0;
        siguiente.disabled = Boolean(fuente.max && iso(ultimoDia) >= fuente.max) || añoVisible === 9999 && mesVisible === 11;
        limpiar.hidden = fuente.required;
        estado.textContent = fuente.value ? 'Fecha elegida · ' + mostrar(fuente.value) : 'Sin fecha seleccionada';
        estado.classList.toggle('SgceFechaEstadoElegida', Boolean(fuente.value));
        saltarHoy.disabled = !permitido(actual, fuente);
        tabla.setAttribute('aria-label', mes.options[mesVisible].text + ' de ' + añoVisible);

        cuerpo.replaceChildren(...Array.from({length: 6}, (_, semana) => {
            const fila = document.createElement('tr');
            for (let dia = 0; dia < 7; dia++) {
                const celda = fila.insertCell();
                const fecha = moverDia(comienzo, semana * 7 + dia);
                if (fecha.getUTCMonth() !== mesVisible) continue;
                const valor = iso(fecha);
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = fecha.getUTCDate();
                boton.dataset.dia = valor;
                boton.tabIndex = valor === iso(cursor) ? 0 : -1;
                boton.disabled = !permitido(valor, fuente);
                boton.setAttribute('aria-label', formatoDia.format(fecha));
                boton.setAttribute('aria-pressed', String(valor === fuente.value));
                if (valor === actual) boton.setAttribute('aria-current', 'date');
                celda.append(boton);
            }
            return fila;
        }));
        if (enfocar) (cuerpo.querySelector('[tabindex="0"]:enabled') || mes).focus({preventScroll: true});
    }

    function mesDisponible(añoVisible, mesVisible) {
        const {fuente} = activo;
        return (!fuente.min || iso(fechaUTC(añoVisible, mesVisible + 1, 0)) >= fuente.min)
            && (!fuente.max || iso(fechaUTC(añoVisible, mesVisible, 1)) <= fuente.max);
    }

    function posicionar() {
        if (!activo) return;
        const caja = activo.caja.getBoundingClientRect();
        const vista = window.visualViewport;
        const izquierda = vista?.offsetLeft || 0;
        const arriba = vista?.offsetTop || 0;
        const ancho = vista?.width || document.documentElement.clientWidth;
        const alto = vista?.height || document.documentElement.clientHeight;
        panel.style.maxWidth = Math.max(0, ancho - 16) + 'px';
        panel.style.maxHeight = Math.max(0, alto - 16) + 'px';
        const x = Math.max(izquierda + 8, Math.min(caja.left, izquierda + ancho - panel.offsetWidth - 8));
        const y = caja.bottom + panel.offsetHeight + 14 <= arriba + alto
            ? caja.bottom + 6
            : Math.max(arriba + 8, caja.top - panel.offsetHeight - 6);
        panel.style.left = x + 'px';
        panel.style.top = y + 'px';
    }

    function solicitarPosicion() {
        if (!activo || cuadroPosicion !== undefined) return;
        cuadroPosicion = window.requestAnimationFrame(() => {
            cuadroPosicion = undefined;
            posicionar();
        });
    }

    function cerrar(devolverFoco = false) {
        clearTimeout(cierrePendiente);
        window.cancelAnimationFrame(cuadroPosicion);
        cuadroPosicion = undefined;
        if (!activo) return;
        const campo = activo;
        activo = null;
        panel.hidePopover();
        document.body.append(panel);
        campo.boton.setAttribute('aria-expanded', 'false');
        if (devolverFoco) campo.texto.focus({preventScroll: true});
    }

    function validar(campo) {
        const {texto, fuente} = campo;
        const escrito = texto.value.trim();
        const valor = leerFecha(escrito);
        let error = '';
        if (!escrito && fuente.required) error = 'Selecciona o escribe una fecha.';
        else if (escrito && !valor) error = 'Escribe una fecha válida en día/mes/año.';
        else if (valor && !permitido(valor, fuente)) error = fuente.min && valor < fuente.min
            ? 'La fecha debe ser igual o posterior al ' + mostrar(fuente.min) + '.'
            : 'La fecha debe ser igual o anterior al ' + mostrar(fuente.max) + '.';
        texto.setCustomValidity(error);
        return error ? null : valor;
    }

    function sincronizar(campo) {
        const {fuente, texto, boton} = campo;
        campo.valorMostrado = fuente.value;
        texto.value = mostrar(fuente.value);
        campo.caja.toggleAttribute('data-fecha-elegida', Boolean(fuente.value));
        texto.disabled = boton.disabled = fuente.disabled;
        texto.readOnly = fuente.readOnly;
        boton.disabled ||= fuente.readOnly;
        texto.required = fuente.required;
        validar(campo);
    }

    function confirmar(campo, valor) {
        if (valor === null) return;
        const {fuente, texto} = campo;
        const anterior = fuente.value;
        fuente.value = valor;
        campo.valorMostrado = fuente.value;
        texto.value = mostrar(valor);
        campo.caja.toggleAttribute('data-fecha-elegida', Boolean(fuente.value));
        validar(campo);
        if (fuente.value !== anterior) {
            fuente.dispatchEvent(new Event('input', {bubbles: true}));
            fuente.dispatchEvent(new Event('change', {bubbles: true}));
        }
    }

    function abrir(campo, enfocar) {
        if (campo.boton.disabled) return;
        if (activo !== campo) {
            cerrar();
            activo = campo;
            const seleccion = leerFecha(campo.texto.value) || campo.fuente.value;
            cursor = acotar(seleccion ? new Date(seleccion + 'T00:00:00Z') : hoy());
            campo.caja.append(panel);
            panel.setAttribute('aria-label', 'Calendario: ' + campo.etiqueta);
            panel.showPopover();
            campo.boton.setAttribute('aria-expanded', 'true');
        }
        pintar(enfocar);
        posicionar();
    }

    function elegir(valor, mostrarConfirmacion = false) {
        const campo = activo;
        if (!mostrarConfirmacion) {
            cerrar(true);
            confirmar(campo, valor);
            return;
        }

        clearTimeout(cierrePendiente);
        confirmar(campo, valor);
        if (activo !== campo) return;
        cursor = new Date(valor + 'T00:00:00Z');
        pintar(true);
        cierrePendiente = setTimeout(() => cerrar(true), 650);
    }

    function cambiarMes(añoNuevo, mesNuevo, enfocar) {
        const dia = Math.min(cursor.getUTCDate(), fechaUTC(añoNuevo, mesNuevo + 1, 0).getUTCDate());
        cursor = acotar(fechaUTC(añoNuevo, mesNuevo, dia));
        pintar(enfocar);
    }

    anterior.addEventListener('click', () => cambiarMes(cursor.getUTCFullYear(), cursor.getUTCMonth() - 1, false));
    siguiente.addEventListener('click', () => cambiarMes(cursor.getUTCFullYear(), cursor.getUTCMonth() + 1, false));
    mes.addEventListener('change', () => cambiarMes(cursor.getUTCFullYear(), Number(mes.value), false));
    año.addEventListener('change', () => cambiarMes(Number(año.value), cursor.getUTCMonth(), false));
    saltarHoy.addEventListener('click', evento => elegir(iso(hoy()), evento.detail > 0));
    limpiar.addEventListener('click', () => elegir(''));
    cuerpo.addEventListener('click', evento => {
        const boton = evento.target.closest('[data-dia]');
        if (boton && !boton.disabled) elegir(boton.dataset.dia, evento.detail > 0);
    });
    cuerpo.addEventListener('keydown', evento => {
        if (!evento.target.matches('[data-dia]')) return;
        const paso = {ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7};
        const diaSemana = (cursor.getUTCDay() + 6) % 7;
        let avanceDias;
        if (evento.key in paso) avanceDias = paso[evento.key];
        else if (evento.key === 'Home') avanceDias = -diaSemana;
        else if (evento.key === 'End') avanceDias = 6 - diaSemana;
        else if (evento.key === 'PageUp' || evento.key === 'PageDown') {
            const avance = evento.key === 'PageUp' ? -1 : 1;
            evento.preventDefault();
            cambiarMes(cursor.getUTCFullYear() + (evento.shiftKey ? avance : 0),
                cursor.getUTCMonth() + (evento.shiftKey ? 0 : avance), true);
            return;
        } else return;
        evento.preventDefault();
        const siguiente = acotar(moverDia(cursor, avanceDias));
        cursor = siguiente;
        const dia = cuerpo.querySelector('[data-dia="' + iso(siguiente) + '"]:enabled');
        if (!dia) {
            pintar(true);
            return;
        }
        if (dia !== evento.target) {
            evento.target.tabIndex = -1;
            dia.tabIndex = 0;
            dia.focus({preventScroll: true});
        }
    });

    document.addEventListener('pointerdown', evento => {
        if (!activo) return;
        clearTimeout(cierrePendiente);
        if (!activo.caja.contains(evento.target)) cerrar();
    }, true);
    document.addEventListener('focusin', evento => {
        if (activo && !activo.caja.contains(evento.target)) cerrar();
    });
    document.addEventListener('keydown', evento => {
        if (!activo) return;
        clearTimeout(cierrePendiente);
        if (evento.key === 'Escape') {
            evento.preventDefault();
            evento.stopPropagation();
            cerrar(true);
        }
    }, true);
    window.addEventListener('resize', solicitarPosicion);
    document.addEventListener('scroll', solicitarPosicion, true);
    window.visualViewport?.addEventListener('resize', solicitarPosicion);
    window.visualViewport?.addEventListener('scroll', solicitarPosicion);

    const grupos = new Map();
    const modales = new Map();
    fuentes.forEach(fuente => {
        const etiquetas = Array.from(fuente.labels);
        const etiqueta = etiquetas.map(label => label.textContent.trim()).join(' ') || fuente.getAttribute('aria-label') || 'Fecha';
        const caja = document.createElement('div');
        caja.className = 'SgceFechaCaja';
        const texto = document.createElement('input');
        texto.type = 'text';
        texto.id = fuente.id + '-visible';
        texto.className = 'SgceFechaTexto';
        texto.placeholder = 'dd/mm/aaaa';
        texto.maxLength = 10;
        texto.autocomplete = 'off';
        texto.setAttribute('aria-label', etiqueta + ', día/mes/año');
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'SgceFechaAbrir';
        boton.setAttribute('aria-label', 'Abrir calendario de ' + etiqueta.toLocaleLowerCase('es-MX'));
        boton.setAttribute('aria-haspopup', 'dialog');
        boton.setAttribute('aria-expanded', 'false');
        boton.setAttribute('aria-controls', panel.id);
        boton.innerHTML = '<i class="fa-regular fa-calendar" aria-hidden="true"></i>';
        const campo = {fuente, caja, texto, boton, etiqueta};
        caja.append(texto, boton);
        fuente.after(caja);
        fuente.classList.add('SgceFechaFuente');
        etiquetas.forEach(label => { label.htmlFor = texto.id; });
        sincronizar(campo);

        texto.addEventListener('click', () => abrir(campo, false));
        texto.addEventListener('input', () => validar(campo));
        texto.addEventListener('keydown', evento => {
            if (evento.key === 'ArrowDown' && !evento.ctrlKey && !evento.metaKey) {
                evento.preventDefault();
                abrir(campo, true);
            } else if (evento.key === 'Enter') {
                const valor = validar(campo);
                if (valor === null || fuente.value !== valor) {
                    evento.preventDefault();
                    if (valor === null) texto.reportValidity();
                    else {
                        cerrar();
                        confirmar(campo, valor);
                    }
                }
            }
        });
        texto.addEventListener('change', () => confirmar(campo, validar(campo)));
        boton.addEventListener('click', () => activo === campo ? cerrar(true) : abrir(campo, true));
        fuente.addEventListener('sgce:fecha-sincronizar', () => sincronizar(campo));
        fuente.addEventListener('invalid', evento => {
            evento.preventDefault();
            validar(campo);
            if (texto.validity.valid) sincronizar(campo);
            texto.reportValidity();
        });
        if (!grupos.has(fuente.form)) grupos.set(fuente.form, []);
        grupos.get(fuente.form).push(campo);
        const modal = fuente.closest('.modal');
        if (modal) {
            if (!modales.has(modal)) modales.set(modal, []);
            modales.get(modal).push(campo);
        }
    });

    if (!panel.isConnected) document.body.append(panel);
    for (const [formulario, campos] of grupos) {
        formulario?.addEventListener('reset', () => setTimeout(() => campos.forEach(sincronizar)));
        formulario?.addEventListener('change', evento => {
            if (evento.target.matches('.SgceFechaTexto')) return;
            queueMicrotask(() => campos.forEach(campo => {
                if (document.activeElement !== campo.texto || campo.valorMostrado !== campo.fuente.value) sincronizar(campo);
            }));
        });
    }
    for (const [modal, campos] of modales) {
        modal.addEventListener('shown.bs.modal', () => campos.forEach(sincronizar));
        modal.addEventListener('hide.bs.modal', () => {
            if (activo && modal.contains(activo.caja)) cerrar();
        });
    }
}());
