<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
$edit_row_id=$_POST['edit_row_id'];
/*** F5 ****/
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
$_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/ 

    
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];


$sql_query='UPDATE internship_att_roster SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where ref_id = "'.$confirm.'" AND del=1';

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
if($_POST['delete']=='GDelete')
{ 
    $edit_row_id=$_POST['edit_row_id'];
    $confirm=$_POST['confirm'];

    $edit_row_id=addslashes($edit_row_id); 
    $confirm=addslashes($confirm); 

    $sql_query='UPDATE internship_att_roster SET
    del= "0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where ref_id= "'.$edit_row_id.'" AND id = "'.$confirm.'"';
   
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_query);
    if($result)
    {
        $report='<div class="alert alert-success fade in" id="f_status"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are deleted...</div>';
        ///////////////Update Log////////////////
        $log_object=array($url_ref, 'Delete', 'Successful',  $confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
        insert_log($log_object);
    }
    else
    {
        $report='<div class="alert alert-block alert-danger fade in" id="f_status"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Delete', 'Unsuccessful', $confirm, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
        insert_log($log_object);
    }
}
else if($_POST['Submit']=='Update')
{
$edit_row_id=$_POST['edit_row_id']; 
$g_id=$_POST['g_id']; 
		$from_date=$_POST['from_date'];
		$to_date=$_POST['to_date'];
		$from_time=$_POST['from_time'];
		$to_time=$_POST['to_time']; 
        $troom_no=$_POST['room_no'];
		$student_list=$_POST['student_list']; 
    $department=$_POST['department']; 
    
             

	 $edit_row_id=addslashes($edit_row_id);
        $student_list=addslashes($student_list);

		if($edit_row_id){

			for($i=0;$i<sizeof($from_date);$i++)
			{ 
				$from_date_ref='';
				if($from_date[$i])
				$from_date_ref=date('Y-m-d',strtotime($from_date[$i]));
				$to_date_ref='';
				if($to_date[$i])
				$to_date_ref=date('Y-m-d',strtotime($to_date[$i]));

				$from_time_ref=addslashes($from_time[$i]);
				$to_time_ref=addslashes($to_time[$i]);
				$room_no_ref=addslashes($troom_no[$i]);
                $final_dept=$department[$i];

                 
				if($g_id[$i]=='' && $final_dept && $from_date_ref && $to_date_ref && $room_no_ref )
				{
				$sql="INSERT INTO internship_att_roster( ref_id, student_list, department, from_date, to_date,  from_time,  to_time, room_no, created_dt, created_ip, created_by) VALUES ('$edit_row_id', '$student_list', '$final_dept', '$from_date_ref', '$to_date_ref',  '$from_time_ref', '$to_time_ref', '$room_no_ref', '$a_user_dt', '$a_user_ip', '$a_username')";
				$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql);
				}
				else if(is_numeric($g_id[$i]))
				{
				$sql = 'UPDATE internship_att_roster SET
                ref_id= "'.$edit_row_id.'", 
                student_list="'.$student_list.'", 
                department="'.$final_dept.'", 
				from_date= "'.$from_date_ref.'",
				to_date= "'.$to_date_ref.'", 
				from_time= "'.$from_time_ref.'", 
				to_time= "'.$to_time_ref.'",
                room_no= "'.$room_no_ref.'",
				del="1",
				updated_dt= "'.$a_user_dt.'",
				updated_ip= "'.$a_user_ip.'",
				updated_by= "'.$a_username.'"
				where id = "'.$g_id[$i].'"';
				$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql);
				}
			}
		}


		if($result)
		{

		////////////Update Log///////////////
		$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
		insert_log($log_object);
		$report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
		}
		else
		{

		////////////Update Log///////////////
		$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
		insert_log($log_object);
		$report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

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
}
if(sizeof($_POST['update'])>0)
{
$update=$_POST['update'];
foreach($update as $edit_row_id)
break;
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];
 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP     echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>

	<script>


	</script>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP   require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP   require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP   echo $breadcrumb_details ;	?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body">

					  <?PHP   if($edit_row_id=='')
					  { ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


							 <div class="form-group ">

                                          <div class="col-sm-6">

										   
                                          </div>

										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP

										
                                        $sql_section_region="SELECT ref_id FROM internship_att_roster  WHERE del=1  GROUP BY ref_id "; 
										  $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
										  $limit=20;
										  $start=0;
										  $page=$_REQUEST['page'];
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
                          <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr> 
                                <th>Date </th>  
                                <th></th> 
                              </tr>
                            </thead>
                            <tbody>
		<?PHP 
                       
        $sql_sroom='SELECT * FROM rooms_tb WHERE  del=1   ORDER BY room_name ASC';
        $result_sroom=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sroom); 
        $block_details_array=array();
        while(($row_sroom=mysqli_fetch_array($result_sroom))!=false)
        {
            $r_room_id=$row_sroom['id'];
            $r_room_name= $row_sroom['room_name'];
            $r_room_name=stripslashes($r_room_name);
            $block_details_array[$r_room_id]=$r_room_name; 
        }
    
        $department_array=array();
        $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
        while(($row_section=mysqli_fetch_array($sql_section))!=false)
        {
        $a_id=$row_section['id'];
        $category_name=$row_section['category_name'];
        $department_array[$a_id]=$category_name; 
        }
     
     $sql_query="INSERT INTO internship_att_roster(ref_id, student_list, department, from_date, to_date, from_time, to_time,  room_no, created_dt, created_ip, created_by) VALUES ('$att_ref_id', '$student_list', '$final_dept', '$final_fdate', '$final_tdate', '$final_ftime', '$final_ttime', '$final_rno',  '$a_user_dt', '$a_user_ip', '$a_username') ";
    
    
        $sql_section_region="SELECT ref_id, GROUP_CONCAT(CONCAT(from_date ,' - ', to_date, ' - ', room_no,' - ',department) SEPARATOR ',') FROM internship_att_roster  WHERE del=1  GROUP BY ref_id ORDER BY from_date DESC LIMIT $start,$limit"; 
		$result_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region);
 $row_count= mysqli_num_rows($result_section_region);
 if($row_count>0){
     $counter=0;
		while(($row_section_region=mysqli_fetch_array($result_section_region))!=false)
	   {


			$p_id=$row_section_region[0];
			$r_date=$row_section_region[1]; 
            $r_date_tmp=explode(',',$r_date);
            $r_date_tmp=array_unique($r_date_tmp);
            $date_diff_str='';
            foreach($r_date_tmp as $rdt){
                $tlist=explode(' - ',$rdt);
                $date_diff_str.=$department_array[$tlist[3]].': '.date('d-m-Y',strtotime($tlist[0])).' to '.date('d-m-Y',strtotime($tlist[1])).' - '.$block_details_array[$tlist[2]].', ';
            }
            
 
                    echo '<tr class="odd gradeX" >
                                <td >'.substr($date_diff_str,0,-2).'</td> 
                                <td nowrap> 
								<button class="btn btn-sm btn-primary"   title="Edit" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i></button>

								<a class="btn btn-sm btn-danger padding_8" title="Trash" data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$p_id.'\'"><i class="icon-trash " ></i></a>
								</td>
                           </tr>';
						   $counter++;
			}

			}else{
			echo '<tr class="odd gradeX"><td colspan="2">No data available</td> </tr>';

			}
 
			?>



                            </tbody>
                          </table>

						   <div class="col-sm-12">
						   <div  class="text-center">
								<?PHP echo  $pagenation_details[0] ?>
                          </div>
						  </div>
						  </form>
				      <?PHP 
					  }
					  else
					  {

					 $sql_slist=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT student_list FROM internship_att_roster  WHERE del=1 AND ref_id='$edit_row_id' ")); 


					  ?>

				   <div class="form">

                       
                       
                       
								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                      <div class="row">
                      <section class="panel">

                          <div class="panel-body bio-graph-info">

						  <div class="form" id="f_status0">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="fm_validation" method="post"  >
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
                                              <button class="btn btn-warning" type="submit" value="GDelete" name="delete" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>

							  <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Course & Year <span class="text-danger" >*</span></label>
             <div class="col-sm-5">
               <select name="course_name[]" id="course_name" class="form-control" multiple onchange="callGetRegno()">
           
          <?PHP 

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

                 for($i=$a_year_1;$i>=$year_of_start;$i--)
                 {
                    $ac_year=$i.'-'.($i+1);

                    $cstr=$c_id.'___'.$ac_year.'___regular'; 
                    $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$c_id.'" AND academic_year="'.$ac_year.'" AND current_year="'.$course_duration.'" AND academic_type="regular" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
                    $total_batch_ref=1;
                    if($sql_batch[0]>0)
                    $total_batch_ref=$sql_batch[0];
                    $batch='A';
                    $fbatch_no='';
                 echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$ac_year.' | Regular">';
                    for($b=1;$b<=$total_batch_ref;$b++)
                    { 
                    echo '<option value="'.$cstr.'___'.$b.'">'.$degree_name.$department_name.' | Reg | '.$ac_year.' | '.$batch.'</option>';  
                    $batch++;
                    }  
                echo '</optgroup>';
                    
                } 
                 
                 
                 
                 
                 
                 $a_year_temp1=explode('-',$academic_year_array[$course_name]['additional']);
                 $a_year_1=$a_year_temp1[0];
                

                 for($i=$a_year_1;$i>=$year_of_start;$i--)
                 {
                    $ac_year=$i.'-'.($i+1);
                     
                      $cstr=$c_id.'___'.$ac_year.'___additional'; 
                    $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$c_id.'" AND academic_year="'.$ac_year.'" AND current_year="'.$course_duration.'" AND academic_type="additional" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
                    $total_batch_ref=1;
                    if($sql_batch[0]>0)
                    $total_batch_ref=$sql_batch[0];
                    $batch='A';
                    $fbatch_no='';
                      echo '<optgroup label="'.$course_name.' | '.$degree_name.$department_name.' | '.$ac_year.' | Additional">';
                     
                    for($b=1;$b<=$total_batch_ref;$b++)
                    { 
                    echo '<option value="'.$cstr.'___'.$b.'">'.$degree_name.$department_name.' | Add | '.$ac_year.' | '.$batch.'</option>';  
                    $batch++;
                    }   
                      echo '</optgroup>';
                } 
                 
                 
               }
               ?>
           </select>
             </div>
         </div>
                                      
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Student List<span class="text-danger" >*</span></label>
             <div class="col-sm-3">
                 <textarea name="student_list" id="student_list" class="form-control" required ><?PHP echo $sql_slist[0] ?></textarea>
             </div>
           </div>
 <?PHP
