(function () {
    'use strict';

    if (!document.body.matches('.SgceConfigPage, .PlaneacionesAdminPage') &&
        !document.querySelector('.SgceAdminShell')) return;

    const Selector = 'label, input[placeholder], textarea[placeholder], option, .SgceSearchableSelectText, .SgceSearchableSelectOption';
    const Siglas = new Set(['PDF', 'CSV', 'XLS', 'XLSX', 'SGCE', 'CCT', 'CURP', 'RFC', 'SMTP', 'IP', 'URL']);
    const EtiquetasGeneradas = new WeakSet();

    function MayusculaInicial(Texto, SoloMayusculas) {
        if (SoloMayusculas && /\p{Ll}/u.test(Texto)) return Texto;
        let Inicio = true;
        return Texto.replace(/\p{L}+/gu, Palabra => {
            const Mayusculas = Palabra.toLocaleUpperCase('es');
            const Minusculas = Palabra.toLocaleLowerCase('es');
            const Resultado = Siglas.has(Mayusculas) || (Palabra.length === 1 && Palabra === Mayusculas)
                ? Mayusculas
                : (Inicio ? Mayusculas[0] + Minusculas.slice(1) : Minusculas);
            Inicio = false;
            return Resultado;
        });
    }

    function Ajustar(Elemento) {
        if (Elemento.matches('input, textarea')) {
            const Texto = Elemento.placeholder;
            const Ajustado = MayusculaInicial(Texto, true);
            if (Texto !== Ajustado) Elemento.placeholder = Ajustado;
        } else if (Elemento.matches('option')) {
            const Texto = EtiquetasGeneradas.has(Elemento) ? Elemento.text : Elemento.label;
            const Ajustado = MayusculaInicial(Texto, true);
            if (Elemento.label !== Ajustado) {
                Elemento.label = Ajustado;
                EtiquetasGeneradas.add(Elemento);
            }
        } else {
            const SoloMayusculas = !Elemento.matches('label');
            for (const Nodo of Elemento.childNodes) {
                if (Nodo.nodeType !== Node.TEXT_NODE) continue;
                const Ajustado = MayusculaInicial(Nodo.data, SoloMayusculas);
                if (Nodo.data !== Ajustado) Nodo.data = Ajustado;
            }
        }
    }

    document.querySelectorAll(Selector).forEach(Ajustar);
    const Observador = new MutationObserver(Cambios => {
        const Controles = new Set();
        for (const Cambio of Cambios) {
            const Elemento = Cambio.target.nodeType === Node.ELEMENT_NODE ? Cambio.target : Cambio.target.parentElement;
            const Control = Elemento?.closest(Selector);
            if (Control) Controles.add(Control);
            for (const Nodo of Cambio.addedNodes) {
                if (Nodo.nodeType !== Node.ELEMENT_NODE) continue;
                if (Nodo.matches(Selector)) Controles.add(Nodo);
                Nodo.querySelectorAll(Selector).forEach(Candidato => Controles.add(Candidato));
            }
        }
        Controles.forEach(Ajustar);
    });
    Observador.observe(document.body, {
        childList: true,
        subtree: true,
        characterData: true,
        attributes: true,
        attributeFilter: ['placeholder']
    });
}());
