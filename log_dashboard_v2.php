<?PHP  
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['empusername_login'];
require('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

if($_SERVER['REQUEST_METHOD']=='POST')
$c_date=$_POST['s_date'];
if($c_date=='')
$c_date=date('Y-m-d');
else
$c_date=date('Y-m-d',strtotime($c_date));
$c_date_type_5=date('d-m-Y',strtotime($c_date));


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP    require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP    require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		   <?PHP     echo $breadcrumb_details ?>
		    <div class="col-sm-12 student_container ">
           <div class="row ">
          <div class="col-sm-12">
       <div class="form">       
       <?PHP 
$last_sreport='';
$url_1=explode('?',$url_ref);
$url_2=explode('/',$url_1[0]);
$url_3=$url_2[sizeof($url_2)-1];
$sql_last_search="SELECT log_timestamp, log_username FROM log_tb WHERE del=1 AND log_page='".$url_3."' AND log_operation='View'  ORDER BY log_timestamp DESC LIMIT 1,1";

$result_last_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_search);
if(mysqli_num_rows($result_last_search)>0)
{
 $row_last_search=mysqli_fetch_array($result_last_search);
 $last_search_date=date("d-m-Y H:i",strtotime($row_last_search[0]));
 $last_search_by=$row_last_search[1];
 $last_sreport.= ' Last View by <span style="color:#e44">'.ucfirst(strtolower($last_search_by)).'</span> on <span style="color:#e44">'.$last_search_date.'</span>';
} 
?>
 <div class="form-group " style=" text-align:right;padding-right:20px;">
    <?PHP  echo $last_sreport ?>
     </div> 
       </div></div>
       </div></div>
		      <div class="row">
<?PHP   echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">


<div class="col-lg-12">

<?PHP  
     $att_header=array();
     $att_header[0]='Login Dashboard';
     callPrintHeader($att_header,'1');


 $r_class_type_str=str_replace('-','',strtolower($c_date));
      $jfile_name='assets/json/log/log_'.$r_class_type_str.'.json';
$log_details_temp='';

/*if(file_exists($jfile_name) && $_POST['Submit']!='Refresh')
{*/

$getcon=file_get_contents($jfile_name);
$timestamp = filemtime($jfile_name);
$last_modified_date = date('d-m-Y h:i a', $timestamp);
$final_log_details=json_decode($getcon, true);
//Calculate on: <strong>'.$last_modified_date.'</strong> &nbsp;&nbsp;&nbsp; 
$log_details_temp='  <input name="Submit" type="submit" class="btn btn-sm btn-primary" value="Refresh" />   ';
/*
}
else
{*/

/************************CIS- Admin*****************/
$total_logins=0;
$active_logins=0;
$inactive_logins=0;
$today=$c_date;
$last_fivemin=date('Y-m-d H:i:s',strtotime('-5 minutes'));

$yesterday=date('Y-m-d',strtotime($today.' -1 days'));
$dayesterday=date('Y-m-d',strtotime($today.' -2 days'));
$thisweekday=date('Y-m-d',strtotime($today.' -7 days'));
$thismonthday=date('Y-m-d',strtotime($today.' -1 months'));
$date_search_details[0]=array(date('d-m-Y',strtotime($today)),date('d-m-Y',strtotime($yesterday)),date('d-m-Y',strtotime($dayesterday)),"Last 7 Days","Last 30 Days");
$date_search_details[1]=array($today,$yesterday,$dayesterday,$thisweekday,$thismonthday);
$date_search_details[2]=array(
"AND DATE(log_timestamp)='$today'",
"AND DATE(log_timestamp)='$yesterday'",
"AND DATE(log_timestamp)='$dayesterday'",
"AND DATE(log_timestamp)>='$thisweekday' AND DATE(log_timestamp)<='$today'",
"AND DATE(log_timestamp)>='$thismonthday' AND DATE(log_timestamp)<='$today'");
$final_log_details[0]='';