$final_department_str='';
$department_array=array();
$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Internship Department"  AND del!=0 ORDER BY category_order ASC');
while(($row_section=mysqli_fetch_array($sql_section))!=false)
{
$a_id=$row_section['id'];
$category_name=$row_section['category_name'];
$department_array[$a_id]=$category_name;
$final_department_str.='<option value="'.$a_id.'">'.$category_name.'</option>';
}
$sql_section='SELECT * FROM blocks_tb WHERE  del=1   ORDER BY block_name ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$block_details_array=array();
$block_details_string='';
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
   $block_id=$row_section['id'];
   $blocks_name=$row_section['block_name'];
   $blocks_name=stripslashes($blocks_name);
   $sql_sroom='SELECT * FROM rooms_tb WHERE  del=1  AND block_id="'.$block_id.'" ORDER BY room_name ASC';
   $result_sroom=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sroom);
   if(mysqli_num_rows($result_sroom)>0){
   $block_details_array[$block_id]['name']=$blocks_name;
   $block_details_string.='<optgroup label="'.$blocks_name.'">';
   while(($row_sroom=mysqli_fetch_array($result_sroom))!=false)
   {
     $r_room_id=$row_sroom['id'];
     $r_room_name= $row_sroom['room_name'];
     $r_room_name=stripslashes($r_room_name);
     $block_details_array[$block_id]['room'][$r_room_id]=$r_room_name;
     $block_details_string.='<option value="'.$r_room_id.'">'.$r_room_name.'</option>';
   }
   $block_details_string.='</optgroup>';
   }

}


