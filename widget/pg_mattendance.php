<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
ini_set('max_execution_time', 5 );
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;
if($_POST['Submit']=='Update')
{
	$absent_list=$_POST['absent_list'];  
	$present_list=$_POST['present_list'];  
	$attendance_date=$_POST['attendance_date'];
	$att_period=$_POST['att_period'];
	if($attendance_date)
	{
	$attendance_date=date('Y-m-d',strtotime($attendance_date));
	$update_log_details=$attendance_date;
  	$sql_insert=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE student_pgatt_tb SET
	del=0,
	updated_dt='$a_user_dt',
	updated_ip='$a_user_ip',
	updated_by='$a_username'
	WHERE del='1' AND academic_date='$attendance_date' ");
 
	for($i=0;$i<sizeof($absent_list);$i++)
	{
	$absent_list[$i]=strtoupper(strtolower(addslashes($absent_list[$i])));
	$present_list[$i]=strtoupper(strtolower(addslashes($present_list[$i])));
   
	if($att_period[$i] )
	{
	$sql_att_check="SELECT id FROM student_pgatt_tb WHERE
	del=0 AND
	academic_date='$attendance_date' AND  
	att_period='".$att_period[$i]."' ORDER BY id DESC";
	$result_att_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att_check);
	$row_att_check=mysqli_fetch_array($result_att_check);
	$att_id=$row_att_check['id'];

	$absent_student_list=$absent_list[$i];
    $present_student_list=$present_list[$i];
	if($att_id=='')
	{
	$sql_insert="INSERT INTO student_pgatt_tb(academic_date,  att_period, att_present, att_absent, created_dt, created_ip, created_by) VALUES 
	('$attendance_date', '$att_period[$i]', '$present_student_list', '$absent_student_list', '$a_user_dt', '$a_user_ip', '$a_username' )";
	}
	else
	{
	$sql_insert="UPDATE student_pgatt_tb SET
	att_present='$present_student_list',
	att_absent='$absent_student_list',
	del=1,
	updated_dt='$a_user_dt',
	updated_ip='$a_user_ip',
	updated_by='$a_username'
	WHERE
	id='".$att_id."'";
	} 
	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert); 
	}
	}
	if($result)
	{
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Updated...</div>';
	$log_object=array($url_ref,'Update','Successful',$attendance_date,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	insert_log($log_object);
	}
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$attendance_date,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }

	}
}
}
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

 
$current_date=date('Y-m-d');
$from_date=date('Y-m-d',strtotime(" -3 month "));
$sql_academic="SELECT DISTINCT(academic_date) FROM academic_calender_tb where del=1 AND academic_events LIKE 'Holiday%'  AND academic_date>='$from_date' AND academic_date<='$current_date' ORDER BY academic_date ASC";
$holiday_list='';
$result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
while(($row_academic=mysqli_fetch_array($result_academic))!=false)
{
	$adt=$row_academic[0];
  $holiday_list.="'".date('d-m-Y',strtotime($adt))."', ";
}
if($holiday_list)
$holiday_list=", datesDisabled: [".substr($holiday_list,0,-2)."]";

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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Date <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
<input name="attendance_date" type="text" class="form-control calendar" id="attendance_date"  value="<?PHP echo ($_POST['attendance_date']?$_POST['attendance_date']:''); ?>" onchange="this.form.submit()" />
              </div>
          </div>

           

    <?PHP

    $attendance_date=$_POST['attendance_date']; 
    if($attendance_date )
    {
 
			$final_attendance_details='';
			$session_details_list=array('in' => "In",'out' => "Out");

      			if(strtotime($attendance_date)<=strtotime(date('d-m-Y')))
      			{
      			$attendance_date=date('Y-m-d',strtotime($attendance_date));
      			$sql_academic="SELECT * FROM academic_calender_tb where  academic_date='$attendance_date' AND del=1";
      			$result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
      			if(mysqli_num_rows($result_academic)>0)
      			{
      			    $row_academic=mysqli_fetch_array($result_academic);
      			    $academic_events=$row_academic['academic_events'];
      	        	    $comments=$row_academic['comments'];


      			 if($academic_events!='Holiday-Weekly' && $academic_events!='Holiday-Public' && $academic_events!='Holiday-Local' && $academic_events!='Holiday-Govt' && $academic_events!='Holiday-Mgmt' && $academic_events!='Holiday-Exam' && $academic_events!='Holiday-Study')
      			 {
      			 $att_counter=0;
      			 $final_attendance_details='<table  border="0" cellpadding="5" cellspacing="0" width="100%" class="table-bordered">';
                 $final_class_wise_details_header='';
                 $final_class_wise_details_body='';
      	 

			 	foreach($session_details_list as $period => $prd_label ){
      	$sql_att_check="SELECT att_absent, att_present FROM student_pgatt_tb WHERE
      	del=1 AND
      	academic_date='$attendance_date' AND 
      	att_period='$period'";
      	$result_att_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_att_check);
      	$row_att_check=mysqli_fetch_array($result_att_check);
      	$f_absent_list=$row_att_check['att_absent'];
      	$f_present_list=$row_att_check['att_present'];
      	if(mysqli_num_rows($result_att_check)>0)
      	$fbgcolor='#98D69B';
      	else
      	$fbgcolor='#999999';




      	$final_class_wise_details_header.='<td height="30" bgcolor="'.$fbgcolor.'" align="center" colspan="2"><strong>'.$prd_label.'</strong></td> ';

      	$final_class_wise_details_body.='<td  bgcolor="'.$fbgcolor.'">Present
        <textarea name="present_list[]" class="form-control" cols="8" rows="5"   >'.$f_present_list.'</textarea>  
        </td><td  bgcolor="'.$fbgcolor.'">Absent
        <textarea name="absent_list[]" class="form-control" cols="8" rows="5"   >'.$f_absent_list.'</textarea>  
		<input type="hidden" name="att_period[]" value="'.$period.'" />
      	</td>';


      		$att_counter++;
      		}
 

      			 $final_attendance_details.='<tr>'.$final_class_wise_details_header.'</tr><tr>'.$final_class_wise_details_body.'</tr></table>';
      			 }
      			   else
      			{
      			if(trim($comments))$comments='- '.$comments;
      			$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong>Selected date  is $academic_events $comments...</div>';
      			}

      			 }
      			else
      			{
      			$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong>Selected date  is not added in academic calendar...</div>';
      			}
      			 }
      			else
      			{
      			$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong>Selected date  is greater than current date...</div>';
      			}

if(trim(strip_tags($final_attendance_details))){
      ?>

			<div class="form-group "><div class="col-sm-10">
				<p class="text-danger">Note: Enter present & absent Register No. separated by comma (,). E.g. 1516,1506,5189</p>
				 <?PHP echo $final_attendance_details; ?> </div>
    </div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
<?PHP } } ?>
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


<?PHP echo $input_reference_details ?>

   <?PHP   echo $basic_js_details_array['basic']. $basic_js_details_array['date_picker']; ?>
<script>
$( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: '<?PHP echo date('d-m-Y', strtotime($from_date)); ?>', endDate:"<?PHP echo date('d-m-Y', strtotime($current_date)); ?>" <?PHP echo $holiday_list ?>  });
 
  
</script>
  </body>
</html>
