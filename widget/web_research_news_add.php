<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
 
include('widget.php');
$file = file_get_contents('assets/json/uploadconfig.json', true);
$output_config=(array) json_decode($file, true);
$attachment_config=array();
$attachment_config=$output_config['attachment'];
$attachment_config_label = join($attachment_config,", ");

$images_config=array();
$images_config=$output_config['images'];
$images_config_label = join($images_config,", ");


 

if($_SERVER['REQUEST_METHOD']=='POST')
{
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host= 'localhost'; // Host name
$username_db= 'apdchedu_web'; // mysql username
$password_db='2yx0WOuwH+Z('; // mysql password
$db_name="apdchedu_web"; // Database name

$a_user_ip=$_SERVER['REMOTE_ADDR'];

//Connect to server and select database.
($GLOBALS["___mysqli_conn"] = mysqli_connect("$host",  "$username_db",  "$password_db"))or die("cannot connect to server");
mysqli_select_db($GLOBALS["___mysqli_conn"], $db_name)or die("cannot select DB");
          
if($_POST['Submit']=='Save')
{
$event_title=$_POST['event_title'];
$from_date=$_POST['from_date'];
$description=$_POST['description'];
$venue=$_POST['venue'];
$registration_close=$_POST['registration_close'];
$prog_time=$_POST['prog_time'];
$research_topic=$_POST['research_topic'];
$presenter_dr_name=$_POST['presenter_dr_name'];
$presenter_dr_desig=$_POST['presenter_dr_desig'];
$presenter_dr_dept=$_POST['presenter_dr_dept'];
$presenter_dr_college=$_POST['presenter_dr_college'];
$presenter_dr_city=$_POST['presenter_dr_city'];
$target_link=$_POST['target_link'];
$web_view=$_POST['web_view'];
$region=$_POST['region'];
 
$event_type_list=addslashes($event_type_list);

$event_title=addslashes($event_title);
$description=addslashes($description);
$venue=addslashes($venue);
$prog_time=addslashes($prog_time);
$research_topic=addslashes($research_topic);
$presenter_dr_name=addslashes($presenter_dr_name);
$presenter_dr_desig=addslashes($presenter_dr_desig);
$presenter_dr_dept=addslashes($presenter_dr_dept);
$presenter_dr_college=addslashes($presenter_dr_college);
$presenter_dr_city=addslashes($presenter_dr_city);
$target_link=addslashes($target_link);


$description=str_replace("../images/",$bs_site_url."/images/",$description);

if($from_date!='')
$from_date=date('Y-m-d',strtotime($from_date));

if($registration_close!='')
$registration_close=date('Y-m-d',strtotime($registration_close));


$upload_flag=1;
$attach_condition1 = $_FILES['attachment']['name'];
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['attachment']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['attachment']['size'];
$fileSize= $fileSize/1024;
if($fileSize<10240)
{
if (!in_array(strtolower($path_info['extension']),$attachment_config))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only MS Word Format");
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"  id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload '.$attachment_config_label.'...</div>';

}else{
// remove escape characters from $_POST array
$fileName = $_FILES['attachment']['name'];
//generate random number
$random_digit=date('dmyHis').rand('1000','9999').'.';
$new_file_name=$random_digit.strtolower($path_info['extension']);
$path= "/home/apdchedu/public_html/download/events/".$new_file_name;
if(copy($_FILES['attachment']['tmp_name'], $path))
{
compressImage($path, $path, 90);
$attachment =$new_file_name;
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"  id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';
}
}//else condition for jpeg document file
}
else
{
$upload_flag="0";
$report='<br><div class="alert alert-block alert-danger fade in"  id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
}
}
if($upload_flag==1)
{
$sql_query="INSERT INTO research_program(research_data, registration_close, from_date, description, attachment, venue,   web_view, prog_time, research_topic, presenter_dr_name, presenter_dr_desig, presenter_dr_dept, presenter_dr_college, presenter_dr_city, target_link, created_dt, created_ip, created_by) VALUES ('$event_title', '$registration_close',  '$from_date', '$description', '$attachment', '$venue',   '$web_view', '$prog_time', '$research_topic', '$presenter_dr_name', '$presenter_dr_desig', '$presenter_dr_dept', '$presenter_dr_college', '$presenter_dr_city', '$target_link', '$a_user_dt', '$a_user_ip', '$a_username') ";

 $result=mysqli_query($GLOBALS["___mysqli_conn"], $sql_query);
if($result)
{

$sql_select_id="select id from research_program where research_data='$event_title' AND created_dt='$a_user_dt' AND created_by='$a_username' AND del=1";
$result_select_id=mysqli_query($GLOBALS["___mysqli_conn"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id);
$news_id=$row_select_id['id'];
$news_date=date('Y-m-d',strtotime($from_date));
if($news_id!='')
{
$gallery_array = sizeof($_FILES['gallery']['name']);
for($i=0;$i<$gallery_array;$i++)
{
$so_picture1= $_FILES['gallery']['name'][$i];
$path_info = pathinfo($_FILES['gallery']['name'][$i]);
if (in_array(strtolower($path_info['extension']),$images_config))
{
$fileName = $_FILES['gallery']['name'][$i];
//generate random number
$random_digit=date('dmyHis').rand('1000','9999').'.';
$new_file_name=$random_digit.strtolower($path_info['extension']);
$path= "/home/apdchedu/public_html/download/photos/".$new_file_name;
if(copy($_FILES['gallery']['tmp_name'][$i], $path))
{
$attachment =$new_file_name;
$compress_image="c_".$new_file_name;
$src_file_name=$path;
$dest_file_name="/home/apdchedu/public_html/download/photos/".$compress_image;
compressImage($path, $path, 90);
callImgResize($src_file_name,$dest_file_name);

$sql_query="INSERT INTO research_photos(photos_from, ref_id, title, p_date, photo_order, attachment, c_attachment, created_dt, created_ip, created_by) VALUES ('Events', '$news_id', '$event_title', '$news_date', '".($i+1)."', '$attachment', '$compress_image', '$a_user_dt', '$a_user_ip', '$a_username') ";
$result=mysqli_query($GLOBALS["___mysqli_conn"], $sql_query);
}
}//If
}//for
}//If


$report='<br><div class="alert alert-success fade in"  id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$event_title,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"  id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$event_title,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$book_name,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP 

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host= 'localhost'; // Host name
$username_db= 'apdchedu_web'; // mysql username
$password_db='2yx0WOuwH+Z('; // mysql password
$db_name="apdchedu_web"; // Database name

$a_user_ip=$_SERVER['REMOTE_ADDR'];

//Connect to server and select database.
($GLOBALS["___mysqli_conn"] = mysqli_connect("$host",  "$username_db",  "$password_db"))or die("cannot connect to server");
mysqli_select_db($GLOBALS["___mysqli_conn"], $db_name)or die("cannot select DB");

	echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
	
	<link rel="stylesheet" type="text/css" href="assets/dropdowncheck/css/jquery-ui-dropdown.css" /> 
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP 
require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>
              <div class="row">
	  <?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			 
          
			   ?>
                  <div class="col-lg-12">
				  <section class="panel">

                          <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  enctype="multipart/form-data">



								  <div class="form-group ">
                                          <label for="research_topic" class="control-label col-sm-2">Research Program Title<span class="text-danger" >*</span></label><div class="col-sm-8">
                                            <input class="form-control" id="research_topic" name="research_topic"   type="text"/><input type="hidden" type="radio" name="event_title" id="event_title"  value="10"  checked="checked">
                                            </div>
                                  </div>

 
								  <div class="form-group">
                                      <label class="control-label col-sm-2" for="from_date">Program Date, Time & Venue<span class="text-danger" >*</span></label> <div class="col-sm-2"> <input id="from_date"   name="from_date" type="text" size="16"  maxlength="10" class="form-control" placeholder="program Date" autocomplete="off" required ></div>
                                      <div class="col-sm-3"> <input class="form-control" name="prog_time" id="prog_time"  placeholder="Program Time"  type="text">
                                      </div>
                                      <div class="col-sm-3"> <input class="form-control" name="venue" id="venue"  placeholder="Venue"  type="text">
                                      </div>  </div>

 
                                <div class="form-group">
                                      <label class="control-label col-sm-2" for="presenter_dr_name">Presenter Name & Designation<span class="text-danger" >*</span></label> <div class="col-sm-3"> <input id="presenter_dr_name"   name="presenter_dr_name" type="text" size="16"  maxlength="120" class="form-control" autocomplete="off" placeholder="Presenter Name"  required >

                                      </div>
                                      <div class="col-sm-2"> <input class="form-control" name="presenter_dr_desig" id="presenter_dr_desig" placeholder="Designation"    type="text">
                                      </div>
                                      <div class="col-sm-3"> <input class="form-control" name="presenter_dr_dept" id="presenter_dr_dept"  placeholder="Department"   type="text">
                                      </div>
                                      </div>
                                      
                                <div class="form-group">
                                      <label class="control-label col-sm-2" for="presenter_dr_college">Presenter Working Details<span class="text-danger" >*</span></label> <div class="col-sm-5"> <input id="presenter_dr_college"   name="presenter_dr_college" type="text" size="16"  maxlength="120" class="form-control" autocomplete="off" placeholder="Working Details Name"  required >

                                      </div>
                                      <div class="col-sm-3"> <input class="form-control" name="presenter_dr_ciy" id="presenter_dr_city" placeholder="City"    type="text">
                                      </div></div>

								  <div class="form-group ">
                                          <label for="elm2" class="control-label col-sm-2">Description</label>
                                          <div class="col-sm-8">
                                               <textarea name="description" id="elm2" class="form-control" ><?PHP  echo  htmlentities($ref_description, ENT_QUOTES) ?></textarea>
                                          </div>
                                      </div>

	<div class="form-group">

                                      <label class="control-label col-sm-2" for="target_link">Register Link</label>
                                      <div class="col-sm-8">
                        <input class="form-control" id="target_link" name="target_link" type="text"  />
                                   </div>
                                  </div>
								  

									<div class="form-group">

                                      <label class="control-label col-sm-2" for="attachment">Attachment</label>
                                      <div class="col-sm-5">
                        <input class="form-control" id="attachment" name="attachment" type="file"  />

											  <span class="help-block">Support: <?PHP  echo $attachment_config_label ?></span>

                                   </div>
                                  </div>

								  <div class="form-group">

                                      <label class="control-label col-sm-2" for="gallery">Gallery</label>
                                      <div class="col-sm-5">
                         <input class="form-control" id="gallery" name="gallery[]" multiple="true" type="file"  />

											  <span class="help-block">Support: <?PHP  echo $images_config_label ?></span>

                                   </div>
                                  </div>






								  <div class="form-group">

                                      <label class="control-label col-sm-2" for="inputSuccess">Web View</label>
                                      <div class="col-sm-8 radios">

						  <label class="label_radio" for="web_view1" style="float:left; padding-right:15px;">								  						    <input type="radio" name="web_view" id="web_view1"  class="col-sm-2"  value="1"  checked="checked">
						  Yes
						  </label>
						  <label class="label_radio" for="web_view2" style="float:left; padding-right:15px;">
							 <input type="radio" name="web_view" id="web_view2" class="col-sm-2" value="0" >
							 No
						  </label>
						  </div></div>

								  <br>

								   <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>

                                  </form>
                              </div>
						  <?PHP  echo $report ?>
						   </div>
                      </section></div>

				 </aside>

              </div>



          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP   
 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host= 'localhost'; // Host name
$username_db= 'apdchedu_web'; // mysql username
$password_db='2yx0WOuwH+Z('; // mysql password
$db_name="apdchedu_web"; // Database name

$a_user_ip=$_SERVER['REMOTE_ADDR'];

//Connect to server and select database.
($GLOBALS["___mysqli_conn"] = mysqli_connect("$host",  "$username_db",  "$password_db"))or die("cannot connect to server");
mysqli_select_db($GLOBALS["___mysqli_conn"], $db_name)or die("cannot select DB");
   
   
   echo $basic_js_details_array['basic'].$basic_js_details_array['advance'].$basic_js_details_array['text_editor'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_time_picker']; 
   
   function compressImage($source, $destination, $quality=80) {

return $destination;
/*
$info = getimagesize($source);
$temp_file='temp/'.rand(10000,99999).date('dmyHis').substr($destination,strrpos($destination,'.',-1),strlen($destination));
$filecreated=0; 
if ($info['mime'] == 'image/jpeg') 
{
$image = imagecreatefromjpeg($source); 
imagejpeg($image, $temp_file, $quality); 
$filecreated=1;  
}
elseif ($info['mime'] == 'image/png'){
$image = imagecreatefrompng($source);  
imagealphablending($image , false);
imagesavealpha($image , true);
imagepng($image,$temp_file, ceil($quality/10));  
$filecreated=1;
} 
if($filecreated==1)
{
if(filesize($temp_file)<filesize($source))
copy($temp_file, $destination);
unlink($temp_file);
}
return $destination; */
}

function callImgResize($src_file_name,$dest_file_name)
{
	list($width, $height, $type) = getimagesize($src_file_name);
	$newwidth = 400;
	$newheight =300;
	// Load
	$thumb = imagecreatetruecolor($newwidth, $newheight);
	if($type==1)
	{
	$source = imagecreatefromgif($src_file_name);
	imagecopyresized($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
	imagegif($thumb,$dest_file_name);
	}
	else if($type==2)
	{
	$source = imagecreatefromjpeg($src_file_name);
	imagecopyresized($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
	imagejpeg($thumb,$dest_file_name);
	}
	else if($type==3)
	{
	$source = imagecreatefrompng($src_file_name);
	imagecopyresized($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);
	imagepng($thumb,$dest_file_name);
	}	
}

   
   ?>
   <script src="assets/dropdowncheck/js/ui.dropdownchecklist.js"></script>
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datetimepicker/css/bootstrap-datetimepicker.css" />
<script src="assets/bootstrap-datetimepicker/js/bootstrap-datetimepicker.js"></script>
<script>
 $(document).ready(function() {
 $('#event_types').change(function(){}).multipleSelect({ });
});


   
$(function() {

  $('.datetimepicker').datetimepicker({
	format: "dd-mm-yyyy",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });


    $('#from_date').datetimepicker({
	format: "dd-mm-yyyy",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });
	$('#to_date').datetimepicker({
	format: "dd-mm-yyyy",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });
	$('#from_date').change(function(){
	if($('#from_date').val())
	{
	$('#to_date').datetimepicker('remove');
	$('#to_date').datetimepicker({
	format: "dd-mm-yyyy",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0,
		startDate: "'"+$('#from_date').val()+"'",
    });
	}
	});
	$('#to_date').change(function(){
	if($('#to_date').val())
	{
	$('#from_date').datetimepicker('remove');
	$('#from_date').datetimepicker({
	format: "dd-mm-yyyy",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0,
		endDate: "'"+$('#to_date').val()+"'",
    });
	}
	});
 });

function call_guest_count()
{
if(document.getElementById('attendees_4').checked==true)
document.getElementById('guest_count_1').style.display="block";
else
document.getElementById('guest_count_1').style.display="none";
}


function call_register()
{
if(document.getElementById('reg_req1').checked==true)
$(".activity_details").css("display","block");
else
$(".activity_details").css("display","none");
}

function call_member_view()
{
if(document.getElementById('mem_view1').checked==true)
$("#mview").css("display","block");
else
$("#mview").css("display","none");
}
$(document).ready(function() {
call_register();
call_member_view();
});
</script>

  </body>
</html>
