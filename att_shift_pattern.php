<?PHP
/*
 * Rotation Patterns (Staff Att. > Shift Scheduling > Rotation Patterns) - Monthly Staff Shift Scheduling; tables of database update 009,
 * menu row of update 009b. Create, edit, activate, deactivate and delete rotation patterns of a shift group: a cycle of 1 to 8 whole weeks
 * starting on a Monday, every day a shift of the group or a weekly off. Shows who uses a pattern (read only), a dated preview for an anchor
 * Monday and week offset, and the change history.
 * The page is a shell: every list and every change goes through att_shift_pattern_more.php (rules in att_shift_pattern_lib.php).
 * Patterns are informational for scheduling only: attendance, late marks, LOP, leave and payroll do not read them.
 *
 * Access: the LIVE right of this page, strict - while the page has no enabled menu row only 'Global' accounts may open it.
 */
session_start();
if (empty($_SESSION['empusername_login'])) { header('location:logout'); exit; }
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // cis_plock_csrf_field()
require_once(__DIR__ . '/att_shift_pattern_lib.php');
require_once(__DIR__ . '/att_shift_nav.php');

if (!cis_admin_page_allowed(basename(__FILE__), true)) {
    cis_shift_audit('Access', 'Denied', array('method' => (string)($_SERVER['REQUEST_METHOD'] ?? '')), 'att_shift_pattern.php');
    header('location:welcome.php');
    exit;
}
$installed = cis_spat_installed($GLOBALS['__CIS_MYSQLI']);
insert_log(array('att_shift_pattern.php', 'View', 'Successful', '', $a_user_dt, cis_shift_client_ip(), $a_user_os, $a_username));
$v = @filemtime(__DIR__ . '/assets/js/att_shift_pattern.js') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift_pattern.css') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift_group.css') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift.css');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$wd = array('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rotation Patterns</title>
  <?PHP echo $basic_style_details_array['basic']; ?>
  <link rel="stylesheet" href="assets/css/att_shift.css?v=<?PHP echo $e($v); ?>">
  <link rel="stylesheet" href="assets/css/att_shift_group.css?v=<?PHP echo $e($v); ?>">
  <link rel="stylesheet" href="assets/css/att_shift_pattern.css?v=<?PHP echo $e($v); ?>">
