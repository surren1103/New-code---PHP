<?PHP
/*
 * Post-Leave Phase A: library tests (staff_postleave_lib.php). Run INSIDE the local test container against the DISPOSABLE database:
 *     php pl_unit_tests.php                 all tests
 *     php pl_unit_tests.php child <n>       one concurrent submission (used by the concurrency test)
 * The attendance / balance / class engines are replaced by deterministic fakes ($deps) so every rule can be exercised with exact
 * data; the database parts (clash checks, request numbers, rows written, clean-up, lock) run against the real MyISAM tables.
 * Everything it creates is tagged created_by='pl-test' (or log_os 'pl-test*') and removed again; the run verifies the tables and
 * their auto-increment counters are back to the starting state. Refuses to run unless the database name ends in _test.
 */
chdir('/var/www/html');
require 'config.php';
date_default_timezone_set(ADMIN_TIME_ZONE);
require 'staff_postleave_lib.php';
$db = $GLOBALS['__CIS_MYSQLI'];
if (!preg_match('/_test$/', $db_name)) { fwrite(STDERR, "refusing to run against $db_name\n"); exit(2); }
mysqli_query($db, "SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");   // the writes must also work in strict mode

$pass = 0; $fail = 0; $failed = array();
function t($name, $cond, $detail = '')
{
    global $pass, $fail, $failed;
    if ($cond) { $pass++; echo "PASS $name\n"; }
    else { $fail++; $failed[] = $name; echo "FAIL $name  -> " . (is_string($detail) ? $detail : json_encode($detail)) . "\n"; }
}
function one($sql, $types = '', $params = array()) { global $db; $r = cis_leave_q($db, $sql, $types, $params); return $r ? array_values($r[0])[0] : null; }
function rows($sql, $types = '', $params = array())
{
    global $db;
    $out = array();
    foreach (cis_leave_q($db, $sql, $types, $params) as $r) { foreach ($r as $k => $v) $r[$k] = $v === null ? null : (string)$v; $out[] = $r; }
    return $out;
}
function x($sql, $types = '', $params = array()) { global $db; return cis_leave_x($db, $sql, $types, $params); }

const TAG = 'pl-test';
$TABLES = array('att_defaulter', 'att_defaulter_more', 'att_leave_task', 'att_leave_request', 'att_leave_request_more', 'att_permission_request', 'staff_log_tb');
function counts() { global $TABLES; $o = array(); foreach ($TABLES as $tb) $o[$tb] = (int)one("SELECT COUNT(*) FROM $tb"); return $o; }
function auto_inc() { global $TABLES; $o = array(); foreach ($TABLES as $tb) $o[$tb] = (int)one('SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', 's', array($tb)); return $o; }
function cleanup()
{
    foreach (array('att_defaulter', 'att_defaulter_more', 'att_leave_task', 'att_leave_request_more', 'att_permission_request') as $tb) x("DELETE FROM $tb WHERE created_by=?", 's', array(TAG));
    x('DELETE FROM staff_log_tb WHERE log_os LIKE "pl-test%"');
}

/* ------------------------------------------------------------------ the fake engines */
$TODAY = '2026-11-17';                                   // a Tuesday
$TS = strtotime($TODAY . ' 18:00:00');
$SC = array();
$POL = null;
function sc_reset()
{
    global $SC;
    $SC = array('att' => array(), 'cal' => array(), 'classes' => array(), 'queried' => array(), 'fail_classes_on' => null,
        'avail' => array('a_cl' => 5, 'a_el' => 5, 'a_od' => 5, 'a_off' => 5, 'm_cl' => 0, 'm_el' => 0, 'm_od' => 0, 'm_off' => 0));
}
function sc_working($d) { global $SC; if (isset($SC['cal'][$d])) return $SC['cal'][$d]; return date('N', strtotime($d)) == 7 ? 'h' : 'w'; }   // Monday-Saturday
function sc_att($d)
{
    global $SC;
    if (isset($SC['att'][$d])) { $a = $SC['att'][$d]; }
    else $a = array();
    $w = sc_working($d);
    $a = array_merge(array('s' => $w, 'm' => $w == 'w' ? 'p' : 'h', 'e' => $w == 'w' ? 'p' : 'h', 'time' => array(1 => '09:00:00', 2 => '17:00:00'), 'mt' => '09:01', 'et' => '16:58'), $a);
    return $a;
}
function deps()
{
    return array(
        'attendance' => function ($pk, $code, $d, $lp) { global $SC; $SC['queried'][] = $d; return sc_att($d); },
        'attendance_time' => function ($pk, $code, $d, $lp) { return array(32400, 45000, 46800, 61200, sc_working($d)); },
        'available' => function ($pk, $d, $lp) { global $SC; return $SC['avail']; },
        'policy' => function ($staff) { global $POL; return $POL ?: lp(); },
        'classes' => function ($db, $pk, $d, $session) {
            global $SC;
            if ($SC['fail_classes_on'] === $d) throw new RuntimeException('forced failure');
            $out = array();
            foreach ($SC['classes'][$d] ?? array() as $i => $c) $out[] = $c;
            return $out;
        });
}
function klass($n) { return array('subject' => 'Subj' . $n, 'detail' => 'III B.E - CSE', 'from' => '09:00 am', 'to' => '09:50 am', 'course_id' => 70 + $n, 'current_year' => '3', 'subject_id' => 'S' . $n, 'period' => (string)$n, 'from_raw' => '09:00:00', 'to_raw' => '09:50:00'); }

$staff = cis_leave_staff($db, '10024');
$PK = (int)$staff['id'];
$LP0 = cis_leave_policy($staff);
function lp($apply = 20, $over = array())
{
    global $LP0;
    $l = $LP0;
    $l['defaulter_apply'] = $apply;
    $l['max_leave'] = 0; $l['min_el'] = 3; $l['max_el'] = 3;
    $o = array('inc_leave_holiday' => 1, 'inc_od_holiday' => 1, 'inc_el_holiday' => 1, 'inc_off_holiday' => 1, 'inc_lr_holiday' => 1, 'allow_leave' => 3, 'allow_off' => 3, 'cl_defaulter_days' => 45, 'el_defaulter_days' => 0, 'od_defaulter_days' => 45, 'day_type' => 0);
    foreach ($over as $k => $v) { if (array_key_exists($k, $l) && $k !== 'o') $l[$k] = $v; else $o[$k] = $v; }
    $l['o'] = array_merge($l['o'], $o);
    $l['od_type'] = $over['od_type'] ?? 'Official,Training';
    return $l;
}
function mk($from, $fs, $to, $tsn, $type = 'a')
{
    global $PK;
    $e = array('from_date' => $from, 'from_session' => $fs, 'to_date' => $to, 'to_session' => $tsn, 'type' => $type, 'state' => 'open', 'request_pk' => null);
    $e['entry_id'] = cis_pl_entry_id($PK, $e);
    return $e;
}
function nrm($e, $kind = 'Personal', $od = '', $apply = 'Others', $reason = 'r', $lpx = null)
{
    global $staff;
    $v = cis_pl_validate($staff, $lpx ?: lp(), $e, array('leave_apply' => $apply, 'kind' => $e['type'] == 'a' ? $kind : '', 'od_type' => $od, 'reason' => $reason), false);
    return $v['norm'];
}
function plan_of($e, $kind = 'Personal', $od = '', $lpx = null)
{
    global $db, $staff, $TS;
    $lpx = $lpx ?: lp();
    return cis_pl_plan($db, $staff, $lpx, $e, nrm($e, $kind, $od, 'Others', 'r', $lpx), $TS, deps());
}
function types_of($p) { $o = array(); foreach ($p['days'] as $d) $o[] = $d['type']; return $o; }
function sess_of($p) { $o = array(); foreach ($p['days'] as $d) $o[] = $d['session']; return $o; }
function entries($lpx = null) { global $db, $staff, $TS; return cis_pl_entries($db, $staff, $lpx ?: lp(), $TS, deps()); }
function tup($e) { return $e['from_date'] . ' ' . $e['from_session'] . ' > ' . $e['to_date'] . ' ' . $e['to_session'] . ' ' . $e['type']; }
function tups($l) { return array_map('tup', $l); }
function ctx($n = 0, $over = array())
{
    global $TS;
    return array_merge(array('ip' => '127.0.0.1', 'user' => TAG, 'now' => date('Y-m-d H:i:s', $TS + 7200 * $n), 'ts' => $TS, 'log_session' => 1, 'agent' => 'pl-test'), $over);
}
function submit($e, $kind = 'Personal', $od = '', $apply = 'Others', $reason = 'because', $n = 0, $over = array(), $fp = null)
{
    global $db;
    return cis_pl_submit($db, '10024', $e['entry_id'], array('leave_apply' => $apply, 'kind' => $e['type'] == 'a' ? $kind : '', 'od_type' => $od, 'reason' => $reason), ctx($n, $over), $fp, deps());
}
/** Seeds one att_defaulter header (status/ del as given) and returns its id. */
function seed_header($e, $status = 0, $del = 1, $staff_pk = null, $tsn = null)
{
    global $PK;
    return x('INSERT INTO att_defaulter(request_id, staff_id, staff_img, leave_auth, leave_type, leave_stype, leave_for, from_date, to_date, f_session, t_session, status, req_comments, comments, req_reference, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES (9000, ?, "", "Others", ?, "", "lessone", ?, ?, ?, ?, ?, "", "", "seed", "2026-11-17 10:00:00", "127.0.0.1", ?, "", "", ?)',
        'ssssssisi', array((string)($staff_pk ?? $PK), $e['type'], $e['from_date'], $e['to_date'], $e['from_session'], $tsn ?? $e['to_session'], $status, TAG, $del));
}
function seed_day($date, $session, $status = 0, $del = 1, $staff_pk = null)
{
    global $PK;
    return x('INSERT INTO att_defaulter_more(request_id, staff_id, req_date, r_session, a_info, a_matt, a_eatt, m_att, e_att, cl_days, el_days, od_days, lop_days, off_days, h_days, comments, status, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES (9000, ?, ?, ?, "", "", "", "", "", "0", "0", "0", "0", "0", "0", "", ?, "2026-11-17 10:00:00", "127.0.0.1", ?, "", "", ?)',
        'sssisi', array((string)($staff_pk ?? $PK), $date, $session, $status, TAG, $del));
}
function seed_leave($date, $session, $status = 0, $del = 1)
{
    global $PK;
    return x('INSERT INTO att_leave_request_more(request_id, staff_id, req_date, r_session, r_att, m_att, cl_days, el_days, od_days, lop_days, off_days, status, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES (9000, ?, ?, ?, "CL", "CL", "1", "0", "0", "0", "0", ?, "2026-11-17 10:00:00", "127.0.0.1", ?, "", "", ?)',
        'sssisi', array((string)$PK, $date, $session, $status, TAG, $del));
}
function seed_perm($from, $to, $status = 0, $del = 1)
{
    global $PK;
    return x('INSERT INTO att_permission_request(request_id, staff_id, staff_img, from_date, to_date, p_type, status, comments, req_reference, created_dt, created_ip, created_by, updated_ip, updated_by, del) VALUES (9000, ?, "", ?, ?, "", ?, "", "seed", "2026-11-17 10:00:00", "127.0.0.1", ?, "", "", ?)',
        'sssisi', array((string)$PK, $from, $to, $status, TAG, $del));
}
function lock_free() { return (int)one('SELECT IS_FREE_LOCK(?)', 's', array(CIS_PL_LOCK)) === 1; }

