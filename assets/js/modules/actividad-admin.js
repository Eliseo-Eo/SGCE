(function () {
    'use strict';
    document.querySelectorAll('[data-actividad-refresh]').forEach(function (a) {
        a.addEventListener('click', function () { a.classList.add('activity-refreshing'); a.setAttribute('aria-busy','true'); });
    });
    var root=document.querySelector('[data-activity-series]');
    if (!root) return;
    var rows;
    function draw() {
        root.querySelectorAll('canvas').forEach(function (canvas) {
            var key=canvas.dataset.seriesKey, w=canvas.clientWidth, h=230, ratio=window.devicePixelRatio||1;
            canvas.width=w*ratio; canvas.height=h*ratio;
            var ctx=canvas.getContext('2d'); if(!ctx||!w)return;
            ctx.scale(ratio,ratio);
            var vals=rows.map(function(r){return r[key]===null?null:Number(r[key]);});
            var max=key==='CpuPromedio'?100:Math.max(1,Math.ceil(Math.max.apply(null,vals.filter(function(v){return v!==null;}))*1.1));
            var left=38,top=20,bottom=195,right=w-12;
            ctx.font='11px sans-serif'; ctx.fillStyle='#53647a';
            for(var i=0;i<=4;i++){var y=top+(bottom-top)*i/4;ctx.strokeStyle='#dce3eb';ctx.beginPath();ctx.moveTo(left,y);ctx.lineTo(right,y);ctx.stroke();ctx.fillText(String(Math.round(max*(1-i/4))),2,y+4);}
            var times=rows.map(function(r){return Date.parse(r.Fecha.replace(' ','T'));}), first=times[0],last=times[times.length-1];
            var x=function(i){return left+(right-left)*(last===first ? .5 : (times[i]-first)/(last-first));};
            ctx.strokeStyle=getComputedStyle(document.documentElement).getPropertyValue('--SgceGuinda').trim()||'#97051e';
            ctx.fillStyle=ctx.strokeStyle;ctx.lineWidth=2;
            var expected=rows.length>1?Math.min.apply(null,times.slice(1).map(function(t,i){return t-times[i];}).filter(function(t){return t>0;})):Infinity;
            for(i=0;i<vals.length;i++){if(vals[i]===null)continue;var py=bottom-(bottom-top)*vals[i]/max;ctx.beginPath();ctx.arc(x(i),py,2,0,Math.PI*2);ctx.fill();if(i&&vals[i-1]!==null&&times[i]-times[i-1]<=expected*2){ctx.beginPath();ctx.moveTo(x(i-1),bottom-(bottom-top)*vals[i-1]/max);ctx.lineTo(x(i),py);ctx.stroke();}}
            ctx.fillStyle='#53647a';ctx.fillText(rows[0].Fecha.slice(5,16),left,218);ctx.textAlign='right';ctx.fillText(rows[rows.length-1].Fecha.slice(5,16),right,218);
        });
    }
    function iniciarGrafica() {
        try { rows = JSON.parse(root.dataset.activitySeries); } catch (e) { return; }
        if (!Array.isArray(rows) || rows.length === 0) return;
        draw();
        window.addEventListener('resize', draw);
    }

    if ('IntersectionObserver' in window) {
        var observador = new IntersectionObserver(function (entradas) {
            if (entradas.some(function (entrada) { return entrada.isIntersecting; })) {
                observador.disconnect();
                iniciarGrafica();
            }
        }, { rootMargin: '160px' });
        observador.observe(root);
    } else {
        iniciarGrafica();
    }
}());

