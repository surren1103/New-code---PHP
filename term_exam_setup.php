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
  $sql_query='UPDATE cia_setup SET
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

  $exam_name=$_POST['exam_name'];
  $e_id=$_POST['e_id'];
  $t_exam_int=$_POST['exam_int'];
  $t_exam_viva=$_POST['exam_viva'];
  $t_exam_ext=$_POST['exam_ext'];
  $t_mark_option=$_POST['mark_option'];
  $t_exam_status=$_POST['exam_status'];
  $t_exam_fn_session=$_POST['fn_session'];
  $t_exam_an_session=$_POST['an_session'];
  $frm_date=$_POST['frm_date'];
  $to_date=$_POST['to_date'];
  $t_session_time=$_POST['session_time'];


  $t_course=addslashes($t_course);
  $t_ayear=addslashes($t_ayear);
  $t_academic=addslashes($t_academic);



  for($i=0;$i<sizeof($exam_name);$i++)
  {
  $exam_name[$i]=addslashes($exam_name[$i]);
  $e_id[$i]=addslashes($e_id[$i]);
  $exam_status=addslashes($t_exam_status[$i]);
  $mark_option=addslashes($t_mark_option[$i]);
  $exam_int=addslashes($t_exam_int[$i]);
  $exam_viva=addslashes($t_exam_viva[$i]);
  $exam_ext=addslashes($t_exam_ext[$i]);
  $exam_fn_session=addslashes($t_exam_fn_session[$i]);
  $exam_an_session=addslashes($t_exam_an_session[$i]);
  $s_frm_date=addslashes($frm_date[$i]);
  $s_to_date=addslashes($to_date[$i]);
  $s_session_time=addslashes($t_session_time[$i]);
  
  if($s_frm_date)
  $s_frm_date=date('Y-m-d',strtotime($s_frm_date));
  if($s_to_date)
  $s_to_date=date('Y-m-d',strtotime($s_to_date));
  
  

  if($e_id[$i]=='' && $exam_name[$i])
  {
  $sql_query="INSERT INTO cia_setup( course_name, academic_year, academic_type, exam_name, mark_option, exam_internal, exam_viva, exam_external, exam_status,session_fn,session_an,pap_eva_frm,pap_eva_to,pap_eva_time,  created_dt, created_ip, created_by) VALUES ('$t_course', '$t_ayear', '$t_academic', '$exam_name[$i]', '$mark_option', '$exam_int', '$exam_viva', '$exam_ext', '$exam_status', '$exam_fn_session', '$exam_an_session','$s_frm_date','$s_to_date','$s_session_time', '$a_user_dt', '$a_user_ip', '$a_username') ";
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  else if($e_id[$i])
  {
  $sql_query='UPDATE cia_setup SET
  course_name= "'.$t_course.'",
  academic_year= "'.$t_ayear.'",
  academic_type= "'.$t_academic.'",
  exam_name= "'.$exam_name[$i].'",
  mark_option= "'.$mark_option.'",
  exam_internal= "'.$exam_int.'",
  exam_viva= "'.$exam_viva.'",
  exam_external= "'.$exam_ext.'",
  exam_status= "'.$exam_status.'",
  session_fn= "'.$exam_fn_session.'",
  session_an= "'.$exam_an_session.'",
  pap_eva_frm= "'.$s_frm_date.'",
  pap_eva_to= "'.$s_to_date.'",
  pap_eva_time= "'.$s_session_time.'",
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
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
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
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';

           $sql_section='SELECT DISTINCT(course_name) FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);

             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $course_name=$row_section['course_name'];

                $sql_yos=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT year_of_start FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$course_name.'" AND year_of_start>2000 ORDER BY year_of_start ASC'));
                $year_of_start=$sql_yos[0];
                echo '<optgroup label="'.$course_name.' | Regular">';
                 
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['regular']);
               $a_year_1=$a_year_temp1[0];
                 
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1);
               if($academic_year_array[$course_name]['regular']==$ac_year || in_array($ac_year,$academic_year_array['EXAM'])==true)
               {
                  if($course_name_ref==$course_name.'___'.$ac_year.'___regular')
                {
                 $ref_academic_year=$ac_year;
                 $ref_course_name=$course_name;
                 $ref_academic_type='regular';
                echo '<option value="'.$course_name.'___'.$ac_year.'___regular" selected="selected">'.$course_name.' | '.$ac_year.' (Regular)</option>';
                }
                else
                echo '<option value="'.$course_name.'___'.$ac_year.'___regular">'.$course_name.' | '.$ac_year.' (Regular)</option>';

               }
               }
            echo '</optgroup>';
                    
               if($course_name=='U.G'){     
                    echo '<optgroup label="'.$course_name.' | Additional">';
                 
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
               $a_year_1=$a_year_temp1[0];
                 
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=$i.'-'.($i+1);
               if($academic_year_array[$course_name]['additional']==$ac_year || in_array($ac_year,$academic_year_array['EXAM'])==true)
               {
                 if($course_name_ref==$course_name.'___'.$ac_year.'___additional')
              {
               $ref_academic_year=$ac_year;
               $ref_course_name=$course_name;
               $ref_academic_type='additional';
              echo '<option value="'.$course_name.'___'.$ac_year.'___additional" selected="selected">'.$course_name.' | '.$ac_year.' (Additional)</option>';
              }
                else
                echo '<option value="'.$course_name.'___'.$ac_year.'___additional">'.$course_name.' | '.$ac_year.' (Additional)</option>';

               }
                }
            echo '</optgroup>';
               }
                    
                    
                     
                 
               }
               ?>
           </select>
             </div>
         </div>
         <?PHP
         if($ref_academic_year!='' && $ref_course_name!='' && $ref_academic_type!='')
         {
         ?>
         <div class="form-group ">
         <div class="col-sm-12">
         <?PHP

         $exam_name_array=array();
         $exam_name_select_details='';
         $sql_dept="SELECT * FROM  cia_exam_name WHERE del=1  ORDER BY exam_order ASC";
         $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_dept);
         while(($row_dept=mysqli_fetch_array($result_dept))!=false)
         {
         $r_e_name=$row_dept['exam_name'];
         $r_exam_month=$row_dept['exam_month'];
         $r_id=$row_dept['id'];
         $r_e_name=stripslashes($r_e_name).($r_exam_month?" ($r_exam_month)":'');
         $exam_name_array[$r_id]=$r_e_name;
         $exam_name_select_details.='<option value="'.$r_id.'">'.$r_e_name.'</option>';
         }

          $subject_details='
      <input type="hidden" name="t_course" value="'.$ref_course_name.'" />
      <input type="hidden" name="t_ayear" value="'.$ref_academic_year.'" />
      <input type="hidden" name="t_academic" value="'.$ref_academic_type.'" />
          <table width="100%" border="1" cellspacing="0" cellpadding="5" class="table table-bordered" id="mySampleTable" style="text-align:center;">
           <tr bgcolor="#CCCCCC">
           
           <td width="3%" rowspan="2">#</td>
           <td width="24%" rowspan="2"> Exam Name</td>
           <td width="5%" rowspan="2"> Internal</td>
           <td width="5%" rowspan="2"> Viva</td>
           <td width="5%" rowspan="2"> Theory/<br>Clinical</td>
           <td width="8%" rowspan="2"> Marks Same<br>as Config</td>
           
           <td colspan="2">Exam Session Time</td>
           
           <td colspan="3">Center Evaluvation</td>
           
           <td width="7%" rowspan="2"> Completed</td>
            <td  width="5%" rowspan="2">S</td>
           </tr>
           <tr bgcolor="#CCCCCC">
           <td width="10%" >Forenoon</td>
           <td width="10%" >Afternoon</td>
           <td width="5%" >From Date</td>
           <td width="5%" >To Date</td>
           <td width="15%" >Time</td>
           </tr>
           ';
          $sql_section='SELECT * FROM  cia_setup WHERE del=1 AND course_name="'.$ref_course_name.'" AND academic_year="'.$ref_academic_year.'" AND academic_type="'.$ref_academic_type.'" ORDER BY id ASC';
            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
            if((mysqli_num_rows($result_section))==0)
            {
            $subject_details.='<tr>
             <td> 1 </td>
             <td><select name="exam_name[]" class="form-control" id="exam_name[]"><option value="">--Select--</option>'.$exam_name_select_details.'</select></td>
             <td bgcolor="#F4F4F4"><label><input name="exam_int[0]" type="checkbox" id="exam_int_0" value="1" checked /> Yes </label></td>
             <td bgcolor="#F4F4F4"><label><input name="exam_viva[0]" type="checkbox" id="exam_viva_0" value="1" checked /> Yes </label></td>
             <td bgcolor="#F4F4F4"><label><input name="exam_ext[0]" type="checkbox" id="exam_ext_0" value="1" checked /> Yes </label></td>
             <td><label><input name="mark_option[0]" type="checkbox" id="mark_option_0" value="1" checked/> Yes </label></td>
             <td><input type="text" name="fn_session[0]" id="fn_session_0" class="form-control"/></td>
             <td><input type="text" name="an_session[0]" id="an_session_0" class="form-control"/></td>
             <td><input type="text" name="frm_date[0]" id="frm_date_0" class="form-control calendar"/></td>
             <td><input type="text" name="to_date[0]" id="to_date_0" class="form-control calendar"/></td>
             <td><input type="text" name="session_time[0]" id="session_time_0" class="form-control"/></td>
             <td><label><input name="exam_status[0]" type="checkbox"  id="exam_status_0" value="1" /> Yes </label></td>
             <td></td>
             </tr>';
            }
            else
            {
            $count=0;
         	   while(($row_section=mysqli_fetch_array($result_section))!=false)
         	   {
         		  $s_id=$row_section['id'];
         			$exam_name=$row_section['exam_name'];
         			$exam_status=$row_section['exam_status'];
         			$exam_int=$row_section['exam_internal'];
         			$exam_viva=$row_section['exam_viva'];
         			$exam_ext=$row_section['exam_external'];
         			$mark_option=$row_section['mark_option'];
         			$session_fn=$row_section['session_fn'];
         			$session_an=$row_section['session_an'];
         			$frm_date=$row_section['pap_eva_frm'];
         			$to_date=$row_section['pap_eva_to'];
         			$session_time=$row_section['pap_eva_time'];
         			
         			
         			if($frm_date!='0000-00-00' && $frm_date!='')
              $frm_date=date('d-m-Y',strtotime($frm_date));
              else
              $frm_date='';
              
              if($to_date!='0000-00-00' && $to_date!='')
              $to_date=date('d-m-Y',strtotime($to_date));
              else
              $to_date='';

         			$exam_name=stripslashes($exam_name);
         			if($exam_status==1)
         			$exam_status=' checked="checked"';
         			else
         			$exam_status='';

                    $exam_name_str='';
                    foreach($exam_name_array as $eid => $ename)
                    {
                         if($eid==$exam_name)
                         $exam_name_str.='<option value="'.$eid.'" selected>'.$ename.'</option>';
                         else
                         $exam_name_str.='<option value="'.$eid.'">'.$ename.'</option>';
                    }

         		$subject_details.='<tr>
         		<td  > '.($count+1).' </td>
            <td  ><select name="exam_name[]" class="form-control" id="exam_name[]"><option value="">--Select--</option>'.$exam_name_str.'</select>
         		  <input name="e_id[]" type="hidden" class="form-control" id="e_id[]"  value="'.$s_id.'" /> </td>

              <td bgcolor="#F4F4F4"><label><input name="exam_int['.$count.']" type="checkbox" id="exam_int_'.$count.'" value="1" '.($exam_int==1?'checked':'').' /> Yes </label> </td>
              <td bgcolor="#F4F4F4"><label><input name="exam_viva['.$count.']" type="checkbox" id="exam_viva_'.$count.'" value="1" '.($exam_viva==1?'checked':'').' /> Yes </label> </td>
              <td bgcolor="#F4F4F4"><label><input name="exam_ext['.$count.']" type="checkbox" id="exam_ext_'.$count.'" value="1" '.($exam_ext==1?'checked':'').' /> Yes </label> </td>

              <td><label><input name="mark_option['.$count.']" type="checkbox" id="mark_option_'.$count.'" value="1"  '.($mark_option==1?'checked':'').' /> Yes </label></td>
         		  
         		  <td><input type="text" name="fn_session['.$count.']" id="fn_session_'.$count.'" class="form-control" value="'.htmlentities($session_fn,ENT_QUOTES).'"/></td>
             <td><input type="text" name="an_session['.$count.']" id="an_session_'.$count.'" class="form-control" value="'.htmlentities($session_an,ENT_QUOTES).'"/></td>
             <td bgcolor="#F4F4F4"><input type="text" name="frm_date['.$count.']" id="frm_date_'.$count.'" class="form-control calendar" value="'.$frm_date.'"/></td>
             <td bgcolor="#F4F4F4"><input type="text" name="to_date['.$count.']" id="to_date_'.$count.'" class="form-control calendar" value="'.$to_date.'"/></td>
             <td bgcolor="#F4F4F4"><input type="text" name="session_time['.$count.']" id="session_time_'.$count.'" class="form-control" value="'.htmlentities($session_time,ENT_QUOTES).'"/></td>
             <td  ><label><input name="exam_status['.$count.']" type="checkbox" id="exam_status_'.$count.'" value="1" '.$exam_status.'/> Yes </label></td>
               <td><a class="btn btn-sm btn-danger padding_8" title="Trash" id="inline_delete_'.$count.'" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$s_id.'\'"><i class="icon-trash " ></i></a> </td>
         		  </tr>';
         		$count++;
         	   }
         	   }
          $subject_details.='</table>';

         echo $subject_details;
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

  <textarea id="ename_text" style="display:none; width:10px; height:10x" cols="1" rows="1"><?PHP echo htmlentities($exam_name_select_details,ENT_QUOTES); ?></textarea>
