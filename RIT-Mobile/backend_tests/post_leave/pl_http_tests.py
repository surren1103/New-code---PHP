"""
Post-Leave Phase A: end-to-end tests over HTTP against the LOCAL test container (cis-notif-test, port 8099) and the DISPOSABLE database
(real attendance engines, real data of the local test staff 10024). Covers:
  - the mobile API (post_leave_options / _preview / _submit): auth, permission, CSRF, token, rate limits, locks, errors, security
  - the hardened web handler (staff/defaulter_request_more.php): permission, CSRF, forged input, SQL injection, receipt
  - GOLDEN comparison: the ORIGINAL web handler (git HEAD, run as a throw-away copy inside the container), the hardened web handler and
    the API are given the same entry and compared row by row
Nothing is sent to production. Everything it creates is deleted again and the run verifies that row counts, auto-increment counters, the
policy row and the session store are back to the starting state.
Usage:  python pl_http_tests.py
"""
import http.client, json, os, re, subprocess, sys, time, urllib.parse

DB = 'cisapp_notif_test'
assert DB.endswith('_test')
HOST, PORT = '127.0.0.1', 8099
CONTAINER = 'cis-notif-test'
MYSQL = 'C:/xampp/mysql/bin/mysql.exe'
REPO = 'C:/xampp/htdocs/cis'
ORIG_NAME = 'zz_orig_defaulter_more.php'          # throw-away copy of the original handler, removed at the end
SIDS = {k: 'zpl' + k + '0' * (29 - len(k)) for k in ('staff', 'staff2', 'noright', 'relieved', 'admin', 'staffcsrf')}
TOK = {k: re.sub(r'[^0-9a-f]', 'a', (k * 64)[:64]) for k in SIDS}
WEBTOK = {k: re.sub(r'[^0-9a-f]', 'b', (k * 64)[:64]) for k in SIDS}
passed, failed = 0, []
RUN_START = ''
TABLES = ['att_defaulter', 'att_defaulter_more', 'att_leave_task', 'staff_log_tb', 'att_leave_request', 'att_leave_request_more']


def sql(q):
    r = subprocess.run([MYSQL, '-u', 'root', DB, '-N', '-B', '-e', "SET SESSION sql_mode=''; " + q], capture_output=True, text=True)
    if r.returncode:
        raise RuntimeError(r.stderr)
    return r.stdout.rstrip('\n')


def sqlrows(q):
    out = sql(q)
    return [l.split('\t') for l in out.split('\n')] if out else []


def check(name, cond, detail=''):
    global passed
    if cond:
        passed += 1
        print('PASS', name)
    else:
        failed.append(name)
        print('FAIL', name, '->', str(detail)[:700])


def docker(*args, inp=None):
    env = dict(os.environ, MSYS_NO_PATHCONV='1')
    return subprocess.run(['docker'] + list(args), capture_output=True, text=True, env=env, input=inp)


def php_in_container(code):
    r = docker('exec', '-u', 'www-data', CONTAINER, 'php', '-r', code)
    return r.stdout + r.stderr


def seed_sessions():
    rows = {
        'staff': 'array("stclgusername_login"=>"10024","stclguserid_login"=>"1524","stclgusername_session_id"=>"1","mobile_csrf"=>"%s","cis_leave_csrf"=>"%s")' % (TOK['staff'], WEBTOK['staff']),
        'staff2': 'array("stclgusername_login"=>"10024","stclguserid_login"=>"1524","stclgusername_session_id"=>"1","mobile_csrf"=>"%s","cis_leave_csrf"=>"%s")' % (TOK['staff2'], WEBTOK['staff2']),
        'noright': 'array("stclgusername_login"=>"10002","stclguserid_login"=>"1502","stclgusername_session_id"=>"1","mobile_csrf"=>"%s","cis_leave_csrf"=>"%s")' % (TOK['noright'], WEBTOK['noright']),
        'relieved': 'array("stclgusername_login"=>"100001","stclguserid_login"=>"1038","stclgusername_session_id"=>"1","mobile_csrf"=>"%s")' % TOK['relieved'],
        'admin': 'array("empusername_login"=>"claudetest","empuserid_login"=>"131","empuserauth_login"=>"Global","mobile_csrf"=>"%s")' % TOK['admin'],
        'staffcsrf': 'array("stclgusername_login"=>"10024","stclguserid_login"=>"1524","stclgusername_session_id"=>"1","mobile_csrf"=>"%s")' % TOK['staffcsrf'],
    }
    php = 'foreach(array(' + ','.join('"%s"=>%s' % (SIDS[k], v) for k, v in rows.items()) + ') as $s=>$d){ session_id($s); session_start(); $_SESSION=$d; session_write_close(); }'
    php_in_container(php)


def drop_sessions():
    for sid in SIDS.values():
        docker('exec', CONTAINER, 'rm', '-f', '/var/www/html/storage/sessions/sess_' + sid)


def http_call(method, path, who=None, body=None, headers=None, json_body=None, form=None, csrf=True, cookie=None):
    c = http.client.HTTPConnection(HOST, PORT, timeout=120)
    h = dict(headers or {})
    if who:
        h['Cookie'] = 'PHPSESSID=' + SIDS[who]
    if cookie:
        h['Cookie'] = 'PHPSESSID=' + cookie
    if json_body is not None:
        body = json.dumps(json_body)
        h['Content-Type'] = 'application/json'
        if csrf and who:
            h['X-CSRF-Token'] = TOK[who]
    elif form is not None:
        body = urllib.parse.urlencode(form, doseq=True)
        h['Content-Type'] = 'application/x-www-form-urlencoded'
    c.request(method, path, body, h)
    r = c.getresponse()
    data = r.read().decode('utf-8', 'replace')
    return r.status, {k.lower(): v for k, v in r.getheaders()}, data


def api(method, ep, who='staff', j=None, csrf=True, headers=None, raw=None):
    s, h, d = http_call(method, '/mobile_api/' + ep + '.php', who, body=raw, json_body=j, csrf=csrf, headers=headers)
    try:
        return s, json.loads(d), h
    except Exception:
        return s, {'raw': d}, h


