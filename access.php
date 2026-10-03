<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['Submit']=='Save')
{

$member_id=$_POST['member_id'];
$access_id=$_POST['access_id'];
$local_access=$_POST['local_access'];
$random_key=$_POST['random_key'];
$random_key_1=$_POST['random_key_1'];
$random_key_2=$_POST['random_key_2'];
$random_key_3=$_POST['random_key_3'];
$random_key_4=$_POST['random_key_4'];


$date_base=$_POST['date_base'];
$day_base=$_POST['day_base'];

if($date_base==1)
{
$to_time=$_POST['to_time'];
$to_date=$_POST['to_date'];
$from_time=$_POST['from_time'];
$from_date=$_POST['from_date'];
if($from_date=='')
$from_date_details='0000-00-00 00:00:00';
else
$from_date_details=date('Y-m-d H:i:s',strtotime($from_date));

if($to_date=='')
$to_date_details='0000-00-00 00:00:00';
else
$to_date_details=date('Y-m-d H:i:s',strtotime($to_date));

$day_details='';
$day_base=0;
$a_from_time='00:00:00';
$a_to_time='00:00:00';
}
else if($day_base==1)
{
$day_temp=$_POST['day'];
$a_from_time=$_POST['a_from_time'];
$a_to_time=$_POST['a_to_time'];

if($a_from_time=='')
$a_from_time='00:00:00';
else
$a_from_time=$a_from_time.':00';

if($a_to_time=='')
$a_to_time='00:00:00';
else
$a_to_time=$a_to_time.':00';

for($i=0;$i<7;$i++)
{
$day_details.=$day_temp[$i].',';
}
if($day_details!='')
$day_details=substr($day_details,0,-1);

$from_date_details='0000-00-00 00:00:00';
$to_date_details='0000-00-00 00:00:00';
$date_base=0;
}



$random_key_update='';
if($random_key_1=='')
$random_key_update.='random_id_1= "'.$random_key_1.'",';
if($random_key_2=='')
$random_key_update.='random_id_2= "'.$random_key_2.'",';
if($random_key_3=='')
$random_key_update.='random_id_3= "'.$random_key_3.'",';
if($random_key_4=='')
$random_key_update.='random_id_4= "'.$random_key_4.'",';



if($access_id=='')
{
$sql_access="INSERT INTO access_tb(user_id, local_access, random_id, date_base, from_date, to_date, day_base, allow_day, allow_from_time, allow_to_time, created_dt, created_ip, created_by) VALUES ('$member_id', '$local_access', '$random_key', '$date_base', '$from_date_details', '$to_date_details', '$day_base', '$day_details', '$a_from_time', '$a_to_time', '$a_user_dt', '$a_user_ip', '$a_username')";
}
else
{
$sql_access='UPDATE  access_tb SET
user_id= "'.$member_id.'",
local_access= "'.$local_access.'",
random_id= "'.$random_key.'",
'.$random_key_update.'
date_base= "'.$date_base.'",
from_date= "'.$from_date_details.'",
to_date= "'.$to_date_details.'",
day_base= "'.$day_base.'",
allow_day= "'.$day_details.'",
allow_from_time= "'.$a_from_time.'",
allow_to_time= "'.$a_to_time.'",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where id ="'.$access_id.'"';
}
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_access);

