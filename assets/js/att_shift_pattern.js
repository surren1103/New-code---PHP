/*
 * Rotation Patterns page (att_shift_pattern.php). Talks only to att_shift_pattern_more.php; every value is written with textContent (never as HTML).
 */
(function () {
  'use strict';
  var API = 'att_shift_pattern_more.php';
  var WD = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
  var $ = function (id) { return document.getElementById(id); };
  var form = $('spt-form'), msg = $('spt-msg');
  var opts = { groups: [], cycles: [], types: {} };
  var patterns = [], current = null, editing = null, useSeq = 0, preSeq = 0, fieldMsg = false;

  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function csrf() { var i = form.querySelector('input[name="csrf_token"]'); return i ? i.value : ''; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function localDate() { return ymd(new Date()); }
  function thisMonday() { var d = new Date(); d.setDate(d.getDate() - ((d.getDay() + 6) % 7)); return ymd(d); }
  function dmy(s) { var p = /^(\d{4})-(\d\d)-(\d\d)/.exec(s || ''); return p ? p[3] + '-' + p[2] + '-' + p[1] : (s || ''); }
  function empty(tb, cols, text) { tb.textContent = ''; var tr = el('tr'), td = el('td', text, 'shm-empty'); td.colSpan = cols; tr.appendChild(td); tb.appendChild(tr); }
  function btn(text, cls, fn) { var b = el('button', text, 'btn btn-xs ' + cls); b.type = 'button'; b.addEventListener('click', fn); return b; }
  function weeksText(days) { var w = days / 7; return w + (w === 1 ? ' week' : ' weeks') + ' (' + days + ' days)'; }
  function shiftText(s) { return s.shift_code + ' ' + s.start_time + '-' + s.end_time + (s.crosses_midnight ? ' +1' : ''); }
  function groupById(id) { for (var i = 0; i < opts.groups.length; i++) if (opts.groups[i].id === +id) return opts.groups[i]; return null; }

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
  function post(fields) { var fd = new FormData(); Object.keys(fields).forEach(function (k) { [].concat(fields[k]).forEach(function (v) { fd.append(k, v); }); }); fd.append('csrf_token', csrf()); return request('POST', fd); }

  /* the longest run of shift days, the cycle repeating (kinds: 'S' | 'W' | '') */
  function longestRun(kinds) {
    var n = kinds.length, best = 0, run = 0, i;
    if (!n) return 0;
    if (kinds.indexOf('W') < 0) return n;
    for (i = 0; i < 2 * n; i++) { if (kinds[i % n] === 'S') { run++; if (run > best) best = run; } else run = 0; }
    return Math.min(best, n);
  }

  /* ---------------------------------------------------------------- list */
  function render() {
    var tb = $('spt-table').tBodies[0];
    if (!patterns.length) { empty(tb, 9, 'No rotation patterns yet. Use "New pattern".'); return; }
    tb.textContent = '';
    patterns.forEach(function (p) {
      var tr = el('tr', null, p.is_active ? '' : 'shm-inactive');
      var c = el('td'); c.appendChild(el('span', p.pattern_code, 'shm-chip')); tr.appendChild(c);
      tr.appendChild(el('td', p.pattern_name));
      var g = el('td', p.group_code + ' - ' + p.group_name); if (!p.group_active) g.appendChild(el('span', 'group inactive', 'sgp-flag')); tr.appendChild(g);
      tr.appendChild(el('td', weeksText(p.cycle_days)));
      var d = el('td', p.shift_days + ' / ' + p.weekly_offs); if (p.inactive_days) d.appendChild(el('span', p.inactive_days + ' inactive shift day(s)', 'sgp-flag')); tr.appendChild(d);
      tr.appendChild(el('td', String(p.usage.current)));
      tr.appendChild(el('td', String(p.usage.future)));
      tr.appendChild(el('td', p.is_active ? 'Active' : 'Inactive'));
      var a = el('td', null, 'shm-actions');
      a.appendChild(btn('Open', 'sgp-btn-open', function () { openDetail(p.id); }));
      a.appendChild(btn('Edit', 'btn-primary shm-btn-edit', function () { editPattern(p.id); }));
      a.appendChild(btn(p.is_active ? 'Deactivate' : 'Activate', p.is_active ? 'btn-warning' : 'btn-success shm-btn-use', function () { setActive(p, !p.is_active); }));
      var used = p.usage.current + p.usage.future + p.usage.past;
      var del = btn('Delete', 'sgp-btn-remove', function () { removePattern(p); });
      if (used) { del.disabled = true; del.title = 'Referred to by ' + used + ' staff configuration row(s): it cannot be deleted.'; }
      a.appendChild(del);
      tr.appendChild(a);
      tb.appendChild(tr);
    });
  }
  function load() {
    return request('GET', { action: 'list', status: $('spt-status').value, group_id: $('spt-group').value }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      patterns = r.data.patterns; render();
    });
  }

  /* ---------------------------------------------------------------- form: day grid */
  function dayValues() { return Array.prototype.map.call($('p-grid').querySelectorAll('select'), function (s) { return s.value; }); }
  function fillOptions(sel, group, value, withChoose) {
    sel.textContent = '';
    if (withChoose) { var c = el('option', 'Choose…'); c.value = ''; sel.appendChild(c); }
    var w = el('option', 'Weekly off'); w.value = 'W'; sel.appendChild(w);
    (group ? group.shifts : []).forEach(function (s) {
      var o = el('option', shiftText(s) + (s.is_active ? '' : ' (inactive)')); o.value = String(s.id);
      if (!s.is_active) o.disabled = true;
      sel.appendChild(o);
    });
    sel.value = value;
    if (sel.value !== value) sel.value = withChoose ? '' : 'W';
  }
  /* the cell's caption under the select shows the full code and timing of the chosen shift (the select itself may be too narrow) */
  function paintCell(sel) {
    var g = groupById($('p-group').value), s = null, cap = sel.nextElementSibling;
    if (g) g.shifts.forEach(function (x) { if (String(x.id) === sel.value) s = x; });
    sel.classList.toggle('spt-wo', sel.value === 'W');
    sel.classList.toggle('spt-none', sel.value === '');
    sel.classList.toggle('spt-off', !!(s && !s.is_active));
    sel.style.borderLeftColor = s && s.display_color ? s.display_color : '';
    if (cap) { cap.textContent = s ? shiftText(s) + (s.is_active ? '' : ' (inactive)') : ''; cap.hidden = !s; }
  }
  function buildGrid(cycle, values) {
    var tb = $('p-grid').tBodies[0], g = groupById($('p-group').value);
    tb.textContent = '';
    for (var w = 0; w < cycle / 7; w++) {
      var tr = el('tr'); tr.appendChild(el('th', 'Week ' + (w + 1), 'spt-week'));
      for (var d = 0; d < 7; d++) {
        var i = w * 7 + d, td = el('td'), sel = el('select', null, 'form-control input-sm spt-day');
        sel.setAttribute('aria-label', 'Week ' + (w + 1) + ' ' + WD[d]);
        fillOptions(sel, g, values[i] === undefined ? '' : values[i], true);
        sel.addEventListener('change', function () { paintCell(this); summary(); clearErr(['days']); });
        td.appendChild(sel); td.appendChild(el('span', null, 'spt-cap')); tr.appendChild(td);
        paintCell(sel);
      }
      tb.appendChild(tr);
    }
    fillOptions($('p-fill'), g, $('p-fill').value || 'W', false);
    summary();
  }
  function summary() {
    var v = dayValues(), sh = 0, wo = 0, none = 0, kinds = v.map(function (x) { if (x === 'W') { wo++; return 'W'; } if (x === '') { none++; return ''; } sh++; return 'S'; });
    var t = sh + ' shift day(s), ' + wo + ' weekly off(s)' + (none ? ', ' + none + ' day(s) still to choose' : '') + '.';
    var run = longestRun(kinds);
    if (!none && run > 6) t += ' Note: up to ' + run + ' consecutive working days without a weekly off.';
    $('p-summary').textContent = t;
    $('p-summary').className = 'spt-summary' + (none ? ' spt-summary-todo' : (run > 6 ? ' spt-summary-warn' : ''));
  }

  /* ---------------------------------------------------------------- form: create / edit */
  function clearErrors() { form.querySelectorAll('.shm-err').forEach(function (s) { s.textContent = ''; }); }
  /* clear the errors of fields the user has just changed; once none is left, also the "please correct" message of that save attempt */
  function clearErr(keys) {
    keys.forEach(function (k) { var s = form.querySelector('.shm-err[data-for="' + k + '"]'); if (s) s.textContent = ''; });
    if (fieldMsg && !Array.prototype.some.call(form.querySelectorAll('.shm-err'), function (s) { return s.textContent !== ''; })) { fieldMsg = false; show(''); }
  }
  function showErrors(errs) { Object.keys(errs || {}).forEach(function (k) { var s = form.querySelector('.shm-err[data-for="' + k + '"]'); if (s) s.textContent = errs[k]; }); }
  function fillGroups(selected) {
    var sel = $('p-group'); sel.textContent = '';
    var o = el('option', 'Choose a shift group'); o.value = ''; sel.appendChild(o);
    opts.groups.forEach(function (g) {
      var x = el('option', g.group_code + ' - ' + g.group_name + (g.is_active ? '' : ' (inactive)') + ' · ' + g.shifts.length + ' allowed shift(s)');
      x.value = String(g.id);
      if (!g.is_active && g.id !== selected) x.disabled = true;
      if (g.id === selected) x.selected = true;
      sel.appendChild(x);
    });
  }
  function fillCycles(selected) {
    var sel = $('p-cycle'); sel.textContent = '';
    opts.cycles.forEach(function (c) { var o = el('option', weeksText(c)); o.value = String(c); if (c === selected) o.selected = true; sel.appendChild(o); });
  }
  function openForm(p) {
    clearErrors(); show(''); fieldMsg = false;
    editing = p;
    form.hidden = false;
    $('spt-form-title').textContent = p ? 'Edit pattern ' + p.pattern_code : 'New pattern';
    $('p-id').value = p ? p.id : ''; $('p-row-version').value = p ? p.row_version : '';
    $('p-code').value = p ? p.pattern_code : ''; $('p-name').value = p ? p.pattern_name : '';
    fillGroups(p ? p.group_id : null);
    fillCycles(p ? p.cycle_days : 7);
    buildGrid(p ? p.cycle_days : 7, p ? p.days.map(function (d) { return d.day_kind === 'SHIFT' ? String(d.shift.id) : 'W'; }) : []);
    var u = p ? p.usage.current + p.usage.future : 0;
    $('p-usewarn').hidden = !u;
    $('p-usewarn').textContent = u ? 'This pattern is used by ' + u + ' current or future staff configuration(s). Changing its days changes their proposed shifts for dates not yet scheduled.' + (p.usage.current + p.usage.future + p.usage.past ? ' Its shift group cannot change.' : '') : '';
    $('p-code').focus();
    form.scrollIntoView({ block: 'nearest' });
  }
  function editPattern(id) {
    request('GET', { action: 'get', id: id }).then(function (r) { if (!r.ok) { show(r.message, 'danger'); return; } openForm(r.data.pattern); });
  }
  $('p-code').addEventListener('input', function () { clearErr(['pattern_code']); });
  $('p-name').addEventListener('input', function () { clearErr(['pattern_name']); });
  $('p-group').addEventListener('change', function () { buildGrid(+$('p-cycle').value, dayValues()); clearErr(['group_id', 'days']); });
  $('p-cycle').addEventListener('change', function () { buildGrid(+$('p-cycle').value, dayValues()); clearErr(['cycle_days', 'days']); });
  $('p-fill-btn').addEventListener('click', function () {
    var v = $('p-fill').value, sun = $('p-fill-sun').checked;
    $('p-grid').querySelectorAll('select').forEach(function (s, i) { s.value = (sun && i % 7 === 6) ? 'W' : v; paintCell(s); });
    summary(); clearErr(['days']);
  });
  $('p-copy').addEventListener('click', function () {
    var v = dayValues();
    $('p-grid').querySelectorAll('select').forEach(function (s, i) { s.value = v[i % 7]; paintCell(s); });
    summary(); clearErr(['days']);
  });
  form.addEventListener('submit', function (ev) {
    ev.preventDefault(); clearErrors(); fieldMsg = false;
    var isEdit = !!$('p-id').value;
    if (isEdit && editing && editing.usage.current + editing.usage.future
        && !window.confirm('Pattern ' + editing.pattern_code + ' is used by ' + (editing.usage.current + editing.usage.future) + ' current or future staff configuration(s). Save the changed days anyway?')) return;
    var f = { action: isEdit ? 'update' : 'create', pattern_code: $('p-code').value, pattern_name: $('p-name').value, group_id: $('p-group').value, cycle_days: $('p-cycle').value, 'days[]': dayValues() };
    if (isEdit) { f.id = $('p-id').value; f.row_version = $('p-row-version').value; }
    $('p-save').disabled = true;
    post(f).then(function (r) {
      $('p-save').disabled = false;
      if (!r.ok) { showErrors(r.errors); show(r.message, 'danger'); fieldMsg = !!(r.errors && Object.keys(r.errors).length); return; }
      form.hidden = true; editing = null; show(r.message, 'success');
      load().then(function () { if (current && r.data.pattern.id === current.id) openDetail(current.id); });
    });
  });
  function setActive(p, on) {
    if (!window.confirm((on ? 'Activate' : 'Deactivate') + ' rotation pattern ' + p.pattern_code + '?')) return;
    post({ action: 'set_active', id: p.id, row_version: p.row_version, active: on ? '1' : '0' }).then(function (r) {
      show(r.message, r.ok ? 'success' : 'danger');
      load().then(function () { if (current && current.id === p.id) openDetail(p.id); });
    });
  }
  function removePattern(p) {
    if (!window.confirm('Delete rotation pattern ' + p.pattern_code + '? Its change history is kept.')) return;
    post({ action: 'delete', id: p.id, row_version: p.row_version }).then(function (r) {
      show(r.message, r.ok ? 'success' : 'danger');
      if (r.ok && current && current.id === p.id) { $('spt-detail').hidden = true; current = null; }
      load();
    });
  }

  /* ---------------------------------------------------------------- detail */
  function tab(name) {
    document.querySelectorAll('.sgp-tab').forEach(function (t) { t.setAttribute('aria-selected', t.dataset.tab === name ? 'true' : 'false'); });
    document.querySelectorAll('.sgp-pane').forEach(function (p) { p.hidden = p.dataset.pane !== name; });
    if (name === 'usage') loadUsage();
    if (name === 'history') loadHistory();
  }
  function openDetail(id) {
    return request('GET', { action: 'get', id: id }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      var same = current && current.id === r.data.pattern.id;
      current = r.data.pattern;
      $('spt-detail').hidden = false;
      $('d-title').textContent = current.pattern_code + ' - ' + current.pattern_name + (current.is_active ? '' : ' (inactive)');
      $('d-meta').textContent = 'Shift group ' + current.group_code + ' - ' + current.group_name + (current.group_active ? '' : ' (inactive)') + ' · ' + weeksText(current.cycle_days)
        + ' · ' + current.shift_days + ' shift day(s), ' + current.weekly_offs + ' weekly off(s) · longest run of working days: ' + current.longest_run
        + (current.inactive_days ? ' · ' + current.inactive_days + ' day(s) use an inactive shift' : '');
      renderDays();
      var off = $('d-offset'); off.textContent = '';
      for (var i = 0; i <= current.max_offset; i++) { var o = el('option', String(i)); o.value = String(i); off.appendChild(o); }
      if (!same || !$('d-anchor').value) { $('d-anchor').value = thisMonday(); $('d-from').value = $('d-anchor').value; }
      if (!same) $('d-udate').value = localDate();    // another pattern: its usage is shown for today again
      empty($('d-preview').tBodies[0], 5, 'Choose the anchor Monday and week offset, then "Show".'); $('d-pshown').textContent = '';
      var sel = document.querySelector('.sgp-tab[aria-selected="true"]');
      tab(sel ? sel.dataset.tab : 'days');
      $('spt-detail').scrollIntoView({ block: 'nearest' });
    });
  }
  function dayCell(d) {
    var td = el('td', null, 'spt-cell');
    if (d.day_kind === 'SHIFT') {
      td.appendChild(el('span', d.shift.shift_code, 'shm-chip'));
      td.appendChild(el('span', ' ' + d.shift.start_time + '-' + d.shift.end_time + (d.shift.crosses_midnight ? ' +1' : ''), 'spt-time'));
      if (d.shift.display_color) td.firstChild.style.borderLeftColor = d.shift.display_color;
      if (!d.shift.is_active) td.appendChild(el('span', 'inactive', 'sgp-flag'));
    } else { td.textContent = 'Weekly off'; td.className = 'spt-cell spt-cell-wo'; }
    return td;
  }
  function renderDays() {
    var tb = $('d-days').tBodies[0]; tb.textContent = '';
    for (var w = 0; w < current.weeks; w++) {
      var tr = el('tr'); tr.appendChild(el('th', 'Week ' + (w + 1), 'spt-week'));
      for (var d = 0; d < 7; d++) tr.appendChild(dayCell(current.days[w * 7 + d] || { day_kind: '' }));
      tb.appendChild(tr);
    }
  }
  function loadPreview() {
    var seq = ++preSeq, tb = $('d-preview').tBodies[0];
    empty(tb, 5, 'Loading…'); $('d-pshown').textContent = '';
    request('GET', { action: 'preview', id: current.id, anchor: $('d-anchor').value, offset: $('d-offset').value, from: $('d-from').value || $('d-anchor').value, days: $('d-n').value }).then(function (r) {
      if (seq !== preSeq) return;
      if (!r.ok) { empty(tb, 5, 'Not shown.'); show(r.message + (r.errors ? ' ' + Object.keys(r.errors).map(function (k) { return r.errors[k]; }).join(' ') : ''), 'danger'); return; }
      $('d-pshown').textContent = r.data.pattern.pattern_code + ' anchored on ' + dmy(r.data.anchor) + ', week offset ' + r.data.offset + ': ' + r.data.days.length + ' day(s) from ' + dmy(r.data.days[0].date);
      tb.textContent = '';
      r.data.days.forEach(function (x) {
        var tr = el('tr', null, x.weekday === 1 ? 'spt-monday' : '');
        tr.appendChild(el('td', dmy(x.date))); tr.appendChild(el('td', WD[x.weekday - 1]));
        tr.appendChild(el('td', String(x.week))); tr.appendChild(el('td', String(x.day_no)));
        tr.appendChild(dayCell(x));
        tb.appendChild(tr);
      });
    });
  }
  function loadUsage() {
    var seq = ++useSeq, tb = $('d-usage').tBodies[0];
    if (!$('d-udate').value) $('d-udate').value = localDate();
    $('d-ucounts').textContent = 'Staff configurations using this pattern: ' + current.usage.current + ' today, ' + current.usage.future + ' starting later, ' + current.usage.past + ' ended.';
    empty(tb, 6, 'Loading…'); $('d-ushown').textContent = '';
    request('GET', { action: 'usage', id: current.id, date: $('d-udate').value }).then(function (r) {
      if (seq !== useSeq) return;
      if (!r.ok) { empty(tb, 6, 'Not loaded.'); show(r.message, 'danger'); return; }
      $('d-ushown').textContent = 'Employees on ' + r.data.pattern_code + ' on ' + dmy(r.data.date) + ': ' + r.data.employees.length + (r.data.future_assignments ? ' · ' + r.data.future_assignments + ' assignment(s) start later' : '');
      if (!r.data.employees.length) { empty(tb, 6, 'No employee uses this pattern on ' + dmy(r.data.date) + '.'); return; }
      tb.textContent = '';
      r.data.employees.forEach(function (m) {
        var tr = el('tr');
        tr.appendChild(el('td', m.staff_code)); tr.appendChild(el('td', m.staff_name));
        tr.appendChild(el('td', dmy(m.effective_from))); tr.appendChild(el('td', m.effective_to ? dmy(m.effective_to) : 'open'));
        tr.appendChild(el('td', dmy(m.anchor))); tr.appendChild(el('td', String(m.offset_weeks)));
        tb.appendChild(tr);
      });
    });
  }
  function loadHistory() {
    var tb = $('d-history').tBodies[0];
    empty(tb, 4, 'Loading…');
    request('GET', { action: 'history', id: current.id }).then(function (r) {
      if (!r.ok) { empty(tb, 4, 'Not loaded.'); return; }
      if (!r.data.history.length) { empty(tb, 4, 'No changes recorded.'); return; }
      tb.textContent = '';
      r.data.history.forEach(function (h) {
        var tr = el('tr');
        tr.appendChild(el('td', h.changed_dt)); tr.appendChild(el('td', h.changed_by));
        tr.appendChild(el('td', h.action.toLowerCase()));
        tr.appendChild(el('td', JSON.stringify({ before: h.before, after: h.after }), 'sgp-hist-detail'));
        tb.appendChild(tr);
      });
    });
  }

  document.querySelectorAll('.sgp-tab').forEach(function (t) { t.addEventListener('click', function () { tab(t.dataset.tab); }); });
  $('d-pload').addEventListener('click', loadPreview);
  $('d-anchor').addEventListener('change', function () { if (!$('d-from').value || $('d-from').value < $('d-anchor').value) $('d-from').value = $('d-anchor').value; });
  $('d-uload').addEventListener('click', loadUsage);
  $('d-udate').addEventListener('change', function () { ++useSeq; empty($('d-usage').tBodies[0], 6, 'Click "Show" to load the employees on ' + dmy($('d-udate').value) + '.'); $('d-ushown').textContent = ''; });
  $('d-close').addEventListener('click', function () { $('spt-detail').hidden = true; current = null; });
  $('p-cancel').addEventListener('click', function () { form.hidden = true; editing = null; clearErrors(); });
  $('spt-new').addEventListener('click', function () { openForm(null); });
  $('spt-status').addEventListener('change', load);
  $('spt-group').addEventListener('change', load);

  request('GET', { action: 'options' }).then(function (r) {
    if (!r.ok) { show(r.message, 'danger'); return; }
    opts = r.data;
    var gs = $('spt-group');
    opts.groups.forEach(function (g) { var o = el('option', g.group_code + ' - ' + g.group_name + (g.is_active ? '' : ' (inactive)')); o.value = String(g.id); gs.appendChild(o); });
    load();
  });
})();
