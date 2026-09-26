<?PHP 
session_start();
if(!$_SESSION['bsusername_login']){
header("location:logout");
}
include('config.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
if($_SERVER['REQUEST_METHOD']=='GET')
{
$main_menu=$_GET['main_menu'];
$flag=$_GET['flag'];

if($flag==1)
{
 $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="0" id="mySampleTable"  class="table table-bordered">
        <tr>
          <td >Enable</td>
          <td >Sub Menu Order </td>
          <td >Sub Menu Name </td>
          <td >Sub Menu Link </td>
          <td >Add Menu  </td>
          <td >Edit Menu  </td>
          <td >View Menu </td>
        </tr>';

 $sql_section='SELECT * FROM  basic_student_menu_tb WHERE main_menu_name="'.$main_menu.'"  AND del!=0 ORDER BY sub_menu_order ASC';
   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
   if((mysqli_num_rows($result_section))==0)
   {
   $subject_details.='<tr>
          <td  ><input name="sub_enable[0]" type="checkbox"  id="sub_enable[0]" checked="checked" value="1" /></td>
          <td  ><input name="sub_order[]" type="text" class="form-control" id="sub_order[]" size="10" maxlength="70" /></td>
          <td ><input name="sub_name[]" type="text" class="form-control" id="sub_name[]" size="15" maxlength="155" /></td>
          <td ><input name="sub_link[]" type="text" class="form-control" id="sub_link[]" size="15" maxlength="155" /></td>
		  <td ><input name="add_link[]" type="text" class="form-control" id="add_link[]" size="15" maxlength="155" /></td>
		  <td ><input name="edit_link[]" type="text" class="form-control" id="edit_link[]" size="15" maxlength="155" /></td>
		  <td ><input name="view_link[]" type="text" class="form-control" id="view_link[]" size="15" maxlength="155" /></td>
		</tr>';

   }
   else
   {
   $count=0;
	   while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {



		    $s_id=$row_section['id'];
			$main_menu_order=$row_section['main_menu_order'];
			$main_menu_image=$row_section['main_menu_image'];
			$sub_menu_name=$row_section['sub_menu_name'];
			$sub_menu_link=$row_section['sub_menu_link'];
			$sub_menu_order=$row_section['sub_menu_order'];
			$add_menu_link=$row_section['add_menu_link'];
			$edit_menu_link=$row_section['edit_menu_link'];
			$view_menu_link=$row_section['view_menu_link'];
			$del=$row_section['del'];

			$sub_menu_name=stripslashes($sub_menu_name);
			$sub_menu_link=stripslashes($sub_menu_link);
			$sub_menu_order=stripslashes($sub_menu_order);
			$add_menu_link=stripslashes($add_menu_link);
			$edit_menu_link=stripslashes($edit_menu_link);
			$view_menu_link=stripslashes($view_menu_link);

			if($del==1)
			$del_check=' checked="checked"';
			else
			$del_check='';

		$subject_details.='<tr>
		  <td  ><input name="sub_enable['.$count.']" type="checkbox"   id="sub_enable['.$count.']"'.$del_check.' value="1" /></td>
          <td  ><input name="sub_order[]" type="text" class="form-control" id="sub_order[]" size="10" maxlength="70"  value="'.$sub_menu_order.'" /></td>
          <td ><input name="sub_name[]" type="text" class="form-control" id="sub_name[]" size="15" maxlength="155" value="'.$sub_menu_name.'" /></td>
          <td ><input name="sub_link[]" type="text" class="form-control" id="sub_link[]" size="15" maxlength="155" value="'.$sub_menu_link.'" /></td>
		  <td ><input name="add_link[]" type="text" class="form-control" id="add_link[]" size="15" maxlength="155" value="'.$add_menu_link.'" /></td>
		  <td ><input name="edit_link[]" type="text" class="form-control" id="edit_link[]" size="15" maxlength="155" value="'.$edit_menu_link.'" /></td>
		  <td ><input name="view_link[]" type="text" class="form-control" id="view_link[]" size="15" maxlength="155" value="'.$view_menu_link.'" />
		  <input name="sub_id[]" type="hidden" class="form-control" id="sub_id[]"  value="'.$s_id.'" />
		  </td>';
		$count++;
	   }
	   }
 $subject_details.='</table>';

echo $subject_details.'^'.$main_menu_order."^".$main_menu_image;

}
}
?>