$total_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  web_account_setup WHERE del=1"))+0;
/*$active_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(B.member_id) FROM log_tb AS A INNER JOIN web_account_setup AS B ON A.log_username=B.member_id WHERE A.del=1 AND  B.del=1  AND DATE(A.log_timestamp)>='$thisweekday' AND DATE(A.log_timestamp)<='$today'"))+0;

$inactive_logins=$total_logins-$active_logins;
//$live_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  web_account_setup WHERE del=1 AND last_access>='$last_fivemin'"))+0;*/
if($today==date('Y-m-d'))
$live_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(log_username) FROM  log_tb WHERE del=1 AND log_timestamp>='$last_fivemin'"))+0;
//echo "SELECT id FROM  log_tb WHERE del=1 AND log_timestamp>='$last_fivemin'";

/************************CIS- Staff*****************/
$st_total_logins=0;
$st_active_logins=0;
$st_inactive_logins=0;


$st_total_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  staff_profile_tb WHERE del=1"))+0;
$st_active_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(B.staff_id) FROM staff_log_tb AS A INNER JOIN staff_profile_tb AS B ON A.log_username=B.staff_id WHERE A.del=1 AND  B.del=1  AND DATE(A.log_timestamp)>='$thisweekday' AND DATE(A.log_timestamp)<='$today'"))+0;

$st_inactive_logins=$st_total_logins-$st_active_logins;
//$st_live_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  staff_profile_tb WHERE del=1 AND last_access>='$last_fivemin'"))+0;
if($today==date('Y-m-d'))
$st_live_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(log_username) FROM  staff_log_tb WHERE del=1 AND log_timestamp>='$last_fivemin'"))+0;

/************************CIS- Student*****************/
$stu_total_logins=0;
$stu_active_logins=0;
$stu_inactive_logins=0;


$stu_total_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  student_profile_tb WHERE del=1"))+0;
$stu_active_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(B.register_no) FROM student_log_tb AS A INNER JOIN student_profile_tb AS B ON A.log_username=B.register_no WHERE A.del=1 AND  B.del=1  AND DATE(A.log_timestamp)>='$thisweekday' AND DATE(A.log_timestamp)<='$today'"))+0;

$stu_inactive_logins=$stu_total_logins-$stu_active_logins;
//$stu_live_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  student_profile_tb WHERE del=1 AND last_access>='$last_fivemin'"))+0;
if($today==date('Y-m-d'))
$stu_live_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(log_username) FROM  student_log_tb WHERE del=1 AND log_timestamp>='$last_fivemin'"))+0;

/***********************Cis Acitive login*************/
$date_search_details_cis[0]=array(date('d-m-Y',strtotime($today)),date('d-m-Y',strtotime($yesterday)),"Last 7 Days","Last 30 Days");
$date_search_details_cis[1]=array($today,$yesterday,$thisweekday,$thismonthday);
$date_search_details_cis[2]=array(
"AND DATE(A.log_timestamp)='$today'",
"AND DATE(A.log_timestamp)='$yesterday'",
"AND DATE(A.log_timestamp)>='$thisweekday' AND DATE(A.log_timestamp)<='$today'",
"AND DATE(A.log_timestamp)>='$thismonthday' AND DATE(A.log_timestamp)<='$today'");


