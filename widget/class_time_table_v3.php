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
  $show_date_batch=$_POST['show_date_batch'];
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'View','Successful',$course_name_ref.'__'.$semester_name_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
	<?PHP   echo $basic_style_details_array['basic']; ?>
  <link href='css/timetable.css?v=3' media="print" rel='stylesheet' type='text/css' />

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

        $bstr='';
        if($subject_name_ref)
        $bstr='clearBatch(); ';

			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
<div class="col-sm-3">

  <section class="panel">
  <header class="panel-heading">
  Filter
  </header>
  <div class="col-sm-12">
  <div class="form">
      <div class="form-group ">
          <label for="course_name" class="control-label col-sm-12">Course & Academic year <span class="text-danger" >*</span></label>
          <div class="col-sm-12">
            <select name="course_name" id="course_name" class="form-control" style="width:150px;" onchange="<?PHP echo $bstr ?> this.form.submit();">
       <option value="">--Select Course--</option>
       <?PHP
       $ref_course_id='';
       $ref_academic_year='';
       $ref_course_name='';
       $ref_final_course_name='';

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


 
      $ac_year=$academic_year_array[$course_name]['regular'];//$i.'-'.($i+1);

      if($course_name_ref==$c_id.'___'.$ac_year.'___regular')
      {
      $ref_course_id=$c_id;
      $ref_academic_year=$ac_year;
      $ref_course_name=$course_name;
      $ref_academic_type='regular';

      $ref_final_course_name=$degree_name.$department_name.' (Regular)';

        echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';
      }
      else
      echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';

     if($academic_year_array[$course_name]['additional'])
     {
      $ac_year=$academic_year_array[$course_name]['additional'];
            
      if($course_name_ref==$c_id.'___'.$ac_year.'___additional')
      {
      $ref_course_id=$c_id;
      $ref_academic_year=$ac_year;
      $ref_course_name=$course_name;
      $ref_academic_type='additional';
      $ref_final_course_name=$degree_name.$department_name.' (Additional)';
        echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Additional)</option>';
      }
      else
      echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.' (Additional)</option>';
     }
     
     if($course_name=='U.G')
     {
      $get_year=substr($academic_year_array[$course_name]['regular'],5,8);
      $ac_year=$get_year.'-'.($get_year+1);;
            
      if($course_name_ref=='1___'.$ac_year.'___regular')
      {
      $ref_course_id=$c_id;
      $ref_academic_year=$ac_year;
      $ref_course_name=$course_name;
      $ref_academic_type='regular';
      $ref_final_course_name=$degree_name.$department_name.' (Regular)';
        echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';
      }
      else
      echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';
     }
        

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
          <label   class="control-label col-sm-12">Year <span class="text-danger" >*</span></label>
          <div class="col-sm-12">
            <?PHP

          $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          $row_section=mysqli_fetch_array($result_section);
         	$c_id=$row_section['id'];
         	$total_semester=$row_section['total_semester'];
         	for($i=1;$i<=$total_semester;$i++)
         	{
         	if($semester_name_ref==$i){
          $ref_final_course_name=convertNYear($i, $ref_course_name).' '.$ref_final_course_name;
         	echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="'.$bstr.'" checked> '.$i.' &nbsp; </label>';
          }
         	else
         	echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="'.$bstr.'"> '.$i.' &nbsp; </label>';
         	}
         	 ?>
          </div>
      </div>


      <div class="form-group ">
          <div class="col-sm-12">
            <label><input type="checkbox" name="show_date_batch" value="1" <?PHP if($show_date_batch==1) echo 'checked'; ?> > Show Date&Batch</label>
         </div>
     </div>


           <div class="form-group ">
               <div class="col-sm-12 text-right">
                 <input type="submit" name="Submit" value="Go" class="btn btn-info pull-right"  />
              </div>
          </div>




        <?PHP
}
      ?>
<div class="form-group" id="sResult_pane">
</div></div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">



