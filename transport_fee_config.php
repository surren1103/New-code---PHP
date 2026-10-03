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
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update')
  {
   
/////////////////////Transport Fee//////////////
$t_id=$_POST['t_id'];
$t_stop_name=$_POST['t_stop_name'];
$t_amount=$_POST['t_amount'];
$t_route_name=$_POST['t_route_name'];

for($i=0;$i<sizeof($t_stop_name);$i++)
{
$t_stop_name[$i]=addslashes($t_stop_name[$i]);
$t_amount[$i]=addslashes($t_amount[$i]);
$t_route_name[$i]=addslashes($t_route_name[$i]);
 	
if($t_id[$i]=='')
{
$sql_query="INSERT INTO transport_fee_tb(stop_id,route, fee_amount,created_dt, created_ip, created_by) VALUES ( '$t_stop_name[$i]','$t_route_name[$i]', '$t_amount[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
$url_update_add="Add";
}
else
{
$sql_query='UPDATE transport_fee_tb SET

stop_id= "'.$t_stop_name[$i].'", 
fee_amount= "'.$t_amount[$i].'", 

del= "1",   
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'", 
updated_dt = "'.$a_user_dt.'" 
where id ="'.$t_id[$i].'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
$url_update_add="Update";
} 
}

    if($result)
    {
      ////////////Update Log///////////////
      $log_object=array($url_ref,$url_update_add,'Successful',$a_year,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
</style>
  </head>
  <body>
  <section id="container" >
      <!--header start-->
      <?PHP    require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP    require('sidebar.php'); ?>
      <!--sidebar end-->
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


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
        <div class="col-sm-12 student_container ">
<div class="row ">
 <div class="col-sm-12">
  <div class="form">       
       <?PHP
$last_sreport='';
$url_1=explode('?',$url_ref);
$url_2=explode('/',$url_1[0]);
$url_3=$url_2[sizeof($url_2)-1];
$sql_last_add="SELECT log_timestamp, log_username FROM log_tb WHERE del=1 AND log_page='".$url_3."' AND log_operation='Add'  ORDER BY log_timestamp DESC LIMIT 0,1";
$result_last_add=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_add);
if(mysqli_num_rows($result_last_add)>0)
{
 $row_last_add=mysqli_fetch_array($result_last_add);
 $last_add_date=date("d-m-Y H:i",strtotime($row_last_add[0]));
 $last_add_by=$row_last_add[1];
 $last_sreport.= ' Last Added by <span style="color:#e44">'.ucfirst(strtolower($last_add_by)).'</span> on <span style="color:#e44">'.$last_add_date.'</span>';
}
$sql_last_search="SELECT log_timestamp, log_username FROM log_tb WHERE del=1 AND log_page='".$url_3."' AND log_operation='Update'  ORDER BY log_timestamp DESC LIMIT 0,1";

$result_last_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_search);
if(mysqli_num_rows($result_last_search)>0)
{
 $row_last_search=mysqli_fetch_array($result_last_search);
 $last_search_date=date("d-m-Y H:i",strtotime($row_last_search[0]));
 $last_search_by=$row_last_search[1];
 $last_sreport.= ' Last Updated by <span style="color:#e44">'.ucfirst(strtolower($last_search_by)).'</span> on <span style="color:#e44">'.$last_search_date.'</span>';
}

$stops_names_arr=array();
$stops_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id,stopping_name FROM transport_stopping_tb WHERE del=1");
if(mysqli_num_rows($stops_sel)>0)
{
    while(($stops_res=mysqli_fetch_array($stops_sel))!=false)
    {
        $stop_id=$stops_res[0];
        $stop_name=$stops_res[1];
        $stops_names_arr[$stop_id]=$stop_name;
    }
}


?>
 <div class="form-group " style=" text-align:right;padding-right:20px;">
    <?PHP echo $last_sreport ?>
     </div> 
       </div></div>                
           </div></div>  
       <section class="panel">
       <div class="panel-body">
       <div class="form"> 
        

          <div class="form-group "> 
              <div class="col-sm-10">
                <?PHP

$route_details_arr=array();
$transport_stoping_details='';
$sql_transport='SELECT * FROM   transport_tb WHERE   del=1 ORDER BY id ASC';
  $result_transport=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_transport);
  while(($row_transport=mysqli_fetch_array($result_transport)))
  {
  $t_stoping_details=$row_transport['stoping_details'];
  $t_route=$row_transport['transport_route'];
  $t_stoping_details1=explode(',',$t_stoping_details);
  foreach($t_stoping_details1 as $stopid)
  {
    $route_details_arr[$stopid] =$t_route;
  }
  $transport_stoping_details.=$t_stoping_details.',';
  }
  
  $transport_stoping_details=substr($transport_stoping_details,0,-1);
  $transport_stoping_list=explode(',',$transport_stoping_details);
  $transport_stoping_list = array_unique($transport_stoping_list);


  $transport_fee_details='<table width="500" border="0" cellspacing="0" cellpadding="2" id="t_mySampleTable" class="data_table">
  <tr bgcolor="#cccccc">
  <td width="10%" height="30" nowrap="nowrap">S.No. </td>
  <td width="30%" nowrap="nowrap">Route</td>
    <td width="40%" height="30" nowrap="nowrap">Stopping Name </td>
    <td width="20%" nowrap="nowrap">Amount</td>
  </tr>';
 
    if(sizeof($transport_stoping_list)>0)
    sort($transport_stoping_list);
    $total_pages = sizeof($transport_stoping_list); 
    $targetpage = "transport_fee_config.php";  
    $limit = 60; 						 
    $page = $_GET['page'];
    $pagenation=call_pagenation($total_pages,$first_link_ref,$page,$news_link_details,$limit);
    $start=$pagenation[1];
