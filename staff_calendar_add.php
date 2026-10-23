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
  $form_reset=$_POST['form_reset'];
  // Leave & Permission Lock: the event's dates and employees (new AND stored values) decide; a locked payroll period, or a lock / period that cannot be verified, refuses the save or delete
  $plock_blocked=false;
  if($_POST['Submit']=='Update' || $_POST['Submit']=='Delete')
  {
       require_once(dirname(__FILE__) . '/leave_lock_lib.php');
       $plock_db=$GLOBALS["__CIS_MYSQLI"];
       $plock_new_staff=array();
       try{ $plock_new_staff=($_POST['Submit']=='Update') ? cis_plock_codes_to_pks($plock_db,(string)$_POST['staff_id']) : array(); }catch(Throwable $e){ $plock_new_staff=array(0); }
       $plock=cis_plock_dated_rows($plock_db,($_POST['Submit']=='Update') ? (string)$_POST['from_date'] : '',($_POST['Submit']=='Update') ? (string)$_POST['to_date'] : '',$plock_new_staff,
            array('table'=>'staff_calendar_tb','id'=>(int)$_POST['eid'],'from'=>'from_academic_date','to'=>'to_academic_date','staff'=>'staff_id','staff_is_code'=>true));
       if(!$plock['ok'])
       {
            $plock_blocked=true;
            $report=cis_plock_alert($plock['message']);
            cis_plock_log_blocked('manual attendance '.$_POST['Submit'],$plock);
       }
  }
  if($_SESSION['check_form_submit']!=$form_reset && !$plock_blocked)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['Submit']=='Update')
  {
    $eid=$_POST['eid'];
    $from_date=$_POST['from_date'];
    $to_date=$_POST['to_date'];
    $a_event=$_POST['a_event'];
    $comments=$_POST['comments'];
    $from_time=$_POST['from_time'];
    $to_time=$_POST['to_time'];
    $staff_category=$_POST['staff_category'];
    $staff_id=$_POST['staff_id'];
    $permission_time=$_POST['permission_time'];
    $authority=$_POST['authority'];
    $fresult=$_POST['fresult'];
    if($fresult==1){
    $staff_category_list='';
    for($c=0;$c<sizeof($staff_category??[] );$c++)
    {
    if($staff_category[$c]!='All')
    $staff_category_list.=$staff_category[$c].',';
    }
    if($staff_category_list!='')
    $staff_category_list=substr($staff_category_list,0,-1);

    $from_date=date('Y-m-d',strtotime($from_date));
    $to_date=date('Y-m-d',strtotime($to_date));
    $comments=addslashes($comments);

    $from_time=$from_time.':00';
    $to_time=$to_time.':00';

    // eid identifies an existing staff_calendar_tb row being edited (see the
    // hidden #eid field staff_calendar_more.php renders on flag=2). Previously
    // this branch always ran INSERT regardless of eid, duplicating the row on
    // every edit instead of updating it.
    if($eid!='')
    {
    $sql="UPDATE staff_calendar_tb SET
      academic_date='$from_date',
      from_academic_date='$from_date',
      to_academic_date='$to_date',
      authority='$authority',
      academic_events='$a_event',
      comments='$comments',
      p_time='$permission_time',
      from_time='$from_time',
      to_time='$to_time',
      staff_category='$staff_category_list',
      staff_id='$staff_id',
      updated_dt='$a_user_dt',
      updated_by='$a_username',
      updated_ip='$a_user_ip'
      WHERE id='$eid' AND del=1";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    }
    else
    {
    $sql="INSERT INTO staff_calendar_tb(academic_date, from_academic_date, to_academic_date, authority, academic_events, comments, p_time, from_time, to_time, staff_category, staff_id, created_dt, created_by, created_ip) VALUES ('$from_date', '$from_date', '$to_date', '$authority',  '$a_event', '$comments', '$permission_time', '$from_time', '$to_time', '$staff_category_list', '$staff_id', '$a_user_dt', '$a_username', '$a_user_ip')";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    }
  }
  else if($_POST['Submit']=='Delete')
  {
    // Existing application soft-delete convention: del=1 active, del=0 removed
    // (matches staff_compensation.php's staff_att_comp delete branch).
    $eid=$_POST['eid'];
    if($eid!='')
    {
    $sql="UPDATE staff_calendar_tb SET del=0, updated_dt='$a_user_dt', updated_by='$a_username', updated_ip='$a_user_ip' WHERE id='$eid'";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    }
  }


  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Successful',$s_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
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

     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post">



         <div class="row"><div class="col-sm-8 student_container">
       <section class="panel">
       <header class="panel-heading">
       Attendance
       </header>
         <div class="col-sm-12">
       <div class="form">

      <div class="form-group ">
      <label  for="from_date" class="control-label col-sm-2">From date<span class="text-danger">*</span>
      </label>
      <div class="col-sm-3">
      <input name="from_date" type="text" class="form-control calendar" required id="from_date"  maxlength="10" value="<?PHP echo date('d-m-Y'); ?>"/>
      </div>
      <label  for="to_date" class="control-label col-sm-2">To date<span class="text-danger">*</span>
      </label>
      <div class="col-sm-3">
      <input name="to_date" type="text" class="form-control calendar" required id="to_date"  maxlength="10" value="<?PHP echo date('d-m-Y'); ?>"/>
      </div>
      </div>

      <div class="form-group ">
      <label  for="a_event" class="control-label col-sm-2">Event<span class="text-danger">*</span>
      </label>
      <div class="col-sm-3"><select name="a_event" id="a_event" class="form-control" required>
      <option value="">--Select One--</option>
      <?PHP
      $sql_student="Select * from basic_event_tb  where del=1 ORDER BY FIELD(event_option, 'Present','Late','Permission','Absent','Holiday'), event_name ASC ";
      $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
      while(($rows_student=mysqli_fetch_array($result_student))!=false)
      {
      $event_name=$rows_student['event_name'];
      echo " <option value='$event_name'>$event_name</option>";
      }
      ?>
      </select>
      </div>
      </div>

      <div class="form-group ">
      <label  for="a_event" class="control-label col-sm-2">Time<span class="text-danger">*</span>
      </label>
      <div class="col-sm-8">
      <label><input name="permission_time" type="radio" value="Full Day" checked="checked"/> Full Day</label>
      <label><input name="permission_time" type="radio" value="Morning"/>   Mor./SES 1</label>
      <label><input name="permission_time" type="radio" value="Evening"/>  Eve./SES 2</label>
      </div>
      </div>

      <div class="form-group ">
      <label  for="from_time" class="control-label col-sm-2">From time
      </label>
      <div class="col-sm-2">
      <input name="from_time" type="text" class="form-control dtime"   id="from_time"  maxlength="5" placeholder="HH:MM" />
      </div>
      <label  for="to_time" class="control-label col-sm-2">To time
      </label>
      <div class="col-sm-2">
      <input name="to_time" type="text" class="form-control dtime"   id="to_time"  maxlength="5" placeholder="HH:MM" />
      </div>
      </div>

      <div class="form-group ">
      <label  for="authority" class="control-label col-sm-2">Authority<span class="text-danger">*</span>
      </label>
      <div class="col-sm-3"><select name="authority" id="authority" class="form-control" required>
      <option value="">--Select One--</option>
         <?PHP
          $sql_student="Select * from report_authority_tb  where del=1 ORDER BY authority_name ASC ";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $event_name=$rows_student['authority_name'];
          echo " <option value='$event_name'>$event_name</option>";
          }
         ?>
      </select>
      </div>
      </div>

      <div class="form-group ">
      <label  for="staff_category" class="control-label col-sm-2">Category
      </label>
      <div class="col-sm-3">
        <select  class="form-control" name="staff_category[]" id="staff_category" multiple="multiple" onchange="call_staff_id()" >
        <?PHP
    $staff_name_list_detail='';
        $sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
        $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
        while(($rows_student=mysqli_fetch_array($result_student))!=false)
        {
                  $job_category=$rows_student['id'];
                   $category_name=$rows_student['category_name'];
        $sql_staff_id="Select staff_id, staff_name, staff_initial from staff_profile_tb  where del=1 AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') AND job_category='$job_category' ORDER BY staff_id ASC ";
        $result_staff_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff_id);
        $staff_id_list='';
         if(mysqli_num_rows( $result_staff_id)>0){

$staff_name_list_detail.=' <h3>'.$category_name.'</h3>';
echo " <option value='$job_category'>$category_name</option>";
        while(($rows_staff_id=mysqli_fetch_array($result_staff_id))!=false)
        {
        $staff_id=$rows_staff_id['staff_id'];
        $staff_name=$rows_staff_id['staff_name'];
        $staff_initial=$rows_staff_id['staff_initial'];
        if($staff_id)
        $staff_id_list.=$staff_id.',';

        $staff_name_list_detail.="<span  class='btn_result' id='st_$staff_id'  onclick='fill_staff_id(\"$staff_id\")'>$staff_id - ".stripslashes($staff_name)." ".stripslashes($staff_initial)." </span><br>";
        }
        if($staff_id_list)
        $staff_id_list=substr($staff_id_list,0,-1);

        $job_category_inputs.='<input type="hidden" name="'.$job_category.'" id="'.$job_category.'" value="'.$staff_id_list.'"/>';
      }
        }
         ?>
      </select>
      </div>
      </div>

      <div class="form-group ">
      <label  for="staff_id" class="control-label col-sm-2">Staff ID<span class="text-danger">*</span>
      </label>
      <div class="col-sm-8">
        <textarea name="staff_id" cols="50" rows="6" id="staff_id" class="form-control" required></textarea>
      </div>
      </div>

      <div class="form-group ">
      <label  for="authority" class="control-label col-sm-2">Reason/ Comments
      </label>
      <div class="col-sm-8">
        <textarea name="comments" cols="50" rows="6" id="comments" class="form-control"></textarea>
      </div>
      </div>

     <div class="form-group ">
     <div class="col-sm-offset-2 col-sm-2 padding-tb15">
         <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update" onClick="return validate_staffid(this)" >Save</button>
           <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
       <input type="hidden" id="fresult" name="fresult"  />
   <input type="hidden" id="eid" name="eid"  />
       </div>
         <div class="col-sm-6" id="hvalidate">&nbsp;</div>
     </div>
     <?PHP   echo $report ?>
       </div>
       </div>
       </section>
       </div>
         <div class="col-sm-4 student_container">
         <section class="panel">
         <header class="panel-heading">
         Staff List
         </header>
           <div class="panel-body">
             <div class="form-group">
             <div class="col-sm-12" id="sResult_pane">
     <?PHP echo $staff_name_list_detail; ?>
       </div>
       </div>
       </div>
     </div>
    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
<?PHP echo $job_category_inputs; ?>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script src="staff_calendar.js" type="text/javascript"></script>
   <script>$(document).ready(function() { callDatepicker() });</script>
  </body>
</html>
