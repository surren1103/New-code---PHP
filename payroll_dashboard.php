<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){


$payroll_month=$_POST['payroll_month'];
$search_category=$_POST['search_category'];
$row_per_page=$_POST['row_per_page'];
$report_for_ref=$_POST['report_for'];


//$mstr=$payroll_month.'___'.implode(',',$search_category).'___'.$report_for_ref;
$mstr = ($payroll_month ?? '') . '___' . implode(',', $search_category ?? []) . '___' . ($report_for_ref ?? '');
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
$row_per_page=30;

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
     <link href='css/salary.css?v=2' rel='stylesheet' type='text/css' />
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
     $search_category_ref='';
     $ref_label_details=array();
     $generated_by_label=array();
      $sql_month="SELECT  *  FROM staff_payroll_log where del=1 AND payroll_type='Salary' ORDER BY payroll_month DESC";
      $result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_month);
      while(($row_month=mysqli_fetch_array($result_month))!=false)
      {
      $month_start_date=$row_month['payroll_month'];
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
        $generated_by_label['user']=$row_month['generated_by'];
        $generated_by_label['date']=$row_month['generated_on'];
        $payroll_month_ref=date('Y-m-d',strtotime($month_start_date));
        echo '<option value = "'.$month_start_date.'"  selected="selected" title="'.$payroll_month_ref.'">'.$mlabel.'</option>';
        $ref_label_details[0]=$mlabel;
      }
      else
      echo '<option value = "'.$month_start_date.'"  >'.$mlabel.'</option>';


      }
      if($payroll_month_ref)
      {
      $sql_student="Select DISTINCT(payroll_type) from staff_payroll_log where del=1 AND payroll_type!='Salary' AND payroll_month='$payroll_month_ref' ";
      $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
      while(($rows_student=mysqli_fetch_array($result_student))!=false)
      {
           $class_course_id=$rows_student[0];
           $search_category_ref.=" A.job_category='$class_course_id' OR";
      }
      if($search_category_ref)
       $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";

      }
      ?>
     </select>


  </div>
  <?PHP

 if($payroll_month_ref &&  $search_category_ref )
 { ?>
 <div class="col-sm-6 text-right">
<input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id')" /></div>
   <?PHP
   $att_header=array();
   $print_setup=callPrintSetup(1);
   $att_header[0]=$print_setup['title'];
   $att_header[1]=$print_setup['sub_title'];
   $att_header[2]=date('F Y',strtotime($payroll_month_ref));
   callPrintHeader($att_header,$print_setup);

 }
 ?>
  </div>
