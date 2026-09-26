<?PHP 

session_start();
if(!$_SESSION['bsusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
 $a_username=$_SESSION['bsusername_login'];
include('config.php');


$a_user_ip=$_SERVER['REMOTE_ADDR'];
$query_time_zone="SELECT * FROM basic_setup_tb Where del = 1" ;
$result_time_zone=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query_time_zone);
if($result_time_zone)
	{
	$rows_time_zone = mysqli_fetch_array($result_time_zone);
	$time_zone = $rows_time_zone['time_zone'];
	$bs_site_url = $rows_time_zone['site_url'];
	}
date_default_timezone_set($time_zone); 
$a_user_dt=date("Y-m-d H:i:s"); 

$button = $_POST['btnSubmit']; 	 
	if($button=='Add')
{
// table name
$tbl_name="admin_menu_category_tb";

// values sent from form
 
$category_name=$_POST['category_name'];
$category_order=$_POST['category_order'];
$menu_icon=$_POST['menu_icon'];

$d_fore_color=$_POST['d_fore_color'];
$d_bg_color=$_POST['d_bg_color'];
$a_fore_color=$_POST['a_fore_color'];
$a_bg_color=$_POST['a_bg_color'];

$category_name=addslashes($category_name);
$category_order=addslashes($category_order);
$menu_icon=addslashes($menu_icon);


// Retrieve data from table where row that match this name and email
$sql1="SELECT * FROM $tbl_name WHERE category_name ='$category_name' and del=1 ";
$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql1);

// If successfully queried
if($result1){

// Count how many row has this name and email
$count=mysqli_num_rows($result1);

// if  not found this name and email in our database, then it will insert 
if($count == 0){
// Insert data into database
$sql="INSERT INTO $tbl_name(category_name, category_order, menu_icon,  d_fore_color, d_bg_color, a_fore_color, a_bg_color) VALUES('$category_name', '$category_order', '$menu_icon', '$d_fore_color', '$d_bg_color', '$a_fore_color', '$a_bg_color')";

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql);
$report='<div class="alert alert-success alert-block fade in"><button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <h4><i class="icon-ok-sign"></i>Success! Your Details are Added...</h4></div>';
}
}else
{
   $result = "Category Already Exists";
}
} 
else if($_POST['button']=="Edit")
{

$g_d_fore_color=$_POST['g_d_fore_color'];
$g_d_bg_color=$_POST['g_d_bg_color'];
$g_a_fore_color=$_POST['g_a_fore_color'];
$g_a_bg_color=$_POST['g_a_bg_color'];
$g_enable=$_POST['g_enable'];
$g_id=$_POST['g_id'];
if($g_id)
{
  $query = 'UPDATE admin_menu_category_tb set    
    category_order = "'.$g_enable.'",   
	d_fore_color= "'.$g_d_fore_color.'",
	d_bg_color= "'.$g_d_bg_color.'",
	a_fore_color= "'.$g_a_fore_color.'",
	a_bg_color= "'.$g_a_bg_color.'",
	
	updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'", 
    updated_dt = "'.$a_user_dt.'" 
    where
    id = "'.$g_id.'" '; 
 $result1= mysqli_query($GLOBALS["__CIS_MYSQLI"],$query);
}

$d_fore_color=$_POST['d_fore_color'];
$d_bg_color=$_POST['d_bg_color'];
$a_fore_color=$_POST['a_fore_color'];
$a_bg_color=$_POST['a_bg_color'];
$category_name=$_POST['category_name_edit'];
$category_order=$_POST['category_order_edit'];
$menu_icon=$_POST['menu_icon'];
$id=$_POST['id'];
for($i=0;$i<sizeof($id);$i++)
{

$category_name[$i]=addslashes($category_name[$i]);
$category_order[$i]=addslashes($category_order[$i]);
$menu_icon[$i]=addslashes($menu_icon[$i]);


  $query = 'UPDATE admin_menu_category_tb set   
    category_name = "'.$category_name[$i].'", 
    category_order = "'.$category_order[$i].'",  
    menu_icon= "'.$menu_icon[$i].'",  
	
	d_fore_color= "'.$d_fore_color[$i].'",
	d_bg_color= "'.$d_bg_color[$i].'",
	a_fore_color= "'.$a_fore_color[$i].'",
	a_bg_color= "'.$a_bg_color[$i].'",
	
	updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'", 
    updated_dt = "'.$a_user_dt.'" 
    where
    id = "'.$id[$i].'" '; 
 $result1= mysqli_query($GLOBALS["__CIS_MYSQLI"],$query);

}

$report='<div class="alert alert-success alert-block fade in"><button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <h4><i class="icon-ok-sign"></i>Success! Your Details are Updated...</h4></div>';
}
else if($_POST['button']=="Delete Selected")
{
$del=$_POST['del'];
for($i=0;$i<sizeof($del);$i++)
{
 $sql3='update admin_menu_category_tb set
  del = 0, updated_by= "'.$a_username.'",
    updated_ip= "'.$a_user_ip.'", 
    updated_dt = "'.$a_user_dt.'"  where id = "'.$del[$i].'"';
		$result3=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql3);
}	
$report='<div class="alert alert-success alert-block fade in"><button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <h4><i class="icon-ok-sign"></i>Success! Your Details are Deleted...</h4></div>';

}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<!-- Bootstrap core CSS -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/bootstrap-reset.css" rel="stylesheet">
    <!--external css 
    <link href="../assets/font-awesome/css/font-awesome.css" rel="stylesheet" />-->
