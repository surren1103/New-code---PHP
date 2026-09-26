<?PHP
session_start();
if(!$_SESSION['myusername_login']){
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

?>
