<?PHP
/*
 * Regression test: the Reason field of the staff-portal Post-Leave request (staff/defaulter_request.php).
 *
 * Bug covered: the form showed two text areas. "Reason" (leave_reason, the one the submit saves) sat inside the Leave-type block, which the page script shows
 * only for Absent entries, so Late and Permission requests could never be given a reason; the day preview (defaulter_request_more.php flag 1) added a
 * second, unlabelled text area (req_comments[]) that the submit never read, so whatever was typed there was lost.
 * Expected now: one Reason text area, outside the Leave and OD For blocks, shown for Absent, Late and Permission; the preview adds none; the reason is saved
 * with the request for all three; it stays optional with the 500-character limit; Unauthorized / Others, Leave (Personal / OD / OFF) and OD For behave as before.
 *
 * Plain staff session with real staff-portal rights, on a staff member who has open Absent, Late and Permission entries in an open payroll period
 * (found with the read-only entry list). Requests it creates, its rights rows and the log rows are removed at the end (snapshot / restore).
 * The page script runs in node (_postleave_page_js.js). DISPOSABLE database only (the harness refuses any name not ending in _test).
 *   php regression/payroll/postleave_reason_test.php
 */
require_once __DIR__ . '/_payroll_test_lib.php';
require_once __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$GLOBALS['__CIS_MYSQLI'] = $db;
require_once $root . '/staff_attendance.php';
$GLOBALS['__CIS_MYSQLI'] = $db;
require_once $root . '/staff_postleave_lib.php';

/* one row with the table's own defaults for the columns not given (as request_submission_test.php) */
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

/* ---- 1. the markup (static) */
$page = file_get_contents("$root/staff/defaulter_request.php");
$more = file_get_contents("$root/staff/defaulter_request_more.php");
t('1 the Post-Leave page has exactly one text area, named leave_reason', preg_match_all('/<textarea\b/i', $page) === 1 && preg_match('/<textarea name="leave_reason" id="leave_reason"/', $page) === 1);
t('1 the day preview (defaulter_request_more.php) no longer adds a text area (req_comments[] was never read by the submit)', stripos($more, '<textarea') === false && strpos($more, "name='req_comments[]'") === false);
t('1 the submit still saves leave_reason as the reason, limited by CIS_PL_REASON_MAX (500)', strpos($more, "\$req_comments=\$_POST['leave_reason'];") !== false && CIS_PL_REASON_MAX === 500 && strpos($page, "maxlength=\"'.CIS_PL_REASON_MAX.'\"") !== false);
t('1 the page script still loads as defaulter_request.js?v=2 (unchanged)', strpos($page, 'defaulter_request.js?v=2') !== false);
t('1 the preview no longer reads the removed req_comments field (the receipt still reads the saved req_comments column)', strpos($more, "\$_POST['req_comments']") === false && strpos($more, "\$row_request['req_comments']") !== false);

