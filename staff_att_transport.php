<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
ini_set('max_execution_time', 5 );
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

/*
 * Canonical staff list for staff_att_transport_tb.arrival_staff / departure_staff: split on commas, spaces, tabs and line breaks,
 * trim, drop empty entries and duplicates (first occurrence kept) and join with exactly one comma ("100005,100006").
 * Attendance matches a staff id inside this text with exact "id" / "id,%" / "%,id" / "%,id,%" patterns, so any stray space or
 * line break in the saved text makes that staff member invisible to Attendance.
 */
require_once(dirname(__FILE__) . '/payroll_attendance_lib.php');

if(!function_exists('cis_transport_normalize_staff_list'))
{
function cis_transport_normalize_staff_list($raw)
{
	$tokens=preg_split('/[\s,]+/', (string)$raw, -1, PREG_SPLIT_NO_EMPTY);
	return implode(',', array_values(array_unique($tokens)));
}
}

if($_SERVER['REQUEST_METHOD']=='POST')
{
$form_reset=$_POST['form_reset'];
// Leave & Permission Lock: the dates / employees posted AND the stored rows being replaced or deleted decide; a locked payroll period (or a lock / period that cannot be verified) refuses the change
require_once(dirname(__FILE__) . '/leave_lock_lib.php');
$plock=cis_plock_guard_transport($GLOBALS["__CIS_MYSQLI"]);
$plock_blocked=!$plock['ok'];
if($plock_blocked)
{
     $report=cis_plock_alert($plock['message']);
     cis_plock_log_blocked('staff attendance transport',$plock);
}
if($_SESSION['check_form_submit']!=$form_reset && !$plock_blocked)
{
$_SESSION['check_form_submit']=$form_reset;
if($_POST['Submit']=='Update')
{

$staff_tran_id=$_POST['staff_tran_id'];
	$transport_number=$_POST['transport_number'];
	$attendance_date=$_POST['attendance_date'];
	$arrival_time=$_POST['arrival_time'];
	$arrival_driver=$_POST['arrival_driver'];
	$arrival_staff=$_POST['arrival_staff'];
	$departure_time=$_POST['departure_time'];
	$departure_driver=$_POST['departure_driver'];
	$departure_staff=$_POST['departure_staff'];

	if($attendance_date)
	{
	$attendance_date=date('Y-m-d',strtotime($attendance_date));
	$db_link=$GLOBALS["__CIS_MYSQLI"];
	if(!is_array($transport_number)) $transport_number=array();
	$save_errors=array();
	$dup_warnings=array();
	$arrival_clean=array();
	$departure_clean=array();
	for($i=0;$i<sizeof($transport_number);$i++)
	{
	$arrival_clean[$i]=cis_transport_normalize_staff_list($arrival_staff[$i]);
	$departure_clean[$i]=cis_transport_normalize_staff_list($departure_staff[$i]);
	}

	// Warn (do not change anything) when the same staff id is listed in more than one vehicle for this date: Attendance uses the
	// first matching row, so the other vehicle's time would silently be ignored.
	foreach(array('Arrival'=>$arrival_clean,'Departure'=>$departure_clean) as $leg=>$leg_lists)
	{
		$staff_vehicles=array();
		for($i=0;$i<sizeof($transport_number);$i++)
		{
			foreach(explode(',',$leg_lists[$i]) as $dup_sid)
			{
				if($dup_sid==='') continue;
				$staff_vehicles[$dup_sid][$transport_number[$i]]=1;
			}
		}
		foreach($staff_vehicles as $dup_sid=>$dup_vehicles)
		{
			if(count($dup_vehicles)>1)
			$dup_warnings[]='Staff '.$dup_sid.' is listed under '.$leg.' in more than one vehicle on '.date('d-m-Y',strtotime($attendance_date)).': '.implode(', ',array_keys($dup_vehicles)).'. Attendance uses only one of them.';
		}
	}

	$sync_staff=array();
	for($i=0;$i<sizeof($transport_number);$i++)
	{
	$e_tn=mysqli_real_escape_string($db_link,(string)$transport_number[$i]);
	$e_at=mysqli_real_escape_string($db_link,(string)$arrival_time[$i]);
	$e_ad=mysqli_real_escape_string($db_link,(string)$arrival_driver[$i]);
	$e_as=mysqli_real_escape_string($db_link,$arrival_clean[$i]);
	$e_dt=mysqli_real_escape_string($db_link,(string)$departure_time[$i]);
	$e_dd=mysqli_real_escape_string($db_link,(string)$departure_driver[$i]);
	$e_ds=mysqli_real_escape_string($db_link,$departure_clean[$i]);
	// Staff whose transport time or assignment changes with this save (read BEFORE the row is written): their attendance must be recalculated.
	$old_row=array();
	if($staff_tran_id[$i]!='')
	{
		try { $old_row=mysqli_fetch_assoc(mysqli_query($db_link,"SELECT arrival_time, arrival_staff, departure_time, departure_staff, del FROM staff_att_transport_tb WHERE id='".mysqli_real_escape_string($db_link,(string)$staff_tran_id[$i])."'")); } catch(mysqli_sql_exception $old_exception) { $old_row=array(); }
		if(!is_array($old_row)) $old_row=array();
	}
	if($staff_tran_id[$i]=='')
	{
	$sql_insert="INSERT INTO staff_att_transport_tb(attendance_date, transport_number,  arrival_time, arrival_driver,  arrival_staff, departure_time, departure_driver, departure_staff, created_dt, created_ip, created_by) VALUES ('$attendance_date', '$e_tn',    '$e_at', '$e_ad', '$e_as', '$e_dt','$e_dd','$e_ds', '$a_user_dt', '$a_user_ip', '$a_username' )";
	}
	else
	{
	$sql_insert="UPDATE staff_att_transport_tb SET
	arrival_time='$e_at',
	arrival_driver='$e_ad',
	arrival_staff='$e_as',
	departure_time='$e_dt',
	departure_driver='$e_dd',
	departure_staff='$e_ds',
	del=1,
	updated_dt='$a_user_dt',
	updated_ip='$a_user_ip',
	updated_by='$a_username'
	WHERE
	id='".mysqli_real_escape_string($db_link,(string)$staff_tran_id[$i])."'";
	}
	// Every vehicle is tracked on its own: an earlier failure can no longer be hidden by a later successful save.
	try
	{
		$row_saved=mysqli_query($db_link, $sql_insert);
		if(!$row_saved) $save_errors[]=$transport_number[$i].': '.mysqli_error($db_link);
		else
		{
			foreach(array(array('arrival_time','arrival_staff',(string)$arrival_time[$i],$arrival_clean[$i]),array('departure_time','departure_staff',(string)$departure_time[$i],$departure_clean[$i])) as $leg)
			{
				$old_t=isset($old_row[$leg[0]]) && $old_row['del']==1 ? substr((string)$old_row[$leg[0]],0,5) : '';
				$old_s=isset($old_row[$leg[1]]) && $old_row['del']==1 ? array_filter(explode(',',cis_transport_normalize_staff_list($old_row[$leg[1]])),'strlen') : array();
				$new_t=substr((string)$leg[2],0,5);
				$new_s=array_filter(explode(',',$leg[3]),'strlen');
				if($old_t!=$new_t) $changed=array_merge($old_s,$new_s);   // time changed: everybody on the vehicle
				else $changed=array_merge(array_diff($old_s,$new_s),array_diff($new_s,$old_s));                         // same time: only staff added/removed
				$sync_staff=array_merge($sync_staff,$changed);
			}
		}
	}
	catch(mysqli_sql_exception $save_exception)
	{
		$save_errors[]=$transport_number[$i].': '.$save_exception->getMessage();
	}
	}
	// Recalculate the stored payroll attendance (staff_payroll_tb) of the affected staff for this date's payroll month. The transport rows are already
	// saved; a failure here is reported but never undoes or blocks that save (the Staff Portal reads the transport time live).
	$sync_note='';
	if(sizeof($sync_staff)>0)
	{
		$sync=cis_transport_refresh_payroll_snapshot($attendance_date,$sync_staff);
		if(sizeof($sync['errors'])>0)
		$sync_note='<div class="alert alert-warning fade in"><strong>Warning!</strong> Transport time saved, but the payroll attendance could not be recalculated for: '.htmlspecialchars(implode(', ',array_keys($sync['errors'])),ENT_QUOTES).'. Please regenerate payroll attendance for them.</div>';
		else if(sizeof($sync['refreshed'])>0)
		$sync_note='<div class="alert alert-info fade in">Payroll attendance recalculated for: '.htmlspecialchars(implode(', ',$sync['refreshed']),ENT_QUOTES).'.</div>';
	}
	if(sizeof($save_errors)==0)
	{
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Updated...</div>';
	$log_object=array($url_ref,'Update','Successful',$update_log_details,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
	insert_log($log_object);
	}
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Not saved for: '.htmlspecialchars(implode(' | ',$save_errors),ENT_QUOTES).'. Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Update','Unsuccessful',addslashes(implode(' | ',$save_errors)),$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
	$report.=$sync_note;
	if(sizeof($dup_warnings)>0)
	$report.='<div class="alert alert-warning fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Warning!</strong> '.htmlspecialchars(implode(' ',$dup_warnings),ENT_QUOTES).'</div>';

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

$current_date=date('Y-m-d');
$from_date=date('Y-m-d',strtotime(" -3 month "));
/*$sql_academic="SELECT DISTINCT(academic_date) FROM calendar_tb where del=1 AND academic_date>='$from_date' AND academic_date<='$current_date' ORDER BY academic_date ASC";
$holiday_list='';
$result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
while(($row_academic=mysqli_fetch_array($result_academic))!=false)
{
	$adt=$row_academic[0];
  $holiday_list.="'".date('d-m-Y',strtotime($adt))."', ";
}
if($holiday_list)
$holiday_list=", datesDisabled: [".substr($holiday_list,0,-2)."]";*/

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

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

                  <div class="col-lg-8"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



          <div class="form-group ">
              <label for="attendance_date" class="control-label col-sm-2">Date <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
<input name="attendance_date" type="text" class="form-control calendar" id="attendance_date"  value="<?PHP echo ($_POST['attendance_date']?$_POST['attendance_date']:''); ?>" onChange="this.form.submit()" />
              </div>
          </div>
		  <p class="text-danger">Note:  Time - 24:00 Hrs Format </p>
		      <select  class="form-control" name="staff_category[]" id="staff_category" multiple="multiple" onchange="call_staff_id()" style="display:none">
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

        $staff_name_list_detail.="<span  class='btn_result' id='st_$staff_id'   onclick='fill_staff_id(\"$staff_id\")'>$staff_id - ".stripslashes($staff_name)." ".stripslashes($staff_initial)." </span><br>";
        }
        if($staff_id_list)
        $staff_id_list=substr($staff_id_list,0,-1);

        $job_category_inputs.='<input type="hidden" name="'.$job_category.'" id="'.$job_category.'" value="'.$staff_id_list.'"/>';
      }
        }
         ?>
      </select>



        <?PHP
    $driver_list='';

        $sql_staff_driver="Select A.staff_id, A.staff_name, A.staff_initial from staff_profile_tb  AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00')  AND B.is_academic=1 AND (B.to_date='0000-00-00' OR B.to_date>DATE(NOW())) AND B.department='21' AND B.designation='78'   ORDER BY A.staff_id ASC ";
        $result_staff_driver=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff_driver);

        $driver_details=array();
        while(($rows_staff_driver=mysqli_fetch_array($result_staff_driver))!=false)
        {
        $staff_id=$rows_staff_driver[0];
        $staff_name=$rows_staff_driver[1];
        $staff_initial=$rows_staff_driver[2];
        $driver_details[$staff_id]=$staff_id." - ".stripslashes($staff_name)." ".stripslashes($staff_initial);
        $driver_list.="<option value='".$staff_id."'  >$staff_id - ".stripslashes($staff_name)." ".stripslashes($staff_initial)." </option>";
        }

    $attendance_date=$_POST['attendance_date'];

    if($attendance_date )
    {

			$year_color=array("AEAEAE","D0D0D0","F4F4F4","8A8A8A","AEAEAE","D0D0D0","F4F4F4");
			$final_attendance_details='';

      			if(strtotime($attendance_date)<=strtotime(date('d-m-Y')))
      			{
      			$attendance_date=date('Y-m-d',strtotime($attendance_date));
      			$sql_academic="SELECT * FROM calendar_tb where  academic_date='$attendance_date' AND del=1"; 
      			$result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_academic);
      			if(mysqli_num_rows($result_academic)>0)
      			{
      			    $row_academic=mysqli_fetch_array($result_academic);
      			    $academic_events=$row_academic['academic_events'];
      	        $comments=$row_academic['comments'];
 

      			 if($academic_events!='Holiday-Weekly' && $academic_events!='Holiday-Public' && $academic_events!='Holiday-Local' && $academic_events!='Holiday-Govt' && $academic_events!='Holiday-Mgmt' && $academic_events!='Holiday-Exam' && $academic_events!='Holiday-Study')
      			 {
      			 $att_counter=0;
      			  $final_class_wise_details_body='<table  border="0" cellpadding="5" cellspacing="0" width="100%">';


      			  $sql_section1='SELECT * FROM transport_tb  WHERE  del=1  ORDER BY transport_number ASC';
      			 $result_section1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section1);
				 $counter=0;
      			 while(($row_section1=mysqli_fetch_array($result_section1))!=false)
      			 {
      						$c_id=$row_section1['id'];
      						$ref_transport_number=$row_section1['transport_number'];
      						$ref_transport_number=stripslashes($ref_transport_number);



      	$final_class_wise_details_body.='<tr><td   colspan="2" height="30" bgcolor="'.$year_color[$counter].'" ><strong>'.$ref_transport_number.'<input type="hidden" name="transport_number[]" value="'.$ref_transport_number.'" /></strong>
      	</td> </tr>
		<tr><td width="50%" bgcolor="#F3F3F3"><strong>Arrival</strong></td><td width="50%"  bgcolor="#F3F3F3"><strong>Departure</strong></td></tr>';
$sql_section="SELECT * FROM staff_att_transport_tb  WHERE  del=1 AND transport_number ='".$ref_transport_number."' AND attendance_date='".$attendance_date."'";
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
if($result_section)
{
$row_section=mysqli_fetch_array($result_section);
$staff_tran_id=$row_section['id'];
$arrival_time=$row_section['arrival_time'];
$arrival_driver = $row_section['arrival_driver'];
$arrival_staff = $row_section['arrival_staff'];
$departure_time=$row_section['departure_time'];
$departure_driver = $row_section['departure_driver'];
$departure_staff = $row_section['departure_staff'];


if($arrival_time!='' && $arrival_time!='00:00:00')
$arrival_time=date('H:i',strtotime($arrival_time));
else
$arrival_time='';
if($departure_time!='' && $departure_time!='00:00:00')
$departure_time=date('H:i',strtotime($departure_time));
else
$departure_time='';

$driver_list_arrive='';
$driver_list_departure='';
foreach($driver_details as $did => $dname)
{

if($arrival_driver==$did)
$driver_list_arrive.='<option value="'.$did.'" selected>'.$dname.'</option>';
else
$driver_list_arrive.='<option value="'.$did.'">'.$dname.'</option>';

if($departure_driver==$did)
$driver_list_departure.='<option value="'.$did.'" selected>'.$dname.'</option>';
else
$driver_list_departure.='<option value="'.$did.'">'.$dname.'</option>';
}

      	$final_class_wise_details_body.='<tr><td>
<table><tr height="30px"><td width="100px"  >Time : </td><td  nowrap="nowrap"> <input name="arrival_time[]" class="dtime form-control" id="arrival_time[]" placeholder="HH:MM" onchange="validateInTime(0)" maxlength="5" type="text"  value="'.$arrival_time.'" /> </td></tr>
<tr><td  >Driver : </td> <td> <select class="form-control"  name="arrival_driver[]"  ><option value="">-Select-</option>'.$driver_list_arrive.'</select></td></tr>
<tr><td  valign="top">Staff : </td> <td><textarea name="arrival_staff[]" class="form-control" cols="8" rows="5"   >'.$arrival_staff.'</textarea></td></tr>
 </table></td>
 <td><table><tr height="30px"><td width="100px"  >Time : </td><td  nowrap="nowrap"> <input name="departure_time[]" class="dtime form-control" id="departure_time[]" placeholder="HH:MM" onchange="validateInTime(0)" maxlength="5" type="text" value="'.$departure_time.'" /> </td></tr>
<tr><td  >Driver : </td> <td><select class="form-control"  name="departure_driver[]"  ><option value="">-Select-</option>'.$driver_list_departure.'</select></td></tr>
<tr><td  valign="top">Staff : </td> <td><textarea name="departure_staff[]" class="form-control" cols="8" rows="5"   >'.$departure_staff.'</textarea><input type="hidden" name="staff_tran_id[]" value="'.$staff_tran_id.'" />
 </td></tr> </table>
</td></tr>';

      		}else{
			 	$final_class_wise_details_body.='<tr><td>
<table><tr height="30px"><td width="100px"  >Time : </td><td nowrap="nowrap"> <input name="arrival_time[]" class="dtime form-control" id="arrival_time[]" placeholder="HH:MM" onchange="validateInTime(0)" maxlength="5" type="text" /> </td></tr>
<tr><td  >Driver : </td> <td> <select class="form-control"  name="arrival_driver[]"  ><option value="">-Select-</option>'.$driver_list.'</select></td></tr>
<tr><td  valign="top">Staff : </td> <td><textarea name="arrival_staff[]" class="form-control" cols="8" rows="5"   ></textarea></td></tr>
 </table></td>
 <td><table><tr height="30px"><td width="100px"  >Time : </td><td  nowrap="nowrap"> <input name="departure_time[]" class="dtime form-control" id="departure_time[]" placeholder="HH:MM" onchange="validateInTime(0)" maxlength="5" type="text" />  </td></tr>
<tr><td  >Driver : </td> <td> <select class="form-control" name="departure_driver[]"  ><option value="">-Select-</option>'.$driver_list.'</select></td></tr>
<tr><td valign="top" >Staff : </td> <td><textarea name="departure_staff[]" class="form-control" cols="8" rows="5"   ></textarea><input type="hidden" name="staff_tran_id[]" value="" /></td></tr></table>
</td></tr>';

			}

$counter++;
      	       }

$final_class_wise_details_body.='</table>';

      			 }
      			   else
      			{
      			if(trim($comments))$comments='- '.$comments;
      			$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong>Selected date  is $academic_events $comments...</div>';
      			}

      			 }
      			else
      			{
      			$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong>Selected date  is not added in academic calendar...</div>';
      			}
      			 }
      			else
      			{
      			$report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong>Selected date  is greater than current date...</div>';
      			}


      ?>



			<div class="form-group "><div class="col-sm-10">

				 <?PHP echo $final_class_wise_details_body; ?> </div>
    </div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Update">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
