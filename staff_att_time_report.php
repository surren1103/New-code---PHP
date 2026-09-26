<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;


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
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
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

       <section class="panel">
         <div class="panel-body">
           <div class="form">
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
   <div class="form-group ">
      <div class="col-xs-3" id="category_search" <?PHP echo $hide_2 ?>><select name="search_category" id="search_category" class="form-control" > <option value="All">All</option> <?PHP
       $sql_c_academic="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' ORDER BY A.job_category ASC ";
       $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
       while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
       {
         $ct_id=$row_c_academic[0];
         $category_name=$row_c_academic[1];
         if(($ct_id==$_POST['search_category']))
         echo '<option value="'.$ct_id.'"  selected>'.$category_name.'</option>';
         else
         echo '<option value="'.$ct_id.'"  >'.$category_name.'</option>';
       }
       ?>
        </select></div>      <div class="col-xs-1"><input name="Submit" type="submit" class="btn btn-lg btn-info btn-sm pull-right" value="Go"   /> </div>
	<?PHP if($_POST['search_category']){ ?>	<div class="col-xs-6  text-right">
            <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_span','1','')" />

          </div> <?PHP } ?></div>
<?PHP  $att_header=array();
  $att_header[0]='Attendance Timing';
  callPrintHeader($att_header,'1');  ?>
<div class="form-group ">
      <div class="col-sm-12" id="form_details_span">

      <?PHP
