<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');
if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
$search_str=$_GET['search_str'];
if($flag==1)
{
echo searchByStaffId($search_str, 1, '');
}
else if($flag==2)
{
echo searchByStaffId($search_str, 2, '');
}
else if($flag==3)
{
echo searchByStaffId($search_str, 3, '');
}
else if($flag==4)
{
$s_id=$_GET['sid'];
$student_subject_details=staff_profile_details($s_id);
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
else if($flag==5)
{
    $t_number=$_GET['id'];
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
    
    
    $stop_details='<select name="stops[]" id="stops[]"  class="form-control" ><option value="">--Select--</option>';
    $trip_details='<select name="trip[]" id="trip[]"  class="form-control" ><option value="">--Select--</option>';
  $transport_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT *  FROM transport_tb WHERE del=1 AND transport_number='$t_number' ");
             if(mysqli_num_rows($transport_sel)>0)
             { 
                 while(($transport_res=mysqli_fetch_array($transport_sel))!=false)
                 {
                     
                     $stops=$transport_res['stoping_details'];
                     $trip_count=$transport_res['trip_count'];
                     $stops_list=explode(',',$stops);
                     foreach($stops_list as $stpid)
                       {
                           
                         $stop_details.='<option value="'.$stpid.'" >'.$stops_names_arr[$stpid].'</option>';  
                       }
                       $trip_details.='<option value="'.$trip_count.'" >'.$trip_count.'</option>';
                 }
             }
        $stop_details.='</select>';
        $trip_details.='</select>';
        echo $stop_details.'^^^^'.$trip_details;
}

}


function searchByStaffId($search_input, $soption, $student_id)
{
  $sql_sub='';
	$search_input=addslashes($search_input);
  if($soption==2 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!=='')
  {
  $search_input_list.= ' staff_id="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_id ASC, staff_name ASC, staff_initial ASC";
  }
  }
  else if($soption==1 && $search_input)
  {
  $search_input_list= ' AND staff_name LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  else if($soption==3 && $search_input)
  {
  $search_input_list= ' AND job_category LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  $student_subject_details='';
  if($sql_sub)
  {
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $staff_name_details=array();
  $subject_details_array=array();
  $f_fill=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section['id'];
  			$staff_id=$row_section['staff_id'];
  			$staff_title=$row_section['staff_title'];
  			$staff_name=$row_section['staff_name'];
  			$staff_initial=$row_section['staff_initial'];

				if($staff_title)$staff_title.='. ';
  			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial));

        $st_color='';
        if($student_id==$s_id)
        {
        $student_subject_details=staff_profile_details($s_id);
        $st_color=' style="color:#7AB12C;"';
        $f_fill=1;
        }
        else if($f_fill==0 && $student_id==''){
        $student_subject_details=staff_profile_details($s_id);
        $st_color=' style="color:#7AB12C;"';
        $f_fill=1;
        }


        $st_class='filled';
        if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_hostel_tb  WHERE del=1 AND s_id='$s_id' AND stay_type='Hostel' "))>0){
        $st_class='pending';
        if($st_color=='')
        $st_color=' style="color:#C83441;"';
        }



  			$subject_details.='<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result'.($st_class=='pending'?' pending':'').'" '.$st_color.' >'.$staff_id.' - '.$staff_name.'</button>';

    }

  }
  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}


