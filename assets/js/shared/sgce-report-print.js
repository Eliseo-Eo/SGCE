(function(){
'use strict';

function sameOriginReferrer(){
    if(!document.referrer) return '';
    try{
        var url=new URL(document.referrer,window.location.href);
        return url.origin===window.location.origin ? url.href : '';
    }catch(e){ return ''; }
}

function closeReport(){
    var fallback=sameOriginReferrer() || 'Admin.php';
    try{ window.close(); }catch(e){}
    window.setTimeout(function(){
        if(!window.closed){ window.location.href=fallback; }
    },120);
}

function printReport(){
    window.print();
}

document.addEventListener('DOMContentLoaded',function(){
    var close=document.querySelector('[data-sgce-print-close]');
    var print=document.querySelector('[data-sgce-print-start]');
    if(close) close.addEventListener('click',closeReport);
    if(print) print.addEventListener('click',printReport);
});
})();
