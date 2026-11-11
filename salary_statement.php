<?PHP
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_statutory_lib.php');
require_once(dirname(__FILE__) . '/payroll_period_lib.php');   // resignation eligibility by payroll period

/* Failure boundary. This page is rendered on the server and its loader (.pageloader) is only removed by a script in the footer, which a request that ends
   mid-page never reaches: the layout stays, the content stays hidden (.page_container) and the loader spins forever. Any uncaught exception or fatal error
   (for example a failing query, which PHP 8.1+ throws) now shows an explicit message instead. The page is not retried and nothing is reported as successful.
   Only the error class, file, line and (for database errors) the error number are logged: a query text may contain bank or salary values. */
$ss_progress_staff='';
$ss_failure_shown=false;
function ss_report_failure($detail)
{
    if(!empty($GLOBALS['ss_failure_shown'])) return;
    $GLOBALS['ss_failure_shown']=true;
    if(!headers_sent()) http_response_code(500);   // failed before any output: let monitoring see it (once output started the status is already 200)
    $who=(string)($GLOBALS['ss_progress_staff'] ?? '');
    error_log('salary_statement.php: payroll statement stopped'.($who!=='' ? ' at employee '.$who : '').', month '.(string)($GLOBALS['payroll_month_ref'] ?? '').': '.$detail);
    echo '<div class="alert alert-danger" id="ss_failure" role="alert" style="margin:20px;"><strong>The payroll statement could not be completed.</strong> '
        .($who!=='' ? 'It stopped while processing employee '.htmlspecialchars($who, ENT_QUOTES).'. ' : '')
        .'Payroll rows of the employees listed before that point may already have been updated; the statement is recalculated every time it is opened, so it can be opened again once the cause is corrected. '
        .'The technical details were written to the server error log ('.htmlspecialchars(date('d-M-Y H:i:s'), ENT_QUOTES).'); please report this message to the system administrator.</div>'
        .'<script>(function(){var a=document.querySelectorAll(".pageloader"),b=document.querySelectorAll(".page_container"),i;for(i=0;i<a.length;i++)a[i].style.display="none";for(i=0;i<b.length;i++)b[i].style.display="block";})();</script></body></html>';
}
set_exception_handler(function($e){
    ss_report_failure(get_class($e).' at '.basename($e->getFile()).':'.$e->getLine().(($e instanceof mysqli_sql_exception) ? ' (database error '.$e->getCode().')' : ': '.substr(preg_replace('/\s+/',' ',$e->getMessage()),0,200)));
});
register_shutdown_function(function(){
    $e=error_get_last();
    if($e && in_array($e['type'], array(E_ERROR,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR,E_RECOVERABLE_ERROR), true))
        ss_report_failure('fatal error at '.basename($e['file']).':'.$e['line'].': '.substr(preg_replace('/\s+/',' ',$e['message']),0,200));
});

