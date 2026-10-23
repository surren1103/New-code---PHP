<?PHP
/*
 * Leave & Permission Lock: lock / unlock a payroll period for staff leave, permission and staff attendance transactions.
 * Modelled on payroll_close.php. Independent of Payroll Close (own tables; payroll status is never read or changed here).
 *
 * Authorisation = the LIVE Payroll Close rule (cis_plock_user_may_manage()): whoever may use payroll_close.php may use this screen, nobody else.
 * There is deliberately no menu row / rights row for this page; it is reached from the link on payroll_close.php.
 */
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
require_once(dirname(__FILE__) . '/leave_lock_lib.php');

$plock_db=$GLOBALS["__CIS_MYSQLI"];
// Denied before any POST / write below runs.
if(!cis_plock_user_may_manage()){
     insert_log(array('leave_lock.php','Lock','Denied',$_SERVER['REQUEST_METHOD'],$a_user_dt,$a_user_ip,$a_user_os,$a_username));
     header("location:welcome.php");
     exit;
}

$report='';
$r_month='';
$plock_ready=true;
$months=array();
try{
     $months=cis_plock_month_choices($plock_db);
}
catch(Throwable $e){
     $plock_ready=false;
     error_log('leave_lock.php: '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine());
     $report='<div class="alert alert-danger">The Leave &amp; Permission Lock tables are not available (database update 006 has not been applied). Leave, permission and attendance changes are refused until it is. Please contact the system administrator.</div>';
}

