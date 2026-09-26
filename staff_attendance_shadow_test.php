<?PHP
/*
 * CIS HRMS - manual CLI trigger for the getAttendance() shadow test.
 * TEMPORARY validation tool. Not linked from any page, not auto-run.
 *
 * Usage (inside the container):
 *   CIS_SHADOW_ATTENDANCE_COMPARE=1 php /var/www/html/staff_attendance_shadow_test.php <date>
 *
 * Runs entirely read-only. Performs no writes, no state changes.
 */

if (php_sapi_name() !== 'cli') {
    die("This script must be run from the CLI only.\n");
}

$att_date = $argv[1] ?? date('Y-m-d');

chdir(__DIR__);
require_once __DIR__ . '/config/container.php';
$s = cis_db_settings('main');
$GLOBALS['__CIS_MYSQLI'] = mysqli_connect($s['host'], $s['user'], $s['password'], $s['name'], $s['port']);
if (!$GLOBALS['__CIS_MYSQLI']) {
    die("DB connection failed\n");
}

require_once __DIR__ . '/staff_attendance.php';
require_once __DIR__ . '/staff_attendance_shadow.php';

if (!cis_shadow_enabled()) {
    die("CIS_SHADOW_ATTENDANCE_COMPARE is not enabled. Set the env var to 1 and retry.\n");
}

echo "=== getAttendance() shadow validation ===\n";
echo "Date: $att_date\n\n";

// Same staff list/filter as staff_attendance() in dashboard_more.php,
// minus the department exclusions (we want the full test population,
// not just the dashboard's filtered subset) - using the same core JOIN.
$sql = "SELECT A.id, A.staff_id, A.att_category
        FROM staff_profile_tb AS A
        INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
        WHERE A.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$att_date')
        AND B.category='Category' AND A.job_category!='271'";
$res = mysqli_query($GLOBALS['__CIS_MYSQLI'], $sql);
$staff_rows = array();
while (($row = mysqli_fetch_assoc($res)) !== null) {
    $staff_rows[] = $row;
}
echo "Staff population for this run: " . count($staff_rows) . "\n\n";

// getLPTime() needs an att_category - group staff by category to reuse
// the same late_permission lookup pattern the real code uses.
$byCategory = array();
foreach ($staff_rows as $row) {
    $byCategory[$row['att_category']][] = $row;
}

$grandTotals = array(
    'staff_count' => 0,
    'exact_matches' => 0,
    'mismatches' => 0,
    'original_query_count' => 0,
    'shadow_query_count' => 0,
    'execution_time_seconds' => 0.0,
);
$allMismatchDetails = array();

$passNum = 0;
$runsRequested = 3;
for ($pass = 1; $pass <= $runsRequested; $pass++) {
    echo "--- Pass $pass ---\n";
    foreach ($byCategory as $att_category => $rows) {
        $late_permission = getLPTime($att_category);
        $result = cis_shadow_run_batch_test($att_date, $rows, $late_permission, 'actual');
        if (isset($result['error'])) {
            echo "ERROR: " . $result['error'] . "\n";
            exit(1);
        }
        $grandTotals['staff_count'] += $result['staff_count'];
        $grandTotals['exact_matches'] += $result['exact_matches'];
        $grandTotals['mismatches'] += $result['mismatches'];
        $grandTotals['original_query_count'] += $result['original_query_count'];
        $grandTotals['shadow_query_count'] += $result['shadow_query_count'];
        $grandTotals['execution_time_seconds'] += $result['execution_time_seconds'];
        if ($result['mismatches'] > 0) {
            $allMismatchDetails = array_merge($allMismatchDetails, $result['mismatch_details']);
        }
    }
    echo "  Pass $pass complete.\n";
}

echo "\n=== SUMMARY (3 passes combined) ===\n";
echo "Total comparisons: " . $grandTotals['staff_count'] . "\n";
echo "Exact matches:     " . $grandTotals['exact_matches'] . "\n";
echo "Mismatches:        " . $grandTotals['mismatches'] . "\n";
echo "Original SQL query count (summed): " . $grandTotals['original_query_count'] . "\n";
echo "Shadow SQL query count (summed):   " . $grandTotals['shadow_query_count'] . "\n";
echo "Total execution time (both paths, summed): " . round($grandTotals['execution_time_seconds'], 4) . "s\n";

if ($grandTotals['mismatches'] > 0) {
    echo "\n=== MISMATCH DETAILS (staff IDs masked) ===\n";
    foreach ($allMismatchDetails as $i => $m) {
        echo "Mismatch #" . ($i+1) . ":\n";
        echo "  staff_hash: " . $m['staff_hash'] . "\n";
        echo "  date: " . $m['date'] . "\n";
        foreach ($m['diff'] as $field => $vals) {
            echo "  field '$field': original=" . json_encode($vals['original']) . " shadow=" . json_encode($vals['shadow']) . "\n";
        }
    }
} else {
    echo "\nNo mismatches found across all passes.\n";
}
