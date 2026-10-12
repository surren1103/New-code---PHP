<?PHP
/*
 * Regression test: Available CL / EL / OD admin page (staff_cl_el.php + staff_cl_el_lib.php).
 *
 * Covers: balances shown by the established calculation, selection controls, no-selection / invalid ids / explicit all-staff rules, CSRF,
 * unauthorised access, Clear CL / EL / OD each touching only its own column, historical leave data untouched, single-use confirmation (duplicate
 * submit), a balance changed by another admin after the preview, a database failure in the middle of a run, accurate counts, audit log, Save
 * validation. NO real bulk reset is executed: the all-staff path is tested up to (and including) its refusals.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/available_cl_page_test.php
 * Restores every row (staff_att_cl, log_tb) and the AUTO_INCREMENT it touches.
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';

$A = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id='10024' AND del=1");   // has an opening-balance row (5/8/5)
$B = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id='10201' AND del=1");   // has an opening-balance row (4/4/4)
$C = (int)one("SELECT id FROM staff_profile_tb WHERE staff_id='10001' AND del=1");   // no row at all
if (!$A || !$B || !$C) { fwrite(STDERR, "test employees not found\n"); exit(2); }
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
$ai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='staff_att_cl'");
snapshot('staff_att_cl', '1=1');
register_shutdown_function(function () use ($ai) {
    @q('DROP TRIGGER IF EXISTS zz_clel_fail');
    @q('UNLOCK TABLES');
    restore_all();
    q("SET SESSION sql_mode=''");
    q("ALTER TABLE staff_att_cl AUTO_INCREMENT=$ai");
    q("DELETE FROM log_tb WHERE log_page LIKE 'staff_cl_el%' AND id>" . $GLOBALS['maxLog']);
});

/* ---- the application's own code, in this process ---- */
foreach (array('DB_HOST' => $env['DB_HOST'], 'DB_NAME' => $env['DB_NAME'], 'DB_USER' => $env['DB_USER'], 'DB_PASSWORD' => $env['DB_PASSWORD'], 'DB_PORT' => getenv('DB_PORT') ?: '3306') as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; }
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_USER_AGENT'] = 'clel-test'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['HTTP_HOST'] = 'localhost';
chdir(dirname(__DIR__, 2));
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
require_once dirname(__DIR__, 2) . '/config.php';
if (!defined('CACHE_REFRESH')) define('CACHE_REFRESH', '1');
require_once dirname(__DIR__, 2) . '/staff_attendance.php';
require_once dirname(__DIR__, 2) . '/staff_cl_el_lib.php';
$app = $GLOBALS['__CIS_MYSQLI'];
function strict($on) { mysqli_report($on ? (MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT) : MYSQLI_REPORT_OFF); }   // the application runs with exceptions; the test helpers do not
function cols($pk) { $r = rowsOf("SELECT comp_cl, comp_el, comp_od, updated_by FROM staff_att_cl WHERE staff_id=$pk AND del=1 ORDER BY id LIMIT 1"); return $r ? $r[0] : null; }
function history() { $o = array(); foreach (array('att_leave_request', 'att_leave_request_more', 'att_defaulter', 'att_defaulter_more', 'att_permission_request', 'staff_payroll_tb', 'staff_att_transport_tb') as $tb) $o[$tb] = one("SELECT CONCAT(COUNT(*),'/',COALESCE(SUM(CRC32(CONCAT_WS('|',id,del))),0)) FROM $tb"); return $o; }
function reset_rows() { global $A, $B; q("UPDATE staff_att_cl SET comp_cl='5', comp_el='8', comp_od='5', updated_by='' WHERE staff_id=$A"); q("UPDATE staff_att_cl SET comp_cl='4', comp_el='4', comp_od='4', updated_by='' WHERE staff_id=$B"); q("DELETE FROM staff_att_cl WHERE staff_id NOT IN ($A,$B)"); }
reset_rows();

