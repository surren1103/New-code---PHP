<?PHP  
function inner_widget($widget_case,$course_name_list,$academic_year_ref,$bg_image,$other_input)
{
$output='';
$cdate=date('Y-m-d'); 
switch($widget_case)
{

////////////////////////////////////////Activty Report//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "13":

			$total_user=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM student_profile_tb WHERE del=1 ORDER BY id ASC'));
    
$today_logged_in=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(log_username) FROM student_log_tb WHERE del=1 AND log_page='index' AND log_operation='login'  AND log_username!='igrapix' AND DATE(log_timestamp)='$cdate' "));

$past_five_min=date('Y-m-d H:i:s',strtotime("-5 minutes"));
    
$today_active=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(log_username) FROM student_log_tb WHERE del=1 AND log_username!=''  AND log_username!='igrapix' AND log_timestamp>='$past_five_min' "));


$output.='
                            <li  data-index="gslider-'.$widget_case.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >   <div class="widget_container tv_con_'.$widget_case.'">  
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  
<iframe width="853" height="480" src="https://www.youtube.com/embed/kEW8YR1XLY0" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>      -->

<div style="width:90%;height:200px;margin:1%;padding: 10px;float:left;">
  <div style="float:right;width:100%;height:100;line-height;100%" class="tv_title1">Live Users </div>
<!--  <div style="float:left;width:20%;height:150px;border:thin solid #B6B3B7;padding:20px;margin:1%; background-color:#777;   ">
    <div style="width:10%;font-family:Georgia; " class="tv_text2">User Access in database</div>   -->
    
  </div>
  <div style="float:left;width:20%;height:150px;border:thin solid #B6B3B7;padding:20px;margin:1%; background-color:#777;  ">
    <div class="tv_text2">Total Users </div>
    <div class="tv_text1"> '. $total_user.'</div>
  </div>
  <div style="float:left;width:20%;height:150px;border:thin solid #B6B3B7;padding:20px;margin:1%; background-color:#777; ">
    <div class="tv_text2">Today Login </div>
    <div class="tv_text1"> '. ($today_logged_in+0).'</div>
  </div>
	<div style="float:left;width:20%;height:150px;border:thin solid #B6B3B7;padding:20px;margin:1%; background-color:#FF0000; ">
    <div class="tv_text2">Current Login</div>
    <div class="tv_text1"> '. ($today_active+0).'</div>
  </div>
</div>

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text End \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
</div>
</div>
</li>'; 
 

			break;



////////////////////////////////////////Announcements//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "11":

			$sql_chapter='SELECT title, description, from_date,id FROM  staff_announcement WHERE del=1 AND from_date<="'.$cdate.'" AND to_date>="'.$cdate.'" AND tv_widget=1  ORDER BY from_date DESC';
                        $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_chapter); 
                        if(mysqli_num_rows($result_chapter)>0)
                        { 
                        $ann_counter=0;
                        while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
                        {
                        $event_title=$row_chapter['title'];
                        $event_description=$row_chapter['description'];
                        $event_date=$row_chapter['from_date'];
                        $g_id=$row_chapter['id'];
                             $output.='
                            <li data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >  <div class="widget_container tv_con_'.$widget_case.'">  
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->



 

 
                            <div class="tv_title1"> '.stripslashes($event_title).' </div>
                            <div class="tv_text2">'.date('d-m-Y',strtotime($event_date)).'</div>
                            <div class="tv_text1">'.stripslashes($event_description).'</div>


<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text End \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->                

</div> 
                            </div> </li>


'; 
}

$output='<li>
  






 
</li>';
                        } 
 

			break;



////////////////////////////////////////API Gallery//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "33":

			$academic_date_time=date("Y-m-d H:i:s");
$about_query="SELECT A.title, B.attachment, B.g_type, B.id  FROM  web_api_gallery AS A INNER JOIN web_photo AS B ON A.id=B.ref_id  where A.del = 1 AND B.del=1 AND A.from_date<='$academic_date_time' AND A.to_date>='$academic_date_time' AND B.g_type='api' ORDER BY A.from_date ASC, A.id ASC, B.photo_order ASC";

                        $about_result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$about_query);
                        while(($rows= mysqli_fetch_array($about_result))!=false)
                        {
                            $p_title= $rows[0];
                            $p_image= $rows[1];
                            $g_type= $rows[2];
                            $g_id= $rows[3];
                            $p_title=addslashes($p_title); 
                            if($p_image)
                            {

 $output.='
                            <li  data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                   

<img src="'.$p_image.'" class="rev-slidebg"  data-bgposition="center center"  data-bgfit="cover"  data-bgrepeat="no-repeat"> 

                              </li>'; 


                            
                            }   
                        }

			break;



////////////////////////////////////////Circulars//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "15":

			$a_username=$_SESSION['tvusername_login'];
$sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT A.dept_id FROM dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
$u_dept=$sql_desig[0];
$final_dept_string='';
if($u_dept) $final_dept_string=' AND (to_dept="'.$u_dept.'" OR to_dept LIKE "'.$u_dept.',%" OR to_dept LIKE "%,'.$u_dept.'" OR to_dept LIKE "%,'.$u_dept.',%" )';


$sql_chapter='SELECT * FROM  circular_tb WHERE del=1 AND c_date<="'.$cdate.'" AND to_date>="'.$cdate.'"  AND a_for!="student" '.$final_dept_string.' ORDER BY c_date DESC';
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
                        $g_id=$row_chapter['id']; 
                        $c_signature= $row_chapter['c_signature'];
	                    $f_circular_dear_include= $row_chapter['dear_include'];

                        $f_c_from= $row_chapter['c_from'];
                        $f_c_venue= $row_chapter['c_venue'];
                        $f_to_dept= explode(',',$rows['to_dept']);
                        $f_to_board= explode(',',$rows['to_board']);

                        $c_signature_list=explode(',',$c_signature);
                        
                        $f_replace=array( 
                		"_insert_student_staff_name_" => "Student", 
                		"_insert_parent_name_" => "", 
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
                            
                        $scount=sizeof($c_signature_list);
                        $talign='center';
                        $row_width=100;
                        $signature_row='';
                        if($scount>0){ 
                        $row_width=floor(100/$scount);
                        if($scount==1)$talign='right';
                        foreach($c_signature_list as $sign_id){
                            $sql_sign=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id, name, attach FROM  circular_setup WHERE del=1 AND id="'.$sign_id.'"')); 
                            if($sql_sign['id']){
                            $copyto=$sql_sign['name']; 
                            $attach=$sql_sign['attach']; 
                            $signature_row.='<td align="'.$talign.'" width="'.$row_width.'"   class="asignimg">
                            '.($attach?'<img src="../files/certificate/sign/'.$attach.'"   />':'').'
                           <p> '.$copyto.'</p>
                            </td>';
                            }
                        }
                        }
                        if($signature_row){
                            $signature_row='<table cellpadding="0" cellspacing="0" border="0"  ><tr>'.$signature_row.'</tr></table>';
                        }
                            
                        $department_array=array();
                        $designation_array=array();
                        $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
                        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
                        while(($row_section=mysqli_fetch_array($result_section))!=false)
                        {
                        $c_id=$row_section['id'];
                        $category_name=$row_section['name'];
                        $category_name=stripslashes($category_name);
                        $department_array[$c_id]=$category_name;
                        }  
                        $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="copyto" ORDER BY c_order ASC';
                        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
                        while(($row_section=mysqli_fetch_array($result_section))!=false)
                        {
                        $c_id=$row_section['id'];
                        $category_name=$row_section['name'];
                        $category_name=stripslashes($category_name); 
                        $noticeboard_array[$c_id]=$category_name;

                        } 
                            
                        $dear_str='';
                        if($f_circular_dear_include=='student_name')
                        $dear_str='<p><strong> Dear,</strong></p>';
                        else if($f_circular_dear_include=='father_name')
                        $dear_str='<p><strong> Dear ,</strong></p>';

                        $csfrom=substr(0,5,$department_array[$f_c_from]);   

                        $copy_to_str='';
                        $cpcount=0;
                        if($f_circular_a_for=='staff')
                        $copy_to_str=(++$cpcount).'.Staff, ';
                        if($f_circular_a_for=='student')
                        $copy_to_str.=(++$cpcount).'.Student, ';
                        foreach($f_to_board as $bid){
                        if($noticeboard_array[$bid])
                        $copy_to_str.=(++$cpcount).'.'.$noticeboard_array[$bid].', '; 
                        }
                        foreach($f_to_dept as $bid){
                        if($department_array[$bid])
                        $copy_to_str.=(++$cpcount).'.'.$department_array[$bid].', '; 
                        }
                        if($copy_to_str=='')
                        $copy_to_str=(++$cpcount).'.Staff, '.(++$cpcount).'.Student, ';
                            
		
                           $output.='
                            <li  data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" viewBox="0 0 960 550" xml:space="preserve">
<defs>
</defs>
<g transform="matrix(1.11 0 0 1.19 64.38 295.26)" id="square__11932711498470065"  >
<linearGradient id="SVGID_linear__11932711501534613" gradientUnits="userSpaceOnUse" gradientTransform="matrix(1 0 0 1 0 0)"  x1="62.5" y1="508" x2="62.5" y2="0">
<stop offset="0%" style="stop-color:rgb(99,217,78);stop-opacity: 0.53"/>
<stop offset="100%" style="stop-color:rgb(15,155,15);stop-opacity: 1"/>
</linearGradient>
<path style="stroke: rgb(0,0,0); stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_linear__11932711501534613); fill-rule: nonzero; opacity: 1;"  transform=" translate(-62.5, -254)" d="M 0 0 L 125 0 L 125 508 L 0 508 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -4.35 4.35 0 82.34 240.84)" style="" id="boxtext__119327115238885469"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-39.1" y="-9.04" width="78.21" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-39.1" y="5.03" lheight="18.08" style="fill: rgb(255,255,255); ">CIRCULAR</tspan></text>
</g>
<g transform="matrix(1 0 0 1 268.57 59.25)" style="" id="boxtext__11932711504366134"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-95.57" y="-28.25" width="191.15" height="56.5"></rect>
		<text xml:space="preserve" font-family="fonts_68" font-size="50" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-95.57" y="15.71" lheight="56.5" style="font-family: "fonts_68"; font-size: 50px; fill: rgb(92,92,92); ">'.stripslashes($event_title).'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 273.5 112.13)" style="" id="boxtext__119327115045346254"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-100.5" y="-14.12" width="201" height="28.25"></rect>
		<text xml:space="preserve" font-family="fonts_68" font-size="25" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-100.5" y="7.85" lheight="28.25" style="font-size: 25px; ">'.stripslashes($event_s_title).' </tspan></text>
</g>
<g transform="matrix(1 0 0 1 173.5 152.13)" id="image__11912919222574480"  >
<text xml:space="preserve" font-family="fonts_68" font-size="20" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;">
<tspan x="0" dy="22px" >'.splitword( $event_description,'</tspan><tspan x="0" dy="22px" >',90).'</tspan>
</text>
<!--  <foreignObject x="-226" y="-389" width="252" height="778">   '.stripslashes( $event_description).'</foreignObject >   -->
 
</g>

<g transform="matrix(0.37 0 0 0.37 893.96 393.92)" id="image__1191291938547701145"  >
<foreignObject  x="-438" y="-35" width="876" height="318" >   '.$signature_row.'</foreignObject > 
	 
</g>

 


</svg>

   <!--                       <div class="widget_container tv_con_'.$widget_case.'"> 






                          <div class="tv_text1"  style="text-align:center;">CIRCULAR</div>
                          <div class="tv_text1"  style="text-align:center;"> </div>


                            <div class="tv_title1" style="text-align:center;"> '.stripslashes($event_title).' - '.stripslashes($event_s_title).' </div>
                          
                            <div class="tv_text1">'.($csfrom?'<p>From: '.$department_array[$f_c_from].'</p><br>':'').'
 '.$dear_str.'
 '.$event_description.'
  
'.($f_c_venue?'<p>Venue: '.$f_c_venue.'</p><br>':'').$signature_row.'</div>

<div class="tv_text2">Copy To:<br>
 '.substr($copy_to_str,0,-2).'.</div>

 \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text End \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\   
                             </div> -->      
                            </div> </li>'; 

   
                             
                        }
                        } 

			break;



////////////////////////////////////////Fee Collection//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "12":

			$today=$cdate;
$yesterday=date('Y-m-d',strtotime($today.' -1 day'));
$this_week=date('Y-m-d',strtotime($today.' -6 day'));
$this_month=date('Y-m').'-01';
$last_month=date('Y-m',strtotime($today.' -1 month')).'-01';

$sql_today=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date='$today' GROUP BY receipt_no) AS feecollection"));
$sql_yday=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date='$yesterday' GROUP BY receipt_no) AS feecollection"));
$sql_tweek=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date>='$this_week'  AND  paid_date<='$today' GROUP BY receipt_no) AS feecollection"));
$sql_tmonth=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date>='$this_month'  AND  paid_date<='$today' GROUP BY receipt_no) AS feecollection"));
$sql_pmonth=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date>='$last_month'  AND  paid_date<'$this_month' GROUP BY receipt_no) AS feecollection"));

    
    
$output.='
                            <li data-index="gslider-'.$widget_case.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
                          <div class="widget_container tv_con_'.$widget_case.'">  
                            <div class="tv_title1"> Student Fees Report</div>
                             <div class="tv_title2">'.date('d-m-Y',strtotime($cdate)).'</div> 
    <div >
      <table > 
    <tr>
        <td class="tv_text1" width="200">Today</td> 
        <td class="tv_text2 text-right" width="300"> <i class="icon-inr"></i> '.(IND_money_format($sql_today[0]+0)).'</td>
    </tr>
    <tr>
        <td class="tv_text1">Yesterday</td> 
        <td class="tv_text2 text-right"> <i class="icon-inr"></i> '.(IND_money_format($sql_yday[0]+0)).'</td>
    </tr>
    <tr>
        <td class="tv_text1">Last 7 days</td> 
        <td class="tv_text2 text-right"> <i class="icon-inr"></i> '.(IND_money_format($sql_tweek[0]+0)).'</td>
    </tr>
    <tr>
        <td class="tv_text1">'.date('F Y',strtotime($this_month)).'</td> 
        <td class="tv_text2 text-right"> <i class="icon-inr"></i> '.(IND_money_format($sql_tmonth[0]+0)).'</td>
    </tr>
    <tr>
        <td class="tv_text1">'.date('F Y',strtotime($last_month)).'</td> 
        <td class="tv_text2 text-right"> <i class="icon-inr"></i> '.(IND_money_format($sql_pmonth[0]+0)).'</td>
    </tr> 
</table>
     </div> 

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text End \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->      
                    
                             </div> 
                            </div> </li>'; 
 

			break;



////////////////////////////////////////Fee Pending//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "32":

			$academic_year_array=$academic_year_ref;

$sql_t="SELECT DISTINCT(A.fee_type), B.fee_id, B.fee_type from fee_name_master AS A INNER JOIN fee_type_master AS B ON A.fee_type=B.id WHERE A.del=1  ORDER BY  B.fee_order ASC,  A.fee_order ASC";
$result_t=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_t);
$fee_category_array=array();
$fee_h_category_array=array();
$final_fee_paid_upaid=array(); 
$hostel_header=$hostel_header1=$hostel_body_merge='';
while(($rows_t=mysqli_fetch_array($result_t))!=alse)
{
$ref_fee_type=$rows_t[0];
$rfee_id=$rows_t[1];
$rfee_type=$rows_t[2];
$fee_category_array[$ref_fee_type]=$rfee_type;
if(strstr(strtolower($rfee_type),'hostel')==true)
{   
$fee_h_category_array[$ref_fee_type]=$rfee_type;
} 
} 
 
$sql="SELECT id FROM  fee_label_master WHERE  del=1 AND fee_name LIKE 'hostel%' ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql);
$hostel_fee_name_except='';
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id']; 
$hostel_fee_name_except.=" AND fee_name!='$id' ";
}

$fee_scholar_array=array();  
$sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql);
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id']; 
$is_scholar=$rows['is_scholar']; 
if($is_scholar==1){  $fee_scholar_array[]=$id; } 
}
          