if($result)
{

$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';

$des='User id->'.$member_id;
$log_object=array($url_ref,'Update','Successful',$des,$a_user_dt,$a_user_ip,$a_user_os,$a_username);

insert_log($log_object);

}
else
{
$des='User id->'.$member_id;
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$des,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post"  enctype="multipart/form-data">
								  <div class="form-group ">
                                          <label for="news_title" class="control-label col-sm-2">Select Member<span class="text-danger" >*</span></label>
										  <div class="col-sm-3">
										  <select class="form-control  input-sm" name="member_id" id="member_id" onChange="this.form.submit()" >
                                              <option value="">--Select--</option>
											   <?PHP 

      $sql_section='SELECT * FROM  web_account_setup WHERE del=1 AND access_type!="Global" ORDER BY member_id ASC';
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {
			$p_id=$row_section['id'];
			$member_id=$row_section['member_id'];
			$member_name=$row_section['member_name'];
			$karmic_name=$row_section['karmic_name'];

			if($p_id==$_POST['member_id'])
			echo '<option value="'.$p_id.'" selected>'.$member_id.' - '.stripslashes($member_name).'</option>';
			else
			echo '<option value="'.$p_id.'">'.$member_id.' - '.stripslashes($member_name).'</option>';

     }

											  ?>
                                            </select>
                                          </div>
                                  </div>

<?PHP 
if($_SERVER['REQUEST_METHOD']=='POST' && $_POST['member_id'])
{
 $a_id=$_POST['member_id'];
 $sql_type='SELECT * FROM `web_account_setup` WHERE id="'.$a_id.'" AND del=1';

$result_type=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_type);
$row_type=mysqli_fetch_array($result_type);
$access_type=$row_type['access_type'];

if($access_type!='Global')
{



$sql_access="SELECT * FROM  access_tb where del=1 and user_id='$a_id'";
$result_access=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_access);
$row_access=mysqli_fetch_array($result_access);

$a_id=$row_access['id'];
$user_id=$row_access['user_id'];
$random_id=$row_access['random_id'];
$random_id_1=$row_access['random_id_1'];
$random_id_2=$row_access['random_id_2'];
$random_id_3=$row_access['random_id_3'];
$random_id_4=$row_access['random_id_4'];
$date_base=$row_access['date_base'];
$from_date_ref=$row_access['from_date'];
$to_date_ref=$row_access['to_date'];
$day_base=$row_access['day_base'];
$allow_day=$row_access['allow_day'];
$local_access=$row_access['local_access'];

$allow_from_time_ref=$row_access['allow_from_time'];
$allow_to_time_ref=$row_access['allow_to_time'];



$from_date='';
$from_time='';
$to_date='';
$to_time='';
$date_base_checked='';
$day_base_checked='';

$day_base_enable='<input name="day[]" type="checkbox" id="day[0]" value="1">
                          Mon<br>
                          <input name="day[]" type="checkbox" id="day[1]" value="2">
                          Tue<br>
                          <input name="day[]" type="checkbox" id="day[2]" value="3">
                          Wed<br>
                          <input name="day[]" type="checkbox" id="day[3]" value="4">
                          Thu<br>
                          <input name="day[]" type="checkbox" id="day[4]" value="5">
                          Fri<br>
                          <input name="day[]" type="checkbox" id="day[5]" value="6">
                          Sat<br>
                        <input name="day[]" type="checkbox" id="day[6]" value="7">
                        Sun';

if($date_base==1)
{
$date_base_checked='checked="checked"';
if($from_date_ref!='0000-00-00 00:00:00' && $to_date_ref!='0000-00-00 00:00:00')
{
$from_date=date('d-m-Y H:i', strtotime($from_date_ref));
$to_date=date('d-m-Y H:i', strtotime($to_date_ref));

}
}
else if($day_base==1)
{

$allow_from_time=date('H:i', strtotime($allow_from_time_ref));
$allow_to_time=date('H:i', strtotime($allow_to_time_ref));

$day_base_checked='checked="checked"';
$day_base_enable='';
$allow_day_ref=explode(',',$allow_day);
$day_array=array('','Mon','Tue','Wed','Thu','Fri','Sat','Sun');

for($j=0;$j<7;$j++)
{
$i=$j+1;
if($allow_day_ref[$j]==$i)
{
$day_base_enable.='<input name="day['.$j.']" type="checkbox" id="day['.$j.']" value="'.$i.'" checked="checked" onClick="call_day()" >
                          '.$day_array[$i].'<br>';
}
else
{
$day_base_enable.='<input name="day['.$j.']" type="checkbox" id="day['.$j.']" value="'.$i.'" onClick="call_day()" >
                          '.$day_array[$i].'<br>';
}

}
}
$random_key_limit="<select name='random_key' id='random_key' class='form-control' onchange='call_loginkey_enable()'>";
for($i=1;$i<=4;$i++)
{
if($random_id==$i)
$random_key_limit.="<option value='$i' selected='selected'>$i</option>";
else
$random_key_limit.="<option value='$i'>$i</option>";
}
$random_key_limit.="</select>";

$local_access_checked='';
if($local_access!=0)
$local_access_checked=' checked ';


$access_method=' <div class="form-group"><h4 style="padding-left:15px">Access Method</h4></div><div class="form-group">
                                          <div class="col-sm-8"> <table  border="0" cellpadding="0" cellspacing="0" class="table">
                      <tr>
                        <td width="33%" colspan="2"><input name="local_access" type="checkbox" id="local_access" value="1" '.$local_access_checked.' >
                     By Login Key</td>
                        <td width="33%" bgcolor="#CCCCCC">
						<input name="day_base" type="checkbox" id="day_base" value="1" '.$day_base_checked.' onclick="call_live_option(\'day_base\',\'date_base\')">
                        By Day</td>
                        <td width="33%"><input name="date_base" type="checkbox" id="date_base" value="1" '.$date_base_checked.' onclick="call_live_option(\'date_base\',\'day_base\')">
                       By Date & Time</td>
                      </tr>
                      <tr>
                        <td width="8%"  colspan="2"> '.$random_key_limit.'<br>

						 <span id="login_key_id_1">
						 <div class="input-group m-bot15">  <span class="input-group-addon">k1</span>  <input name="random_key_1" type="text" class="form-control" value="'.$random_id_1.'"> </div>
							</span>

						<span id="login_key_id_2"><div class="input-group m-bot15">  <span class="input-group-addon">k2</span>  <input name="random_key_2" size="10" type="text" class="form-control" value="'.$random_id_2.'"> </div></span>
						<span id="login_key_id_3"><div class="input-group m-bot15">  <span class="input-group-addon">k3</span>  <input name="random_key_3" size="10"type="text" class="form-control" value="'.$random_id_3.'"> </div></span>
						<span id="login_key_id_4"><div class="input-group m-bot15">  <span class="input-group-addon">k4</span>  <input name="random_key_4" size="10"type="text" class="form-control" value="'.$random_id_4.'"> </div></span>
                          <br>
                        <span class="r_content">(<strong>Note:</strong> Reset login to clear the key text box)                        </span><br>
						 </td>
                        <td bgcolor="#CCCCCC">'.$day_base_enable.'<br><br>

<div class="input-group m-bot15"><span class="input-group-addon">From</span><input class="form-control dtimepickers" name="a_from_time" type="text" id="a_from_time" value="'.$allow_from_time.'" maxlength="5"><span class="input-group-addon">To</span> <input class="form-control dtimepickers" name="a_to_time" type="text" id="a_to_time" value="'.$allow_to_time.'" maxlength="5"></div>
						 </td>
                        <td valign="top"><table width="100%" border="0" cellpadding="0" cellspacing="0"  >

                          <tr>
                            <td>From</td>
                            <td><input name="from_date" type="text"  id="from_date" size="10" class="form-control datetimepicker"  value="'.$from_date.'"> </td>
                          </tr>
                          <tr>
                            <td>To</td>
                            <td>
							<input name="to_date" type="text"  id="to_date" size="10" class="form-control datetimepicker"  value="'.$to_date.'">
							<input type="hidden" name="access_id" value="'.$a_id.'">
                               </td>

                          </tr>
                        </table></td>
                      </tr>
                      <tr>
                        <td colspan="2">&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                      </tr>
                    </table>
					                                          </div>
                                      </div>

					<div class="form-group">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Save" >Save</button>

                                          </div>
                                      </div>
									  ';

}
	echo $access_method;
}
?>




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

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['advance'].$basic_js_details_array['date_time_picker'];  ?>
 <script>

 function call_live_option(live_option_1,live_option_2)
{
if(document.getElementById(live_option_1).checked==false && document.getElementById(live_option_2).checked==false)
{
document.getElementById(live_option_2).checked=false;
document.getElementById(live_option_1).checked=false;
}
else if(document.getElementById(live_option_1).checked==true)
{
document.getElementById(live_option_2).checked=false;
document.getElementById(live_option_1).checked=true;
}
else
{
document.getElementById(live_option_2).checked=true;
document.getElementById(live_option_1).checked=false;
}

if(document.getElementById('day_base').checked==false)
{
if(document.getElementById('from_time').value=='')
document.getElementById('from_time').value='00:00';
if(document.getElementById('to_time').value=='')
document.getElementById('to_time').value='23:59';
for (var i = 0; i < 7; i++)
{
document.getElementById('day['+i+']').checked=false;
}
}
else
{
if(document.getElementById('a_from_time').value=='')
document.getElementById('a_from_time').value='00:00';
if(document.getElementById('a_to_time').value=='')
document.getElementById('a_to_time').value='23:59';
for (var i = 0; i < 7; i++)
{
document.getElementById('day['+i+']').checked=true;
}
}


}

function call_day()
{
var x=0;
for (var i = 0; i < 7; i++)
{
if(document.getElementById('day['+i+']').checked==true)
x=1;
}
if(x==1)
{
document.getElementById('day_base').checked=true;
document.getElementById('date_base').checked=false;
}
else
{
document.getElementById('date_base').checked=true;
document.getElementById('day_base').checked=false;
}

}


function call_loginkey_enable()
{
	var access_limit=document.getElementById('random_key').value;
	var span_id_list=new Array('','login_key_id_1','login_key_id_2','login_key_id_3','login_key_id_4');

	for(var i=1;i<=4;i++)
	{
		if(i>access_limit)
		{
			document.getElementById(span_id_list[i]).style.visibility='hidden';
		}
		else
		{
			document.getElementById(span_id_list[i]).style.visibility='visible';
		}

	}
}

$(document).ready(function() {

call_loginkey_enable();

  $('.datetimepicker').datetimepicker({
	format: "DD-MM-YYYY HH:mm"
    });

	  $('.dtimepickers').datetimepicker({
  	format: "HH:mm"
      });
});
</script>

  </body>
</html>
