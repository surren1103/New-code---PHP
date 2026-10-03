<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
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
    $st_id=$_POST['st_id'];
    $department=$_POST['department'];
    $ex_id=$_POST['ex_id'];
    $designation=$_POST['designation'];
    $unit_type=$_POST['unit_type'];
    $from_date=$_POST['from_date'];
    $to_date=$_POST['to_date'];
    $is_academic=$_POST['is_academic'];
    if($st_id && is_numeric($st_id))
    {
     
    $attach_condition1 = $_FILES['releaving_attachment']['name'];
    $releaving_attachment_link ='';
    /*********************Upload Condition One*********************/
    if( $attach_condition1 !="")
    {
    $path_info = pathinfo($_FILES['releaving_attachment']['name']);
    // remove escape characters from $_POST array
    $fileSize = $_FILES['releaving_attachment']['size'];
    $fileSize= $fileSize/1024;
    if($fileSize<4120)
    {
    if(!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg','png','pdf','doc','docx')))//array('jpeg','gif','jpg')
    {
    //  die ("Cannot Upload This Type of File:: Only MS Word Format");
    $insert_count="1";

    $report = "<div id='bottom_error_message'><p class='wrong'>Please Upload  PNG,JPEG,GIF,PDF, DOC, DOCX Formats...</p></div>";
      $report_top = "<p class='top_wrong'>Please Upload  PNG,JPEG,GIF,PDF, DOC, DOCX Formats...</p>"; 
    }else{ 
    // remove escape characters from $_POST array
    $fileName = $_FILES['releaving_attachment']['name'];
    $tmpName  = $_FILES['releaving_attachment']['tmp_name'];
    $fileSize = $_FILES['releaving_attachment']['size'];
    $fileType = $_FILES['releaving_attachment']['type'];

    $fp      = fopen($tmpName, 'r');
    $content = fread($fp, filesize($tmpName));
    $content = addslashes($content);
    fclose($fp);

    if(!get_magic_quotes_gpc())
    {
    $fileName = cis_safe_upload_filename($fileName);
    $fileName = addslashes($fileName);
    }
    //generate random number
    $random_digit=rand(0000,9999);
    $new_file_name=$random_digit.$fileName;
    //echo "New_file_name".$new_file_name;
    $path= "files/staff_documents/".$new_file_name;

    // ***********************************
    //if(copy($HTTP_POST_FILES['p_picture']['tmp_name'], $path))
    if(copy($_FILES['releaving_attachment']['tmp_name'], $path))
    { }
    else
    {
    echo "Error";
    }
    }//else condition for jpeg document file
    $releaving_attachment_link =str_replace(" ","%20",$new_file_name); 
    }else
    {
    $insert_count="1"; 
    $report = "<div id='bottom_error_message'><p class='wrong'>Image Size Must be less than 5 MB...</p></div>";
    $report_top = "<p class='top_wrong'>Image Size Must be less than 5 MB...</p>"; 
    }
    }
    else
    {
    $releaving_attachment_link=$_POST['hd_releaving_attachment'];
    }
    $releaving_date=$_POST['releaving_date'];
    $releaving_info=$_POST['releaving_info'];
    if($releaving_date!='')
    $releaving_date=date('Y-m-d',strtotime($releaving_date));
    $releaving_info=addslashes($releaving_info); 
     
    $sql_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT releaving_date, releaving_info, releaving_attachment FROM staff_profile_tb WHERE del=1 and id='$st_id' ")); 
    if($sql_stu[0]=='0000-00-00')$sql_stu[0]='';
    if($sql_stu[0]!=$releaving_date || $sql_stu[1]!=$releaving_info || $sql_stu[2]!=$releaving_attachment_link){
    $update_query="UPDATE staff_profile_tb SET 
    releaving_date='".$releaving_date."',
    releaving_info='".$releaving_info."',
    releaving_attachment ='".$releaving_attachment_link."', 
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$st_id."'"; 
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query); 
    }
     
    $u_query="UPDATE staff_designation_tb SET
    del=0,
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE staff_id='".$st_id."'";
    mysqli_query($GLOBALS["__CIS_MYSQLI"], $u_query);
    for($e=0;$e<sizeof($department);$e++)
    {
    $t_department=addslashes($department[$e]);
    $t_designation=addslashes($designation[$e]);
    $t_unit_type=addslashes($unit_type[$e]);
    $t_is_academic=addslashes($is_academic[$e]);
    if($from_date[$e])
    $t_from_date=date('Y-m-d',strtotime($from_date[$e]));
    else
    $t_from_date='';
    if($to_date[$e])
    $t_to_date=date('Y-m-d',strtotime($to_date[$e]));
    else
    $t_to_date='';
    $t_id=addslashes($ex_id[$e]);
    if($t_designation && $t_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_designation_tb(staff_id, department, designation, is_academic, unit_type, from_date, to_date,  created_dt, created_ip, created_by ) VALUES ('$st_id', '$t_department', '$t_designation', '$t_is_academic', '$t_unit_type', '$t_from_date', '$t_to_date', '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else if($t_id)
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_designation_tb SET
    department='".$t_department."',
    designation='".$t_designation."',
    unit_type='".$t_unit_type."',
    from_date='".$t_from_date."',
    to_date='".$t_to_date."',
    is_academic='".$t_is_academic."',
    del='1',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$t_id."' ");
    }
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
  $log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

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
        <label>    <input name="search_by" type="radio" value="name" <?PHP echo $c1 ?>  onclick="callSearchOption()"/>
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
         </select></div>   <div class="col-xs-2"><input name="Submit" type="button" class="btn btn-info btn-sm pull-right" value="Go" onclick="callstaffDetails()"  /> </div> </div>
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
            include_once("staff_designation_edit_more.php");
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

          				if($staff_title)$staff_title.='. ';
            			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial));
                  $st_color='';
            			if($st_id==$s_id)
            			{
                  include_once("staff_designation_edit_more.php");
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
  <?PHP
  $department_str='';
  $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);
  $department_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
}?>
 <textarea id="e_hd_department" style="display:none;"><?PHP echo $department_str ?></textarea>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?>
   <script src="staff_designation.js?v=1" type="text/javascript"></script>
 <?PHP if($final_search_result[1]) echo '<script>$(document).ready(function() { callDatepicker() });</script>'; ?>
  </body>
</html>
