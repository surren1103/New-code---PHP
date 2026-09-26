<?PHP 
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$a_username=$_SESSION['suclgusername_login']; 
date_default_timezone_set(ADMIN_TIME_ZONE);
if($_SERVER['REQUEST_METHOD']=='POST')
{
    $cir_id=$_POST['cir_id'];
     $c_acknowledge=$_POST['c_ack'];
     $c_ack_reply=$_POST['ack_reply'];
     $sql_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,c_read,ack_date FROM circular_read_tb WHERE del=1 AND  circular_id='.$cir_id.' AND staff_id='.$a_username.' AND circular_from="general"');
     if(mysqli_num_rows($sql_section_region)>0)
     {
         $result=mysqli_fetch_array($sql_section_region);
         $cr_id=$result[0];
         
         $r_ack_date=$result[2];
     
     if($r_ack_date=="0000-00-00 00:00:00")
     {
        $ack_date1=date('Y-m-d H:i:s'); 
     }
     else
     {
        $ack_date1= $r_ack_date;
     }
     
     
     $reply_date1='';
     if($c_ack_reply)
     {
       $reply_date1=date('Y-m-d H:i:s');  
     }
     
     $sql_query='UPDATE circular_read_tb SET
	c_acknowledge=  "'.$c_acknowledge.'",
	ack_reply="'.$c_ack_reply.'",
	ack_date="'.$ack_date1.'",
	reply_date="'.$reply_date1.'",
	updated_dt= "'.$a_user_dt.'",
	updated_ip= "'.$a_user_ip.'",
	updated_by= "'.$a_username.'"
	where id = "'.$cr_id.'"';
         
    //      $sql_query='UPDATE circular_read_tb SET
    // 	c_acknowledge=  "'.$c_acknowledge.'",
    // 	ack_reply="'.$c_ack_reply.'",
    // 	updated_dt= "'.$a_user_dt.'",
    // 	updated_ip= "'.$a_user_ip.'",
    // 	updated_by= "'.$a_username.'"
    // 	where id = "'.$cr_id.'"';
    
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
         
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
$cid=$_REQUEST['id'];
$ref_cid='';
if($cid){
    $cid_tmp=explode('___',$cid );
    if($cid_tmp[1]==md5($cid_tmp[0].'__stu_cur'))
     $ref_cid=$cid_tmp[0];                                       
}

 $sql_sub="SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username' ";
$result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_sub); 
$row_section=mysqli_fetch_array($result_sub);
$s_id=$row_section['id']; 
     
 
                                          

$cmm_fdate=date('Y-m-d', strtotime('+5 days'));
$today_date=date('Y-m-d');
//$today_date=date('Y-m-d', strtotime('-65 days'));
/*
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

*/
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
			   <!-- Popup message-->

        

                               <?PHP 
                               $total_staff_count=0;
                               if($ref_cid){ 
                                    $sql_chapter = 'SELECT * FROM  circular_tb WHERE del=1 AND DATE(c_date) <="'.$cmm_fdate.'" AND id="'.$ref_cid.'"  AND (a_for="all" OR a_for="student")
                                   AND c_status=1 ORDER BY c_date DESC';  
                                    $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_chapter);
                                    if (mysqli_num_rows($result_chapter) > 0) {
                                        $rows = mysqli_fetch_array($result_chapter);
                                       	$f_circular_tid = $rows['id'];
						$p_title= $rows['title'];
						$p_s_title= $rows['s_title'];
						$p_c_date= $rows['c_date'];
						$p_to_date= $rows['to_date'];
						$p_description= $rows['description'];
                        $p_c_venue= $rows['c_venue'];
                       $p_c_attach= $rows['c_attach'];
                       $p_c_acknowledge=$rows['c_acknowledge'];
                       
                       $p_c_attach=stripslashes($p_c_attach);
						
						if($p_c_attach!='') 
                          $p_c_attach_str='<div style="font-size:11px;">Attachment:<a href="../files/circular/'.$p_c_attach.'" target="_blank">'.$p_c_attach.'</a></div>';
                         else
                         $p_c_attach_str='';

						$f_circular_title=stripslashes($p_title);
						$f_circular_notes=stripslashes($p_description);
						$p_c_from=stripslashes($p_c_from);
						$p_c_venue=stripslashes($p_c_venue);
						if($p_c_date!='0000-00-00' && $p_c_date)
						$f_circular_c_date=date('d M Y h:i a',strtotime($p_c_date));
						else
						$f_circular_c_date='';
						if($p_to_date!='0000-00-00' && $p_to_date)
						$f_circular_to_date=date('d M Y h:i a',strtotime($p_to_date));
						else
						$f_circular_to_date='';

                                        $venue = $p_c_venue;
                
                                        
                              //           $circular_details='<p>This is to inform that the <strong>'.$f_circular_title.'</strong> will be held on                                          '.$f_circular_c_date.($venue?' at '.$venue:'').'.</p> ';

	  
    /********* Read or New**************/                              
$sql_section_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,c_read FROM circular_read_tb WHERE del=1 AND  circular_id='.$f_circular_tid.' AND staff_id='.$a_username.' AND circular_from="general"');
$row=mysqli_fetch_array($sql_section_region);
$confirm=$row[0];
$c_read=$row[1];
if(mysqli_num_rows($sql_section_region)==0)
{
    
 $sql_query="INSERT INTO circular_read_tb(staff_id, circular_id, circular_from,c_read,  created_dt, created_ip, created_by)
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

                                $acknowledge_str='';
                                         
                                         $circ_read_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT c_acknowledge,ack_reply,id,c_read,ack_date,reply_date FROM circular_read_tb WHERE del=1 AND  circular_id='.$f_circular_tid.' AND staff_id='.$a_username.' AND circular_from="general"'));
                                         
                                         $color="red";
                                         $c1="";
                                         $cr_acknowledge=$circ_read_res[0];
                                         $ack_reply=$circ_read_res[1];
                                         $cack_date=$circ_read_res[4];
                                         $creply_date=$circ_read_res[5];
                                         if($cr_acknowledge==1)
                                         {
                                             $c1="disabled";
                                             $color="green";
                                         }
                                         if($cr_acknowledge==2)
                                         {
                                             $c1="disabled";
                                             $color="green";
                                         }
                                         
                                         if($p_c_acknowledge==1)
                                         {
                                            $acknowledge_str='<form method="post">
                                            <div class="form">
                                                <div class="form-group">
                                                    
                                                    <input type="button" class="btn " value="Acknowledge" onclick="this.form.submit()" '.$c1.' style="background-color:'.$color.';color:white;">
                                                    
                                                <input type="hidden" name="c_ack" value="'.$p_c_acknowledge.'"/>    
                                                <input type="hidden" name="cir_id" value="'.$f_circular_tid.'"/>    
                                                </div>
                                            </div>
                                            </form>
                                            '; 
                                            
                                             if($cr_acknowledge==1)
                                            {
                                              $ack_date=date('d M Y \@h:i a', strtotime($cack_date));  
                                              $acknowledge_str.= '<div class="col-sm-12">
                                                    <p>Acknowledged on : '.$ack_date.'</p>
                                                </div>';
                                            }
                                         }
                                         
                                         if($p_c_acknowledge==2)
                                         {
                                             $text_display="";
                                             
                                             if($cr_acknowledge==2)
                                            {
                                               $text_display=""; 
                                            }
                                            else
                                            {
                                              $text_display="style=display:none";   
                                            }
                                             
                                             if($ack_reply)
                                             {
                                               $text_display="style=display:none";  
                                             }
                                            $acknowledge_str='<form method="post">
                                            <div class="form">
                                                <div class="form-group">
                                                    
                                                    <input type="button" class="btn " value="Acknowledge" onclick="this.form.submit()" '.$c1.' style="background-color:'.$color.';color:white;">
                                                    
                                                <input type="hidden" name="c_ack" value="'.$p_c_acknowledge.'"/>    
                                                <input type="hidden" name="cir_id" value="'.$f_circular_tid.'"/>    
                                                </div>
                                            </div>
                                            
                                            <div class="row" '.$text_display.'>
                                                    
                                                <div class="col-sm-6">
                                                <label class="control-label">Reply/Message/Notes : </label>
                                                    <textarea class="form-control" name="ack_reply">'.$ack_reply.'</textarea>
                                                </div>
                                                <div class="col-sm-4"></div>
                                                </div>
                                                    
                                                    
                                                    <div class="row" '.$text_display.'>
                                                        <div class="col-sm-2">
                                                        <input type="submit" value="Submit" class="btn btn-primary"  style="margin:10px"/>
                                                        </div>
                                                    </div>
                                            
                                            </form>
                                            '; 
                                            
                                            // if($ack_reply)
                                            // {
                                            //     $acknowledge_str.= '<div class="col-sm-12">
                                            //         <p>Reply : '.$ack_reply.'</p>
                                            //     </div>
                                            //     ';
                                            // }
                                            if($cr_acknowledge==2)
                                            {
                                              $ack_date=date('d M Y \@h:i a', strtotime($cack_date));  
                                              $acknowledge_str.= '<div class="col-sm-12">
                                                    <p>Acknowledged on  '.$ack_date.'</p>
                                                </div>';
                                            }
                                            
                                            if($ack_reply)
                                            {
                                                $reply_date=date('d M Y \@h:i a', strtotime($creply_date));  
                                                $acknowledge_str.= '
                                                <div class="col-sm-12">
                                                    <p>Replied on  '.$reply_date.'</p>
                                                </div>
                                                <div class="col-sm-12">
                                                    <h5><b>Replied Message:</b></h5>
                                                    <p>'.$ack_reply.'</p>
                                                </div>
                                                ';
                                            }
                                         }
                                    		
                                    		echo '<section class="panel">
                                   
                                    <div class="panel-body"> 
                                    <h3 style="margin-bottom:0px;">'.$f_circular_tid.' - '.$f_circular_title.'</h3> 
                                    <div style="font-size:11px;">on ' . $f_circular_c_date . ' - ' . $f_circular_to_date . '</div>
                                    <hr> 
                                     '.$circular_details.$div_circular_agenda.'
                                        <br> '.$p_c_attach_str.'<br>'.($f_circular_notes?'<br><p>'.nl2br($f_circular_notes).'</p><br>':'').'
                                      '.$acknowledge_str.'
                                    </div> </section> ';
                                    	
                                    
                                     
                                     
                                    
                                        	 
                                        $total_staff_count++;
                                         
    
    
                                        
                                    } 
                               }
                               
                               if($total_staff_count==0){
          
                     $sql_chapter = 'SELECT * FROM  circular_tb WHERE del=1  AND DATE(c_date) <="'.$cmm_fdate.'"  AND DATE(to_date) >="'.$today_date.'" AND (a_for="all" OR a_for="student")   AND c_status=1 ORDER BY c_date DESC'; 
                        
                    $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"],  $sql_chapter);
                    if (mysqli_num_rows($result_chapter) > 0) {
                    ?>
                            <section class="panel">
                        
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
                                            $event_stitle=stripslashes(utf8_decode($event_stitle)) ;
                                 
                                  if($event_c_attach!='') 
                          $event_c_attach_str='<div style="font-size:11px;">Attachment:<a href="../files/circular/'.$event_c_attach.'" target="_blank">'.$event_c_attach.'</a></div>';
                         else
                         $event_c_attach_str='';
                                              
                                   
       /**** new or read ********/    
$sql_check_region=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id,c_read FROM circular_read_tb WHERE del=1 AND  circular_id='.$event_id.' AND staff_id='.$a_username.' AND circular_from="general"');
if(mysqli_num_rows($sql_check_region)==0)
$new_read='<sup style="font-size: 13px;color:#e30f0f;margin-left:10px;">New</sup>';   
else
$new_read='<sup style="font-size: 13px;color:#1fa258;margin-left:10px;">Read</sup>';                                          
	                                        $event_id=$event_id.'___'.md5($event_id.'__stu_cur');
                                            $event_from_date = date('d-m-Y h:i a', strtotime($event_from_date));
                                            $event_to_date = date('d-m-Y h:i a', strtotime($event_to_date));
                                            echo '
                                <tr>
                                    <td>
                                    <h4 style="margin-bottom:0px;"><a href="circular.php?id='.$event_id.'">' . $event_stitle.' - ' . $event_title .'</a>'.$new_read.'</h4>
                                    <div style="font-size:11px;">on ' . $event_from_date . ' - ' . $event_to_date . '</div>
                                      '.$event_c_attach_str.'
                                    <a href="circular.php?id='.$event_id.'">Read More</a>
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
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>



   <?PHP    echo $basic_js_details_array['basic'];?>

  </body>
</html>
