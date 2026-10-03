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

  if($_POST['Submit']=='Submit')
  {
  ///////////////////ADD/////////////////////
  $level_id_ref=$_POST['level_id'];
  $level_name=$_POST['level_name'];
  $level_order=$_POST['level_order'];
  if($level_id_ref)
  {
  if($level_id_ref=="Add New Level")
  {
  $query="INSERT INTO web_positions_level (level_title, level_order, created_dt, created_ip, created_by ) VALUES ('$level_name', '$level_order', '$a_user_dt', '$a_user_ip', '$a_username' )";
  $updateresult = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);

  $sql_cat = "SELECT id FROM web_positions_level WHERE level_title='$level_name' AND  level_order='$level_order' AND  created_dt='$a_user_dt' AND  created_ip='$a_user_ip' AND  created_by='$a_username' AND del=1 ORDER BY id DESC LIMIT 0,1";
  $result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  $rows_cat = mysqli_fetch_array($result_cat);
  $level_id_ref=$rows_cat['id'];
  }
  else
  {
  $query = 'UPDATE web_positions_level SET
  level_title= "'.$level_name.'",
  level_order= "'.$level_order.'",
  updated_dt= "'.$a_user_dt.'",
  updated_ip= "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where id = "'.$level_id_ref.'"';
  $updateresult = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);
  $level_id_ref = $level_id_ref;
  }
  if($updateresult)
  {
  if($level_id_ref)
  {

    // Soft-delete this level's existing designation rows; the loop below re-activates (del=1) those still posted.
    $query = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE web_positions_dlevel SET
    del="0",
    updated_dt= "'.$a_user_dt.'",
    updated_ip= "'.$a_user_ip.'",
    updated_by= "'.$a_username.'"
    where level_id = "'.$level_id_ref.'" AND del=1');

  $from_department=$_POST['from_department'];
  $from_designation=$_POST['from_designation'];
  $reporting_to=$_POST['reporting_to'];
  $dlevel_id=$_POST['dlevel_id'];
  for($d=0;$d<sizeof($from_designation);$d++)
  {
  $level_desc=addslashes($from_designation[$d]);
  $level_head=addslashes($reporting_to[$d]);
  if($dlevel_id[$d]=='' && $level_desc)
  {
  $query="INSERT INTO web_positions_dlevel (level_id, level_desc, level_head, created_dt, created_ip, created_by ) VALUES ('$level_id_ref', '$level_desc', '$level_head', '$a_user_dt', '$a_user_ip', '$a_username' )";
  $updateresult = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);
  }
  else if($dlevel_id[$d])
  {
  $query = 'UPDATE web_positions_dlevel SET
  level_desc= "'.$level_desc.'",
  level_head= "'.$level_head.'",
  del= "1",
  updated_dt= "'.$a_user_dt.'",
  updated_ip= "'.$a_user_ip.'",
  updated_by= "'.$a_username.'"
  where id = "'.$dlevel_id[$d].'"';
  $updateresult = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);
  }

  }
  }

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Add','Successful',$level_id_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added successfully...</div>';
  

  }
  }
  }
    $level_id_ref = $_POST['level_id'];
}
}
else
{
  $level_id_ref = $_POST['level_id'];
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
	<?PHP   echo $basic_style_details_array['basic']; ?>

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

            
 							<div class="form-group ">
                            <label for="level_id" class="control-label col-sm-2">Level <span class="text-danger" >*</span></label>
                              <div class="col-sm-3">
                                     	<select name="level_id" id="level_id"  class="form-control"  onchange="this.form.submit()">
  					<option value="">--Select Level--</option>
  					<?PHP 
  					if($level_id_ref=='Add New Level')
  					echo '<option value="Add New Level" selected>Add New Level</option>';
  					else
  					echo '<option value="Add New Level">Add New Level</option>';
  					$level_title='';
  					$level_order='0';
  					$readonly='';
  					$previous_level_id='';
  					$current_level_id='';
  					$sql_cat = 'SELECT * FROM web_positions_level WHERE del="1" order by 	level_order ASC';
  					$result_cat = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_cat);
  					while(($rows_cat = mysqli_fetch_array($result_cat)) != false)
  					{
  					$level_id=$rows_cat['id'];
  					$level_title_ref=$rows_cat['level_title'];
  					$level_order_ref=$rows_cat['level_order'];
  					$level_title_ref=stripslashes($level_title_ref);
  					if($level_id_ref==$level_id)
  					{
  					$current_level_id=$level_id;
  					$level_order=$level_order_ref;
  					$level_title=$level_title_ref;
  					$previous_level_id=$level_order-1;
  					// $readonly=' readonly="true" ';
  					// echo "<option value='$level_id' selected>".str_pad($level_order_ref,2,0,STR_PAD_LEFT).": $level_title_ref</option>";
            $readonly = ' readonly="true" ';

echo "<option value='$level_id' selected>"
    . str_pad((string)($level_order_ref ?? ''), 2, '0', STR_PAD_LEFT)
    . ": " . ($level_title_ref ?? '')
    . "</option>";
  					}
  					else
  					// echo "<option value='$level_id'>".str_pad(($level_order_ref),2,0,STR_PAD_LEFT).": $level_title_ref</option>";
          echo "<option value='$level_id'>".str_pad((string)($level_order_ref ?? 0), 2, '0', STR_PAD_LEFT).": ".($level_title_ref ?? '')."</option>";
  					}
  					if($level_order==0)
  					$level_order=($level_order_ref+1);
  					?>

  					</select>
                      </div>
					<?PHP if($level_id_ref){		?>
					<div class="col-sm-2"> <input name="level_name" type="text" class="form-control" id="level_name" maxlength="155" value="<?PHP  echo $level_title ?>" required/> 	 </div>
					<?PHP } ?>
                     </div>
					 <div class="form-group ">
                     <label for="level_id" class="control-label col-sm-2">Order <span class="text-danger" >*</span></label>
                     <div class="col-sm-3"> <input name="level_order" type="text" size="10" class="form-control" id="level_order" required  maxlength="5" value="<?PHP  echo $level_order ?>" <?PHP echo $readonly ?>/>	 </div>
					  </div>

    <div class="form-group ">
    <div class="col-sm-8">