$course_array=array("U.G___regular", "U.G___additional","P.G___regular"); 
foreach($course_array as $crs_abatch)
{
    $crs_abatch_list=explode('___',$crs_abatch); 
    $crs_name = $crs_abatch_list[0];
    $crs_type = $crs_abatch_list[1]; 
     
	$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$crs_name.'" ORDER BY c_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section); 
	$final_course_wise_fee=array();
	$ac_year=$academic_year_array[$crs_name][$crs_type]; 
    
    $sql_adt=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT from_date FROM  basic_setup_academic WHERE course_name='$crs_name' AND academic_year='$ac_year' AND academic_batch='$crs_type' AND del=1"));
    $hf_date=$sql_adt[0];
    
    if($hf_date && $hf_date!='0000-00-00')
        $hf_date=date('Y-m-d',strtotime($hf_date));
    else
        $hf_date=substr($ac_year,0,4).'-06-01';
    
    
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
		  
		for($i=1;$i<=$course_duration;$i++)
		{
			$cyear=$i;
			$cyear_label=convertNYear($cyear, $course_name); 
			$final_course_wise_fee[$cyear]['name']=$cyear_label.' Year '; 
			$f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id, A.register_no, A.academic_year, A.admission_source, A.scholar_ship, A.caste_scholar_ship, A.first_graduate, A.tf_amount  FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$c_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate')   AND B.del=1  AND B.course_id='$c_id' AND B.academic_year='$ac_year' AND B.current_year='$cyear' AND B.academic_batch='$crs_type'");
			while(($f_row_stu=mysqli_fetch_array($f_result_stu))!=false)
			{
				$stu_id=$f_row_stu[0];
				$stu_rno=$f_row_stu[1];
				$stu_adm_year=$f_row_stu[2];
				$stu_adm_src=$f_row_stu[3];
				$stu_scholar=$f_row_stu[4];
				$stu_scholar_com=($f_row_stu[6]==1?'firstgraduate':$f_row_stu[5]);
                $stu_tf_amount=$f_row_stu[7]; 
				$sql_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT academic_year, academic_type FROM student_academic_tb WHERE  del=1 AND s_id="'.$stu_id.'" AND course_id="'.$c_id.'" AND current_year="'.$cyear.'" AND academic_batch="'.$crs_type.'" ORDER BY academic_year DESC');
				$class_array_string=array();
				while(($row_academic=mysqli_fetch_array($sql_academic))!=false)
				{
					$stu_academic_year=$row_academic['academic_year']; 
					$stu_ac_type=$row_academic['academic_type'];
					 
					/*if(sizeof($class_array_string)==0){
					$class_array_string[$stu_academic_year]='regular';  
					}
					else
					{*/
					$class_array_string[$stu_academic_year]=$stu_ac_type; 
					//}  
				}
				$stu_final_actype=$class_array_string[$ac_year];
                
                $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT s_amount FROM student_fee_scholarship WHERE del=1 AND course_id='$c_id' AND academic_year='$ac_year' AND academic_batch='$crs_type' AND current_year='$cyear' AND s_id='$stu_id' ")); 
                $sc_fee_amount=$sql_tsub[0]+0;
                
                $sql_tsub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT s_amount FROM student_fee_dme WHERE del=1 AND course_id='$c_id' AND academic_year='$ac_year' AND academic_batch='$crs_type' AND current_year='$cyear' AND s_id='$stu_id' ")); 
                $tf_fee_amount=($sql_tsub[0]>0?$sql_tsub[0]:$stu_tf_amount+0);
                $tf_fee_amount1= $sql_tsub[0]+0;
                
                $scholarship_amt=$sc_fee_amount+$tf_fee_amount;
                $sc_fee_amount1=0;
                  
				if($stu_final_actype)
				{
					
					$room_query="SELECT A.room_id, C.block_id FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$stu_id' AND (B.to_month>='$hf_date' OR B.to_month='0000-00-00')  " ;
					$room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$room_query);
					$room_rows = mysqli_fetch_array($room_result);
					$room_id = $room_rows[0]; 

					
					$academic_search_string=" AND (admission_year='$stu_adm_year' AND class_year='$cyear'  AND (academic_type='".$stu_final_actype."' OR  academic_type LIKE '".$stu_final_actype.",%' OR  academic_type LIKE '%,".$stu_final_actype."' OR academic_type LIKE '%,".$stu_final_actype.",%' )) AND (fee_for='$stu_adm_src' OR fee_for='') ";
					if($room_id=='') 
						$academic_search_string.=$hostel_fee_name_except; 
					
					if($stu_scholar==1 && $stu_scholar_com)
					{
						$academic_search_string.=" AND (fee_caste='' OR 
						(fee_include!='except' AND ( fee_caste='".$stu_scholar_com."' OR  fee_caste LIKE '".$stu_scholar_com.",%' OR  fee_caste LIKE '%,".$stu_scholar_com."' OR fee_caste LIKE '%,".$stu_scholar_com.",%' ) )  OR 
						(fee_include='except' AND  fee_caste!='".$stu_scholar_com."' AND  fee_caste NOT LIKE '".$stu_scholar_com.",%' AND  fee_caste NOT LIKE '%,".$stu_scholar_com."' AND fee_caste NOT LIKE '%,".$stu_scholar_com.",%'   ) 
						)"; 
					}
					else
					{
						$academic_search_string.=" AND (fee_caste='' OR (fee_include='except' AND fee_caste!='' ) )"; 
					} 
					 
					foreach($fee_category_array as $ftype => $ftype_str)
					{  
					
						$sql_fee=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT sum(fee_amount), GROUP_CONCAT( id SEPARATOR ','), GROUP_CONCAT( fee_name SEPARATOR ','), GROUP_CONCAT( fee_amount SEPARATOR ','), GROUP_CONCAT( fee_scholarship SEPARATOR ',') from fee_name_master WHERE del=1  AND course_id='$c_id' AND fee_type='$ftype' $academic_search_string "));
						$stu_total_fee_amount=$sql_fee[0];
                         
                            $sc_list=explode(',',$sql_fee[2]);
                            $sc_amt=explode(',',$sql_fee[3]);
                            $sc_tmpamt=explode(',',$sql_fee[4]);
                            $sc_count=0; 
                            
                            foreach($sc_list as $scid){  
                               if(in_array($scid,$fee_scholar_array)==true){ 
                                   if($sc_fee_amount==0 && $sc_tmpamt[$sc_count]>0){
                                    $scholarship_amt+=$sc_tmpamt[$sc_count];
                                    $sc_fee_amount1+=$sc_tmpamt[$sc_count]; 
                                   } 
                                   if($scholarship_amt>0){ 
                                       $sc_famt=$sc_amt[$sc_count];
                                       $fsc_amt=0;
                                       if($sc_famt>=$scholarship_amt){
                                        $fsc_amt=$scholarship_amt;
                                        $scholarship_amt=0; 
                                       }
                                       else if($sc_famt<$scholarship_amt){
                                        $fsc_amt=$sc_famt;
                                        $scholarship_amt=$scholarship_amt-$sc_famt;
                                       }   
                                       $final_course_wise_fee[$cyear]['aspaid'][$ftype]+=$fsc_amt;
                                       $final_course_wise_fee[$cyear]['aspaid_total']+=$fsc_amt;
                                   } 
                               } 
                               $sc_count++;
                            }
                         
                        
						if(in_array($ftype_str,$fee_h_category_array)==true)
						{
						$final_course_wise_fee[$cyear]['hfee'][$ftype]+=$stu_total_fee_amount;
						$final_course_wise_fee[$cyear]['htotal']+=$stu_total_fee_amount;
						}
						else
						{
						$final_course_wise_fee[$cyear]['fee'][$ftype]+=$stu_total_fee_amount;
						$final_course_wise_fee[$cyear]['total']+=$stu_total_fee_amount;
						}
						
						$fee_regno_list=explode(',',$sql_fee[1]);
						$fee_id_tmp=implode("' OR fee_id='",$fee_regno_list);
						if(trim(str_replace("' OR fee_id='",'',$fee_id_tmp)))
						{
						 $fee_id_list=" AND (fee_id='$fee_id_tmp') "; 
						 $sql_paid_fee=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT sum(fee_amount) FROM student_fee  where  del =1 AND register_no='$stu_rno' $fee_id_list AND academic_year='$ac_year' AND academic_batch='$crs_type' "));
						if(in_array($ftype_str,$fee_h_category_array)==true)
						{
						 $final_course_wise_fee[$cyear]['hpaid'][$ftype]+=$sql_paid_fee[0]; 
						 $final_course_wise_fee[$cyear]['hpaid_total']+=$sql_paid_fee[0];
						}
						else
						{
						 $final_course_wise_fee[$cyear]['paid'][$ftype]+=$sql_paid_fee[0]; 
						 $final_course_wise_fee[$cyear]['paid_total']+=$sql_paid_fee[0];
						}
						} 
					} 
                    
                    $sql_paid_fee=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT sum(fine_amount), sum(discount_amount) FROM student_fee  where  del =1 AND register_no='$stu_rno'   AND academic_year='$ac_year' AND academic_batch='$crs_type' ")); 
                     $final_course_wise_fee[$cyear]['fpaid']+=$sql_paid_fee[0]; 
                     $final_course_wise_fee[$cyear]['fpaid_total']+=$sql_paid_fee[0];
                        
                     $final_course_wise_fee[$cyear]['dpaid']+=$sql_paid_fee[1]; 
                     $final_course_wise_fee[$cyear]['dpaid_total']+=$sql_paid_fee[1];
                    
                     $final_course_wise_fee[$cyear]['spaid']+=$sc_fee_amount1; 
                     $final_course_wise_fee[$cyear]['spaid_total']+=$sc_fee_amount1; 
                    
                     $final_course_wise_fee[$cyear]['srpaid']+=$sc_fee_amount; 
                     $final_course_wise_fee[$cyear]['srpaid_total']+=$sc_fee_amount; 
                    
                     $final_course_wise_fee[$cyear]['tpaid']+=$tf_fee_amount; 
                     $final_course_wise_fee[$cyear]['tpaid_total']+=$tf_fee_amount;
                    
                     $final_course_wise_fee[$cyear]['trpaid']+=$tf_fee_amount1; 
                     $final_course_wise_fee[$cyear]['trpaid_total']+=$tf_fee_amount1; 
				} 
			}  
		} 
	}
	
  
	foreach($final_course_wise_fee as $cyear => $clabel)
	{ 
		$fee_pending=$clabel['total']-($clabel['paid_total']+$clabel['aspaid_total']);
		if($fee_pending<0)$fee_pending=0; 
		foreach($fee_category_array as $ftype => $ftype_str)
		{
		if(in_array($ftype_str,$fee_h_category_array)==true)
		{ 
		$fee_pending=$clabel['hfee'][$ftype]-$clabel['hpaid'][$ftype];
		if($fee_pending<0)$fee_pending=0;
		  
		$final_fee_paid_upaid['total']+=$clabel['hfee'][$ftype];
		$final_fee_paid_upaid['paid']+=$clabel['hpaid'][$ftype];
		$final_fee_paid_upaid['unpaid']+=$fee_pending;
            
        $final_fee_paid_upaid['h_total']+=$clabel['hfee'][$ftype];
		$final_fee_paid_upaid['h_paid']+=$clabel['hpaid'][$ftype];
		$final_fee_paid_upaid['h_unpaid']+=$fee_pending;   
		}
		else
		{ 
        $fee_pending=$clabel['fee'][$ftype]-($clabel['paid'][$ftype]+$clabel['aspaid'][$ftype]);
		if($fee_pending<0)$fee_pending=0;
            
		$final_fee_paid_upaid['total']+=$clabel['fee'][$ftype];
		$final_fee_paid_upaid['paid']+=$clabel['paid'][$ftype];
		$final_fee_paid_upaid['unpaid']+=$fee_pending;
		 
		$final_fee_paid_upaid['c_total']+=$clabel['fee'][$ftype];
		$final_fee_paid_upaid['c_paid']+=$clabel['paid'][$ftype];
		$final_fee_paid_upaid['c_unpaid']+=$fee_pending;
		
		}
		}
		 
        $trpaid=($clabel['tpaid']-$clabel['trpaid'])+0; 
        $final_fee_paid_upaid['scholarship']+=$clabel['spaid'];
        $final_fee_paid_upaid['scholarshipreceived']+=$clabel['srpaid'];
         
        $trReceive=($clabel['tpaid_total']-$clabel['trpaid_total']); 
        $final_fee_paid_upaid['dmefee']+=($trReceive>0?$trReceive:0);
        $final_fee_paid_upaid['dmefeereceived']+=$clabel['trpaid_total'];
         
        $final_fee_paid_upaid['finereceived']+=$clabel['fpaid_total']; 
        $final_fee_paid_upaid['discountamt']+=$clabel['dpaid_total'];
          
	}
	
}  

$output.='
    <li data-index="gslider-'.$widget_case.'" '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'
    <div  class="tp-caption fullwidth"  data-x="0" 
    data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->

    <div class="widget_container tv_con_'.$widget_case.'">  
    <div class="tv_title1"> Student Fees Pending</div>
    <div class="tv_title2">'.date('d-m-Y',strtotime($cdate)).'</div> 
    <div >
    <table > 
    <tr>
    <td class="tv_text1" width="300">Fee</td> 
    <td class="tv_text2 text-right" width="300"> <i class="icon-inr"></i> '.IND_money_format($final_fee_paid_upaid['unpaid']+0).'</td>
    </tr>
    <tr>
    <td class="tv_text1">Scholarship</td> 
    <td class="tv_text2 text-right"> <i class="icon-inr"></i> '.IND_money_format($final_fee_paid_upaid['scholarship']+0).'</td>
    </tr>
    <tr>
    <td class="tv_text1">DME Tuition Fee </td> 
    <td class="tv_text2 text-right"> <i class="icon-inr"></i> '.IND_money_format($final_fee_paid_upaid['dmefee']+0).'</td>
    </tr> 
    </table>
    </div>  

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text End \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->      
    </div> 
    </div> </li>';

			break;



////////////////////////////////////////Hostel Attendance//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "7":

			$total_student_year=array();
$academic_year_array=$academic_year_ref;
$sql_course=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1 ORDER BY c_order ASC");
while(($row_course=mysqli_fetch_array($sql_course))!=false)
{
$ref_course_name=$row_course[0];
$acyear_search=array();
if($ref_course_name=='U.G'){
    $academic_year_ref=$academic_year_array[$ref_course_name]['regular']; 
    $academic_year_ref1=$academic_year_array[$ref_course_name]['additional'];  ; 
    
    $acyear_search=array('regular' => $academic_year_ref, 'additional' => $academic_year_ref1);
}
else{
    $academic_year_ref=$academic_year_array[$ref_course_name]['regular'];   
    $acyear_search=array('regular' => $academic_year_ref);
} 
$sql_degree=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"   AND del=1 ORDER BY course_name ASC');
if(mysqli_num_rows($sql_degree)>0)
{
while(($row_degree=mysqli_fetch_array($sql_degree))!=false)
{
$course_id=$row_degree['id']; 
$course_duration=$row_degree['course_duration'];
   
foreach($acyear_search as $abatch => $ayear){
for($cx=1;$cx<=$course_duration;$cx++)
{

$m_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT count(DISTINCT(A.id)) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN student_hostel_tb AS C ON A.id=C.s_id WHERE A.del=1 AND A.course_id='$course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate') AND A.student_gender='Male' AND B.del=1  AND B.academic_year='$ayear'AND B.academic_batch='$abatch' AND B.current_year='$cx' AND C.del=1 AND (C.to_month='0000-00-00' OR C.to_month>'$cdate') $ft_str"));
$f_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT count(DISTINCT(A.id)) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN student_hostel_tb AS C ON A.id=C.s_id WHERE A.del=1 AND A.course_id='$course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate') AND A.student_gender='Female' AND B.del=1  AND B.academic_year='$ayear'AND B.academic_batch='$abatch' AND B.current_year='$cx' AND C.del=1 AND (C.to_month='0000-00-00' OR C.to_month>'$cdate') $ft_str"));
$f_count=$f_result_stu[0];
$m_count=$m_result_stu[0];
    
$total_student_year['male']+=$m_count;
$total_student_year['female']+=$f_count;
$total_student_year['t']+=$m_count+$f_count;
}   
}
}
}
}

$sql_cat='SELECT * FROM basic_setup_hostelatt WHERE del=1 AND  id="1" ';
$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_cat);
$rows_cat = mysqli_fetch_array($result_cat);
$p_out_from=$rows_cat['out_from'];
$p_out_to=$rows_cat['out_to'];
$p_in_from=$rows_cat['in_from'];
$p_in_to=$rows_cat['in_to'];
$hostel_attendance_total=array('male'=> "Gents Hostel Attendance",
                               'female'=> "Ladies Hostel Attendance");
foreach($hostel_attendance_total as $gender => $gender_label){
$mout_count=0;
$ein_count=0;
if($p_out_from && $p_out_to && $p_out_from!='00:00:00' && $p_out_to!='00:00:00')
{
  $i_ftime=$cdate.' '.$p_out_from;
  $i_ttime=$cdate.' '.$p_out_to;
  $f_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT count(DISTINCT(A.id)) FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id INNER JOIN hostel_att AS C ON TRIM(LEADING '0' FROM A.register_no)=TRIM(LEADING '0' FROM C.tktno) WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate') AND A.student_gender='$gender'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$cdate') AND C.p_date>='$i_ftime' AND C.p_date<='$i_ttime' "));
  $mout_count=$f_result_stu[0];
}
if($p_in_from && $p_in_to && $p_in_from!='00:00:00' && $p_in_to!='00:00:00')
{
  $i_ftime=$cdate.' '.$p_in_from;
  $i_ttime=$cdate.' '.$p_in_to;
  $f_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT count(DISTINCT(A.id)) FROM student_profile_tb AS A  INNER JOIN student_hostel_tb AS B ON A.id=B.s_id INNER JOIN hostel_att AS C ON TRIM(LEADING '0' FROM A.register_no)=TRIM(LEADING '0' FROM C.tktno) WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate') AND A.student_gender='$gender'  AND B.del=1 AND (B.to_month='0000-00-00' OR B.to_month>'$cdate') AND C.p_date>='$i_ftime' AND C.p_date<='$i_ttime' "));
  $ein_count=$f_result_stu[0];
}
    
$output.='
    <li data-index="gslider-'.$widget_case.'-'.$gender.'"  '.$other_input['effect'].$other_input['delay'].' >
  '.$bg_image.'


<div  class="tp-caption fullwidth"  data-x="0"  data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' > <div class="widget_container tv_con_'.$widget_case.'"> 
 
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
  
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" xml:space="preserve" viewBox="0 0 960 550"  >
<path id="square__20188231918575749265761" d="M 0 0 L 1014 0 L 1014 616 L 0 616 L 0 0 Z" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: url(#SVGID_10); fill-rule: nonzero; opacity: 1;" transform="translate(499.53 296.5) translate(-507, -308) " stroke-linecap="round" />
	<g id="itext__2018820105843651426823" transform="translate(74.36 137.9) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-23.01" y="-9.04" width="46.02" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-23.01" y="5.03" style="white-space: pre; ">Date : '.date('d-m-Y',strtotime($cdate)).'</tspan></text>
	</g>
	<g id="Copy__20188201058341352722662" transform="translate(383.21 137.93) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-49.24" y="-9.04" width="98.48" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-49.24" y="5.03" style="white-space: pre; ">Last Update : '.$last_atime.'</tspan></text>
	</g>
	<g id="itext__2018820105925633325595" transform="translate(68 282)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-9.25" y="-9.04" width="18.51" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-9.25" y="5.03" >OUT</tspan></text>
	</g>
	<g id="Copy__20188201059143774365082" transform="translate(145 254) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.$mout_count.'</tspan></text>
	</g>
	<g id="Copy__2018820110149776490243" transform="translate(350 282)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-16.95" y="-9.04" width="33.91" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-16.95" y="5.03" >IN</tspan></text>
	</g>
	<g id="Copy__2018820110149807728948" transform="translate(400 254) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.$ein_count.'</tspan></text>
	</g>
	<g id="itext__2018820110482067547708" transform="translate(200 353.87) scale(2.5 2.5)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.66" y="-9.04" width="45.33" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.66" y="5.03" style="white-space: pre; ">Out of '.$total_student_year[$gender].'</tspan></text>
	</g>


    <g id="itext__201882011247868706369" transform="translate(630.14 150.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="14" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" >
'.(sizeof($i_total_mpunch['m'])>0?'<tspan x="-109.61" dy="22px" >Forenoon Absent:</tspan><tspan x="-109.61" dy="16px" >'.implode('</tspan><tspan x="-109.61" dy="20px" >',$i_total_mpunch['m']).'</tspan>':'').'</text>
	</g>
    
	<g id="itext__2018820112478687063691" transform="translate(858.14 150.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="14" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" >
'.(sizeof($i_total_mpunch['e'])>0?'<tspan x="-109.61" dy="22px" >Afternoon Absent:</tspan><tspan x="-109.61" dy="16px" >'.implode('</tspan><tspan x="-109.61" dy="20px" >',$i_total_mpunch['e']).'</tspan>':'').'</text>
	</g>
   
    
	<g id="itext__20188201759325399863244" transform="translate(236 62.57)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-197.82" y="-31.07" width="395.63" height="62.15"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="55" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-197.82" y="17.28" >'.$gender_label.'</tspan></text>
	</g>
</svg>

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Close \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
</div></div>
</li>'; 
    
}

			break;



////////////////////////////////////////Image Gallery//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "26":

			$about_query="SELECT A.title, B.attachment, B.g_type, B.id  FROM  web_photo_gallery AS A INNER JOIN web_photo AS B ON A.id=B.ref_id  where A.del = 1 AND B.del=1 AND A.from_date<='$cdate' AND A.to_date>='$cdate' AND B.g_type='photo' ORDER BY A.from_date ASC, A.id ASC, B.photo_order ASC";
                        $about_result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$about_query);
                        while(($rows= mysqli_fetch_array($about_result))!=false)
                        {
                            $p_title= $rows[0];
                            $p_image= $rows[1];
                            $g_type= $rows[2];
                            $g_id= $rows[3];
                            $p_title=addslashes($p_title); 
                            if($p_image && file_exists('../img/gallery/'.$p_image))
                            {

 $output.='
                            <li  data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                   

<img src="../img/gallery/'.$p_image.'" class="rev-slidebg"  data-bgposition="center center"  data-bgfit="cover"  data-bgrepeat="no-repeat"> 

                              </li>'; 


                            
                            }   
                        }

			break;



////////////////////////////////////////KIOSK Activity//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "16":

			$total_staff_user=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM att_access_tb WHERE del=1 AND s_type="staff" AND DATE(created_dt)="'.$cdate.'" '));
$total_student_user=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM att_access_tb WHERE del=1 AND s_type="student" AND DATE(created_dt)="'.$cdate.'" '));
   
   

$output.='
                            <li data-index="gslider-'.$widget_case.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' > <div class="widget_container tv_con_'.$widget_case.'">  
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
                         
<div class="tv_title2">'.date('d F Y',strtotime($cdate)).'</div>                             
 <div class="tv_title1">KIOSK Activity</div>  
<div>
                            
                            <div class="tv_text1">Staff: '. ($total_staff_user+0).'</div>
                            <div class="tv_text1">Student: '. ($total_student_user+0).'</div>
</div>

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text End \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->      
                             </div> 
                            </div> </li>'; 
 

			break;



////////////////////////////////////////Library//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "35":

			$cdate=date('Y-m-d'); 
$output='
    <li data-index="gslider-'.$widget_case.'-cat'.$cid.'"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'  

    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >

        
            <h3 align="center"> Library Summary </h3>
    
<table  cellspacing="0" cellpadding="0" width="283" align="center">
  <tbody><tr>
    <th  width="80%" height="30"> Resources</th>
    <th  width="20%"  align="right">Total</th> 
    </tr>';
   
        $sql_section='SELECT * FROM  book_category_tb WHERE category="Resource"  AND del=1 ORDER BY category_order ASC LIMIT 0,6';
		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section); 
		while(($row_section=mysqli_fetch_array($result_section))!=false)
		{
				$s_id=$row_section['id'];
				$category_name=$row_section['category_name'];  
				$rcount=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM  book_tb  where  del =1  AND resource_type='$s_id'"))+0;
				
               $output.='<tr class="td_bottom_border">
                <td nowrap="" height="30"><p class="class_name"> '.stripslashes($category_name).' </p></td>
                <td align="right"><p class="class_name" ><strong>'.$rcount.'</strong></p></td> 
                </tr>';
           
		}
