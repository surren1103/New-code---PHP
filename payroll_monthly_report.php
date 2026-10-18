<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate('payroll_monthly_report.php');   // this page's own admin menu permission (the gate exits when denied)

if($_SERVER['REQUEST_METHOD']=='POST'){


$payroll_fmonth=$_POST['payroll_fmonth'];
$payroll_tmonth=$_POST['payroll_tmonth'];  
$search_category=$_POST['search_category'];
$report_for_ref=$_POST['report_for'];
$row_per_page=$_POST['row_per_page'];


$mstr=$payroll_fmonth.'___'.$payroll_tmonth.'___'.implode(',',$report_for_ref);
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
     <select name="payroll_fmonth" id="payroll_fmonth"  class="form-control"  >
       <option value="">-From Month-</option>
     <?PHP
     $payroll_fmonth_ref='';
     $payroll_tmonth_ref='';
     $to_month_details='';
      $sql_month="SELECT  *  FROM staff_payroll_log where del=1 AND payroll_type='Salary' ORDER BY payroll_month ASC";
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
      
      if($payroll_fmonth==$month_start_date)
      { 
        $payroll_fmonth_ref=date('Y-m-d',strtotime($month_start_date));
        echo '<option value = "'.$month_start_date.'"  selected="selected"  >'.$mlabel.'</option>'; 
      }
      else
      echo '<option value = "'.$month_start_date.'"  >'.$mlabel.'</option>';
      
      
      if($payroll_tmonth==$month_start_date)
      { 
        $payroll_tmonth_ref=date('Y-m-d',strtotime($month_start_date));
        $to_month_details.='<option value = "'.$month_start_date.'"  selected="selected"  >'.$mlabel.'</option>'; 
      }
      else
      $to_month_details.='<option value = "'.$month_start_date.'"  >'.$mlabel.'</option>';
      
      


      }
      ?>
     </select>


  </div>
    <div class="col-sm-3">
    <select name="payroll_tmonth" id="payroll_tmonth"  class="form-control" required   >
      <option value="">-To Month-</option>
      <?PHP
      echo $to_month_details;
      ?>
    </select>  
  </div>
  </div>


<div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category[]" id="search_category"  class="form-control" multiple  required >
          <?PHP
          $search_category_ref='';
          
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1   AND B.category='Category'  ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];
 

          if(in_array($class_course_id,$search_category?? [])==true){
          $search_category_ref.=" A.job_category='$class_course_id' OR";
          echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
         


          } 

          if($search_category_ref)
          {
               $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";
          }



       ?>
       </select>
        </div>
         
      </div>
      
 
      <div class="form-group ">
      <label  class="control-label col-sm-2">
          Report
      </label>
      <div class="col-sm-10">
           <?PHP 
                    $final_report_list=array(); 
                    $c1='';
                    if(in_array('net_pay', $report_for_ref ?? [])==true) 
                    { 
                          $c1=' checked ';
                          $final_report_list[]=array('net_pay','net_pay','Net Pay'); 
                    }
                    $bank_statement_str.=' <label> <input name="report_for[]" type="checkbox" value="net_pay" '.$c1.'  /> Net Pay </label>';
                       
                $c2=$c3=$c4=$c5=$c6=$c7=$c8=$c9=$c10=$c11=$c12='';
             
               if(in_array('rental', $report_for_ref ?? [])==true){
                $c2=' checked ';
                $final_report_list[]=array('rental','rental_amount','Rental');
               }
               if(in_array('mess', $report_for_ref ?? [])==true){
                $c10=' checked ';
                $final_report_list[]=array('mess','hostel_amount','Mess');
               }
               if(in_array('pf', $report_for_ref ?? [])==true){
                $c3=' checked ';
                $final_report_list[]=array('pf','pf_amount','PF');
               }
               if(in_array('esi', $report_for_ref ??[])==true){
                $c4=' checked ';
                $final_report_list[]=array('esi','esi_amount','ESI');
               }
               if(in_array('lop_amount', $report_for_ref ??[])==true) {
                $c5=' checked ';
                $final_report_list[]=array('lop_amount','lop_amount','LOP');
               }
               if(in_array('arrear_amount', $report_for_ref ??[])==true) {
                $c6=' checked ';
                $final_report_list[]=array('arrear_amount','arrear_amount','Arrear');
               }
               if(in_array('loan_amount', $report_for_ref??[])==true) {
                $c7=' checked ';
                $final_report_list[]=array('loan_amount','loan_amount','Loan');
               }
               if(in_array('tds_amount', $report_for_ref??[])==true) {
                $c8=' checked ';
                $final_report_list[]=array('tds_amount','tds_amount','TDS');
               }
               if(in_array('prof_tax', $report_for_ref ??[])==true) {
                $c11=' checked ';
                $final_report_list[]=array('prof_tax','prof_tax','Professional Tax');
               }
               if(in_array('other_deduction', $report_for_ref ?? [])==true) {
                $c9=' checked ';
                $final_report_list[]=array('other_deduction','other_deduction','Other Deduction');
               }
               if(in_array('advance_amount', $report_for_ref ?? [])==true) {
                $c12=' checked ';
                $final_report_list[]=array('advance_amount','advance_amount','Advance');
               }
               


