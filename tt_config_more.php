<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('config.php');
include_once('log.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$a_user_dt=date("Y-m-d H:i:s");

$fstatus=array();
$fresult[0]=0;
if($_SERVER['REQUEST_METHOD']=='POST')
{
  if($_POST['Save']=='Save')
  {

    $tt_course=$_POST['tt_course'];
    $tt_ayear=$_POST['tt_ayear'];
    $tt_cyear=$_POST['tt_cyear'];
    $tt_cacademic=$_POST['tt_cacademic'];
    $tt_day=$_POST['tt_day'];
    $tt_period=$_POST['tt_period'];
    $period_type=$_POST['period_type'];
    $total_subject=$_POST['total_subject'];



    $tt_course=addslashes($tt_course);
    $tt_ayear=addslashes($tt_ayear);
    $tt_cyear=addslashes($tt_cyear);
    $tt_cacademic=addslashes($tt_cacademic);
    $period_type=addslashes($period_type);
    $total_subject=addslashes($total_subject);



  if($tt_course && $tt_ayear && $tt_cyear && $tt_cacademic){


    $sub_id_list=$_POST['tsub_id'];
    $fdate_list=$_POST['fdate'];
    $tdate_list=$_POST['tdate'];
        //$topic_list=$_POST['ttopic'];
    $sub_group=$_POST['sgroup_head_sub'];


    for($i=0;$i<=sizeof($tt_day);$i++)
    {
    $final_day=$tt_day[$i];
    $final_period=$tt_period[$i];
    $final_day=addslashes($final_day);
    $final_period=addslashes($final_period);
    if($final_day && $final_period){
    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE timetable_tb SET del=0,  updated_by= '$a_username', updated_ip= '$a_user_ip', updated_dt = '$a_user_dt' WHERE del=1 AND course_id ='$tt_course' AND academic_year ='$tt_ayear' AND current_year ='$tt_cyear' AND academic_type ='$tt_cacademic' AND t_day ='$final_day' AND period ='$final_period'");
    if($period_type==1)
    {
      for($r=0;$r<sizeof($fdate_list);$r++)
      {
        $final_fdate=$final_tdate='';
        if($fdate_list[$r])
        $final_fdate=date('Y-m-d',strtotime($fdate_list[$r]));
        if($tdate_list[$r])
        $final_tdate=date('Y-m-d',strtotime($tdate_list[$r]));
        
        //$final_topic=$topic_list[$r];
        for($c=0;$c<sizeof($sub_group);$c++)
        {
          $final_sub_id=$sub_group[$c];
          $temp_btch_label='tsub_batch_'.$r.'_'.$c;
          $final_batch_list=$_POST[$temp_btch_label];
          $final_batch_id=implode(',',$final_batch_list);
          $temp_staff_label='tsub_staff_'.$r.'_'.$c;
          $staff_list=$_POST[$temp_staff_label];
          $staff_id_list=implode(',',$staff_list);
          $final_sub_id=addslashes($final_sub_id);
          $final_batch_id=addslashes($final_batch_id);
          
         $temp_topic_label='ttopic_'.$r.'_'.$c;
          $final_topic_list=$_POST[$temp_topic_label];
          
          $final_topic_id=implode(',',$final_topic_list);
          
          $staff_id_list=addslashes($staff_id_list);

        $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM timetable_tb WHERE del=0 AND course_id='$tt_course' AND academic_year='$tt_ayear' AND current_year='$tt_cyear' AND academic_type='$tt_cacademic' AND t_day='$final_day' AND period='$final_period' AND from_date= '$final_fdate' AND to_date= '$final_tdate' AND updated_by= '$a_username' AND updated_ip= '$a_user_ip' AND updated_dt = '$a_user_dt'"));
          $final_row_id=$sql_tsub[0];

          if($final_sub_id && $final_batch_id){
          if($final_row_id=='')
          {
          $sql_query="INSERT INTO timetable_tb(course_id, academic_year, current_year, academic_type, t_day, period, subject_id, batch_no, staff_id, from_date, to_date, period_type, subject_count,topic_id, created_dt, created_ip, created_by) VALUES ('$tt_course', '$tt_ayear', '$tt_cyear', '$tt_cacademic', '$final_day', '$final_period', '$final_sub_id', '$final_batch_id', '$staff_id_list', '$final_fdate', '$final_tdate', '$period_type', '$total_subject','$final_topic_id', '$a_user_dt', '$a_user_ip', '$a_username') ";
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
          }
          else {
          $sql_query='UPDATE timetable_tb SET
          course_id= "'.$tt_course.'",
          academic_year= "'.$tt_ayear.'",
          current_year= "'.$tt_cyear.'",
          academic_type="'.$tt_cacademic.'",
          t_day= "'.$final_day.'",
          period= "'.$final_period.'",
          subject_id= "'.$final_sub_id.'",
          batch_no= "'.$final_batch_id.'",
          staff_id= "'.$staff_id_list.'",
          from_date= "'.$final_fdate.'",
          to_date= "'.$final_tdate.'",
          period_type= "'.$period_type.'",
          subject_count= "'.$total_subject.'",
          topic_id= "'.$final_topic_id.'",
          del= "1",
          updated_by= "'.$a_username.'",
          updated_ip= "'.$a_user_ip.'",
          updated_dt = "'.$a_user_dt.'"
          where id ="'.$final_row_id.'"';
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
          }
        }

        }
      }
    }
    else {
    $period_type=0;
    $total_subject=0;
    for($s=0;$s<sizeof($sub_id_list);$s++)
    {
      $final_sub_id=$sub_id_list[$s];
      $temp_btch_label='tsub_batch_'.$s;
      $final_batch_list=$_POST[$temp_btch_label];
      $final_batch_id=implode(',',$final_batch_list);
      $temp_topic_label='ttopic_'.$s;
      $final_topic_list=$_POST[$temp_topic_label];
     
      $final_topic_id=implode(',',$final_topic_list);
      $temp_staff_label='tsub_department_'.$s;
      $staff_list=$_POST[$temp_staff_label];
      $staff_id_list=implode(',',$staff_list);
      $final_sub_id=addslashes($final_sub_id);
      $final_batch_id=addslashes($final_batch_id);
      $staff_id_list=addslashes($staff_id_list);

      $final_fdate=$final_tdate='';
      if($fdate_list[$s])
      $final_fdate=date('Y-m-d',strtotime($fdate_list[$s]));
      if($tdate_list[$s])
      $final_tdate=date('Y-m-d',strtotime($tdate_list[$s]));
      //  $final_topic=$final_topic_list[$s];
      
      $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM timetable_tb WHERE del=1 AND course_id='$tt_course' AND academic_year='$tt_ayear' AND current_year='$tt_cyear' AND academic_type='$tt_cacademic' AND t_day='$final_day' AND period='$final_period' AND updated_by= '$a_username' AND updated_ip= '$a_user_ip' AND updated_dt = '$a_user_dt'"));
      $final_row_id=$sql_tsub[0];
      if($final_sub_id && $final_batch_id){
      if($final_row_id=='')
      {
      $sql_query="INSERT INTO timetable_tb(course_id, academic_year, current_year, academic_type, t_day, period, subject_id, batch_no, staff_id, from_date, to_date, period_type, subject_count, topic_id,created_dt, created_ip, created_by) VALUES ('$tt_course', '$tt_ayear', '$tt_cyear', '$tt_cacademic', '$final_day', '$final_period', '$final_sub_id', '$final_batch_id', '$staff_id_list', '$final_fdate', '$final_tdate', '$period_type', '$total_subject', '$final_topic_id', '$a_user_dt', '$a_user_ip', '$a_username') ";
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
      }
      else {
      $sql_query='UPDATE timetable_tb SET
      course_id= "'.$tt_course.'",
      academic_year= "'.$tt_ayear.'",
      current_year= "'.$tt_cyear.'",
      academic_type="'.$tt_cacademic.'",
      t_day= "'.$final_day.'",
      period= "'.$final_period.'",
      subject_id= "'.$final_sub_id.'",
      batch_no= "'.$final_batch_id.'",
      staff_id= "'.$staff_id_list.'",
      from_date= "'.$final_fdate.'",
      to_date= "'.$final_tdate.'",
      period_type= "'.$period_type.'",
      subject_count= "'.$total_subject.'",
      topic_id= "'.$final_topic_id.'",
      del= "1",
      updated_by= "'.$a_username.'",
      updated_ip= "'.$a_user_ip.'",
      updated_dt = "'.$a_user_dt.'"
      where id ="'.$final_row_id.'"';
      $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
      }
    }
    }
    }
    }
    }

  }
  if($result)
  {
  $fresult[0]=1;
  $tmp=array('',0,'');
  $t_result=callTimetable($tt_day, $tt_period, $tt_course, $tt_ayear, $tt_cyear, $tt_cacademic,$tmp);
  $fresult[2]=$t_result[1];
  $log_object=array($url_ref,'Update','Successful',$tt_course.', '.$tt_ayear.', '.$tt_cyear,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
}

}
else if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
$sid=$_GET['sid'];
if($flag==1 && $sid && is_numeric($sid))
{
  $sql_sub="SELECT department, rid FROM basic_subject_tt_tb WHERE del=1 AND id='$sid'";
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  $row_tsection=mysqli_fetch_array($result_sub);
  $t_dept=$row_tsection[0];
  $subject_key=isset($row_tsection['rid']) && $row_tsection['rid']!=='' && $row_tsection['rid']!==null ? $row_tsection['rid'] : $sid;
  $dept_search_str='';
  if($t_dept)
  {
    $dept_str_list=explode(',',$t_dept);
    foreach($dept_str_list as $dname)
    {
      if(trim($dname))
      $dept_search_str.=" B.department='$dname' OR ";
    }
    if($dept_search_str)
    $dept_search_str=" AND (".substr($dept_search_str,0,-3).")";
  }

  $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1 $dept_search_str  ORDER BY A.staff_id ASC";
  $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
  if(mysqli_num_rows($result_staff)==0)
  {
    $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1  ORDER BY A.staff_id ASC";
    $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
  }
  while(($row_staff=mysqli_fetch_array($result_staff))!=false)
  {
        $st_id=$row_staff['id'];
        $staff_id=$row_staff['staff_id'];
        $name_title=$row_staff['staff_title'];
        $staff_name=$row_staff['staff_name'];
        $staff_initial=$row_staff['staff_initial'];
        $st_label=stripslashes(trim($staff_id." | ".$name_title.'. '.$staff_name.' '.$staff_initial));
        $tsub_department_details.='<option value="'.$st_id.'">'.$st_label.'</option>';
  }
         $topic_details='';
      $subject_key_safe=mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], $subject_key);
      $sql_section='SELECT A.id,A.name,B.name,B.id FROM basic_subject_unit AS A INNER JOIN  basic_subject_chapter AS B ON A.id=B.u_id WHERE  A.del=1 AND B.del=1 AND A.subject_id="'.$subject_key_safe.'" ORDER BY B.name ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$unit_id=$row_section[0];
            			$unit_name=$row_section[1];
                        $topic_name=$row_section[2];
                        $topic_id=$row_section[3];
            			$unit_name=stripslashes($unit_name);
            
            	 $topic_details.='<option value="'.$topic_id.'" >'.$unit_name.' | '.$topic_name.'</option>';
            	   }

                
    $fresult[0]=1;
    $fresult[1]=$tsub_department_details;
    $fresult[2]=$topic_details;

}
else if($flag==2)
{
$pday=addslashes($_GET['pday']);
$pno=addslashes($_GET['pno']);
$tcourse=addslashes($_GET['tcourse']);
$tayear=addslashes($_GET['tayear']);
$tcyear=addslashes($_GET['tcyear']);
$tcacademic=addslashes($_GET['tcacademic']);
$teopt=addslashes($_GET['eopt']);
$tptype=addslashes($_GET['ptype']);
$tsgp=addslashes($_GET['sgp']);
$pday_list=explode(',',$pday);
$pno_list=explode(',',$pno);
if($pday && $pno && $tcourse && $tayear && $tcyear && $tcacademic)
{
$tmp=array($teopt,$tptype,$tsgp);
$result=callTimetable($pday_list, $pno_list, $tcourse, $tayear, $tcyear, $tcacademic,$tmp);
$fresult[0]=1;
$fresult[1]=$result[0];
$fresult[2]=$result[1];
}
}
}
echo json_encode($fresult);

