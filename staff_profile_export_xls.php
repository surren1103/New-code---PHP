<?PHP
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the staff workbook to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate('staff_profile_export.php');   // Excel export of that page: same menu permission, checked before any query or workbook output (the gate exits when denied)
require_once(dirname(__FILE__).'/staff_profile_export_transport_lib.php');
date_default_timezone_set('Asia/Kolkata');
if($_SERVER['REQUEST_METHOD']=='GET')
{
$academic_year_ref=$_GET['academic_year'];
$course_name_ref=$_GET['course_name'];
$list_text=$_GET['list_text'];
$flag=$_GET['flag'];
$report_title=$_GET['report_title'];
$s_no=$_GET['s_no'];
$header=$_GET['header'];
//echo $academic_year_ref.'-'.$course_name_ref.'-'.$list_text.'-'.$flag;
if($flag==1)
{

define('EOL',(PHP_SAPI == 'cli') ? PHP_EOL : '<br />');

/** Include PHPExcel */
require_once 'assets/excel/PHPExcel.php';
/* Cell values from the database (names, addresses, ID numbers, ...) go through setCellValue(): PHPExcel's default binder stores a string that starts
   with "=" as a FORMULA. This binder stores such strings as text and leaves every other value to the default binder, so numbers stay numbers
   (S.No., age, numeric IDs), dates stay the d-m-Y text they were and empty cells stay empty. The report writes no formulas of its own. */
if(!class_exists('CisNoFormulaValueBinder'))
{
class CisNoFormulaValueBinder extends PHPExcel_Cell_DefaultValueBinder
{
public function bindValue(PHPExcel_Cell $cell, $value = null)
{
if(is_string($value) && strlen($value)>1 && $value[0]==='=')
{
$cell->setValueExplicit(PHPExcel_Shared_String::SanitizeUTF8($value), PHPExcel_Cell_DataType::TYPE_STRING);
return true;
}
return parent::bindValue($cell, $value);
}
}
}
PHPExcel_Cell::setValueBinder(new CisNoFormulaValueBinder());


$objPHPExcel = new PHPExcel();

$objPHPExcel->getProperties()->setCreator($a_username)
							 ->setLastModifiedBy($a_username)
							 ->setTitle("Staff Details")
							 ->setSubject("Staff Details")
							 ->setDescription("Staff Details.")
							 ->setKeywords("Staff Details")
							 ->setCategory("Staff Details");



$course_name_ref_temp=explode("---",$course_name_ref);


$list_text_temp=explode(',',$list_text);
$class_course_details='';
$stu_params=array();   // bound values of the staff query below
 //$search_label_1.=$course_name_ref_temp[0]."\t";
 if($course_name_ref!='')
 {
 $class_course_details=" AND job_category=? ";
 $stu_params[]=(string)$course_name_ref;   // request value: bound as text, as the quoted literal was
 }
if($course_name_ref=="")
{
$academic_course_name_label="All Category";
}
else if($course_name_ref!="")
{
$academic_course_name_label=$course_name_ref;
}


$temp_dropdown_details=array();
$temp_department_details=array();
$temp_designation_details=array();

if(in_array('Department',$list_text_temp)==true || in_array('Extra Curricular',$list_text_temp)==true || in_array('Skills',$list_text_temp)==true || in_array('Educational Qualification',$list_text_temp)==true || in_array('Designation',$list_text_temp)==true || in_array('Category',$list_text_temp)==true || in_array('Bank Name',$list_text_temp)==true )
{
$sql_section='SELECT * FROM  edu_setup_tb WHERE  del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_name=stripslashes($category_name);
$category_sname=stripslashes($category_sname);
$temp_dropdown_details[$c_id]=$category_name;
}
}

if(in_array('Department',$list_text_temp)==true)
{
$sql_section='SELECT * FROM  staff_dept_master WHERE  del=1 ORDER BY d_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['name'];
$category_name=stripslashes($category_name);
$temp_department_details[$c_id]=$category_name;
}

}
if(in_array('Designation',$list_text_temp)==true)
{
$sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['name'];
$category_name=stripslashes($category_name);
$temp_designation_details[$c_id]=$category_name;
}
}

$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE del!=0 ORDER BY category_order ASC');
$category_list=array();
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$s_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_list[$s_id]=stripslashes($category_name);
}


$temp_attendance_details=array();
if(in_array('Payroll Type',$list_text_temp)==true)
{
$sql_student="Select * from basic_setup_payroll_tb  where del=1 ORDER BY id ASC ";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
while(($rows_student=mysqli_fetch_array($result_student))!=false)
{
$r_staff_category=$rows_student['payroll_type']; 
$r_id=$rows_student['id'];
$temp_attendance_details[$r_id]=$r_staff_category;
}
}

