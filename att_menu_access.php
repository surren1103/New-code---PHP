<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

   if($_POST['Submit']=='Update')
  {
 
  $m_list=$_POST['staff_list'];
  $m_type=$_POST['menu_category'];
  $m_type=addslashes($m_type);
  $m_list=addslashes($m_list);
  $sql_stf=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM `att_menu_access` WHERE menu_cat='$m_type' "));
  $m_id=$sql_stf[0];	 
	
 if($m_id=='')
  {
    $sql_query="INSERT INTO att_menu_access(menu_cat, staff_list,created_dt, created_ip, created_by) VALUES ('$m_type', '$m_list', '$a_user_dt', '$a_user_ip', '$a_username') ";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else
  {
    $sql_query='UPDATE att_menu_access SET
    menu_cat= "'.$m_type.'",
    staff_list= "'.$m_list.'", 
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$m_id.'"';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  
  if($result)
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
            <label for="menu_category" class="control-label col-sm-2">Category<span class="text-danger" >*</span></label>
            <div class="col-sm-3">
              <select name="menu_category" id="menu_category" class="form-control" onchange="this.form.submit()">
              <option value="">--Select--</option> <?PHP
              $menu_category_ref=$_REQUEST['menu_category'];
              $staff_list_ref='';
              $menu_cat=array('staff' => 'Staff', 'student' => 'Student', 'inventory' => 'Inventory', 'material' => 'Material');
              foreach($menu_cat as $cat_id => $cat_name)
              {
                if($cat_id==$menu_category_ref){
                echo '<option value="'.$cat_id.'"  selected>'.$cat_name.'</option>';
                    $sql_stf=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT staff_list FROM `att_menu_access` WHERE menu_cat='$cat_id' "));
                    $staff_list_ref=$sql_stf[0];
                }
                else
                echo '<option value="'.$cat_id.'"  >'.$cat_name.'</option>';
              }
              ?>
               </select>

            </div>
            </div>

<?PHP if($menu_category_ref){ ?>

    <div class="form-group ">
<label for="staff_list" class="control-label col-sm-2">Staff List<span class="text-danger" >*</span></label>
            <div class="col-sm-8">
              <textarea name="staff_list" id="staff_list" class="form-control" rows="5"><?PHP echo $staff_list_ref; 
              ?></textarea>

            </div> </div>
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
