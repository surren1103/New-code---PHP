<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

$report='';

if($_SERVER['REQUEST_METHOD']=='POST'){
     $r_payroll_month=$_POST['payroll_month'];
     if($_POST['Submit']=='Update')
     {
          $payroll_complete=$_POST['payroll_complete'];
          if($r_payroll_month)
          {
               $update_query="UPDATE staff_payroll_log SET
               payroll_complete='".$payroll_complete."',
               updated_dt='".$a_user_dt."',
               updated_ip='".$a_user_ip."',
               updated_by='".$a_username."'
               WHERE id='".$r_payroll_month."'";
               $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
               if($result){

               $affected_rows=mysqli_affected_rows($GLOBALS["__CIS_MYSQLI"]);

               if($affected_rows>0)
               {
                    $report='<div class="alert alert-success">Payroll status saved successfully.</div>';
               }
               else
               {
                    $chk_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT payroll_complete FROM staff_payroll_log WHERE id='".$r_payroll_month."'"));
                    if($chk_row)
                    $report='<div class="alert alert-info">Saved. No change made &ndash; the status was already '.($chk_row[0]==1 ? 'Completed' : 'Open').'.</div>';
                    else
                    $report='<div class="alert alert-danger">Record not found. Nothing was saved.</div>';
               }

               ///////////////Update Log////////////////
               $log_object=array($url_ref,'Close','Successful',$r_payroll_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
               insert_log($log_object);
               }
               else{
               $report='<div class="alert alert-danger">Save failed. '.htmlspecialchars(mysqli_error($GLOBALS["__CIS_MYSQLI"])).'</div>';

               ///////////////Update Log////////////////
               $log_object=array($url_ref,'Close','Failed',$r_payroll_month,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
               insert_log($log_object);
               }
          }
          else
          {
               $report='<div class="alert alert-danger">Please select a month before updating.</div>';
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-12 student_container2">

      <section class="panel">
      <div class="panel-body">
<div class="form">

  <div class="form-group ">
    <div class="col-sm-12 text-right"><a href="leave_lock.php" class="btn btn-default btn-sm">Leave &amp; Permission Lock</a></div>
  </div>

  <div class="form-group ">
    <label  class="control-label col-sm-2"> Month </label>
    <div class="col-sm-3">
     <select name="payroll_month" id="payroll_month"  class="form-control" required onchange="this.form.submit()" >
       <option value="">-Select Month-</option>
     <?PHP
     $payroll_month_ref='';
     $pc_ref='';

     $sql_month="SELECT id, payroll_month, payroll_complete FROM staff_payroll_log where del=1 AND payroll_type='Salary'  ORDER BY payroll_month DESC";
     $result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_month);
     while(($row_month=mysqli_fetch_array($result_month))!=false)
     {
     $payroll_id=$row_month['id'];
     $payroll_month=$row_month['payroll_month'];
     $payroll_complete=$row_month['payroll_complete'];

     if(ATT_MONTH_SHOW=='1')
          $mlabel=date('F Y',strtotime($payroll_month));
     else
     {
          $mlabel=date('F',strtotime($payroll_month."-1 month")).' - '.date('F Y',strtotime($payroll_month));
          if(date('m',strtotime($payroll_month))=='01')
          $mlabel=date('M y',strtotime($payroll_month."-1 month")).' - '.date('F Y',strtotime($payroll_month));
     }

     if($r_payroll_month==($payroll_id))
     {
     echo '<option value = "'.$payroll_id.'" selected="selected">'.$mlabel.'</option>';
     $payroll_month_ref=$payroll_id;
     if($payroll_complete==1)
     $pc_ref=' checked ';
     }
     else
     echo '<option value = "'.$payroll_id.'">'.$mlabel.'</option>';
     }
      ?>
     </select>


  </div>
  </div>

    <?PHP if($payroll_month_ref){
         ?>

        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Status
        </label>
        <div class="col-sm-3">
             <label> <input name="payroll_complete" type="checkbox" value="1"  <?PHP echo $pc_ref ?> />  Completed   </label>
        </div>
      </div>


      <div class="form-group " >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Update" class="btn  btn-danger">Update</button></div>

      </div>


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