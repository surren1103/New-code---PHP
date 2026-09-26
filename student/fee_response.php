<?PHP
$ses_response=$_REQUEST['ses'];
/*session_start();
if(!$ses_response){
header("location:logout");
}*/
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget_fee.php');
/*
$host="localhost"; // Host name
$username_db="rit_cisapp"; // mysqli username
$password_db="Qw4)u[cdgTSE"; // mysqli password
$db_name="rit_cisapp"; // Database name
($GLOBALS["__CIS_MYSQLI"] = mysqli_connect($host,  $username_db,  $password_db))or die("cannot connect to server");
mysqli_select_db($GLOBALS["__CIS_MYSQLI"], $db_name)or die("cannot select DB");
*/
$response=$_REQUEST['msg'];


if($response)
{
   // echo $response;
  $response_list=explode('|',$response);
 
 /////////////////////Save Payment Response//////////////////////////
  $remarks='';
  $response_msg='';
  for($i=0;$i<sizeof($response_list);$i++)
  {
    if($i==0 || $i==25)
    $remarks.='|';
    else
    $remarks.=$response_list[$i].'|';
    if($i<sizeof($response_list)-1)
    $response_msg.=$response_list[$i].'|';
  }
  date_default_timezone_set($header_details[2]);
  $a_user_dt=date("Y-m-d H:i:s");
  $a_user_ip=$_SERVER['REMOTE_ADDR'];
  $sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO online_payment_tb(payment_for, customer_id, txn_no, bank_refno, txn_amount, bank_id, bank_mid, txn_type, currency, item_code, txn_date, autn_status, s_type, a_info, error_status, error_desc, remarks, created_dt, created_ip) VALUES ('Fee Payment',
  '".addslashes($response_list[1])."',   '".addslashes($response_list[2])."',
  '".addslashes($response_list[3])."',   '".addslashes($response_list[4])."',
  '".addslashes($response_list[5])."',   '".addslashes($response_list[6])."',
  '".addslashes($response_list[7])."',   '".addslashes($response_list[8])."',
  '".addslashes($response_list[9])."',   '".addslashes($response_list[13])."',
  '".addslashes($response_list[14])."',  '".addslashes($response_list[15])."',
  '".addslashes($response_list[16]."|".$response_list[17]."|".$response_list[18]."|".$response_list[19]."|".$response_list[20]."|".$response_list[21]."|".$response_list[22])."',
  '".addslashes($response_list[23])."',   '".addslashes($response_list[24])."',  '".addslashes($remarks)."',   '$a_user_dt', '$a_user_ip')");

  /////////////////////Get Users//////////////////////////
  $trans_id=substr($response_list[1],3);
  $tnx_no=$response_list[1];
  //$trans_id = ltrim($trans_id, '0');
  
  $row_select_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.receipt_no, A.register_no, A.paid_amount, A.slip_details, B.student_name, B.student_initial, B.father_mobile_1 FROM  fee_slip_online AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE  A.del=1  AND A.receipt_no='$trans_id' AND A.f_status='' AND B.del=1"));
     
  $receipt_id=$row_select_id[0];
  if($receipt_id){
       
    $customer_id=$row_select_id[1];
    $fee_amount=$row_select_id[2];
    $slip_details=$row_select_id[3];
    $full_name=trim(stripslashes($row_select_id[4].' '.$row_select_id[5]));
    $final_mobileno=$row_select_id[6]; 

      
  /////////////////////get Checksum//////////////////////////
  $response_msg=substr($response_msg,0,-1);
//  $checksum = hash_hmac('sha256',$response_msg,'MPXCkpNgtobY', false);
$checksum = hash_hmac('sha256',$response_msg,'tigtf1oiruty', false);
  $checksum = strtoupper($checksum);

  /////////////////////Validate Checksum and Verify Payment Status//////////////////////////
  $final_paid='0';
  $payment_status='Failure';
  $payment_status_message="Unable to process your transaction";
  $booking_id='';
  if($response_list[25]==$checksum)
  {
    if($response_list[14]=='0300')
    {
      $final_paid=$response_list[4];
      $payment_status="Success";
      $payment_status_message="Success";
      $display = '<div class="alert alert-block alert-success fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Success</strong> Transaction successfully completed.</div>';

      $feename_details=saveFeeReceipt($slip_details,$a_username,$final_paid,$receipt_id);
     
    }
    else {
      $payment_status='Cancel';
      if($response_list[14]=='0399')
      $payment_status_message="Invalid Authentication at Bank";
      else if($response_list[14]=='NA')
      $payment_status_message="Invalid Input in the Request Message";
      else if($response_list[14]=='0002')
      $payment_status_message="Waiting for Response from Bank";
      else if($response_list[14]=='0001')
      $payment_status_message="Error at transaction";
      

      if($payment_status_message=='Unable to process your transaction')
      $display = '<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Sorry</strong> We were unable to process your transaction. Due to invalid input in the request message</div>';
      else
      $display = '<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Sorry</strong> We were unable to process your transaction. Due to '.$payment_status_message.'</div>';
    }
  }
  else {
    $display = '<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Sorry</strong> We were unable to process your transaction. Due to invalid input in the request message.</div>';
  }


  /////////////////////Update Payment Status//////////////////////////
  $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE fee_slip_online SET	final_paid= "'.$final_paid.'", f_status= "'.$payment_status.'", remarks= "'.$response_list[14].'"  where receipt_no = "'.$receipt_id.'"');
 

  $st_color='style="color:#FF0000;"';
  if($payment_status=='Success')
  $st_color='style="color:#008800;"';
  $final_paid=ltrim($final_paid, '0');
  if(substr($final_paid,0,1)=='.')
  $final_paid='0'.$final_paid;
  else if($final_paid=='')
  $final_paid=0;
  
  /*////////////////////Send Email//////////////////////////
  $sql_sent_email="SELECT * FROM  basic_setup_email_tb WHERE del=1 and page_name='online_payment'";
  $result_sent_email=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sent_email);
  $row_sent_email=mysqli_fetch_array($result_sent_email);
  $page_enable=$row_sent_email['page_enable'];
  $bs_email_in=$row_sent_email['email_in'];
  $bs_email_out=$row_sent_email['email_out'];
  $bs_to_email =$row_sent_email['to_email'];
  $bs_cc_email =$row_sent_email['cc_email'];
  $bs_bcc_email=$row_sent_email['bcc_email'];
  $bs_email_subject=$row_sent_email['email_subject'];
  $bs_email_message=$row_sent_email['email_message'];
  $bs_email_signature=$row_sent_email['email_signature'];
  $bs_submited_data=$row_sent_email['submited_data'];

  $bs_mobile_in=$row_sent_email['mobile_in'];
  $bs_mobile_out=$row_sent_email['mobile_out'];
  $bs_mobile_number=$row_sent_email['mobile_number'];
  $bs_dear_enable=$row_sent_email['dear_enable'];
  $bs_mobile_message=$row_sent_email['mobile_message'];

  $sql_email_hf='SELECT * FROM  basic_email_template_tb WHERE id=1';
  $result_email_hf=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_email_hf);
  $row_email_hf=mysqli_fetch_array($result_email_hf);
  $header_content=$row_email_hf['email_header'];
  $footer_content=$row_email_hf['email_footer'];



  /////////////Send Email In/////////////////
  /////////////Send Email In/////////////////
  if($bs_email_in==1 && $bs_to_email!='' && $final_contactemail!='')
  {
  $from=$final_contactemail;
  $to = $bs_to_email;
  $subject="Online Payment : Transaction ".$payment_status;
  $cc_email=$bs_cc_email;
  $bcc_email =$bs_bcc_email;//
  $message ="<html>
  <meta http-equiv='Content-Type' content='text/html; charset=utf-8' />
  <head>
  <style>
  .company_ref {
  	color:#333333;
  	font-family:Verdana, Arial, Helvetica, sans-serif;
  	font-size: 12px;
  	background-color: #C2EAFF;
  	color: #333333;
  	padding-right: 8px;
  	padding-left: 15px;
  	padding-top: 5px;
  	padding-bottom: 5px;
  	font-weight: bold;
  	text-align: center;
  }
  .style_clients{
  	color:#666666;
  	font-family:Verdana, Arial, Helvetica, sans-serif;
  	font-size: 11px;
  	background-color:#F0F0F0;
  	color: #666666;
  	padding-right: 8px;
  	padding-left: 15px;
  	padding-top: 5px;
  	padding-bottom: 5px;
  	}
  .style_clients2{
  	color:#666666;
  	font-family:Verdana, Arial, Helvetica, sans-serif;
  	font-size: 11px;
  	background-color:#FFFFFF;
  	color: #666666;
  	padding-right: 8px;
  	padding-left: 15px;
  	padding-top: 5px;
  	padding-bottom: 5px;
  	}
  </style>
  </head>
  <body><table width='650' border='0'  >
    <tr>
      <td height='242'><table  border='0' >
        <tr>
          <td colspan='2' class='company_ref'> Online Payment  </td>
          </tr>


        <tr>
          <td width='185' class='style_clients'><strong>Receipt No.</strong></td>
          <td width='705' class='style_clients'>".(strtolower(trim($payment_status))=='success'?$booking_id:'-')."</td>
          </tr>

        <tr>
          <td width='185' class='style_clients2'><strong>Name</strong></td>
          <td width='705' class='style_clients2'>".trim($final_name_title.' '.$final_full_name)."</td>
          </tr>
        <tr>
          <td class='style_clients'><strong>Email</strong></td>
          <td class='style_clients'>$final_contactemail</td>
          </tr>
        <tr>
          <td class='style_clients2'><strong>Mobile</strong></td>
          <td class='style_clients2'>$final_mobileno</td>
          </tr>
        <tr>
          <td class='style_clients'><strong>Tyep</strong></td>
          <td class='style_clients'>$final_donation_type ".($final_donation_others?" ($final_donation_others)":"")."</td>
        </tr>
        <tr>
          <td class='style_clients2'><strong>Amount</strong></td>
          <td class='style_clients2'>$final_paid</td>
          </tr>
        <tr>
          <td class='style_clients'><strong>Status</strong></td>
          <td class='style_clients' $st_color>$payment_status</td>
        </tr>
        <tr>
          <td class='style_clients2'><strong>Description</strong></td>
          <td class='style_clients2' $st_color>$payment_status_message</td>
        </tr>
            </table>
      </td>
    </tr>
  </table></body></html>";


  $headers= "MIME-Version: 1.0\r\n";
  $headers .= 'Content-type: text/html; charset=utf-8' . "\r\n";
  $headers .= "Reply-To: $email \r\n";
  $headers .= "From: $from \r\n";
  if($cc_email)
  $headers .= "Cc: $cc_email \r\n";
  if($bcc_email)
  $headers .= "Bcc: $bcc_email \r\n";
  // send it
  if(mail($to, $subject, $message, $headers))
  $message_flag=1;
  else
   $message_flag=0;
  }

  //////////////// Email Out/////////////////
  if($bs_email_out==1  && $bs_to_email!='' && $final_contactemail!=''){
  $bs_to_email_1=explode(',',$bs_to_email);
  $from = trim($bs_to_email_1[0]);
  $to=$final_contactemail;
  if(strtolower(trim($payment_status))=='success')
  $subject="ASPWCT Payment Confirmation No. $booking_id";
  else
  $subject="ASPWCT Payment Failed";
  $cc_email=$bs_cc_email;
  $bcc_email =$bs_bcc_email;
  $message ="
  <html>
  <meta http-equiv='Content-Type' content='text/html; charset=utf-8' />
  <head>
  </head>
  <body>
  <table width='700' border='0' align='center' cellpadding='0' cellspacing='0' style='background-color: #E0E0E0; margin: 0px; padding-left: 25px; padding-right: 25px; padding-bottom: 10px;'>

  <tr><td>
  <table width='700' border='0' align='center' style='background-color: #FFFFFF; padding: 10px; padding-left: 50px; padding-right: 50px;'>
  	<tr><td align='left' style='border-bottom:solid 1px #CCCCCC;'>
  	".stripslashes($header_content)."
  	</td></tr>
  	<tr><td>&nbsp;</td></tr>
   	<tr><td>Dear ".trim($final_name_title.' '.$final_full_name).",</td></tr>
    	<tr><td></td></tr>
    	<tr> <td><br>Please take a moment to review the summary of your donation. Kindly note, this is a confirmation of your donation.<br></td> </tr>";

    	if($bs_submited_data==1)
  	{
  	$message.="<tr>
      	<td> </td>
    	</tr>
    	<tr>
      	<td> ".(strtolower(trim($payment_status))=='success'?"Donation No.: ".$booking_id."<br />":"")."
              Name: ".trim($final_name_title.' '.$final_full_name)."<br />
              Mobile: $final_mobileno<br />
          		Email: $final_contactemail<br />
          		Amount: $final_paid<br />
  			    Donation: $final_donation_type ".($final_donation_others?" ($final_donation_others)":"")."<br />
  			    Status: <span $st_color >".($payment_status)."</span><br />
              Description: <span $st_color >".($payment_status_message)."</span><br />
     </td>
    	</tr>";
     }
      $message.="<tr> <td><br>".nl2br($bs_email_signature)."</td>
    </tr>
    <tr> <td><br></td></tr>
    <tr><td align='center' style='border-top:solid 1px #CCCCCC;'>
  	".stripslashes($footer_content)."
  	</td></tr>
    <tr><td  height='30'><br>Note: Please do not reply to this email.
  	</td></tr>
  </table>
  </td>
    </tr>

  </table></body></html>";


  $headers= "MIME-Version: 1.0\r\n";
  $headers .= "Content-type: text/html; charset=utf-8" . "\r\n";
  $headers .= "Reply-To: $email \r\n";
  $headers .= "From: $from \r\n";
  if($cc_email)
  $headers .= "Cc: $cc_email \r\n";
  if($bcc_email)
  $headers .= "Bcc: $bcc_email \r\n";
  if(mail($to, $subject, $message,$headers))
  $message_flag=1;
  else
   $message_flag=0;
  }
*/
  if($payment_status=='Success')
  {
  $payment_info_message='<table style="background-color: #FFFFFF; padding: 10px; padding-left: 50px; padding-right: 50px" border="0" width="100%">
        	<tr> <td><br> Online Fee Payment</td> </tr>
        	<tr>
          	<td><blockquote>
           	      Reference No.: RN'.$receipt_id.'<br />
                  Name: '.$full_name.'<br />
                  Mobile: '.$final_mobileno.'<br />
              		Amount: '.$final_paid.'<br />
                   
      			      Status: <span '.$st_color.' >'.($payment_status).'</span><br />
                  Description: <span '.$st_color.' >'.($payment_status_message).'</span><br />
                  
                  <table class="table table-bordered">
                  <tr bgcolor="#F4F4F4">
                  <th width="70%" height="30">Fee Name</th>
                  <th width="30%">Amount</th>
                  </tr> 
                  <tr>
                  <td height="30">'.$feename_details['name'].'</td>
                  <td class="text-right" valign="top">'.$feename_details['total'].'</td>
                  </tr>
                  <tr bgcolor="#CCC">
                  <td height="30"><strong>Paid</strong></td>
                  <td class="text-right"><strong>'.$feename_details['paid'].'</strong></td>
                  </tr>
                  </table>  
          	</blockquote></td>
        	</tr>
      </tbody></table>';
  }
  else
  {
  $payment_info_message='<table style="background-color: #FFFFFF; padding: 10px; padding-left: 50px; padding-right: 50px" border="0" width="100%">
        	<tr> <td><br> Online Fee Payment</td> </tr>
        	<tr>
          	<td><blockquote>
                  Name: '.$full_name.'<br />
                  Mobile: '.$final_mobileno.'<br /> 
              		Amount: '.$final_paid.'<br /> 
      			      Status: <span '.$st_color.' >'.($payment_status).'</span><br />
                  Description: <span '.$st_color.' >'.($payment_status_message).'</span><br />
                  <table class="table table-bordered">
                  <tr bgcolor="#F4F4F4">
                  <th width="70%" height="30">Fee Name</th>
                  <th width="30%">Amount</th>
                  </tr> 
                  <tr>
                  <td height="30">'.$feename_details['name'].'</td>
                  <td class="text-right" valign="top">'.$feename_details['total'].'</td>
                  </tr>
                  <tr bgcolor="#CCC">
                  <td height="30"><strong>Paid</strong></td>
                  <td class="text-right"><strong>'.$feename_details['paid'].'</strong></td>
                  </tr>
                  </table> 

          	</blockquote></td>
        	</tr>
      </tbody></table>';
  }


  }
  else {
     $display = '<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Sorry</strong>We were unable to process your transaction. We apologise for the inconvenience and request you to try again later.</div>';
  }
}
else {
   $display = '<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Sorry</strong> We were unable to process your transaction. We apologise for the inconvenience and request you to try again later.</div>';
}



