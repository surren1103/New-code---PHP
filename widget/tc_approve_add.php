<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$rfee_id="AR";
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {
  $approve_date=$_POST['approve_date'];
  $register_no=$_POST['register_no'];
  if($approve_date)
  $approve_date=date('Y-m-d',strtotime($approve_date));
  $register_no=trim(strtoupper(strtolower($register_no)));
  if($register_no)
  {
  $update_query="INSERT INTO tc_approve_tb(approve_date, register_no, created_dt, created_by, created_ip) VALUES ('$approve_date', '$register_no', '$a_user_dt', '$a_username', '$a_user_ip')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
  if($result)
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Successful',$receipt_no,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please Try later..</div>';
  }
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

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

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
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" onSubmit="return validate_form(this)">



    <div class="row"><div class="col-sm-12 student_container">
  <section class="panel">
  <header class="panel-heading">
  &nbsp;
  </header>
    <div class="col-sm-12">
  <div class="form">
   <div class="form-group ">
  <label  for="a_date" class="control-label col-sm-2">Date<span class="text-danger">*</span>
  </label>
  <div class="col-sm-3">
    <input name="approve_date" type="text" class="form-control calendar" required id="approve_date"  maxlength="10" value="<?PHP echo date('d-m-Y'); ?>"/>
  </div>
  </div>

  <div class="form-group ">
 <label  for="register_no" class="control-label col-sm-2">Roll No<span class="text-danger">*</span>
   <span class="text-info">(seperated by comma [,])</span>
 </label>
 <div class="col-sm-8">
   <textarea name="register_no"  rows="4" class="form-control" required></textarea>
 </div>
 </div>

<div class="form-group ">
<div class="col-sm-offset-2 col-sm-2 padding-tb15">
    <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
  </div>

    <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
</div>


<?PHP   echo $report ?>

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
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?>
      <script>
      $(document).ready(function() {
  $('#approve_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });
 });
      </script>
  </body>
</html>
