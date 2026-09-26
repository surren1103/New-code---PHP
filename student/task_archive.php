<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
include('taskquestion.php'); 
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 

if(INSTITUTION_TYPE=='school'){
             
     $sql_search="SELECT * FROM student_profile_tb WHERE del=1 AND admission_no='$a_username' ";
     $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
     $row_stu=mysqli_fetch_array($result_search);
     $u_sid=$row_stu['id'];
     $u_admission_no=$row_stu['admission_no'];
     $u_course_id=$row_stu['course_id'];
     $u_uregister_no=$row_stu['uregister_no'];
     $u_register_no=$row_stu['register_no'];
     $u_student_name=trim($row_stu['student_name'].' '.$row_stu['student_initial']);
    

     $ref_academic_year=SCH_ACADEMIC_YEAR;
      
     $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.course_id, A.section_name, B.name FROM student_academic_tb AS A INNER JOIN 
     basic_setup_class AS B ON A.course_id=B.id  WHERE A.del=1 AND  A.s_id='$u_sid'  AND A.academic_year='$ref_academic_year' ");
     $row_ac=mysqli_fetch_array($sql_ac); 
     $class_id=$row_ac[0];
     $section_name=$row_ac[1];
     $class_name=$row_ac[2]; 
}
else{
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
     
    //  echo $bs_course_name;
    
    //  if(ISINTERN)
    //  {
    //   $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' AND current_year='$bs_course_duration' AND course_id='$u_course_id'");
    //   $row_ac=mysqli_fetch_array($sql_ac);
    //   $ua_id =$row_ac['id'];
    //   $ua_current_year=$row_ac['current_year'];
    //   $ua_academic_type=$row_ac['academic_batch'];
    //   $ua_academic_year=$row_ac['academic_year'];
    //   if($ua_current_year)
    //   {
    //   $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$u_course_id.'" AND academic_year="'.$ua_academic_year.'" AND current_year="'.$ua_current_year.'" AND academic_type="'.$ua_academic_type.'" AND ( roll_no="'.$u_register_no.'" OR roll_no LIKE "'.$u_register_no.',%" OR roll_no LIKE "%,'.$u_register_no.'" OR roll_no LIKE "%,'.$u_register_no.',%") AND del=1'));
    //     $ref_student_batch=$sql_batch[0];
    //     $ref_academic_year=$ua_academic_year;
    //     $ref_course_name=$bs_course_name;
    //     $ref_course_id=$u_course_id;
    //     $semester_name_ref=$ua_current_year;
    //     $ref_academic_type=$ua_academic_type;
    //   }
    
    //  }
     ////////////////////////////For Regular Student/////////////////
     if($ua_current_year=='')
     {
     $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
     $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
     $row_c_academic=mysqli_fetch_array($result_c_academic);
     $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
     $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
     $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
    $academic_oesem_array['U.G']['regular']=$row_c_academic['ug_odd_even_sem'];
    $academic_oesem_array['U.G']['additional']=$row_c_academic['uga_odd_even_sem'];
    $academic_oesem_array['P.G']['regular']=$row_c_academic['pg_odd_even_sem']; 
     $ac_year=$academic_year_array[$bs_course_name]['regular']; 
     $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
     if(ISADDITIONAL){
      $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$bs_course_name]['additional']."' AND academic_batch='additional'))";   
     } 
     $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC ");
    //  echo "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC ";
     $row_ac=mysqli_fetch_array($sql_ac);
     $ua_id =$row_ac['id'];
     $ua_current_year=$row_ac['current_year'];
     $ua_academic_type=$row_ac['academic_type'];
     $ua_academic_batch=$row_ac['academic_batch'];
     $ac_year=$row_ac['academic_year']; 
     $ref_academic_year=$ac_year;
     $ref_course_name=$bs_course_name;
     $ref_course_id=$u_course_id;
     $ref_current_year=$ua_current_year;
     $ref_academic_type=$ua_academic_batch;
     $ref_semester_no=($ua_current_year-1)+$academic_oesem_array[$bs_course_name][$ua_academic_type];
     }
}
$exam_id=$_REQUEST['r'];
$exam_key=$_REQUEST[i];
$allow_flag=0;
$c_date_time=$a_user_dt;
$exam_details=array();
 
