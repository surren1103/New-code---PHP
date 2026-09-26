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

$a_username = $_SESSION['empusername_login'];
$a_user_ip = $_SERVER['REMOTE_ADDR'];
$a_user_dt = date("Y-m-d H:i:s");
$a_user_os = $_SERVER['HTTP_USER_AGENT'];
$url_ref = $_SERVER['REQUEST_URI'];

$bs_post_data = addslashes(print_r($_REQUEST, true));
$log_object = array($url_ref, 'View', 'Successful', $bs_post_data, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
insert_log($log_object);

$biometric = new BiometricAttendance($GLOBALS["__CIS_MYSQLI"], false);

$from_date = isset($_POST['from_date']) ? trim($_POST['from_date']) : date('d-m-Y', strtotime('-7 days'));
$to_date = isset($_POST['to_date']) ? trim($_POST['to_date']) : date('d-m-Y');
$staff_filter = isset($_POST['staff_filter']) ? trim($_POST['staff_filter']) : '';
$unit_filter = isset($_POST['unit_filter']) ? trim($_POST['unit_filter']) : '';

$from_date_db = date('Y-m-d', strtotime(str_replace('-', '/', $from_date)));
$to_date_db = date('Y-m-d', strtotime(str_replace('-', '/', $to_date)));

$report_data = array();
$report_errors = array();

if (empty($from_date) || empty($to_date)) {
    $report_errors[] = "Please select both From and To dates";
} elseif (strtotime($from_date_db) > strtotime($to_date_db)) {
    $report_errors[] = "From date must be before To date";
} elseif ((strtotime($to_date_db) - strtotime($from_date_db)) > (90 * 86400)) {
    $report_errors[] = "Date range cannot exceed 90 days";
}

if (empty($report_errors) && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $filters = array();

    if (!empty($staff_filter)) {
        $filters['staff_id'] = intval($staff_filter);
    }

    if (!empty($unit_filter)) {
        $filters['unit_type'] = $unit_filter;
    }

    $report_data = $biometric->getAttendanceReport($from_date_db, $to_date_db, $filters);

    if (empty($report_data)) {
        $errors_from_lib = $biometric->getErrors();
        if (!empty($errors_from_lib)) {
            $report_errors = array_merge($report_errors, $errors_from_lib);
        } else {
            $report_errors[] = "No attendance data found for selected criteria";
        }
    }
}

$staff_list = array();
$result = $GLOBALS["__CIS_MYSQLI"]->query("
    SELECT id, staff_id, staff_name, staff_bio_id
    FROM staff_profile_tb
    WHERE del = 1 AND staff_bio_id IS NOT NULL AND staff_bio_id != ''
    ORDER BY staff_name ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $staff_list[] = $row;
    }
}

