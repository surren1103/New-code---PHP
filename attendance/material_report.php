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
$menu_details=menu_widget("material_report.php");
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
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css?v=1" media="screen"/>
<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
<link rel="stylesheet" type="text/css" href="css/mat_receipt.css?v=<?PHP echo date('dmyHis') ?>" media="print"/>
<style>
.input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
.datepicker.datepicker-dropdown{ position:fixed; width:90%; top:10%!important; left:5%!important; height:80%;  }
.datepicker.dropdown-menu th, .datepicker.dropdown-menu td { padding: 10px;}
.datepicker.dropdown-menu{ font-size:30px; line-height:30px; }
.datepicker.dropdown-menu .datepicker-months td,
.datepicker.dropdown-menu .datepicker-years td,
.datepicker.dropdown-menu .datepicker-decades td,
.datepicker.dropdown-menu .datepicker-centuries td,
.datepicker.dropdown-menu .datepicker-months > table,
.datepicker.dropdown-menu .datepicker-years > table,
.datepicker.dropdown-menu .datepicker-decades > table,
.datepicker.dropdown-menu .datepicker-centuries > table
{ width:100%; }
.datepicker.dropdown-menu .datepicker-months td > span,
.datepicker.dropdown-menu .datepicker-years td > span,
.datepicker.dropdown-menu .datepicker-decades td > span,
.datepicker.dropdown-menu .datepicker-centuries td > span
{ height:100px; line-height:100px;}
.datepicker.dropdown-menu .datepicker-days td
{ width:500px; height:60px;}
@media screen  {
#print_container{ display:none; }
}
.ropt{ padding-bottom:10px;}
 
 .ropt label {
 display: inline-block;
 cursor: pointer;
 position: relative;
 padding: 12px;
 margin: 3px 0px;
 margin-right: 5px;
 font-size: 21px;
 font-weight:normal;
 background: #999;
 color: #FFF;
}
.ropt input[type=radio] {display: none;}
  
.ropt input[type=radio]:checked + label {
	 background:#04887B;
}

.btn-lg1{ height:70px; font-size: 30px; }
#msession{ float:left; }
</style>
 
<script>
function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, startView: 0, endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",  weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, endDate: "<?PHP echo date('d-m-Y') ?>"  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, startView: 0, startDate: "'"+frval+"'", endDate: "<?PHP echo date('d-m-Y') ?>"  });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",  weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0,
endDate: "<?PHP echo date('d-m-Y') ?>"   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, startView: 0, endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy", weekStart: 1,  autoclose: 1, startView: 0, startDate: "'"+frval+"'", endDate: "<?PHP echo date('d-m-Y') ?>"  });
}
});

}



 $(document).ready(function(){
   setDatepicker("#from_date","#to_date"); 
   $("#clear_btn").on('click', function(event) {
     formResets();
   });  
 });
 function formResets()
{
  document.getElementById("print_btn").style.display='none';
  $("#signupForm").trigger('reset'); 
}

  function generate_lrequest() {
  document.getElementById("req_emsg").innerHTML = '';
  document.getElementById("print_btn").style.display='none'; 
   var from_date=document.getElementById("from_date").value; 
   var to_date=document.getElementById("to_date").value; 
   var report_type_list=document.getElementsByName("report_type");
   var report_type='';
   for(var r=0;r<report_type_list.length;r++)
   {
    if(report_type_list[r].checked==true){
      report_type=report_type_list[r].value;
      break;
    }
   }
 
   if(from_date && to_date && report_type)
   {
     dataString="fdate="+from_date+"&tdate="+to_date+"&rtype="+report_type+"&flag=1";
     document.getElementById("req_emsg").innerHTML = 'Fetching...';
   $.ajax({
     type: "POST",
     url: "material_report_more.php",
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
          document.getElementById("req_emsg").innerHTML = 'Printing...';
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

 function print_receipt(id)
 {
  if(id==0)
  setTimeout("print_receipt(1)",3000)
  else
  {
    document.getElementById("req_emsg").innerHTML = '';
    window.print();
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
    <section class="panel"><div class="col-xs-12">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group ">
      <div class="row">

      <div class="col-xs-11 nopadding">
         <div class="col-xs-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
<h4><?PHP echo $menu_details[0] ?></h4>
 

         <div class="form-group">
           <div class="col-xs-5 nopadding">
           <label class="control-label col-xs-12" for="from_date" id="fromdate_txt">From Date</label>
           <div class="col-xs-12">
           <input class="form-control input-id calendar" id="from_date" name="from_date" type="text" required   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy" readonly />
           </div>
           </div>
           <div class="col-xs-5 nopadding">
           <label class="control-label col-xs-12 " for="to_date">To Date</label>
           <div class="col-xs-12">
           <input class="form-control input-id calendar" id="to_date" name="to_date" type="text" required   maxlength="10"   autocomplete="off" placeholder="dd-mm-yyyy" readonly  />
           </div></div>
           </div>
            <div class="form-group">
           <div class="col-xs-12 nopadding">
               <label class="control-label col-xs-12 ">Report Type</label>

           <div class="ropt col-xs-12"> 
            <input type="radio" name="report_type" id="report_type1" value="issued" checked> <label  for="report_type1">Material Issued</label>

            <input type="radio" name="report_type" id="report_type2" value="received"> <label  for="report_type2">Material Received</label> 

            <input type="radio" name="report_type" id="report_type3" value="activity"> <label  for="report_type3">Activity Report</label>

       
           </div>
           
           </div> 
           </div>

           <div id="leavetype_ref">


             </div>
                    <div class="col-xs-12" id="req_emsg"></div>
         <div class="form-group " id="submit_ref">
         <div class="col-xs-11">
           <button class="btn btn-danger btn-lg btn-block btn-lg1" onclick="generate_lrequest()" name="Submit" type="button" value="Save">Submit & Print</button>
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
<?PHP echo $menu_details[3] ?>
</section>
  <?PHP include('widget.php'); ?>
</div>
  <div id="print_container"></div>
</body>
</html>
