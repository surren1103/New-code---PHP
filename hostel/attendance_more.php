<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}
$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
//////////////Log////////////
include_once('config.php');
include_once('log.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $flag=$_REQUEST['flag'];
 if($flag==1){
 $_SESSION['current_staffid']='';
 $_SESSION['current_session']='';
 $_SESSION['current_stype']='';

 $staff_id=$_REQUEST['staff_id'];
 $msg=$_REQUEST['msg'];
 if(IDCARD_YEAR!='')
 {
 if(substr($staff_id,0,IDCARD_LEN)==IDCARD_YEAR)
 {
 $s_type='staff';
 $staff_id=substr($staff_id,IDCARD_LEN);
 }
 else if(substr($staff_id,0,SIDCARD_LEN)==SIDCARD_YEAR)
 {
 $s_type='student';
 $staff_id=substr($staff_id,SIDCARD_LEN);
 }
 else
 $staff_id='';
 }

 $final_attendance_status='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid ID...</strong> </div>';
$f_status=0;
 if($flag==1 && $staff_id && $s_type)
 {
   $msg='-';
   if($GLOBALS['HTTP_RAW_POST_DATA'])
   {
     $rand=rand(00000,99999).date('dmyHis');
     $img_path= "attimg/".date('ym');
     if (!file_exists($img_path)) { mkdir($img_path); }
     $filename = $rand;
     // Get the data
     $imageData=$GLOBALS['HTTP_RAW_POST_DATA'];
     $imageData1=explode('base64,',$imageData);
     $data = base64_decode($imageData1[1]);
     $image = imagecreatefromstring($data);
     if(substr($imageData,0,16)=='data:image/jpeg;')
     {
       $filename=$filename.'.jpg';
       $full_path=$img_path.'/'.$filename;
       header('Content-Type: image/jpeg');
       imagejpeg($image,$full_path,60);
       $msg=$filename;
     }
     else if(substr($imageData,0,15)=='data:image/gif;')
     {
     $filename=$filename.'.gif';
     $full_path=$img_path.'/'.$filename;
     header('Content-Type: image/gif');
     imagegif($image,$full_path,60);
     $msg=$filename;
     }
     else if(substr($imageData,0,15)=='data:image/png;')
     {
     $filename=$filename.'.png';
     $full_path=$img_path.'/'.$filename;
     header('Content-Type: image/png');
     imagepng($image,$full_path,6);
     $msg=$filename;
     }
   }
    if($s_type=='staff')
    $sql_search="SELECT id, job_category FROM staff_profile_tb WHERE del=1 AND staff_id='$staff_id' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ORDER BY created_dt DESC";
    else
    $sql_search="SELECT A.id, A.course_id FROM student_profile_tb AS A INNER JOIN student_hostel_tb AS B ON A.id= B.s_id WHERE A.del=1 AND A.register_no='$staff_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del =1 AND (B.hostel_discontinue !=1) AND B.from_month<=DATE(NOW()) AND (B.to_month > DATE(NOW()) OR B.to_month='0000-00-00')ORDER BY A.created_dt DESC";
    
    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    if(mysqli_num_rows($result_search)>0)
    {
    $row_search=mysqli_fetch_array($result_search);
    $st_id=$row_search[0];
    $st_cat=$row_search[1];
    $access_error_message='';
    if($s_type=='staff')
    {
      $cday=strtolower(date('l'));
      $ctime=date('H:i:s');
      $sql_access=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM access_machine WHERE del=1 AND staff_cat='$st_cat' AND days='$cday' AND (from_time<='$ctime' AND to_time>='$ctime')"));
      if($sql_access==0)
      {
        $sql_access=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT from_time, to_time  FROM access_machine WHERE del=1 AND staff_cat='$st_cat' AND days='$cday'");
        while(($row_access=mysqli_fetch_array($sql_access))!=false)
        {
          $af_time=$row_access[0];
          $tf_time=$row_access[1];
          if($af_time && $tf_time && $af_time!='00:00:00' && $tf_time!='00:00:00')
          {
            $af_time=date('Y-m-d').' '.$af_time;
            $tf_time=date('Y-m-d').' '.$tf_time;
            $access_error_message.=date('h:i a',strtotime($af_time)).' to '.date('h:i a',strtotime($tf_time)).', ';
          }
        }
        if($access_error_message)
        $access_error_message='<div class="alert alert-block alert-danger fade in">
        <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Please login from '.substr($access_error_message,0,-2).'</div>';
        else
        $access_error_message='<div class="alert alert-block alert-danger fade in">
        <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button> Today you are not login this application. Please contact Administrator...</div>';

      } 
    }
    if($access_error_message=='')
    {
    $sql_rel1=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO att_access_tb(staff_id, staff_image, s_type, created_dt, created_ip, created_by, del) VALUES ( '$st_id', '$msg', '$s_type', '$a_user_dt', '$a_user_ip', '$a_username', 0)");
    if($sql_rel1)
    {
          $sql='SELECT id  FROM att_access_tb WHERE del=0 AND staff_id="'.$st_id.'" AND staff_image="'.$msg.'" AND s_type="'.$s_type.'" AND created_dt="'.$a_user_dt.'" AND created_ip="'.$a_user_ip.'" AND created_by="'.$a_username.'"  ORDER BY id DESC';
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
          $row=mysqli_fetch_array($result);
          $session_id=$row[0];
          if($session_id)
          {
            $f_status=1;
            $_SESSION['current_staffid']=$st_id;
            $_SESSION['current_session']=$session_id;
            $_SESSION['current_stype']=$s_type;
          }
    }
    else
    {
    $final_attendance_status='<div class="alert alert-block alert-danger fade in">
    <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
    Invalid Staff ID / Student ID... </div>';
    }
    }
    else
    {
    $final_attendance_status=$access_error_message;
    }
    }
  }
  }
  else if ($flag==2) {


    $st_id=$_SESSION['current_staffid'];
    $session_id=$_SESSION['current_session'];
    $pinNumber=$_POST['pinNumber'];
    $f_status=0;
    if(is_numeric($st_id) && $st_id && $pinNumber && is_numeric($pinNumber) && $session_id && is_numeric($session_id)){
    if($_SESSION['current_stype']=='staff')
    $sql_search="SELECT a_pin FROM staff_profile_tb WHERE del=1 AND id='$st_id' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ORDER BY created_dt DESC";
    else
    $sql_search="SELECT a_pin FROM student_profile_tb WHERE del=1 AND id='$st_id' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ORDER BY created_dt DESC";
    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    if(mysqli_num_rows($result_search)>0)
    {
    $row_search=mysqli_fetch_array($result_search);
    $pin_id=$row_search[0];
    if($pin_id==$pinNumber)
    {
      mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE att_access_tb SET del= "1" where id = "'.$session_id.'"');
      $f_status=1;

      $log_object=array('staff_login','Login','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$st_id);
      insert_log($log_object);

    }
    }
    }
    if($f_status==0)
    {
    $final_attendance_status='<div class="alert alert-block alert-danger fade in">
    <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
    Invalid Pin number... </div>';
    $log_object=array('staff_login','Login','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$st_id);
    insert_log($log_object);
    $_SESSION['current_staffid']='';
    $_SESSION['current_session']='';
    $_SESSION['current_stype']='';
    }
  }

 }
 if($f_status==0)
  echo $final_attendance_status;
 else
  echo $f_status;
?>
