document.addEventListener('DOMContentLoaded', function(){
    const PasswordInput = document.getElementById('PasswordLogin');
    const ToggleButton = document.getElementById('TogglePasswordLogin');

    const ErrorMessage = document.getElementById('SgceLoginError');
    if (ErrorMessage) { ErrorMessage.focus({preventScroll: true}); }

    if (PasswordInput && ToggleButton) {
        ToggleButton.hidden = false;
        ToggleButton.addEventListener('click', function(){
            const Icon = ToggleButton.querySelector('i');
            const IsHidden = PasswordInput.type === 'password';

            PasswordInput.type = IsHidden ? 'text' : 'password';
            ToggleButton.setAttribute('aria-pressed', IsHidden ? 'true' : 'false');
            ToggleButton.setAttribute('aria-label', IsHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');
            ToggleButton.title = IsHidden ? 'Ocultar contraseña' : 'Mostrar contraseña';

            if (Icon) {
                Icon.classList.toggle('fa-eye', !IsHidden);
                Icon.classList.toggle('fa-eye-slash', IsHidden);
            }
        });
    }
});
// Movimiento decorativo: el formulario funciona igualmente si jQuery no carga.
if (window.jQuery && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    jQuery(function($) {
        $('.SgceLoginFeature').each(function(i) {
            $(this).css({opacity: 0, position: 'relative', top: '10px'}).delay(180 + i * 85).animate({opacity: 1, top: 0}, 360);
        });
        $('.SgceLoginWelcomeIcon').hide().fadeIn(600);
    });
}
