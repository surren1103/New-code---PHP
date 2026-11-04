<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
require_once(dirname(__FILE__) . '/att_staff_shift_cfg_lib.php');   // Shift Configuration panel + cis_scfg_after_add()

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Submit')
  {

$staff_id=$_POST['staff_id'];

$sql_validate="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$staff_id'  ORDER BY created_dt DESC";
$result_validate=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_validate);

if(mysqli_num_rows($result_validate)==0)
{

$joined_date=$_POST['joined_date'];
$staff_id=$_POST['staff_id'];
$staff_name=$_POST['staff_name'];
$staff_title=$_POST['staff_title'];

$staff_photo=$_POST['staff_photo'];
$blood_group=$_POST['blood_group'];

$d_o_b=$_POST['d_o_b'];
$qualification=$_POST['qualification'];
$mobile_1=$_POST['mobile_1'];
$mobile_2=$_POST['mobile_2'];

$email_id=$_POST['email_id'];
$permanent_address=$_POST['permanent_address'];

$door_no=$_POST['door_no'];
$street=$_POST['street'];
$post=$_POST['post'];
$taluk=$_POST['taluk'];

$district=$_POST['district'];
$state=$_POST['state'];
$country=$_POST['country'];
$pincode=$_POST['pincode'];
$staff_gender=$_POST['staff_gender'];

$job_category=$_POST['job_category'];
$job_type=$_POST['job_type'];
$salary=$_POST['salary'];
$designation=$_POST['designation'];

$hra_amount=$_POST['hra_amount'];
$allowance=$_POST['allowance'];
$pf_amount=$_POST['pf_amount'];



$staff_initial=$_POST['staff_initial'];
$religion=$_POST['religion'];
$community=$_POST['community'];
$caste=$_POST['caste'];
$b_ac_no=$_POST['b_ac_no'];
$b_ac_name=$_POST['b_ac_name'];
$b_name=$_POST['b_name'];
$b_branch=$_POST['b_branch'];
$b_ifsc=$_POST['b_ifsc'];
$t_class_type=$_POST['class_type'];
$subject_specialization=$_POST['subject_specialization'];
$pan_no=$_POST['pan_no']; 
$aadhar_no=$_POST['aadhar_no'];
$reg_no=$_POST['reg_no'];
$reg_date=$_POST['reg_date'];
$RIT_council=$_POST['RIT_council'];
$address_proof=$_POST['address_proof'];
$address_proof_id=$_POST['address_proof_id'];
$identity_proof=$_POST['identity_proof'];
$identity_proof_id=$_POST['identity_proof_id'];
$pfa_no=$_POST['pfa_no'];


if($reg_date!='')
$reg_date=date('Y-m-d',strtotime($reg_date));
else
$reg_date='';
$pan_no=addslashes($pan_no); 
$aadhar_no=addslashes($aadhar_no);
$reg_no=addslashes($reg_no);
$RIT_council=addslashes($RIT_council);
$address_proof=addslashes($address_proof);
$address_proof_id=addslashes($address_proof_id);
$identity_proof=addslashes($identity_proof);
$identity_proof_id=addslashes($identity_proof_id);


//$extra_curricular=implode(',',$t_extra_curricular);
$extra_curricular = is_array($t_extra_curricular)
    ? implode(',', array_filter($t_extra_curricular, 'is_string'))
    : '';
//$extra_skills=implode(',',$t_extra_skills);
$extra_skills = is_array($t_extra_skills)
    ? implode(',', array_map('strval', array_filter($t_extra_skills, fn($v) => $v !== null && $v !== '')))
    : '';
//$class_type=implode(',',$t_class_type);
$class_type = is_array($t_class_type)
    ? implode(',', array_map('strval', array_filter($t_class_type, fn($v) => $v !== null && $v !== '')))
    : '';
if($joined_date!='')
$joined_date=date('Y-m-d',strtotime($joined_date));
else
$joined_date='';

$staff_id=addslashes($staff_id);
$staff_name=addslashes($staff_name);
$staff_photo=addslashes($staff_photo);
$blood_group=addslashes($blood_group);
if($d_o_b!='')
$d_o_b=date('Y-m-d',strtotime($d_o_b));
else
$d_o_b='';
$qualification=addslashes($qualification);
$mobile_1=addslashes($mobile_1);
$mobile_2=addslashes($mobile_2);
$email_id=addslashes($email_id);
$permanent_address=addslashes($permanent_address);
$door_no=addslashes($door_no);
$street=addslashes($street);
$post=addslashes($post);
$taluk=addslashes($taluk);
$district=addslashes($district);
$state=addslashes($state);
$country=addslashes($country);
$pincode=addslashes($pincode);
$attendance=$_POST['attendance'];
$payroll_type=$_POST['payroll_type'];
$payroll_type=addslashes($payroll_type);
$attendance=addslashes($attendance);

$staff_initial=addslashes($staff_initial);
$religion=addslashes($religion);
$community=addslashes($community);
$caste=addslashes($caste);
$b_ac_no=addslashes($b_ac_no);
$b_ac_name=addslashes($b_ac_name);
$b_name=addslashes($b_name);
$b_branch=addslashes($b_branch);
$b_ifsc=addslashes($b_ifsc);
$pfa_no=addslashes($pfa_no);
$subject_specialization=addslashes($subject_specialization);
$designation=addslashes($designation);


$marital_status=$_POST['marital_status'];
$father_name=$_POST['father_name'];
$marital_status=addslashes($marital_status);
$father_name=addslashes($father_name);
$login_pass=generate_password(6);
$login_pin=generate_pin(4);



$insert_query="INSERT INTO staff_profile_tb(staff_id, joined_date, staff_name, staff_initial,staff_title, staff_photo, staff_gender, staff_dob, staff_bg, staff_religion, staff_community, staff_caste, mobile_1, mobile_2, email_id, permanent_address, door_no,street, post, taluk, district, state, country, pincode,  job_category, class_type,  job_type,  b_ac_no, b_ac_name, b_name, b_branch, b_ifsc, att_category, marital_status, father_name, payroll_type, pan_no,  pf_ac_no, reg_no, reg_date,aadhar_no,  address_proof, address_proof_id, identity_proof, identity_proof_id, temp_password, a_pin, created_dt, created_ip, created_by) VALUES('$staff_id', '$joined_date', '$staff_name', '$staff_initial','$staff_title', '$attach_file_1', '$staff_gender', '$d_o_b', '$blood_group', '$religion', '$community','$caste','$mobile_1', '$mobile_2', '$email_id', '$permanent_address', '$door_no', '$street', '$post', '$taluk', '$district', '$state', '$country', '$pincode',  '$job_category', '$class_type',  '$job_type', '$b_ac_no', '$b_ac_name', '$b_name', '$b_branch', '$b_ifsc', '$attendance',   '$marital_status', '$father_name', '$payroll_type', '$pan_no',  '$pfa_no', '$reg_no', '$reg_date','$aadhar_no',   '$address_proof', '$address_proof_id', '$identity_proof', '$identity_proof_id', '$login_pass', '$login_pin', '$a_user_dt', '$a_user_ip', '$a_username');";


$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $insert_query);


