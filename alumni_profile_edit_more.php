<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned personal records to requests without a session
}
include_once('widget.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
if($_SERVER['REQUEST_METHOD']=='GET')
{
    $a_year_temp=(string)($_GET['a_year'] ?? '');
$course_name=(string)($_GET['course_name'] ?? '');
$a_class=$_GET['a_class'];

$search_str=$_GET['search_str'];
$flag=$_GET['flag'];
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
if($flag==1)
{
echo searchByRollNo($search_str, 1,  $student_id);
}
else if($flag==2)
{
echo searchByRollNo($search_str, 2,  $student_id);
}
else if($flag==6)
{
  echo searchByRollNo($search_str, 3,  $student_id);  
}
else if($flag==3)
{
$s_id=$_GET['sid'];
$student_subject_details=call_exam_subject_details($s_id);
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}


else if($flag==4)
{


$a_year_temp1=explode('-',$a_year_temp);
$a_year_1=$a_year_temp1[0];

 $section_details='<select name="a_class" id="a_class" class="form-control" ><option value="">--Select one--</option>';
 $sql_section='SELECT * FROM basic_setup_course_tb WHERE year_of_start<=?   AND course_name=?   AND del=1 ORDER BY c_order ASC';
//  echo $sql_section;
   $stmt_section=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], $sql_section);   // a_year / course_name from the request: bound as text, as the quoted literals were
   $a_year_1=(string)$a_year_1;
   mysqli_stmt_bind_param($stmt_section, 'ss', $a_year_1, $course_name);
   mysqli_stmt_execute($stmt_section);
   $result_section=mysqli_stmt_get_result($stmt_section);

   while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
	 	 	$c_id=$row_section['id'];
			$full_part_time=$row_section['full_part_time'];
			$degree_name=$row_section['degree_name'];
			$degree_short_name=$row_section['degree_short_name'];
			$department_name=$row_section['department_name'];
			$department_short_name=$row_section['department_short_name'];
			$year_of_start=$row_section['year_of_start'];
			$course_duration=$row_section['course_duration'];


			$degree_name=stripslashes($degree_name);
			$course_duration=stripslashes($course_duration);
			$department_name=stripslashes($department_name);
			$full_part_time=stripslashes($full_part_time);

			if(trim($department_name)!='' && trim($department_name)!='-')
			$department_name=' - '.$department_name;
			else
			$department_name='';

		$section_details.='<option value="'.$c_id.'">'.$degree_name.$department_name.' | '.$full_part_time.' ('.$course_duration.' Years)</option>';

	   }
	   $section_details.='</select>';



echo $section_details;
	
}


}

function searchByRollNo($search_input, $soption, $student_id)
{
  $sql_sub='';
  $sql_params=array();
  if($soption==1 && $search_input)
  {
      $search_input_temp=explode(',',$search_input);
      for($i=0;$i<sizeof($search_input_temp);$i++)
      {
          $search_input_temp[$i]=trim($search_input_temp[$i]);
          if($search_input_temp[$i]!='')
          {
          $search_input_list.= ' alumni_regno=? OR';
          $sql_params[]=$search_input_temp[$i];
          }
      }
      if($search_input_list)
      {
      $search_input_list=substr($search_input_list,0,-2);
      $search_input_list=" AND ( $search_input_list ) ";
      $sql_sub="SELECT * FROM alumni_tb WHERE del=1  $search_input_list ORDER BY alumni_name ASC";
      }
  }
  else if($soption==2 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $search_course)
    {
      $sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND course_id=? AND academic_year=? ORDER BY   student_name ASC, student_initial ASC";
      $sql_params=array((string)$search_course, (string)$s_admission_year);
    }
  }
  else if($soption==3 && $search_input)
  {
  $search_input_list= ' AND alumni_name LIKE ? ';
  $sql_params[]='%'.$search_input.'%';
  $sql_sub="SELECT * FROM alumni_tb WHERE del=1  $search_input_list ORDER BY alumni_name ASC";
  }
  $student_subject_details='';
  if($sql_sub)
  {
  $stmt_sub=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], $sql_sub);   // search values are bound parameters (all compared as text, as the quoted literals were)
  if($sql_params) mysqli_stmt_bind_param($stmt_sub, str_repeat('s', count($sql_params)), ...$sql_params);
  mysqli_stmt_execute($stmt_sub);
  $result_sub=mysqli_stmt_get_result($stmt_sub);
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section['id'];
  		// 	$admission_no=$row_section['admission_no'];
  		// 	$academic_year=$row_section['academic_year'];
  		// 	$register_no=$row_section['register_no'];
  		// 	$student_name=$row_section['student_name'];
  		// 	$student_initial=$row_section['student_initial'];
  		// 	$student_name=stripslashes($student_name);
  		// 	$student_initial=stripslashes($student_initial);
  		
  		$register_no=$row_section['alumni_regno'];
  		$student_name=$row_section['alumni_name'];
  		// 	$student_initial=$row_section['student_initial'];
  		$student_name=stripslashes($student_name);
  		
        $st_color='';
  			if(($counter==0 && $student_id=='') || ($student_id==$s_id))
  			{
  			$student_subject_details=call_exam_subject_details($s_id);
        $st_color=' style="color:#7AB12C;"';
  			}
  			$subject_details.='<button type="button" onclick="getStudent(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.'>'.$register_no.' - '.$student_name.' </button>';
  			$counter++;
    }
  }

  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}