$output.='
       </table></div>
 </li>';
 $output.='<li data-index="gslider-'.$widget_case.'-cat'.$cid.'_1"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'  

    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >

          
            <h3 align="center"> Books  Issue/Return </h3>
        <table  cellspacing="0" cellpadding="0" width="283" align="center">
  <tbody><tr >
    <th  width="55%">Days </th>
    <th class="att_work_header" width="15%"  align="right">I</th>
    <th class="att_in_header" height="30" width="15%"  align="right">R</th>
    <th class="att_out_header" width="15%"  align="right">D</th>
    </tr>';

    $this_week_from=$this_week_to='';
    $last_week_from=$last_week_to='';
    $this_month_from=$this_month_to='';
    $last_month_from=$last_month_to='';
    $yesterday=date('Y-m-d',strtotime($current_date." -1 day "));
    
    $this_month_from=date('Y-m',strtotime($current_date)).'-01';
    $this_month_to=$current_date;
    
    $last_month_from=date('Y-m',strtotime($this_month_from.' -1 month')).'-01';
    $last_month_to=date('Y-m-t',strtotime($last_month_from));
    
    if(date('w',strtotime($current_date))=='1')
    {
        $this_week_from=$this_week_to=$current_date;
    }
    else
    {
        $this_week_from=date('Y-m-d',strtotime($current_date." Last Monday "));
        $this_week_to=$current_date;
    }
    $last_week_from=date('Y-m-d',strtotime($this_week_from." -7 day "));
    $last_week_to=date('Y-m-d',strtotime($this_week_from." -1 day "));
    
    $day_list=array(
        "Today" => array( "I" => " AND A.check_out_date = '".$current_date."' ",  "R" => " AND A.check_in_date = '".$current_date."' ",  "D" => " AND A.due_date = '".$current_date."' "), 
        "Yesterday" => array( "I" => " AND A.check_out_date = '".$yesterday."' ",  "R" => " AND A.check_in_date = '".$yesterday."' ",  "D" => " AND A.due_date = '".$yesterday."' "), 
        "This Week" => array( "I" => " AND A.check_out_date >= '".$this_week_from."' AND A.check_out_date <= '".$this_week_to."' ", 
                              "R" => " AND A.check_in_date >= '".$this_week_from."' AND A.check_in_date <= '".$this_week_to."' ", 
                              "D" => " AND A.due_date >= '".$this_week_from."' AND A.due_date <= '".$this_week_to."' " ),
                              
        "Last Week" => array( "I" => " AND A.check_out_date >= '".$last_week_from."' AND A.check_out_date <= '".$last_week_to."' ", 
                              "R" => " AND A.check_in_date >= '".$last_week_from."' AND A.check_in_date <= '".$last_week_to."' ", 
                              "D" => " AND A.due_date >= '".$last_week_from."' AND A.due_date <= '".$last_week_to."' " ), 
                              
        "This Month" => array( "I" => " AND A.check_out_date >= '".$this_month_from."' AND A.check_out_date <= '".$this_month_to."' ", 
                               "R" => " AND A.check_in_date >= '".$this_month_from."' AND A.check_in_date <= '".$this_month_to."' ", 
                               "D" => " AND A.due_date >= '".$this_month_from."' AND A.due_date <= '".$this_month_to."' " ), 
                              
        "Last Month" => array( "I" => " AND A.check_out_date >= '".$last_month_from."' AND A.check_out_date <= '".$last_month_to."' ",  
                               "R" => " AND A.check_in_date >= '".$last_month_from."' AND A.check_in_date <= '".$last_month_to."' ", 
                               "D" => " AND A.due_date >= '".$last_month_from."' AND A.due_date <= '".$last_month_to."' " ), 
                              
        "Total" => array( "I" => "",  
                               "R" => "", 
                               "D" => "" )
        );
        
        foreach($day_list as $c_day => $srch_str)
        { 
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  
            where  A.del =1 ".$srch_str["I"]." AND B.del=1  ") ;
            $total_check_out=mysqli_num_rows($query2);
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  
            where  A.del =1 ".$srch_str["R"]." AND B.del=1  ") ;
            $total_check_in=mysqli_num_rows($query2);
            $query2=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  
            where  A.del =1 AND A.check_in_date='0000-00-00' ".$srch_str["D"]." AND B.del=1  ") ;
            $total_due_date=mysqli_num_rows($query2);


          $output.=' <tr class="td_bottom_border">
           <td nowrap="" height="30"><p class="class_name"> '.$c_day.'</p></td>
           <td class="att_work_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'I\')"><strong>'.$total_check_out.'</strong></p></td>
           <td class="att_in_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'R\')"><strong>'.$total_check_in.'</strong></p></td>
           <td class="att_out_body" align="right"><p class="class_name cinfo" onclick="calltrans(\''.$c_day.'\',\''.$current_date.'\',\'D\')"><strong>'.$total_due_date.'</strong></p></td>
           </tr>';
        }
    
 
    
     
      $output.=' </table> </div>
 </li>';

			break;



////////////////////////////////////////Ongoing Event//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "24":

			$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  master_setup WHERE category="Event Type"  AND del!=0 ORDER BY category_order ASC'); 
$event_type_array=array();
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$s_id=$row_section['id'];
$category_name=$row_section['category_name']; 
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

$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  tv_academic_event  WHERE   del=1 AND (event_date="'.$cdate.'" OR (DATE(from_date)<="'.$cdate.'" AND DATE(to_date)>="'.$cdate.'" )) ORDER BY event_date ASC');
if(mysqli_num_rows($sql_section)>0)
{ 
 while(($row_group=mysqli_fetch_array($sql_section))!=false)
 {
    $g_id=$row_group['id'];
    $g_title=$row_group['title'];
    $g_from_date=$row_group['from_date'];
    $g_to_date=$row_group['to_date'];
    $g_e_type=$row_group['e_type'];
    $g_e_date=$row_group['event_date'];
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
    
    $subTaskDetails=''; 
    $sqlSTask=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.sub_task_id, A.sub_task_name, A.staff_id, A.start_date, A.target_date  FROM  t_task_sub_allocation AS A INNER JOIN t_task_allocation AS B ON A.task_id=B.id WHERE A.del=1 AND B.del=1 AND B.ref_id='$g_id' ORDER BY A.sub_task_id ASC"); 
    if(mysqli_num_rows($sqlSTask)>0){
        $subTaskDetails='<table>';
        while(($rowSTask=mysqli_fetch_array($sqlSTask))!=false)
        { 
            $s_tid=$rowSTask[0];
            $s_name=$rowSTask[1];
            $s_stf_list=$rowSTask[2];
            $s_st_date=$rowSTask[3];
            $s_tg_date=$rowSTask[4];
            $dt_str='';
            if($s_st_date && $s_st_date!='0000-00-00 00:00:00')
            $dt_str=date('d-m-Y h:i a',strtotime($s_st_date));
            if($s_tg_date && $s_tg_date!='0000-00-00 00:00:00'){
            if(date('d-m-Y',strtotime($s_st_date))==date('d-m-Y',strtotime($s_tg_date)))
            $dt_str.=' - '.date('h:i a',strtotime($s_tg_date));
            else
            $dt_str.=' - '.date('d-m-Y h:i a',strtotime($s_tg_date));
            }
            
            $subTaskDetails.='<tr>
            <td class="tv_text1" valign="top" width="20%" height="30">'.$s_tid.'
            <br><small>'.$dt_str.'</small></td>
            <td class="tv_text1" valign="top" width="30%">'.stripslashes($s_name).'</td>
            <td class="tv_text1" valign="top" width="40%">'.str_replace(',',', ',$s_stf_list).'</td> 
            </tr>';
        }
        $subTaskDetails.='</table>';
    }
    $output.='
    <li  data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'
       <div  class="tp-caption fullwidth"  data-x="0" data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' > <div class="widget_container tv_con_'.$widget_case.'">  
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" viewBox="0 0 960 550" xml:space="preserve">
<defs>
</defs>
<rect x="0" y="0" width="100%" height="100%" fill="rgb(127, 251, 129)"></rect>
<g transform="matrix(1.22 0 0 1.29 890.64 270.82)" id="square__1193271430689609"  >
<linearGradient id="SVGID_linear__119327184731932714" gradientUnits="userSpaceOnUse" gradientTransform="matrix(1 0 0 1 0 0)"  x1="0" y1="0" x2="124" y2="485">
<stop offset="0%" style="stop-color:rgb(127,0,255);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(225,0,255);stop-opacity: 1"/>
</linearGradient>
<path style="stroke: rgb(0,0,0); stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_linear__119327184731932714); fill-rule: nonzero; opacity: 1;"  transform=" translate(-62, -242.5)" d="M 0 0 L 124 0 L 124 485 L 0 485 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 4.03 -4.03 0 858.98 120.16)" style="" id="boxtext__119327143134465167"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-24" y="-14.12" width="48" height="28.25"></rect>
		<text xml:space="preserve" font-family="fonts_82" font-size="9" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-24" y="-0.06" lheight="18.08" style="font-size: 16px; ">Today</tspan></text>
</g>
<g transform="matrix(0 2.64 -2.64 0 874.92 422.15)" style="" id="boxtext__119327143236978291"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-71.5" y="-5.08" width="143" height="10.17"></rect>
		<text xml:space="preserve" font-family="fonts_82" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(240,255,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-71.5" y="2.83" lheight="10.17" style="stroke: rgb(0,0,0); stroke-opacity: 0; font-family: "fonts_37"; font-size: 9px; font-style: normal; fill: rgb(240,255,0); ">Calander Activity</tspan></text>
</g>
<g transform="matrix(1 0 0 1 255.5 150.52)" style="" id="boxtext__11932714394433355"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-209.5" y="-16.95" width="419" height="33.9"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="30" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-209.5" y="9.42" lheight="33.9" style="font-weight: bold; fill: rgb(101,15,212); ">'.stripslashes($g_title).'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 400 67.25)" style="" id="boxtext__11932714412753413"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-364.5" y="-28.25" width="729" height="56.5"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-364.5" y="-6.27" lheight="28.25" style="font-size: 25px; fill: rgb(234,31,31); ">'.$event_type_array[$g_e_type].($date_f_string?' |</tspan><tspan x="-364.5" y="21.98" lheight="28.25" style="font-size: 25px; fill: rgb(234,31,31); ">'.$date_f_string:'').'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 409.5 302.9)" style="" id="boxtext__11932715474881058"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-363.5" y="-33.9" width="727" height="67.8"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="30" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-363.5" y="-7.53" lheight="33.9" >Responsibility'.($g_e_department_str?':</tspan><tspan x="-363.5" y="26.37" lheight="33.9" >'.$g_e_department_str:'').'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 410 401.95)" style="" id="boxtext__11932715563544646"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-363" y="-16.95" width="726" height="33.9"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="30" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-363" y="9.42" lheight="33.9" >Sub Task Details: '.$subTaskDetails.'</tspan></text>
</g>
</svg>
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text End \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->      
</div>
</div>
</li>'; 
 }
}

			break;



////////////////////////////////////////Patient//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "34":

			 $cdate=date('Y-m-d H:i:s'); 
 $current_date=date('Y-m-d'); 
  $total_staff_count=0;
  $total_in_count=0;
  $total_out_count=0;
$sql_atime=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT log_timestamp FROM log_tb WHERE log_page='cron patient' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));
$last_atime='';
if($sql_atime[0] && $sql_atime[0]!='0000-00-00 00:00:00')
$last_atime=date('d-m-Y h:i a',strtotime($sql_atime[0]));

    mysqli_query($GLOBALS["__CIS_MYSQLI"],"SET SQL_BIG_SELECTS=1");
  $sql_nop=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(A.registration_ID)  FROM patient_registration AS A INNER JOIN patient_master AS B ON A.Patient_ID=B.Patient_ID WHERE   DATE(A.Date_Time)='$current_date' AND A.pat_type='N' AND B.user_name!='99' "))+0;
  $sql_oop=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(A.registration_ID)  FROM patient_registration AS A INNER JOIN patient_master AS B ON A.Patient_ID=B.Patient_ID WHERE   DATE(A.Date_Time)='$current_date' AND A.pat_type='O' AND B.user_name!='99' "))+0;

      
    $output='
    <li data-index="gslider-'.$widget_case.'-cat'.$cid.'"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'  

    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >

<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" xml:space="preserve" viewBox="0 0 960 550"  >
<rect x="0" y="0" width="100%" height="100%" fill="rgb(255, 255, 0)"></rect>
<g transform="translate(643.44 274.49) scale(0.7 0.7)">
	<image id="Image__2018101315339111966222" xlink:href="https://www.scaledraw.com/gallery/?id=3eac62203b4fd808993c98dbc11f2b81&f=5&n=Hospital%20Logo.png&p=1538332200&name=Scaledraw" x="-152.5" y="-143.5" style="stroke: none; stroke-width: 0; stroke-dasharray: none; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1;" width="305" height="287"></image>
</g>
	<g id="boxtext__201810131536597271749055" transform="translate(481.98 82.49) scale(3.95 3.96)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-94.14" y="-9.04" width="188.27" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="italic" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(7,55,99); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-79.39" y="5.03" style="font-family: "georgia"; font-weight: bold; fill: rgb(11,83,148); ">Out Patient Census</tspan></text>
	</g>

<!--	<g id="boxtext__201810131536597271749055" transform="translate(459.03 82.49) scale(3.95 3.96)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-94.14" y="-9.04" width="188.27" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="italic" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(7,55,99); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-79.39" y="5.03" style="font-family: "georgia"; font-weight: bold; fill: rgb(11,83,148); ">Out Patient Census</tspan></text>
	</g>    -->
<linearGradient id="SVGID_26" gradientUnits="userSpaceOnUse" x1="0" y1="18.08" x2="0" y2="-18.08">
<stop offset="32%" style="stop-color:rgb(237,31,36);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(245,130,32);stop-opacity: 1"/>
</linearGradient>
	<g id="boxtext__201810131630242792121562" transform="translate(376.58 261.27) scale(4.49 4.69)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-31.01" y="-18.08" width="62.02" height="36.16"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="32" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_26); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-31.01" y="10.05" style="font-family: "myriad pro"; font-weight: bold; ">'.($sql_nop+$sql_oop+0).'</tspan></text>
	</g>

<linearGradient id="SVGID_38" gradientUnits="userSpaceOnUse" x1="84" y1="2.26" x2="84" y2="-11.299999999999999">
<stop offset="32%" style="stop-color:rgb(237,31,36);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(245,130,32);stop-opacity: 1"/>
</linearGradient>
	<g id="boxtext__20181013176322295408248" transform="translate(397.03 349.02)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-16.5" y="-11.3" width="33" height="22.6"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_38); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-16.5" y="6.28" style="font-size: 20px; ">Old</tspan></text>
	</g>
<linearGradient id="SVGID_41" gradientUnits="userSpaceOnUse" x1="81.40991876621959" y1="2.26" x2="81.40991876621959" y2="-11.299999999999999">
<stop offset="32%" style="stop-color:rgb(237,31,36);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(245,130,32);stop-opacity: 1"/>
</linearGradient>
	<g id="boxtext__20181013177379575310175" transform="translate(243.63 349.02)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-19.09" y="-11.3" width="38.18" height="22.6"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_41); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-19.09" y="6.28" style="font-size: 20px; ">New</tspan></text>
	</g>
<linearGradient id="SVGID_42" gradientUnits="userSpaceOnUse" x1="65.87249794006348" y1="-11.864999999999998" x2="65.87249794006348" y2="-25.424999999999997">
<stop offset="32%" style="stop-color:rgb(237,31,36);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(245,130,32);stop-opacity: 1"/>
</linearGradient>
	<g id="boxtext__2018101317806936690170" transform="translate(299.16 348.89)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-34.63" y="-25.42" width="69.26" height="50.85"></rect>
		<text xml:space="preserve" font-family="myriad pro" font-size="45" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_42); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-34.63" y="14.14" >'.($sql_nop+0).'</tspan></text>
	</g>
<linearGradient id="SVGID_44" gradientUnits="userSpaceOnUse" x1="64.47371871264153" y1="25.424999999999997" x2="64.47371871264153" y2="-25.424999999999997">
<stop offset="32%" style="stop-color:rgb(237,31,36);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(245,130,32);stop-opacity: 1"/>
</linearGradient>
	<g id="boxtext__20181013178586237385793" transform="translate(454.56 349.02)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-36.03" y="-25.42" width="72.05" height="50.85"></rect>
		<text xml:space="preserve" font-family="myriad pro" font-size="45" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_44); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-36.03" y="14.14" >'.($sql_oop+0).'</tspan></text>
	</g>
<linearGradient id="SVGID_126" gradientUnits="userSpaceOnUse" x1="89.92080174503609" y1="-14.689999999999998" x2="89.92080174503609" y2="-28.249999999999996">
<stop offset="32%" style="stop-color:rgb(237,31,36);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(245,130,32);stop-opacity: 1"/>
</linearGradient>
	<g id="boxtext__201810131712353657742557" transform="translate(362.11 352.19)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-10.58" y="-28.25" width="21.16" height="56.5"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_126); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-10.58" y="15.71" style="font-size: 50px; ">/</tspan></text>
	</g>
<!--
<linearGradient id="SVGID_20" gradientUnits="userSpaceOnUse" x1="0" y1="15.819999999999999" x2="0" y2="-15.819999999999999">
<stop offset="70%" style="stop-color:rgb(237,31,36);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(245,130,32);stop-opacity: 1"/>
</linearGradient>
	<g id="boxtext__20181013163147673869210" transform="translate(363.54 345.06) scale(1.89 1.89)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-70.54" y="-15.82" width="141.07" height="31.64"></rect>
		<text xml:space="preserve" font-family="times new roman" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_20); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-70.54" y="8.8" style="font-family: "myriad pro"; font-size: 12px; ">New</tspan><tspan x="-47.8" y="8.8" style="font-family: "myriad pro"; font-size: 32px; ">'.($sql_nop+0).'</tspan><tspan x="4.9" y="8.8" style="font-family: "myriad pro"; font-size: 12px; ">Old</tspan><tspan x="22.77" y="8.8" style="font-family: "myriad pro"; font-size: 32px; ">'.($sql_oop+0).'</tspan></text>
	</g>    -->
</svg>

</div>
 </li>'; 

			break;



////////////////////////////////////////Staff Attendance//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "1":

			 $ctime=date('Y-m-d H:i:s'); 
 $category_wise_att=array();
  $total_att_array=array();
  $staff_id_search_str=staffAuthentication('A.');
  $sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT  A.id , A.staff_id, A.staff_title, A.staff_name, A.staff_initial, A.att_category, B.category_sname, B.id
  FROM staff_profile_tb AS A
  INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
  WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate')
  AND B.category = 'Category'
  AND B.category_name!='hostel'
  AND B.category_name!='Teaching Basic Science'
  AND B.category_name!='College Support' $staff_id_search_str ORDER BY B.category_order ASC ");
  while(($row_staff=mysqli_fetch_array($sql_staff))!=false)
  {
    $st_id=$row_staff[0];
    $staff_id=$row_staff[1];
$st_label=stripslashes(trim(($row_staff[2]?$row_staff[2].'. ':'').$row_staff[3].' '.$row_staff[4]));

    $att_category=$row_staff[5];
    $category_name=$row_staff[6];
    $cat_id=$row_staff[7];

    $late_permission=getLPTime($att_category);
    $attendance_status=getAttendance($st_id,$staff_id,$cdate,$late_permission,'actual');
   $aitime=$attendance_status['time'][1];
   $aotime=$attendance_status['time'][2];
    $category_wise_att[$cat_id]['name']=$category_name;
    $category_wise_att[$cat_id]['total']++;
    $l_apply=0;
    if($attendance_status['s']!='H')
    {
      $category_wise_att[$cat_id]['w']++;
       
    }
    if($attendance_status['mt'])$category_wise_att[$cat_id]['in']++;
    if($attendance_status['et'])$category_wise_att[$cat_id]['out']++;
    if($attendance_status['m']=='la')$category_wise_att[$cat_id]['late']++;
    if($attendance_status['m']=='pe')$category_wise_att[$cat_id]['permission']++;
    if($attendance_status['e']=='la')$category_wise_att[$cat_id]['o_late']++;
    if($attendance_status['e']=='pe')$category_wise_att[$cat_id]['o_permission']++;
    if($attendance_status['m']=='a'){$category_wise_att[$cat_id]['f_absent']++; 
   if($aitime && strtotime($ctime)>=strtotime($date.' '.$aitime))
    $category_wise_att[$cat_id]['i_staff'][$staff_id]=$st_label ; }
    if($attendance_status['e']=='a'){$category_wise_att[$cat_id]['a_absent']++; 
   if($aotime && strtotime($ctime)>=strtotime($date.' '.$aotime))
   $category_wise_att[$cat_id]['o_staff'][$staff_id]=$st_label ; 
   }



  }
