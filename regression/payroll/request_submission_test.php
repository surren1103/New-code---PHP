<?PHP
/*
 * Regression test: staff-portal request submission (Pre-Leave, Post-Leave, Permission) and the Cancel Request list.
 *
 * - a request is saved and the handler answers 1 only then; the page shows "Request raised successfully." as a Bootstrap 5 alert (the staff
 *   portal loads Bootstrap 5.3: the former "fade in" alerts were transparent, so the acknowledgement was on the page but invisible);
 * - a refused or failed submission answers 2 with a visible error and saves nothing;
 * - a repeated submission does not create a second request (Pre-Leave: existing clash check; Post-Leave: existing "already waiting" check;
 *   Permission: identical pending/approved request refused);
 * - Cancel Request lists the staff member's eligible requests also without an att_access_tb row (that legacy table is empty in production);
 *   its existing rules are unchanged: Pre-Leave from today, Permission after today, status pending / approved / rejected; cancelling works.
 *
 * Plain staff session with real staff-portal rights. Needs the Leave & Permission Lock tables (production has them): when missing, they are
 * created from database_updates/006_period_lock.sql (if present) and dropped again at the end.
 * DISPOSABLE database only (the harness refuses any name not ending in _test). Run:   php regression/payroll/request_submission_test.php
 */
require_once __DIR__ . '/_payroll_test_lib.php';
require_once __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);

