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
  $roster_error='';
  $form_reset=$_POST['form_reset'];
  // Leave & Permission Lock: the dates / employees posted AND the stored rows being replaced or deleted decide; a locked payroll period (or a lock / period that cannot be verified) refuses the change
  require_once(dirname(__FILE__) . '/leave_lock_lib.php');
  $plock=cis_plock_guard_roster($GLOBALS["__CIS_MYSQLI"]);
  $plock_blocked=!$plock['ok'];
  if($plock_blocked)
  {
       $report=cis_plock_alert($plock['message']);
       cis_plock_log_blocked('holiday roster',$plock);
  }
  if($_SESSION['check_form_submit']!=$form_reset && !$plock_blocked)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $academic_date_ref=$_POST['academic_date'];
  $sql_query='UPDATE staff_hroster SET
    del= "0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where ref_id = "'.$academic_date_ref.'" AND  att_group = "'.$confirm.'"';



  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Delete', 'Successful', $academic_date_ref.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete', 'Unsuccessful', $academic_date_ref.' - '.$confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update' && ($roster_error=cis_roster_validate($_POST))!=='')
  {
    // checked before anything is written (see cis_roster_validate): nothing of this save is stored
    $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Not saved.</strong> '.htmlspecialchars($roster_error, ENT_QUOTES, 'UTF-8').'</div>';
    $log_object=array($url_ref,'Update','Unsuccessful',addslashes($_POST['academic_date'].' - '.$roster_error),$a_user_dt,$a_user_ip,$a_user_os,$a_username);
    insert_log($log_object);
  }
  else if($_POST['Submit']=='Update')
  {

    $f_academic_date=$_POST['academic_date'];
    $f_h_from_date=$_POST['h_from_date'];
    $f_h_to_date=$_POST['h_to_date'];

    if($f_academic_date=='Add New Date' && $f_h_from_date && $f_h_to_date)
    {
    $f_h_from_date=date('Y-m-d',strtotime($f_h_from_date));
    $f_h_to_date=date('Y-m-d',strtotime($f_h_to_date));
    // updated_ip/updated_by are NOT NULL with no default; new rows have not
    // been updated yet, so '' is supplied to satisfy the constraint.
    $sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_hroster_config(  from_date, to_date, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES ('$f_h_from_date','$f_h_to_date', '$a_user_dt', '$a_user_ip', '$a_username', '', '')");
    if($sql)
    {
      $sql_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_hroster_config  WHERE del=1 AND from_date='$f_h_from_date' AND to_date='$f_h_to_date' ORDER BY id DESC"));
      $academic_date_ref=$sql_row[0];
    }
    }
    else if(is_numeric($f_academic_date) && $f_h_from_date && $f_h_to_date)
    {
      $f_h_from_date=date('Y-m-d',strtotime($f_h_from_date));
      $f_h_to_date=date('Y-m-d',strtotime($f_h_to_date));
      $sql = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE staff_hroster_config SET
      from_date= "'.$f_h_from_date.'",
      to_date= "'.$f_h_to_date.'",
      updated_dt= "'.$a_user_dt.'",
      updated_ip= "'.$a_user_ip.'",
      updated_by= "'.$a_username.'"
      where id = "'.$f_academic_date.'"');
      if($sql)
      $academic_date_ref=$f_academic_date;
    }
    if( $academic_date_ref){

      $g_id=$_POST['g_id'];
      $group_id=$_POST['group_id'];
      $from_date=$_POST['from_date'];
      $to_date=$_POST['to_date'];
      $from_time=$_POST['from_time'];
      $to_time=$_POST['to_time'];
      $staff_category=$_POST['staff_category'];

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
      $staff_category_ref=addslashes($staff_category[$i]);
      $att_days_id="att_days_".$i;
      $att_staff_id="staff_id_".$i;
      $att_off_cal="off_cal_".$i;
      $att_days_list=$_POST[$att_days_id];
      $att_staff_list=$_POST[$att_staff_id];
      $off_cal=$_POST[$att_off_cal];
      $att_staff=implode(',',$att_staff_list);
      $g_id_list=explode(',',addslashes($g_id[$i]));

      if($att_group=='')
      {
        $sql_row=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT att_group  FROM staff_hroster  WHERE del=1 AND ref_id='$academic_date_ref' ORDER BY att_group+0 DESC, att_group DESC"));
        $att_group=$sql_row[0]+1;
      }
      else {
            $sql = 'UPDATE staff_hroster SET
            del= "0",
            updated_dt= "'.$a_user_dt.'",
            updated_ip= "'.$a_user_ip.'",
            updated_by= "'.$a_username.'"
            where  att_group = "'.$att_group.'" AND ref_id="'.$academic_date_ref.'" AND del=1';
            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
      }
      if((strtotime($from_date_ref)>=strtotime($f_h_from_date)) && (strtotime($to_date_ref)<=strtotime($f_h_to_date)) &&
      (strtotime($from_date_ref)<=strtotime($to_date_ref)))
      {
      for($a=0;$a<sizeof($att_days_list);$a++)
      {
        $att_days=addslashes($att_days_list[$a]);
        $total_working=0;
        if($att_days && $from_date_ref && $from_date_ref!='0000-00-00' && $to_date_ref && $to_date_ref!='0000-00-00')
        $total_working=daycount(strtolower($att_days), strtotime($from_date_ref), strtotime($to_date_ref));
        if($g_id_list[$a]=='' && $att_staff)
        {
          // updated_ip/updated_by are NOT NULL with no default; new rows have
          // not been updated yet, so '' is supplied to satisfy the constraint.
          $sql="INSERT INTO staff_hroster(ref_id, category, staff_id, att_group, from_date, to_date, days, from_time, to_time, total_working, off_cal, created_dt, created_ip, created_by, updated_ip, updated_by) VALUES ('$academic_date_ref','$staff_category_ref','$att_staff','$att_group','$from_date_ref','$to_date_ref', '$att_days', '$from_time_ref','$to_time_ref', '$total_working', '$off_cal', '$a_user_dt', '$a_user_ip', '$a_username', '', '')";
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
        }
        else if(is_numeric($g_id_list[$a]))
        {
          $sql = 'UPDATE staff_hroster SET
          ref_id= "'.$academic_date_ref.'",
          category= "'.$staff_category_ref.'",
          staff_id= "'.$att_staff.'",
          att_group= "'.$att_group.'",
          from_date= "'.$from_date_ref.'",
          to_date= "'.$to_date_ref.'",
          days= "'.$att_days.'",
          from_time= "'.$from_time_ref.'",
          to_time= "'.$to_time_ref.'",
          total_working= "'.$total_working.'",
          off_cal= "'.$off_cal.'",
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


  if($roster_error!=='')
  {
    // $report already says why nothing was saved
  }
  else if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$academic_date_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful',$academic_date_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

  }
  }


}
if($academic_date_ref=='')
$academic_date_ref=$_POST['academic_date'];
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


/*
 * Checks a roster save BEFORE anything is written; returns '' or why nothing was saved.
 *  - a row that is saved needs From / To dates inside the roster period, From not after To. (The save soft-deletes a group's rows first and
 *    then re-saves only rows that pass this test, so a group failing it used to vanish while the page reported success.)
 *  - a person may not be on two active roster rows for the same weekday on overlapping dates: that day would earn OFF twice
 *    (getAvailableLeave adds every roster row) and get two timings. Checked between the rows of this save and against every other active
 *    roster; the groups of this roster period that this save rewrites are left out (they are replaced).
 * A blank row (no staff, no days, no dates) is ignored, as before.
 */
function cis_roster_validate($post)
{
  $db=$GLOBALS["__CIS_MYSQLI"];
  $win_f=trim((string)($post['h_from_date'] ?? '')); $win_t=trim((string)($post['h_to_date'] ?? ''));
  $wf=$win_f!=='' ? strtotime($win_f) : false; $wt=$win_t!=='' ? strtotime($win_t) : false;
  $cfg=(string)($post['academic_date'] ?? '');
  $groups=is_array($post['group_id'] ?? null) ? $post['group_id'] : array();
  $planned=array(); $replaced=array();
  for($i=0;$i<sizeof($groups);$i++)
  {
    $staff=array_values(array_filter(array_map('intval', is_array($post['staff_id_'.$i] ?? null) ? $post['staff_id_'.$i] : array())));
    $days=array_map('strtolower', array_map('strval', is_array($post['att_days_'.$i] ?? null) ? $post['att_days_'.$i] : array()));
    $f=trim((string)($post['from_date'][$i] ?? '')); $t=trim((string)($post['to_date'][$i] ?? ''));
    if((string)$groups[$i]!=='') $replaced[(string)$groups[$i]]=1;
    if(!$staff && !$days && $f==='' && $t==='') continue;
    $fs=$f!=='' ? strtotime($f) : false; $ts=$t!=='' ? strtotime($t) : false;
    if(!$wf || !$wt || !$fs || !$ts || $fs<$wf || $ts>$wt || $fs>$ts)
      return 'Row '.($i+1).': the From and To dates must be inside the roster period ('.$win_f.' to '.$win_t.') and From cannot be after To. Nothing was saved.';
    if($staff && $days) $planned[]=array('row'=>$i+1, 'staff'=>$staff, 'days'=>$days, 'f'=>date('Y-m-d',$fs), 't'=>date('Y-m-d',$ts));
  }
  $name=function($pk) use ($db) { $r=mysqli_fetch_row(mysqli_query($db, "SELECT staff_id FROM staff_profile_tb WHERE id='".(int)$pk."'")); return $r ? $r[0] : $pk; };
  foreach($planned as $a=>$p)
  {
    foreach($planned as $b=>$q)
    {
      if($b<=$a || $p['f']>$q['t'] || $q['f']>$p['t']) continue;
      $s=array_intersect($p['staff'],$q['staff']); $d=array_intersect($p['days'],$q['days']);
      if($s && $d) return 'Rows '.$p['row'].' and '.$q['row'].' both put '.$name(reset($s)).' on '.ucwords(reset($d)).' between '.max($p['f'],$q['f']).' and '.min($p['t'],$q['t']).'. Nothing was saved.';
    }
    $res=mysqli_query($db, "SELECT A.ref_id, A.att_group, A.staff_id, A.days, A.from_date, A.to_date, B.from_date bf, B.to_date bt FROM staff_hroster A INNER JOIN staff_hroster_config B ON B.id=A.ref_id AND B.del=1 WHERE A.del=1 AND A.from_date<='".$p['t']."' AND A.to_date>='".$p['f']."'");
    while($res && ($r=mysqli_fetch_assoc($res)))
    {
      if((string)$r['ref_id']===$cfg && isset($replaced[(string)$r['att_group']])) continue;
      if(!in_array(strtolower($r['days']), $p['days'], true)) continue;
      $s=array_intersect($p['staff'], array_map('intval', explode(',', (string)$r['staff_id'])));
      if($s) return 'Row '.$p['row'].': '.$name(reset($s)).' is already on the holiday roster for '.ucwords(strtolower($r['days'])).' between '.$r['from_date'].' and '.$r['to_date'].' (roster period '.$r['bf'].' to '.$r['bt'].'). Nothing was saved.';
    }
  }
  return '';
}

function daycount($day, $startdate, $enddate) {
$counter=0;
  while($startdate <= $enddate){
    if(strtolower(date("l",$startdate))==$day){
        $counter++;
    }
    $pdate=date ("Y-m-d",$startdate);
    $startdate = strtotime(date ("Y-m-d", strtotime("+1 day ".$pdate)));
}
   return $counter;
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
              <label for="course_name" class="control-label col-sm-2">Select Holiday <span class="text-danger" >*</span></label>
              <div class="col-sm-4"><select name="academic_date" id="academic_date" class="form-control" onchange="this.form.submit()" required >
              <option value="">--Select--</option>
              <?PHP
              $last_date_ref='';

              $sql_cat='SELECT * FROM staff_hroster_config WHERE del=1  order by from_date DESC';
              $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
              if($academic_date_ref=='Add New Date')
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

              $sql_sgroup=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_hroster  WHERE del=1 AND ref_id='$id_1'"));


              if($sql_sgroup>0){
              $ldate=strtotime($to_date);
              if($ldate>$last_date_ref || $last_date_ref=='')
              $last_date_ref=$ldate;
              $in_str=date('d-m-Y',strtotime($from_date)).' to '.date('d-m-Y',strtotime($to_date));

$sql_fdt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_date  FROM staff_hroster  WHERE del=1 AND ref_id='$id_1' ORDER BY from_date ASC"));
$sql_tdt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT to_date  FROM staff_hroster  WHERE del=1 AND ref_id='$id_1' ORDER BY to_date DESC"));

$range_ref='';
if($sql_fdt[0] && $sql_fdt[0]!='0000-00-00') $range_ref=date('d-m',strtotime($sql_fdt[0])).' to ';
if($sql_tdt[0] && $sql_tdt[0]!='0000-00-00') $range_ref.=date('d-m',strtotime($sql_tdt[0])).' to ';
if($range_ref)$range_ref=" (".substr($range_ref,0,-4).")";

              if($academic_date_ref==$id_1)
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
              echo "<option value='$id_1' selected='selected'>$in_str $range_ref</option>";
              }
              else
              echo "<option value='$id_1'>$in_str $range_ref</option>";
              }
              }

              if($ptStr['from_date']=='' && $ptStr['to_date']=='')
              {
              /*if($last_date_ref)
              $ptStr['from_date']=$ptStr['to_date']=date('d-m-Y',strtotime(date("d-m-Y",$last_date_ref)."+1 day"));
              else
              $ptStr['from_date']=$ptStr['to_date']=date('d-m-Y');*/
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
              if($academic_date_ref)
              {
              ?>
              <div class="form-group ">
              <label  for="h_from_date" class="control-label col-sm-2">From date<span class="text-danger">*</span>
              </label>
              <div class="col-sm-3">
              <input name="h_from_date" type="text" class="form-control calendar" required id="h_from_date"  maxlength="10" value="<?PHP echo stripslashes($ptStr['from_date']??'')?>"/>
              </div>
              <label  for="h_to_date" class="control-label col-sm-2">To date<span class="text-danger">*</span>
              </label>
              <div class="col-sm-3">
              <input name="h_to_date" type="text" class="form-control calendar" required id="h_to_date"  maxlength="10" value="<?PHP echo stripslashes($ptStr['to_date']??'')?>"/>
              </div>
              </div>


                 <?PHP

                 $final_department_str='';
                 $department_array=array();
                 $designation_array=array();

                  $days = array('sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday');


                  $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND B.category='Category' ORDER BY B.category_order ASC";
                  $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
                  while(($rows_student=mysqli_fetch_array($result_student))!=false)
                  {
                  $category_id_ref=$rows_student[0];
                  $category_name_ref=$rows_student[1];
                  $department_array[$category_id_ref]=addslashes($category_name_ref);
                  $final_department_str.='<option value="'.$category_id_ref.'">'.$category_name_ref.'</option>';
                  }


                   if($ptStr['from_date'])
                   $date_search_string.=" AND (releaving_date>'".date('Y-m-d',strtotime($ptStr['from_date']))."' OR releaving_date='0000-00-00') ";
                   else
                   $date_search_string.=" AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ";




                $staff_edu_details=' <div class="form-group "> <div class="col-sm-12">
                  <table cellpadding="0" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
                   <tr>
                    <td width="5%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">S.No.</td>
                     <td width="20%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Category</td>
                     <td width="20%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Staffs</td>
                     <td width="10%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">From</td>
                     <td width="10%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">To</td>
                       <td width="15%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Working Days</td>
                       <td  colspan="2" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Timings</td>
                      <td width="10%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">OFF Cal.</td>
                      <td width="10%" rowspan="2" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center"> </td>
                      </tr>
                      <tr>
                         <td width="10%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">IN</td>
                           <td width="10%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">OUT</td>
                        </tr>
                        ';

                $sql_group="SELECT att_group, category, staff_id, from_date, to_date, from_time, to_time, off_cal, GROUP_CONCAT(days SEPARATOR ','), GROUP_CONCAT(id SEPARATOR ',') FROM staff_hroster  WHERE del=1 AND ref_id='$academic_date_ref' GROUP BY att_group ORDER BY att_group ASC";
                $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
                if(mysqli_num_rows($result_group)>0)
                {
                $ecounter=0;
                while(($row_group=mysqli_fetch_array($result_group))!=false)
                {
                $g_group=$row_group[0];
                $g_category=$row_group[1];
                $g_staff_id=$row_group[2];
                $g_from_date=$row_group[3];
                $g_to_date=$row_group[4];
                $g_from_time=$row_group[5];
                $g_to_time=$row_group[6];
                $g_off_cal=$row_group[7];
                $g_days=$row_group[8];
                $g_id=$row_group[9];

                if($g_from_date && $g_from_date!='0000-00-00')
                $g_from_date=date('d-m-Y',strtotime($g_from_date));
                else
                $g_from_date='';

                if($g_off_cal=='1')
                $g_off_cal=' checked ';
                else
                $g_off_cal='';

                if($g_to_date && $g_to_date!='0000-00-00')
                $g_to_date=date('d-m-Y',strtotime($g_to_date));
                else
                $g_to_date='';
                $g_from_time=substr($g_from_time,0,-3);
                $g_to_time=substr($g_to_time,0,-3);

                $g_days_array=explode(',',$g_days);
                $g_id_array=explode(',',$g_id);
                $g_staff_array=explode(',',$g_staff_id);

                 $temp_day_str='';
                foreach($days as  $d_label)
                {
                if(in_array($d_label,$g_days_array)==true)
                $temp_day_str.='<option value="'.$d_label.'"  selected>'.ucwords($d_label).'</option>';
                else
                $temp_day_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
                }

                $temp_dept_str='';
               foreach($department_array as  $dept_id =>  $d_label)
               {
               if($dept_id==$g_category)
               $temp_dept_str.='<option value="'.$dept_id.'"  selected>'.stripslashes($d_label).'</option>';
               else
               $temp_dept_str.='<option value="'.$dept_id.'" >'.stripslashes($d_label).'</option>';
               }
           $staff_search_str='';
           if($g_category)
           {
           $search_string=" AND job_category='$g_category' ";
           $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 $search_string $date_search_string ORDER BY staff_name ASC,  staff_initial ASC";
           $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
           while(($row_search=mysqli_fetch_array($result_search))!=false)
           {
           $st_id=$row_search['id'];
           $staff_id=$row_search['staff_id'];
           $staff_name=$row_search['staff_name'];
           $staff_initial=$row_search['staff_initial'];
           $staff_title=$row_search['staff_title'];

           $st_id=stripslashes($st_id);
           $staff_id=stripslashes($staff_id);
           $staff_name=stripslashes($staff_name);
           $staff_initial=stripslashes($staff_initial);
           $staff_title=stripslashes($staff_title);
           $staff_name=$staff_id.' | '.trim($staff_title.' '.$staff_name.' '.$staff_initial);
           if(in_array($st_id,$g_staff_array)==true)
           $staff_search_str.='<option value="'.$st_id.'" selected>'.$staff_name.'</option>';
           else
           $staff_search_str.='<option value="'.$st_id.'">'.$staff_name.'</option>';
           }
           }




                $staff_edu_details.='<tr>
                   <td height="30" valign="middle" nowrap="nowrap" >'.($ecounter+1).'</td>
                   <td valign="middle" nowrap="nowrap"><select name="staff_category[]" id="staff_category_'.$ecounter.'"   class="form-control"  onchange="callStaff('.$ecounter.', this.value)"><option value="">--Select--</option>'.$temp_dept_str.'</select></td>
                   <td valign="middle" nowrap="nowrap" id="staff_span_'.$ecounter.'"><select name="staff_id_'.$ecounter.'[]" id="staff_id_'.$ecounter.'" multiple class="form-control" >'.$staff_search_str.'</select></td>
                    <td valign="middle" nowrap="nowrap">
                     <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
                     <input name="group_id[]" id="group_id[]" type="hidden" value="'.$g_group.'" />
                     <input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_from_date.'" /></td>
                    <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_to_date.'" /></td>
                     <td valign="middle" nowrap="nowrap"><select name="att_days_'.$ecounter.'[]" id="att_days_'.$ecounter.'" multiple class="form-control" >'.$temp_day_str.'</select></td>
                    <td valign="middle" nowrap="nowrap"><input name="from_time[]" id="from_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.$g_from_time.'" /></td>
                    <td valign="middle" nowrap="nowrap"><input name="to_time[]" id="to_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM"  value="'.$g_to_time.'" /></td>
                    <td valign="middle" nowrap="nowrap"><input type="checkbox" name="off_cal_'.$ecounter.'" id="off_cal_'.$ecounter.'" value="1" class="form-control" '.$g_off_cal.'  /> </td>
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
                   <td valign="middle" nowrap="nowrap"><select name="staff_category[]" id="staff_category_0"   class="form-control" onchange="callStaff(0, this.value)"><option value="">--Select--</option>'.$final_department_str.'</select></td>
                   <td valign="middle" nowrap="nowrap" id="staff_span_0"><select name="staff_id_0[]" id="staff_id_0" multiple class="form-control" ></select></td>
                    <td valign="middle" nowrap="nowrap">
                    <input name="g_id[]" id="g_id[]" type="hidden" />
                    <input name="group_id[]" id="group_id[]" type="hidden" value="1" />
                    <input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" size="10" maxlength="10" placeholder="dd-mm-yyyy"   /></td>
                    <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"   /></td>
                    <td valign="middle" nowrap="nowrap"><select name="att_days_0[]" id="att_days_0" multiple class="form-control" > '.$temp_day_str.'</select></td>
                    <td valign="middle" nowrap="nowrap"><input name="from_time[]" id="from_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td>
                    <td valign="middle" nowrap="nowrap"><input name="to_time[]" id="to_time_0" class="form-control dtime" type="text" maxlength="5" placeholder="HH:MM" /></td>
                    <td valign="middle" nowrap="nowrap"><input type="checkbox" name="off_cal_0" id="off_cal_0" value="1" class="form-control"   /> </td>  </td>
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

<textarea id="hd_category_str" style="display:none;"><?PHP echo htmlentities($final_department_str,ENT_QUOTES) ?></textarea>


   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script src="staff_holiday_roster.js?v=1" type="text/javascript"></script>
 <?PHP if($academic_date_ref) echo '<script>$(document).ready(function() { callDatepicker() });</script>'; ?>

  </body>
</html>
