<?PHP 
session_start();
if(!$_SESSION['bsusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
$a_username=$_SESSION['bsusername_login'];
$a_user_ip=$_SERVER['REMOTE_ADDR'];
include('config.php');
//////////////Log////////////
include('log.php');
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
//////////////Set Time Zone/////////////////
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

if($_POST['Submit']=='Update')
{

$pass_code_ref=$_POST['pass_code'];
$menu_update_flag=0;

$sql_check='SELECT * FROM  basic_admin_tb WHERE a_username="'.$a_username.'"  AND   a_del=1';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_check);
$row_check=mysqli_fetch_array($result_check);
$a_random_ref=$row_check['a_random'];

if($a_random_ref==$pass_code_ref)
{
$category_id=$_POST['select_category'];
$main_menu_name=$_POST['menu_name'];
$main_menu_order=$_POST['menu_order'];

$sql_query_cat='UPDATE basic_admin_menu_tb SET
category_id= "",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where category_id= "'.$category_id.'"';
mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query_cat);

for($i=0;$i<count($main_menu_order);$i++)
{
$menu_name[$i]= $main_menu_name[$i];
if($menu_name[$i]!='')
{
$sql_query='UPDATE basic_admin_menu_tb SET
category_id= "'.$category_id.'",
main_menu_order= "'.$main_menu_order[$i].'",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where menu_id= "'.$menu_name[$i].'"';
//echo $sql_query;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);
}

}
if($result)
{
$report='<div class="alert alert-success alert-block fade in"><button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <h4><i class="icon-ok-sign"></i>Success! Your Details are Updated...</h4></div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

}
}
else
{
  $report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Pass Code.</div>';
  ///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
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
    <!--external css-->
    <link href="../assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <!-- Custom styles for this template -->
    <link href="../css/style.css" rel="stylesheet">
    <link href="../css/style-responsive.css" rel="stylesheet" />

 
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
                                  <form class="cmxform form-horizontal tasi-form" id="commentForm" method="post" enctype="multipart/form-data"  onSubmit="return validate_form(this)">
<table width="700">
  <tr>
    <td align="right" bgcolor="#CCCCCC" width="500"><span class="input">Pass code<span class="mendatory style1">*</span></span></td>
	<td align="right" bgcolor="#CCCCCC">
        <input type="password" name="pass_code" id="pass_code" size="15" class=" form-control"  value="<?PHP  echo $pass_code_ref ?>" /></td>
  </tr>
</table>
<header class="panel-heading">Admin Menu Category </header>
<table width="695" border="0" cellpadding="0" cellspacing="0" >


  <tr>
    <td width="129">&nbsp;</td>
    <td width="223">&nbsp;</td>
    <td width="236">&nbsp;</td>
    <td width="107">&nbsp;</td>
  </tr>
  <tr>
    <td nowrap="nowrap"><label for="main_menu" class="control-label col-lg-2">Category</label> </td>
    <td>
      <select name="select_category" id="select_category" class="form-control" onChange="CalCategoryMenu()" >
      <option value="">--Category-</option>
      <?PHP 

	  $sql_category='SELECT id,category_name FROM admin_menu_category_tb WHERE del=1 ORDER BY category_order ASC';
	  $result_category=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_category);
	  while(($row_category=mysqli_fetch_array($result_category))!=false)
	  {
	  $category_id=$row_category[0];
	  $category_name=$row_category[1];
	  $category_name=stripslashes($category_name);
	  echo '<option value="'.$category_id.'"  >'.$category_name.'</option>';
	  }
	  ?>
      </select>
      </td>
    <td >
      <input type="hidden" name="button_category" id="button_category" class="btn btn-info" value="+"  onclick="CalCategory()"/>
      </td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
   <tr>
     <td colspan="4"  id="SpanCategory" width="100%"> <table width='100%' align="center"><tr>
	    <td nowrap='nowrap'>Choose Category</td></tr></table></td>
   </tr>
   <tr>
     <td >&nbsp;</td>
     <td>&nbsp;</td>
     <td>&nbsp;

     </td>
     <td>&nbsp;</td>
   </tr>

   <tr>
     <td >&nbsp;</td>
     <td>&nbsp;</td>
     <td>&nbsp;</td>
     <td>&nbsp;</td>
   </tr>
   <tr>
    <td height="35" colspan="4" class="label"><input name="Submit" type="submit" class="btn btn-danger" value="Update" /> </td>
    </tr>
  <tr>
     <td >&nbsp;</td>
     <td>&nbsp;</td>
     <td>&nbsp;</td>
     <td>&nbsp;</td>
   </tr>
</table>
<?PHP  echo $report ?>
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
<script>
function CalCategory()
{
window.open('admin_menu_category_add.php','welcome','width=550,height=400,menubar=no,status=no,location=no,toolbar=no,scrollbars=yes,maximize=no')
}

///////////////////GET Category DETAILS/////////////////////////
function CalCategoryMenu()
{
document.getElementById("SpanCategory").innerHTML="";
var mylist_category=document.getElementById("select_category");
var  category_id = mylist_category.options[mylist_category.selectedIndex].value;
$.ajax({
		type:"GET",
		url:"admin_menu_category_related.php?category_id="+escape(category_id)+"&flag=1",
		cache:false,
		async: false,
		success:function(rsponse)
		{
			var array_return = rsponse.split( "^" );
			document.getElementById('SpanCategory').innerHTML=array_return[0];
		}
	});

}
</script>

  </body>
</html>
