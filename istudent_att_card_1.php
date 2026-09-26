<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST'){
  $search_category=$_POST['search_category'];
  $report_type=$_POST['report_type'];
  $from_date_ref=$_POST['from_date'];
  $to_date_ref=$_POST['to_date'];
 $postdata=addslashes(implode(',',$search_category).' __ '.$from_date_ref.' __ '.$to_date_ref);
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Generate','Successful',$postdata,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
}
else {
$from_date_ref=date('d-m-Y', strtotime('-1 month'));
$to_date_ref=date('d-m-Y', strtotime('-1 day'));
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 

function internAuthentication($preTxt)
{
  $staff_id_search_str='';
  if($preTxt){
  $a_username=$_SESSION['empusername_login'];
  $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_intern FROM  dept_authentication AS A INNER JOIN web_account_setup AS B ON A.user_id=B.id WHERE A.del=1 AND B.del=1 AND B.member_id="'.$a_username.'" '));
  $sql_staff_list=explode(',', $sql_desig[0]);
  foreach($sql_staff_list as $a_sid)
  {
    $a_sid=trim($a_sid);
    if($a_sid){
      $staff_id_search_str.=' '.$preTxt.'="'.$a_sid.'" OR';
    }
  }
  if($staff_id_search_str)
    $staff_id_search_str=' AND ('.substr($staff_id_search_str,0,-2).') ';
  }
  return $staff_id_search_str;
} 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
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
    <div class="col-sm-12 student_container2">
     
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
<div class="form">
    
    

      <div class="form-group ">
        <label  class="control-label col-sm-2"> Date </label>
        <div class="col-sm-2">
          <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" /></div>
        <div class="col-sm-2">
          <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" />  </div>
      </div>
      
        <div class="form-group ">
        <label  class="control-label col-sm-2">
        Category
        </label>
        <div class="col-sm-3">
          <select name="search_category" id="search_category"   class="form-control"  required >
          	<option value="">--Select Course --</option>
            <?PHP
          
               $search_input_list='';
               $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="U.G" ORDER BY c_order ASC';
               $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);

               while(($row_section=mysqli_fetch_array($result_section))!=false)
                 {
                  $c_id=$row_section['id'];
                  $course_name=$row_section['course_name'];
                  $full_part_time=$row_section['full_part_time'];
                  $degree_name=$row_section['degree_name'];
                  $degree_short_name=$row_section['degree_short_name'];
                  $department_name=$row_section['department_name'];
                  $department_short_name=$row_section['department_short_name'];
                  $year_of_start=$row_section['year_of_start'];
                  $course_duration=$row_section['course_duration'];

                  $degree_name=stripslashes($degree_name);
                  $course_duration=stripslashes($course_duration);
                  $department_name=stripslashes($department_name);
                  $full_part_time=stripslashes($full_part_time);

                  if(trim($department_name)!='' && trim($department_name)!='-')
                  $department_name=' - '.$department_name;
                  else
                  $department_name=''; 
                  if($full_part_time=='Full Time')
                  $full_part_time='FT';
                  else
                  $full_part_time='PT';
                  if($year_of_start<ATT_EOS)
                  $year_of_start=ATT_EOS;

                   
                   $a_year_temp1=explode('-',$academic_year_array[$course_name]['regular']);
                $a_year_1=$a_year_temp1[0];
                echo '<optgroup label="Regular Batch CRRI" >';
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1); 
                    if( $c_id.'___'.$ac_year.'___regular'==$search_category )
                    {
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                    $search_input_list.= ' AND (course_id="'.$c_id.'" AND academic_year="'.$ac_year.'" AND academic_type="regular" AND current_year="5") '; 
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                }
                echo '</optgroup>';
                   
                
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
                $a_year_1=$a_year_temp1[0];
                echo '<optgroup label="Additional Batch CRRI" >';
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1); 
                    if( $c_id.'___'.$ac_year.'___additional'==$search_category )
                    {
                    echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.'</option>';
                    $search_input_list.= ' AND (course_id="'.$c_id.'" AND academic_year="'.$ac_year.'" AND academic_type="additional" AND current_year="5") '; 
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                }
                echo '</optgroup>';
                   
                    

	             }
                 ?>
  	   </select>

  	   <?PHP

  	   $search_rno_list='';
  	   $search_details_input_list='';
  	   if(  $search_input_list )
        {
            
        $fdt_str=date('Y-m-d',strtotime($from_date_ref));
        $tdt_str=date('Y-m-d',strtotime($to_date_ref));
               
         $search_input_list1=internAuthentication('department'); 
         $batch_order='';
         $final_batch_search='';
         if($search_input_list1)
         {

            $sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no, course_id, academic_year, academic_type  FROM  internship_timetable WHERE del=1 '.$search_input_list.$search_input_list1.' AND 
            (( from_date>="'.$fdt_str.'" AND to_date<="'.$tdt_str.'" ) OR 
            ( from_date<="'.$fdt_str.'" AND to_date>="'.$tdt_str.'" ) OR 
            ( from_date<="'.$fdt_str.'" AND to_date>="'.$fdt_str.'" AND to_date<="'.$tdt_str.'" ) OR 
            ( from_date>="'.$fdt_str.'" AND from_date<="'.$tdt_str.'" AND to_date>="'.$tdt_str.'" ))  ');
            while(($row_btch=mysqli_fetch_array($sql_query))!=false)
            {
              $final_batch_search.= ' (course_id="'.$row_btch[1].'" AND academic_year="'.$row_btch[2].'" AND academic_type="'.$row_btch[3].'" AND current_year="5" AND batch_no="'.$row_btch[0].'") OR';
 
            }

            if($final_batch_search) 
          $final_batch_search=" AND ( ".substr($final_batch_search,0,-2)." ) ";


         }
         else
         {
            $final_batch_search=$search_input_list;
            
         }

		     
          $s_id_tmp='';
             
          $sql_sub="SELECT  roll_no  FROM basic_subject_batch_tb WHERE del=1 $final_batch_search ";  
          $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
          while(($row_section=mysqli_fetch_array($result_sub))!=false)
          {
            if($row_section[0])
            $s_id_tmp.=$row_section[0].',';
          }
           
 
          if($s_id_tmp){
            $s_id_tmp=substr($s_id_tmp,0,-1); 
            $s_id_list=explode(',',$s_id_tmp);
            $s_id_list=array_unique($s_id_list); 
            $search_rno_list=implode(',',$s_id_list);  
            }
        }
        ?>


        </div>
        <div class="col-sm-3">
             <button type="submit" name="Submit" value="Go" class="btn btn-danger" >Go</button> 
        </div>
      </div>
 
      <div class="form-group ">
        <label  class="control-label col-sm-2"> Roll No. </label>
        <div class="col-sm-5">
          <textarea name="roll_no_list" class="form-control" id="roll_no_list"><?PHP echo $search_rno_list ?></textarea>
        </div> 
      </div>

      <div class="form-group ">
        <label  class="control-label col-sm-2"> Message </label>
        <div class="col-sm-5">
          <textarea name="att_message" class="form-control" id="att_message"><?PHP echo $_REQUEST['att_message'] ?></textarea>
        </div> 
      </div>
     

      <div class="form-group " id="generate_btn" >
        <label  class="control-label col-sm-2"> </label>
        <div class="col-sm-3">
        <button type="button" name="Submit" value="Generate" class="btn btn-lg btn-danger" onclick="callAttendance()">Generate</button> </div>

        
        <div class="col-sm-3" id="print_btn" style="display:none;">
  <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('att_card_span','0','marks_style_id')" /></div>
          
 

      </div>
      
