<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$rfee_id="AR";
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update' || $_POST['Submit']=='Update_Print')
  {
    $count_id=$_POST['app_no'];
    $a_date=$_POST['a_date'];
    $register_no=$_POST['register_no'];
    $application_fee=$_POST['application_fee'];

    $apply_for=$_POST['certificate_name'];
    $other_apply_name='';
    if($apply_for=='Bonafide')
    {
    $apply_reason=$_POST['apply_for'];
    $apply_others=$_POST['apply_others'];
    $apply_for_name=$_POST['apply_for_name'];
    }
    else if($apply_for=='Fee')
    {
    $apply_reason=$_POST['fee_apply'];
    }
    else if($apply_for=='Others')
    {
    $apply_reason=$_POST['other_apply'];
    if($apply_reason[0]=='Others')
    $other_apply_name=$_POST['other_apply_name'];
    }


    $reason='';
    $reason_string='';
    foreach($apply_reason as $val)
    {
    $reason.=$val.', ';
    $reason_string.=$val.'^^^';
    }
    if($reason_string)
    $reason_string=substr($reason_string,0,-3);
    if($apply_others)
    {
    if($apply_for_name)
    $reason.=$apply_for_name.', ';
    $reason_string.='^^^^^'.$apply_for_name;
    }
    if($reason)
    $reason=substr($reason,0,-2);
    if($other_apply_name)
    {
    $reason_string.='^^^^^'.$other_apply_name;
    }

    $student_result=call_student_details($register_no);
    if($student_result==0 && $apply_for=='Others')
    $student_result=array('','');

    if(sizeof($student_result)>1 && trim($register_no))
    {

    $application_fee=addslashes($application_fee);
    $apply_for=addslashes($apply_for);
    $register_no=addslashes($register_no);
    $reason_string=addslashes($reason_string);
    if($a_date!='')
    $a_date=date('Y-m-d',strtotime($a_date));
    if($application_fee=='')
    $application_fee=0;


    $siz=strlen($rfee_id)+1;
    $rowstm=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT ( substr(application_no,$siz)+1 ) FROM certificate_receipt_tb WHERE application_no LIKE '$rfee_id%' AND del=1 ORDER BY substr(application_no,$siz)+0 DESC LIMIT 0,1"));
    $pad_len=strlen($rowstm[0])+0;
    if($pad_len<3)
    $pad_len=3;

    $insert_query="INSERT INTO  certificate_receipt_tb (application_no, application_date, register_no, apply_for, application_fee, apply_reason, created_dt, created_ip, created_by) SELECT CONCAT('$rfee_id',LPAD((substr(application_no,$siz)+1),$pad_len,'0')) , '$a_date', '$register_no', '$apply_for', '$application_fee',  '$reason_string', '$a_user_dt', '$a_user_ip', '$a_username' FROM certificate_receipt_tb WHERE del=1 AND application_no LIKE '$rfee_id%' ORDER BY substr(application_no,$siz)+0 DESC LIMIT 0,1";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $insert_query);
    if($result)
    {
        ////////////Update Log///////////////
        $log_object=array($url_ref,'Add','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
        if(($_POST['Submit']=='Update_Print'))
        {
        include_once("files/certificate/barcode.inc.php");
        $sql='SELECT application_no FROM certificate_receipt_tb WHERE del=1 AND register_no="'.$register_no.'" AND created_dt="'.$a_user_dt.'" AND created_ip="'.$a_user_ip.'" AND created_by="'.$a_username.'"  ORDER BY id DESC';
        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
        $row=mysqli_fetch_array($result);
        $count_id=$row[0];




        if(trim($reason))
        $reason='for '.$reason;

        $bar= new BARCODE();
        	if($bar==false)
        	{
        		die($bar->error());
        	}
        	$barnumber=$count_id;  // Data
        	$encode='CODE128';
        	$bar->setSymblogy($encode);
        	$bar->setHeight(30);  // Height
        	$bar->setScale(1);    // Scale
        	$bar->setHexColor('#000000','#FFFFFF');  // Font Color && Bg Color
        	$return = $bar->genBarCode($barnumber,'png',$barnumber); //file_type, File Name

        		$barcode_image="<img src='files/certificate/images/$barnumber.png' />";
        		$receipt_title=strtolower($apply_for);
        		if($receipt_title!='others')
        		{
        		$apply_for='Apply '.$apply_for;
        		}
        		if($receipt_title!='bonafide' && $receipt_title!='others')
        		{
        		$receipt_title="Fee";
        		$apply_for=$apply_for.' certificate';
        		}
        		if($receipt_title=='others')
        		{
        		$receipt_title="Fee";
        		if($other_apply_name)
        		{
        		$apply_for=$other_apply_name;
        		$reason='';
        		}
        		else
        		$apply_for=$apply_for.' fee';
        		}
        	 if($student_result[0])
        $student_result[0]='<strong>'.($student_result[0]).'</strong><br> ';
        if($student_result[1])
        $student_result[1]=$student_result[1].'<br>';
        $sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
        $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
        $row_c_academic=mysqli_fetch_array($result_c_academic);
        $banner_image=$row_c_academic['banner_image'];
        if($banner_image)
        {
        $i_logo_link="<img src='img/global_images/$banner_image'  width='350'   />";
        }

        	$print_content='
        	<div id="container" style="height:auto;">
          <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%">

        	<tbody><tr>
        	  <td colspan="2" valign="top"><div id="top">
        	  <table border="0" cellpadding="0" cellspacing="0" width="100%">
          <tbody><tr>
        	  <td height="92" valign="middle" width="552">'.$i_logo_link.'</td>
        	  </tr>
        </tbody></table>
        	  </div></td>
        	</tr>
        	<tr>
        	  <td height="80" colspan="2"><table border="0" cellpadding="0" cellspacing="0" width="95%">
        		<tbody>
        		  <tr>
        			<td valign="top">
        			<table align="right" border="0" cellpadding="0" cellspacing="0" width="100%">
        			  <tbody>
        				<tr>
        				  <td rowspan="2" style="border-right:solid 1px #999999;" align="left" valign="middle" width="45%"><p class="receipt">Miscellaneous Receipt</p></td>
        				  <td align="center" valign="middle" width="55%" colspan="2" ><p class="receipt"  ><strong>'.str_replace($rfee_id,$rfee_id.' ',$barnumber).'</strong></p></td>
        				</tr>
        				<tr>
        				  <td align="center" valign="middle"  colspan="2"><p class="content3"  ><strong>Date :</strong> '.date('d-m-Y', strtotime($a_date)).'</p></td>
        				</tr>
        				<tr>
        				  <td colspan="3" height="10" align="left" valign="bottom"> </td>
        				  </tr>
        			  </tbody>
        			</table>
        			</td>
        		  </tr>
        	  </tbody></table></td>
        	</tr>
        	<tr>
        	  <td colspan="2"><table width="98%" border="0" align="right" cellpadding="0" cellspacing="0" class="fees_table">
        		<tbody>
        		  <tr>
        			<td class="fees_table_td" align="left" bgcolor="#FFFFFF" valign="middle" width="37%" style="padding: 15px 0px;"><p class="name">'.$student_result[0].$register_no.'<br>'.$student_result[1].'
        			     '.strtoupper($apply_for).' '.$reason.'<br>( Rupees '.convertNumberToWords(preg_replace('/[^0-9]/', '', $application_fee)).' )
        			</p></td>
        			<td class="fees_table_td" align="center" bgcolor="#F0F0F0" width="21%" valign="middle"><p class="amount"><img src="img/indian_rupees.png" alt="Rs." class="rs2">'.$application_fee.'</p>
        			  </td>

        		  </tr>
        		</tbody>
        	  </table></td>
        	</tr>
        	<tr>
        	  <td colspan="2" height="75"><table border="0" cellpadding="0" cellspacing="0" width="95%">
        		<tbody><tr>
        		  <td height="17" align="center">&nbsp; '.$barcode_image.' </td>
        		  <td align="center" width="37%"><img src="img/seal.png" alt="Seal" class="seal"  ></td>
        		  </tr>

        		<tr>
        		  <td> </td>
        		  <td height="23" align="center"><p class="content">Clerk</p></td>
        		</tr>
        	  </tbody></table></td>
        	</tr>
          </tbody></table>
        </div>';
        $print_content='<div id="receipt_container">'.$print_content.$print_content.'</div>';
        /*
        <img src="receipt_sign.png" alt="Principal Sign" width="100" height="41" class="sign"><td class="fees_table_td" align="center" bgcolor="#E0E0E0" valign="top" width="21%"><p class="amount"><img src="receipt/indian_rupees.png" alt="Rs." class="rs2">'.$registration_fee.'</p>
        			  <p class="fees_content">Registration Fees</p></td>
        			<td class="fees_table_td" align="center" bgcolor="#C0C0C0" valign="top" width="21%"><p class="amount"><img src="receipt/indian_rupees.png" alt="Rs." class="rs2">'.$total_amount.'</p>
        			  <p class="total">Total</p></td>*/


        }


    }
  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Invalid Roll Number..</div>';
  }
  }

}
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

