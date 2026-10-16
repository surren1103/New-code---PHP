<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_statutory_lib.php');
require_once(dirname(__FILE__) . '/payroll_period_lib.php');   // resignation eligibility by payroll period

if($_SERVER['REQUEST_METHOD']=='POST'){


$payroll_month=$_POST['payroll_month'];
$search_category=$_POST['search_category'];
$row_per_page=$_POST['row_per_page'];
$report_for_ref=$_POST['report_for'];


//$mstr=$payroll_month.'___'.implode(',',$search_category).'___'.$report_for_ref;
$mstr = $payroll_month.'___'.implode(',', $search_category ?? []).'___'.$report_for_ref;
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



$payroll_month_ref='';
$ref_label_details=array();
$generated_by_label=array();
$select_payroll_option='';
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
   $select_payroll_option.='<option value = "'.$month_start_date.'"  selected="selected" title="'.$payroll_month_ref.'">'.$mlabel.'</option>';
   $ref_label_details[0]=$mlabel;
}
else
$select_payroll_option.='<option value = "'.$month_start_date.'"  >'.$mlabel.'</option>';

}
////////////////////////////////Select Category///////////////////////
$search_category_ref='';
$search_category_ref1='';
$search_category_ref2='';
if($payroll_month_ref)
{
$sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND ".cis_resign_eligible_sql($payroll_month_ref)['eligible']." AND B.category='Category'  ORDER BY B.category_order ASC";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
while(($rows_student=mysqli_fetch_array($result_student))!=false)
{
$class_course_id=$rows_student[0];
$class_course_ref=$rows_student[1];

$sql_month=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_payroll_log where del=1 AND payroll_month='$payroll_month_ref' AND payroll_type='$class_course_id'"));
if($sql_month>0){

     if(substr(strtolower($class_course_ref),0,5)=='admin')
     $search_category_ref1.=" A.job_category='$class_course_id' OR";
     else if(substr(strtolower($class_course_ref),0,5)=='teach')
     $search_category_ref1.=" A.job_category='$class_course_id' OR";
     else
     $search_category_ref2.=" A.job_category='$class_course_id' OR";

$search_category_ref.=" A.job_category='$class_course_id' OR";

}
}

if($search_category_ref)
{
     $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";
}


$count=0;
if($search_category_ref1)
{
     $search_category_ref1=" AND (".substr($search_category_ref1,0,-2).")";
     $filter_results[$count]['str']=$search_category_ref1;
     $filter_results[$count]['title']='Dentist';
     $count++;
}
if($search_category_ref2)
{
     $search_category_ref2=" AND (".substr($search_category_ref2,0,-2).")";
     $filter_results[$count]['str']=$search_category_ref2;
     $filter_results[$count]['title']='Hygienist, Tech & Others';
}
}
///////////////////////////Bank Details////////////////////////////
$sql_section='SELECT * FROM  edu_setup_tb WHERE category="Bank"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
     $bank_id=$row_section['id'];
     $bank_name=$row_section['category_name'];
     $bank_short_name=$row_section['category_sname'];
     $bank_name=stripslashes($bank_name);
     $bank_short_name=stripslashes($bank_short_name);

     $report_for_array[]='b_'.$bank_id;
     $sign_setup['b_'.$bank_id]=5;

}
 $report_for_array[]='b_cheque';
 $sign_setup['b_cheque']=5;

 


$sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(rental_amount), SUM(h_rental_amount), SUM(pf_amount), SUM(esi_amount), SUM(lop_amount), SUM(loan_amount),  SUM(arrear_amount), SUM(tds_amount), SUM(prof_tax), SUM(other_deduction),  SUM(advance_amount),SUM(security_deposit),SUM(transport_deduction),SUM(sdeposit_refund) FROM staff_payroll_tb  WHERE del=1 AND  payroll_month='$payroll_month_ref' "); 
$r_arer=mysqli_fetch_array($sql_arrear);
		