<?PHP

     $subject_details='<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="t_level_postions">
    	  <tr bgcolor="#CCCCCC">
		  <td width="20%" nowrap="nowrap" >SNo.</td>
          <td width="20%" nowrap="nowrap" >Designation</td>
          <td width="30%" nowrap="nowrap" >Reporting To  </td>
         
              </tr>';

             $designation_position_array=array();
             $designation_depart_array=array();
             $sql='SELECT id,name  FROM staff_dept_master WHERE del=1 ORDER BY d_order ASC';
             $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
             while(($row=mysqli_fetch_array($result))!=false)
             {
             $postion_id=$row[0];
             $position_name=$row[1];

             $sql1='SELECT id, name  FROM staff_desg_master WHERE del=1 AND d_id="'.$postion_id.'" ORDER BY d_order ASC';
             $result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql1);
             if(mysqli_num_rows($result1)>0)
             {
             $designation_position_array[$postion_id]=$position_name;
             while(($row1=mysqli_fetch_array($result1))!=false)
             {
             $d_id=$row1['id'];
             $depart=$row1['name'];
             $depart=stripslashes($depart);
             $designation_options.='<option value="'.$postion_id.'___'.$d_id.'">&nbsp;&nbsp;&nbsp;'.stripslashes($position_name).' | '.$depart.'  </option>';
             $designation_depart_array[$postion_id][$d_id]=stripslashes($position_name).' | '.$depart;
             }
             }

             }

             $previous_desc_array=array();
             $filter_desc_array=array();
             $sql='SELECT A.level_order, B.level_desc FROM  web_positions_level AS A INNER JOIN  web_positions_dlevel AS B ON A.id=B.level_id WHERE A.del=1 AND  B.del=1  ';
             $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
             while(($row=mysqli_fetch_array($result))!=false)
             {
             $level_order=$row[0];
             $level_desc=$row[1];
             if($level_order==$previous_level_id)
             $previous_desc_array[]=$level_desc;
             if($level_order<$current_level_id || $current_level_id=='')
             $filter_desc_array[]=$level_desc;
                 }

             $designation_options='';
             $previous_designation_options='';
             foreach($designation_position_array as $pid => $position)
             {
             $designation_options_temp='';
             foreach($designation_depart_array[$pid] as $did => $depart)
             {
             $desc_str=$pid.'___'.$did;
             if(in_array($desc_str,$filter_desc_array)==false)
             $designation_options_temp.='<option value="'.$desc_str.'">'.$depart.'</option>';
             }
             if($designation_options_temp)
             $designation_options.='<optgroup label="'.$position.'">'.$designation_options_temp.'</optgroup>';
             }

             foreach($designation_position_array as $pid => $position)
             {
             $designation_options_temp='';
             foreach($designation_depart_array[$pid] as $did => $depart)
             {
             $desc_str=$pid.'___'.$did;
             if(in_array($desc_str,$filter_desc_array)==true)
             $designation_options_temp.='<option value="'.$desc_str.'">'.$depart.'</option>';
             }
             if($designation_options_temp)
             $previous_designation_options.='<optgroup label="'.$position.'">'.$designation_options_temp.'</optgroup>';
             }


             $sql='SELECT * FROM  web_positions_dlevel WHERE del=1 and level_id="'.$current_level_id.'" ORDER BY id DESC';
             $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
             $total_counter=mysqli_num_rows($result);
             if($total_counter>0)
             {
             $counter=0;
             while(($row=mysqli_fetch_array($result))!=false)
             {
             $d_level_desc=$row['level_desc'];
             $d_level_head=$row['level_head'];
             $d_level_id=$row['id'];
             $counter1=$counter+1;
               $counter++;

               $t_designation_options='';
               $t_previous_designation_options='';
               foreach($designation_position_array as $pid => $position)
               {
               $designation_options_temp='';
               foreach($designation_depart_array[$pid] as $did => $depart)
               {
               $desc_str=$pid.'___'.$did;
               if(in_array($desc_str,$filter_desc_array)==false)
               {
               if($d_level_desc==$desc_str)
               $designation_options_temp.='<option value="'.$desc_str.'" selected>'.$depart.'</option>';
               else
               $designation_options_temp.='<option value="'.$desc_str.'">'.$depart.'</option>';
               }
               }
               if($designation_options_temp)
               $t_designation_options.='<optgroup label="'.$position.'">'.$designation_options_temp.'</optgroup>';
               }

               foreach($designation_position_array as $pid => $position)
               {
               $designation_options_temp='';
               foreach($designation_depart_array[$pid] as $did => $depart)
               {
               $desc_str=$pid.'___'.$did;
               if(in_array($desc_str,$filter_desc_array)==true)
               {
               if($d_level_head==$desc_str)
               $designation_options_temp.='<option value="'.$desc_str.'" selected>'.$depart.'</option>';
               else
               $designation_options_temp.='<option value="'.$desc_str.'">'.$depart.'</option>';
               }
               }
               if($designation_options_temp)
               $t_previous_designation_options.='<optgroup label="'.$position.'">'.$designation_options_temp.'</optgroup>';
               }

$subject_details.=' <tr>
		   <td >'.$counter.'</td>
		   <td height="30"> <select class="form-control" name="from_designation[]" id="from_designation[]"  >
                 <option value="">--Select--</option>
                 '.$t_designation_options.'
               </select></td>
            <td height="30"><select  class="form-control"  name="reporting_to[]" id="reporting_to[]"  >
                      <option value="">--Select--</option>
                        '.$t_previous_designation_options.'
                   </select>
                   <input type="hidden" name="dlevel_id[]" id="dlevel_id[]" value="'.stripslashes($d_level_id).'" />
			</td>
			 
          </tr>';
		  
		    }
             }
             else
             {
		  
		    $subject_details.='<tr>
          <td >1</td>
          <td height="30"> <select class="form-control"  name="from_designation[]" id="from_designation[]"  >
                             <option value="">--Select--</option>
                             '.$designation_options.'
                           </select></td>
            <td height="30">  <select  class="form-control"  name="reporting_to[]" id="reporting_to[]"  >
                               <option value="">--Select--</option>'.$previous_designation_options.' </select></td>
         
          </tr>';
		  
		   } 
		  

     $subject_details.='</table>';

    echo $subject_details;
