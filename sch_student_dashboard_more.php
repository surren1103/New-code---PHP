<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
include_once('widget.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
if($_SERVER['REQUEST_METHOD']=='GET')
{
$search_str=$_GET['search_str'];
$flag=$_GET['flag'];

if($flag>0 && $flag<4)
{
echo searchByRollNo($search_str, $flag,  $student_id);
} 
else if($flag==4)
{
$s_id=$_GET['sid']; 
$academic_year_ref=SCH_ACADEMIC_YEAR;
$student_subject_details=call_student_details($s_id,$academic_year_ref);

if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
}

function searchByRollNo($search_input, $soption, $student_id)
{
 
  $academic_year_ref=SCH_ACADEMIC_YEAR; 
  $sql_sub='';
  if($soption==1 && $search_input)
  { 
    $search_input=addslashes($search_input);
  $sql_sub="SELECT id, academic_year, register_no, student_name, student_initial, course_id FROM student_profile_tb WHERE del=1 AND student_name LIKE '%".$search_input."%' ORDER BY student_name ASC, student_initial ASC";
 
  }
  else if($soption==2 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!=='')
  {
  $search_input_list.= ' register_no="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT id, academic_year, register_no, student_name, student_initial, course_id FROM student_profile_tb WHERE del=1  $search_input_list ORDER BY student_name ASC, student_initial ASC";
  }
  }
  else if($soption==3 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $s_admission_year)
    {

      $sql_sub="SELECT A.id, A.academic_year, A.register_no, A.student_name, A.student_initial, A.course_id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND B.course_id='$search_course' AND B.academic_year='$academic_year_ref'  AND B.section_name='$s_admission_year' ORDER BY   A.student_name ASC, A.student_initial ASC";

    }
  }

  $student_subject_details='';
  if($sql_sub)
  {
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub)))
    {
        $s_id=$row_section[0];
  			$academic_year=$row_section[1];
  			$register_no=$row_section[2];
  			$student_name=$row_section[3];
  			$student_initial=$row_section[4];
  			$course_id=$row_section[5];
  			$student_name=stripslashes($student_name);
  			$student_initial=stripslashes($student_initial);
        $st_color='';

  			if(($counter==0 && $student_id=='') || ($student_id==$s_id))
  			{
  			$student_subject_details=call_student_details($s_id,$academic_year_ref);
        $st_color=' style="color:#7AB12C;"';
  			}
  			$subject_details.='<button type="button" onclick="getStudent(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.'>'.$register_no.' - '.trim($student_name.' '.$student_initial).checkstudentacademic($s_id,$academic_year_ref).'</button>';
  			$counter++;

    }
  }

  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}

