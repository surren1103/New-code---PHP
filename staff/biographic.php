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
$ref_staff_name=$row_select['staff_name'];
$ref_staff_initial=$row_select['staff_initial'];
$ref_staff_name=stripslashes($ref_staff_name).' '.stripslashes($ref_staff_initial);
if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
if($_POST['Submit']=='Update' && $st_id)
{
$staff_profile=$_POST['staff_profile'];

$staff_profile=addslashes($staff_profile);
//the submit button has been pressed
$sql_update='UPDATE  staff_profile_tb SET
staff_profile= "'.$staff_profile.'"
where id ="'.$st_id.'" ';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);

if($result)
{
////////////Update Log///////////////
$log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
insert_log($log_object);

$report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';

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
    <style>
    .shide{ display:none; }
    </style>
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

         <section class="card">
           <div class="card-body">
           <?PHP

           $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
           $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
           if(mysqli_num_rows($result_search)>0){
             $row_search=mysqli_fetch_array($result_search);
             $st_id=$row_search['id'];
             $staff_profile=$row_search['staff_profile'];
           }
         ?>
         <div class="form">
            <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >


               <div class="form-group ">
                   <label for="c_date" class="control-label col-sm-12">Biographic <span class="text-danger" >*</span></label>
                   <div class="col-sm-8"><textarea name="staff_profile" class="form-control" rows="5"  id="elm2"  ><?PHP echo stripslashes($staff_profile) ?></textarea>
                   </div>
               </div>
               <div class="form-group mt-3 mb-3"  id="f_status">
              <div class="col-sm-offset-2 col-sm-10">

                  <button class="btn btn-danger" name="Submit" type="submit" value="Update"><i class="uil uil-database  me-2"></i> Update</button>
               <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                </div>
                </div>
            </form>
            <?PHP echo $report; ?>
          </div>

       </div>
                     </section>


                      </aside>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['text_editor'];?>

  </body>
</html>
