<?PHP
/*
 * Shift Master (Staff Att. > Shift Scheduling > Shift Master) - Monthly Staff Shift Scheduling, database update 008.
 * Create, edit, activate and deactivate shifts (General / Morning / Evening / Night, cross-midnight, break, department / category eligibility).
 * The page is a shell: every list and every change goes through att_shift_master_more.php (rules in att_shift_lib.php).
 * Shifts are informational for scheduling only: attendance, late marks, LOP and payroll do not read them.
 *
 * Access: the LIVE right of this page, strict - while the page has no enabled menu row only 'Global' accounts may open it.
 */
session_start();
if (empty($_SESSION['empusername_login'])) { header('location:logout'); exit; }
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // cis_plock_csrf_field()
require_once(__DIR__ . '/att_shift_lib.php');
require_once(__DIR__ . '/att_shift_nav.php');

if (!cis_admin_page_allowed(basename(__FILE__), true)) {
    cis_shift_audit('Access', 'Denied', array('method' => (string)($_SERVER['REQUEST_METHOD'] ?? '')));
    header('location:welcome.php');
    exit;
}
$installed = cis_shift_installed($GLOBALS['__CIS_MYSQLI']);
insert_log(array('att_shift_master.php', 'View', 'Successful', '', $a_user_dt, cis_shift_client_ip(), $a_user_os, $a_username));
$v = @filemtime(__DIR__ . '/assets/js/att_shift_master.js') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift.css');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shift Master</title>
  <?PHP echo $basic_style_details_array['basic']; ?>
  <link rel="stylesheet" href="assets/css/att_shift.css?v=<?PHP echo $e($v); ?>">