$final_student_profile.=' 
 <div class="form-group ">
 <div class="col-sm-9"><table width="700" cellpadding="3" cellspacing="0" id="internshipTable" class="table table-bordered">
<tr bgcolor="#DDDDDD">
<td width="5%" valign="middle" nowrap="nowrap" rowspan="2">S.No.</td>
<td width="30%"  valign="middle" nowrap="nowrap" rowspan="2">Department</td>
<td width="15%" valign="middle" nowrap="nowrap" rowspan="2">From</td>
<td width="15%"  height="15" valign="middle" nowrap="nowrap" rowspan="2">To</td>
<td width="20%" colspan="2">Timings (24 hrs format)</td>
<td width="10%" valign="middle" nowrap="nowrap" rowspan="2">Room No</td>
<td width="5%" rowspan="2"></td>
</tr>
<tr bgcolor="#DDDDDD">
<td width="10%" valign="middle" nowrap="nowrap">In</td>
<td width="10%"  height="15" valign="middle" nowrap="nowrap">Out</td>
</tr>
';
$sql_group="SELECT * FROM internship_att_roster  WHERE del=1 AND   ref_id='$edit_row_id'  ORDER BY from_date ASC";
$result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
if(mysqli_num_rows($result_group)>0)
{
$ecounter=0;
while(($row_group=mysqli_fetch_array($result_group))!=false)
{
$g_id=$row_group['id'];
$g_department=$row_group['department'];
$g_from_date=$row_group['from_date'];
$g_to_date=$row_group['to_date'];
$g_from_time=$row_group['from_time'];
$g_to_time=$row_group['to_time'];
$g_room_no=$row_group['room_no'];


if($g_from_date && $g_from_date!='0000-00-00')
$g_from_date=date('d-m-Y',strtotime($g_from_date));
else
$g_from_date='';

if($g_to_date && $g_to_date!='0000-00-00')
$g_to_date=date('d-m-Y',strtotime($g_to_date));
else
$g_to_date='';
$g_from_time=substr($g_from_time,0,-3);
$g_to_time=substr($g_to_time,0,-3);



$temp_dept_str='';
foreach($department_array as  $d_id => $d_label)
{
if($d_id==$g_department)
$temp_dept_str.='<option value="'.$d_id.'"  selected>'.stripslashes($d_label).'</option>';
else
$temp_dept_str.='<option value="'.$d_id.'" >'.stripslashes($d_label).'</option>';
}


 $temp_grade_str='';
foreach($grade as  $d_label)
{
if(in_array($d_label,$g_grade_array)==true)
$temp_grade_str.='<option value="'.$d_label.'"  selected>'.ucwords($d_label).'</option>';
else
$temp_grade_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
}

$room_details='';
foreach($block_details_array as $block_id => $block_details)
{
  $room_details.='<optgroup label="'.$block_details['name'].'">';
  foreach($block_details['room'] as $room_id => $room_name)
  {
  if($g_room_no==$room_id)
  $room_details.='<option value="'.$room_id.'" selected >'.$room_name.'</option>';
  else
  $room_details.='<option value="'.$room_id.'">'.$room_name.'</option>';
 }
  $room_details.='</optgroup>';
}

$final_student_profile.='<tr>
    <td height="30" valign="middle" nowrap="nowrap" >'.($ecounter+1).'</td>
     <td valign="middle" nowrap="nowrap">
     <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
  <select name="department[]" id="department_'.$ecounter.'"  class="form-control" style="width:150px;"><option value="">--Select--</option>'.$temp_dept_str.'</select></td>
  <td valign="middle" ><input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  value="'.$g_from_date.'" /></td>
  <td valign="middle" ><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy" value="'.$g_to_date.'" /></td>
  <td valign="middle" ><input name="from_time[]" id="from_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" value="'.$g_from_time.'"  /></td>
  <td valign="middle" ><input name="to_time[]" id="to_time_'.$ecounter.'" class="form-control dtime" type="text" maxlength="5" value="'.$g_to_time.'"  /></td>
    <td valign="middle" nowrap="nowrap"><select name="room_no[]" id="room_no_'.$ecounter.'"  class="form-control" style="width:100px;"><option value="">--Select--</option>'.$room_details.'</select></td>
<td><a class="btn btn-sm btn-danger padding_8" title="Trash"   data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$g_id.'\'"><i class="icon-trash " ></i></a></td>
      </tr>';
$ecounter++;
}
}
else
{


$final_student_profile.='<tr>
<td height="30" valign="middle" nowrap="nowrap" >1</td>
<td valign="middle" nowrap="nowrap">
<select name="department[]" id="department_0"  class="form-control" style="width:150px;"><option value="">--Select--</option> '.$final_department_str.'</select></td>
<td valign="middle" ><input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy"  /></td>
<td valign="middle" ><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="dd-mm-yyyy" /></td>
<td valign="middle" ><input name="from_time[]" id="from_time_0" class="form-control dtime" type="text" maxlength="5"   /></td>
<td valign="middle" ><input name="to_time[]" id="to_time_0" class="form-control dtime" type="text" maxlength="5"   /></td>
<td><select name="room_no[]" id="room_no_0"  class="form-control" style="width:100px;"><option value="">--Select--</option>'.$block_details_string.'</select></td>
<td></td>
    </tr>';
 }



