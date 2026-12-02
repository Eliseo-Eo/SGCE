(function () {
    'use strict';
    let pendiente = null;
    document.addEventListener('click', async function (evento) {
        const enlace = evento.target.closest('#asistencias .SgcePagerServer a.page-link, #conducta .SgcePagerServer a.page-link');
        if (!enlace || evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
        evento.preventDefault();
        const destino = new URL(enlace.href, window.location.href);
        const seccion = enlace.closest('article').id;
        if (pendiente) pendiente.abort();
        const solicitud = new AbortController();
        pendiente = solicitud;
        const panel = document.getElementById(seccion);
        panel.setAttribute('aria-busy', 'true');
        try {
            const respuesta = await fetch(destino.href, {credentials: 'same-origin', signal: solicitud.signal, headers: {'X-Requested-With': 'XMLHttpRequest'}});
            if (!respuesta.ok) throw new Error('Error al cargar la página');
            const html = await respuesta.text();
            const documento = new DOMParser().parseFromString(html, 'text/html');
            for (const id of ['asistencias', 'conducta']) {
                const actual = document.getElementById(id);
                const nuevo = documento.getElementById(id);
                if (!actual || !nuevo) throw new Error('Respuesta incompleta');
            }
            for (const id of ['asistencias', 'conducta']) document.getElementById(id).replaceWith(documento.getElementById(id));
            window.dispatchEvent(new Event('sgce:table-updated'));
            history.pushState({sgceHistorial: true}, '', destino.pathname + destino.search + '#' + seccion);
            document.getElementById(seccion).querySelector('.SgcePagerServer [aria-current="page"]')?.focus({preventScroll: true});
        } catch (error) {
            if (error.name !== 'AbortError') window.location.href = destino.href;
        } finally {
            if (pendiente === solicitud) pendiente = null;
            panel.removeAttribute('aria-busy');
        }
    });
    window.addEventListener('popstate', function () { window.location.reload(); });
}());
