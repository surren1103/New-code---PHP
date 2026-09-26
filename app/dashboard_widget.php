<?PHP
session_start();
if(!$_SESSION['tvusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');


$gflag=$_REQUEST['flag'];

if($flag==1)
{
 $_REQUEST['flag']=3;
$final_result=array();
$final_result[0]=0;
$final_result[1]='';
$final_result[2]='';
$dreslt=getFinalDashboardContent();
if($dreslt[0])
{ 
$final_result[0]=1;
$final_result[1]=$dreslt[0].$dreslt[1];
$final_result[2]=$dreslt[2];
}
echo json_encode($final_result);
}
else if($flag==2)
{
 
    $final_result=array();
    $final_result[0]=0;
    $final_result[1]='';
    $final_result[2]='';
    $final_result[3]='';
    $dreslt=getlivevideoContent();
    if($dreslt[0])
    {
        $final_result[0]=1;
        $final_result[1]=$dreslt[0];
        $final_result[2]=$dreslt[1];
        $final_result[3]=$dreslt[2];
    }
    echo json_encode($final_result); 
}



function getFinalDashboardContent()
{
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysql_query($sql_c_academic);
$row_c_academic=mysql_fetch_array($result_c_academic);
$academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];
$academic_date=date('Y-m-d'); 
$dashboard_list=array(
"staff_attendance" =>"Staff Attendance" ,
"staff_attendance_incampus" => "Staff Attendance (Incampus)" ,
"staff_leave_absent" => "Staff Leave/Absent" ,
"staff_permission" => "Staff Permission" ,
"staff_details" => "Staff Details" ,
"staff_current" => "Staff Current",
"student_attendance" => "Student Attendance" ,
"internship_attendance" => "Internship Attendance" ,
"internship_attendance_batch" => "Internship Attendance (Batch)" ,
"internship_leave_absent" => "Internship Leave/Absent" ,
"internship_permission" => "Internship Permission" , 
"student_details" => "Student Details" , 
"student_hostel" => "Hostel" ,
"gents_hostel_attendance" => "Gents Hostel Attendance" ,
"ladies_hostel_attendance" => "Ladies Hostel Attendance" ,
"student_scholarship" => "Scholarship" ,
"student_firstgraduate" => "First Graduate" );
include_once('dashboard_more.php');

$academic_date=date('Y-m-d',strtotime($academic_date));    
$academic_date_str=strtotime($academic_date);  
$academic_date_time=date('Y-m-d H:i:s');
                
$finalDBContent='<ul class="web-slider">';
$li_counter=0;
$finalQueryContent='';


$sql_section=mysql_query('SELECT * FROM  master_setup WHERE category="Event Type"  AND del!=0 ORDER BY category_order ASC'); 
$event_type_array=array();
while(($row_section=mysql_fetch_array($sql_section))!==false)
{
$s_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$event_type_array[$s_id]=$category_name; 
} 
$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
$result_section=mysql_query($sql_section); 
$dept_type_array=array();
while(($row_section=mysql_fetch_array($result_section))!==false)
{
	$s_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$dept_type_array[$s_id]=$category_name; 
}

$sql_section=mysql_query('SELECT * FROM  tv_academic_event  WHERE   del=1 AND (event_date="'.$academic_date.'" OR (DATE(from_date)<="'.$academic_date.'" AND DATE(to_date)>="'.$academic_date.'" )) ORDER BY from_date ASC');

 if(mysql_num_rows($sql_section)>0)
{ 
 while(($row_group=mysql_fetch_array($sql_section))!==false)
 {
	$g_id=$row_group['id'];
	$g_title=$row_group['title'];
	$g_from_date=$row_group['from_date'];
	$g_to_date=$row_group['to_date'];
	$g_e_type=$row_group['e_type'];
	$g_e_department=$row_group['e_department'];
	$g_e_description=$row_group['e_description'];
	
	
	$date_f_string='';
	if($g_from_date && $g_from_date!='0000-00-00 00:00:00')
	{
		$date_f_string=date('d-m-Y h:i a',strtotime($g_from_date)); 
	} 
		
	if($g_to_date && $g_to_date!='0000-00-00 00:00:00')
	{
	    if($g_from_date && $g_to_date && $g_from_date!=$g_to_date)
	    {
	        if(date('d-m-Y',strtotime($g_from_date))==date('d-m-Y',strtotime($g_to_date)))
	        $date_f_string.=' - '.date('h:i a',strtotime($g_to_date));
	        else
	        $date_f_string.=' - '.date('d-m-Y h:i a',strtotime($g_to_date));
	    }
	    else 
	        $date_f_string.=($date_f_string?' - ':'').date('d-m-Y h:i a',strtotime($g_to_date)); 
		
	} 
		
		
		
	$g_e_department_list=explode(',',$g_e_department);
	$g_e_department_str='';
	if(sizeof($g_e_department_list)==sizeof($dept_type_array))
	$g_e_department_str='All';
	else
	{
    	foreach($g_e_department_list as $d_id)
    	{
    	    $g_e_department_str.=$dept_type_array[$d_id].', ';
    	}
    	if($g_e_department_str)$g_e_department_str=substr($g_e_department_str,0,-2);
	}
	
	$finalDBContent.='
	<li><div  class="widget_container events"><div class="col-sm-12 dashboard-container">
    <section class="panel">  
    <div class="event_container"> 
    <p class="widget_title_2">'.$event_type_array[$g_e_type].($date_f_string?' | '.$date_f_string:'').'</p> 
    <p class="widget_title_1"> '.stripslashes($g_title).' </p>
    <p class="widget_lastsync">'.($g_e_department_str?'Department: '.$g_e_department_str:'').'</p>
    <div class="event_content">'.stripslashes($g_e_description).'</div>
    </div> 
    </section>
    </div></div></li>';
    $li_counter++;
 }
}


 

                

                $sql_select="SELECT * FROM tv_access_tb WHERE del=1 AND status=1 AND options='dashboard' ORDER BY widget_order ASC";
                $result_select=mysql_query($sql_select);
                $counter=0;
                while(($row_select=mysql_fetch_array($result_select))!==false)
                {
					
					$cat_name=$row_select['widget_name'];
					if($dashboard_list[$cat_name]){
					if($cat_name=='staff_details')
					{ 
					 $lidata=staff_details($academic_date);
				  	 $finalDBContent.=$lidata[0];
				  	 $li_counter+=$lidata[1];
					}
					else if($cat_name=='student_details')
					{
					 $lidata=student_strength($academic_date,$academic_year_ref);
				  	 $finalDBContent.=$lidata[0];
				  	 $li_counter+=$lidata[1];
					}
					else{
                     $file_name='cache/wd_'.md5($cat_name).'.txt';
                     if(file_exists($file_name))
                     $file_content=file_get_contents($file_name);
                     if(trim($file_content)=='')
                     $file_content='<div class="col-sm-12 dashboard-container" >
						<section class="panel">
						<div class="revenue-head">
							<span>

							</span>
							<h3>'.$dashboard_list[$cat_name].'</h3>
						</div>
						<div class="dashboard-panel no-padding text-center">
						 </div>
						</section>
					  </div>';
          
						
					  $finalDBContent.='<li> <div id="'.$cat_name.'" class="widget_container">'.$file_content.'</div></li> ';
					  $li_counter++;

					  if($cat_name=='student_details' || $cat_name=='student_scholarship' || $cat_name=='student_firstgraduate')
						$widget_call_details['student'][]=$cat_name;
					  else if($cat_name=='student_attendance' || $cat_name=='internship_attendance' || $cat_name=='internship_attendance_batch' || $cat_name=='internship_leave_absent' || $cat_name=='internship_permission')
						$widget_call_details['student_att'][]=$cat_name;
					  else if($cat_name=='staff_attendance' || $cat_name=='staff_attendance_incampus' || $cat_name=='staff_leave_absent')
						$widget_call_details['staff_att'][]=$cat_name;
					  else if($cat_name=='student_hostel' || $cat_name=='gents_hostel_attendance' || $cat_name=='ladies_hostel_attendance')
						$widget_call_details['student_hostel'][]=$cat_name;
					  else
						$widget_call_details[$cat_name][]=$cat_name;
						$counter++;
					}
					}  
                }
                
                foreach($widget_call_details as $wcat => $warray)
				$finalQueryContent.='<input type="hidden" name="widgetUpdate[]" value="&w='.implode(',',$warray).'&d='.$academic_date_str.'" />';
                
                
                 
                
    
                $cur_month=date('m',strtotime($academic_date));
                $cur_day=date('d',strtotime($academic_date));
                $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$academic_date') 
                AND MONTH(staff_dob)='$cur_month' AND DAY(staff_dob)='$cur_day'   ORDER BY staff_id ASC"; 
                $about_result=mysql_query($sql_sub);
                $birthday_profile_details=array();
                $sno=0;
                $st_no=0;
                while(($rows= mysql_fetch_array($about_result))!==false)
                {
                    $s_id=$rows['id'];
        			$staff_id=$rows['staff_id'];
        			$name_title=$rows['staff_title'];
        			$staff_name=$rows['staff_name'];
        			$staff_initial=$rows['staff_initial'];
        			$staff_bg=$rows['staff_bg'];
        			$staff_dob=$rows['staff_dob'];
        			
        			 
                    $name_title=(trim($name_title)?$name_title.'. ':''); 
                    if(trim($staff_initial)!='') $staff_initial='. '.trim($staff_initial);
                    $staff_name=trim($name_title.$staff_name.$staff_initial);
 
                    $designation='';
                    $sql_search="SELECT B.name FROM staff_designation_tb AS A INNER JOIN staff_desg_master AS B ON A.designation=B.id 
                    WHERE A.del=1 AND A.staff_id='$s_id' ORDER BY A.id DESC";
                    $result_search=mysql_query($sql_search);
                    if(mysql_num_rows($result_search)>0)
                    {
                    $row_search=mysql_fetch_array($result_search); 
                    $designation=$row_search[0]; 
                    }
                      
                    $file_name='../img/empty_image.gif';
                    $file_name1="../files/staff_idcard/".strtoupper(strtolower($staff_id)).".png";
                    $file_name2="../files/staff_idcard/".strtoupper(strtolower($staff_id)).".JPG";
                    if(file_exists($file_name1))
                    $file_name=$file_name1;
                    else if(file_exists($file_name2))
                    $file_name=$file_name2;
                    
                    $birthday_profile_details[$sno].='<div class="stbday_container">
                    <div class="stbday_image"><img src="'.$file_name.'" /></div>
                    <p class="widget_title">Happy </p>
                    <p class="widget_title_1">Birthday </p>
                    <p class="stbday_name">'.$staff_name.'</p>
                    <p class="stbday_designation">'.$designation.'</p>
                    </div>';
                    $st_no++;
                 //   if($st_no%8==0)
                    $sno++;
                     
                }
                
                $sql_section='SELECT id,  degree_name, course_name FROM basic_setup_course_tb WHERE  del=1';
                $result_section=mysql_query($sql_section);
                $course_name_list=array();
                while(($row_section= mysql_fetch_array($result_section))!==false)
                {
                $degree_id=$row_section['id'];
                $degree_name=$row_section['degree_name'];
                $course_name=$row_section['course_name'];  
                $degree_name=stripslashes($degree_name);
                $course_name=stripslashes($course_name);
                $course_name_list[$degree_id][0]=$degree_name;
                $course_name_list[$degree_id][1]=$course_name;
                }
                    
                $sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$academic_date') 
                AND MONTH(student_dob)='$cur_month' AND DAY(student_dob)='$cur_day'   ORDER BY register_no ASC";
                $about_result=mysql_query($sql_sub); 
                while(($rows= mysql_fetch_array($about_result))!==false)
                {
                    $s_id=$rows['id'];
        			$register_no=$rows['register_no']; 
        			$student_name=$rows['student_name'];
        			$student_initial=$rows['student_initial']; 
        			$course_id=$rows['course_id'];  
        			
        			  
                    if(trim($student_initial)!='') $student_initial='. '.trim($student_initial);
                    $student_name=trim($student_name.$student_initial);
 
                    $designation=''; 
                      
                    $file_name='../img/empty_image.gif';
                    $file_name1="../files/student_idcard/".strtoupper(strtolower($register_no)).".png";
                    $file_name2="../files/student_idcard/".strtoupper(strtolower($register_no)).".JPG";
                    if(file_exists($file_name1))
                    $file_name=$file_name1;
                    else if(file_exists($file_name2))
                    $file_name=$file_name2;
                    
                    $cname=$course_name_list[$course_id][1]; 
                    $cacy=$academic_year_ref[$cname]; 
                    if($cacy){
                     $sql_section='SELECT current_year FROM student_academic_tb WHERE register_no="'.$register_no.'" AND del=1 AND academic_year="'.$cacy.'" ';
                    $result_section=mysql_query($sql_section);
                    $row_section=mysql_fetch_array($result_section); 
                    $current_year=$row_section['current_year'];
                    $designation=convertNYear($current_year, $course_name);
                    }
                    $designation=trim($designation.' '.$course_name_list[$course_id][0]);
                    
                    
                    
              
                    
                    $birthday_profile_details[$sno].='<div class="stbday_container">
                    <div class="stbday_image"><img src="'.$file_name.'" /></div>
                    <p class="widget_title">Happy </p>
                    <p class="widget_title_1">Birthday </p>
                    <p class="stbday_name">'.$student_name.'</p>
                    <p class="stbday_designation">'.$designation.'</p>
                    </div>';
                    $st_no++;
                   // if($st_no%8==0)
                    $sno++;
                     
                }
                
                
                foreach($birthday_profile_details as $stafflist)
                {
                    $finalDBContent.='<li><div  class="widget_container today_bday"><div class="col-sm-12 dashboard-container">
                        <section class="panel">   
                         '.$stafflist.' 
                        </section>
                      </div></div></li>';
                      $li_counter++;
                }

                $about_query="SELECT A.title, B.attachment, B.g_type, B.id  FROM  web_photo_gallery AS A INNER JOIN web_photo AS B ON A.id=B.ref_id  where A.del = 1 AND B.del=1 AND A.from_date<='$academic_date_time' AND A.to_date>='$academic_date_time' ORDER BY A.from_date ASC, A.id ASC, B.photo_order ASC";
                $about_result=mysql_query($about_query);
                while(($rows= mysql_fetch_array($about_result))!==false)
                {
                    $p_title= $rows[0];
                    $p_image= $rows[1];
                    $g_type= $rows[2];
                    $g_type_id= $rows[3];
                    $p_title=addslashes($p_title);
                    if($g_type=='photo')
                    {
                    if($p_image && file_exists('../img/gallery/'.$p_image))
                    {
                      $finalDBContent.='<li><div  class="widget_container gallery"><div class="col-sm-12 dashboard-container">
                        <section class="panel"> 
                        
                        <div class="dashboard-panel">
                        <img src="../img/gallery/'.$p_image.'" />
                         </div>
                        </section>
                      </div></div></li>';
                      $li_counter++;
                      /* <div class="revenue-head">
                            <h3>'.$p_title.'</h3>
                        </div> */
                    }
                    }
                    else if($g_type=='video' && trim($p_image))
                    {
                         $finalDBContent.='<li>
                        <yvtag id="yvideo_'.$g_type_id.'">'.trim($p_image).'</yvtag> 
                        <div  class="widget_container gallery"><div class="col-sm-12 dashboard-container">
                        <section class="panel"> 
                        
                        <div class="dashboard-panel" id="con_yvideo_'.$g_type_id.'">
                         <div id="play_yvideo_'.$g_type_id.'" class="video_player"></div>
        
                         </div>
                        </section>
                      </div></div> 
                        
                        </li>';
                        $li_counter++;
                    } 



                }





               $file = file_get_contents(ADMIN_PATH.'/tv/web_pages.php', true);
               $file_config=(array) json_decode($file, true);
               $sql_select="SELECT * FROM tv_access_tb WHERE del=1 AND status=1 AND options='web' ORDER BY widget_order ASC";
               $result_select=mysql_query($sql_select);
               while(($row_select=mysql_fetch_array($result_select))!==false)
               {

                   $cat_name=$row_select['widget_name'];
                   if($cat_name=='events')
                   {
                     foreach($file_config['events'] as $event)
                     {
                     $finalDBContent.='<li><div class="col-sm-12 dashboard-container">
                       <section class="panel">
                       <div class="revenue-head">
                           <h3>Events</h3>
                       </div>
                       <div class="dashboard-panel page">
                         <h4>'.stripslashes($event['title']).'</h4>
                         <p>'.stripslashes($event['start'].
                         ($event['type']?' | '.$event['type']:'').
                         ($event['venue']?' | Venue:'.$event['venue']:''))
                         .'</p><br><br>'.stripslashes($event['content']).'
                        </div>
                       </section>
                     </div></li>';
                     $li_counter++;
                    }
                   }
                   else if($cat_name=='announcement')
                   {
                     foreach($file_config['announcement'] as $event)
                     {
                     $finalDBContent.='<li><div class="col-sm-12 dashboard-container">
                       <section class="panel">
                       <div class="revenue-head">
                           <h3>Events</h3>
                       </div>
                       <div class="dashboard-panel page">
                         <h4>'.stripslashes($event['title']).'</h4>
                         <p>'.stripslashes($event['start']) .'</p>
                         <br><br>'.stripslashes($event['content']).'
                        </div>
                       </section>
                     </div></li>';
                     $li_counter++;
                    }
                   }

               }



