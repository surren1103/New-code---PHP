<?PHP
error_reporting(E_ALL);
ini_set('display_errors', 1);
$base_path = dirname(__FILE__);
include_once($base_path . '/widget.php');
include_once($base_path . '/password.php');
if(!isset($_SESSION['empusername_login']) || !$_SESSION['empusername_login']){
header("location:logout");
exit;
}
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs



if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['Submit']=='Save')
{
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;

$username=$_POST['username'];
$password=$_POST['password'];
$confirm_password=$_POST['confirm_password'];
$address_email=$_POST['address_email'];
$address_email=addslashes($address_email);
$search_string=' member_id="'.$username.'" ';
if($address_email)
$search_string.=' OR address_email="'.$address_email.'" ';
$sql_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM web_account_setup WHERE del=1 AND ( '.$search_string.' )');
if(mysqli_num_rows($sql_section_region)==0)
{

$password=trim($password);
if(trim($password)==trim($confirm_password))
{

$password=trim(encrypt($password));

$member_name=$_POST['member_name'];
$address_mobile=$_POST['address_mobile'];

$username=$_POST['username'];

$username=addslashes($username);
$member_name=addslashes($member_name);
$address_mobile=addslashes($address_mobile);
$address_email=addslashes($address_email);

if($dob!='')
$dob=date('Y-m-d',strtotime($dob));

$doj='';
if($from_date[0]!='')
$doj=date('Y-m-d',strtotime($from_date[0]));

// safe_insert() with $preserve_empty=true: reset_password/photo/acc_gender
// are NOT NULL columns with no default (verified against web_account_setup
// schema) - they must be stored as '' here, not converted to SQL NULL.
$insert_data = array(
    'member_id' => $username,
    'member_name' => $member_name,
    'address_mobile' => $address_mobile,
    'address_email' => $address_email,
    'password' => $password,
    'reset_password' => '',
    'photo' => '',
    'acc_gender' => '',
    'access_type' => 'Limit',
    'created_dt' => $a_user_dt,
    'created_ip' => (string)$a_user_ip,   // $a_user_ip is not set on most requests (see widget.php); created_ip is NOT NULL, so send '' (kept as '' by preserve_empty), never NULL
    'created_by' => $a_username
);
$result = safe_insert('web_account_setup', $insert_data, true);
if($result)
{
  $sql='SELECT id  FROM web_account_setup WHERE del=1 AND member_id="'.$username.'" AND created_dt="'.$a_user_dt.'" AND created_ip="'.$a_user_ip.'" AND created_by="'.$a_username.'"  ORDER BY id DESC';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$row=mysqli_fetch_array($result);
$member_id=$row[0];

mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO access_tb(user_id, random_id, random_id_1, random_id_2, random_id_3, random_id_4, date_base, day_base, allow_day, allow_from_time, allow_to_time, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES ('$member_id', '', '', '', '', '', 0, 1, '1,2,3,4,5,6,7', '00:00:00', '23:59:00', '$a_user_dt', '$a_user_ip', '$a_username', '$a_user_ip', '$a_username')");

$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$username,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$member_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Invalid Password...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$member_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Email ID already exists...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$address_email,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range'].$basic_style_details_array['drop_down']; ?>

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
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  >
								  <h4>Basic Information</h4>


                                      <div class="form-group ">
                                          <label for="member_name" class="control-label col-sm-2">Member Name<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
                                              <input class="form-control" id="member_name" name="member_name" maxlength="70" onKeyUp="dodacheck(this)"  type="text" required />
                                          </div>
                                      </div>



								   <div class="form-group "> <label for="address_mobile" class="control-label col-sm-2">Mobile </label> <div class="col-sm-3"> <input class="form-control" id="address_mobile" name="address_mobile"  maxlength="15"  type="number"   /> </div> </div>


								   <div class="form-group "> <label for="address_email" class="control-label col-sm-2">Email </label> <div class="col-sm-3"> <input class="form-control" id="address_email" name="address_email"  maxlength="70"  type="email"    /> </div> </div>

                   <div class="form-group ">
                                           <label for="username" class="control-label col-sm-2"> Username<span class="text-danger" >*</span></label>
                     <div class="col-sm-3">   <input class="form-control " id="username" name="username" type="text" onKeyUp="dodacheckalphanum(this)" autocomplete="off" required    />

                                           </div>
                                     </div>


								  <div class="form-group ">
									  <label for="password" class="control-label col-sm-2">Password</label>
									  <div class="col-sm-3">
										  <input class="form-control " id="password" name="password" type="password" autocomplete="off" required/>
									  </div>
									   <div class="col-sm-6">
									  <input  type="button" readonly="true" class="btn btn-info" value="Show" id="show_id" onClick="populateform()">
									  <input  type="button" readonly="true"  class="btn btn-info" id="generate_password" onClick="generatepass(6)" value="Generate Password">
									  </div>

								  </div>
								  <div class="form-group ">
									  <label for="confirm_password" class="control-label col-sm-2">Confirm Password</label>
									  <div class="col-sm-3">
										  <input class="form-control " id="confirm_password" name="confirm_password" type="password" required/>
									  </div>
								  </div>



								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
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
