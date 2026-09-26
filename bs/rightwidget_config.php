<?PHP 
session_start();
if(!$_SESSION['bsusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['bsusername_login'];
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
//////////////Log////////////
include('config.php');
include('log.php');
//////////////Set Time Zone/////////////////
$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query_time_zone);
if($result_time_zone)
{
$rows_time_zone = mysqli_fetch_array($result_time_zone);
$time_zone = $rows_time_zone['time_zone'];
$bs_site_url = $rows_time_zone['site_url'];
}
date_default_timezone_set($time_zone); 
$a_user_dt=date("Y-m-d H:i:s"); 
if($_SERVER['REQUEST_METHOD']!='POST')
{
$a_username=$_SESSION['bsusername_login'];
$log_object=array($url_ref,'View','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
 
if($_SERVER['REQUEST_METHOD']=='POST')
{
$pass_code_ref=$_POST['pass_code'];
$sql_check='SELECT * FROM  basic_admin_tb WHERE a_username="'.$a_username.'"  AND   a_del=1';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_check);
$row_check=mysqli_fetch_array($result_check);
$a_random_ref=$row_check['a_random'];
if($a_random_ref==$pass_code_ref)
{
$widget_title_ref =$_POST['widget_title_ref']; 
if($_POST['Submit']=='Save')
{
$a_auth=$_POST['a_auth'];
$menu_id=$_POST['menu_id'];
$user_row_id =$_POST['user_row_id'];

$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"],'UPDATE  widget_enable_tb SET 
w_enable= "0",
del= "0",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where user_id ="'.$widget_title_ref.'"');

for($i=0;$i<sizeof($menu_id);$i++)
{
if($user_row_id[$i]=='')
{
if($a_auth[$i]==1)
{
$sql_query="INSERT INTO  widget_enable_tb (category,  menu_id, 	w_enable,  created_dt, created_ip, created_by) VALUES ('$widget_title_ref', '$menu_id[$i]', '$a_auth[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);
}

}
else
{
$sql_query='UPDATE  widget_enable_tb SET 
menu_id= "'.$menu_id[$i].'",
w_enable= "'.$a_auth[$i].'",
del="1",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="'.$user_row_id[$i].'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);
}


}
if($result)
{

$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';

$des='User id->'.$user_id[0];
$log_object=array($url_ref,'Update','Successful',$des,$a_user_dt,$a_user_ip,$a_user_os,$a_username);

insert_log($log_object);

}
else
{
$des='User id->'.$user_id[0];
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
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
$report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Invalid Pass Code...</div>';
 
   ///////////////Update Log////////////////
 $log_object=array($url_ref,'Update','Unsuccessful','Invalid Passcode',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
 insert_log($log_object);
$pass_code_ref='';
}
}

 
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<!-- Bootstrap core CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/bootstrap-reset.css" rel="stylesheet">
    <!--external css-->
    <link href="../assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <!-- Custom styles for this template -->
    <link href="../css/style.css" rel="stylesheet">
    <link href="../css/style-responsive.css" rel="stylesheet" />

	 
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
		  
		  <aside class="profile-info col-lg-12">
	  
                  <div class="col-lg-12">
				  <section class="panel">
							 
                          <div class="panel-body"> 					  
							  
						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status">
								  
								  
								  <div class="form-group "> 
                                          <div class="col-sm-12">
										   
			<table width="700"><tr>
  <td align="right" bgcolor="#CCCCCC"> <span class="input">Pass code<span class="mendatory">*</span></span>
    <input type="password" name="pass_code" id="pass_code" size="15" class="input" required value="<?PHP  echo $pass_code_ref ?>" /></td></tr></table>
			     
                                          </div>
										  
                                      </div> 
									  
                                      
									  <div class="form-group " >
                                          <label for="page_title" class="control-label col-sm-2">Page Title<span class="text-danger" >*</span></label>
                                          <div class="col-sm-3">
										  <select class="form-control  input-sm" name="widget_title_ref" id="widget_title_ref"  required  onchange="this.form.submit()">
										  
			<option value="">--Widget Name--</option>
			<?PHP 
	     
			  if($widget_title_ref=='Gallery')
			  echo '<option value="Gallery" selected>Gallery</option>';
			  else
			  echo '<option value="Gallery">Gallery</option>';
		 
			?>
			</select>
			
			
                                              
                                          </div>
								 
											 </div> 
											 
										 
										<?PHP  if($widget_title_ref) { 	 
                                   
									  
								if($_SERVER['REQUEST_METHOD']=='POST')
{


											   

$result='';



$class_details=' <table class="table table-hover" id="sample_1"  >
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
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query2);
while(($rows = mysqli_fetch_array($result)) != false)
{
$category_order_array[] = $rows['id'];
}
if(sizeof($category_order_array)>0)
$order_by_search=" FIELD(category_id,'".implode("','",$category_order_array)."'), "; 
$counter=0;
$check_counter=0; 
$sql_main_menu="SELECT DISTINCT(main_menu_name) FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND category_id!=0 ORDER BY $order_by_search main_menu_order+0 ASC";
$result_main_menu=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_main_menu);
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
$result_sub_menu=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_sub_menu);
while(($row_sub_menu=mysqli_fetch_array($result_sub_menu))!=false)
{
$m_id =$row_sub_menu['id'];	
$sub_menu_name =$row_sub_menu['sub_menu_name'];		
$sub_menu_link =$row_sub_menu['sub_menu_link'];
if($sub_menu_link!='')
{	
if($sub_menu_name=='')
$sub_menu_name='Direct';
$sql_check='SELECT * FROM `widget_enable_tb` WHERE menu_id="'.$m_id.'" AND category="'.$widget_title_ref.'" AND del=1';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_check);
$row_check=mysqli_fetch_array($result_check);
$auth_id=$row_check['id'];
$a_authentication=$row_check['w_enable'];
if($a_authentication==1)
     $authentication_details=' <div class="col-sm-1"><label class="label_check" id="check_label_'.$check_counter.'" for="a_auth['.$check_counter.']" style="float:left; padding-right:15px;"><input type="checkbox" name="a_auth['.$check_counter.']" id="a_auth['.$check_counter.']"  value="1"  checked="checked">&nbsp;&nbsp;'.$sub_menu_name.'</label></div>';
else
	 $authentication_details='<div class="col-sm-1"><label class="label_check" id="check_label_'.$check_counter.'" for="a_auth['.$check_counter.']" style="float:left; padding-right:15px;"><input type="checkbox" name="a_auth['.$check_counter.']" id="a_auth['.$check_counter.']"  value="1" >&nbsp;&nbsp;'.$sub_menu_name.'</label></div>';
	 
if($td_counter%4==0 && $td_counter!=0)
{
$class_details_temp.='</tr>'.$class_details_temp_1;
$td_counter=0;
}	 

$class_details_temp.='
<td nowrap="nowrap">
	'.$authentication_details.'
	<input type="hidden" name="user_row_id[]" value="'.$auth_id.'">
	<input type="hidden" name="menu_id[]" value="'.$m_id.'">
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
}

								?>	   
									   		
											
								   <div class="form-group" >
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
                                          </div>
                                      </div>
								<?PHP  } ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>
             </aside>
			 
			    
              
            
          </section>
      </section>
      <!--main content end-->
  </section>

    <!-- js placed at the end of the document so the pages load faster -->
    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/jquery.scrollTo.min.js"></script>
    <script src="../js/jquery.nicescroll.js" type="text/javascript"></script>


    <!--common script for all pages-->
    <script src="../js/common-scripts.js"></script> 
	<?PHP  echo $page_bottom_style_ref; ?>
    <script> function call_check_all()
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