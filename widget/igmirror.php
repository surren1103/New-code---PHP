<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
date_default_timezone_set('Asia/Kolkata');
include('widget.php');

function staff_attendance($current_date)
{
  $total_staff_count=0;
  $total_in_count=0;
  $total_out_count=0;
  include_once('staff_attendance.php');
 
 
  $category_wise_att=array();
  $total_att_array=array(); 
  $sql_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  A.id , A.staff_id, A.att_category, B.category_sname, B.id
  FROM staff_profile_tb AS A
  INNER JOIN edu_setup_tb AS B ON A.job_category = B.id
  WHERE A.del =1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$current_date')
  AND B.category = 'Category'
  AND B.category_name!='hostel'
  AND B.category_name!='Teaching Basic Science'
  AND B.category_name!='College Support'   ORDER BY B.category_order ASC ");
  while(($row_staff=mysqli_fetch_array($sql_staff))!=false)
  {
    $st_id=$row_staff[0];
    $staff_id=$row_staff[1];
    $att_category=$row_staff[2];
    $category_name=$row_staff[3];
    $cat_id=$row_staff[4];

    $late_permission=getLPTime($att_category);
    $attendance_status=getAttendance($st_id,$staff_id,$current_date,$late_permission,'actual');

    $category_wise_att[$cat_id]['name']=$category_name;
    $category_wise_att[$cat_id]['total']++; 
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
    if($attendance_status['m']=='a')$category_wise_att[$cat_id]['f_absent']++;
    if($attendance_status['e']=='a')$category_wise_att[$cat_id]['a_absent']++;



  }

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
    $total_att_array['f_approve']+=$c_details['f_approve'];
    $total_att_array['a_approve']+=$c_details['a_approve'];
    $total_att_array['f_leave']+=$c_details['f_leave'];
    $total_att_array['a_leave']+=$c_details['a_leave'];
if($c_details['w']>0)
$attendance_details.=$c_details['name'].': '.($c_details['in']+0).'<small>In,</small> '.($c_details['out']+0).'<small>Out</small> of '.($c_details['w']+0).'||';


     

  }
   if($attendance_details)
  $attendance_details='Total: '.($total_att_array['in']+0).'<small>In,</small> '.($total_att_array['out']+0).'<small>Out</small> of '.($total_att_array['w']+0).'||'.substr($attendance_details,0,-2);
 

    
return $attendance_details;
}
if($_REQUEST['id']=='oushdfuph4253dfopuahdfsuosdfnlnmsd')
echo staff_attendance(date('Y-m-d'));

?>
