<?PHP
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');
if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
$search_str=$_GET['search_str'];
if($flag==1)
{
echo searchByStaffId($search_str, 1, '');
}
else if($flag==2)
{
echo searchByStaffId($search_str, 2, '');
}
else if($flag==3)
{
echo searchByStaffId($search_str, 3, '');
}
else if($flag==4)
{
$s_id=$_GET['sid'];
$student_subject_details=staff_profile_details($s_id);
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
}


function searchByStaffId($search_input, $soption, $student_id)
{
  $sql_sub='';
	$search_input=addslashes($search_input);
  if($soption==2 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!='')
  {
  $search_input_list.= ' staff_id="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  }
  else if($soption==1 && $search_input)
  {
  $search_input_list= ' AND staff_name LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  else if($soption==3 && $search_input)
  {
  $search_input_list= ' AND job_category LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  $student_subject_details='';
  if($sql_sub)
  {
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $counter=0;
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
  			if(($counter==0 && $student_id=='') || ($student_id==$s_id))
  			{
  			$student_subject_details=staff_profile_details($s_id);
        $st_color=' style="color:#7AB12C;"';
  			}
  			$subject_details.='<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.'>'.$staff_id.' - '.$staff_name.'</button>';
  			$counter++;
    }
  }
  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}


function staff_profile_details($s_id)
{
$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND id='$s_id' ORDER BY created_dt DESC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];
$joined_date=$row_search['joined_date'];
$staff_id=$row_search['staff_id'];
$staff_name=$row_search['staff_name'];
$staff_initial=$row_search['staff_initial'];
$staff_title=$row_search['staff_title'];
$staff_photo=$row_search['staff_photo'];
$staff_gender=$row_search['staff_gender'];
$unit_type=$row_search['unit_type'];
$staff_dob=$row_search['staff_dob'];
$staff_bg=$row_search['staff_bg'];
$staff_religion=$row_search['staff_religion'];
$staff_community=$row_search['staff_community'];
$staff_caste =$row_search['staff_caste'];
$qualification =$row_search['qualification'];
$mobile_1=$row_search['mobile_1'];
$mobile_2=$row_search['mobile_2'];
$landline_no=$row_search['landline_no'];
$email_id=$row_search['email_id'];
$permanent_address=$row_search['permanent_address'];
$door_no=$row_search['door_no'];
$street=$row_search['street'];
$post=$row_search['post'];
$taluk=$row_search['taluk'];
$district=$row_search['district'];
$state=$row_search['state'];
$country=$row_search['country'];
$pincode=$row_search['pincode'];
$communication_address=$row_search['communication_address'];
$c_quarters_date=$row_search['quarters_date'];
$c_door_no=$row_search['c_door_no'];
$c_street=$row_search['c_street'];
$c_post=$row_search['c_post'];
$c_taluk=$row_search['c_taluk'];
$c_district=$row_search['c_district'];
$c_state=$row_search['c_state'];
$c_country=$row_search['c_country'];
$c_pincode=$row_search['c_pincode'];
$t_class_type=$row_search['class_type'];
$t_subject_specialization=$row_search['subject_specialization'];
$class_type=explode(',',$t_class_type);


$t_language_known=$row_search['language_known'];

$job_category=$row_search['job_category'];
$designation=$row_search['designation'];
$job_type=$row_search['job_type'];
$att_category=$row_search['att_category'];
$s_payroll_type=$row_search['payroll_type'];

$releaving_date=$row_search['releaving_date'];
$releaving_info=$row_search['releaving_info'];
$releaving_attachment=$row_search['releaving_attachment'];

$b_ac_no=$row_search['b_ac_no'];
$b_ac_name =$row_search['b_ac_name'];
$b_name =$row_search['b_name'];
$b_branch=$row_search['b_branch'];
$b_ifsc=$row_search['b_ifsc'];
$marital_status=$row_search['marital_status'];
$father_name=$row_search['father_name'];
$spouse_name=$row_search['spouse_name'];
$pvt_clinic_name=$row_search['pvt_clinic_name'];
$pvt_clinic_city=$row_search['pvt_clinic_city'];
$pvt_clinic_remarks=$row_search['pvt_clinic_remarks'];

$s_pan_no=$row_search['pan_no'];
$s_pf_ac_no=$row_search['pf_ac_no'];
$appoi_order_no=$row_search['appoi_order_no'];
$appoi_order_date=$row_search['appoi_order_date'];
$pre_app_no=$row_search['pre_app_no'];
$pre_reliv_no=$row_search['pre_reliv_no'];
$pre_exp_no=$row_search['pre_exp_no'];
$d_reg_validity=$row_search['reg_validity'];
$d_aadhar_no=$row_search['aadhar_no'];
$d_passport_no=$row_search['passport_no'];
$d_driving_lic=$row_search['driving_lic'];
$d_voter_id=$row_search['voter_id'];
$d_eb_proof=$row_search['eb_proof'];
$d_rental_agree=$row_search['rental_agree'];




$s_pan_no=stripslashes($s_pan_no);
$appoi_order_no=stripslashes($appoi_order_no);
$pre_app_no=stripslashes($pre_app_no);
$pre_reliv_no=stripslashes($pre_reliv_no);
$pre_exp_no=stripslashes($pre_exp_no);
$d_reg_validity=stripslashes($d_reg_validity);
$d_aadhar_no=stripslashes($d_aadhar_no);
$d_passport_no=stripslashes($d_passport_no);
$d_driving_lic=stripslashes($d_driving_lic);
$d_voter_id=stripslashes($d_voter_id);
$d_eb_proof=stripslashes($d_eb_proof);
$d_rental_agree=stripslashes($d_rental_agree);


if($releaving_attachment!='')
$releaving_attachment_link="<a href='staff_document_download.php?f=".rawurlencode($releaving_attachment)."' target='_blank'>$releaving_attachment</a>";
if($s_reg_date!='' && $s_reg_date!='0000-00-00')
$s_reg_date=date('d-m-Y',strtotime($s_reg_date));
else
$s_reg_date='';
if($releaving_date!='' && $releaving_date!='0000-00-00')
$releaving_date=date('d-m-Y',strtotime($releaving_date));
else
$releaving_date='';

if($joined_date!='' && $joined_date!='0000-00-00')
$joined_date=date('d-m-Y',strtotime($joined_date));
else
$joined_date='';

if($appoi_order_date!='' && $appoi_order_date!='0000-00-00')
$appoi_order_date=date('d-m-Y',strtotime($appoi_order_date));
else
$appoi_order_date='';

if($d_reg_validity!='' && $d_reg_validity!='0000-00-00')
$d_reg_validity=date('d-m-Y',strtotime($d_reg_validity));
else
$d_reg_validity='';
$releaving_info=stripslashes($releaving_info);

$staff_id=stripslashes($staff_id);
$staff_name=stripslashes($staff_name);
$staff_photo=stripslashes($staff_photo);
if($staff_photo!='')
$staff_photo_link="<img src='files/staff_images/$staff_photo' width=98 height=119 />";
$staff_gender=stripslashes($staff_gender);
$unit_type=stripslashes($unit_type);
$staff_dob=stripslashes($staff_dob);
if($staff_dob!=''&& $staff_dob!='0000-00-00')
$staff_dob=date('d-m-Y',strtotime($staff_dob));
else
$staff_dob='';
// $staff_bg=stripslashes($staff_bg);
// $qualification =stripslashes($qualification);
// $mobile_1=stripslashes($mobile_1);
// $mobile_2=stripslashes($mobile_2);
// $landline_no=stripslashes($landline_no);
// $email_id=stripslashes($email_id);
// $permanent_address=stripslashes($permanent_address);
// $door_no=stripslashes($door_no);
// $street=stripslashes($street);
// $post=stripslashes($post);
// $taluk=stripslashes($taluk);
// $district=stripslashes($district);
// $state=stripslashes($state);
// $country=stripslashes($country);
// $pincode=stripslashes($pincode);
$staff_bg          = stripslashes($staff_bg ?? '');
$qualification     = stripslashes($qualification ?? '');
$mobile_1          = stripslashes($mobile_1 ?? '');
$mobile_2          = stripslashes($mobile_2 ?? '');
$landline_no       = stripslashes($landline_no ?? '');
$email_id          = stripslashes($email_id ?? '');
$permanent_address = stripslashes($permanent_address ?? '');
$door_no           = stripslashes($door_no ?? '');
$street            = stripslashes($street ?? '');
$post              = stripslashes($post ?? '');
$taluk             = stripslashes($taluk ?? '');
$district          = stripslashes($district ?? '');
$state             = stripslashes($state ?? '');
$country           = stripslashes($country ?? '');
$pincode           = stripslashes($pincode ?? '');
$communication_address=stripslashes($communication_address);
//$c_quarters_date=stripslashes($c_quarters_date);
if($c_quarters_date!=''&& $c_quarters_date!='0000-00-00')
$c_quarters_date=date('d-m-Y',strtotime($c_quarters_date));
else
$c_quarters_date='';
$c_door_no=stripslashes($c_door_no);
$c_street=stripslashes($c_street);
$c_post=stripslashes($c_post);
$c_taluk=stripslashes($c_taluk);
$c_district=stripslashes($c_district);
$c_state=stripslashes($c_state);
$c_country=stripslashes($c_country);
$c_pincode=stripslashes($c_pincode);

$pvt_clinic_name=stripslashes($pvt_clinic_name);
$pvt_clinic_city=stripslashes($pvt_clinic_city);
$pvt_clinic_remarks=stripslashes($pvt_clinic_remarks);

$b_ac_no=stripslashes($b_ac_no);
$b_ac_name=stripslashes($b_ac_name);
$b_name=stripslashes($b_name);
$b_branch=stripslashes($b_branch);
$b_ifsc=stripslashes($b_ifsc);
$staff_caste=stripslashes($staff_caste);


$t_language_known=stripslashes($t_language_known);

$language_known=explode(',',$t_language_known);

/************** Languages Known **************/
$language_known_div='<div class="col-sm-6 student_container1">
        <section class="panel">
        <header class="panel-heading">
      Languages Known
        </header>
          <div class="col-sm-12">
        <div class="form" style="overflow-y:scroll;overflow-x: hidden;height:320px;">';
$e_counter=0;
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Languages Known"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
	 $c_id=$row_section['id'];
	 $category_name=$row_section['category_name'];
	 $category_sname=$row_section['category_sname'];
	 $category_name=stripslashes($category_name);
	 $category_sname=stripslashes($category_sname);
	 if($e_counter%2==0)
	 $class_name='inner_content_bg2';
	 else
	 $class_name='';
	 if(in_array($c_id,$language_known)==true)
	 $checked='checked';
	 else
	 $checked='';

	 $language_known_div.="<div class='form-group '>
		 <div class='col-sm-4'>
    <label for='language_known_$e_counter'  title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</label></div>
        <div class='col-sm-1'>
         <label><input type='checkbox' name='language_known[]' id='language_known_$e_counter' value='$c_id' class='form-control' $checked> </label></div>
            </div>";
	 $e_counter++;
}
$language_known_div.='</div>
        </div>
        </section>
        </div>';

/***********Staff Religion***************************/

$religion_details.='<select name="religion" class="form-control" id="religion">
            <option value="">-- Select one --</option>';

              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Religion"  AND del!=0 ORDER BY category_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
             {
              $s_id=$row_section['id'];
              $category_name=$row_section['category_name'];
              $category_sname=$row_section['category_sname'];
            if($staff_religion==$s_id)
             $religion_details.='<option value="'.$s_id.'" selected="selected">'.stripslashes($category_name).'</option>';
			 else
			  $religion_details.='<option value="'.$s_id.'">'.stripslashes($category_name).'</option>';
             }

         $religion_details.=' </select>';

/***********Staff Community***************************/

$community_details='<select name="community" class="form-control" id="community">
            <option value="">-- Select one --</option>';

              $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Community"  AND del!=0 ORDER BY category_order ASC');
              while(($row_section=mysqli_fetch_array($sql_section))!=false)
             {
              $s_id=$row_section['id'];
              $category_name=$row_section['category_name'];
              $category_sname=$row_section['category_sname'];
			   if($staff_community==$s_id)
              $community_details.='<option value="'.$s_id.'" selected="selected">'.stripslashes($category_name).'</option>';
			   else
	           $community_details.='<option value="'.$s_id.'">'.stripslashes($category_name).'</option>';
             }

          $community_details.='</select>';

/***********Job Type***************************/

if($job_type=='Part Time')
{
$job_type_details='<label><input name="job_type" type="radio" value="Full Time">
Full Time</label>
<label><input name="job_type" type="radio" value="Part Time" checked="checked"/>
Part Time</label>';
}
else
{
$job_type_details='<label><input name="job_type" type="radio" value="Full Time" checked="checked">
Full Time</label>
<label><input name="job_type" type="radio" value="Part Time"/>
Part Time</label>';
}
/*****************Category****************/
/*$job_cat_array=array("Administration","Office","Teaching","Non Teaching","Special Teaching","IT Department","Library","RIT Support","RIT Transport");*/
$job_category_details='<select name="job_category" class="form-control" id="job_category">
		 <option value="">-- Select --</option>';
		 $sql_dpt=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC');
		 while(($row_dept=mysqli_fetch_array($sql_dpt))!=false)
		 {
$s_id=$row_dept['id'];
                                                                  $category_name=$row_dept['category_name'];

	 if($s_id==$job_category)
	 {
	 $job_category_details.='<option value="'.$s_id.'" selected="selected">'.$category_name.'</option>';
	 }
	 else
	 {
	 $job_category_details.='<option value="'.$s_id.'">'.$category_name.'</option>';
	 }
	 }
$job_category_details.='</select>';

/*****************Blood Group ****************/


$blood_group_details='<select name="blood_group" class="form-control" id="blood_group">
            <option value="">-- Select one --</option>';

            $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="BloodGroup"  AND del!=0 ORDER BY category_order ASC');
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
           {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];
            $category_sname=$row_section['category_sname'];
          if($staff_bg==$s_id)
          $blood_group_details.='<option value="'.$s_id.'" selected="selected">'.stripslashes($category_name).'</option>';
		  else
		   $blood_group_details.='<option value="'.$s_id.'">'.stripslashes($category_name).'</option>';
           }

          $blood_group_details.='</select>';



 $staff_title=trim(strtolower($staff_title));

	         $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  edu_setup_tb WHERE category="Staff Name Title"  AND del!=0 ORDER BY category_order ASC');
			  $fchecked=' checked ';
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
           {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];

			if(trim(strtolower($staff_title))==strtolower($category_name))
            $title_details.='<label><input type="radio"  name="staff_title" checked value="'.$category_name.'"> '.stripslashes($category_name).'</label> ';
			else
			 $title_details.='<label><input type="radio"  name="staff_title" value="'.$category_name.'"> '.stripslashes($category_name).'</label> ';
            $fchecked='';
           }


