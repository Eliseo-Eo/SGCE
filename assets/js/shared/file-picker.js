(function(){
    'use strict';

    var SecuenciaId = 0;

    function EtiquetaAccept(Accept) {
        var Partes = String(Accept || '')
            .split(',')
            .map(function(Valor){ return Valor.trim().replace(/^\./, '').toUpperCase(); })
            .filter(Boolean);
        if (!Partes.length) return 'ARCHIVO';
        if (Partes.length <= 3) return Partes.join(' · ');
        return Partes.slice(0, 3).join(' · ') + ' +' + (Partes.length - 3);
    }

    function GarantizarId(Input) {
        if (Input.id) return Input.id;
        SecuenciaId += 1;
        Input.id = 'SgceFileInput-' + SecuenciaId;
        return Input.id;
    }

    function MejorarInput(Input) {
        if (!Input || Input.dataset.sgceFilePickerBound === '1' || Input.dataset.sgceFilePicker === 'off') return;
        Input.dataset.sgceFilePickerBound = '1';

        var InputId = GarantizarId(Input);
        var Wrapper = document.createElement('div');
        Wrapper.className = 'SgceFilePicker';

        var Surface = document.createElement('label');
        Surface.className = 'SgceFilePickerSurface';
        Surface.setAttribute('for', InputId);

        var Icon = document.createElement('span');
        Icon.className = 'SgceFilePickerIcon';
        Icon.setAttribute('aria-hidden', 'true');
        Icon.innerHTML = '<i class="fa-solid fa-arrow-up-from-bracket"></i>';

        var Copy = document.createElement('span');
        Copy.className = 'SgceFilePickerCopy';
        var Title = document.createElement('span');
        Title.className = 'SgceFilePickerTitle';
        Title.textContent = Input.dataset.sgceFilePickerTitle || 'Seleccionar archivo';
        var Name = document.createElement('span');
        Name.className = 'SgceFilePickerName';
        Name.id = InputId + '-status';
        Name.textContent = 'Ningún archivo seleccionado';
        Name.setAttribute('aria-live', 'polite');
        Copy.appendChild(Title);
        Copy.appendChild(Name);

        var Badge = document.createElement('span');
        Badge.className = 'SgceFilePickerBadge';
        Badge.textContent = EtiquetaAccept(Input.getAttribute('accept'));

        Surface.appendChild(Icon);
        Surface.appendChild(Copy);
        Surface.appendChild(Badge);

        var Parent = Input.parentNode;
        Parent.insertBefore(Wrapper, Input);
        Wrapper.appendChild(Input);
        Wrapper.appendChild(Surface);
        Input.classList.add('SgceFileInputNative');
        Input.setAttribute('aria-describedby', Name.id);

        function Actualizar() {
            var Archivos = Input.files ? Array.prototype.slice.call(Input.files) : [];
            if (!Archivos.length) {
                Wrapper.classList.remove('has-file');
                Name.textContent = 'Ningún archivo seleccionado';
                Icon.innerHTML = '<i class="fa-solid fa-arrow-up-from-bracket"></i>';
                return;
            }
            Wrapper.classList.add('has-file');
            var Texto = Archivos[0].name || 'Archivo seleccionado';
            if (Archivos.length > 1) Texto += ' +' + (Archivos.length - 1);
            Name.textContent = Texto;
            Icon.innerHTML = '<i class="fa-solid fa-file-circle-check"></i>';
        }

        Input.addEventListener('change', Actualizar);
        Actualizar();
    }

    function Inicializar(Root) {
        (Root || document).querySelectorAll('input[type="file"]').forEach(MejorarInput);
    }

    window.SgceInicializarFilePickers = Inicializar;
    document.addEventListener('DOMContentLoaded', function(){ Inicializar(document); });
})();