if($r_arer[0]>0)
$report_for_array[]='rental';
if($r_arer[1]>0)
$report_for_array[]='mess';
if($r_arer[2]>0)
$report_for_array[]='pf';
if($r_arer[3]>0)
$report_for_array[]='esi';
if($r_arer[4]>0)
$report_for_array[]='lop_amount';
if($r_arer[5]>0)
$report_for_array[]='loan_amount';
if($r_arer[6]>0)
$report_for_array[]='arrear_amount';
if($r_arer[7]>0)
$report_for_array[]='tds_amount';
if($r_arer[8]>0)
$report_for_array[]='prof_tax';
if($r_arer[9]>0)
$report_for_array[]='other_deduction';
if($r_arer[10]>0)
$report_for_array[]='advance_amount';
if($r_arer[11]>0)
$report_for_array[]='security_deposit';
if($r_arer[12]>0)
$report_for_array[]='transport_deduction';
if($r_arer[13]>0)
$report_for_array[]='sdeposit_refund';


   $sign_setup=array(
         'bank' => '5',
         'rental' => '6',
         'mess' => '7',
         'pf' => '8',
         'esi' => '9',
         'lop_amount' => '10',
         'arrear_amount' => '11',
         'loan_amount' => '12',
         'other_deduction' => '14',
         'tds_amount' => '13',
         'prof_tax' => '15',
         'advance_amount' => '18',
         'transport_deduction'=>'193',
     'security_deposit'=>'192',
     'sdeposit_refund'=>'194');
     $bank_type=array();








$default_report=array('lop_amount', 'arrear_amount', 'loan_amount', 'other_deduction', 'tds_amount', 'prof_tax', 'advance_amount','security_deposit','transport_deduction','sdeposit_refund');

$ref_copy_type=$_POST['copy_type'];
if($ref_copy_type=='Default Copy')
$ref_copy_type='';
else if($ref_copy_type=='Duplicate Copy')
$ref_copy_type='Duplicate Copy';
else
$ref_copy_type='Original Copy';


if($payroll_month_ref &&  $search_category_ref  ){

$staff_order=getstaffOrder();
$staff_order_str="";
if($staff_order)
$staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";

$g_date_time=date('d-m-Y',strtotime($generated_by_label['date'])).' at '.date('h:i a',strtotime($generated_by_label['date']));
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
include_once('staff_payroll_widget.php');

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
'ref_title' => $final_report_title,
'copy_type' => $ref_copy_type
);



$g_payroll_subtitle=date('F Y',strtotime($payroll_month_ref)).' '.$ref_copy_type;
$g_payroll_generated_by='Generated by '.$g_username.' on '.$g_date_time;
$g_payroll_file="payroll_".date('FY',strtotime($payroll_month_ref)).".pdf";


$final_html_content='';
////////////////////Payroll Dashboard///////////////////
$print_setup=callPrintSetup(1);
$final_footer_content.='<h3>'.$print_setup['title'].'</h3>'.payrollDB($payroll_month_ref, $search_category_ref,$final_input_list).'<div style="width:100%; height:10px; clear:break; page-break-after:always;"></div>';


////////////////////Payroll Statement///////////////////
$header_text=array();
$print_setup=callPrintSetup(3);
$final_footer_content.='<h3>'.$print_setup['title'].'</h3>'.salaryStatement($payroll_month_ref, $search_category_ref,$final_input_list).'<div style="width:100%; height:10px; clear:break; page-break-after:always;"></div>';



////////////////////Payroll Summary///////////////////
$header_text=array();
$print_setup=callPrintSetup(4);
$final_footer_content.='<h3>'.$print_setup['title'].'</h3>'.salarySummary($payroll_month_ref, $search_category_ref,$final_input_list,$filter_results).'<div style="width:100%; height:10px; clear:break; page-break-after:always;"></div>';



