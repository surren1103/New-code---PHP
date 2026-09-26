<?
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
$menu_details=menu_widget("purchase_receipt.php");

$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
$sql_search="SELECT   A.att_category, A.staff_id FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$att_category=$row_search[0];
$att_staff_id=$row_search[1];
 

?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css" media="screen"/>
<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>





<link rel="stylesheet" type="text/css" href="css/mat_receipt.css?v=<?PHP echo date('dmyHis') ?>" media="print"/>

<style>
.input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
 

@media screen  {
#print_container{ display:none; }
}  
.btn-lg1{ height:70px; font-size: 30px; }
</style>
<script>
</script>
<script>
$(document).ready(function(){
$("#clear_btn").on('click', function(event) {
  formResets()
});  
});
function formResets()
{ 
  document.getElementById("submit_ref").style.display='none';
  $("#signupForm").trigger('reset'); 
  document.getElementById("staff_id").focus();
}

 
 


 function print_receipt(id)
 {
  if(id==0)
  setTimeout("print_receipt(1)",3000)
  else
  {
  window.print();
  formResets();
  }
 }
 

  

</script>
</head>
<body>
  <div id="hidden_print">
  <section id="container" >
  <?PHP echo $menu_details[2] ?>

  <aside class="left-container">
    <?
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
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" onsubmit="return false;" >

<h4><?PHP echo $menu_details[0] ?></h4>
          

           <div class="form-group ">
            <label class="control-label col-xs-8">Show Purchase Slip</label>
            <div class="col-xs-6">
            <input class="form-control input-id" id="staff_id" name="staff_id" type="text"    size="10" onchange="this.disabled=true;" autocomplete="off"  autofocus style="font-family: 'barcode';"/></div>
            <div class="col-xs-4" id="slip_emsg"></div>
            </div>


            

         <div class="form-group" id="submit_ref" style="display:none;">
         <div class="col-xs-11">
          <button class="btn btn-info btn-lg btn-block" id="print_btn" onclick="print_receipt(1)" name="Submit" type="button" value="Print" >Print Receipt</button> 
         </div>
       </div>
 

       <div class="col-xs-12" id="req_emsg"></div>
         </form>
           </div>
            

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

<script>

  document.getElementById("staff_id").addEventListener("change", function() { 
  var staff_id=document.getElementById("staff_id").value; 
  $("#submit_ref").css("display","none");
  document.getElementById("req_emsg").innerHTML =''; 

  if(staff_id){
  document.getElementById("staff_id").disabled=true;
  $.ajax({
    type: "POST",
    url: "purchase_receipt_more.php?task_id="+staff_id+"&flag=1", 
    cache:false,
    async: false,
    success:function(response_text)
    {
      var response_arr=response_text.split( "^^^^^" );
      if(response_arr[0]==1)
      {
        document.getElementById("print_container").innerHTML = response_arr[1]; 
        $("#submit_ref").css("display","block");   
      }
      else {
      document.getElementById("req_emsg").innerHTML = response_arr[1]; 
      }
      document.getElementById("staff_id").value="";
      document.getElementById("staff_id").disabled=false;
      document.getElementById("staff_id").focus(); 
    }
  });
  }
  else
  { 
    document.getElementById("staff_id").value="";
    document.getElementById("staff_id").disabled=false;
    document.getElementById("staff_id").focus();  
  }  
  });

</script>

  </section>
  <?PHP include('widget.php'); ?>
</div>
  <div id="print_container"> 
  </div>
</body>
</html>
