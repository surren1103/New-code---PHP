<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$file = file_get_contents('assets/json/uploadconfig.json', true);
$output_config=(array) json_decode($file, true);
$attachment_config=array(); 
$images_config=array();
$images_config=$output_config['images'];
$images_config_label = join($images_config,", ");

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $ref_committee_id=$_POST['committee_title'];
/*** F5 ****/
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;
/*** F5 ****/
  if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];
$sql_query='UPDATE t_committee_member SET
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
else if($_POST['Submit']=='Submit')
{
$u_s_order=$_POST['s_order'];
$u_staff_id=$_POST['staff_id'];
$u_designation=$_POST['designation'];
$u_from_date=$_POST['from_date'];
$u_to_date=$_POST['to_date'];
$u_ex_id=$_POST['ex_id']; 
$u_mowner=$_POST['mowner'];
 
$ref_committee_id=addslashes($ref_committee_id);
if($ref_committee_id){
for($e=0;$e<sizeof($u_staff_id);$e++)
{
    $f_staff_id=addslashes($u_staff_id[$e]);
    $f_designation=addslashes($u_designation[$e]);
    $f_s_order=addslashes($u_s_order[$e]);
    $f_mowner=addslashes($u_mowner[$e]);
    
    if($u_from_date[$e])
    $f_from_date=date('Y-m-d',strtotime($u_from_date[$e]));
    else
    $f_from_date='';
    if($u_to_date[$e])
    $f_to_date=date('Y-m-d',strtotime($u_to_date[$e]));
    else
    $f_to_date='';
    $f_id=addslashes($u_ex_id[$e]);
    
    if($f_staff_id && $f_designation && $f_id=='')
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO t_committee_member(staff_id, committee_id, designation, m_owner, from_date, to_date, s_order, created_dt, created_ip, created_by ) 
    VALUES ('$f_staff_id', '$ref_committee_id', '$f_designation', '$f_mowner', '$f_from_date',  '$f_to_date', '$f_s_order', '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else if($f_id)
    {
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE t_committee_member SET
    staff_id='".$f_staff_id."',
    committee_id='".$ref_committee_id."',
    designation='".$f_designation."',
    m_owner='".$f_mowner."',
    from_date='".$f_from_date."',
    to_date='".$f_to_date."',
    s_order='".$f_s_order."', 
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id='".$f_id."' ");
    }
}      
}                        
  
 if($sql_query)
{
  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$ref_committee_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are added...</div>';

} 
}

}//f5
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

