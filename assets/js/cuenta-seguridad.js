(() => {
    'use strict';

    document.addEventListener('submit', (Evento) => {
        const Formulario = Evento.target.closest('form[data-sgce-single-submit="1"]');
        if (!Formulario) return;

        if (Formulario.dataset.sgceSubmitting === '1') {
            Evento.preventDefault();
            return;
        }

        Formulario.dataset.sgceSubmitting = '1';
        Formulario.setAttribute('aria-busy', 'true');

        // Se ejecuta después de que el navegador capture los datos del submit.
        // Evita doble clic sin quitar valores del botón/formulario antes de tiempo.
        window.setTimeout(() => {
            Formulario.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((Control) => {
                Control.disabled = true;
                Control.classList.add('is-loading');
            });
        }, 0);
    }, true);
})();
