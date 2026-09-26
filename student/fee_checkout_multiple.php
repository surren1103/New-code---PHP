<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('config.php');
$r_id=$_REQUEST['checkout'];
$r_mid=$_REQUEST['receipt'];
$s_id=$_REQUEST['s_id'];
$fee_type=$_REQUEST['fee_type'];
$fee_fine=$_REQUEST['fee_fine'];


$r_id=addslashes($r_id);
$r_mid=addslashes($r_mid);
$s_id=addslashes($s_id);
$fee_type=addslashes($fee_type);
   


function makeCheckSum($input_xml) {
    $checksum = hash_hmac('sha256',$input_xml,'tigtf1oiruty', false);    
    return strtoupper($checksum);
}

//Store your XML Request in a variable

function initiatePayment($input_xml) {
    
    $url = "https://payments.billdesk.com/ecom/ECOM2ReqHandler";
  
    $request_xml = '<REQUEST>'.$input_xml.'<CHECKSUM>'.makeCheckSum($input_xml).'</CHECKSUM></REQUEST>';
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    // Following line is compulsary to add as it is:
    curl_setopt($ch, CURLOPT_POSTFIELDS,'msg=<?PHPxml version="1.0" encoding="UTF-8"?>'.$request_xml);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 300);
    $data = curl_exec($ch);
    curl_close($ch);
    //$response = simplexml_load_string($data);    
    //$txndata = $response->TXNDATA;
    $array_data = json_decode(json_encode(simplexml_load_string($data)), true);

  /*  print_r('<pre>');
    print_r($array_data['TXNDATA']);
    print_r('</pre>');
*/
    return $array_data['TXNDATA'];
}

function array2xml($data, $root = null){
    $xml = new SimpleXMLElement($root ? '<' . $root . '/>' : '<root/>');
    array_walk_recursive($data, function($value, $key)use($xml){
        $xml->addChild($key, $value);
    });
    return $xml->asXML();
}

