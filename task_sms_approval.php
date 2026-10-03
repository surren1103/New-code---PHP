<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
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


    $aid=$_POST['a_id'];
    $a_enable=$_POST['a_enable'];
    $a_mobile=$_POST['a_mobile'];
    for($i=0;$i<sizeof($aid);$i++)
    {
      if($aid[$i])
      {
      $sql="UPDATE sms_config_task SET
      c_status='".$a_enable[$i]."',
      c_mobile='".addslashes($a_mobile[$i])."',
      updated_dt='$a_user_dt',
      updated_ip='$a_user_ip',
      updated_by='$a_username'
      WHERE
      id='".$aid[$i]."' "; 
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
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
                    <header class="panel-heading"> Config </header>
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >




                <?PHP 

                $f_approve_date='';
                $sql_c_academic='SELECT * FROM sms_config_task WHERE del=1 '.$src_str;
               $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
               if(mysqli_num_rows($result_c_academic)>0)
               {
               $f_approve_date.='<div class="col-sm-6"><table class="table table-bordered">
               <thead>
               <tr>
               <th width="50%">SMS for</th>
               <th width="50%">Mobile (, separated)</th>
               </tr>
               </thead>
               <tbbody>
 ';
                $count=0;
               while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
               {
                 $id=$row_c_academic['id'];
                 $c_title=$row_c_academic['c_title'];
                 $c_status=$row_c_academic['c_status'];
                 $c_mobile=$row_c_academic['c_mobile'];
                 $app='';
                 if($c_status==1)
                 $app='checked';


                 $f_approve_date.='
                       <tr>
                       <td valign="top">
                       <label>
                       <input name="a_enable['.$count.']" type="checkbox" class="cgroup_'.$rcount.'"  value="1" '.$app.' />
                       <input name="a_id['.$count.']" type="hidden"  value="'.$id.'"/> '.$c_title.'</label>
                       </td>
                       <td valign="top"><textarea name="a_mobile['.$count.']" class="form-control">'.$c_mobile.'</textarea></td>
                       </tr> ';
               		$count++;
               }
               $f_approve_date.='</tbody></table>';
               $rcount++;
               }
               if($f_approve_date){
               ?>

<div class="form-group ">
     <?PHP echo $f_approve_date ?>
</div>


								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
<?PHP } ?>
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


</script>
  </body>
</html>