$order_by_list='';
if(in_array('Subject Handling',$list_text_temp)==true)
{
$sql_class_select="SELECT * FROM basic_setup_course_tb WHERE  del=1";
$result_class_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_class_select);
while(($row_class_select=mysqli_fetch_array($result_class_select))!=false)
{
$class_name_temp=$row_class_select['course_name'];
$order_by_list.="'".$class_name_temp."',";
}
if($order_by_list)
$order_by_list=substr($order_by_list,0,-1);
}


















$list_text_temp=explode(',',$list_text);
$rowno=1;
$colno='A';
if($s_no==1)
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'S.No.');
$colno++;
}
$marksheet_flag=0;
for($l=0;$l<sizeof($list_text_temp);$l++)
{
if($list_text_temp[$l]=="Personal Identification")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Personal Identification1');
$colno++;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Personal Identification2');
$colno++;
}
else if($list_text_temp[$l]=="Releaving Info")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Releaving Info');
$colno++;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'R.Year');
$colno++;
}
else if($list_text_temp[$l]=="Mark Sheet")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Class/Program');
$colno++;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Board/Univ.');
$colno++;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Regsiter No');
$colno++;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Passed Out');
$colno++;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Serial No');
$colno++;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Issued Date');
$colno++;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell, 'Marks %');
$colno++;

$marksheet_flag=1;
}
else if(trim($list_text_temp[$l])!="")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,$list_text_temp[$l],PHPExcel_Cell_DataType::TYPE_STRING);   // field label from the request: always text, so a label starting with = is not stored as a formula
$colno++;
}
}
$order_by_label='';
$sql_order="SELECT * FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC";
 $result_order=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_order);
 while(($row_order=mysqli_fetch_array($result_order))!=false)
 {
    $c_id=$row_order['id'];
    $order_by_label.=" '$c_id',";
 }
 if($order_by_label)
 {
  $order_by_label=substr($order_by_label,0,-1);
  $order_by_label=" Field(course_id,$order_by_label ) ";
 }

if($order_by_label=='')
$order_by_label.=' academic_year DESC, register_no ASC';
else
$order_by_label.=', academic_year DESC, register_no ASC';

$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE del!=0 ORDER BY category_order ASC');
$category_list=array();
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$s_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_list[$s_id]=stripslashes($category_name);
}

$discontinued=$_GET['discontinued'];
$discontinued_text='';
if($discontinued=='Regular')
$discontinued_text=" AND (releaving_date='0000-00-00' OR releaving_date>=DATE(NOW())) ";
if($discontinued=='Discontinue')
$discontinued_text=" AND (releaving_date!='0000-00-00' AND releaving_date<DATE(NOW())) ";

$staff_order=getstaffOrder();
$staff_order_str="";
if($staff_order)
$staff_order_str=" ORDER BY FIELD(id, $staff_order)";

$spx_map=array();
if(cis_spx_any($list_text_temp))
$spx_map=cis_spx_load($GLOBALS["__CIS_MYSQLI"]);   // Staff Transport Details: one query for the whole report, only when a transport field was chosen

$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1 $class_course_details $discontinued_text $staff_order_str";
//echo $sql_stu;
$stmt_stu=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], $sql_stu);
if($stu_params) mysqli_stmt_bind_param($stmt_stu, str_repeat('s', count($stu_params)), ...$stu_params);
mysqli_stmt_execute($stmt_stu);
$result_stu=mysqli_stmt_get_result($stmt_stu);
$counter=1;
$current_date=date('Y-m-d');

