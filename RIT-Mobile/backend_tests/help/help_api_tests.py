"""
mobile_api/staff_help.php over HTTP against the LOCAL test container / disposable database (read-only endpoint; the one web page view it makes
adds a 'View' audit row which this script deletes again). Checks: 401/403/405, content equal to the web Help page text, no HTML in the response,
the page's right is enforced, and that the tables are unchanged.
"""
import html, http.client, json, os, re, subprocess, sys

DB = 'cisapp_notif_test'
assert DB.endswith('_test')
MYSQL = 'C:/xampp/mysql/bin/mysql.exe'
CONTAINER = 'cis-notif-test'
S_OK, S_NORIGHT, S_ADMIN = 'zhelpstaff000000000000001', 'zhelpnoright0000000000001', 'zhelpadmin00000000000001'
passed, failed = 0, []


def sql(q):
    r = subprocess.run([MYSQL, '-u', 'root', DB, '-N', '-B', '-e', "SET SESSION sql_mode=''; " + q], capture_output=True, text=True)
    if r.returncode:
        raise RuntimeError(r.stderr)
    return r.stdout.strip()


def check(name, cond, detail=''):
    global passed
    if cond:
        passed += 1
        print('PASS', name)
    else:
        failed.append(name)
        print('FAIL', name, '->', str(detail)[:400])


def seed():
    php = ('foreach(array("%s"=>array("stclgusername_login"=>"10024","stclguserid_login"=>"1524","stclgusername_session_id"=>"1"),'
           '"%s"=>array("stclgusername_login"=>"10002","stclguserid_login"=>"1502","stclgusername_session_id"=>"1"),'
           '"%s"=>array("empusername_login"=>"claudetest","empuserid_login"=>"131","empuserauth_login"=>"Global")) as $s=>$d){ session_id($s); session_start(); $_SESSION=$d; session_write_close(); }') % (S_OK, S_NORIGHT, S_ADMIN)
    subprocess.run(['docker', 'exec', '-u', 'www-data', CONTAINER, 'php', '-r', php], capture_output=True, env=dict(os.environ, MSYS_NO_PATHCONV='1'))


def unseed():
    for s in (S_OK, S_NORIGHT, S_ADMIN):
        subprocess.run(['docker', 'exec', CONTAINER, 'rm', '-f', '/var/www/html/storage/sessions/sess_' + s], capture_output=True, env=dict(os.environ, MSYS_NO_PATHCONV='1'))


def get(path, sid=None, method='GET'):
    c = http.client.HTTPConnection('127.0.0.1', 8099, timeout=60)
    c.request(method, path, headers={'Cookie': 'PHPSESSID=' + sid} if sid else {})
    r = c.getresponse()
    d = r.read().decode('utf-8', 'replace')
    return r.status, {k.lower(): v for k, v in r.getheaders()}, d


def norm(s):
    return re.sub(r'\s+', ' ', html.unescape(s).replace('\xa0', ' ')).strip()


def main():
    seed()
    base_pages = sql('select md5(group_concat(page_content order by id)), count(*), max(updated_dt) from pages_tb')
    base_log = sql('select count(*), max(id) from staff_log_tb')
    try:
        s, h, d = get('/mobile_api/staff_help.php')
        check('anonymous -> 401', s == 401 and json.loads(d)['error']['code'] == 'unauthenticated', (s, d[:100]))
        s, h, d = get('/mobile_api/staff_help.php', S_ADMIN)
        check('admin session -> 403 (staff only)', s == 403, (s, d[:100]))
        s, h, d = get('/mobile_api/staff_help.php', S_NORIGHT)
        rights = sql("select count(*) from admin_staff_authentication_tb where menu_id=3 and staff_id=1502 and del=1 and authentication=1")
        check('staff without the Help right (verified in the rights table) -> 403 forbidden, like the web page', rights == '0' and s == 403 and json.loads(d)['error']['code'] == 'forbidden', (rights, s, d[:100]))
        s, h, d = get('/mobile_api/staff_help.php', S_OK, 'POST')
        check('POST -> 405 (read-only endpoint)', s == 405, s)
        s, h, d = get('/mobile_api/staff_help.php', S_OK)
        j = json.loads(d) if s == 200 else {}
        check('staff with the right -> 200 ok with title, blocks, updated', s == 200 and j.get('ok') is True and j.get('title') and isinstance(j.get('blocks'), list) and j['blocks'] and 'updated' in j, (s, d[:200]))
        check('JSON response, no HTML anywhere in it', 'application/json' in h.get('content-type', '') and not re.search(r'</?[a-z][a-z0-9]*[\s>]', d), d[:200])
        api_text = norm(' '.join(''.join(r['t'] for r in b['runs']) for b in j['blocks']))
        raw = sql("select page_content from pages_tb where id=1").replace('\\n', ' ')
        web_text = norm(re.sub(r'<[^>]+>', ' ', raw))
        check('the app text equals the text of the HTML the web page prints (pages_tb id=1)', api_text == web_text, (api_text[:120], web_text[:120]))
        kinds = {b['type'] for b in j['blocks']}
        check('blocks use only the known types', kinds <= {'heading', 'paragraph', 'bullet', 'number'}, kinds)
        # the web page itself still renders the same content for the same staff member
        s, h, w = get('/staff/help.php', S_OK)
        wtxt = norm(re.sub(r'<[^>]+>', ' ', re.sub(r'(?s)<(script|style).*?</\1>', ' ', w)))
        check('web Help page (unchanged) still shows that content', s == 200 and api_text[:80] in wtxt and api_text[-60:] in wtxt, (s, api_text[:60]))
        # content changes are picked up from the same row the web uses (temporary change, restored)
        orig = sql("select hex(page_content) from pages_tb where id=1")
        try:
            sql("update pages_tb set page_content='<h3>Temp</h3><p>Hello <a href=\"https://rit.example/x\">link</a></p><script>alert(1)</script>' where id=1")
            s, h, d = get('/mobile_api/staff_help.php', S_OK)
            jj = json.loads(d)
            check('edited content is served live (heading + paragraph + safe link, script dropped)', [b['type'] for b in jj['blocks']] == ['heading', 'paragraph'] and 'alert' not in d and any(r.get('href') == 'https://rit.example/x' for r in jj['blocks'][1]['runs']), d[:300])
            sql("update pages_tb set page_content='' where id=1")
            s, h, d = get('/mobile_api/staff_help.php', S_OK)
            check('empty content -> 200 with an empty block list', s == 200 and json.loads(d)['blocks'] == [], d[:200])
        finally:
            sql("update pages_tb set page_content=unhex('%s') where id=1" % orig)
    finally:
        sql("delete from staff_log_tb where id>%s" % base_log.split('\t')[1])
        sql("alter table staff_log_tb auto_increment=%d" % (int(base_log.split('\t')[1]) + 1))
        unseed()
        check('cleanup: pages_tb content restored byte for byte (md5 equal)', sql('select md5(group_concat(page_content order by id)), count(*), max(updated_dt) from pages_tb') == base_pages)
        check('cleanup: log table back to its baseline', sql('select count(*), max(id) from staff_log_tb') == base_log, (sql('select count(*), max(id) from staff_log_tb'), base_log))
    print('\nRESULT: %d passed, %d failed' % (passed, len(failed)))
    if failed:
        print('FAILED:', ' | '.join(failed))
    sys.exit(1 if failed else 0)


if __name__ == '__main__':
    main()
