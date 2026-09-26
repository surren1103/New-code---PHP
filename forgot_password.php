<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
header("location:index");
include('config.php');
include('log.php');
$wrongusername='';
date_default_timezone_set('Asia/Kolkata');
$a_user_dt=date("Y-m-d H:i:s");
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];


if($_SERVER['REQUEST_METHOD'] == "POST")
{

if($_POST['Submit']=='Save')
{
$user_email=$_POST['user_email'];
$user_email=addslashes($user_email);
if($user_email)
{
$sql='SELECT * FROM  web_account_setup WHERE del!=0 AND  address_email="'.$user_email.'"  ORDER BY id DESC';
//echo $sql;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
if(mysqli_num_rows($result)==1)
{
$rows=mysqli_fetch_array($result);
$user_id=$rows['id'];
$member_id=$rows['member_id'];
$member_name=$rows['member_name'];
$address_email=$rows['address_email'];


$key=date("dmYHis").rand('0000','9999');
$key=md5($key);
$url=ADMIN_PATH."/reset_password?key=".$key;
//echo "URL: ".$url;
$stop_date = date('Y-m-d H:i:s', strtotime($a_user_dt)+43200);
$sql_insert="INSERT INTO password_log_tb(user_id, user_request, request_expire, log_timestamp, log_ipaddress, log_os, log_username) VALUES ('$user_id', '$key', '$stop_date', '$a_user_dt', '$a_user_ip', '$a_user_os', '$address_email')";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_insert);


$to = $address_email;
//echo "TO: ".$to;
$subject_con=ADMIN_TITLE." | Login- Reset Password Request";
$subject =$subject_con;
//$bcc_email ='suganya@igrapix.com';
$from=ADMIN_TITLE." <".ADMIN_EMAIL.">";
$message ="<html>
<head>
<style>
.company_ref {
	color:#000;
	font-family:Verdana, Arial, Helvetica, sans-serif;
	font-size: 11px;
	background-color: #fff;
	padding-right: 8px;
	padding-left: 15px;
	padding-top: 5px;
	padding-bottom: 5px;
}

</style>
</head>
<body><table width='550' border='0'  >
  <tr>
    <td height='242' class='company_ref'>Hi ".$member_name." , <br>

	<blockquote>
     		 Recently a request was submitted to reset your password. If you did not request this, please ignore this email. It will expire and become useless in 12 hours time or after first visit.
<br><br>
Username: ".$member_id."<br>
To reset your password, please visit below url:<br>
<a href='".$url."' >".$url."</a> <br><br>

 <strong>If the above link doesn't work, try the following:</strong><p>
	>> Mozilla Users- Right click on the link. Select 'Copy link location' & paste the URL in the address bar.</p><p>
	</p>


    	</blockquote>
<br>
<br>

	Thanks,<br>
	Admin.
    </td>
  </tr>
</table></body></html>";

    $headers  = 'From: ' .$from. "\r\n";
    $headers .= "MIME-Version: 1.0\n";
    $headers .= "Content-Type: multipart/mixed;\n";
    $headers .= "\tboundary=\"___$marker==\"";
	$headers .= 'To: ' .$to. "\r\n";
    $headers .= 'Reply-To: ' .$from. "\r\n";
    $headers .= 'Return-path: ' .$from. "\r\n";
    $headers .= 'X-Mailer: PHP/' . phpversion();


   $content ="--___$marker==\n";
    $content .="Content-Type: text/plain; charset=\"iso-8859-2\"\n";
    $content .="Content-Transfer-Encoding: 8bit\n";
    $content .="\n$message\n";




$mailSent =  mail($to, $subject, $content,$headers,"-f ".$from);
// if your email succesfully sent*****************************************
	if($mailSent){
	$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> we\'ll send information to access your account. please check your email.</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Forgot Mail','Successful',$to,$a_user_dt,$a_user_ip,$a_user_os,$user_email);
insert_log($log_object);
	}
	else  {
	$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Forgot Mail','Unsuccessful','Update Error',$a_user_dt,$a_user_ip,$a_user_os,$user_email);
insert_log($log_object);
}

}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Request Emails address doesn\'t exists in our database. <a href="signup">click here</a> to sign up...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Forgot Mail','Unsuccessful','Invalid username',$a_user_dt,$a_user_ip,$a_user_os,$user_email);
insert_log($log_object);
}
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Please enter valid email...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Forgot Mail','Unsuccessful','Invalid username',$a_user_dt,$a_user_ip,$a_user_os,$user_email);
insert_log($log_object);
}
}
}
else
{
$log_object=array($url_ref,'View','Successful','',$a_user_dt,$a_user_ip,$a_user_os,'');
insert_log($log_object);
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
$logo_c_name_heading = $rows_time_zone['institution_short_name'];
$logo_c_name=stripslashes($logo_c_name).' | Forgot Password';
	}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?PHP  echo $logo_c_name; ?></title>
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
 <div class="logo_headline"><?PHP //echo $logo_c_name_heading; ?></div>
<section id="container" >
          <section class=" wrapper">

		  <div class="row">
		  <div class="col-lg-3">&nbsp;</div>
                  <div class="col-lg-6" >

	<section class="panel">  <div class="bio-graph-heading" style="padding:10px 0px 10px 0px;">
							<h2>Forgot Password </h2>
							</div>
                       <div class="panel-body">

						  <div class="form">
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status" >




								   	<p>Enter your Email address below and we'll send information to access your account.</p>


									<div class="form-group "> <label for="username" class="control-label col-sm-3">Email <span class="text-danger" >*</span></label> <div class="col-sm-8"> <input class="form-control" id="user_email" name="user_email"  maxlength="70"  type="email" autocomplete="off"  required  />
									</div> </div>






								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-3 col-sm-10">
										  <br>
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Submit</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>

									   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-3 col-sm-10">
										  <br>
                                           <p><a href="index">Sign In</a>  </p>
                                          </div>
                                      </div>
								 <?PHP   echo $report ?>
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
