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
    let Boton;
    let Solicitud;

    async function Abrir(Enlace) {
        Boton = Enlace;
        const Control = new AbortController();
        Solicitud = Control;
        const Url = new URL(Enlace.href);
        Url.hash = '';
        Url.searchParams.set('VistaDetalle', 'fragmento');
        Titulo.textContent = 'Detalle docente';
        Contexto.hidden = true;
        Contexto.textContent = '';
        Icono.textContent = Iconos[Enlace.dataset.abrirDetalleActividad] ?? '📋';
        Estado.textContent = 'Cargando detalle…';
        Cuerpo.replaceChildren();
        Modal.showModal();

        try {
            const Respuesta = await fetch(Url, { signal: Control.signal, credentials: 'same-origin' });
            if (!Respuesta.ok || Respuesta.redirected) throw new Error('Detalle no disponible');
            const Documento = new DOMParser().parseFromString(await Respuesta.text(), 'text/html');
            if (Solicitud !== Control || !Modal.open) return;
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
            Cuerpo.scrollTop = 0;
            Estado.textContent = '';
        } catch (Error) {
            if (Solicitud === Control && Modal.open) {
                Estado.textContent = 'No se pudo cargar el detalle. Cierra la ventana y vuelve a abrirlo.';
            }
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

    Modal.addEventListener('close', function () {
        Solicitud?.abort();
        Solicitud = null;
        Cuerpo.replaceChildren();
        Estado.textContent = '';
        Boton?.focus({ preventScroll: true });
        Boton = null;
    });
}());
