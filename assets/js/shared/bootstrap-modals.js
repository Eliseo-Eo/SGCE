/* SGCE - Módulo compartido: bootstrap-modals.js */
document.addEventListener('show.bs.modal', function(Evento){
    var Modal = Evento.target;
    if (Modal && Modal.classList && Modal.classList.contains('modal') && Modal.parentElement !== document.body) {
        document.body.appendChild(Modal);
    }
}, true);

document.addEventListener('hide.bs.modal', function(Evento){
    var Modal = Evento.target;
    var Activo = document.activeElement;
    if (Modal && Activo && Modal.contains(Activo) && typeof Activo.blur === 'function') {
        Activo.blur();
    }
    if (window.SgceCerrarSearchableSelects && Modal) {
        window.SgceCerrarSearchableSelects(Modal);
    }
}, true);