<div class="form-group ">
    <div class="col-sm-12" id="att_card_span" style="display:none;"> 
          </div> 

    <div class="col-sm-12" id="att_report_span" > 
          </div> 

         

            <label  class="control-label col-sm-2"> </label>
            <div class="col-sm-6" id="gen-container" style="display:none;">
               <div class="progress progress-striped active progress-sm">
                 <div id="progress_counter" class="progress-bar progress-bar-success" role="progressbar" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100" style=" width: 1%" > </div>
                 </div>
                 <p  id="gen-text">0/0 Generated...</p>
            </div>

              </div>

            

    </div>
    </div>
      </section>
    </div>


    </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
  <textarea id="marks_style_id" style="display:none;"><?PHP $style_txt="<link href='css/att_card_1.css?v=".date('dmyHis')."' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
  
           <script>
           
          

   
   $(function(){ 
     setDatepicker("#from_date","#to_date");
   });

 function callAttendance()
 {
 	$('#gen-container').css('display','block');
 	$('#generate_btn').css('display','none');
 	$('#att_report_span').css('display','none');
 	$('#print_btn').css('display','none');
 	$('#att_report_span').html('');
 	$('#att_card_span').html('');
 	generateAttendance(0); 
 }
   
    function setMessageContent()
    { 
     var att_message=document.getElementById('att_message').value; 
     document.getElementById('att_note_content').innerHTML=att_message.replace(new RegExp('\r?\n','g'), '<br />'); 
     document.getElementById("att_note_content").removeAttribute("id"); 
    }
    

   function generateAttendance(i)
   { 
     var roll_no_list=document.getElementById('roll_no_list').value;
     var from_date=document.getElementById('from_date').value; 
     var to_date=document.getElementById('to_date').value; 
     var s_student=roll_no_list.split(',');

     var slength=s_student.length;
     var precentage=0;
     $('#gen-text').html(i+' of '+slength+' Generated...');
     if(slength>0)
     {
       var sid=i;
       if(sid==0)
       sid=0.5;
     $('#progress_counter').css('width',parseInt((sid/slength)*100)+'%');
     }
     if(i<slength && s_student[i]){
     $.ajax({
     type:"GET",
     url:"istudent_att_card_more_1.php?from_date="+from_date+"&to_date="+to_date+"&id="+i+"&s_student="+s_student[i]+"&flag=1",
     cache:false,
     success:function(responseText)
       {
       var obj = JSON.parse(responseText);
       precentage=parseInt(i/slength);
       $(obj[0]).appendTo("#att_card_span");
       setMessageContent();
       generateAttendance(i+1);
       }
     });
   } else if (i<slength && s_student[i]=='') {
     generateAttendance(i+1);
   }
   else {
            $('#att_report_span').css('display','block');
            $('#generate_btn').css('display','block');
            $('#gen-container').css('display','none');
 			$('#print_btn').css('display','block'); 
 			$('#att_report_span').html('<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>"'+i+'"</strong> attendance statement generated successfully. Press "Print" button for preview or print...</div>');
            
   }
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
startDate: "'"+frval+"'"  , endDate: "<?PHP echo date('d-m-Y',strtotime('-1 day')) ?>" });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0 , endDate: "<?PHP echo date('d-m-Y',strtotime('-1 day')) ?>"   });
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
startDate: "'"+frval+"'" , endDate: "<?PHP echo date('d-m-Y',strtotime('-1 day')) ?>"  });
}
});

}


 
   </script>
  </body>
</html>
