<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('../staff_attendance.php'); 
$sql_search="SELECT  att_category, id, staff_id FROM staff_profile_tb    WHERE del=1 AND  staff_id='$a_username' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')   "; 
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search); 
$att_category=$row_search[0]; 
$st_id=$row_search[1];
//echo "Staff".$st_id;
$att_staff_id=$row_search[2];
$late_permission=getLPTime($att_category);
$od_list=explode(',',$late_permission['od_type']);
 

$staff_attendance_time=getAttendanceTime($st_id,$att_staff_id,date('Y-m-d'),$late_permission);
$ctime=t_to_n(date('H:i:s'));
$morning_start=$staff_attendance_time[0];
$evening_start=$staff_attendance_time[2];
$evening_end=$staff_attendance_time[3];
$current_date=$lr_start=date('d-m-Y');
$next_date=date('d-m-Y',strtotime('+1 day'));
if($evening_start<$ctime)
$lr_start=$next_date;
$morning_hidden=0;
if($current_date==$lr_start  && $morning_start<=$ctime)
$morning_hidden=1;

///////////////////Get Working or Holiday/////////////////////
$start_aday='';
$start_nday='';
$att_from_date=strtotime($lr_start);
$att_to_date=strtotime(date('d-m-Y',strtotime($lr_start.' +'.$late_permission['leave_apply'].' day')));
$att_current_date=date('Y-m-d',$att_from_date);
$holiday_list='';
for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
{
  $att_current_date=date('Y-m-d',$m);
  $att_result=getAttendanceTime($st_id,$att_staff_id,$att_current_date,$late_permission); 
  if(strtolower($att_result[4])!='w')
  $holiday_list.="'".date('d-m-Y',$m)."', ";
  else if($start_aday==''){
  $start_aday=date('d-m-Y',$m);
  if($start_nday=='' && date('d-m-Y',$m)!=$current_date)
  $start_nday=date('d-m-Y',$m);
  }
}
if($start_aday=='')
$start_aday=$lr_start;
if($start_nday=='')
$start_nday=$next_date;
if($holiday_list)
$holiday_list=", datesDisabled: [".substr($holiday_list,0,-2)."]";

 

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

          <section class="card"><div class="col-sm-12">
   <div class="card-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group mt-3  ">
      <div class="row">

      <div class="col-sm-10 nopadding">
         <div class="col-sm-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
<h4><?PHP  echo $menu_details[0] ?></h4>

             <div class="form-group mt-3  ">
           <label class="control-label col-sm-12">Leave</label>
           <div class="ropt col-sm-12">
            <input class="form-check-input" type="radio" name="leave_types" id="leave_types1" value="Personal" onclick="setfromtodate()" > <label  for="leave_types1">Personal</label>

            <input class="form-check-input" type="radio" name="leave_types" id="leave_types2" value="OD" onclick="setfromtodate()"  > <label  for="leave_types2">OD</label>

            <input class="form-check-input" type="radio" name="leave_types" id="leave_types3" value="OFF" onclick="setfromtodate()"  > <label  for="leave_types3">OFF</label>
            <p>Reason<br>