$sql_section='SELECT id FROM staff_profile_tb WHERE staff_id="'.$staff_id.'"  AND created_dt="'.$a_user_dt.'"  AND created_ip="'.$a_user_ip.'"  AND created_by="'.$a_username.'"  AND del=1 ORDER BY id DESC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$r_id=$row_section['id'];

///////////////Designation////////////////////
if($joined_date=='')
$joined_date=date('Y-m-d');
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_designation_tb( staff_id, department, designation, is_academic, from_date, created_dt, created_ip, created_by ) VALUES ('$r_id','$subject_specialization', '$designation', '1', '$joined_date',  '$a_user_dt', '$a_user_ip', '$a_username')");

//////////////////////////Education//////////////////////////////
$e_course_name=$_POST['e_course_name'];
$e_degree_name=$_POST['e_degree_name'];
$e_major_name=$_POST['e_major_name'];
$e_course_type=$_POST['e_course_type'];
$e_yop=$_POST['e_yop'];
$e_precentage=$_POST['e_precentage'];
$e_institution=$_POST['e_institution'];
$e_university=$_POST['e_university'];
$e_attempt=$_POST['e_attempt'];
for($e=0;$e<sizeof($e_course_name);$e++)
{
$t_course_name=addslashes($e_course_name[$e]);
$t_degree_name=addslashes($e_degree_name[$e]);
$t_major_name=addslashes($e_major_name[$e]);
$t_yop=addslashes($e_yop[$e]);
$t_precentage=addslashes($e_precentage[$e]);
$t_institution=addslashes($e_institution[$e]);
$t_university=addslashes($e_university[$e]);
$t_course_type=addslashes($e_course_type[$e]);
$t_attempt=addslashes($e_attempt[$e]);
$e_allied_label='e_allied_name_'.$e;
$e_allied_name=$_POST[$e_allied_label];
//$t_allied_name=addslashes(implode(',',$e_allied_name));
$t_allied_name=addslashes(implode(',',(array)$e_allied_name));
if($t_course_name)
{
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_education_tb( staff_id, course_name, degree_name, major_name, allied_name, course_type,  yop, precentage, institution, university, attempt, created_dt, created_ip, created_by ) VALUES ('$r_id','$t_course_name', '$t_degree_name', '$t_major_name', '$t_allied_name', '$t_course_type', '$t_yop', '$t_precentage',  '$t_institution', '$t_university', '$t_attempt',   '$a_user_dt', '$a_user_ip', '$a_username')");
}
}

//////////////////////////Experience//////////////////////////////
$ex_institution=$_POST['ex_institution'];
$ex_location=$_POST['ex_location'];
$ex_type=$_POST['ex_type'];
$ex_from_month=$_POST['ex_from_month'];
$ex_to_month=$_POST['ex_to_month'];
$ex_description=$_POST['ex_description'];
$ex_institution_type=$_POST['ex_institution_type'];
for($e=0;$e<sizeof($ex_institution);$e++)
{
$t_institution=addslashes($ex_institution[$e]);
$t_location=addslashes($ex_location[$e]);
$t_description=addslashes($ex_description[$e]);
$t_type=addslashes($ex_type[$e]);
$t_institution_type=addslashes($ex_institution_type[$e]);
if($ex_from_month[$e])
$t_from_month=date('Y-m-d',strtotime($ex_from_month[$e]));
else
$t_from_month='';
if($ex_to_month[$e])
$t_to_month=date('Y-m-d',strtotime($ex_to_month[$e]));
else
$t_to_month='';
if($t_institution)
{
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_experience_tb(staff_id, institution_type, institution, location, experience_type, from_date, to_date, description, created_dt, created_ip, created_by ) VALUES ('$r_id','$t_institution_type', '$t_institution', '$t_location', '$t_type', '$t_from_month', '$t_to_month', '$t_description',    '$a_user_dt', '$a_user_ip', '$a_username')");
}
}

//////////////////////////Extra Curricular//////////////////////////////
$extra_curricular=$_POST['extra_curricular'];
$extra_curricular_type=$_POST['extra_curricular_type'];
for($ec=0;$ec<sizeof($extra_curricular_type);$ec++)
{
$ec_activity=addslashes($extra_curricular[$ec]);
$ec_type=addslashes($extra_curricular_type[$ec]);
if($ec_activity)
{
$ec_loc_temp='extra_curricular_loc_'.$ec;
$ec_loc=$_POST[$ec_loc_temp];
//$ec_loc_list=addslashes(implode(',',$ec_loc));
$ec_loc_list = implode(',', array_map('intval', $ec_loc));
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_ecurricular_tb(staff_id, category, activity_name, activity_type, created_dt, created_ip, created_by ) VALUES ('$r_id','$ec_type', '$ec_activity', '$ec_loc_list', '$a_user_dt', '$a_user_ip', '$a_username')");
}
}





////////////Update Log///////////////

 $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Added Successfully...</div>';