function checkstudentacademic($s_id,$academic_year_ref)
{
  $sql_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND A.id='$s_id' AND B.academic_year='$academic_year_ref'"))+0;
  if($sql_count==0)
  {
    return "*";
  }
  else
  return "";
}
function call_student_details($s_id,$academic_year_ref)
{
$sql_stu="SELECT * FROM student_profile_tb WHERE del=1 and id='$s_id' ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_stu=mysqli_fetch_array($result_stu);
  $u_sid=$row_stu['id'];
  $u_admission_no=$row_stu['admission_no'];
  $u_admission_date=$row_stu['admission_date'];
  $u_academic_year=$row_stu['academic_year'];
  $u_admission_source=$row_stu['admission_source'];
  $u_course_id=$row_stu['course_id'];
  $u_uregister_no=$row_stu['uregister_no'];
  $u_register_no=$row_stu['register_no'];
  $u_student_photo =$row_stu['student_photo'];
  $u_student_name=$row_stu['student_name'];
  $u_student_initial=$row_stu['student_initial'];
   $u_father_name=$row_stu['father_name'];
  $u_father_occupation=$row_stu['father_occupation'];
  $u_father_income=$row_stu['father_income'];
  $u_mother_name=$row_stu['mother_name'];
  $u_mother_occupation=$row_stu['mother_occupation'];
  $u_mother_income=$row_stu['mother_income'];
  $u_student_gender=$row_stu['student_gender'];
  $u_student_dob=$row_stu['student_dob'];
  $u_student_bg=$row_stu['student_bg'];
  $u_student_religion=$row_stu['student_religion'];
  $u_student_caste=$row_stu['student_caste'];
  $u_student_community=$row_stu['student_community'];
  $u_student_nationality=$row_stu['student_nationality'];
  $u_door_no=$row_stu['door_no'];
  $u_street=$row_stu['street'];
  $u_post=$row_stu['post'];
  $u_taluk=$row_stu['taluk'];
  $u_district=$row_stu['district'];
  $u_state=$row_stu['state'];
  $u_pincode=$row_stu['pincode'];
  $u_contact_no=$row_stu['contact_no'];
  $u_father_mobile_1=$row_stu['father_mobile_1'];
  $u_institution_email=$row_stu['institution_email'];
  $u_guardian_name=$row_stu['guardian_name'];
  $u_guardian_no=$row_stu['guardian_no'];
  $u_guardian_email=$row_stu['guardian_email'];
  $u_guardian_address=$row_stu['guardian_address'];
  $u_guardian_city=$row_stu['guardian_city'];
  $u_first_graduate=$row_stu['first_graduate'];
  $u_student_photo =$row_stu['student_photo'];
  $u_scholar_ship=$row_stu['scholar_ship'];
  $u_caste_scholar_ship=$row_stu['caste_scholar_ship'];

  $u_application_no=$row_stu['application_no'];
  $u_father_title=$row_stu['father_title'];
  $u_mother_title=$row_stu['mother_title'];
  $u_donate_blood=$row_stu['donate_blood'];
  $u_staying_with=$row_stu['staying_with'];
  $u_guardian_relation=$row_stu['guardian_relation'];
  $u_guardian_pincode=$row_stu['guardian_pincode'];
  $u_mother_mobile=$row_stu['mother_mobile'];
  $u_father_email=$row_stu['father_email'];

  $persional_identification=$row_stu['persional_identification'];
  $persional_identification_1=$row_stu['persional_identification_1'];

  $u_c_door_no=$row_stu['c_door_no'];
  $u_c_street=$row_stu['c_street'];
  $u_c_post=$row_stu['c_post'];
  $u_c_taluk=$row_stu['c_taluk'];
  $u_c_district=$row_stu['c_district'];
  $u_c_state=$row_stu['c_state'];
  $u_c_pincode=$row_stu['c_pincode'];
  $tc_apply_date=$row_stu['tc_apply_date'];
  $tc_issue_date=$row_stu['tc_issue_date'];
  $u_releaving_date=$row_stu['releaving_date'];
  $releaving_info=$row_stu['releaving_info'];
  $releaving_year=$row_stu['releaving_year'];
  $cri_status=$row_stu['cri_status'];
  
  $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$s_id' AND academic_year='$academic_year_ref' ");
  $row_ac=mysqli_fetch_array($sql_ac);
  $ua_id =$row_ac['id'];
  $ua_course_id=$row_ac['course_id'];
  $ua_section_name=$row_ac['section_name'];
  $ua_student_activity=$row_ac['student_activity'];
  $ua_student_boarding=$row_ac['student_boarding'];
  $ua_student_transport=$row_ac['student_transport'];
  $ua_academic_type=$row_ac['academic_type'];
  $u_student_activity=explode(',', $ua_student_activity);
  if($u_releaving_date  && $u_releaving_date!='0000-00-00'){
  $releaving_date=date('d-m-Y',strtotime($releaving_date));
  if(strtolower($releaving_info)=="discontinued")
  {
  $leaving_reason_details='<label>Discontinued </label>';
  $releaving_year_style='visible';
  }else{
  $leaving_reason_details='<label>Completed</label> ';
  $releaving_year='';
  $releaving_year_style='hidden';  	  
	  }
	    $releaving_year_details=$releaving_year;
  }
  else{
   $releaving_date='-';
   $leaving_reason_details='-';
  }
 
  $sql_academic='SELECT * FROM basic_setup_class WHERE del=1 AND academic_year="'.$academic_year_ref.'" '.($ua_course_id?' AND id="'.$ua_course_id.'"':'').'  ORDER BY c_order ASC';
  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
  while(($row_academic=mysqli_fetch_array($result_academic)))
  {
  $course_id=$row_academic['id'];
  $course_name=$row_academic['name'];  
  $f_class_name=$course_name;
  
  if($course_id )
  {
    $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT name FROM  basic_setup_section WHERE c_id="'.$course_id.'" '.($ua_section_name?' AND name="'.$ua_section_name.'"':'').'  AND del=1 ORDER BY c_order ASC');
    $section_name_temp='';
    while(($row_section=mysqli_fetch_array($sql_section)))
    {
        $r_sec_name=$row_section['name'];
        $f_section_name=$r_sec_name;
     }
  } 
  }



  $hd_input_value='
  <input type="hidden" name="student_id" value="'.$u_sid.'"/>
  <input type="hidden" name="aid" value="'.$ua_id.'"/>
  <input type="hidden" name="acd_year" value="'.$academic_year_ref.'"/>
  <input type="hidden" name="acd_reg_no" value="'.$u_register_no.'"/>
  ';



      $file_name1="files/student_idcard/".strtoupper(strtolower($u_register_no)).".png";
          $file_name2="files/student_idcard/".strtoupper(strtolower($u_register_no)).".JPG";
		    if(file_exists($file_name1))
          $file_name=$file_name1;
          else if(file_exists($file_name2))
          $file_name=$file_name2;
		  if(file_exists($file_name))
             $student_photo_link =  "<img src='".$file_name."'   width=80 height=100 />";
		

$sql_cat='SELECT * FROM class_teacher_setup WHERE del=1 AND class="'.$course_id.'" AND section="'.$r_sec_name.'"  ';
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  $rows_cat = mysqli_fetch_array($result_cat);
  $df_id=$rows_cat['id'];
  $class_teacher=$rows_cat['class_teacher'];
 
 $sql_check="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') AND id=".$class_teacher."";
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
  $row_check=mysqli_fetch_array($result_check);
	$trans_id=$row_check['id'];	
	$trans_sid=$row_check['staff_id'];														
	$trans_no=$row_check['staff_name'];
	$staff_initial=$row_check['staff_initial'];
    $staff_title=$row_check['staff_title'];		
	$class_teacher_name=$trans_sid.' - '.$staff_title.' '.stripslashes($trans_no).' '.$staff_initial;																								
	////Transport////
	$sql_transport='SELECT bus_no,trip_no,stoping_name,journey_up,journey_down,trans_month FROM student_transport_tb WHERE del=1 AND s_id="'.$trans_id.'"';
   $result_transport=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_transport);
  $row_transport=mysqli_fetch_array($result_transport);
	$trans_id=$row_transport['id'];	
	$trans_bus_no=$row_transport['bus_no'];														
	$trans_trip_no=$row_transport['trip_no']; 
	$trans_stoping_name=$row_transport['stoping_name']; 
	$trans_journey_up=$row_transport['journey_up']; 
	$trans_journey_down=$row_transport['journey_down'];
	
	///Attendance////
	
	
	     $sql_select="SELECT * FROM  basic_setup_academic WHERE course_name='School' AND academic_year='$academic_year_ref' AND academic_batch='regular' AND del=1";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
      $row_select=mysqli_fetch_array($result_select);
      $sch_ac_id=$row_select['id'];
      $sch_from_date=$row_select['from_date'];
      $sch_to_date=$row_select['to_date'];
	
	            $total_att_no_of_days=0;
                $total_att_working_days=0;
                $total_att_present=0;
                $total_att_leave=0; 
                $total_att_absent=0;	
				        $req_to_month=date('Y-m-d');
               $att_from_date=strtotime($sch_from_date);
               $att_to_date=strtotime($req_to_month);
			
			      include_once("sch_student_attendance.php");
                if($course_id=='X STD' || $course_id=='XII STD')
                $late_permission=getprdtime($academic_year_ref,$course_id,$r_sec_name);   
				
               $leave_type_list=array('a' => 'Absent', 'la' => 'Late', 'le' => 'Leave', 'pe'=>'permission', 'p' =>'Present');
			      /* days and weeks vars now ... */
               $present_day = date('w',$att_from_date);
               $days_in_this_week = 1;
               $day_count = 0;
              //space for current day starts
               for($j = 0; $j < $present_day; $j++)
               {
                     $days_in_this_week=$days_in_this_week+1;
               }
			  
                              //space for current day starts
               for($j = 0; $j < $present_day; $j++)
               {
                     $days_in_this_week=$days_in_this_week+1;
               }

               /* keep going with days.... */
                 $cur_date=date('Y-m-d',$att_from_date);
			  $current_date=date('Y-m-d');
                 $total_att_array=array();
                 for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
                 {
					
                 $cur_date=date('Y-m-d',$m);
                 $day_no=date('d',$m);
                     $att_status='';
                     $att_status1='';
                     $abg='';
                     $acmd='';
                     if((strtotime($cur_date)<=strtotime($current_date) && $u_releaving_date=='0000-00-00' || strtotime($u_releaving_date)>$m) && ($u_admission_date=='0000-00-00' || strtotime($u_admission_date)<=$m)){

                    $attendance_status=getStudentAttendance($u_admission_no, $ua_course_id,$academic_year_ref,$late_permission,$cur_date);     
                    $total_att_no_of_days++; 
                    $total_att_absent+=$attendance_status['att_ab'];
                    $total_att_present+=$attendance_status['att_pr'];
                    $total_att_leave+=$attendance_status['att_le'];
                    $total_att_working_days+=$attendance_status['att_working'];
                    $acmd=$attendance_status['att_cmd'];                    
                    $att_status=$attendance_status['att'];
                    $abg=$attendance_status['att_clr'];
                     
                   
                     
               }
                  
              

           


                 $calendar.= '<td class="calendar-day"  height="80" '.$abg.'><div style="position:relative;min-height:60px;">';
                   /* add in the day number */
                   $calendar.= '<p class="day-number">'.$day_no.'</p>';

                   $calendar.= ($att_status?'<p class="event">'.strtoupper(strtolower($att_status)).'</p>':'').$att_status1.$acmd;

                 $calendar.= '</div></td>';
                 if(($present_day == 6) && ($day_count+1) != ($days_in_month))
              {
                   $calendar.= '</tr>';
                   if(($day_count+1) != $days_in_month)
                {
                     $calendar.= '<tr class="calendar-row">';
                  }
                   $present_day = -1;
                   $days_in_this_week = 0;
                 }
                 $days_in_this_week++; $present_day++; $day_count++;
               }

                  
        $att_percentage=($total_att_present+0)/($total_att_working_days+0)*100;  
  ////////////////////////////////Admission //////////////////////////////
  $final_student_profile='  <div class="row"><div class="col-sm-12 student_container2">
