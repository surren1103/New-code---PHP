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
//$menu_details=menu_widget("stu_permission_request.php");

$reg_no=$_SESSION['suclgusername_login'];
$session_id=$_SESSION['current_session'];
$sql_search="SELECT   A.course_id, A.register_no, C.course_name, C.course_duration,A.id FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1";
//echo $sql_search;
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$att_category=$row_search[0];
$staff_id=$row_search[1];
$att_course_type=$row_search[2];
$bs_course_duration=$row_search[3];
$st_id=$row_search[4];


include_once('student_attendance.php');
///////////////////Get Attendance Setup///////////////////// 
    
 if($att_course_type=='P.G'){
    $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
    $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    $row_c_academic=mysqli_fetch_array($result_c_academic); 
    $ac_year=$row_c_academic['pg_academic_year'];  
     
    $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$st_id'   AND course_id='$att_category' AND academic_year='$ac_year'");
    $row_ac=mysqli_fetch_array($sql_ac); 
    $ua_current_year=$row_ac['current_year'];
    $ua_academic_type=$row_ac['academic_batch'];
    $ac_year=$row_ac['academic_year']; 
     
    $row_btch=array('course_id' => $att_category,
        'academic_year' => $ac_year,
        'current_year' => $ua_current_year,
        'academic_type' => $ua_academic_type ); 
 }  
 else
$row_btch=getIBatch($staff_id);

$sql_cat='SELECT * FROM stu_leave_setup_tb WHERE del=1 AND course_type="'.$att_course_type.'"';
$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
$rows_cat = mysqli_fetch_array($result_cat);
$leave_apply_limit=$rows_cat['leave_apply_days']+0;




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
  if(($academic_events=='working' && $class_contain==0) ||  ($academic_events=='holiday' && $class_contain==1) || $sql_work['id']=='')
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
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
 <?PHP    echo $basic_style_details_array['basic']
   .$basic_style_details_array['date_picker'].$basic_style_details_array['datetime_picker'];?>
   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?> 
   <link rel="stylesheet" type="text/css" href="../attendance/assets/datetimepicker/datetimepicker.min.css" media="screen">
<script type="text/javascript" src="../attendance/assets/datetimepicker/datetimepicker.min.js"></script>
<style>
.shide{ display:none; }
    .input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
@media screen  {
#print_container{ display:none; }
}
.calendar{ width: 200px; }
.add-on, .add-on1{ margin-top:0px;  width:150px; float:left; }
</style>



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
    <section class="panel">
          <div class="col-xs-12">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group ">
      <div class="row">
      <div class="col-xs-8 nopadding">
         <div class="col-xs-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


          <div class="form-group ">
          <label class="control-label col-xs-12">Permission Type</label>
          <div class="ropt col-xs-12">
          <input type="radio" name="permission_type" id="permission_type1" value="personal" onclick="callDays()" > <label  for="permission_type1">Personal</label>

          <input type="radio" name="permission_type" id="permission_type2" value="official" onclick="callDays()"  > <label  for="permission_type2">Official</label>
          </div>
          </div>

           <div class="form-group " id="fromdate_ref">
           <label class="control-label col-xs-12" for="from_date" id="fromdate_txt">Permission Date</label>
           <div class="col-xs-8">
           <input class="form-control input-id calendar" id="from_date" name="from_date" type="text" required   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy" value="<?PHP echo date('d-m-Y') ?>" />
           </div>
           </div>


           <div class="form-group" id="fromtime_ref">
            <label class="control-label col-xs-1 " for="from_time">From Time</label>
           <div id="from_time_picker" class="date col-xs-5">
     	        <input type="text" name="from_time" id="from_time" class="add-on form-control input-id" />
     	    </div>
          <label class="control-label col-xs-1" for="to_time">To Time</label>
       			<div id="to_time_picker" class="date col-xs-5">
       	        <input type="text" name="to_time" id="to_time" class="add-on form-control input-id" />
       	    </div>
            <div id="to_time_picker1" class="col-xs-5">
                <input type="text" name="to_time1" id="to_time1" readonly="true"  class="form-control input-id" />
       	    </div>
        </div>

         <div class="form-group" id="submit_ref">
         <div class="col-xs-12">
           <button class="btn btn-danger btn-lg btn-block" onclick="generate_lrequest()" name="Submit" type="button" value="Save">Submit</button>
         </div>
       </div>

       <div class="col-xs-12" id="req_emsg"></div>
         </form>
           </div>
           <div class="col-xs-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt(1)" name="Submit" type="button" value="Print" style="display:none;">Print Receipt</button></div>


        </div>
      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div></div>
                </section>
          </div>
    




  </section>