function callTimetable($pday_list, $pno_list, $tcourse, $tayear, $tcyear, $tcacademic,$tmp)
{
  $period_search_string='';
  $period_search_label='';
  $teopt=$tmp[0];
  $tptype=$tmp[1];
  $tsgp=$tmp[2];
for($p=0;$p<sizeof($pday_list);$p++)
{
  if($pday_list[$p] && $pno_list[$p])
  {
    $period_day_str.='
    <input type="hidden" name="tt_day[]" value="'.$pday_list[$p].'" />
    <input type="hidden" name="tt_period[]" value="'.$pno_list[$p].'" />';

    $period_search_label.=ucwords($pday_list[$p])." - ".$pno_list[$p].", ";
    $period_search_string.=" (t_day='".$pday_list[$p]."' AND period='".$pno_list[$p]."') OR";
  }
}
if($period_search_string){
$period_search_string=" AND (".substr($period_search_string,0,-2).") ";
$period_search_label= substr($period_search_label,0,-2) ;
}

  $a_year_temp=$tayear;
  $degree_name=$tcourse;
  $semester_name=$tcyear;
  $academic_type=$tcacademic;
  $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$semester_name.'" AND academic_type="'.$academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
  $total_batch_ref=1;
  $f_batch_str=array();
  if($sql_batch[0]>=0)
  $total_batch_ref=$sql_batch[0];
  $bstr='A';
  for($b=1;$b<=$total_batch_ref;$b++)
    $f_batch_str[$b]=$bstr++;

  $subject_subcat_array=array();
  $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
  while(($row_dept=mysqli_fetch_array($result_dept))!=false)
  {
  $r_department_name=$row_dept['category_name'];
  $r_id=$row_dept['id'];
  $r_department_name=stripslashes($r_department_name);
  $subject_subcat_array[$r_id]=$r_department_name;
  }

  $subject_list_array=array();
  $subject_list_string='';
  $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, B.short_subject_name, A.id AS setup_rid FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$a_year_temp' AND A.course_id='$degree_name' AND A.semester_no='$semester_name' AND B.del=1 ORDER BY A.subject_order ASC";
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
      $t_subject_sname=$row_tsection[8];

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
        $fname=$t_subject_id.' | '.$t_subject_name.' | '.$t_subject_cat;
        $sname=$t_subject_sname.' ('.substr($t_subject_cat,0,2).')';
        $subject_list_array[$subject_id_tmp]['name']=$fname;
        $subject_list_array[$subject_id_tmp]['sname']=$sname;
        $subject_list_array[$subject_id_tmp]['dept']=$t_dept;
        $subject_list_array[$subject_id_tmp]['batch']=$t_total_batch;
        $subject_list_array[$subject_id_tmp]['rid']=(isset($row_tsection['setup_rid']) && $row_tsection['setup_rid']!=='' && $row_tsection['setup_rid']!==null) ? $row_tsection['setup_rid'] : $t_sid;
        $subject_list_string.='<option value="'.$subject_id_tmp.'">'.$fname.'</option>';

  }


  $temp_sub_list='';
  $temp_sub_list1=array();

  $sql_tsub="SELECT period_type, subject_count,topic_id  FROM timetable_tb WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' $period_search_string GROUP BY subject_id ORDER BY subject_id ASC";
  $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
  $row_tt=mysqli_fetch_array($result_tsub);
  $f_tt_period_type=$row_tt[0];
  $f_tt_subject_count=$row_tt[1];
  $f_tt_topic=$row_tt[2];
    $topic_list=explode(',',$f_tt_topic);
  if($tptype>=0 && $tptype!='')
  {
    $f_tt_period_type=$tptype;
    $f_tt_subject_count=$tsgp;
  }
  if($f_tt_period_type==1)
  {
    $subject_wise_list=array();
    $sql_tsub="SELECT subject_id, GROUP_CONCAT( staff_id SEPARATOR ',')  FROM timetable_tb WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' $period_search_string GROUP BY subject_id ORDER BY subject_id ASC";
    $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
    while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
    {
      $sub_id=$row_tt[0];
      $stf_id=$row_tt[1];
      $subject_wise_list[$sub_id]['staff']=explode(',',$stf_id);
      $subject_wise_list[$sub_id]['dept']=$subject_list_array[$sub_id]['dept'];
      $subject_wise_list[$sub_id]['batch']=$subject_list_array[$sub_id]['batch'];
        // $subject_wise_list[$sub_id]['topic']=$subject_list_array[$sub_id]['topic'];
    }
    if(!$f_tt_subject_count)
    $f_tt_subject_count=mysqli_num_rows($result_tsub);
   /////////////////////////////Header Start///////////////////////
   $temp_sub_header='<tr bgcolor="#CCC">
   <td width="1%" nowrap="nowrap" rowspan="2" > # </td>
   <td width="2%" nowrap="nowrap" rowspan="2" > From Date </td>
   <td width="2%" nowrap="nowrap" rowspan="2" > To Date </td>
   <td width="2%" nowrap="nowrap" > Sub.</td>';
   $temp_sub_header1='<tr><td width="2%" nowrap="nowrap" > Staff</td>';

   $i=0;
   /////////////////////////////Header Stored in DB///////////////////////
   foreach($subject_wise_list as $sub_id => $sub_details)
   {
     $subject_details='<select name="sgroup_head_sub[]" id="sgroup_head_sub[]" class="form-control " onchange="callStaffGroup('.$i.')" style="min-width:80px;" ><option value="" title="1">--Subject--</option>';
     foreach($subject_list_array as $tsub_id => $tsub_name)
     {
       if($sub_id==$tsub_id)
       $subject_details.='<option value="'.$tsub_id.'" title="'.$tsub_name['batch'].'" selected >'.$tsub_name['name'].'</option>';
       else
       $subject_details.='<option value="'.$tsub_id.'" title="'.$tsub_name['batch'].'">'.$tsub_name['name'].'</option>';
     }
     $subject_details.='</select>';
     $tsub_department_details='<select name="sgroup_head_department_'.$i.'[]" id="sgroup_head_department_'.$i.'" class="form-control multiple_check" multiple="multiple"  onchange="callColChanges('.$i.')">';
     $dept_search_str='';
     if($sub_details['dept'])
     {
       $dept_str_list=explode(',',$sub_details['dept']);
       foreach($dept_str_list as $dname)
       {
         if(trim($dname))
         $dept_search_str.=" B.department='$dname' OR ";
       }
       if($dept_search_str)
       $dept_search_str=" AND (".substr($dept_search_str,0,-3).")";
     }
     $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1 $dept_search_str  ORDER BY A.staff_id ASC";
     $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
     if(mysqli_num_rows($result_staff)==0)
     {
       $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1  ORDER BY A.staff_id ASC";
       $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
     }
     $tt_sub_staff='';
     while(($row_staff=mysqli_fetch_array($result_staff))!=false)
     {
           $st_id=$row_staff['id'];
           $staff_id=$row_staff['staff_id'];
           $name_title=$row_staff['staff_title'];
           $staff_name=$row_staff['staff_name'];
           $staff_initial=$row_staff['staff_initial'];
           $st_label=stripslashes(trim($staff_id." | ".$name_title.'. '.$staff_name.' '.$staff_initial));

           if(in_array($st_id,$sub_details['staff'])==true){
             $tsub_department_details.='<option value="'.$st_id.'" selected >'.$st_label.'</option>';
             $subject_wise_list[$sub_id]['staff_list'][$st_id]=$st_label;
           }
           else
           $tsub_department_details.='<option value="'.$st_id.'" >'.$st_label.'</option>';
     }
     $tsub_department_details.='</select>';
    
     $topic_key=isset($subject_list_array[$sub_id]['rid']) && $subject_list_array[$sub_id]['rid']!=='' ? $subject_list_array[$sub_id]['rid'] : $sub_id;
     $topic_key_safe=mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], $topic_key);
     $sql_topic='SELECT A.id,A.name,B.name,B.id FROM basic_subject_unit AS A INNER JOIN  basic_subject_chapter AS B ON A.id=B.u_id WHERE  A.del=1 AND B.del=1 AND A.subject_id="'.$topic_key_safe.'"  ORDER BY B.name ASC';
     //echo $sql_topic;
    $htopic_details='';
    $result_topic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_topic);
               while(($row_topic=mysqli_fetch_array($result_topic))!=false)
            	   {
            	 	 	$unit_id=$row_topic[0];
            			$unit_name=$row_topic[1];
                        $topic_name=$row_topic[2];
                        $topic_id=$row_topic[3];
            			$unit_name=stripslashes($unit_name);
            			$topic_name=stripslashes($topic_name);
   /* if(in_array($topic_id,$topic_list)==true){
        $htopic_details.='<option value="'.$topic_id.'" selected>'.$unit_name.' | '.$topic_name.'</option>';
         }
        else
        {*/
          $htopic_details.='<option value="'.$topic_id.'">'.$unit_name.' | '.$topic_name.'</option>';
       // }
          
        }
     
     
     $temp_sub_header.='<td width="150" nowrap="nowrap" > '.$subject_details.' <textarea style="display:none" id="subject_header_'.$i.'">'.$htopic_details.'</textarea></td>';
     $temp_sub_header1.='<td  nowrap="nowrap" id="staff_mhead_'.$i.'">'.$tsub_department_details.' </td>';
     $i++;
   }
   /////////////////////////////Header Default///////////////////////
   for($i;$i<$f_tt_subject_count;$i++)
   {

       $subject_details='<select name="sgroup_head_sub[]" id="sgroup_head_sub[]" class="form-control " onchange="callStaffGroup('.$i.')" style="min-width:80px;"><option value="" title="1">--Subject--</option>';
       foreach($subject_list_array as $tsub_id => $tsub_name)
       {
         $subject_details.='<option value="'.$tsub_id.'" title="'.$tsub_name['batch'].'">'.$tsub_name['name'].'</option>';
       }
       $subject_details.='</select>';

   $temp_sub_header.='<td width="150" nowrap="nowrap" > '.$subject_details.' <textarea style="display:none" id="subject_header_'.$i.'">'.$htopic_details.'</textarea></td>';
   $temp_sub_header1.='<td nowrap="nowrap" id="staff_mhead_'.$i.'"><select name="sgroup_head_department_'.$i.'[]" id="sgroup_head_department_'.$i.'" class="form-control multiple_check" multiple="multiple"  onchange="callColChanges('.$i.')"></select></td>';
   }
   $temp_sub_header.='</tr>';
   $temp_sub_header1.='</tr>';
   /////////////////////////////Header End///////////////////////

  /////////////////////////////Body Start///////////////////////

  $sql_tsub="SELECT DISTINCT(from_date), to_date  FROM timetable_tb WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' $period_search_string  ORDER BY from_date ASC";
  $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
  $scount=0;
  while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
  {
    $s_from_date=$row_tt[0];
    $s_to_date=$row_tt[1];


    $tt_from_date=$s_from_date;
    $tt_to_date=$s_to_date;
    if($tt_from_date && $tt_from_date!='0000-00-00')
    $tt_from_date=date('d-m-Y',strtotime($tt_from_date));
    else
    $tt_from_date='';

    if($tt_to_date && $tt_to_date!='0000-00-00')
    $tt_to_date=date('d-m-Y',strtotime($tt_to_date));
    else
    $tt_to_date='';

    $temp_sub_list.='<tr >
    <td rowspan="2" >'.($scount+1).'</td>
    <td rowspan="2" ><input type="text" name="fdate[]" id="fdate_'.$scount.'" class="form-control calendar" value="'.$tt_from_date.'" /></td>
    <td rowspan="2" ><input type="text" name="tdate[]" id="tdate_'.$scount.'" class="form-control calendar" value="'.$tt_to_date.'" /></td>
    <td bgcolor="#F4F4F4" >Batch</td>';
    $temp_sub_list_1='<tr><td>Staff</td>';
    $temp_sub_list_0='<tr><td>Topic</td>';

    $i=0;
    /////////////////////////////Body Stored in DB///////////////////////
    foreach($subject_wise_list as $sub_id => $sub_details)
    {

       $sql_bch=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT batch_no, staff_id,topic_id FROM timetable_tb WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' AND subject_id='$sub_id' AND from_date='$s_from_date' AND to_date='$s_to_date' $period_search_string  ");
        $row_bch=mysqli_fetch_array($sql_bch);
        $tt_batch_no=$row_bch['batch_no'];
        $tt_staff_id=$row_bch['staff_id'];
$tt_topic_id=$row_bch['topic_id'];

        $tt_staff_id_list=explode(',',$tt_staff_id);
        $tt_batch_no_list=explode(',',$tt_batch_no);
        $tt_topic_list=explode(',',$tt_topic_id);


      $tsub_batch_details='';
      $tsub_staff_details='';
      $ttopic_details='';
      $tmp_btch_no=$subject_list_array[$sub_id]['sname'];
      $tot_batch_str=$sub_details['batch'];
      if($tot_batch_str==1)
        $tsub_batch_details='<input name="tsub_batch_'.$scount.'_'.$i.'[]" id="tsub_batch_'.$scount.'_'.$i.'" type="hidden" value="'.$tot_batch_str.'">';
      else if($tot_batch_str>1){
        $tsub_batch_details='<select name="tsub_batch_'.$scount.'_'.$i.'[]" id="tsub_batch_'.$scount.'_'.$i.'" class="form-control multiple_check" multiple="multiple" >';
        $bt_tmp='A';
        for($bt=1;$bt<=$tot_batch_str;$bt++)
        {
          if(in_array($bt,$tt_batch_no_list)==true)
          {
            $tsub_batch_details.='<option value="'.$bt.'" selected >'.$bt_tmp.'</option>';
            $tmp_btch_no.=" <small>(#".$bt_tmp.")</small>";
          }
          else
            $tsub_batch_details.='<option value="'.$bt.'">'.$bt_tmp.'</option>';
            $bt_tmp++;
        }
        $tsub_batch_details.='</select>';
      }

//Topic//

        $ttopic_details='<select name="ttopic_'.$scount.'_'.$i.'[]" id="ttopic_'.$scount.'_'.$i.'" class="form-control multiple_check" multiple="multiple" >';
       
      $topic_key=isset($subject_list_array[$sub_id]['rid']) && $subject_list_array[$sub_id]['rid']!=='' ? $subject_list_array[$sub_id]['rid'] : $sub_id;
      $topic_key_safe=mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], $topic_key);
      $sql_topic="SELECT A.id,A.name,B.name,B.id FROM basic_subject_unit AS A INNER JOIN  basic_subject_chapter AS B ON A.id=B.u_id WHERE  A.del=1 AND A.subject_id='$topic_key_safe' AND B.del=1  ORDER BY B.name ASC";
    $result_topic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_topic);
               while(($row_topic=mysqli_fetch_array($result_topic))!=false)
            	   {
            	 	 	$unit_id=$row_topic[0];
            			$unit_name=$row_topic[1];
                        $topic_name=$row_topic[2];
                        $topic_id=$row_topic[3];
            			$unit_name=stripslashes($unit_name);
            			$topic_name=stripslashes($topic_name);
      $topic_list_array[$topic_id]['topic_id']=$topic_id;
      $topic_list_array[$topic_id]['unit_name']=$unit_name;
      $topic_list_array[$topic_id]['topic_name']=$topic_name;
      if(in_array($topic_id,$tt_topic_list)==true)
        {
      $ttopic_details.='<option value="'.$topic_id.'" selected >'.$unit_name.' | '.$topic_name.'</option>';
          }
      else
        $ttopic_details.='<option value="'.$topic_id.'">'.$unit_name.' | '.$topic_name.'</option>';
          
        }
        $ttopic_details.='</select>';
    



      $tt_sub_staff='';
      if(sizeof($subject_wise_list[$sub_id]['staff_list'])>1)
      {
          $tsub_staff_details='<select name="tsub_staff_'.$scount.'_'.$i.'[]" id="tsub_staff_'.$scount.'_'.$i.'" class="form-control multiple_check" multiple="multiple" >';
          foreach($subject_wise_list[$sub_id]['staff_list'] as $s_stf => $s_stfl)
          {
            if(in_array($s_stf,$tt_staff_id_list)==true)
            {
              $tsub_staff_details.='<option value="'.$s_stf.'" selected >'.$s_stfl.'</option>';
              $tt_sub_staff.=$s_stf.', ';
            }
            else
              $tsub_staff_details.='<option value="'.$s_stf.'">'.$s_stfl.'</option>';
          }
          $tsub_staff_details.='</select>';
      }
      else {
        $stf_id='';
        foreach($subject_wise_list[$sub_id]['staff_list'] as $s_stf => $s_stfl){
        $stf_id=$s_stf; break;}
        $tsub_staff_details='<input name="tsub_staff_'.$scount.'_'.$i.'[]" id="tsub_staff_'.$scount.'_'.$i.'" type="hidden" value="'.$stf_id.'">';
        $tt_sub_staff.=$stf_id.', ';
      }

      $tt_sub_staff=substr($tt_sub_staff,0,-2);
      $temp_sub_list1[]="<strong>$tmp_btch_no:</strong><small> $tt_sub_staff</small><br>";