foreach($report_for_array as $report_for_ref)
{
$att_header=array();
$final_input_list=array();
$bank_statement_ref='';
if(substr($report_for_ref,0,20=='b_'))
{
    $report_for_ref='bank';
    $bank_statement_ref=substr($report_for_ref,2);
}


$header_text=array();
$print_setup=callPrintSetup($sign_setup[$report_for_ref]);
$header_text[0]=$print_setup['title'];
$header_text[1]=$print_setup['sub_title'];
$header_text[2]=$g_payroll_subtitle;
$header_text['generated_by']=$g_payroll_generated_by;
$print_setup['page_no']='manual';
$print_setup['c_page_no']='<p id="print_page_no">{PAGENO}</p>';
$print_setup['hstr_inner']=1;
$print_setup['right_text']=0;
$print_setup['no_header']=1;
$print_setup['home_header']=1;
$print_setup['footer']=1;
$row_per_page=-1;
if($report_for_ref=='rental' || $report_for_ref=='mess')
$row_per_page=($print_setup['row_count']?$print_setup['row_count']:30);

$final_input_list=array(
    'title' => $report_for_ref,
    'payroll_month' => $payroll_month_ref,
    'staff_catergory' => $search_category_ref,
    'row_per_page' => $row_per_page,
    'staff_order' => $staff_order_str,
    'payroll_setup' =>  $ptarray,
    'designation' =>  $designation_array,
    'print_setup' =>  $print_setup,
    'g_date' => $g_date_time,
    'a_user' => $g_username,
    'transfer_ref' => $bank_statement_ref,
    'copy_type' => $ref_copy_type
);


$r_content=array();
switch($report_for_ref)
{
case "bank":
     $r_content=getBankPayment($final_input_list);
     break;
case "rental":
     $r_content=getRentalPayment($final_input_list);
     break;
case "mess":
     $r_content=getMessPayment($final_input_list);
     break;
case "pf":
     $r_content=getPFPayment($final_input_list);
     break;
case "esi":
     $r_content=getESIPayment($final_input_list);
     break;
default:
     if(in_array($report_for_ref,$default_report)==true)
     $r_content=getOtherPayment($final_input_list);
     break;
}
if($r_content[0])
{
$final_footer_content.='<h3>'.$print_setup['title'].'</h3>'.$r_content[0].'<div style="width:100%; height:10px; clear:break; page-break-after:always;"></div>';
}

}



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
    <div class="col-sm-12 student_container2">

      <section class="panel">
      <div class="panel-body">
<div class="form">

  <div class="form-group ">
    <label  class="control-label col-sm-2"> Month </label>
    <div class="col-sm-3">
     <select name="payroll_month" id="payroll_month"  class="form-control" required  >
       <option value="">-Select Month-</option>
       <?PHP echo $select_payroll_option ?>
     </select>


  </div>
  </div>



<?PHP $o1=$o2=$o3='';
$ref_copy_type=$_POST['copy_type'];
if($ref_copy_type=='Default Copy')
{
$o3=' checked ';
$ref_copy_type='';
}
else if($ref_copy_type=='Duplicate Copy')
$o2=' checked ';
else
{
$o1=' checked ';
$ref_copy_type='Original Copy';
}
?>


 <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2">Copy  </label>
        <div class="col-sm-3">
<label> <input name="copy_type" type="radio" value="Original Copy" <?PHP echo $o1 ?>  /> Original</label>
<label> <input name="copy_type" type="radio" value="Duplicate Copy" <?PHP echo $o2 ?>  /> Duplicate</label>
<label> <input name="copy_type" type="radio" value="Default Copy" <?PHP echo $o3 ?>  /> Default </label>
</div>
</div>

      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-danger">Go</button> </div>
        <?PHP

        if($final_footer_content )
        { ?>
        <div class="col-sm-6 text-right">
             <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id')" />
        </div>
         <?PHP

              $att_header=array();
              $att_header[0]='Payroll';
              $att_header[1]=date('F Y',strtotime($payroll_month_ref));
              callPrintHeader($att_header,'');

        }
        ?>
      </div>
      <?PHP

      if($final_footer_content )
      { ?>
      <div class="form-group " >
     <div class="col-sm-12" id="att_report_span">
     <?PHP echo $final_footer_content ?>
      </div>
      </div>

  <?PHP }  echo $report; ?>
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

function payrollDB($payroll_month_ref, $search_category_ref,$final_input_list)
{

     $print_setup=callPrintSetup(1);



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

 $f_result="<div class='printingBody'>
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
  </table></div>
 '.$print_setup['signature'];
return $f_result;
  }

