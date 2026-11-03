/*
 * Shift Master page (att_shift_master.php). Talks only to att_shift_master_more.php; every value is written with textContent (never as HTML).
 */
(function () {
  'use strict';
  var API = 'att_shift_master_more.php';
  var $ = function (id) { return document.getElementById(id); };
  var form = $('shm-form'), msg = $('shm-msg');
  var opts = { types: {}, departments: {}, categories: {} };
  var shifts = [];

  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function hm(min) { var h = Math.floor(min / 60), m = min % 60; return h + 'h' + (m ? ' ' + (m < 10 ? '0' : '') + m + 'm' : ''); }
  function toMin(t) { var p = /^(\d\d):(\d\d)$/.exec(t || ''); return p ? (+p[1]) * 60 + (+p[2]) : null; }
  function csrf() { var i = form.querySelector('input[name="csrf_token"]'); return i ? i.value : ''; }

  function show(text, kind) {
    msg.hidden = !text;
    msg.className = 'alert alert-' + (kind || 'info');
    msg.textContent = text || '';
    if (text) msg.scrollIntoView({ block: 'nearest' });
  }

  function request(method, params) {
    var url = API, init = { method: method, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
    if (method === 'GET') url += '?' + new URLSearchParams(params).toString();
    else init.body = params;
    return fetch(url, init).then(function (r) {
      return r.json().catch(function () { return { ok: false, message: 'Unexpected answer from the server (' + r.status + ').' }; });
    }, function () { return { ok: false, message: 'The server could not be reached. Nothing was saved.' }; });
  }

  function fillSelect(sel, map, selected) {
    sel.textContent = '';
    Object.keys(map).forEach(function (k) {
      var o = el('option', map[k]); o.value = k;
      if (selected && selected.indexOf(+k) !== -1) o.selected = true;
      sel.appendChild(o);
    });
  }

  function names(ids, map) { return ids.map(function (i) { return map[i] || ('#' + i); }).join(', '); }

  function render() {
    var tb = $('shm-table').tBodies[0];
    tb.textContent = '';
    if (!shifts.length) { var tr = el('tr'), td = el('td', 'No shifts yet. Use "New shift" or the suggestions.', 'shm-empty'); td.colSpan = 10; tr.appendChild(td); tb.appendChild(tr); return; }
    shifts.forEach(function (s) {
      var tr = el('tr', null, s.is_active ? '' : 'shm-inactive');
      var c = el('td'); var chip = el('span', s.shift_code, 'shm-chip'); if (s.display_color) chip.style.borderLeftColor = s.display_color; c.appendChild(chip); tr.appendChild(c);
      tr.appendChild(el('td', s.shift_name));
      tr.appendChild(el('td', opts.types[s.shift_type] || s.shift_type));
      tr.appendChild(el('td', s.start_time));
      var e = el('td', s.end_time); if (s.crosses_midnight) e.appendChild(el('span', '+1 day', 'shm-badge')); tr.appendChild(e);
      tr.appendChild(el('td', s.break_minutes ? s.break_minutes + ' min' : '-'));
      tr.appendChild(el('td', hm(s.work_minutes) + ' (of ' + hm(s.span_minutes) + ')'));
      var scope = [];
      scope.push(s.dept_ids.length ? 'Departments: ' + names(s.dept_ids, opts.departments) : 'All departments');
      scope.push(s.category_ids.length ? 'Categories: ' + names(s.category_ids, opts.categories) : 'All categories');
      tr.appendChild(el('td', scope.join(' · '), 'shm-scope'));
      tr.appendChild(el('td', s.is_active ? 'Active' : 'Inactive'));
      var act = el('td', null, 'shm-actions');
      var b1 = el('button', 'Edit', 'btn btn-primary btn-xs shm-btn-edit'); b1.type = 'button'; b1.addEventListener('click', function () { openForm(s); }); act.appendChild(b1);
      var b2 = el('button', s.is_active ? 'Deactivate' : 'Activate', 'btn btn-xs ' + (s.is_active ? 'btn-warning' : 'btn-success')); b2.type = 'button';
      b2.addEventListener('click', function () { setActive(s, !s.is_active); }); act.appendChild(b2);
      tr.appendChild(act);
      tb.appendChild(tr);
    });
  }

  function load() {
    return request('GET', { action: 'list', status: $('shm-status').value }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      shifts = r.data.shifts; render();
    });
  }

  function clearErrors() { form.querySelectorAll('.shm-err').forEach(function (s) { s.textContent = ''; }); }
  function showErrors(errs) { Object.keys(errs || {}).forEach(function (k) { var s = form.querySelector('.shm-err[data-for="' + k + '"]'); if (s) s.textContent = errs[k]; }); }

  function preview() {
    var s = toMin($('f-start').value), e = toMin($('f-end').value), b = parseInt($('f-break').value || '0', 10), p = $('f-preview');
    if (s === null || e === null) { p.textContent = ''; return; }
    var span = (e - s + 1440) % 1440;
    if (span === 0) { p.textContent = 'Start and end are the same: not a valid shift.'; return; }
    p.textContent = 'Length ' + hm(span) + (isNaN(b) || b <= 0 ? '' : ', working time ' + (b < span ? hm(span - b) : '-')) + (e <= s ? ' · ends on the next day' : '');
  }

  function syncColor() { $('f-color').value = $('f-color-none').checked ? '' : $('f-color-pick').value.toUpperCase(); }

  function openForm(s, prefill) {
    clearErrors(); show('');
    form.hidden = false;
    $('shm-form-title').textContent = s ? 'Edit shift ' + s.shift_code : 'New shift';
    $('f-id').value = s ? s.id : '';
    $('f-row-version').value = s ? s.row_version : '';
    $('f-source-note').value = (prefill && prefill.source_note) || '';
    var v = s || prefill || {};
    $('f-code').value = v.shift_code || '';
    $('f-name').value = v.shift_name || '';
    $('f-type').value = v.shift_type || 'GENERAL';
    $('f-start').value = v.start_time || '';
    $('f-end').value = v.end_time || '';
    $('f-break').value = v.break_minutes !== undefined ? v.break_minutes : 0;
    $('f-color-none').checked = !v.display_color;
    if (v.display_color) $('f-color-pick').value = v.display_color.toLowerCase();
    syncColor();
    fillSelect($('f-depts'), opts.departments, (s && s.dept_ids) || []);
    fillSelect($('f-cats'), opts.categories, (s && s.category_ids) || []);
    preview();
    $('f-code').focus();
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    clearErrors(); syncColor();
    var fd = new FormData(form);
    fd.append('action', $('f-id').value ? 'update' : 'create');
    if (!$('f-id').value) { fd.delete('id'); fd.delete('row_version'); }
    $('f-save').disabled = true;
    request('POST', fd).then(function (r) {
      $('f-save').disabled = false;
      if (!r.ok) { showErrors(r.errors); show(r.message, 'danger'); return; }
      form.hidden = true;
      show(r.message + (r.warnings && r.warnings.length ? ' Note: ' + r.warnings.join(' ') : ''), r.warnings && r.warnings.length ? 'warning' : 'success');
      load();
    });
  });

  function setActive(s, on) {
    if (!window.confirm((on ? 'Activate' : 'Deactivate') + ' shift ' + s.shift_code + '?')) return;
    var fd = new FormData();
    fd.append('action', 'set_active'); fd.append('id', s.id); fd.append('row_version', s.row_version); fd.append('active', on ? '1' : '0'); fd.append('csrf_token', csrf());
    request('POST', fd).then(function (r) { show(r.message, r.ok ? 'success' : 'danger'); load(); });
  }

  /* the browser's own calendar date (YYYY-MM-DD in local time - IST here), not the UTC date (which is the previous day before 05:30 IST) */
  function localDate() {
    var d = new Date(), m = d.getMonth() + 1, day = d.getDate();
    return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
  }
  function dmy(ymd) { var p = /^(\d{4})-(\d\d)-(\d\d)$/.exec(ymd || ''); return p ? p[3] + '-' + p[2] + '-' + p[1] : ymd; }

  /*
   * Suggestions: only the answer to the LATEST request is shown (an older answer that arrives later is ignored), and the table is labelled
   * with the date its rows belong to - the date the server answered for. When the date field is changed, the old table is cleared at once.
   */
  var sgSeq = 0, sgShown = '';
  function sgLabel(text, stale) { var l = $('sg-shown'); l.textContent = text; l.className = 'shm-sg-shown' + (stale ? ' shm-sg-stale' : ''); }
  function sgClear(text) { var tb = $('sg-table').tBodies[0]; tb.textContent = ''; var tr = el('tr'), td = el('td', text, 'shm-empty'); td.colSpan = 7; tr.appendChild(td); tb.appendChild(tr); }

  function loadSuggestions() {
    var tb = $('sg-table').tBodies[0];
    var seq = ++sgSeq, want = $('sg-date').value;
    sgShown = '';
    sgClear('Loading…');
    sgLabel('Loading the working times for ' + (want ? dmy(want) : 'today') + '…', true);
    request('GET', { action: 'suggest', ref_date: want }).then(function (r) {
      if (seq !== sgSeq) return;                                    // a newer request was made after this one: drop the stale answer
      if (!r.ok) { sgClear('Not loaded.'); sgLabel('', false); show(r.message, 'danger'); return; }
      sgShown = r.data.ref_date;
      sgLabel('Showing the working times for ' + dmy(r.data.ref_date) + ' (' + r.data.suggestions.length + ' time pair' + (r.data.suggestions.length === 1 ? '' : 's') + ')', false);
      tb.textContent = '';
      if (!r.data.suggestions.length) { var tr = el('tr'), td = el('td', 'No working times cover ' + dmy(r.data.ref_date) + '.', 'shm-empty'); td.colSpan = 7; tr.appendChild(td); tb.appendChild(tr); return; }
      r.data.suggestions.forEach(function (g) {
        var tr = el('tr', null, g.valid ? '' : 'shm-inactive');
        tr.appendChild(el('td', g.start_time));
        var e = el('td', g.end_time); if (g.crosses_midnight) e.appendChild(el('span', '+1 day', 'shm-badge')); tr.appendChild(e);
        tr.appendChild(el('td', g.valid ? hm(g.span_minutes) : '-'));
        tr.appendChild(el('td', g.staff));
        tr.appendChild(el('td', opts.types[g.suggested_type] || g.suggested_type));
        var notes = g.warnings.slice(); if (g.exists_as.length) notes.push('Already a shift: ' + g.exists_as.join(', '));
        tr.appendChild(el('td', notes.join(' ')));
        var a = el('td');
        if (g.valid && !g.exists_as.length) {
          var b = el('button', 'Use', 'btn btn-success btn-xs shm-btn-use'); b.type = 'button';
          b.addEventListener('click', function () {
            openForm(null, { shift_type: g.suggested_type, start_time: g.start_time, end_time: g.end_time, break_minutes: 0,
              source_note: 'suggested from current working times (' + g.staff + ' employees, ' + r.data.ref_date + ')' });
          });
          a.appendChild(b);
        }
        tr.appendChild(a);
        tb.appendChild(tr);
      });
    });
  }

  ['f-start', 'f-end', 'f-break'].forEach(function (id) { $(id).addEventListener('input', preview); });
  $('f-color-pick').addEventListener('input', function () { $('f-color-none').checked = false; syncColor(); });
  $('f-color-none').addEventListener('change', syncColor);
  $('f-cancel').addEventListener('click', function () { form.hidden = true; clearErrors(); });
  $('shm-new').addEventListener('click', function () { openForm(null); });
  $('shm-status').addEventListener('change', load);
  $('shm-suggest-open').addEventListener('click', function () { $('shm-suggest').hidden = false; if (!$('sg-date').value) $('sg-date').value = localDate(); loadSuggestions(); });
  $('sg-load').addEventListener('click', loadSuggestions);
  $('sg-date').addEventListener('change', function () {
    if (sgShown !== '' && $('sg-date').value !== sgShown) { ++sgSeq; sgShown = ''; sgClear('Click "Show" to load the working times for ' + (dmy($('sg-date').value) || 'the selected date') + '.'); sgLabel('Date changed - nothing shown yet.', true); }
  });
  $('sg-close').addEventListener('click', function () { $('shm-suggest').hidden = true; });

  request('GET', { action: 'options' }).then(function (r) {
    if (!r.ok) { show(r.message, 'danger'); return; }
    opts = r.data;
    fillSelect($('f-type'), opts.types, []);
    load();
  });
})();
