<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=='GET')
{
$a_year_temp=$_GET['a_year'];
$search_by=$_GET['search_by'];
$search_input=$_GET['search_input'];
$flag=$_GET['flag'];
include("files/certificate/barcode.inc.php");
if($flag==1)
{


$search_input_temp=explode(',',$search_input);

for($i=0;$i<sizeof($search_input_temp);$i++)
{
$search_input_temp[$i]=trim($search_input_temp[$i]);
$search_input_temp[$i]=preg_replace("/[^0-9]/","",$search_input_temp[$i]);
$search_input_temp[$i]='AR'.$search_input_temp[$i];
if($search_input_temp[$i]!='')
{
$search_input_list.= ' application_no="'.$search_input_temp[$i].'" OR';
}
}
if($search_input_list)
{
$search_input_list=substr($search_input_list,0,-2);
$search_input_list=" AND ( $search_input_list ) ";
}

$search_reg_list='';
$regnoarry=array();
$query_event_id = "SELECT *  FROM certificate_receipt_tb  WHERE  del=1  $search_input_list ORDER BY id DESC";
$result_event_id = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_event_id);
while(($count = mysqli_fetch_array($result_event_id))!=false)
{
$register_no=$count['register_no'];
$rid=$count['id'];
$register_no=strtoupper(strtolower($register_no));
$regnoarry[$register_no]=$rid;
$search_reg_list.= ' A.register_no="'.$register_no.'" OR';
}
if($search_reg_list)
{
$search_reg_list=substr($search_reg_list,0,-2);
$search_reg_list=" AND ( $search_reg_list ) ";
}


/*  $Course_Search_Label='';
$sql_course='SELECT id FROM basic_setup_course_tb WHERE  del=1  AND (course_name="U.G" OR course_name="P.G") ORDER BY id ASC';
$result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
while(($row_course=mysqli_fetch_array($result_course))!=false)
{
$course_ref_id=$row_course['id'];
$Course_Search_Label.=' course_id ="'.$course_ref_id.'" OR';
}
if($Course_Search_Label)
$Course_Search_Label=" AND (".substr($Course_Search_Label,0,-2).")";*/

if($search_reg_list)
{
$sql_sub="SELECT A.id, A.student_name, A.student_initial, A.register_no, B.degree_name, B.department_name FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id=B.id WHERE A.del=1 AND B.del=1   $search_reg_list ";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
$counter=0;
while(($row_section=mysqli_fetch_array($result_sub))!=false)
  {
      $s_id=$row_section[0];
			$student_name=$row_section[1];
			$student_initial=$row_section[2];
			$register_no=$row_section[3];
			$degree_name=$row_section[4];
			$department_name=$row_section[5];

			$student_name=stripslashes($student_name);
			$student_initial=stripslashes($student_initial);
      $st_color='';
			if($counter==0)
			{
			$student_subject_details=call_exam_subject_details($s_id,$regnoarry[$register_no]);
      $st_color=' style="color:#7AB12C;"';
			}
			$subject_details.='<input type="button" onclick="get_certificate_list(\''.$s_id.'\',\''.$regnoarry[$register_no].'\')" id="st_'.$s_id.'" class="btn_result" value="'.$register_no.' - '.$student_name.' '.$student_initial.'" '.$st_color.'/>';
			$counter++;
  }
}


if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $subject_details."^^^^^".$student_subject_details;

}
else if($flag==2)
{
$s_id=$_GET['s_id'];
$s_id1=$_GET['s_id1'];
$student_subject_details=call_exam_subject_details($s_id,$s_id1);

if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;

}
else if($flag==3)
{
$fee_amount=$_GET['fee_amount'];
$fee_label=$_GET['fee_label'];
$fee_paid=$_GET['fee_paid'];
$cid=$_GET['cid'];
$ctype=$_GET['ctype'];

$sql_fee="SELECT id FROM certificate_releated_tb  where  del =1 AND c_id='$cid'";
$result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
if(mysqli_num_rows($result_fee)>0)
{
$row_fee=mysqli_fetch_array($result_fee);
$c_id=$row_fee['id'];
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE certificate_releated_tb SET
fee_name='$fee_label',
fee_amount='$fee_amount',
fee_paid='$fee_paid',
updated_dt='$a_user_dt',
updated_ip='$a_user_ip'
where
id='$c_id' ");
}
else
{
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO certificate_releated_tb (c_id, fee_name, fee_amount, fee_paid, created_dt, created_ip) VALUES ( '$cid', '$fee_label', '$fee_amount', '$fee_paid', '$a_user_dt', '$a_user_ip')");
}


if($ctype=='Balance')
{
echo '<table border="0" cellpadding="0" cellspacing="0" width="70%">
					  <tr>
					   <td class="note_result" valign="middle" height="30" align="right">Tuition Fees for '.$fee_label.' : </td>
					   <td class="note_result"   valign="middle"> '.$fee_amount.'</td>
					    <td class="note_result"  >&nbsp;</td></tr>
					   <tr>
					   <td class="note_result" valign="middle" height="30" align="right">Fees Paid : </td>
					   <td class="note_result"   valign="middle"> '.($fee_paid+0).'</td>
					    <td class="note_result"  >&nbsp;</td>
					  </tr>
					  <tr>
					   <td class="note_result" width="70%" valign="middle" height="30" align="right">Balance to pay : </td>
					   <td class="note_result" width="80" valign="middle" style="border-top: solid 1px #000; border-bottom: solid 1px #000;">'.(number_format(($fee_amount-$fee_paid),0,".",",")).'/-</td>
					   <td class="note_result" width="10%" >&nbsp;</td>
					  </tr>
					  <tr>
					   <td class="note_result" valign="middle" height="30" colspan="3" align="center">( Rupees '.convertNumberToWords((number_format(($fee_amount-$c_fee_paid),0,'.',''))).' )</td>
					  </tr>  </table>';
}
else
{
echo number_format($fee_amount,0,".",",").'/- ( Rupees '.convertNumberToWords(number_format($fee_amount,0,'.','')).' )';
}

}




}


