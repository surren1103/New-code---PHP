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
$db = mysqli_connect($env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $env['DB_NAME']);
if (!$db) { fwrite(STDERR, "cannot connect\n"); exit(2); }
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

/* snapshot / restore whole tables' rows that a test touches (MyISAM: no transactions) */
$SNAP = array();
function snapshot($table, $where) { global $SNAP; $SNAP[] = array($table, $where, rowsOf("SELECT * FROM $table WHERE $where")); }
function restore_all()
{
    global $SNAP, $db, $maxLog;
    foreach ($SNAP as $s) {
        q("DELETE FROM {$s[0]} WHERE {$s[1]}");
        foreach ($s[2] as $r) {
            $cols = array(); $vals = array();
            foreach ($r as $k => $v) { $cols[] = "`$k`"; $vals[] = $v === null ? 'NULL' : "'" . mysqli_real_escape_string($db, $v) . "'"; }
            q("INSERT INTO {$s[0]} (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
        }
    }
    if (isset($maxLog)) q("DELETE FROM log_tb WHERE id>$maxLog AND log_username='lop-test'");
}
