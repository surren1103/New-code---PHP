<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_period_lib.php');   // resignation eligibility by payroll period

if($_SERVER['REQUEST_METHOD']=='POST'){
 
    $search_category=$_POST['search_category'];
    $payroll_month=$_POST['payroll_month'];
    $report_type=$_POST['report_type'];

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
     <select name="payroll_month" id="payroll_month"  class="form-control" required onchange="callClear()"  >
       <option value="">-Select Month-</option>
     <?PHP
       $payroll_month_from='';
       $payroll_month_to='';

       $cyear=date('Y');
       $cmonth=date('m');
       for($i=$cyear;$i>=2017;$i-=1)
       { 
        if($i==$cyear)
        {
          $year_array=array();
          if($cmonth<=3)
            $year_array=array($i.'-03-01');
          else if($cmonth<=9)
            $year_array=array($i.'-09-01', $i.'-03-01');
          else if($cmonth>9)
            $year_array=array(($i+1).'-03-01', $i.'-09-01', $i.'-03-01'); 
        }
        else{
          $year_array=array($i.'-09-01', $i.'-03-01');
        }  

        foreach($year_array as $s_month){
          $mlabel=date('F Y',strtotime($s_month));
          if($payroll_month==$s_month)
          {   
            $payroll_month_from=date('Y-m-d',strtotime($s_month.' -5 month'));
            $payroll_month_to=$s_month; 
            echo '<option value = "'.$s_month.'"  selected="selected"">'.$mlabel.'</option>'; 
          }
          else
          echo '<option value = "'.$s_month.'"  >'.$mlabel.'</option>';
        } 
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
         
               $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND B.category='Category'  ORDER BY B.category_order ASC";
               $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
               while(($rows_student=mysqli_fetch_array($result_student))!=false)
               {
               $class_course_id=$rows_student[0];
               $class_course_ref=$rows_student[1];
              
                    if(in_array($class_course_id,$search_category ?? [])==true){
                    $search_category_ref.=" job_category='$class_course_id' OR";
                    $ref_label_details[1].=$class_course_ref.', ';
                    echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
                    }
                    else
                    echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
                } 
               if($search_category_ref)
                    $search_category_ref=" AND (".substr($search_category_ref,0,-2).")";
         
       ?>
       </select>


  

  </div>
      </div>

       <div class="form-group ">
        <label  class="control-label col-sm-2">
        Type
        </label>
        <div class="col-sm-3">
          <?PHP
            $c1=$c2='';
            if($report_type=='TDS') $c2=' checked ';
            else $c1=' checked ';
          ?>
          <label> <input name="report_type" type="radio" value="Professional Tax" <?PHP echo $c1 ?>  /> Professional Tax   </label>
          <label> <input name="report_type" type="radio" value="TDS" <?PHP echo $c2 ?>  /> TDS
      </div> 
</div> 

      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-info">Go</button> </div>


         <div class="col-sm-3" id="f_status">
           <?PHP
        if($payroll_month_from && $payroll_month_to && $search_category_ref && $report_type)
        { ?> 
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id')" />
          <?PHP
          $att_header=array();
          if($report_type=='TDS')
          $print_setup=callPrintSetup(13);
          else
          $print_setup=callPrintSetup(15); 
          $att_header[0]=$print_setup['title']; 
          $att_header[1]=$print_setup['sub_title'];
          $att_header[2]=date('F Y',strtotime($payroll_month_to));
          callPrintHeader($att_header,$print_setup);

        }
        ?>
         </div>

      </div>
<?PHP if($payroll_month_from && $payroll_month_to && $search_category_ref && $report_type){ 

    $month_list_array=array();
    $cmnth=$payroll_month_from;
    $header_string='';
    for($i=strtotime($cmnth);$i<=strtotime($payroll_month_to);$i=strtotime(date('Y-m-d',strtotime($cmnth.' +1 month'))))
    {
      $cmnth=date('Y-m-d',$i);
      $month_list_array[]=$cmnth;
      $header_string.='<th width="10%">'.date('F\<\b\r\>Y',$i).'</th>';
    }
 ?>

     <div class="form-group " id="f_content">
     <div class="col-sm-12" id="att_report_span">
      <?PHP if($report_type=='TDS'){
        echo '<table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" >
        <thead><tr>
             <th width="10%">#</th>
             <th width="15%">Staff ID</th>
             <th width="30%">Name</th>
            '.$header_string.'
             <th width="15%">Total</th> 
        </tr></thead><tbody>';
      }
      else
      {
         echo '<table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" >
        <thead><tr>
             <th width="10%">#</th>
             <th width="15%">Staff ID</th>
             <th width="30%">Name</th>
            '.$header_string.'
             <th width="15%">Total</th> 
             <th width="15%">Prof.Tax</th> 
        </tr></thead><tbody>';
      }

     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(id, $staff_order)";



     $sql="SELECT * FROM staff_profile_tb WHERE del=1  $search_category_ref AND ".cis_resign_eligible_sql($payroll_month_from, 'staff_profile_tb', true)['eligible']." $staff_order_str ";
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     $counter=0;
     $final_total_amount=array();
     if($report_type=='TDS'){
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
          foreach($month_list_array as $s_month)
          {
            $sql_pcal=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT tds_amount FROM  staff_payroll_tb WHERE del=1 AND staff_id="'.$s_id.'" AND payroll_month="'.$s_month.'"')); 
            $tds_amount=$sql_pcal[0];
            $s_total_tds+=$tds_amount;
            $tds_str.='<td align="right">'.IND_money_format($tds_amount).'</td>';
            $final_total_amount[$s_month]+=$tds_amount;
            $final_total_amount['total']+=$tds_amount;
          } 
          if($s_total_tds>0){
            echo '<tr>
            <td>'.(++$counter).'</td>
            <td>'.$staff_id.'</td>
            <td>'.$staff_name.'</td>
            '.$tds_str.'
            <td align="right" bgcolor="#F4F4F4"><strong>'.IND_money_format($s_total_tds).'</strong></td> 
            </tr>';
          }
        }
        if($final_total_amount['total']>0){
        echo '<tr>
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
     }
     else
     {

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
          $s_total_gp=0;
          $s_total_ptax=0;
          $tds_str='';
          foreach($month_list_array as $s_month)
          {
            $sql_pcal=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT gross_pay, prof_tax FROM  staff_payroll_tb WHERE del=1 AND staff_id="'.$s_id.'" AND payroll_month="'.$s_month.'"')); 
            $gp_amount=$sql_pcal[0];
            $ptax_amount=$sql_pcal[1];
            $s_total_gp+=$gp_amount;
            $s_total_ptax+=$ptax_amount;
            $tds_str.='<td align="right">'.IND_money_format($gp_amount).'</td>';
            $final_total_amount[$s_month]+=$gp_amount;
            $final_total_amount['total']+=$gp_amount;
            $final_total_amount['tax']+=$ptax_amount;
          } 
          if($s_total_ptax>0){
            echo '<tr>
            <td>'.(++$counter).'</td>
            <td>'.$staff_id.'</td>
            <td>'.$staff_name.'</td>
            '.$tds_str.'
            <td align="right" bgcolor="#F4F4F4"><strong>'.IND_money_format($s_total_gp).'</strong></td> 
            <td align="right" bgcolor="#EEEEEE"><strong>'.IND_money_format($s_total_ptax).'</strong></td> 
            </tr>';
          }
        }
        if($final_total_amount['total']>0){
        echo '<tr>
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
        <td align="right" bgcolor="#EEEEEE"><strong>'.IND_money_format($final_total_amount['tax']+0).'</strong></td> 
        </tr>';
        }

      }
    ?>
    </tbody></table><?PHP echo $print_setup['signature']; ?>
    </div>
    </div>

 

 <?PHP
 }
 else {
      ?>
 <div  id="f_content"></div>
      <?PHP
 } ?>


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
  <span id="update_script">  </span>
  <textarea id="salary_style_id" style="display:none;"><?PHP $style_txt="<link href='css/salary.css?v=".date('dmyHis')."' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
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
