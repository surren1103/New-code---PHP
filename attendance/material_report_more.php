<?PHP 
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
include('task_config.php'); 
$a_username=$_SESSION['myusername_login']; 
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
 $flag=$_REQUEST['flag'];
if($flag==1)
{
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];

$sql_search="SELECT A.staff_id, A.staff_name, A.staff_initial, A.staff_title, A.staff_gender, A.job_category, B.staff_image, B.created_dt, A.att_category, A.joined_date FROM staff_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
if(mysqli_num_rows($result_search)>0)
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
$att_category=$row_search[8];
$joined_date=$row_search[9];
$staff_name=trim(addslashes($staff_initial.' '.$staff_name));

$sign_details1=$staff_name;

$sign_details='<tr><td height="20" align="left" valign="top" style="border-bottom:dashed 1px #000; "><br> 
      <table border="0" cellpadding="0" cellspacing="0" width="100%" height="50">
          <tbody>
          <tr>
          <td align="right" width="100%" valign="bottom" bgcolor="#F0F0F0"><p class="rid1">'.stripslashes($staff_name).' -  Signature</p></td> 
          </tr>
          </tbody></table>
 </td>
          </tr> 
          ';

$current_date=date("Y-m-d");


$ftdate=$_POST['fdate'];
$ttdate=$_POST['tdate'];
$rtype=$_POST['rtype'];

$final_error_msg=$fdate=$tdate='';
if(!$ftdate || !$ttdate || !$rtype)
{
$final_error_msg='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
Please fill all fields...  </div>';
}
else
{
$fdate=date('Y-m-d', strtotime($ftdate));
$tdate=date('Y-m-d', strtotime($ttdate));
$rtype=addslashes($rtype);
}

if($fdate && $tdate && $rtype && $final_error_msg=='')
{

  $sql_select="SELECT * FROM `inventory_unit` WHERE  del=1 ORDER BY u_order ASC";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
      $product_unit_array=array();
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $c_id=$row_select['id'];
      $c_title=$row_select['title'];  
      $c_title=stripslashes($c_title);
      $product_unit_array[$c_id]=$c_title; 
      } 

  if($fdate==$tdate)
    $search_label_str=date('d-m-Y',strtotime($fdate));
  else if($fdate && $tdate)
    $search_label_str=date('d-m-Y',strtotime($fdate))." to ".date('d-m-Y',strtotime($tdate));
  else
    $search_label_str=trim(date('d-m-Y',strtotime($fdate))." ".date('d-m-Y',strtotime($tdate)));
    $report_title='';

