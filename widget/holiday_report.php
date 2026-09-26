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



      <div class="col-sm-12" >
        <?PHP
          $from_date_ref=$_POST['from_date'];
          $to_date_ref=$_POST['to_date'];
          $category_ref=$_POST['category'];
          $letter_date_ref=$_POST['letter_date'];
          if($_SERVER['REQUEST_METHOD']!="POST")
          {
            $from_date_ref=$to_date_ref=date('d-m-Y');
          }
        ?>

          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">

            <header class="panel-heading">
            Filter
            </header>
          <div class="panel-body">
          <div class="form">
            <div class="form-group ">
            <label  class="control-label col-sm-1">
            Request Date
            </label>
            <div class="col-sm-2" style="width:12%;">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" required />
            </div>

            <div class="col-sm-2" style="width:12%;">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date" required/>
            </div>
            
        <label  class="control-label col-sm-1">
        Category
        </label>
        <div class="col-sm-2">
          <select name="category" id="category" class="form-control"  >
  				 <?PHP

          $sql_student="SELECT id, event_name FROM  basic_cal_event WHERE  del=1 AND event_option='Holiday'  ORDER BY event_name ASC ";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          $category_type_list=array();
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];
          $class_course_ref=stripslashes($class_course_ref);
        
                if($class_course_ref==$category_ref){
                 echo  '<option value="'.$class_course_ref.'" selected>'.$class_course_ref.'</option>';
               
                }
                else 
                {
                 echo  '<option value="'.$class_course_ref.'" >'.$class_course_ref.'</option>';
               
                }
                } ?>
          
          	   </select>

        
      </div>
            <label  class="control-label col-sm-1">
            Letter Date
            </label>
            
            <div class="col-sm-1" style="width:12%;">
              <input name="letter_date" id="letter_date" type="text" class="form-control calendar"   value="<?PHP echo $letter_date_ref ?>" placeholder="Letter Date" required/>
            </div>

            <div class="col-sm-2"> <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />    &nbsp; &nbsp; &nbsp;  &nbsp; &nbsp; &nbsp; <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','0','')" />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            </div>
            <?PHP

             
             $from_date=date('d-M-Y',strtotime($from_date_ref));
             $to_date=date('d-M-Y',strtotime($to_date_ref));
             $str_date_ref='';
             $str_label_ref='';
            if($from_date!='')
            {
            $str_label_ref=$from_date;
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date( academic_date )>='$from_date' ";
            }
            if($to_date!='')
            {
            if($str_label_ref && $str_label_ref!=$to_date)
            $str_label_ref.=' to '.$to_date;
            else
            $str_label_ref=$to_date;

            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date( academic_date )<='$to_date' ";
            }

             if( $str_date_ref )
             {

                $att_header=array();
                $att_header[0]='<font style="font-family: bookman antique;font-size: 16;">New Joining Faculty</br>Salary Note</font>';
              //  $att_header[1]=$str_label_ref;
                callPrintHeader($att_header,'');
/////$date_gg= $att_header[1];
                

               echo '


             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <p><font style="float:right;font-family: bookman antique;font-size: 16;">Date: '.$letter_date_ref.'</font></p>
               <tr>
    	      <td nowrap="nowrap" valign="bottom" width="30%"></br>
    	      <p style="text-align: center;font-family: bookman antique;font-size: 18px;"><strong>List of Holidays</br>(Leave on '.$str_label_ref.')</strong></p></td>
    	    </tr> 
                
               
               
                   <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table sal_note_table-bordered" style="font-family: bookman antique;height: 50px;text-align: center;padding: 20px;"vertical-align:middle;">
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="10%" style="text-align: center;">#</th>
                   <th width="30%" style="text-align: center;">Date</th>
                   <th width="60%" style="text-align: center;">Holiday</th>
                   
                   </tr></thead> ';

              
               $counter=0;

               ///////////////////////////LEave Request////////////////////
               $sql_fee="SELECT * FROM 	academic_calender_tb  where del=1 AND academic_events='$category_ref' $str_date_ref ORDER BY academic_date ";
               
          //     echo $sql_fee;
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {

             //  $status_name_array=array('Pending','Approve','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee['id'];
               $academic_date=$row_fee['academic_date'];
               $leave_comments=$row_fee['comments'];
               $leave_comments=stripslashes($leave_comments);
               
if($academic_date!='' && $academic_date!='0000-00-00')
$academic_date=date('d-M-Y',strtotime($academic_date));
else
$academic_date='';




               


               if($from_date!='0000-00-00' && $from_date)
               $from_date=date('d-m-Y',strtotime($from_date));
               else
               $from_date='';
               if($to_date!='0000-00-00' && $to_date)
               $to_date=date('d-m-Y',strtotime($to_date));
               else
               $to_date='';
               if($from_date==$to_date)
               $to_date='';
               else
               $to_date=' - '.$to_date;

               

               echo  '
                <tr >
                <td valign="middle" style="text-align: center;vertical-align:middle;">'.(++$counter).'</td>
                <td height="45" nowrap valign="middle" style="text-align: center;vertical-align:middle;">'.$academic_date.'</td>
                <td height="45" nowrap valign="middle" style="text-align: center;vertical-align:middle;">'.$leave_comments.'</td>
                
                </tr>';
               }
             }

             ////////////////////////Permission REquest/////////////////////////
             
             

           ///////////////////////////Defaulters///////////////////////////////


           



             echo '</table><div></br>
             <table cellpadding="0" cellspacing="0" border="0" width="100%"  style="font-family: bookman antique;text-align: center;padding: 20px;height: 150px;">
             <tr>
    	      <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: center;"><strong>Prof.Dr.V.Sudhakar,MDS</strong></br><small>Principal</small></p></td>
    	      <td nowrap="nowrap" valign="bottom" >
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: center;"><strong>Dr.T.Ramesh</strong></br><small>Correspondent</small></p></td>
    	      <td nowrap="nowrap" valign="bottom">
    	      <p style="font-family: bookman antique;font-size: 15px;text-align: center;"><strong>Thirumathi V.Lakshmi</strong></br><small>Executive Trustee / Vice President</small></p></td>
    	      </tr>
    	      </table></div> ';
             
            
               ?>
            </div>
            </div>
            </div>
            <?PHP } ?>
            <div class="form-group ">
            <div class="col-sm-12">
            <div  class="text-center">
             <?PHP echo  $pagenation_details[0]; ?>
                       </div>
           </div>
</div>

          </div>
    </div>
          </section>
          </div></div>
        </div>



  </form>
   <?PHP echo $approve_content_data ?>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>
   setDatepicker("#from_date","#to_date","#letter_date");
function callApprove(appid)
{
 $("#approve_content_data").html($("#"+appid).val());
   $("#myModal2").modal("show");
}
function setDatepicker(frange,trange,lrange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );
$( lrange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
var lrval=$(lrange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
$(lrange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+lrval+"'" });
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
