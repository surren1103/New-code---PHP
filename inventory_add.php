<?PHP 
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
 

if($_SERVER['REQUEST_METHOD']=='POST')
{
$ref_p_name=$_POST['product_name'];
$ref_p_sub_name=$_POST['p_sub_name'];
$ref_p_category=$_POST['p_category'];
$ref_p_code=$_POST['p_code'];

$form_reset=$_POST['in_form_reset'];
if($_SESSION['check_in_form_submit']!=$form_reset)
{
$_SESSION['check_in_form_submit']=$form_reset;

if($_POST['SubmitProduct']!='')
{  
$ig_proid=$_POST['proid'];
 
$ig_proid=addslashes(trim($ig_proid));
 
 
$product_name=$_POST['product_name'];
$p_sub_name=$_POST['p_sub_name'];
$p_category=$_POST['p_category'];
$p_make=$_POST['p_make'];
$p_brand=$_POST['p_brand'];
$p_model_no=$_POST['p_model_no'];
$p_serial_no=strtoupper($_POST['p_serial_no']);
$p_quan=$_POST['p_quan'];
$p_unit=$_POST['p_unit'];
$p_cycle=$_POST['p_cycle'];
$p_description=$_POST['p_description'];
$p_reg_mobile=$_POST['p_reg_mobile'];
$p_reg_email=$_POST['p_reg_email'];
$p_cust_mobile=$_POST['p_cust_mobile'];
$p_cust_email=$_POST['p_cust_email'];
$p_cust_id=$_POST['p_cust_id'];
$p_ref_link=$_POST['p_ref_link'];
$p_username=$_POST['p_username'];
$p_password=$_POST['p_password'];
$p_warranty=$_POST['p_warranty'];
$p_wg_type=$_POST['p_wg_type'];
$p_wg_mvo=$_POST['p_wg_mvo']; 
$p_date=$_POST['p_date'];
$p_warranty_dt=$_POST['p_warranty_dt']; 
$p_amount=$_POST['p_amount']; 
$p_subscribe=$_POST['p_subscribe'];

$p_fresh=$_POST['p_fresh'];
$p_loan=$_POST['p_loan'];
$p_insurance=$_POST['p_insurance'];
$p_code=$_POST['p_code']; 




 $product_name=addslashes($product_name);
 $p_sub_name=addslashes($p_sub_name);
 $p_category=addslashes($p_category);
 $p_make=addslashes($p_make);
 $p_brand=addslashes($p_brand);
 $p_model_no=addslashes($p_model_no);
 $p_serial_no=addslashes($p_serial_no);
 $p_quan=addslashes($p_quan);
 $p_cycle=addslashes($p_cycle);
 $p_description=addslashes($p_description);
 $p_reg_mobile=addslashes($p_reg_mobile);
 $p_reg_email=addslashes($p_reg_email);
 $p_cust_mobile=addslashes($p_cust_mobile);
 $p_cust_email=addslashes($p_cust_email);
 $p_cust_id=addslashes($p_cust_id);
 $p_ref_link=addslashes($p_ref_link);
 $p_username=addslashes($p_username);
 $p_password=addslashes($p_password);
 $p_warranty=addslashes($p_warranty);
 $p_wg_type=addslashes($p_wg_type);
 $p_wg_mvo=addslashes($p_wg_mvo);
 $p_amount=addslashes($p_amount);
 $p_subscribe=addslashes($p_subscribe);

 $p_fresh=addslashes($p_fresh);
 $p_loan=addslashes($p_loan);
 $p_insurance=addslashes($p_insurance);
 $p_code=addslashes(trim($p_code));


 

//$p_description=str_replace("../images/",$bs_site_url."/images/",$p_description);
  if($ig_proid && is_numeric($ig_proid))
  {
    $row_select=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_code FROM `inventory_tb` WHERE  del=1 AND id='".$ig_proid."' ")); 
    $p_code=$row_select['p_code'];
    $ref_p_code=$ig_proid;
  }
  else
  { 
    $row_select=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND p_category='$p_category' AND product_name='$product_name' AND p_sub_name='$p_sub_name' ORDER BY p_code+0 DESC ")); 
    $p_code=$row_select['p_code'];
    $p_code++;
    $p_code=str_pad($p_code, 2,0,STR_PAD_LEFT);
  }


if($p_date!='')
$p_date=date('Y-m-d',strtotime($p_date));
if($p_warranty_dt!='')
$p_warranty_dt=date('Y-m-d',strtotime($p_warranty_dt));   
$sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM `inventory_tb` WHERE  del=1 AND id!='$ig_proid' AND p_category='$p_category' AND product_name='$product_name' AND p_sub_name='$p_sub_name' AND p_code='$p_code' ")); 
if($sql_check==0 && $p_category && $product_name && $p_sub_name && $p_code) 
{
$sql_pro_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.p_code, B.p_code, C.c_code FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1 AND B.del=1 AND C.del=1 AND A.id='$p_sub_name' "));
  $f_product_code=$sql_pro_id[2].$sql_pro_id[1].$sql_pro_id[0].$p_code;

if($ig_proid && is_numeric($ig_proid))
{ 
$row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan from inventory_tb where id='$ig_proid'")); 
$a_quan=$row_select_id[0];


$f_quantity=$a_quan+$p_quan;
 

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_tb SET 
	  p_ref_no= "'.$f_product_code.'",
    product_name= "'.$product_name.'",
    p_sub_name= "'.$p_sub_name.'",
    p_category= "'.$p_category.'",
    p_code = "'.$p_code.'",
    p_date= "'.$p_date.'", 
    p_make= "'.$p_make.'", 
    p_brand= "'.$p_brand.'", 
    p_model_no= "'.$p_model_no.'", 
    p_serial_no= "'.$p_serial_no.'", 
    p_quan= "'.$f_quantity.'", 
    p_unit= "'.$p_unit.'", 
    p_cycle= "'.$p_cycle.'", 
    p_description= "'.$p_description.'",
    p_reg_mobile= "'.$p_reg_mobile.'",
    p_reg_email= "'.$p_reg_email.'",
    p_cust_mobile= "'.$p_cust_mobile.'",
    p_cust_email= "'.$p_cust_email.'",
    p_cust_id= "'.$p_cust_id.'",
    p_ref_link= "'.$p_ref_link.'",
    p_username= "'.$p_username.'",
    p_password= "'.$p_password.'",
    p_warranty= "'.$p_warranty.'",
    p_warranty_dt= "'.$p_warranty_dt.'",
    p_wg_type= "'.$p_wg_type.'",
    p_wg_mvo= "'.$p_wg_mvo.'",
    p_amount= "'.$p_amount.'",  
    p_subscribe= "'.$p_subscribe.'",   
    p_fresh= "'.$p_fresh.'",  
    p_loan= "'.$p_loan.'",  
    p_insurance= "'.$p_insurance.'",   
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$ig_proid.'"');
 
 if($f_quantity!=$a_quan)
 {
     mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_consume (p_id, t_quantity, ref_id, p_type, p_quantity, created_dt, created_ip, created_by) 
VALUES ('$ig_proid', '$f_quantity', '$ig_proid', 'Purchase', '$p_quan', '$a_user_dt', '$a_user_ip', '$a_username' )");
 }

}
else
{ 
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_tb(p_ref_no, product_name, p_sub_name, p_category, p_code, p_date, p_make, p_brand, p_model_no, p_serial_no, p_quan, p_unit, p_cycle, p_description,  p_reg_mobile, p_reg_email, p_cust_mobile, p_cust_email, p_cust_id,p_ref_link, p_username, p_password, p_warranty, p_warranty_dt, p_wg_type, p_wg_mvo, p_amount, p_subscribe, p_fresh, p_loan, p_insurance, created_dt, created_by, created_ip) VALUES ('$f_product_code', '$product_name', '$p_sub_name', '$p_category', '$p_code', '$p_date', '$p_make', '$p_brand', '$p_model_no', '$p_serial_no', '$p_quan', '$p_unit', '$p_cycle', '$p_description',  '$p_reg_mobile', '$p_reg_email', '$p_cust_mobile', '$p_cust_email', '$p_cust_id', '$p_ref_link', '$p_username', '$p_password', '$p_warranty', '$p_warranty_dt', '$p_wg_type', '$p_wg_mvo', '$p_amount', '$p_subscribe', '$p_fresh', '$p_loan', '$p_insurance', '$a_user_dt', '$a_username', '$a_user_ip')  ");
if($result)
{
$sql_select_id="select id from inventory_tb where p_ref_no='$f_product_code' AND created_dt='$a_user_dt' AND created_by='$a_username' AND created_ip='$a_user_ip' AND del=1 ORDER BY id DESC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id);
$ig_proid=$row_select_id['id'];
$ref_p_code=$ig_proid;
} 

if($ig_proid){
mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_consume (p_id, t_quantity, ref_id, p_type, p_quantity, created_dt, created_ip, created_by) 
VALUES ('$ig_proid', '$p_quan', '$ig_proid', 'Purchase', '$p_quan', '$a_user_dt', '$a_user_ip', '$a_username' )"); 
}


}

if($result)
{
if($ig_proid){
 
mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_addon_tb SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where p_id = "'.$ig_proid.'" AND del=1');


$p_add_on=$_POST['p_add_on'];
$p_addon_m=$_POST['p_addon_m'];
$p_add_id=$_POST['p_add_id'];
for($d=0;$d<sizeof($p_add_on);$d++)
{
$p_add_on[$d]=addslashes($p_add_on[$d]);
$p_addon_m[$d]=addslashes($p_addon_m[$d]);
$p_add_id[$d]=addslashes($p_add_id[$d]);
 
if($p_add_id[$d] && is_numeric($p_add_id[$d]))
{
	mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_addon_tb SET 
	p_id= "'.$ig_proid.'",
    p_add_on= "'.$p_add_on[$d].'",
    p_maintain= "'.$p_addon_m[$d].'", 
    del= "1",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$p_add_id[$d].'"');
}
else if($p_add_on[$d]!='')
{
mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_addon_tb (p_id, p_add_on, p_maintain, created_dt, created_ip, created_by) VALUES ('$ig_proid', '$p_add_on[$d]', '$p_addon_m[$d]', '$a_user_dt', '$a_user_ip', '$a_username' )"); 
}
}

mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_attach SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where p_id = "'.$ig_proid.'" AND del=1');

$file_name=$_POST['file_name'];
$an_order=$_POST['an_order'];
$an_title=$_POST['an_title']; 
$p_att_id=$_POST['p_att_id'];
for($i=0;$i<sizeof($file_name);$i++)
{
$an_file_name=trim(addslashes($file_name[$i]));
$an_file_order=addslashes($an_order[$i]);
$an_file_title=addslashes($an_title[$i]);
$an_att_id=addslashes($p_att_id[$i]);
if($an_att_id && is_numeric($an_att_id))
{
	mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_attach SET 
	p_id= "'.$ig_proid.'",
    title= "'.$an_file_title.'",
    attachment= "'.$an_file_name.'",
    a_order= "'.$an_file_order.'", 
    del= "1",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$an_att_id.'"');
}
else if($an_file_name!='')
{
mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_attach(p_id, title,  attachment, a_order,  created_dt, created_ip, created_by) VALUES ( '$ig_proid', '$an_file_title', '$an_file_name', '$an_file_order', '$a_user_dt', '$a_user_ip', '$a_username') ");
}

} 

$cf_id=$_POST['cf_id'];
$cf_rid=$_POST['cf_rid']; 
$cf_name=$_POST['cf_name'];

if(sizeof($cf_id)>0)
{
mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_credential SET
    del= "0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where p_id = "'.$ig_proid.'" AND del=1');

for($i=0;$i<sizeof($cf_id);$i++)
{
$fn_cf_id=trim(addslashes($cf_id[$i]));
$fn_cf_rid=addslashes($cf_rid[$i]);
$fn_cf_name=addslashes($cf_name[$i]); 
if($fn_cf_name!='')
$fn_cf_name=trim(encryptInventory($fn_cf_name));

if($fn_cf_rid && is_numeric($fn_cf_rid))
{ 
  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_credential SET 
    p_id= "'.$ig_proid.'",
    c_id= "'.$p_category.'",
    f_id= "'.$fn_cf_id.'",
    f_data= "'.$fn_cf_name.'", 
    del= "1",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$fn_cf_rid.'"');
}
else if($fn_cf_name!='')
{
    mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_credential(p_id, c_id,  f_id, f_data,  created_dt, created_ip, created_by) VALUES ( '$ig_proid', '$p_category', '$fn_cf_id', '$fn_cf_name', '$a_user_dt', '$a_user_ip', '$a_username') ");
}

} 
}

 

$p_sub_id=$_POST['p_sub_id'];
$ps_sub_from=$_POST['ps_sub_from']; 
$ps_t_amount=$_POST['ps_t_amount'];
$ps_interval=$_POST['ps_interval'];
$ps_interval_type=$_POST['ps_interval_type'];
$ps_b_currency=$_POST['ps_b_currency'];

mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_sub_master SET
    del= "0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where p_id = "'.$ig_proid.'" AND del=1');

for($i=0;$i<sizeof($ps_interval);$i++)
{
$fn_p_sub_id=trim(addslashes($p_sub_id[$i]));
$fn_ps_t_amount=addslashes($ps_t_amount[$i]);
$fn_ps_interval=addslashes($ps_interval[$i]);
$fn_ps_interval_type=addslashes($ps_interval_type[$i]);
$fn_ps_b_currency=addslashes($ps_b_currency[$i]);

 
$fn_ps_sub_from='';
if($ps_sub_from[$i]!='')
$fn_ps_sub_from=date('Y-m-d',strtotime($ps_sub_from[$i])); 
 

if($fn_p_sub_id && is_numeric($fn_p_sub_id))
{ 
  mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE inventory_sub_master SET 
    p_id= "'.$ig_proid.'",
    sub_from= "'.$fn_ps_sub_from.'", 
    t_amount= "'.$fn_ps_t_amount.'",
    b_interval= "'.$fn_ps_interval.'",
    b_interval_type= "'.$fn_ps_interval_type.'", 
    b_currency= "'.$fn_ps_b_currency.'", 
    del= "1",
    updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'",
    updated_dt = "'.$a_user_dt.'"
    where id ="'.$fn_p_sub_id.'"');
}
else if($fn_ps_sub_from && $fn_ps_interval)
{
    mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO inventory_sub_master(p_id, sub_from, t_amount, b_currency, b_interval, b_interval_type, created_dt, created_ip, created_by, updated_dt) VALUES ( '$ig_proid', '$fn_ps_sub_from', '$fn_ps_t_amount', '$fn_ps_b_currency', '$fn_ps_interval', '$fn_ps_interval_type', '$a_user_dt', '$a_user_ip', '$a_username', '$a_user_dt') ");
}

} 

include_once("inventory_info.php");
productSubscription($ig_proid,$a_user_dt,$a_user_ip,$a_username);

}
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Successful',$ig_proid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else if($report=='')
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$ig_proid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else
{
    $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Ref No. already exists...</div>';
    ///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$ig_proid.' Exists',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
 /*
else
{

if($allow_flag==2)
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Ref No. already exists...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$ig_proid.' Exists',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);	
}
else
{
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Oops!</strong> Invalid Ref No....</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$ig_proid.'Invalid ',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

} */

 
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

}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


function encryptInventory($data_input){
    $key = "igpayrollkey17";
    $td = mcrypt_module_open('cast-256', '', 'ecb', '');
    $iv = mcrypt_create_iv (mcrypt_enc_get_iv_size($td), MCRYPT_RAND);
    mcrypt_generic_init($td, $key, $iv);
    $encrypted_data = mcrypt_generic($td, $data_input);
    mcrypt_generic_deinit($td);
    mcrypt_module_close($td);
    $encoded_64=base64_encode($encrypted_data);
    return $encoded_64;
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?> 
	<style>
#progressbar {
margin-bottom: 30px;
overflow: hidden;
display: inline;
counter-reset: step;
}
#progressbar li {
list-style-type: none;
color: #666;
text-transform: uppercase;
font-size: 9px;
width: 16.66%;
float: left;
position: relative;
margin: 10px 0px;
}
#progressbar > li > a:hover, #progressbar > li > a:focus {
    text-decoration: none;
    background-color: transparent!important;
}
#progressbar li a:before {
content: counter(step);
counter-increment: step;
width: 25px;
line-height: 25px;
display: block;
font-size: 14px;
color: #333;
background: #CCC;
border-radius: 3px;
margin: 0 auto 5px auto;
position: relative;
z-index: 2;
text-align: center;
}
#progressbar li:after {
content: '';
width: 100%;
height: 2px;
background: #CCC;
position: absolute;
left: -50%;
top: 18px;
z-index: 1;
}
#progressbar li:first-child:after {
content: none;
}
#progressbar li.nactive a:before, #progressbar li.nactive:after  {
background: #27AE60;
color: white;
}
 #progressbar li.nactive a  { color: #27AE60;}
	</style>
