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
  if($_POST['update']=='Confirm')
  {
  $att_status=$_POST['att_status']; 
  $rid=$_POST['rid'];
  $att_status=addslashes($att_status); 
  $rid=addslashes($rid); 
  if($rid && is_numeric($rid)){

 
  $sql_query='UPDATE tv_academic_event  SET 
  	e_status= "'.$att_status.'",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$rid.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  if($result)
  { 

  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref, 'Update', 'Successful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Update', 'Unsuccessful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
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
          $pstatus_ref=$_REQUEST['p_status'];
          $staffid_ref=$_REQUEST['a_staff'];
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
            Date
            </label>
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
            </div>
 
          <?PHP
           $c1=$c2=$c3=$c4='';
           if($status_ref=='2')
           $c3=' checked ';
           else if($status_ref=='1')
           $c2=' checked ';
           else
           $c1=' checked ';
           
           
           if($pstatus_ref=='1')
            $c4=' checked ';
           else
             $c4='  ';
          ?>
          <label  class="control-label col-sm-1">
          Status
          </label>
            <div class="col-sm-6">
              <label><input name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
              <label><input name="p_status" type="checkbox" id="p_status" <?PHP echo $c4 ?>  value="1" /> ShowAll</label>
           &nbsp; &nbsp; &nbsp; <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div></div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  event_date >='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND  event_date  <='$to_date' ";
            } 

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
                                           <button class="btn btn-danger" type="submit" value="Confirm" name="update" >Confirm</button>
                                       </div>
                                   </div>
                               </div>
                           </div>
             <div class="form-group ">
 <div class="col-sm-12">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
            $current_date=date('Y-m-d');
            if($pstatus_ref=='1'){
             $str_show_ref=" ";    
            }else{
              $str_show_ref="AND event_date >= '$current_date'";
            }
            
             $sql_section_region="SELECT id FROM tv_academic_event where del=1  AND e_status='$status_ref' $str_show_ref $str_date_ref ORDER BY event_date ASC";
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_status='.$status_ref.'&p_status='.$pstatus_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&';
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
                $sql_fee="SELECT * FROM tv_academic_event where del=1 AND e_status='$status_ref' $str_show_ref $str_date_ref ORDER BY event_date ASC LIMIT  $start , $limit";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr bgcolor="#CCCCCC">
               		 <th width="10%">E.ID</th>
               		 <th width="25%">Title</th>
                     <th width="25%">Department</th>
               		 <th width="15%">Time</th>
               		 <th width="15%">Status</th>
               		 <th width="10%"></th>
                   </tr></thead> ';
                   
                $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Type"  AND del!=0 ORDER BY category_order ASC');
                $event_type_list=array();
                while(($row_section=mysqli_fetch_array($sql_section))!=false)
                {
                $s_id=$row_section['id'];
                $category_name=$row_section['category_name']; 
                $event_type_list[$s_id]=stripslashes($category_name);
                } 
                $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY name ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                $dept_type_list=array();
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                $s_id=$row_section['id'];
                $category_name=$row_section['name'];
                $dept_type_list[$s_id]=stripslashes($category_name); 
                }  
                $sql_section='SELECT * FROM  t_client_master WHERE del=1  ORDER BY client_name ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
                $event_cat_list=array();
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {			
                $c_id=$row_section['id']; 
                $client_name=$row_section['client_name'];  
                $event_cat_list[$c_id]=stripslashes($client_name); 
                }  

                   
                   
               $job_category_array=array();
               $counter=0;
               $status_name_array=array('Pending','Approve','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee['id'];
               $event_id=$row_fee['event_id'];
               $event_date=$row_fee['event_date'];
               $e_title=$row_fee['title'];
               $e_from_date=$row_fee['from_date'];
               $e_to_date=$row_fee['to_date'];
               $e_category=$row_fee['e_category'];
               $e_type=$row_fee['e_type'];
               $e_department=explode(',',$row_fee['e_department']);
               $l_status=$row_fee['e_status']; 
               $e_title=stripslashes($e_title); 
                   $dept_str='';
                   foreach($e_department as $deptid){
                       if($dept_type_list[$deptid])
                       $dept_str.=$dept_type_list[$deptid].', ';
                   }
                   $dept_str=substr($dept_str,0,-2);
                   
         
               $date_str='';
               $current_date=date('Y-m-d');
               if($e_from_date!='0000-00-00 00:00:00' && $e_from_date) 
                 $date_str=date('d-m-y h:i a',strtotime($e_from_date));
               if($e_to_date!='0000-00-00 00:00:00' && $e_to_date) 
                 $date_str.=($date_str?' - ':'').date('d-m-y h:i a',strtotime($e_from_date)); 
               if($event_date && $event_date!='0000-00-00')
                   $event_date=date('d-m-Y',strtotime($event_date));
               else
                   $event_date='';

  
                $c1=$c2=$c3='';
                if($l_status=='2')
                $c3=' checked ';
                else if($l_status=='1')
                $c2=' checked ';
                else
                $c1=' checked ';

               $approve_html='<table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               <tr><td>Event ID</td><td>'.$event_id.'</td></tr>
               <tr><td>Title</td><td><strong>'.$e_title.'</strong><br>
                '.$event_cat_list[$e_category].' | '.$event_type_list[$e_type].' </td></tr>
               <tr><td>Department</td><td>'.$dept_str.'</td></tr>
               <tr><td>Date</td><td>'.$date_str.'</td></tr>
               <tr><td>Created Date</td><td>'.$event_date.'</td></tr> 
               <tr><td>Status</td><td>
               <label><input name="att_status" type="radio" id="att_status1" value="0" '.$c1.'/> Pending</label>
               <label><input name="att_status" type="radio" id="att_status2" value="1" '.$c2.'/> Approved</label>
               <label><input name="att_status" type="radio" id="att_status3" value="2" '.$c3.'/> Rejected</label>
               <input type="hidden" name="rid" value="'.$r_id.'" /> </td></tr> 
               </table> ';
               $approve_content_data.='
               <textarea id="approve_count_'.$counter.'" style="display:none;">'.htmlentities($approve_html, ENT_QUOTES).'</textarea>';


               echo  '
                <tr >
                <td height="35">'.$event_id.'</td>
                <td><strong>'.$e_title.'</strong><br>
                '.$event_cat_list[$e_category].' | '.$event_type_list[$e_type].' | Created at '.$event_date.'</td>
                <td>'.$dept_str.' </td>
               	<td>'.$date_str.'</td>
               	<td>'.$status_name_array[$l_status].'</td>
               	<td><button type="button" class="btn btn-sm btn-danger padding_8" title="Trash"    onClick="callApprove(\'approve_count_'.$counter.'\')"> Approve / Reject</button></td>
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
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT e_status, count(e_status) FROM tv_academic_event WHERE del=1 GROUP BY e_status order by e_status ASC");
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
