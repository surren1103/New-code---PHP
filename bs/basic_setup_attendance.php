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
 if($_SERVER['REQUEST_METHOD']=='POST')
 {
 $pass_code_ref=$_POST['pass_code'];
 $sql_check='SELECT * FROM  basic_admin_tb WHERE a_username="'.$a_username.'"  AND   a_del=1';
 $result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_check);
 $row_check=mysqli_fetch_array($result_check);
 $a_random_ref=$row_check['a_random'];

 if($a_random_ref==$pass_code_ref)
 {
 if($_POST['Submit']=='Update')
 {
 $id=$_POST['id'];
 $event_name=$_POST['event_name'];
 $event_type=$_POST['event_type'];


 $sql_change="UPDATE basic_cal_event SET
 del=0,
 updated_by= '".$a_username."',
 updated_ip= '".$a_user_ip."',
 updated_dt = '".$a_user_dt."'
  WHERE del =1 ";
 mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_change);


 for($i=0;$i<sizeof($event_name);$i++)
 {
 $event_name[$i]=addslashes($event_name[$i]);
 $event_type[$i]=addslashes($event_type[$i]);
 if($id[$i]=='')
 {
 $sql_query="INSERT INTO basic_cal_event(event_name, event_option, created_dt, created_ip, created_by) VALUES ('$event_name[$i]', '$event_type[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
 }
 else
 {
 $sql_query='UPDATE basic_cal_event SET
 event_name= "'.$event_name[$i].'",
 event_option= "'.$event_type[$i].'",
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
 $log_object=array($url_ref,'Update','Successful',$hd_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
 insert_log($log_object);
 }
 }
 else
 {
 $exam_delete=$_POST['exam_delete'];
 $id=$_POST['id'];
 for($i=0;$i<sizeof($id);$i++)
 {
 if($exam_delete[$i]=='Delete')
 {
 $sql_query="UPDATE basic_cal_event SET
 del=0,
 updated_by= '".$a_username."',
 updated_ip= '".$a_user_ip."',
 updated_dt = '".$a_user_dt."'
  WHERE id ='".$id[$i]."'";
 $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);
 if($result)
 {
 echo '<script language="javascript">alert("Deleted Successfully...")</script>';
 $report="<p  class='wrong'>Deleted Successfully...</p>";
 $log_object=array($url_ref,'Delete','Successful',$hd_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
 insert_log($log_object);
 }
 }
 }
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
		   row.style.height ='35px';

       	  var cellLeft = row.insertCell(0);
          var textNode = document.createTextNode(iteration);
		  cellLeft.appendChild(textNode);




		   var cellTwo = row.insertCell(1);

          var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'event_name[]';
		  el.id = 'event_name[]';

          cellTwo.appendChild(el);

		   var cellTwo = row.insertCell(2);
	cellTwo.innerHTML=" <select name='event_type[]' id='event_type[]' class='form-control'><option value='Working'>Working</option><option value='Holiday'>Holiday</option></select>";



		     var cellTwo = row.insertCell(3);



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
      	<table width="73%" border="0" cellspacing="0" cellpadding="0" class="table table-bordered" id="mySampleTable">
              <tr>
                <td width="10%" bgcolor="#CCCCCC" >S. No. </td>
                <td width="35%" height="30" bgcolor="#CCCCCC" >Event Name</td>
                <td width="35%" height="30" bgcolor="#CCCCCC" >Event Type</td>
      		  <td width="20%" height="30" bgcolor="#CCCCCC" >Delete</td>
                </tr>
      		  <?PHP 
      		  $sql_select="SELECT * FROM  basic_cal_event WHERE  del=1  ORDER BY id";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_select);
      if(mysqli_num_rows($result_select)>0)
      {
      $count=1;
      $event_option_array=array('Working','Holiday');
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $r_exam_name=$row_select['event_name'];
      $r_event_option=$row_select['event_option'];
      $r_id=$row_select['id'];
      $event_type_str='';
      foreach($event_option_array as $e_opt)
      {
      if($r_event_option==$e_opt)
      $event_type_str.='<option value="'.$e_opt.'" selected>'.$e_opt.'</option>';
      else
      $event_type_str.='<option value="'.$e_opt.'">'.$e_opt.'</option>';
      }


      echo '<tr>
                <td >'.$count.'</td>
                <td height="35"><input name="event_name[]" type="text" class="form-control" id="event_name[]" size="25" value="'.$r_exam_name.'" /><input name="id[]" type="hidden" class="input" id="id[]" value="'.$r_id.'" /></td>
      	      <td> <select name="event_type[]" id="event_type[]" class="form-control">'.$event_type_str.'</select></td>
      		   <td >
             <button class="btn btn-sm btn-primary"   title="Edit" id="exam_delete[]" name="exam_delete['.($count-1).']"    value="Delete" ><i class="icon-trash"></i> Del</button>
               </td>
                </tr>';
      		  $count++;
      }
      }
      else
      {
      echo '<tr>
                <td >1</td>
                <td height="35"><input name="event_name[]" type="text" class="form-control" id="event_name[]" size="25" /></td>
      		  <td>&nbsp;&nbsp;<select name="event_type[]" id="event_type[]" class="form-control"><option value="Working">Working</option><option value="Holiday">Holiday</option></select></td>
      		   <td >&nbsp;</td>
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
          <?PHP  echo $report ?> </td>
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
<script>
function callEditOption(id)
{
$(".edit_hidden").css("display","none");
$("#edit_button").css("display","none");
if(id!='')
{
$("#"+id).css("display","block");
$("#edit_button").css("display","block");
}

}
</script>
  </body>
</html>
