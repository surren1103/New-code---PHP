<?PHP  
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
$a_username=$_SESSION['suclgusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include('widget.php');
//include_once('log.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
 $request_status=0;
 $bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
 $final_attendance_status='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Invalid Student ID... </div>';
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $flag=$_REQUEST['flag'];
if($flag==1)
{
 //echo "^^^".$flag;
    //$form_reset=$_POST['form_reset'];
/*if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;*/
//$st_id=$_SESSION['current_staffid'];
//$session_id=$_SESSION['current_session'];


$sql_search="SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id, A.academic_year, A.father_name, A.door_no, A.street, A.post, A.taluk, A.district, A.state, A.pincode, A.uregister_no,A.id FROM student_profile_tb AS A  WHERE A.del=1 AND A.register_no='$a_username' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND A.del=1";
// AND B.staff_id='$st_id' AND B.id='$session_id'  INNER JOIN att_access_tb AS B ON A.id = B.staff_id
//echo $sql_search;

$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
{
   
    
$c_cat=$_POST['cat'];
$c_scat=$_POST['scat'];
$c_pc_list=$_POST['pc_list'];
$c_cat=addslashes($c_cat);
$c_scat=addslashes($c_scat);
$pc_list='';
$final_error_msg='';
$sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1 AND id='$c_scat' ";
$result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
$row_subc=mysqli_fetch_array($result_subc);
$r_certificate_name=$row_subc['name'];
$r_certificate_format=$row_subc['c_format'];
  
  
  $sql_profile="SELECT id FROM  student_profile_tb WHERE  del=1 AND register_no='$a_username' ";
$result_profile=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_profile);
$row_profile=mysqli_fetch_array($result_profile);
$st_id=$row_profile['id'];
//echo "&&".$st_id;
  
if($c_cat=='' || $c_scat=='' || ($r_certificate_format=='photocopy' && sizeof($c_pc_list)==0))
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Please fill all fields...  </div>';
} 
if($final_error_msg=='')
{
  $sql_lcheck=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM certificate_receipt_tb WHERE del=1 AND apply_for='$c_scat' AND student_id='$st_id' AND status=0");
  if(mysqli_num_rows($sql_lcheck)>0)
  {
  $final_error_msg='<div class="alert alert-block alert-danger fade in">
  <button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
  Request already exist...  </div>';
 }
}
if($final_error_msg=='')
{
$row_search=mysqli_fetch_array($result_search);
$staff_id=$row_search[0];
$staff_name=$row_search[1];
$staff_initial=$row_search[2];
$staff_title=$row_search[3];
$staff_gender=$row_search[4];
$job_category=$row_search[5];
$staff_image=$row_search[6];
$created_dt=$row_search[7];
$father_name=$row_search[9];
$c_door_no=$row_search[10];
$c_street=$row_search[11];
$c_post=$row_search[12];
$c_taluk=$row_search[13];
$c_district=$row_search[14];
$c_state=$row_search[15];
$c_pincode=$row_search[16];
$c_regno=$row_search[17];


  $application_date=date('Y-m-d');

  include_once("../attendance/assets/barcode/barcode.inc.php");
  include_once("widget_config.php");
  $pre_ref='SUC'.call_rnumber(4);
  $post_ref=call_rnumber(4);
  

  
  $add_type=0;
  $char_str=substr(trim(strtolower($r_certificate_format)),0,4);
  if($char_str=='bona')
  $add_type=1;
  $pc_name_list='';
  if($r_certificate_format=='photocopy')
  { 
   $pc_list=addslashes(implode(',',$c_pc_list));
   $pdstr='';
   foreach($c_pc_list as $pid)
   {
	   $pdstr.=" id='$pid' OR";
   }
   if($pdstr)
   {
	   $pdstr=" AND (".substr($pdstr,0,-2).")"; 
       $sql_pc=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT GROUP_CONCAT( category_name SEPARATOR ", ") FROM  master_setup WHERE del=1 '.$pdstr.' ORDER BY category_order ASC'));
	   $pc_name_list=' for '.$sql_pc[0];
   }	   
    
  }

    

  $sql_rel1="INSERT INTO certificate_receipt_tb(application_no, student_id, application_date, apply_for, req_reference, address_type, apply_reason, created_dt, created_ip, created_by) SELECT (application_no+1), '$st_id', '$application_date', '$c_scat', CONCAT('$pre_ref', (id+1) ,'$post_ref'),  '$add_type', '$pc_list', '$a_user_dt', '$a_user_ip', '$a_username' FROM certificate_receipt_tb WHERE del=1  ORDER BY application_no+0 DESC LIMIT 0,1";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_rel1);
  
  if($result)
  {
    $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, application_no, req_reference FROM certificate_receipt_tb WHERE del=1 AND student_id='".$st_id."' AND application_date='".$application_date."'  AND apply_for='".$c_scat."'  AND created_dt='".$a_user_dt."' AND created_ip='".$a_user_ip."' AND created_by='".$a_username."' "));
    $ref_id=$row_request[0];
    $receipt_id='CR'.$row_request[1];
    $receipt_ref=$row_request[2];
    $total_leave_type=array();
    $allocated_period='';

    $b_data=$receipt_ref;
    if($b_data){
    $bar= new BARCODE();
    if($bar==false)
    {
    die($bar->error());
    }
    $barnumber=$b_data;  // Data
    $encode='CODE128';
    $bar->setSymblogy($encode);
    $bar->setHeight(28);  // Height
    $bar->setScale(2);    // Scale
    $bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
    $return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
    $barcode_image="<img src='../attendance/assets/barcode/img/$b_data.png' class='barcode' />";
    }

    $log_object=array('certificate_request','Add','Successful',$receipt_id,$a_user_dt,$a_user_ip,$a_user_os,$st_id);
    insert_log($log_object);

    /////////////////////////////Set Certificate Request Format////////////////////////////
    if(substr(trim($c_door_no),-1)==',') $c_door_no=substr(trim($c_door_no),0,-1);
    if(substr(trim($c_street),-1)==',') $c_street=substr(trim($c_street),0,-1);
    if(substr(trim($c_post),-1)==',') $c_post=substr(trim($c_post),0,-1);
    if(substr(trim($c_taluk),-1)==',') $c_taluk=substr(trim($c_taluk),0,-1);
    if(substr(trim($c_district),-1)==',') $c_district=substr(trim($c_district),0,-1);
    if(substr(trim($c_state),-1)==',') $c_state=substr(trim($c_state),0,-1);
    if(substr(trim($c_pincode),-1)==',') $c_pincode=substr(trim($c_pincode),0,-1);

    $caddress='';
    if(trim($c_door_no)) $caddress.=trim($c_door_no).', ';
    if(trim($c_street)) $caddress.=trim($c_street).', ';
    if(trim($c_post)) $caddress.=trim($c_post).', ';
    if(trim($c_taluk)) $caddress.=trim($c_taluk).', ';
    if(trim($c_district)) $caddress.=trim($c_district).', ';
    if(trim($c_state)) $caddress.=trim($c_state).', ';
    if(trim($c_pincode)) $caddress.=trim($c_pincode).', ';
    if($caddress)
    $caddress=substr($caddress,0,-2).'.';
    if(strtolower($staff_gender)=='female')
    $f_relation='D/o';
    else if(strtolower($staff_gender)=='male')
    $f_relation='S/o';
    else
    $f_relation='D/o (or) S/o';


    if($staff_title)$staff_title.='. ';
    $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
    $current_date=date("Y-m-d");

    $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name, course_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$job_category.'"'));
    $degree_name=$row_cat['degree_name'];
    $department_name=$row_cat['department_short_name'];
    $course_name=$row_cat['course_name'];
    if(trim($department_name))
    $department_name=' - '.$department_name;
    else
    $department_name='';
    $job_designation=$degree_name.$department_name;

    $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
    $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    $row_c_academic=mysqli_fetch_array($result_c_academic);
    $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
    $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
    $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
    $ac_year=$academic_year_array[$course_name]['regular'];
    $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
    if($course_name=='U.G'){
        $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$course_name]['additional']."' AND academic_batch='additional'))"; 
    }
 
    $sql_subc="SELECT * FROM  student_academic_tb WHERE  del=1 AND s_id='$st_id' AND course_id='$job_category' $ac_year_string ORDER BY academic_year DESC, academic_batch DESC"; 
    $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
    $row_subc=mysqli_fetch_array($result_subc);
    $r_current_year=$row_subc['current_year'];
    $r_academic_year=$row_subc['academic_year'];
    $r_academic_type=$row_subc['academic_batch'];
      
      
    $additional_batch_str=($r_academic_type=='additional'?' (Additional)':'');
      
 
    $header_details='
    <p class="name fees_table"  style="padding:5px 5px 0px;">
    Roll No. <strong>'.$staff_id.'</strong></p>
    <p class="name"  style="padding:0px 5px;">
    <strong>'.stripslashes($staff_name).'</strong> (Reg.No. <strong>'.$c_regno.'</strong>)
    </p> <p class="address1" style="padding:0px 5px;">
    '.$f_relation.' '.stripslashes($father_name).'
    <br>
    Address: '.stripslashes($caddress).'
     </p>
     
    ';
    $r_certificate_details='';
    $f_signature='Principal';
    if($r_certificate_format=='tc')
    {
      $r_certificate_details=' AS I am undergoing Internship Training / Completed CRI, in our RIT,  in need of bonafide certificate for the purpose of getting <strong>'.$r_certificate_name.'</strong>.';
    }
    else if($r_certificate_format=='it')
    {
      $r_certificate_details=' AS I am studying <strong>'.convertNYear($r_current_year, $course_name).'</strong> year <strong>'.$job_designation.'</strong>'.$additional_batch_str.' on <strong>'.$r_academic_year.'</strong> in our RIT,  in need of <strong>IT certificate</strong> for claiming Income Tax.';
      $f_signature='Account Manager';
    }
	else if($r_certificate_format=='photocopy')
	{ 
      $r_certificate_details=' AS I am studying <strong>'.convertNYear($r_current_year, $course_name).'</strong> year <strong>'.$job_designation.'</strong>'.$additional_batch_str.' on <strong>'.$r_academic_year.'</strong> in our RIT,  in need <strong>'.$r_certificate_name.'</strong>'.$pc_name_list.'.';
	}
    else
    {
      $r_certificate_details=' AS I am studying <strong>'.convertNYear($r_current_year, $course_name).'</strong> year <strong>'.$job_designation.'</strong>'.$additional_batch_str.' on <strong>'.$r_academic_year.'</strong> in our RIT,  in need of bonafide certificate for the purpose of  <strong>'.$r_certificate_name.'</strong>.';
    }





        $final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
          <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
        	<tbody><tr> <td  valign="top"><div id="top">
        	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr><td height="92" valign="middle" align="center"><p class="company">RIT </p>
