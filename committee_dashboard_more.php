<?PHP
include_once('config.php');
 $flag=$_REQUEST['flag'];
 
     
 $sql_search="SELECT * FROM staff_profile_tb WHERE del=1   AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') 
                    ORDER BY staff_id ASC";
                    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
                    $staff_name_str='';
                    $staff_name_array=array();
                    while(($row_search=mysqli_fetch_array($result_search))!=false)
                    {
                    $st_id=$row_search['id'];
                    $staff_id=$row_search['staff_id'];
                    $staff_name=$row_search['staff_name'];
                    $staff_initial=$row_search['staff_initial'];
                    $staff_title=$row_search['staff_title'];
                    
                    $st_id=stripslashes($st_id);
                    $staff_id=stripslashes($staff_id);
                    $staff_name=stripslashes($staff_name);
                    $staff_initial=stripslashes($staff_initial);
                    $staff_title=stripslashes($staff_title);
                    $staff_name=$staff_id.' | '.trim($staff_title.' '.$staff_name.' '.$staff_initial); 
                    $staff_name_str.='<option value="'.$st_id.'">'.$staff_name.'</option>';
            		$staff_name_array[$st_id]=$staff_name;
                    }
                    
  if($flag==1)
{
   $e_type=$_REQUEST['e_type'];
   $e_type_id=$_REQUEST['e_type_id'];
    $event_header= $e_type;
// $event_header= $e_type." Committee";
	
    $sql_request=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT title FROM  t_committee  where  del =1  AND ((c_category = '$e_type_id') OR (c_category LIKE '%,$e_type_id') OR (c_category LIKE '%,$e_type_id,%') OR (c_category LIKE '$e_type_id,%') )");
    $sno=1;
     $event_table=' <table class="table table-hover" id="sample_participate">
                                <thead>
                                    <tr>
                                        <th rowspan="2" style="background-color:#CCC;">#</th>
                                        <th rowspan="2" style="background-color:#DDD;">Committee Name</th>
                                        </thead>';
    while(($row_section=mysqli_fetch_array($sql_request))!=false)
       {
         $event_title=$row_section[0];
         
         $event_table.=' <tr class="odd gradeX">
                         <td>'.$sno.'</td><td>'.$event_title.'</td>
                         </tr>';
  $sno++;
       } 
       $event_table.='</table>';
  
  }
  
  else if($flag==10)
{
    
    
   $e_type=$_REQUEST['e_type'];
   $e_date=$_REQUEST['e_date'];
   $e_type_id=$_REQUEST['e_type_id'];
    $event_header="Type: ".$e_type;
    
    

           
	
    $sql_request=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,title,ref_id,from_date,e_category,e_department FROM  tv_academic_event  where  del =1  AND e_type='$e_type_id' AND MONTH(from_date) = MONTH('$e_date') AND YEAR(from_date) = YEAR('$e_date') ORDER BY from_date ASC " );
    $sno=1;
     $event_table=' <table class="table table-hover" id="sample_participate">
                                <thead>
                                    <tr>
                                        <th rowspan="2" style="background-color:#CCC;">#</th>
                                        <th rowspan="2" style="background-color:#DDD;">Date & Time</th>
                                        <th rowspan="2" style="background-color:#DDD;">Event</th>
                                         <th rowspan="2" style="background-color:#DDD;">Chair Person</th>
                                        <th rowspan="2" style="background-color:#DDD;">Status</th>
                                        </thead>';
    while(($row_section=mysqli_fetch_array($sql_request))!=false)
       {
         $event_tid=$row_section[0];
         $event_title=$row_section[1];
         $event_rid=$row_section[2];
         $event_date=$row_section[3];
         $event_category=$row_section[4];
         $event_department=$row_section[5];
       
         $committee_list=explode(',',$event_department);
         
          $com_str='';
                foreach($committee_list as $cid){ 
                    if(substr($cid,0,2)=='c_' ) 
                        $com_str.=" committee_id='".substr($cid,2)."' OR";    
                } 
                 $e_staff_id=''; 
                if($com_str)
                {
                $com_str= " AND (".substr($com_str,0,-2).") "; 
                
      $sql_staff="SELECT * FROM t_committee_member WHERE del=1  $com_str AND (DATE('$event_date') >=DATE(from_date) AND DATE('$event_date') <= DATE(to_date)) AND m_owner=1";
      //echo $sql_staff;
        $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
        $row_staff=mysqli_fetch_array($result_staff); 
        $e_id=$row_staff['id'];
        $e_staff_id=$row_staff['staff_id'];
        $staff_name=$staff_name_array[$e_staff_id];
                }
         
         $query_t2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status FROM  t_task_allocation  where  del =1  AND id=$event_rid") ;
         $row_t2=mysqli_fetch_array($query_t2);
         $event_status=$row_t2[0];
         
         
         $event_table.=' <tr class="odd gradeX">
                         <td>'.$sno.'</td>
                         <td>'.date('d-m-Y H:i',strtotime($event_date)).'</td>
                         <td>'.$event_title.'</td>
                         <td>'.($e_staff_id?$staff_name_array[$e_staff_id]:'--').'</td>
                         <td>'.$event_status.'</td>
                         </tr>';
  $sno++;
       } 
       $event_table.='</table>';
  
  }
  else if($flag==2)
{
    
    
   $e_type=$_REQUEST['e_type'];
   $e_date=$_REQUEST['e_date'];
   $e_type_id=$_REQUEST['e_type_id'];
    $event_header="Type: ".$e_type;
    
    

           
	
    $sql_request=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,title,ref_id,from_date,e_category,e_department FROM  tv_academic_event  where  del =1  AND e_type='$e_type_id' AND MONTH(from_date) = MONTH('$e_date') AND YEAR(from_date) = YEAR('$e_date') ORDER BY from_date ASC " );
    $sno=1;
     $event_table=' <table class="table table-hover" id="sample_participate">
                                <thead>
                                    <tr>
                                        <th rowspan="2" style="background-color:#CCC;">#</th>
                                        <th rowspan="2" style="background-color:#DDD;">Date & Time</th>
                                        <th rowspan="2" style="background-color:#DDD;">Event</th>
                                         <th rowspan="2" style="background-color:#DDD;">Chair Person</th>
                                        <th rowspan="2" style="background-color:#DDD;">Status</th>
                                        </thead>';
    while(($row_section=mysqli_fetch_array($sql_request))!=false)
       {
         $event_tid=$row_section[0];
         $event_title=$row_section[1];
         $event_rid=$row_section[2];
         $event_date=$row_section[3];
         $event_category=$row_section[4];
         $event_department=$row_section[5];
       
         $committee_list=explode(',',$event_department);
         
          $com_str='';
                foreach($committee_list as $cid){ 
                    if(substr($cid,0,2)=='c_' ) 
                        $com_str.=" committee_id='".substr($cid,2)."' OR";    
                } 
                 $e_staff_id=''; 
                if($com_str)
                {
                $com_str= " AND (".substr($com_str,0,-2).") "; 
                
      $sql_staff="SELECT * FROM t_committee_member WHERE del=1  $com_str AND (DATE('$event_date') >=DATE(from_date) AND DATE('$event_date') <= DATE(to_date))";
      //echo $sql_staff;
        $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
        $row_staff=mysqli_fetch_array($result_staff); 
        $e_id=$row_staff['id'];
        $e_staff_id=$row_staff['staff_id'];
        $staff_name=$staff_name_array[$e_staff_id];
                }
         
         $query_t2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status FROM  t_task_allocation  where  del =1  AND id=$event_rid") ;
         $row_t2=mysqli_fetch_array($query_t2);
         $event_status=$row_t2[0];
         
         
         $event_table.=' <tr class="odd gradeX">
                         <td>'.$sno.'</td>
                         <td>'.date('d-m-Y H:i',strtotime($event_date)).'</td>
                         <td>'.$event_title.'</td>
                         <td>'.($e_staff_id?$staff_name_array[$e_staff_id]:'--').'</td>
                         <td>'.$event_status.'</td>
                         </tr>';
  $sno++;
       } 
       $event_table.='</table>';
  
  }
  

 echo $event_header.'^^^^^'.$event_table;

?>