'.$hd_input_value.'
<section class="panel">
  <header class="panel-heading">
  Student
  </header>
  <div class="row col-sm-12">
  <div class="form">
     <div class="col-sm-6">
     <div class="form-group ">
    <label class="control-label col-sm-4">
      Name
    </label>
    <div class="col-sm-7">
       '.$u_student_name.' '.$u_student_initial.'
    </div>
	</div>

    <div class="form-group ">
    <label class="control-label col-sm-4">
      Roll No
    </label>
    <div class="col-sm-7">
      '.$u_register_no.'
    </div>
    </div>
<div class="form-group ">
    <label class="control-label col-sm-4">
     
    </label>
    <div class="col-sm-7">
    
    </div>
	</div>
    </div>



    <div class="col-sm-3 text-center">
      '.$student_photo_link.'

    </div> 
	<div class="col-sm-3 " style="background-color:#ff3100;padding:10px;"><ul class="a"><li><a href="sch_student_profile_edit.php?search_input='.$u_register_no.'&search_by=roll_no" target="_blank" style="color:white">Profile Edit</a></li>
	<li><a href="sch_student_academic.php?search_input='.$u_register_no.'&search_by=roll_no" target="_blank" style="color:white">Academic Edit</a></li>
	<li><a href="sch_fee_collection.php?search_input='.$u_register_no.'&search_by=roll_no" target="_blank" style="color:white">Fee Collection</a></li>
		<li><a href="sch_student_attachments.php?search_input='.$u_register_no.'&search_by=roll_no" target="_blank" style="color:white">Attachments Edit</a></li>
	</ul>
        </div>

  </div>
  </section>
  </div></div>';

   ////////////////////////////////Register //////////////////////////////
  $final_student_profile.='<div class="row"><div class="col-sm-6 student_container">
  <section class="panel">
  <header class="panel-heading">
  Academic
  </header>
    <div class="col-sm-12">
  <div class="form">


  <div class="form-group ">
  <label   class="control-label col-sm-4">
      Academic Year
  </label>
  <div class="col-sm-7">
    '.$academic_year_ref.'
  </div>
  </div>

  <div class="form-group ">
  <label   class="control-label col-sm-4">
      Class
  </label>
  <div class="col-sm-7">
    '.$f_class_name.'
  </div>
  </div>
  <div class="form-group ">
    <label for="academic_type" class="control-label col-sm-4">
   Section
    </label>
    <div class="col-sm-7">
 '.$f_section_name.'
  </div>
  </div>