$sql_atime=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT log_timestamp FROM log_tb WHERE log_page='cron' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));
$last_atime='';
if($sql_atime[0] && $sql_atime[0]!='0000-00-00 00:00:00')
$last_atime=date('d-m-Y h:i a',strtotime($sql_atime[0]));
 
  foreach($category_wise_att as $cid => $c_details)
  {
    $total_att_array['total']+=$c_details['total'];
    $total_att_array['la_total']+=$c_details['la_total'];
    $total_att_array['w']+=$c_details['w'];
    $total_att_array['in']+=$c_details['in'];
    $total_att_array['out']+=$c_details['out'];
    $total_att_array['late']+=$c_details['late'];
    $total_att_array['permission']+=$c_details['permission'];
    $total_att_array['o_late']+=$c_details['o_late'];
    $total_att_array['o_permission']+=$c_details['o_permission']; 
     if($c_details['w']>0)  {
    if(sizeof($total_att_array['i_staff'])==0)
    $total_att_array['i_staff'] = $c_details['i_staff'];
    else{
    $tmparr=$total_att_array['i_staff'];
    $total_att_array['i_staff'] = array_merge($tmparr, $c_details['i_staff']);
    }
    if(sizeof($total_att_array['o_staff'])==0)
    $total_att_array['o_staff'] = $c_details['o_staff'];
    else{
    $tmparr=$total_att_array['o_staff'];
    $total_att_array['o_staff'] = array_merge($tmparr, $c_details['o_staff']);
    }
 
      
    $output.='
    <li data-index="gslider-'.$widget_case.'-cat'.$cid.'"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'  

    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >

<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" xml:space="preserve" viewBox="0 0 960 550"  >
<desc>Created with Scale Draw 2.2.3</desc>
<defs>
</defs>
<path id="square__20188201727462479332170" d="M 0 0 L 977 0 L 977 566 L 0 566 L 0 0 Z" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: url(#SVGID_9); fill-rule: nonzero; opacity: 1;" transform="translate(479 274.5) translate(-488.5, -283) " stroke-linecap="round" />
<g id="itext__2018820105843651426823" transform="translate(70 105) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-23.01" y="-9.04" width="46.02" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-23.01" y="5.03" style="white-space: pre; ">Date : '.date('d-m-Y',strtotime($cdate)).'</tspan></text>
	</g>
	<g id="Copy__20188201058341352722662" transform="translate(103 130) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-49.24" y="-9.04" width="98.48" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="11" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(153,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-49.24" y="5.03" style="white-space: pre; ">Last Update : '.$last_atime.'</tspan></text>
	</g>
	<g id="itext__2018820105925633325595" transform="translate(68.79 281.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-9.25" y="-9.04" width="18.51" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-9.25" y="5.03" >IN</tspan></text>
	</g>
	<g id="Copy__20188201059143774365082" transform="translate(130 254.26) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.($c_details['in']+0).'</tspan></text>
	</g>
	<g id="Copy__2018820110149776490243" transform="translate(299.52 282.59)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-16.95" y="-9.04" width="33.91" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-16.95" y="5.03" >OUT</tspan></text>
	</g>
	<g id="Copy__2018820110149807728948" transform="translate(371 255.26) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.($c_details['out']+0).'</tspan></text>
	</g>
	<g id="itext__2018820110482067547708" transform="translate(224.99 353.87) scale(2.5 2.5)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.66" y="-9.04" width="45.33" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.66" y="5.03" style="white-space: pre; ">Out of '.$c_details['w'].'</tspan></text>
	</g>
    <g id="itext__201882011247868706369" transform="translate(650 110)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="20" font-style="normal" style="stroke: rgb(0,0,0); align="right"; stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" >'.(sizeof($c_details['i_staff'])>0?'<tspan x="-109.61" dy="42px" >Forenoon Absent:</tspan><tspan x="-95.61" dy="32px" >'.implode('</tspan><tspan x="-95.61" dy="28px" >',$c_details['i_staff']).'</tspan>':'').'
</text>
	</g>
    
<!--	<g id="itext__2018820112478687063691" transform="translate(850 110)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="14" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" >'.(sizeof($c_details['o_staff'])>0?'<tspan x="-109.61" dy="42px" >Afternoon Absent:</tspan><tspan x="-109.61" dy="28px" >'.implode('</tspan><tspan x="-109.61" dy="16px" >',$c_details['o_staff']).'</tspan>':'').'
</text>
	</g> -->
    
	<g id="itext__20188201759325399863244" transform="translate(236 62.57)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-197.82" y="-31.07" width="395.63" height="62.15"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="55" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-197.82" y="17.28" >'.$c_details['name'].' - Attendance</tspan></text>
	</g>
<g transform="translate(766 289.4)">
	<image id="Image__2018118175723544677874" xlink:href="https://www.scaledraw.com/gallery/?id=550e660caba8c3b243aed2bd75db3387&f=5&n=finger%20bio.png&p=1541010600&name=Scaledraw" x="-157" y="-190" style="stroke: none; stroke-width: 0; stroke-dasharray: none; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 0.41;" width="314" height="380"></image>
</g>
</svg> </div>
</li>'; 
        }
  }
if(sizeof($total_att_array['i_staff'])>0)ksort($total_att_array['i_staff']);
if(sizeof($total_att_array['o_staff'])>0)ksort($total_att_array['o_staff']);

$output='
    <li data-index="gslider-'.$widget_case.'"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'  
    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" xml:space="preserve" viewBox="0 0 960 550"  >
<desc>Created with Scale Draw 2.2.3</desc>
<defs>
</defs>
<rect x="0" y="0" width="100%" height="100%" fill="rgba(106, 168, 79, 0.347)"></rect>
<radialGradient id="SVGID_9" gradientUnits="userSpaceOnUse" cx="0" cy="566" r="977" fx="0" fy="566">
<stop offset="50%" style="stop-color:rgb(243,239,21);stop-opacity: 0.45"/>
<stop offset="100%" style="stop-color:rgb(0,152,133);stop-opacity: 0.43"/>
</radialGradient>  
<path id="square__20188201727462479332170" d="M 0 0 L 977 0 L 977 566 L 0 566 L 0 0 Z" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: url(#SVGID_9); fill-rule: nonzero; opacity: 1;" transform="translate(479 274.5) translate(-488.5, -283) " stroke-linecap="round" />

	<g id="itext__2018820105843651426823" transform="translate(70 105) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-23.01" y="-9.04" width="46.02" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-23.01" y="5.03" style="white-space: pre; ">Date : '.date('d-m-Y',strtotime($cdate)).'</tspan></text>
	</g>
	<g id="Copy__20188201058341352722662" transform="translate(103 130) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-49.24" y="-9.04" width="98.48" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="11" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(153,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-49.24" y="5.03" style="white-space: pre; ">Last Update : '.$last_atime.'</tspan></text>
	</g>
	<g id="itext__2018820105925633325595" transform="translate(68.79 281.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-9.25" y="-9.04" width="18.51" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-9.25" y="5.03" >IN</tspan></text>
	</g>
	<g id="Copy__20188201059143774365082" transform="translate(130 254.26) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.($total_att_array['in']+0).'</tspan></text>
	</g>
	<g id="Copy__2018820110149776490243" transform="translate(299.52 282.59)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-16.95" y="-9.04" width="33.91" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-16.95" y="5.03" >OUT</tspan></text>
	</g>
	<g id="Copy__2018820110149807728948" transform="translate(371 255.26) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.($total_att_array['out']+0).'</tspan></text>
	</g>
	<g id="itext__2018820110482067547708" transform="translate(224.99 353.87) scale(2.5 2.5)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.66" y="-9.04" width="45.33" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.66" y="5.03" style="white-space: pre; ">Out of '.$total_att_array['w'].'</tspan></text>
	</g>
<!--    <g id="itext__201882011247868706369" transform="translate(650 110)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="14" font-style="normal" style="stroke: rgb(0,0,0); align=left; stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" >'.(sizeof($total_att_array['i_staff'])>0?'<tspan x="-109.61" dy="42px">Forenoon Absent:</tspan><tspan x="-109.61" dy="28px" >'.implode('</tspan><tspan x="-109.61" dy="16px" >',$total_att_array['i_staff']).'</tspan>':'').'
</text>
	</g>
    
	<g id="itext__2018820112478687063691" transform="translate(850 110)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="14" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" >'.(sizeof($total_att_array['o_staff'])>0?'<tspan x="-109.61" dy="42px" >Afternoon Absent:</tspan><tspan x="-109.61" dy="28px" >'.implode('</tspan><tspan x="-109.61" dy="16px" >',$total_att_array['o_staff']).'</tspan>':'').'
</text>
	</g>   -->
    	<g id="itext__20188201759325399863244" transform="translate(236 62.57)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-197.82" y="-31.07" width="395.63" height="62.15"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="55" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-197.82" y="17.28" >Staff Attendance</tspan></text>
	</g>
<g transform="translate(766 289.4)">
	<image id="Image__2018118175723544677874" xlink:href="https://www.scaledraw.com/gallery/?id=550e660caba8c3b243aed2bd75db3387&f=5&n=finger%20bio.png&p=1541010600&name=Scaledraw" x="-157" y="-190" style="stroke: none; stroke-width: 0; stroke-dasharray: none; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1;" width="314" height="380"></image>
</g>
</svg>
</div>

 </li>'.$output; 

			break;



////////////////////////////////////////Staff Birthday//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "9":

			$cur_month=date('m',strtotime($cdate));
$cur_day=date('d',strtotime($cdate));

$sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$cdate') AND MONTH(staff_dob)='$cur_month' AND DAY(staff_dob)='$cur_day'   ORDER BY staff_id ASC"; 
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

                            $output.='
                             <li  data-index="gslider-'.$widget_case.'-'.$s_id.'"  '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                              
                            <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >  <div class="widget_container  tv_con_'.$widget_case.'"> 

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" viewBox="0 0 960 550" xml:space="preserve">
<defs>
<style> #Copy__119129161854831011{ display: none  }</style></defs>
<g transform="matrix(0.83 0 0 0.83 692.91 190)" id="Copy__11912916193573154"  >
	<image style="stroke: none; stroke-width: 0; stroke-dasharray: none; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1;"  xlink:href="'.$file_name.'" x="-210" y="-200" width="420" height="400"></image>
</g>
<g transform="matrix(1 0 0 1 662.45 390.95)" style="" id="boxtext__11912916195096925"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-143" y="-16.95" width="285.99" height="33.9"></rect>
		<text xml:space="preserve" font-family="fonts_60" font-size="30" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(135, 26, 18); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-143" y="9.42" >'.$staff_name.'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 662.45 422.04)" style="" id="boxtext__119129161953208376"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-141.5" y="-9.04" width="282.99" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_4" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(246, 206, 32); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-141.5" y="5.03" >'.$designation.'</tspan></text>
</g>
</svg> 
                              </div></div></li>'; 


                        }

			break;



////////////////////////////////////////Staff Defaulter//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "19":

			$total_request=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM att_defaulter WHERE del=1 AND DATE(created_dt)="'.$cdate.'" '));

$output.='
                            <li data-index="gslider-'.$widget_case.'"  '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'">  
 
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
                            <div class="tv_title1">Staff Defaulter Request</div> 
                            <div class="tv_title2">'.date('d F Y',strtotime($cdate)).'</div>  
                            <div class="tv_text1">'.($total_request+0).'</div> 
                             </div> 
                            </div> </li>'; 
    
 

			break;



////////////////////////////////////////Staff Details//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "2":

			$sql_staff="SELECT COUNT( A.id ) , B.category_name, B.id
FROM staff_profile_tb AS A
INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate')
AND B.category = 'Category'
GROUP BY B.id
ORDER BY B.category_order ASC ";
$final_info_temp='';
$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_staff);
$total_staff=0; 
while(($row_staff=mysqli_fetch_array($result_staff))!=false)
{
  $category_count=$row_staff[0];
  $category_name=$row_staff[1];
  $category_id=$row_staff[2];
/*


$output.='
                            <li data-index="gslider-'.$widget_case.'-'.$category_id.'"  '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'">  
                            <div class="tv_title1">Staff Strength</div> 
                            <div class="tv_title2">'.$category_name.'</div>  
                            <div class="tv_text1">'.str_pad($category_count, 2, "0", STR_PAD_LEFT).'</div> 

                             </div> 
                            </div> </li>'; 

  */
  $total_staff+=$category_count;
}

$output.='
                            <li data-index="gslider-'.$widget_case.'-'.$category_id.'"  '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' > <div class="widget_container tv_con_'.$widget_case.'">  
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" viewBox="0 0 1000 800" xml:space="preserve">
<defs>
<style> #Copy__1191291667592028{ display: none  }</style></defs>
<g transform="matrix(0 -0.59 0.56 0 396.92 45.55)" id="Copy__119129161940731918"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-37, -38.5)" d="M 0 0 L 74 0 L 74 77 L 0 77 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.51 0.56 0 290.63 239.01)" id="square__1191291631599813596"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-27.5, -126.5)" d="M 0 0 L 55 0 L 55 253 L 0 253 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 290.64 195.69)" id="Copy__1191291632104383151"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-27.5, -126.5)" d="M 0 0 L 55 0 L 55 253 L 0 253 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(3.02 0 0 0.79 301.68 393.66)" id="Copy__119129163611464327"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(1.24 0 0 0.94 479.35 219.43)" id="Copy__1191291638137835097"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 475.67 219.31)" id="square__119129161056178138"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-114.5, -63.5)" d="M 0 0 L 229 0 L 229 127 L 0 127 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(1.61 0 0 1.34 483.8 114.77)" id="Copy__1191291651462647390"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 526.23 219.61)" id="square__11912916115832229"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-40, -26.5)" d="M 0 0 L 80 0 L 80 53 L 0 53 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.53 0 461.88 219.57)" id="square__119129161126785391"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-267.5, -41.5)" d="M 0 0 L 535 0 L 535 83 L 0 83 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(3.5 0 0 0.73 312.94 44.54)" id="Copy__1191291637508194722"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.55 0.56 0 234 376.72)" id="square__1191291614468458"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-38, -16)" d="M 0 0 L 76 0 L 76 32 L 0 32 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 249.1 400.92)" id="square__119129161426555523"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-20, -11)" d="M 0 0 L 40 0 L 40 22 L 0 22 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.59 0.56 0 265.21 390.47)" id="square__1191291616829064"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-37, -38.5)" d="M 0 0 L 74 0 L 74 77 L 0 77 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(1.98 0 0 0.73 402.82 44.54)" id="Copy__119129177407249451"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.59 0.56 0 308.52 390.62)" id="Copy__119129161623170728"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-37, -38.5)" d="M 0 0 L 74 0 L 74 77 L 0 77 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.59 0.56 0 352.4 390.78)" id="Copy__119129161626783853"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-37, -38.5)" d="M 0 0 L 74 0 L 74 77 L 0 77 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.59 0.72 0 401.76 390.95)" id="Copy__119129161646198936"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-37, -38.5)" d="M 0 0 L 74 0 L 74 77 L 0 77 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 330.21 356.81)" id="line__119129161715151046"  >
<line style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  x1="0" y1="-154.5" x2="0" y2="154.5" />
</g>
<g transform="matrix(0 -0.56 0.56 0 421.1 353.17)" id="line__1191291617386641184"  >
<line style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  x1="-8" y1="-6.5" x2="8" y2="6.5" />
</g>
<g transform="matrix(0 -0.56 0.56 0 426.91 218.66)" id="line__1191291617447691292"  >
<line style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  x1="-230.5" y1="-2" x2="230.5" y2="2" />
</g>
<g transform="matrix(0 -0.56 0.56 0 423.18 84.58)" id="line__119129161814211314"  >
<line style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  x1="-8.5" y1="8.5" x2="8.5" y2="-8.5" />
</g>
<g transform="matrix(0 -0.56 0.56 0 322.77 80.02)" id="line__119129161813571489"  >
<line style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  x1="0" y1="170.5" x2="0" y2="-170.5" />
</g>
<g transform="matrix(0 -0.55 0.56 0 236.24 58.35)" id="Copy__1191291618548801577"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-38, -16)" d="M 0 0 L 76 0 L 76 32 L 0 32 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.59 0.56 0 267.54 45.1)" id="Copy__1191291619112611669"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-37, -38.5)" d="M 0 0 L 74 0 L 74 77 L 0 77 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.59 0.56 0 310.86 45.25)" id="Copy__1191291619253451730"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-37, -38.5)" d="M 0 0 L 74 0 L 74 77 L 0 77 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.59 0.56 0 353.61 45.4)" id="Copy__1191291619335001864"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-37, -38.5)" d="M 0 0 L 74 0 L 74 77 L 0 77 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(3.97 0 0 0.44 306.49 38.16)" id="Copy__1191291711212969629"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(2.59 0 0 0.44 481.24 100.06)" id="Copy__119129171140329810"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(2.59 0 0 0.44 479.35 326.54)" id="Copy__1191291712137579922"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(2.59 0 0 0.44 481.24 209.67)" id="Copy__11912917121850910090"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(2.59 0 0 0.44 343.71 326.54)" id="Copy__11912917122750710121"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(2.59 0 0 0.44 308.52 382.15)" id="Copy__11912917123012410264"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.49 0 426.3 46.01)" id="Copy__119129162027732074"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-38, -16)" d="M 0 0 L 76 0 L 76 32 L 0 32 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 444.06 391.45)" style="" id="group__1191291621519742286"  >
	<g transform="matrix(1 0 0 1 -30 -19.5)" id="square__1191291620308652182"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-8, -6)" d="M 0 0 L 16 0 L 16 12 L 0 12 L 0 0 Z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 -30 -7.5)" id="Copy__1191291620406532265"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-8, -6)" d="M 0 0 L 16 0 L 16 12 L 0 12 L 0 0 Z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 -30 4.5)" id="Copy__1191291620448552398"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-8, -6)" d="M 0 0 L 16 0 L 16 12 L 0 12 L 0 0 Z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 -30 18)" id="square__119129162174952448"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-8, -7.5)" d="M 0 0 L 16 0 L 16 15 L 0 15 L 0 0 Z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 8 19)" id="square__1191291621429342579"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-30, -6.5)" d="M 0 0 L 60 0 L 60 13 L 0 13 L 0 0 Z" stroke-linecap="round" />
</g>
</g>
<g transform="matrix(0 0.56 0.56 0 448.56 46.44)" style="" id="Copy__1191291621528912264"  >
	<g transform="matrix(1 0 0 1 -30 -19.5)" id="path__1191291622253522320"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-8, -6)" d="M 0 0 L 16 0 L 16 12 L 0 12 L 0 0 Z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 -30 -7.5)" id="path__1191291622253522322"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-8, -6)" d="M 0 0 L 16 0 L 16 12 L 0 12 L 0 0 Z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 -30 4.5)" id="path__119129162225352232"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-8, -6)" d="M 0 0 L 16 0 L 16 12 L 0 12 L 0 0 Z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 -30 18)" id="path__119129162225352236"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-8, -7.5)" d="M 0 0 L 16 0 L 16 15 L 0 15 L 0 0 Z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 8 19)" id="path__1191291622253522344"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-30, -6.5)" d="M 0 0 L 60 0 L 60 13 L 0 13 L 0 0 Z" stroke-linecap="round" />
