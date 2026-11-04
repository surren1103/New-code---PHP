<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', dirname(__FILE__) . '/error_log.txt');

$widget_path = dirname(__FILE__) . '/widget.php';
if (!file_exists($widget_path)) {
    die('Error: widget.php not found at ' . $widget_path);
}
include($widget_path);
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

// Helper function: represent an empty/unset date the way this table's
// existing 450+ rows already store one. joined_date, staff_dob,
// quarters_date, releaving_date, appoi_order_date and reg_validity are all
// NOT NULL with no default, so returning SQL NULL here fails outright.
// '' is accepted by the DB (and stored as 0000-00-00, matching existing
// data) even under a NO_ZERO_DATE sql_mode that rejects the literal
// '0000-00-00' string directly - verified against this schema.
function handle_date($date_value) {
    if (empty($date_value) || $date_value == '' || $date_value == '0000-00-00') {
        return "''";
    }
    return "'" . $date_value . "'";
}

if($_SERVER['REQUEST_METHOD']=='POST')
{

  $form_reset=$_POST['form_reset'];

  if($_SESSION['check_form_submit']!=$form_reset)
  {

  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {

  $staff_id=$_POST['staff_id'];
  $s_id=$_POST['st_id'];


  $staff_id=addslashes($staff_id);
  $s_id=addslashes($s_id);
  if($staff_id  && $s_id)
  {
  $sql_validate="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$staff_id' AND id!='$s_id'  ORDER BY created_dt DESC";
  $result_validate=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_validate);
  if(mysqli_num_rows($result_validate)==0)
  {$attach_condition1 = $_FILES['releaving_attachment']['name'];
  /*********************Upload Condition One*********************/
  if( $attach_condition1 !="")
  {
  $path_info = pathinfo($_FILES['releaving_attachment']['name']);
  // remove escape characters from $_POST array
  $fileSize = $_FILES['releaving_attachment']['size'];
  $fileSize= $fileSize/1024;
  if($fileSize<4120)
  {
  if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg','png','pdf','doc','docx')))//array('jpeg','gif','jpg')
  {
  //  die ("Cannot Upload This Type of File:: Only MS Word Format");
  $insert_count="1";

  $report = "<div id='bottom_error_message'><p class='wrong'>Please Upload  PNG,JPEG,GIF,PDF, DOC, DOCX Formats...</p></div>";
  	$report_top = "<p class='top_wrong'>Please Upload  PNG,JPEG,GIF,PDF, DOC, DOCX Formats...</p>";


  }else{

  // remove escape characters from $_POST array
  $fileName = $_FILES['releaving_attachment']['name'];
  $tmpName  = $_FILES['releaving_attachment']['tmp_name'];
  $fileSize = $_FILES['releaving_attachment']['size'];
  $fileType = $_FILES['releaving_attachment']['type'];

  $fp      = fopen($tmpName, 'r');
  $content = fread($fp, filesize($tmpName));
  $content = addslashes($content);
  fclose($fp);

  //if(!get_magic_quotes_gpc())
  {
  $fileName = cis_safe_upload_filename($fileName);
  $fileName = addslashes($fileName);
  }
  //generate random number
  $random_digit=rand(0000,9999);
  $new_file_name=$random_digit.$fileName;
  //echo "New_file_name".$new_file_name;
  $path= "files/staff_documents/".$new_file_name;

  // ***********************************
  //if(copy($HTTP_POST_FILES['p_picture']['tmp_name'], $path))
  if(copy($_FILES['releaving_attachment']['tmp_name'], $path))
  { }
  else
  {
  echo "Error";
  }
  }//else condition for jpeg document file
  $releaving_attachment_link =str_replace(" ","%20",$new_file_name);


  }else
  {
  $insert_count="1";

  $report = "<div id='bottom_error_message'><p class='wrong'>Image Size Must be less than 5 MB...</p></div>";
  	$report_top = "<p class='top_wrong'>Image Size Must be less than 5 MB...</p>";

  }
  }
  else
  {
  $releaving_attachment_link=$_POST['hd_releaving_attachment'];
  }




  $releaving_date=$_POST['releaving_date'];
  $releaving_info=$_POST['releaving_info'];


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
  $landline_no=$_POST['landline_no'];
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
  $communication_address=$_POST['communication_address'];
  $c_quarters_date=$_POST['quarters_date'];
  $c_door_no=$_POST['c_door_no'];
  $c_street=$_POST['c_street'];
  $c_post=$_POST['c_post'];
  $c_taluk=$_POST['c_taluk'];
  $c_district=$_POST['c_district'];
  $c_state=$_POST['c_state'];
  $c_country=$_POST['c_country'];
  $c_pincode=$_POST['c_pincode'];
  $staff_gender=$_POST['staff_gender'];
  $unit_type=$_POST['unit_type'];
  $atten_auth = isset($_POST['atten_auth']) && $_POST['atten_auth'] !== ''
      ? (int)$_POST['atten_auth']
      : 0;

  $job_category=$_POST['job_category'];
  $job_type=$_POST['job_type'];


  $staff_initial=$_POST['staff_initial'];
  $staff_old_id=$_POST['staff_old_id'];
  $staff_bio_id=$_POST['staff_bio_id'];
  $religion=$_POST['religion'];
  $community=$_POST['community'];
  $caste=$_POST['caste'];


  $b_ac_no=$_POST['b_ac_no'];
  $b_ac_name=$_POST['b_ac_name'];
  $b_name=$_POST['b_name'];
  $b_branch=$_POST['b_branch'];
  $b_ifsc=$_POST['b_ifsc'];
  $attendance=$_POST['attendance'];
  $payroll_type=$_POST['payroll_type'];
  $t_class_type=$_POST['class_type'];
  $t_language_known=$_POST['language_known'];
  $pan_no=$_POST['pan_no'];
  $appoi_order_no=$_POST['appoi_order_no'];
  $appoi_order_date=$_POST['appoi_order_date'];
  $pre_app_no=$_POST['pre_app_no'];
  $pre_reliv_no=$_POST['pre_reliv_no'];
  $pre_exp_no=$_POST['pre_exp_no'];  
  $reg_validity=$_POST['reg_validity'];
  $aadhar_no=$_POST['aadhar_no'];
  $passport_no=$_POST['passport_no'];
  $driving_lic=$_POST['driving_lic'];
  $voter_id=$_POST['voter_id'];
  $eb_proof=$_POST['eb_proof'];
  $rental_agree=$_POST['rental_agree'];
  $pvt_clinic_name=$_POST['pvt_clinic_name'];
  $pvt_clinic_city=$_POST['pvt_clinic_city'];
  $pvt_clinic_remarks=$_POST['pvt_clinic_remarks'];
  $salary_1=$_POST['salary_1'];

  
  $pfa_no=$_POST['pfa_no'];
  // $language_known=implode(',',$t_language_known);
  // $class_type=implode(',',$t_class_type);
  $language_known = is_array($t_language_known) ? implode(',', $t_language_known) : '';

$class_type = is_array($t_class_type) ? implode(',', $t_class_type) : '';
  if($joined_date!='')
  $joined_date=date('Y-m-d',strtotime($joined_date));
  
  if($reg_validity!='')
  $reg_validity=date('Y-m-d',strtotime($reg_validity));
  // else keep as empty string - will be converted to NULL in SQL
  
  if($appoi_order_date!='')
  $appoi_order_date=date('Y-m-d',strtotime($appoi_order_date));
  // else keep as empty string - will be converted to NULL in SQL
  $pan_no=addslashes($pan_no);
  $appoi_order_no=addslashes($appoi_order_no);
  $pre_app_no=addslashes($pre_app_no);
  $pre_reliv_no=addslashes($pre_reliv_no);
  $pre_exp_no=addslashes($pre_exp_no);
$aadhar_no=addslashes($aadhar_no);
$passport_no=addslashes($passport_no);
$driving_lic=addslashes($driving_lic);
$voter_id=addslashes($voter_id);
$eb_proof=addslashes($eb_proof);
$rental_agree=addslashes($rental_agree);
$pvt_clinic_name=addslashes($pvt_clinic_name);
$pvt_clinic_city=addslashes($pvt_clinic_city);
$pvt_clinic_remarks=addslashes($pvt_clinic_remarks);
$salary_1=addslashes($salary_1);

  if($releaving_date!='')
  $releaving_date=date('Y-m-d',strtotime($releaving_date));
  $releaving_info=addslashes($releaving_info);
  $staff_id=addslashes($staff_id);
  $staff_name=addslashes($staff_name);
  $staff_photo=addslashes($staff_photo);
  $blood_group=addslashes($blood_group);
  if($d_o_b!='')
  $d_o_b=date('Y-m-d',strtotime($d_o_b));
  $qualification=addslashes($qualification);
  $mobile_1=addslashes($mobile_1);
  $mobile_2=addslashes($mobile_2);
  $landline_no=addslashes($landline_no);  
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
  $communication_address=addslashes($communication_address);
    if($c_quarters_date!='')
  $c_quarters_date=date('Y-m-d',strtotime($c_quarters_date));
//  $c_quarters=addslashes($c_quarters);
  $c_door_no=addslashes($c_door_no);
  $c_street=addslashes($c_street);
  $c_post=addslashes($c_post);
  $c_taluk=addslashes($c_taluk);
  $c_district=addslashes($c_district);
  $c_state=addslashes($c_state);
  $c_country=addslashes($c_country);
  $c_pincode=addslashes($c_pincode);
  $staff_initial=addslashes($staff_initial);
  $staff_old_id=addslashes($staff_old_id);
  $staff_bio_id=addslashes($staff_bio_id);
  $staff_title=addslashes($staff_title);
  $religion=addslashes($religion);
  $community=addslashes($community);
  $caste=addslashes($caste);
  $b_ac_no=addslashes($b_ac_no);
  $b_ac_name=addslashes($b_ac_name);
  $b_name=addslashes($b_name);
  $b_branch=addslashes($b_branch);
  $b_ifsc=addslashes($b_ifsc);
  $pfa_no=addslashes($pfa_no);
  $language_known=addslashes($language_known);
  $marital_status=$_POST['marital_status'];
  $father_name=$_POST['father_name'];
  $spouse_name=$_POST['spouse_name'];
  $marital_status=addslashes($marital_status);
  $father_name=addslashes($father_name);
  $spouse_name=addslashes($spouse_name);
  $payroll_type=addslashes($payroll_type);
  $attendance=addslashes($attendance);
//  att_category='".$attendance."',

  $update_query="UPDATE staff_profile_tb SET
  joined_date=" . handle_date($joined_date) . ",
  staff_id='".$staff_id."',
  staff_name='".$staff_name."',
  staff_initial='".$staff_initial."',
  staff_old_id='".$staff_old_id."',
  staff_bio_id='".$staff_bio_id."',
  staff_title='".$staff_title."',
  staff_photo='".(isset($releaving_attachment_link) ? $releaving_attachment_link : $staff_photo)."',

  staff_gender='".$staff_gender."',
  unit_type='".$unit_type."',
  atten_auth='".$atten_auth."',
  staff_dob=" . handle_date($d_o_b) . ",
  staff_bg='".$blood_group."',
  staff_religion='".$religion."',
  staff_community='".$community."',
  staff_caste='".$caste."',
  marital_status='".$marital_status."',
  father_name='".$father_name."',
  spouse_name='".$spouse_name."',
  mobile_1='".$mobile_1."',
  mobile_2='".$mobile_2."',
  landline_no='".$landline_no."',
  email_id='".$email_id."',
  permanent_address='".$permanent_address."',
  door_no='".$door_no."',
  street='".$street."',
  post='".$post."',
  taluk='".$taluk."',
  district='".$district."',
  state='".$state."',
  country='".$country."',
  pincode='".$pincode."',
    communication_address='".$communication_address."',
    quarters_date=" . handle_date($c_quarters_date) . ",
  c_door_no='".$c_door_no."',
  c_street='".$c_street."',
  c_post='".$c_post."',
  c_taluk='".$c_taluk."',
  c_district='".$c_district."',
  c_state='".$c_state."',
  c_country='".$c_country."',
  c_pincode='".$c_pincode."',
  job_category='".$job_category."',
  class_type='".$class_type."',
  job_type='".$job_type."',
  releaving_date=" . handle_date($releaving_date) . ",
  releaving_info='".$releaving_info."',
  releaving_attachment ='".$releaving_attachment_link."',
  b_ac_no ='".$b_ac_no."',
  b_ac_name ='".$b_ac_name."',
  b_name ='".$b_name."',
  b_branch ='".$b_branch."',
  b_ifsc ='".$b_ifsc."',
  language_known ='".$language_known."',
  payroll_type='".$payroll_type."',
  pan_no='".$pan_no."',
  pf_ac_no='".$pfa_no."',
  appoi_order_no='".$appoi_order_no."',
  appoi_order_date=" . handle_date($appoi_order_date) . ",
  pre_app_no='".$pre_app_no."',
  pre_reliv_no='".$pre_reliv_no."',
  pre_exp_no='".$pre_exp_no."',
  reg_validity=" . handle_date($reg_validity) . ",
  aadhar_no='".$aadhar_no."',
  passport_no='".$passport_no."',
  driving_lic='".$driving_lic."',
  voter_id='".$voter_id."',
  eb_proof='".$eb_proof."',
  rental_agree='".$rental_agree."',
  salary_1='".$salary_1."',
  pvt_clinic_name='".$pvt_clinic_name."',
  pvt_clinic_city='".$pvt_clinic_city."',
  pvt_clinic_remarks='".$pvt_clinic_remarks."',
  updated_dt='".$a_user_dt."',
  updated_ip='".$a_user_ip."',
  updated_by='".$a_username."'
  WHERE id='".$s_id."'";

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);

  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$s_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';


  $r_id=$_POST['st_id'];
  if($r_id)
  {
    //////////////////////////Education//////////////////////////////
    $e_id=$_POST['e_id'];
    //$e_course_name=$_POST['e_course_name'];
    //$e_degree_name=$_POST['e_degree_name'];
    //$e_major_name=$_POST['e_major_name'];
    //$e_yop=$_POST['e_yop'];
    //$e_precentage=$_POST['e_precentage'];
    //$e_institution=$_POST['e_institution'];
    //$e_university=$_POST['e_university'];
    //$e_course_type=$_POST['e_course_type'];
    //$e_regi_no=$_POST['e_regi_no'];
    //$e_regi_date=$_POST['e_regi_date'];
    //$e_reg_council=$_POST['e_reg_council'];
   // $e_attempt=$_POST['e_attempt'];
   $e_course_name = $_POST['e_course_name'] ?? [];
$e_degree_name = $_POST['e_degree_name'] ?? [];
$e_major_name = $_POST['e_major_name'] ?? [];
$e_yop = $_POST['e_yop'] ?? [];
$e_precentage = $_POST['e_precentage'] ?? [];
$e_institution = $_POST['e_institution'] ?? [];
$e_university = $_POST['e_university'] ?? [];
$e_course_type = $_POST['e_course_type'] ?? [];
$e_regi_no = $_POST['e_regi_no'] ?? [];
$e_reg_council = $_POST['e_reg_council'] ?? [];
$e_attempt = $_POST['e_attempt'] ?? [];
$e_id = $_POST['e_id'] ?? [];

for($e=0; $e<count($e_course_name); $e++)
    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_education_tb SET
    del='0',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE staff_id='".$r_id."'");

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
    $t_regi_no=addslashes($e_regi_no[$e]);
    $t_reg_council=addslashes($e_reg_council[$e]);
    $t_attempt=addslashes($e_attempt[$e]);
    $t_id=addslashes($e_id[$e]);
    $e_allied_label='e_allied_name_'.$e;
    $e_allied_name=$_POST[$e_allied_label];
    
    if($e_regi_date[$e])
    $t_regi_date=date('Y-m-d',strtotime($e_regi_date[$e]));
    else
    $t_regi_date='';
    
    //$t_allied_name=addslashes(implode(',',$e_allied_name));
    $t_allied_name = addslashes(is_array($e_allied_name) ? implode(',', $e_allied_name) : '');
    if($t_course_name && $t_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_education_tb( staff_id, course_name, degree_name, major_name, allied_name, course_type, yop, precentage, institution, university, regi_no, regi_date, reg_council, attempt, created_dt, created_ip, created_by ) VALUES ('$r_id','$t_course_name', '$t_degree_name', '$t_major_name', '$t_allied_name', '$t_course_type', '$t_yop', '$t_precentage',  '$t_institution', '$t_university', '$t_regi_no', '$t_regi_date', '$t_reg_council', '$t_attempt',  '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else if($t_id)
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_education_tb SET
    course_name='".$t_course_name."',
    degree_name='".$t_degree_name."',
    major_name='".$t_major_name."',
    allied_name='".$t_allied_name."',
    course_type='".$t_course_type."',
    yop='".$t_yop."',
    precentage='".$t_precentage."',
    institution='".$t_institution."',
    university='".$t_university."',
    regi_no='".$t_regi_no."',
    regi_date='".$t_regi_date."',
    reg_council='".$t_reg_council."',
    attempt='".$t_attempt."',
    del='1',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$t_id."' ");
    }
    }


    //////////////////////////Experience//////////////////////////////
    //$ex_institution=$_POST['ex_institution'];
    //$ex_location=$_POST['ex_location'];
    //$ex_type=$_POST['ex_type'];
    //$ex_from_month=$_POST['ex_from_month'];
    //$ex_to_month=$_POST['ex_to_month'];
    //$ex_description=$_POST['ex_description'];
    //$ex_institution_type=$_POST['ex_institution_type'];
    //ex_id=$_POST['ex_id'];
    $ex_institution = $_POST['ex_institution'] ?? [];
$ex_location = $_POST['ex_location'] ?? [];
$ex_type = $_POST['ex_type'] ?? [];
$ex_from_month = $_POST['ex_from_month'] ?? [];
$ex_to_month = $_POST['ex_to_month'] ?? [];
$ex_description = $_POST['ex_description'] ?? [];
$ex_institution_type = $_POST['ex_institution_type'] ?? [];
$ex_id = $_POST['ex_id'] ?? [];
    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_experience_tb SET
    del='0',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE staff_id='".$r_id."'");
    //for($e=0;$e<sizeof($ex_institution);$e++)
    for($e=0; $e<count($ex_institution); $e++)
    //for($e=0; $e<count($aw_year); $e++)
  for($e=0; $e<count((array)$aw_year); $e++)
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
    $t_id=addslashes($ex_id[$e]);
    if($t_institution && $t_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_experience_tb(staff_id, institution_type, institution, location, experience_type, from_date, to_date, description, created_dt, created_ip, created_by ) VALUES ('$r_id', '$t_institution_type', '$t_institution', '$t_location',  '$t_type', '$t_from_month', '$t_to_month', '$t_description', '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else if($t_id)
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_experience_tb SET
    institution_type='".$t_institution_type."',
    institution='".$t_institution."',
    location='".$t_location."',
    experience_type='".$t_type."',
    from_date='".$t_from_month."',
    to_date='".$t_to_month."',
    description='".$t_description."',
    del='1',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$t_id."' ");
    }
    }
    //////////////////////////Extra Curricular//////////////////////////////
    $extra_curricular=$_POST['extra_curricular'];
    $extra_curricular_type=$_POST['extra_curricular_type'];
    $ec_id=$_POST['ec_id'];
    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_ecurricular_tb SET
    del='0',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE staff_id='".$r_id."'");
    for($ec=0;$ec<sizeof($extra_curricular_type??[]);$ec++)
    {
    $ec_activity=addslashes($extra_curricular[$ec]);
    $ec_type=addslashes($extra_curricular_type[$ec]);
    $tec_id=addslashes($ec_id[$ec]);
    $ec_loc_temp='extra_curricular_loc_'.$ec;
    $ec_loc=$_POST[$ec_loc_temp];

   // $ec_loc_list=addslashes(implode(',',$ec_loc));
    $ec_loc_list = addslashes(is_array($ec_loc) ? implode(',', $ec_loc) : '');
    if($ec_activity && $tec_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_ecurricular_tb(staff_id, category, activity_name, activity_type, created_dt, created_ip, created_by ) VALUES ('$r_id','$ec_type', '$ec_activity', '$ec_loc_list', '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else if($tec_id)
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_ecurricular_tb SET
    category='".$ec_type."',
    activity_name='".$ec_activity."',
    activity_type='".$ec_loc_list."',
    del='1',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$tec_id."' ");
    }
    }
    //////////////////////////award
    //$aw_year=$_POST['aw_year'];
    //$aw_title=$_POST['aw_title'];
    //$aw_notes=$_POST['aw_notes'];
    //$aw_id=$_POST['aw_id'];
    $aw_year = $_POST['aw_year'] ?? [];
$aw_title = $_POST['aw_title'] ?? [];
$aw_notes = $_POST['aw_notes'] ?? [];
$aw_id = $_POST['aw_id'] ?? [];


    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_award_tb SET
    del='0',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE staff_id='".$r_id."'");
    for($e=0;$e<sizeof($aw_year);$e++)
    {
    $a_year=addslashes($aw_year[$e]);
    $a_title=addslashes($aw_title[$e]);
    $a_notes=addslashes($aw_notes[$e]);

    $a_id=addslashes($aw_id[$e]);
    if($a_year && $a_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_award_tb(staff_id, award_year, award_title, award_notes, created_dt, created_ip, created_by ) VALUES ('$r_id','$a_year', '$a_title',  '$a_notes', '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else if($t_id)
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_award_tb SET
    award_year='".$a_year."',
    award_title='".$a_title."',
    award_notes='".$a_notes."',
    del='1',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$a_id."' ");
    }
    }

  }



  }
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Roll number Already Exist...</div>';

  }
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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];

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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down'];; ?>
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

	 <?PHP
			  $attendance_type_str['academic']='<select name="attendance" id="attendance" class="input" style="width:150px;"><option>--Select--</option>';
			  $attendance_type_str['fixed']='<select name="attendance" id="attendance" class="input" style="width:150px;"><option>--Select--</option>';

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
	<textarea id="att_type_academic" style="display:none;"><?PHP echo $attendance_type_str['academic'] ?></textarea>
	<textarea id="att_type_fixed" style="display:none;"><?PHP echo $attendance_type_str['fixed'] ?></textarea>

 <textarea id="e_hd_course" style="display:none;"><?PHP echo $temp_dropdown_details['course'] ?></textarea>
 <textarea id="e_hd_course_type" style="display:none;"><?PHP echo $temp_dropdown_details['course_type'] ?></textarea>
 <textarea id="e_hd_degree" style="display:none;"><?PHP echo $temp_dropdown_details['degree'] ?></textarea>
 <textarea id="e_hd_major" style="display:none;"><?PHP echo $temp_dropdown_details['major'] ?></textarea>
 <textarea id="e_hd_university" style="display:none;"><?PHP echo $temp_dropdown_details['university'] ?></textarea>
 <textarea id="e_hd_experience_type" style="display:none;"><?PHP echo $temp_dropdown_details['experience_type'] ?></textarea>
 <textarea id="e_hd_institution_type" style="display:none;"><?PHP echo $temp_dropdown_details['institution_type'] ?></textarea>
 <?PHP echo $sub_category_textarea ?>
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-3">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2=$c3='';
        if($search_by_ref=='category')
        $c3='checked';
        else if($search_by_ref=='staff_id')
        $c2='checked';
        else
        $c1='checked';
        $hide_1=$hide_2=' style="display:none;" ';
        if($search_by_ref=='category')
        $hide_2='';
        else
        $hide_1='';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Search By
      </label>
      <div class="col-sm-12">
        <label>  <input name="search_by" type="radio" value="name" <?PHP echo $c1 ?>  onclick="callSearchOption()"/>
           Name</label>
        <label>  <input name="search_by" type="radio" value="staff_id" <?PHP echo $c2 ?>  onclick="callSearchOption()"/>
           Staff ID </label>
        <label>  <input name="search_by" type="radio" value="category" <?PHP echo $c3 ?> onclick="callSearchOption()"/>
            Category </label>
      </div>
      </div>
      <div class="form-group ">
        <div class="col-xs-10" id="rollno_search" <?PHP echo $hide_1 ?>><input name="search_input" type="text" class="form-control" id="search_input"  value="<?PHP echo $_POST['search_input']; ?>" /></div> <div class="col-xs-10" id="category_search" <?PHP echo $hide_2 ?>><select name="search_category" id="search_category" class="form-control" >
        <option value="">--Select--</option> <?PHP
        $sql_c_academic="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1  AND B.category='Category' ORDER BY A.job_category ASC ";
        $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
        while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
        {
          $ct_id=$row_c_academic[0];
          $category_name=$row_c_academic[1];
          if(($ct_id==$_POST['search_category']))
          echo '<option value="'.$ct_id.'"  selected>'.$category_name.'</option>';
          else
          echo '<option value="'.$ct_id.'"  >'.$category_name.'</option>';
        }
        ?>
         </select></div>      <div class="col-xs-2"><input name="Submit" type="button" class="btn btn-info btn-sm pull-right" value="Go" onClick="callstaffDetails()"  /> </div> </div>
      <div class="form-group" id="sResult_pane">
      <?PHP
      $final_search_result=array();
          $search_opt=0;
          $st_id=$_POST['st_id'];
        if($_SERVER['REQUEST_METHOD']=='POST')
        {
          $search_string=$_POST['search_input'];
          if($search_by_ref=='category')
          {
            $search_opt=3;
            $search_string=$_POST['search_category'];
          }
          else if($search_by_ref=='staff_id')
            $search_opt=2;
          else
            $search_opt=1;
          if($search_string && $search_opt)
          {
            include_once("staff_profile_edit_more.php");
            $temp_result=searchByStaffId($search_string, $search_opt,  $st_id);
            $final_search_result=explode('^^^^^',$temp_result);
          }
          else
            $search_opt=0;
          echo $final_search_result[0];
        }
        if($search_opt==0){
            $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 ORDER BY staff_name ASC, staff_initial ASC LIMIT 0,50";
            $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
            while(($row_section=mysqli_fetch_array($result_sub))!=false)
              {
                  $s_id=$row_section['id'];
            			$staff_id=$row_section['staff_id'];
            			$staff_title=$row_section['staff_title'];
            			$staff_name=$row_section['staff_name'];
            			$staff_initial=$row_section['staff_initial'];

          				if($staff_title)$staff_title.='. ';
            			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial));
            			$st_color='';
            			if($st_id==$s_id)
            			{
            			include_once("staff_profile_edit_more.php");
            			$final_search_result[1]=staff_profile_details($s_id);
            			$st_color=' style="color:#7AB12C;"';
            			}

            			echo '<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.'>'.$staff_id.' - '.$staff_name.'</button>';
              }
        }
      ?>
      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
    <?PHP   if($final_search_result[1])echo $final_search_result[1];
    echo $report; ?>
      </div>
    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>

   <script src="staff_profile.js?v=2" type="text/javascript"></script>
   <script src="assets/js/att_staff_shift_cfg.js?v=<?PHP echo (int)@filemtime(__DIR__ . '/assets/js/att_staff_shift_cfg.js'); ?>"></script>

    <script>
      $(document).ready(function() {
        resetCalendar()
      });
      
      function call_quarters_status()
{
	if(document.getElementById('communication_address').checked==true)
	{
		document.getElementById('c_door_no').value=document.getElementById('door_no').value;
		document.getElementById('c_street').value=document.getElementById('street').value;
		document.getElementById('c_post').value=document.getElementById('post').value;
		document.getElementById('c_taluk').value=document.getElementById('taluk').value;
		document.getElementById('c_district').value=document.getElementById('district').value;
		document.getElementById('c_state').value=document.getElementById('state').value;
		document.getElementById('c_pincode').value=document.getElementById('pincode').value;
	}else{
	    	document.getElementById('c_door_no').value='';
		document.getElementById('c_street').value='';
		document.getElementById('c_post').value='';
		document.getElementById('c_taluk').value='';
		document.getElementById('c_district').value='';
		document.getElementById('c_state').value='';
		document.getElementById('c_pincode').value='';
	}
	
	
}
  </script>
  </body>
</html>
