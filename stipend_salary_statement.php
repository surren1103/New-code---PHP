<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){

$search_category=$_POST['search_category'];
$payroll_month=$_POST['payroll_month'];
$row_per_page=$_POST['row_per_page'];


$mstr=$payroll_month.'___'.implode(',',$search_category).'___'.$row_per_page;
///////////////Update Log////////////////
$log_object=array($url_ref,'Generate','Successful',$mstr,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

}
else {
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
if($row_per_page=='')
$row_per_page=27;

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
    <div class="col-sm-12 student_container2">

      <section class="panel">
      <div class="panel-body">
<div class="form">

  <div class="form-group ">
    <label  class="control-label col-sm-2"> Month </label>
    <div class="col-sm-3">
     <select name="payroll_month" id="payroll_month"  class="form-control" required onchange="this.form.submit()"  >
       <option value="">-Select Month-</option>
     <?PHP
     $payroll_month_ref='';
     $ref_label_details=array();
      $sql_month="SELECT DISTINCT(payroll_month) FROM stipend_payroll_log where del=1 AND payroll_month>='".ATT_MONTH_FROM."' ORDER BY payroll_month DESC";
      $result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_month);
      while(($row_month=mysqli_fetch_array($result_month))!=false)
      {
      $month_start_date=$row_month[0];
      $pmonth_start_date=date('Y-m-d',strtotime($month_start_date));
      if(ATT_MONTH_SHOW=='1')
           $mlabel=date('F Y',strtotime($month_start_date));
      else
      {
           $mlabel=date('F',strtotime($month_start_date."-1 month")).' - '.date('F Y',strtotime($month_start_date));
           if(date('m',strtotime($month_start_date))=='01')
           $mlabel=date('F y',strtotime($month_start_date."-1 month")).' - '.date('F Y',strtotime($month_start_date));
      }
      if($payroll_month==$month_start_date)
      {
        $payroll_month_ref=date('Y-m-d',strtotime($month_start_date));
        echo '<option value = "'.$month_start_date.'"  selected="selected" title="'.$payroll_month_ref.'">'.$mlabel.'</option>';
        $ref_label_details[0]=$mlabel;
      }
      else
      echo '<option value = "'.$month_start_date.'"  >'.$mlabel.'</option>';
      }
      ?>
     </select>


  </div>
  </div>



        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category[]" id="search_category" multiple class="form-control"  required>
          <?PHP
          
          
          $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
        $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
        $row_c_academic=mysqli_fetch_array($result_c_academic);
        $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
        $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
        $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
        
        $ug_ac_year=$row_c_academic['ug_academic_year'];;
        $pg_ac_year=$row_c_academic['pg_academic_year'];
        
        echo '<optgroup label="UG '.$academic_year_array['U.G']['regular'].'" >';
        $ug_option="ug_5_".$ug_ac_year;
        $selected="";
        if(in_array($ug_option,$search_category)==true)
        {
           $selected="selected";
        }
         echo '<option value="'.$ug_option.'" '.$selected.'>CRRI</option>';    
        echo '</optgroup>';
        
        $pg_options_array=array("I Year-PG"=>"pg_1_$pg_ac_year","II Year-PG"=>"pg_2_$pg_ac_year","III Year-PG"=>"pg_3_$pg_ac_year");
        
        echo '<optgroup label="PG '.$academic_year_array['P.G']['regular'].'" >';
        foreach($pg_options_array as $pgy=>$pgv)
        {
           $selected="";
            if(in_array($pgv,$search_category)==true)
            {
               $selected="selected";
            } 
            echo '<option value="'.$pgv.'" '.$selected.'>'.$pgy.'</option>';
        }
        
        // <option value="pg_2_'.$pg_ac_year.'" >II Year-PG</option>
        // <option value="pg_3_'.$pg_ac_year.'" >III Year-PG</option>
        echo '</optgroup>';
        
          
          $generated_cat_list='';
        //   $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > '$payroll_month_ref' OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY B.category_order ASC";
        //   $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
        //   while(($rows_student=mysqli_fetch_array($result_student))!=false)
        //   {
        //   $class_course_id=$rows_student[0];
        //   $class_course_ref=$rows_student[1];


        //   if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  staff_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="'.$class_course_id.'"'))>0)
        //   $generated_cat_list.=" value=='$class_course_id' ||";

        //   if(in_array($class_course_id,$search_category)==true)
        //   echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
        //   else
        //   echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
        //   }

       ?>
       </select>




        </div>
      </div>

      <div class="form-group " >
      <label  class="control-label col-sm-2">
      Row Per Page
      </label>
      <div class="col-sm-1">
               <input name="row_per_page" type="text" class="form-control" value="<?PHP echo $row_per_page ?>" />
       </div>
     </div>



      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-info">Go</button> </div>

        <?PHP
        if($_POST['Submit']=='Generate' && $search_category && $payroll_month_ref)
        { ?>
        <div class="col-sm-3">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id','0')" /></div>
          <?PHP

          $att_header=array();
          $print_setup=callPrintSetup(196);
          $att_header[0]=$print_setup['title'];
          $att_header[1]=$print_setup['sub_title'];
          $att_header[2]=date('F Y',strtotime($payroll_month_ref));
          $g_page_height=$print_setup['home_height'];
          $g_page_height1=$print_setup['inner_height'];

        }
        ?>
      </div>
<?PHP if($payroll_month_ref && $search_category){
    
    $total_row_arr=array();
    $sub_total_arr=array();
    echo '<input name="salary_month" type="hidden" value="'.$payroll_month_ref.'" />';

    

 ?>

     <div class="form-group " >
     <div class="col-sm-12" id="att_report_span">

     <?PHP
	    
         
		
		
          $table_header='
          <p class="header1">'.$print_setup['body_title'].' &nbsp;</p>
          <table class="table-bordered" cellpadding="5" cellspacing="0" width="100%">
          <thead><tr bgcolor="#e7e7e7">
          <th width="20" height="35">#</th>
          <th width="60">Register No</th>
          <th width="200">Student Name</th>
          <th width="50" align="center" class="cls_total_amount">Stipend</th> 
          <th width="50" align="center" class="cls_total_amount">Total</th> 
          <th width="50" align="center" class="cls_total_amount">LOP</th> 
          <th width="50" align="center" class="cls_total_amount">Gross Pay</th> 
          <th width="50" align="center" class="cls_lop_amount">Other Deductions</th>
          <th width="50" align="center" class="cls_lop_amount">T.Deductions</th>
          <th width="50" align="center" class="cls_lop_amount">Net Pay</th>
          </tr></thead><tbody>';
       
          
        

 

    

     
      $total_row=array();
      $sub_total_row=array();
      $table_content_details='';
      $table_content_temp='';
      $g_date_time=date('d-m-Y h:i:s a',strtotime($a_user_dt));
      $g_username=$a_username;


      $att_header['generated_by']='Generated by '.$g_username.' on '.date('d-m-Y',strtotime($g_date_time)).' at '.date('h:i a',strtotime($g_date_time));

$counter=0;
 foreach($search_category as $course)
  {
      
      $course_details=explode('_',$course);
      
      $course_name=$course_details[0];
      $current_year=$course_details[1];
      $course_acyear=$course_details[2];
      
      $search_details_input_list.='<input type="hidden" id="ac_year" value="'.$course_acyear.'" />';
      if($course_name=='ug')
      {
          
          
              $payroll_types=$course;
                $sql_pcal='SELECT * FROM  stipend_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="'.$payroll_types.'"';
                $result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
                $row_pcal=mysqli_fetch_array($result_pcal);
                $p_cal_id=$row_pcal['id'];
                $payroll_complete=$row_pcal['payroll_complete'];
                $payroll_generated_by=$row_pcal['generated_by'];
                $payroll_generated_on=$row_pcal['generated_on'];
            
                if($p_cal_id=='')
                {
                $update_query="INSERT INTO stipend_payroll_log(payroll_type, payroll_month, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES ('$payroll_types', '$payroll_month_ref', '$a_username', '$a_user_dt', '$a_user_ip', '$a_user_dt', '$a_user_ip', '$a_username')";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
                }
                else if($p_cal_id && $payroll_complete==0)
                {
                $update_query="UPDATE stipend_payroll_log SET
                generated_by='".$a_username."',
                generated_on='".$a_user_dt."',
                generated_ip='".$a_user_ip."',
                updated_dt='".$a_user_dt."',
                updated_ip='".$a_user_ip."',
                updated_by='".$a_username."'
                WHERE id='".$p_cal_id."'";
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
                }
              
              
              $course_id_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='U.G' AND del=1"));
              $course_id=$course_id_res[0];
              
              if($payroll_complete==1)
              {
                     $g_date_time=date('d-m-Y h:i:s a',strtotime($payroll_generated_on));
                     $g_username=$payroll_generated_by;
                     $att_header['generated_by']='Generated by '.$g_username.' on '.date('d-m-Y',strtotime($g_date_time)).' at '.date('h:i a',strtotime($g_date_time));
                                
                      $sql_sub='SELECT A.register_no, B.id, B.student_title, B.student_name, B.student_initial, B.admission_date, B.releaving_date, C.total_amount, C.lop_amount,C.basic_pay,C.other_deduction,C.net_pay,C.total_deduction,C.gross_pay FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no INNER JOIN stipend_payroll_tb AS C ON B.id=C.staff_id WHERE A.del=1 AND B.del=1 AND C.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") AND payroll_month="'.$payroll_month_ref.'"  ORDER BY A.academic_year DESC, A.register_no ASC';
                      $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
                      
                      $total_counter=mysqli_num_rows($result_sub);
                     $total_page_counter=ceil($total_counter/$row_per_page);
                     $f_page_counter=1;
                     
                      while(($row_section=mysqli_fetch_array($result_sub))!=false)
                      {
                        //   $sid=trim($row_section[0]);
                          
                          $s_id = $row_section[1];
                         $stu_reg_no=$row_section[0];
                         $name_title=$row_section[2];
                         $student_name=$row_section[3];
                         $student_initial=$row_section[4];
                         $joined_date=$row_section[5];
                         $releaving_date=$row_section[6];
                         $g_total_amount=$row_section[7];
                         $g_lop_amount=$row_section[8];
                         $g_basic_pay=$row_section[9];
                         $g_other_deduction=$row_section[10];
                         $g_net_pay=$row_section[11];
                         $g_total_deduction=$row_section[12];
                         $g_gross_pay=$row_section[13];
                         
                         if(trim($name_title))
                         $name_title.='. ';
                         $student_name=$name_title.trim($student_name.' '.$student_initial);
                         
                          $bgcolor='';
                             $bgcolor1='bgcolor="#F4F4F4"';
                     if($g_net_pay<=0){
                         $bgcolor=' bgcolor="#F97A70" ';
                         $bgcolor1='';
                         $fee_diffstaff[]=$stu_reg_no.' - '.$student_name;
                     }
                         
                          $table_content_temp.='<tr '.$bgcolor.'>
                         <td height="25">'.(++$counter).'</td>
                         <td>'.$stu_reg_no.'</td>
                         <td nowrap class="staff_name">'.$student_name.'</td>
                         <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
                         <td class="text-right">'.IND_money_format("$g_total_amount").'</td>
                         <td class="text-right">'.IND_money_format("$g_lop_amount").'</td>
                         <td class="text-right">'.IND_money_format("$g_gross_pay").'</td>
                         <td class="text-right">'.IND_money_format("$g_other_deduction").'</td>
                         <td class="text-right">'.IND_money_format("$g_total_deduction").'</td>
                         <td class="text-right">'.IND_money_format("$g_net_pay").'</td>
                         </tr>
                         ';
                         
                         $total_row_arr['basic_pay']+=$g_basic_pay;
                         $total_row_arr['total_amount']+=$g_total_amount;
                         $total_row_arr['lop_amount']+=$g_lop_amount;
                         $total_row_arr['gross_pay']+=$g_gross_pay;
                         $total_row_arr['other_deduction']+=$g_other_deduction;
                         $total_row_arr['total_deduction']+=$g_total_deduction;
                         $total_row_arr['net_pay']+=$g_net_pay;
                         
                         
                         $sub_total_arr['basic_pay']+=$g_basic_pay;
                         $sub_total_arr['total_amount']+=$g_total_amount;
                         $sub_total_arr['lop_amount']+=$g_lop_amount;
                         $sub_total_arr['gross_pay']+=$g_gross_pay;
                         $sub_total_arr['other_deduction']+=$g_other_deduction;
                         $sub_total_arr['total_deduction']+=$g_total_deduction;
                         $sub_total_arr['net_pay']+=$g_net_pay;
                         
                         
                         
                         if($counter%$row_per_page==0)
                         {
                
                           $page_break_str='';
                           if($table_content_details)
                           $page_break_str='page-break-before:always; clear:both; ';
                
                           $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
                           </tbody><tfoot>';
                           $g_page_height=$g_page_height1;
                
                		
                          if($total_page_counter==1 && $f_page_counter==1)
                          $table_content_details.=getFooter($sub_total_arr,'Grand Total');
                          else if($total_page_counter>1 && $f_page_counter==1)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total');
                          else if($total_page_counter>1 && $f_page_counter==$total_page_counter)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
                          getFooter($total_row_arr,'Grand Total');
                          else if($total_page_counter>1 && $f_page_counter>1)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
                          getFooter($total_row_arr,'Brought Forward');
                           $table_content_details.='</tfoot></table>';
                           if($print_setup['page_no']=='php')
                           $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
                            <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
                            </tr></table>';
                            $table_content_details.='</div>';
                
                
                          $table_content_temp='';
                          $sub_total_arr=array();
                          $f_page_counter++;
                         }
                          
                        //   $search_details_input_list.='
                        //     <input type="hidden" name="s_student[]" value="'.$sid.'" />';
                            
                      }
              }
              else
              {
                //   $sql_sub='SELECT B.id,C.id FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no INNER JOIN stipend_payroll_tb AS C ON B.id=C.staff_id WHERE A.del=1 AND B.del=1 AND C.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") AND C.payroll_month="'.$payroll_month_ref.'"  ORDER BY A.academic_year DESC, A.register_no ASC';
                $sql_sub='SELECT B.id,C.id FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no INNER JOIN stipend_payroll_tb AS C ON B.id=C.staff_id WHERE A.del=1 AND B.del=1 AND C.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND C.payroll_month="'.$payroll_month_ref.'" AND B.releaving_date<"'.$payroll_month_ref.'" AND B.releaving_date!="0000-00-00"   ORDER BY A.academic_year DESC, A.register_no ASC';
                  $sql_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_sub);
                  while(($rows=mysqli_fetch_array($sql_sub))!=false)
                   {
                       $pr_sid=$rows[0];
                       $pr_pid=$rows[1];
                       mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE stipend_payroll_tb SET del='0',
                               updated_dt='".$a_user_dt."',
                               updated_ip='".$a_user_ip."',
                               updated_by='".$a_username."'
                               WHERE id='".$pr_pid."' AND  staff_id='".$pr_sid."'" );
                   }
                   
                   
                   $g_total_amount=0;
                   
                   $stipend_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT stipend_amount FROM `stipend_amount_setup_tb` WHERE del=1 AND course_type='U.G' ")); 
                   $g_total_amount=$stipend_res[0];
                   
                   $sql_sub='SELECT A.register_no, B.id, B.student_title, B.student_name, B.student_initial, B.admission_date, B.releaving_date,B.b_ac_no, B.b_name FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'")  ORDER BY A.academic_year DESC, A.register_no ASC';
                  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
                  
                  $total_counter=mysqli_num_rows($result_sub);
                     $total_page_counter=ceil($total_counter/$row_per_page);
                     $f_page_counter=1;
                     
                  while(($row_section=mysqli_fetch_array($result_sub))!=false)
                  {
                        $s_id = $row_section[1];
                         $stu_reg_no=$row_section[0];
                         $name_title=$row_section[2];
                         $student_name=$row_section[3];
                         $student_initial=$row_section[4];
                         $joined_date=$row_section[5];
                         $releaving_date=$row_section[6];
                         $g_b_ac_no=$row_section[7];
                         $g_b_name=$row_section[8];
                         
                         
                         $sql_sub1=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select  a_llp, scheduled_days from stipend_payroll_tb where del=1  AND staff_id='$s_id' AND payroll_month = '$payroll_month_ref' "));
                         $f_lop_days=$sql_sub1[0];
                         $f_total_days=$sql_sub1[1];
                        //  $f_total_days=21;
                        // echo $f_total_days;
                        $src_payroll_start=1;    
                            
                         if($src_payroll_start==1)
                         $prevoius_month=date('Y-m',strtotime($payroll_month_ref)).'-'.$src_payroll_start;
                         else
                         $prevoius_month=date('Y-m',strtotime($payroll_month_ref.' -1 month')).'-'.$src_payroll_start;
                
                         $prevoius_month=date('Y-m-d',strtotime($prevoius_month));
                         $prevoius_month_end=date('Y-m-d',strtotime($prevoius_month.' +1 month  -1 day'));
                         $join_date_deduction=0;
                         $releaving_date_deduction=0;
                         if($joined_date!='0000-00-00' && strtotime($joined_date)>strtotime($prevoius_month))
                         {
                             $date1 = new DateTime($joined_date);
                             $date2 = new DateTime($prevoius_month);
                             $interval = $date1->diff($date2);
                             $join_date_deduction=$interval->d;
                             $f_lop_days+=$join_date_deduction;
                         }
                         if($releaving_date!='0000-00-00' && strtotime($releaving_date)<strtotime($prevoius_month_end))
                         {
                              $date1 = new DateTime($prevoius_month_end);
                              $date2 = new DateTime($releaving_date);
                              $interval = $date1->diff($date2);
                              $releaving_date_deduction=$interval->d;
                              $f_lop_days+=$releaving_date_deduction;
                         }
                         $join_releave_days=$join_date_deduction+$releaving_date_deduction;
                
                
                
                
                         if($f_total_days>0)
                         $salary_per_day=($g_total_amount/$f_total_days);
                         if($f_lop_days>=$f_total_days)
                         $lop_deduction=$g_total_amount;
                         else
                         $lop_deduction=round(($f_lop_days*$salary_per_day),0);
                         
                         
                         /////////////Payment Type/////////////////
                          
                          if(trim($g_b_ac_no))
                          $pay_method=$g_b_ac_no;
                          else
                          $pay_method='Cheque';
                
                        
                        $sql_bank=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  edu_setup_tb WHERE category="Bank"  AND del=1 ORDER BY category_order ASC LIMIT 0,1'));
                        $init_bank=$sql_bank[0];
                
                
                          $bank_name=$init_bank;
                          if(trim($g_b_name))
                          $bank_name=$g_b_name;
                
                         $other_deductions=0;
                         
                        //  echo $bank_name."-".$pay_method."-".$stu_reg_no."<br>";
                         
                        //////////////Other Deduction//////////////
                        $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select * from stipend_deductions where del=1 AND staff_id='$s_id' AND  salary_month = '$payroll_month_ref'  ");
                        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
                        {
                             $other_deductions+=$row_arrear['d_amount'];
                        }
                
                          $sql_pcal='SELECT * FROM  stipend_payroll_tb WHERE del=1 AND staff_id="'.$s_id.'" AND payroll_month="'.$payroll_month_ref.'"';
                          $result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
                          $row_pcal=mysqli_fetch_array($result_pcal);
                          $pcal_id=$row_pcal['id'];
                          
                          
                 
                            $g_basic_pay=$g_total_amount;
                           
                            $total_deduction_sum=$other_deductions;
                            
                            $net_pay=$g_total_amount-$total_deduction_sum-$lop_deduction;
                            
                            $gross_pay=$g_total_amount-$lop_deduction;
                            
                            if($f_lop_days>=5.5)
                            {
                               $net_pay=0; 
                            }
                         
                          if($pcal_id=='')
                          {
                              mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO stipend_payroll_tb(staff_id,  payroll_month, basic_pay,  total_amount, lop_amount, total_deduction,other_deduction,gross_pay, net_pay, pay_type, pay_bank, join_releave, created_dt, created_ip, created_by) VALUES ('$s_id', '$payroll_month_ref', '$g_basic_pay', '$g_total_amount', '$lop_deduction',
                              '$total_deduction_sum','$other_deductions','$gross_pay', '$net_pay', '$pay_method', '$bank_name', '$join_releave_days',  '$a_user_dt', '$a_user_ip', '$a_username')");
                          }
                          else
                          {
                              mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE stipend_payroll_tb SET
                              
                              basic_pay='".$g_basic_pay."',
                               
                              total_amount='".$g_total_amount."',
                              lop_amount='".$lop_deduction."',
                              total_deduction='".$total_deduction_sum."',
                              other_deduction='".$other_deductions."',
                              gross_pay='".$gross_pay."',
                              net_pay='".$net_pay."',
                              pay_type='".$pay_method."',
                              pay_bank='".$bank_name."',
                               
                              join_releave='".$join_releave_days."',
                              
                               
                               
                              
                              updated_dt='".$a_user_dt."',
                              updated_ip='".$a_user_ip."',
                              updated_by='".$a_username."'
                              WHERE id='".$pcal_id."'");
                          }
                         
                         $bgcolor='';
                             $bgcolor1='bgcolor="#F4F4F4"';
                     if($net_pay<=0){
                         $bgcolor=' bgcolor="#F97A70" ';
                         $bgcolor1='';
                         $fee_diffstaff[]=$stu_reg_no.' - '.$student_name;
                     }
                         
                         $table_content_temp.='<tr '.$bgcolor.'>
                         <td height="25">'.(++$counter).'</td>
                         <td>'.$stu_reg_no.'</td>
                         <td nowrap class="staff_name">'.$student_name.'</td>
                         <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
                         <td class="text-right">'.IND_money_format("$g_total_amount").'</td>
                         <td class="text-right">'.IND_money_format("$lop_deduction").'</td>
                         <td class="text-right">'.IND_money_format("$gross_pay").'</td>
                         <td class="text-right">'.IND_money_format("$other_deductions").'</td>
                         <td class="text-right">'.IND_money_format("$total_deduction_sum").'</td>
                         <td class="text-right">'.IND_money_format("$net_pay").'</td>
                         </tr>
                         ';
                         
                         $total_row_arr['basic_pay']+=$g_basic_pay;
                         $total_row_arr['total_amount']+=$g_total_amount;
                         $total_row_arr['lop_amount']+=$lop_deduction;
                         $total_row_arr['gross_pay']+=$gross_pay;
                         $total_row_arr['other_deduction']+=$other_deductions;
                         $total_row_arr['total_deduction']+=$total_deduction_sum;
                         $total_row_arr['net_pay']+=$net_pay;
                         
                         
                         
                         $sub_total_arr['basic_pay']+=$g_basic_pay;
                         $sub_total_arr['total_amount']+=$g_total_amount;
                         $sub_total_arr['lop_amount']+=$lop_deduction;
                         $sub_total_arr['gross_pay']+=$gross_pay;
                         $sub_total_arr['other_deduction']+=$other_deductions;
                         $sub_total_arr['total_deduction']+=$total_deduction_sum;
                         $sub_total_arr['net_pay']+=$net_pay;
                         
                        if($counter%$row_per_page==0)
                         {
                
                           $page_break_str='';
                           if($table_content_details)
                           $page_break_str='page-break-before:always; clear:both; ';
                
                           $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
                           </tbody><tfoot>';
                           $g_page_height=$g_page_height1;
                
                		
                          if($total_page_counter==1 && $f_page_counter==1)
                          $table_content_details.=getFooter($sub_total_arr,'Grand Total');
                          else if($total_page_counter>1 && $f_page_counter==1)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total');
                          else if($total_page_counter>1 && $f_page_counter==$total_page_counter)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
                          getFooter($total_row_arr,'Grand Total');
                          else if($total_page_counter>1 && $f_page_counter>1)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
                          getFooter($total_row_arr,'Brought Forward');
                           $table_content_details.='</tfoot></table>';
                           if($print_setup['page_no']=='php')
                           $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
                            <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
                            </tr></table>';
                            $table_content_details.='</div>';
                
                
                          $table_content_temp='';
                          $sub_total_arr=array();
                          $f_page_counter++;
                         }
                         
                  }
                  
              }
      }
      
      if($course_name=='pg')
      {
          
          $payroll_types=$course;
            $sql_pcal='SELECT * FROM  stipend_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="'.$payroll_types.'"';
            
            
            $result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
            $row_pcal=mysqli_fetch_array($result_pcal);
            $p_cal_id=$row_pcal['id'];
            $payroll_complete=$row_pcal['payroll_complete'];
            $payroll_generated_by=$row_pcal['generated_by'];
            $payroll_generated_on=$row_pcal['generated_on'];
        
            if($p_cal_id=='')
            {
            $update_query="INSERT INTO stipend_payroll_log(payroll_type, payroll_month, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES ('$payroll_types', '$payroll_month_ref', '$a_username', '$a_user_dt', '$a_user_ip', '$a_user_dt', '$a_user_ip', '$a_username')";
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
            }
            else if($p_cal_id && $payroll_complete==0)
            {
            $update_query="UPDATE stipend_payroll_log SET
            generated_by='".$a_username."',
            generated_on='".$a_user_dt."',
            generated_ip='".$a_user_ip."',
            updated_dt='".$a_user_dt."',
            updated_ip='".$a_user_ip."',
            updated_by='".$a_username."'
            WHERE id='".$p_cal_id."'";
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
            }
          
          $course_id_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='P.G' AND del=1");
          
          $course_id_str='';
          while(($course_id_res=mysqli_fetch_array($course_id_sel))!=false)
          {
              $course_id=$course_id_res[0];
              
              $course_id_str.=' A.course_id="'.$course_id.'" OR ';
          }
          
          if($course_id_str)
          {
              $course_id_str=' AND ('.substr($course_id_str,0,-3).')';
          }
          
          
        //   $sql_sub='SELECT A.register_no FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'"  '.$course_id_str.' AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") ORDER BY A.academic_year DESC, A.register_no ASC';
        // //   echo $sql_sub;
        //   $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
        //   while(($row_section=mysqli_fetch_array($result_sub))!=false)
        //   {
        //       $sid=trim($row_section[0]);
              
        //       $search_details_input_list.='
        //         <input type="hidden" name="s_student[]" value="'.$sid.'" />';
        //   }
            
            if($payroll_complete==1)
              {
                     $g_date_time=date('d-m-Y h:i:s a',strtotime($payroll_generated_on));
                     $g_username=$payroll_generated_by;
                     $att_header['generated_by']='Generated by '.$g_username.' on '.date('d-m-Y',strtotime($g_date_time)).' at '.date('h:i a',strtotime($g_date_time));
                                
                      $sql_sub='SELECT A.register_no, B.id, B.student_title, B.student_name, B.student_initial, B.admission_date, B.releaving_date, C.total_amount, C.lop_amount,C.basic_pay,C.other_deduction,C.net_pay,C.total_deduction,C.gross_pay FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no INNER JOIN stipend_payroll_tb AS C ON B.id=C.staff_id WHERE A.del=1 AND B.del=1 AND C.del=1  AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") AND C.payroll_month="'.$payroll_month_ref.'" '.$course_id_str.'  ORDER BY A.academic_year DESC, A.register_no ASC';
                      $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
                      
                      $total_counter=mysqli_num_rows($result_sub);
                     $total_page_counter=ceil($total_counter/$row_per_page);
                     $f_page_counter=1;
                     
                      while(($row_section=mysqli_fetch_array($result_sub))!=false)
                      {
                        //   $sid=trim($row_section[0]);
                          
                          $s_id = $row_section[1];
                         $stu_reg_no=$row_section[0];
                         $name_title=$row_section[2];
                         $student_name=$row_section[3];
                         $student_initial=$row_section[4];
                         $joined_date=$row_section[5];
                         $releaving_date=$row_section[6];
                         $g_total_amount=$row_section[7];
                         $g_lop_amount=$row_section[8];
                         $g_basic_pay=$row_section[9];
                         $g_other_deduction=$row_section[10];
                         $g_net_pay=$row_section[11];
                         $g_total_deduction=$row_section[12];
                         $g_gross_pay=$row_section[13];
                         
                         if(trim($name_title))
                         $name_title.='. ';
                         $student_name=$name_title.trim($student_name.' '.$student_initial);
                         
                         $bgcolor='';
                             $bgcolor1='bgcolor="#F4F4F4"';
                     if($g_net_pay<=0){
                         $bgcolor=' bgcolor="#F97A70" ';
                         $bgcolor1='';
                         $fee_diffstaff[]=$stu_reg_no.' - '.$student_name;
                     }
                          $table_content_temp.='<tr '.$bgcolor.'>
                         <td height="25">'.(++$counter).'</td>
                         <td>'.$stu_reg_no.'</td>
                         <td nowrap class="staff_name">'.$student_name.'</td>
                         <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
                         <td class="text-right">'.IND_money_format("$g_total_amount").'</td>
                         <td class="text-right">'.IND_money_format("$g_lop_amount").'</td>
                         <td class="text-right">'.IND_money_format("$g_gross_pay").'</td>
                         <td class="text-right">'.IND_money_format("$g_other_deduction").'</td>
                         <td class="text-right">'.IND_money_format("$g_total_deduction").'</td>
                         <td class="text-right">'.IND_money_format("$g_net_pay").'</td>
                         </tr>
                         ';
                         
                         $total_row_arr['basic_pay']+=$g_basic_pay;
                         $total_row_arr['total_amount']+=$g_total_amount;
                         $total_row_arr['lop_amount']+=$g_lop_amount;
                         $total_row_arr['gross_pay']+=$g_gross_pay;
                         $total_row_arr['other_deduction']+=$g_other_deduction;
                         $total_row_arr['total_deduction']+=$g_total_deduction;
                         $total_row_arr['net_pay']+=$g_net_pay;
                         
                         
                         $sub_total_arr['basic_pay']+=$g_basic_pay;
                         $sub_total_arr['total_amount']+=$g_total_amount;
                         $sub_total_arr['lop_amount']+=$g_lop_amount;
                         $sub_total_arr['gross_pay']+=$g_gross_pay;
                         $sub_total_arr['other_deduction']+=$g_other_deduction;
                         $sub_total_arr['total_deduction']+=$g_total_deduction;
                         $sub_total_arr['net_pay']+=$g_net_pay;
                         
                         
                         if($counter%$row_per_page==0)
                         {
                
                           $page_break_str='';
                           if($table_content_details)
                           $page_break_str='page-break-before:always; clear:both; ';
                
                           $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
                           </tbody><tfoot>';
                           $g_page_height=$g_page_height1;
                
                		
                          if($total_page_counter==1 && $f_page_counter==1)
                          $table_content_details.=getFooter($sub_total_arr,'Grand Total');
                          else if($total_page_counter>1 && $f_page_counter==1)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total');
                          else if($total_page_counter>1 && $f_page_counter==$total_page_counter)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
                          getFooter($total_row_arr,'Grand Total');
                          else if($total_page_counter>1 && $f_page_counter>1)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
                          getFooter($total_row_arr,'Brought Forward');
                           $table_content_details.='</tfoot></table>';
                           if($print_setup['page_no']=='php')
                           $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
                            <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
                            </tr></table>';
                            $table_content_details.='</div>';
                
                
                          $table_content_temp='';
                          $sub_total_arr=array();
                          $f_page_counter++;
                         }
                          
                        //   $search_details_input_list.='
                        //     <input type="hidden" name="s_student[]" value="'.$sid.'" />';
                            
                      }
              }
              else
              {
                //   $sql_sub='SELECT B.id,C.id FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no INNER JOIN stipend_payroll_tb AS C ON B.id=C.staff_id WHERE A.del=1 AND B.del=1 AND C.del=1  AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") AND C.payroll_month="'.$payroll_month_ref.'" '.$course_id_str.'  ORDER BY A.academic_year DESC, A.register_no ASC';
                
                $sql_sub='SELECT B.id,C.id FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no INNER JOIN stipend_payroll_tb AS C ON B.id=C.staff_id WHERE A.del=1 AND B.del=1 AND C.del=1  AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND C.payroll_month="'.$payroll_month_ref.'" AND B.releaving_date<"'.$payroll_month_ref.'" AND B.releaving_date!="0000-00-00" '.$course_id_str.'  ORDER BY A.academic_year DESC, A.register_no ASC';
                  $sql_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_sub);
                //   echo $sql_sub;
                  while(($rows=mysqli_fetch_array($sql_sub))!=false)
                   {
                       $pr_sid=$rows[0];
                       $pr_pid=$rows[1];
                       mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE stipend_payroll_tb SET del='0',
                               updated_dt='".$a_user_dt."',
                               updated_ip='".$a_user_ip."',
                               updated_by='".$a_username."'
                               WHERE id='".$pr_pid."' AND  staff_id='".$pr_sid."'" );
                   }
                   
                   
                   $g_total_amount=0;
                   
                   $pg_course='';
                   
                   if($current_year==1)
                   {
                       $pg_course='P.G-I Year';
                   }
                   
                   if($current_year==2)
                   {
                       $pg_course='P.G-II Year';
                   }
                   
                   if($current_year==3)
                   {
                       $pg_course='P.G-III Year';
                   }
                   
                //   $stipend_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT stipend_amount FROM `stipend_amount_setup_tb` WHERE del=1 AND course_type='P.G' ")); 
                    $stipend_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT stipend_amount FROM `stipend_amount_setup_tb` WHERE del=1 AND course_type='$pg_course' ")); 
                   $g_total_amount=$stipend_res[0];
                   
                   $sql_sub='SELECT A.register_no, B.id, B.student_title, B.student_name, B.student_initial, B.admission_date, B.releaving_date,B.b_ac_no, B.b_name FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1  AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") '.$course_id_str.'  ORDER BY A.academic_year DESC, A.register_no ASC';
                //   echo $sql_sub;
                  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
                  
                  $total_counter=mysqli_num_rows($result_sub);
                     $total_page_counter=ceil($total_counter/$row_per_page);
                     $f_page_counter=1;
                  while(($row_section=mysqli_fetch_array($result_sub))!=false)
                  {
                      $s_id = $row_section[1];
                    //   echo $s_id;
                        
                         $stu_reg_no=$row_section[0];
                         $name_title=$row_section[2];
                         $student_name=$row_section[3];
                         $student_initial=$row_section[4];
                         $joined_date=$row_section[5];
                         $releaving_date=$row_section[6];
                         $g_b_ac_no=$row_section[7];
                         $g_b_name=$row_section[8];
                         
                         
                         $sql_sub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select  a_llp, scheduled_days from stipend_payroll_tb where del=1  AND staff_id='$s_id' AND payroll_month = '$payroll_month_ref' "));
                         $f_lop_days=$sql_sub[0];
                         $f_total_days=$sql_sub[1];
                        
                        $src_payroll_start=1;    
                            
                         if($src_payroll_start==1)
                         $prevoius_month=date('Y-m',strtotime($payroll_month_ref)).'-'.$src_payroll_start;
                         else
                         $prevoius_month=date('Y-m',strtotime($payroll_month_ref.' -1 month')).'-'.$src_payroll_start;
                
                         $prevoius_month=date('Y-m-d',strtotime($prevoius_month));
                         $prevoius_month_end=date('Y-m-d',strtotime($prevoius_month.' +1 month  -1 day'));
                         $join_date_deduction=0;
                         $releaving_date_deduction=0;
                         if($joined_date!='0000-00-00' && strtotime($joined_date)>strtotime($prevoius_month))
                         {
                             $date1 = new DateTime($joined_date);
                             $date2 = new DateTime($prevoius_month);
                             $interval = $date1->diff($date2);
                             $join_date_deduction=$interval->d;
                             $f_lop_days+=$join_date_deduction;
                         }
                         if($releaving_date!='0000-00-00' && strtotime($releaving_date)<strtotime($prevoius_month_end))
                         {
                              $date1 = new DateTime($prevoius_month_end);
                              $date2 = new DateTime($releaving_date);
                              $interval = $date1->diff($date2);
                              $releaving_date_deduction=$interval->d;
                              $f_lop_days+=$releaving_date_deduction;
                         }
                         $join_releave_days=$join_date_deduction+$releaving_date_deduction;
                
                
                
                
                         if($f_total_days>0)
                         $salary_per_day=($g_total_amount/$f_total_days);
                         if($f_lop_days>=$f_total_days)
                         $lop_deduction=$g_total_amount;
                         else
                         $lop_deduction=round(($f_lop_days*$salary_per_day),0);
                         
                         
                         /////////////Payment Type/////////////////
                         
                          if(trim($g_b_ac_no))
                          $pay_method=$g_b_ac_no;
                          else
                           $pay_method='Cheque';
                
                        
                        $sql_bank=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  edu_setup_tb WHERE category="Bank"  AND del=1 ORDER BY category_order ASC LIMIT 0,1'));
                        $init_bank=$sql_bank[0];
                
                
                          $bank_name=$init_bank;
                          if(trim($g_b_name))
                          $bank_name=$g_b_name;
                
                         $other_deductions=0;
                         
                        //////////////Other Deduction//////////////
                        $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select * from stipend_deductions where del=1 AND staff_id='$s_id' AND  salary_month = '$payroll_month_ref'  ");
                        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
                        {
                             $other_deductions+=$row_arrear['d_amount'];
                        }
                
                          $sql_pcal='SELECT * FROM  stipend_payroll_tb WHERE del=1 AND staff_id="'.$s_id.'" AND payroll_month="'.$payroll_month_ref.'"';
                          $result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
                          $row_pcal=mysqli_fetch_array($result_pcal);
                          $pcal_id=$row_pcal['id'];
                          
                          
                 
                            $g_basic_pay=$g_total_amount;
                           
                            $total_deduction_sum=$other_deductions;
                            
                            $net_pay=$g_total_amount-$total_deduction_sum-$lop_deduction;
                            
                            $gross_pay=$g_total_amount-$lop_deduction;
                            if($f_lop_days>=5.5)
                            {
                               $net_pay=0; 
                            }
                         
                          if($pcal_id=='')
                          {
                               mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO stipend_payroll_tb(staff_id,  payroll_month, basic_pay,  total_amount, lop_amount, total_deduction,other_deduction,gross_pay, net_pay, pay_type, pay_bank, join_releave, created_dt, created_ip, created_by) VALUES ('$s_id', '$payroll_month_ref', '$g_basic_pay', '$g_total_amount', '$lop_deduction',
                               '$total_deduction_sum','$other_deductions','$gross_pay', '$net_pay', '$pay_method', '$bank_name', '$join_releave_days',  '$a_user_dt', '$a_user_ip', '$a_username')");
                               echo "INN";
                          }
                          else
                          {
                               mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE stipend_payroll_tb SET
                              
                               basic_pay='".$g_basic_pay."',
                               
                               total_amount='".$g_total_amount."',
                               lop_amount='".$lop_deduction."',
                              total_deduction='".$total_deduction_sum."',
                               other_deduction='".$other_deductions."',
                               gross_pay='".$gross_pay."',
                              net_pay='".$net_pay."',
                              pay_type='".$pay_method."',
                               pay_bank='".$bank_name."',
                               
                               join_releave='".$join_releave_days."',
                              
                               updated_dt='".$a_user_dt."',
                               updated_ip='".$a_user_ip."',
                               updated_by='".$a_username."'
                               WHERE id='".$pcal_id."'");
                               
                          }
                         
                         if(trim($name_title))
                         $name_title.='. ';
                         $student_name=$name_title.trim($student_name.' '.$student_initial);
                         
                          $bgcolor='';
                             $bgcolor1='bgcolor="#F4F4F4"';
                     if($net_pay<=0){
                         $bgcolor=' bgcolor="#F97A70" ';
                         $bgcolor1='';
                         $fee_diffstaff[]=$stu_reg_no.' - '.$student_name;
                     }
                         
                         $table_content_temp.='<tr '.$bgcolor.'>
                         <td height="25">'.(++$counter).'</td>
                         <td>'.$stu_reg_no.'</td>
                         <td nowrap class="staff_name">'.$student_name.'</td>
                         <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
                         <td class="text-right">'.IND_money_format("$g_total_amount").'</td>
                         <td class="text-right">'.IND_money_format("$lop_deduction").'</td>
                         <td class="text-right">'.IND_money_format("$gross_pay").'</td>
                         <td class="text-right">'.IND_money_format("$other_deductions").'</td>
                         <td class="text-right">'.IND_money_format("$total_deduction_sum").'</td>
                         <td class="text-right">'.IND_money_format("$net_pay").'</td>
                         </tr>
                         ';
                         
                         $total_row_arr['basic_pay']+=$g_basic_pay;
                         $total_row_arr['total_amount']+=$g_total_amount;
                         $total_row_arr['lop_amount']+=$lop_deduction;
                         $total_row_arr['gross_pay']+=$gross_pay;
                         $total_row_arr['other_deduction']+=$other_deductions;
                         $total_row_arr['total_deduction']+=$total_deduction_sum;
                         $total_row_arr['net_pay']+=$net_pay;
                         
                         
                         $sub_total_arr['basic_pay']+=$g_basic_pay;
                         $sub_total_arr['total_amount']+=$g_total_amount;
                         $sub_total_arr['lop_amount']+=$lop_deduction;
                         $sub_total_arr['gross_pay']+=$gross_pay;
                         $sub_total_arr['other_deduction']+=$other_deductions;
                         $sub_total_arr['total_deduction']+=$total_deduction_sum;
                         $sub_total_arr['net_pay']+=$net_pay;
                         
                         
                         if($counter%$row_per_page==0)
                         {
                
                           $page_break_str='';
                           if($table_content_details)
                           $page_break_str='page-break-before:always; clear:both; ';
                
                           $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
                           </tbody><tfoot>';
                           $g_page_height=$g_page_height1;
                
                		
                          if($total_page_counter==1 && $f_page_counter==1)
                          $table_content_details.=getFooter($sub_total_arr,'Grand Total');
                          else if($total_page_counter>1 && $f_page_counter==1)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total');
                          else if($total_page_counter>1 && $f_page_counter==$total_page_counter)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
                          getFooter($total_row_arr,'Grand Total');
                          else if($total_page_counter>1 && $f_page_counter>1)
                          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
                          getFooter($total_row_arr,'Brought Forward');
                           $table_content_details.='</tfoot></table>';
                           if($print_setup['page_no']=='php')
                           $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
                            <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
                            </tr></table>';
                            $table_content_details.='</div>';
                
                
                          $table_content_temp='';
                          $sub_total_arr=array();
                          $f_page_counter++;
                         }
                         
                  }
                  
              }
                 
          
      }
      
      
  }







