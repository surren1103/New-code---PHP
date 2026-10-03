<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {
  $course_time=$_POST['course_time'];
  $course_name=$_POST['course_name'];
  $degree_name=$_POST['degree_name'];
  $degree_short_name=$_POST['degree_short_name'];
  $department_name=$_POST['department_name'];
  $department_short_name=$_POST['department_short_name'];
  $department_name_ref=$_POST['department_name_ref'];
  $year_of_start=$_POST['year_of_start'];
  $course_duration=$_POST['course_duration'];
  $total_semester=$_POST['total_semester'];
  $semester_per_year=$_POST['semester_per_year'];
  $language_paper=$_POST['language_paper'];
  $c_order=$_POST['c_order'];


  $course_time=addslashes($course_time);
  $course_name =addslashes($course_name);
  $degree_name=addslashes($degree_name);
  $degree_short_name=addslashes($degree_short_name);
  $department_name=addslashes($department_name);
  $department_name_ref=addslashes($department_name_ref);

  $department_short_name=addslashes($department_short_name);
  $year_of_start =addslashes($year_of_start);
  $course_duration=addslashes($course_duration);
  $total_semester=addslashes($total_semester);
  $semester_per_year=addslashes($semester_per_year);
  $c_order=addslashes($c_order);

  $sql_query="INSERT INTO basic_setup_course_tb( full_part_time, course_name,   degree_name, degree_short_name, course_department, department_name, department_short_name, year_of_start, course_duration, total_semester, semester_per_year, c_order, created_dt, created_ip, created_by) VALUES ( '$course_time', '$course_name',   '$degree_name', '$degree_short_name', '$department_name_ref', '$department_name',  '$department_short_name', '$year_of_start', '$course_duration', '$total_semester', '$semester_per_year', '$c_order',  '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

  if($result)
  {
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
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
                                          <label for="course_name" class="control-label col-sm-2">Course <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                     	 <select name="course_name" id="course_name" class="form-control"  >
                                            <option value="U.G">U.G</option>
                                            <option value="P.G">P.G</option>
                                            <option value="Ph.D">Ph.D</option>
                                          </select>
                                          </div>
                                      </div>

                                      <div class="form-group ">
                                          <label for="member_name" class="control-label col-sm-2">Full Time/Part Time<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                            <input name="course_time" type="radio" value="Full Time" checked="checked" />
                                              Full Time
                                              <input name="course_time" type="radio" value="Part Time" />
                                              Part Time

                                          </div>
                                      </div>

								   <div class="form-group "> <label for="degree_name" class="control-label col-sm-2">Degree <span class="text-danger">*</span> </label> <div class="col-sm-3"> <input name="degree_name" type="text" class="form-control" id="degree_name" required maxlength="255" /></div> </div>


								   <div class="form-group "> <label for="degree_short_name" class="control-label col-sm-2">Degree Short Name </label> <div class="col-sm-3"><input name="degree_short_name" type="text" class="form-control" id="degree_short_name"  maxlength="70" /> </div></div>

                   <div class="form-group ">
                    <label for="department_name" class="control-label col-sm-2"> Major <span class="text-danger">*</span></label>
                    <div class="col-sm-3"> <input name="department_name" type="text" class="form-control" id="department_name"   maxlength="155"  required/>
                    </div>
                    </div>

                    <div class="form-group ">
                     <label for="department_short_name" class="control-label col-sm-2"> Major Short Name <span class="text-danger">*</span></label>
                     <div class="col-sm-3"><input name="department_short_name" type="text" class="form-control" id="department_short_name" required maxlength="70" />
                     </div>
                     </div>
                    <div class="form-group ">
                     <label for="department_name_ref" class="control-label col-sm-2"> Department Name  </label>
                     <div class="col-sm-3"> <select name="department_name_ref" id="department_name_ref" class="form-control">
                       <option value="">--Select--</option>
              				 <?PHP

              				 			 $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Department"  AND del!=0 ORDER BY category_order ASC');
              							 while(($row_section=mysqli_fetch_array($sql_section))!=false)
              							{
              							 $s_id=$row_section['id'];
              							 $category_name=$row_section['category_name'];
              							 $category_sname=$row_section['category_sname'];

              							 echo "<option value='$s_id'>".stripslashes($category_name)."</option>";
              						 }

              				 ?>
              		     </select></div>
                     </div>

                    <div class="form-group ">
                    <label for="year_of_start" class="control-label col-sm-2">Year of Start  <span class="text-danger">*</span>  </label>
                    <div class="col-sm-3"> <input name="year_of_start" type="text" class="form-control" id="year_of_start" required maxlength="5" onkeyup="validatenumber(this)" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="course_duration" class="control-label col-sm-2"> Course Duration  (in years)  <span class="text-danger">*</span></label>
                    <div class="col-sm-3"> <input name="course_duration" type="text" class="form-control" id="course_duration" required maxlength="5" onkeyup="validatenumber(this)" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="total_semester" class="control-label col-sm-2">Total Semester  <span class="text-danger">*</span></label>
                    <div class="col-sm-3"> <input name="total_semester" type="text" class="form-control" id="total_semester" required maxlength="5" onkeyup="validatenumber(this)" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="semester_per_year" class="control-label col-sm-2">Semester Per Year  <span class="text-danger">*</span></label>
                    <div class="col-sm-3"> <input name="semester_per_year" type="text" class="form-control" id="semester_per_year" required maxlength="5" onkeyup="validatenumber(this)" />
                    </div>
                    </div>

                    <div class="form-group ">
                    <label for="c_order" class="control-label col-sm-2">Display Order  <span class="text-danger">*</span></label>
                    <div class="col-sm-3"><input name="c_order" type="text" class="form-control" id="c_order" required maxlength="5" onkeyup="validatenumber(this)" />
                    </div>
                    </div>




								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">


                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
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



   <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