</head> 
<body> 
<section id="container"> 
      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper ig_inventory">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->
        	 <div id="top_notification" class="ig_inventory"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
	  
                 
				  <div class="row">
							 
               
                          
                          
						  <?PHP  if(strtolower($a_username)=='inventory') echo $report; ?>
                              
						  <div class="form">
              
        <form  method="post" enctype="multipart/form-data">                    
 
  <div class="col-sm-2 no-padding">
    <section class="panel">
  <div class="panel-body">
    <div class="form-group ">
          <label for="ig_ref_no" class="control-label col-sm-12">Ref No.<span class="text-danger" >*</span></label>
          <div class="col-sm-12 input-group m-bot15  no-padding">
            <input class="form-control input-lg" id="ig_ref_no" name="ig_ref_no" autocomplete="off" type="text"  />  
           <span class="input-group-btn"><button class="form-control input-lg btn btn-primary btn-lg"  type="submit" name="Submit" value="Search"><i class="icon-arrow-right"></i></button></span></div>
          
  </div>

  
  <?PHP

  $sql_select="SELECT * FROM `inventory_tb` WHERE  del=1 AND p_make='' AND p_brand='' ORDER BY id DESC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  $cma_str='';
  $counter=mysqli_num_rows($result_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
  $c_id=$row_select['id'];
  $p_ref_no=$row_select['p_ref_no'];  
  $cma_str.='<a href="inventory_add.php?prid='.$c_id.'">'.$p_ref_no.'</a><br>';   
  } 
  if($cma_str)
  {
    echo '<h3>Pending<small> ('.$counter.')</small></h3>
    <div  class="col-sm-12" style="height:auto; max-height:250px; overflow-y:auto">'.substr($cma_str, 0,-4).'</div>';
  }

  ?>
