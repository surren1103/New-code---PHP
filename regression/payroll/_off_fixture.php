<?PHP
/*
 * Shared fixture for the Leave & Permission Lock tests (not a test). DISPOSABLE database only (the harness refuses any name not ending in _test).
 *
 * - applies database_updates/006_period_lock.sql when the lock tables are missing and drops them (and any archived audit table) again at the end;
 * - snapshots and restores every table the lock tests touch (journalled by _payroll_test_lib.php, recover with _recover_test_journal.php);
 * - never lets a notification go out: refuses to run while a sms_config_tb template is active and blanks the fixture staff's phone numbers.
 */
require_once __DIR__ . '/_payroll_test_lib.php';
require_once __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
require_once $root . '/leave_lock_lib.php';

if ((int)one("SELECT COUNT(*) FROM sms_config_tb WHERE del=1 AND c_status=1") > 0) { fwrite(STDERR, "refusing: an active sms_config_tb template exists (an approval would send a message)\n"); exit(2); }

function ins($table, $vals)
{
    $cols = array(); $v = array();
    foreach (rowsOf("SHOW COLUMNS FROM $table") as $c) {
        if (strpos($c['Extra'], 'auto_increment') !== false) continue;
        $f = $c['Field'];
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
function table_exists($t) { return (int)one("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='" . esc($t) . "'") > 0; }
/* runs the statements of a migration file in THIS connection (user variables persist, as in a mysql client session) */
function run_sql_file($path)
{
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($path));
    $n = 0;
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) { q($stmt); $n++; }
    return $n;
}

$staff = rowsOf("SELECT id, staff_id FROM staff_profile_tb WHERE del=1 AND releaving_date='0000-00-00' AND att_category='27' ORDER BY id LIMIT 2");
if (count($staff) < 2) { fwrite(STDERR, "need two active staff on policy 27\n"); exit(2); }
$P1 = (int)$staff[0]['id']; $C1 = $staff[0]['staff_id'];
$P2 = (int)$staff[1]['id']; $C2 = $staff[1]['staff_id'];
$PB = (int)one("SELECT id FROM staff_profile_tb WHERE del=1 AND releaving_date='0000-00-00' AND TRIM(COALESCE(att_category,''))='' ORDER BY id LIMIT 1");
$PC_MENU = (int)one("SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link='payroll_close.php' AND del=1 AND menu_enable=1 ORDER BY id LIMIT 1");
$U_RIGHT = (string)one("SELECT user_id FROM authentication_tb WHERE menu_id=$PC_MENU AND authentication=1 AND del=1 ORDER BY user_id LIMIT 1");
$U_ZERO = (string)one("SELECT a.user_id FROM authentication_tb a WHERE a.menu_id=$PC_MENU AND a.del=1 AND a.authentication=0 AND NOT EXISTS (SELECT 1 FROM authentication_tb b WHERE b.menu_id=$PC_MENU AND b.user_id=a.user_id AND b.del=1 AND b.authentication=1) ORDER BY a.user_id LIMIT 1");
if ($PB < 1 || $PC_MENU < 1 || $U_RIGHT === '' || $U_ZERO === '') { fwrite(STDERR, "fixture data missing (blank-policy staff / Payroll Close menu and users)\n"); exit(2); }
$NEW_MENU_FLOOR = (int)one("SELECT COALESCE(MAX(id),0)+1 FROM basic_admin_menu_tb");    // rows the migration creates have id >= this

