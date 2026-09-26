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
// $menu_details=menu_widget("hostel_out_pass_request_v2.php");
// $st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
$reg_no=$_SESSION['suclgusername_login'];
//$sql_search="SELECT   A.course_id, C.course_name, C.course_duration, A.student_gender,A.id FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  WHERE A.del=1 AND A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1  ";
$sql_search="SELECT   A.course_id, C.course_name, C.course_duration,A.id FROM student_profile_tb AS A  INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  WHERE A.del=1 AND  A.register_no='$reg_no' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND C.del=1  ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$att_category=$row_search[0];
$att_course_type=$row_search[1];
$bs_course_duration=$row_search[2];
$st_id=$row_search[3];




$current_date=$lr_start=date('d-m-Y H:i');
$current_date_display=date('d-m-Y');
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
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?PHP    echo $basic_style_details_array['basic'];
   ?>
   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'] ?> 

<link rel="stylesheet" type="text/css" href="../hostel/css/receipt.css?v=3" media="print"/>


<link rel="stylesheet" type="text/css" href="../hostel/assets/bootstrap-datepicker/css/datepicker.css" />
<script type="text/javascript" src="../hostel/assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script> 

<link rel="stylesheet" type="text/css" href="../hostel/assets/datetimepicker/datetimepicker.min.css" media="screen"/>
<script type="text/javascript" src="../hostel/assets/datetimepicker/datetimepicker.min.js"></script>

<script type="text/javascript" src="hostel_out_pass_request_v2.js?v=3"></script>
<script type="text/javascript" src="../hostel/moment.js"></script>
<style>
.input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
.datepicker.dropdown-menu th, .datepicker.dropdown-menu td { padding: 10px;}
.datepicker.dropdown-menu{ font-size:23px; line-height:30px; }
.datepicker.dropdown-menu .datepicker-months td,
.datepicker.dropdown-menu .datepicker-years td
{ width: 350px;}
@media screen  {
#print_container{ display:none; }
}
.ropt{ padding-bottom:15px;}
.ropt label {
 display: inline-block;
 cursor: pointer;
 position: relative;
 padding-left: 35px;
 margin-right: 25px;
 font-size: 21px;
 font-weight:normal;
 color: #999;
}
.ropt input[type=radio] {display: none;}
.ropt label:before {
 content: "";
 display: inline-block;
 width: 25px;
 height: 25px;
 margin-right: 30px;
 position: absolute;
 left: 0;
 bottom: 1px;
 background-color: #999;
 box-shadow: inset 0px 2px 3px 0px rgba(0, 0, 0, .3), 0px 1px 0px 0px rgba(255, 255, 255, .8);
}
.ropt label:before { border-radius: 12px;}
.ropt input[type=radio]:checked + label:before {
	 content: "\2022";
	 color: #f0f0f3;
	 font-size: 40px;
	 text-align: center;
	 line-height: 24px;
}
#msession{ float:left; }
.calendar{
width:260px!important;
}

.add-on{
    float: right;
  margin-right: 0px;
  margin-top: 0px;
  padding: 0px;
  text-align: center;
  background: white;
}

</style>

<script>

$(function() {

  $('.calendar').datepicker({
	format: "dd-mm-yyyy",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 0,
		forceParse: 0
    });

	$("#from_time_picker").datetimepicker({pickDate: false, pick12HourFormat: true, pickSeconds: false, format: "HH:mm PP"}).on('changeDate', function(ev){callInputValidation()});
$("#to_time_picker").datetimepicker({pickDate: false, pick12HourFormat: true, pickSeconds: false, format: "HH:mm PP"}).on('changeDate', function(ev){callInputValidation()});
   

    $('#from_date').datepicker({
	format: "dd-mm-yyyy",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 0,
		forceParse: 0
    });
	 callInputValidation();
	
 });
 
 function diff_hours(dt2, dt1) 
 {

  var diff =(dt2.getTime() - dt1.getTime()) / 1000;
  diff /= (60 * 60);
  return Math.abs(Math.round(diff));
  
 }
function convert12to24hr(from_time){
var time = from_time;
var hours = Number(time.match(/^(\d+)/)[1]);
var minutes = Number(time.match(/:(\d+)/)[1]);
var seconds = Number(time.match(/:(\d+)/)[1]);
var AMPM = time.match(/\s(.*)$/)[1];
if(AMPM == "PM" && hours<12) hours = hours+12;
if(AMPM == "AM" && hours==12) hours = hours-12;
var sHours = hours.toString();
var sMinutes = minutes.toString();
var sSeconds = seconds.toString();
if(hours<10) sHours = "0" + sHours;
if(minutes<10) sMinutes = "0" + sMinutes;
if(seconds<10) sSeconds = "0" + sSeconds;
var time_24hr=sHours + ":" + sMinutes+ ":" + "00";
return time_24hr;
}

