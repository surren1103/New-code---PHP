<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned personal records to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate('staff_profile_export.php');   // AJAX endpoint of that page: same menu permission, checked before any lookup (the gate exits when denied)
require_once(dirname(__FILE__).'/staff_profile_export_transport_lib.php');
if($_SERVER['REQUEST_METHOD']=='GET')
{
////////////Update Log///////////////
$log_object=array($url_ref,'Report','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$academic_year_ref=mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], (string)($_GET['academic_year'] ?? ''));   // used inside quoted SQL literals
$academic_section_ref=$_GET['academic_section'];
$course_name_ref=mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], (string)($_GET['course_name'] ?? ''));   // used inside quoted SQL literals
$list_text=$_GET['list_text'];
$flag=$_GET['flag'];
$report_title=$_GET['report_title'];
$s_no=$_GET['s_no'];
$header=$_GET['header'];
$discontinued=$_GET['discontinued'];
//echo $academic_year_ref.'-'.$course_name_ref.'-'.$list_text.'-'.$flag;
if($flag==1)
{


$order_by_label='';
$class_course_details='';
 //$search_label_1.=$course_name_ref_temp[0]."\t";
 if($course_name_ref!='')
 {
 $class_course_details=" AND job_category='".$course_name_ref."' ";
 }








if($course_name_ref=="")
{
$academic_course_name_label="All Category";
}
else if($course_name_ref!="")
{
$academic_course_name_label=$course_name_ref;
}


$list_text_temp=explode(',',$list_text);
$field_name_list_label="<table cellpadding='3' cellspacing='0' class='table table-bordered'>
<thead>
<tr> <th class='nobg noborder' colspan='".sizeof($list_text_temp)."' nowrap>&nbsp;</th></tr>
<tr>";
if($s_no==1)
$field_name_list_label.="<th  nowrap height='30' align='left'>S.No.</th>";
for($l=0;$l<sizeof($list_text_temp);$l++)
{
if(trim($list_text_temp[$l])!="")
$field_name_list_label.="<th  height='30'  nowrap align='left' nowrap>".cis_spx_html($list_text_temp[$l])."</th>";   // field label from the request: HTML-escaped (shown as text)
}
$field_name_list_label.="</tr></thead>
 <tfoot>
<tr>      <th  height='30' align='right' colspan='".(sizeof($list_text_temp)-1)."' class='nobg noborder'>&nbsp; </th>
		  <th  height='30' align='right' width='200' class='nobg noborder'><span  id='print_page_no' style='text-align:center;'>&nbsp;</span>  </th>
		  </tr>
</tfoot>
";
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
$temp_dropdown_details[$c_id]=htmlentities($category_name,ENT_QUOTES);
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
$temp_department_details[$c_id]=htmlentities($category_name,ENT_QUOTES);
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
$temp_designation_details[$c_id]=htmlentities($category_name,ENT_QUOTES);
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

$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1 $class_course_details $discontinued_text  $staff_order_str";
//echo $sql_stu;
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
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
$a_pin=$row_stu['a_pin'];
$aadhar_no=$row_stu['aadhar_no'];
$passport_no=$row_stu['passport_no'];
$driving_lic=$row_stu['driving_lic'];
$voter_id=$row_stu['voter_id'];
$eb_proof=$row_stu['eb_proof'];
$rental_agree=$row_stu['rental_agree'];
$c_permanent_address=$row_stu['communication_address'];
$c_door_no=$row_stu['c_door_no'];
$c_street=$row_stu['c_street'];
$c_post=$row_stu['c_post'];
$c_taluk=$row_stu['c_taluk'];
$c_district=$row_stu['c_district'];
$c_state=$row_stu['c_state'];
$c_country=$row_stu['c_country'];
$c_pincode=$row_stu['c_pincode'];
$c_esi_no=$row_stu['esi_no'];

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



if($s_no==1)
{
$student_data_content.="<tr><td  nowrap valign='top'>".stripslashes($counter)."</td>";
$border_left_class='';
}
else
{
$student_data_content.="<tr >";
$border_left_class=' border_left';
}

$list_text_temp=explode(',',$list_text);
for($l=0;$l<sizeof($list_text_temp);$l++)
{
if($l>0)
$border_left_class='';


if($list_text_temp[$l]=="Staff ID")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_id)."&nbsp;</td>";
else if($list_text_temp[$l]=="Staff Full Name")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_title)." ".stripslashes($staff_name)." ".stripslashes($staff_initial)."&nbsp;</td>";
else if($list_text_temp[$l]=="Staff Title")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_title)."&nbsp;</td>";
else if($list_text_temp[$l]=="Staff Name")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_name)."&nbsp;</td>";
else if($list_text_temp[$l]=="Staff Initial")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_initial)."&nbsp;</td>";
else if($list_text_temp[$l]=="Staff Old ID")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_old_id)."&nbsp;</td>";
else if($list_text_temp[$l]=="Staff Bio-ID")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_bio_id)."&nbsp;</td>";