if(trim(strtolower($staff_gender))=='male')
{
$gender_detail='<label><input name="staff_gender" id="staff_gender" type="radio" value="Male" checked="checked" onclick="call_name_title()" /> Male </label>
			 <label><input name="staff_gender" type="radio" value="Female"  onclick="call_name_title()"/> Female </label>';
	 }
else
{
$gender_detail='<label><input name="staff_gender" id="staff_gender" type="radio" value="Male" onclick="call_name_title()"/> Male</label>
			<label> <input name="staff_gender" type="radio" value="Female" checked="checked" onclick="call_name_title()"/> Female</label>';
}

if(trim(strtolower($unit_type))=='i')
{
$unit_detail='<label><input name="unit_type" id="unit_type" type="radio" value="I" checked="checked"/> I&nbsp;&nbsp; </label>
			 <label><input name="unit_type" type="radio" value="II" /> II </label>';
	 }
else
{
$unit_detail='<label><input name="unit_type" id="unit_type" type="radio" value="I"/> I&nbsp;&nbsp;</label>
			<label> <input name="unit_type" type="radio" value="II" checked="checked"/> II</label>';
}


 $class_type_detail='<select name="class_type[]" id="class_type" multiple  class="form-control multiple_check" >';
 $sql_c_academic='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1 ORDER BY id ASC';
 $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
 while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
 {
 $r_class_type=$row_c_academic['course_name'];
 if(in_array($r_class_type,$class_type)==true)
 $class_type_detail.='<option value="'.$r_class_type.'" selected="selected" >'.$r_class_type.'</option>';
 else
 $class_type_detail.='<option value="'.$r_class_type.'"  >'.$r_class_type.'</option>';
 }
	 $class_type_detail.='</select>';

	 $sql_desc="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND is_academic=1 ORDER BY id ASC LIMIT 0,1";
	 $result_desc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_desc);
	 $row_desc=mysqli_fetch_array($result_desc);
	 $e_department=$row_desc['department'];
	 $e_designation=$row_desc['designation'];


 $subject_specialization_detail='<select name="subject_specialization" id="subject_specialization"  class="form-control" disabled ><option value="">--Select--</option>';
 $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 if($c_id==$e_department)
 $subject_specialization_detail.='<option value="'.$c_id.'" selected="selected" >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 else
 $subject_specialization_detail.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
 }
 $subject_specialization_detail.='</select>';

 $designation_detail='<select name="designation" id="designation"  class="form-control"   disabled><option value="">--Select--</option>';
 if($e_department){
 $sql_section='SELECT * FROM  staff_desg_master WHERE d_id="'.$e_department.'"  AND del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 if( $c_id ==$e_designation)
 $designation_detail.='<option value="'.$c_id.'" selected="selected"  >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 else
 $designation_detail.='<option value="'.$c_id.'"  >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 }
 }
 $designation_detail.='</select>';



	 $attendance_option_details='<span id="attendance_span"><select name="attendance" id="attendance" class="form-control" >  <option value="">--Select--</option>';
	 //if(trim(strtolower($payroll_type))=='fixed')
   if (trim(strtolower($payroll_type ?? '')) == 'fixed')
	 {
	 $payroll_type_detail='<label><input type="radio" value="academic" name="payroll_type"  onclick="call_att_type(\'academic\')" />Academic</label> <label><input type="radio" value="fixed" name="payroll_type" checked onclick="call_att_type(\'fixed\')"  />Fixed </label>';

	 $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
	 $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
	 while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
	 {
	 $id_1=$rows_cat['id'];
	 $payroll_type_1=$rows_cat['payroll_type'];
	 $payroll_type_1=stripslashes($payroll_type_1);
	 if($att_category==$id_1)
	 $attendance_option_details.=" <option value='$id_1' selected>$payroll_type_1</option>";
	 else
	 $attendance_option_details.=" <option value='$id_1'>$payroll_type_1</option>";
	 }

	 }
	 else
	 {
	 $payroll_type_detail='<label><input type="radio" value="academic" name="payroll_type" checked onclick="call_att_type(\'academic\')" />Academic </label><label><input type="radio" value="fixed" name="payroll_type" onclick="call_att_type(\'fixed\')"  />Fixed </label>';

	 $sql_att="Select * from basic_attendance_setup_tb  where del=1 ORDER BY id ASC ";
	 $result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);
	 while(($rows_att=mysqli_fetch_array($result_att))!=false)
	 {
	 $r_staff_category=$rows_att['staff_category'];
	 $r_morning_in=$rows_att['morning_in'];
	 $r_morning_out=$rows_att['morning_out'];
	 $r_evening_in=$rows_att['evening_in'];
	 $r_id=$rows_att['id'];
	 if($att_category==$r_id)
	 $attendance_option_details.=" <option value='$r_id' selected='selected'>$r_staff_category (".substr($r_morning_in,0,-3)."-".substr($r_evening_in,0,-3).")</option>";
	 else
	 $attendance_option_details.=" <option value='$r_id'>$r_staff_category (".substr($r_morning_in,0,-3)."-".substr($r_evening_in,0,-3).")</option>";
	 }
	 }
	 $attendance_option_details.='</select></span>';


if(trim(strtolower($marital_status))=='married')
{
$marital_status_detail=' <label><input name="marital_status" id="marital_status" type="radio" value="Unmarried" onclick="call_name_title()"/> Unmarried&nbsp; </label><label><input name="marital_status" id="marital_status" type="radio" value="Married" checked="checked" onclick="call_name_title()"/> Married&nbsp; </label>';
}
else
{
$marital_status_detail='<label> <input name="marital_status" id="marital_status" type="radio" value="Unmarried" checked="checked" onclick="call_name_title()"/> Unmarried&nbsp; </label><label><input name="marital_status" id="marital_status" type="radio" value="Married" onclick="call_name_title()"/> Married&nbsp; </label>';
}