$final_log_details[0].='
<div class="col-sm-4 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-bar-chart"></i>
      </span>
      <h3>CIS Login Active Users</h3>
      <span class="rev-combo pull-right">
        '.($total_logins+0).'
      </span>
  </div>
  <div class="dashboard-panel no-padding"  style="height:290px;">
  <div class="weather-bg">
      <div class="panel-body">
      <div class="row">
      <table  cellpadding="0" cellspacing="0" class="table table-bordered">
       <tr '.$td_bgcolor.'>';
      for($i=0;$i<sizeof($date_search_details_cis[0]);$i++)
{
$report_label_cis=$date_search_details_cis[0][$i];
$report_date_cis=$date_search_details_cis[1][$i];
$report_search_cis=$date_search_details_cis[2][$i];


          $final_log_details[0].='
<td  valign="top"><p class="class_name" style="font-size:12px">'.$report_label_cis.'</p></td>';
}
              $final_log_details[0].='</tr><tr>';
              for($i=0;$i<sizeof($date_search_details_cis[0]);$i++)
{
$report_label_cis=$date_search_details_cis[0][$i];
$report_date_cis=$date_search_details_cis[1][$i];
$report_search_cis=$date_search_details_cis[2][$i];

$active_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(B.member_id) FROM log_tb AS A INNER JOIN web_account_setup AS B ON A.log_username=B.member_id WHERE A.del=1 AND  B.del=1  $report_search_cis"))+0;

$inactive_logins=$total_logins-$active_logins;
              
           $final_log_details[0].='<td  valign="top" style="font-size:11px"><p class="class_name"><div class="col-xs-4">
                  <div class="degree" style="font-size:50px;">
                      '.($active_logins+0).'
                  </div>
                 
              </div> </td>   ';
}   
              
              $final_log_details[0].='</tr></table> </div>
<div class="row">
              <div class="col-xs-12 border-top">
                <br>Current 
                  <div class="degree" style="font-size:50px;">
                      '.($live_logins+0).'
                  </div>
              </div>
          </div>
      </div>
  </div>
  </section>
</div>
<div class="col-sm-4 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-bar-chart"></i>
      </span>
      <h3>Staff Login Active Users</h3>
      <span class="rev-combo pull-right">
        '.($st_total_logins+0).'
      </span>
  </div>
  <div class="dashboard-panel no-padding"  style="height:290px;">
  <div class="weather-bg">
      <div class="panel-body">
          <div class="row">
               <table  cellpadding="0" cellspacing="0" class="table table-bordered">
       <tr '.$td_bgcolor.'>';
      for($i=0;$i<sizeof($date_search_details_cis[0]);$i++)
{
$report_label_cis=$date_search_details_cis[0][$i];
$report_date_cis=$date_search_details_cis[1][$i];
$report_search_cis=$date_search_details_cis[2][$i];


          $final_log_details[0].='
<td  valign="top"><p class="class_name" style="font-size:12px">'.$report_label_cis.'</p></td>';
}
              $final_log_details[0].='</tr><tr>';
              for($i=0;$i<sizeof($date_search_details_cis[0]);$i++)
{
$report_label_cis=$date_search_details_cis[0][$i];
$report_date_cis=$date_search_details_cis[1][$i];
$report_search_cis=$date_search_details_cis[2][$i];

$st_active_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(B.staff_id) FROM staff_log_tb AS A INNER JOIN staff_profile_tb AS B ON A.log_username=B.staff_id WHERE A.del=1 AND  B.del=1  $report_search_cis"))+0;

$st_inactive_logins=$st_total_logins-$st_active_logins;
              
           $final_log_details[0].='<td  valign="top" style="font-size:11px"><p class="class_name"><div class="col-xs-4">
                  <div class="degree" style="font-size:50px;">
                      '.($st_active_logins+0).'
                  </div>
                 
              </div> </td>   ';
}   
              
              $final_log_details[0].='</tr></table> </div>
<div class="row">
              <div class="col-xs-12 border-top">
                <br>Current
                  <div class="degree" style="font-size:50px;">
                      '.($st_live_logins+0).'
                  </div>
              </div>
          </div>
      </div>
  </div>
  </section>
