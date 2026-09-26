<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$a_username' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$st_id=$row_search['id'];


$fresult[0]=0;
if($_SERVER['REQUEST_METHOD']=='POST')
{
     $cid_ref=$_POST['cid'];
     $c_ayear_ref=$_POST['c_ayear'];
     $c_cyear_ref=$_POST['c_cyear'];
     $c_sid_ref=$_POST['c_sid'];
     $c_atype_ref=$_POST['c_atype'];
     $c_staff_ref=$_POST['c_staff'];
     $rowid_ref=$_POST['rowid'];
     $cid_ref=addslashes(trim($cid_ref));
     $c_ayear_ref=addslashes(trim($c_ayear_ref));
     $c_cyear_ref=addslashes(trim($c_cyear_ref));
     $c_sid_ref=addslashes(trim($c_sid_ref));
     $c_atype_ref=addslashes(trim($c_atype_ref));
     $c_staff_ref=addslashes(trim($c_staff_ref));
     $rowid_ref=addslashes(trim($rowid_ref));
     if($cid_ref && $c_ayear_ref && $c_cyear_ref && $c_sid_ref && $c_atype_ref && $c_staff_ref==$st_id && $rowid_ref){

     $t_date_ref=$_POST['t_date'];
     $t_period_ref=$_POST['t_period'];
     $alter_staff_ref=$_POST['alter_staff'];

     $t_topics='t_topics_'.$rowid_ref;
     $t_topics_tmp=$_POST[$t_topics];
     $t_topics_ref=implode(',',$t_topics_tmp);

     $t_type='t_type_'.$rowid_ref;
     $t_type_tmp=$_POST[$t_type];
     $t_type_ref=implode(',',$t_type_tmp);
     $t_topics_ref=addslashes($t_topics_ref);
     $t_type_ref=addslashes($t_type_ref);
     $cur_date=addslashes($t_date_ref[$rowid_ref]);
     $att_period=addslashes($t_period_ref[$rowid_ref]);
     $alter_staff=addslashes($alter_staff_ref[$rowid_ref]);

     $sql_lp=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM lesson_plan WHERE del=1 AND  course_id='$cid_ref' AND academic_year='$c_ayear_ref' AND current_year='$c_cyear_ref' AND academic_type='$c_atype_ref' AND subject_id='$c_sid_ref' AND staff_id='$st_id' AND t_date='$cur_date' AND t_period ='$att_period'");
     $row_lp=mysqli_fetch_array($sql_lp);
     $ref_id=$row_lp[0];
     if($ref_id=='')
     {
          $sql_query="INSERT INTO lesson_plan(course_id, academic_year, current_year, academic_type, subject_id, staff_id, t_date, t_period, t_type, t_topic, t_assign,  created_dt, created_ip, created_by) VALUES ('$cid_ref', '$c_ayear_ref', '$c_cyear_ref', '$c_atype_ref', '$c_sid_ref', '$st_id', '$cur_date', '$att_period', '$t_type_ref', '$t_topics_ref', '$alter_staff',  '$a_user_dt', '$a_user_ip', '$a_username') ";
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
     }
     else if($ref_id)
     {
          $sql_query='UPDATE lesson_plan SET
          course_id= "'.$cid_ref.'",
          academic_year= "'.$c_ayear_ref.'",
          current_year= "'.$c_cyear_ref.'",
          academic_type="'.$c_atype_ref.'",
          subject_id= "'.$c_sid_ref.'",
          staff_id= "'.$st_id.'",
          t_date= "'.$cur_date.'",
          t_period= "'.$att_period.'",
          t_type= "'.$t_type_ref.'",
          t_topic= "'.$t_topics_ref.'",
          t_assign= "'.$alter_staff.'",
          updated_by= "'.$a_username.'",
          updated_ip= "'.$a_user_ip.'",
          updated_dt = "'.$a_user_dt.'"
          where id ="'.$ref_id.'"';
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
     }

     if($result)
     {
     $fresult[0]=1;
     $log_object=array($url_ref,'Update','Successful',$c_sid_ref.', '.$st_id.', '.$cur_date.', '.$att_period,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
     insert_log($log_object);
     }


     }

}
echo json_encode($fresult);


?>
