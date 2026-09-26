<?PHP 
class whatsappapi
{
  function sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,$sms_send=0)
  {

    // API Token
    // $token = "UHNqY0RlVWkwdFgtaEIyaG1tZ3dBZjY0Vnh2YVF1RHVRZXA5WnU4N2JQMDo=";
    // $token="EAAbClMsxjgcBOxxnZC8rHHZCOftljZBizS8YeLNftzriP313gn3Ck0ywvxA7P7vuHy4MF4n2i9sSz189l1kcz3zh62ZBH1ozcMLT9YL1pZCbksBkVz9wxZCCOe6yuFXHhmD2hyZCVSuPSIVUTCRnJzGW54kRoSHZCltD8ZAKMEfUbpBhYEBUHUY6JdGZCelwN4GpqWD1xsIjHWuZCZC6jLdv";
    $token="EAAbClMsxjgcBOxxnZC8rHHZCOftljZBizS8YeLNftzriP313gn3Ck0ywvxA7P7vuHy4MF4n2i9sSz189l1kcz3zh62ZBH1ozcMLT9YL1pZCbksBkVz9wxZCCOe6yuFXHhmD2hyZCVSuPSIVUTCRnJzGW54kRoSHZCltD8ZAKMEfUbpBhYEBUHUY6JdGZCelwN4GpqWD1xsIjHWuZCZC6jLdv";
    
   
    //Enter your api token
    if (!empty($sms_mobile_no)) {
      $template = array(
          
        "name" =>"$template_id", //Whatsapp Template Name
         "language" => array(
            "code" => "en" // Language code, e.g., "en" for English
        ),
      "components" => array(
            array(
                "type" => "body",
                "parameters" => array(
                    array(
                        "type" => "text",
                        "text" => "$sms_message[0]" // Replace $param1 with actual first variable content
                    ),
                    array(
                        "type" => "text",
                        "text" => "$sms_message[1]" // Replace $param2 with actual second variable content
                    ),
                    array(
                        "type" => "text",
                        "text" => "$sms_message[2]" // Replace $param3 with actual third variable content
                    )
      
      )
      )
      )
      );
      $msg = array(
          
        "messaging_product" => "whatsapp", // This specifies the platform as WhatsApp
        "to" => "91$sms_mobile_no", // Recipient number in international format
        "type" => "Template",
        "template" => $template,
      );
    //$msg=$sms_message;
    
    // $template = array(
          
    //     "name" =>"$template_id", //Whatsapp Template Name
    //     "languageCode" => "en", //Message language English (en), Tamil (ta)
    //     // "bodyValues" => array("var1"), //Enter message variables
    //     "bodyValues" => $sms_message,
    //   );
    //   $msg = array(
          
    //     "countryCode" => "91",
    //     "phoneNumber" => "$sms_mobile_no",
    //     "type" => "Template",
    //     "template" => $template,
    //   );
    

      $JSON_DATA = json_encode($msg);
     //echo $JSON_DATA;
      //--CURL FUNCTION TO CALL THE API--
    //   $url = 'https://api.fitsysindia.com/whatsapp/';
    // $url = 'https://appnet.s3infosystem.in';
    $url='https://graph.facebook.com/v20.0/448149535055234/messages';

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
          'Authorization: Bearer ' . $token
        )
      );

      $response = curl_exec($ch);
      $err = curl_error($ch);


      curl_close($ch);

      if ($err) {
         //echo $err;
        return "cURL Error #:" . $err;
      } else {
   //echo "WRes.".$response;
        return $response;
      }
    }
  }
//
    
}




$obj = new whatsappapi; //creating new object

//$sms_mobile_no = 8220200468; //receiver mobile number
// $obj->sendWhatsappFile($sms_mobile_no,$sms_message,$template_id,''); //calling function to send message

?>
