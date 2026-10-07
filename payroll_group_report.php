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


$mstr=implode(',',$payroll_month).'___'.implode(',',$search_category).'___'.$report_for_ref;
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
     <select name="payroll_month[]" id="payroll_month"  class="form-control" multiple required   > 
     <?PHP
     $payroll_month_ref=array();
     $ref_label_details=array();
     $generated_by_label=array();
     $tmp_pmonth_ref='';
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
      if(in_array($month_start_date,$payroll_month??[])==true)
      { 
        $payroll_month_ref[]=strtotime($month_start_date);
        echo '<option value = "'.$month_start_date.'"  selected="selected" title="'.$payroll_month_ref.'">'.$mlabel.'</option>'; 
      }
      else
      echo '<option value = "'.$month_start_date.'"  >'.$mlabel.'</option>';
      if($tmp_pmonth_ref=='')$tmp_pmonth_ref=date('Y-m-d',strtotime($month_start_date));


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
          
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND ".cis_resign_eligible_sql($tmp_pmonth_ref)['eligible']." AND B.category='Category'  ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];

          

          if(in_array($class_course_id,$search_category??[])==true){
          $search_category_ref.=" job_category='$class_course_id' OR";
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

               $c2=$c3=$c4=$c5=$c6=$c7=$c8=$c9=$c10=$c11=$c12=$c13='';
               $bank_statement_str='';
               $bank_statement_title='';
               $bank_statement_ref='';
               if($report_for_ref=='rental')
               $c2=' checked ';
               else if($report_for_ref=='mess')
               $c10=' checked ';
               else if($report_for_ref=='pf')
               $c3=' checked ';
               else if($report_for_ref=='esi')
               $c4=' checked ';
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
               else if($report_for_ref=='gross_pay') {
               $c13=' checked ';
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
                              $bank_statement_title=$bank_name;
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
                              $bank_statement_title='Cheque';
                         }
                         $bank_statement_str.=' <label> <input name="report_for" type="radio" value="bank_cheque" '.$c1.'  /> Cheque Payment </label>
                         ';


$default_report=array('lop_amount', 'arrear_amount', 'loan_amount', 'other_deduction', 'tds_amount', 'prof_tax','gross_pay');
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
     'gross_pay'=>'195');
$pay_setup=array(
     'bank' => 'net_pay',
     'rental' => 'rental_amount',
     'mess' => 'hostel_amount',
     'pf' => 'pf_amount',
     'esi' => 'esi_amount',
     'lop_amount' => 'lop_amount',
     'arrear_amount' => 'arrear_amount',
     'loan_amount' => 'loan_amount',
     'other_deduction' => 'other_deduction',
     'tds_amount' => 'tds_amount',
     'prof_tax' => 'prof_tax',
     'advance_amount' => 'advance_amount' ,
     'gross_pay'=>'gross_pay');

 
echo $bank_statement_str;

 
  ?> 

<label> <input name="report_for" type="radio" value="rental" <?PHP echo $c2 ?>  /> Rental   </label>
<label> <input name="report_for" type="radio" value="mess" <?PHP echo $c10 ?>  /> Mess   </label>
<label> <input name="report_for" type="radio" value="pf" <?PHP echo $c3 ?>  /> PF   </label>
<label> <input name="report_for" type="radio" value="esi" <?PHP echo $c4 ?>  /> Deduction   </label>

<label> <input name="report_for" type="radio" value="lop_amount" <?PHP echo $c5 ?>  /> LOP   </label>
<label> <input name="report_for" type="radio" value="arrear_amount" <?PHP echo $c6 ?>  /> Arrear   </label>
<label> <input name="report_for" type="radio" value="loan_amount" <?PHP echo $c7 ?>  /> Loan   </label>
<label> <input name="report_for" type="radio" value="tds_amount" <?PHP echo $c8 ?>  /> TDS   </label>
<label> <input name="report_for" type="radio" value="prof_tax" <?PHP echo $c11 ?>  /> Professional Tax   </label>
 
