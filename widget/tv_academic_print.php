<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$con_st=$con_st1=' style="display:none;"';
$call_ajax_data=''; 
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 
if($con_st1!='')$con_st='';

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
      <style>
      ul.list-group{ margin-left: 15px; }
 ul.list-group li {
    list-style: decimal;
    padding: 0px;
    margin: 0px; 
          } .event_txt{ height:60px; overflow: hidden;white-space:nowrap; }
          #remarks_container{ display: none;}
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

     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post">
	 
      <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
		  <div class="modal-dialog">
			  <div class="modal-content">
				  <div class="modal-header">
					  <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
					  <h4 class="modal-title">Event Description</h4>
				  </div>
				  <div class="modal-body">
				  <p id="subtask_title_id"></p>
				 <textarea id="elm2" name="elm2" class="form-control" style="height:200px;" ></textarea> 
				 <input type="hidden" id="subtask_description_id" name="subtask_description_id" /> 
				  </div>
				  <div class="modal-footer">  
					  <button class="btn btn-danger btn-lg btn-block" type="button" value="Update" name="Update" onClick="call_subtask_update()" >Update</button>
				  </div>
			  </div>
		  </div>
	  </div>
 
<div id="event_table_container" <?PHP echo $con_st ?>> 
         <?PHP 
         /* draws a calendar */
         function draw_calendar($month,$year,$bgcolor_array,$holiday_array){

           /* draw table */
           $calendar = '<table cellpadding="3" width="100%" cellspacing="0" border="0" class="table table-bordered">';

           /* table headings */
          // $headings = array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'); 
           $calendar.= '<thead><tr class="calendar-row" bgcolor="#F4F4F4"><th width="14.3%">Sunday</th>
           <th width="14.3%" height="35">Monday</th>
           <th width="14.3%">Tuesday</th>
           <th width="14.3%">Wednesday</th>
           <th width="14.3%">Thursday</th>
           <th width="14.3%">Friday</th>
           <th width="14.3%">Saturday</th>
           </tr></thead><tbody>';

           /* days and weeks vars now ... */
           $present_day = date('w',mktime(0,0,0,$month,1,$year));
           $days_in_month = date('t',mktime(0,0,0,$month,1,$year));
           $days_in_this_week = 1;
           $day_count = 0;

            /* row for week one */
           $calendar.= '<tr class="calendar-row">';

           //space for current day starts
           for($j = 0; $j < $present_day; $j++)
           {
             $calendar.= '<td class="calendar-day-np" height="100">&nbsp;</td>';
             $days_in_this_week=$days_in_this_week+1;
         }

           /* keep going with days.... */
           for($day_no = 1; $day_no <= $days_in_month; $day_no++)
           {



                $cur_date = $year.'-'.$month.'-'.$day_no;

         	   $cur_date_check= date("Y-m-d",strtotime($cur_date));
               
               
             $calendar.= '<td class="calendar-day" '.$bgcolor_array[$day_no].' style="cursor:pointer;" onclick="callEventDetails(\''.strtotime($cur_date).'\')" height="150">';
               /* add in the day number */
               $calendar.= '<div class="text-right" style="font-size:18px; font-weight:bold; padding:0px 5px;">'.str_pad($day_no,2,'0',STR_PAD_LEFT).'</div>';
               
			   $bgcolor='';
			   $txt_label='';
			   if($holiday_array[$cur_date_check])
			   {
			   $bgcolor='event_txt';
			   $txt_label='<ul class="list-group">'.$holiday_array[$cur_date_check].'</ul>';
			   }

         	   $calendar.= '
         	   <div class="'.$bgcolor.'" style="width:150px" >'.$txt_label.'</div>
         	   <p id="load_'.strtotime($cur_date).'" style="text-align:center; display:none;"><img src="img/loading.gif" width="20" /><br>Processing...</p>';

             $calendar.= '</td>';
             if(($present_day == 6) && ($day_count+1) !=($days_in_month))
         	{
               $calendar.= '</tr>';
               if(($day_count+1) !=$days_in_month)
         	  {
                 $calendar.= '<tr class="calendar-row">';
              }
               $present_day = -1;
               $days_in_this_week = 0;
             }
             $days_in_this_week++; $present_day++; $day_count++;
           }

           /* finish the rest of the days in the week */
           if($days_in_this_week < 8)
           {
             for($x = 1; $x <= (8 - $days_in_this_week); $x++)
         	{
               $calendar.= '<td class="calendar-day-np"  height="100">&nbsp;</td>';
            }
         }

           /* final row */
           $calendar.= '</tr>';


           /* end the table */
           $calendar.= '</tbody></table>';


           /* all done, return result */
           return $calendar;
         }
         function nextmonth($month,$year,$dept)
         {
             $f_month=($month !=12 ? $month + 1 : 1);
             $f_year=($month !=12 ? $year : $year + 1);
             $next_month = '<a href="?cal_month='.$f_month.'&cal_year='.$f_year.'&dept='.implode(',',$dept).'">'.date('F Y',strtotime($f_year.'-'.$f_month.'-01')).' &gt;&gt;</a>';
             return $next_month;
         }
         /* "previous month"  */
         function prevmonth($month,$year,$dept)
         {
             $f_month=($month !=1 ? $month - 1 : 12);
             $f_year=($month !=1 ? $year : $year - 1);
             $previous_month = '<a href="?cal_month='.$f_month.'&cal_year='.$f_year.'&dept='.implode(',',$dept).'">&lt;&lt; '.date('F Y',strtotime($f_year.'-'.$f_month.'-01')).'</a>';
             return $previous_month;
         }
         /* date settings */
         $cal_month =($_REQUEST['cal_month'] ? $_REQUEST['cal_month'] : date('m'));
         $cal_year = ($_REQUEST['cal_year'] ? $_REQUEST['cal_year'] : date('Y'));
         $cal_dept=  (sizeof($_REQUEST['dept_list'])>0?$_REQUEST['dept_list']:explode(',',$_REQUEST['dept']));
     

         /* select month control */
         $select_month = '<select name="cal_month" id="cal_month" class="form-control" style="width:100px;" >';
         for($x = 1; $x <= 12; $x++) {
           $select_month.= '<option value="'.$x.'"'.($x !=$cal_month ? '' : ' selected="selected"').'>'.date('F',mktime(0,0,0,$x,1,$cal_year)).'</option>';

         }
         $select_month.='</select>';
         /* select year control */
         $academic_year_ref_temp=date('Y')+1;
         $select_year = '<select name="cal_year" id="cal_year" class="form-control"  style="width:80px;">';
         for($x = $academic_year_ref_temp; $x >= 2017; $x--) {
           $select_year.= '<option value="'.$x.'"'.($x !=$cal_year ? '' : ' selected="selected"').'>'.$x.'</option>';
         }
         $select_year.= '</select>';
     
     
      
 
        $dept_type_list = '<select name="dept_list[]" id="dept_list" class="form-control" multiple >';
        $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY name ASC';
        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
        $dept_str='';
        $dept_list_str='';
        while(($row_section=mysqli_fetch_array($result_section))!=false)
        {
            $d_id=$row_section['id'];
            $category_name=$row_section['name'];
            $category_name=stripslashes($category_name);
            if(in_array($d_id,$cal_dept)==true){
            $dept_type_list.="<option value='$d_id' selected>".$category_name."</option>";
            $dept_str.=' (e_department="'.$d_id.'" OR e_department LIKE "'.$d_id.',%" OR e_department LIKE "%,'.$d_id.'" OR e_department LIKE "%,'.$d_id.',%" ) OR';
            $dept_list_str.=$category_name.', ';
            }
            else
            $dept_type_list.="<option value='$d_id' >".$category_name."</option>";
        }
        $dept_type_list.='</select>';

 	 

         echo '
         <div class="form-group ">
         <div class="col-sm-1">'.$select_month.'</div>
         <div class="col-sm-1">'.$select_year.'</div>
         <div class="col-sm-2">'.$dept_type_list.'</div>
         <div class="col-sm-2"><input type="submit" name="submit" value="Go" class="btn btn-sm btn-info"/>
         <input type="button" name="submit" value="Print" class="btn btn-sm btn-primary" onclick="$(\'#remarks_container\').html($(\'#aef_remarks\').val()); $(\'#header_txt\').html($(\'#aeh_remarks\').val()); callPrintContent(\'monthly_event_panel\',\'1\',\'\')"/></div>
        <div class="col-sm-4"> <span style="font-size:20px;color:#0000FF;">&#9632;</span>Task Created  <span style="font-size:20px;color:#FF8C00;">&#9632;</span> Task Approved <span style="font-size:20px;color:#008000;">&#9632;</span> Task Completed <br><span style="background-color:red;color:white;padding:2px;font-size:9px">Pre/Post</span> Reschedule</div>
         <div class="col-sm-2 text-right">'.prevmonth($cal_month,$cal_year,$cal_dept).' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.nextmonth($cal_month,$cal_year,$cal_dept).'
         </div>
         </div> ';
         if($dept_str)$dept_str=' AND ('.substr($dept_str,0,-2).')';
         $holiday_array=array(); 
		 //$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT event_date, GROUP_CONCAT( title SEPARATOR "</li><li>") FROM  tv_academic_event  WHERE   del=1 AND MONTH(event_date)="'.$cal_month.'" AND YEAR(event_date)="'.$cal_year.'" '.$dept_str.' GROUP BY event_date');
		  $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT title,e_status,e_task,ref_id,reschedule_date,id,from_date FROM  tv_academic_event  WHERE   del=1 AND MONTH(from_date)="'.$cal_month.'" AND YEAR(from_date)="'.$cal_year.'" '.$dept_str.' ');
			$txt_label='';
		 while(($row_event=mysqli_fetch_array($sql_section))!=false)
		 {
	
				 $holiday_list=$row_event[0]; 
        		 $status_list=$row_event[1]; 
        		 $task_list=$row_event[2]; 
        		 $status_complete_id=$row_event[3];
        		 $reschedule_date=$row_event[4];
        		 $tv_academic_event_id=$row_event[5];
        		 
		         $sql_s=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT status FROM  t_task_allocation  WHERE del=1 AND id="'.$status_complete_id.'" ');
        		 $row_s=mysqli_fetch_array($sql_s);
        		 $status_complete=$row_s[0]; 
        	 
        		  
        		 $areschedule_str='';
        		if($reschedule_date!='0000-00-00') {
        	    $sql_reschedule='SELECT IF(A.from_date >=B.from_date, "Post","Pre") as Result FROM tv_academic_event AS A INNER JOIN tv_academic_event_log AS B ON A.id=B.tv_academic_event_id  WHERE A.del=1 AND  (A.id='.$tv_academic_event_id.' AND  A.ref_id='.$status_complete_id.') '; 
        	    $result_reschedule=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_reschedule); 
                $row_reschedule=mysqli_fetch_array($result_reschedule);
                $areschedule_prepost=$row_reschedule[0];
               
                $areschedule_str='<span style="background-color:red;color:white;padding:2px;font-size:9px">'.$areschedule_prepost.'</span>';

               
        		 }
        		 
        		 
		         if($status_complete=='Completed')
		         $status_color='style="color:#008000"';
		         else if($status_list=='1' && $status_complete=='Open')
                 $status_color='style="color:#FF8C00"';
                 else if($task_list=='1' && $status_list=='0')
                 $status_color='style="color:#0000FF"';
                 else
                 $status_color='';
               
			   if($holiday_list)
			   {
			   $bgcolor='event_txt';
			   //$txt_label.='<li '.$status_color.'>'.$areschedule_str.' '.$holiday_list.'</li>';
			   	$holiday_array[date('Y-m-d',strtotime($row_event[6]))].='<li '.$status_color.'>'.$areschedule_str.' '.$holiday_list.'</li>'; 
			   }
			   
			   
               }//while
 
             
              if($txt_label)
              $txt_label='<ul class="list-group">'.$txt_label.'</ul>';
              else
              $txt_label='<i class="icon-plus"></i> Add Event';
     
          $att_header=array();
          $att_header[1]='<span id="header_txt">Monthly Planner</span>';
          $att_header[0]=date('F Y',strtotime($cal_year.'-'.$cal_month.'-01'));
          callPrintHeader($att_header,'1');
     
         echo '  <div class="form-group "><div class="col-sm-12" id="monthly_event_panel"><br>'. draw_calendar($cal_month,$cal_year,$bgcolor_array,$holiday_array). '<br><div id="remarks_container"></div></div></div>
         
         
         <div class="form-group ">
         <label class="col-sm-1 control-label">Header</label> 
         <div class="col-sm-6"><textarea class="form-control" name="aeh_remarks" id="aeh_remarks">'.($_REQUEST['aeh_remarks']?$_REQUEST['aeh_remarks']:'Monthly Planner').'</textarea></div></div>
         
         <div class="form-group ">
         <label class="col-sm-1 control-label">Footer</label> 
         <div class="col-sm-6"><textarea class="form-control" name="aef_remarks" id="aef_remarks">'.$_REQUEST['aef_remarks'].'</textarea></div></div>';
         ?>
</div>
<div id="event_data_container" <?PHP echo $con_st1 ?>>


</div>



     <?PHP   echo $report ?>
    </form>
      </div>
      </div>
      </section>
        </div>

  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>

   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_time_picker_1']; ?> 
    
   <script> 
   $(document).ready(function() {  $('#dept_list').change(function(){}).multipleSelect({ }); });  
    </script>
  </body>
</html>