function saveFeeReceipt($slip_details,$a_username,$final_paid,$receipt_id){
    $fdata=json_decode($slip_details, true);  
    $fee_profile_array=$fdata['profile'];
    $fee_paid_details=$fdata['paid'];
    $fee_id_array_details=$fdata['type'];
    
    
    $a_user_ip=$_SERVER['REMOTE_ADDR']; 
    $a_user_dt=date("Y-m-d H:i:s");
    
    $final_fee_name_details=array(); 
    $sql="SELECT * FROM  fee_label_master WHERE  del=1 ORDER BY fee_order ASC";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    while(($rows=mysqli_fetch_array($result))!=false)
    {
    $id=$rows['id'];
    $category_name=$rows['fee_name'];
    $final_fee_name_details[$id]=stripslashes($category_name); 
    }


    
    $paid_date=$fee_profile_array['paid_date'];
    $a_no=$fee_profile_array['register_no'];
    $course_id=$fee_profile_array['course_id'];
    $admission_year=$fee_profile_array['admission_year'];
    $fee_total_amount=$fee_profile_array['total_amount'];
    $fee_paid_amount=$final_paid;
    $fee_type_name_arr=array();
    $final_fine_label='';
     
    if($a_no && $course_id && $admission_year)
    {
        foreach($fee_paid_details as $ftype=>$ftype_details)
        {
            $f_count=0;
            $sqlt="SELECT * from fee_type_master WHERE del=1 AND id='$ftype'";
            $resultt=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sqlt);
            $rowst=mysqli_fetch_array($resultt);
            $rfee_id=$rowst['fee_id'];
            $rfee_type=$rowst['fee_type'];
            $siz=strlen($rfee_id)+1;
            
            $rowstm=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT ( substr(receipt_no,$siz)+1 ) FROM student_fee WHERE receipt_no LIKE '$rfee_id%' AND del=1 ORDER BY substr(receipt_no,$siz)+0 DESC LIMIT 0,1"));
            $pad_len=strlen($rowstm[0])+0;
            if($pad_len<3)
            $pad_len=3;
            
            $ref_receipt_no=''; 
            $query_last= mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT CONCAT('$rfee_id',LPAD((substr(receipt_no,$siz)+1),$pad_len,'0'))  FROM student_fee WHERE receipt_no LIKE '$rfee_id%' AND del=1 ORDER BY substr(receipt_no,$siz)+0 DESC LIMIT 0,1");  
            if(mysqli_num_rows($query_last)==0)
            $ref_receipt_no=$rfee_id.'001';
           $fine_counter=0;
            foreach($ftype_details as $feeid => $fee_details)
            {  
               if($fine_counter==0)
               $fine_amount= $fee_details['fine'];
               else
               $fine_amount= 0;
               
                if($ref_receipt_no=='')
                {
                    
                    $sql="INSERT INTO  student_fee( receipt_no, paid_date, register_no, course_id, admission_year, academic_year, academic_batch, class_year, fee_id, fee_name, payment_no, fee_amount,  fee_fine, amount, fine_amount, total_amount, amount_type, amount_details,  discount_amount, discount_details, slip_id, created_dt, 	created_ip, created_by)  SELECT CONCAT('$rfee_id',LPAD((substr(receipt_no,$siz)+1), $pad_len,'0')) , '$paid_date', '$a_no', '$course_id', '$admission_year', '".$fee_details['acyear']."', '".$fee_details['abatch']."', '".$fee_details['cyear']."', '".$feeid."', '".addslashes($fee_details['name'])."', '".$fee_details['payment']."', '".$fee_details['paid']."', '".$fee_details['fee_fine']."',  '".$fee_details['total']."', '".$fine_amount."', '".$fee_details['ftotal']."', 'Online', '$fee_paid_amount', '".$fee_details['dis']."', '".$fee_details['dis_det']."', '$receipt_id', '$a_user_dt', '$a_user_ip', '$a_username' FROM student_fee WHERE receipt_no LIKE '$rfee_id%' AND del=1 ORDER BY substr(receipt_no,$siz)+0 DESC LIMIT 0,1";
                    
                    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                    
                    if($result){
                       $row_last=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_no  FROM student_fee WHERE paid_date='$paid_date' AND register_no='$a_no' AND course_id='$course_id' AND fee_id='$feeid' AND del=1 ORDER BY id DESC LIMIT 0,1"));
                        $ref_receipt_no =$row_last[0]; 
                    } 
                }
                else
                {
                    $sql="INSERT INTO  student_fee( receipt_no, paid_date, register_no, course_id, admission_year, academic_year, academic_batch, class_year, fee_id, fee_name, payment_no, fee_amount,  fee_fine, amount, fine_amount, total_amount, amount_type, amount_details,  discount_amount, discount_details, slip_id, created_dt, 	created_ip, created_by) VALUES ('$ref_receipt_no', '$paid_date', '$a_no', '$course_id', '$admission_year', '".$fee_details['acyear']."', '".$fee_details['abatch']."',  '".$fee_details['cyear']."', '".$feeid."', '".addslashes($fee_details['name'])."', '".$fee_details['payment']."', '".$fee_details['paid']."', '".$fee_details['fee_fine']."',  '".$fee_details['total']."', '".$fine_amount."', '".$fee_details['ftotal']."', 'Online', '$fee_paid_amount', '".$fee_details['dis']."', '".$fee_details['dis_det']."', '$receipt_id', '$a_user_dt', '$a_user_ip', '$a_username')"; 
                    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
                }
                
                
                if($fee_details['payment']==1 && $fee_details['fee']<=$fee_details['paid'])
                $fee_type_name_arr[]=$final_fee_name_details[$fee_details['name']];
                else if($fee_details['payment']==1 && $fee_details['fee']>$fee_details['paid'])
                $fee_type_name_arr[]=$final_fee_name_details[$fee_details['name']].' - Part Payment';
                else if($fee_details['payment']>1)
                $fee_type_name_arr[]=$final_fee_name_details[$fee_details['name']].' - Balance Amount'; 
                if($fee_details['fine']>0)
                $final_fine_label='Fine'; 
                
                $fine_counter++;
            } 
        } 
    }

    if($final_fine_label)$fee_type_name_arr[]=$final_fine_label;
$f_result['name']=implode('<br>',$fee_type_name_arr);
$f_result['total']=$fee_total_amount;
$f_result['paid']=$fee_paid_amount;
 
return $f_result;
    
}
    
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP   echo $basic_style_details_array['basic']; ?>
    <style>
    .shide{ display:none; }
    </style>
  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
			   <!-- Popup message-->

            <section class="panel">
                <div class="panel-body">
            <div class="col-sm-12">    
            <br>
			<?PHP echo $display.'
			<div class="col-sm-6">'.$payment_info_message.'</div>'; ?>
			</br>
			</div>
			
			</div>
			</section>

          </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'];?>

  </body>
</html>