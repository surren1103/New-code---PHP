<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
include_once('menu_widget.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$menu_details=menu_widget("leave_request.php"); 

?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<link rel="stylesheet" type="text/css" href="css/receipt.css" media="print"/>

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

</style>
<script>
/*$(document).ready(function(){
$(document).on('click', function(event) {
document.getElementById('staff_id').focus();
});
});*/
</script>
<script>
  function call_clear()
{
document.getElementById("staff_id").value='';
document.getElementById("report_panel").innerHTML = '';
document.getElementById("req_emsg").innerHTML = '';
document.getElementById("print_container").innerHTML = '';
document.getElementById("request_form").style.display='none';
document.getElementById("print_btn").style.display='none';
document.getElementById("staff_id").disabled=false;
document.getElementById('staff_id').focus();
}


 function generate_lrequest() {
  var req_staff_id=document.getElementById("req_staff_id").value;
  var req_staff_img=document.getElementById("req_staff_img").value;
  var req_time=document.getElementById("req_time").value;
  document.getElementById("req_emsg").innerHTML = '';
  document.getElementById("print_btn").style.display='none';

 if(req_staff_id && req_staff_img && req_time)
 {
   var leave_day_list=document.getElementsByName("leave_day");
   var leave_session_list=document.getElementsByName("leave_session");
   var from_date=document.getElementById("from_date").value;
   var to_date=document.getElementById("to_date").value;
   var leave_day='', leave_session='';
   for(var i=0; i<leave_day_list.length;i++)
   {
     if(leave_day_list[i].checked==true)
     leave_day=leave_day_list[i].value;
   }
   var other_option=1;
   if(leave_day=='lessone')
   {
   for(var i=0; i<leave_session_list.length;i++)
   {
     if(leave_session_list[i].checked==true)
     leave_session=leave_session_list[i].value;
   }
   if(leave_session=='')
   other_option=0;
   }
   else if(to_date=='')
   other_option=0;
   if(leave_day && from_date && other_option==1)
   {
     dataString="staff_id="+req_staff_id+"&msg="+req_staff_img+"&rtime="+req_time+"&leave="+leave_day+"&fdate="+from_date+"&tdate="+to_date+"&lsession="+leave_session+"&flag=2";
     document.getElementById("req_emsg").innerHTML = '';
   $.ajax({
     type: "POST",
     url: "leave_request_more.php",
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
          document.getElementById("submit_ref").style.display='none';
          document.getElementById("request_form").style.display='none';
          print_receipt();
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
 else {
   document.getElementById("req_emsg").innerHTML='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>Invalid Staff ID... </div>';
 }
 }




 function print_receipt()
 {
 window.print();
 }

</script>
</head>
<body>
  <div id="hidden_print">
  <section id="container" >
  <?PHP echo $menu_details[2] ?>
      <section class=" wrapper">
        <div class="row">
   <aside class="profile-info col-xs-7">
      <div class="col-xs-12">
    <section class="panel">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group ">
      <div class="row">
      <div class="col-xs-6">
        <div class="col-xs-12 nopadding">
        <input class="form-control input-id" id="staff_id" name="staff_id" type="text" required  size="10" maxlength="7" onchange="this.disabled=true;" autocomplete="off" placeholder="Staff ID" autofocus/>
      <input name="hide_staff_id" type="hidden" class="input" id="hide_staff_id"  />
      </div>
      <div id="report_panel">

          </div>
      </div>
      <div class="col-xs-6 nopadding">
         <div class="col-xs-12" id="request_form"  style="display:none;">

           </div>

           <video id="video" width="355" height="266" autoplay style="display:none;"></video>
         	<canvas id="canvas" width="300" height="255" style="display:none;"></canvas>

        <script>

        // Put event listeners into place
        window.addEventListener("DOMContentLoaded", function() {
          // Grab elements, create settings, etc.
          var canvas = document.getElementById("canvas"),
            context = canvas.getContext("2d"),
            video = document.getElementById("video"),
            videoObj = { "video": true },
            errBack = function(error) {
              console.log("Video capture error: ", error.code);
            };

          // Put video listeners into place
          if(navigator.getUserMedia) { // Standard
            navigator.getUserMedia(videoObj, function(stream) {
              video.src = stream;
              video.play();
            }, errBack);
          } else if(navigator.webkitGetUserMedia) { // WebKit-prefixed
            navigator.webkitGetUserMedia(videoObj, function(stream){
              video.src = window.webkitURL.createObjectURL(stream);
              video.play();
            }, errBack);
          } else if(navigator.mozGetUserMedia) { // WebKit-prefixed
            navigator.mozGetUserMedia(videoObj, function(stream){
              video.src = window.URL.createObjectURL(stream);
              video.play();
            }, errBack);
          }
          			// Trigger photo take
          			  document.getElementById("staff_id").addEventListener("change", function() {

                  document.getElementById('hide_staff_id').focus();
                  var staff_id=document.getElementById("staff_id").value;
                  document.getElementById("staff_id").disabled=true;
                  document.getElementById('report_panel').innerHTML = '';
                  document.getElementById("request_form").innerHTML='';



                  if(staff_id!='')
                  {
          				context.drawImage(video, 0, 0, 300, 255);
                  var data= canvas.toDataURL("image/jpeg",0.5);
                  var file_name="absent_reason_more.php?staff_id="+staff_id+"&msg=-&flag=1";
                  var ajax = new XMLHttpRequest();
                  ajax.open("POST",file_name,false);
                  ajax.setRequestHeader('Content-Type', 'application/upload');
                  ajax.send(data);
                  var response_text=ajax.responseText;
                  if(response_text)
                  {
                     var response_arr=response_text.split( "^^^^^" );
                     document.getElementById("staff_id").value='';
                     document.getElementById("staff_id").disabled=false;
                     document.getElementById('staff_id').focus();
                     document.getElementById("report_panel").innerHTML =response_arr[1];
                     if(response_arr[0]==1)
                     {
                       document.getElementById("request_form").innerHTML =response_arr[2];
                     }
                  }
                  }
                  else {
                      document.getElementById("staff_id").disabled=false;
                      document.getElementById('staff_id').focus();
                      document.getElementById("request_form").style.display='none';
                  }
          			});
          		}, false);


        </script>

        </div>

      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div>
                </section></div>

    </aside>

<?PHP echo $menu_details[3] ?>



        </div>


      </section>
  <!--main content end-->
  </section>
  <?PHP include('widget.php'); ?>
</div>
  <div id="print_container"></div>
</body>
</html>
