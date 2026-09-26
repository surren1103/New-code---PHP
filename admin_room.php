<?PHP
session_start();
if (!isset($_SESSION['empusername_login'])) {
    header("location:logout");
    exit;
}

require_once __DIR__ . '/config/container.php';
$cis_db = cis_db_settings('rit_cisapp'); // env DB_* (legacy fallback: config/legacy_defaults.php)
$host = $cis_db['host'];
$username_db = $cis_db['user'];
$password_db = $cis_db['password'];
$main_db_name = $cis_db['name'];
$backup_db = env_value('DB_BACKUP_NAME', "rit_cisapp_backup");
$port_db = $cis_db['port']; // null = mysqli default port (legacy behaviour)
unset($cis_db);

$conn = mysqli_connect($host, env_value('DB_BACKUP_USER', $username_db), env_value('DB_BACKUP_PASSWORD', $password_db), $backup_db, $port_db);
if (!$conn) {
    die("Backup DB connection failed");
}

$conn_main = mysqli_connect($host, $username_db, $password_db, $main_db_name, $port_db);
if (!$conn_main) {
    $conn_main = null;
}

$from    = $_POST['from_date'] ?? date('d-m-Y H:i', strtotime('-2 hours'));
$to      = $_POST['to_date'] ?? '';
$staff   = trim($_POST['roll_no'] ?? '');
$machine = trim($_POST['machine_id'] ?? '');
$date_preset = trim($_POST['date_preset'] ?? '');

$export_csv = !empty($_POST['export_csv']);
$compare_staff = trim($_POST['compare_staff_id'] ?? '');
$compare_from = $_POST['compare_from'] ?? $from;
$compare_to   = $_POST['compare_to'] ?? $to;
    $do_compare   = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_compare']) && (trim($compare_from) !== '' || trim($compare_to) !== '' || $compare_staff !== '');
$compare_all  = $do_compare && $compare_staff === '';

if ($export_csv && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $where = [];
    if ($from) { $fromSQL = date('Y-m-d H:i:s', strtotime($from)); $where[] = "p_date >= '" . mysqli_real_escape_string($conn, $fromSQL) . "'"; }
    if ($to)   { $toSQL   = date('Y-m-d H:i:s', strtotime($to));   $where[] = "p_date <= '" . mysqli_real_escape_string($conn, $toSQL) . "'"; }
    if ($staff)   { $where[] = "tktno = '" . mysqli_real_escape_string($conn, $staff) . "'"; }
    if ($machine) { $where[] = "flag = '" . mysqli_real_escape_string($conn, $machine) . "'"; }
    $whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";
    $startTs = $from ? strtotime($from) : time();
    $endTs   = $to ? strtotime($to) : $startTs;
    $tables = [];
    for ($t = strtotime(date('Y-m-01', $startTs)); $t <= strtotime(date('Y-m-01', $endTs)); $t = strtotime('+1 month', $t)) {
        $tbl = "punchtimedetails_" . date('Y', $t) . ceil(date('m', $t) / 4);
        $tables[$tbl] = $tbl;
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="backup_punch_' . date('Y-m-d_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, "\xEF\xBB\xBF");
    fputcsv($out, ['#', 'Staff ID', 'Punch time', 'Upload time', 'Machine']);
    $i = 1;
    foreach ($tables as $tbl) {
        $q = "SELECT tktno, p_date, upload_dt, flag FROM `$tbl` $whereSQL ORDER BY p_date ASC";
        $res = @mysqli_query($conn, $q);
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $pTime = !empty($r['p_date']) && $r['p_date'] !== '0000-00-00 00:00:00' ? date('d-m-Y H:i:s', strtotime($r['p_date'])) : '-';
                $uTime = !empty($r['upload_dt']) && $r['upload_dt'] !== '0000-00-00 00:00:00' ? date('d-m-Y H:i:s', strtotime($r['upload_dt'])) : '-';
                fputcsv($out, [$i++, $r['tktno'], $pTime, $uTime, $r['flag']]);
            }
        }
    }
    fclose($out);
    exit;
}

