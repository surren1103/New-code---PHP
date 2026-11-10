<?PHP
/*
 * Shift Groups (Staff Att. > Shift Scheduling > Shift Groups) - Monthly Staff Shift Scheduling, database update 009.
 * Create, edit, activate and deactivate shift groups; add and remove their allowed shifts; see the employees assigned to a group (read only).
 * The page is a shell: every list and every change goes through att_shift_group_more.php (rules in att_shift_group_lib.php).
 * Groups are informational for scheduling only: attendance, late marks, LOP and payroll do not read them.
 *
 * Access: the LIVE right of this page, strict - while the page has no enabled menu row only 'Global' accounts may open it.
 */
session_start();
if (empty($_SESSION['empusername_login'])) { header('location:logout'); exit; }
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');
require_once(__DIR__ . '/page_gate.php');
require_once(__DIR__ . '/leave_lock_lib.php');     // cis_plock_csrf_field()
require_once(__DIR__ . '/att_shift_group_lib.php');
require_once(__DIR__ . '/att_shift_nav.php');

if (!cis_admin_page_allowed(basename(__FILE__), true)) {
    cis_shift_audit('Access', 'Denied', array('method' => (string)($_SERVER['REQUEST_METHOD'] ?? '')), 'att_shift_group.php');
    header('location:welcome.php');
    exit;
}
$installed = cis_sgrp_installed($GLOBALS['__CIS_MYSQLI']);
insert_log(array('att_shift_group.php', 'View', 'Successful', '', $a_user_dt, cis_shift_client_ip(), $a_user_os, $a_username));
$v = @filemtime(__DIR__ . '/assets/js/att_shift_group.js') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift_group.css') . '-' . @filemtime(__DIR__ . '/assets/css/att_shift.css');
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shift Groups</title>
  <?PHP echo $basic_style_details_array['basic']; ?>
  <link rel="stylesheet" href="assets/css/att_shift.css?v=<?PHP echo $e($v); ?>">
  <link rel="stylesheet" href="assets/css/att_shift_group.css?v=<?PHP echo $e($v); ?>">