////////////Shift Configuration: its own transaction AFTER the employee exists; a failure is reported, the employee stays///////////////
 if ((int)$r_id > 0) {
  $shcfg = cis_scfg_after_add($GLOBALS["__CIS_MYSQLI"], (int)$r_id, $_POST, array('user' => substr((string)$_SESSION['empusername_login'], 0, 70), 'ip' => cis_shift_client_ip(), 'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? '')), date('Y-m-d'));
  if ($shcfg['status'] !== 'none')
   $report.='<div class="alert alert-' . ($shcfg['status'] === 'saved' ? 'info' : 'warning') . ' fade in scfg-add-result">' . htmlspecialchars($shcfg['message'], ENT_QUOTES, 'UTF-8') . '</div>';
 }

}
}
else
{
////////////Update Log///////////////

 $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> Admission number Already Exist...</div>';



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
$sql_hint="SELECT * FROM staff_profile_tb WHERE del=1 ORDER BY id DESC, staff_id+0 DESC, staff_id DESC";
$result_hint=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_hint);
$row_hint=mysqli_fetch_array($result_hint);
$last_admission_no=$row_hint['staff_id'];
$admission_no_hint='<span class="r_content">Last Staff ID is <strong>'.$last_admission_no.'</strong></span>';

function generate_pin( $length = 4 ) {
$chars = "0123456789";
$password = substr( str_shuffle( $chars ), 0, $length );
if(strlen($password)==$length)
return $password;
else
generate_pin( $length );
}
function generate_password( $length = 6 ) {
$chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%&*?";
$password = substr( str_shuffle( $chars ), 0, $length );
if(strlen($password)==$length)
return $password;
else
generate_password( $length );
}

/////////////////////////////Get Edu Category////////////////////
$temp_dropdown_details=array();
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Course"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['course'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
}
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Degree"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['degree'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
}
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Major"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['major'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
}
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="University"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['university'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
}
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Course Type"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['course_type'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
}
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Experience Type"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['experience_type'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
}
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Experience Institution"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['institution_type'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
    <link rel="stylesheet" href="assets/css/att_staff_shift_cfg.css?v=<?PHP echo (int)@filemtime(__DIR__ . '/assets/css/att_staff_shift_cfg.css'); ?>">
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

                  <div class="col-sm-12">
        <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
        <div class="row">
        <?PHP ////////////////////////////////Staff Detials ////////////////////////////// ?>
        <div class="col-sm-4 student_container">
        <section class="panel">
        <header class="panel-heading">
        Staff Details </header>
        <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="staff_id" class="control-label col-sm-4">
            Staff ID    <span class="text-danger" >*</span>    </label>
        <div class="col-sm-7">
         <input name="staff_id" type="text" class="form-control" id="staff_id" maxlength="7"   required onKeyUp="validateStaffid(this)"/>
          <?PHP echo $admission_no_hint?>
        </div>
        </div>
        <div class="form-group ">
        <label class="control-label col-sm-4">
        </label>
        <div class="col-sm-3">
          <img src="img/check_availability.jpg" height="20" onClick="checkavailable()" />
        </div>
        <div class="col-sm-4" id="available_details"></div>
        </div>


        <div class="form-group ">
        <label for="staff_title" class="control-label col-sm-4">
           Title <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
          <?PHP
            $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  edu_setup_tb WHERE category="Staff Name Title"  AND del!=0 ORDER BY category_order ASC');
            $fchecked=' checked ';
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
           {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];
            $category_sname=$row_section['category_sname'];
            echo "<label><input type='radio'  name='staff_title' $fchecked value='$category_name'> ".stripslashes($category_name)."  </label> ";
            $fchecked='';
           }
           ?>
        </div>
        </div>
        <div class="form-group ">
        <label for="staff_name" class="control-label col-sm-4">
          Staff Name<span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
        <input name="staff_name" type="text" class="form-control" id="staff_name" size="20" maxlength="155" required />
        </div>
        </div>

        <div class="form-group ">
        <label  class="control-label col-sm-4">
          Initial
        </label>
        <div class="col-sm-8">
         <input name="staff_initial" type="text" class="form-control" id="staff_initial" size="10" maxlength="6" onkeyup="dodacheck(this);"/>
        </div>
        </div>

        </div>
        </div>
        </section>
        </div>

        <?PHP ////////////////////////////////Personal Details 1////////////////////////////// ?>
        <div class="col-sm-4 student_container">
        <section class="panel">
        <header class="panel-heading">
  Personal 1
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="staff_gender" class="control-label col-sm-4">
            Gender<span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
          <label>    <input name="staff_gender" type="radio" value="Male" checked="checked"  onclick="call_name_title()"/>
             Male</label>
          <label>  <input name="staff_gender" id="staff_gender" type="radio" value="Female"  onclick="call_name_title()"/>
              Female </label>
           <label>  <input name="staff_gender" type="radio" value="Transgender"  onclick="call_name_title()"/>
               Trans </label>
        </div>
        </div>

        <div class="form-group ">
        <label for="d_o_b" class="control-label col-sm-4">
           DOB
        </label>
        <div class="col-sm-7">
         <input class="form-control calendar" id="d_o_b" name="d_o_b" maxlength="20"   type="text"  />
        </div>
        </div>
        <div class="form-group ">
        <label for="blood_group" class="control-label col-sm-4">
         Blood Group
        </label>
        <div class="col-sm-7">
        <select name="blood_group" class="form-control" id="blood_group">
            <option value="">-- Select one --</option>
          <?PHP
            $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="BloodGroup"  AND del!=0 ORDER BY category_order ASC');
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
           {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];
            $category_sname=$row_section['category_sname'];

            echo "<option value='$s_id'>".stripslashes($category_name)."</option>";
           }
           ?>
          </select>
        </div>
        </div>

        <div class="form-group ">
          <label for="religion" class="control-label col-sm-4">
            Religion
          </label>
          <div class="col-sm-7">
        <select name="religion" class="form-control" id="religion">
            <option value="">-- Select one --</option>
            <?PHP
              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Religion"  AND del!=0 ORDER BY category_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
             {
              $s_id=$row_section['id'];
              $category_name=$row_section['category_name'];
              $category_sname=$row_section['category_sname'];

              echo "<option value='$s_id'>".stripslashes($category_name)."</option>";
             }
             ?>
          </select>
        </div>
        </div>
