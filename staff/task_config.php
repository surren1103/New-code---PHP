<?PHP  
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['stclgusername_login'];
include_once("config.php");

if(!function_exists('getMemberCurrent'))
{ 
$sql='SELECT * FROM t_project_setup WHERE id=1';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$row=mysqli_fetch_array($result);
$s_member_name=$row['member_name'];
$s_miscellaneous=$row['miscellaneous'];
$s_working_hour=$row['working_hour'];
$s_working_comments=$row['working_comments'];
$s_working_inout=$row['working_inout'];

$s_status_color_1=$row['status_color_1'];
$s_status_color_2=$row['status_color_2'];
$s_status_color_3=$row['status_color_3'];
$s_astatus_color_1=$row['astatus_color_1'];
$s_astatus_color_2=$row['astatus_color_2'];
$s_astatus_color_3=$row['astatus_color_3'];
$s_ostatus_color_1=$row['ostatus_color_1'];
$s_ostatus_color_2=$row['ostatus_color_2'];
$s_ostatus_color_3=$row['ostatus_color_3'];
$s_ostatus_color_4=$row['ostatus_color_4'];
$s_pstatus_color_1=$row['pstatus_color_1'];
$s_pstatus_color_2=$row['pstatus_color_2'];
$s_pstatus_color_3=$row['pstatus_color_3'];
$s_dstatus_color_1=$row['dstatus_color_1'];
$s_dstatus_color_2=$row['dstatus_color_2'];
$s_dstatus_color_3=$row['dstatus_color_3'];
$s_job_id=$row['job_id'];



 
define('MEMBER_NLABEL',$s_member_name);
define('JOB_ID',$s_job_id);
define('MISCELLANEOUS',$s_miscellaneous);
define('WORKING_HOURS',$s_working_hour);
define('WORKING_COMMENTS',$s_working_comments);
define('WORKING_INOUT',$s_working_inout);
define('STATUS_COMP',$s_status_color_1);
define('STATUS_YNS',$s_status_color_2);
define('STATUS_PC',$s_status_color_3);
define('APP_COMP',$s_astatus_color_1);
define('APP_YNS',$s_astatus_color_2);
define('APP_PC',$s_astatus_color_3);
define('OC_OPEN',$s_ostatus_color_1);
define('OC_ONHOLD',$s_ostatus_color_2);
define('OC_COMP',$s_ostatus_color_3);
define('OC_CANCEL',$s_ostatus_color_4);
define('PR_HIGH',$s_pstatus_color_1);
define('PR_MEDIUM',$s_pstatus_color_2);
define('PR_LOW',$s_pstatus_color_3);
define('DAY_LAST',$s_dstatus_color_1);
define('DAY_REMAIN',$s_dstatus_color_2);
define('DAY_OD',$s_dstatus_color_3);

function getMemberCurrent($a_username)
{
    //if(strtolower($_SESSION['access_type'])=='admin')$a_username='10000';
	$c_date=date('Y-m-d');
	$sql_log="SELECT * from  staff_profile_tb where staff_id ='$a_username' AND del=1";
	$result_log=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_log);
	$email_postion_search_temp='';
	if($result_log)
	{
	$rows_log = mysqli_fetch_array($result_log);
	$bs_sid = $rows_log['id'];
	$bs_job_category = $rows_log['job_category'];
 
	$sql_desig=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT department, designation  FROM  staff_designation_tb WHERE del=1 AND staff_id='$bs_sid' AND from_date <= '$c_date' AND (to_date = '0000-00-00' OR to_date >= '$c_date') ");  
	while(($row_desig=mysqli_fetch_array($sql_desig))!=false)
	{
		$r_dept=$row_desig[0];
		$r_desig=$row_desig[1]; 
		$email_postion_search_temp.=' (department_from="'.$r_dept.'" AND designation_from="'.$r_desig.'" AND (category_from="'.$bs_job_category.'" OR category_from="All")) OR'; 
	}
	if($email_postion_search_temp)
		$email_postion_search_temp=' AND ('.substr($email_postion_search_temp,0,-2).')'; 
	}

	return $email_postion_search_temp;
}
}
 
