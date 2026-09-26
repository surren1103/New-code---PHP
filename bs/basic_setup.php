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


   $i_name=$_POST['i_name'];
   $i_name_2 =$_POST['i_name_2'];
   $i_short_name=$_POST['i_short_name'];
   $i_address=$_POST['i_address'];
   $i_phone =$_POST['i_phone'];
   $i_email=$_POST['i_email'];
   $ug_academic_year=$_POST['ug_academic_year'];
   $ug_odd_even_sem=$_POST['ug_odd_even_sem'];
   $pg_academic_year=$_POST['pg_academic_year'];
   $pg_odd_even_sem=$_POST['pg_odd_even_sem'];

   $hd_id=$_POST['hd_id'];
   $time_zone = $_POST['time_zone'];
   $site_url = $_POST['site_url'];
 $time_zone=addslashes($time_zone);
 $site_url=addslashes($site_url);
   $i_name=addslashes($i_name);
   $i_address=addslashes($i_address);
   $i_phone =addslashes($i_phone);
   $i_email=addslashes($i_email);
   $i_name_2=addslashes($i_name_2);
   $i_short_name=addslashes($i_short_name);

   $update_condition=0;
   $attach_condition = $_FILES['i_logo']['name'];
   /*********************Upload Condition One*********************/
   if($attach_condition != "")
   {
   $path_info = pathinfo($_FILES['i_logo']['name']);
    $fileSize = $_FILES['i_logo']['size'];
     $fileSize= round($fileSize/1024);

     	if($fileSize<512)
   	{

   	if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
   		{
   			$update_condition="1";
   		echo "<script>alert('Image support png, jpg, jpeg, gif only.')</script>";
   		$report = "<p class='wrong'>Image support png, jpg, jpeg, gif only.</p>";

           }else{
   	// remove escape characters from $_POST array
       $fileName = $_FILES['i_logo']['name'];
   	$tmpName  = $_FILES['i_logo']['tmp_name'];
   	$fileSize = $_FILES['i_logo']['size'];
   	$fileType = $_FILES['i_logo']['type'];

   	$fp      = fopen($tmpName, 'r');
   	$content = fread($fp, filesize($tmpName));
   	$content = addslashes($content);
   	fclose($fp);

   		if(!get_magic_quotes_gpc())
   		{
   			$fileName = addslashes($fileName);
   		}
   //generate random number
   $random_digit=rand(0000,9999);
   $new_file_name=$random_digit.$fileName;
   $path= "../img/global_images/".$new_file_name;
   // ***********************************


   			if( copy($_FILES['i_logo']['tmp_name'], $path))
   				{				 }
   			else
   				{
   					echo "Error";
   				}

   		$attach_file_1 =str_replace(" ","%20",$new_file_name);
       }
   	}
   	else
   		{

   		$update_condition="1";
   	echo '<script language="javascript">alert("Image Size Must be less than 512 KB.")</script>';
   	 $report = "<p class='wrong'>Image Size Must be less than 512 KB.</p>";
   	}
   }//else condition for jpeg document file
   	else
   	{
   	$attach_file_1 =$_POST['hd_i_logo'];
   	}





   if($hd_id=='')
   {
   $sql_query="INSERT INTO basic_setup_tb(institution_name, institution_name_2, institution_short_name, institution_logo, instution_address, instution_phone, instution_email,  ug_academic_year,  ug_odd_even_sem,  pg_academic_year,  pg_odd_even_sem, time_zone, site_url, created_dt, created_ip, created_by) VALUES ('$i_name', '$i_name_2', '$i_short_name', '$attach_file_1', '$i_address', '$i_phone', '$i_email', '$ug_academic_year',   '$ug_odd_even_sem',  '$pg_academic_year',   '$pg_odd_even_sem',  '$time_zone',  '$site_url',  '$a_user_dt', '$a_user_ip', '$a_username') ";
   }
   else
   {

   $sql_duplicate="INSERT INTO basic_setup_tb ( institution_name, institution_name_2, institution_short_name, institution_logo, instution_address, instution_phone, instution_email,   ug_academic_year, ug_odd_even_sem,   pg_academic_year, pg_odd_even_sem, time_zone, site_url, created_dt, created_by, created_ip, updated_dt, updated_by, updated_ip, del) SELECT  institution_name, institution_name_2, institution_short_name, institution_logo, instution_address, instution_phone, instution_email,  ug_academic_year,  ug_odd_even_sem, pg_academic_year, pg_odd_even_sem,  time_zone, site_url, created_dt, created_by, created_ip, updated_dt, updated_by, updated_ip, 0 FROM basic_setup_tb WHERE id=1";

   $result_duplicate=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_duplicate);

   $sql_query='UPDATE basic_setup_tb SET
   institution_name= "'.$i_name.'",
   institution_name_2= "'.$i_name_2.'",
   institution_short_name= "'.$i_short_name.'",
   institution_logo= "'.$attach_file_1.'",
   instution_address= "'.$i_address.'",
   instution_phone= "'.$i_phone.'",
   instution_email= "'.$i_email.'",
   ug_academic_year= "'.$ug_academic_year.'",
   ug_odd_even_sem="'.$ug_odd_even_sem.'",
   pg_academic_year= "'.$pg_academic_year.'",
   pg_odd_even_sem="'.$pg_odd_even_sem.'",
    time_zone="'.$time_zone.'",
    site_url="'.$site_url.'",
   del= "1",
   updated_by= "'.$a_username.'",
   updated_ip= "'.$a_user_ip.'",
   updated_dt = "'.$a_user_dt.'"
   where id ="'.$hd_id.'"';
   }
   $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_query);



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
 echo '<script language="javascript">alert("Invalid Passcode...")</script>';
 $report="<p  class='wrong'>Invalid Passcode...</p>";
 $pass_code_ref='';
 $log_object=array($url_ref,'Update','Unsuccessful',$hd_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
 insert_log($log_object);
 }

 }


 $sql_select="SELECT * FROM  basic_setup_tb WHERE id=1 AND del=1";
 $result_select=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_select);
 $row_select=mysqli_fetch_array($result_select);
 $i_id=$row_select['id'];
 $institution_name=$row_select['institution_name'];
 $institution_name_2=$row_select['institution_name_2'];
 $institution_logo=$row_select['institution_logo'];
 $institution_short_name=$row_select['institution_short_name'];
 $instution_address =$row_select['instution_address'];
 $instution_phone =$row_select['instution_phone'];
 $instution_email=$row_select['instution_email'];
 $ug_academic_year=$row_select['ug_academic_year'];
 $ug_odd_even_sem=$row_select['ug_odd_even_sem'];
 $pg_academic_year=$row_select['pg_academic_year'];
 $pg_odd_even_sem=$row_select['pg_odd_even_sem'];
 $time_zone = $row_select['time_zone'];
 $site_url = $row_select['site_url'];


 $institution_name =stripslashes($institution_name);
 $instution_address =stripslashes($instution_address);
 $instution_phone =stripslashes($instution_phone);
 $instution_email=stripslashes($instution_email);
 $institution_name_2=stripslashes($institution_name_2);
 $institution_short_name=stripslashes($institution_short_name);
 $academic_activities=stripslashes($academic_activities);
 $time_zone =stripslashes($time_zone);
 $site_url =stripslashes($site_url);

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
    <table width="700" border="0" cellpadding="0" cellspacing="0" class="table table-bordered" >

      <tr>
        <td colspan="4">&nbsp;</td>
      </tr>


      <tr>
        <td width="150" height="30" nowrap="nowrap" bgcolor="#F2FFFE"  > U.G Academic Year</td>
        <td width="200" height="30" bgcolor="#F2FFFE"> <select name="ug_academic_year" id="ug_academic_year" style="width:150px;" class="form-control" >
    	<?PHP 
    	 $sql_academic='SELECT * FROM basic_setup_course_tb WHERE del=1 AND course_name="U.G" ORDER BY year_of_start ASC';
    	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
    	  $row_academic=mysqli_fetch_array($result_academic);
    	  $e_year=$row_academic['year_of_start'];
    	  for($i=date('Y');$i>=$e_year;$i--)
    	  {
    	  $a_year=$i.'-'.($i+1);
    	  if($ug_academic_year==$a_year)
    	  echo '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>';
    	  else
    	  echo  '<option value="'.$a_year.'">'.$a_year.'</option>';


    	  }

    	?>


    	</select>	</td>
        <td height="30" bgcolor="#F2FFFE" >Odd/Even Semester</td>
        <td bgcolor="#F2FFFE"><input name="ug_odd_even_sem" type="radio" value="1" <?PHP  if($ug_odd_even_sem==1) echo 'checked="checked"'; ?> />
          Odd
          <input name="ug_odd_even_sem" type="radio" value="2" <?PHP  if($ug_odd_even_sem==2) echo 'checked="checked"'; ?>/>
          Even </td>
      </tr>

      <tr>
        <td   height="30" nowrap="nowrap" bgcolor="#F2FFFE"  > P.G Academic Year</td>
        <td height="30" bgcolor="#F2FFFE"> <select name="pg_academic_year" id="pg_academic_year" style="width:150px;" class="form-control" >
    	<?PHP 
    	 $sql_academic='SELECT * FROM basic_setup_course_tb WHERE del=1 AND course_name="P.G" ORDER BY year_of_start ASC';
    	  $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
    	  $row_academic=mysqli_fetch_array($result_academic);
    	  $e_year=$row_academic['year_of_start'];
    	  for($i=date('Y');$i>=$e_year;$i--)
    	  {
    	  $a_year=$i.'-'.($i+1);
    	  if($pg_academic_year==$a_year)
    	  echo '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>';
    	  else
    	  echo  '<option value="'.$a_year.'">'.$a_year.'</option>';


    	  }

    	?>


    	</select>	</td>
        <td height="30" bgcolor="#F2FFFE" nowrap >Odd/Even Semester</td>
        <td bgcolor="#F2FFFE" ><input name="pg_odd_even_sem" type="radio" value="1" <?PHP  if($pg_odd_even_sem==1) echo 'checked="checked"'; ?> />
          Odd
          <input name="pg_odd_even_sem" type="radio" value="2" <?PHP  if($pg_odd_even_sem==2) echo 'checked="checked"'; ?>/>
          Even </td>
      </tr>

      <tr>
        <td height="30" colspan="4" bgcolor="#F2FFFE" ></td> 
      </tr>
      <tr>
        <td ><span class="event_title">Url </span></td>
        <td ><span class="event_title">
          <input name="site_url" type="text" class="form-control" id="site_url" value="<?PHP   echo $site_url; ?>" size="30" />
        </span></td>
        <td width="72" ><span class="event_title">Time Zone </span></td>
        <td width="244" ><span class="event_title">
          <select name="time_zone" class="form-control" id="time_zone" class="form-control" >
            <option>--Time Zone--</option>
            <?PHP 
          if($time_zone=='Asia/Kolkata')
          echo '<option value="Asia/Kolkata" selected="selected">Asia/Kolkata</option>';
          else
          echo '<option value="Asia/Kolkata">Asia/Kolkata</option>';
          if($time_zone=='Asia/Kuwait')
          echo '<option value="Asia/Kuwait" selected="selected">Asia/Kuwait</option>';
          else
          echo '<option value="Asia/Kuwait">Asia/Kuwait</option>';
          if($time_zone=='America/New_York')
          echo '<option value="America/New_York" selected="selected">America/New_York</option>';
          else
          echo '<option value="America/New_York">America/New_York</option>';
          ?>
          </select>
        </span></td>
      </tr>
      <tr>
        <td height="30" >Institution Name </td>
        <td height="30" colspan="2"><input name="i_name" type="text" class="form-control" id="i_name" size="30" maxlength="155" value="<?PHP  echo $institution_name ?>" /></td>
          <td height="30" > </td>
      </tr>
      <tr>
        <td height="30" >&nbsp;</td>
        <td height="30"><input name="i_name_2" type="text" class="form-control" id="i_name_2" size="30" maxlength="155" value="<?PHP  echo $institution_name_2 ?>" /></td>
        <td height="30">&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="30" >Institution Short Name </td>
        <td height="30"><input name="i_short_name" type="text" class="form-control" id="i_short_name" size="30" maxlength="155" value="<?PHP  echo $institution_short_name ?>" /></td>
        <td height="30">&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="30" >Institution Logo </td>
        <td height="30"><input name="i_logo" type="file" class="form-control" id="i_logo" />
          <input name="hd_i_logo" type="hidden" class="form-control" id="hd_i_logo" value="<?PHP  echo $institution_logo ?>" /></td>
        <td height="30"><span id="image_Sample"><img src="../img/global_images/<?PHP  echo $institution_logo ?>" height="50" width="70" /> </span></td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="30" valign="top" >Institution Address </td>
        <td height="30"><textarea name="i_address" cols="30" rows="3" class="form-control" id="i_address"><?PHP  echo $instution_address ?></textarea></td>
        <td height="30">&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="30" >Institution Phone No. </td>
        <td height="30"><input name="i_phone" type="text" id="i_phone" class="form-control" size="30" maxlength="155" value="<?PHP  echo $instution_phone ?>" /></td>
        <td height="30">&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="30" >Institution Email ID </td>
        <td height="30"><input name="i_email" type="text" id="i_email" class="form-control" size="30" maxlength="255" value="<?PHP  echo $instution_email ?>" /></td>
        <td height="30">&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
       <tr>
         <td >&nbsp;</td>
         <td>&nbsp;</td>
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
    	<input name="hd_id" type="hidden" class="form-control" id="hd_id" value="<?PHP  echo $i_id ?>" />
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
