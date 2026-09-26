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
 
    //////Examination Fees hidden    AND B.id!=10

    $sql_t="SELECT DISTINCT(A.fee_type), B.fee_id, B.fee_type from fee_name_master AS A INNER JOIN fee_type_master AS B ON A.fee_type=B.id WHERE A.del=1 AND B.id!=10 AND A.course_id='$course_id' $academic_search_string1  ORDER BY  B.fee_order ASC,  A.fee_order ASC";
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
    $sql="SELECT * from fee_name_master WHERE del=1  AND course_id='$course_id' AND fee_type='$ref_fee_type' $academic_search_string $academic_filter_str $room_fee_string ORDER BY class_year ASC, fee_order ASC";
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

$final_fee_data.='<strong>'.convertNYear($stu_class,$ref_course_name).' Year</strong> : '.$final_fee_name_details[$fee_name].': '.IND_money_format($total_amt).'<br>';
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
      $ref_fee_details.='
Late Fee Penalty: '.IND_money_format($final_fine_amt).'<br>'; 
      $final_total_amt+=$final_fine_amt;
          $fee_counter++;
          $due_date=date('d-m-Y',$final_due_date);
      }
      if($fee_counter>1)
      $ref_fee_details.='----------------------------------------------------<br><strong>Total: '.IND_money_format($final_total_amt).'</strong>'; 
  }
    
    return $ref_fee_details;
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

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
            $from_address_string="";
            
    		$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
    		$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    		$row_c_academic=mysqli_fetch_array($result_c_academic);
    		$banner_image=$row_c_academic['banner_image'];
    		$banner_image_small="<img src='img/global_images/$banner_image'  width='300'  />";
    		$banner_image="<img src='files/certificate/apdch_letter_header.png'  height='90'  />";
              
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
                
            $sql_mob=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, A.uregister_no, A.register_no, A.student_name, A.student_initial, A.student_gender, A.father_mobile_1,A.c_door_no, A.c_street, A.c_post, A.c_taluk, A.c_district, A.c_state, A.c_pincode,A.father_name,A.father_title,A.student_title FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND B.del=1 AND A.course_id='$c_id' AND A.mobile_no!='' AND (A.releaving_date >'$current_date' OR A.releaving_date='0000-00-00') AND B.course_id='$c_id' AND B.academic_year='$acd_year'  AND B.current_year='$i' AND B.academic_type='regular'");
            $swhats=0;
            while(($row_stu=mysqli_fetch_array($sql_mob))!=false)
            {
         //       $att_header=array();
        //  $att_header[0]='Fee Reminder';
       //  $att_header[1]=$from_date_ref.' to '.$to_date_ref;
      //    callPrintHeader($att_header,'1');
              
              
                $register_no=$row_stu['register_no'];
                $uregister_no=$row_stu['uregister_no'];
                $student_name=$row_stu['student_name'];
                $student_initial=$row_stu['student_initial'];
                $student_title=$row_stu['student_title'];
                $student_id=$row_stu['id'];
                $student_genter=$row_stu['student_gender'];
                $student_father_mobile=$row_stu['father_mobile_1'];
                if($ref_course_name=='U.G')
                $student_name=trim(stripslashes($student_name.' '.$student_initial));
                else
                $student_name=trim(stripslashes($student_title.' '.$student_name.' '.$student_initial));
                
                
                    $c_door_no=$row_stu['c_door_no'];
    $c_street=$row_stu['c_street'];
    $c_post=$row_stu['c_post'];
    $c_taluk=$row_stu['c_taluk'];
    $c_district=$row_stu['c_district'];
    $c_state=$row_stu['c_state'];
    $c_pincode=$row_stu['c_pincode'];
    $father_name=$row_stu['father_name'];
    $father_title=$row_stu['father_title'];
    
    
    if($father_title)$father_title.='. ';
    $father_name=trim(addslashes($father_title.' '.strtoupper(strtolower($father_name))));
    if($student_father_mobile)
     $u_father_mobile_1="<br>M: ".$student_father_mobile;
    
                
                
    if(substr(trim($c_door_no),-1)==',') $c_door_no=substr(trim($c_door_no),0,-1);
    if(substr(trim($c_street),-1)==',') $c_street=substr(trim($c_street),0,-1);
    if(substr(trim($c_post),-1)==',') $c_post=substr(trim($c_post),0,-1);
    if(substr(trim($c_taluk),-1)==',') $c_taluk=substr(trim($c_taluk),0,-1);
    if(substr(trim($c_district),-1)==',') $c_district=substr(trim($c_district),0,-1);
    if(substr(trim($c_state),-1)==',') $c_state=substr(trim($c_state),0,-1);
    if(substr(trim($c_pincode),-1)==',') $c_pincode=substr(trim($c_pincode),0,-1);

    $caddress='';
    $schar_remove=array('-',',','.','--');
    if(trim($c_door_no) && in_array(trim($c_door_no),$schar_remove)==false) $caddress.=trim($c_door_no).', ';
    if(trim($c_street) && in_array(trim($c_street),$schar_remove)==false)  $caddress.=trim($c_street).', ';
    if(trim($c_post) && in_array(trim($c_post),$schar_remove)==false) $caddress.=($caddress?'<br>':'').trim($c_post).', ';
    if(trim($c_taluk) && in_array(trim($c_taluk),$schar_remove)==false) $caddress.=($caddress && trim($c_post)==''?'<br>':'').trim($c_taluk).', ';
    if(trim($c_district) && in_array(trim($c_district),$schar_remove)==false) $caddress.=($caddress?'<br>':'').trim($c_district).', ';
    if(trim($c_state) && in_array(trim($c_state),$schar_remove)==false) $caddress.=($caddress && trim($c_district)==''?'<br>':'').trim($c_state).', ';
    if(trim($c_pincode) && in_array(trim($c_pincode),$schar_remove)==false) $caddress.=trim($c_pincode).', ';
    if($caddress)
    $caddress=substr($caddress,0,-2).'.';

                
                if($student_father_mobile){  
                    $pending_amt=feePendingAmount($register_no,$current_date,$academic_year_array,$other_data); 
                    if($pending_amt){    
                        $gender_str='son/daughter';
                        if(strtolower($student_genter)=='male')
                        {
                            $f_relation='S/o';
                            $f_gstr='his';
                            $f_gstr1='he';
                            $f_gstr2='Gents';
                            $gender_str='son';
                        }
                        else if(strtolower($student_genter)=='female')      
                        {
                            $gender_str='daughter';
                            $f_relation='D/o';
                            $f_gstr='her';
                            $f_gstr1='he/she';
                        }
                        
            $address_details='<strong>'.$student_name.', '.convertNYear($i,$ref_course_name).' Year</strong><br>'.$f_relation.' '.stripslashes($father_name).$caddress.$u_father_mobile_1;
            
            
        $from_address_string='<tr>
      <td style="padding-top:40px;" width="50%" align="left" colspan="2">To<p class="from_address" style="padding-left: 15px;"><strong>'.$student_name.', <strong style="white-space:nowrap;">'.convertNYear($i,$ref_course_name).' Year</strong></br>'.$f_relation.' '.stripslashes($father_name).'</strong></br>'.strtoupper(strtolower($caddress)).'</p></td>
     </tr>'; 
                        
$template_id='1207162977944434989';
$sms_message_text='Dear Parent, 
Your '.$gender_str.' '.$student_name.', 
Fee Pending details 
'.$pending_amt.'. 
If paid, please check with your student portal.
 -APDCH';

                        $final_sms_content_details.='
                        <input type="hidden" name="s_mobile[]" id="s_mobile_'.$swhats.'" value="'.$student_father_mobile.'">
                        <textarea style="display:none;"  name="s_message[]" name="s_message_'.$swhats.'">'.urlencode($sms_message_text).'</textarea>
                        ';

                        $total_sms_template['mobile'][]=$student_father_mobile;
////$letter_date=date('d-m-Y',$current_date);

                        $sms_sample_report.='</br><div id="total_con" style="    page-break-after: always;">
                        <table class="header_table" border="0" cellpadding="0" cellspacing="0" height="96" width="100%">
    	    <tr>
    	      <td align="left" height="95"  width="50%">'.$banner_image.'</td>

    	      <td nowrap="nowrap" valign="middle" width="50%"><div class="promote_card" style="font-size:25px;background-color: #ffff;">Fee Reminder</div></td>
    	    </tr>
    	  </table><table style="padding:25px;" border="0" cellpadding="0" cellspacing="0" width="100%">
<tbody>
<tr>
<td valign="top">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody>
    <tr>
    <td width="50%" align="left">
    <p class="date_name">Ref: APDC&H/Fee-Rem/'.$r_academic_year.'/FRL'.$register_no.' </p></td>
    <td width="50%" align="right"><p class="date_name" >Date  &nbsp;: '.date('d M Y',strtotime($current_date)).' </p></td>
    </tr>
    
    </tbody></table>
</td>
</tr>

<tr>
<td style="padding-top:40px;height:530px;border-bottom: dashed 1px #333;" valign="top">

        <table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody>
        <tr>
        <td ><p>Dear Parent</p><p style="line-height: 25px;text-align: justify;">This is to inform that <strong style="white-space:nowrap;">'.$student_name.'</strong>, who is pursing '.$f_gstr.' <strong style="white-space:nowrap;">'.$degree_name.$department_name.'</strong> degree programme in our institution, has an outstanding fees amount as follows.</p><p style="padding-left: 100px;">'.$pending_amt.'</p><br>
        </td>
        </tr>
        <tr>
        <td>We request you to pay the Outstanding fees at the earliest to avoid any additional late fees.</td>
        </tbody></table>
        <table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
    <td width="33.3%" height="90" align="left"  valign="bottom" class="sign_name">Copy to:-<br>1.Student File</td>
    <td width="33.3%"  align="center" valign="bottom">'.$barcode_image.'</td>
    <td width="33.3%" align="center" valign="bottom"><p class="sign_name"><img src="files/certificate/sign/vs_principal_ sign_withseal.png" style="    height: 130px;" /></p></td>
    </tr>
    </tbody></table>
</td>
</tr>

</tbody></table>
<div class="pfooter">
<table width="100%" cellspacing="0" cellpadding="0" border="0" align="center">
<tbody>
<tr>
<td style="padding-left:23px;" width="45%" valign="top" align="left">
<div class="title_div" style=" margin-top:50px; padding:0px;">
<p class="top_heading">FEE REMINDER</p>
</div>




<div style=" margin-top:100px; width:100%; float:left;">
<p class="footer_company"><strong>From<br>Adhiparasakthi Dental College &amp; Hospital</strong>
<br>GST Road, Melmaruvathur - 603319.
<br>Ph: 044 - 2752 8082 &amp; 83.<br>https://www.apdch.edu.in</p>
</div>
</td>
<td width="55%" valign="top" align="left">
<table width="100%" border="0">
<tbody><tr>
<td height="50"><div style=" margin:30px 30px 0 0; float:right; border:dashed 1px #999; width:55px; height:65px; line-height:65px; font-size:11px; color:#999; text-align:center;"> Stamp </div></td>
</tr>
<tr>
<td align="center"> </td>
</tr>
<tr>
<td>&nbsp;</td>
</tr>
<tr>
<td>
<div style=" margin-top:10px;">
<p class="student_address"><strong>To</strong><br>'.$address_details.'</p></div></td>
</tr>
</tbody></table></td>
</tr> <tr>
<td colspan="2" style="padding-left:23px;" valign="top" align="left">
<p class="footer_message"> Knowledge coming from experience is more important than knowledge coming from education alone. - "AMMA"</p></td>
</tr>
</tbody>
</table>
</div>
</div>

';
                        if($sms_template_format==''){
                            $total_sms_template['message']=urlencode($sms_message_text);
                            $sms_template_format=nl2br($sms_message_text);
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
 
$template_id='1207162977944434989';
$sms_message_text='Dear Parent, 
Your '.$gender_str.' '.$student_name.', 
Fee Pending details 
'.$pending_amt.'. 
If paid, please check with your student portal.
 -APDCH';
                            $final_sms_content_details.='
                            <input type="hidden" name="s_mobile[]" value="'.$student_father_mobile.'">
                            <textarea style="display:none;"  name="s_message[]">'.urlencode($sms_message_text).'</textarea>
                            ';

                            $total_sms_template['mobile'][]=$student_father_mobile;

                            $sms_sample_report.='<tr><td>'.($register_no).'</br>'.$student_name.'</td></tr>';
                            if($sms_template_format==''){
                                $total_sms_template['message']=urlencode($sms_message_text);
                                $sms_template_format=nl2br($sms_message_text);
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
          <div class="col-sm-2">
              <button name="Go" id="Go" type="submit" class="btn btn-info" value="Go">Go</button>
         <!--   <input name="Go" id="Go" type="submit" class="btn btn-info" value="Go" /> -->
          </div>
          <?PHP
        if($_POST['Go']=='Go' && $group_total_mobile_no )
        { ?>
        <div class="col-sm-3">
      <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('fee_report_span','0','fee_style_id')" /></div>
          <?PHP


          
        }
        ?>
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
          
      if($final_sms_content_details!=''){ ?>
     <div id="report_span"></div>
     
     <div class="form-group " id="generate_btn" >
       <label  class="control-label col-sm-2"> </label>
      
        
        <div class="col-sm-12" id="fee_report_span" style="display:none;">
            <?PHP echo $sms_sample_report ?>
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
  <textarea id="fee_style_id" style="display:none;"><?PHP $style_txt="<link href='css/result.css?v=1' rel='stylesheet' type='text/css' /><style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 100%; }
  .att_vtext{
    -webkit-transform-origin: 100% 100%;
    -webkit-transform: rotate(270deg);
    -moz-transform: rotate(270deg);
    -o-transform: rotate(270deg);
    width: 5px;
    height: 7px;
    font-size:10px;
  }
      #total {
    height: 1300px;
    width: 780px;	
    padding-top: 25px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
    #total_con {	height: 1072px;	width: 733px;	padding-top: 10px;	padding-right: 25px;	padding-bottom: 0px;	padding-left: 35px;}
  .att_report_span table { background: #FFF;  }
  .progress-striped{ height:25px; margin-bottom: 3px;}
  .promote_card {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 20px;
    background-color: #DBDBDB;
    color: #000000;
    padding: 1px;
    text-align: right;
    font-weight: bold;
    text-transform: uppercase;
}
</style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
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
     var obj = JSON.parse(responseText); 
     if(obj[0]==1)
     generateAttendance(0);
     else
     $('#report_span').html("<div class='alert alert-success fade in' id='f_status'><button data-dismiss='alert' class='close close-sm' type='button'><i class='icon-remove'></i> </button><strong>Error!</strong> Please try again...</div>");
     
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
     var obj = JSON.parse(responseText); 
    alert(obj[0]);
     }
   }); 
 }
 </script>


  </body>
</html>