<?PHP
if($payroll_month_ref &&  $search_category_ref ){
?>
     <div class="form-group " >
          <p></p>
     <div class="col-sm-12" id="att_report_span">

     <?PHP
     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
     $g_date_time=date('d-m-Y h:i:s a',strtotime($generated_by_label['date']));
     $g_username=$generated_by_label['user'];
	 
	 

     //////////////////////Get Category Order////////////////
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
          $ptarray[$id_1]['esi_calculation']=$rows_cat['esi_calculation'];
          $ptarray[$id_1]['esi_limit']=$rows_cat['esi_limit'];
          $ptarray[$id_1]['esi_amount']=$rows_cat['esi_amount'];

          $ptarray[$id_1]['basic_pay']=$rows_cat['basic_pay'];
          $ptarray[$id_1]['basic_margin']=$rows_cat['basic_margin'];
          $ptarray[$id_1]['hra_allowance']=$rows_cat['hra_allowance'];
          $ptarray[$id_1]['d_allowance']=$rows_cat['d_allowance'];
          $ptarray[$id_1]['m_allowance']=$rows_cat['m_allowance'];
          $ptarray[$id_1]['c_allowance']=$rows_cat['c_allowance'];
          $ptarray[$id_1]['tds_limit']=$rows_cat['tds_limit'];
          $ptarray[$id_1]['payroll_start']=$rows_cat['payroll_start'];
     }
     ////////////////////// Designation List////////////////////
     $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
     $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
     while(($row_section=mysqli_fetch_array($result_section))!=false)
     {
         $c_id=$row_section['id'];
         $category_name=$row_section['name'];
         $category_name=stripslashes($category_name);
         $designation_array[$c_id]=$category_name;
     }
    $final_input_list=array(
         'title' => $report_for_ref,
         'payroll_month' => $payroll_month_ref,
         'staff_catergory' => $search_category_ref,
         'row_per_page' => $row_per_page,
         'staff_order' => $staff_order_str,
         'payroll_setup' =>  $ptarray,
         'designation' =>  $designation_array,
         'signature' =>  $signature_table,
         'g_date' => $g_date_time,
         'a_user' => $g_username,
         'ref_title' => $final_report_title
    );

    $sql_salary=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  SUM(B.total_amount), SUM(B.gross_pay), SUM(B.total_deduction), SUM(B.net_pay), SUM(B.lop_amount), SUM(B.arrear_amount), SUM(B.loan_amount), SUM(B.other_deduction), SUM(B.tds_amount), SUM(B.prof_tax), SUM(B.advance_amount) FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' "));
    $final_assured_salary=$sql_salary[0];
    $final_gross_pay=$sql_salary[1];
    $final_total_deduction=$sql_salary[2];
    $final_net_pay=$sql_salary[3];
    $final_lop_amount=$sql_salary[4];
    $final_arrear_amount=$sql_salary[5];
    $final_loan_amount=$sql_salary[6];
    $final_other_deduction=$sql_salary[7];
    $final_tds_amount=$sql_salary[8];
    $final_ptax_amount=$sql_salary[9];
    $final_advance_amount=$sql_salary[10];

    $employee_pay_amount=$total_pay_amount=$employer_pay_amount=0;

    $employee_pay_amount=$final_other_deduction+$final_loan_amount;
    $employer_pay_amount=0;
    $total_pay_amount=$employee_pay_amount;







include_once('staff_payroll_widget.php');
/////////////////////////Bank Payment//////////////////////
$final_input_list['title']="bank";
$bank_payment=getBankPayment($final_input_list);

$f_bank_pay=$bank_payment[1];
$final_bank_payment=0;
$bank_transfer_details='';
$bcount=0;
foreach($f_bank_pay as $bank_id => $bank_details)
{
     $bank_name=$bank_details['name'];
     $bank_transfer_amount=$bank_details['transfer'];
     $bank_cheque_amount=$bank_details['cheque'];
     $final_bank_payment+=$bank_transfer_amount+$bank_cheque_amount;
     if($bank_transfer_amount>0)
     {
          $bank_transfer_details.='<tr bgcolor="#f3f3f3">
          <td height="20" valign="top" >1.'.(++$bcount).'. Salary  Bank Transfer – '.$bank_name.' </td>
          <td valign="top" class="text-right">'.IND_money_format("$bank_transfer_amount").'</td>
          <td valign="top" class="text-right"></td>
          <td valign="top" class="text-right"></td>
          </tr>';
     }
     if($bank_cheque_amount>0)
     {
          $bank_transfer_details.='<tr bgcolor="#f3f3f3">
          <td height="20" valign="top" >1.'.(++$bcount).'. Salary  Cheque'.($bank_name?' – ':'').$bank_name.' </td>
          <td valign="top" class="text-right">'.IND_money_format("$bank_cheque_amount").'</td>
          <td valign="top" class="text-right"></td>
          <td valign="top" class="text-right"></td>
          </tr>';
     }


}