<span id="update_script">  </span>
<?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>
<script>
$(document).ready(function() {
  $(".calendar").datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0   });
  
});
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
      cellTwo.innerHTML='<select name="exam_name[]" class="form-control" id="exam_name[]"><option value="">--Select--</option>'+document.getElementById('ename_text').value+'</select>';

      var cellTwo = row.insertCell(2);
      cellTwo.style.backgroundColor="#F4F4F4";
      cellTwo.innerHTML='<label><input name="exam_int['+i+']" type="checkbox" id="exam_int_'+i+'" value="1" checked/> Yes</label>';

      var cellTwo = row.insertCell(3);
      cellTwo.style.backgroundColor="#F4F4F4";
      cellTwo.innerHTML='<label><input name="exam_viva['+i+']" type="checkbox" id="exam_viva_'+i+'" value="1" checked/> Yes</label>';

      var cellTwo = row.insertCell(4);
      cellTwo.style.backgroundColor="#F4F4F4";
      cellTwo.innerHTML='<label><input name="exam_ext['+i+']" type="checkbox" id="exam_ext_'+i+'" value="1" checked/> Yes</label>';

      var cellTwo = row.insertCell(5);
      cellTwo.innerHTML='<label><input name="mark_option['+i+']" type="checkbox" id="mark_option_'+i+'" value="1" checked/> Yes</label>';


      var cellTwo = row.insertCell(6);
      cellTwo.innerHTML='<input name="fn_session['+i+']" type="text" id="fn_session_'+i+'"/>';


      var cellTwo = row.insertCell(7);
      cellTwo.innerHTML='<input name="an_session['+i+']" type="text" id="an_session_'+i+'" />';


      var cellTwo = row.insertCell(8);
      cellTwo.style.backgroundColor="#F4F4F4";
      cellTwo.innerHTML='<input name="frm_date['+i+']" type="text" class="form-control calendar" id="frm_date_'+i+'"/>';


      var cellTwo = row.insertCell(9);
      cellTwo.style.backgroundColor="#F4F4F4";
      cellTwo.innerHTML='<input name="to_date['+i+']" type="text" class="form-control calendar" id="to_date_'+i+'" />';


      var cellTwo = row.insertCell(10);
      cellTwo.style.backgroundColor="#F4F4F4";
      cellTwo.innerHTML='<input name="session_time['+i+']" type="text" id="session_time_'+i+'" />';
      
      
      var cellTwo = row.insertCell(11);
      cellTwo.innerHTML='<label><input name="exam_status['+i+']" type="checkbox" id="exam_status_'+i+'" value="1" /> Yes</label>';

		  var cellTwo = row.insertCell(12);

      $("#frm_date_"+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0   });
      $("#to_date_"+i).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0   });


 }
</script>
  </body>
</html>
