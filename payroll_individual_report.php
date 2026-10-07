<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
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
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category[]" id="search_category"  class="form-control" multiple  required onchange="callClear()" >
          <?PHP
          $search_category_ref='';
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

          if(in_array($class_course_id,$search_category??[])==true){
          $search_category_ref.=" A.job_category='$class_course_id' OR";
          echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }


          }
          }

          if($search_category_ref)
          {
               $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";
          }



       ?>
       </select>
        </div>
        <label  class="control-label col-sm-2">
        Row Per Page
        </label>
        <div class="col-sm-1">
                 <input name="row_per_page" type="text" class="form-control" value="<?PHP echo $row_per_page ?>" />
         </div>
      </div>


      <div class="form-group ">
      <label  class="control-label col-sm-2">
          Report
      </label>
      <div class="col-sm-10">
           <?PHP
               $c2=$c3=$c4=$c5=$c6=$c7=$c8=$c9=$c10=$c11=$c12=$c13=$c18=$c19=$c20=$c21='';
               $bank_statement_str='';
               $bank_statement_ref='';
               if($report_for_ref=='rental')
               $c2=' checked ';
               else if($report_for_ref=='mess')
               $c10=' checked ';
               else if($report_for_ref=='pf')
               $c3=' checked ';
               else if($report_for_ref=='esi')
               $c4=' checked ';
               else if($report_for_ref=='lop_detail')
               $c13=' checked ';
               else if($report_for_ref=='lop_amount') {
               $c5=' checked ';
               }
               else if($report_for_ref=='arrear_amount') {
               $c6=' checked ';
               }
               else if($report_for_ref=='loan_amount') {
               $c7=' checked ';
               }
               else if($report_for_ref=='tds_amount') {
               $c8=' checked ';
               }
               else if($report_for_ref=='prof_tax') {
               $c11=' checked ';
               }
               else if($report_for_ref=='other_deduction') {
               $c9=' checked ';
               }
               else if($report_for_ref=='advance_amount') {
               $c12=' checked ';
               }
               else if($report_for_ref=='security_deposit') {
               $c18=' checked ';
               }
               else if($report_for_ref=='transport_deduction') {
               $c19=' checked ';
               }
               else if($report_for_ref=='sdeposit_refund') {
               $c20=' checked ';
               }
               else if($report_for_ref=='gross_pay') {
               $c21=' checked ';
               }



                    $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Bank"  AND del=1 ORDER BY category_order ASC';
                    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                    while(($row_section=mysqli_fetch_array($result_section))!=false)
                    {
                         $bank_id=$row_section['id'];
                         $bank_name=$row_section['category_name'];
                         $bank_short_name=$row_section['category_sname'];
                         $bank_name=stripslashes($bank_name);
                         $bank_short_name=stripslashes($bank_short_name);

                         $c1='';
                         if($report_for_ref=='bank_'.$bank_id || $report_for_ref=='')
                         {
                              $report_for_ref='bank';
                              $bank_statement_ref=$bank_id;
                              $c1=' checked ';
                         }
                         $bank_statement_str.=' <label> <input name="report_for" type="radio" value="bank_'.$bank_id.'" '.$c1.'  /> '.$bank_short_name.' Transfer </label>
                         ';
                    }



                         $c1='';
                         if($report_for_ref=='bank_cheque')
                         {
                              $report_for_ref='bank';
                              $bank_statement_ref='cheque';
                              $c1=' checked ';
                         }
                         $bank_statement_str.=' <label> <input name="report_for" type="radio" value="bank_cheque" '.$c1.'  /> Cheque Payment </label>
                         ';



$default_report=array('lop_amount', 'arrear_amount', 'loan_amount', 'other_deduction', 'tds_amount', 'prof_tax', 'advance_amount','security_deposit','transport_deduction','sdeposit_refund','gross_pay');
$sign_setup=array(
     'bank' => '5',
     'rental' => '6',
     'mess' => '7',
     'pf' => '8',
     'esi' => '9',
     'lop_amount' => '10',
     'lop_detail' => '19',
     'arrear_amount' => '11',
     'loan_amount' => '12',
     'other_deduction' => '14',
     'tds_amount' => '13',
     'prof_tax' => '15',
     'advance_amount' => '18',
     'transport_deduction'=>'193',
     'security_deposit'=>'192',
     'sdeposit_refund'=>'194',
       'gross_pay'=>'195',);

echo $bank_statement_str;

$sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(rental_amount), SUM(hostel_amount), SUM(pf_amount), SUM(esi_amount), SUM(lop_amount), SUM(arrear_amount),  SUM(loan_amount), SUM(tds_amount), SUM(prof_tax), SUM(other_deduction),  SUM(advance_amount),SUM(security_deposit),SUM(transport_deduction),SUM(sdeposit_refund),SUM(gross_pay) FROM staff_payroll_tb  WHERE del=1 AND  payroll_month='$payroll_month_ref' "); 
$r_arer=mysqli_fetch_array($sql_arrear);
 //SUM(h_rental_amount)
 
  ?>


<label <?PHP if($r_arer[0]==0) echo "style='display:none;';" ?> > 
  <input name="report_for" type="radio" value="rental" <?PHP echo $c2 ?>  /> Rental   </label>
