document.addEventListener('DOMContentLoaded', function () {
    const Controles = document.getElementById('PlaneacionControles');
    if (!Controles?.children.length) return;

    const Filtro = document.getElementById('PlaneacionSoloDisponibles');
    const SelectorMateria = document.getElementById('PlaneacionIrMateria');
    const EstadoFiltro = document.getElementById('PlaneacionFiltroEstado');
    const Materias = Array.from(document.querySelectorAll('.PlaneacionMateriaCard'), Seccion => ({
        Seccion,
        Entregas: Array.from(Seccion.querySelectorAll('[data-planeacion-disponible]')),
    }));
    Controles.hidden = false;

    SelectorMateria?.addEventListener('change', function () {
        const Destino = document.getElementById(SelectorMateria.value);
        if (!Destino || Destino.hidden) return;
        Destino.focus({preventScroll: true});
        Destino.scrollIntoView({block: 'start'});
    });

    Filtro?.addEventListener('click', function () {
        const SoloDisponibles = Filtro.getAttribute('aria-pressed') !== 'true';
        let Visibles = 0;

        for (const {Seccion, Entregas} of Materias) {
            let VisiblesMateria = 0;
            for (const Entrega of Entregas) {
                Entrega.hidden = SoloDisponibles && Entrega.dataset.planeacionDisponible !== '1';
                if (!Entrega.hidden) VisiblesMateria++;
            }
            Seccion.hidden = VisiblesMateria === 0;
            Visibles += VisiblesMateria;
        }

        if (SelectorMateria) {
            for (const Opcion of SelectorMateria.options) {
                if (Opcion.value) Opcion.disabled = document.getElementById(Opcion.value).hidden;
            }
            if (SelectorMateria.selectedOptions[0].disabled) SelectorMateria.value = '';
        }

        Filtro.setAttribute('aria-pressed', String(SoloDisponibles));
        EstadoFiltro.textContent = SoloDisponibles
            ? (Visibles === 1 ? 'Se muestra 1 entrega disponible.' : `Se muestran ${Visibles} entregas disponibles.`)
            : 'Se muestran todas las entregas.';
    });
});
