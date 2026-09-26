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


$mstr=$payroll_month.'___'.implode(',',$search_category).'___'.$report_for_ref;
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
    <?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
    <link href='css/salary.css?v=2' rel='stylesheet' type='text/css' />
</head>

<body>
    <section id="container">
        <!--header start-->
        <?PHP    require('header.php'); ?>
        <!--header end-->
        <!--sidebar start-->
        <?PHP    require('sidebar.php'); ?>
        <!--sidebar end-->
        <!--main content start-->
        <section id="main-content">
            <section class=" wrapper">
                <?PHP    echo $breadcrumb_details ?>
                <div class="row">
                    <?PHP 
    if($bs_sidebar_details !='')
    echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
    else
    echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
     ?>
                    <div id="top_notification">
                        <div class="top_notification_message">
                            <?PHP  echo $report; ?>
                        </div>
                    </div>
                    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post">
                        <div class="col-sm-12 student_container2">

                            <section class="panel">
                                <div class="panel-body">
                                    <div class="form">

                                        <div class="form-group ">
                                            <label class="control-label col-sm-2"> Month </label>
                                            <div class="col-sm-3">
                                                <select name="payroll_month[]" id="payroll_month" class="form-control" multiple required >
                                                    
                                                    <?PHP 
    //  $payroll_month_ref='';
    $payroll_month_ref=array();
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
 
      if(in_array($month_start_date,$payroll_month)==true)
      {
        $generated_by_label['user']=$row_month['generated_by'];
        $generated_by_label['date']=$row_month['generated_on'];
        $payroll_month_ref[]=date('Y-m-d',strtotime($month_start_date));
        echo '<option value = "'.$month_start_date.'"  selected="selected" title="'.$payroll_month_ref.'">'.$mlabel.'</option>';
        $ref_label_details[0]=$mlabel;
      }
      else
      echo '<option value = "'.$month_start_date.'"  >'.$mlabel.'</option>';


      }
      
    //   if($payroll_month_ref)
    //   {
    //   $sql_student="Select DISTINCT(payroll_type) from staff_payroll_log where del=1 AND payroll_type!='Salary' AND payroll_month='$payroll_month_ref' ";
    //   $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
    //   while(($rows_student=mysqli_fetch_array($result_student))!=false)
    //   {
    //       $class_course_id=$rows_student[0];
    //       $search_category_ref.=" A.job_category='$class_course_id' OR";
    //       $cat_name_tmp[$class_course_id]=$class_course_id;
    //   }
    //   if($search_category_ref)
    //   $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";

    //   }

      ?>
                                                </select>
                                            </div>
                                            <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-danger">Go</button> </div>
                                            <?PHP 

 if($_POST['Submit']=='Generate' && sizeof($payroll_month_ref)>0  )
 {

  $sql_student="Select id, category_name from  edu_setup_tb where del=1 AND category_name!='Management' AND  category='Category' ORDER BY category_order ASC";
  $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
  $cat_name_list=array();
  while(($rows_student=mysqli_fetch_array($result_student))!=false)
  {
   $class_course_id=$rows_student[0];
   $class_course_ref=$rows_student[1]; 
   if($cat_name_tmp[$class_course_id])
   $cat_name_list[$class_course_id]=$class_course_ref; 
  }  
   ?>
   
                                            <div class="col-sm-6 text-right">
                                                <input type="button" name="Submit" value="Print" class="btn btn-info" onClick="callPrintContent('att_report_span','1','salary_style_id')" /></div>
                                            <?PHP 
    $payroll_month_data=$payroll_month_ref;                                     
    sort($payroll_month_data);
    
    $payroll_month_str='';
    if(sizeof($payroll_month_data)>1)
    {
       
        $last_month=sizeof($payroll_month_data)-1;
       $payroll_month_str=date('F Y',strtotime($payroll_month_data[0]))." to ".date('F Y',strtotime($payroll_month_data[$last_month])); 
    }
    else
    {
       $payroll_month_str=date('F Y',strtotime($payroll_month_data[0])); 
    }
    
                                            
   $att_header=array();
   $print_setup=callPrintSetup(1);
//   $att_header[0]=$print_setup['title'];
$att_header[0]="Payroll Consolidated Report";
   $att_header[1]=$print_setup['sub_title'];
  $att_header[2]=$payroll_month_str;
   $att_header['generated_by']='Printed by '.$_SESSION['empusername_login'].' on '.date('d M Y').' at '.date('h:i a');
   callPrintHeader($att_header,$print_setup);

 }
 ?>
                                        </div>
                                        <?PHP 
