<?PHP 
session_start();
if(!$_SESSION['stclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$a_username=$_SESSION['stclgusername_login']; 
if($_SERVER['REQUEST_METHOD']=='POST')
{
 
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
$cid=$_REQUEST['id'];
$ref_cid='';
if($cid){
    $cid_tmp=explode('___',$cid );
    if($cid_tmp[1]==md5($cid_tmp[0].'__stu_cur'))
     $ref_cid=$cid_tmp[0];                                       
}

$sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND  staff_id='$a_username' 
AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) ORDER BY staff_id"; 
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_sub); 
$row_section=mysqli_fetch_array($result_sub);
$s_id=$row_section['id']; 
     
 
                                          

$cmm_fdate=date('Y-m-d', strtotime('+5 days'));
$today_date=date('Y-m-d', strtotime('-65 days'));
$sql_search="SELECT * FROM t_committee_member WHERE del=1 AND staff_id='$s_id'  AND from_date<='$cmm_fdate' AND (to_date>='$today_date' OR  to_date='0000-00-00')  ";  
$result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search); 
$committee_str='';
while(($row_search=mysqli_fetch_array($result_search))!=false)
{ 
    $e_committee_id=$row_search['committee_id']; 
    $committee_str.=" (B.e_department='c_".$e_committee_id."' OR B.e_department LIKE 'c_".$e_committee_id.",%' OR B.e_department LIKE '%,c_".$e_committee_id."' OR B.e_department LIKE '%,c_".$e_committee_id.",%') OR";
}
$committee_str.=" (A.t_committee='".$s_id."' OR A.t_committee LIKE '".$s_id.",%' OR A.t_committee LIKE '%,".$s_id."' OR A.t_committee LIKE '%,".$s_id.",%') OR";
if($committee_str){
    $committee_str=" AND (".substr($committee_str,0,-2)." )";
}


