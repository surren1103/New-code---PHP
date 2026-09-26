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


if($_SERVER['REQUEST_METHOD']=='POST')
{
$pass_code_ref=$_POST['pass_code'];
$menu_update_flag=0;

$sql_check='SELECT * FROM  basic_admin_tb WHERE a_username="'.$a_username.'"  AND   a_del=1';
$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_check);
$row_check=mysqli_fetch_array($result_check);
$a_random_ref=$row_check['a_random'];

if($a_random_ref==$pass_code_ref)
{

if($_POST['Submit']=='Update')
{


$main_menu=$_POST['main_menu'];
$menu_order=$_POST['menu_order'];
$menu_icon=$_POST['menu_icon'];


$main_menu_name=$_POST['menu_title'];


$main_menu_name=addslashes($main_menu_name);

$sub_order=$_POST['sub_order'];
$sub_name=$_POST['sub_name'];
$sub_link=$_POST['sub_link'];
$sub_enable=$_POST['sub_enable'];
$main_menu_id=$_POST['main_menu_id'];
$sub_id=$_POST['sub_id'];

$cat_id=$_POST['cat_id'];
$mm_order=$_POST['mm_order'];


if($main_menu=='Add New Menu')
{
    $sub_id[$i]='';
	  $sql_meni_id='SELECT DISTINCT(menu_id) FROM basic_admin_menu_tb  ORDER BY menu_id DESC';
	  $result_meni_id=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_meni_id);
	  $row_meni_id=mysqli_fetch_array($result_meni_id);
	  $main_menu_id=$row_meni_id['menu_id'];
	   $main_menu_id++;
}
else
$main_menu_id=$main_menu;


$sql_change="UPDATE basic_admin_menu_tb SET
del=0 WHERE del=1 AND menu_id  ='$main_menu_id' ";
mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_change);

$enable_flag=0;

