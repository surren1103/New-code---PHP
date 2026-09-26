<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$payroll_type_ref=1;
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

 if($_POST['Submit']=='Update')
  {
    $out_from=$_POST['out_from'];
    $out_to=$_POST['out_to'];
    $in_from=$_POST['in_from'];
    $in_to=$_POST['in_to'];






    $out_from=addslashes($out_from);
    $out_to=addslashes($out_to);
    $in_from=addslashes($in_from);
    $in_to=addslashes($in_to);




    if($payroll_type_ref=='Add New Type')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO basic_setup_hostelatt(out_from,  out_to, in_from, in_to,  created_dt, created_ip, created_by ) VALUES ( '$out_from', '$out_to', '$in_from', '$in_to',  '$a_user_dt', '$a_user_ip', '$a_username')");

    }
    else if(is_numeric($payroll_type_ref))
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE basic_setup_hostelatt SET
    out_from= "'.$out_from.'",
    out_to= "'.$out_to.'",
    in_from= "'.$in_from.'",
    in_to= "'.$in_to.'",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$payroll_type_ref.'"');


    }
    if($result)
    {
    ////////////Update Log///////////////
    $log_object=array($url_ref,'Update','Successful',$payroll_type_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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


  $sql_cat='SELECT * FROM basic_setup_hostelatt WHERE del=1 AND  id="'.$payroll_type_ref.'" ';
$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);

while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
{
  $id_1=$rows_cat['id'];

  $ptStr['out_from']=$rows_cat['out_from'];
  $ptStr['out_to']=$rows_cat['out_to'];
  $ptStr['in_from']=$rows_cat['in_from'];
  $ptStr['in_to']=$rows_cat['in_to'];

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



    <?PHP

    if($payroll_type_ref)
    {
    ?>


        <div class="form-group "><label for="out_from" class="control-label col-sm-2">Morning Out From <span class="text-danger">*</span> </label><div class="col-sm-2">  <input name="out_from"  onkeyup="validateamount(this)" type="text" class="form-control dtime" id="out_from" required value="<?PHP echo substr($ptStr['out_from'],0,-3) ?>" placeholder="HH:MM" /> </div></div>

        <div class="form-group ">  <label for="out_to" class="control-label col-sm-2">Morning Out To <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="out_to" onkeyup="validateamount(this)" type="text" class="form-control dtime" id="out_to" required value="<?PHP echo substr($ptStr['out_to'],0,-3) ?>" placeholder="HH:MM" />  </div></div>

        <div class="form-group "><label for="in_from" class="control-label col-sm-2">Evening In From <span class="text-danger">*</span> </label><div class="col-sm-2">  <input name="in_from"  onkeyup="validateamount(this)" type="text" class="form-control dtime" id="in_from" required value="<?PHP echo substr($ptStr['in_from'],0,-3) ?>" placeholder="HH:MM" /> </div></div>

        <div class="form-group ">  <label for="in_to" class="control-label col-sm-2">Evening In To <span class="text-danger">*</span> </label> <div class="col-sm-2"><input name="in_to" onkeyup="validateamount(this)" type="text" class="form-control dtime" id="in_to" required value="<?PHP echo substr($ptStr['in_to'],0,-3) ?>" placeholder="HH:MM" />  </div></div>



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

  </body>
</html>