function call_exam_subject_details($s_id)
{
$s_id=(int)$s_id;   // called with the request value sid: ids are integers
$stmt_stu=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM alumni_tb WHERE del=1 AND id=?");
mysqli_stmt_bind_param($stmt_stu, 'i', $s_id);
mysqli_stmt_execute($stmt_stu);
$result_stu=mysqli_stmt_get_result($stmt_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_stu=mysqli_fetch_array($result_stu);
  
//   $u_admission_no=$row_stu['admission_no'];
//   $u_admission_date=$row_stu['admission_date'];
//   $u_academic_year=$row_stu['academic_year'];
//   $u_admission_source=$row_stu['admission_source'];
//   $u_course_id=$row_stu['course_id'];
//   $u_uregister_no=$row_stu['uregister_no'];
//   $u_bregister_no=$row_stu['bregister_no'];
//   $u_register_no=$row_stu['register_no'];
//   $u_student_title=$row_stu['student_title'];
//   $u_student_name=$row_stu['student_name'];
//   $u_student_initial=$row_stu['student_initial'];
//   $u_father_name=$row_stu['father_name'];
//   $u_father_occupation=$row_stu['father_occupation'];
//   $u_father_income=$row_stu['father_income'];
//   $u_mother_name=$row_stu['mother_name'];
//   $u_mother_occupation=$row_stu['mother_occupation'];
//   $u_mother_income=$row_stu['mother_income'];
//   $u_student_gender=$row_stu['student_gender'];
//   $u_student_dob=$row_stu['student_dob'];
//   $u_student_bg=$row_stu['student_bg'];
//   $u_student_religion=$row_stu['student_religion'];
//   $u_student_caste=$row_stu['student_caste'];
//   $u_student_community=$row_stu['student_community'];
//   $u_student_nationality=$row_stu['student_nationality'];
//   $u_door_no=$row_stu['door_no'];
//   $u_street=$row_stu['street'];
//   $u_post=$row_stu['post'];
//   $u_taluk=$row_stu['taluk'];
//   $u_district=$row_stu['district'];
//   $u_state=$row_stu['state'];
//   $u_pincode=$row_stu['pincode'];
//   $u_mobile_no=$row_stu['mobile_no'];
//   $u_contact_no=$row_stu['contact_no'];
//   $u_father_mobile_1=$row_stu['father_mobile_1'];
//   $u_institution_email=$row_stu['institution_email'];
//   $u_personal_email=$row_stu['personal_email'];
//   $u_guardian_name=$row_stu['guardian_name'];
//   $u_guardian_no=$row_stu['guardian_no'];
//   $u_guardian_email=$row_stu['guardian_email'];
//   $u_guardian_address=$row_stu['guardian_address'];
//   $u_guardian_city=$row_stu['guardian_city'];
//   $u_first_graduate=$row_stu['first_graduate'];
//   $u_acmec_trust=$row_stu['acmec_trust'];
//   $u_student_photo =$row_stu['student_photo'];
//   $u_acmec_scholorship=$row_stu['acmec_scholorship'];
//   $u_scholar_ship=$row_stu['scholar_ship'];
//   $u_caste_scholar_ship=$row_stu['caste_scholar_ship'];

//   $u_application_no=$row_stu['application_no'];
//   $u_father_title=$row_stu['father_title'];
//   $u_mother_title=$row_stu['mother_title'];
//   $u_donate_blood=$row_stu['donate_blood'];
//   $u_staying_with=$row_stu['staying_with'];
//   $u_guardian_relation=$row_stu['guardian_relation'];
//   $u_guardian_pincode=$row_stu['guardian_pincode'];
//   $u_mother_mobile=$row_stu['mother_mobile'];
//   $u_father_email=$row_stu['father_email'];

//   $persional_identification=$row_stu['persional_identification'];
//   $persional_identification_1=$row_stu['persional_identification_1'];

//   $u_c_door_no=$row_stu['c_door_no'];
//   $u_c_street=$row_stu['c_street'];
//   $u_c_post=$row_stu['c_post'];
//   $u_c_taluk=$row_stu['c_taluk'];
//   $u_c_district=$row_stu['c_district'];
//   $u_c_state=$row_stu['c_state'];
//   $u_c_pincode=$row_stu['c_pincode'];

//   $tc_apply_date=$row_stu['tc_apply_date'];
//   $tc_issue_date=$row_stu['tc_issue_date'];
//   $releaving_date=$row_stu['releaving_date'];
//   $releaving_info=$row_stu['releaving_info'];
//   $releaving_year=$row_stu['releaving_year'];
//   $cri_status=$row_stu['cri_status'];

//   $u_tf_receipt_date=$row_stu['tf_receipt_date']; 
//   $u_tf_receipt_no=$row_stu['tf_receipt_no']; 
//   $u_tf_amount=$row_stu['tf_amount'];
//   $u_acmec_amount=$row_stu['acmec_amount'];
//   $u_acmec_approved=$row_stu['acmec_approved'];
//   $u_aadhar_no=$row_stu['aadhar_no'];
//   $u_ar_number=$row_stu['ar_number'];
//   $u_ar_rank=$row_stu['ar_rank'];
//   $u_neet_roll_no=$row_stu['neet_roll_no'];
//   $u_neet_score=$row_stu['neet_score'];
//   $u_pan_no=$row_stu['pan_no'];
//   $u_pan_name=$row_stu['pan_name'];
  
//   $b_ac_no=$row_stu['b_ac_no'];
// $b_ac_name =$row_stu['b_ac_name'];
// $b_name =$row_stu['b_name'];
// $b_branch=$row_stu['b_branch'];
// $b_ifsc=$row_stu['b_ifsc'];

//   $persional_identification=stripslashes($persional_identification);
//   $persional_identification_1=stripslashes($persional_identification_1);
  
//   $u_tf_receipt_no=stripslashes($u_tf_receipt_no);
//   $u_tf_amount=stripslashes($u_tf_amount);
//   if($u_tf_receipt_date  && $u_tf_receipt_date!='0000-00-00')
//   $u_tf_receipt_date=date('d-m-Y',strtotime($u_tf_receipt_date));
//   else
//   $u_tf_receipt_date='';
    

//   if($u_student_dob  && $u_student_dob!='0000-00-00')
//   $u_student_dob=date('d-m-Y',strtotime($u_student_dob));
//   else
//   $u_student_dob='';

//   if($u_admission_date  && $u_admission_date!='0000-00-00')
//   $u_admission_date=date('d-m-Y',strtotime($u_admission_date));
//   else
//   $u_admission_date='';

//   if($tc_issue_date  && $tc_issue_date!='0000-00-00')
//   $tc_issue_date=date('d-m-Y',strtotime($tc_issue_date));
//   else
//   $tc_issue_date='';

//   if($releaving_date  && $releaving_date!='0000-00-00')
//   $releaving_date=date('d-m-Y',strtotime($releaving_date));
//   else
//   $releaving_date='';

//   if($tc_apply_date  && $tc_apply_date!='0000-00-00')
//   $tc_apply_date=date('d-m-Y',strtotime($tc_apply_date));
//   else
//   $tc_apply_date='';


//   if(strtolower($releaving_info)=="discontinued")
//   {
//   $leaving_reason_details='<label><input name="leaving_reason" type="radio" id="leaving_reason" value="completed"  onclick="document.getElementById(\'discontinued_year\').style.visibility=\'hidden\'"> Comp. </label> <label> <input name="leaving_reason" type="radio" id="leaving_reason" value="discontinued" checked="checked" onclick="document.getElementById(\'discontinued_year\').style.visibility=\'visible\'"> Disc. </label>';
//   $releaving_year_style='visible';
//   }
//   else
//   {
//   $leaving_reason_details='<label><input name="leaving_reason" type="radio" id="leaving_reason" value="completed" checked="checked" onclick="document.getElementById(\'discontinued_year\').style.visibility=\'hidden\'"> Comp. </label> <label> <input name="leaving_reason" type="radio" id="leaving_reason" value="discontinued" onclick="document.getElementById(\'discontinued_year\').style.visibility=\'visible\'"> Disc. </label>';
//   $releaving_year='';
//   $releaving_year_style='hidden';
//   }

//   $releaving_year_details='<select name="discontinued_year"  id="discontinued_year" class="form-control" style="visibility:'.$releaving_year_style.';">';
//   for($y=1;$y<5;$y++)
//   {
//   if($y==$releaving_year)
//   {
//   $releaving_year_details.='<option value="'.$y.'" selected="selected">'.$y.'</option>';
//   }
//   else
//   {
//   $releaving_year_details.='<option value="'.$y.'">'.$y.'</option>';
//   }
//   }
//   $releaving_year_details.='</select>';


//   $u_sid=stripslashes($u_sid);
//   $u_admission_no=stripslashes($u_admission_no);
//   $u_academic_year=stripslashes($u_academic_year);
//   $u_admission_source=stripslashes($u_admission_source);
//   $u_course_id=stripslashes($u_course_id);
//   $u_uregister_no=stripslashes($u_uregister_no);
//   $u_bregister_no=stripslashes($u_bregister_no);
//   $u_register_no=stripslashes($u_register_no);
//   $u_student_title=stripslashes($u_student_title);
//   $u_student_name=stripslashes($u_student_name);
//   $u_student_initial=stripslashes($u_student_initial);
//   $u_father_name=stripslashes($u_father_name);
//   $u_father_occupation=stripslashes($u_father_occupation);
//   $u_father_income=stripslashes($u_father_income);
//   $u_mother_name=stripslashes($u_mother_name);
//   $u_mother_occupation=stripslashes($u_mother_occupation);
//   $u_mother_income=stripslashes($u_mother_income);
//   $u_student_gender=stripslashes($u_student_gender);
//   $u_student_bg=stripslashes($u_student_bg);
//   $u_student_religion=stripslashes($u_student_religion);
//   $u_student_caste=stripslashes($u_student_caste);
//   $u_student_community=stripslashes($u_student_community);
//   $u_student_nationality=stripslashes($u_student_nationality);
//   $u_door_no=stripslashes($u_door_no);
//   $u_street=stripslashes($u_street);
//   $u_post=stripslashes($u_post);
//   $u_taluk=stripslashes($u_taluk);
//   $u_district=stripslashes($u_district);
//   $u_state=stripslashes($u_state);
//   $u_pincode=stripslashes($u_pincode);
//   $u_mobile_no=stripslashes($u_mobile_no);
//   $u_contact_no=stripslashes($u_contact_no);
//   $u_father_mobile_1=stripslashes($u_father_mobile_1);
//   $u_institution_email=stripslashes($u_institution_email);
//   $u_personal_email=stripslashes($u_personal_email);
//   $u_guardian_name=stripslashes($u_guardian_name);
//   $u_guardian_no=stripslashes($u_guardian_no);
//   $u_guardian_email=stripslashes($u_guardian_email);
//   $u_guardian_address=stripslashes($u_guardian_address);
//   $u_guardian_city=stripslashes($u_guardian_city);
//   $u_first_graduate=stripslashes($u_first_graduate);
//   $u_acmec_trust=stripslashes($u_acmec_trust);
//   $u_student_photo=stripslashes($u_student_photo);
//   $u_acmec_scholorship=stripslashes($u_acmec_scholorship);
//   $u_scholar_ship=stripslashes($u_scholar_ship);
//   $u_caste_scholar_ship=stripslashes($u_caste_scholar_ship);


//   $u_c_door_no=stripslashes($u_c_door_no);
//   $u_c_street=stripslashes($u_c_street);
//   $u_c_post=stripslashes($u_c_post);
//   $u_c_taluk=stripslashes($u_c_taluk);
//   $u_c_district=stripslashes($u_c_district);
//   $u_c_state=stripslashes($u_c_state);
//   $u_c_pincode=stripslashes($u_c_pincode);

//   $u_application_no=stripslashes($u_application_no);
//   $u_father_title=stripslashes($u_father_title);
//   $u_mother_title=stripslashes($u_mother_title);
//   $u_donate_blood=stripslashes($u_donate_blood);
//   $u_staying_with=stripslashes($u_staying_with);
//   $u_guardian_relation=stripslashes($u_guardian_relation);
//   $u_guardian_pincode=stripslashes($u_guardian_pincode);
//   $u_mother_mobile=stripslashes($u_mother_mobile);
//   $u_father_email=stripslashes($u_father_email);
//   $u_ar_number=stripslashes($u_ar_number);
//   $u_ar_rank=stripslashes($u_ar_rank);
//   $u_neet_roll_no=stripslashes($u_neet_roll_no);
//   $u_neet_score=stripslashes($u_neet_score);
  
//   $b_ac_no=stripslashes($b_ac_no);
// $b_ac_name=stripslashes($b_ac_name);
// $b_name=stripslashes($b_name);
// $b_branch=stripslashes($b_branch);
// $b_ifsc=stripslashes($b_ifsc);
// $staff_caste=stripslashes($staff_caste);


//   $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
//  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
//  $row_section=mysqli_fetch_array($result_section);
//  $bs_course_name=$row_section['course_name'];

$u_sid=$row_stu['id'];
 $a_name=$row_stu['alumni_name'];
$a_email=$row_stu['alumni_email'];
$a_mobile=$row_stu['alumni_mobile'];
$a_degree=$row_stu['alumni_course'];
$a_class=$row_stu['alumni_dept'];
$academic_year_ref=$row_stu['alumni_yop'];
$pg_details=$row_stu['alumni_pgd'];
$clinic_details=$row_stu['alumni_cp'];
$work_details=$row_stu['alumni_ws'];
$a_address=$row_stu['alumni_address'];

$a_regno=$row_stu['alumni_regno'];
$a_gender=$row_stu['alumni_gender'];
$a_dob=$row_stu['alumni_dob'];
$a_file=$row_stu['alumni_file'];

$a_address=addslashes($a_address);

$g1=$g2=$g3='';
if(strtolower($a_gender)=='male')
$g1=' checked ';
else if(strtolower($a_gender)=='female')
$g2=' checked ';

$a_file=addslashes($a_file);
// echo $a_file;
$a_file =str_replace("%20"," ",$a_file);
$path1="alumni/alumni_photos/".$a_file;
$student_photo_link='';
if(file_exists($path1))
$student_photo_link='<a href="'.$path1.'" target="new">View</a>';


$yop_str='';

              $sql_academic='SELECT * FROM basic_setup_course_tb ORDER BY year_of_start ASC';
              $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
              $row_academic=mysqli_fetch_array($result_academic);
              $e_year=$row_academic['year_of_start'];
              $e_year="1994";
              for($i=date('Y');$i>=$e_year;$i--)
              {
              $a_year=$i.'-'.($i+1);
             if($academic_year_ref==$a_year)
              $yop_str.= '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>';
              else 
              $yop_str.=  '<option value="'.$a_year.'">'.$a_year.'</option>';
              }
           

$degree_str='';			 
          $sql_academic='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1  ORDER BY c_order ASC';
          $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
          while(($row_academic=mysqli_fetch_array($result_academic))!=false)
          {
          $course_name=$row_academic['course_name'];
          $sel="";
          if($a_degree==$course_name)
          {
              $sel="selected";
          }

        $degree_str.= '<option value="'.$course_name.'" '.$sel.'>'.$course_name.'</option>';
          }

$section_details='';

if($academic_year_ref && $a_degree)
{
    $academic_year_ref1=explode('-',$academic_year_ref);
    $a_year_1=$academic_year_ref1[0];
   $sql_section='SELECT * FROM basic_setup_course_tb WHERE year_of_start<="'.$a_year_1.'"   AND course_name="'.$a_degree.'"   AND del=1 ORDER BY c_order ASC';
//  echo $sql_section;
   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);

   while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
	 	 	$c_id=$row_section['id'];
			$full_part_time=$row_section['full_part_time'];
			$degree_name=$row_section['degree_name'];
			$degree_short_name=$row_section['degree_short_name'];
			$department_name=$row_section['department_name'];
			$department_short_name=$row_section['department_short_name'];
			$year_of_start=$row_section['year_of_start'];
			$course_duration=$row_section['course_duration'];


			$degree_name=stripslashes($degree_name);
			$course_duration=stripslashes($course_duration);
			$department_name=stripslashes($department_name);
			$full_part_time=stripslashes($full_part_time);

			if(trim($department_name)!='' && trim($department_name)!='-')
			$department_name=' - '.$department_name;
			else
			$department_name='';
			$sel="";
			if($a_class==$c_id)
			{
			    $sel="selected";
			}

		$section_details.='<option value="'.$c_id.'" '.$sel.'>'.$degree_name.$department_name.' | '.$full_part_time.' ('.$course_duration.' Years)</option>';

	   }      
}
     

