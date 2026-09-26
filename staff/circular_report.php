<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
if($_POST['delete']=='Confirm')
{
$confirm=$_POST['confirm'];
$sql_query='UPDATE circular_tb SET
	del= "0",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
if($result)
{
$report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are deleted... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Successful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-danger alert-dismissible fade show" role="alert"><i class="uil uil-exclamation-octagon me-2"></i><strong>Wrong!</strong> Please try again... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Delete','Unsuccessful',$confirm,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
else if($_POST['Submit']=='Save')
{
$edit_row_id=$_POST['edit_row_id'];



$u_c_desc=$_POST['c_desc'];
$u_c_inc_dear=$_POST['c_inc_dear'];
$u_c_address=$_POST['c_address'];
$u_c_format=$_POST['c_format'];
$u_c_for=$_POST['c_for'];
$u_from_date=$_POST['from_date'];
$u_to_date=$_POST['to_date'];
$u_cs_title=$_POST['cs_title'];
$u_c_title=$_POST['c_title'];


$u_circular_from=$_POST['circular_from'];
$t_copyto_dept=$_POST['copyto_dept'];
$t_copyto_board=$_POST['copyto_board'];
$t_cs_signature=$_POST['cs_signature'];
$u_cs_venue=$_POST['cs_venue'];
      
$u_copyto_dept=addslashes(implode(',',$t_copyto_dept));
$u_copyto_board=addslashes(implode(',',$t_copyto_board));
$u_cs_signature=addslashes(implode(',',$t_cs_signature));
    
$edit_row_id=addslashes($edit_row_id);
$u_c_title=addslashes($u_c_title);
$u_cs_title=addslashes($u_cs_title);
$u_c_for=addslashes($u_c_for);
$u_c_format=addslashes($u_c_format);
$u_c_address=addslashes($u_c_address);
$u_c_inc_dear=addslashes($u_c_inc_dear);
$u_c_desc=addslashes($u_c_desc);
if($u_from_date)
$u_from_date=date('Y-m-d',strtotime($u_from_date));
if($u_to_date)
$u_to_date=date('Y-m-d',strtotime($u_to_date));

$u_circular_from=addslashes($u_circular_from);
$u_cs_venue=addslashes($u_cs_venue);

$attach_condition1 = $_FILES['c_attach']['name'];
$attach_file_1=addslashes($_POST['hd_c_attach']);
/*********************Upload Condition One*********************/
if( $attach_condition1 !="")
{
$path_info = pathinfo($_FILES['c_attach']['name']);
// remove escape characters from $_POST array
$fileSize = $_FILES['c_attach']['size'];
$fileSize= $fileSize/1024;
if($fileSize<2048)
{
if (!in_array(strtolower($path_info['extension']),array('pdf','jpeg','gif','jpg','png')))//array('jpeg','gif','jpg')
{
//  die ("Cannot Upload This Type of File:: Only MS Word Format");
$insert_count="1";
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong>Please Upload  PDF,PNG,JPEG,GIF Formats...</div>';
}else{

// remove escape characters from $_POST array
$fileName = $_FILES['c_attach']['name'];
$tmpName  = $_FILES['c_attach']['tmp_name'];
$fileSize = $_FILES['c_attach']['size'];
$fileType = $_FILES['c_attach']['type'];

$fp      = fopen($tmpName, 'r');
$content = fread($fp, filesize($tmpName));
$content = addslashes($content);
fclose($fp);

if(!get_magic_quotes_gpc())
{
$fileName = addslashes($fileName);
}
//generate random number
$random_digit=rand(0000,9999);
$new_file_name=$random_digit.$fileName;
//echo "New_file_name".$new_file_name;
$path= "files/circular/".$new_file_name;

// ***********************************
//if(copy($HTTP_POST_FILES['p_picture']['tmp_name'], $path))
if(copy($_FILES['c_attach']['tmp_name'], $path))
{ }
else
{
echo "Error";
}
}//else condition for jpeg document file
$attach_file_1 =str_replace(" ","%20",$new_file_name);


}else
{
$insert_count="1";
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Image Size Must be less than 2 MB...</div>';
}
}

if($insert_count==0)
{    
  
    
//the submit button has been pressed
$sql_update='UPDATE circular_tb SET
title = "'.$u_c_title.'",
s_title = "'.$u_cs_title.'",
c_date = "'.$u_from_date.'",
a_for = "'.$u_c_for.'",
c_format = "'.$u_c_format.'",
dear_include = "'.$u_c_inc_dear.'",
address_type = "'.$u_c_address.'",
description = "'.$u_c_desc.'",
to_date = "'.$u_to_date.'",
c_from = "'.$u_circular_from.'",
c_attach = "'.$attach_file_1.'",
c_venue = "'.$u_cs_venue.'",
to_dept = "'.$u_copyto_dept.'",
to_board = "'.$u_copyto_board.'",
c_signature = "'.$u_cs_signature.'", 
updated_dt= "'.$a_user_dt.'",
updated_ip= "'.$a_user_ip.'",
updated_by= "'.$a_username.'"
where id ="'.$edit_row_id.'"';

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
if($result)
{
$report='<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="uil uil-user-check  me-2"></i><strong>Success!</strong> Your details are updated... <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
else
{
$report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
}
}
else if(sizeof($_POST['update'])>0)
{
$update=$_POST['update'];
foreach($update as $edit_row_id)
break;

///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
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
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}


$a_username=$_SESSION['stclgusername_login'];
 $sql_desig=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT A.dept_id FROM  dept_auth AS A INNER JOIN staff_profile_tb AS B ON A.dept_hod=B.id WHERE A.del=1 AND B.del=1 AND B.staff_id="'.$a_username.'" '));
$sql_staff_list=explode(',', $sql_desig[0]);


$department_id_str1='';
foreach($sql_staff_list as $did)
{
    $department_id_str1.=' c_from="'.$did.'" OR '; 
}
if($department_id_str1)
{
    $department_id_str1=$department_id_str1?substr($department_id_str1,0,-3):"";
    $department_id_str1=" AND (".$department_id_str1.")";
}



$department_array=array();
                            $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name);
                            $department_array[$c_id]=$category_name;
                            
                            }


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>

	<script>
        function print_content()
        {
           var content = document.getElementById('print_container').innerHTML;
          var printWindow = window.open('', '', 'width=600,height=600');
          printWindow.document.open();
          printWindow.document.write('<html><head><title>Print</title><link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"><style>.dotted-line {border-bottom:2px dotted #000;white-space: nowrap; overflow: hidden; text-align:center;}</style></head><body><div class="container">');
          printWindow.document.write(content);
          printWindow.document.write('</div></body></html>');
        //   printWindow.document.close();
          printWindow.print(); 
        }
 
	</script>
  </head>

  <body data-layout="horizontal" data-topbar="dark" >

<!-- <body data-layout="horizontal"> -->

<!-- Begin page -->
<div id="layout-wrapper">

  <!--header start-->
  <?PHP     require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <!--<?PHP    /* require('sidebar.php'); */?>-->
  <!--sidebar end-->
  <!--main content start-->
 <div class="hori-overlay"></div>
    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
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
				  <section class="card">
                      <div class="card-body">
                        <header class="card-heading">
                                            Filter
                            </header>  

					  <?PHP   
					  
					  $from_date_ref=$_REQUEST['from_date'];
                      $to_date_ref=$_REQUEST['to_date'];
                      $status_ref=$_REQUEST['a_status'];
                      $circular_id_ref=$_REQUEST['circ_id'];
                      $depart_from=$_REQUEST['circular_from'];
                      $default_view_id='';
                      if($status_ref==="")
                      {
                        $status_ref='0';
                      }
					  
					   ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
					    
					    
                                          
                                          <div class="form">
                                
                                              <div class="form-group" style="margin:10px">
                                              <label  class="control-label col-sm-1">
                                              Circular
                                              </label>
                                              <div class="col-sm-3">
                                                <input name="circ_id" type="text" class="form-control" id="circ_id"  value="<?PHP echo $circular_id_ref ?>" placeholder="Circular ID" />
                                              </div>
                                            <label  class="control-label col-sm-1">
                                            Date
                                            </label>
                                            <div class="col-sm-2">
                                              <input name="from_date" type="text" class="calendar form-control" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
                                            </div>
                                
                                
                                            <div class="col-sm-2">
                                              <input name="to_date" type="text" class="calendar form-control " id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
                                            </div>
                                            
                                            <div class="col-sm-1" style="display:none">
                                                 <label for="circular_from" class="control-label ">Department </label>
                                            </div>
                                            
                        					 <div class="col-sm-2" style="display:none"> 
                        					
                                                 <select name="circular_from" id="circular_from" class="form-select" >
                                                     <option value="">--Select--</option>
                                                     <?PHP 
                                                   $department_array=array();
                                                    $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
                                                    $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                                                    while(($row_section=mysqli_fetch_array($result_section))!=false)
                                                    {
                                                    $c_id=$row_section['id'];
                                                    $category_name=$row_section['name'];
                                                    $category_name=stripslashes($category_name);
                                                    $department_array[$c_id]=$category_name;
                                                    if($depart_from==$c_id)
                                                     echo '<option value="'.$c_id.'" selected >'.htmlentities($category_name,ENT_QUOTES).'</option>';
                                                    else
                                                     echo '<option value="'.$c_id.'">'.htmlentities($category_name,ENT_QUOTES).'</option>';
                                                    }
                                                      
                                                     
                                                   ?>
                                                 </select>
                                                  
                                                
                                            </div>
                                            
                                          </div>
                                          <div class="form-group " style="margin:10px 10px 0px 10px">
                                          <?PHP
                                           $c1=$c2=$c3=$c4='';
                                           
                                           if($status_ref=='1')
                                           $c3=' checked ';
                                           else if($status_ref=='0')
                                           $c2=' checked ';
                                           else
                                           $c1=' checked ';
                                          ?>
                                          <label  class="control-label col-sm-1">
                                          Status
                                          </label>
                                            <div class="col-sm-5">
                                              <label><input class="form-check-input" name="a_status" type="radio" id="a_status1" <?PHP echo $c2 ?>  value="0" /> Pending</label>
                                              <label><input class="form-check-input" name="a_status" type="radio" id="a_status2" <?PHP echo $c3 ?>  value="1" /> Approved</label>
                                              <label><input class="form-check-input" name="a_status" type="radio" id="a_status3" <?PHP echo $c1 ?>  value="2" /> All</label>
                                              
                                           &nbsp; &nbsp; &nbsp; <button type="submit" name="Submit" value="Search"   class="btn btn-info"  ><i class="uil uil-search  me-2"></i> Search</button>
                                                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
                                              </div>
                                        </div>
                                    </div>
					    


							 <div class="form-group ">

                                          <div class="col-sm-6">

										  <div class="col-sm-6">

										 <!--  <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="" onKeyUp="dodacheckalphanum(this)"  />-->
										 <!--  </div>-->
										 <!--  <div class="col-sm-2" style="padding-left:0px;">-->

										 <!--  <button class="btn btn-sm btn-info icon-search"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >-->
										 <!--</button>-->
										 
										 
										 
										 
										   </div>
                                          </div>

										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP

								// 		if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
								// 		{
								// 		  $status_src='';
        //                                     if(strtolower($_REQUEST['search'])=='approved')
        //                                     $status_src='OR status=1 '; 
        //                                     else if(strtolower($_REQUEST['search'])=='pending')
        //                                     $status_src='OR status=0 ';  
                                              
								// 		   $search_string=" AND ( title LIKE '%".addslashes($_REQUEST['search'])."%'  OR s_title LIKE '%".addslashes($_REQUEST['search'])."%' OR a_for LIKE '%".addslashes($_REQUEST['search'])."%' OR description LIKE '%".addslashes($_REQUEST['search'])."%'  $status_src )  ";
								
								$from_date=$from_date_ref;
                                 $to_date=$to_date_ref;
                                 $str_date_ref='';
                                if($from_date!='')
                                {
                                $from_date=date('Y-m-d',strtotime($from_date));
                                $str_date_ref="AND  date(	c_date )>='$from_date' ";
                                }
                                if($to_date!='')
                                {
                                $to_date=date('Y-m-d',strtotime($to_date));
                                $str_date_ref.="AND   date(	c_date )<='$to_date' ";
                                }
                                if($circular_id_ref)
                                {
                                  $circular_id_ref_list=explode(',',$circular_id_ref);
                                  $circular_str='';
                                  foreach($circular_id_ref_list as $circid)
                                  {
                                    $circid=trim($circid);
                                    if($circid)
                                    $circular_str.=' id="'.$circid.'" OR ';
                                  }
                                  if($circular_str)
                                  $str_date_ref.=' AND ('.substr($circular_str,0,-3).' )';
                                }
										  
										
//  $news_link_details="search=".addslashes($_REQUEST['search'])."&";
$news_link_details='a_status='.$status_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&circ_id='.$circular_str.'&';
										
										$status_check='';
										
										if($status_ref=='0' || $status_ref=='1')
										{
										   $status_check=' AND c_status='.$status_ref; 
										}
										
										$department_check='';
										
										if($depart_from)
										{
										 $department_check=' AND c_from='.$depart_from;   
										}

										 $sql_section_region='SELECT * FROM circular_tb  where  del =1   '.$status_check.' '.$str_date_ref.' '.$department_id_str1.' ';
								// 		 echo $sql_section_region;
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
                        <div class="col-sm-12" align="right" style="margin:10px">
                            <button type="button" value="Print" class="btn btn-success" onclick="callPrintContent('print_container','1','')"><i class="uil uil-print  me-2"></i> Print</button>
                        </div>          
                        <?PHP 
                          $att_header='';
                          $att_header='Circular Report';
                        //   $from_date_ref1=$from_date_ref;
                        //   $to_date_ref1=$to_date_ref;
                        //   if($from_date_ref1)
                        //   {
                        //       $from_date_ref1=date('d-m-Y',strtotime($from_date_ref1));
                        //     $to_date_ref1=$to_date_ref1?$to_date_ref1:date('d-m-Y'); 
                        //     $att_header[1]=$from_date_ref1.' to '.$to_date_ref1;
                        //   }
                          
                          callPrintHeader($att_header);
                
                        
                        ?>
                        <div class="print_content" id="print_container" style="display:none">
                            <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" id="sample_1">
                            <thead>
                              <tr>

                                <th>Circular Title </th>
								 
								 <th>Circular Date</th>
								 <th>Circular Status</th>
								 <th>Circular From Dept</th>
								 <th>Circular To Dept</th>
								 <th>Circular For</th>
								 <th>Tt.No.of Viewers</th>
								 <th>Viewed Viewer</th>
								 <th>Pending Viewers</th>
                                  <th>Acknowledged</th>
								 <th>Replied</th>
								 
                              </tr>
                            </thead>
                            <tbody>
        
		<?PHP 
		

	 
		$sql='SELECT * FROM  circular_tb WHERE del=1 '.$status_check.' '.$str_date_ref.' '.$department_id_str1.' ORDER BY c_date DESC ';
		
// 		echo $sql;
		
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $rows['id'];
			 $p_title= $rows['title'];
			  $p_from_date= $rows['c_date'];
			 $p_a_for= $rows['a_for'];
            $p_c_status=$rows['c_status'];
            $p_from_dept=$rows['c_from'];
            $p_to_dept=$rows['to_dept'];
            $p_to_staff=$rows['to_staff'];
            $c_acknowledge=$rows['c_acknowledge'];
            $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
              $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
              $row_c_academic=mysqli_fetch_array($result_c_academic);
              $ugr_ayear=$row_c_academic['ug_academic_year'];
              $uga_ayear=$row_c_academic['uga_academic_year'];
              $pg_ayear=$row_c_academic['pg_academic_year'];
              
            
            $department_list=array();
            if($p_from_dept)
            {
                $department_list=explode(",",$p_to_dept);
                
            }
            
            $staff_list=array();
            
            if($p_to_staff)
            {
              $staff_list=explode(",",$p_to_staff);  
            }
            
            $to_dept_list="";
            
            $department_id_str='';
            $i=0;
            foreach($department_list as $did)
            {
                if($department_array[$did]!="")
                {
                   $i++;
                    if($i<=3)
                    {
                   $to_dept_list.= $department_array[$did].",";
                    } 
                }
            //   $to_dept_list.= $department_array[$did].",";
               $department_id_str.=' B.department="'.$did.'" OR';  
            }
            
            if($department_id_str)
            {
                $department_id_str=" AND (".substr($department_id_str,0,-2).")";
            }
            
            $staff_count=0;
            
            $student_count=0;
            
            $cur_date=date("Y-m-d");
            
            $total_viewed_count=0;
            
            $viewed_staff_count=0;
            $viewed_student_count=0;
            
            $ack_count=$replied_count=0;
            
            $ack_staff_count=$ack_student_count=0;
            
            $reply_staff_count=$reply_student_count=0;
            
            if($p_a_for=="all" || $p_a_for=='staff')
            {
                if($p_to_dept=="")
                {
                    $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM staff_profile_tb WHERE del=1 AND(releaving_date='0000-00-00' OR releaving_date>$cur_date)"));
                }
                
                if($p_to_dept)
                {
                    if($p_to_staff=="")
                    {
                      $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select A.id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id WHERE  A.del=1 AND B.del=1 AND (A.releaving_date="0000-00-00" or A.releaving_date>"'.$cur_date.'") '.$department_id_str.' '));   
                    }
                    
                    if($p_to_staff)
                    {
                        $staff_count=sizeof($staff_list);
                    }
                   
                }
                
                if($p_a_for=="all")
                {
                   
                   $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G'  AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                }
                
                
                $viewed_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
                $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
                if($c_acknowledge>0 )
                {
                    $ack_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge>0 AND B.circular_id='$p_id' "));
                
                $ack_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge>0 AND B.circular_id='$p_id' "));
                }
                
                if($c_acknowledge==2)
                {
                    // $reply_staff_count=$reply_student_count=0;
                    
                    $reply_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge=2 AND B.ack_reply!='' AND B.circular_id='$p_id' "));
                
                $reply_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge=2 AND B.ack_reply!='' AND B.circular_id='$p_id' "));
                }
                
            }
            
            
             if($p_a_for=="student")
                {
                   
                //   $student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ")) ;
                   
                //   echo  "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ";
                
                    $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular' AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional' AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G' AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                   
                   $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                   
                    if($c_acknowledge>0 )
                        {
                            
                        
                        $ack_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge>0 AND B.circular_id='$p_id' "));
                        }
                   
                        if($c_acknowledge==2)
                        {
                            // $reply_staff_count=$reply_student_count=0;
                            
                            
                        
                        $reply_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge=2 AND B.ack_reply!='' AND B.circular_id='$p_id' "));
                        }
                }
                
                 
            
            $total_viewed_count=$viewed_student_count+$viewed_staff_count;
            
            $total_viewers=0;
            
            $total_viewers=$student_count+$staff_count;
            
            $ack_count=$ack_staff_count+$ack_student_count;
            
            $replied_count=$reply_staff_count+$reply_student_count;
            
            $to_dept_list=$to_dept_list?substr($to_dept_list,0,-1):"";
            $dept_name=$department_array[$p_from_dept];
            
            if($i>3)
            {
              $to_dept_list=$to_dept_list."...........";  
            } 

			$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    echo '<tr class="odd gradeX" >
					      <td >'.ucwords($p_title).'</td>
                                
                                <td align="right">'.$p_from_date.'</td>
								
								 
								 <td >'.($p_c_status==1?'Approved':'Pending').'</td>
								 
								 <td >'.$dept_name.'</td>
								 <td >'.$to_dept_list.'</td>
								 
                                  <td >'.ucwords($p_a_for).'</td>
                                  <td align="right">'.$total_viewers.'</td>
                                  <td align="right">'.$total_viewed_count.'</td>
                                  <td align="right">'.($total_viewers-$total_viewed_count).'</td>
                                  <td align="right">'.$ack_count.'</td>
                                  <td align="right">'.$replied_count.'</td>
                                  
								
                           </tr>';
						   $counter++;
			}

			}else{
			echo '<tr class="odd gradeX"><td colspan="3">No data available</td> </tr>';

			}



			?>



                            </tbody>
                          </table>
                        </div>
                          <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr>

                                <th>Circular Title </th>
								 
								 <th>Circular Date</th>
								 <th>Circular Status</th>
								 <th>Circular From Dept</th>
								 <th>Circular To Dept</th>
								 <th>Circular For</th>
								 <th>Tt.No.of Viewers</th>
								 <th>Viewed Viewer</th>
								 <th>Pending Viewers</th>
								 <th>Acknowledged</th>
								 <th>Replied</th>
                                  
								 
                              </tr>
                            </thead>
                            <tbody>
        
		<?PHP 
		

	 
		$sql='SELECT * FROM  circular_tb WHERE del=1 '.$status_check.' '.$str_date_ref.' '.$department_id_str1.' ORDER BY c_date DESC LIMIT '.$start.','.$limit;
		
// 		echo $sql;
		
		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $rows['id'];
			 $p_title= $rows['title'];
			  $p_from_date= $rows['c_date'];
			 $p_a_for= $rows['a_for'];
            $p_c_status=$rows['c_status'];
            $p_from_dept=$rows['c_from'];
            $p_to_dept=$rows['to_dept'];
            $p_to_staff=$rows['to_staff'];
            
            $c_acknowledge=$rows['c_acknowledge'];
            
            $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
              $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
              $row_c_academic=mysqli_fetch_array($result_c_academic);
              $ugr_ayear=$row_c_academic['ug_academic_year'];
              $uga_ayear=$row_c_academic['uga_academic_year'];
              $pg_ayear=$row_c_academic['pg_academic_year'];
              
            
            $department_list=array();
            if($p_from_dept)
            {
                $department_list=explode(",",$p_to_dept);
                
            }
            
            $staff_list=array();
            
            if($p_to_staff)
            {
              $staff_list=explode(",",$p_to_staff);  
            }
            
            $to_dept_list="";
            
            $department_id_str='';
            
            $i=0;
            foreach($department_list as $did)
            {
                if($department_array[$did]!="")
                {
                   $i++;
                    if($i<=3)
                    {
                   $to_dept_list.= $department_array[$did].",";
                    } 
                }
                
                
                
               $department_id_str.=' B.department="'.$did.'" OR';  
            }
            
            if($department_id_str)
            {
                $department_id_str=" AND (".substr($department_id_str,0,-2).")";
            }
            
            $staff_count=0;
            
            $student_count=0;
            
            $cur_date=date("Y-m-d");
            
            $total_viewed_count=0;
            
            $viewed_staff_count=0;
            $viewed_student_count=0;
            
            $ack_count=$replied_count=0;
            
            $ack_staff_count=$ack_student_count=0;
            
            $reply_staff_count=$reply_student_count=0;
            
            if($p_a_for=="all" || $p_a_for=='staff')
            {
                if($p_to_dept=="")
                {
                    $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM staff_profile_tb WHERE del=1 AND(releaving_date='0000-00-00' OR releaving_date>$cur_date)"));
                }
                
                if($p_to_dept)
                {
                    if($p_to_staff=="")
                    {
                      $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select A.id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id WHERE  A.del=1 AND B.del=1 AND (A.releaving_date="0000-00-00" or A.releaving_date>"'.$cur_date.'") '.$department_id_str.' '));   
                    }
                    
                    if($p_to_staff)
                    {
                        $staff_count=sizeof($staff_list);
                    }
                   
                }
                
                if($p_a_for=="all")
                {
                   
                   $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G'  AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                }
                
                
                $viewed_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
                $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                if($c_acknowledge>0 )
                {
                    $ack_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge>0 AND B.circular_id='$p_id' "));
                
                $ack_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge>0 AND B.circular_id='$p_id' "));
                }
                
                if($c_acknowledge==2)
                {
                    // $reply_staff_count=$reply_student_count=0;
                    
                    $reply_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge=2 AND B.ack_reply!='' AND B.circular_id='$p_id' "));
                
                $reply_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge=2 AND B.ack_reply!='' AND B.circular_id='$p_id' "));
                }
                
            }
            
            
             if($p_a_for=="student")
                {
                   
                //   $student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ")) ;
                   
                //   echo  "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ";
                
                    $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular' AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional' AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G' AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                   
                   $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                   
                    if($c_acknowledge>0 )
                        {
                            
                        
                        $ack_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge>0 AND B.circular_id='$p_id' "));
                        }
                   
                        if($c_acknowledge==2)
                        {
                            // $reply_staff_count=$reply_student_count=0;
                            
                            
                        
                        $reply_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_acknowledge=2 AND B.ack_reply!='' AND B.circular_id='$p_id' "));
                        }
                }
                
                 
            
            $total_viewed_count=$viewed_student_count+$viewed_staff_count;
            
            $total_viewers=0;
            
            $total_viewers=$student_count+$staff_count;
            
            $ack_count=$ack_staff_count+$ack_student_count;
            
            $replied_count=$reply_staff_count+$reply_student_count;
            
            $to_dept_list=$to_dept_list?substr($to_dept_list,0,-1):"";
            $dept_name=$department_array[$p_from_dept];
            
            if($i>3)
            {
              $to_dept_list=$to_dept_list."...........";  
            }

			$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    echo '<tr class="odd gradeX" >
					      <td >'.ucwords($p_title).'</td>
                                
                                <td align="right">'.$p_from_date.'</td>
								
								 
								 <td >'.($p_c_status==1?'Approved':'Pending').'</td>
								 
								 <td >'.$dept_name.'</td>
								 <td >'.$to_dept_list.'</td>
								 
                                  <td >'.ucwords($p_a_for).'</td>
                                  <td align="right">'.$total_viewers.'</td>
                                  <td align="right">'.$total_viewed_count.'</td>
                                  <td align="right">'.($total_viewers-$total_viewed_count).'</td>
                                  <td align="right">'.$ack_count.'</td>
                                  <td align="right">'.$replied_count.'</td>
								
                           </tr>';
						   $counter++;
			}

			}else{
			echo '<tr class="odd gradeX"><td colspan="3">No data available</td> </tr>';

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
				      

				   <div class="form">

								

                      





									  


                              </div>
							   <?PHP    echo $report ?>
						</div>
                  </section>
                  </div>
                </aside>


              	<!-- last div container-->	 
	
		 </div>
      </div>
      </div>
      <!--main content end-->
  </div>
  
  
  
  
  
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> &copy; <?PHP  echo ADMIN_TITLE ?>.
                        </div>
                   
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->
    <?PHP     echo $basic_theme_details_array['theme']; ?>
<span id="update_script">  </span>

 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'].$basic_js_details_array['text_editor'].$basic_js_details_array['drop_down'];
  ?>
<script>
$(document).ready(function() {
    resetCalendar();

 
 
 
});

function resetCalendar()
{
    // console.log('working');
  $('.calendar').datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 1, startView: 0   });  
}
function callPreview(cid)
{
    window.open('circular_print_preview.php?cid='+cid,'popUpWindow','height=700,width=1000,top=o,left=0');
    
}

function callSMS(id)
{

  if(id)
  {
    dataString="sms_rid="+id+"&flag=1";
    $.ajax({
    type: "POST",
    url: "circular_edit_more.php",
    data: dataString,
     cache:false,
     async: false,
     success:function(response_text)
       {

           var response_arr=response_text.split( "^^^^^" );		
          alert(response_arr[0]);
          //  document.getElementById("btnSMS_"+response_arr[0]).style.display='none';
	
       }
 });
}
  }
 
</script>
  


  </body>
</html>
