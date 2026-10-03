<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

$edit_row_id=$a_username;

if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['Submit0']=='Save')
{ 
$member_name=$_POST['member_name'];
$address_mobile=$_POST['address_mobile'];
$address_email=$_POST['address_email'];
$address_mobile=addslashes($address_mobile);
$address_email=addslashes($address_email);
$member_name=addslashes($member_name);
$search_string='';
if($address_email)
$search_string.=' address_email="'.$address_email.'" OR';
if($address_mobile)
$search_string.=' address_mobile="'.$address_mobile.'" OR';
    
if($search_string)
    $search_string=' AND ('.substr($search_string,0,-2).')';

 $sql_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM web_account_setup WHERE del=1 AND member_id !="'.$edit_row_id.'"  '.$search_string.' ');
/// echo $sql_section_region;
if(mysqli_num_rows($sql_section_region)==0 || $search_string=='')
{
  

$sql_query='UPDATE web_account_setup SET
	member_name= "'.$member_name.'",
	address_mobile="'.$address_mobile.'",
	address_email="'.$address_email.'", 
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where member_id = "'.$edit_row_id.'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Email ID already exists...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

}
else if($_POST['Submit3']=='Save')
{ 
$password=$_POST['password'];
$confirm_password=$_POST['confirm_password'];
$password=trim($password);
if(trim($password)==trim($confirm_password))
{
$password=trim(encrypt($password));

$sql_query='UPDATE web_account_setup SET
	password= "'.$password.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where member_id = "'.$edit_row_id.'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Password not match...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

function encrypt($data_input){
    $encryption_key = "igrapixkey1";
    // Store the cipher method 
    $ciphering = "AES-128-CTR"; 
    // Use OpenSSl Encryption method 
    $options = 0; 
    // Non-NULL Initialization Vector for encryption 
    $encryption_iv = '1234567891011121'; 
    $encryption = openssl_encrypt($data_input, $ciphering, 
                $encryption_key, $options, $encryption_iv); 
    return $encryption;
}
function decrypt($encoded_64){ 
	$encryption_key = "igrapixkey1";// same as you used to encrypt
	// Store the cipher method 
	$ciphering = "AES-128-CTR"; 
	// Use OpenSSl Encryption method 
	$options = 0; 
	$decryption_iv = '1234567891011121';  
	// Use openssl_decrypt() function to decrypt the data 
	$decryption=openssl_decrypt ($encoded_64, $ciphering,  
			$encryption_key, $options, $decryption_iv); 
	return $decryption;
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range'].$basic_style_details_array['drop_down']; ?>

	<script>


	</script>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP    require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP    require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP    echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body">

					  <?PHP    
                     if($edit_row_id) 
					  {

					    
					$sql='SELECT * FROM  web_account_setup WHERE del=1 and member_id="'.$edit_row_id.'" ';
					$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
					$row=mysqli_fetch_array($result);
					$member_id=$row['member_id'];
					$member_name=$row['member_name'];
					$address_mobile=$row['address_mobile'];
					$address_email=$row['address_email'];
					$password=$row['password'];
					$photo=$row['photo'];

					$password_temp=trim(decrypt($password));
					$member_name=stripslashes($member_name);
					$address_mobile=stripslashes($address_mobile);
					$address_email=stripslashes($address_email);
 


					  ?>

				   <div class="form">

								 


                      <div class="row">
                      <section class="panel">

                          <div class="panel-body bio-graph-info">

						  <div class="form" id="f_status0">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="fm_validation" method="post"  >
                              <h1>Basic Information</h1>

							  <div class="form-group " >
							  <label for="member_name" class="control-label col-sm-2">Username<span class="text-danger" >*</span></label>
							  <div class="col-sm-3">
								<?PHP     echo htmlentities($member_id, ENT_QUOTES) ?>
							  </div>
						     </div>


							  <div class="form-group " >
							  <label for="member_name" class="control-label col-sm-2">Name<span class="text-danger" >*</span></label>
							  <div class="col-sm-5">
								  <input class="form-control" id="member_name" name="member_name" maxlength="70" type="text" required value="<?PHP     echo htmlentities($member_name, ENT_QUOTES) ?>"  onKeyUp="dodacheck(this)"/>
							  </div>
						     </div>
						  <div class="form-group "> <label for="address_mobile" class="control-label col-sm-2">Mobile  </label> <div class="col-sm-5"> <input class="form-control" id="address_mobile" name="address_mobile"  maxlength="15"  type="number"   value="<?PHP     echo htmlentities($address_mobile, ENT_QUOTES) ?>" /> </div> </div>



								   <div class="form-group "> <label for="address_email" class="control-label col-sm-2">Email </label> <div class="col-sm-5"> <input class="form-control" id="address_email" name="address_email"  maxlength="70"  type="email"   value="<?PHP     echo htmlentities($address_email, ENT_QUOTES) ?>" /> </div> </div>

 



                                    <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
										  <input type="hidden" name="edit_row_id" value="<?PHP    echo $edit_row_id ?>" />
                                              <button class="btn btn-danger" name="Submit0" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>

							</form></div> 
                          </div>
                      </section>
					  </div>



					  <div class="row">
                      <section class="panel">
                       <div class="panel-info" id="f_status3">
                              <div class="panel-heading"> Change Password</div>
							</div>
                          <div class="panel-body bio-graph-info">
						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  >

						 <div class="form-group ">
									  <label for="password" class="control-label col-sm-2">Current Password</label>
									  <div class="col-sm-3" style="font-family:Times New Roman, Times, serif; color:#fff;">
										  <?PHP   echo $password_temp ?>
									  </div>


								  </div>

						 

								  <div class="form-group ">
									  <label for="password" class="control-label col-sm-2">New Password</label>
									  <div class="col-sm-3">
										  <input class="form-control " id="password" name="password" type="password" autocomplete="off" style="font-family:Times New Roman, Times, serif" required/>
									  </div>
									   <div class="col-sm-6">
									  <input  type="button" readonly="true" class="btn btn-info" value="Show" id="show_id" onClick="populateform()">
									  <input  type="button" readonly="true"  class="btn btn-info" id="generate_password" onClick="generatepass(6)" value="Generate Password">
									  </div>

								  </div>
								  <div class="form-group ">
									  <label for="confirm_password" class="control-label col-sm-2">Confirm New Password</label>
									  <div class="col-sm-3">
										  <input class="form-control " id="confirm_password" name="confirm_password" type="password" style="font-family:Times New Roman, Times, serif" required/>
									  </div>
								  </div>


                                    <div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
										  <input type="hidden" name="edit_row_id" value="<?PHP    echo $edit_row_id ?>" />
                                              <button class="btn btn-danger" name="Submit3" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>

							</form></div>
                          </div>
                      </section>
					  </div>


									   


                              </div>
							   <?PHP    } echo $report ?>
						</div>
                  </section>
                  </div>
                </aside>


              </div>



          </section>
      </section>
      <!--main content end-->
  </section>


     </section>
<span id="update_script">  </span>
  <?PHP      echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['text_editor'].$basic_js_details_array['advance'].$basic_js_details_array['drop_down']; ?>

 
<script>
 
 




function generatepass(plength){
var keylist="ABCDEFGHIJKLMOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz123456789!@#%*+";
var temp='';
for (i=0;i<plength;i++)
temp+=keylist.charAt(Math.floor(Math.random()*keylist.length))
document.getElementById("password").value=temp;
document.getElementById("confirm_password").value=temp;
document.getElementById("show_id").value="Hide"
document.getElementById("password").type="text";
document.getElementById("confirm_password").type="text";
}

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

}
 

 

</script>
 

  </body>
</html>