//  echo $c_date_time;
 
 $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM activity_time_tb WHERE id=1')); 
$t_from_time=$c_date.' '.$sql_dt['from_time'];
$t_to_time=$c_date.' '.$sql_dt['to_time'];

 if(INSTITUTION_TYPE=='school')
$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$ref_academic_year' AND A.course_id='$class_id'  AND A.section_name='$section_name'  AND B.del=1   ORDER BY A.subject_order ASC";
else 
$sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department,B.short_subject_name FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$ref_academic_year' AND A.course_id='$ref_course_id' AND A.semester_no='$ref_semester_no' AND B.del=1  ORDER BY A.subject_order ASC";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
$subject_name_list=array();
$slist=array();

// echo $sql_sub;
while(($row_sub=mysqli_fetch_array($result_sub))!=false)
{ 
    $t_subject_id=$row_sub[2];
    $t_subject_name=$row_sub[3];
    $t_subject_sname=$row_sub[8];
    $subject_name_list[$t_subject_id]=stripslashes($t_subject_name)." | ".$t_subject_sname;
    $slist[$t_subject_id]='';
}              
 
  if(INSTITUTION_TYPE=='school'){  
     
   $class_search_str=$class_id.'___'.$section_name;    
   $sql='SELECT subject_id, count(id) FROM  activity_task_tb WHERE del=1  
        AND ((course_id="'.$class_id.'"
        AND section_name="'.$section_name.'")
        OR (class_list="'.$class_search_str.'" OR class_list LIKE "'.$class_search_str.':::%" OR class_list LIKE "%:::'.$class_search_str.'" OR class_list LIKE "%:::'.$class_search_str.':::%") 
        )
        AND academic_year="'.$ref_academic_year.'"  
        AND to_date<"'.$c_date_time.'" group by subject_id ';  
}
else{ 
   $sql='SELECT subject_id, count(id) FROM  activity_task_tb WHERE del=1  
    AND course_id="'.$ref_course_id.'"
    AND course_type="'.$ref_academic_type.'"
    AND academic_year="'.$ref_academic_year.'"
    AND current_year="'.$ref_current_year.'"
    AND semester_no="'.$ref_semester_no.'" 
    AND to_date<"'.$a_user_dt.'" group by subject_id  '; 
}
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);  
$active=' class="active"';
$scount=0;
$subject_id=$_REQUEST['sid'];
$ref_Subject_id='';
while(($row_sub=mysqli_fetch_array($result_sub))!=false)
{ 
    $t_subject_id=$row_sub[0];
    $t_subject_count=$row_sub[1];
    $subj_checking_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT * FROM `basic_subject_tt_tb` WHERE `id` = '$t_subject_id' AND del=1 "));
        if($subj_checking_count>0)
        {
    
            $acls='';
            if($subject_id==$t_subject_id && $t_subject_id){
               $ref_subject_id=' AND subject_id="'.$t_subject_id.'" ';
               $news_link_details='sid='.$t_subject_id.'&';
               $acls=$active;
               $active="";
            }
            if($t_subject_id)
            $slist[$t_subject_id].="<li".$acls."><a href='task_archive.php?sid=".$t_subject_id."'>".$subject_name_list[$t_subject_id]."</a></li>";
            $scount++;
        }
     
} 
$subject_archive=implode('',$slist);
if($scount>1)
$subject_archive="<li".$active."><a href='task_archive.php'>All Subjects</a></li>".$subject_archive;