<link href="../assets/simple-line-icons/css/simple-line-icons.css" rel="stylesheet" />
    <!-- Custom styles for this template -->
    <link href="../css/style.css" rel="stylesheet">
    <link href="../css/style-responsive.css" rel="stylesheet" /> 
    
    <!--[if lt IE 9]>
      <script src="../js/html5shiv.js"></script>
      <script src="../js/respond.min.js"></script>
    <![endif]-->
	
	<script type="text/javascript" src="jscolor/jscolor.js"></script>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
      
         <?PHP  require('sidebar.php'); ?> 
     
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  
		  
			  
			  
			  
             <div class="row">
                  <div class="col-lg-12">
                      <section class="panel">
                    <div class="panel-body">
					
                              <div class=" form">
							  <form class="cmxform form-horizontal tasi-form" id="commentForm"  method="post" action="">
  <table width="800" border="0" style='border: 1px solid #CCCCCC;padding: 2px;'>
    <tr>
      <td colspan="4" bgcolor="#CCCCCC" class="h3">Admin Menu Category - Add </td>
    </tr>
    <tr>
      <td width="141" height="30" nowrap="nowrap"><label for="main_menu" class="control-label col-lg-2">Category Name</label> </td>
 
      <td colspan="3" >
      <input name="category_name" type="text" id="category_name" class=" form-control"  size="25" />     </td>
    </tr>
	<tr>
      <td width="141" height="30" nowrap="nowrap"><label for="main_menu" class="control-label col-lg-2">Category Order</label> </td>
    
      <td colspan="3" >
      <input name="category_order" type="text" id="category_order" class=" form-control"  size="5" />     </td>
    </tr>
	<tr height="30" >
    <td><label for="main_menu" class="control-label col-lg-2">Icon</label></td>
    <td colspan="3" id="icon_details"><div class="btn-group">
                                  <input data-toggle="dropdown" class="form-control dropdown-toggle" name="menu_icon" id="menu_icon" type="input"></input>
                                  <ul role="menu" class="dropdown-menu" style="width:250px; padding:5px; height:200px; overflow-y:scroll;">
								  <?PHP 
								    $icon_category_details='';
								    $sql_academic='SELECT DISTINCT(icon_category),icon_name FROM `icon_tb` WHERE icon_category="Line Icons"  ORDER BY icon_category DESC';
									$result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
									$counter=0;
									while(($row_academic=mysqli_fetch_array($result_academic))!=false)
									{									
									$i_category=$row_academic[0];
									$i_name=$row_academic[1];
									if($i_category!=$i_category_temp)
									{
									 echo '<li> '.$i_category.'</li>
									 <li class="divider"></li>';
									 $icon_category_details.='<li> '.$i_category.'</li><li class="divider"></li>';
									 $i_category_temp=$i_category;
									}
									$icon_category_details.=' <li><label><input type="radio" name="m_icon" value="'.$i_name.'" onClick="document.getElementById(\'menu_icon_change\').value=this.value"><i class="'.$i_name.'"></i> '.$i_name.'</label></li>';
									echo ' <li><label><input type="radio" name="m_icon" value="'.$i_name.'" onClick="document.getElementById(\'menu_icon\').value=this.value"><i class="'.$i_name.'"></i> '.$i_name.'</label></li>';
									 
									$counter++;
									}
									
	                             ?>
                                  </ul>
								  
                              </div>							   </td>
  </tr><tr>
      <td height="30" nowrap="nowrap" colspan="4" bgcolor="#f4f4f4"><label for="main_menu" class="control-label col-lg-2">Default</label> </td> 
    </tr>
	<tr>
    <td width="141" height="30" nowrap="nowrap"><label for="main_menu" class="control-label col-lg-2">Fore Color</label> </td>
    <td width="251" >
	<input name="d_fore_color" type="text" id="d_fore_color" class="color form-control col-lg-2"  size="5" />
 
  </td> 
    <td width="138" height="30" nowrap="nowrap"><label for="main_menu" class="control-label col-lg-2">Bg Order</label>    </td>
    <td width="250" ><input name="d_bg_color" type="text" id="d_bg_color" class="color form-control col-lg-2"  size="5" /></td>
	</tr>
	<tr>
      <td height="30" nowrap="nowrap"  colspan="4" bgcolor="#f4f4f4"><label for="main_menu" class="control-label col-lg-2">Active</label> </td> 
    </tr>
	<tr>
    <td width="141" height="30" nowrap="nowrap"><label for="main_menu" class="control-label col-lg-2">Fore Color</label> </td>
    <td width="251"  > <input name="a_fore_color" type="text" id="a_fore_color" class="color form-control col-lg-2"  size="5" /> </td>  
      <td width="138" height="30" nowrap="nowrap"><label for="main_menu" class="control-label col-lg-2">Bg Order</label> </td>
      <td width="250"  >  <input name="a_bg_color" type="text" id="a_bg_color" class="color form-control col-lg-2"  size="5" /></td>  </tr>
	
	 
    <tr>
      <td>&nbsp;</td>
      <td colspan="3">
        <input name="btnSubmit" type="submit" class="btn btn-danger" value="Add" />  &nbsp;&nbsp;<?PHP  echo $result; ?>         </td>
    </tr>
  </table>
