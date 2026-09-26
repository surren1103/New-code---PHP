
<?PHP 

//$url = 'https://sms1.infronics.com:6443/SendSMS.aspx?';
$url = 'https://sms.infronics.com:443/SendSMS.aspx?';
 
$userid = 'apdch';
$password = 'Apdch@12345';
$mobileno = '9176732599';
$message = 'Dear Parent, Your son absent today pass request test was test test test -APDCH';
$sendernumber = "0000";
$sendername = "APDCHM";
$category = '2';
$subject = "TestSMS";
$templateid= '1207163007796316845';
$peid='1201159194745994808';

$postfields = 'userid=' . $userid . '&password=' . $password . '&mobileno=' . $mobileno . '&message=' . $message . '&sendernumber=' . $sendernumber . '&sendername=' . $sendername . '&category=' . $category . '&subject=' . $subject . '&templateid=' . $templateid . '&peid=' . $peid . '&source=0';


$ch = curl_init( $url );
curl_setopt( $ch, CURLOPT_POST, 1);
curl_setopt( $ch, CURLOPT_POSTFIELDS, $postfields);
curl_setopt( $ch, CURLOPT_FOLLOWLOCATION, 1);
curl_setopt( $ch, CURLOPT_HEADER, 0);
curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, false);

$content = curl_exec( $ch );

curl_close($ch);
var_dump($content);
echo "</br>";





?>