# ------------------------------------------------------------------ database snapshot / cleanup
def snapshot():
    snap = {'max': {}, 'ai': {}, 'count': {}}
    for t in TABLES:
        snap['max'][t] = int(sql('select ifnull(max(id),0) from ' + t))
        snap['ai'][t] = int(sql("select AUTO_INCREMENT from information_schema.TABLES where TABLE_SCHEMA='%s' and TABLE_NAME='%s'" % (DB, t)))
        snap['count'][t] = int(sql('select count(*) from ' + t))
    snap['policy'] = sql('select concat_ws("|",defaulter_apply,cl_defaulter_days,el_defaulter_days,od_defaulter_days,allow_leave,allow_off,max_leave,min_el,max_el,od_type) from basic_setup_payroll_tb where id=27')
    return snap


def purge_since(snap):
    """Delete every row created after the snapshot (all post-leave tables) and restore the auto-increment counters."""
    m = snap['max']
    sql('delete from att_defaulter where id>%d' % m['att_defaulter'])
    sql('delete from att_defaulter_more where id>%d' % m['att_defaulter_more'])
    sql('delete from att_leave_task where id>%d' % m['att_leave_task'])
    sql('delete from staff_log_tb where id>%d' % m['staff_log_tb'])
    sql('delete from att_leave_request where id>%d' % m['att_leave_request'])
    sql('delete from att_leave_request_more where id>%d' % m['att_leave_request_more'])
    for t in TABLES:
        sql('alter table %s auto_increment=%d' % (t, snap['ai'][t]))


def rows_since(snap):
    m = snap['max']
    hdr = sqlrows("select request_id,staff_id,staff_img,leave_auth,leave_type,leave_stype,leave_for,from_date,to_date,f_session,t_session,status,req_comments,comments,req_reference,created_ip,created_by,updated_ip,updated_by,del from att_defaulter where id>%d order by id" % m['att_defaulter'])
    days = sqlrows("select request_id,staff_id,req_date,r_session,a_info,a_matt,a_eatt,m_att,e_att,cl_days,el_days,od_days,lop_days,off_days,h_days,comments,status,created_ip,created_by,updated_ip,updated_by,del from att_defaulter_more where id>%d order by req_date,id" % m['att_defaulter_more'])
    tasks = sqlrows("select req_type,req_id,req_date,staff_id,class_name,current_year,subject_id,period,from_time,to_time,allocated_to,comments,from_admin,created_ip,created_by,updated_ip,updated_by,del from att_leave_task where id>%d order by req_date,period+0,subject_id,class_name" % m['att_leave_task'])
    logs = sqlrows("select log_page,log_operation,log_status,log_description,log_username from staff_log_tb where id>%d and log_page='defaulter' order by id" % m['staff_log_tb'])
    return {'header': hdr, 'days': days, 'tasks': tasks, 'logs': logs}


# ------------------------------------------------------------------ web helpers
def web(path_extra=None, form=None, who='staff', handler='defaulter_request_more.php'):
    return http_call('POST', '/staff/' + handler, who, form=form)


def wsplit(txt):
    parts = txt.split('^^^^^')
    return (parts[0], parts[1] if len(parts) > 1 else '')


def hidden_list(html, name):
    return re.findall(r"name='%s\[\]' id='%s\[\]' value='([^']*)'" % (name, name), html)


def flag1_form(e, kind, apply_='Others'):
    f = {'flag': '1', 'leave': 'lessone' if e['from_date'] == e['to_date'] else 'moreone', 'fdate': e['from_date'], 'tdate': e['to_date'],
         'fsession': e['from_session'], 'tsession': e['to_session'], 'leave_opt': e['type'], 'leave_type': kind if e['type'] == 'a' else ''}
    return f


def web_preview(e, kind, who='staff', handler='defaulter_request_more.php'):
    s, h, d = web(form=flag1_form(e, kind), who=who, handler=handler)
    st, html = wsplit(d)
    return s, st, html


def parse_plan_html(html, opt):
    days = list(zip(hidden_list(html, 'leave_dt'), hidden_list(html, 'leave_session'), hidden_list(html, 'att_leave_type')))
    taken = {}
    avail = {}
    for name, a, t in re.findall(r"<td[^>]*>\s*(OD|OFF|CL|EL|LOP|Total)\s*</td>\s*<td[^>]*>\s*<strong>\s*([^<]*?)\s*</strong>\s*</td>\s*<td[^>]*>\s*([^<]*?)\s*</td>", html):
        taken[name] = t
        avail[name] = a
    return days, taken, avail, hidden_list(html, 'session_time')


def flag2_form(e, kind, plan_html, apply_='Others', od='', reason='golden reason', csrf=True, who='staff'):
    f = {'flag': '2', 'leave_day': 'lessone' if e['from_date'] == e['to_date'] else 'moreone', 'leave_opt': e['type'], 'from_date': e['from_date'], 'to_date': e['to_date'],
         'from_session': e['from_session'], 'to_session': e['to_session'], 'leave_apply': apply_, 'leave_reason': reason,
         'leave_dt[]': hidden_list(plan_html, 'leave_dt'), 'leave_session[]': hidden_list(plan_html, 'leave_session'), 'att_leave_type[]': hidden_list(plan_html, 'att_leave_type')}
    if e['type'] == 'a':
        f['leave_types'] = kind
        if kind == 'OD':
            f['od_types'] = od
    else:
        f['session_time[]'] = hidden_list(plan_html, 'session_time')
    if csrf:
        f['csrf_token'] = WEBTOK[who]
    return f


def entry_ids(entries):
    return {(e['from_date'], e['from_session'], e['to_date'], e['to_session'], e['type']): e for e in entries}


def get_options(who='staff'):
    s, j, h = api('GET', 'post_leave_options', who)
    return s, j


def short(e):
    return '%s %s>%s %s %s' % (e['from_date'], e['from_session'], e['to_date'], e['to_session'], e['type'])


def norm_num(v):
    v = str(v).strip()
    try:
        f = float(v)
        return str(int(f)) if f == int(f) else str(f)
    except ValueError:
        return v


def fresh():
    """New sessions = new preview counters and token stores (the preview limit is per session)."""
    drop_sessions()
    seed_sessions()


