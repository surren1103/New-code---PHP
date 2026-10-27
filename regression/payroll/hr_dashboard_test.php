<?PHP
/*
 * Regression test: HR main dashboard (hr_dashboard_api.php / hr_dashboard_lib.php).
 *
 * - every card count equals the number of rows of its drill-down list (same population);
 * - Pre-Leave approved / pending / rejected / cancelled are told apart on the day and in a period; Post-Leave is reported, not counted as leave;
 * - requests of a deleted staff profile are counted and marked;
 * - date presets, the attendance (policy) period, range limits and input validation; trend gaps are null, not zero;
 * - NO PAYROLL: no response carries payroll or salary data, no source file reads payroll tables, a payroll section request is refused;
 * - access: no session 401, no Dashboard right 403; an account's staff scope (dept_authentication, as on dashboard.php) limits every figure,
 *   list and trend; migration 007 (own New Dashboard category + menu row + rights for Dashboard holders with an ACTIVE account only; a re-run
 *   never re-grants a removed right) and its rollback (only what 007 created), on this DISPOSABLE database only; the Dashboard sidebar entry
 *   and the first page after login stay exactly as before; with the row, its right is required too; related-page links only for pages the
 *   user may open; GET only;
 * - the endpoint writes nothing (log and request tables unchanged) and the page script never inserts HTML from data.
 *
 * DISPOSABLE database only (the harness refuses any name not ending in _test). Run:   php regression/payroll/hr_dashboard_test.php
 */
require_once __DIR__ . '/_payroll_test_lib.php';
require_once __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
if ((int)one("SELECT COUNT(*) FROM sms_config_tb WHERE del=1 AND c_status=1") > 0) { fwrite(STDERR, "refusing: an active sms_config_tb template exists\n"); exit(2); }

function ins($table, $vals)
{
    $cols = array(); $v = array();
    foreach (rowsOf("SHOW COLUMNS FROM $table") as $c) {
        $f = $c['Field'];
        if (strpos($c['Extra'], 'auto_increment') !== false && !array_key_exists($f, $vals)) continue;   // an explicit id is kept (test accounts)
        if (array_key_exists($f, $vals)) $x = $vals[$f];
        else if ($c['Default'] !== null || $c['Null'] === 'YES') continue;
        else if (preg_match('/int|decimal|float|double/i', $c['Type'])) $x = 0;
        else if (preg_match('/^datetime|^timestamp/i', $c['Type'])) $x = '2026-01-01 00:00:00';
        else if (preg_match('/^date/i', $c['Type'])) $x = '2026-01-01';
        else if (preg_match('/^time/i', $c['Type'])) $x = '00:00:00';
        else $x = '';
        $cols[] = "`$f`"; $v[] = "'" . esc($x) . "'";
    }
    q("INSERT INTO $table (" . implode(',', $cols) . ") VALUES (" . implode(',', $v) . ")");
    return (int)one("SELECT LAST_INSERT_ID()");
}
function api($get, $session = null, $post = null, $sid = null)
{
    $get = array_map('strval', $get);                                                      // a browser sends every query value as a string
    $o = array('sid' => $sid ?? ('hrd' . bin2hex(random_bytes(8))), 'session' => $session ?? $GLOBALS['S_GLOBAL'], 'get' => $get);   // a fixed sid keeps the session
    if ($post !== null) $o['post'] = $post;
    $out = app_run('hr_dashboard_api.php', $o);
    $j = json_decode(substr($out, (int)strpos($out, '{')), true);
    return is_array($j) ? $j : array('ok' => false, 'error' => 'not json: ' . substr(trim($out), 0, 160));
}