</head>
<body>
<section id="container">
  <?PHP require('header.php'); ?>
  <?PHP require('sidebar.php'); ?>
  <section id="main-content">
    <section class="wrapper">
      <div class="shm" id="shm">
        <section class="panel">
          <div class="panel-heading shm-head">
            <h4>Shift Master</h4>
            <?PHP echo cis_shift_nav(basename(__FILE__)); ?>
            <div class="shm-tools">
              <label>Show
                <select id="shm-status">
                  <option value="all">All shifts</option>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </label>
              <button type="button" class="btn btn-primary btn-sm" id="shm-new"<?PHP echo $installed ? '' : ' disabled'; ?>>New shift</button>
              <button type="button" class="btn btn-info btn-sm shm-btn-suggest" id="shm-suggest-open"<?PHP echo $installed ? '' : ' disabled'; ?>>Suggestions from current working times</button>
            </div>
          </div>
          <div class="panel-body">
            <p class="help-block shm-note">Shifts are used to plan schedules. They do not change attendance, late marks, LOP or payroll, which are calculated from Staff Working Time as before.
              A shift whose end time is at or before its start time ends on the next day.</p>
            <?PHP if (!$installed) { ?>
            <div class="alert alert-danger" role="alert">The Shift Master tables are not available (database update 008 has not been applied). Please contact the system administrator.</div>
            <?PHP } ?>
            <div class="alert" id="shm-msg" role="status" aria-live="polite" hidden></div>

            <form class="form-horizontal shm-form" id="shm-form" hidden novalidate>
              <?PHP echo cis_plock_csrf_field(); ?>
              <input type="hidden" name="id" id="f-id" value="">
              <input type="hidden" name="row_version" id="f-row-version" value="">
              <input type="hidden" name="source_note" id="f-source-note" value="">
              <h5 id="shm-form-title">New shift</h5>
              <div class="form-group">
                <label class="control-label col-sm-2" for="f-code">Code</label>
                <div class="col-sm-3"><input class="form-control" name="shift_code" id="f-code" maxlength="20" autocomplete="off" required><span class="shm-err" data-for="shift_code"></span></div>
                <label class="control-label col-sm-2" for="f-name">Name</label>
                <div class="col-sm-4"><input class="form-control" name="shift_name" id="f-name" maxlength="100" required><span class="shm-err" data-for="shift_name"></span></div>
              </div>
              <div class="form-group">
                <label class="control-label col-sm-2" for="f-type">Type</label>
                <div class="col-sm-3"><select class="form-control" name="shift_type" id="f-type"></select><span class="shm-err" data-for="shift_type"></span></div>
                <label class="control-label col-sm-2" for="f-color">Colour</label>
                <div class="col-sm-2"><input class="form-control" type="color" id="f-color-pick" value="#4A90D9" aria-label="Pick a colour"><input type="hidden" name="display_color" id="f-color"></div>
                <div class="col-sm-2"><label class="shm-inline"><input type="checkbox" id="f-color-none" checked> No colour</label><span class="shm-err" data-for="display_color"></span></div>
              </div>
              <div class="form-group">
                <label class="control-label col-sm-2" for="f-start">Start</label>
                <div class="col-sm-2"><input class="form-control" type="time" name="start_time" id="f-start" required><span class="shm-err" data-for="start_time"></span></div>
                <label class="control-label col-sm-1" for="f-end">End</label>
                <div class="col-sm-2"><input class="form-control" type="time" name="end_time" id="f-end" required><span class="shm-err" data-for="end_time"></span></div>
                <label class="control-label col-sm-1" for="f-break">Break</label>
                <div class="col-sm-2"><div class="input-group"><input class="form-control" type="number" min="0" max="1439" step="1" name="break_minutes" id="f-break" value="0"><span class="input-group-addon">min</span></div><span class="shm-err" data-for="break_minutes"></span></div>
              </div>
              <div class="form-group">
                <div class="col-sm-offset-2 col-sm-9"><p class="form-control-static shm-preview" id="f-preview" aria-live="polite"></p></div>
              </div>
              <div class="form-group">
                <label class="control-label col-sm-2" for="f-depts">Departments</label>
                <div class="col-sm-4"><select class="form-control" name="dept_ids[]" id="f-depts" multiple size="7"></select>
                  <span class="help-block">None selected = every department.</span><span class="shm-err" data-for="dept_ids"></span></div>
                <label class="control-label col-sm-2" for="f-cats">Staff categories</label>
                <div class="col-sm-3"><select class="form-control" name="category_ids[]" id="f-cats" multiple size="7"></select>
                  <span class="help-block">None selected = every category.</span><span class="shm-err" data-for="category_ids"></span></div>
              </div>
              <div class="form-group">
                <div class="col-sm-offset-2 col-sm-9">
                  <button type="submit" class="btn btn-success" id="f-save">Save</button>
                  <button type="button" class="btn btn-default" id="f-cancel">Cancel</button>
                </div>
              </div>
            </form>

            <section class="shm-suggest" id="shm-suggest" hidden>
              <h5>Current working times of active employees</h5>
              <p class="help-block">From Staff Working Time rows covering the reference date, active employees only. Nothing is created here: "Use" fills the form, and the shift is created only when you save it.</p>
              <div class="form-inline shm-suggest-tools">
                <label for="sg-date">Reference date</label>
                <input type="date" class="form-control input-sm shm-date" id="sg-date">
                <button type="button" class="btn btn-primary btn-sm" id="sg-load">Show</button>
                <button type="button" class="btn btn-link btn-sm" id="sg-close">Close</button>
              </div>
              <p class="shm-sg-shown" id="sg-shown" role="status" aria-live="polite"></p>
              <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="sg-table">
                <thead><tr><th>Start</th><th>End</th><th>Length</th><th>Employees</th><th>Proposed type</th><th>Notes</th><th></th></tr></thead>
                <tbody></tbody>
              </table></div>
            </section>

            <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="shm-table">
              <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Start</th><th>End</th><th>Break</th><th>Working time</th><th>Eligibility</th><th>Status</th><th></th></tr></thead>
              <tbody><tr><td colspan="10" class="shm-empty"><?PHP echo $installed ? 'Loading…' : 'Not available.'; ?></td></tr></tbody>
            </table></div>
          </div>
        </section>
      </div>
    </section>
  </section>
</section>
<?PHP echo $basic_js_details_array['basic']; ?>
<?PHP if ($installed) { ?><script src="assets/js/att_shift_master.js?v=<?PHP echo $e($v); ?>"></script><?PHP } ?>
</body>
</html>