<label <?PHP if($r_arer[1]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="mess" <?PHP echo $c10 ?>  /> Mess   </label>
<label <?PHP if($r_arer[2]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="pf" <?PHP echo $c3 ?>  /> PF   </label>
<label <?PHP if($r_arer[3]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="esi" <?PHP echo $c4 ?>  /> ESI   </label> 
<label <?PHP if($r_arer[4]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="lop_amount" <?PHP echo $c5 ?>  /> LOP   </label>
<label <?PHP if($r_arer[4]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="lop_detail" <?PHP echo $c13 ?>  /> LOP Detail   </label>
<label <?PHP if($r_arer[5]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="arrear_amount" <?PHP echo $c6 ?>  /> Arrear   </label>
<label <?PHP if($r_arer[6]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="loan_amount" <?PHP echo $c7 ?>  /> Loan   </label>
<label <?PHP if($r_arer[7]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="tds_amount" <?PHP echo $c8 ?>  /> TDS   </label>
<label <?PHP if($r_arer[8]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="prof_tax" <?PHP echo $c11 ?>  /> Professional Tax   </label>
<label <?PHP if($r_arer[9]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="other_deduction" <?PHP echo $c9 ?>  /> Other Deduction   </label>
<label <?PHP if($r_arer[10]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="advance_amount" <?PHP echo $c12 ?>  /> Advance   </label>

<label <?PHP if($r_arer[11]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="security_deposit" <?PHP echo $c18 ?>  /> Security Deposit   </label>
<label <?PHP if($r_arer[12]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="transport_deduction" <?PHP echo $c19 ?>  /> Transport Deduction  </label>
<label <?PHP if($r_arer[13]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="sdeposit_refund" <?PHP echo $c20 ?>  /> Security Deposit Refund    </label>
  <label <?PHP if($r_arer[14]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="gross_pay" <?PHP echo $c21 ?>  /> Gross Pay   </label>
  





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

      </div>

    </div>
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

        if($_POST['Submit']=='Generate' && $payroll_month_ref &&  $search_category_ref && $report_for_ref )
        { 
        
        if($report_for_ref=='bank')
        {
            echo '<div class="col-sm-2  text-right">
		    <input type="button" name="Submit" value="Export XLS" class="btn  btn-success" onClick="call_export()" />
            

          </div>';
        }
        else if($report_for_ref=='pf')
        {
           echo '<div class="col-sm-2  text-right">
		    <input type="button" name="Submit" value="Export XLS" class="btn  btn-success" onClick="call_export_pf()" />
            

          </div>'; 
        }
        
        else if($report_for_ref=='esi')
        {
           echo '<div class="col-sm-2  text-right">
		    <input type="button" name="Submit" value="Export XLS" class="btn  btn-success" onClick="call_export_esi()" />
            

          </div>'; 
        }
        ?>
        <div class="col-sm-4 text-right">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span', '0', 'salary_style_id', 0)" /></div>
          <?PHP

        }
        ?>
      </div>
<?PHP
     if($payroll_month_ref &&  $search_category_ref && $report_for_ref ){
?>
     <div class="form-group " >
     <div class="col-sm-12" id="att_report_span"> 
     <?PHP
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


    $att_header=array();

    $print_setup=callPrintSetup($sign_setup[$report_for_ref]);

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
    case "lop_detail":
          $r_content=getLOPPayment($final_input_list);
          break;
     default:
          if(in_array($report_for_ref,$default_report)==true)
          $r_content=getOtherPayment($final_input_list);
          break;
}
echo $r_content[0];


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
     
     function call_export()
        {
            var title ='<?PHP echo  $report_for_ref; ?>';
            var payroll_month = "<?PHP echo $payroll_month_ref; ?>";
            var print_setup = '';
            var transfer_ref = "<?PHP echo $bank_statement_ref; ?>";
    
		  //console.log(payroll_month);
            
            // // console.log(finalInput);
            var url="payroll_individual_report_excel_report.php?t=ajax&title="+encodeURIComponent(title)+"&payroll_month="+payroll_month+"&print_setup="+print_setup+"&transfer_ref="+transfer_ref+"&flag=1";

          //  window.open(url,'welcome','scrollbars=yes');
            
             window.location.href = url;    
            
        }
        
        function call_export_pf()
        {
            var title ='<?PHP echo  $report_for_ref; ?>';
            var payroll_month = "<?PHP echo $payroll_month_ref; ?>";
            var print_setup = '';
            var transfer_ref = "<?PHP echo $bank_statement_ref; ?>";
            var search_category="<?PHP echo $search_category_ref;?>";
            // console.log(search_category);
    
		  //console.log(payroll_month);
            
            // // console.log(finalInput);
            var url="payroll_individual_report_excel_report.php?t=ajax&title="+encodeURIComponent(title)+"&payroll_month="+payroll_month+"&print_setup="+print_setup+"&transfer_ref="+transfer_ref+"&search_category="+search_category+"&flag=2";

           // window.open(url,'welcome','scrollbars=yes');
              window.location.href = url;    
            
           
        }
        
        
        
        function call_export_esi()
        {
            var title ='<?PHP echo  $report_for_ref; ?>';
            var payroll_month = "<?PHP echo $payroll_month_ref; ?>";
            var print_setup = '';
            var transfer_ref = "<?PHP echo $bank_statement_ref; ?>";
            var search_category="<?PHP echo $search_category_ref;?>";
            // console.log(search_category);
    
		  //console.log(payroll_month);
            
            // // console.log(finalInput);
            var url="payroll_individual_report_excel_report.php?t=ajax&title="+encodeURIComponent(title)+"&payroll_month="+payroll_month+"&print_setup="+print_setup+"&transfer_ref="+transfer_ref+"&search_category="+search_category+"&flag=3";

           // window.open(url,'welcome','scrollbars=yes');
              window.location.href = url;    
            
           
        }
     
    </script>

  </body>
</html>