while(($row_stu=mysqli_fetch_array($result_stu))!=false)
{
	$st_id=$row_stu['id'];
$joined_date=$row_stu['joined_date'];
$staff_id=$row_stu['staff_id'];
$staff_name=$row_stu['staff_name'];
$staff_initial=$row_stu['staff_initial'];
$staff_old_id=$row_stu['staff_old_id'];
$staff_bio_id=$row_stu['staff_bio_id'];
$staff_title=$row_stu['staff_title'];
$staff_photo=$row_stu['staff_photo'];
$staff_gender=$row_stu['staff_gender'];
$staff_dob=$row_stu['staff_dob'];
$staff_bg=$row_stu['staff_bg'];
$staff_religion=$row_stu['staff_religion'];
$staff_community=$row_stu['staff_community'];
$staff_caste =$row_stu['staff_caste'];
$marital_status =$row_stu['marital_status'];
$qualification =$row_stu['qualification'];
$mobile_1=$row_stu['mobile_1'];
$mobile_2=$row_stu['mobile_2'];
$email_id=$row_stu['email_id'];
$permanent_address=$row_stu['permanent_address'];
$door_no=$row_stu['door_no'];
$street=$row_stu['street'];
$post=$row_stu['post'];
$taluk=$row_stu['taluk'];
$district=$row_stu['district'];
$state=$row_stu['state'];
$country=$row_stu['country'];
$pincode=$row_stu['pincode'];
$class_type=$row_stu['class_type'];
$t_subject_specialization=$row_stu['subject_specialization'];
$t_language_known=$row_stu['language_known'];
$job_category=$row_stu['job_category'];
$designation=$row_stu['designation'];
$job_type=$row_stu['job_type'];
$att_category=$row_stu['att_category'];
$s_payroll_type=$row_stu['payroll_type'];
$releaving_date=$row_stu['releaving_date'];
$releaving_info=$row_stu['releaving_info'];
$releaving_attachment=$row_stu['releaving_attachment'];
$b_ac_no=$row_stu['b_ac_no'];
$b_ac_name =$row_stu['b_ac_name'];
$b_name =$row_stu['b_name'];
$b_branch=$row_stu['b_branch'];
$b_ifsc=$row_stu['b_ifsc'];
$marital_status=$row_stu['marital_status'];
$father_name=$row_stu['father_name'];
$pan_no=$row_stu['pan_no'];
$pfa_no=$row_stu['pf_ac_no'];   // PF account number column (staff_profile_edit.php saves the "PF Acc.No." field to pf_ac_no; pfa_no does not exist)
$reg_no=$row_stu['reg_no'];
$reg_date=$row_stu['reg_date'];
$RIT_council=$row_stu['RIT_council'];
$address_proof=$row_stu['address_proof'];
$address_proof_id=$row_stu['address_proof_id'];
$identity_proof=$row_stu['identity_proof'];
$identity_proof_id=$row_stu['identity_proof_id'];
$extra_curricular=$row_stu['extra_curricular'];
$extra_skills=$row_stu['extra_skills'];
$aadhar_no=$row_stu['aadhar_no'];
$passport_no=$row_stu['passport_no'];
$driving_lic=$row_stu['driving_lic'];
$voter_id=$row_stu['voter_id'];
$eb_proof=$row_stu['eb_proof'];
$rental_agree=$row_stu['rental_agree'];
$esi_no=$row_stu['esi_no'];



 if($releaving_date  && $releaving_date!='0000-00-00')
  $releaving_date=date('d-m-Y',strtotime($releaving_date));
  else
  $releaving_date='';

  if($joined_date  && $joined_date!='0000-00-00')
  $joined_date=date('d-m-Y',strtotime($joined_date));
  else
  $joined_date='';

 if($staff_dob  && $staff_dob!='0000-00-00')
  $staff_dob=date('d-m-Y',strtotime($staff_dob));
  else
  $staff_dob='';

 if($reg_date  && $reg_date!='0000-00-00')
  $reg_date=date('d-m-Y',strtotime($reg_date));
  else
  $reg_date='';
  
  
  $staff_age='';
if($staff_dob!='' && $staff_dob!='0000-00-00'){
$staff_dob=date('d-m-Y',strtotime($staff_dob));
$birthDate = explode("-", $staff_dob);
 $staff_age = trim((date("md", date("U", mktime(0, 0, 0, $birthDate[0], $birthDate[1], $birthDate[2]))) > date("md")?((date("Y") - $birthDate[2]) - 1): (date("Y") - $birthDate[2])));
}
else{
$staff_dob='';
$staff_age='';
}


$rowno++;
$colno='A';

if($s_no==1)
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$counter);
$colno++;
}


$list_text_temp=explode(',',$list_text);
for($l=0;$l<sizeof($list_text_temp);$l++)
{
if($l>0)
$border_left_class='';

if($list_text_temp[$l]=="Staff ID")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_id));
$colno++;
}
else if($list_text_temp[$l]=="Staff Full Name")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_title)." ".stripslashes($staff_name)." ".stripslashes($staff_initial));
$colno++;
}
else if($list_text_temp[$l]=="Staff Old ID")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_old_id));
$colno++;
}
else if($list_text_temp[$l]=="Staff Bio-ID")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_bio_id));
$colno++;
}
else if($list_text_temp[$l]=="Staff Title")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_title));
$colno++;
}
else if($list_text_temp[$l]=="Staff Name")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_name));
$colno++;
}
else if($list_text_temp[$l]=="Staff Initial")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_initial));
$colno++;
}