<?PHP if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $semester_name_ref!='')
{
  $a_year_temp=$ref_academic_year;
  $course_name=$ref_course_name;
  $degree_name=$ref_course_id;
  $semester_name=$semester_name_ref;
  $academic_type=$ref_academic_type;

  $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
  $total_batch_ref=1;
  if($sql_batch[0]>0)
  $total_batch_ref=$sql_batch[0];


  $sub_batch=array();
  $bch_str='A';
  for($bch=1;$bch<=$total_batch_ref;$bch++)
  $sub_batch[$bch]=$bch_str++;

  ?>
 <div class="row"><div class="col-sm-12">
       <section class="panel">
       <header class="panel-heading">
       Time Table   (Academic Year : <?PHP echo $a_year_temp ?> )
       <label class="col-sm-2" style="float: right;"><input type="button" name="Submit" value="Posting Print" class="btn btn-info pull-right" onclick="callPrintContent('form_posting_panel','1','idcard_style_id')" /></label>
       <label class="col-sm-2" style="float: right;"><input type="button" name="Submit" value="Time Table Print" class="btn btn-info pull-right" onclick="callPrintContent('form_timetable_panel','1','idcard_style_id')" /></label>
       <label  style="float: right;"><input type="button" name="Submit" value="Print" class="btn btn-info pull-right" onclick="callPrintContent('form_details_panel','1','idcard_style_id')" /></label>
       
       </header>
                  
       <div class="panel-body" id="form_details_panel" style="display:none">
       <div class="form">

<?PHP

          $att_header=array();
          $att_header[0]=' TimeTable';
          $att_header[1]=$ref_final_course_name.' | '.$a_year_temp.' <small> as on '.date('d-m-Y').'</small>';
          callPrintHeader($att_header,'1');
          
             ?>

         <div class="form-group ">
         <div class="col-sm-8">
       </div>
     </div>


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
        $hod_sign_details=array();
        $dcount=0;
        $dso=0;
        if(sizeof($dept_list_array)>0)
        {
          $dept_list_array=array_unique($dept_list_array);
          foreach($dept_list_array as $dname){
          if($department_array[$dname])
          {
          $hod_sign_details[$dso][0].='<td valign="bottom" height="80"> </td>';
          $hod_sign_details[$dso][1].='<td valign="top" ><p class="hod_sign">HOD\'s Sign<br><small>'.$department_array[$dname].'</small></p></td>';
          $dcount++;
          if($dcount%6==0)
          $dso++;
          }
          }



        }

        $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1 ORDER BY A.staff_id ASC";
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
   	    <tr>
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
           echo '<td  '.$colspan.' class="tt_time" nowrap>'.$ptimes['ftime'].' - <br> '.$ptimes['ttime'].'</td>';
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
           <td width="10%" nowrap="nowrap" '.$trow_txt.' class="tt_time">'.ucwords($day).'</td>';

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
              if($show_date_batch==1)
              $sql_tsub="SELECT subject_id, staff_id, id,  batch_no, from_date, to_date FROM timetable_tb_new WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' AND t_day='$day' AND period='$c_prd'  ORDER BY id ASC";
              else
              $sql_tsub="SELECT DISTINCT(subject_id), staff_id FROM timetable_tb_new WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' AND t_day='$day' AND period='$c_prd'  ORDER BY id ASC";
              $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
              $scount=0;
              while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
              {
                $tt_subject_id=$row_tt['subject_id'];
                $tt_staff_id=$row_tt['staff_id'];
                $tt_sub_combine=$tt_subject_id;
                if($show_date_batch==1){
                $tt_id=$row_tt['id'];
                $tt_batch_no=$row_tt['batch_no'];
                $tt_from_date=$row_tt['from_date'];
                $tt_to_date=$row_tt['to_date'];



                if($tt_from_date && $tt_from_date!='0000-00-00')
                $tt_from_date=date('d-M-y',strtotime($tt_from_date));
                else
                $tt_from_date='';

                if($tt_to_date && $tt_to_date!='0000-00-00')
                $tt_to_date=date('d-M-y',strtotime($tt_to_date));
                else
                $tt_to_date='';
                if($tt_from_date && $tt_to_date)
                $fdate='<small>'.$tt_from_date.'/'.$tt_to_date.'</small>';
                else if($tt_from_date || $tt_to_date)
                $fdate='<small>'.$tt_from_date.$tt_to_date.'</small>';


                $tt_batch_str='';
                if($subject_list_array[$tt_sub_combine]['batch']>1)
                {
                  $tt_batch_str_1=explode(',',$tt_batch_no);
                  foreach($tt_batch_str_1 as $btch_str)
                  {
                    if($sub_batch[$btch_str])
                    $tt_batch_str.=$sub_batch[$btch_str].', ';
                  }
                  if($tt_batch_str)
                  $tt_batch_str=" (Batch ".substr($tt_batch_str,0,-2).")";
                }
                if($tt_batch_str)
                $time_table_current_array[$tt_sub_combine].='<br><span>'.$tt_batch_str.'</span> - '.$fdate;
                else
                $time_table_current_array[$tt_sub_combine].='<br>'.$fdate;
              }
              else {
                $time_table_current_array[$tt_sub_combine]='';
              }
                $subject_list_array[$tt_sub_combine]['staff'].=$tt_staff_id.',';


                if($tt_staff_id)
                $staff_counter=1;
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
               $vtable_align=' style="vertical-align: top;" ';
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
             echo '<td  '.$colspan.$rowspan.' class="tt_time">'.$ptimes['ftime'].' -  '.$ptimes['ttime'].'</td>';
             $subrow_span.='<td '.$colspan.$vtable_align.' style="padding:0px;">'.$time_table_current.'</td>';
             }
             else {
               if($trow_span>0 || $ptimes['row']>1)
               $rowspan=" rowspan='".($ptimes['row']+$trow_span)."' ";
             echo '<td  '.$colspan.$rowspan.$vtable_align.' style="padding:0px;">'.$time_table_current.'</td>';
             }
           }
           }

            $prev_day=$day;

           echo '</tr>';
           if($trow_span>0 || $rowspan)
           echo '<tr>'.$subrow_span.'</tr>';
         }
         echo '</table><p><small>Generated by '.$a_username.' @ '.$a_user_dt.'</small></p>';
         if($staff_counter>0){
      //   echo '<h3 class="subject_name">Staff</h3><table cellspacing="0" cellpadding="0" border="0" ><tr>';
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

         echo '<table  width="100%">'.$hsign_details.'</table>

         <table  width="100%"></tr><td valign="bottom" height="80" colspan="3"> </td><tr>
         <td width="33%"> </td><td  valign="top"  width="33%"><p  class="hod_sign"">Principal\'s Sign<br> </p></td><td width="33%"> </td></tr></table>';
         }



         ?>
      </div>
      </div>


