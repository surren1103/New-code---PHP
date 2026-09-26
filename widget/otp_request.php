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

  if($_POST['Submit']=='Send OTP' || $_POST['Submit']=='Resend OTP')
  {
 
  $confirm=$_SESSION['empuserid_login'];
  $sql='SELECT address_mobile FROM web_account_setup WHERE  id="'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  $row=mysqli_fetch_array($result);
  $address_mobile=$row[0];

  $mobile_number=$_POST['mobile_number'];  
  if(trim($address_mobile)==trim($mobile_number))
{
     include('sms_sender.php');
/* Your message to send, Add URL encoding here. */
$rndno=rand(1000, 9999);


$message ="Dear Staff, Your OTP registration to APDCH CIS is $rndno valid. Please do not share OTP -APDCH-CIS"; 

$sms_message = $message;

  if(trim($sms_message)){
  $url_added_string='';
 sendSMS($mobile_number,$sms_message,$url_added_string);
 
  $sms_message=addslashes($sms_message);
  $sql="INSERT INTO sms_message_tb ( mobile_no,  sample_message, created_dt,created_ip, created_by) VALUES ( '$mobile_number', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
  $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  

$_SESSION['phone']=$_POST['mobile_number'];
$_SESSION['otp']=$rndno;

$disp_otp='style="display:block"';
$button_otp='value="Resend OTP"';
 }
  if($result)
  {
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Send SMS ','Successful',$message_counter,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);

  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> OTP Sent  to your mobile..</div>';
  }
  
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Not a registered mobile number. Please contact your system administrator.</div>';

 $disp_otp='style="display:none"';
$button_otp='value="Send OTP"';

///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
  }else if($_POST['Submit']=='Submit'){
$rno=$_SESSION['otp'];
$urno=$_POST['otpvalue'];
if(!strcmp($rno,$urno))
{
$_SESSION['otp']='';
$phone=$_SESSION['phone'];
header("location:otp_request_change.php");	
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
$disp_otp='style="display:none"';
$button_otp='value="Send OTP"';
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

  </head>

  <body>

  <section id="container" >

     
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP    echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>

                  <div class="col-lg-9"><section class="panel">
                       <div class="panel-body">
<h2  title="Employee Login" class="form-signin-heading"><img src="https://www.apdch.edu.in/images/page_gallery/apdch_logo.jpg" style="margin-left:-12px;"/>   </h2>

						  <div class="form">
            <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >


<h3>Secuirty policies require that you change your password </h3><br>
          <div class="form-group ">
              <label for="group_title" class="control-label col-sm-6">Enter  Registered Mobile Number <span class="text-danger" >*</span></label>
              </div>
               <div class="form-group ">
              <div class="col-sm-3">
                <input type="text" name="mobile_number"  id="mobile_number" class="form-control"   rows="3"  onkeyup="validatemnumber(this)" placeholder="9999999999"  value="<?PHP  echo $mobile_number ?>" required maxlength="10" />
                <br>
              </div>
          </div>

            <div class="form-group"  id="f_status">
               <div class="col-sm-offset-2 col-sm-10">
               <input type="submit" name="Submit" class="btn btn-danger"    <?PHP echo $button_otp ?> />
              
			   <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111);?>" />
             </div>
            </div>
            </form>
            </div></div></section></div>
            <div class="col-lg-9" <?PHP echo $disp_otp ?> ><section class="panel">
                       <div class="panel-body">
<div class="form">
 <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

<h4>OTP has been sent to your regsitered mobile.</h4>
          <div class="form-group ">
              <label for="group_title" class="control-label col-sm-2">4 Digit OTP Code  <span class="text-danger" >*</span></label>
              <div class="col-sm-2">
                <input type="text" name="otpvalue"  id="otpvalue" class="form-control"   rows="3"  onkeyup="validatemnumber(this)"    maxlength="4" required>
                <br>
              </div>
          </div>

            <div class="form-group"  id="f_status">
               <div class="col-sm-offset-2 col-sm-10">
               <input type="submit" name="Submit" value="Submit"  class="btn btn-danger" />
			   <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111);?>" />
             </div>
            </div>
            </form>
                              </div>
						  <?PHP    echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
<script>

function validatemnumber(xxxxx)
{
	var maintainplus = '';
	var numval = xxxxx.value
	if ( numval.charAt(0)=='+' ){ var maintainplus = '+';}
	curphonevar = numval.replace(/[\\A-Za-z!"$%^&*_={};:'@#~\/<>?|`\]\[]/g,'');
	xxxxx.value = maintainplus + curphonevar;
	var maintainplus = '';
	xxxxx.focus;
}


</script>
  </body>
</html>