else if($list_text_temp[$l]=="Joined Date")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$joined_date);
$colno++;
}
else if($list_text_temp[$l]=="Category")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$temp_dropdown_details[$job_category]);
$colno++;
}
else if($list_text_temp[$l]=="Department")
{

$sql_search="SELECT DISTINCT(department) FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id'  AND from_date<='$current_date' AND (to_date>='$current_date' OR  to_date='0000-00-00') ORDER BY id ASC";
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  $row_list_str='';
  while(($row_search=mysqli_fetch_array($result_search))!=false)
  {
  $e_department=$row_search[0];
if($temp_department_details[$e_department])
  $row_list_str.=$temp_department_details[$e_department].', ';
  }
  if($row_list_str)
  $row_list_str=substr($row_list_str,0,-2);

$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$row_list_str);
$colno++;
}
else if($list_text_temp[$l]=="Designation")
{
 $sql_search="SELECT  department, designation FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id'  AND from_date<='$current_date' AND (to_date>='$current_date' OR  to_date='0000-00-00') ORDER BY id ASC";
    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    $row_list_str='';
    while(($row_search=mysqli_fetch_array($result_search))!=false)
    {
    $e_department=$row_search[0];
    $e_designation=$row_search[1];
    $row_list_str.=$temp_designation_details[$e_designation].' ('.$temp_department_details[$e_department].'), ';
    }
    if($row_list_str)
    $row_list_str=substr($row_list_str,0,-2);

$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$row_list_str);
$colno++;
}
else if($list_text_temp[$l]=="Levels")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($class_type));
$colno++;
}
else if($list_text_temp[$l]=="Gender")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_gender));
$colno++;
}
else if($list_text_temp[$l]=="DOB")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$staff_dob);
$colno++;
}

else if($list_text_temp[$l]=="Blood Group")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($category_list[$staff_bg]));
$colno++;
}
else if($list_text_temp[$l]=="Religion")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($category_list[$staff_religion]));
$colno++;
}
else if($list_text_temp[$l]=="Community")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($category_list[$staff_community]));
$colno++;
}
else if($list_text_temp[$l]=="Caste")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_caste));
$colno++;
}
else if($list_text_temp[$l]=="Marital Status")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($marital_status));
$colno++;
}
else if($list_text_temp[$l]=="Age")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($staff_age));
$colno++;
}


else if($list_text_temp[$l]=="Father Name")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($father_name));
$colno++;
}
else if($list_text_temp[$l]=="Mobile1")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($mobile_1),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="Mobile2")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($mobile_2),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="Email")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($email_id));
$colno++;
}
else if($list_text_temp[$l]=="Discontinued")
{
if($releaving_date=='' || $releaving_date=='0000-00-00')
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,'');
$colno++;
}
else
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,date('d-m-Y',strtotime($releaving_date)));
$colno++;
}
}
else if($list_text_temp[$l]=="Reason")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($releaving_info));
$colno++;
}
else if($list_text_temp[$l]=="Aadhar No")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($aadhar_no),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="Passport No")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($passport_no),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="Driving License")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($driving_lic),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="Voter-ID No")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($voter_id),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="Electricity Service No.")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($eb_proof),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="PAN No.")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($pan_no),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="Previous Experience")
{
   $sql_group="SELECT from_date, to_date, location FROM staff_experience_tb  WHERE del=1 AND staff_id='$st_id'  ORDER BY id ASC";
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        $row_list_str='';
        if(mysqli_num_rows($result_group)>=0)
        {
        $ecounter=0;
        $diff_total=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $g_from_date=$row_group[0];
        $g_to_date=$row_group[1];
        $g_location=$row_group[2];

    	$g_from_date=date('d-m-Y',strtotime($g_from_date));
    	$g_to_date=date('d-m-Y',strtotime($g_to_date));

        $g_from_date=explode(",",$g_from_date);
         $g_from_date_str='';
        for($i=0;$i<sizeof($g_from_date);$i++)
        {
        $g_from_date_str.=$g_from_date[$i]."<br>";
        $g_from_date_diff=date('Y-m-d',strtotime($g_from_date[$i]));
        }
        $g_to_date=explode(",",$g_to_date);
        $g_to_date_str='';
        for($i=0;$i<sizeof($g_to_date);$i++)
        {
        $g_to_date_str.=$g_to_date[$i]."</br>";
        $g_to_date_diff=date('Y-m-d',strtotime($g_to_date[$i]));      
        }
   
   
$diff = abs(strtotime($g_to_date_diff) - strtotime($g_from_date_diff));
$years = floor($diff / (365*60*60*24));
$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
$days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
$str_date+=$years+$months+$days;
$diff_total+= $diff;
//$row_list_str.=$diff_total;

         
          
        $ecounter++;
        }
        } 
    
    $years_s1 = floor($diff_total / (365*60*60*24));
$months_s1 = floor(($diff_total - $years_s1 * 365*60*60*24) / (30*60*60*24));
$days_s1 = floor(($diff_total - $years_s1 * 365*60*60*24 - $months_s1*30*60*60*24)/ (60*60*24)); 

    if($row_list_str)
    $row_list_str=substr($row_list_str,0,-2);
    