$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb"); $maxStaffLog = (int)one("SELECT COALESCE(MAX(id),0) FROM staff_log_tb");
$lock_tables_created = array();
foreach (array('att_period_lock', 'att_period_lock_log') as $t) if (!table_exists($t)) $lock_tables_created[] = $t;
$both = "'$P1','$P2'";
$plock_snapshots = array(
    array('staff_profile_tb', "id IN ($P1,$P2)"), array('basic_setup_payroll_tb', '1=1'),
    array('basic_admin_menu_tb', "id>=$NEW_MENU_FLOOR"), array('authentication_tb', "menu_id>=$NEW_MENU_FLOOR"),
    array('att_leave_request', "staff_id IN ($both)"), array('att_leave_request_more', "staff_id IN ($both)"), array('att_leave_task', "staff_id IN ($both)"),
    array('att_defaulter', "staff_id IN ($both)"), array('att_defaulter_more', "staff_id IN ($both)"), array('att_permission_request', "staff_id IN ($both)"),
    array('staff_calendar_tb', '1=1'), array('staff_att_override', '1=1'), array('staff_att_override_config', '1=1'), array('staff_hroster', '1=1'), array('staff_hroster_config', '1=1'),
    array('staff_att_comp', '1=1'), array('staff_att_time', "staff_id IN ($both)"), array('staff_att_auth', "staff_id IN ($both)"), array('staff_att_transport_tb', '1=1'),
    array('staff_att_working', "staff_id IN ($both)"), array('calendar_tb', '1=1'), array('staff_special_day_override', '1=1'), array('staff_payroll_log', '1=1'),
);
foreach ($plock_snapshots as $s) snapshot($s[0], $s[1]);
if ($lock_tables_created) {
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($root . '/database_updates/006_period_lock.sql'));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) q($stmt);
}
register_shutdown_function(function () use ($maxLog, $maxStaffLog, $lock_tables_created) {
    restore_all();
    q("DELETE FROM log_tb WHERE id>$maxLog"); q("DELETE FROM staff_log_tb WHERE id>$maxStaffLog");
    foreach (rowsOf("SELECT table_name t FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name LIKE 'att\\_period\\_lock\\_log\\_archived%'") as $a) q("DROP TABLE IF EXISTS `{$a['t']}`");
    foreach ($lock_tables_created as $t) q("DROP TABLE IF EXISTS `$t`");          // only the tables this run created
    q("DROP TABLE IF EXISTS `att_period_lock_zzbak`");
});
q("UPDATE staff_profile_tb SET mobile_1='', mobile_2='' WHERE id IN ($P1,$P2)");   // no notification can ever have a recipient

$OCT = '2026-10-01';                                   // payroll month October 2026; policies 27/28 start on 26 -> period 2026-09-26 .. 2026-10-25
function set_lock($ref, $on) { q("INSERT INTO att_period_lock (lock_month,is_locked,lock_reason,created_dt,created_by,created_ip,updated_dt,updated_by,updated_ip) VALUES ('$ref'," . ($on ? 1 : 0) . ",'test',NOW(),'t','',NOW(),'t','') ON DUPLICATE KEY UPDATE is_locked=" . ($on ? 1 : 0)); }
function clear_locks() { q("DELETE FROM att_period_lock"); }
function chk($pks, $spans, $org = false) { global $db; return cis_plock_check($db, (array)$pks, $spans, $org); }

/* sessions for the harness' app_run() */
$S_GLOBAL = array('empusername_login' => 'plock-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0', 'stclgusername_session_id' => '1');
function admin_session($uid, $name = 'plock-admin') { return array('empusername_login' => $name, 'empuserauth_login' => 'Admin', 'empuserid_login' => (string)$uid, 'stclgusername_session_id' => '1'); }
function staff_session($pk, $code) { return array('stclguserid_login' => (string)$pk, 'stclgusername_login' => (string)$code, 'stclgusername_session_id' => '1', 'empusername_login' => 'plock-staff', 'empuserauth_login' => 'Global', 'empuserid_login' => '0'); }
function run_page($script, $session, $post = null, $get = null) { $o = array('sid' => 'plk' . bin2hex(random_bytes(8)), 'session' => $session); if ($post !== null) $o['post'] = $post; if ($get !== null) $o['get'] = $get; return app_run($script, $o); }
function uniq() { return 'f' . bin2hex(random_bytes(6)); }
function mark_locked($html) { return strpos($html, 'is locked') !== false; }
