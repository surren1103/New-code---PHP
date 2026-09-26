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
  $sql_sub="SELECT A.id, A.admission_no, A.academic_year, A.register_no, A.student_title, A.student_name, A.student_initial, A.student_gender  FROM student_profile_tb AS A INNER JOIN student_internship_related_tb AS B ON A.id=B.s_id WHERE A.del=1  $search_input_list AND B.del=1  ORDER BY A.student_title ASC,A.student_name ASC, A.student_initial ASC";
  }
  }
  else if($soption==2 && $search_input)
  {
    $ref_search_course_temp=explode('___',$search_input);
    $search_course=$ref_search_course_temp[0];
    $s_admission_year=$ref_search_course_temp[1];
    if($search_course && $search_course)
    {
      $sql_sub="SELECT A.id, A.admission_no, A.academic_year, A.register_no, A.student_title, A.student_name, A.student_initial, A.student_gender  FROM student_profile_tb AS A INNER JOIN student_internship_related_tb AS B ON A.id=B.s_id WHERE A.del=1  AND A.course_id='$search_course' AND A.academic_year='$s_admission_year' AND B.del=1 ORDER BY A.student_title ASC, A.student_name ASC, A.student_initial ASC";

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
  $cri_cert_no=$row_stu['cri_cert_no'];

$student_names=ucfirst($u_student_title).' '.strtoupper($u_student_name).' '.strtoupper($u_student_initial);

  $a_year_temp0=explode('-',$u_academic_year);
  $a_year_1=$a_year_temp0[0];
$year_from='AUG-'.$a_year_1;
$year_to='AUG-'.( $a_year_1+4);

if($cri_cert_no==0)
{
$sql_tc="SELECT cri_cert_no FROM student_profile_tb WHERE del=1 ORDER BY cri_cert_no+1 DESC LIMIT 0,1";
$result_tc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tc);
$row_tc=mysqli_fetch_array($result_tc);
$cri_cert_no=$row_tc['cri_cert_no'];
if($cri_cert_no==0)
$cri_cert_no=00001;
$cri_cert_no++;

$sql_tc="UPDATE student_profile_tb SET
 cri_cert_no='$cri_cert_no'
 WHERE id='$s_id '";
$result_tc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tc);

}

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
    }
    else if(strtolower($u_student_title)=='mr')
    {
    $f_relation='S/o';
    $f_gstr='his';
    $f_gstr1='he';
    $f_gstr2='Gents';
    }
    else
    {
    $f_relation='D/o (or) S/o';
    $f_gstr='his/her';
    $f_gstr1='he/she';
    }

  $path1="files/student_idcard/".$u_register_no."A.jpg";
  if(file_exists($path1))
  $student_photo_link="<img style='border: 2px solid #0f0f0f;' src='$path1' height=170px />";

$sql_grp="SELECT study_date, final_year FROM student_internship_related_tb  WHERE del=1 AND s_id='$s_id'  ORDER BY id ASC";
$result_grp=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_grp);
$row_grp=mysqli_fetch_array($result_grp);
$i_study_date=$row_grp[0];
$i_final_year=$row_grp[1];

$sql_group="SELECT min( from_date ) , max( to_date )FROM student_internship_tb WHERE del =1 AND s_id='$s_id'  ORDER BY id ASC";
$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
$row_group=mysqli_fetch_array($result_group);
if($row_group[0] && $row_group[0]!='00-00-0000')
$fdate_inter=date('d-m-Y',strtotime($row_group[0]));
if($row_group[1] && $row_group[1]!='00-00-0000')
$tdate_inter=date('d-m-Y',strtotime($row_group[1]));

$b_data=$cri_cert_no;
$b_data = str_replace(' ', '', $b_data); // Replaces all spaces with hyphens.
$b_data=preg_replace('/[^A-Za-z0-9]/', '', $b_data);
$cri_cert_no='APDCH/'.date('Y',strtotime($tdate_inter)).'/CRI/'.str_pad($cri_cert_no, 4, '0', STR_PAD_LEFT);

