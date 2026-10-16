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
$search_category_1=$_POST['search_category_1'];
$category_title_1=$_POST['category_title_1'];

$search_category_2=$_POST['search_category_2'];
$category_title_2=$_POST['category_title_2'];

//$mstr=$payroll_month.'___'.implode(',',$search_category_1).'___'.implode(',',$search_category_2);
$mstr=$payroll_month.'___'.implode(',',(array)($search_category_1 ?? [])).'___'.implode(',',(array)($search_category_2 ?? []));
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
      ?>
     </select>


  </div>
  </div>



        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category 1
        </label>
        <div class="col-sm-3">
          <select name="search_category_1[]" id="search_category_1"  class="form-control" multiple  required onchange="callClear()" >
          <?PHP
          $search_category_ref1='';
          $search_category_ref2='';
          $search_category_tmp='';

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

          // if(in_array($class_course_id,$search_category_1 ?? [])==true)
          if(in_array($class_course_id,$search_category_1 ?? [])==true)
          {
          $search_category_ref1.=" A.job_category='$class_course_id' OR";
          echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";

          if(in_array($class_course_id,$search_category_2 ?? [])==true){
          $search_category_ref2.=" A.job_category='$class_course_id' OR";
          $search_category_tmp.="<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          $search_category_tmp.="<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }

          }
          }
          $count=0;
          if($search_category_ref1)
          {
               $search_category_ref1=" AND (".substr($search_category_ref1,0,-2).")";
               $filter_results[$count]['str']=$search_category_ref1;
               $filter_results[$count]['title']=$category_title_1;
               $count++;
          }
          if($search_category_ref2)
          {
               $search_category_ref2=" AND (".substr($search_category_ref2,0,-2).")";
               $filter_results[$count]['str']=$search_category_ref2;
               $filter_results[$count]['title']=$category_title_2;
          }


       ?>
       </select>
        </div>
       <div class="col-sm-3">
               <input name="category_title_1" type="text" class="form-control" placeholder="Title" value="<?PHP echo $category_title_1 ?>" />
       </div>
      </div>


      <div class="form-group ">
      <label  class="control-label col-sm-2">
      Category 1
      </label>
      <div class="col-sm-3">
        <select name="search_category_2[]" id="search_category_2"  class="form-control" multiple  required onchange="callClear()" >
        <?PHP
         echo $search_category_tmp;
        ?>
     </select>
      </div>
     <div class="col-sm-3">
          <input name="category_title_2" type="text" class="form-control" placeholder="Title" value="<?PHP echo $category_title_2 ?>" />
     </div>
    </div>

      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-info">Go</button> </div>
        <?PHP
        if($_POST['Submit']=='Generate' && $payroll_month_ref && ($search_category_ref1 || $search_category_ref2))
        { ?>
        <div class="col-sm-3">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id','0')" /></div>
          <?PHP

          $g_date_time=date('d-m-Y h:i:s a',strtotime($generated_by_label['date']));
          $g_username=$generated_by_label['user'];

          $att_header=array();
          $print_setup=callPrintSetup(4);
          $att_header[0]=$print_setup['title'];
          $att_header[1]=$print_setup['sub_title'];
          $att_header[2]=date('F Y',strtotime($payroll_month_ref));
          $g_page_height=$print_setup['home_height'];
          $g_page_height1=$print_setup['inner_height'];
          $att_header['generated_by']='Generated by '.$g_username.' on '.date('d-m-Y',strtotime($generated_by_label['date'])).' at '.date('h:i a',strtotime($generated_by_label['date']));
          callPrintHeader($att_header,$print_setup);



        }
        ?>
      </div>
