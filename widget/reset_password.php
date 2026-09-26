<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('config.php');
include('log.php');
$wrongusername='';
date_default_timezone_set('Asia/Kolkata');
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];



if($_POST['Submit']=='Save')
{

$a_key=$_POST['key'];
$password=$_POST['password'];
$password_confirm=$_POST['confirm_password'];


$query_select="SELECT * FROM password_log_tb WHERE del=1 AND user_request='$a_key'";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_select);
$row_select=mysqli_fetch_array($result_select);
$user_id=$row_select['user_id'];

$query_select="SELECT * FROM web_account_setup WHERE del!=0 AND id='$user_id'";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_select);
$row_select=mysqli_fetch_array($result_select);
$old_password=$row_select['password'];
$a_username=$row_select['username'];
if($password && $password_confirm)
{

if((addslashes($password)==addslashes($password_confirm)))
{
$password=encrypt($password);
$sql_insert="UPDATE web_account_setup SET
password='$password',
updated_dt='$a_user_dt',
updated_ip='$a_user_ip',
updated_by='$a_username'
WHERE id='".$user_id."'";
$result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert);
if($result)
{
$page_reload="go_logout";
////////////Update Log///////////////
$log_object=array($url_ref,'Update','Successful',$old_password,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your password reset successfully. <a href="index">Click here</a> to login...</div>';
}
}
else
{
$page_reload="show_box";
$log_object=array($url_ref,'Update','Incorrect Password',$user_id,$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
insert_log($log_object);
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Incorrect Password...</div>';
}
}
else
{
$page_reload="show_box";
$log_object=array($url_ref,'Update','Incorrect Password',$user_id,$a_user_dt,$a_user_ip,$a_user_os,$ad_username);
insert_log($log_object);

$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Incorrect Password...</div>';
}
}
else
{
$key=$_GET['key'];
    $query_select="SELECT * FROM password_log_tb WHERE del=1 AND user_request='$key' AND  request_expire>='$a_user_dt' AND request_completed=0";
	$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_select);
	if(mysqli_num_rows($result_select)>0)
	{
	$row_select=mysqli_fetch_array($result_select);
	$user_id=$row_select['user_id'];
	$s_id=$row_select['id'];
	$a_key=$row_select['user_request'];

    $sql_insert="UPDATE password_log_tb SET
	request_completed='1',
	completed_timestamp='$a_user_dt'
	WHERE id='$s_id'";
	$page_reload="show_box";
	mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert);
	$log_object=array($url_ref,'Update','Successful',$s_id.' '.$user_id,$a_user_dt,$a_user_ip,$a_user_os,'');
    insert_log($log_object);
	}
	else
	{

	$page_reload="hide_box";
	$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Invalid forgot password. Please try again...</div>';

	}

}


//////////////Set Time Zone/////////////////
$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_time_zone);
if($result_time_zone)
	{
	$rows_time_zone = mysqli_fetch_array($result_time_zone);
	$time_zone = $rows_time_zone['time_zone'];
	$bs_logo_image = $rows_time_zone['institution_logo'];
	$bs_site_url=$rows_time_zone['site_url'];
	$logo_c_name = $rows_time_zone['institution_short_name'];
$logo_c_name=stripslashes($logo_c_name).' | Reset Password';
	}
function encrypt($data_input){
    $key = "igrapixkey1";
    $td = mcrypt_module_open('cast-256', '', 'ecb', '');
    $iv = mcrypt_create_iv (mcrypt_enc_get_iv_size($td), MCRYPT_RAND);
    mcrypt_generic_init($td, $key, $iv);
    $encrypted_data = mcrypt_generic($td, $data_input);
    mcrypt_generic_deinit($td);
    mcrypt_module_close($td);
    $encoded_64=base64_encode($encrypted_data);
    return $encoded_64;
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?PHP  echo $logo_c_name ?></title>
    <!-- Bootstrap core CSS -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/bootstrap-reset.css" rel="stylesheet">
    <!--external css-->
    <link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <!-- Custom styles for this template -->
    <link href="css/style.css" rel="stylesheet">
    <link href="css/style-responsive.css" rel="stylesheet" />


   <script src="js/jquery.js"></script>
<script src="js/bootstrap.min.js"></script>
<script type="text/javascript" src="js/jquery.validate.min.js"></script>
<script src="js/jquery-ui-1.9.2.custom.min.js"></script>
<!--script for this page-->
<script src="js/form-validation-script.js"></script>

</head>

  <body class="login-body">
<section id="container" >
          <section class=" wrapper">

		  <div class="row">
		  <div class="col-lg-3">&nbsp;</div>
                  <div class="col-lg-6" >

	<section class="panel">  <div class="bio-graph-heading" style="padding:10px 0px 10px 0px;">
							<h2>Reset Password </h2>
							</div>
                       <div class="panel-body">

						  <div class="form">
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status" >


						<?PHP if($page_reload!="hide_box") { ?>



								   <div class="form-group ">
									  <label for="password" class="control-label col-sm-3">Password <span class="text-danger" >*</span></label>
									  <div class="col-sm-4">
										  <input class="form-control " id="password" name="password" type="password"  autocomplete="off" required/>

									  </div>
								    <div class="col-sm-3">
									  <input  type="button" readonly="true" class="btn btn-info" value="Show" id="show_id" onClick="populateform()">
								    </div>

								  </div>
								  <div class="form-group ">
									  <label for="confirm_password" class="control-label col-sm-3">Confirm Password<span class="text-danger" >*</span></label>
									  <div class="col-sm-4">
										  <input class="form-control " id="confirm_password" name="confirm_password" type="password" required/>
									  </div>
								  </div>




								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-3 col-sm-10">
										  <br>
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Submit</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
											  <input name="key" type="hidden" class="input" id="key"  size="30" maxlength="70" value="<?PHP echo $a_key ?>"/>
                                          </div>
                                      </div>
									  <?PHP }


if($page_reload=="go_logout")
echo "<script>$(document).ready(function() {  setTimeout(function(){ window.location = 'index';}, 600); });</script>";
 ?>
  <?PHP   echo $report ?>
									   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-3 col-sm-10">
										  <br>
                                           <p><a href="index">Sign In</a> </p>
                                          </div>
                                      </div>

                                  </form>
    </div>

	</div>

	</section>


</div>
<div class="col-lg-3">&nbsp;
</div>
      <!--main content end-->
  </div>

      </section>
      <!--main content end-->
  </section>

<script>




function populateform()
{
if(document.getElementById("show_id").value=="Hide")
{
document.getElementById("show_id").value="Show"
document.getElementById("password").type="password";
document.getElementById("confirm_password").type="password";
}
else
{
document.getElementById("show_id").value="Hide"
document.getElementById("password").type="text";
document.getElementById("confirm_password").type="text";
}

}</script>
  </body>
</html>
