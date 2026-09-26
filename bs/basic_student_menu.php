<?PHP 
session_start();
if(!$_SESSION['bsusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
 $a_username=$_SESSION['bsusername_login'];
 date_default_timezone_set('Asia/Kolkata');
 $a_user_ip=$_SERVER['REMOTE_ADDR'];
 $a_user_dt=date("Y-m-d H:i:s");
 $a_user_os=$_SERVER['HTTP_USER_AGENT'];
 $url_ref=$_SERVER['REQUEST_URI'];
 include('config.php');
 include('log.php');
 if($_POST['Submit']=='Update')
 {
 $pass_code_ref=$_POST['pass_code'];
 $sql_check='SELECT * FROM  basic_admin_tb WHERE a_username="'.$a_username.'"  AND   a_del=1';
 $result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_check);
 $row_check=mysqli_fetch_array($result_check);
 $a_random_ref=$row_check['a_random'];

 if($a_random_ref==$pass_code_ref)
 {

 $attach_file_1=$_POST['menu_icon'];

 $main_menu=$_POST['main_menu'];
 $menu_order=$_POST['menu_order'];


 if($main_menu=='Add New Menu')
 {
 $main_menu_name=$_POST['menu_title'];
 }
 else
 {
 $main_menu_name=$main_menu;
 }
 $main_menu_name=addslashes($main_menu_name);

 $sub_order=$_POST['sub_order'];
 $sub_name=$_POST['sub_name'];
 $sub_link=$_POST['sub_link'];
 $add_link=$_POST['add_link'];
 $edit_link=$_POST['edit_link'];
 $view_link=$_POST['view_link'];
 $sub_id=$_POST['sub_id'];
 $sub_enable=$_POST['sub_enable'];





 $sql_change="UPDATE basic_student_menu_tb SET
 del=0 WHERE del=1 AND main_menu_name ='$main_menu_name' ";
 mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_change);

 for($i=0;$i<sizeof($sub_order);$i++)
 {

 $sub_name[$i]=addslashes($sub_name[$i]);
 $sub_link[$i]=addslashes($sub_link[$i]);
 $add_link[$i]=addslashes($add_link[$i]);
 $edit_link[$i]=addslashes($edit_link[$i]);
 $view_link[$i]=addslashes($view_link[$i]);
 if($sub_enable[$i]==1)
 {
 $del_val=1;
 }
 else
 {
 $del_val=2;
 }

 if($sub_id[$i]=='')
 {
 $sql_query="INSERT INTO basic_student_menu_tb( main_menu_name, 	main_menu_image	, main_menu_order, sub_menu_name, sub_menu_link, sub_menu_order, add_menu_link, edit_menu_link, view_menu_link, del, created_dt, created_ip, created_by) VALUES ('$main_menu_name', '$attach_file_1', '$menu_order', '$sub_name[$i]', '$sub_link[$i]', '$sub_order[$i]', '$add_link[$i]',  '$edit_link[$i]', '$view_link[$i]', '$del_val', '$a_user_dt', '$a_user_ip', '$a_username') ";



 }
 else
 {
 $sql_query='UPDATE basic_student_menu_tb SET
 main_menu_name= "'.$main_menu_name.'",
 main_menu_image= "'.$attach_file_1.'",
 main_menu_order= "'.$menu_order.'",
 sub_menu_name= "'.$sub_name[$i].'",
 sub_menu_link= "'.$sub_link[$i].'",
 sub_menu_order= "'.$sub_order[$i].'",
 add_menu_link= "'.$add_link[$i].'",
 edit_menu_link= "'.$edit_link[$i].'",
 view_menu_link= "'.$view_link[$i].'",
 del= "'.$del_val.'",
 updated_by= "'.$a_username.'",
 updated_ip= "'.$a_user_ip.'",
 updated_dt = "'.$a_user_dt.'"
 where id ="'.$sub_id[$i].'"';
 }

 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);


 }
 if($result)
 {
 echo '<script language="javascript">alert("Your Details are Updated Successfully...")</script>';
 $report="<p  class='correct'>Your Details are Updated Successfully...</p>";
 $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
 insert_log($log_object);
 }
 }
 else
 {
 echo '<script language="javascript">alert("Invalid Passcode...")</script>';
 $report="<p  class='wrong'>Invalid Passcode...</p>";
 $pass_code_ref='';
 $log_object=array($url_ref,'Update','Unsuccessful','Invalid Passcode',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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



<script>
	function validate_form(thisform)
{

with (thisform)
{

if (validate_required(pass_code)==false)
  {return false;}

}
}

function validate_required(field)
{
with (field)
{
if (value==null||value=="")
  {
   field.style.background='#FFD9D9';
   field.focus();
   return false;
  }

else {
 field.style.background='#FFFFFF';
		return true}
}
}

/**********************************Ajax********************************/

function getXmlHttpRequestObject() {
   if (window.XMLHttpRequest) {
      return new XMLHttpRequest();
   } else if(window.ActiveXObject) {
      return new ActiveXObject("Microsoft.XMLHTTP");
   } else {
      alert("Please upgrade your browser to gain full functionality.");
   }
}

//Our XmlHttpRequest object
var AJAXObject = getXmlHttpRequestObject();
var AJAXObject1 = getXmlHttpRequestObject();

function ajaxcall(url,functionname){
   if (AJAXObject.readyState == 4 || AJAXObject.readyState == 0) {
      AJAXObject.open("GET", url, true);
      AJAXObject.onreadystatechange = functionname;
      AJAXObject.send(null);
   }
}

//////////////////////////Row Add//////////////////////////
function subject_addRow()
     {
          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;


          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  row.style.verticalAlign ='top';

		  var i=iteration-1;


		   var cellTwo = row.insertCell(0);
	      var el = document.createElement('input');
		  el.type = 'checkbox';
          el.name = 'sub_enable['+i+']';
		  el.id = 'sub_enable['+i+']';
		  el.value = '1';
		  el.checked = true;
		  cellTwo.appendChild(el);


		  var cellTwo = row.insertCell(1);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'sub_order[]';
		  el.id = 'sub_order[]';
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
		  el.size = 15;
		  cellTwo.appendChild(el);

		   var cellTwo = row.insertCell(4);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'add_link[]';
		  el.id = 'add_link[]';
		  el.size = 15;
		  cellTwo.appendChild(el);

		   var cellTwo = row.insertCell(5);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'edit_link[]';
		  el.id = 'edit_link[]';
		  el.size = 15;
		  cellTwo.appendChild(el);

		   var cellTwo = row.insertCell(6);
	      var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'view_link[]';
		  el.id = 'view_link[]';
		  el.size = 15;
		  cellTwo.appendChild(el);
 }
 /////////////////////Remove Row////////////////////////////
     function subject_removeRow()
     {

          // grab the element again!
          var tbl = document.getElementById('mySampleTable');
          // grab the length!
          var lastRow = tbl.rows.length;
          // delete the last row if there is more than one row!
          if (lastRow > 2) tbl.deleteRow(lastRow - 1);
     }// JavaScript Document
///////////////////GET CLASS DETAILS/////////////////////////
	 function call_class_details()
	 {
		var main_menu=document.getElementById('main_menu').value;
		document.getElementById('menu_icon').value='';

		if(main_menu=='Add New Menu')
		{
			document.getElementById('academic_class_course').innerHTML='<input name="menu_title" type="text" class="form-control  col-lg-3" id="menu_title" size="35" maxlength="155" />';
		}
		else if(main_menu!='')
		{
			document.getElementById('academic_class_course').innerHTML='';
		var url = "basic_student_menu_more.php?main_menu="+main_menu+"&flag=1";
		ajaxcall(url,callClassDetails);
		}
	 }

function callClassDetails(){
   if(AJAXObject.readyState == 4){
      var SplitOption =AJAXObject.responseText;
	  //var array_return = new Array();
	  var array_return = SplitOption.split( "^" );
		document.getElementById('span_menu_details').innerHTML=array_return[0];
		document.getElementById('menu_order').value=array_return[1];
		document.getElementById('menu_icon').value=array_return[2];


   }
}
</script>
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
			  <aside class="profile-info container col-lg-12">
                  <div class="col-lg-12">
				   <section class="panel">

                      <div class="panel-body">
				  <form   method="post" enctype="multipart/form-data" name="form1" id="form1"  onSubmit="return validate_form(this)" >
<table width="700"><tr>
  <td align="right" nowrap bgcolor="#CCCCCC"> Pass code<span class="mendatory style1">*</span>
    <input type="password" name="pass_code" id="pass_code" size="15" value="<?PHP   echo $pass_code_ref ?>" /></td></tr></table>
  <div class="col-lg-12">
    <table width="738" border="0" cellpadding="0" cellspacing="0" class="table table-bordered">


      <tr>
        <td width="20%">Main Menu </td>
        <td width="30%"><label>
          <select name="main_menu" id="main_menu" class="form-control" onchange="call_class_details()">
    	  <option value="">--Menu--</option>
    	  <?PHP 
    	  $c_a_year='';
    	  $sql_academic='SELECT DISTINCT(main_menu_name)FROM basic_student_menu_tb ORDER BY main_menu_order ASC';
    	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
    	  while(($row_academic=mysqli_fetch_array($result_academic))!=false)
    	  {

    	  $m_menu_name=$row_academic[0];
    	  $m_menu_name=stripslashes($m_menu_name);
    	  echo '<option value="'.$m_menu_name.'"  >'.$m_menu_name.'</option>';
    	  }
    	  ?>
    	  <option value="Add New Menu">Add New Menu</option>
          </select>
          </label></td>
        <td width="50%"><span id='academic_class_course'> </span></td>
      </tr>
      <tr>
        <td >Order</td>
        <td  ><input name="menu_order" id="menu_order" class="form-control" type="text" size="10" maxlength="5" style="width:100px;" /></td>

          <td > </td>
      </tr>
      <tr>
        <td >Icon</td>
        <td >
          <div style="position:relative;">
            <input name="menu_icon" id="menu_icon" type="text" data-toggle="dropdown" class="form-control dropdown-toggle" />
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
     </ul></div>
         </td>
        <td id="img_disp">&nbsp;</td>

      </tr>
    </table>
    <table width="738" border="0" cellpadding="0" cellspacing="0" class="table table-bordered">

      <tr>
        <td colspan="3"><span id="span_menu_details"><table width="100%" border="0" cellspacing="0" cellpadding="0" id="mySampleTable" class="table table-bordered">
            <tr>
              <td >Enable</td>
              <td >Sub Menu Order </td>
              <td >Sub Menu Name </td>
              <td >Sub Menu Link </td>
              <td >Add Menu  </td>
              <td >Edit Menu  </td>
              <td >View Menu </td>
            </tr>

    		<tr>
    		  <td  ><input name="sub_enable[0]" type="checkbox"   id="sub_enable[0]" checked="checked" value="1" /></td>
              <td  ><input name="sub_order[]" type="text" class="form-control" id="sub_order[]" size="10" maxlength="70" /></td>
              <td ><input name="sub_name[]" type="text" class="form-control" id="sub_name[]" size="15" maxlength="155" /></td>
              <td ><input name="sub_link[]" type="text" class="form-control" id="sub_link[]" size="15" maxlength="155" /></td>
    		  <td ><input name="add_link[]" type="text" class="form-control" id="add_link[]" size="15" maxlength="155" /></td>
    		  <td ><input name="edit_link[]" type="text" class="form-control" id="edit_link[]" size="15" maxlength="155" /></td>
    		  <td ><input name="view_link[]" type="text" class="form-control" id="view_link[]" size="15" maxlength="155" /></td>
    		</tr>



          </table>
        </span></td>
      </tr>
       <tr>
         <td colspan="3" >&nbsp;</td>
       </tr>
       <tr>
         <td ></td>
         <td ></td>
         <td >&nbsp; <input name="button3" type="button" class="btn btn-sm btn-info" onclick="subject_addRow()" value="+" />
         <input name="button32" type="button" class="btn btn-sm btn-info" onclick="subject_removeRow()" value="-" /></td>
       </tr>
       <tr>
         <td colspan="3" >&nbsp;</td>
       </tr>
       <tr>
        <td colspan="3" ><input name="Submit" type="submit" class="btn btn-danger" value="Update" />
        <?PHP  echo $report ?></td>
        </tr>
    </table>





</div>
</form></div>
</section>
</div>
                 	 </aside>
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
