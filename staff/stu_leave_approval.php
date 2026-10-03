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
  $att_status=addslashes($att_status);
  $l_comments=addslashes($l_comments);
  $rid=addslashes($rid);
  $inital_status='NONE';
  if($rid && is_numeric($rid)){
  $sql_istatus=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  status FROM stu_leave_request where id='$rid'"));
  $inital_status=$sql_istatus[0];
  $sql_query='UPDATE stu_leave_request  SET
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
  $ref_id=$_POST['ref_id'];
  for($i=0;$i<sizeof($ref_id);$i++)
  {
    $att_m_temp='att_m_'.$i;
    $ref_day_temp='ref_day_'.$i;
    $att_m=$_POST[$att_m_temp];
    $ref_day=$_POST[$ref_day_temp];
    $frid=$ref_id[$i];

    $a_od=0;
    $a_cl=0;
    $a_el=0;
    $a_lop=0;
    $att_m_s=strtolower($att_m);
    if($att_m_s=='od')$a_od=$ref_day;
    else $a_lop=$ref_day;

  $sql_query='UPDATE stu_leave_request_more  SET
    m_att= "'.$att_m.'",
  od_days= "'.$a_od.'",
  lop_days= "'.$a_lop.'",
  status= "'.$att_status.'",
  updated_dt= "'.$a_user_dt.'",
  updated_ip= "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where request_id = "'.$rid.'" AND id="'.$frid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}

if($att_status>0)
{
     
 //    $staff_authentication_str=staffAuthentication("A.");
     $status_flag=array('id' => 'LR', 1 => 'Approved', 2 => 'Rejected');
    $sms_title_allow=array(1 => 'Student Leave Request - Approve', 2 => 'Student Leave Request - Reject');
    $sql_request=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.request_id, A.student_id, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.mobile_no, A.leave_type, A.id FROM stu_leave_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.id='$rid'  "));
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
         $sms_leave_type_tmp=$sql_request[8];
         $sms_req_id=$sql_request[9];
         include_once('sms_sender.php');
         $sms_mobile_no=str_replace(' ','',$sms_mobile_no);
         if($sms_mobile_no)
         {
              $sms_leave_type=explode(':',$sms_leave_type_tmp);
              $leave_info_string='';
              $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_leave_request_more WHERE del=1 AND request_id='$sms_req_id' ");
              while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
              {
               $req_date=$row_leave['req_date'];
               $r_session=$row_leave['r_session'];
               $r_att=$row_leave['r_att'];
               $m_att=$row_leave['m_att'];
               $leave_info_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." - ".$m_att.', ';
              }
              if($leave_info_string)
              $leave_info_string=' : '.substr($leave_info_string,0,-2);

             $sms_message="Dear Student, Your ".$sms_leave_type[0]." leave request (".$status_flag['id'].$sms_reqid.") was ".$status_flag[$sms_status].$leave_info_string." -Principal";
             sendSMS($sms_mobile_no,$sms_message,'');
             $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_mobile_no', 'Leave Request', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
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
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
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



      <div class="col-sm-12 row" >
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

         
              
              <div class="col-sm-12 student_container2 row">
        <div class="card col-xxl-9 border border-success" id="view_container">
    <div class="card-header  bg-transparent border-success">
      <h4 class="my-0 text-success">
          Filter
       </h4>
    </div><!-- end card header -->
   <div class="card-body" style="height: 400px;
  overflow-y: scroll;">
           <div class="table-responsive">
         
          <div class="card-body">
          <div class="form row">

              <div class="form-group  col-sm-3 mt-3 ">
              <label  class="control-label col-sm-12">
              Staff
              </label>
              <div class="col-sm-12">
                <input name="a_staff" type="text" class="form-control" id="a_staff"  value="<?PHP echo $staffid_ref ?>" placeholder="Student Reg.No." />
              </div>
              </div>
              <div class="form-group col-sm-3 mt-3 ">
            <label  class="control-label col-sm-12">
            From Date
            </label>
            <div class="col-sm-12">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
            </div>
 </div>
              <div class="form-group col-sm-3 mt-3 ">
                  <label  class="control-label col-sm-12">
            To Date
            </label>
            <div class="col-sm-12">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
            </div>
          </div>
          <div class="form-group row col-sm-12 mt-3 ">
          <?PHP
           $c1=$c2=$c3='';
           if($status_ref=='2')
           $c3=' checked ';
           else if($status_ref=='1')
           $c2=' checked ';
           else
           $c1=' checked ';
          ?>
          <label  class="control-label col-sm-12">
          Status
          </label>
            <div class="col-sm-5">
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input class="form-check-input" name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
           &nbsp; &nbsp; &nbsp;<button  type="submit" name="Submit" value="Search"   class="btn btn-info"  ><i class="uil uil-search  me-2"></i> Search</button>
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
                $staff_str.=' B.student_id="'.$stfid.'" OR ';
              }
              if($staff_str)
              $str_date_ref.=' AND ('.substr($staff_str,0,-3).' )';
            }

             if( $status_ref>=0 )
             {
            ?>
            
             <!-- sample modal content -->
                                        <div id="myModal2" class="modal fade" tabindex="-1" role="dialog"
                                            aria-labelledby="myModalLabel" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="myModalLabel">Approve</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                            aria-label="Close" onclick="approve_content_data.innerHTML='';">

                                                        </button>
                                                    </div>
                                                 <div class="modal-body" id="approve_content_data">

                                       </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light"
                                                            data-bs-dismiss="modal" onclick="approve_content_data.innerHTML='';">Close</button>
                                                        <button type="button" class="btn btn-primary " type="submit" value="Confirm" name="update">Confirm</button>
                                                    </div>

                                                </div><!-- /.modal-content -->
                                            </div><!-- /.modal-dialog -->
                                        </div><!-- /.modal -->
          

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
            

             $sql_section_region="SELECT A.id FROM stu_leave_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN student_academic_tb AS C ON B.register_no=C.register_no where A.del=1 AND B.del=1 AND C.del=1 AND A.created_dt>'2022-04-30 15:47:39' AND C.course_id='$y_course_id' AND C.academic_year='$y_academic_year' $z_current_year   AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt ASC";
            //echo "STL".$sql_section_region;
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
             

             <div class="form-group mt-3 mb-3">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP

$num1=5;

               $s_no=1;
               $sql_fee="SELECT A.id, A.request_id, A.student_id, A.student_img, A.from_date, A.to_date, A.leave_for, A.comments, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.course_id,C.current_year FROM stu_leave_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN student_academic_tb AS C ON B.register_no=C.register_no where A.del=1 AND A.created_dt>'2022-04-30 15:47:39' AND B.del=1 AND C.del=1 AND C.course_id='$y_course_id' AND C.academic_year='$y_academic_year' $z_current_year  AND A.status='$status_ref' $str_date_ref  ORDER BY A.created_dt ASC LIMIT  $start , $limit";
                //echo $sql_fee;
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
                  include_once('staff_attendance.php');
               echo ' <div class="table-responsive">
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr class="table-secondary" bgcolor="#CCCCCC">
               		 <th width="10%">R.ID</th>
               		 <th width="25%">Staff</th>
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
               $r_id=$row_fee[0];
               $request_id=$row_fee[1];
               $st_id=$row_fee[2];
               $staff_img=$row_fee[3];
               $from_date=$row_fee[4];
               $to_date=$row_fee[5];
               $leave_for=$row_fee[6];
               $l_comments=$row_fee[7];
               $l_status=$row_fee[8];
               $student_id=$row_fee[9];
               $staff_name=$row_fee[10];
               $staff_initial=$row_fee[11];
               $staff_title=$row_fee[12];
               $job_category=$row_fee[13];
               $stu_year=$row_fee[14];


               $l_comments=stripslashes($l_comments);

               if($from_date!='0000-00-00' && $from_date)
                 $req_date=date('d-m-Y',strtotime($from_date));
               else
                 $req_date='';

               if($staff_title)$staff_title.='. ';
               $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));

               if($job_category_array[$job_category]=='' && $job_category)
               {
                   $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$job_category.'"'));
               //    echo 'SELECT degree_name, department_short_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$job_category.'"';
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
               $except_date_from=$from_date;
               $except_date_to=$to_date;

               if($from_date==$to_date)
               $to_date='';
               else
               $to_date=' - '.$to_date;

               $number_of_days=0;
               $leave_date_string='';

               if($req_date)
               {


               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_leave_request_more WHERE del=1 AND request_id='$r_id' ");
               $leave_date_string1='';
               $refc=0;
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $ref_id=$row_leave['id'];
                 $req_date=$row_leave['req_date'];
                 $r_session=$row_leave['r_session'];
                 $r_od_days=$row_leave['od_days'];
                 $r_lop_days=$row_leave['lop_days'];
                 $leave_type=$row_leave['r_att'];
                 $m_att=$row_leave['m_att'];
                 $r_m_att=strtolower($m_att);
                 $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days;


                 $a1=$a2='';

                 if($r_m_att=='od') $a2=' checked ';
                 else $a1=' checked ';

                $leave_opt=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'');

                 $leave_date_string.=$leave_opt." : ".$m_att."<br>";
                 $l_lmt=0.5;
                 if(strtolower($r_session)=='fullday')
                 $l_lmt=1;
                 $leave_date_string1.='
                 <tr><td>'.$leave_opt." : ".$leave_type.'
                 <input type="hidden" name="ref_id['.$refc.']" value="'.$ref_id.'" />
                 <input type="hidden" name="ref_day_'.$refc.'" id="ref_day_'.$refc.'" value="'.$l_lmt.'" /></td><td>
                 <label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="LE" '.$a1.' /> LE</label> &nbsp;

                 <label><input class="form-check-input" name="att_m_'.$refc.'" type="radio" value="OD" '.$a2.'  /> OD</label> &nbsp;

                 </td></tr>';
                 $refc++;
               }



                $c1=$c2=$c3='';
                if($l_status=='2')
                $c3=' checked ';
                else if($l_status=='1')
                $c2=' checked ';
                else
                $c1=' checked ';

               $approve_html='<table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               <tr><td>Request ID</td><td>LR'.$request_id.'</td></tr>
               <tr><td>Staff</td><td><strong>'.$staff_name.'</strong><br>
               '.$student_id.' | '.convertNyear($stu_year).' Year | '.$job_category.'</td></tr>
               <tr><td>Leave Date</td><td>'.$from_date.$to_date.' | <strong>'.$number_of_days.($number_of_days>1?' days':' day').'</strong></td></tr>
               <tr><td>Days</td><td style="padding:0px;">'.$leave_date_string1.'</td></tr>
               <tr><td>Status</td><td>
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status1" value="0" '.$c1.'/> Pending</label>
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status2" value="1" '.$c2.'/> Approved</label>
               <label><input class="form-check-input" name="att_status" type="radio" id="att_status3" value="2" '.$c3.'/> Rejected</label></td></tr>
               <tr><td>Comments</td><td><textarea name="l_comments" class="form-control" >'.$l_comments.'</textarea><input type="hidden" name="rid" value="'.$r_id.'" /> </td></tr>
               </table> ';
               $approve_content_data.='
               <textarea id="approve_count_'.$counter.'" style="display:none;">'.htmlentities($approve_html, ENT_QUOTES).'</textarea>';
             }

               echo  '
                <tr >
                <td height="35">LR'.$request_id.'</td>
                <td><strong>'.$staff_name.'</strong><br>
                '.$student_id.' | '.convertNyear($stu_year).' Year<br>'.$job_category.'</td>
                <td>'.$from_date.$to_date.'<br><strong>'.$number_of_days.($number_of_days>1?' days':' day').'</strong></td>
               	<td>'.$leave_date_string.'</td>
               	<td>'.$status_name_array[$l_status].'</td>
               	<td>'.($req_date?'<button type="button" class="btn btn-sm btn-danger padding_8" title="Trash"    onClick="callApprove(\'approve_count_'.$counter.'\')"> Approve / Reject</button>':'').'</td>
                </tr>';

               $counter++;
               }
               echo '</table></div>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }


               ?>
            </div>
            </div>
          </div>
          
              <div class="form-group mt-3 ">
            <div class="col-sm-12">
            <div  class="text-center">
             <?PHP echo  $pagenation_details[0]; ?>
                       </div>
           </div>
