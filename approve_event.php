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
  	$ref_event_date=$_POST['ref_event_date'];
		$event_id=$_POST['event_id'];
		$event_title=$_POST['event_title'];
		$event_type=$_POST['event_type'];
		$event_category=$_POST['event_category'];
		$from_date=$_POST['e_from_date'];
		$to_date=$_POST['e_to_date'];
    $event_decription=$_POST['event_decription'];
    $e_icampus=$_POST['e_icampus'];
    $e_ilocation=$_POST['e_ilocation'];
    $e_ocampus=$_POST['e_ocampus'];
    $e_olocation=$_POST['e_olocation'];
    $e_reason=$_POST['e_reason'];
   
    $e_towner=$_POST['e_towner'];
    $e_rowner=$_POST['e_rowner'];
			$from_date_ref='';
			if($from_date)
			$from_date_ref=date('Y-m-d H:i:s',strtotime($from_date));
			$to_date_ref='';
			if($to_date)
			$to_date_ref=date('Y-m-d H:i:s',strtotime($to_date));
		
			$e_dept_list=$_POST['dept_type'];
			$dept_list=addslashes(implode(',',$e_dept_list));



  $rid=$_POST['rid'];
  $att_status=addslashes($att_status); 
  
$approved_date='';
if($att_status==1)
$approved_date=date('Y-m-d H:i:s');	
else
$approved_date='0000-00-00 00:00:00';
  

  $rid=addslashes($rid); 
  if($rid && is_numeric($rid)){

 	$sql = 'UPDATE tv_academic_event SET
	    title= "'.$event_title.'",
		from_date= "'.$from_date_ref.'",
		to_date= "'.$to_date_ref.'",
		e_category= "'.$event_category.'",
		e_type= "'.$event_type.'",
		e_department= "'.$dept_list.'",
        e_description= "'.$event_decription.'", 
        e_icampus= "'.$e_icampus.'",
        e_ilocation= "'.$e_ilocation.'",
        e_ocampus= "'.$e_ocampus.'",
        e_olocation= "'.$e_olocation.'",
        e_towner= "'.$e_towner.'",
        e_rowner= "'.$e_rowner.'",
       	e_status= "'.$att_status.'",
       	approved_date= "'.$approved_date.'",
       	e_reason= "'.$e_reason.'",
		del="1",
		updated_dt= "'.$a_user_dt.'",
		updated_ip= "'.$a_user_ip.'",
		updated_by= "'.$a_username.'"
		where id = "'.$rid.'"';
				//	echo $sql;
			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 /* $sql_query='UPDATE tv_academic_event  SET 
  	e_status= "'.$att_status.'",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$rid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);*/
  }
  if($result)
  { 
  if($att_status==1){
   
       $sms_title_allow=array(1 => 'Staff Approve Event');
        $sms_allow=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM sms_config_tb WHERE del=1 AND c_status=1 AND c_title="'.$sms_title_allow[1].'"'))+0;
       
    if($sms_allow>0)
    {
    include_once('sms_sender.php');
     $sms_mobile_no_list='';
		/*	$st_list=getDeptStaff($e_dept_list);
			foreach ($st_list['mobile'] as $cid => $cmobile ) {
            $sms_mobile_no_list.=$cmobile.', ';
            $sms_mobile_no=$cmobile;
          
            $sms_message="Dear Staff, Your request Event - $event_title has been approved -Principal";
           sendSMS($sms_mobile_no,$sms_message,'');
			}*/
			
			$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT mobile_1,staff_id FROM  staff_profile_tb WHERE del=1 AND id="'.$e_towner.'"');
                $row_section=mysqli_fetch_array($sql_section);
                $sms_mobile_no=$row_section['mobile_1'];
                 $sms_staff_id=$row_section['staff_id'];
                
            $sms_message="Dear Staff, Your request Event - $event_title has been approved -Principal";
            sendSMS($sms_mobile_no,$sms_message,'');
                
		/*	$sms_mobile_no="9894453358";
			    sendSMS($sms_mobile_no,$sms_message,'');    */
        
             $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message, created_dt,created_ip, created_by) VALUES ('$sms_staff_id', '$sms_mobile_no', 'Approve Event', '$sms_message', '$a_user_dt', '$a_user_ip', '$a_username')";
             $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    }// check sms config
  }//check sms approved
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>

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
          $pstatus_ref=$_REQUEST['p_status'];
          $staffid_ref=$_REQUEST['a_staff'];
          if($status_ref==="")
          {
            $status_ref='0';
          }
        ?>

          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">

            <header class="panel-heading">
            Filter
            </header>
          <div class="panel-body">
          <div class="form">
            <div class="form-group ">
             
            <label  class="control-label col-sm-1">
            Date
            </label>
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
            </div>
 
          <?PHP
           $c1=$c2=$c3=$c4=$c5='';
           if($status_ref=='3')
           $c4=' checked ';
           else if($status_ref=='2')
           $c3=' checked ';
           else if($status_ref=='1')
           $c2=' checked ';
           else
           $c1=' checked ';
           
           
           if($pstatus_ref=='1')
            $c5=' checked ';
           else
             $c5='  ';
          ?>
          <label  class="control-label col-sm-1">
          Status
          </label>
            <div class="col-sm-6">
              <label><input name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
               <label><input name="a_status" type="radio" id="a_status4" <?PHP echo $c4 ?>  value="3" /> OnHold</label>
              <label style="display:none"><input name="p_status" type="checkbox" id="p_status" <?PHP echo $c5 ?>  value="1" /> ShowAll</label>
           &nbsp; &nbsp; &nbsp; <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div></div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  event_date >='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND  event_date  <='$to_date' ";
            } 

            if( $status_ref>=0 )
            {
            ?>
            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" >
                               <div class="modal-dialog" style="width:800px !important">
                                   <div class="modal-content" >
                                       <div class="modal-header">
                                           <button type="button" class="close" data-dismiss="modal" aria-hidden="true" onclick="approve_content_data.innerHTML='';">&times;</button>
                                           <h4 class="modal-title">Approve</h4>
                                       </div>
                                       <div class="modal-body" id="approve_content_data" >

                                       </div>
                                       <div class="modal-footer" >
                                           <button class="btn btn-danger" id="confirm_btn" type="submit" value="Confirm" name="update"  style="line-height:2em;">Confirm</button>   
                                           <button data-dismiss="modal" class="btn btn-default" type="button" onclick="approve_content_data.innerHTML='';"  style="line-height:2em;" >Close</button>
                                       </div>
                                   </div>
                               </div>
                           </div>
             <div class="form-group ">
 <div class="col-sm-12">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
            $current_date=date('Y-m-d');
            if($pstatus_ref=='1'){
             $str_show_ref=" ";    
            }else{
              $str_show_ref="AND from_date >= '$current_date'";
            }
            
             $sql_section_region="SELECT id FROM tv_academic_event where del=1  AND e_task=1 AND e_status='$status_ref' $str_show_ref $str_date_ref ORDER BY event_date ASC";
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_status='.$status_ref.'&p_status='.$pstatus_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&';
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
                $sql_fee="SELECT * FROM tv_academic_event where del=1 AND e_task=1 AND e_status='$status_ref' $str_show_ref $str_date_ref ORDER BY event_date ASC LIMIT  $start , $limit";
                $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr bgcolor="#CCCCCC">
               		 <th width="10%">E.ID</th>
               		 <th width="25%">Title</th>
                     <th width="25%">Department</th>
               		 <th width="15%">Schedule</th>
               		 <th width="15%">Status</th>
               		 <th width="10%"></th>
                   </tr></thead> ';
                   
                $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Type"  AND del!=0 ORDER BY category_order ASC');
                $event_type_list=array();
                while(($row_section=mysqli_fetch_array($sql_section))!=false)
                {
                $s_id=$row_section['id'];
                $category_name=$row_section['category_name']; 
                $event_type_list[$s_id]=stripslashes($category_name);
                } 
                $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $dept_type_list=array();
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                $s_id=$row_section['id'];
                $category_name=$row_section['name'];
                $dept_type_list[$s_id]=stripslashes($category_name); 
                }  
                $sql_section='SELECT * FROM  t_client_master WHERE del=1  ORDER BY client_name ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
                $event_cat_list=array();
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {			
                $c_id=$row_section['id']; 
                $client_name=$row_section['client_name'];  
                $event_cat_list[$c_id]=stripslashes($client_name); 
                }  
                $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Location"  AND del!=0 ORDER BY category_order ASC');
