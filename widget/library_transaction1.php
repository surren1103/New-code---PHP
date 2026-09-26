<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
ini_set('max_execution_time', 0); 
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Issue')
  {
  $book_id=$_POST['accession_no'];
  $student_id=$_POST['student_id'];
  $check_out_date=$_POST['check_out_date'];
  $due_date=$_POST['due_date'];
  if($book_id && $student_id)
  {
  $book_id=addslashes($book_id);
  $student_id=strtoupper(addslashes($student_id));
  if($check_out_date!='')
  $check_out_date=date('Y-m-d',strtotime($check_out_date));
  if($due_date!='')
  $due_date=date('Y-m-d',strtotime($due_date));
  
   $sql_check=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  library_transaction_tb WHERE book_id='$book_id' AND (check_in_date='0000-00-00' OR check_in_date='') AND del=1"));
 
 
 if($sql_check==0)
 {
  $insert_query="INSERT INTO library_transaction_tb (register_no, book_id, check_out_date, due_date,  created_dt, created_ip, created_by) VALUES ('$student_id', '$book_id', '$check_out_date', '$due_date', '$a_user_dt', '$a_user_ip', '$a_username')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $insert_query);
  if($result)
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Issued','Successful',$student_id.' | '.$book_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report ='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Issued...</div>';
  }
 }
 else
 {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Issued','Unsuccessful','Already Issued'.$book_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
    $report = '<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Book ID Already Issued ....</div>';
 }
  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Issued','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report = '<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Check Book ID and Student/Staff ID....</div>';
  }
  }
  else if($_POST['Submit']=='Return')
  {
  $trans_id=$_POST['trans_id'];
  $return_date=$_POST['return_date'];
  $return_damage=$_POST['return_damage'];
  if($trans_id  && $return_date )
  {
  $trans_id=addslashes($trans_id);
  $return_damage=addslashes($return_damage);
  if($return_date!='')
  $return_date=date('Y-m-d',strtotime($return_date));

  $sql_update='
  UPDATE  library_transaction_tb SET
  check_in_date="'.$return_date.'",
  is_damage="'.$return_damage.'",
  updated_dt="'.$a_user_dt.'",
  updated_ip="'.$a_user_ip.'",
  updated_by="'.$a_username.'"
  WHERE id="'.$trans_id.'"';

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);

  if($result)
  {
   if($return_damage==1){
       $sql_lib=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT book_id FROM  library_transaction_tb WHERE id='$trans_id' AND del=1"));
       $bk_id=$sql_lib[0];
       if($bk_id){
       mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE  book_tb SET 
                      is_damage="'.$return_damage.'",
                      updated_dt="'.$a_user_dt.'",
                      updated_ip="'.$a_user_ip.'",
                      updated_by="'.$a_username.'"
                      WHERE accession_no="'.$bk_id.'"');
       }
   }
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Return','Successful',$tid,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);

  $report = '<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Returned...</div>';



  }
  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Return','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);

  	$report ='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Check Book ID....</div>';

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



$resource_transfer_array=array();
$sql_section='SELECT * FROM  book_category_tb WHERE category="Transfer"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$s_id=$row_section['id'];
$category_name=$row_section['category_name'];
$category_name=stripslashes($category_name);
$resource_transfer_array[$s_id]=stripslashes($category_name);
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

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
<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" onSubmit="if(b_trans.value=='')return false; return validate_form(this);">

   <input name="s_available" type="hidden" class="input" id="s_available" size="10" />
   <input name="b_trans" type="hidden" class="input" id="b_trans" size="10" />
   	<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />


    <div class="row"><div class="col-sm-4 student_container">
  <section class="panel">
  <header class="panel-heading">
  Student / Staff <button name="clrbtn" type="button" class="btn btn-xs btn-info" onclick='callClearTrans()'> Clear </button>
  </header>
    <div class="col-sm-12">
  <div class="form">
   <div class="form-group ">
  <label  for="student_id" class="control-label col-sm-3">Student/Staff ID<span class="text-danger">*</span>
  </label>
  <div class="col-sm-5">
    <input name='student_id' type='text' class='form-control input1 startext' id='student_id' size='20' maxlength='155' required autofocus autocomplete="off" onkeypress="RegBarcheck(event,this.id);" />
  </div>
  <div class="col-sm-2">
    <button name="searchbtn" type="button" class="btn btn-primary" onclick='call_student_details()'> Go </button>
  </div>
  </div>
  <div id="student_profile_details">

  </div>
  </div>
  </div>
  </section>
  </div>

  <div class="col-sm-4 student_container">
<section class="panel">
<header class="panel-heading">
Resources
</header>
  <div class="col-sm-12">
<div class="form">
<div id="book_aid_details">

</div>
<div id="book_transfer_details">
<?PHP   echo $report ?>