// Export compare-all result as CSV (last column true/false)
$export_compare_csv = !empty($_POST['export_compare_csv']) && $_SERVER['REQUEST_METHOD'] === 'POST';
if ($export_compare_csv) {
    $exp_cfrom = trim($_POST['compare_from'] ?? '');
    $exp_cto   = trim($_POST['compare_to'] ?? '');
    if ($exp_cfrom === '' && $exp_cto === '') {
        header('Location: ' . ($_SERVER['PHP_SELF'] ?? 'admin_rom.php'));
        exit;
    }
    $cf = $exp_cfrom ? date('Y-m-d H:i:s', strtotime($exp_cfrom)) : null;
    $ct = $exp_cto ? date('Y-m-d H:i:s', strtotime($exp_cto)) : null;
    $ts = $exp_cfrom ? strtotime($exp_cfrom) : strtotime('-30 days');
    $te = $exp_cto ? strtotime($exp_cto) : time();
    $tables_c = [];
    for ($t = strtotime(date('Y-m-01', $ts)); $t <= strtotime(date('Y-m-01', $te)); $t = strtotime('+1 month', $t)) {
        $tbl = "punchtimedetails_" . date('Y', $t) . ceil(date('m', $t) / 4);
        $tables_c[$tbl] = $tbl;
    }
    $main_counts = [];
    $backup_counts = [];
    $cw_date = [];
    if ($cf) $cw_date[] = "p_date >= '" . mysqli_real_escape_string($conn_main ?: $conn, $cf) . "'";
    if ($ct) $cw_date[] = "p_date <= '" . mysqli_real_escape_string($conn_main ?: $conn, $ct) . "'";
    $where_date = $cw_date ? implode(' AND ', $cw_date) : '1=1';
    if ($conn_main) {
        foreach ($tables_c as $tbl) {
            $qr = @mysqli_query($conn_main, "SELECT tktno, COUNT(*) AS cnt FROM `$tbl` WHERE $where_date GROUP BY tktno");
            if ($qr) while ($row = mysqli_fetch_assoc($qr)) {
                $tid = $row['tktno'];
                $main_counts[$tid] = ($main_counts[$tid] ?? 0) + (int) $row['cnt'];
            }
        }
    }
    foreach ($tables_c as $tbl) {
        $qr = @mysqli_query($conn, "SELECT tktno, COUNT(*) AS cnt FROM `$tbl` WHERE $where_date GROUP BY tktno");
        if ($qr) while ($row = mysqli_fetch_assoc($qr)) {
            $tid = $row['tktno'];
            $backup_counts[$tid] = ($backup_counts[$tid] ?? 0) + (int) $row['cnt'];
        }
    }
    $all_staff = array_unique(array_merge(array_keys($main_counts), array_keys($backup_counts)));
    sort($all_staff, SORT_STRING);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="compare_main_backup_' . date('Y-m-d_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, "\xEF\xBB\xBF");
    fputcsv($out, ['#', 'Staff ID', 'Main DB count', 'Backup DB count', 'Match']);
    $idx = 1;
    foreach ($all_staff as $tid) {
        $mc = $main_counts[$tid] ?? 0;
        $bc = $backup_counts[$tid] ?? 0;
        $match = ($mc === $bc);
        fputcsv($out, [$idx++, $tid, $mc, $bc, $match ? 'true' : 'false']);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Backup Punch Report</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/material_blue.css">
<style>
:root {
    --sidebar-bg: #1e293b;
    --sidebar-text: #e2e8f0;
    --card-radius: 12px;
    --card-shadow: 0 4px 20px rgba(0,0,0,.06);
    --accent: #0ea5e9;
    --accent-hover: #0284c7;
}
body { background: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; min-height: 100vh; }
.page-title { font-size: 1.35rem; font-weight: 600; color: #0f172a; margin-bottom: 0; }
.page-sub { font-size: 0.875rem; color: #64748b; margin-top: 2px; }
.filter-sidebar {
    position: sticky;
    top: 16px;
    align-self: start;
    max-height: calc(100vh - 32px);
    overflow-y: auto;
}
.filter-card {
    background: #fff;
    border-radius: var(--card-radius);
    box-shadow: var(--card-shadow);
    border: none;
    overflow: hidden;
}
.filter-card .filter-header {
    background: linear-gradient(135deg, var(--sidebar-bg) 0%, #334155 100%);
    color: var(--sidebar-text);
    font-weight: 600;
    padding: 14px 18px;
    font-size: 0.95rem;
}
.filter-card .card-body { padding: 20px; }
.filter-section {
    margin-bottom: 20px;
}
.filter-section:last-child { margin-bottom: 0; }
.filter-section-title {
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 10px;
    font-weight: 600;
}
.filter-card .form-control {
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    padding: 10px 12px;
}
.filter-card .form-control:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15);
}
.filter-card label { font-weight: 500; color: #334155; font-size: 0.875rem; margin-bottom: 6px; }
.btn-search {
    background: linear-gradient(135deg, var(--accent) 0%, var(--accent-hover) 100%);
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-weight: 600;
    color: #fff;
    transition: transform .15s, box-shadow .15s;
}
.btn-search:hover { color: #fff; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(14, 165, 233, 0.4); }
.btn-clear {
    border-radius: 8px;
    padding: 10px;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #64748b;
    font-weight: 500;
}
.btn-clear:hover { background: #f8fafc; border-color: #cbd5e1; color: #334155; }
.preset-btn {
    display: block;
    width: 100%;
    text-align: left;
    padding: 8px 12px;
    margin-bottom: 6px;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
    background: #fff;
    font-size: 0.875rem;
    color: #475569;
    transition: background .15s, border-color .15s;
}
.preset-btn:hover { background: #f1f5f9; border-color: var(--accent); color: var(--accent); }
.preset-btn.active {
    background: #e0f2fe;
    border-color: var(--accent);
    color: var(--accent-hover);
    font-weight: 600;
}
.result-card {
    background: #fff;
    border-radius: var(--card-radius);
    box-shadow: var(--card-shadow);
    border: none;
    overflow: hidden;
}
.result-card .result-header {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #e2e8f0;
    font-weight: 600;
    padding: 14px 20px;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.result-card .card-body { padding: 0; }
.table-advanced {
    margin: 0;
}
.table-advanced thead th {
    background: #334155;
    color: #e2e8f0;
    font-weight: 600;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    padding: 14px 16px;
    border: none;
    white-space: nowrap;
}
.table-advanced tbody tr { transition: background .12s; }
.table-advanced tbody tr:hover { background: #f8fafc; }
.table-advanced tbody td { padding: 12px 16px; vertical-align: middle; border-color: #f1f5f9; font-size: 0.9rem; }
.table-advanced tbody tr:nth-child(even) { background: #fafbfc; }
.table-advanced tbody tr:nth-child(even):hover { background: #f1f5f9; }
.badge-in { background: #10b981; color: #fff; }
.badge-out { background: #f59e0b; color: #fff; }
.no-data { padding: 48px 24px; text-align: center; color: #64748b; }
.no-data svg { opacity: 0.5; margin-bottom: 12px; }
.filter-badge { font-size: 0.75rem; background: #e0f2fe; color: #0369a1; padding: 4px 10px; border-radius: 20px; }
tr.compare-match td { background: rgba(16, 185, 129, 0.12) !important; }
tr.compare-mismatch td { background: rgba(239, 68, 68, 0.12) !important; }
tr.compare-match td:first-child { border-left: 4px solid #10b981 !important; }
tr.compare-mismatch td:first-child { border-left: 4px solid #ef4444 !important; }
</style>
</head>
<body>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h1 class="page-title">Backup Punch Report</h1>
            <p class="page-sub">Data from rit_cisapp_backup</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-primary" data-toggle="modal" data-target="#compareModal">Compare Main vs Backup</button>
            <?PHP if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$do_compare && ($from || $to || $staff || $machine)): ?>
            <form method="post" class="d-inline" id="exportForm">
                <input type="hidden" name="export_csv" value="1">
                <input type="hidden" name="from_date" value="<?PHP= htmlspecialchars($from) ?>">
                <input type="hidden" name="to_date" value="<?PHP= htmlspecialchars($to) ?>">
                <input type="hidden" name="roll_no" value="<?PHP= htmlspecialchars($staff) ?>">
                <input type="hidden" name="machine_id" value="<?PHP= htmlspecialchars($machine) ?>">
                <input type="hidden" name="date_preset" value="<?PHP= htmlspecialchars($date_preset) ?>">
                <button type="submit" class="btn btn-success">Export CSV</button>
            </form>
            <?PHP endif; ?>
        </div>
    </div>

    <!-- Compare Modal -->
    <div class="modal fade" id="compareModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Compare Main vs Backup</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="post">
                    <input type="hidden" name="do_compare" value="1">
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Staff ID</label>
                            <input type="text" name="compare_staff_id" class="form-control" placeholder="e.g. 001234 (leave empty for all staff)" value="<?PHP= htmlspecialchars($compare_staff) ?>">
                            <small class="form-text text-muted">Leave empty to compare every staff in the date range.</small>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label>From <span class="text-danger">*</span></label>
                                    <input type="text" name="compare_from" id="compare_from" class="form-control" placeholder="DD-MM-YYYY HH:mm" value="<?PHP= htmlspecialchars($compare_from) ?>" required>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label>To <span class="text-danger">*</span></label>
                                    <input type="text" name="compare_to" id="compare_to" class="form-control" placeholder="DD-MM-YYYY HH:mm" value="<?PHP= htmlspecialchars($compare_to) ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Compare</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?PHP
    $compare_all_summary = [];
    if ($do_compare) {
        $cf = $compare_from ? date('Y-m-d H:i:s', strtotime($compare_from)) : null;
        $ct = $compare_to ? date('Y-m-d H:i:s', strtotime($compare_to)) : null;
        $ts = $compare_from ? strtotime($compare_from) : strtotime('-30 days');
        $te = $compare_to ? strtotime($compare_to) : time();
        $tables_c = [];
        for ($t = strtotime(date('Y-m-01', $ts)); $t <= strtotime(date('Y-m-01', $te)); $t = strtotime('+1 month', $t)) {
            $tbl = "punchtimedetails_" . date('Y', $t) . ceil(date('m', $t) / 4);
            $tables_c[$tbl] = $tbl;
        }
        $main_rows = [];
        $backup_keys = [];
        $backup_rows = [];
        $main_keys = [];

        if ($compare_all) {
            // Compare every staff in date range: per-staff counts from Main and Backup
            $main_counts = [];
            $backup_counts = [];
            $cw_date = [];
            if ($cf) $cw_date[] = "p_date >= '" . mysqli_real_escape_string($conn_main ?: $conn, $cf) . "'";
            if ($ct) $cw_date[] = "p_date <= '" . mysqli_real_escape_string($conn_main ?: $conn, $ct) . "'";
            $where_date = $cw_date ? implode(' AND ', $cw_date) : '1=1';

            if ($conn_main) {
                foreach ($tables_c as $tbl) {
                    $qr = @mysqli_query($conn_main, "SELECT tktno, COUNT(*) AS cnt FROM `$tbl` WHERE $where_date GROUP BY tktno");
                    if ($qr) while ($row = mysqli_fetch_assoc($qr)) {
                        $tid = $row['tktno'];
                        $main_counts[$tid] = ($main_counts[$tid] ?? 0) + (int) $row['cnt'];
                    }
                }
            }
            foreach ($tables_c as $tbl) {
                $qr = @mysqli_query($conn, "SELECT tktno, COUNT(*) AS cnt FROM `$tbl` WHERE $where_date GROUP BY tktno");
                if ($qr) while ($row = mysqli_fetch_assoc($qr)) {
                    $tid = $row['tktno'];
                    $backup_counts[$tid] = ($backup_counts[$tid] ?? 0) + (int) $row['cnt'];
                }
            }
            $all_staff = array_unique(array_merge(array_keys($main_counts), array_keys($backup_counts)));
            sort($all_staff, SORT_STRING);
            foreach ($all_staff as $tid) {
                $mc = $main_counts[$tid] ?? 0;
                $bc = $backup_counts[$tid] ?? 0;
                $compare_all_summary[] = ['tktno' => $tid, 'main' => $mc, 'backup' => $bc, 'match' => ($mc === $bc)];
            }
        } else {
            // Single staff compare
            if ($conn_main) {
                $cw = "tktno = '" . mysqli_real_escape_string($conn_main, $compare_staff) . "'";
                if ($cf) $cw .= " AND p_date >= '$cf'";
                if ($ct) $cw .= " AND p_date <= '$ct'";
                foreach ($tables_c as $tbl) {
                    $qr = @mysqli_query($conn_main, "SELECT p_date, upload_dt, flag FROM `$tbl` WHERE $cw ORDER BY p_date ASC");
                    if ($qr) while ($row = mysqli_fetch_assoc($qr)) {
                        $key = $row['p_date'] . '|' . $row['flag'];
                        $main_keys[$key] = true;
                        $main_rows[] = $row;
                    }
                }
            }

            $cw2 = "tktno = '" . mysqli_real_escape_string($conn, $compare_staff) . "'";
            if ($cf) $cw2 .= " AND p_date >= '$cf'";
            if ($ct) $cw2 .= " AND p_date <= '$ct'";
            foreach ($tables_c as $tbl) {
                $qr = @mysqli_query($conn, "SELECT p_date, upload_dt, flag FROM `$tbl` WHERE $cw2 ORDER BY p_date ASC");
                if ($qr) while ($row = mysqli_fetch_assoc($qr)) {
                    $key = $row['p_date'] . '|' . $row['flag'];
                    $backup_keys[$key] = true;
                    $backup_rows[] = $row;
                }
            }
        }
    }
    ?>
    <?PHP if ($compare_all && !empty($compare_all_summary)): ?>
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>Compare all staff (Main vs Backup) — <?PHP= htmlspecialchars($compare_from) ?> to <?PHP= htmlspecialchars($compare_to) ?></span>
            <form method="post" class="d-inline">
                <input type="hidden" name="export_compare_csv" value="1">
                <input type="hidden" name="compare_from" value="<?PHP= htmlspecialchars($compare_from) ?>">
                <input type="hidden" name="compare_to" value="<?PHP= htmlspecialchars($compare_to) ?>">
                <button type="submit" class="btn btn-sm btn-light">Download CSV</button>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-advanced table-bordered table-hover mb-0">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Staff ID</th>
                            <th>Main DB count</th>
                            <th>Backup DB count</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?PHP
                    $idx = 1;
                    foreach ($compare_all_summary as $s) {
                        $cls = $s['match'] ? 'compare-match' : 'compare-mismatch';
                        $status = $s['match'] ? '<span class="badge badge-success">Match</span>' : '<span class="badge badge-danger">Mismatch</span>';
                        echo '<tr class="' . $cls . '"><td>' . $idx . '</td><td>' . htmlspecialchars($s['tktno']) . '</td><td>' . (int)$s['main'] . '</td><td>' . (int)$s['backup'] . '</td><td>' . $status . '</td></tr>';
                        $idx++;
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?PHP elseif ($compare_all): ?>
    <div class="card mb-4">
        <div class="card-body">No punch records found in the selected date range for Main or Backup.</div>
    </div>
    <?PHP endif; ?>
    <?PHP if ($do_compare && !$compare_all): ?>
    <div class="card mb-4">
        <div class="card-header bg-secondary text-white">Compare: Staff ID <?PHP= htmlspecialchars($compare_staff) ?> — <span class="badge badge-success">Green = same in both</span> <span class="badge badge-danger">Red = only in one DB</span></div>
        <div class="card-body p-0">
            <div class="row no-gutters">
                <div class="col-md-6 border-right">
                    <div class="p-3 bg-light border-bottom"><strong>Main DB (rit_cisapp)</strong></div>
                    <?PHP if (!$conn_main): ?>
                    <div class="p-3 text-danger">Main DB connection failed.</div>
                    <?PHP else: ?>
                    <div class="table-responsive" style="max-height:400px;overflow:auto;">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-dark"><tr><th>#</th><th>Date</th><th>Punch time</th><th>Upload time</th><th>Machine</th></tr></thead>
                            <tbody>
                            <?PHP
                            $jc = 1;
                            foreach ($main_rows as $row) {
                                $key = $row['p_date'] . '|' . $row['flag'];
                                $cls = isset($backup_keys[$key]) ? 'compare-match' : 'compare-mismatch';
                                $pdate = !empty($row['p_date']) && $row['p_date'] !== '0000-00-00 00:00:00' ? date('d-m-Y', strtotime($row['p_date'])) : '-';
                                $pt = !empty($row['p_date']) && $row['p_date'] !== '0000-00-00 00:00:00' ? date('d-m-Y H:i:s', strtotime($row['p_date'])) : '-';
                                $ut = !empty($row['upload_dt']) && $row['upload_dt'] !== '0000-00-00 00:00:00' ? date('d-m-Y H:i:s', strtotime($row['upload_dt'])) : '-';
                                echo "<tr class=\"{$cls}\"><td>{$jc}</td><td>{$pdate}</td><td>{$pt}</td><td>{$ut}</td><td>{$row['flag']}</td></tr>";
                                $jc++;
                            }
                            if ($jc === 1) echo '<tr><td colspan="5" class="text-muted">No records in main DB</td></tr>';
                            ?>
                            </tbody>
                        </table>
                    </div>
                    <?PHP endif; ?>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light border-bottom"><strong>Backup DB (rit_cisapp_backup)</strong></div>
                    <div class="table-responsive" style="max-height:400px;overflow:auto;">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-dark"><tr><th>#</th><th>Date</th><th>Punch time</th><th>Upload time</th><th>Machine</th></tr></thead>
                            <tbody>
                            <?PHP
                            $jb = 1;
                            foreach ($backup_rows as $row) {
                                $key = $row['p_date'] . '|' . $row['flag'];
                                $cls = isset($main_keys[$key]) ? 'compare-match' : 'compare-mismatch';
                                $pdate = !empty($row['p_date']) && $row['p_date'] !== '0000-00-00 00:00:00' ? date('d-m-Y', strtotime($row['p_date'])) : '-';
                                $pt = !empty($row['p_date']) && $row['p_date'] !== '0000-00-00 00:00:00' ? date('d-m-Y H:i:s', strtotime($row['p_date'])) : '-';
                                $ut = !empty($row['upload_dt']) && $row['upload_dt'] !== '0000-00-00 00:00:00' ? date('d-m-Y H:i:s', strtotime($row['upload_dt'])) : '-';
                                echo "<tr class=\"{$cls}\"><td>{$jb}</td><td>{$pdate}</td><td>{$pt}</td><td>{$ut}</td><td>{$row['flag']}</td></tr>";
                                $jb++;
                            }
                            if ($jb === 1) echo '<tr><td colspan="5" class="text-muted">No records in backup DB</td></tr>';
                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?PHP endif; ?>

    <div class="row align-items-start">
        <!-- FILTER (fixed sidebar) -->
        <div class="col-lg-3 col-md-4 mb-4">
            <div class="filter-sidebar">
            <div class="filter-card card">
                <div class="filter-header">Filters</div>
                <div class="card-body">
                    <form method="post" id="filterForm">
                        <input type="hidden" name="date_preset" id="date_preset" value="<?PHP= htmlspecialchars($date_preset) ?>">
                        <div class="filter-section">
                            <div class="filter-section-title">Backup staging</div>
                            <div class="row mb-2">
                                <div class="col-4 pr-1"><button type="button" class="preset-btn btn-block <?PHP= $date_preset === 'today' ? 'active' : '' ?>" data-preset="today">Today</button></div>
                                <div class="col-4 px-1"><button type="button" class="preset-btn btn-block <?PHP= $date_preset === 'yesterday' ? 'active' : '' ?>" data-preset="yesterday">Yesterday</button></div>
                                <div class="col-4 pl-1"><button type="button" class="preset-btn btn-block <?PHP= $date_preset === 'last7' ? 'active' : '' ?>" data-preset="last7">Last 7d</button></div>
                            </div>
                            <div class="row">
                                <div class="col-6 pr-1"><button type="button" class="preset-btn btn-block <?PHP= $date_preset === 'last30' ? 'active' : '' ?>" data-preset="last30">Last 30d</button></div>
                                <div class="col-6 pl-1"><button type="button" class="preset-btn btn-block <?PHP= $date_preset === 'thismonth' ? 'active' : '' ?>" data-preset="thismonth">This month</button></div>
                            </div>
                        </div>
                        <div class="filter-section">
                            <div class="filter-section-title">Date range</div>
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group mb-2">
                                        <label>From</label>
                                        <input type="text" name="from_date" id="from_date" class="form-control form-control-sm" placeholder="DD-MM-YYYY HH:mm" value="<?PHP= htmlspecialchars($from) ?>">
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group mb-2">
                                        <label>To</label>
                                        <input type="text" name="to_date" id="to_date" class="form-control form-control-sm" placeholder="DD-MM-YYYY HH:mm" value="<?PHP= htmlspecialchars($to) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="filter-section">
                            <div class="filter-section-title">Staff & device</div>
                            <div class="form-group mb-2">
                                <label>Staff ID</label>
                                <input type="text" name="roll_no" class="form-control form-control-sm" placeholder="e.g. 001234" value="<?PHP= htmlspecialchars($staff) ?>">
                            </div>
                            <div class="form-group mb-0">
                                <label>Machine ID</label>
                                <input type="text" name="machine_id" class="form-control form-control-sm" placeholder="Device / flag" value="<?PHP= htmlspecialchars($machine) ?>">
                            </div>
                        </div>
                        <div class="form-group mb-0 d-flex gap-2">
                            <button type="submit" class="btn btn-search btn-block">Search</button>
                            <button type="button" class="btn btn-clear" id="btnClear">Clear</button>
                        </div>
                    </form>
                </div>
            </div>
            </div>
        </div>

        <!-- TABLE -->
        <div class="col-lg-9 col-md-8">
            <div class="result-card card">
                <div class="result-header">
                    <span>Punch records</span>
                    <?PHP if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$do_compare && ($from || $to || $staff || $machine)): ?>
                    <span class="filter-badge">Filters applied</span>
                    <?PHP endif; ?>
                </div>
                <div class="card-body table-responsive">
<?PHP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$do_compare) {

    $where = [];

    if ($from) {
        $fromSQL = date('Y-m-d H:i:s', strtotime($from));
        $where[] = "p_date >= '" . mysqli_real_escape_string($conn, $fromSQL) . "'";
    }
    if ($to) {
        $toSQL = date('Y-m-d H:i:s', strtotime($to));
        $where[] = "p_date <= '" . mysqli_real_escape_string($conn, $toSQL) . "'";
    }
    if ($staff) {
        $where[] = "tktno = '" . mysqli_real_escape_string($conn, $staff) . "'";
    }
    if ($machine) {
        $where[] = "flag = '" . mysqli_real_escape_string($conn, $machine) . "'";
    }

    $whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";

    $startTs = $from ? strtotime($from) : time();
    $endTs   = $to ? strtotime($to) : $startTs;
    $tables = [];
    for ($t = strtotime(date('Y-m-01', $startTs)); $t <= strtotime(date('Y-m-01', $endTs)); $t = strtotime('+1 month', $t)) {
        $tbl = "punchtimedetails_" . date('Y', $t) . ceil(date('m', $t) / 4);
        $tables[$tbl] = $tbl;
    }

    echo '<table class="table table-advanced table-bordered table-hover mb-0" id="resultTable">';
    echo '<thead><tr>
            <th>#</th>
            <th>Staff ID</th>
            <th>Punch time</th>
            <th>Upload time</th>
            <th>Machine</th>
          </tr></thead><tbody>';

    $i = 1;
    foreach ($tables as $tbl) {
        $q = "SELECT tktno, p_date, upload_dt, flag FROM `$tbl` $whereSQL ORDER BY p_date ASC";
        $res = @mysqli_query($conn, $q);
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $pTime = !empty($r['p_date']) && $r['p_date'] !== '0000-00-00 00:00:00'
                    ? date('d-m-Y H:i:s', strtotime($r['p_date'])) : '-';
                $uTime = !empty($r['upload_dt']) && $r['upload_dt'] !== '0000-00-00 00:00:00'
                    ? date('d-m-Y H:i:s', strtotime($r['upload_dt'])) : '-';
                echo "<tr>
                    <td>{$i}</td>
                    <td>{$r['tktno']}</td>
                    <td>{$pTime}</td>
                    <td>{$uTime}</td>
                    <td>{$r['flag']}</td>
                </tr>";
                $i++;
            }
        }
    }

    if ($i == 1) {
        echo '<tr><td colspan="5" class="no-data">No records found for the selected filters.</td></tr>';
    }
    echo '</tbody></table>';
} elseif (!$do_compare) {
    echo '<div class="no-data">Use the filters and click <strong>Search</strong> to load punch data.</div>';
}
?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/default.js"></script>
<script>
(function() {
    var now = new Date();
    function pad(n) { return n < 10 ? '0' + n : n; }
    function fmt(d) {
        return pad(d.getDate()) + '-' + pad(d.getMonth()+1) + '-' + d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    var fpFrom = flatpickr('#from_date', { enableTime: true, time_24hr: true, dateFormat: 'd-m-Y H:i', allowInput: true });
    var fpTo   = flatpickr('#to_date',   { enableTime: true, time_24hr: true, dateFormat: 'd-m-Y H:i', allowInput: true });
    flatpickr('#compare_from', { enableTime: true, time_24hr: true, dateFormat: 'd-m-Y H:i', allowInput: true });
    flatpickr('#compare_to',   { enableTime: true, time_24hr: true, dateFormat: 'd-m-Y H:i', allowInput: true });

    function setRange(fromStr, toStr) {
        $('#from_date').val(fromStr);
        $('#to_date').val(toStr);
        if (fpFrom && fpFrom.setDate) fpFrom.setDate(fromStr, false);
        if (fpTo && fpTo.setDate) fpTo.setDate(toStr || fromStr, false);
    }

    function setPresetActive(preset) {
        $('.preset-btn').removeClass('active');
        $('.preset-btn[data-preset="' + preset + '"]').addClass('active');
        $('#date_preset').val(preset);
    }

    $('.preset-btn').on('click', function() {
        var preset = $(this).data('preset');
        var fromD, toD;
        toD = new Date(now);
        if (preset === 'today') {
            fromD = new Date(now); fromD.setHours(0,0,0,0);
            setRange(fmt(fromD), fmt(toD));
        } else if (preset === 'yesterday') {
            fromD = new Date(now); fromD.setDate(fromD.getDate() - 1); fromD.setHours(0,0,0,0);
            toD = new Date(fromD); toD.setHours(23,59,59,999);
            setRange(fmt(fromD), fmt(toD));
        } else if (preset === 'last7') {
            fromD = new Date(now); fromD.setDate(fromD.getDate() - 6); fromD.setHours(0,0,0,0);
            setRange(fmt(fromD), fmt(toD));
        } else if (preset === 'last30') {
            fromD = new Date(now); fromD.setDate(fromD.getDate() - 29); fromD.setHours(0,0,0,0);
            setRange(fmt(fromD), fmt(toD));
        } else if (preset === 'thismonth') {
            fromD = new Date(now.getFullYear(), now.getMonth(), 1);
            setRange(fmt(fromD), fmt(toD));
        }
        setPresetActive(preset);
    });

    $('#from_date, #to_date').on('change', function() {
        $('#date_preset').val('');
        $('.preset-btn').removeClass('active');
    });

    $('#btnClear').on('click', function() {
        $('#filterForm').find('input[type="text"], select').val('');
        var defFrom = '<?PHP= date('d-m-Y H:i', strtotime('-2 hours')) ?>';
        $('#from_date').val(defFrom);
        $('#to_date').val('');
        if (fpFrom && fpFrom.setDate) fpFrom.setDate(defFrom, false);
        if (fpTo && fpTo.setDate) fpTo.setDate('', false);
        $('#date_preset').val('');
        $('.preset-btn').removeClass('active');
    });
})();
</script>
</body>
</html>