</div>
</section>
  </div>
</form>
  <div class="col-sm-10">
      
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status" enctype="multipart/form-data">
          
<section class="panel">
  <div class="panel-body">
<div class="form-group ">
<label for="p_category" class="control-label col-sm-2">Category<span class="text-danger" >*</span></label><div class="col-sm-6"> 
<select class="form-control" name="p_category"  id="p_category" required onchange="callProductList(this.value)">
<?PHP 

if($ref_p_name=='')
{
  $prid=$_REQUEST['prid'];
  $ig_ref_no=$_REQUEST['ig_ref_no'];
 
  if($_POST['Submit']=='Search' && $ig_ref_no)
  { 
    $sql_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND p_ref_no='$ig_ref_no' ")); 
    $ref_p_name=$sql_check['product_name'];
    $ref_p_sub_name=$sql_check['p_sub_name'];
    $ref_p_category=$sql_check['p_category'];
    $ref_p_code=$sql_check['id']; 
  } 
  else if($prid && is_numeric($prid))
  {
    $sql_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `inventory_tb` WHERE  del=1 AND id='$prid' ")); 
    $ref_p_name=$sql_check['product_name'];
    $ref_p_sub_name=$sql_check['p_sub_name'];
    $ref_p_category=$sql_check['p_category'];
    $ref_p_code=$sql_check['id'];
  }
}

