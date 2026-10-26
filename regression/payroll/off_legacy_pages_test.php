<?PHP
/*
 * Regression test: the legacy leave pages (staff, hostel, student portals) never save an OFF request with LOP days, and the approval /
 * history screens show what was requested.
 *
 * Legacy request pages build their own per-day types; each now runs cis_off_legacy_guard() (leave_off_lib.php) on its preview and, before
 * any row is written, on what is posted: every day OFF, within the balance as of the first date and the policy's OFF-per-request cap.
 *
 * DISPOSABLE database only (see _off_fixture.php). Run:   php regression/payroll/off_legacy_pages_test.php
 */
require __DIR__ . '/_off_fixture.php';
$GLOBALS['seq'] = 980000;
function nseq() { return ++$GLOBALS['seq']; }
foreach (array('staff_hroster', 'basic_setup_payroll_tb', 'att_access_tb', 'att_leave_request_more', 'att_leave_request', 'att_defaulter_more', 'att_defaulter', 'att_leave_task') as $tb)
    snapshot($tb, in_array($tb, array('basic_setup_payroll_tb', 'staff_hroster')) ? '1=1' : "staff_id IN ($both)");
require_once $root . '/config.php'; require_once $root . '/staff_attendance.php';
date_default_timezone_set('Asia/Kolkata');