else if($list_text_temp[$l]=="Joined Date")
{
if($joined_date=='' || $joined_date=='0000-00-00')
$student_data_content.="<td  valign='top' nowrap>&nbsp;</td>";
else
$student_data_content.="<td  valign='top' nowrap>".date('d-m-Y',strtotime($joined_date))."</td>";
}
else if($list_text_temp[$l]=="Category")
$student_data_content.="<td  nowrap valign='top'>".$temp_dropdown_details[$job_category]."&nbsp;</td>";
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
$student_data_content.="<td  valign='top'  >".$row_list_str." &nbsp;</td>";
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
    $row_list_str.=$temp_designation_details[$e_designation] . ( $temp_department_details[$e_department]? '('.$temp_department_details[$e_department].')' : '' ).', ';
    }
    if($row_list_str)
    $row_list_str=substr($row_list_str,0,-2);

    $student_data_content.="<td    valign='top'>".$row_list_str."&nbsp;</td>";
}
else if($list_text_temp[$l]=="Levels")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($class_type)."&nbsp;</td>";
else if($list_text_temp[$l]=="Gender")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_gender)."&nbsp;</td>";
else if($list_text_temp[$l]=="DOB")
{
if($staff_dob=='' || $staff_dob=='0000-00-00')
$student_data_content.="<td  valign='top' nowrap>&nbsp;</td>";
else
$student_data_content.="<td  valign='top' nowrap>".date('d-m-Y',strtotime($staff_dob))."</td>";
}
else if($list_text_temp[$l]=="Blood Group")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($category_list[$staff_bg])."&nbsp;</td>";
else if($list_text_temp[$l]=="Religion")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($category_list[$staff_religion])."&nbsp;</td>";
else if($list_text_temp[$l]=="Community")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($category_list[$staff_community])."&nbsp;</td>";
else if($list_text_temp[$l]=="Caste")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_caste)."&nbsp;</td>";
else if($list_text_temp[$l]=="Marital Status")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($marital_status)."&nbsp;</td>";
else if($list_text_temp[$l]=="Age")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($staff_age)."&nbsp;</td>";
else if($list_text_temp[$l]=="Father Name")
$student_data_content.="<td  valign='top' nowrap>".stripslashes($father_name)."&nbsp;</td>";
else if($list_text_temp[$l]=="Mobile1")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($mobile_1)."&nbsp;</td>";
else if($list_text_temp[$l]=="Mobile2")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($mobile_2)."&nbsp;</td>";
else if($list_text_temp[$l]=="Email")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($email_id)."&nbsp;</td>";
else if($list_text_temp[$l]=="Discontinued")
{
if($releaving_date=='' || $releaving_date=='0000-00-00')
$student_data_content.="<td  nowrap valign='top'>&nbsp;</td>";
else
$student_data_content.="<td  nowrap valign='top'>".date('d-m-Y',strtotime($releaving_date))."&nbsp;</td>";
}
else if($list_text_temp[$l]=="Reason")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($releaving_info)."&nbsp;</td>";
else if($list_text_temp[$l]=="Reg. No.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($reg_no)."&nbsp;</td>";
else if($list_text_temp[$l]=="Reg. Date")
{
if($reg_date=='' || $reg_date=='0000-00-00')
$student_data_content.="<td  nowrap valign='top'>&nbsp;</td>";
else
$student_data_content.="<td  nowrap valign='top'>".date('d-m-Y',strtotime($reg_date))."&nbsp;</td>";
}
else if($list_text_temp[$l]=="State RIT Council")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($RIT_council)."&nbsp;</td>";
else if($list_text_temp[$l]=="Address Proof")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($address_proof)."&nbsp;</td>";
else if($list_text_temp[$l]=="Address Proof ID")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($address_proof_id)."&nbsp;</td>";
else if($list_text_temp[$l]=="Identity Proof")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($identity_proof)."&nbsp;</td>";
else if($list_text_temp[$l]=="Identity Proof ID")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($identity_proof_id)."&nbsp;</td>";
else if($list_text_temp[$l]=="Aadhar No")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($aadhar_no)."&nbsp;</td>";
else if($list_text_temp[$l]=="Passport No")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($passport_no)."&nbsp;</td>";
else if($list_text_temp[$l]=="Driving License")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($driving_lic)."&nbsp;</td>";
else if($list_text_temp[$l]=="Voter-ID No")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($voter_id)."&nbsp;</td>";
else if($list_text_temp[$l]=="Electricity Service No.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($eb_proof)."&nbsp;</td>";
else if($list_text_temp[$l]=="PAN No.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($pan_no)."&nbsp;</td>";
else if($list_text_temp[$l]=="Quarters/Rental Agreement")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($rental_agree)."&nbsp;</td>";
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
$row_list_str.=$diff_total;

         
          
        $ecounter++;
        }
        } 
    
    $years_s1 = floor($diff_total / (365*60*60*24));
$months_s1 = floor(($diff_total - $years_s1 * 365*60*60*24) / (30*60*60*24));
$days_s1 = floor(($diff_total - $years_s1 * 365*60*60*24 - $months_s1*30*60*60*24)/ (60*60*24)); 

    if($row_list_str)
    $row_list_str=substr($row_list_str,0,-2);
    
    if($years_s1==0)
    $student_data_content.="<td    valign='top'> </td>";
    else
    $student_data_content.="<td    valign='top'>".$years_s1." years ".$months_s1." months ".$days_s1." days</td>";
    
}
else if($list_text_temp[$l]=="RIT Experience")
{
   $sql_group="SELECT from_date, to_date FROM staff_designation_tb  WHERE del=1 AND staff_id='$st_id'  ORDER BY id ASC";
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        $row_list_str='';
        if(mysqli_num_rows($result_group)>=0)
        {
        $ecounter=0;
        $diff_total_sum=0;
        $diff_totals=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $h_from_date=$row_group[0];
        $h_to_date=$row_group[1];
        


    	$h_from_date=date('d-m-Y',strtotime($h_from_date));
    	$h_from_date_diff=date('Y-m-d',strtotime($h_from_date));
        if($h_to_date>2){
    	$h_to_date_str=($h_to_date=date('d-m-Y',strtotime($h_to_date)));
    	$h_to_date_diff=date('Y-m-d',strtotime($h_to_date));}
    	else
    	{
    	$h_to_date_diff=date("Y-m-d");}

$diff = abs(strtotime($h_to_date_diff) - strtotime($h_from_date_diff));

$years = floor($diff / (365*60*60*24));
$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
$days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
$diff_totals+= $diff;
$row_list_str.=$diff_totals;

    
          $ecounter++;
        }
        }
        
    
    $years_s2 = floor($diff_totals / (365*60*60*24));