/*    if($years_s1==0)
    $student_data_content.="<td    valign='top'> </td>";
    else
    $student_data_content.="<td    valign='top'>".$years_s1." years ".$months_s1." months ".$days_s1." days</td>";   */
 
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$row_list_str);
$colno++;
}
// else if($list_text_temp[$l]=="RIT Experience")
// {
//   $sql_group="SELECT from_date, to_date FROM staff_designation_tb  WHERE del=1 AND staff_id='$st_id'  ORDER BY id ASC";
//         $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
//         $row_list_str='';
//         if(mysqli_num_rows($result_group)>=0)
//         {
//         $ecounter=0;
//         $diff_total_sum=0;
//         $diff_totals=0;
//         while(($row_group=mysqli_fetch_array($result_group))!=false)
//         {
//         $h_from_date=$row_group[0];
//         $h_to_date=$row_group[1];
        


//     	$h_from_date=date('d-m-Y',strtotime($h_from_date));
//     	$h_from_date_diff=date('Y-m-d',strtotime($h_from_date));
//         if($h_to_date>2){
//     	$h_to_date_str=($h_to_date=date('d-m-Y',strtotime($h_to_date)));
//     	$h_to_date_diff=date('Y-m-d',strtotime($h_to_date));}
//     	else
//     	{
//     	$h_to_date_diff=date("Y-m-d");}

// $diff = abs(strtotime($h_to_date_diff) - strtotime($h_from_date_diff));

// $years = floor($diff / (365*60*60*24));
// $months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
// $days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
// $diff_totals+= $diff;
// $row_list_str.=$diff_totals;

    
//           $ecounter++;
//         }
//         }
        
    
//     $years_s2 = floor($diff_totals / (365*60*60*24));
// $months_s2 = floor(($diff_totals - $years_s2 * 365*60*60*24) / (30*60*60*24));
// $days_s2 = floor(($diff_totals - $years_s2 * 365*60*60*24 - $months_s2*30*60*60*24)/ (60*60*24)); 

//     if($row_list_str)
//     $row_list_str=substr($row_list_str,0,-2);

//  /*   $student_data_content.="<td    valign='top'>".$years_s2." years ".$months_s2." months ".$days_s2." days</td>";   */
 
// $cell=$colno.$rowno;
// $objPHPExcel->setActiveSheetIndex(0)
//             ->setCellValue($cell,$row_list_str);
// $colno++;
// }
else if($list_text_temp[$l]=="RIT Experience")
{
   $sql_group="SELECT from_date, to_date FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
   $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);

   $diff_totals = 0;
   if(mysqli_num_rows($result_group) > 0)
   {
       while(($row_group = mysqli_fetch_array($result_group)) != false)
       {
           $h_from_date = $row_group['from_date'];
           $h_to_date = $row_group['to_date'];
           
           $h_from_date_diff = date('Y-m-d', strtotime($h_from_date));
           $h_to_date_diff = ($h_to_date && $h_to_date != '0000-00-00') ? date('Y-m-d', strtotime($h_to_date)) : date("Y-m-d");
           
           $diff = abs(strtotime($h_to_date_diff) - strtotime($h_from_date_diff));
           $diff_totals += $diff;
       }

       // Calculate the total years, months, and days
       $years_s2 = floor($diff_totals / (365*60*60*24));
       $months_s2 = floor(($diff_totals - $years_s2 * 365*60*60*24) / (30*60*60*24));
       $days_s2 = floor(($diff_totals - $years_s2 * 365*60*60*24 - $months_s2*30*60*60*24) / (60*60*24)); 

       $experience_str = $years_s2 . " years " . $months_s2 . " months " . $days_s2 . " days";
   }
   else
   {
       $experience_str = "0 years 0 months 0 days";
   }

   $cell = $colno.$rowno;
   $objPHPExcel->setActiveSheetIndex(0)->setCellValue($cell, $experience_str);
   $colno++;
}

// else if($list_text_temp[$l]=="Total Experience")
// {
//       $sql_group="SELECT institution_type, institution, from_date, to_date, location FROM staff_experience_tb  WHERE del=1 AND staff_id='$st_id'  ORDER BY id ASC";
// $row_list_str='';
//         $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
//         if(mysqli_num_rows($result_group)>=0)
//         {
//         $ecounter=0;
//         $diff_total=0;
//         while(($row_group=mysqli_fetch_array($result_group))!=false)
//         {
//         $g_department=$row_group[0];
//         $g_winstitution=$row_group[1];
//         $g_from_date=$row_group[2];
//         $g_to_date=$row_group[3];
//         $g_location=$row_group[4];

//     	$g_from_date=date('d-m-Y',strtotime($g_from_date));
//     	$g_to_date=date('d-m-Y',strtotime($g_to_date));

