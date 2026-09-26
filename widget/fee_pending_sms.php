<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']!='POST')
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
$exam_name_ref=$_POST['exam_name'];
$course_name_ref=$_POST['course_name'];

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];


function feePendingAmount($admission_no,$paid_date_ref,$academic_year_array,$other_data){
    
    $final_fee_name_details=$other_data['fee']; 
    $fee_scholar_array=$other_data['scholar']; 
    $default_bank=$other_data['d_bank']; 
    $fee_bank_details=$other_data['bank'];
    
    $ref_fee_details='';
    $final_fine_amt=0;
    $final_due_date='';
    $final_total_amt=0;
    $paid_date_ref=strtotime($paid_date_ref); 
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
    $room_query="SELECT A.room_id, C.block_id, A.room_type FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id  where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$st_id'  AND (B.to_month>='$generated_date' OR B.to_month='0000-00-00') " ;
    $room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
    $room_rows = mysqli_fetch_array($room_result);
    $room_id = $room_rows[0];
    $block_id = $room_rows[1];
    $r_type = $room_rows[2];
    
    if($r_type=='55'){
$room_fee_string=" AND (fee_name NOT IN ('8','24','25'))"; }
else if($r_type=='56'){
$room_fee_string=" AND (fee_name NOT IN ('23','24','25'))"; }
else if($r_type=='57'){
$room_fee_string=" AND (fee_name NOT IN ('8','24','23'))"; }
else if($r_type=='58'){
$room_fee_string=" AND (fee_name NOT IN ('8','23','25'))"; }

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
    $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
    if($ref_course_name=='U.G'){
    $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$ref_course_name]['additional']."' AND academic_batch='additional'))";  
    } 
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
        $stu_ac_type=$row_academic['academic_type'];
        $stu_ac_batch=$row_academic['academic_batch'];

        $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_scholarship WHERE del=1 AND course_id='$course_id' AND academic_year='$stu_academic_year' AND academic_batch='$stu_ac_batch' AND current_year='$stu_class' AND s_id='$st_id' "));  
        $sc_fee_amount[$stu_academic_year][$stu_class][$stu_ac_batch]['amt']+=$sql_tsub[0];
        $sc_fee_amount[$stu_academic_year][$stu_class][$stu_ac_batch]['amt1']+=$sql_tsub[0];

        $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_dme WHERE del=1 AND course_id='$course_id' AND academic_year='$stu_academic_year' AND academic_batch='$stu_ac_batch' AND current_year='$stu_class' AND s_id='$st_id' "));  
        if($sql_tsub[0]==0 && $stu_tf_amount>0 && $stu_class==1 && $stu_ac_batch='regular') 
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
 
    ////AND B.id!=10  Examination fees hidden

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

    $final_fee_data=''; 
    $academic_filter_str=" AND (admission_year='$admission_year' AND class_year='$stu_class' AND (academic_type='".$stu_ac_type."' OR  academic_type LIKE '".$stu_ac_type.",%' OR  academic_type LIKE '%,".$stu_ac_type."' OR academic_type LIKE '%,".$stu_ac_type.",%' ))";	
    $sql="SELECT * from fee_name_master WHERE del=1  AND course_id='$course_id' AND fee_type='$ref_fee_type' $academic_search_string $room_fee_string $academic_filter_str ORDER BY class_year ASC, fee_order ASC";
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

$final_fee_data.=' '.convertNYear($stu_class,$ref_course_name).' Year : '.$final_fee_name_details[$fee_name].': '.$total_amt;
  $final_total_amt+=$total_amt;