/////////////////////////Rental Payment//////////////////////
$final_input_list['title']="rental";
$rental_payment=getRentalPayment($final_input_list);
$f_rental_pay=$rental_payment[1];
//print_R($f_rental_pay);
$rental_pay_details='';
$pcount=0;
foreach($f_rental_pay as $rent_id => $rent_details)
{
     if($rent_id!='total' && $rent_id>=0)
     {
     $block_name=$rent_details['name'];
     $r_employee_pay=$rent_details['employee'];
     $r_employer_pay=$rent_details['employer'];
     $r_total_pay=$rent_details['total'];
     if($r_total_pay>0)
     {
          $employee_pay_amount+=$r_employee_pay;
          $employer_pay_amount+=$r_employer_pay;
          $total_pay_amount+=$r_total_pay;

          $rental_pay_details.='<tr bgcolor="#e6e6e6">
          <td height="20" valign="top" >2.1.'.(++$pcount).'. '.$block_name.' </td>
          <td valign="top" class="text-right">'.IND_money_format("$r_total_pay").'</td>
          <td valign="top" class="text-right">'.IND_money_format("$r_employee_pay").'</td>
          <td valign="top" class="text-right">'.IND_money_format("$r_employer_pay").'</td>
          </tr>';
     }
     }
}

/////////////////////////Mess Payment//////////////////////
$final_input_list['title']="mess";
$mess_payment=getMessPayment($final_input_list);
$f_mess_pay=$mess_payment[1]['total'];

$m_employee_pay=$f_mess_pay['employee'];
$m_employer_pay=$f_mess_pay['employer'];
$m_total_pay=$f_mess_pay['total'];
if($m_total_pay>0)
{
     $employee_pay_amount+=$m_employee_pay;
     $employer_pay_amount+=$m_employer_pay;
     $total_pay_amount+=$m_total_pay;

     $rental_pay_details.='<tr bgcolor="#e6e6e6">
     <td height="20" valign="top" >2.1.'.(++$pcount).'. Mess </td>
     <td valign="top" class="text-right">'.IND_money_format("$m_total_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$m_employee_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$m_employer_pay").'</td>
     </tr>';
}





/////////////////////////PF Payment//////////////////////
$final_input_list['title']="pf";
$pf_payment=getPFPayment($final_input_list);
$p_employee_pay=$pf_payment[1]['employee'];
$p_employer_pay=$pf_payment[1]['employer'];
$p_total_pay=$pf_payment[1]['total'];
if($p_total_pay>0)
{
     $employee_pay_amount+=$p_employee_pay;
     $employer_pay_amount+=$p_employer_pay;
     $total_pay_amount+=$p_total_pay;

     $rental_pay_details.='<tr bgcolor="#e6e6e6">
     <td height="20" valign="top" >2.1.'.(++$pcount).'. EPF </td>
     <td valign="top" class="text-right">'.IND_money_format("$p_total_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$p_employee_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$p_employer_pay").'</td>
     </tr>';
}


/////////////////////////ESI Payment//////////////////////
$final_input_list['title']="mess";
$esi_payment=getESIPayment($final_input_list);
$e_employee_pay=$esi_payment[1]['employee'];
$e_employer_pay=$esi_payment[1]['employer'];
$e_total_pay=$esi_payment[1]['total'];
if($e_total_pay>0)
{
     $employee_pay_amount+=$e_employee_pay;
     $employer_pay_amount+=$e_employer_pay;
     $total_pay_amount+=$e_total_pay;

     $rental_pay_details.='<tr bgcolor="#e6e6e6">
     <td height="20" valign="top" >2.1.'.(++$pcount).'. ESI</td>
     <td valign="top" class="text-right">'.IND_money_format("$e_total_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$e_employee_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$e_employer_pay").'</td>
     </tr>';
}



$employee_pay_amount1=$employee_pay_amount;
$employer_pay_amount1=$employer_pay_amount;
$total_pay_amount1=$total_pay_amount;


$employee_pay_amount+=$final_tds_amount+$final_ptax_amount;
$total_pay_amount+=$final_tds_amount+$final_ptax_amount;


$final_add_lop_gross_pay=$final_gross_pay+$final_lop_amount;
$final_remove_arrear_last_pay=$final_add_lop_gross_pay-$final_arrear_amount;
$final_net_payment=$final_bank_payment+$total_pay_amount;