//         $g_from_date=explode(",",$g_from_date);
//          $g_from_date_str='';
//         for($i=0;$i<sizeof($g_from_date);$i++)
//         {
//         $g_from_date_str.=$g_from_date[$i]."<br>";
//         $g_from_date_diff=date('Y-m-d',strtotime($g_from_date[$i]));
//         }
//         $g_to_date=explode(",",$g_to_date);
//         $g_to_date_str='';
//         for($i=0;$i<sizeof($g_to_date);$i++)
//         {
//         $g_to_date_str.=$g_to_date[$i]."</br>";
//         $g_to_date_diff=date('Y-m-d',strtotime($g_to_date[$i]));      
//         }

// $diff = abs(strtotime($g_to_date_diff) - strtotime($g_from_date_diff));
// $years = floor($diff / (365*60*60*24));
// $months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
// $days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
// $str_date+=$years+$months+$days;
// $diff_total+= $diff;


//         $ecounter++;
//         }
//         }

//      $sql_group="SELECT from_date, to_date FROM staff_designation_tb  WHERE del=1 AND staff_id='$st_id'  ORDER BY id ASC";
//         $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
//         if(mysqli_num_rows($result_group)>=0)
//         {
//         $ecounter=0;
//         $diff_total_sum=0;
//         $diff_totals=0;
//         while(($row_group=mysqli_fetch_array($result_group))!=false)
//         {
//         $h_from_date=$row_group[0];
//         $h_to_date=$row_group[1];

//     	$h_from_date=date('d-m-Y',strtotime($h_from_date));
//     	$h_from_date_diff=date('Y-m-d',strtotime($h_from_date));
//         if($h_to_date>2){
//     	$h_to_date_str=($h_to_date=date('d-m-Y',strtotime($h_to_date)));
//     	$h_to_date_diff=date('Y-m-d',strtotime($h_to_date));}
//     	else
//     	{
//         $h_to_date_diff=date("Y-m-d");}

// $diff = abs(strtotime($h_to_date_diff) - strtotime($h_from_date_diff));

// $years = floor($diff / (365*60*60*24));
// $months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
// $days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
// $diff_totals+= $diff;
// $row_list_str=$diff_totals;
//  $student_data_content.=" ".$years_s." years ".$months_s." months ".$days_s." days";    
//         $ecounter++;
//         }
//         }
  
// $diff_total_sum+= $diff_total+$diff_totals;
// $years_s = floor($diff_total_sum / (365*60*60*24));
// $months_s = floor(($diff_total_sum - $years_s * 365*60*60*24) / (30*60*60*24));
// $days_s = floor(($diff_total_sum - $years_s * 365*60*60*24 - $months_s*30*60*60*24)/ (60*60*24)); 
        

//     if($row_list_str)
//     $row_list_str=substr($row_list_str,0,-2);

        
 
// $cell=$colno.$rowno;
// $objPHPExcel->setActiveSheetIndex(0)
//             ->setCellValue($cell,$student_data_content);
// $colno++;
// }
else if($list_text_temp[$l]=="Total Experience")
{
    $diff_total_sum = 0; // Initialize the total sum for experience

    // Fetch and calculate the experience from `staff_experience_tb`
    $sql_group = "SELECT institution_type, institution, from_date, to_date, location FROM staff_experience_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
    $result_group = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);

    if(mysqli_num_rows($result_group) > 0) {
        while(($row_group = mysqli_fetch_array($result_group)) != false) {
            $g_from_date_diff = date('Y-m-d', strtotime($row_group['from_date']));
            $g_to_date_diff = ($row_group['to_date'] && $row_group['to_date'] != '0000-00-00') ? date('Y-m-d', strtotime($row_group['to_date'])) : date("Y-m-d");

            $diff = abs(strtotime($g_to_date_diff) - strtotime($g_from_date_diff));
            $diff_total_sum += $diff;
        }
    }

    // Fetch and calculate the experience from `staff_designation_tb`
    $sql_group = "SELECT from_date, to_date FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' ORDER BY id ASC";
    $result_group = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);

    if(mysqli_num_rows($result_group) > 0) {
        while(($row_group = mysqli_fetch_array($result_group)) != false) {
            $h_from_date_diff = date('Y-m-d', strtotime($row_group['from_date']));
            $h_to_date_diff = ($row_group['to_date'] && $row_group['to_date'] != '0000-00-00') ? date('Y-m-d', strtotime($row_group['to_date'])) : date("Y-m-d");

            $diff = abs(strtotime($h_to_date_diff) - strtotime($h_from_date_diff));
            $diff_total_sum += $diff;
        }
    }

    // Calculate the total experience in years, months, and days
    $years_s = floor($diff_total_sum / (365*60*60*24));
    $months_s = floor(($diff_total_sum - $years_s * 365*60*60*24) / (30*60*60*24));
    $days_s = floor(($diff_total_sum - $years_s * 365*60*60*24 - $months_s*30*60*60*24) / (60*60*24));

    // Prepare the output string
    $experience_str = $years_s . " years " . $months_s . " months " . $days_s . " days";

    // Set the value in the Excel cell
    $cell = $colno.$rowno;
    $objPHPExcel->setActiveSheetIndex(0)->setCellValue($cell, $experience_str);
    $colno++;
}

