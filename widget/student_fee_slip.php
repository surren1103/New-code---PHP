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
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
$application_format_array=array();

$final_fee_name_details=array(); 
$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$category_name=$rows['fee_name'];
$final_fee_name_details[$id]=stripslashes($category_name); 
}
$final_fee_name_details['fine']='Fine'; 

$default_bank='';
$fee_bank_details=array();
$sql="SELECT * from fee_bank_master WHERE del=1  ORDER BY bank_id ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$bank_id=$rows['bank_id'];
$bank_name=$rows['bank_name']; 
$acc_no=$rows['cbi_acc_no']; 
$fee_bank_details[$id]['name']=stripslashes($bank_name); 
$fee_bank_details[$id]['acc_no']=stripslashes($acc_no); 
if($default_bank=='')$default_bank=$id;
}
$final_fee_print=0;

if($_SERVER['REQUEST_METHOD']=='POST')
{ 
if($_POST['Submit']=='Submit')
{
 
$admission_no=$_POST['admission_no']; 
$final_fee_print=1;
$final_fee_paid=$_POST['fee_paid'];
$final_fee_amount=$_POST['fee_amount'];
$final_fee_type=$_POST['fee_type'];

$final_tot_fine=$_POST['tot_fine'];
$final_tot_fine_acc=$_POST['tot_fine_acc'];

///////////////Update Log////////////////
$log_object=array($url_ref,'Print Slip','Successful',$admission_no,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 
}
else{
$admission_no=$_POST['admission_no'];
///////////////Update Log////////////////
$log_object=array($url_ref,'Print Slip','Successful',$admission_no,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}  
if($admission_no)
{ 
$paid_date_ref=strtotime(date('Y-m-d'));
$final_fee_slip=array();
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
$caste_scholar_ship=($row_search['first_graduate']==1?'firstgraduate':$row_search['caste_scholar_ship']);

$generated_date=date('Y-m-d',$paid_date_ref);
$room_query="SELECT A.room_id, C.block_id FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id
where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$st_id'  AND (B.to_month>='$generated_date' OR B.to_month='0000-00-00') " ;
$room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
$room_rows = mysqli_fetch_array($room_result);
$room_id = $room_rows[0];
$block_id = $room_rows[1];

$student_name=trim(stripslashes($student_name).' '.stripslashes($student_initial));
$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$course_id.'"';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$row_section=mysqli_fetch_array($result_section);
$ref_course_name=$row_section['course_name'];
$full_part_time=$row_section['full_part_time'];
$degree_name=$row_section['degree_name'];
$department_name=$row_section['department_name'];
$course_duration=$row_section['course_duration'];
$academic_year_ref=$academic_year_array[$ref_course_name];
$sql_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM student_academic_tb WHERE  del=1 AND s_id="'.$st_id.'" AND course_id="'.$course_id.'" ORDER BY academic_year ASC');
$academic_search_string='';
$academic_search_string1='';
$class_array_string=array();
$sc_fee_amount=array();
$stu_current_year='';
while(($row_academic=mysqli_fetch_array($sql_academic))!=false)
{
	$stu_academic_year=$row_academic['academic_year'];
	$stu_class=$row_academic['current_year'];
	$stu_ac_type=$row_academic['academic_type'];
	if($academic_year_ref==$stu_academic_year)
	$stu_current_year=convertNYear($stu_class,$ref_course_name);
	
	$sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_scholarship WHERE del=1 AND course_id='$course_id' 
	AND academic_year='$stu_academic_year' AND current_year='$stu_class' AND s_id='$st_id' ")); 
 	$sc_fee_amount[$stu_academic_year][$stu_class]['amt']=$sql_tsub[0];
	

	if(substr($academic_year_ref,0,4)>=substr($stu_academic_year,0,4))
	{
	if(sizeof($class_array_string[$stu_class])==0){
	$class_array_string[$stu_class][$stu_academic_year]='Regular'; 
	$academic_search_string1.=" (A.admission_year='$admission_year' AND A.class_year='$stu_class' AND ( A.academic_type='Regular' OR  A.academic_type LIKE 'Regular,%' OR  A.academic_type LIKE '%,Regular' OR A.academic_type LIKE '%,Regular,%' )) OR";
	}
	else
	{
	$class_array_string[$stu_class][$stu_academic_year]=$stu_ac_type;
	$academic_search_string1.=" (A.admission_year='$admission_year' AND A.class_year='$stu_class' AND ( A.academic_type='".$stu_ac_type."' OR  A.academic_type LIKE '".$stu_ac_type.",%' OR  A.academic_type LIKE '%,".$stu_ac_type."' OR A.academic_type LIKE '%,".$stu_ac_type.",%' )) OR";
	} 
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
<input type="hidden" name="admission_year" id="course_id" value="'.$admission_year.'" />';

$sql_t="SELECT DISTINCT(A.fee_type), B.fee_id, B.fee_type from fee_name_master AS A INNER JOIN fee_type_master AS B ON A.fee_type=B.id WHERE A.del=1 AND A.course_id='$course_id' $academic_search_string1  ORDER BY  B.fee_order ASC,  A.fee_order ASC";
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

foreach($class_array_string as $stu_class => $stu_actype_details)
{
	$cyear=convertNYear($stu_class,$ref_course_name);
foreach($stu_actype_details as $stu_academic_year  => $stu_ac_type)
{
$ref_total_fee_fine=0; 
$sql_fine=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * from fee_fine_master WHERE del=1 AND course_name='$ref_course_name'  AND academic_year='$stu_academic_year' AND academic_type ='$stu_ac_type' AND class_year='$stu_class' AND fee_type='$ref_fee_type' "));
$fee_due_date=$sql_fine['fee_due_date'];
$fee_fine_amount=$sql_fine['fee_fine_amount'];
$fee_fine_type=$sql_fine['fee_fine_type']; 
if($fee_due_date  && $fee_due_date!='0000-00-00' && $fee_fine_amount && $paid_date_ref>strtotime($fee_due_date))
{
if($fee_fine_type=='one_time')
$ref_total_fee_fine=$fee_fine_amount;
else
{ 
$start = strtotime($fee_due_date);
$end = $paid_date_ref;
$total_fine_days = ceil(abs($end - $start) / 86400);
$ref_total_fee_fine=$fee_fine_amount*$total_fine_days;
}
}	   

$final_fee_data=''; 
$academic_filter_str=" AND (admission_year='$admission_year' AND class_year='$stu_class' AND (academic_type='".$stu_ac_type."' OR  academic_type LIKE '".$stu_ac_type.",%' OR  academic_type LIKE '%,".$stu_ac_type."' OR academic_type LIKE '%,".$stu_ac_type.",%' ))";	
$sql="SELECT * from fee_name_master WHERE del=1  AND course_id='$course_id' AND fee_type='$ref_fee_type' $academic_search_string $academic_filter_str ORDER BY class_year ASC, fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$fee_id=$rows['id'];
$fee_name=$rows['fee_name'];
$fee_amount=$rows['fee_amount'];
$fee_for=$rows['fee_for'];
$f_class_year=$rows['class_year'];
$fee_bank=$rows['fee_bank'];
$fee_due_date=$rows['fee_due_date'];
$fee_fine_amount=$rows['fee_fine_amount'];
$fee_fine_type=$rows['fee_fine_type'];
if(trim(substr(strtolower($final_fee_name_details[$fee_name]),0,7))=='tuition' && $sc_fee_amount[$stu_academic_year][$f_class_year]['fill']=='')
{

$fee_amount=$fee_amount-$sc_fee_amount[$stu_academic_year][$f_class_year]['amt'];
$sc_fee_amount[$stu_academic_year][$f_class_year]['fill']=1;
if($fee_amount<0)$fee_amount=0;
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

$sql_student_fee="SELECT * FROM student_fee  where  del =1 AND fee_id='$fee_id' AND academic_year='$stu_academic_year' AND register_no='$register_no'  ORDER BY paid_date ASC";
$paid_amount=0;
$payment_no=0;
$result_student_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student_fee);
while(($row_student_fee=mysqli_fetch_array($result_student_fee))!=false)
{
$paid_date_1=$row_student_fee['paid_date'];
$paid_amt_1=$row_student_fee['fee_amount'];
$paid_amount+=$paid_amt_1;
$payment_no++;
}

if($paid_amount<$fee_amount)
{

	
$total_amt=$fee_amount-$paid_amount;



$key = array_search($fee_id, $final_fee_paid);
if(in_array($fee_id,$final_fee_paid)==true && $key>=0)
{
 
	if($fee_bank=='')
	$fee_bank=$default_bank; 
	$final_fee_slip[$fee_bank][$fee_name]+=$final_fee_amount[$key];

	if($final_tot_fine_acc!='' && $final_tot_fine>0 && $final_fee_type[$key]==$final_tot_fine_acc)
	{
		$final_fee_slip[$fee_bank]['fine']=$final_tot_fine;
		$final_tot_fine=0;
		$final_tot_fine_acc='';
	}
}




	  $final_fee_data.=' <tr '.$row_color.' height="30" '.$hidden_row.'>
		 <td height="25" class="database_content">
		 <label for="fee_paid['.$fee_counter.']" class="label-fill"><input type="checkbox" name="fee_paid['.$fee_counter.']" id="fee_paid['.$fee_counter.']" value="'.$fee_id.'" onclick="call_fee_total()" /></label>
		 <input type="hidden" name="fee_class_year['.$fee_counter.']" id="fee_class_year['.$fee_counter.']" value="'.$f_class_year.'" />
		 <input type="hidden" name="fee_academic_year['.$fee_counter.']" id="fee_academic_year['.$fee_counter.']" value="'.$stu_academic_year.'" />
		 <input type="hidden" name="fee_id['.$fee_counter.']" id="fee_id['.$fee_counter.']" value="'.$fee_id.'" />
		 <input type="hidden" name="fee_type['.$fee_counter.']" id="fee_type['.$fee_counter.']" value="'.$ref_fee_type.'" />
		 <input type="hidden" name="payment_no['.$fee_counter.']" id="payment_no['.$fee_counter.']" value="'.(++$payment_no).'" />
		 <input type="hidden" name="fee_name['.$fee_counter.']" id="fee_name['.$fee_counter.']" value="'.$fee_name.'" />
		 </td>
		 <td class="academic_fee_type"> '.$cyear.' Year</strong> | '.$stu_academic_year.'  </td>
		 <td class="academic_fee_type"><label for="fee_paid['.$fee_counter.']" class="label-fill">'.$final_fee_name_details[$fee_name].'</label></td>
		 <td class="academic_fee_type"><label for="fee_paid['.$fee_counter.']" class="label-fill">'.$fee_amount.'</label>
		 <input type="hidden" name="tfee_amount['.$fee_counter.']" id="tfee_amount['.$fee_counter.']" value="'.$fee_amount.'" /></td>
		  <td class="academic_fee_amount" align="right"><label for="fee_paid['.$fee_counter.']" class="label-fill">'.$total_amt.'</label>
		 <input type="hidden" name="balance_amount['.$fee_counter.']" id="balance_amount['.$fee_counter.']" value="'.$total_amt.'" />
		 <input type="hidden" name="fee_fine['.$fee_counter.']" id="fee_fine['.$fee_counter.']" value="'.$total_fee_fine.'" />
		 <td class="academic_fee_amount" align="right"> 
		 <input type="text" style="text-align:right; width:100px" class="form-control" name="fee_amount['.$fee_counter.']" id="fee_amount['.$fee_counter.']" value="'.$total_amt.'" onkeyup="validatephone(this); call_fee_total();" size="15" /> 
		</td> </tr>';

	   $fee_counter++; 

} 
}
}

if($final_fee_data)
{ 
	$form_data.=$final_fee_data; 
}
	
}
}

if($form_data)
{
 
 
$ref_fee_details.=' 
				
					<tr bgcolor="#F0D8D3"><td colspan="6" class="database_content" height="25"><strong>'.$fee_type_str.' </td></tr>
				'.$form_data.' ';
}

}
 
if($ref_fee_details)
$ref_fee_details='
<input type="hidden" name="tot_fine" id="tot_fine" />
<input type="hidden" name="tot_fine_acc" id="tot_fine_acc" />
<input type="hidden" name="fee_counter" id="fee_counter" value="'.$fee_counter.'"/><table width="100%" border="0" cellpadding="4" cellspacing="0" class="table table-bordered">
					<tr>
							<td height="30" width="5%" bgcolor="CCCCCC" nowrap >
							<input type="checkbox" id="s_fee_paid_all"  value="1" onclick="call_fee_paid_check_all()" /> Paid </td>
							<td width="25%" bgcolor="CCCCCC"> Year </td>
							<td width="40%" bgcolor="CCCCCC"> Type </td>
							<td width="10%" bgcolor="CCCCCC"> Fee </td>
							<td width="10%" bgcolor="CCCCCC"> Balance </td>
							<td width="10%" bgcolor="CCCCCC"> Amount </td>
					</tr>'.$ref_fee_details.'</table>';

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

}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


function getReceiptID($bank_id,$fee_id_list,$register_no)
{
	$ref_txt='';
	$cdt=date('Y-m-d');
	foreach($fee_id_list as $fid => $famount)
	$ref_txt.=$fid.'_'.$famount.'_';
	
	$ref_txt=substr($ref_txt,0,-1);
	
	$sql_subc=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_no FROM  fee_slip_tb WHERE  del=1 AND bank_id='$bank_id' AND register_no='$register_no' AND paid_date='$cdt' AND ref_id='$ref_txt' "));
	$receipt_no=$sql_subc[0];
 
	if(!$receipt_no)
	{ 
		$a_username=$_SESSION['empusername_login']; 
		$a_user_ip=$_SERVER['REMOTE_ADDR']; (ADMIN_TIME_ZONE);
		$a_user_dt=date("Y-m-d H:i:s");

		$sql_subc=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  fee_slip_tb WHERE  del=1 AND bank_id='$bank_id' LIMIT 0,1"));
		if($sql_subc==0)
		{
			mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO fee_slip_tb( bank_id, receipt_no, created_dt, created_ip, created_by) VALUES ( 
			'$bank_id', '0',  '$a_user_dt', '$a_user_ip', '$a_username')");
		}

		mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO  fee_slip_tb(bank_id, receipt_no, register_no, paid_date, ref_id,  created_dt, 
		created_ip, 	created_by) SELECT '$bank_id', (receipt_no+1), '$register_no', '$cdt', '$ref_txt', '$a_user_dt', 
		'$a_user_ip', '$a_username'  FROM fee_slip_tb WHERE bank_id='$bank_id'  ORDER BY receipt_no DESC LIMIT 0,1 ");
	}
 	$sql_subc=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_no FROM  fee_slip_tb WHERE  del=1 AND bank_id='$bank_id' AND register_no='$register_no' AND paid_date='$cdt' AND ref_id='$ref_txt' "));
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

	 	<div class="col-sm-12">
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
		 echo '<h3 class="student_name">'.$student_name.'</h3> 
		<p> '.$register_no .' | '.$stu_current_year.' '.$degree_name;
		if($register_no && file_exists('files/student_idcard/'.$register_no.'.png'))
		 echo '<img src="thumb.php?src=files/student_idcard/'.$register_no.'.png&size=100X120" style="margin-top: -40px; background:#FFF; float:right; margin-right: 40px; position: relative;" />'; 
 
		?>
		</div>
		<div class="col-sm-2">  </div>

		<div class="col-sm-12" style="display:none;"><div id="final_print_content">
<?PHP 
		if(sizeof($final_fee_slip)>0)
		{
			$final_fee_slip_data='';
		 foreach($final_fee_slip as $bank_id => $fee_id_list)
		 { 
 
		 	$feeReceipt_id=strtoupper(strtolower(substr($fee_bank_details[$bank_id]['name'],0,2))).getReceiptID($bank_id,$fee_id_list,$register_no);
		 	
		 	$final_fee_slip_tmp1='<div class="receipt_container">
<table width="100%" cellspacing="0" cellpadding="0" border="0">
<tbody>
<tr> <td  valign="middle" align="center" height="20"> </td></tr>
<tr> <td  valign="middle" align="center" height="30"><small class="h_title">Om Sakthi</small></td></tr>
<tr> <td  valign="middle" align="right"><div class="h_acno">'.$fee_bank_details[$bank_id]['acc_no'].'</div></td></tr>
<tr> <td  valign="middle" align="center"><p class="slip_title">CENTRAL BANK OF INDIA</p>
<p class="slip_title_1">Adhiparasakthi Dental College & Hospital</p>
<p class="slip_title_2">Melmaruvathur - 603319</p></td></tr>
</tbody>
</table> 

<table width="100%" cellspacing="0" cellpadding="5" border="0">
<tbody>
<tr> 
	<td  valign="middle" align="left" width="50%" nowrap><p class="receipt_no">No: <span style="border-bottom: dotted 1px #333; padding:0px 10px 0px 5px;"><strong>'.$feeReceipt_id.'</strong></span></p></td>
	<td  valign="middle" align="left" width="50%" nowrap><p class="receipt_no">Date: <span style="border-bottom: dotted 1px #333; padding:0px 10px 0px 5px;"><strong>'.date('d-m-Y').'</strong></span></p></td>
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
		 	foreach($fee_id_list as $fee_id => $fee_amount)
		 	{
		 	if($fee_id=='fine') 
		    $fine_txt.='<tr>
					<td valign="top" heignt="25"><p class="receipt_txt nopadding" >'.$final_fee_name_details[$fee_id].'</p></td>
					<td valign="top" align="right" class="border_left" ><p class="receipt_txt nopadding">'.IND_money_format($fee_amount).'</p></td>
				</tr>';
				else
			$final_fee_slip_tmp2.='<tr>
					<td valign="top" heignt="25"><p class="receipt_txt nopadding" >'.$final_fee_name_details[$fee_id].'</p></td>
					<td valign="top" align="right" class="border_left" ><p class="receipt_txt nopadding">'.IND_money_format($fee_amount).'</p></td>
				</tr>';
				$rcount++;
				$total_amount+=$fee_amount;
		 	}
		 	$final_fee_slip_tmp2.=$fine_txt;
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
	<p class="receipt_acno">'.$fee_bank_details[$bank_id]['name'].'<br>AC No.'.$fee_bank_details[$bank_id]['acc_no'].'</p></td>  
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
		?>
			
		</div></div>

		</div>
 <?PHP echo ($roll_report?'<p class="text-danger">'.$roll_report.'</p>':'') ?>
 


<?PHP
 
 			if($final_fee_slip_data)
 				$final_fee_slip_btn='<button class="btn btn-info btn-lg" name="pslip" type="button" value="pslip" onclick="printReceipt()">Print Slip</button>';
	 

		if($ref_fee_details)
		{
echo '  <div class="form-group"  >
	<div class="col-sm-12">
	<section class="panel">
		<div class="form-group"><div class="col-sm-8"> '.$ref_fee_details.' </div> </div>
		<div class="form-group">
		<div class="col-sm-offset-1 col-sm-10">
		<button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Submit">Generate Slip</button>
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
   <script>

   		function printReceipt()
		{ 
		$('#final_print_content').printElement({
		            overrideElementCSS:[
		    'css/fee_slip.css',
		    { href:'css/fee_slip.css',media:'print'}]
		            });
		}
 
      <?PHP
      if($final_fee_slip_data){ echo "$(document).ready(function() {printReceipt() });"; } ?>

   	function call_fee_paid_check_all()
   	{
   		var row_counter=document.getElementById('fee_counter').value;
		for(var i=0;i<row_counter;i++)
		{
			var check='fee_paid['+i+']';
			if(document.getElementById('s_fee_paid_all').checked==true)
			document.getElementById(check).checked=true;
			else
			document.getElementById(check).checked=false;
		}
		call_fee_total()
   	}



   	function call_fee_total()
{
var row_counter=document.getElementById('fee_counter').value;

var total_amount=0,total_fee_amoumt=0,total_fine_amount=0;
var check,paid_amount,balance_amount,p_amount,b_amount,fee_fine,facademic_year,ac_array= [];
///////////////////////Pending Check/////////////////////////////
var ftype='';
var fee_tot= {};
for(var i=0;i<row_counter;i++)
{
var feetype='fee_type['+i+']';
ftype=document.getElementById(feetype).value;
if(fee_tot[ftype]=== undefined)
{ 
	fee_tot[ftype]={};

	fee_tot[ftype]["tot"]=0;
	fee_tot[ftype]["fine"]=0;
	ac_array[ftype]=[];
}
 
 check='fee_paid['+i+']';
 balance_amount='balance_amount['+i+']';
 paid_amount='fee_amount['+i+']';
 fee_fine='fee_fine['+i+']';
 facademic_year='fee_academic_year['+i+']';
 if(document.getElementById(check).checked==true)
 {
	p_amount=parseInt(document.getElementById(paid_amount).value);
	b_amount=parseInt(document.getElementById(balance_amount).value);
  if(!isNaN(p_amount) && !isNaN(b_amount)  && p_amount!=''  && b_amount!='')
  {
	if(p_amount>b_amount)
	p_amount=b_amount;
	if(p_amount<0)
	p_amount=0;
	document.getElementById(paid_amount).value=p_amount;
 
	fee_tot[ftype]["tot"]+=p_amount;
	if(ac_array[ftype].indexOf(document.getElementById(facademic_year).value) == -1)
	{ 	
	fee_tot[ftype]["fine"]+=parseFloat(document.getElementById(fee_fine).value);
	ac_array[ftype].push(document.getElementById(facademic_year).value);
	}
	 
  }
  }


 
}
var fine_tot=0; fine_type='';
$.each( fee_tot, function( key, value ) {
	if(fee_tot[key]["fine"]>fine_tot)
	{
		fine_type=key;
		fine_tot=fee_tot[key]["fine"];
	}
});  
	$("#tot_fine").val(fine_tot);
	$("#tot_fine_acc").val(fine_type);
 
}

   </script>
      
  </body>
</html>