$unit_types = array();
$result = $GLOBALS["__CIS_MYSQLI"]->query("
    SELECT DISTINCT unit_type
    FROM staff_profile_tb
    WHERE del = 1 AND unit_type IS NOT NULL AND unit_type != ''
    ORDER BY unit_type ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $unit_types[] = $row['unit_type'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?PHP echo $basic_style_details_array['basic']; ?>
    <style>
        .report-filter { background: #f5f5f5; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .filter-group { margin-bottom: 15px; }
        .filter-group label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 12px; }
        .filter-group input, .filter-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px; box-sizing: border-box; }
        .btn-group { margin-top: 15px; }
        .btn-group .btn { margin-right: 5px; padding: 8px 15px; }
        .report-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .report-table th { background: #4CAF50; color: white; padding: 10px; text-align: left; font-size: 12px; }
        .report-table td { padding: 8px; border-bottom: 1px solid #ddd; font-size: 12px; }
        .report-table tr:hover { background: #f9f9f9; }
        .status-present { color: green; font-weight: bold; }
        .status-incomplete { color: orange; font-weight: bold; }
        .status-absent { color: red; }
        .status-no_data { color: #999; }
        .alert { padding: 12px; margin: 10px 0; border-radius: 4px; }
        .alert-error { background: #fee; color: #c00; border: 1px solid #fcc; }
        .alert-success { background: #efe; color: #0a0; border: 1px solid #cfc; }
        .record-count { color: #666; font-size: 14px; margin: 10px 0; }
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

                <h2>Biometric Attendance Report</h2>
                <p style="color: #666; font-size: 12px;">Based on biometric machine punches matched to employee biometric IDs</p>

                <!-- Filter Section -->
                <div class="report-filter">
                    <form method="POST" name="reportForm">
                        <div class="row">
                            <div class="col-sm-2">
                                <div class="filter-group">
                                    <label>From Date (dd-mm-yyyy)</label>
                                    <input type="text" class="form-control dtpicker" name="from_date" value="<?PHP echo htmlspecialchars($from_date); ?>" />
                                </div>
                            </div>

                            <div class="col-sm-2">
                                <div class="filter-group">
                                    <label>To Date (dd-mm-yyyy)</label>
                                    <input type="text" class="form-control dtpicker" name="to_date" value="<?PHP echo htmlspecialchars($to_date); ?>" />
                                </div>
                            </div>

                            <div class="col-sm-3">
                                <div class="filter-group">
                                    <label>Select Staff</label>
                                    <select name="staff_filter">
                                        <option value="">-- All Staff --</option>
                                        <?PHP foreach ($staff_list as $staff): ?>
                                            <option value="<?PHP echo $staff['id']; ?>" <?PHP echo ($staff_filter == $staff['id']) ? 'selected' : ''; ?>>
                                                <?PHP echo htmlspecialchars($staff['staff_id'] . ' - ' . $staff['staff_name'] . ' [' . $staff['staff_bio_id'] . ']'); ?>
                                            </option>
                                        <?PHP endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-sm-3">
                                <div class="filter-group">
                                    <label>Unit/Department</label>
                                    <select name="unit_filter">
                                        <option value="">-- All Units --</option>
                                        <?PHP foreach ($unit_types as $unit): ?>
                                            <option value="<?PHP echo htmlspecialchars($unit); ?>" <?PHP echo ($unit_filter == $unit) ? 'selected' : ''; ?>>
                                                <?PHP echo htmlspecialchars($unit); ?>
                                            </option>
                                        <?PHP endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-sm-2">
                                <div class="filter-group">
                                    <label>&nbsp;</label>
                                    <div class="btn-group">
                                        <button type="submit" class="btn btn-primary" style="width: 100%;">Generate Report</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-sm-12">
                                <button type="reset" class="btn btn-default">Clear Filters</button>
                                <a href="biometric_attendance_debug.php" class="btn btn-info">Diagnostic Tool</a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Errors Section -->
                <?PHP if (!empty($report_errors)): ?>
                    <div class="alert alert-error">
                        <strong>⚠ Errors:</strong>
                        <ul style="margin: 5px 0; padding-left: 20px;">
                            <?PHP foreach ($report_errors as $error): ?>
                                <li><?PHP echo htmlspecialchars($error); ?></li>
                            <?PHP endforeach; ?>
                        </ul>
                    </div>
                <?PHP endif; ?>

                <!-- Report Section -->
                <?PHP if (!empty($report_data)): ?>
                    <div class="record-count">
                        <strong>Records Found: <?PHP echo count($report_data); ?></strong>
                        | Period: <?PHP echo date('d-m-Y', strtotime($from_date_db)); ?> to <?PHP echo date('d-m-Y', strtotime($to_date_db)); ?>
                    </div>

                    <table class="report-table">
                        <thead>
                            <tr>
                                <th width="8%">Staff ID</th>
                                <th width="15%">Name</th>
                                <th width="8%">Bio ID</th>
                                <th width="10%">Date</th>
                                <th width="9%">IN Time</th>
                                <th width="9%">OUT Time</th>
                                <th width="8%">Hours</th>
                                <th width="12%">Status</th>
                                <th width="8%">Punches</th>
                                <th width="7%">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?PHP foreach ($report_data as $att): ?>
                                <tr>
                                    <td><?PHP echo htmlspecialchars($att['staff_id']); ?></td>
                                    <td><?PHP echo htmlspecialchars(substr($att['staff_name'], 0, 30)); ?></td>
                                    <td><?PHP echo htmlspecialchars($att['staff_bio_id']); ?></td>
                                    <td><?PHP echo date('d-m-Y', strtotime($att['date'])); ?></td>
                                    <td><?PHP echo $att['in_time'] ? date('H:i', strtotime($att['in_time'])) : '-'; ?></td>
                                    <td><?PHP echo $att['out_time'] ? date('H:i', strtotime($att['out_time'])) : '-'; ?></td>
                                    <td><?PHP echo $att['hours_worked'] > 0 ? number_format($att['hours_worked'], 2) : '-'; ?></td>
                                    <td>
                                        <span class="status-<?PHP echo strtolower(str_replace(' ', '_', $att['status'])); ?>">
                                            <?PHP echo htmlspecialchars($att['status']); ?>
                                        </span>
                                    </td>
                                    <td style="text-align: center;"><?PHP echo $att['punch_count']; ?></td>
                                    <td title="<?PHP echo $att['in_out_status']; ?>">
                                        <?PHP
                                            if ($att['duplicate_removed_count'] > 0) {
                                                echo "Dup: " . $att['duplicate_removed_count'];
                                            }
                                        ?>
                                    </td>
                                </tr>
                            <?PHP endforeach; ?>
                        </tbody>
                    </table>

                    <div style="margin-top: 20px; padding: 10px; background: #f9f9f9; border-radius: 4px;">
                        <strong>Legend:</strong>
                        <ul style="margin: 5px 0; padding-left: 20px; font-size: 12px;">
                            <li><strong>Present</strong> - Both IN and OUT punches found</li>
                            <li><strong>Incomplete</strong> - Only one punch recorded</li>
                            <li><strong>Absent</strong> - No punches recorded</li>
                            <li><strong>Dup</strong> - Duplicate punches removed (same minute)</li>
                        </ul>
                    </div>
                <?PHP elseif ($_SERVER['REQUEST_METHOD'] == 'POST'): ?>
                    <div class="alert alert-success">
                        ✓ No errors, but no attendance records matched your criteria
                    </div>
                <?PHP endif; ?>

            </aside>
            </div>
        </section>
    </section>
</section>

<?PHP echo $basic_js_details_array['basic']; ?>

<script>
$(function() {
    $('.dtpicker').datepicker({
        dateFormat: 'dd-mm-yy',
        changeMonth: true,
        changeYear: true
    });
});
</script>

</body>
</html>
