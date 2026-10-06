<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  if($_POST['Submit']=='Go')
  {


    $search_by=$_POST['search_by'];
    $search_input=$_POST['search_input'];
    $search_category=$_POST['search_category'];
    $payroll_month=$_POST['payroll_month'];
    
     $p_affidavit=$_POST['affidavit'];
    
    $affidavit_str='';
    if($p_affidavit==1)
    {
       $affidavit_str=' AND p_main=1 '; 
    }
    else
    $affidavit_str='';
    
    
    
    
    
    
    
    
    
    
    
    $current_date=date('Y-m-d');
    $student_subject_details='';
    $result_found_count=0;
    $sql_sub='';
    if($search_by=='roll_no')
    {

    $search_input_temp=explode(',',$search_input);
    for($i=0;$i<sizeof($search_input_temp);$i++)
    {
    $search_input_temp[$i]=trim($search_input_temp[$i]);
    if($search_input_temp[$i]!='')
    {
    $search_input_list.= ' staff_id="'.$search_input_temp[$i].'" OR';
    }
    }
    if($search_input_list)
    {
    $search_input_list=substr($search_input_list,0,-2);
    $search_input_list=" AND ( $search_input_list ) ";

    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 $search_input_list AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    }
    }
    else if($search_by=='category')
    {
    if($search_category=='All')
    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1  AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    else if($search_category)
    $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND subject_specialization='$search_category' AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id";
    }

    if($sql_sub)
    {
    	$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
    	$counter=0;
    	$t_count=mysqli_num_rows($result_sub);
    	if($t_count>0)
    	{

    		$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
    		$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    		$row_c_academic=mysqli_fetch_array($result_c_academic);
    		$di_semester_enable=$row_c_academic['di_semester_enable'];
    		$tri_semester_enable=$row_c_academic['tri_semester_enable'];
    		$i_name=$row_c_academic['institution_name'];
    		$i_name_2=$row_c_academic['institution_name_2'];
    		$i_logo=$row_c_academic['institution_logo'];
    		$i_address=$row_c_academic['instution_address'];
    		$academic_year_ref=$row_c_academic['academic_year'];

    		$i_name_str=stripslashes($i_name.' '.$i_name_2);
    		$a_signature_image_link='';
    		$a_signature_name='Principal';

    		$sql_c_academic='SELECT * FROM basic_banner_tb WHERE del=1 AND id=1';
    		$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    		$row_c_academic=mysqli_fetch_array($result_c_academic);
    		$banner_image=$row_c_academic['banner_image'];
    	//	$banner_image_small="<img src='img/global_images/$banner_image'  width='300'  />";
    	//	$banner_image="<img src='img/global_images/$banner_image'  width='400' height='80'  />";

    		$department_array=array();
    		$designation_array=array();
    		$sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
    		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    		while(($row_section=mysqli_fetch_array($result_section))!=false)
    		{
    		$c_id=$row_section['id'];
    		$category_name=$row_section['name'];
    		$category_name=stripslashes($category_name);
    		$department_array[$c_id]=$category_name;
    		}
    		$sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
    		$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
    		while(($row_section=mysqli_fetch_array($result_section))!=false)
    		{
    		$c_id=$row_section['id'];
    		$category_name=$row_section['name'];
    		$category_name=stripslashes($category_name);
    		$designation_array[$c_id]=$category_name;
    		}





    	while(($row_section=mysqli_fetch_array($result_sub))!=false)
    	  {
    			$s_id=$row_section['id'];
    			
       
     	$s_designation='';
    	$s_department='';
    	$sql_search="SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$s_id' AND is_academic=1 ORDER BY id ASC";
    	$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
    	if(mysqli_num_rows($result_search)>0)
    	{
    	$row_search=mysqli_fetch_array($result_search);
    	$e_department=$row_search['department'];
    	$e_designation=$row_search['designation'];

    	$s_designation=$designation_array[$e_designation];
    	$s_department=$department_array[$e_department];
    	}
    




  

$id_cards_details.='<div id="total_con" style="page-break-after:always;">
<div id="mark_content">';

  $sql_section='SELECT * FROM  edu_setup_tb WHERE del!=0 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
      $a_id=$row_section['id'];
      $category_sname=$row_section['category_sname'];
      $department_array1[$a_id]=$category_sname;
      $final_department_str.='<option value="'.$a_id.'">'.$category_sname.'</option>';
     }

  $id_cards_details.='



  <tr> <td valign="bottom" width="98%">
        <table cellpadding="3" cellspacing="0" class="table_border" border="1">';
        
        $sql_group="SELECT p_title_name, p_attachment FROM staff_publication_tb  WHERE del=1 AND staff_id='$s_id' AND  p_attachment!='' $affidavit_str ORDER BY id ASC";
      //  echo $sql_group;
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        $attached_document_str=''; 
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $r_title=$row_group[0];
        $r_attach_file=$row_group[1];
       
        $ext = pathinfo($r_attach_file, PATHINFO_EXTENSION);
       
    
if($ext=="jpg" || $ext=="jpeg" || $ext=="gif"){
  $staff_photo_link="<img src='files/publication_docs/$r_attach_file' width=760 height=1100 />";
}
else{

    if($r_attach_file)
    {
    //   $staff_photo_link="<a href='files/staff_documents/$r_attach_file' target='_blank'><strong>Attachment: PDF Documents</strong></a>"; 
      $staff_photo_link='<iframe src="files/publication_docs/'.$r_attach_file.'" width="760" height="1100" ></iframe>';
    }

}



//  



             $id_cards_details.='<tr>
        	   <td valign="middle">
        	   <h4>'.$r_title.'</h4>
        	   '.$staff_photo_link.'</td>
              </tr>';
     
              
              
        $ecounter++;
        }
        }
        
     $sql_group="SELECT attach_id, attach_file FROM staff_attachment_tb  WHERE del=1 AND s_id='$s_id' AND  attach_file!='' ORDER BY id ASC";
      //  echo $sql_group;
        $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
        if(mysqli_num_rows($result_group)>0)
        {
        $ecounter=0;
        $attached_document_str=''; 
        while(($row_group=mysqli_fetch_array($result_group))!=false)
        {
        $r_attach_id=$row_group[0];
        $r_attach_file=$row_group[1];
       
        $ext = pathinfo($r_attach_file, PATHINFO_EXTENSION);
       
    
if($ext=="jpg" || $ext=="jpeg" || $ext=="gif"){
  $staff_photo_link="<img src='staff_document_download.php?f=".rawurlencode($r_attach_file)."' width=760 height=1100 />";
}
else{

    if($r_attach_file)
    {
    //   $staff_photo_link="<a href='files/staff_documents/$r_attach_file' target='_blank'><strong>Attachment: PDF Documents</strong></a>"; 
      $staff_photo_link='<iframe src="staff_document_download.php?f='.rawurlencode($r_attach_file).'" width="760" height="1100" ></iframe>';
    }

}



//  



             $id_cards_details.='<tr>
        	   <td valign="middle"> '.$staff_photo_link.'</td>
              </tr>';
     
              
              
        $ecounter++;
        }
        }
   

        
    	
    	$id_cards_details.='
    	</table></td></tr>';
       	    	
    

$result_found_count++;
    				$counter++;
    	  }
    		}
}


  
        $bs_post_data = print_r($_REQUEST, true);
        $bs_post_data =addslashes($bs_post_data);
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Generate','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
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
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];


