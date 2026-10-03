<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs
$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];
$ref_password=$row_search['a_pin'];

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

    $old_password=$_POST['old_password'];
    $password=$_POST['password'];
    $password_confirm=$_POST['password_confirm'];

    $old_password=addslashes($old_password);
    $password=addslashes($password);
    $password_confirm=addslashes($password_confirm);

    if(is_numeric($password) && strlen($password)==4 && is_numeric($password_confirm) && strlen($password_confirm)==4){
    if(($old_password==$ref_password) && (addslashes($password)==addslashes($password_confirm)))
    {
    $sql_insert="UPDATE staff_profile_tb SET
    a_pin='$password',
    pin_change_date='$a_user_dt',
    updated_ip='$a_user_ip',
    updated_by='$ad_username'
    WHERE id='".$st_id."'";
    $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert);
    if($result)
    {
    $page_reload="go_logout";
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Password Changed... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    }
    else
    {
    $log_object=array($url_ref,'Update','Incorrect Password',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Incorrect Password... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    }
    else
    {
    $log_object=array($url_ref,'Update','Incorrect Password',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong>Password Should be numeric & equal to 4 digit... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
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

  <body data-layout="horizontal" data-topbar="dark" >

    <!-- <body data-layout="horizontal"> -->

    <!-- Begin page -->
    <div id="layout-wrapper">

      <!--header start-->
      <?PHP     require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <!--<?PHP    /* require('sidebar.php'); */?>-->
      <!--sidebar end-->
      <!--main content start-->
     <div class="hori-overlay"></div>
    


        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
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

                  <div class="col-lg-12"><section class="card">
                       <div class="card-body">

						  <div class="form">
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupform1" method="post" >




<div class="form-group col-sm-3 mt-3 ">
<label for="old_password" class="control-label col-sm-12">Old Pin   <span class="text-danger" >*</span></label>
<div class="col-sm-12">
  <input name="old_password" type="password" class="form-control" id="old_password"  maxlength="4" required/>
</div>
<div class="col-sm-4 status">
</div>
</div>

<div class="form-group col-sm-3 mt-3 ">
<label for="password" class="control-label col-sm-12">New Pin <span class="text-danger" >*</span></label>
<div class="col-sm-12"><input name="password" type="password" class="form-control" id="password"   maxlength="4" required/>
</div>
<div class="col-sm-4 status">
  <div class="password-meter"> <div class="password-meter-message">&nbsp;</div> <div class="password-meter-bg"> <div class="password-meter-bar"></div> </div> </div>
</div>
</div>

<div class="form-group col-sm-3 mt-3 ">
<label for="password_confirm" class="control-label col-sm-12">Re-Pin <span class="text-danger" >*</span> </label>
<div class="col-sm-12"><input name="password_confirm" type="password" class="form-control" id="password_confirm" required maxlength="4"/>  </div>
<div class="col-sm-4 status">
</div>
</div>

<div class="form-group col-sm-3 mt-3 ">
<label class="control-label col-sm-12"> </label>
<div class="col-sm-12 text-default">
<strong>Note:</strong> Passwords must be 4 digit.
</div>
</div>


    <div class="form-group mt-3  mb-3"  id="f_status">
                      <div class="col-sm-offset-2 col-sm-10">
                      <button class="btn btn-lg btn-primary" name="Submit" type="submit" value="Save"><i class="uil uil-database  me-2"></i>   Save  </button> &nbsp; &nbsp;
                    <button class="btn btn-lg btn-secondary" type="reset"><i class="uil uil-refresh  me-2"></i>   Reset  </button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                      </div>
          </div>
  </form>
         </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'];?>


   <script id="demo" type="text/javascript">
   $(document).ready(function() {
   	// validate signup form on keyup and submit

   	var validator = $("#signupform1").validate({
   		rules: {
   		  old_password: {
   				required: true,
   				digits: true
   			},
   			password: {
   				required: true,
   				minlength: 4,
   				digits: true
   			},
   			password_confirm: {
   				required: true,
   				equalTo: "#password",
   				digits: true
   			}
   		},
   		messages: {

   		   old_password: {
   				required: "Enter your old password",
   				digits: "Please enter only digits"
   			},

   			 password: {
   				required: "Enter your password",
   				digits: "Please enter only digits",
   				minlength: jQuery.format("Enter at least {0} characters")
   			},

   			password_confirm: {
   				required: "Repeat your password",
   				digits: "Please enter only digits",
   				minlength: jQuery.format("Enter at least {0} characters"),
   				equalTo: "Enter the same password as above"
   			}
   		},
   		// the errorPlacement has to take the table layout into account
   		errorPlacement: function(error, element) {
   			error.prependTo( element.parent().next() );
   		},
   		// specifying a submitHandler prevents the default submit, good for the demo

   		// set this class to error-labels to indicate valid fields
   		success: function(label) {
   			// set &nbsp; as text for IE
   			label.html("&nbsp;").addClass("checked");
   		}
   	});




   });
   </script>

  </body>
</html>
