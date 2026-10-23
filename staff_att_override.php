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
  // Leave & Permission Lock: the dates / employees posted AND the stored rows being replaced or deleted decide; a locked payroll period (or a lock / period that cannot be verified) refuses the change
  require_once(dirname(__FILE__) . '/leave_lock_lib.php');
  $plock=cis_plock_guard_override($GLOBALS["__CIS_MYSQLI"]);
  $plock_blocked=!$plock['ok'];
  if($plock_blocked)
  {
       $report=cis_plock_alert($plock['message']);
       cis_plock_log_blocked('attendance override',$plock);
  }
  if($_SESSION['check_form_submit']!=$form_reset && !$plock_blocked)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $override_date_ref=$_POST['override_date'];
  $sql_query='UPDATE staff_att_override SET
    del= "0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where ref_id = "'.$override_date_ref.'" AND  att_group = "'.$confirm.'"';

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Delete', 'Successful', $override_date_ref.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete', 'Unsuccessful', $override_date_ref.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {
    $f_override_date=$_POST['override_date'];
    $f_ov_from_date=$_POST['ov_from_date'];
    $f_ov_to_date=$_POST['ov_to_date'];

    if($f_override_date=='Add New Date' && $f_ov_from_date && $f_ov_to_date)
    {
    $f_ov_from_date=date('Y-m-d',strtotime($f_ov_from_date));
    $f_ov_to_date=date('Y-m-d',strtotime($f_ov_to_date));
    $sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_att_override_config(from_date, to_date, created_dt, created_ip, created_by) VALUES ('$f_ov_from_date','$f_ov_to_date', '$a_user_dt', '$a_user_ip', '$a_username')");
    if($sql)
    {
      $sql_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_att_override_config  WHERE del=1 AND from_date='$f_ov_from_date' AND to_date='$f_ov_to_date' ORDER BY id DESC"));
      $override_date_ref=$sql_row[0];
    }
    }
    else if(is_numeric($f_override_date) && $f_ov_from_date && $f_ov_to_date)
    {
      $f_ov_from_date=date('Y-m-d',strtotime($f_ov_from_date));
      $f_ov_to_date=date('Y-m-d',strtotime($f_ov_to_date));
      $sql = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE staff_att_override_config SET
      from_date= "'.$f_ov_from_date.'",
      to_date= "'.$f_ov_to_date.'",
      updated_dt= "'.$a_user_dt.'",
      updated_ip= "'.$a_user_ip.'",
      updated_by= "'.$a_username.'"
      where id = "'.$f_override_date.'"');
      if($sql)
      $override_date_ref=$f_override_date;
    }
    if( $override_date_ref){

      $g_id=$_POST['g_id'];
      $group_id=$_POST['group_id'];
      $from_date=$_POST['from_date'];
      $to_date=$_POST['to_date'];
      $from_time=$_POST['from_time'];
      $to_time=$_POST['to_time'];

    for($i=0;$i<sizeof($group_id);$i++)
    {
      $att_group=addslashes($group_id[$i]);
      $from_date_ref='';
      if($from_date[$i])
      $from_date_ref=date('Y-m-d',strtotime($from_date[$i]));
      $to_date_ref='';
      if($to_date[$i])
      $to_date_ref=date('Y-m-d',strtotime($to_date[$i]));

      $from_time_ref=addslashes($from_time[$i]);
      $to_time_ref=addslashes($to_time[$i]);
      $att_days_id="att_days_".$i;
      $att_days_list=$_POST[$att_days_id];
      $g_id_list=explode(',',addslashes($g_id[$i]));

      if($att_group=='')
      {
        $sql_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_group  FROM staff_att_override  WHERE del=1 AND ref_id='$override_date_ref' ORDER BY att_group+0 DESC, att_group DESC"));
        $att_group=$sql_row[0]+1;
      }
      else {
            $sql = 'UPDATE staff_att_override SET
            del= "0",
            updated_dt= "'.$a_user_dt.'",
            updated_ip= "'.$a_user_ip.'",
            updated_by= "'.$a_username.'"
            where  att_group = "'.$att_group.'" AND ref_id="'.$override_date_ref.'" AND del=1';
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
      }
      if((strtotime($from_date_ref)>=strtotime($f_ov_from_date)) && (strtotime($to_date_ref)<=strtotime($f_ov_to_date)) &&
      (strtotime($from_date_ref)<=strtotime($to_date_ref)))
      {
      for($a=0;$a<sizeof($att_days_list ?? []);$a++)
      {
        $att_days=addslashes($att_days_list[$a]);
        if($g_id_list[$a]=='' && $att_days)
        {
          $sql="INSERT INTO staff_att_override(ref_id, att_group, from_date, to_date, days, from_time, to_time, created_dt, created_ip, created_by) VALUES ('$override_date_ref','$att_group','$from_date_ref','$to_date_ref', '$att_days', '$from_time_ref','$to_time_ref', '$a_user_dt', '$a_user_ip', '$a_username')";
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
        }
        else if(is_numeric($g_id_list[$a]))
        {
          $sql = 'UPDATE staff_att_override SET
          ref_id= "'.$override_date_ref.'",
          att_group= "'.$att_group.'",
          from_date= "'.$from_date_ref.'",
          to_date= "'.$to_date_ref.'",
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
  }

  if($result)
  {
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$override_date_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$override_date_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="modal" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';
  }
  }
}
if($override_date_ref=='')
$override_date_ref=$_POST['override_date'];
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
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
              <label for="override_date" class="control-label col-sm-2">Select Date <span class="text-danger" >*</span></label>
              <div class="col-sm-4"><select name="override_date" id="override_date" class="form-control" onchange="this.form.submit()" required >
              <option value="">--Select--</option>
              <?PHP
              $last_date_ref='';

              $sql_cat='SELECT * FROM staff_att_override_config WHERE del=1  order by from_date DESC';
              $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
              if($override_date_ref=='Add New Date')
              {
              echo "<option value='Add New Date' selected='selected'>Add New Date</option>";
              }
              else
              echo "<option value='Add New Date'>Add New Date</option>";
              while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
              {
              $id_1=$rows_cat['id'];
              $from_date=$rows_cat['from_date'];
              $to_date=$rows_cat['to_date'];

              $sql_sgroup=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_att_override  WHERE del=1 AND ref_id='$id_1'"));

              if($sql_sgroup>0){
              $ldate=strtotime($to_date);
              if($ldate>$last_date_ref || $last_date_ref=='')
              $last_date_ref=$ldate;
              $in_str=date('d-m-Y',strtotime($from_date)).' to '.date('d-m-Y',strtotime($to_date));

              if($override_date_ref==$id_1)
              {
              $ptStr['id']=$rows_cat['id'];
              $from_date=$rows_cat['from_date'];
              $to_date=$rows_cat['to_date'];

              if($from_date && $from_date!='0000-00-00')
              $ptStr['from_date']=date('d-m-Y',strtotime($from_date));
              else
              $ptStr['from_date']='';

              if($to_date && $to_date!='0000-00-00')
              $ptStr['to_date']=date('d-m-Y',strtotime($to_date));
              else
              $ptStr['to_date']='';
              echo "<option value='$id_1' selected='selected'>$in_str</option>";
              }
              else
              echo "<option value='$id_1'>$in_str</option>";
              }
              }

              if($ptStr['from_date']=='' && $ptStr['to_date']=='')
              {
              }
              else
              {
              $last_date_ref=strtotime($ptStr['from_date']);
              }

              ?>
              </select>
              </div>
              </div>
              <?PHP
              if($override_date_ref)
              {
              ?>
              <div class="form-group ">
              <label  for="ov_from_date" class="control-label col-sm-2">From date<span class="text-danger">*</span>
              </label>
              <div class="col-sm-3">
              <input name="ov_from_date" type="text" class="form-control calendar" required id="ov_from_date"  maxlength="10" value="<?PHP echo stripslashes($ptStr['from_date']??'')?>"/>
              </div>
              <label  for="ov_to_date" class="control-label col-sm-2">To date<span class="text-danger">*</span>
              </label>
              <div class="col-sm-3">
              <input name="ov_to_date" type="text" class="form-control calendar" required id="ov_to_date"  maxlength="10" value="<?PHP echo stripslashes($ptStr['to_date']??'')?>"/>
              </div>
              </div>

                 <?PHP

                  $days = array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday');

                $staff_edu_details=' <div class="form-group "> <div class="col-sm-12">
                  <table cellpadding="0" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
                   <tr>
                    <td width="8%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">S.No.</td>
                     <td width="25%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">From Date</td>
                     <td width="25%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">To Date</td>
                     <td width="20%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Working Days</td>
                       <td  colspan="2" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Timings (All Staff)</td>
                      <td width="8%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center"> </td>
                      </tr>
                      <tr>
                         <td width="8%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">IN</td>
                           <td width="8%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">OUT</td>
                        </tr>
                        ';

                $sql_group="SELECT att_group, from_date, to_date, from_time, to_time, GROUP_CONCAT(days SEPARATOR ','), GROUP_CONCAT(id SEPARATOR ',') FROM staff_att_override  WHERE del=1 AND ref_id='$override_date_ref' GROUP BY att_group ORDER BY att_group ASC";
                $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
                if(mysqli_num_rows($result_group)>0)
                {
                $ecounter=0;
                while(($row_group=mysqli_fetch_array($result_group))!=false)
                {
                $g_group=$row_group[0];
                $g_from_date=$row_group[1];
                $g_to_date=$row_group[2];
                $g_from_time=$row_group[3];
                $g_to_time=$row_group[4];
                $g_days=$row_group[5];
                $g_id=$row_group[6];

                if($g_from_date && $g_from_date!='0000-00-00')
                $g_from_date=date('d-m-Y',strtotime($g_from_date));
                else
                $g_from_date='';

                if($g_to_date && $g_to_date!='0000-00-00')
                $g_to_date=date('d-m-Y',strtotime($g_to_date));
                else
                $g_to_date='';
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

                $staff_edu_details.='<tr>
                   <td height="30" valign="middle" nowrap="nowrap" >'.($ecounter+1).'</td>
                    <td valign="middle" nowrap="nowrap">
                     <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
                     <input name="group_id[]" id="group_id[]" type="hidden" value="'.$g_group.'" />
                     <input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_from_date.'" /></td>
                    <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_to_date.'" /></td>
                     <td valign="middle" nowrap="nowrap"><select name="att_days_'.$ecounter.'[]" id="att_days_'.$ecounter.'" multiple class="form-control" >'.$temp_day_str.'</select></td>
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

                $staff_edu_details.='<tr>
                   <td height="30" valign="middle" nowrap="nowrap" >1</td>
                    <td valign="middle" nowrap="nowrap">
                    <input name="g_id[]" id="g_id[]" type="hidden" />
                    <input name="group_id[]" id="group_id[]" type="hidden" value="1" />
                    <input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"   /></td>
                    <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"   /></td>
                    <td valign="middle" nowrap="nowrap"><select name="att_days_0[]" id="att_days_0" multiple class="form-control" > '.$temp_day_str.'</select></td>
                    <td valign="middle" nowrap="nowrap"><input name="from_time[]" id="from_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td>
                    <td valign="middle" nowrap="nowrap"><input name="to_time[]" id="to_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td>
                    </tr>';
                }

                $staff_edu_details.=' </table>
                </div>

                 <div class="col-sm-12 text-right">
                 <input name="button3" class="btn btn-sm btn-info" onclick="ex_addRow()" title="Add Row" value="+" type="button">
                 </div>
                 </div>
                    ';
                  echo $staff_edu_details;
           ?>

							   <div class="form-group"  id="f_status">
                <div class="col-sm-offset-2 col-sm-10">
                    <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                    <button class="btn btn-default" type="reset">Reset</button>
					<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                      </div>
                                  </div>
                                  <?PHP }
                                     echo $report; ?>
                                  </form>
                              </div>

						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script src="staff_att_override.js?v=1" type="text/javascript"></script>
 <?PHP if($override_date_ref) echo '<script>$(document).ready(function() { callDatepicker() });</script>'; ?>

  </body>
</html>
