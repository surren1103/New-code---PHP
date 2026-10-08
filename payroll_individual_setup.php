<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

/*
 * Saves the image uploaded in $_FILES['banner_image'][$i] and returns the stored file name, or '' with $error set.
 * Nothing is trusted from the client: the extension must be jpg/jpeg/png/gif AND getimagesize() must confirm a real
 * JPEG/PNG/GIF; the stored name is generated here (label + timestamp + random) with an extension taken from the detected
 * image type, so no uploaded name or script file ever reaches the web directory.
 */
if(!function_exists('payroll_cover_save_upload'))
{
function payroll_cover_save_upload($i, $label, &$error)
{
  $error='';
  $f=$_FILES['banner_image'];
  if($f['error'][$i]!==UPLOAD_ERR_OK)
  { $error='the upload failed (error code '.(int)$f['error'][$i].').'; return ''; }
  if($f['size'][$i]>10*1024*1024)
  { $error='the file is larger than 10 MB.'; return ''; }
  $original_ext=strtolower((string)pathinfo((string)$f['name'][$i], PATHINFO_EXTENSION));
  if(!in_array($original_ext,array('jpg','jpeg','png','gif'),true))
  { $error='only jpg, jpeg, png or gif files are allowed.'; return ''; }
  if(!is_uploaded_file($f['tmp_name'][$i]))
  { $error='the file was not uploaded correctly.'; return ''; }
  $image_info=@getimagesize($f['tmp_name'][$i]);
  $types=array(IMAGETYPE_JPEG=>'jpg', IMAGETYPE_PNG=>'png', IMAGETYPE_GIF=>'gif');
  if($image_info===false || !isset($types[$image_info[2]]))
  { $error='the file is not a valid JPEG, PNG or GIF image.'; return ''; }
  $slug=trim(preg_replace('/[^a-z0-9]+/','_',strtolower((string)$label)),'_');
  if($slug==='') $slug='image';
  $dir='img/global_images/';
  if(!is_dir($dir) || !is_writable($dir))
  { $error='the image folder is not writable.'; return ''; }
  $new_file_name='payroll_'.$slug.'_cover_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$types[$image_info[2]];
  if(!move_uploaded_file($f['tmp_name'][$i], $dir.$new_file_name))
  { $error='the file could not be saved.'; return ''; }
  return $new_file_name;
}
}

if($_SERVER['REQUEST_METHOD']=='POST')
{
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['Submit']=='Submit')
  {

       $id=$_POST['id'];
       $upload_errors=array();
       // Upload field: banner_image[] (one file input per payroll_cover_page row; the row's banner_name - Front/Back - identifies it).
       // A row is only updated after its new image was validated and saved, so a bad/failed upload never blanks the stored image.
       for($i=0;$i<sizeof($id);$i++)
       {
      $row_id=(int)$id[$i];
      if(!$row_id || !isset($_FILES['banner_image']['name'][$i]) || $_FILES['banner_image']['name'][$i]==='' || $_FILES['banner_image']['error'][$i]===UPLOAD_ERR_NO_FILE)
      { continue; } // no new image chosen for this row: leave it unchanged
      $row_cover=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT banner_name FROM payroll_cover_page WHERE del=1 AND id="'.$row_id.'"'));
      if(!$row_cover)
      { $upload_errors[]='Cover image row '.$row_id.' was not found.'; continue; }
      $cover_label=stripslashes($row_cover['banner_name']);
      $attach_file_1=payroll_cover_save_upload($i,$cover_label,$upload_error);
      if($attach_file_1==='')
      { $upload_errors[]=$cover_label.': '.$upload_error; continue; }

            $sql_query='UPDATE payroll_cover_page SET
            banner_image= "'.mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], $attach_file_1).'",
            updated_by= "'.$a_username.'",
            updated_ip= "'.$a_user_ip.'",
            updated_dt = "'.$a_user_dt.'"
            where id ="'.$row_id.'"';
            if(!mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query))
            { $upload_errors[]=$cover_label.': the image could not be saved.'; }
       }

       if(sizeof($upload_errors)==0)
       {

        $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
          $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
       }
       else
       {
        $log_object=array($url_ref,'Update','Unsuccessful',implode(' | ',$upload_errors),$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
          $report='<div class="alert alert-block alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> '.htmlspecialchars(implode(' ',$upload_errors),ENT_QUOTES).' The existing image was not changed.</div>';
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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

                    <div class="form-group ">
                         <div class="col-sm-7">
                         <table width="31%" border="0" cellspacing="0" cellpadding="0" class="table table-bordered" id="mySampleTable">
                            <tr>
                              <td width="12%" bgcolor="#CCCCCC" >S. No. </td>
                              <td width="31%" height="30" bgcolor="#CCCCCC" >Title</td>
                              <td width="31%" height="30" bgcolor="#CCCCCC" >Image</td>
                              <td width="31%" height="30" bgcolor="#CCCCCC" > </td>
                              </tr>
                    		  <?PHP
                    		  $sql_select="SELECT * FROM  payroll_cover_page WHERE  del=1 ORDER BY id";
                    $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
                    if(mysqli_num_rows($result_select)>0)
                    {
                    $count=1;
                    while(($row_select=mysqli_fetch_array($result_select))!=false)
                    {
                    $r_banner_name=$row_select['banner_name'];
                    $r_banner_image=$row_select['banner_image'];
                    $r_id=$row_select['id'];
                    $r_banner_name=stripslashes($r_banner_name);
                    $r_banner_image_link='';
                    if($r_banner_image)
                    $r_banner_image_link='<img src="img/global_images/'.$r_banner_image.'" width="100" height="40" />';
                    echo '<tr>
                              <td >'.$count.'</td>
                              <td height="30">
                               '.$r_banner_name.'
                               <input name="id[]" type="hidden" class="input" id="id[]" value="'.$r_id.'" /></td>

                              <td height="30">
                              <input name="banner_image[]" type="file" class="form-control" id="banner_image[]" size="25" />
                              <input name="hd_banner_image[]" type="hidden"   id="hd_banner_image[]" size="25" value="'.$r_banner_image.'" /> </td>
                              <td height="30"> '.$r_banner_image_link.' </td>
                              </tr>';
                    		  $count++;
                    }
                    }

                    		  ?>
                          </table>
                          <br>Note: Image Size A4 (W:8.2 inch & H:11.6 inch)<br>
                     </div>
                    </div>

                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['text_editor'];?>

  </body>
</html>
