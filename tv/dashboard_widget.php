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
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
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
"student_firstgraduate" => "First Graduate",
"staff_birthday" => "Staff Birthday",
"student_birthday" => "student Birthday",
"announcement" => "Announcements",
"fee_collection" => "Fee Collection",
"log_details" => "Activty Report",
"image_gallery" => "Image Gallery",
"video_gallery" => "Video Gallery",
"circulars" => "Circulars",
"kiosk_activity" => "KIOSK Activity",
"staff_prerequest" => "Staff Leave",
"staff_prepermission" => "Staff Permission",
"staff_defaulter" => "Staff Defaulter",
"student_prerequest" => "Student Leave",
"student_prepermission" => "Student Permission",
"student_defaulter" => "Student Defulter",
"student_certificate" => "Student Certificate",
"events" => "Task",
"web_events" => "Web Events",
"youtube1" => "Youtube Video 1", 
"youtube2" => "Youtube Video 2", 
"youtube3" => "Youtube Video 3", 
"youtube4" => "Youtube Video 4"  );
include_once('dashboard_more.php');

$academic_date=date('Y-m-d',strtotime($academic_date));    
$academic_date_str=strtotime($academic_date);  
$academic_date_time=date('Y-m-d H:i:s');
                
$finalDBContent='<div class="slider"><div class="rev_slider_wrapper fullscreen-container">
      <div id="rev_slider_apdch" class="rev_slider fullscreenbanner"  data-version="5.4.8" ><ul>';
$li_counter=0;
$finalQueryContent='';


