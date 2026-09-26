<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}ini_set('max_execution_time', 10);
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
  $from_month_ref=$_POST['from_month'];
 $postdata=addslashes(implode(',',$search_category).' __ '.$from_month_ref);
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


function getWeeks($date, $rollover='sunday')
{
	$cut = substr($date, 0, 8);
	$daylen = 86400;

	$timestamp = strtotime($date);
	$first = strtotime($cut . "00");
	$elapsed = ($timestamp - $first) / $daylen;

	$weeks = 1;

	for ($i = 1; $i <= $elapsed; $i++)
	{
		$dayfind = $cut . (strlen($i) < 2 ? '0' . $i : $i);
		$daytimestamp = strtotime($dayfind);

		$day = strtolower(date("l", $daytimestamp));

		if($day == strtolower($rollover))  $weeks ++;
	}

	return $weeks;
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
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2='';
        if($search_by_ref=='year')
        $c2='checked';
        else
        $c1='checked';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
<div class="form">
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category[]" id="search_category" multiple class="form-control"  required>
          <?PHP


          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' ORDER BY B.category_order ASC ";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          $selected_cat='';
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];
          if(in_array($class_course_id,$search_category??[])==true)
          {
               $selected_cat.=$class_course_ref.', ';
               echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }

          $c1=$c2='';
          if($report_type=='Overall')
          $c2='checked';
          else
          $c1='checked';

  	   ?>
  	   </select>

        </div>
      </div>


      <div class="form-group ">
        <label  class="control-label col-sm-2"> Date </label>
        <div class="col-sm-3">

             <select name="from_month" class="form-control"  required>
                  <option value="">--Select--</option>
                  <?PHP
             $ex_month_array=array('-','January','February','March','April','May','June','July','August','September','October','November','December');
             $from_date_ref=$to_date_ref='';
             $pFrom=strtotime(date('Y-m').'-01');
             $pTo=strtotime(ATT_MONTH_FROM); 
             $pCurrent=date('Y-m-d',$pFrom);
             for($m=$pFrom;$m>=$pTo;$m=strtotime(date('Y-m-d',strtotime($pCurrent.' -1 month'))))
             {
              $pCurrent=date('Y-m-d',$m); 
              $year_list_1=date('Y',$m);
              $month_list_1=date('m',$m); 

             if($from_month_ref==$month_list_1.'-'.$year_list_1)
             {
                  echo '<option value = "'.$month_list_1.'-'.$year_list_1.'" selected="selected">'.$ex_month_array[$month_list_1].' '.$year_list_1.'</option>';
                  $from_date_ref=date('Y-m-d',strtotime($year_list_1.'-'.$month_list_1.'-01'));
                  $to_date_ref=date('Y-m-t',strtotime($from_date_ref));
             }
             else
                 echo '<option value = "'.$month_list_1.'-'.$year_list_1.'">'.$ex_month_array[$month_list_1].' '.$year_list_1.'</option>';
             }
             ?>
        </select>

 </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-8">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button>
        <?PHP
          if(($_POST['Submit']=='Generate' || $_POST['Submit']=='Regenerate') && sizeof($search_category??[])>0   && $from_date_ref && $to_date_ref)
          {
               $s_str=implode('_',$search_category??[]).$from_date_ref;

               $jfile_name='files/staff_att/combine_att_'.$s_str.'.json';
               $allow_generate=0;
               $last_modified_str='';
               if(file_exists($jfile_name))
               echo '&nbsp; &nbsp; &nbsp; <input name="Submit" type="submit" class="btn btn-lg btn-danger" value="Regenerate" />';

               if(file_exists($jfile_name) && $_POST['Submit']!='Regenerate')
               {
               $getcon=file_get_contents($jfile_name);
               $timestamp = filemtime($jfile_name);
               $last_modified_date = date('Y-m-d h:i a', $timestamp);
               $final_staff_attendance_details=json_decode($getcon, true);
               $last_modified_str=' & Calculate on '.$last_modified_date;
               }
               else
               $allow_generate=1;

               $header_text[0]='Combined Attendance Report';
               $header_text[1]=substr($selected_cat,0,-2);
               $header_text[2]=date('F Y',strtotime($from_date_ref));
               $header_text['generated_by']='Generated by '.$a_username.' on '.date('Y-m-d h:i a', strtotime($a_user_dt)).$last_modified_str;
               callPrintHeader($header_text,'1');

     ?>
      &nbsp; &nbsp; &nbsp; <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','1','')" />
      <?PHP } ?>
     </div>
      </div>