(function () {
    'use strict';
    const Modal = document.getElementById('modal-detalle-actividad');
    if (!Modal || typeof Modal.showModal !== 'function' || typeof fetch !== 'function') return;

    const Titulo = Modal.querySelector('#titulo-modal-detalle');
    const Contexto = Modal.querySelector('[data-contexto-detalle]');
    const Icono = Modal.querySelector('[data-icono-detalle]');
    const Iconos = { asistencia: '📅', planeaciones: '📋', calificaciones: '📝' };
    const Cuerpo = Modal.querySelector('[data-cuerpo-detalle]');
    const Estado = Modal.querySelector('[data-estado-detalle]');
    const Exportacion = Modal.querySelector('[data-exportar-detalle]');
    const MenuExportacion = Exportacion.querySelector('[data-bs-toggle="dropdown"]');
    const EnlacesExportacion = Exportacion.querySelectorAll('a');
    const MovimientoReducido = window.matchMedia?.('(prefers-reduced-motion: reduce)');
    const Fotogramas = [
        { opacity: 0, transform: 'translateY(10px) scale(.985)' },
        { opacity: 1, transform: 'translateY(0) scale(1)' }
    ];
    let Boton;
    let Solicitud;
    let Animacion;
    let Cerrando = false;

    function Animar(Cierre) {
        Animacion?.cancel();
        if (MovimientoReducido?.matches || typeof Modal.animate !== 'function') return null;
        const Cuadros = Cierre ? [...Fotogramas].reverse() : Fotogramas;
        Animacion = Modal.animate(Cuadros, { duration: Cierre ? 150 : 190, easing: Cierre ? 'ease-in' : 'ease-out', fill: Cierre ? 'forwards' : 'none' });
        return Animacion;
    }

    async function Cerrar(Evento) {
        Evento.preventDefault();
        if (Cerrando) return;
        Cerrando = true;
        Solicitud?.abort();
        window.bootstrap?.Dropdown?.getInstance(MenuExportacion)?.hide();
        Modal.classList.add('activity-detail-closing');
        try {
            await Animar(true)?.finished;
        } catch {
            // El cierre también se completa si se interrumpe la animación.
        }
        Modal.close();
    }

    async function Abrir(Enlace) {
        Boton = Enlace;
        const Control = new AbortController();
        Solicitud = Control;
        const Url = new URL(Enlace.href);
        Url.hash = '';
        Url.searchParams.set('VistaDetalle', 'fragmento');
        Titulo.textContent = Enlace.dataset.categoria || 'Detalle docente';
        Contexto.textContent = Enlace.dataset.docente || '';
        Contexto.hidden = false;
        Cuerpo.setAttribute('aria-busy', 'true');
        Icono.textContent = Iconos[Enlace.dataset.abrirDetalleActividad] ?? '📋';
        Estado.textContent = 'Cargando detalle…';
        Cuerpo.replaceChildren();
        Exportacion.hidden = true;
        Modal.showModal();
        Animar(false);

        try {
            const Respuesta = await fetch(Url, { signal: Control.signal, credentials: 'same-origin' });
            if (!Respuesta.ok || Respuesta.redirected) throw new Error('Detalle no disponible');
            const Documento = new DOMParser().parseFromString(await Respuesta.text(), 'text/html');
            if (Solicitud !== Control || !Modal.open || Cerrando) return;
            const Contenido = Documento.querySelector('[data-contenido-detalle]');
            const Encabezado = Contenido?.querySelector('[data-titulo-detalle]');
            const Categoria = Encabezado?.querySelector('[data-categoria-detalle]');
            const Docente = Encabezado?.querySelector('[data-docente-detalle]');
            if (!Categoria || !Docente) throw new Error('Respuesta de detalle incompleta');
            Titulo.textContent = Categoria.textContent;
            Contexto.textContent = Docente.textContent;
            Contexto.hidden = false;
            Encabezado.remove();
            Cuerpo.replaceChildren(Contenido);
            Cuerpo.parentElement.scrollTop = 0;
            Estado.textContent = '';
            EnlacesExportacion.forEach(function (EnlaceExportacion) {
                const Destino = new URL(EnlaceExportacion.href);
                Destino.searchParams.set('Detalle', Url.searchParams.get('Detalle'));
                Destino.searchParams.set('DocenteDetalle', Url.searchParams.get('DocenteDetalle'));
                EnlaceExportacion.href = Destino.href;
            });
            Exportacion.hidden = false;
        } catch (Error) {
            if (Solicitud === Control && Modal.open && !Cerrando) {
                Estado.textContent = 'No se pudo cargar el detalle. Cierra la ventana y vuelve a abrirlo.';
            }
        } finally {
            if (Solicitud === Control) Cuerpo.removeAttribute('aria-busy');
        }
    }

    document.querySelectorAll('[data-abrir-detalle-actividad]').forEach(function (Enlace) {
        Enlace.setAttribute('aria-haspopup', 'dialog');
        Enlace.addEventListener('click', function (Evento) {
            if (Evento.defaultPrevented || Evento.button !== 0 || Evento.ctrlKey || Evento.metaKey || Evento.shiftKey || Evento.altKey) return;
            Evento.preventDefault();
            if (!Modal.open && !Solicitud) Abrir(Enlace);
        });
    });

    Modal.addEventListener('submit', Cerrar);
    Modal.addEventListener('cancel', Cerrar);
    Modal.addEventListener('close', function () {
        Animacion?.cancel();
        Animacion = null;
        Cerrando = false;
        Modal.classList.remove('activity-detail-closing');
        Solicitud?.abort();
        Solicitud = null;
        Cuerpo.removeAttribute('aria-busy');
        Cuerpo.replaceChildren();
        Exportacion.hidden = true;
        Estado.textContent = '';
        Boton?.focus({ preventScroll: true });
        Boton = null;
    });
}());
