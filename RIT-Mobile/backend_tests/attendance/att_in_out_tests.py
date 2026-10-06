"""
Attendance IN/OUT (mobile_api/staff_attendance.php): local test against the DISPOSABLE database / container only.
Seeds tagged punch rows (tmmm = 'attio-test') and one tagged leave row for the local test staff 10024 (bio id 102062), calls the real
endpoint over HTTP with a seeded session, compares with the web engine's rule (first punch = IN, latest punch >= IN + 10 min = OUT),
then removes everything it created and verifies row counts and auto-increment counters are back.
"""
import http.client, json, os, subprocess, sys

DB = 'cisapp_notif_test'
assert DB.endswith('_test')
MYSQL = 'C:/xampp/mysql/bin/mysql.exe'
CONTAINER = 'cis-notif-test'
SID = 'zattiostaff00000000000001'
SID2 = 'zattioother00000000000001'
passed, failed = 0, []
TAG = 'attio-test'
BIO = '102062'
TABLE = 'punchtimedetails_20263'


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


def seed_sessions():
    php = ('foreach(array("%s"=>array("stclgusername_login"=>"10024","stclguserid_login"=>"1524","stclgusername_session_id"=>"1"),'
           '"%s"=>array("stclgusername_login"=>"10002","stclguserid_login"=>"1502","stclgusername_session_id"=>"1")) as $s=>$d){ session_id($s); session_start(); $_SESSION=$d; session_write_close(); }') % (SID, SID2)
    subprocess.run(['docker', 'exec', '-u', 'www-data', CONTAINER, 'php', '-r', php], capture_output=True, env=dict(os.environ, MSYS_NO_PATHCONV='1'))


def drop_sessions():
    for s in (SID, SID2):
        subprocess.run(['docker', 'exec', CONTAINER, 'rm', '-f', '/var/www/html/storage/sessions/sess_' + s], capture_output=True, env=dict(os.environ, MSYS_NO_PATHCONV='1'))


def get(path, sid=SID):
    c = http.client.HTTPConnection('127.0.0.1', 8099, timeout=120)
    c.request('GET', path, headers={'Cookie': 'PHPSESSID=' + sid} if sid else {})
    r = c.getresponse()
    d = r.read().decode()
    try:
        return r.status, json.loads(d)
    except Exception:
        return r.status, {'raw': d[:200]}


def punch(day, hhmmss, n=1):
    for _ in range(n):
        sql("insert into %s(ptid,tktno,hhmm,tmmm,hh_mm,flag,p_date,sno,in_out) values ('%s','%s','','%s','','19','%s %s',0,'')" % (TABLE, TAG, BIO, TAG, day, hhmmss))


def counts():
    return [sql('select count(*) from ' + t) for t in (TABLE, 'att_leave_request', 'att_leave_request_more')]


def ai():
    return [sql("select AUTO_INCREMENT from information_schema.TABLES where TABLE_SCHEMA='%s' and TABLE_NAME='%s'" % (DB, t)) for t in (TABLE, 'att_leave_request_more')]


def day_of(j, d):
    return next((x for x in j.get('days', []) if x.get('date') == d), None)