/* ------------------------------------------------------------------ concurrency worker */
$mode = $argv[1] ?? 'all';
sc_reset();
function scenario_main()
{
    global $SC;
    sc_reset();
    $SC['att']['2026-11-04'] = array('m' => 'a', 'e' => 'a');                                     // E1 one absent day
    $SC['att']['2026-11-06'] = array('m' => 'a', 'e' => 'a');                                     // E2 Fri .. Mon with a holiday between
    $SC['att']['2026-11-07'] = array('m' => 'a', 'e' => 'a');
    $SC['att']['2026-11-08'] = array('s' => 'h', 'm' => 'a', 'e' => 'a');                          // Sunday: holiday, bridged
    $SC['att']['2026-11-09'] = array('m' => 'a', 'e' => 'a');
    $SC['att']['2026-11-10'] = array('m' => 'p', 'e' => 'a');                                     // E3 afternoon absent
    $SC['att']['2026-11-11'] = array('m' => 'la', 'e' => 'p');                                    // E4 late
    $SC['att']['2026-11-12'] = array('m' => 'pe', 'e' => 'pe');                                   // E5 permission
    $SC['att']['2026-11-13'] = array('m' => 'a', 'e' => 'p');                                     // E6 forenoon absent
    $SC['att']['2026-11-17'] = array('m' => 'a', 'e' => 'a');                                     // today: the run in progress is never listed
    for ($d = 1; $d <= 6; $d++) $SC['classes']['2026-11-1' . $d] = array(klass($d), klass($d + 1));
    foreach (array('2026-11-04', '2026-11-06', '2026-11-07', '2026-11-09', '2026-11-10', '2026-11-11', '2026-11-12', '2026-11-13') as $d) $SC['classes'][$d] = array(klass(1), klass(2));
}
if ($mode === 'child') {
    scenario_main();
    $list = entries();
    $which = $argv[2];
    $e = null;
    foreach ($list as $c) if (tup($c) === $which) $e = $c;
    if (!$e) { echo json_encode(array('ok' => false, 'code' => 'missing')) . "\n"; exit(0); }
    $r = submit($e, 'Personal', '', 'Others', 'child', (int)($argv[3] ?? 0));
    echo json_encode(array('ok' => $r['ok'], 'id' => $r['request_pk'] ?? null, 'no' => $r['request_id'] ?? null, 'code' => $r['code'] ?? null)) . "\n";
    exit(0);
}

cleanup();
$BASE_COUNTS = counts();
$BASE_AI = auto_inc();
$BASE_JOIN = one('SELECT joined_date FROM staff_profile_tb WHERE id=?', 'i', array($PK));

/* ================================================================== 1. entry list */
echo "== entry list\n";
scenario_main();
$L = entries();
$exp = array('2026-11-04 FN > 2026-11-04 AN a', '2026-11-06 FN > 2026-11-09 AN a', '2026-11-10 AN > 2026-11-10 AN a', '2026-11-11 FN > 2026-11-11 FN la', '2026-11-12 FN > 2026-11-12 AN pe', '2026-11-13 FN > 2026-11-13 FN a');
$got = array_map(function ($s) { return $s; }, tups($L));
$exp = array_map(function ($s) { return preg_replace('/^(\S+) (\S+) > (\S+) (\S+) (\S+)$/', '$1 $2 > $3 $4 $5', $s); }, $exp);
t('entries: absent day, holiday-bridged run, half-day, late, permission', $got === $exp, $got);
t('entries: every entry has an opaque 32-hex id, all different', count(array_unique(array_column($L, 'entry_id'))) === count($L) && !array_filter($L, function ($e) { return !preg_match('/^[0-9a-f]{32}$/', $e['entry_id']); }));
t('entries: all open, no request id', !array_filter($L, function ($e) { return $e['state'] !== 'open' || $e['request_pk'] !== null; }));
t('entries: the run still in progress on the last day (today) is never listed', !array_filter($L, function ($e) { return $e['to_date'] === '2026-11-17'; }));
t('entries: nothing outside the scanned window (apply=20 -> from 2026-10-28)', !array_filter($L, function ($e) { return $e['from_date'] < '2026-10-28'; }));
t('entries: repeat call returns identical ids (deterministic)', array_column(entries(), 'entry_id') === array_column($L, 'entry_id'));
$E = array();
foreach ($L as $e) $E[$e['from_date'] . ($e['type'])] = $e;
$e1 = $E['2026-11-04a']; $e2 = $E['2026-11-06a']; $e3 = $E['2026-11-10a']; $e4 = $E['2026-11-11la']; $e5 = $E['2026-11-12pe']; $e6 = $E['2026-11-13a'];
t('entry id depends on staff, dates, sessions and type', cis_pl_entry_id($PK, $e1) === $e1['entry_id'] && cis_pl_entry_id($PK + 1, $e1) !== $e1['entry_id'] && cis_pl_entry_id($PK, array_merge($e1, array('type' => 'la'))) !== $e1['entry_id'] && cis_pl_entry_id($PK, array_merge($e1, array('to_session' => 'FN'))) !== $e1['entry_id']);
t('find_entry: known id', cis_pl_find_entry($L, $e2['entry_id'])['from_date'] === '2026-11-06');
t('find_entry: unknown / malformed / empty / array / injection ids -> null', cis_pl_find_entry($L, str_repeat('a', 32)) === null && cis_pl_find_entry($L, 'xyz') === null && cis_pl_find_entry($L, '') === null && cis_pl_find_entry($L, array('a')) === null && cis_pl_find_entry($L, "' OR 1=1 --") === null && cis_pl_find_entry($L, null) === null);

