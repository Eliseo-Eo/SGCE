(function(){
    'use strict';

    var QUERY_MOVIL='(max-width: 992px)';
    var Config={
        TableGrupos:{Height:452},
        TableAlumnos:{Height:452},
        TableAsig:{Height:452},
        TableBitacora:{Height:452},
        TableExpedientes:{Height:452}
    };
    var Props=['min-height','max-height','overflow-x','overflow-y','border-radius'];
    var ResizeTimer=null;

    function EsVistaMovil(){
        return window.matchMedia && window.matchMedia(QUERY_MOVIL).matches;
    }

    function ObtenerWrap(Id){
        var Tabla=document.getElementById(Id);
        if(!Tabla){return null;}
        return Tabla.closest('.table-responsive');
    }

    function LimpiarWrapMovil(Wrap){
        if(!Wrap){return;}
        Wrap.classList.remove('SgceTableFixedSpace');
        Props.forEach(function(Prop){
            Wrap.style.removeProperty(Prop);
        });
    }

    function AplicarWrapEscritorio(Wrap, Opciones){
        if(!Wrap || !Opciones){return;}
        Wrap.classList.add('SgceTableFixedSpace');
        Wrap.style.setProperty('min-height',Opciones.Height+'px','important');
        Wrap.style.setProperty('max-height','none','important');
        Wrap.style.setProperty('overflow-x','auto','important');
        Wrap.style.setProperty('overflow-y','visible','important');
        Wrap.style.setProperty('border-radius','16px','important');
    }

    function AjustarContenedoresTablas(){
        var Movil=EsVistaMovil();
        Object.keys(Config).forEach(function(Id){
            var Wrap=ObtenerWrap(Id);
            if(!Wrap){return;}
            if(Movil){
                LimpiarWrapMovil(Wrap);
                return;
            }
            AplicarWrapEscritorio(Wrap,Config[Id]);
        });
    }

    function ProgramarAjuste(){
        window.clearTimeout(ResizeTimer);
        ResizeTimer=window.setTimeout(AjustarContenedoresTablas,80);
    }

    window.SgceAjustarContenedoresTablas=AjustarContenedoresTablas;

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',AjustarContenedoresTablas);
    }else{
        AjustarContenedoresTablas();
    }

    window.addEventListener('resize',ProgramarAjuste);
    window.addEventListener('orientationchange',ProgramarAjuste);
    window.addEventListener('sgce:table-updated',ProgramarAjuste);
    window.addEventListener('sgce:dense-table-toggle',ProgramarAjuste);
})();