<!--
  <div class="form-group ">
  <label for="student_boarding" class="control-label col-sm-4">
    Hostel
  </label>
  <div class="col-sm-7">
    <label>  <input name="student_boarding" id="student_boarding" type="checkbox" value="1" '.($ua_student_boarding==1?"checked":"").' />
  Yes</label>
  </div>
  </div> -->
  <div class="form-group ">
    <label for="student_transport" class="control-label col-sm-4">
      Class Teacher
    </label>
    <div class="col-sm-7">
      <label> '.$class_teacher_name.'</label>
  </div>
  </div>



  <div class="form-group ">
    <label for="student_transport" class="control-label col-sm-4">
      Transport
    </label>
    <div class="col-sm-7">
      <label> '.($ua_student_transport==1?"Yes":"No").'</label>
  </div>
  </div>


  </div>
  </div>
  </section>
  </div>
  <div class="col-sm-6 student_container">
  <section class="panel">
  <header class="panel-heading">
  Attendance
  </header>
    <div class="col-sm-12">
  <div class="form">

 <div class="form-group ">
  
  <div class="col-sm-12 student_att_per">
  '.round($att_percentage, 0).'%
  </div>
  </div>
  <div class="form-group ">
  <label   class="control-label col-sm-4">
      Working Days
  </label>
  <div class="col-sm-7">
  '.($total_att_working_days+0).'
  </div>
  </div>

  <div class="form-group ">
  <label   class="control-label col-sm-4">
      Present
  </label>
  <div class="col-sm-7">
   '.($total_att_present+0).'
  </div>
  </div>
  <div class="form-group ">
    <label for="academic_type" class="control-label col-sm-4">
   Leave
    </label>
    <div class="col-sm-7">
