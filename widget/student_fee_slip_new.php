<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
$application_format_array=array();

$final_fee_name_details=array(); 
$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$fee_scholar_array=array();
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$category_name=$rows['fee_name'];
$is_scholar=$rows['is_scholar']; 
if($is_scholar==1){  $fee_scholar_array[]=$id; } 
$final_fee_name_details[$id]=stripslashes($category_name); 
}

$default_bank='';
$fee_bank_details=array();
$sql="SELECT * from fee_bank_master WHERE del=1  ORDER BY bank_id ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$bank_id=$rows['bank_id'];
$bank_name=$rows['bank_name']; 
$bank_ptxt=$rows['bank_ptext']; 
$cbi_acc_no=$rows['cbi_acc_no']; 
$axis_acc_no=$rows['axis_acc_no']; 
$sbi_acc_no=$rows['sbi_acc_no']; 
$fee_bank_details[$id]['name']=stripslashes($bank_name); 
$fee_bank_details[$id]['ptxt']=stripslashes($bank_ptxt); 
$fee_bank_details[$id]['acc_no']['cbi']=stripslashes($cbi_acc_no); 
$fee_bank_details[$id]['acc_no']['axis']=stripslashes($axis_acc_no);
$fee_bank_details[$id]['acc_no']['sbi']=stripslashes($sbi_acc_no);
if($default_bank=='')$default_bank=$id;
}