</div>
<div class="col-sm-4 dashboard-container">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-bar-chart"></i>
      </span>
      <h3>Student Login Active Users</h3>
      <span class="rev-combo pull-right">
        '.($stu_total_logins+0).'
      </span>
  </div>
  <div class="dashboard-panel no-padding"  style="height:290px;overflow:hidden">
  <div class="weather-bg">
      <div class="panel-body">
          <div class="row">
            <div class="row">
               <table  cellpadding="0" cellspacing="0" class="table table-bordered">
       <tr '.$td_bgcolor.'>';
      for($i=0;$i<sizeof($date_search_details_cis[0]);$i++)
{
$report_label_cis=$date_search_details_cis[0][$i];
$report_date_cis=$date_search_details_cis[1][$i];
$report_search_cis=$date_search_details_cis[2][$i];


          $final_log_details[0].='
<td  valign="top"><p class="class_name" style="font-size:12px">'.$report_label_cis.'</p></td>';
}
              $final_log_details[0].='</tr><tr>';
              for($i=0;$i<sizeof($date_search_details_cis[0]);$i++)
{
$report_label_cis=$date_search_details_cis[0][$i];
$report_date_cis=$date_search_details_cis[1][$i];
$report_search_cis=$date_search_details_cis[2][$i];

$stu_active_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(B.register_no) FROM student_log_tb AS A INNER JOIN student_profile_tb AS B ON A.log_username=B.register_no WHERE A.del=1 AND  B.del=1  $report_search_cis"))+0;

$stu_inactive_logins=$stu_total_logins-$stu_active_logins;
              
           $final_log_details[0].='<td  valign="top" style=" font-size:11px;"><p class="class_name"><div class="col-xs-4">
                  <div class="degree" style="font-size:50px;">
                      '.($stu_active_logins+0).'
                  </div>
                 
              </div> </td>   ';
}   
              
              $final_log_details[0].='</tr></table> </div>
<div class="row">
              <div class="col-xs-12 border-top">
                <br>Current
                  <div class="degree" style="font-size:50px;">
                      '.($stu_live_logins+0).'
                  </div>
              </div>
          </div>
      </div>
  </div>
  </section>
</div>


<div class="col-sm-4 dashboard-container"">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-bar-chart"></i>
      </span>
      <h3>CIS Login -  Activities</h3>
  </div>
  <div class="dashboard-panel no-padding" style="height:270px;">

<table  cellpadding="0" cellspacing="0" class="table table-bordered">
<tr class="td_head_color">
  <td width="150" valign="top"><p class="staff_period">Day</p></td>
<td width="50" valign="top" align="right" ><p class="staff_period floatnone">#Success</p></td>
<td width="50" valign="top" align="right" nowrap><p class="staff_period floatnone">#Failed</p></td>
<td width="50" valign="top" align="right" style="display:none"><p class="staff_period floatnone">#Account</p></td>
<td width="50" valign="top" align="right" style="display:none"><p class="staff_period floatnone">#Auth.</p></td>
<td width="50" valign="top" align="right" nowrap style="display:none"><p class="staff_period floatnone">#Vaild Op.</p></td>
<td width="50" valign="top" align="right" nowrap style="display:none"><p class="staff_period floatnone">#Invalid Op.</p></td>
  </tr> ';

for($i=0;$i<sizeof($date_search_details[0]);$i++)
{
$report_label=$date_search_details[0][$i];
$report_date=$date_search_details[1][$i];
$report_search=$date_search_details[2][$i];

$total_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM log_tb WHERE del=1 AND log_page='index' AND log_operation='login' AND log_status='successful' $report_search"))+0;
$invalid_user_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM log_tb WHERE del=1 AND log_page='index' AND log_operation='login' AND log_status='unsuccessful'  $report_search"))+0;

$total_success_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM log_tb WHERE del=1  AND log_status='successful' $report_search"))+0;
$total_failure_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM log_tb WHERE del=1  AND log_status!='successful' $report_search"))+0;

$total_account_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM log_tb AS A WHERE del=1  AND (log_page='account_edit.php' OR log_page='account_add.php')  AND log_status='successful' $report_search"))+0;
$total_authentication_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM log_tb AS A WHERE del=1 AND (log_page='authentication.php') AND log_status='successful' $report_search"))+0;




if($active_logins>$not_logged_in)
$not_logged_in=$active_logins-$not_logged_in;
else
$not_logged_in=0;


if($i%2==0)
$td_bgcolor='class="td_bottom_border_color"';
else
$td_bgcolor='class="td_bottom_border"';

$final_log_details[0].='<tr '.$td_bgcolor.'>
<td  valign="top"><p class="class_name" style="padding-left:10px;">'.$report_label.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;"><p class="class_name">'.$total_logins.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;"><p class="class_name">'.$invalid_user_logins.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_account_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_authentication_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_success_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_failure_operation.'</p></td>
</tr>';

}

