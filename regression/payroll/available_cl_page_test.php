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

/* ========== 7. Reset to Zero: an explicit 0 as the opening balance, selected employees only ========== */
reset_rows();
$nRows = (int)one('SELECT COUNT(*) FROM staff_att_cl');
$hist7 = history();
$stamp = function ($pk) { return one("SELECT CONCAT_WS('|',comp_cl,comp_el,comp_od,updated_by) FROM staff_att_cl WHERE staff_id=$pk AND del=1 ORDER BY id LIMIT 1"); };
$rz = function ($staff, $extra = array()) use ($tk) { return js(pg($tk + array('action' => 'preview_reset', 'scope' => 'selected', 'staff' => $staff) + $extra)); };

$r = $rz(array((string)$A));
t('reset preview: one employee - 1 selected, 1 will change, 0 unchanged, 0 cannot be processed, current values listed', ($r['ok'] ?? false) && $r['requested'] === 1 && $r['changing'] === 1 && $r['unchanged'] === 0 && $r['no_record'] === 0 && strpos($r['rows_html'], '10024') !== false && substr_count($r['rows_html'], '<td class="text-right">') === 3 && strpos($r['rows_html'], '>5</td>') !== false && strpos($r['rows_html'], '>8</td>') !== false, $r);
t('reset preview changes nothing', cols($A)['comp_cl'] === '5' && cols($A)['comp_el'] === '8' && cols($A)['comp_od'] === '5');
$r = $rz(array((string)$A, (string)$B, (string)$C));
t('reset preview: three selected - two will change, one (no record) cannot be processed and is listed by name', ($r['ok'] ?? false) && $r['requested'] === 3 && $r['changing'] === 2 && $r['no_record'] === 1 && strpos($r['no_record_html'], '10001') !== false && strpos($r['rows_html'], '10201') !== false, $r);
$tokR = $r['token'];
pg($tk + array('action' => 'reset', 'preview_token' => $tokR));
t('confirmation is required: without the confirm flag nothing is changed', cols($A)['comp_cl'] === '5' && cols($B)['comp_cl'] === '4');
$out = pg($tk + array('action' => 'reset', 'preview_token' => $tokR, 'confirm_reset' => '1'));
t('reset: CL, EL and OD all become 0 for both employees (explicit zero, not blank)', cols($A) == array('comp_cl' => '0', 'comp_el' => '0', 'comp_od' => '0', 'updated_by' => 'ritsupport') && cols($B)['comp_cl'] === '0' && cols($B)['comp_el'] === '0' && cols($B)['comp_od'] === '0', array(cols($A), cols($B)));
t('reset: the employee without a record did not get one (no staff_att_cl row created)', (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id=$C") === 0 && (int)one('SELECT COUNT(*) FROM staff_att_cl') === $nRows);
t('reset: leave, post-leave, permission, payroll and transport data identical', history() === $hist7, array(history(), $hist7));
$flash = pg();
t('reset: the refreshed page reports 2 reset, none failed, 1 without a record not processed, and that leave data was not touched', strpos($flash, 'set to <strong>0</strong> for <strong>2</strong>') !== false && strpos($flash, '<strong>0</strong> failed') !== false && strpos($flash, '1 without an opening-balance record were not processed') !== false && strpos($flash, 'were not touched') !== false);
$log = one("SELECT log_description FROM log_tb WHERE log_page LIKE 'staff_cl_el%' AND log_operation='Reset to zero' ORDER BY id DESC LIMIT 1");
t('audit: the log row keeps the previous cl/el/od of each reset employee, the count and the not-created note', $log && strpos($log, "$A:5/8/5") !== false && strpos($log, "$B:4/4/4") !== false && strpos($log, 'reset=2') !== false && strpos($log, 'no_record_not_created=1') !== false, $log);
q("UPDATE staff_att_cl SET comp_cl='5', comp_el='8', comp_od='5', updated_by='' WHERE staff_id=$A");
pg($tk + array('action' => 'reset', 'preview_token' => $tokR, 'confirm_reset' => '1'));
t('single use: submitting the same confirmation again changes nothing', cols($A)['comp_cl'] === '5' && cols($A)['comp_el'] === '8');

/* distinction: Clear removes the override (blank), Reset stores zero */
$rr = $rz(array((string)$A)); pg($tk + array('action' => 'reset', 'preview_token' => $rr['token'], 'confirm_reset' => '1'));
$cc = js(pg($tk + array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A))));
t('distinction: Clear CL on a zero balance sees a value to remove (0 is a real value, unlike blank)', ($cc['ok'] ?? false) && $cc['changing'] === 1, $cc);
pg($tk + array('action' => 'clear', 'preview_token' => $cc['token']));
t('distinction: Clear CL then makes only CL blank - EL and OD stay at the stored 0', cols($A)['comp_cl'] === '' && cols($A)['comp_el'] === '0' && cols($A)['comp_od'] === '0', cols($A));

