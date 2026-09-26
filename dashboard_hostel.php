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


$acd_year=$_POST['acad_year'];

$academic_date=$_POST['attendance_date'];
if($academic_date=='')
$academic_date=date('d-m-Y');
else
$academic_date=date('d-m-Y',strtotime($academic_date));

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'] ?>
  <style>
  .table td, .table th{ padding:5px 10px 0px 5px !important; border-color:rgba(120, 47, 47, 0.1) !important;}
 .table td p{ margin: 6px 0px 3px !important; }
.att_in_header{ background: #DA0000; color:#FFF; text-align:center;}
.att_in_body{ background: #F80000; color:#FFF; text-align:right; }
.att_out_header{ background: #FCB322; color:#000; text-align:center;}
.att_out_body{ background: #F8D347; color:#000; text-align:right; }
.att_work_header{ background: #EF410A; text-align:right; }
.att_work_body{ background: #EF5829; text-align:right; }
.att_in_header.ar, .att_out_header.ar{ text-align:right;}
.att_in_body.trans{background:rgba(255, 24, 24, 0.9);}
.att_out_body.trans{background: rgba(248,211,71,0.7); }
  </style>

  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
      <section class=" wrapper">
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
		   <?PHP   echo $breadcrumb_details ?>
     </form>
     <div class="row">
<?PHP echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">

                  <div class="col-lg-12">
<div class="row">
             <div class="col-lg-7"></div>
          <div class="col-lg-5">
            <div class="input-group input-group-md">
                
                
                    <?PHP 
                    if($acd_year=='2022-2023')$c2=' checked ';
                    else $c1=' checked ';
           
           
                    ////<select class="form-control" name="acad_year" aria-describedby="sizing-addon1">
                 /*       $year_list=array('2017','2018','2018');
                        $academic_year_array=$academic_year_array1;
                        for($i=substr($academic_year_array1['U.G']['regular'],0,4);$i>=$year_list[0];$i--){
                            $ac_year=$i.'-'.($i+1);
                            if($ac_year==$_POST['ug_regular']){
                             $academic_year_array['U.G']['regular']=$ac_year;
                             echo '<option value="'.$ac_year.'" selected>'.$ac_year.'</option>';
                            }
                            else
                            echo '<option value="'.$ac_year.'">'.$ac_year.'</option>';
                        }  */
                        ///</select>
                        
                  /*      echo '<label>Ac Yr: 2021-2021<input class="form-control" type="radio"  value="2021-2022" onclick="this.form.submit();" id="acad_year" "'.$c1.'"></label><label>Ac Yr: 2022-2023
                        <input class="form-control" type="radio"  value="2022-2023" onclick="this.form.submit();" id="acad_year" "'.$c2.'"></label>';
                        
                        <label><input name="acad_year" onclick="this.form.submit();" type="radio" id="acad_year1" <?PHP echo $c1 ?>  value="2021-2022" /> 2021-2022</label>
              <label><input name="acad_year" onclick="this.form.submit();" type="radio" id="acad_year2" <?PHP echo $c2 ?>  value="2022-2023" /> 2022-2023</label> */
                    ?>
                
              
                
              
            </div><!-- /input-group -->
              <br>
          </div>
         </div>
<?PHP

$dashboard_list=array( 

"student_hostel" => "Hostel" ,
"gents_hostel_attendance" => "Gents Hostel Attendance" ,
"ladies_hostel_attendance" => "Ladies Hostel Attendance" ,
"student_ghostel" => "Gents Hostel Att." ,
"student_lhostel" => "Ladies Hostel Att." ,
);
 
$academic_date=strtotime($academic_date);


$sql_check='SELECT * FROM  web_account_setup WHERE member_id="'.$a_username.'"  AND del=1';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_check);
$row_check=mysqli_fetch_array($result_check);
$a_username_id=$row_check['id'];

$widget_call_details=array();
$widget_url_string='';
$widget_content_string='';
$sql_select="SELECT * FROM dashboard_access WHERE del=1 AND status=1 AND user_id='$a_username_id' ORDER BY widget_order ASC";
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
while(($row_select=mysqli_fetch_array($result_select))!=false)
{
  $cat_name=$row_select['widget_name'];
if($dashboard_list[$cat_name]){
  $widget_content_string.='<div id="'.$cat_name.'" class="widget_container"><div class="col-sm-4 dashboard-container" style="opacity: 0.2;">
    <section class="panel">
    <div class="revenue-head">
        <span>

        </span>
        <h3>'.$dashboard_list[$cat_name].'</h3>
    </div>
    <div class="dashboard-panel no-padding text-center">
     </div>
    </section>
  </div></div>';

  if($cat_name=='student_details' || $cat_name=='student_scholarship' || $cat_name=='student_firstgraduate')
    $widget_call_details['student'][]=$cat_name;
  else if($cat_name=='ug_attendance' || $cat_name=='pg_attendance' || $cat_name=='internship_attendance' || $cat_name=='internship_attendance_batch' || $cat_name=='internship_leave_absent' || $cat_name=='internship_permission' || $w_name=='pg_attendance_dept' || $w_name=='pg_leave_absent' || $w_name=='pg_permission')
    $widget_call_details['student_att'][]=$cat_name;
  else if($cat_name=='staff_attendance' || $cat_name=='staff_attendance_incampus' || $cat_name=='staff_leave_absent')
    $widget_call_details['staff_att'][]=$cat_name;
  else if($cat_name=='student_hostel' || $cat_name=='gents_hostel_attendance' || $cat_name=='ladies_hostel_attendance')
    $widget_call_details['student_hostel'][]=$cat_name;
  else
    $widget_call_details[$cat_name][]=$cat_name;
}
}

foreach($widget_call_details as $wcat => $warray)
$widget_url_string.='
$.ajax({
  type: "GET",
  url: "dashboard_more.php?w='.implode(',',$warray).'&d='.$academic_date.'&flag=1",
  cache:true,
  success:function(responseText)
  {
  var obj = JSON.parse(responseText);
  var len=obj[0];
  for(var i=0;i<len;i++)
  {
    var w_id=obj[1][i];
    var w_content=obj[2][i];
    if(w_id)
    $("#"+w_id).hide().html(w_content).fadeIn("slow");
  }
  },

    beforeSend: function(jqXHR) {
        $.xhrPool.push(jqXHR);
    },
    complete: function(jqXHR) {
        var index = $.xhrPool.indexOf(jqXHR);
        if (index > -1) {
            $.xhrPool.splice(index, 1);
        }
    }
})';



if($widget_content_string)
{

echo '<section class="panel" id="loading_message">

<div class="panel-body">
 Dashboard Loading start from <span id="dload">10</span> sec...
 &nbsp; &nbsp; <a href="#" class="btn btn-primary" onclick="callSkip()"> Skip </a>



</div>
</section>';
echo $widget_content_string;
}


//for home pass out pass report
$current_date=date('Y-m-d');

$home_out_pass_report=array();

$year_str=array('0'=>'','1'=>'I - ','2'=>'II - ','3'=>'III - ','4'=>'IV - ','5'=>'Int. - ','6'=>'VI - ','7'=>'VII - ','8'=>'VIII - ','9'=>'IX - ','10'=>'X - ');

//SELECT A.id,A.status,B.id,A.pass_type,B.course_id,C.current_year FROM  student_academic_tb AS C INNER JOIN student_profile_tb AS B ON C.s_id=B.id INNER JOIN hostel_pass_request AS A  ON A.student_id=B.id  where A.del=1 AND B.del=1 AND C.del=1 AND C.academic_year='2023-2024'  AND (B.releaving_date='0000-00-00' OR B.releaving_date>'2023-11-20') order by B.id asc

$basic_setup_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT ug_academic_year,pg_academic_year FROM basic_setup_tb WHERE del=1 "));

$ug_academic_year=$basic_setup_res[0];
$pg_academic_year=$basic_setup_res[1];

$ugpg_homeout_pass_report=array();

$home_out_pass_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id,A.status,B.id,A.pass_type,B.course_id,C.current_year FROM  student_academic_tb AS C INNER JOIN student_profile_tb AS B ON C.s_id=B.id INNER JOIN hostel_pass_request AS A  ON A.student_id=B.id  INNER JOIN basic_setup_course_tb AS D ON D.id=B.course_id where A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND C.academic_year='$ug_academic_year'  AND (B.releaving_date='0000-00-00' OR B.releaving_date>'$current_date') AND D.course_name='U.G' order by C.current_year ASC
");
while(($home_out_pass_res=mysqli_fetch_array($home_out_pass_sel))!=false)
{
    $status=$home_out_pass_res[1];
    $pass_type=$home_out_pass_res[3];
    $current_year=$home_out_pass_res[5];
    
    $ugpg_homeout_pass_report['ug'][$pass_type]['year'][$current_year]['total']++;
    $ugpg_homeout_pass_report['ug'][$pass_type]['year'][$current_year][$status]['total']++;
    
    $ugpg_homeout_pass_report['ug'][$pass_type]['total']++;
    $ugpg_homeout_pass_report['ug'][$pass_type][$status]['total']++;
    $ugpg_homeout_pass_report[$status]['total']++;
    $ugpg_homeout_pass_report[$pass_type]['total']++;
    $ugpg_homeout_pass_report[$pass_type][$status]['total']++;
}

$home_out_pass_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id,A.status,B.id,A.pass_type,B.course_id,C.current_year FROM  student_academic_tb AS C INNER JOIN student_profile_tb AS B ON C.s_id=B.id INNER JOIN hostel_pass_request AS A  ON A.student_id=B.id  INNER JOIN basic_setup_course_tb AS D ON D.id=B.course_id where A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND C.academic_year='$pg_academic_year'  AND (B.releaving_date='0000-00-00' OR B.releaving_date>'$current_date') AND D.course_name='P.G' order by C.current_year ASC
");
while(($home_out_pass_res=mysqli_fetch_array($home_out_pass_sel))!=false)
{
    $status=$home_out_pass_res[1];
    $pass_type=$home_out_pass_res[3];
    $current_year=$home_out_pass_res[5];
    
    $ugpg_homeout_pass_report['pg'][$pass_type]['year'][$current_year]['total']++;
    $ugpg_homeout_pass_report['pg'][$pass_type]['year'][$current_year][$status]['total']++;
    $ugpg_homeout_pass_report['pg'][$pass_type]['total']++;
    $ugpg_homeout_pass_report['pg'][$pass_type][$status]['total']++;
    $ugpg_homeout_pass_report[$status]['total']++;
    $ugpg_homeout_pass_report[$pass_type]['total']++;
    $ugpg_homeout_pass_report[$pass_type][$status]['total']++;
}

// +0print_r($ugpg_homeout_pass_report);


$ug_homepass_data=$pg_homepass_data='';

foreach($ugpg_homeout_pass_report['ug']['home']['year'] as $year=>$data)
{
    $ug_homepass_data.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td  ><p class="class_name" style="padding-left:10px;">'.$year_str[$year].'Year</p></td> 
   <td  style="text-align:right; padding-right:15px;background-color:#F0F8FF;" class="att_work_body"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['ug']['home']['year'][$year]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#FAEBD7;" class="att_out_body"><p class="class_name " ><strong>'.($ugpg_homeout_pass_report['ug']['home']['year'][$year][1]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#FFE4C4;" class="att_out_body trans"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['ug']['home']['year'][$year][0]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#F5F5DC;" class="att_out_body"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['ug']['home']['year'][$year][2]['total']+0).'</strong></p></td>
    
    </tr>';
}

foreach($ugpg_homeout_pass_report['pg']['home']['year'] as $year=>$data)
{
    $pg_homepass_data.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td  ><p class="class_name" style="padding-left:10px;">'.$year_str[$year].'Year</p></td> 
   <td  style="text-align:right; padding-right:15px;background-color:#F0F8FF;" class="att_work_body"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['pg']['home']['year'][$year]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#FAEBD7;" class="att_out_body"><p class="class_name " ><strong>'.($ugpg_homeout_pass_report['pg']['home']['year'][$year][1]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#FFE4C4;" class="att_out_body trans"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['pg']['home']['year'][$year][0]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#F5F5DC;" class="att_out_body"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['pg']['home']['year'][$year][2]['total']+0).'</strong></p></td>
    
    </tr>';
}


$ug_outpass_data=$pg_outpass_data='';

foreach($ugpg_homeout_pass_report['ug']['out']['year'] as $year=>$data)
{
    $ug_outpass_data.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td  ><p class="class_name" style="padding-left:10px;">'.$year_str[$year].'Year</p></td> 
   <td  style="text-align:right; padding-right:15px;background-color:#F0F8FF;" class="att_work_body"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['ug']['out']['year'][$year]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#FAEBD7;" class="att_out_body"><p class="class_name " ><strong>'.($ugpg_homeout_pass_report['ug']['out']['year'][$year][1]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#FFE4C4;" class="att_out_body trans"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['ug']['out']['year'][$year][0]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#F5F5DC;" class="att_out_body"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['ug']['out']['year'][$year][2]['total']+0).'</strong></p></td>
    
    </tr>';
}

foreach($ugpg_homeout_pass_report['pg']['out']['year'] as $year=>$data)
{
    $pg_outpass_data.='<tr class="td_bottom_border" bgcolor="#F4F4F4">
    <td  ><p class="class_name" style="padding-left:10px;">'.$year_str[$year].'Year</p></td> 
   <td  style="text-align:right; padding-right:15px;background-color:#F0F8FF;" class="att_work_body"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['pg']['out']['year'][$year]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#FAEBD7;" class="att_out_body"><p class="class_name " ><strong>'.($ugpg_homeout_pass_report['pg']['out']['year'][$year][1]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#FFE4C4;" class="att_out_body trans"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['pg']['out']['year'][$year][0]['total']+0).'</strong></p></td>
    <td  style="text-align:right; padding-right:15px;background-color:#F5F5DC;" class="att_out_body"><p class="class_name "  ><strong>'.($ugpg_homeout_pass_report['pg']['out']['year'][$year][2]['total']+0).'</strong></p></td>
    
    </tr>';
}


?>



                  </div> </aside></div>
          </section>
      </section>
      <!--main content end-->
    
    <div class="row container" style="margin:0px auto">
        <h3>Home Pass</h3>
        <div class="col-sm-4 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>Overall</h3>
              
          </div>
        <div class="dashboard-panel" style="height:auto">
            
                <div class="col-sm-3 " style="text-align:center;">
                    <h4>Received</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['home']['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Approved</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['home'][1]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Pending</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['home'][0]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Rejected</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['home'][2]['total']+0;?></strong>
                </div>
                
                
                </div></section>
        </div>
        
        <div class="col-sm-4 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>UG</h3>
              
          </div>
          
        <div class="dashboard-panel" style="height:auto">
            
                <div class="col-sm-3 " style="text-align:center;">
                    <h4>Received</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['ug']['home']['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Approved</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['ug']['home'][1]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Pending</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['ug']['home'][0]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Rejected</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['ug']['home'][2]['total']+0;?></strong>
                </div>
                
                
                </div></section>
        </div>
        
        
        <div class="col-sm-4 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>PG</h3>
              
          </div>
        <div class="dashboard-panel" style="height:auto">
            
                <div class="col-sm-3 " style="text-align:center;">
                    <h4>Received</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['pg']['home']['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Approved</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['pg']['home'][1]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Pending</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['pg']['home'][0]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Rejected</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['pg']['home'][2]['total']+0;?></strong>
                </div>
                
                
                </div></section>
        </div>
        
        
        <div class="col-sm-6 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>UG Year-wise Home Pass Request</h3>
              
          </div>
        <div class="dashboard-panel" style="height:auto">
            <table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">
                    <tr class="td_head_color">
                          <th width="130"  ><p class="staff_period">Year</p></th> 
 
 
                       <th  class="att_work_header"   align="right" style="background-color:#F0F8FF;
"><p class="staff_period" title="received">Received</p></th>
                          <th class="att_out_header"   align="right" style="background-color:#FAEBD7;
"><p class="staff_period" title="Approved">Approved</p></th>
                      <th class="att_out_header"     align="right" style="background-color:#FFE4C4;
"><p class="staff_period" title="Pending">Pending</p></th>
                      <th class="att_out_header"     align="right" style="background-color:#F5F5DC;
"><p class="staff_period" title="Rejected">Rejected</p></th>
                          </tr>
                    <?PHP echo $ug_homepass_data;?>
            </table>
                
                
                
                </div></section>
        </div>
        
        
        <div class="col-sm-6 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>PG Year-wise Home Pass Request</h3>
              
          </div>
        <div class="dashboard-panel" style="height:auto">
            <table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">
                    <tr class="td_head_color">
                          <th width="130"  ><p class="staff_period">Year</p></th> 
 
 
                       <th  class="att_work_header"   align="right" style="background-color:#F0F8FF;
"><p class="staff_period" title="received">Received</p></th>
                          <th class="att_out_header"   align="right" style="background-color:#FAEBD7;
"><p class="staff_period" title="Approved">Approved</p></th>
                      <th class="att_out_header"     align="right" style="background-color:#FFE4C4;
"><p class="staff_period" title="Pending">Pending</p></th>
                      <th class="att_out_header"     align="right" style="background-color:#F5F5DC;
"><p class="staff_period" title="Rejected">Rejected</p></th>
                          </tr>
                        <?PHP echo $pg_homepass_data;?>
                          
            </table>
                
                
                
                </div></section>
        </div>
        
        
        
        
        
</div>

<div class="row container" style="margin:0px auto">
        <h3>Out Pass</h3>
        <div class="col-sm-4 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>Overall</h3>
              
          </div>
        <div class="dashboard-panel" style="height:auto">
            
                <div class="col-sm-3 " style="text-align:center;">
                    <h4>Received</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['out']['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;text-align:center;">
                    <h4>Approved</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['out'][1]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;text-align:center;">
                    <h4>Pending</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['out'][0]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;text-align:center;">
                    <h4>Rejected</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['out'][2]['total']+0;?></strong>
                </div>
                
                
                </div></section>
        </div>
        
        <div class="col-sm-4 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>UG</h3>
              
          </div>
          
        <div class="dashboard-panel" style="height:auto">
            
                <div class="col-sm-3 " style="text-align:center;">
                    <h4>Received</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['ug']['out']['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Approved</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['ug']['out'][1]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Pending</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['ug']['out'][0]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Rejected</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['ug']['out'][2]['total']+0;?></strong>
                </div>
                
                
                </div></section>
        </div>
        
        
        <div class="col-sm-4 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>PG</h3>
              
          </div>
        <div class="dashboard-panel" style="height:auto">
            
                <div class="col-sm-3 " style="text-align:center;">
                    <h4>Received</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['pg']['out']['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Approved</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['pg']['out'][1]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Pending</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['pg']['out'][0]['total']+0;?></strong>
                </div>
                <div class="col-sm-3" style="border-left:1px solid red;text-align:center;">
                    <h4>Rejected</h4>
                    <strong><?PHP echo $ugpg_homeout_pass_report['pg']['out'][2]['total']+0;?></strong>
                </div>
                
                
                </div></section>
        </div>
        
        
        <div class="col-sm-6 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>UG Year-wise Out Pass Request</h3>
              
          </div>
        <div class="dashboard-panel" style="height:auto">
            <table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">
                    <tr class="td_head_color">
                          <th width="130"  ><p class="staff_period">Year</p></th> 
 
 
                       <th  class="att_work_header"   align="right" style="background-color:#F0F8FF;
"><p class="staff_period" title="received">Received</p></th>
                          <th class="att_out_header"   align="right" style="background-color:#FAEBD7;
"><p class="staff_period" title="Approved">Approved</p></th>
                      <th class="att_out_header"     align="right" style="background-color:#FFE4C4;
"><p class="staff_period" title="Pending">Pending</p></th>
                      <th class="att_out_header"     align="right" style="background-color:#F5F5DC;
"><p class="staff_period" title="Rejected">Rejected</p></th>
                          </tr>
                          <?PHP echo $ug_outpass_data;?>
            </table>
                
                
                
                </div></section>
        </div>
        
        
        <div class="col-sm-6 dashboard-container">
          <section class="panel">
          <div class="revenue-head">
              <span>
                  <i class="icon-users"></i>
              </span>
              <h3>PG Year-wise Out Pass Request</h3>
              
          </div>
        <div class="dashboard-panel" style="height:auto">
            <table width="283" cellpadding="0" cellspacing="0" class="table table-bordered">
                    <tr class="td_head_color">
                          <th width="130"  ><p class="staff_period">Year</p></th> 
 
 
                       <th  class="att_work_header"   align="right" style="background-color:#F0F8FF;
"><p class="staff_period" title="received">Received</p></th>
                          <th class="att_out_header"   align="right" style="background-color:#FAEBD7;
"><p class="staff_period" title="Approved">Approved</p></th>
                      <th class="att_out_header"     align="right" style="background-color:#FFE4C4;
"><p class="staff_period" title="Pending">Pending</p></th>
                      <th class="att_out_header"     align="right" style="background-color:#F5F5DC;
"><p class="staff_period" title="Rejected">Rejected</p></th>
                          </tr>
                          <?PHP echo $pg_outpass_data;?>
            </table>
                
                
                
                </div></section>
        </div>
        
</div>
      
      
  </section>
<input type="hidden" id="setSkip" value="0" />
  <?PHP   echo $basic_js_details_array['basic'] . $basic_js_details_array['color_picker'] . $basic_js_details_array['date_picker']; ?>
 <script>
 $(document).ready(function(){

$.xhrPool = [];
$( "#signupForm .navbar a" ).on( "click", function() {
$.xhrPool.abortAll = function() {
    $(this).each(function(idx, jqXHR) {
        jqXHR.abort();
    });
    $.xhrPool = [];
return false;
}
});


 $( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0, endDate:"<?PHP echo date('d-m-Y'); ?>"   });
 callBRGenrate(1);
});
function callreport()
{
     if($("#setSkip").val()==0)
     {
        <?PHP echo $widget_url_string ?>
     }
}
function callBRGenrate(id)
{
     $("#dload").html(id);
     id--;
     if($("#setSkip").val()==0)
     {
     if(id==0)
     {
     $("#loading_message").css('display','none');
     $(".widget_container").css('display','block');
     callreport()
     }
     else {
          $("#loading_message").css('display','block');
          $(".widget_container").css('display','none');
          setTimeout("callBRGenrate("+id+")", 999);
     }
     }

}

function callSkip()
{
     $("#setSkip").val(1);
     $("#loading_message").css('display','none');
     $(".widget_container").css('display','none');
}
function callattendance(course,ayear,cdate,rtype)
{
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&flag=1";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstudent(course,ayear,cdate,rtype,rcat)
{
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&rcat="+rcat+"&flag=2";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstudent1(course,ayear,cdate,rtype)
{
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&flag=3";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstaff(cat,cdate)
{
	var url="dashboard_report.php?cat="+cat+"&cdate="+cdate+"&flag=4";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstaffatt(cat,cdate,atype)
{
	var url="dashboard_report.php?cat="+cat+"&cdate="+cdate+"&atype="+atype+"&flag=5";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstaffpermission(cat,cdate,atype)
{
	var url="dashboard_report.php?cat="+cat+"&cdate="+cdate+"&atype="+encodeURIComponent(atype)+"&flag=6";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}

function  call_stuattendance( c_id, a_year, cx, c_date, period,abatch)
{
	var url = "dashboard_report.php?c_id="+c_id+"&a_year="+a_year+"&cx="+cx+"&c_date="+c_date+"&period="+period+"&abatch="+abatch+"&flag=7";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}

function  call_internatt(dept, c_date, c_type)
{
  var url = "dashboard_report.php?c_date="+c_date+"&c_type="+encodeURIComponent(c_type)+"&dept="+dept+"&flag=8";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}

function callstudentH(course,ayear,cdate,rtype,rcat)
{
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&rcat="+rcat+"&flag=9";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callstudentHA(course,ayear,cdate,rcat,rtype)
{
    
    
	var url="dashboard_report.php?course="+course+"&ayear="+ayear+"&cdate="+cdate+"&rtype="+rtype+"&rcat="+rcat+"&flag=16";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callhostelatt(course,cdate,cat,gen)
{
  var url="dashboard_report.php?cat="+cat+"&gen="+gen+"&cdate="+cdate+"&flag=10";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}


function callhostelatt_overall(course,cdate,cat,gen)
{
  var url="dashboard_report.php?cat="+cat+"&gen="+gen+"&cdate="+cdate+"&flag=15";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callinternpermission(cat,cdate,atype)
{
  var url="dashboard_report.php?cat="+cat+"&cdate="+cdate+"&atype="+encodeURIComponent(atype)+"&flag=11";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();
}
function callscourse(cat,cdate,atype)
{
  var url="dashboard_report.php?cat="+cat+"&cdate="+cdate+"&atype="+encodeURIComponent(atype)+"&flag=12";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();  
}
function callfeedbackfill(fid,cdate,atype,cstr)
{
  var url="dashboard_report.php?fid="+fid+"&cdate="+encodeURIComponent(cdate)+"&atype="+atype+"&cstr="+encodeURIComponent(cstr)+"&flag=13";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus();   
}
function call_pgatt(dept, c_date, c_type)
{
  var url="dashboard_report.php?c_date="+c_date+"&c_type="+encodeURIComponent(c_type)+"&dept="+dept+"&flag=14";
  var pwin=window.open(url,'Report','scrollbars=1');
  pwin.focus(); 
}
function callStaffCurrent()
{
  var attendance_date=document.getElementById('attendance_date').value;
  var attendance_time=document.getElementById('attendance_time').value;
  if(attendance_time && attendance_date)
  {
  $.ajax({
    type: "GET",
    url: "dashboard_more.php?w=staff_current&d="+encodeURIComponent(attendance_date)+"&t="+encodeURIComponent(attendance_time)+"&c=1&flag=1",
    cache:true,
    success:function(responseText)
    {
    var obj = JSON.parse(responseText);
    var len=obj[0];
    for(var i=0;i<len;i++)
    {
      var w_id=obj[1][i];
      var w_content=obj[2][i];
      if(w_id)
      $("#"+w_id).hide().html(w_content).fadeIn("slow");
    }
    },

      beforeSend: function(jqXHR) {
          $.xhrPool.push(jqXHR);
      },
      complete: function(jqXHR) {
          var index = $.xhrPool.indexOf(jqXHR);
          if (index > -1) {
              $.xhrPool.splice(index, 1);
          }
      }
  });
  }

}

</script>
  </body>
</html>
