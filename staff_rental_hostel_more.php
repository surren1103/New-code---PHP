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
  $block_no=$_GET['block_no'];
$t_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $t_sql);
$t_location='<select name="room_no[]" id="room_no[]" class="form-control"  ><option value="">---Select---</option>';
if($block_no && is_numeric($block_no)){
$room_query="SELECT * FROM hostel_rooms_tb  where  del =1 AND block_id='$block_no' ORDER BY room_id ASC" ;
$room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
while(($room_rows = mysqli_fetch_array($room_result)) != false)
  {
  $rmid = $room_rows['id'];
  $room_id = $room_rows['room_id'];
  $room_name = $room_rows['room_name'];

  $t_location.='<option value="'.$rmid.'">'.trim(($room_id?$room_id.":":"").' '.$room_name).'</option>';
}}

$t_location.='</select>';
  echo $t_location;
}
}


function searchByStaffId($search_input, $soption, $student_id)
{
  $sql_sub='';
	$search_input=addslashes($search_input);
$rel_dt=date('Y-m-d',strtotime("-50 days"));
  if($soption==2 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!='')
  {
  $search_input_list.= ' staff_id="'.$search_input_temp[$i].'" OR';
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$rel_dt') $search_input_list ORDER BY staff_id ASC, staff_name ASC, staff_initial ASC";
  }
  }
  else if($soption==1 && $search_input)
  {
  $search_input_list= ' AND staff_name LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$rel_dt') $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  else if($soption==3 && $search_input)
  {
  $search_input_list= ' AND job_category LIKE "%'.$search_input.'%" ';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$rel_dt') $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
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
        if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM staff_hostel_tb  WHERE del=1 AND s_id='$s_id' "))>0){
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



  ////////////////////////////////Register //////////////////////////////
  $final_student_profile.='<div class="row"><div class="col-sm-12">
  <section class="panel">
  <header class="panel-heading">
  Hostel
  </header>
   <div class="panel-body">
  <div class="form">
  <div class="form-group "><div class="col-sm-12">
  <table  id="transportTable" class="table table-bordered">
   <tr bgcolor="#CCCCCC">
       <td width="10%" height="30" nowrap >Type</td>
       <td width="15%" nowrap >Retal Fee</td>
       <td width="15%" nowrap >Block No. </td>
       <td width="15%" nowrap >Room No.</td>
       <td width="15%" nowrap >From  </td>
       <td width="15%" nowrap >To  </td>
       <td width="5%" nowrap >Discon. </td>
       <td width="20%" nowrap >Reason </td>
       <td width="5%" nowrap >Del </td>
   </tr>
     ';

$block_name_array=array();
$block_name_opt_str='';
$b_cat=1;
$bstyle='';
$sql_btype='SELECT DISTINCT(block_type) FROM hostel_blocks_tb WHERE  del=1  ORDER BY block_type ASC';
$result_btype=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_btype);
while(($row_btype=mysqli_fetch_array($result_btype))!=false)
{
  $block_type_ref=$row_btype[0];
  $t_sql="select * from hostel_blocks_tb where del=1 AND block_type='$block_type_ref' ORDER BY block_name ASC";
  $t_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $t_sql);
  if(mysqli_num_rows($t_result)>0)
  {
       $block_name_opt_str.='<optgroup label="'.$block_type_ref.'" class="bcat_'.strtolower($block_type_ref).'" '.$bstyle.'> ';
       while(($t_row=mysqli_fetch_array($t_result)))
       {
       $t_bid=$t_row['id'];
       $t_b_id=$t_row['block_id'];
       $t_b_name=$t_row['block_name'];
       $bfname=trim(($t_b_id?$t_b_id.":":"").' '.$t_b_name);
       $block_name_array[$block_type_ref][$t_bid]=$bfname;
       $block_name_opt_str.='<option value="'.$t_bid.'">'.$bfname.'</option>';
       }
       $block_name_opt_str.='</optgroup>';
       $b_cat++;
       $bstyle=' style="display:none;"';
  }
}
  $discontinue_reason_array=array('Shifting','Rejoin');
  $to_month_limit='';
  $transport_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_hostel_tb WHERE s_id='$st_id' AND del=1 ORDER BY from_month ASC");
  $tot_count=mysqli_num_rows($transport_result);
  if($tot_count>0)
  {
   $bno=0;
   $rcounter=1;

   while(($transport_rows=mysqli_fetch_array($transport_result))!=false)
   {
     $t_id=$transport_rows['id'];
     $t_stay_type=$transport_rows['stay_type'];
     $t_block_no=$transport_rows['block_no'];
     $t_room_no=$transport_rows['room_no'];
     $t_from_month=$transport_rows['from_month'];
     $t_to_month=$transport_rows['to_month'];
     $t_hostel_discontinue=$transport_rows['hostel_discontinue'];
     $t_discontinue_reason=$transport_rows['discontinue_reason'];
     $join_reason=$transport_rows['join_reason'];
     $rental_fee=$transport_rows['rental_fee'];



     $label_name_array=array();
     $label_name_array=array($join_reason, $t_block_no, $t_room_no, date('m-Y',strtotime($t_from_month)), date('m-Y',strtotime($t_to_month)), $t_hostel_discontinue, $t_discontinue_reason,$t_stay_type,($rental_fee==1?'Yes':'No'));

     if($t_hostel_discontinue==1)
     $label_name_array[5]='Yes';
     else
     $label_name_array[5]='-';
     if($t_hostel_discontinue==1 || $tot_count!=($bno+1))
     {
     $disable_option='display:none;';
     }
     else
     {
     $disable_option='';
     $label_name_array[5]='';
     $label_name_array[6]='';
     }
  $fee_paid_month=$fee_month_details_array[$t_from_month];

  if($disable_option!='' || $tot_count!=$rcounter)
  $hide_option=' display:none;';
  else {
  $hide_option='';
  $label_name_array[0]='';
  $label_name_array[1]='';
  $label_name_array[2]='';
  $label_name_array[3]='';
  $label_name_array[4]='';
  $label_name_array[7]='';
  $label_name_array[8]='';
  }


  ////////////////////Bus Details////////////////////////////


  $stay_type_details='<select name="stay_type[]" id="stay_type[]" class="form-control" style="width:90px; '.$hide_option.'" onchange="callStayType(this.value, '.$bno.')">';
  if(strtolower($t_stay_type)=='hostel' || $t_stay_type=='')
  {
       $t_stay_type='Hostel';
      $stay_type_details.='<option value="Hostel" selected="selected">Hostel</option>';
  }
  else
  $stay_type_details.='<option value="Hostel">Hostel</option>';

  if(strtolower($t_stay_type)=='quarters')
  $stay_type_details.='<option value="Quarters" selected="selected">Quarters</option>';
  else
  $stay_type_details.='<option value="Quarters">Quarters</option>';

  $stay_type_details.='</select>';


  $block_name_details='<select name="block_no[]" id="block_no_'.$bno.'" class="form-control"  style="width:100px;'.$hide_option.'" onchange="CallHostelDetail(this.value , '.$bno.')" >
  <option value="">---Select---</option>';
  foreach($block_name_array as $btype => $bdetails)
  {
 $bstyle='';
 if(strtolower($t_stay_type)!=strtolower($btype))
 $bstyle=' Style="display:none;" ';
 $block_name_details.='<optgroup label="'.$btype.'" class="bcat_'.strtolower($btype).'" '.$bstyle.'> ';
  foreach($bdetails as $t_bid => $t_bname)
  {
  if(trim(strtolower($t_bid))==trim(strtolower($t_block_no)))
  {
  if($label_name_array[1])
  $label_name_array[1]=substr($t_bname,0,20);
  $block_name_details.='<option value="'.$t_bid.'" selected="selected">'.$t_bname.'</option>';
  }
  else
  $block_name_details.='<option value="'.$t_bid.'">'.$t_bname.'</option>';
  }
  $block_name_details.='</optgroup>';
  }
  $block_name_details.='</select>';
  //////////////////Stopping Details///////////////////////////
  $stop_sql="select stoping_details, trip_count from transport_tb where del=1 AND transport_number='$t_block_no'";
  $stop_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $stop_sql);
  $t_row=mysqli_fetch_array($stop_result);
  $t_s_name=$t_row['stoping_details'];
  $t_s_count=$t_row['trip_count'];
  $room_name_details='<select name="room_no[]" id="room_no[]" class="form-control"  style="width:100px;'.$hide_option.'">
  <option value="">---Select---</option>';
  $room_query="SELECT * FROM hostel_rooms_tb  where  del =1 AND block_id='$t_block_no' ORDER BY room_id ASC" ;
  $room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
  while(($room_rows = mysqli_fetch_array($room_result)) != false)
  {
  $rmid = $room_rows['id'];
  $room_id = $room_rows['room_id'];
  $room_name = $room_rows['room_name'];
  if($t_room_no==$rmid)
  {
   if($label_name_array[2])
   $label_name_array[2]=trim(($room_id?$room_id.":":"").' '.$room_name);
  $room_name_details.='<option value="'.$rmid.'" selected="selected">'.trim(($room_id?$room_id.":":"").' '.$room_name).'</option>';
  }
  else
  $room_name_details.='<option value="'.$rmid.'">'.trim(($room_id?$room_id.":":"").' '.$room_name).'</option>';
  }

  $room_name_details.='</select>';
  ////////////////Up AND Down/////////////////////////////
  $t_hostel_discontinue_details='';
  if($t_hostel_discontinue==1)
  $t_hostel_discontinue_details=' checked="checked" ';

  ////////////////////From and To Month////////////////////////////////////////////
  $from_month_details='';
  $to_month_details='';
  if($t_from_month!='0000-00-00' && $t_from_month)
  $t_from_month=date('m-Y',strtotime($t_from_month));
  else
  $t_from_month='';
  if($t_to_month!='0000-00-00' && $t_to_month)
  {
  $to_month_limit=date('d-m-Y',strtotime($t_to_month));
  $t_to_month=date('m-Y',strtotime($t_to_month));
  }
  else
  $t_to_month='';

  $from_month_details='<input name="from_month[]" id="from_month_'.($rcounter-1).'" class="form-control calendar" size="10" value="'.$t_from_month.'" readonly style=" '.$hide_option.'" >';
  $to_month_details='<input name="to_month[]" id="to_month_'.($rcounter-1).'" class="form-control calendar" size="10" value="'.$t_to_month.'" readonly style=" '.$hide_option.'" >';


  if($bno==0)
  $join_reason_details='<input type="hidden" name="join_reason[]" id="join_reason[]"/>';
  else
  {
   $join_reason_details='<select name="join_reason[]" id="join_reason[]" class="form-control" style="width:50px; '.$hide_option.'">';
   if($t_hostel_discontinue_ref==1)
   {
   if($join_reason=='Rejoin')
   $join_reason_details.='<option value="Rejoin" selected="selected">Rejoin</option>';
   else
   $join_reason_details.='<option value="Rejoin">Rejoin</option>';
   }
   else
   {
   if($join_reason=='Shifting')
   $join_reason_details.='<option value="Shifting" selected="selected">Shifting</option>';
   else
   $join_reason_details.='<option value="Shifting">Shifting</option>';
   }
   $join_reason_details.='</select>';
  }
  $t_hostel_discontinue_ref=$t_hostel_discontinue;
  $discontinue_reason_details='';
  $style_option='';

  if($t_hostel_discontinue==0)
  $style_option=' style="visibility:hidden;"';




  if($bno%2==1)
  $bgcolors=' bgcolor="#F4F4F4" ';
  else
  $bgcolors='';





  //  $sql_feepay="SELECT id FROM   student_fee_academic_tb WHERE del=1 AND academic_year='$a_year' AND admission_no='$s_admin_no' AND fee_id LIKE 't_%' AND fee_type='$fee_paid_month' ORDER BY id DESC ";
  //  $row_feepay=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_feepay));
  //  if($row_feepay==0)
  //  {
  if($rcounter==$tot_count)
  $row_feepay_delete='	<a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$t_id.'\'"><i class="icon-trash " ></i></a> ';
  //}
  //  else
  //  {
  //  $row_feepay_delete='';
  //  }



  $rcounter++;
  $final_student_profile.='<tr '.$bgcolors.'>
  <td height="30" >'.$label_name_array[7].$stay_type_details.'
  <span style="display:none;"><span id="join_reason_span_'.$bno.'" >'.$join_reason_details.$label_name_array[0].'</span>
  </span></td>
  <td><input  name="rental_fee['.$bno.']"  id="rental_fee['.$bno.']" type="checkbox" value="1"  style="'.$hide_option.'" '.($rental_fee==1?'checked':'').' />'.$label_name_array[8].'</td>
         <td  nowrap >
     <input name="t_id[]" type="hidden" class="form-control" id="t_id[]" value="'.$t_id.'"/>
     '.$block_name_details.$label_name_array[1].'</td>
         <td   id="room_no_span_'.$bno.'"  nowrap>'.$room_name_details.$label_name_array[2].'</td>
         <td nowrap>'.$from_month_details.$label_name_array[3].'</td>
         <td nowrap>'.$to_month_details.$label_name_array[4].'</td>
         <td nowrap align="center"><input  name="hostel_discontinue['.$bno.']"  id="hostel_discontinue['.$bno.']" type="checkbox" value="1" '.$t_hostel_discontinue_details.' onclick="call_discon('.$bno.')"  style="'.$disable_option.'"/> '.$label_name_array[5].'</td>
         <td id="discontinu_span_'.$bno.'" '.$style_option.' nowrap><input type="text" name="discontinue_reason[]" id="discontinue_reason[]" class="form-control" value="'.$t_discontinue_reason.'" size="20"  style="'.$disable_option.'"/>'.$label_name_array[6].'</td>
     <td>'.$row_feepay_delete.'</td>
       </tr>';
   $bno++;
  }

  }
  else
  {
  ////////////////////Bus Details////////////////////////////
  $block_name_details='<select name="block_no[]" id="block_no_0" class="form-control"   onchange="CallHostelDetail(this.value , 0)"><option value="">---Select---</option>'.$block_name_opt_str.'</select>';
  //////////////////Stopping Details///////////////////////////
  $room_name_details='<select name="room_no[]" id="room_no[]" class="form-control"  ><option value="">---Select---</option> </select>';
  ////////////////////From and To Month////////////////////////////////////////////
  $from_month_details='';
  $to_month_details='';

  $from_month_details='<input name="from_month[]" id="from_month_0" class="form-control calendar" size="10" readonly >';
  $to_month_details='<input name="to_month[]" id="to_month_0" class="form-control calendar" size="10" readonly >';


  $stay_type_details='<select name="stay_type[]" id="stay_type[]" class="form-control" style="width:90px;" onchange="callStayType(this.value,0)">
  <option value="Hostel">Hostel</option>
  <option value="Quarters">Quarters</option>
  </select>';




  $final_student_profile.='<tr>

         <td height="30" >'.$stay_type_details.'
         <span style="display:none;"><span id="join_reason_span_0"><input type="hidden" name="join_reason[]" id="join_reason[]"/></span>
         </span>
         </td>
         <td><input  name="rental_fee[0]"  id="rental_fee[0]" type="checkbox" value="1" /></td>
         <td >'.$block_name_details.'</td>
         <td  id="room_no_span_0">'.$room_name_details.'</td>
         <td>'.$from_month_details.'</td>
         <td>'.$to_month_details.'</td>
     <td><input  name="hostel_discontinue[0]" id="hostel_discontinue[0]" type="checkbox" value="1"  onclick="call_discon(0)" /></td>
    <td id="discontinu_span_0"  style="visibility:hidden;" nowrap>
    <input type="text" name="discontinue_reason[]" id="discontinue_reason[]" class="form-control" size="20" /></td>
    <td></td>
       </tr>';

  }



  ////////////////////Bus Details////////////////////////////
  $transport_name_temp='<option value="">---Select---</option>'.$block_name_opt_str.'</select>';

  $final_student_profile.='
  </table>
  <textarea name="blockname_details" id="blockname_details" style="width:10px; height:10px; display:none;">'.htmlentities($transport_name_temp).'</textarea>

   <div class="col-sm-12 text-right">
   ';
  if($to_month_limit!='')
  $final_student_profile.='<input name="button" type="button" class="btn btn-sm btn-info" onclick="addRow()" value="+" />';
   $final_student_profile.='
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
