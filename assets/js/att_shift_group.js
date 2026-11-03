/*
 * Shift Groups page (att_shift_group.php). Talks only to att_shift_group_more.php; every value is written with textContent (never as HTML).
 */
(function () {
  'use strict';
  var API = 'att_shift_group_more.php';
  var $ = function (id) { return document.getElementById(id); };
  var form = $('sgp-form'), msg = $('sgp-msg');
  var opts = { departments: {}, categories: {}, types: {} };
  var groups = [], current = null, memSeq = 0;

  function el(tag, text, cls) { var e = document.createElement(tag); if (text !== undefined && text !== null) e.textContent = String(text); if (cls) e.className = cls; return e; }
  function hm(min) { var h = Math.floor(min / 60), m = min % 60; return h + 'h' + (m ? ' ' + (m < 10 ? '0' : '') + m + 'm' : ''); }
  function csrf() { var i = form.querySelector('input[name="csrf_token"]'); return i ? i.value : ''; }
  function localDate() { var d = new Date(), m = d.getMonth() + 1, day = d.getDate(); return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day; }
  function dmy(ymd) { var p = /^(\d{4})-(\d\d)-(\d\d)/.exec(ymd || ''); return p ? p[3] + '-' + p[2] + '-' + p[1] : (ymd || ''); }
  function empty(tb, cols, text) { tb.textContent = ''; var tr = el('tr'), td = el('td', text, 'shm-empty'); td.colSpan = cols; tr.appendChild(td); tb.appendChild(tr); }
  function btn(text, cls, fn) { var b = el('button', text, 'btn btn-xs ' + cls); b.type = 'button'; b.addEventListener('click', fn); return b; }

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

  function scopeText(s) {
    var d = s.dept_ids.length ? 'Departments: ' + s.dept_ids.map(function (i) { return opts.departments[i] || ('#' + i); }).join(', ') : 'All departments';
    var c = s.category_ids.length ? 'Categories: ' + s.category_ids.map(function (i) { return opts.categories[i] || ('#' + i); }).join(', ') : 'All categories';
    return d + ' · ' + c;
  }

  /* ---------------------------------------------------------------- list */
  function render() {
    var tb = $('sgp-table').tBodies[0];
    if (!groups.length) { empty(tb, 8, 'No shift groups yet. Use "New group".'); return; }
    tb.textContent = '';
    groups.forEach(function (g) {
      var tr = el('tr', null, g.is_active ? '' : 'shm-inactive');
      var c = el('td'); c.appendChild(el('span', g.group_code, 'shm-chip')); tr.appendChild(c);
      tr.appendChild(el('td', g.group_name));
      tr.appendChild(el('td', g.dept_name || '-'));
      var s = el('td', String(g.shifts)); if (g.inactive_shifts) s.appendChild(el('span', g.inactive_shifts + ' inactive', 'sgp-flag')); tr.appendChild(s);
      tr.appendChild(el('td', String(g.members_today)));
      tr.appendChild(el('td', String(g.future_assignments)));
      tr.appendChild(el('td', g.is_active ? 'Active' : 'Inactive'));
      var a = el('td', null, 'shm-actions');
      a.appendChild(btn('Open', 'sgp-btn-open', function () { openDetail(g.id); }));
      a.appendChild(btn('Edit', 'btn-primary shm-btn-edit', function () { openForm(g); }));
      a.appendChild(btn(g.is_active ? 'Deactivate' : 'Activate', g.is_active ? 'btn-warning' : 'btn-success shm-btn-use', function () { setActive(g, !g.is_active); }));
      tr.appendChild(a);
      tb.appendChild(tr);
    });
  }
  function load() {
    return request('GET', { action: 'list', status: $('sgp-status').value }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      groups = r.data.groups; render();
    });
  }

  /* ---------------------------------------------------------------- create / edit */
  function clearErrors() { form.querySelectorAll('.shm-err').forEach(function (s) { s.textContent = ''; }); }
  function showErrors(errs) { Object.keys(errs || {}).forEach(function (k) { var s = form.querySelector('.shm-err[data-for="' + k + '"]'); if (s) s.textContent = errs[k]; }); }
  function fillDepts(selected) {
    var sel = $('g-dept'); sel.textContent = '';
    var o = el('option', 'No home department'); o.value = ''; sel.appendChild(o);
    Object.keys(opts.departments).forEach(function (k) { var x = el('option', opts.departments[k]); x.value = k; if (selected !== null && +k === selected) x.selected = true; sel.appendChild(x); });
  }
  function openForm(g) {
    clearErrors(); show('');
    form.hidden = false;
    $('sgp-form-title').textContent = g ? 'Edit group ' + g.group_code : 'New group';
    $('g-id').value = g ? g.id : ''; $('g-row-version').value = g ? g.row_version : '';
    $('g-code').value = g ? g.group_code : ''; $('g-name').value = g ? g.group_name : ''; $('g-desc').value = g ? g.description : '';
    fillDepts(g ? g.dept_id : null);
    $('g-code').focus();
  }
  form.addEventListener('submit', function (ev) {
    ev.preventDefault(); clearErrors();
    var fd = new FormData(form);
    fd.append('action', $('g-id').value ? 'update' : 'create');
    if (!$('g-id').value) { fd.delete('id'); fd.delete('row_version'); }
    $('g-save').disabled = true;
    request('POST', fd).then(function (r) {
      $('g-save').disabled = false;
      if (!r.ok) { showErrors(r.errors); show(r.message, 'danger'); return; }
      form.hidden = true; show(r.message, 'success');
      load().then(function () { if (current && r.data.group.id === current.id) openDetail(current.id); });
    });
  });
  function setActive(g, on) {
    if (!window.confirm((on ? 'Activate' : 'Deactivate') + ' shift group ' + g.group_code + '?')) return;
    post({ action: 'set_active', id: g.id, row_version: g.row_version, active: on ? '1' : '0' }).then(function (r) {
      show(r.message, r.ok ? 'success' : 'danger');
      load().then(function () { if (current && current.id === g.id) openDetail(g.id); });
    });
  }

  /* ---------------------------------------------------------------- detail */
  function tab(name) {
    document.querySelectorAll('.sgp-tab').forEach(function (t) { t.setAttribute('aria-selected', t.dataset.tab === name ? 'true' : 'false'); });
    document.querySelectorAll('.sgp-pane').forEach(function (p) { p.hidden = p.dataset.pane !== name; });
    if (name === 'members') loadMembers();
    if (name === 'history') loadHistory();
  }
  function openDetail(id) {
    return request('GET', { action: 'get', id: id }).then(function (r) {
      if (!r.ok) { show(r.message, 'danger'); return; }
      current = r.data.group;
      $('sgp-detail').hidden = false;
      $('d-title').textContent = current.group_code + ' - ' + current.group_name + (current.is_active ? '' : ' (inactive)');
      $('d-meta').textContent = (current.dept_name ? 'Home department: ' + current.dept_name : 'No home department') + (current.description ? ' · ' + current.description : '');
      renderShifts();
      var sel = document.querySelector('.sgp-tab[aria-selected="true"]');
      tab(sel ? sel.dataset.tab : 'shifts');
      $('sgp-detail').scrollIntoView({ block: 'nearest' });
    });
  }
  function renderShifts() {
    var tb = $('d-shifts').tBodies[0];
    if (!current.allowed.length) empty(tb, 10, 'No allowed shifts yet.');
    else {
      tb.textContent = '';
      current.allowed.forEach(function (s) {
        var tr = el('tr', null, s.is_active ? '' : 'shm-inactive');
        var c = el('td'); var chip = el('span', s.shift_code, 'shm-chip'); if (s.display_color) chip.style.borderLeftColor = s.display_color; c.appendChild(chip); tr.appendChild(c);
        tr.appendChild(el('td', s.shift_name));
        tr.appendChild(el('td', opts.types[s.shift_type] || s.shift_type));
        tr.appendChild(el('td', s.start_time));
        var e = el('td', s.end_time); if (s.crosses_midnight) e.appendChild(el('span', '+1 day', 'shm-badge')); tr.appendChild(e);
        tr.appendChild(el('td', hm(s.work_minutes)));
        tr.appendChild(el('td', scopeText(s), 'shm-scope'));
        var st = el('td', s.is_active ? 'Active' : 'Inactive'); if (!s.is_active) st.appendChild(el('span', 'inactive in Shift Master', 'sgp-flag')); tr.appendChild(st);
        tr.appendChild(el('td', s.pattern_days ? s.pattern_days + ' pattern day(s)' : '-'));
        var a = el('td', null, 'shm-actions');
        var rb = btn('Remove', 'sgp-btn-remove', function () { removeShift(s); });
        if (s.pattern_days) { rb.disabled = true; rb.title = 'Used by a rotation pattern of this group: change the pattern first.'; }
        a.appendChild(rb); tr.appendChild(a);
        tb.appendChild(tr);
      });
    }
    var sel = $('d-add'); sel.textContent = '';
    current.available.forEach(function (s) {
      var o = el('option', s.shift_code + ' - ' + s.shift_name + ' (' + s.start_time + '-' + s.end_time + (s.crosses_midnight ? ' +1 day' : '') + ')' + (s.eligible_for_home_dept ? '' : ' - not available to the home department'));
      o.value = s.id; if (!s.eligible_for_home_dept) o.disabled = true;
      sel.appendChild(o);
    });
    $('d-add-btn').disabled = !current.available.some(function (s) { return s.eligible_for_home_dept; });
  }
  function removeShift(s) {
    if (!window.confirm('Remove shift ' + s.shift_code + ' from group ' + current.group_code + '?')) return;
    post({ action: 'remove_shift', id: current.id, row_version: current.row_version, shift_id: s.id }).then(function (r) {
      show(r.message, r.ok ? 'success' : 'danger');
      openDetail(current.id); load();
    });
  }
  $('d-add-btn').addEventListener('click', function () {
    var ids = Array.prototype.filter.call($('d-add').options, function (o) { return o.selected && !o.disabled; }).map(function (o) { return o.value; });
    if (!ids.length) { show('Choose at least one shift to add.', 'warning'); return; }
    post({ action: 'add_shifts', id: current.id, row_version: current.row_version, 'shift_ids[]': ids }).then(function (r) {
      show(r.message, r.ok ? 'success' : 'danger');
      openDetail(current.id); load();
    });
  });

  /* members: only the answer to the latest request is shown, labelled with its date */
  function loadMembers() {
    var seq = ++memSeq, tb = $('d-members').tBodies[0];
    if (!$('d-mdate').value) $('d-mdate').value = localDate();
    empty(tb, 6, 'Loading…'); $('d-mshown').textContent = '';
    request('GET', { action: 'members', id: current.id, date: $('d-mdate').value }).then(function (r) {
      if (seq !== memSeq) return;
      if (!r.ok) { empty(tb, 6, 'Not loaded.'); show(r.message, 'danger'); return; }
      $('d-mshown').textContent = 'Members of ' + r.data.group_code + ' on ' + dmy(r.data.date) + ': ' + r.data.members.length + (r.data.future_assignments ? ' · ' + r.data.future_assignments + ' assignment(s) start later' : '');
      if (!r.data.members.length) { empty(tb, 6, 'No employee is assigned to this group on ' + dmy(r.data.date) + '.'); return; }
      tb.textContent = '';
      r.data.members.forEach(function (m) {
        var tr = el('tr');
        tr.appendChild(el('td', m.staff_code)); tr.appendChild(el('td', m.staff_name));
        tr.appendChild(el('td', m.departments.join(', ') || '-'));
        tr.appendChild(el('td', dmy(m.effective_from))); tr.appendChild(el('td', m.effective_to ? dmy(m.effective_to) : 'open'));
        tr.appendChild(el('td', m.has_pattern ? 'Yes' : 'No'));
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
        tr.appendChild(el('td', h.action.replace('_', ' ').toLowerCase()));
        tr.appendChild(el('td', JSON.stringify({ before: h.before, after: h.after }), 'sgp-hist-detail'));
        tb.appendChild(tr);
      });
    });
  }

  document.querySelectorAll('.sgp-tab').forEach(function (t) { t.addEventListener('click', function () { tab(t.dataset.tab); }); });
  $('d-mload').addEventListener('click', loadMembers);
  $('d-mdate').addEventListener('change', function () { ++memSeq; empty($('d-members').tBodies[0], 6, 'Click "Show" to load the members on ' + dmy($('d-mdate').value) + '.'); $('d-mshown').textContent = ''; });
  $('d-close').addEventListener('click', function () { $('sgp-detail').hidden = true; current = null; });
  $('g-cancel').addEventListener('click', function () { form.hidden = true; clearErrors(); });
  $('sgp-new').addEventListener('click', function () { openForm(null); });
  $('sgp-status').addEventListener('change', load);

  request('GET', { action: 'options' }).then(function (r) {
    if (!r.ok) { show(r.message, 'danger'); return; }
    opts = r.data;
    load();
  });
})();