'.($total_att_leave+0).'
  </div>
  </div>
  <div class="form-group ">
    <label for="student_transport" class="control-label col-sm-4">
     Absent
    </label>
    <div class="col-sm-7">
      <label>'.($total_att_absent+0).'</label>
  </div>
  </div>
  </div>
  </div>
  </section>
  </div>
<div class="col-sm-6 student_container">
<section class="panel">
<header class="panel-heading">
Admission
</header>
  <div class="col-sm-12">
<div class="form">
<div class="form-group ">
<label for="application_no" class="control-label col-sm-4">
    Application No.
</label>
<div class="col-sm-7">
 '.($u_application_no?$u_application_no:'-').'
</div>
</div>

<div class="form-group ">
<label for="admission_no" class="control-label col-sm-4">
    Admission No 
</label>
<div class="col-sm-7">
 '.($u_admission_no?$u_admission_no:'-').'
</div>
</div>
<div class="form-group ">
<label for="joined_date" class="control-label col-sm-4">
  Admission Date
</label>
<div class="col-sm-7">
  '.date('d-m-Y',strtotime($u_admission_date)).'
</div>
</div>

<div class="form-group ">
<label  class="control-label col-sm-4">
  Source
</label>
<div class="col-sm-8">';

    $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Quota" AND id="'.$u_admission_source.'" AND del!=0 ORDER BY category_order ASC');

    $row_section=mysqli_fetch_array($sql_section);
   $s_id=$row_section['id'];
    $category_name=$row_section['category_name'];
    $category_sname=$row_section['category_sname'];
    $fchecked='';
  
      $u_admission_source=$s_id;
    $final_student_profile.=($category_sname?stripslashes($category_sname):'-');   
   $sql_class=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT name FROM basic_setup_class WHERE del=1 AND id="'.$u_course_id.'" '));
   $class_name=$sql_class[0];

$final_student_profile.='</div>
</div>

<div class="form-group ">
<label for="a_year" class="control-label col-sm-4">
  Joined Year 
</label>
<div class="col-sm-7"> '.$u_academic_year.'
</div>
</div>

<div class="form-group ">
<label for="course_name" class="control-label col-sm-4">
 Joined Class
</label>
<div class="col-sm-7">
 '.$class_name.'
</div>
</div>

<div class="form-group ">
<label for="leaving_date" class="control-label col-sm-4">
    Leaving Date
</label>
<div class="col-sm-7">
  '.$releaving_date.'