<?PHP  } ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>

		<div class="col-sm-4 student_container">
         <section class="panel">
         <header class="panel-heading">
         Staff List
         </header>
		 <div class="form-group "><div class="col-sm-12">	<p class="text-danger">Note: Select Staff Name from Staff List and copy and paste in the Arrival and Departure Staff </p><br>

		   <textarea name="staff_id" cols="50" rows="4" id="staff_id" class="form-control" required></textarea></div></div>
           <div class="panel-body">
             <div class="form-group">
             <div class="col-sm-12" id="sResult_pane">
     <?PHP echo $staff_name_list_detail; ?>
       </div>
       </div>
       </div>
     </div>   </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>


<?PHP echo $input_reference_details ?>

   <?PHP   echo $basic_js_details_array['basic']. $basic_js_details_array['date_picker']; ?>
   <script src="staff_calendar.js" type="text/javascript"></script>
<script>
$( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, startDate: '<?PHP echo date('d-m-Y', strtotime($from_date)); ?>', endDate:"<?PHP echo date('d-m-Y', strtotime($current_date)); ?>" <?PHP echo $holiday_list ?>  });


function trimNumber(s) {
  while (s.substr(0,1) == '0' && s.length>1) { s = s.substr(1,9999); }
  return s;
}


function in_array (needle, haystack, argStrict) {
  var key = '',
    strict = !! argStrict;
  if (strict) {
    for (key in haystack) {
      if (haystack[key] === needle) {
        return true;
      }
    }
  } else {
    for (key in haystack) {
      if (haystack[key] == needle) {
        return true;
      }
    }
  }
  return false;
}
</script>
  </body>
</html>