if(($final_fine_amt>$total_fee_fine || $final_fine_amt==0) && $total_fee_fine>0){
    $final_due_date=$ref_total_fine_details['start'];
    $final_fine_amt=$total_fee_fine;
} 


           $fee_counter++; 

    } 
    }
    }

    if($final_fee_data) 
        $ref_fee_details.=$final_fee_data;  

    }
    }
    }

     
    } 
    } 
    }
  if($ref_fee_details){
      if($final_fine_amt>0){
          $due_date=date('d-m-Y',$final_due_date);
      $ref_fee_details.="\n Fine: $final_fine_amt \n Due Date: $due_date "; 
      $final_total_amt+=$final_fine_amt;
          $fee_counter++;
      }
      if($fee_counter>1)
      $ref_fee_details.="\n Total: $final_total_amt"; 
  }
    
    return $ref_fee_details;
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 100%; }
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


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
<div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="modal-header">
                  <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                  <h4 class="modal-title">Confirm</h4>
              </div>
              <div class="modal-body">

                  Are you sure to send SMS...

              </div>
              <div class="modal-footer">
                  <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
				  <button type="button" name="Submit" value="Generate" class="btn btn-lg btn-danger" onclick="sendExamMark()">Send SMS</button>
              </div>
          </div>
      </div>
  </div>
                              
      <section class="panel">
       <div class="panel-body">
       <div class="form">
        <div class="form-group ">
          <label for="group_title" class="control-label col-sm-2">Class <span class="text-danger" >*</span></label>
          <div class="col-sm-3">
            <?PHP
       
            $student_regno=array();
            $student_total_marks=array();
            $counter=0;
            $sms_sample_report='';
            $total_sms_template=array();
            $current_date=date('Y-m-d');  
              
            if(sizeof($_POST['search_course'])>0){  
                $final_fee_name_details=array(); 
                $fee_scholar_array=array();
                $sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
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
                    $acc_no=$rows['cbi_acc_no']; 
                    $fee_bank_details[$id]['name']=stripslashes($bank_name); 
                    $fee_bank_details[$id]['ptxt']=stripslashes($bank_ptxt); 
                    $fee_bank_details[$id]['acc_no']=stripslashes($acc_no); 
                    if($default_bank=='')$default_bank=$id;
                } 
                $other_data['fee']=$final_fee_name_details; 
                $other_data['scholar']=$fee_scholar_array; 
                $other_data['d_bank']=$default_bank; 
                $other_data['bank']=$fee_bank_details; 
            }
              

            $final_result_details.=' 
            <select name="search_course[]" id="search_course" class="form-control multiple_select"  multiple="multiple">'; 
            $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1  ORDER BY c_order ASC';
            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
            while(($row_section=mysqli_fetch_array($result_section))!=false)
            {
            $c_id=$row_section['id'];
            $ref_course_name=$row_section['course_name'];
            $full_part_time=$row_section['full_part_time'];
            $degree_name=$row_section['degree_name'];
            $degree_short_name=$row_section['degree_short_name'];
            $department_name=$row_section['department_name'];
            $department_short_name=$row_section['department_short_name'];
            $year_of_start=$row_section['year_of_start'];
            $course_duration=$row_section['course_duration'];
            if($full_part_time=='Full Time')
            $full_part_time='FT';
            else
            $full_part_time='PT';
            $degree_name=stripslashes($degree_name);
            $course_duration=stripslashes($course_duration);
            $department_name=stripslashes($department_name);
            $full_part_time=stripslashes($full_part_time);
            if(trim($department_name)!='' && trim($department_name)!='-')
            $department_name=' - '.$department_name;
            else
            $department_name='';
            $acd_year=$academic_year_array[$ref_course_name]['regular'];
            $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Regular">';
            for($i=1;$i<=$course_duration;$i++)
            {
            $ac_year=convertNYear($i,$ref_course_name);
                
            
                
            if(in_array($c_id.'___'.$acd_year.'___'.$i.'___regular',$_POST['search_course'])==true){
            $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___regular" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
                
            $sql_mob=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, A.uregister_no, A.register_no, A.student_name, A.student_initial, A.student_gender, A.father_mobile_1 FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND A.course_id='$c_id' AND A.mobile_no!='' AND (A.releaving_date >'$current_date' OR A.releaving_date='0000-00-00') AND B.course_id='$c_id' AND B.academic_year='$acd_year'  AND B.current_year='$i' AND B.academic_type='regular'");
            $swhats=0;
            while(($row_stu=mysqli_fetch_array($sql_mob))!=false)
            {
                $register_no=$row_stu['register_no'];
                $uregister_no=$row_stu['uregister_no'];
                $student_name=$row_stu['student_name'];
                $student_initial=$row_stu['student_initial'];
                $student_id=$row_stu['id'];
                $student_genter=$row_stu['student_gender'];
                $student_father_mobile=$row_stu['father_mobile_1'];
                $student_name=trim(stripslashes($student_name.' '.$student_initial));
                if($student_father_mobile){  
                    $pending_amt=feePendingAmount($register_no,$current_date,$academic_year_array,$other_data); 
                    if($pending_amt){    
                        $gender_str='son/daughter';
                        if(strtolower($student_genter)=='male')
                        $gender_str='son';
                        else if(strtolower($student_genter)=='female')
                        $gender_str='daughter';
$template_id='fee_pending_sms';
//$sms_message_text='Dear Parent, Your '.$gender_str.' '.$student_name.', Fee Pending details '.$pending_amt.'. If paid, please check with your student portal.-APDCH ';
$sms_message_text=array($gender_str,$student_name,$pending_amt);
                        $final_sms_content_details.='
                        <input type="hidden" name="s_mobile[]" id="s_mobile_'.$swhats.'" value="'.$student_father_mobile.'">
                        <textarea style="display:none;"  name="s_message[]" name="s_message_'.$swhats.'">'.urlencode($sms_message_text).'</textarea>
                        ';

                        $total_sms_template['mobile'][]=$student_father_mobile;

                        $sms_sample_report.='<tr><td>'.($register_no).'</td><td>'.($student_father_mobile).'</td><td>'.$sms_message_text.'</td><td><a href="https://wa.me/91'.$student_father_mobile.'?text='.urlencode($sms_message_text).'" target="_blank"><button class="btn btn-lg btn-whatsapp" name="Submit" id="but_'.$swhats.'" type="button" >Send Whatsapp</button></a></td></tr>';
                        if($sms_template_format==''){
                            //$total_sms_template['message']=urlencode($sms_message_text);
                            $total_sms_template['message']=$sms_message_text;
                            //$sms_template_format=nl2br($sms_message_text);
                        }
                        $group_total_mobile_no++;
                    }
                }
              $swhats++;  
            }
             
            }
            else
            $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___regular"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
            }
            $final_result_details.='</optgroup>';


            if($ref_course_name=='U.G'){
              $acd_year=$academic_year_array[$ref_course_name]['additional'];
              $final_result_details.='<optgroup label="'.$ref_course_name.' | '.$degree_name.$r_section_name.$department_name.' | '.$full_part_time.' | Additional">';
              for($i=1;$i<=$course_duration;$i++)
              {
              $ac_year=convertNYear($i,$ref_course_name);
                
                  
              if(in_array($c_id.'___'.$acd_year.'___'.$i.'___additional',$_POST['search_course'])==true){
              $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___additional" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
                
                
                $sql_mob=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, A.uregister_no, A.register_no, A.student_name, A.student_initial, A.student_gender, A.father_mobile_1 FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND A.course_id='$c_id' AND A.mobile_no!='' AND (A.releaving_date >'$current_date' OR A.releaving_date='0000-00-00') AND B.course_id='$c_id' AND B.academic_year='$acd_year'  AND B.current_year='$i' AND B.academic_type='additional'");
                while(($row_stu=mysqli_fetch_array($sql_mob))!=false)
                {
                    $register_no=$row_stu['register_no'];
            
                    $uregister_no=$row_stu['uregister_no'];
                    $student_name=$row_stu['student_name'];
                    $student_initial=$row_stu['student_initial'];
                    $student_id=$row_stu['id'];
                    $student_genter=$row_stu['student_gender'];
                    $student_father_mobile=$row_stu['father_mobile_1'];
                  
                    $student_name=trim(stripslashes($student_name.' '.$student_initial));
                    if($student_father_mobile){  
                        $pending_amt=feePendingAmount($register_no,$current_date,$academic_year_array,$other_data); 
                        if($pending_amt){    
                            $gender_str='son/daughter';
                            if(strtolower($student_genter)=='male')
                            $gender_str='son';
                            else if(strtolower($student_genter)=='female')
                            $gender_str='daughter';
 
$template_id='fee_pending_sms';
//$sms_message_text='Dear Parent, Your '.$gender_str.' '.$student_name.', Fee Pending details '.$pending_amt.'. If paid, please check with your student portal.-APDCH';
// $sms_message_text=array($gender_str,$student_name,$pending_amt);
$sms_message_text.="$gender_str,$student_name,$pending_amt"."___";

 $total_sms_template['message']=$sms_message_text;
 
                            $final_sms_content_details.='
                            <input type="hidden" name="s_mobile[]" value="'.$student_father_mobile.'">
                            <textarea style="display:none;"  name="s_message[]">'.urlencode($sms_message_text).'</textarea>
                            ';

                            $total_sms_template['mobile'][]=$student_father_mobile;

                            $sms_sample_report.='<tr><td>'.($register_no).'</td><td>'.($student_father_mobile).'</td><td>'.$sms_message_text.'</td><td><a href="https://wa.me/91'.$student_father_mobile.'?text='.urlencode($sms_message_text).'" target="_blank"></a></td></tr>';
                            // <button class="btn btn-lg btn-whatsapp pull-right" name="Submit" id="but_'.$swhats.'" type="button">Send Whatsapp</button>
                            if($sms_template_format==''){
                                 $total_sms_template['message']=$sms_message_text;
                                //$total_sms_template['message']=urlencode($sms_message_text);
                                //$sms_template_format=nl2br($sms_message_text);
                            }
                            $group_total_mobile_no++;
                        }
                    }

                }
              }
              else
              $final_result_details.='<option value="'.$c_id.'___'.$acd_year.'___'.$i.'___additional"> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
              }
              $final_result_details.='</optgroup>';  
            }
            }
              
               
            $final_result_details.='</select> ';
 
            echo $final_result_details;
            ?>
          </div>
          <div class="col-sm-5">
            <input name="Go" id="Go" type="submit" class="btn btn-info" value="Go" />
          </div>
          </div> 
        
         <?PHP
          if($group_total_mobile_no>0)
         {
          
 
        if($final_sms_content_details)
        {
            echo '
            <div class="form-group "  >
            <label  class="control-label col-sm-2">Total No. of Student</label>
            <div class="col-sm-10"><h4>'.($group_total_mobile_no+0).'</h4>
            </div> 
            </div> 
            ';
        }
        else {
            echo '
            <div class="form-group "  >
            <label  class="control-label col-sm-2"> </label>
            <div class="col-sm-10"><p> No data found </p>
            </div> 
            </div> 
            ';
        }
          
      if($final_sms_content_details){ ?>
     <div id="report_span"></div>
     
     <div class="form-group " id="generate_btn" >
       <label  class="control-label col-sm-2"> </label>
       <div class="col-sm-10">
        <a class="btn btn-lg btn-danger" data-toggle="modal" href="#myModal2" >Send SMS</a>
      <br> <br>
        </div>
        
        <div class="col-sm-10" style="display:none;">
            <table class="table table-bordered"><?PHP echo $sms_sample_report ?></table>
        </div>
     </div>

     
<div class="form-group" id="process_container" style="display:none;">
           <label  class="control-label col-sm-2"> </label>
           <div class="col-sm-6" id="gen-container">
              <div class="progress progress-striped active progress-sm">
                <div id="progress_counter" class="progress-bar progress-bar-success" role="progressbar" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100" style=" width: 1%" > </div>
                </div>
                <p  id="gen-text">0/0 SMS Sended...</p>
           </div>
</div>

             <?PHP } ?>


     <?PHP }
           ?>
