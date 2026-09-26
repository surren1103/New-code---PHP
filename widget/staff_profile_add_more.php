<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
if($_SERVER['REQUEST_METHOD']=="GET")
{
	$flag=$_REQUEST['flag'];
	if($flag==1)
	{
	$results='';
	$degree_name=$_GET['degree_name'];
	$major_name=$_GET['major_name'];
	$degree_name=addslashes($degree_name);
	$major_name=addslashes($major_name);
	$sql_section='SELECT * FROM  edu_allied_tb WHERE category="'.$degree_name.'" AND sub_category="'.$major_name.'" AND del=1 ORDER BY category_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
		$category_sname=$row_section['category_sname'];
		$category_name=stripslashes($category_name);
		$category_sname=stripslashes($category_sname);
		$results.="<option value='$s_id' title='".htmlentities($category_name,ENT_QUOTES)."'>".htmlentities($category_sname,ENT_QUOTES)."</option>";
	}
	echo $results;
	}
	else if($flag==2)
	{
		$department_id=$_REQUEST['id'];
			$designation_details='<select name="designation" id="designation"  class="form-control" ><option value="">--Select--</option>';
		if($department_id && is_NUMERIC($department_id))
		{
			$sql_section='SELECT * FROM  staff_desg_master WHERE d_id="'.$department_id.'"  AND del=1 ORDER BY d_order ASC';
			$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
			while(($row_section=mysqli_fetch_array($result_section))!=false)
			{
					$s_id=$row_section['id'];
					$category_name=$row_section['name'];
					$category_name=stripslashes($category_name);
				$designation_details.= "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";

			}
		}
		$designation_details.='</select>';
		echo $designation_details;

	}
	else if($flag==3)
	{
	$results='';
	$staff_id=$_GET['staff_id'];
	$staff_id=addslashes($staff_id);
	$sql_validate="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$staff_id'  ORDER BY created_dt DESC";
	$result_validate=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_validate);
	if(mysqli_num_rows($result_validate)==0)
	$result='<p style="color:#00BF00;font-size:12px;font-weight:bold;">Available</p>';
	else
	$result='<p style="color:#B60A0E;font-size:12px;font-weight:bold;">Not Available</p>';
	echo $result;
  }

}
?>
