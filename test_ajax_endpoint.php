<?php
// Simulate the exact AJAX request from dashboard.php
session_start();

// Set the exact session values that dashboard.php would have
$_SESSION['empusername_login'] = 'admin';

// Simulate the exact GET parameters that the AJAX call makes
$_GET['w'] = 'staff_attendance,staff_attendance_incampus,staff_leave_absent';
$_GET['d'] = strtotime('2026-09-16');  // Convert to Unix timestamp like dashboard.php does
$_GET['cRefresh'] = 0;
$_GET['flag'] = 1;

// Request parameters as the AJAX would send them
$_REQUEST = $_GET;

echo "Simulating dashboard.php AJAX request\n";
echo "=====================================\n\n";
echo "Timestamp (d parameter): " . $_GET['d'] . "\n";
echo "Date converted: " . date('Y-m-d', $_GET['d']) . "\n";
echo "Widgets requested: " . $_GET['w'] . "\n\n";

// Now directly include and test the logic from dashboard_more.php
echo "Testing endpoint logic from dashboard_more.php...\n\n";

// Include config and widget.php
require('widget.php');

// Process the request like dashboard_more.php does
$r_date = $_REQUEST['d'];
$w_list = $_REQUEST['w'];
$academic_date = date('Y-m-d', $r_date);

echo "Inside dashboard_more.php:\n";
echo "  r_date (Unix timestamp): $r_date\n";
echo "  academic_date (converted): $academic_date\n";
echo "  w_list: $w_list\n\n";

// Now call the functions directly
include_once('widget/staff_attendance.php');

// Get attendance for staff_attendance widget
if (strpos($w_list, 'staff_attendance') !== false) {
    echo "Calling staff_attendance() function...\n";
    echo "Date: $academic_date\n\n";

    $attendance_html = staff_attendance($academic_date);

    // Extract Clock In and Clock Out values from HTML
    echo "Parsing HTML output...\n";

    // Look for the numeric values
    if (preg_match_all('/id="clock_in_txt_\d+"[^>]*>(\d+)</', $attendance_html, $matches)) {
        echo "Found Clock In IDs:\n";
        foreach ($matches[1] as $val) {
            echo "  - $val\n";
        }
    } else {
        echo "No Clock In text found in HTML\n";
    }

    if (preg_match_all('/id="clock_out_txt_\d+"[^>]*>(\d+)</', $attendance_html, $matches)) {
        echo "Found Clock Out IDs:\n";
        foreach ($matches[1] as $val) {
            echo "  - $val\n";
        }
    } else {
        echo "No Clock Out text found in HTML\n";
    }

    // Try different patterns
    echo "\nSearching for all numbers in HTML...\n";
    if (preg_match_all('/>\d{1,3}</', $attendance_html, $matches)) {
        $unique_nums = array_unique($matches[0]);
        echo "Unique numbers found (first 20):\n";
        foreach (array_slice($unique_nums, 0, 20) as $num) {
            echo "  $num\n";
        }
    }

    // Show a portion of the HTML
    echo "\nHTML output (first 2000 chars):\n";
    echo substr(str_replace('<', "\n<", $attendance_html), 0, 2000) . "\n";
}
?>
