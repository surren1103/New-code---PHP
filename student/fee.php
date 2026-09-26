<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('student_attendance.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

if($_SERVER['REQUEST_METHOD']=='POST')
{ 
$f_total_amt=0; 
$final_receipt_no=0;
if(($_POST['Submit']=='Submit'))
{
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;

$paid_date=$_POST['paid_date'];
$a_no=$_POST['a_no'];
$course_id=$_POST['course_id'];
$fee_counter=$_POST['fee_counter'];
$admission_year=$_POST['admission_year'];
$total_amounts=$_POST['total_amounts'];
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
$fee_profile_array=array();

$fee_profile_array['paid_date']=$paid_date;
$fee_profile_array['register_no']=$a_no;
$fee_profile_array['course_id']=$course_id;
$fee_profile_array['admission_year']=$admission_year;
$fine_amt_array=array();
for($x=0;$x<sizeof($fee_amount);$x++)
{
if($fee_amount[$x]>0 && $fee_type[$x] && $fee_id[$x])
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
$fee_paid_details[$ftype][$fee_id[$x]]['abatch']=$fee_academic_batch[$x];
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
 
$f_total_amt+=$fee_amount[$x];
if($fine_amt>0) 
$fine_amt_array[$ftype]=$fine_amt; 
}
}
if(sizeof($fine_amt_array)>0)
$f_total_amt+=array_sum($fine_amt_array);

 
if($f_total_amt==$total_amounts && $f_total_amt>0)
{ 
    
$fee_profile_array['total_amount']=$f_total_amt;
$fdata['profile']=$fee_profile_array;
$fdata['paid']=$fee_paid_details;
$fdata['type']=$fee_id_array_details;

$fee_paid_details_str=json_encode($fdata); 
$fee_paid_details_str=addslashes($fee_paid_details_str);

 
if(mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO  fee_slip_online(receipt_no, register_no, paid_date, paid_amount, slip_details, created_dt, created_ip, created_by) SELECT (receipt_no+1), '$a_no', '$paid_date', '$f_total_amt', '$fee_paid_details_str', '$a_user_dt', '$a_user_ip', '$a_username'  FROM fee_slip_online WHERE del='1' ORDER BY receipt_no DESC LIMIT 0,1 ")){

$sql_subc=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_no FROM  fee_slip_online WHERE  del=1  AND register_no='$a_no' AND created_dt='$a_user_dt' AND paid_date='$paid_date' "));
$final_receipt_no=$sql_subc[0];

header("location:fee_checkout_multiple.php?receipt=".md5($final_receipt_no)."&checkout=".$final_receipt_no."&s_id=".$a_no);

}
	
////////////Update Log///////////////
$log_object=array($url_ref,'Make Fee Payment','Successful',$a_no,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object); 
}

if($final_receipt_no==0)
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Check Fee amount. Try again later...</div>';
  ////////////Update Log///////////////
$log_object=array($url_ref,'Make Fee Payment','Unsuccessful',$a_no,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object); 

}
}
}
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic']; ?>
    <style>
    .shide{ display:none; }
   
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
			   <!-- Popup message-->



             <?PHP
             $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             $row_stu=mysqli_fetch_array($result_search);
             $u_sid=$row_stu['id'];
             $u_admission_no=$row_stu['admission_no'];
             $u_course_id=$row_stu['course_id'];
             $u_uregister_no=$row_stu['uregister_no'];
             $u_register_no=$row_stu['register_no'];
             $u_student_name=$row_stu['student_name'];
             $u_student_initial=$row_stu['student_initial'];
			 
			 
			
			


             


             ?>
             <div class="col-xs-12">
             <section class="panel">
             <div class="col-xs-12">
             <div class="panel-body">
             <div class="form form-horizontal tasi-form">
             <div class="form-group ">
             <div class="row">
             <div class="col-xs-12 nopadding">
             <div class="col-xs-12" id="request_form" > <?PHP echo $report ?>
              <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" > <h4><?PHP echo $menu_details[0] ?></h4> <?PHP
            if($u_register_no)
			{  
                $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
                $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
                $row_c_academic=mysqli_fetch_array($result_c_academic);
                $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
                $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
                $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];  
                $final_fee_name_details=array(); 
                $fee_scholar_array=array();
                $fee_valid_array=array();
                $sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                while(($rows=mysqli_fetch_array($result))!=false)
                {
                $id=$rows['id'];
                $category_name=$rows['fee_name'];
                $is_scholar=$rows['is_scholar']; 
                $is_valid=$rows['is_valid']; 
                if($is_scholar==1){  $fee_scholar_array[]=$id; } 
                if($is_valid==1){  $fee_valid_array[]=$id; } 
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
                $acc_no=$rows['cbi_acc_no']; 
                $fee_bank_details[$id]['name']=stripslashes($bank_name); 
                $fee_bank_details[$id]['ptxt']=stripslashes($bank_ptxt); 
                $fee_bank_details[$id]['acc_no']=stripslashes($acc_no); 
                if($default_bank=='')$default_bank=$id;
                }
                
			 
                $admission_no=$u_register_no; 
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
                $acmec_scholarship=$row_search['acmec_scholarship'];
                $stu_acmec_amount=$row_search['acmec_amount'];

                $generated_date=date('Y-m-d',$paid_date_ref);
                $room_query="SELECT A.room_id, C.block_id, A.room_type FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id
                where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$st_id' AND (B.to_month>='$generated_date' OR B.to_month='0000-00-00')";
                $room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
                $room_rows = mysqli_fetch_array($room_result);
                $room_id = $room_rows[0];
                $block_id = $room_rows[1];
                $r_type = $room_rows[2];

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
                /////For 2024-2025 student Fee//////
                //$ac_year_24='2024-2025';
                 /////For 2024-2025 student Fee//////
                 
                $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
