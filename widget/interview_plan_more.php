<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$interview_kit_id=$_GET['id']; 
$str1=ADMIN_PATH.'/interview_plan';
$str2=$_SERVER["HTTP_REFERER"]; 
$str1=str_replace('https://www.','',$str1);
$str1=str_replace('https://','',$str1);
$str2=str_replace('https://www.','',$str2);
$str2=str_replace('https://','',$str2); 
$str2=substr($str2,0,strlen($str1));  
$response=array();  
if(is_numeric($interview_kit_id) && $interview_kit_id && $str1==$str2)
{
$sql_chapter='SELECT * FROM  interview_substage WHERE del=1 AND id= "'.$interview_kit_id.'"';
$result_chapter=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
$row_chapter=mysqli_fetch_array($result_chapter);
$s_id=$row_chapter['id']; 
$from_date=$row_chapter['from_date'];
$to_date=$row_chapter['to_date'];
$location=$row_chapter['location'];
$position_head=$row_chapter['position_head'];
$position=$row_chapter['position'];
$description=$row_chapter['description'];
if($from_date && $from_date!='0000-00-00 00:00:00')
$from_date=date('d-m-Y H:i',strtotime($from_date));
else
$from_date='';
if($to_date && $to_date!='0000-00-00 00:00:00')
$to_date=date('d-m-Y H:i',strtotime($to_date));
else
$to_date='';
$location=stripslashes($location);
$position=stripslashes($position);
$position_array=explode(',',$position);
$description=stripslashes($description);

$response["substageid"]=$s_id;
$response["from_date"]=$from_date;
$response["to_date"]=$to_date;
$response["location"]=$location;
$response["position_head"]=$position_head;
$response["position_array"]=$position_array;
$response["notes"]=$description;

echo json_encode($response); 
 			
			  
}							
?>
