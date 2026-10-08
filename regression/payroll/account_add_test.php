<?PHP
/*
 * Regression test: Add Account (account_add.php) must create the account and its access row under PHP 8.4 / strict MySQL.
 *
 * Bug: the account insert sent created_ip as SQL NULL ($a_user_ip is not set on most requests, see widget.php) into the NOT NULL column
 * created_ip -> "Column 'created_ip' cannot be null" fatal; and the access_tb insert wrote a literal NULL into the NOT NULL random_id
 * (a legacy statement that older PHP silently ignored). Both now store '' like every other audit column.
 *
 * Host PHP, DISPOSABLE database only (name must end in _test):   php regression/payroll/account_add_test.php
 * Restores the tables (and their auto-increment counters) it touches.
 */
require __DIR__ . '/_payroll_test_lib.php';

$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
$ai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='web_account_setup'");
$aiAcc = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='access_tb'");
snapshot('web_account_setup', '1=1');
snapshot('access_tb', '1=1');
register_shutdown_function(function () use ($ai, $aiAcc) {
    restore_all();
    q("SET SESSION sql_mode=''");   // access_tb has zero-date defaults, which the default sql_mode refuses to ALTER
    q("ALTER TABLE web_account_setup AUTO_INCREMENT=$ai");
    q("ALTER TABLE access_tb AUTO_INCREMENT=$aiAcc");
});

$U = 'acct_regression_' . getmypid();
$post = array('Submit' => 'Save', 'form_reset' => 'acct-reg-1-' . getmypid(), 'username' => $U, 'password' => 'Test@12345', 'confirm_password' => 'Test@12345',
    'member_name' => 'Regression User', 'address_mobile' => '9999999999', 'address_email' => $U . '@example.com', 'from_date' => array('2026-10-01'));
$accBefore = (int)one("SELECT COUNT(*) FROM web_account_setup");
$html = page('account_add.php', $post);
t('the page finishes (no fatal error ends the response) and reports success', strpos($html, '</html>') !== false && strpos($html, 'Success!') !== false, strlen($html));
$acc = rowsOf("SELECT id, created_ip, created_by, access_type, del FROM web_account_setup WHERE member_id='" . esc($U) . "'");
t('exactly one account row was created', count($acc) == 1 && (int)one("SELECT COUNT(*) FROM web_account_setup") == $accBefore + 1, $acc);
t('created_ip is stored as an empty string, not NULL (NOT NULL column)', count($acc) == 1 && $acc[0]['created_ip'] === '', $acc);
t('the account is a limited, active account created by the signed-in user', count($acc) == 1 && $acc[0]['access_type'] == 'Limit' && $acc[0]['del'] == '1' && $acc[0]['created_by'] == 'lop-test', $acc);
$id = $acc[0]['id'] ?? 0;
$newAccess = rowsOf("SELECT id, random_id, random_id_1, day_base, allow_day, allow_from_time, allow_to_time, del FROM access_tb WHERE user_id='$id' AND id>=$aiAcc");
t('the access_tb row for the new account was created (login needs it)', count($newAccess) == 1, $newAccess);
t('access row values: random_id empty, all days allowed, 00:00-23:59', count($newAccess) == 1 && $newAccess[0]['random_id'] === '' && $newAccess[0]['allow_day'] == '1,2,3,4,5,6,7' && $newAccess[0]['allow_from_time'] == '00:00:00' && $newAccess[0]['allow_to_time'] == '23:59:00', $newAccess);
$post['form_reset'] = 'acct-reg-2-' . getmypid();
page('account_add.php', $post);
t('a duplicate username is still rejected (no second account)', (int)one("SELECT COUNT(*) FROM web_account_setup WHERE member_id='" . esc($U) . "'") == 1);
$post['username'] = $U . 'b'; $post['address_email'] = $U . 'b@example.com'; $post['confirm_password'] = 'different'; $post['form_reset'] = 'acct-reg-3-' . getmypid();
page('account_add.php', $post);
t('a password mismatch is still rejected (no account created)', (int)one("SELECT COUNT(*) FROM web_account_setup WHERE member_id='" . esc($U . 'b') . "'") == 0);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
