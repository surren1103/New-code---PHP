<?PHP 
include('config.php');
if($_SERVER['REQUEST_METHOD']=='GET')
{
$main_menu=$_GET['main_menu'];
$flag=$_GET['flag'];

if($flag==1)
{
  $ref_cat_id='';
  $ref_main_menu_order='';
 $subject_details='<table width="53%" border="0" cellspacing="0" cellpadding="0" id="mySampleTable"class="label">
        <tr>
         <td width="15%" height="30" class="label-default">Enable</td>
          <td width="18%" class="label-default">Order</td>
          <td width="35%" class="label-default">Sub Menu Name</td>
          <td width="32%" class="label-default">Sub Menu Link</td>
          </tr>';

 $sql_section='SELECT * FROM  basic_admin_menu_tb WHERE menu_id="'.$main_menu.'"  AND del=1 ORDER BY sub_menu_order ASC';
   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
   if((mysqli_num_rows($result_section))==0)
   {
   $subject_details.='<tr>
          <td  ><input name="sub_enable[1]" type="checkbox" id="sub_enable[1]" value="1" class="form-control" /></td>
          <td ><input name="sub_order[]" type="text" class="form-control" id="sub_order[]" size="10" maxlength="70" value="1" /></td>
          <td ><input name="sub_name[]" type="text" class="form-control" id="sub_name[]" size="15" maxlength="155" /></td>
		  <td align="left" ><input name="sub_link[]" type="text" class="form-control" id="sub_link[]" size="25" maxlength="155" /></td>
		  </tr>';

   }
   else
   {
   $counter=1;
	   while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {



		    $s_id=$row_section['id'];
			$main_menu_id=$row_section['menu_id'];
			$menu_icon=$row_section['menu_icon'];
			$main_menu_order=$row_section['main_menu_order'];
			$sub_menu_name=$row_section['sub_menu_name'];
			$sub_menu_link=$row_section['sub_menu_link'];
			$sub_menu_order=$row_section['sub_menu_order'];
			$menu_enable=$row_section['menu_enable'];
			$category_id=$row_section['category_id'];




			$sub_menu_name=stripslashes($sub_menu_name);
			$sub_menu_link=stripslashes($sub_menu_link);
			$sub_menu_order=stripslashes($sub_menu_order);
			$menu_enable=stripslashes($menu_enable);
      if($category_id && $ref_cat_id=='')
        $ref_cat_id=$category_id;
      if($main_menu_order && $ref_main_menu_order=='')
        $ref_main_menu_order=$main_menu_order;

			if($menu_enable==1)
			$menu_enable_details='<input name="sub_enable['.$counter.']" type="checkbox" class="form-control" id="sub_enable['.$counter.']" value="1" checked="checked" />';
			else
			$menu_enable_details='<input name="sub_enable['.$counter.']" type="checkbox" class="form-control" id="sub_enable['.$counter.']" value="1" />';

		$subject_details.='<tr>
		 <td >'.$menu_enable_details.'
		  <input name="sub_id[]" type="hidden" class="form-control" id="sub_id[]"  value="'.$s_id.'" />
		  </td>
          <td  ><input name="sub_order[]" type="text" class="form-control" id="sub_order[]" size="10" maxlength="70"  value="'.$sub_menu_order.'" /></td>
          <td ><input name="sub_name[]" type="text" class="form-control" id="sub_name[]" size="15" maxlength="155" value="'.$sub_menu_name.'" /></td>
          <td ><input name="sub_link[]" type="text" class="form-control" id="sub_link[]" size="25" maxlength="155" value="'.$sub_menu_link.'" /></td>
		 </tr>';
			 $counter++;
	   }
	   }
 $subject_details.='</table>
 <input type="hidden" name="cat_id" value="'.$ref_cat_id.'" />
 <input type="hidden" name="mm_order" value="'.$ref_main_menu_order.'" />';



echo $subject_details.'^'.$main_menu_order.'^'.$main_menu_id.'^'.$menu_icon;

}
}
?>