<?PHP   echo $report ?>
        </div>
       </div>
       <div class="panel-body" id="form_timetable_panel">
       <div class="form">

<?PHP
/*
          $att_header=array();
          $att_header[0]=' TimeTable';
          $att_header[1]=$ref_final_course_name.' | '.$a_year_temp.' <small> as on '.date('d-m-Y').'</small>';
          callPrintHeader($att_header,'1');
          */
             ?>

         <div class="form-group ">
         <div class="col-sm-8">
       </div>
     </div>


       <div class="form-group ">
       <div class="col-sm-12" style="margin-top: 35px;">
         <?PHP

     //   include("timetable.php");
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
            
            if($t_subject_cat!=12)
            $t_subject_cat=$subject_subcat_array[$t_subject_cat];
            else
            $t_subject_cat='';
            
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
        $hod_sign_details=array();
        $dcount=0;
        $dso=0;
        if(sizeof($dept_list_array)>0)
        {
          $dept_list_array=array_unique($dept_list_array);
          foreach($dept_list_array as $dname){
          if($department_array[$dname])
          {
          $hod_sign_details[$dso][0].='<td valign="bottom" height="80"> </td>';
          $hod_sign_details[$dso][1].='<td valign="top" ><p class="hod_sign">HOD\'s Sign<br><small>'.$department_array[$dname].'</small></p></td>';
          $dcount++;
          if($dcount%6==0)
          $dso++;
          }
          }



        }

        $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1 ORDER BY A.staff_id ASC";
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
   	    <tr>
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
           <td width="10%" style="height: 80px;" nowrap="nowrap" '.$trow_txt.' class="tt_time">'.ucwords($day).'</td>';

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
              if($show_date_batch==1)
              $sql_tsub="SELECT A.subject_id, A.staff_id, B.subject_category, A.id,  A.batch_no, A.from_date, A.to_date FROM timetable_tb_new AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id INNER JOIN basic_setup_subject_tb AS C ON B.rid=C.id WHERE A.del=1 AND B.del=1 AND C.del=1 AND A.course_id='$degree_name' AND A.academic_year='$a_year_temp' AND A.current_year='$semester_name' AND A.academic_type='$academic_type' AND A.t_day='$day' AND A.period='$c_prd'  ORDER BY A.id ASC";
              else
              $sql_tsub="SELECT DISTINCT(A.subject_id), A.staff_id,B.subject_category FROM timetable_tb_new AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id INNER JOIN basic_setup_subject_tb AS C ON B.rid=C.id WHERE A.del=1 AND B.del=1 AND C.del=1 AND A.course_id='$degree_name' AND A.academic_year='$a_year_temp' AND A.current_year='$semester_name' AND A.academic_type='$academic_type' AND A.t_day='$day' AND A.period='$c_prd'  ORDER BY A.id ASC";
              $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
              $scount=0;
              while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
              {
                $tt_subject_id=$row_tt['0'];
                $tt_staff_id=$row_tt['1'];
                $tt_sub_combine=$tt_subject_id;
                $tttt_sub_cat=$row_tt['2'];
                
                
                ////// Show Batch Wise///////
                if($show_date_batch==1)
                {
                $tt_id=$row_tt['3'];
                $tt_batch_no=$row_tt['4'];
                $tt_from_date=$row_tt['5'];
                $tt_to_date=$row_tt['6'];



                if($tt_from_date && $tt_from_date!='0000-00-00')
                $tt_from_date=date('d-M-y',strtotime($tt_from_date));
                else
                $tt_from_date='';

                if($tt_to_date && $tt_to_date!='0000-00-00')
                $tt_to_date=date('d-M-y',strtotime($tt_to_date));
                else
                $tt_to_date='';
                if($tt_from_date && $tt_to_date)
                $fdate='<small>'.$tt_from_date.' / '.$tt_to_date.'</small>';
                else if($tt_from_date || $tt_to_date)
                $fdate='<small>'.$tt_from_date.$tt_to_date.'</small>';


                $tt_batch_str='';
                if($subject_list_array[$tt_sub_combine]['batch']>1)
                {
                  $tt_batch_str_1=explode(',',$tt_batch_no);
                  foreach($tt_batch_str_1 as $btch_str)
                  {
                    if($sub_batch[$btch_str])
                    $tt_batch_str.=$sub_batch[$btch_str].', ';
                  }
                  if($tt_batch_str)
                  $tt_batch_str=" (Batch ".substr($tt_batch_str,0,-2).")";
                }  
                if($tt_batch_str)
                $time_table_current_array[$tt_sub_combine].='<br><span>'.$tt_batch_str.'</span> - '.$fdate;
                else
                $time_table_current_array[$tt_sub_combine].='<br>'.$fdate;
              }
              else {
                $time_table_current_array[$tt_sub_combine]='';
              }
              //////// Batch wise end///////
              
              
                $subject_list_array[$tt_sub_combine]['staff'].=$tt_staff_id.',';



              //  if($tt_staff_id)
                $staff_counter=1;
              }
              $border_top='';
            //  print_r($time_table_current_array);
            foreach($time_table_current_array as $tsub_combine => $tsub_btch)
              {
             
           
                  if($tttt_sub_cat==12)
                  {
                   if($opd_clinic=='dental'){
                       $opd='empty';
                   }
                  else {
                   $time_table_current.='<p class="tt_subject'.$border_top.'">Dental OPD</p>';  
                    $opd_clinic='dental';   
                  } 
                   
                  }
                  else
              $time_table_current.='<p class="tt_subject'.$border_top.'">'. $subject_list_array[$tsub_combine]['name'] . $tsub_btch.'</p>';
              $border_top=' border_top';
         	
              }