</form>

<form class="cmxform form-horizontal tasi-form" id="commentForm"  method="post" action="">
<table width='800' border='0' cellpadding='0' cellspacing='0'   style='border: 1px solid #CCCCCC;padding: 2px;'>
   <tr height='20'>
  <td height='27' colspan="8" bgcolor="#CCCCCC" class="title">Admin Menu Category - Edit/Del </td>
  </tr>
  <tr height='20'>
  <td height='27' width='58' bgcolor='#F4F4F4' class='title' >ID</td>
  <td height='27' width='146' bgcolor='#F4F4F4' class='title' >Category Name</td>
  <td height='27' width='94' bgcolor='#F4F4F4' class='title' >Category Order</td>
  <td width='94' bgcolor='#F4F4F4' class='title' >Icon Name</td>
  <td height='27' width='94' bgcolor='#F4F4F4' class='title' >D. FColor</td>
  <td height='27' width='94' bgcolor='#F4F4F4' class='title' >D. BColor</td>
  <td height='27' width='94' bgcolor='#F4F4F4' class='title' >H. FColor</td>
  <td height='27' width='94' bgcolor='#F4F4F4' class='title' >H. BColor</td>
  </tr>
	<?PHP 
	
	 $query2="SELECT * FROM admin_menu_category_tb Where id = 4 " ;
     $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query2); 
	 $rows = mysqli_fetch_array($result); 
	 $id = $rows['id'];
	 $category_name= $rows['category_name'];
	 $category_order = $rows['category_order'];
	 $d_fore_color = $rows['d_fore_color'];
	 $d_bg_color = $rows['d_bg_color'];
	 $a_fore_color = $rows['a_fore_color'];
	 $a_bg_color = $rows['a_bg_color'];
	 
	 	if($category_order==1)
		$category_str=' checked ';
		else
		$category_str='';