if(sizeof($payroll_month_ref)>0 ){
    
?>
                                        <div class="form-group ">
                                            <p></p>
                                            <div class="col-sm-12" id="att_report_span">
                                                <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" >
                                        <thead><tr>
                                             <th width="20%" rowspan="2">Month</th>
                                             <th width="20%" colspan="3">Employee Details
                                                 
                                             </th>
                                             <th width="15%" rowspan="2">Net Pay</th>
                                             <th width="15%" rowspan="2">LOP</th>
                                             <th width="15%" rowspan="2">EPF(Staff)</th>
                                            
                                             <th width="15%" rowspan="2">ESI(Staff)</th> 
                                             <th width="15%" rowspan="2">EPF(Employer)</th>
                                             <th width="15%" rowspan="2">ESI(Employer)</th>
                                             <th width="15%" rowspan="2">Loan</th>
                                             <th width="15%" rowspan="2">TDS</th>
                                             <th width="15%" rowspan="2">Professional Tax</th>
                                        </tr>
                                        <tr>
                                            
                                            <th>Total No. of Employees</th>
                                            <th>Newly Joined Employees</th>
                                            
                                            <th>Resigned Employees</th>
                                            
                                        </tr>
                                        </thead><tbody>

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
     while(($rows_cat = mysqli_fetch_array($result_cat)) !=false)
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

$payroll_months=$payroll_month_ref;
// sort($payroll_months);

$net_pay_staff=0;
$net_emp_lop=0;
$pf_staff=0;
$esi_staff=0;
$pf_employer=0;
$esi_employer=0;
$loan_staff=0;
$tds_sal=0;
$ptax_sal=0;
$staff_count=$new_staff_count=$resigned_staff_count=0;

foreach($payroll_months as $payroll_month_ref)
{
    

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
$cmonth=getPayrollDBData($search_category_ref, $payroll_month_ref, $final_input_list);

$payroll_pmonth_ref=date('Y-m-d',strtotime($payroll_month_ref.' -1 month'));
$final_input_list=array(
     'title' => $report_for_ref,
     'payroll_month' => $payroll_pmonth_ref,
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
$pmonth=getPayrollDBData($search_category_ref, $payroll_pmonth_ref, $final_input_list);  


//include_once('staff_attendance.php');
//$attResults=getPayrollAttendance($payroll_month_ref, $search_category_ref, $cat_name_list);  

$cm_payroll=$cmonth[1];
$pm_payroll=$pmonth[1];
$sal_increment=$attResults[2];
$sal_decrement=$attResults[3];
$sal_addition=$attResults[4];
$cm_working=$cmonth[2];
$pm_working=$pmonth[2];

$sal_calculation=($pm_payroll['net_assure']+$sal_increment+$sal_addition+$cm_payroll['new_stf_amt'])-($pm_payroll['res_stf_amt']+$sal_decrement);
  /*
echo " 
<p class='pd_content_1'> Number of working days for ".date('F Y',strtotime($payroll_month_ref))." : <strong>".$cm_working."</strong> days</p>

" */

$payroll_month_ending = date("Y-m-t", strtotime($payroll_month_ref));
// echo $payroll_month_ref."-".$payroll_month_ending;

$staff_nj_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del =1 AND B.del=1 AND A.joined_date>='$payroll_month_ref' AND A.joined_date<=
        '$payroll_month_ending' AND  A.joined_date!='0000-00-00' AND B.payroll_month='$payroll_month_ref'  "));
        
        $new_staff_count+=$staff_nj_count;
        
        $staff_re_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del =1 AND B.del=1 AND A.releaving_date>='$payroll_month_ref' AND A.releaving_date<=
        '$payroll_month_ending' AND  A.releaving_date!='0000-00-00' AND B.payroll_month='$payroll_month_ref'  "));
        
        $resigned_staff_count+=$staff_re_count;


echo  '<tr>
        <td>'.date('F Y', strtotime($payroll_month_ref)).'</td>
        <td style="text-align: right">'.$cm_payroll['staff_count'].'</td>
        <td style="text-align: right">'.$staff_nj_count.'</td>
        <td style="text-align: right">'.$staff_re_count.'</td>
        
        <td style="text-align: right">'.IND_money_format($cm_payroll['net_pay_staff']).'</td>
        <td style="text-align: right">'.IND_money_format($cm_payroll['net_emp_lop']).'</td>
        <td style="text-align: right">'.IND_money_format($cm_payroll['pf_staff']).'</td>
        <td style="text-align: right">'.IND_money_format($cm_payroll['esi_staff']).'</td>
        <td style="text-align: right">'.IND_money_format($cm_payroll['pf_employer']).'</td>
        <td style="text-align: right">'.IND_money_format($cm_payroll['esi_employer']).'</td>
        <td style="text-align: right">'.IND_money_format($cm_payroll['loan_staff']).'</td>
        <td style="text-align: right">'.IND_money_format($cm_payroll['tds_sal']).'</td>
        <td style="text-align: right">'.IND_money_format($cm_payroll['ptax_sal']).'</td>
        </tr>

 
';
$net_pay_staff+=$cm_payroll['net_pay_staff'];
$net_emp_lop+=$cm_payroll['net_emp_lop'];
$pf_staff+=$cm_payroll['pf_staff'];
$esi_staff+=$cm_payroll['esi_staff'];
$pf_employer+=$cm_payroll['pf_employer'];
$esi_employer+=$cm_payroll['esi_employer'];
$loan_staff+=$cm_payroll['loan_staff'];
$tds_sal+=$cm_payroll['tds_sal'];
$ptax_sal+=$cm_payroll['ptax_sal'];

$staff_count+=$cm_payroll['staff_count'];
$new_staff_count+=$cm_payroll['new_stf_count'];
$resigned_staff_count+=$cm_payroll['res_stf_count'];

}
echo '
<tr>
<th>Grand Total</th>
<th></th>
<th style="text-align: right">'.$new_staff_count.'</th>
<th style="text-align: right">'.$resigned_staff_count.'</th>
<th style="text-align: right">'.IND_money_format($net_pay_staff).'</th>
<th style="text-align: right">'.IND_money_format($net_emp_lop).'</th>
<th style="text-align: right">'.IND_money_format($pf_staff).'</th>
<th style="text-align: right">'.IND_money_format($esi_staff).'</th>
<th style="text-align: right">'.IND_money_format($pf_employer).'</th>
<th style="text-align: right">'.IND_money_format($esi_employer).'</th>
<th style="text-align: right">'.IND_money_format($loan_staff).'</th>
<th style="text-align: right">'.IND_money_format($tds_sal).'</th>
<th style="text-align: right">'.IND_money_format($ptax_sal).'</th>
</tr>
</tbody>
         </table>';
echo $print_setup['signature'];

//echo $attResults[1];
 



/*
$dm_payroll=array();
$dm_clr=array();
$dm_payroll['net_pay_staff']=$cm_payroll['net_pay_staff']-$pm_payroll['net_pay_staff'];
$dm_payroll['net_pay_tant']=$cm_payroll['net_pay_tant']-$pm_payroll['net_pay_tant'];
$dm_payroll['net_emp_ctc']=$cm_payroll['net_emp_ctc']-$pm_payroll['net_emp_ctc'];
$dm_payroll['net_emp_lop']=$cm_payroll['net_emp_lop']-$pm_payroll['net_emp_lop'];
$dm_payroll['staff_count']=$cm_payroll['staff_count']-$pm_payroll['staff_count'];

if($dm_payroll['net_pay_staff']>0)
$dm_clr['net_pay_staff']=' <span style="color:#4CAF50">&#8593;</span>';
else if($dm_payroll['net_pay_staff']<0)
$dm_clr['net_pay_staff']=' <span style="color:#CD0100">&#8595;</span>';

if($dm_payroll['net_pay_tant']>0)
$dm_clr['net_pay_tant']=' <span style="color:#4CAF50">&#8593;</span>';
else if($dm_payroll['net_pay_tant']<0)
$dm_clr['net_pay_tant']=' <span style="color:#CD0100">&#8595;</span>';

if($dm_payroll['net_emp_ctc']>0)
$dm_clr['net_emp_ctc']=' <span style="color:#4CAF50">&#8593;</span>';
else if($dm_payroll['net_emp_ctc']<0)
$dm_clr['net_emp_ctc']=' <span style="color:#CD0100">&#8595;</span>';

if($dm_payroll['net_emp_lop']>0)
$dm_clr['net_emp_lop']=' <span style="color:#4CAF50">&#8593;</span>';
else if($dm_payroll['net_emp_lop']<0)
$dm_clr['net_emp_lop']=' <span style="color:#CD0100">&#8595;</span>';

if($dm_payroll['staff_count']>0)
$dm_clr['staff_count']=' <span style="color:#4CAF50">&#8593;</span>';
else if($dm_payroll['staff_count']<0)
$dm_clr['staff_count']=' <span style="color:#CD0100">&#8595;</span>';


 



echo ' 
<table class="table-bordered" cellpadding="2" cellspacing="0" width="100%">
<tr bgcolor="#7f7f7f">
<td height="45" valign="middle" class="text-center pd_header" nowrap  width="20%"><p style="font-size:18px;"> Month </p></td>
<td valign="middle" class="text-center pd_header" nowrap  width="20%"><p style="font-size:18px;"> Total<br>Payable </p></td>
<td valign="middle" class="text-center pd_header" nowrap  width="20%"><p style="font-size:18px;"> Tax & Non-Tax<br>Payments </p></td>
<td valign="middle" class="text-center pd_header" nowrap  width="20%"><p style="font-size:18px;"> Total<br>Employee CTC </p></td>
<td valign="middle" class="text-center pd_header" nowrap  width="20%"><p style="font-size:18px;"> LOP </p></td>
</tr>

<tr>

<td valign="top" class="text-center" bgcolor="#e6e6e6">
<p class="pd_content_1"><strong>'.date('F Y',strtotime($payroll_month_ref)).'</strong></p> 
 </td>
<td valign="top" class="text-center" bgcolor="#f3f3f3">
<p class="pd_content_1">'.IND_money_format($cm_payroll['net_pay_staff']).'</p>
<p class="pd_content_1"><small>('.$cm_payroll['staff_count'].')</small></p>
</td>
<td valign="top" class="text-center" bgcolor="#e6e6e6">
<p class="pd_content_1">'.IND_money_format($cm_payroll['net_pay_tant']).'</p> 
 </td>
<td valign="top" class="text-center" bgcolor="#cecece">
<p class="pd_content_1">'.IND_money_format($cm_payroll['net_emp_ctc']).'</p> 
 </td>
 <td valign="top" height="25" class="text-center"> 
<p class="pd_content_1">'.IND_money_format($cm_payroll['net_emp_lop']).'</p> 
  </td>
</tr>

<tr> 
<td valign="top" class="text-center" bgcolor="#e6e6e6">
<p class="pd_content_1"><strong>'.date('F Y',strtotime($payroll_pmonth_ref)).'</strong></p> 
 </td>
<td valign="top" class="text-center" bgcolor="#f3f3f3">
<p class="pd_content_1">'.IND_money_format($pm_payroll['net_pay_staff']).'</p>
<p class="pd_content_1"><small>('.$pm_payroll['staff_count'].')</small></p>
</td>
<td valign="top" class="text-center" bgcolor="#e6e6e6">
<p class="pd_content_1">'.IND_money_format($pm_payroll['net_pay_tant']).'</p> 
 </td>
<td valign="top" class="text-center" bgcolor="#cecece">
<p class="pd_content_1">'.IND_money_format($pm_payroll['net_emp_ctc']).'</p> 
 </td>
 <td valign="top" height="25" class="text-center" > 
<p class="pd_content_1">'.IND_money_format($pm_payroll['net_emp_lop']).'</p> 
  </td>
</tr>


<tr> 
<td valign="top" class="text-center" bgcolor="#C7C7C7">
<p class="pd_content_1"><strong> Difference</strong> </p> 
 </td>
<td valign="top" class="text-center" bgcolor="#C7C7C7">
<p class="pd_content_1"><strong>'.IND_money_format($dm_payroll['net_pay_staff']).$dm_clr['net_pay_staff'].'</strong></p>
<p class="pd_content_1">('.$dm_payroll['staff_count'].')</p>
</td>
<td valign="top" class="text-center" bgcolor="#C7C7C7">
<p class="pd_content_1"><strong>'.IND_money_format($dm_payroll['net_pay_tant']).$dm_clr['net_pay_tant'].'</strong></p> 
 </td>
<td valign="top" class="text-center" bgcolor="#C7C7C7">
<p class="pd_content_1"><strong>'.IND_money_format($dm_payroll['net_emp_ctc']).$dm_clr['net_emp_ctc'].'</strong></p> 
 </td>
 <td valign="top" height="25" class="text-center" bgcolor="#C7C7C7"> 
<p class="pd_content_1"><strong>'.IND_money_format($dm_payroll['net_emp_lop']).$dm_clr['net_emp_lop'].'</strong></p> 
  </td>
</tr>

';

$sql_month="SELECT  *  FROM staff_payroll_log where del=1 AND payroll_type='Salary' AND payroll_month<'$payroll_pmonth_ref' ORDER BY payroll_month DESC LIMIT 10";
$result_month=mysql_query($sql_month);
while(($row_month=mysql_fetch_array($result_month))!=false)
{
$month_start_date=$row_month['payroll_month'];
$pmonth_start_date=date('Y-m-d',strtotime($month_start_date));
 
$final_input_list=array(
     'title' => $report_for_ref,
     'payroll_month' => $pmonth_start_date,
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
$pmonth=getPayrollDBData($search_category_ref, $pmonth_start_date, $final_input_list); 

$pm_payroll=$pmonth[1];

$dm_payroll=array();
$dm_clr=array();
$dm_payroll['net_pay_staff']=$cm_payroll['net_pay_staff']-$pm_payroll['net_pay_staff'];
$dm_payroll['net_pay_tant']=$cm_payroll['net_pay_tant']-$pm_payroll['net_pay_tant'];
$dm_payroll['net_emp_ctc']=$cm_payroll['net_emp_ctc']-$pm_payroll['net_emp_ctc'];
$dm_payroll['net_emp_lop']=$cm_payroll['net_emp_lop']-$pm_payroll['net_emp_lop'];
$dm_payroll['staff_count']=$cm_payroll['staff_count']-$pm_payroll['staff_count'];

if($dm_payroll['net_pay_staff']>0)
$dm_clr['net_pay_staff']=' <span style="color:#4CAF50; font-size:16px; font-weight:bold;">&#8593;</span>';
else if($dm_payroll['net_pay_staff']<0)
$dm_clr['net_pay_staff']=' <span style="color:#CD0100; font-size:16px; font-weight:bold;">&#8595;</span>';

if($dm_payroll['net_pay_tant']>0)
$dm_clr['net_pay_tant']=' <span style="color:#4CAF50; font-size:16px; font-weight:bold;">&#8593;</span>';
else if($dm_payroll['net_pay_tant']<0)
$dm_clr['net_pay_tant']=' <span style="color:#CD0100; font-size:16px; font-weight:bold;">&#8595;</span>';

if($dm_payroll['net_emp_ctc']>0)
$dm_clr['net_emp_ctc']=' <span style="color:#4CAF50; font-size:16px; font-weight:bold;">&#8593;</span>';
else if($dm_payroll['net_emp_ctc']<0)
$dm_clr['net_emp_ctc']=' <span style="color:#CD0100; font-size:16px; font-weight:bold;">&#8595;</span>';

if($dm_payroll['net_emp_lop']>0)
$dm_clr['net_emp_lop']=' <span style="color:#4CAF50; font-size:16px; font-weight:bold;">&#8593;</span>';
else if($dm_payroll['net_emp_lop']<0)
$dm_clr['net_emp_lop']=' <span style="color:#CD0100; font-size:16px; font-weight:bold;">&#8595;</span>';

if($dm_payroll['staff_count']>0)
$dm_clr['staff_count']=' <span style="color:#4CAF50; font-size:16px; font-weight:bold;">&#8593;</span>';
else if($dm_payroll['staff_count']<0)
$dm_clr['staff_count']=' <span style="color:#CD0100; font-size:16px; font-weight:bold;">&#8595;</span>';

echo '<tr> 
<td valign="top" class="text-center" bgcolor="#e6e6e6">
<p class="pd_content_1"><strong>'.date('F Y',strtotime($pmonth_start_date)).'</strong></p> 
 </td>
<td valign="top" class="text-center" bgcolor="#f3f3f3">
<p class="pd_content_1">'.IND_money_format($pm_payroll['net_pay_staff']).$dm_clr['net_pay_staff'].'</p>
<p class="pd_content_1"><small>('.$pm_payroll['staff_count'].')</small></p>
</td>
<td valign="top" class="text-center" bgcolor="#e6e6e6">
<p class="pd_content_1">'.IND_money_format($pm_payroll['net_pay_tant']).$dm_clr['net_pay_tant'].'</p> 
 </td>
<td valign="top" class="text-center" bgcolor="#cecece">
<p class="pd_content_1">'.IND_money_format($pm_payroll['net_emp_ctc']).$dm_clr['net_emp_ctc'].'</p> 
 </td>
 <td valign="top" height="25" class="text-center" > 
<p class="pd_content_1">'.IND_money_format($pm_payroll['net_emp_lop']).$dm_clr['net_emp_lop'].'</p> 
  </td>
</tr>';
}



 
echo '
</table></p>';

*/


     ?>
                                            </div>
                                        </div>



                                        <?PHP 
 }
 else {
      ?>
                                        <div id="f_content"></div>
                                        <div id="f_status"></div>
                                        <?PHP 
 }



function getPayrollDBData($search_category_ref, $payroll_month_ref, $final_input_list)
{
    //   $sql_salary=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  SUM(B.total_amount), SUM(B.gross_pay), SUM(B.total_deduction), SUM(B.net_pay), SUM(B.lop_amount), SUM(B.arrear_amount), SUM(B.loan_amount), SUM(B.other_deduction), SUM(B.tds_amount), SUM(B.jr_amount), COUNT(B.id), MIN(B.from_date), MAX(B.to_date), SUM(B.prof_tax), SUM(B.incentive_amount), SUM(B.medical_insurance), SUM(B.unif_deduction), SUM(B.eb_amount)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND total_days!='' "));
    $sql_salary=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  SUM(B.total_amount), SUM(B.gross_pay), SUM(B.total_deduction), SUM(B.net_pay), SUM(B.lop_amount), SUM(B.arrear_amount), SUM(B.loan_amount), SUM(B.other_deduction), SUM(B.tds_amount),COUNT(B.id),SUM(B.prof_tax)FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND total_days!='' "));
      
       
    $final_assured_salary=$sql_salary[0];
    $final_gross_pay=$sql_salary[1];
    $final_total_deduction=$sql_salary[2];
    $final_net_pay=$sql_salary[3];
    $final_lop_amount=$sql_salary[4];
    $final_arrear_amount=$sql_salary[5];
    $final_loan_amount=$sql_salary[6];
    $final_other_deduction=$sql_salary[7];
    $final_tds_amount=$sql_salary[8];
    $final_jr_amount=$sql_salary[9];
    $final_staff_count=$sql_salary[9];
    $final_sal_fdate=$sql_salary[11];
    $final_sal_tdate=$sql_salary[12];
    $final_ptax_amount=$sql_salary[13];
    $final_incentive_amount=$sql_salary[14];
    $final_medical_insurance=$sql_salary[15];
    $final_uniform_amount=$sql_salary[16];
    $final_eb_amount=$sql_salary[17];

    $employee_pay_amount=$total_pay_amount=$employer_pay_amount=0;

    $employee_pay_amount=$final_other_deduction+$final_loan_amount+$final_medical_insurance+$final_uniform_amount+$final_eb_amount;
    $employer_pay_amount=0;
    $total_pay_amount=$employee_pay_amount;
    
    $final_jrpay_amount=0;
    if($final_jr_amount>0){
      $sql_otdeduct=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  SUM(B.net_pay)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.jr_amount>0 "));
      if($sql_otdeduct[0]>0)
        $final_jrpay_amount=$sql_otdeduct[0];
    }
    
    $otdect_str=$oadv_str=$tds_str=$lop_str=$ptax_str=$minsurance_str=$uniform_str='';

    if($final_other_deduction>0){
      $sql_otdeduct=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.other_deduction)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.other_deduction>0 "));
      if($sql_otdeduct[0]>0)
        $otdect_str=' ('.$sql_otdeduct[0].' Staff)';
    }
    
     if($final_medical_insurance>0){
      $sql_minsurance=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.medical_insurance)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.medical_insurance>0 "));
      if($sql_minsurance[0]>0)
        $minsurance_str=' ('.$sql_minsurance[0].' Staff)';
    }

    if($final_incentive_amount>0){
      $sql_otdeduct=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.incentive_amount)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.incentive_amount>0 "));
      if($sql_otdeduct[0]>0)
        $incentive_str=' ('.$sql_otdeduct[0].' Staff)';
    }
    if($final_uniform_amount>0){
      $sql_uniform=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.unif_deduction)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.unif_deduction>0 "));
      if($sql_uniform[0]>0)
        $uniform_str=' ('.$sql_uniform[0].' Staff)';
    }
    if($final_eb_amount>0){
      $sql_ebded=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.eb_amount)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.eb_amount>0 "));
      if($sql_ebded[0]>0)
        $ebded_str=' ('.$sql_ebded[0].' Staff)';
    }
    if($final_loan_amount>0){
      $sql_ladvance=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.loan_amount)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.loan_amount>0 "));
      if($sql_ladvance[0]>0)
        $oadv_str=' ('.$sql_ladvance[0].' Staff)';
    }

    if($final_tds_amount>0){
      $sql_tds=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.tds_amount)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.tds_amount>0 "));
      if($sql_tds[0]>0) 
        $tds_str=' ('.$sql_tds[0].' Staff)';
    }
    if($final_ptax_amount>0){
        $sql_ptax=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT COUNT(B.prof_tax) FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 $search_category_ref AND B.payroll_month='$payroll_month_ref' AND B.prof_tax>0 "));
        if($sql_ptax[0]>0)
        $ptax_str=' ('.$sql_ptax[0].' Staff)';
    }
     
      $sql_tds=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.lop_amount)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND (B.lop_amount-B.jr_amount)>0 "));
      if($sql_tds[0]>0)
        $lop_str= $sql_tds[0]; 

      $sql_tds=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.p_remarks), SUM(B.total_amount), SUM(B.jr_amount)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.p_remarks LIKE 'New%'  "));
      $total_newstaff=$sql_tds[0];
      $total_newsalary=$sql_tds[1]; 

      $sql_tds=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  COUNT(B.p_remarks), SUM(B.total_amount), SUM(B.jr_amount)  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.p_remarks LIKE 'Resigned %'  "));
      $total_resignstaff=$sql_tds[0];
      $total_resignsalary=$sql_tds[1];
 
      $payroll_pmonth_ref=date('Y-m-d',strtotime($payroll_month_ref.' +1 month'));
      $sql_tds=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.staff_id FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_pmonth_ref' AND B.p_remarks = 'Resigned' ");
      while(($row_tds=mysqli_fetch_array($sql_tds))!=false)
      {
        $rstf=$row_tds[0]; 
        $sql_tds1=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.total_amount FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.staff_id='$rstf'  AND B.payroll_month<'$payroll_pmonth_ref' AND B.total_amount>0  ")); 
        $total_resignstaff++;
        $total_resignsalary+=$sql_tds1[0];
      } 
      
      $f_wstaff=floor(($final_staff_count/100)*70);
       $sql_tds=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.working_days  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref' AND B.total_amount>0  group by B.working_days HAVING COUNT(B.working_days)> '$f_wstaff' "));
      $total_working_days=$sql_tds[0]; 
      
      
    $sql_pcal='SELECT * FROM  staff_payroll_log WHERE del=1 AND payroll_month="'.$payroll_month_ref.'" AND payroll_type="Salary"';
    $result_pcal=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pcal);
    $row_pcal=mysqli_fetch_array($result_pcal); 
    $payroll_generated_on=$row_pcal['generated_on'];
    $payroll_generated_by=$row_pcal['generated_by'];

    if($payroll_generated_on && $payroll_generated_on!='0000-00-00 00:00:00')
      $payroll_generated_on=', Generated by '.$payroll_generated_by.' on '.date('d M Y',strtotime($payroll_generated_on)).' at '.date('h:i a',strtotime($payroll_generated_on));
    else
      $payroll_generated_on='';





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
     $bank_pcount=$bank_details['counter']['cheque']+$bank_details['counter']['transfer']+0; 
     $final_bank_payment+=$bank_transfer_amount+$bank_cheque_amount;
     $total_staff_count+=$bank_pcount;
    //  echo "staff".$total_staff_count;
     if($bank_transfer_amount>0)
     {
          $bank_transfer_details.='<tr>
          <td height="25" valign="top" >1.'.(++$bcount).'. Salary  Bank Transfer – '.$bank_name.' ('.($bank_details['counter']['transfer']+0).' Staff)</td>
          <td valign="top" class="text-right">-</td>
          <td valign="top" class="text-right">'.IND_money_format("$bank_transfer_amount").'</td>
          <td valign="top" class="text-right">'.IND_money_format("$bank_transfer_amount").'</td>
          </tr>';
     }
     if($bank_cheque_amount>0)
     {
          $bank_transfer_details.='<tr>
          <td height="25" valign="top" >1.'.(++$bcount).'. Salary  Cheque'.($bank_name?' – ':'').$bank_name.' ('.($bank_details['counter']['cheque']+0).' Staff)</td>
          <td valign="top" class="text-right">-</td>
          <td valign="top" class="text-right">'.IND_money_format("$bank_cheque_amount").'</td>
          <td valign="top" class="text-right">'.IND_money_format("$bank_cheque_amount").'</td>
          </tr>';
     }


}

