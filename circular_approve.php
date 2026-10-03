<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs
$edit_row_id='';

if($_SERVER['REQUEST_METHOD']=='POST')
{
if(sizeof($_POST['update'])>0)
{
$update=$_POST['update'];
foreach($update as $edit_row_id)
break;
if($edit_row_id){
    $sql='SELECT * FROM  circular_tb WHERE del=1 and id="'.$edit_row_id.'" ';
    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
    $rows=mysqli_fetch_array($result);
    $p_id = $rows['id']; 
    $p_c_signature= explode(',',$rows['c_signature']);
    $a_sign_list=$_POST['sign_'.$p_id];
    $f_sign=implode(',',$a_sign_list);
    $a_status=1;
    foreach($p_c_signature as $csid){
        if(in_array($csid,$a_sign_list)==false){
          $a_status=0;  
        }
    }
    
    
    $sql_update='UPDATE circular_tb SET 
        c_approved = "'.$f_sign.'", 
        c_status = "'.$a_status.'", 
        updated_dt= "'.$a_user_dt.'",
        updated_ip= "'.$a_user_ip.'",
        updated_by= "'.$a_username.'"
        where id ="'.$edit_row_id.'"';

        $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_update);
        if($result)
        {
        $report='<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Approve','Successful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        }
        else
        {
        $report='<div class="alert alert-block alert-danger fade in"> <button data-dismiss="alert" class="close close-sm" type="button"> <i class="icon-remove"></i> </button> <strong>Wrong!</strong> Please try again...</div>';
        ///////////////Update Log////////////////
        $log_object=array($url_ref,'Approve','Unsuccessful',$edit_row_id,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
        insert_log($log_object);
        }
    
    
}    

    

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





?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>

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

					   
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >


							 <div class="form-group ">

                                          <div class="col-sm-6">

										  <div class="col-sm-6">

										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['search']; ?>" onKeyUp="dodacheckalphanum(this)"  />
										   </div>
										   <div class="col-sm-2" style="padding-left:0px;">

										   <button class="btn btn-sm btn-info icon-search"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >
										 </button>
										   </div>
                                          </div>

										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP

										//if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
                    $search = $_REQUEST['search'] ?? '';

if (ctype_alnum(str_replace(' ','',$search)) || ctype_alnum(str_replace(',','',$search)) || ctype_alnum(str_replace('-','',$search)) || ctype_alnum(str_replace('.','',$search)))
										{
										  $status_src='';
                                            if(strtolower($_REQUEST['search'])=='approved')
                                            $status_src='OR status=1 '; 
                                            else if(strtolower($_REQUEST['search'])=='pending')
                                            $status_src='OR status=0 ';  
                                              
										   $search_string=" AND ( title LIKE '%".addslashes($_REQUEST['search'])."%'  OR s_title LIKE '%".addslashes($_REQUEST['search'])."%' OR a_for LIKE '%".addslashes($_REQUEST['search'])."%' OR description LIKE '%".addslashes($_REQUEST['search'])."%'  $status_src )  ";
										  
										
 $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										}

										 $sql_section_region='SELECT * FROM circular_tb  where  del =1  '.$search_string.' ';
										 //echo $sql_section_region;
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

                                <th>Title </th> 
								 <th>Date</th>
                                  <th>Status</th>
								 <th>Approve</th>
								 <th></th>
                              </tr>
                            </thead>
                            <tbody>
		<?PHP 
		
$sql_section='SELECT * FROM  circular_setup WHERE del=1 AND c_type="signature" ORDER BY c_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$sign_text_array=array();
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$c_id=$row_section['id'];
$category_name=$row_section['name'];
$category_name=stripslashes($category_name); 
$sign_text_array[$c_id]=$category_name;
}
                       
	 
		$sql='SELECT * FROM  circular_tb WHERE del=1 '.$search_string.' AND c_signature!="" ORDER BY c_date DESC LIMIT '.$start.','.$limit;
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
            $p_c_sign=$rows['c_signature'];
            $p_a_sign=$rows['c_approved'];
            
            $p_c_sign_list=explode(',',$p_c_sign);
            $p_a_sign_list=explode(',',$p_a_sign);
            $sign_str='';
            foreach($p_c_sign_list as $sid){
                $ckd='';
                if(in_array($sid, $p_a_sign_list)==true)$ckd='checked'; 
               $sign_str.=' <label> <input type="checkbox" name="sign_'.$p_id.'[]" value="'.$sid.'" '.$ckd.' > '.$sign_text_array[$sid].' </label> ';
            }
            
            
            

			$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    echo '<tr class="odd gradeX" >
					      <td >'.ucwords($p_title).'('.$p_a_for.')</td> 
								 <td >'.$p_from_date.'</td>
								 <td >'.($p_c_status==1?'Approved':'Pending').'</td>
                                 
								<td nowrap> '.$sign_str.' </td>
                                 <td nowrap>
								<button class="btn btn-sm btn-primary"   title="Save" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" > Approve </button>

								 
								</td>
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
				      <?PHP 
					   echo $report ?>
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

 <?PHP   echo $basic_js_details_array['basic'];
  ?>


  </body>
</html>