</div>
</div>

<div class="form-group ">
<label class="control-label col-sm-4">
    Reason
</label>
<div class="col-sm-4"> '.$leaving_reason_details.'</div>
<div class="col-sm-3"> '.$releaving_year_details.'</div>
</div>


</div>
</div>
</section>
</div>

<div class="col-sm-6 student_container">
<section class="panel">
<header class="panel-heading">
Transport
</header>
  <div class="col-sm-12">
<div class="form">
<div class="form-group ">
<label for="application_no" class="control-label col-sm-4">
    Bus No.
</label>
<div class="col-sm-7">
 '.($trans_bus_no?$trans_bus_no:'-').'
</div>
</div>

<div class="form-group ">
<label for="admission_no" class="control-label col-sm-4">
   Trip No
</label>
<div class="col-sm-7">
 '.($trans_trip_no?$trans_trip_no:'-').'
</div>
</div>
<div class="form-group ">
<label for="joined_date" class="control-label col-sm-4">
Stopping Name
</label>
<div class="col-sm-7">
  '.($trans_stoping_name?$trans_stoping_name:'-').'
</div>
</div>

<div class="form-group ">
<label  class="control-label col-sm-4">
  Up/Down
</label>
<div class="col-sm-8">
'.($trans_journey_up==1?'Yes':'No').'/'.($trans_journey_down==1?'Yes':'No').'
</div>
</div>

<div class="form-group ">
<label for="a_year" class="control-label col-sm-4">
 Month
</label>
<div class="col-sm-7"> '.($trans_month?$trans_month:'-').'
</div>
</div>



</div>
</div>
</section>
</div>

<div class="col-sm-6 student_container">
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
    '.($u_door_no?$u_door_no:'-').'
  </div>
  </div>

  <div class="form-group ">
  <label for="street" class="control-label col-sm-4">
      Street
  </label>
  <div class="col-sm-7">
 '.($u_street?$u_street:'-').'
  </div>
  </div>
  <div class="form-group ">
  <label for="post" class="control-label col-sm-4">
    Post
  </label>
  <div class="col-sm-7">
 '.($u_post?$u_post:'-').'
  </div>
  </div>

  <div class="form-group ">
    <label for="taluk" class="control-label col-sm-4">
      Taluk
    </label>
    <div class="col-sm-7">
     '.($u_taluk?$u_taluk:'-').'
  </div>
  </div>

  <div class="form-group ">
  <label for="district" class="control-label col-sm-4">
    District
  </label>
  <div class="col-sm-7">
    '.($u_district?$u_district:'-').'
  </div>
  </div>

  <div class="form-group ">
  <label for="state" class="control-label col-sm-4">
    State
  </label>
  <div class="col-sm-7">';
      $dist_array=array( "Andaman and Nicobar Islands", "Andhra Pradesh", "Arunachal Pradesh", "Assam", "Bihar", "Chandigarh", "Chhattisgarh", "Dadra and Nagar Haveli", "Daman and Diu", "Delhi", "Goa", "Gujarat", "Haryana", "Himachal Pradesh", "Jammu and Kashmir", "Jharkhand", "Karnataka", "Kerala", "Lakshadweep", "Madhya Pradesh", "Maharashtra", "Manipur", "Meghalaya", "Mizoram", "Nagaland", "Odisha", "Puducherry", "Punjab", "Rajasthan", "Sikkim", "Tamil Nadu", "Telangana", "Tripura", "Uttar Pradesh", "Uttarakhand", "West Bengal");
      foreach($dist_array as $dist)
      {
        if(strtolower(trim($u_state))==strtolower(trim($dist)))
        $final_student_profile.=trim($dist);
      
      }
    $final_student_profile.='
  </div>
  </div>

  <div class="form-group ">
  <label for="pincode" class="control-label col-sm-4">
    Pincode
  </label>
  <div class="col-sm-7">
    '.($u_pincode?$u_pincode:'-').'
  </div>
  </div>

  </div>
  </div>
  </section>
  </div>
  <div class="col-sm-6 student_container">
  <section class="panel">
  <header class="panel-heading">
  Communication  Address  
  </header>
    <div class="col-sm-12">
  <div class="form">
  <div class="form-group ">
  <label for="c_door_no" class="control-label col-sm-4">
      Door No.
  </label>
  <div class="col-sm-7">
    '.($u_c_door_no?$u_c_door_no:'-').'
  </div>
  </div>

  <div class="form-group ">
  <label for="c_street" class="control-label col-sm-4">
      Street
  </label>
  <div class="col-sm-7">
   '.($u_c_street?$u_c_street:'-').'
  </div>
  </div>
  <div class="form-group ">
  <label for="c_post" class="control-label col-sm-4">
    Post
  </label>
  <div class="col-sm-7">
  '.($u_c_post?$u_c_post:'-').'
  </div>
  </div>

  <div class="form-group ">
    <label for="c_taluk" class="control-label col-sm-4">
      Taluk
    </label>
    <div class="col-sm-7">
     '.($u_c_taluk?$u_c_taluk:'-').'
  </div>
  </div>

  <div class="form-group ">
  <label for="c_district" class="control-label col-sm-4">
    District
  </label>
  <div class="col-sm-7">
   '.($u_c_district?$u_c_district:'-').'
  </div>
  </div>

  <div class="form-group ">
  <label for="c_state" class="control-label col-sm-4">
    State
  </label>
  <div class="col-sm-7">
    '.($u_c_state?$u_c_state:'-').'
     
  </div>
  </div>

  <div class="form-group ">
  <label for="c_pincode" class="control-label col-sm-4">
    Pincode
  </label>
  <div class="col-sm-7">
    '.($u_c_pincode?$u_c_pincode:'-').'
  </div>
  </div>

  </div>
  </div>
  </section>
  </div>
   <div class="col-sm-6 student_container1">
