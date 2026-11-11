<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('../staff_attendance.php');
require_once(dirname(__FILE__) . '/../staff_postleave_lib.php');
$a_username=$_SESSION['stclgusername_login']; 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
    <style>
    .shide{ display:none; }
    </style>
  </head>

  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>
    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
		  <?PHP    echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>

        <section class="card">
          <div class="col-sm-12">
   <div class="card-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group mt-3  ">
      <div class="row">
      <div class="col-sm-12 nopadding">
         <div class="col-sm-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
            <h4><?PHP  echo $menu_details[0] ?></h4>

<?PHP  if($_POST['submit']!='')
{
  $opt_str=array('a'=>'Absent','la'=>'Late','pe'=>'Permission', 'p'=> 'Present');
  $f_id=$_POST['submit'];
  $t_f_date=$_POST['f_date'];
  $t_f_session=$_POST['f_session'];
  $t_t_date=$_POST['t_date'];
  $t_t_session=$_POST['t_session'];
  $t_leave_type=$_POST['leave_type'];

$leave_type=$t_leave_type[$f_id];
$f_date=$t_f_date[$f_id];
$f_session=$t_f_session[$f_id];
$t_date=$t_t_date[$f_id];
$t_session=$t_t_session[$f_id];

$sql_search="SELECT  att_category, id, staff_id FROM staff_profile_tb    WHERE del=1 AND  staff_id='$a_username' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')   "; 
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search); 
$att_category=$row_search[0]; 
$st_id=$row_search[1];
$att_staff_id=$row_search[2]; 
$late_permission=getLPTime($att_category);
$od_list=explode(',',$late_permission['od_type']);


$leave_day='';
$date_label='';

if($f_date==$t_date)
{
$leave_day='lessone';
$date_label=date('d-m-Y',strtotime($f_date));
if($f_session==$t_session)
$date_label.=' ('.$f_session.')';
}
else if($f_date!=$t_date)
{
$leave_day='moreone';
$fsn=$tsn='';
if($f_session=='AN') $fsn=' ('.$f_session.')';
if($t_session=='FN') $asn=' ('.$t_session.')';

$date_label=date('d-m-Y',strtotime($f_date)).$fsn.' to '.date('d-m-Y',strtotime($t_date)).$asn;
}

echo '
<input type="hidden" name="leave_day" id="leave_day" value="'.$leave_day.'" >
<input type="hidden" name="leave_opt" id="leave_opt" value="'.$leave_type.'" >
<input type="hidden" name="from_session" id="from_session" value="'.$f_session.'" >
<input type="hidden" name="to_session" id="to_session" value="'.$t_session.'" >
<input type="hidden" name="from_date" id="from_date" value="'.$f_date.'" >
<input type="hidden" name="to_date" id="to_date" value="'.$t_date.'" >
<input type="hidden" name="csrf_token" id="csrf_token" value="'.cis_leave_web_csrf_token().'" >

<div class="form-group mt-3  ">
<label class="col-sm-12 lopt">'.$opt_str[$leave_type].' : '.$date_label.'</label>
</div>
<div class="form-group mt-3  ">
<label class="control-label col-sm-12">Type</label>
<div class="ropt col-sm-12">
<input class="form-check-input" type="radio" name="leave_apply" id="leave_apply1" value="Unauthorized" onclick="callDays()" > <label  for="leave_apply1">Unauthorized</label>
<input class="form-check-input" type="radio" name="leave_apply" id="leave_apply2" value="Others" onclick="callDays()"  > <label  for="leave_apply2">Others</label>

</div>
</div>';

  echo '
<div class="form-group mt-3  " id="ltype_ref">
<label class="control-label col-sm-12">Leave</label>
<div class="ropt col-sm-12">
<input class="form-check-input" type="radio" name="leave_types" id="leave_types1" value="Personal" onclick="callDays()" > <label  for="leave_types1">Personal</label>
<input class="form-check-input" type="radio" name="leave_types" id="leave_types2" value="OD" onclick="callDays()"  > <label  for="leave_types2">OD</label>

<input class="form-check-input" type="radio" name="leave_types" id="leave_types3" value="OFF" onclick="callDays()"  > <label  for="leave_types3">OFF</label>
</div>
</div>



