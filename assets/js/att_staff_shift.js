/*
 * Staff Shift page (att_staff_shift.php). Talks only to att_staff_shift_more.php: departments / staff / calendar / grid (GET) and plan / save
 * (POST, CSRF). Every rule is the server's: this script shows what the server allows, collects the user's changes, shows the server's plan of
 * them and saves that plan only after the user confirms it. Every value is written with textContent.
 */
(function () {
  'use strict';
  var API = 'att_staff_shift_more.php';
  var WD = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  var MN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var REASON = {
    not_employed: 'Not employed on this date', period_unsafe: 'Payroll period cannot be determined safely. Please contact the administrator.',
    period_locked: 'Payroll period locked (Attendance Lock)', period_closed: 'Payroll period closed (Payroll Close)',
    period_unverified: 'Lock status cannot be verified', period_unresolved: 'Payroll period cannot be determined',
    allocation: 'Set in the Shift Allocation of the department', not_found: 'Employee not active'
  };
  var WARN = { past: 'date before today', holiday: 'holiday', not_eligible: 'outside the shift\'s departments / categories' };
  var $ = function (id) { return document.getElementById(id); };
  var root = $('sst'), msg = $('sst-msg');
  var TODAY = root.getAttribute('data-today');

  var depts = [], shifts = {};
  var view = { list: [], sel: {}, pk: 0, month: TODAY.slice(0, 7), seq: 0 };
  var ind = { list: [], sel: {} };
  var grid = { data: null, pending: {}, seq: 0 };
  var plan = null, planParams = null, planFrom = '', busy = 0;

  /* ---------------------------------------------------------------- helpers */
  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function clear(n) { while (n.firstChild) n.removeChild(n.firstChild); }
  function csrf() { var i = $('sst-form').querySelector('input[name="csrf_token"]'); return i ? i.value : ''; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function parts(s) { var p = /^(\d{4})-(\d\d)-(\d\d)/.exec(s || ''); return p ? [+p[1], +p[2], +p[3]] : null; }
  function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function toDate(s) { var p = parts(s); return new Date(p[0], p[1] - 1, p[2]); }
  function addDays(s, n) { var d = toDate(s); d.setDate(d.getDate() + n); return ymd(d); }
  function wday(s) { return toDate(s).getDay(); }
  function dmy(s) { var p = parts(s); return p ? pad(p[2]) + '-' + pad(p[1]) + '-' + p[0] : (s || ''); }
  function dm(s) { var p = parts(s); return p ? MN[p[1] - 1] + ' ' + pad(p[2]) : (s || ''); }
  function monthAdd(m, n) { var y = +m.slice(0, 4), mo = +m.slice(5, 7) - 1 + n; y += Math.floor(mo / 12); mo = ((mo % 12) + 12) % 12; return y + '-' + pad(mo + 1); }
  function monthLabel(m) { return MONTHS[+m.slice(5, 7) - 1] + ' ' + m.slice(0, 4); }
  function color(c) { return /^#[0-9a-fA-F]{6}$/.test(c || '') ? c : '#1f5f99'; }
  function shiftTime(s) { return s.start_time + '-' + s.end_time + (+s.crosses_midnight ? ' (+1)' : ''); }
  function mergeShifts(m) { if (m) Object.keys(m).forEach(function (k) { shifts[k] = m[k]; }); }
  function valueText(kind, sid) {
    if (kind === 'SHIFT') { var s = shifts[sid]; return s ? s.shift_code + ' (' + shiftTime(s) + ')' : 'Shift #' + sid; }
    return kind === 'WEEKLY_OFF' ? 'Week off' : kind === 'CLEARED' ? 'No assignment' : '';
  }
  function code(v) { return v === 'OFF' ? 'WEEKLY_OFF' : v === 'CLEAR' ? 'CLEARED' : 'SHIFT'; }
  function show(text, kind) {
    msg.hidden = !text; msg.className = 'alert alert-' + (kind || 'info'); msg.textContent = text || '';
    if (text) msg.scrollIntoView({ block: 'nearest' });
  }
  function loading(on) { busy += on ? 1 : -1; if (busy < 0) busy = 0; $('sst-loading').hidden = busy === 0; }
  function request(method, params) {
    var url = API, init = { method: method, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
    if (method === 'GET') url += '?' + new URLSearchParams(params).toString();
    else { var fd = new FormData(); fd.append('csrf_token', csrf()); Object.keys(params).forEach(function (k) { var v = params[k]; if (Array.isArray(v)) v.forEach(function (x) { fd.append(k + '[]', x); }); else fd.append(k, v); }); init.body = fd; }
    loading(true);
    return fetch(url, init).then(function (r) {
      return r.json().catch(function () { return { ok: false, code: 'error', message: 'Unexpected answer from the server (' + r.status + '). Nothing was saved.' }; });
    }, function () { return { ok: false, code: 'network', message: 'The server could not be reached. Nothing was saved.' }; })
      .then(function (r) { loading(false); return r; });
  }
  function fieldErrors(errors) {
    Array.prototype.forEach.call(root.querySelectorAll('.shm-err'), function (s) { s.textContent = errors && errors[s.getAttribute('data-for')] ? errors[s.getAttribute('data-for')] : ''; });
  }
  function shiftOptions(sel, extra, current) {
    clear(sel);
    extra.forEach(function (x) { var o = el('option', x[1]); o.value = x[0]; sel.appendChild(o); });
    Object.keys(shifts).map(function (k) { return shifts[k]; }).filter(function (s) { return +s.is_active === 1 || String(s.id) === String(current); })
      .sort(function (a, b) { return a.start_time < b.start_time ? -1 : a.start_time > b.start_time ? 1 : a.shift_code < b.shift_code ? -1 : 1; })
      .forEach(function (s) { var o = el('option', s.shift_code + (+s.is_active ? '' : ' (inactive)')); o.value = String(s.id); o.title = s.shift_name + ', ' + shiftTime(s); sel.appendChild(o); });
  }

  /* ---------------------------------------------------------------- tabs */
  function tab(which) {
    var edit = which === 'edit';
    $('t-view').setAttribute('aria-selected', edit ? 'false' : 'true');
    $('t-edit').setAttribute('aria-selected', edit ? 'true' : 'false');
    $('p-view').hidden = edit; $('p-edit').hidden = !edit;
    try { history.replaceState(null, '', edit ? '#edit' : '#staff'); } catch (e) { /* ignore */ }
  }
  $('t-view').addEventListener('click', function () { tab('view'); });
  $('t-edit').addEventListener('click', function () { tab('edit'); });

  /* ---------------------------------------------------------------- departments and staff lists */
  function fillDepts() {
    ['v-dept', 'i-dept', 'd-dept'].forEach(function (id) {
      var s = $(id); depts.forEach(function (d) { var o = el('option', d.name); o.value = String(d.id); s.appendChild(o); });
    });
  }
  function loadStaff(dept, month) {
    if (!dept) return Promise.resolve([]);
    return request('GET', { action: 'staff', dept_id: dept, month: month }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return []; }
      return r.data.staff;
    });
  }
  /* a staff list with check boxes; onPick(pk) when a row (not its box) is clicked */
  function renderList(ul, list, sel, q, onPick, current, countEl) {
    clear(ul);
    q = (q || '').toLowerCase();
    var shown = list.filter(function (s) { return !q || s.staff_code.toLowerCase().indexOf(q) >= 0 || s.staff_name.toLowerCase().indexOf(q) >= 0; });
    if (!list.length) { ul.appendChild(el('li', 'No staff in this department.', 'sst-empty')); }
    else if (!shown.length) { ul.appendChild(el('li', 'No staff match the search.', 'sst-empty')); }
    shown.forEach(function (s) {
      var li = el('li'); li.setAttribute('data-pk', s.staff_pk);
      if (current && +current === s.staff_pk) li.className = 'sst-on';
      var cb = el('input'); cb.type = 'checkbox'; cb.checked = !!sel[s.staff_pk]; cb.setAttribute('aria-label', 'Select ' + s.staff_name);
      cb.addEventListener('change', function () { if (cb.checked) sel[s.staff_pk] = s; else delete sel[s.staff_pk]; updateCount(countEl, sel); });
      var box = el('div');
      box.appendChild(el('span', s.staff_name, 'sst-nm'));
      box.appendChild(el('span', s.staff_code + (s.designation ? ' · ' + s.designation : ''), 'sst-sub'));
      li.appendChild(cb); li.appendChild(box);
      li.addEventListener('click', function (ev) { if (ev.target === cb) return; if (onPick) onPick(s.staff_pk); else { cb.checked = !cb.checked; cb.dispatchEvent(new Event('change')); } });
      ul.appendChild(li);
    });
    updateCount(countEl, sel);
    return shown;
  }
  function updateCount(countEl, sel) {
    var n = Object.keys(sel).length;
    if (countEl) countEl.textContent = n ? n + ' selected' : '';
    if (countEl === $('v-count')) $('v-to-edit').disabled = n === 0;
  }
  function selectAll(box, ul, list, sel, countEl) {
    Array.prototype.forEach.call(ul.querySelectorAll('li[data-pk]'), function (li) {
      var pk = +li.getAttribute('data-pk'), s = list.filter(function (x) { return x.staff_pk === pk; })[0];
      var cb = li.querySelector('input'); cb.checked = box.checked;
      if (box.checked && s) sel[pk] = s; else delete sel[pk];
    });
    updateCount(countEl, sel);
  }

  /* ---------------------------------------------------------------- A. Staff Shift */
  function viewList() { renderList($('v-list'), view.list, view.sel, $('v-q').value, pickStaff, view.pk, $('v-count')); }
  $('v-dept').addEventListener('change', function () {
    view.sel = {}; view.pk = 0; $('v-all').checked = false; resetCalendar();
    loadStaff($('v-dept').value, view.month).then(function (l) { view.list = l; viewList(); });
  });
  $('v-q').addEventListener('input', viewList);
  $('v-all').addEventListener('change', function () { selectAll($('v-all'), $('v-list'), view.list, view.sel, $('v-count')); });
  function pickStaff(pk) { view.pk = pk; viewList(); loadCalendar(); }
  $('v-prev').addEventListener('click', function () { view.month = monthAdd(view.month, -1); loadCalendar(); });
  $('v-next').addEventListener('click', function () { view.month = monthAdd(view.month, 1); loadCalendar(); });
  $('v-to-edit').addEventListener('click', function () {
    ind.sel = {}; Object.keys(view.sel).forEach(function (k) { ind.sel[k] = view.sel[k]; });
    ind.list = view.list.slice(); $('i-dept').value = $('v-dept').value; $('i-q').value = '';
    setMode('ind'); indList(); tab('edit');
  });
  function resetCalendar() {
    var who = $('v-who'); clear(who); who.appendChild(el('span', 'Select a staff member to see the shift calendar.', 'sst-muted'));
    clear($('v-days')); clear($('v-counts')); $('v-month').textContent = ''; $('v-prev').disabled = $('v-next').disabled = true;
  }
  function loadCalendar() {
    if (!view.pk) return;
    var seq = ++view.seq;
    $('v-month').textContent = monthLabel(view.month);
    request('GET', { action: 'calendar', staff_pk: view.pk, month: view.month }).then(function (r) {
      if (seq !== view.seq) return;
      if (!r.ok) { show(r.message, 'danger'); return; }
      show('');
      mergeShifts(r.data.shifts);
      renderCalendar(r.data);
    });
  }
  function renderCalendar(d) {
    var who = $('v-who'); clear(who);
    who.appendChild(el('div', d.staff.staff_name + ' (' + d.staff.staff_code + ')', 'sst-nm'));
    who.appendChild(el('div', [d.staff.departments.join(', '), d.staff.policy, d.staff.rotational ? 'Rotational' : 'Regular'].filter(Boolean).join(' · '), 'sst-sub'));
    $('v-prev').disabled = $('v-next').disabled = false;
    var c = d.counts, cs = $('v-counts'); clear(cs);
    [['Shifts', c.SHIFT], ['Week offs', c.WEEKLY_OFF], ['Holidays', c.HOLIDAY], ['Unassigned', c.UNASSIGNED]].forEach(function (x) { var s = el('span', x[0] + ': '); s.appendChild(el('b', x[1])); cs.appendChild(s); });
    var g = $('v-days'); clear(g);
    var first = d.cells.length ? (wday(d.cells[0].date) + 6) % 7 : 0;
    for (var i = 0; i < first; i++) g.appendChild(el('div', null, 'sst-day sst-blank'));
    d.cells.forEach(function (cell) {
      var box = el('div', null, 'sst-day'), cls = { WEEKLY_OFF: 'sst-d-off', HOLIDAY: 'sst-d-hol', UNASSIGNED: 'sst-d-none', NOT_EMPLOYED: 'sst-d-na' }[cell.status];
      if (cls) box.className += ' ' + cls;
      if (cell.source === 'ALLOCATION') box.className += ' sst-d-alloc';
      if (cell.date === TODAY) box.className += ' sst-today';
      var head = el('div', null, 'sst-dn'); head.appendChild(el('span', +cell.date.slice(8)));
      if (!cell.editable) { var lk = el('span', '🔒', 'sst-lock'); lk.title = cell.reasons.map(function (x) { return REASON[x] || x; }).join('; '); lk.setAttribute('aria-label', 'Cannot be changed: ' + lk.title); head.appendChild(lk); }
      box.appendChild(head);
      if (cell.status === 'SHIFT') {
        var s = shifts[cell.shift_id] || null, cd = el('div', s ? s.shift_code : 'Shift #' + cell.shift_id, 'sst-code');
        cd.style.borderLeftColor = color(s && s.display_color);
        if (s) cd.title = s.shift_name;
        box.appendChild(cd);
        if (s) box.appendChild(el('div', shiftTime(s), 'sst-time'));
      } else if (cell.status === 'WEEKLY_OFF') box.appendChild(el('div', 'Week off', 'sst-code'));
      else if (cell.status === 'HOLIDAY') box.appendChild(el('div', 'Holiday', 'sst-code'));
      else if (cell.status === 'UNASSIGNED') box.appendChild(el('div', 'Unassigned', 'sst-tag'));
      else box.appendChild(el('div', 'Not employed', 'sst-tag'));
      if (cell.source === 'ALLOCATION') box.appendChild(el('div', 'Shift Allocation', 'sst-tag'));
      if (cell.holiday && (+cell.holiday.is_holiday || cell.holiday.state === 'AMBIGUOUS')) { var h = el('div', cell.holiday.label, 'sst-tag'); h.title = cell.holiday.label; box.appendChild(h); }
      if (cell.regular && cell.regular.length) box.appendChild(el('div', 'Att. Time ' + cell.regular.join(', '), 'sst-reg'));
      if (cell.value && cell.value.note) box.title = 'Reason: ' + cell.value.note;
      g.appendChild(box);
    });
  }

  /* ---------------------------------------------------------------- B. Shift Edit: mode */
  function setMode(m) {
    Array.prototype.forEach.call(document.querySelectorAll('input[name="e-mode"]'), function (r) { r.checked = r.value === m; });
    $('e-ind').hidden = m !== 'ind'; $('e-dept').hidden = m !== 'dept';
    closePreview();
  }
  Array.prototype.forEach.call(document.querySelectorAll('input[name="e-mode"]'), function (r) {
    r.addEventListener('change', function () {
      if (r.value === 'ind' && Object.keys(grid.pending).length && !window.confirm('The department grid has unsaved changes. Leave them unsaved?')) { setMode('dept'); return; }
      setMode(r.value);
    });
  });

  /* ---------------------------------------------------------------- B1. by individual */
  function indList() { renderList($('i-list'), ind.list, ind.sel, $('i-q').value, null, 0, $('i-count')); }
  $('i-dept').addEventListener('change', function () {
    $('i-all').checked = false;
    loadStaff($('i-dept').value, TODAY.slice(0, 7)).then(function (l) { ind.list = l; indList(); });
  });
  $('i-q').addEventListener('input', indList);
  $('i-all').addEventListener('change', function () { selectAll($('i-all'), $('i-list'), ind.list, ind.sel, $('i-count')); });
  function indParams() {
    var wds = Array.prototype.filter.call(document.querySelectorAll('.i-wd'), function (c) { return c.checked; }).map(function (c) { return c.value; });
    return { mode: 'range', staff_ids: Object.keys(ind.sel), from_date: $('i-from').value, to_date: $('i-to').value, weekdays: wds.length === 7 ? [] : wds,
      value: $('i-value').value, replace: $('i-replace').checked ? '1' : '0' };
  }
  $('i-preview').addEventListener('click', function () {
    var p = indParams(), err = {};
    if (!p.staff_ids.length) err.staff_ids = 'Select at least one employee.';
    if (!p.from_date) err.from_date = 'Enter the start date.';
    if (!p.to_date) err.to_date = 'Enter the end date.';
    else if (p.from_date && p.to_date < p.from_date) err.to_date = 'The end date must not be before the start date.';
    if (!p.value) err.value = 'Choose a shift.';
    var anyWd = Array.prototype.some.call(document.querySelectorAll('.i-wd'), function (c) { return c.checked; });
    if (!anyWd) err.weekdays = 'Choose at least one weekday.';
    fieldErrors(err);
    if (Object.keys(err).length) { show('Please correct the marked fields.', 'warning'); return; }
    makePlan(p, 'ind');
  });

  /* ---------------------------------------------------------------- B2. by department (monthly grid) */
  function dRef() { return $('d-year').value + '-' + $('d-month').value; }
  function cellKey(pk, d) { return pk + '|' + d; }
  function origValue(c) { return c.value ? (c.value.kind === 'SHIFT' ? String(c.value.shift_id) : 'OFF') : ''; }
  function pendingCount() { return Object.keys(grid.pending).length; }
  function updatePending() {
    var n = pendingCount();
    $('d-pending').textContent = n ? n + ' unsaved change(s)' : '';
    $('d-save').disabled = n === 0;
  }
  function loadGrid(keepMsg) {
    var dept = $('d-dept').value;
    $('d-process').disabled = !dept;
    if (!dept) { grid.data = null; renderGrid(); return; }
    var seq = ++grid.seq;
    request('GET', { action: 'grid', dept_id: dept, payroll_month: dRef(), q: $('d-q').value }).then(function (r) {
      if (seq !== grid.seq) return;
      if (!r.ok) { show(r.message, 'danger'); grid.data = null; renderGrid(); return; }
      if (keepMsg !== true) show('');
      mergeShifts(r.data.shifts); grid.data = r.data; grid.pending = {}; renderGrid();
    });
  }
  function guardPending(fn) {
    return function () {
      if (pendingCount() && !window.confirm('The grid has unsaved changes. Discard them?')) { restoreFilters(); return; }
      fn();
    };
  }
  var lastFilters = {};
  function rememberFilters() { lastFilters = { dept: $('d-dept').value, m: $('d-month').value, y: $('d-year').value }; }
  function restoreFilters() { $('d-dept').value = lastFilters.dept || ''; $('d-month').value = lastFilters.m; $('d-year').value = lastFilters.y; }
  ['d-dept', 'd-month', 'd-year'].forEach(function (id) { $(id).addEventListener('change', guardPending(function () { rememberFilters(); loadGrid(); })); });
  var qTimer = null;
  $('d-q').addEventListener('input', function () { clearTimeout(qTimer); qTimer = setTimeout(guardPending(loadGrid), 400); });

  function renderGrid() {
    var wrap = $('d-wrap'); clear(wrap);
    var d = grid.data;
    $('d-bar').hidden = $('d-foot').hidden = !d;
    updatePending();
    if (!d) { wrap.appendChild(el('p', 'Choose a department and a month.', 'sst-empty')); return; }
    $('d-title').textContent = d.department.name + ' - ' + d.month_label + ' (' + dmy(d.from) + ' to ' + dmy(d.to) + ') · ' + d.rows.length + ' employee(s)';
    var fillWith = $('d-apply').value;
    shiftOptions($('d-apply'), [['OFF', 'Week off'], ['CLEAR', 'Remove assignment']], null);
    if (fillWith && $('d-apply').querySelector('option[value="' + fillWith + '"]')) $('d-apply').value = fillWith;
    if (!d.rows.length) { wrap.appendChild(el('p', 'No staff in this department for this month.', 'sst-empty')); return; }
    var t = el('table', null, 'sst-grid'), th = el('thead'), hr = el('tr');
    var h0 = el('th', 'Employee', 'sst-emp'); hr.appendChild(h0);
    d.dates.forEach(function (dt) {
      var h = el('th'); if (wday(dt) === 0 || wday(dt) === 6) h.className = 'sst-wkend';
      h.appendChild(document.createTextNode(dm(dt) + ' ' + WD[wday(dt)] + ' '));
      var b = el('button', '✓', 'sst-tick'); b.type = 'button'; b.title = 'Fill this date for every employee'; b.setAttribute('aria-label', 'Fill ' + dmy(dt) + ' for every employee');
      b.addEventListener('click', function () { fill(function (pk, date) { return date === dt; }); });
      h.appendChild(b); hr.appendChild(h);
    });
    th.appendChild(hr); t.appendChild(th);
    var tb = el('tbody');
    d.rows.forEach(function (row) {
      var tr = el('tr'), ec = el('th', null, 'sst-emp'); ec.setAttribute('scope', 'row');
      var b = el('button', '✓', 'sst-tick'); b.type = 'button'; b.title = 'Fill every date of this employee'; b.setAttribute('aria-label', 'Fill every date of ' + row.staff_name);
      b.addEventListener('click', function () { fill(function (pk) { return pk === row.staff_pk; }); });
      ec.appendChild(document.createTextNode(row.staff_name + ' ')); ec.appendChild(b);
      ec.appendChild(el('small', row.staff_code + (row.designation ? ' · ' + row.designation : '')));
      tr.appendChild(ec);
      row.cells.forEach(function (c) { tr.appendChild(gridCell(row, c)); });
      tb.appendChild(tr);
    });
    t.appendChild(tb); wrap.appendChild(t);
  }
  function gridCell(row, c) {
    var td = el('td'), key = cellKey(row.staff_pk, c.date);
    td.setAttribute('data-key', key);
    if (c.holiday) { td.className = 'sst-c-hol'; td.title = c.holiday; }
    if (!+c.editable) {
      td.className += ' sst-c-ro' + (c.source === 'ALLOCATION' ? ' sst-c-alloc' : '');
      var txt = c.status === 'SHIFT' ? (shifts[c.shift_id] ? shifts[c.shift_id].shift_code : 'Shift') : c.status === 'WEEKLY_OFF' ? 'WEEKOFF' : c.status === 'NOT_EMPLOYED' ? '-' : c.status === 'HOLIDAY' ? 'Holiday' : '';
      td.textContent = txt || ' ';
      td.title = (c.holiday ? c.holiday + '. ' : '') + c.reasons.map(function (x) { return REASON[x] || x; }).join('; ');
      return td;
    }
    var sel = el('select'), orig = origValue(c);
    sel.setAttribute('aria-label', row.staff_name + ', ' + dmy(c.date));
    shiftOptions(sel, [['', '-'], ['OFF', 'WEEKOFF']], c.value && c.value.kind === 'SHIFT' ? c.value.shift_id : null);
    var cur = grid.pending[key] !== undefined ? (grid.pending[key] === 'CLEAR' ? '' : grid.pending[key]) : orig;
    sel.value = cur;
    if (!c.value && c.regular && c.regular.length) sel.title = 'Att. Time ' + c.regular.join(', ');
    var paint = function () {
      td.classList.toggle('sst-c-dirty', grid.pending[key] !== undefined);
      td.classList.toggle('sst-c-off', sel.value === 'OFF');
    };
    sel.addEventListener('change', function () { setCell(c, row.staff_pk, sel.value); paint(); updatePending(); });
    paint();
    td.appendChild(sel);
    return td;
  }
  function setCell(c, pk, v) {
    var key = cellKey(pk, c.date), orig = origValue(c);
    if (v === orig) delete grid.pending[key];
    else grid.pending[key] = v === '' ? 'CLEAR' : v;
  }
  /* fill every editable cell matching test(pk, date) with the "Fill with" value */
  function fill(test, onlyEmpty) {
    if (!grid.data) return;
    var v = $('d-apply').value, n = 0;
    grid.data.rows.forEach(function (row) {
      row.cells.forEach(function (c) {
        if (!+c.editable || !test(row.staff_pk, c.date)) return;
        if (onlyEmpty && (c.value || grid.pending[cellKey(row.staff_pk, c.date)] !== undefined)) return;
        setCell(c, row.staff_pk, v === 'CLEAR' ? '' : v); n++;
      });
    });
    renderGrid();
    show(n ? n + ' date(s) filled in the grid. Nothing is saved until you press Save.' : 'No date could be filled (dates that cannot be changed are skipped).', n ? 'info' : 'warning');
  }

  /* Process: Off Day as week off, and (ticked) the previous month's shift of the same weekday - only empty, changeable dates */
  $('d-process').addEventListener('click', function () {
    if (!grid.data) return;
    var off = $('d-off').value, prev = $('d-prev').checked;
    if (off === '' && !prev) { show('Choose an Off Day or tick Previous Month Shift, then press Process.', 'warning'); return; }
    var go = function (prevMap, prevFrom) {
      var n = 0, d = grid.data;
      d.rows.forEach(function (row) {
        row.cells.forEach(function (c) {
          var key = cellKey(row.staff_pk, c.date);
          if (!+c.editable || c.value || grid.pending[key] !== undefined) return;
          var v = '';
          if (off !== '' && wday(c.date) === +off) v = 'OFF';
          else if (prevMap) {
            var pd = addDays(c.date, -28); if (pd >= d.from) pd = addDays(c.date, -35);
            if (pd < prevFrom) pd = addDays(pd, 7);
            var pv = prevMap[cellKey(row.staff_pk, pd)];
            if (pv) v = pv;
          }
          if (v) { setCell(c, row.staff_pk, v); n++; }
        });
      });
      renderGrid();
      show(n ? 'Process filled ' + n + ' empty date(s). Check them and press Save.' : 'Process found nothing to fill (only empty dates that can be changed are filled).', n ? 'info' : 'warning');
    };
    if (!prev) { go(null, ''); return; }
    var pm = monthAdd(dRef(), -1);
    request('GET', { action: 'grid', dept_id: $('d-dept').value, payroll_month: pm, q: $('d-q').value }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      mergeShifts(r.data.shifts);
      var map = {};
      r.data.rows.forEach(function (row) {
        row.cells.forEach(function (c) {
          var v = c.status === 'SHIFT' && shifts[c.shift_id] && +shifts[c.shift_id].is_active ? String(c.shift_id) : c.status === 'WEEKLY_OFF' ? 'OFF' : '';
          if (v) map[cellKey(row.staff_pk, c.date)] = v;
        });
      });
      go(map, r.data.from);
    });
  });
  $('d-cancel').addEventListener('click', function () {
    if (!pendingCount()) return;
    if (!window.confirm('Discard all unsaved changes in the grid?')) return;
    grid.pending = {}; closePreview(); renderGrid(); show('Changes discarded.', 'info');
  });
  $('d-close').addEventListener('click', function () {
    if (pendingCount() && !window.confirm('The grid has unsaved changes. Close without saving?')) return;
    grid.pending = {}; closePreview(); renderGrid(); tab('view');
  });
  $('d-save').addEventListener('click', function () {
    var cells = Object.keys(grid.pending).map(function (k) { var p = k.split('|'); return { staff_pk: +p[0], date: p[1], value: grid.pending[k] }; })
      .sort(function (a, b) { return a.staff_pk - b.staff_pk || (a.date < b.date ? -1 : a.date > b.date ? 1 : 0); });
    if (!cells.length) return;
    makePlan({ mode: 'cells', cells: JSON.stringify(cells) }, 'dept');
  });

  /* ---------------------------------------------------------------- B3. plan (preview), confirmation, save */
  function makePlan(params, from) {
    fieldErrors(null);
    request('POST', Object.assign({ action: 'plan' }, params)).then(function (r) {
      if (!r.ok) { fieldErrors(r.errors); show(r.message, 'danger'); return; }
      show('');
      plan = r.data; planParams = params; planFrom = from;
      mergeShifts(plan.shifts);
      renderPlan();
    });
  }
  function shownText(x) {
    if (!x.shown) return '';
    var s = x.shown.status === 'SHIFT' ? valueText('SHIFT', x.shown.shift_id) : x.shown.status === 'WEEKLY_OFF' ? 'Week off' : x.shown.status === 'HOLIDAY' ? 'Holiday (unassigned)' : x.shown.status === 'NOT_EMPLOYED' ? 'Not employed' : 'Unassigned';
    return s + (x.shown.source === 'ALLOCATION' ? ' - Shift Allocation' : '');
  }
  function renderPlan() {
    var c = plan.counts, tb = $('pv-table').querySelector('tbody'); clear(tb);
    $('pv-sum').textContent = c.change + ' date(s) will change · ' + c.same + ' already so · ' + c.kept + ' kept (existing assignment) · ' + c.skipped + ' cannot be changed';
    plan.employees.forEach(function (e) {
      e.items.forEach(function (x) {
        if (x.status === 'same' && c.change > 0) return;      // unchanged dates are only counted, so the changes stand out
        var tr = el('tr');
        tr.appendChild(el('td', e.staff_name + ' (' + e.staff_code + ')'));
        tr.appendChild(el('td', dmy(x.date) + ' ' + WD[wday(x.date)]));
        tr.appendChild(el('td', shownText(x)));
        tr.appendChild(el('td', valueText(x.after.kind, x.after.shift_id)));
        var res = el('td', null, 'sst-r-' + x.status);
        res.appendChild(document.createTextNode({ change: 'Will change', same: 'Already so', kept: 'Kept (tick "Replace existing" to change)', skipped: 'Skipped' }[x.status]));
        x.reasons.forEach(function (rz) { res.appendChild(el('span', REASON[rz] || rz, 'sst-warn')); });
        x.warnings.forEach(function (w) { res.appendChild(el('span', 'Note: ' + (WARN[w] || w), 'sst-warn')); });
        tr.appendChild(res); tb.appendChild(tr);
      });
    });
    $('pv-reason-box').hidden = !plan.needs_reason;
    $('pv-confirm').disabled = c.change === 0;
    $('e-preview').hidden = false;
    $('e-preview').scrollIntoView({ block: 'start' });
  }
  function closePreview() { plan = null; planParams = null; $('e-preview').hidden = true; $('pv-reason').value = ''; }
  $('pv-back').addEventListener('click', closePreview);
  $('pv-confirm').addEventListener('click', function () {
    if (!plan || !planParams) return;
    if (plan.needs_reason && !$('pv-reason').value.trim()) { fieldErrors({ reason: 'Enter a reason.' }); $('pv-reason').focus(); return; }
    if (!window.confirm('Save ' + plan.counts.change + ' change(s)?')) return;
    $('pv-confirm').disabled = true;
    request('POST', Object.assign({ action: 'save', token: plan.token, reason: $('pv-reason').value.trim() }, planParams)).then(function (r) {
      $('pv-confirm').disabled = false;
      if (!r.ok) {
        fieldErrors(r.errors); show(r.message, r.code === 'conflict' ? 'warning' : 'danger');
        if (r.code === 'conflict') makePlan(planParams, planFrom);       // show the current state again
        return;
      }
      var from = planFrom; closePreview(); show(r.message, 'success');
      if (from === 'dept') { grid.pending = {}; loadGrid(true); }
      if (view.pk) loadCalendar();
    });
  });

  window.addEventListener('beforeunload', function (ev) { if (pendingCount()) { ev.preventDefault(); ev.returnValue = ''; } });

  /* ---------------------------------------------------------------- start */
  (function init() {
    var m = root.getAttribute('data-month') || TODAY.slice(0, 7);
    $('d-month').value = m.slice(5, 7); $('d-year').value = m.slice(0, 4); rememberFilters();
    $('i-from').value = TODAY; $('i-to').value = TODAY;
    tab(location.hash === '#edit' ? 'edit' : 'view');
    request('GET', { action: 'departments' }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      depts = r.data.departments; fillDepts();
      if (!depts.length) show('No department is available to your account.', 'warning');
    });
    request('GET', { action: 'shifts' }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      mergeShifts(r.data.shifts);
      shiftOptions($('i-value'), [['', 'Choose a shift'], ['OFF', 'Week off'], ['CLEAR', 'Remove assignment']], null);
      if (!Object.keys(r.data.shifts).length) show('No active shift exists yet. Create shifts in the Shift Master first.', 'warning');
    });
  })();
})();
