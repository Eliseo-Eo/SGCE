/* SGCE - Módulo compartido: bootstrap-modals.js */
var SgceModalDisparadores = new WeakMap();
document.addEventListener('show.bs.modal', function(Evento){
    var Modal = Evento.target;
    if (Modal && Modal.classList && Modal.classList.contains('SgceModal') && !Modal.classList.contains('SgceConfirmModal')) {
        SgceModalDisparadores.set(Modal, Evento.relatedTarget || document.activeElement);
    }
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

// Foco inicial y retorno al disparador en las modales del componente común.
document.addEventListener('shown.bs.modal', function(Evento){
    var Modal = Evento.target;
    if (!Modal || !Modal.matches || !Modal.matches('.SgceModal:not(.SgceConfirmModal):not(.MaestroEdicion)')) return;
    var Campo = Modal.classList.contains('SgceModal--danger')
        ? Modal.querySelector('.SgceModalButton--cancel')
        : Modal.querySelector('.SgceModalBody input:not([type=hidden]):not([disabled]), .SgceModalBody select:not([disabled]), .SgceModalBody textarea:not([disabled])');
    if (Campo && Campo.classList.contains('SgceNativeSelectHidden')) {
        var Wrapper = Campo.nextElementSibling;
        Campo = Wrapper && Wrapper.querySelector('.SgceSearchableSelectButton');
    }
    if (!Campo) Campo = Modal.querySelector('.SgceModalFooter .SgceModalButton--cancel, .SgceModalClose');
    if (Campo && typeof Campo.focus === 'function') Campo.focus({preventScroll:true});
});

document.addEventListener('hidden.bs.modal', function(Evento){
    var Modal = Evento.target;
    if (!Modal || !Modal.matches || !Modal.matches('.SgceModal:not(.SgceConfirmModal)')) return;
    var Disparador = SgceModalDisparadores.get(Modal);
    SgceModalDisparadores.delete(Modal);
    var OtraModal = document.querySelector('.modal.show');
    if (Disparador && Disparador.isConnected && !Disparador.disabled && (!OtraModal || OtraModal.contains(Disparador)) && typeof Disparador.focus === 'function') {
        Disparador.focus({preventScroll:true});
    }
});
