<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
//set_time_limit(0);
 ini_set('memory_limit', '256M');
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
  $ref_copy_type=$_POST['copy_type'];
  if($ref_copy_type=='Default Copy')
  $ref_copy_type='';
  else if($ref_copy_type=='Duplicate Copy')
  $ref_copy_type='Duplicate Copy';
  else
  $ref_copy_type='Original Copy';
  include("payroll_pdf_widget.php");
  generatePayroll($payroll_month_ref, $ref_copy_type, $output_format);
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

      </div>
<br><br>
Note: Password for the Output file, First 3 charcter of month followed by 4 digit year. (e.g. jan2017, dec2016).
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