function staff_profile_details($s_id)
{
$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1 and id='$s_id' ";
$result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_search=mysqli_fetch_array($result_stu);
  $st_id=$row_search['id'];
  $staff_id=$row_search['staff_id'];
  $staff_name=$row_search['staff_name'];
  $staff_initial=$row_search['staff_initial'];
  $staff_title=$row_search['staff_title'];
  $att_category=$row_search['att_category'];

  $st_id=stripslashes($st_id);
  $staff_id=stripslashes($staff_id);
  $staff_name=stripslashes($staff_name);
  $staff_initial=stripslashes($staff_initial);
  $staff_title=stripslashes($staff_title);
  if($staff_title)$staff_title.='. ';

  $path1="files/staff_idcard/".$staff_id.".png";
  if(file_exists($path1))
  $student_photo_link="<img src='$path1' width=80 height=100 />";









  ////////////////////////////////Admission //////////////////////////////
  $final_student_profile='  <div class="row"><div class="col-sm-12 student_container2">
'.$hd_input_value.'
<section class="panel">
  <header class="panel-heading">
  Staff
  </header>
  <div class="row col-sm-12">
  <div class="form">
     <div class="col-sm-6">
     <div class="form-group ">
    <label class="control-label col-sm-4">
      Name
    </label>
    <div class="col-sm-7">
       '.trim($staff_title.$staff_name.' '.$staff_initial).'
    </div>
    </div>

    <div class="form-group ">
    <label class="control-label col-sm-4">
      Staff ID<br><br>
    </label>
    <div class="col-sm-7">
      '.$staff_id.'
    </div>
    </div>
    </div>
    <div class="col-sm-6 text-center">
      '.$student_photo_link.'
    </div>
        </div>
  </div>
  </section>
  </div></div>';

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


  ////////////////////////////////Register //////////////////////////////
  $final_student_profile.='<div class="row"><div class="col-sm-12">
  <section class="panel">
  <header class="panel-heading">
  Transport
  </header>
   <div class="panel-body">
  <div class="form">
  <div class="form-group "><div class="col-sm-12">
  <table  id="transportTable" class="table table-bordered">
   <tr bgcolor="#CCCCCC">
       <td width="5%" height="30" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">S.No.</td>
       <td width="15%" nowrap >Enable/Disable </td>
       <td width="15%" nowrap >Bus No </td>
       <td width="15%" nowrap >Stopping</td>
       
       <td width="15%" nowrap >Trip</td>
       <td width="5%" nowrap >Pickup</td>
       <td width="5%" nowrap >Drop</td>
       <td width="20%" nowrap >Discon. </td>
       
       
       
   </tr>
     ';
     
     $dis_check="style='display:none'";
     $staff_trans_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT * FROM staff_transport_setup_tb WHERE del=1 AND staff_id='$st_id'");
     if(mysqli_num_rows($staff_trans_sql)>0)
     {
       $ecounter=0; 
        
        while(($staff_trans_sel=mysqli_fetch_array($staff_trans_sql))!=false)
        {
             $vehicle_no=$staff_trans_sel['bus_no'];
             $trip_no=$staff_trans_sel['trip_no'];
             $stoping_name=$staff_trans_sel['stoping_name'];
             $pickup=$staff_trans_sel['journey_up'];
             $drop=$staff_trans_sel['journey_down'];
             $dis_continue=$staff_trans_sel['journey_discontinue'];
             $stf_id=$staff_trans_sel['id'];
             $en_disable=$staff_trans_sel['enable_disable'];
             $disc_date=$staff_trans_sel['disc_date'];
             
             if($disc_date!="0000-00-00")
             {
                 $disc_date=date("d-m-Y",strtotime($disc_date));
             }
             else
             {
                 $disc_date="";
             }
             
             $p_checked="";
             $d_checked="";
             $disc_checked="";
             if($pickup==1)
             {
                 $p_checked="checked";
             }
             
             if($drop==1)
             {
                 $d_checked="checked";
             }
             
             $dis_check="style='display:none'";
             if($dis_continue==1)
             {
                 $disc_checked="checked";
                 $dis_check="style='display:inline-block'";
             }
             
             
             $ed_check="";
             if($en_disable==1)
             {
               $ed_check="checked";  
             }
             
             $vehicle_str='';
             
             $stop_names_str='';
             $trip_count_str='';
             
             
             
             $transport_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT * FROM transport_tb WHERE del=1 ");
             if(mysqli_num_rows($transport_sel)>0)
             { 
                 while(($transport_res=mysqli_fetch_array($transport_sel))!=false)
                 {
                     $tid=$transport_res['id'];
                     $tnumber=$transport_res['transport_number'];
                     $stops=$transport_res['stoping_details'];
                     $trip_count=$transport_res['trip_count'];
                     $stops_list=explode(',',$stops);
                     $selected="";
                     if($tnumber==$vehicle_no)
                     {
                       $selected="selected"; 
                       foreach($stops_list as $stpid)
                       {
                           $sel="";
                           if($stoping_name==$stpid)
                           {
                              $sel="selected"; 
                           }
                         $stop_names_str.='<option value="'.$stpid.'" '.$sel.'>'.$stops_names_arr[$stpid].'</option>';  
                       }
                       $t_sel="";
                       if($trip_count==$trip_no)
                       {
                           $t_sel="selected";
                       }
                       
                       $trip_count_str.='<option value="'.$trip_count.'" '.$t_sel.'>'.$trip_count.'</option>';
                     }
                     
                     $vehicle_str.='<option value="'.$tnumber.'" '.$selected.'>'.$tnumber.'</option>';
                 }
                 
                 $row_feepay_delete='';
                     if($vehicle_no)
                     {
                         $row_feepay_delete='	<a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$stf_id.'\'"><i class="icon-trash " ></i></a> ';
                     }
                     
                  $final_student_profile.='
                  <tr>
                  <td height="30" valign="middle" nowrap="nowrap">'.($ecounter+1).'</td>
                  <td>
                    <input type="checkbox" name="enable_disable['.$ecounter.']" id="enable_disable_'.$ecounter.'" class="form-control isacademic" value="1" '.$ed_check.' onclick="callIsAcademic(this.id)">
                    </td>
                    <td><input type="hidden" name="t_id[]" value="'.$stf_id.'">
                        <select name="vehicle_no[]" id="vehicle_no[]" class="form-control"  onchange="callStopsTrip('.$ecounter.',this.value)">
                        <option value="">--Select--</option>
                        '.$vehicle_str.'
                        </select>
                    </td>
                    <td id="stops_span_'.$ecounter.'">
                        <select name="stops[]" id="stops[]" class="form-control"  >
                        <option value="">--Select--</option>
                        '.$stop_names_str.'
                        </select>
                    </td>
                    <td id="trip_span_'.$ecounter.'">
                        <select name="trip[]" id="trip[]" class="form-control"  >
                        <option value="">--Select--</option>
                        '.$trip_count_str.'
                        </select>
                    </td>
                    <td>
                    <input type="checkbox" name="pickup[]" value="1" '.$p_checked.'>
                    </td>
                    <td>
                    <input type="checkbox" name="drop[]" value="1" '.$d_checked.'>
                    </td>
                    <td>
                    <input type="checkbox" name="discontinue[]" id="discontinue_'.$ecounter.'" value="1" '.$disc_checked.' onclick="discontineCheck(this.id)">
                    <input name="disc_date[]" type="text" class="calendar form-control " id="disc_date_'.$ecounter.'"    value="'.$disc_date.'"  '.$dis_check.'   />
                    </td>
                    
                    
                    
                  </tr>
                  
                   ';
             } 
             $ecounter++;
        }//while block ending
     }
     else
     {
         $vehicle_str='';
         $transport_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT transport_number  FROM transport_tb WHERE del=1 ");
             if(mysqli_num_rows($transport_sel)>0)
             { 
                 while(($transport_res=mysqli_fetch_array($transport_sel))!=false)
                 {
                     
                     $tnumber=$transport_res['transport_number'];
                     $vehicle_str.='<option value="'.$tnumber.'" >'.$tnumber.'</option>';
                 }
             }
        $final_student_profile.='
                  <tr>
                  <td height="30" valign="middle" nowrap="nowrap">1</td>
                  <td>
                    <input type="checkbox" name="enable_disable[0]" id=enable_disable_0" class="form-control isacademic" value="1" onclick="callIsAcademic(this.id)">
                    </td>
                    <td><input type="hidden" name="t_id" value="'.$stf_id.'">
                        <select name="vehicle_no[]" id="vehicle_no[]" class="form-control"  onchange="callStopsTrip(0,this.value)">
                        <option value="">--Select--</option>
                        '.$vehicle_str.'
                        </select>
                    </td>
                    <td id="stops_span_0">
                        <select name="stops[]" id="stops[]" class="form-control"  >
                        <option value="">--Select--</option>
                        
                        </select>
                    </td>
                    <td id="trip_span_0">
                        <select name="trip[]" id="trip[]" class="form-control"  >
                        <option value="">--Select--</option>
                        
                        </select>
                    </td>
                    <td>
                    <input type="checkbox" name="pickup[]" value="1" >
                    </td>
                    <td>
                    <input type="checkbox" name="drop[]" value="1" >
                    </td>
                    <td>
                    <input type="checkbox" name="discontinue[]" id="discontinue_0" value="1"  onclick="discontineCheck(this.id)">
                    <input name="disc_date[]" type="text" class="calendar form-control" id="disc_date_0"      '.$dis_check.'  />
                    </td>
                    
                    
                    
                  </tr>
                  
                   '; 
     }
     
     
     
  
   $final_student_profile.='
   </table>
  
  <textarea name="blockname_details" id="blockname_details" style="width:10px; height:10px; display:none;">'.htmlentities($transport_name_temp ?? '').'</textarea>

   <div class="col-sm-12 text-right">
    <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
	   <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_removeRow()" title="Delete Row" value="-" type="button">

    </div>
  
  </div>
  </div>
  </div>
  </div>
  </section>
  </div>
  </div>

  <div class="row">

   <div class="col-sm-12">
   <section class="panel">  <div class="form">
     <div class="form-group ">
   <div class="col-sm-offset-2 col-sm-10 padding-tb15">
         <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
         <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
         <input name="st_id" type="hidden" class="form-control"  value="'.$st_id.'"/>
   </div>  </div>  </div>
   </section>
   </div>
  </div>

  ';




return $final_student_profile;

}



return  '';
}


?>