function salaryStatement($payroll_month_ref, $search_category_ref,$final_input_list)
{
     $ref_copy_type=$final_input_list['copy_type'];
     $g_username=$final_input_list['a_user'];
     $g_date_time=$final_input_list['g_date'];
     $staff_order_str=$final_input_list['staff_order'];
     $designation_array=$final_input_list['designation'];
     $row_per_page=$final_input_list['row_per_page'];
     $print_setup=callPrintSetup(3);
     $print_setup['page_no']='manual';
     $row_per_page=($print_setup['row_count']?$print_setup['row_count']:28);

  $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(rental_amount), SUM(h_rental_amount), SUM(pf_amount), SUM(esi_amount), SUM(lop_amount), SUM(loan_amount),  SUM(arrear_amount), SUM(tds_amount), SUM(prof_tax), SUM(other_deduction),  SUM(advance_amount), SUM(total_deduction), SUM(gross_pay), SUM(security_deposit),SUM(transport_deduction),SUM(sdeposit_refund) FROM staff_payroll_tb  WHERE del=1 AND  payroll_month='$payroll_month_ref' "); 
  $row_arrear=mysqli_fetch_array($sql_arrear); 


  $dflag_array=array(
    'rental'=>$row_arrear[0],
    'mess'=>$row_arrear[1],
    'pf'=>$row_arrear[2],
    'esi'=>$row_arrear[3],
    'lop'=>$row_arrear[4],
    'loan'=>$row_arrear[5],
    'arrear'=>$row_arrear[6],
    'tds'=>$row_arrear[7],
    'ptax'=>$row_arrear[8],
    'oded'=>$row_arrear[9],
    'adv'=>$row_arrear[10],
    'tded'=>$row_arrear[11],
    'gpay'=>$row_arrear[12],
    'sdd'=>$row_arrear[13],
    'tdd'=>$row_arrear[14],
    'sdr'=>$row_arrear[15]
  );


     $table_header='
    <table class="table-bordered" cellpadding="5" cellspacing="0" width="100%">
    <thead><tr bgcolor="#e7e7e7">
    <th width="20" height="35">#</th>
    <th width="60">S.ID</th>
    <th width="200">Name</th>
    <th width="150">Designation</th>
    <th width="50" align="center">Basic</th>
    <th width="50" align="center">Scale</th>
    <th width="50" align="center">D.A</th>
    '.(cis_spl_month_has($payroll_month_ref)?'<th width="50" align="center">Spl.Al</th>':'').'
    <th width="50" align="center">HRA</th>
    <th width="50" align="center">Medical</th>
    <th width="50" align="center"><small>Conveyance</small></th>
    <th width="50" align="center">Total</th>

    '.( $dflag_array['lop']>0?'<th width="50" align="center">LOP</th>':'').'
    '.( $dflag_array['arrear']>0?'<th width="50" align="center">AR</th>':'').'
    '.( $dflag_array['gpay']>0?'<th width="50" align="center" nowrap><small>Gross Pay</small></th>':'').'
    '.( $dflag_array['pf']>0?'<th width="50" align="center">P.F</th>':'').'
    '.( $dflag_array['esi']>0?'<th width="50" align="center">ESI</th>':'').'
    '.( $dflag_array['loan']>0?'<th width="50" align="center">Loan</th>':'').'
    '.( $dflag_array['sdd']>0?'<th width="50" align="center">Security Deposit</th>':'').'
    '.( $dflag_array['tdd']>0?'<th width="50" align="center">Transport Deposit</th>':'').'
    '.( $dflag_array['oded']>0?'<th width="50" align="center"><small>O.Deduction</small></th>':'').'
    '.( $dflag_array['rental']>0?'<th width="50" align="center">Rental</th>':'').'
    '.( $dflag_array['mess']>0?'<th width="50" align="center">Mess</th>':'').'
    '.( $dflag_array['tds']>0?'<th width="50" align="center">TDS</th>':'').'
    '.( $dflag_array['ptax']>0?'<th width="50" align="center"><small>Prof.Tax</small></th>':'').'
    '.( $dflag_array['tded']>0?'<th width="50" align="center"><small>T.Deduction</small></th>':'').'
    '.( $dflag_array['adv']>0?'<th width="50" align="center"><small>Advance</small></th>':'').'
    '.( $dflag_array['sdr']>0?'<th width="50" align="center"><small>SDeposit Refund</small></th>':'').'
    <th width="50" align="center">Net Pay</th>
    </tr></thead><tbody>';


     $sql="SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.joined_date, A.releaving_date, B.basic_pay, B.basic_margin, B.d_allowance, B.hra_allowance, B.m_allowance, B.c_allowance, B.total_amount, B.lop_amount, B.arrear_amount, B.gross_pay, B.pf_amount, B.esi_amount, B.loan_amount, B.other_deduction, B.rental_amount, B.hostel_amount, B.tds_amount, B.total_deduction, B.net_pay, B.prof_tax, B.designation, B.advance_amount, B.security_deposit,B.transport_deduction,B.sdeposit_refund FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.total_amount>0  $search_category_ref  AND B.payroll_month='$payroll_month_ref' $staff_order_str ";

     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     $total_counter=mysqli_num_rows($result);
     $stored_spl=cis_spl_stored_map($payroll_month_ref);   // Special Allowance of the processed month by employee
     $row_per_page=$total_counter;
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
         $g_spl_allowance=$stored_spl[$s_id] ?? 0;   // Special Allowance stored with the processed month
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
         $security_deposit=$rows[30];
         $transport_deduction=$rows[31];
         $sdeposit_refund=$rows[32];

         if(trim($name_title))
         $name_title.='. ';
         $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
         $designation=$designation_array[$designation_id];


         $table_content_temp.='<tr>
         <td height="25">'.(++$counter).'</td>
         <td>'.$staff_id.'</td>
         <td nowrap class="staff_name">'.$staff_name.'</td>
         <td nowrap class="staff_desc">'.$designation.'</td>
         <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
         <td class="text-right">'.IND_money_format("$g_basic_margin").'</td>
         <td class="text-right">'.IND_money_format("$g_d_allowance").'</td>
         '.(cis_spl_month_has($payroll_month_ref)?'<td class="text-right">'.IND_money_format("$g_spl_allowance").'</td>':'').'
         <td class="text-right">'.IND_money_format("$g_hra_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_m_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_c_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_total_amount").'</td>


         '.( $dflag_array['lop']>0?'<td class="text-right">'.IND_money_format("$lop_deduction").'</td>':'').'
         '.( $dflag_array['arrear']>0?'<td class="text-right">'.IND_money_format("$salary_arrear").'</td>':'').'
         '.( $dflag_array['gpay']>0?'<td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$total_salary_sum1").'</td>':'').'
         '.( $dflag_array['pf']>0?'<td class="text-right">'.IND_money_format("$pf_amount").'</td>':'').'
         '.( $dflag_array['esi']>0?'<td class="text-right">'.IND_money_format("$esi_amount").'</td>':'').' 
         '.( $dflag_array['loan']>0?'<td class="text-right">'.IND_money_format("$salary_advance").'</td>':'').'
         '.( $dflag_array['sdd']>0?'<td class="text-right">'.IND_money_format("$security_deposit").'</td>':'').'
         '.( $dflag_array['tdd']>0?'<td class="text-right">'.IND_money_format("$transport_deduction").'</td>':'').'
         '.( $dflag_array['oded']>0?'<td class="text-right">'.IND_money_format("$other_deduction").'</td>':'').' 
         '.( $dflag_array['rental']>0?'<td class="text-right">'.IND_money_format("$rental_deduction").'</td>':'').'
         '.( $dflag_array['mess']>0?'<td class="text-right">'.IND_money_format("$hostel_deduction").'</td>':'').'
         '.( $dflag_array['tds']>0?'<td class="text-right">'.IND_money_format("$tds_deduction").'</td>':'').'
         '.( $dflag_array['ptax']>0?'<td class="text-right">'.IND_money_format("$ptax_deduction").'</td>':'').'
         '.( $dflag_array['tded']>0?'<td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$total_deduction_sum").'</td>':'').'
         '.( $dflag_array['adv']>0?'<td class="text-right">'.IND_money_format("$total_advance_sum").'</td>':'').'
         '.( $dflag_array['sdr']>0?'<td class="text-right">'.IND_money_format("$sdeposit_refund").'</td>':'').'
         <td class="text-right" bgcolor="#EEEEEE">'.IND_money_format("$net_pay").'</td>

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
         //$sub_total_row['transport_deduction']+=$transport_deduction;
         $sub_total_row['transport_deduction'] = ($sub_total_row['transport_deduction'] ?? 0)
                                      + (float)$transport_deduction;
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
         //$total_row['transport_deduction']+=$transport_deduction;
         $total_row['transport_deduction'] = ($total_row['transport_deduction'] ?? 0)
                                  + (float)$transport_deduction;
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
          $table_content_details.=getFooter($sub_total_row,'Grand Total',$dflag_array);
          else if($total_page_counter>1 && $f_page_counter==1)
          $table_content_details.=getFooter($sub_total_row,'Sub Total',$dflag_array);
          else if($total_page_counter>1 && $f_page_counter==$total_page_counter)
          $table_content_details.=getFooter($sub_total_row,'Sub Total',$dflag_array).
          getFooter($total_row,'Grand Total',$dflag_array);
          else if($total_page_counter>1 && $f_page_counter>1)
          $table_content_details.=getFooter($sub_total_row,'Sub Total',$dflag_array).
          getFooter($total_row,'Brought Forward',$dflag_array);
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


     if($table_content_temp)
    {
         $page_break_str='';
        if($table_content_details)
        $page_break_str='page-break-before:always; clear:both; ';

        $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
        </tbody><tfoot>';
        $g_page_height=$g_page_height1;

          if($total_page_counter==1 && $f_page_counter==1)
          $table_content_details.=getFooter($sub_total_row,'Grand Total',$dflag_array);
          else if($total_page_counter>1)
          $table_content_details.=getFooter($sub_total_row,'Sub Total',$dflag_array).
          getFooter($total_row,'Grand Total',$dflag_array);

           $table_content_details.='</tfoot></table>
          ';
          if($print_setup['page_no']=='php')
          $table_content_details.=' <table border="0" cellpadding="3" cellspacing="0" width="100%">
           <tr>  <td width="50%"> </td>  <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
           </tr></table>';
           $table_content_details.='</div>';

    }

return  substr(trim($table_content_details),0,-6) . $print_setup['signature'] . '</div>' ;

}