</g>
</g>
<g transform="matrix(0 -0.56 0.56 0 384.12 246.96)" id="square__1191291622358992360"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-38.5, -39)" d="M 0 0 L 77 0 L 77 78 L 0 78 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 384.32 189.58)" id="Copy__1191291622406192464"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-38.5, -39)" d="M 0 0 L 77 0 L 77 78 L 0 78 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 413.1 236.68)" id="square__1191291622523312531"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-20, -23.5)" d="M 0 0 L 40 0 L 40 47 L 0 47 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 413.79 200.12)" id="Copy__1191291623108382624"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-20, -23.5)" d="M 0 0 L 40 0 L 40 47 L 0 47 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 418.29 237.29)" id="curve_tb__1191291623492322775"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-3, -11.5)" d="M 0 0 Q 3 -3 6 0 L 6 23 Q 3 26 0 23 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(2.28 0 0 0.44 309.68 216.28)" id="Copy__119129179312919527"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(2.59 0 0 0.44 397.18 38.16)" id="Copy__1191291711296689724"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.56 0.56 0 419.54 200.73)" id="Copy__1191291624148932839"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-3, -11.5)" d="M 0 0 Q 3 -3 6 0 L 6 23 Q 3 26 0 23 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -0.6 0.56 0 184.57 216.39)" id="square__1191291632206663287"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-60.5, -61)" d="M 0 0 L 121 0 L 121 122 L 0 122 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0.95 0 0 0.81 99.18 219.13)" id="square__1191291633396523296"  >
<path style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  transform=" translate(-53.5, -243)" d="M 0 0 L 107 0 L 107 486 L 0 486 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0.81 0 0 0.53 122.73 441.82)" id="line__119129163476463373"  >
<line style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  x1="-71" y1="-52.5" x2="71" y2="52.5" />
</g>
<g transform="matrix(0.81 0 0 0.52 347.46 441.65)" id="line__1191291634127493557"  >
<line style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  x1="-137.5" y1="53" x2="137.5" y2="-53" />
</g>
<g transform="matrix(0.81 0 0 0.81 196.87 23.28)" id="line__1191291634202723690"  >
<line style="stroke: rgb(0,0,0); stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-opacity: 0; fill-rule: nonzero; opacity: 1;"  x1="-62" y1="0" x2="62" y2="0" />
</g>
<g transform="matrix(1.61 0 0 0.59 195.27 24.94)" id="square__1191291634293253795"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(1.61 0 0 0.44 207.76 466.1)" id="Copy__1191291634412833853"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0.81 0 0 0.81 103.33 186.15)" style="" id="boxtext__119129163514653914"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-48.01" y="-9.04" width="96.02" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(46,199,141); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-48.01" y="5.03" >Admin Office</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 120.46 204.17)" style="" id="boxtext__1191291635178874085"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 308.7 400.27)" style="" id="Copy__119129163545147414"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 310.2 382.61)" style="" id="Copy__1191291635588514296"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.48" y="-9.04" width="44.95" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.48" y="5.03" >PEDO</tspan></text>
</g>
<g transform="matrix(3.22 0 0 0.44 217.83 217.08)" id="Copy__1191291636489394482"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,0,0); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(1.02 0 0 1.02 194.25 235.02)" style="" id="Copy__119129163741104570"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 217.89 217.12)" style="" id="Copy__119129163741354654"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-38.95" y="-9.04" width="77.9" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-38.95" y="5.03" >PROSTHO</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 308.52 37.97)" style="" id="Copy__1191291637547114869"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-47.53" y="-9.04" width="95.07" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-47.53" y="5.03" >ORAL PATH</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 312.55 55.39)" style="" id="Copy__119129163856374948"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 482.12 210.63)" style="" id="Copy__119129163829355116"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-24.79" y="-9.04" width="49.58" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-24.79" y="5.03" >PERIO</tspan></text>
</g>
<g transform="matrix(3.18 0 0 0.44 384.03 158.9)" id="Copy__11912917125253610219"  >
<path style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(14,203,130); fill-rule: nonzero; opacity: 1;"  transform=" translate(-11, -21)" d="M 0 0 L 22 0 L 22 42 L 0 42 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(1.02 0 0 1.02 481.17 228.58)" style="" id="Copy__1191291638456905270"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.98 0 0 0.98 545.94 141.8)" id="Capa_1"  >
<path style="stroke: none; stroke-width: 1; stroke-dasharray: none; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1;"  transform=" translate(-24.38, -24.38)" d="M 11.364 27.228 c -2.601 0 -4.707 2.106 -4.707 4.706 s 2.106 4.706 4.707 4.706 c 2.603 0 4.708 -2.106 4.708 -4.706 S 13.964 27.228 11.364 27.228 z M 11.364 34.062 c -1.173 0 -2.126 -0.954 -2.126 -2.127 c 0 -1.174 0.953 -2.127 2.126 -2.127 c 1.175 0 2.127 0.953 2.127 2.127 C 13.491 33.108 12.539 34.062 11.364 34.062 z M 36.725 27.228 c -2.6 0 -4.707 2.106 -4.707 4.706 s 2.107 4.706 4.707 4.706 c 2.602 0 4.709 -2.106 4.709 -4.706 S 39.325 27.228 36.725 27.228 z M 36.725 34.062 c -1.172 0 -2.125 -0.954 -2.125 -2.127 c 0 -1.174 0.953 -2.127 2.125 -2.127 c 1.174 0 2.129 0.953 2.129 2.127 C 38.854 33.108 37.899 34.062 36.725 34.062 z M 46.42 16.826 c -0.477 0 -0.912 0.144 -1.277 0.385 l -0.008 -3.661 c 0 0 0.18 -1.434 -1.289 -1.434 c -1.471 -0.001 -22.282 -0.001 -23.606 -0.001 c -1.322 0 -1.47 1.252 -1.47 1.252 l -2.326 6.772 c 0 0 -10.104 0.037 -12.507 0.037 c -2.406 0 -2.356 1.36 -2.356 1.36 v 6.054 c 0 0.023 0.004 0.049 0.004 0.07 H 0 v 5.086 h 5.369 c -0.063 -0.359 -0.104 -0.728 -0.104 -1.109 c 0 -3.294 2.671 -5.965 5.968 -5.965 c 3.292 0 5.962 2.671 5.962 5.965 c 0 0.38 -0.039 0.75 -0.104 1.109 H 30.95 c -0.066 -0.359 -0.104 -0.729 -0.104 -1.109 c 0 -3.294 2.67 -5.965 5.965 -5.965 s 5.965 2.671 5.965 5.965 c 0 0.39 -0.039 0.769 -0.107 1.138 l 2.504 0.045 h 2.584 v -3.151 h -2.584 v 0.059 l -0.006 -1.99 c 0.361 0.234 0.795 0.372 1.26 0.372 c 1.285 0 2.328 -1.043 2.328 -2.329 v -6.626 C 48.749 17.867 47.706 16.826 46.42 16.826 z M 29.981 20.211 H 19.666 l 1.719 -6.448 h 8.598 L 29.981 20.211 L 29.981 20.211 z M 42.879 20.354 L 42.879 20.354 H 31.557 v -6.591 h 11.322 V 20.354 L 42.879 20.354 z" stroke-linecap="round" />
</g>
<g transform="matrix(0.92 0 0 0.92 549.97 166.9)" style="" id="Copy__1191291643489005468"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >06/07</tspan></text>
</g>
<g transform="matrix(0.72 0 0 0.72 261.38 422.72)" style="" id="Copy__119129164558425541"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-43.28" y="-9.04" width="86.56" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-43.28" y="5.03" >Purchase</tspan></text>
</g>
<g transform="matrix(0.9 0 0 0.9 251.62 436.56)" style="" id="Copy__1191291646352915695"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >02/02</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 576.92 215.85)" style="" id="Copy__119129164732155786"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-26.5" y="-13.56" width="53" height="27.12"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-26.5" y="-3.01" style="white-space: pre; ">Main </tspan><tspan x="-26.5" y="10.55" >Entrance</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 195.7 28.23)" style="" id="Copy__1191291647262535887"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-19.5" y="-13.56" width="39.01" height="27.12"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-15.66" y="-3.01" >Hostel</tspan><tspan x="-11.33" y="10.55" >Gate</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 209 466.14)" style="" id="Copy__1191291647487575951"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-15.01" y="-20.34" width="30.02" height="40.68"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-15.01" y="-9.79" >Main</tspan><tspan x="-15.01" y="3.77" >Road</tspan><tspan x="-15.01" y="17.33" >Gate</tspan></text>
</g>
<g transform="matrix(0.92 0 0 0.92 322.82 436.72)" style="" id="Copy__119129164829427600"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >01/01</tspan></text>
</g>
<g transform="matrix(0.73 0 0 0.73 337.13 422.89)" style="" id="Copy__1191291648294456117"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-46.58" y="-9.04" width="93.16" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-46.58" y="5.03" >Maintenance</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 480.77 345.52)" style="" id="Copy__1191291649211956260"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 481.7 327.17)" style="" id="Copy__1191291649212096383"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-20.39" y="-9.04" width="40.77" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-20.39" y="5.03" >OMR</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 403.06 38.77)" style="" id="Copy__11912916503340663"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-32.64" y="-9.04" width="65.28" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-32.64" y="5.03" >ORTHO</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 399.34 54.89)" style="" id="Copy__1191291650131586862"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 342.58 345.52)" style="" id="Copy__119129165056276946"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 345.82 327.17)" style="" id="Copy__119129165056457032"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-18.96" y="-9.04" width="37.93" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-18.96" y="5.03" >PHD</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 483.73 100.62)" style="" id="Copy__1191291651196607159"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-23.14" y="-9.04" width="46.27" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-23.14" y="5.03" >OMFS</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 481.77 119.17)" style="" id="Copy__1191291651196767280"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 311.31 216.88)" style="" id="Copy__1191291652127007550"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-20.41" y="-9.04" width="40.82" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-20.41" y="5.03" >ODS</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 294.37 234.79)" style="" id="Copy__1191291652127187682"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 272.32 148.5)" style="" id="Copy__1191291652439027755"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.93" y="-6.78" width="45.87" height="13.56"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.93" y="3.77" >Library</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 270.92 164.22)" style="" id="Copy__119129165243914781"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.06 0 0 0.06 126.32 310.74)" style="" id="group__119129165862028038"  >
	<g transform="matrix(1 0 0 1 0 -216.33)" id="Capa_1"  >
<path style="stroke: none; stroke-width: 1; stroke-dasharray: none; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1;"  transform=" translate(-256, -39.67)" d="M 269.165 32.193 h -5.69 v -5.691 c 0 -4.129 -3.347 -7.476 -7.476 -7.476 s -7.476 3.347 -7.476 7.476 v 5.691 h -5.69 c -4.129 0 -7.476 3.347 -7.476 7.476 c 0 4.129 3.347 7.476 7.476 7.476 h 5.69 v 5.69 c 0 4.129 3.347 7.476 7.476 7.476 c 4.129 0 7.476 -3.347 7.476 -7.476 v -5.69 h 5.69 c 4.129 0 7.476 -3.347 7.476 -7.476 C 276.641 35.54 273.294 32.193 269.165 32.193 z" stroke-linecap="round" />
</g>
	<g transform="matrix(1 0 0 1 0 0)" id="Capa_1"  >
<path style="stroke: none; stroke-width: 1; stroke-dasharray: none; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1;"  transform=" translate(-256, -256)" d="M 474.949 486.428 L 453.1 358.512 c -2.37 -13.874 -12.213 -25.018 -25.688 -29.083 l -98.081 -29.593 c -4.326 -1.305 -8.815 -0.737 -12.543 1.298 c -3.486 -3.104 -6.028 -8.412 -6.028 -13.327 v -24.484 c 0.253 -0.218 0.507 -0.436 0.759 -0.653 c 0.377 -0.325 0.778 -0.676 1.19 -1.041 h 9.607 c 13.335 0 25.705 -5.354 34.831 -15.076 c 9.126 -9.722 13.689 -22.405 12.846 -35.713 l -2.662 -42.061 v -0.63 c 0 -1.148 -0.087 -2.275 -0.254 -3.378 l -2.982 -47.106 c -0.261 -4.121 -3.823 -7.248 -7.933 -6.99 c -4.121 0.261 -7.25 3.813 -6.989 7.934 l 1.764 27.871 c -1.95 -0.552 -4.005 -0.855 -6.13 -0.855 h -0.417 c -2.197 -3.334 -5.842 -5.635 -10.129 -6.021 c -77.606 -6.984 -99.949 -30.16 -116.265 -47.084 c -3.391 -3.517 -8.953 -3.786 -16.53 -0.799 c -13.171 5.191 -35.592 21.967 -36.082 51.922 c 0 0.041 -0.001 0.082 -0.001 0.123 v 1.931 c -1.486 0.119 -2.93 0.387 -4.322 0.781 l 2.306 -36.428 c 1.227 -19.379 10.983 -36.654 26.546 -47.641 l 0.566 1.479 c 3.753 9.807 13.33 16.396 23.831 16.396 h 85.33 c 10.5 0 20.077 -6.589 23.831 -16.396 l 0.131 -0.342 c 8.078 6.087 14.564 13.982 18.98 23.209 c 1.285 2.683 3.96 4.25 6.749 4.25 c 1.082 0 2.181 -0.237 3.222 -0.735 c 3.725 -1.782 5.299 -6.247 3.516 -9.971 c -6.083 -12.709 -15.332 -23.378 -26.947 -31.177 l 5.148 -13.453 c 1.957 -5.114 1.566 -10.799 -1.071 -15.597 c -2.637 -4.797 -7.226 -8.174 -12.591 -9.263 L 277.7 2.095 c -13.753 -2.794 -27.698 -2.794 -41.451 0 l -42.907 8.712 c -5.365 1.089 -9.955 4.465 -12.592 9.264 c -2.637 4.799 -3.028 10.483 -1.07 15.597 l 4.754 12.421 c -21.079 13.41 -34.391 35.764 -35.989 61.015 l -3.543 55.964 c -0.139 1.009 -0.235 2.031 -0.235 3.078 v 0.63 l -2.662 42.061 c -0.843 13.307 3.72 25.991 12.846 35.713 s 21.496 15.076 34.831 15.076 h 9.607 c 0.412 0.364 0.813 0.716 1.19 1.041 c 0.252 0.217 0.506 0.435 0.759 0.653 v 24.484 c 0 4.915 -2.542 10.224 -6.028 13.327 c -3.728 -2.035 -8.218 -2.605 -12.542 -1.299 l -98.082 29.594 c -13.474 4.065 -23.317 15.21 -25.688 29.083 l -8.207 48.051 c -0.695 4.07 2.041 7.933 6.111 8.628 c 4.066 0.701 7.933 -2.04 8.628 -6.111 l 8.207 -48.051 c 1.409 -8.245 7.259 -14.869 15.267 -17.285 l 98.083 -29.595 c 0.642 -0.193 1.325 0.101 1.628 0.697 c 0 0.001 0.002 0.003 0.002 0.004 l 46.829 92.518 c 1.232 2.435 2.849 4.582 4.755 6.382 c 4.194 3.962 9.792 6.249 15.796 6.249 c 3.821 0 7.477 -0.926 10.712 -2.621 c 4.159 -2.179 7.621 -5.628 9.84 -10.011 l 46.831 -92.521 c 0.302 -0.598 0.986 -0.895 1.629 -0.697 l 98.082 29.594 c 8.009 2.416 13.859 9.04 15.267 17.285 l 21.849 127.915 c 0.473 2.765 -0.759 4.721 -1.536 5.641 c -0.777 0.92 -2.497 2.464 -5.302 2.464 h -46.314 l -12.219 -71.532 c -0.695 -4.07 -4.555 -6.809 -8.628 -6.111 c -4.07 0.695 -6.806 4.558 -6.111 8.628 l 11.789 69.014 H 120.111 L 131.9 428.03 c 0.695 -4.07 -2.041 -7.933 -6.111 -8.628 c -4.068 -0.696 -7.933 2.04 -8.628 6.111 l -12.219 71.532 H 58.627 c -2.805 0 -4.526 -1.544 -5.302 -2.464 s -2.008 -2.877 -1.536 -5.641 l 7.606 -44.529 c 0.695 -4.07 -2.041 -7.933 -6.111 -8.628 c -4.068 -0.698 -7.933 2.041 -8.628 6.111 l -7.606 44.529 c -1.088 6.372 0.678 12.861 4.846 17.801 c 4.168 4.94 10.266 7.774 16.731 7.774 c 0.008 0 0 0 0.008 0 h 394.738 c 6.464 0 12.562 -2.834 16.731 -7.774 C 474.271 499.288 476.038 492.799 474.949 486.428 z M 193.856 27.275 c 0.303 -0.551 1.026 -1.52 2.463 -1.812 l 42.907 -8.713 c 5.89 -1.195 11.819 -1.793 17.75 -1.793 c 5.929 0 11.861 0.598 17.749 1.793 l 42.908 8.713 c 0 0 0 0 0.001 0.001 c 1.436 0.291 2.159 1.26 2.462 1.811 c 0.303 0.552 0.734 1.681 0.21 3.051 l -10.799 28.218 c -1.554 4.06 -5.519 6.788 -9.866 6.788 h -85.33 c -4.347 0 -8.312 -2.728 -9.866 -6.788 l -10.799 -28.218 C 193.122 28.957 193.553 27.827 193.856 27.275 z M 355.071 211.785 c 0.578 9.143 -2.556 17.855 -8.826 24.534 c -5.091 5.424 -11.652 8.869 -18.844 9.972 c 8.22 -10.176 16.291 -23.622 18.569 -38.973 c 3.1 -0.158 6.029 -0.959 8.676 -2.251 L 355.071 211.785 z M 165.754 236.319 c -6.27 -6.679 -9.404 -15.392 -8.826 -24.534 l 0.425 -6.717 c 2.647 1.292 5.576 2.092 8.676 2.251 c 2.277 15.35 10.349 28.796 18.569 38.973 C 177.406 245.188 170.845 241.743 165.754 236.319 z M 264.148 398.762 l -0.938 1.853 c -0.133 0.263 -0.289 0.507 -0.444 0.749 c -0.05 0.077 -0.09 0.163 -0.141 0.238 c -0.094 0.137 -0.205 0.255 -0.306 0.385 c -0.359 0.459 -0.749 0.887 -1.188 1.25 c -0.092 0.076 -0.196 0.137 -0.291 0.209 c -1.359 1.022 -3.024 1.601 -4.841 1.601 c -3.11 0 -5.806 -1.657 -7.211 -4.431 l -31.048 -61.343 h 76.52 L 264.148 398.762 z M 301.828 324.32 h -91.657 l -5.775 -11.41 c 7.045 -5.893 11.796 -15.514 11.796 -25.104 v -12.9 c 9.787 6.294 22.034 11.176 39.725 11.374 c 0.028 0 0.055 0 0.083 0 s 0.055 0 0.083 0 c 17.691 -0.198 29.938 -5.08 39.725 -11.373 v 12.9 c 0 9.591 4.75 19.211 11.796 25.104 L 301.828 324.32 z M 301.763 251.339 c -13.825 11.906 -24.484 19.731 -45.763 19.988 c -21.278 -0.257 -31.937 -8.083 -45.763 -19.988 c -18.354 -15.803 -29.524 -35.103 -29.879 -51.628 c -0.087 -4.065 -3.408 -7.316 -7.474 -7.316 h -5.691 c -4.175 0 -7.571 -3.396 -7.571 -7.571 v -16.675 c 0 -0.349 0.032 -0.689 0.078 -1.026 c 0.021 -0.114 0.037 -0.229 0.053 -0.344 c 0.647 -3.522 3.734 -6.201 7.441 -6.201 h 5.668 c 4.129 0 7.476 -3.347 7.476 -7.476 v -9.271 c 0.448 -25.305 21.986 -37.13 28.807 -38.965 c 21.925 22.366 48.871 42.705 122.63 49.527 c 0.611 3.513 3.676 6.185 7.365 6.185 h 5.668 c 3.706 0 6.793 2.679 7.441 6.201 c 0.016 0.116 0.032 0.231 0.053 0.344 c 0.046 0.336 0.078 0.677 0.078 1.026 v 16.675 c 0 4.174 -3.396 7.571 -7.571 7.571 h -5.691 c -4.067 0 -7.387 3.25 -7.474 7.316 C 331.287 216.235 320.117 235.535 301.763 251.339 z" stroke-linecap="round" />
</g>
</g>
<g transform="matrix(0.92 0 0 0.92 122.59 340.08)" style="" id="Copy__119129165821377800"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >06/07</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 484.01 173.49)" style="" id="Copy__119129170351818195"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-15.91" y="-6.78" width="31.82" height="13.56"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-15.91" y="3.77" >MRD</tspan></text>
</g>
<g transform="matrix(0.92 0 0 0.92 485.49 189.58)" style="" id="Copy__11912917053597822"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >06/07</tspan></text>
</g>
<g transform="matrix(0.92 0 0 0.92 549.97 270.18)" style="" id="Copy__11912917124378324"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >06/07</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 550.28 256.33)" style="" id="Copy__11912917110368474"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-34.49" y="-6.78" width="68.99" height="13.56"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-34.49" y="3.77" >Receptionist</tspan></text>
</g>
<g transform="matrix(0.92 0 0 0.92 483.35 270.18)" style="" id="Copy__119129171313708539"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >06/07</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 483.15 256.33)" style="" id="Copy__119129171313888698"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-25.84" y="-6.78" width="51.69" height="13.56"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-25.84" y="3.77" >Pati.Care</tspan></text>
</g>
<g transform="matrix(0.72 0 0 0.72 180.13 368.18)" style="" id="Copy__119129173297238745"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-36.34" y="-9.04" width="72.68" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-36.34" y="5.03" >Sweepers</tspan></text>
</g>
<g transform="matrix(0.9 0 0 0.9 180.13 382.66)" style="" id="Copy__119129173297388864"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >02/02</tspan></text>
</g>
<g transform="matrix(0.72 0 0 0.72 116.04 368.18)" style="" id="Copy__119129173554918966"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-36.34" y="-9.04" width="72.68" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-36.34" y="5.03" >Attenders</tspan></text>
</g>
<g transform="matrix(0.9 0 0 0.9 122.94 382.66)" style="" id="Copy__119129173555069026"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >02/02</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 178.93 148.5)" style="" id="Copy__119129174282129119"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-10.46" y="-6.78" width="20.91" height="13.56"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-10.46" y="3.77" >IT</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 176.62 164.22)" style="" id="Copy__119129174282269261"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 180.13 265.47)" style="" id="Copy__1191291750199356"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-31" y="-6.78" width="62.01" height="13.56"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="12" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-31" y="3.77" >Electrician</tspan></text>
</g>
<g transform="matrix(1.02 0 0 1.02 180.13 280.37)" style="" id="Copy__1191291750369420"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-21.02" y="-9.04" width="42.05" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-21.02" y="5.03" >12/</tspan><tspan x="2.57" y="5.03" style="font-size: 13px; ">15</tspan></text>
</g>
<g transform="matrix(0.67 0 0 0.67 384.83 158.32)" style="" id="Copy__119129175453519621"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-43.08" y="-9.04" width="86.15" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_2" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-43.08" y="5.03" >PRINCIPAL</tspan></text>
</g>
<g transform="matrix(0.81 0 0 0.81 381.41 184.47)" id="circle__119129176252699681"  >
<circle style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(34,215,146); fill-rule: nonzero; opacity: 1;"  cx="0" cy="0" r="8" />
</g>
</svg>                        
<div class="tv_title1">Staff Strength</div> 
                            <div class="tv_title2"> </div>  
                            <div class="tv_text1">'.str_pad($total_staff, 2, "0", STR_PAD_LEFT).'</div> 
                             </div> 
                            </div>

 </li>'; 


			break;



////////////////////////////////////////Staff Leave//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "17":

			$total_request=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM att_leave_request WHERE del=1 AND DATE(created_dt)="'.$cdate.'" '));


$output.='
                            <li  data-index="gslider-'.$widget_case.'"  '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'"> 
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  --> 
                            <div class="tv_title1">Staff Leave Request</div> 
                            <div class="tv_title2">'.date('d F Y',strtotime($cdate)).'</div>  
                            <div class="tv_text1">'.($total_request+0).'</div> 
                             </div> 
                            </div> </li>'; 
    
 

			break;



////////////////////////////////////////Staff Permission//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "18":

			 $total_request=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM att_permission_request WHERE del=1 AND DATE(created_dt)="'.$cdate.'" '));

$output.='
                            <li  data-index="gslider-'.$widget_case.'"  '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'">  
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
                            <div class="tv_title1">Staff Permission Request</div> 
                            <div class="tv_title2">'.date('d F Y',strtotime($cdate)).'</div>  
                            <div class="tv_text1">'.($total_request+0).'</div> 
                             </div> 
                            </div> </li>'; 
    
 

			break;



////////////////////////////////////////Student Attendance//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "4":

			$period_day=date('l',strtotime($cdate));
$ctime=date('Y-m-d H:i:s');
$academic_year_array=$academic_year_ref;
$tbl_name='punchtimedetails_'.date('Y',strtotime($cdate)).ceil(date('m',strtotime($cdate))/4);

$sql_atime=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT log_timestamp FROM log_tb WHERE log_page='cron' AND log_operation='Sync' ORDER BY log_timestamp DESC LIMIT 0,1"));
$last_atime='';
if($sql_atime[0] && $sql_atime[0]!='0000-00-00 00:00:00')
$last_atime=date('d-m-Y h:i a',strtotime($sql_atime[0]));