// window clamps
$SC['queried'] = array();
entries(lp(9999));
$qmin = min($SC['queried']);
t('entries: the scan never starts before 2016-08-17', $qmin === '2016-08-17', $qmin);
x('UPDATE staff_profile_tb SET joined_date="2026-11-10" WHERE id=?', 'i', array($PK));
$SC['queried'] = array();
$Lj = entries();
x('UPDATE staff_profile_tb SET joined_date=? WHERE id=?', 'si', array($BASE_JOIN, $PK));
t('entries: the scan starts on the joining date when that is later', min($SC['queried']) === '2026-11-10', min($SC['queried']));
t('entries: nothing before the joining date is listed', !array_filter($Lj, function ($e) { return $e['from_date'] < '2026-11-10'; }) && count($Lj) === 4, tups($Lj));
t('entries: joining date restored', one('SELECT joined_date FROM staff_profile_tb WHERE id=?', 'i', array($PK)) === $BASE_JOIN);
t('entries: apply=10 scans only the last 10 days (earliest entry is cut at the window start)', tups(entries(lp(10)))[0] === '2026-11-07 FN > 2026-11-09 AN a', tups(entries(lp(10))));
t('entries: apply=0 lists nothing', entries(lp(0)) === array());

// leave requests mark sessions as covered ('le')
$ids = array();
$ids[] = seed_leave('2026-11-04', 'fullday', 0);
$ids[] = seed_leave('2026-11-10', 'afternoon', 1);
$ids[] = seed_leave('2026-11-13', 'forenoon', 0);
$Lle = entries();
t('entries: a pending/approved Pre-Leave request on the day removes the absent entry (full day, afternoon, forenoon)', tups($Lle) === array('2026-11-06 FN > 2026-11-09 AN a', '2026-11-11 FN > 2026-11-11 FN la', '2026-11-12 FN > 2026-11-12 AN pe'), tups($Lle));
x('DELETE FROM att_leave_request_more WHERE created_by=?', 's', array(TAG));
seed_leave('2026-11-04', 'fullday', 2);
seed_leave('2026-11-10', 'afternoon', 3);
seed_leave('2026-11-13', 'forenoon', 0, 0);
t('entries: rejected / cancelled / deleted Pre-Leave rows do not hide an entry', count(entries()) === 6);
x('DELETE FROM att_leave_request_more WHERE created_by=?', 's', array(TAG));

// permission requests mark late / absent sessions as permission ('p')
$SC['att']['2026-11-11'] = array('m' => 'la', 'e' => 'p', 'time' => array(1 => '09:40:00', 2 => '17:00:00'));
seed_perm('2026-11-11 08:30:00', '2026-11-11 12:00:00', 1);
$Lp = entries();
t('entries: an approved permission covering the late arrival removes the late entry', !array_filter($Lp, function ($e) { return $e['type'] === 'la'; }) && count($Lp) === 5, tups($Lp));
x('DELETE FROM att_permission_request WHERE created_by=?', 's', array(TAG));
seed_perm('2026-11-11 08:30:00', '2026-11-11 12:00:00', 2);
seed_perm('2026-11-11 08:30:00', '2026-11-11 12:00:00', 0, 0);
seed_perm('2026-11-10 08:30:00', '2026-11-11 12:00:00', 1);
seed_perm('2026-11-11 08:30:00', '2026-11-11 09:00:00', 1);
t('entries: rejected, deleted, multi-day and non-covering permissions do not remove it', count(entries()) === 6, tups(entries()));
x('DELETE FROM att_permission_request WHERE created_by=?', 's', array(TAG));
$SC['att']['2026-11-11'] = array('m' => 'la', 'e' => 'p');

// duplicate state
$h2 = seed_header($e2, 0);               // pending -> waiting
$h3 = seed_header($e3, 1);               // approved -> hidden
$h5 = seed_header($e5, 2);               // rejected -> open again
$h6 = seed_header($e6, 3);               // cancelled -> open again
$h4 = seed_header($e4, 0, 0);            // deleted pending -> open
$hx = seed_header($e1, 0, 1, $PK + 1);   // another staff's pending request -> no effect
$Ls = entries();
$st = array();
foreach ($Ls as $e) $st[$e['from_date'] . $e['type']] = $e['state'] . ($e['request_pk'] ? ':' . $e['request_pk'] : '');
t('entries: pending request -> waiting with its id', ($st['2026-11-06a'] ?? '') === 'waiting:' . $h2, $st);
t('entries: approved request -> entry hidden', !isset($st['2026-11-10a']), $st);
t('entries: rejected and cancelled requests -> entry open again', ($st['2026-11-12pe'] ?? '') === 'open' && ($st['2026-11-13a'] ?? '') === 'open', $st);
t('entries: a deleted request and another staff member\'s request do not count', ($st['2026-11-11la'] ?? '') === 'open' && ($st['2026-11-04a'] ?? '') === 'open', $st);
x('DELETE FROM att_defaulter WHERE created_by=?', 's', array(TAG));
$h2b = seed_header($e2, 0, 1, null, 'FN');             // a different t_session is ignored by the duplicate key (the web ignores it)
$Ls2 = entries();
$w = array_values(array_filter($Ls2, function ($e) { return $e['state'] === 'waiting'; }));
t('entries: the duplicate key ignores the request\'s t_session (as the web does)', count($w) === 1 && $w[0]['from_date'] === '2026-11-06', tups($w));
x('DELETE FROM att_defaulter WHERE created_by=?', 's', array(TAG));

