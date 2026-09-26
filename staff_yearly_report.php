<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $staff_id_ref=$_POST['staff_id'];
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date'];
 $postdata=addslashes($staff_id_ref.' __ '.$from_date_ref.' __ '.$to_date_ref);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}
else {
$from_date_ref=date('d-m-Y', strtotime('-1 month +1 day'));
$to_date_ref=date('d-m-Y');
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
<style>
.att_vtext{
  -webkit-transform-origin: 100% 100%;
  -webkit-transform: rotate(270deg);
  -moz-transform: rotate(270deg);
  -o-transform: rotate(270deg);
  width: 5px;
  height: 7px;
  font-size:10px;
}
.att_report_span table { background: #FFF;  }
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-12 student_container2">

      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
<div class="form">
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Staff ID
        </label>
        <div class="col-sm-3">
          <select name="staff_id" id="staff_id"  class="form-control"   required>
          <?PHP
          $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 ORDER BY staff_name ASC,  staff_initial ASC";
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
          $staff_name=trim($staff_title.' '.$staff_name.' '.$staff_initial).' | '.$staff_id;
          if($st_id==$staff_id_ref)
          echo '<option value="'.$st_id.'" selected>'.$staff_name.'</option>';
          else
          echo '<option value="'.$st_id.'">'.$staff_name.'</option>';
          }

          ?>
        </select>
        </div>
      </div>


      <div class="form-group ">
        <label  class="control-label col-sm-2"> Date </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" /></div>
        <div class="col-sm-2">
          <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />  </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-8">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button>
        <?PHP
          if($_POST['Submit']=='Generate' && $staff_id_ref  && $from_date_ref && $to_date_ref)
          { ?>
      &nbsp;&nbsp; &nbsp; <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','0','')" />
      <?PHP
      $att_header=array();
    //  $att_header[1]='<strong>Attendance Report</strong>';
    // $att_header[2]=$from_date_ref.' to '.$to_date_ref;


} ?>
     </div>
      </div>


      <div id="form_details_panel">

            <?PHP
              if($_POST['Submit']=='Generate' && $staff_id_ref   && $from_date_ref && $to_date_ref)
              {


         $sql_search="SELECT id, staff_id, staff_name, staff_initial, staff_title, staff_gender, job_category,  att_category  FROM staff_profile_tb WHERE del=1 AND id='$staff_id_ref' AND (releaving_date>'$from_date_ref' OR releaving_date='0000-00-00') ";
         $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
		 $staff_photo_link="";
$path1="";

         if( mysqli_num_rows($result_search)>0)
         {
           $row_search=mysqli_fetch_array($result_search);
           $st_id=$row_search[0];
           $staff_id=$row_search[1];
           $staff_name=$row_search[2];
           $staff_initial=$row_search[3];
           $staff_title=$row_search[4];
           $staff_gender=$row_search[5];
           $job_category=$row_search[6];
           $att_category=$row_search[7];

 $path1="files/staff_idcard/".$staff_id.".png";
  if(file_exists($path1))
  $staff_photo_link="<img src='$path1' width=80 height=80 />";

$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$banner_image=$row_c_academic['banner_image'];
if($banner_image)
$i_logo_link="<img src='img/global_images/$banner_image'  />"; 


           include_once('staff_attendance.php');
           ///////////////////Get Attendance Setup/////////////////////
           $leave_ava_month=date('Y-m-d');
           $late_permission=getLPTime($att_category);
           //$req_from_month=date('Y-m-d',strtotime($from_date_ref));
           $req_from_month = date('Y-m-d', strtotime($from_date_ref ?? ''));
           $req_to_month=date('Y-m-d',strtotime($to_date_ref));

           $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$req_from_month' AND (A.to_date>='$req_from_month' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
           $job_designation=$row_cat[0];
           $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_dept_master AS B ON A.department=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$req_from_month' AND (A.to_date>='$req_from_month' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
           $job_department=$row_cat[0];
           if($job_designation=='')
           {
           $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
           $job_designation=$row_cat['category_name'];
           }
        /*  $calendar_staff1='<div class="sy-att_staff_con" style="float:left"><strong   class="sy-att_staff_name">'.stripslashes($staff_name).' '.$staff_initial.'</strong><br>'.$staff_id.' | '.stripslashes($job_designation).' | '.stripslashes($job_department).' Department <br> <strong>Attendance Report</strong><br> '.$from_date_ref.' to '.$to_date_ref.'</div><div style="margin:0px 0px 0px 30px">'.$staff_photo_link.'</div>';
		   $calendar_staff='<p class="sy-att_staff_con" ><strong   class="sy-att_staff_name">'.stripslashes($staff_name).' '.$staff_initial.'</strong><br>'.$staff_id.' | '.stripslashes($job_designation).'<br>'.stripslashes($job_department).' </p>';*/

		$calendar_staff_header='<div id="printingHeader" style="display:block;width:100%!important"><div  class="first-page">
<table class="header_table" cellspacing="0" cellpadding="0" border="0" width="100%">
    <tbody>
<tr>
      <td valign="middle" height="70" width="70%">'.$i_logo_link.'</td>
      <td nowrap="nowrap" valign="top" align="right" width="23%" ><div class="promote_card"> <p class="title"></p><div class="sy-att_staff_con" ><strong   class="sy-att_staff_name">'.stripslashes($staff_name?? '').' '.$staff_initial.'</strong><br>'.$staff_id.' | '.stripslashes($job_designation?? '').' | '.stripslashes($job_department?? '').' Department <br> <strong>Attendance Report</strong><br> '.$from_date_ref.' to '.$to_date_ref.'</div></div></td>
	  <td width="7%"  align="right"><div >'.$staff_photo_link.'</div></td>
    </tr>
  </tbody></table>
 </div>
</div>';
          $calendar='';


           $att_from_date=strtotime($req_from_month);
           $att_to_date=strtotime($req_to_month);
           $lop_list=calDefaulterPending($st_id,$staff_id,$late_permission,$req_from_month,$req_to_month,1);

           $table_details=array();
           $day_array=array( 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su');
           $table_header='<tr  bgcolor="#DDDDDD"><th width="30">D\M</th>';
           $hcounter=1;
           for($i=0;$i<5;$i++)
           {
             foreach($day_array as $day)
             {
               $table_body[$hcounter]='<tr '.($day=='Su'?'bgcolor="#DDDDDD"':'').'><td width="60">'.$day.'</td>';
               $hcounter++;
             }
           }
            $table_body[$hcounter]='<tr><td>Mo</td>';
            $hcounter++;
            $table_body[$hcounter]='<tr><td>Tu</td>';
            $hcounter++;

            $table_footer['tw']='<tr bgcolor="#F4F4F4"><td><strong>TW</strong></td>';
            $table_footer['pr']='<tr bgcolor="#F4F4F4"><td><strong>Pr</strong></td>';
            $table_footer['le']='<tr bgcolor="#F4F4F4"><td><strong>Le</strong></td>';
            $table_footer['pe']='<tr bgcolor="#F4F4F4"><td><strong>Pe</strong></td>';
            $table_footer['la']='<tr bgcolor="#F4F4F4"><td><strong>La</strong></td>';



           $str_f_month=strtotime(date('Y-m',strtotime($req_from_month)).'-01');
           $str_t_month=strtotime(date('Y-m',strtotime($req_to_month)).'-01');

           $month_fmy=date('Y-m-',strtotime($req_from_month));
           $month_fd=date('d',strtotime($req_from_month));
           $month_tmy=date('Y-m-',strtotime($req_to_month));
           $month_td=date('d',strtotime($req_to_month));

           $cur_month=date('Y-m-d',$str_f_month);
           $final_total_att_array=array();
           $con_leave_count=0;
           $con_leave_array=array();
           for($month_str=$str_f_month;$month_str<=$str_t_month;$month_str=strtotime(date('Y-m-d',strtotime($cur_month.' +1 month'))))
           {
               $cur_month=date('Y-m-d',$month_str);
               $cm=date('Y-m-',$month_str);
               $table_header.='<th colspan="2">'.date('M-y',$month_str).'</th>';
               $counter=1;
               $present_day = date('N',$month_str);
               $days_in_month = date('t',$month_str);

               for($j = 1; $j < $present_day; $j++)
               {
                 $table_body[$counter].= '
                <td style="border-top:none; border-bottom:none; border-right:none;">&nbsp;</td>
                <td style="border-top:none; border-bottom:none; border-left:none;">&nbsp;</td>';
                 $counter++;
               }
               $total_att_array=array();
               for($day_no = 1; $day_no <= $days_in_month; $day_no++)
               {
                 $att_status='-';
                 $acmd='';
                 if(($month_fmy!=$cm && $month_tmy!=$cm) || ($month_fmy==$cm && $day_no>=$month_fd) || ($month_tmy==$cm && $day_no<=$month_td) ){

                 $m=strtotime($cm.($day_no<10?'0':'').$day_no);
                 $cur_date=date('Y-m-d',$m);
                 $cday=date('N',$m);

                 $attendance_status1=getAttendance($st_id,$staff_id,$cur_date,$late_permission);
                 $attendance_status=modifiedAttendance($st_id,$staff_id,$cur_date,$late_permission,$attendance_status1,1);
                 //$staff_period=getStaffPeriod($st_id, $cur_date);
                // $total_att_array['allocated_prd']+=($staff_period['m']+$staff_period['e']);
                 $acmd='';
                 $acmd_tmp='';
                 $text_align_str='';// float:right; text-align:right; ';
                 $att_status=$attendance_status['s'];
                 $m_present=$e_present=0;
                 if(strtolower($attendance_status['s'])=='h')
                 {
                   $attendance_status['m']="h";
                   $attendance_status['e']="h";
                   $m_present=$e_present=1;
                  if($attendance_status['h_str'] && $attendance_status['msinfo']=='')
                  $attendance_status['msinfo']=$attendance_status['h_str'];
                  if($attendance_status['msinfo']=='')
                  $attendance_status['msinfo']='HW';
                  $text_align_str='';
                 }

                 if(in_array($m,$lop_list['m']??[])==true && in_array($m,$lop_list['e']??[])==true)
                  $attendance_status['msinfo']='Ab';
                 else if(in_array($m,$lop_list['m']??[])==true)
                  $attendance_status['msinfo']='<span style="FN:Ab';
                 else if(in_array($m,$lop_list['e']??[])==true)
                  $attendance_status['msinfo']='AN:Ab';

                  $total_att_array['total_days']++;




                  if(in_array($m,$lop_list['m']??[])==true)
                  {
                    $attendance_status['m']='a';
                    $total_att_array['absent']+=0.5;
                    $total_att_array['total']+=0.5;
                    $final_total_att_array[$cday]['absent']+=0.5;
                    $final_total_att_array[$cday]['total']+=0.5;
                  }
                  else {
                     if($attendance_status['m']=='la')
                     {
                     $total_att_array['late']+=1;
                     $final_total_att_array[$cday]['late']+=1;
                     }
                     if($attendance_status['m']=='pe')
                     {
                     $total_att_array['per']+=1;
                     $final_total_att_array[$cday]['per']+=1;
                     }
                     if($attendance_status['m']=='a')
                     {
                     $total_att_array['absent']+=0.5;
                     $final_total_att_array[$cday]['absent']+=0.5;
                     }
                     if($attendance_status['attopt']['m']=='od')
                     {
                     $total_att_array['od']+=0.5;
                     $final_total_att_array[$cday]['od']+=0.5;
                     }
                     else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='cl')
                     {
                     $total_att_array['cl']+=0.5;
                     $final_total_att_array[$cday]['cl']+=0.5;
                     }
                     else if($attendance_status['m']=='le' && $attendance_status['attopt']['m']=='el')
                     {
                     $total_att_array['el']+=0.5;
                     $final_total_att_array[$cday]['el']+=0.5;
                     }
                     else if($attendance_status['m']!='h' && $attendance_status['m']!='a' && $attendance_status['m']!='le')
                     {
                     $total_att_array['present']+=0.5;
                     $final_total_att_array[$cday]['present']+=0.5;
                     $m_present=1;
                    // $total_att_array['attended_prd']+=$staff_period['m'];
                     }
                     if($attendance_status['m']!='h')
                     {
                     $total_att_array['total']+=0.5;
                     $final_total_att_array[$cday]['total']+=0.5;
                     }

                     if($attendance_status['msrc']=='lr')
                     {
                     $total_att_array['app_frm_leave']+=0.5;
                     $final_total_att_array[$cday]['app_frm_leave']+=0.5;
                     }
                     else if($attendance_status['msrc']=='dr')
                     {
                     $total_att_array['app_frm_defaulter']+=0.5;
                     $final_total_att_array[$cday]['app_frm_defaulter']+=0.5;
                     }
                     else if($attendance_status['msrc']=='pr')
                     {
                     $total_att_array['app_frm_permission']++;
                     $final_total_att_array[$cday]['app_frm_permission']++;
                     }

                     if($attendance_status['m']=='pe' && $attendance_status['msrc']=='dr')
                     {
                     $total_att_array['app_post_permission']++;
                     $final_total_att_array[$cday]['app_post_permission']++;
                     }
                     else if($attendance_status['m']=='a' && $attendance_status['msrc']=='dr')
                     {
                     $total_att_array['app_post_defaulter']+=0.5;
                     $final_total_att_array[$cday]['app_post_defaulter']+=0.5;
                     }
                   }
                   if(in_array($m,$lop_list['e']??[])==true)
                   {
                     $attendance_status['e']='a';
                     $total_att_array['absent']+=0.5;
                     $total_att_array['total']+=0.5;
                     $final_total_att_array[$cday]['absent']+=0.5;
                     $final_total_att_array[$cday]['total']+=0.5;
                   }
                   else {
                     if($attendance_status['e']=='la')
                     {
                     $total_att_array['late']+=1;
                     $final_total_att_array[$cday]['late']+=1;
                     }
                     if($attendance_status['e']=='pe')
                     {
                     $total_att_array['per']+=1;
                     $final_total_att_array[$cday]['per']+=1;
                     }
                     if($attendance_status['e']=='a')
                     {
                     $total_att_array['absent']+=0.5;
                     $final_total_att_array[$cday]['absent']+=0.5;
                     }

                     if($attendance_status['attopt']['e']=='od')
                     {
                     $total_att_array['od']+=0.5;
                     $final_total_att_array[$cday]['od']+=0.5;
                     }
                     else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='cl')
                     {
                     $total_att_array['cl']+=0.5;
                     $final_total_att_array[$cday]['cl']+=0.5;
                     }
                     else if($attendance_status['e']=='le' && $attendance_status['attopt']['e']=='el')
                     {
                     $total_att_array['el']+=0.5;
                     $final_total_att_array[$cday]['el']+=0.5;
                     }
                     else if($attendance_status['e']!='h' && $attendance_status['e']!='a' && $attendance_status['e']!='le')
                     {
                     $total_att_array['present']+=0.5;
                     $final_total_att_array[$cday]['present']+=0.5;
                     $e_present=1;
                     //$total_att_array['attended_prd']+=$staff_period['e'];
                     }
                     if($attendance_status['e']!='h')
                     {
                     $total_att_array['total']+=0.5;
                     $final_total_att_array[$cday]['total']+=0.5;
                     }

                     if($attendance_status['esrc']=='lr')
                     {
                     $total_att_array['app_frm_leave']+=0.5;
                     $final_total_att_array[$cday]['app_frm_leave']+=0.5;
                     }
                     else if($attendance_status['esrc']=='dr')
                     {
                     $total_att_array['app_frm_defaulter']+=0.5;
                     $final_total_att_array[$cday]['app_frm_defaulter']+=0.5;
                     }
                     else if($attendance_status['esrc']=='pr')
                     {
                     $total_att_array['app_frm_permission']++;
                     $final_total_att_array[$cday]['app_frm_permission']++;
                     }

                     if($attendance_status['e']=='pe' && $attendance_status['esrc']=='dr')
                     {
                     $total_att_array['app_post_permission']++;
                     $final_total_att_array[$cday]['app_post_permission']++;
                     }
                     else if($attendance_status['e']=='a' && $attendance_status['esrc']=='dr')
                     {
                     $total_att_array['app_post_defaulter']+=0.5;
                     $final_total_att_array[$cday]['app_post_defaulter']+=0.5;
                     }

                     if($m_present==0)
                     $con_leave_count+=0.5;
                     else if($m_present==1 && $con_leave_count>0) {
                         if($con_leave_count>2)
                         $con_leave_count=3;
                         $con_leave_array["$con_leave_count"]++;
                         $con_leave_count=0;
                     }

                     if($e_present==0)
                     $con_leave_count+=0.5;
                     else if($e_present==1 && $con_leave_count>0) {
                         if($con_leave_count>2)
                         $con_leave_count=3;
                         $con_leave_array["$con_leave_count"]++;
                         $con_leave_count=0;
                     }



                   }
                     $total_att_array['app_frm_permission']+=$attendance_status['pe'];
                     $final_total_att_array[$cday]['app_frm_permission']+=$attendance_status['pe'];
                     $att_status=call_attendance_flag($attendance_status['m'],$attendance_status['e']);
                     ///  echo '<br>'.$cur_date.':'.$attendance_status['m'].'-'.$attendance_status['e'];
                     $total_att_array['per']+=$attendance_status['pe'];
                     $final_total_att_array[$cday]['per']+=$attendance_status['pe'];

                     if($attendance_status['msinfo'])
                     $acmd='<span class="sy-att_status" style="'.$text_align_str.'"> '.$attendance_status['msinfo'].'</span>';


                   }

                   $table_body[$counter].= '<td width="10" bgcolor="#F4F4F4" align="right">'.$day_no.'</td>
                   <td width="10" nowrap style=" white-space: nowrap;" ><strong class="sy-att">'.strtoupper(strtolower($att_status)).'</strong>
                   '.$acmd.'</td>';
                   $counter++;
               }

               if($counter<$hcounter)
               {
                 for($j = $counter; $j < $hcounter; $j++)
                 {
                  if($counter==($hcounter-1))
                   $table_body[$counter].= '
                 <td style="border-top:none; border-right:none;">&nbsp;</td>
                 <td style="border-top:none; border-left:none;">&nbsp;</td>';
                 else
                  $table_body[$counter].= '
               <td style="border-top:none; border-bottom:none; border-right:none;">&nbsp;</td>
               <td style="border-top:none; border-bottom:none; border-left:none;">&nbsp;</td>';
                   $counter++;
                 }
               }

          $table_footer['tw'].='<td colspan="2" class="sy-att_tot">'.($total_att_array['total']+0).'</td>';
          $table_footer['pr'].='<td colspan="2" class="sy-att_tot">'.($total_att_array['present']+0).'</td>';
          $table_footer['le'].='<td colspan="2" class="sy-att_tot">'.($total_att_array['absent']+0).'</td>';
          $table_footer['pe'].='<td colspan="2" class="sy-att_tot">'.($total_att_array['per']+0).'</td>';
          $table_footer['la'].='<td colspan="2" class="sy-att_tot">'.($total_att_array['late']+0).'</td>';

          if($con_leave_count>0) {
            if($con_leave_count>2)
            $con_leave_count=3;
            $con_leave_array["$con_leave_count"]++;
            $con_leave_count=0;
         }

               $final_total_att_array['total_days']+=$total_att_array['total_days']+0;
               $final_total_att_array['total']+=$total_att_array['total']+0;
               $final_total_att_array['present']+=$total_att_array['present']+0;
               $final_total_att_array['cl']+=$total_att_array['cl']+0;
               $final_total_att_array['el']+=$total_att_array['el']+0;
               $final_total_att_array['od']+=$total_att_array['od']+0;
               $final_total_att_array['absent']+=$total_att_array['absent']+0;
               $final_total_att_array['per']+=$total_att_array['per']+0;
               $final_total_att_array['late']+=$total_att_array['late']+0;
               $final_total_att_array['app_frm_leave']+=$total_att_array['app_frm_leave']+0;
               $final_total_att_array['app_frm_defaulter']+=$total_att_array['app_frm_defaulter']+0;
               $final_total_att_array['app_frm_permission']+=$total_att_array['app_frm_permission']+0;
               $final_total_att_array['allocated_prd']+=$total_att_array['allocated_prd']+0;
               $final_total_att_array['attended_prd']+=$total_att_array['attended_prd']+0;
               $final_total_att_array['app_post_defaulter']+=$total_att_array['app_post_defaulter']+0;
               $final_total_att_array['app_post_permission']+=$total_att_array['app_post_permission']+0;




           }
           $calendar .= '<table cellpadding="5" cellspacing="0" border="0" class="table table-bordered" width="100%"><thead>'.$table_header.'<tr></thead><tbody>';
           for($i=1;$i<$hcounter;$i++)
           {
              $calendar.=$table_body[$i].'</tr>';
           }
              $calendar.=$table_footer['tw'].'</tr>'.$table_footer['pr'].'</tr>'.$table_footer['le'].'</tr>'.$table_footer['pe'].'</tr>'.$table_footer['la'].'</tr>'.'</tbody><tfoot>'.$table_header.'<tr></tfoot></table>';



              $total_no_days=$final_total_att_array['total_days']+0;
              $total_att_working_days=$final_total_att_array['total']+0;
              $total_att_present=$final_total_att_array['present']+0;
              $total_att_cl=$final_total_att_array['cl']+0;
              $total_att_el=$final_total_att_array['el']+0;
              $total_att_od=$final_total_att_array['od']+0;
              $total_att_absent=$final_total_att_array['absent']+0;
              $total_att_permission=$final_total_att_array['per']+0;
              $total_att_late=$final_total_att_array['late']+0;
              $total_req_from_leave=$final_total_att_array['app_frm_leave']+0;
              $total_req_from_defaulters=$final_total_att_array['app_frm_defaulter']+0;
              $total_req_from_permission=$final_total_att_array['app_frm_permission']+0;
              $total_allocated_prd=$final_total_att_array['allocated_prd']+0;
              $total_attended_prd=$final_total_att_array['attended_prd']+0;
              $total_req_post_defaulters=$final_total_att_array['app_post_defaulter']+0;
              $total_req_post_permission=$final_total_att_array['app_post_permission']+0;

              $calendar.='
              <p style="font-size:10px;">
              <strong>Note:</strong> &nbsp;
              <strong>X</strong> &nbsp;Present &nbsp; | &nbsp;
              <strong>L</strong> &nbsp;Leave &nbsp; | &nbsp;
              <strong>A</strong> &nbsp;Absent &nbsp; | &nbsp;
              <strong>H</strong> &nbsp;Holiday &nbsp; | &nbsp;
              <strong>/</strong> &nbsp;FN Present &nbsp; | &nbsp;
              <strong>\\</strong> &nbsp;AN Present &nbsp; | &nbsp;
              <strong>Pr</strong> &nbsp;Present &nbsp; | &nbsp;
              <strong>Ab</strong> &nbsp;Absent &nbsp; | &nbsp;
              <strong>Pe</strong> &nbsp;Permission &nbsp; | &nbsp;
              <strong>La</strong> &nbsp;Late &nbsp;
              </p>';
              $calendar_staff=$calendar_staff_header.'

              <table cellpadding="0" cellspacing="0" border="0" width="100%"  >
              <tr>
              <td width="20%" align="left" valign="top"  > <table  style="margin:0px;"  cellpadding="8" cellspacing="0" border="0"   class="table table-bordered" width="100%">
              <tr bgcolor="#F4F4F4">
              <td width="33%" > Total no. of <br>Days</td>
              <td width="33%" > No. of Working <br>Days</td>
              <td width="33%" > Present</td>

              </tr>
            <tr>
            <td > <h4 style="font-size:4em;margin: 0px;">'.$total_no_days.'</h4> </td>
            <td > <h4 style="font-size:4em;margin: 0px;">'.$total_att_working_days.'</h4> </td>
            <td > <h4 style="font-size:4em;margin: 0px;">'.$total_att_present.'</h4> </td>

            </tr>
              </table></td>
              <td width="5%" align="left" valign="top"  >  </td>
              <td width="30%" align="center" valign="top">
              <table  style="margin:0px;"  cellpadding="2" cellspacing="0" border="0"   class="table table-bordered" width="100%">
              <tr bgcolor="#F4F4F4">
              <td width="20%" height="23"> </td>
              <td width="10%" >Tot </td>
              <td width="10%" >Mo </td>
              <td width="10%" >Tu </td>
              <td width="10%" >We </td>
              <td width="10%" >Th </td>
              <td width="10%" >Fr </td>
              <td width="10%" >Sa </td>
              <td width="10%" >Su </td>
              </tr>

              <tr>
              <td height="18">W.Days </td>
              <td align="right" nowrap><strong>'.$total_att_working_days.'</strong> &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[1]['total']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[2]['total']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[3]['total']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[4]['total']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[5]['total']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[6]['total']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[7]['total']+0).' &nbsp;</td>
              </tr>

              <tr>
              <td height="18">Present </td>
              <td align="right" nowrap><strong>'.$total_att_present.'</strong> &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[1]['present']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[2]['present']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[3]['present']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[4]['present']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[5]['present']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[6]['present']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[7]['present']+0).' &nbsp;</td>
              </tr>

              <tr>
              <td height="18">Leave </td>
              <td align="right" nowrap><strong>'.($total_att_cl+$total_att_el+$total_att_absent).'</strong> &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[1]['absent']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[2]['absent']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[3]['absent']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[4]['absent']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[5]['absent']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[6]['absent']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[7]['absent']+0).' &nbsp;</td>
              </tr>

              <tr>
              <td height="18">Permission </td>
              <td align="right" nowrap><strong>'.$total_att_permission.'</strong> &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[1]['per']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[2]['per']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[3]['per']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[4]['per']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[5]['per']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[6]['per']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[7]['per']+0).' &nbsp;</td>
              </tr>

              <tr>
              <td height="18">Late </td>
              <td align="right" nowrap><strong>'.$total_att_late.'</strong> &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[1]['late']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[2]['late']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[3]['late']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[4]['late']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[5]['late']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[6]['late']+0).' &nbsp;</td>
              <td align="right" nowrap>'.($final_total_att_array[7]['late']+0).' &nbsp;</td>
              </tr>


              </table>
               </td>

               <td width="5%" align="left" valign="top"  >  </td>

              <td width="15%" align="left" valign="top"  >
              <table  style="margin:0px;"  cellpadding="2" cellspacing="0" border="0"   class="table table-bordered" width="100%">
              <tr bgcolor="#F4F4F4">
              <td width="20%" height="23">Leave </td>
              <td width="10%" >Tot </td>
              </tr>


              <tr>
              <td width="20%" height="18">0.5 Day </td>
              <td width="10%" align="right">'.($con_leave_array["0.5"]+0).' &nbsp;</td>
              </tr>
              <tr>
              <td height="18" nowrap>1 Day </td>
              <td align="right" nowrap>'.($con_leave_array["1"]+0).' &nbsp;</td>
              </tr>
              <tr>
              <td height="18" nowrap>1.5 Days </td>
              <td align="right" nowrap>'.($con_leave_array["1.5"]+0).' &nbsp;</td>
              </tr>
              <tr>
              <td height="18" nowrap>2 Days </td>
              <td align="right" nowrap>'.($con_leave_array["2"]+0).' &nbsp;</td>
              </tr>
              <tr>
              <td height="18" nowrap>&gt; 2 Days </td>
              <td align="right" nowrap>'.($con_leave_array["3"]+0).' &nbsp;</td>
              </tr>
              </table>
              </td>
              <td width="5%" align="left" valign="top"  >
              </td>

              <td width="20%" align="left" valign="top"  > <table  style="margin:0px;"  cellpadding="4" cellspacing="0" border="0"   class="table table-bordered" width="100%">
            <tr>
            <td height="20"  align="left" valign="top" width="90%"> OD</td>
            <td align="right" valign="top" class="sy-att_tot" width="10%">'.$total_att_od.' </td>
            </tr>

           <tr>
              <td height="20" align="left" valign="top" > Defaulter</td>
              <td align="right" valign="top" class="sy-att_tot">'.$total_req_from_defaulters.' </td></tr>
            <tr>
            <td height="20" align="left" valign="top" nowrap> Pre Approval L/Pe</td>
            <td align="right" valign="top"  class="sy-att_tot" >'.$total_req_from_leave.'/'.$total_req_from_permission.' </td>
            </tr>


            <tr>
            <td height="20" align="left" valign="top" nowrap> Post Approval L/Pe</td>
            <td align="right" valign="top"  class="sy-att_tot">'.$total_req_post_defaulters.'/'.$total_req_post_permission.'  </td>
            </tr>
            </table></td>


              </tr>
              </table><br>';



                      echo $calendar_staff.$calendar;

                  }
              }



            ?>

                </div>
    </div>
        </div>

</section>
    </div>


    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script>
$(document).ready(function() {
$('#staff_id').multipleSelect({filter: true, single: true});
setDatepicker("#from_date","#to_date");
 });


function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0 });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  , endDate: "<?PHP echo date('d-m-Y') ?>" });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0 ,   endDate: "<?PHP echo date('d-m-Y') ?>"   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'" , endDate: "<?PHP echo date('d-m-Y') ?>"  });
}
});

}

   </script>
  </body>
</html>