$default_report=array('lop_amount', 'arrear_amount', 'loan_amount', 'other_deduction', 'tds_amount', 'prof_tax', 'advance_amount', 'net_pay');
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
     'advance_amount' => '18' );

echo $bank_statement_str;

 
 
 
  ?>


<label> 
  <input name="report_for[]" type="checkbox" value="rental" <?PHP echo $c2 ?>  /> Rental   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="mess" <?PHP echo $c10 ?>  /> Mess   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="pf" <?PHP echo $c3 ?>  /> PF   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="esi" <?PHP echo $c4 ?>  /> ESI   </label> 
<label> 
  <input name="report_for[]" type="checkbox" value="lop_amount" <?PHP echo $c5 ?>  /> LOP   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="arrear_amount" <?PHP echo $c6 ?>  /> Arrear   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="loan_amount" <?PHP echo $c7 ?>  /> Loan   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="tds_amount" <?PHP echo $c8 ?>  /> TDS   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="prof_tax" <?PHP echo $c11 ?>  /> Professional Tax   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="other_deduction" <?PHP echo $c9 ?>  /> Other Deduction   </label>
<label> 
  <input name="report_for[]" type="checkbox" value="advance_amount" <?PHP echo $c12 ?>  /> Advance   </label>





      </div>

    </div>
 

      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-danger">Go</button> </div>
        <?PHP

        if($_POST['Submit']=='Generate' && $payroll_fmonth_ref &&  $payroll_tmonth_ref && sizeof($report_for_ref??[])>0 )
        { ?>
        <div class="col-sm-6 text-right">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span', '1', 'salary_style_id', 0)" /></div>
          <?PHP

        }
        ?>
      </div>
