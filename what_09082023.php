<?PHP 
class whatsappapi
{
  function sendWhatsappFile($phone_no)
  {
    // API Token
    $token = "UHNqY0RlVWkwdFgtaEIyaG1tZ3dBZjY0Vnh2YVF1RHVRZXA5WnU4N2JQMDo="; //Enter your api token

    if (!empty($phone_no)) {

      $template = array(
        "name" => "hostel_homepass", //Whatsapp Template Name
        "languageCode" => "en", //Message language English (en), Tamil (ta)
        "bodyValues" => array("var1"), //Enter message variables
      );

      $msg = array(
        "countryCode" => "91",
        "phoneNumber" => "$phone_no",
        "type" => "Template",
        "template" => $template,
      );

      $JSON_DATA = json_encode($msg);

      //--CURL FUNCTION TO CALL THE API--
      $url = 'https://api.fitsysindia.com/whatsapp/';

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
         // echo $err;
        return "cURL Error #:" . $err;
      } else {
         // echo $response;
        return $response;
      }
    }
  }
}




$obj = new whatsappapi; //creating new object

$phone_no = 8220200468; //receiver mobile number
$obj->sendWhatsappFile($phone_no); //calling function to send message

?>
