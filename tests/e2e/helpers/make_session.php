<?PHP
// Creates a PHP session file for the local E2E server so the tests need no login and no credentials:
//   php make_session.php <session_save_path> <session_id> [admin username present in the TEST database's web_account_setup]
// The pages poll email_notification.php and log the browser out when that username has no active web_account_setup row,
// so the name must be an existing active administrator of the disposable test database (no password is needed or used).
// The session is an administrator session of the local TEST database only.
if (PHP_SAPI !== 'cli' || $argc < 3) { fwrite(STDERR, "usage: php make_session.php <save_path> <session_id>\n"); exit(2); }
list(, $path, $sid) = $argv;
$user = $argv[3] ?? 'ritsupport';
if (!preg_match('/^[A-Za-z0-9_.@-]{1,70}$/', $user)) { fwrite(STDERR, "bad username
"); exit(2); }
if (!preg_match('/^[A-Za-z0-9]{20,40}$/', $sid)) { fwrite(STDERR, "bad session id\n"); exit(2); }
if (!is_dir($path)) mkdir($path, 0777, true);
session_save_path($path);
session_id($sid);
session_start();
$_SESSION['empusername_login'] = $user;
$_SESSION['empuserauth_login'] = 'Global';
$_SESSION['empuserid_login'] = '0';
$_SESSION['stclgusername_session_id'] = 'e2e';
session_write_close();
echo "ok\n";
