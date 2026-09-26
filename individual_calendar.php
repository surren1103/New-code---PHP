<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=='POST')
{
    $staff_id_ref=$_POST['staff_id']; 
}
else
{
    $staff_id_ref=$_REQUEST['staff_id'];
}
 
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
	<style>
	.dtime {
    width: 60px;
	}
	</style>
	<style>
td .event { font-size:26px; line-height:16px; padding: 3px 0px; margin:-15px 0px 0px; text-align:center; }
td .event_name{ font-size:11px; line-height:12px; padding: 3px 0px 0px; margin:0px;  }
td .day-number{ font-size:12px; line-height:12px;color:#999; padding:  3px 0px; margin:0px; }
td.calendar-day{ padding:4px 0 0 4px!important; }
.total_leave td{ font-size:16px; }
</style>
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
                 

              <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Staff ID <span class="text-danger" >*</span></label>
              <div class="col-sm-2"><input type="text" name="staff_id" id="staff_id" class="form-control"  value="<?PHP echo $staff_id_ref ?>"/> 
              </div>
               <div class="col-sm-2"><button class="btn btn-danger" name="Submit" type="submit" value="Go">Go</button></div>
               
              </div>
  <?PHP
  if($staff_id_ref){
      
      
  
        $attendance_details='';
           
            $sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category,  A.att_category, A.id, A.releaving_date,A.joined_date FROM staff_profile_tb AS A  WHERE A.del=1 AND A.staff_id='$staff_id_ref' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00')  "; 
            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
            if(mysqli_num_rows($result_search)>0)
            {
include_once('staff_attendance.php');
 

            $row_search=mysqli_fetch_array($result_search);
            $staff_id=$row_search[0];
            $staff_name=$row_search[1];
            $staff_initial=$row_search[2];
            $staff_title=$row_search[3];
            $staff_gender=$row_search[4];
            $job_category=$row_search[5]; 
            $att_category=$row_search[6];
            $st_id=$row_search[7];
            $releaving_date=$row_search[8];
            $joined_date=$row_search[9];
            
            if($staff_title)$staff_title.='. ';
            $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
             /////////Get Payroll from to month///////////
            $late_permission=getLPTime($att_category);
            $current_date=date('Y-m-d');
            if($late_permission['payroll_start']=='')
            $late_permission['payroll_start']='01';
            $current_day=date('d');
            if($late_permission['payroll_start']==1)
            {
             $cl_month=date('Y-m',strtotime($current_date)).'-'.$late_permission['payroll_start'];
             $cl_month=date('Y-m-d',strtotime($cl_month));
             $cl_month_last=date('Y-m-t',strtotime($cl_month));
            }
            else if($current_day>=$late_permission['payroll_start'])
            {
            $cl_month=date('Y-m',strtotime($current_date)).'-'.$late_permission['payroll_start'];
            $cl_month=date('Y-m-d',strtotime($cl_month));
            $cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
            }
            else {
            $cl_month=date('Y-m',strtotime($current_date." -1 month")).'-'.$late_permission['payroll_start'];
            $cl_month=date('Y-m-d',strtotime($cl_month));
            $cl_month_last=date('Y-m-d',strtotime($cl_month." +1 month -1 day"));
            }
            
            
            ////////Get Calendar Date///////////
            
            
            $req_from_month=$_REQUEST['m1'];
          $req_to_month=$_REQUEST['m2'];
          if($req_from_month=='' || $req_to_month=='')
          {
            $req_from_month=$cl_month;
            $req_to_month=$cl_month_last;

          }
          if($late_permission['payroll_start']==1)
          $current_month=date('M Y',strtotime($req_from_month));
          else if(date('m',strtotime($req_from_month))==12)
          $current_month=date('M Y',strtotime($req_from_month)).' - '.date('M Y',strtotime($req_to_month));
          else
          $current_month=date('M',strtotime($req_from_month)).' - '.date('M Y',strtotime($req_to_month));


          $pre_from_month=date('Y-m-d',strtotime($req_from_month.' -1 month'));
          $pre_to_month=date('Y-m-d',strtotime($req_to_month.' -1 month'));
          $next_from_month=date('Y-m-d',strtotime($req_from_month.' +1 month'));
          $next_to_month=date('Y-m-d',strtotime($req_to_month.' +1 month'));

          if($late_permission['payroll_start']==1)
          {
               $pre_to_month=date('Y-m-d',strtotime($req_from_month.' -1 month'));
               $pre_to_month=date('Y-m-t',strtotime($pre_to_month));

               $pre_month=date('M Y',strtotime($pre_from_month));
          }
          else if(date('m',strtotime($pre_from_month))==12)
          $pre_month=date('M Y',strtotime($pre_from_month)).' - '.date('M Y',strtotime($pre_to_month));
          else
          $pre_month=date('M',strtotime($pre_from_month)).' - '.date('M Y',strtotime($pre_to_month));




          if($late_permission['payroll_start']==1)
          {
               $next_to_month=date('Y-m-d',strtotime($req_from_month.' +1 month'));
               $next_to_month=date('Y-m-t',strtotime($next_to_month));

               $next_month=date('M Y',strtotime($next_from_month));
          }
          else if(date('m',strtotime($next_from_month))==12)
          $next_month=date('M Y',strtotime($next_from_month)).' - '.date('M Y',strtotime($next_to_month));
          else
          $next_month=date('M',strtotime($next_from_month)).' - '.date('M Y',strtotime($next_to_month));

          $pre_month_link="staff_id=".$staff_id."&m1=".$pre_from_month."&m2=".$pre_to_month;
          $next_month_link="staff_id=".$staff_id."&m1=".$next_from_month."&m2=".$next_to_month;

          if(strtotime($next_from_month) >= strtotime($current_date) )
          {
           $next_month_link="staff_id=".$staff_id;
          }
          
          ?>
          <div class="form-group p-load" id="session_ref">
      <div class="col-xs-3 text-center"> <a href="individual_calendar.php?<?PHP echo $pre_month_link ?>" class="btn btn-default"> &lt; &lt; <?PHP echo $pre_month ?></a>
      </div>
        <div class="col-xs-6 text-center">
        <h4>  <?PHP echo $current_month ?> </h4>

        </div>
          <div class="col-xs-3 text-center">
        <a href="individual_calendar.php?<?PHP echo $next_month_link ?>" class="btn btn-default">  <?PHP echo  $next_month  ?> &gt; &gt;</a>
      </div>
      </div>
      <?PHP




          if($req_from_month && $req_to_month)
          {
            
            // print_r($late_permission);
              
              if($late_permission['o']['day_type']!=1)
            $lop_list=calDefaulterPending($st_id,$staff_id,$late_permission,$req_from_month,$req_to_month,0);
            // echo $req_from_month."-".$req_to_month;
        // print_r($lop_list);
            $att_from_date=strtotime($req_from_month);
            $att_to_date=strtotime($req_to_month);



            $leave_type_list=array('a' => 'Absent', 'la' => 'Late', 'pe'=>'permission', 'p' =>'Present');
            /* draw table */
            $calendar = '<table cellpadding="0" cellspacing="0" border="0" class="table table-bordered">';

            /* table headings */
           // $headings = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
            $calendar.= '<thead><tr class="calendar-row"  bgcolor="#f4f4f4"><th>Sunday</th>
            <th width="14.28%" height="50">Monday</th>
            <th width="14.28%">Tuesday</th>
            <th width="14.28%">Wednesday</th>
            <th width="14.28%">Thursday</th>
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
              $calendar.= '<td class="calendar-day-np" style="height:80px;">&nbsp;</td>';
              $days_in_this_week=$days_in_this_week+1;
            }

            /* keep going with days.... */
              $cur_date=date('Y-m-d',$att_from_date);
              $total_att_array=array();
              for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
              {
              $cur_date=date('Y-m-d',$m);
              $day_no=date('d',$m);
              
              if(($releaving_date=='0000-00-00' || strtotime($releaving_date)>=$m) && ($joined_date=='0000-00-00' || strtotime($joined_date)<=$m))
              {
                  
              $attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
              $attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$late_permission,$attendance_status1,0);
              //echo '<br>'.$cur_date.':'.$attendance_status['s'];
              /*************************/
              //IN OUT Details each staff iD
              
              
            //   print_r($attendance_status1);
            //   print_r($attendance_status);
              
    $from_att_punch='';
    $to_att_punch=''; 
     $session1_id='';
    $tbl_name='punchtimedetails_'.date('Y',strtotime($cur_date)).ceil(date('m',strtotime($cur_date))/4);
    $sql_att_s1_in=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,p_date,flag FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND  p_date LIKE '$cur_date%' AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office' OR flag='Hostel Office' OR flag='Hosteloffice' OR flag='Hostel' OR flag='RITOPBIO' OR flag='AZ - Clinical Block' OR flag='CZ - Admin Block' OR flag='AZ - Admin Block' OR flag='CZ - Clinical Block' OR flag='RIT-Ayush')  ORDER BY p_date ASC LIMIT 0,1");
    try {
    $sql_att_s1_in = mysqli_query($GLOBALS["__CIS_MYSQLI"],
        "SELECT id,p_date,flag FROM $tbl_name 
         WHERE (tktno='$staff_id' OR tktno='$staff_id1') 
         AND p_date LIKE '$cur_date%' 
         AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office' 
              OR flag='Hostel Office' OR flag='Hosteloffice' OR flag='Hostel' OR flag='RITOPBIO' 
              OR flag='AZ - Clinical Block' OR flag='CZ - Admin Block' OR flag='AZ - Admin Block' 
              OR flag='CZ - Clinical Block' OR flag='RIT-Ayush') 
         ORDER BY p_date ASC LIMIT 0,1"
    );
    // ...use $sql_att_s1_in here...
} catch (mysqli_sql_exception $e) {
    error_log('individual_calendar.php: '.$e->getMessage());
}
    $sql_att_s1_in = mysqli_query($GLOBALS["__CIS_MYSQLI"],
    "SELECT id,p_date,flag FROM $tbl_name 
     WHERE (tktno='$staff_id' OR tktno='$staff_id1') 
     AND p_date LIKE '$cur_date%' 
     AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office' 
          OR flag='Hostel Office' OR flag='Hosteloffice' OR flag='Hostel' OR flag='RITOPBIO' 
          OR flag='AZ - Clinical Block' OR flag='CZ - Admin Block' OR flag='AZ - Admin Block' 
          OR flag='CZ - Clinical Block' OR flag='RIT-Ayush') 
     ORDER BY p_date ASC LIMIT 0,1"
);

if ($sql_att_s1_in === false) {
    // query failed — log it instead of letting PHP 8.2 crash downstream
    error_log("Query failed: " . mysqli_error($GLOBALS["__CIS_MYSQLI"]));
    $sql_att_s1_in = null; // or handle gracefully below
}
    //echo "SELECT id,p_date FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND  p_date LIKE '$cur_date%' AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office' OR flag='Hosteloffice' OR flag='RITOPBIO')  ORDER BY p_date ASC LIMIT 0,1";
    $total_s1_in=mysqli_num_rows($sql_att_s1_in);
    if($total_s1_in>0)
    {
      $row_att=mysqli_fetch_array($sql_att_s1_in);
      $session1_id=$row_att[0];
     $from_att_punch=$row_att[1];
     $from_att_punch_flag=$row_att[2];
    }
    if($session1_id)
    {
      $fatt_str=strtotime($from_att_punch)+600;
      $fatt_str=date('Y-m-d H:i:s', $fatt_str);
      $sql_att_s1_out=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT p_date,flag FROM $tbl_name where (tktno='$staff_id' OR tktno='$staff_id1') AND id!='$session1_id' AND p_date LIKE '$cur_date%' AND p_date>='$fatt_str' AND (flag='Admin Block' OR flag='Clinical Block' OR flag='adm off' OR flag='Admin Office' OR flag='Hostel Office' OR flag='Hosteloffice' OR flag='Hostel' OR flag='RITOPBIO' OR flag='AZ - Clinical Block' OR flag='CZ - Admin Block' OR flag='AZ - Admin Block' OR flag='CZ - Clinical Block' OR flag='RIT-Ayush') ORDER BY p_date DESC LIMIT 0,1");
      $total_s1_out=mysqli_num_rows($sql_att_s1_out);
      if($total_s1_out>0)
      {
        $row_att=mysqli_fetch_array($sql_att_s1_out);
        $to_att_punch=$row_att[0];
        $to_att_punch_flag=$row_att[1];
      }
    } 
    $from_att_punch_str=$to_att_punch_str=$in_out_cmd='';
    
    if($from_att_punch || $to_att_punch)
    {
        $to_att_punch_str=date(strtotime($to_att_punch));
        if($to_att_punch_str>1)$to_att_punch_str=date('h:i a',strtotime($to_att_punch));
        else $to_att_punch_str='';
  $in_out_cmd= '<strong>In: </strong>'.$from_att_punch_str=date('h:i a',strtotime($from_att_punch)).' - '.$from_att_punch_flag.' <br><strong>Out: </strong>'.$to_att_punch_str.' - '.$to_att_punch_flag;
  $from_att_punch_flag='';
    $to_att_punch_flag='';
    }
              
       /*************************************/       
              
              
              $abg='';
              $acmd='';
              $acmd_tmp='';
              $att_status=$attendance_status['s'];
              if(strtolower($attendance_status['s'])=='h')
              {
              $attendance_status['m']="h";
              $attendance_status['e']="h";
              if($attendance_status['cmd'])
              $acmd='<p class="event_name">'.$attendance_status['cmd'].'</p>';
              else
              $acmd='<p class="event_name">Weekly Off</p>';
              }
              if(strtotime($cur_date)>strtotime($current_date))
              $att_status='';
              else
              {
                // echo $m;
                // print_r($lop_list['m']);
                // echo "<br>";
                
                $m_date=date('d-m-Y',$m);
                // echo $lop_list['m'];
                // echo in_array($m,$lop_list['m']).in_array($m,$lop_list['e']).$m_date."<br>";
                
                  //if(in_array($m,$lop_list['m'])==true && in_array($m,$lop_list['e'])==true)
                  if (in_array($m, $lop_list['m']??[]) && in_array($m, $lop_list['e']??[])) {
                   $attendance_status['minfo']='<span style="color:#E73400">Unauthorized: Ab</span>';
                  //else if(in_array($m,$lop_list['m'])==true)
                  $other_deduction = $other_deduction + (float)($row_arrear['d_amount'] ?? 0);
                   $attendance_status['minfo']='<span style="color:#E73400">Unauthorized: FN: Ab</span>';
                  }
                  else if(in_array($m,$lop_list['e']??[])==true)
                   $attendance_status['minfo']='<span style="color:#E73400">Unauthorized: AN: Ab</span>';

                  if(in_array($m,$lop_list['m']??[])==true)
                  {
                    $attendance_status['m']='a';
                    $total_att_array['absent']+=0.5;
                    $total_att_array['total']+=0.5;
                  }
                  else {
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
                  }
                  if(in_array($m,$lop_list['e']??[])==true)
                  {
                    $attendance_status['e']='a';
                    $total_att_array['absent']+=0.5;
                    $total_att_array['total']+=0.5;
                  }
                  else {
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
                  }
//echo "^^^".$attendance_status['frmtime']."%%%".$attendance_status['totime'];

///-'.$attendance_status['totime'].'
                  $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);
                  
                  
                  
                  if($attendance_status['minfo'])
                  $acmd='<p class="event_name">'.$attendance_status['minfo'].'</p>';
                  $total_att_array['per']+=$attendance_status['pe'];
              }

              if($attendance_status['m']=='h' || $attendance_status['e']=='h')
              $abg=' bgcolor="#F8BBCA" ';


              $calendar.= '<td class="calendar-day"  style="height:100px;" '.$abg.'><div style="position:relative;height:60px;">';
                /* add in the day number */
                $calendar.= '<p class="day-number">'.$day_no.'</p>';

                $calendar.= '<p class="event">'.strtoupper(strtolower($att_status)).'</p>'.$acmd;

              $calendar.= '</div><small>'.$in_out_cmd.'</small></td>';
              
              
              }//joining date condition checking  if block ending
            else
            {
               
               $calendar.= '<td class="calendar-day"  style="height:80px;" '.$abg.'><div style="position:relative;height:60px;">';
                /* add in the day number */
                $calendar.= '<p class="day-number">'.$day_no.' </p>';

                $calendar.= '<p class="event"><span style="font-size:20px;">-</span></p>';

              $calendar.= '</div></td>';
            }
              
              
              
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
                $calendar.= '<td class="calendar-day-np" style="height:80px;">&nbsp;</td>';
             }
          }

            /* final row */
            $calendar.= '</tr>';


            /* end the table */
            $calendar.= '</tbody></table>';