/* ---- fixture: the smallest staff category with a working policy; one staff member gets leave rows on two dates */
$CAT = 384;
$staff = rowsOf("SELECT id, staff_id, att_category FROM staff_profile_tb WHERE del=1 AND releaving_date='0000-00-00' AND job_category=$CAT AND att_category IN ('27','28') ORDER BY id LIMIT 2");
if (count($staff) < 2) { fwrite(STDERR, "need two active staff in category $CAT\n"); exit(2); }
$P1 = (int)$staff[0]['id']; $C1 = $staff[0]['staff_id']; $P2 = (int)$staff[1]['id'];
$GHOST = (int)one("SELECT id FROM staff_profile_tb WHERE del<>1 ORDER BY id LIMIT 1");          // an existing deleted profile
$U_OK = 999901; $U_NODASH = 999902;                                                              // test-only admin user ids
$both = implode(',', array_map('intval', array_column(rowsOf("SELECT id FROM staff_profile_tb WHERE job_category=$CAT"), 'id'))) . ($GHOST ? ",$GHOST" : '');   // the whole category is snapshotted
foreach (array(array('att_leave_request', "staff_id IN ($both)"), array('att_leave_request_more', "staff_id IN ($both)"), array('att_defaulter', "staff_id IN ($both)"),
               array('att_defaulter_more', "staff_id IN ($both)"), array('authentication_tb', "user_id IN ($U_OK,$U_NODASH)")) as $sn) snapshot($sn[0], $sn[1]);
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
register_shutdown_function(function () use ($maxLog) { restore_all(); q("DELETE FROM log_tb WHERE id>$maxLog"); });
foreach (array('att_leave_request_more', 'att_leave_request', 'att_defaulter_more', 'att_defaulter') as $t) q("DELETE FROM $t WHERE staff_id IN ($both)");
$S_GLOBAL = array('empusername_login' => 'hrd-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$seq = 990000;
$pre = function ($pk, $date, $status, $type = 'Personal', $sess = 'fullday') use (&$seq) {
    $id = ins('att_leave_request', array('request_id' => ++$seq, 'staff_id' => (string)$pk, 'staff_img' => '', 'leave_for' => 'lessone', 'from_date' => $date, 'to_date' => $date, 'l_session' => $sess, 'leave_type' => $type, 'status' => $status, 'del' => 1));
    ins('att_leave_request_more', array('request_id' => $id, 'staff_id' => (string)$pk, 'req_date' => $date, 'r_session' => $sess, 'r_att' => 'CL', 'm_att' => 'CL', 'cl_days' => '1', 'status' => $status, 'del' => 1));
    return $id;
};
$post = function ($pk, $date, $status, $stype = 'OFF') use (&$seq) {
    $id = ins('att_defaulter', array('request_id' => ++$seq, 'staff_id' => (string)$pk, 'staff_img' => '', 'leave_auth' => 'Others', 'leave_type' => 'a', 'leave_stype' => $stype, 'leave_for' => 'lessone', 'from_date' => $date, 'to_date' => $date, 'f_session' => 'fullday', 't_session' => 'fullday', 'status' => $status, 'del' => 1));
    ins('att_defaulter_more', array('request_id' => $id, 'staff_id' => (string)$pk, 'req_date' => $date, 'r_session' => 'fullday', 'm_att' => 'LOP', 'e_att' => 'LOP', 'a_matt' => 'a', 'a_eatt' => 'a', 'el_days' => '0', 'h_days' => '0', 'lop_days' => '1', 'status' => $status, 'del' => 1));
    return $id;
};
// pick a staff member of the category and two of their working days inside the imported punch range
$work = array(); $cands = array();
foreach (array('2026-10-14', '2026-10-13', '2026-10-15', '2026-10-12', '2026-10-09') as $d) {
    $j = api(array('action' => 'detail', 'section' => 'attendance', 'metric' => 'working', 'preset' => 'date', 'from' => $d, 'category' => $CAT));
    foreach ($j['detail']['rows'] ?? array() as $r) $cands[$r['code']][] = $d;
}
foreach ($cands as $code => $ds) if (count($ds) >= 2) { $C1 = (string)$code; $work = array_slice($ds, 0, 2); break; }
if (count($work) < 2) { fwrite(STDERR, "no staff member with two working days in category $CAT\n"); exit(2); }
$P1 = (int)one("SELECT id FROM staff_profile_tb WHERE del=1 AND staff_id='" . esc($C1) . "' LIMIT 1");
$P2 = (int)one("SELECT id FROM staff_profile_tb WHERE del=1 AND releaving_date='0000-00-00' AND job_category=$CAT AND id<>$P1 ORDER BY id LIMIT 1");
list($DA, $DP) = $work;                                                                        // DA: approved leave day, DP: pending leave day
$pre($P1, $DA, 1); $pre($P1, $DP, 0); $pre($P2, $DA, 2); $pre($P2, $DP, 3);                   // P2: rejected / cancelled - must never count as leave
$post($P1, $DA, 0); if ($GHOST) $pre($GHOST, $DA, 1);              // P1 is scheduled on DA: the Post-Leave row is reported, the Pre-Leave counted
// a half-day (afternoon) approved Pre-Leave, stored the way staff_leave_lib.php stores it: one day row, cl_days 0.5 (afternoon: no forenoon figure changes)
$hid = ins('att_leave_request', array('request_id' => ++$seq, 'staff_id' => (string)$P2, 'staff_img' => '', 'leave_for' => 'lessone', 'from_date' => $DP, 'to_date' => $DP, 'l_session' => 'afternoon', 'leave_type' => 'Personal', 'status' => 1, 'del' => 1));
ins('att_leave_request_more', array('request_id' => $hid, 'staff_id' => (string)$P2, 'req_date' => $DP, 'r_session' => 'afternoon', 'r_att' => 'CL', 'm_att' => 'CL', 'cl_days' => '0.5', 'status' => 1, 'del' => 1));
$tables_before = array(); foreach (array('att_leave_request', 'att_leave_request_more', 'att_defaulter', 'att_defaulter_more', 'log_tb') as $t) $tables_before[$t] = one("SELECT CONCAT(COUNT(*),':',COALESCE(MAX(id),0)) FROM $t");

/* ---- 1. attendance on the approved-leave day */
$a = api(array('action' => 'attendance', 'preset' => 'date', 'from' => $DA, 'category' => $CAT));
$c = $a['attendance']['counts'] ?? array();
t("1 attendance ($DA): the request is answered", ($a['ok'] ?? false) === true, $a['error'] ?? '');
t('1 approved Pre-Leave counted once, rejected not counted', ($c['leave_fn_approved'] ?? -1) === 1 && ($c['leave_fn'] ?? -1) === 1, $c);
t('1 Post-Leave filed is reported separately, never as leave', ($c['post_leave'] ?? -1) === 1 && ($c['leave_fn'] ?? -1) === 1, $c);
t('1 No clock-in = approved + pending + Post-Leave + no request', ($c['not_showing'] ?? -1) === ($c['ns_approved_leave'] + $c['ns_pending_leave'] + $c['ns_post_leave'] + $c['ns_no_request']), $c);
t('1 scheduled = clocked in + no clock-in', ($c['working'] ?? -1) === ($c['present'] + $c['not_showing']), $c);
foreach (array('working', 'present', 'not_showing', 'leave_fn_approved', 'post_leave', 'non_working', 'late') as $m) {
    $d = api(array('action' => 'detail', 'section' => 'attendance', 'metric' => $m, 'preset' => 'date', 'from' => $DA, 'category' => $CAT));
    t("1 drill-down '$m' lists exactly the card's count", ($d['detail']['total'] ?? -1) === ($c[$m] ?? -2), array($d['detail']['total'] ?? $d['error'] ?? '', $c[$m] ?? null));
}
$d = api(array('action' => 'detail', 'section' => 'attendance', 'metric' => 'leave_fn_approved', 'preset' => 'date', 'from' => $DA, 'category' => $CAT));
t('1 the approved-leave list is that staff member', ($d['detail']['rows'][0]['code'] ?? '') === $C1, $d['detail']['rows'] ?? null);
// engine results of a day are reused across filters within a session: a narrower filter served from them equals a fresh calculation
$DEPT = (int)one("SELECT D.department FROM staff_designation_tb D JOIN staff_profile_tb A ON A.id=D.staff_id AND A.del=1 AND A.job_category=$CAT WHERE D.del=1 AND D.to_date='0000-00-00' GROUP BY D.department ORDER BY COUNT(*) DESC LIMIT 1");
$sidR = 'hrdreuse' . bin2hex(random_bytes(6));
$r1 = api(array('action' => 'attendance', 'preset' => 'date', 'from' => $DA, 'category' => $CAT), null, null, $sidR);
$r2 = api(array('action' => 'attendance', 'preset' => 'date', 'from' => $DA, 'category' => $CAT, 'department' => $DEPT), null, null, $sidR);
$r3 = api(array('action' => 'attendance', 'preset' => 'date', 'from' => $DA, 'category' => $CAT, 'department' => $DEPT));
t('1 a department filter served from the cached day = a fresh calculation (counts and tables)', ($r2['ok'] ?? false) && $DEPT > 0 && ($r2['attendance']['counts'] ?? 1) === ($r3['attendance']['counts'] ?? 2) && ($r2['attendance']['by_department'] ?? 1) === ($r3['attendance']['by_department'] ?? 2) && ($r2['attendance']['counts']['scope'] ?? 0) > 0, array($r2['attendance']['counts'] ?? $r2, $r3['attendance']['counts'] ?? $r3));
t('1 ... and keeps the snapshot time of the cached day', ($r2['attendance']['computed_at'] ?? 'a') === ($r1['attendance']['computed_at'] ?? 'b'), array($r1['attendance']['computed_at'] ?? null, $r2['attendance']['computed_at'] ?? null));
$dl = api(array('action' => 'detail', 'section' => 'attendance', 'metric' => 'working', 'preset' => 'date', 'from' => $DA, 'category' => $CAT), null, null, $sidR);
register_shutdown_function(function () use ($sidR) { @unlink(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sess_' . $sidR); });   // the kept test session
t('1 a detail list says when its figures were computed (same snapshot as the cards)', strpos($dl['detail']['subtitle'] ?? '', 'computed ' . ($r1['attendance']['computed_at'] ?? 'x')) !== false && ($dl['detail']['total'] ?? -1) === ($r1['attendance']['counts']['working'] ?? -2), $dl['detail']['subtitle'] ?? $dl);
/* ---- 2. attendance on the pending day */
$c2 = api(array('action' => 'attendance', 'preset' => 'date', 'from' => $DP, 'category' => $CAT))['attendance']['counts'] ?? array();
t("2 pending Pre-Leave ($DP) is pending, not approved; the cancelled one is not leave", ($c2['leave_fn_pending'] ?? -1) === 1 && ($c2['leave_fn_approved'] ?? -1) === 0 && ($c2['leave_fn'] ?? -1) === 1, $c2);

/* ---- 3. request status counts in a period equal the detail lists and the database */
$from = min($DA, $DP); $to = max($DA, $DP);
$s = api(array('action' => 'summary', 'preset' => 'custom', 'from' => $from, 'to' => $to, 'category' => $CAT));
$stored_cl = (float)one("SELECT COALESCE(SUM(m.cl_days),0) FROM att_leave_request_more m JOIN att_leave_request r ON r.id=m.request_id JOIN staff_profile_tb S ON S.id=r.staff_id WHERE m.del=1 AND r.del=1 AND r.status<=1 AND r.from_date<='$to' AND r.to_date>='$from' AND S.job_category=$CAT");
t('3 stored allocation counts a half-day Pre-Leave row as 0.5 (= the stored day amounts)', abs((float)($s['leave']['pre']['alloc_days']['CL'] ?? -1) - $stored_cl) < 0.001 && $stored_cl > 0 && fmod($stored_cl, 1) != 0, array($s['leave']['pre']['alloc_days'] ?? null, $stored_cl));
$L = $s['leave'] ?? array();
foreach (array('pre' => 'att_leave_request', 'post' => 'att_defaulter') as $k => $tb) foreach (array('pending' => 0, 'approved' => 1, 'rejected' => 2, 'cancelled' => 3) as $sn => $sv) {
    $dbc = (int)one("SELECT COUNT(*) FROM $tb R JOIN staff_profile_tb S ON S.id=R.staff_id WHERE R.del=1 AND R.status=$sv AND R.from_date<='$to' AND R.to_date>='$from' AND S.job_category=$CAT");
    $card = $L[$k]['by_status'][ucfirst($sn)] ?? -1;
    $det = api(array('action' => 'detail', 'section' => 'leave', 'kind' => $k, 'status' => $sn, 'preset' => 'custom', 'from' => $from, 'to' => $to, 'category' => $CAT))['detail']['total'] ?? -2;
    t("3 $k $sn: card = database = drill-down", $card === $dbc && $det === $dbc, array($card, $dbc, $det));
}
t('3 requested type kept apart from the stored allocation (Post-Leave OFF request stored as LOP)', ($L['post']['by_type']['OFF']['Pending'] ?? 0) === 1 && ($L['post']['alloc_days']['LOP'] ?? 0) == 1, $L['post'] ?? null);
if ($GHOST) {
    $all = api(array('action' => 'detail', 'section' => 'leave', 'kind' => 'pre', 'status' => 'approved', 'preset' => 'date', 'from' => $DA));
    $flag = false; foreach ($all['detail']['rows'] ?? array() as $r) if (strpos($r['name'], '(deleted profile)') !== false) $flag = true;
    t('3 a request of a deleted staff profile is counted and marked', $flag && ($all['detail']['total'] ?? 0) >= 2, $all['detail']['total'] ?? null);
}

/* ---- 4. periods and validation */
$pp = api(array('action' => 'options', 'preset' => 'period', 'from' => '2026-10-26'))['period'] ?? array();
$ps = (int)(api(array('action' => 'options'))['period_start_day'] ?? 1);
if ($ps === 26) {
    t('4 attendance period of 26-Oct is 26-Oct .. 25-Nov', ($pp['from'] ?? '') === '2026-10-26' && ($pp['to'] ?? '') === '2026-11-25', $pp);
    $pq = api(array('action' => 'options', 'preset' => 'period', 'from' => '2026-10-25'))['period'] ?? array();
    t('4 attendance period of 25-Oct is 26-Sep .. 25-Oct', ($pq['from'] ?? '') === '2026-09-26' && ($pq['to'] ?? '') === '2026-10-25', $pq);
} else echo "NOTE 4: the policy period start day is $ps here; the 26th-boundary checks are skipped\n";
$pm = api(array('action' => 'options', 'preset' => 'prev_month'))['period'] ?? array();
t('4 previous month is a whole calendar month', substr($pm['from'] ?? '', 8) === '01' && ($pm['to'] ?? '') === date('Y-m-t', strtotime($pm['from'] ?? 'now')), $pm);
foreach (array('invalid date' => array('preset' => 'date', 'from' => '2026-02-30'), 'to before from' => array('preset' => 'custom', 'from' => '2026-10-10', 'to' => '2026-10-01'),
               'range over 92 days' => array('preset' => 'custom', 'from' => '2026-01-01', 'to' => '2026-10-01'), 'SQL in a date' => array('preset' => 'date', 'from' => "2026-10-01' OR '1'='1")) as $n => $g) {
    $j = api(array_merge(array('action' => 'summary'), $g)); t("4 $n is refused with a message", ($j['ok'] ?? true) === false && ($j['error'] ?? '') !== '', $j);
}
foreach (array('unknown action' => array('action' => 'drop'), 'unknown metric' => array('action' => 'detail', 'section' => 'attendance', 'metric' => 'x', 'preset' => 'date', 'from' => $DA, 'category' => $CAT),
               'unknown section' => array('action' => 'detail', 'section' => 'x'), 'unknown status' => array('action' => 'detail', 'section' => 'leave', 'kind' => 'pre', 'status' => 'x')) as $n => $g) {
    $j = api($g); t("4 $n -> clear error", ($j['ok'] ?? true) === false && strpos($j['error'] ?? '', 'could not be loaded') === false, $j);
}
$big = api(array('action' => 'detail', 'section' => 'attendance', 'metric' => 'working', 'preset' => 'date', 'from' => $DA, 'page' => '999'));
t('4 a page past the end returns the last page', ($big['detail']['page'] ?? 0) === ($big['detail']['pages'] ?? -1), array($big['detail']['page'] ?? null, $big['detail']['pages'] ?? null));
$tr = api(array('action' => 'trend', 'preset' => 'custom', 'from' => '2026-10-10', 'to' => '2026-12-31'));
$last = end($tr['trend']['daily']);
t('4 trend: a day without imported punches is a gap (null), not zero', ($tr['ok'] ?? false) && $last['punched'] === null, $last);

/* ---- 5. no payroll anywhere */
$all = array();
foreach (array(array('action' => 'options'), array('action' => 'summary', 'preset' => 'month'), array('action' => 'attendance', 'preset' => 'date', 'from' => $DA, 'category' => $CAT),
               array('action' => 'trend', 'preset' => 'month'), array('action' => 'detail', 'section' => 'off'), array('action' => 'detail', 'section' => 'staff', 'metric' => 'active')) as $g) $all[] = json_encode(api($g));
$blob = strtolower(implode("\n", $all));
$hits = array(); foreach (array('gross', 'net_pay', '"net"', 'salary', 'deduction', 'lop_amount', 'payroll') as $w) if (strpos($blob, $w) !== false) $hits[] = $w;
t('5 no response carries payroll or salary data', !$hits, $hits);
$j = api(array('action' => 'detail', 'section' => 'payroll', 'month' => '2026-10-01', 'metric' => 'all'));
t('5 a payroll section request is refused as unknown', ($j['ok'] ?? true) === false && stripos($j['error'] ?? '', 'unknown') !== false, $j);
$src = ''; foreach (array('hr_dashboard.php', 'hr_dashboard_api.php', 'hr_dashboard_lib.php', 'assets/js/hr_dashboard.js', 'assets/css/hr_dashboard.css') as $f) $src .= file_get_contents($root . '/' . $f);
t('5 no dashboard file queries payroll result tables or links payroll pages', !preg_match('/staff_payroll_tb|staff_payroll_log|payroll_dashboard\.php|salary_statement|gross_pay|net_pay|lop_amount/i', $src));
$page = app_run('hr_dashboard.php', array('sid' => 'hrdp' . bin2hex(random_bytes(6)), 'session' => $S_GLOBAL, 'get' => array()));
$body = (string)substr($page, (int)strpos($page, 'id="hrd"'));
t('5 the page renders and shows no payroll section', strpos($page, 'id="hrd"') !== false && !preg_match('/payroll|salary/i', preg_replace('/<option value="period">[^<]*<\/option>/', '', $body)), substr(strip_tags($page), 0, 120));

/* ---- 6. access, migration 007 and links */
$floor = (int)one("SELECT COALESCE(MAX(id),0)+1 FROM basic_admin_menu_tb"); $cfloor = (int)one("SELECT COALESCE(MAX(id),0)+1 FROM admin_menu_category_tb");
snapshot('basic_admin_menu_tb', "id>=$floor"); snapshot('authentication_tb', "menu_id>=$floor"); snapshot('admin_menu_category_tb', "id>=$cfloor");
$menu_tables = function () { $o = array(); foreach (array('admin_menu_category_tb', 'basic_admin_menu_tb', 'authentication_tb') as $t) $o[$t] = one("SELECT CONCAT(COUNT(*),':',COALESCE(MAX(id),0),':',COALESCE(SUM(CRC32(CONCAT_WS('|',id,del))),0)) FROM $t"); return $o; };
$U_NOND = 999903; $U_SCOPE = 999904; $U_DEL = 999905; $U_GHOST = 999906;                     // scoped account; deleted account; rights without any account
$TU = "$U_OK,$U_NODASH,$U_NOND,$U_SCOPE,$U_DEL,$U_GHOST";
if ((int)one("SELECT COUNT(*) FROM web_account_setup WHERE id IN ($TU)") > 0) { fwrite(STDERR, "test account ids already in use\n"); exit(2); }
snapshot('authentication_tb', "user_id IN ($U_NOND,$U_SCOPE,$U_DEL,$U_GHOST)"); snapshot('web_account_setup', "id IN ($TU)"); snapshot('dept_authentication', "user_id IN ($TU)");
// accounts as index.php knows them: web_account_setup del=1 can log in; $U_DEL is a deleted account (del=0); $U_GHOST has rights rows but no account
foreach (array($U_OK => 'hrd-admin', $U_NODASH => 'hrd-nodash', $U_NOND => 'hrd-nond', $U_SCOPE => 'hrd-scope', $U_DEL => 'hrd-deleted') as $uid => $mid)
    ins('web_account_setup', array('id' => $uid, 'member_id' => $mid, 'member_name' => 'test', 'access_type' => 'Limit', 'del' => ($uid === $U_DEL) ? 0 : 1));
$menus = array_column(rowsOf("SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link='dashboard.php'"), 'id');
foreach ($menus as $m) {
    ins('authentication_tb', array('user_id' => $U_NODASH, 'menu_id' => $m, 'authentication' => 0, 'del' => 1));
    foreach (array($U_OK, $U_NOND, $U_SCOPE, $U_DEL, $U_GHOST) as $uid) ins('authentication_tb', array('user_id' => $uid, 'menu_id' => $m, 'authentication' => 1, 'del' => 1));
}
$S_OK = array('empusername_login' => 'hrd-admin', 'empuserauth_login' => 'Admin', 'empuserid_login' => (string)$U_OK);
$S_NODASH = array('empusername_login' => 'hrd-nodash', 'empuserauth_login' => 'Admin', 'empuserid_login' => (string)$U_NODASH);
$S_NOND = array('empusername_login' => 'hrd-nond', 'empuserauth_login' => 'Admin', 'empuserid_login' => (string)$U_NOND);
$j = api(array('action' => 'options'), array()); t('6 no session -> refused', ($j['ok'] ?? true) === false && stripos($j['error'] ?? '', 'log in') !== false, $j);
$j = api(array('action' => 'options'), $S_NODASH); t('6 admin without the Dashboard right -> refused', ($j['ok'] ?? true) === false && stripos($j['error'] ?? '', 'access') !== false, $j);
$j = api(array('action' => 'summary', 'preset' => 'date', 'from' => $DA, 'category' => $CAT), $S_OK); t('6 before 007: the Dashboard right opens the new dashboard', ($j['ok'] ?? false) === true, $j['error'] ?? '');
$pg = app_run('hr_dashboard.php', array('sid' => 'hrdp' . bin2hex(random_bytes(6)), 'session' => $S_OK, 'get' => array()));
t('6 related-page links only for pages the user may open (approval pages hidden for this user)', strpos($pg, 'href="staff_leave_approve.php"') === false && strpos($pg, 'href="dashboard.php"') !== false, substr(strip_tags($pg), 0, 80));
t('6 ... and shown to a Global user', strpos($page, 'href="staff_leave_approve.php"') !== false);
// staff scope: dept_authentication.dept_staff limits what an account sees, as on dashboard.php (dashboard_more.php staffAuthentication())
ins('dept_authentication', array('user_id' => $U_SCOPE, 'dept_staff' => " $P1 , $P2 ,", 'del' => 1));
$S_SCOPE = array('empusername_login' => 'hrd-scope', 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$U_SCOPE);
$C2 = (string)one("SELECT staff_id FROM staff_profile_tb WHERE id=$P2");
$mine = array($C1, $C2); sort($mine);
$codes = function ($j) { $c = array_values(array_unique(array_column($j['detail']['rows'] ?? array(), 'code'))); sort($c); return $c; };
$within = function ($j) use ($C1, $C2) { foreach ($j['detail']['rows'] ?? array() as $r) if (!in_array($r['code'], array($C1, $C2), true)) return false; return true; };
$sa = api(array('action' => 'attendance', 'preset' => 'date', 'from' => $DA), $S_SCOPE);       // no filter: the whole day, as this account may see it
t('6 scoped account: attendance covers only its two listed staff (no filter set)', ($sa['attendance']['counts']['scope'] ?? -1) === 2 && $codes(api(array('action' => 'detail', 'section' => 'attendance', 'metric' => 'scope', 'preset' => 'date', 'from' => $DA), $S_SCOPE)) === $mine, $sa['attendance']['counts'] ?? $sa);
$ss = api(array('action' => 'summary', 'preset' => 'custom', 'from' => $from, 'to' => $to), $S_SCOPE);
$wp = (int)one("SELECT COUNT(*) FROM att_leave_request WHERE del=1 AND from_date<='$to' AND to_date>='$from' AND staff_id IN ('$P1','$P2')");
$wq = (int)one("SELECT COUNT(*) FROM att_defaulter WHERE del=1 AND from_date<='$to' AND to_date>='$from' AND staff_id IN ('$P1','$P2')");
t('6 scoped account: staff figures and leave requests are only its staff', ($ss['staff']['counts']['active'] ?? -1) === 2 && ($ss['leave']['pre']['requests'] ?? -1) === $wp && ($ss['leave']['post']['requests'] ?? -1) === $wq && $wp > 0, array($ss['staff']['counts'] ?? $ss, $ss['leave']['pre']['requests'] ?? null, $wp, $ss['leave']['post']['requests'] ?? null, $wq));
t('6 scoped account: leave, staff and OFF lists hold only its staff', $within(api(array('action' => 'detail', 'section' => 'leave', 'kind' => 'pre', 'status' => 'all', 'preset' => 'custom', 'from' => $from, 'to' => $to), $S_SCOPE))
  && $codes(api(array('action' => 'detail', 'section' => 'staff', 'metric' => 'active', 'preset' => 'date', 'from' => $DA), $S_SCOPE)) === $mine && $within(api(array('action' => 'detail', 'section' => 'off', 'preset' => 'date', 'from' => $DA), $S_SCOPE)));
$tmax = 0; foreach (api(array('action' => 'trend', 'preset' => 'custom', 'from' => $from, 'to' => $to), $S_SCOPE)['trend']['daily'] ?? array(array('punched' => 99)) as $d) $tmax = max($tmax, (int)$d['punched'], (int)$d['pre_leave'], (int)$d['post_leave']);
t('6 scoped account: the trend counts at most its two staff', $tmax <= 2, $tmax);
$ua = api(array('action' => 'attendance', 'preset' => 'date', 'from' => $DA, 'category' => $CAT), $S_OK);
q("UPDATE dept_authentication SET dept_staff='' WHERE user_id=$U_SCOPE");                        // an empty list means no restriction
$sb = api(array('action' => 'attendance', 'preset' => 'date', 'from' => $DA, 'category' => $CAT), $S_SCOPE);
t('6 an empty staff list = no restriction (same figures as an unrestricted account)', ($sb['attendance']['counts'] ?? 1) === ($ua['attendance']['counts'] ?? 2) && ($ua['attendance']['counts']['scope'] ?? 0) >= 2, array($sb['attendance']['counts']['scope'] ?? $sb, $ua['attendance']['counts']['scope'] ?? $ua));
$side_link = function ($html, $href, $label) { return (bool)preg_match('#<a href="' . preg_quote($href, '#') . '"[^>]*>\s*<i[^>]*></i>\s*<span>' . preg_quote($label, '#') . '</span>#', $html); };
t('6 before 007: no New Dashboard menu entry; Dashboard is a direct sidebar link for a Dashboard-only user', !$side_link($pg, 'hr_dashboard.php', 'New Dashboard')
  && (bool)preg_match('#<li class="sub-menu[^"]*"><a href="dashboard\.php"[^>]*>\s*<i[^>]*></i>\s*<span>Dashboard</span></a></li>#', $pg), substr($pg, (int)strpos($pg, 'sidebar-menu'), 300));
// migration 007 on the DISPOSABLE database only (snapshotted above, restored at exit); the local restore and production are never touched
$login_first = function ($uid) { return one("SELECT A.sub_menu_link FROM basic_admin_menu_tb AS A INNER JOIN admin_menu_category_tb AS B ON A.category_id=B.id INNER JOIN authentication_tb AS C ON A.id=C.menu_id WHERE A.del=1 AND A.menu_enable=1 AND B.del=1 AND C.del=1 AND C.user_id='" . (int)$uid . "' AND C.authentication=1 ORDER BY B.category_order+0 ASC, A.main_menu_order+0 ASC LIMIT 0,1"); };   // index.php's first page after login
$dash_li = function ($html) { return preg_match('#<li class="sub-menu[^"]*"><a href="dashboard\.php"[^>]*>.*?</li>#s', $html, $m) ? $m[0] : ''; };
$land0 = $login_first($U_OK); $li0 = $dash_li($pg); $menu0 = $menu_tables();
$sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($root . '/database_updates/007_new_dashboard_menu.sql'));
foreach (array_filter(array_map('trim', explode(';', $sql))) as $st) q($st);
$row = rowsOf("SELECT id, category_id, main_menu_name, main_menu_order FROM basic_admin_menu_tb WHERE sub_menu_link='hr_dashboard.php'");
$dash = rowsOf("SELECT category_id, main_menu_order FROM basic_admin_menu_tb WHERE sub_menu_link='dashboard.php' AND del=1 AND menu_enable=1")[0];
$dcat = rowsOf("SELECT category_order FROM admin_menu_category_tb WHERE id=" . (int)$dash['category_id'])[0];
$ncat = rowsOf("SELECT id, category_name, category_order, created_by FROM admin_menu_category_tb WHERE category_name='New Dashboard'");
t('6 007 adds one New Dashboard category right after Dashboard', count($ncat) === 1 && (int)$ncat[0]['category_order'] === (int)$dcat['category_order'] + 1 && $ncat[0]['created_by'] === 'migration-007', $ncat);
t('6 ... and one New Dashboard menu row in it (not in the Dashboard category)', count($row) === 1 && $row[0]['main_menu_name'] === 'New Dashboard' && $row[0]['category_id'] === ($ncat[0]['id'] ?? 'x') && $row[0]['category_id'] !== $dash['category_id'], $row);
$nd = (int)($row[0]['id'] ?? 0);
$want = (int)one("SELECT COUNT(DISTINCT a.user_id) FROM authentication_tb a JOIN web_account_setup w ON w.id=a.user_id AND w.del=1 WHERE a.menu_id IN (" . implode(',', array_map('intval', $menus)) . ") AND a.authentication=1 AND a.del=1");
t('6 007 grants the new right to exactly the Dashboard holders with an active account', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id=$nd AND authentication=1 AND del=1") === $want && $want > 0 && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id=$nd AND user_id IN ($U_OK,$U_NOND,$U_SCOPE)") === 3, $want);
t('6 ... and nothing to a deleted account or to rights rows without an account', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id=$nd AND user_id IN ($U_DEL,$U_GHOST)") === 0
  && (int)one("SELECT COUNT(*) FROM authentication_tb a WHERE a.menu_id=$nd AND NOT EXISTS (SELECT 1 FROM web_account_setup w WHERE w.id=a.user_id AND w.del=1)") === 0);
t('6 007 leaves every existing menu, category and permission row as it was', (int)one("SELECT COUNT(*) FROM basic_admin_menu_tb WHERE id<$floor AND created_by='migration-007'") === 0 && rowsOf("SELECT category_id, main_menu_order FROM basic_admin_menu_tb WHERE sub_menu_link='dashboard.php' AND del=1 AND menu_enable=1")[0] === $dash);
foreach (array_filter(array_map('trim', explode(';', $sql))) as $st) q($st);
t('6 007 is safe to re-run (nothing added twice)', (int)one("SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link='hr_dashboard.php'") === 1 && (int)one("SELECT COUNT(*) FROM admin_menu_category_tb WHERE category_name='New Dashboard'") === 1 && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id=$nd") === $want);
$pg2 = app_run('hr_dashboard.php', array('sid' => 'hrdp' . bin2hex(random_bytes(6)), 'session' => $S_OK, 'get' => array()));
t('6 after 007: New Dashboard is its own direct sidebar entry', (bool)preg_match('#<li class="sub-menu[^"]*"><a href="hr_dashboard\.php"[^>]*>\s*<i[^>]*></i>\s*<span>New Dashboard</span></a></li>#', $pg2), substr($pg2, (int)strpos($pg2, 'sidebar-menu'), 400));
t('6 after 007: the Dashboard sidebar entry is byte-for-byte the same direct link as before', $li0 !== '' && $dash_li($pg2) === $li0, array($li0, $dash_li($pg2)));
t('6 after 007: the first page after login is still dashboard.php (no silent redirect)', $land0 === 'dashboard.php' && $login_first($U_OK) === 'dashboard.php', array($land0, $login_first($U_OK)));
q("UPDATE authentication_tb SET authentication=0 WHERE menu_id=$nd AND user_id=$U_NOND");
$pg3 = app_run('hr_dashboard.php', array('sid' => 'hrdp' . bin2hex(random_bytes(6)), 'session' => $S_NOND, 'get' => array()));
t('6 after 007: New Dashboard right removed -> page refused and no sidebar entry; Dashboard still listed', strpos($pg3, 'id="hrd"') === false && !$side_link($pg3, 'hr_dashboard.php', 'New Dashboard'), substr(strip_tags($pg3), 0, 160));
$j = api(array('action' => 'options'), $S_NOND); t('6 after 007: Dashboard right but New Dashboard right removed -> refused', ($j['ok'] ?? true) === false && stripos($j['error'] ?? '', 'access') !== false, $j);
$j = api(array('action' => 'options'), $S_OK); t('6 after 007: both rights -> allowed', ($j['ok'] ?? false) === true, $j['error'] ?? '');
foreach (array_filter(array_map('trim', explode(';', $sql))) as $st) q($st);                     // 007 again, after an administrator removed a right
$j = api(array('action' => 'options'), $S_NOND);
t('6 a re-run of 007 never re-grants a right an administrator removed', ($j['ok'] ?? true) === false && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id=$nd AND user_id=$U_NOND") === 1 && (int)one("SELECT MAX(authentication) FROM authentication_tb WHERE menu_id=$nd AND user_id=$U_NOND AND del=1") === 0, $j);
// an administrator grants the new menu to another user through the rights page (authentication_add.php inserts with created_by = their name)
ins('authentication_tb', array('user_id' => $U_NODASH, 'menu_id' => $nd, 'authentication' => 1, 'created_by' => 'hrd-admin', 'del' => 1));
$rb = preg_replace('/^\s*--.*$/m', '', file_get_contents($root . '/database_updates/007_new_dashboard_menu_rollback.sql'));
foreach (array_filter(array_map('trim', explode(';', $rb))) as $st) q($st);
t('6 the rollback removes the category, the menu row and the rights 007 created; Dashboard untouched', (int)one("SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link='hr_dashboard.php'") === 0 && (int)one("SELECT COUNT(*) FROM admin_menu_category_tb WHERE category_name='New Dashboard'") === 0 && (int)one("SELECT COUNT(*) FROM authentication_tb WHERE created_by='migration-007'") === 0 && (int)one("SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link='dashboard.php' AND del=1") === count($menus));
t('6 ... and nothing else: the right an administrator added is left as it was', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE menu_id=$nd AND created_by='hrd-admin' AND user_id=$U_NODASH") === 1);
q("DELETE FROM authentication_tb WHERE menu_id=$nd AND user_id=$U_NODASH AND created_by='hrd-admin'");   // the test's own row
t('6 after the rollback the three menu tables match their pre-007 state', $menu_tables() === $menu0, array($menu0, $menu_tables()));
$j = api(array('action' => 'summary'), null, array('x' => '1')); t('6 POST is refused (GET only)', ($j['ok'] ?? true) === false, $j);

/* ---- 7. read only, no HTML from data, existing dashboard untouched */
$tables_after = array(); foreach (array_keys($tables_before) as $t) $tables_after[$t] = one("SELECT CONCAT(COUNT(*),':',COALESCE(MAX(id),0)) FROM $t");
t('7 the endpoint wrote nothing (request, day and log tables unchanged)', $tables_before === $tables_after, array($tables_before, $tables_after));
$js = file_get_contents($root . '/assets/js/hr_dashboard.js');
t('7 the page script never inserts HTML (no innerHTML / insertAdjacentHTML / document.write)', !preg_match('/innerHTML|insertAdjacentHTML|document\.write|outerHTML/', $js));
t('7 the page loads the shared admin shell scripts like dashboard.php (header menus, session poll, log.js)', strpos($page, 'src="js/jquery.js"') !== false && strpos($page, 'src="js/bootstrap.min.js"') !== false && strpos($page, 'email_notification.js') !== false && strpos($page, 'log.js') !== false);
t('7 the endpoint opens a read-only session', strpos(file_get_contents($root . '/hr_dashboard_api.php'), "SET SESSION TRANSACTION READ ONLY") !== false);
$lib = file_get_contents($root . '/hr_dashboard_lib.php');
t('7 the library issues no INSERT / UPDATE / DELETE', !preg_match('/\b(INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM|REPLACE\s+INTO)\b/i', $lib));
$changed = trim((string)shell_exec('git -C ' . escapeshellarg($root) . ' status --porcelain -- dashboard.php dashboard_more.php dashboard_report.php dashboard_report_v2.php widget.php header.php sidebar.php'));
t('7 the existing dashboard files are unchanged', $changed === '', $changed);

echo "\nhr_dashboard_test: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
