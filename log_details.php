<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


$file = file_get_contents('assets/json/uploadconfig.json', true);
$output_config=(array) json_decode($file, true);
$attachment_config=array();
$attachment_config=$output_config['books_attachment'];
//$attachment_config_label = join($attachment_config,", ");
$attachment_config_label = join(", ", $attachment_config ?? []);

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range']; ?>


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


                  <div class="col-lg-12">
				  <section class="panel">

                          <div class="panel-body">
						  <form method="post" enctype="multipart/form-data"  >
  <table width="100%" height="427" border="0" cellpadding="0" cellspacing="0" class="table">
  <tr  class="odd gradeX">
    <td width="21%" rowspan="2" valign="top" bgcolor="#F4F4F4"><table  class="table table-hover" width="148" border="0" cellspacing="0" cellpadding="4">
  <!--    <tr style="display:none;" >-->
  <!--      <td width="148">Page</td>-->
  <!--      </tr>-->
  <!--    <tr style="display:none;" >-->
  <!--      <td><select name="page_name" class="form-control  input-sm" id="page_name">-->
  <!--        <option value="">--Select--</option>-->
   <?PHP
// 	   $query_page= "SELECT DISTINCT(log_page) FROM  log_tb WHERE  del=1 ORDER BY log_timestamp DESC";
	 
// 	    $result_page = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_page);
// 		 while(($row_page = mysqli_fetch_array($result_page)) != false)
// 		{
// 		   $select_l_name=$row_page['log_page'];
// 		   $select_l_name=stripslashes($select_l_name);
// 		  if($select_u_name==$_POST['page_name'])
// 		   echo '<option value="'.$select_l_name.'" selected>'.$select_l_name.'</option>';
// 		  else
// 		   echo '<option value="'.$select_l_name.'">'.$select_l_name.'</option>';



	//	}
	//	?>
  <!--        </select>        </td>-->
  <!--      </tr>-->
<tr >
        <td ><h4>Search By</h4></td>
        </tr>
      <tr >
        <td >User</td>
        </tr>
      <tr >
        <td><select name="user_name" class="form-control  input-sm" id="user_name" style="width:150px;">
          <option value="">--Select--</option>
          <?PHP
	   $query_page= "SELECT DISTINCT(member_id),member_name FROM  web_account_setup WHERE  del=1 AND member_id!='igrapix' ORDER BY member_id ASC";
	   //echo $query_page;
	   //exit;
	    $result_page = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_page);
		 while(($row_page = mysqli_fetch_array($result_page)) != false)
		{
		   $select_u_name=$row_page['member_id'];
		   $admin_name=$row_page['member_name'];
		   $select_u_name=stripslashes($select_u_name);
		   $admin_name=stripslashes($admin_name);
		   if(trim($select_u_name))
		   {
		 if($select_u_name==$_POST['user_name'])
		   echo '<option value="'.$select_u_name.'" selected>'.$select_u_name.' ('.$admin_name.')</option>';
		 else
		   echo '<option value="'.$select_u_name.'">'.$select_u_name.' ('.$admin_name.')</option>';
		   }



		}
		?>
          </select>        </td>
        </tr>
      <tr >
        <td>Date</td>
        </tr>
      <tr >
        <td><input name="from_date" type="text" class="form-control  input-sm daterange_picker" id="from_date" size="10" value="<?PHP if($_POST['from_date']) echo $_POST['from_date']; else echo date('d-m-Y').' to '.date('d-m-Y'); ?>" autocomplete="off" /> </td>
        </tr>
      <tr >
        <td>OS</td>
        </tr>
      <tr >
        <td><input name="os_name" type="text" class="form-control  input-sm" id="os_name" value="<?PHP echo $_POST['os_name']; ?>" /></td>
        </tr>
      <tr  class="odd gradeX">
        <td>IP</td>
        </tr>
      <tr >
        <td><input name="ip_address" type="text" class="form-control  input-sm" id="ip_address" value="<?PHP echo $_POST['ip_address']; ?>" /></td>
        </tr>
      <tr>
        <td>Operation</td>
        </tr>
      <tr>
        <td><input name="operation" type="text" class="form-control  input-sm" id="operation" value="<?PHP echo $_POST['operation']; ?>" /></td>
        </tr>
      <tr>
        <td>&nbsp;</td>
        </tr>
      <tr>
        <td align="right"><input name="Submit" type="submit" class="btn btn-info fbutton_add"  value="Search" /></td>
        </tr>
    </table></td>
    <td height="30" align="right" valign="top" style="padding-right:100px;"><span class="td_bg2">
    <input name="Submit2" type="button" class="btn btn-info fbutton_add"  id="Submit" onClick="print_log_details()" value="Print" />
    </span></td>
  </tr>
  <tr>
    <td width="79%" valign="top"><span id="result_span_details">
	<?PHP
