<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
ini_set('max_execution_time', 5 );
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;
  
}
}
else
{
    
  
    
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$f_test_list=array();  
if($e_id=='')
$e_id=$_REQUEST['id'];
$e_temp=explode('_____',$e_id);
if($e_temp[0]==md5('apdch_test_'.$e_temp[1])){
    $e_split=explode('___',$e_temp[1]);
    $f_test_list['course']=$e_split[0];
    $f_test_list['ayear']=$e_split[1];
    $f_test_list['cyear']=$e_split[2];
    $f_test_list['atype']=$e_split[3];
    $f_test_list['subject']=$e_split[4];
    $f_test_list['period']=$e_split[5]; 
    $f_test_list['date']=date('Y-m-d',$e_split[6]);
    include("elearn_subreport.php");
    exit;
}

}

$category_type_ref=$_REQUEST['a_pass_type']; 
 
function convertNYear1($year, $ctype='1')
{
   if(strtolower($ctype)=="u.g")
   $year_label_array=array('','I','II','III','IV','Int.','VI','VII','VIII','IX','X');
   else if(strtolower($ctype)=="p.g")
   $year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');
   else
   $year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');

   return $year_label_array[$year];
} 
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
    <style>
        .calendar { float: left; }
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-1">Date <span class="text-danger" >*</span></label>
              <div class="col-sm-2">
