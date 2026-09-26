<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$flag=$_REQUEST['flag'];
$s_student=$_REQUEST['s_student'];
$from_date=$_REQUEST['from_date']; 
$to_date=$_REQUEST['to_date']; 
$counter=$_REQUEST['id']+1;

$fresult[0]='';
if($flag==1 && $s_student  && $from_date && $to_date)
{
$a_username=$_SESSION['empusername_login']; 
$fmonth=strtotime($from_date);
$tmonth=strtotime($to_date);

 
$fto_datestr='';
$fto_datestr1='';
if(date('my',$fmonth)==date('my',$tmonth))
{
 $fto_datestr=date('F Y',$fmonth); 
}
else if(date('y',$fmonth)==date('y',$tmonth))
{
 $fto_datestr=date('M',$fmonth).' - '.date('M Y',$tmonth); 
}
else
{
 $fto_datestr=date('M Y',$fmonth).' - '.date('M Y',$tmonth); 
}
$fto_datestr1=date('d-m-Y',$fmonth).' to '.date('d-m-Y',$tmonth); ;



$attendance_body='';
$sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$s_student' ";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
while(($row_section=mysqli_fetch_array($result_sub))!=false)
{
$s_id=$row_section['id'];
$s_student=$row_section['register_no'];
$uregister_no=$row_stu['uregister_no'];
$name_title=$row_section['student_title'];
$staff_name=$row_section['student_name'];
$staff_initial=$row_section['student_initial'];
if(trim($name_title))
$name_title.='. ';
$student_name=$name_title.trim($staff_name.' '.$staff_initial);
$address_details=formatAddress($row_section);


include_once('student_attendance.php');

$late_permission=getLPTime();
$row_btch=getIBatch($s_student);
$ref_course_id=$row_btch['course_id'];
$ref_academic_year=$row_btch['academic_year'];
$ref_current_year=$row_btch['current_year'];
$ref_academic_type=$row_btch['academic_type'];
$ref_student_batch=$row_btch['batch_no'];

 
$from_date_str=$att_from_date=($fmonth);
$to_date_str=$att_to_date=($tmonth);
$current_date=date('Y-m-d');
 
 

$subject_details='
               <div class="container">
               <div class="pheader">
               <div class="title_div">
               <p class="top_heading">CRRI Internship Attendance</p>
               <p class="top_content">'.$fto_datestr.'</p></div>
               </div>
               <div class="pbody">
                
    
      ';

            $dept_list=array();
            $leave_type_list=array('a' => 'Absent', 'la' => 'Late', 'pe'=>'permission', 'p' =>'Present');
            /* draw table */
            $calendar = '<table cellpadding="0" cellspacing="0" border="0" class="table table-bordered" width="100%">'; 

            /* table headings */
           // $headings = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
            $calendar.= '<thead><tr class="calendar-row"  bgcolor="#f4f4f4"><th>Sunday</th>
            <th width="14.28%" height="40">Monday</th>
            <th width="14.28%">Tuesday</th>
            <th width="14.28%">Wednesday</th>
            <th width="14.28%">Thurday</th>
            <th width="14.28%">Friday</th>
            <th width="14.28%">Saturday</th>
            </tr></thead><tbody>';

            /* days and weeks vars now ... */
            $present_day = date('w',$att_from_date);
            $days_in_this_week = 1;
            $day_count = 0;


             /* row for week one */
            $calendar.= '<tr class="calendar-row">';

            //space for current day starts
            for($j = 0; $j < $present_day; $j++)
            {
              $calendar.= '<td class="calendar-day-np" style="height:35px;">&nbsp;</td>';
              $days_in_this_week=$days_in_this_week+1;
            }

            /* keep going with days.... */
              $cur_date=date('Y-m-d',$att_from_date);
              $total_att_array=array();
              $stsh=0;
              for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
              {
              $cur_date=date('Y-m-d',$m);

              $day_no=date('d',$m);
              if($stsh==0 || $day_no==1)
              {
                $day_no=date('d M',$m);
                $stsh=1;
              }
              if($row_btch['course_id']){
              //$attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
              //$attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$late_permission,$attendance_status1,0);

              $attendance_status1=getIAttendance($s_id,$s_student,$cur_date,$row_btch,$late_permission);
              $attendance_status=modifiedAttendance($s_id,$s_student,$cur_date,$row_btch,$late_permission,$attendance_status1,0);
              $dept_list[]=$attendance_status['dept'];
            }
            //echo '<br>'.$cur_date.':'.$attendance_status['s'];
              $abg='';
              $acmd='';
              $acmd_tmp='';
              $att_status='';


              if(strtotime($cur_date)>strtotime($current_date))
              $att_status='';
              else
              {


                  if($attendance_status['m']=='la')
                  $total_att_array['late']+=1;
                  else if($attendance_status['m']=='pe')
                  $total_att_array['per']+=1;
                  if($attendance_status['m']=='a')
                  $total_att_array['absent']+=0.5;
                  else if($attendance_status['m']=='le')
                  $total_att_array['leave']+=0.5;
                  else if($attendance_status['m']!='h')
                  $total_att_array['present']+=0.5;
                  if($attendance_status['m']!='h')
                  $total_att_array['total']+=0.5;


                  if($attendance_status['e']=='la')
                  $total_att_array['late']+=1;
                  else if($attendance_status['e']=='pe')
                  $total_att_array['per']+=1;
                  if($attendance_status['e']=='a')
                  $total_att_array['absent']+=0.5;
                  else if($attendance_status['e']=='le')
                  $total_att_array['leave']+=0.5;
                  else if($attendance_status['e']!='h')
                  $total_att_array['present']+=0.5;
                  if($attendance_status['e']!='h')
                  $total_att_array['total']+=0.5;


                  $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);
                  if($attendance_status['minfo'])
                  $acmd='<p class="event_name">'.str_replace('Unauthorized:','',$attendance_status['minfo']).'</p>';
                  $total_att_array['per']+=$attendance_status['pe'];

                  if($att_status=='-' && strtolower($attendance_status['s'])=='h')
                  {
                  $attendance_status['m']="h";
                  $attendance_status['e']="h";
                  if($attendance_status['cmd'])
                  $acmd='<p class="event_name">'.str_replace('Unauthorized:','',$attendance_status['cmd']).'</p>';
                  else
                  $acmd='<p class="event_name">Weekly Off</p>';
                  }
              }

              if($attendance_status['m']=='h' || $attendance_status['e']=='h')
              $abg=' bgcolor="#F8BBCA" ';


              $calendar.= '<td class="calendar-day"  style="height:35px;" '.$abg.'><div style="position:relative;height:40px;">';
                /* add in the day number */
                $calendar.= '<p class="day-number">'.$day_no.'</p>';

                $calendar.= '<p class="event">'.strtoupper(strtolower($att_status)).'</p>'.$acmd;

              $calendar.= '</div></td>';
              if(($present_day == 6) && ($day_count+1) !=($days_in_month))
           {
                $calendar.= '</tr>';
                if(($day_count+1) !=$days_in_month)
             {
                  $calendar.= '<tr class="calendar-row">';
               }
                $present_day = -1;
                $days_in_this_week = 0;
              }
              $days_in_this_week++; $present_day++; $day_count++;
            }

            /* finish the rest of the days in the week */
            if($days_in_this_week < 8)
            {
              for($x = 1; $x <= (8 - $days_in_this_week); $x++)
           {
                $calendar.= '<td class="calendar-day-np" style="height:35px;">&nbsp;</td>';
             }
          }

            /* final row */
            $calendar.= '</tr>';


            /* end the table */
            $calendar.= '</tbody></table>';



$department_details='';
if(sizeof($dept_list)>0)
{
  $dept_list=array_unique($dept_list);
  $dept_list_tmp=implode("' OR id='",$dept_list);
  if(trim(str_replace("' OR id='",'',$dept_list_tmp)))
  {
  $dept_list_str=" AND (id='$dept_list_tmp') ";

  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT GROUP_CONCAT( category_name SEPARATOR ", ") FROM  master_setup WHERE  del=1 '.$dept_list_str.' ORDER BY category_order ASC');
  $row_section=mysqli_fetch_array($sql_section);
  $department_details=stripslashes($row_section[0]);
  }
}

 $department_array=array();
                $department_sarray=array();
                $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
                while(($row_section=mysqli_fetch_array($sql_section))!=false)
                {
                $a_id=$row_section['id'];
                $category_name=$row_section['category_name'];
                $category_sname=$row_section['category_sname'];
                $department_array[$a_id]=$category_name; 
                $department_sarray[$a_id]=$category_sname; 
                }

                $sql_section='SELECT * FROM blocks_tb WHERE  del=1   ORDER BY block_name ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $room_details_array=array(); 
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                   $block_id=$row_section['id'];
                   $blocks_name=$row_section['block_name'];
                   $blocks_name=stripslashes($blocks_name);
                   $sql_sroom='SELECT * FROM rooms_tb WHERE  del=1  AND block_id="'.$block_id.'" ORDER BY room_name ASC';
                   $result_sroom=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sroom);
                   if(mysqli_num_rows($result_sroom)>0){  
                   while(($row_sroom=mysqli_fetch_array($result_sroom))!=false)
                   {
                     $r_room_id=$row_sroom['id'];
                     $r_room_name= $row_sroom['room_name'];
                     $r_room_name=stripslashes($r_room_name);
                     $room_details_array[$r_room_id]=$r_room_name; 
                   } 
                   } 
                }

 $subject_details.=' 
      <table width="100%" border="0">
      <tbody><tr>  <td valign="top">
      <p class="student_name">'.$student_name.' </p>
      <p class="class_name">R.No: <strong>'.(trim($uregister_no)?$uregister_no:$s_student).'</strong></p>
      <p class="class_name">Department: <strong>'.$department_details.'</strong> </p>
      <p class="class_name">Date: <strong>'.$fto_datestr1.'</strong> </p> 
      </td> </tr>   
      </tbody></table>

      <div id="att_note_content" class="att_message"> </div>

      '.$calendar;