/* ================================================================== 2. plan */
echo "== plan rules\n";
sc_reset(); scenario_main();
$thu = mk('2026-11-12', 'FN', '2026-11-12', 'AN');     // c_datediff 5 (Thursday)
$mon = mk('2026-11-09', 'FN', '2026-11-09', 'AN');     // Monday, c_datediff 8
$p = plan_of($thu);
t('plan: Personal, one working day, CL available, in window -> CL', $p['ok'] && types_of($p) === array('CL') && sess_of($p) === array('fullday') && $p['taken']['CL'] == 1 && $p['taken']['total'] == 1, $p);
t('plan: Monday is excluded from CL -> LOP (EL not allowed)', types_of(plan_of($mon)) === array('LOP'), types_of(plan_of($mon)));
t('plan: older than cl_defaulter_days -> LOP', types_of(plan_of($thu, 'Personal', '', lp(20, array('cl_defaulter_days' => 2)))) === array('LOP'));
t('plan: exactly cl_defaulter_days old -> still CL (<=)', types_of(plan_of($thu, 'Personal', '', lp(20, array('cl_defaulter_days' => 5)))) === array('CL') && types_of(plan_of($thu, 'Personal', '', lp(20, array('cl_defaulter_days' => 4)))) === array('LOP'));
$wf = mk('2026-11-11', 'FN', '2026-11-13', 'AN');
$pe = plan_of($wf, 'Personal', '', lp(20, array('el_defaulter_days' => 30)));
t('plan: three working days with EL available and allowed -> EL, EL, EL', types_of($pe) === array('EL', 'EL', 'EL') && $pe['taken']['EL'] == 3, types_of($pe));
t('plan: EL not allowed (el_defaulter_days=0) -> CL, CL, CL (allow_leave=3)', types_of(plan_of($wf)) === array('CL', 'CL', 'CL'), types_of(plan_of($wf)));
$SC['avail']['a_el'] = 2;
t('plan: EL needs min_el available (2 < 3) -> CL', types_of(plan_of($wf, 'Personal', '', lp(20, array('el_defaulter_days' => 30)))) === array('CL', 'CL', 'CL'));
$SC['avail']['a_el'] = 'Unlimited';
t('plan: Unlimited EL -> EL', types_of(plan_of($wf, 'Personal', '', lp(20, array('el_defaulter_days' => 30)))) === array('EL', 'EL', 'EL'));
$SC['avail']['a_el'] = 5;
$sat3 = mk('2026-11-14', 'FN', '2026-11-16', 'AN');     // Saturday, Sunday (holiday), Monday
t('plan: a 3-day EL range that starts on a Saturday is not EL (CL, CL, then LOP on Monday)', types_of(plan_of($sat3, 'Personal', '', lp(20, array('el_defaulter_days' => 30)))) === array('CL', 'CL', 'LOP'), types_of(plan_of($sat3, 'Personal', '', lp(20, array('el_defaulter_days' => 30)))));
t('plan: allow_leave cap (1) -> CL then LOP', types_of(plan_of(mk('2026-11-11', 'FN', '2026-11-12', 'AN'), 'Personal', '', lp(20, array('allow_leave' => 1)))) === array('CL', 'LOP'));
$SC['avail']['a_cl'] = 1;
t('plan: only one CL left -> CL then LOP', types_of(plan_of(mk('2026-11-11', 'FN', '2026-11-12', 'AN'))) === array('CL', 'LOP'));
$SC['avail']['a_cl'] = 'Unlimited';
t('plan: Unlimited CL -> CL for every day up to allow_leave', types_of(plan_of($wf, 'Personal', '', lp(20, array('allow_leave' => 9)))) === array('CL', 'CL', 'CL'));
$SC['avail']['a_cl'] = 10; $SC['avail']['m_cl'] = 2.5;
t('plan: max_leave cap uses (max_leave - taken this period) when smaller -> 0.5 left -> LOP for a full day', types_of(plan_of($thu, 'Personal', '', lp(20, array('max_leave' => 3)))) === array('LOP'));
$SC['avail']['a_cl'] = 5; $SC['avail']['m_cl'] = 0;
$sun = mk('2026-11-15', 'FN', '2026-11-15', 'AN');
t('plan: holiday with inc_lr_holiday=1 -> a CL/LOP row for the Sunday', types_of(plan_of($sun)) === array('CL'));
t('plan: holiday with inc_lr_holiday=0 -> no day -> not ok', plan_of($sun, 'Personal', '', lp(20, array('inc_lr_holiday' => 0)))['ok'] === false);
t('plan: holiday with inc_leave_holiday=0 (CL not allowed on holidays) -> LOP', types_of(plan_of($sun, 'Personal', '', lp(20, array('inc_leave_holiday' => 0)))) === array('LOP'));
// OD
$od2 = mk('2026-11-12', 'FN', '2026-11-13', 'AN');
t('plan: OD in window with OD available -> OD, OD', types_of(plan_of($od2, 'OD', 'Official')) === array('OD', 'OD'));
t('plan: OD older than od_defaulter_days -> LOP', types_of(plan_of($od2, 'OD', 'Official', lp(20, array('od_defaulter_days' => 3)))) === array('LOP', 'LOP'));
$SC['avail']['a_od'] = 1;
t('plan: OD balance runs out -> OD then LOP', types_of(plan_of($od2, 'OD', 'Official')) === array('OD', 'LOP'));
$SC['avail']['a_od'] = 5;
t('plan: OD on a holiday with inc_od_holiday=0 -> LOP', types_of(plan_of($sun, 'OD', 'Official', lp(20, array('inc_od_holiday' => 0)))) === array('LOP'));
t('plan: OD is allowed on Monday', types_of(plan_of($mon, 'OD', 'Official')) === array('OD'));
// OFF
$off3 = mk('2026-11-11', 'FN', '2026-11-13', 'AN');
t('plan: OFF capped by allow_off (2) -> OFF, OFF, LOP', types_of(plan_of($off3, 'OFF', '', lp(20, array('allow_off' => 2)))) === array('OFF', 'OFF', 'LOP'));
t('plan: OFF has no Monday rule', types_of(plan_of($mon, 'OFF')) === array('OFF'));
t('plan: OFF on a holiday with inc_off_holiday=0 -> LOP', types_of(plan_of($sun, 'OFF', '', lp(20, array('inc_off_holiday' => 0)))) === array('LOP'));
$SC['avail']['a_off'] = 0;
t('plan: no OFF balance -> LOP', types_of(plan_of($thu, 'OFF')) === array('LOP'));
$SC['avail']['a_off'] = 5;
// sessions
$h1 = mk('2026-11-12', 'AN', '2026-11-13', 'FN');
$ph = plan_of($h1);
t('plan: range from AN to FN -> afternoon + forenoon, half a day each', sess_of($ph) === array('afternoon', 'forenoon') && $ph['taken']['CL'] == 1, sess_of($ph));
t('plan: same day, forenoon only', sess_of(plan_of(mk('2026-11-12', 'FN', '2026-11-12', 'FN'))) === array('forenoon') && plan_of(mk('2026-11-12', 'FN', '2026-11-12', 'FN'))['taken']['CL'] == 0.5);
t('plan: same day, afternoon only', sess_of(plan_of(mk('2026-11-12', 'AN', '2026-11-12', 'AN'))) === array('afternoon'));
t('plan: same day FN to AN is a full day', sess_of(plan_of(mk('2026-11-12', 'FN', '2026-11-12', 'AN'))) === array('fullday'));
t('plan: middle days of a range are full days', sess_of(plan_of(mk('2026-11-11', 'AN', '2026-11-13', 'FN'))) === array('afternoon', 'fullday', 'forenoon'));
$pp = plan_of(mk('2026-11-12', 'AN', '2026-11-13', 'FN'), 'Personal', '', lp(20, array('allow_leave' => 0.5)));
t('plan: half-day cap arithmetic (0.5)', types_of($pp) === array('CL', 'LOP'), types_of($pp));
// Late / Permission
$la = plan_of(mk('2026-11-11', 'FN', '2026-11-11', 'AN', 'la'), '');
t('plan: Late entry -> one row of type la with the punch times, counted as Late', types_of($la) === array('la') && $la['days'][0]['session_time'] === 'I: 09:01 O: 16:58' && $la['taken']['LA'] == 1 && $la['taken']['total'] == 1 && $la['taken']['CL'] == 0, $la);
t('plan: Permission afternoon-only entry -> session text is the evening punch', plan_of(mk('2026-11-11', 'AN', '2026-11-11', 'AN', 'pe'), '')['days'][0]['session_time'] === '16:58');
t('plan: Permission forenoon-only entry -> morning punch', plan_of(mk('2026-11-11', 'FN', '2026-11-11', 'FN', 'pe'), '')['days'][0]['session_time'] === '09:01');
$lm = plan_of(mk('2026-11-14', 'FN', '2026-11-16', 'AN', 'la'), '');
t('plan: Late over a range counts working days only (Sunday skipped), 1 each', sess_of($lm) === array('fullday', 'fullday') && $lm['taken']['LA'] == 2 && $lm['taken']['total'] == 2, $lm['taken']);
t('plan: Late entry on a holiday only -> no days', plan_of(mk('2026-11-15', 'FN', '2026-11-15', 'AN', 'la'), '')['ok'] === false);
t('plan: Late never consumes leave: balances untouched and counters zero', $lm['taken']['CL'] + $lm['taken']['EL'] + $lm['taken']['OD'] + $lm['taken']['OFF'] + $lm['taken']['LOP'] == 0);
// fingerprint
$f1 = plan_of($thu)['fingerprint'];
t('plan: fingerprint stable', $f1 === plan_of($thu)['fingerprint'] && strlen($f1) === 64);
t('plan: fingerprint changes with kind', $f1 !== plan_of($thu, 'OFF')['fingerprint']);
t('plan: fingerprint changes with OD type', plan_of($thu, 'OD', 'Official')['fingerprint'] !== plan_of($thu, 'OD', 'Training')['fingerprint']);
$nA = nrm($thu, 'Personal', '', 'Others'); $nB = nrm($thu, 'Personal', '', 'Unauthorized');
t('plan: fingerprint changes with leave_apply', cis_pl_plan($GLOBALS['db'], $staff, lp(), $thu, $nA, $TS, deps())['fingerprint'] !== cis_pl_plan($GLOBALS['db'], $staff, lp(), $thu, $nB, $TS, deps())['fingerprint']);
t('plan: fingerprint changes when the computed types change', $f1 !== plan_of($thu, 'Personal', '', lp(20, array('cl_defaulter_days' => 1)))['fingerprint']);
$cnt0 = counts(); plan_of($thu); entries(); t('plan/entries are read only: counts unchanged', counts() === $cnt0);
t('plan: weekday and label fields', $p['days'][0]['weekday'] === 'Thursday');

