<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){

          $search_category=$_POST['search_category'];
          $payroll_month=$_POST['payroll_month'];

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
     $payroll_month_ref='';
     $ref_label_details=array();
      $sql_month="SELECT DISTINCT(payroll_month) FROM staff_payroll_log where del=1 ORDER BY payroll_month DESC";
      $result_month=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_month);
      while(($row_month=mysqli_fetch_array($result_month))!=false)
      {
      $month_start_date=$row_month[0];
      $pmonth_start_date=date('Y-m-d',strtotime($month_start_date));

      $mlabel=date('F',strtotime($month_start_date."-1 month")).' - '.date('F Y',strtotime($month_start_date));
      if(date('m',strtotime($month_start_date))=='01')
      $mlabel=date('F y',strtotime($month_start_date."-1 month")).' - '.date('F Y',strtotime($month_start_date));
      if($payroll_month==$month_start_date)
      {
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
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category'  ORDER BY B.category_order ASC";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];

          if(in_array($class_course_id,$search_category)==true){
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


      <div class="form-group " id="generate_btn"  >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="submit" name="Submit" value="Generate" class="btn btn-info">Go</button> </div>

        <?PHP
        if($_POST['Submit']=='Generate' && $search_category_ref && $payroll_month_ref)
        { ?>
        <div class="col-sm-3">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','salary_style_id')" /></div>
          <?PHP
 
$att_header=array();
$att_header[0]='Payroll';
callPrintHeader($att_header);

        }
        ?>
      </div>
<?PHP if($payroll_month_ref && $search_category_ref){
    echo '<input name="salary_month" type="hidden" value="'.$payroll_month_ref.'" />';
 ?>

     <div class="form-group " >
     <div class="col-sm-12" id="att_report_span">

          <?PHP
               echo "
               <p class='header1'>SALARY SUMMARY FOR THE MONTH OF ".$ref_label_details[0]."</p>
               <p class='header2'>".substr($ref_label_details[1],0,-2)."</p><br>";
          ?>
    <table class="table-bordered" cellpadding="5" cellspacing="0" width="100%">
    <thead><tr bgcolor="#e7e7e7">
         <th width="20" height="35">#</th>
         <th width="60">S.ID</th>
         <th width="200">Name</th>
         <th width="150">Designation</th>
         <th width="50" align="center">Basic</th>
         <th width="50" align="center">Marge</th>
         <th width="50" align="center">D.A</th>
         <th width="50" align="center">HRA</th>
         <th width="50" align="center">Medical</th>
         <th width="50" align="center"><small>Conveyance</small></th>
         <th width="50" align="center">Total</th>


         <th width="50" align="center">LOP</th>
         <th width="50" align="center">AR</th>
         <th width="50" align="center" nowrap><small>Gross Pay</small></th>
         <th width="50" align="center">P.F</th>
         <th width="50" align="center">E.S.I</th>
         <th width="50" align="center">Loan</th>
         <th width="50" align="center"><small>O.Deduction</small></th>
         <th width="50" align="center">Rental</th>
         <th width="50" align="center">TDS</th>
         <th width="50" align="center"><small>T.Deduction</small></th>
         <th width="50" align="center">Net Pay</th>



    </tr></thead><tbody>
     <?PHP
     $staff_order=getstaffOrder();
     $staff_order_str="";
     if($staff_order)
     $staff_order_str=" ORDER BY FIELD(id, $staff_order)";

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
      $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
     $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
     while(($row_section=mysqli_fetch_array($result_section))!=false)
     {
     $c_id=$row_section['id'];
     $category_name=$row_section['name'];
     $category_name=stripslashes($category_name);
     $designation_array[$c_id]=$category_name;
     }
     $total_row=array();


     $sql="SELECT * FROM staff_profile_tb WHERE del=1 $search_category_ref AND (releaving_date ='0000-00-00' OR releaving_date>'$payroll_month_ref') $staff_order_str ";
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     $counter=0;
     while(($rows=mysqli_fetch_array($result))!=false)
     {
         $s_id = $rows['id'];
         $staff_id=$rows['staff_id'];
         $name_title=$rows['staff_title'];
         $staff_name=$rows['staff_name'];
         $staff_initial=$rows['staff_initial'];
         $att_category=$rows['att_category'];
         $joined_date=$rows['joined_date'];
         $releaving_date=$rows['releaving_date'];
         $acat=$att_category;



         $sql_sal=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  salary_tb WHERE del=1 AND staff_id="'.$s_id.'" AND from_date<="'.$payroll_month_ref.'" AND (to_date>="'.$payroll_month_ref.'" OR to_date="0000-00-00") ORDER BY from_date DESC'));
         $g_id=$sql_sal['id'];
         if($g_id && $ptarray[$acat]['id'])
         {
         $g_basic_pay=$sql_sal['basic_pay']+0;
         $g_basic_margin=$sql_sal['basic_margin']+0;
         $g_d_allowance=$sql_sal['d_allowance']+0;
         $g_hra_allowance=$sql_sal['hra_allowance']+0;
         $g_m_allowance=$sql_sal['m_allowance']+0;
         $g_c_allowance=$sql_sal['c_allowance']+0;
         $g_total_amount=$sql_sal['total_amount'];
         $g_pf_calculation=$sql_sal['pf_calculation'];
         $g_esi_calculation=$sql_sal['esi_calculation'];

         if(trim($name_title))
         $name_title.='. ';
         $staff_name=$name_title.trim($staff_name.' '.$staff_initial);
         $designation='';
         $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id' AND is_academic=1 ORDER BY id DESC";
         $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
         if(mysqli_num_rows($result_search)>0)
         {
         $row_search=mysqli_fetch_array($result_search);
         $e_designation=$row_search['designation'];
         $designation=$designation_array[$e_designation];
         }


         ////////////////////////Get Data From Payroll Setup////////////
         $src_pf_calculation=$ptarray[$acat]['pf_calculation'];
         $src_pf_percentage=$ptarray[$acat]['pf_percentage'];
         $src_salary_limit=$ptarray[$acat]['salary_limit'];
         $src_pf_amount=$ptarray[$acat]['pf_amount'];
         $src_esi_calculation=$ptarray[$acat]['esi_calculation'];
         $src_esi_percentage=$ptarray[$acat]['esi_amount'];
         $src_payroll_start=$ptarray[$acat]['payroll_start'];


         $g_total_amount=0;
         if($ptarray[$acat]['basic_pay']==1)
          $g_total_amount+=$g_basic_pay;
         else
          $g_basic_pay=0;
         if($ptarray[$acat]['basic_margin']==1)
          $g_total_amount+=$g_basic_margin;
         else
          $g_basic_margin=0;
         if($ptarray[$acat]['hra_allowance']==1)
          $g_total_amount+=$g_hra_allowance;
         else
          $g_hra_allowance=0;
         if($ptarray[$acat]['d_allowance']==1)
          $g_total_amount+=$g_d_allowance;
         else
          $g_d_allowance=0;
         if($ptarray[$acat]['m_allowance']==1)
          $g_total_amount+=$g_m_allowance;
         else
          $g_m_allowance=0;
         if($ptarray[$acat]['c_allowance']==1)
          $g_total_amount+=$g_c_allowance;
         else
          $g_c_allowance=0;

         $salary_per_day=0;
         $lop_deduction=0;
         $salary_arrear=0;
         $salary_advance=0;
         $total_salary_sum1=$g_total_amount;
         $pf_amount=0;
         $esi_amount=0;
         $other_deduction=0;
         $rental_deduction=0;
         $tds_deduction=0;

         ///////////////Get LOP Days/////////////////
         $sql_sub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select  a_llp, total_days from staff_payroll_tb where del=1  AND staff_id='$s_id' AND payroll_month = '$payroll_month_ref' "));
         $f_lop_days=$sql_sub[0];
         $f_total_days=$sql_sub[1];

         if($src_payroll_start==1)
         $prevoius_month=date('Y-m',strtotime($payroll_month_ref)).'-'.$src_payroll_start;
         else
         $prevoius_month=date('Y-m',strtotime($payroll_month_ref.' -1 month')).'-'.$src_payroll_start;

         $prevoius_month=date('Y-m-d',strtotime($prevoius_month));
         $prevoius_month_end=date('Y-m-d',strtotime($prevoius_month.' +1 month  -1 day'));
         $join_date_deduction=0;
         if($joined_date!='0000-00-00' && strtotime($joined_date)>strtotime($prevoius_month))
         {
             $date1 = new DateTime($joined_date);
             $date2 = new DateTime($prevoius_month);
             $interval = $date1->diff($date2);
             $join_date_deduction=$interval->d;
             $f_lop_days+=$join_date_deduction;
         }
         if($releaving_date!='0000-00-00' && strtotime($releaving_date)<strtotime($prevoius_month_end))
         {
              $date1 = new DateTime($prevoius_month_end);
              $date2 = new DateTime($releaving_date);
              $interval = $date1->diff($date2);
              $releaving_date_deduction=$interval->d;
              $f_lop_days+=$releaving_date_deduction;
         }




         if($f_total_days>0)
         $salary_per_day=($g_total_amount/$f_total_days);
         if($f_lop_days>=$f_total_days)
         $lop_deduction=$g_total_amount;
         else
         $lop_deduction=round(($f_lop_days*$salary_per_day),0);
         //////////////Salary Arrear//////////////
         $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select * from salary_arrear where del=1 AND staff_id='$s_id' AND r_form_month<= '$payroll_month_ref' AND r_to_month>='$payroll_month_ref' ");
         while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
         {
              $r_form_month=$row_arrear['r_form_month'];
              $r_to_month=$row_arrear['r_to_month'];
              $r_amount=$row_arrear['r_amount'];
              $r_close_amount=$row_arrear['r_close_amount'];
              if($r_to_month==$payroll_month_ref)
              $salary_arrear+=$r_close_amount;
              else
              $salary_arrear+=$r_amount;
         }

         $total_salary_sum1-=$lop_deduction;
         $total_salary_sum1+=$salary_arrear;
         /////////PF Calculation/////////
         if($src_pf_calculation==1 && $g_pf_calculation==1)
         {
             if($total_salary_sum1>=$src_salary_limit)
             $pf_amount=$src_pf_amount;
             else
             $pf_amount=round((($total_salary_sum1/100)*$src_pf_percentage),0);
         }
         /////////ESI Calculation/////////
         if($src_esi_calculation==1 && $g_esi_calculation==1)
         {
             $esi_amount=round((($total_salary_sum1/100)*$src_esi_percentage),0);
         }

         //////////////Salary Advance//////////////
         $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select * from salary_advance where del=1 AND staff_id='$s_id' AND  a_open_month<= '$payroll_month_ref' AND
         ((a_close_month>='$payroll_month_ref' AND status=0) OR
         (a_close_month>'$payroll_month_ref' AND status=1)  OR
         (salary_month='$payroll_month_ref')) ");
         while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
         {
              $a_open_month=$row_arrear['a_open_month'];
              $a_close_month=$row_arrear['a_close_month'];
              $a_deduct_amount=$row_arrear['a_deduct_amount'];
              $a_close_amount=$row_arrear['close_amount'];
              $a_salary_month=$row_arrear['salary_month'];
              $a_salary_amount=$row_arrear['salary_amount'];
              if($a_salary_amount==$payroll_month_ref)
              $salary_advance+=$a_salary_amount;
              if($a_close_month==$payroll_month_ref)
              $salary_advance+=$a_close_amount;
              else
              $salary_advance+=$a_deduct_amount;
         }

        //////////////Other Deduction//////////////
        $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select * from salary_deductions where del=1 AND staff_id='$s_id' AND  salary_month = '$payroll_month_ref'  ");
        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
        {
             $other_deduction+=$row_arrear['d_amount'];
        }


        //////////////Rental Deduction//////////////
        $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select A.rental_amount from hostel_rental_tb AS A INNER JOIN  staff_hostel_tb AS B ON A.room_id = B.room_no where A.del=1 AND B.del=1 AND B.s_id='$s_id' AND B.from_month<= '$payroll_month_ref' AND (B.to_month>='$payroll_month_ref' OR B.to_month='0000-00-00')  AND B.rental_fee=1 ");
        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
        {
            $rental_deduction+=$row_arrear[0];
        }

        //////////////TDS Deduction//////////////
        $sql_arrear=mysqli_query($GLOBALS["__CIS_MYSQLI"], "Select * from salary_tds where del=1 AND staff_id='$s_id' AND  salary_month = '$payroll_month_ref' ");
        while(($row_arrear=mysqli_fetch_array($sql_arrear))!=false)
        {
             $tds_deduction+=$row_arrear['tds_amount'];
        }








$total_deduction_sum=$pf_amount + $esi_amount + $salary_advance + $other_deduction + $rental_deduction + $tds_deduction + 0;
$net_pay=($total_salary_sum1-$total_deduction_sum);

         echo '<tr>
         <td height="30">'.(++$counter).'</td>
         <td>'.$staff_id.'</td>
         <td nowrap>'.$staff_name.'</td>
         <td nowrap>'.$designation.'</td>
         <td class="text-right">'.IND_money_format("$g_basic_pay").'</td>
         <td class="text-right">'.IND_money_format("$g_basic_margin").'</td>
         <td class="text-right">'.IND_money_format("$g_d_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_hra_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_m_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_c_allowance").'</td>
         <td class="text-right">'.IND_money_format("$g_total_amount").'</td>


         <td class="text-right">'.IND_money_format("$lop_deduction").'</td>
         <td class="text-right">'.IND_money_format("$salary_arrear").'</td>
         <td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$total_salary_sum1").'</td>
         <td class="text-right">'.IND_money_format("$pf_amount").'</td>
         <td class="text-right">'.IND_money_format("$esi_amount").'</td>
         <td class="text-right">'.IND_money_format("$salary_advance").'</td>
         <td class="text-right">'.IND_money_format("$other_deduction").'</td>
         <td class="text-right">'.IND_money_format("$rental_deduction").'</td>
         <td class="text-right">'.IND_money_format("$tds_deduction").'</td>
         <td class="text-right">'.IND_money_format("$total_deduction_sum").'</td>
         <td class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$net_pay").'</td>

         </tr>';


         $total_row['basic_pay']+=$g_basic_pay;
         $total_row['basic_margin']+=$g_basic_margin;
         $total_row['d_allowance']+=$g_d_allowance;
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
         $total_row['tds_deduction']+=$tds_deduction;
         $total_row['total_deduction_sum']+=$total_deduction_sum;
         $total_row['net_pay']+=$net_pay;

         }
    }


    $ft_basic_pay=$total_row['basic_pay']+0;
    $ft_basic_margin=$total_row['basic_margin']+0;
    $ft_d_allowance=$total_row['d_allowance']+0;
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
    $ft_tds_deduction=$total_row['tds_deduction']+0;
    $ft_total_deduction_sum=$total_row['total_deduction_sum']+0;
    $ft_net_pay=$total_row['net_pay']+0;



    $tfoot='<tfoot><tr>
    <th height="35"> </th>
    <th> </th>
    <th> </th>
    <th class="text-right"> Total</th>
    <th class="text-right">'.IND_money_format("$ft_basic_pay").'</th>
    <th class="text-right">'.IND_money_format("$ft_basic_margin").'</th>
    <th class="text-right">'.IND_money_format("$ft_d_allowance").'</th>
    <th class="text-right">'.IND_money_format("$ft_hra_allowance").'</th>
    <th class="text-right">'.IND_money_format("$ft_m_allowance").'</th>
    <th class="text-right">'.IND_money_format("$ft_c_allowance").'</th>
    <th class="text-right">'.IND_money_format("$ft_total_amount").'</th>
    <th class="text-right">'.IND_money_format("$ft_lop_deduction").'</th>
    <th class="text-right">'.IND_money_format("$ft_salary_arrear").'</th>
    <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_total_salary_sum1").'</th>
    <th class="text-right">'.IND_money_format("$ft_pf_amount").'</th>
    <th class="text-right">'.IND_money_format("$ft_esi_amount").'</th>
    <th class="text-right">'.IND_money_format("$ft_salary_advance").'</th>
    <th class="text-right">'.IND_money_format("$ft_other_deduction").'</th>
    <th class="text-right">'.IND_money_format("$ft_rental_deduction").'</th>
    <th class="text-right">'.IND_money_format("$ft_tds_deduction").'</th>
    <th class="text-right">'.IND_money_format("$ft_total_deduction_sum").'</th>
    <th class="text-right" bgcolor="#F4F4F4">'.IND_money_format("$ft_net_pay").'</th>
    </tr>
    </tfoot>
    ';

    $sql_section='SELECT * FROM  signature_setup WHERE category="Payroll"  AND del!=0 ORDER BY staff_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    $tot_sign=mysqli_num_rows($result_section);
    if($tot_sign>0)
    {
    $signature_table='<table border="0" cellpadding="3" cellspacing="0" width="100%">
    <tr>';
    $signature_table1='';
    $tot_width=round((100/$tot_sign),2);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
        $s_id=$row_section['id'];
           $staff_name=$row_section['staff_name'];
           $staff_designation=$row_section['staff_designation'];
           $staff_order=$row_section['staff_order'];

           $signature_table.='
           <td height="120" valign="bottom" width="'.$tot_width.'%" align="center"><strong>'.$staff_name.'</strong></td>';
           $signature_table1.='
           <td height="20" valign="bottom" align="center"><strong>'.$staff_designation.'</strong></td>';
    }
    $signature_table.='</tr><tr>'.$signature_table1.'</tr></table>';
    }

    ?>
    </tbody> <?PHP echo $tfoot ?></table> <?PHP echo $signature_table ?>
    </div>
    </div>



 <?PHP
 }
 else {
      ?>
 <div  id="f_content"></div>
 <div  id="f_status"></div>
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