$sql_desc="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND is_academic=1 ORDER BY id DESC LIMIT 0,1";
	 $result_desc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_desc);
	 $row_desc=mysqli_fetch_array($result_desc);
	 $e_department=$row_desc['department'];
	 $e_designation=$row_desc['designation'];


$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false )
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 if($c_id==$e_department)
 $subject_specialization_detail=htmlentities($category_name,ENT_QUOTES);

 }



 if($e_department){
 $sql_section='SELECT * FROM  staff_desg_master WHERE d_id="'.$e_department.'"  AND del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false )
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 if( $c_id ==$e_designation)
 $designation_detail=htmlentities($category_name,ENT_QUOTES);

 }
 }


echo '<h4>'.$staff_id.' - '.$staff_name.' | '.$designation_detail.' - '.$subject_specialization_detail.' </h4><table class="table table-bordered total_leave" style="margin:0px;"><tr>
<td width="18%" height="35" class="text-right">Working Days</td>
<td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['total']+0).'</strong></td>
<td width="10%" class="text-right">Present</td>
<td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['present']+0).'</strong></td>
<td width="8%" class="text-right">Leave</td>
<td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['leave']+0).'</strong></td>
<td width="8%" class="text-right">Absent</td>
<td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['absent']+0).'</strong></td>
<td width="8%" class="text-right">Late</td>
<td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['late']+0).'</strong></td>
<td width="12%" class="text-right">Permission</td>
<td width="5%" bgcolor="#f4f4f4" ><strong>'.($total_att_array['per']+0).'</strong></td>
</tr></table>'.$calendar;
/*
            $att_current_date=date('Y-m-d',$att_from_date);
            for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
            {
              $att_current_date=date('Y-m-d',$m);
              $attendance_status=getAttendance($st_id,$staff_id,$att_current_date,$late_permission);
              $abg='';
              if(strtolower($attendance_status['s'])=='h')
              $abg=' bgcolor="#F4F4f4" ';
              $attendance_details.='<tr '.$abg.'>
                <td height="35">'.date('d-m-Y l',strtotime($att_current_date)).'</td>
                <td class="text-center">'.$attendance_status['s'].'</td>
                </tr>';
            }
            $attendance_details.='</tbody></table>
            </div></div>';*/
            $attendance_details.='
            <p>
            <strong style="font-size:18px;">Note:</strong> &nbsp;  &nbsp;
            <strong style="font-size:18px;">X</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">/</strong> &nbsp;Forenoon Present &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">\\</strong> &nbsp;Afternoon Present &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">L</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">A</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">H</strong> &nbsp;Holiday &nbsp; | &nbsp;  &nbsp;<br>
            <strong style="font-size:18px;">FN</strong> &nbsp;Forenoon &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">AN</strong> &nbsp;Afternoon &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">Pr</strong> &nbsp;Present &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">Ab</strong> &nbsp;Absent &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">Le</strong> &nbsp;Leave &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">Pe</strong> &nbsp;Permission &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">La</strong> &nbsp;Late &nbsp; | &nbsp;  &nbsp;<br>
            <strong style="font-size:18px;">CL</strong> &nbsp;Casual Leave &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">EL</strong> &nbsp;Earned Leave &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">OD</strong> &nbsp;On Duty &nbsp; | &nbsp;  &nbsp;
            <strong style="font-size:18px;">LOP</strong> &nbsp;Loss of Pay
            </p>
            </div>';
            }

          }
          echo $attendance_details;
}


        ?>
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

 


   <?PHP   echo $basic_js_details_array['basic']; ?>
  

  </body>
</html>
