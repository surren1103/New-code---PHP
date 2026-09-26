<?PHP 
class whatsappapi
{
  function sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,$attachment,$sms_send=0)
  {

    // API Token
    $token = "EAAbClMsxjgcBOxxnZC8rHHZCOftljZBizS8YeLNftzriP313gn3Ck0ywvxA7P7vuHy4MF4n2i9sSz189l1kcz3zh62ZBH1ozcMLT9YL1pZCbksBkVz9wxZCCOe6yuFXHhmD2hyZCVSuPSIVUTCRnJzGW54kRoSHZCltD8ZAKMEfUbpBhYEBUHUY6JdGZCelwN4GpqWD1xsIjHWuZCZC6jLdv"; //Enter your api token
    if (!empty($sms_mobile_no)) {
      $template = array(
        "name" =>"$template_id", //Whatsapp Template Name
        "languageCode" => "en", //Message language English (en), Tamil (ta)
       //"bodyValues" => array("2nd","01-10-2023","02:00pm"), //Enter message variables
       "bodyValues" => $sms_message,
         //"headerValues"=> ["https://www.cis.apdch.edu.in/files/circular/333620230926172928.pdf" ], //e.g "https://gbpublicschool.edu.in/files/happy_independence_day.jpg"
        
     "headerValues"=> [$attachment],
      );
      $msg = array(
        "countryCode" => "91",
        "phoneNumber" => "$sms_mobile_no",
        "type" => "Template",
        "template" => $template,
      );
    //$msg=$sms_message;

      $JSON_DATA = json_encode($msg);
      //--CURL FUNCTION TO CALL THE API--
      $url = 'https://appnet.s3infosystem.in';

      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
      curl_setopt($ch, CURLOPT_POSTFIELDS, $JSON_DATA);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt(
        $ch,
        CURLOPT_HTTPHEADER,
        array(
          'Content-Type: application/json',
          'Content-Length: ' . strlen($JSON_DATA),
          'Authorization: Basic ' . $token
        )
      );

      $response = curl_exec($ch);
      $err = curl_error($ch);


      curl_close($ch);

      if ($err) {
         //echo "Error".$err;
        return "cURL Error #:" . $err;
      } else {
     //echo "Res.".$response;
        return $response;
      }
    }
  }
//
    
}




$obj = new whatsappapi; //creating new object

$sms_mobile_no = 8220200468; //receiver mobile number
 $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,''); //calling function to send message

?>
