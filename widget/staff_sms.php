<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {
  include('sms_sender.php');
  $sms_message=$_POST['sms_message'];
   $template_id=$_POST['template_id'];
  $mobile_number=$_POST['mobile_number'];
  $group_id=$_POST['group_id'];
  // $message_text_type=$_POST['message_text_type'];
  $group_id_list=implode(', ',$group_id);
  $mobile_number_list=explode(',',$mobile_number);
  array_unique($mobile_number_list);
  $message_counter=0;
  $mobile_no_list=array();
  if(trim($sms_message)){

  $url_added_string='';
 /*  if($message_text_type=='tamil')
  {
  $url_added_string='&msgtype=4&dcs=8&ishex=1';
  $sms_message1=utftotsciihex($sms_message);
  }
  else*/
  $sms_message1=$sms_message;

  for($i=0;$i<sizeof($mobile_number_list);$i++)
  {
  $s_mobile_number=trim($mobile_number_list[$i]);
  if($s_mobile_number)
  {
  $mobile_no_list[]=$s_mobile_number;
  }
  }
  if(sizeof($mobile_no_list)>0)
  {
  $mobile_no_array=array();
  $mobile_no_array=array_chunk($mobile_no_list,1);
  foreach($mobile_no_array as $key => $value)
  {
  $mobile_no_string=implode(',',$mobile_no_array[$key]);
   $sms_report=sendSMS($mobile_no_string,$sms_message1,$template_id);
  }
  $sent_number_list=implode(', ',$mobile_no_list);
  $template_id=addslashes($template_id);
  $sms_message=addslashes($sms_message);
  $sql="INSERT INTO sms_message_tb (register_no, mobile_no, message_type, sample_message,sms_report,template_id , created_dt,created_ip, created_by) VALUES ('$group_id_list', '$sent_number_list', 'Staff Announcement', '$sms_message','$sms_report','$template_id', '$a_user_dt', '$a_user_ip', '$a_username')";
  $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  $message_counter=sizeof($mobile_no_list);
  }
  if($message_counter>0)
  {
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Send SMS ','Successful',$message_counter,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);

  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Message Sent  to '.$message_counter.' mobile(s)...</div>';
  }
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



?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

          <div class="form-group ">
          <label for="group_title" class="control-label col-sm-2">Category <span class="text-danger" >*</span></label>
          <div class="col-sm-3">
            <select name="group_id[]" id="group_id" multiple="multiple" class="form-control">
            <?PHP
            $group_id_ref=$_POST['group_id'];
            $group_mobile_list=''; 
            $group_total_mobile_no=0;

            $sql_c_academic="Select  B.id,B.category_name, GROUP_CONCAT(A.mobile_1 SEPARATOR ','), count(A.id) from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND A.mobile_1!='' AND B.category='Category' GROUP BY B.id ORDER BY A.job_category ASC ";
            $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
            while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
            {
              $ct_id=$row_c_academic[0];
              $category_name=$row_c_academic[1];
              $group_mobile=$row_c_academic[2];
              $group_count=$row_c_academic[3];

              if(in_array($ct_id,$group_id_ref)==true)
              {
              echo '<option value="'.$ct_id.'"  selected>'.$category_name.' ('.$group_count.')</option>';
              if($group_mobile)
              $group_mobile_list.=$group_mobile.',';
              $group_total_mobile_no+=$group_count;
              }
              else
              echo '<option value="'.$ct_id.'"  >'.$category_name.'  ('.$group_count.')</option>';
            }

            if($group_mobile_list)
            $group_mobile_list=substr($group_mobile_list,0,-1);
            ?>
            </select>

          </div>
          <div class="col-sm-5">
            <input name="Go" id="Go" type="submit" class="btn btn-info" value="Go" />
          </div>
          </div>

<?PHP if($group_mobile_list) { ?>
          <div class="form-group ">
              <label for="group_title" class="control-label col-sm-2">Mobile Number <span class="text-danger" >*</span></label>
              <div class="col-sm-5">
                <textarea name="mobile_number"  id="mobile_number" class="form-control"   rows="3"  onkeyup="validatemnumber(this)" placeholder="9999999999,9999999999" required><?PHP echo $group_mobile_list ?></textarea>
                <br><strong>Note:</strong> <br />
            Mobile number Seperated by &quot; , &quot; <br />
            Maximum mobile number 100.
              </div>
              <div class="col-sm-4">
              <h3>Total Mobile No.:  <?PHP echo $group_total_mobile_no ?></h3>
            </div>
          </div>

			   <div class="form-group "> <label for="group_mobile" class="control-label col-sm-2">Insert Message <span class="text-danger">*</span> </label> <div class="col-sm-6">

     	


        <a class="badge bg-info" data-toggle="modal" href="#myModal3" >[Insert Message]</a>

        </div> </div>

        <div class="form-group ">
        <label for="template_id" class="control-label col-sm-2">Template Id <span class="text-danger" >*</span></label>
            <div class="col-sm-5">
            <input name="template_id" class="form-control" id="template_id" required disabled="disabled">
                 </div>
                                      </div>

			   <div class="form-group "> <label for="group_mobile" class="control-label col-sm-2">Message <span id="remain"> </span> <span class="text-danger">*</span> </label> <div class="col-sm-5">
           <textarea name="sms_message"  id="sms_message" class="form-control" disabled="disabled" rows="6" onkeyup="get_count(this.value);" onmouseup="get_count(this.value);" onblur="get_count(this.value);" onmousedown="get_count(this.value);" ></textarea></div> </div>




								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">



                                      <a class="btn btn-danger " data-toggle="modal" href="#myModal2" >Send SMS</a>

											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>


<div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
     <div class="modal-dialog">
         <div class="modal-content">
             <div class="modal-header">
                 <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                 <h4 class="modal-title">Confirm</h4>
             </div>
             <div class="modal-body">

                 Are you sure to send sms...

             </div>
             <div class="modal-footer">
                 <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
                 <button class="btn btn-danger" name="Submit" type="submit" value="Update">Send SMS</button>
             </div>
         </div>
     </div>
 </div>
 <?PHP } ?>

                                  </form>
      <?PHP if($group_mobile_list) { ?>
<div class="modal fade" id="myModal3" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
     <div class="modal-dialog">
         <div class="modal-content">
             <div class="modal-header">
                 <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                 <h4 class="modal-title">Template</h4>
             </div>
             <div class="modal-body" id="template_body">

               <?PHP include_once("sms_template.php") ?>

             </div>
             <div class="modal-footer">
                 <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
             </div>
         </div>
     </div>
 </div>
 <?PHP } ?>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
<script>
$(document).ready(function() {$('#group_id').change(function(){}).multipleSelect({filter: true}); });
/////////////Message Count 160 Char/////////////
function get_count(sms_message)
{
var message_length = sms_message.length;
var remain_char=800-message_length;
var alert_text= remain_char+"/800";
if(remain_char<0)
{
	var message=document.getElementById("sms_message").value;
	message=message.substr(0,800);
	document.getElementById("sms_message").value=message;
}

document.getElementById("remain").innerHTML=alert_text;
}

function validatemnumber(xxxxx)
{
	var maintainplus = '';
	var numval = xxxxx.value
	if ( numval.charAt(0)=='+' ){ var maintainplus = '+';}
	curphonevar = numval.replace(/[\\A-Za-z!"$%^&*_={};:'@#~\/<>?|`\]\[]/g,'');
	xxxxx.value = maintainplus + curphonevar;
	var maintainplus = '';
	xxxxx.focus;
}

function call_add_message(counter)
{
var id='template_content'+counter;
var tid='template_id'+counter;
document.getElementById("sms_message").value=document.getElementById(id).value;
document.getElementById("sms_message").disabled=false;
document.getElementById("sms_message").readOnly=true;
document.getElementById("template_id").value=document.getElementById(tid).value;
document.getElementById("template_id").disabled=false;
document.getElementById("template_id").readOnly=true;
}
</script>
  </body>
</html>
