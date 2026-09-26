<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE tc_approve_tb SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
      <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                         <div class="modal-dialog">
                             <div class="modal-content">
                                 <div class="modal-header">
                                     <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                     <h4 class="modal-title">Confirm</h4>
                                 </div>
                                 <div class="modal-body">

                                     Are you sure to delete...

                                 </div>
                                 <div class="modal-footer">
                                     <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
               <input type="hidden" id="confirm" name="confirm" value=""/>
                                     <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
                                 </div>
                             </div>
                         </div>
                     </div>


    <div class="col-sm-3">
      <?PHP
        $from_date_ref=$_POST['from_date'];
        $to_date_ref=$_POST['to_date'];
        if($_SERVER['REQUEST_METHOD']!="POST")
        $from_date_ref=date('d-m-Y');
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-3">
      From
      </label>
      <div class="col-sm-8">
        <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" />
      </div>
      </div>
      <div class="form-group ">
      <label  class="control-label col-sm-3">
      To
      </label>
      <div class="col-sm-8">
        <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />
      </div>
      </div>
      <div class="form-group ">
        <label  class="control-label col-sm-3">
        </label>
        <div class="col-sm-8"> <input type="submit" name="Submit" value="Search"   class="btn btn-danger"  />
        </div>
      </div>
      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" >


          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="row col-sm-12">
          <div class="form">
             <div class="form-group ">
               <div class="col-sm-12 padding-tb15">
               </div>
             </div>

             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP if($_SERVER['REQUEST_METHOD']=='POST')
               {

                $from_date=$from_date_ref;
                $to_date=$to_date_ref;

               if($from_date!='')
               {
               $from_date=date('Y-m-d',strtotime($from_date));
               $from_date_details=" AND date(approve_date )>='$from_date' ";
               }
               if($to_date!='')
               {
               $to_date=date('Y-m-d',strtotime($to_date));
               $to_date_details=" AND date(approve_date )<='$to_date' ";
               }

               if($from_date_details || $to_date_details)
               {


               $s_no=1;
               $sql_fee="SELECT * FROM tc_approve_tb  where  del=1 $from_date_details  $to_date_details ORDER BY id ASC" ;
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr   bgcolor="#CCCCCC">
               		 <th width="10%"   >S.No.</th>
                   <th width="20%"   >Date</th>
               		 <th width="50%"  >Roll No</th>
               		 <th width="20%"  >Delete</th>
                       </tr></thead>
               		';
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $aid=$row_fee['id'];
               $approve_date=$row_fee['approve_date'];
               $register_no=$row_fee['register_no'];

               if($approve_date!='0000-00-00' && $approve_date)
               $approve_date=date('d-m-Y',strtotime($approve_date));
               else
               $approve_date='';
               $register_no=str_replace(',', ', ',$register_no);


               echo  '
                <tr >
                <td height="35">'.$s_no.'</p></td>
                <td>'.$approve_date.'</td>
                <td>'.$register_no.'</td>
               	<td><a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$counter.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$aid.'\'"><i class="icon-trash " ></i> Delete</a> </td>  </tr>';
               $s_no++;
               }
               echo '</table>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }

               }

               } ?>
            </div>
            </div>
            </div>
                </div>
          </div>
          </section>
          </div></div>
        </div>


  </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>
   setDatepicker("#from_date","#to_date");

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

   </script>

  </body>
</html>