//     if($table_content_temp)
//     {
//         $g_page_height=0;
//          $page_break_str='';
//         if($table_content_details)
//         $page_break_str='page-break-before:always; clear:both; ';

//         $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
//         </tbody><tfoot>';
//         $g_page_height=$g_page_height1;

          

//           $table_content_details.='</tfoot></table>
//           ';
//           if($print_setup['page_no']=='php')
//           $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
//           <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
//           </tr></table>';
//           $table_content_details.='</div>';

//     }

// if(sizeof($fee_diffstaff)>0)
// {
//   echo "<strong>Negative Net Pay:</strong> ".implode(', ',$fee_diffstaff)."</p>"; 
// }
      

//  echo substr(trim($table_content_details),0,-6).$print_setup['signature'].'</div>';
  
     if($table_content_temp)
    {
         $page_break_str='';
        if($table_content_details)
        $page_break_str='page-break-before:always; clear:both; ';

        $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
        </tbody><tfoot>';
        $g_page_height=$g_page_height1;

          if($total_page_counter==1 && $f_page_counter==1)
          $table_content_details.=getFooter($sub_total_arr,'Grand Total');
          else if($total_page_counter>1)
          $table_content_details.=getFooter($sub_total_arr,'Sub Total').
          getFooter($total_row_arr,'Grand Total');

           $table_content_details.='</tfoot></table>
          ';
          if($print_setup['page_no']=='php')
          $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
           <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
           </tr></table>';
           $table_content_details.='</div>';

    }




  if(sizeof($fee_diffstaff)>0)
      echo "<strong>Negative Net Pay:</strong> ".implode(', ',$fee_diffstaff)."</p>";
     echo substr(trim($table_content_details),0,-6).$print_setup['signature'].'</div>'; 
     
    
	
	?>
    </div>
    </div>



 <?PHP
 }
 else {
      ?>
 <div  id="f_content"></div>
 <div  id="f_status"></div>
      <?PHP
 }

