<?PHP
/*
 * Shared helpers for the payroll regression tests (host PHP, DISPOSABLE database only - the name must end in _test).
 * Run directly as a child process (`php _payroll_test_lib.php page <page> <json-post>`) it executes one admin page in-process as a
 * Global admin and prints its HTML; included by a test it provides the parent-side helpers.
 */
$root = dirname(__DIR__, 2);
$env = array(
    'DB_HOST' => getenv('DB_HOST') ?: '127.0.0.1', 'DB_NAME' => getenv('DB_NAME') ?: 'cisapp_notif_test',
    'DB_USER' => getenv('DB_USER') ?: 'root', 'DB_PASSWORD' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
);

/* ---- child mode ---- */
if (PHP_SAPI === 'cli' && isset($argv[1]) && $argv[1] === 'page' && realpath($argv[0]) === realpath(__FILE__)) {
    chdir($root);
    foreach ($env as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; }
    $page = $argv[2]; $post = json_decode($argv[3] ?? '{}', true);
    $_SERVER = array_merge($_SERVER, array('REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost',
        'HTTP_USER_AGENT' => 'lop-regression', 'REQUEST_URI' => '/' . $page, 'SCRIPT_NAME' => '/' . $page, 'PHP_SELF' => '/' . $page, 'SCRIPT_FILENAME' => "$root/$page"));
    ini_set('session.save_path', sys_get_temp_dir());
    error_reporting(0);
    session_start();
    $_SESSION['empusername_login'] = 'lop-test'; $_SESSION['empuserauth_login'] = 'Global'; $_SESSION['empuserid_login'] = '0';
    $_POST = $post; $_REQUEST = $post;
    include $page;
    exit(0);
}

/* ---- parent-side helpers ---- */
if (!preg_match('/_test$/', $env['DB_NAME'])) { fwrite(STDERR, "refusing to run against {$env['DB_NAME']}\n"); exit(2); }
$db = mysqli_connect($env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $env['DB_NAME'], (int)(getenv('DB_PORT') ?: 3306));   // DB_PORT: default 3306 as before; the Docker test database uses 3317
if (!$db) { fwrite(STDERR, "cannot connect\n"); exit(2); }
/* optional guard: DB_EXPECT_VERSION=10.11 refuses any server whose version does not start with it (a wrong port can then never run against another local server) */
if (getenv('DB_EXPECT_VERSION') && strpos(mysqli_get_server_info($db), getenv('DB_EXPECT_VERSION')) !== 0) { fwrite(STDERR, "refusing: server " . mysqli_get_server_info($db) . " does not start with " . getenv('DB_EXPECT_VERSION') . "\n"); exit(2); }
mysqli_report(MYSQLI_REPORT_OFF);

$pass = 0; $fail = 0;
function t($name, $cond, $detail = '') { global $pass, $fail; if ($cond) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name  -> " . (is_string($detail) ? $detail : json_encode($detail)) . "\n"; } }
function q($sql) { global $db; $r = mysqli_query($db, $sql); if ($r === false) { fwrite(STDERR, "SQL error: " . mysqli_error($db) . " :: $sql\n"); } return $r; }
function one($sql) { $r = q($sql); $x = $r ? mysqli_fetch_row($r) : null; return $x ? $x[0] : null; }
function rowsOf($sql) { $r = q($sql); $o = array(); while ($r && ($x = mysqli_fetch_assoc($r))) $o[] = $x; return $o; }
function esc($v) { global $db; return mysqli_real_escape_string($db, (string)$v); }
function page($pg, $post) { $cmd = array(PHP_BINARY, __FILE__, 'page', $pg, json_encode($post));
    $p = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2)); $out = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p); return $out; }
