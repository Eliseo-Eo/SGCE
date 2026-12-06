(function(){
'use strict';

var portalOwners=new WeakMap();

function textValue(selector){
  var el=document.querySelector(selector);
  return el ? String(el.value || '').trim() : '';
}

function setOrDelete(url,key,value){
  var v=String(value==null?'':value).trim();
  if(v!=='' && v!=='0') url.searchParams.set(key,v);
  else url.searchParams.delete(key);
}

function copyNamedControls(link,url){
  var menu=link.closest('.SgceReportExportDropdown');
  var context=(menu && portalOwners.get(menu)) || link;
  var form=context.closest('form');
  if(!form){
    var entity=(context.closest('[data-sgce-report-entity]')||{}).dataset;
    var entityName=entity && entity.sgceReportEntity ? entity.sgceReportEntity : '';
    if(entityName==='usuarios') form=document.querySelector('.SgceUsersFilterBar');
  }
  if(!form) return;

  form.querySelectorAll('input[name],select[name],textarea[name]').forEach(function(control){
    var name=String(control.name||'');
    if(!name || name==='Tab' || /^Pag/i.test(name)) return;
    if((control.type==='checkbox'||control.type==='radio') && !control.checked) return;
    setOrDelete(url,name,control.value);
  });
}

function applyClientFilters(link,url){
  var table=link.getAttribute('data-sgce-report-dynamic') || '';
  if(table==='TableMaestros'){
    setOrDelete(url,'BuscarMaestros',textValue('#SearchMaestros'));
    return;
  }
  if(table==='TableGrupos'){
    setOrDelete(url,'BuscarGrupos',textValue('#SearchGrupos'));
    var map={etapa:'EtapaFiltro',grupo:'GrupoFiltro',turno:'TurnoFiltro'};
    document.querySelectorAll('[data-sgce-filter-table="TableGrupos"][data-sgce-filter-key]').forEach(function(control){
      var key=map[String(control.getAttribute('data-sgce-filter-key')||'').toLowerCase()];
      if(key) setOrDelete(url,key,control.value);
    });
  }
}

function reportUrl(link){
  var url=new URL(link.getAttribute('href') || 'ExportarListado.php',window.location.href);
  copyNamedControls(link,url);
  applyClientFilters(link,url);
  return url;
}

function prepareLink(link){
  if(!link || link.dataset.sgceReportPrepared==='1') return;
  link.dataset.sgceReportPrepared='1';
  link.addEventListener('click',function(){
    link.href=reportUrl(link).toString();
  });
}

function placePortal(dropdown,menu){
  if(!dropdown || !menu || !menu.isConnected) return;
  var trigger=dropdown.querySelector('.SgceReportExportTrigger');
  if(!trigger) return;
  var rect=trigger.getBoundingClientRect();
  var width=Math.max(268,Math.min(menu.offsetWidth||268,window.innerWidth-24));
  var left=Math.max(12,Math.min(rect.right-width,window.innerWidth-width-12));
  var top=rect.bottom+8;
  var height=menu.offsetHeight||190;
  if(top+height>window.innerHeight-12 && rect.top-height-8>=12) top=rect.top-height-8;
  menu.style.position='fixed';
  menu.style.inset='auto';
  menu.style.left=Math.round(left)+'px';
  menu.style.top=Math.round(top)+'px';
  menu.style.width=Math.round(width)+'px';
}

function prepareBitacoraPortal(dropdown){
  if(!dropdown || dropdown.dataset.sgcePortalPrepared==='1' || !dropdown.closest('.SgceBitacoraExport, .ExpedienteAlumnoBody, .ConductaAdminPage')) return;
  dropdown.dataset.sgcePortalPrepared='1';
  var menu=dropdown.querySelector('.SgceReportExportDropdown');
  if(!menu) return;
  var next=menu.nextSibling;
  portalOwners.set(menu,dropdown);
  function update(){ placePortal(dropdown,menu); }
  dropdown.addEventListener('shown.bs.dropdown',function(){
    document.body.appendChild(menu);
    menu.classList.add('SgceReportExportDropdownPortal');
    requestAnimationFrame(update);
    window.addEventListener('resize',update);
    window.addEventListener('scroll',update,true);
  });
  dropdown.addEventListener('hidden.bs.dropdown',function(){
    menu.classList.remove('SgceReportExportDropdownPortal');
    menu.removeAttribute('style');
    if(next && next.parentNode===dropdown) dropdown.insertBefore(menu,next); else dropdown.appendChild(menu);
    window.removeEventListener('resize',update);
    window.removeEventListener('scroll',update,true);
  });
}

function init(root){
  (root||document).querySelectorAll('a[data-sgce-report-link="1"]').forEach(prepareLink);
  (root||document).querySelectorAll('.SgceReportExportMenu').forEach(prepareBitacoraPortal);
}

document.addEventListener('DOMContentLoaded',function(){init(document);});
window.addEventListener('sgce:table-updated',function(){init(document);});
})();