if($rtype=='issued'){

  $report_title='Material Issued Report';
  $str_date_ref="AND  C.a_date>='$fdate' AND C.a_date<='$tdate' ";
  




   $sql_fee="SELECT A.id, A.request_id, A.staff_id, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, C.a_date, C.p_id, C.p_count, C.p_unit, C.a_quantity, C.r_date, C.p_usage, C.r_status, C.r_adate, C.r_quantity FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id INNER JOIN inventory_mr_more AS C ON A.id=C.request_id where A.del=1 AND B.del=1 AND C.del=1 AND C.status=1  $str_date_ref ORDER BY C.a_date ASC";
   $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
   if(mysqli_num_rows($result_fee)>0)
   {

    $final_task_data_comments='<table border="0" cellpadding="3" cellspacing="0"  width="100%"> 
       <tr>
       <td align="center" valign="top"  height="15" width="2%" class="border_right border_bottom border_left border_top"><p class="rid1">#</p></td>

       <td align="center" valign="top" width="68%" class="border_right border_bottom border_top"><p class="rid1">Product</p></td>
       <td align="center" valign="top" width="25%" class="border_right border_bottom border_top"><p class="rid1">Issued Details</p></td>
       <td align="center" valign="top" width="5%" class="border_right border_bottom border_top"><p class="rid1"># Qty</p></td> 
       </tr> 
  ';

      $pro_cat=array();
      $counter=0;
      while(($row_fee=mysqli_fetch_array($result_fee))!=false)
      {
         $r_id=$row_fee[0];
         $request_id=$row_fee[1];
         $st_id=$row_fee[2]; 
         $staff_id=$row_fee[3];
         $staff_name=$row_fee[4];
         $staff_initial=$row_fee[5];
         $staff_title=$row_fee[6];
         $job_category=$row_fee[7];
         $a_date=$row_fee[8];
         $p_id=$row_fee[9];
         $p_count=$row_fee[10];
         $p_unit=$row_fee[11];
         $a_quantity=$row_fee[12];
         $r_date=$row_fee[13];
         $p_usage=$row_fee[14];

         $r_status=$row_fee[15];
         $r_adate=$row_fee[16];
         $r_quantity=$row_fee[17];

         $p_unit=$product_unit_array[$p_unit];



         $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan, p_sub_name, p_ref_no, p_make, p_brand from inventory_tb where id='$p_id'"));  
         $a_subid=$row_select_id[1];
         $pst_code=$row_select_id[2];
         $p_make=stripslashes(trim($row_select_id[3].' '.$row_select_id[4]));

       
        if($pro_cat[$a_subid]=='')
        {
        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title  FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$a_subid."' "));  
        $pst_title=$sql_rpro[0];
        $pd_title=$sql_rpro[1];  
        $category_id=$sql_rpro[2];    
        $ct_title=stripslashes(substr(trim($category_id),0,3));
        $pro_cat[$a_subid]=$ct_title.' / '.$pd_title.' / '.$pst_title;

        }
        
        $f_prod_cat='Pro.ID: '.$pst_code.'<small>
        <br>'.$pro_cat[$a_subid].($p_make?' / '.$p_make:'').'<br> RID: MR'.$request_id.' 
         #Q: '.($p_count+0).$p_unit.' | by '.$staff_id.'</small>';


        if($a_date && $a_date!='0000-00-00')
          $a_date=date('d-m-Y',strtotime($a_date));
        else
          $a_date='';

        if($r_date && $r_date!='0000-00-00')
          $r_date=date('d-m-Y',strtotime($r_date));
        else
          $r_date='-';


         
        $final_task_data_comments.=' 
        <tr><td align="right" valign="top" class="border_right border_bottom border_left" >
          <p class="rid1">'.($counter+1).'</p>
          </td> 
          <td align="left" valign="top" class="border_right border_bottom">
          <p class="rid3">'.$f_prod_cat.' </p>
          </td> 
          <td align="left" valign="top" class="border_right border_bottom" nowrap>
          <p class="rid3">'.$a_date.'<br><small>'.$p_usage.($r_date?'<br>Rdt:'.$r_date:'').'</small></p> 
          </td> 
          <td align="center" valign="top" class="border_right border_bottom" nowrap>
          <p class="rid3">'.($a_quantity+0).'<br><small>'.$p_unit.'</small></p> 
          </td>   
          </tr> ';
         $counter++; 


      }

      $final_task_data_comments.='</table>';
   }
}
else if($rtype=='received'){
 
  $report_title='Material Received Report';
  $str_date_ref="AND  C.r_adate>='$fdate' AND C.r_adate<='$tdate' ";

 





   $sql_fee="SELECT A.id, A.request_id, A.staff_id, B.staff_id, B.staff_name, B.staff_initial, B.staff_title, B.job_category, C.a_date, C.p_id, C.p_count, C.p_unit, C.a_quantity, C.r_date, C.p_usage, C.r_status, C.r_adate, C.r_quantity FROM inventory_mr AS A INNER JOIN staff_profile_tb AS B ON A.staff_id=B.id INNER JOIN inventory_mr_more AS C ON A.id=C.request_id where A.del=1 AND B.del=1 AND C.del=1 AND C.r_status=1  $str_date_ref ORDER BY C.r_adate ASC";
   $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
   if(mysqli_num_rows($result_fee)>0)
   {

    $final_task_data_comments='<table border="0" cellpadding="3" cellspacing="0"  width="100%"> 
       <tr>
       <td align="center" valign="top"  height="15" width="2%" class="border_right border_bottom border_left border_top"><p class="rid1">#</p></td>

       <td align="center" valign="top" width="58%" class="border_right border_bottom border_top"><p class="rid1">Product</p></td> 
       <td align="center" valign="top" width="35%" class="border_right border_bottom border_top"><p class="rid1">Received & Issued Details</p></td> 
       <td align="center" valign="top" width="5%" class="border_right border_bottom border_top"><p class="rid1"># Qty</p></td>
       </tr> 
  ';

      $pro_cat=array();
      $counter=0;
      while(($row_fee=mysqli_fetch_array($result_fee))!=false)
      {
         $r_id=$row_fee[0];
         $request_id=$row_fee[1];
         $st_id=$row_fee[2]; 
         $staff_id=$row_fee[3];
         $staff_name=$row_fee[4];
         $staff_initial=$row_fee[5];
         $staff_title=$row_fee[6];
         $job_category=$row_fee[7];
         $a_date=$row_fee[8];
         $p_id=$row_fee[9];
         $p_count=$row_fee[10];
         $p_unit=$row_fee[11];
         $a_quantity=$row_fee[12];
         $r_date=$row_fee[13];
         $p_usage=$row_fee[14];

         $r_status=$row_fee[15];
         $r_adate=$row_fee[16];
         $r_quantity=$row_fee[17];

         $p_unit=$product_unit_array[$p_unit];



         $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select p_quan, p_sub_name, p_ref_no, p_make, p_brand from inventory_tb where id='$p_id'"));  
         $a_subid=$row_select_id[1];
         $pst_code=$row_select_id[2];
         $p_make=stripslashes(trim($row_select_id[3].' '.$row_select_id[4]));

       
        if($pro_cat[$a_subid]=='')
        {
        $sql_rpro=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.title, B.title, C.title  FROM inventory_master_subproduct AS A INNER JOIN inventory_master_product AS B ON A.p_id=B.id INNER JOIN inventory_category AS C ON A.c_id=C.id WHERE A.del=1  AND B.del=1  AND C.del=1  AND A.id='".$a_subid."' "));  
        $pst_title=$sql_rpro[0];
        $pd_title=$sql_rpro[1];  
        $category_id=$sql_rpro[2];    
        $ct_title=stripslashes(substr(trim($category_id),0,3));
        $pro_cat[$a_subid]=$ct_title.' / '.$pd_title.' / '.$pst_title;
        }
        
        $f_prod_cat='Pro.ID: '.$pst_code.'<small>
        <br>'.$pro_cat[$a_subid].($p_make?' / '.$p_make:'').'<br> RID: MR'.$request_id.' 
         #Q: '.($p_count+0).$p_unit.' | by '.$staff_id.'</small>';


        if($a_date && $a_date!='0000-00-00')
          $a_date=date('d-m-Y',strtotime($a_date));
        else
          $a_date='';

        if($r_date && $r_date!='0000-00-00')
          $r_date=date('d-m-Y',strtotime($r_date));
        else
          $r_date='-';

        if($r_adate && $r_adate!='0000-00-00')
          $r_adate=date('d-m-Y',strtotime($r_adate));
        else
          $r_adate='-';


         
        $final_task_data_comments.=' 
        <tr><td align="right" valign="top" class="border_right border_bottom border_left" >
          <p class="rid1">'.($counter+1).'</p>
          </td> 
          <td align="left" valign="top" class="border_right border_bottom">
          <p class="rid3">'.$f_prod_cat.' </p>
          </td> 
          <td align="left" valign="top" class="border_right border_bottom" nowrap>
          <p class="rid3">'.$r_adate.' 
           <small><br>
           Idt: '.$a_date.'<br>
           #Q: '.($a_quantity+0).''.$p_unit.
           ($r_date?'<br>Rdt:'.$r_date:'').'</small></p>
          </td> 
          <td align="center" valign="top" class="border_right border_bottom" nowrap>
          <p class="rid3">'.($r_quantity+0).'<br><small>'.$p_unit.'</small></p> 
          </td>  
          </tr> ';
         $counter++; 


      }

      $final_task_data_comments.='</table>';
   }
}
else if($rtype=='activity')
{

  $report_title='SSM Activity Report';
  $str_date_ref="AND DATE(log_timestamp)>='$fdate' AND DATE(log_timestamp)<='$tdate' ";
  $sign_details='';


  $sql_fee="SELECT log_page, log_operation, log_status, log_description, log_timestamp, log_ipaddress, log_username FROM `att_log_tb` WHERE del=1 $str_date_ref  AND log_status='Successful' AND 
  (( log_page='leave_request' AND log_operation='Add') OR
  ( log_page='permission_request' AND log_operation='Add') OR
  ( log_page='defaulter' AND log_operation='Add') OR
  ( log_page='defaulter' AND log_operation='Print') OR
  ( log_page='Leave Request' AND log_operation='cancel') OR
  ( log_page='Permission Request' AND log_operation='cancel') OR
  ( log_page='task' AND log_operation='Print') OR
  ( log_page='purchase_request' AND log_operation='Add') OR
  ( log_page='purchase_voucher' AND log_operation='Print') OR
  ( log_page='material_request' AND log_operation='Add') OR
  ( log_page='staff_login' AND log_operation='Login') OR
  ( log_page='staff_login' AND log_operation='Logout')) ORDER BY log_timestamp ASC";
  $optArr=array(
    'leave_request' => 'Pre-leave',
    'permission_request' => 'Permission',
    'defaulter' => 'Post-leave', 
    'Leave Request' => 'Pre-leave',
    'Permission Request' => 'Post-leave',
    'task' => 'Task',
    'purchase_request' => 'Purchase',
    'purchase_voucher' => 'Voucher',
    'material_request' => 'Material',
    'staff_login' => 'Login',
    'Add' => 'Generate',
    'Print' => 'Print',
    'cancel' => 'Cancel',
    'Login' => 'I' ,
    'Logout' => 'O' 
  );
  $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
  if(mysqli_num_rows($result_fee)>0)
  {
    $fResults=array();
    while(($row_fee=mysqli_fetch_array($result_fee))!=false)
    {
      $l_log_page=$row_fee['log_page'];
      $l_log_operation=$row_fee['log_operation']; 
      $l_log_description=$row_fee['log_description'];
      $l_log_timestamp=$row_fee['log_timestamp'];
      $l_log_ipaddress=$row_fee['log_ipaddress'];
      $l_log_username=$row_fee['log_username'];

      $lpage=$optArr[$l_log_page];
      $lopt=$optArr[$l_log_operation];
      $ldesc=$l_log_description;
      if($l_log_page=='staff_login')
        $ldesc='';
      else
      {
        if($l_log_page=='Leave Request' && $l_log_operation=='cancel' && $l_log_description)
        {
          $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT request_id FROM  att_leave_request where id = "'.$l_log_description.'"'));
          if($sql_query[0])
            $ldesc='LR'.$sql_query[0]; 
        }
        else if($l_log_page=='Permission Request' && $l_log_operation=='cancel' && $l_log_description)
        {
          $sql_query=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT request_id FROM  att_permission_request where id = "'.$l_log_description.'"'));
          if($sql_query[0])
            $ldesc='PR'.$sql_query[0]; 
        }
      }

      if($l_log_username)
      {
        $tStr=strtotime($l_log_timestamp); 
        $tStr1=strtotime(date('d-m-Y',$tStr)); 
        if($l_log_page=='staff_login')
        { 
        $fResults[$l_log_username][$tStr1]['login'].=$lopt.': '.date('h:i a',$tStr).', ';
        }
        else
        {
          $task_name=$lpage.($ldesc?' ID: <small>'.$ldesc:'<small>').' '.$lopt.'</small>';
          $parseStr=parsetaskString($task_name); 
          $fResults[$l_log_username][$tStr1]['task'][$parseStr]['title']=$task_name;
          $fResults[$l_log_username][$tStr1]['task'][$parseStr]['time'].=date('h:i a',$tStr).', '; 
        }
      } 
    } 

    $final_task_data_comments='<table border="0" cellpadding="2" cellspacing="0"  width="100%"> 
       <tr>
       <td align="center" valign="top"  height="15" width="2%" class="border_right border_bottom border_left border_top"><p class="rid1">#</p></td> 
       <td align="center" valign="top" width="58%" class="border_right border_bottom border_top"><p class="rid1">Activity</p></td>  
       </tr> 
    ';
    $counter=0;
    foreach($fResults as $uname => $ulog)
    {

        $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 AND id='$uname' ");
        $row_section=mysqli_fetch_array($result_sub);
        $staff_id=$row_section['staff_id']; 
        $staff_name=$row_section['staff_name'];
        $staff_initial=$row_section['staff_initial'];
       
        $final_task_data_comments.=' 
        <tr>
          <td align="left" valign="top" class="border_right border_bottom border_left" colspan="2" >
           <p class="rid2"><strong>'.$staff_id.' | '.stripslashes(trim($staff_name.' '.$staff_initial)).'</strong></p>
          </td>  
        </tr> ';
        ksort($ulog);
        foreach($ulog as $accdt => $log_tmp_details)
        {
          
            $final_task_data_comments.=' 
        <tr>
          <td align="right" valign="top" class="border_right border_bottom border_left" >
           <p class="rid1"> '.(++$counter).' </p>
          </td> 
          <td align="left" valign="top" class="border_right border_bottom">
          <p class="rid3">Acess Login '.date('d-m-Y',$accdt).':<small> '.substr($log_tmp_details['login'],0,-2).'</small></p>
          </td>  
        </tr> ';
           
          if(sizeof($log_tmp_details['task'])>0)
          { 
             foreach($log_tmp_details['task'] as $log_details)
             {
              $final_task_data_comments.=' 
              <tr>
                <td align="right" valign="top" class="border_right border_bottom border_left" >
                 <p class="rid1"> '.(++$counter).' </p>
                </td> 
                <td align="left" valign="top" class="border_right border_bottom">
                <p class="rid3">'.$log_details['title'].' <small>@ '.substr($log_details['time'],0,-2).'</small> </p>
                </td>  
              </tr> ';
             }
          } 
        } 
    } 
    $final_task_data_comments.='</table>'; 
  }  
}