$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  master_setup WHERE category="Event Type"  AND del!=0 ORDER BY category_order ASC'); 
$event_type_array=array();
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$s_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_sname=$row_section['category_sname'];
$event_type_array[$s_id]=$category_name; 
} 
$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section); 
$dept_type_array=array();
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
	$s_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$dept_type_array[$s_id]=$category_name; 
}




    
                
                $sql_section='SELECT id,  degree_name, course_name FROM basic_setup_course_tb WHERE  del=1';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
                $course_name_list=array();
                while(($row_section= mysqli_fetch_array($result_section))!=false)
                {
                $degree_id=$row_section['id'];
                $degree_name=$row_section['degree_name'];
                $course_name=$row_section['course_name'];  
                $degree_name=stripslashes($degree_name);
                $course_name=stripslashes($course_name);
                $course_name_list[$degree_id][0]=$degree_name;
                $course_name_list[$degree_id][1]=$course_name;
                }
    
                $cur_month=date('m',strtotime($academic_date));
                $cur_day=date('d',strtotime($academic_date));
                

                //$ctime=date('H:i:s'); AND from_time<='$ctime' AND to_time >='$ctime' 

                $sql_select="SELECT * FROM tv_access_tb WHERE del=1 AND status=1 AND user_id='".$_SESSION['tvuserid_login']."' ORDER BY widget_order ASC";
                $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_select);
                $counter=0;
                $stdata=array();
                while(($row_select=mysqli_fetch_array($result_select))!=false)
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
					else if($cat_name=='student_attendance' || $cat_name=='staff_current')
					{
					    if(sizeof($stdata)==0)
					 $stdata=attendance_details($academic_date,$academic_year_ref);
					 
					 if($cat_name=='student_attendance'){
				  	 $finalDBContent.=$stdata[2][0];
				  	 $li_counter+=$stdata[2][1];
					 }
					 else if($cat_name=='staff_current'){
				  	 $finalDBContent.=$stdata[5][0];
				  	 $li_counter+=$stdata[5][1];
					 }
					} 
                    else if($cat_name=='image_gallery')
                    {
                        $about_query="SELECT A.title, B.attachment, B.g_type, B.id  FROM  web_photo_gallery AS A INNER JOIN web_photo AS B ON A.id=B.ref_id  where A.del = 1 AND B.del=1 AND A.from_date<='$academic_date_time' AND A.to_date>='$academic_date_time' AND B.g_type='photo' ORDER BY A.from_date ASC, A.id ASC, B.photo_order ASC";
                        $about_result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$about_query);
                        while(($rows= mysqli_fetch_array($about_result))!=false)
                        {
                            $p_title= $rows[0];
                            $p_image= $rows[1];
                            $g_type= $rows[2];
                            $g_type_id= $rows[3];
                            $p_title=addslashes($p_title); 
                            if($p_image && file_exists('../img/gallery/'.$p_image))
                            {
                              $finalDBContent.='
                              <li data-transition="fade" data-index="gslider-'.$li_counter.'">
                            <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                               <div class="widget_container gallery tv_'.$cat_name.'">
                              <div class="col-sm-12 dashboard-container">
                                <div class="panel"> 

                                <div class="dashboard-panel">
                                <img src="../img/gallery/'.$p_image.'" />
                                 </div>
                                </div>
                              </div></div></div></li>';
                              $li_counter++;
                              /* <div class="revenue-head">
                                    <h3>'.$p_title.'</h3>
                                </div> */
                            }   
                        }
                    } 
                    else if($cat_name=='video_gallery')
                    {
                        $about_query="SELECT A.title, B.attachment, B.g_type, B.id, B.from_time, B.to_time  FROM  web_video_gallery AS A INNER JOIN web_photo AS B ON A.id=B.ref_id  where A.del = 1 AND B.del=1 AND A.from_date<='$academic_date_time' AND A.to_date>='$academic_date_time' AND B.g_type='video' ORDER BY A.from_date ASC, A.id ASC, B.photo_order ASC";
                        $about_result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$about_query);
                        while(($rows= mysqli_fetch_array($about_result))!=false)
                        {
                            $p_title= $rows[0];
                            $p_image= $rows[1];
                            $g_type= $rows[2];
                            $g_type_id= $rows[3];
                            $g_ftime= $rows[4];
                            $g_ttime= $rows[5];
                            $dtStEnd='';
                            if($g_ftime && $g_ttime)
                            $dtStEnd='
                            data-videostartat="'.$g_ftime.'"  
                            data-videoendat="'.$g_ttime.'"';
 
                            
                            
                            $p_title=addslashes($p_title);
                             
                            if(trim($p_image))
                            {
                                 $finalDBContent.=' <li data-transition="fade" data-index="gslider-'.$li_counter.'">
                            
                                
                                <div class="tp-caption fullwidth  tp-resizeme tp-videolayer" 
			 id="slide-'.trim($p_image).'-layer-2"  
			data-type="video" 
			data-responsive_offset="on"  
			data-videowidth="[\'1366\',  \'960px\', \'640px\', \'360px\']"
data-videoheight="[\'768\',  \'540px\', \'360px\', \'240px\']" 
			data-frames=\'[{"from":"opacity:0;","speed":300,"to":"o:1;","delay":500,"ease":"Power2.easeInOut"},{"delay":"wait","speed":300,"to":"opacity:0;","ease":"nothing"}]\'
 data-ytid="'.trim($p_image).'" data-videoattributes="version=3&amp;enablejsapi=1&amp;html5=1&amp;volume=100&hd=1&amp;wmode=opaque&amp;showinfo=0&amp;rel=0;;origin=https://cis.apdch.edu.in;" data-videorate="1" data-videocontrols="controls" data-videoloop="none"		 
			data-autoplay="on" 
			data-nextslideatend="true" 
			data-volume="100" data-forcerewind="on"
			'.$dtStEnd.'
			style="z-index: 6;"> </div>
			
			 
                                </li>';
                                
                                
                                $li_counter++;
                            } 



                        }
                    } 
                    else if($cat_name=='youtube1' || $cat_name=='youtube2' || $cat_name=='youtube3' || $cat_name=='youtube4')
                    {
                        $rid=substr($cat_name,-1);
                        $sql_chapter=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT attachment FROM  tv_video_tb WHERE del=1 AND id="'.$rid.'"')); 
                        $p_image= $sql_chapter[0];
                        
                        if(trim($p_image))
                            {
                                 $finalDBContent.=' <li data-transition="fade" data-index="gslider-'.$li_counter.'"> 
                                <div class="tp-caption fullwidth  tp-resizeme tp-videolayer" 
                        			 id="slide-'.trim($p_image).'-layer-2"  
                        			data-type="video" 
                        			data-responsive_offset="on"  
                        			data-videowidth="[\'1366\',  \'960px\', \'640px\', \'360px\']"
                                    data-videoheight="[\'768\',  \'540px\', \'360px\', \'240px\']" 
                        			data-frames=\'[{"from":"opacity:0;","speed":300,"to":"o:1;","delay":500,"ease":"Power2.easeInOut"},{"delay":"wait","speed":300,"to":"opacity:0;","ease":"nothing"}]\'
                                     data-ytid="'.trim($p_image).'" data-videoattributes="version=3&amp;enablejsapi=1&amp;html5=1&amp;volume=100&hd=1&amp;wmode=opaque&amp;showinfo=0&amp;rel=0;;origin=https://cis.apdch.edu.in;" data-videorate="1" data-videocontrols="controls" data-videoloop="none"		 
                        			data-autoplay="on" 
                        			data-nextslideatend="true" 
                        			data-volume="100" data-forcerewind="on" 
                        			style="z-index: 6;"> </div>
                        	   </li>'; 
                                $li_counter++;
                            }
                            
                        
                    }
                    else if($cat_name=='announcement')
					{   
                        $sql_chapter='SELECT title, description, from_date FROM  staff_announcement WHERE del=1 AND from_date<="'.$academic_date.'" AND to_date>="'.$academic_date.'" AND tv_widget=1  ORDER BY from_date DESC';
                        $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_chapter);
                        $ann_marquee='';
                        if(mysqli_num_rows($result_chapter)>0)
                        { 
                        $ann_counter=0;
                        while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
                        {
                        $event_title=$row_chapter['title'];
                        $event_description=$row_chapter['description'];
                        $event_date=$row_chapter['from_date'];
                            
                            $finalDBContent.='
                             <li data-transition="fade" data-index="gslider-'.$li_counter.'">
                            <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                                <div  
                            class="col-sm-12 dashboard-container tv_'.$cat_name.'">
                       <div class="panel">
                       <div class="revenue-head">
                           <h3>Announcement</h3>
                       </div>
                       <div class="dashboard-panel page"> 
                       
                           <h4>'.stripslashes($event_title).'</h4>
                         <p>'.date('d-m-Y',strtotime($event_date))
                         .'</p>'.stripslashes($event_description).'
                        </div>
                       </div>
                     </div></div></li>';
                     $li_counter++;
                             
                        }
                        } 
                    }
                    else if($cat_name=='events'){
                        $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  tv_academic_event  WHERE   del=1 AND (event_date="'.$academic_date.'" OR (DATE(from_date)<="'.$academic_date.'" AND DATE(to_date)>="'.$academic_date.'" )) ORDER BY from_date ASC');
                        if(mysqli_num_rows($sql_section)>0)
                        { 
                         while(($row_group=mysqli_fetch_array($sql_section))!=false)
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
                        	<li data-transition="fade" data-index="gslider-'.$li_counter.'">
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                        	<div class="widget_container events tv_'.$cat_name.'"><div class="col-sm-12 dashboard-container">
                            <div class="panel">  
                            <div class="event_container"> 
                            <p class="widget_title_2">'.$event_type_array[$g_e_type].($date_f_string?' | '.$date_f_string:'').'</p> 
                            <p class="widget_title_1"> '.stripslashes($g_title).' </p>
                            <p class="widget_lastsync">'.($g_e_department_str?'Department: '.$g_e_department_str:'').'</p>
                            <div class="event_content">'.stripslashes($g_e_description).'</div>
                            </div> 
                            </div>
                            </div></div></div></li>';
                            $li_counter++;
                         }
                        }
                    }
                    else if($cat_name=='web_events')
                    {
                      $file_web = file_get_contents(ADMIN_PATH.'/tv/web_pages.php', true);
                      $file_config=(array) json_decode($file_web, true);
               
                     foreach($file_config['events'] as $event)
                     {
                     $finalDBContent.='
                      <li data-transition="fade" data-index="gslider-'.$li_counter.'">
                        <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                        <div class="col-sm-12 dashboard-container tv_'.$cat_name.'">
                       <div class="panel">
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
                       </div></div>
                     </div></li>';
                     $li_counter++;
                    }
                   }
                    else if($cat_name=='circulars')
					{   
                        $sql_chapter='SELECT title, s_title, description, c_date FROM  circular_tb WHERE del=1 AND c_date<="'.$academic_date.'" AND to_date>="'.$academic_date.'"   ORDER BY c_date DESC';
                        $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_chapter);
                        $ann_marquee='';
                        if(mysqli_num_rows($result_chapter)>0)
                        { 
                        $ann_counter=0;
                        while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
                        {
                        $event_title=$row_chapter['title'];
                        $event_s_title=$row_chapter['s_title'];
                        $event_description=$row_chapter['description'];
                        $event_date=$row_chapter['c_date']; 
                        
                        $f_replace=array( 
                		"_insert_student_staff_name_" => "Student", 
                		"_insert_parent_name_" => "Father", 
                		"_insert_parent_relation_" => "", 
                		"_insert_he_she_tc_" => "He/She", 
                		"_insert_his_her_tc_" => "His/Her", 
                		"_insert_he_she_" => "he/she", 
                		"_insert_his_her_" => "his/her", 
                		"_insert_register_no_" => "", 
                		"_insert_course_name_" => "", 
                		"_insert_current_year_" => "", 
                		"_insert_staff_id_" => "", 
                		"_insert_staff_designation_" => "", 
                		"_insert_staff_department_" => ""
                		);
                		foreach($f_replace as $find_str => $replace_str)
                		{
                		   $event_description=str_replace($find_str,$replace_str,$event_description);
                		}
		
                            
                            $finalDBContent.='
                             <li data-transition="fade" data-index="gslider-'.$li_counter.'">
                            <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                            <div class="col-sm-12 dashboard-container tv_'.$cat_name.'">
                       <div class="panel">
                       <div class="revenue-head">
                           <h3>Circular</h3>
                       </div>
                       <div class="dashboard-panel page">
                         <h3>'.stripslashes($event_title).'</h3>
                         <h4>'.stripslashes($event_s_title).'</h4>
                         
                         <p>'.date('d-m-Y',strtotime($event_date))
                         .'</p>
                         
                         '.stripslashes($event_description).'
                        </div>
                       </div>
                     </div></div></li>';
                     $li_counter++;
                             
                        }
                        } 
                    }
					else if($cat_name=='staff_birthday')
					{
					   $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$academic_date') AND MONTH(staff_dob)='$cur_month' AND DAY(staff_dob)='$cur_day'   ORDER BY staff_id ASC"; 
                        $about_result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_sub); 
                        while(($rows= mysqli_fetch_array($about_result))!=false)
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
                            $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_search);
                            if(mysqli_num_rows($result_search)>0)
                            {
                            $row_search=mysqli_fetch_array($result_search); 
                            $designation=$row_search[0]; 
                            }

                            $file_name='../img/empty_image.gif';
                            $file_name1="../files/staff_idcard/".strtoupper(strtolower($staff_id)).".png";
                            $file_name2="../files/staff_idcard/".strtoupper(strtolower($staff_id)).".JPG";
                            if(file_exists($file_name1))
                            $file_name=$file_name1;
                            else if(file_exists($file_name2))
                            $file_name=$file_name2;

                            $finalDBContent.='
                             <li data-transition="boxfade"  data-index="gslider-'.$li_counter.'">
                              
                            <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                              <div class="widget_container today_bday tv_'.$cat_name.'"><div class="col-sm-12 dashboard-container">
                                <div class="panel"> 
                                <div class="stbday_container">
                            <div class="stbday_image"><img src="'.$file_name.'" /></div>
                            <p class="stbday_name">'.$staff_name.'</p>
                            <p class="stbday_designation">'.$designation.'</p>
                            </div>

                                </div></div>
                              </div></div></li>';
                              $li_counter++;


                        }
					}    
					else if($cat_name=='student_birthday')
					{
					   $sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$academic_date') AND MONTH(student_dob)='$cur_month' AND DAY(student_dob)='$cur_day'   ORDER BY register_no ASC";
                        $about_result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_sub); 
                        while(($rows= mysqli_fetch_array($about_result))!=false)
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
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
                            $row_section=mysqli_fetch_array($result_section); 
                            $current_year=$row_section['current_year'];
                            $designation=convertNYear($current_year, $course_name);
                            }
                            $designation=trim($designation.' '.$course_name_list[$course_id][0]);





                            $finalDBContent.=' <li data-transition="boxfade"  data-index="gslider-'.$li_counter.'"> 
                            
                            
                            <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                            <div class="widget_container today_bday tv_'.$cat_name.'"><div class="col-sm-12 dashboard-container">
                                <div class="panel"> 
                                <div class="stbday_container">
                            <div class="stbday_image"><img src="'.$file_name.'" /></div>
                            <p class="stbday_name">'.$student_name.'</p>
                            <p class="stbday_designation">'.$designation.'</p>
                            </div>

                                </div></div>
                              </div></div></li>';
                              $li_counter++;


                        }
                
					} 
					else{
                     $file_name='cache/wd_'.md5($cat_name).'.txt';
                     if(file_exists($file_name))
                     $file_content=file_get_contents($file_name);
                     if(trim($file_content)=='')
                     $file_content='<div class="col-sm-12 dashboard-container" >
						<div class="panel">
						<div class="revenue-head">
							<span>

							</span>
							<h3>'.$dashboard_list[$cat_name].'</h3>
						</div>
						<div class="dashboard-panel no-padding text-center">
						 </div>
						</div>
					  </div>';
          
						
					  $finalDBContent.='
					   <li data-transition="fade" data-index="gslider-'.$li_counter.'">
                            <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                            <div id="'.$cat_name.'" class="widget_container tv_'.$cat_name.'">'.$file_content.'</div></div></li> ';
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
                
                
                 
                
    
                
                   

                


/*


               $file = file_get_contents(ADMIN_PATH.'/tv/web_pages.php', true);
               $file_config=(array) json_decode($file, true);
               $sql_select="SELECT * FROM tv_access_tb WHERE del=1 AND status=1 AND options='web' ORDER BY widget_order ASC";
               $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_select);
               while(($row_select=mysqli_fetch_array($result_select))!=false)
               {

                   $cat_name=$row_select['widget_name'];
                   if($cat_name=='events')
                   {
                     foreach($file_config['events'] as $event)
                     {
                     $finalDBContent.='<li data-transition="slidehorizontal" data-slotamount="5" data-masterspeed="700"><div data-x="0" data-y="0"  class="tp-caption fadeout col-sm-12 dashboard-container">
                       <div class="panel">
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
                       </div>
                     </div></li>';
                     $li_counter++;
                    }
                   }
                   else if($cat_name=='announcement')
                   {
                     foreach($file_config['announcement'] as $event)
                     {
                     $finalDBContent.='<li data-transition="slidehorizontal" data-slotamount="5" data-masterspeed="700"><div data-x="0" data-y="0"  class="tp-caption fadeout col-sm-12 dashboard-container">
                       <div class="panel">
                       <div class="revenue-head">
                           <h3>Events</h3>
                       </div>
                       <div class="dashboard-panel page">
                         <h4>'.stripslashes($event['title']).'</h4>
                         <p>'.stripslashes($event['start']) .'</p>
                         <br><br>'.stripslashes($event['content']).'
                        </div>
                       </div>
                     </div></li>';
                     $li_counter++;
                    }
                   }

               }
*/


$finalDBContent.='</ul></div></div></div>';

$sql_chapter='SELECT title, description FROM  staff_announcement WHERE del=1 AND from_date<="'.$academic_date.'" AND to_date>="'.$academic_date.'" AND tv_flash=1  ORDER BY from_date DESC';
$result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_chapter);
$ann_marquee='';
if(mysqli_num_rows($result_chapter)>0)
{ 
$ann_counter=0;
while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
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
    $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_chapter);
    $ann_marquee='';
    $lastupdate='';
    $live_video_content='';
    if(mysqli_num_rows($result_chapter)>0)
    {  
        $row_chapter=mysqli_fetch_array($result_chapter); 
        $event_title=$row_chapter['event_title'];
        $event_description=$row_chapter['player_widget'];
        $updated_dt=$row_chapter['updated_dt'];
        $event_option=$row_chapter['e_option'];
        $event_tdescription=$row_chapter['description'];
        $event_idescription=$row_chapter['w_image'];
        
          
        if($event_option==3) 
        $live_video_content="<img src='../files/announcement/$event_idescription' />";
        else if($event_option==2) 
        $live_video_content=stripslashes($event_tdescription);
        else
        $live_video_content=stripslashes($event_description);
        $lastupdate=strtotime($updated_dt);
        $ann_marquee='<strong> LIVE : </strong> '.stripslashes(strip_tags($event_title)); 
    }
    
   return array($lastupdate, $live_video_content, $ann_marquee);
}

 
    