function getFooter($total_row, $gtitle)
{
     $ft_basic_pay=$total_row['basic_pay']+0;
     $ft_total_amount=$total_row['total_amount']+0;
     $ft_lop_deduction=$total_row['lop_amount']+0;
     $ft_gross_pay=$total_row['gross_pay'];
     $ft_other_deduction=$total_row['other_deduction']+0;
     $ft_total_deduction_sum=$total_row['total_deduction']+0;
     $ft_net_pay=$total_row['net_pay']+0;
     
      

     $tfoot='<tr>
     <th height="35"  class="text-right" colspan="3"> '.$gtitle.'</th>
     <th class="text-right">'.IND_money_format("$ft_basic_pay").'</th>
     <th class="text-right">'.IND_money_format("$ft_total_amount").'</th>
     <th class="text-right cls_lop_amount">'.IND_money_format("$ft_lop_deduction").'</th>
     <th class="text-right cls_gross_pay" bgcolor="#F4F4F4">'.IND_money_format("$ft_gross_pay").'</th>
     <th class="text-right cls_other_deduction">'.IND_money_format("$ft_other_deduction").'</th> 
     <th class="text-right cls_tot_deduction" bgcolor="#F4F4F4">'.IND_money_format("$ft_total_deduction_sum").'</th>
     <th class="text-right" bgcolor="#EEEEEE">'.IND_money_format("$ft_net_pay").'</th>
     
     
     </tr>
     ';

     return $tfoot;
}


 ?>

  <?PHP   echo $report ?>
    </div>
    </div>
      </section>
    </div>
 <?PHP echo
callPrintHeader($att_header,$print_setup); ?>
    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <textarea id="salary_style_id" style="display:none;"><?PHP $style_txt="<link href='css/salary.css?v=".date('dmyHis')."' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  <span id="update_script">  </span>
   <?PHP 
    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
    <script>
    $(document).ready(function() {
         $('#search_category').multipleSelect({ });

    function callClear()
    {
         $("#f_content").html('');
         $("#f_status").html('');
         $("#f_content").css('display','none');
         $("#f_status").css('display','none');
    }
     });
    </script>

  </body>
</html>