function call_exam_subject_details($s_id,$purpose)
{

$sql_app='SELECT apply_for, apply_reason FROM certificate_receipt_tb WHERE del=1 AND id="'.$purpose.'"';
$result_app=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_app);
$row_app=mysqli_fetch_array($result_app);
$apply_for =$row_app['apply_for'];
$apply_reason =$row_app['apply_reason'];
$apply_reason =stripslashes($apply_reason);
$apply_reason=str_replace("^^^^^",', ',$apply_reason);
$apply_reason=str_replace("^^^",', ',$apply_reason);

$apply_reason=trim($apply_reason);
$fee_apply_reason=$apply_reason;
if(substr($apply_reason,-1)==',')
$apply_reason=substr($apply_reason,0,-1);
if($apply_reason)
$apply_reason='<br><br><strong>Purpose:</strong> '.$apply_reason.'.';


$sql_stu="SELECT * FROM student_profile_tb WHERE del=1 and id='$s_id' ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
$row_stu=mysqli_fetch_array($result_stu);

$admission_no =$row_stu['admission_no'];
$admission_date =$row_stu['admission_date'];
$student_name =$row_stu['student_name'];
$student_initial =$row_stu['student_initial'];
$father_initial =$row_stu['father_initial'];
$father_name =$row_stu['father_name'];
$student_gender =$row_stu['student_gender'];
$student_dob =$row_stu['student_dob'];
$student_photo =$row_stu['student_photo'];

$academic_year =$row_stu['academic_year'];
$course_id =$row_stu['course_id'];
$register_no =$row_stu['register_no'];
$language_subject =$row_stu['language_subject'];
$non_major_subject =$row_stu['non_major_subject'];
$nss_member =$row_stu['nss_member'];
$sports_member =$row_stu['sports_member'];

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$di_semester_enable=$row_c_academic['ug_odd_even_sem'];
$tri_semester_enable=$row_c_academic['ug_odd_even_sem'];
$i_name=$row_c_academic['institution_name'];
$i_name_2=$row_c_academic['institution_name_2'];
$i_logo=$row_c_academic['institution_logo'];
$i_address=$row_c_academic['instution_address'];
$academic_year_ref=$row_c_academic['ug_academic_year'];
$att_academic_year_ref=$row_c_academic['ug_academic_year'];
$temp_academic_year=explode('-',$academic_year_ref);
if($di_semester_enable==2  && date('m')>5 && date('Y')==$temp_academic_year[1])
{
$academic_year_ref=$temp_academic_year[1].'-'.($temp_academic_year[1]+1);
}

$sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$course_id.'"  ';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
if(mysqli_num_rows($result_section)>0)
{
$row_section=mysqli_fetch_array($result_section);
$bs_full_part_time=$row_section['full_part_time'];
$bs_autonomous=$row_section['autonomous'];
$bs_course_name=$row_section['course_name'];
$bs_degree_name=$row_section['degree_name'];
$bs_degree_short_name=$row_section['degree_short_name'];
$bs_department_name=$row_section['department_name'];
$bs_department_short_name=$row_section['department_short_name'];
$bs_year_of_start=$row_section['year_of_start'];
$bs_course_duration=$row_section['course_duration'];

$course_year_array=array('',' (I Year) ',' (II Year) ',' (III Year) ',' (IV Year) ',' (V Year) ');
$f_academic_year=explode('-',$academic_year);
$s_academic_year_ref=explode('-',$academic_year_ref);
$studied_year=$s_academic_year_ref[1]-$f_academic_year[0];
$course_label_ref='';
$course_stuided_ref='';
$studied_academic_year_ref1='';
/*if($bs_course_duration==$studied_year && date('m')>5 && date('Y')==$s_academic_year_ref[1])
{
$studied_year++;
}*/
if($bs_course_duration<$studied_year)
{
$course_label_ref='completed';
$studied_academic_year_ref=($f_academic_year[0]+($bs_course_duration-1)).'-'.($f_academic_year[1]+($bs_course_duration-1));
$studied_academic_year_ref1=($f_academic_year[0]).'-'.($f_academic_year[1]+($bs_course_duration-1));
$status_iw='was';
}
else
{
$course_label_ref='studying in the';
if($bs_course_duration>1)
$course_stuided_ref=$course_year_array[$studied_year];
$studied_academic_year_ref=$academic_year_ref;
$studied_academic_year_ref1=$academic_year_ref;
$status_iw='is';
}


$os_academic_year_ref=explode('-',$att_academic_year_ref);
$ostudied_year=$os_academic_year_ref[1]-$f_academic_year[0];

if($bs_course_duration<$ostudied_year)
{
$ocourse_label_ref='completed';
$ostudied_academic_year_ref=($f_academic_year[0]+($bs_course_duration-1)).'-'.($f_academic_year[1]+($bs_course_duration-1));
$ostatus_iw='was';
}
else
{
$ocourse_label_ref='studying in the';
if($bs_course_duration>1)
$ocourse_stuided_ref=$course_year_array[$ostudied_year];
$ostudied_academic_year_ref=$att_academic_year_ref;
$ostatus_iw='is';
}


$bonafide_id='APB'.substr($s_academic_year_ref[1],2).substr($register_no,5).$studied_year;




if($admission_date=='' || $admission_date=='0000-00-00')
$admission_date='';
else
$admission_date=date('d-m-Y',strtotime($admission_date));

if($student_dob=='' || $student_dob=='0000-00-00')
$student_dob='';
else
$student_dob=date('d M Y',strtotime($student_dob));

$student_name=stripslashes($student_name);
$student_initial=stripslashes($student_initial);
$t_student_name=stripslashes($t_student_name);
$t_student_initial=stripslashes($t_student_initial);
$father_name=stripslashes($father_name);
$mother_name=stripslashes($mother_name);
$student_gender=stripslashes($student_gender);
$student_photo=stripslashes($student_photo);
$father_initial=stripslashes($father_initial);

if($father_name!='')
{
$father_name=" S/O. <strong>".$father_name;
if($father_initial!='')
$father_name.=' '.$father_initial;
$father_name.="</strong>";
}






if($bs_department_name)
$bs_department_name=' - '.stripslashes($bs_department_name);
$bs_degree_name=stripslashes($bs_degree_name);


$b_data=$bonafide_id;
$bar= new BARCODE();
	if($bar==false)
	{
		die($bar->error());
	}
	$barnumber=$b_data;  // Data
	$encode='CODE128';
	$bar->setSymblogy($encode);
	$bar->setHeight(30);  // Height
	$bar->setScale(1);    // Scale
	$bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
	$return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
	if($return==false)



$barcode_image="<img src='files/certificate/images/$b_data.png' alt='Barcode'   />";

if(strtolower($apply_for)=='bonafide')
{
$final_result='
<div id="total">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
      <td valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody><tr>
          <td valign="top">
		   <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody>
 <tr>
                  <td width="100%" align="center"><p class="bonafide_title">Bonafide Certificate </p></td>
                  </tr>
            </tbody></table>

             </td>
        </tr>
        <tr>
          <td style="padding-top:0px;" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tbody><tr>
              <td height="40"><table border="0" width="100%">
                  <tbody>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top"><p class="sign_name" style="font-weight:bold;"><br>
                        Date  &nbsp;: '.date('d M Y').' </p></td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                    <td class="note_result" height="105" valign="top" style="font-size: 16px; line-height:30px;">This is to certify that <strong>'.$student_name.' '.$student_initial.'</strong> (Roll No.: '.$register_no.') '.$father_name.' '.$status_iw.' a bonafide student of this college '.$course_label_ref.' <strong>'.$bs_degree_name.$bs_department_name.$course_stuided_ref.'</strong> during the academic year <strong>'.$studied_academic_year_ref.'</strong>.'.$apply_reason.'</td>
                    </tr>
                </tbody></table>
                </td>
            </tr>
            <tr>
              <td><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tbody><tr>
                  <td width="32%" align="center" valign="bottom"><p class="sign_name"></p></td>
                  <td width="18%" align="center" valign="bottom"><p class="sign_name">'.$a_signature_name.'</p></td>
                  <td align="right" valign="bottom" width="27%">'.$barcode_image.'</td>
                  <td  align="right" height="70" valign="bottom" width="23%">	'.$student_photo_link.'</td>

                </tr>
                </tbody></table></td>
              </tr>
            <tr>
              <td>




			  </td>
            </tr>
          </tbody></table></td>
        </tr>
      </tbody></table></td>
    </tr>
  </tbody></table>




</div>';
}
else if(strtolower($apply_for)=='course')
{
$final_result='
<div id="total">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
      <td valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody><tr>
          <td valign="top">
		   <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody>
 <tr>
                  <td width="100%" align="center"><p class="bonafide_title">Course Certificate </p></td>
                  </tr>
            </tbody></table>

             </td>
        </tr>
        <tr>
          <td style="padding-top:0px;" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tbody><tr>
              <td height="40"><table border="0" width="100%">
                  <tbody>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top"><p class="sign_name" style="font-weight:bold;"><br>
                        Date  &nbsp;: '.date('d M Y').' </p></td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                    <td class="note_result" height="105" valign="top" style="font-size: 16px; line-height:30px;">This is to certify that <strong>'.$student_name.' '.$student_initial.'</strong> (Roll No.: '.$register_no.') '.$father_name.' '.$status_iw.' a student of this college studied <strong>'.$bs_degree_name.$bs_department_name.$course_stuided_ref.'</strong> course during the academic year <strong>'.$studied_academic_year_ref1.'</strong>.</td>
                    </tr>
                </tbody></table>
                </td>
            </tr>
            <tr>
              <td><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tbody><tr>
                  <td width="32%" align="center" valign="bottom"><p class="sign_name"></p></td>
                  <td width="18%" align="center" valign="bottom"><p class="sign_name">'.$a_signature_name.'</p></td>
                  <td align="right" valign="bottom" width="27%">'.$barcode_image.'</td>
                  <td  align="right" height="70" valign="bottom" width="23%">	'.$student_photo_link.'</td>

                </tr>
                </tbody></table></td>
              </tr>
            <tr>
              <td>




			  </td>
            </tr>
          </tbody></table></td>
        </tr>
      </tbody></table></td>
    </tr>
  </tbody></table>




</div>';

}
else if(strtolower($apply_for)=='conduct')
{
$final_result='
<div id="total">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
      <td valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody><tr>
          <td valign="top">
		   <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody>
 <tr>
                  <td width="100%" align="center"><p class="bonafide_title">Conduct Certificate </p></td>
                  </tr>
            </tbody></table>

             </td>
        </tr>
        <tr>
          <td style="padding-top:0px;" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tbody><tr>
              <td height="40"><table border="0" width="100%">
                  <tbody>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top"><p class="sign_name" style="font-weight:bold;"><br>
                        Date  &nbsp;: '.date('d M Y').' </p></td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                    <td class="note_result" height="105" valign="top" style="font-size: 16px; line-height:30px;">This is to certify that <strong>'.$student_name.' '.$student_initial.'</strong> (Roll No.: '.$register_no.') '.$father_name.' '.$status_iw.' a student of this college studied <strong>'.$bs_degree_name.$bs_department_name.$course_stuided_ref.'</strong> course during the academic year <strong>'.$studied_academic_year_ref1.'</strong>. <br>His conduct and character were <strong>Good</strong>.</td>
                    </tr>
                </tbody></table>
                </td>
            </tr>
            <tr>
              <td><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tbody><tr>
                  <td width="32%" align="center" valign="bottom"><p class="sign_name"></p></td>
                  <td width="18%" align="center" valign="bottom"><p class="sign_name">'.$a_signature_name.'</p></td>
                  <td align="right" valign="bottom" width="27%">'.$barcode_image.'</td>
                  <td  align="right" height="70" valign="bottom" width="23%">	'.$student_photo_link.'</td>

                </tr>
                </tbody></table></td>
              </tr>
            <tr>
              <td>




			  </td>
            </tr>
          </tbody></table></td>
        </tr>
      </tbody></table></td>
    </tr>
  </tbody></table>




</div>';
}
else if(strtolower($apply_for)=='attendance')
{
$sql_att="Select id, SUM(att_percentage), COUNT(att_percentage) from student_conatt_tb where course_id='$course_id' AND academic_year='$att_academic_year_ref' AND admission_year='$academic_year'  AND register_no='$register_no'  AND del=1  ORDER BY register_no ASC";
$result_att=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att);
$row_att=mysqli_fetch_array($result_att);
$att_id=$row_att[0];
$att_percentage=$row_att[1];
$count_percentage=$row_att[2];

$attendence_pre="0.00";
if($count_percentage>0)
$attendence_pre=trim($att_percentage/$count_percentage);

$attendance_percentage=number_format($attendence_pre,2,'.','');



$final_result='
<div id="total">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
      <td valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody><tr>
          <td valign="top">
		   <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody>
 <tr>
                  <td width="100%" align="center"><p class="bonafide_title">Attendance Certificate </p></td>
                  </tr>
            </tbody></table>

             </td>
        </tr>
        <tr>
          <td style="padding-top:0px;" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tbody><tr>
              <td height="40"><table border="0" width="100%">
                  <tbody>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top"><p class="sign_name" style="font-weight:bold;"><br>
                        Date  &nbsp;: '.date('d M Y').' </p></td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                    <td class="note_result" height="105" valign="top" style="font-size: 16px; line-height:30px;">This is to certify that <strong>'.$student_name.' '.$student_initial.'</strong> (Roll No.: '.$register_no.') '.$father_name.' '.$ostatus_iw.' a student of this college studied <strong>'.$bs_degree_name.$bs_department_name.$ocourse_stuided_ref.'</strong> course during the academic year <strong>'.$ostudied_academic_year_ref.'</strong>. <br>His attendance percentage was <strong>'.$attendance_percentage.'%</strong></td>
                    </tr>
                </tbody></table>
                </td>
            </tr>
            <tr>
              <td><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tbody><tr>
                  <td width="32%" align="center" valign="bottom"><p class="sign_name"></p></td>
                  <td width="18%" align="center" valign="bottom"><p class="sign_name">'.$a_signature_name.'</p></td>
                  <td align="right" valign="bottom" width="27%">'.$barcode_image.'</td>
                  <td  align="right" height="70" valign="bottom" width="23%">	'.$student_photo_link.'</td>

                </tr>
                </tbody></table></td>
              </tr>
            <tr>
              <td>




			  </td>
            </tr>
          </tbody></table></td>
        </tr>
      </tbody></table></td>
    </tr>
  </tbody></table>




</div>';

}
else if(strtolower($apply_for)=='fee')
{/*

$receipt_for=array("Academic","Admission","IT","Balance");
$fee_certificate='Yes';
$fee_amount=0;
$fee_amount1=0;
$sql_fee="SELECT * FROM certificate_releated_tb  where  del =1 AND c_id='$purpose'";
$result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
if(mysqli_num_rows($result_fee)>0)
{
$row_fee=mysqli_fetch_array($result_fee);
$c_fee_name=$row_fee['fee_name'];
$fee_amount=$row_fee['fee_amount'];
$c_fee_paid=$row_fee['fee_paid'];
$fee_amount1=$fee_amount;
}
else
{
$sql_fee="SELECT SUM(fee_amount) FROM basic_setup_fee1_tb  where  del =1 AND 	academic_year='$studied_academic_year_ref' AND course_id='$course_id' AND admission_year='$academic_year'";
$result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
$row_fee=mysqli_fetch_array($result_fee);
$fee_amount=$row_fee[0];
$fee_amount=$fee_amount+0;
$fee_amount=$fee_amount/3;

$sql_fee="SELECT SUM(fee_amount) FROM student_fee1_tb  where  del =1 AND academic_year='$studied_academic_year_ref' AND course_id='$course_id' AND admission_year='$academic_year' AND register_no='$register_no'";
$result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
$row_fee=mysqli_fetch_array($result_fee);
$fee_amount1=$row_fee[0];

//$fee_amount=number_format($fee_amount,0,".",",").'/- ( Rupees '.convertNumberToWords($fee_amount).' )';
$fee_amount_words=' ( Rupees '.convertNumberToWords(number_format($fee_amount,0,'.','')).' )';
}

if($fee_apply_reason=='Academic')
{

$final_result='
<div id="total">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
      <td valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody><tr>
          <td valign="top">
		   <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody>
 <tr>
                  <td width="100%" align="center"><p class="bonafide_title">Fee Estimation Certificate</p></td>
                  </tr>
            </tbody></table>

             </td>
        </tr>
        <tr>
          <td style="padding-top:0px;" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tbody><tr>
              <td height="40"><table border="0" width="100%">
                  <tbody>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top"><p class="sign_name" style="font-weight:bold;"><br>
                        Date  &nbsp;: '.date('d M Y').' </p></td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                    <td class="note_result" height="105" valign="top" style="font-size: 16px; line-height:30px;">This is to certify that <strong>'.$student_name.' '.$student_initial.'</strong> (Roll No.: '.$register_no.') '.$father_name.' '.$status_iw.' a student of this college '.$course_label_ref.' <strong>'.$bs_degree_name.$bs_department_name.$course_stuided_ref.'</strong> during the academic year <strong>'.$studied_academic_year_ref.'</strong>. <br>His Annual tuition fees is Rs. <span id="fee_name_label"><input type="text" class="input" name="fee_amount" id="fee_amount" value="'.number_format($fee_amount,0,'.','').'" /><input type="hidden" id="cid" name="cid" value="'.$purpose.'" /><input type="hidden" id="ctype" value="'.$fee_apply_reason.'" /><input type="hidden" id="fee_label" value="" /><input type="hidden" id="fee_paid" value="" /> ( Rupees '.convertNumberToWords(number_format($fee_amount,0,'.','')).' )</span> </td>
                    </tr>
                </tbody></table>
                </td>
            </tr>
            <tr>
              <td><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tbody><tr>
                  <td width="32%" align="center" valign="bottom"><p class="sign_name"></p></td>
                  <td width="18%" align="center" valign="bottom"><p class="sign_name">'.$a_signature_name.'</p></td>
                  <td align="right" valign="bottom" width="27%">'.$barcode_image.'</td>
                  <td  align="right" height="70" valign="bottom" width="23%">	'.$student_photo_link.'</td>

                </tr>
                </tbody></table></td>
              </tr>
            <tr>
              <td>
			  </td>
            </tr>
          </tbody></table></td>
        </tr>
      </tbody></table></td>
    </tr>
  </tbody></table>
</div>';
}
else if($fee_apply_reason=='IT')
{
if($fee_amount1>=$fee_amount)
{
$final_result='
<div id="total">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
      <td valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody><tr>
          <td valign="top">
		   <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody>
 <tr>
                  <td width="100%" align="center"><p class="bonafide_title">TO WHOM SOEVER IT MAY CONCERN</p></td>
                  </tr>
            </tbody></table>

             </td>
        </tr>
        <tr>
          <td style="padding-top:0px;" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tbody><tr>
              <td height="40"><table border="0" width="100%">
                  <tbody>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top"><p class="sign_name" style="font-weight:bold;"><br>
                        Date  &nbsp;: '.date('d M Y').' </p></td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                    <td class="note_result" height="105" valign="top" style="font-size: 16px; line-height:30px;">This is to certify that <strong>'.$student_name.' '.$student_initial.'</strong> (Roll No.: '.$register_no.') '.$father_name.' '.$status_iw.' a student of this college '.$course_label_ref.' <strong>'.$bs_degree_name.$bs_department_name.$course_stuided_ref.'</strong> during the academic year <strong>'.$studied_academic_year_ref.'</strong>. <br>He has paid the annual tuition fees of Rs. <span id="fee_name_label"><input type="text" class="input" name="fee_amount" id="fee_amount" value="'.number_format($fee_amount,0,'.','').'" /><input type="hidden" id="cid" value="'.$purpose.'" /><input type="hidden" id="ctype" value="'.$fee_apply_reason.'" /><input type="hidden" id="fee_label" value="" /><input type="hidden" id="fee_paid" value="" /> ( Rupees '.convertNumberToWords(number_format($fee_amount,0,'.','')).' )</span> </td>
                    </tr>
                </tbody></table>
                </td>
            </tr>
            <tr>
              <td><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tbody><tr>
                  <td width="32%" align="center" valign="bottom"><p class="sign_name"></p></td>
                  <td width="18%" align="center" valign="bottom"><p class="sign_name">'.$a_signature_name.'</p></td>
                  <td align="right" valign="bottom" width="27%">'.$barcode_image.'</td>
                  <td  align="right" height="70" valign="bottom" width="23%">	'.$student_photo_link.'</td>

                </tr>
                </tbody></table></td>
              </tr>
            <tr>
              <td>
			  </td>
            </tr>
          </tbody></table></td>
        </tr>
      </tbody></table></td>
    </tr>
  </tbody></table>
</div>';
}
else
$final_result='<p class="label">Fee Not Paid</p>';
}
else if($fee_apply_reason=='Admission')
{

$final_result='
<div id="total">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
      <td valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody><tr>
          <td valign="top">
		   <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody>
 <tr>
                  <td width="100%" align="center"><p class="bonafide_title">Fee Estimation Certificate</p></td>
                  </tr>
            </tbody></table>

             </td>
        </tr>
        <tr>
          <td style="padding-top:0px;" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tbody><tr>
              <td height="40"><table border="0" width="100%">
                  <tbody>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top"><p class="sign_name" style="font-weight:bold;"><br>
                        Date  &nbsp;: '.date('d M Y').' </p></td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                    <td class="note_result" height="105" valign="top" style="font-size: 16px; line-height:30px;">This is to certify that <strong>'.$student_name.' '.$student_initial.'</strong> (Roll No.: '.$register_no.') '.$father_name.' is admitted in <strong>'.$course_stuided_ref.$bs_degree_name.$bs_department_name.'</strong> in our college during the academic year <strong>'.$studied_academic_year_ref.'</strong>. <br>His Annual tuition fees is Rs. <span id="fee_name_label"><input type="text" class="input" name="fee_amount" id="fee_amount" value="'.number_format($fee_amount,0,'.','').'" /><input type="hidden" id="cid" value="'.$purpose.'" /><input type="hidden" id="ctype" value="'.$fee_apply_reason.'" /><input type="hidden" id="fee_label" value="" /><input type="hidden" id="fee_paid" value="" /> ( Rupees '.convertNumberToWords(number_format($fee_amount,0,'.','')).' )</span> </td>
                    </tr>
                </tbody></table>
                </td>
            </tr>
            <tr>
              <td><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tbody><tr>
                  <td width="32%" align="center" valign="bottom"><p class="sign_name"></p></td>
                  <td width="18%" align="center" valign="bottom"><p class="sign_name">'.$a_signature_name.'</p></td>
                  <td align="right" valign="bottom" width="27%">'.$barcode_image.'</td>
                  <td  align="right" height="70" valign="bottom" width="23%">	'.$student_photo_link.'</td>

                </tr>
                </tbody></table></td>
              </tr>
            <tr>
              <td>
			  </td>
            </tr>
          </tbody></table></td>
        </tr>
      </tbody></table></td>
    </tr>
  </tbody></table>
</div>';
}
else if($fee_apply_reason=='Balance')
{

$final_result='
<div id="total">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
      <td valign="top">
<table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody><tr>
          <td valign="top">
		   <table border="0" cellpadding="0" cellspacing="0" width="100%">
              <tbody>
 <tr>
                  <td width="100%" align="center"><p class="bonafide_title">Fee Estimation Certificate</p></td>
                  </tr>
            </tbody></table>

             </td>
        </tr>
        <tr>
          <td style="padding-top:0px;" valign="top"><table border="0" cellpadding="0" cellspacing="0" width="100%">
            <tbody><tr>
              <td height="40"><table border="0" width="100%">
                  <tbody>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top"><p class="sign_name" style="font-weight:bold;"><br>
                        Date  &nbsp;: '.date('d M Y').' </p></td>
                    </tr>
                    <tr>
                      <td class="note_result" valign="top">&nbsp;</td>
                    </tr>
                    <tr>
                    <td class="note_result" height="105" valign="top" style="font-size: 16px; line-height:30px;">This is to certify that <strong>'.$student_name.' '.$student_initial.'</strong> (Roll No.: '.$register_no.') '.$father_name.' is admitted in <strong>'.$course_stuided_ref.$bs_degree_name.$bs_department_name.'</strong> in our college during the academic year <strong>'.$studied_academic_year_ref.'</strong>.
					<br> <span id="fee_name_label">
					  <table border="0" cellpadding="0" cellspacing="0" width="70%">
					  <tr>
					   <td class="note_result" valign="middle" height="30" align="right">Tuition Fees for <input type="text" class="input" name="fee_label" id="fee_label" value="'.$c_fee_name.'" placeholder="enter fee name" /> : </td>
					   <td class="note_result"   valign="middle"><input type="text" class="input" name="fee_amount" id="fee_amount" value="'.$fee_amount.'" />
					   <input type="hidden" id="cid" value="'.$purpose.'" /><input type="hidden" id="ctype" value="'.$fee_apply_reason.'" /></td>
					  </tr>
					   <tr>
					   <td class="note_result" valign="middle" height="30" align="right">Fees Paid : </td>
					   <td class="note_result"   valign="middle"><input type="text" class="input" name="fee_paid" id="fee_paid" value="'.number_format(($c_fee_paid+0),0,'.','').'" /></td>
					  </tr>
					  <tr>
					   <td class="note_result" width="100%" valign="middle" height="30" align="right">Balance to pay : </td>
					   <td class="note_result" width="80" valign="middle" style="border-top: solid 1px #000; border-bottom: solid 1px #000;">'.number_format(($fee_amount-$c_fee_paid),0,'.',',').'</td>
					  </tr>
					  <tr>
					   <td class="note_result" valign="middle" height="30" colspan="2" align="center">( Rupees '.convertNumberToWords((number_format(($fee_amount-$c_fee_paid),0,'.',''))).' )</td>
					  </tr>


					  </table></span>

			</td>
                    </tr>
                </tbody></table>
                </td>
            </tr>
            <tr>
              <td><table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tbody><tr>
                  <td width="32%" align="center" valign="bottom"><p class="sign_name"></p></td>
                  <td width="18%" align="center" valign="bottom"><p class="sign_name">'.$a_signature_name.'</p></td>
                  <td align="right" valign="bottom" width="27%">'.$barcode_image.'</td>
                  <td  align="right" height="70" valign="bottom" width="23%">	'.$student_photo_link.'</td>

                </tr>
                </tbody></table></td>
              </tr>
            <tr>
              <td>
			  </td>
            </tr>
          </tbody></table></td>
        </tr>
      </tbody></table></td>
    </tr>
  </tbody></table>
</div>';
}
*/
}

}

}

