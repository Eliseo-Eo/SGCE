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

    const Form = document.querySelector('.SgceLoginForm');
    const UsernameInput = document.getElementById('SgceLoginUsername');
    const SubmitButton = Form?.querySelector('.SgceLoginSubmit');
    const SubmitLabel = SubmitButton?.querySelector('span');
    if (!Form || !UsernameInput || !PasswordInput || !SubmitLabel) return;

    const RequiredFields = [
        [UsernameInput, 'Escribe tu usuario.'],
        [PasswordInput, 'Escribe tu contraseña.'],
    ];
    const IdleLabel = SubmitLabel.textContent;
    // Mantiene la validación nativa como respaldo cuando JavaScript no está disponible.
    Form.noValidate = true;
    for (const [Input] of RequiredFields) {
        Input.addEventListener('input', () => Input.setCustomValidity(''));
    }
    Form.addEventListener('submit', function (Event) {
        if (Event.defaultPrevented) return;
        if (SubmitButton.disabled) {
            Event.preventDefault();
            return;
        }
        for (const [Input, Message] of RequiredFields) {
            Input.setCustomValidity(Input.validity.valueMissing ? Message : '');
        }
        if (!Form.reportValidity()) {
            Event.preventDefault();
            return;
        }
        SubmitButton.disabled = true;
        SubmitButton.setAttribute('aria-busy', 'true');
        SubmitLabel.textContent = 'Entrando…';
    });
    window.addEventListener('pageshow', function () {
        SubmitButton.disabled = false;
        SubmitButton.removeAttribute('aria-busy');
        SubmitLabel.textContent = IdleLabel;
        for (const [Input] of RequiredFields) Input.setCustomValidity('');
    });
});
