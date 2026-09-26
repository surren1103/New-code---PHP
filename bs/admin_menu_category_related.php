<?PHP 
include('config.php');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

 $category_id = $_GET[category_id];

 $report ="<table style='border: 1px solid #CCCCCC;padding: 2px;' width='100%'>
 	 <tr bgcolor='#EFEFEF'>
    <td class='label' nowrap='nowrap' bgcolor='#999999'>Menu Name List <span class='style3'></span></td>
   </tr><tr><td>";
 $sql_academic='SELECT DISTINCT(menu_id), main_menu_name FROM basic_admin_menu_tb WHERE del=1 AND category_id="'.$category_id.'" ORDER BY main_menu_order ASC, main_menu_name ASC';
	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
	  $counter=0;
    $exception_search_string=" AND category_id!='$category_id' ";
	  while(($row_academic=mysqli_fetch_array($result_academic))!=false)
	  {
    $m_menu_id=$row_academic[0];
    $m_menu_name=$row_academic[1];

    $sql_cat='SELECT  * FROM basic_admin_menu_tb WHERE del=1  AND menu_id = "'.$m_menu_id.'" ORDER BY main_menu_name ASC';
    $result_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_cat);
    $row_cat=mysqli_fetch_array($result_cat);
    $cat_id=$row_cat['category_id'];
    $main_menu_order=$row_cat['main_menu_order'];

		$report .= "<div style='float:left;'><table width='200px'><tr><td width='10'><input id='menu_name$counter' name='menu_name[".$counter."]' value='$m_menu_id' type='checkbox' checked></td>
		<td  width='50'><input id='menu_order[".$counter."]' name='menu_order[".$counter."]' class='form-control input-sm' value='$main_menu_order' type='text' size='5'></td>
		<td width='140'>$m_menu_name</td></tr></table></div>";
   	++$counter;
	  }

    $query1="SELECT DISTINCT id,category_name,menu_icon FROM admin_menu_category_tb WHERE del = 1 AND  id!='$category_id' ORDER BY category_order ASC" ;
    $result1=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query1);
    while(($rows1 = mysqli_fetch_array($result1)) != false)
    {
    $category= $rows1["category_name"];
    $c_id= $rows1["id"];
    $sql_academic='SELECT DISTINCT(menu_id), main_menu_name FROM basic_admin_menu_tb WHERE del=1 AND category_id="'.$c_id.'" ORDER BY  main_menu_order ASC';
   	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
      if(mysqli_num_rows($result_academic)>0)
      {
  		$exception_search_string.=" AND category_id!='$c_id' ";
        	$report .= "<div style='float:left; width:100%; clear:both;'><h5>".stripslashes($category)."</h5></div>";
   	  while(($row_academic=mysqli_fetch_array($result_academic))!=false)
   	  {
  	  $m_menu_id=$row_academic[0];
  	  $m_menu_name=$row_academic[1];

      $sql_cat='SELECT  * FROM basic_admin_menu_tb WHERE del=1  AND menu_id = "'.$m_menu_id.'" ORDER BY main_menu_name ASC';
      $result_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_cat);
      $row_cat=mysqli_fetch_array($result_cat);
      $cat_id=$row_cat['category_id'];
      $main_menu_order=$row_cat['main_menu_order'];

   		$report .= "<div style='float:left;'><table width='200px'><tr><td width='10'><input id='menu_name$counter' name='menu_name[".$counter."]' value='$m_menu_id' type='checkbox' ></td>
   		<td width='50'><input id='menu_order[".$counter."]' name='menu_order[".$counter."]' value='' type='text' class='form-control input-sm' size='5'></td>
   		<td width='140'>$m_menu_name</td> </tr></table></div>";
   				++$counter;
   	  }
      }
    }
    $sql_academic='SELECT DISTINCT(menu_id), main_menu_name FROM basic_admin_menu_tb WHERE del=1 '.$exception_search_string.' ORDER BY  main_menu_name ASC';
      $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
      if(mysqli_num_rows($result_academic)>0)
      {
          $report .= "<div style='float:left; width:100%; clear:both;'><h5>Untitled</h5></div>";
      while(($row_academic=mysqli_fetch_array($result_academic))!=false)
      {
  	  $m_menu_id=$row_academic[0];
  	  $m_menu_name=$row_academic[1];

      $sql_cat='SELECT  * FROM basic_admin_menu_tb WHERE del=1  AND menu_id = "'.$m_menu_id.'" ORDER BY main_menu_name ASC';
      $result_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_cat);
      $row_cat=mysqli_fetch_array($result_cat);
      $cat_id=$row_cat['category_id'];
      $main_menu_order=$row_cat['main_menu_order'];

      $report .= "<div style='float:left;'><table width='200px'><tr><td width='10'><input id='menu_name$counter' name='menu_name[".$counter."]' value='$m_menu_id' type='checkbox' ></td>
      <td width='50'><input id='menu_order[".$counter."]' name='menu_order[".$counter."]' value='' type='text' class='form-control input-sm' size='5'></td>
      <td width='140'>$m_menu_name</td> </tr></table></div>";
          ++$counter;
      }
      }

$report .="</table>";

$what=$report ;

echo "$what";

?>