$event_location_list='';
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$s_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
      $event_location_list[$s_id]=stripslashes($category_name); 
//$event_location_list.="<option value='$s_id'>".stripslashes($category_name)."</option>";
}

echo '<textarea id="event_location_list" style="display:none;">'.htmlentities($event_location_list, ENT_QUOTES).'</textarea>';

                   
                   
               $job_category_array=array();
               $counter=0;
               $status_name_array=array('Pending','Approved','Rejected','OnHold');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee['id'];
               $event_id=$row_fee['event_id'];
               $event_date=$row_fee['event_date'];
               $e_title=$row_fee['title'];
               $e_from_date=$row_fee['from_date'];
               $e_to_date=$row_fee['to_date'];
               $e_category=$row_fee['e_category'];
               $e_type=$row_fee['e_type'];
               $e_department=explode(',',$row_fee['e_department']);
               $l_status=$row_fee['e_status']; 
					$e_description = $row_fee['e_description'];
					$e_icampus = $row_fee['e_icampus'];
					$e_ilocation = $row_fee['e_ilocation'];
					$e_ocampus = $row_fee['e_ocampus'];
					$e_olocation = $row_fee['e_olocation'];
					$e_towner = $row_fee['e_towner'];
					$e_rowner = $row_fee['e_rowner'];
					$e_task = $row_fee['e_task'];
					$e_reason = $row_fee['e_reason'];
					$e_created_dt = $row_fee['created_dt'];
					$e_task_created_ref = $row_fee['ref_id'];
					
                    $e_title=stripslashes($e_title); 
					$e_description = stripslashes($e_description);
					$e_olocation = stripslashes($e_olocation);
               
                    $dept_str='';
                   foreach($e_department as $deptid){
                       if($dept_type_list[$deptid])
                       $dept_str.=$dept_type_list[$deptid].', ';
                   }
                   $dept_str=substr($dept_str,0,-2);
                   
         
               $date_str='';
               $current_date=date('Y-m-d');
              $c_from_date=date('d-m-y',strtotime($e_from_date));
              $c_to_date=date('d-m-y',strtotime($e_to_date));
              
             if($c_from_date!=$c_to_date){
               if($e_from_date!='0000-00-00 00:00:00' && $e_from_date) 
                 $date_str=date('d-m-y h:i a',strtotime($e_from_date));
               if($e_to_date!='0000-00-00 00:00:00' && $e_to_date) 
                 $date_str.=($date_str?' - ':'').date('d-m-y h:i a',strtotime($e_to_date)); 
             }else{
                if($e_from_date!='0000-00-00 00:00:00' && $e_from_date) 
                 $date_str=date('d-m-y h:i a',strtotime($e_from_date)); 
                if($e_to_date!='0000-00-00 00:00:00' && $e_to_date) 
                 $date_str.=($date_str?' - ':'').date('h:i a',strtotime($e_to_date)); 
             }
             
               if($event_date && $event_date!='0000-00-00')
                   $event_date=date('d-m-Y',strtotime($event_date));
               else
                   $event_date='';
                   
                    if($e_created_dt && $e_created_dt!='0000-00-00 00:00:00')
                   $e_created_dt=date('d-m-Y h:i a',strtotime($e_created_dt));
               else
                   $e_created_dt='';

              $current_date_cal=date('d-m-Y');


					$event_cate_str = '';
					foreach ($event_cat_list as $cid => $cname) {
						if ($cid == $e_category)
						{
							$event_cate_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
							$event_cate_string= $cname ;
						}
						else
							$event_cate_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}
					$event_type_str = '';
					foreach ($event_type_list as $cid => $cname) {
						if ($cid == $e_type){
							$event_type_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
						   	$event_type_string= $cname ;
						}
						else
							$event_type_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}
				//	$e_department_list = explode(',', $e_department);
					$dept_type_str = '';
					foreach ($dept_type_list as $cid => $cname) {
						if (in_array($cid, $e_department) == true){
							$dept_type_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
						    $dept_type_string= $cname ;
						}
						else
							$dept_type_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}
					$event_location_str = '';
					foreach ($event_location_list as $cid => $cname) {
						if ($cid == $e_ilocation){
							$event_location_str .= '<option value="' . $cid . '" selected >' . $cname . '</option>';
						    $event_location_string= $cname ;
					  }	else
							$event_location_str .= '<option value="' . $cid . '" >' . $cname . '</option>';
					}
					$st_list=getDeptStaff($e_department);
					$event_staff_str = '';
					foreach ($st_list['array'] as $cid => $cname) {
						if ($cid == $e_towner){
							$event_staff_str .= '<option value="'. $cid .'" selected >' . $cname . '</option>';
						    $event_staff_string= $cname ;
						    
						}
						else
							$event_staff_str .= '<option value="'. $cid .'" >' . $cname . '</option>';
					}
        
					$revent_staff_str = '';
					foreach ($st_list['array'] as $cid => $cname) {
						if ($cid == $e_rowner)
							$revent_staff_str .= '<input type="hidden" id="e_rowner" name="e_rowner" value="'. $cid .'" />'.$cname.'';
					/*	else
							$revent_staff_str .= '<option value="'. $cid .'" >' . $cname . '</option>';*/
					}

					if ($e_from_date && $e_from_date !='0000-00-00 00:00:00')
						$e_from_date = date('d-m-Y H:i', strtotime($e_from_date));
					else
						$e_from_date = '';
					if ($e_to_date && $e_to_date !='0000-00-00 00:00:00')
						$e_to_date = date('d-m-Y H:i', strtotime($e_to_date));
					else
						$e_to_date = '';
		//////Current day data
          $same_data_title_d='';
          $event_date_format=date('Y-m-d',strtotime($event_date));
          $sql_section_d="SELECT * FROM tv_academic_event where del=1 AND e_task=1 AND e_task_created='$event_date_format' AND id!='$r_id'";
              $result_section_d=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_d); 
              $row_count_d=mysqli_num_rows($result_section_d);
            
                while(($row_section_d=mysqli_fetch_array($result_section_d))!=false)
                {
                 $event_id_d=$row_section_d['event_id'];  
                 $event_status_d=$row_section_d['e_status'];
                 $department_d=explode(',',$row_section_d['e_department']);
                 $title_d=$row_section_d['title']; 
             
              
                $dept_str_d='';
                   foreach($department_d as $deptid_d){
                       if($dept_type_list[$deptid_d])
                       $dept_str_d.=$dept_type_list[$deptid_d].', ';
                   }
                     $dept_str_d=substr($dept_str_d,0,-2);
                   
                   $same_data_title_d.=$event_id_d.' | '.$dept_str_d.'<br><strong>'.$title_d.'</strong> | <span style="color:blue">'.$status_name_array[$event_status_d].'</span><br>';
                  }
                  
                  //////Previous day data
          $same_data_title_p='';
          $event_date_format_p=date('Y-m-d',strtotime($event_date));
          $prev_date = date('Y-m-d', strtotime($event_date_format_p.' -1 day'));
          $sql_section_p="SELECT * FROM tv_academic_event where del=1 AND e_task=1 AND e_task_created='$prev_date' AND id!='$r_id'";
              $result_section_p=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_p); 
              $row_count_p=mysqli_num_rows($result_section_p);
            
                while(($row_section_p=mysqli_fetch_array($result_section_p))!=false)
                {
                 $event_id_p=$row_section_p['event_id'];  
                 $event_date_p=$row_section_p['event_date'];
                 $event_status_p=$row_section_p['e_status'];
                 $department_p=explode(',',$row_section_p['e_department']);
                 $title_p=$row_section_p['title']; 
             
                $event_date_p=date('d-m-Y',strtotime($event_date_p));
                $dept_str_p='';
                   foreach($department_p as $deptid_p){
                       if($dept_type_list[$deptid_p])
                       $dept_str_p.=$dept_type_list[$deptid_p].', ';
                   }
                     $dept_str_p=substr($dept_str_p,0,-2);
                     
                   
                   $same_data_title_p.=$event_date_p.' | '.$event_id_p.' | '.$dept_str_p.'<br><strong>'.$title_p.'</strong> | <span style="color:blue">'.$status_name_array[$event_status_p].'</span><br>';
                  }
                  
                          //////Next day data
          $same_data_title_n='';
          $event_date_format_n=date('Y-m-d',strtotime($event_date));
          $next_date = date('Y-m-d', strtotime($event_date_format_n.' +1 day'));
          $sql_section_n="SELECT * FROM tv_academic_event where del=1 AND e_task=1 AND e_task_created='$next_date' AND id!='$r_id'";
              $result_section_n=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_n); 
              $row_count_n=mysqli_num_rows($result_section_n);
            
                while(($row_section_n=mysqli_fetch_array($result_section_n))!=false)
                {
                 $event_id_n=$row_section_n['event_id'];
                 $event_date_n=$row_section_n['event_date'];
                 $event_status_n=$row_section_n['e_status'];
                 $department_n=explode(',',$row_section_n['e_department']);
                 $title_n=$row_section_n['title']; 
             
                 $event_date_n=date('d-m-Y',strtotime($event_date_n));
                $dept_str_n='';
                   foreach($department_n as $deptid_n){
                       if($dept_type_list[$deptid_n])
                       $dept_str_n.=$dept_type_list[$deptid_n].', ';
                   }
                     $dept_str_n=substr($dept_str_n,0,-2);
                   
                   $same_data_title_n.=$event_date_n.' | '.$event_id_n.' | '.$dept_str_n.'<br><strong>'.$title_n.'</strong> | <span style="color:blue">'.$status_name_array[$event_status_n].'</span><br>';
                  }
  
                $c1=$c2=$c3=$c4='';
                 if($l_status=='3')
                $c4=' checked ';
                else if($l_status=='2')
                $c3=' checked ';
                else if($l_status=='1')
                $c2=' checked ';
                else
                $c1=' checked ';
                if($e_task_created_ref==0)
              {
               $approve_html='<table cellpadding="0" cellspacing="0" border="0" width="100%"  ><tr><td width="70%"><table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               <tr><td width="29%"><input type="hidden"  name="task_already_created" id="task_already_created" value="'.$e_task_created_ref. '" />Event ID</td><td colspan="3">'.$event_id.' | Requested Date On: '.$e_created_dt.'</td></tr>
               <tr><td>Category</td><td colspan="3"><select name="event_category" id="event_category"   class="form-control" ><option value="">--Category--</option>' . $event_cate_str . '</select></td></tr>
               <tr><td>Title</td><td colspan="3"><strong><input name="event_title" id="event_title" class="form-control" type="text" value="' . $e_title . '" autocomplete="off"/></strong> </td></tr>
                <tr><td>Event Type</td><td colspan="3"><select name="event_type" id="event_type"   class="form-control" ><option value="">--Type--</option>' . $event_type_str . '</select></td></tr>
               <tr><td>Department</td><td colspan="3"><select name="dept_type[]" id="dept_type" onChange="getStaffList()" multiple class="multiple_check form-control" > ' . $dept_type_str . '</select></td></tr>
               <tr><td>From Date</td><td width="53%"><input type="hidden"  name="revent_dt" id="revent_dt" value="'.$current_date_cal. ' 00:00" />	<input name="e_from_date" id="e_from_date" class="form-control dtcalendar" type="text" maxlength="16" placeholder="dd-mm-yyyy HH:MM"  value="'. $e_from_date . '" autocomplete="off" /></td>
                 <td width="53%">To Date</td>
                 <td width="53%"><input name="e_to_date" id="e_to_date" class="form-control dtcalendar" type="text" maxlength="16" placeholder="dd-mm-yyyy HH:MM"  value="' . $e_to_date . '" autocomplete="off" /></td>
               </tr>  
               
               <tr><td rowspan="2">Location</td><td colspan="3"><label><input type="checkbox" name="e_icampus" value="1" ' . ($e_icampus == 1 ? 'checked' : '') . ' > In </label><select name="e_ilocation" id="e_ilocation"   class="form-control" ><option value="">--Location--</option>'.$event_location_str.'</select>
                 </td>
               </tr>
               <tr>
                 <td colspan="3"><label><input type="checkbox" name="e_ocampus" value="1" ' . ($e_ocampus == 1 ? 'checked' : '') . ' > Out </label><input name="e_olocation" id="e_olocation" type="text"  class="form-control" value="' . $e_olocation . '" /></td>
               </tr>
                 
               <tr><td>Requested Owner</td><td  colspan="3">'.$revent_staff_str.'</td></tr> 
				<tr><td>Task Owner</td><td colspan="3" id="towner_con"><select name="e_towner" id="e_towner"  style="width:180px;"  class="form-control" ><option value="">--Task Owner--</option>'.$event_staff_str.'</select></td></tr>
               <tr><td>Status</td><td colspan="3">
               <label><input name="att_status" type="radio" id="att_status1" value="0" '.$c1.'/> Pending</label>
               <label><input name="att_status" type="radio" id="att_status2" value="1" '.$c2.'/> Approved</label>
               <label><input name="att_status" type="radio" id="att_status3" value="2" '.$c3.'/> Rejected</label>
                <label><input name="att_status" type="radio" id="att_status4" value="3" '.$c4.'/> OnHold</label>
               <input type="hidden" name="rid" value="'.$r_id.'" /> </td></tr> 
                <tr><td>Reason</td><td colspan="3"><textarea name="e_reason" id="e_reason" class="form-control" >'.$e_reason .'</textarea> </td></tr></table> </td>';
                
                $approve_html.='<td width="30%" valign="top"><table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >';
                
               if($row_count_d>0)  {    
                    $approve_html.='<tr><td colspan="4"><strong style="color:red">Event in Current Day: </strong><br>'. $same_data_title_d.'</td></tr>';
                }
                if($row_count_p>0)  {    
                    $approve_html.='<tr><td colspan="4"><strong style="color:red">Event in Previous Day: </strong><br>'. $same_data_title_p.'</td></tr>';
                }
                if($row_count_n>0)  {    
                    $approve_html.='<tr><td colspan="4"><strong style="color:red">Event in Next Day: </strong><br>'. $same_data_title_n.'</td></tr>';
                }
                  
               $approve_html.='</table></td></tr> </table>';
               
}else{
      $approve_html='<table cellpadding="0" cellspacing="0" border="0" width="100%"  ><tr><td width="70%"><table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               <tr><td width="29%"><input type="hidden"  name="task_already_created" id="task_already_created" value="'.$e_task_created_ref. '" />Event ID</td><td colspan="3">'.$event_id.' | Requested Date On: '.$e_created_dt.'</td></tr>
               <tr><td>Category</td><td colspan="3">' . $event_cate_string . '</td></tr>
               <tr><td>Title</td><td colspan="3"><strong>' . $e_title . '</strong> </td></tr>
                <tr><td>Event Type</td><td colspan="3">' . $event_type_string . '</td></tr>
               <tr><td>Department</td><td colspan="3">' . $dept_type_string . '</td></tr>
               <tr><td>From Date</td><td width="11%">'. $e_from_date.'</td>
                 <td width="11%">To Date</td>
                 <td width="53%">'. $e_to_date .'</td>
               </tr>  
               
               <tr><td rowspan="2">Location</td><td colspan="3"><label>In : </label>'.$event_location_string.'
                </td>
               </tr>
               <tr>
                 <td colspan="3"> <label>Out : </label>
                 ' . $e_olocation . '</td>
               </tr>
                 
               <tr><td>Requested Owner</td><td  colspan="3">'.$revent_staff_str.'</td></tr> 
				<tr><td>Task Owner</td><td colspan="3" id="towner_con">'.$event_staff_string.'</td></tr>
               <tr><td>Status</td><td colspan="3">
               <label style="color:green"> Approved</label>
               <input type="hidden" name="rid" value="'.$r_id.'" /> </td></tr> 
                <tr><td>Reason</td><td colspan="3">'.$e_reason .' </td></tr></table> </td>';
                
                $approve_html.='<td width="30%" valign="top"><table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >';
                
               if($row_count_d>0)  {    
                    $approve_html.='<tr><td colspan="4"><strong style="color:red">Event in Current Day: </strong><br>'. $same_data_title_d.'</td></tr>';
                }
                if($row_count_p>0)  {    
                    $approve_html.='<tr><td colspan="4"><strong style="color:red">Event in Previous Day: </strong><br>'. $same_data_title_p.'</td></tr>';
                }
                if($row_count_n>0)  {    
                    $approve_html.='<tr><td colspan="4"><strong style="color:red">Event in Next Day: </strong><br>'. $same_data_title_n.'</td></tr>';
                }
                  
               $approve_html.='</table></td></tr> </table>';
}
               
               
               $approve_content_data.='
               <textarea id="approve_count_'.$counter.'" style="display:none;">'.htmlentities($approve_html, ENT_QUOTES).'</textarea>';


               echo  '
                <tr >
                <td height="35">'.$event_id.'</td>
                <td><strong>'.$e_title.'</strong><br>
                '.$event_cat_list[$e_category].' | '.$event_type_list[$e_type].' | Created at '.$event_date.'</td>
                <td>'.$dept_str.' </td>
               	<td>'.$date_str.'</td>
               	<td>'.$status_name_array[$l_status].'</td>';
               	   if($e_task_created_ref==0)
                   {
                  echo  '	<td><button type="button" class="btn btn-sm btn-danger padding_8" title="Trash"    onClick="callApprove(\'approve_count_'.$counter.'\')"> Approve / Reject</button></td>';
                   }else{
                    echo  '  <td><button type="button" class="btn btn-sm btn-danger padding_8" title="Trash"    onClick="callApprove(\'approve_count_'.$counter.'\')"> Task Created</button></td> '; 
                   }
                 echo  ' </tr>';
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
              <div class="form-group">
                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                    <tr><td>Status</td><td>Overall</td><td>This Week</td><td>This Month</td></tr>
                
                  <?PHP
                      $current_date=date('Y-m-d');
                   $sql_o_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT e_status, count(e_status) FROM tv_academic_event WHERE del=1 AND from_date >= '$current_date' AND e_task=1 GROUP BY e_status order by e_status ASC");
                   $status_o_array=array();
                   $total_o_req=0;
                   while(($row_o_report=mysqli_fetch_array($sql_o_report))!=false)
                   {
                     $status_o_id=$row_o_report[0];
                     $status_o_count=$row_o_report[1];
                     $status_o_array[$status_o_id]=$status_o_count;
                     $total_o_req+=$status_o_count;
                   }
                   
                   
                   $week7days = date('Y-m-d', strtotime('+7 days'));
                  
                    $sql_w_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT e_status, count(e_status) FROM tv_academic_event WHERE del=1 AND e_task=1 AND (from_date >= '$current_date' AND from_date  <= '$week7days') GROUP BY e_status order by e_status ASC");
                    
                   $status_w_array=array();
                   $total_w_req=0;
                   while(($row_w_report=mysqli_fetch_array($sql_w_report))!=false)
                   {
                     $status_w_id=$row_w_report[0];
                     $status_w_count=$row_w_report[1];
                     $status_w_array[$status_w_id]=$status_w_count;
                     $total_w_req+=$status_w_count;
                   }
                   
                    $monthdays = date('Y-m-d', strtotime('+1 month'));
                  
                      $sql_m_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT e_status, count(e_status) FROM tv_academic_event WHERE del=1 AND e_task=1 AND (from_date >= '$current_date' AND from_date  <= '$monthdays')  GROUP BY e_status order by e_status ASC");
                   $status_m_array=array();
                   $total_m_req=0;
                   while(($row_m_report=mysqli_fetch_array($sql_m_report))!=false)
                   {
                     $status_m_id=$row_m_report[0];
                     $status_m_count=$row_m_report[1];
                     $status_m_array[$status_m_id]=$status_m_count;
                     $total_m_req+=$status_m_count;
                   }
                   echo '
                   <tr><td>Requested</td><td>'.$total_o_req.'</td><td>'.$total_w_req.'</td><td>'.$total_m_req.'</td></tr>
                   <tr><td>Approved</td><td>'.($status_o_array[1]+0).'</td><td>'.($status_w_array[1]+0).'</td><td>'.($status_m_array[1]+0).'</td></tr>
                   <tr><td>Pending</td><td>'.($status_o_array[0]+0).'</td><td>'.($status_w_array[0]+0).'</td><td>'.($status_m_array[0]+0).'</td></tr>
                   <tr><td>Rejected</td><td>'.($status_o_array[2]+0).'</td><td>'.($status_w_array[2]+0).'</td><td>'.($status_m_array[2]+0).'</td></tr>
                    <tr><td>OnHold</td><td>'.($status_o_array[3]+0).'</td><td>'.($status_w_array[3]+0).'</td><td>'.($status_m_array[3]+0).'</td></tr>';

                  ?>

              </table>
              </div>
              </div>
              </div>
              </div>
              
                   <header class="panel-heading">
              Last Approved
              </header>
              <div class="panel-body">
              <div class="col-sm-12">
              <div class="form">


              <div class="form-group" >

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                  <?PHP
               
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT event_id,title,from_date,to_date,e_department,updated_dt  FROM tv_academic_event WHERE del=1 AND e_status = '1'  AND e_task=1  order by updated_dt DESC LIMIT 2");
               
                while(($row_fee=mysqli_fetch_array($sql_report))!=false)
                   {  
               $event_id=$row_fee['event_id'];
               $event_date=$row_fee['event_date'];
               $e_title=$row_fee['title'];
               $e_from_date=$row_fee['from_date'];
               $e_to_date=$row_fee['to_date'];
               $e_updated_dt=$row_fee['updated_dt'];
               $e_department=explode(',',$row_fee['e_department']);
                  $dept_str='';
                   foreach($e_department as $deptid){
                       if($dept_type_list[$deptid])
                       $dept_str.=$dept_type_list[$deptid].', ';
                   }
                   $dept_str=substr($dept_str,0,-2);
                   
                  
               $current_date=date('Y-m-d');  
                $date_str='';
              
              $c_from_date=date('d-m-y',strtotime($e_from_date));
              $c_to_date=date('d-m-y',strtotime($e_to_date));
              
             if($c_from_date!=$c_to_date){
               if($e_from_date!='0000-00-00 00:00:00' && $e_from_date) 
                 $date_str=date('d-m-y h:i a',strtotime($e_from_date));
               if($e_to_date!='0000-00-00 00:00:00' && $e_to_date) 
                 $date_str.=($date_str?' - ':'').date('d-m-y h:i a',strtotime($e_to_date)); 
             }else{
                if($e_from_date!='0000-00-00 00:00:00' && $e_from_date) 
                 $date_str=date('d-m-y h:i a',strtotime($e_from_date)); 
                if($e_to_date!='0000-00-00 00:00:00' && $e_to_date) 
                 $date_str.=($date_str?' - ':'').date('h:i a',strtotime($e_to_date)); 
             }
                      
                $adate_str='';
              
               if($e_updated_dt!='0000-00-00 00:00:00' && $e_updated_dt) 
                 $adate_str=date('d-m-y h:i a',strtotime($e_updated_dt));
              
                 
                  
                   echo '
                   <tr><td>'.$event_id.' | '.$dept_str.'</br><strong>'.$e_title.'</strong><br>Event On: '.$date_str.'</br>Approved On: '.$adate_str.'</td></tr>';
}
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
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_time_picker_1'];
  
  
  
  
 function getDeptStaff($dpt_list){ 
	$staff_id_array=array();
	$staff_mobile_array=array();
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
							$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, staff_id, staff_title, staff_initial, staff_name,mobile_1 FROM  staff_profile_tb WHERE del=1 AND (releaving_date > DATE(NOW()) OR releaving_date="0000-00-00")  '.$staff_id_search.'  ORDER BY staff_id ASC');	
							
        			while(($row_staff=mysqli_fetch_array($result_staff))!=false)
							{			 
								$st_id=$row_staff[0];
								$st_name=$row_staff[1].' - '.stripslashes(trim($row_staff[2].' '.$row_staff[3].' '.$row_staff[4]));
                                $st_mobile=$row_staff[5];
                                
								$staff_id_str.="<option value='$st_id'>$st_name</option>";
								$staff_id_array[$st_id]=$st_name;
								$staff_mobile_array[$st_id]=$st_mobile;
							}
					} 
			}  
			return array('array' => $staff_id_array, 'list' => $staff_id_str, 'mobile' => $staff_mobile_array);
		
} 
  
  
  ?>
   <script>

   function getStaffList(){
     
	var dept_list=$("#dept_type").val();
	if(dept_list.length>0){	
		$('#towner_con').html('<select name="e_towner" id="e_towner"   class="form-control"  style="width:180px;"><option value="">--Task Owner--</option> </select>');
    
		$.ajax({
				url: 'tv_aevent_more.php?flag=2',
				type: 'POST',
				data: {
						dept: dept_list 
				},
				success: function (response_text) {
						var obj = JSON.parse(response_text);
						var staff_list='';
						if (obj[0] == 1) {
									staff_list=obj[1];  
						} 
						$('#towner_con').html('<select name="e_towner" id="e_towner"   class="form-control" style="width:180px;" ><option value="">--Task Owner--</option> '+staff_list+'</select>');
				    
				    
				}
		});
	}
	else{
		$('#towner_con').html('<select name="e_towner" id="e_towner"   class="form-control"  style="width:180px;"><option value="">--Task Owner--</option> </select>');
	
	}
}
   


   setDatepicker("#from_date","#to_date");
