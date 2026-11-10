/*
 * Shift Allocation - monthly Duty Planning (att_shift_allocation.php). Talks only to att_shift_allocation_more.php: departments / shifts /
 * grid (GET) and plan / save (POST, CSRF, the changed cells only). Every rule is the server's: this script shows what the server allows (only
 * Rotational employees and dates, open payroll periods), collects the user's changes, shows the server's plan of them and saves that plan
 * only after the user confirms it. Every value is written with textContent.
 */
(function () {
  'use strict';
  var API = 'att_shift_allocation_more.php';
  var WD = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  var MN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var REASON = {
    not_rotational: 'Regular on this date (college working hours): only Rotational employees can be planned',
    not_employed: 'Not employed on this date', period_unsafe: 'Payroll period cannot be determined safely. Please contact the administrator.',
    period_locked: 'Payroll period locked (Attendance Lock)', period_closed: 'Payroll period closed (Payroll Close)',
    period_unverified: 'Lock status cannot be verified', period_unresolved: 'Payroll period cannot be determined',
    allocation: 'Earlier Shift Allocation entry (history, read only)', not_found: 'Employee not active'
  };
  var WARN = { past: 'date before today', holiday: 'holiday', not_eligible: 'outside the shift\'s departments / categories' };
  var $ = function (id) { return document.getElementById(id); };
  var root = $('sal'), msg = $('sst-msg');
  var TODAY = root.getAttribute('data-today');

  var shifts = {}, grid = { data: null, pending: {}, seq: 0 }, plan = null, planParams = null, busy = 0;

  /* ---------------------------------------------------------------- helpers */
  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function clear(n) { while (n.firstChild) n.removeChild(n.firstChild); }
  function csrf() { var i = $('sal-form').querySelector('input[name="csrf_token"]'); return i ? i.value : ''; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function parts(s) { var p = /^(\d{4})-(\d\d)-(\d\d)/.exec(s || ''); return p ? [+p[1], +p[2], +p[3]] : null; }
  function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function toDate(s) { var p = parts(s); return new Date(p[0], p[1] - 1, p[2]); }
  function addDays(s, n) { var d = toDate(s); d.setDate(d.getDate() + n); return ymd(d); }
  function wday(s) { return toDate(s).getDay(); }
  function dmy(s) { var p = parts(s); return p ? pad(p[2]) + '-' + pad(p[1]) + '-' + p[0] : (s || ''); }
  function monthAdd(m, n) { var y = +m.slice(0, 4), mo = +m.slice(5, 7) - 1 + n; y += Math.floor(mo / 12); mo = ((mo % 12) + 12) % 12; return y + '-' + pad(mo + 1); }
  function shiftTime(s) { return s.start_time + '-' + s.end_time + (+s.crosses_midnight ? ' (+1)' : ''); }
  function mergeShifts(m) { if (m) Object.keys(m).forEach(function (k) { shifts[k] = m[k]; }); }
  function valueText(kind, sid) {
    if (kind === 'SHIFT') { var s = shifts[sid]; return s ? s.shift_code + ' (' + shiftTime(s) + ')' : 'Shift #' + sid; }
    return kind === 'WEEKLY_OFF' ? 'WEEKOFF' : kind === 'CLEARED' ? 'No assignment' : '';
  }
  function show(text, kind) {
    msg.hidden = !text; msg.className = 'alert alert-' + (kind || 'info'); msg.textContent = text || '';
    if (text) msg.scrollIntoView({ block: 'nearest' });
  }
  function loading(on) { busy += on ? 1 : -1; if (busy < 0) busy = 0; $('sst-loading').hidden = busy === 0; }
  function request(method, params) {
    var url = API, init = { method: method, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
    if (method === 'GET') url += '?' + new URLSearchParams(params).toString();
    else { var fd = new FormData(); fd.append('csrf_token', csrf()); Object.keys(params).forEach(function (k) { fd.append(k, params[k]); }); init.body = fd; }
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

  /* ---------------------------------------------------------------- the two screens */
  function screen(which) {
    $('sa-select').hidden = which !== 'select';
    $('sa-sched').hidden = which !== 'sched';
    closePreview();
  }
  function dRef() { return $('d-year').value + '-' + $('d-month').value; }
  function cellKey(pk, d) { return pk + '|' + d; }
  function origValue(c) { return c.value ? (c.value.kind === 'SHIFT' ? String(c.value.shift_id) : 'OFF') : ''; }
  function pendingCount() { return Object.keys(grid.pending).length; }
  function updatePending() {
    var n = pendingCount();
    $('d-pending').textContent = n ? n + ' unsaved change(s)' : '';
    $('d-save').disabled = n === 0;
  }

  /* ---------------------------------------------------------------- 1. selection: Process, Cancel, Close */
  function loadGrid(ref) {
    return request('GET', { action: 'grid', dept_id: $('d-dept').value, payroll_month: ref, q: $('d-q').value.trim() });
  }
  $('d-process').addEventListener('click', function () {
    fieldErrors(null);
    if (!$('d-dept').value) { fieldErrors({ dept: 'Choose a department.' }); show('Choose a department, then press Process.', 'warning'); return; }
    var seq = ++grid.seq, off = $('d-off').value, prev = $('d-prev').checked;
    loadGrid(dRef()).then(function (r) {
      if (seq !== grid.seq) return;
      if (!r.ok) { show(r.message, 'danger'); return; }
      mergeShifts(r.data.shifts); grid.data = r.data; grid.pending = {};
      if (!r.data.rows.length) {
        show('No Rotational employee in ' + r.data.department.name + ' for ' + r.data.month_label + ($('d-q').value.trim() ? ' matching the search' : '') +
          '. Set an employee to Rotational in Employee Profile > Shift Configuration first.', 'warning');
        return;
      }
      screen('sched'); renderGrid();
      if (off === '' && !prev) { show('Choose a shift or WEEKOFF in the cells, then press Save.', 'info'); return; }
      if (!prev) { prefill(off, null, ''); return; }
      loadGrid(monthAdd(dRef(), -1)).then(function (p) {
        if (seq !== grid.seq) return;
        if (!p.ok) { show('Previous Month Shift: ' + p.message, 'warning'); prefill(off, null, ''); return; }
        mergeShifts(p.data.shifts);
        var map = {};
        p.data.rows.forEach(function (row) {
          row.cells.forEach(function (c) {
            var v = c.status === 'SHIFT' && shifts[c.shift_id] && +shifts[c.shift_id].is_active ? String(c.shift_id) : c.status === 'WEEKLY_OFF' ? 'OFF' : '';
            if (v) map[cellKey(row.staff_pk, c.date)] = v;
          });
        });
        prefill(off, map, p.data.from);
      });
    });
  });
  $('d-reset').addEventListener('click', function () {
    $('d-dept').value = ''; $('d-off').value = ''; $('d-q').value = ''; $('d-prev').checked = false; initMonth();
    fieldErrors(null); show('');
  });
  $('d-exit').addEventListener('click', function () { window.location.href = 'welcome.php'; });

  /* Process: Off Day as WEEKOFF, and (ticked) the previous month's shift of the same weekday - only empty, changeable dates */
  function prefill(off, prevMap, prevFrom) {
    var n = 0, d = grid.data;
    d.rows.forEach(function (row) {
      row.cells.forEach(function (c) {
        if (!+c.editable || c.value || grid.pending[cellKey(row.staff_pk, c.date)] !== undefined) return;
        var v = '';
        if (off !== '' && wday(c.date) === +off) v = 'OFF';
        else if (prevMap) {
          var pd = addDays(c.date, -28); if (pd >= d.from) pd = addDays(c.date, -35);
          if (pd < prevFrom) pd = addDays(pd, 7);
          v = prevMap[cellKey(row.staff_pk, pd)] || '';
        }
        if (v) { setCell(c, row.staff_pk, v); n++; }
      });
    });
    renderGrid();
    show(n ? 'Process filled ' + n + ' empty date(s). Check them and press Save.' : 'Process found nothing to fill (only empty dates that can be changed are filled).', n ? 'info' : 'warning');
  }

  /* ---------------------------------------------------------------- 2. schedule */
  function renderGrid() {
    var wrap = $('d-wrap'); clear(wrap);
    var d = grid.data;
    updatePending();
    if (!d) return;
    $('d-title').textContent = 'Duty Planning – ' + d.month_label;
    $('d-sub').textContent = d.department.name + ' · ' + dmy(d.from) + ' to ' + dmy(d.to) + ' · ' + d.rows.length + ' Rotational employee(s)';
    var fillWith = $('d-apply').value;
    shiftOptions($('d-apply'), [['OFF', 'WEEKOFF'], ['CLEAR', 'Remove assignment']], null);
    if (fillWith && $('d-apply').querySelector('option[value="' + fillWith + '"]')) $('d-apply').value = fillWith;
    var t = el('table', null, 'sst-grid'), th = el('thead'), hr = el('tr');
    hr.appendChild(el('th', 'Employee', 'sst-emp'));
    d.dates.forEach(function (dt) {
      var p = parts(dt), h = el('th'); if (wday(dt) === 0) h.className = 'sst-wkend';
      h.appendChild(el('span', pad(p[2]) + ' ' + MN[p[1] - 1], 'sal-dd'));
      h.appendChild(el('span', WD[wday(dt)], 'sal-wd'));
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
    if (c.holiday) { td.className = 'sst-c-hol'; td.title = c.holiday; }
    if (!+c.editable) {
      td.className += ' sst-c-ro' + (c.source === 'ALLOCATION' ? ' sst-c-alloc' : '') + (c.reasons.indexOf('not_rotational') >= 0 ? ' sal-c-reg' : '');
      var txt = c.status === 'SHIFT' ? (shifts[c.shift_id] ? shifts[c.shift_id].shift_code : 'Shift') : c.status === 'WEEKLY_OFF' ? 'WEEKOFF' : c.status === 'NOT_EMPLOYED' ? '-' : c.status === 'HOLIDAY' ? 'Holiday' : (c.reasons.indexOf('not_rotational') >= 0 ? 'Regular' : '');
      td.textContent = txt || ' ';
      td.title = (c.holiday ? c.holiday + '. ' : '') + c.reasons.map(function (x) { return REASON[x] || x; }).join('; ');
      return td;
    }
    var sel = el('select'), orig = origValue(c);
    sel.setAttribute('aria-label', row.staff_name + ', ' + dmy(c.date));
    shiftOptions(sel, [['', '-'], ['OFF', 'WEEKOFF']], c.value && c.value.kind === 'SHIFT' ? c.value.shift_id : null);
    sel.value = grid.pending[key] !== undefined ? (grid.pending[key] === 'CLEAR' ? '' : grid.pending[key]) : orig;
    if (!c.value && c.regular && c.regular.length) sel.title = 'Attendance working hours ' + c.regular.join(', ');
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
  function fill(test) {
    if (!grid.data) return;
    var v = $('d-apply').value, n = 0;
    grid.data.rows.forEach(function (row) {
      row.cells.forEach(function (c) {
        if (!+c.editable || !test(row.staff_pk, c.date)) return;
        setCell(c, row.staff_pk, v === 'CLEAR' ? '' : v); n++;
      });
    });
    renderGrid();
    show(n ? n + ' date(s) filled in the grid. Nothing is saved until you press Save.' : 'No date could be filled (dates that cannot be changed are skipped).', n ? 'info' : 'warning');
  }
  function reloadGrid(keepMsg) {
    var seq = ++grid.seq, ref = grid.data.payroll_month.slice(0, 7);
    return request('GET', { action: 'grid', dept_id: grid.data.department.id, payroll_month: ref, q: $('d-q').value.trim() }).then(function (r) {
      if (seq !== grid.seq) return;
      if (!r.ok) { show(r.message, 'danger'); return; }
      if (keepMsg !== true) show('');
      mergeShifts(r.data.shifts); grid.data = r.data; grid.pending = {}; renderGrid();
    });
  }
  $('d-cancel').addEventListener('click', function () {
    if (!pendingCount()) { show('There are no unsaved changes.', 'info'); return; }
    if (!window.confirm('Discard all unsaved changes in the schedule?')) return;
    grid.pending = {}; closePreview(); renderGrid(); show('Changes discarded. Nothing was saved.', 'info');
  });
  $('d-close').addEventListener('click', function () {
    if (pendingCount() && !window.confirm('The schedule has unsaved changes. Close without saving?')) return;
    grid.pending = {}; grid.data = null; renderGrid(); screen('select'); show('');
  });
  $('d-save').addEventListener('click', function () {
    var cells = Object.keys(grid.pending).map(function (k) { var p = k.split('|'); return { staff_pk: +p[0], date: p[1], value: grid.pending[k] }; })
      .sort(function (a, b) { return a.staff_pk - b.staff_pk || (a.date < b.date ? -1 : a.date > b.date ? 1 : 0); });
    if (!cells.length) return;
    makePlan({ mode: 'cells', cells: JSON.stringify(cells) });
  });

  /* ---------------------------------------------------------------- 3. plan (preview), confirmation, save */
  function makePlan(params) {
    fieldErrors(null);
    request('POST', Object.assign({ action: 'plan' }, params)).then(function (r) {
      if (!r.ok) { fieldErrors(r.errors); show(r.message, 'danger'); return; }
      show('');
      plan = r.data; planParams = params;
      mergeShifts(plan.shifts);
      renderPlan();
    });
  }
  function shownText(x) {
    if (!x.shown) return '';
    var s = x.shown.status === 'SHIFT' ? valueText('SHIFT', x.shown.shift_id) : x.shown.status === 'WEEKLY_OFF' ? 'WEEKOFF' : x.shown.status === 'HOLIDAY' ? 'Holiday (unassigned)' : x.shown.status === 'NOT_EMPLOYED' ? 'Not employed' : 'Unassigned';
    return s + (x.shown.source === 'ALLOCATION' ? ' - earlier allocation' : '');
  }
  function renderPlan() {
    var c = plan.counts, tb = $('pv-table').querySelector('tbody'); clear(tb);
    $('pv-sum').textContent = c.change + ' date(s) will change · ' + c.same + ' already so · ' + c.skipped + ' cannot be changed';
    plan.employees.forEach(function (e) {
      e.items.forEach(function (x) {
        if (x.status === 'same' && c.change > 0) return;      // unchanged dates are only counted, so the changes stand out
        var tr = el('tr');
        tr.appendChild(el('td', e.staff_name + ' (' + e.staff_code + ')'));
        tr.appendChild(el('td', dmy(x.date) + ' ' + WD[wday(x.date)]));
        tr.appendChild(el('td', shownText(x)));
        tr.appendChild(el('td', valueText(x.after.kind, x.after.shift_id)));
        var res = el('td', null, 'sst-r-' + x.status);
        res.appendChild(document.createTextNode({ change: 'Will change', same: 'Already so', kept: 'Kept', skipped: 'Skipped' }[x.status]));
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
    if (!window.confirm('Save ' + plan.counts.change + ' change(s) to the duty schedule?')) return;
    $('pv-confirm').disabled = true;
    request('POST', Object.assign({ action: 'save', token: plan.token, reason: $('pv-reason').value.trim() }, planParams)).then(function (r) {
      $('pv-confirm').disabled = false;
      if (!r.ok) {
        fieldErrors(r.errors); show(r.message, r.code === 'conflict' ? 'warning' : 'danger');
        if (r.code === 'conflict') makePlan(planParams);       // show the current state again
        return;
      }
      closePreview(); show(r.message, 'success');
      grid.pending = {}; reloadGrid(true);
    });
  });

  window.addEventListener('beforeunload', function (ev) { if (pendingCount()) { ev.preventDefault(); ev.returnValue = ''; } });

  /* ---------------------------------------------------------------- start */
  function initMonth() { var m = root.getAttribute('data-month') || TODAY.slice(0, 7); $('d-month').value = m.slice(5, 7); $('d-year').value = m.slice(0, 4); }
  (function init() {
    initMonth(); screen('select');
    request('GET', { action: 'departments' }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      r.data.departments.forEach(function (d) { var o = el('option', d.name); o.value = String(d.id); $('d-dept').appendChild(o); });
      if (!r.data.departments.length) show('No department is available to your account.', 'warning');
    });
    request('GET', { action: 'shifts' }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      mergeShifts(r.data.shifts);
      if (!Object.keys(r.data.shifts).length) show('No active shift exists yet. Shifts are maintained in the Shift Master.', 'warning');
    });
  })();
})();
