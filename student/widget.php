<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['suclgusername_login'];
//////////////Log////////////
include('config.php');
include('log.php');
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
//////////////Set Time Zone/////////////////

date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_dt=date("Y-m-d H:i:s");
//////////////Set USer True Name/////////////////
$sql_log="SELECT student_name, id  from  student_profile_tb where register_no ='$a_username' AND del=1";
$result_log=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_log);
if($result_log)
{
$rows_log = mysqli_fetch_array($result_log);
$bs_client_name = $rows_log[0];
$bs_username_id=$rows_log[1];
$bs_member_photo=$rows_log[2];
}
$bs_path='../files/student_idcard/'.$a_username.'.png';
if(file_exists($bs_path) && $bs_member_photo)
$bs_member_photo=$bs_path;
else
$bs_member_photo='img/profile-avatar.jpg';









$basic_style_details_array=array();
$basic_js_details_array=array();
//<link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
$basic_style_details_array['basic']='
<meta http-equiv="cache-control" content="private">
<meta http-equiv="X-UA-Compatible" content="IE=edge, chrome=1" />
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<!-- Bootstrap core CSS -->
<link href="css/bootstrap.min.css" rel="stylesheet">
<link href="css/bootstrap-reset.css" rel="stylesheet">
<!--external css-->
<link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
<link href="assets/simple-line-icons/css/simple-line-icons.css" rel="stylesheet" />
<!-- Custom styles for this template -->
<link href="css/style.css" rel="stylesheet">
<link href="css/style-responsive.css" rel="stylesheet" />
<link href="css/menu.css" rel="stylesheet">';
$basic_style_details_array['color_picker']='
<link rel="stylesheet" type="text/css" href="assets/bootstrap-colorpicker/css/colorpicker.css" />';
$basic_style_details_array['date_picker']='
<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css" />';
$basic_style_details_array['time_picker']='
<link rel="stylesheet" type="text/css" href="assets/timepicker/css/timepicker.min.css" />';

$basic_style_details_array['date_range']='
<link rel="stylesheet" type="text/css" href="assets/bootstrap-daterangepicker/daterangepicker.css" />';
$basic_style_details_array['drop_down']='
<link rel="stylesheet" type="text/css" href="assets/dropdown/multiple-select.css" />';
$basic_js_details_array['basic']='
<!-- js placed at the end of the document so the pages load faster -->
<script src="js/jquery.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="log.js"></script>
<script src="js/jquery.scrollTo.min.js"></script>
<script src="js/jquery.nicescroll.js" type="text/javascript"></script>
<script type="text/javascript" src="js/jquery.validate.min.js"></script>
<script src="js/jquery-ui-1.9.2.custom.min.js"></script>
<!--custom switch-->
<script src="js/bootstrap-switch.js"></script>
<!--custom tagsinput-->
<script src="js/jquery.tagsinput.js"></script>
<!--common script for all pages-->
<script src="js/common-scripts.js"></script>
<!--script for this page-->
<script src="js/form-validation-script.js"></script>
<script src="email_notification.js" type="text/javascript"></script>
<script src="image_uploader.js" language="javascript"> </script>
';

$basic_js_details_array['advance']='
<!--script for this page-->
<script src="js/form-component.js"></script>  ';
$basic_js_details_array['color_picker']='
<script type="text/javascript" src="assets/bootstrap-colorpicker/js/bootstrap-colorpicker.js"></script>';
$basic_js_details_array['date_picker']='
<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>';
$basic_js_details_array['date_range']='
<script type="text/javascript" src="assets/bootstrap-daterangepicker/date.js"></script>
<script type="text/javascript" src="assets/bootstrap-daterangepicker/daterangepicker.js"></script>';

$basic_js_details_array['text_editor']='
<script type="text/javascript" src="assets/texteditor/jquery.tinymce.min.js"></script>
<script type="text/javascript" src="assets/texteditor/texteditor.min.js"></script>
<script type="text/javascript" src="assets/texteditor/texteditor.js"></script>';

$basic_js_details_array['text_editor_full']='
<script type="text/javascript" src="assets/texteditor/jquery.tinymce.min.js"></script>
<script type="text/javascript" src="assets/texteditor/rte_script.js"></script>
<script type="text/javascript" src="assets/texteditor/texteditor.min.js"></script>
<script type="text/javascript" src="assets/texteditor/full_texteditor.js"></script>';

$basic_js_details_array['drop_down']='
<script src="assets/dropdown/multiple-select.js"></script>';
$basic_js_details_array['date_time_picker']='
<link rel="stylesheet" type="text/css" href="assets/datetimepicker/css/bootstrap-datetimepicker.css" />
<script src="assets/datetimepicker/js/moment.js"></script>
<script src="assets/datetimepicker/js/bootstrap-datetimepicker.min.js"></script>';

