<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
  $r_payroll_month=$_POST['payroll_month'];
  $r_report_type=$_POST['report_type'];
 //$postdata=addslashes(implode(',',$search_category).' __ '.$payroll_month);
 $postdata=addslashes(implode(',',(array)($search_category ?? [])).' __ '.($payroll_month ?? ''));
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
<style>
.att_vtext{
  -webkit-transform-origin: 100% 100%;
  -webkit-transform: rotate(270deg);
  -moz-transform: rotate(270deg);
  -o-transform: rotate(270deg);
  width: 5px;
  height: 7px;
  font-size:10px;
}
.att_report_span table { background: #FFF;  }
.progress-striped{ height:25px; margin-bottom: 3px;}
.ms-drop ul > li label {
    margin: 0px;
    padding: 3px 5px;
}
</style>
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
     <select name="payroll_month" id="payroll_month"  class="form-control" required onchange="this.form.submit()" >
       <option value="">-Select Month-</option>
     <?PHP
     $payroll_month_ref='';

     $sql_month="SELECT DISTINCT(payroll_month) FROM staff_payroll_log where del=1 AND payroll_month>='".ATT_MONTH_FROM."'  ORDER BY payroll_month DESC";
     $result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_month);
     while(($row_month=mysqli_fetch_array($result_month))!=false)
     {
     $payroll_month=$row_month['payroll_month'];
     if(ATT_MONTH_SHOW=='1')
          $mlabel=date('F Y',strtotime($payroll_month));
     else
     {
          $mlabel=date('F',strtotime($payroll_month."-1 month")).' - '.date('F Y',strtotime($payroll_month));
          if(date('m',strtotime($payroll_month))=='01')
          $mlabel=date('M y',strtotime($payroll_month."-1 month")).' - '.date('F Y',strtotime($payroll_month));
     }

     if($r_payroll_month==($payroll_month))
     {
     echo '<option value = "'.$payroll_month.'" selected="selected">'.$mlabel.'</option>';
     $payroll_month_ref=date('Y-m-d',strtotime($payroll_month));
     }
     else
     echo '<option value = "'.$payroll_month.'">'.$mlabel.'</option>';
     }
      ?>
     </select>


  </div>
  </div>

    <?PHP if($payroll_month_ref){ ?>

        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category[]" id="search_category" multiple class="form-control"  required>
          <?PHP
          $generated_cat_list='';
          $ref_label_details='';
          $sql_student="Select DISTINCT(B.id), B.category_name from staff_payroll_log AS A INNER JOIN edu_setup_tb AS B ON A.payroll_type = B.id where A.del=1 AND A.payroll_month='$payroll_month_ref' AND B.category='Category' ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];
          // if(in_array($class_course_id,$search_category)==true)
          if(in_array($class_course_id,(array)($search_category ?? []))==true)
          {

               $ref_label_details.=$class_course_ref.', ';
               echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }

          $c1=$c2='';
          if($r_report_type=='Report')
               $c2='checked';
          else
          {
               $r_report_type='Statement';
               $c1='checked';
          }


       ?>
       </select>
        </div>
      </div>
      <div class="form-group ">
        <label  class="control-label col-sm-2"> Show </label>
        <div class="col-sm-8">
          <label ><input name="report_type" type="radio" id="report_type" value="Statement" <?PHP echo $c1 ?> /> Statement &nbsp; </label>
          <label ><input name="report_type" type="radio" id="report_type" value="Report" <?PHP echo $c2 ?> /> Report &nbsp; </label> </div>
      </div>

      <div class="form-group " >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn  btn-danger">Go</button></div>
        <?PHP
        if($_POST['Submit']=='Generate' && sizeof($search_category)>0 && $payroll_month_ref)
        { 
           
        
        ?>
        <div class="col-sm-3">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id')" /></div>
          <?PHP
          $att_header=array();
          $print_setup=callPrintSetup(2);
          if($r_report_type=='Report')
          $att_header[0]=$print_setup['title'];
          else
          $att_header[0]='Attendance Statement';
          $att_header[1]=$print_setup['sub_title'];
          $att_header[2]=date('F Y',strtotime($payroll_month_ref));
         callPrintHeader($att_header,$print_setup,'');

        }
        ?>
      </div>


<div class="form-group ">

    <div class="col-sm-12 att_report_span" id="att_report_span"  >

      <?PHP
      if($_POST['Submit']=='Generate' && sizeof($search_category)>0 && $payroll_month_ref)
      {
          echo $_POST['Submit'];
        
      include_once('staff_attendance.php');
        $search_input_list='';
        for($i=0;$i<sizeof($search_category);$i++)
        {
        $search_category[$i]=trim($search_category[$i]);
        if($search_category[$i]!='')
        {
          $search_input_list.= ' A.job_category="'.$search_category[$i].'" OR';
          $payroll_types=$search_category[$i];
        }
        }
        if($search_input_list){
        $search_input_list=substr($search_input_list,0,-2);
        $search_input_list=" AND ( $search_input_list ) ";

          $staff_order=getstaffOrder();
        $staff_order_str="";
        if($staff_order)
        $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
        $stmt_fdate='';
        $stmt_tdate='';

        if($r_report_type=='Statement')
        {
          $sql_sub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select  B.p_from_date from staff_profile_tb AS A  INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id where A.del=1 AND A.del=1 AND B.payroll_month = '$payroll_month_ref' AND B.p_from_date!='0000-00-00' $search_input_list ORDER BY B.p_from_date ASC LIMIT 0,1"));
          $stmt_fdate=$sql_sub[0];

          $sql_sub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select  B.p_to_date from staff_profile_tb AS A  INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id where A.del=1 AND B.del=1 AND B.payroll_month = '$payroll_month_ref' AND B.p_to_date!='0000-00-00' $search_input_list ORDER BY B.p_to_date DESC LIMIT 0,1"));
          $stmt_tdate=$sql_sub[0];

        //   $att_from_date=strtotime($stmt_fdate);
        //  $att_to_date=strtotime($stmt_tdate);

        $att_from_date=strtotime($stmt_fdate ?? '');
$att_to_date=strtotime($stmt_tdate ?? '');
        }

         $sql_sub="Select  A.id , A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.att_category, B.id, B.total_days, B.working_days, B.a_present, B.a_late, B.a_permission, B.a_leave, B.a_llp, B.a_absent, A.salary,  A.pf_calculate, A.joined_date,  B.p_from_date, B.p_to_date, B.att_statement from staff_profile_tb AS A  INNER JOIN staff_payroll_tb AS B ON A.id=B.staff_id where A.del=1 AND B.del=1 AND B.payroll_month = '$payroll_month_ref' $search_input_list $staff_order_str ";
       
       
      
         $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
        echo '<p class="header1">'.$print_setup['body_title'].' &nbsp;</p>
        <p class="header2">Department(s): '.substr($ref_label_details,0,-2).'</p>
        <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" id="payroll" >
        <thead>
        <tr bgcolor="#CCC">
        <th  width="30">S.No</th>
        <th width="100" nowrap>Staff ID</th>
        <th width="200">Staff Name</th>
        ';
        if($r_report_type=='Statement' && $stmt_fdate && $stmt_tdate && $stmt_fdate!='0000-00-00' && $stmt_tdate!='0000-00-00')
        {
             $r_report_type='Statement';
             $att_current_date=date('Y-m-d',$att_from_date);
             for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
             {
               $att_current_date=date('Y-m-d',$m);
               echo '
               <th width="20" nowrap class="valign_btm"><div class="att_vtext">'.date('d-m-y | D',$m).'</div></th>';
             }
             echo '
             <th width="20" class="valign_btm"><div class="att_vtext">Ava. OD</div></th>
             <th width="20" class="valign_btm"><div class="att_vtext">Ava. CL</div></th>
             <th width="20" class="valign_btm"><div class="att_vtext">Ava. EL</div></th>
             <th width="40">T.D</th>
             <th width="40">W.D</th>
             <th width="40">Pr</th>
             <th width="40">OD</th>
             <th width="40">CL</th>
             <th width="40">EL</th>
             <th width="40">Ab</th>
             <th width="40">La</th>
             <th width="40">Pe</th>
             <th width="40">LOP</th>
             <th width="40" height="80">%</th>';
        }
        else{
             $r_report_type='Report';
             echo '
             <th width="40">T.D</th>
             <th width="40">W.D</th>
             <th width="40">Pr</th>
             <th width="40">Le</th>
             <th width="40">Ab</th>
             <th width="40">La</th>
             <th width="40">Pe</th>
             <th width="40" height="30">LOP</th>';
        }

        echo '</tr>
        </thead>
        <tbody> ';
        $counter=0;
        while(($row_section=mysqli_fetch_array($result_sub))!=false)
        {
          $s_id=$row_section[0];
          $staff_id=$row_section[1];
          $staff_name=$row_section[2];
          $staff_initial=$row_section[3];
          $name_title=$row_section[4];
          $att_category=$row_section[5];
          $p_id=$row_section[6];
          $total_days=$row_section[7];
          $working_days=$row_section[8];
          $a_present=$row_section[9];
          $a_late=$row_section[10];
          $a_permission=$row_section[11];
          $a_leave=$row_section[12];
          $a_llp=$row_section[13];
          $a_absent=$row_section[14];
          $staff_salary=$row_section[15];
          $pf_calculate=$row_section[16];
          $joined_date=$row_section[17];
          $att_statement=$row_section[20];
          //$att_statement=stripslashes($att_statement);

          if(trim($name_title))
          $name_title.='. ';
          $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
          $late_permission=getLPTime($att_category);

          echo '<tr>
          <td height="25">'.($counter+1).'</td>
          <td>'.$staff_id.'</td>
          <td nowrap>'.$staff_name.'</td>
          ';
          if($r_report_type=='Statement'){

               $stmtdt=json_decode($att_statement,true);
               $att_current_date=date('Y-m-d',$att_from_date);
              for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
              {
                $att_current_date=date('Y-m-d',$m);

                $att_status=$stmtdt['att'][$att_current_date];
                $acmd=$stmtdt['cmd'][$att_current_date];

                echo '
                <td '.(strtolower((string)($att_status ?? '')) === 'h' ? ' bgcolor="#F8BBCA" ' : '').'>'
    .$att_status
    .($acmd ? '<small style="font-size:8px;"><br>'.$acmd.'</small>' : '')
    .'</td>';

                
              }


              echo '
              <td>'.$stmtdt['ava_od'].'</td>
              <td>'.$stmtdt['ava_cl'].'</td>
              <td>'.$stmtdt['ava_el'].'</td>
              <td>'.$stmtdt['total_days'].'</td>
              <td>'.$stmtdt['working_days'].'</td>
              <td>'.$stmtdt['present_days'].'</td>
              <td>'.$stmtdt['tot_od'].'</td>
              <td>'.$stmtdt['tot_cl'].'</td>
              <td>'.$stmtdt['tot_el'].'</td>
              <td>'.$stmtdt['absent_days'].'</td>
              <td>'.$stmtdt['late_days'].'</td>
              <td>'.$stmtdt['permission_days'].'</td>
              <td>'.$stmtdt['lop_days'].'</td>
              <td>'.$stmtdt['att_present'].'</td>';
          }
          else{
               echo '
               <td class="text-right">'.$total_days.'</td>
               <td class="text-right">'.$working_days.'</td>
               <td class="text-right">'.$a_present.'</td>
               <td class="text-right">'.$a_leave.'</td>
               <td class="text-right">'.$a_absent.'</td>
               <td class="text-right">'.$a_late.'</td>
               <td class="text-right">'.$a_permission.'</td>
               <td class="text-right">'.$a_llp.'</td>
               </tr>
               ';
          }

/*
          $current_date=$payroll_month_ref;
          if($late_permission['payroll_start']=='')
          $late_permission['payroll_start']='01';
          $current_day=date('d');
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

          $b_enable_disable=$late_permission['o']['pf_calculation'];
          $b_basic_pay=$late_permission['o']['basic_pay'];
          $b_allowance=$late_permission['o']['allowance'];
          $b_pf_percentage=$late_permission['o']['pf_percentage'];
          $b_salary_limit=$late_permission['o']['salary_limit'];
          $b_pf_amount=$late_permission['o']['pf_amount'];



          //////////////Salary per day/////////////////////
          $salary_per_day=($staff_salary/$total_days);
          //////////////LOP days//////////////////////
          $lop_days=($a_llp+0);
          ///////////////Salary Deduction//////////////
          $no_jday=0;
          $m_basic_pay=0;
          $m_allowance=0;
          $monthly_pf=0;
          $m_net_salary=0;
          $total_deduction=0;
          $mothly_salary_temp=0;
          if($a_llp>=$total_days)
          $total_deduction=$staff_salary;
          else
          $total_deduction=floor(($lop_days+$no_jday)*$salary_per_day);
          ////////////////Salary after deduction////////////////////
          $mothly_salary_temp=$staff_salary-$total_deduction;

          if($b_enable_disable==1 && $pf_calculate==1)
          {
          //////Basic////////
          $m_basic_pay= ceil(($mothly_salary_temp*$b_basic_pay)/100);
          //////Allowance////////
          $m_allowance= floor(($mothly_salary_temp*$b_allowance)/100);
          //////PF////////
          if($m_basic_pay>=$b_salary_limit)
          $monthly_pf=$b_pf_amount;
          else
          $monthly_pf=round(($m_basic_pay*$b_pf_percentage)/100);
          $m_net_salary=round(($m_basic_pay+$m_allowance)-$monthly_pf);
          }
          else
          {
          $m_net_salary=$mothly_salary_temp;
          }
          //////Professional Tax////////
          $professional_tax_amount=$professional_tax+0;
          if($professional_tax_amount>0)
          $m_net_salary=$m_net_salary-$professional_tax_amount;

          echo '<td>'.$staff_salary.'</td>
      	<td>'.$total_deduction.'</td>
      	<td>'.$mothly_salary_temp.'</td>
      	<td>'.$monthly_pf.'</td>
      	<td>'.$professional_tax_amount.'</td>
      	<td>'.$m_net_salary.'</td>';*/

$counter++;
        
          
      }
        echo '<tbody> </tbody></table>'.$print_setup['signature'];
        
            
            
            
        }

     }
        ?>


    </div>

    </div>
 <?PHP
 } ?>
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

   $(function(){
     $('#search_category').change(function(){}).multipleSelect({

          });
   });


   </script>

  </body>
</html>
