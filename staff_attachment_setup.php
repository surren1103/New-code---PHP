<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')

  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update')
  {
    $category=$_POST['category'];
	$sub_category=$_POST['sub_category'];   
	
	 
    $ex_id=$_POST['ex_id'];
	$mandatory=$_POST['mandatory'];
	$mcategory=$_POST['mcategory'];
    $scategory=$_POST['scategory'];
    $mscategory=$_POST['mscategory'];
    $notes=$_POST['notes'];
	//for($f=0;$f<sizeof($sub_category);$f++)
  foreach (($sub_category ?? []) as $item) {
    {
    if($category && is_numeric($category)  && is_numeric($sub_category[$f])  && is_numeric($sub_category[$f]))
    {
    $u_query="UPDATE staff_attachment_setup SET
    del=0,
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE department='".$category."' AND designation='".$sub_category[$f]."'";
    
    mysqli_query($GLOBALS["__CIS_MYSQLI"], $u_query);
    for($e=0;$e<sizeof($mcategory);$e++)
    {
	
    $t_mcategory[$e]=addslashes($mcategory[$e]);
    $t_scategory[$e]=addslashes($scategory[$e]);
	$t_mscategory[$e]=addslashes($mscategory[$e]);
	$t_mandatory[$e]=addslashes($mandatory[$e]);
	$t_notes[$e]=addslashes($notes[$e]);
	
    $t_id[$e]=addslashes($ex_id[$e]);
	$result_check=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  staff_attachment_setup WHERE department="'.$category.'" AND designation="'.$sub_category[$f].'"  AND updated_dt="'.$a_user_dt.'" AND updated_ip="'.$a_user_ip.'" AND updated_by="'.$a_username.'" AND del=0  LIMIT 0,1');
    $count_check= mysqli_num_rows($result_check);
	
    if($count_check == 0)
    {

    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_attachment_setup( department, designation,  mandatory, mcategory, scategory, mscategory, notes, created_dt, created_ip, created_by ) VALUES ('$category', '$sub_category[$f]', '$t_mandatory[$e]',   '$t_mcategory[$e]', '$t_scategory[$e]', '$t_mscategory[$e]', '$t_notes[$e]',   '$a_user_dt', '$a_user_ip', '$a_username')");

    }
    else 
    {
    $row=mysqli_fetch_array($result_check);
	$t_d =$row["id"];
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE staff_attachment_setup SET
    mandatory='".$t_mandatory[$e]."',
    mcategory='".$t_mcategory[$e]."',
    scategory='".$t_scategory[$e]."',
    mscategory='".$t_mscategory[$e]."',
	notes='".$t_notes[$e]."',
    del='1',
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE id ='".$t_d."'  ");
   
    }
    }
    }
}
  if($result)
  {

  ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Successful',$s_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
  }
  else
  {

   ////////////Update Log///////////////
  $log_object=array($url_ref,'Update','Unsuccessful','',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
  insert_log($log_object);
  $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>';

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



?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>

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

          <div class="form-group ">
              <label for="category" class="control-label col-sm-2">Department <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                <select name="category" id="category" class="form-control" onChange="this.form.submit()" >
                <option value="">--Select--</option>
                <?PHP
				 $ref_category=$_POST['category'];
                $ref_sub_category=$_POST['sub_category'];
				
                $sql_section='SELECT * FROM  staff_dept_master WHERE  del=1 ORDER BY d_order ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                    $s_id=$row_section['id'];
                    $category_name=$row_section['name'];
                   
                    $category_name=stripslashes($category_name);
                  if($ref_category==$s_id)
                  echo "<option value='$s_id' selected>".htmlentities($category_name,ENT_QUOTES)."</option>";
                  else
                  echo "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";
                }
                ?>
                </select>
              </div>
          </div>

          <div class="form-group ">
              <label for="sub_category" class="control-label col-sm-2">Designation <span class="text-danger" >*</span></label>
              <div class="col-sm-3">
                <select name="sub_category[]" id="sub_category" class="form-control" multiple>
                <?PHP
                  $sql_section='SELECT * FROM  staff_desg_master WHERE d_id="'.$ref_category.'"  AND del=1  ORDER BY d_order ASC';
                $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                while(($row_section=mysqli_fetch_array($result_section))!=false)
                {
                    $s_id=$row_section['id'];
                    $category_name=$row_section['name'];
                  $subject_id_tmp=$s_id;
                    $category_name=stripslashes($category_name);
                //  if($ref_sub_category==$s_id)
				   //if(in_array($subject_id_tmp,$ref_sub_category)==true)
           if(in_array($subject_id_tmp, (array)$ref_sub_category)==true)
           
                  echo "<option value='$s_id' selected>".htmlentities($category_name,ENT_QUOTES)."</option>";
                  else
                  echo "<option value='$s_id' >".htmlentities($category_name,ENT_QUOTES)."</option>";

                }
                ?>
                </select>
              </div>
			   <div class="col-sm-3">
        <button type="submit" name="Submit" value="Go" class="btn btn-lg btn-danger" style="padding:3px" >Go</button> </div>
          </div>
		 
    <?PHP

    if($ref_category && $ref_sub_category)
    {

    ?>
    <div class="form-group ">
    <div class="col-sm-10">
<?PHP
    $mcategory_str='';
    $scategory_str='';
    $mscategory_str='';
	$mcategory_array=array();
	$scategory_array=array();
	$mscategory_array=array();
	$sql_section='SELECT * FROM  staff_attachment_mcategory WHERE   del=1 ORDER BY d_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$mcategory_array[$c_id]=$category_name;
	$mcategory_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
	}
	
	$sql_section='SELECT * FROM  staff_attachment_scategory WHERE   del=1 ORDER BY d_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['name'];
	$category_name=stripslashes($category_name);
	$scategory_array[$c_id]=$category_name;
	$scategory_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
	}
	
    $sql_section='SELECT * FROM  staff_attachment_mscategory WHERE   del=1 ORDER BY category_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
	$c_id=$row_section['id'];
	$category_name=$row_section['category_name'];
	$category_name=stripslashes($category_name);
	$mscategory_array[$c_id]=$category_name;
	$mscategory_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
	}
	

     $subject_details='<div class="row"><div class="col-sm-12">
 <section class="panel">

 <div class="panel-body">
 <div class="form">
  <div class="form-group ">
    <div class="col-sm-12">
    <table width="200" cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
  <tr>
   <td width="40" height="30" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Mandatory</td>
    <td width="150" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >Category</td>
    <td width="150" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Attachment Type</td>
    <td width="100" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >Attachment Title</td>
    <td width="100" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Original</td>
    </tr>


 ';
  $reg_no_list='';
  $reg_no_tmp=implode("' OR designation='",$ref_sub_category);
  if(trim(str_replace("' OR designation='",'',$reg_no_tmp)))
  $reg_no_list=" AND (designation='$reg_no_tmp') ";
	
	
     $sql_search="SELECT DISTINCT mscategory,mandatory,scategory,mcategory ,notes FROM staff_attachment_setup WHERE del=1 AND department='$ref_category' $reg_no_list ORDER BY id ASC";
	 //echo $sql_search;
 $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
 if(mysqli_num_rows($result_search)>0)
 {
 $ecounter=0;

 while(($row_search=mysqli_fetch_array($result_search))!=false)
 {
 $e_id=$row_search['id'];
 $e_mandatory=$row_search['mandatory'];
 $e_mcategory=$row_search['mcategory'];
 $e_scategory=$row_search['scategory'];
$e_mscategory=$row_search['mscategory'];
 $e_notes=$row_search['notes'];

 
 $e_mcategory=stripslashes($e_mcategory);
 $e_scategory=stripslashes($e_scategory);
 $e_mscategory=stripslashes($e_mscategory);
 
$temp_mcat_str='';
 foreach($mcategory_array as $d_id => $dlabel)
 {
 if($e_mcategory==$d_id)
 $temp_mcat_str.='<option value="'.$d_id.'"  selected>'.$dlabel.'</option>';
 else
 $temp_mcat_str.='<option value="'.$d_id.'" >'.$dlabel.'</option>';
 }
 
 $temp_scat_str='';
 foreach($scategory_array as $d_id => $dlabel)
 {
 if($e_scategory==$d_id)
 $temp_scat_str.='<option value="'.$d_id.'"  selected>'.$dlabel.'</option>';
 else
 $temp_scat_str.='<option value="'.$d_id.'" >'.$dlabel.'</option>';
 }

 $temp_mscat_str='';
 foreach($mscategory_array as $d_id => $dlabel)
 {
 if($e_mscategory==$d_id)
 $temp_mscat_str.='<option value="'.$d_id.'"  selected>'.$dlabel.'</option>';
 else
 $temp_mscat_str.='<option value="'.$d_id.'" >'.$dlabel.'</option>';
 }


 $scategory_detail='';
 if($e_mcategory){
 $sql_section='SELECT * FROM  staff_attachment_scategory WHERE d_id="'.$e_mcategory.'"  AND del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 if( $c_id ==$e_scategory)
 $scategory_detail.='<option value="'.$c_id.'" selected="selected"  >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 else
 $scategory_detail.='<option value="'.$c_id.'"  >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 }
 }
 
  $mscategory_detail='';
 if($e_mcategory && $e_scategory){
 $sql_section='SELECT * FROM  staff_attachment_mscategory WHERE category="'.$e_mcategory.'" AND sub_category="'.$e_scategory.'"  AND del=1 ORDER BY category_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['category_name'];
 $category_name=stripslashes($category_name);
 if( $c_id ==$e_mscategory)
 $mscategory_detail.='<option value="'.$c_id.'" selected="selected"  >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 else
 $mscategory_detail.='<option value="'.$c_id.'"  >'.htmlentities($category_name,ENT_QUOTES).'</option>';
 }
 }
 
 if($e_mandatory==1) $e_checked=' checked="checked"'; else $e_checked='';
  if($e_notes==1) $e_nchecked=' checked="checked"'; else $e_nchecked='';

 $subject_details.='<tr>
 	  <td height="30" valign="middle" nowrap="nowrap"><input name="mandatory['.$ecounter.']" id="mandatory_'.$ecounter.'" class="form-control" type="checkbox"  '.$e_checked.' value="1" /></td>
 	   <td valign="middle" nowrap="nowrap"><select name="mcategory['.$ecounter.']" id="mcategory_'.$ecounter.'" class="form-control"  onchange="call_scategory('.$ecounter.',this.value)"><option value="">--Select--</option>'.$temp_mcat_str.'</select><input name="ex_id['.$ecounter.']" id="ex_id[]" type="hidden" value="'.$e_id.'" /></td>
 	   <td valign="middle" nowrap="nowrap" id="scategory_span_'.$ecounter.'"><select name="scategory['.$ecounter.']" id="scategory[]" class="form-control" onchange="call_mscategory('.$ecounter.',this.value)"><option value="">--Select--</option>'.$scategory_detail.'</select></td>
 	    <td valign="middle" nowrap="nowrap" id="mscategory_span_'.$ecounter.'"><select name="mscategory['.$ecounter.']" id="mscategory[]" class="form-control" ><option value="">--Select--</option>'.$mscategory_detail.'</select></td>
 	  <td valign="middle" nowrap="nowrap"><input name="notes['.$ecounter.']" id="notes_'.$ecounter.'" class="form-control" type="checkbox"  '.$e_nchecked.' value="1" /></td>
       </tr>';
 $ecounter++;
 }
 }
 else
 {
 $subject_details.='<tr>
 	  <td height="30" valign="middle" nowrap="nowrap"><input name="mandatory[0]" id="mandatory_0" class="form-control" type="checkbox"  checked value="1"/></td>
 	   <td valign="middle" nowrap="nowrap"><select name="mcategory[0]" id="mcategory_0" class="form-control"  onchange="call_scategory(0,this.value)"><option value="">--Select--</option>'.$mcategory_str.'</select></td>
 	   <td valign="middle" nowrap="nowrap" id="scategory_span_0"><select name="scategory[0]" id="scategory[]" class="form-control" onchange="call_mscategory(0,this.value)"><option value="">--Select--</option></select></td>
 	  <td valign="middle" nowrap="nowrap" id="mscategory_span_0"><select name="mscategory[0]" id="mscategory[]" class="form-control" ><option value="">--Select--</option></select></td>
 	  <td valign="middle" nowrap="nowrap"><input name="notes[0]" id="notes_0" class="form-control" type="checkbox"   value="1"/></td>
       </tr>	 ';
 }

 $subject_details.='
 </table>
 </div>

    <div class="col-sm-12 text-right">
    <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
	   <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_removeRow()" title="Delete Row" value="-" type="button">

    </div>
    </div>



 </div>
 </div>
 </section>
 </div>


 </div>

 <div class="row">

   <div class="col-sm-12">
   <section class="panel">  <div class="form">
     <div class="form-group ">
   <div class="col-sm-offset-2 col-sm-10 padding-tb15">
         <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
         <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
         	<input name="st_id" type="hidden" class="input"  value="'.$st_id.'"/>
   </div>  </div>  </div>
   </section>
   </div>
 </div>

 ';

    echo $subject_details;