function salarySummary($payroll_month_ref, $search_category_ref,$final_input_list,$filter_results)
{
     $ref_copy_type=$final_input_list['copy_type'];
     $g_username=$final_input_list['a_user'];
     $g_date_time=$final_input_list['g_date'];
     $staff_order_str=$final_input_list['staff_order'];
     $designation_array=$final_input_list['designation'];
     $row_per_page=$final_input_list['row_per_page'];
     $print_setup=callPrintSetup(4);
	 
	 
  $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(rental_amount), SUM(h_rental_amount), SUM(pf_amount), SUM(esi_amount), SUM(lop_amount), SUM(loan_amount),  SUM(arrear_amount), SUM(tds_amount), SUM(prof_tax), SUM(other_deduction),  SUM(advance_amount), SUM(total_deduction), SUM(gross_pay) FROM staff_payroll_tb  WHERE del=1 AND  payroll_month='$payroll_month_ref' "); 
  $row_arrear=mysqli_fetch_array($sql_arrear); 


  $dflag_array=array(
    'rental'=>$row_arrear[0],
    'mess'=>$row_arrear[1],
    'pf'=>$row_arrear[2],
    'esi'=>$row_arrear[3],
    'lop'=>$row_arrear[4],
    'loan'=>$row_arrear[5],
    'arrear'=>$row_arrear[6],
    'tds'=>$row_arrear[7],
    'ptax'=>$row_arrear[8],
    'oded'=>$row_arrear[9],
    'adv'=>$row_arrear[10],
    'tded'=>$row_arrear[11],
    'gpay'=>$row_arrear[12]
  );

     $table_header='
     <table class="table-bordered" cellpadding="5" cellspacing="0" width="100%">
     <thead><tr bgcolor="#e7e7e7">
     <th width="20" height="35">#</th>
     <th width="200">PARTICULARS</th>
     <th width="50" align="center">Basic</th>
     <th width="50" align="center">Scale</th>
     <th width="50" align="center">D.A</th>
     '.(cis_spl_month_has($payroll_month_ref)?'<th width="50" align="center">Spl.Al</th>':'').'
     <th width="50" align="center">HRA</th>
     <th width="50" align="center">Medical</th>
     <th width="50" align="center"><small>Conveyance</small></th>
     <th width="50" align="center">Total</th>

    '.( $dflag_array['lop']>0?'<th width="50" align="center">LOP</th>':'').'
    '.( $dflag_array['arrear']>0?'<th width="50" align="center">AR</th>':'').'
    '.( $dflag_array['gpay']>0?'<th width="50" align="center" nowrap><small>Gross Pay</small></th>':'').'
    '.( $dflag_array['pf']>0?'<th width="50" align="center">P.F</th>':'').'
    '.( $dflag_array['esi']>0?'<th width="50" align="center">ESI</th>':'').'
    '.( $dflag_array['loan']>0?'<th width="50" align="center">Loan</th>':'').'
    '.( $dflag_array['oded']>0?'<th width="50" align="center"><small>O.Deduction</small></th>':'').'
    '.( $dflag_array['rental']>0?'<th width="50" align="center">Rental</th>':'').'
    '.( $dflag_array['mess']>0?'<th width="50" align="center">Mess</th>':'').'
    '.( $dflag_array['tds']>0?'<th width="50" align="center">TDS</th>':'').'
    '.( $dflag_array['ptax']>0?'<th width="50" align="center"><small>Prof.Tax</small></th>':'').'
    '.( $dflag_array['tded']>0?'<th width="50" align="center"><small>T.Deduction</small></th>':'').'
    '.( $dflag_array['adv']>0?'<th width="50" align="center"><small>Advance</small></th>':'').'
     <th width="50" align="center">Net Pay</th>
     </tr></thead><tbody>';

     $total_row=array();
     $table_content_details='';
     $table_content_temp='';




     $counter=0;
     foreach($filter_results as $fid => $fstr)
     {
          $search_category_ref=$fstr['str'];

     $sql="SELECT SUM(B.basic_pay), SUM(B.basic_margin), SUM(B.d_allowance), SUM(B.hra_allowance), SUM(B.m_allowance), SUM(B.c_allowance), SUM(B.total_amount), SUM(B.lop_amount), SUM(B.arrear_amount), SUM(B.gross_pay), SUM(B.pf_amount), SUM(B.esi_amount), SUM(B.loan_amount), SUM(B.other_deduction), SUM(B.rental_amount), SUM(B.hostel_amount), SUM(B.tds_amount), SUM(B.total_deduction), SUM(B.net_pay), SUM(B.prof_tax), SUM(B.advance_amount) FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref'  $staff_order_str ";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    while(($rows=mysqli_fetch_array($result))!=false)
    {
        $g_basic_pay = $rows[0];
        $g_basic_margin=$rows[1];
        $g_d_allowance=$rows[2];
        $g_spl_allowance=cis_spl_group_sum($payroll_month_ref, $search_category_ref, $staff_order_str);   // Special Allowance of this group
        $g_hra_allowance=$rows[3];
        $g_m_allowance=$rows[4];
        $g_c_allowance=$rows[5];
        $g_total_amount=$rows[6];
        $lop_deduction=$rows[7];
        $salary_arrear=$rows[8];
        $total_salary_sum1=$rows[9]+0;
        $pf_amount=$rows[10]+0;
        $esi_amount=$rows[11]+0;
        $salary_advance=$rows[12]+0;
        $other_deduction=$rows[13]+0;
        $rental_deduction=$rows[14]+0;
        $hostel_deduction=$rows[15]+0;
        $tds_deduction=$rows[16];
        $total_deduction_sum=$rows[17];
        $net_pay=$rows[18];
        $ptax_deduction=$rows[19]+0;
        $total_advance_sum=$rows[20]+0;



        $table_content_temp.='<tr>
        <td height="30">'.(++$counter).'</td>
        <td nowrap>'.$fstr['title'].'</td>
        <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
        <td class="text-right">'.IND_money_format("$g_basic_margin").'</td>
        <td class="text-right">'.IND_money_format("$g_d_allowance").'</td>
        '.(cis_spl_month_has($payroll_month_ref)?'<td class="text-right">'.IND_money_format("$g_spl_allowance").'</td>':'').'
        <td class="text-right">'.IND_money_format("$g_hra_allowance").'</td>
        <td class="text-right">'.IND_money_format("$g_m_allowance").'</td>
        <td class="text-right">'.IND_money_format("$g_c_allowance").'</td>
        <td class="text-right">'.IND_money_format("$g_total_amount").'</td>

        '.( $dflag_array['lop']>0?'<td class="text-right">'.IND_money_format("$lop_deduction").'</td>':'').'
        '.( $dflag_array['arrear']>0?'<td class="text-right">'.IND_money_format("$salary_arrear").'</td>':'').'
        '.( $dflag_array['gpay']>0?'<td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$total_salary_sum1").'</td>':'').'
        '.( $dflag_array['pf']>0?'<td class="text-right">'.IND_money_format("$pf_amount").'</td>':'').'
        '.( $dflag_array['esi']>0?'<td class="text-right">'.IND_money_format("$esi_amount").'</td>':'').' 
        '.( $dflag_array['loan']>0?'<td class="text-right">'.IND_money_format("$salary_advance").'</td>':'').'
        '.( $dflag_array['oded']>0?'<td class="text-right">'.IND_money_format("$other_deduction").'</td>':'').' 
        '.( $dflag_array['rental']>0?'<td class="text-right">'.IND_money_format("$rental_deduction").'</td>':'').'
        '.( $dflag_array['mess']>0?'<td class="text-right">'.IND_money_format("$hostel_deduction").'</td>':'').'
        '.( $dflag_array['tds']>0?'<td class="text-right">'.IND_money_format("$tds_deduction").'</td>':'').'
        '.( $dflag_array['ptax']>0?'<td class="text-right">'.IND_money_format("$ptax_deduction").'</td>':'').'
        '.( $dflag_array['tded']>0?'<td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$total_deduction_sum").'</td>':'').'
        '.( $dflag_array['adv']>0?'<td class="text-right">'.IND_money_format("$total_advance_sum").'</td>':'').'
        <td class="text-right" bgcolor="#EEEEEE">'.IND_money_format("$net_pay").'</td>

        </tr>';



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

   }

   }


   if($table_content_temp)
   {

         $table_content_details='<div class="printingBody" style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').'" >'.$table_header.$table_content_temp.'
          </tbody><tfoot>'.($counter>1?getFooter($total_row,'Grand Total',$dflag_array,2):'').'</tfoot></table>'.($print_setup['signature']?$print_setup['signature']:'').' </div>';

   }
   return $table_content_details;
}