$hidden_to_date=date('d-m-Y');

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
			   <!-- Popup message-->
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
                    <div class="form-group ">
                   		 <label for="committee_title" class="control-label col-sm-2"> Committee  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <select name="committee_title"  class="form-control" id="committee_title" onchange="this.form.submit();">
                   		     <option value="">--Select--</option>
                   		     <?PHP 
                   		        $ref_cmt_id='';
                   		     	$sql='SELECT * FROM  t_committee WHERE del=1 ORDER BY title ASC';
                                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql); 
                                while(($rows=mysqli_fetch_array($result))!=false)
                                {
                                    $p_id = $rows['id'];
                                    $p_title= $rows['title']; 
                                    $p_title=stripslashes($p_title);
                                    if($ref_committee_id==$p_id){
                                        $ref_cmt_id=$p_id;
                                        echo '<option value="'.$p_id.'" selected>'.$p_title.'</option>';
                                    }
                                    else{ 
                                        echo '<option value="'.$p_id.'"  >'.$p_title.'</option>';
                                    } 
                                }
                   		     ?>
                   		     </select>
                   		 </div>
                    </div>  
					 <?PHP if($ref_cmt_id){ ?>
					   
                       <div class="form-group ">
                        <div class="col-sm-12">
                        <table width="200" cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
                      <tr>
                       <td width="15%" height="30" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">S.No.</td>
                        <td width="25%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >Staff</td>
                        <td width="25%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Designation</td>
                        <td width="15%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >Metting Owner</td>
                        <td width="15%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >From</td>
                        <td width="15%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >To</td>
                        <td width="5%" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" > </td> 
                        </tr>
                    
                    
                    <?PHP 
                     $sql_section='SELECT * FROM  master_setup WHERE category="Committee Designation"  AND del=1 ORDER BY category_order ASC';
                    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                    $designation_str='';
                    $designation_array=array();
                    while(($row_section=mysqli_fetch_array($result_section))!=false)
            	   {
            		    $s_id=$row_section['id'];
            			$category_name=$row_section['category_name'];
            			$category_name=stripslashes($category_name);
            			$designation_str.='<option value="'.$s_id.'">'.$category_name.'</option>';
            			$designation_array[$s_id]=$category_name;
            	   }
       
                    $sql_search="SELECT * FROM staff_profile_tb WHERE del=1   AND (releaving_date > DATE(NOW()) OR releaving_date='0000-00-00') 
                    ORDER BY staff_id ASC";
                    $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
                    $staff_name_str='';
                    $staff_name_array=array();
                    while(($row_search=mysqli_fetch_array($result_search))!=false)
                    {
                    $st_id=$row_search['id'];
                    $staff_id=$row_search['staff_id'];
                    $staff_name=$row_search['staff_name'];
                    $staff_initial=$row_search['staff_initial'];
                    $staff_title=$row_search['staff_title'];
                    
                    $st_id=stripslashes($st_id);
                    $staff_id=stripslashes($staff_id);
                    $staff_name=stripslashes($staff_name);
                    $staff_initial=stripslashes($staff_initial);
                    $staff_title=stripslashes($staff_title);
                    $staff_name=$staff_id.' | '.trim($staff_title.' '.$staff_name.' '.$staff_initial); 
                    $staff_name_str.='<option value="'.$st_id.'">'.$staff_name.'</option>';
            		$staff_name_array[$st_id]=$staff_name;
                    }
           
                    
                     $sql_search="SELECT * FROM t_committee_member WHERE del=1 AND committee_id='$ref_cmt_id' ORDER BY s_order ASC";
                     $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
                     if(mysqli_num_rows($result_search)>0)
                     {
                     $ecounter=0;
                     while(($row_search=mysqli_fetch_array($result_search))!=false)
                     {
                     $e_id=$row_search['id'];
                     $e_staff_id=$row_search['staff_id'];
                     $e_designation=$row_search['designation'];
                     $e_from_date=$row_search['from_date'];
                     $e_to_date=$row_search['to_date'];
                     $e_sorder=$row_search['s_order'];
                     $e_mowner=$row_search['m_owner'];
                     
          

                    
                     if($e_from_date && $e_from_date!='0000-00-00')
                     $e_from_date=date('d-m-Y',strtotime($e_from_date));
                     else
                     $e_from_date='';
                    
                     if($e_to_date && $e_to_date!='0000-00-00')
                     $e_to_date=date('d-m-Y',strtotime($e_to_date));
                     else
                     $e_to_date='';
                    
                     $e_staff_id=stripslashes($e_staff_id);
                     $e_designation=stripslashes($e_designation);
                    
                     $temp_staff_str=''; 
                     if($e_staff_id && $staff_name_array[$e_staff_id]==''){ 
                        $sql_staff=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1  AND id='$e_staff_id' ")); 
                        $st_id=$row_search['id']; 
                        if($st_id){
                            $st_id=stripslashes($st_id); 
                            $staff_name=stripslashes($sql_staff['staff_id'].' | '.trim($sql_staff['staff_title'].' '.$sql_staff['staff_name'].' '.$sql_staff['staff_initial'])); 
                            $temp_staff_str.='<option value="'.$st_id.'" selected>'.$staff_name.'</option>';
                        }
                	    $temp_staff_str.=$staff_name_str;
                     }
                     else{
                         foreach($staff_name_array as $s_id => $slabel)
                         {
                         if($e_staff_id==$s_id)
                         $temp_staff_str.='<option value="'.$s_id.'"  selected>'.$slabel.'</option>';
                         else
                         $temp_staff_str.='<option value="'.$s_id.'" >'.$slabel.'</option>';
                         }
                     }
                     
                     $temp_desg_str='';
                     foreach($designation_array as $d_id => $dlabel)
                     {
                     if($e_designation==$d_id)
                     $temp_desg_str.='<option value="'.$d_id.'"  selected>'.$dlabel.'</option>';
                     else
                     $temp_desg_str.='<option value="'.$d_id.'" >'.$dlabel.'</option>';
                     }
                      
                    
                    echo '<tr>
                     	  <td height="30" valign="middle" nowrap="nowrap"><input name="s_order[]" id="s_order[]" class="form-control" type="text" size="10" value="'.$e_sorder.'" maxlength="3"   /></td>
                     	   <td valign="middle" nowrap="nowrap"><select name="staff_id[]" id="staff_id[]" class="form-control"  ><option value="">--Select--</option>'.$temp_staff_str.'</select><input name="ex_id[]" id="ex_id[]" type="hidden" value="'.$e_id.'" /></td>
                     	   <td valign="middle" nowrap="nowrap" ><select name="designation[]" id="designation[]" class="form-control" ><option value="">--Select--</option>'.$temp_desg_str.'</select></td>
                     	   <td valign="middle" nowrap="nowrap"><input name="mowner['.$ecounter.']" id="mowner_'.$ecounter.'" class="form-control" type="checkbox"  value="1" '.($e_mowner==1?'checked':'').' /></td>
                           <td valign="middle" nowrap="nowrap"><input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control calendar" type="text" size="10" maxlength="10"  value="'.$e_from_date.'" /></td>
                           <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control calendar" type="text" size="10" maxlength="10"  value="'.$e_to_date.'" /></td>
                           <td valign="middle" nowrap="nowrap"> 
                           <a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$e_id.'\'"><i class="icon-trash " ></i></a>
                          </td>
                           </tr>';
                     $ecounter++;
                     }
                     }
                     else
                     {
                     echo '<tr> 
                     	  <td height="30" valign="middle" nowrap="nowrap"><input name="s_order[]" id="s_order[]" class="form-control" type="text" size="10" value="1" maxlength="3"   /></td> 
                     	   <td valign="middle" nowrap="nowrap"><select name="staff_id[]" id="staff_id[]" class="form-control"  ><option value="">--Select--</option>'.$staff_name_str.'</select></td>
                     	   <td valign="middle" nowrap="nowrap" ><select name="designation[]" id="designation[]" class="form-control" ><option value="">--Select--</option>'.$designation_str.'</select></td>
                     	   <td valign="middle" nowrap="nowrap"><input name="mowner[0]" id="mowner_0" class="form-control" type="checkbox"  value="1" /></td>
                           <td valign="middle" nowrap="nowrap"><input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" size="10" maxlength="10"  /></td>
                     	   <td valign="middle" nowrap="nowrap"><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" size="10" maxlength="10"   /></td>
                     	   <td></td>
                           </tr>	 ';
                     }
                     
                     ?>
                     
                    
                     </table>
                     </div>
                    
                        <div class="col-sm-12 text-right">
                        <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_addRow()" title="Add Row" value="+" type="button"> 
                        </div>
                        </div>
 
					  
                   		   <div class="form-group"  id="f_status">
                                          <div class="col-sm-offset-2 col-sm-10">


                                              <button class="btn btn-danger" name="Submit" type="submit" value="Submit">Save</button>
                                              <button class="btn btn-default" type="reset">Reset</button>
											  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                                          </div>
                                      </div>
                <?PHP } ?>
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
  
 <textarea id="c_name_str" style="display:none;"><?PHP echo $staff_name_str ?></textarea> 
 <textarea id="c_designation_str" style="display:none;"><?PHP echo $designation_str ?></textarea>