?>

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
   <?PHP
  $mcategory_str='';
  $sql_section='SELECT * FROM  staff_attachment_mcategory WHERE   del=1 ORDER BY d_order ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);
  $mcategory_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
}

  $scategory_str='';
  $sql_section='SELECT * FROM  staff_attachment_scategory WHERE   del=1 ORDER BY d_order ASC';
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $category_name=$row_section['name'];
  $category_name=stripslashes($category_name);
  $scategory_str.='<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
}
?>
 <textarea id="e_hd_mcategory" style="display:none;"><?PHP echo $mcategory_str ?></textarea>
  <textarea id="e_hd_scategory" style="display:none;"><?PHP echo $scategory_str ?></textarea>
<span id="update_script">  </span>



   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
   
<script>
$(function(){
     $('#sub_category').change(function(){}).multipleSelect({ });
  
   });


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
	cellTwo.innerHTML = '<input name="mandatory['+i+']" id="mandatory_'+i+'" class="form-control" type="checkbox"   value="1" />';

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="mcategory['+i+']" id="mcategory_'+i+'" class="form-control"   onchange="call_scategory('+i+',this.value)"><option value="">--Select--</option>'+document.getElementById('e_hd_mcategory').value+'</select>';

	var cellTwo = row.insertCell(2);
	cellTwo.id="scategory_span_"+i;
	cellTwo.innerHTML='<select name="scategory['+i+']" id="scategory[]" class="form-control"  onchange="call_mscategory('+i+',this.value)"><option value="">--Select--</option>'+document.getElementById('e_hd_scategory').value+'</select>';

