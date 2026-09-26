<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='GET')
{

$ref_exam_id=$_REQUEST['exam'];
$ref_course_id=$_REQUEST['course'];
$ref_academic_year=$_REQUEST['ayear'];
$ref_current_year=$_REQUEST['cyear'];
$ref_academic_type=$_REQUEST['atype'];
$ref_subject_name=$_REQUEST['subject'];
$ref_mark_option=$_REQUEST['mark'];
$flag=$_REQUEST['flag'];
$ref_exam_id =addslashes($ref_exam_id);
$ref_course_id =addslashes($ref_course_id);
$ref_academic_year =addslashes($ref_academic_year);
$ref_current_year =addslashes($ref_current_year);
$ref_academic_type =addslashes($ref_academic_type);
$ref_subject_name =addslashes($ref_subject_name);
$ref_mark_option =addslashes($ref_mark_option);


if($flag==1 && $ref_exam_id && $ref_course_id && $ref_academic_year && $ref_current_year && $ref_academic_type && $ref_subject_name && $ref_mark_option){



  $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, exam_name, mark_option FROM  cia_setup WHERE del=1 AND id="'.$ref_exam_id.'" ');
  $row_exam=mysqli_fetch_array($sql_exam);
  $exam_id=$row_exam[0];
  $exam_name=$row_exam[1];
  $mark_option=$row_exam[2];
  $ref_exam_label['exam_name']=$exam_name;
  $ref_exam_option['mark_option']=$mark_option;

  $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $row_section=mysqli_fetch_array($result_section);
  $degree_name=$row_section['degree_name'];
  $course_name=$row_section['course_name'];
  $ref_exam_label['course']=convertNYear($ref_current_year, $course_name).' - '.$degree_name;


  $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM cia_batch_tb WHERE course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
  $total_batch_ref=1;
  $f_batch_str=array();
  if($sql_batch[0]>0)
  $total_batch_ref=$sql_batch[0];
  $bstr='A';
  for($b=1;$b<=$total_batch_ref;$b++)
  {
    $f_batch_str[$b]=$bstr++;
  }



  $sql_section="SELECT A.exam_date, A.exam_session,  A.internal_max, A.viva_max, A.external_max, A.pass_mark, B.subject_id, B.subject_name, B.subject_category, C.subject_id, C.subject_name, A.id, A.batch_no  FROM cia_schedule_tb AS A INNER JOIN basic_subject_marks_tb  AS B ON A.subject_id=B.subject_id INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid  WHERE A.del=1  AND B.del=1 AND B.subject_id='$ref_subject_name' AND A.academic_year ='$ref_academic_year'  AND A.current_year ='$ref_current_year'  AND A.academic_type ='$ref_academic_type'  AND A.course_id ='$ref_course_id' AND  A.exam_name='$ref_exam_id' AND C.del=1 AND C.academic_year='$ref_academic_year' AND C.course_id='$ref_course_id' AND C.semester_no='$ref_current_year' AND C.subject_enable=1";
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $row_section=mysqli_fetch_array($result_section);
   $c_exam_date=$row_section[0];
   $c_exam_session=$row_section[1];
   $c_internal_max=$row_section[2];
   $c_viva_max=$row_section[3];
   $c_external_max=$row_section[4];
   $c_pass_mark=$row_section[5];

   $c_subject_id=$row_section[6];
   $c_subject_name=$row_section[7];
   $c_subject_cat=$row_section[8];
   $c_subject_mainid=$row_section[9];
   $c_subject_main=$row_section[10];
   $c_exam_sub_id=$row_section[11];
   $c_batch=$row_section[12];
   $c_subject_id=stripslashes($c_subject_id);
   $c_subject_name=stripslashes($c_subject_name);
   $c_subject_main=stripslashes($c_subject_main);

   $row_dept=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND id='$c_subject_cat'"));
   $c_subject_category=stripslashes($row_dept['category_name']);


   $c_batch_list=explode(',',$c_batch);
   $batch_str='';
   $batch_search_str='';
   if(sizeof($c_batch_list)!=$total_batch_ref){
     foreach($c_batch_list as $bid)
     {
       $batch_str.=$f_batch_str[$bid].', ';
       $batch_search_str.=' batch_no="'.$bid.'" OR ';
     }
     $batch_str=substr($batch_str,0,-2);
     if($batch_search_str)
     $batch_search_str=' AND ('.substr($batch_search_str,0,-3).')';
   }


   $ref_exam_label['subject']=$c_subject_id.' - <span  style="font-size:14px;">'.$c_subject_name.'</span>';
   $ref_exam_label['slabel']=($c_subject_category?$c_subject_category.": ":"").$c_subject_name;
   $ref_exam_label['date']=date('d-m-y',strtotime($c_exam_date)).' | '.$c_exam_session;


    include('files/qr/qrlib.php');
    $sql_sub='SELECT GROUP_CONCAT( roll_no SEPARATOR ",") FROM cia_batch_tb WHERE del=1 AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" AND current_year="'.$ref_current_year.'" '.$batch_search_str.' ';
    $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
    $row_section=mysqli_fetch_array($result_sub);
    $roll_no=$row_section[0];
    $reg_no_string='';
    $student_regno_list=explode(',',$roll_no);
    $reg_no_tmp=implode("' OR register_no='",$student_regno_list);
    if(trim(str_replace("' OR register_no='",'',$reg_no_tmp)))
    $reg_no_string=" AND (register_no='$reg_no_tmp') ";

    $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT uregister_no, register_no FROM student_profile_tb WHERE del=1 $reg_no_string ORDER BY academic_year DESC, uregister_no ASC, register_no ASC");
    $student_regno=array();
    $page=1;
    $counter=0;
    while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
    {
      $student_regno[$page]['print_no'][]=($row_stu[0]?$row_stu[0]:$row_stu[1]);
      $student_regno[$page]['reg_no'][]=$row_stu[1];
      $counter++;
      if($counter%50==0)
      $page++;
    }
    $counter=sizeof($student_regno);
    $print_container='';

    $margin_str='0px 0px 0px 0px';

    foreach($student_regno as $page => $reg_no_list)
    {

   $sql_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM cia_omr_sheet_50_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$ref_subject_name.'" AND mark_type="'.$ref_mark_option.'" AND page_no="'.$page.'" AND schedule_id="'.$c_exam_sub_id.'" ');
   $folio_number='';
   $reg_no_str=implode(',',$reg_no_list['reg_no']);
   if(mysqli_num_rows($sql_sub)>0)
   {
     $row_sub=mysqli_fetch_array($sql_sub);
     $folio_number=$row_sub[0];
     mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE cia_omr_sheet_50_tb SET
     register_no= "'.$reg_no_str.'",
     updated_by= "'.$a_username.'",
     updated_ip= "'.$a_user_ip.'",
     updated_dt = "'.$a_user_dt.'"
     where id ="'.$folio_number.'"');
   }
   if($folio_number=='')
   {
     $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_sheet_50_tb( exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, page_no, mark_type, register_no, created_dt, created_ip, created_by) VALUES ('$ref_exam_id', '$ref_course_id', '$ref_academic_year', '$ref_current_year', '$ref_academic_type',  '$ref_subject_name', '$c_exam_sub_id', '$page', '$ref_mark_option', '$reg_no_str', '$a_user_dt', '$a_user_ip', '$a_username') ");
     if($result_sub)
     {
       $sql_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM cia_omr_sheet_50_tb WHERE del=1 AND exam_name="'.$ref_exam_id.'" AND course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND subject_id="'.$ref_subject_name.'" AND mark_type="'.$ref_mark_option.'" AND page_no="'.$page.'" AND schedule_id="'.$c_exam_sub_id.'"');
       $row_sub=mysqli_fetch_array($sql_sub);
       $folio_number=$row_sub[0];
     }
   }
   if($ref_mark_option=='I')
   {
     $ref_mark_label='Internal :'.$c_internal_max.' Marks';
     $max_marks_label=$c_internal_max;
   }
   else if($ref_mark_option=='V')
   {
     $ref_mark_label='Viva :'.$c_viva_max.' Marks';
     $max_marks_label=$c_viva_max;
   }
   else
   {
     $ref_mark_label='Theory :'.$c_external_max.' Marks';
     $max_marks_label=$c_external_max;
   }


   ///////////////Update Log////////////////
   $log_object=array($url_ref,'Generate','Successful',$folio_number,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
   insert_log($log_object);
  /* $folio_id=$folio_number.'ZZZ'.$ref_exam_id.'ZZZ'.$page.'ZZZ'.$ref_mark_option.'ZZZ'.$ref_course_id.'ZZZ'.
    substr($ref_academic_year,0,4).'ZZZ'.$ref_current_year.'ZZZ'.
    substr($ref_academic_type,0,1).'ZZZ'.$c_exam_sub_id.'ZZZ'.$ref_subject_name;*/
 

    $folio_id=$folio_number.'ZZZ'.$ref_exam_id.'ZZZ'.$page.'ZZZ'.$c_exam_sub_id;

    $filename = 'files/qr/img/'.$ref_exam_id.'_'.$folio_number.'_'.$page.'.png';
    QRcode::png($folio_id, $filename, "L", "4", 2);

    $page_style='';
    if($counter!=$page)
    $page_style='page-break-after:always;';

    $print_container.="<div style='float:left; width:100%; padding:0px; margin:$margin_str; $page_style '>
    <div style='float:left; width:145px; height:800px; padding:170px 0 0 15px;  margin:0px; text-align:center; overflow:hidden; '>
    <img src='$filename' width='90' style='margin-bottom:5px;' align='center'> <br>".
   '<table width="130" border="0" cellspacing="0" cellpadding="0" class="table-bordered">
     <tr>
       <td height="20" align="left" class="subtitle" colspan="2"><strong>'.$ref_exam_label['exam_name'].'</strong></td>
     </tr>
     <tr>
         <td height="20" align="left" class="subtitle" colspan="2"><strong>'.$ref_exam_label['course'].'</strong>  '.substr($ref_academic_year,0,5).substr($ref_academic_year,-2).' ('.$ref_academic_type.')</td>
     </tr>
     <tr>
       <td height="20" align="left" class="subtitle" colspan="2">'.$ref_exam_label['subject'].'</td>
     </tr>
     '.($batch_str?'<tr>
       <td height="10" align="left" class="subtitle" colspan="2">B: '.$batch_str.'</td>
     </tr>':'').'
     <tr>
       <td height="20" align="left" class="subtitle" colspan="2">'.$ref_mark_label.'</td>
     </tr>
     
     <tr>
       <td height="20" align="left" class="subtitle1">Date&nbsp; </td>
       <td align="left" class="subtitle">  '.$ref_exam_label['date'].'</td>
     </tr> 
   </table></div><div style="float:left; width:300px; padding:40px 0px 0px;  margin:0px;">'.printRegNo($reg_no_list['print_no']).'</div>
<div style="float:right; width:50px; padding-top:330px; font-size:28px; text-align:center; font-weight:bold;">'.($ref_mark_option=='E'?'T':$ref_mark_option).'<br>'.$max_marks_label.'<br><small style="font-size:11px;">Marks</small>

<div style="height:530px; position:relative;"><div style=" position:absolute; -webkit-transform: rotate(-90deg); -webkit-transform-origin: left bottom; -moz-transform: rotate(-90deg); -moz-transform-origin:  left bottom; -o-transform: rotate(-90deg); -o-transform-origin:  left bottom; transform: rotate(-90deg); transform-origin:  left bottom; font-size:12px; white-space:nowrap; bottom: 0px; left: 30px;">'.$ref_exam_label['slabel'].'</div></div>

<div style="font-size:30px;  padding-top:30px; text-align:center; font-weight:bold;">'.$page.'<br><small style="font-size:11px;">Page</small></div></div></div>';

   $margin_str='0px 0px 0px 0px';
 }

    //print_r($student_regno);
}

}
function printRegNo($reg_no)
{
  $result='<table cellpadding="0" cellspacing="0">
    <tr> <td height="20"><p class="register_no">'.$reg_no['0'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['1'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['2'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['3'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['4'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['5'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['6'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['7'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['8'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['9'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['10'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['11'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['12'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['13'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['14'].'</p></td> </tr>
    <tr> <td height="18"><p class="register_no">'.$reg_no['15'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['16'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['17'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['18'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['19'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['20'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['21'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['22'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['23'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['24'].'</p></td> </tr>
    <tr> <td height="16"></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['25'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['26'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['27'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['28'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['29'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['30'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['31'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['32'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['33'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['34'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['35'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['36'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['37'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['38'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['39'].'</p></td> </tr>
    <tr> <td height="18"><p class="register_no">'.$reg_no['40'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['41'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['42'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['43'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['44'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['45'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['46'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['47'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['48'].'</p></td> </tr>
    <tr> <td height="20"><p class="register_no">'.$reg_no['49'].'</p></td> </tr>
  </table>';
  return $result;
}
?>
<html>
<style type="text/css">
body { margin: 0px; padding:0px; }p{margin:0px;  padding:0px;} .register_no{font-size: 11px; color: #000; padding-left: 8px; }
.subtitle{ font-size: 12px; line-height: 13px; color: #000; margin:0px;  padding:0px;}
.subtitle1{ font-size: 11px; line-height: 12px; color: #000; margin:0px;  padding:0px;}
table {border-collapse: collapse; border-spacing: 0;}
.table-bordered > thead > tr > th, .table-bordered > tbody > tr > th, .table-bordered > tfoot > tr > th, .table-bordered > thead > tr > td, .table-bordered > tbody > tr > td, .table-bordered > tfoot > tr > td { border: 1px solid #999;  vertical-align:top; padding: 3px 0px 3px 3px; }
</style>
<body onload="window.print()">
  <?PHP echo $print_container ?>
</body>
</html>