//$total_staff_count=$final_staff_count;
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
     $block_name=$rent_details['fullname'];
     $r_employee_pay=$rent_details['employee'];
     $r_employer_pay=$rent_details['employer'];
     $r_total_pay=$rent_details['total'];
     $r_total_cnt=$rent_details['counter'];
     if($r_total_pay>0)
     {
          $employee_pay_amount+=$r_employee_pay;
          $employer_pay_amount+=$r_employer_pay;
          $total_pay_amount+=$r_total_pay;

          $rental_pay_details.='<tr>
          <td height="25" valign="top" >2.1.'.(++$pcount).'. '.$block_name.' ('.$r_total_cnt.' staff) </td>
          <td valign="top" class="text-right">'.IND_money_format("$r_employee_pay").'</td>
          <td valign="top" class="text-right">'.IND_money_format("$r_employer_pay").'</td>
          <td valign="top" class="text-right">'.IND_money_format("$r_total_pay").'</td>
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
$m_total_cnt=$f_mess_pay['counter'];
if($m_total_pay>0)
{
     $employee_pay_amount+=$m_employee_pay;
     $employer_pay_amount+=$m_employer_pay;
     $total_pay_amount+=$m_total_pay;

     $rental_pay_details.='<tr>
     <td height="25" valign="top" >2.1.'.(++$pcount).'. Mess ('.$m_total_cnt.' Staff)</td>
     <td valign="top" class="text-right">'.IND_money_format("$m_employee_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$m_employer_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$m_total_pay").'</td>
     </tr>';
}






/////////////////////////PF Payment//////////////////////
$final_input_list['title']="pf";
$pf_payment=getPFPayment($final_input_list);
$p_employee_pay=$pf_payment[1]['employee'];
$p_employer_pay=$pf_payment[1]['employer'];
$p_total_pay=$pf_payment[1]['total'];
$p_total_cnt=$pf_payment[2];
if($p_total_pay>0)
{
     $employee_pay_amount+=$p_employee_pay;
     $employer_pay_amount+=$p_employer_pay;
     $total_pay_amount+=$p_total_pay;

     $rental_pay_details.='<tr>
     <td height="25" valign="top" >2.1.'.(++$pcount).'. EPF ('.$p_total_cnt.' Staff)</td>
     <td valign="top" class="text-right">'.IND_money_format("$p_employee_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$p_employer_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$p_total_pay").'</td>
     </tr>';
}


/////////////////////////ESI Payment//////////////////////
$final_input_list['title']="mess";
$esi_payment=getESIPayment($final_input_list);
$e_employee_pay=$esi_payment[1]['employee'];
$e_employer_pay=$esi_payment[1]['employer'];
$e_total_pay=$esi_payment[1]['total'];
$p_total_cnt=$esi_payment[2];
if($e_total_pay>0)
{
     $employee_pay_amount+=$e_employee_pay;
     $employer_pay_amount+=$e_employer_pay;
     $total_pay_amount+=$e_total_pay;

     $rental_pay_details.='<tr>
     <td height="25" valign="top" >2.1.'.(++$pcount).'. ESI ('.$p_total_cnt.' Staff)</td>
     <td valign="top" class="text-right">'.IND_money_format("$e_employee_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$e_employer_pay").'</td>
     <td valign="top" class="text-right">'.IND_money_format("$e_total_pay").'</td>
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



$final_data_content=' 
<p class="pd_content_1">Salary Period:  <strong>'.date('d-m-Y',strtotime($final_sal_fdate)).'</strong> to <strong>'.date('d-m-Y',strtotime($final_sal_tdate)).'</strong>'.$payroll_generated_on.' </p>

<table class="table-bordered" cellpadding="2" cellspacing="0" >
<tr bgcolor="#7f7f7f">
<td height="45" valign="middle" class="text-center pd_header" nowrap> 1. Pay Check </td>
<td valign="middle" class="text-center pd_header" nowrap> 2. Pay Liabilities </td>
<td valign="middle" class="text-center pd_header" nowrap> 3. Total CTC </td>
<td valign="middle" class="text-center pd_header" nowrap> Reference </td>
</tr>

<tr>

<td rowspan="2" valign="top" class="text-center" width="180" bgcolor="#f3f3f3">
<p class="pd_header_1">'.IND_money_format("$final_net_pay").'</p>
<p class="pd_content_1">Net Pay<br>('.$total_staff_count.' Staff)</p>
</td>
<td valign="top" class="text-center" width="180" bgcolor="#e6e6e6">
<p class="pd_header_2">'.IND_money_format("$total_pay_amount").'</p>
<p class="pd_content_2">Tax & Non-Tax Payments</p>
 </td>
<td rowspan="2" valign="top" class="text-center" width="180" bgcolor="#cecece">
<p class="pd_header_1">'.IND_money_format("$final_net_payment").'</p>
<p class="pd_content_1"><small>Total CTC=Pay Check+Pay Liabilities</small></p>
 </td>
 <td rowspan="2"  valign="top" height="45" class="text-center" width="180">
 <p class="pd_header_1">'.IND_money_format($final_lop_amount-$final_jr_amount).'</p>
 <p class="pd_content_1">LOP<br> for '.($lop_str+0).' Staff</p>

  </td>
</tr>

<tr>
<td valign="top" height="45" class="text-center" bgcolor="#e6e6e6">

<table cellpadding="5" cellspacing="0">
 <tr><td width="50%" nowrap align="center">
 <p class="pd_header_2">'.IND_money_format($employee_pay_amount).'</p>
 <p class="pd_content_2">Staff</p>
 </td><td width="50%" nowrap align="center" class="border_left">
<p class="pd_header_2">'.IND_money_format("$employer_pay_amount").'</p>
 <p class="pd_content_2">Employer</p>
 </td></tr></table>
 
  

 </td>
</tr>
</table>
<br>
<table class="table-bordered" cellpadding="2" cellspacing="0" >
<thead><tr bgcolor="#c7c7c7">
<th width="330" height="25" valign="top" align="center">Particulars </th>
<th width="130" valign="top" align="center">Staff</th>
<th width="130" valign="top" align="center">Employer</th>
<th width="130" valign="top" align="center">Total</th>
</tr></thead><tbody>

<tr bgcolor="#f3f3f3">
<td height="28" colspan="4" valign="top" ><strong style="color:#666; Font-size:18px;">1. Pay Check</strong></td>
</tr>
'.$bank_transfer_details.'
<tr bgcolor="#e6e6e6">
<td height="25" valign="top"  class="text-right"><strong>Net Payable</strong></td>
<td valign="top" class="text-right">-</td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$final_bank_payment").'</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$final_bank_payment").'</strong></td>
</tr>
<tr bgcolor="#f3f3f3">
<td height="28" colspan="4" valign="top" ><strong style="color:#666; Font-size:18px;">2. Pay Liabilities</strong>  </td>
</tr>

<tr bgcolor="#f3f3f3">
<td height="28" colspan="4" valign="top" >2.1. Non-Tax Payments </td>
</tr>
'.$rental_pay_details.'

<tr>
<td height="25" valign="top" >2.1.'.(++$pcount).'. Other Deduction'.$otdect_str.' </td>
<td valign="top" class="text-right">'.IND_money_format("$final_other_deduction").'</td>
<td valign="top" class="text-right">0</td>
<td valign="top" class="text-right">'.IND_money_format("$final_other_deduction").'</td>
</tr>
<tr>
<td height="25" valign="top" >2.1.'.(++$pcount).'. Meical Insurance'.$minsurance_str.' </td>
<td valign="top" class="text-right">'.IND_money_format("$final_medical_insurance").'</td>
<td valign="top" class="text-right">0</td>
<td valign="top" class="text-right">'.IND_money_format("$final_medical_insurance").'</td>
</tr>
<tr>
<td height="25" valign="top" >2.1.'.(++$pcount).'. Uniform Deduction'.$uniform_str.' </td>
<td valign="top" class="text-right">'.IND_money_format("$final_uniform_amount").'</td>
<td valign="top" class="text-right">0</td>
<td valign="top" class="text-right">'.IND_money_format("$final_uniform_amount").'</td>
</tr>
<tr>
<td height="25" valign="top" >2.1.'.(++$pcount).'. EB Deduction'.$ebded_str.' </td>
<td valign="top" class="text-right">'.IND_money_format("$final_eb_amount").'</td>
<td valign="top" class="text-right">0</td>
<td valign="top" class="text-right">'.IND_money_format("$final_eb_amount").'</td>
</tr>
<tr>
<td height="25" valign="top" >2.1.'.(++$pcount).'. Loan/Advance'.$oadv_str.' </td>
<td valign="top" class="text-right">'.IND_money_format("$final_loan_amount").'</td>
<td valign="top" class="text-right">0</td>
<td valign="top" class="text-right">'.IND_money_format("$final_loan_amount").'</td>
</tr>

<tr bgcolor="#f3f3f3">
<td height="28" colspan="4" valign="top" >2.2. Tax Payments</td>
</tr>

<tr>
<td height="25" valign="top" >2.2.1. TDS'.$tds_str.' </td>
<td valign="top" class="text-right">'.IND_money_format("$final_tds_amount").'</td>
<td valign="top" class="text-right">0</td>
<td valign="top" class="text-right">'.IND_money_format("$final_tds_amount").'</td>
</tr>
<tr>
<td height="25" valign="top" >2.2.2. Professional Tax'.$ptax_str.' </td>
<td valign="top" class="text-right">'.IND_money_format("$final_ptax_amount").'</td>
<td valign="top" class="text-right">0</td>
<td valign="top" class="text-right">'.IND_money_format("$final_ptax_amount").'</td>
</tr>
<tr bgcolor="#e6e6e6">
<td height="25" valign="top"  class="text-right"><strong>Total Pay Liabilities</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$employee_pay_amount").'</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$employer_pay_amount").'</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$total_pay_amount").'</strong></td>
</tr> 
<tr bgcolor="#f3f3f3">
<td height="28" colspan="4" valign="top" ><strong style="color:#666; Font-size:18px;">3. Others</strong>  </td>
</tr>
<tr>
<td height="25" valign="top" >3.1. Incentives'.$incentive_str.' </td>
<td valign="top" class="text-right">'.IND_money_format("$final_incentive_amount").'</td>
<td valign="top" class="text-right">0</td>
<td valign="top" class="text-right">'.IND_money_format("$final_incentive_amount").'</td>
</tr>
</tbody></table>';
/*

<tr bgcolor="#cecece">
<td height="25" valign="top"  class="text-right"><strong>Total Employee CTC</strong></td>
<td valign="top" class="text-right"><strong>'.IND_money_format("$final_net_payment").'</strong></td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>

<tr>
<td height="28" colspan="4" valign="top" ><strong style="color:#666; font-size:18px;">3. References</strong> </td>
</tr>
<tr>
<td height="25" valign="top" >3.1. Employer Contributtion for PF</td>
<td valign="top" class="text-right">'.IND_money_format("$employer_pay_amount").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>
<tr>
<td height="25" valign="top">3.2. Gross Salary</td>
<td valign="top" class="text-right">'.IND_money_format("$final_gross_pay").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>
<tr>
<td height="25" valign="top" >3.3. LOP </td>
<td valign="top" class="text-right">'.IND_money_format($final_lop_amount-$final_jr_amount).'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>
<tr>
<td height="25" valign="top" >3.4. New & Resigned </td>
<td valign="top" class="text-right">'.IND_money_format("$final_jrpay_amount").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>
<tr>
<td height="25" valign="top" >3.5. Arrear Amount </td>
<td valign="top" class="text-right">'.IND_money_format("$final_arrear_amount").'</td>
<td valign="top" class="text-right"></td>
<td valign="top" class="text-right"></td>
</tr>



*/

