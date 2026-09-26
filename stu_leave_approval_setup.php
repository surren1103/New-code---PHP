<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  $course_type_ref=$_POST['course_type'];
  if($_SESSION['check_form_submit']!=$form_reset && $course_type_ref)
  {
  $_SESSION['check_form_submit']=$form_reset;

 if($_POST['Submit']=='Update')
  {
    $r_id=$_POST['r_id'];
    $od_type=$_POST['od_type'];
    $leave_apply=$_POST['leave_apply'];



    $r_id=addslashes($r_id);
    $course_type_ref=addslashes($course_type_ref);
    $od_type=addslashes($od_type);
    $leave_apply=addslashes($leave_apply);

    if($r_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO stu_leave_setup_tb(course_type,  od_type, leave_apply_days, created_dt, created_ip, created_by ) VALUES ('$course_type_ref',   '$od_type', '$leave_apply',  '$a_user_dt', '$a_user_ip', '$a_username')");

    }
    else if(is_numeric($r_id))
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE stu_leave_setup_tb SET
    course_type= "'.$course_type_ref.'",
    od_type= "'.$od_type.'",
    leave_apply_days= "'.$leave_apply.'",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$r_id.'"');

    }
    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful',$course_type_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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


          <div class="form-group ">
              <label for="course_type" class="control-label col-sm-2">Course  <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                <select name="course_type" id="course_type" class="form-control" onchange="this.form.submit()" >
                <option value="">--Select--</option>
          	  <?PHP
              $course_type=array('U.G','P.G');
          		$ptStr=array();
              foreach($course_type as $ctype)
              {
                if($course_type_ref==$ctype)
          			{
            		echo "<option value='$ctype' selected='selected'>$ctype</option>";

                $sql_cat='SELECT * FROM stu_leave_setup_tb WHERE del=1 AND course_type="'.$ctype.'"';
            		$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
                $rows_cat = mysqli_fetch_array($result_cat);
          			$ptStr['id']=$rows_cat['id'];
          			$ptStr['course_type']=$rows_cat['course_type'];
          			$ptStr['leave_apply_days']=$rows_cat['leave_apply_days'];
          			$ptStr['od_type']=$rows_cat['od_type'];

                }
                else {
            		echo "<option value='$ctype'>$ctype</option>";
                }
              }

          		?>
                </select>
              </div>
          </div>
    <?PHP

    if($course_type_ref)
    {

    ?>



   <div class="form-group "> <label for="od_type" class="control-label col-sm-2">OD Type (, seperated) </label> <div class="col-sm-5"><input name="od_type" class="form-control" id="od_type" value="<?PHP echo $ptStr['od_type'] ?>" /><input name="r_id" type="hidden" id="r_id" value="<?PHP echo $ptStr['id'] ?>" /> </div></div>




       <div class="form-group "> <label for="leave_apply" class="control-label col-sm-2">Leave Apply Request</label> <div class="col-sm-2"><input name="leave_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="leave_apply" size="5" value="<?PHP echo stripslashes($ptStr['leave_apply_days']) ?>" /></div><label  class="control-label col-sm-1">day(s)</label></div>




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