$final_student_profile='
<div class="row">
<input id="student_id" name="student_id" type="hidden" value="'.$u_sid.'" />
<input id="image_id" name="image_id" type="hidden" value="'.$a_file.'" />';
////////////////////////////////Admission //////////////////////////////
$final_student_profile.='
    <div class="col-sm-6 student_container">
        <section class="panel r1">
            <header class="panel-heading">
            Personal Information
            </header>
                <div class="col-sm-12">
                    <div class="form">
                        <div class="form-group" >
                            <label for="a_name" class="control-label col-sm-4">Name<span class="text-danger" >*</span> </label>
                            <div class="col-sm-7">
                         <input name="a_name" type="text" maxlength="70" size="35" class="form-control" value="'.$a_name.'" /></div>
            			 
                         </div>
             
             
             
                         <div class="form-group " >
                                <label for="a_regno" class="control-label col-sm-4">Register No<span class="text-danger" >*</span> </label>
                                <div class="col-sm-7">
                                 <input name="reg_no" type="text" maxlength="155" size="35" value="'.$a_regno.'"  class="form-control"  /></div>
            			 
                         </div>
                         
                         <div class="form-group">
                            <label for="a_gender" class="control-label col-sm-4">Gender<span class="text-danger" >*</span> </label>
                                <div class="col-sm-7"><input name="gender" type="radio"   value="male" "'.$g1.'" /> Male
                                <input name="gender" type="radio" value="female"  "'.$g2.'" /> Female
                                </div>
                        </div>
                         
                         
                         
                         
                         <div class="form-group " >
                                <label for="a_dob" class="control-label col-sm-4">Date Of Birth<span class="text-danger" >*</span> </label>
                                <div class="col-sm-7">
                                 <input name="dob"  type="date" maxlength="155" size="35" class="form-control" value="'.$a_dob.'" /></div>
            			 
                         </div>
                         
                         <div class="form-group " >
                            <label for="a_photo" class="control-label col-sm-4">Photo<span class="text-danger" >*</span> </label>
                                <div class="col-sm-7"><input name="a_photo" type="file" class="form-control"  /><br>'.$student_photo_link.'
                                </div>
                         </div>
                         
                         
                       <div class="form-group " >
                                <label for="depaa_emailrtment" class="control-label col-sm-4">E-Mail<span class="text-danger" >*</span> </label>
                                <div class="col-sm-7">
                                 <input name="a_email" type="text" maxlength="155" size="35" class="form-control" value="'.$a_email.'"  /></div>
            			 
                         </div>
                         
                         <div class="form-group " >
                             <label for="a_mobile" class="control-label col-sm-4">Mobile<span class="text-danger" >*</span> </label>
                                    <div class="col-sm-7"><input name="a_mobile" type="text"  size="35"   maxlength="15" class="form-control" value="'.$a_mobile.'" /></div>
                        </div>
                         
                          <div class="form-group " >
                                <label for="a_address" class="control-label col-sm-4">Address<span class="text-danger" >*</span> </label>
                                <div class="col-sm-7">
                         <textarea id="a_address" name="a_address" rows="3" cols="50" class="form-control">'.$a_address.'</textarea>
                         </div>
                         </div>
                    </div>
                </div>
        </section>
    </div>
    
    <div class="col-sm-6 student_container">
        <section class="panel r1">
            <header class="panel-heading">
            Alumni Information
            </header>
                <div class="col-sm-12">
                    <div class="form">
                        <div class="form-group " >
                            <label for="a_year" class="control-label col-sm-4">Year of Passing<span class="text-danger" >*</span> </label>
                            <div class="col-sm-7"><select name="a_year"   id="a_year" onchange="call_course_name()" class="form-control">
                        <option value="">--YOP--</option>
        				 '.$yop_str.'
                      </select> </div>
                      
                        </div> 
             
                       <div class="form-group " >
                                <label for="a_degree" class="control-label col-sm-4">Degree<span class="text-danger" >*</span> </label>
                                <div class="col-sm-7">              
            			 
            			  <select name="a_degree"  id="a_degree" onchange="call_course_name()"  class="form-control">
            			  <option value="">--Degree--</option>
            			  '.$degree_str.'
            			  </select>	
            			  </div></div>
            <div class="form-group " >
                    <label for="a_class" class="control-label col-sm-4">Course<span class="text-danger" >*</span> </label>
                    <div class="col-sm-7" id="degree_span"> 			 
			
              	<select  name="a_class" id="a_class"  required  class="form-control">
										   	<option value="">--Select Course--</option>
												'.$section_details.'
											</select>            </div></div>
											
											
	 <div class="form-group " >
                    <label for="a_pg" class="control-label col-sm-4">PG Details (If Any)<span class="text-danger" >*</span> </label>
                    <div class="col-sm-7">
             <input name="a_pg" type="text" maxlength="70" size="50" class="form-control" value="'.$pg_details.'" /></div>
             </div>
                  <div class="form-group " >
                    <label for="a_clinic" class="control-label col-sm-4">Clinical Practice(If Any)<span class="text-danger" >*</span> </label>
                    <div class="col-sm-7">
             <input name="a_clinic" type="text" maxlength="70" size="50" class="form-control" value="'.$clinic_details.'"/></div>
             </div>
               <div class="form-group " >
                    <label for="a_work" class="control-label col-sm-4">Current Working Status (If Any)<span class="text-danger" >*</span> </label>
                    <div class="col-sm-7">
             <textarea id="a_work" name="a_work" rows="3" cols="50" placeholder="Current Working Status (If Any)" class="form-control">'.$work_details.'</textarea>
             </div>
             </div>
                    
                    </div>
                </div>
        </section>
    </div>
    
    ';

 

  $final_student_profile.='</div>
<div class="row">

  <div class="col-sm-12">
  <section class="panel">  <div class="form">
    <div class="form-group ">
  <div class="col-sm-offset-2 col-sm-10 padding-tb15">
        <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Update Profile</button>
        <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
  </div>  </div>  </div>
  </section>
  </div>
</div>

';


return  $final_student_profile;



}



return  '';
}








?>