<?PHP   echo $report ?>
  </div>
  </div>
  </section>
   </form>
     </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<?PHP echo $final_sms_content_details;

echo '
<textarea style="display:none;"  id="s_moblie_tmp">'.implode(',',$total_sms_template['mobile']).'</textarea>
<textarea style="display:none;"  id="s_message_tmp">'.$total_sms_template['message'].'</textarea>
';
 

?>
 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
 <script>
     $(document).ready(function() {$('.multiple_select').change(function(){}).multipleSelect({filter: true});  });
     
 function sendExamMark(){
     var s_moblie_tmp=$('#s_moblie_tmp').val();
     var s_message_tmp=$('#s_message_tmp').val();
  $.ajax({
  type:"GET",
  url:"exam_sms_more.php?s_mobile="+s_moblie_tmp+"&s_message="+s_message_tmp+"&flag=3",
  cache:false,
  success:function(responseText)
     {
        //  console.log(typeof responseText);
        // console.log('hi');var db = JSON.stringify(responseText);
     var obj = JSON.parse(responseText); 
    // const length=obj.length;
    //  console.log(length);
     if(obj[0]=='1')
     {
        //   console.log('hi1');
        generateAttendance(0);
       
     }
     
     else
     {
         $('#report_span').html("<div class='alert alert-success fade in' id='f_status'><button data-dismiss='alert' class='close close-sm' type='button'><i class='icon-remove'></i> </button><strong>Error!</strong> Please try again...</div>"); 
     }
    
     
     }
  });

   
 }
 function generateAttendance(i)
 {
    $("#myModal2").modal("hide");
    $('#generate_btn').css('display','none');
    $('#process_container').css('display','block');
    $('#report_span').html("");

   var s_mobile=document.getElementsByName('s_mobile[]');
   var s_message=document.getElementsByName('s_message[]');
   var slength=s_mobile.length;
   var precentage=0;
   $('#gen-text').html(i+' of '+slength+' SMS Sent...');
   if(slength>0)
   {
     var sid=i;
     if(sid==0)
     sid=0.5;
   $('#progress_counter').css('width',parseInt((sid/slength)*100)+'%');
   }
   if(i<slength && s_mobile[i].value && s_message[i].value){
   $.ajax({
   type:"GET",
   url:"exam_sms_more.php?s_mobile="+s_mobile[i].value+"&s_message="+s_message[i].value+"&flag=1",
   cache:false,
   success:function(responseText)
     {
     var obj = JSON.parse(responseText);
     precentage=parseInt(i/slength);
     generateAttendance(i+1);
     }
   });
 }
 else if (i<slength && (s_mobile[i].value=='' || s_message[i].value=='')) {
   generateAttendance(i+1);
 }
 else {
      $('#report_span').html("<div class='alert alert-success fade in' id='f_status'><button data-dismiss='alert' class='close close-sm' type='button'><i class='icon-remove'></i> </button><strong>Success!</strong> "+i+" SMS Sent...</div>");
      $('#generate_btn').css('display','block');
      $('#process_container').css('display','none');
 }
 }
 function SendWhatsApp(cid){
   var s_mobile=document.getElementsByName('s_mobile_'+cid);
   var s_message=document.getElementsByName('s_message_'+cid);   
       $.ajax({
   type:"GET",
   url:"exam_sms_more.php?s_mobile="+s_mobile+"&s_message="+s_message+"&flag=4",
   cache:false,
   success:function(responseText)
     {
     var obj = JSON.parse(responseText);
     //var obj = JSON.parse(responseText); 
    //alert(obj[0]);
     }
   }); 
 }
 </script>


  </body>
</html>