if((trim(strtolower($staff_gender))=='female') && (trim(strtolower($marital_status))=='married'))
{
$spouse_name_label="Spouse's Name";
}
else
{
$spouse_name_label="Father's Name";
}

/*
$ug_RIT_council_detail='<select name="ug_RIT_council" id="ug_RIT_council"  class="form-control"   ><option value="">--Select--</option>';
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="RIT Council"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_name=stripslashes($category_name);
$category_sname=stripslashes($category_sname);
if( $c_id ==$d_ug_RIT_council)
$ug_RIT_council_detail.='<option value="'.$c_id.'" selected="selected" title="'.htmlentities($category_name,ENT_QUOTES).'" >'.htmlentities($category_sname,ENT_QUOTES).'</option>';
else
$ug_RIT_council_detail.='<option value="'.$c_id.'" title="'.htmlentities($category_name,ENT_QUOTES).'"  >'.htmlentities($category_sname,ENT_QUOTES).'</option>';
}
 $ug_RIT_council_detail.='</select>';

$pg_RIT_council_detail='<select name="pg_RIT_council" id="pg_RIT_council"  class="form-control"   ><option value="">--Select--</option>';
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="RIT Council"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_name=stripslashes($category_name);
$category_sname=stripslashes($category_sname);
if( $c_id ==$d_pg_RIT_council)
$pg_RIT_council_detail.='<option value="'.$c_id.'" selected="selected" title="'.htmlentities($category_name,ENT_QUOTES).'" >'.htmlentities($category_sname,ENT_QUOTES).'</option>';
else
$pg_RIT_council_detail.='<option value="'.$c_id.'" title="'.htmlentities($category_name,ENT_QUOTES).'"  >'.htmlentities($category_sname,ENT_QUOTES).'</option>';
}
 $pg_RIT_council_detail.='</select>';
*/

 $address_proof_detail='<select name="address_proof" id="address_proof"  class="form-control"   ><option value="">--Select--</option>';
 $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Address Proof"  AND del=1 ORDER BY category_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['category_name'];
 $category_sname=$row_section['category_sname'];
 $category_name=stripslashes($category_name);
 $category_sname=stripslashes($category_sname);
 if( $c_id ==$s_address_proof)
 $address_proof_detail.='<option value="'.$c_id.'" selected="selected" title="'.htmlentities($category_name,ENT_QUOTES).'" >'.htmlentities($category_sname,ENT_QUOTES).'</option>';
 else
 $address_proof_detail.='<option value="'.$c_id.'" title="'.htmlentities($category_name,ENT_QUOTES).'"  >'.htmlentities($category_sname,ENT_QUOTES).'</option>';
 }
	 $address_proof_detail.='</select>';


	 $identity_proof_detail='<select name="identity_proof" id="identity_proof"  class="form-control"  ><option value="">--Select--</option>';
	 $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Identity Proof"  AND del=1 ORDER BY category_order ASC';
	 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	 while(($row_section=mysqli_fetch_array($result_section))!=false)
	 {
	 $c_id=$row_section['id'];
	 $category_name=$row_section['category_name'];
	 $category_sname=$row_section['category_sname'];
	 $category_name=stripslashes($category_name);
	 $category_sname=stripslashes($category_sname);
	 if( $c_id ==$s_identity_proof)
	 $identity_proof_detail.='<option value="'.$c_id.'" selected="selected" title="'.htmlentities($category_name,ENT_QUOTES).'" >'.htmlentities($category_sname,ENT_QUOTES).'</option>';
	 else
	 $identity_proof_detail.='<option value="'.$c_id.'" title="'.htmlentities($category_name,ENT_QUOTES).'"  >'.htmlentities($category_sname,ENT_QUOTES).'</option>';
	 }
		 $identity_proof_detail.='</select>';





/////////////////////////FORM////////////////////////////////////////////
$form_data='
<div class="row">';
////////////////////////////////Staff Detials //////////////////////////////
$form_data.='<div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
        Staff Details </header>
        <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="staff_id" class="control-label col-sm-4">
            Staff ID    <span class="text-danger" >*</span>    </label>
        <div class="col-sm-7">  <span style="font-size:16px; font-weight:bold;">'.$staff_id.'</span>
         <input name="staff_id" type="hidden" class="form-control" id="staff_id" maxlength="6"  value="'.$staff_id.'" readonly required onKeyUp="validateStaffid(this)"/>
         </div>
        </div>

        <div class="form-group ">
        <label for="staff_title" class="control-label col-sm-4">
           Title <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">'.$title_details.'
        </div>
        </div>
        <div class="form-group ">
        <label for="staff_name" class="control-label col-sm-4">
          Staff Name<span class="text-danger" >*</span>
        </label>
        <div class="col-sm-7">
        <input name="staff_name" type="text" class="form-control" id="staff_name" maxlength="155" required value="'.$staff_name.'" />
        </div>
        </div>

        <div class="form-group ">
        <label  class="control-label col-sm-4">
          Initial
        </label>
        <div class="col-sm-7">
         <input name="staff_initial" type="text" class="form-control" id="staff_initial" value="'.$staff_initial.'"  maxlength="6" onKeyUp="dodacheck(this);"/>
        </div>
        </div>

        </div>
        </div>
        </section>
        </div>';

       ///////////////////////////////Job Details  //////////////////////////////
          $form_data.=' <div class="col-sm-6 student_container">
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
          <input name="joined_date" type="text" class="form-control calendar" id="joined_date" value="'.$joined_date.'"  maxlength="20"  />
        </div>
        </div>

        <div class="form-group ">
        <label for="job_category" class="control-label col-sm-4">
            Category
        </label>
        <div class="col-sm-7">'.$job_category_details.'</div>
        </div>
        <div class="form-group ">
        <label for="subject_specialization" class="control-label col-sm-4">
        Department
        </label>
        <div class="col-sm-7">'.$subject_specialization_detail.'</div>
        </div>

        <div class="form-group ">
          <label for="designation" class="control-label col-sm-4">
            Designation
          </label>
          <div class="col-sm-7" id="designation_span">'.$designation_detail.'</div>
        </div>

        <div class="form-group ">
        <label for="class_type" class="control-label col-sm-4">
          Levels
        </label>
        <div class="col-sm-7">'.$class_type_detail.'</div>
        </div>
<div class="form-group ">
        <label for="unit_type" class="control-label col-sm-4">
        Unit
        </label>
        <div class="col-sm-7">
           '.$unit_detail.'
        </div>
        </div>


        <div class="form-group " style="display:none;">
        <label for="job_type" class="control-label col-sm-4">
          Type
        </label>
        <div class="col-sm-7"> '.$job_type_details.'</div>
        </div>

        <div class="form-group "  style="display:none;">
        <label for="payroll_type" class="control-label col-sm-4">
        Att. Type
        </label>
        <div class="col-sm-7">'.$payroll_type_detail.'</div>
        </div>

        <div class="form-group " style="display:none;">
        <label for="attendance" class="control-label col-sm-4">
         Propsed In-time
        </label>
        <div class="col-sm-7">'.$attendance_option_details.' </div>
        </div>


        </div>
        </div>
        </section>
        </div>

		 </div>
		 <div class="row">';


       ////////////////////////////////Personal Details 1//////////////////////////////
        $form_data.='<div class="col-sm-6 student_container">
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
        <div class="col-sm-7">'.$gender_detail.'
        </div>
        </div>

        <div class="form-group ">
        <label for="d_o_b" class="control-label col-sm-4">
           DOB
        </label>
        <div class="col-sm-7">
         <input class="form-control calendar" id="d_o_b" name="d_o_b" maxlength="20"  value="'.$staff_dob.'"  type="text"  />
        </div>
        </div>
        <div class="form-group ">
        <label for="blood_group" class="control-label col-sm-4">
         Blood Group
        </label>
        <div class="col-sm-7">'.$blood_group_details.'</div>
        </div>

        <div class="form-group ">
          <label for="religion" class="control-label col-sm-4">
            Religion
          </label>
          <div class="col-sm-7">'.$religion_details.'</div>
        </div>
<div class="form-group ">
        <label for="community" class="control-label col-sm-4">
          Community
        </label>
        <div class="col-sm-7">'.$community_details.'</div>
        </div>
		<div class="form-group ">
        <label for="caste" class="control-label col-sm-4">
          Caste
        </label>
        <div class="col-sm-7">
          <input name="caste" type="text" class="form-control" id="caste" maxlength="70" onKeyUp="dodacheck(this);" value="'.$staff_caste.'"  list="caste_list"/>
        </div>
        </div>

		<div class="form-group ">
        <label for="marital_status" class="control-label col-sm-4">
        Marital Status
        </label>
        <div class="col-sm-7">
           '.$marital_status_detail.'
        </div>
        </div>
        
        
        <div class="form-group ">
        <label for="spouse_name" class="control-label col-sm-4" id="spouse_name_label">
       Spouse Name
        </label>
        <div class="col-sm-7">
		<input name="spouse_name" type="text" class="form-control" id="spouse_name" value="'.$spouse_name.'"  maxlength="155"/>

        </div>
        </div>


        </div>
        </div>
        </section>
        </div>';

 ////////////////////////////////Personal 2 //////////////////////////////
        $form_data.='<div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
        Personal 2
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label for="father_name" class="control-label col-sm-4">
           Father Name
        </label>
        <div class="col-sm-7">
       <input name="father_name" type="text" class="form-control" id="father_name" value="'.$father_name.'" maxlength="155" />
        </div>
        </div>
        
		<div class="form-group ">
        <label for="mobile_1" class="control-label col-sm-4">
           Mobile No.
        </label>
        <div class="col-sm-7">
         <input name="mobile_1" type="text" class="form-control" id="mobile_1"  value="'.$mobile_1.'" maxlength="15" onKeyUp="validatephone(this)"/>
        </div>
        </div>

        <div class="form-group ">
        <label for="mobile_2" class="control-label col-sm-4">
            Alternate Mobile No.
        </label>
        <div class="col-sm-7">
        <input name="mobile_2" type="text" class="form-control" id="mobile_2"  value="'.$mobile_2.'" maxlength="15" onKeyUp="validatephone(this)"/>
        </div>
        </div><div class="form-group ">
        <label for="email_id" class="control-label col-sm-4">
           Email ID
        </label>
        <div class="col-sm-7">
       <input name="email_id" type="text" class="form-control" id="email_id" value="'.$email_id.'" maxlength="155" />
        </div>
        </div>
	
	
	<div class="form-group ">
        <label for="landline_no" class="control-label col-sm-4">
           Landline No.
        </label>
        <div class="col-sm-7">
       <input name="landline_no" type="text" class="form-control" id="landline_no" value="'.$landline_no.'" maxlength="155" />
        </div>
        </div>

        </div>
        </div>
        </section>
        </div>


        </div>
