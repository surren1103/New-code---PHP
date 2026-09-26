<?PHP
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
if(!function_exists('call_rnumber'))
{
function call_rnumber($length=1)
{
$numbers='';
while(strlen($numbers)<$length)
$numbers.=mt_rand(101,999);
$numbers=substr($numbers,0,$length);
return $numbers;
}
}

  
if (!function_exists('getReceiptFormat')) {
  function getReceiptFormat($job_category, $request_type)
  {
    $sql_receipt = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_receipt_setup WHERE del=1  AND job_category ='$job_category'  AND receipt_type ='$request_type' "));
    $r_id_ref = $sql_receipt['id'];
    $r_task_assign = $sql_receipt['task_assign'];
    $r_receipt_message = $sql_receipt['receipt_message'];
    $r_task_row = $sql_receipt['task_row'];
    $r_task_row_height = $sql_receipt['task_rheight'];
    if ($r_id_ref == '') {
      $sql_receipt = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_receipt_setup WHERE del=1  AND job_category ='all'  AND receipt_type ='$request_type' "));
      $r_id_ref = $sql_receipt['id'];
      $r_task_assign = $sql_receipt['task_assign'];
      $r_receipt_message = $sql_receipt['receipt_message'];
      $r_task_row = $sql_receipt['task_row'];
      $r_task_row_height = $sql_receipt['task_rheight'];
    }

    $sql_section = 'SELECT * FROM  att_receipt_sign WHERE receipt_id="' . $r_id_ref . '" AND del=1 ORDER BY staff_order ASC';
    $result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    $signature_row = array();
    /* if($request_type=='purchase_request')
  {
    $signature_row[1][]='<div class="rs_box" >Rs.</div>';
  }*/

    while (($row_section = mysqli_fetch_array($result_section)) != false) {
      $s_id = $row_section['id'];
      $staff_name = $row_section['staff_name'];
      $staff_designation = $row_section['staff_designation'];
      $staff_order = $row_section['staff_order'];
      $staff_row = $row_section['staff_row'];
      $staff_name = trim(stripslashes($staff_name));
      $staff_designation = stripslashes($staff_designation);
      $signature_row[$staff_row][] = '<p class="rid1">' . $staff_designation . ($staff_name ? '<br><small>' . $staff_name . '</small>' : '') . '</p>';
    }
    $signature_string = '';
    if (sizeof($signature_row) > 0) {
      ksort($signature_row);
      foreach ($signature_row as $row_id => $staff_list) {
        $t_staff = sizeof($staff_list);
        if ($t_staff > 0)
          $t_staff = round((100 / $t_staff), 2) . '%';
        else
          $t_staff = '20%';
        $signature_string .= '<table border="0" cellpadding="0" cellspacing="0" width="100%" height="50" > <tbody> <tr>';
        $alignstr = 'align="left"';
        foreach ($staff_list as $sid => $sname) {
          if ($request_type == 'purchase_request')
            $signature_string .= '<td ' . $alignstr . ' width="' . $t_staff . '"  valign="bottom" nowrap><div class="app_rs_box" >Rs.</div>' . $sname . '</td>';
          else
            $signature_string .= '<td ' . $alignstr . ' width="' . $t_staff . '"  valign="bottom" nowrap>' . $sname . '</td>';
          $alignstr = 'align="center"';
        }
        $signature_string .= '</tr> </tbody></table> ';
      }
    }

    $task_row = '<tr><td height="' . $r_task_row_height . '">&nbsp;</td><td>&nbsp;</td><td></td></tr>';

    $task_row_list = '';
    if ($r_task_assign == 1) {
      for ($r = 0; $r < $r_task_row; $r++) {
        $task_row_list .= $task_row;
      }
    }



    return array("task" => $r_task_assign, "taskrow" => $task_row_list, "message" => stripslashes($r_receipt_message), "sign" => $signature_string);
  }
}