$opd_clinic=''; 
             }
             else if($ptimes['period']) {
               $time_table_current="<p class='ver_text'>Break</p>";
               $vtable_align=' style="width: 150px;vertical-align: middle;padding:0px;text-align: center;" ';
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
             echo '<td  '.$colspan.$rowspan.' class="tt_time">'.$ptimes['ftime'].' -  '.$ptimes['ttime'].'</td>';
             $subrow_span.='<td '.$colspan.$vtable_align.' style="width: 150px;vertical-align: middle;padding:0px;text-align: center;">'.$time_table_current.'</td>';
             }
             else {
               if($trow_span>0 || $ptimes['row']>1)
               $rowspan=" rowspan='".($ptimes['row']+$trow_span)."' ";
             echo '<td  '.$colspan.$rowspan.$vtable_align.' style="width: 150px;vertical-align: middle;padding:0px;text-align: center;">'.$time_table_current.'</td>';
             }
           }
           }

            $prev_day=$day;

           echo '</tr>';
           if($trow_span>0 || $rowspan)
           echo '<tr>'.$subrow_span.'</tr>';
         }
     //    echo '</table><p><small>Generated by '.$a_username.' @ '.$a_user_dt.'</small></p>';
         if($staff_counter>0){
    //     echo '<h3 class="subject_name">Staff</h3><table cellspacing="0" cellpadding="0" border="0" ><tr>';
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

        echo '<table  width="100%" border="0" cellspacing="0" cellpadding="5" >'.$hsign_details.'</table>';

         echo '<table  width="100%"><tr><td valign="bottom" height="80" colspan="3"> </td></tr><tr>
         <td width="33%"> </td><td  valign="top"  width="33%"><p  class="hod_sign"">Principal\'s Sign<br> </p></td><td width="33%"> </td></tr></table>';  
         }



         ?>
      </div>
      </div>


