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

$r_id=addslashes($r_id);
$r_mid=addslashes($r_mid);
$s_id=addslashes($s_id);
if ($s_id && $r_mid==md5($r_id))
{
    $sql_subc=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.receipt_no, A.register_no, A.paid_amount, B.student_name, B.student_initial, B.father_mobile_1
    FROM  fee_slip_online AS A INNER JOIN student_profile_tb AS B ON A.register_no=B.register_no WHERE  A.del=1  AND A.receipt_no='$r_id' AND B.del=1"));
  
    
    $receipt_id=$sql_subc[0];
    $customer_id=$sql_subc[1];
    $fee_amount=$sql_subc[2];
    $full_name=trim(stripslashes($sql_subc[3].' '.$sql_subc[4]));
    $mobileno=$sql_subc[5];
    $customer_id='APS'.$receipt_id;

   if($fee_amount<1)
   header("location:fee_response.php");

   $full_name = preg_replace("/[^a-zA-Z0-9]+/", "", $full_name);
   $mobileno =preg_replace('/[^0-9]+/', '', $mobileno);
   if($full_name=='') $full_name='NA';
   if($mobileno=='') $mobileno='NA';

  /* $str = 'MELMARUVAT|UATTXN0001|NA|2|NA|NA|NA|INR|NA|R|NA|NA|NA|F|Andheri|Mumbai|02240920005|support@billdesk.com|NA|NA|NA|https://www.billdesk.com';
   //$str1='ABCD|ARP10234|NA|94.00|NA|NA|NA|INR|NA|R|abcd|NA|NA|F|NA|NA|NA|NA|NA|NA|NA|h
   ttp://www.domain.com/response.jsp';*/

   $cstr='RIT|'.$customer_id.'|NA|'.$fee_amount.'|NA|NA|NA|INR|NA|R|RIT|NA|NA|F|'.$full_name.'|'.$mobileno.'|NA|NA|NA|NA|NA|https://www.cis.RIT.org/student/fee_response';
   $checksum = hash_hmac('sha256',$cstr,'MPXCkpNgtobY', false);
   $checksum = strtoupper($checksum);
   $cstr.='|'.$checksum;


?>
<form name="formMakePayment" id="formMakePayment" style="display:none;" action="https://pgi.billdesk.com/pgidsk/PGIMerchantPayment" method="post">
<input type="hidden" name="msg" value="<?PHP echo $cstr ?>" />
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