$siz=strlen($rfee_id)+1;
$rowstm=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT ( substr(application_no,$siz)+1 ) FROM certificate_receipt_tb WHERE application_no LIKE '$rfee_id%' AND del=1 ORDER BY substr(application_no,$siz)+0 DESC LIMIT 0,1"));
$pad_len=strlen($rowstm[0])+0;
if($pad_len<3)
$pad_len=3;

$query_last= "SELECT CONCAT('$rfee_id',LPAD((substr(application_no,$siz)+1),$pad_len,'0'))  FROM certificate_receipt_tb WHERE application_no LIKE '$rfee_id%' AND del=1 ORDER BY substr(application_no,$siz)+0 DESC LIMIT 0,1";
$result_last = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_last);
$row_last = mysqli_fetch_array($result_last);
$count_id =$row_last[0];
if($count_id=='')
$count_id=$rfee_id.'001';

$sql_query="SELECT * FROM certificate_receipt_tb WHERE del=1 AND application_no LIKE '$rfee_id%' ORDER BY substr(application_no,$siz)+0 DESC LIMIT 0,1";
$results=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
$rows=mysqli_fetch_array($results);
$last_count_id =$rows['application_no'];
$register_no =$rows['register_no'];
$last_receipt=call_student_details($register_no);
$last_receipt_details=$last_count_id.'<br>'.$last_receipt[0].'<br>'.$register_no.'<br>'.$last_receipt[1];

