<?PHP
/*
 * Regression test: the admin Individual Calendar (individual_calendar.php) shows the staff member's biometric punch times, and its
 * "Unauthorized" labels match the absences it counts.
 *
 * - IN / OUT come from the punch rows the attendance engine reads (getBiomericAtt(): tktno = staff_bio_id or '0'+staff_bio_id, any device;
 *   IN = first punch, OUT = latest punch at least 10 minutes later). The page used to look them up by the staff code plus a list of device
 *   names that the punch import does not store (it stores the biometric ID and the device number), so no time was ever shown.
 * - On every scheduled day the admin calendar shows the same IN / OUT as the staff portal calendar (staff/att_report.php, the engine's values);
 *   on a day off with punches it still shows them, the status stays H.
 * - A full-day unauthorized absence reads "Unauthorized: Ab" (it read "Unauthorized: FN: Ab": the label block's if / else-if chain was broken),
 *   a forenoon-only one "Unauthorized: FN: Ab", an afternoon-only one "Unauthorized: AN: Ab"; the labels and the totals equal the staff portal's.
 * - Display only: day statuses and the totals row are the engine's; rendering the page writes nothing.
 * Fixture: one active staff member (biometric ID set and different from the staff code, normal Mon-Sat schedule, no roster, no requests and
 * no punches in the test week 5-11 Oct 2026); test punches are added to punchtimedetails_20263 and removed again at the end.
 * DISPOSABLE database only (the harness refuses any name not ending in _test). Run:   php regression/payroll/individual_calendar_punch_display_test.php
 */
require_once __DIR__ . '/_payroll_test_lib.php';
require_once __DIR__ . '/_app_child.php';

