<?PHP
function sendSMS($receipientno,$sms_message,$template_id,$sms_send=0)
{
  $url = 'https://sms.infronics.com:6443/SendSMS.aspx?';

$userid = 'RIT';
$password = 'RIT@12345';
$mobileno = $receipientno;
$message = $sms_message;
$sendernumber = "0000";
$sendername = "RITM";
$category = '2';
$subject = "TestSMS";
$templateid= $template_id;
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
 return $content;
var_dump($content);
echo "</br>";  

}
function utftotsciihex($txt)
{
$utf8 ='';
$max = strlen($txt);
for ($i = 0; $i < $max; $i) {
if ($txt[$i] == "&" && $txt[($i+1)] == "#"){
$neu = str_pad(dechex(substr($txt,($i+2),4)),4,'0',STR_PAD_LEFT);
$i+=7;
}
else {
$neu=str_pad(bin2hex(mb_convert_encoding($txt[$i], 'UCS-2', 'auto')),4,'0',STR_PAD_LEFT);
$i++;
}
$utf8 .= $neu;
}
return $utf8;
}
?>
