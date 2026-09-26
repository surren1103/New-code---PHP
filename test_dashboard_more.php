<?php
// Test the actual dashboard_more.php response
session_start();

// Set up session like the dashboard would
$_SESSION['empusername_login'] = 'admin';
$_SESSION['emppass_login'] = 'password';

// Set request parameters exactly as dashboard.php AJAX sends them
$_REQUEST['w'] = 'staff_attendance,staff_attendance_incampus,staff_leave_absent';
$_REQUEST['d'] = strtotime('2026-09-16');
$_REQUEST['cRefresh'] = 0;
$_REQUEST['flag'] = 1;

// Convert to GET as the AJAX uses GET
$_GET = $_REQUEST;

echo "Testing dashboard_more.php directly\n";
echo "====================================\n\n";
echo "Date timestamp: " . $_REQUEST['d'] . "\n";
echo "Date converted: " . date('Y-m-d', $_REQUEST['d']) . "\n";
echo "Widgets: " . $_REQUEST['w'] . "\n\n";

// Set error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Now include dashboard_more.php which will execute with our test parameters
echo "Including dashboard_more.php...\n\n";
ob_start();
include('widget/dashboard_more.php');
$output = ob_get_clean();

echo "Response received from dashboard_more.php:\n";
echo "==========================================\n\n";

// The response should be JSON
if ($output) {
    // Try to decode as JSON
    $decoded = json_decode($output, true);

    if ($decoded) {
        echo "✓ Valid JSON response\n\n";
        echo "Response structure:\n";
        echo "  [0] = Number of widgets: " . $decoded[0] . "\n";
        echo "  [1] = Widget IDs: " . json_encode($decoded[1] ?? []) . "\n";
        echo "  [2] = Widget content (showing first 1000 chars of each):\n\n";

        if (isset($decoded[2])) {
            foreach ($decoded[2] as $idx => $content) {
                echo "Widget $idx:\n";
                echo substr(str_replace('<', "\n<", $content), 0, 1000) . "\n\n";
            }
        }
    } else {
        echo "✗ Not valid JSON\n";
        echo "Raw output (first 2000 chars):\n";
        echo substr($output, 0, 2000) . "\n";
    }
} else {
    echo "✗ No response from dashboard_more.php\n";
}
?>