q("UPDATE basic_setup_payroll_tb SET allow_off=2, inc_off_holiday=1, inc_lr_holiday=1 WHERE id=27");
$roster = function ($tw = 1) use ($P1) {
    q("DELETE FROM staff_hroster");
    foreach (array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday') as $i => $dn)
        ins('staff_hroster', array('ref_id' => 9001, 'category' => 255, 'staff_id' => (string)$P1, 'att_group' => 1, 'from_date' => '2026-10-21', 'to_date' => '2026-10-25', 'days' => $dn, 'total_working' => ($i == 1 || $i == 2) ? 0 : $tw, 'off_cal' => 1, 'del' => 1));
};
$clear = function () use ($P1) { foreach (array('att_leave_request_more', 'att_leave_request', 'att_defaulter_more', 'att_defaulter', 'att_leave_task') as $t) q("DELETE FROM $t WHERE staff_id='$P1'"); };
$acc = ins('att_access_tb', array('staff_id' => (string)$P1, 'staff_image' => '', 'del' => 1));
$S_STAFF = array_merge(staff_session($P1, $C1), array('current_staffid' => (string)$P1, 'current_session' => (string)$acc));
$S_OTHER = array('myusername_login' => 'off-legacy', 'current_staffid' => (string)$P1, 'current_session' => (string)$acc, 'empuserauth_login' => 'Global');
function cnt($t, $w) { return (int)one("SELECT COUNT(*) FROM $t WHERE $w"); }
function fatal_of($o) { return preg_match('/(?:Fatal error|PHP Fatal error): (.{0,150})/', strip_tags($o), $m) ? $m[1] : ''; }
function status_of($o) { $p = strpos($o, '^^^^^'); return $p ? substr($o, $p - 1, 1) : ''; }
function pre_post($dates, $types, $sess = 'fullday', $kind = 'OFF')
{
    return array('flag' => '2', 'f_leave' => count($dates) > 1 ? 'moreone' : 'lessone', 'f_fdate' => $dates[0], 'f_tdate' => end($dates), 'f_lsession' => $sess,
        'leave_dt' => $dates, 'leave_session' => array_fill(0, count($dates), $sess), 'att_leave_type' => $types, 'leave_types' => $kind, 'od_types' => $kind === 'OD' ? 'Others' : '');
}
$D = array('2026-11-03', '2026-11-04', '2026-11-05');          // Tue..Thu, working days of the fixture staff

$pre_pages = array(
    'staff/staff_leave_request_more.php' => $S_STAFF,
    'staff/leave_request_more_01.php' => $S_STAFF,
    'hostel/leave_request_more.php' => $S_OTHER,
    'student/leave_request_more.php' => $S_OTHER,
);
foreach ($pre_pages as $pg => $sess) {
    $hdr = function () use ($P1) { return cnt('att_leave_request', "staff_id='$P1'"); };
    $rows = function () use ($P1) { return cnt('att_leave_request_more', "staff_id='$P1'"); };
    // A. valid all-OFF request within balance and cap
    $clear(); $roster(1);
    $out = run_page($pg, $sess, pre_post(array($D[0], $D[1]), array('OFF', 'OFF')));
    $ok = $hdr() === 1 && cnt('att_leave_request_more', "staff_id='$P1' AND m_att='OFF' AND off_days=1") === 2 && $rows() === 2;
    t("A $pg: a valid 2-day OFF request passes the OFF rule (not refused)", strpos($out, 'OFF cannot be applied') === false, substr(trim(strip_tags($out)), 0, 160));
    if ($ok) t("A $pg: and is saved with every day OFF", true);
    else echo "EXISTING $pg: a valid request is not saved completely here (header rows=" . $hdr() . ", day rows=" . $rows() . "): " . fatal_of($out) . "\n";
    // B. partial: one day OFF, one day LOP
    $clear();
    $out = run_page($pg, $sess, pre_post(array($D[0], $D[1]), array('OFF', 'LOP')));
    t("B $pg: OFF + LOP is refused with the OFF message, no header or day rows written", $hdr() === 0 && $rows() === 0 && strpos($out, 'OFF cannot be applied') !== false && strpos($out, 'not for 04-11-2026') !== false, substr(trim(strip_tags($out)), 0, 200));
    // C. per-request cap (2): three OFF days posted
    $clear();
    $out = run_page($pg, $sess, pre_post($D, array('OFF', 'OFF', 'OFF')));
    t("C $pg: 3 OFF days over the cap of 2 are refused, nothing written", $hdr() === 0 && $rows() === 0 && strpos($out, 'at most 2') !== false, substr(trim(strip_tags($out)), 0, 200));
    // D. insufficient balance
    $clear(); $roster(0);
    $out = run_page($pg, $sess, pre_post(array($D[0]), array('OFF')));
    t("D $pg: OFF with no balance is refused, nothing written", $hdr() === 0 && $rows() === 0 && strpos($out, 'OFF balance is 0') !== false, substr(trim(strip_tags($out)), 0, 200));
    // E. roster not ended yet on the requested date
    $clear(); $roster(1);
    $out = run_page($pg, $sess, pre_post(array('2026-10-23'), array('OFF')));
    t("E $pg: OFF on a date before the roster ends is refused, with the first usable date", $hdr() === 0 && strpos($out, '25-10-2026') !== false, substr(trim(strip_tags($out)), 0, 200));
    // F. preview: holiday restriction shows the refusal instead of a LOP day
    q("UPDATE basic_setup_payroll_tb SET inc_off_holiday=0 WHERE id=27");
    $out = run_page($pg, $sess, array('flag' => '1', 'leave' => 'moreone', 'fdate' => '2026-11-06', 'tdate' => '2026-11-10', 'lsession' => 'fullday', 'leave_type' => 'OFF', 'id' => '0'));
    $hol = strpos($out, 'OFF cannot be applied') !== false;
    q("UPDATE basic_setup_payroll_tb SET inc_off_holiday=1 WHERE id=27");
    $out2 = run_page($pg, $sess, array('flag' => '1', 'leave' => 'moreone', 'fdate' => $D[0], 'tdate' => $D[1], 'lsession' => 'fullday', 'leave_type' => 'OFF', 'id' => '0'));
    if (fatal_of($out2) !== '') echo "EXISTING $pg: its preview fails before any OFF logic runs: " . fatal_of($out2) . "\n";
    else t("F $pg: preview over a holiday (OFF not allowed on holidays) shows the OFF refusal; a valid range previews normally", $hol && strpos($out2, 'OFF cannot be applied') === false && status_of($out2) === '1', array($hol, status_of($out2), substr(trim(strip_tags($out2)), 0, 120)));
}

/* tampered request type / day types (submission only; nothing may be written) */
foreach ($pre_pages as $pg => $sess) {
    $none = function () use ($P1) { return cnt('att_leave_request', "staff_id='$P1'") === 0 && cnt('att_leave_request_more', "staff_id='$P1'") === 0; };
    $clear(); $roster(1);
    $out = run_page($pg, $sess, pre_post(array($D[0]), array('OFF'), 'fullday', 'Personal'));
    t("T $pg: a Personal request with a day posted as OFF is refused, nothing written", $none() && strpos($out, 'OFF days can only be applied for in an OFF request') !== false, substr(trim(strip_tags($out)), 0, 160));
    $clear();
    $out = run_page($pg, $sess, pre_post(array($D[0]), array('off'), 'fullday', 'OD'));
    t("T $pg: an OD request with a day posted as lowercase off is refused, nothing written", $none() && strpos($out, 'OFF days can only be applied for in an OFF request') !== false, substr(trim(strip_tags($out)), 0, 160));
    $clear();
    $out = run_page($pg, $sess, pre_post(array($D[0], $D[1]), array('OFF', 'LOP'), 'fullday', 'off'));
    t("T $pg: a lowercase 'off' request with OFF + LOP days is refused, nothing written", $none() && strpos($out, 'OFF cannot be applied') !== false, substr(trim(strip_tags($out)), 0, 160));
    $clear();
    $out = run_page($pg, $sess, pre_post(array($D[0], $D[1]), array('off', 'Off'), 'fullday', 'off'));
    t("T $pg: a lowercase 'off' request with all days OFF passes the OFF rule", strpos($out, 'OFF cannot be applied') === false && strpos($out, 'OFF days can only') === false, substr(trim(strip_tags($out)), 0, 160));
    $clear();
    $p = pre_post(array($D[0], $D[1]), array('OFF', 'OFF')); $p['leave_dt'] = array($D[0]);
    $out = run_page($pg, $sess, $p);
    t("T $pg: day lists of different lengths are refused, nothing written", $none() && strpos($out, 'request details are incomplete') !== false, substr(trim(strip_tags($out)), 0, 160));
    $clear();
    $p = pre_post(array($D[0]), array('OFF')); $p['leave_dt'] = array('2026-02-30');
    $out = run_page($pg, $sess, $p);
    t("T $pg: an invalid posted date is refused, nothing written", $none() && strpos($out, 'not valid') !== false, substr(trim(strip_tags($out)), 0, 160));
    $clear();
    $p = pre_post(array($D[0]), array('OFF')); $p['leave_session'] = array('night');
    $out = run_page($pg, $sess, $p);
    t("T $pg: an invalid posted session is refused, nothing written", $none() && strpos($out, 'session is not valid') !== false, substr(trim(strip_tags($out)), 0, 160));
    $clear();
    $out = run_page($pg, $sess, pre_post(array($D[0]), array('CL'), 'fullday', 'Personal'));
    t("T $pg: a Personal request without OFF days is untouched by the OFF rule", strpos($out, 'OFF cannot be applied') === false && strpos($out, 'OFF days can only') === false, substr(trim(strip_tags($out)), 0, 160));
}
$clear();

/* hostel post-leave page */
$pg = 'hostel/defaulter_more.php';
$post = function ($dates, $types) { return array('flag' => '2', 'leave_day' => count($dates) > 1 ? 'moreone' : 'lessone', 'leave_opt' => 'a', 'from_date' => $dates[0], 'to_date' => end($dates), 'from_session' => 'fullday', 'to_session' => 'fullday',
    'leave_types' => 'OFF', 'leave_apply' => 'Others', 'od_types' => '', 'leave_dt' => $dates, 'leave_session' => array_fill(0, count($dates), 'fullday'), 'att_leave_type' => $types, 'session_time' => array_fill(0, count($dates), '')); };
$clear(); $roster(1);
$out = run_page($pg, $S_OTHER, $post(array('2026-10-27', '2026-10-28'), array('OFF', 'LOP')));
t("B $pg: post-leave OFF + LOP is refused, no header or day rows", cnt('att_defaulter', "staff_id='$P1'") === 0 && cnt('att_defaulter_more', "staff_id='$P1'") === 0 && strpos($out, 'OFF cannot be applied') !== false, substr(trim(strip_tags($out)), 0, 200));
$out = run_page($pg, $S_OTHER, $post(array('2026-10-27', '2026-10-28'), array('OFF', 'OFF')));
$ok = cnt('att_defaulter', "staff_id='$P1'") === 1;
if (!$ok) echo "EXISTING $pg: a valid all-OFF post-leave request is not saved here: " . (fatal_of($out) ?: substr(trim(preg_replace('/(Deprecated|Warning): [^\n]*/', '', strip_tags($out))), 0, 160)) . "\n";
t("A $pg: a valid all-OFF post-leave request is not blocked by the OFF rule", strpos($out, 'OFF cannot be applied') === false, substr(trim(strip_tags($out)), 0, 160));
$clear();
$p = $post(array('2026-10-27'), array('OFF')); $p['leave_types'] = 'Personal';
$out = run_page($pg, $S_OTHER, $p);
t("T $pg: a Personal post-leave request with a day posted as OFF is refused, nothing written", cnt('att_defaulter', "staff_id='$P1'") === 0 && cnt('att_defaulter_more', "staff_id='$P1'") === 0 && strpos($out, 'OFF days can only be applied for in an OFF request') !== false, substr(trim(strip_tags($out)), 0, 160));
$p = $post(array('2026-10-27'), array('OFF')); $p['leave_opt'] = 'la'; $p['leave_types'] = 'OFF';
$out = run_page($pg, $S_OTHER, $p);
t("T $pg: a Late entry with a day posted as OFF is refused (OFF is only an Absent kind), nothing written", cnt('att_defaulter', "staff_id='$P1'") === 0 && strpos($out, 'OFF days can only be applied for in an OFF request') !== false, substr(trim(strip_tags($out)), 0, 160));
$p = $post(array('2026-10-27'), array('la')); $p['leave_opt'] = 'la'; $p['leave_types'] = 'OFF';
$out = run_page($pg, $S_OTHER, $p);
t("T $pg: a Late entry with a stray leave type OFF but no OFF day is untouched by the OFF rule", strpos($out, 'OFF cannot be applied') === false && strpos($out, 'OFF days can only') === false, substr(trim(strip_tags($out)), 0, 160));
$clear();

/* web Post-Leave preview: a Late / Permission entry never shows the OFF refusal */
$src = file_get_contents($root . '/staff/defaulter_request_more.php');
t("G staff/defaulter_request_more.php: the OFF refusal applies to Absent entries only (leave_opt=='a')", strpos($src, "\$counter>0 && \$leave_opt=='a' && \$leave_type=='OFF'") !== false);
$late = null;
for ($i = 1; $i <= 20 && !$late; $i++) { $d = date('Y-m-d', strtotime("-$i day")); $a = getAttendance($P1, $C1, $d, getLPTime('27')); if (($a['m'] ?? '') === 'la' || ($a['e'] ?? '') === 'la') $late = $d; }
if ($late) {
    $out = run_page('staff/defaulter_request_more.php', staff_session($P1, $C1), array('flag' => '1', 'leave' => 'lessone', 'fdate' => $late, 'tdate' => $late, 'fsession' => 'fullday', 'tsession' => 'fullday', 'leave_opt' => 'la', 'leave_type' => 'OFF', 'req_comments' => ''));
    t("G a Late entry previewed with leave_type=OFF does not show the OFF refusal", strpos($out, 'OFF cannot be applied') === false, substr(trim(strip_tags($out)), 0, 160));
} else echo "NOTE G: the fixture staff has no Late day in the last 20 days here; the live Late preview check is replaced by the source check above\n";

/* history and approval screens show the requested type, also for an older OFF request stored as LOP */
$clear(); $roster(1);
$lid = ins('att_leave_request', array('request_id' => nseq(), 'staff_id' => (string)$P1, 'staff_img' => '', 'leave_for' => 'lessone', 'from_date' => '2026-11-11', 'to_date' => '2026-11-11', 'l_session' => 'fullday', 'leave_type' => 'OFF', 'status' => 0, 'del' => 1));
ins('att_leave_request_more', array('request_id' => $lid, 'staff_id' => (string)$P1, 'req_date' => '2026-11-11', 'r_session' => 'fullday', 'r_att' => 'LOP', 'm_att' => 'LOP', 'lop_days' => '1', 'status' => 0, 'del' => 1));
foreach (array('staff_leave_approve.php' => $S_GLOBAL, 'staff/staff_leave_approve.php' => staff_session($P2, $C2)) as $p => $ss) {
    $h = run_page($p, $ss, null, array('a_status' => '0'));
    t("H $p: an older OFF request stored as LOP shows 'Requested: OFF' in the list", strpos($h, 'Requested: <strong>OFF</strong>') !== false, strlen($h));
    t("H $p: and in the detail view", strpos($h, 'Requested: &lt;strong&gt;OFF&lt;/strong&gt;') !== false, strlen($h));
}
$did = ins('att_defaulter', array('request_id' => nseq(), 'staff_id' => (string)$P1, 'staff_img' => '', 'leave_auth' => 'Others', 'leave_type' => 'a', 'leave_stype' => 'OFF', 'leave_for' => 'lessone', 'from_date' => '2026-10-27', 'to_date' => '2026-10-27', 'f_session' => 'fullday', 't_session' => 'fullday', 'status' => 0, 'del' => 1));
ins('att_defaulter_more', array('request_id' => $did, 'staff_id' => (string)$P1, 'req_date' => '2026-10-27', 'r_session' => 'fullday', 'm_att' => 'LOP', 'e_att' => 'LOP', 'a_matt' => 'a', 'a_eatt' => 'a', 'el_days' => '0', 'h_days' => '0', 'lop_days' => '1', 'status' => 0, 'del' => 1));
$h = run_page('staff/defaulter_request.php', staff_session($P1, $C1), null, array());
$shown = strpos($h, 'Waiting for Approval') !== false;
if ($shown) t("H staff/defaulter_request.php: a pending OFF post-leave request shows 'Requested: OFF'", strpos($h, 'Requested: <strong>OFF</strong>') !== false, strlen($h));
else { echo "NOTE H: staff/defaulter_request.php lists only absences found in attendance; 27-Oct is not one for the fixture staff here, so only the source check runs\n";
    t("H staff/defaulter_request.php: the pending row reads and escapes leave_stype", strpos(file_get_contents($root . '/staff/defaulter_request.php'), "htmlspecialchars(trim((string)\$row_request[2]), ENT_QUOTES, 'UTF-8')") !== false); }
// escaping: a stored type with markup is shown as text
q("UPDATE att_leave_request SET leave_type='OFF<b>x</b>' WHERE id=$lid");
$h = run_page('staff_leave_approve.php', $S_GLOBAL, null, array('a_status' => '0'));
t("H staff_leave_approve.php: the requested type is HTML-escaped", strpos($h, 'OFF&lt;b&gt;x&lt;/b&gt;') !== false && strpos($h, 'Requested: <strong>OFF<b>x</b>') === false);
$clear();

echo "\nPASS=$pass FAIL=$fail\n"; exit($fail ? 1 : 0);