<div class="form-group ">
        <label for="community" class="control-label col-sm-4">
          Community
        </label>
        <div class="col-sm-7">
          <select name="community" class="form-control" id="community">
            <option value="">-- Select one --</option>
            <?PHP
              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Community"  AND del!=0 ORDER BY category_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
             {
              $s_id=$row_section['id'];
              $category_name=$row_section['category_name'];
              $category_sname=$row_section['category_sname'];
              echo "<option value='$s_id'>".stripslashes($category_name)."</option>";
             }
             ?>
          </select>
        </div>
        </div>
		<div class="form-group ">
        <label for="caste" class="control-label col-sm-4">
          Caste
        </label>
        <div class="col-sm-7">
          <input name="caste" type="text" class="form-control" id="caste" maxlength="70" onKeyUp="dodacheck(this);"   list="caste_list"/>
        </div>
        </div>

		<div class="form-group ">
        <label for="marital_status" class="control-label col-sm-4">
        Marital Status
        </label>
        <div class="col-sm-7">
           <label> <input name="marital_status" type="radio" id="marital_status" onclick="call_name_title()" value="Unmarried" checked="checked"/>
          Unmarried</label>
          <label>  <input name="marital_status" id="radio" type="radio" value="Married" onclick="call_name_title()" />
Married</label>
        </div>
        </div>



        </div>
        </div>
        </section>
        </div>

   <?PHP ////////////////////////////////Personal 2 ////////////////////////////// ?>
        <div class="col-sm-4 student_container">
        <section class="panel">
        <header class="panel-heading">
        Personal 2
        </header>
          <div class="col-sm-12">
        <div class="form">

		<div class="form-group ">
        <label for="father_name" class="control-label col-sm-5" id="father_name_label">
        Father's Name
        </label>
        <div class="col-sm-7">
		<input name="father_name" type="text" class="form-control" id="father_name"  maxlength="155"/>

        </div>
        </div>
        <div class="form-group ">
        <label for="mobile_1" class="control-label col-sm-5">
           Mobile1
        </label>
        <div class="col-sm-7">
         <input name="mobile_1" type="text" class="form-control" id="mobile_1" size="25" maxlength="15" onkeyup="validatephone(this)"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="mobile_2" class="control-label col-sm-5">
            Mobile2
        </label>
        <div class="col-sm-7">
        <input name="mobile_2" type="text" class="form-control" id="mobile_2" size="25" maxlength="15" onkeyup="validatephone(this)"/>
        </div>
        </div><div class="form-group ">
        <label for="email_id" class="control-label col-sm-5">
           Email
        </label>
        <div class="col-sm-7">
       <input name="email_id" type="text" class="form-control" id="email_id" size="25" maxlength="155" />
        </div>
        </div>

        </div>
        </div>
        </section>
        </div>


        </div>
        <div class="row">
        <?PHP ////////////////////////////////Job Details  ////////////////////////////// ?>
        <div class="col-sm-4 student_container">
        <section class="panel">
        <header class="panel-heading">
       Job Details
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label  for="joined_date" class="control-label col-sm-4">
           Date of Joining
        </label>
        <div class="col-sm-7">
          <input name="joined_date" type="text" class="form-control calendar" id="joined_date"  maxlength="20"  />
        </div>
        </div>

        <div class="form-group ">
        <label for="job_category" class="control-label col-sm-4">
            Category
        </label>
        <div class="col-sm-7">
         <select name="job_category" class="form-control" id="job_category"  >
            <option value="">-- Select --</option>
						<?PHP
						$sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
						$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
						while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
						{
                                                          $s_id=$row_c_academic['id'];                                                                      $category_name=$row_c_academic['category_name'];
						echo '<option value="'.$s_id.'"  >'.$category_name.'</option>';
						}
						?>
          </select>
        </div>
        </div>
        <div class="form-group ">
        <label for="subject_specialization" class="control-label col-sm-4">
        Department
        </label>
        <div class="col-sm-7">
          <select name="subject_specialization" id="subject_specialization"  class="form-control"  onchange="call_designation()"><option value="">--Select--</option>
 	  <?PHP
 		$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
 		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 		while(($row_section=mysqli_fetch_array($result_section))!=false)
 		{
 				$s_id=$row_section['id'];
 				$category_name=$row_section['name'];
 				$category_name=stripslashes($category_name);
 			echo "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
 		}
 	?>
 	  </select>
        </div>
        </div>

        <div class="form-group ">
          <label for="designation" class="control-label col-sm-4">
            Designation
          </label>
          <div class="col-sm-7" id="designation_span">
            <select name="designation" id="designation"  class="form-control"  ><option value="">--Select--</option>

  	  </select>
        </div>
        </div>

        <div class="form-group ">
        <label for="class_type" class="control-label col-sm-4">
          Levels
        </label>
        <div class="col-sm-7">
          <select name="class_type[]" id="class_type" class="form-control multiple_check"  multiple="multiple">
	  <?PHP
	$sql_c_academic='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1 ORDER BY id ASC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
	{
	$class_type=$row_c_academic['course_name'];
	echo '<option value="'.$class_type.'"  >'.$class_type.'</option>';
	}


	?>
	  </select>
        </div>
        </div>

        <div class="form-group " style="display:none;">
        <label for="job_type" class="control-label col-sm-4">
          Type
        </label>
        <div class="col-sm-7">
          <label> <input name="job_type" type="radio" value="Full Time" checked="checked" />
Full Time</label>
 <label>
