<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs
$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Save' && $st_id)
  {

    $p_title=$_POST['p_title'];
    $p_author=$_POST['p_author'];
    $p_journal=$_POST['p_journal'];
    $p_name=$_POST['p_name'];
    $p_location=$_POST['p_location'];
    $p_month=$_POST['p_month'];
    $p_year=$_POST['p_year'];
    $p_volume=$_POST['p_volume'];
    $p_main=$_POST['p_main'];
    $p_points=$_POST['p_points'];
    $p_abstract=$_POST['p_abstract'];
    $p_links=$_POST['p_links'];
    $p_links_1=$_POST['p_links_1'];
    $p_links_2=$_POST['p_links_2'];
    $p_page=$_POST['p_page'];
    
    $p_authorship=$_POST['p_authorship'];
    $p_category=$_POST['p_category'];

    $p_title=addslashes($p_title);
    $p_author=addslashes($p_author);
    $p_journal=addslashes($p_journal);
    $p_name=addslashes($p_name);
    $p_location=addslashes($p_location);
    $p_month=addslashes($p_month);
    $p_year=addslashes($p_year);
    $p_volume=addslashes($p_volume);
    $p_main=addslashes($p_main);
    $p_points=addslashes($p_points);
    $p_abstract=addslashes($p_abstract);
    $p_links=addslashes($p_links);
    $p_links_1=addslashes($p_links_1);
    $p_links_2=addslashes($p_links_2);
    $p_page=addslashes($p_page);

$new_file_name='';
$insert_count=0;
    $attach_condition1 = $_FILES['p_attachment']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['p_attachment']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['p_attachment']['size'];
$fileSize= $fileSize/1024;
if($fileSize<500)
{
if (!in_array(strtolower($path_info['extension']),array('pdf','jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only Image Format");
$insert_count="1";
 $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Wrong!</strong> Please Upload  PDF,PNG,JPEG,JPG Formats...<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}else{

// remove escape characters from $_POST array
$fileName = $_FILES['p_attachment']['name'];
$tmpName  = $_FILES['p_attachment']['tmp_name'];
$fileSize = $_FILES['p_attachment']['size'];
$fileType = $_FILES['p_attachment']['type'];

$fp      = fopen($tmpName, 'r');
$content = fread($fp, filesize($tmpName));
$content = addslashes($content);
fclose($fp);

if(!get_magic_quotes_gpc())
{
$fileName = addslashes($fileName);
}
//generate random number
$random_digit=rand(0000,9999);
$new_file_name=$random_digit.$fileName;
//echo "New_file_name".$new_file_name;
$path= "../files/publication_docs/".$new_file_name;

// ***********************************
//if(copy($HTTP_POST_FILES['p_picture']['tmp_name'], $path))(some timesthis code  works in some servers)
if(copy($_FILES['p_attachment']['tmp_name'], $path))//(some times this code works in some servers)
{ }
else
{
echo "Error";
}
}//else condition for jpeg document file



}else
{
$insert_count="1";
 $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Wrong!</strong>  File Size Must be less than 500 KB..<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
}
}


if($insert_count==0)
{
  $update_query="INSERT INTO staff_publication_tb (staff_id, p_title_name, p_author_name, p_journal, p_journal_name, p_location, p_month, p_year, p_volume, p_main, p_points, p_abstract, p_download_link, p_download_link_1, p_download_link_2, p_page,p_attachment,p_category,p_authorship, created_dt, created_ip, created_by) VALUES('$st_id', '$p_title', '$p_author', '$p_journal', '$p_name', '$p_location', '$p_month', '$p_year', '$p_volume', '$p_main', '$p_points', '$p_abstract', '$p_links', '$p_links_1', '$p_links_2', '$p_page','$new_file_name','$p_category','$p_authorship', '$a_user_dt', '$a_user_ip', '$a_username' )";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $update_query);  
}
    

    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
    insert_log($log_object);
    $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are added... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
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
	<?PHP   echo $basic_style_details_array['basic']; ?>

  </head>

  <body data-layout="horizontal" data-topbar="dark" >

    <!-- <body data-layout="horizontal"> -->

    <!-- Begin page -->
    <div id="layout-wrapper">

      <!--header start-->
      <?PHP     require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <!--<?PHP    /* require('sidebar.php'); */?>-->
      <!--sidebar end-->
      <!--main content start-->
     <div class="hori-overlay"></div>
    


        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">
            <div class="page-content">
                <div class="container-fluid">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-12 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="card">
                       <div class="card-body">

						  <div class="form">
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >


<div class="form-group  col-sm-4 mt-3  ">
<label for="p_journal" class="control-label col-sm-12">Journal / Conference <span class="text-danger" >*</span></label>
<div class="col-sm-12">
  <select name="p_journal" id="p_journal" class="form-select" onchange="call_publication_type()" required>
      <option value="">--Select--</option>
      <option value="National Journal">National Journal</option>
      <option value="International Journal">International Journal</option>
      <option value="National Conference">National Conference</option>
      <option value="International Conference">International Conference</option>
      <option value="National Seminar">National Seminar</option>
      <option value="International Seminar">International Seminar</option>
      <option value="National Workshop">National Workshop</option>
      <option value="International Workshop">International Workshop</option>
      <option value="National Symposium">National Symposium</option>
      <option value="International Symposium">International Symposium</option>
      <option value="Book">Book</option>
      <option value="Other">Other</option>
    </select>
</div>
</div>

<div class="form-group col-sm-4 mt-3   ">
<label for="p_name" class="control-label col-sm-12">Name of Publication  <span class="text-danger" >*</span></label>
<div class="col-sm-12">
<input name="p_name" type="text" class="form-control" required id="p_name"  maxlength="255" />
</div>
</div>

<div class="form-group col-sm-4 mt-3   ">
<label for="p_title" class="control-label col-sm-12">Title of the Paper  <span class="text-danger" >*</span></label>
<div class="col-sm-12">
<input name="p_title" type="text" class="form-control" required id="p_title"  maxlength="500" />
</div>
</div>



<div class="form-group col-sm-4 mt-3   ">
<label for="p_author" class="control-label col-sm-12">Author's Name  <span class="text-danger" >*</span></label>
<div class="col-sm-12">
<input name="p_author" type="text" class="form-control" required id="p_author"  maxlength="500" />
</div>
<div class="col-sm-12">
  (Author's name separate multiple authors by comma)
</div>
</div>


<div class="form-group col-sm-4 mt-3   ">
<label for="p_location" class="control-label col-sm-12">Location  </label>
<div class="col-sm-12">  <input name="p_location" type="text" class="form-control" id="p_location"  maxlength="150"  /></div>
</div>


<div class="form-group col-sm-4 mt-3   ">
<label for="p_month" class="control-label col-sm-12">Month &amp; Year <span class="text-danger">*</span> </label>
<div class="col-sm-12">
  <div class="input-group m-bot15">
    <select name="p_month" id="p_month" required class="form-select" style="width:70px;">
        <option value="">M</option>
        <option value="1">Jan</option>
        <option value="2">Feb</option>
        <option value="3">Mar</option>
        <option value="4">Apr</option>
        <option value="5">May</option>
        <option value="6">Jun</option>
        <option value="7">Jul</option>
        <option value="8">Aug</option>
        <option value="9">Sep</option>
        <option value="10">Oct</option>
        <option value="11">Nov</option>
        <option value="12">Dec</option>
      </select>
       <span class="input-group-addon">-</span>
       <input name="p_year" type="text" required class="form-control" id="p_year"   maxlength="4" onkeyup="validateincome(this)"  style="width:80px;" placeholder="YYYY"/>
   </div>
</div>

</div>
<div class="form-group col-sm-4 mt-3   volume_span">
<label for="department_short_name" class="control-label col-sm-12">Volume &amp; Page No. </label>
<div class="col-sm-12">
<div class="input-group m-bot15">
<input name="p_volume" type="text" class="form-control" id="p_volume" style="width:70px;" maxlength="10" />
<span class="input-group-addon"> & </span>
<input name="p_page" type="text" class="form-control" id="p_page" style="width:80px;" maxlength="70" />
</div>
</div>
<label class="control-label col-sm-12" style="text-align: right;">Points</label>
<div>
<input name="p_points" type="text" class="form-control" id="p_points" style="width:70px;" maxlength="10" />
</div>
</div>

<div class="form-group col-sm-4 mt-3   " >
<label for="p_category" class="control-label col-sm-12">Category <span class="text-danger"></span> </label>
<div class="col-sm-12"><select name="p_category" rows="5" class="form-select" id="p_category" >
   <option value="">--Select Category--</option>
        <option value="1">I</option>
        <option value="2">II</option>
        <option value="3">III</option> 
</select></div>
</div>

<div class="form-group col-sm-4 mt-3   " >
<label for="p_authorship" class="control-label col-sm-12">Authorship <span class="text-danger"></span> </label>
<div class="col-sm-12"><select name="p_authorship" rows="5" class="form-select" id="p_authorship" >
   <option value="">--Select--</option>
        <option value="1">1<sup>st</sup></option>
  <option value="2">2<sup>nd</sup></option>
  <option value="3">3<sup>rd</sup></option>
  <option value="4">4<sup>th</sup></option>
  <option value="5">5<sup>th</sup></option>
  <option value="6">6<sup>th</sup></option>
  <option value="7">7<sup>th</sup></option>
</select></div>
</div>

<div class="form-group col-sm-4 mt-3   " >
<label for="p_abstract" class="control-label col-sm-12">Abstract <span class="text-danger">*</span> </label>
<div class="col-sm-12"><textarea name="p_abstract" rows="5" class="form-control" id="p_abstract" required></textarea></div>
</div>

<div class="form-group col-sm-4 mt-3   " >
<label for="p_attachment" class="control-label col-sm-12">Attachment  </label>
    <div class="col-sm-12"><input type="file" name="p_attachment" class="form-control" id="p_attachment" accept=".pdf,.png,.jpg,.jpeg" > </div>
    <div class="col-sm-12">Only supports pdf,image formats(max size 500 kb)</div>
   
</div>

<div class="form-group col-sm-4 mt-3   ">
<label for="p_links" class="control-label col-sm-12">Web Link 1  </label>
<div class="col-sm-12"> <input name="p_links" type="text" class="form-control" id="p_links"  maxlength="1024" />
</div>
</div>
<div class="form-group col-sm-4 mt-3   ">
<label for="p_links_1" class="control-label col-sm-12">Web Link 2  </label>
<div class="col-sm-4"> <input name="p_links_1" type="text" class="form-control" id="p_links_1"  maxlength="1024" />
</div>
</div>
<div class="form-group col-sm-4 mt-3   ">
<label for="p_links_1" class="control-label col-sm-12">Web Link 3  </label>
<div class="col-sm-12"> <input name="p_links_2" type="text" class="form-control" id="p_links_2"  maxlength="1024" />
</div>
</div>
<div class="form-group col-sm-4 mt-3   ">
<label for="p_main" class="control-label col-sm-12">Affidavit</label>
<div class="col-sm-12"> <input class="form-check-input" name="p_main" type="checkbox"  id="p_main" value="1"  /></div>
<div class="col-sm-12" style="color:red"> 
Note:Click the checkbox only for Last three years publications
</div>
</div>


    <div class="form-group col-sm-4 mt-3  "  id="f_status">
                      <div class="col-sm-offset-2 col-sm-10">
                      <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Save"> <i class="uil uil-database  me-2"></i>  Save  </button> &nbsp; &nbsp;
                    <button class="btn btn-lg btn-secondary" type="reset"> <i class="uil uil-refresh  me-2"></i>  Reset  </button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                      </div>
          </div>
  </form>
         </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
				<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic']; ?>
   
<script>
/******************Publication**********************/
function call_publication_type()
{
var p_journal=document.getElementById('p_journal').value;
if(p_journal=='National Journal' || p_journal=='International Journal')
{
$('.volume_span').css("display","block");
}
else
{
$('.volume_span').css("display","none");
}
}
$(document).ready(function() { call_publication_type() });
</script>
  </body>
</html>
