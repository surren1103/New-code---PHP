<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
define('CACHE_REFRESH','1');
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
          if($_SERVER['REQUEST_METHOD']=="POST")
          {
          $from_date_ref=$_POST['from_date'];
          $to_date_ref=$_POST['to_date'];
          $a_request_ref=$_POST['a_request'];
          $a_status_ref=$_POST['a_status'];
		      $staffid_ref=$_POST['a_staff'];
          }
          else
          {
            $from_date_ref=$to_date_ref=date('d-m-Y H:i');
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
            <?PHP
               $c1=$c2=$c3='';
               if(sizeof($a_request_ref)==0)
               $a_request_ref=array('home','out');
               $search_label='';
               if(in_array('home',$a_request_ref)==true){ $c1=' checked '; $search_label='Home, '; }
               if(in_array('out',$a_request_ref)==true){ $c2=' checked '; $search_label.='Out, '; }
              
               if($search_label)
               $search_label=substr($search_label,0,-2);
            ?>
  <label  class="control-label col-sm-1">
              Student</label>
              <div class="col-sm-3">
                <input name="a_staff" type="text" class="form-control" id="a_staff"  value="<?PHP echo $staffid_ref ?>" placeholder="Student ID" />
              </div>
          
              </div>
			  <div class="form-group ">  <label  class="control-label col-sm-1">
            Request
            </label>
            <div class="col-sm-5">
              <label><input name="a_request[]" type="checkbox" id="a_request1" <?PHP echo $c1 ?>  value="home" /> Home</label>
              <label><input name="a_request[]" type="checkbox" id="a_request2" <?PHP echo $c2 ?>  value="out" /> Out</label>
            
              </div></div>
<div class="form-group ">
            <label  class="control-label col-sm-1">
             Date
            </label>
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" required  style="width: 150px;"/>
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date" required style="width: 150px;"/>
            </div>


            </div>

            <?PHP
               $c1=$c2=$c3='';
               if(sizeof($a_status_ref)==0)
               $a_status_ref=array('p','1','2');
               $status_search_string='';
               if(in_array('p',$a_status_ref)==true){
                    $c1=' checked ';
                    $status_search_string=' status="0" OR';
               }
               if(in_array('1',$a_status_ref)==true){
                    $c2=' checked ';
                    $status_search_string.=' status="1" OR';
               }
               if(in_array('2',$a_status_ref)==true){
                    $c3=' checked ';
                    $status_search_string.=' status="2" OR';
               }
               if($status_search_string)
               $status_search_string=' AND ('.substr($status_search_string,0,-2).')';


                            $from_date=$from_date_ref;
                            $to_date=$to_date_ref;
                            $str_date_ref='';
                            $str_label_ref='';
                        					   
						    if($from_date!='')
            {
			 $str_label_ref=$from_date;
            $from_date=date('Y-m-d H:i',strtotime($from_date));
            $str_date_ref="AND  timestamp(from_date )>='$from_date' ";
            }
            if($to_date!='')
            {
			
						if($str_label_ref && $str_label_ref!=$to_date)
                           $str_label_ref.=' to '.$to_date;
                           else
                           $str_label_ref=$to_date;
						   
            $to_date=date('Y-m-d H:i',strtotime($to_date));
            $str_date_ref.="AND   timestamp(from_date )<='$to_date' ";
            }
						   
						    if($staffid_ref)
            {
              $staffid_ref_list=explode(',',$staffid_ref);
              $staff_str='';
              foreach($staffid_ref_list as $stfid)
              {
                $stfid=trim($stfid);
				$sql_student="SELECT id from student_profile_tb where register_no='".$stfid."' AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') AND del=1";
				 $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
				 $row_student=mysqli_fetch_array($result_student);
				  $stfid_id=$row_student[0];
                if($stfid)
                $staff_str.='student_id="'.$stfid_id.'" OR ';
              }
              if($staff_str)
              $str_date_ref.=' AND ('.substr($staff_str,0,-3).' )';
            }


            ?>

             <div class="form-group ">
            <label  class="control-label col-sm-1">
           Status
           </label>
             <div class="col-sm-5">
               <label><input name="a_status[]" type="checkbox" id="a_status1" <?PHP echo $c1 ?>  value="p" /> Pending</label>
               <label><input name="a_status[]" type="checkbox" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
               <label><input name="a_status[]" type="checkbox" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
               </div>
               <div class="col-sm-5"> <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />  <?PHP if( $str_date_ref && $_POST['Submit']=='Search' )
              { ?>  &nbsp; &nbsp; &nbsp;  &nbsp; &nbsp; &nbsp; <input type="button" name="Submit" value="Print" class="btn btn-info" onClick="callPrintContent('form_details_panel','1','')" /> <?PHP } ?>
                   <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
                 </div>

             </div>
            <?PHP


             if( $str_date_ref && $_POST['Submit']=='Search' )
             {
			 
              $att_header=array();
              $att_header[0]=$search_label.' Pass Report';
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
                   <th width="25%">Student</th>
				    <th width="25%">Block</th>
					<th width="10%">Pass Type</th>
                   <th width="25%">Date & Request</th>
				    <th width="25%">Purpose</th>
                   <th width="15%">Warden Status</th>
				   <th width="15%">Parent Status</th>
                   <th width="10%">Remarks</th>
                   </tr></thead> ';

               $job_category_array=array();
               $counter=0;

               ///////////////////////////LEave Request////////////////////
               $status_name_array=array('Pending','Approved','Rejected');
               if(in_array('home',$a_request_ref)==true || in_array('out',$a_request_ref)==true){
               $sql_fee="SELECT * FROM 	hostel_pass_request  where del=1  $str_date_ref $status_search_string ORDER BY created_dt ASC";
			   $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {

               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee['id'];
               $request_id=$row_fee['request_id'];
               $st_id=$row_fee['student_id'];
               $staff_img=$row_fee['student_img'];
               $from_date=$row_fee['from_date'];
               $to_date=$row_fee['to_date'];
               $parent_status=$row_fee['parent_status'];
           $purpose_type=$row_fee['purpose_type'];
		    $pass_type=$row_fee['pass_type'];
               $l_status=$row_fee['status'];
               $l_created_dt=$row_fee['created_dt'];
               $l_comments=stripslashes($l_comments);
               $l_created_dt=date('d-m-y h:i a',strtotime($l_created_dt));


               $sql_search="SELECT register_no, student_name, student_initial, student_title, course_id FROM student_profile_tb WHERE del=1 AND id='$st_id' ";
			 
               $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
               $row_search=mysqli_fetch_array($result_search);
               $student_id=$row_search[0];
               $student_name=$row_search[1];
               $student_initial=$row_search[2];
               $student_title=$row_search[3];
               $job_category=$row_search[4];

               if($student_title)$student_title.='. ';
               $student_name=trim(addslashes($student_title.' '.$student_initial.' '.$student_name));
			   
			   	//Purpose		
	 $row_purpose_request= mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  master_setup WHERE (category="HostelHomePass" OR category="HostelOutPass")   AND del!=0 AND id="'.$purpose_type.'" '));
	$purpose_type_name=$row_purpose_request[0];
	
	///Block and Room
	 $row_room_request= mysqli_fetch_array( mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.block_name , B.room_name, B.floor_name  FROM student_hostel_tb AS C INNER JOIN hostel_blocks_tb AS A ON C.block_no = A.id INNER JOIN hostel_rooms_tb AS B ON C.room_no=B.id WHERE A.del=1 AND B.del=1 AND C.del=1 AND C.s_id='".$st_id."'  "));


	$block_name=$row_room_request[0];
    $room_name=$row_room_request[1];
    $floor_name=$row_room_request[2];
	$block_room = $block_name." | ".$room_name." | ".$floor_name;
	
                if($job_category_array[$job_category]=='' && $job_category)
               {$row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$job_category.'"'));
               $degree_name=$row_cat['degree_name'];
               $department_name=$row_cat['department_short_name'];
               if(trim($department_name))
               $department_name=' - '.$department_name;
               else
               $department_name='';
               $job_designation=$degree_name.$department_name;
               $job_category_array[$job_category]=$job_designation;
               }
               $job_category=$job_category_array[$job_category];

 if($pass_type == "home")
		   {
               if($from_date!='0000-00-00 00:00' && $from_date)
               $from_date=date('d-m-Y h:i a',strtotime($from_date));
               else
               $from_date='';
               if($to_date!='0000-00-00 00:00' && $to_date)
               $to_date=date('d-m-Y h:i a',strtotime($to_date));
               else
               $to_date='';
			   
			   
			   if($from_date==$to_date)
               $to_date='';
               else
               $to_date=' - '.$to_date;	
			   
			    $date_time=$from_date.$to_date;
					$pass_title="Home Pass";	
					
			   
			 }  
			 
		     if($pass_type == "out")
		     {
               if($from_date!='0000-00-00 00:00' && $from_date)
			   {
               $from_date_r=date('d-m-Y',strtotime($from_date));
			    $from_time=date('h:i a',strtotime($from_date));
				}
               else
               $from_date='';
			   
               if($to_date!='0000-00-00 00:00' && $to_date)
			   {
               $to_date_r=date('d-m-Y',strtotime($to_date));
			   $to_time=date('h:i a',strtotime($to_date));
				}
               else
               $to_date='';
			   		
			   
			    $date_time=$from_date_r." ( ".$from_time."-".$to_time." ) "; 
			   	$pass_title="Out Pass";	
				
			 } 
			    
               $except_date_from=$from_date;
               $except_date_to=$to_date;

               $number_of_days=0;
               $leave_date_string='';
  $refc=0;
               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM hostel_pass_request_more WHERE del=1 AND request_id='$r_id' ");
			 	   $number_of_days=mysqli_num_rows($sql_leave);
               $leave_date_string='';
               while(($row_leave=mysqli_fetch_array($sql_leave))!=false)
               {
                 $ref_id=$row_leave['id'];
                 $req_date=$row_leave['req_date'];
                 $r_session=$row_leave['r_session'];                
                 $leave_type=$row_leave['r_att'];
                 $m_att=$row_leave['m_att'];
                 $r_m_att=strtolower($m_att);
                 $number_of_days+=$r_cl_days+$r_el_days+$r_od_days+$r_lop_days;


                 $a1=$a2='';

                 if($r_m_att=='od') $a2=' checked ';
                 else $a1=' checked ';

                $leave_opt=date('d M',strtotime($req_date)).(strtolower($r_session)!='fullday'?' ('.ucwords(substr($r_session,0,1)).')':'');

                 $leave_date_string.=$leave_opt." : ".$m_att."<br>";
                 $l_lmt=0.5;
                 if(strtolower($r_session)=='fullday')
                 $l_lmt=1;
                 
                 $leave_date_string1.='<input type="hidden" name="ref_id['.$refc.']" value="'.$ref_id.'" />';
              /*  $leave_date_string1.='
                 <tr><td>'.$leave_opt." : ".$leave_type.'
                 <input type="text" name="ref_id['.$refc.']" value="'.$ref_id.'" />
                 <input type="hidden" name="ref_day_'.$refc.'" id="ref_day_'.$refc.'" value="'.$l_lmt.'" /></td></tr>';*/
                 $refc++;
               }
			   
			   $pass_day_hour='';
             if($pass_type == "home")
		     {
               $pass_day_hour=$number_of_days.($number_of_days>1?' days':' day');
			 }else{
			   $pass_day_hour="";
			   
			 }

                $c1=$c2=$c3='';
                if($l_status=='2')
                $c3=' checked ';
                else if($l_status=='1')
                $c2=' checked ';
                else
                $c1=' checked ';


               echo  '
                  <tr >
				  <td>'.(++$counter).'</td>
                <td height="35">HR'.$request_id.'</td>
                <td><strong>'.$student_name.'</strong><br>
                '.$student_id.' | '.$job_designation.'<br>'.$job_category.'</td>
				 <td>Block & Room:'.$block_room.'</td>
				 <td>'.ucfirst($pass_type).'</td>
                <td>'.$date_time.'<br><strong>'.$pass_day_hour.'</strong></td>
               	<td>'.$purpose_type_name.'</td>
               	<td>'.$status_name_array[$parent_status].'</td>
               	<td>'.$status_name_array[$l_status].'</td>
               	<td>&nbsp;</td>
                </tr>';
               }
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
   <link rel="stylesheet" type="text/css" href="assets/bootstrap-datetimepicker/css/bootstrap-datetimepicker.css" />
<script src="assets/bootstrap-datetimepicker/js/bootstrap-datetimepicker.js"></script>
   <script>
 //  setDatepicker("#from_date","#to_date");
function callApprove(appid)
{
 $("#approve_content_data").html($("#"+appid).val());
   $("#myModal2").modal("show");
}

$(function() {

  $('.calendar').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });


    $('#from_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });
	$('#to_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0
    });
	$('#from_date').change(function(){
	if($('#from_date').val())
	{
	$('#to_date').datetimepicker('remove');
	$('#to_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0,
		startDate: "'"+$('#from_date').val()+"'",
    });
	}
	});
	$('#to_date').change(function(){
	if($('#to_date').val())
	{
	$('#from_date').datetimepicker('remove');
	$('#from_date').datetimepicker({
	format: "dd-mm-yyyy hh:ii",
         weekStart: 1,
        todayBtn:  1,
		autoclose: 1,
		todayHighlight: 1,
		startView: 2,
		forceParse: 0,
		endDate: "'"+$('#to_date').val()+"'",
    });
	}
	});
 });


   </script>

  </body>
</html>