/* ========== 1. current balances: the established calculation, nothing new ========== */
strict(true);
$pol = mysqli_fetch_assoc(mysqli_query($app, "SELECT att_category FROM staff_profile_tb WHERE id=$A"));
$av = cis_clel_available($A, $pol['att_category']);
$direct = getAvailableLeave($A, date('Y-m-d'), getLPTime($pol['att_category']));
$fmt = function ($v) { return $v === 'Unlimited' ? 'Unlimited' : rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.'); };
$ref = function_exists('getStaffLeaveBalance') ? getStaffLeaveBalance($A, date('Y-m-d'), getLPTime($pol['att_category'])) : $direct;
t('balances: the page shows exactly what the established calculation returns (CL, EL, OD)', $av['cl'] === $fmt($ref['a_cl']) && $av['el'] === $fmt($ref['a_el']) && $av['od'] === $fmt($ref['a_od']), array($av, $ref));
$naKind = cis_clel_available(0, 'no-such-category');
t('balances: an employee whose balance cannot be calculated shows n/a, never an invented 0', in_array('n/a', $naKind, true) || $naKind['cl'] !== '0', $naKind);

/* ========== 2. server-side id validation ========== */
$inactive = (int)one("SELECT id FROM staff_profile_tb WHERE del=0 OR (releaving_date<>'0000-00-00' AND releaving_date<=CURDATE()) ORDER BY id LIMIT 1");
$v = cis_clel_validate_ids($app, array((string)$A, (string)$B));
t('ids: valid active employees are accepted (single and multiple)', $v['ok'] && $v['ids'] === array($A, $B) && cis_clel_validate_ids($app, array($A))['ok']);
foreach (array('missing (null)' => null, 'empty list' => array(), 'not a list' => 'all', 'negative id' => array('-5'), 'text id' => array('12abc'), 'zero' => array('0'), 'nested' => array(array(1)), 'sql text' => array("1 OR 1=1"), 'unknown id' => array('99999999')) as $label => $raw) {
    $r = cis_clel_validate_ids($app, $raw);
    t("ids: $label is refused (an empty or missing list never means all employees)", !$r['ok'] && $r['ids'] === array(), $r);
}
if ($inactive) t('ids: a relieved / deleted employee is refused', !cis_clel_validate_ids($app, array((string)$inactive))['ok']);
t('ids: one bad id refuses the whole request (nothing is silently dropped)', !cis_clel_validate_ids($app, array((string)$A, '99999999'))['ok']);

/* ========== 3. preview and the three clear operations, each on its own column ========== */
$ids = array($A, $B, $C);
$p = cis_clel_preview($app, 'CL', $ids);
t('preview: 3 selected, 2 have a manual CL opening balance, 1 has none', $p['ok'] && $p['requested'] === 3 && $p['changing'] === 2 && $p['unchanged'] === 1, $p);
t('preview changes nothing', cols($A)['comp_cl'] === '5' && cols($B)['comp_cl'] === '4');
t('preview: unknown leave type is refused', !cis_clel_preview($app, 'XX', $ids)['ok']);

$hist0 = history();
foreach (array('CL' => array('comp_cl', array('comp_el', 'comp_od')), 'EL' => array('comp_el', array('comp_cl', 'comp_od')), 'OD' => array('comp_od', array('comp_cl', 'comp_el'))) as $type => $m) {
    reset_rows();
    $before = array($A => cols($A), $B => cols($B));
    $prev = cis_clel_preview($app, $type, $ids);
    $res = cis_clel_apply($app, $type, $prev['snapshot'], 'ritsupport', '127.0.0.1', date('Y-m-d H:i:s'));
    $aAfter = cols($A); $bAfter = cols($B);
    t("Clear $type: the manual $type opening balance of both employees is removed", $aAfter[$m[0]] === '' && $bAfter[$m[0]] === '', array($aAfter, $bAfter));
    t("Clear $type: the other two leave types are NOT touched", $aAfter[$m[1][0]] === $before[$A][$m[1][0]] && $aAfter[$m[1][1]] === $before[$A][$m[1][1]] && $bAfter[$m[1][0]] === $before[$B][$m[1][0]] && $bAfter[$m[1][1]] === $before[$B][$m[1][1]]);
    t("Clear $type: counts are accurate (2 cleared, 1 had nothing, 0 failed) and the previous values are kept for the audit", count($res['cleared']) === 2 && $res['cleared'][$A] === $before[$A][$m[0]] && $res['cleared'][$B] === $before[$B][$m[0]] && count($res['unchanged']) === 1 && count($res['failed']) === 0 && $res['error'] === '', $res);
    t("Clear $type: no record is created for an employee who had none", cols($C) === null);
    t("Clear $type: who/when is stamped on the cleared rows", $aAfter['updated_by'] === 'ritsupport');
    t("Clear $type: a second run finds nothing to clear (idempotent)", count(cis_clel_apply($app, $type, cis_clel_preview($app, $type, $ids)['snapshot'], 'ritsupport', '127.0.0.1', date('Y-m-d H:i:s'))['cleared']) === 0);
}
t('history: leave requests, defaulter (post-leave) requests, permissions, payroll and transport data are identical after clearing CL, EL and OD', history() === $hist0, array(history(), $hist0));

/* ========== 4. balance changed by someone else after the preview ========== */
reset_rows();
$prev = cis_clel_preview($app, 'CL', array($A));
q("UPDATE staff_att_cl SET comp_cl='9' WHERE staff_id=$A");
$res = cis_clel_apply($app, 'CL', $prev['snapshot'], 'ritsupport', '127.0.0.1', date('Y-m-d H:i:s'));
t('concurrency: a value changed by another administrator after the preview is NOT overwritten and is reported as failed', cols($A)['comp_cl'] === '9' && isset($res['failed'][$A]) && count($res['cleared']) === 0, $res);

/* ========== 5. database failure in the middle of a run ========== */
reset_rows();
q("INSERT INTO staff_att_cl(staff_id, comp_cl, comp_el, comp_od, updated_dt) VALUES ($C, '3', '', '', NOW())");
q('DROP TRIGGER IF EXISTS zz_clel_fail');
q("CREATE TRIGGER zz_clel_fail BEFORE UPDATE ON staff_att_cl FOR EACH ROW IF NEW.staff_id=$B THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='simulated failure'; END IF");
$prev = cis_clel_preview($app, 'CL', array($A, $B, $C));            // order: by staff code => A (10024), C (10001)?, B (10201) - whichever, B is the failing one
$order = array_keys($prev['snapshot']);
strict(true);
$res = cis_clel_apply($app, 'CL', $prev['snapshot'], 'ritsupport', '127.0.0.1', date('Y-m-d H:i:s'));
q('DROP TRIGGER IF EXISTS zz_clel_fail');
strict(false);
$posB = array_search($B, $order);
$expectCleared = array_slice($order, 0, $posB);
t('db failure: the run stops at the failing employee, reports it, and says which employees were already cleared', $res['error'] !== '' && isset($res['failed'][$B]) && array_keys($res['cleared']) === $expectCleared, array($order, $res));
t('db failure: employees after the failure are reported as not processed (never silently skipped)', count($res['cleared']) + count($res['failed']) + count($res['unchanged']) === 3, $res);
t('db failure: the failing employee keeps the old value', cols($B)['comp_cl'] === '4');
$ok = true; try { strict(true); mysqli_query($app, "UPDATE staff_att_cl SET updated_by='after' WHERE staff_id=$A"); } catch (Throwable $e) { $ok = false; } strict(false);
t('db failure: the table lock was released (other work can write again)', $ok);
q("DELETE FROM staff_att_cl WHERE staff_id=$C");

/* ========== 6. the page itself: authorisation, CSRF, flows ========== */
reset_rows();
$sid = 'clel' . bin2hex(random_bytes(8));
$token = bin2hex(random_bytes(16));
$admin = array('empusername_login' => 'ritsupport', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'stclgusername_session_id' => 'clel', 'cis_clel_csrf' => $token);
function pg($post = null, $get = null, $session = null) { global $sid, $admin; $o = array('sid' => $sid, 'session' => $session ?? $admin); if ($post) $o['post'] = $post; if ($get) $o['get'] = $get; return app_run('staff_cl_el.php', $o); }
function js($out) { $j = json_decode(trim($out), true); return is_array($j) ? $j : array('_raw' => substr($out, 0, 200)); }

$html = pg();
t('page: shows Available CL / EL / OD, Opening columns, selection menu, the three Clear buttons and Refresh', strpos($html, 'Available CL') !== false && strpos($html, 'Opening CL') !== false && strpos($html, 'Select Staff') !== false && strpos($html, 'data-type="CL"') !== false && strpos($html, 'data-type="EL"') !== false && strpos($html, 'data-type="OD"') !== false && strpos($html, 'Refresh') !== false);
$active = (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00')");
t('page: one checkbox per employee on the page (50 per page), a select-this-page control and an explicit all-staff entry that names the total', substr_count($html, 'class="clel-sel"') === min(50, $active) && strpos($html, 'clel_check_page') !== false && strpos($html, "Select ALL staff in the system ($active employees)") !== false, array(substr_count($html, 'class="clel-sel"'), $active));
t('page: the Clear buttons start disabled (nothing selected)', substr_count($html, 'class="btn btn-warning clel-clear"') === 3 && substr_count($html, 'disabled') >= 3);
preg_match('~<tr class="odd gradeX" >\s*<td class="clel-selcell"><input type="checkbox" class="clel-sel" value="' . $A . '"[^>]*/>.*?</tr>~s', $html, $row);
t('page: the row of an employee with a manual opening balance shows the value in the Opening input and a calculated number in Available', isset($row[0]) && strpos($row[0], 'value="5"') !== false && preg_match('~class="clel-bal">[0-9.]+|class="clel-bal">Unlimited~', $row[0]) === 1, $row[0] ?? null);

$un = pg(null, null, array('empusername_login' => 'nobody', 'empuserauth_login' => 'Staff', 'empuserid_login' => '999999', 'stclgusername_session_id' => 'clel'));
t('unauthorised: an administrator without the right for this page gets no page content', strpos($un, 'Available CL') === false && strpos($un, 'clel-sel') === false, substr($un, 0, 120));
$anon = app_run('staff_cl_el.php', array('sid' => 'clelanon' . bin2hex(random_bytes(4)), 'session' => array()));
t('unauthorised: not signed in => no page content', strpos($anon, 'Available CL') === false);

$h0 = history(); $rowsBefore = rowsOf('SELECT * FROM staff_att_cl ORDER BY id');
foreach (array('no token' => array(), 'wrong token' => array('csrf_token' => 'nope')) as $label => $extra) {
    $r = js(pg(array_merge(array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A)), $extra)));
    t("csrf: preview with $label is refused", ($r['ok'] ?? true) === false && stripos($r['error'] ?? '', 'security token') !== false, $r);
    pg(array_merge(array('action' => 'clear', 'preview_token' => str_repeat('a', 32), 'leave_type' => 'CL'), $extra));
    pg(array_merge(array('action' => 'save', 's_id' => array((string)$A), 'r_id' => array('1'), 'comp_cl' => array('1'), 'comp_el' => array('1'), 'comp_od' => array('1'), 'o_cl' => array('5'), 'o_el' => array('8'), 'o_od' => array('5')), $extra));
}
t('csrf: clear and save without a valid token changed nothing', rowsOf('SELECT * FROM staff_att_cl ORDER BY id') == $rowsBefore);

