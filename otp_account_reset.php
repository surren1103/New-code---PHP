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
if($_POST['Submit']=='Reset')
{

$a_auth=$_POST['a_auth'];
$reset_password="RsETzLMn";
for($i=0;$i<sizeof($a_auth);$i++)
{ 
$sql_query='UPDATE  web_account_setup SET
reset_password= "'.$reset_password.'",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where id ="'.$a_auth[$i].'"';

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
if($result)
{
$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Password are reset...</div>';
$log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP   echo $breadcrumb_details ;	?>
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

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"   enctype="multipart/form-data">
								 

<?PHP 


$a_id=$ref_mem_id;
$result='';
$class_details='
	<input type="hidden" name="user_id_ref" value="'.$a_id.'">
	<table class="table table-hover" id="sample_1"  >
                            <thead>
                              <tr>
	 <th>
	 <label class="label_check" for="check_all" style="float:left; padding-right:15px;">Check all &nbsp&nbsp;<input type="checkbox" name="check_all" id="check_all"  value="1" onclick="call_check_all()" ></label>
	 <div style="text-align:right;font-size:12px;color:red">Note: Red color indicates Password not yet  changed</div></th>
	 </tr></thead>
                            <tbody><tr><td>';
$order_by_search="";
$category_order_array=array();
$category_name_array=array();
$counter=0;

$query="SELECT id, member_id,member_name,reset_password FROM web_account_setup Where del = 1 AND  member_id!='igrapix' ORDER BY id ASC" ;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);
while(($rows = mysqli_fetch_array($result)) != false)
{

$web_id=$rows['id'];
$web_member_id=$rows['member_id'];
$web_member_name=$rows['member_name'];
$web_reset_password=$rows['reset_password'];

if($web_reset_password!='')
$disp_color='style="color:#c40000"';
else
$disp_color='style="color:#000000"';


$bg_color="";
if($counter%2==0)
$bg_color="bgcolor='#F4F4F4'";
$class_details_temp.='<div class="col-sm-2"><label class="label_check" id="check_label_'.$counter.'" for="a_auth['.$counter.']" style="float:left; padding-right:15px;"><input type="checkbox" name="a_auth[]" id="a_auth['.$counter.']"  value="'.$web_id.'" >&nbsp;&nbsp;<span '.$disp_color.' >'.$web_member_name.' ('.$web_member_id.')</span>	 </label></div>';

$counter++;
}
$class_details.=$class_details_temp;

    $class_details.='<input type="hidden" name="check_box_count" id="check_box_count" value="'.$counter.'">
</td></tr>	</tbody></table>';

	echo $class_details;


?>


								   <div class="form-group" >
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Reset" >Reset</button>

                                          </div>
                                      </div>
<?PHP   ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>

				</aside>

              </div>



          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['advance'];  ?>
<script type="text/javascript">

function call_check_all()
{
var result,cname1,cname2;
if(document.getElementById('check_all').checked==true)
{
result=true;
cname1="label_check c_off";
cname2="label_check c_on";
}
else
{
result=false;
cname1="label_check c_on";
cname2="label_check c_off";
}
var total=document.getElementById('check_box_count').value;
for(var i=0;i<total;i++)
{
var label='a_auth['+i+']';
var check_label='#check_label_'+i;
$(check_label).removeClass( cname1).addClass(cname2);
document.getElementById(label).checked=result;
}
}





    </script>

  </body>
</html>