if($final_task_data_comments=='')
{
  $request_status=2;
 
  $final_attendance_status='<div class="alert alert-block alert-danger fade in">
<button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button>
No data found...</div>';
}
else
{


   



$final_attendance_status='<div id="container" style="min-height:400px; height:auto;">
          <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr> <td  valign="top"><div id="top">
            <table border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr><td height="92" valign="middle" align="center"><p class="company1" >'.ADMIN_TITLE1.'</p><p class="address" >'.ADMIN_TITLE2.'</p></td>
            </tr></tbody></table>
            </div></td>
          </tr>
          
          <tr> <td>  

          <p class="receipt">'.$report_title.'</p>
          <p class="rid2"><strong>'.$search_label_str.'</strong></p>
         
          </td>
          </tr>
          <tr> <td>  
           
           </td>
          </tr> 
           <tr> <td height="20">   
          '.$final_task_data_comments.'
           </td>
          </tr>
          '.$sign_details.'
          <tr><td  align="left" valign="middle" ><p class="content3" style="padding:10px 0px;">Generated on '.date('d-m-Y h:i a, l',strtotime($a_user_dt)).'<br>by '.$sign_details1.'</p></td></tr>
          <tr><td height="30" align="left" valign="bottom" > - </td></tr>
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

 echo $request_status.'^^^^^'.$final_attendance_status;

}


 
 
function parsetaskString($str)
{
$output="";
$m_menu_name_link=strtolower(trim($str));
$m_menu_name_link=preg_replace('/\s/', '_', $m_menu_name_link);
$m_menu_name_link=mb_convert_encoding($m_menu_name_link, 'HTML-ENTITIES', 'UTF-8');
$h_link= preg_replace('/[^A-Z\_a-z\_0-9]/', '', $m_menu_name_link);
$output=str_replace('__','_',$h_link);
if(strlen($output)>100)
$output=substr($output,0,100);
return $output;
} 
 