$tk = array('csrf_token' => $token);
$r = js(pg($tk + array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected')));
t('no selection: preview without employees is refused (an empty / missing list is never "all")', ($r['ok'] ?? true) === false && stripos($r['error'] ?? '', 'No employee') !== false, $r);
$r = js(pg($tk + array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array())));
t('no selection: an empty list is refused too', ($r['ok'] ?? true) === false, $r);
$r = js(pg($tk + array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A, 'abc'))));
t('invalid ids: refused with an error, nothing prepared', ($r['ok'] ?? true) === false, $r);
$r = js(pg($tk + array('action' => 'preview', 'leave_type' => 'XX', 'scope' => 'selected', 'staff' => array((string)$A))));
t('invalid leave type: refused', ($r['ok'] ?? true) === false, $r);
$r = js(pg($tk + array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'banana', 'staff' => array((string)$A))));
t('unknown scope: refused', ($r['ok'] ?? true) === false, $r);

/* single employee / several employees: preview -> confirm */
$r = js(pg($tk + array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A, (string)$B, (string)$C))));
t('selected employees: preview says 3 requested, 2 will change, 1 has nothing, lists the two with their current values', ($r['ok'] ?? false) && $r['requested'] === 3 && $r['changing'] === 2 && $r['unchanged'] === 1 && strpos($r['rows_html'], '<td class="text-right">5</td>') !== false && strpos($r['rows_html'], '<td class="text-right">4</td>') !== false && $r['phrase'] === '', $r);
t('selected employees: the preview itself changed nothing', cols($A)['comp_cl'] === '5' && cols($B)['comp_cl'] === '4');
$token1 = $r['token'];

