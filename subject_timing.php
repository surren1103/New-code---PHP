<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $course_name_ref=$_POST['course_name'];
  $semester_name_ref=$_POST['semester_name'];
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'View','Successful',$course_name_ref.','.$semester_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);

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


    <div class="col-sm-3">

      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
      <div class="col-sm-12">
      <div class="form">

        <div class="form-group ">
        <label  class="control-label col-sm-12">
        Course & Academic year
        </label>
        <div class="col-sm-12">
          <select name="course_name" id="course_name" class="form-control"   onchange="this.form.submit()">
     <option value="">--Select Course--</option>
     <?PHP
     $ref_course_id='';
     $ref_academic_year='';
     $ref_course_name='';
     $ref_degree_name='';
     $ref_academic_batch='';

      $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);

        while(($row_section=mysqli_fetch_array($result_section))!=false)
        {
                $c_id=$row_section['id'];
                $course_name=$row_section['course_name'];
                $full_part_time=$row_section['full_part_time'];
                $degree_name=$row_section['degree_name'];
                $degree_short_name=$row_section['degree_short_name'];
                $department_name=$row_section['department_name'];
                $department_short_name=$row_section['department_short_name'];
                $year_of_start=$row_section['year_of_start'];
                $course_duration=$row_section['course_duration'];

                $degree_name=stripslashes($degree_name);
                $course_duration=stripslashes($course_duration);
                $department_name=stripslashes($department_name);
                $full_part_time=stripslashes($full_part_time);

                if(trim($department_name)!='' && trim($department_name)!='-')
                $department_name=' - '.$department_name;
                else
                $department_name='';
                 if($full_part_time=='Full Time')
                $full_part_time='FT';
                else
                $full_part_time='PT';
               if($year_of_start<ATT_EOS)
               $year_of_start=ATT_EOS;
                 
                 echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Regular">'; 
                 
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['regular']);
                $a_year_1=$a_year_temp1[0];
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=($i+1).'-'.($i+2); 
                    if($course_name_ref==$c_id.'___'.$ac_year.'___regular')
                    {
                    $ref_course_id=$c_id;
                    $ref_academic_year=$ac_year;
                    $ref_course_name=$course_name;
                    $ref_academic_batch='regular';
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' | Regular</option>';
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                }
                 
            echo '</optgroup>';
                 
                 if($academic_year_array[$course_name]['additional']){
                     echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Additional">';  
                    $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
                    $a_year_1=$a_year_temp1[0];
                    for($i=$a_year_1;$i>=$year_of_start;$i--)
                    {
                        $ac_year=$i.'-'.($i+1); 
                        if($course_name_ref==$c_id.'___'.$ac_year.'___additional')
                        {
                        $ref_course_id=$c_id;
                        $ref_academic_year=$ac_year;
                        $ref_course_name=$course_name;
                        $ref_academic_batch='additional';
                        echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' | Additional</option>';
                        }
                        else
                        echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                    }
                 }

            echo '</optgroup>';
               }
         ?>
       </select>
        </div>
        </div>

        <?PHP
        if($ref_academic_year!='' && $ref_course_id!='')
        {
        ?>
        <div class="form-group ">
            <label   class="control-label col-sm-3">Year<span class="text-danger" >*</span></label>
            <div class="col-sm-8">
              <?PHP

            $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
            $row_section=mysqli_fetch_array($result_section);
            $c_id=$row_section['id'];
            $total_semester=$row_section['total_semester'];
            for($i=1;$i<=$total_semester;$i++)
            {
            if($semester_name_ref==$i || $semester_name_ref=='')
            {
              $semester_name_ref=$i;
              echo '<label><input name="semester_name" type="radio" id="semester_name"   value="'.$i.'"  checked> '.$i.' &nbsp; </label>';
            }
            else
            echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" > '.$i.' &nbsp; </label>';
            }

             ?>

            </div>
        </div>

      <div class="form-group ">
        <label  class="control-label col-sm-3">
        </label>
        <div class="col-sm-8"> <input type="submit" name="Submit" value="Go"   class="btn btn-danger"  />
        </div>
      </div>
 <?PHP } ?>
      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" >

        <?PHP

        if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $semester_name_ref!='' && $ref_academic_batch!='')
        {
          $a_year_temp=$ref_academic_year;
          $course_name=$ref_course_name;
          $degree_name=$ref_course_id;
          $semester_name=$semester_name_ref;
          $academic_type=$ref_academic_batch;

          $subject_category_array=array();
          $subject_subcat_array=array();


          $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(p_days), period_no, from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no!="Break" AND course_name="'.$course_name.'" AND academic_year="'.$semester_name.'" AND academic_type="'.$academic_type.'"   ORDER BY  period_no+0 ASC');
          $period_details=array();
          while(($row_period=mysqli_fetch_array($sql_period))!=false)
          {
              $p_days=$row_period[0];
              $period_no=$row_period[1];
              $from_time=$row_period[2];
              $to_time=$row_period[3];
              $ftsplit=explode(':',$from_time);
              $ttsplit=explode(':',$to_time);
              $from_time_ref=($ftsplit[0]*60)+$ftsplit[1];
              $to_time_ref=($ttsplit[0]*60)+$ttsplit[1];
              $p_days=strtolower($p_days);
              $period_details[$p_days][$period_no]=$to_time_ref-$from_time_ref;
          }

          $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Category' ORDER BY category_order ASC");
          while(($row_dept=mysqli_fetch_array($result_dept))!=false)
          {
          $r_department_name=$row_dept['category_name'];
          $r_id=$row_dept['id'];
          $r_department_name=stripslashes($r_department_name);
          $subject_category_array[$r_id]=$r_department_name;
          }


          $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
          while(($row_dept=mysqli_fetch_array($result_dept))!=false)
          {
          $r_department_name=$row_dept['category_name'];
          $r_id=$row_dept['id'];
          $r_department_name=stripslashes($r_department_name);
          $subject_subcat_array[$r_id]=$r_department_name;
          }
          $remove_string=array(' ',',','-','_','(', ')', '[', ']');


$sql_sub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.from_date FROM timetable_tb_new AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id WHERE A.del=1 AND A.academic_year='$a_year_temp' AND A.course_id='$degree_name' AND A.current_year='$semester_name' AND A.academic_type='$academic_type' AND A.from_date!='0000-00-00' AND B.del=1 ORDER BY A.from_date ASC LIMIT 0,1"));
$form_date_ref=$sql_sub[0];

$sql_sub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.to_date FROM timetable_tb_new AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id WHERE A.del=1 AND A.academic_year='$a_year_temp' AND A.course_id='$degree_name' AND A.current_year='$semester_name' AND A.academic_type='$academic_type' AND A.to_date!='0000-00-00' AND B.del=1 ORDER BY A.to_date DESC LIMIT 0,1"));
$to_date_ref=$sql_sub[0];
  $from_date_range=$to_date_range='';
  if($form_date_ref=='' || $form_date_ref=='0000-00-00')
  $form_date_ref='';
  else
  $from_date_range=date('d-m-Y',strtotime($form_date_ref));
  if($to_date_ref=='' || $to_date_ref=='0000-00-00')
  $to_date_ref='';
  else
  $to_date_range=date('d-m-Y',strtotime($to_date_ref));

          $sql_sub="SELECT * FROM basic_setup_subject_tb WHERE del=1 AND academic_year='$a_year_temp' AND course_id='$degree_name' AND semester_no='$semester_name' ORDER BY subject_order ASC";
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
          if(mysqli_num_rows($result_sub)>0)
          {
            $final_result='<div>
                   <table border="0" cellpadding="0" cellspacing="0" width="100%" class="table">

                           <tr>
                  <td height="35" ><strong>Course</strong></td>
                      <td nowrap width="70%">'.convertNYear($semester_name_ref,$course_name).' year | '.$ref_degree_name.'</td>
                   </tr>
                   <tr>
                      <td height="35"  width="10%" nowrap><strong>Academic Year</strong> </td>
                      <td >'.$a_year_temp.'</td>

                    </tr>
                    <tr>
                       <td height="35"  width="10%" nowrap><strong>Date</strong> </td>
                       <td >'.$from_date_range.' to '.$to_date_range.'</td>

                     </tr></table>


                      <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" style="margin:0px;">
                      <thead>
                      <tr bgcolor="#F4F4F4">
                      <th width="10%" nowrap="nowrap" height="30" rowspan="2"># </th>
                      <th width="30%" nowrap="nowrap" rowspan="2">Subject Name </th>
                      <th width="15%" nowrap="nowrap" align="middle" colspan="2">Lecture Hours </th>
                      <th width="15%" nowrap="nowrap" colspan="2">Practical Hours</th>
                      <th width="15%" nowrap="nowrap" colspan="2">Clinical Hours</th>
                      <th width="15%" nowrap="nowrap" rowspan="2">Total Hours</th>
                      </tr>
                      <tr bgcolor="#f4f4f4">
                      <th width="10%" nowrap="nowrap" >Req. </th>
                      <th width="10%" nowrap="nowrap" >Actual</th>
                      <th width="10%" nowrap="nowrap" >Req. </th>
                      <th width="10%" nowrap="nowrap" >Actual</th>
                      <th width="10%" nowrap="nowrap" >Req. </th>
                      <th width="10%" nowrap="nowrap" >Actual</th>
                      </tr>
                      </thead><tbody> ';
            if($form_date_ref &&  $to_date_ref ){
              $str_f_date=strtotime($form_date_ref);
              $str_t_date=strtotime($to_date_ref);
              $cur_date=date('Y-m-d',$str_f_date);
              $academic_attendance=array();
              for($m=$str_f_date;$m<=$str_t_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
              {
                $cur_date=date('Y-m-d',$m);
                $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, academic_events, course_type FROM  academic_calender_tb where  academic_date='$cur_date'   AND del=1"));
                $academic_events =$row_academic_aca['academic_events']; 
                $academic_class_list=$row_academic_aca['course_type'];
                $academic_class_array=explode(',,,',$academic_class_list);
                $class_contain=0;
                if($academic_class_list=='' || in_array($course_name,$academic_class_array)==true)
                $class_contain=1;
                  
                  
                $academic_events=strtolower(substr($academic_events,0,7));
                if( ($academic_events=='working' && $class_contain==1) || 
                    ($academic_events=='holiday' && $class_contain==0) || $row_academic_aca['id']=='')
                {
                  $academic_attendance[]=$m;
                }
              }

            $counter=1;
            $total_hours=array();
            while(($row_section=mysqli_fetch_array($result_sub))!=false)
            {
                $s_id=$row_section['id'];
                $subject_id=$row_section['subject_id'];
                $a_subject_name=$row_section['subject_name'];
          			$a_subject_category=$row_section['subject_category'];
                $a_subject_name=stripslashes($a_subject_name);
                $sql_tsub="SELECT * FROM basic_subject_tt_tb WHERE del=1 AND rid='$s_id'  ORDER BY id ASC";
                $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
                $total_row=mysqli_num_rows($result_tsub);
                if($total_row>0)
                {
                  $scount=1;
                  $subject_wise_array=array();
                  $subject_hrs_array=array();
                  $subject_name_array=array();
                  $subject_id_array=array();
                  while(($row_tsection=mysqli_fetch_array($result_tsub))!=false)
                  {
                      $t_s_id=$row_tsection['id'];
                      $t_a_subject_category=$row_tsection['subject_category'];
                      $t_subject_id=$row_tsection['subject_id'];
                      $t_a_subject_name=$row_tsection['subject_name'];
                			$t_a_department=$row_tsection['department'];
                			$t_s_batch=$row_tsection['s_batch'];
                			$t_room_no=$row_tsection['room_no'];
                			$t_req_hrs=$row_tsection['req_hours'];
                      $t_subject_id=stripslashes($t_subject_id);
                      $t_a_subject_name=stripslashes($t_a_subject_name);
                      $t_a_sname=strtolower(str_replace($remove_string,'',$t_a_subject_name));
                      if($t_a_sname=='')
                      $t_a_sname='tmp';
                      $cat_name=strtolower($subject_subcat_array[$t_a_subject_category]);
                      $subject_wise_array[$cat_name][$t_a_sname]=$t_s_id;
                      $subject_name_array[$t_a_sname]=$t_a_subject_name;
                      $subject_hrs_array[$cat_name][$t_a_sname]=$t_req_hrs;
                      $subject_id_array[$t_s_id]=$row_tsection;
                   }




                   if(sizeof($subject_wise_array['lecture'])>1 || sizeof($subject_wise_array['clinical'])>1 || sizeof($subject_wise_array['lab'])>1)
                  {

                      $final_result.='<tr>
                      <td height="30">'.$counter.'</td>
                      <td><strong>'.$a_subject_name.'</strong></td>
                      <td> </td>
                      <td> </td>
                      <td> </td>
                      <td> </td>
                      <td> </td>
                      <td> </td>
                      <td> </td>
                      </tr>';
                      foreach($subject_name_array as $sub_id => $sub_name)
                      {
                        $lecture_total=$clinical_total=$lab_total=$total_time='';
                        $lecture_sub_id=$subject_wise_array['lecture'][$sub_id];
                    //    $lec_hrs=$subject_wise_array['lecture']['req'];
                        $clinical_sub_id=$subject_wise_array['clinical'][$sub_id];
                        $lab_sub_id=$subject_wise_array['lab'][$sub_id];
                        if($lecture_sub_id)
                        $lecture_total=getHours($a_year_temp,$course_name,$degree_name,$semester_name,$academic_type,$lecture_sub_id,$academic_attendance,$period_details,$form_date_ref,$to_date_ref);
                        if($clinical_sub_id)
                        $clinical_total=getHours($a_year_temp,$course_name,$degree_name,$semester_name,$academic_type,$clinical_sub_id,$academic_attendance,$period_details,$form_date_ref,$to_date_ref);
                        if($lab_sub_id)
                        $lab_total=getHours($a_year_temp,$course_name,$degree_name,$semester_name,$academic_type,$lab_sub_id,$academic_attendance,$period_details,$form_date_ref,$to_date_ref);

                        $total_time=$lecture_total+$lab_total+$clinical_total+0;
                        $total_hours['lec']+=$lecture_total;
                        $total_hours['lab']+=$lab_total;
                        $total_hours['cli']+=$clinical_total;
                        $total_hours['tot']+=$total_time;

                        $final_result.='<tr>
                        <td height="30"> </td>
                        <td>'.$sub_name.'</td>
                        <td>'.$s.'</td>
                        <td align="right">'.($lecture_total?m_to_h($lecture_total):'').'</td>
                        <td>'.$s.'</td>
                        <td align="right">'.($lab_total?m_to_h($lab_total):'').'</td>
                        <td>'.$s.'</td>
                        <td align="right">'.($clinical_total?m_to_h($clinical_total):'').'</td>
                        <td align="right">'.($total_time?m_to_h($total_time):'').'</td>
                        </tr>';
                      }
                  }
                  else {
                    $lecture_total=$clinical_total=$lab_total=$total_time='';
                    
                  
                    foreach($subject_name_array as $sub_id => $sub_name)
                    {
                       
                      $lecture_sub_id=$subject_wise_array['lecture'][$sub_id];
                      $lec_hrs=$subject_hrs_array['lecture'][$sub_id];
                      
                      $clinical_sub_id=$subject_wise_array['clinical'][$sub_id];
                      $clin_hrs=$subject_hrs_array['clinical'][$sub_id];
                      $lab_sub_id=$subject_wise_array['lab'][$sub_id];
                      $lab_hrs=$subject_hrs_array['lab'][$sub_id];

                      if($lecture_sub_id)
                      $lecture_total=getHours($a_year_temp,$course_name,$degree_name,$semester_name,$academic_type,$lecture_sub_id,$academic_attendance,$period_details,$form_date_ref,$to_date_ref);
                      if($clinical_sub_id)
                      $clinical_total=getHours($a_year_temp,$course_name,$degree_name,$semester_name,$academic_type,$clinical_sub_id,$academic_attendance,$period_details,$form_date_ref,$to_date_ref)/8;
                      if($lab_sub_id)
                      $lab_total=getHours($a_year_temp,$course_name,$degree_name,$semester_name,$academic_type,$lab_sub_id,$academic_attendance,$period_details,$form_date_ref,$to_date_ref);

                      $total_time=$lecture_total+$lab_total+$clinical_total;

                      $total_time=$lecture_total+$lab_total+$clinical_total+0;
                      $total_hours['lec']+=$lecture_total;
                      $total_hours['lab']+=$lab_total;
                      $total_hours['cli']+=$clinical_total;
                      $total_hours['tot']+=$total_time;
                      $total_req_lechours+=$lec_hrs;
                      $total_req_labhours+=$lab_hrs;
                      $total_req_clihours+=$clin_hrs;
                    }

                    $final_result.='<tr>
                    <td height="30">'.$counter.'</td>
                    <td>'.$a_subject_name.'</td>
                    <td align="center" >'.$lec_hrs.'</td>
                    <td align="center" >'.($lecture_total?m_to_h($lecture_total):'').'</td>
                    <td align="center" >'.$lab_hrs.'</td>
                    <td align="center" >'.($lab_total?m_to_h($lab_total):'').'</td>
                    <td align="center" >'.$clin_hrs.'</td>
                    <td align="center" >'.($clinical_total?m_to_h($clinical_total):'').'</td>
                    <td align="center" >'.($total_time?m_to_h($total_time):'').'</td>
                    </tr>';
                  }


                  $counter++;
                }

            }

            $final_result.='<tr>
            <td height="30"> </td>
            <td>Total</td>
            <td>'.$total_req_lechours.'</td>
            <td align="right">'.($total_hours['lec']?m_to_h($total_hours['lec']):'').'</td>
            <td>'.$total_req_labhours.'</td>
            <td align="right">'.($total_hours['lab']?m_to_h($total_hours['lab']):'').'</td>
            <td>'.$total_req_clihours.'</td>
            <td align="right">'.($total_hours['cli']?m_to_h($total_hours['cli']):'').'</td>
            <td align="right">'.($total_hours['tot']?m_to_h($total_hours['tot']):'').'</td>
            </tr>';
            }
            $final_result.='</tbody></table> </div>';

        }
      }

        ?>


          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="panel-body">
          <div class="col-sm-12">
          <div class="form">
             <div class="form-group ">
                 <?PHP if($final_result){ ?>
                   <div class="col-sm-12 padding-tb15  text-right">
                           <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','1','')" />
               </div> <?PHP }
                           else{ ?>
                             <div class="col-sm-12 padding-tb15  text-danger"></div>
                        <?PHP  } ?>
             </div>


           <?PHP $att_header=array();
           $att_header[0]='Subject List';
           callPrintHeader($att_header,'1');
  ?>

             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP echo $final_result ?>
            </div>
            </div>
            </div>
                </div>
          </div>
    </div>
          </section>
          </div></div>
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
  function getHours($a_year_temp, $course_name, $degree_name, $semester_name, $academic_type, $subject_id, $academic_attendance, $period_details,$form_date_ref,$to_date_ref)
  {
    $total_minutes=0;
    $sql_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT t_day, period, from_date, to_date FROM timetable_tb_new WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' AND subject_id='$subject_id' AND t_day!='' AND period!=''");
    while(($row_tsection=mysqli_fetch_array($sql_tsub))!=false)
    {
      $t_day=$row_tsection[0];
      $t_period=$row_tsection[1];
      $from_date=$row_tsection[2];
      $to_date=$row_tsection[3];

      if($from_date=='' || $from_date=='0000-00-00')
      $from_date=$from_date_ref;
      if($to_date=='' || $to_date=='0000-00-00')
      $to_date=$to_date_ref;
      $t_day=strtolower($t_day);
      $str_f_date=strtotime($from_date);
      $str_t_date=strtotime($to_date);
      $cur_date=date('Y-m-d',$str_f_date);
      for($m=$str_f_date;$m<=$str_t_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
      {
        $cur_date=date('Y-m-d',$m);
        $day=strtolower(date('l',$m));
        if($t_day==$day && in_array($m,$academic_attendance)==true)
        {
          $total_minutes+=$period_details[$t_day][$t_period];
        }
      }

    }
    return $total_minutes;
  }

  function m_to_h($time)
  {
    $hrs=str_pad(floor($time/60),2,'0',STR_PAD_LEFT);
    $min=str_pad(($time%60),2,'0',STR_PAD_LEFT);
    return $hrs.":".$min;
  }

  ?>
  <?PHP   echo $basic_js_details_array['basic']; ?>


  </body>
</html>
