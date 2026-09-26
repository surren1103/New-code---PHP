<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
$f_test_list=array();
if($_SERVER['REQUEST_METHOD']=='POST')
{
$e_id=$_POST['c_key'];
$e_temp=explode('_____',$e_id);
if($e_temp[0]==md5('RIT_test_'.$e_temp[1])){
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_test']!=$form_reset)
{
    $_SESSION['check_form_test']=$form_reset;  
    $e_split=explode('___',$e_temp[1]);
    $c_test_list['course']=$e_split[0];
    $c_test_list['ayear']=$e_split[1];
    $c_test_list['cyear']=$e_split[2];
    $c_test_list['atype']=$e_split[3];
    $c_test_list['subject']=$e_split[4];
    $c_test_list['period']=$e_split[5]; 
    $c_test_list['date']=date('Y-m-d',$e_split[6]);
    $c_test_list['unit']=$e_split[7]; 
    $c_test_list['bat']=$e_split[8]; 
    
    if($_POST['Submit']=='Create')
    {
        $exam_name=$_POST['exam_name'];
        $exam_date=$_POST['exam_date'];
        $c_name=$_POST['c_name'];
        $c_id=$_POST['c_id'];
        $c_ayear=$_POST['c_ayear'];
        $c_cyear=$_POST['c_cyear'];
        $c_sem=$_POST['c_sem'];
        $c_type=$_POST['c_type']; 
        $c_period=$_POST['c_period'];
        $subject_id=$_POST['subject_id'];
      //  $chapter_list=implode(',',$_POST['chapter_list']);
        $chapter_list=$_POST['chapter_list'];
        $f_date=$_POST['f_date'];
        $t_date=$_POST['t_date'];
        $is_active=$_POST['is_active']; 
        $s_batch_no=$_POST['c_batch_no'];
        $handle_link=$_POST['handle_link'];
        $material_link1=$_POST['material_link1'];
        $material_link2=$_POST['material_link2'];
        $assignment_link=$_POST['assignment_link'];
        $assignment_info=$_POST['assignment_info'];
        $class_info=$_POST['class_info'];
         
        $exam_name=addslashes($exam_name);
        $c_name=addslashes($c_name);
        $c_id=addslashes($c_id);
        $c_ayear=addslashes($c_ayear);
        $c_cyear=addslashes($c_cyear);
        $c_sem=addslashes($c_sem);
        $c_type=addslashes($c_type);
        $c_period=addslashes($c_period);
        $subject_id=addslashes($subject_id);
        $chapter_list=addslashes($chapter_list);
        $is_active=addslashes($is_active);
        $s_batch_no=addslashes($s_batch_no);
        $handle_link=addslashes($handle_link);
        $material_link1=addslashes($material_link1);
        $material_link2=addslashes($material_link2);
        $assignment_link=addslashes($assignment_link);
        $assignment_info=addslashes($assignment_info);
        $class_info=addslashes($class_info);
        
        if($f_date!='')$f_date=date('Y-m-d H:i:s',strtotime($f_date));
        if($t_date!='')$t_date=date('Y-m-d H:i:s',strtotime($t_date));
        if($exam_date!='')$exam_date=date('Y-m-d',strtotime($exam_date));
        
 
        $is_active=1; 
        if($c_test_list['course']==$c_id && $c_test_list['ayear']==$c_ayear && $c_test_list['cyear']==$c_cyear && $c_test_list['atype']==$c_type && $c_test_list['subject']==$subject_id && $c_test_list['period']==$c_period  && $c_test_list['date']==$exam_date) { 
        $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM activity_time_tb WHERE atype=1 AND ayear="'.$c_cyear.'"')); 
      //  $f_date=$exam_date.' '.$sql_dt['from_time'];
        $ast_date=$exam_date.' '.$sql_dt['to_time'];    
        $prd_time=getPeriodTime($c_test_list,$c_name);
        $prd_from=$prd_time[0];
        $prd_to=$prd_time[1];
        $ass_from=$prd_time[1];
        $ass_to=$ast_date;
        
        $sql_query="INSERT INTO activity_task_tb( exam_name, exam_date, exam_period, course_name, course_id, course_type, academic_year, current_year, semester_no, subject_id, chapter_list, from_date, to_date, is_active, class_info, batch_no, handle_link, material_link1, material_link2, assignment_link, assignment_info, class_from, class_to, asmt_from, asmt_to,  created_dt, created_ip, created_by) VALUES ('$exam_name', '$exam_date', '$c_period', '$c_name', '$c_id', '$c_type', '$c_ayear', '$c_cyear',  '$c_sem', '$subject_id', '$chapter_list', '$f_date', '$t_date', '$is_active', '$class_info', '$s_batch_no', '$handle_link', '$material_link1', '$material_link2', '$assignment_link', '$assignment_info', '$prd_from', '$prd_to', '$ass_from', '$ass_to', '$a_user_dt', '$a_user_ip', '$a_username') "; 
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
        }
        
        if($result)
        {
        ////////////Update Log///////////////
        $log_object=array($url_ref,'Create','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        }
        else
        {
        $report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Create','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        }
    }
    else if($_POST['Submit']=='Save')
    {
        $etxt=explode('___',$_POST['edit_row_id']);
        $edit_row_id=$etxt[0]; 
        if($etxt[1]==md5('RIT_edit_exam_'.$etxt[0])){
            $exam_name=$_POST['exam_name'];
            $exam_date=$_POST['exam_date'];
            $c_name=$_POST['c_name'];
            $c_id=$_POST['c_id'];
            $c_ayear=$_POST['c_ayear'];
            $c_cyear=$_POST['c_cyear'];
            $c_sem=$_POST['c_sem'];
            $c_type=$_POST['c_type']; 
            $c_period=$_POST['c_period'];
            $subject_id=$_POST['subject_id'];
         //   $chapter_list=implode(',',$_POST['chapter_list']);
            $chapter_list=$_POST['chapter_list'];
            $f_date=$_POST['f_date'];
            $t_date=$_POST['t_date'];
            $is_active=$_POST['is_active'];
            $s_batch_no=$_POST['c_batch_no'];
            $handle_link=$_POST['handle_link'];
            $material_link1=$_POST['material_link1'];
            $material_link2=$_POST['material_link2'];
            $assignment_link=$_POST['assignment_link'];
            $assignment_info=$_POST['assignment_info'];
            $class_info=$_POST['class_info'];
            
            $edit_row_id=addslashes($edit_row_id);
            $exam_name=addslashes($exam_name);
            $c_name=addslashes($c_name);
            $c_id=addslashes($c_id);
            $c_ayear=addslashes($c_ayear);
            $c_cyear=addslashes($c_cyear);
            $c_sem=addslashes($c_sem);
            $c_type=addslashes($c_type);
            $c_period=addslashes($c_period);
            $subject_id=addslashes($subject_id);
            $chapter_list=addslashes($chapter_list);
            $is_active=addslashes($is_active);
            $s_batch_no=addslashes($s_batch_no);
            $handle_link=addslashes($handle_link);
            $material_link1=addslashes($material_link1);
            $material_link2=addslashes($material_link2);
            $assignment_link=addslashes($assignment_link);
            $assignment_info=addslashes($assignment_info);
            $class_info=addslashes($class_info);
            
            if($f_date!='')$f_date=date('Y-m-d H:i:s',strtotime($f_date));
            if($t_date!='')$t_date=date('Y-m-d H:i:s',strtotime($t_date));
            if($exam_date!='')$exam_date=date('Y-m-d',strtotime($exam_date));
            
            $is_active=1;
         
            $edit_row_id=addslashes($edit_row_id); 
            if($c_test_list['course']==$c_id && $c_test_list['ayear']==$c_ayear && $c_test_list['cyear']==$c_cyear && $c_test_list['atype']==$c_type && $c_test_list['subject']==$subject_id && $c_test_list['period']==$c_period  && $c_test_list['date']==$exam_date) { 
                
                $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM activity_time_tb WHERE atype=1 AND ayear="'.$c_cyear.'"')); 
             //   $f_date=$exam_date.' '.$sql_dt['from_time'];
                $ast_date=$exam_date.' '.$sql_dt['to_time'];  
                $prd_time=getPeriodTime($c_test_list,$c_name);
                $prd_from=$prd_time[0];
                $prd_to=$prd_time[1];
                $ass_from=$prd_time[1];
                $ass_to=$ast_date;
                
                
                $sql_update='UPDATE activity_task_tb SET
                exam_name= "'.$exam_name.'",
                exam_date= "'.$exam_date.'",
                exam_period= "'.$c_period.'",
                course_id= "'.$c_id.'",
                course_type= "'.$c_type.'",
                academic_year= "'.$c_ayear.'",
                current_year= "'.$c_cyear.'",
                semester_no= "'.$c_sem.'",
                subject_id= "'.$subject_id.'",
                chapter_list= "'.$chapter_list.'",
                from_date= "'.$f_date.'",
                to_date= "'.$t_date.'", 
                is_active= "'.$is_active.'",
                batch_no= "'.$s_batch_no.'",
                class_info= "'.$class_info.'",   
                handle_link= "'.$handle_link.'",  
                material_link1= "'.$material_link1.'",  
                material_link2= "'.$material_link2.'", 
                assignment_link= "'.$assignment_link.'",  
                assignment_info= "'.$assignment_info.'",  
                class_from= "'.$prd_from.'",
                class_to= "'.$prd_to.'",
                asmt_from= "'.$ass_from.'",
                asmt_to = "'.$ass_to.'",
                updated_dt= "'.$a_user_dt.'",
                updated_ip= "'.$a_user_ip.'",
                updated_by= "'.$a_username.'"
                where id ="'.$edit_row_id.'"'; 
                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
            }
        } 
        if($result)
        {
        $report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        }
        else
        {
        $report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        }
    }  
}
}
else{
    header("location:time_table.php");
}
}
else
{
   
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

if($e_id=='')
$e_id=$_REQUEST['id'];
$e_temp=explode('_____',$e_id);
if($e_temp[0]==md5('RIT_test_'.$e_temp[1])){
    $e_split=explode('___',$e_temp[1]);
    $f_test_list['course']=$e_split[0];
    $f_test_list['ayear']=$e_split[1];
    $f_test_list['cyear']=$e_split[2];
    $f_test_list['atype']=$e_split[3];
    $f_test_list['subject']=$e_split[4];
    $f_test_list['period']=$e_split[5]; 
    $f_test_list['date']=date('Y-m-d',$e_split[6]);
    $f_test_list['unit']=$e_split[7]; 
    $f_test_list['bat']=$e_split[8]; 
    
    
}
else{
    header("location:time_table.php");
}


function getPeriodTime($f,$cname){
    
    $day=date('l',strtotime($f['date']));
    $pdate=$f['date'];
    
    $period_day_string=' AND (p_days="'.$day.'" OR p_days LIKE "'.$day.',%" OR p_days LIKE "%,'.$day.'" OR p_days LIKE "%,'.$day.',%")';
     $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no="'.$f['period'].'" AND course_name="'.$cname.'" AND academic_year="'.$f['cyear'].'" AND academic_type="'.$f['atype'].'"  '.$period_day_string.'  ORDER BY  period_no+0 ASC');
     $row_period=mysqli_fetch_array($sql_period);
     $from_time=$row_period[0];
     $to_time=$row_period[1];
     $ftime=$ttime='';
     if($from_time!='00:00:00' && $from_time)
     $ftime=$pdate.' '.$from_time;
     if($to_time!='00:00:00' && $to_time)
     $ttime=$pdate.' '.$to_time; 
     
     return array($ftime,$ttime);  
}
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

$academic_oesem_array['U.G']['regular']=$row_c_academic['ug_odd_even_sem'];
$academic_oesem_array['U.G']['additional']=$row_c_academic['ug_odd_even_sem'];
$academic_oesem_array['P.G']['regular']=$row_c_academic['pg_odd_even_sem'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic'] .$basic_style_details_array['drop_down']; ?> 
	<style> 
      #q_question_ifr{ height:100px!important; }
      #assignment_info_ifr{ height:200px!important; }
      #q_option1_ifr, #q_option2_ifr, #q_option3_ifr, #q_option4_ifr { height:50px!important; }
	</style>
  </head> 
  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>



    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
      
         <?PHP  
         $changeurl='time_table.php';
         $custom_title="E-Learning";
        // require('sidebar.php'); ?>
      
		     <?PHP    echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="card">
                      <div class="card-body"> 
					  <?PHP 
					   
                    
                     $sql="SELECT * FROM activity_task_tb WHERE del=1 AND
                     course_id='".$f_test_list['course']."' AND
                     academic_year='".$f_test_list['ayear']."' AND
                     current_year='".$f_test_list['cyear']."' AND
                     course_type='".$f_test_list['atype']."' AND
                     subject_id='".$f_test_list['subject']."' AND 
                     exam_date='".$f_test_list['date']."'  AND 
                     exam_period='".$f_test_list['period']."' "; 
                     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                     $rows=mysqli_fetch_array($result); 
                     $edit_row_id = $rows['id'];
                     $rc_from=date('d-m-Y H:i');
                     $rc_to=date('d-m-Y H:i');
                  //   $rc_to=date('d-m-Y H:i',strtotime($rc_from.' +5 day'));
                     $is_active=1;
                     $r_exam_period=$f_test_list['period'];
                     $r_unit_chapter=$f_test_list['unit'];
                     $r_batch_no=$f_test_list['bat'];
                 //    echo "&&**".$r_batch_no."&&&^^";
					  if($edit_row_id!='')
					  {  
                            $p_id = $rows['id'];
                            $r_exam_name=$rows['exam_name'];
                            $r_exam_period=$rows['exam_period'];
                            $r_course_id=$rows['course_id'];
                            $r_course_type=$rows['course_type'];
                            $r_academic_year=$rows['academic_year'];
                            $r_current_year=$rows['current_year'];
                            $r_semester_no=$rows['semester_no'];
                            $r_subject_id=$rows['subject_id'];
                     //       $r_chapter_list=explode(',',$rows['chapter_list']);
                            $r_chapter_list=$rows['chapter_list'];
                            $rc_from=$rows['from_date'];
                            $rc_to=$rows['to_date'];
                            $is_active=$rows['is_active'];
                            
                            $r_class_info=$rows['class_info'];
                            $r_handle_link=$rows['handle_link'];
                            $r_material_link1=$rows['material_link1'];
                            $r_material_link2=$rows['material_link2'];
                            $r_assignment_link=$rows['assignment_link'];
                            $r_assignment_info=$rows['assignment_info'];
            
                            $r_exam_name=stripslashes($r_exam_name); 
                            $r_class_info=stripslashes($r_class_info);
                            $r_handle_link=stripslashes($r_handle_link); 
                            $r_material_link1=stripslashes($r_material_link1); 
                            $r_material_link2=stripslashes($r_material_link2); 
                            $r_assignment_link=stripslashes($r_assignment_link);
                            $r_assignment_info=stripslashes($r_assignment_info);  
                            if($rc_from!='0000-00-00 00:00:00')
                            $rc_from = date("d-m-Y H:i",strtotime ($rc_from));
                            else 
                            $rc_from='';
                            if($rc_to!='0000-00-00 00:00:00')
                            $rc_to = date("d-m-Y H:i",strtotime ($rc_to));
                            else 
                            $rc_to='';  
                            $filter_course_id=$r_course_id.'___'.$r_current_year.'___'.$r_course_type;
                            $filter_subject_id=$r_subject_id; 
                             
                            $exam_date=$rows['exam_date']; 
                            $sql_dt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time FROM activity_time_tb WHERE atype=1 AND ayear="'.$r_current_year.'"')); 
                            $f_date=strtotime($exam_date.' '.$sql_dt['from_time']); 
                            $c_date=strtotime(date('Y-m-d H:i:s'));    
                            $edit_flag=1;
                            if($c_date>=$f_date)$edit_flag=0;
    
					  }
 

					  ?>

				   <div class="form">

								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="time_table.php?m=<?PHP echo date('Y-m',strtotime($f_test_list['date'])) ?>-01" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                      <div class="row">
                      <section class="card">

                          <div class="card-body bio-graph-info">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



  <div class="form-group ">
             <label for="exam_name" class="control-label col-sm-2"> Title <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
          <input name="exam_name" id="exam_name" class="form-control" value="<?PHP echo htmlentities($r_exam_name, ENT_QUOTES) ?>" required> 
             </div>
         </div>
         
         <div class="form-group ">
             <label for="exam_date" class="control-label col-sm-2"> Date <span class="text-danger" >*</span></label> 
             <div class="col-sm-3">
          <input name="exam_date" id="exam_date" readonly class="form-control calendar" value="<?PHP echo date('d-m-Y', strtotime($f_test_list['date']));  ?>" required> 
             </div>
         </div>
         
        
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Course <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
                  <select name="course_name" id="course_name" class="form-select"  onchange="this.form.submit();" required> 
               <?PHP 
          $final_result_details=''; 
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';
          $ref_course_id='';
          $ref_current_year='';
          $ref_semester_no='';
          $ref_subject_id='';
          
          $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$f_test_list['course'].'" ORDER BY c_order ASC';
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
          $course_abatch=$row_section['abatch'];
          if($full_part_time=='Full Time')
          $full_part_time='FT';
          else
          $full_part_time='PT';
          $degree_name=stripslashes($degree_name);
          $course_duration=stripslashes($course_duration);
          $department_name=stripslashes($department_name);
          $full_part_time=stripslashes($full_part_time);
          if(trim($department_name)!='' && trim($department_name)!='-')
          $department_name=' - '.$department_name;
          else
          $department_name='';
          
          
          $ref_course_name=$course_name;
          $ref_course_id=$c_id;
          $ref_academic_year=$f_test_list['ayear'];
          $ref_academic_type=$f_test_list['atype'];
          $ref_current_year=$f_test_list['cyear'];
          $ref_semester_no=$f_test_list['cyear'];
          $ac_year=convertNYear($ref_current_year,$course_name);
          
          $final_result_details.='<option value="'.$c_id.'___'.$i.'___regular" selected> '.$ac_year.' - '.$degree_name.$department_name.'</option>';
          
          
          }
          
          echo $final_result_details;
          
               ?>
               </select>
         </div>
         </div>
         <?PHP 
          if($ref_academic_year && $ref_course_name && $ref_academic_type  &&  $ref_course_id && $ref_current_year && $ref_semester_no)
         {
              
              $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$ref_course_id.'" AND academic_year="'.$ref_academic_year.'" AND current_year="'.$ref_current_year.'" AND academic_type="'.$ref_academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
               $total_batch_ref=1;
               if($sql_batch[0]>0)
               $total_batch_ref=$sql_batch[0];


               $sub_batch=array();
               $bch_str='A';
               for($bch=1;$bch<=$total_batch_ref;$bch++)
               $sub_batch[$bch]=$bch_str++;
              
              
              
              
              
         ?>
         
          <div class="form-group ">
            <label  class="control-label col-sm-2">
            Subject <span class="text-danger" >*</span>
            </label>
            <div class="col-sm-3">
              <select name="subject_id" id="subject_id" class="form-select" onchange="this.form.submit()"  required> 
            <?PHP 
            if($ref_course_id){
            $subject_subcat_array=array();
            $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
            while(($row_dept=mysqli_fetch_array($result_dept))!=false)
            {
            $r_department_name=$row_dept['category_name'];
            $r_id=$row_dept['id'];
            $r_department_name=stripslashes($r_department_name);
            $subject_subcat_array[$r_id]=$r_department_name;
            }
  
            $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$ref_academic_year' AND A.course_id='$ref_course_id' AND A.semester_no='$ref_semester_no' AND B.del=1 AND B.id='".$f_test_list['subject']."' ORDER BY A.subject_order ASC";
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

                  $fname=$t_subject_id.' | '.$t_subject_name.' | '.$t_subject_cat;
                  
                    echo '<option value="'.$t_sid.'" selected>'.$fname.'</option>';
                    $ref_subject_id=$t_sid;
                    
                  if($t_subject_cat=='Lecture')
                  $batch_upload='';
                  else {
                  $batch_upload=$f_test_list['bat'];  
                  $batch_string='<div class="col-sm-3" style="font-size: 18px;color: red;font-weight: bold;">Batch - '.$sub_batch[$batch_upload].'</div>';
                  }
                 }
               }
            ?>
          </select>
          </div>
          <?PHP echo $batch_string ?>
        </div>
        
       
         <?PHP 
          if($ref_subject_id)
         {
         ?>
         <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Unit</label>
              <div class="col-sm-3"> 

                  <select name="chapter_list" class="form-select" id="chapter_list"> 
                      <?PHP 
 
                 
               $sql_section='SELECT * FROM basic_subject_new_unit WHERE  del=1 AND course_id="'.$ref_course_id.'" AND department="'.$t_dept.'" AND current_year="'.$ref_semester_no.'" AND sub_category="'.$t_subject_cat.'" ORDER BY u_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            	 	 	$unit_id=$row_section['id'];
            			$unit_name=$row_section['name'];  
            			$unit_name=stripslashes($unit_name); 
            			$sqlc="SELECT * FROM  basic_subject_new_chapter WHERE  del=1 AND u_id='$unit_id' AND id='$r_unit_chapter' ORDER BY c_order ASC";
                        $resultc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sqlc); 
                        if(mysqli_num_rows($resultc)>0){
                            echo '<optgroup label="'.$unit_name.'" >';
                            while(($rowc=mysqli_fetch_array($resultc))!=false)
                            { 
                                $r_chapter_name=$rowc['name']; 
                                $r_id=$rowc['id'];
                                $r_material_link=$rowc['material_link'];
                                //$r_material_link1=$r_material_link;
                    			$r_chapter_name=stripslashes($r_chapter_name);
                    			if(in_array($r_id,$r_chapter_list)==true)
                                echo '<option value="'.$r_id.'" selected>'.$r_chapter_name.'</option>';
                                else
                                echo '<option value="'.$r_id.'" >'.$r_chapter_name.'</option>';
                            }
                            echo '</optgroup>';
                        } 
            	   } 
            ?>
                  </select>
                  
                  <input type="hidden" name="c_name" value="<?PHP  echo $ref_course_name ?>" />
                  <input type="hidden" name="c_id" value="<?PHP  echo $ref_course_id ?>" />
                   <input type="hidden" name="c_ayear" value="<?PHP  echo $ref_academic_year ?>" />
                   <input type="hidden" name="c_cyear" value="<?PHP  echo $ref_current_year ?>" />
                   <input type="hidden" name="c_sem" value="<?PHP  echo $ref_semester_no ?>" />
                   <input type="hidden" name="c_type" value="<?PHP  echo $ref_academic_type ?>" /> 
                   <input type="hidden" name="c_period" value="<?PHP  echo $r_exam_period ?>" /> 
                   <input type="hidden" name="c_key" value="<?PHP  echo $e_id ?>" /> 
                   <input type="hidden" name="c_batch_no" value="<?PHP echo $batch_upload ?>" /> 
                   
                   <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111);?>" />
              </div> 
          </div>
          <?PHP /* 
            <div class="form-group ">
              <label for="course_name" class="control-label col-sm-2">Start & End Date</label>
              <div class="col-sm-2"> 
               
              <input name="f_date" type="text"  class="form-control dtcalendar"  id="f_date"  required value="<?PHP  echo $rc_from; ?>"  maxlength="16" />
              
              </div> 
              <div class="col-sm-2"> 
               
              <input name="t_date" type="text"  class="form-control dtcalendar"  id="t_date"  required value="<?PHP  echo $rc_to; ?>"  maxlength="16" />
              
              </div> 
          </div>
         
           <div class="form-group ">
              <label   class="control-label col-sm-2">Status</label>
              <div class="col-sm-4">  
              <label> <input name="is_active" type="radio"  value="1" 
              <?PHP echo (($is_active==1 || $is_active=='')?'checked':''); ?> > Open </label>
              
              <label> <input name="is_active" type="radio"  value="0" 
              <?PHP echo ($is_active==0?'checked':''); ?> > Closed </label>
              
              </div> 
              </div> 
           */ ?>
           <div class="form-group ">
             <label for="handle_link" class="control-label col-sm-2"> Period Time  </label>
             <div class="col-sm-6">
           <?PHP 
            $prd_time=getPeriodTime($f_test_list,$ref_course_name);
            echo '<p style="font-size: 16px;color: #000;font-weight: bold;">'.date('h:i a',strtotime($prd_time[0])).' to '.date('h:i a',strtotime($prd_time[1])).'</p>'; 
            $test_date_frm=date('d-m-Y', strtotime($f_test_list['date'])).' '.(date('h:i a',strtotime($prd_time[1].' -15 minutes')));
            $test_date_to=date('d-m-Y', strtotime($f_test_list['date'])).' '.(date('h:i a',strtotime($prd_time[1].' +15 minutes')));
            
           ?>
            </div>
         </div>
         
         
         <div class="form-group ">
             <label for="class_info" class="control-label col-sm-2">Lesson Plan  </label>
             <div class="col-sm-8">
                <textarea name="class_info" id="class_info" class="form-control"><?PHP echo htmlentities($r_class_info, ENT_QUOTES) ?></textarea>
             </div>
         </div> 
          
         <div class="form-group ">
             <label for="handle_link" class="control-label col-sm-2">Pre Assessment Link(Live)</label>
             <div class="col-sm-6">
          <input name="handle_link" id="handle_link" class="form-control" value="<?PHP echo htmlentities($r_handle_link, ENT_QUOTES) ?>" placeholder="http://www.ritchennai.org/" > 
          
             </div>
         </div>
              
         <div class="form-group ">
             <label for="material_link1" class="control-label col-sm-2">Lecture PPT</label>
             <div class="col-sm-6">
          <input name="material_link1" id="material_link1" class="form-control" value="<?PHP echo htmlentities($r_material_link1, ENT_QUOTES) ?>"  placeholder="http://www.ritchennai.org/"> 
             </div>
         </div>
              
         <div class="form-group ">
             <label for="material_link2" class="control-label col-sm-2">Post Assessment Link(Live)</label>
             <div class="col-sm-6">
          <input name="material_link2" id="material_link2" class="form-control" value="<?PHP echo htmlentities($r_material_link2, ENT_QUOTES) ?>" placeholder="http://www.ritchennai.org/" > 
             </div>
         </div>
              
         <div class="form-group " style="display:none;">
             <label for="assignment_info" class="control-label col-sm-2"> Assignment Details</label>
             <div class="col-sm-8">
                <textarea name="assignment_info" id="assignment_info" class="form-control"><?PHP echo htmlentities($r_assignment_info, ENT_QUOTES) ?></textarea>
             </div>
         </div> 
              
         <div class="form-group ">
             <label for="assignment_link" class="control-label col-sm-2"> Staff Feedback</label>
             <div class="col-sm-6">
          <input name="assignment_link" id="assignment_link" class="form-control" value="<?PHP echo htmlentities($r_assignment_link, ENT_QUOTES) ?>" placeholder="http://www.ritchennai.org/" > 
             </div>
         </div>  
     <?PHP   
         }
          }
          if($edit_row_id){
          ?>
         
         <div id="question_container">
         <div class="form-group"> 
         <?PHP 
         if($edit_flag==1) 
            echo '<div class="col-sm-2"><section class="card">
            <div class="card-body" style="height:200px; padding-top:60px; text-align:center; border:solid 1px #ccc; overflow:hidden;">
              <button class="btn btn-lg btn-info" type="button" onclick="callQuestion(\'add_new\',\''.md5('task_add_new').'\')"> Add Question </button>
            </div> </section></div> ';
             
         
          $sql_question=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  activity_question_tb WHERE del=1 AND exam_id='$edit_row_id' ORDER BY q_order ASC");
          while(($row_question=mysqli_fetch_array($sql_question))!=false)
          {
            $q_id=$row_question['id'];
            $q_question=$row_question['question'];
            $q_answer=$row_question['answer'];
            $q_order=$row_question['q_order'];
            $q_question=stripslashes($q_question); 
            $q_answer=stripslashes($q_answer);  
            echo '<div class="col-sm-2"><section class="card">
            <div class="card-body"
            style="height:200px; border:solid 1px #ccc; position:relative; overflow:hidden;"> 
            
              
            <table cellpadding="3"><tr>
            <td valign="top"><p>'.$q_order.')</p></td>
            <td valign="top">'.$q_question.'</td>
            </tr><tr> 
            <td colspan="2">Answer: '.$q_answer.'</td>
            </tr>
            </table>
            
              <button class="btn btn-sm btn-info btn-block" style="position: absolute;bottom: 0px;left: 0px;" type="button" onclick="callQuestion(\''.$q_id.'\',\''.md5('task_'.$q_id).'\')"> '.($edit_flag==1?'Update Question':'View Question').'</button>
              
              '.($edit_flag==1?'<button style="position: absolute;top: 0px;right: 0px;" type="button" onclick="callQDelete(\''.$q_id.'\',\''.md5('task_'.$q_id).'\')" class="btn btn-xs btn-danger"> <i class="icon-trash "></i> </button>':'').'
            </div> </section></div>';
          }
         ?> 
         </div>
         </div>
         <div class="form-group ">
             <label for="handle_link" class="control-label col-sm-2">   </label>
             <div class="col-sm-2">
           <?PHP 
           
           echo 'MCQ Test Time <p style="font-size: 16px;color: #000;font-weight: bold;">'.(date('h:i a',strtotime($prd_time[1].' -15 minutes'))).' to '.date('h:i a',strtotime($prd_time[1].' +15 minutes')).'</p><input name="f_date" type="hidden"  id="f_date"  value="'.$test_date_frm.'"  maxlength="16" /><input name="t_date" type="hidden"  id="t_date"  value="'.$test_date_to.'"  maxlength="16" />';
           ?>
            </div>
         </div>  
         <div class="form-group">
          <div class="col-sm-offset-2 col-sm-10">
		  <input type="hidden" name="edit_row_id" value="<?PHP    echo $edit_row_id.'___'.md5('RIT_edit_exam_'.$edit_row_id) ?>" />
              <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Save"><i class="uil uil-database  me-2"></i> Save</button> 
          </div>
         </div>
         <?PHP } else  { ?>
         <div class="form-group">
          <div class="col-sm-offset-2 col-sm-10">  
              <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Create"><i class="uil uil-process  me-2"></i> Create</button> 
          </div>
         </div>
         <?PHP } ?>
            </form>
            