pg($tk + array('action' => 'clear', 'preview_token' => $token1));
$after = pg();
t('clear: after the confirmation CL is removed for the two employees, EL and OD are kept', cols($A) == array('comp_cl' => '', 'comp_el' => '8', 'comp_od' => '5', 'updated_by' => 'ritsupport') && cols($B)['comp_cl'] === '' && cols($B)['comp_el'] === '4', array(cols($A), cols($B)));
t('feedback: the refreshed page reports 2 cleared, 1 had none, 0 failed, and that leave records were not touched', strpos($after, 'removed for <strong>2</strong>') !== false && strpos($after, '1 had none') !== false && strpos($after, '<strong>0</strong> failed') !== false && strpos($after, 'were not touched') !== false);
t('refresh: the Opening CL input of the cleared employee is blank on the refreshed page', preg_match('~value="' . $A . '" />.*?name="comp_cl\[\]" class="form-control" type="text" maxlength="6" value=""~s', $after) === 1);
$rowsNow = rowsOf('SELECT * FROM staff_att_cl ORDER BY id');
pg($tk + array('action' => 'clear', 'preview_token' => $token1));
$dup = pg();
t('duplicate submission: the same confirmation used twice does nothing the second time and says so', rowsOf('SELECT * FROM staff_att_cl ORDER BY id') == $rowsNow && strpos($dup, 'expired or was already used') !== false);
pg($tk + array('action' => 'clear', 'preview_token' => 'zzzz'));
t('clear with an unknown confirmation token changes nothing', rowsOf('SELECT * FROM staff_att_cl ORDER BY id') == $rowsNow);

