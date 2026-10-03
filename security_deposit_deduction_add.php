<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
include('pre_txt_config.php');


if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {

  $upload_flag=1;
  $attach_condition1 = $_FILES['advance_document']['name'];
  $attachment='';
  /*********************Upload Condition One*********************/
  if( $attach_condition1 != "")
  {
  $path_info = pathinfo($_FILES['advance_document']['name']);
  $fileSize = $_FILES['advance_document']['size'];
  $fileSize= $fileSize/1024;
  if($fileSize<10240)
  {
  if (!in_array(strtolower($path_info['extension']),array('jpeg','gif','jpg', 'png', 'pdf')))
  {
  $upload_flag="0";
  $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload jpeg, gif, jpg, png, pdf...</div>';

  }else{
  //generate random number
  $random_digit=date('dmyHis').rand('1000','9999').'.';
  $new_file_name=$random_digit.strtolower($path_info['extension']);
  $path= "files/security_deposit/".$new_file_name;
  if(copy($_FILES['advance_document']['tmp_name'], $path))
  {
  $attachment =$new_file_name;
  }
  else
  {
  $upload_flag="0";
  $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> File upload error try again....</div>';
  }
  }//else condition for jpeg document file
  }
  else
  {
  $upload_flag="0";
  $report='<br><div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please Upload less than 10 MB file...</div>';
  }
  }

  if($upload_flag==1)
  {

  $advance_amount=$_POST['advance_amount'];
  $advance_type=$_POST['advance_type'];
  $staff_id=$_POST['staff_id'];
  $issued_month=$_POST['issued_month'];
  $detection_from=$_POST['detection_from'];
  $no_of_month=$_POST['no_of_month'];
  $approved_by=$_POST['approved_by'];
  $surity_list_tmp=$_POST['surity_list'];
  $hmonth_list=$_POST['hmonth_list'];

  $advance_amount=addslashes($advance_amount);
  $advance_type =addslashes($advance_type);
  $staff_id=addslashes($staff_id);
  $detection_from=addslashes($detection_from);
  $no_of_month=addslashes($no_of_month);
  $approved_by=addslashes($approved_by);

  //$surity_list=implode(',',$surity_list_tmp);
  $surity_list = implode(',', $surity_list_tmp ?? []);
  $surity_list=addslashes($surity_list);
  //$hold_month_count=sizeof($hmonth_list);
  $hold_month_count = count($hmonth_list ?? []);
  //$hold_month=implode(',',$hmonth_list);
  $hold_month = implode(',', $hmonth_list ?? []);
  if($no_of_month>0)
  {
       $a_deduct_amount=ceil($advance_amount/$no_of_month);
       $f_close_amount=($a_deduct_amount*($no_of_month-1));
       $f_close_amount=($advance_amount-$f_close_amount);
  }
  else
  {
  $a_deduct_amount=$f_close_amount=$advance_amount;
  }
  
  if($issued_month)
  $issued_month=date('Y-m-d',strtotime('01-'.$issued_month));
  else
  $issued_month=date('Y-m-d',strtotime('01-'.date('m-Y'))); 

  if($detection_from)
  $detection_from='01-'.$detection_from;
  else
  $detection_from='01-'.date('m-Y');
  $detection_to=$detection_from=date('Y-m-d',strtotime($detection_from));

  if($no_of_month>1)
  $detection_to=date('Y-m-d',strtotime($detection_from." +".(($no_of_month+$hold_month_count)-1)." month"));



//$rows_check=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT * FORM security_deposit where del=1");
$rows_check = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM security_deposit WHERE del=1");
if(mysqli_num_rows($rows_check)>0)
{
  $sql_query="INSERT INTO security_deposit(receipt_id, staff_id, a_issue_month, a_type, a_amount, a_deduct_amount, a_open_month, a_deduct_month, hold_month, surity, attachment, open_approve_by, a_close_month, close_amount , created_dt, created_ip, created_by) SELECT (receipt_id+1), '$staff_id', '$issued_month', '$advance_type', '$advance_amount', '$a_deduct_amount', '$detection_from', '$no_of_month', '$hold_month', '$surity_list', '$attachment',  '$approved_by',  '$detection_to', '$f_close_amount',  '$a_user_dt', '$a_user_ip', '$a_username' FROM security_deposit WHERE del=1  ORDER BY receipt_id+0 DESC LIMIT 0,1";
  
}
else
{
    $sql_query="INSERT INTO security_deposit(receipt_id, staff_id, a_issue_month, a_type, a_amount, a_deduct_amount, a_open_month, a_deduct_month, hold_month, surity, attachment, open_approve_by, a_close_month, close_amount , created_dt, created_ip, created_by) values ('1', '$staff_id', '$issued_month', '$advance_type', '$advance_amount', '$a_deduct_amount', '$detection_from', '$no_of_month', '$hold_month', '$surity_list', '$attachment',  '$approved_by',  '$detection_to', '$f_close_amount',  '$a_user_dt', '$a_user_ip', '$a_username')";

}

  
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);

  if($result)
  {
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';
  $log_object=array($url_ref,'Add','Successful',$staff_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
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
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
     <style>

     .calendar{ cursor: pointer!important;}
     </style>
  </head>

  <body>

  <section id="container" >

      <!--header start-->
      <?PHP    require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP    require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		  <?PHP    echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
                                      <div class="col-sm-12 student_container ">
            <div class="row ">
           <div class="col-sm-12">
        <div class="form">
        
<?PHP
$last_report='';
//created_dt, created_by,updated_dt,updated_by
$sql_last_created="SELECT created_dt, created_by FROM security_deposit  WHERE del=1 ORDER BY created_dt DESC LIMIT 0,1";
$result_last_created=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_created);
if(mysqli_num_rows($result_last_created)>0)
{
  $row_last_created=mysqli_fetch_array($result_last_created);
  $last_created_date=date("d-m-Y H:i",strtotime($row_last_created['created_dt']));
  $last_created_by=$row_last_created['created_by'];
  $last_report.= ' Last Added by <span style="color:#e44">'.ucfirst(strtolower($last_created_by)).'</span> on <span style="color:#e44">'.$last_created_date.'</span>';
}
    
/*$sql_last_update="SELECT updated_dt,updated_by FROM salary_advance WHERE del=1 ORDER BY updated_dt DESC LIMIT 0,1";
$result_last_update=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_last_update);
if(mysqli_num_rows($result_last_update)>0)
{
  $row_last_update=mysqli_fetch_array($result_last_update);
  $last_updated_date=date("d-m-Y H:i",strtotime($row_last_update['updated_dt']));
   $last_updated_by=$row_last_update['updated_by'];
   $last_report.= ' Last Updated by <span style="color:#e44">'.ucfirst(strtolower($last_updated_by)).'</span> on <span style="color:#e44">'.$last_updated_date.'</span>';

}*/
 ?>
  <div class="form-group " style=" text-align:right;padding-right:20px;">
     <?PHP echo $last_report ?>
</div>
  
 </div></div>     
                
</div></div>
    


                   <?PHP 
                       $row_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_id+1  FROM security_deposit WHERE del=1  ORDER BY receipt_id DESC LIMIT 0,1"));
                       $receipt_id=SECURITY_DEPOSIT.$row_request[0];

                   ?>
                  <div class="form-group ">
                      <label for="advance_no" class="control-label col-sm-2">Account Number </label>
                      <div class="col-sm-2"><input name="advance_no" type="text" class="form-control" id="advance_no" required readonly value="<?PHP  echo $receipt_id ?>" />
                      </div>
                  </div>

                       <div class="form-group "> <label for="staff_id" class="control-label col-sm-2">Staff ID  </label> <div class="col-sm-3"><select name="staff_id" id="staff_id" class="form-control" required>
                        <option value="">--Select Staff ID--</option>
                       <?PHP 
                       $current_date=date('Y-m-d');
                      $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>'$current_date') ORDER BY staff_name ASC, staff_initial ASC");
                    // $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date !='0000-00-00' AND releaving_date<'$current_date') ORDER BY releaving_date DESC");
                       $cmonth=date('Y-m').'-01';
                       $surity_list='';
                      while(($row_section=mysqli_fetch_array($result_sub))!=false)
                      {
                         $s_id=$row_section['id'];
            			$staff_id=$row_section['staff_id'];
            			$staff_title=$row_section['staff_title'];
            			$staff_name=$row_section['staff_name'];
            			$staff_initial=$row_section['staff_initial'];
            			$staff_name=stripslashes(trim($staff_name.' '.$staff_initial));


                         if( mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_id   FROM security_deposit WHERE del=1 AND staff_id='$s_id' AND a_close_month>='$cmonth'"))<1)
                         echo '<option value="'.$s_id.'" >'.$staff_name.' | '.$staff_id.'</option>';
                         else
                         echo '<option value="'.$s_id.'" disabled>'.$staff_name.' | '.$staff_id.' **</option>';

                         if( mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT receipt_id   FROM security_deposit WHERE del=1 AND (surity='$s_id' OR surity LIKE '$s_id,%' OR surity LIKE '%,$s_id' OR surity LIKE '%,$s_id,%') AND a_close_month>='$cmonth'"))<2)
                         $surity_list.='<option value="'.$s_id.'" >'.$staff_name.' | '.$staff_id.'</option>';
                         else
                         $surity_list.='<option value="'.$s_id.'" disabled>'.$staff_name.' | '.$staff_id.' **</option>';

                      }

                       ?>
                  </select>  </div></div>

                       <div class="form-group ">
                        <label for="advance_type" class="control-label col-sm-2"> Type  </label>
                        <div class="col-sm-3"> <select name="advance_type" id="advance_type" class="form-control" required>
                        
                        <?PHP 
                        $sql_section='SELECT * FROM  edu_setup_tb WHERE category="Salary Advance" AND id=370 AND del=1 ORDER BY category_order ASC';
                        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                        while(($row_section=mysqli_fetch_array($result_section))!=false)
                        {
                               $s_id=$row_section['id'];
                               $category_name=$row_section['category_name'];
                               $category_name=stripslashes($category_name);
                               echo "<option value='$s_id' > ".htmlentities($category_name,ENT_QUOTES)." </option>";
                        }
                        ?>
                       </select></div>
                        </div>
                     <div class="form-group ">
                      <label for="issued_month" class="control-label col-sm-2"> Joined Month </label>
                      <div class="col-sm-2"> <input name="issued_month" type="text" class="form-control month_picker calendar" id="issued_month"   maxlength="155" palceholder="mm-yyyy" required readonly />
                      </div>
                      </div>


                     <div class="form-group "> <label for="advance_amount" class="control-label col-sm-2">Security Amount </label>  <div class="col-sm-2"> <input name="advance_amount" type="text" class="form-control" id="advance_amount" required maxlength="11" placeholder="Enter Amount" onkeyup="validatenumber(this)" /></div> </div>

                     <div class="form-group ">
                      <label for="detection_from" class="control-label col-sm-2"> Deduction from </label>
                      <div class="col-sm-2"> <input name="detection_from" type="text" class="form-control month_picker calendar" id="detection_from"   maxlength="155" palceholder="mm-yyyy" required readonly onchange="callHoldMonth();" />
                      </div>
                      </div>

                   <div class="form-group ">
                    <label for="no_of_month" class="control-label col-sm-2"> Deduction </label>
                    <div class="col-sm-2">
                     <div class="input-group m-bot15">
                    <input name="no_of_month" type="text" class="form-control dtime" id="no_of_month"   maxlength="155"  required onkeyup="validatenumber(this); callHoldMonth();"/>
                     <span class="input-group-addon"> Months </span>
                    </div>
                    </div>
                    </div>


                    <div class="form-group "> <label for="hmonth_list" class="control-label col-sm-2">
                    Hold Month  </label> <div class="col-sm-3" id="hold_span"><select name="hmonth_list[]" id="hmonth_list" class="form-control" multiple onchange="callHoldMonth()" >

                    </select>  </div></div>


                    <div class="form-group "style="display:none;"> <label for="surity_list" class="control-label col-sm-2">Surity Staff  </label> <div class="col-sm-3"><select name="surity_list[]" id="surity_list" class="form-control" multiple >
                    <?PHP 
                      echo  $surity_list;
                    ?>
                    </select>  </div></div>


                    <div class="form-group ">
                     <label for="advance_document" class="control-label col-sm-2"> Documents </label>
                     <div class="col-sm-3"><input name="advance_document" type="file" class="form-control" id="advance_document"   />
                     </div>
                     <div class="col-sm-3">
                          Supported files: pdf, jpg, png, gif. Size should be less than 10 MB.
                     </div>
                     </div>


                    <div class="form-group ">
                    <label for="approved_by" class="control-label col-sm-2">Approved By </label>
                    <div class="col-sm-3"> <input name="approved_by" type="text" class="form-control" id="approved_by" placeholder="Principal/Accounts Manager" required  />
                    </div>
                    </div>


			    <div class="form-group"  id="f_status">
                   <div class="col-sm-offset-2 col-sm-10">
                     <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                     <button class="btn btn-default" type="reset">Reset</button>
				 <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111);?>" />
                   </div>
                   </div>

                                  </form>
                              </div>
						  <?PHP    echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>


   <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['drop_down']; ?>
   <script>
function callHoldMonth()
{
     var detection_from=$("#detection_from").val();
     var no_of_month=$("#no_of_month").val();
     var hmonth_list=$("#hmonth_list").val();
     var mlist='';
     if(no_of_month && no_of_month>0 && detection_from)
     {
          if(hmonth_list)
          no_of_month=parseInt(no_of_month)+parseInt(hmonth_list.length);
          var dtlist=detection_from.split('-');
          var m=(dtlist[0]-1),y=dtlist[1];
          var dt = new Date(y,m,1);
          if(m<9)
          mlist='<option value="'+y+'-0'+(m+1)+'-01">0'+(m+1)+'-'+y+'</option>';
          else
          mlist='<option value="'+y+'-'+(m+1)+'-01">'+(m+1)+'-'+y+'</option>';

          for(var i=1;i<no_of_month;i++)
          {
               dt = addMonths(dt, 1);
               var m=dt.getMonth(),y=dt.getFullYear();
               if(m<9)
               mlist+='<option value="'+y+'-0'+(m+1)+'-01">0'+(m+1)+'-'+y+'</option>';
               else
               mlist+='<option value="'+y+'-'+(m+1)+'-01">'+(m+1)+'-'+y+'</option>';
          }

     }
     $("#hold_span").html('<select name="hmonth_list[]" id="hmonth_list" class="form-control" multiple onchange="callHoldMonth()"  >'+mlist+'</select>');
     $("#hmonth_list").val(hmonth_list);
     $('#hmonth_list').multipleSelect({});
}


function addMonths (date, count) {
  if (date && count) {
    var m, d = (date = new Date(+date)).getDate()

    date.setMonth(date.getMonth() + count, 1)
    m = date.getMonth()
    date.setDate(d)
    if (date.getMonth() !== m) date.setDate(0)
  }
  return date
}


	$('#surity_list').multipleSelect({ selectAll:false,
          onClick: function () {
          var tmp=$("#surity_list").multipleSelect("getSelects");
          if(tmp.length>2)
          $("#surity_list").multipleSelect("setSelects", [tmp[0], tmp[1]]);
        }
   });
$('#hmonth_list').multipleSelect({});


   $('.month_picker').datepicker({
    format: "mm-yyyy",
    minViewMode: 1
});
</script>
  </body>
</html>
