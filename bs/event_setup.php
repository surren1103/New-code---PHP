<?PHP 
session_start();
if(empty($_SESSION['bsusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned the page with its data to requests without a session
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
 $event_name=$_POST['event_name'];
 $event_option=$_POST['event_option'];
 $payroll_cal=$_POST['payroll_cal'];


 $sql_change="UPDATE basic_event_tb SET
 del=0,
 updated_by= '".$a_username."',
 updated_ip= '".$a_user_ip."',
 updated_dt = '".$a_user_dt."'
  WHERE del =1";
 mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_change);


 for($i=0;$i<sizeof($event_name);$i++)
 {
 $event_name[$i]=addslashes($event_name[$i]);
 if($id[$i]=='')
 {
 $sql_query="INSERT INTO basic_event_tb(event_name , event_option, payroll_cal, created_dt, created_ip, created_by) VALUES ('$event_name[$i]', '$event_option[$i]', '$payroll_cal[$i]', '$a_user_dt', '$a_user_ip', '$a_username') ";
 }
 else
 {$sql_query='UPDATE basic_event_tb SET
 event_name= "'.$event_name[$i].'",
 event_option= "'.$event_option[$i].'",
 payroll_cal= "'.$payroll_cal[$i].'",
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
		   var i=iteration-1;

       	  var cellLeft = row.insertCell(0);
          var textNode = document.createTextNode(iteration);
		  cellLeft.appendChild(textNode);




		   var cellTwo = row.insertCell(1);

          var el = document.createElement('input');
		  el.type = 'text';
		  el.className = 'form-control';
          el.name = 'event_name[]';
		  el.id = 'event_name[]';
		  el.size = 25;

          cellTwo.appendChild(el);


		    var cellTwo = row.insertCell(2);

          var el = document.createElement('select');
		  el.className = 'form-control';
          el.name = 'event_option[]';
		  el.id = 'event_option[]';
		  el.options[0] = new Option('--Select--', '');
		  el.options[1] = new Option('Present', 'Present');
		  el.options[2] = new Option('Late', 'Late');
		  el.options[3] = new Option('Permission', 'Permission');
		  el.options[4] = new Option('Absent', 'Absent');
		  el.options[5] = new Option('Holiday', 'Holiday');

          cellTwo.appendChild(el);

		  var cellTwo = row.insertCell(3);

          var el = document.createElement('input');
		  el.type = 'checkbox';
          el.name = 'payroll_cal['+i+']';
		  el.id = 'payroll_cal['+i+']';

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
      	<table width="53%" border="0" cellspacing="0" cellpadding="0" class="table table-bordered" id="mySampleTable">
              <tr>
                <td width="12%" bgcolor="#CCCCCC" >S. No. </td>
                <td width="31%" height="30" bgcolor="#CCCCCC" >Event</td>
                <td width="31%" bgcolor="#CCCCCC" >Option</td>
      		   <td width="31%" bgcolor="#CCCCCC" >Payroll Calculation</td>
              </tr>
      		  <?PHP 

      $event_option_array=array("Present","Late","Permission","Absent","Holiday");
      $sql_select="SELECT * FROM  basic_event_tb WHERE  del=1 ORDER BY id";
      $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_select);
      if(mysqli_num_rows($result_select)>0)
      {
      $count=1;
      while(($row_select=mysqli_fetch_array($result_select))!=false)
      {
      $r_event_name=$row_select['event_name'];
      $r_event_option=$row_select['event_option'];
      $r_id=$row_select['id'];
      $r_payroll_cal=$row_select['payroll_cal'];
      $r_event_name=stripslashes($r_event_name);
      $r_event_option=stripslashes($r_event_option);
      $r_event_option_details='<select name="event_option[]" class="form-control"><option value="">--Select--</option>';
      for($o=0;$o<sizeof($event_option_array);$o++)
      {
      if($event_option_array[$o]==$r_event_option)
      {
      $r_event_option_details.='<option value="'.$event_option_array[$o].'" selected="selected">'.$event_option_array[$o].'</option>';
      }
      else
      {
      $r_event_option_details.='<option value="'.$event_option_array[$o].'">'.$event_option_array[$o].'</option>';
      }
      }
      if($r_payroll_cal==1)
      $r_payroll_cal_details=' checked="checked" ';
      else
      $r_payroll_cal_details='';

      $r_event_option_details.='</select>';
      echo '<tr>
                <td >'.$count.'</td>
                <td height="30"><input name="event_name[]" type="text" class="form-control" id="event_name[]" size="25" value="'.$r_event_name.'" /><input name="id[]" type="hidden" class="input" id="id[]" value="'.$r_id.'" /></td>
      		  <td height="30">'.$r_event_option_details.'</td>
      		   <td height="30"><input name="payroll_cal['.($count-1).']" type="checkbox" class="input" id="payroll_cal['.($count-1).']" value="1" '.$r_payroll_cal_details.' /></td>
                </tr>';
      		  $count++;
      }
      }
      else
      {
      $r_event_option_details='<select name="event_option[]" class="form-control"><option value="">--Select--</option>';
      for($o=0;$o<sizeof($event_option_array);$o++)
      {
      $r_event_option_details.='<option value="'.$event_option_array[$o].'">'.$event_option_array[$o].'</option>';
      }
      $r_event_option_details.='</select>';
      echo '<tr>
                <td >1</td>
                <td height="30"><input name="event_name[]" type="text" class="form-control" id="event_name[]" size="25" /></td>
      		   <td height="30">'.$r_event_option_details.'</td>
      		      <td height="30"><input name="payroll_cal[0]" type="checkbox" class="input" id="payroll_cal[0]" value="1" /></td>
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
