document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.AlertAuto').forEach(function(Alerta) {
        setTimeout(function() {
            if (!Alerta) { return; }
            Alerta.style.transition = 'opacity .4s ease, transform .4s ease';
            Alerta.style.opacity = '0';
            Alerta.style.transform = 'translateY(-10px)';
            setTimeout(function() { Alerta.remove(); }, 450);
        }, 4500);
    });
});