$qrcode_image='';
if($b_data!='')
{
//$QRcode_data="http://www.igrapix.org/apdch/web/contact/";
$QRcode_data="Certificate No.: $cri_cert_no \n Reg.No.: $u_register_no \n Name: $student_names \n Course: $degree_name";
$filename = 'files/qr/img/'.$b_data.'.png';
QRcode::png($QRcode_data, $filename, "M", "10", 2);
$qrcode_image="<img src='$filename' width='80' height='80' >";
}


$front_bg='files/certificate/apdch_cri_certificate_new.jpg';
//<img src="'.$front_bg.'"  height="1255" width="899" />
$final_student_profile='<div id="cri_container">
<div id="cri_name">
<p class="course"><p>'.$cri_cert_no.'</p></div>
<div style=" text-align:center; font-size:25px;position: absolute;top: 270px;width: 899px;"><strong>Compulsory Rotatory Internship Certificate In Dental Surgery</strong></p>
<div style="float:left;width:75%;">
<p class="cri_content">This is to certify that <strong> '.$student_names.'</strong>  (Reg.No.<strong>'.($u_uregister_no?$u_uregister_no:$u_register_no).'</strong>) is a Bonafide student of Adhiparasakthi Dental College & Hospital from  <strong> '.$year_from.' </strong>to <strong>'.$i_final_year.'</strong>.'.ucfirst("$f_gstr1").' has passed the B.D.S. Final Examination of The Tamilnadu Dr.M.G.R. Medical University held in <strong>'.$i_final_year.'</strong>. </p><p class="cri_content">'.ucfirst("$f_gstr1").' has Completed Twelve months of Compulsory Rotatory Internship satisfactorily from <strong>'.$i_study_date.'</strong> as per the regulations of The Tamilnadu Dr.M.G.R. Medical University. During this period '.$f_gstr1.' has worked in the following departments/specialities as shown below: </p>

</div>
<div>
<p class="mark_content"  style="text-align:center;">'.$student_photo_link.'</p>
<div id="mark_content">
<table border="0" style="padding-left: 50;" cellpadding="0" cellspacing="0" width="100%">';

  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
 // echo $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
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
        <table width="790" cellpadding="3" cellspacing="0" class="table_border">
<tr>
<td width="40" valign="middle" class="mark_td_bottom_border"><p class="mark_content" style="text-align:center;">S.No.</p></td>
<td width="200" valign="middle" class="mark_td_left_bottom_border"><p class="mark_content" style="text-align:center;">Department</p></td>
<td width="100" valign="middle" class="mark_td_left_bottom_border"><p class="mark_content" style="text-align:center;">Period</p></td>
<td width="150" valign="middle" class="mark_td_left_bottom_border"><p class="mark_content" style="text-align:center;">From</p></td>
<td width="150" valign="middle"  height="35" class="mark_td_left_bottom_border"><p class="mark_content" style="text-align:center;">To</p></td>
<td width="150" valign="middle" class="mark_td_left_bottom_border"><p class="mark_content" style="text-align:center;">Grade</p></td>
        </tr> ';

        $sql_group="SELECT department, total_period, from_date, to_date, grade, id,el_department FROM student_internship_tb  WHERE del=1 AND s_id='$s_id'  ORDER BY id ASC";
       // echo $sql_group="SELECT department, total_period, from_date, to_date, grade, id,el_department FROM student_internship_tb  WHERE del=1 AND s_id='$s_id'  ORDER BY id ASC";
      //  echo $sql_group;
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
        $g_el_department=$row_group[6];

if($g_total_period=='1 1/2 Months')
$g_total_period='1 &frac12 Months';
else 
$g_total_period=$g_total_period;