<input name="attendance_date" type="text" class="form-control calendar" id="attendance_date"  value="<?PHP echo $_POST['attendance_date']; ?>"   />
              &nbsp; </div>
              
             <?PHP
         
         if($category_type_ref=='Clinical'){
           $s2=' checked ';
           $cat_type.='AND B.subject_category!=11';
           $exam_cat='Clinical';
         }
           else {
           $s1=' checked ';
           $cat_type.='AND B.subject_category=11';
           $exam_cat='Theory';
           }
           
     ////      echo "^^^^".$category_type_ref;
           
           ?>
              
                 
            <div class="col-sm-2">
            <label><input name="a_pass_type" type="radio" id="a_pass_type1" <?PHP echo $s1 ?>  value="Theory" /> Theory</label>
            <label><input name="a_pass_type" type="radio" id="a_pass_type2" <?PHP echo $s2 ?>  value="Clinical" /> Clinical/Practical</label>
            </div>
            <div class="col-sm-1">
                  <button type="submit" class="btn btn-danger" value="Go">Go</button> &nbsp; 
            </div>
            <div class="col-sm-1">
                  <?PHP if($_POST['attendance_date']){ ?><input type="button" name="Submit" value="Print" class="btn btn-info pull-right" onclick="callPrintContent('form_details_panel','1','')" /> <?PHP } ?>
            </div>
          </div>

           

    <?PHP

        $attendance_date=$_POST['attendance_date']; 
        if($attendance_date )
        {
         
           $cur_date=date('Y-m-d',strtotime($attendance_date));
           $day=strtolower(date('l',strtotime($attendance_date)));   
           $prd_day=strtolower(date('l',strtotime($attendance_date)));
            
          $att_header=array();
          $att_header[0]=' E-Learning';
          $att_header[1]=$cur_date.' | '.$day;
          callPrintHeader($att_header,'1');
          
            
           

            

             $course_name_array=array();
             $degree_name_array=array();
             $room_details_array=array();
             $subject_list_array=array();
             $subject_subcat_array=array();
             $period_list_array=array();
             $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
               while(($row_section=mysqli_fetch_array($result_section))!=false)
                 {
                  $c_id=$row_section['id'];
                  $degree_name=$row_section['degree_name'];
                  $course_name=$row_section['course_name'];
                  $department_short_name=$row_section['department_short_name'];

                  $degree_name=stripslashes($degree_name);
                  $department_name=stripslashes($department_name);
                  if(trim($department_short_name)!='' && trim($department_short_name)!='-')
                  $department_short_name=' - '.$department_short_name;
                  else
                  $department_short_name='';
                  $degree_name_array[$c_id]=$degree_name.$department_short_name;
                  $course_name_array[$c_id]=$course_name;
                }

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
                
                $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>'$cur_date') AND B.del=1 AND B.is_academic=1 ORDER BY A.staff_id ASC";
                $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
                while(($row_staff=mysqli_fetch_array($result_staff))!=false)
                {
                  $st_id=$row_staff['id'];
                  $staff_id=$row_staff['staff_id'];
                  $name_title=$row_staff['staff_title'];
                  $staff_name=$row_staff['staff_name'];
                  $staff_initial=$row_staff['staff_initial'];
                  $st_label=$staff_id.' | '.stripslashes(trim($name_title.'. '.$staff_initial.' '.$staff_name));
                  $staff_list_array[$st_id]=$st_label;
                }         
             $time_table='<div  id="form_details_panel"> 
             <table width="100%"   border="0" cellpadding="5" cellspacing="0" class="table table-bordered">
             <thead>
             <tr>
               <th width="5%" height="35"  nowrap>#</th>
               <th width="10%" height="35"  nowrap>Staff</th>
               <th width="5%" align="center" >Period</th>
               <th width="15%" align="center" >Time</th>
               <th width="15%" align="center" >Course</th>
               <th width="5%" align="center" >Batch</th>
               <th width="15%" align="center" >Subject</th>
               <th width="10%" align="center" >Type</th>
               <th width="10%" align="center" >Topic</th>
               <th width="10%" align="center" >Room</th>
               </tr>
               </thead>
               <tbody>';
               $day_str=array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
 
               $counter=0;
               
            /*    $sql_search="SELECT * FROM staff_profile_tb WHERE del=1  ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             while(($row_search=mysqli_fetch_array($result_search))!=false){
             $st_id=$row_search['id'];
             $staff_id=$row_search['staff_id'];
             $att_category=$row_search['att_category'];         
             $late_permission=getLPTime($att_category);
              

               // timetable_tb :course_id, academic_year, current_year, academic_type, t_day, period, subject_id, batch_no, staff_id, from_date, to_date ;

                 $atteandance_status=getAttendanceTime($st_id,$staff_id,$cur_date,$late_permission);


                 if(strtolower($atteandance_status[4])!='h')
                 {*/

                   $sql_tsub="SELECT  DISTINCT(A.subject_id) , A.course_id, A.academic_year, A.current_year, A.academic_type,  A.period, A.batch_no, A.staff_id, A.topic_id, A.id FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id WHERE A.del=1 AND B.del=1 $cat_type AND A.academic_type='regular' AND A.t_day='$day'  AND A.from_date<='$cur_date' AND A.from_date!='0000-00-00' AND (A.to_date>='$cur_date' OR A.to_date='0000-00-00')   ORDER BY A.course_id ASC, A.current_year ASC, A.period ASC";
                 //  echo $sql_tsub;
                   $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
                   $trow=mysqli_num_rows($result_tsub);
                   if($trow>0){ 
                   while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
                   {

                     $tt_subject_id=$row_tt['subject_id'];
                     $tt_course_id=$row_tt['course_id'];
                     $tt_academic_year=$row_tt['academic_year'];
                     $tt_current_year=$row_tt['current_year'];
                     $tt_academic_type=$row_tt['academic_type'];
                     $tt_period=$row_tt['period'];
                     $tt_batch_no=$row_tt['batch_no'];
                     $tt_from_date=$row_tt['from_date'];
                     $tt_to_date=$row_tt['to_date'];
                     $tt_staff_id=explode(',',$row_tt['staff_id']);
                     $tt_topic_id=$row_tt['topic_id'];
                     $tt_t_id=$row_tt['id'];
                     $cname=$course_name_array[$tt_course_id];
                     $ayear=convertNYear1($tt_current_year, $cname);

                     $pno_str=$cname.'_'.$tt_current_year.'_'.$tt_academic_type.'_'.$day.'_'.$tt_period;
                     if($period_list_array[$pno_str]==''){
                     $period_day_string=' AND (p_days="'.$day.'" OR p_days LIKE "'.$day.',%" OR p_days LIKE "%,'.$day.'" OR p_days LIKE "%,'.$day.',%")';
                     $sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no="'.$tt_period.'" AND course_name="'.$cname.'" AND academic_year="'.$tt_current_year.'" AND academic_type="'.$tt_academic_type.'"  '.$period_day_string.'  ORDER BY  period_no+0 ASC');
                     $row_period=mysqli_fetch_array($sql_period);
                     $from_time=$row_period[0];
                     $to_time=$row_period[1];
                     $ftime=$ttime='';
                     if($from_time!='00:00:00' && $from_time)
                     $ftime=date('h:i a',strtotime(date('d-m-Y').' '.$from_time));
                     if($to_time!='00:00:00' && $to_time)
                     $ttime=date('h:i a',strtotime(date('d-m-Y').' '.$to_time));
                     $period_list_array[$pno_str]=$ftime.' - '.$ttime;
                     }
                     $period_time=$period_list_array[$pno_str];
                    
                     $f_tt_link=$tt_course_id.'___'.$tt_academic_year.'___'.$tt_current_year.'___'.$tt_academic_type.'___'.$tt_subject_id.'___'.$tt_period.'___'.strtotime($cur_date);
                     $f_tt_link=md5("apdch_test_".$f_tt_link).'_____'.$f_tt_link;
                     if($subject_list_array[$tt_subject_id]['id']=='')
                     {
                       $sql_sub="SELECT  subject_id, subject_category, subject_name,  room_no, s_batch FROM basic_subject_tt_tb WHERE del=1 AND id='$tt_subject_id' ";
                       $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
                       $row_tsection=mysqli_fetch_array($result_sub);
                       $t_subject_id=$row_tsection['subject_id'];
                       $t_subject_category=$row_tsection['subject_category'];
                       $t_subject_name=$row_tsection['subject_name'];
                       $t_room_no=$row_tsection['room_no'];
                       $t_s_batch=$row_tsection['s_batch'];
                       $subject_list_array[$tt_subject_id]['id']=$t_subject_id;
                       $subject_list_array[$tt_subject_id]['name']=stripslashes($t_subject_name);
                       $subject_list_array[$tt_subject_id]['cat']=$subject_subcat_array[$t_subject_category];
                       $subject_list_array[$tt_subject_id]['room']=$room_details_array[$t_room_no];
                       $subject_list_array[$tt_subject_id]['batch']=$t_s_batch;
                     }
                     $f_sub_name=$subject_list_array[$tt_subject_id]['name'];
                     $f_sub_cat=$subject_list_array[$tt_subject_id]['cat'];
                     $f_sub_room=$subject_list_array[$tt_subject_id]['room'];
                     $f_sub_batch=$subject_list_array[$tt_subject_id]['batch'];

                     
                     $tt_batch_str='';
                     if($f_sub_batch==1)
                     {
                       $tt_batch_list=explode(',',$tt_batch_no);
                       foreach($tt_batch_list as $btchno)
                       $tt_batch_str.=$sub_batch[$btchno].', ';
                     }
                     if($tt_batch_str)
                     $tt_batch_str=substr($tt_batch_str,0,-2);
                     else
                     $tt_batch_str='-';
                     $staff_name_str=array();
                     foreach($tt_staff_id as $st_id){
                         $st_id=trim($st_id); 
                         if($st_id)
                         $staff_name_str[]=$staff_list_array[$st_id];
                     }
                     
                      
      $sql_topic='SELECT A.id,A.name,B.name,B.id FROM basic_subject_unit AS A INNER JOIN  basic_subject_chapter AS B ON A.id=B.u_id WHERE  A.del=1 AND B.del=1 AND A.subject_id="'.$tt_subject_id.'" ORDER BY B.name ASC';
               $result_topic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_topic);
                while(($row_topic=mysqli_fetch_array($result_topic))!=false)
                {
                 	$unit_id=$row_topic[0];
            			$unit_name=$row_topic[1];
                        $topic_name=$row_topic[2];
                        $topic_id=$row_topic[3];
            			$unit_name=stripslashes($unit_name);
                        $topic_list_array[$topic_id]=$unit_name.'-'.$topic_name;
                } 
               
               
               
               $row_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
              
            	 	 
            
            	 
            	   
                     
                     $test_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM activity_task_tb WHERE del=1 AND
                     course_id='".$tt_course_id."' AND
                     academic_year='".$tt_academic_year."' AND
                     current_year='".$tt_current_year."' AND
                     course_type='".$tt_academic_type."' AND
                     subject_id='".$tt_subject_id."' AND 
                     exam_date='".$cur_date."' LIMIT 0,1")); 
                       

                    $bgcolor='';
                   $counter++;
                     if($counter%2==0)
                     $bgcolor=' bgcolor="#f4f4f4" ';
                     
                     $time_table.=$time_table_day.'
                     <tr '.$bgcolor.'> 
                     <td '.$rspan.' nowrap   valign="top">'.$counter.'</td>
                     <td '.$rspan.' nowrap   valign="top">'.implode('<br>',$staff_name_str).'</td>
                       <td height="35" align="center" >'.$tt_period.'</td>
                       <td   >'.$period_time.'</td>
                       <td   >'.$ayear.' '.$degree_name_array[$tt_course_id].(strtolower($tt_academic_type)=='additional'?" (Add.)":"") .'</td>
                       <td >'.$tt_batch_str.'</td>
                       <td  >'.$f_sub_name.'</td>
                       <td >'.$f_sub_cat.'</td>
                       <td >'.$topic_list_array[$tt_topic_id].'</td>
                       <td  >'.$f_sub_room.'</td>
                       </tr>'; 
                     
                   }

                 }
               //}
               //}
               $time_table.='
               </tbody></table></div>';




               echo $time_table;
 
        } 
        
    
    ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>


<?PHP echo $input_reference_details ?>

   <?PHP   echo $basic_js_details_array['basic']. $basic_js_details_array['date_picker']; ?>
<script>
$( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
 
  
</script>
  </body>
</html>
