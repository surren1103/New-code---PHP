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

$r_id=addslashes($r_id);
$r_mid=addslashes($r_mid);
$s_id=addslashes($s_id);
$fee_type=addslashes($fee_type);
    function IND_money_format($number){
        $decimal = (string)($number - floor($number));
        $money = floor($number);
        $length = strlen($money);
        $delimiter = '';
        $money = strrev($money);

        for($i=0;$i<$length;$i++){
            if(( $i==3 || ($i>3 && ($i-1)%2==0) )&& $i!=$length){
                $delimiter .=',';
            }
            $delimiter .=$money[$i];
        }

        $result = strrev($delimiter);
        $decimal = preg_replace("/0\./i", ".", $decimal);
        $decimal = substr($decimal, 0, 3);

        if( $decimal != '0'){
            $result = $result.$decimal;
        }

        return $result;
    }


function makeCheckSum($input_xml) {
    $checksum = hash_hmac('sha256',$input_xml,'MPXCkpNgtobY', false);    
    return strtoupper($checksum);
}

//Store your XML Request in a variable

function initiatePayment($input_xml) {
    
    $url = "https://uat.billdesk.com/ecom/ECOM2ReqHandler";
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

    print_r('<pre>');
    print_r($array_data['TXNDATA']);
    print_r('</pre>');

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
    $input_xml = '<TXNDATA><TXNSUMMARY><REQID>PGECOM201</REQID><PGMERCID>BD9MAIN</PGMERCID><RECORDS>'.sizeof($fee_paid_details).'</RECORDS><PGCUSTOMERID>'.$customer_id.'</PGCUSTOMERID><AMOUNT>'.$fee_amount.'</AMOUNT><TXNDATE>'.$date.'</TXNDATE></TXNSUMMARY>';
  
 $sno=1;
      foreach($fee_paid_details as $ftype=>$ftype_details)
    {
          $feeamount=0;
        foreach($ftype_details as $feeid => $fee_details)
        { 
            $feeamount+=$fee_details['paid'];
        }
         $feeamount=$feeamount.'.00';

    if($ftype==8)//transport
      {
          $input_xml.= '<RECORD ID="'.$sno.'"><MERCID>BD9CHILD2</MERCID><AMOUNT>'.$feeamount.'</AMOUNT><CUSTOMERID>APS002'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1>
   <ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2><ADDITIONALINFO3>TR</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5><ADDITIONALINFO6>NA</ADDITIONALINFO6>
   <ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }elseif($ftype==9)//Educational Resources
      {
          $input_xml.= '<RECORD ID="'.$sno.'"><MERCID>BD9CHILD3</MERCID><AMOUNT>'.$feeamount.'</AMOUNT><CUSTOMERID>APS003'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1><ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2><ADDITIONALINFO3>ER</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5><ADDITIONALINFO6>NA</ADDITIONALINFO6><ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }elseif($ftype==12)//Stationary
      {
          $input_xml.= '<RECORD ID="'.$sno.'"><MERCID>BD9CHILD4</MERCID><AMOUNT>'.$feeamount.'</AMOUNT><CUSTOMERID>APS004'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1>
   <ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2><ADDITIONALINFO3>SE</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5><ADDITIONALINFO6>NA</ADDITIONALINFO6><ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }else
      {//Academic
          $input_xml.= '<RECORD ID="'.$sno.'"><MERCID>BD9CHILD1</MERCID><AMOUNT>'.$feeamount.'</AMOUNT><CUSTOMERID>APS001'.$transaction_no.'</CUSTOMERID><ADDITIONALINFO1>'.$mobileno.'</ADDITIONALINFO1>  <ADDITIONALINFO2>'.$full_name.'</ADDITIONALINFO2>  <ADDITIONALINFO3>AF</ADDITIONALINFO3><ADDITIONALINFO4>NA</ADDITIONALINFO4><ADDITIONALINFO5>NA</ADDITIONALINFO5>  <ADDITIONALINFO6>NA</ADDITIONALINFO6><ADDITIONALINFO7>NA</ADDITIONALINFO7><FILLER1>NA</FILLER1><FILLER2>NA</FILLER2><FILLER3>NA</FILLER3></RECORD>';
      }
      $sno++;
       
    }
      $input_xml.='</TXNDATA>';
  echo '<pre>', htmlentities($input_xml), '</pre>';

    $response_aray = initiatePayment($input_xml);
    $response_xml = array2xml($response_aray,"TXNSUMMARY");
    $response_xml = substr($response_xml, strpos($response_xml, '?'.'>') + 2);
    $initialChecksum = "<TXNDATA>".$response_xml."</TXNDATA>";

  $cstr='BD9MAIN|'.$customer_id.'|NA|'.$fee_amount.'|NA|NA|NA|INR|NA|R|'.$customer_id.'|NA|NA|F|'.$full_name.'|'.$mobileno.'|NA|NA|NA|NA|NA|https://www.cis.RIT.org/student/fee_response';
 
   $checksum = hash_hmac('sha256',$cstr,'MPXCkpNgtobY', false);
   $checksum = strtoupper($checksum);
   $cstr.='|'.$checksum;



?>
<form name="formMakePayment" id="formMakePayment" style="display:none;" action="https://uat.billdesk.com/pgidsk/PGIMerchantPayment" method="post">
<input type="hidden" name="msg" value="<?PHP echo $cstr ?>" />
<noscript>  <button class="btn btn-lg btn-payment" name="btnSubmit" value="pay" type="submit" > Make Payment</button>  </noscript>
</form>
<script type="text/javascript">
/*window.onload=function(){
document.getElementById("formMakePayment").submit();
}*/
</script>
<?PHP
}

?>