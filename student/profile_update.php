<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=="POST" && ($_POST['Submit']=='Save'))
{
    $sid=$_POST['sid'];
    $pan_no=$_POST['pan_no'];
    $pan_name=$_POST['pan_name'];

 
     if(is_numeric($sid))
    {
        $fresult=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE student_profile_tb SET pan_no = "'.$pan_no.'",pan_name = "'.$pan_name.'" where  id = "'.$sid.'"  AND del=1 ');  
      if($fresult)
       {
             ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$sid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
           
       }else{
                    ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$sid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Wrong!</strong> Your details are not updated...</div>';
           
       }

    }
}else{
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
    .swidget{ min-height:320px; }
    </style>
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

         <?PHP
       $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
       $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
       if(mysqli_num_rows($result_search)>0){
       $row_stu=mysqli_fetch_array($result_search);

         $u_sid=$row_stu['id'];
         $u_pan_no=$row_stu['pan_no'];
         $u_pan_name=$row_stu['pan_name'];
         $u_register_no=$row_stu['register_no'];
        


         $u_sid=stripslashes($u_sid);
         $u_pan_no=stripslashes($u_pan_no);
         $u_pan_name=stripslashes($u_pan_name);
        
       $form_data='
       <div class="row">
       <div class="col-sm-4">

       <section class="panel swidget">
         <header class="panel-heading"> PAN Details <input type="hidden" id="sid" name="sid" value="'.$u_sid.'" />   </header>
         <table class="table table-hover personal-task">
             <tbody>

             <tr>
                 <td> PAN No. </td>
                 <td><strong><input class="form-control" type="text" id="pan_no" name="pan_no" value="'.$u_pan_no.'" maxlength="12"  required /></strong></td>
                 <td></td>
             </tr>
               <tr>
                   <td> Name </td>
                   <td><strong><input class="form-control" type="text" id="pan_name" name="pan_name" value="'.$u_pan_name.'" maxlength="50" required/><small>(As per your govt.)</small></strong></td>
                   <td></td>
               </tr>
               <tr>
                   <td>  </td>
                   <td><strong><input type="submit" class="btn btn-lg btn-danger btn-cactive" value="Save" name="Submit"  /></td>
                   <td></td>
               </tr>
             </tbody>
         </table>
     </section>
      </div>



    




</div>
                 ';





       echo $form_data;
       }


       	?>

</form>

                      </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'];?>

  </body>
</html>