/*<table class="table-bordered" cellpadding="3" cellspacing="0" >
<tr bgcolor="#7f7f7f">
<td colspan="2" height="45" valign="middle" class="text-center pd_header"> Pay Employee </td>
<td valign="middle" class="text-center pd_header"> Pay Dues </td>
<td valign="middle" class="text-center pd_header"> Total </td>
</tr>

<tr>
<td valign="top" height="45" class="text-center" width="180" bgcolor="#d9d9d9">
<p class="pd_header_2">'.IND_money_format("$final_assured_salary").'</p>
<p class="pd_content_2">Assured Salary</p>
 </td>
<td rowspan="2" valign="top" class="text-center" width="180" bgcolor="#d9d9d9">
<p class="pd_header_1">'.IND_money_format("$final_net_pay").'</p>
<p class="pd_content_1">Net Salary</p>
</td>
<td rowspan="2" valign="top" class="text-center" width="180">
<p class="pd_header_1">'.IND_money_format("$total_pay_amount").'</p>
<p class="pd_content_1">(PF,ESI, RENTAL, TDS)</p>
 </td>
<td rowspan="2" valign="top" class="text-center" width="180">
<p class="pd_header_1">'.IND_money_format("$final_net_payment").'</p>
<p class="pd_content_1">(Salary + Dues)</p>
 </td>
</tr>

<tr>
<td valign="top" height="45" class="text-center" bgcolor="#d9d9d9">
<p class="pd_header_2">'.IND_money_format("$final_gross_pay").'</p>
<p class="pd_content_2">Gross Salary</p>
 </td>
</td>
</table>
*/

echo "
<p class='header1'>".$print_setup['body_title']." &nbsp;</p>
".' <table class="table-bordered" cellpadding="2" cellspacing="0" >
<tr bgcolor="#7f7f7f">
<td height="45" valign="middle" class="text-center pd_header" nowrap> 1. Pay Checks </td>
<td valign="middle" class="text-center pd_header" nowrap> 2. Pay Liabilities </td>
<td valign="middle" class="text-center pd_header" nowrap> Total </td>
<td valign="middle" class="text-center pd_header" nowrap> 3. Reference </td>
</tr>

<tr>

<td rowspan="2" valign="top" class="text-center" width="180" bgcolor="#f3f3f3">
<p class="pd_header_1">'.IND_money_format("$final_net_pay").'</p>
<p class="pd_content_1">Total Payable</p>
</td>
<td rowspan="2" valign="top" class="text-center" width="180" bgcolor="#e6e6e6">
<p class="pd_header_1">'.IND_money_format("$total_pay_amount").'</p>
<p class="pd_content_1">Tax & Non-Tax Payments</p>
 </td>
<td rowspan="2" valign="top" class="text-center" width="180" bgcolor="#cecece">
<p class="pd_header_1">'.IND_money_format("$final_net_payment").'</p>
<p class="pd_content_1">Total Employee CTC</p>
 </td>
 <td valign="top" height="45" class="text-center" width="180">
 <p class="pd_header_2">'.IND_money_format("$final_lop_amount").'</p>
 <p class="pd_content_2">LOP</p>
  </td>
</tr>

<tr>
<td valign="top" height="45" class="text-center">
<p class="pd_header_2">'.IND_money_format("$final_gross_pay").'</p>
<p class="pd_content_2">Gross Salary</p>
 </td>
</tr>
</table>
<br>
<table class="table-bordered" cellpadding="3" cellspacing="0" >
<thead><tr bgcolor="#c7c7c7">
<th width="330" height="25" valign="top" align="center">Particulars </th>
<th width="130" valign="top" align="center">Net Pay</th>
<th width="130" valign="top" align="center">Employee</th>
<th width="130" valign="top" align="center">Employer</th>
</tr></thead><tbody>