</head>
<body>
<section id="container">
  <?PHP require('header.php'); ?>
  <?PHP require('sidebar.php'); ?>
  <section id="main-content">
    <section class="wrapper">
      <div class="shm sgp spt" id="spt">
        <section class="panel">
          <div class="panel-heading shm-head">
            <h4>Rotation Patterns</h4>
            <?PHP echo cis_shift_nav(basename(__FILE__)); ?>
            <div class="shm-tools">
              <label>Group
                <select id="spt-group"><option value="">All groups</option></select>
              </label>
              <label>Show
                <select id="spt-status">
                  <option value="all">All patterns</option>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </label>
              <button type="button" class="btn btn-primary btn-sm" id="spt-new"<?PHP echo $installed ? '' : ' disabled'; ?>>New pattern</button>
            </div>
          </div>
          <div class="panel-body">
            <p class="help-block shm-note">A rotation pattern is a cycle of 1 to 8 whole weeks that starts on a Monday. Every day is one of the shift group's
              allowed shifts or a weekly off. Employees get a pattern with an anchor Monday and a week offset on their shift configuration.
              Patterns do not change attendance, late marks, LOP, leave or payroll.</p>
            <?PHP if (!$installed) { ?>
            <div class="alert alert-danger" role="alert">The Rotation Pattern tables are not available (database update 009 has not been applied). Please contact the system administrator.</div>
            <?PHP } ?>
            <div class="alert" id="spt-msg" role="status" aria-live="polite" hidden></div>

            <form class="form-horizontal shm-form" id="spt-form" hidden novalidate>
              <?PHP echo cis_plock_csrf_field(); ?>
              <input type="hidden" name="id" id="p-id" value="">
              <input type="hidden" name="row_version" id="p-row-version" value="">
              <h5 id="spt-form-title">New pattern</h5>
              <div class="form-group">
                <label class="control-label col-sm-2" for="p-code">Code</label>
                <div class="col-sm-3"><input class="form-control" name="pattern_code" id="p-code" maxlength="20" autocomplete="off" required><span class="shm-err" data-for="pattern_code"></span></div>
                <label class="control-label col-sm-2" for="p-name">Name</label>
                <div class="col-sm-4"><input class="form-control" name="pattern_name" id="p-name" maxlength="100" required><span class="shm-err" data-for="pattern_name"></span></div>
              </div>
              <div class="form-group">
                <label class="control-label col-sm-2" for="p-group">Shift group</label>
                <div class="col-sm-4"><select class="form-control" name="group_id" id="p-group" required></select><span class="shm-err" data-for="group_id"></span></div>
                <label class="control-label col-sm-2" for="p-cycle">Cycle</label>
                <div class="col-sm-3"><select class="form-control" name="cycle_days" id="p-cycle" required></select><span class="shm-err" data-for="cycle_days"></span></div>
              </div>
              <div class="spt-fill">
                <label for="p-fill">Set every day to</label>
                <select class="form-control input-sm" id="p-fill"></select>
                <button type="button" class="btn btn-default btn-sm" id="p-fill-btn">Apply</button>
                <label class="spt-fill-wo"><input type="checkbox" id="p-fill-sun" checked> except Sundays (weekly off)</label>
                <button type="button" class="btn btn-default btn-sm" id="p-copy">Copy week 1 to every week</button>
              </div>
              <div class="table-responsive"><table class="table table-bordered table-condensed shm-table spt-grid" id="p-grid">
                <thead><tr><th>Week</th><?PHP foreach ($wd as $d) echo '<th>' . $e($d) . '</th>'; ?></tr></thead>
                <tbody></tbody>
              </table></div>
              <span class="shm-err" data-for="days"></span>
              <p class="spt-summary" id="p-summary" role="status" aria-live="polite"></p>
              <p class="alert alert-warning spt-usewarn" id="p-usewarn" hidden></p>
              <div class="form-group">
                <div class="col-sm-12">
                  <button type="submit" class="btn btn-success" id="p-save">Save</button>
                  <button type="button" class="btn btn-default" id="p-cancel">Cancel</button>
                </div>
              </div>
            </form>

            <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="spt-table">
              <thead><tr><th>Code</th><th>Name</th><th>Shift group</th><th>Cycle</th><th>Shift days / weekly offs</th><th>Used today</th><th>Future assignments</th><th>Status</th><th></th></tr></thead>
              <tbody><tr><td colspan="9" class="shm-empty"><?PHP echo $installed ? 'Loading…' : 'Not available.'; ?></td></tr></tbody>
            </table></div>

            <section class="sgp-detail" id="spt-detail" hidden>
              <div class="sgp-detail-head">
                <h5 id="d-title"></h5>
                <button type="button" class="btn btn-link btn-sm" id="d-close">Close</button>
              </div>
              <p class="sgp-detail-meta" id="d-meta"></p>
              <div class="sgp-tabs" role="tablist">
                <button type="button" role="tab" class="sgp-tab" data-tab="days" aria-selected="true">Days</button>
                <button type="button" role="tab" class="sgp-tab" data-tab="preview" aria-selected="false">Preview</button>
                <button type="button" role="tab" class="sgp-tab" data-tab="usage" aria-selected="false">Usage</button>
                <button type="button" role="tab" class="sgp-tab" data-tab="history" aria-selected="false">History</button>
              </div>

              <div class="sgp-pane" data-pane="days">
                <div class="table-responsive"><table class="table table-bordered table-condensed shm-table spt-grid" id="d-days">
                  <thead><tr><th>Week</th><?PHP foreach ($wd as $d) echo '<th>' . $e($d) . '</th>'; ?></tr></thead>
                  <tbody></tbody>
                </table></div>
              </div>

              <div class="sgp-pane" data-pane="preview" hidden>
                <div class="shm-suggest-tools spt-ptools">
                  <label for="d-anchor">Anchor Monday</label>
                  <input type="date" class="form-control input-sm shm-date" id="d-anchor">
                  <label for="d-offset">Week offset</label>
                  <select class="form-control input-sm" id="d-offset"></select>
                  <label for="d-from">From</label>
                  <input type="date" class="form-control input-sm shm-date" id="d-from">
                  <label for="d-n">Days</label>
                  <select class="form-control input-sm" id="d-n"><option>14</option><option selected>28</option><option>35</option><option>42</option><option>56</option></select>
                  <button type="button" class="btn btn-primary btn-sm" id="d-pload">Show</button>
                </div>
                <p class="shm-sg-shown" id="d-pshown" role="status" aria-live="polite"></p>
                <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="d-preview">
                  <thead><tr><th>Date</th><th>Day</th><th>Pattern week</th><th>Pattern day</th><th>Assignment</th></tr></thead>
                  <tbody></tbody>
                </table></div>
                <p class="help-block">Read only. Week offset 0 starts the employee on pattern day 1 on the anchor Monday; offset 1 on day 8, and so on.</p>
              </div>

              <div class="sgp-pane" data-pane="usage" hidden>
                <p class="spt-usage-counts" id="d-ucounts"></p>
                <div class="shm-suggest-tools">
                  <label for="d-udate">On date</label>
                  <input type="date" class="form-control input-sm shm-date" id="d-udate">
                  <button type="button" class="btn btn-primary btn-sm" id="d-uload">Show</button>
                </div>
                <p class="shm-sg-shown" id="d-ushown" role="status" aria-live="polite"></p>
                <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="d-usage">
                  <thead><tr><th>Staff ID</th><th>Name</th><th>From</th><th>To</th><th>Anchor</th><th>Week offset</th></tr></thead>
                  <tbody></tbody>
                </table></div>
                <p class="help-block">Read only. Employees are given a pattern on their shift configuration.</p>
              </div>

              <div class="sgp-pane" data-pane="history" hidden>
                <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="d-history">
                  <thead><tr><th>When</th><th>By</th><th>Change</th><th>Details</th></tr></thead>
                  <tbody></tbody>
                </table></div>
              </div>
            </section>
          </div>
        </section>
      </div>
    </section>
  </section>
</section>
<?PHP echo $basic_js_details_array['basic']; ?>
<?PHP if ($installed) { ?><script src="assets/js/att_shift_pattern.js?v=<?PHP echo $e($v); ?>"></script><?PHP } ?>
</body>
</html>
