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


       
     <!-- Material Request -->    
  <div class="col-sm-4 dashboard-container" style="display:none;"><section class="panel" style="height: 350px;">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3>  Requested </h3>
        </div>
  <div class="dashboard-panel">
      <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody>
      <tr class="td_head_color">
    <th  width="55%">Days </th>
    <th class="att_work_header" width="15%">#</th>
    </tr>
    <?PHP  
    
    $ug_pg_ac_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT ug_academic_year,ug_academic_year FROM basic_setup_tb WHERE del=1"));
    $ug_ac_year=$ug_pg_ac_res[0];
    $pg_ac_year=$ug_pg_ac_res[1];
    
    $ug_fromto_date_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT from_date,to_date FROM basic_setup_academic WHERE academic_year='$ug_ac_year' and del=1 and academic_batch='regular' "));
    $ug_from_date=$ug_fromto_date_res[0];
     $ug_to_date=$ug_fromto_date_res[1];
     
     
     
     $pg_fromto_date_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT from_date,to_date FROM basic_setup_academic WHERE academic_year='$pg_ac_year' and del=1 and academic_batch='regular' "));
    $pg_from_date=$pg_fromto_date_res[0];
     $pg_to_date=$pg_fromto_date_res[1];
     
    //  echo $ug_from_date." to ".$ug_to_date."-".$pg_from_date." to ".$pg_to_date;
    
    
    //category wise certificates count displaying
    $cat_arr=array();
    
    $cat_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT * FROM cer_category_tb WHERE del=1");
    
    while(($cat_res=mysqli_fetch_array($cat_sel))!=false)
    {
        $cat_id=$cat_res['id'];
        $cat_name=$cat_res['name'];
        $cat_arr[$cat_id]=$cat_name;
    }
    
    
    $category_wise_data=array();
    
    // print_r($cat_arr);
    
    $overall_ug_pg_cdata=array();
    
    
    $this_week_from=$this_week_to='';
    $last_week_from=$last_week_to='';
    $this_month_from=$this_month_to='';
    $last_month_from=$last_month_to='';
    
    $last_3month_from=$last_3month_to='';
    $last_6month_from=$last_6month_to='';
    
    $last_15days_from=$last_15days_to='';
    $last_15days_from=date('Y-m-d',strtotime($current_date." -15 day "));
    
    
    
    $yesterday=date('Y-m-d',strtotime($current_date." -1 day "));
    
    $this_month_from=date('Y-m',strtotime($current_date)).'-01';
    $this_month_to=$current_date;
    
    $last_month_from=date('Y-m',strtotime($this_month_from.' -1 month')).'-01';
    $last_month_to=date('Y-m-t',strtotime($last_month_from));
    
    $last_3month_from=date('Y-m-d', strtotime('-3 months'));
    $last_3month_to=date('Y-m-t',strtotime($last_3month_from));
    
    $last_6month_from=date('Y-m-d', strtotime('-6 months'));
    
    // echo $last_3month_from."-".$last_3month_to;
    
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
        "Today" => array( "M" => " AND  DATE(A.created_dt) = '".$current_date."' "), 
        "Yesterday" => array( "M" => " AND DATE(A.created_dt) = '".$yesterday."' "), 
        "This Week" => array( "M" => " AND DATE(created_dt) >= '".$this_week_from."' AND DATE(A.created_dt) <= '".$this_week_to."' " ),
                              
        "Last Week" => array( "M" => " AND DATE(created_dt) >= '".$last_week_from."' AND DATE(A.created_dt) <= '".$last_week_to."' "), 
        "Last 15D" => array( "M" => " AND DATE(A.created_dt) >= '".$last_15days_from."' "), 
                              
        "This Month" => array( "M" => " AND DATE(A.created_dt) >= '".$this_month_from."' AND DATE(A.created_dt) <= '".$this_month_to."' " ), 
                              
        "Last Month" => array( "M" => " AND DATE(A.created_dt) >= '".$last_month_from."' AND DATE(A.created_dt) <= '".$last_month_to."' "),
        "Last 3M" => array( "M" => " AND DATE(A.created_dt) >= '".$last_3month_from."' ")
        );
        
        foreach($day_list as $c_day => $srch_str)
        { 
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM certificate_receipt_tb AS A where  A.del =1 ".$srch_str["M"]."") ;
         
            $total_check_out=mysqli_num_rows($query2);
            
           $ug_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND C.course_name='U.G' ".$srch_str["M"]."  "));
           
           $pg_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND C.course_name='P.G' ".$srch_str["M"]."  "));

            $overall_ug_pg_cdata['UG']['req'][$c_day]+=$ug_rows_count;
            $overall_ug_pg_cdata['PG']['req'][$c_day]+=$pg_rows_count;
            
            foreach($cat_arr as $cid=>$cname)
            {
                $ug_cat_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND D.del=1 AND C.course_name='U.G' AND D.c_id='$cid' ".$srch_str["M"]."  "));
                
                $pg_cat_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND D.del=1 AND C.course_name='P.G' AND D.c_id='$cid' ".$srch_str["M"]."  "));
                
                $category_wise_data['ug'][$cname]['req'][$c_day]+=$ug_cat_rows_count;
                $category_wise_data['pg'][$cname]['req'][$c_day]+=$pg_cat_rows_count;
            }
            
            echo '<tr class="td_bottom_border">
           <td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>
           <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'M\')"><strong>'.$total_check_out.'</strong></p></td>
           </tr>';
        }
    
    ?>
    
     
      </tbody> </table></div>
       
       </section></div>
       
     <!-- Approved -->  
       <div class="col-sm-4 dashboard-container" style="display:none;"><section class="panel" style="height: 350px;">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3> Approved </h3>
        </div>
  <div class="dashboard-panel">
      <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody>
      <tr class="td_head_color">
    <th  width="55%">Days </th>
    <th class="att_work_header" width="15%">#</th>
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
        "Today" => array( "I" => " AND  DATE(A.updated_dt) = '".$current_date."' "), 
        "Yesterday" => array( "I" => " AND DATE(A.updated_dt) = '".$yesterday."' "), 
        "This Week" => array( "I" => " AND DATE(A.updated_dt) >= '".$this_week_from."' AND DATE(A.updated_dt) <= '".$this_week_to."' " ),
                              
        "Last Week" => array( "I" => " AND DATE(A.updated_dt) >= '".$last_week_from."' AND DATE(A.updated_dt) <= '".$last_week_to."' "), 
        "Last 15D" => array( "I" => " AND DATE(A.updated_dt) >= '".$last_15days_from."' "), 
                              
        "This Month" => array( "I" => " AND DATE(A.updated_dt) >= '".$this_month_from."' AND DATE(A.updated_dt) <= '".$this_month_to."' " ), 
                              
        "Last Month" => array( "I" => " AND DATE(A.updated_dt) >= '".$last_month_from."' AND DATE(A.updated_dt) <= '".$last_month_to."' "),
        "Last 3M" => array( "I" => " AND DATE(A.updated_dt) >= '".$last_3month_from."' ")
        );
        
        foreach($day_list as $c_day => $srch_str)
        { 
           $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM certificate_receipt_tb AS A where  A.del =1 AND A.status=1 ".$srch_str["I"]."") ;
           //echo "SELECT id FROM certificate_receipt_tb where  del =1 AND status=1 ".$srch_str["I"]."";
            $total_check_out=mysqli_num_rows($query2);
            
            $ug_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=1 AND C.course_name='U.G' ".$srch_str["I"]."  "));
           
           $pg_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=1 AND C.course_name='P.G' ".$srch_str["I"]."  "));

            $overall_ug_pg_cdata['UG']['app'][$c_day]+=$ug_rows_count;
            $overall_ug_pg_cdata['PG']['app'][$c_day]+=$pg_rows_count;
            
            foreach($cat_arr as $cid=>$cname)
            {
                $ug_cat_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND D.del=1 AND C.course_name='U.G' AND D.c_id='$cid' ".$srch_str["I"]."  "));
                
                $pg_cat_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND D.del=1 AND C.course_name='P.G' AND D.c_id='$cid' ".$srch_str["I"]."  "));
                
                $category_wise_data['ug'][$cname]['app'][$c_day]+=$ug_cat_rows_count;
                $category_wise_data['pg'][$cname]['app'][$c_day]+=$pg_cat_rows_count;
            }


            echo '<tr class="td_bottom_border">
           <td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>
           <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'I\')"><strong>'.$total_check_out.'</strong></p></td>
           </tr>';
        }
    
    ?>
    
     
      </tbody> </table></div>
       
       </section></div>
       <!-- Reject -->  
       <div class="col-sm-4 dashboard-container" style="display:none;"><section class="panel" style="height: 350px;">
        <div class="revenue-head">
            <span>
                <i class="icon-notebook"></i>
            </span>
            <h3> Rejected </h3>
        </div>
  <div class="dashboard-panel">
      <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
  <tbody>
      <tr class="td_head_color">
    <th  width="55%">Days </th>
    <th class="att_work_header" width="15%">#</th>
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
        "Today" => array( "R" => " AND  DATE(A.updated_dt) = '".$current_date."' "), 
        "Yesterday" => array( "R" => " AND DATE(A.updated_dt) = '".$yesterday."' "), 
        "This Week" => array( "R" => " AND DATE(A.updated_dt) >= '".$this_week_from."' AND DATE(updated_dt) <= '".$this_week_to."' " ),
                              
        "Last Week" => array( "R" => " AND DATE(A.updated_dt) >= '".$last_week_from."' AND DATE(updated_dt) <= '".$last_week_to."' "),
        
        "Last 15D" => array( "R" => " AND DATE(A.updated_dt) >= '".$last_15days_from."' "), 
                              
        "This Month" => array( "R" => " AND DATE(A.updated_dt) >= '".$this_month_from."' AND DATE(A.updated_dt) <= '".$this_month_to."' " ), 
                              
        "Last Month" => array( "R" => " AND DATE(A.updated_dt) >= '".$last_month_from."' AND DATE(A.updated_dt) <= '".$last_month_to."' "),
        "Last 3M" => array( "R" => " AND DATE(A.updated_dt) >= '".$last_3month_from."' ")
        );
        
        
        foreach($day_list as $c_day => $srch_str)
        { 
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM certificate_receipt_tb AS A where  A.del =1 AND A.status=2 ".$srch_str["R"]."") ;
            //SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND DATE(A.created_dt)='2023-11-09'AND C.course_name='U.G'
            $total_check_out=mysqli_num_rows($query2);
            
            $ug_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1  AND A.status=2 AND C.course_name='U.G' ".$srch_str["R"]."  "));
           
           $pg_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=2 AND C.course_name='P.G' ".$srch_str["R"]."  "));

            $overall_ug_pg_cdata['UG']['rej'][$c_day]+=$ug_rows_count;
            $overall_ug_pg_cdata['PG']['rej'][$c_day]+=$pg_rows_count;
            
            
            foreach($cat_arr as $cid=>$cname)
            {
                $ug_cat_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND D.del=1 AND C.course_name='U.G' AND D.c_id='$cid' ".$srch_str["R"]."  "));
                
                $pg_cat_rows_count =mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND D.del=1 AND C.course_name='P.G' AND D.c_id='$cid' ".$srch_str["R"]."  "));
                
                $category_wise_data['ug'][$cname]['rej'][$c_day]+=$ug_cat_rows_count;
                $category_wise_data['pg'][$cname]['rej'][$c_day]+=$pg_cat_rows_count;
            }

            

            echo '<tr class="td_bottom_border">
           <td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>
           <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'R\')"><strong>'.$total_check_out.'</strong></p></td>
           </tr>';
        }
        
        //for this academic year count
        
        if($ug_to_date && $ug_to_date=="0000-00-00")
        {
            $ug_to_date=date('Y-m-d');
        }
        
        if($pg_to_date && $pg_to_date=="0000-00-00")
        {
            $pg_to_date=date('Y-m-d');
        }
        
        $ug_this_ac_req_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1   AND C.course_name='U.G' AND DATE(A.created_dt)>='$ug_from_date' AND  DATE(A.created_dt)<='$ug_to_date'"));
        
        
        $ug_this_ac_app_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND Status=1   AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_from_date' AND  DATE(A.updated_dt)<='$ug_to_date'"));
        
        $ug_this_ac_rej_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND Status=2   AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_from_date' AND  DATE(A.updated_dt)<='$ug_to_date'"));
        
        $ug_this_ac_pen_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND Status=0   AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_from_date' AND  DATE(A.updated_dt)<='$ug_to_date'"));
        
        
        //for pg this academic year count
        
        $pg_this_ac_req_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1   AND C.course_name='P.G' AND DATE(A.created_dt)>='$pg_from_date' AND  DATE(A.created_dt)<='$pg_to_date'"));
        
        $pg_this_ac_app_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=1   AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_from_date' AND  DATE(A.updated_dt)<='$pg_to_date'"));
        
        $pg_this_ac_rej_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=2   AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_from_date' AND  DATE(A.updated_dt)<='$pg_to_date'"));
        
        $pg_this_ac_pen_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=0   AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_from_date' AND  DATE(A.updated_dt)<='$pg_to_date'"));
        
        foreach($cat_arr as $cid=>$cname)
        {
            $ug_this_ac_req_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1  AND D.del=1 AND D.c_id='$cid'  AND C.course_name='U.G' AND DATE(A.created_dt)>='$ug_from_date' AND  DATE(A.created_dt)<='$ug_to_date'"));
        
        
        $ug_this_ac_app_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND Status=1  AND D.del=1 AND D.c_id='$cid'  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_from_date' AND  DATE(A.updated_dt)<='$ug_to_date'"));
        
        $ug_this_ac_rej_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND Status=2  AND D.del=1 AND D.c_id='$cid'  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_from_date' AND  DATE(A.updated_dt)<='$ug_to_date'"));
        
        $ug_this_ac_pen_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND Status=0  AND D.del=1 AND D.c_id='$cid'  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_from_date' AND  DATE(A.updated_dt)<='$ug_to_date'"));
        
        
        //for pg this academic year count
        
        $pg_this_ac_req_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1  AND D.del=1 AND D.c_id='$cid'  AND C.course_name='P.G' AND DATE(A.created_dt)>='$pg_from_date' AND  DATE(A.created_dt)<='$pg_to_date'"));
        
        $pg_this_ac_app_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=1  AND D.del=1 AND D.c_id='$cid'  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_from_date' AND  DATE(A.updated_dt)<='$pg_to_date'"));
        
        $pg_this_ac_rej_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=2  AND D.del=1 AND D.c_id='$cid'  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_from_date' AND  DATE(A.updated_dt)<='$pg_to_date'"));
        
        $pg_this_ac_pen_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=0  AND D.del=1 AND D.c_id='$cid'  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_from_date' AND  DATE(A.updated_dt)<='$pg_to_date'"));
        
            $category_wise_data['ug'][$cname]['req']['this_ac']+=$ug_this_ac_req_count;
            $category_wise_data['ug'][$cname]['app']['this_ac']+=$ug_this_ac_app_count;
            $category_wise_data['ug'][$cname]['rej']['this_ac']+=$ug_this_ac_rej_count;
            $category_wise_data['ug'][$cname]['pen']['this_ac']+=$ug_this_ac_pen_count;
            
            $category_wise_data['pg'][$cname]['req']['this_ac']+=$pg_this_ac_req_count;
            $category_wise_data['pg'][$cname]['app']['this_ac']+=$pg_this_ac_app_count;
            $category_wise_data['pg'][$cname]['rej']['this_ac']+=$pg_this_ac_rej_count;
            $category_wise_data['pg'][$cname]['pen']['this_ac']+=$pg_this_ac_pen_count;
        }
        
        
        //for last 6months
        $ug_last_6month_from='';
        
        if($ug_from_date>=$last_6month_from)
        {
           $ug_last_6month_from=$ug_from_date; 
        }
        else
        {
            $ug_last_6month_from=$last_6month_from;
        }
        
        $ug_last_6month_req_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1   AND C.course_name='U.G' AND DATE(A.created_dt)>='$ug_last_6month_from' "));
        
        $ug_last_6month_app_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=1  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_last_6month_from' "));
        
        $ug_last_6month_rej_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=2  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_last_6month_from' "));
        
        $ug_last_6month_pen_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=0  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_last_6month_from' "));
        
        $pg_last_6month_from='';
        
        if($pg_from_date>=$last_6month_from)
        {
           $pg_last_6month_from=$pg_from_date; 
        }
        else
        {
            $pg_last_6month_from=$last_6month_from;
        }
        
        $pg_last_6month_req_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1   AND C.course_name='P.G' AND DATE(A.created_dt)>='$pg_last_6month_from' "));
        
        $pg_last_6month_app_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=1  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_last_6month_from' "));
        
        $pg_last_6month_rej_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=2  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_last_6month_from' "));
        
        $pg_last_6month_pen_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=0  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_last_6month_from' "));
        
        foreach($cat_arr as $cid=>$cname)
        {
            $ug_last_6month_req_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1   AND C.course_name='U.G' AND DATE(A.created_dt)>='$ug_last_6month_from' AND D.del=1 AND D.c_id='$cid' "));
        
        $ug_last_6month_app_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for  where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=1  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_last_6month_from' AND D.del=1 AND D.c_id='$cid' "));
        
        $ug_last_6month_rej_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=2  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_last_6month_from' AND D.del=1 AND D.c_id='$cid' "));
        
        $ug_last_6month_pen_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=0  AND C.course_name='U.G' AND DATE(A.updated_dt)>='$ug_last_6month_from' AND D.del=1 AND D.c_id='$cid' "));
            
            $pg_last_6month_req_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1   AND C.course_name='P.G' AND DATE(A.created_dt)>='$pg_last_6month_from' AND D.del=1 AND D.c_id='$cid' "));
        
        $pg_last_6month_app_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=1  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_last_6month_from' AND D.del=1 AND D.c_id='$cid' "));
        
        $pg_last_6month_rej_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=2  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_last_6month_from' AND D.del=1 AND D.c_id='$cid' "));
        
        $pg_last_6month_pen_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM certificate_receipt_tb AS A  INNER JOIN student_profile_tb AS B ON A.student_id=B.id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id INNER JOIN cer_subcategory_tb AS D ON D.id=A.apply_for where  A.del =1 AND B.del=1 AND C.del=1 AND A.status=0  AND C.course_name='P.G' AND DATE(A.updated_dt)>='$pg_last_6month_from' AND D.del=1 AND D.c_id='$cid' "));
        
            $category_wise_data['ug'][$cname]['req']['last_6m']+=$ug_last_6month_req_count;
            $category_wise_data['ug'][$cname]['app']['last_6m']+=$ug_last_6month_app_count;
            $category_wise_data['ug'][$cname]['rej']['last_6m']+=$ug_last_6month_rej_count;
            $category_wise_data['ug'][$cname]['pen']['last_6m']+=$ug_last_6month_pen_count;
            
            $category_wise_data['pg'][$cname]['req']['last_6m']+=$pg_last_6month_req_count;
            $category_wise_data['pg'][$cname]['app']['last_6m']+=$pg_last_6month_app_count;
            $category_wise_data['pg'][$cname]['rej']['last_6m']+=$pg_last_6month_rej_count;
            $category_wise_data['pg'][$cname]['pen']['last_6m']+=$pg_last_6month_pen_count;
        }
    ?>
    
     
      </tbody> </table></div>
       
       </section></div>  
       
       
       <!--overall certificates data starting-->
       
       
       <div class="col-sm-6 dashboard-container">
           <section class="panel" style="height: auto;">
                <div class="revenue-head">
                    <span>
                        <i class="icon-notebook"></i>
                    </span>
                    <h3> Overall </h3>
                </div>
                  <div class="dashboard-panel">
                      <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
                          <tbody>
                              <tr class="td_head_color">
                            <th  rowspan="2">Days </th>
                            <th style="text-align:center" colspan="4" width="">UG</th>
                            <th style="text-align:center" colspan="4" width="">PG</th>
                            </tr>
                            <tr class="td_head_color">
                                <th>Req</th>
                                <th>App</th>
                                <th>Rej</th>
                                <th>Pend</th>
                                <th>Req</th>
                                <th>App</th>
                                <th>Rej</th>
                                <th>Pend</th>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Today</td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['req']['Today'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['app']['Today'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['rej']['Today'];?></td>
                                <td>0</td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['req']['Today'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['app']['Today'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['rej']['Today'];?></td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Yesterday</td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['req']['Yesterday'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['app']['Yesterday'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['rej']['Yesterday'];?></td>
                                <td>0</td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['req']['Yesterday'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['app']['Yesterday'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['rej']['Yesterday'];?></td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Last Week</td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['req']['Last Week'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['app']['Last Week'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['rej']['Last Week'];?></td>
                                <td>0</td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['req']['Last Week'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['app']['Last Week'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['rej']['Last Week'];?></td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Last 15D</td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['req']['Last 15D'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['app']['Last 15D'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['rej']['Last 15D'];?></td>
                                <td>0</td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['req']['Last 15D'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['app']['Last 15D'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['rej']['Last 15D'];?></td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Last Month</td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['req']['Last Month'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['app']['Last Month'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['rej']['Last Month'];?></td>
                                <td>0</td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['req']['Last Month'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['app']['Last Month'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['rej']['Last Month'];?></td>
                                <td>0</td>
                            </tr>
                            
                            
                            
                            <tr class="td_bottom_border">
                                <td>Last 3 M</td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['req']['Last 3M'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['app']['Last 3M'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['UG']['rej']['Last 3M'];?></td>
                                <td>0</td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['req']['Last 3M'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['app']['Last 3M'];?></td>
                                <td><?PHP echo $overall_ug_pg_cdata['PG']['rej']['Last 3M'];?></td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Last 6 M</td>
                                <td><?PHP echo $ug_last_6month_req_count;?></td>
                                <td><?PHP echo $ug_last_6month_app_count;?></td>
                                <td><?PHP echo $ug_last_6month_rej_count;?></td>
                                <td>0</td>
                                <td><?PHP echo $pg_last_6month_req_count;?></td>
                                <td><?PHP echo $pg_last_6month_app_count;?></td>
                                <td><?PHP echo $pg_last_6month_rej_count;?></td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>This Ac.Y</td>
                                <td><?PHP echo $ug_this_ac_req_count;?></td>
                                <td><?PHP echo $ug_this_ac_app_count;?></td>
                                <td><?PHP echo $ug_this_ac_rej_count;?></td>
                                <td>0</td>
                                <td><?PHP echo $pg_this_ac_req_count;?></td>
                                <td><?PHP echo $pg_this_ac_app_count;?></td>
                                <td><?PHP echo $pg_this_ac_rej_count;?></td>
                                <td>0</td>
                                
                            </tr>
                            
                            
                          </tbody>
                      </table>
                 </div>
            </section>
        </div>
       
       <!--overall certificates data ending-->
       
       <!--category wise certificates data starting-->
       
       <?PHP
        foreach($cat_arr as $cid=>$cname)
        {
            echo '<div class="col-sm-6 dashboard-container">
           <section class="panel" style="height: auto;">
                <div class="revenue-head">
                    <span>
                        <i class="icon-notebook"></i>
                    </span>
                    <h3> '.$cname.' </h3>
                </div>
                  <div class="dashboard-panel">
                      <table class="table table-bordered staff_attendance" cellspacing="0" cellpadding="0" width="283">
                          <tbody>
                              <tr class="td_head_color">
                            <th  rowspan="2">Days </th>
                            <th style="text-align:center" colspan="4" width="">UG</th>
                            <th style="text-align:center" colspan="4" width="">PG</th>
                            </tr>
                            <tr class="td_head_color">
                                <th>Req</th>
                                <th>App</th>
                                <th>Rej</th>
                                <th>Pend</th>
                                <th>Req</th>
                                <th>App</th>
                                <th>Rej</th>
                                <th>Pend</th>
                            </tr>
                            <tr class="td_bottom_border">
                                <td>Today</td>
                                <td>'.$category_wise_data['ug'][$cname]['req']['Today'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['app']['Today'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['rej']['Today'].'</td>
                                <td>0</td>
                                <td>'.$category_wise_data['pg'][$cname]['req']['Today'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['app']['Today'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['rej']['Today'].'</td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Yesterday</td>
                                <td>'.$category_wise_data['ug'][$cname]['req']['Yesterday'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['app']['Yesterday'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['rej']['Yesterday'].'</td>
                                <td>0</td>
                                <td>'.$category_wise_data['pg'][$cname]['req']['Yesterday'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['app']['Yesterday'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['rej']['Yesterday'].'</td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Last Week</td>
                                <td>'.$category_wise_data['ug'][$cname]['req']['Last Week'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['app']['Last Week'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['rej']['Last Week'].'</td>
                                <td>0</td>
                                <td>'.$category_wise_data['pg'][$cname]['req']['Last Week'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['app']['Last Week'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['rej']['Last Week'].'</td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Last 15D</td>
                                <td>'.$category_wise_data['ug'][$cname]['req']['Last 15D'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['app']['Last 15D'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['rej']['Last 15D'].'</td>
                                <td>0</td>
                                <td>'.$category_wise_data['pg'][$cname]['req']['Last 15D'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['app']['Last 15D'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['rej']['Last 15D'].'</td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Last Month</td>
                                <td>'.$category_wise_data['ug'][$cname]['req']['Last Month'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['app']['Last Month'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['rej']['Last Month'].'</td>
                                <td>0</td>
                                <td>'.$category_wise_data['pg'][$cname]['req']['Last Month'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['app']['Last Month'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['rej']['Last Month'].'</td>
                                <td>0</td>
                            </tr>
                            
                            
                            
                            <tr class="td_bottom_border">
                                <td>Last 3 M</td>
                                <td>'.$category_wise_data['ug'][$cname]['req']['Last 3M'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['app']['Last 3M'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['rej']['Last 3M'].'</td>
                                <td>0</td>
                                <td>'.$category_wise_data['pg'][$cname]['req']['Last 3M'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['app']['Last 3M'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['rej']['Last 3M'].'</td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>Last 6 M</td>
                                <td>'.$category_wise_data['ug'][$cname]['req']['last_6m'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['app']['last_6m'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['rej']['last_6m'].'</td>
                                <td>0</td>
                                <td>'.$category_wise_data['pg'][$cname]['req']['last_6m'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['app']['last_6m'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['rej']['last_6m'].'</td>
                                <td>0</td>
                            </tr>
                            
                            <tr class="td_bottom_border">
                                <td>This Ac.Y</td>
                                <td>'.$category_wise_data['ug'][$cname]['req']['this_ac'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['app']['this_ac'].'</td>
                                <td>'.$category_wise_data['ug'][$cname]['rej']['this_ac'].'</td>
                                <td>0</td>
                                <td>'.$category_wise_data['pg'][$cname]['req']['this_ac'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['app']['this_ac'].'</td>
                                <td>'.$category_wise_data['pg'][$cname]['rej']['this_ac'].'</td>
                                <td>0</td>
                            </tr>
                            
                            
                             </tbody>
                      </table>
                 </div>
            </section>
        </div>
                            ';
        }
                
       
       ?>
       
       
       <!--category wise certificates data ending-->
       
       
       
       <!-- Inventory -->
            	<div class="row state-overview" style="display:none;">
                          <?PHP   
                               $final_product_details='';  
                     
                            $sql_select="SELECT * FROM `cer_subcategory_tb` WHERE  del=1 ORDER BY name ASC";
							$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
							$counter=0;
							while(($row_select=mysqli_fetch_array($result_select))!=false)
							{
								$c_id=$row_select['id'];
								$c_title=$row_select['name']; 
								$final_scat_array[$c_id]=$c_title;
								
							 $afile=$c_icon;
								$sql_icount=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(id) FROM certificate_receipt_tb  WHERE  del=1 AND apply_for='$c_id'"));
								
						            

								$final_product_details.='
				                     <div class="col-sm-2">
                 <section class="panel cinfo">
                    <div class="panel-body">
                       <div class="row"> <div class="col-xs-12">
                         <div class="library_count">'.($sql_icount[0]+0).'</div>
                       </div> </div>
                     </div>
                     <footer class="pie-foot lib" style="background:#ff7a00;">
                      <small>'.stripslashes($c_title).'</small>
                     </footer>
                 </section>
             </div>  ';
				                          

								$counter++;
								if($counter%6==0)
								$final_product_details.='</div><div class="row state-overview" style="display:none;">';
							} 
						    
						    echo $final_product_details;
                          ?> 
                      </div> 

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
     var url="dashboard_certificate_report.php?cat="+encodeURIComponent(cat)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=1";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}


function callstudentattendance(course,cyear,cdate,ctype)
{
     var url="dashboard_certificate_report.php?course="+encodeURIComponent(course)
     +"&cyear="+encodeURIComponent(cyear)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=2";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function callstafftrans(cat,cdate,ctype)
{
     var url="dashboard_certificate_report.php?cat="+encodeURIComponent(cat)+
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=3";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function callstudenttrans(course,cyear,cdate,ctype)
{
     var url="dashboard_certificate_report.php?course="+encodeURIComponent(course)
     +"&cyear="+encodeURIComponent(cyear)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=4";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}

function calltrans(cat,cdate,ctype)
{
     var url="dashboard_certificate_report.php?&cat="+encodeURIComponent(cat)
     +"&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=5";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
function callbooks(ctype, cdate)
{
     var url="dashboard_certificate_report.php?&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=6";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
function calltotalattendance(cdate, ctype)
{
     var url="dashboard_certificate_report.php?&cdate="+encodeURIComponent(cdate)
     +"&ctype="+encodeURIComponent(ctype)
     +"&flag=7";
     var pwin=window.open(url,'Report','scrollbars=1');
     pwin.focus();
}
</script>
  </body>
</html>
