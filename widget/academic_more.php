<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
$final_result[0]=0;
if($_SERVER['REQUEST_METHOD']=="GET")
{
	$course_array=array('ug' => 'U.G','uga' => 'U.G', 'pg' => 'P.G'); 
	$ctype=$course_array[addslashes($_REQUEST['ctype'])];
	$acyear=addslashes($_REQUEST['acyear']);
	$actype=($_REQUEST['ctype']=='uga'?"additional":"regular");
	if($ctype && $acyear){ 
		$sql_select="SELECT * FROM  basic_setup_academic WHERE course_name='$ctype' AND academic_batch='$actype' AND academic_year='$acyear' AND del=1";
		$result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select);
		$row_select=mysqli_fetch_array($result_select);
		$pg_ac_id=$row_select['id'];
		$pg_from_date=$row_select['from_date'];
		$pg_to_date=$row_select['to_date'];
			   
		if($pg_from_date && $pg_from_date!='0000-00-00') $pg_from_date=date('d-m-Y',strtotime($pg_from_date));
		else $pg_from_date='';

		if($pg_to_date && $pg_to_date!='0000-00-00') $pg_to_date=date('d-m-Y',strtotime($pg_to_date));
		else $pg_to_date='';
		if($pg_ac_id){
			$final_result[0]=1;
			$final_result[1]=$pg_ac_id;
			$final_result[2]=$pg_from_date;
			$final_result[3]=$pg_to_date; 
		}
	} 
}

 

  echo json_encode($final_result);
?>