function num($s) { return (float)str_replace(',', '', trim($s)); }
/* every statement row as sid => (column => number) */
function statement_rows($html)
{
    $hdr = null;
    if (preg_match_all('#<thead.*?</thead>#s', $html, $th)) foreach ($th[0] as $h) { preg_match_all('#<th[^>]*>(.*?)</th>#s', $h, $c); if (count($c[1]) > 10) { $hdr = array_map(function ($x) { return trim(strip_tags($x)); }, $c[1]); break; } }
    $out = array();
    if (!$hdr) return $out;
    preg_match_all('#<tr[^>]*>.*?</tr>#s', $html, $trs);
    foreach ($trs[0] as $tr) {
        preg_match_all('#<td[^>]*>(.*?)</td>#s', $tr, $c);
        $cells = array_map(function ($x) { return html_entity_decode(trim(strip_tags($x))); }, $c[1]);
        if (count($cells) < 10) continue;
        $row = array();
        foreach ($cells as $i => $v) if (isset($hdr[$i])) $row[$hdr[$i]] = $v;
        if (!isset($row['S.ID'])) continue;
        $n = array(); foreach ($row as $k => $v) if ($k !== 'S.ID' && $k !== 'Name' && $k !== 'Designation' && $k !== '#') $n[$k] = num($v);
        $out[$row['S.ID']] = $n;
    }
    return $out;
}
function statement($month, $cat) { return statement_rows(page('salary_statement.php', array('payroll_month' => $month, 'search_category' => array($cat), 'row_per_page' => '1000', 'Submit' => 'Generate'))); }
function expected_lop($gross, $sched, $lopDays) { return $lopDays >= $sched ? $gross : round($lopDays * ($gross / $sched), 0); }

/* ---- crash-safe journal ------------------------------------------------------------------------------------------------------------------------------
 * snapshot() also writes the captured rows (exact PHP serialisation, base64) to a journal file, so that a run that is killed without running its shutdown handler
 * (Ctrl+C on Windows, task kill, power loss) can be undone afterwards with regression/payroll/_recover_test_journal.php. The file holds copies of test-database
 * rows: it lives in CIS_TEST_JOURNAL_DIR (default: the system temp directory) and is deleted when the run's restore succeeded.
 * Format (3 lines): JSON header | base64(serialize(snapshots)) | "SUM <md5 of line 2>". It is written to a temporary file and renamed, so an interrupted write cannot
 * destroy the previous complete journal. A journal of a dead process - readable or not - makes the next run refuse to start (exit status 3) until it is recovered or
 * removed by hand. A run whose final restore failed, or never ran, exits with status 4 and keeps its journal.
 * Not covered: tables that were never snapshotted, a server crash, a kill during the rename, and MyISAM tables changed by other sessions while a suite runs
 * (MyISAM has no transactions; a snapshot is a set of SELECTs and is only consistent if nothing else writes to those tables).
 */