/* ---- fixture: a staff member with open Absent, Late and Permission entries in an open payroll period (read-only search) */
$fix = null;
foreach (rowsOf("SELECT A.id, A.staff_id, A.att_category FROM staff_profile_tb A JOIN edu_setup_tb B ON B.id=A.job_category AND B.category='Category' AND B.del=1 WHERE A.del=1 AND A.releaving_date='0000-00-00' AND A.att_category IN ('27','28') AND TRIM(A.staff_bio_id)<>'' AND TRIM(A.staff_id)<>'' AND B.category_name NOT IN ('hostel','Teaching Basic Science','RIT Support') ORDER BY A.id LIMIT 60") as $s) {
    $lp = getLPTime($s['att_category']);
    $by = array('a' => array(), 'la' => array(), 'pe' => array());
    foreach (cis_pl_entries($db, $s, $lp) as $e)
        if ($e['state'] === 'open' && isset($by[$e['type']]) && cis_plock_check($db, array((int)$s['id']), array(array($e['from_date'], $e['to_date'])), false, 'only')['ok']) $by[$e['type']][] = $e;
    if (count($by['a']) >= 1 && count($by['la']) >= 2 && count($by['pe']) >= 2) { $fix = array('staff' => $s, 'lp' => $lp, 'by' => $by); break; }
}
if (!$fix) { fwrite(STDERR, "no staff member with open Absent, Late (2) and Permission (2) entries in an open payroll period on this database\n"); exit(2); }
$P = (int)$fix['staff']['id']; $C = $fix['staff']['staff_id'];
$odTypes = cis_pl_od_types($fix['lp']);
foreach (array('att_defaulter', 'att_defaulter_more', 'admin_staff_authentication_tb') as $t) snapshot($t, "staff_id='$P'");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb"); $maxStaffLog = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_log_tb");
$sid = 'plreason' . bin2hex(random_bytes(8));
register_shutdown_function(function () use ($maxLog, $maxStaffLog, $sid) {
    restore_all(); q("DELETE FROM log_tb WHERE id>$maxLog"); q("DELETE FROM staff_log_tb WHERE id>$maxStaffLog");
    @unlink(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sess_' . $sid);
});
q("DELETE FROM admin_staff_authentication_tb WHERE staff_id='$P'");
foreach (rowsOf("SELECT id FROM basic_st_admin_menu_ui_tb WHERE menu_enable=1 AND sub_menu_link='defaulter_request.php'") as $m)
    ins('admin_staff_authentication_tb', array('staff_id' => (string)$P, 'menu_id' => $m['id'], 'authentication' => 1, 'del' => 1));
$S = array('stclguserid_login' => (string)$P, 'stclgusername_login' => (string)$C, 'stclgusername_session_id' => '1');
$run = function ($script, $post = null) use ($sid, $S) { $o = array('sid' => $sid, 'session' => $S); if ($post !== null) $o['post'] = $post; return app_run($script, $o); };
$maxReq = (int)one("SELECT COALESCE(MAX(id),0) FROM att_defaulter");   // requests made by this test are the ones above it
$requests = function ($w = '') use ($P, $maxReq) { return rowsOf("SELECT id, leave_type, leave_auth, leave_stype, req_comments, status FROM att_defaulter WHERE del=1 AND staff_id='$P' AND id>$maxReq" . ($w ? " AND $w" : '') . " ORDER BY id"); };
$before = 0;

/* the form for one entry (the page renders the posted entry), its hidden fields and the day preview of a kind */
$form = function ($e) use ($run) {
    $html = $run('staff/defaulter_request.php', array('submit' => '0', 'f_date' => array($e['from_date']), 'f_session' => array($e['from_session']), 't_date' => array($e['to_date']), 't_session' => array($e['to_session']), 'leave_type' => array($e['type'])));
    $h = array(); foreach (array('leave_day', 'leave_opt', 'from_date', 'to_date', 'from_session', 'to_session', 'csrf_token') as $n) $h[$n] = preg_match('/name="' . $n . '" id="' . $n . '" value="([^"]*)"/', $html, $m) ? $m[1] : '';
    return array($html, $h);
};
$preview = function ($h, $kind) use ($run) {
    return $run('staff/defaulter_request_more.php', array('leave' => $h['leave_day'], 'fdate' => $h['from_date'], 'tdate' => $h['to_date'], 'leave_opt' => $h['leave_opt'], 'fsession' => $h['from_session'], 'tsession' => $h['to_session'], 'leave_type' => $kind, 'flag' => '1'));
};
$days = function ($prev) { $r = array(); foreach (array('leave_dt', 'leave_session', 'att_leave_type') as $n) { preg_match_all("/name='" . $n . "\\[\\]' id='[^']*' value='([^']*)'/", $prev, $m); $r[$n] = $m[1]; } return $r; };
$submit = function ($h, $prev, $kind, $od, $reason) use ($run, $days) {
    return $run('staff/defaulter_request_more.php', array_merge($h, $days($prev), array('leave_types' => $kind, 'leave_apply' => 'Others', 'od_types' => $od, 'leave_reason' => $reason, 'flag' => '2')));
};
$ui = function ($html, $prev, $apply, $types, $od) use ($root) {
    $f = tempnam(sys_get_temp_dir(), 'plr');
    file_put_contents($f, json_encode(array('form' => $html, 'preview' => $prev, 'leave_apply' => $apply, 'leave_types' => $types, 'od_types' => $od)));
    $out = shell_exec('node ' . escapeshellarg(__DIR__ . '/_postleave_page_js.js') . ' ' . escapeshellarg("$root/staff/defaulter_request.js") . ' ' . escapeshellarg($f) . ' 2>&1');
    @unlink($f);
    $r = json_decode(trim((string)$out), true);
    return is_array($r) ? $r : array('error' => substr((string)$out, 0, 300));
};
$reasonOk = function ($r) { $t = $r['textareas'] ?? array(); return count($t) === 1 && $t[0]['name'] === 'leave_reason' && $t[0]['shown'] && $t[0]['maxlength'] === '500' && !array_intersect($t[0]['inside'], array('ltype_ref', 'odtype_ref', 'leavetype_ref')); };

$names = array('a' => 'Absent', 'la' => 'Late', 'pe' => 'Permission');
$ent = array('a' => $fix['by']['a'][0], 'la' => $fix['by']['la'][0], 'pe' => $fix['by']['pe'][0]);
$F = array();
foreach ($ent as $type => $e) $F[$type] = $form($e);

/* ---- 2. what the staff member sees (the page script in node, on the real form and the real day preview) */
foreach ($F as $type => $f) {
    list($html, $h) = $f;
    t("2 {$names[$type]}: the form renders the chosen entry", $h['leave_opt'] === $type && $h['from_date'] === $ent[$type]['from_date'] && $h['csrf_token'] !== '', $h);
    t("2 {$names[$type]}: the page sent to the browser carries no developer comment about the Reason field", strpos($html, 'CIS_PL_REASON_MAX') === false && strpos($html, '<!-- Reason') === false);
    $r = $ui($html, '', null, null, null);
    t("2 {$names[$type]}: before Unauthorized / Others is chosen - Reason is shown; Leave, OD For and Submit are hidden", $reasonOk($r) && !$r['ltype_ref'] && !$r['odtype_ref'] && !$r['submit_ref'] && $r['preview_calls'] === 0, $r);
}
// Absent: Leave choices, OD For only for OD (when the policy has OD types), the preview adds no text area
list($html, $h) = $F['a'];
$pp = $preview($h, 'Personal');
$r = $ui($html, $pp, 1, null, null);
t('2 Absent, Others chosen, no Leave yet: Leave block and Reason shown; OD For hidden; no preview yet', $reasonOk($r) && $r['ltype_ref'] && !$r['odtype_ref'] && $r['preview_calls'] === 0, $r);
$r = $ui($html, $pp, 1, 0, null);
t('2 Absent + Personal: one preview, its day rows are shown with no text area, Submit shown, OD For hidden, still one Reason', $reasonOk($r) && $r['ltype_ref'] && !$r['odtype_ref'] && $r['preview_calls'] === 1 && $r['preview_rows'] > 0 && $r['preview_textareas'] === 0 && $r['submit_ref'], $r);
$r = $ui($html, $preview($h, 'OFF'), 0, 2, null);
t('2 Absent + OFF (Unauthorized): OD For hidden, Reason shown, preview made', $reasonOk($r) && $r['ltype_ref'] && !$r['odtype_ref'] && $r['preview_calls'] === 1 && $r['preview_textareas'] === 0, $r);
if ($odTypes) {
    $po = $preview($h, 'OD');
    $r = $ui($html, $po, 1, 1, null);
    t('2 Absent + OD, no OD For chosen: OD For radios shown (' . count($odTypes) . '), no preview, Submit hidden, Reason shown', $reasonOk($r) && $r['odtype_ref'] && $r['od_radios_shown'] === count($odTypes) && $r['preview_calls'] === 0 && !$r['submit_ref'], $r);
    $r = $ui($html, $po, 1, 1, 0);
    t('2 Absent + OD + an OD For choice: preview made with no text area, Reason shown', $reasonOk($r) && $r['odtype_ref'] && $r['preview_calls'] === 1 && $r['preview_textareas'] === 0, $r);
} else echo "NOTE 2: the fixture policy has no OD types; the OD For radio checks are skipped\n";
foreach (array('la', 'pe') as $type) {
    list($html, $h) = $F[$type];
    $p = $preview($h, '');
    $r = $ui($html, $p, 1, null, null);
    t("2 {$names[$type]}, Others chosen: Reason shown; Leave and OD For stay hidden; preview with no text area; Submit shown", $reasonOk($r) && !$r['ltype_ref'] && !$r['odtype_ref'] && $r['preview_calls'] === 1 && $r['preview_textareas'] === 0 && $r['submit_ref'], $r);
}

/* ---- 3. the reason is saved with the request, for all three entry types (real submit; created rows removed at the end) */
list($html, $h) = $F['a'];
if ($odTypes) {
    $out = $submit($h, $preview($h, 'OD'), 'OD', '', 'od without type');
    t('3 Absent + OD without an OD For choice is still refused, nothing saved (validation unchanged)', marker($out) === '2' && count($requests()) === $before, msg($out));
}
$reasonA = "Fever <b>& \"cold\"</b> - doctor's note";
$out = $submit($h, $preview($h, 'Personal'), 'Personal', '', $reasonA);
$rq = $requests("leave_type='a'");
t('3 Absent: saved (pending) with the reason exactly as typed', marker($out) === '1' && count($rq) === 1 && $rq[0]['req_comments'] === $reasonA && (int)$rq[0]['status'] === 0, array(msg($out), $rq));
t('3 Absent: the receipt shows the reason, HTML-escaped', strpos(body($out), 'Reason: ' . htmlspecialchars($reasonA, ENT_QUOTES, 'UTF-8')) !== false);

list($html, $h) = $F['la'];
$out = $submit($h, $preview($h, ''), '', '', 'Bus breakdown on the way');
$rq = $requests("leave_type='la'");
t('3 Late: saved with the reason (before the fix it could not be entered at all)', marker($out) === '1' && count($rq) === 1 && $rq[0]['req_comments'] === 'Bus breakdown on the way', array(msg($out), $rq));
list($html2, $h2) = $form($fix['by']['la'][1]);
$out = $submit($h2, $preview($h2, ''), '', '', '');
$rq = $requests("leave_type='la'");
t('3 Late without a reason: still accepted (Reason stays optional), saved with an empty reason', marker($out) === '1' && count($rq) === 2 && $rq[1]['req_comments'] === '', array(msg($out), $rq));

list($html, $h) = $F['pe'];
$long = str_repeat('é', 501);
$out = $submit($h, $preview($h, ''), '', '', $long);
t('3 Permission with a 501-character reason: refused with the existing limit message, nothing saved', marker($out) === '2' && stripos(msg($out), '500 characters') !== false && count($requests("leave_type='pe'")) === 0, msg($out));
$ok500 = str_repeat('é', 500);
$out = $submit($h, $preview($h, ''), '', '', $ok500);
$rq = $requests("leave_type='pe'");
t('3 Permission with a 500-character (multibyte) reason: saved complete', marker($out) === '1' && count($rq) === 1 && $rq[0]['req_comments'] === $ok500, array(msg($out), count($rq), isset($rq[0]) ? mb_strlen($rq[0]['req_comments']) : null));
list($html2, $h2) = $form($fix['by']['pe'][1]);
$out = $submit($h2, $preview($h2, ''), '', '', "  Hospital visit\x07  ");
$rq = $requests("leave_type='pe'");
t('3 Permission: the reason is trimmed and control characters removed, as before (cis_pl_clean_reason)', marker($out) === '1' && count($rq) === 2 && $rq[1]['req_comments'] === 'Hospital visit', array(msg($out), $rq));
t('3 every saved request is pending under Unauthorized / Others as chosen; no other staff member was touched', count($requests()) === 5 && !$requests("(status<>0 OR leave_auth<>'Others')") && !rowsOf("SELECT id FROM att_defaulter WHERE id>$maxReq AND staff_id<>'$P'"));

echo "\npostleave_reason_test: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