<?PHP
     if($payroll_month_ref && ($search_category_ref1 || $search_category_ref2)){
?>
     <div class="form-group " >
     <div class="col-sm-12" id="att_report_span">

     <?PHP
 
		 
        
		
          $table_header="
          <p class='header1'>".$print_setup['body_title']." &nbsp;</p>
          ".'
          <table class="table-bordered" cellpadding="5" cellspacing="0" width="100%">
          <thead><tr bgcolor="#e7e7e7">
          <th width="20" height="35">#</th>
          <th width="200">PARTICULARS</th>
          <th width="50" align="center">Basic</th>
          <th width="50" align="center">Scale</th>
          <th width="50" align="center">D.A</th>
          <th width="50" align="center" class="cls_spl_allowance">Spl.Al</th>
          <th width="50" align="center">HRA</th>
          <th width="50" align="center">Medical</th>
          <th width="50" align="center"><small>Conveyance</small></th>
          <th width="50" align="center" class="cls_tot_advance">Total</th>

          <th width="50" align="center" class="cls_lop_amount">LOP</th>
          <th width="50" align="center" class="cls_arrear_amount">AR</th>
          <th width="50" align="center" class="cls_gross_pay" nowrap><small>Gross Pay</small></th>
          <th width="50" align="center" class="cls_pf_amount">P.F</th>
          <th width="50" align="center" class="cls_esi_amount">ESI</th>
          <th width="50" align="center" class="cls_loan_amount">Loan</th>
          <th width="50" align="center" class="cls_other_deduction"><small>O.Deduction</small></th>
          <th width="50" align="center" class="cls_rental_amount">Rental</th>
          <th width="50" align="center" class="cls_mess_amount">Mess</th>
          <th width="50" align="center" class="cls_tds_amount">TDS</th>
          <th width="50" align="center" class="cls_ptax_amount"><small>Prof.Tax</small></th>
          <th width="50" align="center" class="cls_tot_deduction"><small>T.Deduction</small></th>
          <th width="50" align="center" class="cls_tot_advance"><small>Advance</small></th>
          <th width="50" align="center">Net Pay</th>
          </tr></thead><tbody>';

 
     
     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";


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
         $g_spl_allowance=0;   // Special Allowance paid: its own stored column (database_updates/005); same filter as the sums above
         if(cis_spl_columns_exist()['payroll'])
         {
             $r_spl=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(B.spl_allowance) FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.payroll_month='$payroll_month_ref'  $staff_order_str "));
             $g_spl_allowance=(float)($r_spl[0] ?? 0);
         }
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
         <td class="text-right cls_spl_allowance">'.IND_money_format("$g_spl_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_hra_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_m_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_c_allowance").'</td>
         <td class="text-right cls_total_amount">'.IND_money_format("$g_total_amount").'</td>


         <td class="text-right cls_lop_amount">'.IND_money_format("$lop_deduction").'</td>
         <td class="text-right cls_arrear_amount">'.IND_money_format("$salary_arrear").'</td>
         <td class="text-right cls_gross_pay" bgcolor="#F4F4F4">'.IND_money_format("$total_salary_sum1").'</td>
         <td class="text-right cls_pf_amount">'.IND_money_format("$pf_amount").'</td>
         <td class="text-right cls_esi_amount">'.IND_money_format("$esi_amount").'</td> 
         <td class="text-right cls_loan_amount">'.IND_money_format("$salary_advance").'</td>
         <td class="text-right cls_other_deduction">'.IND_money_format("$other_deduction").'</td>        
         <td class="text-right cls_rental_amount">'.IND_money_format("$rental_deduction").'</td>       
         <td class="text-right cls_mess_amount">'.IND_money_format("$hostel_deduction").'</td>
         <td class="text-right cls_tds_amount">'.IND_money_format("$tds_deduction").'</td>
         <td class="text-right cls_ptax_amount">'.IND_money_format("$ptax_deduction").'</td>
         <td class="text-right cls_tot_deduction" bgcolor="#F4F4F4">'.IND_money_format("$total_deduction_sum").'</td>
         <td class="text-right cls_tot_advance">'.IND_money_format("$total_advance_sum").'</td>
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

          $table_content_details.='<div class="printingBody" style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').'" >'.$table_header.$table_content_temp.'
           </tbody><tfoot>'.($counter>1?getFooter($total_row,'Grand Total'):'').'</tfoot></table>'.($print_setup['signature']?$print_setup['signature']:'').' </div>';

    }



     echo $table_content_details;
     
$sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(basic_pay), SUM(basic_margin), SUM(d_allowance), SUM(hra_allowance), SUM(m_allowance), SUM(c_allowance), SUM(total_amount), SUM(lop_amount), SUM(arrear_amount), SUM(gross_pay), SUM(pf_amount), SUM(esi_amount), SUM(loan_amount), SUM(other_deduction), SUM(rental_amount), SUM(tds_amount), SUM(total_deduction), SUM(net_pay), SUM(advance_amount), SUM(h_rental_amount), SUM(prof_tax) FROM staff_payroll_tb  WHERE del=1 AND  payroll_month='$payroll_month_ref' ");
$row_css=mysqli_fetch_array($sql_arrear);  
$css_Style_details='';
$td_count=0;
if($row_css[0]==0)$css_Style_details.=' .cls_basic_pay{ display:none!important;} ';
if($row_css[1]==0)$css_Style_details.=' .cls_basic_margin{ display:none!important;} ';
if($row_css[2]==0)$css_Style_details.=' .cls_d_allowance{ display:none!important;} ';
if(($total_row['spl_allowance'] ?? 0)==0)$css_Style_details.=' .cls_spl_allowance{ display:none!important;} ';   // no Special Allowance paid: layout as before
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
if($row_css[16]==0){ $css_Style_details.=' .cls_tot_advance{ display:none!important;} ';}
if($row_css[17]==0){ $css_Style_details.=' .cls_mess_amount{ display:none!important;} '; $td_count++; }
if($row_css[18]==0){ $css_Style_details.=' .cls_ptax_amount{ display:none!important;} '; $td_count++; }
if($td_count==0)
$css_Style_details.=' .cls_tot_deduction{ display:none!important;} ';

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



     $tfoot='<tr>
     <th height="35"  class="text-right" colspan="2"> '.$gtitle.'</th>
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
     <th class="text-right cls_other_deduction">'.IND_money_format("$ft_other_deduction").'</th> 
     <th class="text-right cls_rental_amount">'.IND_money_format("$ft_rental_deduction").'</th> 
     <th class="text-right cls_mess_amount">'.IND_money_format("$ft_hostel_deduction").'</th>
     <th class="text-right cls_tds_amount">'.IND_money_format("$ft_tds_deduction").'</th>
     <th class="text-right cls_ptax_amount">'.IND_money_format("$ft_ptax_deduction").'</th>
     <th class="text-right cls_tot_deduction" bgcolor="#F4F4F4">'.IND_money_format("$ft_total_deduction_sum").'</th>
     <th class="text-right cls_tot_advance">'.IND_money_format("$ft_total_advance_sum").'</th>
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
         $('#search_category_1').multipleSelect({ });
         $('#search_category_2').multipleSelect({ });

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