var cellTwo = row.insertCell(3);
	cellTwo.id="mscategory_span_"+i;
	cellTwo.innerHTML='<select name="mscategory['+i+']" id="mscategory[]" class="form-control" ><option value="">--Select--</option></select>';


	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="notes['+i+']" id="notes_'+i+'" class="form-control" type="checkbox"   value="1" />';
 

}
/////////////////////Remove Row////////////////////////////
function ex_subject_removeRow()
{
  var tbl = document.getElementById('ex_mySampleTable');
  var lastRow = tbl.rows.length;
  if (lastRow > 2)
  {
	var r=confirm("Confirm to remove last row!");
	if (r==true)
	tbl.deleteRow(lastRow - 1);
 }
}


function call_scategory(rid,d_name)
{
	var dspan="scategory_span_"+rid;
document.getElementById(dspan).innerHTML='<select name="scategory" id="scategory"  class="form-control"   onchange="call_mscategory('+rid+',this.value)"><option value="">--Select--</option></select>';
	$.ajax({
			type:"GET",
			url:  "staff_attachment_setup_more.php?id="+d_name+"&rid="+rid+"&flag=1",
			cache:false,
			success:function(rsponse)
				{
				    if(rsponse)
				    document.getElementById(dspan).innerHTML=rsponse;
				}
			});
}

function call_mscategory(rid,d_name)
{
	
	var dspan="mscategory_span_"+rid;
	var s_name=document.getElementById("mcategory_"+rid).value;
	
document.getElementById(dspan).innerHTML='<select name="mscategory" id="mscategory"  class="form-control"   ><option value="">--Select--</option></select>';
	$.ajax({
			type:"GET",
			url:  "staff_attachment_setup_more.php?id="+d_name+"&sid="+s_name+"&rid="+rid+"&flag=2",
			cache:false,
			success:function(rsponse)
				{
				    if(rsponse)
				    document.getElementById(dspan).innerHTML=rsponse;
				}
			});
}
</script>
  </body>
</html>