<div class="row">';
       //////////////////////Proof of Address & Id Details////////////////////////
       $form_data.='  <div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
       Proof of Residence & Photo ID
        </header>
          <div class="col-sm-12">
        <div class="form">       
        
        <div class="form-group ">
          <label for="aadhar_no" class="control-label col-sm-4">
              Aadhar No
          </label>
          <div class="col-sm-7">
            <input name="aadhar_no" type="text" class="form-control" id="aadhar_no" maxlength="12" value="'.$d_aadhar_no.'" />
          </div>
          </div>
         <div class="form-group ">
          <label for="passport_no" class="control-label col-sm-4">
              Passport No
          </label>
          <div class="col-sm-7">
            <input name="passport_no" type="text" class="form-control" id="passport_no" maxlength="12" value="'.$d_passport_no.'" />
          </div>
          </div>
          <div class="form-group ">
          <label for="driving_lic" class="control-label col-sm-4">
              Driving License
          </label>
          <div class="col-sm-7">
            <input name="driving_lic" type="text" class="form-control" id="driving_lic" maxlength="20" value="'.$d_driving_lic.'" />
          </div>
          </div>
          <div class="form-group ">
          <label for="voter_id" class="control-label col-sm-4">
              Voter-ID No
          </label>
          <div class="col-sm-7">
            <input name="voter_id" type="text" class="form-control" id="voter_id" maxlength="12" value="'.$d_voter_id.'" />
          </div>
          </div>
          <div class="form-group ">
          <label for="eb_proof" class="control-label col-sm-4">
              Electricity Service No.
          </label>
          <div class="col-sm-7">
            <input name="eb_proof" type="text" class="form-control" id="eb_proof" maxlength="12" value="'.$d_eb_proof.'" />
          </div>
          </div>
          <div class="form-group ">
        <label  for="pan_no" class="control-label col-sm-4">
         PAN No.
        </label>
        <div class="col-sm-7">
          <input name="pan_no" type="text" class="form-control" id="pan_no" value="'.$s_pan_no.'"  maxlength="70" />
        </div>
        </div>
          <div class="form-group ">
          <label for="rental_agree" class="control-label col-sm-4">
              Quarters/Rental Agreement
          </label>
          <div class="col-sm-7">
            <input name="rental_agree" type="text" class="form-control" id="rental_agree" maxlength="25" value="'.$d_rental_agree.'" />
          </div>
          </div>
          
          
        </div>
        </div>
        </section>
        </div>';
 /*      //////////////////////Identity Details////////////////////////
       $form_data.='  <div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
       Identity Details
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
        <label  for="address_proof" class="control-label col-sm-4">
          Address Proof
        </label>
        <div class="col-sm-7">'.$address_proof_detail.'</div>
        </div>

        <div class="form-group ">
        <label for="address_proof_id" class="control-label col-sm-4">
          Address Proof ID
        </label>
        <div class="col-sm-7">
          <input name="address_proof_id" type="text" class="form-control" id="address_proof_id"  maxlength="70"  value="'.$s_address_proof_id.'"/>
        </div>
        </div>

        <div class="form-group ">
        <label  for="identity_proof" class="control-label col-sm-4">
         Identity Proof
        </label>
        <div class="col-sm-7">'.$identity_proof_detail.'</div>
        </div>

        <div class="form-group ">
        <label for="identity_proof_id" class="control-label col-sm-4">
         Identity Proof ID
        </label>
        <div class="col-sm-7">
            <input name="identity_proof_id" type="text" class="form-control" id="identity_proof_id"   value="'.$s_identity_proof_id.'" maxlength="70"/>
        </div>
        </div>

        </div>
        </div>
        </section>
        </div>'; */
        
               //////////////////////Present Working Details////////////////////////
       $form_data.='  <div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
       Present Working Details
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group ">
          <label for="appoi_order_no" class="control-label col-sm-5">
              Appointment Order No.
          </label>
          <div class="col-sm-7">
            <input name="appoi_order_no" type="text" class="form-control" id="appoi_order_no" maxlength="65" value="'.$appoi_order_no.'" />
          </div>
          </div>
        <div class="form-group ">
        <label for="appoi_order_date" class="control-label col-sm-5">
         Appointment Order Date
        </label>
        <div class="col-sm-7">
      <input name="appoi_order_date" type="text" class="form-control calendar" id="appoi_order_date"  maxlength="10" onKeyUp="validatephone(this)" value="'.$appoi_order_date.'" />
        </div>
        </div>
        
		<div class="form-group ">
        <label for="releaving_attachment" class="control-label col-sm-5">
        Resignation Letter Attachment
        </label>
        <div class="col-sm-7">
      <label for="releaving_attachment"><i class="icon-folder" style="font-sie:24px;border:1px solid black;padding: 25px;cursor:pointer;"></i></label>
      <input name="releaving_attachment" type="file" class="form-control" id="releaving_attachment" size="15" style="width:200px;"/>
			 <input name="hd_releaving_attachment" type="hidden" class="form-control" id="hd_releaving_attachment" size="15"  value="'.$releaving_attachment.'" style="display: none;visibility: none;" />
		 '.$releaving_attachment_link.'
        </div>
        </div>
        <div class="form-group ">
        <label for="releaving_date" class="control-label col-sm-5">
         Resignation Date
        </label>
        <div class="col-sm-7">
      <input name="releaving_date" type="text" class="form-control calendar" id="releaving_date"  maxlength="10" onKeyUp="validatephone(this)" value="'.$releaving_date.'" />
        </div>
        </div>
		<div class="form-group ">
        <label for="releaving_info" class="control-label col-sm-5">
         Resignation Reason
        </label>
        <div class="col-sm-7">
     <textarea name="releaving_info"  class="form-control" id="releaving_info">'.$releaving_info.'</textarea>
        </div>
        </div>

        </div>
        </div>
        </section>
        </div>
        
        
         </div>
