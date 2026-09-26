<?PHP
session_start();
if (!$_SESSION['empusername_login']) {
	header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$final_result[0] = 0; 
	$flag = $_GET['flag'];
	if ($flag == 1) {
		$edate = $_GET['edate'];
		if ($edate && is_numeric($edate)) {
			$e_date = date('Y-m-d', $edate);

			$sql_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Type"  AND del!=0 ORDER BY category_order ASC');
			$event_type_list = '';
			$event_type_array = array();
			while (($row_section = mysqli_fetch_array($sql_section)) != false) {
				$s_id = $row_section['id'];
				$category_name = $row_section['category_name'];
				$category_sname = $row_section['category_sname'];
				$event_type_array[$s_id] = $category_name;
				$event_type_list .= "<option value='$s_id'>" . stripslashes($category_name) . "</option>";
			}
			$sql_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Location"  AND del!=0 ORDER BY category_order ASC');
			$event_location_list = '';
			$event_location_array = array();
			while (($row_section = mysqli_fetch_array($sql_section)) != false) {
				$s_id = $row_section['id'];
				$category_name = $row_section['category_name'];
				$category_sname = $row_section['category_sname'];
				$event_location_array[$s_id] = $category_name;
				$event_location_list .= "<option value='$s_id'>" . stripslashes($category_name) . "</option>";
			}

			$sql_section = 'SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY name ASC';
			$result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			$dept_type_list = '';
			$dept_type_array = array();
			while (($row_section = mysqli_fetch_array($result_section)) != false) {
				$s_id = $row_section['id'];
				$category_name = $row_section['name'];
				$category_name = stripslashes($category_name);
				$dept_type_array[$s_id] = $category_name;
				$dept_type_list .= "<option value='$s_id' >" . $category_name . "</option>";
			}
			$sql_section = 'SELECT * FROM  t_client_master WHERE del=1  ORDER BY client_name ASC';
			$result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			$event_cat_list = '';
			$event_cat_array = array();
			while (($row_section = mysqli_fetch_array($result_section)) != false) {
				$c_id = $row_section['id'];
				$category_name = $row_section['client_name'];
				$category_name = stripslashes($category_name);
				$event_cat_array[$c_id] = $category_name;
				$event_cat_list .= " <option $bgcolor value='$c_id' >$category_name</option>";
			}
			$final_content = '<div class="form-group ">
 <div class="col-sm-6">
 <h4> Date: ' . date('d M Y', strtotime($e_date)) . '</h4>
  </div>
 <div class="col-sm-6 text-right"> <a href="#" onclick="callBack()" class="btn btn-sm btn-default"><i class="icon-arrow-left"></i> Back</a> </div>
 </div>
 
 <div class="form-group ">
<div class="col-sm-12">
<input type="hidden" name="ref_event_date" id="ref_event_date" value="' . strtotime($e_date) . '" />
<input type="hidden"  id="revent_dt" value="' . date('d-m-Y', strtotime($e_date)) . ' 00:00" />
<table cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
<tr>
<td width="5%" height="15" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Event ID</td>
<td width="15%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Category</td>
<td width="25%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Title</td>
<td width="15%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Event Type</td>
<td width="15%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Department</td>
<td width="10%" valign="middle" align="center" bgcolor="#DDDDDD">From Time</td>
<td width="10%" valign="middle" align="center" bgcolor="#DDDDDD">To Time</td>
<td width="5%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Description </td>
<td width="5%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD"> </td>
</tr> 
 ';

			$sql_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  tv_academic_event  WHERE   del=1 AND DATE(from_date)<="' . $e_date . '" AND DATE(to_date)>="' . $e_date . '" ORDER BY event_id ASC');
			if (mysqli_num_rows($sql_section) > 0) {
				$counter = 0;
				while (($row_group = mysqli_fetch_array($sql_section)) != false) {
					$g_id = $row_group['id'];
					$g_event_id = $row_group['event_id'];
					$g_title = $row_group['title'];
					$g_from_date = $row_group['from_date'];
					$g_to_date = $row_group['to_date'];
					$g_e_type = $row_group['e_type'];
					$g_e_category = $row_group['e_category'];
					$g_e_department = $row_group['e_department'];
					$g_e_description = $row_group['e_description'];

					$g_e_icampus = $row_group['e_icampus'];
					$g_e_ilocation = $row_group['e_ilocation'];
					$g_e_ocampus = $row_group['e_ocampus'];
					$g_e_olocation = $row_group['e_olocation'];
					$g_e_towner = $row_group['e_towner'];
					$g_e_task = $row_group['e_task'];
					$g_e_status = $row_group['e_status'];



					$g_e_description = stripslashes($g_e_description);
					$g_e_olocation = stripslashes($g_e_olocation);





					$event_cate_str = '';
					foreach ($event_cat_array as $cid => $cname) {
						if ($cid == $g_e_category)
							$event_cate_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
						else
							$event_cate_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}
					$event_type_str = '';
					foreach ($event_type_array as $cid => $cname) {
						if ($cid == $g_e_type)
							$event_type_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
						else
							$event_type_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}
					$g_e_department_list = explode(',', $g_e_department);
					$dept_type_str = '';
					foreach ($dept_type_array as $cid => $cname) {
						if (in_array($cid, $g_e_department_list) == true)
							$dept_type_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
						else
							$dept_type_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}
					$event_location_str = '';
					foreach ($event_location_array as $cid => $cname) {
						if ($cid == $g_e_ilocation)
							$event_location_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
						else
							$event_location_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}
					$st_list=getDeptStaff($g_e_department_list);
					$event_staff_str = '';
					foreach ($st_list['array'] as $cid => $cname) {
						if ($cid == $g_e_towner)
							$event_staff_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
						else
							$event_staff_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}


					if ($g_from_date && $g_from_date !='0000-00-00 00:00:00')
						$g_from_date = date('d-m-Y H:i', strtotime($g_from_date));
					else
						$g_from_date = '';
					if ($g_to_date && $g_to_date !='0000-00-00 00:00:00')
						$g_to_date = date('d-m-Y H:i', strtotime($g_to_date));
					else
						$g_to_date = '';

					$final_content .= '<tr '.($g_e_status==1?'style="background:#c7ffdb;"':'').'>
					<td height="30" valign="middle" nowrap="nowrap" rowspan="2">' . $g_event_id . '</td>
					<td rowspan="2" valign="middle" nowrap="nowrap"><select name="event_category[]" id="event_category_' . $counter . '"   class="form-control" ><option value="">--Category--</option>' . $event_cate_str . '</select></td>
					
					<td valign="middle" nowrap="nowrap"> 
					<input type="hidden" name="event_id[]" id="event_id_' . $counter . '" value="' . $g_event_id . '" /> 
					<input type="hidden" name="ge_id[]" id="ge_id_' . $counter . '" value="' . $g_id . '" /> 
					<input name="event_title[]" id="event_title_' . $counter . '" class="form-control" type="text" value="' . $g_title . '" autocomplete="off"/></td>
					<td valign="middle" nowrap="nowrap"><select name="event_type[]" id="event_type_' . $counter . '"   class="form-control" ><option value="">--Type--</option>' . $event_type_str . '</select></td>
					<td valign="middle" nowrap="nowrap"><select name="dept_type_' . $counter . '[]" id="dept_type_' . $counter . '" onchange="getStaffList(' . $counter . ')" multiple class="multiple_check form-control" > ' . $dept_type_str . '</select></td>
					<td valign="middle" nowrap="nowrap"> 
					<input name="from_date[]" id="from_date_' . $counter . '" class="form-control dtcalendar" type="text" maxlength="16" placeholder="dd-mm-yyyy HH:MM"  value="' . $g_from_date . '" autocomplete="off" /></td>
					<td valign="middle" nowrap="nowrap">
					<input name="to_date[]" id="to_date_' . $counter . '" class="form-control dtcalendar" type="text" maxlength="16" placeholder="dd-mm-yyyy HH:MM"  value="' . $g_to_date . '" autocomplete="off" /></td> 
					<td rowspan="2">
					<a data-toggle="modal" href="#myModal2"  style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails(' . $counter . ')">Details</a>
					<textarea name="event_decription[]" id="event_decription_' . $counter . '" style="display:none;">' . $g_e_description . '</textarea></td>
					<td rowspan="2">';
					if($g_e_status!=1)
						$final_content .= '<button class="btn btn-sm btn-danger" name="delete" type="submit" value="' . $g_id . '"  > Del </button> ';
					else
						$final_content .= '<span class="text-danger"  > Approved data should not change</span> ';
					
						$final_content .= '</td>
					</tr>
					<tr '.($g_e_status==1?'style="background:#c7ffdb;"':'').'>
					<td colspan="5" class="no-padding">
					<table cellpadding="3" cellspacing="0"  class="no-margin table table-bordered">
					<tr '.($g_e_status==1?'style="background:#c7ffdb;"':'').'>
					<td><label><input type="checkbox" name="e_icampus[' . $counter . ']" value="1" ' . ($g_e_icampus == 1 ? 'checked' : '') . ' > In </label></td>
					<td><select name="e_ilocation[]" id="e_ilocation_' . $counter . '"   class="form-control" ><option value="">--Location--</option> ' . $event_location_str . ' </select></td>
					<td><label><input type="checkbox" name="e_ocampus[' . $counter . ']" value="1" ' . ($g_e_ocampus == 1 ? 'checked' : '') . ' > Out </label></td>
					<td><input name="e_olocation[]" id="e_olocation_' . $counter . '" type="text"  class="form-control" value="' . $g_e_olocation . '" /></td>
					<td><label><input type="checkbox" name="e_task[' . $counter . ']" value="1" ' . ($g_e_task == 1 ? 'checked' : '') . ' >
					<input type="hidden" name="hd_e_task[' . $counter . ']" value="'.($g_e_task+0). '" /> Create Task </label></td>
					<td id="towner_con_' . $counter . '"><select name="e_towner[]" id="e_towner_' . $counter . '"  style="width:180px;"  class="form-control" ><option value="">--Task Owner--</option>'.$event_staff_str.'</select></td>
					</tr>
					</table>
					</td>
					</tr>';

									$counter++;
								}
							} else {
								$event_id = date('ymd', strtotime($e_date)) . '01';
								$final_content .= '<tr>
						<td height="30" valign="middle" nowrap="nowrap" rowspan="2">' . $event_id . '</td>
						<td valign="middle" nowrap="nowrap" rowspan="2"><select name="event_category[]" id="event_category_0"   class="form-control" ><option value="">--Category--</option>' . $event_cat_list . '</select></td>
						<td valign="middle" nowrap="nowrap"> 
					<input type="hidden" name="event_id[]" id="event_id_0" value="' . $event_id . '" /> 
						<input name="event_title[]" id="event_title_0" class="form-control" type="text" autocomplete="off" /></td>
						<td valign="middle" nowrap="nowrap"><select name="event_type[]" id="event_type_0"   class="form-control" ><option value="">--Type--</option>' . $event_type_list . '</select></td>
						<td valign="middle" nowrap="nowrap"><select name="dept_type_0[]" id="dept_type_0" onchange="getStaffList(0)" multiple class="multiple_check form-control" > ' . $dept_type_list . '</select></td>
						<td valign="middle" nowrap="nowrap"> 
						<input name="from_date[]" id="from_date_0" class="form-control dtcalendar" type="text" maxlength="16" placeholder="dd-mm-yyyy HH:MM" value="' . date('d-m-Y', strtotime($e_date)) . ' 09:00" autocomplete="off" /></td>
						<td valign="middle" nowrap="nowrap">
					<input name="to_date[]" id="to_date_0" class="form-control dtcalendar" type="text" maxlength="16" placeholder="dd-mm-yyyy HH:MM" value="' . date('d-m-Y', strtotime($e_date)) . ' 17:00" autocomplete="off" /></td> 
						<td rowspan="2">
					<a data-toggle="modal" href="#myModal2"  style="color:#0000CC; text-decoration:underline;" onclick="call_subtaskdetails(0)">Details</a>
					<textarea name="event_decription[]" id="event_decription_0" style="display:none;"></textarea></td>
					<td rowspan="2"></td>
						</tr>
						<tr>
						<td colspan="5" class="no-padding">
					<table cellpadding="3" cellspacing="0"  class="no-margin table table-bordered">
					<tr>
					<td><label><input type="checkbox" name="e_icampus[0]" value="1"> In </label></td>
					<td><select name="e_ilocation[]" id="e_ilocation_0"   class="form-control" ><option value="">--Location--</option> ' . $event_location_list . '</select></td>
					<td><label><input type="checkbox" name="e_ocampus[0]" value="1"> Out </label></td>
					<td><input name="e_olocation[]" id="e_olocation_0" type="text"  class="form-control" /></td>
					<td><label><input type="checkbox" name="e_task[0]" value="1"> Create Task </label></td>
					<td id="towner_con_0"><select name="e_towner[]" id="e_towner_0"   style="width:180px;" class="form-control" ><option value="">--Task Owner--</option> </select></td>
					</tr>
					</table>
					</td>
						</tr>';
							}

							$final_content .= ' 
				</table>
					<input type="hidden" name="f_event_dt" id="f_event_dt" value="' . date('ymd', strtotime($e_date)) . '" /> 
				</div>

					<div class="col-sm-12 text-right">
					<input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_addRow()" title="Add Row" value="+" type="button"> 
					</div>
					</div>

				<div class="form-group ">
					<div class="col-sm-offset-2 col-sm-10 padding-tb15">
								<button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button> 
								<input type="hidden" name="form_reset" value="' . date('His') . rand(0000, 1111) . '" />
						
						&nbsp; &nbsp; 
								<button class="btn btn-lg btn-info" name="btn" type="btn" value="Cancel" onclick="callBack()" > Cancel </button> 
							
					</div>  </div> 

					';
			$final_result[0] = 1;
			$final_result[1] = $final_content;
		}
	} else if($flag==2){
		$dpt_list=$_POST['dept'];
		$staff_details=getDeptStaff($dpt_list);


		$final_result[0] = 1;
		$final_result[1] = $staff_details['list']; 

	} 

echo json_encode($final_result);
function getDeptStaff($dpt_list){ 
	$staff_id_array=array();
	$staff_id_str='';

	$dept_search='';
	foreach($dpt_list as $dept_id){
			$dept_id=trim($dept_id);
			if($dept_id){
					$dept_search.=" department='$dept_id' OR";
			}  
		}
			$to_dtstr=date('Y-m-d');
			if($dept_search){
					$dept_search=" AND (".substr($dept_search,0,-2).")";
					
					$sql_stf=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(staff_id) FROM staff_designation_tb WHERE del=1 AND from_date<='$to_dtstr' AND 
					(to_date>='$to_dtstr' OR  to_date='0000-00-00') $dept_search ORDER BY from_date DESC");
					while(($row_stf=mysqli_fetch_array($sql_stf))!=false)
					{
							$staff_id_search.=" id='".$row_stf[0]."' OR";
					}
					if($staff_id_search){
							$staff_id_search=" AND (".substr($staff_id_search,0,-2).")";
							$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, staff_id, staff_title, staff_initial, staff_name FROM  staff_profile_tb WHERE del=1 AND (releaving_date > DATE(NOW()) OR releaving_date="0000-00-00")  '.$staff_id_search.' ORDER BY staff_id ASC');	
							
        			while(($row_staff=mysqli_fetch_array($result_staff))!=false)
							{			 
								$st_id=$row_staff[0];
								$st_name=$row_staff[1].' - '.stripslashes(trim($row_staff[2].' '.$row_staff[3].' '.$row_staff[4]));

								$staff_id_str.="<option value='$st_id'>$st_name</option>";
								$staff_id_array[$st_id]=$st_name;
							}
					} 
			}  
			return array('array' => $staff_id_array, 'list' => $staff_id_str);
		
}