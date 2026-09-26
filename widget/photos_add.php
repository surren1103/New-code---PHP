<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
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
          $host="localhost"; // Host name
          $username_db="apdchedu_webapp"; // mysqli username
          $password_db="Qw4)u[cdgTSE"; // mysqli password
          $db_name="apdchedu_webapp"; // Database name
          //Connect to server and select database.
          mysqli_connect("$host", "$username_db", "$password_db")or die("cannot connect to server");
          mysqli_select_db("$db_name")or die("cannot select DB");
          
if($_POST['Submit']=='Save')
{ 
$news_title=$_POST['news_title'];
$news_date=$_POST['news_date'];
$description=$_POST['description'];
$web_view=$_POST['web_view'];



$news_title=addslashes($news_title);
$description=addslashes($description);
//$description=str_replace("../images/",$bs_site_url."/images/",$description);

if($news_date!='')
$news_date=date('Y-m-d',strtotime($news_date));


$upload_flag=1;

if($upload_flag==1)
{
$sql_query="INSERT INTO web_photos_gallery( n_date, title, description, attachment,  web_view, created_dt, created_ip, created_by) VALUES ( '$news_date', '$news_title', '$description', '$attachment', '$web_view', '$a_user_dt', '$a_user_ip', '$a_username') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$sql_select_id="select id from web_photos_gallery where title='$news_title' AND created_dt='$a_user_dt' AND created_by='$a_username' AND del=1";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id);
$news_id=$row_select_id['id'];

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
			
  

$sql_query="INSERT INTO web_photos(photos_from, ref_id, title, p_date, photo_order, attachment, c_attachment,  created_dt, created_ip, created_by) VALUES ('Photos', '$news_id', '$news_title', '$news_date', '".($i+1)."', '$attachment', '$compress_image', '$a_user_dt', '$a_user_ip', '$a_username') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
}//If
}//for
}//If
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Successful',$news_title,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,$opt,'Unsuccessful',$news_title,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$news_title,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP 
	error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host="localhost"; // Host name
$username_db="apdchedu_cisapp"; // mysqli username
$password_db="Qw4)u[cdgTSE"; // mysqli password
$db_name="apdchedu_cisapp"; // Database name
mysqli_connect($host, $username_db, $password_db)or die("cannot connect to server");
mysqli_select_db($db_name)or die("cannot select DB");
	
	echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range'].$basic_style_details_array['drop_down']; ?>
   
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP echo $breadcrumb_details ;	?>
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
                                          <label for="news_title" class="control-label col-sm-2">Title<span class="text-danger" >*</span></label><div class="col-sm-8"><input class="form-control" id="news_title" name="news_title" type="text" required />
                                          </div>
                                  </div>
								  <div class="form-group">
                                      <label class="control-label col-sm-2" for="news_date">Date<span class="text-danger" >*</span></label> <div class="col-sm-3"> <input id="news_date"  name="news_date" type="text" size="16"  maxlength="10" class="form-control calendar " autocomplete="off" required >
                                      </div>
                                  </div>
								  <div class="form-group ">
                                          <label for="elm2" class="control-label col-sm-2">Description</label>
                                          <div class="col-sm-10">
                                               <textarea name="description" id="elm2" class="form-control" ></textarea>
                                          </div>
                                      </div>

									   <div class="form-group">

                                      <label class="control-label col-sm-2" for="gallery">Gallery</label>
                                      <div class="col-sm-3">
                         <input class="form-control" id="gallery" name="gallery[]" multiple="true" type="file"  />

											  <span class="help-block">Support: <?PHP echo $images_config_label ?></span>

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

								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>

                                  </form>
                              </div>
						  <?PHP echo $report ?>
						   </div>
                      </section></div>

				  </aside>

              </div>



          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP 
   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['advance'].$basic_js_details_array['text_editor']; 
   
   
   
   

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
<script>
 $('.calendar').datepicker({ format: "dd-mm-yyyy", autoclose: true });
 

</script>

  </body>
</html>