<label> <input name="report_for" type="radio" value="other_deduction" <?PHP echo $c9 ?>  /> Other Deduction   </label>
<label> <input name="report_for" type="radio" value="advance_amount" <?PHP echo $c12 ?>  /> Advance   </label>
 <label> 
  <input name="report_for" type="radio" value="gross_pay" <?PHP echo $c13 ?>  /> Gross Pay   </label>
 
 
      </div>

    </div>
  
      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-danger">Go</button> </div>
        <?PHP

        if($_POST['Submit']=='Generate' && sizeof($payroll_month_ref)>0 &&  $search_category_ref && $report_for_ref )
        { ?>
        <div class="col-sm-6 text-right">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span', '1', 'salary_style_id')" /></div>
          <?PHP

           $att_header=array(); 
          $print_setup=callPrintSetup($sign_setup[$report_for_ref]); 
          $att_header[0]=$print_setup['title']; 
          $att_header[1]=$print_setup['sub_title'].' '.$bank_statement_title;
          $att_header[2]='';
          callPrintHeader($att_header,$print_setup);
          $final_pay_str=$pay_setup[$report_for_ref];


        }
        ?>
      </div>
<?PHP
     if(sizeof($payroll_month_ref)>0 &&  $search_category_ref && $report_for_ref && $final_pay_str ){
?>
     <div class="form-group " >
     <div class="col-sm-12" id="att_report_span">

     <?PHP

     sort($payroll_month_ref);
    $month_list_array=array(); 
    $payroll_month_from='';
    $payroll_month_to='';
    foreach($payroll_month_ref as $smonth)
    {
      $cmnth=date('Y-m-d',$smonth);
      $month_list_array[]=$cmnth;
      $header_string.='<th width="10%">'.date('F\<\b\r\>Y',$smonth).'</th>';
      if($payroll_month_from=='')
      $payroll_month_from=$cmnth;
      $payroll_month_to=$cmnth;
    }

     echo '<table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" >
        <thead><tr>
             <th width="10%">#</th>
             <th width="15%">Staff ID</th>
             <th width="30%">Name</th>
             <th width="30%">Designation</th>
            '.$header_string.'
             <th width="15%">Total</th> 
        </tr></thead><tbody>';



     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(id, $staff_order)";

  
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
     $search_str='';
     if($bank_statement_ref)$search_str=' AND pay_bank="'.$bank_statement_ref.'" ';
     
     $sql="SELECT * FROM staff_profile_tb WHERE del=1  $search_category_ref AND ".cis_resign_eligible_sql($payroll_month_from, 'staff_profile_tb', true)['eligible']." $staff_order_str ";
      
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     $counter=0;
     $final_total_amount=array(); 
     while(($rows=mysqli_fetch_array($result))!=false)
     {
        $s_id = $rows['id'];
        $staff_id=$rows['staff_id'];
        $name_title=$rows['staff_title'];
        $staff_name=$rows['staff_name'];
        $staff_initial=$rows['staff_initial'];
        $att_category=$rows['att_category']; 
        if(trim($name_title))
        $name_title.='. ';
        $staff_name=$name_title.trim($staff_name.' '.$staff_initial); 


        $s_total_tds=0;
          $tds_str='';
          $staff_desig='';
          foreach($month_list_array as $s_month)
          {
            $sql_pcal=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT '.$final_pay_str.', designation FROM  staff_payroll_tb WHERE del=1 AND staff_id="'.$s_id.'" AND payroll_month="'.$s_month.'" '.$search_str)); 
            $tds_amount=$sql_pcal[0];
            if($staff_desig=='')
            $staff_desig=$sql_pcal[1];
            $s_total_tds+=$tds_amount;
            $tds_str.='<td align="right">'.IND_money_format($tds_amount).'</td>';
            $final_total_amount[$s_month]+=$tds_amount;
            $final_total_amount['total']+=$tds_amount;
          } 
          $designation=$designation_array[$staff_desig];
          if($s_total_tds>0){
            echo '<tr>
            <td>'.(++$counter).'</td>
            <td>'.$staff_id.'</td>
            <td nowrap>'.$staff_name.'</td>
            <td>'.$designation.'</td>
            '.$tds_str.'
            <td align="right" bgcolor="#F4F4F4"><strong>'.IND_money_format($s_total_tds).'</strong></td> 
            </tr>'; 

         }
       }

       if($final_total_amount['total']>0){
        echo '<tr>
        <td> </td>
        <td> </td>
        <td> </td>
        <td><strong>Total</strong></td>
        '; 
        foreach($month_list_array as $s_month)
        {
          echo ' <td align="right"><strong>'.IND_money_format($final_total_amount[$s_month]+0).'</strong></td> ';
        }
        echo '
        <td align="right" bgcolor="#F4F4F4"><strong>'.IND_money_format($final_total_amount['total']+0).'</strong></td> 
        </tr>';
        }


     
 echo ' </tbody></table>'.$print_setup['signature'];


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
         $('#payroll_month').multipleSelect({ });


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
