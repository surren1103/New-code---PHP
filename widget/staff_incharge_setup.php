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
    
           if($_POST['Submit']=='Update')
          {
              
                $s_id=$_POST['hd_course_id'];
                $r_id=$_POST['current_year'];
                $df_id=$_POST['t_id'];
                $academic_year=$_POST['hd_academic_year'];
                
                // print_r($_POST);
                // exit;
                
                $incharge_staff=$_POST['incharge_staff'];
                    for($i=0;$i<sizeof($r_id);$i++)
                    {
                
                      $f_s_id=addslashes($s_id);
                      $f_r_id=addslashes($r_id[$i]);
                	  $f_df_id=addslashes($df_id[$i]);
                 
                	
                     // $f_trans_yn=addslashes($trans_yn[$i]);
                      $f_incharge_staff=addslashes($incharge_staff[$i]);
                  
                        if($f_s_id)
                        {
                          if($f_df_id)
                          {
                    		
                            $result = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE student_incharge_tb SET
                                    incharge_staff= "'.$f_incharge_staff.'",
                                    updated_dt= "'.$a_user_dt.'",
                                    updated_ip= "'.$a_user_ip.'",
                                    updated_by= "'.$a_username.'"
                                    where id = "'.$f_df_id.'"');
                                     $url_update_add="Update";
                          }
                          else {
                    		 
                            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO student_incharge_tb( course_id,academic_year, current_year, incharge_staff,  created_dt, created_ip, created_by) VALUES ('$f_s_id','$academic_year', '$f_r_id', '$f_incharge_staff','$a_user_dt', '$a_user_ip', '$a_username')");
                             $url_update_add="Add";
                          }
                        }
                
                        if($result)
                          {
                        
                          ////////////Update Log///////////////
                          $log_object=array($url_ref,$url_update_add,'Successful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
                          insert_log($log_object);
                          $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
                          }
                          else
                          {
                        
                           ////////////Update Log///////////////
                          $log_object=array($url_ref,'Update','Unsuccessful',$st_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
                          insert_log($log_object);
                          $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';
                        
                          }
                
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
$semester_name_ref=$_POST['semester_name'];

// $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
// $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
// $row_c_academic=mysqli_fetch_array($result_c_academic);
// $c_reg=$row_c_academic['ug_academic_year'];
// $c_add=$row_c_academic['uga_academic_year']; 
// $academic_year_array['U.G']=(substr($c_add,0,4)>substr($c_reg,0,4)?$c_add:$c_reg);
// $academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
// $academic_year_array1['U.G']['regular']=$row_c_academic['ug_academic_year'];
// $academic_year_array1['U.G']['additional']=$row_c_academic['uga_academic_year'];
// $academic_year_array1['P.G']['additional']=$row_c_academic['pg_academic_year'];
// $academic_year_exam=$row_c_academic['exam_academic_year'];
// $academic_year_array['EXAM']=explode(',',$academic_year_exam);
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

$semester_arr=array("1"=>"I","2"=>"II","3"=>"III","4"=>"IV","5"=>"V");


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
.modal-dialog{ width:80%!important; }
.form-control[readonly] { width:100px!important; }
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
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
      <input type="hidden" id="confirm" name="confirm1" value=""/>
      <button class="btn btn-warning" type="submit" value="Confirm1" name="delete" >Confirm</button>
      </div>
      </div>
      </div>
      </div>

      <div class="form-group ">
          <label for="course_name" class="control-label col-sm-2">Course & Academic year <span class="text-danger" >*</span></label>
          <div class="col-sm-3">
             <select name="course_name" id="course_name" class="form-control"  onchange="this.form.submit();">
          <option value="">--Select Course--</option>
          <?PHP
          $ref_course_id='';
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_batch='';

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
                 if($full_part_time=='Full Time')
                $full_part_time='FT';
                else
                $full_part_time='PT';
               if($year_of_start<ATT_EOS)
               $year_of_start=ATT_EOS;
                 
                 echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Regular">'; 
                 
                $a_year_temp1=explode('-',$academic_year_array[$course_name]['regular']);
                $a_year_1=$a_year_temp1[0];
                for($i=$a_year_1;$i>=$year_of_start;$i--)
                {
                    $ac_year=($i+1).'-'.($i+2); 
                    if($course_name_ref==$c_id.'___'.$ac_year.'___regular')
                    {
                    $ref_course_id=$c_id;
                    $ref_academic_year=$ac_year;
                    $ref_course_name=$course_name;
                    $ref_academic_batch='regular';
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' | Regular</option>';
                    }
                    else
                    echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                }
                 
            echo '</optgroup>';
                 
                 if($academic_year_array[$course_name]['additional']){
                     echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$full_part_time.$self_finance_label.' | Additional">';  
                    $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
                    $a_year_1=$a_year_temp1[0];
                    for($i=$a_year_1;$i>=$year_of_start;$i--)
                    {
                        $ac_year=$i.'-'.($i+1); 
                        if($course_name_ref==$c_id.'___'.$ac_year.'___additional')
                        {
                        $ref_course_id=$c_id;
                        $ref_academic_year=$ac_year;
                        $ref_course_name=$course_name;
                        $ref_academic_batch='additional';
                        echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' | Additional</option>';
                        }
                        else
                        echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.'</option>'; 
                    }
                 }

            echo '</optgroup>';
               }
               ?>
           </select>
          </div>
      </div>
      <?PHP
      $staff_str='';
          $staff_data=array();
          $staff_id_arr=array();
          
          
          $staff_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id,staff_name,staff_initial,staff_title,staff_id FROM staff_profile_tb where del=1 AND (job_category='255' OR job_category='271') AND (releaving_date='0000-00-00' OR releaving_date>DATE(NOW()))");
          if(mysqli_num_rows($staff_sel)>0)
          {
              while(($staff_res=mysqli_fetch_array($staff_sel))!=false)
              {
                  $sid=$staff_res[0];
                  $staff_name=$staff_res[1];
                  $staff_initial=$staff_res[2];
                  $staff_title=$staff_res[3];
                  $staff_id=$staff_res[4];
                  
                  $staff_name=$staff_title.".".$staff_name." ".$staff_initial;
                  $staff_data[$sid]=$staff_name;
                  $staff_id_arr[$sid]=$staff_id;
                  $staff_str.='<option value="'.$sid.'">'.$staff_name.'</option>';
              }
          }
      if($ref_academic_year!='' && $ref_course_id!='')
      {
      ?>
      <div class="form-group ">
         
          <div class="col-sm-12">
            <?PHP
            $a_year_temp=$ref_academic_year;
              $course_name=$ref_course_name;
              $degree_name=$ref_course_id;
              
               $subject_details='
          <input name="hd_academic_year" id="hd_academic_year" type="hidden" value="'.$ref_academic_year.'"/>
          
          <input name="hd_course_id" id="hd_course_id" type="hidden" value="'.$ref_course_id.'"/>
          <table  border="0" cellspacing="0" cellpadding="5" id="mySampleTable" class="table table-bordered" style="width:50%">
                  <tr bgcolor="#CCCCCC">
          		      <td width="5%" nowrap="nowrap" >Year</td>
          	        <td width="10%" nowrap="nowrap" >Staff Name</td>
                    
                  </tr>';
              
          $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
          $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
          $row_section=mysqli_fetch_array($result_section);
         	$c_id=$row_section['id'];
         	$total_semester=$row_section['total_semester'];
         	if($course_name=='U.G')
         	{
         	   $total_semester=5; 
         	}
         	$counter=0;
         	for($i=1;$i<=$total_semester;$i++)
         	{
        //  	if($semester_name_ref==$i)
        //  	echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="this.form.submit()" checked> '.$i.' &nbsp; </label>';
        //  	else
        //  	echo '<label><input name="semester_name" type="radio" id="semester_name"  value="'.$i.'" onclick="this.form.submit()"> '.$i.' &nbsp; </label>';
         	$sql_sub="SELECT * FROM student_incharge_tb WHERE del=1 AND academic_year='$a_year_temp' AND course_id='$degree_name' AND current_year='$i'  ";
         	$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
         	$isid="";
         	$istaff_id="";
         	
              if(mysqli_num_rows($result_sub)>0)
              {
                  $staff_incharge_res=mysqli_fetch_array($result_sub);
                  $isid=$staff_incharge_res['id'];
                  $istaff_id=$staff_incharge_res['incharge_staff'];
              }
              
                $staff_data_str='';
                foreach($staff_data as $sdid=>$sdname)
                {
                    $selected="";
                    
                    if($sdid==$istaff_id)
                    {
                       $selected="selected"; 
                    }
                    $staff_data_str.='<option value="'.$sdid.'" '.$selected.'>'.$staff_id_arr[$sdid].' | '.$sdname.'</option>';
                }
                
                $incharge_staff_check='';
                if($isid)
                {
                   $incharge_staff_check=' <input name="t_id[]" id="t_id" type="hidden" value="'.$isid.'"/>';
                }
                
                 $subject_details.='
          
                  <tr>
                    <td>'.$semester_arr[$i].' Year
                    '.$incharge_staff_check.'
                    <input name="current_year[]" id="current_year" type="hidden" value="'.$i.'"/>
                    </td>
                    <td><select name="incharge_staff['.$counter.']" class="form-control multiple_check">
                    <option value="">--Select Staff--</option>
                    '.$staff_data_str.'</select></td>
                </tr>
                  
                  '; 
         	$counter++;
         	}

         	 ?>

          </div>
      </div>


      <?PHP
    //   if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''   && $semester_name_ref!='')
    //   {
      
    //   $semester_name=$semester_name_ref;


    //       $sql_sub="SELECT * FROM student_incharge_tb WHERE del=1 AND academic_year='$a_year_temp' AND course_id='$degree_name' AND current_year='$semester_name'  ";
          
          
    //     //   echo $sql_sub;
    //       $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
    //       if(mysqli_num_rows($result_sub)>0)
    //       {
    //         $subject_details='
    //       <input name="hd_academic_year" id="hd_academic_year" type="hidden" value="'.$ref_academic_year.'"/>
    //       <input name="hd_current_year" id="hd_current_year" type="hidden" value="'.$semester_name.'"/>
    //       <input name="hd_course_id" id="hd_course_id" type="hidden" value="'.$ref_course_id.'"/>
    //       <table  border="0" cellspacing="0" cellpadding="5" id="mySampleTable" class="table table-bordered">
    //               <tr bgcolor="#CCCCCC">
    //       		      <td width="5%" nowrap="nowrap" >S.No</td>
    //       	        <td width="10%" nowrap="nowrap" >Staff Name</td>
                    
    //               </tr>';  
    //             $counter=0;
                  
    //         while(($staff_incharge_res=mysqli_fetch_array($result_sub))!=false)
    //         {
    //             $isid=$staff_incharge_res['id'];
    //             $istaff_id=$staff_incharge_res['incharge_staff'];
                
                
    //             $counter++;
    //             $subject_details.='<tr>
    //                 <td>'.$counter.'
    //                 <input name="t_id[]" id="t_id" type="hidden" value="'.$isid.'"/>
    //                 </td>
    //                 <td><select name="incharge_staff[]" class="form-control">'.$staff_data_str.'</select></td>
    //             </tr>';
                
    //         }
    //         $subject_details.='</table>';
    //       }
    //       else
    //       { 
    //          $subject_details='
    //       <input name="hd_academic_year" id="hd_academic_year" type="hidden" value="'.$ref_academic_year.'"/>
    //       <input name="hd_current_year" id="hd_current_year" type="hidden" value="'.$semester_name.'"/>
    //       <input name="hd_course_id" id="hd_course_id" type="hidden" value="'.$ref_course_id.'"/>
    //       <table  border="0" cellspacing="0" cellpadding="5" id="mySampleTable" class="table table-bordered">
    //               <tr bgcolor="#CCCCCC">
    //       		      <td width="5%" nowrap="nowrap" >S.No</td>
    //       	        <td width="10%" nowrap="nowrap" >Staff Name</td>
                    
    //               </tr>';  
    
    
    //         $subject_details.='<tr>
    //                 <td>1</td>
    //                 <td><select name="incharge_staff[]" class="form-control">'.$staff_str.'</select></td>
    //             </tr>
    //             </table>
    //             ';
    
    
    
    
    
    
    //       }
      



    //   }
      

      ?>




        <div class="form-group "><div class="col-sm-12"><?PHP echo $subject_details; ?></table></div></div>

        <div class="form-group " style="display:none"><div class="col-sm-12 text-right"><input name="button3" type="button" class="btn btn-sm btn-info" onclick="subject_addRow()" value="Add Row" /> </div></div>

        <div class="form-group"  id="f_status">
                              <div class="col-sm-offset-2 col-sm-10">


                                  <button class="btn btn-danger" name="Submit" type="submit" value="Update">Save</button>
                                  <button class="btn btn-default" type="reset" style="display:none">Reset</button>
            <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                              </div>
                          </div>

       	 <?PHP 
         }?>






                    </form>
                </div>
      <?PHP   echo $report ?>
      </div>
        </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<textarea id="category_text" style="display:none; width:10px; height:10x" cols="1" rows="1"><?PHP echo htmlentities($staff_str,ENT_QUOTES); ?></textarea>






   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
<script>
function subject_addRow()
{
    var tbl = document.getElementById('mySampleTable');
    var lastRow = tbl.rows.length;

    var iteration = lastRow;
    var row = tbl.insertRow(lastRow);
    row.style.verticalAlign ='top';
    var i=iteration-1;

    var cellTwo = row.insertCell(0);
    
    cellTwo.innerHTML=iteration;


    


    var cellTwo = row.insertCell(1);
    cellTwo.innerHTML='<select name="incharge_staff[]" id="incharge_staff[]" class="form-control" >'+document.getElementById('category_text').value+'</select>';

    


   

}






function texam_addRow(tid)
{
  var alpha_array=new Array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z");
  var tbl = document.getElementById('mymarkTable_'+tid);
  var lastRow = tbl.rows.length;
  var iteration = lastRow;
  var row = tbl.insertRow(lastRow);
  row.style.verticalAlign ='top';
  var i=iteration-1;
  var msubid=document.getElementsByName('sub_id[]');
  var hsubid=document.getElementsByName('hd_tm_sub_id_'+tid+'[]');
  var lastval=hsubid[(hsubid.length)-1].value;
  var indx=alpha_array.indexOf(lastval);
  var newval=alpha_array[(indx+1)];
  var fsubid=msubid[tid].value+''+newval;

  var cellTwo = row.insertCell(0);
  cellTwo.innerHTML='<select name="tmsub_cat_'+tid+'[]" id="tmsub_cat_'+tid+'[]" class="form-control">'+document.getElementById('type_text').value+'</select>';

  var cellTwo = row.insertCell(1);
  cellTwo.innerHTML='<input name="tm_sub_id_'+tid+'[]" readonly type="text" class="form-control " id="tm_sub_id_'+tid+'[]" size="8" maxlength="70" value="'+fsubid+'"/><input name="hd_tm_sub_id_'+tid+'[]" type="hidden" value="'+newval+'" />';

  var cellTwo = row.insertCell(2);
  cellTwo.innerHTML='<input name="tmsub_name_'+tid+'[]" type="text" class="form-control" id="tmsub_name_'+tid+'[]" />';

  var cellTwo = row.insertCell(3);
  cellTwo.innerHTML='<input name="tmsub_sname_'+tid+'[]" type="text" class="form-control" id="tmsub_sname_'+tid+'[]" />';

  var cellTwo = row.insertCell(4);
  cellTwo.innerHTML='<select name="esub_department_'+tid+'_'+i+'[]" id="esub_department_'+tid+'_'+i+'" class="form-control" multiple="multiple" >'+document.getElementById('department_text').value+'</select>';

  var cellTwo = row.insertCell(5);
  cellTwo.innerHTML='<input name="tm_imax_'+tid+'[]"   type="text" class="form-control " id="tm_imax_'+tid+'[]"  maxlength="3" />';

  var cellTwo = row.insertCell(6);
  cellTwo.innerHTML='<input name="tm_vmax_'+tid+'[]"   type="text" class="form-control " id="tm_vmax_'+tid+'[]"  maxlength="3" />';

  var cellTwo = row.insertCell(7);
  cellTwo.innerHTML='<input name="tm_emax_'+tid+'[]"   type="text" class="form-control " id="tm_emax_'+tid+'[]"  maxlength="3" />';

  var cellTwo = row.insertCell(8);
  cellTwo.innerHTML='<input name="tm_pmark_'+tid+'[]"   type="text" class="form-control " id="tm_pmark_'+tid+'[]"  maxlength="3" />';

  var cellTwo = row.insertCell(9);
  cellTwo.innerHTML='<select name="eroom_no_'+tid+'[]" id="eroom_no_'+tid+'[]" class="form-control"><option value="">--Sel--</option>'+document.getElementById('eroom_no_text').value+'</select>';

    $('#esub_department_'+tid+'_'+i).multipleSelect({ });
}

/////////////////////Remove Row////////////////////////////
function texam_deleteRow(tid)
{
    // grab the element again!
    var tbl = document.getElementById('mymarkTable_'+tid);
    // grab the length!
    var lastRow = tbl.rows.length;
    if (lastRow > 2){
    var r=confirm("Confirm to remove!");
    if (r==true)
    {
     tbl.deleteRow(lastRow-1);  }
    }
}

 $(document).ready(function() {
   $('.multiple_check').multipleSelect({
          single: true,
          allowClear: true, 
        filter:true
              // Disable multiple selectio
       
   });
 });
</script>
  </body>
</html>