?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?PHP    echo $basic_style_details_array['basic']; ?>
    <style>
    .shide{ display:none; }
    .table thead > tr > th { background: none; border-bottom: 1px; }
    .lr_title{font-size:18px; color:#fff; text-align:left; padding:10px 10px; border-bottom: dotted 1px #F4F4F4; background-color:#D2259F;}
    .leave_request{ border-bottom: dotted 1px #F4F4F4; margin: 0px; padding:8px 10px; }
    .leave_request_id{ font-size:16px; font-weight:bold; padding:0px; margin:0px; }
    .leave_request_status{ font-size:14px; padding:0px; margin:0px; }.title .value{ font-size:18px;  line-height:28px; }
    </style>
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
		  <?PHP    echo $breadcrumb_details ?>
              <div class="row">
				<?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			  
			   
			   ?>
			   <!-- Popup message-->

        

                               <?PHP 
                               $total_staff_count=0;
                               if($ref_cid){ 
                                    $sql_chapter = 'SELECT A.id, A.task_id, A.task_name, A.start_date, A.target_date, B.e_ilocation, B.e_olocation, B.e_department, A.minutes_meeting,A.minutes_attach  
                                    FROM  t_task_allocation AS A INNER JOIN tv_academic_event AS B ON A.ref_id=B.id WHERE 
                                    A.del=1 AND B.del=1 AND DATE(A.start_date) <="'.$cmm_fdate.'" AND DATE(A.target_date) >="'.$today_date.'" AND A.id="'.$ref_cid.'"  '.$committee_str.' 
                                    ORDER BY A.start_date DESC';  
                                    $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_chapter);
                                  
                                    if (mysqli_num_rows($result_chapter) > 0) {
                                        $rows = mysqli_fetch_array($result_chapter);
                                        $f_circular_id = $rows[0];
                                    	$f_circular_tid= $rows[1];
                                    	$f_circular_title= $rows[2];
                                    	$f_circular_c_date= $rows[3];
                                    	$f_circular_to_date= $rows[4];
                                    	$f_circular_iloc= $rows[5];
                                    	$f_circular_eloc= $rows[6];
                                    	$f_circular_dept= $rows[7];
                                    	$f_circular_notes= $rows[8];
                                    	$f_circular_attach= $rows[9];
                                    	
          $minutes_attach_str='';
         $web_gallery_list = explode(',', $f_circular_attach);
         $image_array=array("jpg", "jpeg", "png", "gif" );
        for ($w = 0; $w < sizeof($web_gallery_list); $w++) {
            if(trim($web_gallery_list[$w])){
                $fname=$web_gallery_list[$w];
                $furl='files/task_document/'.$fname;
                $fnamelist=explode('.',$fname); 
                $imgPreview=strtolower($fnamelist[sizeof($fnamelist)-1]);
                $iurl=$furl;
                if(in_array($imgPreview,$image_array)==false)
                $iurl="img/icon/attachment.png";
                
            $minutes_attach_str .= '
                <div id="mm_att_' . $w . '" class="attach_img">
                <a href="' . $furl . '" target="_blank"><img src="' . $iurl . '"   border="0" /> </a> 
                </div>';
            }
        }
        
                                    	
                                    	
                                    	
                                    	$f_circular_id=stripslashes($f_circular_id);
                                    	$f_circular_tid=stripslashes($f_circular_tid);
                                    	$f_circular_title=stripslashes($f_circular_title);
                                    	$f_circular_notes=stripslashes($f_circular_notes);
                                    	if($f_circular_c_date && $f_circular_c_date!='0000-00-00')
                                    	$f_circular_c_date=date('d M Y h:i a',strtotime($f_circular_c_date));
                                    	else
                                    	$f_circular_c_date="";
                                    	if($f_circular_to_date && $f_circular_to_date!='0000-00-00')
                                    	$f_circular_to_date=date('d M Y h:i a',strtotime($f_circular_to_date));
                                    	else
                                    	$f_circular_to_date=""; 
                                    	$f_circular_eloc=stripslashes($f_circular_eloc); 
                                        $e_department=explode(',',$f_circular_dept); 
                                        
                                          
                                       
                                        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  t_committee WHERE del=1 ORDER BY title ASC'); 
                                        $comm_committee_list=array();
                                        while(($rows=mysqli_fetch_array($result))!=false)
                                        {
                                            $p_id = $rows['id'];
                                            $p_title= $rows['title'];  
                                            $comm_committee_list['c_'.$p_id]=stripslashes($p_title); 
                                        }
                                        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC'); 
                                        while(($rows=mysqli_fetch_array($result))!=false)
                                        {
                                            $s_id=$rows['id'];
                                            $category_name=$rows['name'];
                                            $comm_committee_list[$s_id]=stripslashes($category_name); 
                                        } 
                                        
                                        $dept_str='';
                                        if(sizeof($comm_committee_list)!=sizeof($e_department)){
                                            foreach($e_department as $deptid){ 
                                                if($comm_committee_list[$deptid])
                                                $dept_str.=$comm_committee_list[$deptid].', '; 
                                            }
                                            $dept_str=substr($dept_str,0,-2);
                                        }else{
                                            $dept_str='All ';  
                                        }
                                        
                                        $sql_ltype=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  master_setup WHERE category="Event Location"  AND del!=0 AND id="'.$f_circular_iloc.'"');
                            	        $row_ltype=mysqli_fetch_array($sql_ltype);
                                        $ltype_name=$row_ltype['category_name'];  
                                        
                                        $venue = $ltype_name.' '.$f_circular_eloc;
                
                                        
                                      

	  
       
                                    		
                                    		echo '<section class="card">
                                   
                                    <div class="card-body"> 
                                    <h3 style="margin-bottom:0px;color:#6b2d40;">'.$f_circular_tid.' - '.$f_circular_title.'</h3> 
                                    <div style="font-size:11px;">on ' . $f_circular_c_date . ' - ' . $f_circular_to_date . '</div>
                                    <hr> 
                                     
                                      '.($f_circular_notes?'<br><p>'.nl2br($f_circular_notes).'</p><br>':'').'
                                      '.$minutes_attach_str.'
                                      
                                    </div> </section> ';
                                    	
                                    
                                     
                                     
                                    
                                        	 
                                        $total_staff_count++;
                                         
    
    
                                        
                                    } 
                               }
                               
                               if($total_staff_count==0){
                                   
                                   
                                   
                                   
                                  
	   
                     $sql_chapter = 'SELECT A.id, A.task_id, A.task_name, A.start_date, A.target_date FROM  t_task_allocation AS A INNER JOIN tv_academic_event AS B ON A.ref_id=B.id WHERE  A.minutes_meeting!="" AND
                               A.del=1 AND B.del=1 AND DATE(A.start_date) <="'.$cmm_fdate.'" AND DATE(A.target_date) >="'.$today_date.'" '.$committee_str.' 
                               ORDER BY A.start_date DESC'; 
                    $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_chapter);
                    if (mysqli_num_rows($result_chapter) > 0) {
                    ?>
                            <section class="card">
                        
                         <table class="table table-hover personal-task">
                             <tbody>
                                        <?PHP 

                                        while (($row_chapter = mysqli_fetch_array($result_chapter)) != false) {
                                            $event_id = $row_chapter[0];
                                            $event_stitle = $row_chapter[1];
                                            $event_title = $row_chapter[2];
                                            $event_from_date = $row_chapter[3];
                                            $event_to_date = $row_chapter[4];
                                            $event_stitle=stripslashes(utf8_decode($event_stitle)) ;
                                           
	                                        $event_id=$event_id.'___'.md5($event_id.'__stu_cur');
                                            $event_from_date = date('d-m-Y h:i a', strtotime($event_from_date));
                                            $event_to_date = date('d-m-Y h:i a', strtotime($event_to_date));
                                            echo '
                                <tr>
                                    <td>
                                    <h4 style="margin-bottom:0px;"><a href="minutes_meeting.php?id='.$event_id.'" style="color:#6b2d40;">' . $event_stitle.' - ' . $event_title .'</a></h4>
                                    <div style="font-size:11px;">on ' . $event_from_date . ' - ' . $event_to_date . '</div>
                                    <a href="minutes_meeting.php?id='.$event_id.'" class="badge badge-soft-danger">Read More</a>
                                     </td>
                                        <td> </td>
                                </tr>
                                ';
                                        }
                                        ?> </tbody>
                         </table>
                     </section>

                        <?PHP 
                    }
                               }
                            

                               ?>





                           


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



   <?PHP    echo $basic_js_details_array['basic'];?>

  </body>
</html>
