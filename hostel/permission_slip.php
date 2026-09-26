<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
include_once('menu_widget.php');
include_once('staff_attendance.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$menu_details=menu_widget("permission_slip.php");

$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
$sql_search="SELECT   A.att_category, A.staff_id FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$att_category=$row_search[0];
$att_staff_id=$row_search[1];
$late_permission=getLPTime($att_category);

$staff_attendance_time=getAttendanceTime($st_id,$att_staff_id,date('Y-m-d'),$late_permission);
$ctime=t_to_n(date('H:i:s'))+3600;
$evening_end=$staff_attendance_time[3];
$current_date=$lr_start=date('d-m-Y');
$next_date=date('d-m-Y',strtotime('+1 day'));
if($evening_end<$ctime)
$lr_start=$next_date;

///////////////////Get Working or Holiday/////////////////////
$start_aday='';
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
  else if($start_aday=='')
  $start_aday=date('d-m-Y',$m);
}
if($start_aday=='')
$start_aday=$lr_start;
if($holiday_list)
$holiday_list=", datesDisabled: [".substr($holiday_list,0,-2)."]";

?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css" media="screen"/>
<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>


<link rel="stylesheet" type="text/css" href="assets/datetimepicker/datetimepicker.min.css" media="screen"/>
<script type="text/javascript" src="assets/datetimepicker/datetimepicker.min.js"></script>

<link rel="stylesheet" type="text/css" href="css/receipt.css?v=3" media="print"/>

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
.ropt{ padding-bottom:10px;}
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
</style>
<script>
</script>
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
     url: "permission_slip_more.php",
     data: dataString,
      cache:false,
      async: false,
      success:function(response_text)
        {
          var response_arr=response_text.split( "^^^^^" );
          if(response_arr[0]==1)
          {
          document.getElementById("print_container").innerHTML = response_arr[1];
          //document.getElementById("print_btn").style.display='block';
          //document.getElementById("submit_ref").style.display='none';
          //document.getElementById("request_form").style.display='none';
          formResets();
          print_receipt(0);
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
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0, startDate: '<?PHP echo $start_aday ?>', endDate: '<?PHP echo date('d-m-Y',strtotime($lr_start.' +'.$late_permission['leave_apply'].' day'));?>'  <?PHP echo $holiday_list ?>});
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
</head>
<body>
  <div id="hidden_print">
  <section id="container" >
  <?PHP echo $menu_details[2] ?>

  <aside class="left-container">
    <?PHP
    if($menu_details[4])
    echo $menu_details[4]; ?>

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

<h4><?PHP echo $menu_details[0] ?></h4>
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

        <script>



        </script>

        </div>

      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div></div>
                </section>
          </div>
    </aside>

<?PHP echo $menu_details[3] ?>



  </section>
  <?PHP include('widget.php'); ?>
</div>
  <div id="print_container"></div>
</body>
</html>