<div class="row">';
        ////////////////////////////////Address  //////////////////////////////
           $form_data.='<div class="col-sm-6 student_container">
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
            <input name="door_no" type="text" class="form-control" id="door_no"  maxlength="155" value="'.$door_no.'" />
          </div>
          </div>

          <div class="form-group ">
          <label for="street" class="control-label col-sm-4">
              Street
          </label>
          <div class="col-sm-7">
            <input name="street" type="text" class="form-control" id="street" maxlength="255" value="'.$street.'" />
          </div>
          </div>
          <div class="form-group ">
          <label for="post" class="control-label col-sm-4">
            Post
          </label>
          <div class="col-sm-7">
          <input name="post" type="text" class="form-control" id="post" maxlength="70" value="'.$post.'" />
          </div>
          </div>

          <div class="form-group ">
            <label for="taluk" class="control-label col-sm-4">
              Taluk
            </label>
            <div class="col-sm-7">
              <input name="taluk" type="text" class="form-control" id="taluk" maxlength="70"  value="'.$taluk.'" onKeyUp="dodacheck(this);"/>
          </div>
          </div>

          <div class="form-group ">
          <label for="district" class="control-label col-sm-4">
            District
          </label>
          <div class="col-sm-7">
            <input name="district" type="text" class="form-control" id="district" maxlength="70" onKeyUp="dodacheck(this);" value="'.$district.'"/>
          </div>
          </div>

          <div class="form-group ">
          <label for="state" class="control-label col-sm-4">
            State
          </label>
          <div class="col-sm-7"> <select name="state" class="form-control" id="state" >
      <option value="">-- Select one --</option>';
      $dist_array=array( "Andaman and Nicobar Islands", "Andhra Pradesh", "Arunachal Pradesh", "Assam", "Bihar", "Chandigarh", "Chhattisgarh", "Dadra and Nagar Haveli", "Daman and Diu", "Delhi", "Goa", "Gujarat", "Haryana", "Himachal Pradesh", "Jammu and Kashmir", "Jharkhand", "Karnataka", "Kerala", "Lakshadweep", "Madhya Pradesh", "Maharashtra", "Manipur", "Meghalaya", "Mizoram", "Nagaland", "Odisha", "Puducherry", "Punjab", "Rajasthan", "Sikkim", "Tamil Nadu", "Telangana", "Tripura", "Uttar Pradesh", "Uttarakhand", "West Bengal");
      foreach($dist_array as $dist)
      {
        if(strtolower(trim($state))==strtolower(trim($dist)))
        $form_data.="<option value='".trim($dist)."' selected>".trim($dist)."</option>";
        else
        $form_data.="<option value='".trim($dist)."'>".trim($dist)."</option>";
      }
    $form_data.='</select>
          </div>
          </div>

          <div class="form-group ">
          <label for="pincode" class="control-label col-sm-4">
            Pincode
          </label>
          <div class="col-sm-7">
            <input name="pincode" type="text" class="form-control" id="pincode" maxlength="6" value="'.$pincode.'" onKeyUp="validatephone(this)"/>
          </div>
          </div>

          </div>
          </div>
          </section>
          </div>';
          
          ////////////////////////////////Communication Address  //////////////////////////////
           $form_data.='<div class="col-sm-6 student_container">
          <section class="panel">
          <header class="panel-heading">
          Communication Address<label>&nbsp</label><input type="checkbox" name="communication_address" id="communication_address" value="1" onclick="call_quarters_status()" '.($communication_address==1?"checked":"").'/></header><span id="quar" '.($communication_address==1?'':'style="display:none;"').' ><input name="quarters_date" type="text" class="form-control calendar" id="quarters_date"  maxlength="10" onKeyUp="validatephone(this)" value="'.$c_quarters_date.'" /> </span>
            
            <div class="col-sm-12">
          <div class="form">
          <div class="form-group ">
          <label for="c_door_no" class="control-label col-sm-4">
              Door No.
          </label>
          <div class="col-sm-7">
            <input name="c_door_no" type="text" class="form-control" id="c_door_no"  maxlength="155" value="'.$c_door_no.'" />
          </div>
          </div>

          <div class="form-group ">
          <label for="c_street" class="control-label col-sm-4">
              Street
          </label>
          <div class="col-sm-7">
            <input name="c_street" type="text" class="form-control" id="c_street" maxlength="255" value="'.$c_street.'" />
          </div>
          </div>
          <div class="form-group ">
          <label for="c_post" class="control-label col-sm-4">
            Post
          </label>
          <div class="col-sm-7">
          <input name="c_post" type="text" class="form-control" id="c_post" maxlength="70" value="'.$c_post.'" />
          </div>
          </div>

          <div class="form-group ">
            <label for="c_taluk" class="control-label col-sm-4">
              Taluk
            </label>
            <div class="col-sm-7">
              <input name="c_taluk" type="text" class="form-control" id="c_taluk" maxlength="70"  value="'.$c_taluk.'" onKeyUp="dodacheck(this);"/>
          </div>
          </div>

          <div class="form-group ">
          <label for="c_district" class="control-label col-sm-4">
            District
          </label>
          <div class="col-sm-7">
            <input name="c_district" type="text" class="form-control" id="c_district" maxlength="70" onKeyUp="dodacheck(this);" value="'.$c_district.'"/>
          </div>
          </div>

          <div class="form-group ">
          <label for="c_state" class="control-label col-sm-4">
            State
          </label>
          <div class="col-sm-7">
            <input name="c_state" type="text" class="form-control" id="c_state" maxlength="70" onKeyUp="dodacheck(this);" value="'.$c_state.'"/>
          </div>
          </div>

          <div class="form-group ">
          <label for="c_pincode" class="control-label col-sm-4">
            Pincode
          </label>
          <div class="col-sm-7">
            <input name="c_pincode" type="text" class="form-control" id="c_pincode" maxlength="6" value="'.$c_pincode.'" onKeyUp="validatephone(this)"/>
          </div>
          </div>
        

          </div>
          </div>
          </section>
          </div>
          

        </div>
        
        '.staff_edu($st_id).staff_exp($st_id).'
       <div class="row">';
        
           //////////////////////Previos Working Details////////////////////////
       $form_data.='  <div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
       Last Working RIT Details
        </header>
          <div class="col-sm-12">
        <div class="form">
        <div class="form-group">
        <label for="pre_app_no"  class="control-label col-sm-4">
        Appointment Order No. & Date
        </label>
        <div class="col-sm-7">
          <input name="pre_app_no" type="text" placeholder="XXXXXX Dt: DD-MM-YYYY" class="form-control" id="pre_app_no"   value="'.$pre_app_no.'"  maxlength="255" />
        </div>
        </div>

        <div class="form-group">
        <label for="pre_reliv_no"  class="control-label col-sm-4">
        Reliving Order No. & Date
        </label>
        <div class="col-sm-7">
          <input name="pre_reliv_no" type="text" placeholder="XXXXXX Dt: DD-MM-YYYY" class="form-control" id="pre_reliv_no"   value="'.$pre_reliv_no.'"  maxlength="255" />
        </div>
        </div>
        
        <div class="form-group">
        <label for="pre_exp_no"  class="control-label col-sm-4">
        Experience Certificate No. & Date
        </label>
        <div class="col-sm-7">
          <input name="pre_exp_no" type="text" placeholder="XXXXXX Dt: DD-MM-YYYY" class="form-control" id="pre_exp_no"   value="'.$pre_exp_no.'"  maxlength="255" />
        </div>
        </div>
        
       </div>
        </div>
        </section>
        </div>';
        
    
 
  
              ///////////////Private Clinic Details////////////////////////
       $form_data.='  <div class="col-sm-6 student_container">
        <section class="panel">
        <header class="panel-heading">
       Private Practice Details
        </header>
          <div class="col-sm-12">
        <div class="form">
         <div class="form-group ">
        <label  for="pvt_clinic_name" class="control-label col-sm-5">
         Practicing Clinic Name
        </label>
        <div class="col-sm-7">
          <input name="pvt_clinic_name" type="text" class="form-control" id="pvt_clinic_name" value="'.$pvt_clinic_name.'"  maxlength="155" />
        </div>
        </div>
		 <div class="form-group ">
        <label  for="pvt_clinic_city" class="control-label col-sm-5">
         Clinic at
        </label>
        <div class="col-sm-7">
          <input name="pvt_clinic_city" type="text" class="form-control" id="pvt_clinic_city" value="'.$pvt_clinic_city.'"  maxlength="70" />
        </div>
        </div>
		 <div class="form-group ">
        <label  for="pvt_clinic_remarks" class="control-label col-sm-5">
         Working Details
        </label>
        <div class="col-sm-7">
     <textarea name="pvt_clinic_remarks"  class="form-control" id="pvt_clinic_remarks">'.$pvt_clinic_remarks.'</textarea>
        </div>
        </div>

        </div>
        </div>
        </section>
        </div>
        
        
         </div>      
          
           <div class="row">';
        ////////////////////////////////Extension Activities //////////////////////////////
         $form_data.=ec_activities($st_id);

         ////////////////////////////////Add-on Skillsets //////////////////////////////
       $form_data.= $language_known_div;

    ////////////////////////////////Bank Details   //////////////////////////////
		 $form_data.='<div class="col-sm-6 student_container1">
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
        <input name="b_ac_no" type="text"  class="form-control" id="b_ac_no"  maxlength="255"  value="'.$b_ac_no.'" />
        </div>
        </div>

        <div class="form-group ">
        <label for="b_ac_name" class="control-label col-sm-5">
         A/c Name
        </label>
        <div class="col-sm-7">
      <input name="b_ac_name" type="text" class="form-control" id="b_ac_name" maxlength="70" value="'.$b_ac_name.'" />
        </div>
        </div>
        <div class="form-group ">
        <label for="b_name" class="control-label col-sm-5">
      Bank Name
        </label>
        <div class="col-sm-7">
        <select name="b_name" id="b_name"  class="form-control"  ><option value=""  >--Select--</option>';

        $sql_b=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  edu_setup_tb WHERE category="Bank"  AND del=1 ORDER BY category_order ASC');
        while(($row_b=mysqli_fetch_array($sql_b))!=false)
        {
                  $b_id=$row_b['id'];
                  $b_category_name=$row_b['category_name'];
                  $b_category_sname=$row_b['category_sname'];
                  $b_sub_category=$row_b['sub_category'];
                  $b_category_name=stripslashes($b_category_name);
                  $b_category_sname=stripslashes($b_category_sname);
                  $b_sub_category=stripslashes($b_sub_category);

             if($b_name==$b_id)
             $form_data.="<option value='$b_id'  selected>".htmlentities($b_category_name,ENT_QUOTES)."</option>";
             else
             $form_data.="<option value='$b_id' >".htmlentities($b_category_name,ENT_QUOTES)."</option>";
        }

       $form_data.=' </select>
        </div>
        </div>

        <div class="form-group ">
        <label  for="b_branch" class="control-label col-sm-5">
         Branch
        </label>
        <div class="col-sm-7">
          <input name="b_branch" type="text" class="form-control" id="b_branch" value="'.$b_branch.'"  maxlength="70" />
        </div>
        </div>

        <div class="form-group ">
        <label for="b_ifsc" class="control-label col-sm-5">
         IFSC Code
        </label>
        <div class="col-sm-7">
        <input name="b_ifsc" type="text" class="form-control" id="b_ifsc" value="'.$b_ifsc.'"  maxlength="70"/>
        </div>
        </div>
    <div class="form-group ">
        <label for="pan_no" class="control-label col-sm-5">
            Pan No    <span class="text-danger" >*</span>    </label>
        <div class="col-sm-7">  <span style="font-size:14px; font-weight:bold;">'.$s_pan_no.'</span>
                </div>
        </div>
        

        <div class="form-group ">
        <label  for="pfa_no" class="control-label col-sm-5">
         PF Acc.No.
        </label>
        <div class="col-sm-7">
          <input name="pfa_no" type="text" class="form-control" id="pfa_no" value="'.$s_pf_ac_no.'"  maxlength="70" />
        </div>
        </div>



        </div>
        </div>
        </section>
        </div>


        </div>
 
		'.staff_award($st_id).'



        <div class="row">

          <div class="col-sm-12">
          <section class="panel">
          <div class="col-sm-offset-2 col-sm-10 padding-tb15">
                <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Update Profile</button>
				 <input name="st_id" type="hidden" class="input"  value="'.$st_id.'"/>
				 <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
          </div>
          </section>
          </div>
        </div>

';

