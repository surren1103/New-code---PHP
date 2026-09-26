<?php
// Phase 4C regression probe: DB connectivity via the app's own cis_db_settings().
chdir('/var/www/html');
require 'config/container.php';
$s = cis_db_settings('main');
$c = @mysqli_connect($s['host'], $s['user'], $s['password'], $s['name'], $s['port']);
echo $c ? mysqli_fetch_row(mysqli_query($c, 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()'))[0] : 'FAIL';
