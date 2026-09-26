<?PHP 
error_reporting(E_ALL ^ E_NOTICE);
include('config.php');
if($_SERVER['REQUEST_METHOD']=='GET')
{
$user_name=$_GET['user_name'];
$user_date=$_GET['user_date'];
$flag=$_GET['flag'];
$ref_url= $_GET["referer"]; 
$response["accessdetails"] = array();
$user_name_details='';
if($user_name!='')
{

$user_name_details="AND log_username='".$user_name."'";
} 
$date_details='';
if($user_date!='')
{
$user_date=date('Y-m-d',strtotime($user_date)); 
$date_details="AND DATE(log_timestamp) ='".$user_date."'"; 
} 
 
if($flag==1 && $user_date && $user_name && strstr($ref_url,'igrapix.org')==true && $user_name_details && $date_details)
{
$response["accessflag"]=0;
$mis_used=array();
$sql_select="SELECT * FROM  log_tb WHERE del=1 AND log_page='index' AND log_operation='login' $user_name_details $date_details ORDER BY log_timestamp ASC";
$counter=0;
$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
while(($row_select=mysqli_fetch_array($result_select))!=false)
{
$response["accessflag"]=1;
$log_id_ref=$row_select['id'];
$log_timestamp_ref=$row_select['log_timestamp'];
$log_username_ref=$row_select['log_username'];
$log_page_ref=$row_select['log_page']; 	
$log_operation_ref =$row_select['log_operation']; 		
$log_status_ref=$row_select['log_status']; 	 	
$log_description_ref=$row_select['log_description']; 		 	
$log_ipaddress_ref=$row_select['log_ipaddress']; 	
$log_os_ref=$row_select['log_os'];
$log_session_ref=$row_select['log_session'];  			 
$Lidate='';
$Liuser='';
$Litime='';
$Listatus='';
$Lotime='';
$Lastime='';
$process='';
$process_time='';
$process_op='';
$process_ip='';
$process_device='';
if($log_status_ref!='Successful')
{
if($operation_details_ref=='' || trim(strtolower($operation_details_ref))==trim(strtolower($log_operation_ref)))
{	 
$Litime=date('h:i:s a',strtotime($log_timestamp_ref));
if($log_status_ref=='Successful')
$Listatus='S';
else
$Listatus='F';
$access_arr=array();
$access_arr["intime"]=stripslashes($Litime);
$access_arr["outtime"]= '00:00:00';
$access_arr["astatus"]= $Listatus;
$access_arr["workingtime"]='00:00:00'; 
$access_arr["workingsec"]=0; 
$access_arr["outstatus"]='I';  
array_push($response["accessdetails"], $access_arr);
$counter++;
}
}
else
{
$sql_select_2="SELECT * FROM  log_tb WHERE del=1 AND id>='".$log_id_ref."' AND log_username='".$log_username_ref."' AND log_timestamp>='".$log_timestamp_ref."' AND log_session='".$log_session_ref."' AND log_os='".$log_os_ref."' $to_date_details ORDER BY log_timestamp ASC";
$result_select_2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_2);
if(mysqli_num_rows($result_select_2)>0)
{
$l_counter=0;
$o_counter=0;
while(($row_select_2=mysqli_fetch_array($result_select_2))!=false)
{
$log_page=$row_select_2['log_page']; 	
$log_operation =$row_select_2['log_operation']; 		
$log_status=$row_select_2['log_status']; 	 	
$log_description=$row_select_2['log_description']; 	 	
$log_timestamp=$row_select_2['log_timestamp']; 	 	
$log_ipaddress=$row_select_2['log_ipaddress']; 	
$log_os=$row_select_2['log_os']; 	 	
$log_username=$row_select_2['log_username']; 
if(trim(strtolower($log_operation))=='print screen')
$mis_used['PS']++;
 $Lastime=$log_timestamp;
if($log_page=='index' && $log_operation=='login' && $log_status=='Successful' && $l_counter!=0)
break;  
if($l_counter==0)
{
$Litime=$log_timestamp;
if($log_status=='Successful')
$Listatus='S';
else
$Listatus='F'; 
}
if($log_page=='logout')
{
$Lotime=$log_timestamp;
} 


$l_counter++;
}
if($operation_details_ref=='' || $o_counter>0)
{
$access_arr=array();
$access_arr["intime"]=date('h:i:s a',strtotime($Litime));
$access_arr["astatus"]=$Listatus;
if($Lotime){
$ddiff=date_difference($Litime,$Lotime);
$access_arr["outtime"]=date('h:i:s a',strtotime($Lotime));
$access_arr["workingtime"]=$ddiff[0]; 
$access_arr["workingsec"]=$ddiff[1]; 
if($log_description)
$access_arr["outstatus"]=$log_description; 
else
$access_arr["outstatus"]='C';  
}
else
{
if($Lastime)
{
$ddiff=date_difference($Litime,$Lastime);
$access_arr["outtime"]=date('h:i:s a',strtotime($Lastime));
$access_arr["workingtime"]=$ddiff[0]; 
$access_arr["workingsec"]=$ddiff[1]; 
$access_arr["outstatus"]='I';  
}
else
{
$access_arr["outtime"]='00:00:00'; 
$access_arr["workingtime"]='00:00:00'; 
$access_arr["workingsec"]=0; 
$access_arr["outstatus"]='I';  
}
}
array_push($response["accessdetails"], $access_arr);
$counter++;
}}}
}
}
else 
$response["accessflag"]=0;
//////////////Misused////////////////////
if(sizeof($mis_used)>0)
{
foreach($mis_used as $mis => $mvalue)
$response["misused"].=$mis.' => '.$mvalue.', ';
if($response["misused"])
$response["misused"]=' (Misused: '.substr($response["misused"],0,-2).')';
}
echo json_encode($response);
}
function GetBetween($content,$start,$end){
    $r = explode($start, $content);
    if (isset($r[1])){
        $r = explode($end, $r[1]);		
        return $r[0];
    }
	else
    return $content;
}
function date_difference($from_date,$to_date)
{ 
$diff=0;
$diff=strtotime($to_date)-strtotime($from_date);
$result='';
if($diff>0)
{
$years   = floor($diff / (365*60*60*24)); 
$months  = floor(($diff - $years * 365*60*60*24) / (30*60*60*24)); 
$days    = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
$days1   = floor(($diff/(60*60*24)));
$hours1   = floor(($diff/(60*60)));
$hours   = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24 - $days*60*60*24)/ (60*60));
$mins    = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24 - $days*60*60*24 - $hours*60*60)/ 60); 
$seconds = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24 - $days*60*60*24 - $hours*60*60 - $mins*60));
if($days1>0)
$result=str_pad($days1,2,'0',STR_PAD_LEFT).' D ';
$result.=str_pad($hours,2,'0',STR_PAD_LEFT).':'.str_pad($mins,2,'0',STR_PAD_LEFT).':'.str_pad($seconds,2,'0',STR_PAD_LEFT);
}
else
{
$result='00:00:00';
}
$fresult[0]=$result;
$fresult[1]=$diff;
return $fresult;
}
?>