</div>
          <?PHP } ?>
         
        

          </div>
    </div>
    
    
          </div></div><!-- end table responsive -->
</div><!-- end card body -->
</div><!-- end card -->

      


           <div class="col-xxl-3 col-xl-3">
   <div class="card  border border-success">
    <div class="card-header  bg-transparent border-success">
      <h4 class="my-0 text-success">
          Report
       </h4>
    </div><!-- end card header -->
   <div class="card-body" style="height: 400px;
  overflow-y: scroll;">


              <div class="form-group col-sm-12 mt-3" id="sResult_pane">
 <div class="table-responsive">
                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                  <?PHP
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, count(A.status) FROM stu_leave_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN student_academic_tb AS C ON B.register_no=C.register_no where A.del=1 AND A.created_dt>'2022-04-30 15:47:39' AND B.del=1 AND C.del=1 AND C.course_id='$y_course_id' AND C.academic_year='$y_academic_year' $z_current_year  GROUP BY A.status order by A.status ASC");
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
                   <tr class="table-primary"><td>Total</td><td>'.$total_req.'</td></tr>
                   <tr class="table-success"><td>Approve</td><td>'.($status_array[1]+0).'</td></tr>
                   <tr class="table-light"><td>Pending</td><td>'.($status_array[0]+0).'</td></tr>
                   <tr class="table-warning"><td>Rejected</td><td>'.($status_array[2]+0).'</td></tr>';

                  ?>

                     </table>
              </div>
              </div>

             </div><!-- end table responsive -->
</div><!-- end card body -->
</div>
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