for($i=$start;$i<($limit+$start);$i++)
{
//$transport_stoping_list[$i]=trim($transport_stoping_list[$i]);
$transport_stoping_list[$i]=trim($transport_stoping_list[$i] ?? '');
if($transport_stoping_list[$i]!='' && $stops_names_arr[$transport_stoping_list[$i]]!='')
{
$sql_section='SELECT * FROM  transport_fee_tb WHERE  stop_id="'.$transport_stoping_list[$i].'"  AND del=1';
   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
   
	   if(mysqli_num_rows($result_section)!=0)
	   {
	 	 	$row_section=mysqli_fetch_array($result_section);
		    $t_id=$row_section['id'];
			$t_stop_id=$row_section['stop_id'];
			$t_fee_amount=$row_section['fee_amount'];
			$t_route=$row_section['route'];
		
		if($route_details_arr[$transport_stoping_list[$i]]!=$t_route)
		{
		    $t_route=$route_details_arr[$transport_stoping_list[$i]];
		}
			
			
			$t_fee_amount=stripslashes($t_fee_amount);
			
			if($i%2==0)
			$bg_color=" bgcolor='#F4F4F4' ";
			else
			$bg_color=" bgcolor='#FFFFFF' ";
		 
		$transport_fee_details.='<tr '.$bg_color.'>
		<td >'.($i+1).'</td>
		<td><input name="t_route_name[]" type="hidden"  id="t_route_name[]" size="20" maxlength="155" value="'.$t_route.'" />'.$t_route.'</td>
		 <td ><input name="t_stop_name[]" type="hidden"  id="t_stop_name[]" size="20" maxlength="155" value="'.$t_stop_id.'" />'.$stops_names_arr[$t_stop_id].'</td>
          <td ><input name="t_amount[]" type="text" class="form-control" id="t_amount[]" size="10" maxlength="10" value="'.$t_fee_amount.'" style="text-align:right;"   onKeyUp="validatephone(this)"/>
         
		  <input name="t_id[]" type="hidden" class="input" id="t_id[]"  value="'.$t_id.'" />
		  </td>
		 </tr>'; 
	   }
	   else
	   {
	        if($i%2==0)
			$bg_color=" bgcolor='#F4F4F4' ";
			else
			$bg_color=" bgcolor='#FFFFFF' ";
			
	   $transport_fee_details.='<tr '.$bg_color.'>
			<td >'.($i+1).'</td>
		 <td><input name="t_route_name[]" type="hidden"  id="t_route_name[]" size="20" maxlength="155" value="'.$route_details_arr[$transport_stoping_list[$i]].'" />'.$route_details_arr[$transport_stoping_list[$i]].'</td>
		 <td ><input name="t_stop_name[]" type="hidden"  id="t_stop_name[]" size="20" maxlength="155" value="'.$transport_stoping_list[$i].'" />'.$stops_names_arr[$transport_stoping_list[$i]].'</td>
          <td><input name="t_amount[]" type="text" class="form-control" id="t_amount[]" size="10" maxlength="10"   style="text-align:right;"   onKeyUp="validatephone(this)" />
		    <input name="t_id[]" type="hidden" class="input" id="t_id[]"  value="" /></td>
          </tr>'; 
	   }
	}   
	   }
       $transport_fee_details.='</table>';
       


echo $transport_fee_details.$pagenation[0];
                ?>
              </div>
          </div>
      
         
 
          <div class="form-group"  id="f_status">
              <div class="col-sm-offset-2 col-sm-10">
                  <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                  <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111);?>" />
              </div>
          </div>
    

<?PHP    echo $report ?>
        </div>
       </div>
       </section>







                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
 <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['drop_down']; ?>
  </body>
</html>
