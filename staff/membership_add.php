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
    $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are added... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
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
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-12 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="card">
                       <div class="card-body">

						  <div class="form">
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >




<div class="form-group col-sm-4 mt-3  ">
<label for="organization" class="control-label col-sm-12">Organization   <span class="text-danger" >*</span></label>
<div class="col-sm-12">
<input name="organization" type="text" class="form-control" required id="organization"  maxlength="500" />
</div>
</div>

<div class="form-group col-sm-4 mt-3  ">
<label for="designation" class="control-label col-sm-12">Designation <span class="text-danger" >*</span></label>
<div class="col-sm-12"><input name="designation" type="text" class="form-control" id="designation"  maxlength="500" required />
</div>
</div>

<div class="form-group col-sm-4 mt-3  ">
<label for="validity" class="control-label col-sm-12">Validity  </label>
<div class="col-sm-12">  <input name="validity" type="text" class="form-control" id="validity"  maxlength="40"  /></div>
</div>


    <div class="form-group col-sm-12 mt-3 mb-3"  id="f_status">
                      <div class="col-sm-offset-2 col-sm-10">
                      <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Save"><i class="uil uil-database  me-2"></i>   Save  </button> &nbsp; &nbsp;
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



  </body>
</html>
