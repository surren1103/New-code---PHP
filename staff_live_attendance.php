<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
$sql_c_academic='SELECT * FROM  basic_setup_payroll_tb WHERE id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$live_attendance_enable=$row_c_academic['live_attendance'];
$live_att_photo_enable=$row_c_academic['live_att_photo'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
  </head>
  <body>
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
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" onSubmit="return validate_form(this)">



    <div class="row"><div class="col-sm-8 student_container">
  <section class="panel">
  <header class="panel-heading">
  Attendance
  </header>
    <div class="col-sm-12">
  <div class="form">
   <div class="form-group ">
  <label  for="staff_id" class="control-label col-sm-2">Staff ID<span class="text-danger">*</span>
  </label>
  <div class="col-sm-3">
    <input name="staff_id" type="text" class="form-control input-lg" id="staff_id" size="10" maxlength="10" onchange="take_snapshot()" autofocus="true"/>
  <input name="hide_staff_id" type="hidden" class="input" id="hide_staff_id"  />
  </div>
<div class="col-sm-3"  id="staff_report_id"></div>
  </div>
 <div class="row">
  <div class="col-sm-8">

  <div class="form-group ">
  <label  for="staff_name_id" class="control-label col-sm-3">Name</label>
  <div class="col-sm-8" id="staff_name_id"></div>
  </div>

  <div class="form-group ">
  <label  for="staff_name_id" class="control-label col-sm-3">Designation</label>
  <div class="col-sm-8" id="staff_designation_id"></div>
  </div>

  <div class="form-group ">
  <label  for="staff_name_id" class="control-label col-sm-3">Time</label>
  <div class="col-sm-8" id="time_stamp_id"></div>
  </div>

  <div class="form-group ">
  <label  for="staff_name_id" class="control-label col-sm-3">In/Out</label>
  <div class="col-sm-8" id="in_out_id"></div>
  </div>
  </div>
   <div class="col-sm-4 text-center" >
   <div class="form-group ">
      <div class="col-sm-12" >
      <input name="button" type="button" class="btn btn-sm btn-danger pull-right" onclick="call_clear()" value="Clear" /></div>
      </div>
     <div class="form-group ">
     <div class="col-sm-12" id="upload_results"></div>
     </div>


   </div>

  </div>
<?PHP   echo $report ?>
  </div>
  </div>
  </section>
  </div>

    <div class="col-sm-4 student_container">
    <section class="panel">

      <?PHP if($live_att_photo_enable==1) { ?>
        <header class="panel-heading">

        </header>
        <div class="col-sm-12">

    <script type="text/javascript" src="webcam.js"></script>

    <script language="JavaScript">
    function call_bc()
    {
    document.getElementById('hide_staff_id').focus();
    return false;
    }

      webcam.set_api_url( 'record.php' );
      webcam.set_quality( 25);
      webcam.set_shutter_sound( false );

      document.write( webcam.get_html(320, 240) );

      webcam.set_hook( 'onComplete', 'my_completion_handler' );

      function take_snapshot() {

          document.getElementById('hide_staff_id').focus();
        document.getElementById('upload_results').innerHTML = '';
        webcam.snap();
      }

      function my_completion_handler(msg) {
        if (msg) {
        var staff_id=document.getElementById("staff_id").value;

    document.getElementById("staff_report_id").innerHTML = '';
    document.getElementById("staff_name_id").innerHTML = '';
    document.getElementById("staff_designation_id").innerHTML = '';
    document.getElementById("time_stamp_id").innerHTML = '';
    document.getElementById("in_out_id").innerHTML = '';
     document.getElementById('upload_results').innerHTML = '';
          if(staff_id!='')
          {
          var url = "staff_live_attendance_more.php?staff_id="+staff_id+"&msg="+msg+"&flag=1";
                  ajaxcall(url,checkStaffAttendance);
          webcam.reset();
          }


        }
        else { alert("Error: " + msg); document.getElementById('staff_id').focus(); }
      }

      function checkStaffAttendance(){
     if(AJAXObject.readyState == 4){
        var SplitOption =AJAXObject.responseText;
      var array_return = SplitOption.split( "^" );
     document.getElementById("staff_id").value='';
     document.getElementById('staff_id').focus();
     if(array_return[5])
     {
     document.getElementById("staff_report_id").innerHTML =array_return[5]
     }
     else
     {
    document.getElementById("staff_name_id").innerHTML = array_return[0];
    document.getElementById("staff_designation_id").innerHTML = array_return[1];
    document.getElementById("time_stamp_id").innerHTML = array_return[2];
    document.getElementById("in_out_id").innerHTML = array_return[3];
     document.getElementById('upload_results').innerHTML = '<img src="files/staff_att/' + array_return[4] + '" height="140" width="160">';
     }

     }
  }








    </script>

    <div class="col-sm-12">
<br>
<input class="btn btn-sm btn-info pull-right" type="button" value="Configure" onClick="webcam.configure()">
  </div>

  </div>

    <?PHP }

    else
    {
    ?>

  <script language="JavaScript">

  function take_snapshot() {
  document.getElementById('hide_staff_id').focus();
  var staff_id=document.getElementById("staff_id").value;

    document.getElementById("staff_report_id").innerHTML = '';
    document.getElementById("staff_name_id").innerHTML = '';
    document.getElementById("staff_designation_id").innerHTML = '';
    document.getElementById("time_stamp_id").innerHTML = '';
    document.getElementById("in_out_id").innerHTML = '';
     document.getElementById('upload_results').innerHTML = '';
  if(staff_id!='')
  {
  var url = "staff_live_attendance_more.php?staff_id="+staff_id+"&msg=-&flag=1";
  ajaxcall(url,checkStaffAttendance);
  }
      }

      function checkStaffAttendance(){
     if(AJAXObject.readyState == 4){
        var SplitOption =AJAXObject.responseText;
      var array_return = SplitOption.split( "^" );
     document.getElementById("staff_id").value='';
     document.getElementById('staff_id').focus();
     if(array_return[5])
     {
     document.getElementById("staff_report_id").innerHTML =array_return[5]
     }
     else
     {
    document.getElementById("staff_name_id").innerHTML = array_return[0];
    document.getElementById("staff_designation_id").innerHTML = array_return[1];
    document.getElementById("time_stamp_id").innerHTML = array_return[2];
    document.getElementById("in_out_id").innerHTML = array_return[3];
     document.getElementById('upload_results').innerHTML = '<img src="' + array_return[4] + '" height="140" width="160">';
     }

     }
  }
  </script>
    <?PHP } ?>
    <script>
      function call_clear()
    {
    document.getElementById("staff_id").value='';
    document.getElementById("staff_report_id").innerHTML = '';
    document.getElementById("staff_name_id").innerHTML = '';
    document.getElementById("staff_designation_id").innerHTML = '';
    document.getElementById("time_stamp_id").innerHTML = '';
    document.getElementById("in_out_id").innerHTML = '';
     document.getElementById('upload_results').innerHTML = '';
          document.getElementById('staff_id').focus();
    }
     document.getElementById('staff_id').focus();
    </script>

    </section>
</div>

   </form>

						   </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'] ?>

  </body>
</html>
