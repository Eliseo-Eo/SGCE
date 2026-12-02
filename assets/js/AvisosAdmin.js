document.addEventListener('DOMContentLoaded', function() {
    const Publico = document.getElementById('CrearAvisoPublico');
    const Destino = document.getElementById('AvisoDestinoPublicacion');
    const Textos = {
        TODOS: 'Se publicará para todos.',
        MAESTROS: 'Se publicará para maestros.',
        PADRES: 'Se publicará para padres.'
    };

    function MostrarDestino() {
        Destino.textContent = Textos[Publico.value];
        Destino.dataset.publico = Publico.value;
    }

    MostrarDestino();
    Destino.hidden = false;
    Publico.addEventListener('change', MostrarDestino);
});
