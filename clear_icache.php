<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=='POST')
{
    $staff_id_ref=$_POST['staff_id'];
}
define('CACHE_REFRESH','1');
 
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
	<style>
	.dtime {
    width: 60px;
	}
	</style>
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
              <label for="course_name" class="control-label col-sm-2">Staff ID <span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input type="text" name="staff_id" id="staff_id" class="form-control"  value="<?PHP echo $staff_id_ref ?>"/> 
              </div>
               <div class="col-sm-2"><button class="btn btn-danger" name="Submit" type="submit" value="Go">Go</button></div>
               
              </div>
              <?PHP
              
if($staff_id_ref){              
              
include_once('staff_attendance.php');
$a_from_dt=date("Y-m-d",strtotime('-40 day'));
$fmonth=strtotime($a_from_dt);
$tmonth=strtotime(date("Y-m-d"));
$from_date_str=$att_from_date=($fmonth);
$to_date_str=$att_to_date=($tmonth);




$sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  AND staff_id='$staff_id_ref' ";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
$attendance_body='';
while(($row_section=mysqli_fetch_array($result_sub))!=false)
{
	$s_id=$row_section['id'];
	$staff_id=$row_section['staff_id']; 
	$att_category=$row_section['att_category'];
	$releaving_date=$row_section['releaving_date'];
	$joined_date=$row_section['joined_date'];

 $sql_salary=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  MAX(B.payroll_month)  FROM staff_payroll_log AS A INNER JOIN staff_payroll_tb AS B ON A.payroll_month=B.payroll_month WHERE A.del=1 AND B.del=1 AND A.payroll_type='Salary'  AND A.payroll_complete=1 AND B.staff_id='$s_id' ORDER BY A.payroll_month DESC LIMIT 0,1"));
$payroll_month=$sql_salary[0]; 

	

if($payroll_month && $payroll_month!='0000-00-00'){
$payroll_month_start=date('d-m-Y',strtotime($payroll_month.' +1 month'));
$att_from_date=strtotime($payroll_month_start);  
}

	$late_permission=getLPTime($att_category);
	$att_current_date=date('Y-m-d',$att_from_date);

	for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
	{
		$att_current_date=date('Y-m-d',$m);

	     if(($releaving_date=='0000-00-00' || strtotime($releaving_date)>$m) && ($joined_date=='0000-00-00' || strtotime($joined_date)<=$m))
	    {
	    $attendance_status1=getAttendance($s_id,$staff_id,$att_current_date,$late_permission);
	    $attendance_status=modifiedAttendance($s_id,$staff_id,$att_current_date,$late_permission,$attendance_status1,1);
	    $attendance_status=modifiedAttendance($s_id,$staff_id,$att_current_date,$late_permission,$attendance_status1,0); 
	    $attendance_status1=getAttendance($s_id,$staff_id,$att_current_date,$late_permission,'actual');
		} 
	}
}

echo '<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
}


             ?>
                                  </form>
                              </div>

						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

 


   <?PHP   echo $basic_js_details_array['basic']; ?>
  

  </body>
</html>
