<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);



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




      <div class="col-sm-9" >
        <?PHP
          $from_date_ref=$_REQUEST['from_date'];
          $to_date_ref=$_REQUEST['to_date'];
          $status_ref=$_REQUEST['a_status'];
          $staffid_ref=$_REQUEST['a_student'];
          if($status_ref==="")
          {
            $status_ref='0';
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
              Search By
              </label>
              <div class="col-sm-3">
                <input name="a_student" type="text" class="form-control" id="a_student"  value="<?PHP echo $staffid_ref ?>" placeholder="Roll No" />
              </div>
            <label  class="control-label col-sm-1">
            Date
            </label>
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
            </div>

          </div>
          <div class="form-group ">
          <?PHP
           $c1=$c2=$c3='';
           if($status_ref=='2')
           $c3=' checked ';
           else if($status_ref=='1')
           $c2=' checked ';
           else
           $c1=' checked ';
          ?>
          <label  class="control-label col-sm-1">
          Status
          </label>
            <div class="col-sm-5">
              <label><input name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
           &nbsp; &nbsp; &nbsp; <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date(	A.application_date )>='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date(	A.application_date )<='$to_date' ";
            }
            if($staffid_ref)
            {
                 $id_str='';
                 $sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1 AND name LIKE '%".$staffid_ref."%' ";
                 $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
                 while(($row_subc=mysqli_fetch_array($result_subc))!=false)
                 { 
                   $id_str.='OR A.apply_for="'.$row_subc['id'].'"'; 
                 }
                 
              $str_date_ref.=' AND (B.register_no="'.$staffid_ref.'" '.$id_str.') ';
            }
             $hidden_print_container='';
             if( $status_ref>=0 )
             {
            ?>
            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                               <div class="modal-dialog">
                                   <div class="modal-content">
                                       <div class="modal-header">
                                           <button type="button" class="close" data-dismiss="modal" aria-hidden="true" onclick="approve_content_data.innerHTML='';">&times;</button>
                                           <h4 class="modal-title">Approve</h4>
                                       </div>
                                       <div class="modal-body" id="approve_content_data">

                                       </div>
                                       <div class="modal-footer">
                                           <button data-dismiss="modal" class="btn btn-default" type="button" onclick="approve_content_data.innerHTML='';">Close</button>
                                           <button class="btn btn-danger" type="button" value="Confirm" name="update" onClick="callApproveSubmit()" >Confirm</button>
                                       </div>
                                   </div>
                               </div>
                           </div>

               <div  class="col-sm-6">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
             $sql_section_region="SELECT A.id FROM certificate_receipt_tb AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt DESC";
		//	 echo  $sql_section_region;
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_status='.$status_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_student='.$staffid_ref.'&';
              $pagenation_details=call_pagenation($total_pages,$url,$page,$news_link_details,$limit);
              if($pagenation_details[1])
              $start=$pagenation_details[1];

            if(($start+$limit)>$total_pages)
            $current_count=$total_pages;
            else
            $current_count=($start+$limit);
            if($total_pages>0)
            echo 'Showing '.($start+1).' to '.($current_count).' of '.$total_pages.' entries';
            else
            echo 'Showing 0 to 0 of 0 entries';
                            ?>
            </ul>
                        </div>
             </div>

             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP


               $s_no=1;
                $sql_fee="SELECT A.id, A.application_no, A.student_id, A.application_date, A.apply_for,  A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.student_gender, B.course_id, B.academic_year, A.comments, A.created_dt, A.certificate_content, A.address_type, A.relation_type,A.apply_reason   FROM certificate_receipt_tb AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt DESC LIMIT  $start , $limit";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {

                 $sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1  ORDER BY c_order ASC";
                 $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
                 while(($row_subc=mysqli_fetch_array($result_subc))!=false)
                 {
                   $r_certificate_name=$row_subc['name'];
                   $r_id=$row_subc['id'];
                   $r_certificate_name=stripslashes($r_certificate_name);
                   $final_scat_array[$r_id]=$r_certificate_name;
                 }


               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" id="certificate_req" >
               		 <thead>
               		 <tr bgcolor="#CCCCCC">
               		 <th width="10%">R.ID</th>
               		 <th width="25%">Student</th>
               		 <th width="15%">Date</th>
                   <th width="25%">Request For</th>
               		 <th width="15%">Status</th>
               		 <th width="10%"></th>
               		 <th width="10%"></th>
                   </tr></thead> ';
               $job_category_array=array();
               $counter=0;
               $status_name_array=array('Pending','Approved','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee[0];
               $request_id=$row_fee[1];
               $st_id=$row_fee[2];
               $c_date=$row_fee[3];
               $c_apply_for=$row_fee[4];
               $c_status=$row_fee[5];
               $register_no=$row_fee[6];
               $student_name=$row_fee[7];
               $student_initial=$row_fee[8];
               $student_title=$row_fee[9];
               $student_gender=$row_fee[10];
               $course_id=$row_fee[11];
               $academic_year=$row_fee[12];
               $c_comments=$row_fee[13];
               $c_created_date=$row_fee[14];
               $certificate_content=$row_fee[15];
               $certificate_atype=$row_fee[16];
			   $relation_atype=$row_fee[17];
$apply_reason_temp=$row_fee[18];

               $c_comments=stripslashes($c_comments);
			   
			  /////////////photocopy/////////// 
			   $photo_str=explode(",", $apply_reason_temp);
			   $photocopy_name='';
	           for($i=0;$i<=sizeof($photo_str);$i++)
	             {
				 if($photo_str[$i]!="")
				 {
	                $sql_pc='SELECT id, category_name   FROM  master_setup WHERE del=1 AND id="'.$photo_str[$i].'" ORDER BY category_order ASC'; 
					$result_pc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pc);
                    while(($rows_pc=mysqli_fetch_array($result_pc))!=false)
	                  {
		          	 $cat_id=$rows_pc[0];
			         $cat_name.=$rows_pc[1].',';
			           }
					   $photocopy_name=" | ".$cat_name;
			       
				   }//if
			       }//for
////////////photocopy end/////
               if($student_title)$student_title.='. ';
               $student_name=trim(addslashes($student_title.' '.$student_initial.' '.$student_name));
               if($c_date!='0000-00-00' && $c_date)
               $c_date=date('Y-m-d',strtotime($c_date));
               else $c_date='';

               if($course_name_array[$course_id]=='' && $course_id)
               {
               $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name, course_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$course_id.'"'));
               $degree_name=$row_cat['degree_name'];
               $department_name=$row_cat['department_short_name'];
               $course_name=$row_cat['course_name'];
               if(trim($department_name))
               $department_name=' - '.$department_name;
               else
               $department_name='';
               $course_name_array[$course_id]=$degree_name.$department_name;

               }
               $degree_name=$course_name_array[$course_id];
                
                $a1=$a2=$a3='';
                if($certificate_atype==2) $a3=' checked ';
                else if($certificate_atype==1) $a2=' checked ';
                else $a1=' checked ';
                $address_type_str='
                  <label><input name="add_type" type="radio" id="add_type2" value="1" '.$a2.' /> Permanent </label>
                  <label><input name="add_type" type="radio" id="add_type3" value="2" '.$a3.' /> Communication </label>
                  <label><input name="add_type" type="radio" id="add_type1" value="0" '.$a1.' /> No Address</label>';

                $f1=$f2=$f3='';
                if($relation_atype==1) $f3=' checked ';
                else if($relation_atype==0) $f2=' checked ';
                else $f1=' checked ';
                $relation_type_str='
                  <label><input name="relation_type" type="radio" id="relation_type2" value="0" '.$f2.' /> Father </label>
                  <label><input name="relation_type" type="radio" id="relation_type3" value="1" '.$f3.' /> Mother </label>
                  <label><input name="relation_type" type="radio" id="relation_type1" value="2" '.$f1.' /> Guardian</label>';

                $app_status='';
                $submit_hidden='';
                $print_hidden=' style="display:none;" ';
                if($c_status=='2')
                {
                  $app_status='<label><input name="att_status" type="radio" id="att_status1" value="0"  /> Pending</label>
                  <label><input name="att_status" type="radio" id="att_status2" value="1" /> Approved & Print</label>
                  <label><input name="att_status" type="radio" id="att_status3" value="2" checked /> Rejected</label>';
                }
                else if($c_status=='1')
                {
                  $app_status='
                  <label><input name="att_status" type="radio" id="att_status2" value="1" checked/> Approved & Regenerate Print</label>
                  <label><input name="att_status" type="radio" id="att_status3" value="2"  /> Rejected</label>';
                  $submit_hidden=' style="display:none;" ';
                  $print_hidden='';
                }
                else
                {
                  $app_status='<label><input name="att_status" type="radio" id="att_status1" value="0" checked /> Pending</label>
                  <label><input name="att_status" type="radio" id="att_status2" value="1" /> Approved & Print</label>
                  <label><input name="att_status" type="radio" id="att_status3" value="2" /> Rejected</label>';
                }



               $approve_html='<table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               <tr><td>Request ID</td><td>CR'.$request_id.'</td></tr>
               <tr><td>Student</td><td><strong>'.$student_name.'</strong><br>
               '.$register_no.' | '.$degree_name.'  | '.$current_year.' </td></tr>
               <tr><td>R.Date</td><td>'.$c_date.'</td></tr>
               <tr><td>Certificate For</td><td>'.$final_scat_array[$c_apply_for].' '.$photocopy_name.'</td></tr>
			    <tr><td>Relation </td><td>'.$relation_type_str.'</td></tr>
               <tr><td>Address</td><td>'.$address_type_str.'</td></tr>
               <tr><td>Status</td><td>'.$app_status.'</td></tr>
               <tr><td>Comments</td><td><textarea name="l_comments" class="form-control" >'.$c_comments.'</textarea><input type="hidden" name="rid" id="rid" value="'.$r_id.'" /> </td></tr>
               </table> ';
               $approve_content_data.='
               <textarea id="approve_count_'.$counter.'" style="display:none;">'.htmlentities($approve_html, ENT_QUOTES).'</textarea>
               <textarea id="print_content_'.$r_id.'" style="display:none;">'.htmlentities(stripslashes($certificate_content), ENT_QUOTES).'</textarea>';

               echo  '
                <tr id="app_row_'.$r_id.'">
                <td height="35">CR'.$request_id.'</td>
                <td><strong>'.$student_name.'</strong><br>
                '.$register_no.' | '.$degree_name.' | '.$current_year.' </td>
                <td>'.$c_date.'</td>
               	<td>'.$final_scat_array[$c_apply_for].'</td>
               	<td>'.$status_name_array[$c_status].'</td>
               	<td><button type="button" class="btn btn-sm btn-danger padding_8 cbtn_'.$r_id.'" title="Approve" onClick="callApprove(\'approve_count_'.$counter.'\')" id="c_submit_'.$r_id.'" > Approve / Reject</button><button type="button" class="btn btn-sm btn-danger padding_8 cbtn_'.$r_id.'"  onClick="callClose(\''.$r_id.'\')" id="c_close_'.$r_id.'" style="display:none;"> Close</button></td>
                <td>
                <button type="button" class="btn btn-sm btn-info padding_8 cbtn_'.$r_id.'"  onClick="callPrint(\''.$r_id.'\')" id="c_print_'.$r_id.'" style="display:none;"> Print</button>
                <span class="text-danger" id="c_info_'.$r_id.'">'.(trim($certificate_content)?'<button type="button" class="btn btn-sm btn-info padding_8"  onClick="callPrint(\''.$r_id.'\')"  > Print</button>':'').'</span></td>
                </tr>';


               $counter++;
               }
               echo '</table>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }


               ?>
            </div>
            </div>
            </div>
            <?PHP }
            else { ?>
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


            <div class="col-sm-3">

              <section class="panel">
              <header class="panel-heading">
              Report
              </header>
              <div class="panel-body">
              <div class="col-sm-12">
              <div class="form">


              <div class="form-group" id="sResult_pane">

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                  <?PHP
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status, count(status) FROM certificate_receipt_tb WHERE del=1 GROUP BY status order by status ASC");
                   $status_array=array();
                   $total_req=0;
                   while(($row_report=mysqli_fetch_array($sql_report))!=false)
                   {
                     $status_id=$row_report[0];
                     $status_count=$row_report[1];
                     $status_array[$status_id]=$status_count;
                     $total_req+=$status_count;
                   }
                   echo '
                   <tr><td>Total</td><td>'.$total_req.'</td></tr>
                   <tr><td>Approve</td><td>'.($status_array[1]+0).'</td></tr>
                   <tr><td>Pending</td><td>'.($status_array[0]+0).'</td></tr>
                   <tr><td>Rejected</td><td>'.($status_array[2]+0).'</td></tr>';

                  ?>

              </table>
              </div>

              </div>
              </div>
              </div>
              </section>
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
function callApproveSubmit()
{
 var dataString = $("#signupForm").serialize();
 var req_id=$("#rid").val();
 $("#myModal2").modal("hide");
 $("#approve_content_data").html("");
 if(req_id){
 dataString=dataString+"&req_id="+req_id+"&flag=1";
 $('.cbtn_'+req_id).css('display','none');
 $('#c_info_'+req_id).html('Processing...');

 $.ajax({
   type: "POST",
   url: "certificate_approve_more.php",
   data: dataString,
   cache:false,
   async: false,
   success:function(responseText)
   {
   var obj = JSON.parse(responseText);
   if(obj[0]==1)
   {
      $('#c_info_'+req_id).html('');
      $('#c_close_'+req_id).css('display','block');
      if(obj[1]==1 && obj[2]!='')
      {
        $('#c_print_'+req_id).css('display','block');
        $('#print_content_'+req_id).html(obj[2]);
        callPrint(req_id);
      }
   }
   else {
     $('#c_submit_'+req_id).css('display','block');
     $('#c_info_'+req_id).html('try later...');
   }
   }
 });
 }
}
function callPrint(req_id)
{
  var content=document.getElementById('print_content_'+req_id).value;
  var pwin=window.open('','print_content',"scrollbars=yes");
  pwin.document.open();
  pwin.document.write('<html><link href="css/bonafide.css?v=<?PHP echo date('dmhi'); ?>'+req_id+'" rel="stylesheet" type="text/css" /> <body onload="window.print()">'+content+'</body></html>');
  pwin.document.close();
  setTimeout(function(){},10000);
}
function callClose(req_id)
{
$('#app_row_'+req_id).css("display","none");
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
