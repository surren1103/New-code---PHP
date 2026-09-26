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
 $id=$_POST['id'];
 $r_banner_name=$_POST['banner_name'];
 $r_hd_banner_name=$_POST['hd_banner_name'];
 $r_hd_banner_image=$_POST['hd_banner_image'];


 $sql_change="UPDATE basic_banner_tb SET
 del=0,
 updated_by= '".$a_username."',
 updated_ip= '".$a_user_ip."',
 updated_dt = '".$a_user_dt."'
  WHERE del =1";
 mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_change);


 for($i=0;$i<sizeof($r_banner_name);$i++)
 {
 $r_banner_name[$i]=addslashes($r_banner_name[$i]);
$attach_file_1='';
 $attach_condition = $_FILES['banner_image']['name'][$i];
/*********************Upload Condition One*********************/
if($attach_condition != "")
{
$path_info = pathinfo($_FILES['i_logo']['name'][$i]);
if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
{
$fileName = $_FILES['banner_image']['name'][$i];
if(!get_magic_quotes_gpc())
{
$fileName = addslashes($fileName);
}
//generate random number
$random_digit=rand(0000,9999);
$new_file_name=$random_digit.$fileName;
$path= "../img/global_images/".$new_file_name;
// ***********************************
if(copy($_FILES['banner_image']['tmp_name'][$i], $path))
{ $attach_file_1 =str_replace(" ","%20",$new_file_name); }
}
}
else // attachment condition
{
$attach_file_1 =$r_hd_banner_image[$i];
}

 if($id[$i]=='')
 {
 $sql_query="INSERT INTO basic_banner_tb(banner_name, banner_image, created_dt, created_ip, created_by) VALUES ('$r_banner_name[$i]', '$attach_file_1', '$a_user_dt', '$a_user_ip', '$a_username') ";
 }
 else
 {$sql_query='UPDATE basic_banner_tb SET
 banner_name= "'.$r_banner_name[$i].'",
 banner_image= "'.$attach_file_1.'",
 del= "1",
 updated_by= "'.$a_username.'",
 updated_ip= "'.$a_user_ip.'",
 updated_dt = "'.$a_user_dt.'"
 where id ="'.$id[$i].'"';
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
  $log_object=array($url_ref,'Update','Unsuccessful',$hd_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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

function addRow()
     {
              var tbl = document.getElementById('mySampleTable');
              var lastRow = tbl.rows.length;


              var iteration = lastRow;
              var row = tbl.insertRow(lastRow);
              row.style.verticalAlign ='middle';
              row.style.height ='30px';

              var cellLeft = row.insertCell(0);
              var textNode = document.createTextNode(iteration);
              cellLeft.appendChild(textNode);


              var cellTwo = row.insertCell(1);
              var el = document.createElement('input');
              el.type = 'text';
              el.className = 'form-control';
              el.name = 'banner_name[]';
              el.id = 'banner_name[]';
              el.size = 25;
              cellTwo.appendChild(el);


              var cellTwo = row.insertCell(2);
              var el = document.createElement('input');
              el.type = 'file';
              el.className = 'form-control';
              el.name = 'banner_image[]';
              el.id = 'banner_image[]';
              cellTwo.appendChild(el);




     }

     function removeRow()
     {

          // grab the element again!
          var tbl = document.getElementById('mySampleTable');
          // grab the length!
          var lastRow = tbl.rows.length;
          // delete the last row if there is more than one row!
          if (lastRow > 2) tbl.deleteRow(lastRow - 1);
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
  <div class="col-lg-11">
    <table width="700" border="0" cellpadding="0" cellspacing="0"  >

        <tr>
          <td colspan="2">&nbsp;</td>
          <td width="248">&nbsp;</td>
          <td width="37">&nbsp;</td>
        </tr>
        <tr>
          <td colspan="4">
      <span id="span_class_details">
      	<table width="31%" border="0" cellspacing="0" cellpadding="0" class="table table-bordered" id="mySampleTable">
              <tr>
                <td width="12%" bgcolor="#CCCCCC" >S. No. </td>
                <td width="31%" height="30" bgcolor="#CCCCCC" >Title</td>
                <td width="31%" height="30" bgcolor="#CCCCCC" >Image</td>
                <td width="31%" height="30" bgcolor="#CCCCCC" > </td>
                </tr>
      		  <?PHP 
      		  $sql_select="SELECT * FROM  basic_banner_tb WHERE  del=1 ORDER BY id";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_select);
      if(mysqli_num_rows($result_select)>0)
      {
      $count=1;
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $r_banner_name=$row_select['banner_name'];
      $r_banner_image=$row_select['banner_image'];
      $r_id=$row_select['id'];
      $r_banner_name=stripslashes($r_banner_name);
      $r_banner_image_link='';
      if($r_banner_image)
      $r_banner_image_link='<img src="../img/global_images/'.$r_banner_image.'" width="100" height="40" />';
      echo '<tr>
                <td >'.$count.'</td>
                <td height="30">
                <input name="banner_name[]" type="text" class="form-control" id="banner_name[]" size="25" value="'.$r_banner_name.'" /><input name="id[]" type="hidden" class="input" id="id[]" value="'.$r_id.'" /></td>

                <td height="30">
                <input name="banner_image[]" type="file" class="form-control" id="banner_image[]" size="25" />
                <input name="hd_banner_image[]" type="hidden"   id="hd_banner_image[]" size="25" value="'.$r_banner_image.'" /> </td>
                <td height="30"> '.$r_banner_image_link.' </td>
                </tr>';
      		  $count++;
      }
      }
      else
      {
      echo '<tr>
                <td >1</td>
                <td height="30"><input name="authority_name[]" type="text" class="form-control" id="authority_name[]" size="25" /></td>
                </tr>';
      }
      		  ?>

            </table>
      </span></td>
        </tr>
         <tr>
           <td >&nbsp;</td>
           <td>&nbsp;</td>
           <td>&nbsp;</td>
           <td>&nbsp;</td>
         </tr>
         <tr>
           <td ><input name="button3" type="button" class="btn btn-sm btn-info" onclick="addRow()" value="+" />
           <input name="button32" type="button" class="btn btn-sm btn-info" onclick="removeRow()" value="-" /></td>
           <td >&nbsp;</td>
           <td>&nbsp;</td>
           <td>&nbsp;</td>
         </tr>
         <tr>
           <td >&nbsp;</td>
           <td>&nbsp;</td>
           <td>&nbsp;</td>
           <td>&nbsp;</td>
         </tr>
         <tr>
          <td colspan="4" ><input name="Submit" type="submit" class="btn btn-danger" value="Update" />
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
