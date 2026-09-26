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
    $widget_content=$_POST['widget_content'];
    $widget_script=$_POST['widget_script'];
    $widget_style=$_POST['widget_style'];
    $widget_content=addslashes($widget_content);
    $widget_script=addslashes($widget_script);
    $widget_style=addslashes($widget_style);

    $query = 'UPDATE slider_widget_style SET
    content_script= "'.$widget_content.'",
    content_js= "'.$widget_script.'",
    content_style= "'.$widget_style.'",
    updated_dt= "'.$updated_dt.'",
    updated_by= "'.$updated_by.'",
    updated_ip= "'.$updated_ip.'"
    where id = "1"';
    //echo $query;
    $updateresult = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);
  if($updateresult)
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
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


$sql_cat = 'SELECT * FROM slider_widget_style  WHERE id=1';
$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
$rows_cat = mysqli_fetch_array($result_cat);
$id_1=$rows_cat['id'];
$content_script=$rows_cat['content_script'];
$content_js=$rows_cat['content_js'];
$content_style=$rows_cat['content_style'];


$widget_content_ref=($content_script);
$widget_script_ref=stripslashes($content_js);
$widget_style_ref=stripslashes($content_style);

if($_POST['Submit']=='Update')
{

  $final_page_contents_details="<?PHP 

  function inner_widget(\$widget_case)
  {
 ";

    $final_page_contents_details.='

    			'.($widget_content_ref).'

    ';

    $final_page_contents_details.="
    }
    ?>";

file_put_contents('attendance/inner_widget.php', utf8_encode($final_page_contents_details));
file_put_contents('attendance/js/content.js', utf8_encode($widget_script_ref));
file_put_contents('attendance/css/content.css', utf8_encode($widget_style_ref));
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

          <div class="form-group ">
          <label for="widget_content" class="control-label col-sm-2">Content <span class="text-danger" >*</span></label>
          <div class="col-sm-8">
            <span>
            function inner_widget($widget_case  ){   <br>
            </span>
             <textarea name="widget_content"  id="widget_content" class="form-control" rows="10" cols="90" required  ><?PHP  echo $widget_content_ref ?></textarea>
            <span>   }</span>
          </div>
          </div>

          <div class="form-group ">
          <label for="widget_script" class="control-label col-sm-2">Script  </label>
          <div class="col-sm-8">
          <textarea name="widget_script"  id="widget_script" class="form-control"  rows="7"  cols="90"><?PHP  echo $widget_script_ref ?></textarea>
          </div>
          </div>

          <div class="form-group ">
          <label for="widget_style" class="control-label col-sm-2">Style  </label>
          <div class="col-sm-8">
            <textarea name="widget_style"  id="widget_style" class="form-control"  rows="7"  cols="90"><?PHP  echo $widget_style_ref ?></textarea>
          </div>
          </div>

								   <div class="form-group" >
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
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