<tr bgcolor="#f3f3f3">
<td height="28" colspan="4" valign="top" ><strong style="color:#666; Font-size:18px;">1. Pay Checks</strong></td>
</tr>
'.$bank_transfer_details.'
<tr bgcolor="#f3f3f3">
<td height="20" valign="top"  class="text-right"><strong>Total Payable</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$final_bank_payment").'</strong></td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>
<tr bgcolor="#e6e6e6">
<td height="28" colspan="4" valign="top" ><strong style="color:#666; Font-size:18px;">2. Pay Liabilities</strong>  </td>
</tr>

<tr bgcolor="#e6e6e6">
<td height="28" colspan="4" valign="top" >2.1. Non-Tax Payments </td>
</tr>
'.$rental_pay_details.($final_other_deduction>0?'



<tr bgcolor="#e6e6e6">
<td height="20" valign="top" >2.1.'.(++$pcount).'. Other Deduction </td>
<td valign="top" class="text-right">'.IND_money_format("$final_other_deduction").'</td>
<td valign="top" class="text-right">'.IND_money_format("$final_other_deduction").'</td>
<td valign="top" class="text-right">0</td>
</tr>':'').'

<tr bgcolor="#e6e6e6">
<td height="20" valign="top" >2.1.'.(++$pcount).'. Loan/Advance </td>
<td valign="top" class="text-right">'.IND_money_format("$final_loan_amount").'</td>
<td valign="top" class="text-right">'.IND_money_format("$final_loan_amount").'</td>
<td valign="top" class="text-right">0</td>
</tr>



<tr bgcolor="#e6e6e6">
<td height="28" colspan="4" valign="top" >2.2. Tax Payments</td>
</tr>
<tr bgcolor="#e6e6e6">
<td height="20" valign="top" >2.2.1. TDS </td>
<td valign="top" class="text-right">'.IND_money_format("$final_tds_amount").'</td>
<td valign="top" class="text-right">'.IND_money_format("$final_tds_amount").'</td>
<td valign="top" class="text-right">0</td>
</tr>
<tr bgcolor="#e6e6e6">
<td height="20" valign="top" >2.2.2. Professional Tax </td>
<td valign="top" class="text-right">'.IND_money_format("$final_ptax_amount").'</td>
<td valign="top" class="text-right">'.IND_money_format("$final_ptax_amount").'</td>
<td valign="top" class="text-right">0</td>
</tr>

<tr bgcolor="#e6e6e6">
<td height="20" valign="top"  class="text-right"><strong>Total Pay Liabilities</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$total_pay_amount").'</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$employee_pay_amount").'</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$employer_pay_amount").'</strong></td>
</tr>
<tr bgcolor="#cecece">
<td height="20" valign="top"  class="text-right"><strong>Total Employee CTC</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$final_net_payment").'</strong></td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>


<tr>
<td height="28" colspan="4" valign="top" ><strong style="color:#666; font-size:18px;">3. References</strong> </td>
</tr>
<tr>
<td height="20" valign="top" >3.1. Employer Contributtion</td>
<td valign="top" class="text-right">'.IND_money_format("$employer_pay_amount").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>
<tr>
<td height="20" valign="top">3.2. Gross Salary</td>
<td valign="top" class="text-right">'.IND_money_format("$final_gross_pay").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>
<tr>
<td height="20" valign="top" >3.3. LOP </td>
<td valign="top" class="text-right">'.IND_money_format("$final_lop_amount").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>

<tr>
<td height="20" valign="top" >3.4. Arrear Amount </td>
<td valign="top" class="text-right">'.IND_money_format("$final_arrear_amount").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>
<tr>
<td height="20" valign="top" >3.5. Advance Amount </td>
<td valign="top" class="text-right">'.IND_money_format("$final_advance_amount").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>


</tbody>
</table>




'.$print_setup['signature'];
//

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





 ?>


  <?PHP   echo $report ?>
    </div>
    </div>
      </section>
    </div>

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
