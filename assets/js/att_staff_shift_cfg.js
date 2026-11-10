/*
 * Shift Configuration panel of Edit Profile (staff_profile_edit.php) and New Profile (staff_profile_add.php). Two shift types only:
 *   Regular     existing college attendance working hours (Att. Time) - no shift assignment is needed
 *   Rotational  eligible for rotational duty planning (Shift Allocation, Staff Shift)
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
  var data = null, policy = null, win = null, optSeq = 0, timer = null;

  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function today() { return ymd(new Date()); }
  function dmy(s) { var p = /^(\d{4})-(\d\d)-(\d\d)/.exec(s || ''); return p ? p[3] + '-' + p[2] + '-' + p[1] : (s || ''); }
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

  function visibility() {
    var t = $('scfg-type').value;
    root.querySelectorAll('[data-show]').forEach(function (r) { var w = r.getAttribute('data-show'); r.hidden = !(w === t || (w === 'ANY' && t !== '')); });
    part('regular-note').hidden = t !== 'REGULAR';
    part('rotational-note').hidden = t !== 'ROTATIONAL';
    var dw = !!(policy && policy.day_wise) && t === 'ROTATIONAL';
    part('daywise').hidden = !dw;
    if (dw) part('daywise-text').textContent = 'I understand that the attendance policy ' + policy.policy_name + ' counts attendance Day Wise: shift timings do not change how attendance is counted.';
  }
  function renderWindow() {
    var w = part('window'), from = $('scfg-from');
    if (!policy || !policy.usable || !win) { w.textContent = policy ? policy.problem : ''; from.removeAttribute('min'); from.removeAttribute('max'); visibility(); return; }
    w.textContent = 'Allowed: ' + dmy(win.from) + ' to ' + dmy(win.to) + ' - the current and the next three payroll periods of this employee (' + policy.policy_name + ', periods start on day ' + win.payroll_start + '). Locked or closed periods are refused.';
    from.min = win.from; from.max = win.to;
    visibility();
  }
  /* add mode: the policy (and so the allowed window) of the employee being created, from the form's own fields */
  function loadPolicy() {
    var seq = ++optSeq, p = { action: 'options_new', date: $('scfg-from').value || today(), dept_id: ($('subject_specialization') || {}).value || '',
      category_id: ($('job_category') || {}).value || '', policy_id: ($('attendance') || {}).value || '' };
    return request('GET', p).then(function (r) {
      if (seq !== optSeq) return;
      if (!r.ok) { show(r.message, 'danger'); return; }
      policy = r.data.policy; win = r.data.window; renderWindow();
    });
  }

  /* ---------------------------------------------------------------- edit mode */
  function label(r) { return r.kind === 'ROTATIONAL' ? 'Rotational – eligible for rotational duty planning' : 'Regular – existing college attendance working hours'; }
  function render() {
    policy = data.policy; win = data.window;
    var c = part('current'); c.textContent = '';
    var now = el('p', null, 'scfg-now'), kind = data.today_kind;
    now.appendChild(document.createTextNode('Current shift type: '));
    now.appendChild(el('span', kind === 'ROTATIONAL' ? 'Rotational' : 'Regular', 'scfg-badge scfg-badge-' + kind.toLowerCase()));
    now.appendChild(document.createTextNode(data.current ? ' since ' + dmy(data.current.effective_from) : ' (default)'));
    c.appendChild(now);
    c.appendChild(el('p', kind === 'ROTATIONAL'
      ? 'Duties are planned month by month in Shift Allocation and can be viewed or changed in Staff Shift.'
      : 'The employee follows the existing college attendance working hours. No shift assignment is needed.', 'scfg-att'));
    var next = data.rows.filter(function (r) { return r.effective_from > data.today; })[0];
    if (next) c.appendChild(el('p', 'Scheduled change: ' + (next.kind === 'ROTATIONAL' ? 'Rotational' : 'Regular') + ' from ' + dmy(next.effective_from) + '.', 'scfg-att'));
    if (kind === 'REGULAR' && data.planned_from_today) c.appendChild(el('p', data.planned_from_today + ' planned duty date(s) from today are kept from an earlier Rotational period. They are not deleted and can no longer be changed.', 'scfg-att'));
    var at = data.att_time.length ? data.att_time.map(function (a) { return a.from_time + '-' + a.to_time + ' (' + a.days + ')'; }).join('; ') : 'none today';
    c.appendChild(el('p', 'Attendance working hours used by attendance (read only): ' + at, 'scfg-att'));
    if (!data.editable) c.appendChild(el('p', data.relieved ? 'The employee has left: the shift configuration cannot be changed.' : policy.problem, 'scfg-warn'));
    var rot = $('scfg-type').querySelector('option[value="ROTATIONAL"]');
    if (rot) rot.disabled = !data.rotational_ready;
    if (!data.rotational_ready) c.appendChild(el('p', 'Rotational is not available yet (database update 013 has not been applied).', 'scfg-warn'));
    root.querySelector('[data-part="form"]').hidden = !data.editable;
    renderWindow();
    var from = $('scfg-from');
    if (!from.value && win) from.value = today() < win.from ? win.from : today();
    var h = part('rows'); h.textContent = '';
    if (data.rows.length) {
      h.appendChild(el('h6', 'Configuration history'));
      var wrap = el('div', null, 'table-responsive'), t = el('table', null, 'table table-bordered table-condensed scfg-table'), hd = el('tr');
      ['From', 'To', 'Shift type', 'Reason', 'Saved by', ''].forEach(function (x) { hd.appendChild(el('th', x)); });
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
      data = r.data; render();
    });
  }
  function save() {
    clearErrors();
    var f = { action: 'save', staff_pk: pk, state: data.state, type: $('scfg-type').value, effective_from: $('scfg-from').value, reason: $('scfg-reason').value, day_wise_ack: $('scfg-ack').checked ? '1' : '' };
    if (!f.type) { showErrors({ type: 'Choose the shift type.' }); return; }
    if (!f.effective_from) { showErrors({ effective_from: 'Enter the effective date.' }); return; }
    var text = f.type === 'ROTATIONAL'
      ? 'Make this employee Rotational from ' + dmy(f.effective_from) + '? The employee becomes eligible for rotational duty planning.'
      : 'Make this employee Regular from ' + dmy(f.effective_from) + '? The existing college attendance working hours apply. Duties already planned from that date are kept but can no longer be changed.';
    if (!window.confirm(text)) return;
    var btn = root.querySelector('[data-act="save"]'); btn.disabled = true;
    post(f).then(function (r) {
      btn.disabled = false;
      if (!r.ok) { showErrors(r.errors); show(r.message, 'danger'); return; }
      show(r.message, 'success');
      data = r.data; $('scfg-type').value = ''; $('scfg-reason').value = ''; $('scfg-ack').checked = false; $('scfg-from').value = '';
      render();
    });
  }
  function cancel(r) {
    var reason = window.prompt('Cancel the configuration from ' + dmy(r.effective_from) + ' (' + label(r) + ')? Enter the reason:');
    if (reason === null) return;
    if (!reason.trim()) { show('A reason is required to cancel a configuration. Nothing was changed.', 'warning'); return; }
    post({ action: 'cancel', staff_pk: pk, state: data.state, cfg_id: r.id, reason: reason }).then(function (x) {
      if (!x.ok) { show(x.message, 'danger'); return; }
      show(x.message, 'success'); data = x.data; render();
    });
  }

  /* ---------------------------------------------------------------- wiring */
  $('scfg-type').addEventListener('change', function () { clearErrors(); visibility(); });
  if (mode === 'edit') {
    root.querySelector('[data-act="save"]').addEventListener('click', save);
    load();
  } else {
    var reload = function () { clearTimeout(timer); timer = setTimeout(function () {
      var j = legacyDate(($('joined_date') || {}).value || '');
      if (j && (!$('scfg-from').value || $('scfg-from').value < j)) $('scfg-from').value = (win && j < win.from) ? win.from : j;
      loadPolicy().then(function () { if (!$('scfg-from').value && win) $('scfg-from').value = today() < win.from ? win.from : today(); });
    }, 250); };
    ['subject_specialization', 'job_category', 'attendance', 'joined_date'].forEach(function (id) { var x = $(id); if (x) { x.addEventListener('change', reload); x.addEventListener('blur', reload); } });
    reload();
  }
  visibility();
}
})();