//                 if($ref_course_name=='U.G' && $admission_year!='2024-2025' && $admission_year!='2023-2024'){
//                 $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$ref_course_name]['additional']."' AND academic_batch='additional'))";
                
//                 } 
//                 elseif($ref_course_name=='U.G' && $admission_year=='2024-2025'){
//                 $ac_year_string=" AND ((academic_year='$ac_year_24' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$ref_course_name]['additional']."' AND academic_batch='additional'))";
                
//                 }
//                 elseif($ref_course_name=='U.G' && $admission_year=='2023-2024' ){
     
// $ac_year_string=" AND ((academic_year='$ac_year_24' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$ref_course_name]['additional']."' AND academic_batch='additional'))";  
// }

                $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$st_id' $ac_year_string AND course_id='$course_id' ORDER BY academic_year DESC, academic_batch DESC"); 
                 
                $row_ac=mysqli_fetch_array($sql_ac); 
                $academic_year_ref=$row_ac['academic_year'];
                $academic_batch_ref=$row_ac['academic_batch'];
                $current_year_ref=$row_ac['current_year'];
                $academic_type_ref=$row_ac['academic_type'];
                
//                 /////////// temp for 2023-2024 ////////////
// if($ac_year!='2023-2024' && $ref_course_name=='U.G'){
//  if($current_year_ref==2)
//  {
//  $academic_year_ref='2024-2025';
//  $current_year_ref='2';
//  $ref_semester_no='3';
//  }
//  if($current_year_ref=='')
//  {
//  $academic_year_ref='2024-2025';
//  $current_year_ref='1';
//  $ref_semester_no='1';
//  }
// }
// elseif($ac_year=='2024-2025' && $current_year_ref==2)
//  {
//  $academic_year_ref='2024-2025';
//  $current_year_ref='2';
//  $ref_semester_no='3';
//  }
// else
//  if($current_year_ref=='')
//  {
//  $academic_year_ref='2024-2025';
//  $current_year_ref='1';
//  $ref_semester_no='1';
//  }

 // //////end///////
         ///       echo "%%%%%".$aic_year_ref;
                
                 $current_year_ref=convertNYear($current_year_ref,$ref_course_name);
                $sql_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM student_academic_tb WHERE  del=1 AND s_id="'.$st_id.'" AND course_id="'.$course_id.'" ORDER BY academic_year ASC, academic_batch ASC');
                $academic_search_string='';
                $academic_search_string1='';
                $class_array_string=array();
                $sc_fee_amount=array();
                while(($row_academic=mysqli_fetch_array($sql_academic))!=false)
                {
                    $stu_academic_year=$row_academic['academic_year'];
                    $stu_class=$row_academic['current_year'];
                    $stu_ac_type=$row_academic['academic_type'];
	                $stu_ac_batch=$row_academic['academic_batch'];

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
                    /*if(sizeof($class_array_string[$stu_class])==0){
                    $class_array_string[$stu_class][$stu_academic_year]='Regular'; 
                    $academic_search_string1.=" (A.admission_year='$admission_year' AND A.class_year='$stu_class' AND ( A.academic_type='Regular' OR  A.academic_type LIKE 'Regular,%' OR  A.academic_type LIKE '%,Regular' OR A.academic_type LIKE '%,Regular,%' )) OR";
                    }
                    else
                    {*/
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
                $total_fee_pending=0;
                $ref_fee_header_details='';
                $ref_fee_details='
                 <input type="hidden" name="a_no" id="a_no" value="'.$register_no.'" /><input type="hidden" name="paid_date" id="paid_date" value="'.date('Y-m-d',$paid_date_ref).'" /><input type="hidden" name="course_id" id="course_id" value="'.$course_id.'" /><input type="hidden" name="admission_year" id="course_id" value="'.$admission_year.'" /><table width="100%" border="0" cellpadding="4" cellspacing="0" class="table table-bordered"> <tr><td height="30" width="55%" bgcolor="CCCCCC"> Type </td><td width="10%" bgcolor="CCCCCC"> Fee </td><td width="10%" bgcolor="CCCCCC"> Balance </td><td width="25%" bgcolor="CCCCCC"> Paid </td></tr>';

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

                foreach($class_array_string as $stu_class => $stu_acbatch_details)
                {
                foreach($stu_acbatch_details as $stu_batch => $stu_actype_details)
                { 
                foreach($stu_actype_details as $stu_academic_year  => $stu_ac_type)
                {
                $ref_total_fee_fine=0;  
                $ref_total_fine_details=array(); 
                $sql_fine=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * from fee_fine_master WHERE del=1 AND course_name='$ref_course_name' AND academic_batch='$stu_batch'  AND academic_year='$stu_academic_year' AND academic_type ='$stu_ac_type' AND class_year='$stu_class' AND fee_type='$ref_fee_type' "));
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


                $final_fee_data=''; 
                $academic_filter_str=" AND (admission_year='$admission_year' AND class_year='$stu_class' AND (academic_type='".$stu_ac_type."' OR  academic_type LIKE '".$stu_ac_type.",%' OR  academic_type LIKE '%,".$stu_ac_type."' OR academic_type LIKE '%,".$stu_ac_type.",%' ))";	
                $sql="SELECT * from fee_name_master WHERE del=1  AND course_id='$course_id' AND fee_type='$ref_fee_type' $academic_search_string $academic_filter_str $room_fee_string ORDER BY class_year ASC, fee_order ASC";
              //   echo $sql;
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
                $fee_fee_scholarship=$rows['fee_scholarship'];
            $fee_amount1=$fee_amount;
                if(in_array($fee_name,$fee_scholar_array)==true )
                {
                if($sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt1']=='' && $fee_fee_scholarship>0)
                $sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt']+=$fee_fee_scholarship;
                if($sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt']>0){  
             $fee_amount=$fee_amount-$sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt']; 
                $sc_fee_amount[$stu_academic_year][$f_class_year][$stu_batch]['amt']-=$fee_amount;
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
               // echo $sql_student_fee;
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
               // echo "<br>". $paid_amount." & ".$fee_amount;
                if($paid_amount<$fee_amount)
                { 
                    $total_amt=$fee_amount-$paid_amount; 
                  
                  
                    
            //      if((in_array($fee_name,$fee_valid_array)==true && $academic_year_ref==$stu_academic_year && $academic_batch_ref==$stu_batch) || in_array($fee_name,$fee_valid_array)==false){
                      
                 
                  if( in_array($fee_name,$fee_valid_array)==true &&  $total_fee_pending>0){
                     //   echo "if ";
                        $final_fee_data.=' <tr '.$row_color.'   height="30" '.$hidden_row.'> <td class="academic_fee_type">'.$final_fee_name_details[$fee_name].' </td> <td class="academic_fee_amount"  align="right">'.$fee_amount1.($fee_amount!=$fee_amount1?'<small style="color:#ccc;"> (<del>'.($fee_amount1-$fee_amount).'</del>)</small>':'').'</td> <td class="academic_fee_amount"  align="right">'.$total_amt.'</td> <td class="academic_fee_amount text-danger"   >To Pay, clear above dues</td> </tr>'; 

                    }
                    else{
                   //     echo "else";
                   
                  
                   
                    $total_fee_pending+=$total_amt;
                    $final_fee_data.=' <tr '.$row_color.' height="30" '.$hidden_row.'> <td height="25" class="academic_fee_type">  <input type="checkbox" name="fee_paid['.$fee_counter.']" id="fee_paid['.$fee_counter.']" value="1" onclick="call_fee_total('.$ref_fee_type.')" checked style="display:none;"/> <input type="hidden" name="fee_class_year['.$fee_counter.']" id="fee_class_year['.$fee_counter.']" value="'.$f_class_year.'" /> <input type="hidden" name="fee_academic_year['.$fee_counter.']" id="fee_academic_year['.$fee_counter.']" value="'.$stu_academic_year.'" /><input type="hidden" name="fee_academic_batch['.$fee_counter.']" id="fee_academic_batch['.$fee_counter.']" value="'.$stu_batch.'" /> <input type="hidden" name="fee_id['.$fee_counter.']" id="fee_id['.$fee_counter.']" value="'.$fee_id.'" /> <input type="hidden" name="fee_type['.$fee_counter.']" id="fee_type['.$fee_counter.']" value="'.$ref_fee_type.'" /> <input type="hidden" name="payment_no['.$fee_counter.']" id="payment_no['.$fee_counter.']" value="'.(++$payment_no).'" /> <input type="hidden" name="fee_name['.$fee_counter.']" id="fee_name['.$fee_counter.']" value="'.$fee_name.'" /> <label for="fee_paid['.$fee_counter.']" class="label-fill">'.$final_fee_name_details[$fee_name].' <small> - <strong>'.convertNYear($stu_class,$ref_course_name).'</strong> | '.$stu_academic_year.' | '.ucwords($stu_batch).'</small> </label></td> <td class="academic_fee_type"><label for="fee_paid['.$fee_counter.']" class="label-fill">'.IND_money_format($fee_amount1).($fee_amount!=$fee_amount1?'<small style="color:#ccc;"> (<del>'.IND_money_format($fee_amount1-$fee_amount).'</del>)</small>':'').' <input type="hidden" name="tfee_amount['.$fee_counter.']" id="tfee_amount['.$fee_counter.']" value="'.$fee_amount.'" /></td> <td class="academic_fee_amount" align="right"><label for="fee_paid['.$fee_counter.']" class="label-fill">'.IND_money_format($total_amt).'</label> <input type="hidden" name="balance_amount['.$fee_counter.']" id="balance_amount['.$fee_counter.']" value="'.$total_amt.'" /> <input type="hidden" name="fee_fine['.$fee_counter.']" id="fee_fine['.$fee_counter.']" value="'.$total_fee_fine.'" /></td> <td class="academic_fee_amount" align="right"> <input type="text" class="form-control text-right" name="fee_amount['.$fee_counter.']" id="fee_amount['.$fee_counter.']"  onkeyup="validatenumber(this); call_fee_total('.$ref_fee_type.');" size="15" autocomplete="off"/>  </td> </tr>';
                    $fee_counter++; 
                    }
                //  }
                }
                else if($academic_year_ref==$stu_academic_year)
                { 
                    $final_fee_data.=' <tr '.$row_color.' title="'.$paid_date_1.'" height="30" '.$hidden_row.'> <td class="academic_fee_type" style="text-decoration:line-through; color:#009933;">'.$final_fee_name_details[$fee_name].' </td> <td class="academic_fee_amount"  align="right" style="text-decoration:line-through;">'.$fee_amount1.($fee_amount!=$fee_amount1?'<small style="color:#ccc;"> (<del>'.($fee_amount1-$fee_amount).'</del>)</small>':'').'</td> <td class="academic_fee_amount"  align="right" style="text-decoration:line-through;">0</td> <td class="academic_fee_amount"  align="right" style="text-decoration:line-through;">0</td> </tr>'; 
                }
                }
                }

                if($final_fee_data) 
                    $form_data.=$final_fee_data;  

                }
                }
                }

                if($form_data)
                {
              
                    $ref_fee_details.=' <tr> <td colspan="4"  valign="middle" height="30" style="padding:0px;" bgcolor="#DDD"> <h4 style="padding:0px; margin:5px 5px 0px">'.$fee_type_str.'</h4> <input name="receipt_no" type="hidden" class="form-control" id="receipt_no"    size="7" maxlength="30"   value="'.$ref_receipt_no.'" readonly="true" /> <input type="hidden" name="total_amount_'.$ref_fee_type.'" id="total_amount_'.$ref_fee_type.'"   onkeyup="validateamount(this)"  value="'.$ftype_gtotal_amount.'" /> <input type="hidden" name="total_fee_amount_'.$ref_fee_type.'" id="total_fee_amount_'.$ref_fee_type.'" onkeyup="validateamount(this)"  value="'.$ftype_total_amount.'"/> <input type="hidden" name="fine_amount_'.$ref_fee_type.'" id="fine_amount_'.$ref_fee_type.'"  onkeyup="validateamount(this);  call_fee_total('.$ref_fee_type.');"  value="'.$ftype_fine_amount.'"/> <input type="hidden" name="discount_amount_'.$ref_fee_type.'"  id="discount_amount_'.$ref_fee_type.'"  onkeyup="validateamount(this); call_fee_total('.$ref_fee_type.')"  value="'.$ftype_concession_amount.'"/> <span class="event_title" id="discount_flag_'.$ref_fee_type.'" style="display:none;" ></span> <span id="discount_flag_1_'.$ref_fee_type.'" style="display:none;" ><textarea name="discount_details_'.$ref_fee_type.'" id="discount_details_'.$ref_fee_type.'">'.$ftype_concession_details.'</textarea></span> </td></tr> '.$form_data; 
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
                ?> <div class="form-group "> <div class="col-sm-6"> <?PHP if($student_name) { echo '<h3 class="student_name">'.$student_name.'</h3> <p> '.$register_no .' | '.$current_year_ref.' '.$degree_name.' '.$department_name.$section_name; } if($register_no && file_exists('../files/student_idcard/'.$register_no.'.png')) { echo '<img src="thumb.php?src=student_idcard/'.$register_no.'.png&sflg=1&size=100X120" style="margin-top: -40px; background:#FFF; float:right; margin-right: 40px; position: relative;" />';  } 	?> </div>  </div> <?PHP if($ref_fee_details) { echo '  <div class="form-group"  > <div class="col-sm-7"> '.$ref_fee_details.' <tr> <td colspan="3"  valign="top"  bgcolor="#F4F4F4" class="text-right">Sub Total </td><td class="text-right" bgcolor="#F4F4F4"><strong id="sub_total_amounts_str">0</strong></td></tr> <tr> <td colspan="3"  valign="top"  bgcolor="#F4F4F4" class="text-right">Fine </td><td class="text-right" bgcolor="#F4F4F4"><strong id="total_fine_amounts_str">0</strong></td></tr> <tr> <td colspan="3"  valign="top"  bgcolor="#F4F4F4" class="text-right"> Total <input type="hidden" name="total_amounts" id="total_amounts" class="form-control fee_total_amount" onkeyup="validateamount(this)"   /> </td><td class="text-right" bgcolor="#F4F4F4"><strong id="total_amounts_str">0</strong></td></tr> </table> </div> <div class="form-group"> <div class="col-sm-7 text-right"> <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Submit">Make Payment</button> &nbsp; &nbsp; &nbsp; &nbsp; <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" /> </div> </div>'; } } ?> </form>
                
                  </div>

 
             </div>

             </div>
             </div>
             </div>
             <?PHP  echo $report ?>
             </div></div>
                   </section>
             </div>

           </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP 
    

     echo $basic_js_details_array['basic'];?>
      <script src="student_fee_add.min.js?v=2" type="text/javascript"></script>

  </body>
</html>
