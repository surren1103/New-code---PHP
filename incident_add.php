<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit')
  {

$i_date=$_POST['i_date'];
$i_category=$_POST['i_category'];
$i_title=$_POST['i_title'];
$i_message=$_POST['i_message'];
$i_location=$_POST['i_location'];
$i_first_aid=$_POST['i_first_aid'];

if($i_date!='')
{
$i_date.=':00';
$i_date=date('Y-m-d H:i:s',strtotime($i_date));
}
$i_date=date('Y-m-d H:i:s',strtotime($i_date));
$i_title=addslashes($i_title);
$i_message=addslashes($i_message);
$i_location=addslashes($i_location);
$i_first_aid=addslashes($i_first_aid);

   $sql_query="INSERT INTO  incident_tb(incident_date, incident_category, incident_title, incident_details,  incident_location,first_aid_by, created_dt, created_ip, created_by) VALUES ('$i_date', '$i_category', '$i_title',  '$i_message',   '$i_location',  '$i_first_aid',  '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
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
                   		 <label for="i_title" class="control-label col-sm-2">Title  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <input name="i_title" type="text" class="form-control" maxlength="255" required/>
                   		 </div>
                    </div>
                     <div class="form-group ">
                     		<label for="i_date" class="control-label col-sm-2">Date <span class="text-danger" >*</span></label>
                     		<div class="col-sm-3">
                     		 <input name="i_date" type="text"  class="form-control dtcalendar"  id="i_date"  required value="<?PHP echo date('d-m-Y H:i'); ?>"  maxlength="16" />
                       		</div>
                       </div>

                     <div class="form-group ">
                       <label for="i_category" class="control-label col-sm-2">Department<span class="text-danger" >*</span></label>
                             <div class="col-sm-3">
							<select name="i_category" id="i_category" class="form-control" style="width:250px;"  required>
	  <option value="" >--Select--</option>
		<?PHP
		$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
		while(($row_section=mysqli_fetch_array($result_section))!=false)
		{
				$s_id=$row_section['id'];
				$category_name=$row_section['name'];
				$category_name=stripslashes($category_name);
			echo "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
			$dept_str.="<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
		}
		?>
	</select>
                                         </div>
                                      </div>
                <div class="form-group ">
				 <label for="i_location" class="control-label col-sm-2">Location </label>
				 <div class="col-sm-3"> <input name="i_location" type="text" class="form-control" size="40" maxlength="255" /></div>
					  </div>
<div class="form-group ">
				 <label for="i_first_aid" class="control-label col-sm-2">Handle by </label>
				 <div class="col-sm-3"> <input name="i_first_aid" type="text" class="form-control" size="40" maxlength="255" /></div>
					  </div>

                    <div class="form-group ">
                    <label for="i_message" class="control-label col-sm-2">Details <span class="text-danger">*</span></label>
                    <div class="col-sm-5"><textarea name="i_message" class="form-control" rows="5"  id="elm2" required></textarea>
                    </div>
                    </div>

                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">


                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'].$basic_js_details_array['text_editor'];?>
<script>
$(function() {

  $('#i_date').datetimepicker({
	format: "DD-MM-YYYY HH:mm"
    });
 });
</script>
  </body>
</html>