<?PHP   echo $report ?>
        </div>
       </div>
       <div class="panel-body" id="form_posting_panel">
           
       <div class="form">

<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
<tr>
<td valign="top">

         <div class="form-group ">
         <div class="col-sm-8">
       </div>
     </div>


       <div class="form-group ">
       <div class="col-sm-12">
         <?PHP

{
              //    $ref_course_id=$c_id;
            
             
             echo '<div class="col-sm-12" >
                   <section>';
               
               
$result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, category_name  FROM  subject_master WHERE del=1 ");
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_department_name=$row_dept['category_name'];
         $r_id=$row_dept['id'];
         $r_department_name=stripslashes($r_department_name);
         $subject_category_array[$r_id]=$r_department_name;
         }

         $sql_section="SELECT  DISTINCT(B.subject_id), B.short_subject_name, B.subject_category,B.id FROM timetable_tb_new AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id  INNER JOIN basic_setup_subject_tb AS C ON C.id=B.rid WHERE A.del=1 AND B.del=1 AND A.academic_year ='$a_year_temp' AND A.current_year ='$semester_name'  AND A.academic_type ='$academic_type' AND B.subject_category!=11  AND A.course_id ='$degree_name' AND C.del=1 AND C.academic_year='$a_year_temp' AND C.course_id='$degree_name' AND C.semester_no='$semester_name' AND C.subject_enable=1 ORDER BY C.subject_order+0 ASC";
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $subject_id_list=array();
         $ref_sub_allow=array();
         $subject_id_string='';
         $subject_id_string1='';
         $subject_id_string2='';
         $sub_rows=mysqli_num_rows($result_section);
         while(($row_section=mysqli_fetch_array($result_section))!=false)
         {
          $c_subject_id=$row_section[0];
          $c_subject_name=$row_section[1];
          $c_subject_cat=$row_section[2];
          $c_id=$row_section[3];
          
          $col_width=75/$sub_rows.'%';

          $c_subject_id=stripslashes($c_subject_id);
          $c_subject_name=stripslashes($c_subject_name);
          $c_subject_category=$subject_category_array[$c_subject_cat];

          $subject_id_list[]=$c_id;
      
       $colspan=0;
            if($ref_exam_option['exam_internal']==1)
            {
              $ref_sub_allow[$c_subject_id]['I']=1;
             // $subject_id_string2.='<th height="15" align="center"> I<small><br>'.$c_internal_max.'</small> </th>';
              $colspan++;
            }
      
      
            $subject_id_string1.='<th width="'.$col_width.'"> '.$c_subject_name.' </th>';

         }
         $subject_details='<div class="form-group" style="height: 50px;text-align: center;font-size: 20px;font-weight: bold;padding-top: 25px;">Tentative Posting Schedule for '.$semester_name.' Year</div>';
      
              $subject_details.='
          <table border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable" width="100%">
           <thead><tr bgcolor="#CCCCCC">
           <th width="25%" >Date/Subject</th>
           '.$subject_id_string1.'
           </tr></thead><tbody>';

           $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.from_date),A.to_date FROM timetable_tb_new AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id WHERE A.del=1 AND B.del=1 AND A.academic_year ='$a_year_temp' AND B.subject_category!=11 AND A.current_year ='$semester_name'  AND A.academic_type ='$academic_type'  AND A.course_id ='$degree_name'  ORDER BY from_date ASC");
           $student_regno=array();
           $counter=0;
           while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
           {
                 $y_from_date=$row_stu['from_date'];
                 $h_from_date=date('d-m-Y',strtotime($y_from_date));
                 
                 $y_to_date=$row_stu['to_date'];
                 $h_to_date=date('d-m-Y',strtotime($y_to_date));
                 
                   $subject_details.='<tr>
                 <td align="center">'.$h_from_date.' - '.$h_to_date.'</td>';
                 foreach($subject_id_list as $subid)
                 {
                //   $subject_details.='<td align="center">'.$subid.'</td>';   
                   $sql_marks='SELECT batch_no FROM timetable_tb_new WHERE del=1 AND course_id="'.$degree_name.'" AND from_date="'.$y_from_date.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND subject_id="'.$subid.'" ';
                   $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
                   $row_marks=mysqli_fetch_array($result_marks);
                   $sch_batch=$row_marks['batch_no'];
                  $bstr=$sub_batch[$sch_batch];

                 //if($ref_sub_allow[$subid]>1)
                 $subject_details.='<td align="center">'.$bstr.'</td>';
                 } 
                 $subject_details.='</tr>';
                 $counter++;
           } 


echo $subject_details.'</tr></table></div>';
            
              }
              echo '</br>
             <table cellpadding="0" cellspacing="0" border="0" width="100%"  style="font-family: bookman antique;text-align: center;padding: 20px;height: 150px;">
             <tr>
             <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: left;padding-left: 150px;padding-bottom: 50px;"><strong></strong></p></td>
    	      <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: right;padding-right: 150px;padding-bottom: 50px;"><strong>Principal</strong></p></td>
    	      
    	      </tr>
    	      </table>';

         ?>
      </div>
      </div>


<?PHP   echo $report ?>
        
       </td></tr></table></div></div>
       </section>
       </div>
       </div>

<?PHP } ?>


<?PHP echo $time_table_data ?>
</div>
                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/timetable.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
 <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