<input name="job_type" type="radio" value="Part Time"/>
Part Time </label>
        </div>
        </div>

        <div class="form-group "  style="display:none;">
        <label for="payroll_type" class="control-label col-sm-4">
        Att. Type
        </label>
        <div class="col-sm-7">
         <label>   <input type="radio" value="academic" name="payroll_type" checked onclick="call_att_type('academic')" />Academic</label>
			 <label>  <input type="radio" value="fixed" name="payroll_type" onclick="call_att_type('fixed')"  />Fixed</label>
        </div>
        </div>

        <div class="form-group "  style="display:none;">
        <label for="attendance" class="control-label col-sm-4">
         Propsed In-time
        </label>
        <div class="col-sm-7">
       <select name="attendance" id="attendance" class="form-control" >
								<option value="">--Select--</option>
								<?PHP
						$attendance_type_str['academic']='<select name="attendance" id="attendance" class="input" ><option value="">--Select--</option>';
						$attendance_type_str['fixed']='<select name="attendance" id="attendance" class="input" ><option value="">--Select--</option>';

								 $sql_student="Select * from basic_attendance_setup_tb  where del=1 ORDER BY staff_category ASC ";
								$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
								while(($rows_student=mysqli_fetch_array($result_student))!=false)
								{
								$r_staff_category=$rows_student['staff_category'];
								$r_morning_in=$rows_student['morning_in'];
								$r_morning_out=$rows_student['morning_out'];
								$r_evening_in=$rows_student['evening_in'];
								$r_id=$rows_student['id'];

								$attendance_type_str['academic'].=" <option value='$r_id'>$r_staff_category (".substr($r_morning_in,0,-3)."-".substr($r_evening_in,0,-3).")</option>";
								echo " <option value='$r_id'>$r_staff_category (".substr($r_morning_in,0,-3)."-".substr($r_evening_in,0,-3).")</option>";

								}
							 $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
							 $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
							 while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
							 {
								$id_1=$rows_cat['id'];
								$payroll_type_1=$rows_cat['payroll_type'];
								$payroll_type_1=stripslashes($payroll_type_1);
								$attendance_type_str['fixed'].=" <option value='$id_1'>$payroll_type_1</option>";
							 }
								$attendance_type_str['academic'].='</select>';
								$attendance_type_str['fixed'].='</select>';

								 ?>
							</select>
        </div>
        </div>


        </div>
        </div>
        </section>
        </div>

        <?PHP //////////////////////////////// Shift Configuration (saved after the employee is created; a failure never undoes the employee) ?>
        <?PHP echo cis_scfg_profile_panel('add', 0); ?>

         <?PHP ////////////////////////////////RIT Council Reg Details ////////////////////////////// ?>
        <div class="col-sm-4 student_container">
        <section class="panel">
        <header class="panel-heading">
       AICET Registration Details
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="reg_no"  class="control-label col-sm-5">
        Reg. No.
        </label>
        <div class="col-sm-7">
          <input name="reg_no" type="text" class="form-control" id="reg_no"  maxlength="255" />
        </div>
        </div>

        <div class="form-group ">
        <label for="reg_date" class="control-label col-sm-5">
          Reg. Date <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
       <input name="reg_date" type="text" class="form-control calendar" id="reg_date"  maxlength="10"    />
        </div>
        </div>
        <div class="form-group ">
        <label for="RIT_council" class="control-label col-sm-5">
      State RIT Council
        </label>
        <div class="col-sm-7">
          <select name="RIT_council" id="RIT_council"  class="form-control"  ><option value="">--Select--</option>
 	  <?PHP
 		$sql_section='SELECT * FROM  edu_setup_tb WHERE category="RIT Council"  AND del=1 ORDER BY category_order ASC';
 		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 		while(($row_section=mysqli_fetch_array($result_section))!=false)
 		{
 				$s_id=$row_section['id'];
 				$category_name=$row_section['category_name'];
 				$category_sname=$row_section['category_sname'];
 				$category_name=stripslashes($category_name);
 				$category_sname=stripslashes($category_sname);
 			echo "<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";

 		}

 	?>
 	  </select>
        </div>
        </div>
        
        <div class="form-group ">
          <label for="aadhar_no" class="control-label col-sm-5">
              Aadhar No
          </label>
          <div class="col-sm-7">
            <input name="aadhar_no" type="text" class="form-control" id="aadhar_no" maxlength="12" />
          </div>
          </div>
        <div class="form-group ">
        <label  for="pan_no" class="control-label col-sm-5">
         PAN No.
        </label>
        <div class="col-sm-7">
          <input name="pan_no" type="text" class="form-control" id="pan_no"  maxlength="70" />
        </div>
        </div>
    <!--    <div class="form-group ">
        <label  for="address_proof" class="control-label col-sm-5">
          Address Proof
        </label>
        <div class="col-sm-7">
          <select name="address_proof" id="address_proof"  class="form-control"  ><option value="">--Select--</option>
 	  <?PHP
 		$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Address Proof"  AND del=1 ORDER BY category_order ASC';
 		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 		while(($row_section=mysqli_fetch_array($result_section))!=false)
 		{
 				$s_id=$row_section['id'];
 				$category_name=$row_section['category_name'];
 				$category_sname=$row_section['category_sname'];
 				$category_name=stripslashes($category_name);
 				$category_sname=stripslashes($category_sname);
 			echo "<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
 		}
 	?>
 	  </select>
        </div>
        </div>

        <div class="form-group ">
        <label for="address_proof_id" class="control-label col-sm-5">
          Address Proof ID
        </label>
        <div class="col-sm-7">
          <input name="address_proof_id" type="text" class="form-control" id="address_proof_id"  maxlength="70"/>
        </div>
        </div>

        <div class="form-group ">
        <label  for="identity_proof" class="control-label col-sm-5">
         Identity Proof
        </label>
        <div class="col-sm-7">
          <select name="identity_proof" id="identity_proof"  class="form-control"  ><option value="">--Select--</option>
 	  <?PHP
 		$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Identity Proof"  AND del=1 ORDER BY category_order ASC';
 		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 		while(($row_section=mysqli_fetch_array($result_section))!=false)
 		{
 				$s_id=$row_section['id'];
 				$category_name=$row_section['category_name'];
 				$category_sname=$row_section['category_sname'];
 				$category_name=stripslashes($category_name);
 				$category_sname=stripslashes($category_sname);
 			echo "<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
 		}
 	?>
 	  </select>
        </div>
        </div>

        <div class="form-group ">
        <label for="identity_proof_id" class="control-label col-sm-5">
         Identity Proof ID
        </label>
        <div class="col-sm-7">
            <input name="identity_proof_id" type="text" class="form-control" id="identity_proof_id" maxlength="70"/>
        </div>
        </div> -->

        </div>
        </div>
        </section>
        </div>

        <?PHP ////////////////////////////////Address  ////////////////////////////// ?>
        <div class="col-sm-4 student_container">
          <section class="panel">
          <header class="panel-heading">
          Permanent Address
          </header>
            <div class="col-sm-12">
          <div class="form">
          <div class="form-group ">
          <label for="door_no" class="control-label col-sm-4">
              Door No.
          </label>
          <div class="col-sm-7">
            <input name="door_no" type="text" class="form-control" id="door_no"  maxlength="155" />
          </div>
          </div>

          <div class="form-group ">
          <label for="street" class="control-label col-sm-4">
              Street
          </label>
          <div class="col-sm-7">
            <input name="street" type="text" class="form-control" id="street" maxlength="255" />
          </div>
          </div>
          <div class="form-group ">
          <label for="post" class="control-label col-sm-4">
            Post
          </label>
          <div class="col-sm-7">
          <input name="post" type="text" class="form-control" id="post" maxlength="70" />
          </div>
          </div>

          <div class="form-group ">
            <label for="taluk" class="control-label col-sm-4">
              Taluk
            </label>
            <div class="col-sm-7">
              <input name="taluk" type="text" class="form-control" id="taluk" maxlength="70" onKeyUp="dodacheck(this);"/>
          </div>
          </div>

          <div class="form-group ">
          <label for="district" class="control-label col-sm-4">
            District
          </label>
          <div class="col-sm-7">
            <input name="district" type="text" class="form-control" id="district" maxlength="70" onKeyUp="dodacheck(this);"/>
          </div>
          </div>

          <div class="form-group ">
          <label for="state" class="control-label col-sm-4">
            State
          </label>
          <div class="col-sm-7">
            <select name="state" class="form-control" id="state" >
              <option value="">-- Select one --</option>
              <option value="Andaman and Nicobar Islands">Andaman and Nicobar Islands</option>
    <option value="Andhra Pradesh">Andhra Pradesh</option>
    <option value="Arunachal Pradesh">Arunachal Pradesh</option>
    <option value="Assam">Assam</option>
    <option value="Bihar">Bihar</option>
    <option value="Chandigarh">Chandigarh</option>
    <option value="Chhattisgarh">Chhattisgarh</option>
    <option value="Dadra and Nagar Haveli">Dadra and Nagar Haveli</option>
    <option value="Daman and Diu">Daman and Diu</option>
    <option value="Delhi">Delhi</option>
    <option value="Goa">Goa</option>
    <option value="Gujarat">Gujarat</option>
    <option value="Haryana">Haryana</option>
    <option value="Himachal Pradesh">Himachal Pradesh</option>
    <option value="Jammu and Kashmir">Jammu and Kashmir</option>
    <option value="Jharkhand">Jharkhand</option>
    <option value="Karnataka">Karnataka</option>
    <option value="Kerala">Kerala</option>
    <option value="Lakshadweep">Lakshadweep</option>
    <option value="Madhya Pradesh">Madhya Pradesh</option>
    <option value="Maharashtra">Maharashtra</option>
    <option value="Manipur">Manipur</option>
    <option value="Meghalaya">Meghalaya</option>
    <option value="Mizoram">Mizoram</option>
    <option value="Nagaland">Nagaland</option>
    <option value="Odisha">Odisha</option>
    <option value="Puducherry">Puducherry</option>
    <option value="Punjab">Punjab</option>
    <option value="Rajasthan">Rajasthan</option>
    <option value="Sikkim">Sikkim</option>
    <option value="Tamil Nadu">Tamil Nadu</option>
    <option value="Telangana">Telangana</option>
    <option value="Tripura">Tripura</option>
    <option value="Uttar Pradesh">Uttar Pradesh</option>
    <option value="Uttarakhand">Uttarakhand</option>
    <option value="West Bengal">West Bengal</option>
            </select>
          </div>
          </div>

          <div class="form-group ">
          <label for="pincode" class="control-label col-sm-4">
            Pincode
          </label>
          <div class="col-sm-7">
            <input name="pincode" type="text" class="form-control" id="pincode" maxlength="6" onKeyUp="validatephone(this)"/>
          </div>
          </div>

          </div>
          </div>
          </section>
          </div>

        </div>

        <div class="row">
          <?PHP ////////////////////////////////Educational Qualification ////////////////////////////// ?>
          <div class="col-sm-12">
          <section class="panel">
          <header class="panel-heading">
         Educational Qualification
          </header>
            <div class="panel-body">
          <div class="form">
          <div class="form-group " id="profile_content"><div class="col-sm-12">
            <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="a_mySampleTable">
             <tr bgcolor="#CCCCCC">
             <td width="3%" >S.No.</td>
             <td width="10%" >Course</td>
             <td width="15%" >Degree</td>
             <td width="15%"  nowrap>Major</td>
             <td width="15%"  nowrap>Allied</td>
             <td width="15%"  nowrap>Stream</td>
      			 <td width="12%"  nowrap>YOP</td>
      			 <td width="5%"  nowrap>%</td>
      			 <td width="10%"  nowrap>Institution</td>
      			 <td width="15%"  nowrap>Board/Univ.</td>
      			  <td width="3%"  nowrap>#Attempt(s)</td>
             </tr>


   <tr>
	  <td height="30" valign="middle" nowrap="nowrap"><label>1</label></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_course_name[]" id="e_course_name[]" class="form-control edu_select" ><option value="">--Sel--</option><?PHP