function call_student_details($reg_no)
{

$sql_sub="SELECT A.student_name, A.student_initial, A.register_no, A.course_id, A.academic_year, B.degree_name, B.department_name, B.course_duration, B.course_name, A.id   FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id=B.id WHERE A.del=1 AND B.del=1    AND  A.register_no='$reg_no' ";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
if(mysqli_num_rows($result_sub)>0)
{
$row_section=mysqli_fetch_array($result_sub);
$student_name=$row_section[0];
$student_initial=$row_section[1];
$register_no=$row_section[2];
$course_id=$row_section[3];
$academic_year =$row_section[4];
$degree_name=$row_section[5];
$department_name=$row_section[6];
$course_duration=$row_section[7];
$ref_course_name=$row_section[8];
$ref_sid=$row_section[9];

$student_name=trim(stripslashes($student_name).' '.stripslashes($student_initial));

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
$academic_year_ref=$academic_year_array[$ref_course_name];
$sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$ref_sid' AND academic_year='$academic_year_ref' AND course_id='$course_id'");
$row_ac=mysqli_fetch_array($sql_ac);
$ua_current_year=$row_ac['current_year'];
$s_year='';
if($ua_current_year)
$s_year=convertNYear($ua_current_year,$ref_course_name).' Year, ';


$degree_name=stripslashes($degree_name);
if(trim($department_name)!='' && trim($department_name)!='-')
$department_name=' - '.$department_name;
else
$department_name='';


$results[0]=$student_name;
$results[1]=$s_year.$degree_name.$department_name.$section_name;
return $results;
}
else
{
return 0;
}
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
  <link href="css/receipt_new.css" rel="stylesheet" type="text/css" />

  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP   echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" onSubmit="return validate_form(this)">
  <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                     <div class="modal-dialog">
                         <div class="modal-content">
                             <div class="modal-header">
                                 <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                 <h4 class="modal-title">Print</h4>
                             </div>
                             <div class="modal-body" style="height:200px; overflow-y:auto;">
                               <div  id="final_print_content" >
                                <?PHP echo $print_content ?>
                              </div>
                             </div>
                             <div class="modal-footer">
                                 <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
           <input type="hidden" id="confirm" name="confirm" value=""/>
                                 <button class="btn btn-warning" type="button" value="Confirm" name="delete" onclick="printReceipt()" >Print</button>
                             </div>
                         </div>
                     </div>
                 </div>


    <div class="row"><div class="col-sm-8 student_container">
  <section class="panel">
  <header class="panel-heading">
  Receipt
  </header>
    <div class="col-sm-12">
  <div class="form">
   <div class="form-group ">
  <label  for="app_no" class="control-label col-sm-2">Receipt No<span class="text-danger">*</span>
  </label>
  <div class="col-sm-3">
    <input name="app_no" type="text" class="form-control" required id="app_no"  maxlength="6"  readonly="true" value="<?PHP echo $count_id ?>"/>
  </div>
  <label  for="a_date" class="control-label col-sm-2">Date<span class="text-danger">*</span>
  </label>
  <div class="col-sm-3">
    <input name="a_date" type="text" class="form-control calendar" required id="a_date"  maxlength="10" value="<?PHP echo date('d-m-Y'); ?>"/>
  </div>
  </div>

  <div class="form-group ">
 <label  for="register_no" class="control-label col-sm-2">Roll No<span class="text-danger">*</span>
 </label>
 <div class="col-sm-3">
<input name="register_no" type="text" class="form-control" required id="register_no" maxlength="20" onblur="call_student_name();" autocomplete="off"/>
 </div>
 <div class="col-sm-6" id="sutdent_name_list"></div>
 </div>

 <div class="form-group ">
<label  for="certificate_name" class="control-label col-sm-2">Apply For<span class="text-danger">*</span>
</label>
<div class="col-sm-3">
  <select name="certificate_name" id="certificate_name" required class="form-control" onchange="call_fee_options(this.value)">
  <option value="">--Select--</option>
  <?PHP
    $receipt=array("Bonafide","Course", "Conduct", "Attendance", "Fee",  "Others");
    $sel="selected";
    foreach($receipt as $val)
    {
      echo "<option value='$val' $sel>$val</option>";
      $sel="";
    }
    ?>
    </select>
</div>
</div>


<div class="form-group ">
<label   class="control-label col-sm-2">Reason<span class="text-danger">*</span>
</label>
<div class="col-sm-5">
  <span id="bonafide_certificate">
  <?PHP
      $receipt_for=array("Bus Pass", "Scholarship", "Passport");
      foreach($receipt_for as $val)
      echo "<label><input type='checkbox' name='apply_for[]' id='apply_for[]' value='$val' /> $val</label> <br />";
       ?>

           <input type='checkbox' name='apply_others' id='apply_others' value='Others' onclick="call_apply_other()" /> Others
          <input type="text" class="form-control" name="apply_for_name" id="apply_for_name" style="width:150px; visibility:hidden;" />
    </span>


  <span id="fee_certificate" style="display:none;">
  <?PHP
      $receipt_for=array("Academic","Admission","IT","Balance");
      foreach($receipt_for as $val)
      echo "<label><input type='radio' name='fee_apply[]' id='fee_apply[]' value='$val' /> $val</label> <br />";
       ?>
  </span>
  <span id="others_certificate" style="display:none;">
  <?PHP
      $receipt_for=array("Laboratory Breakage","Library Fine","General Maintenance","Scrap Sale","Others");
      foreach($receipt_for as $val)
      echo "<label><input type='radio' name='other_apply[]' id='other_apply[]' value='$val'  onclick='call_apply_other1(this.value)' /> $val</label> <br />";
       ?>
          <input type="text" class="form-control" name="other_apply_name" id="other_apply_name" style="width:150px; visibility:hidden;" />

  </span>








  <span id="fill_status" style="color:#FF0000;"></span>




</div>
</div>

<div class="form-group ">
<label  for="certificate_name" class="control-label col-sm-2">App. Fee
</label>
<div class="col-sm-3">
 <input name="application_fee" type="text" class="form-control" id="application_fee" placeholder="0" size="10" onkeyup="validatephone(this);" maxlength="5" />
</div>
</div>

<div class="form-group ">
<div class="col-sm-offset-2 col-sm-2 padding-tb15">
    <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
  </div>
    <div class="col-sm-2 padding-tb15">
    <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update_Print">Save &  Print</button>
  </div>
    <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />
</div>


<?PHP   echo $report ?>

  </div>
  </div>
  </section>
  </div>

    <div class="col-sm-4 student_container">
    <section class="panel">
    <header class="panel-heading">
    Last Recipt
    </header>
      <div class="col-sm-12">
<?PHP echo $last_receipt_details;
if($print_content){ ?>
<br>
  <button class="btn btn-info" name="Printbtn" type="button" value="print" onclick="printReceipt()"> Print</button>
  <?PHP } ?>
  </div>
</div>



                                  </form>

						   </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['printelement']; ?>
      <script src="certificate_receipt.js" type="text/javascript"></script>
      <script>
      <?PHP
      if($print_content){ echo "$(document).ready(function() {printReceipt() });"; } ?>
      </script>
  </body>
</html>
