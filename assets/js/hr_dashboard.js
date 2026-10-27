/* HR main dashboard. All figures come from hr_dashboard_api.php; the DOM is built with textContent only (no HTML from data). */
(function () {
  'use strict';
  var API = 'hr_dashboard_api.php';
  var root = document.getElementById('hrd');
  if (!root) return;
  var $ = function (id) { return document.getElementById(id); };
  var state = { preset: 'today', from: '', to: '', category: '', department: '' };
  var charts = {};
  var detail = null;

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined && text !== null) e.textContent = String(text); return e; }
  function clear(node) { while (node.firstChild) node.removeChild(node.firstChild); return node; }
  function num(v) { return (v === null || v === undefined || v === '') ? '-' : Number(v).toLocaleString('en-IN'); }
  function fmtDate(d) { if (!d) return ''; var p = d.split('-'); return p[2] + '-' + p[1] + '-' + p[0]; }

  function query(params) {
    var q = new URLSearchParams();
    Object.keys(params).forEach(function (k) { if (params[k] !== '' && params[k] !== null && params[k] !== undefined) q.set(k, params[k]); });
    return API + '?' + q.toString();
  }
  function base() { return { preset: state.preset, from: state.from, to: state.to, category: state.category, department: state.department }; }
  function get(params) {
    return fetch(query(params), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) {
      return r.json().catch(function () { return { ok: false, error: 'Unexpected response (' + r.status + ').' }; });
    }).then(function (j) { if (!j.ok) throw new Error(j.error || 'The figures could not be loaded.'); return j; });
  }

  function showError(msg) { var a = $('hrd-error'); a.textContent = msg; a.hidden = !msg; }
  function loading(id, on) { var n = $(id); if (!n) return; if (on) { clear(n); n.appendChild(el('div', 'hrd-loading', 'Loading…')); } }

  /* a card: title, value, period, optional breakdown, click -> detail */
  function card(title, value, sub, open, tone) {
    var c = el(open ? 'button' : 'div', 'hrd-card' + (tone ? ' hrd-card--' + tone : '') + (open ? ' hrd-card--link' : ''));
    if (open) { c.type = 'button'; c.addEventListener('click', open); c.setAttribute('aria-label', title + ': ' + value + '. Show the records'); }
    c.appendChild(el('span', 'hrd-card__title', title));
    c.appendChild(el('span', 'hrd-card__value', value));
    if (sub) c.appendChild(el('span', 'hrd-card__sub', sub));
    return c;
  }
  function table(head, rows, onRow) {
    var t = el('table', 'hrd-table'); var th = el('thead'); var tr = el('tr');
    head.forEach(function (h) { tr.appendChild(el('th', null, h)); }); th.appendChild(tr); t.appendChild(th);
    var tb = el('tbody');
    if (!rows.length) { var e = el('tr'); var td = el('td', 'hrd-empty', 'No records.'); td.colSpan = head.length; e.appendChild(td); tb.appendChild(e); }
    rows.forEach(function (r) { var row = el('tr'); r.forEach(function (v, i) { var td = el('td'); if (v && typeof v === 'object' && v.open) { var b = el('button', 'hrd-link', v.text); b.type = 'button'; b.addEventListener('click', v.open); td.appendChild(b); } else td.textContent = (v === null || v === undefined) ? '-' : String(v); row.appendChild(td); }); tb.appendChild(row); });
    t.appendChild(tb); return t;
  }
  function link(text, open) { return { text: text, open: open }; }
  /* long tables (departments): first n rows, then a button to show the rest */
  function limited(id, head, rows, n) {
    var box = clear($(id)); box.appendChild(table(head, rows.slice(0, n)));
    if (rows.length > n) { var b = el('button', 'hrd-btn hrd-btn--ghost hrd-more', 'Show all ' + rows.length); b.type = 'button';
      b.addEventListener('click', function () { clear(box).appendChild(table(head, rows)); }); box.appendChild(b); }
  }

  /* ------------------------------------------------------------ detail modal */
  function openDetail(params) { detail = { params: params, page: 1, q: '' }; $('m-search').value = ''; $('hrd-modal').hidden = false; document.body.classList.add('hrd-noscroll'); loadDetail(); $('m-close').focus(); }
  function closeDetail() { $('hrd-modal').hidden = true; document.body.classList.remove('hrd-noscroll'); detail = null; }
  function loadDetail() {
    if (!detail) return;
    var p = Object.assign(base(), detail.params, { action: 'detail', page: detail.page, q: detail.q });
    $('m-title').textContent = 'Loading…'; $('m-sub').textContent = ''; $('m-count').textContent = ''; loading('m-table', true); clear($('m-pager'));
    get(p).then(function (j) {
      var d = j.detail; $('m-title').textContent = d.title; $('m-sub').textContent = d.subtitle;
      $('m-count').textContent = d.total + ' record' + (d.total === 1 ? '' : 's');
      var a = $('m-action'); if (d.action) { a.textContent = d.action.label; a.href = d.action.href; a.hidden = false; } else a.hidden = true;
      var keys = Object.keys(d.columns);
      var mt = clear($('m-table')); mt.appendChild(table(keys.map(function (k) { return d.columns[k]; }), d.rows.map(function (r) { return keys.map(function (k) { return r[k]; }); })));
      var pg = clear($('m-pager'));
      if (d.pages > 1) {
        var prev = el('button', 'hrd-btn hrd-btn--ghost', '‹ Previous'); prev.type = 'button'; prev.disabled = d.page <= 1; prev.addEventListener('click', function () { detail.page--; loadDetail(); });
        var next = el('button', 'hrd-btn hrd-btn--ghost', 'Next ›'); next.type = 'button'; next.disabled = d.page >= d.pages; next.addEventListener('click', function () { detail.page++; loadDetail(); });
        pg.appendChild(prev); pg.appendChild(el('span', null, 'Page ' + d.page + ' of ' + d.pages)); pg.appendChild(next);
      }
    }).catch(function (e) { $('m-title').textContent = 'Could not load the records'; clear($('m-table')).appendChild(el('div', 'hrd-alert', e.message)); });
  }
  $('m-close').addEventListener('click', closeDetail);
  $('hrd-modal').addEventListener('click', function (e) { if (e.target === this) closeDetail(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && detail) closeDetail(); });
  var st; $('m-search').addEventListener('input', function () { clearTimeout(st); var v = this.value; st = setTimeout(function () { if (detail) { detail.q = v; detail.page = 1; loadDetail(); } }, 300); });

  var att = function (m) { return function () { openDetail({ section: 'attendance', metric: m }); }; };
  var leave = function (kind, status, type) { return function () { openDetail({ section: 'leave', kind: kind, status: status, type: type || '' }); }; };
  var stf = function (m) { return function () { openDetail({ section: 'staff', metric: m }); }; };

  /* ------------------------------------------------------------ rendering */
  var got = {};
  /* summary cards need both responses; each section renders as soon as its own data is there */
  function renderCards() {
    var j = got.summary, A = got.attendance;
    if (!j) return;
    var L = j.leave, S = j.staff, O = j.off, sum = clear($('cards-summary'));
    var c = A ? A.attendance.counts : null, w = function (v) { return c ? num(v) : '…'; };
    if (A) $('att-day').textContent = 'attendance for ' + fmtDate(A.period.as_of) + ' · computed ' + A.attendance.computed_at;
    sum.appendChild(card('Active staff', num(S.counts.active), (S.counts.no_category ? S.counts.no_category + ' without a valid category' : 'all with a category'), stf('active')));
    sum.appendChild(card('Scheduled to work', w(c && c.working), c ? num(c.non_working) + ' not scheduled (of ' + num(c.scope) + ' in scope)' : 'calculating attendance…', c ? att('working') : null));
    sum.appendChild(card('Clocked in', w(c && c.present), (c && c.working) ? Math.round(100 * c.present / c.working) + '% of scheduled' : '', c ? att('present') : null, 'good'));
    sum.appendChild(card('Absent', w(c && c.ns_no_request), c ? 'no clock-in, no leave request · ' + num(c.not_showing) + ' without clock-in in all' : '', c ? att('ns_no_request') : null, 'bad'));
    sum.appendChild(card('Late arrivals', w(c && c.late), c ? num(c.permission) + ' forenoon permission' : '', c ? att('late') : null));
    sum.appendChild(card('On approved Pre-Leave', w(c && c.leave_fn_approved), c ? num(c.leave_fn_pending) + ' pending for this day' : '', c ? att('leave_fn_approved') : null));
    var pend = (L.pre.by_status.Pending || 0) + (L.post.by_status.Pending || 0);
    sum.appendChild(card('Pending approvals', num(pend), 'Pre ' + num(L.pre.by_status.Pending) + ' · Post ' + num(L.post.by_status.Pending) + ' in the period', leave('post', 'pending'), pend ? 'warn' : ''));
    sum.appendChild(card('OFF available', num(O.available), num(O.staff) + ' staff with OFF · ' + num(O.used_pending) + ' pending', function () { openDetail({ section: 'off' }); }));
  }

  function renderAttendance(A) {
    var a = A.attendance, c = a.counts;
    var ns = clear($('cards-ns'));
    ns.appendChild(card('No clock-in (total)', num(c.not_showing), 'scheduled staff without a clock-in', att('not_showing'), 'warn'));
    ns.appendChild(card('…on approved Pre-Leave', num(c.ns_approved_leave), null, att('ns_approved_leave')));
    ns.appendChild(card('…Pre-Leave pending', num(c.ns_pending_leave), null, att('ns_pending_leave')));
    ns.appendChild(card('…Post-Leave filed', num(c.ns_post_leave), 'not counted as leave (decision open)', att('ns_post_leave')));
    ns.appendChild(card('Absent', num(c.ns_no_request), 'no clock-in and no leave request', att('ns_no_request'), 'bad'));
    var io = clear($('cards-io'));
    io.appendChild(card('Clocked in', num(c.present), null, att('present'), 'good'));
    io.appendChild(card('Clocked out', num(c.clock_out), null, att('clock_out')));
    io.appendChild(card('Late arrival', num(c.late), null, att('late')));
    io.appendChild(card('FN permission', num(c.permission), null, att('permission')));
    io.appendChild(card('AN late / permission', num(c.out_late) + ' / ' + num(c.out_permission), null, att('out_late')));
    io.appendChild(card('Punched on a day off', num(c.punch_non_working), 'not counted as clocked in (decision open)', att('punch_non_working')));
    if (c.engine_error) io.appendChild(card('Not calculated', num(c.engine_error), 'attendance policy problem - fix the staff record', att('engine_error'), 'bad'));

    var cats = a.by_category.map(function (g) { return [g.name, num(g.scope), num(g.working), num(g.present), num(g.late), num(g.not_showing), num(g.leave)]; });
    clear($('tbl-att-cat')).appendChild(table(['Category', 'In scope', 'Scheduled', 'Clocked in', 'Late', 'No clock-in', 'Pre-Leave'], cats));
    var depts = a.by_department.slice().sort(function (x, y) { return y.working - x.working; }).map(function (g) { return [g.name, num(g.scope), num(g.working), num(g.present), num(g.late), num(g.not_showing), num(g.leave)]; });
    limited('tbl-att-dept', ['Department', 'In scope', 'Scheduled', 'Clocked in', 'Late', 'No clock-in', 'Pre-Leave'], depts, 10);
  }

  function renderSummary(j) {
    var p = j.period, L = j.leave, S = j.staff, O = j.off;
    $('hrd-period').textContent = p.label + ' (' + fmtDate(p.from) + (p.to !== p.from ? ' to ' + fmtDate(p.to) : '') + ')';
    $('off-day').textContent = 'balances as of ' + fmtDate(p.as_of);
    ['pre', 'post'].forEach(function (k) {
      var s = L[k], box = clear($('cards-' + k));
      box.appendChild(card('Pending', num(s.by_status.Pending), num(s.pending_staff) + ' staff waiting', leave(k, 'pending'), s.by_status.Pending ? 'warn' : ''));
      box.appendChild(card('Approved', num(s.by_status.Approved), null, leave(k, 'approved'), 'good'));
      box.appendChild(card('Rejected', num(s.by_status.Rejected), null, leave(k, 'rejected')));
      box.appendChild(card('Cancelled', num(s.by_status.Cancelled), null, leave(k, 'cancelled')));
      var rows = Object.keys(s.by_type).map(function (t) { var v = s.by_type[t]; return [link(t, leave(k, 'all', t)), num(v.Pending || 0), num(v.Approved || 0), num(v.Rejected || 0), num(v.Cancelled || 0)]; });
      var wrap = clear($('types-' + k)); wrap.appendChild(el('h4', null, 'By requested type'));
      var tw = el('div', 'hrd-table-wrap'); tw.appendChild(table(['Requested', 'Pending', 'Approved', 'Rejected', 'Cancelled'], rows)); wrap.appendChild(tw);
      var al = Object.keys(s.alloc_days).map(function (a2) { return a2 + ' ' + s.alloc_days[a2]; }).join(' · ');
      wrap.appendChild(el('p', 'hrd-note', 'Stored allocation of pending + approved requests (days): ' + (al || 'none') + (s.deleted_staff ? ' · ' + s.deleted_staff + ' request(s) of deleted staff profiles included' : '')));
    });
    var off = clear($('cards-off'));
    off.appendChild(card('Staff with OFF', num(O.staff), null, function () { openDetail({ section: 'off' }); }));
    off.appendChild(card('Earned (rosters ended)', num(O.earned)));
    off.appendChild(card('Used - approved', num(O.used_approved)));
    off.appendChild(card('Used - pending', num(O.used_pending)));
    off.appendChild(card('Available', num(O.available), 'as the leave screens calculate it', function () { openDetail({ section: 'off' }); }, 'good'));

    var sc = clear($('cards-staff'));
    [['active', 'Active staff'], ['no_category', 'No valid category'], ['no_department', 'No current department'], ['no_bio', 'No biometric ID'], ['no_policy', 'No attendance policy'], ['joined_later', 'Joining date after the day']].forEach(function (x) {
      sc.appendChild(card(x[1], num(S.counts[x[0]]), null, stf(x[0]), (x[0] !== 'active' && S.counts[x[0]]) ? 'warn' : ''));
    });
    clear($('tbl-staff-cat')).appendChild(table(['Category', 'Active staff'], S.by_category.map(function (g) { return [g.name, num(g.count)]; })));
    limited('tbl-staff-dept', ['Department', 'Active staff'], S.by_department.map(function (g) { return [g.name, num(g.count)]; }), 10);

  }

  function renderTrend(j) {
    var t = j.trend, days = t.daily;
    $('trend-note').textContent = 'daily, ' + fmtDate(j.period.from) + ' to ' + fmtDate(j.period.to) + '. Staff with a biometric punch (raw, any time) - days without imported punches are gaps, not zero.';
    if (typeof ApexCharts === 'undefined') return;
    var cats = days.map(function (d) { return fmtDate(d.date).slice(0, 5); });
    var opt = { chart: { type: 'line', height: 280, toolbar: { show: false }, animations: { enabled: false } }, stroke: { width: [3, 2, 2], curve: 'straight' },
      series: [{ name: 'Staff with a punch', data: days.map(function (d) { return d.punched; }) }, { name: 'On Pre-Leave', data: days.map(function (d) { return d.pre_leave; }) }, { name: 'Post-Leave filed', data: days.map(function (d) { return d.post_leave; }) }],
      xaxis: { categories: cats }, yaxis: { min: 0 }, legend: { position: 'top' }, noData: { text: 'No data' }, colors: ['#0b6e99', '#2e9d5b', '#d08a1b'] };
    if (charts.daily) charts.daily.destroy(); charts.daily = new ApexCharts($('chart-daily'), opt); charts.daily.render();
  }

  function load() {
    showError('');
    ['cards-summary', 'cards-ns', 'cards-io', 'cards-pre', 'cards-post', 'cards-off', 'cards-staff'].forEach(function (id) { loading(id, true); });
    $('hrd-period').textContent = 'Loading…';
    got = {}; var seq = (load.seq = (load.seq || 0) + 1);
    $('att-day').textContent = 'calculating attendance - this can take a few seconds…';
    get(Object.assign(base(), { action: 'summary' })).then(function (j) { if (seq !== load.seq) return; got.summary = j; renderSummary(j); renderCards(); })
      .catch(function (e) { showError(e.message); ['cards-summary', 'cards-pre', 'cards-post', 'cards-off', 'cards-staff'].forEach(function (id) { clear($(id)); }); });
    get(Object.assign(base(), { action: 'attendance' })).then(function (j) { if (seq !== load.seq) return; got.attendance = j; renderAttendance(j); renderCards(); })
      .catch(function (e) { showError(e.message); ['cards-ns', 'cards-io'].forEach(function (id) { clear($(id)); }); $('att-day').textContent = ''; });
    var tp = base(); if (tp.preset === 'today' || tp.preset === 'yesterday' || tp.preset === 'date') { tp = { preset: 'custom', from: shift(tp.preset === 'date' ? state.from : today(), -29), to: tp.preset === 'date' ? state.from : today(), category: state.category, department: state.department }; }
    get(Object.assign(tp, { action: 'trend' })).then(renderTrend).catch(function (e) { $('trend-note').textContent = e.message; });
  }
  function today() { var d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function shift(d, n) { var x = new Date(d + 'T00:00:00'); x.setDate(x.getDate() + n); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); }

  function syncInputs() {
    var p = $('f-preset').value; root.classList.toggle('hrd-show-from', p === 'custom' || p === 'date' || p === 'period'); root.classList.toggle('hrd-show-to', p === 'custom');
  }
  $('f-preset').addEventListener('change', syncInputs);
  $('f-apply').addEventListener('click', function () {
    state.preset = $('f-preset').value; state.from = $('f-from').value; state.to = $('f-to').value;
    state.category = $('f-category').value; state.department = $('f-department').value;
    if ((state.preset === 'custom' && (!state.from || !state.to)) || (state.preset === 'date' && !state.from)) { showError('Choose the date(s) first.'); return; }
    load();
  });

  get({ action: 'options' }).then(function (j) {
    j.options.categories.forEach(function (c) { var o = el('option', null, c.name); o.value = c.id; $('f-category').appendChild(o); });
    j.options.departments.forEach(function (c) { var o = el('option', null, c.name); o.value = c.id; $('f-department').appendChild(o); });
    clear($('tbl-decisions')).appendChild(table(['Topic', 'Shown now', 'Alternative', 'Figures that would change'], j.decisions.map(function (d) { return [d.topic, d.now, d.alternative, d.changes]; })));
  }).catch(function (e) { showError(e.message); });
  syncInputs();
  load();
})();