$log = rowsOf("SELECT log_operation, log_status, log_description, log_username FROM log_tb WHERE log_page LIKE 'staff_cl_el%' AND log_operation LIKE 'Clear%' AND id>$maxLog ORDER BY id DESC LIMIT 1");
t('audit: the clear is logged with type, scope, counts, who, and the previous value of every cleared employee', $log && $log[0]['log_operation'] === 'Clear CL' && $log[0]['log_status'] === 'Successful' && strpos($log[0]['log_description'], "type=CL scope=selected requested=3 cleared=2") !== false && strpos($log[0]['log_description'], "$A:5") !== false && strpos($log[0]['log_description'], "$B:4") !== false && $log[0]['log_username'] === 'ritsupport', $log);

/* all-staff: explicit flag, server-built list, extra confirmation. The execution itself is deliberately NOT run (no bulk reset in tests). */
reset_rows();
$r = js(pg($tk + array('action' => 'preview', 'leave_type' => 'OD', 'scope' => 'all', 'staff' => array((string)$A))));
t('all staff: the explicit all-staff preview ignores any posted list and counts every active employee (server side)', ($r['ok'] ?? false) && $r['requested'] === $active && $r['phrase'] === 'CLEAR ALL STAFF', $r);
$tokAll = $r['token'];
$snap = rowsOf('SELECT * FROM staff_att_cl ORDER BY id');
pg($tk + array('action' => 'clear', 'preview_token' => $tokAll));
t('all staff: without the typed confirmation phrase nothing is changed', rowsOf('SELECT * FROM staff_att_cl ORDER BY id') == $snap && strpos(pg(), 'confirmation text was not entered correctly') !== false);
pg($tk + array('action' => 'clear', 'preview_token' => $tokAll, 'confirm_all' => 'clear all staff'));
t('all staff: a wrong phrase (wrong case) changes nothing', rowsOf('SELECT * FROM staff_att_cl ORDER BY id') == $snap);
// an all-staff token cannot be turned into a selected-scope one, and "selected" with no ids is still refused
$r = js(pg($tk + array('action' => 'preview', 'leave_type' => 'OD', 'scope' => 'selected')));
t('all staff: a request that merely omits the list is not treated as all staff', ($r['ok'] ?? true) === false, $r);

/* Save (manual opening balances) */
reset_rows();
$save = function ($new, $old, $r_id) use ($tk, $A) { return pg($tk + array('action' => 'save', 's_id' => array((string)$A), 'r_id' => array((string)$r_id), 'comp_cl' => array($new[0]), 'comp_el' => array($new[1]), 'comp_od' => array($new[2]), 'o_cl' => array($old[0]), 'o_el' => array($old[1]), 'o_od' => array($old[2]))); };
$rid = (int)one("SELECT id FROM staff_att_cl WHERE staff_id=$A");
$save(array('6', '8', '5'), array('5', '8', '5'), $rid); pg();
t('save: a valid edit is saved', cols($A)['comp_cl'] === '6');
$save(array('abc', '8', '5'), array('6', '8', '5'), $rid); $msg = pg();
t('save: a non-numeric value is rejected and nothing is written', cols($A)['comp_cl'] === '6' && strpos($msg, 'not a number') !== false);
$save(array('7', '8', '5'), array('5', '8', '5'), $rid); $msg = pg();
t('save: an edit based on an outdated screen (value changed meanwhile) is not saved and is reported', cols($A)['comp_cl'] === '6' && strpos($msg, 'changed by someone else') !== false);
$save(array('', '', ''), array('6', '8', '5'), $rid); pg();
t('save: blanking all three leaves a blank record (no override), not a deleted one', cols($A) !== null && cols($A)['comp_cl'] === '' && cols($A)['comp_el'] === '');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