//$('#dept_type').multipleSelect({ filter: true });



function setDateTimepicker(frange,trange)
{
//var revent_dt = document.getElementById("revent_dt").value;
	var revent_dt=$("#revent_dt").val();
$( frange ).datetimepicker( "remove" );
$( trange ).datetimepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0,  startView: 2, startDate: "'"+revent_dt+"'", endDate: "'"+trval+"'", forceParse: 0 });
}
else{
$(frange ).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startDate: "'"+revent_dt+"'", startView: 2, forceParse: 0  });
}
if(frval)
{
$(trange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0,  startView: 2, startDate: "'"+frval+"'", forceParse: 0  });
}
else {
$( trange ).datetimepicker({ format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, startDate: "'"+revent_dt+"'", forceParse: 0   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datetimepicker( "remove" );
$(frange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, forceParse: 0, startDate: "'"+revent_dt+"'", endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datetimepicker( "remove" );
$(trange).datetimepicker({format: "dd-mm-yyyy hh:ii",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 2, forceParse: 0, startDate: "'"+frval+"'"  });
}
});
}
function callApprove(appid)
{
 $("#approve_content_data").html($("#"+appid).val());

 if($("#task_already_created").val()!=0){ 
     $("#confirm_btn").hide();
  }else{
     $("#confirm_btn").show();
  }
  $("#myModal2").modal("show");
setDateTimepicker("#e_from_date","#e_to_date");
$('.multiple_check').multipleSelect(); 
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