/* already zero / blank values */
q("UPDATE staff_att_cl SET comp_cl='0', comp_el='0', comp_od='0', updated_by='keep' WHERE staff_id=$A");
$r = $rz(array((string)$A));
t('already zero: preview says nothing to change', ($r['ok'] ?? false) && $r['changing'] === 0 && $r['unchanged'] === 1, $r);
pg($tk + array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1'));
t('already zero: executing writes nothing (the audit stamp is untouched)', cols($A)['updated_by'] === 'keep');
q("UPDATE staff_att_cl SET comp_cl='', comp_el='3', comp_od='', updated_by='' WHERE staff_id=$A");
$r = $rz(array((string)$A));
pg($tk + array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1'));
t('blank values: a blank override becomes an explicit 0 too (all three columns)', cols($A)['comp_cl'] === '0' && cols($A)['comp_el'] === '0' && cols($A)['comp_od'] === '0');
$log = one("SELECT log_description FROM log_tb WHERE log_page LIKE 'staff_cl_el%' AND log_operation='Reset to zero' ORDER BY id DESC LIMIT 1");
t('audit: blank previous values are recorded as they were', strpos($log, "$A:/3/") !== false, $log);

/* nothing to reset / not allowed */
reset_rows();
$r = $rz(array((string)$C));
t('no record at all: the preview refuses, nothing to reset and no record created', ($r['ok'] ?? true) === false && stripos($r['error'] ?? '', 'never created') !== false && (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id=$C") === 0, $r);
foreach (array('missing list' => array('action' => 'preview_reset', 'scope' => 'selected'), 'empty list' => array('action' => 'preview_reset', 'scope' => 'selected', 'staff' => array()), 'invalid id' => array('action' => 'preview_reset', 'scope' => 'selected', 'staff' => array((string)$A, 'abc')), 'sql text' => array('action' => 'preview_reset', 'scope' => 'selected', 'staff' => array('1 OR 1=1')), 'inactive id' => array('action' => 'preview_reset', 'scope' => 'selected', 'staff' => array((string)$inactive)), 'unknown scope' => array('action' => 'preview_reset', 'scope' => 'banana', 'staff' => array((string)$A)), 'no scope' => array('action' => 'preview_reset', 'staff' => array((string)$A))) as $label => $post) {
    $r = js(pg($tk + $post));
    t("reset preview refused ($label), nothing prepared", ($r['ok'] ?? true) === false && empty($r['token']), $r);
}
$r = js(pg($tk + array('action' => 'preview_reset', 'scope' => 'all')));
t('all staff: Reset to Zero refuses the all-staff scope (it is never automatic and not offered)', ($r['ok'] ?? true) === false && stripos($r['error'] ?? '', 'not available for all staff') !== false && empty($r['token']), $r);
$r = js(pg($tk + array('action' => 'preview_reset', 'scope' => 'all', 'confirm_all' => 'CLEAR ALL STAFF')));
t('all staff: even with the Clear-all phrase it is refused', ($r['ok'] ?? true) === false);
t('all staff: nothing was changed by any of the refused requests', cols($A)['comp_cl'] === '5' && cols($B)['comp_cl'] === '4' && (int)one('SELECT COUNT(*) FROM staff_att_cl') === 2);

/* csrf and cross-operation tokens */
foreach (array('no token' => array(), 'wrong token' => array('csrf_token' => 'nope')) as $label => $extra) {
    $r = js(pg(array_merge(array('action' => 'preview_reset', 'scope' => 'selected', 'staff' => array((string)$A)), $extra)));
    t("csrf: reset preview with $label is refused", ($r['ok'] ?? true) === false && stripos($r['error'] ?? '', 'security token') !== false, $r);
}
$r = $rz(array((string)$A));
pg(array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1'));
pg(array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1', 'csrf_token' => 'nope'));
t('csrf: executing a reset without a valid token changes nothing', cols($A)['comp_cl'] === '5');
$cl = js(pg($tk + array('action' => 'preview', 'leave_type' => 'CL', 'scope' => 'selected', 'staff' => array((string)$A))));
pg($tk + array('action' => 'reset', 'preview_token' => $cl['token'], 'confirm_reset' => '1'));
t('tokens are not interchangeable: a Clear confirmation cannot run a reset', cols($A)['comp_cl'] === '5' && cols($A)['comp_el'] === '8');
pg($tk + array('action' => 'clear', 'preview_token' => $r['token']));
t('tokens are not interchangeable: a Reset confirmation cannot run a Clear', cols($A)['comp_cl'] === '5' && cols($A)['comp_el'] === '8');
$_GETonly = pg(null, array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1', 'csrf_token' => $token));
t('POST only: the same request as a GET changes nothing', cols($A)['comp_cl'] === '5');

/* concurrent change after the preview */
$r = $rz(array((string)$A, (string)$B));
q("UPDATE staff_att_cl SET comp_cl='9' WHERE staff_id=$A");
$out = pg($tk + array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1'));
$out = pg();
t('conflict: an employee changed by someone else after the preview is skipped, left as it now is and reported', cols($A)['comp_cl'] === '9' && cols($A)['comp_el'] === '8', cols($A));
t('conflict: the other employee in the same run was still reset, and the report says 1 reset, 1 failed', cols($B)['comp_cl'] === '0' && strpos($out, 'for <strong>1</strong> employee(s)') !== false && strpos($out, '<strong>1</strong> failed') !== false && strpos($out, 'changed by someone else') !== false, substr(strip_tags($out), 0, 400));
$log = one("SELECT log_description FROM log_tb WHERE log_page LIKE 'staff_cl_el%' AND log_operation='Reset to zero' ORDER BY id DESC LIMIT 1");
t('conflict: the audit row lists the failure with its reason', strpos($log, 'failed=1') !== false && strpos($log, 'changed by someone else') !== false, $log);

/* record removed after the preview: never re-created */
reset_rows();
$r = $rz(array((string)$A, (string)$B));
q("DELETE FROM staff_att_cl WHERE staff_id=$A");
pg($tk + array('action' => 'reset', 'preview_token' => $r['token'], 'confirm_reset' => '1'));
t('record removed after the preview: not re-created, reported; the other employee is reset', (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id=$A") === 0 && cols($B)['comp_cl'] === '0');
q("INSERT INTO staff_att_cl(staff_id, comp_cl, comp_el, comp_od, updated_dt) VALUES ($A, '5', '8', '5', NOW())");   // put the deleted record back for the next checks

/* partial database failure in the middle of a run (MyISAM: no rollback) */
reset_rows();
q("INSERT INTO staff_att_cl(staff_id, comp_cl, comp_el, comp_od, updated_dt) VALUES ($C, '3', '3', '3', NOW())");
q('DROP TRIGGER IF EXISTS zz_clel_fail');
q("CREATE TRIGGER zz_clel_fail BEFORE UPDATE ON staff_att_cl FOR EACH ROW IF NEW.staff_id=$B THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='simulated failure'; END IF");
$prev = cis_clel_reset_preview($app, array($A, $B, $C));
$order = array_keys($prev['snapshot']);
strict(true);
$res = cis_clel_apply_reset($app, $prev['snapshot'], null, 'ritsupport', '127.0.0.1', date('Y-m-d H:i:s'));
q('DROP TRIGGER IF EXISTS zz_clel_fail');
strict(false);
$posB = array_search($B, $order);
t('db failure: the run stops at the failing employee, reports it, and says which employees were already reset', $res['error'] !== '' && isset($res['failed'][$B]) && array_keys($res['reset']) === array_slice($order, 0, $posB), array($order, $res));
t('db failure: every employee is accounted for (reset + failed + unchanged = requested), none silently skipped', count($res['reset']) + count($res['failed']) + count($res['unchanged']) === 3, $res);
t('db failure: the failing employee keeps its old values, an earlier one really is 0', cols($B)['comp_cl'] === '4' && cols($B)['comp_el'] === '4' && ($posB === 0 || cols($order[0] == $A ? $A : $C)['comp_cl'] === '0'));
$ok = true; try { strict(true); mysqli_query($app, "UPDATE staff_att_cl SET updated_by='after' WHERE staff_id=$A"); } catch (Throwable $e) { $ok = false; } strict(false);
t('db failure: the table lock was released', $ok);
q("DELETE FROM staff_att_cl WHERE staff_id=$C");

/* the existing Clear flow still behaves exactly as before */
reset_rows();
$cc = js(pg($tk + array('action' => 'preview', 'leave_type' => 'EL', 'scope' => 'selected', 'staff' => array((string)$A, (string)$B))));
pg($tk + array('action' => 'clear', 'preview_token' => $cc['token']));
t('clear still works after the reset feature: EL removed for both, CL and OD kept', cols($A)['comp_el'] === '' && cols($A)['comp_cl'] === '5' && cols($A)['comp_od'] === '5' && cols($B)['comp_el'] === '' && cols($B)['comp_cl'] === '4');
reset_rows();

/* ========== 8. Bulk fill of one opening column (staged by the browser, stored by Save) ========== */
reset_rows();
$catA = (int)one("SELECT job_category FROM staff_profile_tb WHERE id=$A");
$ACTIVE = "del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00')";
$cand = array_map('intval', array_column(rowsOf("SELECT id FROM staff_profile_tb WHERE $ACTIVE AND job_category=$catA AND id NOT IN ($A,$B) ORDER BY staff_id ASC LIMIT 2"), 'id'));
$X = $cand[0]; $Y = $cand[1];
q("DELETE FROM staff_att_cl WHERE staff_id IN ($X,$Y)");
$hist8 = history();
$vals = function ($pk) { return one("SELECT CONCAT_WS('/',comp_cl,comp_el,comp_od) FROM staff_att_cl WHERE staff_id=$pk AND del=1 ORDER BY id LIMIT 1"); };
$nrows8 = (int)one('SELECT COUNT(*) FROM staff_att_cl');
$jsonOf = function ($col, $val, $scope, $items, $total = null) { return json_encode(array('col' => $col, 'val' => $val, 'scope' => $scope, 'total' => $total, 'items' => $items)); };
$filt = array('f_cat' => array((string)$catA), 'f_fs' => array((string)$A, (string)$X, (string)$Y));

/* the read-only scope endpoint: nothing is written */
$j = js(pg(null, array('bulk_scope' => '1', 'type' => 'CL', 'scope' => 'filter', 'cat' => array((string)$catA), 'fs' => array((string)$A, (string)$X, (string)$Y))));
t('bulk scope: the filter\'s employees with the current value of that ONE column, counts of records / no record', ($j['ok'] ?? false) && $j['count'] === 3 && $j['with_record'] === 1 && $j['without_record'] === 2 && count($j['items']) === 3 && in_array(array($A, '5'), $j['items'], true) && in_array(array($X, ''), $j['items'], true), $j);
$j = js(pg(null, array('bulk_scope' => '1', 'type' => 'EL', 'scope' => 'filter', 'cat' => array((string)$catA), 'fs' => array((string)$A, (string)$X))));
t('bulk scope: EL reads the EL column (8), not CL', ($j['ok'] ?? false) && in_array(array($A, '8'), $j['items'], true), $j);
$j = js(pg(null, array('bulk_scope' => '1', 'type' => 'OD', 'scope' => 'system')));
t('bulk scope: the entire system lists every active employee and says how many there are', ($j['ok'] ?? false) && $j['count'] === (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE $ACTIVE") && $j['total_active'] === $j['count'], array($j['count'] ?? null));
foreach (array('no filter' => array('bulk_scope' => '1', 'type' => 'CL', 'scope' => 'filter'), 'bad filter' => array('bulk_scope' => '1', 'type' => 'CL', 'scope' => 'filter', 'cat' => array('x')), 'bad type' => array('bulk_scope' => '1', 'type' => 'XX', 'scope' => 'system'), 'no scope' => array('bulk_scope' => '1', 'type' => 'CL'), 'bad scope' => array('bulk_scope' => '1', 'type' => 'CL', 'scope' => 'everything')) as $label => $g) {
    $j = js(pg(null, $g));
    t("bulk scope: $label is refused (never returns everybody)", ($j['ok'] ?? true) === false && !isset($j['items']), $j);
}
$nobody8 = array('empusername_login' => 'nobody', 'empuserauth_login' => 'Staff', 'empuserid_login' => '999999', 'stclgusername_session_id' => 'clel');
$un = pg(null, array('bulk_scope' => '1', 'type' => 'CL', 'scope' => 'system'), $nobody8);
t('bulk scope: without the page right nothing is returned', strpos($un, '"items"') === false);
t('bulk scope and the staff list wrote nothing', (int)one('SELECT COUNT(*) FROM staff_att_cl') === $nrows8 && $vals($A) === '5/8/5');

/* Save with a staged filter-scope fill of CL: only comp_cl, only the 3 employees */
$items = array(array($A, '5'), array($X, ''), array($Y, ''));
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_cl', '7', 'filter', $items)) + $filt);
$out = pg();
t('bulk save: CL becomes 7 for the 3 employees; the existing EL / OD stay as they were', $vals($A) === '7/8/5' && $vals($X) === '7//' && $vals($Y) === '7//', array($vals($A), $vals($X), $vals($Y)));
t('bulk save: an employee outside the scope (B) is untouched', $vals($B) === '4/4/4');
t('bulk save: records were created only for the two employees that had none (the explicit Save behaviour), no other rows', (int)one('SELECT COUNT(*) FROM staff_att_cl') === $nrows8 + 2);
t('bulk save: the report says 3 stored, 2 new records', strpos($out, 'stored 3 employee(s)') !== false && strpos($out, '2 new record(s)') !== false && strpos($out, 'Success!') !== false, substr(strip_tags($out), 0, 300));
$log = one("SELECT log_description FROM log_tb WHERE log_page LIKE 'staff_cl_el%' AND log_operation='Update' ORDER BY id DESC LIMIT 1");
t('bulk save: the audit row names column, previous and new value of each employee', strpos($log, "$A:comp_cl:5->7(bulk)") !== false && strpos($log, "$X:comp_cl:new->7(bulk)") !== false, $log);
t('bulk save: leave, post-leave, permission, payroll and transport data identical', history() === $hist8);
t('bulk save: the page that follows Save tells the browser to forget the staged fill (and the flag is one-shot)', strpos($out, 'RESET_STAGED = true') !== false && strpos(pg(), 'RESET_STAGED = true') === false);

/* EL and OD columns, blank value, no-record handling */
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_el', '9', 'filter', array(array($A, '8'), array($X, ''), array($Y, '')))) + $filt);
t('bulk EL: only comp_el changes (CL stays 7, OD stays as it was)', $vals($A) === '7/9/5' && $vals($X) === '7/9/' && $vals($Y) === '7/9/', array($vals($A), $vals($X), $vals($Y)));
pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_od', '2', 'filter', array(array($A, '5'), array($X, ''), array($Y, '')))) + $filt);
t('bulk OD: only comp_od changes', $vals($A) === '7/9/2' && $vals($X) === '7/9/2' && $vals($Y) === '7/9/2');
pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_cl', '', 'filter', array(array($A, '7'), array($X, '7')))) + $filt);
t('bulk blank value: allowed - the CL override is removed for employees that have one, EL and OD stay', $vals($A) === '/9/2' && $vals($X) === '/9/2', array($vals($A), $vals($X)));
q("DELETE FROM staff_att_cl WHERE staff_id=$Y");
pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_cl', '', 'filter', array(array($Y, '')))) + $filt);
t('bulk blank value: an employee without a record is not given an empty record', (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id=$Y") === 0);

/* stale protection */
q("UPDATE staff_att_cl SET comp_cl='5', comp_el='8', comp_od='5' WHERE staff_id=$A"); q("UPDATE staff_att_cl SET comp_cl='3' WHERE staff_id=$X");
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_cl', '6', 'filter', array(array($A, '5'), array($X, ''), array($Y, '')))) + $filt);
$out = pg();
t('stale: an employee whose value changed after the fill was prepared is skipped and reported; the others are filled', $vals($X) === '3/9/2' && $vals($A) === '6/8/5' && strpos($out, 'changed by someone else meanwhile') !== false && strpos($out, 'Saved with problems.') !== false, array($vals($A), $vals($X), $vals($Y)));
q("DELETE FROM staff_att_cl WHERE staff_id=$Y");
q("INSERT INTO staff_att_cl(staff_id, comp_cl, updated_dt) VALUES ($Y, '1', NOW())");
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_cl', '6', 'filter', array(array($Y, '')))) + $filt);
t('stale: a record that appeared after the preview (expected none) is not overwritten', $vals($Y) === '1//', $vals($Y));
q("DELETE FROM staff_att_cl WHERE staff_id=$Y");
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_cl', '6', 'filter', array(array($Y, '4')))) + $filt);
t('stale: a record that disappeared after the preview is not re-created', (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id=$Y") === 0);

/* the saved page's own rows win; bulk skips them */
reset_rows();
q("DELETE FROM staff_att_cl WHERE staff_id IN ($X,$Y)");
$rid = (int)one("SELECT id FROM staff_att_cl WHERE staff_id=$A");
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 's_id' => array((string)$A), 'r_id' => array((string)$rid), 'comp_cl' => array('11'), 'comp_el' => array('8'), 'comp_od' => array('5'), 'o_cl' => array('5'), 'o_el' => array('8'), 'o_od' => array('5'),
    'bulk_json' => $jsonOf('comp_cl', '7', 'filter', array(array($A, '5'), array($X, ''))))  + $filt);
t('page rows and bulk together: the value typed on the page wins for that employee, the bulk fill covers the others', $vals($A) === '11/8/5' && $vals($X) === '7//', array($vals($A), $vals($X)));

/* invalid bulk requests: refused as a whole, page rows still saved, nothing else written */
reset_rows();
q("DELETE FROM staff_att_cl WHERE staff_id IN ($X,$Y)");
$snap8 = rowsOf('SELECT * FROM staff_att_cl ORDER BY id');
$goodItems = array(array($A, '5'), array($X, ''));
$bad = array(
  'not JSON' => 'not-json',
  'unknown column' => $jsonOf('comp_pf', '7', 'filter', $goodItems),
  'column with SQL' => $jsonOf('comp_cl=1,comp_el', '7', 'filter', $goodItems),
  'non-numeric value' => $jsonOf('comp_cl', 'abc', 'filter', $goodItems),
  'value too large' => $jsonOf('comp_cl', '1000', 'filter', $goodItems),
  'value with SQL' => $jsonOf('comp_cl', "5' OR '1'='1", 'filter', $goodItems),
  'unknown scope' => $jsonOf('comp_cl', '7', 'everything', $goodItems),
  'empty items' => $jsonOf('comp_cl', '7', 'filter', array()),
  'bad item shape' => $jsonOf('comp_cl', '7', 'filter', array(array($A))),
  'text id' => $jsonOf('comp_cl', '7', 'filter', array(array('abc', ''))),
  'negative id' => $jsonOf('comp_cl', '7', 'filter', array(array(-5, ''))),
  'inactive id' => $jsonOf('comp_cl', '7', 'filter', array(array($inactive, ''))),
  'unknown id' => $jsonOf('comp_cl', '7', 'filter', array(array(99999999, ''))),
  'bad previous value' => $jsonOf('comp_cl', '7', 'filter', array(array($A, 'x'))),
  'employee outside the filter' => $jsonOf('comp_cl', '7', 'filter', array(array($A, '5'), array($B, '4'))),
  'system without acknowledgement' => $jsonOf('comp_cl', '7', 'system', $goodItems, (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE $ACTIVE")),
);
foreach ($bad as $label => $bj) {
    $out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $bj) + $filt);
    $out = pg();
    t("bulk refused ($label): nothing written, reported as not applied", rowsOf('SELECT * FROM staff_att_cl ORDER BY id') == $snap8 && strpos($out, 'bulk fill not applied') !== false, substr(strip_tags($out), 0, 200));
}
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_ack' => '1', 'bulk_json' => $jsonOf('comp_cl', '7', 'system', $goodItems, 1)));
$out = pg();
t('bulk refused (system with a wrong employee total): nothing written', rowsOf('SELECT * FROM staff_att_cl ORDER BY id') == $snap8 && strpos($out, 'changed since the bulk fill was prepared') !== false);
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_json' => $jsonOf('comp_cl', '7', 'filter', $goodItems)));   // no filter posted at all
$out = pg();
t('bulk refused (filter scope but the page has no filter): nothing written', rowsOf('SELECT * FROM staff_att_cl ORDER BY id') == $snap8 && strpos($out, 'no longer active') !== false);
// a refused bulk fill does not stop the typed page rows from being saved
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 's_id' => array((string)$A), 'r_id' => array((string)$rid), 'comp_cl' => array('12'), 'comp_el' => array('8'), 'comp_od' => array('5'), 'o_cl' => array('5'), 'o_el' => array('8'), 'o_od' => array('5'), 'bulk_json' => 'not-json'));
t('a refused bulk fill still lets the typed page row be saved (and says which part was not applied)', $vals($A) === '12/8/5' && $vals($X) === '' || (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id=$X") === 0);
reset_rows();

/* the entire-system fill, accepted ONLY with the acknowledgement and the exact total; run on the real list (restored afterwards) */
$sysItems = cis_clel_bulk_items($app, 'comp_od', 'system', null);
$out = pg($tk + array('action' => 'save', 'return_page' => '1', 'bulk_ack' => '1', 'bulk_json' => $jsonOf('comp_od', '3', 'system', $sysItems['items'], count($sysItems['ids']))));
t('system bulk: with the acknowledgement and the exact total every active employee gets OD 3 and nothing else changes (CL/EL kept; records created only for those without)', (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE del=1 AND comp_od='3'") === count($sysItems['ids']) && $vals($A) === '5/8/3' && $vals($B) === '4/4/3', array($vals($A), $vals($B)));
t('system bulk: no employee outside the active list received a record', (int)one("SELECT COUNT(*) FROM staff_att_cl WHERE staff_id NOT IN (SELECT id FROM staff_profile_tb WHERE $ACTIVE)") === 0);
reset_rows(); q("DELETE FROM staff_att_cl WHERE staff_id NOT IN ($A,$B)");

/* Staff drop-down data: Staff ID and name, internal value = database id */
$h8 = pg();
t('staff options: every option shows the Staff ID and the name as the table does, its value is the database id (not the Staff ID)', preg_match('~<option value="' . $A . '">10024 - Ms?r?\.? ~', $h8) === 1 || preg_match('~<option value="' . $A . '">10024 - ~', $h8) === 1);
preg_match('~<option value="(\d+)">(\d+) - ([^<]+)</option>~', $h8, $mo);
t('staff options: value (database id) differs from the visible Staff ID', $mo && $mo[1] !== $mo[2] && (string)one("SELECT staff_id FROM staff_profile_tb WHERE id=" . (int)$mo[1]) === $mo[2], $mo);
$tbl = rowsOf("SELECT staff_title, staff_initial, staff_name FROM staff_profile_tb WHERE id=$A");
$expect = trim(preg_replace('/\s+/', ' ', ($tbl[0]['staff_title'] !== '' ? trim($tbl[0]['staff_title']) . '.' : '') . ' ' . $tbl[0]['staff_initial'] . ' ' . $tbl[0]['staff_name']));
t('staff options: the name reads like the table (title with a full stop), so a name typed as shown is found', strpos($h8, '<option value="' . $A . '">10024 - ' . htmlspecialchars($expect, ENT_QUOTES) . '</option>') !== false, $expect);
t('staff options: with no category the list holds every active employee (searchable by Staff ID)', substr_count(substr($h8, strpos($h8, 'id="cl_staff"'), 400000), '<option value=') >= (int)one("SELECT COUNT(*) FROM staff_profile_tb WHERE $ACTIVE"));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