return  $final_result.'<input type="hidden" id="fee_certificate" value="'.$fee_certificate.'" />';
}




 function convertNumberToWords($number){
        $words = array(
        '0'=> '' ,'1'=> 'one' ,'2'=> 'two' ,'3' => 'three','4' => 'four','5' => 'five',
        '6' => 'six','7' => 'seven','8' => 'eight','9' => 'nine','10' => 'ten',
        '11' => 'eleven','12' => 'twelve','13' => 'thirteen','14' => 'fourteen','15' => 'fifteen',
        '16' => 'sixteen','17' => 'seventeen','18' => 'eighteen','19' => 'nineteen','20' => 'twenty',
        '30' => 'thirty','40' => 'forty','50' => 'fifty','60' => 'sixty','70' => 'seventy',
        '80' => 'eighty','90' => 'ninety');
        $number_length = strlen($number);
        $number_array = array(0,0,0,0,0,0,0,0,0);
        $received_number_array = array();
        for($i=0;$i<$number_length;$i++){    $received_number_array[$i] = substr($number,$i,1);    }
        for($i=9-$number_length,$j=0;$i<9;$i++,$j++){ $number_array[$i] = $received_number_array[$j]; }
        $number_to_words_string = "";
        for($i=0,$j=1;$i<9;$i++,$j++){
            if($i==0 || $i==2 || $i==4 || $i==7){
                if($number_array[$i]=="1"){
                    $number_array[$j] = 10+$number_array[$j];
                    $number_array[$i] = 0;
                }
            }
        }

        $value = "";
        for($i=0;$i<9;$i++){
            if($i==0 || $i==2 || $i==4 || $i==7){    $value = $number_array[$i]*10; }
            else{ $value = $number_array[$i];    }
            if($value!=0){ $number_to_words_string.= $words["$value"]." "; }
            if($i==1 && $value!=0){    $number_to_words_string.= "Crores "; }
            if($i==3 && $value!=0){    $number_to_words_string.= "Lakhs ";    }
            if($i==5 && $value!=0){    $number_to_words_string.= "Thousand "; }
            if($i==6 && $value!=0){    $number_to_words_string.= "Hundred and "; }
        }
        if($number_length>9){ $number_to_words_string = ""; }
		if(substr($number_to_words_string,-5)==' and ')
		$number_to_words_string=substr($number_to_words_string,0,-5);

        return ucwords(strtolower($number_to_words_string)." Only.");
}



?>