/*<table class="table table-bordered total_leave" width="100%"><tr>
<td width="10%" height="35" nowrap class="att_title">Working Days</td>
<td width="6%" class="att_tvalue"><strong>'.($total_att_array['total']+0).'</strong></td>
<td width="10%" class="att_title">Present</td>
<td width="6%" class="att_tvalue"><strong>'.($total_att_array['present']+0).'</strong></td>
<td width="10%" class="att_title">Leave</td>
<td width="6%" class="att_tvalue"><strong>'.($total_att_array['leave']+0).'</strong></td>
<td width="10%" class="att_title">Absent</td>
<td width="6%" class="att_tvalue"><strong>'.($total_att_array['absent']+0).'</strong></td>
<td width="10%" class="att_title">Late</td>
<td width="6%" class="att_tvalue"><strong>'.($total_att_array['late']+0).'</strong></td>
<td width="10%" class="att_title">Permission</td>
<td width="6%" class="att_tvalue"><strong>'.($total_att_array['per']+0).'</strong></td>
</tr></table>*/
 
             $subject_details.='
            <p class="note_content" style="border-bottom: double;padding-bottom: 25px;">
            <strong >Note:</strong> &nbsp;  &nbsp;
            <strong >X</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
            <strong >/</strong> &nbsp;Forenoon Present &nbsp; | &nbsp;  &nbsp;
            <strong >\\</strong> &nbsp;Afternoon Present &nbsp; | &nbsp;  &nbsp;
            <strong >FN</strong> &nbsp;Forenoon &nbsp; | &nbsp;  &nbsp;
            <strong >AN</strong> &nbsp;Afternoon &nbsp; | &nbsp;  &nbsp;
            <strong >L</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
            <strong >A</strong> &nbsp;Absent &nbsp; &nbsp;  &nbsp;<br>
            <strong >H</strong> &nbsp;Holiday &nbsp; | &nbsp;  &nbsp;
            <strong >Pr</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
            <strong >Ab</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
            <strong >Le</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
            <strong >OD</strong> &nbsp;On Duty &nbsp; | &nbsp;  &nbsp;
            <strong >Pe</strong> &nbsp;Permission &nbsp; | &nbsp;  &nbsp;
            <strong >La</strong> &nbsp;Late &nbsp; &nbsp;  &nbsp;
            </p><div style="font-style: italic;padding-bottom: 15px;padding-top: 10px;font-weight: 600;font-size: 23px;">Total Posting Details</div>
            <div class="col-sm-12"><table width="100%" cellpadding="3" cellspacing="0" id="internshipTable" class="table table-bordered">           ';

                $sql_group="SELECT * FROM internship_timetable  WHERE del=1 AND   course_id='$ref_course_id' AND academic_year='$ref_academic_year' AND current_year='$ref_current_year' AND academic_type='$ref_academic_type' AND batch_no='$ref_student_batch' ORDER BY from_date ASC";
                $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
                if(mysqli_num_rows($result_group)>0)
                {
                $ecounter=0;
                $cdt=date('Y-m-d');
                $department_attendance=array();
                while(($row_group=mysqli_fetch_array($result_group))!=false)
                {
                $g_id=$row_group['id'];
                $g_department=$row_group['department'];
                $g_from_date=$row_group['from_date'];
                $g_to_date=$row_group['to_date'];
                $g_from_time=$row_group['from_time'];
                $g_to_time=$row_group['to_time'];
                $g_room_no=$row_group['room_no'];

                $day_schedule=0;
                $day_completed=0;
                $day_attended=0;
                $day_absent=0;
                if($g_from_date && $g_from_date!='0000-00-00' && $g_to_date && $g_to_date!='0000-00-00')
                {
                  $date1 = new DateTime($g_from_date);
                  $date2 = new DateTime($g_to_date);
                  $interval = $date1->diff($date2);
                  $day_schedule=$interval->d+1;

                  $att_from_date=strtotime($g_from_date);
                  $att_to_date=strtotime($g_to_date);
                  if(strtotime($g_to_date)>strtotime($cdt))
                  $att_to_date=strtotime($cdt);
 
                  $cur_date=date('Y-m-d',$att_from_date);
                  for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
                  {
                    $cur_date=date('Y-m-d',$m);
                    $day_completed++;

                    $atten_status1=getIAttendance($s_id,$s_student,$cur_date,$row_btch,$late_permission);
                    $atten_status=modifiedAttendance($s_id,$s_student,$cur_date,$row_btch,$late_permission,$atten_status1,0);


                    if($atten_status['m']=='le' || $atten_status['m']=='a')
                    $day_absent+=1;
                    else if($atten_status['m']!='')
                    $day_attended+=0.5;

                    if($atten_status['e']=='le' || $atten_status['e']=='a')
                    $day_absent+=1;
                    else if($atten_status['e']!='')
                    $day_attended+=0.5;  
                  }



                 $department_attendance[$g_department]['total']+=$day_schedule;
                 $department_attendance[$g_department]['complete']+=$day_completed;
                 $department_attendance[$g_department]['attended']+=$day_attended;
                 $department_attendance[$g_department]['absent']+=$day_absent;


                 $department_attendance['total']['total']+=$day_schedule;
                 $department_attendance['total']['complete']+=$day_completed;
                 $department_attendance['total']['attended']+=$day_attended;
                 $department_attendance['total']['absent']+=$day_absent;


                if($g_from_date && $g_from_date!='0000-00-00')
                $g_from_date=date('d-m-Y',strtotime($g_from_date));
                else
                $g_from_date='';

                if($g_to_date && $g_to_date!='0000-00-00')
                $g_to_date=date('d-m-Y',strtotime($g_to_date));
                else
                $g_to_date='';

                $g_from_time=date('h:i a',strtotime($cdt.' '.$g_from_time));
                $g_to_time=date('h:i a',strtotime($cdt.' '.$g_to_time));

 
               
                $ecounter++;
                }

                }
                }

                $subject_details.='</table></div>';
                $dept_label_str='';
               // $dept_label_string='';
                $dept_total_str='';
                $dept_comp_str='';
                $dept_att_str='';
                $c_height=50;
                foreach($department_sarray as $dept_id => $dept_label)
                {
                  if($department_attendance[$dept_id]['total']>0)
                  { 
                    
                    $dept_label_string.='<td style="text-align: center;font-size: 14px;font-weight: bold;text-transform: uppercase;width: 10%;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;background-color: rgb(244, 244, 244);">'.$dept_label.'</td>';
                    
                    
                    $dept_total_string.='<td style="text-align: center;font-size: 16px;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;">'.$department_attendance[$dept_id]['total'].'</td>';
                   
                    
                    $dept_comp_string.='<td style="text-align: center;font-size: 16px;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;">'.$department_attendance[$dept_id]['complete'].'</td>';
                  
                   
                    $dept_att_string.='<td style="text-align: center;font-size: 16px;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;">'.$department_attendance[$dept_id]['attended'].'</td>';
                    
                    $dept_absent_string.='<td style="text-align: center;font-size: 16px;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;">'.$department_attendance[$dept_id]['absent'].'</td>';
                 
                    $c_height+=60;
                    $total_absent+=$department_attendance[$dept_id]['absent'];
                  }
                };
                
              
            
            $subject_details.='<table class="table table-bordered" width="100%">
                <tr><td style="text-align: center;font-size: 12px;font-weight: bold;width: 10%;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;background-color: rgb(244, 244, 244);">Dept/Days</td>'.$dept_label_string.'</tr>
                <tr><td style="text-align: center;font-size: 12px;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;">Schedule Days</td>'.$dept_total_string.'</tr>
                <tr><td style="text-align: center;font-size: 12px;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;">Completed Days</td>'.$dept_comp_string.'</tr>
                <tr><td style="text-align: center;font-size: 12px;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;">Present</td>'.$dept_att_string.'</tr>
                <tr><td style="text-align: center;font-size: 12px;vertical-align: middle;height: 32px;font-family: Arial, Helvetica, sans-serif;">Extension Days</td>'.$dept_absent_string.'</tr>
                </table>';
             
                
                $subject_details.='</br><div class="student_name">Total Posting Extension : '.$total_absent.' Days</div><div style="float:right;">Signature</div></div>
            
            
