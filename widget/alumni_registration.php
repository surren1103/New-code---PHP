<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{

  $bs_post_data = print_r($_REQUEST, true);
  $bs_post_data =addslashes($bs_post_data);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



          <div class="form-group ">
              <div class="col-sm-12">
                <?PHP
                  $from_date_ref=$_REQUEST['from_date'];
                  $to_date_ref=$_REQUEST['to_date'];
                  $find_ref=$_REQUEST['find'];
                  $field_ref=$_REQUEST['field'];
                  if($from_date_ref=="")
                  {
                    $from_date_ref=date('d-m-Y');
                  }

                  $flist=array(
                    'alumni_name' => 'Name',
                    'alumni_email' => 'Email',
                    'alumni_mobile' => 'Mobile',
                    'alumni_address' => 'Address',
                    'alumni_course' => 'Course',
                    'alumni_yop' => 'YOP',
                    'alumni_pgd' => 'P.G Details',
                    'alumni_cp' => 'Clinical Practice',
                    'alumni_ws' => 'Current Working Status'
                  );
                ?>

           <table width="701" border="0" cellpadding="0" cellspacing="0">

             <tr>
             <td height="20" >
                          Find</td>
                 <td >  <input name="find" type="text"  class="form-control"  value="<?PHP echo $find_ref ?>"  id="find" size="30" style="width:150px;"/></td>
                 <td  >
                                <select name="field" class="form-control" id="field" style="width:100px;">
                                  <option value="">--Select--</option>
                          <?PHP

                              foreach($flist as $fid => $flabel)
                              {
                                  if($fid==$field_ref)
                                  echo '<option value="'.$fid.'" selected>'.$flabel.'</option>';
                                  else
                                  echo '<option value="'.$fid.'">'.$flabel.'</option>';
                              }

                            ?>
                                </select></td>
                      <td>
                        <input name="from_date" type="text" class="form-control " id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" style="width:100px;" /></td>
              <td>
                        <input name="to_date" type="text" class="form-control " id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date" style="width:100px;"/>
                 </td>

         <td>
                                <input type="hidden" name="searching" value="yes" />
                                <input name="search" type="submit" class="btn btn-info"  title="Click to Search" value="Search" />
                                 &nbsp; &nbsp;
                                <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('printingContainer','1','')" />

                               </td>
             </tr>
             </table>
              </div>
          </div>
 <?PHP
     $att_header=array();
     $att_header[0]='Alumni Registration';
     callPrintHeader($att_header,'');
 ?>




          				<div id="printingContainer">
          	<?PHP 

            $from_date=$from_date_ref;
            $to_date=$to_date_ref;
            $str_date_ref='';
           if($from_date!='')
           {
           $from_date=date('Y-m-d',strtotime($from_date));
           $str_date_ref="AND  date( created_dt )>='$from_date' ";
           }
           if($to_date!='')
           {
           $to_date=date('Y-m-d',strtotime($to_date));
           $str_date_ref.="AND   date( created_dt )<='$to_date' ";
           }
           if($find_ref && $field_ref)
           {
             $str_date_ref.=' AND '.$field_ref.' LIKE "%'.$find_ref.'%" ';
           }


          if($str_date_ref)
          {
          error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
          $host="localhost"; // Host name
          $username_db="apdchedu_webapp"; // mysqli username
          $password_db="Qw4)u[cdgTSE"; // mysqli password
          $db_name="apdchedu_webapp"; // Database name
          //Connect to server and select database.
          mysqli_connect("$host", "$username_db", "$password_db")or die("cannot connect to server");
          mysqli_select_db("$db_name")or die("cannot select DB");

          $query="SELECT * FROM alumni_tb  where  del =1  $str_date_ref ORDER BY created_dt DESC" ;
          $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);

          echo "
          <table width='500' border='0' cellpadding='0' cellspacing='0' class='table table-bordered' >
          <thead>
            <tr bgcolor='#F4F4F4'>
            <th  height='30'> #  </th>
            <th  > Name </th>
            <th  > Course </th>
            <th  > YOP </th>
            <th  > Mobile </th>
            <th  > Email </th>
            <th  > Address </th>
            <th  > P.G Details </th>
            <th  > Clinical Practice </th>
            <th  > Current Working Status </th>
            <th  > Date </th>
             </tr></thead><tbody>
             ";
          	$counter = 0;

          	while(($rows = mysqli_fetch_array($result)) != false)
          		{
          		$id = $rows['id'];
          		$alumni_name=$rows['alumni_name'];
          		$alumni_email=$rows['alumni_email'];
          		$alumni_mobile=$rows['alumni_mobile'];
          		$alumni_address=$rows['alumni_address'];
          		$alumni_course=$rows['alumni_course'];
          		$alumni_yop=$rows['alumni_yop'];
          		$alumni_pgd=$rows['alumni_pgd'];
          		$alumni_cp=$rows['alumni_cp'];
          		$alumni_ws=$rows['alumni_ws'];
          		$created_date=$rows['created_dt'];
          		$created_dt = date("d-m-Y",strtotime ($created_date));
              $counter++;

              $alumni_name=stripslashes($alumni_name);
              $alumni_email=stripslashes($alumni_email);
              $alumni_mobile=stripslashes($alumni_mobile);
              $alumni_address=stripslashes($alumni_address);
              $alumni_course=stripslashes($alumni_course);
              $alumni_yop=stripslashes($alumni_yop);
              $alumni_pd=stripslashes($alumni_pgd);
              $alumni_cp=stripslashes($alumni_cp);
              $alumni_ws=stripslashes($alumni_ws);

              echo "
                <tr>
                <td  height='30'> ".$counter."  </td>
                <td > ".$alumni_name." </td>
                <td > ".$alumni_course." </td>
                <td > ".$alumni_yop." </td>
                <td > ".$alumni_mobile." </td>
                <td > ".$alumni_email." </td>
                <td > ".$alumni_address." </td>
                <td > ".$alumni_pd." </td>
                <td > ".$alumni_cp." </td>
                <td > ".$alumni_ws." </td>
                <td > ".$created_dt." </td>
                 </tr>
                 ";

          }
          echo "</tbody></table>";
          }
          ?>

          	</div>



                                  </form>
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



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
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
