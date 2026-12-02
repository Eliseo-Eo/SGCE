/* Pulso de presencia. No captura teclas, texto ni contenido. */
(function () {
    'use strict';
    var Marcador = document.querySelector('[data-sgce-actividad="1"]');
    if (!Marcador || typeof window.fetch !== 'function') { return; }
    var Url = Marcador.getAttribute('data-sgce-actividad-url') || 'ActividadPing.php';
    var Csrf = Marcador.getAttribute('data-sgce-actividad-csrf') || '';
    var Enviando = false;

    function Pulso() {
        if (Enviando || document.visibilityState !== 'visible' || !Csrf) { return; }
        Enviando = true;
        var Datos = new URLSearchParams();
        Datos.set('CsrfToken', Csrf);
        window.fetch(Url, {
            method: 'POST', credentials: 'same-origin', cache: 'no-store', keepalive: true,
            headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest'},
            body: Datos.toString()
        }).catch(function () {}).finally(function () { Enviando = false; });
    }

    window.setInterval(Pulso, 60000);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') { Pulso(); }
    });
})();
