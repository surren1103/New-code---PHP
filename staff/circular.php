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
$tid=$_REQUEST['c'];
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
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-12 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			  
			   
			   ?>
			   <!-- Popup message-->

        
<div class="row col-sm-12">
                               <?PHP 
                               $total_staff_count=0;
                               if($ref_cid){ 
                                   if($tid=='t'){
                                   
                                    $sql_chapter = 'SELECT A.id, A.task_id, A.task_name, A.start_date, A.target_date, 
                                    B.e_ilocation, B.e_olocation, B.e_department, A.circular_notes, A.circular_agenda 
                                    FROM  t_task_allocation AS A INNER JOIN tv_academic_event AS B ON A.ref_id=B.id WHERE 
                                    A.del=1 AND B.del=1 AND DATE(A.start_date) <="'.$cmm_fdate.'" AND DATE(A.target_date) >="'.$today_date.'" AND A.id="'.$ref_cid.'"  '.$committee_str.' 
                                    ORDER BY A.start_date DESC'; 
                                   }else{
                                       $sql_chapter = 'SELECT * FROM  circular_tb WHERE del=1 AND DATE(c_date) <="'.$cmm_fdate.'" AND id="'.$ref_cid.'"  AND (a_for="all" OR a_for="staff")
                                   AND c_status=1 ORDER BY c_date DESC';   
                                   }
                                 
                                    $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_chapter);
                                    if (mysqli_num_rows($result_chapter) > 0) {
                                    $rows = mysqli_fetch_array($result_chapter);
                                      if($tid=='t'){
                                        $f_circular_id = $rows[0];
                                    	$f_circular_tid= $rows[1];
                                    	$f_circular_title= $rows[2];
                                    	$f_circular_c_date= $rows[3];
                                    	$f_circular_to_date= $rows[4];
                                    	$f_circular_iloc= $rows[5];
                                    	$f_circular_eloc= $rows[6];
                                    	$f_circular_dept= $rows[7];
                                    	$f_circular_notes= $rows[8];
                                    	$f_circular_agenda= $rows[9];
                                    	
                                    	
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
                
    
    
             /********* Read or New**************/                              
$sql_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,c_read FROM circular_read_tb WHERE del=1 AND  circular_id='.$f_circular_id.' AND staff_id='.$a_username.' AND circular_from="committee"');
$row=mysqli_fetch_array($sql_section_region);
$confirm=$row[0];
$c_read=$row[1];
if(mysqli_num_rows($sql_section_region)==0)
{
    
 $sql_query="INSERT INTO circular_read_tb(staff_id, circular_id, circular_from,c_read,  created_dt, created_ip, created_by)
VALUES( '$a_username', '$f_circular_id','committee', '1',  '$a_user_dt', '$a_user_ip', '$a_username')";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}else
{
    $c_read=  $c_read+1;
    $sql_query='UPDATE circular_read_tb SET
	c_read=  "'.$c_read.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}                                   

                                         $circular_details='<p>This is to inform that the <strong>'.$f_circular_title.'</strong> will be held on 
                                         '.$f_circular_c_date.' at '.$venue.'. 
                                          '.$dept_str.' departments members have to attend the same.</p> ';
       
$div_circular_agenda='';
if($f_circular_agenda==1){

	 $row_count_agenda=0;				
	 $sql_agenda='SELECT * FROM t_task_allocation_mmagenda WHERE del=1 AND  t_task_allocation_id="'.$f_circular_id.'" ORDER BY id ASC '; 
     $result_agenda=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_agenda);
	  $row_count_agenda= mysqli_num_rows($result_agenda);
	  $counter_a=0;
	  if($row_count_agenda>0){
	      $div_circular_agenda='
	      <p style="font-size:16px;font-weight:bold; text-decoration:underline;">Agenda</p>
	      <table class="table_2" id="sample_cagenda" style="text-align:justify;width: 50%;">
            <thead>
               <tr> 
			    <th class="border_all" style="width:10px;">#</th> 
				<th class="border_top border_bottom border_right" style="width:450px;text-align:left;">Title</th>  
			
              </tr>
            </thead>
            <tbody>';         
		  while(($row_agenda=mysqli_fetch_array($result_agenda))!=false)
	     {
	        $agenda_id=$row_agenda['id']; 
	        $agenda_title=$row_agenda['agenda_title']; 
		 
		
            $div_circular_agenda.='<tr class="odd gradeX"> 
             <td class="border_left border_bottom border_right" valign="top">'.($counter_a+1).'</td> 
            <td class="border_bottom border_right" >'.$agenda_title.'</td> 
            </tr>';
  
			$counter_a++;		  
	  } 
	  $div_circular_agenda.='</tbody> </table>';
	  }
 
}
                                         }else{
                                    
                        $f_circular_tid = $rows['id'];
						$p_title= $rows['title'];
						$p_s_title= $rows['s_title'];
						$p_c_date= $rows['c_date'];
						$p_to_date= $rows['to_date'];
						$p_description= $rows['description'];
						$p_c_attach= $rows['c_attach'];
                        $p_c_venue= $rows['c_venue'];
                       

						$f_circular_title=stripslashes($p_title);
						$f_circular_notes=stripslashes($p_description);
						//$p_c_from=stripslashes($p_c_from);
                        $p_c_from = stripslashes($p_c_from ?? '');
						$p_c_venue=stripslashes($p_c_venue);
						$p_c_attach=stripslashes($p_c_attach);
						
						if($p_c_attach!='') 
                          $p_c_attach_str='<div style="font-size:11px;">Attachment:<a href="../files/circular/'.$p_c_attach.'" target="_blank">'.$p_c_attach.'</a></div>';
                         else
                         $p_c_attach_str='';
                         
						if($p_c_date!='0000-00-00' && $p_c_date)
						$f_circular_c_date=date('d M Y h:i a',strtotime($p_c_date));
						else
						$f_circular_c_date='';
						if($p_to_date!='0000-00-00' && $p_to_date)
						$f_circular_to_date=date('d M Y h:i a',strtotime($p_to_date));
						else
						$f_circular_to_date='';

                                        $venue = $p_c_venue;
                
                                        
                                       //  $circular_details='<p>This is to inform that the <strong>'.$f_circular_title.'</strong> will be held on                                         '.$f_circular_c_date.($venue?' at '.$venue:'').'.</p> ';       
            /********* Read or New**************/                              
$sql_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,c_read FROM circular_read_tb WHERE del=1 AND  circular_id='.$f_circular_tid.' AND staff_id='.$a_username.' AND circular_from="general"');
$row=mysqli_fetch_array($sql_section_region);
$confirm=$row[0];
$c_read=$row[1];
if(mysqli_num_rows($sql_section_region)==0)
{
    
 $sql_query="INSERT INTO circular_read_tb(staff_id, circular_id, circular_from,c_read, created_dt, created_ip, created_by)
VALUES( '$a_username', '$f_circular_tid','general', '1',  '$a_user_dt', '$a_user_ip', '$a_username')";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}else
{
    $c_read=  $c_read+1;
    $sql_query='UPDATE circular_read_tb SET
	c_read=  "'.$c_read.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$confirm.'"';

$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
}                                            
                                             
                                             
                                             
                                         }
       
                                    		
                                    		echo '<section class="card">
                                   
                                    <div class="card-body"> 
                                    <h3 style="margin-bottom:0px;">'.$f_circular_tid.' - '.$f_circular_title.'</h3> 
                                    <div style="font-size:11px;">on ' . $f_circular_c_date . ' - ' . $f_circular_to_date . '</div>
                                    <hr> 
                                     '.$circular_details.$div_circular_agenda.'
                                     <br> '.$p_c_attach_str.'<br>'.($f_circular_notes?'<p>'.nl2br($f_circular_notes).'</p><br>':'').'
                                    </div> </section> ';
                                    	
                                    
                                     
                                     
                                    
                                        	 
                                        $total_staff_count++;
                                         
    
    
                                        
                                    } 
                               }
                               
                               if($total_staff_count==0){
	 
                    /*********** General Circular *****/
                   $today_date2=date('Y-m-d');
                     $sql_chapter = 'SELECT * FROM  circular_tb WHERE del=1  AND DATE(c_date) <="'.$cmm_fdate.'"  AND DATE(to_date) >="'.$today_date2.'" AND (a_for="all" OR a_for="staff")   AND c_status=1 ORDER BY c_date DESC'; 
                        
                    $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_chapter);
                    if (mysqli_num_rows($result_chapter) > 0) {
                    ?>
                            <div class="col-lg-6"><section class="card">
                        <h3  style="padding-left:12px;padding-top:12px">General Circular</h3>
                         <div class="table-responsive">
                         <table class="table table-hover personal-task">
                             <tbody>
                                        <?PHP 

                                        while (($row_chapter = mysqli_fetch_array($result_chapter)) != false) {
                                            $event_id = $row_chapter['id'];
                                            $event_stitle =$row_chapter['s_title'];
                                            $event_title = $row_chapter['title'];
                                            $event_from_date = $row_chapter['c_date'];
                                            $event_to_date = $row_chapter['to_date'];
                                    $event_c_attach = $row_chapter['c_attach'];
                                            //$event_stitle=stripslashes(utf8_decode($event_stitle)) ;
                                            $event_stitle = stripslashes($event_stitle ?? '');
                                            
                  /**** new or read ********style="font-size: 13px;color:#e30f0f;margin-left:10px;"style="font-size: 13px;color:#1fa258;margin-left:10px;"****/    
$sql_check_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,c_read FROM circular_read_tb WHERE del=1 AND  circular_id='.$event_id.' AND staff_id='.$a_username.' AND circular_from="general"');
if(mysqli_num_rows($sql_check_region)==0)
$new_read='<sup  style="font-size: 11px;margin-left:10px;" class="badge bg-danger">New</sup>';   
else
$new_read='<sup  style="font-size: 11px;margin-left:10px;" class="badge bg-success">Read</sup>';   
               
                    $event_id=$event_id.'___'.md5($event_id.'__stu_cur');
                    $event_from_date = date('d-m-Y h:i a', strtotime($event_from_date));
                                            $event_to_date = date('d-m-Y h:i a', strtotime($event_to_date));
                          if($event_c_attach!='') 
                          $event_c_attach_str='<div style="font-size:11px;">Attachment:<a href="../files/circular/'.$event_c_attach.'" target="_blank">'.$event_c_attach.'</a></div>';
                         else
                         $event_c_attach_str='';
                                            
                             echo '
                                <tr>
                                    <td>
                                    <h4 style="margin-bottom:0px;"><a href="circular.php?id='.$event_id.'&c=c">' . $event_stitle.' - ' . $event_title .'</a>'.$new_read.'</h4>
                                    <div style="font-size:11px;">on ' . $event_from_date . ' - ' . $event_to_date . '</div>
                                   '.$event_c_attach_str.'
                                    <a href="circular.php?id='.$event_id.'&c=c" class="badge badge-soft-danger">Read More</a>
                                     </td>
                                        <td> </td>
                                </tr>
                                ';
                                        }
                                        ?> </tbody>
                         </table></div>
                     </section></div>

                        <?PHP 
                    }
                    
                    /*************************/
                      /*********** Committee Circular *****/
                     $sql_chapter = 'SELECT A.id, A.task_id, A.task_name, A.start_date, A.target_date FROM  t_task_allocation AS A INNER JOIN tv_academic_event AS B ON A.ref_id=B.id WHERE 
                               A.del=1 AND B.del=1 AND DATE(A.start_date) <="'.$cmm_fdate.'" AND DATE(A.target_date) >="'.$today_date.'" '.$committee_str.' 
                               ORDER BY A.start_date DESC'; 
                    //$result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_chapter);
                    $event_stitle = stripslashes($event_stitle ?? '');
                    if (mysqli_num_rows($result_chapter) > 0) {
                    ?>
                           <div class="col-lg-6"> <section class="card">
                         <h3 style="padding-left:12px;padding-top:12px">Committee Circular</h3>
                          <div class="table-responsive">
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
                                            
                                    
                  /**** new or read ********/    
$sql_check_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,c_read FROM circular_read_tb WHERE del=1 AND  circular_id='.$event_id.' AND staff_id='.$a_username.' AND circular_from="committee"');
if(mysqli_num_rows($sql_check_region)==0)
$new_read='<sup style="font-size: 11px;margin-left:10px;" class="badge bg-danger">New</sup>';   
else
$new_read='<sup style="font-size: 11px;margin-left:10px;" class="badge bg-success">Read</sup>';   
               
                                           
	                                        $event_id=$event_id.'___'.md5($event_id.'__stu_cur');
                                            $event_from_date = date('d-m-Y h:i a', strtotime($event_from_date));
                                            $event_to_date = date('d-m-Y h:i a', strtotime($event_to_date));
                                            echo '
                                <tr>
                                    <td>
                                    <h4 style="margin-bottom:0px;"><a href="circular.php?id='.$event_id.'&c=t">' . $event_stitle.' - ' . $event_title .'</a>'.$new_read.'</h4>
                                    <div style="font-size:11px;">on ' . $event_from_date . ' - ' . $event_to_date . '</div>
                                    <a href="circular.php?id='.$event_id.'&c=t" class="badge badge-soft-danger">Read More</a>
                                     </td>
                                        <td> </td>
                                </tr>
                                ';
                                        }
                                        ?> </tbody>
                         </table>
                         </div>
                     </section></div>

                        <?PHP 
                    }
                    /****************************/
                    
                    
                    
                    
                    
                    
                    
                    
                    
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
