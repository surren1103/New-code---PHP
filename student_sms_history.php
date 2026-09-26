<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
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



    <div class="col-sm-3">
      <?PHP
        $from_date_ref=$_POST['from_date'];
        $to_date_ref=$_POST['to_date'];
        $roll_no_ref=$_POST['roll_no'];
        $user_by_ref=$_POST['user_by'];
        if($_SERVER['REQUEST_METHOD']!="POST")
        $from_date_ref=date('d-m-Y');
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
      <div class="col-sm-12">
      <div class="form">

      <div class="form-group ">
        <label  class="control-label col-sm-3">
        Mobile No
        </label>
        <div class="col-sm-8">
          <input name="roll_no" type="text" class="form-control" id="roll_no"  value="<?PHP echo $roll_no_ref ?>" />
        </div>
        </div>
        
        <div class="form-group ">
        <label  class="control-label col-sm-3">
        User
        </label>
        <div class="col-sm-8">
          <select name="user_by" class="form-control" id="user_by"  ><option value="">--Select--</option>
          <?PHP
          $sql_section='SELECT DISTINCT A.created_by,B.member_name FROM sms_message_tb AS A INNER JOIN web_account_setup AS B ON A.created_by = B.member_id WHERE  A.del=1  ';
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          while(($row_section=mysqli_fetch_array($result_section))!=false)
          {
          $c_by=$row_section[0];
           $c_name=$row_section[1];
          if($c_by==$user_by_ref){
          ?>
          <option value="<?PHP echo $c_by ?>" selected><?PHP echo  $c_name ?></option>
          <?PHP }  else { ?>
          <option value="<?PHP echo $c_by ?>" ><?PHP echo  $c_name ?></option>
          
          <?PHP } } ?>
          </select>
        </div>
        </div>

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
      </div>
      </section>
    </div>
      <div class="col-sm-9" >


          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="panel-body">
          <div class="col-sm-12">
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
                 $user_by=$user_by_ref;
                $from_date=$from_date_ref;
                $to_date=$to_date_ref;
                $str_date_ref='';
               if($from_date!='')
               {
               $from_date=date('Y-m-d',strtotime($from_date));
               $str_date_ref=" AND date(	created_dt )>='$from_date' ";
               }
               if($to_date!='')
               {
               $to_date=date('Y-m-d',strtotime($to_date));
               $str_date_ref.="  AND date(	created_dt )<='$to_date' AND";
               }
               $roll_no_str='';
               if($roll_no_ref!='')
               {
                 $roll_no_list=explode(',',$roll_no_ref);
                 foreach($roll_no_list as $rno)
                 {
                   $rno=trim($rno);
                   if($rno)
                   $roll_no_str.=" mobile_no LIKE '%$rno%' OR";
                 }
                 if($roll_no_str)
                 $roll_no_str=" AND (".substr($roll_no_str,0,-3).")";
               }

            if($user_by!='')
               {
                 $str_user_by="  AND created_by = '$user_by' ";
               }

               $s_no=1;
               $sql_fee="SELECT * FROM 	sms_message_tb  where del=1 AND mobile_no !='' $str_date_ref $roll_no_str  $str_user_by ORDER BY id ASC" ; 
               //echo $sql_fee;
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr   bgcolor="#CCCCCC">
               		 <th width="10%"   >S.No.</th>
               		 <th width="15%"  >Date</th>
                   <th width="30%"   >Purpose</th>
               		 <th width="15%"  >Mobile Number</th>
               		 <th width="15%"  >Message Count</th>
               		 <th width="15%"  >Sample Message</th>
               		 <th width="15%"  >User</th>
                   </tr></thead>
               		';
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {

                  $message_count=0;
                  $sms_message=$row_fee['message_type'];
                  $mobile_number=$row_fee['mobile_no'];
                  $sample_message=$row_fee['sample_message'];
                  $c_by=$row_fee['created_by'];
                  $c_dt=$row_fee['created_dt'];
                  $c_dt=date('d-m-Y H:i',strtotime($c_dt));
                  $mobile_no='';
                  if($c_by=='')
                  {
                  $c_by="-";
                  }
                  else
                  {
                     $sql_user="SELECT member_name FROM web_account_setup  where del=1 AND member_id ='$c_by' " ; 
                     $result_user=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_user);
                     $row_user=mysqli_fetch_array($result_user);
                      $c_user_name=$row_user['member_name'];
                      
                  }
                  
                  if($mobile_number!='')
                  {
                  $mobile_number_temp=explode(',',$mobile_number);
                  for($i=0;$i<sizeof($mobile_number_temp);$i++)
                  {
                  if(trim($mobile_number_temp[$i])!='')
                  {
                  $message_count++;
                  $mobile_no.=$mobile_number_temp[$i].', ';
                  }
                  }
                  if($message_count!=0)
                  {
                  echo "<tr >
                  <td height='30' valign='top'>".$s_no."</td>
                  <td valign='top'>".$c_dt."</td>
                  <td valign='top'>".$sms_message."</td>
                  <td valign='top'>".substr($mobile_no,0,-2)."</td>
                  <td valign='top'>".$message_count."</td>
                  <td valign='top'>".nl2br($sample_message)."</td>
                  <td valign='top'>".$c_user_name."</td>
                  </tr>";
                  $s_no++;
                  }
                  }


                  }
               echo '</table>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }



               } ?>
            </div>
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
