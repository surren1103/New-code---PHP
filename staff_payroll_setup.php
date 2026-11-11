<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_statutory_lib.php');
require_once(dirname(__FILE__) . '/cl_policy_lib.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

 if($_POST['Submit']=='Update')
  {
    $staff_id=$_POST['staff_id'];
    $pf_percentage=$_POST['pf_percentage'];
    $salary_limit=$_POST['salary_limit'];
    $pf_amount=$_POST['pf_amount'];
    $paryroll_calculation=$_POST['paryroll_calculation'];
    $minimum_leave=$_POST['minimum_leave'];
    $yearly_leave=$_POST['yearly_leave'];
    $minimum_late=$_POST['minimum_late'];
    $minimum_permission=$_POST['minimum_permission'];
    $p_lop=$_POST['p_lop'];
    $l_lop=$_POST['l_lop'];
    $p_time=$_POST['p_time'];
    $l_time=$_POST['l_time'];
    $live_attendance=$_POST['live_attendance'];
    $live_att_photo=$_POST['live_att_photo'];
    $payroll_title=$_POST['payroll_title'];
    $payroll_type_ref=$_POST['payroll_type'];
    $p_lop_type=$_POST['p_lop_type'];
    $late_deduct=$_POST['late_deduct'];
    $l_lop_type=$_POST['l_lop_type'];

    $yearly_od=$_POST['yearly_od'];
    $yearly_el=$_POST['yearly_el'];
    $max_el=$_POST['max_el'];
    $min_el=$_POST['min_el'];
    $od_type=$_POST['od_type'];
    $leave_apply=$_POST['leave_apply'];
    $cl_apply=$_POST['cl_apply'];
    $el_apply=$_POST['el_apply'];
    $od_apply=$_POST['od_apply'];
    $max_leave=$_POST['max_leave'];
    $defaulter_apply=$_POST['defaulter_apply']; 
    $d_cl_apply=$_POST['d_cl_apply'];
    $d_el_apply=$_POST['d_el_apply'];
    $d_od_apply=$_POST['d_od_apply'];
    
    $academic_start_month=$_POST['academic_start_month'];
    $academic_start_day=$_POST['academic_start_day'];
    $payroll_start=$_POST['payroll_start'];
    $academic_start=$academic_start_month.'-'.$academic_start_day;



    $allow_leave=$_POST['allow_leave'];
    $allow_off=$_POST['allow_off'];
    $inc_leave_holiday=$_POST['inc_leave_holiday'];
    $inc_od_holiday=$_POST['inc_od_holiday'];
    $inc_el_holiday=$_POST['inc_el_holiday'];
    $inc_off_holiday=$_POST['inc_off_holiday'];
    $inc_lr_holiday=$_POST['inc_lr_holiday'];

    $basic_pay=$_POST['basic_pay'];
    $basic_margin=$_POST['basic_margin'];
    $hra_allowance=$_POST['hra_allowance'];
    $d_allowance=$_POST['d_allowance'];
    $m_allowance=$_POST['m_allowance'];
    $c_allowance=$_POST['c_allowance'];
    $tds_limit=$_POST['tds_limit'];

    $esi_calculation=$_POST['esi_calculation'];
    $esi_limit=$_POST['esi_limit'];
    $esi_amount=$_POST['esi_amount'];
     
     
    $day_type=$_POST['day_type'];
    $day_count=$_POST['day_count'];
     
     

 




    $staff_id=addslashes($staff_id);
    $pf_percentage=addslashes($pf_percentage);
    $salary_limit=addslashes($salary_limit);
    $pf_amount=addslashes($pf_amount);
    $paryroll_calculation=addslashes($paryroll_calculation);
    $minimum_leave=addslashes($minimum_leave);
    $minimum_late=addslashes($minimum_late);
    $minimum_permission=addslashes($minimum_permission);
    $p_lop=addslashes($p_lop);
    $l_lop=addslashes($l_lop);
    $live_attendance=addslashes($live_attendance);
    $live_att_photo=addslashes($live_att_photo);
    $payroll_title=addslashes($payroll_title);
    $payroll_type_ref=addslashes($payroll_type_ref);
    $p_time=addslashes($p_time);
    $l_time=addslashes($l_time);
    $yearly_leave=addslashes($yearly_leave);
    $p_lop_type=addslashes($p_lop_type);
    $l_time=addslashes($l_time);
    $late_deduct=addslashes($late_deduct);

    $yearly_od=addslashes($yearly_od);
    $yearly_el=addslashes($yearly_el);
    $max_el=addslashes($max_el);
    $min_el=addslashes($min_el);
    $od_type=addslashes($od_type);
    $leave_apply=addslashes($leave_apply);
    $cl_apply=addslashes($cl_apply);
    $el_apply=addslashes($el_apply);
    $od_apply=addslashes($od_apply);
    $max_leave=addslashes($max_leave);
    $defaulter_apply=addslashes($defaulter_apply);
    $d_cl_apply=addslashes($d_cl_apply);
    $d_el_apply=addslashes($d_el_apply);
    $d_od_apply=addslashes($d_od_apply);
    $academic_start=addslashes($academic_start);
    $payroll_start=addslashes($payroll_start);

    $allow_leave=addslashes($allow_leave);
    $allow_off=addslashes($allow_off);
    $inc_leave_holiday=addslashes($inc_leave_holiday);
    $inc_od_holiday=addslashes($inc_od_holiday);
    $inc_el_holiday=addslashes($inc_el_holiday);
    $inc_off_holiday=addslashes($inc_off_holiday);
    $inc_lr_holiday=addslashes($inc_lr_holiday);


    $basic_pay=addslashes($basic_pay);
    $basic_margin=addslashes($basic_margin);
    $hra_allowance=addslashes($hra_allowance);
    $d_allowance=addslashes($d_allowance);
    $m_allowance=addslashes($m_allowance);
    $c_allowance=addslashes($c_allowance);
    $tds_limit=addslashes($tds_limit);

    $esi_calculation=addslashes($esi_calculation);
    $esi_limit=addslashes($esi_limit);
    $esi_amount=addslashes($esi_amount);
     
    $day_type=addslashes($day_type);
    $day_count=addslashes($day_count);
      
    if($payroll_type_ref=='Add New Type')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO basic_setup_payroll_tb( staff_id, payroll_type, yearly_leave, minimum_leave, minimum_permission, permission_time, p_lop, minimum_late, late_time, l_lop, pf_calculation, pf_percentage, salary_limit, pf_amount, live_attendance, live_att_photo, p_lop_type, l_lop_type, late_deduct, max_od, yearly_el, max_el, min_el, od_type, leave_apply_days, cl_apply_days, el_apply_days, od_apply_days, max_leave, defaulter_apply, cl_defaulter_days, el_defaulter_days, od_defaulter_days, academic_start, payroll_start, allow_leave, allow_off, inc_leave_holiday, inc_od_holiday, inc_el_holiday, inc_off_holiday, inc_lr_holiday, basic_pay, basic_margin, hra_allowance,  d_allowance, m_allowance, c_allowance, tds_limit, esi_calculation, esi_limit, esi_amount, day_type, day_count, created_dt, created_ip, created_by ) VALUES ('$staff_id', '$payroll_title', '$yearly_leave', '$minimum_leave', '$minimum_permission', '$p_time', '$p_lop', '$minimum_late', '$l_time', '$l_lop', '$paryroll_calculation', '$pf_percentage',  '$salary_limit', '$pf_amount', '$live_attendance', '$live_att_photo', '$p_lop_type', '$l_lop_type', '$late_deduct', '$yearly_od', '$yearly_el', '$max_el', '$min_el', '$od_type', '$leave_apply', '$cl_apply', '$el_apply', '$od_apply', '$max_leave', '$defaulter_apply',  '$d_cl_apply', '$d_el_apply', '$d_od_apply', '$academic_start',  '$payroll_start', '$allow_leave', '$allow_off', '$inc_leave_holiday', '$inc_od_holiday',  '$inc_el_holiday',  '$inc_off_holiday', '$inc_lr_holiday', '$basic_pay', '$basic_margin', '$hra_allowance',  '$d_allowance',  '$m_allowance',  '$c_allowance', '$tds_limit', '$esi_calculation', '$esi_limit', '$esi_amount', '$day_type', '$day_count', '$a_user_dt', '$a_user_ip', '$a_username')");



    if($result)
    {
    $sql='SELECT id FROM basic_setup_payroll_tb WHERE del=1 AND payroll_type="'.$payroll_title.'" AND created_dt="'.$a_user_dt.'" AND created_ip="'.$a_user_ip.'" AND created_by="'.$a_username.'"  ORDER BY id DESC';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    $row=mysqli_fetch_array($result);
    $payroll_type_ref=$row[0];
    }
    }
    else if(is_numeric($payroll_type_ref))
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE basic_setup_payroll_tb SET
    staff_id= "'.$staff_id.'",
    payroll_type= "'.$payroll_title.'",
    pf_percentage= "'.$pf_percentage.'",
    salary_limit= "'.$salary_limit.'",
    pf_amount= "'.$pf_amount.'",
    pf_calculation= "'.$paryroll_calculation.'",
    yearly_leave= "'.$yearly_leave.'",
    minimum_leave= "'.$minimum_leave.'",
    minimum_late= "'.$minimum_late.'",
    minimum_permission= "'.$minimum_permission.'",
    permission_time= "'.$p_time.'",
    late_time= "'.$l_time.'",
    p_lop= "'.$p_lop.'",
    l_lop= "'.$l_lop.'",
    live_attendance= "'.$live_attendance.'",
    live_att_photo= "'.$live_att_photo.'",
    p_lop_type= "'.$p_lop_type.'",
    l_lop_type= "'.$l_lop_type.'",
    late_deduct = "'.$late_deduct.'",
    max_od= "'.$yearly_od.'",
    yearly_el= "'.$yearly_el.'",
    max_el= "'.$max_el.'",
    min_el = "'.$min_el.'",
    od_type= "'.$od_type.'",
    leave_apply_days= "'.$leave_apply.'",
    cl_apply_days= "'.$cl_apply.'",
    el_apply_days= "'.$el_apply.'",
    od_apply_days= "'.$od_apply.'",

    max_leave= "'.$max_leave.'",
    defaulter_apply= "'.$defaulter_apply.'",
    cl_defaulter_days= "'.$d_cl_apply.'",
    el_defaulter_days= "'.$d_el_apply.'", 
    od_defaulter_days= "'.$d_od_apply.'",
    academic_start= "'.$academic_start.'",
    payroll_start= "'.$payroll_start.'",

    allow_leave= "'.$allow_leave.'",
    allow_off= "'.$allow_off.'",
    inc_leave_holiday= "'.$inc_leave_holiday.'",
    inc_od_holiday= "'.$inc_od_holiday.'",
    inc_el_holiday= "'.$inc_el_holiday.'",
    inc_off_holiday= "'.$inc_off_holiday.'",
    inc_lr_holiday= "'.$inc_lr_holiday.'",

    basic_pay= "'.$basic_pay.'",
    basic_margin= "'.$basic_margin.'",
    hra_allowance= "'.$hra_allowance.'",
    d_allowance= "'.$d_allowance.'",
    m_allowance= "'.$m_allowance.'",
    c_allowance= "'.$c_allowance.'",
    tds_limit= "'.$tds_limit.'",

    esi_calculation= "'.$esi_calculation.'",
    esi_limit= "'.$esi_limit.'",
    esi_amount= "'.$esi_amount.'",

    day_type= "'.$day_type.'",
    day_count= "'.$day_count.'",
    
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$payroll_type_ref.'"');

        
         

    }
    // Special Allowance component flag (database_updates/005). Saved on its own so this page still works before that has been applied.
    if($result && is_numeric($payroll_type_ref) && cis_spl_columns_exist()['policy'])
    {
    mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE basic_setup_payroll_tb SET spl_allowance="'.(isset($_POST['spl_allowance']) && $_POST['spl_allowance']==1 ? 1 : 0).'" WHERE id="'.(int)$payroll_type_ref.'"');
    }
    // Statutory Calculation Basis (BASIC | BASIC_DA | BASIC_SPL | BASIC_DASP | BASIC_HRA | GROSS). Saved on its own so this page still works before database_updates/004 has been applied.
    if($result && isset($_POST['statutory_basis']) && is_numeric($payroll_type_ref) && cis_statutory_columns_exist()['policy'])
    {
    mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE basic_setup_payroll_tb SET statutory_basis="'.cis_statutory_basis($_POST['statutory_basis']).'" WHERE id="'.(int)$payroll_type_ref.'"');
    }
    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful',$payroll_type_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
    }
  }

}
if($payroll_type_ref=='')
$payroll_type_ref=$_POST['payroll_type'];
}
else
{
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
	<?PHP   echo $basic_style_details_array['basic']; ?>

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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >


          <div class="form-group ">
              <label for="payroll_type" class="control-label col-sm-2">Payroll Group Policy Name <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                <select name="payroll_type" id="payroll_type" class="form-control" onchange="this.form.submit()" >
                <option value="">Exisiting/New Group Policy </option>
          	  <?PHP
          	    $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
          		$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
          		if($payroll_type_ref=='Add New Type')
          		{
          		echo "<option value='Add New Type' selected='selected'>Add New Type</option>";
          		}
          		else
          		echo "<option value='Add New Type'>Add New Type</option>";
          		$ptStr=array();
          		while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
          		{
          			$id_1=$rows_cat['id'];
          			$payroll_type_1=$rows_cat['payroll_type'];
          			$payroll_type_1=stripslashes($payroll_type_1);
          			if($payroll_type_ref==$id_1)
          			{
          			$ptStr['payroll_type']=$rows_cat['payroll_type'];
          			$ptStr['yearly_leave']=$rows_cat['yearly_leave'];
          			$ptStr['minimum_leave']=$rows_cat['minimum_leave'];
          			$ptStr['minimum_permission']=$rows_cat['minimum_permission'];
          			$ptStr['permission_time']=$rows_cat['permission_time'];
          			$ptStr['p_lop']=$rows_cat['p_lop'];
          			$ptStr['minimum_late']=$rows_cat['minimum_late'];
          			$ptStr['late_time']=$rows_cat['late_time'];
          			$ptStr['l_lop']=$rows_cat['l_lop'];
          			$ptStr['pf_calculation']=$rows_cat['pf_calculation'];
          			$ptStr['pf_percentage']=$rows_cat['pf_percentage'];
          			$ptStr['salary_limit']=$rows_cat['salary_limit'];
          			$ptStr['pf_amount']=$rows_cat['pf_amount'];
			$ptStr['statutory_basis']=cis_statutory_basis($rows_cat['statutory_basis'] ?? 'GROSS');
          			$ptStr['live_attendance']=$rows_cat['live_attendance'];
          			$ptStr['live_att_photo']=$rows_cat['live_att_photo'];
          			$ptStr['staff_id']=$rows_cat['staff_id'];
          			$ptStr['p_lop_type']=$rows_cat['p_lop_type'];
          			$ptStr['l_lop_type']=$rows_cat['l_lop_type'];
          			$ptStr['late_deduct']=$rows_cat['late_deduct'];
                $ptStr['yearly_od']=$rows_cat['max_od'];
                $ptStr['yearly_el']=$rows_cat['yearly_el'];
                $ptStr['max_el']=$rows_cat['max_el'];
                $ptStr['min_el']=$rows_cat['min_el'];
                $ptStr['od_type']=$rows_cat['od_type'];
                $ptStr['leave_apply_days']=$rows_cat['leave_apply_days'];
                $ptStr['cl_apply_days']=$rows_cat['cl_apply_days'];
                $ptStr['el_apply_days']=$rows_cat['el_apply_days'];
                $ptStr['od_apply_days']=$rows_cat['od_apply_days'];
                $ptStr['max_leave']=$rows_cat['max_leave'];
                $ptStr['defaulter_apply']=$rows_cat['defaulter_apply'];
                $ptStr['cl_defaulter_days']=$rows_cat['cl_defaulter_days'];
                $ptStr['el_defaulter_days']=$rows_cat['el_defaulter_days'];
                $ptStr['od_defaulter_days']=$rows_cat['od_defaulter_days'];
                
                 

                $ptStr['allow_leave']=$rows_cat['allow_leave'];
                $ptStr['allow_off']=$rows_cat['allow_off'];
                $ptStr['inc_leave_holiday']=$rows_cat['inc_leave_holiday'];
                $ptStr['inc_od_holiday']=$rows_cat['inc_od_holiday'];
                $ptStr['inc_el_holiday']=$rows_cat['inc_el_holiday'];
                $ptStr['inc_off_holiday']=$rows_cat['inc_off_holiday'];
                $ptStr['inc_lr_holiday']=$rows_cat['inc_lr_holiday'];

                $ptStr['basic_pay']=$rows_cat['basic_pay'];
                $ptStr['basic_margin']=$rows_cat['basic_margin'];
                $ptStr['hra_allowance']=$rows_cat['hra_allowance'];
                $ptStr['d_allowance']=$rows_cat['d_allowance'];
                $ptStr['spl_allowance']=$rows_cat['spl_allowance'] ?? 0;
                $ptStr['m_allowance']=$rows_cat['m_allowance'];
                $ptStr['c_allowance']=$rows_cat['c_allowance'];
                $ptStr['tds_limit']=$rows_cat['tds_limit'];

                $ptStr['esi_calculation']=$rows_cat['esi_calculation'];
                $ptStr['esi_limit']=$rows_cat['esi_limit'];
                $ptStr['esi_amount']=$rows_cat['esi_amount'];
                  
                $ptStr['day_type']=$rows_cat['day_type'];
                $ptStr['day_count']=$rows_cat['day_count'];
                          
                $p_academic_start=explode('-',$rows_cat['academic_start']);
                $ptStr['payroll_start']=$rows_cat['payroll_start'];
                $ptStr['academic_start_month']=$p_academic_start[0];
                $ptStr['academic_start_day']=$p_academic_start[1];


          			echo "<option value='$id_1' selected='selected'>$payroll_type_1</option>";
          			}
          			else
          			echo "<option value='$id_1'>$payroll_type_1</option>";
          		}

          		?>
                </select>
              </div>
          </div>
    <?PHP

    if($payroll_type_ref)
    {

    ?>
        <div class="form-group "> <label for="payroll_title" class="control-label col-sm-2">Group Policy Title <span class="text-danger">*</span> </label> <div class="col-sm-3"><input name="payroll_title" type="text" class="form-control" id="payroll_title" required value="<?PHP echo stripslashes($ptStr['payroll_type']?? '')?>" /> </div></div>
        

        <?PHP if($payroll_type_ref==1){
        ?>
            <div class="form-group "> <label for="staff_id" class="control-label col-sm-2">Staff ID <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="staff_id" type="text" class="form-control" id="staff_id" required value="<?PHP echo stripslashes($ptStr['staff_id']?? '')?>" /> </div></div>

            <div class="form-group "> <label for="live_attendance" class="control-label col-sm-2">Live Att. </label> <div class="col-sm-3"><input name="live_attendance" type="checkbox" value="1" <?PHP if($ptStr['live_attendance']==1) echo 'checked'  ?> /> Yes</div></div>

            <div class="form-group "> <label for="live_att_photo" class="control-label col-sm-2">Live Att. Photo </label> <div class="col-sm-3"><input name="live_att_photo" type="checkbox" value="1" <?PHP if($ptStr['live_att_photo']==1) echo 'checked'  ?> /> Yes </div></div>
        <?PHP } ?>

        <div class="form-group "> <label for="academic_start_month" class="control-label col-sm-2">Payroll Commencement Month <span class="text-danger">*</span> </label> <div class="col-sm-3">
          <select name="academic_start_month" id="academic_start_month" class="form-control" required  style="width:100px; float:left;" >
            <option value="">--Month--</option>
            <?PHP
            for($i=1;$i<13;$i++)
            {
              $pmth=str_pad($i, 2, "0", STR_PAD_LEFT);
              $pmth1=date('F',strtotime('2016-'.$pmth.'-01'));
              if($pmth==$ptStr['academic_start_month'])
              echo '<option value="'.$pmth.'" selected>'.$pmth1.'</option>';
              else
              echo '<option value="'.$pmth.'">'.$pmth1.'</option>';
            }
            ?>
          </select>
          <select name="academic_start_day" id="academic_start_day" class="form-control" required   style="width:80px; float:left;"  >
            <option value="">--Day--</option>
            <?PHP
            for($i=1;$i<32;$i++)
            {
              $pmth=str_pad($i, 2, "0", STR_PAD_LEFT);
              if($pmth==$ptStr['academic_start_day'])
              echo '<option value="'.$pmth.'" selected>'.$pmth.'</option>';
              else
              echo '<option value="'.$pmth.'">'.$pmth.'</option>';
            }
            ?>
          </select>
        </div></div>

            <div class="form-group "> <label for="payroll_start" class="control-label col-sm-2">Attendance Tracking Start Date <span class="text-danger">*</span> </label> <div class="col-sm-2">
              <select name="payroll_start" id="payroll_start" class="form-control" required  style="width:80px;" >
                <option value="">--Day--</option>
                <?PHP
                for($i=1;$i<32;$i++)
                {
                  $pmth=str_pad($i, 2, "0", STR_PAD_LEFT);
                  if($pmth==$ptStr['payroll_start'])
                  echo '<option value="'.$pmth.'" selected>'.$pmth.'</option>';
                  else
                  echo '<option value="'.$pmth.'">'.$pmth.'</option>';
                }
                ?>
              </select>
            </div></div>
                                       
         
     <div class="form-group "> <label  class="control-label col-sm-2">Salary Calculation Method<span class="text-danger">*</span> </label> <div class="col-sm-2">	 
      <label> <input name="day_type" type="radio" onclick="$('#day_count').css('display','none')" value="0" <?PHP if($ptStr['day_type']==0) echo 'checked'  ?> /> Month Wise </label> 
         &nbsp; &nbsp; &nbsp; &nbsp; 
      <label> <input name="day_type" type="radio" onclick="$('#day_count').css('display','block')" value="1" <?PHP if($ptStr['day_type']==1) echo 'checked'  ?> />	Day Wise</label> </div>
     <div class="col-sm-1">
       <input name="day_count"  onkeyup="validateamount(this)" type="text" class="form-control" id="day_count"  value="<?PHP echo  $ptStr['day_count']  ?>" <?PHP if($ptStr['day_type']==0) echo 'style="display:none;"'  ?> placeholder="No. of days"/>  
         </div>                                 
     </div>
                                      
                                      
                                      
<h3>Late Regulations</h3>
        <div class="form-group "><label for="l_time" class="control-label col-sm-2">Allocated Late Minutes <span class="text-danger">*</span> </label><div class="col-sm-2">  <input name="l_time"  onkeyup="validateamount(this)" type="text" class="form-control dtime" id="l_time" required value="<?PHP echo substr($ptStr['late_time']??'',0,-3) ?>" placeholder="HH:MM" /> </div><label  class="control-label col-sm-4">Hours:Minutes</label></div>

        <div class="form-group "> <label for="minimum_late" class="control-label col-sm-2">Allowed Late Incidents Per Month<span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="minimum_late" type="text" class="form-control" id="minimum_late" onkeyup="validateamount(this)" required value="<?PHP echo stripslashes($ptStr['minimum_late']?? '') ?>" /></div> </div>



     <div class="form-group "> <label for="l_lop" class="control-label col-sm-2">Action When Late Incidents Exceed Limit <span class="text-danger">*</span> </label> <div class="col-sm-2"> <input name="l_lop" type="text" onkeyup="validateamount(this)" class="form-control" id="l_lop" required value="<?PHP echo stripslashes($ptStr['l_lop']?? '') ?>" /> </div> <div class="col-sm-3"><input name="l_lop_type" type="radio" value="each" <?PHP if($ptStr['l_lop_type']!='per') echo 'checked'  ?> /> Each
     <input name="l_lop_type" type="radio" value="per" <?PHP if($ptStr['l_lop_type']=='per') echo 'checked'  ?> />	Per Late</div> </div>
     <div class="form-group "> <label  class="control-label col-sm-2">Each Late Incident Results in<span class="text-danger">*</span> </label> <div class="col-sm-2">	 <input name="late_deduct" type="radio" value="permission" <?PHP if($ptStr['late_deduct']!='absent') echo 'checked'  ?> /> Permission
     <input name="late_deduct" type="radio" value="absent" <?PHP if($ptStr['late_deduct']=='absent') echo 'checked'  ?> />	LOP </div></div>

<h3>Permission Regulations</h3>
            <div class="form-group ">  <label for="p_time" class="control-label col-sm-2">Allocated Permission Minutes <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="p_time" onkeyup="validateamount(this)" type="text" class="form-control dtime" id="p_time" required value="<?PHP echo substr($ptStr['permission_time']??'',0,-3) ?>" placeholder="HH:MM" />  </div><label  class="control-label col-sm-4">Hours:Minutes</label></div>
            <div class="form-group "> <label for="minimum_permission" class="control-label col-sm-2">Allowed Permissions Per Month <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="minimum_permission" type="text" onkeyup="validateamount(this)" class="form-control" id="minimum_permission" required value="<?PHP echo stripslashes($ptStr['minimum_permission']?? '') ?>" /> </div></div>

       <div class="form-group "> <label for="p_lop" class="control-label col-sm-2">Action When Permissions Exceed Limit <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="p_lop" type="text" onkeyup="validateamount(this)" class="form-control" id="p_lop" required value="<?PHP echo stripslashes($ptStr['p_lop']?? '') ?>" /> </div><div class="col-sm-3"><input name="p_lop_type" type="radio" value="each" <?PHP if($ptStr['p_lop_type']!='per') echo 'checked'  ?> />
  Each
    <input name="p_lop_type" type="radio" value="per" <?PHP if($ptStr['p_lop_type']=='per') echo 'checked'  ?> />
  Per Permission</div>
        </div>



<h3>Casual Leave Regulations</h3>
   <div class="form-group "> <label for="yearly_leave" class="control-label col-sm-2">Annual Casual Leave (reference) <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="yearly_leave" type="text" onkeyup="validateamount(this)" class="form-control" id="yearly_leave" required value="<?PHP echo stripslashes($ptStr['yearly_leave']?? '') ?>" /> </div><label  class="control-label col-sm-4">  day(s) a year - 12 x the monthly credit; it does not add CL by itself</label></div>

   <div class="form-group "> <label for="minimum_leave" class="control-label col-sm-2">Monthly Casual Leave Credit <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="minimum_leave" type="text" onkeyup="validateamount(this)" class="form-control" id="minimum_leave" required value="<?PHP echo stripslashes($ptStr['minimum_leave']?? '') ?>" /></div><label  class="control-label col-sm-4">  day(s) added on the payroll start day of every payroll month</label></div>

   <div class="form-group "> <label for="max_leave" class="control-label col-sm-2">Maximum Casual Leave Usable Per Payroll Month<span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="max_leave" type="text" onkeyup="validateamount(this)" class="form-control" id="max_leave" required value="<?PHP echo stripslashes($ptStr['max_leave']?? '') ?>" /></div><label  class="control-label col-sm-4">  day(s)</label></div>

   <div class="form-group "> <label for="allow_leave" class="control-label col-sm-2">Maximum Casual Leave Days Per Request <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="allow_leave" type="text" onkeyup="validateamount(this)" class="form-control" id="allow_leave" required value="<?PHP echo stripslashes($ptStr['allow_leave']?? '') ?>" /></div></div>
<?PHP $cl_policy_note=cis_cl_policy_note($ptStr ?? array()); if($cl_policy_note!=='') echo '   <div class="form-group "><div class="col-sm-8 col-sm-offset-2"><p class="text-danger" id="cl_policy_note">'.htmlspecialchars($cl_policy_note,ENT_QUOTES).'</p></div></div>'; ?>

   <div class="form-group "> <label for="inc_leave_holiday" class="control-label col-sm-2">Allowed Casual Leave on Holiday </label> <div class="col-sm-3"><input name="inc_leave_holiday" id="inc_leave_holiday" type="checkbox" value="1" <?PHP if($ptStr['inc_leave_holiday']==1) echo 'checked'  ?> /> Yes</div></div>

   <div class="form-group "> <label for="allow_off" class="control-label col-sm-2">Maximum Day Off Allowed Per Request <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="allow_off" type="text" onkeyup="validateamount(this)" class="form-control" id="allow_off" required value="<?PHP echo stripslashes($ptStr['allow_off']?? '') ?>" /> </div></div>

   <div class="form-group "> <label for="inc_off_holiday" class="control-label col-sm-2">Allow Off in Holiday </label> <div class="col-sm-3"><input name="inc_off_holiday" id="inc_off_holiday" type="checkbox" value="1" <?PHP if($ptStr['inc_off_holiday']==1) echo 'checked'  ?> /> Yes</div></div>
<h3>On-Duty Regulations</h3>
   <div class="form-group "> <label for="yearly_od" class="control-label col-sm-2">Annual On-Duty Allocation </label> <div class="col-sm-2"><input name="yearly_od" type="text" onkeyup="validateamount(this)" class="form-control" id="yearly_od"  value="<?PHP echo stripslashes($ptStr['yearly_od']?? '') ?>" /> </div></div>

   <div class="form-group "> <label for="od_type" class="control-label col-sm-2">Reasons for On-Duty (, seperated) </label> <div class="col-sm-5"><input name="od_type" class="form-control" id="od_type" value="<?PHP echo stripslashes($ptStr['od_type']?? '') ?>" /> </div></div>

   <div class="form-group "> <label for="inc_od_holiday" class="control-label col-sm-2">Allow OD in Holiday </label> <div class="col-sm-3"><input name="inc_od_holiday" id="inc_od_holiday" type="checkbox" value="1" <?PHP if($ptStr['inc_od_holiday']==1) echo 'checked'  ?> /> Yes</div></div>
<h3>Earned leave Regulations</h3>
     <div class="form-group "> <label for="yearly_el" class="control-label col-sm-2">Annual Earned leave Entitlement </label> <div class("col-sm-2")><input name("yearly_el") type("text") onkeyup("validateamount(this)") class("form-control") id("yearly_el")  value("<?PHP echo stripslashes($ptStr['yearly_el']?? '') ?>") /> </div><label  class("control-label col-sm-4")>  day(s)</label></div>

    <div class="form-group "> <label for="min_el" class="control-label col-sm-2">Minimum Earned leave Permitted </label> <div class="col-sm-2"><input name="min_el" type="text" onkeyup="validateamount(this)" class="form-control" id="min_el"  value="<?PHP echo stripslashes($ptStr['min_el']?? '') ?>" /> </div><label  class="control-label col-sm-4">  day(s)</label></div>


    <div class="form-group "> <label for="max_el" class="control-label col-sm-2">Maximum Earned leave Permitted </label> <div class="col-sm-2"><input name="max_el" type="text" onkeyup="validateamount(this)" class="form-control" id="max_el"  value="<?PHP echo stripslashes($ptStr['max_el']?? '') ?>" /> </div><label  class="control-label col-sm-4">  day(s)</label></div>

    <div class="form-group "> <label for="inc_el_holiday" class="control-label col-sm-2">Allow Earned leave in Holiday </label> <div class="col-sm-3"><input name="inc_el_holiday" id="inc_el_holiday" type="checkbox" value="1" <?PHP if($ptStr['inc_el_holiday']==1) echo 'checked'  ?> /> Yes</div></div>



<h3>Leave Request Regulations</h3>
    <div class="form-group "> <label for="inc_lr_holiday" class="control-label col-sm-2">Include holiday in Leave Request  </label> <div class="col-sm-3"><input name="inc_lr_holiday" id="inc_lr_holiday" type="checkbox" value="1" <?PHP if($ptStr['inc_lr_holiday']==1) echo 'checked'  ?> /> Yes</div></div>



       <div class="form-group "> <label for="leave_apply" class="control-label col-sm-2">Leave Apply Submission Period</label> <div class="col-sm-2"><input name="leave_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="leave_apply" size="5" value="<?PHP echo stripslashes($ptStr['leave_apply_days']?? '') ?>" /></div><label  class="control-label col-sm-1">day(s)</label></div>

       <div class="form-group "> <label for="cl_apply" class="control-label col-sm-2">Casual Leave Apply on HRMS Portal Before</label> <div class="col-sm-2"><input name="cl_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="cl_apply" size="5" value="<?PHP echo stripslashes($ptStr['cl_apply_days']?? '') ?>" /></div><label  class="control-label col-sm-1">day(s)</label></div>
       
      <div class="form-group "> <label for="el_apply" class="control-label col-sm-2">Earned leave Apply on HRMS Portal Before</label> <div class="col-sm-2"><input name="el_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="el_apply" size="5" value="<?PHP echo stripslashes($ptStr['el_apply_days']?? '') ?>" /></div><label  class="control-label col-sm-1">day(s)</label></div>
       
      <div class="form-group "> <label for="od_apply" class="control-label col-sm-2">On-Duty Apply on HRMS Portal Before</label> <div class="col-sm-2"><input name="od_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="od_apply" size="5" value="<?PHP echo stripslashes($ptStr['od_apply_days']?? '') ?>" /></div><label  class="control-label col-sm-1">day(s)</label></div>
              

<div class="form-group "> <label for="defaulter_apply" class="control-label col-sm-2">Defaulter Request Submission Period</label> <div class="col-sm-2"><input name="defaulter_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="defaulter_apply" size="5" value="<?PHP echo stripslashes($ptStr['defaulter_apply']?? '') ?>" /></div><label  class="control-label col-sm-4">Previous working day(s)</label></div>

 <div class="form-group "> <label for="d_cl_apply" class="control-label col-sm-2">Casual Leave Defaulter Period Before</label> <div class="col-sm-2"><input name="d_cl_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="d_cl_apply" size="5" value="<?PHP echo stripslashes($ptStr['cl_defaulter_days']?? '') ?>" /></div><label  class="control-label col-sm-4">Previous working day(s)</label></div>
       
      <div class="form-group "> <label for="d_el_apply" class="control-label col-sm-2">Earned Leave Defaulter Period Before</label> <div class="col-sm-2"><input name="d_el_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="d_el_apply" size="5" value="<?PHP echo stripslashes($ptStr['el_defaulter_days']?? '') ?>" /></div><label  class="control-label col-sm-4">Previous working day(s)</label></div>
       
      <div class="form-group "> <label for="d_od_apply" class="control-label col-sm-2">On-Duty Defaulter Period Before</label> <div class="col-sm-2"><input name="d_od_apply" type="text" class="form-control" onkeyup="validateamount(this)" id="d_od_apply" size="5" value="<?PHP echo stripslashes($ptStr['od_defaulter_days']?? '') ?>" /></div><label  class="control-label col-sm-4">Previous working day(s)</label></div>
    



<h3>Salary Breakdown</h3>

       <div class="form-group "> <label for="basic_pay" class="control-label col-sm-2">Basic Salary Component  </label> <div class="col-sm-2">
            <label><input name="basic_pay" type="checkbox" value="1" <?PHP if($ptStr['basic_pay']==1) echo 'checked'  ?> /> Yes</label>
       </div></div>

      <div class="form-group "> <label for="basic_margin" class="control-label col-sm-2">Pay Scale Component</label> <div class="col-sm-2">
           <label><input name="basic_margin" type="checkbox" value="1" <?PHP if($ptStr['basic_margin']==1) echo 'checked'  ?> /> Yes</label>
      </div></div>

     <div class="form-group "> <label for="d_allowance" class="control-label col-sm-2">Dearness Allowance (DA) Component</label> <div class="col-sm-2">
          <label><input name="d_allowance" type="checkbox" value="1" <?PHP if($ptStr['d_allowance']==1) echo 'checked'  ?> /> Yes</label>
     </div></div>

     <?PHP if(cis_spl_columns_exist()['policy']) { ?>
     <div class="form-group "> <label for="spl_allowance" class="control-label col-sm-2">Special Allowance Component</label> <div class="col-sm-2">
          <label><input name="spl_allowance" type="checkbox" value="1" <?PHP if(($ptStr['spl_allowance']??0)==1) echo 'checked'  ?> /> Yes</label>
     </div></div>
     <?PHP } ?>

     <div class="form-group "> <label for="hra_allowance" class="control-label col-sm-2">House Rent Allowance (HRA) Component</label> <div class="col-sm-2">
          <label><input name="hra_allowance" type="checkbox" value="1" <?PHP if($ptStr['hra_allowance']==1) echo 'checked'  ?> /> Yes</label>
     </div></div>



     <div class="form-group "> <label for="m_allowance" class="control-label col-sm-2">Medical Allowance Component </label> <div class="col-sm-2">
          <label><input name="m_allowance" type="checkbox" value="1" <?PHP if($ptStr['m_allowance']==1) echo 'checked'  ?> /> Yes</label>
     </div></div>

     <div class="form-group "> <label for="c_allowance" class="control-label col-sm-2">Convenience Component</label> <div class="col-sm-2">
          <label><input name="c_allowance" type="checkbox" value="1" <?PHP if($ptStr['c_allowance']==1) echo 'checked'  ?> /> Yes</label>
     </div></div>
<h3>Tax Calculations</h3>
     <div class="form-group "> <label for="tds_limit" class="control-label col-sm-2">Minimum Salary for Tax Deducted at Source (TDS)</label> <div class="col-sm-2">
          <input name="tds_limit" type="text" class="form-control" onkeyup="validateamount(this)" id="tds_limit" size="5" value="<?PHP echo stripslashes($ptStr['tds_limit']??'') ?>" />
     </div></div>
<h3>Statutory Calculation Basis</h3>
     <div class="form-group "> <label class="control-label col-sm-2">Statutory Calculation Basis </label> <div class="col-sm-6">
      <label> <input name="statutory_basis" type="radio" value="BASIC" <?PHP if(($ptStr['statutory_basis']??'GROSS')=='BASIC') echo 'checked'  ?> /> Basic Salary </label> &nbsp;&nbsp;&nbsp;
      <label> <input name="statutory_basis" type="radio" value="BASIC_DA" <?PHP if(($ptStr['statutory_basis']??'GROSS')=='BASIC_DA') echo 'checked'  ?> /> Basic + DA </label> &nbsp;&nbsp;&nbsp;
      <label> <input name="statutory_basis" type="radio" value="BASIC_SPL" <?PHP if(($ptStr['statutory_basis']??'GROSS')=='BASIC_SPL') echo 'checked'  ?> /> Basic + Spl. Allowance </label> &nbsp;&nbsp;&nbsp;
      <label> <input name="statutory_basis" type="radio" value="BASIC_DASP" <?PHP if(($ptStr['statutory_basis']??'GROSS')=='BASIC_DASP') echo 'checked'  ?> /> Basic + DA + Spl. Allowance </label> &nbsp;&nbsp;&nbsp;
      <label> <input name="statutory_basis" type="radio" value="BASIC_HRA" <?PHP if(($ptStr['statutory_basis']??'GROSS')=='BASIC_HRA') echo 'checked'  ?> /> Basic + HRA </label> &nbsp;&nbsp;&nbsp;
      <label> <input name="statutory_basis" type="radio" value="GROSS" <?PHP if(!in_array(($ptStr['statutory_basis']??'GROSS'), array('BASIC','BASIC_DA','BASIC_SPL','BASIC_DASP','BASIC_HRA'), true)) echo 'checked'  ?> /> Gross Salary </label>
      <p class="help-block">Select whether statutory/slab-based salary limits should be calculated using Basic Salary, Basic + DA, Basic + Spl. Allowance, Basic + DA + Spl. Allowance, Basic + HRA, or Gross Salary.</p>
      <?PHP if(!cis_statutory_columns_exist()['policy']) echo '<p class="text-danger">Database update 004_statutory_calculation_basis.sql has not been applied yet - this setting cannot be saved until it is.</p>'; ?>
     </div></div>
<h3>Employees' Provident Fund (EPF) Calculations</h3>
     <div class="form-group "> <label for="paryroll_calculation" class="control-label col-sm-2">EPF Contribution </label> <div class="col-sm-2"><input name="paryroll_calculation" type="checkbox" value="1" <?PHP if($ptStr['pf_calculation']==1) echo 'checked'  ?> /> Yes</div></div>


      <div class="form-group "> <label for="pf_percentage" class="control-label col-sm-2">EPF Percentage <span>%</span>  </label> <div class="col-sm-2"><input name="pf_percentage" type="text" class="form-control" onkeyup="validateamount(this)" id="pf_percentage" size="5" value="<?PHP echo stripslashes($ptStr['pf_percentage']??'') ?>" /></div></div>

      <div class="form-group "> <label for="salary_limit" class="control-label col-sm-2">If Salary Exceeds </label> <div class="col-sm-2"><input name="salary_limit" type="text" class="form-control" onkeyup="validateamount(this)" id="salary_limit" size="5" value="<?PHP echo stripslashes($ptStr['salary_limit']??'') ?>" /></div> <label for="pf_amount" class="control-label col-sm-1">,pf </label> <div class="col-sm-2"> <input name="pf_amount" type="text" class="form-control" onkeyup="validateamount(this)" id="pf_amount" size="5" value="<?PHP echo stripslashes($ptStr['pf_amount']??'') ?>" /></div></div>
<h3>Employees' State Insurance (ESI) Calculations</h3>
      <div class="form-group "> <label for="esi_calculation" class="control-label col-sm-2">ESI Contribution </label> <div class="col-sm-2"><input name="esi_calculation" type="checkbox" value="1" <?PHP if($ptStr['esi_calculation']==1) echo 'checked'  ?> /> Yes</div></div>

      <div class="form-group "> <label for="esi_limit" class="control-label col-sm-2">Maximum Salary for ESI </label> <div class="col-sm-2"><input name="esi_limit" type="text" class="form-control" onkeyup="validateamount(this)" id="esi_limit" size="5" value="<?PHP echo stripslashes($ptStr['esi_limit']??'') ?>" /></div></div>

      <div class="form-group "> <label for="esi_amount" class="control-label col-sm-2">ESI Contribution Percentage<span>%</span>  </label> <div class="col-sm-2"><input name="esi_amount" type="text" class="form-control" onkeyup="validateamount(this)" id="esi_amount" size="5" value="<?PHP echo stripslashes($ptStr['esi_amount']??'') ?>" /></div></div>

        <div class="form-group"  id="f_status">
        <div class="col-sm-offset-2 col-sm-10">
        <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
        <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
        </div>
        </div>
<?PHP } ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic']; ?>
<script>
//////////////////////////Row Add//////////////////////////
function subject_addRow()
     {
          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;
          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  var i=iteration-1;
		  var cellTwo = row.insertCell(0);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_order[]';
		  el.id = 'act_order[]';
		  el.value =iteration;
		  cellTwo.appendChild(el);


		  var cellTwo = row.insertCell(1);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_name[]';
		  el.id = 'act_name[]';
		  cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(2);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'act_sname[]';
		  el.id = 'act_sname[]';
		  cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(3);
	    var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
      el.name = 'sact_name[]';
		  el.id = 'sact_name[]';
		  cellTwo.appendChild(el);

      var cellTwo = row.insertCell(4);

 }

</script>
  </body>
</html>
