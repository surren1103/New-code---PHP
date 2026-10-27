<?PHP  
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include_once('../staff_attendance.php'); 
$sql_search="SELECT  att_category, id, staff_id FROM staff_profile_tb    WHERE del=1 AND  staff_id='$a_username' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') "; 
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search); 
$att_category=$row_search[0]; 
$st_id=$row_search[1];
$att_staff_id=$row_search[2];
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
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP     echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['datetime_picker']; ?>
    <style>
    .shide{ display:none; }
    .input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
.datepicker.dropdown-menu th, .datepicker.dropdown-menu td { padding: 10px;}
.datepicker.dropdown-menu{ font-size:23px; line-height:30px; }
.datepicker.dropdown-menu .datepicker-months td,
.datepicker.dropdown-menu .datepicker-years td
{ width: 350px;}
@media screen  {
#print_container{ display:none; }
}
.calendar{ width: 200px; }
.add-on, .add-on1{ margin-top:0px;  width:150px; float:left; }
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
		  <?PHP     echo $breadcrumb_details ?>
              <div class="row">
				<?PHP  
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP   echo $report; ?></div></div>

          <section class="card"><div class="col-sm-12">
   <div class="card-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group mt-3 ">
      <div class="row">

      <div class="col-sm-10 nopadding">
         <div class="col-sm-12" id="request_form" >
            <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >

<h4><?PHP   echo $menu_details[0] ?></h4>
          <div class="form-group mt-3 ">
          <label class="control-label col-sm-12">Permission Type</label>
          <div class="ropt col-sm-12">
          <input class="form-check-input" type="radio" name="permission_type" id="permission_type1" value="personal" onclick="callDays()" > <label  for="permission_type1">Personal</label>

          <input class="form-check-input" type="radio" name="permission_type" id="permission_type2" value="official" onclick="callDays()"  > <label  for="permission_type2">Official</label>
          </div>
          </div>

           <div class="form-group mt-3 " id="fromdate_ref">
           <label class="control-label col-sm-12" for="from_date" id="fromdate_txt">Permission Date</label>
           <div class="col-sm-8">
           <input class="form-control input-id calendar" id="from_date" name="from_date" type="text" required   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy" value="<?PHP   echo date('d-m-Y') ?>" />
           </div>
           </div>


           <div class="form-group" id="fromtime_ref">
            <label class="control-label col-sm-1 " for="from_time">From Time</label>
           <div id="from_time_picker" class="date col-sm-2">
     	        <input type="text" name="from_time" id="from_time" class="add-on form-control input-id" />
     	    </div>
          <label class="control-label col-sm-1" for="to_time">To Time</label>
       			<div id="to_time_picker" class="date col-sm-2">
       	        <input type="text" name="to_time" id="to_time" class="add-on form-control input-id" />
       	    </div>
            <div id="to_time_picker1" class="col-sm-5">
                <input type="text" name="to_time1" id="to_time1" readonly="true"  class="form-control input-id add-on1" />
       	    </div>
        </div>
</div>
         <div class="form-group" id="submit_ref">
         <div class="col-sm-12">
           <button class="btn btn-danger btn-lg btn-block" onclick="generate_lrequest()" name="Submit" type="button" value="Save"><i class="uil uil-database  me-2"></i> Submit</button>
         </div>
       </div>

       <div class="col-sm-12" id="req_emsg"></div>
         </form>
           </div>
           <div class="col-sm-12" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt(1)" name="Submit" type="button" value="Print" style="display:none;"><i class="uil uil-print  me-2"></i> Print Receipt</button></div>



        </div>

      </div>
      </div>
      </div>
        <?PHP    echo $report ?>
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
 
   <?PHP     echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['datetime_picker'];?>  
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
// Messages as Bootstrap 5 alerts: the staff portal loads Bootstrap 5.3, where an alert with the old "fade in" classes (no "show") is fully
// transparent - the acknowledgement was written to the page but could not be seen. text: fixed text only (no user data).
function req_alert(kind, text)
{
  return '<div class="alert alert-'+kind+' alert-dismissible fade show" role="alert">'+text+' <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
// Submit stays disabled while a request is being saved, and after a save until a permission type is chosen again
function req_submit_busy(on)
{
  var b=document.querySelector('#submit_ref button');
  if(b) b.disabled=on;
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
     req_submit_busy(true);
     document.getElementById("req_emsg").innerHTML = req_alert('info', 'Processing...');
   $.ajax({
     type: "POST",
     url: "permission_request_more.php",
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
          //print_receipt(0);
          // the server answers 1 only after the permission row was actually inserted (permission_request_more.php)
          document.getElementById("req_emsg").innerHTML = req_alert('success', 'Request raised successfully.');
          }
          else {
          document.getElementById("req_emsg").innerHTML = response_arr[1];
          setTimeout(function(){ req_submit_busy(false); }, 800);
          }
        },
      error:function(xhr)
        {
          var parts=(xhr.responseText||'').split( "^^^^^" );
          document.getElementById("req_emsg").innerHTML = parts.length>1 ? parts[1] : req_alert('danger', 'Could not submit the request. Please reload the page and try again.');
          setTimeout(function(){ req_submit_busy(false); }, 800);
        }
  });
 }
 else {
   document.getElementById("req_emsg").innerHTML=req_alert('danger', 'Please fill all fields...');
 }
 }


 $(document).ready(function() {
$('#from_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0, startDate: '<?PHP   echo $start_aday ?>', endDate: '<?PHP   echo date('d-m-Y',strtotime($lr_start.' +'.$late_permission['leave_apply'].' day'));?>'  <?PHP   echo $holiday_list ?>});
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
   if(permission_type[0].checked==true || permission_type[1].checked==true) req_submit_busy(false);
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
