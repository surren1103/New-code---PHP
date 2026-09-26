<?PHP
session_start();
if(!$_SESSION['myusername_login']){
header("location:logout");
}$a_username=$_SESSION['myusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);//////////////Log////////////
include_once('config.php');
include_once('log.php');
include_once('menu_widget.php');
date_default_timezone_set(ADMIN_TIME_ZONE);
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
$menu_details=menu_widget("pass_request_print.php");
$st_id=$_SESSION['current_staffid'];
$session_id=$_SESSION['current_session'];
$sql_search="SELECT   A.course_id, C.course_name, C.course_duration FROM student_profile_tb AS A INNER JOIN att_access_tb AS B ON A.id = B.staff_id INNER JOIN basic_setup_course_tb AS C ON A.course_id=C.id  WHERE A.del=1 AND A.id='$st_id' AND (A.releaving_date>DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.del=1 AND B.staff_id='$st_id' AND B.id='$session_id' ";
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
$row_search=mysqli_fetch_array($result_search);
$att_category=$row_search[0];
$att_course_type=$row_search[1];
$bs_course_duration=$row_search[2];




$current_date_qry=date('Y-m-d');
$current_date=$lr_start=date('d-m-Y H:i');
$current_date_display=date('d-m-Y');
$next_date=date('d-m-Y',strtotime('+1 day'));
$lr_start=$next_date;

///////////////////Get Working or Holiday/////////////////////
$start_aday='';
$start_nday='';
$att_from_date=strtotime($lr_start);
$att_to_date=strtotime(date('d-m-Y',strtotime($lr_start.' +'.$leave_apply_limit.' day')));
$att_current_date=date('Y-m-d',$att_from_date);
$holiday_list='';
$att_course_str=$att_course_type;
if($att_course_str=='U.G'){
$sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM student_academic_tb WHERE del=1 AND  s_id='$st_id' AND current_year='$bs_course_duration' AND course_id='$att_category'");
if(mysqli_num_rows($sql_ac)>0) $att_course_str='Int'; 
}

for($m=$att_from_date;$m<=$att_to_date;$m=strtotime(date('Y-m-d',strtotime($att_current_date.' +1 day'))))
{
  $att_current_date=date('Y-m-d',$m);
  $sql_work=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, academic_events, course_type FROM  academic_calender_tb where academic_date='$att_current_date' AND del=1  "));
  $academic_events =$sql_work['academic_events']; 
  $academic_class_list=$sql_work['course_type'];
  $academic_class_array=explode(',,,',$academic_class_list);
  $class_contain=0;
  if($academic_class_list=='' || in_array($att_course_str,$academic_class_array)==true)
  $class_contain=1; 
  $academic_events=strtolower(substr($academic_events,0,7)); 
  if(($academic_events=='working' && $class_contain==0) ||  ($academic_events=='holiday' && $class_contain==1)|| $sql_work['id']=='')
  $holiday_list.="'".date('d-m-Y',$m)."', ";
  else if($start_aday=='')
  $start_aday=date('d-m-Y',$m);
  if($start_nday=='' && date('d-m-Y',$m)!=$current_date)
  $start_nday=date('d-m-Y',$m);
}
if($start_aday=='')
$start_aday=$lr_start;
if($start_nday=='')
$start_nday=$next_date;
if($holiday_list)
$holiday_list=", datesDisabled: [".substr($holiday_list,0,-2)."]";


?>
<!DOCTYPE html>
<html lang="en" oncontextmenu="return false;">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?PHP echo $menu_details[0] ?></title>
<?PHP echo $menu_details[1] ?>

<link rel="stylesheet" type="text/css" href="css/receipt.css?v=3" media="print"/>
<script type="text/javascript" src="hostel_pass_request_v2.js?v=3"></script>

<link rel="stylesheet" type="text/css" href="assets/bootstrap-datepicker/css/datepicker.css" />
<script type="text/javascript" src="assets/bootstrap-datepicker/js/bootstrap-datepicker.js"></script> 

<link rel="stylesheet" type="text/css" href="assets/datetimepicker/datetimepicker.min.css" media="screen"/>
<script type="text/javascript" src="assets/datetimepicker/datetimepicker.min.js"></script>
<style>
.input-id{ padding:10px; font-size:26px; margin-bottom:15px; }
.datepicker.dropdown-menu th, .datepicker.dropdown-menu td { padding: 10px;}
.datepicker.dropdown-menu{ font-size:23px; line-height:30px; }
.datepicker.dropdown-menu .datepicker-months td,
.datepicker.dropdown-menu .datepicker-years td
{ width: 350px;}
@media screen  {
#print_container{ display:none; }
}
.ropt{ padding-bottom:10px;}
.ropt label {
 display: inline-block;
 cursor: pointer;
 position: relative;
 padding-left: 35px;
 margin-right: 25px;
 font-size: 21px;
 font-weight:normal;
 color: #999;
}
.ropt input[type=radio] {display: none;}
.ropt label:before {
 content: "";
 display: inline-block;
 width: 25px;
 height: 25px;
 margin-right: 30px;
 position: absolute;
 left: 0;
 bottom: 1px;
 background-color: #999;
 box-shadow: inset 0px 2px 3px 0px rgba(0, 0, 0, .3), 0px 1px 0px 0px rgba(255, 255, 255, .8);
}
.ropt label:before { border-radius: 12px;}
.ropt input[type=radio]:checked + label:before {
	 content: "\2022";
	 color: #f0f0f3;
	 font-size: 40px;
	 text-align: center;
	 line-height: 24px;
}
#msession{ float:left; }
.calendar{
width:260px!important;
}
</style>

<script>

function generate_lrequest(id,passtype) {

     dataString = $("#signupForm").serialize();
     dataString=dataString+"&r_id="+id+"&flag=1";
    if(passtype=="home")
	{
   $.ajax({
     type: "POST",
     url: "pass_request_print_more.php",
     data: dataString,
      cache:false,
      async: false,
      success:function(response_text)
        {
          var response_arr=response_text.split( "^^^^^" );
          if(response_arr[0]==1)
          {
        document.getElementById("print_container").innerHTML = response_arr[1];
         print_receipt(0);
          }
        
        }
  });
  }else{
  
   $.ajax({
     type: "POST",
     url: "pass_out_request_print_more.php",
     data: dataString,
      cache:false,
      async: false,
      success:function(response_text)
        {
          var response_arr=response_text.split( "^^^^^" );
          if(response_arr[0]==1)
          {
        document.getElementById("print_container").innerHTML = response_arr[1];
         print_receipt(0);
          }
        
        }
  });
  
  }


 }
 function print_receipt(id)
 {
  if(id==0)
  setTimeout("print_receipt(1)",3000)
  else
  window.print();
 }
</script>
</head>
<body>
  <div id="hidden_print">
  <section id="container" >
  <?PHP echo $menu_details[2] ?>
  <aside class="left-container">
    <?PHP
    if($menu_details[4])
    echo $menu_details[4]; ?>

      <div class="col-xs-12">
    <section class="panel"><div class="col-xs-12">
   <div class="panel-body">
      <div class="form form-horizontal tasi-form">
      <div class="form-group ">
      <div class="row">

      <div class="col-xs-10 nopadding">
         <div class="col-xs-12" id="request_form" >
           <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
<h4><?PHP echo $menu_details[0] ?></h4>

             
         
        <?PHP 
           
               $s_no=1;
               $sql_fee="SELECT A.id, A.request_id, A.student_id, A.student_img, A.from_date, A.to_date, A.comments, A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.course_id,A.purpose_type,B.id,A.pass_type,A.parent_status FROM hostel_pass_request AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND ( A.parent_status=0  || A.parent_status=1  ||  A.parent_status=2) AND  A.student_id='".$st_id."'  AND A.from_date > '".$current_date_qry."'  ORDER BY A.id DESC LIMIT  0,5";
		
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {
                  
               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               		 <thead>
               		 <tr bgcolor="#CCCCCC">
               		 <th width="10%">R.ID</th>               		
                     <th width="25%">Pass Date</th>
               		 <th width="15%">Type</th>
					 <th width="15%">Purpose</th>
               		 <th width="15%">Parent Status</th>
               		 <th width="15%">Warden Status</th>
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
               $staff_img=$row_fee[3];
               $from_date=$row_fee[4];
               $to_date=$row_fee[5];
               //$leave_for=$row_fee[6];
               $l_comments=$row_fee[6];
               $l_status=$row_fee[7];
               $staff_id=$row_fee[8];
               $staff_name=$row_fee[9];
               $staff_initial=$row_fee[10];
               $staff_title=$row_fee[11];
               $job_category=$row_fee[12];
			   $purpose_type=$row_fee[13];
			   $s_id=$row_fee[14];
			   $pass_type=$row_fee[15];
			   $parent_status=$row_fee[16];
			 
		//Purpose		
	 $row_purpose_request= mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  master_setup WHERE (category="HostelHomePass" OR category="HostelOutPass")   AND del!=0 AND id="'.$purpose_type.'" '));
	
	$purpose_type_name=$row_purpose_request[0];
	


               $l_comments=stripslashes($l_comments);

               if($from_date!='0000-00-00 00:00' && $from_date)
                 $req_date=date('d-m-Y H:i',strtotime($from_date));
               else
                 $req_date='';

             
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

              
			   

               $sql_leave=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM hostel_pass_request_more WHERE del=1 AND request_id='$r_id' ");
			  
               $leave_date_string1='';
               $refc=0;
			   $number_of_days=mysqli_num_rows($sql_leave);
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
                 $leave_date_string1.='
                 <tr><td>'.$leave_opt." : ".$leave_type.'
                 <input type="hidden" name="ref_id['.$refc.']" value="'.$ref_id.'" />
                 <input type="hidden" name="ref_day_'.$refc.'" id="ref_day_'.$refc.'" value="'.$l_lmt.'" /></td></tr>';
                 $refc++;
               }
$pass_day_hour='';
             if($pass_type == "home")
		     {
               $pass_day_hour=$number_of_days.($number_of_days>1?' days':' day');
			 }else{
			   $pass_day_hour="";
			   
			 }

                $c1='';
                
                if(($parent_status=='1') &&  $l_status =='1')
                $c1=' checked ';
                else if($parent_status=='1' &&  $l_status =='0')
                $c1=' checked ';
                else if($parent_status=='0' &&  $l_status =='1')
                $c1=' checked ';
          
              



               echo  '
                <tr >
                <td height="35">HR'.$request_id.'</td>                
                <td>'.$date_time.'<br><strong>'.$pass_day_hour.'</strong></td>
				<td>'.$pass_title.'</td>
               	<td>'.$purpose_type_name.'</td>
				
				<td>'.$status_name_array[$parent_status].'</td>
				<td>'.$status_name_array[$l_status].'</td>
               	<td>'.($c1?'<button type="button" class="btn btn-info btn-lg btn-block" title="Print"   onClick="generate_lrequest('.$r_id.',\''.$pass_type.'\')"  > Print </button>':'').'</td>
                </tr>';

               $counter++;
               }
               echo '</table>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }


?>   

         </form>
           </div>
           



        </div>

      </div>
      </div>
      </div>
        <?PHP  echo $report ?>
         </div></div>
                </section></div>

    </aside>
<?PHP echo $menu_details[3] ?>
</section>
  <?PHP include('widget.php'); ?>
</div>
  <div id="print_container"></div>
</body>
</html>
