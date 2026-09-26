<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
$current_date_ref=$_POST['current_date'];
$att_type_ref=$_POST['att_type'];
///////////////Update Log////////////////
$log_object=array($url_ref,'Generate','Successful',$current_date_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

}
else {
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

if($current_date_ref=='') $current_date_ref=date('d-m-Y');
if($att_type_ref=='') $att_type_ref='Teaching';


function staffAuthentication($opt='')
{
 
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_staff FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
//  echo $sql_desig;
  $staff_id_search_str='';
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$opt.'id="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  return $staff_id_search_str;
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
     <link href='css/salary.css?v=2' rel='stylesheet' type='text/css' />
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
      <div class="panel-body">
<div class="form">

  <div class="form-group ">
    <label  class="control-label col-sm-2"> Date </label>
    <div class="col-sm-2">
      <input name="current_date" type="text" class="form-control calendar" id="current_date"  value="<?PHP echo $current_date_ref ?>"  />
  </div>
  <div class="col-sm-3">
    <?PHP 
      $c1=$c2=$c3='';
      $ref_search_str='';
      $title_label='';
      if($att_type_ref=='All'){ $c3='checked'; $ref_search_str='AND (sub_category="Teaching" OR sub_category="Non Teaching" )   ';}
      else if($att_type_ref=='NON Teaching'){ $c2='checked'; $ref_search_str='AND (sub_category="Non Teaching" OR category="Administration" ) '; $title_label="Non Teaching"; }
      else { $c1='checked'; $ref_search_str='AND sub_category="Teaching" AND  category_name!="Administration" '; $title_label="Teaching"; }
    ?>
    <label><input name="att_type" type="radio" value="Teaching" <?PHP echo $c1 ?>   /> Teaching </label>  
    <label><input name="att_type" type="radio" value="NON Teaching" <?PHP echo $c2 ?>   /> Non Teaching </label>  
    <label><input name="att_type" type="radio" value="All" <?PHP echo $c3 ?>   /> All </label>  
  </div>
  <div class="col-sm-2"><input type="submit" name="Submit" value="Go"   class="btn btn-danger"  /> </div>
  <?PHP

 if($_POST['Submit']=='Go' &&  $current_date_ref )
 { ?>
 <div class="col-sm-1 text-right">
<input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_report_span','1','')" /></div>
   <?PHP
   
    $att_header=array();
   $print_setup=callPrintSetup(1);
   $att_header[0]=$title_label." Staff Attendance";
   $att_header[1]=date('d-m-Y',strtotime($current_date_ref)); 
   callPrintHeader($att_header,$print_setup);
    //
 }
 ?>
  </div>
<?PHP
if($_POST['Submit']=='Go' &&  $current_date_ref ){
?>
     <div class="form-group " >
          <p></p>
     <div class="col-sm-12" id="att_report_span">

  <?PHP 
  $cdate=date('Y-m-d',strtotime($current_date_ref));  
  $atype='out';
  $academic_course_name_label='Staff Attendance';
  if($cdate && $atype)
  {
    $department_array=array(); 
    $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
    $c_id=$row_section['id'];
    $category_name=$row_section['name'];
    $category_name=stripslashes($category_name);
    $department_array[$c_id]=$category_name;
    }
    
    $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
    $c_id=$row_section['id'];
    $category_name=$row_section['name'];
    $category_name=stripslashes($category_name);
    $designation_array[$c_id]=$category_name;
    }
    
    
  include_once('staff_attendance.php');
    $cat_str=''; 
    $sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 '.$ref_search_str.' ORDER BY category_order ASC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	$f_category_name_list=array();
	while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
	{
        $cat_id=$row_c_academic['id'];                                                                      
        $category_name=$row_c_academic['category_name'];
        $f_category_name_list[$cat_id]=$category_name;
        $cat_str.=' A.job_category="'.$cat_id.'" OR';
  
	}
	if($cat_str)$cat_str=" AND (".substr($cat_str,0,-2).")";
						
     

    $afn=trim(substr(strtolower($atype),0,9));
    $colspan="5";
    if($atype=='working')
    {     
    $td_head="<th width='200' nowrap align='left'> </th>  ";
    }
    else if($atype!='working' && $afn!='afternoon' && $afn!='forenoon'){
    $td_head="<th width='100' nowrap align='left' colspan='2'>". strtoupper(strtolower($atype)) ."</th>
    <th width='200' nowrap align='left'>Other FP </th>  ";
     $f_report_title.='<br><p>Attendance:   <strong>'.strtoupper(strtolower($atype)).'</strong> on '.date('d-m-Y',strtotime($cdate)).'</p>';
    $colspan="7";
    }
    else
    {
      $td_head=" 
      <th width='50' nowrap align='left'>Status</th>
      <th width='150' nowrap align='left'>Comments</th>
      <th width='50' nowrap align='left'>Last 7 days</th>
      <th width='50' nowrap align='left'>Periods</th>
      ";
       $colspan="8";
      $f_report_title.='<br><p>Attendance:   <strong>'.$atype.'</strong> on '.date('d-m-Y',strtotime($cdate)).'</p>';
    }

    if($atype=='out')
    { 
       $colspan="9";
    $td_head="
    <th width='100' nowrap align='left' colspan='2'>IN</th>".$td_head;
    } 

    $field_name_list_label=" 
    <table cellpadding='4' cellspacing='0' class='table table-bordered'>
    <thead  >
    <tr >
      <th nowrap valign='top' colspan='$colspan' height='30' class='border_none' > </th>
    </tr>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='20' align='left'>S.No.</th>
    <th width='50' nowrap align='left'>S.ID</th>
    <th width='200' nowrap align='left'>Staff Name</th>
    <th width='150' nowrap align='left'>Designation</th>
    ".
    $td_head
    ."
    </tr></thead>
   <tfoot >
    <tr >
      <th nowrap valign='top' colspan='$colspan' height='30' class='border_none' > </th>
    </tr>
    </tfoot>
    <tbody>";
    $counter=0;
    $counter1=0;
    $abStr=array('p'=>'Present','la'=>'Late','pe'=>'Permission','a'=>'Absent');
    $abClr=array('la'=>"style='background:rgba(253,216,53,0.6);'",
    'pe'=>"style='background:rgba(255,179,0,0.6);'",
    'a'=>"style='background:rgba(255,171,145,0.6);'",
    'o' => "style='background:rgba(255,138,101,0.7);'");
    
    /*$sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category" '.$cat_str1.'  AND del!=0 ORDER BY category_order ASC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
	{
     $cts_id=$row_c_academic['id'];
     $category_name=$row_c_academic['category_name'];
                                                        

  $sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, staff_id, att_category, staff_title, staff_name, staff_initial, job_category 
    FROM staff_profile_tb WHERE del =1   AND ( releaving_date='0000-00-00' OR releaving_date>'$cdate')  $cat_str ORDER BY staff_id ASC ");
    */ 
    $staff_order=getstaffOrder();
  $staff_order_str="";
  if($staff_order)
  $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
          
          $staff_authentication_str=staffAuthentication("A.");
       
     $sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id , A.staff_id, A.att_category, A.staff_title, A.staff_name, A.staff_initial, A.job_category, B.category_sname, B.id
  FROM staff_profile_tb AS A
  INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
  WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate')  $cat_str
  AND B.category = 'Category' AND A.job_category!='271'  $staff_authentication_str  $staff_order_str ");
   //echo $sql_staff;
    $dept_time_details=array();
    $field_name_array=array();
    $f_tmp_data='';
    $dept_data_list=array();
    $final_staff_list=array();
    $final_cat_att=array();
    $format_type=0;
     while(($row_staff=mysqli_fetch_array($sql_staff))!=false)
    {
        $st_id=$row_staff[0];
        $staff_id=$row_staff[1];
        $att_category=$row_staff[2];
        $name_title=$row_staff[3];
        $staff_name=$row_staff[4];
        $staff_initial=$row_staff[5];
        $jcat=$row_staff[6];
        
        
       
        $staff_name=stripslashes($staff_name);
        $staff_initial=stripslashes($staff_initial);
        if(trim($name_title))
        $name_title=$name_title.'. ';
        else
        $name_title='';
        $staff_name=trim($name_title.$staff_name.' '.$staff_initial);
        
       
        $e_department='0';
        $e_designation=0;
        $sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' AND is_academic=1 ORDER BY id DESC";
        
       
        
        $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
        if(mysqli_num_rows($result_search)>0)
        {
        $row_search=mysqli_fetch_array($result_search);
        $e_department=$row_search['department']; 
        $e_designation=$row_search['designation']; 
        }
        $e_designation=$designation_array[$e_designation];
        $final_staff_list[$st_id]['id']=$staff_id;
		$final_staff_list[$st_id]['name']=$staff_name;
		$final_staff_list[$st_id]['dept']=$department_array[$e_department];
		
		 
    

        $late_permission=getLPTime($att_category);
        $attendance_status=getAttendance($st_id,$staff_id,$cdate,$late_permission,'actual'); 
        $crntime=strtotime(date('Y-m-d H:i:s'));
        
        if($attendance_status['s']!='H')
        {
         $final_cat_att[$jcat]['wstaff']++; 
         if($attendance_status['mt'])  
          $final_cat_att[$jcat]['m'][$attendance_status['m']]++;
       
          if($attendance_status['et'])  
          $final_cat_att[$jcat]['e'][$attendance_status['e']]++;
     
          
        }

        $io_time='';
        $so_time=''; 
        if($atype=='working')
        {
        $final_cat_att[$jcat]['tstaff']++;
          if($attendance_status['s']!='H') 
          $io_time='Working'; 
          else 
          $io_time='Holiday';
          
          $dept_data_list[$e_department][$io_time][]="
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td> 
          <td valign='top' >".stripslashes($e_designation)."&nbsp;</td>
          <td nowrap valign='top' >&nbsp;</td>
          </tr>";
        }
        else {
       
     //if($frmtime<$crntime && $frmtime!=''){ 
         $final_cat_att[$jcat]['tstaff']++;
        if($afn=='afternoon' || $afn=='forenoon')
        {
            $format_type=1;
          $fp_status='No FP';
          $fp_comments='';
          if($attendance_status['mt']=='' && $attendance_status['s']!='H' && $atype=='Forenoon Not Showing')
          $io_time=1;
          else if($attendance_status['et']=='' && $attendance_status['s']!='H' && $atype=='Afternoon Not Showing')
          $io_time=1;
          if(($afn=='forenoon' && $attendance_status['s']!='H')){
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $fp_status='LR Taken';
            if($row_l[0]==1)
            $fp_status='LR Approved';
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);


            if($atype=='Forenoon Leave')
            $io_time=1;
            else if($row_l[0]==1 && $atype=='Forenoon Leave Approval')
            $io_time=1;
            }

          }
          else if($afn=='afternoon' && $attendance_status['s']!='H' ){
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='afternoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $fp_status='LR Taken';
            if($row_l[0]==1)
            $fp_status='LR Approved';
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $fp_comments=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att);
            if($atype=='Afternoon Leave')
            $io_time=1;
            else if($row_l[0]==1 && $atype=='Afternoon Leave Approval')
            $io_time=1;
            }
          }
          if($io_time==1){
          $dept_data_list[$e_department][]="
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td> 
          <td valign='top' >".stripslashes($e_designation)."&nbsp;</td>
          <td nowrap valign='top' >".$fp_status."</td>
          <td nowrap valign='top' >".$fp_comments."</td>
          <td nowrap valign='top' >&nbsp;</td>
          <td nowrap valign='top' >&nbsp;</td>
          </tr>";
        }
        }
        else{
            $format_type=2;
         $intime='';
         $inout_status='';
         $bgcolor='';
         if($atype=='out' && $attendance_status['s']!='H')
         {
          
         $min_status='';
         $min_time=$attendance_status['mt'];
        $bgcolor=$abClr[$attendance_status['m']];
        if($attendance_status['mt']) 
        $min_status=$abStr[$attendance_status['m']];   
        else if(!$attendance_status['mt'])
        {
            $final_cat_att[$jcat]['m']['ab']++;
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $min_time='LR Taken';
            $final_cat_att[$jcat]['m']['lrt']++;
            if($row_l[0]==1)
            {
            $final_cat_att[$jcat]['m']['lra']++;
            $min_time='LR Approved';
            }
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $min_status=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att); 
            }
            $bgcolor=$abClr['o'];
            if($min_status=='')$min_status='No FP'; 
            if($min_time=='')$min_time='-';   
        } 
        
        $intime="
        <td nowrap valign='top' $bgcolor>".$min_time."&nbsp;</td>
        <td nowrap valign='top' $bgcolor>".$min_status."&nbsp;</td>";
        $bgcolor='';
        
         }
         else{
             
        $intime="
        <td nowrap valign='top' $bgcolor> -&nbsp;</td>
        <td nowrap valign='top' $bgcolor> &nbsp;</td>";
        $bgcolor='';
         }
        
        if($attendance_status['mt'] && $attendance_status['s']!='H' && $atype=='in')
        { 
            $io_time=$attendance_status['mt'];
         
            $inout_status=$abStr[$attendance_status['m']];
            $bgcolor=$abClr[$attendance_status['m']];  
        }
        else if($attendance_status['s']!='H' && $atype=='in')
        {  
            $final_cat_att[$jcat]['m']['ab']++;
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='forenoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $io_time='LR Taken';
            $final_cat_att[$jcat]['m']['lrt']++;
            if($row_l[0]==1)
            {
            $final_cat_att[$jcat]['m']['lra']++;
            $io_time='LR Approved';
            }
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $inout_status=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att); 
            } 
            $bgcolor=$abClr['o'];
            if($inout_status=='')$inout_status='No FP';
            if($io_time=='')$io_time='-';   
        }
        else if($attendance_status['et'] && $attendance_status['s']!='H' && $atype=='out')
        {
            $io_time=$attendance_status['et']; 
            $inout_status=$abStr[$attendance_status['e']];  
            $bgcolor=$abClr[$attendance_status['e']];
        }
        else if($attendance_status['s']!='H' && $atype=='out')
        {  
            $final_cat_att[$jcat]['e']['ab']++;
            $row_l=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.status, A.id, A.r_att, A.m_att, B.leave_type, B.comments FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON A.request_id=B.id WHERE A.del=1 AND A.req_date='$cdate' AND A.staff_id='$st_id' AND (A.r_session='fullday' OR A.r_session='afternoon') AND A.status<=1 AND B.del=1"));
            if($row_l[1])
            {
            $io_time='LR Taken';
            $final_cat_att[$jcat]['e']['lrt']++;
            if($row_l[0]==1)
            {
            $final_cat_att[$jcat]['e']['lra']++;
            $io_time='LR Approved';
            }
            $r_att=$row_l[2];
            $m_att=$row_l[3];
            $inout_status=$row_l[4].' | '.(($r_att==$m_att)? $r_att : '<del>'.$r_att.'</del> '.$m_att); 
            } 
            $bgcolor=$abClr['o'];
            if($inout_status=='')$inout_status='No FP';
            if($io_time=='')$io_time='-';   
        }
        else if($attendance_status['m']=='la' && $attendance_status['s']!='H' && $atype=='late')
        $io_time=$attendance_status['mt'];
        else if($attendance_status['m']=='pe' && $attendance_status['s']!='H' && $atype=='permission')
        $io_time=$attendance_status['mt'];
        else if($attendance_status['e']=='la' && $attendance_status['s']!='H' && $atype=='out late')
        $io_time=$attendance_status['et'];
        else if($attendance_status['e']=='pe' && $attendance_status['s']!='H' && $atype=='out permission')
        $io_time=$attendance_status['et'];

       // if($io_time){ 
            
            if($attendance_status['mt'])
            $so_time=$attendance_status['mt']; 
            else if($attendance_status['et'])
            $so_time=$attendance_status['et']; 
            else
            $so_time='23:50:00'; 
             
            $ftime=strtotime(date('Y-m-d'));   //.' '.$so_time
            $dept_data_list[$e_department][$ftime][]=" 
            <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
            <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
            <td nowrap valign='top' >".stripslashes($e_designation ?? '')."&nbsp;</td>
            ".$intime."
            <td nowrap valign='top' $bgcolor>".($io_time?$io_time:'-')."&nbsp;</td>
            <td nowrap valign='top' $bgcolor>".$inout_status."&nbsp;</td> 
           
          <td  valign='top' >".str_replace(', ',' -<br>',$attendance_status['other_entry'] ?? '').($attendance_status['other_entry']?' -':'')."&nbsp;</td>
            </tr>";
     // }
      }
       
       // }
        }

    } 
    if($format_type==1)
    {
        foreach($department_array as $d_id => $d_name)
        {
           if(sizeof($dept_data_list[$d_id])>0) 
           {
                $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name</strong></td>
                  </tr>";
              foreach($dept_data_list[$d_id] as $st_key => $staff_time)
              {
                $field_name_list_label.=  "<tr>
                <td nowrap valign='top'>".(++$counter)."</td>". $staff_time; 
                   
              } 
           }
        }
    }
    else if($format_type==2)
    {
       
    foreach($department_array as $d_id => $d_name)
    {
        $dept_time_details=$dept_data_list[$d_id];
        //if(sizeof($dept_time_details)>0) 
        if(is_array($dept_time_details) && sizeof($dept_time_details)>0)
        {
          //  ksort($dept_time_details);
             $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name</strong></td>
                  </tr>";
            foreach($dept_time_details as $key => $staff_details)
            {
                foreach($staff_details as $st_key => $staff_time)
                {
                    $field_name_list_label.=  "<tr>
                    <td nowrap valign='top'>".(++$counter)."</td>". $staff_time; 
                     
                }  
            } 
        } 
    }
        
    
    
    }
    else
    {
      
    if($atype=='working')
    {
        foreach($department_array as $d_id => $d_name)
        {
            $dept_time_details=$dept_data_list[$d_id]; 
              if(sizeof($dept_time_details['Working'])>0) 
              {  
                  $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name - Working</strong></td>
                  </tr>"; 
                  foreach($dept_time_details['Working'] as $st_key => $staff_time)
                  {
                    $field_name_list_label.=  "<tr>
                    <td nowrap valign='top'>".(++$counter)."</td>". $staff_time; 
                  } 
              }
              
              if(sizeof($dept_time_details['Holiday'])>0) 
              {  
                  $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
                  <td nowrap valign='top' colspan='$colspan'><strong>$d_name - Holiday</strong></td>
                  </tr>"; 
                  foreach($dept_time_details['Holiday'] as $st_key => $staff_time)
                  {
                    $field_name_list_label.=  "<tr>
                    <td nowrap valign='top'>".(++$counter)."</td>". $staff_time; 
                  } 
              } 
        }
    }
    
    }
 
    /*
    if($f_tmp_data)
    $field_name_list_label.=  "<tr bgcolor='#F4F4F4'>
      <td nowrap valign='top' colspan='$colspan'><strong>$category_name</strong></td>
      </tr>".$f_tmp_data;
    
 	} */

    $field_name_list_label.="</tbody></table>";
   