/* ================================================================== 3. validation */
echo "== validation\n";
$V = function ($e, $raw, $strict = true) use ($staff) { return cis_pl_validate($staff, lp(), $e, $raw, $strict); };
$ok = $V($e1, array('leave_apply' => 'Others', 'kind' => 'Personal', 'od_type' => '', 'reason' => '  hello  '));
t('validate: good Absent intent -> trimmed reason', $ok['ok'] && $ok['norm']['reason'] === 'hello' && $ok['norm']['kind'] === 'Personal');
t('validate: leave_apply must be Unauthorized or Others', !$V($e1, array('leave_apply' => 'x', 'kind' => 'Personal'))['ok'] && !$V($e1, array('kind' => 'Personal'))['ok'] && $V($e1, array('leave_apply' => 'Unauthorized', 'kind' => 'OFF'))['ok']);
t('validate: kind required and limited for an Absent entry', !$V($e1, array('leave_apply' => 'Others'))['ok'] && !$V($e1, array('leave_apply' => 'Others', 'kind' => 'personal'))['ok'] && !$V($e1, array('leave_apply' => 'Others', 'kind' => "Personal' OR 1=1"))['ok']);
t('validate: OD needs a configured OD type', !$V($e1, array('leave_apply' => 'Others', 'kind' => 'OD'))['ok'] && !$V($e1, array('leave_apply' => 'Others', 'kind' => 'OD', 'od_type' => 'Nope'))['ok'] && $V($e1, array('leave_apply' => 'Others', 'kind' => 'OD', 'od_type' => 'Training'))['ok']);
t('validate: OD is refused when the policy has no OD types', !cis_pl_validate($staff, lp(20, array('od_type' => '')), $e1, array('leave_apply' => 'Others', 'kind' => 'OD', 'od_type' => 'x'), true)['ok']);
t('validate: od_type with Personal -> refused (strict) / dropped (web)', !$V($e1, array('leave_apply' => 'Others', 'kind' => 'Personal', 'od_type' => 'Official'))['ok'] && $V($e1, array('leave_apply' => 'Others', 'kind' => 'Personal', 'od_type' => 'Official'), false)['norm']['od_type'] === '');
t('validate: kind / od_type with a Late entry -> refused (strict) / dropped (web)', !$V($e4, array('leave_apply' => 'Others', 'kind' => 'Personal'))['ok'] && !$V($e4, array('leave_apply' => 'Others', 'od_type' => 'Official'))['ok'] && $V($e4, array('leave_apply' => 'Others', 'kind' => 'Personal'), false)['norm']['kind'] === '' && $V($e4, array('leave_apply' => 'Others'))['ok']);
t('validate: reason limits and control characters', $V($e1, array('leave_apply' => 'Others', 'kind' => 'OFF', 'reason' => str_repeat('a', 500)))['ok'] && !$V($e1, array('leave_apply' => 'Others', 'kind' => 'OFF', 'reason' => str_repeat('a', 501)))['ok'] && $V($e1, array('leave_apply' => 'Others', 'kind' => 'OFF', 'reason' => "a\x00b\x07c"))['norm']['reason'] === 'abc');
t('validate: unicode reason counted in characters', $V($e1, array('leave_apply' => 'Others', 'kind' => 'OFF', 'reason' => str_repeat('é', 500)))['ok'] && !$V($e1, array('leave_apply' => 'Others', 'kind' => 'OFF', 'reason' => str_repeat('é', 501)))['ok']);
t('validate: non-string values rejected', !$V($e1, array('leave_apply' => array('Others'), 'kind' => 'OFF'))['ok'] && !$V($e1, array('leave_apply' => 'Others', 'kind' => 5))['ok'] && !$V($e1, array('leave_apply' => 'Others', 'kind' => 'OFF', 'reason' => array('x')))['ok'] && !$V($e1, array('leave_apply' => 'Others', 'kind' => 'OFF', 'od_type' => null === 1))['ok']);
t('validate: an unsupported entry type is refused', !$V(mk('2026-11-12', 'FN', '2026-11-12', 'AN', 'x'), array('leave_apply' => 'Others'))['ok']);
t('validate: error is reported per field', array_keys($V($e1, array('leave_apply' => 'zz', 'kind' => 'zz'))['fields']) === array('leave_apply', 'kind'));

/* ================================================================== 4. clash / duplicate / overlap */
echo "== clash checks\n";
x('DELETE FROM att_defaulter_more WHERE created_by=?', 's', array(TAG));
$c_thu = mk('2026-11-12', 'FN', '2026-11-12', 'AN');
t('conflict: nothing booked -> none', cis_pl_find_conflict($db, $PK, $c_thu) === null);
seed_day('2026-11-12', 'fullday', 0);
t('conflict: full day vs existing full day -> message with the date', cis_pl_find_conflict($db, $PK, $c_thu) === 'Request exist on 2026-11-12');
t('conflict: forenoon vs existing full day', cis_pl_find_conflict($db, $PK, mk('2026-11-12', 'FN', '2026-11-12', 'FN')) === 'Request exist on 2026-11-12');
x('DELETE FROM att_defaulter_more WHERE created_by=?', 's', array(TAG));
seed_day('2026-11-12', 'forenoon', 1);
t('conflict: full day vs existing forenoon (approved counts)', cis_pl_find_conflict($db, $PK, $c_thu) !== null);
t('conflict: afternoon next to an existing forenoon -> allowed', cis_pl_find_conflict($db, $PK, mk('2026-11-12', 'AN', '2026-11-12', 'AN')) === null);
t('conflict: forenoon vs existing forenoon -> clash', cis_pl_find_conflict($db, $PK, mk('2026-11-12', 'FN', '2026-11-12', 'FN')) !== null);
x('DELETE FROM att_defaulter_more WHERE created_by=?', 's', array(TAG));
seed_day('2026-11-12', 'fullday', 2); seed_day('2026-11-12', 'fullday', 3); seed_day('2026-11-12', 'fullday', 0, 0); seed_day('2026-11-12', 'fullday', 0, 1, $PK + 1);
t('conflict: rejected, cancelled, deleted and other staff\'s rows do not count', cis_pl_find_conflict($db, $PK, $c_thu) === null);
x('DELETE FROM att_defaulter_more WHERE created_by=?', 's', array(TAG));
seed_day('2026-11-11', 'fullday', 0); seed_day('2026-11-13', 'fullday', 1);
$rng = mk('2026-11-10', 'FN', '2026-11-14', 'AN');
t('conflict: multi-day overlap lists the dates (d-m)', cis_pl_find_conflict($db, $PK, $rng) === 'Request exist on 11-11, 13-11.', cis_pl_find_conflict($db, $PK, $rng));
t('conflict: multi-day with no booking in the range -> none', cis_pl_find_conflict($db, $PK, mk('2026-11-14', 'FN', '2026-11-16', 'AN')) === null);
x('DELETE FROM att_defaulter_more WHERE created_by=?', 's', array(TAG));
seed_day('2026-11-10', 'forenoon', 0);
t('conflict: web quirk kept - a range that starts in the afternoon is checked against r_session=afternoon literally', cis_pl_find_conflict($db, $PK, mk('2026-11-10', 'AN', '2026-11-12', 'AN')) === null);
t('conflict: web quirk kept - a full-day range start matches only fullday rows on the first day', cis_pl_find_conflict($db, $PK, mk('2026-11-10', 'FN', '2026-11-12', 'AN')) === null);
x('DELETE FROM att_defaulter_more WHERE created_by=?', 's', array(TAG));
seed_day('2026-11-10', 'fullday', 0);
t('conflict: a full-day range start vs a fullday row on the first day -> clash', cis_pl_find_conflict($db, $PK, mk('2026-11-10', 'FN', '2026-11-12', 'AN')) === 'Request exist on 10-11.');
x('DELETE FROM att_defaulter_more WHERE created_by=?', 's', array(TAG));
t('conflict: injection-looking staff pk is just a string', cis_pl_find_conflict($db, "1' OR '1'='1", $c_thu) === null);

/* ================================================================== 5. submit */
echo "== submit\n";
sc_reset(); scenario_main(); cleanup();
$before = counts();
$maxno = (int)one('SELECT MAX(request_id) FROM att_defaulter WHERE del=1');
$maxid = (int)one('SELECT MAX(id) FROM att_defaulter WHERE del=1');
$L = entries(); $E = array(); foreach ($L as $e) $E[$e['from_date'] . $e['type']] = $e;
$r1 = submit($E['2026-11-12pe'], '', '', 'Unauthorized', 'permission reason', 0);
t('submit: Permission entry accepted', $r1['ok'] === true, $r1);
$h = rows('SELECT * FROM att_defaulter WHERE id=?', 'i', array($r1['request_pk']))[0];
t('submit: header: number = max+1, reference = (id of the highest row)+1, receipt id DR<n>', (int)$h['request_id'] === $maxno + 1 && $r1['receipt_id'] === 'DR' . ($maxno + 1) && $h['req_reference'] === (string)($maxid + 1), array($h['request_id'], $h['req_reference'], $maxno, $maxid));
t('submit: header columns (status 0, comments empty, auth, type, stype empty, for, dates, sessions, reason, audit)', $h['status'] === '0' && $h['comments'] === '' && $h['leave_auth'] === 'Unauthorized' && $h['leave_type'] === 'pe' && $h['leave_stype'] === '' && $h['leave_for'] === 'lessone' && $h['from_date'] === '2026-11-12' && $h['to_date'] === '2026-11-12' && $h['f_session'] === 'FN' && $h['t_session'] === 'AN' && $h['req_comments'] === 'permission reason' && $h['staff_id'] === (string)$PK && $h['del'] === '1' && $h['created_by'] === TAG && $h['created_ip'] === '127.0.0.1', $h);
$d = rows('SELECT * FROM att_defaulter_more WHERE request_id=?', 'i', array($r1['request_pk']));
t('submit: one day row, type pe on both halves, mirrored a_matt/a_eatt, zero counters, status 0, a_info = punch times', count($d) === 1 && $d[0]['req_date'] === '2026-11-12' && $d[0]['r_session'] === 'fullday' && $d[0]['m_att'] === 'pe' && $d[0]['e_att'] === 'pe' && $d[0]['a_matt'] === 'pe' && $d[0]['a_eatt'] === 'pe' && $d[0]['cl_days'] . $d[0]['el_days'] . $d[0]['od_days'] . $d[0]['lop_days'] . $d[0]['off_days'] === '00000' && $d[0]['status'] === '0' && $d[0]['a_info'] === 'I: 09:01 O: 16:58' && $d[0]['staff_id'] === (string)$PK && $d[0]['h_days'] === '0', $d);
$tk = rows('SELECT * FROM att_leave_task WHERE req_type="defaulter" AND req_id=? ORDER BY period+0', 's', array((string)$r1['request_pk']));
t('submit: timetable rows rebuilt by the server (2 classes), req_type defaulter, not admin-made, active', count($tk) === 2 && $tk[0]['req_date'] === '2026-11-12' && $tk[0]['class_name'] === '71' && $tk[0]['subject_id'] === 'S1' && $tk[0]['period'] === '1' && $tk[0]['from_time'] === '09:00:00' && $tk[0]['from_admin'] === '0' && $tk[0]['del'] === '1' && $tk[0]['staff_id'] === (string)$PK && $tk[0]['allocated_to'] === '', $tk);
$lg = rows('SELECT * FROM staff_log_tb WHERE log_os="pl-test" AND log_description=?', 's', array('DR' . ($maxno + 1)));
t('submit: audit row (page defaulter, Add, Successful, description DR<n>, username = staff pk)', count($lg) === 1 && $lg[0]['log_page'] === 'defaulter' && $lg[0]['log_operation'] === 'Add' && $lg[0]['log_status'] === 'Successful' && $lg[0]['log_username'] === (string)$PK, $lg);
t('submit: result carries entry, plan and class rows', $r1['entry']['entry_id'] === $E['2026-11-12pe']['entry_id'] && $r1['classes_total'] === 2 && $r1['plan']['taken']['PE'] == 1);