$sql_select="SELECT A.id, A.title, A.c_code, COUNT(B.id) FROM `inventory_category` AS A LEFT JOIN inventory_tb AS B ON A.id=B.p_category WHERE A.del=1 GROUP BY A.id ORDER BY A.c_code ASC";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
while(($row_select=mysqli_fetch_array($result_select))!=false)
{
$c_id=$row_select[0];
$c_title=$row_select[1]; 
$c_code=$row_select[2]; 
$c_flag=$row_select[3]; 
$c_flag=($c_flag>0?' *':'');

if($ref_p_category==$c_id)
echo '<option value="'.$c_id.'" selected>'.$c_code.' - '.$c_title.$c_flag.'</option>'; 
else
echo '<option value="'.$c_id.'">'.$c_code.' - '.$c_title.$c_flag.'</option>'; 
} 
 
?>
</select>
</div>
</div>                    


<div class="form-group"> 
<label class="control-label col-sm-2" for="product_name">Product<span class="text-danger" >*</span></label> 
<div class="col-sm-6" id="product_name_id"> 
<select class="form-control" name="product_name"  id="product_name" required  onchange="callSubProductList(this.value)"> 
<?PHP

if($ref_p_category){
  $sql_select="SELECT A.id, A.title, A.p_code, COUNT(B.id) FROM `inventory_master_product` AS A LEFT JOIN inventory_tb AS B ON A.id=B.product_name WHERE A.del=1 AND A.c_id='".$ref_p_category."' GROUP BY A.id ORDER BY A.p_code ASC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
    $c_id=$row_select[0];
    $c_title=$row_select[1]; 
    $p_code=$row_select[2]; 
    $c_flag=$row_select[3]; 
    $c_flag=($c_flag>0?' *':'');
  if($ref_p_name==$c_id)
  echo '<option value="'.$c_id.'" selected>'.$p_code.' - '.$c_title.$c_flag.'</option>'; 
  else
  echo '<option value="'.$c_id.'">'.$p_code.' - '.$c_title.$c_flag.'</option>'; 
  } 
}