if ($s_id && $r_mid==md5($r_id))
{
    $transaction_no = date('mdHis');
    $date = date('YmdHis');
    
    $sql_subc=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.receipt_no, A.register_no, A.paid_amount, B.student_name, B.student_initial, B.father_mobile_1,A.slip_details
    FROM  fee_slip_online AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE  A.del=1  AND A.receipt_no='$r_id' AND B.del=1"));
  
    $receipt_id=$sql_subc[0];
    $customer_id=$sql_subc[1];
    $fee_amount=$sql_subc[2];

    $full_name=trim(stripslashes($sql_subc[3].' '.$sql_subc[4]));
    $mobileno=$sql_subc[5];
    $slip_details=$sql_subc[6];
    
    $fdata=json_decode($slip_details, true);   
    $fee_paid_details=$fdata['paid']; 
    $fee_profile_array=$fdata['profile'];
   
    
    $customer_id='APS'.$receipt_id;
    
    
   
$full_name = preg_replace("/[^a-zA-Z0-9]+/", "", $full_name);
   $mobileno =preg_replace('/[^0-9]+/', '', $mobileno);
   if($full_name=='') $full_name='NA';
   if($mobileno=='') $mobileno='NA';

   if($fee_amount<1)
   header("location:fee_response.php");
$fee_amount=$fee_amount.'.00';
  
  

   $feeamount=$feeamount_trans=$feeamount_hos=$feeamount_sta=$feeamount_exa=0;
      foreach($fee_paid_details as $ftype=>$ftype_details)
    {
      if($ftype==1 || $ftype==11 || $ftype==13)//academic fees && Research && Registration fees
       {
     
        foreach($ftype_details as $feeid => $fee_details)
        { 
    
            $feeamount+=$fee_details['paid'];
        }
          $feeamount+=$fee_details['fine']; 
       
       }
      if($ftype==8 || $ftype==9)//transport & educational resources
       {
        foreach($ftype_details as $feeid => $fee_details)
        { 
            $feeamount_trans+=$fee_details['paid'];
        }
         $feeamount+=$fee_details['fine']; 
       
       }
       if($ftype==2)//Hostel
       {
        foreach($ftype_details as $feeid => $fee_details)
        { 
            $feeamount_hos+=$fee_details['paid'];
        }
         $feeamount+=$fee_details['fine']; 
        
       }
        if($ftype==12)//staionary
       {
        foreach($ftype_details as $feeid => $fee_details)
        { 
            $feeamount_sta+=$fee_details['paid'];
        }
         $feeamount+=$fee_details['fine']; 
       }
       if($ftype==10)//exam
       {
        foreach($ftype_details as $feeid => $fee_details)
        { 
            $feeamount_exa+=$fee_details['paid'];
        }
         $feeamount+=$fee_details['fine']; 
       }
      
}

 $feeamountArray=array("ac"=>$feeamount.'.00',"tr"=>$feeamount_trans.'.00',"ho"=>$feeamount_hos.'.00',"st"=>$feeamount_sta.'.00',"ex"=>$feeamount_exa.'.00');
// print_r($feeamountArray);exit;
$n=0;
 foreach($feeamountArray as $x=>$x_value)
  {
      if($x_value!='0.00')//Academic && Hostel
      $n++;
  }
  $input_xml = '<TXNDATA><TXNSUMMARY><REQID>PGECOM201</REQID><PGMERCID>RITECOM</PGMERCID><RECORDS>'.$n.'</RECORDS><PGCUSTOMERID>'.$customer_id.'</PGCUSTOMERID><AMOUNT>'.$fee_amount.'</AMOUNT><TXNDATE>'.$date.'</TXNDATE></TXNSUMMARY>';

 $sno=1;
foreach($feeamountArray as $x=>$x_value)
  {
    if($x_value!='0.00'){
      if($x=='ac')//Academic && Hostel
      {
          $input_xml.='<RECORD ID="'.$sno.'"><MERCID>RITECOM1</MERCID><AMOUNT>'.$x_value.'</AMOUNT><CUSTOMERID>APS001'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1><ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2><ADDITIONALINFO3>AF</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5><ADDITIONALINFO6>NA</ADDITIONALINFO6><ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }
      elseif($x=='tr')//transport
      {
          $input_xml.='<RECORD ID="'.$sno.'"><MERCID>RITECOM2</MERCID><AMOUNT>'.$x_value.'</AMOUNT><CUSTOMERID>APS002'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1><ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2><ADDITIONALINFO3>TR</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5><ADDITIONALINFO6>NA</ADDITIONALINFO6><ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }elseif($x=='ho')//Hostel
      {
          $input_xml.='<RECORD ID="'.$sno.'"><MERCID>RITECOM3</MERCID><AMOUNT>'.$x_value.'</AMOUNT><CUSTOMERID>APS003'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1><ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2><ADDITIONALINFO3>HO</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5><ADDITIONALINFO6>NA</ADDITIONALINFO6><ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }elseif($x=='ex')//Exam
      {
          $input_xml.='<RECORD ID="'.$sno.'"><MERCID>RITECOM4</MERCID><AMOUNT>'.$x_value.'</AMOUNT><CUSTOMERID>APS004'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1><ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2><ADDITIONALINFO3>EX</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5><ADDITIONALINFO6>NA</ADDITIONALINFO6><ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }
      elseif($x=='st')//Stationary
      {
          $input_xml.='<RECORD ID="'.$sno.'"><MERCID>RITECOM5</MERCID><AMOUNT>'.$x_value.'</AMOUNT><CUSTOMERID>APS005'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1><ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2><ADDITIONALINFO3>SE</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5><ADDITIONALINFO6>NA</ADDITIONALINFO6><ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }
      $sno++;
    }//0.00
}//for

      $input_xml.='</TXNDATA>';
 //echo '<pre>', htmlentities($input_xml), '</pre>';

    $response_aray = initiatePayment($input_xml);
    $response_xml = array2xml($response_aray,"TXNSUMMARY");
    $response_xml = substr($response_xml, strpos($response_xml, '?'.'>') + 2);
    $initialChecksum = "<TXNDATA>".$response_xml."</TXNDATA>";
     
// Convert xml string into an object
$new = simplexml_load_string($response_xml);
// Convert into json
$con = json_encode($new);
// Convert into associative array
$newArr = json_decode($con, true);

//  foreach($newArr as $xn=>$xn_value)
//   {
     
//       $response_xml_list = $xn_value;
// if($xn=='PGCUSTOMERID')
//       $xn_id=$xn_value;
//       if($xn=='STATUSCODE')
//       $xn_val=$xn_value;
//       if($xn=='STATUSDESC')
//       $xn_desc=$xn_value;
      
//   }


if (json_last_error() !== JSON_ERROR_NONE || !is_array($newArr)) {
    die("Invalid JSON input.");
}

// 2. Initialize variables with defaults
$xn_id   = null;
$xn_val  = null;
$xn_desc = null;

// 3. Loop safely
foreach ($newArr as $xn => $xn_value) {
    // Skip if key or value is empty
    if (!isset($xn) || $xn === '' || $xn_value === null) {
        continue;
    }

    // Normalize key (trim, uppercase)
    $key = strtoupper(trim($xn));

    switch ($key) {
        case 'PGCUSTOMERID':
            $xn_id = htmlspecialchars(trim((string)$xn_value));
            break;

        case 'STATUSCODE':
            $xn_val = htmlspecialchars(trim((string)$xn_value));
            break;

        case 'STATUSDESC':
            $xn_desc = htmlspecialchars(trim((string)$xn_value));
            break;

        default:
            // Unknown key → skip or log if needed
            break;
    }
}


//echo "STC".$xn_val.'--'.$xn_desc;


   date_default_timezone_set($header_details[2]);
  $a_user_dt=date("Y-m-d H:i:s");
  $a_user_ip=$_SERVER['REMOTE_ADDR'];
  $sql=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO online_payment_log_tb(payment_for, customer_id, records, txn_amount,statuscode, statusdesc,txn_details, response_details, created_dt, created_ip) VALUES ('Fee Payment','".$xn_id."',   '".$n."',
  '".$fee_amount."',   '".$xn_val."', '".$xn_desc."','$input_xml','$response_xml',  '$a_user_dt', '$a_user_ip')");

 /*
  $trans_id=substr($response_xml_list[1],3);
  $tnx_no=$response_xml_list[1];
 */
 // echo $xn_val."^^^^".$xn_desc;

   if(($xn_val==0 && $xn_val!='') && $xn_desc=='SUCCESS')
  {
  
  $cstr='RITECOM|'.$customer_id.'|NA|'.$fee_amount.'|NA|NA|NA|INR|NA|R|ritecom|NA|NA|F|'.$full_name.'|'.$mobileno.'|NA|NA|NA|NA|NA|https://www.cis.RIT.org/student/fee_response.php';
 

   $checksum = hash_hmac('sha256',$cstr,'tigtf1oiruty', false);
   $checksum = strtoupper($checksum);
   $cstr.='|'.$checksum;
 //  echo $cstr;exit;
   $ses=$_SESSION['suclgusername_login'];
   
   echo "<script type=\"text/javascript\">
    $('#formMakePayment').submit();
  </script>";
   
}
else
{
    

    // $xn_val!="" &&  $xn_desc!="" && $xn_val!=0 && $xn_desc!="Success"
    //echo $xn_val."^^^^".$xn_desc;exit;
    header("location:fee_response.php");
   
}


?>
<form name="formMakePayment" id="formMakePayment" style="display:none;" action="https://pgi.billdesk.com/pgidsk/PGIMerchantPayment" method="post">
<input type="hidden" name="msg" value="<?PHP echo $cstr ?>" />
<input type="hidden" name="ses" value="<?PHP echo $ses ?>" />
<noscript>  <button class="btn btn-lg btn-payment" name="btnSubmit" value="pay" type="submit" > Make Payment</button>  </noscript>
</form>
<script type="text/javascript">
window.onload=function(){
document.getElementById("formMakePayment").submit();
}
</script>
<?PHP
}

?>