if($_SERVER['REQUEST_METHOD']=='POST'){

$search_category=$_POST['search_category'];
$payroll_month=$_POST['payroll_month'];
$row_per_page=$_POST['row_per_page'];


//$mstr=$payroll_month.'___'.implode(',',$search_category).'___'.$row_per_page;
$mstr = ($payroll_month ?? '') . '___' . implode(',', $search_category ?? []) . '___' . ($row_per_page ?? '');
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
  <?PHP
  /* Release the PHP session lock. Every session read this page needs (login check, header, sidebar permissions) is done and nothing below
     writes to $_SESSION, but an open payroll is recalculated further down in this same request (thousands of queries). Holding the
     session file lock for that long blocks the user's other requests (email_notification.php polling, other tabs). $_SESSION stays
     readable after this call. It must stay AFTER header.php / sidebar.php / widget.php, which call session_start() themselves. */
  session_write_close();
  ?>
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
      $sql_month="SELECT DISTINCT(payroll_month) FROM staff_payroll_log where del=1 AND payroll_month>='".ATT_MONTH_FROM."' ORDER BY payroll_month DESC";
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
          <select name="search_category[]" id="search_category"  class="form-control" multiple  required onchange="callClear()" >
          <?PHP
          $search_category_ref='';
          if($payroll_month_ref)
          {
               $ss_elig=cis_resign_eligible_sql($payroll_month_ref);
               $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND ".$ss_elig['eligible']." AND B.category='Category'  ORDER BY B.category_order ASC";
               $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
               while(($rows_student=mysqli_fetch_array($result_student))!=false)
               {
               $class_course_id=$rows_student[0];
               $class_course_ref=$rows_student[1];
                $sql_month=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_payroll_log where del=1 AND payroll_month='$payroll_month_ref' AND payroll_type='$class_course_id'"));
                if($sql_month>0){
                    if(in_array($class_course_id,$search_category??[])==true){
                    $search_category_ref.=" A.job_category='$class_course_id' OR";
                    $ref_label_details[1].=$class_course_ref.', ';
                    echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
                    }
                    else
                    echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
                }
               }
               if($search_category_ref)
                    $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";
          }
       ?>
       </select>

        </div>
      </div>

      <div class="form-group ">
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
        if($_POST['Submit']=='Generate' && $search_category_ref && $payroll_month_ref)
        { ?>
        <div class="col-sm-3">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id','0')" /></div>
          <?PHP

          $att_header=array();
          $print_setup=callPrintSetup(3);
          $att_header[0]=$print_setup['title'];
          $att_header[1]=$print_setup['sub_title'];
          $att_header[2]=date('F Y',strtotime($payroll_month_ref));
          $g_page_height=$print_setup['home_height'];
          $g_page_height1=$print_setup['inner_height'];

        }
        ?>
      </div>
<?PHP if($payroll_month_ref && $search_category_ref){
    echo '<input name="salary_month" type="hidden" value="'.$payroll_month_ref.'" />';

    $payroll_types='Salary';
    $sql_pcal='SELECT * FROM  staff_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="'.$payroll_types.'"';
    $result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
    $row_pcal=mysqli_fetch_array($result_pcal);
    $p_cal_id=$row_pcal['id'];
    $payroll_complete=$row_pcal['payroll_complete'];
    $payroll_generated_by=$row_pcal['generated_by'];
    $payroll_generated_on=$row_pcal['generated_on'];

    if($p_cal_id=='')
    {
    $update_query="INSERT INTO staff_payroll_log(payroll_type, payroll_month, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES ('$payroll_types', '$payroll_month_ref', '$a_username', '$a_user_dt', '$a_user_ip', '$a_user_dt', '$a_user_ip', '$a_username')";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
    }
    else if($p_cal_id && $payroll_complete==0)
    {
    $update_query="UPDATE staff_payroll_log SET
    generated_by='".$a_username."',
    generated_on='".$a_user_dt."',
    generated_ip='".$a_user_ip."',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$p_cal_id."'";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);
    }

 ?>

     <div class="form-group " >
     <div class="col-sm-12" id="att_report_span">

     <?PHP
	    
         
		
		
          $table_header="
          <p class='header1'>".$print_setup['body_title']." &nbsp;</p>
          <p class='header2'>Department(s): ".substr($ref_label_details[1],0,-2)."</p>".'
          <table class="table-bordered" cellpadding="5" cellspacing="0" width="100%">
          <thead><tr bgcolor="#e7e7e7">
          <th width="20" height="35">#</th>
          <th width="60">S.ID</th>
          <th width="200">Name</th>
          <th width="150">Designation</th>
          <th width="50" align="center">Basic Pay</th>
          <th width="50" align="center">Ac. Grade Pay</th>
          <th width="50" align="center">DA</th>
          <th width="50" align="center" class="cls_spl_allowance">Spl. Al</th>
          <th width="50" align="center">HRA</th>
          <th width="50" align="center">Ph.D Al.</th>
          <th width="50" align="center"><small>Conveyance</small></th>
          <th width="50" align="center" class="cls_total_amount">Gross Wages</th> 
          <th width="50" align="center" class="cls_lop_amount">LOP</th>
          <th width="50" align="center" class="cls_arrear_amount">AR</th>
          <th width="50" align="center" nowrap class="cls_gross_pay"><small>Earning Pay</small></th>
          <th width="50" align="center" class="cls_pf_amount">P.F</th>
          <th width="50" align="center" class="cls_esi_amount">ESI</th>
          <th width="50" align="center" class="cls_loan_amount">Loan</th>
          <th width="50" align="center" class="cls_security_amount" style="display:none">Security Deposit</th>


          <th width="50" align="center" class="cls_transport_amount">Transport Deduction</th>
          <th width="50" align="center" class="cls_other_deduction"><small>O.Deduction</small></th>
          <th width="50" align="center" class="cls_rental_amount">Rental</th>
          <th width="50" align="center" class="cls_mess_amount">Mess</th>
          <th width="50" align="center" class="cls_tds_amount">TDS</th>
          <th width="50" align="center" class="cls_ptax_amount"><small>Prof.Tax</small></th>
          <th width="50" align="center" class="cls_tot_deduction"><small>T.Deduction</small></th>
          <th width="50" align="center" class="cls_tot_advance"><small>Advance</small></th>
          <th width="50" align="center" class="cls_sd_refund_amount">SDeposit Refund</th>
          <th width="50" align="center" >Net Pay</th>
          </tr></thead><tbody>';
       
          
        

 

     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";

      $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
      $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
      $ptarray=array();

      while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
      {
           $id_1=$rows_cat['id'];

           $ptarray[$id_1]['id']=$rows_cat['id'];
           $ptarray[$id_1]['pf_calculation']=$rows_cat['pf_calculation'];
           $ptarray[$id_1]['pf_percentage']=$rows_cat['pf_percentage'];
           $ptarray[$id_1]['salary_limit']=$rows_cat['salary_limit'];
           $ptarray[$id_1]['pf_amount']=$rows_cat['pf_amount'];
           $ptarray[$id_1]['statutory_basis']=cis_statutory_basis($rows_cat['statutory_basis'] ?? 'GROSS');   // Payroll Setup: Statutory Calculation Basis
           $ptarray[$id_1]['esi_calculation']=$rows_cat['esi_calculation'];
           $ptarray[$id_1]['esi_limit']=$rows_cat['esi_limit'];
           $ptarray[$id_1]['esi_amount']=$rows_cat['esi_amount'];

           $ptarray[$id_1]['basic_pay']=$rows_cat['basic_pay'];
           $ptarray[$id_1]['basic_margin']=$rows_cat['basic_margin'];
           $ptarray[$id_1]['hra_allowance']=$rows_cat['hra_allowance'];
           $ptarray[$id_1]['d_allowance']=$rows_cat['d_allowance'];
           $ptarray[$id_1]['spl_allowance']=$rows_cat['spl_allowance'] ?? 0;   // Special Allowance component (database_updates/005)
           $ptarray[$id_1]['m_allowance']=$rows_cat['m_allowance'];
           $ptarray[$id_1]['c_allowance']=$rows_cat['c_allowance'];
           $ptarray[$id_1]['tds_limit']=$rows_cat['tds_limit'];
           $ptarray[$id_1]['payroll_start']=$rows_cat['payroll_start'];
            $ptarray[$id_1]['day_type']=$rows_cat['day_type'];
           	

      }
      $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
      while(($row_section=mysqli_fetch_array($result_section))!=false)
      {
          $c_id=$row_section['id'];
          $category_name=$row_section['name'];
          $category_name=stripslashes($category_name);
          $designation_array[$c_id]=$category_name;
      }
      $total_row=array();
      $sub_total_row=array();
      $table_content_details='';
      $table_content_temp='';
      $g_date_time=date('d-m-Y h:i:s a',strtotime($a_user_dt));
      $g_username=$a_username;


      $att_header['generated_by']='Generated by '.$g_username.' on '.date('d-m-Y',strtotime($g_date_time)).' at '.date('h:i a',strtotime($g_date_time));



// echo $payroll_month_ref;
$join_date_check = date('Y-m-d', strtotime('+1 month', strtotime($payroll_month_ref)));
// echo $join_date_check;

// An OPEN payroll (payroll_complete!=1) must be recalculated from staff_payroll_tb on every view, because the
// inputs the statement depends on - Modified LOP (f_llp, payroll_modified_lop.php), loans, advances, arrears -
// change after the attendance rows are generated. Only a CLOSED payroll (payroll_close.php sets
// payroll_complete=1) shows the frozen stored values. Gating on "rows exist" instead froze the statement as
// soon as attendance generation had written rows, so a saved Modified LOP never reached LOP / Earning Pay / Net Pay.
if($payroll_complete==1)
{

     $g_date_time=date('d-m-Y h:i:s a',strtotime($payroll_generated_on));
     $g_username=$payroll_generated_by;
     $att_header['generated_by']='Generated by '.$g_username.' on '.date('d-m-Y',strtotime($g_date_time)).' at '.date('h:i a',strtotime($g_date_time));

     $sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.joined_date, A.releaving_date, B.basic_pay, B.basic_margin, B.d_allowance, B.hra_allowance, B.m_allowance, B.c_allowance, B.total_amount, B.lop_amount, B.arrear_amount, B.gross_pay, B.pf_amount, B.esi_amount, B.loan_amount, B.other_deduction, B.rental_amount, B.hostel_amount, B.tds_amount, B.total_deduction, B.net_pay, B.prof_tax, B.designation, B.advance_amount,B.a_present,B.security_deposit,B.transport_deduction,B.sdeposit_refund FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND A.joined_date<'$join_date_check' $staff_order_str ";

     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     $stored_spl=array();   // Special Allowance of the processed month by employee (0 before database_updates/005)
     if(cis_spl_columns_exist()['payroll'])
     {
         $res_spl=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT staff_id, spl_allowance FROM staff_payroll_tb WHERE del=1 AND payroll_month='$payroll_month_ref'");
         while($res_spl && ($r_spl=mysqli_fetch_array($res_spl))!=false)
             $stored_spl[$r_spl['staff_id']]=$r_spl['spl_allowance'];
     }
     $total_counter=mysqli_num_rows($result);
     $total_page_counter=ceil($total_counter/$row_per_page);
     $f_page_counter=1;
     $counter=0;
     while(($rows=mysqli_fetch_array($result))!=false)
     {
         $s_id = $rows[0];
         $staff_id=$rows[1];
         $name_title=$rows[2];
         $staff_name=$rows[3];
         $staff_initial=$rows[4];
         $att_category=$rows[5];
         $joined_date=$rows[6];
         $releaving_date=$rows[7];
         $g_basic_pay=$rows[8];
         $g_basic_margin=$rows[9];
         $g_d_allowance=$rows[10];
         $g_spl_allowance=$stored_spl[$s_id] ?? 0;
         $g_hra_allowance=$rows[11];
         $g_m_allowance=$rows[12];
         $g_c_allowance=$rows[13];
         $g_total_amount=$rows[14];
         $lop_deduction=$rows[15];
         $salary_arrear=$rows[16];
         $total_salary_sum1=$rows[17];
         $pf_amount=$rows[18];
         $esi_amount=$rows[19];
         $salary_advance=$rows[20];
         $other_deduction=$rows[21];
         $rental_deduction=$rows[22];
         $hostel_deduction=$rows[23];
         $tds_deduction=$rows[24];
         $total_deduction_sum=$rows[25];
         $net_pay=$rows[26];
         $ptax_deduction=$rows[27];
         $designation_id=$rows[28];
         $total_advance_sum=$rows[29];
         $a_present=$rows[30];
         $security_deposit=$rows[31];
         $transport_deduction=$rows[32];
         $sdeposit_refund=$rows[33];
         
         
         

         if(trim($name_title))
         $name_title.='. ';
         $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
         $designation=$designation_array[$designation_id];

         $bgcolor='';
         $bgcolor1='bgcolor="#F4F4F4"';
 if($net_pay<=0){
     $bgcolor=' bgcolor="#F97A70" ';
     $bgcolor1='';
     $fee_diffstaff[]=$staff_id.' - '.$staff_name;
 }
         

         $table_content_temp.='<tr '.$bgcolor.'>
         <td height="25">'.(++$counter).'</td>
         <td>'.$staff_id.'</td>
         <td nowrap class="staff_name">'.$staff_name.'</td>
         <td nowrap class="staff_desc">'.$designation.'</td>
         <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
         <td class="text-right">'.IND_money_format("$g_basic_margin").'</td>
         <td class="text-right">'.IND_money_format("$g_d_allowance").'</td>
         <td class="text-right cls_spl_allowance">'.IND_money_format("$g_spl_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_hra_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_m_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_c_allowance").'</td>
         <td class="text-right cls_total_amount">'.IND_money_format("$g_total_amount").'</td>


         <td class="text-right cls_lop_amount">'.IND_money_format("$lop_deduction").'</td>
         <td class="text-right cls_arrear_amount">'.IND_money_format("$salary_arrear").'</td>
         <td class="text-right cls_gross_pay" '.$bgcolor1.'>'.IND_money_format("$total_salary_sum1").'</td>
         <td class="text-right cls_pf_amount">'.IND_money_format("$pf_amount").'</td>
		 <td class="text-right cls_esi_amount">'.IND_money_format("$esi_amount").'</td>   
         <td class="text-right cls_loan_amount">'.IND_money_format("$salary_advance").'</td>
         
         <td class="text-right cls_security_amount" style="display:none">'.IND_money_format("$security_deposit").'</td>
         <td class="text-right cls_transport_amount">'.IND_money_format("$transport_deduction").'</td>
		<td class="text-right cls_other_deduction">'.IND_money_format("$other_deduction").'</td>         
         <td class="text-right cls_rental_amount">'.IND_money_format("$rental_deduction").'</td>
         <td class="text-right cls_mess_amount">'.IND_money_format("$hostel_deduction").'</td>
         <td class="text-right cls_tds_amount">'.IND_money_format("$tds_deduction").'</td>
         <td class="text-right cls_ptax_amount">'.IND_money_format("$ptax_deduction").'</td>
         <td class="text-right cls_tot_deduction" '.$bgcolor1.'>'.IND_money_format("$total_deduction_sum").'</td>
         <td class="text-right cls_tot_advance">'.IND_money_format("$total_advance_sum").'</td>
         <td class="cls_sd_refund_amount">'.IND_money_format("$sdeposit_refund").'</td>
         <td class="text-right" '.$bgcolor1.'>'.IND_money_format("$net_pay").'</td>

         </tr>';
         
         
         

		 

       $sub_total_row['basic_pay']          += num($g_basic_pay);
$sub_total_row['basic_margin']       += num($g_basic_margin);
$sub_total_row['d_allowance']        += num($g_d_allowance);
$sub_total_row['spl_allowance']      += num($g_spl_allowance);
$sub_total_row['hra_allowance']      += num($g_hra_allowance);
$sub_total_row['m_allowance']        += num($g_m_allowance);
$sub_total_row['c_allowance']        += num($g_c_allowance);
$sub_total_row['total_amount']       += num($g_total_amount);
$sub_total_row['lop_deduction']      += num($lop_deduction);
$sub_total_row['salary_arrear']      += num($salary_arrear);
$sub_total_row['total_salary_sum1']  += num($total_salary_sum1);
$sub_total_row['pf_amount']          += num($pf_amount);
$sub_total_row['esi_amount']         += num($esi_amount);
$sub_total_row['salary_advance']     += num($salary_advance);
$sub_total_row['other_deduction']    += num($other_deduction);
$sub_total_row['rental_deduction']   += num($rental_deduction);
$sub_total_row['hostel_deduction']   += num($hostel_deduction);
$sub_total_row['tds_deduction']      += num($tds_deduction);
$sub_total_row['ptax_deduction']     += num($ptax_deduction);
$sub_total_row['total_deduction_sum']+= num($total_deduction_sum);
$sub_total_row['total_advance_sum']  += num($total_advance_sum);
$sub_total_row['net_pay']            += num($net_pay);
$sub_total_row['security_deposit']   += num($security_deposit);
$sub_total_row['transport_deduction']+= num($transport_deduction);
$sub_total_row['sdeposit_refund']    += num($sdeposit_refund);



         $total_row['basic_pay']+=num($g_basic_pay);
         $total_row['basic_margin']+=num($g_basic_margin);
         $total_row['d_allowance']+=num($g_d_allowance);
         $total_row['spl_allowance']+=num($g_spl_allowance);
         $total_row['hra_allowance']+=num($g_hra_allowance);
         $total_row['m_allowance']+=num($g_m_allowance);
         $total_row['c_allowance']+=num($g_c_allowance);
         $total_row['total_amount']+=num($g_total_amount);
         $total_row['lop_deduction']+=num($lop_deduction);
         $total_row['salary_arrear']+=num($salary_arrear);
         $total_row['total_salary_sum1']+=num($total_salary_sum1);
         $total_row['pf_amount']+=num($pf_amount);
         $total_row['esi_amount']+=num($esi_amount);
         $total_row['salary_advance']+=num($salary_advance);
         $total_row['other_deduction']+=num($other_deduction);
         $total_row['rental_deduction']+=num($rental_deduction);
         $total_row['hostel_deduction']+=num($hostel_deduction);
         $total_row['tds_deduction']+=num($tds_deduction);
         $total_row['ptax_deduction']+=num($ptax_deduction);
         $total_row['total_deduction_sum']+=num($total_deduction_sum);
         $total_row['total_advance_sum']+=num($total_advance_sum);
         $total_row['net_pay']+=num($net_pay);
         $total_row['security_deposit']+=num($security_deposit);
         $total_row['transport_deduction']+=num($transport_deduction);
         $total_row['sdeposit_refund']+=num($sdeposit_refund);

         if($counter%$row_per_page==0)
         {

           $page_break_str='';
           if($table_content_details)
           $page_break_str='page-break-before:always; clear:both; ';

           $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
           </tbody><tfoot>';
           $g_page_height=$g_page_height1;

		
          if($total_page_counter==1 && $f_page_counter==1)
          $table_content_details.=getFooter($sub_total_row,'Grand Total');
          else if($total_page_counter>1 && $f_page_counter==1)
          $table_content_details.=getFooter($sub_total_row,'Sub Total');
          else if($total_page_counter>1 && $f_page_counter==$total_page_counter)
          $table_content_details.=getFooter($sub_total_row,'Sub Total').
          getFooter($total_row,'Grand Total');
          else if($total_page_counter>1 && $f_page_counter>1)
          $table_content_details.=getFooter($sub_total_row,'Sub Total').
          getFooter($total_row,'Brought Forward');
           $table_content_details.='</tfoot></table>';
           if($print_setup['page_no']=='php')
           $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
            <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
            </tr></table>';
            $table_content_details.='</div>';


          $table_content_temp='';
          $sub_total_row=array();
          $f_page_counter++;
         }



     }


}
else
{
     
   /* Who is part of this payroll month, by payroll period (see payroll_period_lib.php); the list below and this clean-up use the same rule. */
   $ss_elig=cis_resign_eligible_sql($payroll_month_ref);
   $sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id, B.id FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  AND B.payroll_month='$payroll_month_ref' AND ".$ss_elig['excluded']." AND A.joined_date<'$join_date_check' ");
   while(($rows=mysqli_fetch_array($sql))!=false)
   {
       $pr_sid=$rows[0];
       $pr_pid=$rows[1];
       mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_payroll_tb SET del='0',
               updated_dt='".$a_user_dt."',
               updated_ip='".$a_user_ip."',
               updated_by='".$a_username."'
               WHERE id='".$pr_pid."' AND  staff_id='".$pr_sid."'" );
   }

    
     $sql_esi=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT esi_min FROM basic_pfesi_setup WHERE del=1 AND from_month<="'.$payroll_month_ref.'" AND to_month>="'.$payroll_month_ref.'" order by from_month DESC'));
     $f_esi_min=$sql_esi[0];
     
      $sql_bank=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  edu_setup_tb WHERE category="Bank"  AND del=1 ORDER BY category_order ASC LIMIT 0,1'));
      $init_bank=$sql_bank[0];

    /* Open-payroll speed: the per-employee master-data lookups below used to run once per employee (about 20 queries each). They are
       loaded once here, with the same WHERE as before minus the staff condition, grouped by staff, and answered from memory in the loop. */
    $ss_sal=ss_load("SELECT B.id, B.basic_pay, B.basic_margin, B.d_allowance, B.hra_allowance, B.m_allowance, B.c_allowance, B.total_amount, B.pf_calculation, B.esi_calculation, B.staff_id".(cis_spl_columns_exist()['salary'] ? ', B.spl_allowance' : '')." FROM salary_tb AS B WHERE B.del=1 AND B.from_date<='$payroll_month_ref' AND (B.to_date>='$payroll_month_ref' OR B.to_date='0000-00-00') ORDER BY B.id DESC", 'staff_id');
    $ss_desg=ss_load("SELECT * FROM staff_designation_tb WHERE del=1 AND is_academic=1 ORDER BY id DESC", 'staff_id');
    $ss_pay=ss_load("SELECT id, staff_id, del, a_llp, scheduled_days, f_llp FROM staff_payroll_tb WHERE payroll_month='$payroll_month_ref' ORDER BY id", 'staff_id');
    $ss_lopded=ss_load("Select * from salary_lop_deductions where del=1 AND salary_month = '$payroll_month_ref'", 'staff_id');
    $ss_arrear=ss_load("Select * from salary_arrear where del=1 AND r_form_month<= '$payroll_month_ref' AND r_to_month>='$payroll_month_ref'", 'staff_id');
    $ss_hmonth_str=" AND hold_month!='$payroll_month_ref' AND hold_month NOT LIKE '$payroll_month_ref,%' AND hold_month NOT LIKE  '%,$payroll_month_ref' AND hold_month NOT LIKE  '%,$payroll_month_ref,%' ";
    $ss_advance=ss_load("Select * from salary_advance where del=1 AND a_open_month<= '$payroll_month_ref' AND
         ((a_close_month>='$payroll_month_ref' AND status=0 $ss_hmonth_str) OR
         (a_close_month>'$payroll_month_ref' AND status=1 $ss_hmonth_str)  OR
         (salary_month='$payroll_month_ref'))", 'staff_id');
    $ss_secdep=ss_load("Select * from security_deposit where del=1 AND a_open_month<= '$payroll_month_ref' AND
         ((a_close_month>='$payroll_month_ref' AND status=0) OR
         (a_close_month>'$payroll_month_ref' AND status=1)  OR
         (salary_month='$payroll_month_ref'))", 'staff_id');
    $ss_deduct=ss_load("Select * from salary_deductions where del=1 AND salary_month = '$payroll_month_ref'", 'staff_id');
    $ss_rental=ss_load("Select A.rental_amount, A.room_id, B.s_id AS ss_sid from hostel_rental_tb AS A INNER JOIN  staff_hostel_tb AS B ON A.room_id = B.room_no where A.del=1 AND B.del=1 AND B.from_month<= '$payroll_month_ref' AND (B.to_month>='$payroll_month_ref' OR B.to_month='0000-00-00') AND B.stay_type='Quarters' AND B.rental_fee=1", 'ss_sid');
    $ss_hostel=ss_load("Select A.rental_amount, A.room_id, B.s_id AS ss_sid from hostel_rental_tb AS A INNER JOIN  staff_hostel_tb AS B ON A.room_id = B.room_no where A.del=1 AND B.del=1 AND B.from_month<= '$payroll_month_ref' AND (B.to_month>='$payroll_month_ref' OR B.to_month='0000-00-00') AND B.stay_type='Hostel' AND B.rental_fee=1", 'ss_sid');
    $ss_hrental=ss_load("Select A.rental_amount, A.room_id, B.s_id AS ss_sid from hostel_rental_tb AS A INNER JOIN  staff_hostel_tb AS B ON A.room_id = B.room_no where A.del=1 AND B.del=1 AND B.from_month<= '$payroll_month_ref' AND (B.to_month>='$payroll_month_ref' OR B.to_month='0000-00-00')  AND B.rental_fee=0", 'ss_sid');
    $ss_tds=ss_load("Select * from salary_tds where del=1 AND salary_month = '$payroll_month_ref'", 'staff_id');
    $ss_transport=ss_load("SELECT * FROM staff_transport_setup_tb WHERE del=1  AND enable_disable=1", 'staff_id');
    $ss_advpay=ss_load("Select * from salary_advance where del=1 AND a_issue_month='$payroll_month_ref'", 'staff_id');
    $ss_cheque=ss_load("Select * from salary_cheque where del=1 AND salary_month = '$payroll_month_ref' AND pay_cheque=1", 'staff_id');
    /*$sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.joined_date, A.releaving_date, B.id, B.basic_pay, B.basic_margin, B.d_allowance, B.hra_allowance, B.m_allowance, B.c_allowance, B.total_amount, B.pf_calculation, B.esi_calculation, A.b_ac_no, A.b_name FROM staff_profile_tb AS A INNER JOIN salary_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND A.att_category!='' $search_category_ref AND (A.releaving_date ='0000-00-00' OR A.releaving_date>'$payroll_month_ref') AND B.from_date<='$payroll_month_ref' AND (B.to_date>='$payroll_month_ref' OR B.to_date='0000-00-00') $staff_order_str "; */
    
     $sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.joined_date, A.releaving_date, A.b_ac_no, A.b_name FROM staff_profile_tb AS A  WHERE A.del=1  AND A.att_category!='' $search_category_ref AND ".$ss_elig['eligible']." AND A.joined_date<'$join_date_check'   $staff_order_str ";
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     $total_counter=mysqli_num_rows($result);
     $total_page_counter=ceil($total_counter/$row_per_page);
     $f_page_counter=1;
     $counter=0;
     while(($rows=mysqli_fetch_array($result))!=false)
     {
         $s_id = $rows[0];
         $staff_id=$rows[1];
         $name_title=$rows[2];
         $staff_name=$rows[3];
         $staff_initial=$rows[4];
         $att_category=$rows[5];
         $joined_date=$rows[6];
         $releaving_date=$rows[7]; 
         $g_b_ac_no=$rows[8];
         $g_b_name=$rows[9];
         $ss_progress_staff=$staff_id;
         
         
         $sql_sal=$ss_sal[$s_id][0] ?? null;   // newest salary row covering the month (loaded once, ORDER BY id DESC)
         $g_id=$sql_sal[0];
              $g_basic_pay=floatval($sql_sal[1]);
$g_basic_margin=floatval($sql_sal[2]);
$g_d_allowance=floatval($sql_sal[3]);
$g_spl_allowance=floatval($sql_sal['spl_allowance'] ?? 0);   // Special Allowance: its own salary_tb column, separate from DA
$g_hra_allowance=floatval($sql_sal[4]);
$g_m_allowance=floatval($sql_sal[5]);
$g_c_allowance=floatval($sql_sal[6]);
         $g_total_amount=floatval($sql_sal[7]);
         $g_pf_calculation=floatval($sql_sal[8]);
         $g_esi_calculation=floatval($sql_sal[9]);

         $acat=$att_category;



         //$sql_sal=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  salary_tb WHERE del=1 AND staff_id="'.$s_id.'" AND from_date<="'.$payroll_month_ref.'" AND (to_date>="'.$payroll_month_ref.'" OR to_date="0000-00-00") ORDER BY from_date DESC'));

         if(trim($name_title))
         $name_title.='. ';
         $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
         $designation='';
         $designation_id='';
         $result_search=$ss_desg[$s_id] ?? array();
         if(count($result_search)>0)
         {
         $row_search=$result_search[0];
         $designation_id=$row_search['designation'];
         $designation=$designation_array[$designation_id];
         }


         ////////////////////////Get Data From Payroll Setup////////////
         $src_pf_calculation=$ptarray[$acat]['pf_calculation'];
         $src_pf_percentage=$ptarray[$acat]['pf_percentage'];
         $src_salary_limit=$ptarray[$acat]['salary_limit'];
         $src_pf_amount=$ptarray[$acat]['pf_amount'];
         $src_esi_calculation=$ptarray[$acat]['esi_calculation'];
         $src_esi_limit=$ptarray[$acat]['esi_limit'];
         $src_esi_percentage=$ptarray[$acat]['esi_amount'];
         $src_payroll_start=$ptarray[$acat]['payroll_start'];
         $src_payroll_day_type=$ptarray[$acat]['day_type'];
         $src_statutory_basis=cis_statutory_basis($ptarray[$acat]['statutory_basis'] ?? 'GROSS');


         $g_total_amount=0;
         if($ptarray[$acat]['basic_pay']==1)
          $g_total_amount+=$g_basic_pay;
         else
          $g_basic_pay=0;
         if($ptarray[$acat]['basic_margin']==1)
          $g_total_amount+=$g_basic_margin;
         else
          $g_basic_margin=0;
         if($ptarray[$acat]['hra_allowance']==1)
          $g_total_amount+=$g_hra_allowance;
         else
          $g_hra_allowance=0;
         if($ptarray[$acat]['d_allowance']==1)
          $g_total_amount+=$g_d_allowance;
         else
          $g_d_allowance=0;
         if(($ptarray[$acat]['spl_allowance'] ?? 0)==1)
          $g_total_amount+=$g_spl_allowance;
         else
          $g_spl_allowance=0;
         if($ptarray[$acat]['m_allowance']==1)
          $g_total_amount+=$g_m_allowance;
         else
          $g_m_allowance=0;
         if($ptarray[$acat]['c_allowance']==1)
          $g_total_amount+=$g_c_allowance;
         else
          $g_c_allowance=0;

         $salary_per_day=0;
         $lop_deduction=0;
         $salary_arrear=0;
         $salary_advance=0;
         
         $security_deposit=0;
         $transport_deduction=0;
         $sdeposit_refund=0;
         
         $total_salary_sum1=$g_total_amount;
         $pf_amount=0;
         $esi_amount=0;
         $other_deduction=0;
         $rental_deduction=0;
         $hostel_deduction=0;
         $tds_deduction=0;
         $ptax_deduction=0;
         $join_releave_days=0;
         $arrear_ref_id='';
         $loan_ref_id='';
         $sdeposit_id='';
         $rental_ref_id='';
         $m_rental_ref_id='';
         $h_rental_ref_id='';
         $h_rental_deduction=0;
         $advance_id='';
         $total_advance_sum=0;

         // Per-employee state: these were only reset further down, so the value left by the previous employee in the loop
         // was added to this employee's LOP before being reset (a mid-period joiner raised the next employee's LOP).
         $join_date_deduction=0;
         $releaving_date_deduction=0;

         ///////////////Restore a payroll row hidden by the relieving-date clean-up/////////////////
         // This employee is listed, so they are eligible for the month (e.g. the resignation date was corrected or cleared).
         // Their attendance row (a_llp, scheduled_days, f_llp) may still be soft-deleted (del=0); without restoring it an empty
         // row is inserted below and the whole salary is deducted as LOP.
         $live_pay_row=null; $dead_pay_row=null;
         foreach(ss_get($ss_pay,$s_id) as $ss_pr)          // this employee's rows for the month, ordered by id
         {
              if($ss_pr['del']==1) { if($live_pay_row===null) $live_pay_row=$ss_pr; }
              else if($ss_pr['del']==0) $dead_pay_row=$ss_pr;   // highest id wins
         }
         if($live_pay_row===null && $dead_pay_row!==null)
         {
              mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_payroll_tb SET del='1', updated_dt='".$a_user_dt."', updated_ip='".$a_user_ip."', updated_by='".$a_username."' WHERE id='".$dead_pay_row['id']."'");
              $live_pay_row=$dead_pay_row;
         }

         ///////////////Get LOP Days/////////////////
         $sql_sub=$live_pay_row ? array($live_pay_row['a_llp'],$live_pay_row['scheduled_days'],$live_pay_row['f_llp']) : null;
        //  $f_lop_days = $sql_sub[2] ? $sql_sub[2]: $sql_sub[0];   // falls back on any falsy value
        //  $f_total_days=$sql_sub[1];

        // echo $f_total_days;

        $a_lop = $sql_sub[0] ?? 0;      // ?? also prevents warnings if no row is found
$f_lop = $sql_sub[2] ?? null;

// Use final LOP if it has been entered (even when it is 0), otherwise actual LOP
$f_lop_days   = ($f_lop !== null && $f_lop !== '') ? $f_lop : $a_lop;
$f_total_days = (float) ($sql_sub[1] ?? 0);

// Only add join_date_deduction if LOP was NOT manually modified
if($f_lop === null || $f_lop === '') {
    $f_lop_days = max(0, (float) $f_lop_days + (float) $join_date_deduction);
}
        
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
              if($src_payroll_day_type==1)
              $join_date_deduction=0;
              else
             $join_date_deduction=$interval->d;
             // Only add joining date deduction if LOP was NOT manually modified
             if($f_lop === null || $f_lop === '') {
                $f_lop_days = (int)$f_lop_days + (int)$join_date_deduction;
             }

         }
         if($releaving_date!='0000-00-00' && strtotime($releaving_date)<strtotime($prevoius_month_end))
         {
              $date1 = new DateTime($prevoius_month_end);
              $date2 = new DateTime($releaving_date);
              $interval = $date1->diff($date2);
              if($src_payroll_day_type==1)
              $releaving_date_deduction=0;
              else
              $releaving_date_deduction=$interval->d;
              // Only add relieving date deduction if LOP was NOT manually modified
              if($f_lop === null || $f_lop === '') {
                  $f_lop_days+=$releaving_date_deduction;
              }
         }
         if($src_payroll_day_type==1)
         $join_releave_days=0;
         else
         $join_releave_days=$join_date_deduction+$releaving_date_deduction;




         if($f_total_days>0)
         $salary_per_day=($g_total_amount/$f_total_days);
         if($f_lop_days>=$f_total_days)
         $lop_deduction=$g_total_amount;
         else
         $lop_deduction=round(($f_lop_days*$salary_per_day),0);
         //////////////Other Deduction//////////////
        $sql_arrear=ss_get($ss_lopded,$s_id);
        foreach($sql_arrear as $row_arrear)
        {
    /* PHP 8: the amount columns are varchar, and an empty or non-numeric value used to count as 0 but now throws a TypeError that kills the whole page
       (blank content, spinner forever). The additions below cast the stored amount to a number, as PHP 7 did; valid numbers are unaffected. */
             $lop_deduction+=(float)$row_arrear['d_amount'];
        }
        
         //////////////Salary Arrear//////////////
         $sql_arrear=ss_get($ss_arrear,$s_id);
         foreach($sql_arrear as $row_arrear)
         {
              $r_form_month=$row_arrear['r_form_month'];
              $r_to_month=$row_arrear['r_to_month'];
              $r_amount=$row_arrear['r_amount'];
              $r_close_amount=$row_arrear['r_close_amount'];
              $arrear_ref_id.=$row_arrear['id'].',';
              if($r_to_month==$payroll_month_ref)
              $salary_arrear+=(float)$r_close_amount;
              else
              $salary_arrear+=(float)$r_amount;
         }
         if($arrear_ref_id)$arrear_ref_id=substr($arrear_ref_id,0,-1);

         $total_salary_sum1-=$lop_deduction;
         $total_salary_sum1+=$salary_arrear;
         
         $pf_calc=$esi_calc=0;
         // Statutory Calculation Basis (Payroll Setup): the figure the PF/ESI limits and percentages use. GROSS = the earned salary above (unchanged),
         // BASIC_DA / BASIC / BASIC_HRA = its Basic Pay + DA / Basic Pay / Basic Pay + HRA share. Gross wages, LOP, arrears and every other amount are not affected.
         $statutory_base=cis_statutory_earned_base(array('basic_pay'=>$g_basic_pay,'d_allowance'=>$g_d_allowance,'spl_allowance'=>$g_spl_allowance,'hra_allowance'=>$g_hra_allowance,'total_amount'=>$g_total_amount), $src_statutory_basis, $total_salary_sum1);
         /////////PF Calculation/////////
         if($src_pf_calculation==1 && $g_pf_calculation==1)
         {
             $pf_calc=1; 
             if($statutory_base>=$src_salary_limit)
             $pf_amount=$src_pf_amount;
             else
             $pf_amount=round((($statutory_base/100)*$src_pf_percentage),0);
         }
         /////////ESI Calculation/////////
         if($src_esi_calculation==1 && $g_esi_calculation==1)
         {
           
             if($statutory_base<=$src_esi_limit){
                 $esi_calc=1;
                 if($statutory_base>$f_esi_min)
                 $esi_amount=round((($statutory_base/100)*$src_esi_percentage),0);
             }
             else
                 $esi_calc=2;
             
         }

         //////////////Salary Advance//////////////
         $hmonth_str=" AND hold_month!='$payroll_month_ref' AND hold_month NOT LIKE '$payroll_month_ref,%' AND hold_month NOT LIKE  '%,$payroll_month_ref' AND hold_month NOT LIKE  '%,$payroll_month_ref,%' ";
         $sql_arrear=ss_get($ss_advance,$s_id);
         foreach($sql_arrear as $row_arrear)
         {
              $a_open_month=$row_arrear['a_open_month'];
              $a_close_month=$row_arrear['a_close_month'];
              $a_deduct_amount=$row_arrear['a_deduct_amount'];
              $a_close_amount=$row_arrear['close_amount'];
              $a_salary_month=$row_arrear['salary_month'];
              $a_salary_amount=$row_arrear['salary_amount'];
              $loan_ref_id.=$row_arrear['id'].',';
              if($a_salary_month==$payroll_month_ref && $a_salary_amount>0)
              $salary_advance+=(float)$a_salary_amount;
              else
              $salary_advance+=(float)$a_deduct_amount;
         }
         if($loan_ref_id)$loan_ref_id=substr($loan_ref_id,0,-1);
         
         
         //////////////Security Deposit//////////////
         $lastDayOfMonth1=date('Y-m-d',strtotime($payroll_month_ref.' +1 month  -1 day'));
         if($releaving_date!="0000-00-00" && $releaving_date>=$payroll_month_ref && $lastDayOfMonth1>=$releaving_date)
         {
             $security_deposit_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select id from security_deposit where del=1 AND staff_id='$s_id'");
             if(mysqli_num_rows($security_deposit_check)>0)
             {
                $security_deposit_res=mysqli_fetch_array($security_deposit_check);
                $sec_deposit_id=$security_deposit_res['id'];
                
                $sec_deposit_refund_res=mysqli_fetch_array(mysqli_query(($GLOBALS["mysqli_pms"] ?? $GLOBALS["__CIS_MYSQLI"]),"select sum(security_deposit) from staff_payroll_tb where staff_id='$s_id' AND sdeposit_id='$sec_deposit_id' AND payroll_month!='$payroll_month_ref' AND del=1"));
                $sdeposit_refund=$sec_deposit_refund_res[0]+0;
             }
         }
         else
         {
            $sql_arrear=ss_get($ss_secdep,$s_id);
        
             if(count($sql_arrear)>0)
             {
        //           echo "Select * from security_deposit where del=1 AND staff_id='$s_id' AND  a_open_month<= '$payroll_month_ref' AND
        //  ((a_close_month>='$payroll_month_ref' AND status=0) OR
        //  (a_close_month>'$payroll_month_ref' AND status=1)  OR
        //  (salary_month='$payroll_month_ref')) ";
                 foreach($sql_arrear as $row_arrear)
                 {
                      $a_open_month=$row_arrear['a_open_month'];
                      $a_close_month=$row_arrear['a_close_month'];
                      $a_deduct_amount=$row_arrear['a_deduct_amount'];
                      $a_close_amount=$row_arrear['close_amount'];
                      $a_salary_month=$row_arrear['salary_month'];
                      $a_salary_amount=$row_arrear['salary_amount'];
                      $sdeposit_id.=$row_arrear['id'].',';
                      if($a_salary_amount==$payroll_month_ref)
                      $security_deposit+=(float)$a_salary_amount;
                      if($a_close_month==$payroll_month_ref)
                      $security_deposit+=(float)$a_close_amount;
                      else
                      $security_deposit+=(float)$a_deduct_amount;
                 } 
             }
         }
         
         if($sdeposit_id)$sdeposit_id=substr($sdeposit_id,0,-1);
         

        //////////////Other Deduction//////////////
        $sql_arrear=ss_get($ss_deduct,$s_id);
        foreach($sql_arrear as $row_arrear)
        {
             //$other_deduction+=$row_arrear['d_amount'];
             $other_deduction += (float)($row_arrear['d_amount'] ?? 0);
             
        }



        //////////////Rental Deduction//////////////
        $sql_arrear=ss_get($ss_rental,$s_id);
        foreach($sql_arrear as $row_arrear)
        {
            $rental_deduction+=(float)$row_arrear[0];
            $rental_ref_id.=$row_arrear[1].',';
        }
        if($rental_ref_id)$rental_ref_id=substr($rental_ref_id,0,-1);
		
		//////////////Hostel Deduction//////////////
        $sql_arrear=ss_get($ss_hostel,$s_id);
        foreach($sql_arrear as $row_arrear)
        {
            $hostel_deduction+=(float)$row_arrear[0];
            $m_rental_ref_id.=$row_arrear[1].',';
        }
        if($m_rental_ref_id)$m_rental_ref_id=substr($m_rental_ref_id,0,-1);

        //////////////Free Rental Deduction//////////////
        $sql_arrear=ss_get($ss_hrental,$s_id);
        foreach($sql_arrear as $row_arrear)
        {
            $h_rental_deduction+=(float)$row_arrear[0];
            $h_rental_ref_id.=$row_arrear[1].',';
        }
        if($h_rental_ref_id)$h_rental_ref_id=substr($h_rental_ref_id,0,-1);

        //////////////TDS Deduction//////////////
        $sql_arrear=ss_get($ss_tds,$s_id);
        foreach($sql_arrear as $row_arrear)
        {
             //$tds_deduction+=$row_arrear['tds_amount'];
         $tds_deduction += isset($row_arrear['tds_amount']) && is_numeric($row_arrear['tds_amount'])
    ? (float)$row_arrear['tds_amount']
    : 0;
        }

        //////////////Ptax Deduction//////////////
       /* $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select * from salary_ptax where del=1 AND staff_id='$s_id' AND  salary_month = '$payroll_month_ref'  ");
        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
        {
             $ptax_deduction+=$row_arrear['d_amount'];
        } */
        $last_sal_month=$prev_sal_month='';
        $ptax_cal=0;
        $p_month=date('n',strtotime($payroll_month_ref));
        if($p_month==3 || $p_month==9){
          $last_sal_month=date('Y-m-d',strtotime($payroll_month_ref.' -5 month')); 
          $prev_sal_month=date('Y-m-d',strtotime($payroll_month_ref.' -1 month')); 
          $ptax_cal=1;
        } 
        // Relieving-month professional tax: only in the payroll month that contains the resignation date (same window the security deposit
        // refund above uses). Without the upper bound a resignation date in a LATER month charged this tax in every earlier month as well.
        else if($releaving_date && $releaving_date!='0000-00-00' && strtotime($releaving_date)>=strtotime($payroll_month_ref) && strtotime($releaving_date)<=strtotime($payroll_month_ref.' +1 month -1 day')){
          $r_month=date('n',strtotime($releaving_date));
          if($r_month>3 && $r_month<9)
          {
            $last_sal_month=date('Y',strtotime($payroll_month_ref)).'-04-01'; 
            $prev_sal_month=date('Y-m-d',strtotime($releaving_date.' -1 month')); 
          }
          else if($r_month>9 || $r_month<3)
          {
            if($r_month>9)
             $last_sal_month=date('Y',strtotime($payroll_month_ref)).'-10-01'; 
            else
             $last_sal_month=date('Y',strtotime($payroll_month_ref.' -1 year')).'-10-01'; 
            $prev_sal_month=date('Y-m-d',strtotime($releaving_date.' -1 month')); 
          }
          $ptax_cal=1; 
        }
        if($ptax_cal==1)
        {
          $ptax_grosspay=$total_salary_sum1;
          if($last_sal_month && $prev_sal_month){
           $sql_ptax=array(ss_ptax_history_sum($s_id,$last_sal_month,$prev_sal_month,$payroll_month_ref));
           $ptax_grosspay+=$sql_ptax[0]; 
          }
          if($ptax_grosspay>75000)
            $ptax_deduction=1250;
          else if($ptax_grosspay>60000)
            $ptax_deduction=1105;
          else if($ptax_grosspay>45000)
            $ptax_deduction=735;
          else if($ptax_grosspay>30000)
            $ptax_deduction=375;
          else if($ptax_grosspay>20000)
            $ptax_deduction=150; 
        }
        
        
        $lastDayOfMonth=date('Y-m-d',strtotime($payroll_month_ref.' +1 month  -1 day'));
        
       
        
        // if($s_id==905)
        // {
        //   echo $firstDayDateTime."-".$lastDayOfMonth;  
        // }
        
        //////transport deduction////////
        
        $transport_deduction_sel=ss_get($ss_transport,$s_id);
        if(count($transport_deduction_sel)>0)
        {
            $transport_deduction_res=$transport_deduction_sel[0];
            $joureny_discontine=$transport_deduction_res['journey_discontinue'];
            $disc_date=$transport_deduction_res['disc_date'];
            $stop_id=$transport_deduction_res['stoping_name'];
            
            // echo $disc_date;
            $stop_amount_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT fee_amount FROM  transport_fee_tb WHERE stop_id='$stop_id' AND del=1"));
            $transport_fee=$stop_amount_res[0];
            
            if($joureny_discontine==1)
            {
                if($disc_date!="0000-00-00" )
                {
                    if( $payroll_month_ref<=$disc_date && $lastDayOfMonth>=$disc_date)
                    {
                       $transport_deduction=(float)$transport_fee;
                    }
                    else
                    {
                      $transport_deduction=0;  
                    }
                   
                }
                
            }
            else
            {
                $transport_deduction=(float)$transport_fee;
            }
            
            
        }
        
          
        //////////////Salary Advance Pay//////////////
         
         $sql_arrear=ss_get($ss_advpay,$s_id);
         foreach($sql_arrear as $row_arrear)
         { 
              $a_salary_amount=$row_arrear['a_amount'];
              $advance_id.=$row_arrear['id'].','; 
              $total_advance_sum+=(float)$a_salary_amount;
         }
         if($advance_id)$advance_id=substr($advance_id,0,-1);
         

          $total_deduction_sum=$pf_amount + $esi_amount + $salary_advance + $other_deduction + $rental_deduction + $hostel_deduction + $tds_deduction + $ptax_deduction+$security_deposit +$transport_deduction + 0;
          $net_pay=(($total_salary_sum1+$total_advance_sum)-$total_deduction_sum);




          /////////////Payment Type/////////////////
          $pay_method='Cheque';
          if(trim($g_b_ac_no))
          $pay_method=$g_b_ac_no;
          //////////////Force Change to cheque//////////////
          $sql_cheque=count(ss_get($ss_cheque,$s_id))+0;
          if($sql_cheque>0)
          $pay_method='Cheque';




          $bank_name=$init_bank;
          if(trim($g_b_name))
          $bank_name=$g_b_name;
          // Free text from the staff profile (an account number may start with an apostrophe): escaped for the queries below, stored exactly as entered.
          $pay_method_sql=mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], (string)$pay_method);
          $bank_name_sql=mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], (string)$bank_name);


          $pcal_id=$live_pay_row['id'] ?? '';   // the employee's live payroll row, found (or restored) above
 
  
         
          if($pcal_id=='')
          {
               mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_payroll_tb(staff_id, designation, payroll_month, basic_pay, basic_margin, d_allowance, hra_allowance, m_allowance, c_allowance, total_amount, lop_amount, arrear_amount, gross_pay, pf_amount, esi_amount, loan_amount, other_deduction, rental_amount, hostel_amount, tds_amount, prof_tax, total_deduction, net_pay, pay_type, pay_bank, join_releave, arrear_id, loan_id, room_id, m_room_id, h_room_id, h_rental_amount, advance_id, advance_amount, pf_calculate, esi_calculate, created_dt, created_ip, created_by,security_deposit,transport_deduction,sdeposit_id,sdeposit_refund) VALUES ('$s_id', '$designation_id', '$payroll_month_ref', '$g_basic_pay', '$g_basic_margin', '$g_d_allowance', '$g_hra_allowance', '$g_m_allowance', '$g_c_allowance', '$g_total_amount', '$lop_deduction', '$salary_arrear', '$total_salary_sum1', '$pf_amount', '$esi_amount', '$salary_advance', '$other_deduction', '$rental_deduction', '$hostel_deduction', '$tds_deduction', '$ptax_deduction',
               '$total_deduction_sum', '$net_pay', '$pay_method_sql', '$bank_name_sql', '$join_releave_days', '$arrear_ref_id', '$loan_ref_id', '$rental_ref_id', '$m_rental_ref_id', '$h_rental_ref_id', '$h_rental_deduction', '$advance_id', '$total_advance_sum', '$pf_calc', '$esi_calc', '$a_user_dt', '$a_user_ip', '$a_username','$security_deposit','$transport_deduction','$sdeposit_id','$sdeposit_refund')");
               $new_pay_id=(int)mysqli_insert_id($GLOBALS["__CIS_MYSQLI"]);   // captured right after the INSERT: the follow-up UPDATEs below reset mysqli_insert_id() to 0
          }
          else
          {
               mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_payroll_tb SET
               designation='".$designation_id."',
               basic_pay='".$g_basic_pay."',
               basic_margin='".$g_basic_margin."',
               d_allowance='".$g_d_allowance."',
               hra_allowance='".$g_hra_allowance."',
               m_allowance='".$g_m_allowance."',
               c_allowance='".$g_c_allowance."',
               total_amount='".$g_total_amount."',
               lop_amount='".$lop_deduction."',
               arrear_amount='".$salary_arrear."',
               gross_pay='".$total_salary_sum1."',
               pf_amount='".$pf_amount."',
               esi_amount='".$esi_amount."',
               loan_amount='".$salary_advance."',
               other_deduction='".$other_deduction."',
               rental_amount='".$rental_deduction."',
			   hostel_amount='".$hostel_deduction."',
               tds_amount='".$tds_deduction."',
               prof_tax='".$ptax_deduction."',
               total_deduction='".$total_deduction_sum."',
               join_releave='".$join_releave_days."',
               arrear_id='".$arrear_ref_id."',
               loan_id='".$loan_ref_id."',
               room_id='".$rental_ref_id."',
               m_room_id='".$m_rental_ref_id."',
               h_room_id='".$h_rental_ref_id."',
               h_rental_amount='".$h_rental_deduction."',
               net_pay='".$net_pay."',
               pay_type='".$pay_method_sql."',
               pay_bank='".$bank_name_sql."',
               advance_id='".$advance_id."',
               advance_amount='".$total_advance_sum."',
               pf_calculate='".$pf_calc."', 
               esi_calculate='".$esi_calc."',
                security_deposit='".$security_deposit."',
               transport_deduction='".$transport_deduction."',
               sdeposit_id='".$sdeposit_id."',
               sdeposit_refund='".$sdeposit_refund."',
               updated_dt='".$a_user_dt."',
               updated_ip='".$a_user_ip."',
               updated_by='".$a_username."'
               WHERE id='".$pcal_id."'");
          }
          // The Special Allowance of this month (its own column, written on its own so the statement still works before database_updates/005).
          if(cis_spl_columns_exist()['payroll'])
          {
               $sp_row_id=($pcal_id!='') ? $pcal_id : $new_pay_id;
               if((int)$sp_row_id>0)
               mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_payroll_tb SET spl_allowance='".round((float)$g_spl_allowance,2)."' WHERE id='".(int)$sp_row_id."'");
          }
          // Remember which figure the PF/ESI of this month were calculated on, so the EPF reports of this (closed) month stay the same if the setting changes later.
          if(cis_statutory_columns_exist()['payroll'])
          {
               $sb_row_id=($pcal_id!='') ? $pcal_id : $new_pay_id;
               if((int)$sb_row_id>0)
               mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_payroll_tb SET statutory_base='".round((float)$statutory_base,2)."' WHERE id='".(int)$sb_row_id."'");
          }
         $bgcolor='';
         $bgcolor1='bgcolor="#F4F4F4"';
 if($net_pay<=0){
     $bgcolor=' bgcolor="#F97A70" ';
     $bgcolor1='';
     $fee_diffstaff[]=$staff_id.' - '.$staff_name;
 }
         
         $table_content_temp.='<tr '.$bgcolor.'>
         <td height="25">'.(++$counter).'</td>
         <td>'.$staff_id.'</td>
         <td nowrap class="staff_name">'.$staff_name.'</td>
         <td nowrap class="staff_desc">'.$designation.'</td>
         <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
         <td class="text-right">'.IND_money_format("$g_basic_margin").'</td>
         <td class="text-right">'.IND_money_format("$g_d_allowance").'</td>
         <td class="text-right cls_spl_allowance">'.IND_money_format("$g_spl_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_hra_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_m_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_c_allowance").'</td>
         <td class="text-right cls_total_amount">'.IND_money_format("$g_total_amount").'</td>


         <td class="text-right cls_lop_amount">'.IND_money_format("$lop_deduction").'</td>
         <td class="text-right cls_arrear_amount">'.IND_money_format("$salary_arrear").'</td>
         <td class="text-right cls_gross_pay" '.$bgcolor1.'>'.IND_money_format("$total_salary_sum1").'</td>
         <td class="text-right cls_pf_amount">'.IND_money_format("$pf_amount").'</td>
		 <td class="text-right cls_esi_amount">'.IND_money_format("$esi_amount").'</td>
         <td class="text-right cls_loan_amount">'.IND_money_format("$salary_advance").'</td>
         <td class="text-right cls_security_amount" style="display:none;">'.IND_money_format("$security_deposit").'</td>


         <td class="text-right cls_transport_amount">'.IND_money_format("$transport_deduction").'</td>
		 <td class="text-right cls_other_deduction">'.IND_money_format("$other_deduction").'</td>    
         <td class="text-right cls_rental_amount">'.IND_money_format("$rental_deduction").'</td>
         <td class="text-right cls_mess_amount">'.IND_money_format("$hostel_deduction").'</td>
         <td class="text-right cls_tds_amount">'.IND_money_format("$tds_deduction").'</td>
         <td class="text-right cls_ptax_amount">'.IND_money_format("$ptax_deduction").'</td>
         <td class="text-right cls_tot_deduction" '.$bgcolor1.'>'.IND_money_format("$total_deduction_sum").'</td>
         <td class="text-right cls_tot_advance">'.IND_money_format("$total_advance_sum").'</td>
         <td class="cls_sd_refund_amount">'.IND_money_format("$sdeposit_refund").'</td>
         <td class="text-right" '.$bgcolor1.'>'.IND_money_format("$net_pay").'</td>

         </tr>';
         
         
       


         $sub_total_row['basic_pay']+=$g_basic_pay;
         $sub_total_row['basic_margin']+=$g_basic_margin;
         $sub_total_row['d_allowance']+=$g_d_allowance;
         $sub_total_row['spl_allowance']+=$g_spl_allowance;
         $sub_total_row['hra_allowance']+=$g_hra_allowance;
         $sub_total_row['m_allowance']+=$g_m_allowance;
         $sub_total_row['c_allowance']+=$g_c_allowance;
         $sub_total_row['total_amount']+=$g_total_amount;
         $sub_total_row['lop_deduction']+=$lop_deduction;
         $sub_total_row['salary_arrear']+=$salary_arrear;
         $sub_total_row['total_salary_sum1']+=$total_salary_sum1;
         $sub_total_row['pf_amount']+=$pf_amount;
         $sub_total_row['esi_amount']+=$esi_amount;
         $sub_total_row['salary_advance']+=$salary_advance;
         $sub_total_row['other_deduction']+=$other_deduction;
         $sub_total_row['rental_deduction']+=$rental_deduction;
         $sub_total_row['hostel_deduction']+=$hostel_deduction;
         $sub_total_row['tds_deduction']+=$tds_deduction;
         $sub_total_row['ptax_deduction']+=$ptax_deduction;
         $sub_total_row['total_deduction_sum']+=$total_deduction_sum;
         $sub_total_row['total_advance_sum']+=$total_advance_sum;
         $sub_total_row['net_pay']+=$net_pay;
         $sub_total_row['security_deposit']+=$security_deposit;
         $sub_total_row['transport_deduction']+=$transport_deduction;
         $sub_total_row['sdeposit_refund']+=$sdeposit_refund;



         $total_row['basic_pay']+=$g_basic_pay;
         $total_row['basic_margin']+=$g_basic_margin;
         $total_row['d_allowance']+=$g_d_allowance;
         $total_row['spl_allowance']+=$g_spl_allowance;
         $total_row['hra_allowance']+=$g_hra_allowance;
         $total_row['m_allowance']+=$g_m_allowance;
         $total_row['c_allowance']+=$g_c_allowance;
         $total_row['total_amount']+=$g_total_amount;
         $total_row['lop_deduction']+=$lop_deduction;
         $total_row['salary_arrear']+=$salary_arrear;
         $total_row['total_salary_sum1']+=$total_salary_sum1;
         $total_row['pf_amount']+=$pf_amount;
         $total_row['esi_amount']+=$esi_amount;
         $total_row['salary_advance']+=$salary_advance;
         $total_row['other_deduction']+=$other_deduction;
         $total_row['rental_deduction']+=$rental_deduction;
         $total_row['hostel_deduction']+=$hostel_deduction;
         $total_row['tds_deduction']+=$tds_deduction;
         $total_row['ptax_deduction']+=$ptax_deduction;
         $total_row['total_deduction_sum']+=$total_deduction_sum;
         $total_row['total_advance_sum']+=$total_advance_sum;
         $total_row['net_pay']+=$net_pay;
         $total_row['security_deposit']+=$security_deposit;
         $total_row['transport_deduction']+=$transport_deduction;
         $total_row['sdeposit_refund']+=$sdeposit_refund;

         if($counter%$row_per_page==0)
         {
              $page_break_str='';
             if($table_content_details)
             $page_break_str='page-break-before:always; clear:both; ';

             $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
             </tbody><tfoot>';
             $g_page_height=$g_page_height1;

          if($total_page_counter==1 && $f_page_counter==1)
          $table_content_details.=getFooter($sub_total_row,'Grand Total');
          else if($total_page_counter>1 && $f_page_counter==1)
          $table_content_details.=getFooter($sub_total_row,'Sub Total');
          else if($total_page_counter>1 && $f_page_counter==$total_page_counter)
          $table_content_details.=getFooter($sub_total_row,'Sub Total').
          getFooter($total_row,'Grand Total');
          else if($total_page_counter>1 && $f_page_counter>1)
          $table_content_details.=getFooter($sub_total_row,'Sub Total').
          getFooter($total_row,'Brought Forward');
           $table_content_details.='</tfoot></table>';
           if($print_setup['page_no']=='php')
           $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
            <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
            </tr></table>';
            $table_content_details.='</div>';

          $table_content_temp='';
          $sub_total_row=array();
          $f_page_counter++;
         }
    }

}

    if($table_content_temp)
    {
         $page_break_str='';
        if($table_content_details)
        $page_break_str='page-break-before:always; clear:both; ';

        $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
        </tbody><tfoot>';
        $g_page_height=$g_page_height1;

          if($total_page_counter==1 && $f_page_counter==1)
          $table_content_details.=getFooter($sub_total_row,'Grand Total');
          else if($total_page_counter>1)
          $table_content_details.=getFooter($sub_total_row,'Sub Total').
          getFooter($total_row,'Grand Total');

           $table_content_details.='</tfoot></table>
          ';
          if($print_setup['page_no']=='php')
          $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
           <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
           </tr></table>';
           $table_content_details.='</div>';

    }




  if(sizeof($fee_diffstaff??[])>0)
      echo "<strong>Negative Net Pay:</strong> ".implode(', ',$fee_diffstaff)."</p>";
     echo substr(trim($table_content_details),0,-6).$print_setup['signature'].'</div>';
     
     
     $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(basic_pay), SUM(basic_margin), SUM(d_allowance), SUM(hra_allowance), SUM(m_allowance), SUM(c_allowance), SUM(total_amount), SUM(lop_amount), SUM(arrear_amount), SUM(gross_pay), SUM(pf_amount), SUM(esi_amount), SUM(loan_amount), SUM(other_deduction), SUM(rental_amount), SUM(tds_amount), SUM(total_deduction), SUM(net_pay), SUM(advance_amount), SUM(h_rental_amount), SUM(prof_tax),SUM(security_deposit),SUM(transport_deduction),SUM(sdeposit_refund)
 FROM staff_payroll_tb  WHERE del=1 AND  payroll_month='$payroll_month_ref' ");