$basic_js_details_array['time_picker']='
<script src="assets/timepicker/js/timepicker.min.js"></script>';


$basic_js_details_array['jcolor']='
<script src="assets/jscolor/jscolor.js"></script>';


$basic_js_details_array['printelement']='
<script src="js/jquery.printElement.js"></script>
<script src="js/jquery-migrate-1.0.0.js"></script>';

if(!function_exists('call_pagenation'))
{
function call_pagenation($total_pages,$first_link_ref,$page,$news_link_details,$limit)
{
				$adjacents = 3;
				/* Setup vars for query. */
				$targetpage = $first_link_ref ; 	//your file name  (the name of this file)
				$limit = $limit; 								//how many items to show per page
				$page = $page;
				if($page)
				$start = ($page - 1) * $limit; 			//first item to display on this page
				else
				$start = 0;
				if($start>$total_pages)
				{
				$start = 0;
				$page=0;
				}							//if no page var is given, set start to 0

				/* Setup page vars for display. */
				if ($page == 0) $page = 1;					//if no page var is given, default to 1.
				$prev = $page - 1;							//previous page is page - 1
				$next = $page + 1;							//next page is page + 1
				$lastpage = ceil($total_pages/$limit);		//lastpage is = total pages / items per page, rounded up.
				$lpm1 = $lastpage - 1;						//last page minus 1

				/*
				Now we apply our rules and draw the pagination object.
				We're actually saving the code to a variable in case we want to draw it more than once.
				*/
				$pagination = "";
				if($lastpage > 1)
				{
				$pagination .= "<ul class='pagination'>";
				//previous button
				if ($page > 1)
				$pagination.= "<li><a href='$targetpage?".$news_link_details."page=$prev'><</a></li>";
				else
				$pagination.= "<li><a href='#'><</a></li>";

				//pages
				if ($lastpage < 7 + ($adjacents * 2))	//not enough pages to bother breaking it up
				{
				for ($counter = 1; $counter <= $lastpage; $counter++)
				{
				if ($counter == $page)
				$pagination.= "<li class='active'><a href='#'>$counter</a></li>";
				else
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$counter\">$counter</a></li>";
				}
				}
				elseif($lastpage > 5 + ($adjacents * 2))	//enough pages to hide some
				{
				//close to beginning; only hide later pages
				if($page < 1 + ($adjacents * 2))
				{
				for ($counter = 1; $counter < 4 + ($adjacents * 2); $counter++)
				{
				if ($counter == $page)
				$pagination.= "<li class='active'><a href='#'>$counter</a></li>";
				else
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$counter\">$counter</a></li>";
				}
				$pagination.= "<li><a href='#'>...</a></li>";
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$lpm1\">$lpm1</a></li>";
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$lastpage\">$lastpage</a></li>";
				}
				//in middle; hide some front and some back
				elseif($lastpage - ($adjacents * 2) > $page && $page > ($adjacents * 2))
				{
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=1\">1</a></li>";
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=2\">2</a></li>";
				$pagination.= "<li><a href='#'>...</a></li>";
				for ($counter = $page - $adjacents; $counter <= $page + $adjacents; $counter++)
				{
				if ($counter == $page)
				$pagination.= "<li class='active'><a href='#'>$counter</a></li>";
				else
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$counter\">$counter</a></li>";
				}
				$pagination.= "<li><a href='#'>...</a></li>";
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$lpm1\">$lpm1</a></li>";
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$lastpage\">$lastpage</a></li>";
				}
				//close to end; only hide early pages
				else
				{
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=1\">1</a></li>";
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=2\">2</a></li>";
				$pagination.= "<li><a href='#'>...</a></li>";
				for ($counter = $lastpage - (2 + ($adjacents * 2)); $counter <= $lastpage; $counter++)
				{
				if ($counter == $page)
				$pagination.= "<li class='active'><a href='#'>$counter</a></li>";
				else
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$counter\">$counter</a></li>";
				}
				}
				}

				//next button
				if ($page < $counter - 1)
				$pagination.= "<li><a href=\"$targetpage?".$news_link_details."page=$next\">></a></li>";
				else
				$pagination.= "<li><a href='#'>></a></li>";
				$pagination.= "</ul>";
				}
				$results[0]=$pagination;
				$results[1]=$start;
				return $results;
			}
}