def main():
    base_counts, base_ai = counts(), ai()
    seed_sessions()
    try:
        # the seeded days must start free of test data and of real punches
        for d in ('2026-10-01', '2026-10-02', '2026-10-03', '2026-10-05', '2026-10-06', '2026-09-29', '2026-09-30'):
            assert sql("select count(*) from %s where tktno in ('%s','0%s') and p_date like '%s%%'" % (TABLE, BIO, BIO, d)) == '0', 'real punches on ' + d
        punch('2026-10-01', '09:02:11')                                               # IN only
        punch('2026-10-02', '18:14:03')                                               # one punch late in the day
        punch('2026-10-03', '09:02:11'); punch('2026-10-03', '17:10:40')              # IN + OUT
        for t in ('08:55:00', '09:00:30', '12:30:00', '17:05:00', '17:20:09'): punch('2026-10-05', t)   # many punches
        punch('2026-10-06', '09:02:11', 2); punch('2026-10-06', '17:30:00', 2)       # duplicate device rows
        # approved leave (a correction layered over attendance) on an absent working day
        sql("insert into att_leave_request(request_id,staff_id,staff_img,leave_for,from_date,to_date,l_session,leave_type,status,reason_for,comments,req_comments,req_reference,created_dt,created_ip,created_by,updated_ip,updated_by) values (99991,'1524','','lessone','2026-09-30','2026-09-30','','Personal',1,'t','','','x',now(),'1','%s','','')" % TAG)
        rid = sql("select max(id) from att_leave_request where created_by='%s'" % TAG)
        sql("insert into att_leave_request_more(request_id,staff_id,req_date,r_session,r_att,m_att,cl_days,el_days,od_days,lop_days,off_days,status,created_dt,created_ip,created_by,updated_ip,updated_by) values (%s,'1524','2026-09-30','fullday','CL','CL','1','0','0','0','0',1,now(),'1','%s','','')" % (rid, TAG))

        s, j = get('/mobile_api/staff_attendance.php?m1=2026-09-28&m2=2026-10-08')
        check('endpoint answers 200 with days', s == 200 and j.get('ok') is True and j.get('days'), (s, str(j)[:200]))
        d = day_of(j, '2026-10-01')
        check('IN only: in 09:02, out empty, status label present', d and d['in'] == '09:02 am' and d['out'] is None and d['status_label'] != '', d)
        d = day_of(j, '2026-10-02')
        check('a single punch is the IN (the web rule has no OUT without an earlier IN): in 06:14 pm, out empty', d and d['in'] == '06:14 pm' and d['out'] is None, d)
        d = day_of(j, '2026-10-03')
        check('IN + OUT: 09:02 am / 05:10 pm', d and d['in'] == '09:02 am' and d['out'] == '05:10 pm', d)
        check('IN + OUT: status word is "Present"-based (both halves)', d and 'Present' in d['status_label'] or 'Late' in d['status_label'], d)
        d = day_of(j, '2026-10-05')
        check('multiple punches: IN = first (08:55 am), OUT = latest at least 10 min later (05:20 pm); middle punches ignored', d and d['in'] == '08:55 am' and d['out'] == '05:20 pm', d)
        d = day_of(j, '2026-10-06')
        check('duplicate device rows: same IN/OUT as a single pair (09:02 am / 05:30 pm)', d and d['in'] == '09:02 am' and d['out'] == '05:30 pm', d)
        d = day_of(j, '2026-09-29')
        check('absent working day: no punches, label Absent', d and d['in'] is None and d['out'] is None and d['status_label'] == 'Absent', d)
        d = day_of(j, '2026-09-30')
        check('approved leave overlay: label Leave, no punches (status comes from the server)', d and d['status_label'] == 'Leave' and d['in'] is None and d['out'] is None, d)
        d = day_of(j, '2026-10-04')
        check('Sunday holiday: label Holiday', d and d['status_label'] == 'Holiday', d)
        fut = [x for x in j['days'] if x.get('future')]
        check('future days carry no label and no punch times', all(x['status_label'] == '' and x['in'] is None and x['out'] is None for x in fut) or not fut, fut[:1])
        check('existing fields are unchanged (status, forenoon, afternoon, note, totals)', all(k in d for k in ('status', 'forenoon', 'afternoon', 'note', 'holiday')) and 'totals' in j and 'legend' in j)

        # the staff identity comes from the session only
        s2, j2 = get('/mobile_api/staff_attendance.php?m1=2026-10-01&m2=2026-10-03&staff_id=1502&sid=1502&pk=1502')
        d1 = day_of(j2, '2026-10-03')
        check('extra staff_id/pk parameters are ignored: the session owner\'s own punches are returned', s2 == 200 and d1 and d1['in'] == '09:02 am', (s2, d1))
        s3, j3 = get('/mobile_api/staff_attendance.php?m1=2026-10-01&m2=2026-10-03', SID2)
        d3 = day_of(j3, '2026-10-03') if s3 == 200 else None
        check('another staff member never sees these punches', s3 != 200 or (d3 and d3['in'] != '09:02 am'), (s3, d3))
        s4, j4 = get('/mobile_api/staff_attendance.php', None)
        check('no session -> 401', s4 == 401, s4)
        s5, j5 = get('/mobile_api/staff_attendance.php?m1=bad&m2=2026-10-03')
        check('bad period -> 422', s5 == 422, s5)
    finally:
        sql("delete from %s where tmmm='%s'" % (TABLE, TAG))
        sql("delete from att_leave_request_more where created_by='%s'" % TAG)
        sql("delete from att_leave_request where created_by='%s'" % TAG)
        sql("alter table %s auto_increment=%s" % (TABLE, base_ai[0]))
        sql("alter table att_leave_request_more auto_increment=%s" % base_ai[1])
        drop_sessions()
        check('cleanup: row counts restored', counts() == base_counts, (counts(), base_counts))
        check('cleanup: auto-increment counters restored', ai() == base_ai, (ai(), base_ai))
    print('\nRESULT: %d passed, %d failed' % (passed, len(failed)))
    if failed:
        print('FAILED:', ' | '.join(failed))
    sys.exit(1 if failed else 0)


if __name__ == '__main__':
    main()
