<?PHP
function datestrFormat($idate,$itype)
{ 
if($itype==1)
{
if(date('d-m-Y')==date('d-m-Y',strtotime($idate)))
{
return date('h:i a',strtotime($idate));
}
else
{

$diff = abs(strtotime(date('Y-m-d H:i:s')) - strtotime($idate)); 
$years=0; 
if($diff>0)
{
$years   = floor($diff / (365*60*60*24));  
}

if($years==0)
return date('M d',strtotime($idate));
else
return date('y M d',strtotime($idate));
}
}
else
{ 
$diff = abs(strtotime(date('Y-m-d H:i:s')) - strtotime($idate)); 
 
$hours=0;
$days=0;
$years=0;
$months=0;
$mins=0;

if($diff>0)
{
$years   = floor($diff / (365*60*60*24)); 
$months  = floor(($diff - $years * 365*60*60*24) / (30*60*60*24)); 
$days    = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));
$days1    = floor(($diff/(60*60*24)));
$hours   = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24 - $days*60*60*24)/ (60*60));
$mins  = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24 - $days*60*60*24 - $hours*60*60)/ 60); 
//$seconds = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24 - $days*60*60*24 - $hours*60*60 - $mins*60));
}
if($years==0 && $months==0 && $days==0 && $hours==0 && $mins>0)
$result=date('h:i a',strtotime($idate)).' ('.$mins.' mins ago)';
else if($years==0 && $months==0 && $days==0 && $hours>0)
{
if($hours==1)
$result=date('h:i a',strtotime($idate)).' ('.$hours.' hour ago)';
else
$result=date('h:i a',strtotime($idate)).' ('.$hours.' hours ago)';
}
else if($years==0 && $months==0 && $days>0)
{
if($days==1)
$result=date('M d | h:i a',strtotime($idate)).' ('.$days.' day ago)';
else
$result=date('M d | h:i a',strtotime($idate)).' ('.$days.' day ago)';
}
else if($years==0 && $months==0)
$result=date('M d | h:i a',strtotime($idate));
else
$result=date('y M d | h:i a',strtotime($idate));
 
return $result;
}
}
?>