<?PHP
     if($payroll_fmonth_ref &&  $payroll_tmonth_ref && sizeof($report_for_ref??[])>0 ){
         
        $att_header=array(); 
        $att_header[0]='Monthly Statement';
        $att_header[2]=date('d-m-Y',strtotime($payroll_fmonth_ref)).' to '.date('d-m-Y',strtotime($payroll_tmonth_ref));
        $print_setup=callPrintSetup(16);    
        callPrintHeader($att_header,$print_setup); 
          
?>
     <div class="form-group " >
     <div class="col-sm-12" id="att_report_span">

     <?PHP
     
     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
     $staff_id_list=explode(',',str_replace(' ','', $staff_order));
      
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

    $att_header=array(); 
echo '<table class="table table-bordered" cellpadding="5"><thead><tr><th width="200" height="25">Month</th>';
$cspan=1;
foreach($final_report_list as $rtype)
{
    echo '<th width="200">'.$rtype[2].'</th>';
    $cspan++;
}
echo '</tr></thead><tbody>';
     
$fmonth=strtotime($payroll_fmonth_ref);
$tmonth=strtotime($payroll_tmonth_ref);  
$att_current_date=date('Y-m-d',$fmonth);
$staff_month_list=array();
for($m=$fmonth;$m<=$tmonth;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
{
    $att_current_date=date('Y-m-d',$m); 
    
    $sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, A.pf_ac_no, B.designation, B.payroll_month, B.total_days, B.scheduled_days, B.working_days, B.a_present, B.a_late, B.a_permission, B.a_leave, B.a_absent, B.a_llp, B.join_releave, B.casual_leave, B.basic_pay, B.basic_margin, B.d_allowance, B.hra_allowance, B.m_allowance, B.c_allowance, B.total_amount, B.lop_amount, B.arrear_id, B.arrear_amount, B.gross_pay, B.pf_calculate, B.pf_amount, B.esi_calculate, B.esi_amount, B.advance_id, B.advance_amount, B.loan_id, B.loan_amount, B.other_deduction, B.room_id, B.rental_amount, B.m_room_id, B.hostel_amount, B.h_room_id, B.h_rental_amount, B.tds_amount, B.prof_tax, B.total_deduction, B.net_pay, B.pay_bank, B.pay_type  FROM staff_profile_tb AS A INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1  $search_category_ref  AND B.net_pay>0 AND B.payroll_month='$att_current_date'   $staff_order_str "); 
      while(($rows=mysqli_fetch_assoc($sql))!=false)
      {
          $sid=$rows['id'];
          $staff_month_list[$sid][$m]=$rows;
      }
    
}
//print_r($staff_month_list);
if(sizeof($staff_id_list ??[])>0){
$staff_id_list=array_unique($staff_id_list);
foreach($staff_id_list as $sid){  
    if(sizeof($staff_month_list[$sid] ??[])>0){
        $fmonth=strtotime($payroll_fmonth_ref);
        $tmonth=strtotime($payroll_tmonth_ref);  
        $att_current_date=date('Y-m-d',$fmonth); 
        $i=0;
        for($m=$fmonth;$m<=$tmonth;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
        {
            $att_current_date=date('Y-m-d',$m); 
            $mpay=$staff_month_list[$sid][$m]; 
            if(sizeof($mpay ??[])>0){
                if($i==0){
                   echo '<tr><td colspan="'.$cspan.'" height="25"><strong>'.$mpay['staff_id'].' - '.trim(($mpay['staff_title']?$mpay['staff_title'].'.':'').' '.$mpay['staff_name'].' '.$mpay['staff_initial']).' ('.$designation_array[$mpay['designation']].')</strong></td></tr>'; 
                }
                echo '<tr><td height="25" nowrap>'.date('F Y',$m).'</td>';
                foreach($final_report_list as $rtype){
                    $astr=$mpay[$rtype[1]];
                    echo '<td align="right">'.IND_money_format("$astr").'</td>';
                    $cspan++;
                }
                
                echo '</tr>';
                $i++;
            }
        }
    } 
}
}
/* Total Amount Monthly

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

$print_setup=callPrintSetup(18); 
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
    
include_once('staff_payroll_widget.php');
$fmonth=strtotime($payroll_fmonth_ref);
$tmonth=strtotime($payroll_tmonth_ref);  
$att_current_date=date('Y-m-d',$fmonth);
for($m=$fmonth;$m<=$tmonth;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 month'))))
{
    $att_current_date=date('Y-m-d',$m); 
    echo '<tr><td height="30">'.date('F Y',$m).'</td>';  
    foreach($final_report_list as $rtype){
        
        
        $final_input_list=array(
         'title' => $rtype[0],
         'payroll_month' => $att_current_date,
         'staff_catergory' => $search_category_ref,
         'row_per_page' => $row_per_page,
         'staff_order' => $staff_order_str,
         'payroll_setup' =>  $ptarray,
         'designation' =>  $designation_array,
         'print_setup' =>  $print_setup,
         'g_date' => $g_date_time,
         'a_user' => $g_username,
         'transfer_ref' => $rtype[1],
         'copy_type' => $ref_copy_type
        );
    
      
        switch($rtype[0])
        {
             case "bank":
                  $r_content=getBankPayment($final_input_list);
                  $tamt=$r_content[1][$rtype[1]]['amount'];
                  echo '<td align="right">'.IND_money_format("$tamt").'</td>'; 
                  break;
             case "rental":
                  $r_content=getRentalPayment($final_input_list);
                  $tamt=$r_content[1]['total']['total'];
                  echo '<td align="right">'.IND_money_format("$tamt").'</td>';
                  break;
             case "mess":
                  $r_content=getMessPayment($final_input_list);
                  $tamt=$r_content[1]['total']['total'];
                  echo '<td align="right">'.IND_money_format("$tamt").'</td>';
                  break;
             case "pf":
                  $r_content=getPFPayment($final_input_list);
                  $tamt=$r_content[1]['total'];
                  echo '<td align="right">'.IND_money_format("$tamt").'</td>';
                  break;
             case "esi":
                  $r_content=getESIPayment($final_input_list);
                  $tamt=$r_content[1]['total'];
                  echo '<td align="right">'.IND_money_format("$tamt").'</td>';
                  break;
             default:
                  if(in_array($rtype[0],$default_report)==true){
                  $r_content=getOtherPayment($final_input_list);
                  $tamt=$r_content[1];
                  echo '<td align="right">'.IND_money_format("$tamt").'</td>';
                  }
                  break;
        }   
        
    }
    echo '</tr>';
}*/
echo '</tbody></table>';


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