?>
</select>  
</div>    
</div>

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_sub_name">Sub Type<span class="text-danger" >*</span></label> 
<div class="col-sm-6" id="sub_product_name_id">
<select class="form-control" name="p_sub_name"  id="p_sub_name" required onchange="callProductIdList(this.value)"> 
<?PHP

if($ref_p_category && $ref_p_name){
  $sql_select="SELECT A.id, A.title, A.p_code, COUNT(B.id) FROM `inventory_master_subproduct` AS A LEFT JOIN inventory_tb AS B ON A.id=B.p_sub_name WHERE A.del=1 AND A.c_id='".$ref_p_category."' AND A.p_id='".$ref_p_name."' GROUP BY A.id ORDER BY A.p_code ASC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
  $c_id=$row_select[0];
  $c_title=$row_select[1]; 
  $p_code=$row_select[2];
  $c_flag=$row_select[3]; 
  $c_flag=($c_flag>0?' *':'');
  if($ref_p_sub_name==$c_id)
  echo '<option value="'.$c_id.'" selected>'.$p_code.' - '.$c_title.$c_flag.'</option>'; 
  else
  echo '<option value="'.$c_id.'">'.$p_code.' - '.$c_title.$c_flag.'</option>'; 
  } 
}
?>
</select> 
</div>  
</div> 

