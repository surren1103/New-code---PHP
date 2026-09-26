<?PHP
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$url=$_SERVER['REQUEST_URI'];
$split_url_1=explode("?",$url);
$split_url=explode("/",$split_url_1[0]);

$b_split_url=$split_url[sizeof($split_url)-1];
if($b_split_url=='')
{
$b_split_url='index';
}
$file_name=trim($file_name);
if(substr($b_split_url,sizeof($b_split_url)-4,4)=='.php')
$file_name=$b_split_url;
else
$file_name=$b_split_url.".php";


if (file_exists($file_name))
require($file_name);
else
require('dashboard.php');

?>
