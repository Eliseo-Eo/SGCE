(function () {
  'use strict';

  var DENSE_TABLE_SELECTOR = '#TableBitacora,#TableAsig,#TableMaterias,#TableGrupos,.PlaneacionesSeguimientoTableWrap table,.SgcePeriodTable,.ExpedienteAlumnoTable';
  var DETAIL_TOGGLE_CLASS = 'SgceDenseMobileToggle';
  var DETAIL_WRAP_CLASS = 'SgceDenseMobileToggleWrap';

  function clean(text) {
    return (text || '').replace(/\s+/g, ' ').trim();
  }

  function normalize(text) {
    return clean(text).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  function includesLabel(headers, label) {
    var Wanted = normalize(label);
    return headers.some(function (header) { return normalize(header) === Wanted; });
  }

  function getHeaders(table) {
    return Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) {
      return clean(th.textContent);
    });
  }

  function isDenseTarget(table) {
    return !!(table && table.matches && table.matches(DENSE_TABLE_SELECTOR));
  }

  function preferredLabels(table, headers) {
    if (!table || !headers || !headers.length) return [];

    if (table.id === 'TableBitacora') return ['Fecha', 'Acción', 'Usuario'];
    if (table.id === 'TableAsig') return ['Docente', 'Materia', 'Grupo'];
    if (table.id === 'TableMaterias') return ['Materia', 'Grupo', 'Estado'];
    if (table.id === 'TableGrupos') return ['Etapa', 'Grupo', 'Turno'];

    if (table.classList.contains('SgcePeriodTable')) {
      if (includesLabel(headers, 'Periodo')) return ['Ciclo', 'Periodo', 'Estado'];
      return ['Ciclo', 'Fechas', 'Estado'];
    }

    if (table.classList.contains('ExpedienteAlumnoTable')) {
      if (includesLabel(headers, 'Calificación')) return ['Parcial', 'Materia', 'Calificación'];
      if (includesLabel(headers, 'Tipo')) return ['Fecha', 'Tipo', 'Estado'];
      return ['Fecha', 'Materia', 'Estado'];
    }

    if (table.closest('.PlaneacionesSeguimientoTableWrap')) return ['Docente', 'Materia', 'Estado'];

    return headers.slice(0, Math.min(3, headers.length));
  }

  function isActionLabel(label) {
    var Label = normalize(label);
    return Label === 'acciones' ||
      Label === 'archivo' ||
      Label === 'calif.' ||
      Label === 'calif' ||
      Label === 'calificaciones' ||
      Label === 'asis. hoy' ||
      Label === 'asis hoy' ||
      Label === 'asis. todas' ||
      Label === 'asis todas' ||
      Label === 'asistencia' ||
      Label === 'asistencias';
  }

  function hasActionContent(cell) {
    return !!(cell && cell.querySelector && cell.querySelector('a.btn,button,.ActionBtn,.ExportIcon,.ExportIcons,form,.BotonAccion,.SgceBtn'));
  }

  function removeObsoleteToggleWraps(row) {
    if (!row) return;
    Array.prototype.forEach.call(row.querySelectorAll('.' + DETAIL_WRAP_CLASS), function (wrap) {
      if (!wrap.closest('td.SgceDenseMobileToggleCell')) {
        wrap.parentNode.removeChild(wrap);
      }
    });
  }

  function ensureToggle(row) {
    if (!row) return;
    removeObsoleteToggleWraps(row);

    var ToggleCell = row.querySelector('td.SgceDenseMobileToggleCell');
    if (!ToggleCell) {
      ToggleCell = document.createElement('td');
      ToggleCell.className = 'SgceDenseMobileToggleCell';
      ToggleCell.setAttribute('data-label', '');
      ToggleCell.setAttribute('aria-label', 'Detalles');
      row.appendChild(ToggleCell);
    }

    var Wrap = ToggleCell.querySelector('.' + DETAIL_WRAP_CLASS);
    if (!Wrap) {
      Wrap = document.createElement('div');
      Wrap.className = DETAIL_WRAP_CLASS;
      ToggleCell.appendChild(Wrap);
    }

    var Button = Wrap.querySelector('.' + DETAIL_TOGGLE_CLASS);
    if (!Button) {
      Button = document.createElement('button');
      Button.type = 'button';
      Button.className = DETAIL_TOGGLE_CLASS;
      Wrap.appendChild(Button);
    }

    bindToggle(Button);

    var Expanded = row.classList.contains('SgceDenseMobileExpanded');
    Button.setAttribute('aria-expanded', Expanded ? 'true' : 'false');
    Button.innerHTML = Expanded
      ? '<span>Ocultar detalles</span><i class="fa-solid fa-chevron-up" aria-hidden="true"></i>'
      : '<span>Ver detalles</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i>';
  }

  function removeToggle(row) {
    if (!row) return;
    Array.prototype.forEach.call(row.querySelectorAll('.' + DETAIL_WRAP_CLASS + ',td.SgceDenseMobileToggleCell'), function (node) {
      if (node && node.parentNode) node.parentNode.removeChild(node);
    });
  }

  function setupDenseMobile(table, headers) {
    if (!isDenseTarget(table)) return;
    if (!headers || !headers.length) return;

    var Preferred = preferredLabels(table, headers).map(normalize);
    table.classList.add('SgceDenseMobileTable');

    Array.prototype.forEach.call(table.querySelectorAll('tbody tr'), function (row) {
      var cells = Array.prototype.filter.call(row.children, function (cell) { return cell && cell.tagName === 'TD' && !cell.classList.contains('SgceDenseMobileToggleCell'); });
      var realCells = cells.filter(function (cell) { return !cell.hasAttribute('colspan'); });
      if (!realCells.length) {
        row.classList.add('SgceDenseMobileEmptyRow');
        return;
      }

      row.classList.add('SgceDenseMobileRow');
      var hasDetail = false;
      var toggleCell = null;

      realCells.forEach(function (cell, index) {
        var label = cell.getAttribute('data-label') || headers[index] || 'Detalle';
        var normalized = normalize(label);
        var primary = Preferred.indexOf(normalized) !== -1;

        cell.classList.remove('SgceDenseMobilePrimary', 'SgceDenseMobileDetail', 'SgceDenseMobileActions');

        if (primary) {
          cell.classList.add('SgceDenseMobilePrimary');
          toggleCell = cell;
        } else {
          cell.classList.add('SgceDenseMobileDetail');
          hasDetail = true;
        }

        if (isActionLabel(label) || hasActionContent(cell)) {
          cell.classList.add('SgceDenseMobileActions');
        }
      });

      if (!toggleCell) toggleCell = realCells[0];
      if (hasDetail) ensureToggle(row);
      else removeToggle(row);
    });
  }

  function applyLabels(table) {
    if (!table) return;
    var headers = getHeaders(table);
    if (!headers.length) return;

    Array.prototype.forEach.call(table.querySelectorAll('tbody tr'), function (row) {
      Array.prototype.forEach.call(row.children, function (cell, index) {
        if (!cell || cell.tagName !== 'TD') return;
        if (!cell.hasAttribute('data-label')) {
          cell.setAttribute('data-label', headers[index] || 'Detalle');
        }
      });
    });

    table.dataset.sgceResponsiveLabels = '1';
    setupDenseMobile(table, headers);
  }

  function run() {
    Array.prototype.forEach.call(document.querySelectorAll('.table-responsive table, table.SgceTable, table.table'), applyLabels);
    if (window.SgceAjustarContenedoresTablas) { window.SgceAjustarContenedoresTablas(); }
  }

  window.SgceResponsiveTablesRefresh = run;

  var LastToggleButton = null;
  var LastToggleTime = 0;

  function closestFromTarget(target, selector) {
    if (!target) return null;
    if (target.nodeType !== 1) target = target.parentElement || null;
    return target && target.closest ? target.closest(selector) : null;
  }

  function eventPoint(event) {
    var source = event;
    if (event && event.changedTouches && event.changedTouches.length) source = event.changedTouches[0];
    else if (event && event.touches && event.touches.length) source = event.touches[0];
    if (!source || typeof source.clientX !== 'number' || typeof source.clientY !== 'number') return null;
    return { x: source.clientX, y: source.clientY };
  }

  function visibleButtonAtPoint(event) {
    var Point = eventPoint(event);
    if (!Point) return null;
    var Buttons = document.querySelectorAll('.' + DETAIL_TOGGLE_CLASS);
    for (var i = Buttons.length - 1; i >= 0; i--) {
      var Button = Buttons[i];
      var Rect = Button.getBoundingClientRect();
      if (!Rect || Rect.width <= 0 || Rect.height <= 0) continue;
      if (Point.x >= Rect.left && Point.x <= Rect.right && Point.y >= Rect.top && Point.y <= Rect.bottom) {
        return Button;
      }
    }
    return null;
  }

  function toggleDenseRow(Button, event) {
    if (!Button) return;
    if (event) {
      event.preventDefault();
      event.stopPropagation();
    }

    var Now = Date.now ? Date.now() : new Date().getTime();
    if (LastToggleButton === Button && (Now - LastToggleTime) < 280) return;
    LastToggleButton = Button;
    LastToggleTime = Now;

    var Row = Button.closest('tr');
    if (!Row) return;
    Row.classList.toggle('SgceDenseMobileExpanded');
    var Expanded = Row.classList.contains('SgceDenseMobileExpanded');
    Button.setAttribute('aria-expanded', Expanded ? 'true' : 'false');
    Button.innerHTML = Expanded
      ? '<span>Ocultar detalles</span><i class="fa-solid fa-chevron-up" aria-hidden="true"></i>'
      : '<span>Ver detalles</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i>';
    if (typeof CustomEvent === 'function') {
      window.dispatchEvent(new CustomEvent('sgce:dense-table-toggle', { detail: { expanded: Expanded, table: Row.closest('table') ? Row.closest('table').id || '' : '' } }));
    }
  }

  function handleToggleEvent(event) {
    var Button = closestFromTarget(event.target, '.' + DETAIL_TOGGLE_CLASS) || visibleButtonAtPoint(event);
    if (!Button) return;
    toggleDenseRow(Button, event);
  }

  function bindToggle(Button) {
    if (!Button || Button.dataset.sgceDenseToggleBound === '1') return;
    Button.dataset.sgceDenseToggleBound = '1';
    Button.addEventListener('click', handleToggleEvent, false);
    Button.addEventListener('pointerup', handleToggleEvent, false);
    Button.addEventListener('touchend', handleToggleEvent, { passive: false });
  }

  document.addEventListener('click', handleToggleEvent, true);
  document.addEventListener('pointerup', handleToggleEvent, true);
  document.addEventListener('touchend', handleToggleEvent, { capture: true, passive: false });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', run);
  } else {
    run();
  }

  window.addEventListener('sgce:table-updated', run);

  if ('MutationObserver' in window) {
    var observer = new MutationObserver(function (mutations) {
      var needsRun = mutations.some(function (mutation) {
        return Array.prototype.some.call(mutation.addedNodes || [], function (node) {
          return node && node.nodeType === 1 && (node.matches && (node.matches('table') || node.matches('tr') || node.querySelector('table,tr')));
        });
      });
      if (needsRun) run();
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });
  }
})();
