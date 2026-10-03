<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_staff_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
  if($_POST['update']=='Confirm')
  {
  $att_status=$_POST['att_status'];
  $l_comments=$_POST['l_comments'];
  $rid=$_POST['rid'];
  $ref_id=$_POST['ref_id'];
  $att_status=addslashes($att_status);
  $l_comments=addslashes($l_comments);
  $rid=addslashes($rid);
  $inital_status='NONE';
  if($rid && is_numeric($rid)){
  $sql_istatus=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  status FROM stu_att_defaulter where id='$rid'"));
  $inital_status=$sql_istatus[0];
  $sql_query='UPDATE stu_att_defaulter  SET
    comments= "'.$l_comments.'",
  	status= "'.$att_status.'",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$rid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  if($result)
  {

  $sql_query='UPDATE stu_att_defaulter_more  SET
  status= "'.$att_status.'",
  updated_dt= "'.$a_user_dt.'",
  updated_ip= "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where request_id = "'.$rid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
for($i=0;$i<sizeof($ref_id);$i++)
{
  $att_m_temp='att_m_'.$i;
  $att_e_temp='att_e_'.$i;
  $att_m=$_POST[$att_m_temp];
  $att_e=$_POST[$att_e_temp];
  $frid=$ref_id[$i];

  $a_od=0;
  $a_cl=0;
  $a_el=0;
  $a_lop=0;
  $a_off=0;
  $a_hol=0;
  $att_m_s=strtolower($att_m);
  $att_e_s=strtolower($att_e);
  if($att_m_s=='ab')$a_lop+=0.5;
  else if($att_m_s=='od')$a_od+=0.5;

  if($att_e_s=='ab')$a_lop+=0.5;
  else if($att_e_s=='od')$a_od+=0.5;


  if($frid && is_numeric($frid)){
  $sql_query='UPDATE stu_att_defaulter_more  SET
    m_att= "'.$att_m.'",
  	e_att= "'.$att_e.'",
    od_days= "'.$a_od.'",
    lop_days= "'.$a_lop.'",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$frid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
}

if($att_status>0)
{
    $leave_type_array=array('a'=>'Absent', 'ab'=>'Absent', 'la' => 'Late', 'pe' => 'Permission', 'p' => 'Present');
    $status_flag=array('id' => 'DR', 1 => 'Approved', 2 => 'Rejected');
    $sms_title_allow=array(1 => 'Student Defaulter - Approve', 2 => 'Student Defaulter - Reject');
    $sql_request=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.request_id, A.student_id, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.mobile_no, A.id, A.leave_type, A.leave_stype FROM stu_att_defaulter AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.id='$rid'"));
    $sms_reqid=$sql_request[0];
    $sms_sid=$sql_request[1];
    $sms_status=$sql_request[2];
    $sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="'.$sms_title_allow[$sms_status].'"'))+0;
    if($inital_status!=$sms_status && $sms_status>0 && $sms_allow>0)
    {
         $sms_staff_id=$sql_request[3];
         $sms_staff_name=$sql_request[4];
         $sms_staff_initial=$sql_request[5];
         $sms_staff_title=$sql_request[6];
         $sms_mobile_no=$sql_request[7];
         $sms_req_id=$sql_request[8];
         $sms_leave_type=$sql_request[9];
         $sms_leave_stype_tmp=$sql_request[10];
         include_once('sms_sender.php');
         $sms_mobile_no=str_replace(' ','',$sms_mobile_no);
         if($sms_mobile_no)
         {
             $sms_leave_type=strtolower($leave_type_array[$sms_leave_type]);
             $sms_leave_stype=explode(':',$sms_leave_stype_tmp);
             $sms_leave_stype[0]=trim(strtolower($sms_leave_stype[0]));
             if($sms_leave_stype[0]=='od')
             $sms_leave_type="OD";
             else if($sms_leave_stype[0]=='off')
             $sms_leave_type="OFF";

             $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_att_defaulter_more WHERE del=1 AND request_id='$sms_req_id' ORDER BY req_date ASC");
             $leave_info_string='';
             while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
             {
              $req_date=$row_leave['req_date'];
              $r_session=$row_leave['r_session'];
              $r_m_att=$row_leave['m_att'];
              $r_e_att=$row_leave['e_att'];
              $r_a_info=$row_leave['a_info'];
              $ref_id=$row_leave['id'];

              if($leave_type_array[$r_m_att])
              $r_m_att=$leave_type_array[$r_m_att];
              if($leave_type_array[$r_e_att])
              $r_e_att=$leave_type_array[$r_e_att];

              $leave_date_tmp1=($r_m_att).(($r_m_att!=$r_e_att && ($r_e_att))? (($r_m_att)?" & ":"").($r_e_att):"");


              $leave_info_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." - ".$leave_date_tmp1.", ";

             }
             if($leave_info_string)
             $leave_info_string=' : '.substr($leave_info_string,0,-2);


            $sms_message="Dear Student, Your ".$sms_leave_type." defaulter request (".$status_flag['id'].$sms_reqid.") was ".$status_flag[$sms_status].$leave_info_string." -Principal";
            sendSMS($sms_mobile_no,$sms_message,'');
            $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_mobile_no', 'Defaulter', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
            $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
         }
    }
}

  $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Update', 'Successful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Please try again... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Update', 'Unsuccessful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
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


$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 ';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

$ref_ug_academic_year=$row_c_academic['ug_academic_year'];
$ref_uga_academic_year=$row_c_academic['uga_academic_year'];

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

  <style>#lop_opt td{ padding:2px;}
  .modal-dialog {
    width: 750px!important;
    } </style>
  </head>
  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>



    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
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



      <div class="col-sm-9" >
        <?PHP
          $from_date_ref=$_REQUEST['from_date'];
          $to_date_ref=$_REQUEST['to_date'];
          $status_ref=$_REQUEST['a_status'];
          $staffid_ref=$_REQUEST['a_staff'];
          if($status_ref==="")
          {
            $status_ref='0';
          }
        ?>

          <div class="row"><div class="col-sm-12 student_container2">
          <section class="card">

            <header class="card-heading">
            Filter
            </header>
          <div class="card-body">
          <div class="form">
            <div class="form-group ">
              <label  class="control-label col-sm-1">
              Staff
              </label>
              <div class="col-sm-3">
                <input name="a_staff" type="text" class="form-control" id="a_staff"  value="<?PHP echo $staffid_ref ?>" placeholder="Student ID" />
              </div>
            <label  class="control-label col-sm-1">
            Date
            </label>
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
            </div>

          </div>
          <div class="form-group ">
          <?PHP
           $c1=$c2=$c3='';
           if($status_ref=='2')
           $c3=' checked ';
           else if($status_ref=='1')
           $c2=' checked ';
           else
           $c1=' checked ';
          ?>
          <label  class="control-label col-sm-1">
          Status
          </label>
            <div class="col-sm-5">
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
           &nbsp; &nbsp; &nbsp; <button  type="submit" name="Submit" value="Search"   class="btn btn-info"  ><i class="uil uil-search  me-2"></i> Search</button>
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date(	A.from_date )>='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date(	A.from_date )<='$to_date' ";
            }
            if($staffid_ref)
            {
              $staffid_ref_list=explode(',',$staffid_ref);
              $staff_str='';
              foreach($staffid_ref_list as $stfid)
              {
                $stfid=trim($stfid);
                if($stfid)
                $staff_str.=' B.register_no="'.$stfid.'" OR ';
              }
              if($staff_str)
              $str_date_ref.=' AND ('.substr($staff_str,0,-3).' )';
            }

             if( $status_ref>=0 )
             {
            ?>
            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                               <div class="modal-dialog">
                                   <div class="modal-content">
                                       <div class="modal-header">
                                           <button type="button" class="close" data-dismiss="modal" aria-hidden="true" onclick="approve_content_data.innerHTML='';">&times;</button>
                                           <h4 class="modal-title">Approve</h4>
                                       </div>
                                       <div class="modal-body" id="approve_content_data" style="height:400px; overflow-y:auto;">

                                       </div>
                                       <div class="modal-footer">
                                           <button data-dismiss="modal" class="btn btn-default" type="button" onclick="approve_content_data.innerHTML='';">Close</button>
                                           <button class="btn btn-danger" type="submit" value="Confirm" name="update" >Confirm</button>
                                       </div>
                                   </div>
                               </div>
                           </div>

               <div  class="col-sm-6">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
            
            
            $year_coordinator=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  student_incharge_tb AS A INNER JOIN staff_profile_tb AS B ON A.incharge_staff=B.id WHERE A.del=1 AND B.del=1 AND B.staff_id="'.$a_username.'" AND ((A.academic_year="'.$ref_ug_academic_year.'") OR (A.academic_year="'.$ref_uga_academic_year.'")) '));
            
           //AND ((A.academic_year="'.$ref_ug_academic_year.'") OR (A.academic_year="'.$ref_uga_academic_year.'")) Added by nirmal on 24-02-2023
                  $y_course_id=$year_coordinator['course_id'];
                  $y_academic_year=$year_coordinator['academic_year'];          
                  $y_current_year=$year_coordinator['current_year'];   
                  
                  if($y_course_id==1)
                  $z_current_year="AND C.current_year='$y_current_year'";
                  else
                  $z_current_year="AND (C.current_year='1' OR C.current_year='2' OR C.current_year='3')";
                  
            
            //  $sql_section_region="SELECT A.id FROM stu_att_defaulter AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt ASC";
             
             $sql_section_region="SELECT A.id FROM stu_att_defaulter AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN student_academic_tb AS C ON B.register_no=C.register_no where A.del=1 AND B.del=1 AND C.del=1 AND A.created_dt>'2022-04-30 15:47:39' AND C.course_id='$y_course_id' AND C.academic_year='$y_academic_year' $z_current_year   AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt ASC";
             
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_status='.$status_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_staff='.$staffid_ref.'&';
              $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
              if($pagenation_details[1])
              $start=$pagenation_details[1];

            if(($start+$limit)>$total_pages)
            $current_count=$total_pages;
            else
            $current_count=($start+$limit);
            if($total_pages>0)
            echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
            else
            echo 'Showing 0 to 0 of 0 entries';
                            ?>
            </ul>
                        </div>
                      </div>

                      <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP


               $s_no=1;

                // $sql_fee="SELECT A.id, A.request_id, A.student_id, A.student_img, A.from_date, A.to_date, A.f_session, A.t_session, A.leave_for, A.leave_type, A.leave_auth, A.comments, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.course_id, B.academic_year  FROM stu_att_defaulter AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt ASC LIMIT  $start , $limit";
                $sql_fee="SELECT A.id, A.request_id, A.student_id, A.student_img, A.from_date, A.to_date, A.leave_for, A.comments, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.course_id,C.current_year, A.f_session, A.t_session, A.leave_type FROM stu_att_defaulter AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN student_academic_tb AS C ON B.register_no=C.register_no where A.del=1 AND A.created_dt>'2022-04-30 15:47:39' AND B.del=1 AND C.del=1 AND C.course_id='$y_course_id' AND C.academic_year='$y_academic_year' $z_current_year  AND A.status='$status_ref' $str_date_ref  ORDER BY A.created_dt ASC LIMIT  $start , $limit";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr bgcolor="#CCCCCC">
               		 <th width="10%">R.ID</th>
               		 <th width="25%">Student</th>
                   <th width="25%">Leave Date</th>
               		 <th width="15%">Days</th>
               		 <th width="15%">Status</th>
               		 <th width="10%"></th>
                   </tr></thead> ';
               $job_category_array=array();
               $counter=0;
               $status_name_array=array('Pending','Approve','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
            //   $r_id=$row_fee[0];
            //   $request_id=$row_fee[1];
            //   $st_id=$row_fee[2];
            //   $staff_img=$row_fee[3];
            //   $from_date=$row_fee[4];
            //   $to_date=$row_fee[5];
            //   $fsession=$row_fee[6];
            //   $tsession=$row_fee[7];
            //   $leave_for=$row_fee[8];
            //   $leave_opt=$row_fee[9];
            //   $leave_auth=$row_fee[10];
            //   $l_comments=$row_fee[11];
            //   $l_status=$row_fee[12];
            //   $staff_id=$row_fee[13];
            //   $staff_name=$row_fee[14];
            //   $staff_initial=$row_fee[15];
            //   $staff_title=$row_fee[16];
            //   $job_category=$row_fee[17];
            //   $academic_year=$row_fee[18];
            
                $r_id=$row_fee[0];
               $request_id=$row_fee[1];
               $st_id=$row_fee[2];
               $staff_img=$row_fee[3];
               $from_date=$row_fee[4];
               $to_date=$row_fee[5];
               $leave_for=$row_fee[6];
               $l_comments=$row_fee[7];
               $l_status=$row_fee[8];
               $staff_id=$row_fee[9];
               $staff_name=$row_fee[10];
               $staff_initial=$row_fee[11];
               $staff_title=$row_fee[12];
               $job_category=$row_fee[13];
               $stu_year=$row_fee[14];
               $fsession=$row_fee[15];
              $tsession=$row_fee[16];
              $leave_opt=$row_fee[17];

               $l_comments=stripslashes($l_comments);
               if($leave_opt=='a')
               $day_ses_str='day';
               else
               $day_ses_str='session';

               $fsn=$tsn='';
               if($leave_for=='lessone')
               {
                 if($fsession==$tsession && $fsession)
                 $fsn=' ('.$fsession.')';
               }
               else
               {
                 if($fsession=='AN') $fsn=' (AN)';
                 if($esession=='FN') $asn=' (FN)';
               }




               if($staff_title)$staff_title.='. ';
               $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
               if($job_category_array[$job_category]=='' && $job_category)
               {$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$job_category.'"'));
               $degree_name=$row_cat['degree_name'];
               $department_name=$row_cat['department_short_name'];
               if(trim($department_name))
               $department_name=' - '.$department_name;
               else
               $department_name='';
               $job_designation=$degree_name.$department_name;
               $job_category_array[$job_category]=$job_designation;
               }
               $job_category=$job_category_array[$job_category];


               if($from_date!='0000-00-00' && $from_date)
               $from_date=date('d-m-Y',strtotime($from_date));
               else
               $from_date='';
               if($to_date!='0000-00-00' && $to_date)
               $to_date=date('d-m-Y',strtotime($to_date));
               else
               $to_date='';
               if($from_date==$to_date)
               $to_date='';
               else
               $to_date=' - '.$to_date;






               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_att_defaulter_more WHERE del=1 AND request_id='$r_id' ORDER BY req_date ASC");
               $number_of_days=0;
               $leave_date_table='
                <table class="table table-bordered" id="lop_opt"><tr bgcolor="#F4F4F4"> <td colspan="3"> </td> <td> </td>
               </tr>';
               $leave_date_string='';
               $refc=0;
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $req_date=$row_leave['req_date'];
                 $r_session=$row_leave['r_session'];
                 $r_od_days=$row_leave['od_days'];
                 $r_lop_days=$row_leave['lop_days'];
                 $r_a_matt=$row_leave['a_matt'];
                 $r_a_eatt=$row_leave['a_eatt'];
                 $r_m_att=$row_leave['m_att'];
                 $r_e_att=$row_leave['e_att'];
                 $r_a_info=$row_leave['a_info'];
                 $ref_id=$row_leave['id'];

                 if($leave_opt=='a')
                 {
                 $number_of_days+=$r_od_days+$r_lop_days;
                 }
                 else {
                   $leave_type=$leave_opt;
                   if($r_session=='fullday')
                   $number_of_days+=2;
                   else
                   $number_of_days+=1;
                 }

                 $no_col=$bgcolor='';
                 if($refc%2==0)
                 $bgcolor=" bgcolor='#F4F4F4' ";

                 if($r_session=='fullday')
                   $no_col=' rowspan="2" ';
                 $leave_date_table.='<tr '.$bgcolor.'><td '.$no_col.'>'.
                 date('d M | D',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'').'<br>'.$r_a_info.'
                 <input type="hidden" name="ref_id['.$refc.']" value="'.$ref_id.'" /></td>
                 ';
                 $forenoon_string=$afternoon_string='';
                 if($r_session=='fullday' || $r_session=='forenoon')
                 {
                   $a1=$a2=$a3=$a4=$a5='';
                   $r_m_att=strtolower($r_m_att);
                   if($r_m_att=='p')$a1=' checked ';
                   else if($r_m_att=='la')$a2=' checked ';
                   else if($r_m_att=='pe')$a3=' checked ';
                   else if($r_m_att=='ab')$a4=' checked ';
                   else if($r_m_att=='od')$a5=' checked ';

                   $forenoon_string='
                   <label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="p" '.$a1.'/> P</label>
                   <label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="la" '.$a2.'/> La</label>
                   <label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="pe" '.$a3.'/> Pe</label>
                   <label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="AB" '.$a4.'/> AB</label>
                   <label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="OD" '.$a9.'/> OD</label>
                   ';

                 }
                 if($r_session=='fullday' || $r_session=='afternoon'){
                   $a1=$a2=$a3=$a4=$a5='';
                   $r_e_att=strtolower($r_e_att);
                   if($r_e_att=='p')$a1=' checked ';
                   else if($r_e_att=='la')$a2=' checked ';
                   else if($r_e_att=='pe')$a3=' checked ';
                   else if($r_e_att=='ab')$a4=' checked ';
                   else if($r_e_att=='od')$a5=' checked ';

                   $afternoon_string='
                   <label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="p" '.$a1.'/> P</label>
                   <label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="la" '.$a2.'/> La</label>
                   <label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="pe" '.$a3.'/> Pe</label>
                   <label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="AB" '.$a4.'/> AB</label>
                   <label><input class="form-check-input" name="att_e_'.$refc.'" type="radio" value="OD" '.$a9.'/> OD</label>
                   ';



                 }

                 $refc++;

                 if($r_session=='fullday')
                 {
                   $leave_date_table.='
                    <td>FN</td><td> '.strtoupper($r_a_matt).' </td><td>'.$forenoon_string.'</td></tr>
                    <tr '.$bgcolor.'><td>AN</td><td> '.strtoupper($r_a_eatt).' </td><td>'.$afternoon_string.'</td></tr>';
                 }
                 else
                 {
                  $leave_date_table.='
                   <td>'.ucwords(substr($r_session,0,1)).'N</td><td> '.strtoupper($r_a_matt).strtoupper($r_a_eatt).' </td><td>'.$forenoon_string.$afternoon_string.'</td></tr>
                  ';
                 }
                 $leave_date_string.=date('d M ',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : (".strtoupper($r_a_matt).(($r_a_matt!=$r_a_eatt && strtoupper($r_a_eatt))? (strtoupper($r_a_matt)?" & ":"").strtoupper($r_a_eatt):"").") <br>";

               }
               $leave_date_table.='</table>
               <input type="hidden" id="a_limit" value="'.$refc.'" />';


                $c1=$c2=$c3='';
                if($l_status=='2')
                $c3=' checked ';
                else if($l_status=='1')
                $c2=' checked ';
                else
                $c1=' checked ';

               $approve_html='<table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               <tr><td>Request ID</td><td>DR'.$request_id.' | '.$leave_auth.'</td></tr>
               <tr><td>Student</td><td><strong>'.$staff_name.'</strong><br>
               '.$staff_id.' | '.$job_category.'</td></tr>
               <tr><td>Defaulter Date</td><td>'.$from_date.$fsn.$to_date.$asn.' | <strong>'.$number_of_days.($number_of_days>1?' '.$day_ses_str.'s':' '.$day_ses_str).'</strong></td></tr>
               <tr><td>Days</td><td style="padding:0px;">'.$leave_date_table.'</td></tr>
               <tr><td>Status</td><td>
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status1" value="0" '.$c1.'/> Pending</label>
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status2" value="1" '.$c2.'/> Approved</label>
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status3" value="2" '.$c3.'/> Rejected</label></td></tr>
               <tr><td>Comments</td><td><textarea name="l_comments" class="form-control" >'.$l_comments.'</textarea><input type="hidden" name="rid" value="'.$r_id.'" /> </td></tr>
               </table> ';
               $approve_content_data.='
               <textarea id="approve_count_'.$counter.'" style="display:none;">'.htmlentities($approve_html, ENT_QUOTES).'</textarea>';


               echo  '
                <tr >
                <td height="35">DR'.$request_id.'</td>
                <td><strong>'.$staff_name.'</strong><br>
                '.$staff_id.' | '.$job_category.'</td>
                <td>'.$from_date.$fsn.$to_date.$asn.'<br><strong>'.$number_of_days.($number_of_days>1?' '.$day_ses_str.'s':' '.$day_ses_str).'</strong> | '.$leave_auth.'</td>
               	<td>'.$leave_date_string.'</td>
               	<td>'.$status_name_array[$l_status].'</td>
               	<td><button type="button" class="btn btn-sm btn-danger padding_8" title="Trash"    onClick="callApprove(\'approve_count_'.$counter.'\')"> Approve / Reject</button></td>
                </tr>';
               $counter++;
               }
               echo '</table>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }


               ?>
            </div>
            </div>

            </div><?PHP }
            else { ?>
            </div>
            <?PHP } ?>
            <div class="form-group ">
            <div class="col-sm-12">
            <div  class="text-center">
             <?PHP echo  $pagenation_details[0]; ?>
                       </div>
           </div>
</div>

          </div>
    </div>
          </section>
          </div></div>
        </div>


            <div class="col-sm-3">

              <section class="card">
              <header class="card-heading">
              Report
              </header>
              <div class="card-body">
              <div class="col-sm-12">
              <div class="form">


              <div class="form-group" id="sResult_pane">

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                  <?PHP
                //   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status, count(status) FROM stu_att_defaulter WHERE del=1 GROUP BY status order by status ASC");
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, count(A.status) FROM stu_att_defaulter AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN student_academic_tb AS C ON B.register_no=C.register_no where A.del=1 AND A.created_dt>'2022-04-30 15:47:39' AND B.del=1 AND C.del=1 AND C.course_id='$y_course_id' AND C.academic_year='$y_academic_year' $z_current_year  GROUP BY A.status order by A.status ASC");
                   $status_array=array();
                   $total_req=0;
                   while(($row_report=mysqli_fetch_array($sql_report))!=false)
                   {
                     $status_id=$row_report[0];
                     $status_count=$row_report[1];
                     $status_array[$status_id]=$status_count;
                     $total_req+=$status_count;
                   }
                   echo '
                   <tr><td>Total</td><td>'.$total_req.'</td></tr>
                   <tr><td>Approve</td><td>'.($status_array[1]+0).'</td></tr>
                   <tr><td>Pending</td><td>'.($status_array[0]+0).'</td></tr>
                   <tr><td>Rejected</td><td>'.($status_array[2]+0).'</td></tr>';

                  ?>

              </table>
              </div>

              </div>
              </div>
              </div>
              </section>
            </div>
  </form>
  <?PHP echo $approve_content_data ?>
  </aside>
					 
		<!-- last div container-->	 
	
    </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>


   setDatepicker("#from_date","#to_date");
function callApprove(appid)
{
 $("#approve_content_data").html($("#"+appid).val());
   $("#myModal2").modal("show");
}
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
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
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
startDate: "'"+frval+"'"  });
}
});

}

   </script>

  </body>
</html>
