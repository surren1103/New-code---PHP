<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $st_id=$_POST['staff_category'];
  $sql_query='UPDATE access_machine SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where staff_cat = "'.$st_id.'" AND  acc_group = "'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Delete', 'Successful', $st_id.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete', 'Unsuccessful', $st_id.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {

    $g_id=$_POST['g_id'];
    $group_id=$_POST['group_id'];
    $from_time=$_POST['from_time'];
    $to_time=$_POST['to_time'];
    $st_id=$_POST['staff_category'];
    $attendance=$_POST['attendance'];


    if($st_id){

    for($i=0;$i<sizeof($group_id);$i++)
    {
      $acc_group=addslashes($group_id[$i]);

      $from_time_ref=addslashes($from_time[$i]);
      $to_time_ref=addslashes($to_time[$i]);
      $att_days_id="att_days_".$i;
      $att_days_list=$_POST[$att_days_id];
      $g_id_list=explode(',',addslashes($g_id[$i]));

      if($acc_group=='')
      {
        $sql_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT acc_group  FROM access_machine  WHERE del=1 ORDER BY acc_group+0 DESC, acc_group DESC"));
        $acc_group=$sql_row[0]+1;
      }
      else {
            $sql = 'UPDATE access_machine SET
            del= "0",
            updated_dt= "'.$a_user_dt.'",
            updated_ip= "'.$a_user_ip.'",
            updated_by= "'.$a_username.'"
            where staff_cat = "'.$st_id.'" AND acc_group = "'.$acc_group.'" AND del=1';
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
      }
      for($a=0;$a<sizeof($att_days_list);$a++)
      {
        $att_days=addslashes($att_days_list[$a]);
        if($g_id_list[$a]=='')
        {
          $sql="INSERT INTO access_machine( staff_cat, acc_group, days, from_time, to_time, created_dt, created_ip, created_by) VALUES ('$st_id','$acc_group', '$att_days', '$from_time_ref','$to_time_ref', '$a_user_dt', '$a_user_ip', '$a_username')";
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
        }
        else if(is_numeric($g_id_list[$a]))
        {
          $sql = 'UPDATE access_machine SET
        	staff_cat= "'.$st_id.'",
        	acc_group= "'.$acc_group.'",
        	days= "'.$att_days.'",
        	from_time= "'.$from_time_ref.'",
        	to_time= "'.$to_time_ref.'",
        	del="1",
        	updated_dt= "'.$a_user_dt.'",
        	updated_ip= "'.$a_user_ip.'",
        	updated_by= "'.$a_username.'"
        	where id = "'.$g_id_list[$a].'"';
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
        }
      }
    }
  }


  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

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
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog">
            <div class="modal-content">
            <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
            <h4 class="modal-title">Confirm</h4>
            </div>
            <div class="modal-body">

            Are you sure to delete...

            </div>
            <div class="modal-footer">
            <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
            <input type="hidden" id="confirm" name="confirm" value=""/>
            <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
            </div>
            </div>
            </div>
            </div>

            <div class="form-group ">
            <label for="search_category" class="control-label col-sm-2">Category<span class="text-danger" >*</span></label>
            <div class="col-sm-3">
              <select name="staff_category" id="staff_category" class="form-control" onchange="this.form.submit()">
              <option value="">--Select--</option> <?PHP
              $staff_category_ref=$_REQUEST['staff_category'];
              $sql_c_academic="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1  AND B.category='Category' ORDER BY A.job_category ASC ";
              $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
              while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
              {
                $ct_id=$row_c_academic[0];
                $category_name=$row_c_academic[1];
                if(($ct_id==$staff_category_ref))
                echo '<option value="'.$ct_id.'"  selected>'.$category_name.'</option>';
                else
                echo '<option value="'.$ct_id.'"  >'.$category_name.'</option>';
              }
              ?>
               </select>

            </div>
            </div>

<?PHP if($staff_category_ref){ ?>

    <div class="form-group ">
    <div class="col-sm-10">
<?PHP

     $subject_details='
     <table cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
 <tr>
 <td width="10%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">S.No.</td>
 <td width="20%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD"> Days</td>
 <td colspan="2" height="15" valign="middle" align="center" bgcolor="#DDDDDD">AccessTimings (24 hrs format)</td>
 <td width="10%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD"> </td>
 </tr>
 <tr>
 <td width="15%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">From</td>
 <td width="15%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">To</td>
 </tr>
  ';
  $days = array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday');
  $sql_group="SELECT acc_group, from_time, to_time, GROUP_CONCAT(days SEPARATOR ','), GROUP_CONCAT(id SEPARATOR ',') FROM access_machine  WHERE del=1 AND staff_cat='$staff_category_ref' GROUP BY acc_group ORDER BY acc_group ASC";
  $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
  if(mysqli_num_rows($result_group)>0)
  {
  $ecounter=0;
  while(($row_group=mysqli_fetch_array($result_group))!=false)
  {
  $g_group=$row_group[0];
  $g_from_time=$row_group[1];
  $g_to_time=$row_group[2];
  $g_days=$row_group[3];
  $g_id=$row_group[4];


  $g_from_time=substr($g_from_time,0,-3);
  $g_to_time=substr($g_to_time,0,-3);

  $g_days_array=explode(',',$g_days);
  $g_id_array=explode(',',$g_id);

   $temp_day_str='';
  foreach($days as  $d_label)
  {
  if(in_array($d_label,$g_days_array)==true)
  $temp_day_str.='<option value="'.$d_label.'"  selected>'.ucwords($d_label).'</option>';
  else
  $temp_day_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
  }


  $subject_details.='<tr>
      <td height="30" valign="middle" nowrap="nowrap">'.($ecounter+1).'</td>
       <td valign="middle" nowrap="nowrap">
       <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
       <input name="group_id[]" id="group_id[]" type="hidden" value="'.$g_group.'" />
      <select name="att_days_'.$ecounter.'[]" id="att_days_'.$ecounter.'" multiple class="multiple_check form-control" >'.$temp_day_str.'</select></td>
       <td valign="middle" nowrap="nowrap"><input name="from_time[]" id="from_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.$g_from_time.'" /></td>
       <td valign="middle" nowrap="nowrap"><input name="to_time[]" id="to_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.$g_to_time.'" /></td>
      <td>	<a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$g_group.'\'"><i class="icon-trash " ></i></a></td>
        </tr>';
  $ecounter++;
  }
  }
  else
  {
    $temp_day_str='';
   foreach($days as  $d_label)
   {
   $temp_day_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
   }

  $subject_details.='<tr>
      <td height="30" valign="middle" nowrap="nowrap">1</td>
      <td valign="middle" nowrap="nowrap">
      <input name="g_id[]" id="g_id[]" type="hidden" />
      <input name="group_id[]" id="group_id[]" type="hidden"  /><select name="att_days_0[]" id="att_days_0" multiple class="multiple_check form-control" > '.$temp_day_str.'</select></td>
      <td valign="middle" nowrap="nowrap"><input name="from_time[]" id="from_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td>
      <td valign="middle" nowrap="nowrap"><input name="to_time[]" id="to_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td>
      <td></td>
      </tr>';
  }
  $subject_details.='
  </table>';


    echo $subject_details;

?>

                                          </div>
                                                             <div class="col-sm-10 text-right">
                                    <input name="button3" type="button" class="btn btn-sm btn-info" onclick="subject_addRow()" value="+" />  </div>
                                    </div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
<?PHP } ?>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
<script>


<?PHP if($subject_details) echo '$(document).ready(function() {
$(".multiple_check").change(function(){}).multipleSelect({ });  });'; ?>