/*
        if($g_from_date && $g_from_date!='0000-00-00')
        $g_from_date=date('d-m-Y',strtotime($g_from_date));
        else
        $g_from_date='';

        if($g_to_date && $g_to_date!='0000-00-00')
        $g_to_date=date('d-m-Y',strtotime($g_to_date));
        else
        $g_to_date='';
        */
     
        $g_from_date=explode(",",$g_from_date);
         $g_from_date_str='';
        for($i=0;$i<sizeof($g_from_date);$i++)
        {
        $g_from_date_str.=$g_from_date[$i]."<br>";
        }
        $g_to_date=explode(",",$g_to_date);
        $g_to_date_str='';
        for($i=0;$i<sizeof($g_to_date);$i++)
        {
        $g_to_date_str.=$g_to_date[$i]."<br>";
        }
        
     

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
           $temp_el_dept_str='';
            foreach($department_array as  $d_id => $d_label)
            {
            if($d_id==$g_el_department)
            $temp_el_dept_str=stripslashes($d_label);
            else
            $temp_el_dept_str.='';
            }  
            

          $final_student_profile.='<tr>
        	  <td height="35"  align="center" nowrap="nowrap" class="mark_td_bottom_border">'.($ecounter+1).'</td>
        	   <td valign="middle" nowrap="nowrap"  class="mark_td_left_bottom_border" > '.$temp_dept_str.''.$temp_el_dept_str.'</td>
            <td valign="middle" nowrap="nowrap"   class="mark_td_left_bottom_border" align="center">'.$g_total_period.'</td>
             <td valign="middle" nowrap="nowrap"   class="mark_td_left_bottom_border" align="center">'.$g_from_date_str.'</td>
        	   <td valign="middle" nowrap="nowrap"  class="mark_td_left_bottom_border"  align="center">'.$g_to_date_str.'</td>
            <td valign="middle" nowrap="nowrap"   class="mark_td_left_bottom_border" align="center">'.ucwords($g_grade).'</td>

              </tr>';
        $ecounter++;
        }
        }

        $final_student_profile.='
        	</table></td></tr>';


$sql_group="SELECT leave_fdate, leave_tdate, leave_reason, lrno1, lrdate1, lrno2,lrdate2,conduct_character,id, leave_date, study_date FROM student_internship_related_tb  WHERE del=1 AND s_id='$s_id'  ORDER BY id ASC";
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
$i_leave_date=$row_group[9];
$i_study_date=$row_group[10];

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
<tr><td valign="bottom" width="98%">
<p style="text-align:justify;line-height: 20px;margin: 10px;font-size:17px;"><input name="i_id" id="i_id" class="input" type="hidden"   value="'.$i_id.'" /> Leave taken  from <strong>'.$i_leave_date.'.</strong> Reason for Extension of C.R.R.I.   <strong>'.$i_leave_reason.'.</strong>        <br/>Permission of the University is issued Lr.No. <strong> '.$i_lrno1.' </strong>  dated <strong> '.$i_lrdate1.' </strong>(to do C.R.R.I. other than other Parent Institution). <br/>Permission of the University is issued Lr.No. '.$i_lrno2.' </strong>  dated <strong> '.$i_lrdate2.' </strong>(Order of Condonation of break of study). <br/>'.ucfirst("$f_gstr1").' is eligible for B.D.S. degree. During the above period his/her conduct and character has been <strong>'.$i_character.'</strong> </p>
</td>
</tr>
<tr>
   <td valign="bottom" width="98%" height="80"><div style="float: left;padding-left: 66px;">Signature of the Internee </div><div style="float: right;padding-right: 193px;text-transform: uppercase;">Principal</div>  </td>
        </tr>
</table>

</div>
</div>
<div style="float: right;padding-right: 30px;padding-top: 57px;display:none;">  '.$qrcode_image.' </div>
</div>


</div>
';
return $final_student_profile;
}
return  '';
}








?>