if($_SERVER['REQUEST_METHOD']=='POST' && $_POST['Submit']=='Search')
{
$page_name=$_POST['page_name'];
$user_name=$_POST['user_name'];
$from_date=$_POST['from_date'];
$os_name=$_POST['os_name'];
$ip_address=$_POST['ip_address'];
$operation=$_POST['operation'];

$date_temp=explode(' to ',$from_date);
$from_date=$date_temp[0];
$to_date=$date_temp[1];

$search_label_details='<tr>';



$user_name_details='';
if($user_name!='')
{
$user_name_details="AND log_username='".$user_name."'";
$search_label_details='
    <td  height="30" nowrap><strong>User: </strong></td>
    <td   nowrap>'.$user_name.'</td>';
}
else
$search_label_details='
    <td  height="30" nowrap><strong>User: </strong></td>
    <td   nowrap>All Users</td>
  ';

$os_name_details='';
if($os_name!='')
{
$os_name_details="AND log_os LIKE '%".$os_name."%'";
$search_label_details.='
    <td  height="30" nowrap><strong>OS: </strong></td>
    <td  nowrap>'.$os_name.'</td>
  ';
}
$ip_address_details='';
if($ip_address!='')
{
$ip_address_details="AND log_ipaddress LIKE '".$ip_address."'";
$search_label_details.='
    <td height="30" nowrap><strong>IP Address: </strong></td>
    <td nowrap>'.$ip_address.'</td>
';
}
$operation_details='';
if($operation!='')
{
$operation_details="AND log_operation LIKE '".$operation."'";
$search_label_details.='
    <td height="30" nowrap><strong>Operation: </strong></td>
    <td  nowrap>'.$operation.'</td>
 ';
$operation_details_ref=$operation;
}

$date_details='';
if($from_date!='' && $to_date!='')
{
$search_label_details.='
    <td height="30" nowrap><strong>Date: </strong></td>
    <td nowrap>'.$from_date.' to '.$to_date.'</td>
  ';
$from_date=date('Y-m-d',strtotime($from_date));
$to_date=date('Y-m-d',strtotime($to_date));

$date_details="AND DATE(log_timestamp) >='".$from_date."' AND DATE(log_timestamp) <='".$to_date."'";
$to_date_details="AND DATE(log_timestamp) <='".$to_date."'";
}
else if($from_date!='' && $to_date=='')
{
$search_label_details.='
    <td height="30" nowrap><strong>Date: </strong></td>
    <td nowrap>'.$from_date.' till now</td>
  ';

$from_date=date('Y-m-d',strtotime($from_date));

$date_details="AND DATE(log_timestamp) >='".$from_date."'";
}
else if($to_date!='' && $from_date=='')
{
$search_label_details.='
    <td height="30" nowrap><strong>Date: </strong></td>
    <td nowrap> Up to'.$to_date.'</td>
';

$from_date=date('Y-m-d',strtotime($from_date));
$to_date=date('Y-m-d',strtotime($to_date));
$date_details="AND DATE(log_timestamp) <='".$to_date."'";
$to_date_details="AND DATE(log_timestamp) <='".$to_date."'";
}

$overall_result='

<table width="200" border="0" cellspacing="0" cellpadding="4" class="table" >
'.$search_label_details.'</tr>
</table><table width="750" border="0" cellspacing="0" cellpadding="4"  class="table">
  <tr>
    <td bgcolor="#EEEEEE" align="center">Date</td>
    <td bgcolor="#EEEEEE" align="center">User</td>
    <td bgcolor="#EEEEEE" align="center">LIT</td>
    <td bgcolor="#EEEEEE" align="center">S</td>
    <td bgcolor="#EEEEEE" align="center">LOT</td>
    <td bgcolor="#EEEEEE" align="center">Process</td>
    <td bgcolor="#EEEEEE" align="center">Time</td>
    <td bgcolor="#EEEEEE" align="center">Operation</td>
    <td bgcolor="#EEEEEE" align="center">IP</td>
    <td bgcolor="#EEEEEE"  align="center">Device</td>
  </tr>';


$sql_select="SELECT * FROM  log_tb WHERE del=1 AND log_page='index' AND log_operation='login'  $user_name_details $os_name_details $ip_address_details $date_details  AND log_username!='igrapix' ORDER BY log_timestamp ASC";

$counter=0;
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
while(($row_select=mysqli_fetch_array($result_select))!=false)
{
$log_id_ref=$row_select['id'];
$log_timestamp_ref=$row_select['log_timestamp'];
$log_username_ref=$row_select['log_username'];
$log_page_ref=$row_select['log_page'];
$log_operation_ref =$row_select['log_operation'];
$log_status_ref=$row_select['log_status'];
$log_description_ref=$row_select['log_description'];
$log_ipaddress_ref=$row_select['log_ipaddress'];
$log_os_ref=$row_select['log_os'];
$log_session_ref=$row_select['log_session'];
$Lidate='';
$Liuser='';
$Litime='';
$Listatus='';
$Lotime='';
$process='';
$process_time='';
$process_op='';
$process_ip='';
$process_device='';
if($log_status_ref!='Successful')
{
	if($operation_details_ref=='' || trim(strtolower($operation_details_ref))==trim(strtolower($log_operation_ref)))
	{
$Lidate=date('d-m-Y',strtotime($log_timestamp_ref));
$Litime=date('H:i:s',strtotime($log_timestamp_ref));
if($log_status_ref=='Successful')
$Listatus='S';
else
$Listatus='F';
$Liuser=$log_username_ref;
$process_ip=$log_ipaddress_ref;
$process_device=GetBetween($log_os,'(',')');
if($counter%2==0)
$bg_color=' bgcolor="#f4f4f4" ';
else
$bg_color=' bgcolor="#ffffff" ';






$sql_user='SELECT * FROM web_account_setup WHERE del=1 AND member_id="'.$Liuser.'"ORDER BY id ASC';
$result_user=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_user);
$row_user=mysqli_fetch_array($result_user);
$a_user=$row_user['member_name'];
if($a_user)$a_user=' ('.$a_user.')';



	$overall_result.='<tr '.$bg_color.'>
    <td valign="top">'.$Lidate.'</td>
    <td valign="top" nowrap>'.$Liuser.$a_user.'</td>
    <td valign="top">'.$Litime.'</td>
    <td valign="top">'.$Listatus.'</td>
    <td valign="top">&nbsp;</td>
    <td valign="top" nowrap>'.$log_description_ref.'</td>
    <td valign="top">&nbsp;</td>
    <td valign="top">&nbsp;</td>
    <td valign="top">'.$process_ip.'</td>
    <td valign="top">'.$process_device.'</td>
  </tr>';
  $counter++;
	}
}
else
{
$sql_select_2="SELECT * FROM  log_tb WHERE del=1 AND id>='".$log_id_ref."' AND log_username='".$log_username_ref."' AND log_timestamp>='".$log_timestamp_ref."' AND log_session='".$log_session_ref."' AND log_os='".$log_os_ref."'  $to_date_details ORDER BY log_timestamp ASC";
$result_select_2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_2);
if(mysqli_num_rows($result_select_2)>0)
{
$l_counter=0;
$o_counter=0;
while(($row_select_2=mysqli_fetch_array($result_select_2))!=false)
{
$log_page=$row_select_2['log_page'];
$log_operation =$row_select_2['log_operation'];
$log_status=$row_select_2['log_status'];
$log_description=$row_select_2['log_description'];
$log_timestamp=$row_select_2['log_timestamp'];
$log_ipaddress=$row_select_2['log_ipaddress'];
$log_os=$row_select_2['log_os'];
$log_username=$row_select_2['log_username'];




if($log_page=='index' && $log_operation='login' &&  $log_status=='Successful' && $l_counter!=0)
break;




if($l_counter==0)
{
$Lidate=date('d-m-Y',strtotime($log_timestamp));
$Litime=date('H:i:s',strtotime($log_timestamp));
if($log_status=='Successful')
$Listatus='S';
else
$Listatus='F';
$Liuser=$log_username;
$process_ip=$log_ipaddress;
$process_device=GetBetween($log_os,'(',')');


}

if($log_page=='logout')
{
$Lotime=date('H:i:s',strtotime($log_timestamp));
}
else
{


if($log_page=='index' &&  $log_status=='Successful')

{
$process.=$log_page.'-'.$log_status.'<br>';
$process_time.=date('H:i:s',strtotime($log_timestamp)).'<br>';
$log_operation=str_replace(' ','',$log_operation);
$process_op.=$log_operation.'<br>';

}
else if($log_page!='index')
{
	if($operation_details_ref=='' || trim(strtolower($operation_details_ref))==trim(strtolower($log_operation)))
	{
$process.=call_page_title($log_page).'<br>';
$process_time.=date('H:i:s',strtotime($log_timestamp)).'<br>';
$log_operation=str_replace(' ','',$log_operation);
$process_op.=$log_operation.'<br>';
$o_counter++;
	}
}

}
$l_counter++;
}
if($operation_details_ref=='' || $o_counter>0)
{
if($counter%2==0)
$bg_color=' bgcolor="#f4f4f4" ';
else
$bg_color=' bgcolor="#ffffff" ';


$sql_user='SELECT * FROM web_account_setup WHERE del=1 AND member_id="'.$Liuser.'"ORDER BY id ASC';
$result_user=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_user);
$row_user=mysqli_fetch_array($result_user);
$a_user=$row_user['member_name'];
if($a_user)$a_user=' ('.$a_user.')';

  $overall_result.='<tr '.$bg_color.'>
    <td valign="top">'.$Lidate.'</td>
    <td valign="top" nowrap>'.$Liuser.$a_user.'</td>
    <td valign="top">'.$Litime.'</td>
    <td valign="top">'.$Listatus.'</td>
    <td valign="top">'.$Lotime.'</td>
    <td valign="top" nowrap>'.$process.'</td>
    <td valign="top">'.$process_time.'</td>
    <td valign="top">'.$process_op.'</td>
    <td valign="top">'.$process_ip.'</td>
    <td valign="top">'.$process_device.'</td>
  </tr>';


  $counter++;
}
  }

  }
}