$r2 = submit($E['2026-11-06a'], 'OD', 'Official', 'Others', 'od', 1);
t('submit: Absent multi-day OD accepted', $r2['ok'] === true, $r2);
$h2 = rows('SELECT * FROM att_defaulter WHERE id=?', 'i', array($r2['request_pk']))[0];
t('submit: request numbers are consecutive', (int)$h2['request_id'] === (int)$h['request_id'] + 1 && $h2['req_reference'] === (string)((int)$r1['request_pk'] + 1));
t('submit: OD header: leave_stype "OD : Official", leave_for moreone, sessions FN/AN', $h2['leave_stype'] === 'OD : Official' && $h2['leave_for'] === 'moreone' && $h2['leave_type'] === 'a' && $h2['f_session'] === 'FN' && $h2['t_session'] === 'AN' && $h2['from_date'] === '2026-11-06' && $h2['to_date'] === '2026-11-09', $h2);
$d2 = rows('SELECT * FROM att_defaulter_more WHERE request_id=? ORDER BY req_date', 'i', array($r2['request_pk']));
t('submit: one row per calendar day incl. the holiday (inc_lr_holiday=1); OD counters 1 per full day', count($d2) === 4 && array_column($d2, 'req_date') === array('2026-11-06', '2026-11-07', '2026-11-08', '2026-11-09') && array_unique(array_column($d2, 'od_days')) === array('1') && array_unique(array_column($d2, 'm_att')) === array('OD'), array_column($d2, 'od_days'));
t('submit: tasks for every working day (2 classes) - holiday has none in this fake scenario', (int)one('SELECT COUNT(*) FROM att_leave_task WHERE req_type="defaulter" AND req_id=?', 's', array((string)$r2['request_pk'])) === 6);

$r3 = submit($E['2026-11-10a'], 'Personal', '', 'Others', 'half', 2);
$d3 = rows('SELECT * FROM att_defaulter_more WHERE request_id=?', 'i', array($r3['request_pk']))[0];
t('submit: afternoon half-day -> only the afternoon side set (e_att / a_eatt), 0.5 counter', $r3['ok'] && $d3['r_session'] === 'afternoon' && $d3['m_att'] === '' && $d3['a_matt'] === '' && $d3['e_att'] === 'CL' && $d3['a_eatt'] === 'CL' && $d3['cl_days'] === '0.5' && $d3['a_info'] === '', $d3);
$r4 = submit($E['2026-11-13a'], 'OFF', '', 'Others', 'fn', 3);
$d4 = rows('SELECT * FROM att_defaulter_more WHERE request_id=?', 'i', array($r4['request_pk']))[0];
t('submit: forenoon half-day OFF -> only the morning side, off_days 0.5', $r4['ok'] && $d4['r_session'] === 'forenoon' && $d4['m_att'] === 'OFF' && $d4['e_att'] === '' && $d4['off_days'] === '0.5' && $d4['cl_days'] === '0', $d4);
$r5 = submit($E['2026-11-11la'], '', '', 'Others', '', 4);
$d5 = rows('SELECT * FROM att_defaulter_more WHERE request_id=?', 'i', array($r5['request_pk']))[0];
$h5r = rows('SELECT * FROM att_defaulter WHERE id=?', 'i', array($r5['request_pk']))[0];
t('submit: Late entry -> type la on the FN-only session, no counters, empty reason allowed', $r5['ok'] && $h5r['leave_type'] === 'la' && $h5r['req_comments'] === '' && $d5['r_session'] === 'forenoon' && $d5['m_att'] === 'la' && $d5['e_att'] === '' && $d5['a_info'] === '09:01' && $d5['cl_days'] . $d5['lop_days'] === '00', array($d5, $h5r));
$r6 = submit($E['2026-11-04a'], 'Personal', '', 'Others', 'mon-wed', 5);
$d6 = rows('SELECT * FROM att_defaulter_more WHERE request_id=?', 'i', array($r6['request_pk']))[0];
t('submit: Wednesday Personal -> CL full day, both sides', $r6['ok'] && $d6['m_att'] === 'CL' && $d6['e_att'] === 'CL' && $d6['cl_days'] === '1', $d6);
t('submit: six requests created, counts match', counts()['att_defaulter'] === $before['att_defaulter'] + 6 && counts()['att_defaulter_more'] === $before['att_defaulter_more'] + 1 + 4 + 1 + 1 + 1 + 1 && counts()['staff_log_tb'] === $before['staff_log_tb'] + 6, counts());
t('submit: lock released after success', lock_free());

// duplicates / state
$LL = entries();
$waiting = array_filter($LL, function ($e) { return $e['state'] === 'waiting'; });
t('after submit: the six entries are waiting with their request ids', count($waiting) === 6 && count($LL) === 6, tups($LL));
$cnt = counts();
$dup = submit($E['2026-11-12pe'], '', '', 'Others', 'again', 6);
t('submit: second submit of the same entry -> exists, nothing written', !$dup['ok'] && $dup['code'] === 'exists' && counts() === $cnt, $dup);
x('UPDATE att_defaulter SET status=1 WHERE id=?', 'i', array($r1['request_pk']));
$gone = submit($E['2026-11-12pe'], '', '', 'Others', 'again', 6);
t('submit: approved entry is no longer eligible -> entry_not_found', !$gone['ok'] && $gone['code'] === 'entry_not_found' && counts() === $cnt, $gone);
x('UPDATE att_defaulter SET status=2 WHERE id=?', 'i', array($r1['request_pk']));
x('UPDATE att_defaulter_more SET status=2 WHERE request_id=?', 'i', array($r1['request_pk']));
$re = submit($E['2026-11-12pe'], '', '', 'Others', 'again after reject', 6);
t('submit: after a rejection the entry can be raised again (as on the web)', $re['ok'] === true, $re);
// a day already booked by a pending day row blocks a different entry that covers it (header and days are checked separately by the web)
x('UPDATE att_defaulter SET status=2 WHERE id=?', 'i', array($r6['request_pk']));              // reject only the header; its day row stays pending
$ov = submit($E['2026-11-04a'], 'Personal', '', 'Others', 'overlap', 7);
t('submit: the entry is open again but its day is still booked by a pending day row -> conflict (the web message), nothing written', !$ov['ok'] && $ov['code'] === 'conflict' && strpos($ov['message'], 'Request exist on') === 0, $ov);
x('UPDATE att_defaulter SET status=0 WHERE id=?', 'i', array($r6['request_pk']));
// free three entries again (reject header and days) so the next tests have open entries
foreach (array($r3, $r4, $r5) as $rr) { x('UPDATE att_defaulter SET status=2 WHERE id=?', 'i', array($rr['request_pk'])); x('UPDATE att_defaulter_more SET status=2 WHERE request_id=?', 'i', array($rr['request_pk'])); }
$FR = entries(); $F = array(); foreach ($FR as $e) $F[$e['from_date'] . $e['type']] = $e;
t('precondition: the freed entries (afternoon absent, late, forenoon absent) are open', $F['2026-11-10a']['state'] === 'open' && $F['2026-11-11la']['state'] === 'open' && $F['2026-11-13a']['state'] === 'open', tups($FR));