$period_day_string=' AND (p_days="'.$period_day.'" OR p_days LIKE "'.$period_day.',%" OR p_days LIKE "%,'.$period_day.'" OR p_days LIKE "%,'.$period_day.',%")'; 
$sql_period=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT DISTINCT(period_no), course_name, academic_year, academic_type, from_time, to_time FROM  period_set_up WHERE del!=0 AND period_no!="Break" '.$period_day_string.' ORDER BY  period_no+0 ASC');
$session_details=array();
$period_details=array();
while(($row_period=mysqli_fetch_array($sql_period))!=false)
{
    $period_no=$row_period[0];
    $course_name=$row_period[1];
    $academic_year=$row_period[2];
    $academic_type=strtolower($row_period[3]);
    $from_time=$row_period[4];
    $to_time=$row_period[5]; 
    $session_details[$course_name][$academic_year][$academic_type][$period_no]['from']=$from_time;
    $session_details[$course_name][$academic_year][$academic_type][$period_no]['to']=$to_time;
    $period_details[$period_no]=$period_no;
}
$total_present_details=array(); 
$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id, machine_id, room_name from  rooms_tb where del=1");
$machine_array=array();
$room_array=array();
while(($row_room=mysqli_fetch_array($sql_query))!=false)
{
    $room_id=$row_room[0];
    $machine_id=$row_room[1];
    $room_name=$row_room[2];
    $machine_array_string='';
    if($room_id && $machine_id)
    {
        $machine_id_list=explode(',',$machine_id);
        foreach($machine_id_list as $mid)
        {
            $mid=trim($mid);
            if($mid)
                $machine_array_string.=" flag='$mid' OR";
        }
    }
    if($room_id && $room_name)
    {
        $machine_id_list=explode(',',$room_name);
        foreach($machine_id_list as $mid)
        {
            $mid=trim($mid);
            if($mid)
                $machine_array_string.=" flag='$mid' OR";
        }
    }
    if($machine_array_string)
    {
        $machine_array_string=" AND ( ".substr($machine_array_string,0,-2)." )";
        $machine_array[$room_id]=$machine_array_string;
    }

}

$sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial, C.name FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN staff_dept_master AS C ON B.department=C.id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>'$cdate') AND B.del=1 AND C.del=1  ORDER BY A.staff_id ASC";
$result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_staff);
while(($row_staff=mysqli_fetch_array($result_staff))!=false)
{
  $st_id=$row_staff['id'];
  $staff_id=$row_staff['staff_id'];
  $name_title=$row_staff['staff_title'];
  $staff_name=$row_staff['staff_name'];
  $staff_initial=$row_staff['staff_initial'];
  $staff_desig=$row_staff['name'];
  $st_label=stripslashes(trim(($name_title?$name_title.'. ':'').$staff_initial.' '.$staff_name));
  $staff_list_array[$st_id]='<strong>'.$st_label.'</strong>'.($staff_desig?'<br>'.$staff_desig:'');
}


$sql_cat='SELECT * FROM basic_setup_stuatt WHERE id="1" ';
$late_permission = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_cat));

$l_permission_time=t_to_m($late_permission['permission_time']);
$l_late_time=t_to_m($late_permission['late_time']);
$l_sat_time=$late_permission['sat_time'];
$pg_late_permission=array();
$pg_authetication_str=pgAuthentication('department'); 
$student_authetication_str=studAuthentication('B.department');

$year_label_array=array('I','II','III','IV','V','VI','VII','VIII');
$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1   ORDER BY degree_name ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section); 
$pg_attendance_details=array(); 
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
    $c_id=$row_section['id'];
    $ref_course_name=$row_section['course_name'];
    $full_part_time=$row_section['full_part_time'];
    $degree_name=$row_section['degree_name'];
    $degree_short_name=$row_section['degree_short_name'];
    $department_name=$row_section['department_name'];
    $department_short_name=$row_section['department_short_name'];
    $year_of_start=$row_section['year_of_start'];
    $course_duration=$row_section['course_duration'];
    $semester_per_year=$row_section['semester_per_year'];
    $c_department=$row_section['course_department'];
    $degree_name=stripslashes($degree_name);
    $course_duration=stripslashes($course_duration);
    $department_name=stripslashes($department_name);
    $full_part_time=stripslashes($full_part_time);  
    $academic_year_ref=$academic_year_array[$ref_course_name]['regular'];
    if($ref_course_name=='U.G'){
        $course_duration=$course_duration-1;
        foreach($academic_year_array[$ref_course_name] as $abatch => $academic_year_ref){  
            for($cx=1;$cx<=$course_duration;$cx++)
            {
                $reg_no_list=array();
                $reg_no_count=array();
                $f_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT count(A.id), GROUP_CONCAT( A.register_no SEPARATOR ',') FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$c_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate')  AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$cx' AND B.academic_batch='$abatch' "));
                $stu_count=$f_result_stu[0];
                $student_regno=$f_result_stu[1];
                if($student_regno)
                {
                    $student_regno_list=explode(',',$student_regno);
                    $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
                    if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
                        $reg_no_list['all']=" AND (tktno='$reg_no_tmp') ";
                    $reg_no_count['all']=sizeof($student_regno_list);
                }
                $sql_batch='SELECT * FROM basic_subject_batch_tb WHERE course_id="'.$c_id.'" AND academic_year="'.$academic_year_ref.'" AND current_year="'.$cx.'" AND academic_type="'.$abatch.'" AND del=1';
                $result_batch=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_batch);
                while(($row_batch=mysqli_fetch_array($result_batch))!=false)
                {
                    $roll_no=$row_batch['roll_no'];
                    $batch_no=$row_batch['batch_no'];
                    if($roll_no)
                    {
                        $student_regno_list=explode(',',$roll_no);
                        $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
                        if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
                            $reg_no_list[$batch_no]=" AND (tktno='$reg_no_tmp') ";
                        $reg_no_count[$batch_no]=sizeof($student_regno_list);
                    }
                } 
                if($student_authetication_str=='')
                    $class_attendance_details[$abatch][$cx]['total']=$stu_count;
                $allocated_periods=array();
                foreach($period_details as $period)
                {
                    $sql_tsub="SELECT A.id, A.subject_id, A.batch_no, A.staff_id, B.room_no, B.subject_id, B.subject_name, B.s_batch, B.subject_category, B.department FROM timetable_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.subject_id=B.id WHERE A.del=1 AND A.course_id='$c_id' AND A.academic_year='$academic_year_ref' AND A.current_year='$cx' AND A.academic_type='$abatch' AND A.t_day='$period_day' AND A.period='$period' AND (A.from_date<='$cdate' AND (A.to_date>='$cdate' OR A.to_date='0000-00-00' )) AND A.academic_type='$abatch' AND B.del=1 $student_authetication_str ORDER BY A.id ASC";
                    $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_tsub);
                    $total_attended='-';
                    $total_stu_count='0';
                    $current_period=0;
                    $staff_id_tmp='';
                    $stf_allocate_name='';
                    if(mysqli_num_rows($result_tsub)>0)
                    {
                        $total_attended=0;
                        while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
                        {
                            $tt_id=$row_tt[0];
                            $tt_subid=$row_tt[1];
                            $tt_batch_temp=$row_tt[2];
                            $tt_staff_id=$row_tt[3];
                            $tt_room_no=$row_tt[4];
                            $tt_subject_id=$row_tt[5];
                            $tt_subject_name=$row_tt[6];
                            $tt_subject_batch=$row_tt[7];
                            $staff_id_tmp.=$tt_staff_id.',';
                            $from_time=$cdate.' '.$session_details[$ref_course_name][$cx][$abatch][$period]['from'];
                            $to_time=$cdate.' '.$session_details[$ref_course_name][$cx][$abatch][$period]['to'];
                            if(strtotime($from_time)<=strtotime($ctime) && strtotime($to_time)>=strtotime($ctime))
                            $current_period=1;
                            $from_time=date('Y-m-d H:i:s',strtotime($from_time." -10 minutes"));
                            $tt_batch_no_list=explode(',',$tt_batch_temp);
                            foreach($tt_batch_no_list as $tt_batch_no){
                                $reg_search_str=$reg_no_list['all'];
                                if($tt_subject_batch==1)
                                {  
                                    $reg_search_str=$reg_no_list[$tt_batch_no];
                                    $total_stu_count+=$reg_no_count[$tt_batch_no];
                                }
                                else
                                {
                                    $total_stu_count=$reg_no_count['all'];
                                }
                                $machine_id=$machine_array[$tt_room_no];
                                if(in_array($reg_search_str,$allocated_periods[$period])==false)
                                {
                                    $allocated_periods[$period][]=$reg_search_str;
                                    if($machine_id)
                                        $total_attended+=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(tktno)  FROM $tbl_name WHERE date(p_date)='$cdate' AND p_date>='$from_time' AND p_date<='$to_time' $machine_id $reg_search_str "));
                                } 
                            }
                        }
                    $staff_id_list=explode(',',$staff_id_tmp);
                    if(sizeof($staff_id_list)>0){
                     $staff_id_list=array_unique($staff_id_list);
                      
                     foreach($staff_id_list as $stfid){
                         $stfid=$staff_list_array[trim($stfid)];
                         if($stfid)
                         $stf_allocate_name.=$stfid.'<br>';
                     }    
                        
                        
                     
                    }
                    }
                    if($current_period==1)
                        $class_attendance_details[$abatch][$cx]['cperiod']=$period;
                    
                    
                    $class_attendance_details[$abatch][$cx]['staff'][$period]=$stf_allocate_name;
                    if($total_attended=='-')
                        $class_attendance_details[$abatch][$cx]['period'][$period]=$total_attended;
                    else
                    {
                        if($student_authetication_str)
                        {
                            if($total_stu_count>$reg_no_count['all'])
                                $total_stu_count=$reg_no_count['all'];
                            $total_stu_count='<small> /'.$total_stu_count.'<small>';
                        }
                        else
                            $total_stu_count='';
                        $class_attendance_details[$abatch][$cx]['period'][$period]=$total_attended.$total_stu_count;
                    }
                } 
            }
        }
    }
    else if($ref_course_name=='P.G' && $c_department){ 
        if($pg_authetication_str[0]=='' || in_array($c_department,$pg_authetication_str[1])==true){
            for($cx=1;$cx<=$course_duration;$cx++){
                $reg_no_list=array();
                $reg_no_count=array();
                $f_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT count(A.id), GROUP_CONCAT( A.register_no SEPARATOR ',') FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$c_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate')  AND B.del=1 AND B.academic_year='$academic_year_ref' AND B.current_year='$cx' "));
                $stu_count=$f_result_stu[0];
                $student_regno=$f_result_stu[1];
                $student_regno_list=array();
                if($student_regno)
                {
                    $student_regno_list=explode(',',$student_regno);
                    $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
                    if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
                        $reg_no_list['all']=" AND (tktno='$reg_no_tmp') ";
                    $reg_no_count['all']=sizeof($student_regno_list);
                }
                $sql_hr=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT from_time, to_time, room_no  FROM student_pgatt_time WHERE del=1  AND  course_id='$c_id' AND  academic_year='$academic_year_ref' AND  current_year='$cx' AND  academic_type='regular' AND  days='$period_day' AND  from_date<='$cdate' AND to_date>='$cdate' GROUP BY att_group ORDER BY att_group ASC");
                if(mysqli_num_rows($sql_hr)>0)
                { 
                    $row_hr=mysqli_fetch_array($sql_hr);
                    $from_time=$row_hr[0];
                    $to_time=$row_hr[1];
                    $att_room_no=$row_hr[2];
                    $machine_id=$machine_array[$att_room_no]; 
                    $student_regno=$reg_no_list['all'];
                    if($student_regno && $machine_id)
                    {
                        $from_time=$cdate.' '.$from_time;
                        $to_time=$cdate.' '.$to_time;
                        $f_present_time=strtotime($from_time);
                        $f_late_time=strtotime($from_time." +".$l_late_time." minutes");
                        $f_permission_time=strtotime($from_time." +".$l_permission_time." minutes");
                        $t_present_time=strtotime($to_time);
                        $t_late_time=strtotime($to_time." -".$l_late_time." minutes");
                        $t_permission_time=strtotime($to_time." -".$l_permission_time." minutes");
                        $pg_in_from=date('Y-m-d H:i:s',$f_permission_time);
                        $pg_in_to=date('Y-m-d H:i:s',$t_permission_time);
                        $pg_in=0;
                        $pg_out=0; 
                        $fill_reg_no=array();
                        $pg_lp=array();
                        $present_list=array();
                        $intern_in_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(tktno),p_date  FROM $tbl_name WHERE DATE(p_date)='$cdate' AND p_date<='$pg_in_from' $machine_id $student_regno ORDER BY p_date ASC");
                        while(($irow=mysqli_fetch_array($intern_in_sql))!=false)
                        {
                            $tktno=$irow[0];
                            $tdate=strtotime($irow[1]);
                            if(in_array($tktno,$fill_reg_no['m'])==false){
                                $pg_in++;
                                $fill_reg_no['m'][]=$tktno;
                                if($tdate<=$f_present_time){
                                    $present_list['m'][]=$tktno;
                                    $pg_lp['mp']++;
                                }
                                else if($tdate<=$f_late_time){
                                    $present_list['m'][]=$tktno;
                                    $pg_lp['mla']++;
                                }
                                else if($tdate<=$f_permission_time){
                                    $present_list['m'][]=$tktno;
                                    $pg_lp['mpe']++;
                                }
                            }
                        }
                        $allow_oatt=0;
                        if(strtotime($ctime)>=strtotime($pg_in_to)){
                        $allow_oatt=1;  
                        
                        $intern_out_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(tktno),p_date  FROM $tbl_name WHERE  DATE(p_date)='$cdate' AND p_date>='$pg_in_to' $machine_id $student_regno ORDER BY p_date ASC");
                        while(($irow=mysqli_fetch_array($intern_out_sql))!=false)
                        {
                            $tktno=$irow[0];
                            $tdate=strtotime($irow[1]);
                            if(in_array($tktno,$fill_reg_no['e'])==false){
                                $fill_reg_no['e'][]=$tktno;
                                $pg_out++;
                                if($tdate>=$t_present_time){
                                    $present_list['e'][]=$tktno;
                                    $pg_lp['ep']++;
                                }
                                else if($tdate>=$t_late_time){
                                    $present_list['e'][]=$tktno;
                                    $pg_lp['ela']++;
                                }
                                else if($tdate>=$t_permission_time){
                                    $present_list['e'][]=$tktno;
                                    $pg_lp['epe']++;
                                }
                            }
                        }  
                        } 
                        
                        $pg_tot=sizeof($student_regno_list)+0;
                        $pg_attendance_details[$cx]['total']+=$pg_tot;
                        $pg_attendance_details[$cx]['in']+=$pg_in;
                        $pg_attendance_details[$cx]['out']+=$pg_out;
                        foreach($student_regno_list as $regno){
                            if(in_array($regno,$present_list['m'])==false){
                                $pg_attendance_details[$cx]['m'].=" register_no='$regno' OR";
                            }
                            if(in_array($regno,$present_list['e'])==false && $allow_oatt==1){
                                $pg_attendance_details[$cx]['e'].=" register_no='$regno' OR";
                            } 
                        }
                        /* 
$pg_late_permission['tot']+=$pg_tot;
$pg_late_permission['in']+=$pg_in;
$pg_late_permission['out']+=$pg_out;


$total_pg_lp['mla']+=$pg_lp['mla'];
$total_pg_lp['mpe']+=$pg_lp['mpe'];
$total_pg_lp['mab']+=($pg_tot-$pg_in); 

$total_pg_lp['ela']+=$pg_lp['ela'];
$total_pg_lp['epe']+=$pg_lp['epe'];
$total_pg_lp['eab']+=($pg_tot-$pg_out);  */  
                    } 
                } 
            }
        }
    }
}


//////////////////////////Internship Details/////////////////////////////// 
$intern_search_str=internAuthentication('department'); 
$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  internship_timetable WHERE del=1 AND  from_date<="'.$cdate.'" AND to_date>="'.$cdate.'" '.$intern_search_str.' ORDER BY academic_year ASC');
$total_intern_student=0;
$total_intern_in=0;
$total_intern_out=0;
$total_intern_lp=array();
$intern_attendance_details='';
$total_intern=array();
$fill_reg_no=array();
$present_list=array();
$absent_list=array();
while(($row_query=mysqli_fetch_array($sql_query))!=false)
{
    $i_course_id=$row_query['course_id'];
    $i_academic_year=$row_query['academic_year'];
    $i_current_year=$row_query['current_year'];
    $i_academic_type=$row_query['academic_type'];
    $i_batch_no=$row_query['batch_no'];
    $i_department=$row_query['department'];
    $i_from_time=$row_query['from_time'];
    $i_to_time=$row_query['to_time'];
    $i_room_no=$row_query['room_no'];
    if(strtolower(date('l',strtotime($cdate)))=='saturday')
        $i_to_time=$l_sat_time;
    $machine_id=$machine_array[$i_room_no];
    $sql_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT roll_no FROM  basic_subject_batch_tb WHERE del=1 AND  course_id="'.$i_course_id.'" AND academic_year="'.$i_academic_year.'" AND current_year="'.$i_current_year.'" AND academic_type="'.$i_academic_type.'" AND batch_no="'.$i_batch_no.'"'));
    $student_regno=$sql_stu[0]; 
    if($student_regno && $machine_id)
    {
        $i_ftime=$cdate.' '.$i_from_time;
        $i_ttime=$cdate.' '.$i_to_time;
        $f_present_time=strtotime($i_ftime);
        $f_late_time=strtotime($i_ftime." +".$l_late_time." minutes");
        $f_permission_time=strtotime($i_ftime." +".$l_permission_time." minutes");
        $t_present_time=strtotime($i_ttime);
        $t_late_time=strtotime($i_ttime." -".$l_late_time." minutes");
        $t_permission_time=strtotime($i_ttime." -".$l_permission_time." minutes");
        $intern_in_from=date('Y-m-d H:i:s',$f_permission_time);
        $intern_in_to=date('Y-m-d H:i:s',$t_permission_time);
        $student_regno_list=explode(',',$student_regno);
        $reg_no_tmp=implode("' OR tktno='",$student_regno_list);
        if(trim(str_replace("' OR tktno='",'',$reg_no_tmp)))
            $reg_no_list=" AND (tktno='$reg_no_tmp') ";
        $reg_no_list1=str_replace("tktno='", "B.register_no='",$reg_no_list);
        $in_tot=sizeof($student_regno_list)+0;
        $intern_in=0;
        $intern_out=0;
        $intern_lp=array();
        $intern_in_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(tktno),p_date  FROM $tbl_name WHERE DATE(p_date)='$cdate' AND p_date<='$intern_in_from' $machine_id $reg_no_list ORDER BY p_date ASC");
        while(($irow=mysqli_fetch_array($intern_in_sql))!=false)
        {
            $tktno=$irow[0];
            $tdate=strtotime($irow[1]);
            if(in_array($tktno,$fill_reg_no['m'])==false){
                $intern_in++;
                $fill_reg_no['m'][]=$tktno;
                if($tdate<=$f_present_time){
                    $present_list['m'][]=$tktno;
                    $intern_lp['mp']++;
                }
                else if($tdate<=$f_late_time){
                    $present_list['m'][]=$tktno;
                    $intern_lp['mla']++;
                }
                else if($tdate<=$f_permission_time){
                    $present_list['m'][]=$tktno;
                    $intern_lp['mpe']++;
                }
            }
        }
        
        $allow_oatt=0;
        if(strtotime($ctime)>=strtotime($intern_in_to)){
        $allow_oatt=1; 
        $intern_out_sql=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(tktno),p_date  FROM $tbl_name WHERE  DATE(p_date)='$cdate' AND p_date>='$intern_in_to' $machine_id $reg_no_list ORDER BY p_date ASC");
 //echo $intern_in_to.'--'.$cdate.'<br>';
        while(($irow=mysqli_fetch_array($intern_out_sql))!=false)
        {
            $tktno=$irow[0];
            $tdate=strtotime($irow[1]);
            if(in_array($tktno,$fill_reg_no['e'])==false){
                $fill_reg_no['e'][]=$tktno;
                $intern_out++;
                if($tdate>=$t_present_time){
                    $present_list['e'][]=$tktno;
                    $intern_lp['ep']++;
                }
                else if($tdate>=$t_late_time){
                    $present_list['e'][]=$tktno;
                    $intern_lp['ela']++;
                }
                else if($tdate>=$t_permission_time){
                    $present_list['e'][]=$tktno;
                    $intern_lp['epe']++;
                }
            }
        }
        }
        
        $total_intern_student+=$in_tot;
        $total_intern_in+=$intern_in;
        $total_intern_out+=$intern_out;
        foreach($student_regno_list as $regno){
            if(in_array($regno,$present_list['m'])==false){
                $absent_list['m'].=" register_no='$regno' OR";
            }
            if(in_array($regno,$present_list['e'])==false && $allow_oatt==1){
                $absent_list['e'].=" register_no='$regno' OR";
            } 
        }
            
        /*$total_intern_lp['mla']+=$intern_lp['mla'];
        $total_intern_lp['mpe']+=$intern_lp['mpe'];
        $total_intern_lp['mab']+=($in_tot-$intern_in);
        $total_intern_lp['m_l_ap']+=$intern_lp['m_l_ap'];
        $total_intern_lp['m_l_apr']+=$intern_lp['m_l_apr'];

        $total_intern_lp['ela']+=$intern_lp['ela'];
        $total_intern_lp['epe']+=$intern_lp['epe'];
        $total_intern_lp['eab']+=($in_tot-$intern_out);
        $total_intern_lp['e_l_ap']+=$intern_lp['e_l_ap'];
        $total_intern_lp['e_l_apr']+=$intern_lp['e_l_apr'];*/
    }
}
$i_total_mpunch=array();
if($absent_list['m']){
   $srch_str=" AND (".substr($absent_list['m'],0,-2).") ";    
   $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT register_no, student_name, student_initial  FROM student_profile_tb WHERE del=1 $srch_str ORDER BY academic_year DESC, register_no ASC"); 
 
   while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
   {
       $reg_no=$row_stu[0];
       $i_total_mpunch['m'][$reg_no]=stripslashes(trim($row_stu[1].' '.$row_stu[2]));
   }  
}
if($absent_list['e']){
   $srch_str=" AND (".substr($absent_list['e'],0,-2).") ";    
   $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT register_no, student_name, student_initial  FROM student_profile_tb WHERE del=1 $srch_str ORDER BY academic_year DESC, register_no ASC"); 
   while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
   {
       $reg_no=$row_stu[0];
       $i_total_mpunch['e'][$reg_no]=stripslashes(trim($row_stu[1].' '.$row_stu[2]));
   }  
}