echo"<tr height='20'>
  <td height='27' width='60'  class='control-label col-lg-2' >-</td>
    <td height='27' width='150'>".$category_name."</td>
	 <td height='27' width='150' colspan='2'><input name=\"g_enable\" type=\"checkbox\" id=\"g_enable\" value=\"1\" $category_str /> Enable</td> 
	 <td ><input name=\"g_d_fore_color\" class='color form-control' type=\"text\" value=\"".$d_fore_color."\"  style='background-color:".$d_fore_color.";' /></td>	
	 <td ><input name=\"g_d_bg_color\" class='color form-control' type=\"text\" value=\"".$d_bg_color."\"  style='background-color:".$d_bg_color.";' /></td>
	 <td ><input name=\"g_a_fore_color\" class='color form-control' type=\"text\"  value=\"".$a_fore_color."\"  style='background-color:".$a_fore_color.";' /></td>
	 <td ><input name=\"g_a_bg_color\" class='color form-control' type=\"text\"  value=\"".$a_bg_color."\"  style='background-color:".$a_bg_color.";' />
	 <input name=\"g_id\" type=\"hidden\" id=\"g_id\" value=\"".$id."\" /></td> 
  </tr> 
";
$global_style=0;
$final_style_content_details='.navbar.navbar-default {background-color: #'.$d_bg_color.'; }';    
 if($category_order==1)
 {
$global_style=1; 
$final_style_content_details.='
.navbar-default ul {background-color: #'.$d_bg_color.'; }
.navbar-default .navbar-nav > li > a, .dropdown-menu > li > a {color:#'.$d_fore_color.';} 

.navbar-default .navbar-nav > li .submenu:after
{ 
border-color: transparent #'.$d_fore_color.'; 
}

.navbar-default .navbar-nav > li:hover, 
.navbar-default .navbar-nav > li.active > a, 
.navbar-default .navbar-nav > li.active > a:hover,
.navbar-default .navbar-nav > li.open > a, 
.navbar-default .navbar-nav > li.open > a:hover,
.navbar-default .navbar-nav > .open > a:focus, 
.navbar-default .navbar-nav > li > a:focus,
.dropdown-menu > li > a:hover, 
.dropdown-menu > li.active > a, 
.dropdown-menu > li > a:focus,
.navbar-default .navbar-nav > li:hover, 
.navbar-default .navbar-nav > li.active, 
.navbar-default .navbar-nav > li.active:hover,
.navbar-default .navbar-nav > li.open:hover,
.navbar-default .navbar-nav > li.open:focus, 
.navbar-default .navbar-nav > li.open, 
.navbar-default .navbar-nav > li:focus,
.navbar-default .navbar-nav > .open > a, 
.navbar-default .navbar-nav > .open > a:hover, 
.navbar-default .navbar-nav > .open > a:focus{background-color:#'.$a_bg_color.';}

.navbar-default .navbar-nav > li.open > a, 
.navbar-default .navbar-nav > li.active > a, 
.navbar-default .navbar-nav > li.active > a:hover,
.navbar-default .navbar-nav > li  > a:hover, 
.navbar-default .navbar-nav > li > a:focus,
.navbar-default .navbar-nav > .open > a:focus,
.dropdown-menu > li > a:hover, .dropdown-menu > li.active > a, .dropdown-menu > li > a:focus  {color:#'.$a_fore_color.';} 
.navbar-default .navbar-nav > li.submenu:after, .navbar-default .navbar-nav > li.open.submenu:after, .navbar-default .navbar-nav > li:hover .submenu:after
{ 
border-color: transparent #'.$a_fore_color.'; 
}

';
 }

 



	 $query2="SELECT * FROM admin_menu_category_tb Where del = 1 ORDER BY category_order ASC" ;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query2);
	$counter = 0;
	while(($rows = mysqli_fetch_array($result)) != false)
		{
		$id = $rows['id'];
		$category_name= $rows['category_name'];
		$category_order = $rows['category_order'];
		$menu_icon = $rows['menu_icon'];
		
		$d_fore_color = $rows['d_fore_color'];
		$d_bg_color = $rows['d_bg_color'];
		$a_fore_color = $rows['a_fore_color'];
		$a_bg_color = $rows['a_bg_color'];
	 
if($global_style==0 && ($d_fore_color || $d_bg_color || $a_fore_color || $a_bg_color))
{ 
$final_style_content_details.='
#menu'.$id.',  
#menu'.$id.' .dropdown-menu > li > a:hover, 
#menu'.$id.' .dropdown-menu > li.active > a, 
#menu'.$id.' .dropdown-menu > li > a:focus{
background-color: #'.$d_bg_color.'; 
}

#menu'.$id.' a,
#menu'.$id.' .dropdown-menu > li > a:hover,
#menu'.$id.' .dropdown-menu > li.active > a, 
#menu'.$id.' .dropdown-menu > li > a:focus{ 
color:#'.$d_fore_color.';
}
#menu'.$id.' .submenu:after
{ 
border-color: transparent #'.$d_fore_color.'; 
}
 

#menu'.$id.' > a:hover,  
#menu'.$id.' > a:focus,
#menu'.$id.':hover,  
#menu'.$id.':focus, 
#menu'.$id.'.active,  
#menu'.$id.'.active > a,
#menu'.$id.'.open,  
#menu'.$id.'.open > a,    
#menu'.$id.' > .dropdown-menu > li > a  {background-color:#'.$a_bg_color.';}




#menu'.$id.'.open > a, 
#menu'.$id.'.active > a,  
#menu'.$id.' > a:hover, 
#menu'.$id.' > a:focus,
#menu'.$id.'.open > a:hover,
#menu'.$id.'.open > a:focus, #menu'.$id.' > .dropdown-menu > li > a  {color:#'.$a_fore_color.';} 

#menu'.$id.'.active .submenu:after, #menu'.$id.'.open .submenu:after, #menu'.$id.':hover .submenu:after
{ 
border-color: transparent #'.$a_fore_color.'; 
}
';
}	 	

echo"<tr height='20'>
  <td height='27' width='60'  class='control-label col-lg-2' > <input name=\"del[]\"  type=\"checkbox\" id=\"del[]\"  value=\"".$id."\"/> ".($counter+1)."</td>
    <td height='27' width='150'><input name=\"category_name_edit[]\" class='form-control' type=\"text\" id=\"category_name_edit[]\" size=\"25\" title=\"".$category_name."\" value=\"".$category_name."\"/></td>
	 <td height='27' width='150'><input name=\"category_order_edit[]\" class='form-control' type=\"text\" id=\"category_order_edit[]\" size=\"5\" title=\"".$category_order."\"  value=\"".$category_order."\"/></td>
	  <td height='27' width='150'> 
	  <input data-toggle='dropdown' class='form-control dropdown-toggle' name='menu_icon[]' id='menu_icon$counter' type='input' value='".$menu_icon."'></input> </td>
	  <td ><input name=\"d_fore_color[]\" class='color form-control' type=\"text\" id=\"d_fore_color[]\"   value=\"".$d_fore_color."\"  style='background-color:".$d_fore_color.";' /></td>	
	 <td ><input name=\"d_bg_color[]\" class='color form-control' type=\"text\" id=\"d_bg_color[]\"  value=\"".$d_bg_color."\"  style='background-color:".$d_bg_color.";' /></td>
	 <td ><input name=\"a_fore_color[]\" class='color form-control' type=\"text\" id=\"a_fore_color[]\"   value=\"".$a_fore_color."\"  style='background-color:".$a_fore_color.";' /></td>
	 <td ><input name=\"a_bg_color[]\" class='color form-control' type=\"text\" id=\"a_bg_color[]\"  value=\"".$a_bg_color."\"  style='background-color:".$a_bg_color.";' />
	 <input name=\"id[]\" size=\"5\"  type=\"hidden\" id=\"id[]\" class=\"style2\" title=\"".$id."\" value=\"".$id."\" /></td> 
  </tr> 
"; 
++$counter; 
}
if($_POST['btnSubmit']=='Add' || $_POST['button']=='Edit' || $_POST['button']=='Delete Selected')
file_put_contents('../css/menu.css', utf8_encode($final_style_content_details)); 
?>
<tr height='20'> <td colspan="8">&nbsp;</td></tr>
 <tr height='20'>
  <td height='27' colspan="3" > </td>
  <td height='27' colspan="5" ><input   type="submit" name="button" class="btn btn-danger" id="button"  value="Edit"> &nbsp;&nbsp;&nbsp;&nbsp;
   <input type="submit" name="button" class="btn btn-info" value="Delete Selected">  </td>
  </tr>
</table>


</form>
                                  
              </div>
			  </div>
			  </section>
			  </div>
			  </div>
			  
            
          </section>
      </section>
      <!--main content end-->
  </section>
  

    <!-- js placed at the end of the document so the pages load faster -->
    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/jquery.scrollTo.min.js"></script>
    <script src="../js/jquery.nicescroll.js" type="text/javascript"></script>
    <!--common script for all pages-->
    <script src="../js/common-scripts.js"></script>
 <?PHP  echo $page_bottom_style_ref; ?>



  </body>
</html>