</div>
  <div id="print_container"></div>
    
  <script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets()
});
$("input").on('click, change', function(event) {
  callInputValidation()
});
callDays();
});
function formResets()
{
  document.getElementById("print_btn").style.display='none';
  $("#signupForm").trigger('reset');
  callDays();
}



 function generate_lrequest() {
  document.getElementById("req_emsg").innerHTML = '';
  document.getElementById("print_btn").style.display='none';
   var permission_type_list=document.getElementsByName("permission_type");
   var from_date=document.getElementById("from_date").value;
   var from_time=document.getElementById("from_time").value;
   var to_time=document.getElementById("to_time").value;
   var permission_type='';
   for(var i=0; i<permission_type_list.length;i++)
   {
     if(permission_type_list[i].checked==true)
     permission_type=permission_type_list[i].value;
   }

   if(from_date && from_time && to_time && permission_type)
   {
     dataString="permission_type="+permission_type+"&fdate="+from_date+"&ftime="+from_time+"&ttime="+to_time+"&flag=1";
     document.getElementById("req_emsg").innerHTML = '';
   $.ajax({
     type: "POST",
     url: "stu_permission_request_more.php",
     data: dataString,
      cache:false,
      async: false,
      success:function(response_text)
        {
          var response_arr=response_text.split( "^^^^^" );
          if(response_arr[0]==1)
          {
         //document.getElementById("print_container").innerHTML = response_arr[1];
          document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Your Permission Request submitted successfully</div>';

          //document.getElementById("print_btn").style.display='block';
          //document.getElementById("submit_ref").style.display='none';
          //document.getElementById("request_form").style.display='none';
          formResets();
          //print_receipt(0);
          }
          else {
          document.getElementById("req_emsg").innerHTML = response_arr[1];
          }
        }
  });
 }
 else {
   document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Please fill all fields... </div>';
 }
 }


 $(document).ready(function() {
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0, startDate: '<?PHP echo $start_aday ?>', endDate: '<?PHP echo date('d-m-Y',strtotime($lr_start.' +'.$leave_apply_limit.' day'));?>'  <?PHP echo $holiday_list ?>});
$("#from_time_picker").datetimepicker({pickDate: false, pick12HourFormat: true, pickSeconds: false, format: "HH:mm PP"}).on('changeDate', function(ev){callInputValidation()});
$("#to_time_picker").datetimepicker({pickDate: false, pick12HourFormat: true, pickSeconds: false, format: "HH:mm PP"});

 });

 function print_receipt(id)
 {
  if(id==0)
  setTimeout("print_receipt(1)",3000)
  else
  window.print();
 }
 function callInputValidation()
 {
   var permission_type=document.getElementsByName('permission_type');
   if(permission_type[0].checked==true)
   {
     var from_date=document.getElementById("from_date").value;
     var from_time=document.getElementById("from_time").value;
     if(from_date && from_time)
     {
       var split1=from_time.split(" ");
       var split2=split1[0].split(":");
       var time_str=(split2[0]*60*60)+(split2[1]*60)+(60*60);
       if(split1[1]=="PM" && split2[0]<12)
       time_str+=(12*60*60);
       var hrs=Math.floor(time_str/(60*60));
       var mins=Math.floor((time_str- (hrs*60*60))/60);
       var ampm="AM";
       if(hrs<24)
       {
       if(hrs>=12)
        ampm="PM";
       if(hrs>12) 
        hrs=hrs-12; 
       var pad = function(val) { var str = val.toString(); return (str.length < 2) ? "0" + str : str};
       var totime=pad(hrs)+":"+pad(mins)+" "+ampm;
       document.getElementById("to_time").value=totime;
       document.getElementById("to_time1").value=totime;
     }
     else {
     document.getElementById("from_time").value='';
     }
     }
   }
 }

 function callDays()
 {
   var permission_type=document.getElementsByName('permission_type');
   if(permission_type[0].checked==true)
   {
     document.getElementById("fromdate_ref").style.display='block';
     document.getElementById("fromtime_ref").style.display='block';
     document.getElementById("submit_ref").style.display='block';
     document.getElementById("to_time_picker").style.display='none';
     document.getElementById("to_time_picker1").style.display='block';

   }
   else if(permission_type[1].checked==true) {
     document.getElementById("fromdate_ref").style.display='block';
     document.getElementById("fromtime_ref").style.display='block';
     document.getElementById("submit_ref").style.display='block';
     document.getElementById("to_time_picker").style.display='block';
     document.getElementById("to_time_picker1").style.display='none';
   }
   else {
     document.getElementById("fromdate_ref").style.display='none';
     document.getElementById("fromtime_ref").style.display='none';
     document.getElementById("submit_ref").style.display='none';
     document.getElementById("to_time_picker").style.display='none';
     document.getElementById("to_time_picker1").style.display='block';
   }

   document.getElementById("from_date").value="";
   document.getElementById("from_time").value="";
   document.getElementById("to_time").value="";
   document.getElementById("to_time1").value="";
 }

</script>
</body>
</html>
