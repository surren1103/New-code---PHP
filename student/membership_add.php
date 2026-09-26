<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Save' && $st_id)
  {

    $organization=$_POST['organization'];
    $designation=$_POST['designation'];
    $validity=$_POST['validity'];

    $organization=addslashes($organization);
    $designation=addslashes($designation);
    $validity=addslashes($validity);


    $update_query="INSERT INTO staff_membership_tb (staff_id, organization_name, 	m_designation, m_validity, created_dt, created_ip, created_by) VALUES('$st_id', '$organization', '$designation', '$validity', '$a_user_dt', '$a_user_ip', '$a_username' )";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);

    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
    insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
    }

}

}//f5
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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >




<div class="form-group ">
<label for="organization" class="control-label col-sm-2">Organization   <span class="text-danger" >*</span></label>
<div class="col-sm-4">
<input name="organization" type="text" class="form-control" required id="organization"  maxlength="500" />
</div>
</div>

<div class="form-group ">
<label for="designation" class="control-label col-sm-2">Designation <span class="text-danger" >*</span></label>
<div class="col-sm-4"><input name="designation" type="text" class="form-control" id="designation"  maxlength="500" required />
</div>
</div>

<div class="form-group ">
<label for="validity" class="control-label col-sm-2">Validity  </label>
<div class="col-sm-4">  <input name="validity" type="text" class="form-control" id="validity"  maxlength="40"  /></div>
</div>


    <div class="form-group"  id="f_status">
                      <div class="col-sm-offset-2 col-sm-10">
                      <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Save">  Save  </button> &nbsp; &nbsp;
                    <button class="btn btn-lg btn-default" type="reset">  Reset  </button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                      </div>
          </div>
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



   <?PHP   echo $basic_js_details_array['basic'];?>



  </body>
</html>