$temp_sub_list_0.='<td bgcolor="#F4F4F4" id="td_topic_'.$scount.'_'.$i.'">'.$ttopic_details.' </td>';
      $temp_sub_list.='<td bgcolor="#F4F4F4" id="td_batch_'.$scount.'_'.$i.'">'.$tsub_batch_details.' </td>';
      $temp_sub_list_1.='<td id="td_staff_'.$scount.'_'.$i.'">'.$tsub_staff_details.'</td>';
      $i++;
    }
    /////////////////////////////Body Default///////////////////////
    for($i;$i<$f_tt_subject_count;$i++)
    {

      $tsub_batch_details='';
      $tot_batch_str=$sub_details['batch'];
      if($tot_batch_str==1)
        $tsub_batch_details='<input name="tsub_batch_'.$scount.'_'.$i.'[]" id="tsub_batch_'.$scount.'_'.$i.'" type="hidden" value="'.$tot_batch_str.'">';
      else if($tot_batch_str>1){
        $tsub_batch_details='<select name="tsub_batch_'.$scount.'_'.$i.'[]" id="tsub_batch_'.$scount.'_'.$i.'" class="form-control multiple_check1" multiple="multiple" >';
        $bt_tmp='A';
        for($bt=1;$bt<=$tot_batch_str;$bt++)
        {
            $tsub_batch_details.='<option value="'.$bt.'">'.$bt_tmp.'</option>';
            $bt_tmp++;
        }
        $tsub_batch_details.='</select>';
      }

$temp_sub_list_0.='<td bgcolor="#F4F4F4" id="td_topic_'.$scount.'_'.$i.'">'.$ttopic_details.' </td>';
      $temp_sub_list.='<td bgcolor="#F4F4F4"  id="td_batch_'.$scount.'_'.$i.'">'.$tsub_batch_details.' </td>';
      $temp_sub_list_1.='<td id="td_staff_'.$scount.'_'.$i.'">  </td>';
    }
    $temp_sub_list.='</tr>'.$temp_sub_list_1.'</tr>';
    $scount++;
  }



  /////////////////////////////Body End///////////////////////
  if($temp_sub_list=='')
  {
    $temp_sub_list.='<tr >
    <td rowspan="2" >1</td>
    <td rowspan="2" ><input type="text" name="fdate[]" id="fdate_0" class="form-control calendar" /></td>
    <td rowspan="2" ><input type="text" name="tdate[]" id="tdate_0" class="form-control calendar" /></td>
    <td bgcolor="#F4F4F4" >Batch</td>';
    $temp_sub_list_1='<tr><td>Staff</td>';
    $temp_sub_list_0='<tr><td>Topic</td>';
    /////////////////////////////Body row zero///////////////////////
    for($i=0;$i<$f_tt_subject_count;$i++)
    {
     $temp_sub_list_0.='<td bgcolor="#F4F4F4" id="td_topic_0_'.$i.'" > </td>';
     $temp_sub_list.='<td bgcolor="#F4F4F4" id="td_batch_0_'.$i.'" > </td>';
     $temp_sub_list_1.='<td id="td_staff_0_'.$i.'" >  </td>';
    }
    $temp_sub_list.='</tr>'.$temp_sub_list_1.'</tr>';
  }

   $temp_sub_list=$temp_sub_header.$temp_sub_header1.$temp_sub_list;

  }
  else {
  $sql_tsub="SELECT DISTINCT(subject_id), batch_no, staff_id, from_date, to_date, period_type, subject_count,topic_id FROM timetable_tb WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' $period_search_string  ORDER BY from_date ASC";
  $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
  $scount=0;
  while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
  {
    $tt_id=$row_tt['id'];
    $tt_subject_id=$row_tt['subject_id'];
    $tt_batch_no=$row_tt['batch_no'];
    $tt_staff_id=$row_tt['staff_id'];
    $tt_from_date=$row_tt['from_date'];
    $tt_to_date=$row_tt['to_date'];
    $tt_period_type=$row_tt['period_type'];
    $tt_subject_count=$row_tt['subject_count'];
    $tt_topic=$row_tt['topic_id'];

    if($f_tt_period_type===''){
    $f_tt_period_type=$tt_period_type;
    $sql_scount=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(subject_id)  FROM timetable_tb WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$semester_name' AND academic_type='$academic_type' $period_search_string ");
    $f_tt_subject_count=mysqli_num_rows($sql_scount);
    }




    if($tt_from_date && $tt_from_date!='0000-00-00')
    $tt_from_date=date('d-m-Y',strtotime($tt_from_date));
    else
    $tt_from_date='';

    if($tt_to_date && $tt_to_date!='0000-00-00')
    $tt_to_date=date('d-m-Y',strtotime($tt_to_date));
    else
    $tt_to_date='';

    $tt_staff_id_list=explode(',',$tt_staff_id);
    $tt_batch_no_list=explode(',',$tt_batch_no);
    $tt_topic_list=explode(',',$tt_topic);
    $tt_sub_combine=$tt_subject_id;

    $subject_details='<select name="tsub_id[]" id="tsub_id[]" class="form-control " onchange="callStaff('.$scount.')" ><option value="">--Subject--</option>';
    $dept_str='';
    $tot_batch_str=1;
    foreach($subject_list_array as $tsub_id => $tsub_name)
    {
      if($tt_sub_combine==$tsub_id){
        $dept_str=$tsub_name['dept'];
        $tot_batch_str=$tsub_name['batch'];
        $subject_details.='<option value="'.$tsub_id.'" selected >'.$tsub_name['name'].'</option>';
        $subj_id=$tsub_id;
      }
      else
      $subject_details.='<option value="'.$tsub_id.'">'.$tsub_name['name'].'</option>';
      
    }
    $subject_details.='</select>';

$topic_list_string='<select name="ttopic_'.$scount.'[]" id="ttopic_'.$scount.'" class="form-control multiple_check" multiple="multiple" >';
    $topic_key=isset($subject_list_array[$subj_id]['rid']) && $subject_list_array[$subj_id]['rid']!=='' ? $subject_list_array[$subj_id]['rid'] : $subj_id;
    $topic_key_safe=mysqli_real_escape_string($GLOBALS["__CIS_MYSQLI"], $topic_key);
    $sql_topic='SELECT A.id,A.name,B.name,B.id FROM basic_subject_unit AS A INNER JOIN  basic_subject_chapter AS B ON A.id=B.u_id WHERE  A.del=1 AND B.del=1 AND A.subject_id="'.$topic_key_safe.'" ORDER BY B.name ASC';
    $result_topic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_topic);
               while(($row_topic=mysqli_fetch_array($result_topic))!=false)
            	   {
            	 	 	$unit_id=$row_topic[0];
            			$unit_name=$row_topic[1];
                        $topic_name=$row_topic[2];
                        $topic_id=$row_topic[3];
            			$unit_name=stripslashes($unit_name);
            			$topic_name=stripslashes($topic_name);
      $topic_list_array[$topic_id]['topic_id']=$topic_id;
      $topic_list_array[$topic_id]['unit_name']=$unit_name;
      $topic_list_array[$topic_id]['topic_name']=$topic_name;
      $c_topic=$unit_name.' | '.$topic_name;
      if(in_array($topic_id,$tt_topic_list)==true)
        {
              $tmp_batch_no.=" <small>(#".$c_topic.")</small>";
       $topic_list_string.='<option value="'.$topic_id.'" selected>'.$unit_name.' | '.$topic_name.'</option>';
      }else{
        $topic_list_string.='<option value="'.$topic_id.'">'.$unit_name.' | '.$topic_name.'</option>';  
      }
    }
    $topic_list_string.='</select>';




    $tsub_batch_details='';
    $tmp_btch_no=$subject_list_array[$tt_subject_id]['sname'];
    if($tot_batch_str==1)
      $tsub_batch_details='<input name="tsub_batch_'.$scount.'[]" id="tsub_batch_'.$scount.'" type="hidden" value="'.$tot_batch_str.'">';
    else if($tot_batch_str>1){
      $tsub_batch_details='<select name="tsub_batch_'.$scount.'[]" id="tsub_batch_'.$scount.'" class="form-control multiple_check" multiple="multiple" >';
      $bt_tmp='A';
      for($bt=1;$bt<=$tot_batch_str;$bt++)
      {
        if(in_array($bt,$tt_batch_no_list)==true)
        {
        $tmp_btch_no.=" <small>(#".$bt_tmp.")</small>";
          $tsub_batch_details.='<option value="'.$bt.'" selected >'.$bt_tmp.'</option>';
        }
        else
          $tsub_batch_details.='<option value="'.$bt.'">'.$bt_tmp.'</option>';
          $bt_tmp++;
      }
      $tsub_batch_details.='</select>';
    }

    $tsub_department_details='<select name="tsub_department_'.$scount.'[]" id="tsub_department_'.$scount.'" class="form-control multiple_check" multiple="multiple" >';
    $dept_search_str='';
    if($dept_str)
    {
      $dept_str_list=explode(',',$dept_str);
      foreach($dept_str_list as $dname)
      {
        if(trim($dname))
        $dept_search_str.=" B.department='$dname' OR ";
      }
      if($dept_search_str)
      $dept_search_str=" AND (".substr($dept_search_str,0,-3).")";
    }
    $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1 $dept_search_str  ORDER BY A.staff_id ASC";
    $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
    if(mysqli_num_rows($result_staff)==0)
    {
      $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1  ORDER BY A.staff_id ASC";
      $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
    }
    $tt_sub_staff='';
    while(($row_staff=mysqli_fetch_array($result_staff))!=false)
    {
          $st_id=$row_staff['id'];
          $staff_id=$row_staff['staff_id'];
          $name_title=$row_staff['staff_title'];
          $staff_name=$row_staff['staff_name'];
          $staff_initial=$row_staff['staff_initial'];
          $st_label=stripslashes(trim($staff_id." | ".$name_title.'. '.$staff_name.' '.$staff_initial));

          if(in_array($st_id,$tt_staff_id_list)==true){
            $tsub_department_details.='<option value="'.$st_id.'" selected >'.$st_label.'</option>';
            $tt_sub_staff.=$staff_id.', ';
          }
          else
          $tsub_department_details.='<option value="'.$st_id.'" >'.$st_label.'</option>';
    }
    $tsub_department_details.='</select>';
    $tt_sub_staff=substr($tt_sub_staff,0,-2);
    $temp_sub_list1[]="<strong>$tmp_btch_no:</strong><small> $tt_sub_staff</small><br>";

    $temp_sub_list.='<tr>
    <td>'.($scount+1).'</td>
    <td>'.$subject_details.'
    <input name="tt_id[]" type="hidden" value="'.$tt_id.'" /></td>
    <td id="topic_con_'.$scount.'">'.$topic_list_string.'</td>
    <td id="batch_con_'.$scount.'">'.$tsub_batch_details.'</td>
    <td id="dept_con_'.$scount.'">'.$tsub_department_details.'</td>
    <td><input type="text" name="fdate[]" id="fdate_'.$scount.'" class="form-control calendar" value="'.$tt_from_date.'" /></td>
    <td><input type="text" name="tdate[]" id="tdate_'.$scount.'" class="form-control calendar" value="'.$tt_to_date.'" /></td>
    <td>'.$room.'</td>
    </tr>';


    $scount++;
  }
  if($temp_sub_list=='')
  $temp_sub_list='
  <tr>
  <td>1</td>
  <td><select name="tsub_id[]" id="tsub_id[]" class="form-control " onchange="callStaff(0)" ><option value="">--Subject--</option>'.$subject_list_string.'</select></td>
  <td id="topic_con_0"></td>
  <td id="batch_con_0"></td>
  <td id="dept_con_0"></td>
  <td><input type="text" name="fdate[]" id="fdate_0" class="form-control calendar" /></td>
  <td><input type="text" name="tdate[]" id="tdate_0" class="form-control calendar" /></td>
  </tr>';
  $temp_sub_list='<tr bgcolor="#F4F4F4"><td width="2%" nowrap="nowrap" >#  </td> <td width="35%" nowrap="nowrap" >Subject  </td><td width="35%" nowrap="nowrap" >Topic  </td><td width="10%" nowrap="nowrap" >Batch</td> <td width="30%" nowrap="nowrap" >Staff </td><td width="10%" nowrap="nowrap" >From </td><td width="10%" nowrap="nowrap" >To </td> </tr>'.$temp_sub_list;
  }

  $c1=$c2='';
  if($f_tt_period_type==1)
  $c2=' checked ';
  else
  $c1=' checked ';

  $fresult[0]=$period_day_str.'<table border="0" cellspacing="0" cellpadding="5"  class="table table-bordered" style="margin:0px;"><tr><td width="30%" height="30" valign="top"><strong>Day & Peroid</strong></td><td width="70%" >'.$period_search_label.'</td></tr><tr><td width="30%" height="30" valign="top"><strong>Type</strong></td><td width="70%" ><label> <input name="period_type" id="period_type" type="radio" onclick="tsubject_types()" value="0" '.$c1.' /> Single </label>
  <label> <input name="period_type" type="radio" onclick="tsubject_types()" value="1" '.$c2.' /> Combined </label> </td></tr></table>
  <span   id="prd_count"  style="'.($c1?'display:none;':'').'"><table border="0" cellspacing="0" cellpadding="5"  class="table table-bordered" style="margin:0px; " >
  <tr><td width="30%" height="30" valign="top"><strong>No. of Subject</strong></td><td width="70%" >
  <input name="total_subject" id="total_subject" type="text" class="form-control dtime" value="'.$f_tt_subject_count.'" onkeyup="tsubject_types()"/> </td></tr></table></span><span  id="btn_go" style="display:none;"><table border="0" cellspacing="0" cellpadding="5"  class="table table-bordered" style="margin:0px;">  <tr ><td width="30%" height="30" valign="top"><strong> </strong></td><td width="70%" ><button name="call_entry" type="button" class="btn btn-sm btn-info" onclick="callUpdate(\''.$teopt.'\',1)">Go</button> </td></tr></table></span><span id="tt_entry"><table  border="0" cellspacing="0" cellpadding="5" id="mySubTable" class="table table-bordered" style="margin:0px;">  '.$temp_sub_list.' </table><table width="53%" border="0" cellspacing="0" cellpadding="5"  class="table" style="margin:0px;"> <tr > <td width="100%" height="30" class="text-right"><input name="button3" type="button" class="btn btn-sm btn-primary" onclick="tsubject_addRow(\''.$f_tt_period_type.'\')" value="+" /> &nbsp; <input name="button3" type="button" class="btn btn-sm btn-primary" onclick="tsubject_deleteRow(\''.$f_tt_period_type.'\')" value="-" /></td></tr></table>

<div class="col-sm-offset-2 col-sm-6 padding-tb15">
<button class="btn btn-info btn-md " type="button" onclick="closeTimetable()" value="Cancel" name="Cancel" >&lt; &lt; Back</button>
&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;
<button class="btn btn-danger btn-lg" type="button" onclick="saveTimetable()" value="Save" name="Save" >   Save   </button>


</div> </span>
';

  $temp_sub_list2='';
  if(sizeof($temp_sub_list1)>5)
  {
    for($t=0;$t<5;$t++)
    {
      $temp_sub_list2.=$temp_sub_list1[$t];
    }
    $temp_sub_list2.="+".(sizeof($temp_sub_list1)-5)." more...";
  }
  else
  $temp_sub_list2=implode('',$temp_sub_list1);

  $fresult[1]=$temp_sub_list2;

 return $fresult;
}
 ?>
