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
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" required />
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date" required/>
            </div>

            <div class="col-sm-5"> <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />    &nbsp; &nbsp; &nbsp;  &nbsp; &nbsp; &nbsp; <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','1','')" />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
             $str_label_ref='';
            if($from_date!='')
            {
            $str_label_ref=$from_date;
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date(	created_dt )>='$from_date' ";
            }
            if($to_date!='')
            {
            if($str_label_ref && $str_label_ref!=$to_date)
            $str_label_ref.=' to '.$to_date;
            else
            $str_label_ref=$to_date;

            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date(	created_dt )<='$to_date' ";
            }

             if( $str_date_ref )
             {

                $att_header=array();
                $att_header[0]='Leave/ Permission/<br>Defaulter Acknowledge';
                $att_header[1]=$str_label_ref;
                callPrintHeader($att_header,'1');

                ?>




             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP

               echo '
                   <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                   <thead>
                   <tr bgcolor="#CCCCCC">
                   <th width="5%">#</th>
                   <th width="10%">R.ID</th>
                   <th width="25%">Staff</th>
                   <th width="25%">Date & Request</th>
                   <th width="15%"></th>
                   <th width="10%"></th>
                   </tr></thead> ';

               $job_category_array=array();
               $counter=0;

               ///////////////////////////LEave Request////////////////////
               $sql_fee="SELECT * FROM 	att_leave_request  where del=1  $str_date_ref  ORDER BY created_dt ";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {

               $status_name_array=array('Pending','Approve','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee['id'];
               $request_id=$row_fee['request_id'];
               $st_id=$row_fee['staff_id'];
               $staff_img=$row_fee['staff_img'];
               $from_date=$row_fee['from_date'];
               $to_date=$row_fee['to_date'];
               $leave_for=$row_fee['leave_for'];
               $leave_stype=$row_fee['leave_type'];
               $l_comments=$row_fee['comments'];
               $l_status=$row_fee['status'];
               $l_created_dt=$row_fee['created_dt'];
               $l_comments=stripslashes($l_comments);
               $l_created_dt=date('d-m-y h:i a',strtotime($l_created_dt));

               $sql_search="SELECT staff_id, staff_name, staff_initial, staff_title, job_category FROM staff_profile_tb WHERE del=1 AND id='$st_id' ";
               $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
               $row_search=mysqli_fetch_array($result_search);
               $staff_id=$row_search[0];
               $staff_name=$row_search[1];
               $staff_initial=$row_search[2];
               $staff_title=$row_search[3];
               $job_category=$row_search[4];

               if($staff_title)$staff_title.='. ';
               $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
               $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$from_date' AND (A.to_date>='$from_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
               $job_designation=$row_cat[0];
               if($job_category_array[$job_category]=='' && $job_category)
               {
               $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));                                                                   $job_category=$row_cat['category_name'];
               $job_category_array[$job_category]=$job_category;
               }
               $job_category=$job_category_array[$job_category];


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

               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_leave_request_more WHERE del=1 AND request_id='$r_id' ");
               $number_of_days=0;
               $leave_date_string='';
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $req_date=$row_leave['req_date'];
                 $r_session=$row_leave['r_session'];
                 $r_cl_days=$row_leave['cl_days'];
                 $r_el_days=$row_leave['el_days'];
                 $r_od_days=$row_leave['od_days'];
                 $r_lop_days=$row_leave['lop_days'];
                 $leave_type='';
                 if($r_cl_days>0) $leave_type='CL';
                 else if($r_el_days>0) $leave_type='EL';
                 else if($r_od_days>0) $leave_type='OD';
                 else if($r_lop_days>0) $leave_type='LOP';
                 $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days;

                 $leave_date_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : ".$leave_type.", ";
               }

               echo  '
                <tr >
                <td>'.(++$counter).'</td>
                <td height="35" nowrap>Leave:  <strong>LR'.$request_id.'</strong><small><br>@'.$l_created_dt.'</small></td>
                <td><strong>'.$staff_name.'</strong><br>
                '.$staff_id.' | '.$job_designation.'<br>'.$job_category.'</td>
                <td><strong>'.$from_date.$to_date.' | '.$number_of_days.($number_of_days>1?' days':' day').'</strong> | '.$leave_stype.'<br>
                <small>'.substr($leave_date_string,0,-2).'</small></td>
               	<td> </td>
               	<td> </td>
                </tr>';
               }
             }

             ////////////////////////Permission REquest/////////////////////////
             $sql_fee="SELECT * FROM 	att_permission_request  where del=1  $str_date_ref  ORDER BY created_dt ASC ";
             $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
             if(mysqli_num_rows($result_fee)>0)
             {
             while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
             {
             $r_id=$row_fee['id'];
             $request_id=$row_fee['request_id'];
             $st_id=$row_fee['staff_id'];
             $staff_img=$row_fee['staff_img'];
             $l_from_date=$row_fee['from_date'];
             $l_to_date=$row_fee['to_date'];
             $l_p_type=$row_fee['p_type'];
             $l_comments=$row_fee['comments'];
             $l_status=$row_fee['status'];
             $l_created_dt=$row_fee['created_dt'];
             $l_created_dt=date('d-m-y h:i a',strtotime($l_created_dt));
             $l_comments=stripslashes($l_comments);
             $l_p_type=ucwords(stripslashes($l_p_type));

             $sql_search="SELECT staff_id, staff_name, staff_initial, staff_title, job_category FROM staff_profile_tb WHERE del=1 AND id='$st_id' ";
             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
             $row_search=mysqli_fetch_array($result_search);
             $staff_id=$row_search[0];
             $staff_name=$row_search[1];
             $staff_initial=$row_search[2];
             $staff_title=$row_search[3];
             $job_category=$row_search[4];

             if($staff_title)$staff_title.='. ';
             $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
             $from_date='';
             $current_date=date('Y-m-d');
             if($l_from_date!='0000-00-00 00:00:00' && $l_from_date)
             {
               $current_date=date('Y-m-d',strtotime($l_from_date));
               $from_date=date('d-m-Y',strtotime($l_from_date));
             }


             $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$current_date' AND (A.to_date>='$current_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
             $job_designation=$row_cat[0];
             if($job_category_array[$job_category]=='' && $job_category)
             {
             $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));                                                                   $job_category=$row_cat['category_name'];
             $job_category_array[$job_category]=$job_category;
             }
             $job_category=$job_category_array[$job_category];


             $leave_date_string='F: '.date('h:i a',strtotime($l_from_date)).'<br>T: '.date('h:i a',strtotime($l_to_date));





                 echo  '
                  <tr >
                  <td>'.(++$counter).'</td>
                  <td height="35" nowrap>Permission:  <strong>PR'.$request_id.'</strong><small>
                  <br>@'.$l_created_dt.'</small></td>
                  <td><strong>'.$staff_name.'</strong><br>
                  '.$staff_id.' | '.$job_designation.'<br>'.$job_category.'</td>
                  <td><strong>'.$from_date.' | '.$l_p_type.'</strong><br>
                  <small>'.$leave_date_string.'</small></td>
                 	<td> </td>
                 	<td> </td>
                  </tr>';

             }
           }

           ///////////////////////////Defaulters///////////////////////////////


           $sql_fee="SELECT * FROM 	att_defaulter  where del=1   $str_date_ref  ORDER BY created_dt ASC ";
           $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
           if(mysqli_num_rows($result_fee)>0)
           {

           while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
           {
           $r_id=$row_fee['id'];
           $request_id=$row_fee['request_id'];
           $st_id=$row_fee['staff_id'];
           $staff_img=$row_fee['staff_img'];
           $from_date=$row_fee['from_date'];
           $to_date=$row_fee['to_date'];
           $fsession=$row_fee['f_session'];
           $tsession=$row_fee['t_session'];
           $leave_for=$row_fee['leave_for'];
           $leave_opt=$row_fee['leave_type'];
           $leave_auth=$row_fee['leave_auth'];
           $leave_stype=$row_fee['leave_stype'];
           $l_comments=$row_fee['comments'];
           $l_status=$row_fee['status'];
           $l_created_dt=$row_fee['created_dt'];
           $l_created_dt=date('d-m-y h:i a',strtotime($l_created_dt));
           $l_comments=stripslashes($l_comments);
           if($leave_opt=='a')
           $day_ses_str='day';
           else
           $day_ses_str='session';

           $fsn=$tsn='';
           if($leave_for=='lessone')
           {
             if($fsession==$tsession && $fsession)
             $fsn=' ('.$fsession.')';
           }
           else
           {
             if($fsession=='AN') $fsn=' (AN)';
             if($esession=='FN') $asn=' (FN)';
           }

           $sql_search="SELECT staff_id, staff_name, staff_initial, staff_title, job_category,att_category FROM staff_profile_tb WHERE del=1 AND id='$st_id' ";
           $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
           $row_search=mysqli_fetch_array($result_search);
           $staff_id=$row_search[0];
           $staff_name=$row_search[1];
           $staff_initial=$row_search[2];
           $staff_title=$row_search[3];
           $job_category=$row_search[4];
           $att_category=$row_search[5];

           if($staff_title)$staff_title.='. ';
           $staff_name=trim(addslashes($staff_title.' '.$staff_initial.' '.$staff_name));
           $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  B.name FROM staff_designation_tb AS A INNER JOIN  staff_desg_master AS B ON A.designation=B.id WHERE A.del=1 AND A.is_academic=1 AND A.staff_id='$st_id'  AND A.from_date<='$from_date' AND (A.to_date>='$from_date' OR  A.to_date='0000-00-00') AND B.del=1 ORDER BY A.id ASC"));
           $job_designation=$row_cat[0];
           if($job_category_array[$job_category]=='' && $job_category)
           {
           $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
           $job_category=$row_cat['category_name'];
           $job_category_array[$job_category]=$job_category;
           }
           $job_category=$job_category_array[$job_category];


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


           $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM att_defaulter_more WHERE del=1 AND request_id='$r_id' ORDER BY req_date ASC");
           $number_of_days=0;
           $leave_date_table='<table class="table table-bordered" id="lop_opt">';
           $leave_date_string='';
           $refc=0;
           while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
           {
             $req_date=$row_leave['req_date'];
             $r_session=$row_leave['r_session'];
             $r_cl_days=$row_leave['cl_days'];
             $r_el_days=$row_leave['el_days'];
             $r_od_days=$row_leave['od_days'];
             $r_lop_days=$row_leave['lop_days'];
             $r_a_matt=$row_leave['a_matt'];
             $r_a_eatt=$row_leave['a_eatt'];
             $r_m_att=$row_leave['m_att'];
             $r_e_att=$row_leave['e_att'];
             $r_a_info=$row_leave['a_info'];
             $ref_id=$row_leave['id'];

             if($leave_opt=='a')
             {
             $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days;
             }
             else {
               $leave_type=$leave_opt;
               if($r_session=='fullday')
               $number_of_days+=2;
               else
               $number_of_days+=1;
             }




             $leave_date_string.=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'')." : (".strtoupper($r_a_matt).(($r_a_matt!=$r_a_eatt && strtoupper($r_a_eatt))? (strtoupper($r_a_matt)?" & ":"").strtoupper($r_a_eatt):"")."), ";

           }


           echo  '
            <tr >
            <td>'.(++$counter).'</td>
            <td height="35" nowrap>Defaulter:  <strong>DR'.$request_id.'</strong><small>
            <br>@'.$l_created_dt.'</small></td>
            <td><strong>'.$staff_name.'</strong><br>
            '.$staff_id.' | '.$job_designation.'<br>'.$job_category.'</td>
            <td><strong>'.$from_date.$fsn.$to_date.$asn.' | '.$number_of_days.($number_of_days>1?' '.$day_ses_str.'s':' '.$day_ses_str).'</strong>'.($leave_stype?' | '.$leave_stype:'').' | '.$leave_auth.'<br>
            <small>'.substr($leave_date_string,0,-2).'</small></td>
            <td> </td>
            <td> </td>
            </tr>';


           }
         }



             echo '</table>';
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
   setDatepicker("#from_date","#to_date");
function callApprove(appid)
{
 $("#approve_content_data").html($("#"+appid).val());
   $("#myModal2").modal("show");
}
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