$final_log_details[0].='</table></div>
</div>

';



/************************CIS- Staff*****************/



$final_log_details[0].='
<div class="col-sm-4 dashboard-container"">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-bar-chart"></i>
      </span>
      <h3>Staff Login - Activities</h3>
  </div>
  <div class="dashboard-panel no-padding" style="height:270px;">

<table  cellpadding="0" cellspacing="0" class="table table-bordered">
<tr class="td_head_color">
  <td width="150" valign="top"><p class="staff_period">Day</p></td>
<td width="50" valign="top" align="right" ><p class="staff_period floatnone">#Success</p></td>
<td width="50" valign="top" align="right" nowrap><p class="staff_period floatnone">#Failed</p></td>
<td width="50" valign="top" align="right" style="display:none"><p class="staff_period floatnone">#Account</p></td>
<td width="50" valign="top" align="right" style="display:none"><p class="staff_period floatnone">#Auth.</p></td>
<td width="50" valign="top" align="right" nowrap style="display:none"><p class="staff_period floatnone">#Vaild Op.</p></td>
<td width="50" valign="top" align="right" nowrap style="display:none"><p class="staff_period floatnone">#Invalid Op.</p></td>
  </tr> ';

for($i=0;$i<sizeof($date_search_details[0]);$i++)
{
$report_label=$date_search_details[0][$i];
$report_date=$date_search_details[1][$i];
$report_search=$date_search_details[2][$i];

$total_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_log_tb WHERE del=1 AND log_page='index' AND log_operation='login' AND log_status='successful' $report_search"))+0;
$invalid_user_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_log_tb WHERE del=1 AND log_page='index' AND log_operation='login' AND log_status='unsuccessful'  $report_search"))+0;

$total_success_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_log_tb WHERE del=1  AND log_status='successful' $report_search"))+0;
$total_failure_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_log_tb WHERE del=1  AND log_status!='successful' $report_search"))+0;

$total_account_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_log_tb AS A WHERE del=1  AND (log_page='account_edit.php' OR log_page='account_add.php')  AND log_status='successful' $report_search"))+0;
$total_authentication_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_log_tb AS A WHERE del=1 AND (log_page='authentication.php') AND log_status='successful' $report_search"))+0;




if($active_logins>$not_logged_in)
$not_logged_in=$active_logins-$not_logged_in;
else
$not_logged_in=0;


if($i%2==0)
$td_bgcolor='class="td_bottom_border_color"';
else
$td_bgcolor='class="td_bottom_border"';

$final_log_details[0].='<tr '.$td_bgcolor.'>
<td  valign="top"><p class="class_name" style="padding-left:10px;">'.$report_label.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;"><p class="class_name">'.$total_logins.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;"><p class="class_name">'.$invalid_user_logins.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_account_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_authentication_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_success_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_failure_operation.'</p></td>
</tr>';

}

$final_log_details[0].='</table></div>
</div>

';


/************************CIS- Student*****************/

$final_log_details[0].='


<div class="col-sm-4 dashboard-container"">
  <section class="panel">
  <div class="revenue-head">
      <span>
          <i class="icon-bar-chart"></i>
      </span>
      <h3>Student Login - Activities</h3>
  </div>
  <div class="dashboard-panel no-padding" style="height:270px;">

<table  cellpadding="0" cellspacing="0" class="table table-bordered">
<tr class="td_head_color">
  <td width="150" valign="top"><p class="staff_period">Day</p></td>
<td width="50" valign="top" align="right" ><p class="staff_period floatnone">#Success</p></td>
<td width="50" valign="top" align="right" nowrap><p class="staff_period floatnone">#Failed</p></td>
<td width="50" valign="top" align="right" style="display:none"><p class="staff_period floatnone">#Account</p></td>
<td width="50" valign="top" align="right" style="display:none"><p class="staff_period floatnone">#Auth.</p></td>
<td width="50" valign="top" align="right" nowrap style="display:none"><p class="staff_period floatnone">#Vaild Op.</p></td>
<td width="50" valign="top" align="right" nowrap style="display:none"><p class="staff_period floatnone">#Invalid Op.</p></td>
  </tr> ';

