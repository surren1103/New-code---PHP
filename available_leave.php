<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_dept=$_POST['search_dept']; 
  $from_date_ref=$_POST['from_date']; 
  $staff_category_ref=$_POST['staff_category'];

 $postdata=addslashes(implode(',',$search_dept).' __ '.$from_date_ref);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}
else {
$from_date_ref=date('d-m-Y'); 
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
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
<style>
.att_vtext{
  -webkit-transform-origin: 100% 100%;
  -webkit-transform: rotate(270deg);
  -moz-transform: rotate(270deg);
  -o-transform: rotate(270deg);
  width: 5px;
  height: 7px;
  font-size:10px;
}
.att_report_span table { background: #FFF;  }
.progress-striped{ height:25px; margin-bottom: 3px;}
</style>
  </head>
  <body>
  <section id="container" >
  <!--header start-->
  <?PHP    require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <?PHP    require('sidebar.php'); ?>
  <!--sidebar end-->
  <!--main content start-->
  <section id="main-content">
      <section class=" wrapper">
  <?PHP    echo $breadcrumb_details ?>
          <div class="row">
		<?PHP 
	  if($bs_sidebar_details !='')
	  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
	  else
	  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
	   ?>
     <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-11 student_container2">
      <?PHP 
        $search_by_ref=$_POST['search_by'];
        $c1=$c2='';
        if($search_by_ref=='year')
        $c2='checked';
        else
        $c1='checked';
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
          
    <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3" id="department_span">
          <select name="staff_category" id="staff_category" class="form-control"  >
  				<option value="">All</option>
          <?PHP 
          $category_search_str='';
          $sql_student="Select DISTINCT(B.id),B.category_name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id where A.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' ORDER BY A.job_category ASC ";
          $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          while(($rows_student=mysqli_fetch_array($result_student))!=false)
          {
          $class_course_id=$rows_student[0];
          $class_course_ref=$rows_student[1];
          if($staff_category_ref==$class_course_id){
              $category_search_str=$class_course_ref;
          echo "<option value='".$class_course_id."' selected>".$class_course_ref."</option>";
          }
          else
          echo "<option value='".$class_course_id."' >".$class_course_ref."</option>";
          }

  	   ?>
  	   </select>

        </div>
      </div>
          
<div class="form">
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Department
        </label>
        <div class="col-sm-3">
          <select name="search_dept[]" id="search_dept" multiple class="form-control"  required>
          <?PHP 

        $d_category_name='';   
        $sql_section='SELECT id, name FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC'; 
 		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 		while(($row_section=mysqli_fetch_array($result_section))!=false)
 		{
 				$s_id=$row_section['id'];
 				$category_name=$row_section['name'];
 				$category_name=stripslashes($category_name);
             //if(in_array($s_id,$search_dept)==true)
             if(in_array($s_id, (array)$search_dept)==true)
            {
             $d_category_name.=$category_name.','; 
 			echo  "<option value='$s_id' selected>".htmlentities($category_name,ENT_QUOTES)."</option>"; 
            }
            else
 			echo "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
 		}
              
              

           
 

  	   ?>
  	   </select>

        </div>
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2">Leave Available On </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP  echo $from_date_ref ?>" /></div>
      
      </div>
     
    
      <?PHP 
        if($_POST['Submit']=='Generate' && sizeof($search_dept)>0 &&   $from_date_ref)
        {
          $search_input_list='';
          for($i=0;$i<sizeof($search_dept);$i++)
          {
          $search_dept[$i]=trim($search_dept[$i]);
          if($search_dept[$i]!=='')
          $search_input_list.= ' B.department="'.$search_dept[$i].'" OR';
          }
          if($search_input_list){
          $search_input_list=substr($search_input_list,0,-2);
          $search_input_list=" AND ( $search_input_list ) ";
          }

          $search_details_input_list='
          <input type="hidden" id="fmonth" name="fmonth" value="'.strtotime($from_date_ref).'"/>
         
          ';
          $from_date_str=strtotime($from_date_ref);
          //$to_date_str=strtotime($to_date_ref);
          $to_date_str = strtotime($to_date_ref ?? '');

          $attendance_header='
        
          <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" id="payroll" >
          <thead>
          <tr>
          <th height="100" width="30">S.No</th>
          <th width="60" nowrap>Staff ID</th>
          <th width="200"> Staff Name</th> 
          <th width="100"> Joined Date</th> 
          <th width="150"> Department</th> 
          <th width="150"> Designation</th> 
          <th width="40"> CL </th> 
          <th width="40"> EL </th> 
          <th width="40"> OD </th> 
          <th width="40"> OFF </th> 
          <th width="40"> Total </th> 
          </tr>
          </thead>
          <tbody></tbody></table> ';

 


            //$to_date_ref1=date('Y-m-d',strtotime($to_date_ref));
            $to_date_ref1 = date('Y-m-d', strtotime($to_date_ref ?? ''));
            $from_date_ref1=date('Y-m-d',strtotime($from_date_ref));
            //$staff_authentication_str=staffAuthentication("id");
            
          //$staff_order=getstaffDOrder();
          $staff_order_str="";
          if($staff_order)
          $staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";
            if($staff_category_ref)
            $search_input_list.=' AND A.job_category="'.$staff_category_ref.'" ';
            
          $sql_sub="SELECT A.id  FROM staff_profile_tb AS A INNER JOIN  staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.joined_date ='0000-00-00' OR A.joined_date<='$from_date_ref1') AND (A.releaving_date ='0000-00-00' OR A.releaving_date>'$from_date_ref1') AND B.del=1 AND B.from_date<='$from_date_ref1' AND (B.to_date>='$from_date_ref1' OR  B.to_date='0000-00-00')   $search_input_list $staff_authentication_str GROUP BY A.id ASC".$staff_order_str;  
           
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
          $counter=0;
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
            $s_id=$row_section[0];
            $search_details_input_list.='
            <input type="hidden" name="s_staff[]" value="'.$s_id.'" />';

            $counter++; 
          }

        }
      ?>

      <div class="form-group " id="generate_btn"
      <?PHP    if($search_details_input_list) echo "style='display:none;'"; ?>>
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-2">
        <button type="submit" name="Submit" value="Generate" class="btn btn-lg btn-danger">Go</button> </div>

        <?PHP 
        if($search_details_input_list)
        { ?>
        <div class="col-sm-2">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onClick="callPrintContent('att_report_span','1','')" /></div>
 
          <?PHP 
 
          $att_header=array();
          $att_header[0]='Available Leave';
          $att_header[1]='on '.$from_date_ref;
          callPrintHeader($att_header,'1');

        }
        ?> 
 
      </div>
      <?PHP  if($search_details_input_list){ ?>
<div class="form-group ">
    <div class="col-sm-12 att_report_span" id="att_report_span" style="display:none;">
 <?PHP  echo $attendance_header ?>
          </div>
          <?PHP  echo $search_details_input_list; ?>
            <label  class="control-label col-sm-2"> </label>
            <div class="col-sm-6" id="gen-container">
               <div class="progress progress-striped active progress-sm">
                 <div id="progress_counter" class="progress-bar progress-bar-success" role="progressbar" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100" style=" width: 1%" > </div>
                 </div>
                 <p  id="gen-text">0% Completed...</p>
            </div>
<div class="col-sm-1" >
<button id="generated_last_id" value="0" title="0" onclick="generateAttendance(this.value, this.title)" class="btn btn-default btn-xs" type="button" style="display:none;">Refresh</button>
  </div>
              </div>

              <?PHP  } ?>

    </div>
    </div>
      </section>
    </div>

<div id="payroll_container_tmp" style="display:none;"></div>
<div id="payroll_counter_tmp" style="display:none;"></div>
    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
   <script>

   $(function(){
     $('#search_dept').change(function(){}).multipleSelect({ }); 
     $("#from_date").datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,   endDate: "<?PHP  echo date('d-m-Y') ?>" });
   });


   <?PHP  if($search_details_input_list) echo "$(document).ready(function() { generateAttendance(0,0); $('#gen-container').css('display','block'); });"; ?>

   function generateAttendance(i,j)
   {
     i=parseInt(i);
     j=parseInt(j);
     var s_staff=document.getElementsByName('s_staff[]');
     var fmonth=document.getElementById('fmonth').value;  
     var slength=s_staff.length;
     var precentage=0;
     $('#generated_last_id').val(i);
     $('#generated_last_id').attr("title",j); 
     if(slength>0)
     {
       var sid=i;
       if(sid==0)
       sid=0.5;
     $('#gen-text').html(parseInt((sid/slength)*100)+'% Completed...');
     $('#progress_counter').css('width',parseInt((sid/slength)*100)+'%');
     }
     if(i<slength && s_staff[i].value){
     $.ajax({
     type:"GET",
     url:"available_leave_more.php?fmonth="+fmonth+"&rtype=available&id="+j+"&s_staff="+s_staff[i].value+"&flag=1",
     cache:false,
     success:function(responseText)
       {
       var obj = JSON.parse(responseText);
       precentage=parseInt(i/slength);
       if(obj[0]!=0)  j++;
       $(obj[0]).appendTo("table#payroll");
       $('#generated_last_id').css("display","none");
       
      // $("div#payroll_container_tmp").append(obj[0]);
      // $("div#payroll_counter_tmp").append(obj[1]);
       generateAttendance(i+1, j);
       },
       error: function (jqXhr, textStatus, errorMessage) {
              $('#generated_last_id').css("display","block");
       }
     });
   } else if (i<slength && s_staff[i].value=='') {
     generateAttendance(i+1, j );
   }
   else {
            $('#att_report_span').css('display','block');
            $('#generate_btn').css('display','block');
            $('#gen-container').css('display','none');
            
             
   }
   }
function callsortingData()
{
 var payroll_counter_tmp=$("#payroll_counter_tmp").html();
 payroll_counter_tmp=payroll_counter_tmp.split(" ").join("");
 var pcounter_list = payroll_counter_tmp.split(",");
 var payroll_counter_list=pcounter_list.unique4();
 alert(payroll_counter_list);
 
  /*  <div id="payroll_container_tmp" style="display:none;"></div>
<div id="payroll_counter_tmp" style="display:none;"></div> */

    
}

Array.prototype.unique4 = function()
{
	this.sort();
	var re=[this[0]];
	for(var i = 1; i < this.length; i++)
	{
		if( this[i] !== re[re.length-1])
		{
			re.push(this[i]);
		}
	}
	re.reverse(function(a,b) { return b - a; });
	return re;
};

 
   </script>
  </body>
</html>