function cis_journal_dir() { return rtrim(getenv('CIS_TEST_JOURNAL_DIR') ?: sys_get_temp_dir(), '/\\'); }
function cis_journal_prefix() { global $env; return cis_journal_dir() . DIRECTORY_SEPARATOR . 'cis_test_journal_' . preg_replace('/[^A-Za-z0-9_]/', '', $env['DB_NAME']) . '_'; }
function cis_journal_path() { return cis_journal_prefix() . getmypid() . '.journal'; }
function cis_journal_write()
{
    global $SNAP, $env;
    $hdr = json_encode(array('db' => $env['DB_NAME'], 'host' => $env['DB_HOST'], 'port' => (int)(getenv('DB_PORT') ?: 3306), 'pid' => getmypid(), 'script' => basename($_SERVER['argv'][0] ?? ''), 'written' => date('c')));
    $b64 = base64_encode(serialize($SNAP));
    $tmp = cis_journal_path() . '.tmp';
    if (@file_put_contents($tmp, $hdr . "\n" . $b64 . "\n" . 'SUM ' . md5($b64) . "\n", LOCK_EX) === false || !@rename($tmp, cis_journal_path())) {
        fwrite(STDERR, "WARNING: the crash-safe journal could not be written (" . cis_journal_path() . "); this run is not interrupt-safe\n");
    }
}
/* returns array('header' => ..., 'snap' => ...) or array('error' => reason) */
function cis_journal_read($f)
{
    $lines = explode("\n", str_replace("\r", '', (string)@file_get_contents($f)));
    $h = json_decode($lines[0] ?? '', true);
    if (!is_array($h) || !isset($h['db'], $h['host'], $h['port'], $h['pid'])) return array('error' => 'header unreadable');
    if (($lines[2] ?? '') !== 'SUM ' . md5($lines[1] ?? '')) return array('error' => 'checksum line missing or wrong (truncated or damaged file)', 'header' => $h);
    $snap = @unserialize((string)base64_decode($lines[1], true), array('allowed_classes' => false));
    if (!is_array($snap)) return array('error' => 'snapshot data unreadable', 'header' => $h);
    foreach ($snap as $s) if (!is_array($s) || count($s) !== 3 || !preg_match('/^[A-Za-z0-9_]+$/', (string)$s[0]) || !is_array($s[2])) return array('error' => 'snapshot structure invalid', 'header' => $h);
    return array('header' => $h, 'snap' => $snap);
}
function cis_pid_alive($pid)
{
    if ($pid == getmypid()) return true;
    if (DIRECTORY_SEPARATOR === '\\') { $o = @shell_exec('tasklist /FI "PID eq ' . (int)$pid . '" /NH 2>NUL'); return $o && preg_match('/\b' . (int)$pid . '\b/', $o); }
    return function_exists('posix_kill') ? @posix_kill($pid, 0) : false;
}
/* journals of this database whose process is gone (the process id is taken from the file name, so an unreadable file still counts) */
function cis_stale_journals()
{
    $out = array();
    foreach (glob(cis_journal_prefix() . '*.journal') ?: array() as $f) {
        if (preg_match('/_(\d+)\.journal$/', $f, $m) && !cis_pid_alive((int)$m[1])) $out[] = $f;
    }
    return $out;
}
if (!defined('CIS_JOURNAL_RECOVERY')) {
    $stale = cis_stale_journals();
    if ($stale) { fwrite(STDERR, "REFUSING TO START: a previous run left " . count($stale) . " journal file(s) (it was killed or its restore failed):\n  " . implode("\n  ", $stale) . "\nRun: php regression/payroll/_recover_test_journal.php   (dry run), then --apply   (or delete the file if the database was already restored)\n"); exit(3); }
    register_shutdown_function(function () {
        register_shutdown_function(function () {   // runs after every shutdown handler a test registered (they are queued before this one is added)
            global $SNAP;
            if (empty($SNAP)) return;
            if (!empty($GLOBALS['CIS_RESTORE_RAN']) && !empty($GLOBALS['CIS_RESTORE_OK'])) { @unlink(cis_journal_path()); return; }
            fwrite(STDERR, "RESTORE NOT CONFIRMED: snapshots were taken but " . (empty($GLOBALS['CIS_RESTORE_RAN']) ? 'no restore_all() ran' : 'the last restore_all() reported errors') . "; journal kept: " . cis_journal_path() . " - exit status 4\n");
            exit(4);
        });
    });
}

/* snapshot / restore whole tables' rows that a test touches (MyISAM: no transactions) */
$SNAP = array();
function snapshot($table, $where) { global $SNAP; $SNAP[] = array($table, $where, rowsOf("SELECT * FROM $table WHERE $where")); cis_journal_write(); }
function restore_all()
{
    global $SNAP, $db, $maxLog;
    $bad = 0;
    foreach ($SNAP as $s) {
        if (!mysqli_query($db, "DELETE FROM {$s[0]} WHERE {$s[1]}")) { $bad++; fwrite(STDERR, "RESTORE ERROR (delete {$s[0]}): " . mysqli_error($db) . "
"); }
        foreach ($s[2] as $r) {
            $cols = array(); $vals = array();
            foreach ($r as $k => $v) { $cols[] = "`$k`"; $vals[] = $v === null ? 'NULL' : "'" . mysqli_real_escape_string($db, $v) . "'"; }
            if (!mysqli_query($db, "INSERT INTO {$s[0]} (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")")) { $bad++; fwrite(STDERR, "RESTORE ERROR (insert {$s[0]}): " . mysqli_error($db) . "
"); }
        }
    }
    if (isset($maxLog)) q("DELETE FROM log_tb WHERE id>$maxLog AND log_username='lop-test'");
    $GLOBALS['CIS_RESTORE_RAN'] = true; $GLOBALS['CIS_RESTORE_OK'] = ($bad === 0);
    if ($bad) fwrite(STDERR, "RESTORE INCOMPLETE: $bad statement(s) failed - the journal file is kept: " . cis_journal_path() . "  (run regression/payroll/_recover_test_journal.php)
");
}