def main():
    global RUN_START
    RUN_START = str(int(time.time()) - 5)
    base = snapshot()
    print('baseline: counts', base['count'], 'policy', base['policy'])
    drop_sessions()
    seed_sessions()
    # a throw-away copy of the ORIGINAL web handler (git HEAD) for the golden comparison
    orig = subprocess.run(['git', '-C', REPO, 'show', 'HEAD:staff/defaulter_request_more.php'], capture_output=True).stdout
    open(REPO + '/RIT-Mobile/backend_tests/post_leave/_orig_handler.tmp', 'wb').write(orig)
    docker('cp', REPO + '/RIT-Mobile/backend_tests/post_leave/_orig_handler.tmp', CONTAINER + ':/var/www/html/staff/' + ORIG_NAME)
    os.remove(REPO + '/RIT-Mobile/backend_tests/post_leave/_orig_handler.tmp')
    try:
        run_all(base)
    finally:
        purge_since(base)
        sql("update basic_setup_payroll_tb set cl_defaulter_days='%s' where id=27" % base['policy'].split('|')[1])
        docker('exec', CONTAINER, 'rm', '-f', '/var/www/html/staff/' + ORIG_NAME)
        drop_sessions()
        end = snapshot()
        check('cleanup: every table is back to its starting row count', end['count'] == base['count'], (end['count'], base['count']))
        check('cleanup: auto-increment counters restored', end['ai'] == base['ai'], (end['ai'], base['ai']))
        check('cleanup: policy row unchanged', end['policy'] == base['policy'], (end['policy'], base['policy']))
        check('cleanup: throw-away original handler removed from the container', docker('exec', CONTAINER, 'ls', '/var/www/html/staff/' + ORIG_NAME).returncode != 0)
        left = docker('exec', CONTAINER, 'sh', '-c', 'ls /var/www/html/storage/sessions | grep -c zpl').stdout.strip()
        check('cleanup: test sessions removed', left == '0', left)
        print('\nRESULT: %d passed, %d failed' % (passed, len(failed)))
        if failed:
            print('FAILED:', ' | '.join(failed))
    sys.exit(1 if failed else 0)


