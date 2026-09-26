<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
include_once('widget.php');
include('files/qr/qrlib.php');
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
$counter=$_GET['sno'];

$student_subject_details=call_exam_subject_details($s_id,$counter);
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
  $sql_sub="SELECT A.id, A.admission_no, A.academic_year, A.register_no, A.student_title, A.student_name, A.student_initial, A.student_gender  FROM student_profile_tb AS A WHERE A.del=1  $search_input_list  ORDER BY A.student_title ASC,A.student_name ASC, A.student_initial ASC";
  }
  }
  else if($soption==2 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $search_course)
    {
      $sql_sub="SELECT A.id, A.admission_no, A.academic_year, A.register_no, A.student_title, A.student_name, A.student_initial, A.student_gender  FROM student_profile_tb AS A  WHERE A.del=1  AND A.course_id='$search_course' AND A.academic_year='$s_admission_year'  ORDER BY A.student_title ASC, A.student_name ASC, A.student_initial ASC";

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
  			$student_title=$row_section[4];
  			$student_name=$row_section[5];
  			$student_initial=$row_section[6];
  			$student_gender=$row_section[7];
  			$student_title=stripslashes($student_title);
  			$student_name=stripslashes($student_name);
  			$student_initial=stripslashes($student_initial);

  			$student_subject_details.=call_exam_subject_details($s_id,($counter+1));

  			$subject_details.='<button type="button" onclick="getStudent(\''.$s_id.'\',\''.($counter+1).'\')" id="st_'.$s_id.'" class="btn_result" >'.$register_no.' - '.$student_name.' '.$student_initial.'</button>';
  			$counter++;
    }
  }

  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}


function call_exam_subject_details($s_id,$serial_no)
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
  $u_student_title=$row_stu['student_title'];
  $u_student_name=$row_stu['student_name'];
  $u_student_initial=$row_stu['student_initial'];
  $implant_cert_no=$row_stu['aaadar_imp_cno'];

$student_names=ucfirst($u_student_title).' '.strtoupper($u_student_name).' '.strtoupper($u_student_initial);

  $a_year_temp0=explode('-',$u_academic_year);
  $a_year_1=$a_year_temp0[0];
$year_from='AUG-'.$a_year_1;
$year_to='MAR-'.( $a_year_1+6);

if($implant_cert_no==0)
{
$sql_tc="SELECT aaadar_imp_cno FROM student_profile_tb WHERE del=1 ORDER BY aaadar_imp_cno+1 DESC LIMIT 0,1";
$result_tc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tc);
$row_tc=mysqli_fetch_array($result_tc);
$implant_cert_no=$row_tc['aaadar_imp_cno'];
if($implant_cert_no==0)
$implant_cert_no=00001;
$implant_cert_no++;

$sql_tc="UPDATE student_profile_tb SET
 aaadar_imp_cno='$implant_cert_no'
 WHERE id='$s_id '";
$result_tc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tc);

}

$stud_title='<font style="font-size:50px;">'.$u_student_title.'</font>';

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

if(strtolower($u_student_title)=='ms')
    {
    $f_relation='D/o';
    $f_gstr='her';
    $f_gstr1='she';
    $f_gstr2='Ladies';
    $f_title='';
    }
    else if(strtolower($u_student_title)=='mr')
    {
    $f_relation='S/o';
    $f_gstr='his';
    $f_gstr1='he';
    $f_gstr2='Gents';
    $f_title='';
    }
    else if(strtolower($u_student_title)=='dr')
    {
    $f_title='Dr';
    }
    else
    {
    $f_relation='D/o (or) S/o';
    $f_gstr='his/her';
    $f_gstr1='he/she';
    }

          $file_name='';
          $file_name1="files/student_idcard/".$u_register_no."B.png"; 
          if(file_exists($file_name1))
            $file_name='<img src="'.$file_name1.'" width="400" />';



$sql_group="SELECT min( from_date ) , max( updated_dt )FROM student_internship_tb WHERE del =1 AND s_id='$s_id'  ORDER BY id ASC";
$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
$row_group=mysqli_fetch_array($result_group);
if($row_group[0] && $row_group[0]!='0000-00-00')
$fdate_inter=date('d-m-Y',strtotime($row_group[0]));
if($row_group[1] && $row_group[1]!='0000-00-00')
$tdate_inter=date('d-m-Y',strtotime($row_group[1]));

$b_data=$implant_cert_no;
$b_data = str_replace(' ', '', $b_data); // Replaces all spaces with hyphens.
$b_data=preg_replace('/[^A-Za-z0-9]/', '', $b_data);
$implant_cert_no='APDCH/'.date('Y',strtotime($tdate_inter)).'/Implant/'.str_pad($implant_cert_no, 4, '0', STR_PAD_LEFT);

$qrcode_image='';
if($b_data!='')
{
//$QRcode_data="http://www.igrapix.org/apdch/web/contact/";
$QRcode_data="Certificate No.: $implant_cert_no \n Reg.No.: $u_register_no \n Name: $student_names \n Course: $degree_name";
$filename = 'files/qr/img/'.$b_data.'.png';
QRcode::png($QRcode_data, $filename, "M", "10", 2);
$qrcode_image="<img src='$filename' width='80' height='80' >";
}



$final_student_profile='

<div class="certificate_total" style="page-break-after: unset;!important" ><img src="files/certificate/Certificate-Implant.jpg?v=1" alt="Certificate bg" width="1108" height="780" > 
<div style="top: 695px;position: absolute;left: 900px;"  id="cri_name">
<p class="course"><p>'.$implant_cert_no.'</p></div>
              
              <div class="content">
                <table width="100%" height="100%" cellspacing="0" cellpadding="0" border="0" align="center">
                  <tbody><tr>
                        <td valign="middle" height="62" align="center">
                            <p class="staff_desig2">This is to certify that</p>
                            <p class="staff_name2">'.ucfirst($f_title).' <strong> '.ucfirst($u_student_name).' '.strtoupper($u_student_initial).'</strong></p>
                            <p class="staff_desig2">has completed Standard Dental Implant Competency Programme (10 months)</p>
                            <p class="staff_desig2">at Adhiparasakthi Academy of Advanced Dentistry & Research</p>
                            <p class="small_name">A  Unit Of Adhiparasakthi Dental College And Hospital, Melmaruvathur, Tamilnadu, India</p> </td>
                  </tr>
                </tbody></table>
              </div>
              
              <div style="float: right;padding-right: 30px;padding-top: 57px;position: absolute;top: 565px;left: 950px;">  '.$qrcode_image.' </div>
              </div>

 ';






/*

$final_student_profile.='
<tr> 
</tr>
</table>
</div>
</div>
';
*/
return $final_student_profile;
}
return  '';
}








?>
