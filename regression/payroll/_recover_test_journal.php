<?PHP
/*
 * Undo the changes of a regression run that was killed (or whose restore failed) - see the "crash-safe journal" block in _payroll_test_lib.php.
 *
 *   php regression/payroll/_recover_test_journal.php            dry run: list the journals of dead runs for this DISPOSABLE database, change nothing
 *   php regression/payroll/_recover_test_journal.php --apply    restore the snapshotted rows (DELETE of the snapshotted WHERE, re-INSERT of the exact rows) and delete the journal
 *
 * Exit status: 0 = nothing to do, or every journal restored (--apply) / listed (dry run); 1 = at least one journal unreadable, damaged, or not fully restored (the journal
 * is kept); 2 = refused as unsafe or ambiguous (journal of another database/host/port, or several journals that touch the same table) - nothing was changed.
 * Journals of runs that are still alive are never touched. DISPOSABLE database only (the library refuses a name that does not end in _test).
 * MyISAM has no transactions: restoring puts the snapshotted rows back as they were when the snapshot was taken; rows other sessions wrote to those tables in the
 * meantime are replaced. After --apply compare CHECKSUM TABLE of the affected tables with the values recorded before the run.
 */
define('CIS_JOURNAL_RECOVERY', 1);
require __DIR__ . '/_payroll_test_lib.php';
$apply = in_array('--apply', $argv, true);
$port = (int)(getenv('DB_PORT') ?: 3306);
$dead = cis_stale_journals();
if (!$dead) { echo "no journals from dead runs\n"; exit(0); }
$status = 0; $loaded = array(); $tableOwner = array();
foreach ($dead as $f) {
    $j = cis_journal_read($f);
    if (isset($j['error'])) { echo "UNREADABLE $f: {$j['error']} - not restored; inspect or delete by hand\n"; $status = max($status, 1); continue; }
    $h = $j['header'];
    if ($h['db'] !== $env['DB_NAME'] || $h['host'] !== $env['DB_HOST'] || (int)$h['port'] !== $port) { echo "REFUSED $f: journal is for {$h['db']}@{$h['host']}:{$h['port']}, this connection is {$env['DB_NAME']}@{$env['DB_HOST']}:$port\n"; exit(2); }
    foreach ($j['snap'] as $s) $tableOwner[strtolower($s[0])][$f] = true;
    $loaded[$f] = $j;
}
foreach ($tableOwner as $tb => $files) if (count($files) > 1) { echo "REFUSED: table $tb appears in " . count($files) . " journals (" . implode(', ', array_keys($files)) . ") - the order of restoration is ambiguous; keep the oldest by hand\n"; exit(2); }
foreach ($loaded as $f => $j) {
    $h = $j['header']; $snap = $j['snap'];
    echo "journal $f: written {$h['written']} by {$h['script']}; " . count($snap) . " snapshot(s): " . implode(', ', array_map(function ($s) { return $s[0] . '(' . count($s[2]) . ' rows)'; }, $snap)) . "\n";
    if (!$apply) continue;
    $bad = 0;
    foreach ($snap as $s) {
        if (!mysqli_query($db, "DELETE FROM {$s[0]} WHERE {$s[1]}")) { $bad++; echo "  ERROR delete from {$s[0]}: " . mysqli_error($db) . "\n"; }
        foreach ($s[2] as $r) {
            $cols = array(); $vals = array();
            foreach ($r as $k => $v) { $cols[] = "`$k`"; $vals[] = $v === null ? 'NULL' : "'" . mysqli_real_escape_string($db, $v) . "'"; }
            if (!mysqli_query($db, "INSERT INTO {$s[0]} (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")")) { $bad++; echo "  ERROR insert into {$s[0]}: " . mysqli_error($db) . "\n"; }
        }
    }
    if ($bad) { echo "  RESTORE INCOMPLETE ($bad errors): journal kept\n"; $status = max($status, 1); }
    else { @unlink($f); echo "  restored, journal deleted\n"; }
}
if (!$apply) echo "dry run only: run again with --apply to restore\n";
exit($status);