$final_student_profile.='</table></div></div>
 <div class="form-group ">
  <div class="col-sm-9 text-right">
  <input name="button3" class="btn btn-sm btn-info " onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
</div></div>';

echo $final_student_profile;
?>

  
     <div class="form-group"  id="f_status">
    <div class="col-sm-offset-2 col-sm-10"> 
     <button class="btn btn-danger  btn-lg" name="Submit" type="submit" value="Update">Update</button>
        <input type="hidden" name="edit_row_id" value="<?PHP   echo $edit_row_id ?>" />
    <input type="hidden" name="form_reset" value="<?PHP   echo date('His').rand(0000,1111);?>" />
 
      </div>
    </div>
 
 


 

							</form></div> 
                          </div>
                      </section>
					  </div>


 

									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.'?page='.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div>


                              </div>
							   <?PHP   } echo $report ?>
						</div>
                  </section>
                  </div>
                </aside>


              </div>



          </section>
      </section>
      <!--main content end-->
  </section>


     </section>
<span id="update_script">  </span>
<textarea id="hd_dept_str" style="display:none;"><?PHP echo htmlentities($final_department_str,ENT_QUOTES); ?></textarea>
<textarea id="hd_room_str" style="display:none;"><?PHP echo htmlentities($block_details_string,ENT_QUOTES); ?></textarea> 
<?PHP     echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker'];  

if($edit_row_id!='')
					  { ?> 
 <script src="intern_holiday_roster.js" type="text/javascript"></script>
    <script>
        
    $(function(){
     $('#course_name').change(function(){}).multipleSelect({ filter: true }); 
     callDatepicker()
   }); 
   
	  
 
</script>
 <?PHP } ?>



  </body>
</html>
