<?PHP
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}$a_username=$_SESSION['suclgusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
// include_once('config.php');
// include_once('log.php');
// include_once('menu_widget.php');
include('widget.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
// $menu_details=menu_widget("stu_leave_request.php");
// $st_id=$_SESSION['current_staffid'];
$reg_no=$_SESSION['suclgusername_login'];
$session_id=$_SESSION['current_session'];
// $sql_search="SELECT   A.course_id, C.course_name, C.course_duration,A.id FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  WHERE A.del=1 AND  A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1  ";
$sql_search="SELECT   A.course_id, C.course_name, C.course_duration,A.id FROM student_profile_tb AS A  INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  WHERE A.del=1 AND  A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND C.del=1  ";
// echo $sql_search;
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$att_category=$row_search[0];
$att_course_type=$row_search[1];
$bs_course_duration=$row_search[2];
$st_id=$row_search[3];


// $sql_search="SELECT    C.course_name FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  WHERE A.del=1 AND  A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND C.del=1  ";
// // echo $sql_search;
// $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
// $row_search=mysqli_fetch_array($result_search);
// $att_course_type1=$row_search[0];

// $att_course_type=$att_course_type?$att_course_type:$att_course_type1;

$sql_cat='SELECT * FROM stu_leave_setup_tb WHERE del=1 AND course_type="'.$att_course_type.'"';
$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
$rows_cat = mysqli_fetch_array($result_cat);
$leave_apply_limit=$rows_cat['leave_apply_days']+0;
$od_list=explode(',',$rows_cat['od_type']);

// echo $sql_cat;




$current_date=$lr_start=date('d-m-Y');
$next_date=date('d-m-Y',strtotime('+1 day'));
$lr_start=$next_date;

///////////////////Get Working or Holiday/////////////////////
$start_aday='';
$start_nday='';
$att_from_date=strtotime($lr_start);
$att_to_date=strtotime(date('d-m-Y',strtotime($lr_start.' +'.$leave_apply_limit.' day')));
$att_current_date=date('Y-m-d',$att_from_date);
$holiday_list='';
$att_course_str=$att_course_type;
if($att_course_str=='U.G'){
$sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_academic_tb WHERE del=1 AND  s_id='$st_id' AND current_year='$bs_course_duration' AND course_id='$att_category'");
if(mysqli_num_rows($sql_ac)>0) $att_course_str='Int'; 
}

for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
{
  $att_current_date=date('Y-m-d',$m);
  $sql_work=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, academic_events, course_type FROM  academic_calender_tb where academic_date='$att_current_date' AND del=1  "));
  $academic_events =$sql_work['academic_events']; 
  $academic_class_list=$sql_work['course_type'];
  $academic_class_array=explode(',,,',$academic_class_list);
  $class_contain=0;
  if($academic_class_list=='' || in_array($att_course_str,$academic_class_array)==true)
  $class_contain=1; 
  $academic_events=strtolower(substr($academic_events,0,7)); 
  if(($academic_events=='working' && $class_contain==0) ||  ($academic_events=='holiday' && $class_contain==1)|| $sql_work['id']=='')
  $holiday_list.="'".date('d-m-Y',$m)."', ";
  else if($start_aday=='')
  $start_aday=date('d-m-Y',$m);
  if($start_nday=='' && date('d-m-Y',$m)!=$current_date)
  $start_nday=date('d-m-Y',$m);
}
if($start_aday=='')
$start_aday=$lr_start;
if($start_nday=='')
$start_nday=$next_date;
if($holiday_list)
$holiday_list=", datesDisabled: [".substr($holiday_list,0,-2)."]";


?>
<!DOCTYPE html>
<html lang="en" >
<head>

<meta name="viewport" content="width=device-width, initial-scale=1.0">
   <?PHP    echo $basic_style_details_array['basic']
   .$basic_style_details_array['date_picker'];?>
<style></style>
</head>
<body>
  <div id="hidden_print">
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
			   <!-- Popup message-->
   

      <div class="col-xs-12">
    <section class="panel"><div class="col-xs-12">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group ">
      <div class="row">

      <div class="col-xs-10 nopadding">
         <div class="col-xs-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
<h4></h4>

             <div class="form-group ">
           <label class="control-label col-xs-12">Leave</label>
           <div class="ropt col-xs-12">
            <input type="radio" name="leave_types" id="leave_types1" value="Personal" onclick="setfromtodate()" > <label  for="leave_types1">Personal</label>

            <input type="radio" name="leave_types" id="leave_types2" value="OD" onclick="setfromtodate()"  > <label  for="leave_types2">OD</label>
           </div>
         </div>
         <div class="form-group" id="odtype_ref">
       <label class="control-label col-xs-12">OD For</label>
       <div class="ropt col-xs-12">
         <?PHP
         $odt_count=0;
            foreach($od_list as $od_type)
            {
              $od_type=trim($od_type);
              if($od_type){
              echo '<input type="radio" name="od_types" id="od_types'.$odt_count.'" value="'.$od_type.'" onclick="setfromtodate()" > <label  for="od_types'.$odt_count.'">'.$od_type.'</label>';
              $odt_count++;
              }
            }
         ?>
         <input type="hidden" id="odt_count" value="<?PHP echo $odt_count ?>" />
       </div>
     </div>
        <div class="form-group " id="leaveday_ref">
           <label class="control-label col-xs-12">Leave Day(s)</label>
           <div class="ropt col-xs-12">
            <input type="radio" name="leave_day" id="leave_day1" value="lessone" onclick="setfromtodate()" > <label  for="leave_day1">Fullday (or) Halfday</label>

            <input type="radio" name="leave_day" id="leave_day2" value="moreone" onclick="setfromtodate()"  > <label  for="leave_day2">More than one days</label>
           </div>
         </div>

         <div class="form-group" id="dategp_ref">
           <div class="col-xs-5 nopadding" id="fromdate_ref">
           <label class="control-label col-xs-12" for="from_date" id="fromdate_txt">From Date</label>
           <div class="col-xs-12">
           <input class="form-control input-id calendar" id="from_date" name="from_date" type="text" required   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy" value="<?PHP echo $lr_start ?>" />
           </div>
           </div>
           <div class="col-xs-5 nopadding" id="todate_ref">
           <label class="control-label col-xs-12 " for="to_date">To Date</label>
           <div class="col-xs-12">
           <input class="form-control input-id calendar" id="to_date" name="to_date" type="text" required   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy"  />
           </div></div>
           </div>





           <div class="form-group" id="session_ref">
           <label class="control-label col-xs-12 ">Sessions</label>

           <div class="ropt col-xs-12"><span id="msession">
            <input type="radio" name="leave_session" id="leave_session1" value="fullday" checked> <label  for="leave_session1">Fullday</label>

            <input type="radio" name="leave_session" id="leave_session2" value="forenoon"> <label  for="leave_session2">Forenoon</label></span>

            <input type="radio" name="leave_session" id="leave_session3" value="afternoon"> <label  for="leave_session3">Afternoon</label>
           </div>
           </div>

           <div id="leavetype_ref">


             </div>
                    <div class="col-xs-12" id="req_emsg"></div>
         <div class="form-group " id="submit_ref">
         <div class="col-xs-12">
           <button class="btn btn-danger btn-lg btn-block" onclick="generate_lrequest()" name="Submit" type="button" value="Save">Submit</button>
         </div>
       </div>

         </form>
           </div>
           <div class="col-xs-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt(1)" name="Submit" type="button" value="Print" style="display:none;">Print Receipt</button></div>



        </div>

      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div></div>
                </section></div>

    </aside>
    
    </div>
    </section>
    </section>

</section>
  
</div>
  <div id="print_container"></div>
  <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?> 
<script type="text/javascript" src="stu_leave_request.js?v=3"></script>
<script>

function setfromtodate() {
$( '#from_date' ).datepicker( "remove" );
$( '#to_date' ).datepicker( "remove" );
if(document.getElementById('leave_day2').checked==true){
$("#from_date").val('<?PHP echo $start_nday ?>');
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: '<?PHP echo $start_nday ?>', endDate: '<?PHP echo date('d-m-Y',strtotime($lr_start.' +'.($leave_apply_limit-1).' day')); ?>' <?PHP echo $holiday_list ?>});
$('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: npdate('<?PHP echo $start_nday ?>','n'), endDate: '<?PHP echo date('d-m-Y',strtotime($lr_start.' +'.$leave_apply_limit.' day')); ?>' <?PHP echo $holiday_list ?>});
$('#from_date').change(function() {var fdt=$('#from_date').val();if(fdt){$('#to_date').datepicker('remove');$('#to_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1, autoclose: 1, todayHighlight: 0, startView: 0, minDate: 1, startDate: npdate(fdt,'n'), endDate: '<?PHP echo date('d-m-Y',strtotime($lr_start.' +'.$leave_apply_limit.' day')); ?>' <?PHP echo $holiday_list ?> });}});
$('#to_date').change(function() {var fdt=$('#to_date').val();if(fdt){$('#from_date').datepicker('remove');$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: '<?PHP echo $start_nday ?>', endDate: npdate(fdt,'p') <?PHP echo $holiday_list ?> });}});
}
else {
$("#from_date").val('<?PHP echo $start_aday ?>');
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: '<?PHP echo $start_aday ?>', endDate: '<?PHP echo date('d-m-Y',strtotime($lr_start.' +'.$leave_apply_limit.' day')); ?>' <?PHP echo $holiday_list ?>});
}
callDays();
 };
</script>
</body>
</html>
