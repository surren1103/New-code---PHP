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
else if($flag==3)
{
$s_id=$_GET['sid'];
$student_subject_details=call_exam_subject_details($s_id);
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
}

function searchByRollNo($search_input, $soption, $student_id)
{
  $sql_sub='';
  if($soption==1 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!='')
  {
  $search_input_list.= ' A.register_no="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT A.id, A.admission_no, A.academic_year, A.register_no, A.student_name, A.student_initial  FROM student_profile_tb AS A INNER JOIN student_internship_related_tb AS B ON A.id=B.s_id WHERE A.del=1  $search_input_list AND B.del=1  ORDER BY A.student_name ASC, A.student_initial ASC";
  }
  }
  else if($soption==2 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $search_course)
    {
      $sql_sub="SELECT A.id, A.admission_no, A.academic_year, A.register_no, A.student_name, A.student_initial  FROM student_profile_tb AS A INNER JOIN student_internship_related_tb AS B ON A.id=B.s_id WHERE A.del=1  AND A.course_id='$search_course' AND A.academic_year='$s_admission_year' AND B.del=1 ORDER BY A.student_name ASC, A.student_initial ASC";

    }
  }
  $student_subject_details='';
  if($sql_sub)
  {
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $counter=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section[0];
  			$admission_no=$row_section[1];
  			$academic_year=$row_section[2];
  			$register_no=$row_section[3];
  			$student_name=$row_section[4];
  			$student_initial=$row_section[5];
  			$student_name=stripslashes($student_name);
  			$student_initial=stripslashes($student_initial);

  			$student_subject_details.=call_exam_subject_details($s_id);

  			$subject_details.='<button type="button" onclick="getStudent(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" >'.$register_no.' - '.$student_name.' '.$student_initial.'</button>';
  			$counter++;
    }
  }

  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}


function call_exam_subject_details($s_id)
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

  $a_year_temp0=explode('-',$u_academic_year);
  $a_year_1=$a_year_temp0[0];
$year_from='AUG '.$a_year_1;
$year_to='MAR '.( $a_year_1+6);



  $sql_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE  del=1 AND id="'.$u_course_id.'"');
  $row_course=mysqli_fetch_array($sql_course);
  $degree_name=$row_course['degree_name'];
  $department_name=$row_course['department_name'];
  $course_duration=$row_course['course_duration'];
  $degree_name=stripslashes($degree_name);
  $department_name=stripslashes($department_name);
  if(trim($department_name)!='' && trim($department_name)!='-')
  $department_name=' - '.$department_name;
  else
  $department_name='';
  $u_course_name=$degree_name.$department_name;


  $path1="files/student_idcard/".$u_register_no.".png";
  if(file_exists($path1))
  $student_photo_link="<img src='$path1' width=100 height=100 />";

$sql_group="SELECT min( from_date ) , max( to_date )FROM student_internship_tb WHERE del =1 AND s_id='$s_id'  ORDER BY id ASC";
$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
$row_group=mysqli_fetch_array($result_group);
if($row_group[0] && $row_group[0]!='0000-00-00')
$fdate_inter=date('d-m-Y',strtotime($row_group[0]));
if($row_group[1] && $row_group[1]!='0000-00-00')
$tdate_inter=date('d-m-Y',strtotime($row_group[1]));

$final_student_profile='
<div id="mark_container" style="page-break-after:always;">
<div id="mark_content">

<div style="padding-top:130px; text-align:center;"><p class="course"><strong>Compulsory Rotatory Internship Certificate In Dental Surgery</strong></p>
</div>
<p class="mark_content">&nbsp;</p>
<table border="0" cellpadding="0" cellspacing="0" width="100%">
<tr> <td valign="bottom" width="100%">
<div style="float:left;width:80%;"><p class="mark_content" style="text-align:justify;">This is to certify that Mr./ Ms./ Mrs. <strong> '.strtoupper($u_student_name).' '.strtoupper($u_student_initial).'</strong> (Reg.No.<strong>'.$u_register_no.'</strong>) is a Bonafide student of Adhiparaskathi Dental College & Hospital from <strong>'.$year_from.' </strong>to <strong>'.$year_to.'</strong>. He/She has passed the B.D.S. Final Examination of The T.N. Dr.M.G.R. Medical University held in <strong>AUG 2019</strong>. He/She has Completed 12 months of Compulsory Rotatory Internship satisfactorily from <strong>16-09-2019</strong> to <strong>20-03-2021</strong> as per the regulations of The T.N. Dr.M.G.R. Medical University. During the period he/she has worked in the following departments/specialities as shown below: </p></div>
<div>
<p class="mark_content" >'.$student_photo_link.'</p></div></td></tr>
 ';

  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
    while(($row_section=mysqli_fetch_array($sql_section))!=false)
    {
      $a_id=$row_section['id'];
      $category_name=$row_section['category_name'];
      $department_array[$a_id]=$category_name;
      $final_department_str.='<option value="'.$a_id.'">'.$category_name.'</option>';
     }

  $grade = array('Excellent', 'Good', 'Above Average', 'Average');

  $final_student_profile.='
  <tr> <td valign="bottom" width="98%" class="mark_content">
        <table width="700" cellpadding="3" cellspacing="0" class="table_border">
