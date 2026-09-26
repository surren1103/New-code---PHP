<?PHP 
$url=$_SERVER['REQUEST_URI'];
$split_url_1=explode("?",$url);
$split_url=explode("/",$split_url_1[0]);

$b_split_url=$split_url[sizeof($split_url)-1];
if($b_split_url=='')
{
$b_split_url='index';
}
$file_name=$b_split_url.".php";
$file_name=trim($file_name);
if (file_exists($file_name))
{
require($file_name);
}
?>