// $f_data_ref['staff_count']=$total_staff_count;
$f_data_ref['staff_count']=$final_staff_count;
$f_data_ref['net_pay_staff']=$final_net_pay;
$f_data_ref['net_pay_tant']=$total_pay_amount;
$f_data_ref['net_emp_ctc']=$final_net_payment;

$f_data_ref['net_emp_lop']=($final_lop_amount-$final_jr_amount);
$f_data_ref['net_emp_nre']=$final_jrpay_amount;
$f_data_ref['net_emp_gp']=$final_gross_pay;


$f_data_ref['net_assure']=$final_assured_salary;
$f_data_ref['arrear_sal']=$final_arrear_amount;
$f_data_ref['loan_sal']=$final_arrear_amount;

$f_data_ref['pf_employee']=$employee_pay_amount;
$f_data_ref['pf_employer']=$employer_pay_amount;
$f_data_ref['tds_sal']=$final_tds_amount;
$f_data_ref['ptax_sal']=$final_ptax_amount;
$f_data_ref['odecuct_sal']=$final_other_deduction;

$f_data_ref['minusrance_sal']=$final_medical_insurance;


$f_data_ref['new_stf_count']=$total_newstaff;
$f_data_ref['new_stf_amt']=$total_newsalary;
$f_data_ref['res_stf_count']=$total_resignstaff;
$f_data_ref['res_stf_amt']=$total_resignsalary;
//for pf
$f_data_ref['pf_staff']=$p_employee_pay;
 $f_data_ref['pf_employer1']=$p_employer_pay;
 $f_data_ref['esi_staff']=$e_employee_pay;
 $f_data_ref['esi_employer']=$e_employer_pay;
 $f_data_ref['loan_staff']=$final_loan_amount;
 

  
return array($final_data_content,$f_data_ref,$total_working_days);
}