if($_SERVER['REQUEST_METHOD']=='POST')
{
	$application_format_array=array();

	 

	$flag_value=$_POST['flag_value'];
if(($_POST['Submit']=='Submit' || $_POST['Submit']=='Submit_Print'))
{
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{

$_SESSION['check_form_submit']=$form_reset;

$paid_date=$_POST['paid_date'];
$pay_bank=$_POST['pay_bank'];
$a_no=$_POST['a_no'];
$course_id=$_POST['course_id'];
$fee_counter=$_POST['fee_counter'];
$admission_year=$_POST['admission_year'];
$paid_date=date('Y-m-d',strtotime($paid_date));

$fee_paid=$_POST['fee_paid'];
$fee_id=$_POST['fee_id'];
$fee_class_year=$_POST['fee_class_year'];
$fee_academic_year=$_POST['fee_academic_year'];
$fee_academic_batch=$_POST['fee_academic_batch'];
$fee_type=$_POST['fee_type'];
$payment_no=$_POST['payment_no'];
$fee_name=$_POST['fee_name'];
$tfee_amount=$_POST['tfee_amount'];
$balance_amount=$_POST['balance_amount'];
$fee_amount=$_POST['fee_amount'];
$fee_fine=$_POST['fee_fine'];
$fee_bank=$_POST['fee_bank'];

 
  


$fee_type_details=array();
$fee_id_array_details=array();
$fee_paid_details=array();
$final_fee_slip=array();
$fee_paid_details_str='';
$final_fee_amount=array();
for($x=0;$x<sizeof($fee_amount);$x++)
{
if($fee_paid[$x]==1 && $fee_type[$x] && $fee_id[$x])
{
$fine_amt='fine_amount_'.$fee_type[$x];
$tot_amt='total_fee_amount_'.$fee_type[$x];
$final_tot_amt='total_amount_'.$fee_type[$x];
$dis_amt='discount_amount_'.$fee_type[$x];
$dis_details='discount_details_'.$fee_type[$x];

$fine_amt=$_POST[$fine_amt];
$tot_amt=$_POST[$tot_amt];
$final_tot_amt=$_POST[$final_tot_amt];
$dis_amt=$_POST[$dis_amt];
$dis_details=$_POST[$dis_details];

$ftype=$fee_type[$x];
$fee_type_details[$ftype]='Yes';
$fee_id_array_details[$ftype][]=$fee_id[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['cyear']=$fee_class_year[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['acyear']=$fee_academic_year[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['acbatch']=$fee_academic_batch[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['payment']=$payment_no[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['name']=$fee_name[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['fee']=$tfee_amount[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['balance']=$balance_amount[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['paid']=$fee_amount[$x];
$fee_paid_details[$ftype][$fee_id[$x]]['fee_fine']=$fee_fine[$x];

$fee_paid_details[$ftype][$fee_id[$x]]['total']=$tot_amt;
$fee_paid_details[$ftype][$fee_id[$x]]['fine']=$fine_amt;
$fee_paid_details[$ftype][$fee_id[$x]]['ftotal']=$final_tot_amt;

$fee_paid_details[$ftype][$fee_id[$x]]['dis']=$dis_amt;
$fee_paid_details[$ftype][$fee_id[$x]]['dis_det']=$dis_details;

  
$fs_fname=$fee_name[$x];
$fs_bname=$fee_bank[$x];
$fs_paid=$fee_amount[$x];
$fs_fine=$fine_amt;
$fs_dis=$dis_amt;
$fs_disdet=$dis_details;

$final_fee_slip[$fs_bname][$fs_fname]+=$fs_paid;
if($fs_fine>0)
{
$final_fee_slip[$fs_bname]['fine']=$fs_fine;  
}
if($fs_dis>0)
{
$final_fee_slip[$fs_bname]['dis']['amt']=$fs_dis; 
$final_fee_slip[$fs_bname]['dis']['msg']=$fs_disdet;  
}

}
}
if(sizeof($final_fee_slip)>0)
{ 

$fee_paid_details_str=json_encode($fee_paid_details); 
$fee_paid_details_str=addslashes($fee_paid_details_str);
		
 ////////////Update Log///////////////
$log_object=array($url_ref,'Receipt Generate','Successful',$ref_receipt_no,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object); 
}







}

}



$admission_no=$_POST['admission_no'];
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}





$admission_no=$_POST['admission_no'];
if($admission_no)
{
	
$paid_date_ref=$_REQUEST['paid_date'];
if($paid_date_ref)
$paid_date_ref=strtotime($paid_date_ref);
else
$paid_date_ref=strtotime(date('Y-m-d'));

$sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$admission_no' ORDER BY created_dt DESC";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$report='';
if(mysqli_num_rows($result_search)>0)
{
$course_id=$row_search['course_id'];
$st_id=$row_search['id'];
$register_no=$row_search['register_no'];
$student_name=$row_search['student_name'];
$student_initial=$row_search['student_initial'];
$admission_date=$row_search['admission_date'];
$admission_year=$row_search['academic_year'];
$admission_source=$row_search['admission_source'];
$scholar_ship=$row_search['scholar_ship'];
$stu_tf_amount=$row_search['tf_amount'];
$caste_scholar_ship=($row_search['first_graduate']==1?'firstgraduate':$row_search['caste_scholar_ship']);
//$caste_scholar_ship=($row_search['acmec_trust']==1?'acmec_tst':$row_search['caste_scholar_ship']);
$acmec_scholarship=$row_search['acmec_scholarship'];
$stu_acmec_amount=$row_search['acmec_amount'];
$generated_date=date('Y-m-d',$paid_date_ref);
$room_query="SELECT A.room_id, C.block_id, A.room_type FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$st_id'  AND (B.to_month>='$generated_date' OR B.to_month='0000-00-00')";
$room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
$room_rows = mysqli_fetch_array($room_result);
$room_id = $room_rows[0];
$block_id = $room_rows[1];
$r_type = $room_rows[2];
//echo "^^^^".$r_type;
$student_name=trim(stripslashes($student_name).' '.stripslashes($student_initial));
$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$ref_course_name=$row_section['course_name'];
$full_part_time=$row_section['full_part_time'];
$degree_name=$row_section['degree_name'];
$department_name=$row_section['department_name'];
$course_duration=$row_section['course_duration'];
$ac_year=$academic_year_array[$ref_course_name]['regular'];

///Temp 2023-2024/////////////////
$ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
if($ref_course_name=='U.G' && $admission_year!='2024-2025' && $admission_year!='2023-2024'){
    
$ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$ref_course_name]['additional']."' AND academic_batch='additional'))";  
} 
elseif($ref_course_name=='U.G' && $admission_year=='2024-2025'){
     
$ac_year_string=" AND ((academic_year='2024-2025' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$ref_course_name]['additional']."' AND academic_batch='additional'))";  
}
elseif($ref_course_name=='U.G' && $admission_year=='2023-2024' ){
     
$ac_year_string=" AND ((academic_year='2024-2025' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$ref_course_name]['additional']."' AND academic_batch='additional'))";  
}


///////////////Temp 2023-2024 Ends///////////
$sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$st_id' $ac_year_string AND course_id='$course_id' ORDER BY academic_year DESC, academic_batch DESC"); 
$row_ac=mysqli_fetch_array($sql_ac); 
$academic_year_ref=$row_ac['academic_year'];
$sql_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM student_academic_tb WHERE  del=1 AND s_id="'.$st_id.'" AND course_id="'.$course_id.'" ORDER BY academic_year ASC, academic_batch ASC');
$academic_search_string='';
$academic_search_string1='';
$class_array_string=array();
$sc_fee_amount=array();
while(($row_academic=mysqli_fetch_array($sql_academic))!=false)
{
	$stu_academic_year=$row_academic['academic_year'];
	$stu_class=$row_academic['current_year'];
	$stu_ac_type=strtolower($row_academic['academic_type']);
	$stu_ac_batch=strtolower($row_academic['academic_batch']);
	
	
    $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_scholarship WHERE del=1 AND course_id='$course_id' AND academic_year='$stu_academic_year' AND academic_batch='$stu_ac_batch' AND current_year='$stu_class' AND s_id='$st_id' ")); 
 	$sc_fee_amount[$stu_academic_year][$stu_class][$stu_ac_batch]['amt']+=$sql_tsub[0];
 	$sc_fee_amount[$stu_academic_year][$stu_class][$stu_ac_batch]['amt1']+=$sql_tsub[0];
	
    $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_dme WHERE del=1 AND course_id='$course_id' AND academic_year='$stu_academic_year' AND academic_batch='$stu_ac_batch' AND current_year='$stu_class' AND s_id='$st_id' ")); 
    if($sql_tsub[0]==0 && $stu_tf_amount>0 && $stu_class==1 && $stu_ac_batch=='regular' && strtolower($stu_ac_type)=='regular') 
    $sc_fee_amount[$admission_year][1]['regular']['amt']+=$stu_tf_amount;    
    else
 	$sc_fee_amount[$stu_academic_year][$stu_class][$stu_ac_batch]['amt']+=$sql_tsub[0];

    $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_acmec WHERE del=1 AND course_id='$course_id' AND academic_year='$stu_academic_year' AND academic_batch='$stu_ac_batch' AND current_year='$stu_class' AND s_id='$st_id' ")); 
    if($sql_tsub[0]==0 && $stu_acmec_amount>0 && $stu_class==1 && $stu_ac_batch=='regular' && strtolower($stu_ac_type)=='regular') 
    $sc_fee_amount[$admission_year][1]['regular']['amt']+=$stu_acmec_amount;    
    else
 	$sc_fee_amount[$stu_academic_year][$stu_class][$stu_ac_batch]['amt']+=$sql_tsub[0]; 	
 	
	if(substr($academic_year_ref,0,4)>=substr($stu_academic_year,0,4))
	{
	/* if(sizeof($class_array_string[$stu_class])==0){
	$class_array_string[$stu_class][$stu_academic_year]='Regular'; 
	$academic_search_string1.=" (A.admission_year='$admission_year' AND A.class_year='$stu_class' AND ( A.academic_type='Regular' OR  A.academic_type LIKE 'Regular,%' OR  A.academic_type LIKE '%,Regular' OR A.academic_type LIKE '%,Regular,%' )) OR";
	}
	else
	{ */
	$class_array_string[$stu_class][$stu_ac_batch][$stu_academic_year]=$stu_ac_type;
	$academic_search_string1.=" (A.admission_year='$admission_year' AND A.class_year='$stu_class' AND ( A.academic_type='".$stu_ac_type."' OR  A.academic_type LIKE '".$stu_ac_type.",%' OR  A.academic_type LIKE '%,".$stu_ac_type."' OR A.academic_type LIKE '%,".$stu_ac_type.",%' )) OR";

	//} 
	}
} 
if($academic_search_string1)
{ 
$academic_search_string1=" AND (".substr($academic_search_string1,0,-2).") ";
$academic_search_string.=" AND (fee_for='$admission_source' OR fee_for='') ";
$academic_search_string1.=" AND (A.fee_for='$admission_source' OR A.fee_for='') ";
if($scholar_ship==1 && $caste_scholar_ship)
{
	$academic_search_string.=" AND (fee_caste='' OR 
	(fee_include!='except' AND ( fee_caste='".$caste_scholar_ship."' OR  fee_caste LIKE '".$caste_scholar_ship.",%' OR  fee_caste LIKE '%,".$caste_scholar_ship."' OR fee_caste LIKE '%,".$caste_scholar_ship.",%' ) )  OR 
	(fee_include='except' AND  fee_caste!='".$caste_scholar_ship."' AND  fee_caste NOT LIKE '".$caste_scholar_ship.",%' AND  fee_caste NOT LIKE '%,".$caste_scholar_ship."' AND fee_caste NOT LIKE '%,".$caste_scholar_ship.",%'   ) 
	)";

	$academic_search_string1.=" AND (A.fee_caste='' OR 
	(A.fee_include!='except' AND ( A.fee_caste='".$caste_scholar_ship."' OR  A.fee_caste LIKE '".$caste_scholar_ship.",%' OR  A.fee_caste LIKE '%,".$caste_scholar_ship."' OR A.fee_caste LIKE '%,".$caste_scholar_ship.",%' ) )  OR 
	(A.fee_include='except' AND  A.fee_caste!='".$caste_scholar_ship."' AND  A.fee_caste NOT LIKE '".$caste_scholar_ship.",%' AND  A.fee_caste NOT LIKE '%,".$caste_scholar_ship."' AND A.fee_caste NOT LIKE '%,".$caste_scholar_ship.",%'   ) 
	)";
}
else
{
	$academic_search_string.=" AND (fee_caste='' OR (fee_include='except' AND fee_caste!='' ) )";
	$academic_search_string1.=" AND (A.fee_caste='' OR (A.fee_include='except' AND A.fee_caste!='' ) )";
} 


$fee_counter=0;

$ref_fee_header_details='';
$ref_fee_details='
<input type="hidden" name="a_no" id="a_no" value="'.$register_no.'" />
<input type="hidden" name="course_id" id="course_id" value="'.$course_id.'" />
<input type="hidden" name="admission_year" id="course_id" value="'.$admission_year.'" d/>';

$sql_t="SELECT DISTINCT(A.fee_type), B.fee_id, B.fee_type from fee_name_master AS A INNER JOIN fee_type_master AS B ON A.fee_type=B.id WHERE A.del=1 AND A.course_id='$course_id' $academic_search_string1  ORDER BY  B.fee_order ASC,  A.fee_order ASC";
//echo $sql_t;
$result_t=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_t);
while(($rows_t=mysqli_fetch_array($result_t))!=false)
{
$ref_fee_type=$rows_t[0];
$rfee_id=$rows_t[1];
$rfee_type=$rows_t[2];
$fee_type_str=stripslashes($rfee_type);
$form_data='';

$previous_class_year=''; 
$row_conter=0;
 
foreach($class_array_string as $stu_class => $stu_acbatch_details)
{   
foreach($stu_acbatch_details as $stu_batch => $stu_actype_details)
{  
foreach($stu_actype_details as $stu_academic_year  => $stu_ac_type)
{
     
$ref_total_fee_fine=0;  
$ref_total_fine_details=array(); 
$sql_fine=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * from fee_fine_master WHERE del=1 AND course_name='$ref_course_name'  AND academic_year='$stu_academic_year' AND academic_batch='$stu_batch' AND academic_type ='$stu_ac_type' AND class_year='$stu_class' AND fee_type='$ref_fee_type' "));
$fee_due_date=$sql_fine['fee_due_date'];
$fee_fine_amount=$sql_fine['fee_fine_amount'];
$fee_fine_type=$sql_fine['fee_fine_type']; 
if($fee_due_date  && $fee_due_date!='0000-00-00' && $fee_fine_amount && $paid_date_ref>strtotime($fee_due_date))
{
$ref_total_fine_details['type']=$fee_fine_type;
$ref_total_fee_fine=$fee_fine_amount; 
if($fee_fine_type!='one_time')  
{ 
$start = strtotime($fee_due_date);
$end = $paid_date_ref; 
$ref_total_fine_details['start']=$start;
$ref_total_fine_details['end']=$end;  
}
}	   
if($r_type=='55'){
$room_fee_string=" AND (fee_name NOT IN ('8','24','25'))"; }
else if($r_type=='56'){
$room_fee_string=" AND (fee_name NOT IN ('23','24','25'))"; }
else if($r_type=='57'){
$room_fee_string=" AND (fee_name NOT IN ('8','24','23'))"; }
else if($r_type=='58'){
$room_fee_string=" AND (fee_name NOT IN ('8','23','25'))"; }
//echo "^^".$room_fee_string;
$final_fee_data=''; 
$academic_filter_str=" AND (admission_year='$admission_year' AND class_year='$stu_class' AND (academic_type='".$stu_ac_type."' OR  academic_type LIKE '".$stu_ac_type.",%' OR  academic_type LIKE '%,".$stu_ac_type."' OR academic_type LIKE '%,".$stu_ac_type.",%' ))";	
$sql="SELECT * from fee_name_master WHERE del=1  AND course_id='$course_id' AND fee_type='$ref_fee_type' $academic_search_string $academic_filter_str $room_fee_string ORDER BY class_year ASC, fee_order ASC";
//echo $sql;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$fee_id=$rows['id'];
$fee_name=$rows['fee_name'];
$fee_amount=trim($rows['fee_amount']);
$fee_for=$rows['fee_for'];
$f_class_year=$rows['class_year'];
$fee_bank=$rows['fee_bank'];
$fee_due_date=$rows['fee_due_date'];
$fee_fine_amount=$rows['fee_fine_amount'];
$fee_fine_type=$rows['fee_fine_type'];
$fee_fee_scholarship=$rows['fee_scholarship'];
$fee_amount1=$fee_amount;
if(in_array($fee_name,$fee_scholar_array)==true )
{
if($sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt1']=='' && $fee_fee_scholarship>0)
$sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt']+=$fee_fee_scholarship;
if($sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt']>0){  
$schAmt=$sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt'] ; 
if($fee_amount>=$schAmt){
    $sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt']=0;   
    $fee_amount= ($fee_amount - $schAmt); 
}
else{
    $fee_amount=0;
    $sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt']-=$fee_amount;
} 
if($fee_amount<0)$fee_amount=0;
}
}


if(($room_id!='' && strstr(strtolower($final_fee_name_details[$fee_name]),'hostel')==true) || ($room_id=='' && strstr(strtolower($final_fee_name_details[$fee_name]),'hostel')==false) ||  strstr(strtolower($final_fee_name_details[$fee_name]),'hostel')==false )
{
    
$total_fee_fine=$ref_total_fee_fine;
 
$fee_name=stripslashes($fee_name);

$row_conter++;
if($row_conter%2==0)
$row_color=" bgcolor='#F4F4F4' ";
else
$row_color=" bgcolor='#FFFFFF' ";

$sql_student_fee="SELECT * FROM student_fee  where  del =1 AND fee_id='$fee_id' AND academic_year='$stu_academic_year' AND academic_batch='$stu_batch' AND register_no='$register_no'  ORDER BY paid_date ASC";
$paid_amount=0;
$payment_no=0;
$result_student_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student_fee);
$last_paid_date='';
while(($row_student_fee=mysqli_fetch_array($result_student_fee))!=false)
{
$paid_date_1=$row_student_fee['paid_date'];
$paid_amt_1=$row_student_fee['fee_amount'];
$paid_amount+=$paid_amt_1; 
$last_paid_date=strtotime($paid_date_1);
$payment_no++;
}
if($total_fee_fine>0 && $ref_total_fine_details['type']!='one_time')
{ 
 $tmp_sdt=$ref_total_fine_details['start'];
 $tmp_edt=$ref_total_fine_details['end'];
 if($last_paid_date && $last_paid_date>$tmp_sdt)
  $tmp_sdt=$last_paid_date; 
  $total_fine_days = ceil(abs($tmp_edt - $tmp_sdt) / 86400);
   if($total_fine_days>0) 
    $total_fee_fine=$total_fee_fine*$total_fine_days; 
}
if($paid_amount<$fee_amount)
{

	
$total_amt=$fee_amount-$paid_amount;

	  $final_fee_data.=' <tr '.$row_color.' height="30" '.$hidden_row.'>
		 <td height="25" class="database_content">
		 <label for="fee_paid['.$fee_counter.']" class="label-fill"><input type="checkbox" name="fee_paid['.$fee_counter.']" id="fee_paid['.$fee_counter.']" value="1" onclick="call_fee_total('.$ref_fee_type.')" /></label>
		 <input type="hidden" name="fee_class_year['.$fee_counter.']" id="fee_class_year['.$fee_counter.']" value="'.$f_class_year.'" />
		 <input type="hidden" name="fee_academic_year['.$fee_counter.']" id="fee_academic_year['.$fee_counter.']" value="'.$stu_academic_year.'" />
		 <input type="hidden" name="fee_academic_batch['.$fee_counter.']" id="fee_academic_batch['.$fee_counter.']" value="'.$stu_batch.'" />
		 <input type="hidden" name="fee_id['.$fee_counter.']" id="fee_id['.$fee_counter.']" value="'.$fee_id.'" />
		 <input type="hidden" name="fee_type['.$fee_counter.']" id="fee_type['.$fee_counter.']" value="'.$ref_fee_type.'" />
		 <input type="hidden" name="payment_no['.$fee_counter.']" id="payment_no['.$fee_counter.']" value="'.(++$payment_no).'" />
		 <input type="hidden" name="fee_name['.$fee_counter.']" id="fee_name['.$fee_counter.']" value="'.$fee_name.'" />
		 <input type="hidden" name="fee_bank['.$fee_counter.']" id="fee_bank['.$fee_counter.']" value="'.$fee_bank.'" /> 
		 </td>
		 <td class="academic_fee_type"><label for="fee_paid['.$fee_counter.']" class="label-fill">'.$final_fee_name_details[$fee_name].'</label></td>
		 <td class="academic_fee_type"><label for="fee_paid['.$fee_counter.']" class="label-fill">'.$fee_amount1.($fee_amount!=$fee_amount1?'<small style="color:#ccc;"> (<del>'.($fee_amount1-$fee_amount).'</del>)</small>':'').'</label>
		 <input type="hidden" name="tfee_amount['.$fee_counter.']" id="tfee_amount['.$fee_counter.']" value="'.$fee_amount.'" /></td>
		  <td class="academic_fee_amount" align="right"><label for="fee_paid['.$fee_counter.']" class="label-fill">'.$total_amt.'</label>
		 <input type="hidden" name="balance_amount['.$fee_counter.']" id="balance_amount['.$fee_counter.']" value="'.$total_amt.'" />
		 <input type="hidden" name="fee_fine['.$fee_counter.']" id="fee_fine['.$fee_counter.']" value="'.$total_fee_fine.'" />
		 <td class="academic_fee_amount" align="right"> 
		 <input type="text" style="text-align:right; width:100px" class="form-control" name="fee_amount['.$fee_counter.']" id="fee_amount['.$fee_counter.']" value="'.$total_amt.'" onkeyup="validatephone(this); call_fee_total('.$ref_fee_type.');" size="15" /> 
		</td> </tr>';

	   $fee_counter++; 

}
else if($academic_year_ref==$stu_academic_year)
{
	 
$final_fee_data.=' <tr '.$row_color.' title="'.$paid_date_1.'" height="30" '.$hidden_row.'>
             <td class="database_content"><input type="checkbox"  value="1"  disabled="disabled" checked="checked" /></td>
             <td class="academic_fee_type" style="text-decoration:line-through; color:#009933;">'.$final_fee_name_details[$fee_name].' </td>
             <td class="academic_fee_amount"  align="right" style="text-decoration:line-through;">'.$fee_amount1.($fee_amount!=$fee_amount1?'<small style="color:#ccc;"> (<del>'.($fee_amount1-$fee_amount).'</del>)</small>':'').'</td>
			  <td class="academic_fee_amount"  align="right" style="text-decoration:line-through;">0</td>
             <td class="academic_fee_amount"  align="right" style="text-decoration:line-through;">-</td>
           </tr>'; 
}

}//if complete room

}

if($final_fee_data)
{ 
	$form_data.='<tr bgcolor="#F0D8D3"><td colspan="5" class="database_content" height="25"><strong>'.convertNYear($stu_class,$ref_course_name).' Year</strong> | '.$stu_academic_year.' | '.$stu_batch.' </td></tr>'.$final_fee_data; 
}
	
}
}
}

if($form_data)
{
$siz=strlen($rfee_id)+1;
$rowstm=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT ( substr(receipt_no,$siz)+1 ) FROM student_fee WHERE receipt_no LIKE '$rfee_id%' AND del=1 ORDER BY substr(receipt_no,$siz)+0 DESC LIMIT 0,1"));
$pad_len=strlen($rowstm[0])+0;
if($pad_len<3)
$pad_len=3;

$query_last= "SELECT CONCAT('$rfee_id',LPAD((substr(receipt_no,$siz)+1),$pad_len,'0'))  FROM student_fee WHERE receipt_no LIKE '$rfee_id%' AND del=1 ORDER BY substr(receipt_no,$siz)+0 DESC LIMIT 0,1";
$result_last = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_last);
$row_last = mysqli_fetch_array($result_last);
$ref_receipt_no =$row_last[0];
if($ref_receipt_no=='')
$ref_receipt_no=$rfee_id.'001'; 
$ss='';
if($ref_fee_header_details=='')
{
$ref_fee_header_details='<li class="active"><a data-toggle="tab" href="#fee-category-'.$ref_fee_type.'">'.$fee_type_str.'</a></li>';
$ss=' active';
}
else
$ref_fee_header_details.='<li><a data-toggle="tab" href="#fee-category-'.$ref_fee_type.'">'.$fee_type_str.'</a></li>';



$ref_fee_details.='
<div id="fee-category-'.$ref_fee_type.'" class="tab-pane'.$ss.'">
 <table width="100%" border="0" cellpadding="4" cellspacing="0"  >
		  <tr>
          <td valign="top" width="70%"  >
					<table width="100%" border="0" cellpadding="4" cellspacing="0" class="table table-bordered">
					<tr>
							<td height="30" width="5%" bgcolor="CCCCCC" nowrap >
							<input type="checkbox" name="s_fee_paid_all" id="s_fee_paid_all_'.$ref_fee_type.'" value="1" onclick="call_fee_paid_check_all('.$ref_fee_type.')" /> Paid </td>
							<td width="65%" bgcolor="CCCCCC"> Type </td>
							<td width="10%" bgcolor="CCCCCC"> Fee </td>
							<td width="10%" bgcolor="CCCCCC"> Balance </td>
							<td width="10%" bgcolor="CCCCCC"> Amount </td>
					</tr>
				'.$form_data.'
          </table>
					</td>
          <td width="30%" valign="top" id="fee-summary-conainer">
					<table width="100%" border="0" cellpadding="0" cellspacing="0" class="table table-bordered fee-summary">
					<tr>
							<td colspan="2" align="center" valign="middle" bgcolor="#666" style="padding:0px;" ><input type="text" name="total_amount_'.$ref_fee_type.'" id="total_amount_'.$ref_fee_type.'" class="form-control fee_total_amount"  autocomplete="off"   onkeyup="validateamount(this)"  readonly="true"/></td>
					</tr>
				
            <tr bgcolor="#EFEFEF">
              <td height="22" valign="middle" class="event_title">Fee: </td>
              <td valign="middle" class="academic_fee_amount" style="padding-left:10px;" ><input type="text" name="total_fee_amount_'.$ref_fee_type.'" id="total_fee_amount_'.$ref_fee_type.'" class="form-control" size="10" style="text-align:right;" autocomplete="off"  onkeyup="validateamount(this)" readonly="true"/></td>
            </tr>
            <tr>
              <td height="22" valign="middle" class="event_title">Fine: </td>
              <td valign="middle" class="academic_fee_amount" style="padding-left:10px;" ><input type="text" name="fine_amount_'.$ref_fee_type.'" id="fine_amount_'.$ref_fee_type.'" class="form-control" size="10" style="text-align:right;" autocomplete="off"  onkeyup="validateamount(this);  call_fee_total('.$ref_fee_type.');"  readonly="true"/></td>
            </tr>

			<tr bgcolor="#EFEFEF">
              <td height="22" valign="middle" class="event_title">Concession: </td>
              <td valign="middle" class="academic_fee_amount" style="padding-left:10px;" ><input name="discount_amount_'.$ref_fee_type.'" type="text" class="form-control" id="discount_amount_'.$ref_fee_type.'"   style="text-align:right;"  onkeyup="validateamount(this); call_fee_total('.$ref_fee_type.')" size="10" maxlength="7" autocomplete="off"/></td>
            </tr>
            <tr >
              <td colspan="2" valign="middle" nowrap="nowrap" ><span class="event_title" id="discount_flag_'.$ref_fee_type.'" style="display:none;" >Concession Details:</span>
<span id="discount_flag_1_'.$ref_fee_type.'" style="display:none;" ><textarea name="discount_details_'.$ref_fee_type.'" cols="30" rows="1" class="form-control" id="discount_details_'.$ref_fee_type.'" style="margin-left:0px;margin-right:0px;"></textarea></span></td>
            </tr>
          </table></td>
        </tr></table></div>';
}

}

$ref_fee_details.=' <input type="hidden" name="fee_counter" id="fee_counter" value="'.$fee_counter.'"/>';
 
}
else
{
$roll_report="<span class='search_report'>Invalid Roll Number</span>";
$ref_fee_details='';
}

}
else
{
$roll_report="<span class='search_report'>Invalid Roll Number</span>";
$ref_fee_details='';
}
}


function getReceiptID($bank_id, $fee_id_list, $register_no, $refrid, $f_total_amt, $paid_date, $pay_bank, $fee_paid_details_str)
{
	$cdt=date('Y-m-d',strtotime($paid_date));
	
	/*
	$ref_txt='';
	$dis_txt='';
	foreach($fee_id_list as $fid => $famount)
	{
	  if($fid=='dis'){
	     $ref_txt.=$fid.'_'.$famount['amt'].'_'; 
	     $dis_txt.=$famount['msg'].'^^^^^'; 
	  }
	  else{
	     $ref_txt.=$fid.'_'.$famount.'_';  
	  }
	  
	} 
	
	
	$ref_txt=substr($ref_txt,0,-1);
	$dis_txt=substr($dis_txt,0,-5);
	
	 $sql_subc=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_no FROM  fee_slip_tb WHERE  
	del=1 AND bank_id='$bank_id' AND register_no='$register_no' AND paid_date='$cdt' AND ref_id='$ref_txt' "));
	$receipt_no=$sql_subc[0];
 
	if(!$receipt_no)
	{ */
	
		$a_username=$_SESSION['empusername_login']; 
		$a_user_ip=$_SERVER['REMOTE_ADDR']; (ADMIN_TIME_ZONE);
		$a_user_dt=date("Y-m-d H:i:s");

		$sql_subc=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  fee_slip_tb WHERE  del=1 AND bank_id='$bank_id' LIMIT 0,1"));
		if($sql_subc==0)
		{
			mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO fee_slip_tb( bank_id, receipt_no, created_dt, created_ip, created_by) VALUES ( 
			'$bank_id', '0',  '$a_user_dt', '$a_user_ip', '$a_username')");
		}

		mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO  fee_slip_tb(group_id, bank_id,  pay_bank, receipt_no, register_no, paid_date, ref_id, slip_details, created_dt, created_ip, created_by) SELECT '$refrid', '$bank_id', '$pay_bank', (receipt_no+1), '$register_no', '$cdt', '$f_total_amt', '$fee_paid_details_str', '$a_user_dt', '$a_user_ip', '$a_username'  FROM fee_slip_tb WHERE bank_id='$bank_id'  ORDER BY receipt_no DESC LIMIT 0,1 ");
	//}
 	$sql_subc=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_no FROM  fee_slip_tb WHERE  del=1 AND bank_id='$bank_id' AND group_id='$refrid' AND register_no='$register_no' AND paid_date='$cdt' "));
	$receipt_no=$sql_subc[0];

	return str_pad($receipt_no, 4,"0",STR_PAD_LEFT);
}  

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
  <style>
    .form-control[readonly] {
        cursor: not-allowed;
        background: transparent;
        border: none;
    } 
    .fee-summary{ position:relative; margin-top:-145px; }
	.label-fill{ font-weight:normal;  display: block; cursor:pointer;}
  </style>

  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" onSubmit="return validate_form(this)">
 
							 

    <div class="row">

	 	<div class="col-sm-9">
		    <div class="row">

		<div class="col-sm-12 student_container2">
		<section class="panel">
		
		<div class="panel-body">
  <div class="form">
		<div class="form-group "> 
		<label  for="admission_no" class="control-label col-sm-12">Roll No<span class="text-danger">*</span></label>
		<div class="col-sm-4">
		<input name="admission_no" type="text" class="form-control input-lg" id="admission_no"  
		style="text-transform: uppercase; width: 180px; font-size: 35px; line-height: 25px; float: left; height: 60px !important; font-weight: bold; "   maxlength="10" value="<?PHP echo $register_no ?>"  />
		<input name="go" type="submit"  class="btn btn-lg btn-primary" id="go" value="Go" style="border-radius: 0px; height: 60px; padding: 0 20px; font-size: 30px;" />
		</div>
  
		<div class="col-sm-5">
		 <?PHP 
	
		if($student_name)
		 echo '<h3 class="student_name">'.$student_name.'</h3> <p> '.$register_no .' | '.$degree_name.' '.$department_name.$section_name;
		if($register_no && file_exists('files/student_idcard/'.$register_no.'.png'))
		 echo '<img src="thumb.php?src=files/student_idcard/'.$register_no.'.png&size=100X120" style="margin-top: -40px; background:#FFF; float:right; margin-right: 40px; position: relative;" />'; 
 
		?>
		</div>
		<div class="col-sm-2">  </div>
		</div>
 <?PHP echo ($roll_report?'<p class="text-danger">'.$roll_report.'</p>':'') ?>
 
<div class="col-sm-12" style="display:none;"><div id="final_print_content">
<?PHP 
if(sizeof($final_fee_slip)>0)
{
$paid_date=$_REQUEST['paid_date'];
$pay_bank=$_REQUEST['pay_bank'];
$f_total_amt=0;
foreach($final_fee_slip as $bank_id => $fee_id_list)
{ 
    foreach($fee_id_list as $fee_id => $fee_amount)
 	{
 	    if($fee_id=='dis')
		$f_total_amt-=$fee_amount['amt'];
		else
		$f_total_amt+=$fee_amount;
 	}
}
$final_fee_name_details['fine']='Fine';  
$final_fee_name_details['dis']='Concession'; 
$refrid=date('ymdHis').$register_no;
$final_fee_slip_data=''; 
$bank_title_ref=array(
    'cbi' => array('title' => 'CENTRAL BANK OF INDIA', 'branch' => 'Melmaruvathur - 603319'),
    'axis' => array('title' => 'AXIS BANK', 'branch' => 'Maduranthakam - 603306'),
    'sbi' => array('title' => 'STATE BANK OF INDIA', 'branch' => 'Melmaruvathur - 603319'),
);   
foreach($final_fee_slip as $bank_id => $fee_id_list)
{ 
 
	$feeReceipt_id=$fee_bank_details[$bank_id]['ptxt'].getReceiptID($bank_id, $fee_id_list, $register_no, $refrid, $f_total_amt, $paid_date, $pay_bank, $fee_paid_details_str); 
    
   
		 	
	$final_fee_slip_tmp1='<div class="receipt_container">
<table width="100%" cellspacing="0" cellpadding="0" border="0">
<tbody>
<tr> <td  valign="middle" align="center" height="20"> </td></tr>
<tr> <td  valign="middle" align="center" height="30"><small class="h_title">Om Sakthi</small></td></tr>
<tr> <td  valign="middle" align="right"><div class="h_acno">'.$fee_bank_details[$bank_id]['acc_no'][$pay_bank].'</div></td></tr>
<tr> <td  valign="middle" align="center"><p class="slip_title">'.$bank_title_ref[$pay_bank]['title'].'</p>
<p class="slip_title_1">Adhiparasakthi Dental College & Hospital</p>
<p class="slip_title_2">'.$bank_title_ref[$pay_bank]['branch'].'</p></td></tr>
</tbody>
</table> 

<table width="100%" cellspacing="0" cellpadding="5" border="0">
<tbody>
<tr> 
	<td  valign="middle" align="left" width="50%" nowrap><p class="receipt_no">No: <span style="border-bottom: dotted 1px #333; padding:0px 10px 0px 5px;"><strong>'.$feeReceipt_id.'</strong></span></p></td>
	<td  valign="middle" align="left" width="50%" nowrap><p class="receipt_no">Date: <span style="border-bottom: dotted 1px #333; padding:0px 10px 0px 5px;"><strong>'.$paid_date.'</strong></span></p></td>
</tr> 
';




$final_fee_slip_tmp2='<table width="100%" cellspacing="0" cellpadding="5" border="0">
<tbody>
<tr> 
	<td  valign="middle" align="left" width="7%"><p class="receipt_txt">Name</p></td> 
	<td  valign="middle" align="left" width="1%"><p class="receipt_txt nopadding">:</p></td> 
	<td  valign="middle" align="left" width="92%" nowrap><p class="receipt_txt nopadding"><strong>'.$student_name.'</strong></p></td>
</tr>
<tr> 
	<td  valign="middle" align="left"><p class="receipt_txt">Course</p></td> 
	<td  valign="middle" align="left"><p class="receipt_txt nopadding">:</p></td> 
	<td  valign="middle" align="left"><p class="receipt_txt nopadding"><strong>'.$register_no.' | '.$stu_current_year.' '.$degree_name.'</strong></p></td>
</tr> 


</tbody>
</table> 


<table width="93%" cellspacing="0" cellpadding="3" border="0" class="tablemargin border_top border_left border_right border_bottom">
<tbody>
<tr> 
	<td  valign="middle" align="left" width="65%" class="border_bottom"><p class="receipt_txt"><strong>Particulars</strong></p></td>  
	<td  valign="middle" align="left" width="35%" class="border_bottom border_left" nowrap><p class="receipt_txt"><strong>Amount</strong></p></td>
</tr>

'; 
 	//ksort($fee_id_list);
    $total_amount=0;
    $rcount=0;
    $fine_txt='';
    $discount_txt='';
 	foreach($fee_id_list as $fee_id => $fee_amount)
 	{
 	if($fee_id=='fine') 
    $fine_txt.='<tr>
			<td valign="top" heignt="25"><p class="receipt_txt nopadding" >'.$final_fee_name_details[$fee_id].'</p></td>
			<td valign="top" align="right" class="border_left" ><p class="receipt_txt nopadding">'.IND_money_format($fee_amount).'</p></td>
		</tr>';
 	else if($fee_id=='dis') 
    $discount_txt.='<tr>
			<td valign="top" heignt="25"><p class="receipt_txt nopadding" >'.$final_fee_name_details[$fee_id].($fee_amount['msg']!=''?' - '.$fee_amount['msg']:'').'</p></td>
			<td valign="top" align="right" class="border_left" ><p class="receipt_txt nopadding">-'.IND_money_format($fee_amount['amt']).'</p></td>
		</tr>';
		else
	$final_fee_slip_tmp2.='<tr>
			<td valign="top" heignt="25"><p class="receipt_txt nopadding" >'.$final_fee_name_details[$fee_id].'</p></td>
			<td valign="top" align="right" class="border_left" ><p class="receipt_txt nopadding">'.IND_money_format($fee_amount).'</p></td>
		</tr>';
		$rcount++;
		if($fee_id=='dis')
		$total_amount-=$fee_amount['amt'];
		else
		$total_amount+=$fee_amount;
 	}
 	$final_fee_slip_tmp2.=$fine_txt.$discount_txt;
 	$theight=25*$rcount;
 	if($theight<180)
 	{
 		$final_fee_slip_tmp2.='<tr> 
    <td  valign="top" align="left" height="'.(180-$theight).'">
    </td>  
    <td  valign="top" align="right"  class="border_left"><p class="receipt_txt"></p></td>
    </tr>';
 	}


    $final_fee_slip_tmp2='<tr> 
    <td  valign="middle" align="left" colspan="2"><p class="receipt_txt">Received Rs.<span style="border-bottom: dotted 1px #333; padding:0px 25px 0px 10px;">'.IND_money_format($total_amount).'</span> to the credit of 
    <br><strong>Adhiparasakthi Dental College & Hospital '.$fee_bank_details[$bank_id]['name'].' account.</strong></p></td> 
    </tr> 
    
    </tbody>
    </table>'.$final_fee_slip_tmp2;
    
    $final_fee_slip_tmp2.=' 
    <tr> 
    <td  valign="top" align="left" ><p class="receipt_cname">APDCH</p>
    <p class="receipt_acno">'.$fee_bank_details[$bank_id]['name'].'<br>AC No.'.$fee_bank_details[$bank_id]['acc_no'][$pay_bank].'</p></td>  
    <td  valign="top" align="left"  class="border_left"></td>
    </tr>
    <tr> 
    <td  valign="top" align="right" class="border_top" ><p class="receipt_txt">Total </p></td>  
    <td  valign="top" align="right" class="border_top border_left"><p class="receipt_txt nopadding"><strong>'.IND_money_format($total_amount).'</strong></p></td>
    </tr>
    </tbody>
    </table> 
    <table width="93%" cellspacing="0" cellpadding="0" border="0" class="tablemargin">
    <tbody>
    <tr>
    <td valign="top" align="left" width="100%" height="80">
    <p class="receipt_txt nopadding">In Words Rs. <span style="border-bottom: dotted 1px #333; padding:5px 0px 0px 0px; ">'.convertNumberToWords($total_amount).' &nbsp; </span></p>  </td>  
    </tr> 
    <tr> 
    <td valign="bottom" align="right" width="100%"><p class="receipt_txt">Remitter\'s Signature</p></td>
    </tr>
    
    </tbody>
    </table> 
    
    <table width="93%" cellspacing="0" cellpadding="0" border="0" class="tablemargin">
    <tbody>
    <tr> 
    <td valign="top" align="left" width="50%"><p class="receipt_acno">APPROVED</p><br><br>
    <p class="receipt_txt nopadding">Initial and date</p></td>
    <td valign="bottom" align="center" width="50%"><p class="receipt_txt">Accountant</p></td>
    </tr>  
    </tbody>
    </table> 
    </div>';
	
	 
 	if($final_fee_slip_data)
 	$final_fee_slip_data.='<div style="clear:both; width:100%; height:2px; page-break-after:always;"></div>';

 	$final_fee_slip_data.='<div class="page_container">'.$final_fee_slip_tmp1.'<tr> 
	<td  valign="middle" align="center" colspan="2"><p class="receipt_txt nopadding"><strong>COLLEGE COPY</strong></p></td> 
	</tr> '.$final_fee_slip_tmp2.
	$final_fee_slip_tmp1.'<tr> 
	<td  valign="middle" align="center" colspan="2"><p class="receipt_txt nopadding"><strong>BANK COPY</strong></p></td> 
	</tr> '.$final_fee_slip_tmp2.
	$final_fee_slip_tmp1.'<tr> 
	<td  valign="middle" align="center" colspan="2"><p class="receipt_txt nopadding"><strong>REMITTER\'S COPY</strong></p></td> 
	</tr> '.$final_fee_slip_tmp2.
	$final_fee_slip_tmp1.'<tr> 
	<td  valign="middle" align="center" colspan="2"><p class="receipt_txt nopadding"><strong>REMITTER\'S COPY</strong></p></td> 
	</tr> '.$final_fee_slip_tmp2.'</div>';   
	} 
	 echo $final_fee_slip_data;	
	} 
	$final_fee_slip_btn='';
		if($final_fee_slip_data)
 			$final_fee_slip_btn='<button class="btn btn-info btn-lg" name="pslip" type="button" value="pslip" onclick="printSlip()">Print Slip</button>'; 	
	?>
	</div></div>
    <?PHP
	if($ref_fee_header_details)
	{
        echo '  <div class="form-group"  >
        	<div class="col-sm-12">
        	<section class="panel">
        		<header class="panel-heading tabs-bg">
        			<ul class="nav nav-tabs">    '.$ref_fee_header_details.'</ul>
        		</header>
        		<div class="panel-body tabs-bg">
        		<div class="tab-content"> '.$ref_fee_details.'</div>
        		</div>
                <div class="form-group">
                <div class="col-sm-1"><label> Bank </label></div>
        		<div class="col-sm-10">
                 <label> <input type="radio" name="pay_bank" value="cbi" checked /> Central Bank </label> 
                 <label> <input type="radio" name="pay_bank" value="axis" /> Axis Bank </label> 
                 <label> <input type="radio" name="pay_bank" value="sbi" /> State Bank </label>   
                </div>
                </div>
                
        		
        		<div class="form-group">
        		<div class="col-sm-offset-1 col-sm-10">
        		<button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Submit">Generate Slip</button> &nbsp; &nbsp;  
        		<input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
        		'.$final_fee_slip_btn.'
        		</div>
        		</div>
        	</section>
        	</div>
        </div>';
	}
    ?>
		</div>
		</div>
		</section>
		</div>


		</div>
		</div>

		<div class="col-sm-3 student_container3" >
		<section class="panel" >
			<header class="panel-heading">
Total Amount
	</header>
		<div class="col-sm-12">

<div class="form">
			<div class="form-group ">
			<div class="col-sm-12" style="background-color:#666;">
				<input type="text" name="total_amounts" id="total_amounts" class="form-control fee_total_amount" size="5" autocomplete="off"   onkeyup="validateamount(this)"  readonly="true"/>
				</div>
				</div>
				<div class="form-group ">
				<label  for="paid_date" class="control-label col-sm-2">Date
				</label>
				<div class="col-sm-5"><input name="paid_date" type="text" class="form-control calendar" required id="paid_date"   maxlength="10" value="<?PHP echo ($_REQUEST['paid_date']?$_REQUEST['paid_date']:date('d-m-Y')); ?>"/>
				</div>
				</div>
                
    
			 
		 
		</div>
		</div>
		</section>
		</div>

</div>
 </form>
  </aside>
			 </div>
		 </section>
      </section>
      
      
      <!--main content end-->
  </section>
<span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['printelement']; ?>
      <script src="student_fee_add.js?v=2" type="text/javascript"></script>
      <script>
      	function printSlip()
		{ 
		$('#final_print_content').printElement({
		            overrideElementCSS:[
		    'css/fee_slip.css',
		    { href:'css/fee_slip.css',media:'print'}]
		            });
		}
 
      <?PHP
      if($final_fee_slip_data){ echo "$(document).ready(function() {printSlip() });"; } ?>
      </script>
  </body>
</html>