$row_css=mysqli_fetch_array($sql_arrear); 
$css_Style_details='';
$td_count=0;
if($row_css[0]==0)$css_Style_details.=' .cls_basic_pay{ display:none!important;} ';
if($row_css[1]==0)$css_Style_details.=' .cls_basic_margin{ display:none!important;} ';
if($row_css[2]==0)$css_Style_details.=' .cls_d_allowance{ display:none!important;} ';
$spl_month_total=0;
if(cis_spl_columns_exist()['payroll'])
{
    $r_splsum=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(spl_allowance) FROM staff_payroll_tb WHERE del=1 AND payroll_month='$payroll_month_ref'"));
    $spl_month_total=(float)($r_splsum[0] ?? 0);
}
if($spl_month_total==0)$css_Style_details.=' .cls_spl_allowance{ display:none!important;} ';
if($row_css[3]==0)$css_Style_details.=' .cls_hra_allowance{ display:none!important;} ';
if($row_css[4]==0)$css_Style_details.=' .cls_m_allowance{ display:none!important;} ';
if($row_css[5]==0)$css_Style_details.=' .cls_c_allowance{ display:none!important;} ';
if($row_css[6]==0)$css_Style_details.=' .cls_total_amount{ display:none!important;} ';
if($row_css[7]==0)$css_Style_details.=' .cls_lop_amount{ display:none!important;} ';
if($row_css[8]==0)$css_Style_details.=' .cls_arrear_amount{ display:none!important;} ';
if($row_css[9]==0)$css_Style_details.=' .cls_gross_pay{ display:none!important;} ';
if($row_css[10]==0){ $css_Style_details.=' .cls_pf_amount{ display:none!important;} '; $td_count++; }
if($row_css[11]==0){ $css_Style_details.=' .cls_esi_amount{ display:none!important;} '; $td_count++; }
if($row_css[12]==0){ $css_Style_details.=' .cls_loan_amount{ display:none!important;} '; $td_count++; }
if($row_css[13]==0){ $css_Style_details.=' .cls_other_deduction{ display:none!important;} '; $td_count++; }
if($row_css[14]==0){ $css_Style_details.=' .cls_rental_amount{ display:none!important;} '; $td_count++; }
if($row_css[15]==0){ $css_Style_details.=' .cls_tds_amount{ display:none!important;} '; $td_count++; }
if($row_css[16]==0){ $css_Style_details.=' .cls_tot_advance{ display:none!important;} ';$td_count++; }
if($row_css[17]==0){ $css_Style_details.=' .cls_mess_amount{ display:none!important;} '; $td_count++; }
if($row_css[18]==0){ $css_Style_details.=' .cls_ptax_amount{ dislay:none!important;} '; $td_count++; }
if($row_css[19]==0){ $css_Style_details.=' .cls_security_amount{ dislay:none!important;} '; $td_count++; }
if($row_css[20]==0){ $css_Style_details.=' .cls_transport_amount{ dislay:none!important;} '; $td_count++; }
if($row_css[21]==0){ $css_Style_details.=' .cls_sd_refund_amount{ dislay:none!important;} '; $td_count++; }