?>

                                          </div>
                                     
                                                             <div class="col-sm-8 text-right">
<input name="button3" type="button" class="btn btn-sm btn-info" onClick="call_add_rows()" value="+" /> 
 <input name="button" id="button_add1" type="button"  class="btn btn-sm btn-info" onClick="call_remove_row()" value="-" /> </div>
</div>
								   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">
                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>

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
  <textarea id="ch_desc_opt" style="display:none;"><?PHP echo $designation_options ?></textarea>
<textarea id="ch_pre_desc_opt" style="display:none;"><?PHP echo $previous_designation_options ?></textarea>

<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic']; ?>
<script>

//////////////////////////Row Add//////////////////////////
function call_add_rows()
{
  var tbl = document.getElementById('t_level_postions');
          var lastRow = tbl.rows.length;

      var designation_options=document.getElementById('ch_desc_opt').value;
		  var previous_designation_options=document.getElementById('ch_pre_desc_opt').value;

          var iteration = lastRow;
		  var it = parseInt(iteration)
          var row = tbl.insertRow(lastRow);
		  row.className='odd gradeX';
	      var cellTwo = row.insertCell(0);
	       cellTwo.innerHTML =iteration;


		   var cellTwo = row.insertCell(1);
	       cellTwo.innerHTML ='<select class="form-control" name="from_designation[]" id="from_designation[]"  ><option value="">--Select--</option>'+designation_options+'</select>';
		   var cellTwo = row.insertCell(2);
	       cellTwo.innerHTML ='<select class="form-control"  name="reporting_to[]" id="reporting_to[]"  ><option value="">--Select--</option>'+previous_designation_options+'</select>';

 }
 /////////////////////Remove Row////////////////////////////
 function call_remove_row()
 {
   var tbl = document.getElementById('t_level_postions');
   var lastRow = tbl.rows.length;
   if (lastRow > 2)
   {
 	var r=confirm("Confirm to remove last row!");
 	if (r==true)
 	tbl.deleteRow(lastRow - 1);
  }
 }

</script>
  </body>
</html>
