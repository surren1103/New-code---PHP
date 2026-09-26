<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);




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

              <div class="form-group"  id="f_status">
              <div class="col-sm-offset-2 col-sm-10">
              <label ><input type="checkbox" id="remove_background" name="remove_background" value="1"/>  Remove Background </label>
              </div>
              </div>

              <div class="form-group"  id="f_status">
              <div class="col-sm-offset-2 col-sm-10">
              <button type="button" class="btn btn-danger" onClick="call_orgchart(1)">Click to generate employee chart</button>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp;
              <button type="button" class="btn btn-danger" onClick="call_orgchart(0)">Click to generate department chart</button>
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
   <script>
   //////////////////////////Row Add//////////////////////////
   function call_orgchart(emp)
   {
   var rbg=0;
   if($("#remove_background").is(":checked"))
   rbg=1;
   var h = window.width;
   var w = window.height;
   var win=window.open('orgchart.php?emp='+emp+'&rbg='+rbg, '', 'toolbar=no ,location=0, status=no, titlebar=no, menubar=no, scrollbars=1, width='+w +',height=' +h);
   win.focus();
   } 
   </script>
  </body>
</html>