<textarea name="leave_reason" id="leave_reason" style="width: 80%;" ></textarea></p>
            
           </div>
         </div>
       <div class="form-group mt-3 " id="odtype_ref">
       <label class="control-label col-sm-12">OD For</label>
       <div class="ropt col-sm-12">
         <?PHP 
         $odt_count=0;
         if(trim($late_permission['od_type'])!='')
         {
            foreach($od_list as $od_type)
            {
              $od_type=trim($od_type);
              if($od_type){
              echo '<input class="form-check-input" type="radio" name="od_types" id="od_types'.$odt_count.'" value="'.$od_type.'" onclick="setfromtodate()" > <label  for="od_types'.$odt_count.'">'.$od_type.'</label>';
              $odt_count++;
              }
            }
         }
         ?>
         <input type="hidden" id="odt_count" value="<?PHP  echo $odt_count ?>" />
       </div>
     </div>
        <div class="form-group mt-3  " id="leaveday_ref">
           <label class="control-label col-sm-12">Leave Day(s)</label>
           <div class="ropt col-sm-12">
            <input class="form-check-input" type="radio" name="leave_day" id="leave_day1" value="lessone" onclick="setfromtodate()" > <label  for="leave_day1">Fullday (or) Halfday</label>

            <input class="form-check-input" type="radio" name="leave_day" id="leave_day2" value="moreone" onclick="setfromtodate()"  > <label  for="leave_day2">More than one days</label>
           </div>
         </div>

         <div class="form-group mt-3 " id="dategp_ref">
           <div class="col-sm-3 nopadding" id="fromdate_ref">
           <label class="control-label col-sm-12" for="from_date" id="fromdate_txt">From Date</label>
           <div class="col-sm-12">
           <input class="form-control input-id calendar" id="from_date" name="from_date" type="text" required   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy" value="<?PHP  echo $lr_start ?>" />
           </div>
           </div>
           <div class="col-sm-3 nopadding" id="todate_ref">
           <label class="control-label col-sm-12 " for="to_date">To Date</label>
           <div class="col-sm-12">
           <input class="form-control input-id calendar" id="to_date" name="to_date" type="text" required   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy"  />
           </div></div>
           </div>





           <div class="form-group mt-3 " id="session_ref">
           <label class="control-label col-sm-12 ">Sessions</label>

           <div class="ropt col-sm-12"><span id="msession">
            <input class="form-check-input" type="radio" name="leave_session" id="leave_session1" value="fullday" checked> <label  for="leave_session1">Fullday</label>

            <input class="form-check-input" type="radio" name="leave_session" id="leave_session2" value="forenoon"> <label  for="leave_session2">Forenoon</label>

            <input class="form-check-input" type="radio" name="leave_session" id="leave_session3" value="afternoon"> <label  for="leave_session3">Afternoon</label></span>
           </div>
           </div>

           <div  class="row" id="leavetype_ref">


             </div>
          <div class="col-sm-12" id="req_emsg"></div>
         <div class="form-group mt-3  " id="submit_ref">
         <div class="col-sm-12">
           <button class="btn btn-danger btn-lg btn-block" onclick="generate_lrequest()" name="Submit" type="button" value="Save"><i class="uil uil-database  me-2"></i> Submit</button>
         </div>
       </div>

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
<script type="text/javascript" src="leave_request.js?v=1"></script>
<script>

function setfromtodate() {
$( '#from_date' ).datepicker( "remove" );
$( '#to_date' ).datepicker( "remove" );
if(document.getElementById('leave_day2').checked==true){
$("#from_date").val('<?PHP  echo $start_nday ?>');
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: '<?PHP  echo $start_nday ?>', endDate: '<?PHP  echo date('d-m-Y',strtotime($lr_start.' +'.($late_permission['leave_apply']-1).' day')); ?>' <?PHP  echo $holiday_list ?>});
$('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: npdate('<?PHP  echo $start_nday ?>','n'), endDate: '<?PHP  echo date('d-m-Y',strtotime($lr_start.' +'.$late_permission['leave_apply'].' day')); ?>' <?PHP  echo $holiday_list ?>});
$('#from_date').change(function() {var fdt=$('#from_date').val();if(fdt){$('#to_date').datepicker('remove');$('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1, autoclose: 1, todayHighlight: 0, startView: 0, minDate: 1, startDate: npdate(fdt,'n'), endDate: '<?PHP  echo date('d-m-Y',strtotime($lr_start.' +'.$late_permission['leave_apply'].' day')); ?>' <?PHP  echo $holiday_list ?> });}});
$('#to_date').change(function() {var fdt=$('#to_date').val();if(fdt){$('#from_date').datepicker('remove');$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: '<?PHP  echo $start_nday ?>', endDate: npdate(fdt,'p') <?PHP  echo $holiday_list ?> });}});
}
else {
$("#from_date").val('<?PHP  echo $start_aday ?>');
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: '<?PHP  echo $start_aday ?>', endDate: '<?PHP  echo date('d-m-Y',strtotime($lr_start.' +'.$late_permission['leave_apply'].' day')); ?>' <?PHP  echo $holiday_list ?>});
}
callDays();
 };

 $(document).ready(function(){
 $("#clear_btn").on('click', function(event) {
   formResets()
 });
 $("input").on('click, change', function(event) {
   var currentdate='<?PHP  echo $current_date ?>', mhidden='<?PHP  echo $morning_hidden ?>';
   var from_date=$("#from_date").val();
   $("#msession").css('display','block');
   if(from_date==currentdate && mhidden==1)
   $("#msession").css('display','none');
   callformValidation()
 });
 callDays();
 });
</script>
  </body>
</html>
