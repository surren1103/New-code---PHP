<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=='GET')
{
$flag=$_GET['flag'];
$accession_no=$_GET['accession_no'];
$accession_no=addslashes($accession_no); 
$sql_book="Select id from book_tb where accession_no='$accession_no' AND del=1";
$result_book=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_book);
if(mysqli_num_rows($result_book)==0) 
$result='<p style="color:#00BF00;font-size:12px;font-weight:bold;">Available</p>';
else
$result='<p style="color:#B60A0E;font-size:12px;font-weight:bold;">Not Available</p>';
echo $result;
}

?>