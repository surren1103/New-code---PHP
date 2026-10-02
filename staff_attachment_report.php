<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;

  if($_POST['Submit']=='Update' || $_POST['Submit']=='Delete')
  {
    $category=$_POST['category'];
	$sub_category=$_POST['sub_category'];   
	
	 
    $ex_id=$_POST['ex_id'];
	$mandatory=$_POST['mandatory'];
	$mcategory=$_POST['mcategory'];
    $scategory=$_POST['scategory'];
    $mscategory=$_POST['mscategory'];
    $notes=$_POST['notes'];
    $delete_row=$_POST['confirm']+0;
	for($f=0;$f<sizeof($sub_category);$f++)
    {
    if($category && is_numeric($category)  && is_numeric($sub_category[$f])  && is_numeric($sub_category[$f]))
    {
    $u_query="UPDATE staff_attachment_setup SET
    del=0,
    updated_dt='".$a_user_dt."',
    updated_ip='".$a_user_ip."',
    updated_by='".$a_username."'
    WHERE department='".$category."' AND designation='".$sub_category[$f]."' AND del=1";
    mysqli_query($GLOBALS["__CIS_MYSQLI"], $u_query);
    for($e=0;$e<sizeof($mcategory);$e++)
    {

	if($delete_row!=($e+1)){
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
	//echo "insert";
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO staff_attachment_setup( department, designation,  mandatory, mcategory, scategory, mscategory, notes, created_dt, created_ip, created_by ) VALUES ('$category', '$sub_category[$f]', '$t_mandatory[$e]',   '$t_mcategory[$e]', '$t_scategory[$e]', '$t_mscategory[$e]', '$t_notes[$e]',   '$a_user_dt', '$a_user_ip', '$a_username')");
    }
    else 
    {
	//echo "update";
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
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
	<style>
	    hr{
	        border-top: 2px solid rgba(0,0,0,.1);
	    }
	</style>
	
	<script type="text/javascript">
	    function print_content()
	    {
	        document.getElementById('print_btn').style.display="none";
	        document.getElementById('logo_div').style.display="block";
	        var content = document.getElementById('print_container').innerHTML;
          var printWindow = window.open('', '', 'width=600,height=600');
          printWindow.document.open();
          printWindow.document.write('<html><head><title>Print</title><link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"><style>.dotted-line {border-bottom:2px dotted #000;white-space: nowrap; overflow: hidden; text-align:center;}</style></head><body><div class="container">');
          printWindow.document.write(content);
          printWindow.document.write('</div></body></html>');
        //   printWindow.document.close();
          printWindow.print();
          document.getElementById('print_btn').style.display="block";
          document.getElementById('logo_div').style.display="none";
	    }
	</script>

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
            <button class="btn btn-warning" type="submit" value="Delete" name="Submit" >Confirm</button>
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
				   if(in_array($subject_id_tmp,$ref_sub_category)==true)
           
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
	
	$department_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT name FROM  staff_dept_master WHERE  del=1 AND id='".$ref_category."'"));
	$department_name=$department_res['name'];
	
	
	
	
	$reg_no_list='';
  $reg_no_tmp=implode("' OR designation='",$ref_sub_category);
  if(trim(str_replace("' OR designation='",'',$reg_no_tmp)))
  $reg_no_list=" AND (designation='$reg_no_tmp') ";
  
  $desg_no_list='';
  $desg_no_tmp=implode("' OR id='",$ref_sub_category);
  if(trim(str_replace("' OR id='",'',$desg_no_tmp)))
  $desg_no_list=" AND (id='$desg_no_tmp') ";
  
  $designation_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT name FROM  staff_desg_master WHERE d_id="'.$ref_category.'" '.$desg_no_list.' AND del=1');
  
//   echo 'SELECT * FROM  staff_desg_master WHERE d_id="'.$ref_category.'" '.$desg_no_list.' AND del=1';

$designation_names='';
  
  while(($designation_res=mysqli_fetch_array($designation_sel))!=false)
  {
     $des_name= $designation_res['name'];
     $designation_names.=$des_name.",";
  }
  
  if($designation_names)
  {
      $designation_names=substr($designation_names,0,-1);
  }
	
    

     
  
  
//   echo $reg_no_list;
//   exit;
	
	$subject_details1='';
	
     $sql_search="SELECT DISTINCT mscategory,mandatory,scategory,mcategory ,notes FROM staff_attachment_setup WHERE del=1 AND department='$ref_category' $reg_no_list ORDER BY id ASC";
	 //echo $sql_search;
	 
	 $mandatory=0;
	 $original=0;
	 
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
         
        $temp_mcat_str=$mcategory_array[$e_mcategory]?$mcategory_array[$e_mcategory]:"";
        //  foreach($mcategory_array as $d_id => $dlabel)
        //  {
        //  if($e_mcategory==$d_id)
        //  $temp_mcat_str=$dlabel;
        //  else
        //  $temp_mcat_str='';
        //  }
         
         $temp_scat_str=$scategory_array[$e_scategory]?$scategory_array[$e_scategory]:'';
        //  foreach($scategory_array as $d_id => $dlabel)
        //  {
        //  if($e_scategory==$d_id)
        //  $temp_scat_str=$dlabel;
        //  else
        //  $temp_scat_str='';
        //  }
    
         $temp_mscat_str=$mscategory_array[$e_mscategory]?$mscategory_array[$e_mscategory]:'';
        //  foreach($mscategory_array as $d_id => $dlabel)
        //  {
        //  if($e_mscategory==$d_id)
        //  $temp_mscat_str=$dlabel;
        //  else
        //  $temp_mscat_str='';
        //  }
    
    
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
     
         if($e_mandatory==1)
         {
            $e_checked='Mandatory'; 
            $mandatory++;
         }
          else
          {
              $e_checked='';
          }
          
          if($e_notes==1)
          {
            $e_nchecked='Original'; 
            $original++;
            
          }
          else
          {
              $e_nchecked='Photo Copy';
          }
        
         $subject_details1.='<tr>
           <td>'.($ecounter+1).'</td>
         	  <td height="30" valign="middle" nowrap="nowrap">'.$temp_mcat_str.'</td>
         	   <td valign="middle" nowrap="nowrap">'.$temp_scat_str.' - '.$temp_mscat_str.'</td>
         	   <td valign="middle" nowrap="nowrap" >'.($e_checked?$e_checked.',':'').' '.$e_nchecked.'</td>
         	    
              
             
               </tr>';
         $ecounter++;
     }
 }
 else
 {
     $subject_details1.='<tr>
    <td colspan="4" style="color:red;text-align:center">No attachments are assigned</td>
     	  
           </tr>	 ';
 }
 
 $sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1'; 
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$banner_image=$row_c_academic['banner_image'];


$i_logo_link="<img src='/img/global_images/$banner_image'  />";
 
 $subject_details='<div class="row" id="print_container">
     
     <div class="col-sm-12">
 <section class="panel">
    <input type="button" value="Print" id="print_btn" onclick="print_content()" class="btn btn-success" style="float:right;border:1px solid black;">
 <div class="panel-body">
 <div class="form">
  <div class="form-group ">
  
  <div class="col-sm-12" style="display:none" id="logo_div">
  
  <table class="header_table"  border="0" cellpadding="0" cellspacing="0" width="100%" >
    <tbody>
<tr> <td align="center" height="5" colspan="2"><small>Belive In Possibilities</small></td></tr>
<tr>
      <td height="70" valign="middle" width="30%">'.$i_logo_link.'</td>
      <td nowrap="" align="right" valign="top" width="70%"><div class="promote_card"><p class="pc_title title" style="font-weight:bold;font-size:20px">DESIGNATION BASED CERTIFICATE REPORT</p></div></td>
    </tr>
  </tbody></table>
  
  <hr>
  </div>
  
    <div class="col-sm-12" style="margin:10px 20px">
    <b>Department : </b>&nbsp; '.$department_name.'
    </div>
    
    <div class="col-sm-12" style="margin:10px 20px">
    <b>Designation : </b> &nbsp; '.$designation_names.'
    </div>
    
    <div class="col-sm-12" style="margin:10px 20px">
    <b>Total Certificates  : </b> '.$ecounter.' | <b>Mandatory Certificates  : </b> '.$mandatory.' | <b>Original Certificates  : </b> '.$original.'
    </div>
    
    <div class="col-sm-12" style="margin:10px 20px">
    
    
    <table width="200" cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table table-bordered">
  <tr>
    <td width="30" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">#</td>
   <td width="40" height="30" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" align="center">Category</td>
    <td width="150" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD" >Certificate Name</td>
    <td width="150" valign="middle" nowrap="nowrap" bgcolor="#DDDDDD">Remarks</td>
    
    </tr>

'.$subject_details1.'

 ';

 $subject_details.='
 </table>
 </div>

    <div class="col-sm-12 text-right" style="display:none">
    <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
	 
    <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_removeRow()" title="Delete Row" value="-" type="button"> 
    </div>
    </div>

 

 </div>
 </div>
 </section>
 </div>


 </div>

 <div class="row" style="display:none">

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
								   
<?PHP  } ?>
                                  </form>
                              </div>
						  <?PHP    echo $report ?>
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
 <textarea id="e_hd_mcategory" style="display:none;"><?PHP  echo $mcategory_str ?></textarea>
  <textarea id="e_hd_scategory" style="display:none;"><?PHP  echo $scategory_str ?></textarea>
<span id="update_script">  </span>



   <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
   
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
	cellTwo.innerHTML = iteration;

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML = '<input name="mandatory['+i+']" id="mandatory_'+i+'" class="form-control" type="checkbox"   value="1" />';

	var cellTwo = row.insertCell(2);
	cellTwo.innerHTML='<select name="mcategory['+i+']" id="mcategory_'+i+'" class="form-control"   onchange="call_scategory('+i+',this.value)"><option value="">--Select--</option>'+document.getElementById('e_hd_mcategory').value+'</select>';

	var cellTwo = row.insertCell(3);
	cellTwo.id="scategory_span_"+i;
	cellTwo.innerHTML='<select name="scategory['+i+']" id="scategory[]" class="form-control"  onchange="call_mscategory('+i+',this.value)"><option value="">--Select--</option>'+document.getElementById('e_hd_scategory').value+'</select>';

	var cellTwo = row.insertCell(4);
	cellTwo.id="mscategory_span_"+i;
	cellTwo.innerHTML='<select name="mscategory['+i+']" id="mscategory[]" class="form-control" ><option value="">--Select--</option></select>';


	var cellTwo = row.insertCell(5);
	cellTwo.innerHTML='<input name="notes['+i+']" id="notes_'+i+'" class="form-control" type="checkbox"   value="1" />';
 
	var cellTwo = row.insertCell(6);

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
