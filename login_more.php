<?PHP 
session_start();
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['bslogin_time'];
require('config.php');
//////////////Log////////////
$status=0;
$sql_fee="SELECT * FROM 	punchtimedetails  where  p_date>='$a_username'   ORDER BY id DESC" ;
$result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
if(mysqli_num_rows($result_fee)>0)
{
  $_SESSION['bsusername_login']='igrapix';
$status=1;
}
echo $status;
?>
