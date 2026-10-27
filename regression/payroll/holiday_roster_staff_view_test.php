<?PHP
/*
 * Regression test: an OFF / working-day change made in the Holiday Roster (staff_holiday_roster.php) is what the staff member sees.
 *
 * The staff portal reads the roster live: the calendar / attendance pages call getAttendance() (staff_attendance.php) and the dashboard's
 * OFF figure comes from getAvailableLeave(). Checked after every save made through the real admin page:
 * - created / changed / reversed rosters show on the right person and dates; another staff member and the days around the roster do not move;
 * - a roster narrowed inside its roster period: the days of the period outside the person's roster rows follow their normal schedule again
 *   (they used to become days off, because only the roster period was checked);
 * - a save whose row dates fall outside the roster period is refused and nothing is lost (the group used to vanish while the page said
 *   "Success"); a second roster row for the same person, weekday and dates is refused (the day used to earn OFF twice);
 * - only an administrator with the page right can save.
 * Needs the Leave & Permission Lock tables (the roster save checks them; production has them): created from
 * database_updates/006_period_lock.sql when missing, dropped again at the end.
 * DISPOSABLE database only (the harness refuses any name not ending in _test). Run:   php regression/payroll/holiday_roster_staff_view_test.php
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

/* ---- fixture: two staff of one category with a normal Mon-Sat schedule over the test week (5-11 Oct 2026, Mon-Sun) */
$cands = rowsOf("SELECT A.id, A.staff_id, A.job_category, A.att_category FROM staff_profile_tb A WHERE A.del=1 AND A.releaving_date='0000-00-00' AND A.att_category IN ('27','28') AND TRIM(A.staff_id)<>''
   AND EXISTS (SELECT 1 FROM staff_att_time T WHERE T.del=1 AND T.staff_id=A.id AND T.from_date<='2026-10-04' AND T.to_date>='2026-10-12' AND T.days LIKE '%monday%') ORDER BY A.job_category, A.id LIMIT 40");
$P = null; $Q = null; foreach ($cands as $c) { if (!$P) { $P = $c; continue; } if ($c['job_category'] === $P['job_category']) { $Q = $c; break; } }
if (!$P || !$Q) { fwrite(STDERR, "need two staff of one category with a schedule over 4-12 Oct 2026\n"); exit(2); }
if ((int)one("SELECT COUNT(*) FROM staff_hroster A JOIN staff_hroster_config B ON B.id=A.ref_id AND B.del=1 WHERE A.del=1 AND A.from_date<='2026-10-12' AND A.to_date>='2026-10-04'") > 0) { fwrite(STDERR, "an active roster already covers the test week\n"); exit(2); }
$cfloor = (int)one("SELECT COALESCE(MAX(id),0)+1 FROM staff_hroster_config"); $rfloor = (int)one("SELECT COALESCE(MAX(id),0)+1 FROM staff_hroster");
snapshot('staff_hroster_config', "id>=$cfloor"); snapshot('staff_hroster', "id>=$rfloor");
$floor = (int)one("SELECT COALESCE(MAX(id),0)+1 FROM basic_admin_menu_tb"); snapshot('basic_admin_menu_tb', "id>=$floor"); snapshot('authentication_tb', "menu_id>=$floor");
$U_NO = 999911; snapshot('authentication_tb', "user_id=$U_NO");
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb"); $maxStaffLog = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_log_tb");
$created = array(); foreach (array('att_period_lock', 'att_period_lock_log') as $t) if (!(int)one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='$t'")) $created[] = $t;
$asid = 'rostest' . bin2hex(random_bytes(6));
register_shutdown_function(function () use ($maxLog, $maxStaffLog, $created, $asid) {
    restore_all(); q("DELETE FROM log_tb WHERE id>$maxLog"); q("DELETE FROM staff_log_tb WHERE id>$maxStaffLog");
    foreach ($created as $t) q("DROP TABLE IF EXISTS `$t`");
    @unlink(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sess_' . $asid);
});
if ($created) {
    $f = $root . '/database_updates/006_period_lock.sql';
    if (!is_file($f)) { fwrite(STDERR, "the Leave & Permission Lock tables are missing and database_updates/006_period_lock.sql is not here\n"); exit(2); }
    foreach (array_filter(array_map('trim', explode(';', preg_replace('/^\s*--.*$/m', '', file_get_contents($f))))) as $s) q($s);
}

$ADMIN = array('empusername_login' => 'roster-test', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$page = function ($post, $session = null) use ($ADMIN, $asid) { $post['form_reset'] = (string)mt_rand(100000, 999999999); return app_run('staff_holiday_roster.php', array('sid' => $asid, 'session' => $session ?? $ADMIN, 'post' => $post)); };
$save = function ($cfg, $win, $groups, $session = null) use ($page, $P) {    // $groups: array(group_id, g_ids, from, to, days[], off_cal, staff pks)
    $post = array('Submit' => 'Update', 'academic_date' => (string)$cfg, 'h_from_date' => $win[0], 'h_to_date' => $win[1], 'group_id' => array(), 'g_id' => array(), 'from_date' => array(), 'to_date' => array(), 'from_time' => array(), 'to_time' => array(), 'staff_category' => array());
    foreach ($groups as $i => $g) {
        $post['group_id'][] = (string)$g[0]; $post['g_id'][] = (string)$g[1]; $post['from_date'][] = $g[2]; $post['to_date'][] = $g[3]; $post['from_time'][] = '08:30'; $post['to_time'][] = '15:30';
        $post['staff_category'][] = (string)$P['job_category']; $post["staff_id_$i"] = array_map('strval', $g[6] ?? array($P['id'])); $post["att_days_$i"] = $g[4]; if ($g[5]) $post["off_cal_$i"] = '1';
    }
    $out = $page($post, $session);
    return preg_match('/<strong>(Success!|Oops!|Wrong!|Not saved\.)<\/strong>\s*([^<]*)/', $out, $m) ? trim($m[1] . ' ' . $m[2]) : 'no message';
};
$group_of = function ($cfg) { $r = rowsOf("SELECT att_group, GROUP_CONCAT(id ORDER BY id) ids FROM staff_hroster WHERE del=1 AND ref_id=" . (int)$cfg . " GROUP BY att_group"); return $r ? $r[0] : array('att_group' => '', 'ids' => ''); };
$DAYS = array('2026-10-04', '2026-10-05', '2026-10-06', '2026-10-07', '2026-10-08', '2026-10-09', '2026-10-10', '2026-10-11', '2026-10-12');
$view = function ($who) use ($DAYS) {      // what the staff portal's calendar computes for each day: W + in-time, or H (not scheduled)
    $o = array();
    foreach ($DAYS as $d) { $a = json_decode(app_run('staff/att_report.php', array('session' => array(), 'fn' => 'attendance', 'fnargs' => array($who['id'], $who['staff_id'], $d, $who['att_category']))), true); $t = $a['time'] ?? array(); $o[substr($d, 8)] = (($t[0] ?? '') === 'W') ? 'W' . substr((string)$t[1], 0, 5) : 'H'; }
    return $o;
};
$off = function () use ($P) { $h = app_run('staff/dashboard.php', array('session' => array('stclguserid_login' => (string)$P['id'], 'stclgusername_login' => (string)$P['staff_id'], 'stclgusername_session_id' => '1'))); return preg_match('/>OFF<\/td>\s*<td[^>]*><span[^>]*>([^<]*)<\/span>/', $h, $m) ? $m[1] : '?'; };
$rows = function ($cfg) { return (int)one("SELECT COUNT(*) FROM staff_hroster WHERE del=1 AND ref_id=" . (int)$cfg); };

$P0 = $view($P); $Q0 = $view($Q); $off0 = $off();
$normal = $P0['05'];                                       // the normal schedule's in-time on a weekday (W + time)
t('0 fixture: P works Mon-Sat on the normal schedule, Sunday off, no OFF yet', $P0['05'] !== 'H' && $P0['10'] !== 'H' && $P0['11'] === 'H' && $off0 === '0', array($P0, $off0));
$same_q = function () use ($view, $Q, $Q0) { return $view($Q) === $Q0; };
$wk = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday');

/* ---- 1. create */
$m = $save('Add New Date', array('05-10-2026', '11-10-2026'), array(array('', '', '05-10-2026', '11-10-2026', $wk, true)));
$cfg = (int)one("SELECT id FROM staff_hroster_config WHERE id>=$cfloor AND created_by='roster-test' ORDER BY id DESC LIMIT 1");
$v = $view($P);
t('1 a new roster is saved (5 day rows) and the page says so', strpos($m, 'Success!') === 0 && $rows($cfg) === 5, $m);
t('1 the staff view: Mon-Fri at the roster time, Saturday a day off; the days before and after unchanged', $v['05'] === 'W08:30' && $v['09'] === 'W08:30' && $v['10'] === 'H' && $v['11'] === 'H' && $v['04'] === $P0['04'] && $v['12'] === $P0['12'], $v);
t('1 the OFF earned shows on the staff dashboard (5 days, the roster has ended)', $off() === '5');
t('1 another staff member is not affected', $same_q());

/* ---- 2. working day -> OFF, 3. OFF -> working day */
$g = $group_of($cfg);
$m = $save($cfg, array('05-10-2026', '11-10-2026'), array(array($g['att_group'], $g['ids'], '05-10-2026', '11-10-2026', array('monday', 'tuesday', 'wednesday', 'thursday'), true)));
$v = $view($P);
t('2 Friday changed to a day off: Friday is off for the staff member, OFF 4', strpos($m, 'Success!') === 0 && $v['09'] === 'H' && $v['08'] === 'W08:30' && $off() === '4', array($m, $v));
$g = $group_of($cfg);
$m = $save($cfg, array('05-10-2026', '11-10-2026'), array(array($g['att_group'], $g['ids'], '05-10-2026', '11-10-2026', array('monday', 'tuesday', 'wednesday', 'thursday', 'saturday'), true)));
$v = $view($P);
t('3 Saturday changed to a working day: Saturday at the roster time, OFF 5', strpos($m, 'Success!') === 0 && $v['10'] === 'W08:30' && $v['09'] === 'H' && $off() === '5', array($m, $v));
t('3 the edit reuses the group rows (no duplicate rows for a day)', (int)one("SELECT COUNT(*) FROM (SELECT days FROM staff_hroster WHERE del=1 AND ref_id=$cfg GROUP BY days HAVING COUNT(*)>1) x") === 0);

/* ---- 4. narrowed inside the same roster period (the production case: 21-25 Oct inside a 26 Sep - 25 Oct period) */
$g = $group_of($cfg);
$m = $save($cfg, array('05-10-2026', '11-10-2026'), array(array($g['att_group'], $g['ids'], '08-10-2026', '11-10-2026', array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'), true)));
$v = $view($P);
t('4 the roster narrowed to 8-11 Oct: 5-7 Oct follow the normal schedule again (were days off)', strpos($m, 'Success!') === 0 && $v['05'] === $normal && $v['06'] === $P0['06'] && $v['07'] === $P0['07'], array($m, $v));
t('4 ... and 8-10 Oct follow the roster', $v['08'] === 'W08:30' && $v['09'] === 'W08:30' && $v['10'] === 'W08:30', $v);
t('4 the OFF earned follows the narrowed rows (3 days)', $off() === '3');

/* ---- 5. a save whose row no longer fits the roster period is refused, and nothing is lost */
$before = rowsOf("SELECT id, days, from_date, to_date, del FROM staff_hroster WHERE ref_id=$cfg ORDER BY id");
$g = $group_of($cfg);
$m = $save($cfg, array('09-10-2026', '11-10-2026'), array(array($g['att_group'], $g['ids'], '08-10-2026', '11-10-2026', array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'), true)));
t('5 row dates outside the roster period: "Not saved", with the reason', strpos($m, 'Not saved.') === 0 && strpos($m, 'inside the roster period') !== false, $m);
t('5 ... the roster rows and the roster period are unchanged (nothing deleted)', rowsOf("SELECT id, days, from_date, to_date, del FROM staff_hroster WHERE ref_id=$cfg ORDER BY id") === $before && one("SELECT from_date FROM staff_hroster_config WHERE id=$cfg") === '2026-10-05', $m);
t('5 ... and the staff member still sees the same roster and OFF', $view($P) === $v && $off() === '3');
$m = $save($cfg, array('05-10-2026', '11-10-2026'), array(array($g['att_group'], $g['ids'], '10-10-2026', '08-10-2026', array('monday'), true)));
t('5 a row whose From is after its To: refused as well', strpos($m, 'Not saved.') === 0 && $rows($cfg) === count(array_filter($before, function ($r) { return $r['del'] === '1'; })), $m);

/* ---- 6. the same person, weekday and dates on a second roster row is refused; another weekday is fine */
$m = $save('Add New Date', array('05-10-2026', '11-10-2026'), array(array('', '', '05-10-2026', '11-10-2026', array('thursday'), true)));
t('6 a second roster for a day the person is already rostered: refused, OFF not counted twice', strpos($m, 'Not saved.') === 0 && strpos($m, 'already on the holiday roster') !== false && $off() === '3', $m);
t('6 ... and no roster period or row was created for it', (int)one("SELECT COUNT(*) FROM staff_hroster_config WHERE id>$cfg") === 0);
$m = $save('Add New Date', array('05-10-2026', '11-10-2026'), array(array('', '', '05-10-2026', '11-10-2026', array('monday'), true), array('', '', '06-10-2026', '11-10-2026', array('monday', 'sunday'), true)));
t('6 two rows of one save putting the person on the same weekday twice: refused', strpos($m, 'Not saved.') === 0 && strpos($m, 'both put') !== false, $m);
$m = $save('Add New Date', array('05-10-2026', '11-10-2026'), array(array('', '', '05-10-2026', '11-10-2026', array('sunday'), true)));
$cfg2 = (int)one("SELECT id FROM staff_hroster_config WHERE id>$cfg AND created_by='roster-test' ORDER BY id DESC LIMIT 1");
$v = $view($P);
t('6 a second roster for a day the person is NOT rostered yet (Sunday): saved and shown, OFF 4', strpos($m, 'Success!') === 0 && $cfg2 > 0 && $v['11'] === 'W08:30' && $off() === '4', array($m, $v));
t('6 another staff member is still not affected', $same_q());

/* ---- 7. access: only an administrator with the page right can save */
$S_NO = array('empusername_login' => 'roster-noright', 'empuserauth_login' => 'Limit', 'empuserid_login' => (string)$U_NO);
foreach (rowsOf("SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link='staff_holiday_roster.php'") as $mr) ins('authentication_tb', array('user_id' => $U_NO, 'menu_id' => $mr['id'], 'authentication' => 0, 'del' => 1));
$n = (int)one("SELECT COUNT(*) FROM staff_hroster WHERE id>=$rfloor");
$save('Add New Date', array('05-10-2026', '11-10-2026'), array(array('', '', '05-10-2026', '11-10-2026', array('wednesday'), true, array($Q['id']))), $S_NO);
t('7 an administrator without the Holiday Roster right cannot save a roster', (int)one("SELECT COUNT(*) FROM staff_hroster WHERE id>=$rfloor") === $n);
$save('Add New Date', array('05-10-2026', '11-10-2026'), array(array('', '', '05-10-2026', '11-10-2026', array('wednesday'), true, array($Q['id']))), array('stclgusername_login' => (string)$P['staff_id'], 'stclguserid_login' => (string)$P['id']));
t('7 a staff-portal session cannot save a roster', (int)one("SELECT COUNT(*) FROM staff_hroster WHERE id>=$rfloor") === $n);

/* ---- 8. reversal: deleting the rosters gives the normal schedule and no OFF back */
foreach (array($cfg, $cfg2) as $c) { $g = $group_of($c); if ($g['att_group'] !== '') $page(array('delete' => 'Confirm', 'confirm' => (string)$g['att_group'], 'academic_date' => (string)$c)); }
t('8 rosters deleted: the staff member sees the normal schedule and OFF 0 again', $view($P) === $P0 && $off() === '0');
t('8 another staff member was never affected', $same_q());

/* ---- 9. the rules in the code */
$eng = file_get_contents("$root/staff_attendance.php");
t('9 getAttendance() follows a roster only on dates its rows cover (row dates in the roster check)', strpos($eng, "\$hr_row_check=mysqli_num_rows(mysqli_query(\$GLOBALS[\"__CIS_MYSQLI\"], \"SELECT B.id FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id  WHERE A.del=1 \$staff_id_like AND A.from_date<='\$att_date' AND A.to_date>='\$att_date' AND B.del=1") !== false);
t('9 the roster page checks a save before writing anything', strpos(file_get_contents("$root/staff_holiday_roster.php"), "\$_POST['Submit']=='Update' && (\$roster_error=cis_roster_validate(\$_POST))!==''") !== false);

echo "\nholiday_roster_staff_view_test: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
