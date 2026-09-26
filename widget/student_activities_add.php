<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit')
  {

// values sent from form
$admission_number=$_POST['admission_number'];
$name_list=$_POST['name_list'];

$event_date=$_POST['event_date'];
$c_category=$_POST['c_category'];
$c_venue=$_POST['c_venue'];
$c_content1=$_POST['c_content1'];
$e_admission_number=$_POST['e_admission_number'];
$e_name_list=$_POST['e_name_list'];
$event_type=$_POST['event_type'];
$prize_name=$_POST['prize_name'];


$c_event=$_POST['c_event'];
$c_event=addslashes($c_event);
$c_category=addslashes($c_category);
$c_venue=addslashes($c_venue);
$c_content1=addslashes($c_content1);
$e_admission_number=addslashes($e_admission_number);
$e_name_list=addslashes($e_name_list);
$e_event_type=addslashes($event_type);
$event_date=date('Y-m-d',strtotime($event_date));
// Insert data into database
$sql="INSERT INTO event_tb (event_for, academic_year, event_name, event_type , event_category , event_date, event_venue , event_content_1 , event_participants_no, 	event_participants_name, created_dt, 	created_ip, 	created_by) VALUES('student', '$academic_year_ref', '$c_event', '$e_event_type', '$c_category', '$event_date', '$c_venue', '$c_content1', '$e_admission_number', '$e_name_list', '$a_user_dt', '$a_user_ip', '$a_username' )";

$result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if($result)
{
$sql_2="SELECT id FROM event_tb WHERE del =1 AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username' ORDER BY id DESC";

$result_2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_2);
$row_2=mysqli_fetch_array($result_2);
$c_id=$row_2[0];

for($s_i=0;$s_i<sizeof($prize_name);$s_i++)
{
$prize_name[$s_i]=addslashes($prize_name[$s_i]);
$admission_number[$s_i]=addslashes($admission_number[$s_i]);
$house_name[$s_i]=addslashes($house_name[$s_i]);
$sql_insert2="INSERT INTO event_participant_tb (event_id, prize_name , student_list, student_name_list, created_dt, created_ip, created_by) VALUES('$c_id', '$prize_name[$s_i]',  '$admission_number[$s_i]', '$name_list[$s_i]', '$a_user_dt', '$a_user_ip', '$a_username' )";
$result_2= mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert2);

}


////////////Update Log///////////////
$log_object=array($url_ref,'Add','Successful',$a_username,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
}

}

}//f5
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}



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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
<div class="row">
        <?PHP //////////////////////////////// Event Creation ////////////////////////////// ?>
        <div class="col-sm-12 student_container">
        <section class="panel">
        <header class="panel-heading">
       Event  </header>
        <div class="form">
        <div class="form-group ">
        <label for="staff_id" class="control-label col-sm-2">
           Title    <span class="text-danger" >*</span>    </label>
        <div class="col-sm-4">
        <input name="c_event" type="text" class="form-control" id="c_event"  maxlength="155" />
        </div>
        </div>
        <div class="form-group ">
        <label for="staff_title" class="control-label col-sm-2">
           Category <span class="text-danger" >*</span>
        </label>
        <div class="col-sm-4">
         <input name="c_category" type="text" class="form-control"  id="c_category" maxlength="155" />
        </div>
        </div>
        <div class="form-group ">
        <label for="staff_name" class="control-label col-sm-2">
         Type
        </label>
        <div class="col-sm-4">
      <label> <input type="radio" name="event_type" value="inter college" checked="checked" />&nbsp;Inter College&nbsp;</label> <label> <input type="radio" name="event_type" value="intra college"  />&nbsp;Intra College&nbsp;</label> <label> <input type="radio" name="event_type" value="national"  />&nbsp;National&nbsp;</label> <label> <input type="radio" name="event_type" value="international"  />&nbsp;International&nbsp;</label>
        </div>
        </div>

        <div class="form-group ">
        <label  class="control-label col-sm-2">
          Date
        </label>
        <div class="col-sm-4">
        <input name="event_date" type="text" class="form-control calendar" id="event_date" size="10" maxlength="10" value="<?PHP echo date('d-m-Y') ?>" />
        </div>
        </div>


		<div class="form-group ">
        <label  class="control-label col-sm-2">
          Venue
        </label>
        <div class="col-sm-4">
       <input name="c_venue" type="text" class="form-control" id="c_venue" size="20" maxlength="155" />
        </div>
        </div>

		<div class="form-group ">
        <label  class="control-label col-sm-2">
          Participants
        </label>
        <div class="col-sm-3">
    <textarea name="e_admission_number" id="admission_number_e" class="form-control" onkeyup="call_student_name('e')"></textarea>
	(Student Id seperate by comma(,))
        </div>
		  <label  class="control-label col-sm-1">

        </label>
		<div class="col-sm-3">
   <textarea name="e_name_list" id="name_list_e" class="form-control" readonly></textarea>
   (Student Name for reference)
        </div>
        </div>
        <h3 >
        Attend / Organize / Winner
        </h3>
        <div class="form-group " >
                    <div class="col-sm-8">
                    <p class="text-danger" id="report_span"></p>
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="o_mySampleTable">
           <tr bgcolor="#CCCCCC">
           <td width="5%" >S.No.</td>
           <td width="30%" > Type (Attend/Organize/winner)</td>
           <td width="30%" >Student ID</td>
           <td width="35%"  nowrap>Student Name (for reference)</td>
           </tr>


        <tr>
        <td height="30" valign="middle" nowrap="nowrap" ><label>1</label></td>
        <td valign="middle" nowrap="nowrap"><input name="prize_name[]" type="text" class="form-control" id="prize_name[]" size="20" maxlength="155" /> </td>
        <td valign="middle" nowrap="nowrap"><textarea name="admission_number[]" cols="20" rows="3" class="form-control" id="admission_number_0" onkeyup="call_student_name_check(0)"></textarea></td>
        <td valign="middle" nowrap="nowrap"><textarea name="name_list[]" cols="30" rows="3" class="form-control" id="name_list_0" readonly></textarea></td>
        </tr>
         </table>
        </div>
        <div class="col-sm-8 text-right">
          <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="o_subject_addRow()"  value="+" />
     <input name="button3" type="button" class="btn btn-sm btn-info"  onclick="o_subject_removeRow()"  value="-" />
        </div>
       </div>

       <div class="form-group " >
       <div class="col-sm-offset-2 col-sm-10 padding-tb15">
             <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Submit">Save</button>
             <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
       </div>
      </div>


        </div>

        </section>
        </div>
        </div>





                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'];?>

   <script src="activities.js" language="javascript"> </script>
<script>
$(document).ready(function() {
 $('#event_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });

});
</script>
  </body>
</html>
