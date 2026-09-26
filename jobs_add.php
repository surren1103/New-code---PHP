<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['Submit']=='Save')
{
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset; 
 
$vacancy=$_POST['vacancy'];
$job_title=$_POST['job_title'];
$job_skill=$_POST['job_skill'];
$exp_year_web=$_POST['exp_year_web'];
$job_skill_web=$_POST['job_skill_web'];  
$exp_year=$_POST['exp_year'];
$job_description=$_POST['job_description']; 
$job_qualification=$_POST['job_qualification'];
$percentage=$_POST['percentage'];
$location=$_POST['location'];
$max_skills=$_POST['max_skills']; 

$job_for_temp=$_POST['job_for']; 
$job_details=$_POST['job_details']; 
$job_for=implode(',',$job_for_temp);
$job_for=addslashes($job_for);
$job_details=addslashes($job_details);
  
$vacancy=addslashes($vacancy);
$job_title=addslashes($job_title);
$job_skill=addslashes($job_skill);
$exp_year_web=addslashes($exp_year_web);
$job_skill_web=addslashes($job_skill_web); 
$job_salary=addslashes($job_salary); 
$exp_year=addslashes($exp_year);
$job_description=addslashes($job_description);
$job_qualification=addslashes($job_qualification);

$percentage=addslashes($percentage);
$location=addslashes($location);
$max_skills=addslashes($max_skills);
 

$sql="INSERT INTO job_post_tb (job_title, job_type, job_sub_type, job_skill, exp_year, job_description, job_qualification, percentage, location, vacancy, max_skills, job_skill_web, exp_year_web,  created_dt, created_ip, created_by) VALUES ('$job_title', '$job_for', '$job_details', '$job_skill', '$exp_year', '$job_description', '$job_qualification', '$percentage', '$location', '$vacancy', '$max_skills', '$job_skill_web', '$exp_year_web', '$a_user_dt', '$a_user_ip', '$a_username')";

	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);

if($result)
{ 
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$member_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$member_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

 
$sql_query="SELECT id FROM job_post_tb WHERE del=1 ORDER BY id DESC LIMIT 0,1"; 
$results=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
$rows=mysqli_fetch_array($results);
$acc_id=$rows[0];
$acc_id='APJ'.str_pad(($acc_id+1),3,'0',STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range']; ?>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->      
         <?PHP  require('sidebar.php'); ?>      
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>			 
              <div class="row">
			  <?PHP 			  
			  if($bs_sidebar_details !='')
	  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
	  else
	  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
	   ?>
     <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
			 
	  
	          <div class="col-lg-12">
				  <section class="panel">
                          <div class="panel-body"> 	
						  <div class="form">	
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
<div class="form-group ">
 <label for="username" class="control-label col-sm-2">Request ID<span class="text-danger">*</span> </label>
 <div class="col-sm-3 no-padding-right"> <?PHP echo $acc_id ?></div>
</div>
<div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job for <span class="text-danger">*</span> </label>
 <div class="col-sm-2 no-padding-right"><input type="checkbox" name="job_for[]" value="Teaching" required> Teaching <input type="checkbox" name="job_for[]" value="Non-Teaching" required> Non-Teaching</div>
 <div class="col-sm-3"><input name="job_details" type="text" id="job_details"   class="form-control" required /></div>
</div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job Title <span class="text-danger">*</span> </label>
 <div class="col-sm-5"><input name="job_title" type="text" id="job_title" maxlength="155" class="form-control" required /></div>
</div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Skills Required<span class="text-danger">*</span></label>
 <div class="col-sm-5"><input name="job_skill_web" type="text" id="job_skill_web" maxlength="250" class="form-control" required /></div>
      </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Open Positions<span class="text-danger">*</span></label>
 <div class="col-sm-1 no-padding-right"><input name="vacancy" type="text" id="vacancy" maxlength="5" onKeyUp="validatephone(this)" class="form-control" required /></div>
  </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Experience<span class="text-danger">*</span> </label>
 <div class="col-sm-1 no-padding-right"><input name="exp_year_web" type="text" id="exp_year_web" maxlength="10"  class="form-control" required /></div>
 <div class="col-sm-1">(months)</div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Job Description<span class="text-danger">*</span></label>
 <div class="col-sm-8"><textarea name="job_description" id="elm2" class="form-control" required ></textarea></div>
    </div> 
<h4>Filter Key Words </h4> 
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Qualification<span class="text-danger">*</span></label>
 <div class="col-sm-5"><textarea name="job_qualification" id="job_qualification" class="form-control"  required ></textarea></div>
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Skills<span class="text-danger">*</span></label>
 <div class="col-sm-5"><input name="job_skill" type="text" id="job_skill"  maxlength="250" class="form-control" required  /></div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Minimum No. of Skills Required<span class="text-danger">*</span> </label>
 <div class="col-sm-1 no-padding-right"><input name="max_skills" type="text" id="max_skills" maxlength="8" onKeyUp="validatephone(this)" class="form-control" required /></div> 
    </div>
	
 

 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Percentage<span class="text-danger">*</span> </label>
 <div class="col-sm-1 no-padding-right"><input name="percentage" type="text" id="percentage" maxlength="8" onKeyUp="validatephone(this)" class="form-control" required /></div> 
    </div>
 <div class="form-group ">
 <label for="username" class="control-label col-sm-2">Experience<span class="text-danger">*</span> </label>
 <div class="col-sm-1 no-padding-right"><input name="exp_year" type="text" id="exp_year" maxlength="10" onKeyUp="validatephone(this)" class="form-control" required /></div>
 <div class="col-sm-1">(months)</div> 
    </div>
<div class="form-group"  id="f_status">
     <div class="col-sm-offset-2 col-sm-10">
      <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button> 
      <button class="btn btn-default" type="reset">Reset</button>
	  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" /> 
     </div>
            </div>
  
  
  
							</form>
                          </div>
						  <?PHP  echo $report ?>
						   </div>
                   </section>
				</div> 
				 </aside>   
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

  <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['text_editor'].$basic_js_details_array['advance']; ?>

<script>
$(document).ready(function() {  
$('.job_datepicker').datepicker({startDate: "01-01-1940",   format: "dd-mm-yyyy", autoclose: true });
 });
</script>

  </body>
</html>