$months_s2 = floor(($diff_totals - $years_s2 * 365*60*60*24) / (30*60*60*24));
$days_s2 = floor(($diff_totals - $years_s2 * 365*60*60*24 - $months_s2*30*60*60*24)/ (60*60*24)); 

    if($row_list_str)
    $row_list_str=substr($row_list_str,0,-2);

    $student_data_content.="<td    valign='top'>".$years_s2." years ".$months_s2." months ".$days_s2." days</td>";
}
else if($list_text_temp[$l]=="Total Experience")
{
       $sql_group="SELECT institution_type, institution, from_date, to_date, location FROM staff_experience_tb  WHERE del=1 AND staff_id='$st_id'  ORDER BY id ASC";
$row_list_str='';
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>=0)
        {
        $ecounter=0;
        $diff_total=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $g_department=$row_group[0];
        $g_winstitution=$row_group[1];
        $g_from_date=$row_group[2];
        $g_to_date=$row_group[3];
        $g_location=$row_group[4];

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


        $ecounter++;
        }
        }

     $sql_group="SELECT from_date, to_date FROM staff_designation_tb  WHERE del=1 AND staff_id='$st_id'  ORDER BY id ASC";
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>=0)
        {
        $ecounter=0;
        $diff_total_sum=0;
        $diff_totals=0;
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $h_from_date=$row_group[0];
        $h_to_date=$row_group[1];

    	$h_from_date=date('d-m-Y',strtotime($h_from_date));
    	$h_from_date_diff=date('Y-m-d',strtotime($h_from_date));
        if($h_to_date>2){
    	$h_to_date_str=($h_to_date=date('d-m-Y',strtotime($h_to_date)));
    	$h_to_date_diff=date('Y-m-d',strtotime($h_to_date));}
    	else
    	{
        $h_to_date_diff=date("Y-m-d");}

$diff = abs(strtotime($h_to_date_diff) - strtotime($h_from_date_diff));

$years = floor($diff / (365*60*60*24));
$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
$days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
$diff_totals+= $diff;
$row_list_str=$diff_totals;
     
        $ecounter++;
        }
        }
  