<section class="panel">
<header class="panel-heading">
Personal Information
</header>
  <div class="col-sm-12">
<div class="form">
<div class="form-group ">
<label class="control-label col-sm-4">
    Gender
</label>
<div class="col-sm-7">';
$g1=$g2=$g3='';
if(strtolower($u_student_gender)=='transgender')
$final_student_profile.=' Trans ';
else if(strtolower($u_student_gender)=='female')
$final_student_profile.=' Female ';
else
$final_student_profile.=' Male ';

$final_student_profile.='
  
</div>
</div>

<div class="form-group ">
<label for="d_o_b" class="control-label col-sm-4">
    DOB
</label>
<div class="col-sm-7">
  '.date('d-m-Y',strtotime($u_student_dob)).'
</div>
</div>
<div class="form-group ">
<label for="blood_group" class="control-label col-sm-4">
  BG
</label>
<div class="col-sm-7">
  ';

    $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="BloodGroup" AND id="'.$u_student_bg.'" AND del!=0 ORDER BY category_order ASC');
   $row_section=mysqli_fetch_array($sql_section);
    $s_id=$row_section['id'];
    $category_name=$row_section['category_name'];
    $category_sname=$row_section['category_sname'];

  $final_student_profile.=($category_name?stripslashes($category_name):'-');

$final_student_profile.='

</div>
</div>

<div class="form-group ">
  <label for="donate_blood" class="control-label col-sm-4">
    Willingness to donate Blood
  </label>
  <div class="col-sm-7">
  '.($u_donate_blood==1?'Yes':'No').'
</div>
</div>

<div class="form-group ">
<label for="religion" class="control-label col-sm-4">
  Religion
</label>
<div class="col-sm-7">';

      $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Religion" AND id ="'.$u_student_religion.'" AND del!=0 ORDER BY category_order ASC');
      $row_section=mysqli_fetch_array($sql_section);
      $s_id=$row_section['id'];
      $category_name=$row_section['category_name'];
      $category_sname=$row_section['category_sname'];
     
    $final_student_profile.=($category_name?stripslashes($category_name):'-');

$final_student_profile.='

</div>
</div>

<div class="form-group ">
<label for="community" class="control-label col-sm-4">
  Community
</label>
<div class="col-sm-7">';

      $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Community" AND id="'.$u_student_community.'" AND del!=0 ORDER BY category_order ASC');
      $row_section=mysqli_fetch_array($sql_section);    
      $s_id=$row_section['id'];
      $category_name=$row_section['category_name'];
      $category_sname=$row_section['category_sname'];
     
    $final_student_profile.=($category_name!=''?stripslashes($category_name):'-');
    
    
$final_student_profile.='
</div>
</div>

<div class="form-group ">
<label for="caste" class="control-label col-sm-4">
  Caste
