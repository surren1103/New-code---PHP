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


     if($_POST['Submit']=="Update")
     {
     $event_title_select=$_POST['event_title_select'];

     $p_u_id=$_POST['p_u_id'];
     $photo_title=$_POST['photo_title'];
     $p_title=$_POST['p_title'];
     $photo_title=addslashes($photo_title);

     for($i=0;$i<sizeof($p_u_id);$i++)
     {

     $p_title[$i]=addslashes($p_title[$i]);
     $query_delete = 'UPDATE colage_image_tb SET
       image_title = "'.$p_title[$i].'",
       updated_dt = "'.$a_user_dt.'",
       updated_ip = "'.$a_user_ip.'",
       updated_by= "'.$a_username.'"
       where
      id = "'.$p_u_id[$i].'"';

       $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_delete);


     }

     $gallery_array = sizeof($_FILES['photo_image']['name']);

     for($i=0;$i<$gallery_array;$i++)
     {

     $so_picture1= $_FILES['photo_image']['name'][$i];
     //$picture_1=$_FILES['news_picture'][$i];


     $path_info = pathinfo($_FILES['photo_image']['name'][$i]);

     if (!in_array(strtolower($path_info['extension']),array('png','gif','jpeg','jpg')))//array('jpeg','gif','jpg')
     {
     //  die ("Cannot Upload This Type of File:: Only MS Word Format");
      $report = "<p class='wrong'>Please Upload  Documents</p>";

       }else{

     	// remove escape characters from $_POST array
         $fileName = $_FILES['photo_image']['name'][$i];
         $fileName = addslashes($fileName);

     //generate random number
     $random_digit=rand(0000,9999);
     $new_file_name=$random_digit.str_replace(' ','',$fileName);
     $new_file_name=str_replace('(','',$new_file_name);
     $new_file_name=str_replace(')','',$new_file_name);

     $path= "files/cage/cimg/".$new_file_name;
     //echo $path;
     //$path= "admin/upload_news_documents/".$new_file_name;


     // ***********************************
     if( copy($_FILES['photo_image']['tmp_name'][$i], $path))
     {
     // Insert data into database
     $sql="INSERT INTO colage_image_tb (image_title, image_filename, updated_dt, updated_ip, updated_by)
     VALUES( '$photo_title', '$new_file_name', '$a_user_dt', '$a_user_ip', '$a_username')";
     //echo $sql;
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
     }
     /**************************************************************************************************/
     }//else


     }//for

       if($result)
       {

               $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Added...</div>';
     		///////////////Update Log////////////////
     		$log_object=array($url_ref,'Update','Successful',$photo_title,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
             insert_log($log_object);
       }

     }
     else if($_POST['Submit']=="Delete Selected")
     {
     $photo_id=$_POST['photo_id'];
     for($i=0;$i<sizeof($photo_id);$i++)
     {

     $query_delete = 'UPDATE colage_image_tb SET
       del = "0",
       updated_dt = "'.$a_user_dt.'",
       updated_ip = "'.$a_user_ip.'",
       updated_by= "'.$a_username.'"
       where
      id = "'.$photo_id[$i].'"';

       $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_delete);



     }
       if($result)
       {
     	$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Deleted...</div>';
     		///////////////Update Log////////////////
     		$des=implode(',',$id);
     		$log_object=array($url_ref,'Delete','Successful',implode(',',$photo_id),$a_user_dt,$a_user_ip,$a_user_os,$a_username);
             insert_log($log_object);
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

<div class="form">
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >


<div class="form-group "> <label for="photo_title" class="control-label col-sm-2">Album Title <span class="text-danger">*</span> </label> <div class="col-sm-3"> <input name="photo_title" type="text" class="form-control" id="photo_title" required maxlength="255" /></div> </div>


<div class="form-group "> <label for="degree_short_name" class="control-label col-sm-2">Images </label> <div class="col-sm-3"><input name="photo_image[]" type="file" multiple class="form-control" id="photo_image"/>
</div><div class="col-sm-3">Support: jpg,gif,png.</div></div>
<div class="form-group ">
     <?PHP 
     $query_photo = "SELECT * FROM colage_image_tb WHERE  del=1  ORDER BY id ASC";
     $result_photo = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_photo);
     $counter=1;
     while(($row_photo = mysqli_fetch_array($result_photo)) != false)
     {
     $photo_id=$row_photo['id'];
     $image_title=$row_photo['image_title'];
     $compress_gallery_picture=$row_photo['image_filename'];
     $image_title=stripslashes($image_title);


     echo '<div style="width:100px; height:150px; margin:5px; float:left;">
     <div style="width:100px; height:20px;  margin:2px;">
     <input name="photo_id[]" type="checkbox" value="'.$photo_id.'" />'.$counter.'
     </div>
     <div style="width:100px; height:50px; margin:2px;"><img src="files/cage/cimg/'.$compress_gallery_picture.'" alt="'.$image_title.'" width="70px" height="50px"  border="0" /></div>
     <div style="width:100px; height:50px; margin:2px;">
     <input name="p_title[]" id="p_title[]" value="'.$image_title.'" class="form-control" size="10" placeholder="Title">
     <input name="p_u_id[]" type="hidden" value="'.$photo_id.'" />

     </div>
     </div>
     ';

     $counter++;

     }

?>
</div>
<div class="form-group"  id="f_status">
<div class="col-sm-offset-2 col-sm-10">
<button class="btn btn-danger" name="Submit" type="submit" value="Update">Update</button>
&nbsp; &nbsp; &nbsp;
<button class="btn btn-danger" name="Submit" type="submit" value="Delete Selected">Delete Selected</button>
<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
</div>
</div>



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



   <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
