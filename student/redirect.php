<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$url=$_REQUEST['url'];
if($url)
header("location:../".$url);
?>