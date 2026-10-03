<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update')
  {
  $id=$_POST['id'];
  $desg_name=$_POST['desg_name'];
  $desg_order=$_POST['desg_order'];

  $sql_change="UPDATE staff_desg_order SET
  del=0,
  updated_by= '".$a_username."',
  updated_ip= '".$a_user_ip."',
  updated_dt = '".$a_user_dt."'
   WHERE del =1 ";
  mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_change);
  for($i=0;$i<sizeof($desg_name);$i++)
  {
  $desg_name[$i]=addslashes($desg_name[$i]);
  $desg_order[$i]=addslashes($desg_order[$i]);
  if($id[$i]=='')
  {
  $sql_query="INSERT INTO staff_desg_order(  name, d_order, created_dt, created_ip, created_by) VALUES (  '$desg_name[$i]', '$desg_order[$i]','$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else
  {
  $sql_query='UPDATE staff_desg_order SET
  name= "'.$desg_name[$i].'",
  d_order= "'.$desg_order[$i].'",
  del= "1",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$id[$i].'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  }
  if($result)
  {
  $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
  }



  }
}
if($dept_name_ref==''){
$dept_name=$_POST['dept_name_ref'];
$dept_name=addslashes($dept_name);
$dept_name_ref=$dept_name;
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
    <div class="col-sm-6">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" >
      <tr bgcolor="#CCCCCC">
      <td width="50%" height="30" bgcolor="#CCCCCC" >Designation</td>
      <td width="20%" height="30" bgcolor="#CCCCCC" > Order</td>
      </tr>';
      $desg_details=array();
      $sql_section="SELECT distinct(name) FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC";
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
      $count=0;
      while(($row_section=mysqli_fetch_array($result_section))!=false)
      {
           $r_desg_name=$row_section['name'];

           $sql_desc=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, d_order FROM  staff_desg_order WHERE  del=1 AND name='$r_desg_name'");
           $row_desc=mysqli_fetch_array($sql_desc);
           $r_desg_order=$row_desc['d_order']+0;
           $r_id=$row_desc['id'];
           $r_desg_name=stripslashes($r_desg_name);


    		    $desg_details[$r_desg_order].='<tr>
            <td height="30">
            <input name="desg_name[]" type="hidden"  value="'.$r_desg_name.'" />
            <input name="id[]" type="hidden"  value="'.$r_id.'" />
            '.$r_desg_name.'</td>
            <td><input name="desg_order[]" type="text" class="form-control" value="'.$r_desg_order.'" />  </td>
            </tr>';
    	   }
         if(sizeof($desg_details)>0)
         {
           ksort($desg_details);
           $subject_details.=implode('',$desg_details);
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