$output='
    <li data-index="gslider-'.$widget_case.'-intern"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'
    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >

<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" xml:space="preserve" viewBox="0 0 960 550"  >
<desc>Created with Scale Draw 2.2.3</desc>
<defs>
</defs>
<path id="square__20188231918575749265761" d="M 0 0 L 1014 0 L 1014 616 L 0 616 L 0 0 Z" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: url(#SVGID_1); fill-rule: nonzero; opacity: 1;" transform="translate(499.53 296.5) translate(-507, -308) " stroke-linecap="round" />
<g id="itext__2018820105843651426823" transform="translate(70 105) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-23.01" y="-9.04" width="46.02" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-23.01" y="5.03" style="white-space: pre; ">Date : '.date('d-m-Y',strtotime($cdate)).'</tspan></text>
	</g>
	<g id="Copy__20188201058341352722662" transform="translate(103 130) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-49.24" y="-9.04" width="98.48" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="11" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(153,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-49.24" y="5.03" style="white-space: pre; ">Last Update : '.$last_atime.'</tspan></text>
	</g>
	<g id="itext__2018820105925633325595" transform="translate(68.79 281.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-9.25" y="-9.04" width="18.51" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-9.25" y="5.03" >IN</tspan></text>
	</g>
	<g id="Copy__20188201059143774365082" transform="translate(130 254.26) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.$total_intern_in.'</tspan></text>
	</g>
	<g id="Copy__2018820110149776490243" transform="translate(299.52 282.59)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-16.95" y="-9.04" width="33.91" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-16.95" y="5.03" >OUT</tspan></text>
	</g>
	<g id="Copy__2018820110149807728948" transform="translate(371 255.26) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.$total_intern_out.'</tspan></text>
	</g>
	<g id="itext__2018820110482067547708" transform="translate(224.99 353.87) scale(2.5 2.5)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.66" y="-9.04" width="45.33" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.66" y="5.03" style="white-space: pre; ">Out of '.$total_intern_student.'</tspan></text>
	</g>
    <g id="itext__201882011247868706369" transform="translate(630.14 150.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="20" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(53,28,117); fill-rule: nonzero; opacity: 1; white-space: pre;" >
'.(sizeof($i_total_mpunch['m'])>0?'<tspan x="-109.61" dy="42px" >Forenoon Absent:</tspan><tspan x="-95.61" dy="32px" >'.implode('</tspan><tspan x="-95.61" dy="28px" >',$i_total_mpunch['m']).'</tspan>':'').'</text>
	</g>
    
	<g id="itext__2018820112478687063691" transform="translate(858.14 150.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="20" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(53,28,117); fill-rule: nonzero; opacity: 1; white-space: pre;" >
'.(sizeof($i_total_mpunch['e'])>0?'<tspan x="-109.61" dy="42px" >Afternoon Absent:</tspan><tspan x="-95.61" dy="32px" >'.implode('</tspan><tspan x="-95.61" dy="28px" >',$i_total_mpunch['e']).'</tspan>':'').'</text>
	</g>
    
    
	<g id="itext__20188201759325399863244" transform="translate(236 62.57)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-197.82" y="-31.07" width="395.63" height="62.15"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="55" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-197.82" y="17.28" >Internship Attendance</tspan></text>
	</g>
</svg>
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  
    <div class="tv_title1">Internship  Attendance</div>  
    <div class="tv_title2">'.date('d-m-Y',strtotime($cdate)).'</div> 
    <div >
      <table>
        <tr><td class="tv_text1" width="200">Total</td><td class="tv_text1" width="200">In</td><td class="tv_text1" width="200">Out</td></tr>
        <tr><td class="tv_text2">'.$total_intern_student.'</td><td class="tv_text2">'.$total_intern_in.'</td><td class="tv_text2">'.$total_intern_out.'</td></tr> 
      </table> 
     </div> 
     </div> -->
    </div> </li>'; 

 

if(sizeof($pg_attendance_details)>0){
    ksort($pg_attendance_details);
    foreach($pg_attendance_details as $cyear => $adata){
        
$pg_total_mpunch=array();
if($adata['m']){
   $srch_str=" AND (".substr($adata['m'],0,-2).") ";    
   $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT register_no, student_name, student_initial  FROM student_profile_tb WHERE del=1 $srch_str ORDER BY academic_year DESC, register_no ASC"); 
 
   while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
   {
       $reg_no=$row_stu[0];
       $pg_total_mpunch['m'][$reg_no]=stripslashes(trim($row_stu[1].' '.$row_stu[2]));
   }  
}
if($adata['e']){
   $srch_str=" AND (".substr($adata['e'],0,-2).") ";    
   $f_result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT register_no, student_name, student_initial  FROM student_profile_tb WHERE del=1 $srch_str ORDER BY academic_year DESC, register_no ASC"); 
   while(($row_stu=mysqli_fetch_array($f_result_stu))!=false)
   {
       $reg_no=$row_stu[0];
       $pg_total_mpunch['e'][$reg_no]=stripslashes(trim($row_stu[1].' '.$row_stu[2]));
   }  
}
        
$output.='
    <li data-index="gslider-'.$widget_case.'-pg'.$cyear.'"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'
    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" xml:space="preserve" viewBox="0 0 960 550"  >
<desc>Created with Scale Draw 2.2.3</desc>
<defs>
</defs>
<path id="square__20188231918575749265761" d="M 0 0 L 1014 0 L 1014 616 L 0 616 L 0 0 Z" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: url(#SVGID_1); fill-rule: nonzero; opacity: 1;" transform="translate(499.53 296.5) translate(-507, -308) " stroke-linecap="round" />
<g id="itext__2018820105843651426823" transform="translate(70 105) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-23.01" y="-9.04" width="46.02" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-23.01" y="5.03" style="white-space: pre; ">Date : '.date('d-m-Y',strtotime($cdate)).'</tspan></text>
	</g>
	<g id="Copy__20188201058341352722662" transform="translate(103 130) scale(1.25 1.25)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-49.24" y="-9.04" width="98.48" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="11" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(153,0,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-49.24" y="5.03" style="white-space: pre; ">Last Update : '.$last_atime.'</tspan></text>
	</g>
	<g id="itext__2018820105925633325595" transform="translate(68.79 281.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-9.25" y="-9.04" width="18.51" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-9.25" y="5.03" >IN</tspan></text>
	</g>
	<g id="Copy__20188201059143774365082" transform="translate(130 254.26) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.$adata['in'].'</tspan></text>
	</g>
	<g id="Copy__2018820110149776490243" transform="translate(299.52 282.59)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-16.95" y="-9.04" width="33.91" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-16.95" y="5.03" >OUT</tspan></text>
	</g>
	<g id="Copy__2018820110149807728948" transform="translate(371 255.26) scale(6.58 6.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-8" y="-9.04" width="16" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-8" y="5.03" >'.$adata['out'].'</tspan></text>
	</g>
	<g id="itext__2018820110482067547708" transform="translate(224.99 353.87) scale(2.5 2.5)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.66" y="-9.04" width="45.33" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(239,239,239); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.66" y="5.03" style="white-space: pre; ">Out of '.$adata['total'].'</tspan></text>
	</g>
    <g id="itext__201882011247868706369" transform="translate(630.14 150.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="20" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(53,28,117); fill-rule: nonzero; opacity: 1; white-space: pre;" >
'.(sizeof($pg_total_mpunch['m'])>0?'<tspan x="-109.61" dy="42px" >Forenoon Absent:</tspan><tspan x="-95.61" dy="32px" >'.implode('</tspan><tspan x="-95.61" dy="28px" >',$pg_total_mpunch['m']).'</tspan>':'').'</text>
	</g>
    
	<g id="itext__2018820112478687063691" transform="translate(858.14 150.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-109.61" y="-9.04" width="219.23" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="20" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(53,28,117); fill-rule: nonzero; opacity: 1; white-space: pre;" >
'.(sizeof($pg_total_mpunch['e'])>0?'<tspan x="-109.61" dy="42px" >Afternoon Absent:</tspan><tspan x="-95.61" dy="32px" >'.implode('</tspan><tspan x="-95.61" dy="28px" >',$pg_total_mpunch['e']).'</tspan>':'').'</text>
	</g>
    
    
	<g id="itext__20188201759325399863244" transform="translate(236 62.57)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-197.82" y="-31.07" width="395.63" height="62.15"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="55" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-197.82" y="17.28" >P.G  '.convertNYear($cyear, 'P.G').' Year  Attendance</tspan></text>
	</g>
</svg>
<!--  <div class="widget_container tv_con_'.$widget_case.'">  
    <div class="tv_title1">P.G  '.convertNYear($cyear, 'P.G').' Year  Attendance</div> 
    <div class="tv_title2">'.date('d-m-Y',strtotime($cdate)).'</div> 
    <div >
      <table>
        <tr><td class="tv_text1" width="200">Total</td><td class="tv_text1" width="200">In</td><td class="tv_text1" width="200">Out</td></tr>
        <tr><td class="tv_text2">'.$adata['total'].'</td><td class="tv_text2">'.$adata['in'].'</td><td class="tv_text2">'.$adata['out'].'</td></tr> 
      </table> 
     </div> 
     </div> -->
    </div> </li>'; 
        
    }
}
$atype_array=array('regular'=> 'Regular', 'additional' => 'Additional');
foreach($atype_array as $atype => $alabel){
if(sizeof($class_attendance_details[$atype])>0){
    ksort($class_attendance_details[$atype]);
    foreach($class_attendance_details[$atype] as $cyear => $adata){
    ksort($adata['period']);
    $prd_att=array();
     if($adata['total'])  {
         $prd_att['h']='<td class="tv_text1" width="200">Total</td>';
         $prd_att['b']='<td class="tv_text1" width="200">'.$adata['total'].'</td>';
         $prd_att['s']='<td class="tv_text1" width="200"> </td>';
     } 
    foreach($adata['period'] as $prd => $patt){
        
         $bgcolor='';
         if($adata['cperiod']==$prd)
         $bgcolor=' bgcolor="#ADFFBB"'; 
            
         $prd_att['h'].='<td class="tv_text1" valign="top" width="200"'.$bgcolor.'>'.$prd.' Period</td>';
         $prd_att['b'].='<td class="tv_text2" valign="top" '.$bgcolor.'>'.$patt.'</td>';
         $prd_att['s'].='<td class="tv_text1" valign="top" '.$bgcolor.'>'.$adata['staff'][$prd].'</td>';
    }    
    
$output.='
    <li data-index="gslider-'.$widget_case.'-ug-'.$atype.$cyear.'"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'
    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
  <div class="widget_container tv_con_'.$widget_case.'">  
    <div class="tv_title1">U.G  '.convertNYear($cyear, 'U.G').' Year  Attendance ('.$alabel.')</div> 
    <div class="tv_title2">'.date('d-m-Y',strtotime($cdate)).'</div>  
    <div >
      <table>
        <tr>'.$prd_att['h'].'</tr>
        <tr>'.$prd_att['b'].'</tr> 
        <tr>'.$prd_att['s'].'</tr> 
      </table> 
     </div> 
     </div> 
<!--
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" width="960" height="550" viewBox="0 0 960 550" xml:space="preserve">
<desc>Created with Scale Draw 2.2.3</desc>
<defs>
</defs>
<linearGradient id="SVGID_2" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="1014" y2="616">
<stop offset="0%" style="stop-color:rgb(255,110,127);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(191,233,255);stop-opacity: 1"/>
</linearGradient>
<path id="square__20188231918575749265761" d="M 0 0 L 1014 0 L 1014 616 L 0 616 L 0 0 Z" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: url(#SVGID_2); fill-rule: nonzero; opacity: 1;" transform="translate(488.82 293.5) scale(1 1) translate(-507, -308) " stroke-linecap="round" />
	<g id="itext__20188231527143711937474" transform="translate(324.13 79.36) scale(0.81 0.81)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-350.24" y="-40.68" width="700.49" height="81.36"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(164,194,244); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-350.24" y="22.62" style="font-family: \'arial\'; font-size: 72px; fill: rgb(145,5,143); ">Internship Attendance</tspan></text>
	</g>
	<g id="itext__20188231528565762566761" transform="translate(74.46 144.63)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-29.93" y="-14.12" width="59.85" height="28.25"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="25" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(116,27,71); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-29.93" y="7.85" >Date:</tspan></text>
	</g>
	<g id="Copy__20188231529222904959933" transform="translate(404.47 143.63)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-76.94" y="-14.12" width="153.88" height="28.25"></rect>
		<text xml:space="preserve" font-family="fonts_82" font-size="25" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(116,27,71); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-76.94" y="7.85" style="font-family: \'georgia\'; white-space: pre; ">Last Update : </tspan></text>
	</g>
	<g id="itext__20188272037299884367444" transform="translate(74.23 212.54) scale(1 1)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-24.43" y="-9.04" width="48.85" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-24.43" y="5.03" >Lecture</tspan></text>
	</g>
	<g id="itext__20188272038354796598332" transform="translate(104.82 289.58) scale(1 1)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-53.98" y="-18.08" width="107.96" height="36.16"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-53.98" y="-4.01" >Dr.Kirubhakaran</tspan><tspan x="-53.98" y="14.07" >Prostho</tspan></text>
	</g>
<line id="line__2018827204565758136213" x1="0" y1="-50" x2="0" y2="50" style="stroke: rgb(0,0,0); stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(145,5,143); fill-rule: nonzero; opacity: 1;" transform="translate(175.11 259)"/>
	<g id="Copy__20188272045475358599277" transform="translate(217.19 212.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-24.43" y="-9.04" width="48.85" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-24.43" y="5.03" >Lecture</tspan></text>
	</g>
	<g id="Copy__20188272045475369130711" transform="translate(226.84 243.88) scale(1.56 1.56)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.95" y="-9.04" width="45.89" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(7,55,99); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.95" y="5.03" >55/55</tspan></text>
	</g>
	<g id="Copy__201882720454753710377840" transform="translate(247.75 289.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-53.98" y="-18.08" width="107.96" height="36.16"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-53.98" y="-4.01" >Dr.Kirubhakaran</tspan><tspan x="-53.98" y="14.07" >Prostho</tspan></text>
	</g>
<line id="Copy__201882720454753811959778" x1="0" y1="-50" x2="0" y2="50" style="stroke: rgb(0,0,0); stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(145,5,143); fill-rule: nonzero; opacity: 1;" transform="translate(318.11 259)"/>
	<g id="Copy__2018827204624641272895" transform="translate(361.2 212.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-24.43" y="-9.04" width="48.85" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-24.43" y="5.03" >Lecture</tspan></text>
	</g>
	<g id="Copy__20188272046246513988716" transform="translate(370.84 243.88) scale(1.56 1.56)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.95" y="-9.04" width="45.89" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(7,55,99); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.95" y="5.03" >55/55</tspan></text>
	</g>
	<g id="Copy__2018827204624651470983" transform="translate(391.75 289.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-53.98" y="-18.08" width="107.96" height="36.16"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-53.98" y="-4.01" >Dr.Kirubhakaran</tspan><tspan x="-53.98" y="14.07" >Prostho</tspan></text>
	</g>
<line id="Copy__2018827204624671570247" x1="0" y1="-50" x2="0" y2="50" style="stroke: rgb(0,0,0); stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(145,5,143); fill-rule: nonzero; opacity: 1;" transform="translate(462.11 259)"/>
	<g id="Copy__201882720464817716220016" transform="translate(508.19 212.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-24.43" y="-9.04" width="48.85" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-24.43" y="5.03" >Lecture</tspan></text>
	</g>
	<g id="Copy__201882720464817917906264" transform="translate(517.84 243.88) scale(1.56 1.56)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.95" y="-9.04" width="45.89" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(7,55,99); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.95" y="5.03" >55/55</tspan></text>
	</g>
	<g id="Copy__201882720464818318228898" transform="translate(538.75 289.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-53.98" y="-18.08" width="107.96" height="36.16"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-53.98" y="-4.01" >Dr.Kirubhakaran</tspan><tspan x="-53.98" y="14.07" >Prostho</tspan></text>
	</g>
<line id="Copy__20188272046481851940203" x1="0" y1="-50" x2="0" y2="50" style="stroke: rgb(0,0,0); stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(145,5,143); fill-rule: nonzero; opacity: 1;" transform="translate(609.1 259)"/>
	<g id="Copy__201882720464818720482080" transform="translate(651.19 212.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-24.43" y="-9.04" width="48.85" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-24.43" y="5.03" >Lecture</tspan></text>
	</g>
	<g id="Copy__201882720464818921615309" transform="translate(660.84 243.88) scale(1.56 1.56)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.95" y="-9.04" width="45.89" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(7,55,99); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.95" y="5.03" >55/55</tspan></text>
	</g>
	<g id="Copy__201882720464819222470138" transform="translate(681.75 289.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-53.98" y="-18.08" width="107.96" height="36.16"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-53.98" y="-4.01" >Dr.Kirubhakaran</tspan><tspan x="-53.98" y="14.07" >Prostho</tspan></text>
	</g>
<line id="Copy__201882720464819423690394" x1="0" y1="-50" x2="0" y2="50" style="stroke: rgb(0,0,0); stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(145,5,143); fill-rule: nonzero; opacity: 1;" transform="translate(752.1 259)"/>
	<g id="Copy__201882720464819524385356" transform="translate(795.19 212.54)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-24.43" y="-9.04" width="48.85" height="18.08"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-24.43" y="5.03" >Lecture</tspan></text>
	</g>
	<g id="Copy__20188272046481962520319" transform="translate(804.84 243.88) scale(1.56 1.56)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.95" y="-9.04" width="45.89" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(7,55,99); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.95" y="5.03" >55/55</tspan></text>
	</g>
	<g id="Copy__201882720464819726175554" transform="translate(825.75 289.58)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-53.98" y="-18.08" width="107.96" height="36.16"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-53.98" y="-4.01" >Dr.Kirubhakaran</tspan><tspan x="-53.98" y="14.07" >Prostho</tspan></text>
	</g>
	<g id="Copy__201882720494119526123850" transform="translate(84.84 243.88) scale(1.56 1.56)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-22.95" y="-9.04" width="45.89" height="18.08"></rect>
		<text xml:space="preserve" font-family="georgia" font-size="16" font-style="normal" font-weight="bold" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(7,55,99); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-22.95" y="5.03" >55/55</tspan></text>
	</g>
</svg>  -->
    </div> </li>'; 
        
    }
}
}

			break;



////////////////////////////////////////Student Birthday//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "10":

			$cur_month=date('m',strtotime($cdate));
$cur_day=date('d',strtotime($cdate));

$sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$cdate') AND MONTH(student_dob)='$cur_month' AND DAY(student_dob)='$cur_day'   ORDER BY register_no ASC";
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
 
                            $output.=' <li  data-index="gslider-'.$widget_case.'-'.$s_id.'"  '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            
                            
                            <div  class="tp-caption fullwidth"  data-x="0" 
                                 data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                            <div class="widget_container  tv_con_'.$widget_case.'"> 
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" viewBox="0 0 960 550" xml:space="preserve">
<defs>
<style> #Copy__119129161854831011{ display: none  }</style></defs>
<g transform="matrix(0.83 0 0 0.83 692.91 190)" id="Copy__11912916193573154"  >
	<image style="stroke: none; stroke-width: 0; stroke-dasharray: none; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1;"  xlink:href="'.$file_name.'" x="-210" y="-200" width="420" height="400"></image>
</g>
<g transform="matrix(1 0 0 1 662.45 390.95)" style="" id="boxtext__11912916195096925"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-143" y="-16.95" width="285.99" height="33.9"></rect>
		<text xml:space="preserve" font-family="fonts_60" font-size="30" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(135, 26, 18); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-143" y="9.42" >'.$student_name.'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 662.45 422.04)" style="" id="boxtext__119129161953208376"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-141.5" y="-9.04" width="282.99" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_4" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 2; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(246, 206, 32); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-141.5" y="5.03" >'.$designation.'</tspan></text>
</g>
</svg>

 
                        
 
                              </div></div></li>'; 
 }


			break;



////////////////////////////////////////Student Certificate//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "23":

			$total_request=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM certificate_receipt_tb WHERE del=1 AND DATE(created_dt)="'.$cdate.'" '));


$output.='
                            <li  data-index="gslider-'.$widget_case.'" '.$other_input['effect'].$other_input['delay'].'  >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'"> 
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  --> 

                            <div class="tv_title1">Student Certificate Request</div> 
                            <div class="tv_title2">'.date('d F Y',strtotime($cdate)).'</div>  
                            <div class="tv_text1">'.($total_request+0).'</div> 
                             </div> 
                            </div> </li>'; 
    
 

			break;



////////////////////////////////////////Student Defulter//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "22":

			$total_request=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM stu_att_defaulter WHERE del=1 AND DATE(created_dt)="'.$cdate.'" '));


$output.='
                            <li data-index="gslider-'.$widget_case.'"  '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'">  
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
                            <div class="tv_title1">Student Defaulter Request</div> 
                            <div class="tv_title2">'.date('d F Y',strtotime($cdate)).'</div>  
                            <div class="tv_text1">'.($total_request+0).'</div> 
                             </div> 
                            </div> </li>'; 
    
 

			break;



////////////////////////////////////////Student Details//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "6":

			$total_student_year=array();
$academic_year_array=$academic_year_ref;
$sql_course=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE del=1 ORDER BY c_order ASC");
while(($row_course=mysqli_fetch_array($sql_course))!=false)
{
$ref_course_name=$row_course[0];
$acyear_search=array();
if($ref_course_name=='U.G'){
    $academic_year_ref=$academic_year_array[$ref_course_name]['regular']; 
    $academic_year_ref1=$academic_year_array[$ref_course_name]['additional'];  ; 
    
    $acyear_search=array('regular' => $academic_year_ref, 'additional' => $academic_year_ref1);
}
else{
    $academic_year_ref=$academic_year_array[$ref_course_name]['regular'];   
    $acyear_search=array('regular' => $academic_year_ref);
} 
 

$sql_degree=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM basic_setup_course_tb WHERE course_name="'.$ref_course_name.'"   AND del=1 ORDER BY course_name ASC');
if(mysqli_num_rows($sql_degree)>0)
{
 
while(($row_degree=mysqli_fetch_array($sql_degree))!=false)
{
$course_id=$row_degree['id']; 
$course_duration=$row_degree['course_duration'];
   
foreach($acyear_search as $abatch => $ayear){
for($cx=1;$cx<=$course_duration;$cx++)
{
$m_result_stu=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT count(A.id) FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1 AND A.course_id='$course_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cdate') AND B.del=1  AND B.academic_year='$ayear'AND B.academic_batch='$abatch'  AND B.current_year='$cx' "));  
$t_count=$m_result_stu[0]; 
$ctxt='ug';
if($ref_course_name=='P.G')  
$ctxt='pg';
else if($ref_course_name=='U.G' && $cx==5) 
$ctxt='intern';
    
$total_student_year[$ctxt][$abatch]+=$t_count;
    
}   
}
}  
}
}

$ctype_list=array('ug' => 'U.G Student','intern' => 'Internship','pg' => 'P.G Student' );
$atype_list=array('regular' => 'Regular' , 'additional' => 'Additional' );
$total_student=0;
foreach($ctype_list as $ctype => $clabel){
  foreach($atype_list as $atype => $alabel){
      $s_strength=$total_student_year[$ctype][$atype];
      $total_student+=$s_strength;
      if($s_strength>0)
      {
        $output.='
        <li data-index="gslider-'.$widget_case.'-'.$ctype.'-'.$atype.'"  '.$other_input['effect'].$other_input['delay'].' >
        '.$bg_image.'
        <div  class="tp-caption fullwidth"  data-x="0" 
         data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
         <div class="widget_container tv_con_'.$widget_case.'">  
         <div class="tv_title1">'.$clabel.($ctype!='pg'?' ('.$alabel.')':'').'</div> 
         <div class="tv_title2"> </div>  
         <div class="tv_text1">'.str_pad($s_strength, 2, "0", STR_PAD_LEFT).'</div> 
         </div> 
        </div> </li>';  
      }
      
  }  
}



 $output='
    <li data-index="gslider-'.$widget_case.'"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'
    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
  
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" width="800" height="500" viewBox="0 0 800 500" xml:space="preserve">

	<g id="itext__20188151313502410499717" transform="translate(560.28 289.43)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-172.78" y="-68.93" width="345.57" height="137.86"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-172.78" y="38.33" style="font-size: 122px; ">INDIA</tspan></text>
	</g>
	<g id="itext__20188151314239741241419" transform="translate(564.18 357.98) scale(0.39 0.39)">
		<rect opacity="0" fill="rgb(0,0,0)" x="-462.41" y="-68.93" width="924.82" height="137.86"></rect>
		<text xml:space="preserve" font-family="times new roman" font-size="122" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 1; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-linejoin: miter; stroke-miterlimit: 10; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-462.41" y="38.33" >smart city chennai.</tspan></text>
	</g>
</svg>

<div class="widget_container tv_con_'.$widget_case.'">  
    <div class="tv_title1"> Student Strength</div> 
         <div class="tv_title2"> </div>  
         <div class="tv_text1">'.str_pad($total_student, 2, "0", STR_PAD_LEFT).'</div> 
     </div> 




    </div> </li>'.$output; 

			break;



////////////////////////////////////////Student Leave//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "20":

			$total_request=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM stu_leave_request WHERE del=1 AND DATE(created_dt)="'.$cdate.'" '));


$output.='
                            <li data-index="gslider-'.$widget_case.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'">  

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->

                            <div class="tv_title1">Student Leave Request</div> 
                            <div class="tv_title2">'.date('d F Y',strtotime($cdate)).'</div>  
                            <div class="tv_text1">'.($total_request+0).'</div> 
                             </div> 
                            </div> </li>'; 
    
 

			break;



////////////////////////////////////////Student Permission//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "21":

			$total_request=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM stu_permission_request WHERE del=1 AND DATE(created_dt)="'.$cdate.'" '));


$output.='
                            <li data-index="gslider-'.$widget_case.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'">

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->  
                            <div class="tv_title1">Student Permission Request</div> 
                            <div class="tv_title2">'.date('d F Y',strtotime($cdate)).'</div>  
                            <div class="tv_text1">'.($total_request+0).'</div> 
                             </div> 
                            </div> </li>'; 
    
 

			break;



////////////////////////////////////////Upcomming Event//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "31":

			$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  master_setup WHERE category="Event Type"  AND del!=0 ORDER BY category_order ASC'); 
$event_type_array=array();
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$s_id=$row_section['id'];
$category_name=$row_section['category_name']; 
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
$nextmonth=date('Y-m-d',strtotime($cdate.'+1 month'));

$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  tv_academic_event  WHERE   del=1 AND event_date>"'.$cdate.'"  AND event_date<="'.$nextmonth.'"   ORDER BY event_date ASC limit 0,5');
if(mysqli_num_rows($sql_section)>0)
{ 
 while(($row_group=mysqli_fetch_array($sql_section))!=false)
 {
    $g_id=$row_group['id'];
    $g_title=$row_group['title'];
    $g_from_date=$row_group['from_date'];
    $g_to_date=$row_group['to_date'];
    $g_e_type=$row_group['e_type'];
    $g_e_date=$row_group['event_date'];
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
    
    $subTaskDetails=''; 
    $sqlSTask=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.sub_task_id, A.sub_task_name, A.staff_id, A.start_date, A.target_date  FROM  t_task_sub_allocation AS A INNER JOIN t_task_allocation AS B ON A.task_id=B.id WHERE A.del=1 AND B.del=1 AND B.ref_id='$g_id' ORDER BY A.sub_task_id ASC"); 
    if(mysqli_num_rows($sqlSTask)>0){
        $subTaskDetails='<table>';
        while(($rowSTask=mysqli_fetch_array($sqlSTask))!=false)
        { 
            $s_tid=$rowSTask[0];
            $s_name=$rowSTask[1];
            $s_stf_list=$rowSTask[2];
            $s_st_date=$rowSTask[3];
            $s_tg_date=$rowSTask[4];
            $dt_str='';
            if($s_st_date && $s_st_date!='0000-00-00 00:00:00')
            $dt_str=date('d-m-Y h:i a',strtotime($s_st_date));
            if($s_tg_date && $s_tg_date!='0000-00-00 00:00:00'){
            if(date('d-m-Y',strtotime($s_st_date))==date('d-m-Y',strtotime($s_tg_date)))
            $dt_str.=' - '.date('h:i a',strtotime($s_tg_date));
            else
            $dt_str.=' - '.date('d-m-Y h:i a',strtotime($s_tg_date));
            }
            
            $subTaskDetails.='<tr>
            <td class="tv_text1" valign="top" width="20%" height="30">'.$s_tid.'
            <br><small>'.$dt_str.'</small></td>
            <td class="tv_text1" valign="top" width="30%">'.stripslashes($s_name).'</td>
            <td class="tv_text1" valign="top" width="40%">'.str_replace(',',', ',$s_stf_list).'</td> 
            </tr>';
        }
        $subTaskDetails.='</table>';
    }
/* 
For Multiple line Text 
<tspan x="-296.87" y="5.03" style="white-space: pre; ">Multiple line Text</tspan>
Change above line  like as follow
<tspan x="-296.87"  dy="22px" >'.splitword( $g_e_description,'<tspan x="-296.87"  dy="22px"  >',90).'</tspan>
*/
 $output='
    <li data-index="gslider-'.$widget_case.'-intern"  '.$other_input['effect'].$other_input['delay'].' >
    '.$bg_image.'
    <div  class="tp-caption fullwidth"  data-x="0" 
     data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >

<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" viewBox="0 0 960 550" xml:space="preserve">
<defs>
</defs>
<g transform="matrix(1.42 0 0 1.29 85 264.82)" id="square__1193271430689609"  >
<linearGradient id="SVGID_linear__119327143051944156" gradientUnits="userSpaceOnUse" gradientTransform="matrix(1 0 0 1 0 0)"  x1="0" y1="0" x2="124" y2="485">
<stop offset="0%" style="stop-color:rgb(255,153,102);stop-opacity: 1"/>
<stop offset="100%" style="stop-color:rgb(255,94,98);stop-opacity: 1"/>
</linearGradient>
<path style="stroke: rgb(0,0,0); stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: url(#SVGID_linear__119327143051944156); fill-rule: nonzero; opacity: 1;"  transform=" translate(-62, -242.5)" d="M 0 0 L 124 0 L 124 485 L 0 485 L 0 0 Z" stroke-linecap="round" />
</g>
<g transform="matrix(0 -4.03 4.03 0 69.26 176.43)" style="" id="boxtext__119327143134465167"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-52" y="-9.04" width="104" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_82" font-size="20" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(255,255,255); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-52" y="5.03" lheight="18.08" style="white-space: pre; ">Upcoming </tspan></text>
</g>
<g transform="matrix(0 -2.64 2.64 0 135.67 197.35)" style="" id="boxtext__119327143236978291"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-71.5" y="-9.04" width="143" height="18.08"></rect>
		<text xml:space="preserve" font-family="fonts_82" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(240,255,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-71.5" y="5.03" lheight="18.08" style="stroke: rgb(0,0,0); stroke-opacity: 0; font-family: "fonts_37"; font-size: 16px; font-style: normal; fill: rgb(240,255,0); ">Calander Activity</tspan></text>
</g>
<g transform="matrix(1 0 0 1 422.5 151.52)" style="" id="boxtext__11932714394433355"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-209.5" y="-16.95" width="419" height="33.9"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="38" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-209.5" y="9.42" lheight="33.9" style="font-weight: bold; fill: rgb(101,15,212); ">'.stripslashes($g_title).'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 577.5 68.25)" style="" id="boxtext__11932714412753413"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-364.5" y="-28.25" width="729" height="56.5"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="16" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-364.5" y="-6.27" lheight="28.25" style="font-size: 25px; fill: rgb(234,31,31); ">'.$event_type_array[$g_e_type].($date_f_string?' |</tspan><tspan x="-364.5" y="21.98" lheight="28.25" style="font-size: 25px; fill: rgb(234,31,31); ">'.$date_f_string:'').'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 574.5 305.9)" style="" id="boxtext__11932715474881058"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-363.5" y="-33.9" width="727" height="67.8"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="30" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-363.5" y="-7.53" lheight="33.9" >Responsibility '.($g_e_department_str?': '.$g_e_department_str:'').'</tspan></text>
</g>
<g transform="matrix(1 0 0 1 579 404.95)" style="" id="boxtext__11932715563544646"  >
		<rect opacity="0" fill="rgb(0,0,0)" x="-363" y="-16.95" width="726" height="33.9"></rect>
		<text xml:space="preserve" font-family="fonts_37" font-size="30" font-style="normal" style="stroke: rgb(0,0,0); stroke-opacity: 0; stroke-width: 0; stroke-dasharray: 0 0; stroke-linecap: butt; stroke-dashoffset: 0; stroke-linejoin: miter; stroke-miterlimit: 4; fill: rgb(0,0,0); fill-rule: nonzero; opacity: 1; white-space: pre;" ><tspan x="-363" y="9.42" lheight="33.9" >Sub Task Details: '.$subTaskDetails.'</tspan></text>
</g>
</svg>
</li>'; 
 }
}

			break;



////////////////////////////////////////Video Gallery//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "14":

			$academic_date_time=date("Y-m-d H:i:s");
$about_query="SELECT A.title, B.attachment, B.g_type, B.id, B.from_time, B.to_time  FROM  web_video_gallery AS A INNER JOIN web_photo AS B ON A.id=B.ref_id  where A.del = 1 AND B.del=1 AND A.from_date<='$academic_date_time' AND A.to_date>='$academic_date_time' AND B.g_type='video' ORDER BY A.from_date ASC, A.id ASC, B.photo_order ASC";
                        $about_result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$about_query);
                        while(($rows= mysqli_fetch_array($about_result))!=false)
                        {
                            $p_title= $rows[0];
                            $p_image= $rows[1];
                            $g_type= $rows[2];
                            $g_id= $rows[3];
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
                                 $output.=' <li  data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            
                                <div class="rs-background-video-layer tv_con_'.$widget_case.'" 
                        			 id="slide-'.trim($p_image).'-layer-2"  
			data-forcerewind="on" 
			data-volume="100" 
			data-ytid="'.trim($p_image).'" 
			data-videoattributes="version=3&enablejsapi=1&html5=1&volume=100&hd=1&wmode=opaque&showinfo=0&rel=0;;origin=https://cis.apdch.edu.in;" 
			data-videorate="1" 
			data-videowidth="100%"
                        data-videoheight="100%" 
			data-videocontrols="none" 
			data-videoloop="none" 
			data-forceCover="1" 
			data-aspectratio="16:9" 
			data-autoplay="true" 
			data-autoplayonlyfirsttime="false" 
			data-nextslideatend="true" 
'.$dtStEnd.'
></div>

                                 
			 
                                </li>';
                                
                                 
                            } 



                        }

			break;



////////////////////////////////////////Web Events//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "25":

			$file_web = file_get_contents(ADMIN_PATH.'/tv/web_pages.php', true);
                      $file_config=(array) json_decode($file_web, true);
               
                     foreach($file_config['events'] as $event)
                     {
$g_id++;

$output.='
                            <li data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                            <div  class="tp-caption fullwidth"  data-x="0" 
                             data-y="0" data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' >
                          <div class="widget_container tv_con_'.$widget_case.'">  

<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text Here \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->

                            <div class="tv_title1"> '.stripslashes($event['title']).' </div>
                            <div class="tv_text2">'.stripslashes($event['start'].
                         ($event['type']?' | '.$event['type']:'').
                         ($event['venue']?' | Venue:'.$event['venue']:''))
                         .'</div>
                            <div class="tv_text1">'.stripslashes(str_replace('http://','https://',$event['content'])).'</div>
                            
<!-- \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  Text End \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\  -->
 </div> 
                            </div> </li>'; 

 
                    }

			break;