<div id="form_details_panel">

      <?PHP
        if(($_POST['Submit']=='Generate' || $_POST['Submit']=='Regenerate') && sizeof($search_category??[])>0   && $from_date_ref && $to_date_ref)
        {


          $search_label_details='
          <script src="js/jquery.js"></script>
          <script src="assets/rgraph/RGraph.common.core.js" ></script>
          <script src="assets/rgraph/RGraph.line.js" ></script>
          <script src="assets/rgraph/RGraph.common.dynamic.js" ></script>
          <script src="assets/rgraph/RGraph.common.tooltips.js" ></script>
          <script src="assets/rgraph/RGraph.drawing.xaxis.js" ></script>
          <script src="assets/rgraph/RGraph.common.key.js" ></script>
 ';

          if($allow_generate==1)
          {

               include_once('staff_attendance.php');
               $search_input_list='';
               for($i=0;$i<sizeof($search_category??[]);$i++)
               {
               $search_category[$i]=trim($search_category[$i]);
               if($search_category[$i]!='')
               $search_input_list.= ' job_category="'.$search_category[$i].'" OR';
               }
               if($search_input_list){
               $search_input_list=substr($search_input_list,0,-2);
               $search_input_list=" AND ( $search_input_list ) ";
               }
               $from_date_ref=date('Y-m-d',strtotime($from_date_ref)); 
               $cdate=date('Y-m-d');
               if(strtotime($to_date_ref)<=strtotime($cdate))
               $to_date_ref=date('Y-m-d',strtotime($to_date_ref));
               else
               $to_date_ref=date('Y-m-d',strtotime($cdate)); 
               $from_date_str=strtotime($from_date_ref);
               $to_date_str=strtotime($to_date_ref);
               $att_from_date=$from_date_str;
               $att_to_date=$to_date_str;


         $staff_order=getstaffOrder();
         $staff_order_str="";
         if($staff_order)
         $staff_order_str=" ORDER BY FIELD(id, $staff_order)";
         $actual_attendance_status=array();
          $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$from_date_ref') $search_input_list $staff_order_str";
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
            $s_id=$row_section['id'];
            $staff_id=$row_section['staff_id'];
            $name_title=$row_section['staff_title'];
            $staff_name=$row_section['staff_name'];
            $staff_initial=$row_section['staff_initial'];
            $att_category=$row_section['att_category'];
            $late_permission=getLPTime($att_category);

              $att_current_date=date('Y-m-d',$att_from_date);
              for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
              {
                $att_current_date=date('Y-m-d',$m);
                $curWeek=getWeeks($att_current_date);
                $final_staff_attendance_details['d'][$m]['w']=$curWeek;
                $final_staff_attendance_details['d'][$m]['dt']=date('d',$m);

                $attendance_status1=getAttendance($s_id,$staff_id,$att_current_date,$late_permission);
                $attendance_status=modifiedAttendance($s_id,$staff_id,$att_current_date,$late_permission,$attendance_status1,1);

                if(strtolower($attendance_status1['s'])=='h')
                {
                  $attendance_status1['m']="h";
                  $attendance_status1['e']="h";
                }
                if($attendance_status1['m']!='h' && $attendance_status1['m'])
                {
                     if($attendance_status1['m']=='la')
                     {
                          $final_staff_attendance_details['a'][$m]['m']['la']++;
                     }
                     if($attendance_status1['m']=='pe')
                     {
                          $final_staff_attendance_details['a'][$m]['m']['Pe']++;
                     }

                     if($attendance_status1['m']=='a' || $attendance_status1['m']=='le')
                     {
                          $final_staff_attendance_details['a'][$m]['m']['a']++;
                     }
                     else if($attendance_status1['m']!='h' && $attendance_status1['m']!='a' && $attendance_status1['m']!='le')
                     {
                          $final_staff_attendance_details['a'][$m]['m']['p']++;
                     }
                }

                if($attendance_status1['e']!='h' && $attendance_status1['e'] && $attendance_status1['m']!=$attendance_status1['e'])
                {
                     if($attendance_status1['e']=='la')
                     {
                          $final_staff_attendance_details['a'][$m]['m']['la']++;
                     }
                     if($attendance_status1['e']=='pe')
                     {
                          $final_staff_attendance_details['a'][$m]['m']['Pe']++;
                     }

                     if($attendance_status1['e']=='a' || $attendance_status1['e']=='le')
                     {
                          $final_staff_attendance_details['a'][$m]['m']['a']++;
                     }
                     else if($attendance_status1['e']!='h' && $attendance_status1['e']!='a' && $attendance_status1['e']!='le')
                     {
                          $final_staff_attendance_details['a'][$m]['m']['p']++;
                     }
                }


                //////////////////////Modified Attendance/////////////////////////////


                if(strtolower($attendance_status['s'])=='h')
                {
                  $attendance_status['m']="h";
                  $attendance_status['e']="h";
                }

                if($attendance_status['m']!='h')
                $final_staff_attendance_details['total'][$m]+=0.5;
                if($attendance_status['e']!='h')
                $final_staff_attendance_details['total'][$m]+=0.5;

                if($attendance_status['m']!='h' && $attendance_status['m'])
                {
                     if($attendance_status['m']=='la')
                     {
                          $final_staff_attendance_details['d'][$m]['m']['la']++;
                          $final_staff_attendance_details['w'][$curWeek]['m']['la']++;
                     }
                     if($attendance_status['m']=='pe')
                     {
                          $final_staff_attendance_details['d'][$m]['m']['Pe']++;
                          $final_staff_attendance_details['w'][$curWeek]['m']['Pe']++;
                     }

                     if($attendance_status['m']=='a' || $attendance_status['m']=='le')
                     {
                          $final_staff_attendance_details['d'][$m]['m']['a']++;
                          $final_staff_attendance_details['w'][$curWeek]['m']['a']++;
                     }
                     else if($attendance_status['m']!='h' && $attendance_status['m']!='a' && $attendance_status['m']!='le')
                     {
                          $final_staff_attendance_details['d'][$m]['m']['p']++;
                          $final_staff_attendance_details['w'][$curWeek]['m']['p']++;
                     }
                }

                if($attendance_status['e']!='h' && $attendance_status['e'] && $attendance_status['m']!=$attendance_status['e'])
                {
                     if($attendance_status['e']=='la')
                     {
                          $final_staff_attendance_details['d'][$m]['m']['la']++;
                          $final_staff_attendance_details['w'][$curWeek]['m']['la']++;
                     }
                     if($attendance_status['e']=='pe')
                     {
                          $final_staff_attendance_details['d'][$m]['m']['Pe']++;
                          $final_staff_attendance_details['w'][$curWeek]['m']['Pe']++;
                     }

                     if($attendance_status['e']=='a' || $attendance_status['e']=='le')
                     {
                          $final_staff_attendance_details['d'][$m]['m']['a']++;
                          $final_staff_attendance_details['w'][$curWeek]['m']['a']++;
                     }
                     else if($attendance_status['e']!='h' && $attendance_status['e']!='a' && $attendance_status['e']!='le')
                     {
                          $final_staff_attendance_details['d'][$m]['m']['p']++;
                          $final_staff_attendance_details['w'][$curWeek]['m']['p']++;
                     }
                }
              }
            $counter++;
          }


          $json=json_encode($final_staff_attendance_details);
          // file_put_contents($jfile_name, utf8_encode($json));
          file_put_contents($jfile_name, $json);
          }


          if(sizeof($final_staff_attendance_details??[])>0){

          echo $search_label_details;

         $final_label_att_details=array();
         $final_att_details=array();

         $ymax_val=array();
         $xmax_val=(35*sizeof($final_staff_attendance_details['d']??[]))+100;
         ///////////////////////////Daily Calculation////////////////////////////////////
         foreach($final_staff_attendance_details['d'] as $curDate => $curDate_details)
         {
          if($final_staff_attendance_details['total'][$curDate]>0){
         $final_label_att_details['xaxis']['d'].="'".$curDate_details['dt']."',";
         $cweek=$curDate_details['w'];
         $final_label_att_details['week'][$cweek]++;

         $actual_present=($final_staff_attendance_details['a'][$curDate]['m']['p']+0);
         $actual_leave=($final_staff_attendance_details['a'][$curDate]['m']['a']+0);
         $actual_late=($final_staff_attendance_details['a'][$curDate]['m']['la']+0);
         $actual_permission=($final_staff_attendance_details['a'][$curDate]['m']['Pe']+0);


         //$final_att_details['present']['a'].=($actual_present).",";
         $final_att_details['leave']['a'].=($actual_leave).",";
         $final_att_details['late']['a'].=($actual_late).",";
         $final_att_details['permission']['a'].=($actual_permission).",";


         //$final_att_details['present']['d'].=($curDate_details['m']['p']+0).",";
         $final_att_details['leave']['d'].=($curDate_details['m']['a']+0).",";
         $final_att_details['late']['d'].=($curDate_details['m']['la']+0).",";
         $final_att_details['permission']['d'].=($curDate_details['m']['Pe']+0).",";


         //$final_att_details['present']['tot']+=($curDate_details['m']['p']+0);
         $final_att_details['leave']['tot']+=($curDate_details['m']['a']+0);
         $final_att_details['late']['tot']+=($curDate_details['m']['la']+0);
         $final_att_details['permission']['tot']+=($curDate_details['m']['Pe']+0);


         //$final_att_details['present']['atot']+=$actual_present;
         $final_att_details['leave']['atot']+=$actual_leave;
         $final_att_details['late']['atot']+=$actual_late;
         $final_att_details['permission']['atot']+=$actual_permission;


         //$final_att_details['present']['atp'].=($actual_present+0).",";
         $final_att_details['leave']['atp'].="'".($actual_leave+0)." | ".date('D',$curDate)."',";
         $final_att_details['late']['atp'].="'".($actual_late+0)." | ".date('D',$curDate)."',";
         $final_att_details['permission']['atp'].="'".($actual_permission+0)." | ".date('D',$curDate)."',";


         //$final_att_details['present']['tp'].=($curDate_details['m']['p']+0).",";
         $final_att_details['leave']['tp'].="'".($curDate_details['m']['a']+0)." | ".date('D',$curDate)."',";
         $final_att_details['late']['tp'].="'".($curDate_details['m']['la']+0)." | ".date('D',$curDate)."',";
         $final_att_details['permission']['tp'].="'".($curDate_details['m']['Pe']+0)." | ".date('D',$curDate)."',";


         if(($curDate_details['m']['p']+0)>$ymax_val['present'])
         $ymax_val['present']=($curDate_details['m']['p']+0);

         if(($curDate_details['m']['a']+0)>$ymax_val['leave'])
         $ymax_val['leave']=($curDate_details['m']['a']+0);
         if(($curDate_details['m']['la']+0)>$ymax_val['late'])
         $ymax_val['late']=($curDate_details['m']['la']+0);
         if(($curDate_details['m']['Pe']+0)>$ymax_val['permission'])
         $ymax_val['permission']=($curDate_details['m']['Pe']+0);

         if(($actual_present+0)>$ymax_val['present'])
         $ymax_val['present']=($actual_present+0);

         if(($actual_leave)>$ymax_val['leave'])
         $ymax_val['leave']=($actual_leave);
         if(($actual_late)>$ymax_val['late'])
         $ymax_val['late']=($actual_late);
         if(($actual_permission)>$ymax_val['permission'])
         $ymax_val['permission']=($actual_permission);

         }
         }

         ///////////////////////////Weekly Calculation////////////////////////////////////
         foreach($final_label_att_details['week'] as $curWeek => $cweek_temp)
         {
         $final_label_att_details['xaxis']['w'].="'Week ".$curWeek."',";
         $tdays=$final_label_att_details['week'][$curWeek];
         $w_present=0;
         $w_leave=0;
         $w_late=0;
         $w_permission=0;
         if($tdays>0)
         {
         $w_present=round((($final_staff_attendance_details['w'][$curWeek]['m']['p']+0)/$tdays),1);
         $w_leave=round((($final_staff_attendance_details['w'][$curWeek]['m']['a']+0)/$tdays),1);
         $w_late=round((($final_staff_attendance_details['w'][$curWeek]['m']['la']+0)/$tdays),1);
         $w_permission=round((($final_staff_attendance_details['w'][$curWeek]['m']['Pe']+0)/$tdays),1);
         }
         //$final_att_details['w_present'].=($w_present).",";
         $final_att_details['leave']['w'].=($w_leave).",";
         $final_att_details['late']['w'].=($w_late).",";
         $final_att_details['permission']['w'].=($w_permission).",";
         }

         ///////////////////////////Chart Label////////////////////////////////////

         $final_att_details['leave']['t']="Leave";
         $final_att_details['late']['t']="Late";
         $final_att_details['permission']['t']="Permission";
         $theight=max(($ymax_val['leave']+100),($ymax_val['late']+100),($ymax_val['permission']+100),250);


         ///////////////////////////Daily Points////////////////////////////////////
         foreach($final_att_details as $att_type => $att_temp)
         {
         $label_1=substr($final_label_att_details['xaxis']['d'],0,-1);
         $label_2=substr($final_label_att_details['xaxis']['w'],0,-1);
         $label_1=substr($final_label_att_details['xaxis']['d'],0,-1);

         $chart_val1=substr($final_att_details[$att_type]['d'],0,-1);
         $chart_val2=substr($final_att_details[$att_type]['a'],0,-1);
         $chart_tp=substr($final_att_details[$att_type]['tp'],0,-1);
         $chart_atp=substr($final_att_details[$att_type]['atp'],0,-1);

         if($label_1 && $label_2)
         {
         echo "<h2 style='font-size:28px; padding:30px 30px 10px; '> ".$final_att_details[$att_type]['t']." </h2>

         <canvas id='c_$att_type' width='$xmax_val' height='".($theight)."'>[No canvas support]</canvas>

         <p style='font-size:18px; padding-left:30px;'>Total ".$final_att_details[$att_type]['t'].": A - ".($final_att_details[$att_type]['atot']+0).", M - ".($final_att_details[$att_type]['tot']+0)." </p>


         <script>
          $(document).ready(function ()
                 {


         		    var data_$att_type=[$chart_val2];
         			var datas_$att_type=[$chart_val1];



         			var line_$att_type = new RGraph.Line('c_$att_type', data_$att_type, datas_$att_type)
                      //   .set('ymax', 38)
                      //   .set('xmax', 625)
                         .set('key', ['Actual','Modified'])
         			    .set('background.grid.autofit.numvlines',  ".(sizeof($final_staff_attendance_details['d']??[])+0).")
                         .set('colors', ['rgba(0,172,222,1)','rgba(246,0,145,0.4)'])
                         .set('labels', [$label_1])
                         .set('tooltips', [$chart_atp],[$chart_tp])
                         //.set('xaxispos', 'center')
                         .set('linewidth',[3,6])
                         .set('gutter.bottom', 30)
                         .set('tickmarks', ['circle','square'])
         		.set('smallxticks', 8)
         		.set('smallyticks', 5)
         		.set('hmargin',10)
         		.set('key.position', 'gutter')
                         .set('key.position.gutter.boxed', false)
                         .set('key.position.x', ".($xmax_val-170).")
                         .set('key.position.y', 30)
                         .draw();





         			var lines_$att_type = new RGraph.Drawing.XAxis('c_$att_type', [])
                         .set('colors', ['black'])
                         .set('linewidth', 1)
                         .set('ymax', ".($ymax_val[$att_type]+10).")
                         .set('labels', [$label_2])
         		.set('hmargin',20)
         		.set('smallxticks', 10)
                         .draw();
         		});
         </script>";
         }
         }
         echo "<p>".$header_text['generated_by']."</p>";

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
$(function(){
$('#search_category').change(function(){}).multipleSelect({ });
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
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  , endDate: "<?PHP echo date('d-m-Y') ?>" });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0 , endDate: "<?PHP echo date('d-m-Y') ?>"   });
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
