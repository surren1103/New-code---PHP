<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic']; ?>
    <style>
    .shide{ display:none; }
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
			   <!-- Popup message-->



             <?PHP
             $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             $row_stu=mysqli_fetch_array($result_search);
             $u_sid=$row_stu['id'];
             $u_admission_no=$row_stu['admission_no'];
             $u_course_id=$row_stu['course_id'];
             $u_uregister_no=$row_stu['uregister_no'];
             $u_register_no=$row_stu['register_no'];
             $u_student_name=$row_stu['student_name'];
             $u_student_initial=$row_stu['student_initial'];
             $u_student_ac_year=$row_stu['academic_year'];

             $sql_course='SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="'.$u_course_id.'" ';
             $result_course=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
             $row_course=mysqli_fetch_array($result_course);
             $bs_course_name=$row_course['course_name'];
             $bs_degree_name=$row_course['degree_name'];
             $bs_department_name=$row_course['department_name'];
             $bs_course_duration=$row_course['course_duration'];
             $bs_degree_name=stripslashes($bs_degree_name).(trim($bs_department_name)?" - ".stripslashes($bs_department_name):"");
             $ua_current_year='';
             $ua_academic_type='';
             $ua_academic_year='';
             
             
             $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
             $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
             $row_c_academic=mysqli_fetch_array($result_c_academic);
             $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
             $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
             $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
             $temp_acayear=$academic_year_array[$bs_course_name]['regular'];
             
             
             
             

             if($bs_course_name=='U.G')
             {
                 $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND current_year='$bs_course_duration' AND course_id='$u_course_id'");
               $row_ac=mysqli_fetch_array($sql_ac);
               $ua_id =$row_ac['id'];
               $ua_current_year=$row_ac['current_year'];
               $ua_academic_type=$row_ac['academic_batch'];
               $ua_academic_year=$row_ac['academic_year'];
               
               
               if($ua_current_year)
               {
               $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ua_academic_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
               
                $ref_student_batch=$sql_batch[0];
                $ref_academic_year=$ua_academic_year;
                $ref_course_name=$bs_course_name;
                $ref_course_id=$u_course_id;
                $semester_name_ref=$ua_current_year;
                $ref_academic_type=$ua_academic_type;
               }

             }
             ////////////////////////////For Regular Student/////////////////
             if($ua_current_year=='' || $semester_name_ref=='5'  ) //|| $semester_name_ref=='5' added by Nirmal on 14-12-2023 for 2022-2023 4th year
             {
             $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
             $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
             $row_c_academic=mysqli_fetch_array($result_c_academic);
             $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
             $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
             $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
                
$temp_acyear=$academic_year_array[$bs_course_name]['regular'];
if($temp_acyear=='2022-2023')  { 
$a_year_temp1=explode('-',$academic_year_array[$bs_course_name]['regular']);
    $a_year_1=$a_year_temp1[0];
    $a_year_2=$a_year_temp1[1];
    //$ac_year=($a_year_1+1).'-'.($a_year_2+1);
    $ac_year=($a_year_1).'-'.($a_year_2);
    
    $ac_year1=($a_year_1+1).'-'.($a_year_2+1);
}
else  
    $ac_year=$academic_year_array[$bs_course_name]['regular'];

             $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
             $ac_year_string1=" AND academic_year='$ac_year1' AND academic_batch='regular' ";
             //echo $ac_year_string;
             if($bs_course_name=='U.G' && $u_student_ac_year!='2023-2024' ){

              $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
             }
             elseif($bs_course_name=='U.G' && $u_student_ac_year=='2024-2025' ){
               
              $ac_year_string=" AND ((academic_year='$ac_year1' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
             }
///echo "%^%^%".$u_sid."--".$ac_year."--".$u_course_id;
             $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC ");
             

             $row_ac=mysqli_fetch_array($sql_ac);
             $ua_id =$row_ac['id'];
             $ua_current_year=$row_ac['current_year'];
             $ua_academic_type=$row_ac['academic_type'];
             $ua_academic_batch=$row_ac['academic_batch'];
             $ac_year=$row_ac['academic_year'];
               
////echo "%^%^%".$u_sid."--".$ac_year."--".$ua_current_year;
             $ref_academic_year=$ac_year;
             $ref_course_name=$bs_course_name;
             $ref_course_id=$u_course_id;
             $semester_name_ref=$ua_current_year;
             $ref_academic_type=$ua_academic_batch;
             if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $semester_name_ref!='')
             {


               $a_year_temp=$ref_academic_year;
               $course_name=$ref_course_name;
               $degree_name=$ref_course_id;
               $semester_name=$semester_name_ref;
               $academic_type=$ref_academic_type;
               $tt_from_ref=strtotime(date('Y-m-d'));
               $tt_to_ref=strtotime(date('Y-m-d',strtotime('+15 days')));



//                 /////////// temp for 2023-2024 ////////////
// if($ac_year!='2023-2024'){
//  if($semester_name==2)
//  {
//  $a_year_temp='2022-2023';
//  //$semester_name='1';
//  $semester_name='2';
//  $ref_semester_no='2';
//  }
//  if($semester_name=='3')
//  {
//  $a_year_temp='2022-2023';
//  $semester_name='3';
//  $ref_semester_no='3';
//  }
//  if($semester_name=='4')
//  {
//  $a_year_temp='2022-2023';
//  $semester_name='4';
//  $ref_semester_no='4';
//  }
// }
// elseif($ac_year=='2024-2025')
//  if($semester_name==2)
//  {
//  $a_year_temp='2024-2025';
//  //$semester_name='1';
//  $semester_name='2';
//  $ref_semester_no='2';
//  }

 // //////end///////


               $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
           // echo 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1';
             
               $student_batch=$sql_batch[0];
//echo "&&^&^".$student_batch;
               $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
               $total_batch_ref=1;
               if($sql_batch[0]>0)
               $total_batch_ref=$sql_batch[0];


               $sub_batch=array();
               $bch_str='A';
               for($bch=1;$bch<=$total_batch_ref;$bch++)
               $sub_batch[$bch]=$bch_str++;

               ?>
                    <section class="panel">
                    <header class="panel-heading">
                    Time Table

                    </header>

                    <div class="panel-body" id="form_details_panel">
                    <div class="form">





                    <div class="form-group ">
                    <div class="col-sm-12">
                      <?PHP




                     include("timetable.php");
                     $fresult=getTimeTable($course_name, $semester_name,$academic_type);
                     $max_period=$fresult['max'];
                     $first_day=$fresult['first'];
                     $final_period_array=$fresult['time'];


                     $subject_subcat_array=array();
                     $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
                     while(($row_dept=mysqli_fetch_array($result_dept))!=false)
                     {
                     $r_department_name=$row_dept['category_name'];
                     $r_id=$row_dept['id'];
                     $r_department_name=stripslashes($r_department_name);
                     $subject_subcat_array[$r_id]=$r_department_name;
                     }


                     $department_array=array();
                     $sql_dept="SELECT * FROM  staff_dept_master WHERE del=1  ORDER BY d_order ASC";
                     $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
                     while(($row_dept=mysqli_fetch_array($result_dept))!=false)
                     {
                     $r_department_name=$row_dept['name'];
                     $r_id=$row_dept['id'];
                     $r_department_name=stripslashes($r_department_name);
                     $department_array[$r_id]=$r_department_name;
                     }


                     $subject_list_array=array();
                     $dept_list_string='';
                     $subject_list_string='';
                     $subject_list_string1='';
                     $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$a_year_temp' AND A.course_id='$degree_name' AND A.semester_no='$semester_name' AND B.del=1 ORDER BY A.subject_order ASC";
//echo $sql_sub;
                     $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
                     while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
                     {
                         $subject_id=$row_tsection[0];
                         $subject_name=$row_tsection[1];
                         $t_sid=$row_tsection[2];
                         $t_subject_id=$row_tsection[3];
                         $t_subject_name=$row_tsection[4];
                         $t_subject_cat=$row_tsection[5];
                         $t_batch=$row_tsection[6];
                         $t_dept=$row_tsection[7];

                         $subject_id=stripslashes($subject_id);
                         $subject_name=stripslashes($subject_name);
                         $t_subject_id=stripslashes($t_subject_id);
                         $t_subject_name=stripslashes($t_subject_name);
                         $t_subject_cat=$subject_subcat_array[$t_subject_cat];
                         if($t_batch==1)
                         $t_total_batch=$total_batch_ref;
                         else
                         $t_total_batch=1;
                           $subject_id_tmp=$t_sid;
                           $fname=$t_subject_name.$batch_str.' ('.substr($t_subject_cat,0,2).')';
                           $subject_list_array[$subject_id_tmp]['name']=$fname;
                           $subject_list_array[$subject_id_tmp]['batch']=$t_total_batch;
                           $dept_list_string.=$t_dept.',';

                     }
                     $dept_list_array=explode(',',$dept_list_string);


                     $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1  ORDER BY A.staff_id ASC";
                     $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
                     while(($row_staff=mysqli_fetch_array($result_staff))!=false)
                     {
                       $st_id=$row_staff['id'];
                       $staff_id=$row_staff['staff_id'];
                       $name_title=$row_staff['staff_title'];
                       $staff_name=$row_staff['staff_name'];
                       $staff_initial=$row_staff['staff_initial'];
                       $st_label=stripslashes(trim($name_title.'. '.$staff_initial.' '.$staff_name));
                       $staff_list_array[$st_id]=$st_label;
                     }


                      echo '
                      <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered">
                	  <tr bgcolor="#CCCCCC">
                      <td width="10%" nowrap="nowrap" class="tt_time">Day/Time </td> ';
                      $day_period=$final_period_array[$first_day];
                      for($i=1;$i<=$max_period;$i++)
                      {
                        $ptimes=$day_period[$i];
                        $colspan='';
                        if($ptimes['col']>0){
                        $colspan=" colspan='".($ptimes['col']+1)."' ";
                        $i+=$ptimes['col'];
                        }
                        echo '<td  '.$colspan.' class="tt_time" nowrap>'.$ptimes['ftime'].' - '.$ptimes['ttime'].'</td>';
                      }
                      echo '</tr>';


                      $prev_day='';
                      $counter=0;
                      $staff_counter=0;
                      foreach($final_period_array as $day => $day_period)
                      {
                        $trow_span=0;
                        $subrow_span=$trow_txt='';
                        if($final_period_array[$day]['row']==2 && $prev_day ){
                        $trow_span=2;
                        $trow_txt=" rowspan='2' ";
                        }
                        echo ' <tr>
                        <td width="10%" nowrap="nowrap" '.$trow_txt.' class="tt_time"  bgcolor="#F4F4F4">'.ucwords($day).'</td>';

                        for($i=1;$i<=$max_period;$i++)
                        {
                          $ptimes=$day_period[$i];
                          $c_prd=$ptimes['period'];
                          if($ptimes['row']!='-1'){

                            $time_table_current='';
                            $vtable_align='';
                            $time_table_current_array=array();

                           if(strtolower($ptimes['period'])!='break' && $ptimes['period']){



                           $temp_sub_list='';
                           $sql_tsub="SELECT subject_id, staff_id, id,  batch_no, from_date, to_date FROM timetable_tb_new WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' AND t_day='$day' AND period='$c_prd'  ORDER BY id ASC";
//echo $sql_tsub.'<br>';
                           $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
                           $scount=0;
                           while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
                           {
                             $tt_subject_id=$row_tt['subject_id'];
                             $tt_staff_id=$row_tt['staff_id'];
                             $tt_sub_combine=$tt_subject_id;
                             $tt_id=$row_tt['id'];
                             $tt_batch_no=$row_tt['batch_no'];
                             $tt_from_date=$row_tt['from_date'];
                             $tt_to_date=$row_tt['to_date'];



                             if($tt_from_date && $tt_from_date!='0000-00-00')
                             $tt_from_date=date('d-m-Y',strtotime($tt_from_date));
                             else
                             $tt_from_date='';

                             if($tt_to_date && $tt_to_date!='0000-00-00')
                             $tt_to_date=date('d-m-Y',strtotime($tt_to_date));
                             else
                             $tt_to_date='';



                             $tt_batch_str='';
                             $allow_batch=0;
                              if($tt_from_date && $tt_to_date)
                              {
                                $ft_str=strtotime($tt_from_date);
                                $tt_str=strtotime($tt_to_date);
                                $show_tt=0;
                                $cur_date=date('Y-m-d',$tt_from_ref);
                                for($ndt=$tt_from_ref;$ndt<=$tt_to_ref;$ndt=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
                                {
                                  $cur_date=date('Y-m-d',$ndt);
                                  if($ft_str<=$ndt && $tt_str>=$ndt)
                                  $show_tt=1;
                                }

                                if($show_tt==1)
                                {

                                  $fdate='<small>'.date('d-M-y',strtotime($tt_from_date)).'/'.date('d-M-y',strtotime($tt_to_date)).'</small>';

                             if($subject_list_array[$tt_sub_combine]['batch']>1)
                             {
                               $tt_batch_str_1=explode(',',$tt_batch_no);
                               if(in_array($student_batch,$tt_batch_str_1)==true )
                               {
                                 $time_table_current_array[$tt_sub_combine].='<br>'.$fdate;
                                 $allow_batch=1;
                               }
                             }
                             else {
                               $allow_batch=1;
                               $time_table_current_array[$tt_sub_combine].='<br>'.$fdate;
                             }
                            }
                            }
                             if($allow_batch==1)
                             {
                             $subject_list_array[$tt_sub_combine]['staff'].=$tt_staff_id.',';
                             if($tt_staff_id)
                             $staff_counter=1;
                             }
                           }
                           $border_top='';
                           foreach($time_table_current_array as $tsub_combine => $tsub_btch)
                           {
                           $time_table_current.='<p class="tt_subject'.$border_top.'">'. $subject_list_array[$tsub_combine]['name'] . $tsub_btch.'</p>';
                           $border_top=' border_top';
                           }

                          }
                          else if($ptimes['period']) {
                            $time_table_current="<p class='ver_text'>Break</p>";
                            $vtable_align=' style="vertical-align: middle;" ';
                          }

                          $colspan='';
                          $rowspan='';
                          if($ptimes['col']>0){
                          $colspan=" colspan='".($ptimes['col']+1)."' ";
                          $i+=$ptimes['col'];
                          }
                          if($ptimes['row']>1)
                          $rowspan=" rowspan='".($ptimes['row'])."' ";

                          if($final_period_array[$day]['split'][$i]!=$final_period_array[$prev_day]['split'][$i] && $prev_day && $final_period_array[$day]['split'][$i]){
                          echo '<td  '.$colspan.$rowspan.' class="tt_time" bgcolor="#CCCCCC">'.$ptimes['ftime'].' -  '.$ptimes['ttime'].'</td>';
                          $subrow_span.='<td '.$colspan.$vtable_align.'  height="60">'.$time_table_current.'</td>';
                          }
                          else {
                            if($trow_span>0 || $ptimes['row']>1)
                            $rowspan=" rowspan='".($ptimes['row']+$trow_span)."' ";
                          echo '<td  '.$colspan.$rowspan.$vtable_align.'  height="40">'.$time_table_current.'</td>';
                          }
                        }
                        }

                         $prev_day=$day;

                        echo '</tr>';
                        if($trow_span>0 || $rowspan)
                        echo '<tr>'.$subrow_span.'</tr>';
                      }
                      echo '</table> ';
                      if($staff_counter>0){
                      echo '<h3 class="subject_name">Staff</h3><table cellspacing="0" cellpadding="0" border="0" ><tr>';
                      $st_count=0;
                      $bright='';
                      foreach($subject_list_array as $sub_tid => $sub_details)
                      {
                        $staff_list=explode(',',$sub_details['staff']);
                        $staff_name_list='';
                        if(sizeof($staff_list)>0)
                        {
                          $staff_list=array_unique($staff_list);
                          foreach($staff_list as $stid)
                          {
                            if($staff_list_array[$stid])
                             $staff_name_list.=$staff_list_array[$stid].', ';
                          }
                          if($staff_name_list)
                          $staff_name_list=substr($staff_name_list,0,-2);
                        }
                        if($staff_name_list)
                        {
                        echo '<td class="subject_name'.$bright.'" valign="top" width="20%" >'.$sub_details['name'].'</td><td width="30%" class="staff_name" valign="top"> - '.$staff_name_list.'</td>';
                        $bright='';
                        $st_count++;
                        if($st_count%2==0)
                        echo '</tr><tr>';
                        else
                        $bright=' border_left';
                        }
                      }
                      echo '</tr></table>';
                        $hsign_details='';
                      if($hod_sign_details)
                      {
                        foreach($hod_sign_details as $hcont => $hsign)
                        {
                          $hsign_details.='<tr>'.$hsign[0].'</tr><tr>'.$hsign[1].'</tr>';
                        }
                      }


                      }



                      ?>
                   </div>
                   </div>


                     </div>
                    </div>
                    </section>

             <?PHP }
              }
              ////////////////////////////For Internship Student/////////////////
              else {



                ?>
                <section class="panel">
                  <div class="panel-body">

                    <?PHP
                        $req_from_month=$_REQUEST['m'];
                        $current_date=date('Y-m-d');
                        if($req_from_month=='')
                        {
                          $req_from_month=date('Y-m').'-01';
                        }

                        $current_month=date('M Y',strtotime($req_from_month));


                        $pre_from_month=date('Y-m-d',strtotime($req_from_month.' -1 month'));
                        $next_from_month=date('Y-m-d',strtotime($req_from_month.' +1 month'));
                        $pre_month_link="m=".$pre_from_month;
                        $next_month_link="m=".$next_from_month;
                        $pre_month=date('M Y',strtotime($pre_from_month));
                        $next_month=date('M Y',strtotime($next_from_month));

                        if(strtotime($pre_from_month) < strtotime($current_date.'-2 month'))
                         $pre_month_link='#';
                        if(strtotime($next_from_month) >= strtotime($current_date.'+1 month') )
                         $next_month_link='#';



                    ?>
                    <div class="form-group" id="session_ref">
                    <div class="col-xs-2 text-center"> <a href="time_table.php?<?PHP echo $pre_month_link ?>" class="btn btn-default"> &lt; &lt; <?PHP echo $pre_month ?></a>
                    </div>
                      <div class="col-xs-4 text-center">
                      <h4>  <?PHP echo $current_month ?> </h4>

                      </div>
                        <div class="col-xs-2 text-center">
                      <a href="time_table.php?<?PHP echo $next_month_link ?>" class="btn btn-default">  <?PHP echo  $next_month  ?> &gt; &gt;</a>
                    </div>
                    </div>

                    <div class="form-group" >
                      <div class="col-xs-8">
                    <?PHP

                    $req_from_month=date('Y-m-d',strtotime($req_from_month));
                    $req_to_month=date('Y-m-t',strtotime($req_from_month));



                    $course_name_array=array();
                    $degree_name_array=array();
                    $room_details_array=array();
                    $subject_list_array=array();
                    $subject_subcat_array=array();
                    $period_list_array=array();


                       $sql_section='SELECT * FROM blocks_tb WHERE  del=1   ORDER BY block_name ASC';
                       $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                       while(($row_section=mysqli_fetch_array($result_section))!=false)
                       {
                         $block_id=$row_section['id'];
                         $blocks_name=$row_section['block_name'];
                         $blocks_name=stripslashes($blocks_name);
                          $sql_sroom='SELECT * FROM rooms_tb WHERE  del=1  AND block_id="'.$block_id.'" ORDER BY room_name ASC';
                          $result_sroom=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sroom);
                          if(mysqli_num_rows($result_sroom)>0){
                          while(($row_sroom=mysqli_fetch_array($result_sroom))!=false)
                          {
                             $r_room_id=$row_sroom['id'];
                            $r_room_name= $row_sroom['room_name'];
                             $r_room_name=stripslashes($r_room_name);
                             $room_details_array[$r_room_id]=$r_room_name;
                          }
                          }

                       }
                       $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
                       while(($row_dept=mysqli_fetch_array($result_dept))!=false)
                       {
                       $r_department_name=$row_dept['category_name'];
                       $r_id=$row_dept['id'];
                       $r_department_name=stripslashes($r_department_name);
                       $subject_subcat_array[$r_id]=$r_department_name;
                       }
                       $sub_batch=array();
                       $bch_str='A';
                       for($bch=1;$bch<=26;$bch++)
                       $sub_batch[$bch]=$bch_str++;

                    $time_table='
                    <table width="100%"   border="0" cellpadding="0" cellspacing="0" class="table table-bordered">
                    <thead>
                    <tr>
                      <th width="10%" height="35"  nowrap>Date</th>
                      <th width="10%" align="center" >Day</th>
                      <th width="20%" align="center" > Working/Holiday</th>
                      <th width="30%" align="center" >Department</th>
                      <th width="30%" align="center" >Room</th>
                      </tr>
                      </thead>
                      <tbody>';
                      $day_str=array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');

                      $att_from_date=strtotime($req_from_month);
                      $att_to_date=strtotime($req_to_month);
                      $cur_date=date('Y-m-d',$att_from_date);
                      $counter=0;
                      for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($cur_date.' +1 day'))))
                      {
                        $cur_date=date('Y-m-d',$m);
                        $day=strtolower(date('l',$m));

                      // timetable_tb :course_id, academic_year, current_year, academic_type, t_day, period, subject_id, batch_no, staff_id, from_date, to_date ;

                      $row_academic_aca=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_events, comments, course_type FROM  academic_calender_tb where  academic_date='$cur_date'   AND del=1"));
                      $academic_events =$row_academic_aca['academic_events'];
                      $academic_comments =$row_academic_aca['comments']; 
                      $academic_class_list=$row_academic_aca['course_type'];
                      $academic_class_array=explode(',,,',$academic_class_list);
                      $class_contain=0;
                      if($academic_class_list=='' || in_array("Int",$academic_class_array)==true)
                      $class_contain=1;
                      $academic_events1=strtolower(substr($academic_events,0,7));
                      $department_name='';
                      $bgcolor=" bgcolor='#F4F4F4' ";
                      if(($academic_events1=='working' && $class_contain==1) || ($academic_events1=='holiday' && $class_contain==0)) {
                        $bgcolor="";


                        $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.department, A.room_no, B.category_name FROM  internship_timetable AS A INNER JOIN master_setup AS B ON A.department=B.id WHERE A.del=1 AND B.del=1 AND A.course_id="'.$ref_course_id.'" AND A.academic_year="'.$ref_academic_year.'" AND A.current_year="'.$semester_name_ref.'" AND A.academic_type="'.$ref_academic_type.'" AND A.batch_no="'.$ref_student_batch.'" AND  A.from_date<="'.$cur_date.'" AND A.to_date>="'.$cur_date.'" '));
                        $department_name=$sql_query[2];
                        $roomno=$sql_query[1];

                        $academic_comments=$room_details_array[$roomno];
                          if($academic_events1=='holiday')
                        $academic_events="Working";
                      }
                       else{
                          if($academic_events1=='working')
                           $academic_events="Holiday"; 
                       }


                          $time_table.='
                            <tr '.$bgcolor.'>
                            <td height="35">'.date('d-m-Y',$m).'</td>
                            <td >'.ucwords($day).'</td>
                            <td  >'.$academic_events.'</td>
                            <td  >'.$department_name.'</td>
                            <td  >'.$academic_comments.'</td>
                            </tr>';

                      }
                      $time_table.='
                      </tbody></table>';




                      echo $time_table;


                    ?> </div></div></div>
                            </section>

                <?PHP

              }

             ?>


                      </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'];?>

  </body>
</html>
