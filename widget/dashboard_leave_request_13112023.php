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
  <div class="col-sm-4 dashboard-container"><section class="panel" style="height: 300px;">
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
            //Pre Leave
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_leave_request where  del =1 ".$srch_str["M"]."") ;
            $total_pre_leave=mysqli_num_rows($query2);
            //Permission
            $query3=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_permission_request where  del =1 ".$srch_str["M"]."") ;
            $total_permission=mysqli_num_rows($query3);
            //Post leave
            $query4=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM att_defaulter where  del =1 ".$srch_str["M"]."") ;
            $total_post_leave=mysqli_num_rows($query4);
            $total_check_out=$total_post_leave+$total_pre_leave+$total_permission;


            echo '<tr class="td_bottom_border">
           <td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>
           <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_check_out.'</strong></p></td>
            <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_pre_leave.'</strong></p></td>
             <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_post_leave.'</strong></p></td>
          
           </tr>';
           //    <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_permission.'</strong></p></td>
        }
    
    ?>
    
     
      </tbody> </table></div>
       
       </section></div>

        <!-- Leave Approvals -->    
  <div class="col-sm-6 dashboard-container"><section class="panel" style="height: 300px;">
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
