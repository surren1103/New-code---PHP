<?PHP 


$url = 'https://sms.infronics.com:6443/SendSMS.aspx?';
/*
$userid = 'apdch';
$password = 'Apdch@12345';
//$mobileno = '919043034644';
$mobileno = '919176532599';
$message = 'Dear Parent, 
Your leave request home pass to approve click the link apdch.edu.in  
-APDCH';
$sendernumber = "0000";
$sendername = "APDCHM";
$category = '2';
$subject = "TestSMS";
$templateid= '1207161761251300027';
$peid='1201159194745994808';
*/

$userid = 'apdch';
$password = 'Apdch@12345';
$sms_staff_name='G Kaarthikaa';
$req_link='apdch.edu.in/pr.php?id=11581s1232';
//$mobileno = '919043034644';
$mobileno = '919176532599';
$message = 'Dear Parent, Your ward '.stripslashes($sms_staff_name).' request home pass to approve click the link '.$req_link.'  -APDCH Hostel';
$sendernumber = "0000";
$sendername = "APDCHM";
$category = '2';
$subject = "TestSMS";
$templateid= '1207164699451853636';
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