echo $temp_dropdown_details['course']; ?></select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_degree_name[]" id="e_degree_name[]" class="form-control edu_select"   onchange="call_allied_subject(0)"><option value="">--Sel--</option><?PHP
echo $temp_dropdown_details['degree']; ?></select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_major_name[]" id="e_major_name[]" class="form-control edu_select"  onchange="call_allied_subject(0)"><option value="">--Sel--</option><?PHP
echo $temp_dropdown_details['major'];?></select></td>
      <td valign="middle" nowrap="nowrap"><span id="e_allied_span_0" style="display:none;"><select name="e_allied_name_0[]" id="e_allied_name_0" multiple="multiple" class="form-control multiple_check" ></select></span></td>
      <td valign="middle" nowrap="nowrap"><select name="e_course_type[]" id="e_course_type[]" class="form-control"><option value="">--Sel--</option><?PHP
echo $temp_dropdown_details['course_type'];?></select></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_yop[]" id="e_yop[]" class="form-control" type="text"  maxlength="9" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_precentage[]" id="e_precentage[]" class="form-control" type="text" maxlength="5" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_institution[]" id="e_institution[]" class="form-control edu_text" type="text"  maxlength="255" /></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_university[]" id="e_university[]" class="form-control edu_select" ><option value="">--Sel--</option><?PHP
echo $temp_dropdown_details['university']; ?></select></td>
<td valign="middle" nowrap="nowrap"><input name="e_attempt[]" id="e_attempt[]" class="form-control" type="text" maxlength="3" value="1" /></td>
      </tr>
           </table></div>

          <div class="col-sm-12 text-right">
            <input name="button3" type="button" class="btn btn-sm btn-info" onclick="a_subject_addRow()" value="+" />
          </div>
          </div>



          </div>
          </div>
          </section>
          </div>

        </div>

		<div class="row">
          <?PHP ////////////////////////////////Work Experience////////////////////////////// ?>
          <div class="col-sm-12">
          <section class="panel">
          <header class="panel-heading">
       Work Experience
          </header>
            <div class="panel-body">
          <div class="form">
          <div class="form-group " id="profile_content"><div class="col-sm-12">
            <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="ex_mySampleTable">
             <tr bgcolor="#CCCCCC">
             <td width="2%" >S.No.</td>
          <!--   <td width="10%" >Type</td>  -->
             <td width="25%" >Name</td>
             <td width="15%"  nowrap>Job Title</td>
           <!--  <td width="10%"  nowrap>Mode</td> -->
             <td width="5%"  nowrap>From</td>
			 <td width="5%"  nowrap>To</td>
			 <td width="20%"  nowrap>Description</td>
			 <td width="15%"  nowrap>Total Exp in Years</td>
			 <td width="15%"  nowrap>Attachments</td>
			 </tr>


   <tr>
	  <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