</label>
<div class="col-sm-7">
'.($u_student_caste!=''?stripslashes($u_student_caste):'-').'
</div>
</div>

<div class="form-group ">
<label for="caste" class="control-label col-sm-4">
  Nationality
</label>
<div class="col-sm-7">
  '.($u_student_nationality!=''?stripslashes($u_student_nationality):'-').'
</div>
</div>


</div>
</div>
</section>
</div>

  <div class="col-sm-6 student_container1">
<section class="panel">
<header class="panel-heading">
Parent
</header>
  <div class="col-sm-12">
<div class="form">
<div class="form-group ">
<label for="father_occupation" class="control-label col-sm-5">
    Father\'s Occupation
</label>
<div class="col-sm-7">
  '.($u_father_occupation?$u_father_occupation:'-').'
</div>
</div>

<div class="form-group ">
<label for="father_mincome" class="control-label col-sm-5">
    Father\'s M.Income
</label>
<div class="col-sm-7">
 '.($u_father_income?$u_father_income:'-').'
</div>
</div><div class="form-group ">
<label for="mother_occupation" class="control-label col-sm-5">
    Mother\'s Occupation
</label>
<div class="col-sm-7">
  '.($u_mother_occupation?$u_mother_occupation:'-').'
</div>
</div>

<div class="form-group ">
<label for="mother_mincome" class="control-label col-sm-5">
    Mother\'s M.Income
</label>
<div class="col-sm-7">
'.($u_mother_income?$u_mother_income:'-').'
</div>
</div>

 <div class="form-group ">
  <label for="father_mobile" class="control-label col-sm-5">
      Father\'s Mobile No.
  </label>
  <div class="col-sm-7">
    '.($u_father_mobile_1?$u_father_mobile_1:'-').'
  </div>
  </div>
  <div class="form-group ">
  <label for="mother_mobile" class="control-label col-sm-5">
    Mother\'s Mobile No.
  </label>
  <div class="col-sm-7">
   '.($u_mother_mobile?$u_mother_mobile:'-').'
  </div>
  </div>

  <div class="form-group ">
    <label for="contact_no" class="control-label col-sm-5">
      Telephone No
    </label>
    <div class="col-sm-7">
   '.($u_contact_no?$u_contact_no:'-').'
  </div>
  </div>



  <div class="form-group ">
  <label for="" class="control-label col-sm-5">
    Father\'s Email
  </label>
  <div class="col-sm-7">
 '.($u_father_email?$u_father_email:'-').'
  </div>
  </div>



</div>
</div>
</section>
</div>


<div class="col-sm-6 student_container1">
<section class="panel">
 <header class="panel-heading">
 Attachments
 </header>
   <div class="col-sm-12">
 <div class="form">


 ';
 $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Attachment"  AND del!=0 ORDER BY category_order ASC');
 $act=0;
 $attachment_counter=0;
 while(($row_section=mysqli_fetch_array($sql_section)))
 {
 $a_id=$row_section['id'];
 $category_name=$row_section['category_name'];
 $category_sname=$row_section['category_sname'];

 if($act%2==0)
 $bgc=' class="inner_content_bg2" ';
 else
 $bgc='';
 $act++;


 $sql_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  student_attachment_tb WHERE del=1 AND attach_id="'.$a_id.'"  AND  s_id="'.$s_id.'"');
 $row_att=mysqli_fetch_array($sql_att);
 $att_id=$row_att['id'];
 $attach_file=$row_att['attach_file'];
 $attach_no=$row_att['attach_no'];
 $attach_link='';
 $attach_del='';
 if($att_id && $attach_file)
 {
   $attach_del="<input type='button' name='Submit' class='btn btn-sm btn-danger' value='Del' onclick='callDelete(".$attachment_counter.")'/>";
   $attach_link="<a href='files/student_attachment/$attach_file' target='_blank'>".substr($attach_file,0,30)."</a>";
 }

 $final_student_profile.=' <div class="form-group ">
 <label   class="control-label col-sm-5">'.$category_name.'
  </label>
  
 <div class="col-sm-2 no-padding-right">
 <p id="attachf_'.$attachment_counter.'">'.($attach_link?"Yes":"No").'</p>
 </div>
  </div> ';
 $attachment_counter++;
 }

 $final_student_profile.='
 </div>
 </div>
 </section>
 </div>






  </div>


  ';


return  $final_student_profile;



}



return  '';
}








?>