else if($list_text_temp[$l]=="Identity Proof ID")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($identity_proof_id),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="Full Address")
{
$address_ref='';
if($door_no)
$address_ref=$door_no.' ';
if($street)
$address_ref.=$street;
if($post)
$address_ref.=', '.$post;
if($taluk)
$address_ref.=', '.$taluk;
if($district)
$address_ref.=', '.$district;
if($state)
$address_ref.=', '.$state;
if($pincode)
$address_ref.=' - '.$pincode;
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($address_ref));
$colno++;
}
else if($list_text_temp[$l]=="Door No.")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($door_no));
$colno++;
}
else if($list_text_temp[$l]=="Street")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($street));
$colno++;
}
else if($list_text_temp[$l]=="Post")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($post));
$colno++;
}
else if($list_text_temp[$l]=="Taluk")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($taluk));
$colno++;
}
else if($list_text_temp[$l]=="District")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($district));
$colno++;
}
else if($list_text_temp[$l]=="State")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($state));
$colno++;
}
else if($list_text_temp[$l]=="Pincode")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($pincode));
$colno++;
}
else if($list_text_temp[$l]=="UG")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=5 ORDER BY  FIELD(course_name, '5'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$edu_degree_name=$rows_edu['degree_name'];
//$edu_major_name=$rows_edu['major_name'];
$edu_cname=$temp_dropdown_details[$edu_degree_name];
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}
else if($list_text_temp[$l]=="UG YOP")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=5 ORDER BY  FIELD(course_name, '5'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_yop=$rows_edu['yop'];
$edu_cname=$e_yop;
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}
else if($list_text_temp[$l]=="UG RIT")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=5 ORDER BY  FIELD(course_name, '5'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_institution=$rows_edu['institution'];
$edu_cname=$e_institution;
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}
else if($list_text_temp[$l]=="PG")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=6 ORDER BY  FIELD(course_name, '6'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$edu_degree_name=$rows_edu['degree_name'];
//$edu_major_name=$rows_edu['major_name'];
$edu_cname=$temp_dropdown_details[$edu_degree_name];
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}
else if($list_text_temp[$l]=="PG YOP")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=6 ORDER BY  FIELD(course_name, '6'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_yop=$rows_edu['yop'];
$edu_cname=$e_yop;
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}
else if($list_text_temp[$l]=="PG RIT")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=6 ORDER BY  FIELD(course_name, '6'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_institution=$rows_edu['institution'];
$edu_cname=$e_institution;
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}
else if($list_text_temp[$l]=="P.Hd")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=159 ORDER BY  FIELD(course_name, '159'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$edu_degree_name=$rows_edu['degree_name'];
//$edu_major_name=$rows_edu['major_name'];
$edu_cname=$temp_dropdown_details[$edu_degree_name];
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}
else if($list_text_temp[$l]=="P.Hd Year")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=159 ORDER BY  FIELD(course_name, '159'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_yop=$rows_edu['yop'];
$edu_cname=$e_yop;
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}

else if($list_text_temp[$l]=="P.Hd University")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=159 ORDER BY  FIELD(course_name, '159'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_institution=$rows_edu['institution'];
$edu_cname=$e_institution;
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}

else if($list_text_temp[$l]=="UG University")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=5 ORDER BY  FIELD(course_name, '5'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
// while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
// {
// $e_institution=$rows_edu['institution'];
// $edu_cname=$e_institution;
// $edu_details_str.=$edu_cname?$edu_cname.', ':'';
// }
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_university=$rows_edu['university'];

$university_name='';
if($e_university)
{
    $sql_section=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  edu_setup_tb WHERE category="University"  AND del=1 AND id='.$e_university.' ORDER BY category_order ASC'));
    $university_name=$sql_section['category_name'];
}

$edu_details_str.=$university_name;
}

$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$edu_details_str);
$colno++;
}

else if($list_text_temp[$l]=="PG University")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=6 ORDER BY  FIELD(course_name, '6'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
// while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
// {
// $e_institution=$rows_edu['institution'];
// $edu_cname=$e_institution;
// $edu_details_str.=$edu_cname?$edu_cname.', ':'';
// }
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_university=$rows_edu['university'];

$university_name='';
if($e_university)
{
    $sql_section=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  edu_setup_tb WHERE category="University"  AND del=1 AND id='.$e_university.' ORDER BY category_order ASC'));
    $university_name=$sql_section['category_name'];
}

$edu_details_str.=$university_name;
}

$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$edu_details_str);
$colno++;
}


