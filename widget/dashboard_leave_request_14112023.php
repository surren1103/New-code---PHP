<?PHP  
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['empusername_login'];
require('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$academic_date=$_POST['attendance_date'];
if($academic_date=='')
$academic_date=date('d-m-Y');
else
$academic_date=date('d-m-Y',strtotime($academic_date));
$current_date=date('Y-m-d',strtotime($academic_date));


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
     <style>

     .table td, .table th{ padding:3px 10px 0px 5px !important; border-color:rgba(120, 47, 47, 0.1) !important;height: 30px!important;}
    .table td p{ margin: 1px 0px  !important; }
   .att_in_header{ background: #DA0000; color:#FFF; text-align:center;}
   .att_in_body{ background: #F80000; color:#FFF; text-align:right; }
   .att_out_header{ background: #FCB322; color:#000; text-align:center;}
   .att_out_body{ background: #F8D347; color:#000; text-align:right; }
   .att_work_header{ text-align:right; }/* background: #EF410A;*/
   .att_work_body{  text-align:right; }/*background: #EF5829;*/
   .att_in_header.ar, .att_out_header.ar{ text-align:right;}
   .att_in_body.trans{background:rgba(255, 24, 24, 0.9);}
   .att_out_body.trans{background: rgba(248,211,71,0.7); }
   .pie-foot.lib{width:100%; white-space:nowrap; overflow:hidden; text-overflow: ellipsis; }
    .cinfo{cursor:pointer;}
    .dashboard-panel { height:316px; }
    
    
     </style>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP    require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP    require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
		   <?PHP     echo $breadcrumb_details ?>
		   <div class="col-sm-12 student_container ">
           <div class="row ">
          <div class="col-sm-12">
       <div class="form">       
       <?PHP 
$last_sreport='';
$url_1=explode('?',$url_ref);
$url_2=explode('/',$url_1[0]);
$url_3=$url_2[sizeof($url_2)-1];
$sql_last_search="SELECT log_timestamp, log_username FROM log_tb WHERE del=1 AND log_page='".$url_3."' AND log_operation='View'  ORDER BY log_timestamp DESC LIMIT 1,1";

$result_last_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_search);
if(mysqli_num_rows($result_last_search)>0)
{
 $row_last_search=mysqli_fetch_array($result_last_search);
 $last_search_date=date("d-m-Y H:i",strtotime($row_last_search[0]));
 $last_search_by=$row_last_search[1];
 $last_sreport.= ' Last View by <span style="color:#e44">'.ucfirst(strtolower($last_search_by)).'</span> on <span style="color:#e44">'.$last_search_date.'</span>';
} 
?>
 <div class="form-group " style=" text-align:right;padding-right:20px;">
    <?PHP  echo $last_sreport ?>
     </div> 
       </div></div>
       </div></div>
</form>
		      <div class="row">
<?PHP   echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">

 
<div class="col-sm-12">


       
     <!-- Leave Acknowledge -->    
  <div class="col-sm-4 dashboard-container"><section class="panel" style="height: auto;">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3>  Leave Requests </h3>
        </div>
  <div class="dashboard-panel">
      <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody>
      <tr >
    <th  width="55%">Days </th>
    <th class="att_work_header" width="15%">#</th>
     <th class="att_work_header" width="15%" nowrap>Pre-Leave</th>
      <th class="att_work_header" width="15%" nowrap>Post-Leave</th>
       <!--<th class="att_work_header" width="15%">Permission</th>-->
    </tr>
    <?PHP  
    
    //for payroll year
    $payroll_year_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_start FROM `basic_setup_payroll_tb` WHERE payroll_type='Professor' AND del=1"));
    $payroll_year_date=date("Y")."-".$payroll_year_res[0];
    // echo $payroll_year;
    
    $this_week_from=$this_week_to='';
    $last_week_from=$last_week_to='';
    $this_month_from=$this_month_to='';
    $last_month_from=$last_month_to='';
    $yesterday=date('Y-m-d',strtotime($current_date." -1 day "));
    
    $yesterday=$payroll_year_date<=$yesterday?$yesterday:"0000-00-00";
    
    $this_month_from=date('Y-m',strtotime($current_date)).'-01';
    $this_month_to=$current_date;
    
    $last_month_from=date('Y-m',strtotime($this_month_from.' -1 month')).'-01';
    $last_month_to=date('Y-m-t',strtotime($last_month_from));
    
    $last_3month_from=date('Y-m-d', strtotime('-3 months'));
    $last_6month_from=date('Y-m-d', strtotime('-6 months'));
    
    
    $last_3month_from=$payroll_year_date<=$last_3month_from?$last_3month_from:$payroll_year_date;
    
     $last_6month_from=$payroll_year_date<=$last_6month_from?$last_6month_from:$payroll_year_date;
   
    
    if(date('w',strtotime($current_date))=='1')
    {
        $this_week_from=$this_week_to=$current_date;
    }
    else
    {
        $this_week_from=date('Y-m-d',strtotime($current_date." Last Monday "));
        $this_week_to=$current_date;
    }
    
    $this_week_from=$payroll_year_date<=$this_week_from?$this_week_from:$payroll_year_date;
    
    
    $last_week_from=date('Y-m-d',strtotime($this_week_from." -7 day "));
    $last_week_to=date('Y-m-d',strtotime($this_week_from." -1 day "));
    
    $last_week_from=$payroll_year_date<=$last_week_from?$last_week_from:$payroll_year_date;
    
    $day_list=array(
        "Today" => array( "M" => " AND  DATE(B.created_dt) = '".$current_date."' "), 
        "Yesterday" => array( "M" => " AND DATE(B.created_dt) = '".$yesterday."' "), 
        "This Week" => array( "M" => " AND DATE(B.created_dt) >= '".$this_week_from."' AND DATE(B.created_dt) <= '".$this_week_to."' " ),
                              
        "Last Week" => array( "M" => " AND DATE(B.created_dt) >= '".$last_week_from."' AND DATE(B.created_dt) <= '".$last_week_to."' "), 
                              
        "This Month" => array( "M" => " AND DATE(B.created_dt) >= '".$this_month_from."' AND DATE(B.created_dt) <= '".$this_month_to."' " ), 
                              
        "Last Month" => array( "M" => " AND DATE(B.created_dt) >= '".$last_month_from."' AND DATE(B.created_dt) <= '".$last_month_to."' "),
        "Last 3 Month" => array( "M" => " AND DATE(B.created_dt) >= '".$last_3month_from."' "),
        "Last 6 Month" => array( "M" => " AND DATE(B.created_dt) >= '".$last_6month_from."' "),
        "This Payroll Year" => array( "M" => " AND DATE(B.created_dt) >= '".$payroll_year_date."' AND DATE(B.created_dt) <= '".$current_date."' ")
        );
        
        // echo $day_list["Last Week"]["M"];
        
        //for el,cl,od,lop,off 
        
        $leave_types_arr=array("CL", "EL", "OD", "OFF", "LOP");
        
        // print_r($leave_types_arr);
        
        $pre_leave_request_data=array();
        
        $pre_leave_request_str='';
        $post_leave_request_str='';
        
        foreach($day_list as $c_day => $srch_str)
        { 
            //Pre Leave
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request AS B where  B.del =1 ".$srch_str["M"]."") ;
            $total_pre_leave=mysqli_num_rows($query2);
            //Permission
            $query3=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_permission_request AS B where  B.del =1 ".$srch_str["M"]."") ;
            $total_permission=mysqli_num_rows($query3);
            //Post leave
            $query4=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_defaulter AS B where  B.del =1 ".$srch_str["M"]."") ;
            $total_post_leave=mysqli_num_rows($query4);
            $total_check_out=$total_post_leave+$total_pre_leave+$total_permission;
            
            //leave type wise pre leave request data
            
            
            
            $pre_leave_request_str.='<tr><td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>';
            $req_data='';
            $req_total=0;
            foreach($leave_types_arr as $ltype)
            {
                $ltype_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"]," SELECT A.id FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON B.id=A.request_id WHERE A.del=1 AND B.del=1 AND (A.r_att='$ltype') ".$srch_str["M"]." GROUP BY A.request_id "));
                
              
                 
                $req_total+=$ltype_count;
            //   $pre_leave_request_data['req'][$c_day][$ltype]+=$ltype_count;
            $req_data.='<td class="att_work_body" align="right" style="background-color:#fae07d"><p class="class_name cinfo" ><strong>'.$ltype_count.'</strong></td>';
            }
            $pre_leave_request_str.='<td class="att_work_body" align="right" style="background-color:#fae07d"><strong>'.$req_total.'</strong></td>'.$req_data.'';
            
            
            
            
            //pre leave Approved
            $appr_data='';
            $appr_total=0;
            foreach($leave_types_arr as $ltype)
            {
                $ltype_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"]," SELECT A.request_id FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON B.id=A.request_id INNER JOIN staff_profile_tb AS C ON B.staff_id=C.id WHERE A.del=1 AND B.del=1 AND A.m_att='$ltype' AND B.status=1 AND C.del=1 ".$srch_str["M"]." GROUP BY A.request_id "));
               
                // echo $ltype_count."-";
                $appr_total+=$ltype_count;
            //   $pre_leave_request_data['req'][$c_day][$ltype]+=$ltype_count;
            $appr_data.='<td class="att_work_body" align="right" style="background-color:#bff7b7"><p class="class_name cinfo" ><strong>'.$ltype_count.'</strong></td>';
            }
            $pre_leave_request_str.='<td class="att_work_body" align="right" style="background-color:#bff7b7"><strong>'.$appr_total.'</strong></td>'.$appr_data.'';
            
            //pre leave Rejected
            $rej_data='';
            $rej_total=0;
            foreach($leave_types_arr as $ltype)
            {
                $ltype_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"]," SELECT A.id FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON B.id=A.request_id WHERE A.del=1 AND B.del=1 AND A.m_att='$ltype' AND B.status=2 ".$srch_str["M"]." GROUP BY A.request_id "));
                $rej_total+=$ltype_count;
            //   $pre_leave_request_data['req'][$c_day][$ltype]+=$ltype_count;
            $rej_data.='<td class="att_work_body" align="right" style="background-color:#ee7c7c"><p class="class_name cinfo" ><strong>'.$ltype_count.'</strong></td>';
            }
            $pre_leave_request_str.='<td class="att_work_body" align="right" style="background-color:#ee7c7c"><strong>'.$rej_total.'</strong></td>'.$rej_data.'';
            
            
            //pre leave Pending
            $pend_data='';
            $pend_total=0;
            foreach($leave_types_arr as $ltype)
            {
                $ltype_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"]," SELECT A.id FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON B.id=A.request_id WHERE A.del=1 AND B.del=1 AND A.m_att='$ltype' AND B.status=0 ".$srch_str["M"]." GROUP BY A.request_id "));
                $pend_total+=$ltype_count;
            //   $pre_leave_request_data['req'][$c_day][$ltype]+=$ltype_count;
            $pend_data.='<td class="att_work_body" align="right" style="background-color:#ead8db"><p class="class_name cinfo" ><strong>'.$ltype_count.'</strong></td>';
            }
            $pre_leave_request_str.='<td class="att_work_body" align="right" style="background-color:#ead8db"><strong>'.$pend_total.'</strong></td>'.$pend_data.'';
            
             //pre leave Pending
            $cancel_data='';
            $cancel_total=0;
            foreach($leave_types_arr as $ltype)
            {
                $ltype_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"]," SELECT A.id FROM att_leave_request_more AS A INNER JOIN att_leave_request AS B ON B.id=A.request_id WHERE A.del=1 AND B.del=1 AND (A.m_att='$ltype' OR A.r_att='$ltype') AND B.status=3 ".$srch_str["M"]." GROUP BY A.request_id "));
                $cancel_total+=$ltype_count;
            //   $pre_leave_request_data['req'][$c_day][$ltype]+=$ltype_count;
            $cancel_data.='<td class="att_work_body" align="right" style="background-color:#ead8db"><p class="class_name cinfo" ><strong>'.$ltype_count.'</strong></td>';
            }
            $pre_leave_request_str.='<td class="att_work_body" align="right" style="background-color:#ead8db"><strong>'.$cancel_total.'</strong></td>'.$cancel_data.'';
            
            //for cl checking
            
            

            echo '<tr class="td_bottom_border">
           <td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>
           <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_check_out.'</strong></p></td>
            <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_pre_leave.'</strong></p></td>
             <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_post_leave.'</strong></p></td>
          
           </tr>';
           //    <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_permission.'</strong></p></td>
        }
    // print_r($pre_leave_request_data);
    ?>
    
     
      </tbody> </table></div>
       
       </section></div>

        <!-- Leave Approvals -->    
  <div class="col-sm-6 dashboard-container"><section class="panel" style="height: auto;">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3>  Leave Approvals </h3>
        </div>
        
       

  <div class="dashboard-panel">
      <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody>
      <tr >
    <th  width="55%" rowspan="2">Days </th>
    <th class="att_work_header" width="15%" rowspan="2">#</th>
     <th class="att_work_header" width="15%"  colspan="4" >Pre-Leave</th>
      <th class="att_work_header" width="15%" colspan="4">Post-Leave</th>
       <!--<th class="att_work_header" width="15%"colspan="4">Permission</th>-->
    </tr>
    	<tr >
    	   	<td title="Total">T</td>
			<td title="Pending">P</td>
			<td title="Approved">A</td>
			<td title="Rejected">R</td>
			<td title="Total">T</td>
			<td title="Pending">P</td>
			<td title="Approved">A</td>
			<td title="Rejected">R</td>
			<!--<td title="Total">T</td>-->
			<!--<td title="Pending">P</td>-->
			<!--<td title="Approved">A</td>-->
			<!--<td title="Rejected">R</td>-->
		</tr>
    <?PHP  
    $this_week_from=$this_week_to='';
    $last_week_from=$last_week_to='';
    $this_month_from=$this_month_to='';
    $last_month_from=$last_month_to='';
    $yesterday=date('Y-m-d',strtotime($current_date." -1 day "));
    
    $this_month_from=date('Y-m',strtotime($current_date)).'-01';
    $this_month_to=$current_date;
    
    $last_month_from=date('Y-m',strtotime($this_month_from.' -1 month')).'-01';
    $last_month_to=date('Y-m-t',strtotime($last_month_from));
    
    
    
    if(date('w',strtotime($current_date))=='1')
    {
        $this_week_from=$this_week_to=$current_date;
    }
    else
    {
        $this_week_from=date('Y-m-d',strtotime($current_date." Last Monday "));
        $this_week_to=$current_date;
    }
    $last_week_from=date('Y-m-d',strtotime($this_week_from." -7 day "));
    $last_week_to=date('Y-m-d',strtotime($this_week_from." -1 day "));
    // echo $last_week_from;
    $day_list=array(
        "Today" => array( "M" => " AND  DATE(created_dt) = '".$current_date."' "), 
        "Yesterday" => array( "M" => " AND DATE(created_dt) = '".$yesterday."' "), 
        "This Week" => array( "M" => " AND DATE(created_dt) >= '".$this_week_from."' AND DATE(created_dt) <= '".$this_week_to."' " ),
                              
        "Last Week" => array( "M" => " AND DATE(created_dt) >= '".$last_week_from."' AND DATE(created_dt) <= '".$last_week_to."' "), 
                              
        "This Month" => array( "M" => " AND DATE(created_dt) >= '".$this_month_from."' AND DATE(created_dt) <= '".$this_month_to."' " ), 
                              
        "Last Month" => array( "M" => " AND DATE(created_dt) >= '".$last_month_from."' AND DATE(created_dt) <= '".$last_month_to."' ")
        );
        
        foreach($day_list as $c_day => $srch_str)
        { 
            /*Pre leave*/
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request where  del =1 ".$srch_str["M"]."") ;
            $total_pre_leave=mysqli_num_rows($query2);
            //Pending
            $query2_0=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request where  del =1 AND status=0 ".$srch_str["M"]." ") ;
            $total_pre_leave_0=mysqli_num_rows($query2_0);
            //Approved
            $query2_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request where  del =1 AND status=1 ".$srch_str["M"]." ") ;
            $total_pre_leave_1=mysqli_num_rows($query2_1);
            //Rejected
            $query2_2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request where  del =1 AND status=2 ".$srch_str["M"]." ") ;
            $total_pre_leave_2=mysqli_num_rows($query2_2);
            /*Permission*/
            $query3=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_permission_request where  del =1 ".$srch_str["M"]."") ;
            $total_permission=mysqli_num_rows($query3);
            //Pending
            $query3_0=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_permission_request where  del =1 AND status=0  ".$srch_str["M"]."") ;
            $total_permission_0=mysqli_num_rows($query3_0);
            //Approved
            $query3_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_permission_request where  del =1 AND status=1  ".$srch_str["M"]."") ;
            $total_permission_1=mysqli_num_rows($query3_1);
            //Rejected
            $query3_2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_permission_request where  del =1 AND status=2  ".$srch_str["M"]."") ;
            $total_permission_2=mysqli_num_rows($query3_2);
              /*Post-leave*/
            $query4=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_defaulter where  del =1 ".$srch_str["M"]."") ;
            $total_post_leave=mysqli_num_rows($query4);
           //Pending
            $query4_0=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_defaulter where  del =1  AND status=0 ".$srch_str["M"]."") ;
             $total_post_leave_0=mysqli_num_rows($query4_0);
            //Approved
            $query4_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_defaulter where  del =1  AND status=1 ".$srch_str["M"]."") ;
             $total_post_leave_1=mysqli_num_rows($query4_1);
            //Rejected
            $query4_2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_defaulter where  del =1  AND status=2 ".$srch_str["M"]."") ;
             $total_post_leave_2=mysqli_num_rows($query4_2);
            
            $total_check_out=$total_post_leave+$total_pre_leave+$total_permission;


            echo '<tr class="td_bottom_border">
           <td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>
           <td class="att_work_body" align="right" ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_check_out.'</strong></p></td>
           <td class="att_work_body" align="right" ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_pre_leave.'</strong></p></td>
            <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_pre_leave_0.'</strong></p></td>
            <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_pre_leave_1.'</strong></p></td>
            <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_pre_leave_2.'</strong></p></td>
             <td class="att_work_body" align="right" ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_post_leave.'</strong></p></td>
             <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_post_leave_0.'</strong></p></td>
              <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_post_leave_1.'</strong></p></td>
               <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_post_leave_2.'</strong></p></td>
           </tr>';
           /* <td class="att_work_body" align="right" ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_permission.'</strong></p></td>
              <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_permission_0.'</strong></p></td>
              <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_permission_1.'</strong></p></td>
              <td class="att_work_body" align="right"  ><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_permission_2.'</strong></p></td> */
        }
    
    ?>
    
     
      </tbody> </table></div>
       
       </section></div>
       
     </div>
 </aside></div>
     
     <div class="row container">
       <!--pre leave request data starting-->
       
       <div class="col-sm-12 dashboard-container">
           <section class="panel" style="height: auto;">
                <div class="revenue-head">
                    <span>
                        <i class="icon-notebook"></i>
                    </span>
                    <h3>Pre Leave Request </h3>
                </div>
        
       

                <div class="dashboard-panel" style="height: auto;">
                  <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0">
                      <tr>
                        <th  width="10%" rowspan="2">Days </th>
                        <th class="att_work_header" width="18%" colspan="6"  style="background-color:#fae07d;text-align:center">Requested</th>
                         <th class="att_work_header" width="18%"  colspan="6"  style="background-color:#bff7b7;text-align:center" >Approved</th>
                          <th class="att_work_header" width="18%" colspan="6" style="background-color:#ee7c7c;text-align:center" >Rejected</th>
                          <th class="att_work_header" width="18%" colspan="6" style="background-color:#c98686;text-align:center">Pending</th>
                          <th class="att_work_header" width="18%" colspan="6" style="background-color:#ee7c7c;text-align:center">Cancelled</th>
                      </tr>
                      
                      <tr>
                          
                          
                          <td style="background-color:#fae07d">Total</td>
                          <td style="background-color:#fae07d">CL</td>
                          <td style="background-color:#fae07d">EL</td>
                          <td style="background-color:#fae07d">OD</td>
                          <td style="background-color:#fae07d">OFF</td>
                          <td style="background-color:#fae07d">LOP</td>
                          
                          <td style="background-color:#bff7b7">Total</td>
                          <td style="background-color:#bff7b7">CL</td>
                          <td style="background-color:#bff7b7">EL</td>
                          <td style="background-color:#bff7b7">OD</td>
                          <td style="background-color:#bff7b7">OFF</td>
                          <td style="background-color:#bff7b7">LOP</td>
                          
                          
                          
                          <td style="background-color:#ee7c7c">Total</td>
                          <td style="background-color:#ee7c7c">CL</td>
                          <td style="background-color:#ee7c7c">EL</td>
                          <td style="background-color:#ee7c7c">OD</td>
                          <td style="background-color:#ee7c7c">OFF</td>
                          <td style="background-color:#ee7c7c">LOP</td>
                          
                          <td style="background-color:#c98686;">Total</td>
                          <td style="background-color:#c98686;">CL</td>
                          <td style="background-color:#c98686;">EL</td>
                          <td style="background-color:#c98686;">OD</td>
                          <td style="background-color:#c98686;">OFF</td>
                          <td style="background-color:#c98686;">LOP</td>
                          
                          <td style="background-color:#ee7c7c">Total</td>
                          <td style="background-color:#ee7c7c">CL</td>
                          <td style="background-color:#ee7c7c">EL</td>
                          <td style="background-color:#ee7c7c">OD</td>
                          <td style="background-color:#ee7c7c">OFF</td>
                          <td style="background-color:#ee7c7c">LOP</td>
                      </tr>
                      <?PHP echo $pre_leave_request_str;?></tr>
                      
                  </table>
                </div>
            </section>
       </div>
       
       
       
       <!--pre leave request data ending-->
       
       
       <!--post leave request data starting-->
       
       <div class="col-sm-10 dashboard-container">
           <section class="panel" style="height: auto;">
                <div class="revenue-head">
                    <span>
                        <i class="icon-notebook"></i>
                    </span>
                    <h3>Post Leave Request </h3>
                </div>
        
       

                <div class="dashboard-panel">
                  <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0">
                      <tr>
                        <th  width="10%" rowspan="2">Days </th>
                        <th class="att_work_header" width="22%" colspan="6">Requested</th>
                         <th class="att_work_header" width="22%"  colspan="6" >Approved</th>
                          <th class="att_work_header" width="22%" colspan="6">Rejected</th>
                          <th class="att_work_header" width="22%" colspan="6">Pending</th>
                      </tr>
                      
                      <tr>
                          <td>Total</td>
                          <td>CL</td>
                          <td>EL</td>
                          <td>OD</td>
                          <td>OFF</td>
                          <td>LOP</td>
                          <td>Total</td>
                          <td>CL</td>
                          <td>EL</td>
                          <td>OD</td>
                          <td>OFF</td>
                          <td>LOP</td>
                          <td>Total</td>
                          <td>CL</td>
                          <td>EL</td>
                          <td>OD</td>
                          <td>OFF</td>
                          <td>LOP</td>
                          <td>Total</td>
                          <td>CL</td>
                          <td>EL</td>
                          <td>OD</td>
                          <td>OFF</td>
                          <td>LOP</td>
                      </tr>
                      <?PHP echo $post_leave_request_str;?></tr>
                      
                  </table>
                </div>
            </section>
       </div>
       
       
       
       <!--post leave request data ending-->
   
   </div>


          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?>
<script>
$(document).ready(function() {
 $( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, endDate:"<?PHP   echo date('d-m-Y'); ?>"   });
});



function callstaffattendance(cat,cdate,ctype)
{
     var url="dashboard_sms_report.php?cat="+encodeURIComponent(cat)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=1";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}


function callstudentattendance(course,cyear,cdate,ctype)
{
     var url="dashboard_sms_report.php?course="+encodeURIComponent(course)
     +"&cyear="+encodeURIComponent(cyear)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=2";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function callstafftrans(cat,cdate,ctype)
{
     var url="dashboard_sms_report.php?cat="+encodeURIComponent(cat)+
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=3";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function callstudenttrans(course,cyear,cdate,ctype)
{
     var url="dashboard_sms_report.php?course="+encodeURIComponent(course)
     +"&cyear="+encodeURIComponent(cyear)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=4";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function calltrans(cat,cdate,ctype)
{
     var url="dashboard_leave_report.php?&cat="+encodeURIComponent(cat)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=5";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
function callbooks(ctype, cdate)
{
     var url="dashboard_sms_report.php?&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=6";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
function calltotalattendance(cdate, ctype)
{
     var url="dashboard_sms_report.php?&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=7";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
</script>
  </body>
</html>
