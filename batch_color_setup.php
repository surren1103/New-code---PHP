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


  $b_id=$_POST['b_id'];
  $b_no=$_POST['b_no'];
  $b_bcolor=$_POST['b_bcolor'];
  $b_fcolor=$_POST['b_fcolor'];


  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE batch_color_tb SET
  del= "0",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where del ="1"');

  for($i=0;$i<sizeof($b_no);$i++)
  {
  $b_no[$i]=addslashes($b_no[$i]);
  $b_id[$i]=addslashes($b_id[$i]);
  $b_bcolor[$i]=addslashes($b_bcolor[$i]);
  $b_fcolor[$i]=addslashes($b_fcolor[$i]);


  if($b_id[$i]=='')
  {
    $sql_query="INSERT INTO batch_color_tb(batch_no,  back_color,   fore_color, created_dt, created_ip, created_by) VALUES ('$b_no[$i]',  '$b_bcolor[$i]',  '$b_fcolor[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else
  {
    $sql_query='UPDATE batch_color_tb SET
    batch_no= "'.$b_no[$i].'",
    del=1,
    back_color= "'.$b_bcolor[$i].'",
    fore_color= "'.$b_fcolor[$i].'",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$b_id[$i].'"';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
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



    <div class="form-group ">
    <div class="col-sm-4">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
    	  <tr bgcolor="#CCCCCC">
    		  <td width="40%">Batch</td>
    		  <td width="30%">Background</td>
    		  <td width="30%">Foreground</td>
              </tr>';
     $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE  del=1  ORDER BY batch_no+0 DESC'));
     $total_batch=$sql_batch[0];
     $btch_str='A';
     for($b=1;$b<=$total_batch;$b++)
     {

       $sql_section=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  batch_color_tb WHERE  del=1 AND batch_no="'.$b.'"'));

        $b_id=$sql_section['id'];
        $bback_color=$sql_section['back_color'];
        $bfore_color=$sql_section['fore_color'];


        $subject_details.='<tr>
     		  <td  >Batch '.($btch_str++).'
           <input name="b_id[]" type="hidden" id="b_id[]"  value="'.$b_id.'"/>
            <input name="b_no[]" type="hidden" id="b_no[]"  value="'.$b.'"/></td>
           <td  ><input name="b_bcolor[]" type="text" class="form-control color" id="b_bcolor[]" value="'.$bback_color.'" /></td>
           <td  ><input name="b_fcolor[]" type="text" class="form-control color" id="b_fcolor[]" value="'.$bfore_color.'" /></td>
     		</tr>';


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

<script src="assets/jscolor/jscolor.js"></script>


   <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
