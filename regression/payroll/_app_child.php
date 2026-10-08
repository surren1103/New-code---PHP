<?PHP
/*
 * Test helper (not a test): runs ONE real application page / API endpoint in a child process against the disposable test database, with a chosen
 * session, and prints its output. A fixed session id keeps the session (e.g. an admin CSRF token) between calls.
 *
 *   php _app_child.php <script relative to the repository root> <json>
 *     json: {"sid":"<session id>","session":{...},"get":{...},"post":{...},"fn":"attendance|<function name>","fnargs":[...]}
 *
 * Parent side: app_run($script, $opts) below (used by the regression tests). Database name must end in _test.
 */
if (PHP_SAPI === 'cli' && isset($argv[1]) && realpath($argv[0]) === realpath(__FILE__)) {
    $root = dirname(__DIR__, 2);
    $name = getenv('DB_NAME') ?: 'cisapp_notif_test';
    if (!preg_match('/_test$/', $name)) { fwrite(STDERR, "refusing to run against $name\n"); exit(2); }
    // (SPAYROLL_* = the student portal's own DB profile, pointed at the test DB as well)
    foreach (array('DB_HOST' => getenv('DB_HOST') ?: '127.0.0.1', 'DB_NAME' => $name, 'DB_USER' => getenv('DB_USER') ?: 'root', 'DB_PASSWORD' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '', 'DB_PORT' => getenv('DB_PORT') ?: '3306', 'SPAYROLL_DB' => $name, 'SPAYROLL_DB_USER' => getenv('DB_USER') ?: 'root', 'SPAYROLL_DB_PASSWORD' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '') as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; }
    $script = $argv[1];
    $o = json_decode($argv[2] ?? '{}', true) ?: array();
    $dir = $root . '/' . (dirname($script) === '.' ? '' : dirname($script));
    chdir($dir);
    $method = !empty($o['post']) ? 'POST' : 'GET';
    $_SERVER = array_merge($_SERVER, array('REQUEST_METHOD' => $method, 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost', 'HTTP_USER_AGENT' => 'app-regression',
        'REQUEST_URI' => '/' . $script, 'SCRIPT_NAME' => '/' . $script, 'PHP_SELF' => '/' . $script, 'SCRIPT_FILENAME' => "$root/$script"));
    ini_set('session.save_path', sys_get_temp_dir());
    ini_set('session.use_cookies', '0');
    error_reporting(0);
    ini_set('display_errors', '1');
    session_id(preg_match('/^[A-Za-z0-9]{16,64}$/', $o['sid'] ?? '') ? $o['sid'] : bin2hex(random_bytes(16)));
    session_start();
    foreach (($o['session'] ?? array()) as $k => $v) $_SESSION[$k] = $v;
    $_GET = $o['get'] ?? array(); $_POST = $o['post'] ?? array(); $_REQUEST = array_merge($_GET, $_POST);
    if (!empty($o['fn'])) {            // call one application function after loading the attendance library, print its result as JSON
        require $root . '/config.php';
        require $root . '/staff_attendance.php';
        $a = $o['fnargs'] ?? array();
        if ($o['fn'] === 'attendance') echo json_encode(getAttendance($a[0], $a[1], $a[2], getLPTime($a[3])));   // [staff pk, staff code, date, att_category] = what the portal calendar calls
        else                             echo json_encode(call_user_func_array($o['fn'], $a));
        exit(0);
    }
    include basename($script);
    exit(0);
}

/* ---- parent side ---- */
if (!function_exists('app_run')) {
    function app_run($script, $opts = array())
    {
        $cmd = array(PHP_BINARY, __FILE__, $script, json_encode($opts));
        $p = proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, dirname(__DIR__, 2));
        $out = stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p);
        return $out;
    }
}
