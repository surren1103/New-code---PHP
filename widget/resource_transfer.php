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

  if($_POST['Submit']=='Transfer')
  {
  $book_id=$_POST['accession_no'];
  $transfer_to=$_POST['transfer_to'];
  $tansfer_date=$_POST['tansfer_date'];
  if($book_id && $transfer_to)
  {
  $book_id=addslashes($book_id);
  $transfer_to=strtoupper(addslashes($transfer_to));
  if($tansfer_date!='')
  $tansfer_date=date('Y-m-d',strtotime($tansfer_date));

  $insert_query="INSERT INTO book_transfer (accession_no, transfer_to, transfer_date, created_dt, created_ip, created_by) VALUES ('$book_id', '$transfer_to', '$tansfer_date',  '$a_user_dt', '$a_user_ip', '$a_username')";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $insert_query);
  if($result)
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Transfer','Successful',$transfer_to.' | '.$book_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report ='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Transfered...</div>';
  }
  }
  else
  {
   ////////////Update Log///////////////
  $log_object=array($url_ref,'Issued','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report = '<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Check Book ID and Transfer ID....</div>';
  }
  }
  else if($_POST['Submit']=='Return')
  {
  $tid=$_POST['tid'];
  $receive_date=$_POST['receive_date'];
  if($tid  && $receive_date )
  {
  $tid=addslashes($tid);
  if($receive_date!='')
  $receive_date=date('Y-m-d',strtotime($receive_date));

  $sql_update='
  UPDATE  book_transfer SET
  receive_date="'.$receive_date.'",
  updated_dt="'.$a_user_dt.'",
  updated_ip="'.$a_user_ip.'",
  updated_by="'.$a_username.'"
  WHERE id="'.$tid.'"';

  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);

  if($result)
  {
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


    <div class="row"><div class="col-sm-8 student_container">
  <section class="panel">
  <header class="panel-heading">
  Receipt
  </header>
    <div class="col-sm-12">
  <div class="form">
   <div class="form-group ">
  <label  for="book_id" class="control-label col-sm-2">Book ID<span class="text-danger">*</span>
  </label>
  <div class="col-sm-3">
    <input name='book_id' type='text' class='form-control input1' id='book_id' size='20' maxlength='155' required/>
  </div>
  <div class="col-sm-3">
    <button name="searchbtn" type="button" class="btn btn-primary" onclick='call_book_details()'> Go </button>
  </div>
  </div>
  <div id="book_transfer_details">

  </div>



<?PHP   echo $report ?>

  </div>
  </div>
  </section>
  </div>

    <div class="col-sm-4 no-padding">

      <?PHP
    $sql_lib="SELECT * FROM  book_transfer WHERE del=1 ORDER BY id DESC";
    $result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
    $rows_lib=mysqli_fetch_array($result_lib);
    $la_transfer_to=$rows_lib['transfer_to'];
    $la_book_id=$rows_lib['accession_no'];
    if($la_transfer_to)$la_transfer_to=$resource_transfer_array[$la_transfer_to]; else $la_transfer_to='-';
    if(!$la_book_id)$la_book_id='-';
      ?>
      <div class="col-sm-12">
      <section class="panel">
      <header class="panel-heading">
      Last Issued
      </header>
      <div class="panel-body">
        <div class="col-sm-12">
      <div class="form">
        <div class="form-group ">
        <label class="control-label col-sm-2">Dept.</label>
        <div class="col-sm-8"><?PHP echo $la_transfer_to; ?></div>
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
    $sql_lib="SELECT * FROM  book_transfer WHERE del=1 AND receive_date!='0000-00-00' ORDER BY updated_dt DESC";
    $result_lib=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lib);
    $rows_lib=mysqli_fetch_array($result_lib);
    $la_transfer_to=$rows_lib['transfer_to'];
    $la_book_id=$rows_lib['accession_no'];
    if($la_transfer_to)$la_transfer_to=$resource_transfer_array[$la_transfer_to]; else $la_transfer_to='-';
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
          <label class="control-label col-sm-2">Dept.</label>
          <div class="col-sm-8"><?PHP echo $la_transfer_to; ?></div>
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
      function call_book_details()
      {
        var book_id=document.getElementById('book_id').value;
         $('#book_transfer_details').html('');
        if(book_id!='')
        {
         $('#book_transfer_details').html('<img src="img/loading.gif" width="20" /> Loading...');
        $.ajax({
        type:"GET",
        url:"resource_transfer_more.php?book_id="+book_id+"&flag=1",
        cache:false,
        success:function(rsponse)
          {
            $('#book_transfer_details').html(rsponse);
            $( ".calendar" ).datepicker( "remove" );
            $( ".calendar" ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0
            });
          }
        });
        }
      }
      $(document).ready(function (){
      $('#book_id').on('change', function() { call_book_details(); });
      });

      </script>
  </body>
</html>