function getPayrollAttendance($payroll_month_ref, $search_category_ref, $cat_name_list){
 
$payroll_pmonth_ref=date('Y-m-d',strtotime($payroll_month_ref.' -1 month'));

$final_results=array();
$final_attlog=array();
$final_leavelog=array();

$tot_stask=array();  
$staff_task_status=array();
$staff_dept=array();
$leave_involved_staff=array(); 

$sql="SELECT DISTINCT(A.id),   B.total_amount  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1    $search_category_ref  AND B.payroll_month='$payroll_pmonth_ref' AND B.p_remarks='' ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);  
$psal_ref=array();
while(($row_section=mysqli_fetch_array($result))!=false)
{
   $sal_id=$row_section[0];
   $sal_amt=$row_section[1];
   $psal_ref[$sal_id]=$sal_amt+0;
}
$total_sal_diff=0;
$total_sal_duct=0;
$total_sal_addition=0;
$sql="SELECT DISTINCT(A.id), A.staff_id, A.job_category, A.staff_name, A.staff_initial, A.att_category, A.joined_date, A.releaving_date, B.total_amount, B.a_late, B.a_permission, B.a_leave, B.a_absent, B.c_late, B.c_late_to, B.c_permission, B.m_llp, B.m_cl, B.a_llp, B.payroll_ref FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.total_amount>0  $search_category_ref  AND B.payroll_month='$payroll_month_ref'  ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$total_counter=mysqli_num_rows($result);  
while(($row_section=mysqli_fetch_array($result))!=false)
{
$s_id=$row_section[0];
$staff_id=$row_section[1];
$job_category=$row_section[2];
$staff_name=$row_section[3];
$staff_initial=$row_section[4];
$att_category=$row_section[5];
$joined_date=$row_section[6];
$releaving_date=$row_section[7];
$total_amt=$row_section[8]; 

$total_att_late=$row_section[9];
$total_att_permission=$row_section[10];
$total_att_leave=$row_section[11];
$total_att_absent=$row_section[12];

$total_att_clate=$row_section[13];
$total_att_clateto=$row_section[14];
$total_att_cpermission=$row_section[15];

$monthly_lop=$row_section[16];
$monthly_cl=$row_section[17];
$modified_lop=$row_section[18];
$late_permission=$row_section[19];

 

$p_totamt=$psal_ref[$s_id];
if($total_amt  && $p_totamt && $total_amt>$p_totamt)
$total_sal_diff+=($total_amt-$p_totamt);
else if($total_amt  && $p_totamt===0  && $total_amt>$p_totamt)
$total_sal_addition+=($total_amt-$p_totamt);
else if($total_amt===0  &&  $p_totamt && $total_amt<$p_totamt)
$total_sal_duct+=($p_totamt-$total_amt);


//////////////////For Attendance//////////////

$tot_stask[$stid]=0; 
$staff_task_status['tot'][$s_id]=0;
$staff_task_status['name'][$s_id]=trim(addslashes($staff_initial.' '.$staff_name)); 
$staff_dept[$job_category][$s_id]=$s_id;

//////////////////For attendance End//////////////
if($late_permission)
{
$late_permission=stripslashes($late_permission);
$late_permission=json_decode($late_permission,true);
}
else
{
$sql_att_check="SELECT * FROM `basic_setup_payroll_tb` WHERE id=( CASE WHEN (SELECT count(id) FROM `basic_setup_payroll_tb` WHERE id='$att_category' AND del=1) >0 THEN '$att_category' ELSE '1' END)";
$late_permission=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att_check); 
}

$b_minimum_late=$late_permission['minimum_late'];
$b_l_lop=$late_permission['l_lop'];
$b_late_deduct=$late_permission['late_deduct'];
$b_l_lop_type=$late_permission['l_lop_type'];
$b_minimum_permission=$late_permission['minimum_permission'];
$b_p_lop=$late_permission['p_lop'];
$b_p_lop_type=$late_permission['p_lop_type'];
$cl_late_adjust=$late_permission['cl_late_adjust'];
$cl_permission_adjust=$late_permission['cl_permission_adjust'];
$cl_leave_adjust=$late_permission['cl_leave_adjust'];
 
 //echo  '<br>'.$staff_id.'-->A:'.$total_att_absent.', P:'.$total_att_permission.', L:'.$total_att_late.'(M'.$b_minimum_permission.','.$b_minimum_late.')';


if($total_att_absent>0)
{
 $final_leavelog['absent']+=$total_att_absent; 
 $leave_involved_staff['absent'][$s_id]=$s_id;
}

if($b_minimum_late!=0) 
{
   if($total_att_late>$b_minimum_late) 
   $total_att_late=$total_att_late-$b_minimum_late;
   else
   $total_att_late=0;
}


if($total_att_late>0)
{
$final_leavelog['late']+=$total_att_late;
$leave_involved_staff['late'][$s_id]=$s_id;
}
 

if($b_minimum_permission!=0)
{
   if($total_att_permission>$b_minimum_permission) 
   $total_att_permission=$total_att_permission-$b_minimum_permission;
   else
   $total_att_permission=0;
} 

if($total_att_permission>0)
{
$final_leavelog['permission']+=$total_att_permission;
$leave_involved_staff['permission'][$s_id]=$s_id;
}

//echo $total_att_permission;

$total_att_clate=$row_section[13];
$total_att_clateto=$row_section[14];
$total_att_cpermission=$row_section[15];

if($total_att_clate>0)
{
  $l_cto=($total_att_clateto=='permission'?'pe':'a');
  $final_leavelog['late_convert'][$l_cto]+=$total_att_clate;
  $leave_involved_staff['late_convert'][$l_cto][$s_id]=$s_id;
}

if($total_att_cpermission>0)
{ 
  $final_leavelog['permission_convert']['a']+=$total_att_cpermission;
  $leave_involved_staff['permission_convert'][$s_id]=$s_id; 
  $final_leavelog['permission_convert']['pe']+=($b_p_lop>0?($total_att_cpermission/$b_p_lop):$total_att_cpermission);
}

 
  $lop_adjust=$monthly_lop-($monthly_cl+$total_att_absent);
  if($lop_adjust>0)
  {
    $final_leavelog['lop_adjust']+=$lop_adjust;
    $leave_involved_staff['lop_adjust'][$s_id]=$s_id;
  }
   

if($monthly_lop>0)
{ 
  $final_leavelog['lop_convert']+=$monthly_lop;
  $leave_involved_staff['lop_convert'][$s_id]=$s_id; 
}

if($modified_lop>0)
{ 
  $final_leavelog['lop_final']+=$modified_lop;
  $leave_involved_staff['lop_final'][$s_id]=$s_id; 
}





$current_date=$payroll_month_ref;
if($late_permission['payroll_start']=='')
$late_permission['payroll_start']='01';
$current_day=date('d',strtotime($payroll_month_ref));
if($current_day>=$late_permission['payroll_start'])
{
$cl_month=date('Y-m',strtotime($current_date)).'-'.$late_permission['payroll_start'];
$cl_month=date('Y-m-d',strtotime($cl_month));
$cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
}
else {
$cl_month=date('Y-m',strtotime($current_date." -1 month")).'-'.$late_permission['payroll_start'];
$cl_month=date('Y-m-d',strtotime($cl_month));
$cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
}
$att_from_date=strtotime($cl_month);
$att_to_date=strtotime($cl_month_last);
 

$att_stmt_fdate=date('Y-m-d',$att_from_date);
$att_stmt_tdate=date('Y-m-d',$att_to_date);
 
 
$final_att_statement=array();
$att_current_date=date('Y-m-d',$att_from_date);

$total_att_no_of_days=0;
$total_att_working_days=0;
$total_att_present=0; 
$total_att_absent=0;
$final_attendance_count=array();


for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
{
$att_current_date=date('Y-m-d',$m);
    
$sql_aid=mysqli_fetch_assoc(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, actual_att, modified_att, defaulter_in, defaulter_out FROM  staff_payroll_att WHERE staff_id="'.$s_id.'" AND att_date="'.$m.'" AND del=1'));
$key_id=$sql_aid['id'];
    
$attendance_actual=json_decode(($sql_aid['actual_att']), true);    
$attendance_status1=$attendance_actual[$s_id]['att'];
$attendance_time=$attendance_actual[$s_id]['time']; 
    
$attendance_status=json_decode(($sql_aid['modified_att']), true); 
$json_iatt=$sql_aid['defaulter_in'];
$json_oatt=$sql_aid['defaulter_out'];
 
  
    
$total_att_no_of_days++;
if(($joined_date=='0000-00-00' || strtotime($joined_date)<=$m) && ($releaving_date=='0000-00-00' || strtotime($releaving_date)>=$m))
{

$am_status=$ae_status=$mm_status=$me_status='';


if($attendance_status1['in']=='la' || $attendance_status1['in']=='pe' || $attendance_status1['in']=='a' || $json_iatt==1)
  $am_status=$attendance_status1['in'];


if($attendance_status1['out']=='la' || $attendance_status1['out']=='pe' || $attendance_status1['out']=='a' || $json_oatt==1)
  $ae_status=$attendance_status1['out'];
    
 
//////////////////For Attendance//////////////
if($attendance_status['in']=='a')   $total_att_absent+=0.5;
else if($attendance_status['in']=='le' && $attendance_status['attopt']['in']=='cl')
  $total_att_present+=0.5;
else if($attendance_status['in']=='le' && $attendance_status['attopt']['in']=='el')
  $total_att_present+=0.5;
else if($attendance_status['in']=='p' && $attendance_status['attopt']['in']=='od')
  $total_att_present+=0.5;
else if($attendance_status['in']!='h' && $attendance_status['in'])
  $total_att_present+=0.5;
if(strtolower($attendance_status['in'])!='h')
  $total_att_working_days+=0.5;
if($attendance_status['out']=='a') $total_att_absent+=0.5;
else if($attendance_status['out']=='le' && $attendance_status['attopt']['out']=='cl')
  $total_att_present+=0.5;
else if($attendance_status['out']=='le' && $attendance_status['attopt']['out']=='el')
  $total_att_present+=0.5;
else if($attendance_status['out']=='p' && $attendance_status['attopt']['out']=='od')
  $total_att_present+=0.5;
else if($attendance_status['out']!='h' && $attendance_status['out'])
  $total_att_present+=0.5;
if(strtolower($attendance_status['out'])!='h')
  $total_att_working_days+=0.5; 
  
 $final_attendance_count[$attendance_status['in']]+=0.5;
 $final_attendance_count[$attendance_status['out']]+=0.5;
//////////////////For Attendance END//////////////

if($am_status || $ae_status)
{
  
  if($attendance_status['in']=='le' && $attendance_status['attopt']['in']=='cl'){ 
  $final_leavelog['cl']+=0.5;  $attendance_status['in']='cl'; }  
  else if($attendance_status['in']=='le' && $attendance_status['attopt']['in']=='el'){ 
  $final_leavelog['el']+=0.5; $attendance_status['in']='od'; }   
  else if($attendance_status['in']=='p' && $attendance_status['attopt']['in']=='od'){
  $final_leavelog['od']+=0.5; $attendance_status['in']='od'; } 


  if($attendance_status['out']=='le' && $attendance_status['attopt']['out']=='cl'){
  $final_leavelog['cl']+=0.5; $attendance_status['out']='cl'; } 
  else if($attendance_status['out']=='le' && $attendance_status['attopt']['out']=='el'){
  $final_leavelog['el']+=0.5; $attendance_status['out']='od'; } 
  else if($attendance_status['out']=='p' && $attendance_status['attopt']['out']=='od'){
  $final_leavelog['od']+=0.5; $attendance_status['out']='od'; } 

  $mm_status=$attendance_status['in']; 
  $me_status=$attendance_status['out'];
  $msrc=$attendance_status['isrc'];
  $esrc=$attendance_status['osrc'];
 
  if($attendance_status['pe']>0)
  { 
  $final_attlog[$m]['pe']['apply']+=$attendance_status['pe'];
  $final_attlog[$m]['pe']['pe']+=$attendance_status['pe'];
  $final_attlog[$m]['pe']['pr']+=$attendance_status['pe'];
  }

  $am_count=$ae_count=$mm_count=$me_count=0.5;
  if($am_status=='la' || $am_status=='pe')
  $am_count=1;
  if($ae_status=='la' || $ae_status=='pe')
  $ae_count=1;

  if($mm_status=='la' || $mm_status=='pe')
  $mm_count=1;
  if($me_status=='la' || $me_status=='pe')
  $me_count=1;

 
 

  

    
  if($am_status==$ae_status && $mm_status==$me_status && $msrc==$esrc && $am_status=='a')
  { 
    $final_attlog[$m][$am_status]['np']+=$am_count+$ae_count; 
    $leave_involved_staff[$am_status]['np'][$s_id]=$s_id;
    if(($am_status!=$mm_status) || ($am_status==$mm_status && $msrc!=''))
    {
     $final_attlog[$m][$am_status]['apply']+=$am_count+$ae_count; 
     $final_attlog[$m][$am_status][$mm_status]+=$mm_count+$me_count; 
     $final_attlog[$m][$am_status][$msrc]+=$mm_count+$me_count;

     $leave_involved_staff[$am_status]['apply'][$s_id]=$s_id;
     $leave_involved_staff[$am_status][$mm_status][$s_id]=$s_id;
     $leave_involved_staff[$am_status][$msrc][$s_id]=$s_id;
    }  
    else 
     $leave_involved_staff[$am_status]['napply'][$s_id]=$s_id;  
  }
  else
  {

  if($am_status)
  { 
    $final_attlog[$m][$am_status]['np']+=$am_count;
    $leave_involved_staff[$am_status]['np'][$s_id]=$s_id;
    if(($am_status!=$mm_status) || ($am_status==$mm_status && $msrc!=''))
    {
     $final_attlog[$m][$am_status]['apply']+=$am_count;
     $final_attlog[$m][$am_status][$mm_status]+=$mm_count;
     $final_attlog[$m][$am_status][$msrc]+=$mm_count;

     $leave_involved_staff[$am_status]['apply'][$s_id]=$s_id;
     $leave_involved_staff[$am_status][$mm_status][$s_id]=$s_id;
     $leave_involved_staff[$am_status][$msrc][$s_id]=$s_id;
    } 
    else 
     $leave_involved_staff[$am_status]['napply'][$s_id]=$s_id; 
  }

  if($ae_status)
  { 
    $final_attlog[$m][$ae_status]['np']+=$ae_count;
    $leave_involved_staff[$ae_status]['np'][$s_id]=$s_id;
    if(($ae_status!=$me_status) || ($ae_status==$me_status && $esrc!=''))
    {
     $final_attlog[$m][$ae_status]['apply']+=$ae_count;
     $final_attlog[$m][$ae_status][$me_status]+=$me_count;
     $final_attlog[$m][$ae_status][$esrc]+=$me_count;

     $leave_involved_staff[$ae_status]['apply'][$s_id]=$s_id;
     $leave_involved_staff[$ae_status][$me_status][$s_id]=$s_id;
     $leave_involved_staff[$ae_status][$esrc][$s_id]=$s_id;
    }  
    else 
     $leave_involved_staff[$ae_status]['napply'][$s_id]=$s_id;
  } 
  }
  
}
 
} 
}
//print_r($final_attendance_count);
//echo $total_att_absent;
//print_R($leave_involved_staff['a']['napply']);
//////////////////For Attendance//////////////
$per_attend='0';
if($total_att_working_days>0)
$per_attend=round(($total_att_present/$total_att_working_days)*100);

$staff_task_status['pre'][$s_id]=$per_attend; 
$tot_itask+=$per_attend; 
$ov_tot_stask++;
//////////////////For Attendance END//////////////
}

$final_results[0]=sizeof($final_attlog);
if($final_results[0]>0){

///////////////Company Percentage/////////////////////
$overall_pre=0;
if($ov_tot_stask>0)
$overall_pre=round(($tot_itask/$ov_tot_stask),2);


$final_staff_list=array();
$final_dept_list=array();

$Performance_details='
<p class="pay_header1">Attendance performance analysis for the month of '.date('F Y',strtotime($payroll_month_ref)).'&nbsp;</p>

<table border="0" cellpadding="0" cellspacing="0" width="100%" >
<tr>
<td> 
<table border="0" cellpadding="4" cellspacing="0" class="table" width="90" style="width:90px; margin:5px 10px; float:left;">
  <tr bgcolor="#F4F4F4"> 
  <td align="center"  class="border_left border_right border_bottom border_top" valign="top" nowrap > 
  <h2 style="margin:0px">'.$overall_pre.'<span class="perfomTxt">%</span></h2></td>
  </tr>
  <tr bgcolor="#F4F4F4"> 
  <td align="center" class="border_left border_right border_bottom" valign="top" nowrap > 
  <p class="pd_content_1" style="color:#333">Institution<br>Performance</p> </td>
  </tr>
</table>';

$dept_count=1;

foreach($cat_name_list as $cat_id => $cat_name)
{
  $dept_pre_sum=0;
  $dept_pre_count=0;
  foreach($staff_dept[$cat_id] as $stf_id)
  {
    $staff_task_status['dept'][$cat_id][$stf_id]=$staff_task_status['pre'][$stf_id];  
    $staff_task_status['dept'][$stf_id]=$cat_id; 

    $final_staff_list['name'][$stf_id]=$staff_task_status['name'][$stf_id];  
    $dept_pre_sum+=$staff_task_status['pre'][$stf_id];
    $dept_pre_count++; 
  } 
  $dept_pre=0;
  if($dept_pre_count>0) 
  $dept_pre=round((($dept_pre_sum/$dept_pre_count)),2);
   



  $Performance_details.='
  <table border="0" cellpadding="4" cellspacing="0" class="table" width="90" style="width:90px; margin:5px 10px; float:left;" >
    <tr> 
    <td align="center"  class="border_left border_right border_bottom border_top" valign="top" nowrap > 
    <h2 style="margin:0px">'.$dept_pre.'<span class="perfomTxt">%</span></h2></td>
    </tr>
    <tr> 
    <td align="center" class="border_left border_right border_bottom" valign="top" nowrap > 
    <p class="pd_content_1">'.$cat_name.'<br>Performance</p> </td>
    </tr>
  </table>';
    $dept_count++;

    if(  $dept_count%6==0)
      $Performance_details.='</td></tr><tr><td>';





}

$Performance_details.='</td> </tr> </table>';




  ksort($final_attlog);
$final_trans_details='

<p class="pay_header1">Monthly Statement&nbsp;</p>
<table border="0" cellspacing="0" cellpadding="3">
<thead>
  <tr>
    <th width="80" rowspan="3" align="center" valign="top" class="border_top border_right border_bottom border_left"><p class="pd_content_1">Date</p></th>
    <th height="30" colspan="7" align="center" valign="top" class="border_top border_right border_bottom"><p class="pd_content_1">Leave</p></th>
    <th colspan="7" align="center" valign="top" class="border_top border_right border_bottom"><p class="pd_content_1">Permission</p></th>
    <th colspan="5" align="center" valign="top" class="border_top border_right border_bottom"><p class="pd_content_1">Late</p></th>
  </tr>
  <tr>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1">No <br />
    Punch</p></th>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1">No<br />Request</p></th>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1">Print<br />Request</p></th>
    <th height="30" colspan="4" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">Approved</p></th>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1">Nos</p></th>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1">No<br />Request</p></th>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1">Print<br />Request</p></th>
    <th colspan="4" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">Approved</p></th>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1">Nos</p></th>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1">No<br />Request</p></th>
    <th width="40" rowspan="2" align="center" valign="top" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1">Print<br />Request</p></th>
    <th colspan="2" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">Approved</p></th>
  </tr>
  <tr>
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">A</p></th>
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">L</p></th>
    <th height="20" width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">Pr</p></th>
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">Pe</p></th>
    
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">Pe</p></th> 
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">L</p></th>
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">Pr</p></th>
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">La</p></th>
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">La</p></th>
    <th width="30" align="center" valign="top" class="border_right border_bottom"><p class="pd_content_1">Pr</p></th>
  </tr>
  </thead>
  <tbody>';

  
  $fIStaff['absent']=sizeof($leave_involved_staff['absent'])+0;
  $fIStaff['permission']=sizeof($leave_involved_staff['permission'])+0;
  $fIStaff['late']=sizeof($leave_involved_staff['late'])+0;


  $fIStaff['a_nopunch']=sizeof($leave_involved_staff['a']['np'])+0; 
  $fIStaff['a_apply']=sizeof($leave_involved_staff['a']['apply'])+0; 
  $fIStaff['a_present']=sizeof($leave_involved_staff['a']['p'])+0; 
  $fIStaff['a_permission']=sizeof($leave_involved_staff['a']['pe'])+0; 
  $fIStaff['a_late']=sizeof($leave_involved_staff['a']['la'])+0; 
  $fIStaff['a_absent']=sizeof($leave_involved_staff['a']['a'])+0;
  $fIStaff['a_leave_cl']=sizeof($leave_involved_staff['a']['cl'])+0;
  $fIStaff['a_leave_od']=sizeof($leave_involved_staff['a']['od'])+0;
  $fIStaff['a_napply']=sizeof($leave_involved_staff['a']['napply'])+0;
  $fIStaff['a_pre_apply']=sizeof($leave_involved_staff['a']['lr'])+sizeof($leave_involved_staff['a']['pr'])+0;
  $fIStaff['a_post_apply']=$fIStaff['a_apply']-$fIStaff['a_pre_apply'];


  $fIStaff['p_nopunch']=sizeof($leave_involved_staff['pe']['np'])+0; 
  $fIStaff['p_apply']=sizeof($leave_involved_staff['pe']['apply'])+0; 
  $fIStaff['p_present']=sizeof($leave_involved_staff['pe']['p'])+0; 
  $fIStaff['p_permission']=sizeof($leave_involved_staff['pe']['pe'])+0; 
  $fIStaff['p_late']=sizeof($leave_involved_staff['pe']['la'])+0; 
  $fIStaff['p_absent']=sizeof($leave_involved_staff['pe']['a'])+0; 
  $fIStaff['p_leave_cl']=sizeof($leave_involved_staff['pe']['cl'])+0; 
  $fIStaff['p_leave_od']=sizeof($leave_involved_staff['pe']['od'])+0; 
  $fIStaff['p_pre_apply']=sizeof($leave_involved_staff['pe']['lr'])+sizeof($leave_involved_staff['pe']['pr'])+0;
  $fIStaff['p_napply']=sizeof($leave_involved_staff['pe']['napply'])+0;
  $fIStaff['p_post_apply']=$fIStaff['p_apply']-$fIStaff['p_pre_apply'];


  $fIStaff['l_nopunch']=sizeof($leave_involved_staff['la']['np'])+0; 
  $fIStaff['l_apply']=sizeof($leave_involved_staff['la']['apply'])+0; 
  $fIStaff['l_present']=sizeof($leave_involved_staff['la']['p'])+0;  
  $fIStaff['l_late']=sizeof($leave_involved_staff['la']['la'])+0; 
  $fIStaff['l_permission']=sizeof($leave_involved_staff['la']['pe'])+0;
  $fIStaff['l_absent']=sizeof($leave_involved_staff['la']['a'])+0;  
  $fIStaff['l_leave_cl']=sizeof($leave_involved_staff['la']['cl'])+0;  
  $fIStaff['l_leave_od']=sizeof($leave_involved_staff['la']['od'])+0;  
  $fIStaff['l_napply']=sizeof($leave_involved_staff['la']['napply'])+0; 




  $fIStaff['late_convert']['pe']=sizeof($leave_involved_staff['late_convert']['pe'])+0;
  $fIStaff['late_convert']['a']=sizeof($leave_involved_staff['late_convert']['a'])+0;
 
  $fIStaff['permission_convert']=sizeof($leave_involved_staff['permission_convert'])+0;  
  $fIStaff['lop_convert']=sizeof($leave_involved_staff['lop_convert'])+0;
  $fIStaff['lop_final']=sizeof($leave_involved_staff['lop_final'])+0;
  $fIStaff['lop_adjust']=sizeof($leave_involved_staff['lop_adjust'])+0;

  
 
 


  $tot_atrans=array();
foreach($final_attlog as $att_date => $attDet)
{
  $a_nopunch=$final_attlog[$att_date]['a']['np']+0; 
  $a_apply=$final_attlog[$att_date]['a']['apply']+0; 
  $a_present=$final_attlog[$att_date]['a']['p']+0; 
  $a_permission=$final_attlog[$att_date]['a']['pe']+0; 
  $a_late=$final_attlog[$att_date]['a']['la']+0; 
  $a_absent=$final_attlog[$att_date]['a']['a']+0;
  $a_leave=$final_attlog[$att_date]['a']['cl']+$final_attlog[$att_date]['a']['od']+0;
  $a_napply=$a_nopunch-$a_apply; 
  $a_pre_apply=$final_attlog[$att_date]['a']['lr']+$final_attlog[$att_date]['a']['pr']+0;


  $p_nopunch=$final_attlog[$att_date]['pe']['np']+0; 
  $p_apply=$final_attlog[$att_date]['pe']['apply']+0; 
  $p_present=$final_attlog[$att_date]['pe']['p']+0; 
  $p_permission=$final_attlog[$att_date]['pe']['pe']+0; 
  $p_late=$final_attlog[$att_date]['pe']['la']+0; 
  $p_absent=$final_attlog[$att_date]['pe']['a']+0; 
  $p_leave=$final_attlog[$att_date]['pe']['cl']+$final_attlog[$att_date]['pe']['od']+0; 
  $p_pre_apply=$final_attlog[$att_date]['pe']['lr']+$final_attlog[$att_date]['pe']['pr']+0;
  $p_napply=$p_nopunch-$p_apply; 


  $l_nopunch=$final_attlog[$att_date]['la']['np']+0; 
  $l_apply=$final_attlog[$att_date]['la']['apply']+0; 
  $l_present=$final_attlog[$att_date]['la']['p']+0;  
  $l_late=$final_attlog[$att_date]['la']['la']+0; 
  $l_permission=$final_attlog[$att_date]['la']['pe']+0;
  $l_absent=$final_attlog[$att_date]['la']['a']+0;  
  $l_leave=$final_attlog[$att_date]['la']['cl']+$final_attlog[$att_date]['la']['od']+0;  
  $l_napply=$l_nopunch-$l_apply; 



  $tot_atrans['a_nopunch']+=$a_nopunch;
  $tot_atrans['a_apply']+=$a_apply;
  $tot_atrans['a_napply']+=$a_napply;
  $tot_atrans['a_present']+=$a_present;
  $tot_atrans['a_permission']+=$a_permission;
  $tot_atrans['a_late']+=$a_late;
  $tot_atrans['a_absent']+=$a_absent;
  $tot_atrans['a_leave']+=$a_leave;
  $tot_atrans['a_leave_cl']+=$final_attlog[$att_date]['a']['cl'];
  $tot_atrans['a_leave_od']+=$final_attlog[$att_date]['a']['od'];
  $tot_atrans['a_pre_apply']+=$a_pre_apply;

  $tot_atrans['p_nopunch']+=$p_nopunch;
  $tot_atrans['p_apply']+=$p_apply;
  $tot_atrans['p_napply']+=$p_napply;
  $tot_atrans['p_present']+=$p_present;
  $tot_atrans['p_permission']+=$p_permission;
  $tot_atrans['p_late']+=$p_late;
  $tot_atrans['p_absent']+=$p_absent; 
  $tot_atrans['p_leave']+=$p_leave;
  $tot_atrans['p_leave_cl']+=$final_attlog[$att_date]['pe']['cl'];
  $tot_atrans['p_leave_od']+=$final_attlog[$att_date]['pe']['od'];
  $tot_atrans['p_pre_apply']+=$p_pre_apply;

  $tot_atrans['l_nopunch']+=$l_nopunch;
  $tot_atrans['l_apply']+=$l_apply;
  $tot_atrans['l_napply']+=$l_napply;
  $tot_atrans['l_present']+=$l_present;
  $tot_atrans['l_permission']+=$l_permission;
  $tot_atrans['l_late']+=$l_late;
  $tot_atrans['l_absent']+=$l_absent; 
  $tot_atrans['l_leave']+=$l_leave; 
  $tot_atrans['l_leave_cl']+=$final_attlog[$att_date]['la']['cl'];
  $tot_atrans['l_leave_od']+=$final_attlog[$att_date]['la']['od'];



 $final_trans_details.='<tr>
    <td height="30" valign="top" class="border_right border_bottom border_left" nowrap><p class="pd_content_1">'.date('d M',$att_date).'</p></td>

    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1">'.$a_nopunch.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1">'.$a_napply.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1">'.$a_apply.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$a_absent.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$a_leave.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$a_present.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$a_permission.'</p></td>

    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1">'.$p_nopunch.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1">'.$p_napply.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1">'.$p_apply.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$p_permission.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$p_leave.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$p_present.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$p_late.'</p></td>

    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1">'.$l_nopunch.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1">'.$l_napply.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1">'.$l_apply.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.$l_late.'</p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1">'.($l_present+$l_leave).'</p></td> 
  </tr>';

   

}
  
$final_trans_details.=' <tr>
    <td height="30" valign="top" class="border_right border_bottom border_left"><p class="pd_content_1"><strong>Total</strong></p></td>

    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1"><strong>'.$tot_atrans['a_nopunch'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1"><strong>'.$tot_atrans['a_napply'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1"><strong>'.$tot_atrans['a_apply'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['a_absent'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['a_leave'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['a_present'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['a_permission'].'</strong></p></td>

    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1"><strong>'.$tot_atrans['p_nopunch'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1"><strong>'.$tot_atrans['p_napply'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1"><strong>'.$tot_atrans['p_apply'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['p_permission'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['p_leave'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['p_present'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['p_late'].'</strong></p></td>

    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#cecece"><p class="pd_content_1"><strong>'.$tot_atrans['l_nopunch'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#e6e6e6"><p class="pd_content_1"><strong>'.$tot_atrans['l_napply'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3"><p class="pd_content_1"><strong>'.$tot_atrans['l_apply'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.$tot_atrans['l_late'].'</strong></p></td>
    <td valign="top" align="right" class="border_right border_bottom"><p class="pd_content_1"><strong>'.($tot_atrans['l_present']+$tot_atrans['l_leave']).'</strong></p></td> 
  </tr>

  </tbody></table>';

/////////////////////////////////////Leave LOP/////////////////////////////

 

   



$final_results[1]=' 
<p style="clear:both;page-break-before:always;">
<br><br>
<p class="pay_header1">Analysis of Self Service Machine Utilization & Approvals - '.date('F Y',strtotime($payroll_month_ref)).'&nbsp;</p>
<table  border="0" cellspacing="0" cellpadding="5">
  <tr bgcolor="#e6e6e6">
    <td rowspan="2" class="border_top border_right border_bottom border_left"><p class="pd_content_1"><strong>Types</strong></p></td>
    <td align="center" colspan="4" class="border_top border_right border_bottom"><p class="pd_content_1"><strong>Through SSM</strong></p></td>
    <td align="center" colspan="6" class="border_top border_right border_bottom"><p class="pd_content_1"><strong>Through Approval By Concerned Heads</strong></p></td>
    <td rowspan="2" valign="top" class="border_top border_right border_bottom"><p class="pd_content_1"><strong>Exceeded Late<br>Converted<br>as Permission</strong></p></td>
    <td rowspan="2" valign="top" class="border_top border_right border_bottom"><p class="pd_content_1"><strong>LOP After adjusting<br>Permission with CL<br>as per Policy</strong></p></td> 
    <td rowspan="2" valign="top" class="border_top border_right border_bottom"><p class="pd_content_1"><strong>Total<br>LOP</strong></p></td>
  </tr>
  <tr bgcolor="#e6e6e6">
    <td valign="top" class="border_right border_bottom border_left" nowrap><p class="pd_content_1"><strong>Missed<br>Punches</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap><p class="pd_content_1"><strong>Pre-Req</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap><p class="pd_content_1"><strong>Post-Req</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap><p class="pd_content_1"><strong>Not Print/<br>Submit</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap width="30"><p class="pd_content_1"><strong>CL</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap><p class="pd_content_1"><strong>Perm<br>ission</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap width="30"><p class="pd_content_1"><strong>Late</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap width="30"><p class="pd_content_1"><strong>OD</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap><p class="pd_content_1"><strong>Present</strong></p></td>
    <td valign="top" class="border_right border_bottom" nowrap><p class="pd_content_1"><strong>Limit<br>Exceeded</strong></p></td> 
  </tr>
  <tr>
    <td valign="top"  class="border_right border_bottom border_left" bgcolor="#e6e6e6"><p class="pd_content_1">Leave<br><small>(Cumulative<br>Man days)</small></p></td>
    <td valign="top"  align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.($tot_atrans['a_nopunch']+0).'</p>
    <small>('.$fIStaff['a_nopunch'].')</small> </td>
    <td valign="top"  align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.($tot_atrans['a_pre_apply']+0).'</p>
    <small>('.$fIStaff['a_pre_apply'].')</small></td>
    <td valign="top"  align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.($tot_atrans['a_apply']-$tot_atrans['a_pre_apply']+0).'</p>
    <small>('.$fIStaff['a_post_apply'].')</small> </td>
    <td valign="top"  align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.($tot_atrans['a_napply']+0).'</p>
    <small>('.$fIStaff['a_napply'].')</small></td>
    <td valign="top"  align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['a_leave_cl'].'</p>
    <small>('.$fIStaff['a_leave_cl'].')</small></td>
    <td valign="top"  align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['a_permission'].'</p>
    <small>('.$fIStaff['a_permission'].')</small></td>
    <td valign="top"  align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['a_late'].'</p>
    <small>('.$fIStaff['a_late'].')</small></td>
    <td valign="top"  align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['a_leave_od'].'</p>
    <small>('.$fIStaff['a_leave_od'].')</small></td>
    <td valign="top"  align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['a_present'].'</p>
    <small>('.$fIStaff['a_present'].')</small></td>
    <td valign="top"  align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($final_leavelog['absent']+0).'</p>
    <small>('.$fIStaff['absent'].')</small></td> 
    <td valign="top"  align="right" class="border_right border_bottom"><p class="pd_header_2">-</p></td>
    <td valign="top"  align="right" class="border_right border_bottom">
    <p class="pd_header_2">-</p></td>
    <td valign="top"  rowspan="3" align="right" class="border_right border_bottom">
    <p class="pd_header_2 border_bottom">'.($final_leavelog['lop_final']+0).'<small style="font-size:11px; font-weight:normal; display: block;">days</small></p>
    <small>
    ('.$final_leavelog['absent'].'+'.$final_leavelog['lop_adjust'].')
<br>
    ('.$fIStaff['lop_final'].')</small></td>
  </tr> 

  

  <tr>
    <td valign="top" class="border_right border_bottom border_left" bgcolor="#e6e6e6">
    <p class="pd_content_1">Permission<br><small>(Cumulative<br>Nos)</small></p></td>
    <td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.$tot_atrans['p_nopunch'].'</p>
    <small>('.$fIStaff['p_nopunch'].')</small> </td>
    <td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.$tot_atrans['p_pre_apply'].'</p>
    <small>('.$fIStaff['p_pre_apply'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.($tot_atrans['p_apply']-$tot_atrans['p_pre_apply']).'</p>
    <small>('.$fIStaff['p_post_apply'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.$tot_atrans['p_napply'].'</p>
    <small>('.$fIStaff['p_napply'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($tot_atrans['p_leave_cl']*2).'</p>
    <small>('.$fIStaff['p_leave_cl'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['p_permission'].'</p>
    <small>('.$fIStaff['p_permission'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['p_late'].'</p>
    <small>('.$fIStaff['p_late'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($tot_atrans['p_leave_od']*2).'</p>
    <small>('.$fIStaff['p_leave_od'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($tot_atrans['p_present']*2).'</p>
    <small>('.$fIStaff['p_present'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($final_leavelog['permission']).'</p>
    <small>('.$fIStaff['permission'].')</small></td>  
    <td valign="top" rowspan="2" align="right" class="border_right border_bottom">
    <p class="pd_header_2 border_bottom">'.($final_leavelog['permission_convert']['pe']).'
    <small style="font-size:11px; font-weight:normal; display: block;">Permission</small></p>
    <small>
    ('.($final_leavelog['permission_convert']['a']).' days)<br>
    Out of<br>'.($final_leavelog['permission']+$final_leavelog['late_convert']['pe']).' permission,<br>'.(($final_leavelog['permission']+$final_leavelog['late_convert']['pe'])-$final_leavelog['permission_convert']['pe']).' permission<br>converted as<br>Present
    <br>('.$fIStaff['permission_convert'].')</small></td> 

    <td valign="top" '.($final_leavelog['late_convert']['a']>0?'':'rowspan="2"').' align="right" class="border_right border_bottom">
    <p class="pd_header_2 border_bottom">'.($final_leavelog['lop_adjust']).'
    <small style="font-size:11px; font-weight:normal; display: block;">days</small></p>
     <small>Out of<br>'.($final_leavelog['permission_convert']['a']).' days,<br>'.($final_leavelog['permission_convert']['a']-$final_leavelog['lop_adjust']).' days<br>converted as<br>CL<br>('.$fIStaff['lop_adjust'].')</small>
    </td> 
  </tr> 
 
  <tr>
    <td valign="top" class="border_right border_bottom border_left" bgcolor="#e6e6e6">
    <p class="pd_content_1">Late<br><small>(Cumulative<br>Nos)</small></p></td>
    <td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.$tot_atrans['l_nopunch'].'</p>
    <small>('.$fIStaff['l_nopunch'].')</small> </td>
    <td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">0</p> <small>(0)</small></td>
    <td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.$tot_atrans['l_apply'].'</p>
    <small>('.$fIStaff['l_apply'].')</small> </td>
    <td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.$tot_atrans['l_napply'].'</p>
    <small>('.$fIStaff['l_napply'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($tot_atrans['l_leave_cl']*2).'</p>
    <small>('.$fIStaff['l_leave_cl'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['l_permission'].'</p>
    <small>('.$fIStaff['l_permission'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.$tot_atrans['l_late'].'</p>
    <small>('.$fIStaff['l_late'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($tot_atrans['l_leave_od']*2).'</p>
    <small>('.$fIStaff['l_leave_od'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($tot_atrans['l_present']*2).'</p>
    <small>('.$fIStaff['l_present'].')</small></td>
    <td valign="top" align="right" class="border_right border_bottom" bgcolor="#f3f3f3">
    <p class="pd_header_2">'.($final_leavelog['late']+0).'</p>
    <small>('.$fIStaff['late'].')</small></td>   

    '.($final_leavelog['late_convert']['a']>0?'<td valign="top" align="right" class="border_right border_bottom">
    <p class="pd_header_2">'.($final_leavelog['late_convert']['a']+0).'</p>
    <small>days ('.$fIStaff['late_convert']['a'].')</small></td>':'').'

  </tr>
</table>

 


<br>
'.$Performance_details.'
<p class="pay_header1">SSM Utilization for the month of '.date('F Y',strtotime($payroll_month_ref)).'&nbsp;</p>
 
<p class="pay_header1">Leave</p>
<table border="0" cellspacing="0" cellpadding="5" width="600">
  <tr>    
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom border_left" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Missed<br>Punches</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Not<br>Submitted</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Pre-Request<br>Print</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Post-Request<br>Print</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap rowspan="2">
    <p class="pd_content_1"><strong>LOP</strong>
    <p class="pd_header_2">'.($final_leavelog['absent']+0).'</p> 
    <small>Cumulative man days'.($fIStaff['absent']>0?'<br>('.$fIStaff['absent'].')':'').'</small>
    </p></td>
     
  </tr>
  <tr>
    <td align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.($tot_atrans['a_nopunch']+0).'</p>
    <small>Cumulative man days'.($fIStaff['a_nopunch']>0?'<br>('.$fIStaff['a_nopunch'].')':'').'</small>   </td>
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['a_napply']+0).'</p>
    <small>Cumulative man days'.($fIStaff['a_napply']>0?'<br>('.$fIStaff['a_napply'].')':'').'</small> </td> 
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['a_pre_apply']+0).'</p>
    <small>Cumulative man days'.($fIStaff['a_pre_apply']>0?'<br>('.$fIStaff['a_pre_apply'].')':'').'</small> </td> 
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['a_apply']-$tot_atrans['a_pre_apply']+0).'</p>  
    <small>Cumulative man days'.($fIStaff['a_post_apply']>0?'<br>('.$fIStaff['a_post_apply'].')':'').'</small> </td> 
   
  </tr>
</table>';

/////////////////////////////////////Permission LOP/////////////////////////////
$final_results[1].=' 
<br>
<p class="pay_header1">Permission</p>
<table border="0" cellspacing="0" cellpadding="5" width="600">
  <tr>
       
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom border_left" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>No. of<br>Permission</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Not<br>Submitted</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Pre-Request<br>Print</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Post-Request<br>Print</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap rowspan="2">
    <p class="pd_content_1"><strong>Permission</strong><p class="pd_header_2">'.($final_leavelog['permission']+0).'</p>
    <small>Cumulative'.($fIStaff['permission']>0?'<br>('.$fIStaff['permission'].')':'').'</small> </p></td>
  </tr>
  <tr>
    <td align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.($tot_atrans['p_nopunch']+0).'</p>
    <small>Cumulative'.($fIStaff['p_nopunch']>0?'<br>('.$fIStaff['p_nopunch'].')':'').'</small>  </td>
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['p_napply']+0).'</p>
    <small>'.($fIStaff['p_napply']>0?'<br>('.$fIStaff['p_napply'].')':'').'</small>   </td> 
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['p_pre_apply']+0).'</p>
    <small>'.($fIStaff['p_pre_apply']>0?'<br>('.$fIStaff['p_pre_apply'].')':'').'</small>  </td> 
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['p_apply']-$tot_atrans['p_pre_apply']+0).'</p> 
    <small>'.($fIStaff['p_post_apply']>0?'<br>('.$fIStaff['p_post_apply'].')':'').'</small> </td> 
    
  </tr>
</table>';


/////////////////////////////////////Late LOP/////////////////////////////
$final_results[1].=' 
<br>
<p class="pay_header1">Late</p>
<table border="0" cellspacing="0" cellpadding="5" width="600">
  <tr>  
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom border_left" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>No. of<br>Late</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Not<br>Submitted</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Pre-Request<br>Print</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Post-Request<br>Print</strong></p></td>
    <td width="100" align="center" valign="top" class="border_top border_right border_bottom" nowrap rowspan="2">
    <p class="pd_content_1"><strong>Late</strong>
    <p class="pd_header_2">'.($final_leavelog['late']+0).'</p>
    <small>Cumulative'.($fIStaff['late']>0?'<br>('.$fIStaff['late'].')':'').'</small> </p></td>
  </tr>
  <tr>
    <td align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.($tot_atrans['l_nopunch']+0).'</p>
    <small>Cumulative'.($fIStaff['l_nopunch']>0?'<br>('.$fIStaff['l_nopunch'].')':'').'</small>   </td>
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['l_napply']+0).'</p>
    <small>'.($fIStaff['l_napply']>0?'<br>('.$fIStaff['l_napply'].')':'').'</small>   </td> 
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">-</p>  </td> 
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['l_apply']+0).'</p>
    <small>'.($fIStaff['l_apply']>0?'<br>('.$fIStaff['l_apply'].')':'').'</small>  </td> 
    
  </tr>
</table>';

/////////////////////////////////////Leave/////////////////////////////
$final_results[1].='
</p><p style="clear:both;page-break-before:always;"> 
<br>
<table border="0" cellspacing="0" cellpadding="5" width="750">
  <tr>
    <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom border_left"  bgcolor="#cecece">
    <p class="pd_content_1"><strong>Missed<br>Punches</strong></p>
    <p class="pd_header_2">'.$tot_atrans['a_nopunch'].'</p> <small>days</small>
    </td> 
     <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom">
     <p class="pd_content_1"><strong>Not<br>Submitted</strong></p>
     <p class="pd_header_2">'.$tot_atrans['a_napply'].'</p><small>days</small>
     <p class="pd_content_1" style="font-size:11px; line-height:12px;">Treated as LOP</p>   
     </td> 
     <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom">
     <p class="pd_content_1"><strong>Pre Request<br>Print</strong></p>
     <p class="pd_header_2">'.$tot_atrans['a_pre_apply'].'</p> <small>days</small> 
     </td>

    <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom">
     <p class="pd_content_1"><strong>Post Request<br>Print</strong></p>
     <p class="pd_header_2">'.($tot_atrans['a_apply']-$tot_atrans['a_pre_apply']).'</p> <small>days</small>
     </td>
    <td colspan="4" align="center" valign="top" class="border_top border_right border_bottom" bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Approved</strong></p></td>
 
  </tr>
  <tr>
    <td width="85" align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.$tot_atrans['a_absent'].'</p> <small>days</small>
    <p class="pd_content_1">LOP</p>  </td>
    <td width="85" align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.$tot_atrans['a_leave'].'</p> <small>days</small>
    <p class="pd_content_1">CL/OD</p>  </td>
    <td width="85" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.$tot_atrans['a_present'].'</p> <small>days</small>
    <p class="pd_content_1">Present</p>  </td>
    <td width="85" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.$tot_atrans['a_permission'].'</p> 
    <p class="pd_content_1">Permission</p>  </td> 
    
  </tr>
</table>';



/////////////////////////////////////Permission/////////////////////////////
$final_results[1].=' 
<br>
<table border="0" cellspacing="0" cellpadding="5" width="750">
  <tr>
    <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom border_left" bgcolor="#cecece">
    <p class="pd_content_1"><strong>No of<br>Permissions</strong></p>
    <p class="pd_header_2">'.$tot_atrans['p_nopunch'].'</p> 
    </td>
     <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom">
     <p class="pd_content_1"><strong>Not<br>Submitted</strong></p>
     <p class="pd_header_2">'.$tot_atrans['p_napply'].'</p>
     <p class="pd_content_1" style="font-size:11px; line-height:12px;">Treated as Permission</p>   
     </td>
     <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom">
     <p class="pd_content_1"><strong>Pre Request<br>Print</strong></p>
     <p class="pd_header_2">'.$tot_atrans['p_pre_apply'].'</p>  
     </td>
    <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom">
     <p class="pd_content_1"><strong>Post Request<br>Print</strong></p>
     <p class="pd_header_2">'.($tot_atrans['p_apply']-$tot_atrans['p_pre_apply']).'</p>  
     </td>
    <td colspan="4" align="center" valign="top" class="border_top border_right border_bottom" bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Approved</strong></p></td>
 
  </tr>
  <tr>
    <td width="85" align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.$tot_atrans['p_permission'].'</p> 
    <p class="pd_content_1">Permission</p>  </td>
    <td width="85" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.$tot_atrans['p_leave'].'</p><small>days</small> 
    <p class="pd_content_1">CL/OD</p>  </td>
    <td width="85" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.$tot_atrans['p_present'].'</p> 
    <p class="pd_content_1">Present</p>  </td>
    <td width="85" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.$tot_atrans['p_late'].'</p> 
    <p class="pd_content_1">Late</p>  </td>
   
  </tr>
</table>';


/////////////////////////////////////Late/////////////////////////////
$final_results[1].=' 
<br>
<table border="0" cellspacing="0" cellpadding="5" width="500">
  <tr>
    <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom border_left" bgcolor="#cecece">
    <p class="pd_content_1"><strong>No of Late</strong></p>
    <p class="pd_header_2">'.$tot_atrans['l_nopunch'].'</p> 
    </td> 
     <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom">
     <p class="pd_content_1"><strong>Not<br>Submitted</strong></p>
     <p class="pd_header_2">'.$tot_atrans['l_napply'].'</p>
     <p class="pd_content_1" style="font-size:11px; line-height:12px;">Treated as Late</p>   
     </td>
    <td width="100" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom">
     <p class="pd_content_1"><strong>Post Request<br>Print</strong></p>
     <p class="pd_header_2">'.$tot_atrans['l_apply'].'</p>  
     </td>
    <td colspan="2" align="center" valign="top" class="border_top border_right border_bottom" bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Approved</strong></p></td>
 
  </tr>
  <tr>
    <td width="85" align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.$tot_atrans['l_late'].'</p> 
    <p class="pd_content_1">Late</p>  </td>
    <td width="85" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.$tot_atrans['l_present'].'</p> 
    <p class="pd_content_1">Present</p>  </td> 
     
  </tr>
</table>';


/////////////////////////////////////LOP Calculation/////////////////////////////
$final_results[1].='  
<br>
<table border="0" cellspacing="0" cellpadding="5" width="600">
  <tr>
    <td width="22%" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom border_left" bgcolor="#cecece">
    <p class="pd_content_1"><strong>Lop <br>Calculation</strong></p> 
    </td>   
    <td colspan="3" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>Excess</strong></p></td>
    <td colspan="3" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>No Print Slip</strong></p></td> 
  </tr>
  <tr>
    <td width="13%" align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.($final_leavelog['absent']).'</p><small>days</small>
    <p class="pd_content_1">LOP</p>
    </td>
    <td width="13%" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($final_leavelog['permission']).'</p> 
    <p class="pd_content_1">Permission</p>  </td> 
    <td width="13%" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($final_leavelog['late']).'</p> 
    <p class="pd_content_1">Late</p>
    </td>

    <td width="13%" align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.($tot_atrans['a_napply']+0).'</p><small>days</small>
    <p class="pd_content_1">LOP</p>
    </td>
    <td width="13%" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['p_napply']+0).'</p> 
    <p class="pd_content_1">Permission</p>  </td> 
    <td width="13%" align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($tot_atrans['l_napply']+0).'</p> 
    <p class="pd_content_1">Late</p>
     </td>
  </tr>
</table>';

/////////////////////////////////////Type of Leave/////////////////////////////
$final_results[1].=' 
<br>
<table border="0" cellspacing="0" cellpadding="5" width="600">
  <tr>
    <td width="40%" rowspan="2" align="center" valign="top" class="border_top border_right border_bottom border_left" bgcolor="#cecece">
    <p class="pd_content_1"><strong>Type of <br>Leave<br>
in Days
</strong></p> 
    </td>   
    <td width="20%" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>CL</strong></p></td>
    <td width="20%" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>EL</strong></p></td>
    <td width="20%" align="center" valign="top" class="border_top border_right border_bottom" nowrap bgcolor="#e6e6e6">
    <p class="pd_content_1"><strong>OD</strong></p></td>
  </tr>
  <tr>
    <td align="center" valign="top" class="border_right border_bottom border_left"> 
    <p class="pd_header_2">'.($final_leavelog['cl']+0).'</p> <small>days</small>   </td>
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($final_leavelog['el']+0).'</p>  <small>days</small> </td> 
    <td align="center" valign="top" class="border_right border_bottom"> 
    <p class="pd_header_2">'.($final_leavelog['od']+0).'</p> <small>days</small>
     </td>
  </tr>
</table>
</p><p style="clear:both;page-break-before:always;">';

$final_results[1].="<br>".$final_trans_details."</p>";
}

$final_results[2]=$total_sal_diff;
$final_results[3]=$total_sal_duct;
$final_results[4]=$total_sal_addition;

return $final_results;
}
 ?>
                                        <?PHP    echo $report ?>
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
    <textarea id="salary_style_id" style="display:none;"><?PHP  $style_txt="<link href='css/salary.css?v=".date('dmyHis')."' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
    <span id="update_script"> </span>
    <?PHP 
    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
    <script>
        $(document).ready(function() {
            $('#search_category').multipleSelect({});
            $('#payroll_month').multipleSelect({ });

            function callClear() {
                $("#f_content").html('');
                $("#f_status").html('');
                $("#f_content").css('display', 'none');
                $("#f_status").css('display', 'none');
            }
        });

    </script>
</body>

</html>