function ins($table, $vals)
{
    $cols = array(); $v = array();
    foreach (rowsOf("SHOW COLUMNS FROM $table") as $c) {
        $f = $c['Field'];
        if (strpos($c['Extra'], 'auto_increment') !== false && !array_key_exists($f, $vals)) continue;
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
function marker($out) { $p = strpos($out, '^^^^^'); return $p === false ? '' : substr($out, $p - 1, 1); }
function body($out) { $p = strpos($out, '^^^^^'); return $p === false ? $out : substr($out, $p + 5); }
function msg($out) { return substr(trim(preg_replace('/\s+/', ' ', strip_tags(body($out)))), 0, 120); }
function visible_alert($out) { return (bool)preg_match('/class="alert alert-danger[^"]*fade show/', body($out)) && !preg_match('/class="[^"]*\bfade in\b/', body($out)); }

/* ---- fixture: one active staff member with a working policy; real staff-portal rights; no att_access_tb row (as in production) */
$st = rowsOf("SELECT A.id, A.staff_id FROM staff_profile_tb A JOIN edu_setup_tb B ON B.id=A.job_category AND B.category='Category' AND B.del=1 WHERE A.del=1 AND A.releaving_date='0000-00-00' AND A.att_category IN ('27','28') AND TRIM(A.staff_bio_id)<>'' AND TRIM(A.staff_id)<>'' AND B.category_name NOT IN ('hostel','Teaching Basic Science','RIT Support') ORDER BY A.id LIMIT 1");
if (!$st) { fwrite(STDERR, "no fixture staff\n"); exit(2); }
$P = (int)$st[0]['id']; $C = $st[0]['staff_id'];
foreach (array('att_leave_request', 'att_leave_request_more', 'att_leave_task', 'att_defaulter', 'att_defaulter_more', 'att_permission_request', 'att_access_tb', 'admin_staff_authentication_tb') as $t) snapshot($t, "staff_id='$P'");
$floor = (int)one("SELECT COALESCE(MAX(id),0)+1 FROM basic_admin_menu_tb"); snapshot('basic_admin_menu_tb', "id>=$floor"); snapshot('authentication_tb', "menu_id>=$floor");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb"); $maxStaffLog = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_log_tb");
$created = array(); foreach (array('att_period_lock', 'att_period_lock_log') as $t) if (!(int)one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$t'")) $created[] = $t;
$sid = 'reqsub' . bin2hex(random_bytes(8));
register_shutdown_function(function () use ($maxLog, $maxStaffLog, $created, $sid) {
    restore_all(); q("DELETE FROM log_tb WHERE id>$maxLog"); q("DELETE FROM staff_log_tb WHERE id>$maxStaffLog");
    foreach ($created as $t) q("DROP TABLE IF EXISTS `$t`");
    @unlink(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sess_' . $sid);
});
if ($created) {
    $f = $root . '/database_updates/006_period_lock.sql';
    if (!is_file($f)) { fwrite(STDERR, "the Leave & Permission Lock tables are missing and database_updates/006_period_lock.sql is not here\n"); exit(2); }
    foreach (array_filter(array_map('trim', explode(';', preg_replace('/^\s*--.*$/m', '', file_get_contents($f))))) as $s) q($s);
}
foreach (array('att_leave_request_more', 'att_leave_request', 'att_leave_task', 'att_defaulter_more', 'att_defaulter', 'att_permission_request', 'att_access_tb') as $t) q("DELETE FROM $t WHERE staff_id='$P'");
foreach (rowsOf("SELECT id FROM basic_st_admin_menu_ui_tb WHERE menu_enable=1 AND sub_menu_link IN ('leave_request.php','defaulter_request.php','permission_request.php','cancel_request.php')") as $m)
    ins('admin_staff_authentication_tb', array('staff_id' => (string)$P, 'menu_id' => $m['id'], 'authentication' => 1, 'del' => 1));
$S = array('stclguserid_login' => (string)$P, 'stclgusername_login' => (string)$C, 'stclgusername_session_id' => '1');   // a plain staff session
$run = function ($script, $post = null) use ($sid, $S) { $o = array('sid' => $sid, 'session' => $S); if ($post !== null) $o['post'] = $post; return app_run($script, $o); };
$listed = function ($ref) use ($run) { return strpos($run('staff/cancel_request.php'), $ref) !== false; };
$cnt = function ($t, $w = '') use ($P) { return (int)one("SELECT COUNT(*) FROM $t WHERE del=1 AND staff_id='$P'" . ($w ? " AND $w" : '')); };

/* ---- 1. the pages show the acknowledgement as a visible Bootstrap 5 alert (static: the scripts that write it) */
$js = array('staff/leave_request.js' => file_get_contents("$root/staff/leave_request.js"), 'staff/defaulter_request.js' => file_get_contents("$root/staff/defaulter_request.js"), 'staff/permission_request.php' => file_get_contents("$root/staff/permission_request.php"));
foreach ($js as $f => $src) {
    t("1 $f: success = \"Request raised successfully.\" as a Bootstrap 5 alert", strpos($src, "req_alert('success', 'Request raised successfully.')") !== false && strpos($src, "fade show") !== false);
    t("1 $f: no Bootstrap 3 \"fade in\" alert left (transparent under Bootstrap 5)", !preg_match('/class="[^"]*\bfade in\b/', $src));
    t("1 $f: Submit is disabled while a request is saved", strpos($src, 'req_submit_busy(true)') !== false);
}
t('1 the Bootstrap the staff portal loads hides ".fade" without ".show" (why "fade in" was invisible)', strpos(file_get_contents("$root/staff/assets/css/bootstrap.min.css"), '.fade:not(.show){opacity:0}') !== false);
t('1 browsers load the changed scripts (cache-busting versions raised)', strpos(file_get_contents("$root/staff/leave_request.php"), 'leave_request.js?v=3') !== false && strpos(file_get_contents("$root/staff/defaulter_request.php"), 'defaulter_request.js?v=2') !== false);

/* ---- 2. Pre-Leave: success, failure, repeat, Cancel Request */
$page = $run('staff/leave_request.php');
preg_match('/name="csrf_token" id="csrf_token" value="([0-9a-f]+)"/', $page, $m); $csrf = $m[1] ?? '';
t('2 Pre-Leave page renders with its form token', $csrf !== '', substr(strip_tags($page), 0, 100));
$pre = function ($d, $token) { return array('csrf_token' => $token, 'leave_types' => 'Personal', 'leave_reason' => 'test', 'flag' => '2', 'f_leave' => 'lessone', 'f_fdate' => $d, 'f_tdate' => '', 'f_lsession' => 'fullday'); };
$out = $run('staff/leave_request_more.php', $pre(date('d-m-Y', strtotime('+3 day')), 'wrong-token'));
t('2 Pre-Leave without a valid form token: answer 2, visible error, nothing saved', marker($out) === '2' && visible_alert($out) && $cnt('att_leave_request') === 0, msg($out));
// the read-only preview (flag 1) tells working days from non-working days without saving anything
$work = null; $off = null;
for ($i = 1; $i <= 20 && ($work === null || $off === null); $i++) {
    $d = date('d-m-Y', strtotime("+$i day"));
    $pv = $run('staff/leave_request_more.php', array('leave' => 'lessone', 'fdate' => $d, 'tdate' => '', 'leave_type' => 'Personal', 'lsession' => 'fullday', 'flag' => '1'));
    if ($work === null && marker($pv) === '1') $work = $d;
    if ($off === null && marker($pv) !== '1' && stripos(msg($pv), 'not a working day') !== false) $off = $d;
}
t('2 Pre-Leave preview saves nothing', $cnt('att_leave_request') === 0);
$okday = null; $nonwork = null;
if ($off !== null) { $out = $run('staff/leave_request_more.php', $pre($off, $csrf)); $nonwork = array($off, $out); }
if ($work !== null) { $out = $run('staff/leave_request_more.php', $pre($work, $csrf)); if (marker($out) === '1') $okday = $work; }
t('2 Pre-Leave: a valid request is saved (pending) and the handler answers 1', $okday !== null && $cnt('att_leave_request', 'status=0') === 1 && $cnt('att_leave_request_more', 'status=0') === 1, $okday);
if ($nonwork) t('2 Pre-Leave on a non-working day: answer 2, visible error, nothing more saved', marker($nonwork[1]) === '2' && visible_alert($nonwork[1]) && $cnt('att_leave_request') === 1, array($nonwork[0], msg($nonwork[1])));
else echo "NOTE 2: no non-working day in the next 20 days for the fixture staff; the non-working-day refusal is not exercised\n";
$lr = rowsOf("SELECT id, request_id FROM att_leave_request WHERE del=1 AND staff_id='$P' AND status=0")[0] ?? array('id' => 0, 'request_id' => 'x');
$again = $run('staff/leave_request_more.php', $pre($okday ?? '01-01-2000', $csrf));
t('2 Pre-Leave sent again: refused (existing clash check), still one request', marker($again) === '2' && visible_alert($again) && $cnt('att_leave_request') === 1, msg($again));
t('2 Cancel Request lists the new Pre-Leave without an att_access_tb row', $cnt('att_access_tb') === 0 && $listed('LR' . $lr['request_id']), 'LR' . $lr['request_id']);

/* ---- 3. Permission: success, failure, repeat, Cancel Request */
$pd = date('d-m-Y', strtotime('+1 day'));
$perm = array('permission_type' => 'official', 'fdate' => $pd, 'ftime' => '02:00 PM', 'ttime' => '03:00 PM', 'flag' => '1');
$out = $run('staff/permission_request_more.php', array('permission_type' => 'official', 'fdate' => date('d-m-Y', strtotime('-1 day')), 'ftime' => '10:00 AM', 'ttime' => '11:00 AM', 'flag' => '1'));
t('3 Permission in the past: answer 2, visible error, nothing saved', marker($out) === '2' && visible_alert($out) && $cnt('att_permission_request') === 0, msg($out));
$out = $run('staff/permission_request_more.php', $perm);
$pr = rowsOf("SELECT id, request_id FROM att_permission_request WHERE del=1 AND staff_id='$P'");
t('3 Permission: a valid request is saved (pending) and the handler answers 1 with its receipt', marker($out) === '1' && count($pr) === 1 && strpos(body($out), 'PR' . ($pr[0]['request_id'] ?? 'x')) !== false, msg($out));
$again = $run('staff/permission_request_more.php', $perm);
t('3 Permission sent again: refused with a visible message, still one request', marker($again) === '2' && visible_alert($again) && strpos(msg($again), 'already exists') !== false && $cnt('att_permission_request') === 1, msg($again));
$other = $run('staff/permission_request_more.php', array_merge($perm, array('ftime' => '04:00 PM', 'ttime' => '05:00 PM')));
t('3 Permission for another time the same day is still accepted', marker($other) === '1' && $cnt('att_permission_request') === 2, msg($other));
t('3 Cancel Request lists the new Permission without an att_access_tb row', $listed('PR' . ($pr[0]['request_id'] ?? 'x')));
$src = file_get_contents("$root/staff/permission_request_more.php");
t('3 Permission reports success only after exactly one row was inserted', strpos($src, 'mysqli_affected_rows($pr_db)===1') !== false && strpos($src, "GET_LOCK('cis_permission_request'") !== false && strpos($src, "RELEASE_LOCK('cis_permission_request')") !== false);

/* ---- 4. Post-Leave: success, failure, repeat (through the page's own entry list, preview and submit) */
$list = $run('staff/defaulter_request.php');
$arr = function ($name) use ($list) { preg_match_all('/name="' . preg_quote($name, '/') . '\[\]" value="([^"]*)"/', $list, $m); return $m[1]; };
$fd = $arr('f_date'); $fs = $arr('f_session'); $td = $arr('t_date'); $ts = $arr('t_session'); $lt = $arr('leave_type');
// an entry outside a closed payroll period (Payroll Close refuses those first: closed_payroll_period_test.php)
require_once $root . '/leave_lock_lib.php';
$pick = null; foreach ($fd as $i => $d) if (cis_plock_check($db, array($P), array(array($d, $td[$i] ?? $d)), false, 'only')['ok']) { $pick = $i; break; }
if ($pick === null) echo "NOTE 4: the fixture staff has no Post-Leave entry in an open payroll period here; the Post-Leave submission checks are skipped\n";
else {
    $form = $run('staff/defaulter_request.php', array('submit' => (string)$pick, 'f_date' => $fd, 'f_session' => $fs, 't_date' => $td, 't_session' => $ts, 'leave_type' => $lt));
    $hid = function ($name) use ($form) { return preg_match('/name="' . $name . '" id="' . $name . '" value="([^"]*)"/', $form, $m) ? $m[1] : ''; };
    $e = array('leave_day' => $hid('leave_day'), 'leave_opt' => $hid('leave_opt'), 'from_date' => $hid('from_date'), 'to_date' => $hid('to_date'), 'from_session' => $hid('from_session'), 'to_session' => $hid('to_session'), 'csrf_token' => $hid('csrf_token'));
    $kind = $e['leave_opt'] === 'a' ? 'Personal' : '';
    $prev = $run('staff/defaulter_request_more.php', array('leave' => $e['leave_day'], 'fdate' => $e['from_date'], 'tdate' => $e['to_date'], 'leave_opt' => $e['leave_opt'], 'fsession' => $e['from_session'], 'tsession' => $e['to_session'], 'leave_type' => $kind, 'flag' => '1'));
    $pv = function ($name) use ($prev) { preg_match_all("/name='" . preg_quote($name, '/') . "\\[\\]' id='[^']*' value='([^']*)'/", $prev, $m); return $m[1]; };
    $submit = array_merge($e, array('leave_types' => $kind, 'leave_apply' => 'Others', 'od_types' => '', 'leave_reason' => 'test', 'leave_dt' => $pv('leave_dt'), 'leave_session' => $pv('leave_session'), 'att_leave_type' => $pv('att_leave_type'), 'flag' => '2'));
    t('4 Post-Leave: the chosen entry and its preview are read from the pages', $e['csrf_token'] !== '' && $e['from_date'] !== '' && count($submit['leave_dt']) > 0, array($e['from_date'], $e['leave_opt'], count($submit['leave_dt'])));
    $out = $run('staff/defaulter_request_more.php', array_merge($submit, array('csrf_token' => 'wrong')));
    t('4 Post-Leave with an expired form token: answer 2, visible error, nothing saved', marker($out) === '2' && visible_alert($out) && $cnt('att_defaulter') === 0, msg($out));
    $out = $run('staff/defaulter_request_more.php', array_merge($submit, array('leave_apply' => '')));
    t('4 Post-Leave with a field missing: answer 2, visible error, nothing saved', marker($out) === '2' && visible_alert($out) && $cnt('att_defaulter') === 0, msg($out));
    $out = $run('staff/defaulter_request_more.php', $submit);
    t('4 Post-Leave: a valid request is saved (pending) and the handler answers 1', marker($out) === '1' && $cnt('att_defaulter', 'status=0') === 1, msg($out));
    $again = $run('staff/defaulter_request_more.php', $submit);
    t('4 Post-Leave sent again: refused with a visible message (existing "already waiting" check), still one request', marker($again) === '2' && visible_alert($again) && $cnt('att_defaulter') === 1, msg($again));
}

/* ---- 5. Cancel Request rules unchanged, and cancelling works */
$fut = date('Y-m-d', strtotime('+20 day')); $past = date('Y-m-d', strtotime('-2 day')); $today = date('Y-m-d');
$mk = function ($status, $from, $rid) use ($P) { $id = ins('att_leave_request', array('request_id' => $rid, 'staff_id' => (string)$P, 'staff_img' => '', 'leave_for' => 'lessone', 'from_date' => $from, 'to_date' => $from, 'leave_type' => 'Personal', 'status' => $status, 'del' => 1));
    ins('att_leave_request_more', array('request_id' => $id, 'staff_id' => (string)$P, 'req_date' => $from, 'r_session' => 'fullday', 'r_att' => 'CL', 'm_att' => 'CL', 'cl_days' => '1', 'status' => $status, 'del' => 1)); return $id; };
$mk(1, $fut, 993101); $mk(2, $fut, 993102); $mk(3, $fut, 993103); $mk(0, $past, 993104);
$mp = function ($status, $from, $rid) use ($P) { return ins('att_permission_request', array('request_id' => $rid, 'staff_id' => (string)$P, 'staff_img' => '', 'from_date' => "$from 10:00:00", 'to_date' => "$from 11:00:00", 'p_type' => 'official', 'status' => $status, 'del' => 1)); };
$mp(3, date('Y-m-d', strtotime('+5 day')), 993201); $mp(0, $today, 993202);
$cp = $run('staff/cancel_request.php');
t('5 still listed as before: approved and rejected future Pre-Leave (status below 3)', strpos($cp, 'LR993101') !== false && strpos($cp, 'LR993102') !== false);
t('5 still not listed: cancelled Pre-Leave, Pre-Leave that started in the past', strpos($cp, 'LR993103') === false && strpos($cp, 'LR993104') === false);
t('5 still not listed: cancelled Permission, Permission for today (the list starts after today)', strpos($cp, 'PR993201') === false && strpos($cp, 'PR993202') === false);
$out = $run('staff/cancel_request.php', array('ldelete' => 'Confirm', 'lconfirm' => (string)$lr['id']));
t('5 cancelling the new Pre-Leave sets the request and its day rows to cancelled and drops it from the list', (int)one("SELECT status FROM att_leave_request WHERE id=" . (int)$lr['id']) === 3 && (int)one("SELECT COUNT(*) FROM att_leave_request_more WHERE request_id=" . (int)$lr['id'] . " AND status<>3") === 0 && strpos($out, 'Leave Request Cancelled') !== false && strpos($out, 'LR' . $lr['request_id']) === false, msg($out));
$out = $run('staff/cancel_request.php', array('pdelete' => 'Confirm', 'pconfirm' => (string)($pr[0]['id'] ?? 0)));
t('5 cancelling the new Permission sets it to cancelled and drops it from the list', (int)one("SELECT status FROM att_permission_request WHERE id=" . (int)($pr[0]['id'] ?? 0)) === 3 && strpos($out, 'PR' . ($pr[0]['request_id'] ?? 'x')) === false, msg($out));
$someone = rowsOf("SELECT id, status FROM att_permission_request WHERE del=1 AND staff_id<>'$P' AND status<3 ORDER BY id DESC LIMIT 1");
if ($someone) { $sid2 = (int)$someone[0]['id']; snapshot('att_permission_request', "id=$sid2"); $run('staff/cancel_request.php', array('pdelete' => 'Confirm', 'pconfirm' => (string)$sid2));
    t("5 another staff member's request cannot be cancelled from this account", (int)one("SELECT status FROM att_permission_request WHERE id=$sid2") === (int)$someone[0]['status']); }
else echo "NOTE 5: no other staff member's uncancelled permission here; the cross-account cancel check is skipped\n";
t('5 the Cancel Request list no longer depends on att_access_tb', strpos(file_get_contents("$root/staff/cancel_request.php"), 'INNER JOIN att_access_tb') === false);

echo "\nrequest_submission_test: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