<?PHP if($edit_row_id){ ?>
            <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="questionForm" method="post" > 
            
		  <input type="hidden" name="edit_row_id" id="eq_id" value="<?PHP    echo $edit_row_id.'___'.md5('RIT_edit_exam_'.$edit_row_id) ?>" />
		  <input type="hidden" name="question_id" id="question_id"  />
		  <input type="hidden" name="question_key" id="question_key"  />
				 <div class="modal fade" id="myModal3" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                      <div class="modal-dialog"  style="width:90%">
                          <div class="modal-content">
                              <div class="modal-header">
                                  <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                  <h4 class="modal-title">Question</h4>
                              </div>
                              <div class="modal-body">

                            <div class="form-group model-flag">
                                <label for="q_order" class="control-label col-sm-1">Order<span class="text-danger" >*</span></label>
                                <div class="col-sm-1">
                                <input name="q_order" id="q_order" class="form-control" > 
                                </div>
                            </div>
                             
                            <div class="form-group model-flag">
                                <div class="col-sm-12">
                                <label for="q_question">Question <span class="text-danger" >*</span></label>
                                <textarea name="q_question" id="q_question" class="form-control" ></textarea>
                                </div>
                            </div>
                            
                            <div class="form-group model-flag">
                                <label   class="control-label col-sm-1">Answer<span class="text-danger" >*</span></label>
                                <div class="col-sm-8">
                                 <label> <input class="form-check-input" name="q_option" type="radio" value="A" checked /> Option A </label> 
                                 <label> <input class="form-check-input" name="q_option" type="radio" value="B" /> Option B </label> 
                                 <label> <input class="form-check-input" name="q_option" type="radio" value="C" /> Option C </label> 
                                 <label> <input class="form-check-input" name="q_option" type="radio" value="D" /> Option D </label> 
                                </div>
                            </div>
                            
                            <div class="form-group model-flag">
                                <div class="col-sm-6">
                                <label for="q_option1">Option A</label>
                                <textarea name="q_option1" id="q_option1" class="form-control qopt" ></textarea>
                                </div> 
                                
                                <div class="col-sm-6">
                                <label for="q_option2">Option B</label>
                                <textarea name="q_option2" id="q_option2" class="form-control qopt" ></textarea>
                                </div> 
                            </div>
                            
                            
                            <div class="form-group model-flag">
                                <div class="col-sm-6">
                                <label for="q_option3">Option C</label>
                                <textarea name="q_option3" id="q_option3" class="form-control qopt" ></textarea>
                                </div> 
                                
                                <div class="col-sm-6">
                                <label for="q_option4">Option D</label>
                                <textarea name="q_option4" id="q_option4" class="form-control qopt" ></textarea>
                                </div> 
                                
                            </div>
                                <div class="col-sm-12" id="questionInfo"></div>
                              </div>
                              <div class="modal-footer model-flag">
                                  <button data-dismiss="modal" class="btn btn-default" type="button">Close</button> 
                                  <button class="btn btn-warning" type="button" value="UpdateQuestion" onclick="saveQuestion()" name="question" >Save</button>
                              </div>
                          </div>
                      </div>
                  </div>
                  
                  
							 <div class="modal fade" id="myModal4" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                              <h4 class="modal-title">Confirm</h4>
                                          </div>
                                          <div class="modal-body">

                                              Are you sure to delete...
                                            <div id="questionInfo1"></div>
                                          </div>
                                          <div class="modal-footer">
                                              <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
										 
                                              <button class="btn btn-warning" type="button" value="Confirm" name="delete" onclick="deleteQuestion()" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>
                              
            </form>   
            
         <?PHP } ?>
            
                              </div>
                          </div>
                      </section>
					  </div>





									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="time_table.php?m=<?PHP echo date('Y-m',strtotime($f_test_list['date'])) ?>-01" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                              </div>
							   <?PHP     echo $report ?>
						</div>
                  </section>
                  </div>
                </aside>


              	<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>

 <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['date_time_picker'].$basic_js_details_array['drop_down'].$basic_js_details_array['text_editor_small']; ?>
