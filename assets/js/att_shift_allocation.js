/*
 * Shift Allocation page (att_shift_allocation.php). Talks only to att_shift_allocation_more.php: departments / grid / process / published
 * (GET) and save / publish (POST, CSRF). Every rule is the server's: this script only shows what the grid allows, collects the user's changes
 * and sends them; whatever it shows, the save and the publication check everything again. Every value is written with textContent.
 */
(function () {
  'use strict';
  var API = 'att_shift_allocation_more.php';
  var WD = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  var MN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var $ = function (id) { return document.getElementById(id); };
  var root = $('sal'), msg = $('sal-msg');
  var TODAY = root.getAttribute('data-today');
  var REASON = {
    period_unsafe: 'Payroll period cannot be determined safely. Please contact the administrator.',
    period_inconsistent: 'Payroll period cannot be determined safely. Please contact the administrator.',
    period_locked: 'The payroll period is locked (Attendance Lock).', period_closed: 'The payroll period is closed (Payroll Close).',
    period_unverified: 'The lock status of the payroll period cannot be verified.', period_unresolved: 'The payroll period of this employee cannot be determined.',
    not_employed: 'The employee is not employed on this date.', not_in_department: 'The employee is not in this department on this date.',
    not_rotational: 'The employee is not Rotational on this date (Regular).', group_inactive: 'The employee\'s shift group is inactive.',
    calendar_ambiguous: 'The calendar has more than one entry for this date: correct the calendar first.',
    owned_by_other: 'Another department allocated this date; that department must clear it first.'
  };
  var STALE = {
    not_employed: 'not employed on this date', not_rotational: 'no longer Rotational', cfg_changed: 'the shift configuration changed',
    group_changed: 'the shift group changed', period_unresolved: 'the payroll period cannot be determined', period_changed: 'the payroll period changed',
    owner_dept_left: 'no longer in this department', group_inactive: 'the shift group is inactive', shift_inactive: 'the shift is inactive',
    shift_not_in_group: 'the shift is not in the employee\'s group', shift_not_eligible: 'the shift is not available for the employee',
    holiday_note_missing: 'the date is now a holiday and has no note'
  };
  var SKIP = {
    cleared: 'cleared (only a manual allocation can fill it)', already_allocated: 'already allocated', owned_by_other: 'allocated by another department',
    no_pattern: 'no rotation pattern', no_previous_value: 'no value in the previous period', no_pattern_or_previous_value: 'no pattern or previous value',
    shift_not_allowed: 'the shift is not allowed now', read_only: 'cannot be changed'
  };
  var SOURCE = { MANUAL: 'entered manually', PATTERN: 'from the rotation pattern', COPY: 'copied from the previous period' };

  var depts = [], grid = null, rows = {}, stale = {}, pending = {}, errs = {}, preview = null, cellCtx = null;
  var gridSeq = 0, deptSeq = 0, busy = false, qTimer = null;

  /* ---------------------------------------------------------------- helpers */
  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function csrf() { var i = $('sal-filters').querySelector('input[name="csrf_token"]'); return i ? i.value : ''; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function parts(s) { var p = /^(\d{4})-(\d\d)-(\d\d)/.exec(s || ''); return p ? [+p[1], +p[2], +p[3]] : null; }
  function dmy(s) { var p = parts(s); return p ? pad(p[2]) + '-' + pad(p[1]) + '-' + p[0] : (s || ''); }
  function dm(s) { var p = parts(s); return p ? pad(p[2]) + ' ' + MN[p[1] - 1] : (s || ''); }
  /* a stored time stamp (UTC, 'YYYY-MM-DD HH:MM:SS') shown in India Standard Time (UTC+05:30, no daylight saving), whatever the browser's zone */
  function ist(s) {
    var p = /^(\d{4})-(\d\d)-(\d\d)[ T](\d\d):(\d\d)/.exec(s || ''); if (!p) return s || '';
    var d = new Date(Date.UTC(+p[1], +p[2] - 1, +p[3], +p[4], +p[5]) + 330 * 60000);
    return pad(d.getUTCDate()) + '-' + pad(d.getUTCMonth() + 1) + '-' + d.getUTCFullYear() + ' ' + pad(d.getUTCHours()) + ':' + pad(d.getUTCMinutes()) + ' IST';
  }
  function wday(s) { var p = parts(s); return p ? new Date(p[0], p[1] - 1, p[2]).getDay() : 0; }
  function dayName(s) { return WD[wday(s)]; }
  function color(c) { return /^#[0-9a-fA-F]{6}$/.test(c || '') ? c : '#8a96a3'; }
  function count(o) { return Object.keys(o).length; }
  function monthRef() { return $('f-year').value + '-' + $('f-month').value; }
  function deptName(id) { for (var i = 0; i < depts.length; i++) if (depts[i].id === +id) return depts[i].name; return 'another department'; }
  function shiftOf(id) { return grid && grid.shifts && grid.shifts[id] ? grid.shifts[id] : null; }
  function shiftTime(s) { return s.start_time + '-' + s.end_time + (s.crosses_midnight ? ' (+1)' : ''); }
  function valueText(kind, sid) {
    if (kind === 'SHIFT') { var s = shiftOf(sid); return s ? s.shift_code + ' ' + shiftTime(s) : 'shift #' + sid; }
    return kind === 'WEEKLY_OFF' ? 'Weekly off' : kind === 'CLEARED' ? 'Cleared' : '';
  }
  function show(text, kind, extra) {
    msg.hidden = !text;
    msg.className = 'alert alert-' + (kind || 'info');
    msg.textContent = text || '';
    if (extra) msg.appendChild(extra);
    if (text) msg.scrollIntoView({ block: 'nearest' });
  }
  function request(method, params) {
    var url = API, init = { method: method, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
    if (method === 'GET') url += '?' + new URLSearchParams(params).toString();
    else init.body = params;
    return fetch(url, init).then(function (r) {
      return r.json().catch(function () { return { ok: false, code: 'error', message: 'Unexpected answer from the server (' + r.status + '). Nothing was saved.' }; });
    }, function () { return { ok: false, code: 'network', message: 'The server could not be reached. Nothing was saved.' }; });
  }
  function post(fields) { var fd = new FormData(); Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); }); fd.append('csrf_token', csrf()); return request('POST', fd); }
  function openDlg(d) { if (typeof d.showModal === 'function') { if (!d.open) d.showModal(); } else d.setAttribute('open', ''); }
  function closeDlg(d) { if (typeof d.close === 'function') { if (d.open) d.close(); } else d.removeAttribute('open'); }
  function reloadButton() { var b = el('button', 'Reload', 'btn btn-xs sal-btn-plain'); b.type = 'button'; b.style.marginLeft = '8px'; b.addEventListener('click', function () { loadGrid(true); }); return b; }
  function discardOk(what) { return !count(pending) || window.confirm('You have ' + count(pending) + ' unsaved change(s). ' + what + ' discards them. Continue?'); }

  /* ---------------------------------------------------------------- departments, filters */
  function setUrl() {
    try { var u = new URL(window.location.href); u.searchParams.set('month', monthRef()); if ($('f-dept').value) u.searchParams.set('dept', $('f-dept').value); else u.searchParams.delete('dept'); history.replaceState(null, '', u.toString()); } catch (e) { /* not essential */ }
  }
  function loadDepts(want) {
    var seq = ++deptSeq, sel = $('f-dept');
    sel.disabled = true;
    return request('GET', { action: 'departments', payroll_month: monthRef() }).then(function (r) {
      if (seq !== deptSeq) return;
      sel.disabled = false;
      if (!r.ok) { show(r.message, 'danger'); return; }
      depts = r.data.departments;
      var keep = want || sel.value;
      sel.textContent = '';
      sel.appendChild(el('option', depts.length ? 'Choose a department' : 'No department available', '')).value = '';
      depts.forEach(function (d) { var o = el('option', d.name); o.value = String(d.id); sel.appendChild(o); });
      sel.value = depts.some(function (d) { return String(d.id) === String(keep); }) ? String(keep) : '';
      if (!depts.length) show('Your account has no department with staff for this payroll month.', 'warning');
      setUrl();
      loadGrid(true);
    });
  }
  function filters() { return { dept_id: $('f-dept').value, payroll_month: monthRef(), q: $('f-q').value.trim(), group_id: $('f-group').value, off_day: $('f-off').value }; }

  /* ---------------------------------------------------------------- grid */
  function emptyGrid(text) {
    var t = $('sal-grid'); t.tHead.textContent = ''; var tb = t.tBodies[0]; tb.textContent = '';
    var tr = el('tr'), td = el('td', text, 'shm-empty'); td.style.padding = '14px'; tr.appendChild(td); tb.appendChild(tr);
  }
  function loadGrid(force) {
    var f = filters(), seq = ++gridSeq;
    pending = {}; errs = {}; preview = null; $('sal-proc').hidden = true;
    updateActions();
    if (!f.dept_id) { grid = null; rows = {}; stale = {}; $('sal-status').hidden = true; $('sal-notices').textContent = ''; $('b-process').disabled = true; emptyGrid('Choose a department.'); return Promise.resolve(); }
    if (!force) show('');
    emptyGrid('Loading…');
    return request('GET', { action: 'grid', dept_id: f.dept_id, payroll_month: f.payroll_month, q: f.q, group_id: f.group_id, off_day: f.off_day }).then(function (r) {
      if (seq !== gridSeq) return;
      if (!r.ok) { grid = null; rows = {}; stale = {}; $('sal-status').hidden = true; $('b-process').disabled = true; emptyGrid(r.message || 'The grid could not be loaded.'); show(r.message, 'danger'); return; }
      grid = r.data; rows = {}; stale = {};
      if (Array.isArray(grid.shifts)) grid.shifts = {};
      grid.rows.forEach(function (x) { if (Array.isArray(x.cells)) x.cells = {}; rows[x.staff_pk] = x; });
      grid.stale_regular.forEach(function (x) { stale[x.staff_pk] = x; });
      fillGroups();
      renderStatus(); renderNotices(); renderGrid(); updateActions();
      $('b-process').disabled = !grid.rows.length;
      if (!$('sal-vers').hidden) loadVersions();
    });
  }
  function fillGroups() {
    var sel = $('f-group'), keep = sel.value, gs = grid.groups ? Object.keys(grid.groups).map(function (k) { return grid.groups[k]; }) : [];
    gs.sort(function (a, b) { return a.group_code < b.group_code ? -1 : 1; });
    sel.textContent = ''; var o = el('option', 'All groups'); o.value = ''; sel.appendChild(o);
    gs.forEach(function (g) { var x = el('option', g.group_code + ' - ' + g.group_name + (g.is_active ? '' : ' (inactive)')); x.value = String(g.id); sel.appendChild(x); });
    if (keep && !gs.some(function (g) { return String(g.id) === keep; })) { var y = el('option', 'Group #' + keep); y.value = keep; sel.appendChild(y); }
    sel.value = keep;
  }
  function renderStatus() {
    var u = grid.unit;
    $('sal-status').hidden = false;
    $('s-title').textContent = grid.department.name + ' · ' + grid.month_label;
    var b = $('s-badge'); b.textContent = u.status === 'DRAFT' ? 'Draft' : u.status === 'PUBLISHED' ? 'Published' : 'Amended'; b.className = 'sal-badge sal-b-' + u.status;
    $('s-version').textContent = u.published_version ? 'Published version ' + u.published_version : (u.id ? 'Not published yet' : 'Nothing saved yet');
    $('s-last').textContent = u.published_version ? 'Last published ' + ist(u.published_dt) + ' by ' + u.published_by : '';
    var pb = $('b-publish'); pb.textContent = u.status === 'AMENDED' ? 'Republish' : 'Publish';
  }
  function notice(kind, text, list, button) {
    var d = el('div', text, 'sal-notice sal-n-' + kind); d.setAttribute('role', kind === 'danger' ? 'alert' : 'status');
    if (button) d.appendChild(button);
    if (list && list.length) { var ul = el('ul'); list.forEach(function (x) { ul.appendChild(typeof x === 'string' ? el('li', x) : x); }); d.appendChild(ul); }
    return d;
  }
  function renderNotices() {
    var box = $('sal-notices'); box.textContent = '';
    var u = grid.unit, ro = [], other = 0, dw = 0;
    if (u.status === 'AMENDED') box.appendChild(notice('warn', 'The schedule was changed after version ' + u.published_version + ' was published. Employees still see version ' + u.published_version + ' until you republish.'));
    grid.rows.forEach(function (r) {
      if (r.read_only) ro.push(r.staff_code + ' ' + r.staff_name + ': ' + (r.lock.message || r.policy.problem || REASON[r.row_reasons[0]] || 'cannot be changed'));
      if (r.warnings && r.warnings.day_wise) dw++;
      Object.keys(r.cells).forEach(function (d) { var c = r.cells[d]; if (c.owner === 'other' && c.saved && c.saved.day_kind !== 'CLEARED') other++; });
    });
    var regDays = 0; grid.stale_regular.forEach(function (s) { regDays += count(s.days); });
    var marked = grid.publish_blockers - regDays;       // publish_blockers counts the stale_regular days too; those are listed below
    if (marked > 0) box.appendChild(notice('danger', marked + ' saved day(s) no longer match the shift configuration (marked !). Correct or clear them: publication is blocked until then.'));
    if (grid.stale_regular.length) {
      var items = grid.stale_regular.map(function (s) {
        var li = el('li', s.staff_code + ': ' + count(s.days) + ' allocated day(s) remain, but the employee is ' + (s.reason === 'not_rotational' ? 'no longer Rotational' : 'no longer in this department') + ' (' + Object.keys(s.days).map(dm).join(', ') + ').');
        var staged = Object.keys(s.days).every(function (d) { return pending[s.staff_pk + '|' + d]; });
        var b = el('button', staged ? 'Marked to clear' : 'Clear these days', 'btn btn-xs sal-btn-plain'); b.type = 'button'; b.disabled = staged;
        b.addEventListener('click', function () { clearStale(s); }); li.appendChild(b); return li;
      });
      box.appendChild(notice('danger', 'Allocations remain for ' + grid.stale_regular.length + ' employee(s) who are not in this grid any more (' + regDays + ' day(s)); they block publication. Clearing them is the only change possible:', items));
    }
    if (ro.length) box.appendChild(notice('warn', ro.length + ' employee(s) cannot be changed (read only):', ro));
    if (other) box.appendChild(notice('info', other + ' date(s) are allocated by another department (grey). Only that department can clear them; a cleared date can then be claimed here by choosing a value for it.'));
    if (dw) box.appendChild(notice('info', dw + ' employee(s) have a Day Wise attendance policy: attendance counts a working day only with a working-day record; shift allocation does not create those records.'));
  }
  function clearStale(s) {
    Object.keys(s.days).forEach(function (d) { pending[s.staff_pk + '|' + d] = { pk: s.staff_pk, date: d, kind: 'CLEARED', shift_id: null, note: '', confirm: 0, source: 'MANUAL', copy_from: null, state: s.state }; });
    renderNotices(); updateActions();
  }

  function renderGrid() {
    var t = $('sal-grid'), th = t.tHead, tb = t.tBodies[0];
    th.textContent = ''; tb.textContent = '';
    if (!grid.rows.length) { emptyGrid(filters().q || filters().group_id || filters().off_day ? 'No employee matches the filters.' : 'No Rotational employee in this department for this payroll month.'); return; }
    var dates = grid.dates;
    // header: months, then day number + weekday
    var h1 = el('tr', null, 'sal-hd1'), h2 = el('tr', null, 'sal-hd2');
    var e = el('th', 'Employee', 'sal-emp'); e.rowSpan = 2; e.scope = 'col'; h1.appendChild(e);
    var run = null;
    dates.forEach(function (d) {
      var p = parts(d), key = p[0] + '-' + p[1];
      if (!run || run.key !== key) { run = { key: key, th: el('th', null, 'sal-hm') }; run.th.appendChild(el('span', MN[p[1] - 1] + ' ' + p[0])); run.th.colSpan = 0; run.th.scope = 'colgroup'; h1.appendChild(run.th); }
      run.th.colSpan++;
      var w = wday(d), c = el('th', null, 'sal-dh' + (w === 0 || w === 6 ? ' sal-we' : '') + (d === grid.today ? ' sal-today' : d < grid.today ? ' sal-past' : ''));
      c.scope = 'col'; c.appendChild(el('span', p[2], 'sal-dn')); c.appendChild(el('span', WD[w], 'sal-dw')); c.title = dayName(d) + ' ' + dmy(d);
      h2.appendChild(c);
    });
    th.appendChild(h1); th.appendChild(h2);
    grid.rows.forEach(function (r) {
      var tr = el('tr', null, r.read_only ? 'sal-rlock' : '');
      var h = el('th', null, 'sal-emp'); h.scope = 'row';
      h.appendChild(el('span', r.staff_name, 'sal-ename')).title = r.staff_name;
      h.appendChild(el('span', r.staff_code + (r.policy.policy_name ? ' · ' + r.policy.policy_name : ''), 'sal-ecode'));
      if (r.period) h.appendChild(el('span', 'Period ' + dm(r.period[0]) + ' - ' + dm(r.period[1]), 'sal-eper'));
      if (r.read_only) { var f = el('span', r.row_reasons.indexOf('period_closed') >= 0 ? 'Closed' : r.row_reasons.indexOf('period_locked') >= 0 ? 'Locked' : 'Read only', 'sal-eflag sal-f-lock'); f.title = r.lock.message || r.policy.problem || REASON[r.row_reasons[0]] || ''; h.appendChild(f); }
      if (r.warnings && r.warnings.day_wise) { var g = el('span', 'Day Wise', 'sal-eflag'); g.title = r.warnings.day_wise; h.appendChild(g); }
      tr.appendChild(h);
      if (!r.period) {
        var m = el('td', r.policy.problem || REASON.period_unsafe, 'sal-rowmsg'); m.colSpan = dates.length; tr.appendChild(m);
      } else dates.forEach(function (d) { tr.appendChild(r.cells[d] ? cellTd(r, r.cells[d]) : outTd(r, d)); });
      tb.appendChild(tr);
    });
  }
  function outTd(r, d) { var td = el('td', null, 'sal-out'); td.title = 'Outside the payroll period of ' + r.staff_code + ' (' + dmy(r.period[0]) + ' - ' + dmy(r.period[1]) + ')'; return td; }
  /* what the cell shows: the unsaved change, else the saved row */
  function effective(r, c) {
    var p = pending[r.staff_pk + '|' + c.date];
    if (p) return { kind: p.kind, shift_id: p.shift_id, note: p.note, pending: true };
    if (c.saved) return { kind: c.saved.day_kind, shift_id: c.saved.shift_id, note: c.saved.note, pending: false };
    return null;
  }
  function clearable(r, c) { return !r.read_only && c.saved && c.owner === 'self' && c.saved.day_kind !== 'CLEARED'; }
  function cellTd(r, c) {
    var v = effective(r, c), w = wday(c.date), key = r.staff_pk + '|' + c.date;
    var other = c.owner === 'other' && c.saved && c.saved.day_kind !== 'CLEARED' && !(v && v.pending);
    var cls = ['sal-cell'];
    if (w === 0 || w === 6) cls.push('sal-we');
    if (c.holiday.is_holiday) cls.push('sal-hol');
    if (c.past) cls.push('sal-past');
    if (!c.editable && !clearable(r, c)) cls.push('sal-ro');
    if (other) cls.push('sal-other');
    if (c.stale && c.stale.length && !(v && v.pending)) cls.push('sal-stale');
    if (v && v.pending) cls.push('sal-pend');
    if (errs[key]) cls.push('sal-err');
    var td = el('td', null, cls.join(' '));
    var b = el('button', null, 'sal-c'); b.type = 'button'; b.setAttribute('data-k', key);
    var label = [r.staff_name + ' (' + r.staff_code + '), ' + dayName(c.date) + ' ' + dmy(c.date)];
    if (v && v.kind === 'SHIFT') {
      var s = shiftOf(v.shift_id), sc = el('span', s ? s.shift_code : '#' + v.shift_id, 'sal-sc'); sc.style.borderLeftColor = color(s && s.display_color);
      b.appendChild(sc); if (s) b.appendChild(el('span', s.start_time + '-' + s.end_time, 'sal-st'));
      label.push('shift ' + valueText('SHIFT', v.shift_id));
    } else if (v && v.kind === 'WEEKLY_OFF') { b.appendChild(el('span', 'WEEKOFF', 'sal-wo')); label.push('weekly off'); }
    else if (v && v.kind === 'CLEARED') { b.appendChild(el('span', 'Cleared', 'sal-clr')); label.push(c.owner === 'other' && !v.pending ? 'cleared by ' + deptName(c.saved.dept_id) : 'cleared'); }
    else label.push('not allocated');
    if (other) { b.appendChild(el('span', deptName(c.saved.dept_id), 'sal-oth')); label.push('allocated by ' + deptName(c.saved.dept_id)); }
    if (c.holiday.is_holiday) { b.appendChild(el('span', 'H', 'sal-mark sal-m-hol')); label.push('holiday: ' + c.holiday.label); }
    if (c.stale && c.stale.length && !(v && v.pending)) { b.appendChild(el('span', '!', 'sal-mark sal-m-stale')); label.push('no longer matches: ' + c.stale.map(function (x) { return STALE[x] || x; }).join(', ')); }
    if (r.read_only) { b.appendChild(el('span', '\uD83D\uDD12', 'sal-mark sal-m-lock')); }
    if (!c.editable) label.push('cannot be changed: ' + (REASON[c.reasons[0]] || c.reasons[0] || ''));
    if (v && v.pending) label.push('unsaved change');
    if (errs[key]) label.push('not saved: ' + errs[key]);
    b.setAttribute('aria-label', label.join('; ')); b.title = label.join('\n');
    td.appendChild(b);
    return td;
  }
  function refreshCell(r, d) {
    var b = $('sal-grid').querySelector('button[data-k="' + r.staff_pk + '|' + d + '"]');
    if (b) b.parentNode.replaceWith(cellTd(r, r.cells[d]));
  }

  /* ---------------------------------------------------------------- cell editor */
  function fact(dl, k, v) { if (v === '' || v === null || v === undefined) return; dl.appendChild(el('dt', k)); dl.appendChild(el('dd', v)); }
  function openCell(key, preset) {
    var p = key.split('|'), r = rows[+p[0]], c = r && r.cells[p[1]];
    if (!r || !c) return;
    cellCtx = { r: r, c: c, key: key };
    var v = effective(r, c), ro = r.read_only ? (r.lock.message || r.policy.problem || REASON[r.row_reasons[0]]) : '';
    var canSet = !r.read_only && c.editable, canClear = clearable(r, c);
    $('c-title').textContent = r.staff_name + ' (' + r.staff_code + ') · ' + dayName(c.date) + ' ' + dmy(c.date);
    var dl = $('c-facts'); dl.textContent = '';
    fact(dl, 'Payroll period', dmy(r.period[0]) + ' - ' + dmy(r.period[1]));
    fact(dl, 'Day', c.holiday.is_holiday ? 'Holiday: ' + c.holiday.label : c.holiday.label);
    if (c.saved) {
      fact(dl, 'Saved', valueText(c.saved.day_kind, c.saved.shift_id) + (c.saved.note ? ' - note: ' + c.saved.note : ''));
      fact(dl, 'Owner', c.owner === 'self' ? grid.department.name + ' (this department)' : deptName(c.saved.dept_id));
      fact(dl, 'Last change', (SOURCE[c.saved.source] || c.saved.source) + ', ' + c.saved.updated_by + ', ' + ist(c.saved.updated_dt) + ' (version ' + c.saved.row_version + ')');
    } else fact(dl, 'Saved', 'Not allocated');
    if (c.pattern) fact(dl, 'Rotation pattern', valueText(c.pattern.kind, c.pattern.shift_id));
    if (v && v.pending) fact(dl, 'Unsaved change', valueText(v.kind, v.shift_id));
    if (c.stale && c.stale.length) fact(dl, 'No longer matches', c.stale.map(function (x) { return STALE[x] || x; }).join('; '));
    var why = ro || (!c.editable ? c.reasons.map(function (x) { return REASON[x] || x; }).join(' ') : '');
    var box = $('c-ro');
    box.hidden = !why && !(c.past && (canSet || canClear));
    box.className = 'sal-dmsg' + (why ? '' : ' sal-dinfo');
    box.textContent = why ? (canClear ? why + ' The saved allocation can only be cleared.' : why) : 'This date is before today: the save asks for a reason.';
    // the choices
    var opts = $('c-opts'); opts.textContent = '';
    var cur = preset || (v ? { kind: v.kind, shift_id: v.shift_id } : null);
    var add = function (val, main, sub, sw, extraCls) {
      var l = el('label'), i = el('input'); i.type = 'radio'; i.name = 'c-v'; i.value = val; l.appendChild(i);
      var s = el('span', null, 'sal-sw'); if (sw) s.style.background = sw; else s.style.visibility = 'hidden'; l.appendChild(s);
      l.appendChild(el('span', main, 'sal-oc' + (extraCls ? ' ' + extraCls : ''))); if (sub) l.appendChild(el('span', sub, 'sal-ot'));
      i.addEventListener('change', syncCell); opts.appendChild(l);
      if (cur && ((val === 'S' + cur.shift_id && cur.kind === 'SHIFT') || (val === cur.kind && cur.kind !== 'SHIFT'))) i.checked = true;
    };
    if (canSet) {
      c.allowed_shift_ids.forEach(function (id) { var s = shiftOf(id); if (s) add('S' + id, s.shift_code, s.shift_name + ' · ' + shiftTime(s), color(s.display_color)); });
      add('WEEKLY_OFF', 'Weekly off', 'WEEKOFF', '#4a5b6d');
    }
    if (canClear) add('CLEARED', 'Clear', 'remove this department\'s allocation', null, 'sal-ox');
    if (v && v.pending) add('UNDO', 'Undo my change', 'keep what is saved');
    $('c-choices').hidden = !opts.children.length;
    if (canSet && !c.allowed_shift_ids.length) opts.insertBefore(el('p', 'No shift of the employee\'s group can be allocated on this date (inactive or not available for the department / category). A weekly off is possible.', 'help-block'), opts.firstChild);
    // claim, holiday, note
    var claim = canSet && c.claimable;
    $('c-claim-wrap').hidden = !claim; $('c-claim').checked = !!(v && v.pending && claim);
    $('c-claim-text').textContent = claim ? 'Claim this date for ' + grid.department.name + '. It was cleared by ' + deptName(c.saved.dept_id) + '.' : '';
    $('c-hol').checked = !!(pending[key] && pending[key].confirm);
    $('c-hol-text').textContent = 'I confirm a shift on this holiday (' + c.holiday.label + ').';
    $('c-note').value = v ? (v.note || '') : '';
    $('c-err').textContent = '';
    $('c-ok').hidden = !opts.children.length;
    $('c-cancel').textContent = opts.children.length ? 'Cancel' : 'Close';
    syncCell();
    openDlg($('d-cell'));
    var first = opts.querySelector('input:checked') || opts.querySelector('input') || $('c-cancel');
    first.focus();
  }
  function chosen() { var i = $('c-opts').querySelector('input:checked'); return i ? i.value : ''; }
  function syncCell() {
    var x = cellCtx; if (!x) return;
    var v = chosen(), isShift = v.charAt(0) === 'S', hol = x.c.holiday.is_holiday && isShift;
    $('c-hol-wrap').hidden = !hol;
    $('c-note-wrap').hidden = !(isShift || v === 'WEEKLY_OFF');
    $('c-note-label').textContent = hol ? 'Note (required on a holiday)' : 'Note (optional)';
  }
  function applyCell() {
    var x = cellCtx, v = chosen(), r = x.r, c = x.c, err = $('c-err');
    if (!v) { err.textContent = 'Choose a value.'; return; }
    if (v === 'UNDO') { delete pending[x.key]; delete errs[x.key]; return done(); }
    var kind = v.charAt(0) === 'S' ? 'SHIFT' : v, sid = kind === 'SHIFT' ? +v.slice(1) : null, note = kind === 'CLEARED' ? '' : $('c-note').value.trim();
    if (c.claimable && kind !== 'CLEARED' && !$('c-claim').checked) { err.textContent = 'Tick the box to claim this date for ' + grid.department.name + '.'; $('c-claim').focus(); return; }
    if (kind === 'SHIFT' && c.holiday.is_holiday) {
      if (!$('c-hol').checked) { err.textContent = 'Confirm the shift on this holiday.'; $('c-hol').focus(); return; }
      if (!note) { err.textContent = 'A note is required for a shift on a holiday.'; $('c-note').focus(); return; }
    }
    var s = c.saved;
    if (s && c.owner === 'self' && s.day_kind === kind && s.shift_id === sid && (s.note || '') === note && !(c.stale && c.stale.length)) delete pending[x.key];   // back to what is saved
    else pending[x.key] = { pk: r.staff_pk, date: c.date, kind: kind, shift_id: sid, note: note, confirm: kind === 'SHIFT' && c.holiday.is_holiday ? 1 : 0, source: 'MANUAL', copy_from: null, state: r.state };
    delete errs[x.key];
    done();
    function done() { closeDlg($('d-cell')); refreshCell(r, c.date); updateActions(); var b = $('sal-grid').querySelector('button[data-k="' + x.key + '"]'); if (b) b.focus(); cellCtx = null; }
  }

  /* ---------------------------------------------------------------- unsaved changes, save */
  function needReason() {
    if (grid && (grid.unit.status === 'PUBLISHED' || grid.unit.status === 'AMENDED')) return 'published';
    return Object.keys(pending).some(function (k) { return pending[k].date < TODAY; }) ? 'past' : '';
  }
  function updateActions() {
    var n = count(pending), why = n ? needReason() : '';
    var pc = $('a-pending'); pc.textContent = n ? n + ' unsaved change(s).' : 'No unsaved changes.'; pc.className = 'sal-pending' + (n ? ' sal-has' : '');
    $('b-save').disabled = !n || busy; $('b-cancel').disabled = !n || busy;
    $('a-reason-wrap').hidden = !why;
    $('a-reason-label').textContent = why === 'published' ? 'Reason for the change (required: the schedule is published)' : 'Reason for the change (required: dates before today)';
  }
  function buildChanges() {
    var emp = {};
    Object.keys(pending).sort().forEach(function (k) {
      var p = pending[k];
      if (!emp[p.pk]) emp[p.pk] = { staff_pk: p.pk, state: p.state, cells: [] };
      var c = { date: p.date, kind: p.kind, shift_id: p.shift_id, note: p.note, holiday_confirm: p.confirm, source: p.source };
      if (p.copy_from) c.copy_from = p.copy_from;
      emp[p.pk].cells.push(c);
    });
    return { employees: Object.keys(emp).map(function (k) { return emp[k]; }) };
  }
  function codeOf(pk) { return rows[pk] ? rows[pk].staff_code : stale[pk] ? stale[pk].staff_code : '#' + pk; }
  function errorList(errors) {
    var ul = el('ul'), n = 0;
    Object.keys(errors || {}).forEach(function (k) {
      if (n++ >= 12) return;
      var m = /^(\d+)\|(\d{4}-\d\d-\d\d)$/.exec(k), e = /^employee\.(\d+)$/.exec(k);
      ul.appendChild(el('li', m ? codeOf(+m[1]) + ', ' + dmy(m[2]) + ': ' + errors[k] : e ? codeOf(+e[1]) + ': ' + errors[k] : errors[k]));
    });
    if (n > 12) ul.appendChild(el('li', '… and ' + (n - 12) + ' more.'));
    return ul;
  }
  function save(ack) {
    if (!grid || !count(pending) || busy) return;
    var reason = $('a-reason').value.trim(), why = needReason();
    $('a-reason-err').textContent = '';
    if (why && !reason) { $('a-reason-err').textContent = 'Enter the reason.'; $('a-reason').focus(); return; }
    busy = true; updateActions(); $('b-save').textContent = 'Saving…';
    post({ action: 'save', dept_id: String(grid.department.id), payroll_month: grid.payroll_month, reason: reason, warnings_ack: JSON.stringify(ack || []), changes: JSON.stringify(buildChanges()) }).then(function (r) {
      busy = false; $('b-save').textContent = 'Save'; updateActions();
      if (r.ok) {
        var d = r.data, parts2 = [];
        if (d.inserted) parts2.push(d.inserted + ' added'); if (d.updated) parts2.push(d.updated + ' changed'); if (d.cleared) parts2.push(d.cleared + ' cleared'); if (d.claimed) parts2.push(d.claimed + ' claimed');
        $('a-reason').value = '';
        var after = d.unit && d.unit.status === 'AMENDED' ? ' The schedule is now Amended: publish again to make the changes visible.' : '';
        return loadGrid(true).then(function () { show('Saved: ' + (parts2.join(', ') || 'no change') + '.' + after, 'success'); });
      }
      if (r.code === 'warnings') return askWarnings(r.errors || {}, ack || []);
      if (r.code === 'reason_required') { $('a-reason-wrap').hidden = false; $('a-reason-err').textContent = r.message; $('a-reason').focus(); return; }
      errs = {};
      Object.keys(r.errors || {}).forEach(function (k) { if (/^\d+\|/.test(k)) errs[k] = r.errors[k]; });
      if (count(errs)) renderGrid();
      var extra = el('div'); extra.appendChild(errorList(r.errors));
      if (r.code === 'conflict') extra.appendChild(reloadButton());
      show(r.message || 'Nothing was saved.', r.code === 'conflict' || r.code === 'period_locked' ? 'warning' : 'danger', extra);
    });
  }
  function askWarnings(list, had) {
    var ul = $('w-list'); ul.textContent = '';
    var keys = Object.keys(list);
    keys.forEach(function (k) {
      var li = el('li'), l = el('label'), i = el('input'); i.type = 'checkbox'; i.value = k;
      i.addEventListener('change', function () { $('w-ok').disabled = !!ul.querySelector('input:not(:checked)'); });
      l.appendChild(i); l.appendChild(el('span', list[k])); li.appendChild(l); ul.appendChild(li);
    });
    $('w-ok').disabled = true;
    $('w-ok').onclick = function () { closeDlg($('d-warn')); save(had.concat(keys)); };
    openDlg($('d-warn'));
    var f = ul.querySelector('input'); if (f) f.focus();
  }

  /* ---------------------------------------------------------------- Process */
  function mode() { var a = $('f-pattern').checked, b = $('f-prev').checked; return a && b ? 'both' : a ? 'pattern' : b ? 'previous' : ''; }
  function runProcess() {
    var m = mode(), f = filters();
    if (!grid || !f.dept_id) return;
    if (!m) { show('Tick Rotation pattern and / or Previous Period Shift.', 'warning'); return; }
    $('b-process').disabled = true; $('b-process').textContent = 'Processing…';
    request('GET', { action: 'process', mode: m, dept_id: f.dept_id, payroll_month: f.payroll_month, q: f.q, group_id: f.group_id, off_day: f.off_day }).then(function (r) {
      $('b-process').disabled = false; $('b-process').textContent = 'Process';
      if (!r.ok) { show(r.message, 'danger'); return; }
      preview = r.data; renderPreview();
    });
  }
  function renderPreview() {
    var p = preview, s = p.summary, box = $('sal-proc');
    box.hidden = false;
    $('p-title').textContent = 'Process preview · ' + (p.mode === 'both' ? 'rotation pattern, then previous period' : p.mode === 'pattern' ? 'rotation pattern' : 'previous period shift');
    var sum = $('p-sum'); sum.textContent = '';
    [[s.proposed, ' proposed'], [s.attention, ' need your decision'], [s.skipped, ' skipped'], [s.employees, ' employee(s) with proposals']].forEach(function (x, i) {
      if (i) sum.appendChild(document.createTextNode(' · ')); sum.appendChild(el('b', x[0])); sum.appendChild(document.createTextNode(x[1]));
    });
    var w = $('p-warn'); w.textContent = '';
    var wk = Object.keys(p.warnings || {});
    if (wk.length) w.appendChild(notice('warn', wk.length + ' warning(s) - the save will ask you to confirm them:', wk.map(function (k) { return p.warnings[k]; })));
    var tb = $('p-table').tBodies[0]; tb.textContent = '';
    p.employees.forEach(function (e) {
      if (!e.proposals.length && !e.attention.length && !count(e.skipped)) return;
      var tr = el('tr');
      var h = el('td'); h.appendChild(el('b', e.staff_code)); h.appendChild(el('div', e.staff_name));
      if (e.source_period) h.appendChild(el('div', 'Copies from ' + dmy(e.source_period[0]) + ' - ' + dmy(e.source_period[1]), 'help-block'));
      tr.appendChild(h);
      var a = el('td'), ul = el('ul', null, 'sal-plist');
      e.proposals.forEach(function (x) { ul.appendChild(el('li', dm(x.date) + ' ' + valueText(x.kind, x.shift_id) + (x.source === 'COPY' ? ' (from ' + dm(x.copy_from) + ')' : ''))); });
      if (!e.proposals.length) ul.appendChild(el('li', '-'));
      a.appendChild(ul); tr.appendChild(a);
      var t = el('td'), ul2 = el('ul', null, 'sal-plist');
      e.attention.forEach(function (x) {
        var li = el('li', dm(x.date) + ' ' + valueText(x.kind, x.shift_id) + ' on a holiday (' + x.holiday + ') ');
        var b = el('button', 'Set…', 'btn btn-xs sal-btn-plain'); b.type = 'button';
        b.addEventListener('click', function () { if (rows[e.staff_pk] && rows[e.staff_pk].cells[x.date]) openCell(e.staff_pk + '|' + x.date, { kind: x.kind, shift_id: x.shift_id }); });
        li.appendChild(b); ul2.appendChild(li);
      });
      if (!e.attention.length) ul2.appendChild(el('li', '-'));
      t.appendChild(ul2); tr.appendChild(t);
      var k = el('td'), ul3 = el('ul', null, 'sal-plist');
      Object.keys(e.skipped).forEach(function (why) { var ds = e.skipped[why]; var li = el('li', ds.length + ' × ' + (SKIP[why] || REASON[why] || why)); li.title = ds.map(dmy).join(', '); ul3.appendChild(li); });
      if (!count(e.skipped)) ul3.appendChild(el('li', '-'));
      k.appendChild(ul3); tr.appendChild(k);
      tb.appendChild(tr);
    });
    if (!tb.children.length) { var r0 = el('tr'), c0 = el('td', 'Nothing to propose.', 'shm-empty'); c0.colSpan = 4; r0.appendChild(c0); tb.appendChild(r0); }
    $('p-apply').disabled = !s.proposed;
    $('p-apply').textContent = 'Add ' + s.proposed + ' proposal(s) to the grid';
    box.scrollIntoView({ block: 'nearest' });
  }
  function applyPreview() {
    if (!preview) return;
    var ch = JSON.parse(preview.changes), added = 0, kept = 0;
    for (var i = 0; i < ch.employees.length; i++) {
      var e = ch.employees[i], r = rows[e.staff_pk];
      if (!r || r.state !== e.state) { show('The allocation changed since the preview was made. Reload the grid and run Process again. Nothing was added.', 'warning', reloadButton()); return; }
    }
    ch.employees.forEach(function (e) {
      e.cells.forEach(function (c) {
        var k = e.staff_pk + '|' + c.date;
        if (pending[k]) { kept++; return; }          // the user's own change on that date is kept
        pending[k] = { pk: e.staff_pk, date: c.date, kind: c.kind, shift_id: c.shift_id, note: '', confirm: 0, source: c.source, copy_from: c.copy_from || null, state: e.state };
        added++;
      });
    });
    renderGrid(); updateActions();
    $('p-apply').disabled = true; $('p-apply').textContent = 'Added to the grid';
    show(added + ' proposal(s) added to the grid as unsaved changes' + (kept ? '; ' + kept + ' date(s) you had already changed were kept' : '') + '. Review them, then Save.', 'info');
  }

  /* ---------------------------------------------------------------- publication */
  function openPublish() {
    if (!grid) return;
    var u = grid.unit, dl = $('u-facts'), blk = $('u-block');
    dl.textContent = '';
    fact(dl, 'Department', grid.department.name);
    fact(dl, 'Payroll month', grid.month_label);
    fact(dl, 'Status', u.status === 'DRAFT' ? 'Draft' : u.status === 'PUBLISHED' ? 'Published' : 'Amended');
    fact(dl, 'Published version', u.published_version ? String(u.published_version) + ' (' + ist(u.published_dt) + ', ' + u.published_by + ')' : 'none');
    fact(dl, 'New version', String(u.published_version + 1));
    var stop = '';
    if (count(pending)) stop = 'Save or cancel your ' + count(pending) + ' unsaved change(s) first: only saved allocations are published.';
    else if (!u.id) stop = 'Nothing has been saved for this department and payroll month yet.';
    else if (u.status === 'PUBLISHED') stop = 'Version ' + u.published_version + ' is published and nothing has changed since.';
    var warn = grid.publish_blockers ? grid.publish_blockers + ' day(s) must be corrected or cleared first (see the notices above); the publication will list every issue.' : '';
    blk.hidden = !stop && !warn; blk.className = 'sal-dmsg' + (stop ? '' : ' sal-dinfo'); blk.textContent = stop || warn;
    $('u-note-label').textContent = u.status === 'AMENDED' ? 'Reason for the new version (required)' : 'Note (optional)';
    $('u-note').value = ''; $('u-err').textContent = ''; $('u-issues').hidden = true; $('u-issues').textContent = '';
    $('u-ok').disabled = !!stop; $('u-ok').textContent = u.status === 'AMENDED' ? 'Republish' : 'Publish';
    openDlg($('d-pub'));
    (stop ? $('u-cancel') : $('u-note')).focus();
  }
  function publish() {
    var u = grid.unit, note = $('u-note').value.trim();
    $('u-err').textContent = '';
    if (u.status === 'AMENDED' && !note) { $('u-err').textContent = 'Enter the reason for the new version.'; $('u-note').focus(); return; }
    if (!window.confirm('Publish version ' + (u.published_version + 1) + ' of ' + grid.department.name + ', ' + grid.month_label + '? A published version can never be changed.')) return;
    $('u-ok').disabled = true; $('u-ok').textContent = 'Publishing…';
    post({ action: 'publish', dept_id: String(grid.department.id), payroll_month: grid.payroll_month, unit_version: String(u.row_version), note: note }).then(function (r) {
      $('u-ok').disabled = false; $('u-ok').textContent = u.status === 'AMENDED' ? 'Republish' : 'Publish';
      if (r.ok) { closeDlg($('d-pub')); return loadGrid(true).then(function () { show('Version ' + r.data.version_no + ' published: ' + r.data.staff_count + ' employee(s), ' + r.data.day_count + ' day(s).', 'success'); }); }
      $('u-err').textContent = r.message || 'Nothing was published.';
      if (r.errors && count(r.errors)) { var ul = $('u-issues'); ul.textContent = ''; [].forEach.call(errorList(r.errors).children, function (li) { ul.appendChild(li.cloneNode(true)); }); ul.hidden = false; }
      if (r.code === 'conflict' || r.code === 'no_change') { $('u-ok').disabled = true; closeDlg($('d-pub')); show(r.message, 'warning', reloadButton()); }
    });
  }
  function loadVersions() {
    if (!grid) return;
    var box = $('sal-vers'); box.hidden = false;
    var info = $('v-info'); info.textContent = 'Loading…';
    request('GET', { action: 'published', dept_id: String(grid.department.id), payroll_month: grid.payroll_month }).then(function (r) {
      var tb = $('v-table').tBodies[0]; tb.textContent = ''; info.textContent = '';
      if (!r.ok) { info.textContent = r.message; return; }
      var p = r.data.published, u = r.data.unit;
      if (!p) info.textContent = 'Nothing has been published for this department and payroll month.';
      else {
        info.appendChild(document.createTextNode('Visible to employees: version ' + p.version_no + ', published ' + ist(p.published_dt) + ' by ' + p.published_by + ' (' + p.staff_count + ' employee(s), ' + p.day_count + ' day(s)). Content check: '));
        info.appendChild(el('span', p.hash_ok ? 'verified' : 'NOT verified - contact the administrator', p.hash_ok ? 'sal-ok' : 'sal-bad'));
        if (u.status === 'AMENDED') info.appendChild(document.createTextNode('. Changed since: republish to make the changes visible.'));
      }
      r.data.versions.forEach(function (v) {
        var tr = el('tr');
        [v.version_no, ist(v.published_dt), v.published_by, v.staff_count, v.day_count, v.note || '-'].forEach(function (x) { tr.appendChild(el('td', x)); });
        tb.appendChild(tr);
      });
      if (!r.data.versions.length) { var t = el('tr'), c = el('td', 'No version yet.', 'shm-empty'); c.colSpan = 6; t.appendChild(c); tb.appendChild(t); }
    });
  }

  /* ---------------------------------------------------------------- events */
  $('sal-grid').addEventListener('click', function (e) { var b = e.target.closest('button.sal-c'); if (b) openCell(b.getAttribute('data-k')); });
  $('c-ok').addEventListener('click', applyCell);
  $('c-cancel').addEventListener('click', function () { var k = cellCtx && cellCtx.key; closeDlg($('d-cell')); cellCtx = null; var b = k && $('sal-grid').querySelector('button[data-k="' + k + '"]'); if (b) b.focus(); });
  $('d-cell').addEventListener('close', function () { cellCtx = null; });
  $('w-cancel').addEventListener('click', function () { closeDlg($('d-warn')); });
  $('u-cancel').addEventListener('click', function () { closeDlg($('d-pub')); });
  $('u-ok').addEventListener('click', publish);
  $('b-save').addEventListener('click', function () { save([]); });
  $('b-cancel').addEventListener('click', function () {
    if (!count(pending) || !window.confirm('Discard your ' + count(pending) + ' unsaved change(s)?')) return;
    pending = {}; errs = {}; renderGrid(); renderNotices(); updateActions(); show('Unsaved changes discarded. Nothing was saved.', 'info');
    if (preview) renderPreview();
  });
  $('b-close').addEventListener('click', function () { if (discardOk('Closing the page')) { pending = {}; window.location.href = 'welcome.php'; } });
  $('b-process').addEventListener('click', runProcess);
  $('p-apply').addEventListener('click', applyPreview);
  $('p-close').addEventListener('click', function () { preview = null; $('sal-proc').hidden = true; });
  $('b-publish').addEventListener('click', openPublish);
  $('b-versions').addEventListener('click', function () { if ($('sal-vers').hidden) loadVersions(); else $('sal-vers').hidden = true; });
  $('v-close').addEventListener('click', function () { $('sal-vers').hidden = true; });
  var lastDept = '', lastMonth = '';
  function guard(sel, prev, what, fn) { if (!discardOk(what)) { sel.value = prev; return; } fn(); }
  $('f-dept').addEventListener('focus', function () { lastDept = this.value; });
  $('f-dept').addEventListener('change', function () { guard(this, lastDept, 'Changing the department', function () { lastDept = $('f-dept').value; $('f-group').value = ''; $('sal-vers').hidden = true; setUrl(); loadGrid(); }); });
  ['f-month', 'f-year'].forEach(function (id) {
    $(id).addEventListener('focus', function () { lastMonth = this.value; });
    $(id).addEventListener('change', function () { var s = this; guard(s, lastMonth, 'Changing the payroll month', function () { lastMonth = s.value; $('sal-vers').hidden = true; loadDepts(); }); });
  });
  ['f-group', 'f-off'].forEach(function (id) {
    var prev = '';
    $(id).addEventListener('focus', function () { prev = this.value; });
    $(id).addEventListener('change', function () { guard(this, prev, 'Changing the filter', function () { loadGrid(); }); });
  });
  $('f-q').addEventListener('input', function () {
    clearTimeout(qTimer);
    qTimer = setTimeout(function () { if (!count(pending) || window.confirm('Searching reloads the grid and discards your ' + count(pending) + ' unsaved change(s). Continue?')) loadGrid(); }, 450);
  });
  window.addEventListener('beforeunload', function (e) { if (count(pending)) { e.preventDefault(); e.returnValue = ''; } });

  /* ---------------------------------------------------------------- start */
  (function start() {
    var q = new URLSearchParams(window.location.search), m = /^(\d{4})-(\d\d)$/.exec(q.get('month') || '') || /^(\d{4})-(\d\d)$/.exec(root.getAttribute('data-month') || '');
    if (m) {
      if (![].some.call($('f-year').options, function (o) { return o.value === m[1]; })) { var o = el('option', m[1]); $('f-year').appendChild(o); }
      $('f-year').value = m[1]; $('f-month').value = m[2];
    }
    loadDepts(q.get('dept') || '');
  })();
})();