if($_SERVER['REQUEST_METHOD']=='POST'){
     if(!$plock_ready){
          // nothing can be saved; the message above is shown
     }
     else if(!cis_plock_csrf_ok()){
          $report='<div class="alert alert-danger">The form has expired. Please reload the page and try again. Nothing was saved.</div>';
          insert_log(array('leave_lock.php','Lock','Failed','csrf',$a_user_dt,$a_user_ip,$a_user_os,$a_username));
     }
     else{
          $posted_month=(isset($_POST['payroll_month']) && is_string($_POST['payroll_month'])) ? $_POST['payroll_month'] : '';
          if($posted_month!=='' && in_array($posted_month,$months,true))
               $r_month=$posted_month;
          if(isset($_POST['Submit']) && $_POST['Submit']==='Update')
          {
               if($r_month==='')
               {
                    $report='<div class="alert alert-danger">Please select a payroll month before updating.</div>';
               }
               else
               {
                    $want_lock=(isset($_POST['leave_locked']) && $_POST['leave_locked']==='1');
                    $reason=(isset($_POST['reason']) && is_string($_POST['reason'])) ? trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/','',$_POST['reason'])) : '';
                    $len=mb_strlen($reason);
                    $current=cis_plock_state($plock_db,$r_month);
                    $unlocking=(!$want_lock && $current['is_locked']==1);
                    if($len>255)
                    {
                         $report='<div class="alert alert-danger">The reason can have at most 255 characters. Nothing was saved.</div>';
                    }
                    else if($unlocking && $len<5)
                    {
                         $report='<div class="alert alert-danger">Please enter the reason for unlocking (5 to 255 characters). Nothing was saved.</div>';
                         insert_log(array('leave_lock.php','Unlock','Failed','reason required '.$r_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username));
                    }
                    else
                    {
                         $result=cis_plock_set($plock_db,$r_month,$want_lock,$reason,$a_username,$a_user_ip,$a_user_os);
                         if($result['ok'])
                         {
                              $report='<div class="alert '.($result['changed'] ? 'alert-success' : 'alert-info').'">'.htmlspecialchars($result['message'],ENT_QUOTES,'UTF-8').'</div>';
                              if($result['changed'])
                                   insert_log(array('leave_lock.php',$want_lock ? 'Lock' : 'Unlock','Successful',$r_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username));
                         }
                         else
                         {
                              $report='<div class="alert alert-danger">'.htmlspecialchars($result['message'],ENT_QUOTES,'UTF-8').'</div>';
                              insert_log(array('leave_lock.php',$want_lock ? 'Lock' : 'Unlock','Failed',$r_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username));
                         }
                    }
               }
          }
     }
}
else {
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>

  </head>
  <body>
  <section id="container" >
  <!--header start-->
  <?PHP   require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <?PHP   require('sidebar.php'); ?>
  <!--sidebar end-->
  <!--main content start-->
  <section id="main-content">
      <section class=" wrapper">
  <?PHP   echo $breadcrumb_details ?>
          <div class="row">
		<?PHP
	  if($bs_sidebar_details !='')
	  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
	  else
	  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
	   ?>
     <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
    <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
    <?PHP echo cis_plock_csrf_field(); ?>
    <div class="col-sm-12 student_container2">

      <section class="panel">
      <div class="panel-heading"><h4 style="margin:0">Leave &amp; Permission Lock</h4></div>
      <div class="panel-body">
<div class="form">

  <div class="form-group ">
    <div class="col-sm-12">
     <p class="help-block" style="margin-top:0">Locking a payroll period blocks new staff leave and permission requests, their approval, rejection and cancellation, and staff attendance entries that affect the period.
     Viewing, leave balances and existing records are not changed. This lock is independent of Payroll Close.</p>
    </div>
  </div>

  <div class="form-group ">
    <label  class="control-label col-sm-2"> Payroll Month </label>
    <div class="col-sm-3">
     <select name="payroll_month" id="payroll_month"  class="form-control" required onchange="this.form.submit()" >
       <option value="">-Select Month-</option>
     <?PHP
     foreach($months as $m_ref)
     {
          $st=cis_plock_state($plock_db,$m_ref);
          $lbl=cis_plock_month_label($m_ref).($st['is_locked']==1 ? '  (Locked)' : '');
          echo '<option value="'.htmlspecialchars($m_ref,ENT_QUOTES,'UTF-8').'"'.($m_ref===$r_month ? ' selected="selected"' : '').'>'.htmlspecialchars($lbl,ENT_QUOTES,'UTF-8').'</option>';
     }
      ?>
     </select>
  </div>
  </div>

    <?PHP if($r_month!==''){
         $cur=cis_plock_state($plock_db,$r_month);
         $starts=cis_plock_org_starts($plock_db);
         if(!$starts)$starts=array(1);
         $win=array();
         foreach($starts as $ps){ $pr=cis_plock_period_range($r_month,$ps); $win[]=date('d-m-Y',strtotime($pr[0])).' to '.date('d-m-Y',strtotime($pr[1])); }
         ?>

        <div class="form-group ">
        <label  class="control-label col-sm-2">Period</label>
        <div class="col-sm-6"><p class="form-control-static"><?PHP echo htmlspecialchars(implode('   |   ',$win),ENT_QUOTES,'UTF-8'); ?></p></div>
        </div>

        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Status
        </label>
        <div class="col-sm-6">
             <label> <input name="leave_locked" type="checkbox" value="1" <?PHP echo $cur['is_locked']==1 ? ' checked ' : ''; ?> />  Leave Locked   </label>
             <?PHP if($cur['updated_dt']!==''){ ?><p class="help-block">Last changed by <?PHP echo htmlspecialchars($cur['updated_by'],ENT_QUOTES,'UTF-8'); ?> on <?PHP echo htmlspecialchars($cur['updated_dt'],ENT_QUOTES,'UTF-8'); ?></p><?PHP } ?>
        </div>
      </div>

        <div class="form-group ">
        <label  class="control-label col-sm-2">Reason</label>
        <div class="col-sm-6">
             <textarea name="reason" class="form-control" rows="2" maxlength="255" placeholder="Required when unlocking (5 to 255 characters)"></textarea>
        </div>
      </div>

      <div class="form-group " >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Update" class="btn  btn-danger">Update</button></div>

      </div>

      <?PHP
      $hist=array();
      $hs=mysqli_prepare($plock_db,'SELECT changed_dt, action, changed_by, reason FROM att_period_lock_log WHERE lock_month=? ORDER BY id DESC LIMIT 10');
      mysqli_stmt_bind_param($hs,'s',$r_month);
      mysqli_stmt_execute($hs);
      $hr=mysqli_stmt_get_result($hs);
      while($hr && ($h=mysqli_fetch_assoc($hr)))$hist[]=$h;
      mysqli_stmt_close($hs);
      if($hist){ ?>
      <div class="form-group ">
        <label  class="control-label col-sm-2">History</label>
        <div class="col-sm-9">
        <table class="table table-bordered table-condensed" style="font-size:12px">
        <thead><tr><th>When</th><th>Action</th><th>By</th><th>Reason</th></tr></thead><tbody>
        <?PHP foreach($hist as $h){ echo '<tr><td>'.htmlspecialchars($h['changed_dt'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($h['action'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($h['changed_by'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($h['reason'],ENT_QUOTES,'UTF-8').'</td></tr>'; } ?>
        </tbody></table>
        </div>
      </div>
      <?PHP } ?>


 <?PHP
 } ?>
    </div>
    </div>
      </section>
    </div>


    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP
    echo $basic_js_details_array['basic']; ?>


  </body>
</html>