return $form_data;
}
function staff_edu($st_id)
{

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
		$temp_dropdown_details['course']['comb'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
		$temp_dropdown_details['course']['name'][$s_id]=htmlentities($category_sname,ENT_QUOTES);
		$temp_dropdown_details['course']['title'][$s_id]=htmlentities($category_name,ENT_QUOTES);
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
		$temp_dropdown_details['degree']['comb'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
		$temp_dropdown_details['degree']['name'][$s_id]=htmlentities($category_sname,ENT_QUOTES);
		$temp_dropdown_details['degree']['title'][$s_id]=htmlentities($category_name,ENT_QUOTES);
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
		$temp_dropdown_details['major']['comb'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
		$temp_dropdown_details['major']['name'][$s_id]=htmlentities($category_sname,ENT_QUOTES);
		$temp_dropdown_details['major']['title'][$s_id]=htmlentities($category_name,ENT_QUOTES);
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
		$temp_dropdown_details['university']['comb'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
		$temp_dropdown_details['university']['name'][$s_id]=htmlentities($category_sname,ENT_QUOTES);
		$temp_dropdown_details['university']['title'][$s_id]=htmlentities($category_name,ENT_QUOTES);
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
		$temp_dropdown_details['course_type']['comb'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
		$temp_dropdown_details['course_type']['name'][$s_id]=htmlentities($category_sname,ENT_QUOTES);
		$temp_dropdown_details['course_type']['title'][$s_id]=htmlentities($category_name,ENT_QUOTES);
}


$sql_section='SELECT * FROM  edu_setup_tb WHERE category="RIT Council"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['reg_council']['comb'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
		$temp_dropdown_details['reg_council']['name'][$s_id]=htmlentities($category_sname,ENT_QUOTES);
		$temp_dropdown_details['reg_council']['title'][$s_id]=htmlentities($category_name,ENT_QUOTES);
}


$staff_edu_details='<div class="row">';
         ////////////////////////////////Educational Qualification //////////////////////////////
         $staff_edu_details.='<div class="col-sm-12">
          <section class="panel">
          <header class="panel-heading">
         Educational Qualification
          </header>
            <div class="panel-body">
          <div class="form">
          <div class="form-group " id="profile_content"><div class="col-sm-12">
            <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="a_mySampleTable">
             <tr bgcolor="#CCCCCC">
             <td width="3%" >Sl</td>
             <td width="7%" >Course</td>
             <td width="8%" >Degree</td>
             <td width="12%"  nowrap>Major</td>
             <td width="5%"  nowrap>Stream</td>
      			 <td width="7%"  nowrap>YOP</td>
      			 <td width="5%"  nowrap>%</td>
      			 <td width="19%"  nowrap>Institution</td>
      			 <td width="3%"  nowrap title="#Attempt(s)">#Atp.</td>
      			  </tr>';

$sql_search="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$ecounter=0;
while(($row_search=mysqli_fetch_array($result_search))!=false)
{
$e_id=$row_search['id'];
$e_course_name=$row_search['course_name'];
$e_degree_name=$row_search['degree_name'];
$e_major_name=$row_search['major_name'];
$e_yop=$row_search['yop'];
$e_precentage=$row_search['precentage'];
$e_institution=$row_search['institution'];
$e_university=$row_search['university'];
$e_course_type=$row_search['course_type'];
$e_regi_no=$row_search['regi_no'];
$e_regi_date=$row_search['regi_date'];
$e_reg_council=$row_search['reg_council'];
$e_attempt=$row_search['attempt'];

if($e_regi_date!='' && $e_regi_date!='0000-00-00')
$e_regi_date=date('d-m-Y',strtotime($e_regi_date));
else
$e_regi_date='';

$temp_course_str='';
foreach($temp_dropdown_details['course']['name'] as $tmp_id => $tlabel)
{
$ttitle=$temp_dropdown_details['course']['title'][$tmp_id];
if($e_course_name==$tmp_id)
$temp_course_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'" selected>'.$tlabel.'</option>';
else
$temp_course_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'">'.$tlabel.'</option>';
}

$temp_degree_str='';
foreach($temp_dropdown_details['degree']['name'] as $tmp_id => $tlabel)
{
$ttitle=$temp_dropdown_details['degree']['title'][$tmp_id];
if($e_degree_name==$tmp_id)
$temp_degree_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'" selected>'.$tlabel.'</option>';
else
$temp_degree_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'">'.$tlabel.'</option>';
}


$temp_major_str='';
foreach($temp_dropdown_details['major']['name'] as $tmp_id => $tlabel)
{
$ttitle=$temp_dropdown_details['major']['title'][$tmp_id];
if($e_major_name==$tmp_id)
$temp_major_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'" selected>'.$tlabel.'</option>';
else
$temp_major_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'">'.$tlabel.'</option>';
}

$temp_university_str='';
foreach($temp_dropdown_details['university']['name'] as $tmp_id => $tlabel)
{
$ttitle=$temp_dropdown_details['university']['title'][$tmp_id];
if($e_university==$tmp_id)
$temp_university_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'" selected>'.$tlabel.'</option>';
else
$temp_university_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'">'.$tlabel.'</option>';
}

$temp_council_str='';
foreach($temp_dropdown_details['reg_council']['name'] as $tmp_id => $tlabel)
{
$ttitle=$temp_dropdown_details['reg_council']['title'][$tmp_id];
if($e_reg_council==$tmp_id)
$temp_council_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'" selected>'.$tlabel.'</option>';
else
$temp_council_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'">'.$tlabel.'</option>';
}

$temp_course_type_str='';
foreach($temp_dropdown_details['course_type']['name'] as $tmp_id => $tlabel)
{
$ttitle=$temp_dropdown_details['course_type']['title'][$tmp_id];
if($e_course_type==$tmp_id)
$temp_course_type_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'" selected>'.$tlabel.'</option>';
else
$temp_course_type_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'">'.$tlabel.'</option>';
}

// $e_yop=stripslashes($e_yop);
// $e_reg_no=stripslashes($e_reg_no);
// $e_precentage=stripslashes($e_precentage);
// $e_institution=stripslashes($e_institution);

// ✅ Safe for PHP 8.2+
$e_yop         = stripslashes($e_yop ?? '');
$e_reg_no      = stripslashes($e_reg_no ?? '');
$e_precentage  = stripslashes($e_precentage ?? '');
$e_institution = stripslashes($e_institution ?? '');

 $staff_edu_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" rowspan="2"><label>'.($ecounter+1).'</label></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_id[]" id="e_id[]" type="hidden" value="'.$e_id.'" /><select name="e_course_name[]" id="e_course_name_' . $ecounter . '" class="form-control edu_select" ><option value="">--Sel--</option>'.$temp_course_str.'</select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_degree_name[]" id="e_degree_name_' . $ecounter . '" class="form-control edu_select"    onchange="call_allied_subject('.$ecounter.')"><option value="">--Sel--</option>'.$temp_degree_str.'</select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_major_name[]" id="e_major_name_' . $ecounter . '" class="form-control edu_select"  onchange="call_allied_subject('.$ecounter.')"><option value="">--Sel--</option>'.$temp_major_str.'</select></td>
      <td valign="middle" nowrap="nowrap"><select name="e_course_type[]" id="e_course_type_' . $ecounter . '" class="form-control"><option value="">--Sel--</option>'.$temp_course_type_str.'</select></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_yop[]" id="e_yop_' . $ecounter . '" class="form-control" type="text"  maxlength="9" value="'.htmlentities($e_yop,ENT_QUOTES).'"  /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_precentage[]" id="e_precentage_' . $ecounter . '" class="form-control" type="text" maxlength="5" value="'.htmlentities($e_precentage,ENT_QUOTES).'"  /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_institution[]" id="e_institution_' . $ecounter . '" class="form-control" type="text"  maxlength="255" value="'.htmlentities($e_institution,ENT_QUOTES).'" /></td>
	  <td valign="middle" nowrap="nowrap" rowspan="2"><input name="e_attempt[]" id="e_attempt_' . $ecounter . '" class="form-control" type="text" maxlength="3" value="'.htmlentities($e_attempt,ENT_QUOTES).'"  /></td>
	';
	  $staff_edu_details.='</td>
					</tr>
<tr>
					<td colspan="7" class="no-padding">
					<table cellpadding="3" cellspacing="0"  class="no-margin table table-bordered">
					<tr>
	   	   <td><label> University:<select name="e_university[]" id="e_university_' . $ecounter . '" class="form-control" ><option value="">--University--</option>'.$temp_university_str.'</select></label></td>
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.No.:<input name="e_regi_no[]" id="e_regi_no_' . $ecounter . '" class="form-control" type="text"  maxlength="15" value="'.htmlentities($e_regi_no,ENT_QUOTES).'"  /></label></td>
	   	   
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.Date:<input name="e_regi_date[]" id="e_regi_date_'.$ecounter.'" class="form-control calendar" type="text"  maxlength="10" placeholder="DD-MM-YYYY" onclick="displayCalendar(document.getElementById(\'e_regi_date_'.$ecounter.'\'),\'dd-mm-yyyy\',this);" value="' . $e_regi_date . '"/></label></td>
	   	   
	 
	   	   <td valign="middle" nowrap="nowrap"><label> State Council:<select name="e_reg_council[]" id="e_reg_council_' . $ecounter . '" class="form-control" ><option value="">--Sel--</option>'.$temp_council_str.'</select></label></td>

					</tr>
					</table>
					</td>
					</tr>';
	$ecounter++;
}
}
else
{
$staff_edu_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" rowspan="2" class="label">1</td>
	  <td valign="middle" nowrap="nowrap"><select name="e_course_name[]" id="e_course_name_0" class="form-control edu_select"><option value="">--Sel--</option>'.$temp_dropdown_details['course']['comb'].'</select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_degree_name[]" id="e_degree_name_0" class="form-control edu_select" onchange="call_allied_subject(0)"><option value="">--Sel--</option>'.$temp_dropdown_details['degree']['comb'].'</select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_major_name[]" id="e_major_name_0" class="form-control edu_select" onchange="call_allied_subject(0)"><option value="">--Sel--</option>'.$temp_dropdown_details['major']['comb'].'</select></td>
	 <td valign="middle" nowrap="nowrap"><select name="e_course_type[]" id="e_course_type_0" class="form-control" ><option value="">--Sel--</option>'.$temp_dropdown_details['course_type']['comb'].'</select></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_yop[]" id="e_yop_0" class="form-control" type="text" size="8" maxlength="9" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_precentage[]" id="e_precentage_0" class="form-control" type="text" size="3" maxlength="5" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_institution[]" id="e_institution_0" class="form-control edu_text" type="text"  maxlength="255" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_attempt[]" id="e_attempt_0" class="form-control" type="text" size="3" maxlength="3" value="1"  /></td>
	  	</tr>
						<tr>
						<td colspan="7" class="no-padding">
					<table cellpadding="3" cellspacing="0"  class="no-margin table table-bordered">
					<tr>

	   	   <td><select name="e_university[]" id="e_university_0" class="form-control" ><option value="">--Sel--</option>'.$temp_dropdown_details['university']['name'] .'</select></td>
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.No.:</label><input name="e_reg_no[]" id="e_reg_no_0" class="form-control" type="text"  maxlength="15" value=""  /></td>
	   	   
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.Date:<input name="e_regi_date[]" id="e_regi_date_0" class="form-control calendar " type="text" size="8" maxlength="10" placeholder="DD-MM-YYYY" onclick="displayCalendar(document.getElementById(\'e_regi_date_0\'),\'dd-mm-yyyy\',this);"/></label></td>
	   	   
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.Council:</label><select name="e_reg_council[]" id="e_reg_council_0" class="form-control" ><option value="">--Sel--</option>'.$temp_dropdown_details['reg_council']['name'].'</select></td>
	</tr>
					</table>
					</td>
						</tr>';
}



$staff_edu_details.='</table>
          </div>

          <div class="col-sm-12 text-right">
            <input name="button3" type="button" class="btn btn-sm btn-info" onClick="a_subject_addRow()" value="+" />
			 <input name="button3" type="button" class="btn btn-sm btn-info" onclick="a_subject_removeRow()" value="-" />
          </div>
          </div>



          </div>
          </div>
          </section>
          </div>

        </div>';


return $staff_edu_details;
}
function staff_attachm($st_id)
{

/////////////////////////////Get attach Category////////////////////



$sql_search="SELECT * FROM staff_attachment_tb WHERE del=1 AND s_id='$st_id' ORDER BY id ASC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$ecounter=0;
while(($row_search=mysqli_fetch_array($result_search))!=false)
{
$at_id=$row_search['id'];
$at_attach_id=$row_search['attach_id'];
$at_attach_file=$row_search['attach_file'];




$e_yop=stripslashes($e_yop);
$e_reg_no=stripslashes($e_reg_no);
$e_precentage=stripslashes($e_precentage);
$e_institution=stripslashes($e_institution);
 $staff_edu_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" rowspan="2"><label>'.($ecounter+1).'</label></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_id[]" id="e_id[]" type="hidden" value="'.$e_id.'" /><select name="e_course_name[]" id="e_course_name_' . $ecounter . '" class="form-control edu_select" ><option value="">--Sel--</option>'.$temp_course_str.'</select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_degree_name[]" id="e_degree_name_' . $ecounter . '" class="form-control edu_select"    onchange="call_allied_subject('.$ecounter.')"><option value="">--Sel--</option>'.$temp_degree_str.'</select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_major_name[]" id="e_major_name_' . $ecounter . '" class="form-control edu_select"  onchange="call_allied_subject('.$ecounter.')"><option value="">--Sel--</option>'.$temp_major_str.'</select></td>
      <td valign="middle" nowrap="nowrap"><select name="e_course_type[]" id="e_course_type_' . $ecounter . '" class="form-control"><option value="">--Sel--</option>'.$temp_course_type_str.'</select></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_yop[]" id="e_yop_' . $ecounter . '" class="form-control" type="text"  maxlength="9" value="'.htmlentities($e_yop,ENT_QUOTES).'"  /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_precentage[]" id="e_precentage_' . $ecounter . '" class="form-control" type="text" maxlength="5" value="'.htmlentities($e_precentage,ENT_QUOTES).'"  /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_institution[]" id="e_institution_' . $ecounter . '" class="form-control" type="text"  maxlength="255" value="'.htmlentities($e_institution,ENT_QUOTES).'" /></td>
	  <td valign="middle" nowrap="nowrap" rowspan="2"><input name="e_attempt[]" id="e_attempt_' . $ecounter . '" class="form-control" type="text" maxlength="3" value="'.htmlentities($e_attempt,ENT_QUOTES).'"  /></td>
	';
	  $staff_edu_details.='</td>
					</tr>
<tr>
					<td colspan="7" class="no-padding">
					<table cellpadding="3" cellspacing="0"  class="no-margin table table-bordered">
					<tr>
	   	   <td><label> University:<select name="e_university[]" id="e_university_' . $ecounter . '" class="form-control" ><option value="">--University--</option>'.$temp_university_str.'</select></label></td>
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.No.:<input name="e_regi_no[]" id="e_regi_no_' . $ecounter . '" class="form-control" type="text"  maxlength="15" value="'.htmlentities($e_regi_no,ENT_QUOTES).'"  /></label></td>
	   	   
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.Date:<input name="e_regi_date[]" id="e_regi_date_'.$ecounter.'" class="form-control calendar" type="text"  maxlength="10" placeholder="DD-MM-YYYY" onclick="displayCalendar(document.getElementById(\'e_regi_date_'.$ecounter.'\'),\'dd-mm-yyyy\',this);" value="' . $e_regi_date . '"/></label></td>
	   	   
	 
	   	   <td valign="middle" nowrap="nowrap"><label> State Council:<select name="e_reg_council[]" id="e_reg_council_' . $ecounter . '" class="form-control" ><option value="">--Sel--</option>'.$temp_council_str.'</select></label></td>

					</tr>
					</table>
					</td>
					</tr>';
	$ecounter++;
}
}
else
{
$staff_edu_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" rowspan="2" class="label">1</td>
	  <td valign="middle" nowrap="nowrap"><select name="e_course_name[]" id="e_course_name_0" class="form-control edu_select"><option value="">--Sel--</option>'.$temp_dropdown_details['course']['comb'].'</select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_degree_name[]" id="e_degree_name_0" class="form-control edu_select" onchange="call_allied_subject(0)"><option value="">--Sel--</option>'.$temp_dropdown_details['degree']['comb'].'</select></td>
	  <td valign="middle" nowrap="nowrap"><select name="e_major_name[]" id="e_major_name_0" class="form-control edu_select" onchange="call_allied_subject(0)"><option value="">--Sel--</option>'.$temp_dropdown_details['major']['comb'].'</select></td>
	 <td valign="middle" nowrap="nowrap"><select name="e_course_type[]" id="e_course_type_0" class="form-control" ><option value="">--Sel--</option>'.$temp_dropdown_details['course_type']['comb'].'</select></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_yop[]" id="e_yop_0" class="form-control" type="text" size="8" maxlength="9" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_precentage[]" id="e_precentage_0" class="form-control" type="text" size="3" maxlength="5" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_institution[]" id="e_institution_0" class="form-control edu_text" type="text"  maxlength="255" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="e_attempt[]" id="e_attempt_0" class="form-control" type="text" size="3" maxlength="3" value="1"  /></td>
	  	</tr>
						<tr>
						<td colspan="7" class="no-padding">
					<table cellpadding="3" cellspacing="0"  class="no-margin table table-bordered">
					<tr>

	   	   <td><select name="e_university[]" id="e_university_0" class="form-control" ><option value="">--Sel--</option>'.$temp_dropdown_details['university']['name'] .'</select></td>
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.No.:</label><input name="e_reg_no[]" id="e_reg_no_0" class="form-control" type="text"  maxlength="15" value=""  /></td>
	   	   
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.Date:<input name="e_regi_date[]" id="e_regi_date_0" class="form-control calendar " type="text" size="8" maxlength="10" placeholder="DD-MM-YYYY" onclick="displayCalendar(document.getElementById(\'e_regi_date_0\'),\'dd-mm-yyyy\',this);"/></label></td>
	   	   
	   	   <td valign="middle" nowrap="nowrap"><label> Reg.Council:</label><select name="e_reg_council[]" id="e_reg_council_0" class="form-control" ><option value="">--Sel--</option>'.$temp_dropdown_details['reg_council']['name'].'</select></td>
	</tr>
					</table>
					</td>
						</tr>';
}



$staff_edu_details.='</table>
          </div>

          <div class="col-sm-12 text-right">
            <input name="button3" type="button" class="btn btn-sm btn-info" onClick="a_subject_addRow()" value="+" />
			 <input name="button3" type="button" class="btn btn-sm btn-info" onclick="a_subject_removeRow()" value="-" />
          </div>
          </div>



          </div>
          </div>
          </section>
          </div>

        </div>';


return $staff_edu_details;
}
function staff_exp($st_id)
{

 $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Experience Type"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$temp_dropdown_details['experience_type']['comb'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
		$temp_dropdown_details['experience_type']['name'][$s_id]=htmlentities($category_sname,ENT_QUOTES);
		$temp_dropdown_details['experience_type']['title'][$s_id]=htmlentities($category_name,ENT_QUOTES);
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
		$temp_dropdown_details['institution_type']['comb'].="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
		$temp_dropdown_details['institution_type']['name'][$s_id]=htmlentities($category_sname,ENT_QUOTES);
		$temp_dropdown_details['institution_type']['title'][$s_id]=htmlentities($category_name,ENT_QUOTES);
}

$staff_edu_details='<div class="row">';
          ///////////////////////////////Work Experience//////////////////////////////
          $staff_edu_details.='<div class="col-sm-12">
          <section class="panel">
          <header class="panel-heading">
       Work Experience
          </header>
            <div class="panel-body">
          <div class="form">
          <div class="form-group " id="profile_content"><div class="col-sm-12">
            <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="ex_mySampleTable">
             <tr bgcolor="#CCCCCC">
             <td width="5%" >S.No.</td>
             <td width="10%" >Type</td>
             <td width="15%" >Name</td>
             <td width="15%"  nowrap>Job Title</td>
             <td width="10%"  nowrap>Mode</td>
             <td width="15%"  nowrap>From</td>
			 <td width="15%"  nowrap>To</td>
			 <td width="15%"  nowrap>Description</td>
			 </tr>';
$sql_search="SELECT * FROM staff_experience_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$ecounter=0;
while(($row_search=mysqli_fetch_array($result_search))!=false)
{
$e_id=$row_search['id'];
$e_institution_type=$row_search['institution_type'];
$e_institution=$row_search['institution'];
$e_location=$row_search['location'];
$e_experience_type=$row_search['experience_type'];
$e_description=$row_search['description'];
$e_from_date=$row_search['from_date'];
$e_to_date=$row_search['to_date'];

if($e_from_date && $e_from_date!='0000-00-00')
$e_from_date=date('d-m-Y',strtotime($e_from_date));
else
$e_from_date='';

if($e_to_date && $e_to_date!='0000-00-00')
$e_to_date=date('d-m-Y',strtotime($e_to_date));
else
$e_to_date='';

// $e_institution=stripslashes($e_institution);
// $e_location=stripslashes($e_location);
// $e_experience=stripslashes($e_experience);
// $e_description=stripslashes($e_description);

// ✅ Safe for PHP 8.2+
$e_institution = stripslashes($e_institution ?? '');
$e_location    = stripslashes($e_location ?? '');
$e_experience  = stripslashes($e_experience ?? '');
$e_description = stripslashes($e_description ?? '');

 $temp_experience_type_str='';
foreach($temp_dropdown_details['experience_type']['name'] as $tmp_id => $tlabel)
{
$ttitle=$temp_dropdown_details['experience_type']['title'][$tmp_id];
if($e_experience_type==$tmp_id)
$temp_experience_type_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'" selected>'.$tlabel.'</option>';
else
$temp_experience_type_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'">'.$tlabel.'</option>';
}

$temp_institution_type_str='';
foreach($temp_dropdown_details['institution_type']['name'] as $tmp_id => $tlabel)
{
$ttitle=$temp_dropdown_details['institution_type']['title'][$tmp_id];
if($e_institution_type==$tmp_id)
$temp_institution_type_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'" selected>'.$tlabel.'</option>';
else
$temp_institution_type_str.='<option value="'.$tmp_id.'" title="'.$ttitle.'">'.$tlabel.'</option>';
}



$staff_edu_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" ><label>'.($ecounter+1).'</label></td>
	  <td valign="middle" nowrap="nowrap"><select name="ex_institution_type[]" id="ex_institution_type[]" class="form-control" ><option value="">--Sel--</option>'.$temp_institution_type_str.'</select> </td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_id[]" id="ex_id[]" type="hidden" value="'.$e_id.'" /><input name="ex_institution[]" id="ex_institution[]" class="form-control" type="text"  maxlength="255" value="'.htmlentities($e_institution,ENT_QUOTES).'"  /></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_location[]" id="ex_location[]" class="form-control" type="text"  maxlength="255" value="'.htmlentities($e_location,ENT_QUOTES).'"/></td>
	  <td valign="middle" nowrap="nowrap"><select name="ex_type[]" id="ex_type[]" class="form-control">'.$temp_experience_type_str.'</select> </td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_from_month[]" id="ex_from_month_'.$ecounter.'" class="form-control calendar" type="text"  maxlength="10" placeholder="DD-MM-YYYY" onclick="displayCalendar(document.getElementById(\'ex_from_month_'.$ecounter.'\'),\'dd-mm-yyyy\',this);" value="'.$e_from_date.'"/></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_to_month[]" id="ex_to_month_'.$ecounter.'" class="form-control calendar" type="text"  maxlength="10" placeholder="DD-MM-YYYY" onclick="displayCalendar(document.getElementById(\'ex_to_month_'.$ecounter.'\'),\'dd-mm-yyyy\',this);" value="'.$e_to_date.'" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_description[]" id="ex_description[]" class="form-control" type="text"  maxlength="255" value="'.htmlentities($e_description,ENT_QUOTES).'"/></td>


      </tr>';
$ecounter++;
}
}
else
{
$staff_edu_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
	   <td valign="middle" nowrap="nowrap"><select name="ex_institution_type[]" id="ex_institution_type[]" class="form-control" style="width:80px;"><option value="">--Sel--</option>'.$temp_dropdown_details['institution_type']['comb'].'</select></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_institution[]" id="ex_institution[]" class="form-control" type="text" size="15" maxlength="255" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_location[]" id="ex_location[]" class="form-control" type="text" size="10" maxlength="255" /></td>
	   <td valign="middle" nowrap="nowrap"><select name="ex_type[]" id="ex_type[]" class="form-control" style="width:50px;">'.$temp_dropdown_details['experience_type']['comb'].'</select></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_from_month[]" id="ex_from_month_0" class="form-control calendar" type="text" size="8" maxlength="10" placeholder="DD-MM-YYYY" onclick="displayCalendar(document.getElementById(\'ex_from_month_0\'),\'dd-mm-yyyy\',this);" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_to_month[]" id="ex_to_month_0" class="form-control calendar" type="text" size="8" maxlength="10" placeholder="DD-MM-YYYY" onclick="displayCalendar(document.getElementById(\'ex_to_month_0\'),\'dd-mm-yyyy\',this);"  /></td>
	  <td valign="middle" nowrap="nowrap"><input name="ex_description[]" id="ex_description[]" class="form-control" type="text" size="15" maxlength="255" /></td>
      </tr>	 ';
}



$staff_edu_details.='</table>
          </div>

          <div class="col-sm-12 text-right">
            <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="ex_subject_addRow()"  value="+" />
			  <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="ex_subject_removeRow()"  value="-" />
          </div>
          </div>


          </div>
          </div>
          </section>
          </div>

        </div>';
  return $staff_edu_details;
}
/******************************Awards and Recog ition*********************************/
function staff_award($st_id)
{
$staff_award_details='<div class="row">
          <div class="col-sm-12">
          <section class="panel">
          <header class="panel-heading">
      Awards & Recognitions
          </header>
            <div class="panel-body">
          <div class="form">
          <div class="form-group " id="profile_content"><div class="col-sm-12">
      <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="award_mySampleTable">
	   <tr bgcolor="#CCCCCC">
	 <td width="5%" >S.No.</td>
	    <td width="20%" >Year</td>
		 <td width="25%" >Appreciation Received</td>
		<td width="50%" >Summary</td>
      </tr>';
$sql_search="SELECT * FROM staff_award_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
$ecounter=0;
while(($row_search=mysqli_fetch_array($result_search))!=false)
{
$a_id=$row_search['id'];
$a_year=$row_search['award_year'];
$a_title=$row_search['award_title'];
$a_notes=$row_search['award_notes'];


$a_year=stripslashes($a_year);
$a_title=stripslashes($a_title);
$a_notes=stripslashes($a_notes);


$staff_award_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" ><label>'.($ecounter+1).'</label></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_id[]" id="aw_id[]" type="hidden" value="'.$a_id.'" />
	  <input name="aw_year[]" id="aw_year[]" class="form-control" type="text" size="3" maxlength="4" value="'.htmlentities($a_year,ENT_QUOTES).'" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_title[]" id="aw_title[]" class="form-control" type="text" size="30" maxlength="255" value="'.htmlentities($a_title,ENT_QUOTES).'" /></td>
	  	  <td valign="middle" nowrap="nowrap"><input name="aw_notes[]" id="aw_notes[]" class="form-control" type="text" size="30" maxlength="255" value="'.htmlentities($a_notes,ENT_QUOTES).'" /></td>
      </tr>';
$ecounter++;
}
}
else
{
$staff_award_details.='<tr>
	  <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_year[]" id="aw_year[]" class="form-control" type="text" size="3" maxlength="4" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_title[]" id="aw_title[]" class="form-control" type="text" size="30" maxlength="255" /></td>
	  <td valign="middle" nowrap="nowrap"><input name="aw_notes[]" id="aw_notes[]" class="form-control" type="text" size="30" maxlength="255" /></td>
      </tr>	 ';
}



$staff_award_details.=' </table> </div>

          <div class="col-sm-12 text-right">
		     <input name="button3" type="button" class="btn btn-sm btn-info"   onclick="ex_award_addRow()"   value="+" />
			 <input name="button3" type="button" class="btn btn-sm btn-info"   onclick="ex_award_removeRow()"   value="-" />
          </div>
          </div>


          </div>
          </div>
          </section>
          </div>

        </div>';
return $staff_award_details;
}
/******************************extra_curricular_activities*********************************/
function ec_activities($st_id)
{
$search_list['extra_skills']['name']="Skills";
$search_list['extra_skills']['label']="Add-on Skill Sets";
$search_list['extra_curricular']['name']="Extra Curricular";
$search_list['extra_curricular']['label']="Extension Activities";
$search_list['area_interest']['name']="Area of Interest";
$search_list['area_interest']['label']="Area of Specialization";
$search_list['area_interests']['name']="Area of Interests";
$search_list['area_interests']['label']="Sports";
$ec_counter=0;
$extra_curricular_div='';
foreach($search_list as $ec_activity_name => $ec_activity_temp)
{
$ec_activity_search_label=$search_list[$ec_activity_name]['name'];
$ec_activity_title_label=$search_list[$ec_activity_name]['label'];
$ec_activity_ref_label=$ec_activity_name;
$extra_curricular_div.='<div class="col-sm-6 student_container1">
        <section class="panel">
        <header class="panel-heading">
   '.$ec_activity_title_label.'
        </header>
          <div class="col-sm-12" >
        <div class="form" style="overflow-y:scroll;overflow-x: hidden;height:420px;"> ';
$c_counter=0;
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="'.$ec_activity_search_label.'"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$c_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$sub_category=$row_section['sub_category'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$sub_category=stripslashes($sub_category);
		if($c_counter%2==0)
		$class_name='inner_content_bg2';
		else
		$class_name='';
		$sql_ect='SELECT * FROM  staff_ecurricular_tb WHERE staff_id="'.$st_id.'" AND activity_name="'.$c_id.'" AND category="'.$ec_activity_ref_label.'" AND del=1';
		$result_ect=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_ect);
		if(mysqli_num_rows($result_ect)>0)
		{
		$row_ect=mysqli_fetch_array($result_ect);
		$ect_id=$row_ect['id'];
		$ect_atype=$row_ect['activity_type'];
		$checked='checked';
		}
		else
		{
		$checked='';
		$ect_id='';
		$ect_atype='';
		}
		$sub_category_str='';
		$ect_atype_list=array();
		if($sub_category)
		{
		$ect_atype_list=explode(',',$ect_atype);
		$sub_category_str='<select name="extra_curricular_loc_'.$ec_counter.'[]"  class="form-control multiple_check" id="extra_curricular_loc_'.$ec_counter.'" multiple >';
		$sub_category_list=explode(',',$sub_category);
		foreach($sub_category_list as $scat){
		$scat=trim($scat);
		if($scat)
		{
		if(in_array($scat,$ect_atype_list)==true)
		$sub_category_str.="<option value='".htmlentities($scat,ENT_QUOTES)."' selected>".htmlentities($scat,ENT_QUOTES)."</option>";
		else
		$sub_category_str.="<option value='".htmlentities($scat,ENT_QUOTES)."' >".htmlentities($scat,ENT_QUOTES)."</option>";
		}
		}
		$sub_category_str.="</select>";
		}
		else
		$sub_category_str='<input name="extra_curricular_loc_'.$ec_counter.'[]"  type="hidden">';


		$extra_curricular_div.="<div class='form-group ' >
		 <div class='col-sm-4'>
       <label for='extra_curricular_$ec_counter'  title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</label></div>
        <div class='col-sm-1'>
        <input type='checkbox' name='extra_curricular[$ec_counter]' id='extra_curricular_$ec_counter' value='$c_id' class='form-control' $checked>		<input name='extra_curricular_type[$ec_counter]' value='$ec_activity_ref_label' type='hidden'><input name='ec_id[$ec_counter]' value='$ect_id' type='hidden'></label></div>
        <div class='col-sm-6'>".$sub_category_str."</div>
        </div>";
		$c_counter++;
		$ec_counter++;
}
$extra_curricular_div.='
        </div>
        </div>
        </section>
        </div>';
}
return $extra_curricular_div;
}
?>