if($_SERVER['REQUEST_METHOD']=='POST')
        {


              $search_string=$_POST['search_category'];

			  if ($search_string!='All')
			  $search_input_list= ' AND job_category LIKE "%'.$search_string.'%" ';
		      else
              $search_input_list='';


  $final_student_profile='<div class="row" id="print_content"><div class="col-sm-12 student_container2" >
'.$hd_input_value.'
<table cellpadding="3" cellspacing="0" class="table table-bordered" style="background-color:#fff;">
<thead>
<tr>
<th nowrap width="5%" align="left" rowspan="2">S.No.</th>
<th nowrap width="5%" align="left" nowrap rowspan="2">Staff ID</th>
<th nowrap width="20%" align="left" nowrap rowspan="2">Staff Name</th>
<th nowrap width="10%" align="left" nowrap rowspan="2">Payroll Type</th>
<th nowrap width="10%" align="left" nowrap rowspan="2" class="text-center">Att.<br>Authentication </th>
<th nowrap width="50%" height="15" align="center" nowrap colspan="5" class="text-center">Attendance Timing</th>
</tr>
<tr>
<th width="20%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">From</th>
<th width="20%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">To</th>
<th width="15%" valign="middle" align="center" bgcolor="#DDDDDD">IN</th>
<th width="15%" valign="middle" align="center" bgcolor="#DDDDDD">OUT</th>
<th width="30%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Working Days</th>
</tr>
</thead><tbody>';
$staff_order=getstaffOrder();
$staff_order_str="";
if($staff_order)
$staff_order_str=" ORDER BY FIELD(id, $staff_order)";

 $sql_stu="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW()))  $search_input_list $staff_order_str ";
 //echo $sql_stu;
//$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
$wcounter=0;
 while(($row_search=mysqli_fetch_array($result_stu))!=false)
    {
 // $row_search=mysqli_fetch_array($result_stu);
  $st_id=$row_search['id'];
  $staff_id=$row_search['staff_id'];
  $staff_name=$row_search['staff_name'];
  $staff_initial=$row_search['staff_initial'];
  $staff_title=$row_search['staff_title'];
  $att_category=$row_search['att_category'];

  $st_id=stripslashes($st_id);
  $staff_id=stripslashes($staff_id);
  $staff_name=stripslashes($staff_name);
  $staff_initial=stripslashes($staff_initial);
  $staff_title=stripslashes($staff_title);
  if($staff_title)$staff_title.='. ';

  $path1="files/staff_idcard/".$staff_id.".png";
  if(file_exists($path1))
  $student_photo_link="<img src='$path1' width=80 height=100 />";


  $sql_cat='SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC';
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
  {
  $id_1=$rows_cat['id'];
  $payroll_type_1=$rows_cat['payroll_type'];
  $payroll_type_1=stripslashes($payroll_type_1);
  if($att_category==$id_1)
  $attendance_option_details="$payroll_type_1";
  else
  $attendance_option_details=" ";
  }


  $sql_cat='SELECT * FROM staff_att_auth WHERE del=1 AND staff_id="'.$st_id.'" AND auth_type="defaulter" ';
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  $rows_cat = mysqli_fetch_array($result_cat);
  $df_id=$rows_cat['id'];
  $authority_id=$rows_cat['authority_id'];





  $sql_cat="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_name ASC, staff_initial ASC";
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
  {


        $d_cat_id=$rows_cat['id'];
  			$d_cat_staff_id=$rows_cat['staff_id'];
  			$d_cat_staff_title=$rows_cat['staff_title'];
  			$d_cat_staff_name=$rows_cat['staff_name'];
  			$d_cat_staff_initial=$rows_cat['staff_initial'];

				if($d_cat_staff_title)$d_cat_staff_title.='.';
  			$d_cat_staff_name=stripslashes(trim($d_cat_staff_title.$d_cat_staff_name.' '.$d_cat_staff_initial));

  if($authority_id==$d_cat_id)
  $attendance_auth_details="$d_cat_staff_name - $d_cat_staff_id";
  else
  $attendance_auth_details="";
  }

$final_student_profile_temp='';
$final_student_profile_temp1='';
 $days = array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday');
 $sql_group="SELECT att_group, from_date, to_date, from_time, to_time, GROUP_CONCAT(days SEPARATOR ','), GROUP_CONCAT(id SEPARATOR ',') FROM staff_att_time  WHERE del=1 AND staff_id='".$st_id."' GROUP BY att_group ORDER BY att_group ASC";
 $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
 $ecounter=0;
 if(mysqli_num_rows($result_group)>0)
 {
 while(($row_group=mysqli_fetch_array($result_group))!=false)
 {
 $g_group=$row_group[0];
 $g_from_date=$row_group[1];
 $g_to_date=$row_group[2];
 $g_from_time=$row_group[3];
 $g_to_time=$row_group[4];
 $g_days=$row_group[5];
 $g_id=$row_group[6];

 if($g_from_date && $g_from_date!='0000-00-00')
 $g_from_date=date('d-m-Y',strtotime($g_from_date));
 else
 $g_from_date='';

 if($g_to_date && $g_to_date!='0000-00-00')
 $g_to_date=date('d-m-Y',strtotime($g_to_date));
 else
 $g_to_date='';
 $g_from_time=substr($g_from_time,0,-3);
 $g_to_time=substr($g_to_time,0,-3);

 $g_days_array=explode(',',$g_days);
 $g_id_array=explode(',',$g_id);

  $temp_day_str='';
 foreach($days as  $d_label)
 {
 if(in_array($d_label,$g_days_array)==true)
 $temp_day_str.=ucwords($d_label).'<br>';
 else
 $temp_day_str.='';
 }

if($final_student_profile_temp=='')
$final_student_profile_temp='
 	   <td valign="middle" nowrap="nowrap">'.$g_from_date.'</td>
 	   <td valign="middle" nowrap="nowrap">'.$g_to_date.'</td>
 	   <td valign="middle" nowrap="nowrap">'.$g_from_time.'</td>
 	   <td valign="middle" nowrap="nowrap">'.$g_to_time.'</td>
      <td valign="middle" nowrap="nowrap">'.$temp_day_str.'</td> ';
else
$final_student_profile_temp1.='<tr>
       	   <td valign="middle" nowrap="nowrap">'.$g_from_date.'</td>
       	   <td valign="middle" nowrap="nowrap">'.$g_to_date.'</td>
       	   <td valign="middle" nowrap="nowrap">'.$g_from_time.'</td>
       	   <td valign="middle" nowrap="nowrap">'.$g_to_time.'</td>
            <td valign="middle" nowrap="nowrap">'.$temp_day_str.'</td> </tr>';
 $ecounter++;
 }
 }


$rowspan='';
if($ecounter>1)
$rowspan=" rowspan='$ecounter' ";
 ////////////////////////////////Admission //////////////////////////////
 $final_student_profile.='<tr>
 <td  height="30"   '.$rowspan.'>'.($wcounter+1).'</td>
<td '.$rowspan.'>'.$staff_id.' </td>
<td '.$rowspan.'>'.trim($staff_title.$staff_name.' '.$staff_initial).'</td>
<td '.$rowspan.'>'.$attendance_option_details.' </td>
<td '.$rowspan.'> '.$attendance_auth_details.'</td>
'.$final_student_profile_temp.'</tr>
'.$final_student_profile_temp1;

 $wcounter++;

}//last while
 $final_student_profile.='</tbody></table>';
echo $final_student_profile;

}//last if



echo '';
}//post if

      ?>
      </div>
      </div>
    </form>

            </div>
          </div>
        </section>
  </aside>
  </div>

  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic']; ?>


  </body>
</html>
