<?PHP
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;
}
include_once('config.php');
 $flag=$_REQUEST['flag'];
 if($flag==1)
{

	 // Validated as an integer ID (circular_tb.id is int) before any SQL use -
	 // this value previously flowed unsanitized into the query below.
	 $sms_rid=(int)$_REQUEST['sms_rid'];
	    $current_date=date('Y-m-d');
/*******get mobile number********/
 $sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="signature" ORDER BY c_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
        $c_id=$row_section['id'];
        $category_mobile_no=$row_section['mobile_no'];
        $category_name=$row_section['name'];
        $category_mobile_no=stripslashes($category_mobile_no);
        $circular_mobile[$c_id]=$category_mobile_no;
        $circular_name[$c_id]=$category_name;
     }


    $sql_request=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id,title,description,c_signature FROM circular_tb where del=1 AND id='$sms_rid' AND c_status=0 AND to_date > $current_date"));
         $sms_sid=$sql_request[0];
         $sms_staff_title=$sql_request[1];
         $sms_staff_description=$sql_request[2];
         $sms_staff_signature=$sql_request[3];
         $p_s_signature_list=explode(',',$sms_staff_signature);
         $p_s_signature_size=sizeof($p_s_signature_list);
       for($i=0;$i<$p_s_signature_size;$i++){
          $sign_id= $p_s_signature_list[$i];
          $mobile_no.=$circular_mobile[$sign_id].', ';
          $mobile_name.=$circular_name[$sign_id];
       }
    $sms_mobile_no=substr($mobile_no,0,-2);


  //include_once('sms_sender.php');
  include_once('whatsapp_api.php');
  $req_link='RIT.org/cr.php?id='.$sms_sid;
  $template_id='gencircular';
  $sms_message1="Dear ".$mobile_name.",Request Circular for ".$sms_staff_title." to approve click the link ".$req_link." -RIT";


 /* Dear Staff, Request Circular ".$sms_staff_title." to approve click the link ".$req_link." -RIT-CIS*/
  $a_user_dt=date("Y-m-d H:i:s");
  $a_user_ip=$_SERVER['REMOTE_ADDR'];
  $a_username=$_SESSION['empusername_login'];
   $sms_message=array($mobile_name,$sms_staff_title,$req_link);
    $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,'');
    //sendSMS($sms_mobile_no,$sms_message,$template_id,'');
			$sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message,template_id, created_dt,created_ip, created_by) VALUES ('$mobile_name', '$sms_mobile_no', 'Circular', '$sms_message1','$template_id','$a_user_dt', '$a_user_ip', '$a_username')";
          $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			$final_attendance_status='Message sent ';

  }
 $final_attendance_status=$final_attendance_status;

 echo $final_attendance_status;

  if($flag==4)
{

     $r_id=$_REQUEST['rid'];
//   $mcategory_id=$_REQUEST['id'];
//   $r_id=$_REQUEST['rid'];
//     $scategory_details='<select name="scategory['.$r_id.']" id="scategory[]"  class="form-control" onchange="call_mscategory('.$r_id.',this.value)"><option value="">--Select--</option>';
//   if($mcategory_id && is_NUMERIC($mcategory_id))
//   {
//     $sql_section='SELECT * FROM  staff_attachment_scategory WHERE d_id="'.$mcategory_id.'"  AND del=1 ORDER BY d_order ASC';
//     $result_section=mysqli_query($GLOBALS["mysqli_pms"], $sql_section);
//     while(($row_section=mysqli_fetch_array($result_section))!=false)
//     {
//         $s_id=$row_section['id'];
//         $category_name=$row_section['name'];
//         $category_name=stripslashes($category_name);
//       $scategory_details.= "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";

//     }
//   }
//   $scategory_details.='</select>';
//   echo $scategory_details;

    $selectedValuesString = $_REQUEST['selectedValues'];
    // echo $selectedValuesString;
    $selectedValues = explode(",",$selectedValuesString);


    // Now $selectedValues contains the array of selected values
    // print_r($selectedValues);

    $department_id_str='';

    foreach($selectedValues as $did)
    {
      $department_id_str.=' B.department="'.$did.'" OR';
    }

    if($department_id_str)
    {
        $department_id_str=" AND (".substr($department_id_str,0,-2).")";
    }

    // echo $department_id_str;

    $desigantion_options=' <label>Staff</label><select name="copyto_staff[]" id="copyto_staff" class="form-control multiple" multiple>';

    // $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 '.$department_id_str.' ORDER BY d_order ASC';
    $current_date=date("Y-m-d");
    $sql_section='select A.id,A.staff_name,A.staff_initial,A.staff_id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id WHERE  A.del=1 AND B.del=1 AND (A.releaving_date="0000-00-00" or A.releaving_date>"'.$current_date.'") '.$department_id_str.' ';
    // echo $sql_section;
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                    $s_id=$row_section['id'];
                    $category_name=$row_section['staff_name'];
                    $staff_initial=$row_section['staff_initial'];
                    $staff_id=$row_section['staff_id'];
                  $subject_id_tmp=$s_id;
                    $category_name=stripslashes($category_name)." ".$staff_initial." | ".$staff_id;
                //  if($ref_sub_category==$s_id)

                  $desigantion_options.= "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";

                }
                $desigantion_options.='</select>';
    echo $desigantion_options;
}

?>
