<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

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
$post_title=$_POST['post_title'];
$post_message=$_POST['post_message'];
$post_title=addslashes($post_title);
$post_message=addslashes($post_message);

$sql_insert="UPDATE pages_tb SET
page_title='$post_title',
page_content='$post_message',
updated_dt='$a_user_dt',
updated_ip='$a_user_ip',
updated_by='$a_username'
WHERE id='2'";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert);
if($result)
{
////////////Update Log///////////////
$log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';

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

$sql_select="SELECT * FROM  pages_tb WHERE  id=2";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
$row_select=mysqli_fetch_array($result_select);
$page_title=$row_select['page_title'];
$page_content=$row_select['page_content'];
$page_title=stripslashes($page_title);
$page_content=stripslashes($page_content);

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
                       <label for="post_title" class="control-label col-sm-2">Title <span class="text-danger">*</span></label>
                       <div class="col-sm-5">
                         <input type="text" name="post_title" class="form-control"  id="post_title" required value="<?PHP echo htmlentities($page_title, ENT_QUOTES) ?>" />
                       </div>
                       </div>
                    <div class="form-group ">
                    <label for="post_message" class="control-label col-sm-2">Content <span class="text-danger">*</span></label>
                    <div class="col-sm-7"><textarea name="post_message" class="form-control" rows="5"  id="elm2" required><?PHP    echo htmlentities($page_content, ENT_QUOTES) ?></textarea>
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