<div class="form-group mt-3 " id="odtype_ref">
<label class="control-label col-sm-12">OD For</label>
<div class="ropt col-sm-12">';

$odt_count=0;
if(trim($late_permission['od_type'])!='')
{
   foreach($od_list as $od_type)
   {
     $od_type=trim($od_type);
     if($od_type){
     echo '<input class="form-check-input" type="radio" name="od_types" id="od_types'.$odt_count.'" value="'.$od_type.'" onclick="callDays()" > <label  for="od_types'.$odt_count.'">'.$od_type.'</label>';
     $odt_count++;
     }
   }
}

echo '<input type="hidden" id="odt_count" value="'.$odt_count.'" />
</div>
</div>
';

// Reason: shown for every entry (Absent, Late, Permission) - outside the Leave and OD For blocks, which the script shows only for Absent.
// Optional; at most 500 characters (CIS_PL_REASON_MAX).
echo '
<div class="form-group mt-3  " id="reason_ref">
<label class="control-label col-sm-12" for="leave_reason">Reason</label>
<div class="col-sm-12">
<textarea name="leave_reason" id="leave_reason" style="width: 80%;" maxlength="'.CIS_PL_REASON_MAX.'" ></textarea>
</div>
</div>

';


echo '<div class="form-group mt-3 " id="leavetype_ref">


  </div>
  <div class="form-group mt-3 "> <div class="col-sm-12" id="req_emsg"></div> </div>