if(!function_exists('memberString'))
{ 
function memberString($email_postion_search_str, $a_username, $c_date)
{
$comm_member_search_str='';				 
if($email_postion_search_str) {
$sql_mem="SELECT category_to, designation_to, department_to FROM  t_task_reporting WHERE del=1 $email_postion_search_str"; 
$result_mem=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_mem);												  
while(($row_mem=mysqli_fetch_array($result_mem))!=false)
{
$category_to=$row_mem['category_to'];
$designation_to=$row_mem['designation_to'];
$department_to=$row_mem['department_to'];

$department_to_str='';
 
if($category_to!='All')
$comm_member_search_str.='( B.department="'.$department_to.'" AND B.designation="'.$designation_to.'" AND A.job_category="'.$category_to.'" ) OR ';
else
$comm_member_search_str.='( B.department="'.$department_to.'" AND B.designation="'.$designation_to.'" ) OR '; 
}
}
if($comm_member_search_str) 
$comm_member_search_str=' AND (( '.substr($comm_member_search_str,0,-4).' ) OR A.staff_id="'.$a_username.'") '; 
else 
$comm_member_search_str=' AND A.staff_id="'.$a_username.'" ';

$sql="SELECT DISTINCT(A.staff_id)  FROM  staff_profile_tb AS A inner join  staff_designation_tb AS B ON A.id=B.staff_id  WHERE A.del=1  AND B.del=1  AND B.from_date <= '$c_date' AND ( B.to_date = '0000-00-00' OR B.to_date >= '$c_date') $comm_member_search_str";  
  
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql); 
$member_name_filter_str='';
$member_name_filter_str1='';
while(($row_section=mysqli_fetch_array($result))!=false)
{			 
$mid=$row_section['staff_id'];  
$member_name_filter_str.=' created_by="'.$mid.'" OR';
$member_name_filter_str1.=' staff_id="'.$mid.'" OR';
} 
    

$member_name_filter_str='';
$member_name_filter_str1='';
    
if($member_name_filter_str) 
$fresult[0]=' AND ( '.substr($member_name_filter_str,0,-2).' ) '; 
if($member_name_filter_str1) 
$fresult[1]=' AND ( '.substr($member_name_filter_str1,0,-2).' ) '; 
return $fresult;
}
}

if(!function_exists('memberProfile'))
{ 
function memberProfile($member_id, $member_sql)
{
if($member_id)
{
$sql_section='SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id="'.$member_id.'"';	
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
$row_section=mysqli_fetch_array($result_section);
$member_id=$row_section['staff_id'];
$member_name=$row_section['staff_name'];
$member_initial=$row_section['staff_initial'];
 

$member_name=stripslashes(trim($member_name.' '.$member_initial));
$final_result[0]=$member_id;
if(MEMBER_NLABEL==3)
$final_result[1]=trim($member_id.' - '.$member_name);
else if(MEMBER_NLABEL==2)
$final_result[1]=trim($member_name);
else
$final_result[1]=trim($member_id);
return $final_result;
}
else if($member_sql)
{ 
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $member_sql); 
$final_result=array();
while(($row_section=mysqli_fetch_array($result_section))!=false)
{			 
$member_id=$row_section['staff_id'];
$member_name=$row_section['staff_name'];
$member_initial=$row_section['staff_initial'];

$member_name=stripslashes(trim($member_name.' '.$member_initial));
if(MEMBER_NLABEL==3)
$final_result[$member_id]=trim($member_id.'  '.$member_name);
else if(MEMBER_NLABEL==2)
$final_result[$member_id]=trim($member_name);
else
$final_result[$member_id]=trim($member_id);
}
return $final_result;
} 
}
}

if(!function_exists('getSTask'))
{ 
function getSTask(){
    $g_stask_list=array();
    $sql_chapter='SELECT id, title, t_format FROM  t_task_type WHERE del=1 AND t_type="report" ORDER BY t_order ASC';
    $result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter); 
    while(($row_chapter=mysqli_fetch_array($result_chapter))!=false)
    {			
        $u_id=$row_chapter['id'];  
        $t_format=$row_chapter['t_format'];
        $g_stask_list[$u_id]=$t_format;
    }
    return $g_stask_list;
}
}
if(!function_exists('checkSTask'))
{ 
function checkSTask($tid, $cur_date, $task_details){
    
    $f_status=0;
    if($tid<2 || !$tid)
        $f_status=1;
    else{
        if($tid==3){
            if(strtotime($cur_date)>=strtotime($task_details['target_date'])){
               $f_status=1; 
            }
        }
    } 
    return $f_status; 
}
}

if(!function_exists('getDesignation'))
{ 
function getDesignation($st_id,$task_date_ref){
    
   
    $sql_section=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.name FROM staff_desg_master AS A INNER JOIN staff_designation_tb AS B ON A.id=B.designation INNER JOIN staff_profile_tb AS C ON B.staff_id=C.id WHERE  A.del=1 AND B.del=1 AND C.del=1 AND C.staff_id='$st_id' AND (B.to_date='0000-00-00' OR to_date>'$task_date_ref') ORDER BY A.id DESC"));
    return $sql_section[0];         
}
}

?>