// forged / invalid input
$cnt = counts();
foreach (array(
    'forged entry id' => array(str_repeat('0', 32), 'entry_not_found'),
    'injection as entry id' => array("x' OR '1'='1", 'entry_not_found'),
    'empty entry id' => array('', 'entry_not_found'),
) as $name => $c) {
    $r = cis_pl_submit($db, '10024', $c[0], array('leave_apply' => 'Others', 'kind' => 'Personal'), ctx(8), null, deps());
    t('submit: ' . $name . ' -> ' . $c[1] . ', nothing written', !$r['ok'] && $r['code'] === $c[1] && counts() === $cnt && lock_free(), $r);
}
$ea = $F['2026-11-10a']; $el = $F['2026-11-11la'];
foreach (array(
    array('Absent entry with an unknown kind', $ea, array('leave_apply' => 'Others', 'kind' => 'Admin', 'od_type' => '', 'reason' => '')),
    array('Absent entry without a kind', $ea, array('leave_apply' => 'Others', 'kind' => '', 'od_type' => '', 'reason' => '')),
    array('bad leave_apply', $ea, array('leave_apply' => 'Root', 'kind' => 'Personal', 'od_type' => '', 'reason' => '')),
    array('OD without an OD type', $ea, array('leave_apply' => 'Others', 'kind' => 'OD', 'od_type' => '', 'reason' => '')),
    array('OD type that is not configured', $ea, array('leave_apply' => 'Others', 'kind' => 'OD', 'od_type' => 'Nope', 'reason' => '')),
    array('OD type with SQL', $ea, array('leave_apply' => 'Others', 'kind' => 'OD', 'od_type' => "x','0');DROP TABLE att_defaulter;--", 'reason' => '')),
    array('kind with SQL', $ea, array('leave_apply' => 'Others', 'kind' => "Personal','1'); DROP TABLE att_defaulter;--", 'od_type' => '', 'reason' => '')),
    array('kind on a Late entry', $el, array('leave_apply' => 'Others', 'kind' => 'OD', 'od_type' => 'Official', 'reason' => '')),
    array('over-long reason', $el, array('leave_apply' => 'Others', 'kind' => '', 'od_type' => '', 'reason' => str_repeat('z', 501))),
    array('array as reason', $el, array('leave_apply' => 'Others', 'kind' => '', 'od_type' => '', 'reason' => array('x'))),
) as $c) {
    $r = cis_pl_submit($db, '10024', $c[1]['entry_id'], $c[2], ctx(8), null, deps());
    t('submit: ' . $c[0] . ' -> validation error, nothing written', !$r['ok'] && $r['code'] === 'validation' && counts() === $cnt && lock_free(), $r);
}
t('submit: tables still exist after all the injection attempts', (int)one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ("att_defaulter","att_defaulter_more","att_leave_task","staff_log_tb")') === 4);

// permission / identity
$ent = $F['2026-11-10a'];
$np = cis_pl_submit($db, '10024', $ent['entry_id'], array('leave_apply' => 'Others', 'kind' => 'Personal'), ctx(9, array('permission' => function () { return false; })), null, deps());
t('submit: the page right is checked again inside the lock -> forbidden, nothing written, lock free', !$np['ok'] && $np['code'] === 'forbidden' && counts() === $cnt && lock_free(), $np);
$nu = cis_pl_submit($db, '99999999', $ent['entry_id'], array('leave_apply' => 'Others', 'kind' => 'Personal'), ctx(9), null, deps());
t('submit: unknown / inactive staff -> unauthenticated, nothing written, lock free', !$nu['ok'] && $nu['code'] === 'unauthenticated' && counts() === $cnt && lock_free(), $nu);
$nu2 = cis_pl_submit($db, "10024' OR '1'='1", $ent['entry_id'], array('leave_apply' => 'Others', 'kind' => 'Personal'), ctx(9), null, deps());
t('submit: SQL as the staff code -> unauthenticated', !$nu2['ok'] && $nu2['code'] === 'unauthenticated' && counts() === $cnt);
// fingerprint / per-day rows
$pf = cis_pl_plan($db, $staff, lp(), $ent, nrm($ent, 'Personal', '', 'Others', 'r'), $TS, deps());
$raw = array('leave_apply' => 'Others', 'kind' => 'Personal', 'reason' => 'r');
$bad = cis_pl_submit($db, '10024', $ent['entry_id'], $raw, ctx(9), str_repeat('0', 64), deps());
t('submit: wrong fingerprint -> plan_changed, nothing written', !$bad['ok'] && $bad['code'] === 'plan_changed' && counts() === $cnt && lock_free(), $bad);
$bad = cis_pl_submit($db, '10024', $ent['entry_id'], $raw, ctx(9, array('expect_days' => array(array('2020-01-01', 'fullday', 'CL')))), null, deps());
t('submit: posted per-day rows that differ from the server plan -> plan_changed, nothing written', !$bad['ok'] && $bad['code'] === 'plan_changed' && counts() === $cnt, $bad);
$forged_type = array(array($pf['days'][0]['date'], $pf['days'][0]['session'], 'EL'));
$bad = cis_pl_submit($db, '10024', $ent['entry_id'], $raw, ctx(9, array('expect_days' => $forged_type)), null, deps());
t('submit: a client claiming EL where the server computes CL -> plan_changed (the client never decides the type)', !$bad['ok'] && $bad['code'] === 'plan_changed' && counts() === $cnt, $bad);
$exp_days = array(); foreach ($pf['days'] as $dd) $exp_days[] = array($dd['date'], $dd['session'], $dd['type']);
$good = cis_pl_submit($db, '10024', $ent['entry_id'], $raw, ctx(9, array('expect_days' => $exp_days)), $pf['fingerprint'], deps());
t('submit: correct fingerprint + matching per-day rows -> created', $good['ok'] === true, $good);

// rate limit
for ($i = 0; $i < 10; $i++) x('INSERT INTO staff_log_tb(log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress, log_os, log_username, log_session) VALUES ("defaulter", "Add", "Successful", "seed", ?, "127.0.0.1", "pl-test-rate", ?, 1)', 'ss', array(date('Y-m-d H:i:s', $TS + 7200 * 20 - 600 + $i), (string)$PK));
$ent2 = $F['2026-11-13a'];
$cnt = counts();
$rl = cis_pl_submit($db, '10024', $ent2['entry_id'], array('leave_apply' => 'Others', 'kind' => 'Personal'), ctx(20), null, deps());
t('submit: 10 successful requests in the last hour -> rate_limited, nothing written, lock free', !$rl['ok'] && $rl['code'] === 'rate_limited' && counts() === $cnt && lock_free(), $rl);
$rl2 = cis_pl_submit($db, '10024', $ent2['entry_id'], array('leave_apply' => 'Others', 'kind' => 'Personal'), ctx(23), null, deps());
t('submit: the window is one hour (3 hours later it is allowed again)', $rl2['ok'] === true, $rl2);
x('DELETE FROM staff_log_tb WHERE log_os="pl-test-rate"');
t('submit: the counter is per staff member', cis_pl_rate_limited($db, $PK + 5, date('Y-m-d H:i:s', $TS)) === false);

// stored literally
cleanup();
sc_reset(); scenario_main();
$LL = entries(); $G = array(); foreach ($LL as $e) $G[$e['from_date'] . $e['type']] = $e;
$evil = "x'); DROP TABLE att_defaulter; -- \" <script>alert(1)</script> \\ ; ' OR '1'='1";
$ri = submit($G['2026-11-04a'], 'Personal', '', 'Others', $evil, 30);
t('security: a reason full of SQL / HTML is stored literally (prepared statement)', $ri['ok'] && one('SELECT req_comments FROM att_defaulter WHERE id=?', 'i', array($ri['request_pk'])) === cis_pl_clean_reason($evil));
t('security: tables intact after the injection attempts', (int)one('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ("att_defaulter","att_defaulter_more","att_leave_task","staff_log_tb")') === 4);

/* ================================================================== 6. MyISAM safety: forced failures, lock, empty table */
echo "== failure handling\n";
cleanup();
sc_reset(); scenario_main();
$LL = entries(); $G = array(); foreach ($LL as $e) $G[$e['from_date'] . $e['type']] = $e;
$cnt = counts(); $ai = auto_inc();
$SC['fail_classes_on'] = '2026-11-07';           // the 2nd day of the range fails after the header, the 1st day row and its tasks were written
$rf = submit($G['2026-11-06a'], 'Personal', '', 'Others', 'will fail', 40);
$SC['fail_classes_on'] = null;
t('failure: a failure while writing the days -> db_error', !$rf['ok'] && $rf['code'] === 'db_error', $rf);
t('failure: every row that call created was removed again (header, days, tasks)', counts() === $cnt, array(counts(), $cnt));
t('failure: lock released after a failure', lock_free());
t('failure: the entry is still open and can be submitted afterwards', ($ok2 = submit($G['2026-11-06a'], 'Personal', '', 'Others', 'works now', 41))['ok'] === true, $ok2);
// failure at the very last step (audit row)
$cnt = counts();
mysqli_query($db, 'RENAME TABLE staff_log_tb TO staff_log_tb_pl_bak');
mysqli_query($db, 'CREATE TABLE staff_log_tb LIKE staff_log_tb_pl_bak');
mysqli_query($db, 'ALTER TABLE staff_log_tb MODIFY log_description varchar(1) NOT NULL');
try { $rl = submit($G['2026-11-10a'], 'Personal', '', 'Others', 'audit fails', 42); } finally { mysqli_query($db, 'DROP TABLE staff_log_tb'); mysqli_query($db, 'RENAME TABLE staff_log_tb_pl_bak TO staff_log_tb'); }
t('failure: audit-log failure (last step) -> db_error and everything removed', !$rl['ok'] && $rl['code'] === 'db_error' && counts() === $cnt, array($rl, counts(), $cnt));
t('failure: staff_log_tb restored with its data', (int)one('SELECT COUNT(*) FROM staff_log_tb') === $cnt['staff_log_tb']);
t('failure: only the failed call\'s rows were removed (the earlier request is intact)', (int)one('SELECT COUNT(*) FROM att_defaulter WHERE created_by=?', 's', array(TAG)) === 1);

// busy: another connection holds the lock
$other = mysqli_connect($host, $username_db, $password_db, $db_name, $port_db);
if ($other) {
    mysqli_query($other, 'SELECT GET_LOCK("' . CIS_PL_LOCK . '", 1)');
    $cnt = counts();
    $t0 = microtime(true);
    $rb = submit($G['2026-11-10a'], 'Personal', '', 'Others', 'busy', 43);
    $dt = microtime(true) - $t0;
    mysqli_query($other, 'SELECT RELEASE_LOCK("' . CIS_PL_LOCK . '")');
    t('lock: another submission holds the lock -> busy after ~10 s, nothing written', !$rb['ok'] && $rb['code'] === 'busy' && counts() === $cnt && $dt >= 9, array($rb, $dt));
    t('lock: free again once the other holder let go', lock_free());
    mysqli_close($other);
} else t('lock: could not open a second connection', false);

// empty table: first request is 1
cleanup();
$orig_ai = (int)one('SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME="att_defaulter"');
mysqli_query($db, 'RENAME TABLE att_defaulter TO att_defaulter_pl_bak');
mysqli_query($db, 'CREATE TABLE att_defaulter LIKE att_defaulter_pl_bak');
try {
    $re = submit($G['2026-11-04a'], 'Personal', '', 'Others', 'first ever', 50);
    $hh = $re['ok'] ? rows('SELECT request_id, req_reference FROM att_defaulter WHERE id=?', 'i', array($re['request_pk']))[0] : null;
    $re2 = submit($G['2026-11-10a'], 'Personal', '', 'Others', 'second', 51);
    $hh2 = $re2['ok'] ? rows('SELECT request_id, req_reference FROM att_defaulter WHERE id=?', 'i', array($re2['request_pk']))[0] : null;
} finally {
    mysqli_query($db, 'DROP TABLE att_defaulter');
    mysqli_query($db, 'RENAME TABLE att_defaulter_pl_bak TO att_defaulter');
    mysqli_query($db, 'DELETE FROM att_defaulter_more WHERE created_by="' . TAG . '"');
    mysqli_query($db, 'DELETE FROM att_leave_task WHERE created_by="' . TAG . '"');
    mysqli_query($db, 'DELETE FROM staff_log_tb WHERE log_os LIKE "pl-test%"');
}
t('empty table: the first request is number 1 with reference "1" (the web silently inserted nothing)', $re['ok'] && $hh['request_id'] === '1' && $hh['req_reference'] === '1', array($re, $hh));
t('empty table: the next request is number 2', $re2['ok'] && $hh2['request_id'] === '2' && $hh2['req_reference'] === '2', $hh2);
t('empty table: original table restored', (int)one('SELECT COUNT(*) FROM att_defaulter') === $BASE_COUNTS['att_defaulter'] && lock_free());

/* ================================================================== 7. concurrency */
echo "== concurrency\n";
cleanup();
sc_reset(); scenario_main();
$LL = entries(); $G = array(); foreach ($LL as $e) $G[tup($e)] = $e;
$keys = array_keys($G);
$cnt = counts();
$base_no = (int)one('SELECT MAX(request_id) FROM att_defaulter WHERE del=1');
$jobs = array();
$plan_jobs = array($keys[0], $keys[1], $keys[2], $keys[3], $keys[4], $keys[5], $keys[0], $keys[0], $keys[1]);   // 6 distinct entries, three of them submitted 2-3 times at once
foreach ($plan_jobs as $i => $key) {
    $cmd = 'php ' . escapeshellarg(__FILE__) . ' child ' . escapeshellarg($key) . ' ' . (60 + $i);
    $pipes = array();
    $proc = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
    $jobs[] = array($proc, $pipes, $key);
}
$res = array();
foreach ($jobs as $j) { $out = stream_get_contents($j[1][1]); stream_get_contents($j[1][2]); proc_close($j[0]); $res[] = array(json_decode(trim($out), true), $j[2], trim($out)); }
$okc = array_filter($res, function ($r) { return ($r[0]['ok'] ?? false) === true; });
t('concurrency: 9 simultaneous submissions of 6 distinct entries -> exactly 6 succeed', count($okc) === 6, array_map(function ($r) { return $r[2]; }, $res));
$nos = array_map(function ($r) { return $r[0]['no']; }, $okc); sort($nos);
t('concurrency: the six request numbers are unique and consecutive (no collision)', $nos === range($base_no + 1, $base_no + 6), $nos);
$fails = array_filter($res, function ($r) { return !($r[0]['ok'] ?? false); });
t('concurrency: the duplicates are refused as exists/conflict, never created twice', count($fails) === 3 && !array_filter($fails, function ($r) { return !in_array($r[0]['code'], array('exists', 'conflict')); }), array_map(function ($r) { return $r[2]; }, $fails));
t('concurrency: one header per entry, every day row belongs to a header, no orphans', (int)one('SELECT COUNT(*) FROM att_defaulter WHERE created_by=?', 's', array(TAG)) === 6 && (int)one('SELECT COUNT(*) FROM att_defaulter_more m LEFT JOIN att_defaulter h ON h.id=m.request_id WHERE m.created_by=? AND h.id IS NULL', 's', array(TAG)) === 0 && (int)one('SELECT COUNT(*) FROM att_leave_task k LEFT JOIN att_defaulter h ON h.id=k.req_id WHERE k.created_by=? AND k.req_type="defaulter" AND h.id IS NULL', 's', array(TAG)) === 0);
t('concurrency: lock free afterwards', lock_free());

/* ================================================================== 8. load_request */
echo "== load_request\n";
$one = rows('SELECT id FROM att_defaulter WHERE created_by=? ORDER BY id LIMIT 1', 's', array(TAG))[0]['id'];
$ld = cis_pl_load_request($db, $PK, $one);
t('load_request: header, days and tasks of the staff member\'s own request', $ld && (int)$ld['request']['id'] === (int)$one && count($ld['days']) >= 1 && is_array($ld['tasks']));
t('load_request: another staff member / unknown id -> null', cis_pl_load_request($db, $PK + 1, $one) === null && cis_pl_load_request($db, $PK, 99999999) === null && cis_pl_load_request($db, "1' OR '1'='1", $one) === null);

/* ------------------------------------------------------------------ restore and summary */
cleanup();
foreach ($BASE_AI as $tb => $n) { $cur = (int)one('SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', 's', array($tb)); if ($cur !== $n) mysqli_query($db, "ALTER TABLE $tb AUTO_INCREMENT=$n"); }
t('cleanup: every table is back to its starting row count', counts() === $BASE_COUNTS, array(counts(), $BASE_COUNTS));
t('cleanup: auto-increment counters restored', auto_inc() === $BASE_AI, array(auto_inc(), $BASE_AI));
t('cleanup: joining date restored, lock free', one('SELECT joined_date FROM staff_profile_tb WHERE id=?', 'i', array($PK)) === $BASE_JOIN && lock_free());
echo "\nRESULT: $pass passed, $fail failed\n";
if ($failed) echo "FAILED: " . implode(' | ', $failed) . "\n";
exit($fail ? 1 : 0);
