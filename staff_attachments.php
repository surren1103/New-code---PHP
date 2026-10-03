<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update')
  {
    $s_id=$_POST['staff_id'];
    $att_id=$_POST['att_id'];
    $a_id=$_POST['a_id'];
    $attached_file=$_POST['attached_file'];
    $attached_no=$_POST['attached_no'];
    $s_id=addslashes($s_id);
    for($i=0;$i<sizeof($a_id);$i++)
    {
      $f_a_id=addslashes($a_id[$i]);
      $f_att_id=addslashes($att_id[$i]);
      $f_attached_file=addslashes($attached_file[$i]);
      $f_attached_no=addslashes($attached_no[$i]);
      if($f_a_id && ($f_attached_file || $attached_no) && $f_att_id=='')
      {
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_attachment_tb(s_id, attach_id, attach_no, attach_file,  created_dt, created_ip, created_by)values('$s_id', '$f_a_id', '$f_attached_no', '$f_attached_file', '$a_user_dt', '$a_user_ip', '$a_username')");
      }
      else if($f_att_id) {
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_attachment_tb SET
        attach_no='$f_attached_no',
        attach_file='$f_attached_file',
        del=1,
        updated_dt='$a_user_dt',
        updated_ip='$a_user_ip',
        updated_by='$a_username'
        where
        id='$f_att_id' ");
      }
    }

    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful',$s_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';


    }
    else
    {
     ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Unsuccessful',$s_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
    $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please Try later...</div>';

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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-3">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2=$c3='';
        if($search_by_ref=='category')
        $c3='checked';
        else if($search_by_ref=='staff_id')
        $c2='checked';
        else
        $c1='checked';
        $hide_1=$hide_2=' style="display:none;" ';
        if($search_by_ref=='category')
        $hide_2='';
        else
        $hide_1='';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Search By
      </label>
      <div class="col-sm-12">
        <label>  <input name="search_by" type="radio" value="name" <?PHP echo $c1 ?>  onclick="callSearchOption()"/>
           Name</label>
        <label>  <input name="search_by" type="radio" value="staff_id" <?PHP echo $c2 ?>  onclick="callSearchOption()"/>
           Staff ID </label>
        <label>  <input name="search_by" type="radio" value="category" <?PHP echo $c3 ?> onclick="callSearchOption()"/>
            Category </label>
      </div>
      </div>
      <div class="form-group ">
        <div class="col-xs-10" id="rollno_search" <?PHP echo $hide_1 ?>><input name="search_input" type="text" class="form-control" id="search_input"  value="<?PHP echo $_POST['search_input']; ?>" /></div> <div class="col-xs-10" id="category_search" <?PHP echo $hide_2 ?>><select name="search_category" id="search_category" class="form-control" >
        <option value="">--Select--</option> <?PHP
        $sql_c_academic="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1  AND B.category='Category' ORDER BY A.job_category ASC ";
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
         </select></div>      <div class="col-xs-2"><input name="Submit" type="button" class="btn btn-info btn-sm pull-right" value="Go" onClick="callstaffDetails()"  /> </div> </div>
      <div class="form-group" id="sResult_pane">
      <?PHP
      $final_search_result=array();
          $search_opt=0;
          $st_id=$_POST['st_id'];
        if($_SERVER['REQUEST_METHOD']=='POST')
        {
          $search_string=$_POST['search_input'];
          if($search_by_ref=='category')
          {
            $search_opt=3;
            $search_string=$_POST['search_category'];
          }
          else if($search_by_ref=='staff_id')
            $search_opt=2;
          else
            $search_opt=1;
          if($search_string && $search_opt)
          {
            include_once("staff_attachments_more.php");
            $temp_result=searchByStaffId($search_string, $search_opt,  $st_id);
            $final_search_result=explode('^^^^^',$temp_result);
          }
          else
            $search_opt=0;
          echo $final_search_result[0];
        }
        if($search_opt==0){
            $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 ORDER BY staff_name ASC, staff_initial ASC LIMIT 0,50";
            $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
            while(($row_section=mysqli_fetch_array($result_sub))!=false)
              {
                  $s_id=$row_section['id'];
            			$staff_id=$row_section['staff_id'];
            			$staff_title=$row_section['staff_title'];
            			$staff_name=$row_section['staff_name'];
            			$staff_initial=$row_section['staff_initial'];
            			$staff_releving=$row_section['releaving_date'];
            			
            			$rstr='';
            			if($staff_releving!='0000-00-00' && strtotime(date('Y-m-d'))>strtotime($staff_releving))
            			$rstr='<span style="color:red;font-style: italic;font-size: 10px;">Resigned</span>';

          				if($staff_title)$staff_title.='. ';
            			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial)).' &nbsp;'.$rstr;
            			$st_color='';
            			if($st_id==$s_id)
            			{
            			include_once("staff_attachments_more.php");
            			$final_search_result[1]=staff_profile_details($s_id);
            			$st_color=' style="color:#7AB12C;"';
            			}

            			echo '<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.'>'.$staff_id.' - '.$staff_name.'</button>';
              }
        }
      ?>
      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
    <?PHP   if($final_search_result[1])echo $final_search_result[1];
    echo $report; ?>
      </div>
    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic']; ?>

   <script src="staff_attachments.js" type="text/javascript"></script>
   <?PHP if($final_search_result[1]) echo '<script>$(document).ready(function() { add_listner() });</script>'; ?>
  </body>
</html>