$content_panel='<div class="row "> 
    <div  class="col-sm-12">
    <ul class="pagination pagination-sm pull-right">';
    
    $current_date=date('Y-m-d');
    
    $sql='SELECT * FROM  activity_task_tb WHERE del=1  
    AND course_id="'.$ref_course_id.'"
    AND course_type="'.$ref_academic_type.'"
    AND academic_year="'.$ref_academic_year.'"
    AND current_year="'.$ref_current_year.'"
    AND semester_no="'.$ref_semester_no.'"
    AND ((exam_date!="0000-00-00" AND exam_date<"'.$current_date.'" 
    AND to_date<"'.$c_date_time.'")
    OR ( exam_date="0000-00-00" AND is_active=1 
    AND to_date< "'.$c_date_time.'" ) )
    '.$ref_subject_id.'
    order BY class_from DESC, from_date DESC'; 
    
    // echo $sql; 
    
    $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql));
    $limit=10;
    $start=0;
    $page=$_REQUEST['page'];
    $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
    if($pagenation_details[1])
    $start=$pagenation_details[1];
    
    if(($start+$limit)>$total_pages)
    $current_count=$total_pages;
    else
    $current_count=($start+$limit);
    if($total_pages>0 && $scount>0)
    $content_panel.='Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
    else
    $content_panel.='Showing 0 to 0 of 0 entries';
    
    $content_panel.='</ul></div> </div>';
    
    $content_panel.='<div class="panel-group" >'; 
    
    
    
    $sql='SELECT * FROM  activity_task_tb WHERE del=1  
    AND course_id="'.$ref_course_id.'"
    AND course_type="'.$ref_academic_type.'"
    AND academic_year="'.$ref_academic_year.'"
    AND current_year="'.$ref_current_year.'"
    AND semester_no="'.$ref_semester_no.'"
    AND ((exam_date!="0000-00-00" AND exam_date<"'.$current_date.'"
    AND to_date<"'.$c_date_time.'")
    OR ( exam_date="0000-00-00" AND is_active=1 
    AND to_date< "'.$c_date_time.'" ) )
    '.$ref_subject_id.'
    order BY class_from DESC, from_date DESC 
    LIMIT '.$start.','.$limit; 
    
    // echo $sql;
    
    $sql_question=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    $counter=0;
    while(($rows=mysqli_fetch_array($sql_question))!=false)
    { 
        $exam_id = $rows['id'];
        $r_exam_name=$rows['exam_name'];
        $r_exam_date=$rows['exam_date'];
        $r_course_id=$rows['course_id'];
        $r_course_type=$rows['course_type'];
        $r_academic_year=$rows['academic_year'];
        $r_current_year=$rows['current_year'];
        $r_semester_no=$rows['semester_no'];
        $r_subject_id=$rows['subject_id'];
        $r_chapter_list=explode(',',$rows['chapter_list']);
        $rc_from=$rows['from_date'];
        $rc_to=$rows['to_date'];
        $is_active=$rows['is_active']; 
        $exam_date=$rows['exam_date']; 
        $total_question=$rows['total_question'];  
        $r_class_info=trim($rows['class_info']);
        $r_handle_link=trim($rows['handle_link']);
        $r_material_link1=trim($rows['material_link1']);
        $r_material_link2=trim($rows['material_link2']); 
        $r_material_embed=trim($rows['material_embed']);
        $r_material_attach=trim($rows['material_attach']); 
        $r_assignment_link=trim($rows['assignment_link']);
        $r_assignment_upload=trim($rows['assignment_upload']);
        $r_assignment_info=trim($rows['assignment_info']);
        $r_total_time=trim($rows['total_time']);  
        $r_created_by=$rows['created_by'];
        $td=explode(':',$r_total_time);
        $test_duration=($td[0]*60*60)+($td[1]*60)+$td[2];  
        $r_class_info=stripslashes($r_class_info);
        $r_handle_link=stripslashes($r_handle_link); 
        $r_material_link1=stripslashes($r_material_link1); 
        $r_material_link2=stripslashes($r_material_link2); 
        $r_assignment_link=stripslashes($r_assignment_link);
        $r_assignment_info=stripslashes($r_assignment_info); 
        $r_material_embed=stripslashes($r_material_embed); 
        $r_material_attach=stripslashes($r_material_attach);
        
        $r_exam_period=$rows['exam_period'];
        
        //for checking purpose
        
        $subj_checking_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT * FROM `basic_subject_tt_tb` WHERE `id` = '$r_subject_id' AND del=1 "));
        if($subj_checking_count>0)
        {
        
        
         $r_embed_in='';
        if(strpos($r_material_embed,'sdrawapi')==true)$r_embed_in=' in';
        $r_material_attach_str='';
        if($r_material_attach){
            $r_material_attach_list=explode(":::",$r_material_attach);
            $atcount=0; 
            foreach($r_material_attach_list as $attach){
                $r_material_attach_str.='<a href="redirect.php?url='.urlencode('files/elearn/'.$attach).'" target="_blank" class="btn btn-ls btn-danger">Attach '.(++$atcount).'</a> ';
            }
        }
        
   $general_attach_li='';     
   if($r_assignment_upload==1){     
         $sql_att_v=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  activity_assignment_tb WHERE del=1 AND exam_id="'.$exam_id.'" AND register_no="'.$u_register_no.'" ORDER BY id ASC'); 
    $general_attach_li = '<div style="width:100%">';
    $result_att_v=mysqli_num_rows($sql_att_v);
    while(($row_att_v=mysqli_fetch_array($sql_att_v))!=false)
    {
        $att_id=$row_att_v['id'];
        $r_assignment_attach=$row_att_v['assignment_attach'];
        $eatt_id=$att_id.'___'.md5('_ass_id_'.$att_id);
        
       if ($r_assignment_attach != "") {
 //' . substr($r_assignment_attach,-8) . '
   $general_attach_li .= '
<div id="' . $eatt_id . '" class="channel_con" style="width: 180px;height: 140px;border: 1px solid #999;float:left;padding:5px;margin:5px;">
<div  style="float:left;padding-right:5px;" title="View">
' . (trim($r_assignment_attach) ? '<a href="redirect.php?url='.urlencode('files/student_assignment/'.$r_assignment_attach).'" target="_blank"><img src="../files/student_assignment/' . $r_assignment_attach . '" class="img_photo" width="150" height="130" /></a>'  : '') . '</div>
<div title="Delete"  style="cursor:pointer;" class="a_remove" onclick="callFileUploaderRemove(\''.$eatt_id.'\',\'1\')"><i class="icon-remove"></i></div>
</div>';
               }
           }  
        
        $general_attach_li .= '</div>';
   }
        
        // echo $exam_date;
        
        if($exam_date!='0000-00-00'){
        if($staff_list_array[$r_created_by]==''){
            $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A  WHERE A.del=1   AND A.staff_id='$r_created_by' ";
             $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
             while(($row_staff=mysqli_fetch_array($result_staff))!=false)
             {
               $st_id=$row_staff['id'];
               $staff_id=$row_staff['staff_id'];
               $name_title=$row_staff['staff_title'];
               $staff_name=$row_staff['staff_name'];
               $staff_initial=$row_staff['staff_initial'];
               $st_label=stripslashes(trim($name_title.'. '.$staff_initial.' '.$staff_name));
               $staff_list_array[$r_created_by]=$st_label;
             }
        }
         
        $created_by= $staff_list_array[$r_created_by];        
        $r_cls_from=$rows['class_from'];
        $r_cls_to=$rows['class_to'];
        $r_ass_from=$rows['asmt_from'];
        $r_ass_to=$rows['asmt_to'];
        $rc_from=$rows['from_date'];
        $rc_to=$rows['to_date'];
        
         
        }
        
        // echo $r_cls_from."-".$r_cls_to."-".$r_ass_from."-".$r_ass_to."-".$rc_from."-".$rc_to."
        // <br>";
       
        
        $test_duration=strtotime(($rc_to!='0000-00-00 00:00:00'?$rc_to:date('Y-m-d H:i:s',strtotime("+1 day"))));
        
       
         
        $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$r_academic_year' AND A.course_id='$r_course_id' AND A.semester_no='$r_semester_no' AND B.del=1 AND B.id='$r_subject_id' ORDER BY A.subject_order ASC";
        $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
        $row_tsection=mysqli_fetch_array($result_sub); 
        $t_subject_id=$row_tsection[3];
        $t_subject_name=$row_tsection[4]; 
        
        $cid_list='';
        $cid_list_str='';
        foreach($r_chapter_list as $cid){
            $cid_list.= " A.id='$cid' OR";
        }
        if($cid_list){
            $cid_list=" AND (".substr($cid_list,0,-2).")"; 
        	$sqlc="SELECT A.id, A.name, B.id, B.name FROM  basic_subject_chapter AS A INNER JOIN  basic_subject_unit AS B ON A.u_id=B.id WHERE A.del=1 AND B.del=1 AND course_id='$r_course_id' AND academic_year='$r_academic_year' AND current_year='$r_semester_no' AND subject_id='$r_subject_id'  $cid_list  ORDER BY B.u_order ASC, A.c_order ASC";
            $resultc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sqlc); 
            if(mysqli_num_rows($resultc)>0){ 
                $temp_unit_str=array();
                while(($rowc=mysqli_fetch_array($resultc))!=false)
                { 
                    $cpt_id=$rowc[0];
                    $cpt_name=$rowc[1]; 
                    $unt_id=$rowc[2];
                    $unt_name=$rowc[3];   
        			$temp_unit_str[$unt_id]['u']=stripslashes($unt_name);
        			$temp_unit_str[$unt_id]['c'][]=stripslashes($cpt_name); 
                }
                foreach($temp_unit_str as $uid => $udetails){
                    
                    $cid_list_str.='<strong>'.$udetails['u'].': </strong><i>'.implode(', ',$udetails[c]).'</i>';
                }
            }
        }                
        
        $c_date_str=strtotime(date('Y-m-d H:i:s')); 
    //   echo  strtotime($r_cls_from);
        $exam_details['title']=stripslashes($r_exam_name);
        $exam_details['course']=convertNYear($r_current_year,$ref_course_name).' - '.$bs_degree_name;
        $exam_details['subject']=stripslashes($t_subject_id.' - '.$t_subject_name);
        $exam_details['unit']=$cid_list_str; 
        $exam_details['date']=($rc_from!='0000-00-00 00:00:00'?"From ".date('h:i a',strtotime($rc_from)):'').
        ($rc_to!='0000-00-00 00:00:00'?" to ".date('h:i a',strtotime($rc_to)):'');
         $exam_details['ptime']=($r_cls_from!='0000-00-00 00:00:00'?date('h:i a',strtotime($r_cls_from)):'').
        ($r_cls_to!='0000-00-00 00:00:00'?" to ".date('h:i a',strtotime($r_cls_to)):'');
        
        // echo $r_cls_from;
        
        if($exam_date!='0000-00-00'){
            $period_str_details='';
        $bcolor='panel-info';
        $live_str='';
        if(strtotime($r_cls_from)<=$c_date_str && strtotime($r_cls_to)>=$c_date_str){
            $live_str='<span class="btn btn-xs btn-danger">Live</span> ';
            $bcolor='panel-success';
            $period_str_details.='
             <div class="list-group-item">
            <h4 class="list-group-item-heading">Class</h4>
            <div class="list-group-item-text">'.$r_class_info.' </div>
            <div class="list-group-item-text"  >
                    '.($r_material_link1?'<p> Material Link: <a href="'.$r_material_link1.'" class="btn btn-xs btn-info" target="_blank">Click here</a> </p>':'').
                    ($r_handle_link?'<p>Pre Assessment Link: <a href="'.$r_handle_link.'" class="btn btn-xs btn-success" target="_blank">Click here</a> </p>':'').
                    ($r_material_link2?'<p> Post Assessment Link: <a href="'.$r_material_link2.'" class="btn btn-xs btn-success" target="_blank">Click here</a> </p>':'').
                    ($r_material_embed?'<p> '.$r_material_embed.' </p>':'').
                     ($r_material_attach_str?'<p> Material Attachment: '.$r_material_attach_str.' </p>':'').' 
            </div>
            </div>';
        }
        else if(strtotime($r_cls_from)<=$c_date_str){
             
            $period_str_details.='
             <div class="list-group-item">
            <h4 class="list-group-item-heading">Class</h4>
            <div class="list-group-item-text">'.$r_class_info.' </div>
            <div class="list-group-item-text"  >
                    '.($r_material_link1?'<p> Material Link: <a href="'.$r_material_link1.'" class="btn btn-xs btn-info" target="_blank">Click here</a> </p>':'').
                    ($r_handle_link?'<p>Pre Assessment Link: <a href="'.$r_handle_link.'" class="btn btn-xs btn-success" target="_blank">Click here</a> </p>':'').
                    ($r_material_link2?'<p> Post Assessment Link: <a href="'.$r_material_link2.'" class="btn btn-xs btn-success" target="_blank">Click here</a> </p>':'').
                    ($r_material_embed?'<p>'.$r_material_embed.' </p>':'').
                    ($r_material_attach_str?'<p> Material Download: '.$r_material_attach_str.' </p>':'').' 
            </div>
            </div>';
        }
        if(strtotime($r_ass_from)<=$c_date_str && strtotime($r_ass_to)>=$c_date_str){  
            $period_str_details.='<div class="list-group-item">
            <h4 class="list-group-item-heading">Assignment</h4>
            <div class="list-group-item-text">'.$r_assignment_info.'</div>
            <div class="list-group-item-text"  >
            '.($r_assignment_link?'<p> Assignment Link: <a href="'.$r_assignment_link.'" target="_blank"  class="btn btn-xs btn-info" >Click here</a> </p>':'').' 
            </div> 
            <div class="list-group-item-text"  >
            '.($r_assignment_upload==1?'<p> Uploaded Assignment : <div class="panel-body"  style="border:none" id="panel_assignment_attach_'.$exam_id.'">'.($r_assignment_attach?$general_attach_li:'').'</div>        ':'').' 
            </div>
          </div>';
        }
        if(strtotime($rc_from)<=$c_date_str && strtotime($rc_to)>=$c_date_str && $total_question>0){
            
        $sql_attended=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM activity_answer_tb WHERE del=1 AND register_no='$u_register_no' AND exam_id='$exam_id' ")); 
        $f_ans_id=$sql_attended['id']; 
	    $f_a_status=$sql_attended['a_status'];
	    $f_created_dt=$sql_attended['created_dt']; 
	    if($f_ans_id && $f_a_status=='')
    	{
    	   $cduration=strtotime($a_user_dt)-strtotime($f_created_dt);
    	  if($cduration>$test_duration && $test_duration>0)
    	  { 
             $end_time=strtotime($f_created_dt)+$test_duration; 
    	 	 $end_time=date('Y-m-d H:i:s',$end_time);
    	 	 $f_a_status='time out';
    	 	 callCloseExam($f_ans_id,$exam_id,$u_register_no,$end_time,'time out');  
    	  }   
    	 }
    	 
    	 $correct_answered='';
    	 if($f_a_status){
    	     
    	     $sql_ca=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT Distinct(A.question_id) FROM  activity_marks_tb AS A INNER JOIN activity_answer_tb AS B ON B.id=A.a_no WHERE A.del=1 AND B.del=1 AND B.exam_id='$exam_id' AND B.register_no='$u_register_no' AND A.cmarks=A.marks AND A.marks!='' "));
    	   
    	   $correct_answered='<p>Correct Answer(s): <strong>'.($sql_ca+0).'</strong></p>';  
	       $start_btn_str='<a  href="'.ADMIN_PATH.'/student/task_sheet?i='.md5('exam_'.$exam_id).'&r='.$exam_id.'" class="btn btn-xs btn-success"> '.ucwords($f_a_status).' & View Answer </a>';
    	 } 
    	 
    	 $period_str_details.='<div class="list-group-item">
            <h4 class="list-group-item-heading">Test</h4>
            <div class="list-group-item-text">
            <p>Time: '.$exam_details['date'].' '.$correct_answered.' '.$start_btn_str.'</p>
            </div> 
          </div>';
          
    	 
        }
    	 
    	 $r_exam_date=date('d-m-Y',strtotime($r_exam_date));
     
        if($period_str_details){
    	   $content_panel.=' <div class="panel '.$bcolor.'">
                <div class="panel-heading">
                  <h3 class="panel-title">
                    <a data-toggle="collapse" data-parent="#accordion" href="#collapse'.$exam_id.'">'.$live_str.'
                    Period '.$r_exam_period.' : '.$t_subject_name.' |  '.$exam_details['title'].'  | '.$r_exam_date.'('.$exam_details['ptime'].')</a>
                  </h3>
                </div>
                <div id="collapse'.$exam_id.'" class="panel-collapse collapse'.$cin.$r_embed_in.'">
                  <div class="panel-body">
                    '.($exam_details['unit']?'<h5>Topic: '.$exam_details['unit'].'</h5>':'').'
                    '.($created_by?'<h5>Handle by:  '.$created_by.'</h5>':'').'
                    
                  
                  <div class="list-group">
                     
                      '.$period_str_details.'
                    
                  </div>
            
                  </div>
                </div>
              </div> ';
        }
        
        }
        else{
        
        $allow_flag=1;
      
    	 $correct_answered=$start_btn_str='';
        if( $total_question>0){
        $sql_attended=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM activity_answer_tb WHERE del=1 AND register_no='$u_register_no' AND exam_id='$exam_id' ")); 
        $f_ans_id=$sql_attended['id']; 
	    $f_a_status=$sql_attended['a_status'];
	    $f_created_dt=$sql_attended['created_dt'];
	    
	    if($f_ans_id && $f_a_status=='')
    	{
    	  $cduration=strtotime($a_user_dt)-strtotime($f_created_dt);
    	  if($cduration>$test_duration && $test_duration>0)
    	  { 
             $end_time=strtotime($f_created_dt)+$test_duration; 
    	 	 $end_time=date('Y-m-d H:i:s',$end_time);
    	 	 $f_a_status='time out';
    	 	 callCloseExam($f_ans_id,$exam_id,$u_register_no,$end_time,'time out');  
    	  }
    	 }
    	 
    	 if($f_a_status){
    	     
    	     $sql_ca=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT Distinct(A.question_id) FROM  activity_marks_tb AS A INNER JOIN activity_answer_tb AS B ON B.id=A.a_no WHERE A.del=1 AND B.del=1 AND B.exam_id='$exam_id' AND B.register_no='$u_register_no' AND A.cmarks=A.marks AND A.marks!='' "));
    	   
    	   $correct_answered='<p>Correct Answer(s): <strong>'.($sql_ca+0).'</strong></p>';  
	       $start_btn_str='<a  href="'.ADMIN_PATH.'/task_sheet?i='.md5('exam_'.$exam_id).'&r='.$exam_id.'" class="btn btn-lg btn-success"> '.ucwords($f_a_status).' & View Answer </a>';
    	 } 
    	 }
    	 
    	  $period_str_details=((strip_tags($r_class_info)!='' || $r_handle_link || $r_material_link1 || $r_material_link2 || $r_material_attach_str || $r_material_embed )?'
             <div class="list-group-item">
            <h3 class="list-group-item-heading">Class</h3>
            <div class="list-group-item-text">'.$r_class_info.' </div>
            <div class="list-group-item-text"  >
                    '.
                    ($r_handle_link?'<p>Live Lecture: <a href="'.$r_handle_link.'" class="btn btn-xs btn-success" target="_blank">Click here</a> </p>':'').
                    ($r_material_link1?'<p> Material Link1: <a href="'.$r_material_link1.'" class="btn btn-xs btn-info" target="_blank">Click here</a> </p>':'').
                    ($r_material_link2?'<p> Material Link2: <a href="'.$r_material_link2.'" class="btn btn-xs btn-info" target="_blank">Click here</a> </p>':'').
                    ($r_material_embed?'<p>'.$r_material_embed.' </p>':'').
                    ($r_material_attach_str?'<p> Material Download: '.$r_material_attach_str.' </p>':'').' 
            </div>
            </div>':'').((strip_tags($r_assignment_info)!='' || $r_assignment_link)?'
            <div class="list-group-item">
            <h3 class="list-group-item-heading">Assignment / Homework</h3>
            <div class="list-group-item-text">'.$r_assignment_info.'</div>
            <div class="list-group-item-text"  >
            '.($r_assignment_link?'<p> Assignment Link: <a href="'.$r_assignment_link.'" target="_blank"  class="btn btn-xs btn-info" >Click here</a> </p>':'').' 
            </div>
               <div class="list-group-item-text"  >
            '.($r_assignment_upload==1?'<p> Uploaded Assignment : <div  class="panel-body"  style="border:none" id="panel_assignment_attach_'.$exam_id.'">'.($r_assignment_attach?$general_attach_li:'').'  </div>      ':'').' 
            </div>
          </div>':'').($total_question>0?'
          <div class="list-group-item">
            <h3 class="list-group-item-heading">MCQ Test</h3>
            <div class="list-group-item-text">
            <p>Questions: '.($total_question+0).'</p>
            '.$correct_answered.'
            '.$start_btn_str.'
            </div> 
          </div>':'');
          
           if($period_str_details){
    	    $content_panel.=' <div class="panel panel-info">
                    <div class="panel-heading">
                      <h3 class="panel-title">
                        <a data-toggle="collapse" data-parent="#accordion" href="#collapse'.$exam_id.'"> '.$exam_details['title'].($exam_details['subject']?'  <span style="color: #d71010;font-size: 16px;">&#8226;</span>  '.$exam_details['subject']:'').' <span style="color: #d71010;font-size: 16px;">&#8226;</span>  '.$exam_details['course'].'  <div style="text-align:right;" onclick="calArrow('.$exam_id.')" ><i class="icon-caret-down" id="iarrow'.$exam_id.'a1" style="margin-top:-20px;display:block" ></i><i class="icon-caret-up" id="iarrow'.$exam_id.'a2" style="display:none;margin-top:-20px;"  ></i></div></a>
                      </h3>
                    </div>
                    <div id="collapse'.$exam_id.'" class="panel-collapse collapse'.$r_embed_in.'">
                      <div class="panel-body">
                        '.($exam_details['date']?'<h5>Date:  '.$exam_details['date'].'</h5>':'').'
                        '.($exam_details['unit']?'<h5>Topic: '.$exam_details['unit'].'</h5>':'').' 
                      <div class="list-group">
                         
                          '.$period_str_details.'
                        
                      </div>
                
                      </div>
                    </div>
                  </div> '; 
    	 }
    	 
    	 
              
    	/*   $content_panel.='<div class="col-sm-4"> <section class="panel">
            <div class="panel-body text-center"> 
            <h4>'.$exam_details['title'].'</h4>
            <h5><strong>'.$exam_details['course'].'</strong></h5>
            <p><strong>'.$exam_details['subject'].'</strong></p>
            <p>'.$exam_details['unit'].'</p> 
            <p>'.$exam_details['date'].'</p>
            <p>'.($total_question+0).' Questions</p>
            '.$correct_answered.'
            <div class="col-sm-offset-2 col-sm-8 text-center">
            <br><br>
            '.$start_btn_str.'
            </div>
            </div>
            </section></div>'; */
        }
    	 $counter++;
    	 //if($counter%4==0)$content_panel.='</div><div class="row">';
    	 
        }//subject checking block eding
    	 
    	 
    }                        
    
    $content_panel.='</div>';
    if($pagenation_details[0])
    $content_panel.='<div class="row "><div  class="col-sm-12"><br><div class="panel text-center">'.$pagenation_details[0].'
    </div></div></div>';
 
 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP    echo $basic_style_details_array['basic']; ?> 
    <style>
    .shide { display:none; } 
     h3.panel-title a {
        font-size: 18px;
        font-weight: bold; 
    }
    .panel-success > .panel-heading { 
    background-color: #98d57f; 
    }
    .list-group-item{
        border:3px solid #777!important;
    }
         
  .channel_con {    
width: 200px;
height: 200px;
overflow: hidden;
float: left;
margin: 5px;
padding: 8px;
padding-left: 8px;
border-radius: 8px;
background: #F8F8F8;
border: solid 1px #CCC;
box-shadow: 0px 0px 1px 1px rgba(203, 192, 192, 0.7);
}
    </style>
    <script>
    function calArrow(id){
       
    if(document.getElementById("iarrow"+id+"a1").style.display == 'block'){
      document.getElementById("iarrow"+id+"a1").style.display = 'none';
       document.getElementById("iarrow"+id+"a2").style.display = 'block';
    }else{
      document.getElementById("iarrow"+id+"a2").style.display = 'none';
      document.getElementById("iarrow"+id+"a1").style.display = 'block';
    }
    }
    </script>
  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP     require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP     require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper"> 
		  <?PHP    echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			     	<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
                
			   <div class="row">
                    <?PHP  if($subject_archive) { ?>
                    <div class="profile-nav col-sm-3">
                       <section class="panel">
                       <header class="panel-heading">
                       Subject
                       </header>  
                       <ul class="nav nav-pills nav-stacked">
                         <?PHP  echo $subject_archive ?>  
                       </ul>
                    </section> 
                    </div>
                    <?PHP  } ?>
                    <div class="<?PHP  echo ($subject_archive?'col-sm-9':'col-sm-11'); ?>">
                        <?PHP  echo $content_panel ?>
                    </div>
                </div>
                
  
                              </form>
           </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'];?> 
   <script type="text/javascript" src="taskquestion.js?v=2"></script> 
 
  </body>
</html>
