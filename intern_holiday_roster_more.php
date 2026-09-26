<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 

$flag=$_REQUEST['flag'];
$cid=$_REQUEST['cid']; 

$fresult[0]=0;
$student_reg_list='';
if($flag=1 && $cid){
    $clist=explode(',',$cid);
    foreach($clist as $cname){
        $ctmp=explode('___',$cname);
        $course_id=$ctmp[0];
        $a_year=$ctmp[1];
        $a_type=$ctmp[2];
        $a_batch=$ctmp[3];
         
        $sql_sub=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT roll_no  FROM basic_subject_batch_tb WHERE del=1 AND course_id="'.$course_id.'" AND academic_year="'.$a_year.'"  AND academic_type="'.$a_type.'"  AND batch_no="'.$a_batch.'"  AND current_year="5"  ')); 
        $student_reg_list.=$sql_sub[0].',';
        
    }
}
if($student_reg_list){
  $fresult[0]=1;
  $fresult[1]=substr($student_reg_list,0,-1);
} 
echo json_encode($fresult);

?>