<div class="form-group mt-3  " id="submit_ref">
<div class="col-sm-12">
<button class="btn btn-danger btn-lg btn-block" onclick="generate_lrequest()" name="Submit" type="button" value="Save"><i class="uil uil-database  me-2"></i> Submit</button>
</div>
</div>';







}
else {
        $attendance_details='';


$sql_search="SELECT id, staff_id, staff_name, staff_initial, staff_title,  staff_gender, job_category, att_category,joined_date FROM staff_profile_tb WHERE del=1 AND  staff_id='$a_username' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')   ";  
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  if(mysqli_num_rows($result_search)>0)
  { 
               $attendance_details='<div class="form-group mt-3 " >
               <div class="col-sm-12 table-responsive">
                <table border="0" cellpadding="0" cellspacing="0" class="table table-bordered rit-cardtable"  >
                <thead>
                <tr class="table-secondary">
                <th width="30%">Date</th>
                <th height="20"  width="10%">Attendance</th>
                <th width="40%" >Status</th>
                <th width="20%" > </th>
                </tr>
                </thead>
                <tbody>';

            $row_search=mysqli_fetch_array($result_search);
            $st_id=$row_search[0];
            $staff_id=$row_search[1];
            $staff_name=$row_search[2];
            $staff_initial=$row_search[3];
            $staff_title=$row_search[4];
            $staff_gender=$row_search[5];
            $job_category=$row_search[6];
            $att_category=$row_search[7];
            $joined_date=$row_search[8];
            $staff_image='';
            $created_dt=$a_user_dt;
            if($staff_title)$staff_title.='. ';
            $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

            ////////////////Get Late Permission Time//////////////////////
            $late_permission=getLPTime($att_category);
            $req_month=date('Y-m-d',strtotime('-'.($late_permission['defaulter_apply']+0).' day'));
            if(strtotime($req_month)<strtotime('2016-08-17'))
            $req_month='2016-08-17';
            
            if(strtotime($req_month)<strtotime($joined_date) && $joined_date!='0000-00-00')
            $req_month=$joined_date;
             
            $att_from_date=strtotime($req_month);
            $att_to_date=strtotime(date('Y-m-d'));

            $att_current_date=date('Y-m-d',$att_from_date);
            $counter=0;
            $previous_attendance_status='';
            $att_satus=array();
            $att_defaulter=array();
            $working_day=array();
            $last_working_day=date('Y-m-d',strtotime('-'.$late_permission['defaulter_apply'].' day'));
            for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
            {
              $att_current_date=date('Y-m-d',$m);
              $attendance_status=getAttendance($st_id,$staff_id,$att_current_date,$late_permission);

              $pflag=array();
              $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='forenoon') AND status<=1"));
              if($row_l>0)
              {
                $pflag['m']=1;
                $attendance_status['m']='le';
              }
              $row_l=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request_more WHERE del=1 AND req_date='$att_current_date' AND staff_id='$st_id' AND (r_session='fullday' OR r_session='afternoon') AND status<=1"));
              if($row_l>0)
              {
                $pflag['e']=1;
                $attendance_status['e']='le';
              }
              $day_ftime=$attendance_status['time'][1];
              $day_ttime=$attendance_status['time'][2];
              if($day_ftime && $day_ttime)
              {
              $day_from_time=$day_to_time=0;
              if($day_ftime)
              $day_from_time=t_to_n($day_ftime);
              if($day_ttime)
              $day_to_time=t_to_n($day_ttime);
              $permission_att_status=array();
                $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date, to_date, status  FROM att_permission_request WHERE del=1 AND DATE(from_date)='$att_current_date' AND DATE(to_date)='$att_current_date' AND staff_id='$st_id'  AND status<=1");
                if(mysqli_num_rows($sql_l)>0)
                {
                 while(($row_1=mysqli_fetch_array($sql_l))){
                  $l_from_date=$row_1['from_date'];
                  $l_to_date=$row_1['to_date'];
                  $l_f_time=t_to_n(date('H:i:s',strtotime($l_from_date)));
                  $l_t_time=t_to_n(date('H:i:s',strtotime($l_to_date)));
                  if($day_from_time>0 && $day_to_time>0 && $day_from_time>=$l_f_time && $day_to_time<=$l_t_time)
                  {
                    $permission_att_status['m']='p';
                    $permission_att_status['e']='p';
                  }
                  else if($day_from_time>0 && $day_from_time>=$l_f_time && $day_from_time<=$l_t_time)
                  {
                    $permission_att_status['m']='p';
                  }
                  else if($day_to_time>0 && $day_to_time>=$l_f_time && $day_to_time<=$l_t_time)
                  {
                    $permission_att_status['e']='p';
                  }
                }
                }
                if($pflag['m']!=1 && $permission_att_status['m'])
                $attendance_status['m']='p';
                if($pflag['e']!=1 && $permission_att_status['e'])
                $attendance_status['e']='p';
              }

              if(strtolower($attendance_status['s'])!='h')
              {
                if($att_to_date!=$m)
                $working_day[]=$m;

                if(strtolower($attendance_status['m'])==$previous_attendance_status)
                {
                $att_satus['to']['date']=$att_current_date;
                $att_satus['to']['session']='FN';
                }
                else {
                  $att_defaulter[]=$att_satus;
                  //$aresult=callDefaulters($st_id,$staff_id,$att_satus,$counter);
                  //$counter=$aresult[0];
                  //$attendance_details.=$aresult[1];
                  $previous_attendance_status=strtolower($attendance_status['m']);
                  $att_satus['from']['date']=$att_current_date;
                  $att_satus['from']['session']='FN';
                  $att_satus['type']=$previous_attendance_status;

                  $att_satus['to']['date']=$att_current_date;
                  $att_satus['to']['session']='FN';
                }
                if(strtolower($attendance_status['e'])==$previous_attendance_status)
                {
                $att_satus['to']['date']=$att_current_date;
                $att_satus['to']['session']='AN';
                }
                else {
                  $att_defaulter[]=$att_satus;
                  //$aresult=callDefaulters($st_id,$staff_id,$att_satus,$counter);
                  //$counter=$aresult[0];
                  //$attendance_details.=$aresult[1];
                  $previous_attendance_status=strtolower($attendance_status['e']);
                  $att_satus['from']['date']=$att_current_date;
                  $att_satus['from']['session']='AN';
                  $att_satus['type']=$previous_attendance_status;

                  $att_satus['to']['date']=$att_current_date;
                  $att_satus['to']['session']='AN';
                }
              }

            }
            if(sizeof($working_day)>0){
            rsort($working_day);
            $lpday=$late_permission['defaulter_apply']-1;
            if($lpday>=0)
            $wdate=$working_day[$lpday];
            if($wdate)
            $last_working_day=date('Y-m-d',$wdate);
            }

            foreach($att_defaulter as $a_satus)
            {if(sizeof($a_satus)>1)
             {
              if(strtotime($a_satus['to']['date'])>=strtotime($last_working_day))
              {

                $aresult=callDefaulters($st_id,$staff_id,$a_satus,$counter);

                $counter=$aresult[0];
                $attendance_details.=$aresult[1];
              }
              }
            }
            /*$aresult=callDefaulters($st_id,$staff_id,$att_satus,$counter);
            $counter=$aresult[0];
            $attendance_details.=$aresult[1];*/
            $attendance_details.='</tbody></table> </div>
          </div>';
            }
           echo $attendance_details;
}
    function callDefaulters($st_id,$staff_id,$att_satus,$counter)
    {
      $opt_str=array('a'=>'Absent','la'=>'Late','pe'=>'Permission', 'p'=> 'Present');
    if($att_satus['type'] && $att_satus['type']!='p' && $att_satus['type']!='le'){
    $date_label='';
    $fdate=$att_satus['from']['date'];
    $tdate=$att_satus['to']['date'];
    $fsession=$att_satus['from']['session'];
    $tsession=$att_satus['to']['session'];
    $session_label='';
    if($fdate==$tdate)
    {
    $date_label=date('d-m-Y',strtotime($fdate));
    if($fsession==$tsession)
    $date_label.=' ('.$fsession.')';
    }
    else if($fdate!=$tdate)
    {
    $fsn=$tsn='';
    if($fsession=='AN') $fsn=' ('.$fsession.')';
    if($tsession=='FN') $asn=' ('.$tsession.')';

    $date_label=date('d-m-Y',strtotime($fdate)).$fsn.' to '.date('d-m-Y',strtotime($tdate)).$asn;
    }

      $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, status, leave_stype FROM att_defaulter WHERE del=1 AND staff_id='".$st_id."' AND from_date='".$fdate."'  AND to_date='".$tdate."' AND f_session='".$fsession."'AND leave_type='".$att_satus['type']."' AND status<=1 "));


      if($row_request[0]==''){
    $result='<tr >
    <td height="35">'.$date_label.' '.$session_label.'</td>
    <td>'.($opt_str[$att_satus['type']]?$opt_str[$att_satus['type']]:$att_satus['type']).'</td>
    <td></td>
    <td>
    <input type="hidden" name="f_date[]" value="'.$att_satus['from']['date'].'" />
    <input type="hidden" name="f_session[]" value="'.$att_satus['from']['session'].'" />
    <input type="hidden" name="t_date[]" value="'.$att_satus['to']['date'].'" />
    <input type="hidden" name="t_session[]" value="'.$att_satus['to']['session'].'" />
    <input type="hidden" name="leave_type[]" value="'.$att_satus['type'].'" />
    <button type="submit" name="submit" class="btn btn-lg btn-block btn-danger" value="'.$counter.'"><i class="uil uil-process  me-2"></i>  Go </button></td>
    </tr>';

    $counter++;
    }
    else if($row_request[0] && $row_request[1]==0){
    $result='<tr >
    <td height="35">'.$date_label.' '.$session_label.'</td>
    <td>'.($opt_str[$att_satus['type']]?$opt_str[$att_satus['type']]:$att_satus['type']).'</td>
    <td>Waiting for Approval'.(trim((string)$row_request[2])!==''?'<br>Requested: <strong>'.htmlspecialchars(trim((string)$row_request[2]), ENT_QUOTES, 'UTF-8').'</strong>':'').'</td>
    <td>
    <button type="button" name="submit" class="btn btn-lg btn-block btn-info"   value="'.$row_request[0].'"> <i class="uil uil-process  me-2"></i> Requested </button></td>
    </tr>';
    }


    }
    return array($counter,$result);
    }

        ?>



       <div class="col-sm-12" id="req_emsg"></div>
         </form>
           </div>


           <div class="col-sm-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt(1)" name="Submit" type="button" value="Print" style="display:none;"><i class="uil uil-print  me-2"></i> Print Receipt</button></div>


        </div>

      </div>
      </div>
      </div>
        <?PHP   echo $report ?>
         </div></div>
                </section>


                      </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>
 <div id="print_container" style="display:none;"></div>
 
   <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'];?> 
<script type="text/javascript" src="defaulter_request.js?v=2"></script>
<script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets();
 <?PHP  if($_POST['submit']!='') echo 'callDays();' ?>
});
<?PHP  if($_POST['submit']!='') echo 'callDays();' ?>
});
</script>
  </body>
</html>