//////////////////////////Row Add//////////////////////////
function subject_addRow()
     {
     	var tbl = document.getElementById('ex_mySampleTable');
     	var lastRow = tbl.rows.length;
     	var iteration = lastRow-1;
     	var row = tbl.insertRow(lastRow);
     	row.style.verticalAlign ='top';
     	row.style.height ='30px';

     	var i=iteration-1;
     	var cellTwo = row.insertCell(0);
     	cellTwo.innerHTML = iteration;

     	var cellTwo = row.insertCell(1);
     	cellTwo.innerHTML='<input name="g_id[]" id="g_id[]" type="hidden" /><input name="group_id[]" id="group_id[]" type="hidden" /><select name="att_days_'+i+'[]" id="att_days_'+i+'" multiple class="form-control" ><option value="sunday">Sunday</option><option value="monday">Monday</option><option value="tuesday">Tuesday</option><option value="wednesday">Wednesday</option><option value="thursday">Thursday</option><option value="friday">Friday</option><option value="saturday">Saturday</option></select>';

     	var cellTwo = row.insertCell(2);
     	cellTwo.innerHTML='<input name="from_time[]" id="from_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

     	var cellTwo = row.insertCell(3);
     	cellTwo.innerHTML='<input name="to_time[]" id="to_time_'+i+'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" />';

     	var cellTwo = row.insertCell(4);


        $('#att_days_'+i).multipleSelect({ });


}

</script>
  </body>
</html>
