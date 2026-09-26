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

 $request_status=0;
 $final_attendance_status='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid Staff ID: <strong>'.$staff_id.'</strong> </div>';
$final_outpass_status='';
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

$sql_c_academic='SELECT * FROM basic_setup_school_tb WHERE del=1 AND current_academic_year=1 ORDER BY current_academic_year DESC';
	$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
	$row_c_academic=mysqli_fetch_array($result_c_academic);
	$academic_year_ref=$row_c_academic['academic_year'];


  $status_staff_id=0;
  $sudent_id=str_replace('bmd','',strtolower($staff_id));
  $final_staff_photo='';
  $final_staff_sign='';
  $final_staff_sign_align='center';
  $sql_student="select A.admission_no, A.student_name, A.student_initial, A.student_photo, B.academic_year, B.class_course, B.section_semester from student_profile_tb as A inner join student_academic_tb as B on A.admission_no=B.admission_no where  A.del=1 AND A.admission_no='$sudent_id' AND (A.releaving_date='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.admission_no='$sudent_id' AND B.academic_year='$academic_year_ref' ";
  $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
  if(mysqli_num_rows($result_student)==1)
  {
  $rows_student=mysqli_fetch_array($result_student);
  $register_no=$rows_student[0];
  $student_name=$rows_student[1];
  $student_initial=$rows_student[2];
  $student_photo=$rows_student[3];
  $academic_year=$rows_student[4];
  $class_name=$rows_student[5];
  $section_name=$rows_student[6];
  $status_staff_id=1;
  $final_staff_sign='Representative<br>Name:<br>Relation:<br>Signature:';
  $final_staff_sign_align='left';


	$staff_id=$register_no;
	$staff_name=trim($student_name.' '.$student_initial);
	$job_category=trim($class_name.' '.$section_name);
  $fpath='../school/student_idcard/'.$register_no.'.png';
  if(file_exists($fpath))
  $final_staff_photo= '<img src="'.$fpath.'" style="float: right;position: relative;margin-top: -80px;margin-left: 10px;" width="80" height="100">';



}
else {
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
 $status_staff_id=1;
  $final_staff_sign='Staff';
 }

}
	if($status_staff_id==1)
	{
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


   $sql_rel1="INSERT INTO att_outpass(staff_id, staff_img,  created_dt, created_ip, created_by) VALUES ( '$staff_id', '$staff_img',   '$a_user_dt', '$a_user_ip', '$a_username')";
   $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
   if($result)
   {
         $final_outpass_status='<div id="container" style="min-height:400px; height:auto;">
           <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
         	<tbody><tr> <td  valign="top"><div id="top">
         	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
           <tbody><tr><td height="92" valign="middle" align="center"><p class="company">BMD Jain School</p>
             <p class="address"> Arihanth Nagar, Kalinjur, <br>
         Vellore, Tamil Nadu - 632006.</p></td>
         	  </tr></tbody></table>
         	  </div></td>
         	</tr>
         	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Out Pass</p></td></tr>
           <tr><td  align="left" valign="middle" ><p class="content3" style="padding: 5px;"><strong>Date :</strong> '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
           <tr> <td  > <p class="name" style="padding:5px;"><strong>'.stripslashes($staff_name).'</strong><br>'.$staff_id.' | '.stripslashes($job_category).' </p>  '.$final_staff_photo.' </td>
         	</tr>
         	<tr> <td >
               <table class="fees_table" border="0" cellpadding="0" cellspacing="0" width="100%" height="140">
         		<tbody>
         		  <tr>
         			<td class="fees_table_td" align="left" bgcolor="#FFFFFF" valign="top" ><p class="name">Reason
         			</p></td>
         		  </tr>
         		</tbody>
         	  </table>
             <table border="0" cellpadding="0" cellspacing="0" width="100%" height="65">
         		<tbody>
         		<tr>
             <td align="'.$final_staff_sign_align.'" height="23" valign="bottom"><p class="content">'.
  $final_staff_sign.'</p></td>
         		  <td align="center" height="23" valign="bottom"><p class="content">Principal</p></td>
         		</tr>
         	  </tbody></table></td>
         	</tr>
        	<tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
           </tbody></table>
         </div>';
         $request_status=1;
   }


	}
 }

 }
 echo $request_status.'^^^^^'.$final_attendance_status.'^^^^^'.$final_outpass_status;
?>