</div>
</div>
</div>
</section>
</div>


    <div class="col-sm-4 no-padding">

      <?PHP
    $sql_lib="SELECT * FROM  library_transaction_tb WHERE del=1 ORDER BY id DESC";
    $result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
    $rows_lib=mysqli_fetch_array($result_lib);
    $la_register_no=$rows_lib['register_no'];
    $la_book_id=$rows_lib['book_id'];
    if(!$la_register_no)$la_register_no='-';
    if(!$la_book_id)$la_book_id='-';
    	?>
      <div class="col-sm-12">
      <section class="panel">
      <header class="panel-heading">
      Last Issue
      </header>
      <div class="panel-body">
        <div class="col-sm-12">
      <div class="form">
        <div class="form-group ">
        <label class="control-label col-sm-2">S.ID</label>
        <div class="col-sm-8"><?PHP echo $la_register_no; ?></div>
        </div>
        <div class="form-group ">
        <label class="control-label col-sm-2">B.ID</label>
        <div class="col-sm-8"><?PHP echo $la_book_id; ?></div>
        </div>
      </div>
      </div>
    </div>
      </section>
      </div>

      <?PHP
      $sql_lib="SELECT * FROM  library_transaction_tb WHERE del=1 AND check_in_date!='0000-00-00' ORDER BY updated_dt DESC LIMIT 0,20000";
      $result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
      $rows_lib=mysqli_fetch_array($result_lib);
      $la_register_no=$rows_lib['register_no'];
      $la_book_id=$rows_lib['book_id'];
      if(!$la_register_no)$la_register_no='-';
      if(!$la_book_id)$la_book_id='-';
      ?>
        <div class="col-sm-12">
        <section class="panel">
        <header class="panel-heading">
        Last Return
        </header>

        <div class="panel-body">
          <div class="col-sm-12">
        <div class="form">
          <div class="form-group ">
          <label class="control-label col-sm-2">S.ID</label>
          <div class="col-sm-8"><?PHP echo $la_register_no; ?></div>
          </div>
          <div class="form-group ">
          <label class="control-label col-sm-2">B.ID</label>
          <div class="col-sm-8"><?PHP echo $la_book_id; ?></div>
          </div>
        </div>
        </div>
        </div>
        </section>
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
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker']; ?>
      <script>
      function callClearTrans(){
         $("#student_id").val('');
         call_student_details();
         $( "#student_id" ).focus();
      }
      function call_student_details()
      {
        var student_id=document.getElementById('student_id').value;
         $('#book_transfer_details').html('');
         $('#book_aid_details').html('');
         $('#student_profile_details').html('');

        if(student_id!='')
        {
         $('#student_profile_details').html('<img src="img/loading.gif" width="20" /> Loading...');
        $.ajax({
        type:"GET",
        url:"transaction_more1.php?student_id="+student_id+"&flag=1",
        cache:false,
        success:function(rsponse)
          {
    	      var array_return = rsponse.split( "^^^^^" );
            $('#student_profile_details').html(array_return[0]);
            $('#book_aid_details').html(array_return[1]);
            if(array_return[1])
            {
              $('#book_id').on('change', function() { call_book_details(); });  
              $( "#book_id" ).focus();
            }
        	  
          }
        });
        }
      }

      function call_book_details()
      {var book_id=document.getElementById('book_id').value;
      var member_type=document.getElementById('member_type').value;
      var student_id=document.getElementById('student_id').value;
         $('#book_transfer_details').html('');

        if(student_id!='' && book_id!='')
        {
         $('#book_transfer_details').html('<img src="img/loading.gif" width="20" /> Loading...');
        $.ajax({
        type:"GET",
        url:"transaction_more1.php?student_id="+student_id+"&book_id="+book_id+"&member_type="+member_type+"&flag=2",
        cache:false,
        success:function(rsponse)
          {
    	      var array_return = rsponse.split( "^^^^^" );
            $('#book_transfer_details').html(array_return[0]);
            if(array_return[1]=='Issue')
            setDatepicker("#check_out_date","#due_date");
            else if(array_return[1]=='Return')
            {
            $( "#return_date" ).datepicker( "remove" );
            $( "#return_date" ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0});
            }
          }
        });
        }
      }

      $(document).ready(function (){
      $('#student_id').on('change', function() { call_student_details(); });
      });


      function setDatepicker(frange,trange)
      {

      $( frange ).datepicker( "remove" );
      $( trange ).datepicker( "remove" );

      var frval=$(frange).val();
      var trval=$(trange).val();
      if(trval)
      {
      $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
      endDate: "'"+trval+"'" });
      }
      else{
        $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
      }
      if(frval)
      {
      $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
      startDate: "'"+frval+"'"  });
      }
      else {
        $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
      }


      $(frange+", "+trange).change(function(){
      var frval=$(frange).val();
      var trval=$(trange).val();
      if(trval)
      {
      $( frange ).datepicker( "remove" );
      $(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
      endDate: "'"+trval+"'" });
      }
      if(frval)
      {
      $( trange ).datepicker( "remove" );
      $(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
      startDate: "'"+frval+"'"  });
      }
      });

      }

var s_pressed = false;
     var s_chars = [];
     function RegBarcheck(eventForTextBox,idForTextBox) {
     s_chars.push(String.fromCharCode(eventForTextBox.which));
     if (s_pressed == false) {
     setTimeout(function() {
     if (s_chars.length >= 5) {  var barcode = s_chars.join("");
     document.getElementById(idForTextBox).value = barcode;
     }
     else {  document.getElementById(idForTextBox).value =""; }
     s_chars = [];
     s_pressed = false;
     }, 500);
     }
     s_pressed = true;
     }

     var b_pressed = false;
     var b_chars = [];
     function BookBarcheck(eventForTextBox,idForTextBox) {
     b_chars.push(String.fromCharCode(eventForTextBox.which));
     if (b_pressed == false) {
     setTimeout(function() {
     if (b_chars.length >= 5) {  var barcode = b_chars.join("");
     document.getElementById(idForTextBox).value = barcode;
     }
     else {  document.getElementById(idForTextBox).value =""; }
     b_chars = [];
     b_pressed = false;
     }, 500);
     }
     b_pressed = true;
     }

      </script>
  </body>
</html>