$PT = 'punchtimedetails_20263';
$cands = rowsOf("SELECT A.id, A.staff_id, A.staff_bio_id, A.att_category FROM staff_profile_tb A WHERE A.del=1 AND A.releaving_date='0000-00-00' AND A.joined_date<='2026-09-26' AND TRIM(A.staff_bio_id)<>'' AND TRIM(A.staff_bio_id)<>TRIM(A.staff_id)
  AND (SELECT COUNT(*) FROM staff_profile_tb X WHERE X.del=1 AND X.staff_id=A.staff_id)=1
  AND EXISTS (SELECT 1 FROM staff_att_time T WHERE T.del=1 AND T.staff_id=A.id AND T.from_date<='2026-10-05' AND T.to_date>='2026-10-11' AND T.days='monday')
  AND NOT EXISTS (SELECT 1 FROM $PT P WHERE P.tktno IN (A.staff_bio_id, CONCAT('0',A.staff_bio_id), A.staff_id) AND P.p_date>='2026-10-05' AND P.p_date<'2026-10-12')
  AND NOT EXISTS (SELECT 1 FROM staff_hroster H JOIN staff_hroster_config B ON B.id=H.ref_id AND B.del=1 WHERE H.del=1 AND FIND_IN_SET(A.id, H.staff_id) AND B.to_date>='2026-09-26' AND B.from_date<='2026-10-25')
  AND NOT EXISTS (SELECT 1 FROM att_defaulter_more D WHERE D.del=1 AND D.staff_id=A.id AND D.req_date BETWEEN '2026-10-05' AND '2026-10-11')
  AND NOT EXISTS (SELECT 1 FROM att_leave_request_more D WHERE D.del=1 AND D.staff_id=A.id AND D.req_date BETWEEN '2026-10-05' AND '2026-10-11')
  AND NOT EXISTS (SELECT 1 FROM att_permission_request D WHERE D.del=1 AND D.staff_id=A.id AND DATE(D.from_date) BETWEEN '2026-10-05' AND '2026-10-11')
  AND NOT EXISTS (SELECT 1 FROM staff_att_comp D WHERE D.del=1 AND D.staff_id=A.id AND D.att_date BETWEEN '2026-10-05' AND '2026-10-11')
  ORDER BY A.id LIMIT 30");
$attn = function ($who, $d) { return json_decode(app_run('staff/att_report.php', array('session' => array(), 'fn' => 'attendance', 'fnargs' => array($who['id'], $who['staff_id'], $d, $who['att_category']))), true); };
$P = null; $SCH = array();
foreach ($cands as $c) {   // the week must follow the normal schedule (Mon-Sat scheduled, Sunday not) and Post-Leave must reach back over it
    $lp = json_decode(app_run('staff/att_report.php', array('session' => array(), 'fn' => 'getLPTime', 'fnargs' => array($c['att_category']))), true);
    if ((int)($lp['defaulter_apply'] ?? 0) < 25 || (string)($lp['o']['day_type'] ?? '') === '1') continue;
    $ok = true; $sch = array();
    foreach (array('05', '06', '07', '08', '09', '10', '11') as $dd) {
        $a = $attn($c, "2026-10-$dd"); $t = $a['time'] ?? array();
        if ($dd === '11' ? (($t[0] ?? '') !== 'H') : (($t[0] ?? '') !== 'W' || ($a['mt'] ?? '') !== '' || !$t[1] || !$t[2])) { $ok = false; break; }
        $sch[$dd] = array($t[1], $t[2]);
    }
    if ($ok) { $P = $c; $SCH = $sch; $LP = $lp; break; }
}
if (!$P) { fwrite(STDERR, "no fixture staff: need an active staff member with a biometric ID, a normal Mon-Sat schedule and nothing recorded in 5-11 Oct 2026\n"); exit(2); }
$bio = trim($P['staff_bio_id']);

/* ---- snapshot, then the test punches (times relative to each day's schedule) */
$floor = (int)one("SELECT COALESCE(MAX(id),0)+1 FROM $PT");
snapshot($PT, "id>=$floor");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb"); $maxStaffLog = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_log_tb");
register_shutdown_function(function () use ($maxLog, $maxStaffLog) { restore_all(); q("DELETE FROM log_tb WHERE id>$maxLog"); q("DELETE FROM staff_log_tb WHERE id>$maxStaffLog"); });
$at = function ($dd, $which, $min) use ($SCH) { return date('Y-m-d H:i:s', strtotime("2026-10-$dd " . ($which === 'mid' ? date('H:i:s', (strtotime("2026-10-$dd {$SCH[$dd][0]}") + strtotime("2026-10-$dd {$SCH[$dd][1]}")) / 2) : $SCH[$dd][$which === 'in' ? 0 : 1])) + $min * 60); };
$P_ROWS = array(
    '05' => array(array($at('05', 'in', -20), '19'), array($at('05', 'in', -20), '19'), array($at('05', 'out', 15), '19')),   // duplicate first punch
    '06' => array(array($at('06', 'in', -10), '20'), array($at('06', 'in', -5), '20'), array($at('06', 'mid', 0), '19'), array($at('06', 'out', 5), '21')),   // 2nd punch within 10 min; latest wins
    '07' => array(array($at('07', 'in', -10), '19')),                                     // morning only: FN present, AN absent
    '08' => array(array($at('08', 'mid', -5), '19'), array($at('08', 'out', 10), '19')),  // arrives just before mid-day: FN absent, AN present
    '09' => array(),                                                                      // no punch: full-day absent
    '10' => array(array($at('10', 'in', -15), '22'), array($at('10', 'out', 20), '22')),
    '11' => array(array('2026-10-11 10:00:00', '19'), array('2026-10-11 12:30:00', '19')),  // Sunday (not scheduled) with punches
);
$i = 0;
foreach ($P_ROWS as $dd => $rows) foreach ($rows as $r) { $i++; q("INSERT INTO $PT (ptid, tktno, hhmm, tmmm, hh_mm, flag, p_date, sno, in_out) VALUES ('" . (900000 + $i) . "', '" . esc($bio) . "', '', 'regression-test', '', '{$r[1]}', '{$r[0]}', 0, '')"); }
$fx = array(); foreach (array('05' => 'p/p', '06' => 'p/p', '07' => 'p/a', '08' => 'a/p', '09' => 'a/a', '10' => 'p/p') as $dd => $w) { $a = $attn($P, "2026-10-$dd"); if (($a['m'] ?? '') . '/' . ($a['e'] ?? '') !== $w) $fx[$dd] = array('engine' => ($a['m'] ?? '') . '/' . ($a['e'] ?? ''), 'fixture needs' => $w); }
if ($fx) { fwrite(STDERR, "fixture punches do not give the intended sessions for this staff member's policy: " . json_encode($fx) . "\n"); exit(2); }
$expect = array();   // what the engine's rule gives for each test day: IN = first punch, OUT = latest punch >= 10 min after it
foreach ($P_ROWS as $dd => $rows) {
    if (!$rows) { $expect[$dd] = array('', '', '', ''); continue; }
    usort($rows, function ($a, $b) { return strcmp($a[0], $b[0]); });
    $in = $rows[0]; $out = null; foreach ($rows as $k => $r) if ($k > 0 && strtotime($r[0]) >= strtotime($in[0]) + 600) $out = $r;
    $expect[$dd] = array(date('h:i a', strtotime($in[0])), $in[1], $out ? date('h:i a', strtotime($out[0])) : '', $out ? $out[1] : '');
}