function getWeatherData()
{   
$url = 'https://weather-ydn-yql.media.yahoo.com/forecastrss';
$app_id = 'QnOuRn76';
$consumer_key = 'dj0yJmk9MW9OaFJDOTJVcThxJnM9Y29uc3VtZXJzZWNyZXQmc3Y9MCZ4PWNi';
$consumer_secret = '36cd8dc30d7367f20c83a2d23342582cc85538dd';

$query = array(
    'location' => "Melmaruvathur, Kancheepuram, Tamilnadu, India",
    'format' => 'json',
);

$oauth = array(
    'oauth_consumer_key' => $consumer_key,
    'oauth_nonce' => uniqid(mt_rand(1, 1000)),
    'oauth_signature_method' => 'HMAC-SHA1',
    'oauth_timestamp' => time(),
    'oauth_version' => '1.0'
);

$base_info = buildBaseString($url, 'GET', array_merge($query, $oauth));
$composite_key = rawurlencode($consumer_secret) . '&';
$oauth_signature = base64_encode(hash_hmac('sha1', $base_info, $composite_key, true));
$oauth['oauth_signature'] = $oauth_signature;

$header = array(
    buildAuthorizationHeader($oauth),
    'Yahoo-App-Id: ' . $app_id
);
$options = array(
    CURLOPT_HTTPHEADER => $header,
    CURLOPT_HEADER => false,
    CURLOPT_URL => $url . '?' . http_build_query($query),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => false
);

$ch = curl_init();
curl_setopt_array($ch, $options);
$response = curl_exec($ch);
curl_close($ch);
$phpObj = json_decode($response,true);
 
$weather_icon =$phpObj['current_observation']['condition']['code'];
if($weather_icon=='')
$weather_icon='30';  
$weather_icon="<img src='img/weather/".$weather_icon.".png' width='60'>";
$final_datetime=$weather_icon." ".$phpObj['current_observation']['condition']['temperature']."&#8457;";
return $final_datetime;
}


?>
  