<!--	  <td valign="middle" nowrap="nowrap"><select name="ex_institution_type[]" id="ex_institution_type[]" class="form-control" ><option value="">--Sel--</option><?PHP echo $temp_dropdown_details['institution_type']; ?></select> </td> -->
	  <td valign="middle" nowrap="nowrap"><input name="ex_institution[]" id="ex_institution[]" class="form-control" type="text"  maxlength="255" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_location[]" id="ex_location[]" class="form-control" type="text"  maxlength="255" /></td>
<!--	  <td valign="middle" nowrap="nowrap"><select name="ex_type[]" id="ex_type[]" class="form-control"><?PHP echo $temp_dropdown_details['experience_type']; ?></select> </td>  -->
	  <td valign="middle" nowrap="nowrap"><input name="ex_from_month[]" id="ex_from_month_0" class="form-control calendar" type="text"  maxlength="10" onclick="displayCalendar(document.getElementById('ex_from_month_0'),'dd-mm-yyyy',this);" placeholder="dd-mm-yyyy"/></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_to_month[]" id="ex_to_month_0" class="form-control calendar" type="text"  maxlength="10" onclick="displayCalendar(document.getElementById('ex_to_month_0'),'dd-mm-yyyy',this);"  placeholder="dd-mm-yyyy"/></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_description[]" id="ex_description[]" class="form-control" type="text"  maxlength="255" /></td>
    <td></td>
<td></td>
      </tr>
           </table></div>
         <div class="col-sm-12 text-right">
            <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="ex_subject_addRow()"  value="+" />
          </div>
          </div>



          </div>
          </div>
          </section>
          </div>

        </div>


		<div class="row">
        <?PHP ////////////////////////////////Extension Activities ////////////////////////////// ?>
        <div class="col-sm-4 student_container1">
        <section class="panel">
        <header class="panel-heading">
     Extension Activities
        </header>
          <div class="col-sm-12">
        <div class="form">


<?PHP
$ec_counter=0;
$c_counter=0;
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Extra Curricular"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$sub_category=$row_section['sub_category'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$sub_category=stripslashes($sub_category);

		$sub_category_str='';
		if($sub_category)
		{
		$sub_category_str='<select name="extra_curricular_loc_'.$ec_counter.'[]"  class="form-control multiple_check" id="extra_curricular_loc_'.$ec_counter.'" multiple >';
		$sub_category_list=explode(',',$sub_category);
		foreach($sub_category_list as $scat){
		$scat=trim($scat);
		if($scat)
		$sub_category_str.="<option value='".htmlentities($scat,ENT_QUOTES)."' >".htmlentities($scat,ENT_QUOTES)."</option>";
		}
		$sub_category_str.="</select>";
		}
		else
		$sub_category_str='<input name="extra_curricular_loc_'.$ec_counter.'[]"  type="hidden">';

		echo "<div class='form-group '>
		 <div class='col-sm-4'>
        <label for='extra_curricular_$ec_counter'  title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</label></div>
        <div class='col-sm-1'>
         <label><input type='checkbox' name='extra_curricular[$ec_counter]' id='extra_curricular_$ec_counter' value='$s_id' class='form-control'>		<input name='extra_curricular_type[$ec_counter]' value='extra_curricular' type='hidden'></label></div>
        <div class='col-sm-6'>".$sub_category_str."</div>
        </div>";
		$c_counter++;
		$ec_counter++;
}
?>




        </div>
        </div>
        </section>
        </div>

        <?PHP ////////////////////////////////Add-on Skillsets ////////////////////////////// ?>
        <div class="col-sm-4 student_container1">
        <section class="panel">
        <header class="panel-heading">
       Add-on Skill Sets
        </header>
          <div class="col-sm-12">
        <div class="form">