$overall_result.='</table>';

echo $overall_result;

}



function GetBetween($content,$start,$end){
   // $r = explode($start, $content);
   $r = explode((string)$start, (string)$content);
    if (isset($r[1])){
        $r = explode($end, $r[1]);

        return $r[0];
    }
	else
    return $content;
}


function call_page_title($log_page)
{

$sql="SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link='$log_page'  AND del=1";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$rows=mysqli_fetch_array($result);
$main_menu_name=$rows['main_menu_name'];
$sub_menu_name=$rows['sub_menu_name'];
//if(trim($main_menu_name) || trim($sub_menu_name))
if (trim($main_menu_name ?? '') || trim($sub_menu_name ?? ''))
$results=stripslashes($main_menu_name). ' - '.stripslashes($sub_menu_name);
else
$results=str_replace('.php','',$log_page);

return $results;
}

	?>
    </span></td>
  </tr>
</table>
</form>
						   </div>
                      </section></div>

				  </aside>

              </div>



          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['advance']; ?>
<script>
$('#from_date').daterangepicker(/*{
 format: 'MM-dd-yyyy',
  startDate: '<?PHP echo date('m-d-Y') ?>',
 endDate: '<?PHP echo date('m-d-Y') ?>',
 maxDate: '<?PHP echo date('m-d-Y') ?>'
 }*/);
function call_log_details()
{
var page_name=$('#page_name').val();
var user_name=$('#user_name').val();
var from_date=$('#from_date').val();
var to_date=$('#to_date').val();
var os_name=$('#os_name').val();
var ip_address=$('#ip_address').val();
var operation=$('#operation').val();
var url = "log_details_more.php?page_name="+escape(page_name)+"&user_name="+escape(user_name)+"&from_date="+from_date+"&to_date="+to_date+"&os_name="+escape(os_name)+"&ip_address="+escape(ip_address)+"&operation="+escape(operation)+"&flag=1";

$.ajax({
		type:"GET",
		url:url,
		cache:false,
		async: false,
		success:function(rsponse)
		{
			$('#result_span_details').html(rsponse);
		}
	});

}

function print_log_details()
{
var content=document.getElementById('result_span_details').innerHTML;
var pwin=window.open('','print_content',"scrollbars=yes");
      pwin.document.open();
      pwin.document.write('<html><link href="css/bootstrap.min.css" rel="stylesheet"><body onload="window.print()">'+content+'</body></html>');
 pwin.document.close();

setTimeout(function(){},10000);

 }

 </script>

  </body>
</html>