<div class="form-group"> 
<label class="control-label col-sm-2" for="p_code">Product ID<span class="text-danger" >*</span></label> 
<div class="col-sm-6" id="sub_product_no_id">
<select class="form-control" name="p_code"  id="p_code" required onchange="callRefValidation()"><option value="_add_new_"> Add New Product</option>
 
<?PHP
 
if($ref_p_category && $ref_p_name && $ref_p_sub_name){
  $sql_select="SELECT * FROM `inventory_tb` WHERE  del=1 AND p_category='".$ref_p_category."' AND product_name='".$ref_p_name."' AND p_sub_name='".$ref_p_sub_name."'  ORDER BY p_code+0 ASC";
  $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
  while(($row_select=mysqli_fetch_array($result_select))!=false)
  {
  $c_id=$row_select['id'];
  $p_code=$row_select['p_code'];
  $p_make=$row_select['p_make']; 
  $p_brand=$row_select['p_brand']; 
  if($ref_p_code==$c_id)
  echo '<option value="'.$c_id.'" selected>'.$p_code.' - '.$p_make.' '.$p_brand.'</option>'; 
  else
  echo '<option value="'.$c_id.'">'.$p_code.' - '.$p_make.' '.$p_brand.'</option>'; 
  } 
}
?>
</select> 
</div> 
  <input type="hidden" name="tabref" id="tabref" value="<?PHP echo $_POST['SubmitProduct']; ?>"/>

</div> 



 
                                  
                                  <div id="tab-container">

								  
								</div> </div>
                  <?PHP  echo $report ?>
              </section> </form> </div>

                                  
                              </div>
						
						   </div> 
                
				  </aside> 
							  
              </div>
			  
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>

  <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['advance'].$basic_js_details_array['text_editor'].$basic_js_details_array['drop_down'];  ?>
<script src="inventory.js?v=<?PHP echo date('ymdHi'); ?>"></script>
 
<script>
$(document).ready(function() {
$('#p_category').multipleSelect({filter: true, single: true}); 
$('#product_name').multipleSelect({filter: true, single: true}); 
$('#p_sub_name').multipleSelect({filter: true, single: true}); 
$('#p_code').multipleSelect({filter: true, single: true}); 
 });

<?PHP if($_POST['SubmitProduct'] || $ref_p_code) echo '$(document).ready(function() { callRefValidation() }); ';  ?>
</script> 
  </body>
</html>
