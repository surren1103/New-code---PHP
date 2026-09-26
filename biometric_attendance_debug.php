<?PHP
session_start();
if (!$_SESSION['empusername_login']) {
    header("location:logout");
    exit;
}

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

require_once('lib/BiometricAttendance.php');

date_default_timezone_set(ADMIN_TIME_ZONE);

$biometric = new BiometricAttendance($GLOBALS["__CIS_MYSQLI"], false);

$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$test_biometric_id = isset($_GET['bio_id']) ? trim($_GET['bio_id']) : '103012';
$test_date = isset($_GET['test_date']) ? trim($_GET['test_date']) : date('Y-m-d');

$diagnostic_data = null;
$search_results = array();
$test_attendance = null;

// Get diagnostic report
$diagnostic_data = $biometric->getDiagnosticReport();

// Search functionality
if (!empty($search_term)) {
    $search_results = $biometric->findStaffBiometricMapping($search_term);
}

// Test specific attendance
if (!empty($test_biometric_id)) {
    $staff = $biometric->getStaffByBiometricId($test_biometric_id);
    if (!empty($staff)) {
        $test_attendance = $biometric->calculateAttendance($staff['id'], $test_date);
        $test_attendance['staff_info'] = $staff;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?PHP echo $basic_style_details_array['basic']; ?>
    <style>
        .diag-section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #4CAF50; border-radius: 4px; }
        .diag-section h3 { margin-top: 0; color: #333; }
        .stat-box { display: inline-block; background: white; padding: 15px 20px; margin: 5px; border-radius: 4px; border: 1px solid #ddd; min-width: 150px; text-align: center; }
        .stat-value { font-size: 24px; font-weight: bold; color: #4CAF50; }
        .stat-label { font-size: 12px; color: #666; margin-top: 5px; }
        .search-form { background: white; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .search-form input { padding: 8px; width: 300px; border: 1px solid #ddd; border-radius: 3px; }
        .search-form button { padding: 8px 15px; background: #4CAF50; color: white; border: none; border-radius: 3px; cursor: pointer; }
        .search-form button:hover { background: #45a049; }
        .result-table { width: 100%; border-collapse: collapse; background: white; margin-top: 10px; }
        .result-table th { background: #4CAF50; color: white; padding: 10px; text-align: left; }
        .result-table td { padding: 10px; border-bottom: 1px solid #ddd; }
        .result-table tr:hover { background: #f5f5f5; }
        .alert { padding: 12px; margin: 10px 0; border-radius: 4px; }
        .alert-info { background: #e3f2fd; border-left: 4px solid #2196F3; }
        .alert-warning { background: #fff3cd; border-left: 4px solid #ffc107; }
        .alert-danger { background: #f8d7da; border-left: 4px solid #dc3545; }
        .alert-success { background: #d4edda; border-left: 4px solid #28a745; }
        .test-panel { background: white; padding: 20px; border-radius: 4px; margin-top: 20px; }
        .code-block { background: #f4f4f4; padding: 10px; border-radius: 3px; font-family: monospace; overflow-x: auto; margin: 10px 0; }
    </style>
</head>
<body>
<section id="container">
    <?PHP require('header.php'); ?>
    <?PHP require('sidebar.php'); ?>

    <section id="main-content">
        <section class="wrapper">
            <?PHP echo $breadcrumb_details ?>

            <div class="row">
                <?PHP
                if ($bs_sidebar_details != '') {
                    echo $bs_sidebar_details . '<aside class="profile-info col-lg-9 page_container">';
                } else {
                    echo '<aside class="profile-info col-lg-12 page_container">';
                }
                ?>

                <h2>🔍 Biometric Attendance - Diagnostic Tool</h2>
                <p style="color: #666;">Verify biometric ID mapping and troubleshoot attendance data issues</p>

                <!-- SECTION 1: DATA INTEGRITY STATISTICS -->
                <div class="diag-section">
                    <h3>Data Integrity Overview</h3>
                    <p>Last Updated: <strong><?PHP echo htmlspecialchars($diagnostic_data['timestamp']); ?></strong></p>

                    <div style="margin: 15px 0;">
                        <div class="stat-box">
                            <div class="stat-value"><?PHP echo $diagnostic_data['staff_total']; ?></div>
                            <div class="stat-label">Total Staff</div>
                        </div>

                        <div class="stat-box" style="border-left: 4px solid #4CAF50;">
                            <div class="stat-value" style="color: #4CAF50;"><?PHP echo $diagnostic_data['staff_with_biometric_id']; ?></div>
                            <div class="stat-label">With Biometric ID</div>
                        </div>

                        <div class="stat-box" style="border-left: 4px solid #f44336;">
                            <div class="stat-value" style="color: #f44336;"><?PHP echo $diagnostic_data['staff_without_biometric_id']; ?></div>
                            <div class="stat-label">Missing Biometric ID</div>
                        </div>

                        <div class="stat-box" style="border-left: 4px solid #ff9800;">
                            <div class="stat-value" style="color: #ff9800;"><?PHP echo $diagnostic_data['punches_without_matching_staff']; ?></div>
                            <div class="stat-label">Orphan Biometric IDs</div>
                        </div>
                    </div>

                    <?PHP if ($diagnostic_data['staff_without_biometric_id'] > 0): ?>
                        <div class="alert alert-warning">
                            <strong>⚠ Warning:</strong> <?PHP echo $diagnostic_data['staff_without_biometric_id']; ?> staff members have no biometric ID configured.
                            They cannot be matched to biometric punches. <strong>ACTION:</strong> Configure staff_bio_id in staff profile.
                        </div>
                    <?PHP endif; ?>

                    <?PHP if ($diagnostic_data['punches_without_matching_staff'] > 0): ?>
                        <div class="alert alert-danger">
                            <strong>✘ Issue Found:</strong> <?PHP echo $diagnostic_data['punches_without_matching_staff']; ?> punch records have biometric IDs
                            that don't match any staff member. <strong>ACTION:</strong> Check biometric machine ID configuration.
                        </div>
                    <?PHP endif; ?>
                </div>

                <!-- SECTION 2: SEARCH FOR STAFF BY ID/NAME -->
                <div class="diag-section">
                    <h3>Search Staff & Verify Biometric ID Mapping</h3>
                    <p>Search by Staff ID, Name, or Biometric ID to verify the mapping is correct</p>

                    <div class="search-form">
                        <form method="GET" name="searchForm">
                            <input type="text" name="search" placeholder="e.g., EMP001 or John or 103012"
                                   value="<?PHP echo htmlspecialchars($search_term); ?>" />
                            <button type="submit">Search</button>
                        </form>
                    </div>

                    <?PHP if (!empty($search_results)): ?>
                        <div class="alert alert-success">
                            Found <?PHP echo count($search_results); ?> matching staff record(s)
                        </div>

                        <table class="result-table">
                            <thead>
                                <tr>
                                    <th>Staff ID</th>
                                    <th>Name</th>
                                    <th>Biometric ID</th>
                                    <th>Old ID</th>
                                    <th>Unit</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?PHP foreach ($search_results as $row): ?>
                                    <tr>
                                        <td><strong><?PHP echo htmlspecialchars($row['staff_id']); ?></strong></td>
                                        <td><?PHP echo htmlspecialchars($row['staff_name']); ?></td>
                                        <td style="background: #ffffcc; font-weight: bold;">
                                            <?PHP echo htmlspecialchars($row['staff_bio_id']); ?>
                                        </td>
                                        <td><?PHP echo htmlspecialchars($row['staff_old_id']); ?></td>
                                        <td><?PHP echo htmlspecialchars($row['unit_type']); ?></td>
                                        <td>
                                            <?PHP
                                                $is_active = (isset($row['releaving_date']) && ($row['releaving_date'] == '0000-00-00' || strtotime($row['releaving_date']) > time()));
                                                echo $is_active ? '<span style="color: green;">Active</span>' : '<span style="color: red;">Inactive</span>';
                                            ?>
                                        </td>
                                    </tr>
                                <?PHP endforeach; ?>
                            </tbody>
                        </table>
                    <?PHP elseif (!empty($search_term)): ?>
                        <div class="alert alert-info">
                            No staff found matching "<strong><?PHP echo htmlspecialchars($search_term); ?></strong>"
                        </div>
                    <?PHP endif; ?>
                </div>

                <!-- SECTION 3: TEST ATTENDANCE CALCULATION -->
                <div class="diag-section">
                    <h3>Test Attendance Calculation</h3>
                    <p>Test if a specific biometric ID has punches and verify attendance calculation</p>

                    <form method="GET" name="testForm" style="background: white; padding: 15px; border-radius: 4px; margin-bottom: 15px;">
                        <div class="row">
                            <div class="col-sm-4">
                                <label>Biometric ID:</label>
                                <input type="text" name="bio_id" placeholder="e.g., 103012"
                                       value="<?PHP echo htmlspecialchars($test_biometric_id); ?>"
                                       style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" />
                            </div>
                            <div class="col-sm-4">
                                <label>Date (YYYY-MM-DD):</label>
                                <input type="text" name="test_date" placeholder="YYYY-MM-DD"
                                       value="<?PHP echo htmlspecialchars($test_date); ?>"
                                       style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px;" />
                            </div>
                            <div class="col-sm-4">
                                <label>&nbsp;</label>
                                <button type="submit" style="width: 100%; padding: 8px; background: #4CAF50; color: white; border: none; border-radius: 3px; cursor: pointer;">
                                    Test Attendance
                                </button>
                            </div>
                        </div>
                    </form>

                    <?PHP if ($test_attendance): ?>
                        <div class="test-panel">
                            <h4>Test Result: Biometric ID <?PHP echo htmlspecialchars($test_biometric_id); ?></h4>

                            <?PHP if (isset($test_attendance['staff_info'])): ?>
                                <table style="width: 100%; margin-bottom: 20px;">
                                    <tr>
                                        <td style="width: 30%;"><strong>Staff ID:</strong></td>
                                        <td><?PHP echo htmlspecialchars($test_attendance['staff_info']['staff_id']); ?></td>
                                    </tr>
                                    <tr style="background: #f5f5f5;">
                                        <td><strong>Name:</strong></td>
                                        <td><?PHP echo htmlspecialchars($test_attendance['staff_info']['staff_name']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Biometric ID:</strong></td>
                                        <td style="background: #ffffcc; font-weight: bold;"><?PHP echo htmlspecialchars($test_attendance['staff_info']['staff_bio_id']); ?></td>
                                    </tr>
                                    <tr style="background: #f5f5f5;">
                                        <td><strong>Unit/Department:</strong></td>
                                        <td><?PHP echo htmlspecialchars($test_attendance['staff_info']['unit_type']); ?></td>
                                    </tr>
                                </table>
                            <?PHP endif; ?>

                            <div style="border: 1px solid #ddd; padding: 15px; border-radius: 4px; background: white;">
                                <h5>Attendance on <?PHP echo htmlspecialchars($test_attendance['date']); ?></h5>

                                <table style="width: 100%;">
                                    <tr>
                                        <td style="width: 40%;"><strong>Number of Punches:</strong></td>
                                        <td><strong><?PHP echo $test_attendance['punch_count']; ?></strong></td>
                                    </tr>
                                    <tr style="background: #f5f5f5;">
                                        <td><strong>First Punch:</strong></td>
                                        <td><?PHP echo $test_attendance['first_punch_time'] ? date('H:i:s', strtotime($test_attendance['first_punch_time'])) : 'None'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Last Punch:</strong></td>
                                        <td><?PHP echo $test_attendance['last_punch_time'] ? date('H:i:s', strtotime($test_attendance['last_punch_time'])) : 'None'; ?></td>
                                    </tr>
                                    <tr style="background: #f5f5f5;">
                                        <td><strong>IN Time (calculated):</strong></td>
                                        <td style="font-weight: bold; color: green;"><?PHP echo $test_attendance['in_time'] ? date('H:i:s', strtotime($test_attendance['in_time'])) : '-'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>OUT Time (calculated):</strong></td>
                                        <td style="font-weight: bold; color: blue;"><?PHP echo $test_attendance['out_time'] ? date('H:i:s', strtotime($test_attendance['out_time'])) : '-'; ?></td>
                                    </tr>
                                    <tr style="background: #f5f5f5;">
                                        <td><strong>Hours Worked:</strong></td>
                                        <td style="font-weight: bold;"><?PHP echo $test_attendance['hours_worked'] > 0 ? round($test_attendance['hours_worked'], 2) . ' hours' : '0 hours'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span style="padding: 4px 8px; border-radius: 3px;
                                                <?PHP
                                                    switch ($test_attendance['status']) {
                                                        case 'Present': echo 'background: #d4edda; color: #155724; font-weight: bold;'; break;
                                                        case 'Incomplete': echo 'background: #fff3cd; color: #856404; font-weight: bold;'; break;
                                                        default: echo 'background: #f8d7da; color: #721c24;'; break;
                                                    }
                                                ?>
                                            ">
                                                <?PHP echo htmlspecialchars($test_attendance['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr style="background: #f5f5f5;">
                                        <td><strong>IN/OUT Status:</strong></td>
                                        <td><?PHP echo htmlspecialchars($test_attendance['in_out_status']); ?></td>
                                    </tr>
                                </table>

                                <?PHP if (!empty($test_attendance['punches'])): ?>
                                    <div style="margin-top: 20px;">
                                        <h5>Raw Punch Data</h5>
                                        <table class="result-table">
                                            <thead>
                                                <tr>
                                                    <th>Punch ID</th>
                                                    <th>Date & Time</th>
                                                    <th>Machine</th>
                                                    <th>IN/OUT</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?PHP foreach ($test_attendance['punches'] as $punch): ?>
                                                    <tr>
                                                        <td><?PHP echo htmlspecialchars($punch['id']); ?></td>
                                                        <td><?PHP echo date('Y-m-d H:i:s', strtotime($punch['p_date'])); ?></td>
                                                        <td><?PHP echo htmlspecialchars($punch['flag']); ?></td>
                                                        <td><?PHP echo htmlspecialchars($punch['in_out']); ?></td>
                                                    </tr>
                                                <?PHP endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?PHP endif; ?>
                            </div>
                        </div>
                    <?PHP endif; ?>
                </div>

                <!-- SECTION 4: TROUBLESHOOTING GUIDE -->
                <div class="diag-section">
                    <h3>📋 Troubleshooting Guide</h3>

                    <h4>Issue: No attendance data appearing</h4>
                    <ol>
                        <li>Verify staff has a <strong>Biometric ID</strong> configured (staff_bio_id field)</li>
                        <li>Check biometric machine is uploading punches to the database</li>
                        <li>Verify <strong>punch table exists</strong> for the date (punchtimedetails_YYYYQ)</li>
                        <li>Use Test Attendance tool above with a known biometric ID to verify punches exist</li>
                    </ol>

                    <h4>Issue: Staff with same punches but different names</h4>
                    <ol>
                        <li>Check if <strong>biometric ID is duplicated</strong> in staff_profile_tb</li>
                        <li>Verify punch data matches the correct employee</li>
                        <li>Update staff_bio_id if it's incorrectly assigned</li>
                    </ol>

                    <h4>Issue: Punches shown but status still "Absent"</h4>
                    <ol>
                        <li>Only punches on the <strong>selected date</strong> are matched</li>
                        <li>Check punch time is recorded correctly (p_date field)</li>
                        <li>If only one punch exists, status will be "Incomplete"</li>
                    </ol>

                    <h4>Database Matching Rule:</h4>
                    <div class="code-block">
punchtimedetails.<strong>tktno</strong> (biometric machine ID)
    ↓ MATCHES ↓
staff_profile_tb.<strong>staff_bio_id</strong> (employee biometric ID)

Example:
  punchtimedetails.tktno = 103012
  staff_profile_tb.staff_bio_id = 103012  ✓ MATCH
  staff_profile_tb.staff_id = EMP001     ✗ NOT USED for matching
                    </div>
                </div>

                <!-- SECTION 5: STAFF WITHOUT PUNCHES -->
                <?PHP if (!empty($diagnostic_data['staff_without_punches_list'])): ?>
                    <div class="diag-section">
                        <h3>Staff Without Recent Punches (Last 30 Days)</h3>
                        <p>These staff have biometric IDs but no punch records in the last month</p>

                        <table class="result-table">
                            <thead>
                                <tr>
                                    <th>Staff ID</th>
                                    <th>Name</th>
                                    <th>Biometric ID</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?PHP foreach ($diagnostic_data['staff_without_punches_list'] as $staff): ?>
                                    <tr>
                                        <td><?PHP echo htmlspecialchars($staff['staff_id']); ?></td>
                                        <td><?PHP echo htmlspecialchars($staff['staff_name']); ?></td>
                                        <td style="background: #ffffcc;"><?PHP echo htmlspecialchars($staff['staff_bio_id']); ?></td>
                                    </tr>
                                <?PHP endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?PHP endif; ?>

                <!-- SECTION 6: ORPHAN BIOMETRIC IDs -->
                <?PHP if (!empty($diagnostic_data['orphan_biometric_ids'])): ?>
                    <div class="diag-section">
                        <h3>⚠ Orphan Biometric IDs (No Matching Staff)</h3>
                        <p>Punches from biometric machines that don't match any employee</p>

                        <table class="result-table">
                            <thead>
                                <tr>
                                    <th>Biometric ID</th>
                                    <th>Punch Count</th>
                                    <th>Table</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?PHP foreach ($diagnostic_data['orphan_biometric_ids'] as $orphan): ?>
                                    <tr>
                                        <td style="background: #ffcccc; font-weight: bold;"><?PHP echo htmlspecialchars($orphan['tktno']); ?></td>
                                        <td><?PHP echo $orphan['punch_count']; ?></td>
                                        <td><code><?PHP echo htmlspecialchars($orphan['table']); ?></code></td>
                                        <td>
                                            <a href="biometric_attendance_debug.php?bio_id=<?PHP echo urlencode($orphan['tktno']); ?>&search=<?PHP echo urlencode($orphan['tktno']); ?>"
                                               style="color: blue; text-decoration: none;">Search →</a>
                                        </td>
                                    </tr>
                                <?PHP endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?PHP endif; ?>

            </aside>
            </div>
        </section>
    </section>
</section>

<?PHP echo $basic_js_details_array['basic']; ?>

<script>
// Optional: Highlight biometric IDs for easy copying
$(function() {
    $('td[style*="background: #ffffcc"]').css('cursor', 'pointer').click(function() {
        var text = $(this).text().trim();
        alert('Biometric ID: ' + text + '\n\nCopy this to search or test');
    });
});
</script>

</body>
</html>
