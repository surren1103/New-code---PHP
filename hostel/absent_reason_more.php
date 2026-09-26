<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}
$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php'); 
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
 $request_status=0;
 $final_attendance_status='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid Staff ID: <strong>'.$staff_id.'</strong> </div>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $staff_id=$_REQUEST['staff_id'];
 $flag=$_REQUEST['flag'];
 $msg=$_REQUEST['msg'];
 if($flag==1)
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


	 $sql_search="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$staff_id' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') ORDER BY created_dt DESC";
	$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
	if(mysqli_num_rows($result_search)>0)
	{
	$row_search=mysqli_fetch_array($result_search);
	$st_id=$row_search['id'];
	$staff_id=$row_search['staff_id'];
	$staff_name=$row_search['staff_name'];
	$job_category=$row_search['job_category'];
	$designation=$row_search['designation'];
	$staff_photo=$row_search['staff_photo'];
	$staff_gender=$row_search['staff_gender'];
	$att_category=$row_search['att_category'];
	$payroll_type=$row_search['payroll_type'];
	$t_date=date('Y-m-d',strtotime($a_user_dt));
	$current_time=date('H:i',strtotime($a_user_dt));
	$c_day=date('l',strtotime($a_user_dt));

  if($msg=='-')
 	{
 	if($staff_photo!='')
 			 $msg1 =  "../school/staff_images/$staff_photo";
 			 else
 			 {
 			 if($staff_gender=='Male')
 			$msg1="img/empty_male.png";
 			else
 			$msg1="img/empty_female.png";
 			}

 	}
 	else if($msg)
 	$msg1='attimg/'.date('ym').'/'.$msg;
 	$final_attendance_status='<section class="panel">
  <input type="hidden" name="req_staff_id" id="req_staff_id" value="'.$staff_id.'">
  <input type="hidden" name="req_staff_img" id="req_staff_img" value="'.$msg.'">
  <input type="hidden" name="req_time" id="req_time" value="'.strtotime($a_user_dt).'">
   <div class="twt-feed blue-bg">
   <h1>'.stripslashes($staff_name).'</h1>
   <p>'.$staff_id.' | '.stripslashes($job_category).'</p>
   <a href="#"><img src="'.$msg1.'" ></a>
   </div><div class="weather-category twt-category">
   <ul class="nav nav-pills nav-stacked">
   <li> <i class="icon-time"></i> '.date('d M Y h:i a',strtotime($a_user_dt)).'</li>
   </ul>  </div></section>';
   $request_status=1;

	}
 }


 }
 echo $request_status.'^^^^^'.$final_attendance_status;
?>