else if($list_text_temp[$l]=="Educational Qualification")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name in ('5', '6', '7', '4', '80', '3') ORDER BY  FIELD(course_name, '5', '6', '7', '4', '80', '3'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$edu_degree_name=$rows_edu['degree_name'];
$edu_major_name=$rows_edu['major_name'];
$edu_cname=$temp_dropdown_details[$edu_degree_name].($temp_dropdown_details[$edu_major_name]?' - '.$temp_dropdown_details[$edu_major_name]:'');
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,substr($edu_details_str,0,-2));
$colno++;
}
else if($list_text_temp[$l]=="A/c No.")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($b_ac_no),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="A/c Name")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($b_ac_name));
$colno++;
}
else if($list_text_temp[$l]=="Bank Name")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($temp_dropdown_details[$b_name]));
$colno++;
}
else if($list_text_temp[$l]=="Branch")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($b_branch));
$colno++;
}
else if($list_text_temp[$l]=="IFSC Code")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($b_ifsc),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}
else if($list_text_temp[$l]=="PAN No.")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($pan_no),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}

else if($list_text_temp[$l]=="PF Acc.No.")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($pfa_no),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}

else if($list_text_temp[$l]=="ESI No.")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,stripslashes($esi_no),PHPExcel_Cell_DataType::TYPE_STRING);   // identifier: text (leading zeros, > 15 digits)
$colno++;
}

else if($list_text_temp[$l]=="Extra Curricular")
{
$row_list=explode(',',$extra_curricular);
$row_list_str='';
foreach($row_list as $slist)
{
if($temp_dropdown_details[$slist] && $slist)
$row_list_str.=$temp_dropdown_details[$slist].', ';
}
if($row_list_str)
$row_list_str=substr($row_list_str,0,-2);
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$row_list_str);
$colno++;
}
else if($list_text_temp[$l]=="Skills")
{
$row_list=explode(',',$extra_skills);
$row_list_str='';
foreach($row_list as $slist)
{
if($temp_dropdown_details[$slist] && $slist)
$row_list_str.=$temp_dropdown_details[$slist].', ';
}
if($row_list_str)
$row_list_str=substr($row_list_str,0,-2);
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,$row_list_str);
$colno++;
}

else if($list_text_temp[$l]=="Payroll Type")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($temp_attendance_details[$att_category]));
$colno++;
}
else if(cis_spx_is_field($list_text_temp[$l]))
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValueExplicit($cell,cis_spx_value($spx_map,$st_id,trim($list_text_temp[$l])),PHPExcel_Cell_DataType::TYPE_STRING);   // text cell: never a formula
$colno++;
}




else if($list_text_temp[$l]=="Character")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($student_character));
$colno++;
}
else if($list_text_temp[$l]=="TC Apply Date")
{
if($tc_apply_date=='' || $tc_apply_date=='0000-00-00')
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,'');
$colno++;
}
else
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,date('d-m-Y',strtotime($tc_apply_date)));
$colno++;
}
}
else if($list_text_temp[$l]=="TC Issue Date")
{
if($tc_issue_date=='' || $tc_issue_date=='0000-00-00')
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,'');
$colno++;
}
else
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,date('d-m-Y',strtotime($tc_issue_date)));
$colno++;
}
}
else if($list_text_temp[$l]=="TC No.")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,stripslashes($tc_number));
$colno++;
}
else if(trim($list_text_temp[$l])!="")
{
$cell=$colno.$rowno;
$objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue($cell,'');
$colno++;
}
}
$counter++;
}

// $objPHPExcel->getActiveSheet()->setTitle('Simple');


// // Set active sheet index to the first sheet, so Excel opens this as the first sheet
// $objPHPExcel->setActiveSheetIndex(0);

// $current_datetime=date('YmdHis');


// $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
// $objWriter->save('files/excel/staff_profile_report_'.$current_datetime.'.xlsx');


// header("location:files/excel/staff_profile_report_".$current_datetime.".xlsx");


$filename = 'staff_profile_report_' . date('YmdHis') . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$objWriter->save('php://output');
exit;




}
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>Staff Report</title>
<script>
window.close();
</script>
<style>
@media print {
thead { display: table-header-group;}
tfoot { display: table-footer-group; }
body {counter-reset:section;}
#print_page_no {	font-family: Arial, Helvetica, sans-serif;	font-size: 14px;	color: #333333;	margin: 0px;	padding: 0px;}
#print_page_no:after{counter-increment:section;content: "Page: " counter(section);}
}
</style>
</head>
<body style="padding-left:50px;">
<div style="width:850px; margin:20px 10px 20px 30px;">
<?PHP $current_datetime=date('YmdHis'); ?>
<a href="files/excel/staff_profile_report_<?PHP echo $current_datetime ?>.xlsx">Click to download</a>
</div>
</body>
</html>