<script>


$(document).ready(function() {
  $('.dtcalendar').datetimepicker({
	format: "DD-MM-YYYY HH:mm"
    });
  $('#chapter_list_bak').multipleSelect({ });
  callTEEditor("#class_info"); 
  callTEEditor("#assignment_info"); 
}); 
<?PHP if($edit_row_id){ ?>
        
function callQDelete(qid,key){ 
    $("#question_id").val(qid);
    $("#question_key").val(key);
    $("#myModal4").modal("show");
} 
function deleteQuestion(){ 
var key1=$("#eq_id").val();
var key2=$("#question_id").val();
var key3=$("#question_key").val();
if(key1 && key2 && key3){
        $("#questionInfo1").html("<p class='text-success'>Deleting....</p>");
        $.ajax({
            url: 'subject_test_more.php',
            type: 'POST',
            data: { 
                flag: 3,
                eid: key1,
                qid: key2,
                key: key3  
            },
            success: function (response_text) { 
                var obj = JSON.parse(response_text); 
                if (obj[0] == 1) { 
                    $("#question_id").val('');
                    $("#question_key").val('');
                    $("#questionInfo1").html(''); 
                    $("#question_container").html(obj[1]); 
                    $("#myModal4").modal("hide"); 
                } else {
                    $("#questionInfo1").html(obj[1]); 
                }
            },
            error: function (r, s, e) {
                $("#questionInfo1").html(obj[1]);  
            }
        });
    }
    else{
        $("#questionInfo1").html("<p class='text-danger'>Please try again....</p>"); 
    }
}
function callQuestion(qid,key){
    formreset();
    $("#question_id").val(qid);
    $("#question_key").val(key);   
    if(qid=='add_new'){
        $(".model-flag").css("display","block");
        $("#myModal3").modal("show");
        callTEEditor("#q_question");
        callTEEditor("#q_option1"); 
        callTEEditor("#q_option2"); 
        callTEEditor("#q_option3"); 
        callTEEditor("#q_option4"); 
    }
    else{
        $("#myModal3").modal("show"); 
        $(".model-flag").css("display","none");
        $("#questionInfo").html("<p class='text-success'>Loading....</p>");
        $.ajax({
            url: 'subject_test_more.php',
            type: 'POST',
            data: { 
                flag: 2,
                qid: qid,
                key: key  
            },
            success: function (response_text) { 
                var obj = JSON.parse(response_text);
                if (obj[0] == 1) {  
                    $("#questionInfo").html(''); 
                    $("#q_order").val(obj[1])
                    $("#q_question").val(obj[2]);
                    $("#q_option1").val(obj[3]);
                    $("#q_option2").val(obj[4]);
                    $("#q_option3").val(obj[5]);
                    $("#q_option4").val(obj[6]);
                    $("input[name='q_option'][value='" + obj[7] + "']").trigger('click');
                    $(".model-flag").css("display","block");
                    
                    callTEditor("#q_question");
                    callTEEditor("#q_option1"); 
                    callTEEditor("#q_option2"); 
                    callTEEditor("#q_option3"); 
                    callTEEditor("#q_option4"); 
                } 
            },
            error: function (r, s, e) {
                $("#questionInfo").html(obj[1]);  
            }
        });
    }
}
function saveQuestion(){
var key1=$("#eq_id").val();
var key2=$("#question_id").val(); 
$("#q_question").val(tinymce.get("q_question").getContent());
$("#q_option1").val(tinymce.get("q_option1").getContent());
$("#q_option2").val(tinymce.get("q_option2").getContent());
$("#q_option3").val(tinymce.get("q_option3").getContent());
$("#q_option4").val(tinymce.get("q_option4").getContent());
var datastring = $("#questionForm").serialize()+"&flag=1";  
    if(key1 && key2){
        $("#questionInfo").html("<p class='text-success'>Saving....</p>");
        $.ajax({
            url: 'subject_test_more.php',
            type: 'POST',
            data: datastring,
            success: function (response_text) { 
                var obj = JSON.parse(response_text);
                if (obj[0] == 1) { 
                    $("#questionInfo").html(''); 
                    $("#question_container").html(obj[1]); 
                    $("#myModal3").modal("hide"); 
                    formreset();
                } else {
                    $("#questionInfo").html(obj[1]); 
                }
            },
            error: function (r, s, e) {
                $("#questionInfo").html(obj[1]);  
            }
        });
    }
    else{
        $("#questionInfo").html("<p class='text-danger'>Fill all fields....</p>"); 
    } 
} 
function formreset(){ 
    $("#question_id").val(''); 
    $("#question_key").val(''); 
    $("#q_question").val("<p>&nbsp;</p>");
    $("#q_option1").val("<p>&nbsp;</p>");
    $("#q_option2").val("<p>&nbsp;</p>");
    $("#q_option3").val("<p>&nbsp;</p>");
    $("#q_option4").val("<p>&nbsp;</p>");
    if($("#q_question_ifr").length>0)tinymce.remove('#q_question'); 
    if($("#q_option1_ifr").length>0)tinymce.remove('#q_option1'); 
    if($("#q_option2_ifr").length>0)tinymce.remove('#q_option2');  
    if($("#q_option3_ifr").length>0)tinymce.remove('#q_option3'); 
    if($("#q_option4_ifr").length>0)tinymce.remove('#q_option4'); 
    $("#q_question").val("");
    $("#q_option1").val("");
    $("#q_option2").val("");
    $("#q_option3").val("");
    $("#q_option4").val("");
}
<?PHP } ?>
</script>




  </body>
</html>