<tr>
<td width="40" valign="middle" class="mark_td_bottom_border"><p class="mark_content">S.No.</p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="mark_content">Department</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="mark_content">Period</p></td>
<td width="150" valign="middle" class="mark_td_left_bottom_border"><p class="mark_content">From</p></td>
<td width="150" valign="middle"  height="35" class="mark_td_left_bottom_border"><p class="mark_content">To</p></td>
<td width="150" valign="middle" class="mark_td_left_bottom_border"><p class="mark_content">Grade</p></td>
        </tr> ';

        $sql_group="SELECT department, total_period, from_date, to_date, grade, id FROM student_internship_tb  WHERE del=1 AND s_id='$s_id'  ORDER BY id ASC";
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $g_department=$row_group[0];
        $g_total_period=$row_group[1];
        $g_from_date=$row_group[2];
        $g_to_date=$row_group[3];
        $g_grade=$row_group[4];
        $g_id=$row_group[5];


        if($g_from_date && $g_from_date!='0000-00-00')
        $g_from_date=date('d-m-Y',strtotime($g_from_date));
        else
        $g_from_date='';

        if($g_to_date && $g_to_date!='0000-00-00')
        $g_to_date=date('d-m-Y',strtotime($g_to_date));
        else
        $g_to_date='';

        $g_grade_array=explode(',',$g_grade);
        $g_id_array=explode(',',$g_id);


         $temp_dept_str='';
            foreach($department_array as  $d_id => $d_label)
            {
            if($d_id==$g_department)
            $temp_dept_str=stripslashes($d_label);
            else
            $temp_dept_str.='';
            }

          $final_student_profile.='<tr>
        	  <td height="30" valign="middle" nowrap="nowrap" class="mark_td_bottom_border">'.($ecounter+1).'</td>
        	   <td valign="middle" nowrap="nowrap"  class="mark_td_left_bottom_border" > '.$temp_dept_str.'</td>
            <td valign="middle" nowrap="nowrap"   class="mark_td_left_bottom_border" align="center">'.$g_total_period.'</td>
             <td valign="middle" nowrap="nowrap"   class="mark_td_left_bottom_border" align="center">'.$g_from_date.'</td>
        	   <td valign="middle" nowrap="nowrap"  class="mark_td_left_bottom_border"  align="center">'.$g_to_date.'</td>
            <td valign="middle" nowrap="nowrap"   class="mark_td_left_bottom_border" align="center">'.ucwords($g_grade).'</td>

              </tr>';
        $ecounter++;
        }
        }

        $final_student_profile.='
        	</table></td></tr>';


$sql_group="SELECT leave_fdate, leave_tdate, leave_reason, lrno1, lrdate1, lrno2,lrdate2,conduct_character,id FROM student_internship_related_tb  WHERE del=1 AND s_id='$s_id'  ORDER BY id ASC";
$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
$row_group=mysqli_fetch_array($result_group);
$i_leave_fdate=$row_group[0];
$i_leave_tdate=$row_group[1];
$i_leave_reason=$row_group[2];
$i_lrno1=$row_group[3];
$i_lrdate1=$row_group[4];
$i_lrno2=$row_group[5];
$i_lrdate2=$row_group[6];
$i_character=$row_group[7];
$i_id=$row_group[8];

if($i_leave_fdate && $i_leave_fdate!='0000-00-00')
$i_leave_fdate=date('d-m-Y',strtotime($i_leave_fdate));
else
$i_leave_fdate='-Nil-';

if($i_leave_tdate && $i_leave_tdate!='0000-00-00')
$i_leave_tdate=date('d-m-Y',strtotime($i_leave_tdate));
else
$i_leave_tdate='-Nil-';

if($i_lrdate1 && $i_lrdate1!='0000-00-00')
$i_lrdate1=date('d-m-Y',strtotime($i_lrdate1));
else
$i_lrdate1='-Nil-';

if($i_lrdate2 && $i_lrdate2!='0000-00-00')
$i_lrdate2=date('d-m-Y',strtotime($i_lrdate2));
else
$i_lrdate2='-Nil-';

if($i_leave_reason=="") $i_leave_reason='-Nil-';
if($i_lrno1=="") $i_lrno1='-Nil-';
if($i_lrno2=="") $i_lrno2='-Nil-';
if($i_character=="") $i_character='-Nil-';

$final_student_profile.='
<tr> <td valign="bottom" width="98%">
<p class="mark_content">&nbsp;</p>
<p class="mark_content" style="text-align:justify;"><input name="i_id" id="i_id" class="input" type="hidden"   value="'.$i_id.'" /> Leave taken  from <strong>'.$i_leave_fdate.'</strong>   to <strong>'.$i_leave_tdate.'</strong> Reason for Extenesion of C.R.R.I.   <strong> '.$i_leave_reason.'.</strong>        <br/>Permission of the University is issued in  Lr.No. <strong>'.$i_lrno1.'</strong>  dated <strong>'.$i_lrdate1.'</strong>(to do C.R.R.I. other than other Parent Institution). <br/>Permission of the University is issued in Lr.No. <strong>'.$i_lrno2.'</strong> dated <strong>'.$i_lrdate2.'</strong> (Order of Condonation of break of study). <br/>He/She is eligible for B.D.S. degree. During the above period his/her conduct and character has been <strong>'.$i_character.'</strong> </p>
</td>
</tr>
</table>

<table width="100%" cellpadding="0" cellspacing="0" >
    <tr>
   <td valign="bottom" height="80"><p class="mark_content">Signature of the Internee</p>       </td>
    <td valign="bottom" align="right" ><p class="mark_content">Principal</p>
    </td>
    </tr>
  </table>
</div>
</div>
';

return $final_student_profile;
}



return  '';
}








?>