<p class="company1">RIT & Hospital</p>
            <p class="address"> (A Unit of ACMEC Trust)</p>
            <p class="address1"> Kuthambakkam,Chennai, Tamil Nadu - 603319.</p></td>
        	  </tr></tbody></table>
        	  </div></td>
        	</tr>
        	<tr><td height="40"align="center" valign="middle" ><p class="receipt">Certificate Request</p>
 <p class="name" style="padding:5px;"><strong>'.$receipt_id.'</strong></p></td></tr>
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:5px;">Applied on '.date('d-m-Y h:i a',strtotime($a_user_dt)).'</p></td></tr>
          <tr> <td  > '.$header_details.'
           </td>
        	</tr>
        	<tr><td height="30" align="left" valign="top"><br><p class=" address" style="padding:0px 5px;">Sir/Madam,</p><p class="address" style="padding:5px;"> '.$r_certificate_details.'</p></td></tr>
        	<tr><td height="60" align="left" valign="top"> <p class="fees_table name">Remarks: </p></td></tr>
        	<tr> <td > <table border="0" cellpadding="0" cellspacing="0" width="100%" height="60">
          <tbody>
          <tr>
          <td align="left" width="50%" valign="bottom"><p class="content"> </p></td>
            <td align="center" width="50%" valign="bottom"><p class="content">Student<small><br>Sign with date</small></p></td>
          </tr>
          </tbody></table>
          <table class="fees_table" width="100%" height="100" cellspacing="0" cellpadding="0" border="0">
          <tbody>
          <tr>
          <td width="30%" valign="bottom" align="center"><p class="content">'.$f_signature.'<small><br>Sign with date</small></p></td>
          <td width="35%" valign="bottom" align="center"><p class="content">Student Section<small><br>Sign with date</small></p></td>
          <td width="35%" valign="bottom" align="center"><p class="content">Receives<small><br>Sign with date</small></p></td>
          </tr>
          </tbody></table>


 </td>
        	</tr>

          <tr><td height="30" align="left" >'.$barcode_image.' </td> 	</tr>
        	<tr><td height="30" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;">
<p class="fees_table name-small"> Knowledge coming from experience is more important than knowledge coming from education alone. - Amma</p> </td></tr>
<tr><td height="40" align="left" valign="bottom" style="bottom-border:dotted 1px #f4f4f4;"> - </td></tr>
          </tbody></table>
        </div>';
        $request_status=1;
  }
}
else {
  $final_attendance_status=$final_error_msg;
  $request_status=2;
}
 }
 }
 }
 echo $request_status.'^^^^^'.$final_attendance_status;


 function convertNYear($year, $ctype='1')
 {
 if(strtolower($ctype)=="u.g")
 $year_label_array=array('','I','II','III','Final','Int.','VI','VII','VIII','IX','X');
 else if(strtolower($ctype)=="p.g")
 $year_label_array=array('','I','II','Final','IV','V','VI','VII','VIII','IX','X');
 else
 $year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');

 return $year_label_array[$year];
 }
?>
