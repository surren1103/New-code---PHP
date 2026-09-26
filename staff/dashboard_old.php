<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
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
    <style>
    .shide{ display:none; }
    </style>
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
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->

         <section class="card">
                         <div class="card-body progress-panel">
                             <div class="task-progress">
                                 <h1>Announcements</h1>
                             </div>
                             <div class="task-option">
                             </div>
                         </div>
                         <table class="table table-hover personal-task">
                             <tbody>

                               <?PHP
                               $today_date=date('Y-m-d');
                               $sql_chapter='SELECT title, description, from_date FROM  staff_announcement WHERE del=1  AND (a_for="all" or a_for="staff") AND from_date<="'.$today_date.'" AND to_date>="'.$today_date.'" ORDER BY from_date DESC, id ASC';
                               $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
                               if(mysqli_num_rows($result_chapter)>0)
                               {

                               while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
                               {
                                $event_title=$row_chapter['title'];
                                $event_description=$row_chapter['description'];
                                $event_from_date=$row_chapter['from_date'];
                                $event_from_date=date('d-m-Y',strtotime($event_from_date));

                                echo '
                                <tr>
                                    <td>
                                    <h4>'.stripslashes(utf8_decode($event_title)).'</h4>
                                    <div style="font-size:11px;">on '.stripslashes($event_from_date).'</div>
                                    '.stripslashes($event_description).'

                                    </td>
                                        <td> </td>
                                </tr>

                                ';
                               }
                               }

                               ?>





                             </tbody>
                         </table>
                     </section>


                      </aside>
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



   <?PHP   echo $basic_js_details_array['basic'];?>

  </body>
</html>
