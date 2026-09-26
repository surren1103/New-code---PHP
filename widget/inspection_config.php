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

  if($_POST['delete']=='Confirm')
  {
  $confirm=$_POST['confirm'];
  $sql_query='UPDATE inspection_config_tb SET
  	del= "0",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'"
  	where id = "'.$confirm.'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  if($result)
  {
  $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  else
  {
  $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
  ///////////////Update Log////////////////
  $log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  }
  }
  else if($_POST['Submit']=='Update')
  {

  $t_course=$_POST['t_course'];
  $t_ayear=$_POST['t_ayear'];
  $t_academic=$_POST['t_academic'];
  $t_course_id=$_POST['t_course_id'];
  $inspection_for=$_POST['inspection_for'];
  $ref_letter_no=$_POST['e_ins_ref_letter'];
  $ins_academic_year=$_POST['e_ins_academic_year'];
  $ins_seats=$_POST['e_seats'];
  $e_id=$_POST['e_id'];
  $from_date=$_POST['from_date'];
  $to_date=$_POST['to_date'];
  $t_i_enable=$_POST['i_enable'];




  $t_course=addslashes($t_course);
  $t_course_id=addslashes($t_course_id);
  $t_ayear=addslashes($t_ayear);
  $t_academic=addslashes($t_academic);



  for($i=0;$i<sizeof($inspection_for);$i++)
  {
  $inspection_for[$i]=addslashes($inspection_for[$i]);
  $ref_letter_no[$i]=addslashes($ref_letter_no[$i]);
  $ins_academic_year[$i]=addslashes($ins_academic_year[$i]);
  $ins_seats[$i]=addslashes($ins_seats[$i]);
  $e_id[$i]=addslashes($e_id[$i]);
  $s_from_date=addslashes($from_date[$i]);
    $s_to_date=addslashes($to_date[$i]);
      $i_enable=addslashes($t_i_enable[$i]);
  if($s_from_date) $s_from_date=date('Y-m-d',strtotime($s_from_date));
  if($s_to_date) $s_to_date=date('Y-m-d',strtotime($s_to_date));

  if($e_id[$i]=='' && $s_from_date)
  {
  $sql_query="INSERT INTO inspection_config_tb( course_name, academic_year, course_id, academic_type,ins_academic_year,seats, inspection_for,ref_letter_no, from_date, to_date, i_enable,  created_dt, created_ip, created_by) VALUES ('$t_course', '$t_ayear', '$t_course_id', '$t_academic',$ins_academic_year[$i],$ins_seats[$i], '$inspection_for[$i]','$ref_letter_no[$i], '$s_from_date', '$s_to_date', '$i_enable', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else if($e_id[$i] && $s_from_date)
  {
  $sql_query='UPDATE inspection_config_tb SET
  course_name= "'.$t_course.'",
  course_id= "'.$t_course_id.'",
  academic_year= "'.$t_ayear.'",
  academic_type= "'.$t_academic.'",
  inspection_for= "'.$inspection_for[$i].'",
  ins_academic_year= "'.$ins_academic_year[$i].'",
  seats= "'.$ins_seats[$i].'",
  ref_letter_no= "'.$ref_letter_no[$i].'",
  from_date= "'.$s_from_date.'",
  to_date= "'.$s_to_date.'",
  i_enable= "'.$i_enable.'",
  updated_by= "'.$a_username.'",
  updated_ip= "'.$a_user_ip.'",
  updated_dt = "'.$a_user_dt.'"
  where id ="'.$e_id[$i].'"';
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  }
  if($result)
  {
   ////////////Update Log///////////////
 //  $strt=$from_date_ref.' to '.$to_date_ref;
  $log_object=array($url_ref,'Update','Successful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are Updated...</div>';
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


$course_name_ref=$_POST['course_name'];

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
$academic_year_exam=$row_c_academic['exam_academic_year'];
$academic_year_array['EXAM']=explode(',',$academic_year_exam);

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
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

        $bstr='';
        if($total_batch_ref)
        $bstr='clearBatch(); ';

			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >

      <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
      <div class="modal-dialog">
      <div class="modal-content">
      <div class="modal-header">
      <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
      <h4 class="modal-title">Confirm</h4>
      </div>
      <div class="modal-body">
      Are you sure to delete...
      </div>
      <div class="modal-footer">
      <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
      <input type="hidden" id="confirm" name="confirm" value=""/>
      <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
      </div>
      </div>
      </div>
      </div>


       <section class="panel">
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Course & Academic year <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
               <select name="course_name" id="course_name" class="form-control"  onchange="<?PHP echo $bstr ?> this.form.submit();">
          <option value="">--Select Course--</option>
          <?PHP
     $ref_course_id='';
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';

           $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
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
                $a_year_temp1=explode('-',$academic_year_array[$course_name]);
               $a_year_1=$a_year_temp1[0];
                 if($full_part_time=='Full Time')
                $full_part_time='FT';
                else
                $full_part_time='PT';



              
            $ac_year=$academic_year_array[$course_name];

            if($course_name_ref==$c_id.'___'.$ac_year)
          {
           $ref_course_id=$c_id;
           $ref_academic_year=$ac_year;
           $ref_course_name=$course_name;
           $ref_academic_type='regular';
            echo '<option value="'.$c_id.'___'.$ac_year.'" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.'</option>';
          }
            else
            echo '<option value="'.$c_id.'___'.$ac_year.'">'.$degree_name.$department_name.' | '.$ac_year.'</option>';

   

          

               }

       	   ?>
      	 </select>
          </div>
      </div>
         <?PHP
         if($ref_course_name!='')
         {
         ?>
         <div class="form-group ">
         <div class="col-sm-10">
         <?PHP

         $inspection_for_array=array();
         $inspection_for_select_details='';
         $sql_dept="SELECT * FROM  inspection_name WHERE del=1  ORDER BY inspection_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_ins_for=$row_dept['inspection_for'];
         $r_id=$row_dept['id'];
         $r_ins_for=stripslashes($r_ins_for);
         $inspection_for_array[$r_id]=$r_ins_for;
         $inspection_for_select_details.='<option value="'.$r_id.'">'.$r_ins_for.'</option>';
         }

         $inspection_details='
      <input type="hidden" name="t_course" value="'.$ref_course_name.'" />
      <input type="hidden" name="t_course_id" value="'.$ref_course_id.'" />
      <input type="hidden" name="t_ayear" value="'.$ref_academic_year.'" />
      <input type="hidden" name="t_academic" value="'.$ref_academic_type.'" />
          <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable">
           <tr bgcolor="#CCCCCC">
           <td width="5%" >Sl No</td>
           <td width="20%" >Inspection for</td>
           <td width="30%" >Ref. Letter No</td>
           <td width="20%" >Admission Year</td>
           <td width="15%" >Seats</td>
           <td width="10%">From Date</td>
           <td width="10%">To Date</td>
           <td width="10%" >Completed</td>
            <td  width="5%" ></td>
           </tr>';
          $sql_section='SELECT * FROM  inspection_config_tb WHERE del=1 AND course_name="'.$ref_course_name.'" AND academic_year="'.$ref_academic_year.'" AND course_id="'.$ref_course_id.'" ORDER BY id ASC';
            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
            if((mysqli_num_rows($result_section))==0)
            {
            $inspection_details.='<tr>
             <td> 1 </td>
             <td><select name="inspection_for[]" class="form-control" id="inspection_for[]"><option value="">--Select--</option>'.$inspection_for_select_details.'</select></td>
             <td><input type="text" name="e_ins_ref_letter[]" id="e_ins_ref_letter[]" class="form-control" placeholder="Ref Letter No." /></td>
             <td><input type="text" name="e_ins_academic_year[]" id="e_ins_academic_year[]" class="form-control" placeholder="Insp Academic Year" /></td>
             <td><input type="text" name="e_seats[]" id="e_seats[]" class="form-control" placeholder="Seats" /></td>
             <td><input name="from_date[]" type="text" class="form-control calendar" id="from_date[]"  maxlength="10"  /></td>
             <td><input name="to_date[]" type="text" class="form-control calendar" id="to_date[]" /></td>
             
             <td><label><input name="i_enable[0]" type="checkbox"  id="i_enable_0" value="1" /> Yes </label></td>
             <td></td>
             </tr>';
            }
            else
            {
            $count=0;
         	   while(($row_section=mysqli_fetch_array($result_section))!=false)
         	   {
         		  $s_id=$row_section['id'];
         			$inspection_for=$row_section['inspection_for'];
         			$i_ref_letter_no=$row_section['ref_letter_no'];
         			$i_academic_year=$row_section['ins_academic_year'];
         			$i_seats=$row_section['seats'];
         			$i_enable=$row_section['i_enable'];
         			$from_date=$row_section['from_date'];
         		//	$from_date=$row_section['from_date'];
         			$to_date=$row_section['to_date'];
         			$exam_ext=$row_section['exam_external'];
         			$mark_option=$row_section['mark_option'];

                    
                if($from_date!='0000-00-00' && $from_date!='')
                $from_date=date('d-m-Y',strtotime($from_date));
                else
                $from_date='';

                if($to_date!='0000-00-00' && $to_date!='')
                $to_date=date('d-m-Y',strtotime($to_date));
                else
                $to_date='';

         			$inspection_for=stripslashes($inspection_for);
         			if($i_enable==1)
         			$i_enable=' checked="checked"';
         			else
         			$i_enable='';
 
 $inspection_for_str='';
                    foreach($inspection_for_array as $eid => $ename)
                    {
                         if($eid==$inspection_for)
                         $inspection_for_str.='<option value="'.$eid.'" selected>'.$ename.'</option>';
                         else
                         $inspection_for_str.='<option value="'.$eid.'">'.$ename.'</option>';
                    }
                    

         		$inspection_details.='<tr>
         	<td  >'.($count+1).'</td>
         	<td  ><select name="inspection_for[]" class="form-control" id="inspection_for[]"><option value="">--Select--</option>'.$inspection_for_str.'</select>
         		  <input name="e_id[]" type="hidden" class="form-control" id="e_id[]"  value="'.$s_id.'" /> </td>
         		  <td><input type="text" name="e_ins_ref_letter[]" id="e_ins_ref_letter[]" class="form-control" placeholder="Ref Letter No." value="'.$i_ref_letter_no.'" /></td>
         		  <td><input type="text" name="e_ins_academic_year[]" id="e_ins_academic_year[]" class="form-control" placeholder="Insp Academic Year" value="'.$i_academic_year.'" /></td>
             <td><input type="text" name="e_seats[]" id="e_seats[]" class="form-control" placeholder="Seats" value="'.$i_seats.'" /></td>
         	<td><input name="from_date[]" type="text" class="form-control calendar" id="from_date[]"  maxlength="10" value="'.$from_date.'" /></td>
             <td><input name="to_date[]" type="text" class="form-control calendar" id="to_date[]"  value="'.$to_date.'" /></td>
            
            

             

             
              
              
         		  <td  ><label><input name="i_enable['.$count.']" type="checkbox" id="i_enable_'.$count.'" value="1" '.$i_enable.'/> Yes </label></td>
               <td><a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$count.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$s_id.'\'"><i class="icon-trash " ></i></a> </td>
         		  </tr>';
         		$count++;
         	   }
         	   }
          $inspection_details.='</table>';

         echo $inspection_details;
     ?>

                                               </div>
                                               </div>
	   <div class="form-group">
                                    <div class="col-sm-10 text-right">
                                         <input name="button3" type="button" class="btn btn-sm btn-info" onclick="subject_addRow()" value="+" />  </div>
                                         </div>
     								   <div class="form-group"  id="f_status">
                                               <div class="col-sm-offset-2 col-sm-10">
                                                   <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
     											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                               </div>
                                           </div>
     <?PHP } ?>

<?PHP   echo $report ?>
        </div>
       </div>
       </section>







                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>

  <textarea id="ename_text" style="display:none; width:10px; height:10x" cols="1" rows="1"><?PHP echo htmlentities($inspection_for_select_details,ENT_QUOTES); ?></textarea>
<span id="update_script">  </span>
 <?PHP   echo $basic_js_details_array['basic']; ?>
   <script>
   $(function(){
    $('.multiple_check').change(function(){}).multipleSelect({ });
    setDatepicker("#from_date","#to_date");
 });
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
function subject_addRow()
     {
          var tbl = document.getElementById('mySampleTable');
          var lastRow = tbl.rows.length;
          var iteration = lastRow;
          var row = tbl.insertRow(lastRow);
		  var i=iteration-1;
		  var cellTwo = row.insertCell(0);
      cellTwo.innerHTML=iteration;

   
      var cellTwo = row.insertCell(1);
      cellTwo.innerHTML='<select name="inspection_for[]" class="form-control" id="inspection_for[]"><option value="">--Select--</option>'+document.getElementById('ename_text').value+'</select>';

      var cellTwo = row.insertCell(2);
      cellTwo.innerHTML='<input name="from_date[]" type="text" class="form-control calendar" id="from_date_'+i+'"  maxlength="10" />';

      var cellTwo = row.insertCell(3);
      cellTwo.innerHTML='<input name="to_date[]" type="text" class="form-control calendar" id="to_date_'+i+'"  maxlength="10" " />';

     

      var cellTwo = row.insertCell(4);
      cellTwo.innerHTML='<label><input name="i_enable['+i+']" type="checkbox" id="i_enable_'+i+'" value="1" /> Yes</label>';

		  var cellTwo = row.insertCell(5);

 setDatepicker("#from_date_"+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0   });

setDatepicker("#to_date_"+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0   });
 }
</script>
  </body>
</html>