<div class="pfooter">
<table align="center" width="100%" cellspacing="0" cellpadding="0" border="0">
<tbody>
<tr>
<td style="padding-left:23px;" align="left" width="53%" valign="top">
<div class="title_div" style=" margin-top:50px; padding:0px;">
<p class="top_heading">CRRI Internship Attendance</p>
<p class="top_content">'.$fto_datestr.'</p></div>
</div>

<div style=" margin-top:100px; width:100%; float:left;">
<p class="footer_company"><strong>From<br>Adhiparasakthi Dental College & Hospital</strong>
<br>GST Road, Melmaruvathur - 603319.
<br>Ph: 044 - 2752 8082 & 83.<br>https://www.apdch.edu.in</p>
</div>
</td>
<td align="left" width="47%" valign="top">
<table width="100%" border="0">
<tbody><tr>
<td height="50"><div style=" margin:30px 30px 0 0; float:right; border:dashed 1px #999; width:55px; height:65px; line-height:65px; font-size:11px; color:#999; text-align:center;"> Stamp </div></td>
</tr>
<tr>
<td align="center"> </td>
</tr>
<tr>
<td>&nbsp;</td>
</tr>
<tr>
<td>
<div style=" margin-top:50px;">
<p class="student_address"><strong>To</strong><br>'.$address_details.'</div></td>
</tr>
</tbody></table></td>
</tr><tr>
<td colspan="2" align="left" valign="top" style="padding-left:23px;">
<p class="footer_message"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p></td>
</tr>
</tbody>
</table>
</div></div>';
  
}