<?PHP
$c_counter=0;
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Skills"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$sub_category=$row_section['sub_category'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$sub_category=stripslashes($sub_category);

		$sub_category_str='';
		if($sub_category)
		{
		$sub_category_str='<select name="extra_curricular_loc_'.$ec_counter.'[]"  class="multiple_check form-control" id="extra_curricular_loc_'.$ec_counter.'" multiple >';
		$sub_category_list=explode(',',$sub_category);
		foreach($sub_category_list as $scat){
		$scat=trim($scat);
		if($scat)
		$sub_category_str.="<option value='".htmlentities($scat,ENT_QUOTES)."' >".htmlentities($scat,ENT_QUOTES)."</option>";
		}
		$sub_category_str.="</select>";
		}
		else
		$sub_category_str='<input name="extra_curricular_loc_'.$ec_counter.'[]"  type="hidden">';

		echo "<div class='form-group '>
		 <div class='col-sm-4'>
      <label for='extra_curricular_$ec_counter'  title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</label></div>
        <div class='col-sm-1'>
         <label><input type='checkbox' name='extra_curricular[$ec_counter]' id='extra_curricular_$ec_counter' value='$s_id' class='form-control'>		<input name='extra_curricular_type[$ec_counter]' value='extra_skills' type='hidden'></label></div>
        <div class='col-sm-6'>".$sub_category_str."</div>
        </div>";
		$c_counter++;
		$ec_counter++;
}
?>

        </div>
        </div>
        </section>
        </div>

        <?PHP ////////////////////////////////Bank Details   ////////////////////////////// ?>
		<div class="col-sm-4 student_container1">
        <section class="panel">
        <header class="panel-heading">
       Bank Details
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="b_ac_no"  class="control-label col-sm-5">
       A/c No.
        </label>
        <div class="col-sm-7">
        <input name="b_ac_no" type="text"  class="form-control" id="b_ac_no"  maxlength="255" />
        </div>
        </div>

        <div class="form-group ">
        <label for="b_ac_name" class="control-label col-sm-5">
         A/c Name
        </label>
        <div class="col-sm-7">
      <input name="b_ac_name" type="text" class="form-control" id="b_ac_name" maxlength="70"  />
        </div>
        </div>
        <div class="form-group ">
        <label for="b_name" class="control-label col-sm-5">
      Bank Name
        </label>
        <div class="col-sm-7">

             <select name="b_name" id="b_name"  class="form-control" >
                  <option value="" >--Select--</option>
    	  <?PHP
    		$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Bank"  AND del=1 ORDER BY category_order ASC';
    		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    		while(($row_section=mysqli_fetch_array($result_section))!=false)
    		{
    				$s_id=$row_section['id'];
    				$category_name=$row_section['category_name'];
    				$category_sname=$row_section['category_sname'];
    				$category_name=stripslashes($category_name);
    				$category_sname=stripslashes($category_sname); 
    			echo "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
    		}
    	?>
    	  </select>

        </div>
        </div>

        <div class="form-group ">
        <label  for="b_branch" class="control-label col-sm-5">
         Branch
        </label>
        <div class="col-sm-7">
          <input name="b_branch" type="text" class="form-control" id="b_branch"  maxlength="70" />
        </div>
        </div>

        <div class="form-group ">
        <label for="b_ifsc" class="control-label col-sm-5">
         IFSC Code
        </label>
        <div class="col-sm-7">
        <input name="b_ifsc" type="text" class="form-control" id="b_ifsc"  maxlength="70"/>
        </div>
        </div>

        

        <div class="form-group ">
        <label  for="pfa_no" class="control-label col-sm-5">
         PF Acc.No.
        </label>
        <div class="col-sm-7">
          <input name="pfa_no" type="text" class="form-control" id="pfa_no"  maxlength="70" />
        </div>
        </div>



        </div>
        </div>
        </section>
        </div>


        </div>



        <div class="row">

          <div class="col-sm-12">
          <section class="panel">
          <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Submit">Create New Profile</button>
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
          </div>
          </section>
          </div>
        </div>
        </form>
		<textarea id="att_type_academic" style="display:none;"><?PHP echo $attendance_type_str['academic'] ?></textarea>
<textarea id="att_type_fixed" style="display:none;"><?PHP echo $attendance_type_str['fixed'] ?></textarea>


 <textarea id="e_hd_course" style="display:none;"><?PHP echo $temp_dropdown_details['course'] ?></textarea>
 <textarea id="e_hd_course_type" style="display:none;"><?PHP echo $temp_dropdown_details['course_type'] ?></textarea>
 <textarea id="e_hd_degree" style="display:none;"><?PHP echo $temp_dropdown_details['degree'] ?></textarea>
 <textarea id="e_hd_major" style="display:none;"><?PHP echo $temp_dropdown_details['major'] ?></textarea>
 <textarea id="e_hd_university" style="display:none;"><?PHP echo $temp_dropdown_details['university'] ?></textarea>
 <textarea id="e_hd_experience_type" style="display:none;"><?PHP echo $temp_dropdown_details['experience_type'] ?></textarea>
 <textarea id="e_hd_institution_type" style="display:none;"><?PHP echo $temp_dropdown_details['institution_type'] ?></textarea>
  </div>
  <?PHP   echo $report ?>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script src="staff_profile.js?v=2"></script>
   <script src="assets/js/att_staff_shift_cfg.js?v=<?PHP echo (int)@filemtime(__DIR__ . '/assets/js/att_staff_shift_cfg.js'); ?>"></script>
 <script>
      $(document).ready(function() {
        resetCalendar()
      });
  </script>

  </body>
</html>