</head>
<body>
<section id="container">
  <?PHP require('header.php'); ?>
  <?PHP require('sidebar.php'); ?>
  <section id="main-content">
    <section class="wrapper">
      <div class="shm sgp" id="sgp">
        <section class="panel">
          <div class="panel-heading shm-head">
            <h4>Shift Groups</h4>
            <?PHP echo cis_shift_nav(basename(__FILE__)); ?>
            <div class="shm-tools">
              <label>Show
                <select id="sgp-status">
                  <option value="all">All groups</option>
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </label>
              <button type="button" class="btn btn-primary btn-sm" id="sgp-new"<?PHP echo $installed ? '' : ' disabled'; ?>>New group</button>
            </div>
          </div>
          <div class="panel-body">
            <p class="help-block shm-note">A shift group lists the shifts its Rotational employees may work. Groups do not change attendance, late marks, LOP or payroll.
              A shift that is in a group keeps its times and break in the Shift Master.</p>
            <?PHP if (!$installed) { ?>
            <div class="alert alert-danger" role="alert">The Shift Groups tables are not available (database update 009 has not been applied). Please contact the system administrator.</div>
            <?PHP } ?>
            <div class="alert" id="sgp-msg" role="status" aria-live="polite" hidden></div>

            <form class="form-horizontal shm-form" id="sgp-form" hidden novalidate>
              <?PHP echo cis_plock_csrf_field(); ?>
              <input type="hidden" name="id" id="g-id" value="">
              <input type="hidden" name="row_version" id="g-row-version" value="">
              <h5 id="sgp-form-title">New group</h5>
              <div class="form-group">
                <label class="control-label col-sm-2" for="g-code">Code</label>
                <div class="col-sm-3"><input class="form-control" name="group_code" id="g-code" maxlength="20" autocomplete="off" required><span class="shm-err" data-for="group_code"></span></div>
                <label class="control-label col-sm-2" for="g-name">Name</label>
                <div class="col-sm-4"><input class="form-control" name="group_name" id="g-name" maxlength="100" required><span class="shm-err" data-for="group_name"></span></div>
              </div>
              <div class="form-group">
                <label class="control-label col-sm-2" for="g-dept">Home department</label>
                <div class="col-sm-4"><select class="form-control" name="dept_id" id="g-dept"></select>
                  <span class="help-block">Optional. With a home department, only shifts available to it can be added.</span><span class="shm-err" data-for="dept_id"></span></div>
              </div>
              <div class="form-group">
                <label class="control-label col-sm-2" for="g-desc">Description</label>
                <div class="col-sm-7"><input class="form-control" name="description" id="g-desc" maxlength="255"><span class="shm-err" data-for="description"></span></div>
              </div>
              <div class="form-group">
                <div class="col-sm-offset-2 col-sm-9">
                  <button type="submit" class="btn btn-success" id="g-save">Save</button>
                  <button type="button" class="btn btn-default" id="g-cancel">Cancel</button>
                </div>
              </div>
            </form>

            <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="sgp-table">
              <thead><tr><th>Code</th><th>Name</th><th>Home department</th><th>Allowed shifts</th><th>Members today</th><th>Future assignments</th><th>Status</th><th></th></tr></thead>
              <tbody><tr><td colspan="8" class="shm-empty"><?PHP echo $installed ? 'Loading…' : 'Not available.'; ?></td></tr></tbody>
            </table></div>

            <section class="sgp-detail" id="sgp-detail" hidden>
              <div class="sgp-detail-head">
                <h5 id="d-title"></h5>
                <button type="button" class="btn btn-link btn-sm" id="d-close">Close</button>
              </div>
              <p class="sgp-detail-meta" id="d-meta"></p>
              <div class="sgp-tabs" role="tablist">
                <button type="button" role="tab" class="sgp-tab" data-tab="shifts" aria-selected="true">Allowed shifts</button>
                <button type="button" role="tab" class="sgp-tab" data-tab="members" aria-selected="false">Members</button>
                <button type="button" role="tab" class="sgp-tab" data-tab="history" aria-selected="false">History</button>
              </div>

              <div class="sgp-pane" data-pane="shifts">
                <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="d-shifts">
                  <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Start</th><th>End</th><th>Working time</th><th>Eligibility</th><th>Status</th><th>Used by patterns</th><th></th></tr></thead>
                  <tbody></tbody>
                </table></div>
                <div class="sgp-add">
                  <label for="d-add">Add active shifts</label>
                  <select class="form-control" id="d-add" multiple size="6"></select>
                  <span class="help-block">Shifts not available to the group's home department are listed but cannot be chosen.</span>
                  <button type="button" class="btn btn-primary btn-sm" id="d-add-btn">Add selected shifts</button>
                </div>
              </div>

              <div class="sgp-pane" data-pane="members" hidden>
                <div class="shm-suggest-tools">
                  <label for="d-mdate">On date</label>
                  <input type="date" class="form-control input-sm shm-date" id="d-mdate">
                  <button type="button" class="btn btn-primary btn-sm" id="d-mload">Show</button>
                </div>
                <p class="shm-sg-shown" id="d-mshown" role="status" aria-live="polite"></p>
                <div class="table-responsive"><table class="table table-bordered table-condensed shm-table" id="d-members">
                  <thead><tr><th>Staff ID</th><th>Name</th><th>Department on that date</th><th>From</th><th>To</th><th>Pattern</th></tr></thead>
                  <tbody></tbody>
                </table></div>
                <p class="help-block">Read only. Employees are assigned on Staff Working Time.</p>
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
<?PHP if ($installed) { ?><script src="assets/js/att_shift_group.js?v=<?PHP echo $e($v); ?>"></script><?PHP } ?>
</body>
</html>