if($atype=='in' || $atype=='out')
	{/*
	    $cat_data_tmp='
					 <table cellpadding="0" cellspacing="0" border="0"  class="table table-bordered" > 
					 <tr><td '.($atype=='out'?' rowspan="2" ':'').'>
                   <table cellpadding="5" cellspacing="0" border="0"  class="table table-bordered" >
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="120" rowspan="2" height="35">Category</th>
                   <th width="30" rowspan="2" bgcolor="#B4B4B4">#S</th>
                   <th width="30" rowspan="2" bgcolor="#D4D4D4">#Sch</th>
                   <th colspan="7">Morning</th>
                   '.($atype=='out'?'<th colspan="7">Evening</th>':'').'  
                   </tr>
                   <tr> 
                   <th width="30" bgcolor="#E1ECD7">P</th>
                   <th width="30" bgcolor="#E1ECD7">La</th>
                   <th width="30" bgcolor="#E1ECD7">Per</th> 
                   <th width="30" bgcolor="#E1ECD7">Ab</th> 
                   <th width="30" bgcolor="#E1ECD7">AP</th> 
                   <th width="30" bgcolor="#E1ECD7">SLRG</th> 
                   <th width="30" bgcolor="#E1ECD7">SLRA</th> 
                   
                   '.($atype=='out'?'
                   <th width="30" bgcolor="#F3DC7B">P</th>
                   <th width="30" bgcolor="#F3DC7B">La</th>
                   <th width="30" bgcolor="#F3DC7B">Per</th> 
                   <th width="30" bgcolor="#F3DC7B">Ab</th> 
                   <th width="30" bgcolor="#F3DC7B">AP</th> 
                   <th width="30" bgcolor="#F3DC7B">SLRG</th> 
                   <th width="30" bgcolor="#F3DC7B">SLRA</th>':'').'
                     
                   </tr>
                   </thead><tbody>';
                    
                   $f_tot_att=array();
            	   foreach($f_category_name_list as $catid => $catname)
            	   {
            	       
            	   $cat_data_tmp.='<tr> 
                   <td > '.$catname.'</td>
                   <td class="text-right" bgcolor="#B4B4B4"> <strong>'.($final_cat_att[$catid]['tstaff']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#D4D4D4"> <strong>'.($final_cat_att[$catid]['wstaff']+0).'</strong> </td>
                    
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['p']+$final_cat_att[$catid]['m']['la']+$final_cat_att[$catid]['m']['pe']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['la']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['pe']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['a']+$final_cat_att[$catid]['m']['ab']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['a']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['lrt']+0).' </td>
                   <td class="text-right" bgcolor="#EFFAE4"> '.($final_cat_att[$catid]['m']['lra']+0).' </td>
                   
                   '.($atype=='out'?'
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['p']+$final_cat_att[$catid]['e']['la']+$final_cat_att[$catid]['e']['pe']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['la']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['pe']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['a']+$final_cat_att[$catid]['e']['ab']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['a']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['lrt']+0).' </td>
                   <td class="text-right" bgcolor="#FEE785"> '.($final_cat_att[$catid]['e']['lra']+0).' </td>':'').' 
                   </tr>';
                   $f_tot_att['tstaff']+=$final_cat_att[$catid]['tstaff']+0;
                   $f_tot_att['wstaff']+=$final_cat_att[$catid]['wstaff']+0;
                   $f_tot_att['m']['p']+=$final_cat_att[$catid]['m']['p']+0;
                   $f_tot_att['m']['la']+=$final_cat_att[$catid]['m']['la']+0;
                   $f_tot_att['m']['pe']+=$final_cat_att[$catid]['m']['pe']+0;
                   $f_tot_att['m']['a']+=$final_cat_att[$catid]['m']['a']+0;
                   $f_tot_att['m']['ab']+=$final_cat_att[$catid]['m']['ab']+0;
                   $f_tot_att['m']['lrt']+=$final_cat_att[$catid]['m']['lrt']+0;
                   $f_tot_att['m']['lra']+=$final_cat_att[$catid]['m']['lra']+0;
                   
                   
                   $f_tot_att['e']['p']+=$final_cat_att[$catid]['e']['p']+0;
                   $f_tot_att['e']['la']+=$final_cat_att[$catid]['e']['la']+0;
                   $f_tot_att['e']['pe']+=$final_cat_att[$catid]['e']['pe']+0;
                   $f_tot_att['e']['a']+=$final_cat_att[$catid]['e']['a']+0;
                   $f_tot_att['e']['ab']+=$final_cat_att[$catid]['e']['ab']+0;
                   $f_tot_att['e']['lrt']+=$final_cat_att[$catid]['e']['lrt']+0;
                   $f_tot_att['e']['lra']+=$final_cat_att[$catid]['e']['lra']+0;
                   
                   
                   $f_tot_att['m']['present']+=$final_cat_att[$catid]['m']['p']+$final_cat_att[$catid]['m']['la']+$final_cat_att[$catid]['m']['pe']+0;
                   $f_tot_att['e']['present']+=$final_cat_att[$catid]['e']['p']+$final_cat_att[$catid]['e']['la']+$final_cat_att[$catid]['e']['pe']+0;
                   
                   $f_tot_att['m']['absent']+=$final_cat_att[$catid]['m']['a']+0;
                   $f_tot_att['e']['absent']+=$final_cat_att[$catid]['e']['a']+0;
                   
                   
            	       
            	   }
            	   
            	   $cat_data_tmp.='<tr> 
                   <td > <strong>Total</strong></td>
                   <td class="text-right" bgcolor="#B4B4B4"> <strong>'.($f_tot_att['tstaff']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#D4D4D4"> <strong>'.($f_tot_att['wstaff']+0).'</strong> </td>
                    
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['present']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['la']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['pe']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['a']+$f_tot_att['m']['ab']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['a']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['lrt']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#EFFAE4"> <strong>'.($f_tot_att['m']['lra']+0).'</strong> </td>
                   
                   '.($atype=='out'?'
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['present']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['la']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['pe']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['a']+$f_tot_att['e']['ab']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['a']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['lrt']+0).'</strong> </td>
                   <td class="text-right" bgcolor="#FEE785"> <strong>'.($f_tot_att['e']['lra']+0).'</strong> </td>':'').' 
                   </tr>
                   </tbody></table></td><td nowrap>
                    <p style="text-align:center; padding:10px 8px 0px; font-size:13px; white-space:nowrap;" >Morning<br>Present<br><br>
                   <span style="font-size:30px; line-height:35px;">'.$f_tot_att['m']['present'].'</span><span style="font-size:20px; color:#999; line-height:35px;">'.($f_tot_att['m']['absent']>0?' + '.$f_tot_att['m']['absent']:'').'</span><br>
                  <span style="text-align:center; padding:10px 8px 0px; font-size:13px; white-space:nowrap;" > of '.($f_tot_att['tstaff']+0).'</span></p></td></tr> '.($atype=='out'?'
                  <tr><td nowrap> <p style="text-align:center; padding:10px 8px 0px; font-size:13px; white-space:nowrap;" > Evening<br>Present<br></br>
                   <span style="font-size:30px; line-height:35px;">'.$f_tot_att['e']['present'].'</span> <span style="font-size:20px; color:#999; line-height:35px;">'.($f_tot_att['e']['absent']>0?' + '.$f_tot_att['e']['absent']:'').'</span><br><span style="text-align:center; padding:10px 8px 0px; font-size:13px; white-space:nowrap;" > of '.($f_tot_att['tstaff']+0).'</span></p>
                  </td> </tr>':'').' </table>
                    <p><small><strong>Note:</strong> #S: Staff Strength / #Sch: Staff Scheduled  / P: Present / La: Late / Per: Permission / Ab: Absences / AP: Absences Punch / SLRG: Self Leave Request Generated / SLRA: Self Leave Request Approved</small></p> 
                   ';*/
            	    
	         $field_name_list_label=$cat_data_tmp.$field_name_list_label;
	        /* $status_string=array( '0'=>'Pending', '1' => 'Approved', '2' => 'Rejected', '3' => 'Cancelled');
	         foreach($status_string as $status_id => $status_name)
	         {
		 $field_smr_ack='';
				 $counter=0;   
                 $counter1=0;
				///////////////////////////LEave Request////////////////////
               $sql_fee="SELECT * FROM 	att_leave_request  where del=1 AND (DATE(created_dt)='$cdate' OR DATE(updated_dt)='$cdate') AND status='$status_id' ORDER BY created_dt ";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
				$field_smr_ack_tmp='';
               $status_name_array=array('Pending','Approve','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee['id'];
               $request_id=$row_fee['request_id'];
               $st_id=$row_fee['staff_id'];
               $staff_img=$row_fee['staff_img'];
               $from_date=$row_fee['from_date'];
               $to_date=$row_fee['to_date'];
               $leave_for=$row_fee['leave_for'];
               $leave_stype=$row_fee['leave_type'];
               $l_comments=$row_fee['comments'];
               $l_status=$row_fee['status'];
               $l_created_dt=$row_fee['created_dt'];
               $l_updated_dt=$row_fee['updated_dt'];
               $l_updated_by=$row_fee['updated_by'];
               $l_comments=stripslashes($l_comments);
             
               $staff_id=$final_staff_list[$st_id]['id'];
			   $staff_name=$final_staff_list[$st_id]['name'];
			   $staff_dept=$final_staff_list[$st_id]['dept'];
               $l_updated_status='';
               if($l_status>0) 
               $l_updated_status='<small><br>by '.($l_status==3?$staff_id:$l_updated_by).'<br>on '.date('d-m-Y h:i a',strtotime($l_updated_dt)).'</small>'; 
               
				 
			   if($staff_id){ 
               if($from_date!='0000-00-00' && $from_date)
               $from_date=date('d-m-Y, l',strtotime($from_date));
               else
               $from_date='';
               if($to_date!='0000-00-00' && $to_date)
               $to_date=date('d-m-Y, l',strtotime($to_date));
               else
               $to_date='';
               if($from_date==$to_date)
               $to_date='';
               else
               $to_date=' - '.$to_date;

               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_leave_request_more WHERE del=1 AND request_id='$r_id' ");
               $number_of_days=0;
               $leave_date_string='';
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $req_date=$row_leave['req_date'];
                 $r_session=$row_leave['r_session'];
                 $r_cl_days=$row_leave['cl_days'];
                 $r_el_days=$row_leave['el_days'];
                 $r_od_days=$row_leave['od_days'];
                 $r_lop_days=$row_leave['lop_days'];
                 $r_att=$row_leave['r_att'];
                 $m_att=$row_leave['m_att'];
                 $leave_type='';
                 if($r_cl_days>0) $leave_type='CL';
                 else if($r_el_days>0) $leave_type='EL';
                 else if($r_od_days>0) $leave_type='OD';
                 else if($r_lop_days>0) $leave_type='LOP';
                 $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days;

                 $leave_date_string.=date('d M, D',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".(($r_att==$m_att || $l_status!=1)? $r_att.', ' : '<del>'.$r_att.'</del> '.$m_att.', ');
             
             
                }

               if($field_smr_ack_tmp!='')
            $field_smr_ack_tmp.='<tr >';
            
            $counter++;
			$field_smr_ack_tmp.=' 
                <td>'.(++$counter1).'</td>
                <td height="35" nowrap>'.$staff_id.'</td> 
                <td nowrap>'.$staff_name.'<br>'.$staff_dept.'</td>
                <td nowrap>LR'.$request_id.'</td> 
                <td>'.$from_date.$to_date.' | '.$number_of_days.($number_of_days>1?' days':' day').' | '.$leave_stype.'<br>
                <small>'.substr($leave_date_string,0,-2).'<br>Generated on '.date('d-m-Y h:i a',strtotime($l_created_dt)).'</small></td> 
                <td nowrap>'.$status_string[$l_status].$l_updated_status.'</td>
                </tr>';
				}
               }
			   if($field_smr_ack_tmp)
			    $field_smr_ack.=  "<tr>
                  <td  bgcolor='#F4F4F4' valign='top' rowspan='$counter' ><strong>Pre Leave</strong></td>  
                  ".$field_smr_ack_tmp; 
				  
             }
		   
		   ////////////////////////Permission REquest/////////////////////////
             $sql_fee="SELECT * FROM 	att_permission_request  where del=1  AND (DATE(created_dt)='$cdate' OR DATE(updated_dt)='$cdate') AND status='$status_id'  ORDER BY created_dt ASC ";
             $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
             if(mysqli_num_rows($result_fee)>0)
             {
				$field_smr_ack_tmp='';
				$counter=0;
             while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
             {
             $r_id=$row_fee['id'];
             $request_id=$row_fee['request_id'];
             $st_id=$row_fee['staff_id'];
             $staff_img=$row_fee['staff_img'];
             $l_from_date=$row_fee['from_date'];
             $l_to_date=$row_fee['to_date'];
             $l_p_type=$row_fee['p_type'];
             $l_comments=$row_fee['comments'];
             $l_status=$row_fee['status'];
             $l_created_dt=$row_fee['created_dt']; 
             $l_updated_dt=$row_fee['updated_dt'];
             $l_updated_by=$row_fee['updated_by'];  
             $l_comments=stripslashes($l_comments);
             $l_p_type=ucwords(stripslashes($l_p_type));

             $staff_id=$final_staff_list[$st_id]['id'];
			 $staff_name=$final_staff_list[$st_id]['name'];
			 $staff_dept=$final_staff_list[$st_id]['dept'];
             $l_updated_status='';
             if($l_status>0) 
             $l_updated_status='<small><br>by '.($l_status==3?$staff_id:$l_updated_by).'<br>on '.date('d-m-Y h:i a',strtotime($l_updated_dt)).'</small>'; 
				 
			 if($staff_id){ 
 
             $from_date='';
             $current_date=date('Y-m-d');
             if($l_from_date!='0000-00-00 00:00:00' && $l_from_date)
             {
               $current_date=date('Y-m-d',strtotime($l_from_date));
               $from_date=date('d-m-Y, l',strtotime($l_from_date));
             }
 

             $leave_date_string='F: '.date('h:i a',strtotime($l_from_date)).', T: '.date('h:i a',strtotime($l_to_date));
            if($field_smr_ack_tmp!='')
            $field_smr_ack_tmp.='<tr >';
            
            $counter++;
			$field_smr_ack_tmp.=' 
                <td>'.(++$counter1).'</td>
                <td height="35" nowrap>'.$staff_id.'</td> 
                <td nowrap>'.$staff_name.'<br>'.$staff_dept.'</td>
                <td nowrap>PR'.$request_id.'</td> 
                <td>'.$from_date.' | '.$l_p_type.'<br>
                  <small>'.$leave_date_string.'<br>Generated on '.date('d-m-Y h:i a',strtotime($l_created_dt)).'</small></td> 
                <td nowrap>'.$status_string[$l_status].$l_updated_status.'</td>
                </tr>';
				 
			   }
             }
			 
			 if($field_smr_ack_tmp)
			    $field_smr_ack.=  "<tr>
                  <td  bgcolor='#D4D4D4' valign='top' rowspan='$counter' ><strong>Permission</strong></td> 
                   ".$field_smr_ack_tmp; 
           }
		   
		    ///////////////////////////Defaulters///////////////////////////////


           $sql_fee="SELECT * FROM 	att_defaulter  where del=1   AND (DATE(created_dt)='$cdate' OR DATE(updated_dt)='$cdate') AND status='$status_id' ORDER BY created_dt ASC ";
           $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
           if(mysqli_num_rows($result_fee)>0)
           {
			$field_smr_ack_tmp='';
			$counter=0;
           while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
           {
           $r_id=$row_fee['id'];
           $request_id=$row_fee['request_id'];
           $st_id=$row_fee['staff_id'];
           $staff_img=$row_fee['staff_img'];
           $from_date=$row_fee['from_date'];
           $to_date=$row_fee['to_date'];
           $fsession=$row_fee['f_session'];
           $tsession=$row_fee['t_session'];
           $leave_for=$row_fee['leave_for'];
           $leave_opt=$row_fee['leave_type'];
           $leave_auth=$row_fee['leave_auth'];
           $leave_stype=$row_fee['leave_stype'];
           $l_comments=$row_fee['comments'];
           $l_status=$row_fee['status'];
           $l_created_dt=$row_fee['created_dt'];
           $l_updated_dt=$row_fee['updated_dt'];
           $l_updated_by=$row_fee['updated_by'];  
		   
			$staff_id=$final_staff_list[$st_id]['id'];
			$staff_name=$final_staff_list[$st_id]['name'];
			$staff_dept=$final_staff_list[$st_id]['dept'];
             $l_updated_status='';
             if($l_status>0) 
             $l_updated_status='<small><br>by '.($l_status==3?$staff_id:$l_updated_by).'<br>on '.date('d-m-Y h:i a',strtotime($l_updated_dt)).'</small>';

			if($staff_id){
				   
           $l_created_dt=date('d-m-y h:i a',strtotime($l_created_dt));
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

      
 
           if($from_date!='0000-00-00' && $from_date)
           $from_date=date('d-m-Y, l',strtotime($from_date));
           else
           $from_date='';
           if($to_date!='0000-00-00' && $to_date)
           $to_date=date('d-m-Y, l',strtotime($to_date));
           else
           $to_date='';
           if($from_date==$to_date)
           $to_date='';
           else
           $to_date=' - '.$to_date;


           $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter_more WHERE del=1 AND request_id='$r_id' ORDER BY req_date ASC");
           $number_of_days=0; 
           $leave_date_string='';
           $refc=0;
           while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
           {
             $req_date=$row_leave['req_date'];
             $r_session=$row_leave['r_session'];
             $r_cl_days=$row_leave['cl_days'];
             $r_el_days=$row_leave['el_days'];
             $r_od_days=$row_leave['od_days'];
             $r_lop_days=$row_leave['lop_days'];
             $r_a_matt=$row_leave['a_matt'];
             $r_a_eatt=$row_leave['a_eatt'];
             $r_m_att=$row_leave['m_att'];
             $r_e_att=$row_leave['e_att'];
             $r_a_info=$row_leave['a_info'];
             $ref_id=$row_leave['id'];
             
             
             if($leave_opt=='a' && ($r_cl_days+$r_el_days+$r_od_days+$r_lop_days)>0)
             {
             $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days;
             }
             else {
                 
               $leave_type=$leave_opt;
               if($r_session=='fullday')
               {
                if($r_m_att=='p')
                $number_of_days+=0.5;
                else
                $number_of_days+=1;
                
                if($r_e_att=='p')
                $number_of_days+=0.5;
                else
                $number_of_days+=1;
               }
               else
               {
                   if($r_e_att=='p' || $r_m_att=='p')
                    $number_of_days+=0.5;
                    else
                    $number_of_days+=1;
               }
             }
                $leave_date_tmp=($r_a_matt).(($r_a_matt!=$r_a_eatt && ($r_a_eatt))? (($r_a_matt)?" & ":"").($r_a_eatt):"");
                $leave_date_tmp1=($r_m_att).(($r_m_att!=$r_e_att && ($r_e_att))? (($r_m_att)?" & ":"").($r_e_att):"");
                $fdtmp='';
                if($leave_date_tmp==$leave_date_tmp1 || $l_status!=1)
                $fdtmp=$leave_date_tmp1;
                else
                $fdtmp='<del>'.$leave_date_tmp.'</del> '.$leave_date_tmp1;
                $leave_date_string.=date('d M, D',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".$fdtmp.", ";
           }
           if($field_smr_ack_tmp!='')
            $field_smr_ack_tmp.='<tr >';
            $counter++;
			$field_smr_ack_tmp.=' 
                <td>'.(++$counter1).'</td>
                <td height="35" nowrap>'.$staff_id.'</td> 
                <td nowrap>'.$staff_name.'<br>'.$staff_dept.'</td>
                <td nowrap>DR'.$request_id.'</td> 
                <td>'.$from_date.$fsn.$to_date.$asn.' | '.$number_of_days.($number_of_days>1?' '.$day_ses_str.'s':' '.$day_ses_str).($leave_stype?' | '.$leave_stype:'') .' | '.$leave_auth.'<br>
				<small>'.substr($leave_date_string,0,-2).'<br>Generated on '.$l_created_dt.'</small></td> 
                <td nowrap>'.$status_string[$l_status].$l_updated_status.'</td>
                </tr>';
				
			}
           }
           if($field_smr_ack_tmp)
                $field_smr_ack.=  "<tr>
                  <td  bgcolor='#B4B4B4' valign='top' rowspan='$counter' ><strong>Post Leave</strong></td>
                 ".$field_smr_ack_tmp; 
				  
         }
         
         if($field_smr_ack)
         $field_name_list_label.='
					<p style="clear:both;"></p> <br>
					<p><strong>'.$status_name.':</strong> Pre & Post Leave / Permission   on '.date('d-m-Y',strtotime($cdate)).'</p>
                   <table cellpadding="4" cellspacing="0" border="0"  class="table table-bordered" >
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="50">Request</th>
                   <th width="50" height="25">#</th>
                   <th width="90">S.ID</th>
                   <th width="200">Name & Department</th>
                   <th width="90">R.ID</th>
                   <th width="300">Date & Request</th> 
                   <th width="100">Status</th> 
                   </tr></thead><tbody>'.$field_smr_ack.'</tbody></table>';
	         } */
	}
  }
  
echo $field_name_list_label; 


     ?>
    </div>
    </div>



 <?PHP
 }






 ?>


  <?PHP   echo $report ?>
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
   <?PHP 
    echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'] ?>
     <script>

  $(function () {
      $('#current_date').datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, endDate:"<?PHP echo date('d-m-Y'); ?>"   });
  });

     </script>
  </body>
</html>
