/*
 * Shift Configuration panel of Edit Profile (staff_profile_edit.php) and New Profile (staff_profile_add.php).
 *   edit: loads and saves through att_staff_shift_cfg_more.php (own transaction; its inputs have no name, Update Profile never sends them)
 *   add:  fills the named shcfg_* inputs, which are posted with the profile form and saved after the employee was created
 * Every value is written with textContent (never as HTML).
 */
(function () {
  'use strict';
  /* Edit Profile injects the profile form (with the panel) by AJAX after the page has loaded: start each panel when it appears, once */
  function boot() {
    var r = document.getElementById('scfg');
    if (r && !r.getAttribute('data-ready') && r.querySelector('[data-part="form"]')) { r.setAttribute('data-ready', '1'); init(r); }
  }
  boot();
  if (window.MutationObserver) new MutationObserver(boot).observe(document.body, { childList: true, subtree: true });

function init(root) {
  var API = 'att_staff_shift_cfg_more.php';
  var mode = root.getAttribute('data-mode'), pk = root.getAttribute('data-staff'), csrf = root.getAttribute('data-csrf');
  var $ = function (id) { return document.getElementById(id); };
  var part = function (n) { return root.querySelector('[data-part="' + n + '"]'); };
  var msg = root.querySelector('.scfg-msg');
  var opts = null, data = null, policy = null, win = null, optSeq = 0, timer = null;

  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function today() { return ymd(new Date()); }
  function dmy(s) { var p = /^(\d{4})-(\d\d)-(\d\d)/.exec(s || ''); return p ? p[3] + '-' + p[2] + '-' + p[1] : (s || ''); }
  function monday(s) { var p = /^(\d{4})-(\d\d)-(\d\d)$/.exec(s || ''); if (!p) return ''; var d = new Date(+p[1], +p[2] - 1, +p[3]); d.setDate(d.getDate() - ((d.getDay() + 6) % 7)); return ymd(d); }
  function legacyDate(v) { var m = /^(\d{4})-(\d\d)-(\d\d)$/.exec(v || ''); if (m) return v; m = /^(\d\d)[-\/.](\d\d)[-\/.](\d{4})$/.exec(v || ''); return m ? m[3] + '-' + m[2] + '-' + m[1] : ''; }
  function show(text, kind) { msg.hidden = !text; msg.className = 'alert scfg-msg alert-' + (kind || 'info'); msg.textContent = text || ''; }
  function clearErrors() { root.querySelectorAll('.scfg-err').forEach(function (s) { s.textContent = ''; }); }
  function showErrors(errs) { Object.keys(errs || {}).forEach(function (k) { var s = root.querySelector('.scfg-err[data-for="' + k + '"]'); if (s) s.textContent = errs[k]; }); }
  function request(method, params) {
    var url = API, init = { method: method, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
    if (method === 'GET') url += '?' + new URLSearchParams(params).toString(); else init.body = params;
    return fetch(url, init).then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Unexpected answer from the server (' + r.status + ').' }; }); },
      function () { return { ok: false, message: 'The server could not be reached. Nothing was saved.' }; });
  }
  function post(fields) { var fd = new FormData(); Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); }); fd.append('csrf_token', csrf); return request('POST', fd); }
  function setOptions(sel, list, keep) {
    sel.textContent = '';
    list.forEach(function (o) { var x = el('option', o.text); x.value = o.value; if (o.disabled) x.disabled = true; sel.appendChild(x); });
    sel.value = keep; if (sel.value !== keep || (sel.selectedOptions[0] && sel.selectedOptions[0].disabled)) sel.value = list.length ? list[0].value : '';
  }

  /* ---------------------------------------------------------------- option lists */
  function group() { var id = +$('scfg-group').value; return opts ? opts.groups.filter(function (g) { return g.id === id; })[0] : null; }
  function pattern() { var g = group(), id = +$('scfg-pattern').value; return g ? g.patterns.filter(function (p) { return p.id === id; })[0] : null; }
  function fillGroups() {
    var list = [{ value: '', text: 'Choose a shift group' }];
    (opts ? opts.groups : []).forEach(function (g) {
      var why = !g.home_ok ? ' (home department ' + g.dept_name + ')' : (!g.eligible_shifts && !g.patterns.some(function (p) { return p.eligible; }) ? ' (no shift available to this employee)' : '');
      list.push({ value: String(g.id), text: g.group_code + ' - ' + g.group_name + ' · ' + g.eligible_shifts + '/' + g.shifts + ' shifts available' + why, disabled: !!why });
    });
    setOptions($('scfg-group'), list, $('scfg-group').value);
    fillPatterns();
  }
  function fillPatterns() {
    var g = group(), list = [{ value: '', text: g ? 'No pattern - plan the days in Shift Allocation' : 'Choose the group first' }];
    if (g) g.patterns.forEach(function (p) { list.push({ value: String(p.id), text: p.pattern_code + ' - ' + p.pattern_name + ' (' + (p.cycle_days / 7) + ' week' + (p.cycle_days > 7 ? 's' : '') + ')' + (p.eligible ? '' : ' (uses shifts not available to this employee)'), disabled: !p.eligible }); });
    setOptions($('scfg-pattern'), list, $('scfg-pattern').value);
    fillOffsets();
  }
  function fillOffsets() {
    var p = pattern(), list = [];
    for (var i = 0; i <= (p ? p.max_offset : 0); i++) list.push({ value: String(i), text: i === 0 ? '0 (start on pattern day 1)' : i + ' (start on day ' + (i * 7 + 1) + ')' });
    setOptions($('scfg-offset'), list, $('scfg-offset').value || '0');
    if (p && !$('scfg-anchor').value) $('scfg-anchor').value = monday($('scfg-from').value);
    visibility();
  }
  function visibility() {
    var t = $('scfg-type').value;
    root.querySelectorAll('[data-show]').forEach(function (r) { var w = r.getAttribute('data-show'); r.hidden = !(w === t || (w === 'ANY' && t !== '') || (w === 'PATTERN' && t === 'ROTATIONAL' && !!pattern())); });
    part('regular-note').hidden = t !== 'REGULAR';
    var dw = !!(policy && policy.day_wise) && t === 'ROTATIONAL';
    part('daywise').hidden = !dw;
    if (dw) part('daywise-text').textContent = 'I understand that the attendance policy ' + policy.policy_name + ' counts attendance Day Wise: shift timings do not change how attendance is counted.';
  }
  function loadOptions() {
    var seq = ++optSeq, date = $('scfg-from').value || today(), p;
    if (mode === 'edit') p = { action: 'options', staff_pk: pk, date: date };
    else p = { action: 'options_new', date: date, dept_id: ($('subject_specialization') || {}).value || '', category_id: ($('job_category') || {}).value || '', policy_id: ($('attendance') || {}).value || '' };
    return request('GET', p).then(function (r) {
      if (seq !== optSeq) return;
      if (!r.ok) { show(r.message, 'danger'); return; }
      opts = r.data;
      if (mode === 'add') { policy = r.data.policy; win = r.data.window; renderWindow(); }
      fillGroups();
    });
  }
  function renderWindow() {
    var w = part('window'), from = $('scfg-from');
    if (!policy || !policy.usable || !win) { w.textContent = policy ? policy.problem : ''; from.removeAttribute('min'); from.removeAttribute('max'); visibility(); return; }
    w.textContent = 'Allowed: ' + dmy(win.from) + ' to ' + dmy(win.to) + ' - the current and the next three payroll periods of this employee (' + policy.policy_name + ', periods start on day ' + win.payroll_start + '). Locked or closed periods are refused.';
    from.min = win.from; from.max = win.to;
    visibility();
  }

  /* ---------------------------------------------------------------- edit mode */
  function label(r) {
    if (r.kind === 'ROTATIONAL') return 'Rotational: group ' + r.group_code + (r.pattern_code ? ', pattern ' + r.pattern_code + ' (anchor ' + dmy(r.pattern_anchor) + ', week offset ' + r.pattern_offset_weeks + ')' : ', no pattern');
    return 'Regular: existing hospital duty timing (Att. Time)';
  }
  function render() {
    policy = data.policy; win = data.window;
    var c = part('current'); c.textContent = '';
    c.appendChild(el('p', 'Today: ' + (data.current ? label(data.current) + ' (since ' + dmy(data.current.effective_from) + ')' : label({ kind: 'REGULAR' })), 'scfg-now'));
    var at = data.att_time.length ? data.att_time.map(function (a) { return a.from_time + '-' + a.to_time + ' (' + a.days + ')'; }).join('; ') : 'none today';
    c.appendChild(el('p', 'Attendance timing used by attendance (read only): ' + at, 'scfg-att'));
    if (!data.editable) c.appendChild(el('p', data.relieved ? 'The employee has left: the shift configuration cannot be changed.' : policy.problem, 'scfg-warn'));
    root.querySelector('[data-part="form"]').hidden = !data.editable;
    renderWindow();
    var from = $('scfg-from');
    if (!from.value && win) from.value = today() < win.from ? win.from : today();
    var h = part('rows'); h.textContent = '';
    if (data.rows.length) {
      h.appendChild(el('h6', 'Configuration history'));
      var wrap = el('div', null, 'table-responsive'), t = el('table', null, 'table table-bordered table-condensed scfg-table'), hd = el('tr');
      ['From', 'To', 'Configuration', 'Reason', 'Saved by', ''].forEach(function (x) { hd.appendChild(el('th', x)); });
      var th = el('thead'); th.appendChild(hd); t.appendChild(th);
      var tb = el('tbody');
      data.rows.slice().reverse().forEach(function (r) {
        var tr = el('tr', null, data.current && data.current.id === r.id ? 'scfg-cur' : '');
        tr.appendChild(el('td', dmy(r.effective_from))); tr.appendChild(el('td', r.effective_to ? dmy(r.effective_to) : 'open'));
        tr.appendChild(el('td', label(r))); tr.appendChild(el('td', r.reason || '-')); tr.appendChild(el('td', r.created_by));
        var a = el('td');
        if (data.cancellable_id === r.id && data.editable) { var b = el('button', 'Cancel', 'btn btn-xs scfg-btn-cancel'); b.type = 'button'; b.addEventListener('click', function () { cancel(r); }); a.appendChild(b); }
        tr.appendChild(a); tb.appendChild(tr);
      });
      t.appendChild(tb); wrap.appendChild(t); h.appendChild(wrap);
    }
  }
  function load() {
    return request('GET', { action: 'get', staff_pk: pk }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); root.querySelector('[data-part="form"]').hidden = true; return; }
      data = r.data; render(); return loadOptions();
    });
  }
  function save() {
    clearErrors();
    var f = { action: 'save', staff_pk: pk, state: data.state, type: $('scfg-type').value, effective_from: $('scfg-from').value, group_id: $('scfg-group').value,
      pattern_id: $('scfg-pattern').value, anchor: $('scfg-anchor').value, offset: $('scfg-offset').value, reason: $('scfg-reason').value, day_wise_ack: $('scfg-ack').checked ? '1' : '' };
    if (!f.type) { showErrors({ type: 'Choose the shift type.' }); return; }
    var btn = root.querySelector('[data-act="save"]'); btn.disabled = true;
    post(f).then(function (r) {
      btn.disabled = false;
      if (!r.ok) { showErrors(r.errors); show(r.message, 'danger'); return; }
      show(r.message, 'success');
      data = r.data; $('scfg-type').value = ''; $('scfg-reason').value = ''; $('scfg-ack').checked = false; $('scfg-from').value = '';
      render(); loadOptions();
    });
  }
  function cancel(r) {
    var reason = window.prompt('Cancel the configuration from ' + dmy(r.effective_from) + ' (' + label(r) + ')? Enter the reason:');
    if (reason === null) return;
    if (!reason.trim()) { show('A reason is required to cancel a configuration. Nothing was changed.', 'warning'); return; }
    post({ action: 'cancel', staff_pk: pk, state: data.state, cfg_id: r.id, reason: reason }).then(function (x) {
      if (!x.ok) { show(x.message, 'danger'); return; }
      show(x.message, 'success'); data = x.data; render(); loadOptions();
    });
  }

  /* ---------------------------------------------------------------- wiring */
  $('scfg-type').addEventListener('change', function () { clearErrors(); visibility(); });
  $('scfg-group').addEventListener('change', fillPatterns);
  $('scfg-pattern').addEventListener('change', function () { $('scfg-anchor').value = ''; fillOffsets(); });
  $('scfg-from').addEventListener('change', function () { if (pattern()) $('scfg-anchor').value = monday($('scfg-from').value); loadOptions(); });
  if (mode === 'edit') {
    root.querySelector('[data-act="save"]').addEventListener('click', save);
    load();
  } else {
    var reload = function () { clearTimeout(timer); timer = setTimeout(function () {
      var j = legacyDate(($('joined_date') || {}).value || '');
      if (j && (!$('scfg-from').value || $('scfg-from').value < j)) $('scfg-from').value = (win && j < win.from) ? win.from : j;
      loadOptions().then(function () { if (!$('scfg-from').value && win) $('scfg-from').value = today() < win.from ? win.from : today(); });
    }, 250); };
    ['subject_specialization', 'job_category', 'attendance', 'joined_date'].forEach(function (id) { var x = $(id); if (x) { x.addEventListener('change', reload); x.addEventListener('blur', reload); } });
    reload();
  }
  visibility();
}
})();