$finalDBContent.='</ul>';

$sql_chapter='SELECT title, description FROM  staff_announcement WHERE del=1 AND from_date<="'.$academic_date.'" AND to_date>="'.$academic_date.'"  ORDER BY from_date DESC';
$result_chapter=mysql_query($sql_chapter);
$ann_marquee='';
if(mysql_num_rows($result_chapter)>0)
{ 
$ann_counter=0;
while(($row_chapter=mysql_fetch_array($result_chapter))!==false)
{
$event_title=$row_chapter['title'];
$event_description=$row_chapter['description'];
$ann_marquee.='<strong>'.strtoupper(strtolower(stripslashes(strip_tags($event_title)))).' : </strong> '.stripslashes(strip_tags($event_description)). ' ::::: ';
 $ann_counter++;
}
}  

if($finalQueryContent=='')
$finalQueryContent='<input type="hidden" name="widgetUpdate[]" value="" />';
$finalQueryContent.='<input type="hidden" name="list_counter" id="list_counter" value="'.($li_counter-1).'" />';




return array($finalDBContent, $finalQueryContent,$ann_marquee);
}

function getlivevideoContent(){
    $academic_date=date('Y-m-d H;i:s');
    $sql_chapter='SELECT * FROM  live_setup_tb WHERE id=1 AND ((from_timestamp<="'.$academic_date.'" AND to_timestamp>="'.$academic_date.'") OR direct_live=1) ';
    $result_chapter=mysql_query($sql_chapter);
    $ann_marquee='';
    $lastupdate='';
    $live_video_content='';
    if(mysql_num_rows($result_chapter)>0)
    {  
        $row_chapter=mysql_fetch_array($result_chapter); 
        $event_title=$row_chapter['event_title'];
        $event_description=$row_chapter['player_widget'];
        $updated_dt=$row_chapter['updated_dt'];
        
        $live_video_content=stripslashes($event_description);
        $lastupdate=strtotime($updated_dt);
        $ann_marquee='<strong> LIVE : </strong> '.stripslashes(strip_tags($event_title)); 
    }
    
   return array($lastupdate, $live_video_content, $ann_marquee);
}

?>
  