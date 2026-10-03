<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once('page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before the save handler below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['Submit']=='Save')
{

$a_auth=$_POST['a_auth'];
$user_id_ref =$_POST['user_id_ref'];
$menu_id=$_POST['menu_id'];
$user_row_id =$_POST['user_row_id'];



 
mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE  authentication_tb SET 
authentication= "0",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where user_id ="'.$user_id_ref.'" AND authentication=1 AND del=1');

for($i=0;$i<sizeof($a_auth);$i++)
{ 
$sql_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM `authentication_tb` WHERE menu_id="'.$a_auth[$i].'" AND user_id="'.$user_id_ref.'" AND del=1')); 
$user_row_id=$sql_check['id'];
if($user_row_id=='')
{
$sql_query="INSERT INTO  authentication_tb (user_id,  menu_id, authentication,  created_dt, created_ip, created_by) VALUES ('$user_id_ref', '$a_auth[$i]', '1', '$a_user_dt', '$a_user_ip', '$a_username') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}
else if($user_row_id)
{
$sql_query='UPDATE  authentication_tb SET
user_id= "'.$user_id_ref.'",
menu_id= "'.$a_auth[$i].'",
authentication= "1",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where id ="'.$user_row_id.'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
} 

}
if($result)
{

$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';

$des='User id->'.$user_id[0];
$log_object=array($url_ref,'Update','Successful',$des,$a_user_dt,$a_user_ip,$a_user_os,$a_username);

insert_log($log_object);

}
else
{
$des='User id->'.$user_id[0];
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Add','Unsuccessful',$des,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
	<?PHP  echo $basic_style_details_array['basic']; ?>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="panel">

                          <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"   enctype="multipart/form-data">
								  <div class="form-group ">
                                          <label for="position" class="control-label col-sm-2">Select User <span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
										  <select class="form-control  input-sm" name="member_id" id="member_id"  required  onchange="this.form.submit()">


                                              <option value="">--Select One--</option>
											   <?PHP 
											   $f_user_list=array(); 
                                               $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT GROUP_CONCAT( DISTINCT(user_id) SEPARATOR ',')  FROM authentication_tb WHERE  del=1"));
                                               $f_user_list=explode(',',$sql_query[0]);


											   $ref_mem_id=$_POST['member_id'];
											   if($ref_mem_id=='')$ref_mem_id=$_REQUEST['uid'];
											      $sql_section='SELECT * FROM  web_account_setup WHERE del=1 AND access_type!="Global" ORDER BY member_id ASC';
												  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
												  while(($row_section=mysqli_fetch_array($result_section))!=false)
												   {
														$p_id=$row_section['id'];
														$member_id=$row_section['member_id'];
														$member_name=$row_section['member_name'];
                                                   	    $f_status='';
                                                        if(in_array($p_id,$f_user_list)==true)
                                                        $f_status=' *';
														

														if($p_id==$ref_mem_id)
														echo '<option value="'.$p_id.'" selected>'.$member_id.' - '.stripslashes($member_name).$f_status.'</option>';
														else
														echo '<option value="'.$p_id.'">'.$member_id.' - '.stripslashes($member_name).$f_status.'</option>';

												 }
											  ?>

			</select>



                                          </div>
                                      </div>

<?PHP 
if($ref_mem_id)
{



$a_id=$ref_mem_id;
$result='';



$class_details='
	<input type="hidden" name="user_id_ref" value="'.$a_id.'">
	<table class="table table-hover" id="sample_1"  >
                            <thead>
                              <tr>


	 <th>
	 <label class="label_check" for="check_all" style="float:left; padding-right:15px;">Main Menu&nbsp;&nbsp;<input type="checkbox" name="check_all" id="check_all"  value="1" onclick="call_check_all()" ></label>
	 </th>
	 <th nowrap>Sub Menu</th>
	 <th nowrap>Sub Menu</th>
	 <th nowrap>Sub Menu</th>
	 <th nowrap>Sub Menu</th>
	 </tr></thead>
                            <tbody>';
$order_by_search="";
$category_order_array=array();
$query2="SELECT id FROM admin_menu_category_tb Where del = 1 ORDER BY category_order ASC" ;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query2);
while(($rows = mysqli_fetch_array($result)) != false)
{
$category_order_array[] = $rows['id'];
}
if(sizeof($category_order_array)>0)
$order_by_search=" FIELD(category_id,'".implode("','",$category_order_array)."'), ";

$counter=0;
$check_counter=0;

$sql_main_menu="SELECT DISTINCT(main_menu_name) FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND category_id!=0 ORDER BY $order_by_search main_menu_order+0 ASC";
$result_main_menu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_main_menu);
while(($row_main_menu=mysqli_fetch_array($result_main_menu))!=false)
{
$b_main_menu_name=$row_main_menu['main_menu_name'];

$bg_color="";
if($counter%2==0)
$bg_color="bgcolor='#F4F4F4'";

$class_details_temp_1='<tr class="odd gradeX" '.$bg_color.'><td nowrap="nowrap"  height="25" class="hidden-phone">&nbsp;</td>';
$class_details_temp='<tr class="odd gradeX" '.$bg_color.'><td nowrap="nowrap"  height="25" class="hidden-phone">'.stripslashes($b_main_menu_name).'</td>';
$td_counter=0;
$sql_sub_menu="SELECT * FROM basic_admin_menu_tb WHERE main_menu_name='$b_main_menu_name' AND del=1 AND menu_enable=1 ORDER BY sub_menu_order ASC";
$result_sub_menu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub_menu);
while(($row_sub_menu=mysqli_fetch_array($result_sub_menu))!=false)
{
$m_id =$row_sub_menu['id'];
$sub_menu_name =$row_sub_menu['sub_menu_name'];
$sub_menu_link =$row_sub_menu['sub_menu_link'];
if($sub_menu_link!='')
{
if($sub_menu_name=='')
$sub_menu_name='Direct';
$sql_check='SELECT * FROM `authentication_tb` WHERE menu_id="'.$m_id.'" AND user_id="'.$a_id.'" AND del=1';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
$row_check=mysqli_fetch_array($result_check);
$auth_id=$row_check['id'];
$a_authentication=$row_check['authentication'];
if($a_authentication==1)
     $authentication_details=' <div class="col-sm-1"><label class="label_check" id="check_label_'.$check_counter.'" for="a_auth['.$check_counter.']" style="float:left; padding-right:15px;"><input type="checkbox" name="a_auth[]" id="a_auth['.$check_counter.']"  value="'.$m_id.'"  checked="checked">&nbsp;&nbsp;'.$sub_menu_name.'</label></div>';
else
	 $authentication_details='<div class="col-sm-1"><label class="label_check" id="check_label_'.$check_counter.'" for="a_auth['.$check_counter.']" style="float:left; padding-right:15px;"><input type="checkbox" name="a_auth[]" id="a_auth['.$check_counter.']"  value="'.$m_id.'" >&nbsp;&nbsp;'.$sub_menu_name.'</label></div>';

if($td_counter%4==0 && $td_counter!=0)
{
$class_details_temp.='</tr>'.$class_details_temp_1;
$td_counter=0;
}

$class_details_temp.='
<td nowrap="nowrap">
	'.$authentication_details.' 
</td>';

$check_counter++;

$td_counter++;
}

}
for($x=$td_counter;$x<4;$x++)
{
$class_details_temp.='<td>&nbsp;&nbsp;&nbsp;</td>';
}
$class_details_temp.='</tr>';
$counter++;
$class_details.=$class_details_temp;
}




    $class_details.='<input type="hidden" name="check_box_count" id="check_box_count" value="'.$check_counter.'">
	</tbody></table>';

	echo $class_details;


?>


								   <div class="form-group" >
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save" >Save</button>

                                          </div>
                                      </div>
<?PHP } ?>
                                  </form>
                              </div>
						  <?PHP  echo $report ?>
						   </div>
                      </section></div>

				</aside>

              </div>



          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['advance'];  ?>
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