/* ---- both calendars for the payroll period 26 Sep - 25 Oct 2026 */
$q = array('staff_id' => $P['staff_id'], 'm1' => '2026-09-26', 'm2' => '2026-10-25');
$ADMIN = array('empusername_login' => 'calendar-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$counts = function () use ($PT) { $o = array(); foreach (array($PT, 'att_defaulter', 'att_defaulter_more', 'att_leave_request_more', 'att_permission_request', 'staff_payroll_tb', 'staff_hroster', 'igCache') as $t) if (one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$t'")) $o[$t] = one("SELECT COUNT(*) FROM `$t`"); return $o; };
$before = $counts();
$admin_html = app_run('individual_calendar.php', array('session' => $ADMIN, 'get' => $q));
$portal_html = app_run('staff/att_report.php', array('session' => array('stclgusername_login' => (string)$P['staff_id'], 'stclguserid_login' => (string)$P['id'], 'stclgusername_session_id' => '1'), 'get' => array('m1' => $q['m1'], 'm2' => $q['m2'])));
$after = $counts();
$cells = function ($html, $portal) {
    $o = array();
    preg_match_all('#<td class="calendar-day"[^>]*><div[^>]*><p class="day-number">(\d+)\s*</p><p class="event">(.*?)</p>(.*?)</div>(?:<small>(.*?)</small>)?</td>#s', $html, $m, PREG_SET_ORDER);
    foreach ($m as $c) {
        $label = preg_match('#<p class="event_name">(.*?)</p>#s', $c[3], $l) ? trim(html_entity_decode(strip_tags($l[1]))) : '';
        $io = array('', '', '', ''); $s = $c[4] ?? '';
        if ($portal) {
            if (preg_match('#<b>IN</b><span class="t12">([^<]+)</span>#', $s, $x)) $io[0] = strtolower($x[1]);
            if (preg_match('#<b>OUT</b><span class="t12">([^<]+)</span>#', $s, $x)) $io[2] = strtolower($x[1]);
        } else if (preg_match('#In: </strong>(\d\d:\d\d [ap]m) - ([^<]*?) <br><strong>Out: </strong>(?:(\d\d:\d\d [ap]m) - (.*))?$#s', $s, $x)) $io = array($x[1], $x[2], $x[3] ?? '', $x[4] ?? '');
        $o[str_pad($c[1], 2, '0', STR_PAD_LEFT)] = array('flag' => trim(strip_tags($c[2])), 'label' => $label, 'io' => $io, 'raw' => $s);
    }
    return $o;
};
$A = $cells($admin_html, false); $S = $cells($portal_html, true);
t('1 both calendars render the 30 days of the period', count($A) === 30 && count($S) === 30, array(count($A), count($S)));

/* ---- IN / OUT */
foreach (array('05' => 'a duplicate first punch', '06' => 'a second punch within 10 minutes is not the OUT; the latest punch is', '07' => 'a single punch: IN only', '08' => 'a late arrival', '10' => 'another device') as $dd => $why)
    t("2 $dd Oct ($why): admin IN / OUT and device = the punch rows", ($A[$dd]['io'] ?? null) === $expect[$dd], array('page' => $A[$dd]['io'] ?? null, 'expected' => $expect[$dd]));
t('3 09 Oct (no punch): no IN / OUT text', ($A['09']['io'] ?? null) === array('', '', '', '') && strpos($A['09']['raw'] ?? 'x', 'In:') === false, $A['09']['raw'] ?? null);
$mismatch = array(); $shown = 0;
foreach ($S as $dd => $c) if ($c['io'][0] !== '' || $c['io'][2] !== '') { $shown++; if ($A[$dd]['io'][0] !== $c['io'][0] || $A[$dd]['io'][2] !== $c['io'][2]) $mismatch[$dd] = array('admin' => $A[$dd]['io'], 'portal' => $c['io']); }
t("4 every day the staff portal shows a time ($shown days in the period): the admin calendar shows the same IN / OUT", $shown >= 5 && !$mismatch, $mismatch);
t('5 Sunday 11 Oct (not scheduled) with punches: status stays H, the admin calendar still shows the punches, the portal shows none (engine reads punches on scheduled days only)',
  ($A['11']['flag'] ?? '') === 'H' && ($S['11']['flag'] ?? '') === 'H' && ($A['11']['io'] ?? null) === $expect['11'] && ($S['11']['io'][0] ?? 'x') === '', array($A['11'] ?? null, $S['11']['io'] ?? null));

/* ---- statuses and labels */
$want = array('05' => array('X', ''), '06' => array('X', ''), '07' => array('/A', 'Unauthorized: AN: Ab'), '08' => array('A\\', 'Unauthorized: FN: Ab'), '09' => array('A', 'Unauthorized: Ab'), '10' => array('X', ''));
foreach ($want as $dd => $w) t("6 $dd Oct: status {$w[0]}, label '" . ($w[1] ?: '(none)') . "' on both calendars",
    ($A[$dd]['flag'] ?? '') === $w[0] && ($A[$dd]['label'] ?? '') === $w[1] && ($S[$dd]['flag'] ?? '') === $w[0] && ($S[$dd]['label'] ?? '') === $w[1], array('admin' => $A[$dd] ?? null, 'portal' => $S[$dd] ?? null));
$diff = array(); foreach ($S as $dd => $c) if (($A[$dd]['flag'] ?? '') !== $c['flag'] || ($A[$dd]['label'] ?? '') !== $c['label']) $diff[$dd] = array('admin' => array($A[$dd]['flag'] ?? '', $A[$dd]['label'] ?? ''), 'portal' => array($c['flag'], $c['label']));
t('7 every day of the period: same status and label on the admin and staff portal calendars', !$diff, $diff);

/* ---- totals and no writes */
$tot_admin = array(); foreach (array('Working Days', 'Present', 'Leave', 'Absent', 'Late', 'Permission') as $k) $tot_admin[$k] = preg_match('#>' . $k . '</td>\s*<td[^>]*><strong>([\d.]+)</strong>#', $admin_html, $x) ? (float)$x[1] : null;
$tot_portal = array(); foreach (array('Working Days', 'Present', 'Leave', 'Absent', 'Late', 'Permission') as $k) $tot_portal[$k] = preg_match('#>' . $k . ': <strong>([\d.]+)</strong>#', $portal_html, $x) ? (float)$x[1] : null;
t('8 totals row: present, absent, working days ... equal the staff portal\'s', !in_array(null, $tot_admin, true) && $tot_admin['Working Days'] === $tot_portal['Working Days'] && $tot_admin['Present'] === $tot_portal['Present'] && $tot_admin['Absent'] === $tot_portal['Absent'] && $tot_admin['Leave'] === $tot_portal['Leave'], array('admin' => $tot_admin, 'portal' => $tot_portal));
t('9 rendering the calendars writes no attendance, request, payroll, roster or punch rows', $before === $after, array($before, $after));

/* ---- a staff member without a biometric ID: no time is shown (nothing is looked up by an empty ID) and the page still renders */
$nobio = rowsOf("SELECT A.staff_id FROM staff_profile_tb A WHERE A.del=1 AND A.releaving_date='0000-00-00' AND TRIM(A.staff_bio_id)='' AND TRIM(A.staff_id)<>'' AND (SELECT COUNT(*) FROM staff_profile_tb X WHERE X.del=1 AND X.staff_id=A.staff_id)=1 LIMIT 1");
if ($nobio) { $h = app_run('individual_calendar.php', array('session' => $ADMIN, 'get' => array('staff_id' => $nobio[0]['staff_id'], 'm1' => '2026-09-26', 'm2' => '2026-10-25'))); $n = count($cells($h, false));
  t('10 staff member without a biometric ID: the calendar renders, with no IN / OUT', $n === 30 && strpos($h, 'In: </strong>') === false, $n); }
else echo "SKIP 10 (no active staff member without a biometric ID in this database)\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