function getFooter($total_row, $gtitle, $dflag_array, $ttype=1)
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
     <th height="35"  class="text-right" colspan="'.($ttype==2?"2":"4").'"> '.$gtitle.'</th>
     <th class="text-right">'.IND_money_format("$ft_basic_pay").'</th>
     <th class="text-right">'.IND_money_format("$ft_basic_margin").'</th>
     <th class="text-right">'.IND_money_format("$ft_d_allowance").'</th>
     '.(cis_spl_month_has(null)?'<th class="text-right">'.IND_money_format("$ft_spl_allowance").'</th>':'').'
     <th class="text-right">'.IND_money_format("$ft_hra_allowance").'</th>
     <th class="text-right">'.IND_money_format("$ft_m_allowance").'</th>
     <th class="text-right">'.IND_money_format("$ft_c_allowance").'</th>
     <th class="text-right">'.IND_money_format("$ft_total_amount").'</th>
     '.( $dflag_array['lop']>0?'<th class="text-right">'.IND_money_format("$ft_lop_deduction").'</th>':'').' 
     '.( $dflag_array['arrear']>0?'<th class="text-right">'.IND_money_format("$ft_salary_arrear").'</th>':'').' 
     '.( $dflag_array['gpay']>0?'<th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_total_salary_sum1").'</th>':'').' 
     '.( $dflag_array['pf']>0?'<th class="text-right">'.IND_money_format("$ft_pf_amount").'</th>':'').' 
     '.( $dflag_array['esi']>0?'<th class="text-right">'.IND_money_format("$ft_esi_amount").'</th>':'').' 
     '.( $dflag_array['loan']>0?'<th class="text-right">'.IND_money_format("$ft_salary_advance").'</th>':'').' 
     '.( $dflag_array['sdd']>0?'<th class="text-right">'.IND_money_format("$ft_security_deposit").'</th>':'').' 
     '.( $dflag_array['tdd']>0?'<th class="text-right">'.IND_money_format("$ft_transport_deduction").'</th>':'').' 
     '.( $dflag_array['oded']>0?'<th class="text-right">'.IND_money_format("$ft_other_deduction").'</th>':'').'  
     '.( $dflag_array['rental']>0?'<th class="text-right">'.IND_money_format("$ft_rental_deduction").'</th>':'').' 
     '.( $dflag_array['mess']>0?'<th class="text-right">'.IND_money_format("$ft_hostel_deduction").'</th>':'').' 
     '.( $dflag_array['tds']>0?'<th class="text-right">'.IND_money_format("$ft_tds_deduction").'</th>':'').' 
     '.( $dflag_array['ptax']>0?'<th class="text-right">'.IND_money_format("$ft_ptax_deduction").'</th>':'').' 
     '.( $dflag_array['tded']>0?'<th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_total_deduction_sum").'</th>':'').' 
     '.( $dflag_array['adv']>0?'<th class="text-right">'.IND_money_format("$ft_total_advance_sum").'</th>':'').'
     '.( $dflag_array['sdr']>0?'<th class="text-right">'.IND_money_format("$ft_sdeposit_refund").'</th>':'').'
     <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_net_pay").'</th>
     </tr>
     ';

     return $tfoot;
}

   ?>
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