$fresult[0]=$subject_details;

}
echo json_encode($fresult);

function formatAddress($row_stu)
{
     $district=$row_stu['district'];
     $pincode=$row_stu['pincode'];
     $post=$row_stu['post'];
     $state=$row_stu['state'];
     $street=$row_stu['street'];
     $taluk=$row_stu['taluk'];
     $door_no=$row_stu['door_no'];
     $u_father_name=$row_stu['father_name'];
     $u_student_gender=$row_stu['student_gender'];
     $u_father_mobile_1=$row_stu['father_mobile_1'];

     $register_no=$row_stu['register_no'];
     $uregister_no=$row_stu['uregister_no'];
     $student_name=$row_stu['student_name'];
     $student_initial=$row_stu['student_initial'];
     $student_id=$row_stu['id'];



     $student_name=trim(stripslashes($student_name.' '.$student_initial));


     if($u_father_name)
     if(strtolower($u_student_gender)=='female')
     $u_father_name="D/O. ".$u_father_name.",<br>";
     else
     $u_father_name="S/O. ".$u_father_name.",<br>";
     if($u_father_mobile_1)
     $u_father_mobile_1="<br>M: ".$u_father_mobile_1;



     $street=trim(stripslashes($street));
     $post=trim(stripslashes($post));
     $taluk=trim(stripslashes($taluk));
     $district=trim(stripslashes($district));
     $state=trim(stripslashes($state));
     $pincode=trim(stripslashes($pincode));
     $door_no=trim(stripslashes($door_no));

     $address_details='';
if($door_no)
{
if(substr(trim($door_no),-1)==',')
$address_details=$door_no.' ';
else
$address_details=$door_no.', ';
}
if($street)
{
if(substr($street,-1)==',')
$address_details.=$street.'<br>';
else
$address_details.=$street.',<br>';
}
if($post)
{
if(substr($post,-1)==',')
$address_details.=$post.'<br>';
else
$address_details.=$post.',<br>';
}
if($taluk)
{
if(substr($taluk,-1)==',')
$address_details.=$taluk.'<br>';
else
$address_details.=$taluk.',<br>';
}
if($district)
{
if(substr($district,-1)==',')
$address_details.=substr($district,0,-1).'<br>';
else
$address_details.=$district.',<br>';
}
$address_details=trim($address_details);
if(substr(trim($address_details),-5)==',<br>')
{
$address_details=substr($address_details,0,-5);
}
else if(substr(trim($address_details),-4)=='<br>')
{
$address_details=substr($address_details,0,-4);
}
if($pincode!='' && $address_details!='')
{
$address_details.=' - '.$pincode.'.';
}

$address_details='<strong>'.$student_name.'</strong><br>'.$u_father_name.$address_details.$u_father_mobile_1;

return $address_details;
}
 ?>