///commented for temporary by Nirmal on 16-10-2024
// if($td_count==0)
// $css_Style_details.=' .cls_tot_deduction{ display:none!important;} ';

	echo '<style>'.$css_Style_details.'</style>'; 
	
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

/* Rows of one query grouped by staff (key column), in the order MySQL returns them. Used to load the open-payroll lookups once per run. */
function ss_load($sql, $key_col)
{
    $out=array();
    $res=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    while($res && ($row=mysqli_fetch_array($res))!=false)
        $out[$row[$key_col]][]=$row;
    return $out;
}
function ss_get($set, $staff_id)
{
    return $set[$staff_id] ?? array();
}
/* sum(gross_pay) of one employee's earlier stored months between $from and $to (inclusive, the payroll month itself excluded),
   answered from one query for the whole run (professional tax history). */
function ss_ptax_history_sum($staff_id, $from, $to, $month_ref)
{
    static $hist=null;
    if($hist===null)
    {
        $hist=array();
        $lo=date('Y-m-d',strtotime($month_ref.' -13 month'));
        $res=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT staff_id, payroll_month, gross_pay FROM staff_payroll_tb WHERE del=1 AND payroll_month>='$lo' AND payroll_month<='$month_ref' AND payroll_month!='$month_ref'");
        while($res && ($r=mysqli_fetch_array($res))!=false)
            $hist[$r['staff_id']][]=array($r['payroll_month'],$r['gross_pay']);
    }
    $sum=0;
    foreach(($hist[$staff_id] ?? array()) as $h)
        if($h[0]>=$from && $h[0]<=$to && $h[0]!=$month_ref)
            $sum+=(float)$h[1];
    return $sum;
}
function getFooter($total_row, $gtitle)
{
     $ft_basic_pay=$total_row['basic_pay']+0;
     $ft_basic_margin=$total_row['basic_margin']+0;
     $ft_d_allowance=$total_row['d_allowance']+0;
     $ft_spl_allowance=($total_row['spl_allowance'] ?? 0)+0;
     $ft_hra_allowance=$total_row['hra_allowance']+0;
     $ft_m_allowance=$total_row['m_allowance']+0;
     $ft_c_allowance=$total_row['c_allowance']+0;
     $ft_total_amount=$total_row['total_amount']+0;
     $ft_lop_deduction=$total_row['lop_deduction']+0;
     $ft_salary_arrear=$total_row['salary_arrear']+0;
     $ft_total_salary_sum1=$total_row['total_salary_sum1']+0;
     $ft_pf_amount=$total_row['pf_amount']+0;
     $ft_esi_amount=$total_row['esi_amount']+0;
     $ft_salary_advance=$total_row['salary_advance']+0;
     $ft_other_deduction=$total_row['other_deduction']+0;
     $ft_rental_deduction=$total_row['rental_deduction']+0;
     $ft_hostel_deduction=$total_row['hostel_deduction']+0;
     $ft_tds_deduction=$total_row['tds_deduction']+0;
     $ft_ptax_deduction=$total_row['ptax_deduction']+0;
     $ft_total_deduction_sum=$total_row['total_deduction_sum']+0;
     $ft_total_advance_sum=$total_row['total_advance_sum']+0;
     $ft_net_pay=$total_row['net_pay']+0;
     $ft_security_deposit=$total_row['security_deposit']+0;
     $ft_transport_deduction=$total_row['transport_deduction']+0;
     $ft_sdeposit_refund=$total_row['sdeposit_refund']+0;
     
      

     $tfoot='<tr>
     <th height="35"  class="text-right" colspan="4"> '.$gtitle.'</th>
     <th class="text-right">'.IND_money_format("$ft_basic_pay").'</th>
     <th class="text-right">'.IND_money_format("$ft_basic_margin").'</th>
     <th class="text-right">'.IND_money_format("$ft_d_allowance").'</th>
     <th class="text-right cls_spl_allowance">'.IND_money_format("$ft_spl_allowance").'</th>
     <th class="text-right">'.IND_money_format("$ft_hra_allowance").'</th>
     <th class="text-right">'.IND_money_format("$ft_m_allowance").'</th>
     <th class="text-right">'.IND_money_format("$ft_c_allowance").'</th>
     <th class="text-right cls_total_amount">'.IND_money_format("$ft_total_amount").'</th>
     <th class="text-right cls_lop_amount">'.IND_money_format("$ft_lop_deduction").'</th>
     <th class="text-right cls_arrear_amount">'.IND_money_format("$ft_salary_arrear").'</th>
     <th class="text-right cls_gross_pay" bgcolor="#F4F4F4">'.IND_money_format("$ft_total_salary_sum1").'</th>
     <th class="text-right cls_pf_amount">'.IND_money_format("$ft_pf_amount").'</th>
	 <th class="text-right cls_esi_amount">'.IND_money_format("$ft_esi_amount").'</th> 
     <th class="text-right cls_loan_amount">'.IND_money_format("$ft_salary_advance").'</th>
     <th class="text-right cls_security_amount" style="display:none;">'.IND_money_format("$ft_security_deposit").'</th>
     <th class="text-right cls_transport_amount">'.IND_money_format("$ft_transport_deduction").'</th>
	 <th class="text-right cls_other_deduction">'.IND_money_format("$ft_other_deduction").'</th> 
     <th class="text-right cls_rental_amount">'.IND_money_format("$ft_rental_deduction").'</th>
     <th class="text-right cls_mess_amount">'.IND_money_format("$ft_hostel_deduction").'</th>
     <th class="text-right cls_tds_amount">'.IND_money_format("$ft_tds_deduction").'</th>
     <th class="text-right cls_ptax_amount">'.IND_money_format("$ft_ptax_deduction").'</th>
     <th class="text-right cls_tot_deduction" bgcolor="#F4F4F4">'.IND_money_format("$ft_total_deduction_sum").'</th>
     <th class="text-right cls_tot_advance">'.IND_money_format("$ft_total_advance_sum").'</th>
     <th class="cls_sd_refund_amount">'.IND_money_format("$ft_sdeposit_refund").'</th>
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
     });

    // Declared at global scope (not inside $(document).ready) because the
    // inline onchange="callClear()" attribute on #search_category calls it
    // from the global scope - it was previously local to the ready() closure
    // and unreachable, throwing "callClear is not defined" on every change.
    function callClear()
    {
         $("#f_content").html('');
         $("#f_status").html('');
         $("#f_content").css('display','none');
         $("#f_status").css('display','none');
    }
    </script>

  </body>
</html>