<span id="update_script">  </span>
 
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'];?>
 <script>
     
function ex_subject_addRow()
{
	var tbl = document.getElementById('ex_mySampleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML='<input name="s_order[]" id="s_order[]" class="form-control" type="text" value="'+iteration+'" maxlength="3"  />'; 

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="staff_id[]" id="staff_id[]" class="form-control" ><option value="">--Select--</option>'+document.getElementById('c_name_str').value+'</select>';

	var cellTwo = row.insertCell(2); 
	cellTwo.innerHTML='<select name="designation[]" id="designation[]" class="form-control" ><option value="">--Select--</option>'+document.getElementById('c_designation_str').value+'</select>';
            
	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="mowner[]" id="mowner_'+i+'" class="form-control" type="checkbox" value="1"  />';
	
	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10"  />';

	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10"  />';
  
  var cellTwo = row.insertCell(6);
  setDatepicker("#from_date_"+i,"#to_date_"+i);

}


function callDatepicker()
{
  var from_date=document.getElementsByName('from_date[]');
  for(var i=0;i<from_date.length;i++)
  setDatepicker("#from_date_"+i,"#to_date_"+i);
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

 <?PHP if($ref_cmt_id) echo ' $(document).ready(function() { callDatepicker() }); '; ?>
 </script>
  </body>
</html>
