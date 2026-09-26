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
$menu_details=menu_widget("stu_pin_change.php");

?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<script type="text/javascript" src="keypad.js"></script>
<style>
.input-id{ padding:10px; font-size:26px; margin-bottom:15px; }

</style>
<script>
</script>
<script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets()
});
initKeypad("#old_pinNumber","bottom",0);
initKeypad("#new_pinNumber","bottom",0);
initKeypad("#confirm_pinNumber","top",1);
});
function passCheck()
{
  $("#req_emsg").html('');
  if($("#new_pinNumber").val()!=$("#confirm_pinNumber").val() || ($("#confirm_pinNumber").val()!='' && $("#new_pinNumber").val()==''))
  {
    $("#req_emsg").html('<p class="text-danger">Pin does not match</p>');
  }
}
function formResets()
{
  document.getElementById("req_emsg").innerHTML='';
  $("#signupForm").trigger('reset');
}

function generate_lrequest() {
 document.getElementById("req_emsg").innerHTML = '';
 document.getElementById("print_btn").style.display='none';
  var old_pinNumber=document.getElementById("old_pinNumber").value;
  var new_pinNumber=document.getElementById("new_pinNumber").value;
  var confirm_pinNumber=document.getElementById("confirm_pinNumber").value;

  if(old_pinNumber.length==4 && new_pinNumber.length==4  && confirm_pinNumber.length==4 )
  {
    dataString="old_pinNumber="+old_pinNumber+"&new_pinNumber="+new_pinNumber+"&confirm_pinNumber="+confirm_pinNumber+"&flag=1";
    document.getElementById("req_emsg").innerHTML = '';
  $.ajax({
    type: "POST",
    url: "stu_pin_change_more.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {
         var response_arr=response_text.split( "^^^^^" );
         formResets();
         if(response_arr[0]==1)
         {
         document.getElementById("req_emsg").innerHTML = response_arr[1];
         setTimeout(location.href="slogout.php", 10000);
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
<div class="form-group" id="session_ref">
<label class="control-label col-xs-12 ">Old Pin Number</label>
<div class="col-xs-8">
<input type="text" id="old_pinNumber" class="form-control pass-text" maxlength="4"/>
</div>
</div>
<div class="form-group" id="session_ref">
<label class="control-label col-xs-12 ">New Pin Number</label>
<div class="col-xs-8">
<input type="text" id="new_pinNumber" class="form-control pass-text" maxlength="4"/>
</div>
</div>
<div class="form-group" id="session_ref">
<label class="control-label col-xs-12 ">Confirm Pin Number</label>
<div class="col-xs-8">
<input type="text" id="confirm_pinNumber" class="form-control pass-text" maxlength="4"/>
</div>
</div>


<div class="form-group " id="submit_ref">
<div class="col-xs-12">
  <button class="btn btn-danger btn-lg btn-block" onclick="generate_lrequest()" name="Submit" type="button" value="Save">Change</button>
</div>
</div>
       <div class="col-xs-12" id="req_emsg"></div>
         </form>
           </div>
           <div class="col-xs-10" ><button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt()" name="Submit" type="button" value="Print" style="display:none;">Print Receipt</button></div>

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