for($i=0;$i<sizeof($sub_order);$i++)
{
$j=$i+1;
$sub_name[$i]=addslashes($sub_name[$i]);
$sub_link[$i]=addslashes($sub_link[$i]);

if($sub_enable[$j]!=1)
$sub_enable[$j]=0;

if($main_menu=='Add New Menu')
{
$sub_id[$i]='';

}

if($sub_id[$i]=='')
{
// main_menu_order, '$menu_order',
$sql_query="INSERT INTO basic_admin_menu_tb(category_id, main_menu_order,  main_menu_name, menu_icon, menu_id, sub_menu_name, sub_menu_link, sub_menu_order, menu_enable, created_dt, created_ip, created_by) VALUES ('$cat_id','$mm_order','$main_menu_name', '$menu_icon', '$main_menu_id', '$sub_name[$i]', '$sub_link[$i]', '$sub_order[$i]', '$sub_enable[$j]',  '$a_user_dt', '$a_user_ip', '$a_username') ";



}
else
{
//

$sql_query='UPDATE basic_admin_menu_tb SET
category_id= "'.$cat_id.'",
main_menu_order= "'.$mm_order.'",
main_menu_name= "'.$main_menu_name.'",
menu_icon= "'.$menu_icon.'",
sub_menu_name= "'.$sub_name[$i].'",
sub_menu_link= "'.$sub_link[$i].'",
sub_menu_order= "'.$sub_order[$i].'",
menu_enable= "'.$sub_enable[$j].'",
del= "1",
updated_by= "'.$a_username.'",
updated_ip= "'.$a_user_ip.'",
updated_dt = "'.$a_user_dt.'"
where id ="'.$sub_id[$i].'"';
$menu_update_flag=1;
if($sub_enable[$j]==1)
$enable_flag=1;
}
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);
}
if($result)
{
$report='<div class="alert alert-success alert-block fade in"><button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <h4><i class="icon-ok-sign"></i>Success! Your Details are Updated...</h4></div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else if($_POST['Submit']=='Delete')
{
$main_menu=$_POST['main_menu'];
$sql_change="UPDATE basic_admin_menu_tb SET
del=0 WHERE del=1 AND main_menu_name ='$main_menu' ";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_change);
if($result)
{
$report='<div class="alert alert-success alert-block fade in"><button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <h4><i class="icon-ok-sign"></i>Success! Your Details are Deleted...</h4></div>';
}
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
    <!--external css
    <link href="../assets/font-awesome/css/font-awesome.css" rel="stylesheet" />-->
<link href="../assets/simple-line-icons/css/simple-line-icons.css" rel="stylesheet" />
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
<header class="panel-heading">Admin Menu </header>
<table width="695" border="0" cellpadding="0" cellspacing="0" >


  <tr>
    <td width="129">&nbsp;</td>
    <td width="223">&nbsp;</td>
    <td width="236">&nbsp;</td>
    <td width="107">&nbsp;</td>
  </tr>
  <tr>
    <td nowrap="nowrap"><label for="main_menu" class="control-label col-lg-2">Main Menu</label> </td>
    <td>
      <select name="main_menu" id="main_menu" onChange="call_class_details()" class="form-control">
	  <option value="">--Menu--</option>
	  <option value="Add New Menu">Add New Menu</option>
	  <?PHP 
	  $exception_search_string='';
		$query1="SELECT DISTINCT id,category_name,menu_icon FROM admin_menu_category_tb WHERE del = 1 ORDER BY category_order ASC" ;
		$result1=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query1);
		while(($rows1 = mysqli_fetch_array($result1)) != false)
		{
		$category= $rows1["category_name"];
		$category_id= $rows1["id"];
	  $sql_academic="SELECT DISTINCT(menu_id),main_menu_name FROM basic_admin_menu_tb WHERE del=1 AND category_id='$category_id' ORDER BY main_menu_name ASC";
	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
		if(mysqli_num_rows($result_academic)>0)
		{
		echo '<optgroup label="'.stripslashes($category).'">';
	  while(($row_academic=mysqli_fetch_array($result_academic))!=false)
	  {
	  $m_menu_id=$row_academic[0];
	  $m_menu_name=$row_academic[1];
	  $m_menu_name=stripslashes($m_menu_name);
	  echo '<option value="'.$m_menu_id.'"  >'.$m_menu_name.'</option>';
	  }
		$exception_search_string.=" AND category_id!='$category_id' ";
		echo '</optgroup>';
		}
	}
	$sql_academic="SELECT DISTINCT(menu_id),main_menu_name FROM basic_admin_menu_tb WHERE del=1 $exception_search_string ORDER BY main_menu_name ASC";
	$result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
	if(mysqli_num_rows($result_academic)>0)
	{
	echo '<optgroup label="Untitled">';
	while(($row_academic=mysqli_fetch_array($result_academic))!=false)
	{
	$m_menu_id=$row_academic[0];
	$m_menu_name=$row_academic[1];
	$m_menu_name=stripslashes($m_menu_name);
	echo '<option value="'.$m_menu_id.'"  >'.$m_menu_name.'</option>';
	}
	echo '</optgroup>';
	}
	  ?>
      </select>      </td>
    <td ><input name="menu_title" type="text" class="form-control" id="menu_title" size="35" maxlength="155" />
	<input name="main_menu_id" type="hidden" class="form-control" id="main_menu_id" size="35" maxlength="155" /></td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>Icon</td>
    <td id="icon_details"><div class="btn-group">
                                  <input data-toggle="dropdown" class="form-control dropdown-toggle" name="menu_icon" id="menu_icon" type="input"></input>
                                  <ul role="menu" class="dropdown-menu" style="width:250px; padding:5px; height:200px; overflow-y:scroll;">
								  <?PHP 
								    $sql_academic='SELECT DISTINCT(icon_category),icon_name FROM `icon_tb` WHERE icon_category="Line Icons" ORDER BY icon_category DESC';
									$result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
									while(($row_academic=mysqli_fetch_array($result_academic))!=false)
									{
									$i_category=$row_academic[0];
									$i_name=$row_academic[1];
									if($i_category!=$i_category_temp)
									{
									 echo '<li> '.$i_category.'</li>
									 <li class="divider"></li>';
									 $i_category_temp=$i_category;
									}
									echo ' <li><label><input type="radio" name="m_icon" value="'.$i_name.'" onClick="document.getElementById(\'menu_icon\').value=this.value"><i class="'.$i_name.'"></i> '.$i_name.'</label></li>';
									}

	                             ?>
                                  </ul>

                              </div>
							  &nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td colspan="4"><span id="span_menu_details">
	<table width="100%" border="0" cellspacing="0" cellpadding="0" id="mySampleTable"class="label">
        <tr>
          <td width="15%" height="30" class="label-default">Enable</td>
          <td width="18%" class="label-default">Order</td>
          <td width="35%" class="label-default">Sub Menu Name</td>
          <td width="32%" class="label-default">Sub Menu Link</td>
          </tr>

		<tr>
          <td  ><input name="sub_enable[1]" type="checkbox" class="form-control" id="sub_enable[1]" value="1" checked="checked" /></td>
          <td ><input name="sub_order[]" type="text" class="form-control" id="sub_order[]" value="1" size="10" maxlength="70" /></td>
          <td ><input name="sub_name[]" type="text" class="form-control" id="sub_name[]" size="15" maxlength="155" /></td>
		  <td align="left" ><input name="sub_link[]" type="text" class="form-control" id="sub_link[]" size="25" maxlength="155" /></td>
		  </tr>
      </table>
    </span></td>
  </tr>
   <tr>
     <td >&nbsp;</td>
     <td>&nbsp;</td>
     <td>&nbsp;     </td>
     <td>&nbsp;</td>
   </tr>
   <tr>
     <td >&nbsp;</td>
     <td >&nbsp;</td>
     <td>&nbsp;</td>
     <td><input name="button" type="button" class="btn btn-info" onClick="subject_addRow()" value="+" />
       <input name="button" type="button" class="btn btn-info" onClick="subject_removeRow()" value="-" /></td>
   </tr>
   <tr>
     <td >&nbsp;</td>
     <td>&nbsp;</td>
     <td>&nbsp;</td>
     <td>&nbsp;</td>
   </tr>
   <tr>
    <td height="35" colspan="4" class="label"><input name="Submit" type="submit" class="btn btn-danger" value="Update" /> <input name="Submit" type="submit" class="btn btn-danger" value="Delete" /></td>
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
//////////////////////////Row Add//////////////////////////
function subject_addRow()
     {
          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;


          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.style.verticalAlign ='top';

     	    var cellTwo = row.insertCell(0);

	      var el = document.createElement('input');
		  el.type = 'checkbox';
		  el.className = 'form-control';
          el.name = 'sub_enable['+iteration+']';
		  el.id = 'sub_enable['+iteration+']';
		  el.value = '1';
		  el.checked = true;

		  cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(1);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'sub_order[]';
		  el.id = 'sub_order[]';
		  el.value = iteration;
		  el.size = 10;
		  cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(2);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'sub_name[]';
		  el.id = 'sub_name[]';
		  el.size = 15;
		  cellTwo.appendChild(el);

		   var cellTwo = row.insertCell(3);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'sub_link[]';
		  el.id = 'sub_link[]';
		  el.size = 25;
		  cellTwo.appendChild(el);




 }
 /////////////////////Remove Row////////////////////////////
     function subject_removeRow()
     {



          // grab the element again!
          var tbl = document.getElementById('mySampleTable');
          // grab the length!
          var lastRow = tbl.rows.length;
	      var lastRow_count=parseInt(lastRow-2);
		  var name_chks = document.getElementsByName('sub_name[]');
		  var link_chks = document.getElementsByName('sub_link[]');
          // delete the last row if there is more than one row!
		  if(name_chks[lastRow_count].value=='' && link_chks[lastRow_count].value=='')
		  {
 			if (lastRow > 2) tbl.deleteRow(lastRow - 1);
		  }
		  else
		  {
			var r=confirm("Confirm to remove last row!");
			if (r==true)
			  {
				if (lastRow > 2) tbl.deleteRow(lastRow - 1);
			  }
		  }
     }// JavaScript Document
///////////////////GET CLASS DETAILS/////////////////////////
function call_class_details(label)
{
var main_menu=document.getElementById('main_menu').value;
document.getElementById('menu_icon').value='';
if(main_menu=='Add New Menu')
{
document.getElementById('menu_title').value='';
document.getElementById('main_menu_id').value='';
}
else if(main_menu!='')
{
document.getElementById('menu_title').value=$('#main_menu option:selected').text();
var url = "admin_menu_more.php?main_menu="+main_menu+"&flag=1";
$.ajax({
		type:"GET",
		url:"admin_menu_more.php?main_menu="+main_menu+"&flag=1",
		cache:false,
		async: false,
		success:function(rsponse)
		{
			var array_return = rsponse.split( "^" );
			document.getElementById('span_menu_details').innerHTML=array_return[0];
			document.getElementById('main_menu_id').value=array_return[2];
			document.getElementById('menu_icon').value=array_return[3];

			var micon=document.getElementsByName('m_icon');
			for(var i=0;i<micon.length;i++)
			{
			if(m_icon[i].value==array_return[3])
			m_icon[i].checked=true;
    		}
		}
	});
}
}
</script>

  </body>
</html>
