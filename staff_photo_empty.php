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
  if($_POST['Submit']=='Update')
  {
  $bs_post_data = print_r($_REQUEST, true);
  $bs_post_data =addslashes($bs_post_data);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);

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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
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
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Category
      </label>
      </div>
      <div class="form-group ">

 <div class="col-sm-12" > <select name="search_category[]" multiple="multiple" id="search_category" class="form-control multiple_check" >

   <?PHP
     // search_category[] is only present in $_POST once the form has been
     // submitted with a selection; on first load in_array() below would
     // otherwise receive null, which is a fatal TypeError under PHP 8.
     $search_category_ref=$_POST['search_category'] ?? array();
   $sql_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, category_name FROM  edu_setup_tb WHERE category="Category" ORDER BY category_order ASC');
   $job_category_search='';
   while(($row_cat=mysqli_fetch_array($sql_cat))!=false)
   {
   $job_id=$row_cat['id'];
   $job_designation=$row_cat['category_name'];
   $job_category_array[$job_id]=stripslashes($job_designation);
   if(in_array($job_id,$search_category_ref)==true)
   {
     $job_category_search.=' job_category="'.$job_id.'" OR';
     echo '<option value="'.$job_id.'" selected>'.$job_designation.' </option>';
   }
   else
   echo '<option value="'.$job_id.'" >'.$job_designation.' </option>';

   }

      ?>
    </select></div>

      </div>
      <div class="form-group ">
        <div class="col-sm-offset-2  col-sm-8">
        <button class="btn btn-danger" name="Submit" type="submit" value="Update">Go</button>
           </div>
      </div>

      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
        <?PHP

        if($job_category_search)
        {
          $job_category_search=" AND (".substr($job_category_search,0,-2).") ";

          $att_header=array();
          $att_header[0]='Photo Empty';
          callPrintHeader($att_header);

        ?>
        <div class="row"><div class="col-sm-12  padding-tb15">
        <section class="panel">

          <div class="panel-body">
          <div class="form">
          <div class="form-group">
             <div class="col-sm-8">
             </div>
              <div class="col-sm-4">
               <input name="Submit2" type="button" class="btn btn-info" id="Submit" onclick="callPrintContent('printContent','1','')" value="Print" />
              </div>
           </div>
           <div class="form-group" id="printContent">
              <div class="col-sm-12">
             <?PHP

         		echo '<table border="8" cellpadding="10" cellspacing="10" class="table table-bordered">
         		<thead><tr>
            <th>S.No.</th>
            <th>Staff ID</th>
            <th>Staff Name</th>
            <th>Category </th>
            <th>Designation </th>
            </tr>
            </thead>
            <tbody>
            ';
$department_array=array();
$designation_array=array();
$scounter=0;
$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['name'];
$category_name=stripslashes($category_name);
$department_array[$c_id]=$category_name;
}
$sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['name'];
$category_name=stripslashes($category_name);
$designation_array[$c_id]=$category_name;
}

$sql_student="select staff_id, staff_name, staff_initial, staff_title, job_category, id from staff_profile_tb where del=1 $job_category_search AND  ( releaving_date='0000-00-00' OR releaving_date >date(now())) ORDER BY staff_id ASC ";
$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
$result_count=mysqli_num_rows($result_student);
while(($rows_student=mysqli_fetch_array($result_student))!=false)
{

$a_no=$rows_student[0];
$s_name=$rows_student[1];
$s_initial=$rows_student[2];
$s_title=$rows_student[3];
$s_category=$rows_student[4];
$s_id=$rows_student[5];


    if(trim($s_title))
    $s_title=$s_title.'. ';

    if(trim($s_initial)!='')	$s_initial='. '.trim($s_initial);
    $s_name=trim($s_title.$s_name.$s_initial);

$virtual_path="files/staff_idcard/".$a_no.".png";
if(!file_exists($virtual_path))
{

  $department='';
  $designation='';
  $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id' AND is_academic=1 ORDER BY id DESC";
  $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
  if(mysqli_num_rows($result_search)>0)
  {
  $row_search=mysqli_fetch_array($result_search);
  $e_department=$row_search['department'];
  $e_designation=$row_search['designation'];

  $designation=$designation_array[$e_designation];
  $department=$department_array[$e_department];


  }

echo '<tr>
    <td>'.($scounter+1).'</td>
    <td>'.$a_no.'</td>
    <td>'.$s_name.'</td>
    <td>'.$job_category_array[$s_category].'</td>
    <td>'.$designation.'</td></tr>';


$scounter++;
}
}


         				  echo '</tbody></table>';





            ?>
           </div>
           </div>
          </div>
          </div>
          </section>
          </div></div>
        <?PHP }

        ?>

      </div>
    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
   <script>
       function callSearchOption()
       {
         var sopt=document.getElementsByName('search_by');
         if(sopt[0].checked==true){
           document.getElementById('batch_search_span').style.display='block';
           document.getElementById('year_search_span').style.display='none';
         }
         else {
           document.getElementById('batch_search_span').style.display='none';
           document.getElementById('year_search_span').style.display='block';

         }
       }
      $(document).ready(function() {$('.multiple_check').change(function(){}).multipleSelect({filter: true});
        callSearchOption(); });
   </script>
  </body>
</html>