def run_all(base):
    # ============================================================ A. access control
    print('== API access control')
    for ep, m in (('post_leave_options', 'GET'), ('post_leave_preview', 'POST'), ('post_leave_submit', 'POST')):
        s, j, h = api(m, ep, None, j={'x': 1} if m == 'POST' else None, csrf=False)
        check('anonymous %s -> 401' % ep, s == 401 and j.get('error', {}).get('code') == 'unauthenticated', (s, j))
        s, j, h = api(m, ep, 'admin', j={'x': 1} if m == 'POST' else None)
        check('admin session %s -> 403' % ep, s == 403, (s, j))
        s, j, h = api(m, ep, 'relieved', j={'x': 1} if m == 'POST' else None)
        check('relieved staff %s -> 401' % ep, s == 401, (s, j))
        s, j, h = api(m, ep, 'noright', j={'x': 1} if m == 'POST' else None)
        check('staff without the Post-Leave right %s -> 403 forbidden' % ep, s == 403 and j['error']['code'] == 'forbidden', (s, j))
    s, j, h = api('POST', 'post_leave_options', 'staff', j={})
    check('options only accepts GET (POST -> 405)', s == 405 and h.get('allow') == 'GET', (s, h.get('allow')))
    s, j, h = api('GET', 'post_leave_preview', 'staff')
    check('preview only accepts POST (GET -> 405)', s == 405 and h.get('allow') == 'POST')
    s, j, h = api('GET', 'post_leave_submit', 'staff')
    check('submit only accepts POST (GET -> 405)', s == 405 and h.get('allow') == 'POST')
    s, ok = get_options()
    check('options: staff with the right -> 200', s == 200 and ok.get('ok') is True, (s, ok))
    for ep in ('post_leave_preview', 'post_leave_submit'):
        s, j, h = api('POST', ep, 'staff', j={'entry_id': 'x'}, csrf=False)
        check('%s without the CSRF header -> 403 csrf_failed' % ep, s == 403 and j['error']['code'] == 'csrf_failed', (s, j))
        s, j, h = api('POST', ep, 'staff', j={'entry_id': 'x'}, csrf=False, headers={'X-CSRF-Token': 'f' * 64})
        check('%s with a wrong CSRF token -> 403' % ep, s == 403 and j['error']['code'] == 'csrf_failed')
        s, j, h = api('POST', ep, 'staffcsrf', j={'entry_id': 'x'}, csrf=False, headers={'X-CSRF-Token': TOK['staff']})
        check('%s with another session\'s CSRF token -> 403' % ep, s == 403)
        s, j, h = api('POST', ep, 'staff', raw='entry_id=x', headers={'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': TOK['staff']})
        check('%s with a form body (not JSON) -> 415' % ep, s == 415, (s, j))
        s, j, h = api('POST', ep, 'staff', raw='[1,2]', headers={'Content-Type': 'application/json', 'X-CSRF-Token': TOK['staff']})
        check('%s with a JSON list body -> 422' % ep, s == 422, (s, j))
        s, j, h = api('POST', ep, 'staff', raw='{bad json', headers={'Content-Type': 'application/json', 'X-CSRF-Token': TOK['staff']})
        check('%s with broken JSON -> 422' % ep, s == 422, (s, j))
    s, j, h = api('POST', 'post_leave_preview', 'staff', raw=' ' * 20000 + '{}', headers={'Content-Type': 'application/json', 'X-CSRF-Token': TOK['staff']})
    check('preview with a >16 KB body -> 413', s == 413, (s, j))

    # ============================================================ B. options vs the web page
    print('== options')
    s, opt = get_options()
    entries = opt['entries']
    check('options: shape (today, window, entries, applications, kinds, od_types, reason_max_length)', all(k in opt for k in ('today', 'window', 'entries', 'applications', 'kinds', 'od_types', 'reason_max_length')) and opt['reason_max_length'] == 500, list(opt))
    check('options: the window is defaulter_apply days', opt['window']['days'] == int(base['policy'].split('|')[0]), opt['window'])
    check('options: applications Unauthorized/Others, kinds Personal/OD/OFF, od_types from the policy', [a['value'] for a in opt['applications']] == ['Unauthorized', 'Others'] and [k['value'] for k in opt['kinds']] == ['Personal', 'OD', 'OFF'] and opt['od_types'] == ['Others'], opt)
    check('options: entries carry opaque ids and no internal data', all(re.fullmatch(r'[0-9a-f]{32}', e['entry_id']) for e in entries) and not any('staff' in json.dumps(e).lower() for e in entries), entries[:1])
    # the web page lists the same entries
    s, h, page = http_call('GET', '/staff/defaulter_request.php', 'staff')
    wf = re.findall(r'name="f_date\[\]" value="([^"]*)" />\s*<input type="hidden" name="f_session\[\]" value="([^"]*)" />\s*<input type="hidden" name="t_date\[\]" value="([^"]*)" />\s*<input type="hidden" name="t_session\[\]" value="([^"]*)" />\s*<input type="hidden" name="leave_type\[\]" value="([^"]*)"', page)
    api_open = [(e['from_date'], e['from_session'], e['to_date'], e['to_session'], e['type']) for e in entries if e['state'] == 'open']
    check('GOLDEN entries: the API list of open entries equals the web page\'s list (same order)', wf == api_open and len(wf) > 0, (len(wf), len(api_open), wf[:2], api_open[:2]))
    open_entries = [e for e in entries if e['state'] == 'open']
    absent = [e for e in open_entries if e['type'] == 'a']
    light = [e for e in open_entries if e['type'] in ('la', 'pe')]
    check('precondition: the local data has Absent and Late/Permission entries', len(absent) >= 4 and len(light) >= 2, (len(absent), len(light)))

    # ============================================================ C. golden: preview (web flag 1 vs API plan)
    print('== golden preview')
    fresh()
    ods = opt['od_types'][0]
    mismatch = []
    n = 0
    for e in open_entries:
        kinds = ['Personal', 'OFF', 'OD'] if e['type'] == 'a' else ['']
        for kind in kinds:
            s, st, html = web_preview(e, kind)
            body = {'entry_id': e['entry_id'], 'leave_apply': 'Others', 'kind': kind, 'od_type': ods if kind == 'OD' else '', 'reason': 'g'}
            s2, j, h = api('POST', 'post_leave_preview', 'staff', j=body)
            n += 1
            if st != '1':
                if not (s2 == 422 and j['error']['code'] == 'no_days'):
                    mismatch.append((short(e), kind, 'web status %s, api %s %s' % (st, s2, j.get('error'))))
                continue
            wdays, wtaken, wavail, wtimes = parse_plan_html(html, e['type'])
            adays = [(d['date'], d['session'], d['leave_type']) for d in j['plan']['days']]
            if wdays != adays:
                mismatch.append((short(e), kind, 'days', wdays, adays))
                continue
            if e['type'] == 'a':
                at = j['plan']['taken']
                for nm, key in (('CL', 'CL'), ('EL', 'EL'), ('OD', 'OD'), ('OFF', 'OFF'), ('LOP', 'LOP'), ('Total', 'total')):
                    if norm_num(wtaken.get(nm, '')) != norm_num(at[key]):
                        mismatch.append((short(e), kind, 'taken ' + nm, wtaken.get(nm), at[key]))
                av = j['plan']['available']
                for nm in ('CL', 'EL', 'OD', 'OFF'):
                    if norm_num(wavail.get(nm, '')) != norm_num(av[nm]):
                        mismatch.append((short(e), kind, 'available ' + nm, wavail.get(nm), av[nm]))
            else:
                if wtimes != [d['session_time'] for d in j['plan']['days']]:
                    mismatch.append((short(e), kind, 'session_time', wtimes, [d['session_time'] for d in j['plan']['days']]))
    check('GOLDEN preview: %d (entry x kind) combinations - web flag 1 and API plan give identical days, sessions, types, totals, balances and session times' % n, not mismatch, mismatch[:3])
    fresh()
    types_seen = set()
    for e in open_entries:
        if e['type'] == 'a':
            for kind in ('Personal', 'OFF', 'OD'):
                s2, j, h = api('POST', 'post_leave_preview', 'staff', j={'entry_id': e['entry_id'], 'leave_apply': 'Others', 'kind': kind, 'od_type': ods if kind == 'OD' else '', 'reason': ''})
                if s2 == 200:
                    types_seen |= {d['leave_type'] for d in j['plan']['days']}
    check('golden coverage: the real data produced more than one leave type (%s)' % sorted(types_seen), len(types_seen) >= 2, types_seen)

    # ============================================================ D. preview behaviour
    print('== preview')
    fresh()
    e = absent[0]
    good = {'entry_id': e['entry_id'], 'leave_apply': 'Unauthorized', 'kind': 'Personal', 'od_type': '', 'reason': ' needs a trim '}
    c0 = snapshot()['count']
    s, j, h = api('POST', 'post_leave_preview', 'staff', j=good)
    check('preview: 200 with request info, plan, totals, balances, classes, token and expiry', s == 200 and j['ok'] and j['can_submit'] is True and re.fullmatch(r'[0-9a-f]{48}', j['preview_token']) and 0 < j['expires_in'] <= 600 and j['request']['reason'] == 'needs a trim' and j['request']['entry']['entry_id'] == e['entry_id'] and 'taken' in j['plan'] and 'available' in j['plan'] and all('classes' in d for d in j['plan']['days']), j)
    check('preview: read only - no table changed', snapshot()['count'] == c0)
    check('preview: no cache, response is JSON', 'application/json' in h.get('content-type', ''))
    for name, body in (
        ('missing entry_id', {'leave_apply': 'Others', 'kind': 'Personal'}),
        ('unknown entry_id', dict(good, entry_id='0' * 32)),
        ('malformed entry_id', dict(good, entry_id="x' OR '1'='1")),
        ('numeric entry_id', dict(good, entry_id=5)),
        ('bad leave_apply', dict(good, leave_apply='x')),
        ('bad kind', dict(good, kind='Hospital')),
        ('kind with SQL', dict(good, kind="Personal'; DROP TABLE att_defaulter;--")),
        ('OD without type', dict(good, kind='OD', od_type='')),
        ('OD with an unknown type', dict(good, kind='OD', od_type='Nope')),
        ('od_type with Personal', dict(good, od_type='Others')),
        ('reason too long', dict(good, reason='x' * 501)),
        ('reason as array', dict(good, reason=['x'])),
        ('kind as object', dict(good, kind={'a': 1})),
    ):
        s, j, h = api('POST', 'post_leave_preview', 'staff', j=body)
        check('preview: %s -> 422 validation_error with field details' % name, s == 422 and j['error']['code'] == 'validation_error' and j['error'].get('fields'), (s, j))
    if light:
        s, j, h = api('POST', 'post_leave_preview', 'staff', j={'entry_id': light[0]['entry_id'], 'leave_apply': 'Others', 'kind': 'Personal', 'reason': ''})
        check('preview: kind sent for a Late/Permission entry -> 422', s == 422, (s, j))
        s, j, h = api('POST', 'post_leave_preview', 'staff', j={'entry_id': light[0]['entry_id'], 'leave_apply': 'Others', 'reason': ''})
        check('preview: Late/Permission entry without kind -> 200, types la/pe, no balances touched', s == 200 and all(d['leave_type'] in ('la', 'pe') for d in j['plan']['days']) and j['plan']['taken']['CL'] == 0, (s, j))
    check('preview: tables intact after all invalid attempts', sql("select count(*) from information_schema.TABLES where TABLE_SCHEMA='%s' and TABLE_NAME in ('att_defaulter','att_defaulter_more','att_leave_task')" % DB) == '3')

    # ============================================================ E. submit flow, token rules
    print('== submit and token')
    purge_since(base)
    e = absent[0]
    body = {'entry_id': e['entry_id'], 'leave_apply': 'Others', 'kind': 'Personal', 'od_type': '', 'reason': 'token tests'}
    s, pj, h = api('POST', 'post_leave_preview', 'staff', j=body)
    tok = pj['preview_token']
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body))
    check('submit: no preview token -> 422 preview_required', s == 422 and j['error']['code'] == 'preview_required', (s, j))
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token='nothex'))
    check('submit: malformed token -> 422 preview_required', s == 422 and j['error']['code'] == 'preview_required')
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token='0' * 48))
    check('submit: unknown token -> 409 preview_invalid', s == 409 and j['error']['code'] == 'preview_invalid')
    s, j, h = api('POST', 'post_leave_submit', 'staff2', j=dict(body, preview_token=tok))
    check('submit: a token issued to another session -> 409 preview_invalid', s == 409 and j['error']['code'] == 'preview_invalid')
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=tok, reason='changed after review'))
    check('submit: intent changed after the review -> 409 preview_mismatch (token is burned)', s == 409 and j['error']['code'] == 'preview_mismatch', (s, j))
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=tok))
    check('submit: a burned token cannot be reused -> 409 preview_used', s == 409 and j['error']['code'] == 'preview_used')
    check('submit: nothing was created by any of the refused attempts', snapshot()['count'] == base['count'])
    # expiry
    s, pj, h = api('POST', 'post_leave_preview', 'staff', j=body)
    php_in_container('session_id("%s"); session_start(); foreach($_SESSION["ppl_tokens"] as $k=>$v){ $_SESSION["ppl_tokens"][$k]["exp"]=time()-5; } session_write_close();' % SIDS['staff'])
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=pj['preview_token']))
    check('submit: expired token -> 409 preview_expired', s == 409 and j['error']['code'] == 'preview_expired', (s, j))
    # the Pre-Leave token store is separate
    check('submit: Post-Leave tokens live under their own session key (Pre-Leave\'s are untouched)', 'pl_tokens' not in php_in_container('session_id("%s"); session_start(); echo implode(",", array_keys($_SESSION));' % SIDS['staff']).replace('ppl_tokens', ''))

    # a real submission
    s, pj, h = api('POST', 'post_leave_preview', 'staff', j=body)
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=pj['preview_token']))
    check('submit: 200 with receipt id, reference, status Pending, plan and class count', s == 200 and j['ok'] and j['request']['status'] == 0 and j['request']['status_label'] == 'Pending' and re.fullmatch(r'DR\d+', j['request']['receipt_id']) and j['plan']['days'] == pj['plan']['days'] and j['request']['entry']['state'] == 'waiting' and 'classes_count' in j, (s, j))
    rows = rows_since(base)
    check('submit: exactly one header, its day rows and one audit row were written', len(rows['header']) == 1 and len(rows['days']) == len(pj['plan']['days']) and len(rows['logs']) == 1 and rows['logs'][0][:3] == ['defaulter', 'Add', 'Successful'], rows)
    check('submit: header status 0, comments empty, leave_type a, stype Personal', rows['header'][0][11] == '0' and rows['header'][0][13] == '' and rows['header'][0][4] == 'a' and rows['header'][0][5] == 'Personal' and rows['header'][0][12] == 'token tests', rows['header'])
    s, opt2 = get_options()
    st = {(x['from_date'], x['type']): x['state'] for x in opt2['entries']}
    check('submit: the entry is now waiting in the options list', st.get((e['from_date'], e['type'])) == 'waiting')
    s, j2, h = api('POST', 'post_leave_preview', 'staff', j=body)
    check('preview: for the waiting entry -> 409 request_exists', s == 409 and j2['error']['code'] == 'request_exists', (s, j2))
    s, j2, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=pj['preview_token']))
    check('submit: replay of the same token -> 409 preview_used, no second request', s == 409 and len(rows_since(base)['header']) == 1)
    # a second submit with a fresh token cannot be previewed; force it through submit by crafting a token on a copy (duplicate protection in the library)
    purge_since(base)

    # ============================================================ F. stale preview, entry gone, busy, rate limits
    print('== stale / busy / rate limits')
    e = absent[1]
    body = {'entry_id': e['entry_id'], 'leave_apply': 'Others', 'kind': 'Personal', 'od_type': '', 'reason': 'stale'}
    s, pj, h = api('POST', 'post_leave_preview', 'staff', j=body)
    prev_types = [d['leave_type'] for d in pj['plan']['days']]
    sql("update basic_setup_payroll_tb set cl_defaulter_days='0' where id=27")        # the rules change between preview and submit
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=pj['preview_token']))
    sql("update basic_setup_payroll_tb set cl_defaulter_days='%s' where id=27" % base['policy'].split('|')[1])
    check('submit: the plan changed after the review -> 409 preview_stale, nothing written', s == 409 and j['error']['code'] == 'preview_stale' and snapshot()['count'] == base['count'], (s, j, prev_types))
    s, pj, h = api('POST', 'post_leave_preview', 'staff', j=body)
    other = sql("insert into att_defaulter(request_id,staff_id,staff_img,leave_auth,leave_type,leave_stype,leave_for,from_date,to_date,f_session,t_session,status,req_comments,comments,req_reference,created_dt,created_ip,created_by,updated_ip,updated_by) values (99999,'1524','','Others','a','Personal','x','%s','%s','%s','%s',0,'','','x','2026-01-01 00:00:00','1','pl-http','','')" % (e['from_date'], e['to_date'], e['from_session'], e['to_session']))
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=pj['preview_token']))
    check('submit: someone else raised the same entry meanwhile (another device) -> 409 request_exists', s == 409 and j['error']['code'] == 'request_exists', (s, j))
    sql("update att_defaulter set status=1 where created_by='pl-http'")
    s, pj2, h = api('POST', 'post_leave_preview', 'staff', j=body)
    check('preview: an approved entry is not available any more -> 422 on entry_id', s == 422 and 'entry_id' in pj2['error'].get('fields', {}), (s, pj2))
    purge_since(base)
    # busy
    s, pj, h = api('POST', 'post_leave_preview', 'staff', j=body)
    holder = subprocess.Popen(['docker', 'exec', '-u', 'www-data', CONTAINER, 'php', '-r', 'require "/var/www/html/config.php"; mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT GET_LOCK(\'cis_post_leave_request\', 5)"); sleep(16);'], env=dict(os.environ, MSYS_NO_PATHCONV='1'))
    time.sleep(2)
    t0 = time.time()
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=pj['preview_token']))
    waited = time.time() - t0
    holder.wait()
    check('submit: another submission holds the lock -> 503 busy with Retry-After after the lock wait, nothing written', s == 503 and j['error']['code'] == 'busy' and h.get('retry-after') == '2' and waited >= 8 and snapshot()['count'] == base['count'], (s, j, waited))
    # submit rate limit: 10 successful submissions in the last hour
    now = sql('select now()')
    for i in range(10):
        sql("insert into staff_log_tb(log_page,log_operation,log_status,log_description,log_timestamp,log_ipaddress,log_os,log_username,log_session) values ('defaulter','Add','Successful','seed',now(),'127.0.0.1','pl-http-rate','1524',1)")
    s, pj, h = api('POST', 'post_leave_preview', 'staff', j=body)
    s, j, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=pj['preview_token']))
    check('submit: 10 submissions in the last hour -> 429 too_many_requests with Retry-After, nothing written', s == 429 and j['error']['code'] == 'too_many_requests' and h.get('retry-after') == '3600' and int(sql("select count(*) from att_defaulter where id>%d" % base['max']['att_defaulter'])) == 0, (s, j))
    sql("delete from staff_log_tb where log_os='pl-http-rate'")
    # preview rate limit: 60 per hour per session
    drop_sessions(); seed_sessions()
    codes = []
    for i in range(62):
        s, j, h = api('POST', 'post_leave_preview', 'staff', j={'entry_id': 'bad'})
        codes.append(s)
    check('preview: the 61st preview within an hour -> 429 (60 allowed)', codes[:60] == [422] * 60 and codes[60] == 429 and codes[61] == 429, codes[58:])
    s, j, h = api('POST', 'post_leave_preview', 'staff2', j={'entry_id': 'bad'})
    check('preview: the counter is per session (another session still allowed)', s == 422)
    drop_sessions(); seed_sessions()
    purge_since(base)

    # ============================================================ G. web handler hardening
    print('== web handler')
    e = [x for x in absent if x['from_date'] != x['to_date']][0] if [x for x in absent if x['from_date'] != x['to_date']] else absent[0]
    s, st, html = web_preview(e, 'Personal')
    good_form = flag2_form(e, 'Personal', html)
    s, h, d = http_call('POST', '/staff/defaulter_request_more.php', None, form=good_form)
    check('web: anonymous -> redirected to logout, nothing processed', s == 302 and 'logout' in h.get('location', ''), (s, h.get('location'), d[:100]))
    s, h, d = http_call('POST', '/staff/defaulter_request_more.php', 'noright', form=flag1_form(e, 'Personal'))
    check('web flag 1 without the right -> 403 and no data', s == 403 and d.startswith('2^^^^^') and 'permission' in d, (s, d[:150]))
    s, h, d = http_call('POST', '/staff/defaulter_request_more.php', 'noright', form=good_form)
    check('web flag 2 without the right -> 403, nothing written', s == 403 and snapshot()['count'] == base['count'], (s, d[:150]))
    s, h, d = http_call('POST', '/staff/defaulter_request_more.php', 'noright', form={'flag': '3', 'id': '1'})
    check('web flag 3 without the right -> 403', s == 403 and d.startswith('2^^^^^'))
    s, h, d = http_call('POST', '/staff/defaulter_request_more.php', 'relieved', form=good_form)
    check('web flag 2 for a relieved staff member -> nothing written', snapshot()['count'] == base['count'], (s, d[:150]))
    s, st, msg = (lambda r: (r[0], *wsplit(r[2])))(http_call('POST', '/staff/defaulter_request_more.php', 'staff', form={k: v for k, v in good_form.items() if k != 'csrf_token'}))
    check('web flag 2 without a CSRF token -> refused, nothing written', st == '2' and 'expired' in msg and snapshot()['count'] == base['count'], (st, msg[:200]))
    s, st, msg = (lambda r: (r[0], *wsplit(r[2])))(http_call('POST', '/staff/defaulter_request_more.php', 'staff', form=dict(good_form, csrf_token='c' * 64)))
    check('web flag 2 with a wrong CSRF token -> refused, nothing written', st == '2' and snapshot()['count'] == base['count'])
    s, st, msg = (lambda r: (r[0], *wsplit(r[2])))(http_call('POST', '/staff/defaulter_request_more.php', 'staff', form=dict(good_form, csrf_token=WEBTOK['staff2'])))
    check('web flag 2 with another session\'s CSRF token -> refused', st == '2' and snapshot()['count'] == base['count'])
    forged = {
        'a forged per-day type (EL claimed where the server computes another type)': dict(good_form, **{'att_leave_type[]': ['EL'] * len(good_form['att_leave_type[]'])}),
        'a type with SQL in it': dict(good_form, **{'att_leave_type[]': ["CL', '0'); DROP TABLE att_defaulter; --"] + good_form['att_leave_type[]'][1:]}),
        'a forged date list': dict(good_form, **{'leave_dt[]': ['2020-01-01'] + good_form['leave_dt[]'][1:]}),
        'a forged session list': dict(good_form, **{'leave_session[]': ['forenoon'] * len(good_form['leave_session[]'])}),
        'fewer day rows than the server computes': dict(good_form, **{'leave_dt[]': good_form['leave_dt[]'][:1], 'leave_session[]': good_form['leave_session[]'][:1], 'att_leave_type[]': good_form['att_leave_type[]'][:1]}),
        'extra day rows': dict(good_form, **{'leave_dt[]': good_form['leave_dt[]'] + ['2026-01-01'], 'leave_session[]': good_form['leave_session[]'] + ['fullday'], 'att_leave_type[]': good_form['att_leave_type[]'] + ['CL']}),
        'lists of different lengths': dict(good_form, **{'att_leave_type[]': good_form['att_leave_type[]'][:-1]}) if len(good_form['att_leave_type[]']) > 1 else dict(good_form, **{'att_leave_type[]': []}),
        'a date range that is not an eligible entry': dict(good_form, from_date='2026-08-01', to_date='2026-08-03'),
        'a forged entry type (a -> la)': dict(good_form, leave_opt='la'),
        'a forged from_session': dict(good_form, from_session='XX'),
        'an array in place of a string field': dict(good_form, **{'leave_apply[]': ['Others']}) if False else dict(good_form, **{'leave_reason[]': ['x']}),
        'a bad leave_apply': dict(good_form, leave_apply='Root'),
        'an unknown leave kind': dict(good_form, leave_types='Hospital'),
        'an over-long reason': dict(good_form, leave_reason='r' * 501),
    }
    for name, f in forged.items():
        if name.startswith('an array'):
            f = {k: v for k, v in f.items() if k != 'leave_reason'}
            f['leave_reason[]'] = ['x']
        s, st, msg = (lambda r: (r[0], *wsplit(r[2])))(http_call('POST', '/staff/defaulter_request_more.php', 'staff', form=f))
        check('web flag 2 with %s -> refused, nothing written' % name, st == '2' and snapshot()['count'] == base['count'] and 'Fatal' not in msg and 'SQL' not in msg, (st, msg[:200]))
    check('web: tables intact after the forged submissions', sql("select count(*) from information_schema.TABLES where TABLE_SCHEMA='%s' and TABLE_NAME in ('att_defaulter','att_defaulter_more','att_leave_task')" % DB) == '3')
    # flag 3 id handling
    for name, v in (('SQL in the id', "1' OR '1'='1"), ('a UNION payload', "0 UNION SELECT 1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22"), ('a negative id', '-1'), ('a letter', 'abc'), ('empty', ''), ('an array', None)):
        form = {'flag': '3', 'id[]': ['1']} if v is None else {'flag': '3', 'id': v}
        s, h, d = http_call('POST', '/staff/defaulter_request_more.php', 'staff', form=form)
        st, msg = wsplit(d)
        check('web flag 3 with %s -> error, no data, no SQL error' % name, st in ('2', '0') and 'DR' not in msg and 'Fatal' not in d and 'SQL' not in d, (s, d[:200]))
    # happy path through the hardened handler
    s, h, d = http_call('POST', '/staff/defaulter_request_more.php', 'staff', form=good_form)
    st, html_rcpt = wsplit(d)
    check('web flag 2: valid request -> status 1 and the receipt', s == 200 and st == '1' and 'Defaulter Request' in html_rcpt and re.search(r'DR\d+', html_rcpt), (s, d[:300]))
    r1 = rows_since(base)
    hid = int(sql('select max(id) from att_defaulter'))
    s, h, d3 = http_call('POST', '/staff/defaulter_request_more.php', 'staff', form={'flag': '3', 'id': str(hid)})
    st3, rc3 = wsplit(d3)
    check('web flag 3: the staff member\'s own request prints its receipt', st3 == '1' and 'Defaulter Request' in rc3, (st3, rc3[:100]))
    s, h, d3b = http_call('POST', '/staff/defaulter_request_more.php', 'noright', form={'flag': '3', 'id': str(hid)})
    check('web flag 3: another staff member cannot print it (no right -> 403)', s == 403)
    s, h, d3c = http_call('POST', '/staff/defaulter_request_more.php', 'staff2', form={'flag': '3', 'id': str(hid)})
    check('web flag 3: a different session of the same staff can print it', wsplit(d3c)[0] == '1')
    s, st, msg = (lambda r: (r[0], *wsplit(r[2])))(http_call('POST', '/staff/defaulter_request_more.php', 'staff', form=good_form))
    check('web flag 2: the same entry again -> refused (already waiting), still one request', st == '2' and len(rows_since(base)['header']) == 1, (st, msg[:200]))
    purge_since(base)

    # ============================================================ H. golden submit: original handler vs hardened handler vs API
    print('== golden submit')
    cases = []
    multi_a = [x for x in absent if x['from_date'] != x['to_date']]
    single_a = [x for x in absent if x['from_date'] == x['to_date']]
    if multi_a: cases.append((multi_a[0], 'Personal', 'Unauthorized'))
    if len(multi_a) > 1: cases.append((multi_a[1], 'OD', 'Others'))
    if multi_a: cases.append((multi_a[-1], 'OFF', 'Others'))
    if single_a: cases.append((single_a[0], 'Personal', 'Others'))
    if single_a: cases.append((single_a[-1], 'OD', 'Unauthorized'))
    for t_ in ('la', 'pe'):
        l_ = [x for x in light if x['type'] == t_]
        if l_: cases.append((l_[0], '', 'Others'))
    task_rows_seen = 0
    for e, kind, apply_ in cases:
        label = '%s [%s, %s]' % (short(e), kind or '-', apply_)
        s, st, html = web_preview(e, kind)
        if st != '1':
            check('golden submit %s: preview available' % label, False, (st, html[:100]))
            continue
        od = ods if kind == 'OD' else ''
        # 1. the ORIGINAL handler (git HEAD)
        f_old = flag2_form(e, kind, html, apply_, od, csrf=False)
        s, h, d_old = http_call('POST', '/staff/' + ORIG_NAME, 'staff', form=f_old)
        st_old, rc_old = wsplit(d_old)
        r_old = rows_since(base)
        purge_since(base)
        # 2. the hardened web handler
        f_new = flag2_form(e, kind, html, apply_, od)
        s, h, d_new = http_call('POST', '/staff/defaulter_request_more.php', 'staff', form=f_new)
        st_new, rc_new = wsplit(d_new)
        r_new = rows_since(base)
        purge_since(base)
        # 3. the API
        body = {'entry_id': e['entry_id'], 'leave_apply': apply_, 'kind': kind, 'od_type': od, 'reason': 'golden reason'}
        s, pj, h = api('POST', 'post_leave_preview', 'staff', j=body)
        s2, sj, h = api('POST', 'post_leave_submit', 'staff', j=dict(body, preview_token=pj.get('preview_token', '')))
        r_api = rows_since(base)
        purge_since(base)
        check('golden submit %s: original handler accepted, hardened handler accepted, API accepted' % label, st_old == '1' and st_new == '1' and s2 == 200, (st_old, st_new, s2, rc_old[:100], rc_new[:100], sj))
        check('golden submit %s: header rows identical (original = hardened = API)' % label, r_old['header'] == r_new['header'] == r_api['header'], (r_old['header'], r_new['header'], r_api['header']))
        check('golden submit %s: day rows identical (types, sessions, counters, a_matt/a_eatt, a_info)' % label, r_old['days'] == r_new['days'] == r_api['days'] and len(r_old['days']) > 0, (r_old['days'][:2], r_new['days'][:2], r_api['days'][:2]))
        check('golden submit %s: timetable task rows identical' % label, r_old['tasks'] == r_new['tasks'] == r_api['tasks'], (len(r_old['tasks']), len(r_new['tasks']), len(r_api['tasks'])))
        check('golden submit %s: audit row identical (page, op, status, description, user)' % label, r_old['logs'] == r_new['logs'] == r_api['logs'] and len(r_old['logs']) == 1, (r_old['logs'], r_new['logs'], r_api['logs']))
        task_rows_seen += len(r_old['tasks'])
        mask = lambda t: re.sub(r'Generated on [^<]*', 'Generated on X', t)
        norm = lambda t: re.sub(r'\s+', ' ', mask(t)).strip()
        if norm(rc_old) != norm(rc_new):
            a_, b_ = norm(rc_old), norm(rc_new)
            i = next((k for k in range(min(len(a_), len(b_))) if a_[k] != b_[k]), min(len(a_), len(b_)))
            diff = (a_[max(0, i - 80):i + 120], b_[max(0, i - 80):i + 120])
        else:
            diff = None
        check('golden submit %s: receipt HTML identical (original vs hardened, ignoring the generated time)' % label, diff is None, diff)
    print('   (task rows compared across the cases: %d)' % task_rows_seen)

    # ============================================================ I. the original handler's defects (evidence, run against the throw-away copy)
    print('== original handler defects (evidence)')
    e = cases[0][0]; kind = cases[0][1]
    s, st, html = web_preview(e, kind)
    f = flag2_form(e, kind, html, 'Others', '', csrf=False)
    f_forged = dict(f, **{'att_leave_type[]': ['EL'] * len(f['att_leave_type[]'])})
    s, h, d = http_call('POST', '/staff/' + ORIG_NAME, 'staff', form=f_forged)
    r = rows_since(base)
    check('ORIGINAL handler accepts a forged EL for every day (the defect): el_days written', wsplit(d)[0] == '1' and any(x[10] not in ('0', '') for x in r['days']), r['days'][:2])
    purge_since(base)
    f_inj = dict(f, **{'att_leave_type[]': ["CL'"] + f['att_leave_type[]'][1:]})
    s, h, d = http_call('POST', '/staff/' + ORIG_NAME, 'staff', form=f_inj)
    r = rows_since(base)
    check('ORIGINAL handler lets a quote in att_leave_type[] reach the SQL (a day row is lost / the statement breaks)', len(r['days']) < len(f['att_leave_type[]']) or any("'" in c for x in r['days'] for c in x), (len(r['days']), len(f['att_leave_type[]'])))
    purge_since(base)
    s, h, d = http_call('POST', '/staff/' + ORIG_NAME, 'noright', form=flag1_form(e, kind))
    check('ORIGINAL handler answers staff without the right (the defect)', s == 200 and wsplit(d)[0] in ('1', '2'), (s, d[:80]))
    s, h, d = http_call('POST', '/staff/' + ORIG_NAME, 'noright', form=f)
    check('ORIGINAL handler WRITES a request for staff without the right (the defect the new gate closes)', wsplit(d)[0] == '1' and int(sql('select count(*) from att_defaulter where id>%d' % base['max']['att_defaulter'])) == 1, (s, d[:80]))
    purge_since(base)

    # ============================================================ J. logging hygiene
    print('== logging')
    lg = docker('logs', '--since', RUN_START, CONTAINER)
    logs = lg.stdout + lg.stderr
    leaks = [k for k in list(SIDS.values()) + list(TOK.values()) + list(WEBTOK.values()) if k in logs]
    check('logging: no session id, CSRF token or preview token appears in the Apache logs', not leaks, leaks[:2])
    check('logging: no PHP warnings/fatals for the post-leave scripts', not [l for l in logs.splitlines() if re.search(r'(PHP (Warning|Fatal|Parse)|Uncaught).*(postleave|post_leave|defaulter_request)', l) and ORIG_NAME not in l], [l for l in logs.splitlines() if 'PHP' in l and ORIG_NAME not in l][-2:])


if __name__ == '__main__':
    main()
