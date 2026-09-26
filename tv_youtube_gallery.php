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
    $video_api=$_POST['video_api']; 
    $a_id=$_POST['a_id']; 
 

    for($i=0;$i<sizeof($video_api);$i++)
    {
        $video_api[$i]=addslashes($video_api[$i]);
        $a_id[$i]=addslashes($a_id[$i]);  
        if($a_id[$i] )
        { 
            $sql_update="UPDATE tv_video_tb SET 
            attachment='$video_api[$i]', 
            updated_dt='$a_user_dt',
            updated_ip='$a_user_ip',
            updated_by='$a_username'
            WHERE id='$a_id[$i]'";
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
        } 
    }
  if($result)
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

            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">

            Are you sure to delete...

            </div>
            <div class="modal-footer">
            <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
            <input type="hidden" id="confirm" name="confirm" value=""/>
            <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
            </div>
            </div>
            </div>
            </div>

    <div class="form-group ">
    <div class="col-sm-7">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
          <td width="10%" nowrap="nowrap" >Order </td>
          <td width="90%" nowrap="nowrap" > Youtube ID</td> 
              </tr>';
      $sql_section='SELECT * FROM  tv_video_tb WHERE del=1 ORDER BY id ASC';
       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
       $count=0;
    	   while(($row_section=mysqli_fetch_array($result_section))!=false)
    	   {

      		  $s_id=$row_section['id'];
          	$video_id=$row_section['attachment']; 
      			$video_id=stripslashes($video_id); 


            $subject_details.='<tr>
            <td >'.$s_id.'</td>
            <td >https://www.youtube.com/watch?v= <input name="a_id[]" type="hidden"  id="a_id[]"  value="'.$s_id.'" />
            <input name="video_api[]" type="text" class="form-control" id="video_api[]"  value="'.$video_id.'" /></td>
            </tr>';

    		$count++;
    	   } 
     $subject_details.='</table>';

    echo $subject_details;
?>

                                          </div>
                             
</div>
								   <div class="form-group"  id="f_status">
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
