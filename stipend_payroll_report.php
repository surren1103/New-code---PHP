<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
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
      $sql_month="SELECT  *  FROM stipend_payroll_log where del=1 group by payroll_month ORDER BY payroll_month DESC";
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
               $c2=$c3=$c4=$c5=$c6=$c7=$c8=$c9=$c10=$c11=$c12=$c13='';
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



$default_report=array('lop_amount', 'arrear_amount', 'loan_amount', 'other_deduction', 'tds_amount', 'prof_tax', 'advance_amount');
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
     'advance_amount' => '18' );

echo $bank_statement_str;

$sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(rental_amount), SUM(h_rental_amount), SUM(pf_amount), SUM(esi_amount), SUM(lop_amount), SUM(arrear_amount),  SUM(loan_amount), SUM(tds_amount), SUM(prof_tax), SUM(other_deduction),  SUM(advance_amount) FROM stipend_payroll_tb  WHERE del=1 AND  payroll_month='$payroll_month_ref' "); 
$r_arer=mysqli_fetch_array($sql_arrear);
 
 
  ?>



<label <?PHP if($r_arer[4]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="lop_amount" <?PHP echo $c5 ?>  /> LOP   </label>
<label <?PHP if($r_arer[4]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="lop_detail" <?PHP echo $c13 ?>  /> LOP Detail   </label>



<label <?PHP if($r_arer[9]==0) echo "style='display:none;';" ?>> 
  <input name="report_for" type="radio" value="other_deduction" <?PHP echo $c9 ?>  /> Other Deduction   </label>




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

        if($_POST['Submit']=='Generate' && $payroll_month_ref &&  $search_category && $report_for_ref )
        { ?>
        <div class="col-sm-6 text-right">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span', '0', 'salary_style_id', 0)" /></div>
          <?PHP

        }
        ?>
      </div>
<?PHP
     if($payroll_month_ref &&  $search_category && $report_for_ref ){
?>
     <div class="form-group " >
     <div class="col-sm-12" id="att_report_span"> 
     <?PHP
    
     $g_date_time=date('d-m-Y',strtotime($generated_by_label['date'])).' at '.date('h:i a',strtotime($generated_by_label['date']));
     $g_username=$generated_by_label['user'];
     //////////////////////Get Category Order////////////////
    
    $student_order_str='';
    
    foreach($search_category as $course)
      {
          
          $course_details=explode('_',$course);
          
          $course_name=$course_details[0];
          $current_year=$course_details[1];
          $course_acyear=$course_details[2];
          
        //   $search_details_input_list.='<input type="hidden" id="ac_year" value="'.$course_acyear.'" />';
          if($course_name=='ug')
          {
              $course_id_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM `basic_setup_course_tb` WHERE course_name='U.G' AND del=1"));
              $course_id=$course_id_res[0];
              
              $sql_sub='SELECT A.register_no,B.id FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.course_id="'.$course_id.'" AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'" AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'")  ORDER BY A.academic_year DESC, A.register_no ASC';
              $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
              while(($row_section=mysqli_fetch_array($result_sub))!=false)
              {
                  $sid=trim($row_section[0]);
                  $st_id=$row_section[1];
                  
                  $student_order_str.=' A.id="'.$st_id.'" OR '; 
                  
                //   $search_details_input_list.='
                //     <input type="hidden" name="s_student[]" value="'.$sid.'" />';
                    
              }
          }
          
          if($course_name=='pg')
          {
              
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
              
              
              $sql_sub='SELECT A.register_no,B.id FROM student_academic_tb AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE A.del=1 AND B.del=1 AND A.academic_year="'.$course_acyear.'"  AND A.current_year="'.$current_year.'"  '.$course_id_str.' AND (B.releaving_date="0000-00-00" OR B.releaving_date>"'.$payroll_month_ref.'") ORDER BY A.academic_year DESC, A.register_no ASC';
            //   echo $sql_sub;
              $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub); 
              while(($row_section=mysqli_fetch_array($result_sub))!=false)
              {
                  $sid=trim($row_section[0]);
                  $st_id=$row_section[1];
                  
                  $student_order_str.=' A.id="'.$st_id.'" OR '; 
                //   $search_details_input_list.='
                //     <input type="hidden" name="s_student[]" value="'.$sid.'" />';
              }
              
          }
          
          
      }
     
     
     if($student_order_str)
     {
         $student_order_str=' AND ('.substr($student_order_str,0,-3).')';
     }
     

    $att_header=array();

    $print_setup=callPrintSetup($sign_setup[$report_for_ref]);

    $final_input_list=array(
         'title' => $report_for_ref,
         'payroll_month' => $payroll_month_ref,
         'row_per_page' => $row_per_page,
         'staff_order' => $student_order_str,
         'print_setup' =>  $print_setup,
         'g_date' => $g_date_time,
         'a_user' => $g_username,
         'transfer_ref' => $bank_statement_ref,
         'copy_type' => $ref_copy_type
    );

// include_once('staff_payroll_widget.php');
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



function getBankPayment($s_input)
{
    $report_for_ref=$s_input['title'];
    $payroll_month_ref=$s_input['payroll_month'];
    // $search_category_ref=$s_input['staff_catergory'];
    $row_per_page=$s_input['row_per_page'];
    $student_order_str=$s_input['staff_order'];

    // $ptarray=$s_input['payroll_setup'];
    // $designation_array=$s_input['designation'];
    $print_setup=$s_input['print_setup'];
    $signature_table=$print_setup['signature'];
    $g_date_time=$s_input['g_date'];
    $g_username=$s_input['a_user'];
    $transfer_ref=$s_input['transfer_ref'];
    $ref_copy_type=$s_input['copy_type'];
if($ref_copy_type)$ref_copy_type=' ('.$ref_copy_type.')';
    $total_row=array();
    $sub_total_row=array();
    $table_content_details='';
    $table_content_temp='';
    $final_total_details=array();






     $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Bank" '.($transfer_ref?'AND id="'.$transfer_ref.'"':'').' AND del=1 ORDER BY category_order ASC';
    // echo $sql_section;
     $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
     $bank_name_list=array();
     $ref_title='';
     while(($row_section=mysqli_fetch_array($result_section))!=false)
     {
          $bank_id=$row_section['id'];
          $bank_name=$row_section['category_name'];
          $bank_short_name=$row_section['category_sname'];
          $bank_name=stripslashes($bank_name);
          $bank_short_name=stripslashes($bank_short_name);

          $bank_name_list[$bank_id]=$bank_name;
          $final_total_details[$bank_id]['name']=$bank_short_name;

          $ref_title='Bank: '.$bank_name;
     }
     if($transfer_ref=='cheque' || $transfer_ref=='')
     {
          $bank_name_list['cheque']='Cheque';
          $final_total_details['cheque']['name']='';
          $ref_title='Mode of Payment: Cheque';
     }

     $header_text[0]=$print_setup['title'];
     $header_text[1]=$ref_title;
     $header_text[2]=date('F Y',strtotime($payroll_month_ref)).' '.$ref_copy_type;
     $header_text['generated_by']='Generated by '.$g_username.' on '.$g_date_time;
     $g_page_height=$print_setup['home_height'];
     $g_page_height1=$print_setup['inner_height'];
     $header_text1=array();
     if($print_setup['no_header']!=1)
     $header_text1=callPrintHeader($header_text,$print_setup,'large','pass');


   foreach($bank_name_list as $bank_id => $bank_name)
   {


     $table_header=($print_setup['body_title']?"<p class='header1'>".$print_setup['body_title']." &nbsp;</p>":"").'
     <table class="table-bordered" cellpadding="3" cellspacing="0" >
     <thead><tr bgcolor="#e7e7e7">
     <th width="50" height="35" valign="top" align="center">#</th>
     <th width="60" valign="top" align="center">Register No</th>
     <th width="100" valign="top" align="center">Amount<br>(Rs)</th>
     <th width="250" valign="top" align="center">Student Name</th>
     <th width="150" valign="top" align="center">A/C No.</th>
     <th width="150" valign="top" align="center">Mail Id</th>
     <th width="150" valign="top" align="center">IFSC Code</th>
     <th width="150" valign="top" align="center">Mobile No.</th>
     </tr></thead><tbody>';
$total_search_str='';
if($bank_id=='cheque')
{
     $total_search_str=" AND B.pay_type='Cheque' ";
     $filter_results=array('cheque' => " AND B.pay_type='Cheque'");
}
else
{
     $total_search_str=" AND B.pay_type!='Cheque' AND B.pay_bank='$bank_id' ";
     $filter_results=array('transfer' => " AND B.pay_type!='Cheque' AND B.pay_bank='$bank_id' ");
}

$counter=0;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.register_no, A.student_title, A.student_name, A.student_initial,   B.net_pay, B.pay_bank FROM student_profile_tb AS A INNER JOIN stipend_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1   $total_search_str  AND B.payroll_month='$payroll_month_ref' AND B.net_pay>0 $student_order_str GROUP BY B.staff_id ");

$total_counter=mysqli_num_rows($result);
$row_per_page=totalRowsPerPage($total_counter,$row_per_page);
$total_page_counter=ceil($total_counter/$row_per_page);
$f_page_counter=1;
$counter=0;

foreach($filter_results as $ft_type => $fstr)
{

$sql="SELECT DISTINCT(A.id), A.register_no, A.student_title, A.student_name, A.student_initial,  B.net_pay, B.pay_type, B.pay_bank,A.mobile_no,A.b_ifsc,A.personal_email FROM student_profile_tb AS A INNER JOIN stipend_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1   $fstr  AND B.payroll_month='$payroll_month_ref' AND B.net_pay>0  $student_order_str ";
 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$trow=mysqli_num_rows($result);
$t_row_count=0;
while(($rows=mysqli_fetch_array($result))!=false)
{
    $g_s_id = $rows[0];
    $g_staff_id=$rows[1];
    $g_staff_title=$rows[2];
    $g_staff_name=$rows[3];
    $g_staff_initial=$rows[4];
    $g_net_pay=$rows[5];
    $g_pay_type=$rows[6];
    $g_pay_bank=$rows[7];
    $g_mobile_no=$rows[8];
    $g_ifsc_code=$rows[9];
    $g_mail_id=$rows[10];
    

    if(trim($g_staff_title))
    $g_staff_title.='. ';
    $staff_name=$g_staff_title.trim($g_staff_name.' '.$g_staff_initial);

    $table_content_temp.='<tr>
    <td height="25">'.(++$counter).'</td>
    <td nowrap>'.$g_staff_id.'</td>
    <td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_pay").'</td>
    <td nowrap>'.$staff_name.'</td>
    <td nowrap>'.$g_pay_type.'</td>
    <td nowrap>'.$g_mail_id.'</td>
    <td nowrap>'.$g_ifsc_code.'</td>
    <td nowrap>'.$g_mobile_no.'</td>
    </tr>';

    $total_row['net_pay']+=$g_net_pay;
    $sub_total_row['net_pay']+=$g_net_pay;
    $t_row_count++;
    if($counter%$row_per_page==0)
    {
     $page_break_str='';
     if($table_content_details)
     $page_break_str='page-break-before:always; clear:both; ';

     $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
      </tbody><tfoot>';
      $g_page_height=$g_page_height1;

      if($t_row_count==$trow && $sub_total_row['net_pay']>0)
      {
           $ft_net_pay=$sub_total_row['net_pay'];
          /* $table_content_details.='<tr>
           <th height="30"  class="text-right" colspan="4" > Sub Total</th>
           <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_net_pay").'</th>
           </tr>';*/
           $final_total_details[$bank_id][$ft_type]=$ft_net_pay;
           $sub_total_row=array();
      }
      if($total_counter==$counter){
           $ft_net_pay=$total_row['net_pay'];
           $table_content_details.='<tr>
           <th height="30"  class="text-right" colspan="4" > Grand Total</th>
           <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_net_pay").'</th>
           </tr>';
           $final_total_details[$bank_id]['amount']=$ft_net_pay;
           $total_row=array();
      }
      $table_content_details.='</tfoot></table>

      ';
      if($print_setup['page_no']=='php')
      $table_content_details.='
      <table border="0" cellpadding="3" cellspacing="0" width="100%">
      <tr>
      <td width="50%"><small></small></td>
      <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
      </tr></table>';
      $table_content_details.='</div>';

     $table_content_temp='';
     $f_page_counter++;
    }
    else if($t_row_count==$trow && $sub_total_row['net_pay']>0) {
              $ft_net_pay=$sub_total_row['net_pay'];
            /*   $table_content_temp.='<tr>
              <td height="30"  class="text-right" colspan="4" ><strong> Sub Total</strong></td>
              <td class="text-right" bgcolor="#F4F4F4"><strong>'.IND_money_format("$ft_net_pay").'</strong></td>
              </tr>'; */
              $final_total_details[$bank_id][$ft_type]=$ft_net_pay;
              $sub_total_row=array();
    }
}

if($table_content_temp && $sub_total_row['net_pay']>0)
{
     $ft_net_pay=$sub_total_row['net_pay'];
      /*$table_content_temp.='<tr>
     <td height="30"  class="text-right" colspan="4" ><strong> Sub Total</strong></td>
     <td class="text-right" bgcolor="#F4F4F4"><strong>'.IND_money_format("$ft_net_pay").'</strong></td>
     </tr>';*/
     $final_total_details[$bank_id][$ft_type]=$ft_net_pay;
     $sub_total_row=array();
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


          $ft_net_pay=$total_row['net_pay'];
          $table_content_details.='<tr>
          <th height="30"  class="text-right" colspan="2" > Grand Total</th>
          <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_net_pay").'</th>
          </tr>';
          $final_total_details[$bank_id]['amount']=$ft_net_pay;
     $table_content_details.='</tfoot></table>

     ';
     if($print_setup['page_no']=='php')
     $table_content_details.='
     <table border="0" cellpadding="3" cellspacing="0" width="100%">
     <tr>
     <td width="50%"> </td>
     <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
     </tr></table>';
     $table_content_details.='</div>';
     $table_content_temp='';
     $total_row=array();
}

$table_content_details=substr(trim($table_content_details),0,-6).$signature_table.'</div>';

}

$f_result[0]=$header_text1[0].$table_content_details.$header_text1[1];
$f_result[1]=$final_total_details;
return $f_result;
}









/////////////////// LOP Details/////////////////////
function getLOPPayment($s_input)
{
    $report_for_ref=$s_input['title'];
    $payroll_month_ref=$s_input['payroll_month'];
    // $search_category_ref=$s_input['staff_catergory'];
    $row_per_page=$s_input['row_per_page'];
    $student_order_str=$s_input['staff_order'];

    // $ptarray=$s_input['payroll_setup'];
    // $designation_array=$s_input['designation'];
    $print_setup=$s_input['print_setup'];
    $signature_table=$print_setup['signature'];
    $g_date_time=$s_input['g_date'];
    $g_username=$s_input['a_user'];

    $total_row=array();
    $sub_total_row=array();
    $table_content_details='';
    $table_content_temp='';
    $final_total_details=array();
    $final_total_count=1;




   $header_text[0]=$print_setup['title'];
    $header_text[1]=$print_setup['sub_title'];
    $header_text[2]=date('F Y',strtotime($payroll_month_ref)).' '.$ref_copy_type;
    $header_text['generated_by']='Generated by '.$g_username.' on '.$g_date_time;
    $g_page_height=$print_setup['home_height'];
    $g_page_height1=$print_setup['inner_height'];
    $header_text1=array();
    $rheight="35";
    if($print_setup['no_header']!=1)
    {
    $header_text1=callPrintHeader($header_text,$print_setup,'large','pass');
    $rheight="25";
    }



         $table_header=($print_setup['body_title']?"
         <p class='header1'>".$print_setup['body_title']." &nbsp;</p>
         ":"").'
         <table class="table-bordered" cellpadding="3" cellspacing="0" >
         <thead><tr bgcolor="#e7e7e7">
         <th width="50" height="35" valign="top" align="center" colspan="3">#</th>
         <th width="50" valign="top" align="center" colspan="2">Salary as per Paysheet</th>
        <th width="50" valign="top" align="center" colspan="4" class="cls_total_amount">LOP Deduction</th>
        <th width="50" valign="top" align="center" colspan="2" >Net Paid (After LOP)</th>
                 
         </tr>
         <tr bgcolor="#e7e7e7">
         <th width="50" height="35" valign="top" align="center">#</th>
         <th width="60" valign="top" align="center">Register No</th>
         <th width="250" valign="top" align="center">Student Name</th>
         
        <th width="50" valign="top" align="center">Stipend</th>
        
        <th width="50" valign="top" align="center" class="cls_total_amount">Total</th> 
        <th width="50" valign="top" align="center" class="cls_total_amount">No of Days in Month</th>
        <th width="50" valign="top" align="center" class="cls_total_amount">LOP Days</th>
        <th width="50" valign="top" align="center">Stipend</th>
        
        <th width="50" valign="top" align="center" class="cls_total_amount">Total</th>
        <th width="50" valign="top" align="center">Stipend</th>
        
        <th width="50" valign="top" align="center" class="cls_total_amount">Total</th> 
         
         
         </tr></thead><tbody>';
//AND B.pf_amount>0

     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";


     $sql="SELECT DISTINCT(A.id), A.register_no, A.student_title, A.student_name, A.student_initial, A.admission_date, A.releaving_date, B.basic_pay, B.total_amount, B.lop_amount,  B.gross_pay, B.other_deduction, B.total_deduction, B.net_pay,B.a_present, B.total_days, B.a_llp FROM student_profile_tb AS A INNER JOIN stipend_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1    AND B.payroll_month='$payroll_month_ref'  $student_order_str GROUP BY B.staff_id ";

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
         $joined_date=$rows[5];
         $releaving_date=$rows[6];
         $g_basic_pay=$rows[7];
         $g_total_amount=$rows[8];
         $lop_deduction=$rows[9];
         $total_salary_sum1=$rows[10]; //gross pay
         $other_deduction=$rows[11];
         $total_deduction_sum=$rows[12];
         $net_pay=$rows[13];
         $a_present=$rows[14];
         $total_days=$rows[15];
         $a_llp=$rows[16];
         
         

         if(trim($name_title))
         $name_title.='. ';
         $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
         

         $bgcolor='';
         $bgcolor1='bgcolor="#F4F4F4"';
 if($net_pay<=0){
     $bgcolor=' bgcolor="#F97A70" ';
     $bgcolor1='';
     $fee_diffstaff[]=$staff_id.' - '.$staff_name;
 }
       ///////////////////LOP Deduction Details/////////////////////
    if($total_days>0)
         $basic_per_day=($g_basic_pay/$total_days);
         
         if($a_llp<=$f_total_days){
         $lop_basic=0;
         $lop_basic_margin=0;
         $lop_da=0;
         $lop_hra=0;
         $lop_medi=0;
         $lop_conve=0;
         }
         else {
         $lop_basic=round(($a_llp*$basic_per_day),0);
         $lop_basic_margin=round(($a_llp*$basicm_per_day),0);
         $lop_da=round(($a_llp*$dallow_per_day),0);
         $lop_hra=round(($a_llp*$hra_per_day),0);
         $lop_medi=round(($a_llp*$medical_per_day),0);
         $lop_conve=round(($a_llp*$callow_per_day),0); }
        
        $total_lop_ded=$lop_basic;
        
       ///////////////////LOP Deduction Details/////////////////////
   
   
    if($total_days>0)
    /*        $salary_days=$total_days-$a_llp;
         $net_basic_per_day=($g_basic_pay/$total_days);
         $net_basicm_per_day=($g_basic_margin/$total_days);
         $net_dallow_per_day=($g_d_allowance/$total_days);
         $net_hra_per_day=($g_hra_allowance/$total_days);
         $net_medical_per_day=($g_m_allowance/$total_days);
         $net_callow_per_day=($g_c_allowance/$total_days);
         if($salary_days<=$f_total_days){*/
         $net_basic=$g_basic_pay-$lop_basic;
         
      /*   }
         else {
         $net_basic=round(($salary_days*$net_basic_per_day),0);
         $net_basic_margin=round(($salary_days*$net_basicm_per_day),0);
         $net_da=round(($salary_days*$net_dallow_per_day),0);
         $net_hra=round(($salary_days*$net_hra_per_day),0);
         $net_medi=round(($salary_days*$net_medical_per_day),0);
         $net_conve=round(($salary_days*$net_callow_per_day),0); }*/
        
        $total_net_ded=$net_basic;
               
        
         
        $table_content_temp.='<tr>
        <td height="'.$rheight.'">'.(++$counter).'</td>
        <td nowrap>'.$staff_id.'</td>
        <td nowrap>'.$staff_name.'</td>
        <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
        
        <td class="text-right" bgcolor="#e7e7e7">'.IND_money_format("$g_total_amount").'</td>
        <td class="text-right">'.IND_money_format("$total_days").'</td>
        <td class="text-right">'.IND_money_format("$a_llp").'</td>
        
        <td class="text-right">'.IND_money_format("$net_basic").'</td>
        
        <td class="text-right" bgcolor="#e7e7e7">'.IND_money_format("$total_net_ded").'</td>
        <td class="text-right">'.IND_money_format("$net_basic").'</td>
        
        <td class="text-right" bgcolor="#e7e7e7">'.IND_money_format("$total_net_ded").'</td>
        
        
        
        </tr>';

        $total_row['row_basic']+=$g_basic_pay;
        $total_row['row_total']+=$g_total_amount;
        $total_row['row_lop_basic']+=$lop_basic;
        $total_row['row_lop_da']+=$lop_da;
        $total_row['row_lop_total']+=$total_lop_ded;
        $total_row['row_net_basic']+=$net_basic;
        $total_row['row_net_total']+=$total_net_ded;
        
        


        if($counter%$row_per_page==0)
        {
        $page_break_str='';
        if($table_content_details)
        $page_break_str='page-break-before:always; clear:both; ';

        $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
        </tbody><tfoot>';
        $g_page_height=$g_page_height1;

          if($total_counter==$counter){
        $g_g_basic_pay=$total_row['row_basic'];
        
        $g_g_total_amount=$total_row['row_total'];
        $g_lop_basic=$total_row['row_lop_basic'];
        
        $g_total_lop_ded=$total_row['row_lop_total'];
        $g_net_basic=$total_row['row_net_basic'];
        
        $g_total_net_ded=$total_row['row_net_total'];              
              
               $table_content_details.='<tr>
               <th height="30"  class="text-right" colspan="6" bgcolor="#F4F4F4"> Grand Total</th>
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_g_basic_pay").'</th>
              
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_g_total_amount").'</th>
                <th class="text-right" bgcolor="#F4F4F4">-</th>
                <th class="text-right" bgcolor="#F4F4F4">-</th>
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_basic").'</th>
               
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_total_net_ded").'</th>
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_basic").'</th>
               
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_total_net_ded").'</th>
               </tr>';
          }
          $table_content_details.='</tfoot></table>

          ';
          if($print_setup['page_no']=='php')
          $table_content_details.='
          <table border="0" cellpadding="3" cellspacing="0" width="100%">
          <tr>
          <td width="50%"></td>
          <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
          </tr></table>';
          $table_content_details.='</div>';

         $table_content_temp='';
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

        $g_g_basic_pay=$total_row['row_basic'];
        $g_g_basic_margin=$total_row['row_basic_margin'];
        $g_g_d_allowance=$total_row['row_da'];
        $g_g_hra_allowance=$total_row['row_hra'];
        $g_g_m_allowance=$total_row['row_medical'];
        $g_g_c_allowance=$total_row['row_conve'];
        $g_g_total_amount=$total_row['row_total'];
        $g_lop_basic=$total_row['row_lop_basic'];
        $g_lop_basic_margin=$total_row['row_lop_basmargin'];
        $g_lop_da=$total_row['row_lop_da'];
        $g_lop_hra=$total_row['row_lop_hra'];
        $g_lop_medi=$total_row['row_lop_medi'];
        $g_lop_conve=$total_row['row_lop_conve'];
        $g_total_lop_ded=$total_row['row_lop_total'];
        $g_net_basic=$total_row['row_net_basic'];
        $g_net_basic_margin=$total_row['row_net_basmargin'];
        $g_net_da=$total_row['row_net_da'];
        $g_net_hra=$total_row['row_net_hra'];
        $g_net_medi=$total_row['row_net_medi'];
        $g_net_conve=$total_row['row_net_conve'];
        $g_total_net_ded=$total_row['row_net_total']; 
         $table_content_details.='<tr>
         <th height="30"  class="text-right" colspan="3" > Grand Total</th>
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_g_basic_pay").'</th>
               
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_g_total_amount").'</th>
                <th class="text-right" bgcolor="#F4F4F4">-</th>
                <th class="text-right" bgcolor="#F4F4F4">-</th>
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_basic").'</th>
               
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_total_net_ded").'</th>
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_net_basic").'</th>
               
               <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$g_total_net_ded").'</th>
         </tr>';


         $table_content_details.='</tfoot></table>

         ';
         if($print_setup['page_no']=='php')
         $table_content_details.='
         <table border="0" cellpadding="3" cellspacing="0" width="100%">
         <tr>
         <td width="50%"></td>
         <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
         </tr></table>';
         $table_content_details.='</div>';

         $table_content_temp='';
    }


    if($print_setup['page_no']=='php')
    $table_content_details.='
    <table border="0" cellpadding="3" cellspacing="0" width="100%">
    <tr>
    <td width="50%"></td>
    <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$total_page_counter.' of '.$total_page_counter:'Page '.$total_page_counter).'</small></td>
    </tr></table>';
    $table_content_details.='</div>';


    $table_content_details=substr(trim($table_content_details),0,-6).$signature_table.'</div>';

    $f_result[0]=$header_text1[0].$table_content_details.$header_text1[1];
    $f_result[1]['employee']=$ft_net_pf;
    $f_result[1]['employer']=$employer_contribute;
    $f_result[1]['total']=$total_contribute;
    return $f_result;


}



/////////////////// Default Other Details/////////////////////
function getOtherPayment($s_input)
{
    $report_for_ref=$s_input['title'];
    $payroll_month_ref=$s_input['payroll_month'];
    // $search_category_ref=$s_input['staff_catergory'];
    $row_per_page=$s_input['row_per_page'];
    $student_order_str=$s_input['staff_order'];


    // $ptarray=$s_input['payroll_setup'];
    // $designation_array=$s_input['designation'];
    $print_setup=$s_input['print_setup'];
    $signature_table=$print_setup['signature'];
    $g_date_time=$s_input['g_date'];
    $g_username=$s_input['a_user'];

    $total_row=array();
    $sub_total_row=array();
    $table_content_details='';
    $table_content_temp='';

              $header_text[0]=$print_setup['title'];
             $header_text[1]=$print_setup['sub_title'];
             $header_text[2]=date('F Y',strtotime($payroll_month_ref)).' '.$ref_copy_type;
             $header_text['generated_by']='Generated by '.$g_username.' on '.$g_date_time;
             $g_page_height=$print_setup['home_height'];
             $g_page_height1=$print_setup['inner_height'];
             $header_text1=array();
             if($print_setup['no_header']!=1)
              $header_text1=callPrintHeader($header_text,$print_setup,'large','pass');


              $header_extend='
              <th width="80"  valign="top" align="center">Amount<br>(Rs)</th>';
              $footer_extend='';
              $t_colspan=3;

              if($report_for_ref=='lop_amount' || $report_for_ref=='other_deduction')
              {
                   $header_extend='
                   <th width="80" valign="top" align="center">Amount<br>(Rs)</th>
                   ';
                   $footer_extend='<th>  </th>';
              }
              
              
              


              $table_header=($print_setup['body_title']?"<p class='header1'>".$print_setup['body_title']." &nbsp;</p>":"").'
              <table class="table-bordered" cellpadding="3" cellspacing="0" >
              <thead><tr bgcolor="#e7e7e7">
              <th width="50" height="35" valign="top" align="center">#</th>
              <th width="150" valign="top" align="center">Register No</th>
              <th width="250" valign="top" align="center">Student Name</th>
              '.$header_extend.'
              
              </tr></thead><tbody>';



          $sql="SELECT DISTINCT(A.id), A.register_no, A.student_title, A.student_name, A.student_initial, B.designation, B.net_pay, B.$report_for_ref, B.a_llp, B.join_releave FROM student_profile_tb AS A INNER JOIN stipend_payroll_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND B.del=1     AND B.payroll_month='$payroll_month_ref' AND B.$report_for_ref>0 AND B.net_pay>0  $student_order_str ";
            // echo $sql;
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
          $total_counter=mysqli_num_rows($result);
          $row_per_page=totalRowsPerPage($total_counter,$row_per_page);
          $total_page_counter=ceil($total_counter/$row_per_page);
          $f_page_counter=1;
          $counter=0;
          if($total_counter>0)
          {
          while(($rows=mysqli_fetch_array($result))!=false)
          {
             $g_s_id = $rows[0];
             $g_staff_id=$rows[1];
             $g_staff_title=$rows[2];
             $g_staff_name=$rows[3];
             $g_staff_initial=$rows[4];
             $g_designation=$rows[5];
             $g_net_pay=$rows[6];
             $g_amount=$rows[7];
             $g_lop_days=$rows[8];
             $g_late_join=$rows[9];
             

             if(trim($g_staff_title))
             $g_staff_title.='. ';
             $staff_name=$g_staff_title.trim($g_staff_name.' '.$g_staff_initial);
             $designation=$designation_array[$g_designation];
             $reason_details='';
             $pre_reason_details='';
             if($report_for_ref=='lop_amount')
             {
                 if($g_late_join>0)
                   $reason_details.="Late Join: <strong>".$g_late_join."</strong> day".($g_late_join>1?'s':'').', ';
                 if($g_lop_days>0)
                   $reason_details.="LOP: <strong>".$g_lop_days."</strong> day".($g_lop_days>1?'s':'').', ';

                // $reason_details='<td valign="top">'.substr($reason_details,0,-2).'</td>';
             }
             else if($report_for_ref=='other_deduction') {
                  $sql_deduct=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select d_reason from stipend_deductions where del=1 AND staff_id='$g_s_id' AND  salary_month = '$payroll_month_ref'  ");
                 while(($row_deduct=mysqli_fetch_array($sql_deduct))!=false)
                 {
                      $reason_details.=stripslashes($row_deduct['d_reason']).', ';
                 }
                // $reason_details='<td valign="top">'.substr($reason_details,0,-2).'</td>';
             }
             




             $table_content_temp.='<tr>
             <td height="25" valign="top">'.(++$counter).'</td>
             <td nowrap valign="top">'.$g_staff_id.'</td>
             <td nowrap valign="top">'.$staff_name.'</td>
             '.$pre_reason_details.'
             <td class="text-right" valign="top" bgcolor="#f4f4f4">'.IND_money_format("$g_amount").'</td>
             
             </tr>';

             $total_row['net_pay']+=$g_amount;


             if($counter%$row_per_page==0)
             {
                  $page_break_str='';
                  if($table_content_details)
                  $page_break_str='page-break-before:always; clear:both; ';

                  $table_content_details.='<div class="printingBody"  style="'.($g_page_height>0?'height:'.$g_page_height.'px; ':'').$page_break_str.'" >'.$table_header.$table_content_temp.'
                  </tbody><tfoot>';
                  $g_page_height=$g_page_height1;

               if($total_counter==$counter){
                   $ft_net_pay=$total_row['net_pay'];
                    $table_content_details.='<tr>
                    <th height="30"  class="text-right" colspan="'.$t_colspan.'" > Grand Total</th>
                    <th class="text-right" bgcolor="#f4f4f4">'.IND_money_format("$ft_net_pay").'</th>
                    '.$footer_extend.'
                    </tr>';
               }
               $table_content_details.='</tfoot></table>

               ';
               if($print_setup['page_no']=='php')
               $table_content_details.='
               <table border="0" cellpadding="3" cellspacing="0" width="100%">
               <tr>
               <td width="50%"></td>
               <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
               </tr></table>';
               $table_content_details.='</div>';

              $table_content_temp='';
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

             $ft_net_pay=$total_row['net_pay'];
              $table_content_details.='<tr>
              <th height="30"  class="text-right" colspan="'.$t_colspan.'" > Grand Total</th>
              <th class="text-right" bgcolor="#f4f4f4">'.IND_money_format("$ft_net_pay").'</th>
              '.$footer_extend.'
              </tr>';


              $table_content_details.='</tfoot></table>

              ';
              if($print_setup['page_no']=='php')
              $table_content_details.='
              <table border="0" cellpadding="3" cellspacing="0" width="100%">
              <tr>
              <td width="50%"></td>
              <td width="50%" class="text-right"><small>'.($total_page_counter>1?'Page '.$f_page_counter.' of '.$total_page_counter:'Page '.$f_page_counter).'</small></td>
              </tr></table>';
             $table_content_details.='</div>';

              $table_content_temp='';
        }



        $table_content_details=substr(trim($table_content_details),0,-6).$signature_table.'</div>';
        $f_result[0]=$header_text1[0].$table_content_details.$header_text1[1];
        $f_result[1]=$total_row['net_pay'];
       }
       else {
            $f_result[0]="";
            $f_result[1]=0;
       }


        return $f_result;

}

function totalRowsPerPage($total_counter,$row_per_page)
{

if($row_per_page=="-1")
{
     $row_per_page=$total_counter;
}
else
{
    $row_per_page=30;
     $tmod=($total_counter%$row_per_page);
     $total_page_counter=floor($total_counter/$row_per_page);
     if($tmod<5 || (($row_per_page-$tmod)<3 && $total_counter>$row_per_page))
     {
          if($total_page_counter<3)
          $row_per_page-=3;
          else
          $row_per_page-=1;
     }
}
     return $row_per_page;
 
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