if(!function_exists('parseString'))
{

function parseString($str,$minChars)
{
$m_menu_name_link=strtolower(trim($str));
$m_menu_name_link=preg_replace('/\s/', '_', $m_menu_name_link);
$m_menu_name_link=mb_convert_encoding($m_menu_name_link, 'HTML-ENTITIES', 'UTF-8');
$h_link= preg_replace('/[^A-Z\_a-z\_0-9]/', '', $m_menu_name_link);
$h_link_2=str_replace('_','',$h_link);
if(is_numeric($h_link_2))
$minChars+=30;

        $charCount=0;
        $prev_char_count=0;
        $output="";
        $token = explode(" ", $str);
        for( $i=0,$limit=count($token); $i<$limit; ++$i)
        {
                if($charCount < $minChars)
                {
                        $output.=$token[$i] . " " ;
                        $charCount += strlen($token[$i]);
                        $prev_char_count= strlen($token[$i])+1;
                }
                else
                {
                        $output =trim(substr($output,0,-($prev_char_count)))."...";
                        break;
                }
        }
if($output=='')
$output=$token[0];
return $output;
}
}
if(!function_exists('callPrintHeader'))
{
function callPrintHeader($header_content, $htype='large')
{
$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$banner_image=$row_c_academic['banner_image'];
if($banner_image && $htype='large')
$i_logo_link="<img src='../img/global_images/$banner_image'  width='500' height='100'  />";
else if($banner_image)
$i_logo_link="<img src='../img/global_images/$banner_image'  width='300'  />";

echo '<div id="printingHeader" style="display:none;"><table class="header_table" height="96" border="0" cellpadding="0" cellspacing="0" width="100%" >
    <tbody><tr>
      <td height="95" align="center" valign="middle" width="70%">'.$i_logo_link.'</td>
      <td nowrap="" valign="top" width="30%"><div class="promote_card">
          '.$header_content.'
      </div></td>
    </tr>
  </tbody></table></div>';
}
}

if(!function_exists('convertNYear'))
{
function convertNYear($year, $ctype='1')
{
if(strtolower($ctype)=="u.g")
$year_label_array=array('','I','II','III','IV','Int.','VI','VII','VIII','IX','X');
else if(strtolower($ctype)=="p.g")
$year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');
else
$year_label_array=array('','I','II','III','IV','V','VI','VII','VIII','IX','X');

return $year_label_array[$year];
}
}

if(!function_exists('convertNumberToWords'))
{
function convertNumberToWords($number){
        $words = array(
        '0'=> '' ,'1'=> 'one' ,'2'=> 'two' ,'3' => 'three','4' => 'four','5' => 'five',
        '6' => 'six','7' => 'seven','8' => 'eight','9' => 'nine','10' => 'ten',
        '11' => 'eleven','12' => 'twelve','13' => 'thirteen','14' => 'fourteen','15' => 'fifteen',
        '16' => 'sixteen','17' => 'seventeen','18' => 'eighteen','19' => 'nineteen','20' => 'twenty',
        '30' => 'thirty','40' => 'forty','50' => 'fifty','60' => 'sixty','70' => 'seventy',
        '80' => 'eighty','90' => 'ninety');
        $number_length = strlen($number);
        $number_array = array(0,0,0,0,0,0,0,0,0);
        $received_number_array = array();
        for($i=0;$i<$number_length;$i++){    $received_number_array[$i] = substr($number,$i,1);    }
        for($i=9-$number_length,$j=0;$i<9;$i++,$j++){ $number_array[$i] = $received_number_array[$j]; }
        $number_to_words_string = "";
        for($i=0,$j=1;$i<9;$i++,$j++){
            if($i==0 || $i==2 || $i==4 || $i==7){
                if($number_array[$i]=="1"){
                    $number_array[$j] = 10+$number_array[$j];
                    $number_array[$i] = 0;
                }
            }
        }

        $value = "";
        for($i=0;$i<9;$i++){
            if($i==0 || $i==2 || $i==4 || $i==7){    $value = $number_array[$i]*10; }
            else{ $value = $number_array[$i];    }
            if($value!=0){ $number_to_words_string.= $words["$value"]." "; }
            if($i==1 && $value!=0){    $number_to_words_string.= "Crores "; }
            if($i==3 && $value!=0){    $number_to_words_string.= "Lakhs ";    }
            if($i==5 && $value!=0){    $number_to_words_string.= "Thousand "; }
            if($i==6 && $value!=0){    $number_to_words_string.= "Hundred and "; }
        }
        if($number_length>9){ $number_to_words_string = ""; }
		if(substr($number_to_words_string,-5)==' and ')
		$number_to_words_string=substr($number_to_words_string,0,-5);

        return ucwords(strtolower($number_to_words_string)." Only");
}
}



if(!function_exists('convertNumberFormat'))
{
function convertNumberFormat($amount){

    if($amount!=0)
    {
    setlocale(LC_MONETARY, 'en_IN');
    if (ctype_digit($amount) ) {
         // is whole number
         // if not required any numbers after decimal use this format
	    if(function_exists('money_format'))
         $amount = money_format('%!.0n', $amount);
    }
    else {
         // is not whole number
	    if(function_exists('money_format'))
         $amount = money_format('%!i', $amount);
    }
    }

      return $amount;

}
}

if(!function_exists('IND_money_format'))
{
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
}

?>