function callInputValidation()
   {
 
     var from_date=document.getElementById("from_date").value;
     var from_time=document.getElementById("from_time").value;
     var to_time=document.getElementById("to_time").value;
	   var student_gender=document.getElementById("hd_student_gender").value;

     if(from_date && from_time && to_time)
     {
	 
	 	  var from_diff =convertTime(from_time);
          var to_diff =convertTime(to_time);
	
	  if(student_gender=="female")
	  {
var ftime_diff=diffTime(from_date,from_diff);
var ttime_diff=diffTime(from_date,to_diff); 
}else{
var ftime_diff=diffMTime(from_date,from_diff);
var ttime_diff=diffMTime(from_date,to_diff); 
}
 /* Not exceed limit*/
	  if((ftime_diff==0) && (ttime_diff==0 ))
 {
document.getElementById("req_emsg").innerHTML="";

     var newDate = moment(from_date, "dd-mm-yyyy").format('LL');   
	 from_time1 = newDate+" "+convert12to24hr(from_time);
	 to_time1 = newDate+" "+convert12to24hr(to_time);
	
	 from_time2 = new Date(from_time1);
     to_time2 = new Date(to_time1);
	
	 /* Less than 08 hours*/
	 if(diff_hours(to_time2, from_time2)<=08){	 
	  document.getElementById("req_emsg").innerHTML="";

callformValidation();
 
	
	 }else{
	document.getElementById("to_time").value="";
	document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Time cannot be greater than 08 hours</div>'; 
	document.getElementById("leavetype_ref").innerHTML = '';	
    document.getElementById("submit_ref").style.display='none';
	}
	 }else{
  
	document.getElementById("to_time").value="";
	document.getElementById("leavetype_ref").innerHTML = '';	
	document.getElementById("submit_ref").style.display='none';
	 if(student_gender=="female")
	 document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Time cannot be greater than 08:00 PM</div>';
	 else
	 document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Time cannot be greater than 06:00 PM</div>';
 }
   
    }
   }
</script>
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
<h4><?PHP echo $menu_details[0] ?></h4>

<div class="col-xs-12" id="req_purpose">
			  
			  <div class="form-group ">
          <label class="control-label col-xs-12">Purpose</label>
          <div class="ropt col-xs-12">
		   <?PHP
            $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="HostelOutPass"  AND del!=0 ORDER BY category_order ASC');
			$n=0;
            while(($row_section=mysqli_fetch_array($sql_section))!=false)
           {
            $s_id=$row_section['id'];
            $category_name=$row_section['category_name'];
            $category_sname=$row_section['category_sname'];           
			echo '<input type="radio" name="purpose_type" id="purpose_type'.$n.'" value='.stripslashes($s_id).' > <label  for="purpose_type'.$n.'">'.stripslashes($category_name).'</label>';
			$n++;
           }
           ?>
         

          <input type="hidden" name="hd_student_gender" id="hd_student_gender" value="<?PHP echo $bs_student_gender; ?>"/>
          </div>
          </div>
			  
			  
			  </div>

         <div class="form-group" id="dategp_ref">
           <div class="col-xs-5 nopadding" id="fromdate_ref">
           <label class="control-label col-xs-12" for="from_date" id="fromdate_txt">Date</label>
           <div class="col-xs-8">
           <input class="form-control input-id calendar" id="from_date" name="from_date" type="text" required size="10"   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy" />
           </div>
           </div>  
           </div>
	  
           <div class="form-group" id="fromtime_ref">
            <label class="control-label col-xs-2 " for="from_time">From Time</label>
           <div id="from_time_picker" class="date col-xs-3">
     	        <input type="text" name="from_time" id="from_time" class="add-on form-control input-id" />
     	    </div>
          <label class="control-label col-xs-2" for="to_time">To Time</label>
       			<div id="to_time_picker" class="date col-xs-3">
       	        <input type="text" name="to_time" id="to_time"  class="add-on form-control input-id" />
				 </div>
           
        </div>
           <div id="leavetype_ref">


             </div>
			  
                    <div class="col-xs-12" id="req_emsg"></div>
         <div class="form-group " id="submit_ref">
         <div class="col-xs-12">
           <button class="btn btn-danger btn-lg btn-block" onClick="generate_lrequest()" name="Submit" type="button" value="Save">Submit</button>
         </div>
       </div>

         </form>
           </div>
           <div class="col-xs-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onClick="print_receipt(1)" name="Submit" type="button" value="Print" style="display:none;">Print Receipt</button></div>



        </div>

      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div></div>
                </section></div>

    </aside>
<?PHP echo $menu_details[3] ?>
</section>
 
</div>
  <div id="print_container"></div>
</body> 
</html>
