/*
 * Staff Shift page (att_staff_shift.php). Talks only to att_staff_shift_more.php: departments / staff / calendar (GET) and plan / save
 * (POST, CSRF). Every rule is the server's: this script shows what the server allows (every employee can be viewed, only Rotational
 * employees can be changed), collects the user's changes, shows the server's plan of them and saves that plan only after the user confirms
 * it. The monthly department grid is the Duty Planning of Shift Allocation (att_shift_allocation.js). Every value is written with textContent.
 */
(function () {
  'use strict';
  var API = 'att_staff_shift_more.php';
  var WD = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var REASON = {
    not_employed: 'Not employed on this date', period_unsafe: 'Payroll period cannot be determined safely. Please contact the administrator.',
    period_locked: 'Payroll period locked (Attendance Lock)', period_closed: 'Payroll period closed (Payroll Close)',
    period_unverified: 'Lock status cannot be verified', period_unresolved: 'Payroll period cannot be determined',
    allocation: 'Earlier Shift Allocation entry (history, read only)', not_found: 'Employee not active',
    not_rotational: 'Regular on this date (college working hours): only Rotational employees can be planned'
  };
  var WARN = { past: 'date before today', holiday: 'holiday', not_eligible: 'outside the shift\'s departments / categories' };
  var $ = function (id) { return document.getElementById(id); };
  var root = $('sst'), msg = $('sst-msg');
  var TODAY = root.getAttribute('data-today');

  var depts = [], shifts = {};
  var view = { list: [], sel: {}, pk: 0, month: TODAY.slice(0, 7), seq: 0 };
  var ind = { list: [], sel: {} };
  var plan = null, planParams = null, busy = 0;

  /* ---------------------------------------------------------------- helpers */
  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function clear(n) { while (n.firstChild) n.removeChild(n.firstChild); }
  function csrf() { var i = $('sst-form').querySelector('input[name="csrf_token"]'); return i ? i.value : ''; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function parts(s) { var p = /^(\d{4})-(\d\d)-(\d\d)/.exec(s || ''); return p ? [+p[1], +p[2], +p[3]] : null; }
  function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function toDate(s) { var p = parts(s); return new Date(p[0], p[1] - 1, p[2]); }
  function wday(s) { return toDate(s).getDay(); }
  function dmy(s) { var p = parts(s); return p ? pad(p[2]) + '-' + pad(p[1]) + '-' + p[0] : (s || ''); }
  function monthAdd(m, n) { var y = +m.slice(0, 4), mo = +m.slice(5, 7) - 1 + n; y += Math.floor(mo / 12); mo = ((mo % 12) + 12) % 12; return y + '-' + pad(mo + 1); }
  function monthLabel(m) { return MONTHS[+m.slice(5, 7) - 1] + ' ' + m.slice(0, 4); }
  function color(c) { return /^#[0-9a-fA-F]{6}$/.test(c || '') ? c : '#1f5f99'; }
  function shiftTime(s) { return s.start_time + '-' + s.end_time + (+s.crosses_midnight ? ' (+1)' : ''); }
  function mergeShifts(m) { if (m) Object.keys(m).forEach(function (k) { shifts[k] = m[k]; }); }
  function valueText(kind, sid) {
    if (kind === 'SHIFT') { var s = shifts[sid]; return s ? s.shift_code + ' (' + shiftTime(s) + ')' : 'Shift #' + sid; }
    return kind === 'WEEKLY_OFF' ? 'Week off' : kind === 'CLEARED' ? 'No assignment' : '';
  }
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
    ['v-dept', 'i-dept'].forEach(function (id) {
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
  /* a staff list with check boxes; onPick(pk) when a row (not its box) is clicked; rotOnly: only Rotational employees can be ticked */
  function renderList(ul, list, sel, q, onPick, current, countEl, rotOnly) {
    clear(ul);
    q = (q || '').toLowerCase();
    var shown = list.filter(function (s) { return !q || s.staff_code.toLowerCase().indexOf(q) >= 0 || s.staff_name.toLowerCase().indexOf(q) >= 0; });
    if (!list.length) { ul.appendChild(el('li', 'No staff in this department.', 'sst-empty')); }
    else if (!shown.length) { ul.appendChild(el('li', 'No staff match the search.', 'sst-empty')); }
    shown.forEach(function (s) {
      var li = el('li'); li.setAttribute('data-pk', s.staff_pk);
      if (current && +current === s.staff_pk) li.className = 'sst-on';
      var locked = rotOnly && !+s.rotational;
      if (locked) { delete sel[s.staff_pk]; li.className += ' sst-li-ro'; li.title = 'Regular employee: view only. Set Rotational in Employee Profile > Shift Configuration to plan shifts.'; }
      var cb = el('input'); cb.type = 'checkbox'; cb.checked = !!sel[s.staff_pk]; cb.disabled = locked; cb.setAttribute('aria-label', 'Select ' + s.staff_name);
      cb.addEventListener('change', function () { if (cb.checked) sel[s.staff_pk] = s; else delete sel[s.staff_pk]; updateCount(countEl, sel); });
      var box = el('div');
      var nm = el('span', s.staff_name, 'sst-nm');
      nm.appendChild(el('span', +s.rotational ? 'Rotational' : 'Regular', 'sst-type ' + (+s.rotational ? 'sst-type-rot' : 'sst-type-reg')));
      box.appendChild(nm);
      box.appendChild(el('span', s.staff_code + (s.designation ? ' · ' + s.designation : ''), 'sst-sub'));
      li.appendChild(cb); li.appendChild(box);
      li.addEventListener('click', function (ev) { if (ev.target === cb) return; if (onPick) onPick(s.staff_pk); else if (!cb.disabled) { cb.checked = !cb.checked; cb.dispatchEvent(new Event('change')); } });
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
      var cb = li.querySelector('input'); if (cb.disabled) return;
      cb.checked = box.checked;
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
    ind.sel = {}; Object.keys(view.sel).forEach(function (k) { if (+view.sel[k].rotational) ind.sel[k] = view.sel[k]; });
    ind.list = view.list.slice(); $('i-dept').value = $('v-dept').value; $('i-q').value = '';
    closePreview(); indList(); tab('edit');
    var skipped = Object.keys(view.sel).length - Object.keys(ind.sel).length;
    if (skipped) show(skipped + ' selected Regular employee(s) were left out: only Rotational employees can be planned.', 'warning');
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
      if (cell.source === 'ALLOCATION') box.appendChild(el('div', 'Earlier allocation', 'sst-tag'));
      if (cell.holiday && (+cell.holiday.is_holiday || cell.holiday.state === 'AMBIGUOUS')) { var h = el('div', cell.holiday.label, 'sst-tag'); h.title = cell.holiday.label; box.appendChild(h); }
      if (cell.regular && cell.regular.length) box.appendChild(el('div', 'Att. Time ' + cell.regular.join(', '), 'sst-reg'));
      if (cell.value && cell.value.note) box.title = 'Reason: ' + cell.value.note;
      g.appendChild(box);
    });
  }

  /* ---------------------------------------------------------------- B1. selected Rotational employees, date range */
  function indList() { renderList($('i-list'), ind.list, ind.sel, $('i-q').value, null, 0, $('i-count'), true); }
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
    makePlan(p);
  });

  /* ---------------------------------------------------------------- B2. plan (preview), confirmation, save */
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
    var s = x.shown.status === 'SHIFT' ? valueText('SHIFT', x.shown.shift_id) : x.shown.status === 'WEEKLY_OFF' ? 'Week off' : x.shown.status === 'HOLIDAY' ? 'Holiday (unassigned)' : x.shown.status === 'NOT_EMPLOYED' ? 'Not employed' : 'Unassigned';
    return s + (x.shown.source === 'ALLOCATION' ? ' - earlier allocation' : '');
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
        if (r.code === 'conflict') makePlan(planParams);       // show the current state again
        return;
      }
      closePreview(); show(r.message, 'success');
      if (view.pk) loadCalendar();
    });
  });

  /* ---------------------------------------------------------------- start */
  (function init() {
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