////////////////////////////////////////Youtube Video 1//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "27":

			$g_id=1;
                        $sql_chapter=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT attachment FROM  tv_video_tb WHERE del=1 AND id="'.$g_id.'"')); 
                        $p_image= $sql_chapter[0];
                        
                        if(trim($p_image))
                            {
                                 $output.=' <li data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'

<div class="tp-caption tp-resizeme tp-videolayer  tv_con_'.$widget_case.'" 
                        			 id="slide-'.trim($p_image).'-layer-2"  
 
     data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, 
                   {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' 
     data-type="video" 
     data-ytid="'.trim($p_image).'" 
     data-videowidth="100%" 
     data-videoheight="100%" 
     data-autoplay="on"   
     data-volume="100"  
     data-videocontrols="none" 
     data-nextslideatend="true" 
     data-forcerewind="on"  
     data-videoloop="loopandnoslidestop" 
     data-videoattributes="version=3&enablejsapi=1&html5=1&volume=100&wmode=opaque&showinfo=0&rel=0&origin=https://cis.apdch.edu.in;" 
 
     data-x="center" 
     data-y="center" 
     data-hoffset="0" 
     data-voffset="0" 
     data-basealign="slide">
 
</div>
                        	   </li>'; 
                                $li_counter++;
                            }

			break;



////////////////////////////////////////Youtube Video 2//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "28":

			$g_id=2;
                        $sql_chapter=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT attachment FROM  tv_video_tb WHERE del=1 AND id="'.$g_id.'"')); 
                        $p_image= $sql_chapter[0];
                        
                        if(trim($p_image))
                            {
                                 $output.=' <li data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                            
'.$bg_image.'



<div class="tp-caption tp-resizeme tp-videolayer  tv_con_'.$widget_case.'" 
                        			 id="slide-'.trim($p_image).'-layer-2"  
 
     data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, 
                   {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' 
     data-type="video" 
     data-ytid="'.trim($p_image).'" 
     data-videowidth="100%" 
     data-videoheight="100%" 
     data-autoplay=1   
     data-volume="100"  
     data-videocontrols="none" 
     data-nextslideatend="true" 
     data-forcerewind="on"  
     data-videoloop="loopandnoslidestop" 
     data-videoattributes="version=4&enablejsapi=1&html5=1&volume=100&wmode=opaque&showinfo=0&rel=0&origin=https://cis.apdch.edu.in;" 
 
     data-x="center" 
     data-y="center" 
     data-hoffset="0" 
     data-voffset="0" 
     data-basealign="slide">
 
</div>
 </li>'; 
                                $li_counter++;
                            }

			break;



////////////////////////////////////////Youtube Video 3//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "29":

			$g_id=3;
                        $sql_chapter=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT attachment FROM  tv_video_tb WHERE del=1 AND id="'.$g_id.'"')); 
                        $p_image= $sql_chapter[0];
                        
                        if(trim($p_image))
                            {
                                 $output.=' <li data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
<div class="tp-caption tp-resizeme tp-videolayer  tv_con_'.$widget_case.'" 
                        			 id="slide-'.trim($p_image).'-layer-2"  
 
     data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, 
                   {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' 
     data-type="video" 
     data-ytid="'.trim($p_image).'" 
     data-videowidth="100%" 
     data-videoheight="100%" 
     data-autoplay="on"   
     data-volume="100"  
     data-videocontrols="none" 
     data-nextslideatend="true" 
     data-forcerewind="on"  
     data-videoloop="loopandnoslidestop" 
     data-videoattributes="version=3&enablejsapi=1&html5=1&volume=100&wmode=opaque&showinfo=0&rel=0&origin=https://cis.apdch.edu.in;" 
 
     data-x="center" 
     data-y="center" 
     data-hoffset="0" 
     data-voffset="0" 
     data-basealign="slide">
 
</div>

                              
                        	   </li>'; 

/*  <div class="rs-background-video-layer tv_con_'.$widget_case.'" 
                        			 id="slide-'.trim($p_image).'-layer-2"  
			data-forcerewind="on" 
			data-volume="100" 
			data-ytid="'.trim($p_image).'" 
			data-videoattributes="version=3&enablejsapi=1&html5=1&volume=100&hd=1&wmode=opaque&showinfo=0&rel=0;;origin=https://cis.apdch.edu.in;" 
			data-videorate="1" 
			data-videowidth="100%"
                        data-videoheight="100%" 
			data-videocontrols="none" 
			data-videoloop="none" 
			data-forceCover="1" 
			data-aspectratio="16:9" 
			data-autoplay="true" 
			data-autoplayonlyfirsttime="false" 
			data-nextslideatend="true" 
></div>*/
                                $li_counter++;
                            }

			break;



////////////////////////////////////////Youtube Video 4//////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////

			case "30":

			$g_id=4;
                        $sql_chapter=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT attachment FROM  tv_video_tb WHERE del=1 AND id="'.$g_id.'"')); 
                        $p_image= $sql_chapter[0];
                        
                        if(trim($p_image))
                            {
                                 $output.=' <li data-index="gslider-'.$widget_case.'-'.$g_id.'" '.$other_input['effect'].$other_input['delay'].' >
                            '.$bg_image.'
                                <div class="tp-caption tp-resizeme tp-videolayer  tv_con_'.$widget_case.'" 
                        			 id="slide-'.trim($p_image).'-layer-2"  
 
     data-frames=\'[{"delay": 500, "speed": 300, "from": "opacity: 0", "to": "opacity: 1"}, 
                   {"delay": "wait", "speed": 300, "to": "opacity: 0"}]\' 
     data-type="video" 
     data-ytid="'.trim($p_image).'" 
     data-videowidth="100%" 
     data-videoheight="100%" 
     data-autoplay="on"   
     data-volume="100"  
     data-videocontrols="none" 
     data-nextslideatend="true" 
     data-forcerewind="on"  
     data-videoloop="loopandnoslidestop" 
     data-videoattributes="version=3&enablejsapi=1&html5=1&volume=100&wmode=opaque&showinfo=0&rel=0&origin=https://cis.apdch.edu.in;" 
 
     data-x="center" 
     data-y="center" 
     data-hoffset="0" 
     data-voffset="0" 
     data-basealign="slide">
 
</div>
                        	   </li>'; 
                                $li_counter++;
                            }

			break;


}
return $output;
}