$af_check='';
if($_POST['affidavit']==1)
{
  $af_check='checked';  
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
    <div class="col-sm-3">
      <?PHP
        $search_by_ref=$_POST['search_by'];
        $c1=$c2='';
        if($search_by_ref=='category')
        $c2='checked';
        else
        $c1='checked';

 		   if($_SERVER['REQUEST_METHOD']=='POST')
 		   {
 		   if($_POST['front_enable']==1)
 		   $check_11='checked="checked"';
 		   else
 		   $check_11='';
 		   if($_POST['back_enable']==1)
 		   $check_12='checked="checked"';
 		   else
 		   $check_12='';
 		   }
 		   else
 		   {
 		   $check_11='checked="checked"';
 		   $check_12='checked="checked"';
 		   }
      ?>
      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="col-sm-12">
      <div class="form">
      <div class="form-group ">
      <label  class="control-label col-sm-12">
      Search By
      </label>
      <div class="col-sm-12">
        <label>    <input name="search_by" type="radio" value="roll_no" <?PHP echo $c1 ?> onClick="callSearchOption()"/>
           Staff ID</label>
        <label>  <input name="search_by" type="radio" value="category" <?PHP echo $c2 ?> onClick="callSearchOption()"/>
            Category </label>
            
             <label>  <input name="affidavit" type="checkbox" value="1" <?PHP echo $af_check;?> />
            Only Affidvt. Attachments </label>
      </div>
      </div>
      <div class="form-group ">
      <?PHP
      $hide_1=$hide_2=' style="display:none;" ';
      if($search_by_ref=='category')
      $hide_2='';
      else
      $hide_1='';

          $final_result_details='<div  id="rollno_search" '.$hide_1.'> <div class="col-xs-12"><input name="search_input" type="text" class="form-control" id="search_input" placeholder="staff ID seperated by ," value="'.$_POST['search_input'].'"/></div>   </div>';

          $final_result_details.='<div class="col-sm-12" id="batch_search" '.$hide_2.'> <select name="search_category" id="search_category" class="form-control" >
          <option value="">--Select--</option>';
          $sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
          $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
          while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
          {
        $s_id=$row_c_academic['id'];
                                                                  $category_name=$row_c_academic['category_name'];
          if(($s_id==$_POST['search_category']))
          $final_result_details.='<option value="'.$s_id.'"  selected>'.$category_name.'</option>';
          else
          $final_result_details.='<option value="'.$s_id.'"  >'.$category_name.'</option>';
          }
          $final_result_details.='</select></div></div>
             <div class="form-group "><div class="col-xs-12"><button class="btn btn-lg btn-danger pull-right" name="Submit" type="submit" value="Go">Go</button></div>';

          echo $final_result_details;
      ?>
      </div>
      <div class="form-group" id="sResult_pane">

      </div>

      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" id="form_details_pane">
  <?PHP 
  if($result_found_count!='')
  {
      echo  '<div class="row"><div class="col-sm-12  padding-tb15">
      <section class="panel">
        <div class="row col-sm-12  padding-tb15">
        <div class="form">
           <div class="col-sm-8">
           <p class="text-danger">Search results : '.($result_found_count+0).' found...</p>
           '.($id_cards_details?' <p>
             Letter generated successfully. Press "Print" button for preview or print.
             </p>':"").'
           </div>
            <div class="col-sm-4">
             '.($id_cards_details?'<input name="Submit2" type="button" class="btn btn-info" id="Submit" onclick="callPrintContent(\'idcard_details_span\',\'0\',\'idcard_style_id\')" value="Print" />':"").'
            </div>
        </div>
        </div>
        </section>
        </div></div>';
        if($id_cards_details)
        echo '<div class="col-sm-12" id="idcard_details_span" >'.$id_cards_details.'</div>';

  }   ?>
      </div>
    </form>
    <textarea id="idcard_style_id" style="display:none;"><?PHP $style_txt="<link href='css/affidavit.css' rel='stylesheet' type='text/css' /> <style>
    #total {
    height: 1300px;
    width: 780px;	
    padding-top: 25px;	
    padding-right: 25px;	
    padding-bottom: 0px;	
    padding-left: 35px;
    }
    #total_con {
    height: 1300px;
    width: 780px;	
    padding: 35px;	
    }
    .absolute {
  position: absolute;
  width: 50%;
  bottom: 10px;
  
} 
    </style>"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic']; ?>
   <script type="text/javascript">

   function callSearchOption()
   {
     var sopt=document.getElementsByName('search_by');
     if(sopt[0].checked==true){
       document.getElementById('rollno_search').style.display='block';
       document.getElementById('batch_search').style.display='none';
     }
     else{
       document.getElementById('rollno_search').style.display='none';
       document.getElementById('batch_search').style.display='block';
     }
   }

 <?PHP
  if($id_cards_details) echo "$(document).ready(function() { callPrintContent('idcard_details_span','0','idcard_style_id') });";



 ?>
   </script>
  </body>
</html>
