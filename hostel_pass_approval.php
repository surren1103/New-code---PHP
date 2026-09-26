<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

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
  $sql_istatus=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  status FROM hostel_pass_request where id='$rid'"));
  $inital_status=$sql_istatus[0];
  $sql_query='UPDATE hostel_pass_request  SET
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

  $sql_query='UPDATE hostel_pass_request_more  SET
    m_att= "'.$att_m.'",
  status= "'.$att_status.'",
  updated_dt= "'.$a_user_dt.'",
  updated_ip= "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where request_id = "'.$rid.'" AND id="'.$frid.'"';
 
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}

/* ===================== SMS SECTION START ===================== */
/*
if($att_status>0)
{
     $status_flag=array('id' => 'HR', 1 => 'Approved', 2 => 'Rejected');
    $sms_title_allow=array(1 => 'Hostel Home Pass Request - Approve', 2 => 'Hostel Home Pass Request - Reject', 3 => 'Hostel Out Pass Request - Approve', 4 => 'Hostel Out Pass Request - Reject');
    $sql_request=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.request_id, A.student_id, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.mobile_no,  A.id, B.sms_mobile, A.pass_type, A.from_date, A.to_date FROM hostel_pass_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.id='$rid'"));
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
        // $sms_leave_type_tmp=$sql_request[8];
         $sms_req_id=$sql_request[8];
         $sms_father_mobile_no=$sql_request[9];
         $sms_pass_type=ucfirst($sql_request[10]);
         $sms_from_date=$sql_request[11];
         $sms_to_date=ucfirst($sql_request[12]);
        // echo $sms_father_mobile_no;
        
        if($sms_staff_title)$sms_staff_title.='. ';
               $sms_staff_name=trim(addslashes($sms_staff_title.' '.$sms_staff_initial.' '.$sms_staff_name));
               
               if($sms_pass_type == "Home")
		   {
               if($sms_from_date!='0000-00-00 00:00' && $sms_from_date)
               $sms_from_date=date('d-m-Y h:i a',strtotime($sms_from_date));
               else
               $sms_from_date='';
               if($sms_to_date!='0000-00-00 00:00' && $sms_to_date)
               $sms_to_date=date('d-m-Y h:i a',strtotime($sms_to_date));
               else
               $sms_to_date='';
			   
			   
			   if($sms_from_date==$sms_to_date)
               $sms_to_date='';
               else
               $sms_to_date=' - '.$sms_to_date;	
			   
			    $sms_date_time=$sms_from_date.$sms_to_date;
					
					
			   
			 }  
			 
		     if($pass_type == "Out")
		     {
               if($sms_from_date!='0000-00-00 00:00' && $sms_from_date)
			   {
               $from_date_r=date('d-m-Y',strtotime($sms_from_date));
			    $from_time=date('h:i a',strtotime($sms_from_date));
				}
               else
               $sms_from_date='';
			   
               if($sms_to_date!='0000-00-00 00:00' && $sms_to_date)
			   {
               $to_date_r=date('d-m-Y',strtotime($sms_to_date));
			   $to_time=date('h:i a',strtotime($sms_to_date));
				}
               else
               $to_date='';
			   		
			   
			    $sms_date_time=$from_date_r." ( ".$from_time."-".$to_time." ) "; 
			   	
				
			 } 
               
            
         include_once('sms_sender.php');
         $sms_father_mobile_no=str_replace(' ','',$sms_father_mobile_no);
         if($sms_father_mobile_no)
         {
              $sms_leave_type=explode(':',$sms_leave_type_tmp);
              $leave_info_string='';
              $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM hostel_pass_request_more WHERE del=1 AND request_id='$sms_req_id' ");
              $number_of_days=mysqli_num_rows($sql_leave);
              while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
              {
               $req_date=$row_leave['req_date'];
               $r_session=$row_leave['r_session'];
               $r_att=$row_leave['r_att'];
               $m_att=$row_leave['m_att'];
               $leave_info_string.=date('d M Y',strtotime($req_date))." - ".$m_att.', ';
              }
              if($leave_info_string)
              $leave_info_string=' : '.substr($leave_info_string,0,-2);
                 $pass_day_hour='';
             if($pass_type == "Home")
		     {
               $pass_day_hour=$number_of_days.($number_of_days>1?' days':' day');
			 }else{
			   $pass_day_hour="";
			   
			 }
            //$template_id='1207163007796316845';	
            $template_id='1207164700853428622';

             $sms_message="Dear Parent, Your ".$sms_staff_name." ".$sms_leave_type[0]." ".$sms_pass_type. " pass request (".$status_flag['id'].$sms_reqid.") was ".$status_flag[$sms_status]." ".$sms_date_time." ".$pass_day_hour." -RIT";
           sendSMS($sms_father_mobile_no,$sms_message,$template_id,'');
             $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, template_id, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_father_mobile_no', 'Pass Request', '$sms_message', '$template_id', '$a_user_dt', '$a_user_ip', '$a_username')";
             $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
         }
    }
}
*/
/* ===================== SMS SECTION END ===================== */

  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Update', 'Successful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



      <div class="col-sm-9" >
        <?PHP
          $from_date_ref=$_REQUEST['from_date'];
          $to_date_ref=$_REQUEST['to_date'];
          $status_ref=$_REQUEST['a_status'];
		  $pass_type_ref=$_REQUEST['a_pass_type'];
          $staffid_ref=$_REQUEST['a_staff'];
          if($status_ref=="")
                $status_ref='0';
          
		    if($pass_type_ref=="")
               $pass_type_ref='out';
          
        ?>

          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">

            <header class="panel-heading">
            Filter
            </header>
          <div class="panel-body">
          <div class="form">

              <div class="form-group ">
              <label  class="control-label col-sm-2">
              Student</label>
              <div class="col-sm-3">
                <input name="a_staff" type="text" class="form-control" id="a_staff"  value="<?PHP echo $staffid_ref ?>" placeholder="Student ID" />
              </div>
            <label  class="control-label col-sm-1">
            Date
            </label>
            <div class="col-sm-3">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" style="width: 150px;"/>
            </div>

            <div class="col-sm-3">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date" style="width: 150px;"/>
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
		   
		   $s1=$s2='';
           
          if($pass_type_ref=='home')
           $s2=' checked ';
           else 
           $s1=' checked ';
		   
          ?>
		  <label  class="control-label col-sm-2">
          Pass Type
          </label>
		  <div class="col-sm-3">
              <label><input name="a_pass_type" type="radio" id="a_pass_type1" <?PHP echo $s1 ?>  value="out" /> Out</label>
              <label><input name="a_pass_type" type="radio" id="a_pass_type2" <?PHP echo $s2 ?>  value="home" /> Home</label>
            
			  </div>
          <label  class="control-label col-sm-2">
          Status
          </label>
            <div class="col-sm-5">
              <label><input name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
           &nbsp; &nbsp; &nbsp; <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d H:i',strtotime($from_date));
            $str_date_ref="AND  timestamp(	A.from_date )>='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d H:i',strtotime($to_date));
            $str_date_ref.="AND   timestamp(	A.from_date )<='$to_date' ";
            }
            if($staffid_ref)
            {
              $staffid_ref_list=explode(',',$staffid_ref);
              $staff_str='';
              foreach($staffid_ref_list as $stfid)
              {
                $stfid=trim($stfid);
				$sql_student="SELECT id from student_profile_tb where register_no='".$stfid."' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') AND del=1";
				 $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
				 $row_student=mysqli_fetch_array($result_student);
				  $stfid_id=$row_student[0];
                if($stfid)
                $staff_str.=' A.student_id="'.$stfid_id.'" OR ';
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
                                           <button type="button" class="close" data-dismiss="modal" aria-hidden="true" onClick="approve_content_data.innerHTML='';">&times;</button>
                                           <h4 class="modal-title">Approve</h4>
                                       </div>
                                       <div class="modal-body" id="approve_content_data">

                                       </div>
                                       <div class="modal-footer">
                                           <button data-dismiss="modal" class="btn btn-default" type="button" onClick="approve_content_data.innerHTML='';">Close</button>
                                           <button class="btn btn-danger" type="submit" value="Confirm" name="update" >Confirm</button>
                                       </div>
                                   </div>
                               </div>
                           </div>

               <div  class="col-sm-12">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
             $sql_section_region="SELECT A.id FROM hostel_pass_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.status='$status_ref' AND A.pass_type='$pass_type_ref' $str_date_ref ORDER BY A.created_dt ASC";
		
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_pass_type='.$pass_type_ref.'&a_status='.$status_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_staff='.$staffid_ref.'&';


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

$sql_hostel_request= mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  web_account_setup WHERE del!=0 AND member_id="'.$a_username.'" '));
	$hostel_type=$sql_hostel_request['acc_gender'];
//	echo "^^^".$hostel_type.'-'.$a_username;
	if($hostel_type=='Female')$hostel_gender=" AND B.student_gender='Female' ";
	elseif($hostel_type=='Male') $hostel_gender=" AND B.student_gender='Male' ";
	else $hostel_gender=" ";
  


               $s_no=1;
               $sql_fee="SELECT A.id, A.request_id, A.student_id, A.student_img, A.from_date, A.to_date, A.comments, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.course_id,A.purpose_type,B.id,A.pass_type,A.parent_status,A.created_dt FROM hostel_pass_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.status='$status_ref' $hostel_gender AND A.pass_type='$pass_type_ref' $str_date_ref ORDER BY A.created_dt ASC LIMIT  $start , $limit";
		//	echo $sql_fee;
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
                  include_once('staff_attendance.php');
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr bgcolor="#CCCCCC">
					 <th width="10%">SNo.</th>
               		 <th width="10%">R.ID</th>
               		 <th width="25%">Student</th>
                     <th width="25%">Pass Date</th>
               		 <th width="15%">Purpose</th>
					 <th width="15%">Request On</th>
					 
               		 <th width="15%">Parent Status</th>
               		 <th width="15%">Warden Status</th>					
               		 <th width="10%"></th>
					 <th width="10%">Send Link to Parent</th>
                   </tr></thead> ';
               $job_category_array=array();
               $counter=0;
               $status_name_array=array('Pending','Approved','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
	
				
               $r_id=$row_fee[0];
               $request_id=$row_fee[1];
               $st_id=$row_fee[2];
               $staff_img=$row_fee[3];
               $from_date=$row_fee[4];
               $to_date=$row_fee[5];
               //$leave_for=$row_fee[6];
               $l_comments=$row_fee[6];
               $l_status=$row_fee[7];
               $staff_id=$row_fee[8];
               $staff_name=$row_fee[9];
               $staff_initial=$row_fee[10];
               $staff_title=$row_fee[11];
               $job_category=$row_fee[12];
			   $purpose_type=$row_fee[13];
			   $s_id=$row_fee[14];
			   $pass_type=$row_fee[15];
			   $parent_status=$row_fee[16];
			   $dt_created=$row_fee[17];
		//Purpose		
	 $row_purpose_request= mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  master_setup WHERE (category="HostelHomePass" OR category="HostelOutPass")   AND del!=0 AND id="'.$purpose_type.'" '));
	$purpose_type_name=$row_purpose_request[0];
	
	///Block and Room
	 $row_room_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.block_name , B.room_name, B.floor_name  FROM student_hostel_tb AS C INNER JOIN hostel_blocks_tb AS A ON C.block_no = A.id INNER JOIN hostel_rooms_tb AS B ON C.room_no=B.id WHERE A.del=1 AND B.del=1 AND C.del=1 AND C.s_id='".$s_id."'  "));

	$block_name=$row_room_request[0];
    $room_name=$row_room_request[1];
    $floor_name=$row_room_request[2];
	$block_room = $block_name." | ".$room_name." | ".$floor_name;
	
	 $RIT_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status FROM stu_leave_request WHERE del=1  AND student_id='".$s_id."'  "));

	$leave_status=$RIT_request[0];
    if($leave_status==0) $RIT_status="Pending";
    else if($leave_status==1) $RIT_status="Approved";
    else if($leave_status==2) $RIT_status="Rejected";
    else $RIT_status='';

               $l_comments=stripslashes($l_comments);

               if($from_date!='0000-00-00 00:00' && $from_date)
                 $req_date=date('d-m-Y H:i',strtotime($from_date));
               else
                 $req_date='';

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

           if($pass_type == "home")
		   {
               if($from_date!='0000-00-00 00:00' && $from_date)
               $from_date=date('d-m-Y h:i a',strtotime($from_date));
               else
               $from_date='';
               if($to_date!='0000-00-00 00:00' && $to_date)
               $to_date=date('d-m-Y h:i a',strtotime($to_date));
               else
               $to_date='';
			   
			   
			   if($from_date==$to_date)
               $to_date='';
               else
               $to_date=' - '.$to_date;	
			   
			    $date_time=$from_date.$to_date;
					$pass_title="Home Pass";	
					
			   
			 }  
			 
		     if($pass_type == "out")
		     {
               if($from_date!='0000-00-00 00:00' && $from_date)
			   {
               $from_date_r=date('d-m-Y',strtotime($from_date));
			    $from_time=date('h:i a',strtotime($from_date));
				}
               else
               $from_date='';
			   
               if($to_date!='0000-00-00 00:00' && $to_date)
			   {
               $to_date_r=date('d-m-Y',strtotime($to_date));
			   $to_time=date('h:i a',strtotime($to_date));
				}
               else
               $to_date='';
			   		
			   
			    $date_time=$from_date_r." ( ".$from_time."-".$to_time." ) "; 
			   	$pass_title="Out Pass";	
				
			 } 
			    
			  if($dt_created!='0000-00-00 00:00' && $dt_created)
			   {
               $request_on=date('d-m-Y h:i a',strtotime($dt_created));
			   }
				
               $except_date_from=$from_date;
               $except_date_to=$to_date;

               $number_of_days=0;
               $leave_date_string='';

               if($req_date)
               {
			   
			   

               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM hostel_pass_request_more WHERE del=1 AND request_id='$r_id' ");
              
               $leave_date_string1='';
               $refc=0;
			   $number_of_days=mysqli_num_rows($sql_leave);
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $ref_id=$row_leave['id'];
                 $req_date=$row_leave['req_date'];
                 $r_session=$row_leave['r_session'];                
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
                 
                 $leave_date_string1.='<input type="hidden" name="ref_id['.$refc.']" value="'.$ref_id.'" />';
              /*  $leave_date_string1.='
                 <tr><td>'.$leave_opt." : ".$leave_type.'
                 <input type="text" name="ref_id['.$refc.']" value="'.$ref_id.'" />
                 <input type="hidden" name="ref_day_'.$refc.'" id="ref_day_'.$refc.'" value="'.$l_lmt.'" /></td></tr>';*/
                 $refc++;
               }
$pass_day_hour='';
             if($pass_type == "home")
		     {
               $pass_day_hour=$number_of_days.($number_of_days>1?' days':' day');
			 }else{
			   $pass_day_hour="";
			   
			 }

                $c1=$c2=$c3='';
                if($l_status=='2')
                $c3=' checked ';
                else if($l_status=='1')
                $c2=' checked ';
                else
                $c1=' checked ';
                
                

               $approve_html='<table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
			   <tr><td colspan="2"><h4>'.$pass_title.'</h4></td></tr>
               <tr><td>Request ID</td><td>HR'.$request_id.'</td></tr>
               <tr><td>Student</td><td><strong>'.$staff_name.'</strong><br>
               '.$staff_id.' | '.$job_designation.' | '.$job_category.'</td></tr>
			    <tr><td>Block & Room</td><td>'.$block_room.'</td></tr>
               <tr><td>'.$pass_title.' Date</td><td>'.$date_time.' | <strong>'.$pass_day_hour.'</strong></td></tr>
               <tr><td>Purpose'.$leave_date_string1.'</td><td>'.$purpose_type_name.'</td></tr>
			    <tr><td>Parent Status</td><td><strong>'.$status_name_array[$parent_status].'</strong></td></tr>
               <tr><td>Status</td><td>
               <label><input name="att_status" type="radio" id="att_status1" value="0" '.$c1.'/> Pending</label>
               <label><input name="att_status" type="radio" id="att_status2" value="1" '.$c2.'/> Approved</label>
               <label><input name="att_status" type="radio" id="att_status3" value="2" '.$c3.'/> Rejected</label></td></tr>
               <tr><td>Comments</td><td><textarea name="l_comments" class="form-control" >'.$l_comments.'</textarea><input type="hidden" name="rid" value="'.$r_id.'" /> </td></tr>
               </table> ';
               $approve_content_data.='
               <textarea id="approve_count_'.$counter.'" style="display:none;">'.htmlentities($approve_html, ENT_QUOTES).'</textarea>';
             }

if($parent_status==0 && $l_status==0)
$p_status='<button type="button" class="btn btn-sm btn-success padding_8" title="Trash"  id="btnSMS_'.$counter.'"  onClick="callSMS(\''.$counter.'\',\''.$r_id.'\')"> Send</br>SMS </button>';
else
$p_status='';


               echo  '
                <tr >
				<td>'.($start+1).'<br>
                <td height="35">HR'.$request_id.'</td>
                <td><strong>'.$staff_name.'</strong><br>
                '.$staff_id.' | '.$job_designation.'<br>'.$job_category.'</td>
                <td>'.$date_time.'<br><strong>'.$pass_day_hour.'</strong></td>
               	<td>'.$purpose_type_name.'</td>
				<td>'.$request_on.'</td>
				
               	<td>'.$status_name_array[$parent_status].'</td>
               	<td>'.$status_name_array[$l_status].'</td>
               	<td>'.($req_date?'<button type="button" class="btn btn-sm btn-danger padding_8" title="Trash"    onClick="callApprove(\'approve_count_'.$counter.'\')"> Approve </br>/ Reject</button>':'').'</td>
					<td>'.$p_status.'</td>
                </tr>';
$start++;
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
          </div>
          <?PHP }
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

              <section class="panel">
              <header class="panel-heading">
              Report
              </header>
              <div class="panel-body">
              <div class="col-sm-12">
              <div class="form">


              <div class="form-group" id="sResult_pane">

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                  <?PHP
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status, count(status) FROM hostel_pass_request WHERE del=1 GROUP BY status order by status ASC");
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
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
  <link rel="stylesheet" type="text/css" href="assets/bootstrap-datetimepicker/css/bootstrap-datetimepicker.css" />
<script src="assets/bootstrap-datetimepicker/js/bootstrap-datetimepicker.js"></script>
   <script>
 



function callApprove(appid)
{
 $("#approve_content_data").html($("#"+appid).val());
   $("#myModal2").modal("show");
}


$(function() {

  $('.calendar').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });


    $('#from_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });
	$('#to_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });
	$('#from_date').change(function(){
	if($('#from_date').val())
	{
	$('#to_date').datetimepicker('remove');
	$('#to_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0,
		startDate: "'"+$('#from_date').val()+"'",
    });
	}
	});
	$('#to_date').change(function(){
	if($('#to_date').val())
	{
	$('#from_date').datetimepicker('remove');
	$('#from_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0,
		endDate: "'"+$('#to_date').val()+"'",
    });
	}
	});
 });


function callSMS(btnid,id)
{

  if(id)
  {
    dataString="sms_rid="+id+"&btnid="+btnid+"&flag=1";
    $.ajax({
    type: "POST",
    url: "hostel_pass_approval_more.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {

           var response_arr=response_text.split( "^^^^^" );		
          alert(response_arr[1]);
            document.getElementById("btnSMS_"+response_arr[0]).style.display='none';
	
       }
 });
}
  }



   </script>

  </body>
</html>