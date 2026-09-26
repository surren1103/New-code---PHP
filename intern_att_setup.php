<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$payroll_type_ref=1;
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

 if($_POST['Submit']=='Update')
  {
    $p_time=$_POST['p_time'];
    $l_time=$_POST['l_time'];
    $s_time=$_POST['s_time'];
    $od_type=$_POST['od_type'];
    $leave_apply=$_POST['leave_apply'];
    $defaulter_apply=$_POST['defaulter_apply'];
    $inc_lr_holiday=$_POST['inc_lr_holiday'];

    $p_time=addslashes($p_time);
    $l_time=addslashes($l_time);
    $s_time=addslashes($s_time);
    $od_type=addslashes($od_type);
    $leave_apply=addslashes($leave_apply);
    $defaulter_apply=addslashes($defaulter_apply);
    $inc_lr_holiday=addslashes($inc_lr_holiday);



    if($payroll_type_ref=='Add New Type')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO basic_setup_stuatt(permission_time,  late_time, sat_time, od_type, leave_apply_days, defaulter_apply, inc_lr_holiday, created_dt, created_ip, created_by ) VALUES ( '$p_time', '$l_time', '$s_time', '$od_type', '$leave_apply', '$defaulter_apply', '$inc_lr_holiday', '$a_user_dt', '$a_user_ip', '$a_username')");

    }
    else if(is_numeric($payroll_type_ref))
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE basic_setup_stuatt SET
    permission_time= "'.$p_time.'",
    late_time= "'.$l_time.'",
    sat_time= "'.$s_time.'",
    od_type= "'.$od_type.'",
    leave_apply_days= "'.$leave_apply.'",
    defaulter_apply= "'.$defaulter_apply.'",
    inc_lr_holiday= "'.$inc_lr_holiday.'",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$payroll_type_ref.'"');


    }
    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful',$payroll_type_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
    }
  }

}

}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


  $sql_cat='SELECT * FROM basic_setup_stuatt WHERE del=1 AND  id="'.$payroll_type_ref.'" ';
$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);

while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
{
  $id_1=$rows_cat['id'];
  $payroll_type_1=$rows_cat['payroll_type'];
  $payroll_type_1=stripslashes($payroll_type_1);

  $ptStr['permission_time']=$rows_cat['permission_time'];
  $ptStr['late_time']=$rows_cat['late_time'];
  $ptStr['sat_time']=$rows_cat['sat_time'];
  $ptStr['od_type']=$rows_cat['od_type'];
  $ptStr['leave_apply_days']=$rows_cat['leave_apply_days'];
  $ptStr['defaulter_apply']=$rows_cat['defaulter_apply'];
  $ptStr['inc_lr_holiday']=$rows_cat['inc_lr_holiday'];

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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



    <?PHP

    if($payroll_type_ref)
    {

    ?>


        <div class="form-group "><label for="l_time" class="control-label col-sm-2">Late Time <span class="text-danger">*</span> </label><div class="col-sm-2">  <input name="l_time"  onkeyup="validateamount(this)" type="text" class="form-control dtime" id="l_time" required value="<?PHP echo substr($ptStr['late_time'],0,-3) ?>" placeholder="HH:MM" /> </div></div>

        <div class="form-group ">  <label for="p_time" class="control-label col-sm-2">Permission Time <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="p_time" onkeyup="validateamount(this)" type="text" class="form-control dtime" id="p_time" required value="<?PHP echo substr($ptStr['permission_time'],0,-3) ?>" placeholder="HH:MM" />  </div></div>

        <div class="form-group ">  <label for="s_time" class="control-label col-sm-2">Saturday End Time <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="s_time" onkeyup="validateamount(this)" type="text" class="form-control dtime" id="s_time" required value="<?PHP echo substr($ptStr['sat_time'],0,-3) ?>" placeholder="HH:MM" />  </div></div>

        <div class="form-group "> <label for="od_type" class="control-label col-sm-2">OD Type (, seperated) </label> <div class="col-sm-5"><input name="od_type" class="form-control" id="od_type" value="<?PHP echo $ptStr['od_type'] ?>" /> </div></div>

        <div class="form-group " style="display:none;"> <label for="inc_lr_holiday" class="control-label col-sm-2">Include holiday in Leave Request  </label> <div class="col-sm-3"><input name="inc_lr_holiday" id="inc_lr_holiday" type="checkbox" value="1" <?PHP if($ptStr['inc_lr_holiday']==1) echo 'checked'  ?> /> Yes</div></div>



       <div class="form-group "> <label for="leave_apply" class="control-label col-sm-2">Leave Apply Request</label> <div class="col-sm-2"><input name="leave_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="leave_apply" size="5" value="<?PHP echo stripslashes($ptStr['leave_apply_days']) ?>" /></div><label  class="control-label col-sm-1">day(s)</label></div>



        <div class="form-group "> <label for="defaulter_apply" class="control-label col-sm-2">Defaulter Request</label> <div class="col-sm-2"><input name="defaulter_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="defaulter_apply" size="5" value="<?PHP echo stripslashes($ptStr['defaulter_apply']) ?>" /></div><label  class="control-label col-sm-4">Previous working day(s)</label></div>


        <div class="form-group"  id="f_status">
        <div class="col-sm-offset-2 col-sm-10">
        <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
        <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
        </div>
        </div>
<?PHP } ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