$diff_total_sum+= $diff_total+$diff_totals;
$years_s = floor($diff_total_sum / (365*60*60*24));
$months_s = floor(($diff_total_sum - $years_s * 365*60*60*24) / (30*60*60*24));
$days_s = floor(($diff_total_sum - $years_s * 365*60*60*24 - $months_s*30*60*60*24)/ (60*60*24)); 
        

    if($row_list_str)
    $row_list_str=substr($row_list_str,0,-2);

    $student_data_content.="<td    valign='top'>".$years_s." years ".$months_s." months ".$days_s." days</td>";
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
$student_data_content.="<td  nowrap valign='top'>".stripslashes($address_ref)."</td>";
}
else if($list_text_temp[$l]=="Door No.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($door_no)."&nbsp;</td>";
else if($list_text_temp[$l]=="Street")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($street)."&nbsp;</td>";
else if($list_text_temp[$l]=="Post")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($post)."&nbsp;</td>";
else if($list_text_temp[$l]=="Taluk")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($taluk)."&nbsp;</td>";
else if($list_text_temp[$l]=="District")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($district)."&nbsp;</td>";
else if($list_text_temp[$l]=="State")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($state)."&nbsp;</td>";
else if($list_text_temp[$l]=="Pincode")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($pincode)."&nbsp;</td>";
else if($list_text_temp[$l]=="Full_Address")
{
$c_address_ref='';

if($c_door_no)
$c_address_ref=$c_door_no.' ';
if($c_street)
$c_address_ref.=$c_street;
if($c_post)
$c_address_ref.=', '.$c_post;
if($c_taluk)
$c_address_ref.=', '.$c_taluk;
if($c_district)
$c_address_ref.=', '.$c_district;
if($c_state)
$c_address_ref.=', '.$c_state;
if($c_pincode)
$c_address_ref.=' - '.$c_pincode;
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_address_ref)."</td>";
}
else if($list_text_temp[$l]=="Door_No.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_door_no)."&nbsp;</td>";
else if($list_text_temp[$l]=="Street.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_street)."&nbsp;</td>";
else if($list_text_temp[$l]=="Post.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_post)."&nbsp;</td>";
else if($list_text_temp[$l]=="Taluk.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_taluk)."&nbsp;</td>";
else if($list_text_temp[$l]=="District.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_district)."&nbsp;</td>";
else if($list_text_temp[$l]=="State.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_state)."&nbsp;</td>";
else if($list_text_temp[$l]=="Pincode.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_pincode)."&nbsp;</td>";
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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

}
else if($list_text_temp[$l]=="UG Reg")
{
    
    $temp_dropdown_ugdetails=array();  
 $sql_section='SELECT * FROM  edu_setup_tb WHERE  del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_name=stripslashes($category_name);
$category_sname=stripslashes($category_sname);
$temp_dropdown_ugdetails[$c_id]=htmlentities($category_name,ENT_QUOTES);
}   
     

    
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=5 ORDER BY  FIELD(course_name, '5'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_regi_no=$rows_edu['regi_no'];
$e_reg_council=$rows_edu['reg_council'];
$e_reg_council_name=$temp_dropdown_ugdetails[$e_reg_council];
$edu_cname=$e_regi_no.($e_reg_council_name?' / '.$e_reg_council_name:'');
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

}
else if($list_text_temp[$l]=="PG Reg")
{
  $temp_dropdown_pgdetails=array();  
 $sql_section='SELECT * FROM  edu_setup_tb WHERE  del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_name=stripslashes($category_name);
$category_sname=stripslashes($category_sname);
$temp_dropdown_pgdetails[$c_id]=htmlentities($category_name,ENT_QUOTES);
}   
    
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=6 ORDER BY  FIELD(course_name, '6'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$e_regi_no=$rows_edu['regi_no'];
$e_reg_council=$rows_edu['reg_council'];
$e_preg_council_name=$temp_dropdown_pgdetails[$e_reg_council];
$edu_cname=$e_regi_no.($e_preg_council_name?' / '.$e_preg_council_name:'');
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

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
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

}


else if($list_text_temp[$l]=="UG University")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=5 ORDER BY  FIELD(course_name, '5'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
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
$student_data_content.="<td  nowrap valign='top'>".$university_name."&nbsp;</td>";

}

else if($list_text_temp[$l]=="PG University")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name=6 ORDER BY  FIELD(course_name, '6'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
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
$student_data_content.="<td  nowrap valign='top'>".$university_name."&nbsp;</td>";

}

else if($list_text_temp[$l]=="Educational Qualification")
{
$edu_details_str='';
$sql_edu="SELECT * FROM staff_education_tb WHERE del=1 AND staff_id='$st_id' AND  course_name in ('5', '6', '7', '4', '80', '3', '159') ORDER BY  FIELD(course_name, '5', '6', '7', '4', '80', '3', '159'), yop+0 ASC";
$result_edu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_edu);
while(($rows_edu=mysqli_fetch_array($result_edu))!=false)
{
$edu_degree_name=$rows_edu['degree_name'];
$edu_major_name=$rows_edu['major_name'];
$edu_cname=$temp_dropdown_details[$edu_degree_name].($temp_dropdown_details[$edu_major_name]?' - '.$temp_dropdown_details[$edu_major_name]:'');
$edu_details_str.=$edu_cname?$edu_cname.', ':'';
}
$student_data_content.="<td  nowrap valign='top'>".substr($edu_details_str,0,-2)."&nbsp;</td>";

}
else if($list_text_temp[$l]=="A/c No.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($b_ac_no)." &nbsp;</td>";
else if($list_text_temp[$l]=="A/c Name")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($b_ac_name)." &nbsp;</td>";
else if($list_text_temp[$l]=="Bank Name")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($temp_dropdown_details[$b_name])." &nbsp;</td>";
else if($list_text_temp[$l]=="Branch")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($b_branch)." &nbsp;</td>";
else if($list_text_temp[$l]=="IFSC Code")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($b_ifsc)." &nbsp;</td>";
else if($list_text_temp[$l]=="PAN No.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($pan_no)." &nbsp;</td>";
else if($list_text_temp[$l]=="PF Acc.No.")   // label as offered by staff_profile_export.php (was "PF Acc.No.." and never matched)
$student_data_content.="<td  nowrap valign='top'>".stripslashes($pfa_no)." &nbsp;</td>";
else if($list_text_temp[$l]=="ESI No.")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($c_esi_no)." &nbsp;</td>";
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
$student_data_content.="<td  valign='top'  >".$row_list_str." &nbsp;</td>";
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
$student_data_content.="<td  valign='top' >".$row_list_str." &nbsp;</td>";
}
else if($list_text_temp[$l]=="Subject Handling")
{
$sql_handle="SELECT DISTINCT(subject_name),class_course,section_semester FROM  staff_class_handling_tb where staff_id='$staff_id' AND academic_year='$academic_year_ref' AND del=1 ORDER BY subject_name, FIELD(class_course, $order_by_list )";
$result_handle=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_handle);
$subject_handling_array=array();
$subject_handling_str='';
if(mysqli_num_rows($result_handle)>0)
{
while(($rows_handle=mysqli_fetch_array($result_handle))!=false)
{
$subject_name=$rows_handle['subject_name'];
$class_course=$rows_handle['class_course'];
$section_semester=$rows_handle['section_semester'];
$senc=urlparseString($subject_name);
$subject_handling_array['name'][$senc]=stripslashes($subject_name);
$subject_handling_array['class'][$senc].=stripslashes(str_replace(' STD','',$class_course)).'-'.stripslashes($section_semester).', ';
}
foreach($subject_handling_array['name'] as $subid => $subname)
{
$subject_handling_str.='<tr><td class="dashboard_content border_left border_right padding_left10 padding_right10" valign="top"  style="font-size:11px; width:80px;">'.$subname.'</td><td class="dashboard_content border_right"  valign="top" style="font-size:11px; width:120px;">'.substr($subject_handling_array['class'][$subid],0,-2).'</td></tr>';
}
if($subject_handling_str)
$subject_handling_str="<table cellpadding='0' cellspacing='0' class='border_top' style=' width:200px;'>$subject_handling_str</table>";
}

$student_data_content.="<td class='".$border_left_class." border_right border_bottom' valign='top' >".($subject_handling_str)."&nbsp;</td>";
}


else if($list_text_temp[$l]=="Payroll Type")
$student_data_content.="<td  nowrap valign='top'>".stripslashes($temp_attendance_details[$att_category])."&nbsp;</td>";

else if(cis_spx_is_field($list_text_temp[$l]))
$student_data_content.="<td  nowrap valign='top'>".cis_spx_html(cis_spx_value($spx_map,$st_id,trim($list_text_temp[$l])))."&nbsp;</td>";


else if(trim($list_text_temp[$l])!="")
$student_data_content.="<td  nowrap valign='top'>&nbsp;</td>";
}
$counter++;
$student_data_content.="</tr>";
}

$field_name_list_label=$field_name_list_label.$student_data_content.'</table>';
}
}

function exp_calculator($months)
{
$tyears=floor($months/12);
$tmonth=$months%12;
$exp_str='';
if($tyears==1)
$exp_str=$tyears.' year ';
else if($tyears>1)
$exp_str=$tyears.' years ';
if($tmonth==1)
$exp_str.=$tmonth.' month ';
else if($tmonth>1)
$exp_str.=$tmonth.' months ';
return $exp_str;
}
function urlparseString($str)
{
$output="";
$m_menu_name_link=strtolower(trim($str));
$m_menu_name_link=preg_replace('/\s/', '_', $m_menu_name_link);
$m_menu_name_link=mb_convert_encoding($m_menu_name_link, 'HTML-ENTITIES', 'UTF-8');
$h_link= preg_replace('/[^A-Z\_a-z\_0-9]/', '', $m_menu_name_link);
$output=str_replace('__','_',$h_link);
if(strlen($output)>100)
$output=substr($output,0,100);
return $output;
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>Staff Report</title>
<link href="css/bootstrap.min.css" rel="stylesheet"><link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" /><link href="assets/simple-line-icons/css/simple-line-icons.css" rel="stylesheet" /><link href="css/style.css" rel="stylesheet"><link href="css/print_style.css?v=1" rel="stylesheet">
<style>
@media print {
thead { display: table-header-group;}
tfoot { display: table-footer-group; }
body {counter-reset:section;}
#print_page_no {	font-family: Arial, Helvetica, sans-serif;	font-size: 14px;	color: #333333;	margin: 0px;	padding: 0px;}
#print_page_no:after{counter-increment:section;content: "Page: " counter(section);}
}
.table-bordered{ border: none;}
</style>
</head>
<body onload="window.print()" style="padding-left:50px;">
<div style="width:850px; margin:20px 10px 20px 30px;">
<?PHP
  $temp_dropdown_cdetails=array();
$sql_section='SELECT * FROM  edu_setup_tb WHERE  del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$category_name=stripslashes($category_name);
$category_sname=stripslashes($category_sname);
$temp_dropdown_cdetails[$c_id]=htmlentities($category_name,ENT_QUOTES);
}  
  ?>   
    
    
    
    
    
    
    
<?PHP if($header==1)
{
$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$banner_image=$row_c_academic['banner_image'];
if($banner_image)
{
$i_logo_link="<img src='img/global_images/$banner_image'  width='500' height='100'  />";
}







	?>
	
<table class="header_table" height="96" border="0" cellpadding="0" cellspacing="0" width="100%" >
    <tbody><tr>
      <td height="95" align="center" valign="middle" width="70%">
	  <?PHP echo $i_logo_link ?>
        </td>
      <td nowrap="" valign="top" width="30%"><div class="promote_card">
         Staff Report <?PHP if($academic_year_label ){ echo "<br>".$academic_year_label; } ?>
		  <br>
		 <span class="note_content"> <?PHP echo cis_spx_html($academic_course_name_label) /* request value course_name: shown as text */ ?></span>
      </div></td>
    </tr>
  </tbody></table>
   <p class="label"> <?PHP echo cis_spx_html(stripslashes($report_title)) /* request value: shown as text */ ?></p>
  <?PHP
   }
   
   else
   {
  ?>

  <table  border="0" cellpadding="3" cellspacing="0" width="50%" >
    <tbody>
<?PHP if($academic_course_name_label!='')
{?>

<tr>
      <td width="14%" align="right" class="padding_right15">
	   <p class="note_content" style="font-size:14px;"> Category </p>
        </td>
		 <td width="86%" class="border_bottom">
	   <p class="note_content" style="font-size:18px;"> <strong><?PHP echo ($academic_course_name_label=='All Category'?'All Category':$temp_dropdown_cdetails[$academic_course_name_label]) ?> </strong></p>
        </td>
	  </tr>

<?PHP } ?>
<?PHP if(stripslashes($report_title)!='')
{?>

<tr>
      <td width="14%" align="right" class="padding_right15">
	   <p class="note_content" style="font-size:14px;"> Title </p>
        </td>
		 <td width="86%" class="border_bottom">
	   <p class="note_content padding_left15" style="font-size:16px;"><strong><?PHP echo cis_spx_html(stripslashes($report_title)) /* request value: shown as text */ ?></strong></p>
        </td>
	  </tr>

<?PHP } ?>


  </tbody></table>

<?PHP }
 echo $field_name_list_label; ?>
</div>
</body>
</html>
