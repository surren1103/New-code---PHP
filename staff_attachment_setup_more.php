<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');
if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
 if($flag==1)
{
  $mcategory_id=$_REQUEST['id'];
  $r_id=$_REQUEST['rid'];
    $scategory_details='<select name="scategory['.$r_id.']" id="scategory[]"  class="form-control" onchange="call_mscategory('.$r_id.',this.value)"><option value="">--Select--</option>';
  if($mcategory_id && is_NUMERIC($mcategory_id))
  {
    $sql_section='SELECT * FROM  staff_attachment_scategory WHERE d_id="'.$mcategory_id.'"  AND del=1 ORDER BY d_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
        $s_id=$row_section['id'];
        $category_name=$row_section['name'];
        $category_name=stripslashes($category_name);
      $scategory_details.= "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";

    }
  }
  $scategory_details.='</select>';
  echo $scategory_details;

}


 if($flag==2)
{
  $mcategory_id=$_REQUEST['sid'];
  $scategory_id=$_REQUEST['id'];
    $r_id=$_REQUEST['rid'];
    $mscategory_details='<select name="mscategory['.$r_id.']" id="mscategory[]"  class="form-control" ><option value="">--Select--</option>';
  if($mcategory_id && is_NUMERIC($mcategory_id) && $scategory_id && is_NUMERIC($scategory_id))
  {
    $sql_section='SELECT * FROM  staff_attachment_mscategory WHERE category="'.$mcategory_id.'" AND  sub_category="'.$scategory_id.'" AND del=1 ORDER BY category_order ASC';
    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    while(($row_section=mysqli_fetch_array($result_section))!=false)
    {
        $s_id=$row_section['id'];
        $category_name=$row_section['category_name'];
        $category_name=stripslashes($category_name);
      $mscategory_details.= "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";

    }
  }
  $mscategory_details.='</select>';
  echo $mscategory_details;

}

}



?>