for($i=0;$i<sizeof($date_search_details[0]);$i++)
{
$report_label=$date_search_details[0][$i];
$report_date=$date_search_details[1][$i];
$report_search=$date_search_details[2][$i];

$total_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_log_tb WHERE del=1 AND log_page='index' AND log_operation='login' AND log_status='successful' $report_search"))+0;
$invalid_user_logins=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_log_tb WHERE del=1 AND log_page='index' AND log_operation='login' AND log_status='unsuccessful'  $report_search"))+0;

$total_success_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_log_tb WHERE del=1  AND log_status='successful' $report_search"))+0;
$total_failure_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_log_tb WHERE del=1  AND log_status!='successful' $report_search"))+0;

$total_account_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_log_tb AS A WHERE del=1  AND (log_page='account_edit.php' OR log_page='account_add.php')  AND log_status='successful' $report_search"))+0;
$total_authentication_operation=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_log_tb AS A WHERE del=1 AND (log_page='authentication.php') AND log_status='successful' $report_search"))+0;




if($active_logins>$not_logged_in)
$not_logged_in=$active_logins-$not_logged_in;
else
$not_logged_in=0;


if($i%2==0)
$td_bgcolor='class="td_bottom_border_color"';
else
$td_bgcolor='class="td_bottom_border"';

$final_log_details[0].='<tr '.$td_bgcolor.'>
<td  valign="top"><p class="class_name" style="padding-left:10px;">'.$report_label.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;"><p class="class_name">'.$total_logins.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;"><p class="class_name">'.$invalid_user_logins.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_account_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_authentication_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_success_operation.'</p></td>
<td  valign="top" style="text-align:right; padding-right:15px;display:none;"><p class="class_name">'.$total_failure_operation.'</p></td>
</tr>';

}

$final_log_details[0].='</table></div>
</div>

';

$json=json_encode($final_log_details);
file_put_contents($jfile_name, utf8_encode($json));


    
//}

?>
<div class="col-sm-12">
<section class="panel"><div class="col-sm-12">
  <div class="row "><br>
    <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  >
      <label for="s_date" class="control-label col-sm-1">Date<span class="text-danger" >*</span></label>
    <div class="col-sm-2"><input name="s_date" type="text" class="form-control calendar" id="s_date"  maxlength="10" value="<?PHP   echo $c_date_type_5;?>" onchange="this.form.submit()"/></div>
    <?PHP echo ($c_date==date('Y-m-d')?'':'<div class="col-sm-2"><a href="log_dashboard.php"><input name="Submit" type="button" class="btn btn-sm btn-primary" value="Today" /></a></div> '); ?> 
    
  <div class="col-sm-1"><?PHP   echo  $log_details_temp ?> </div>

  <div class="col-sm-2">
        <textarea id="idcard_style_id" style="display:none;"><?PHP   $style_txt=$basic_style_details_array['basic']; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
<button  style="display:none" class="btn btn-info pull-right" name="Submit" type="button" value="Print" onclick="callPrintContent('printContent','1','idcard_style_id','')"><i class=" icon-printer" ></i> Print</button><br><br>
</div>
</form>
</div>
</div>
</section>
</div>
  <div class="row ">
<div class="col-sm-12" id="printContent">
  <div class="col-sm-12 ">
  <section class="panel">
  <div ><h4 style="padding:10px;"><?PHP echo ($c_date==date('Y-m-d')?"Last Updated On :" .$last_modified_date:' '); ?></strong></h4>
  </div></section></div>
<?PHP   echo $final_log_details[0]; ?>
</div></div>
   </div> </aside></div>
          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; 
    if($id_cards_details) echo "$(document).ready(function() { callPrintContent('printContent','0','idcard_style_id') });";
   ?>
<script>
$(document).ready(function() {
 $('#s_date').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0 , endDate: new Date() });
});

 
</script>
  </body>
</html>