if (!function_exists('convertNumberToWords')) {
  function convertNumberToWords($amt_number)
  {
    if ($amt_number == 0)
      return "Zero Only";

    $words = array(
      '0' => '', '1' => 'one', '2' => 'two', '3' => 'three', '4' => 'four', '5' => 'five',
      '6' => 'six', '7' => 'seven', '8' => 'eight', '9' => 'nine', '10' => 'ten',
      '11' => 'eleven', '12' => 'twelve', '13' => 'thirteen', '14' => 'fourteen', '15' => 'fifteen',
      '16' => 'sixteen', '17' => 'seventeen', '18' => 'eighteen', '19' => 'nineteen', '20' => 'twenty',
      '30' => 'thirty', '40' => 'forty', '50' => 'fifty', '60' => 'sixty', '70' => 'seventy',
      '80' => 'eighty', '90' => 'ninety'
    );
    $amt_number = str_replace('-', '', $amt_number);
    $amt_number = str_replace(',', '', $amt_number);
    $number_split = explode('.', $amt_number);
    $final_word_string = '';
    for ($a = 0; $a < 2; $a++) {
      $number = ltrim($number_split[$a], '0');
      if ($number !='') {
        $number_length = strlen($number);
        $number_array = array(0, 0, 0, 0, 0, 0, 0, 0, 0);
        $received_number_array = array();
        for ($i = 0; $i < $number_length; $i++) {
          $received_number_array[$i] = substr($number, $i, 1);
        }
        for ($i = 9 - $number_length, $j = 0; $i < 9; $i++, $j++) {
          $number_array[$i] = $received_number_array[$j];
        }
        $number_to_words_string = "";
        for ($i = 0, $j = 1; $i < 9; $i++, $j++) {
          if ($i == 0 || $i == 2 || $i == 4 || $i == 7) {
            if ($number_array[$i] == "1") {
              $number_array[$j] = 10 + $number_array[$j];
              $number_array[$i] = 0;
            }
          }
        }

        $value = "";
        for ($i = 0; $i < 9; $i++) {
          if ($i == 0 || $i == 2 || $i == 4 || $i == 7) {
            $value = $number_array[$i] * 10;
          } else {
            $value = $number_array[$i];
          }
          if ($value !=0) {
            $number_to_words_string .= $words["$value"] . " ";
          }
          if (($i == 1 && $value !=0) || ($i == 0 && $value !=0 && $number_array[$i + 1] == 0)) {
            $number_to_words_string .= "Crore ";
          }
          if (($i == 3 && $value !=0) || ($i == 2 && $value !=0 && $number_array[$i + 1] == 0)) {
            $number_to_words_string .= "Lakh ";
          }
          if (($i == 5 && $value !=0) || ($i == 4 && $value !=0 && $number_array[$i + 1] == 0)) {
            $number_to_words_string .= "Thousand ";
          }
          if (($i == 6 && $value !=0) && ($number_array[$i + 1] !=0 && $number_array[$i + 2] !=0)) {
            $number_to_words_string .= "Hundred and ";
          } else if ($i == 6 && $value !=0) {
            $number_to_words_string .= "Hundred ";
          }
        }
        if ($number_length > 9) {
          $number_to_words_string = "";
        }
        if (substr($number_to_words_string, -5) == ' and ')
          $number_to_words_string = substr($number_to_words_string, 0, -5);
        $final_word_string[$a] = $number_to_words_string;
      }
    }

    return ucwords(strtolower($final_word_string[0] . ($final_word_string[1] ? ' and ' . $final_word_string[1] . ' paise' : '')) . " Only");
  }
}


if (!function_exists('convertNumberFormat')) {
  function convertNumberFormat($amount)
  {
    $amount = trim($amount);
    if ($amount) {
      setlocale(LC_MONETARY, 'en_IN');
      if (ctype_digit($amount) || is_numeric($amount)) {
        // is whole number
        // if not required any numbers after decimal use this format
        if (function_exists('money_format'))
          $amount = money_format('%!.0n', $amount);
      } else {
        // is not whole number
        if (function_exists('money_format'))
          $amount = money_format('%!i', $amount);
      }
    }

    return $amount;
  }
}

?>
