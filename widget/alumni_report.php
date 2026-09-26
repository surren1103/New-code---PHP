<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$edit_row_id='';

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

$academic_year_ref=$_POST['a_year'];
$course_id=$_POST['a_class'];



?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>
	
	<style>
	     th  {
      border: 1px solid black;
      padding: 8px;
      text-align: left;
    }
    
    td  {
      border: 1px solid black;
      padding: 8px;
      text-align: left;
    }
    
    
	</style>

	<script>
        function print_content()
        {
           var content = document.getElementById('print_container').innerHTML;
          var printWindow = window.open('', '', 'width=600,height=600');
          printWindow.document.open();
          printWindow.document.write('<html><head><title>Print</title><link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"><style>.dotted-line {border-bottom:2px dotted #000;white-space: nowrap; overflow: hidden; text-align:center;} .ts th,td{border: 1px solid black;padding: 8px;text-align: left;}</style></head><body><div class="container">');
          printWindow.document.write(content);
          printWindow.document.write('</div></body></html>');
        //   printWindow.document.close();
          printWindow.print(); 
        }
 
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
                        <header class="panel-heading">
                                            Filter
                            </header>  

					  <?PHP   
					  
					  $from_date_ref=$_REQUEST['from_date'];
                      $to_date_ref=$_REQUEST['to_date'];
                      $academic_year_ref=$_REQUEST['a_year'];
                      $course_id=$_REQUEST['a_class'];
                      
                      $default_view_id='';
                      
					  
					   ?>
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
					    
					    
                                          
                                          <div class="form">
                                
                                              <div class="form-group" style="margin:10px">
                                             
                                            <label  class="control-label col-sm-1">
                                            Date
                                            </label>
                                            <div class="col-sm-2">
                                              <input name="from_date" type="text" class="calendar form-control" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
                                            </div>
                                
                                
                                            <div class="col-sm-2">
                                              <input name="to_date" type="text" class="calendar form-control " id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
                                            </div>
                                            
                                            
                      <label for="a_class" class="control-label col-sm-1">Year Of Pass </label>                       
                    <div class="col-sm-2"><select name="a_year"   id="a_year"  class="form-control"  >
                <option value=''>--YOP--</option>
				 <?PHP
              $sql_academic='SELECT * FROM basic_setup_course_tb ORDER BY year_of_start ASC';
              $result_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_academic);
              $row_academic=mysqli_fetch_array($result_academic);
              $e_year=$row_academic['year_of_start'];
              $e_year="1994";
              for($i=date('Y');$i>=$e_year;$i--)
              {
              $a_year=$i.'-'.($i+1);
             if($academic_year_ref==$a_year)
              echo '<option value="'.$a_year.'" selected="selected" >'.$a_year.'</option>';
              else 
              echo  '<option value="'.$a_year.'">'.$a_year.'</option>';
              }
            ?>
              </select> </div>
                                            
                                             <label for="a_class" class="control-label col-sm-1">Course </label>
                    <div class="col-sm-2" id="degree_span"> 			 
			
              	         <select  name="a_class" id="a_class"  class="form-control"   >
										   	<option value="">--Select Course--</option>
										   	
										   	<?PHP
										   	$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
                                 //echo $sql_section;
                                   $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_section);
                                $section_details='';
                                   while(($row_section=mysqli_fetch_array($result_section))!=false)
                                	   {
                                	 	 	$c_id=$row_section['id'];
                                			$full_part_time=$row_section['full_part_time'];
                                			$degree_name=$row_section['degree_name'];
                                			$degree_short_name=$row_section['degree_short_name'];
                                			$department_name=$row_section['department_name'];
                                			$department_short_name=$row_section['department_short_name'];
                                			$year_of_start=$row_section['year_of_start'];
                                			$course_duration=$row_section['course_duration'];
                                
                                
                                			$degree_name=stripslashes($degree_name);
                                			$course_duration=stripslashes($course_duration);
                                			$department_name=stripslashes($department_name);
                                			$full_part_time=stripslashes($full_part_time);
                                
                                			if(trim($department_name)!='' && trim($department_name)!='-')
                                			$department_name=' - '.$department_name;
                                			else
                                			$department_name='';
                                			
                                        $selected='';
                                        if($course_id==$c_id)
                                        {
                                          $selected='Selected' ; 
                                        }
                                		$section_details.='<option value="'.$c_id.'" '.$selected.'>'.$degree_name.$department_name.' </option>';
                                
                                	   }
                                	   
                                	   echo $section_details;
                                	  ?>
												
						</select>            
					</div>
                                            
                                            
                                          </div>
                                          <div class="form-group " style="margin:10px 10px 0px 10px">
                                         
                                            <div class="col-sm-5">
                                              
                                              
                                           &nbsp; &nbsp; &nbsp; <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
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
                                $str_date_ref="AND  date(	created_dt )>='$from_date' ";
                                }
                                if($to_date!='')
                                {
                                $to_date=date('Y-m-d',strtotime($to_date));
                                $str_date_ref.="AND   date(	created_dt )<='$to_date' ";
                                }
                                
                                 $academic_year_str='';
			    
			    if($academic_year_ref)
			    {
			       $academic_year_str=' AND alumni_yop="'.$academic_year_ref.'"' ;
			    }
			    
			    $course_id_str='';
			    
			    if($course_id)
			    {
			       $course_id_str=' AND alumni_dept="'.$course_id.'"'; 
			    }
                                
										  
										
//  $news_link_details="search=".addslashes($_REQUEST['search'])."&";
$news_link_details='from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_year='.$academic_year_ref.'&a_class='.$course_id.'&';
										
										

										 $sql_section_region='SELECT * FROM alumni_tb  where  del =1 '.$str_date_ref.'  '.$academic_year_str.' '.$course_id_str.'  ';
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
                            <input type="button" value="Print" class="btn btn-success" onclick="callPrintContent('print_container','1','')">
                        </div>          
                        <?PHP 
                          $att_header=array();
                          $att_header[0]='Alumni Register Report';
                          $from_date_ref1=$from_date_ref;
                          $to_date_ref1=$to_date_ref;
                          if($from_date_ref1)
                          {
                              $from_date_ref1=date('d-m-Y',strtotime($from_date_ref1));
                            $to_date_ref1=$to_date_ref1?$to_date_ref1:date('d-m-Y'); 
                            $att_header[1]=$from_date_ref1.' to '.$to_date_ref1;
                          }
                          
                          callPrintHeader($att_header,'1');
                
                        
                        ?>
                        <div class="print_content" id="print_container" style="display:none">
                            <table class="table table-hover" id="sample_1" cellpadding="5">
                              <thead>
                             <tr>
			        <th style="border:1px solid black">#</th>
			        <th style="border:1px solid black">Register No</th>
			        <th style="border:1px solid black">Name</th>
			        <th style="border:1px solid black">Date of Birth</th>
			        <th style="border:1px solid black">Gender</th>
			         <th style="border:1px solid black">Course</th>
			          <th style="border:1px solid black">Year Of Pass</th>
			          <th style="width:200px;border:1px solid black">PG Details</th>
			          <th style="width:200px;border:1px solid black">Clinical Practice</th>
			          <th style="width:200px;border:1px solid black">Working Status</th>
			         <th style="border:1px solid black">Email</th>
			          <th style="border:1px solid black">Mobile No</th>
			          <th style="border:1px solid black">Registered Date</th>
			           <th style="border:1px solid black">Address</th>
			           <th style="border:1px solid black">Photo</th>
			    </tr>
			    </thead>
			    <?PHP
			    
			   
			    
			    $alumni_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM alumni_tb WHERE del=1 '.$academic_year_str.' '.$course_id_str.' '.$str_date_ref.' ' );
			    $counter=0;
			    if(mysqli_num_rows($alumni_sel)>0)
			    {
			        while(($alumni_res=mysqli_fetch_array($alumni_sel))!=false)
			        {
			            $a_name=$alumni_res['alumni_name'];
			            $a_email=$alumni_res['alumni_email'];
			            $a_mobile=$alumni_res['alumni_mobile'];
			            $a_address=$alumni_res['alumni_address'];
			            $a_yop=$alumni_res['alumni_yop'];
			            $a_course=$alumni_res['alumni_course'];
			            $a_dept=$alumni_res['alumni_dept'];
			            $a_pgd=$alumni_res['alumni_pgd'];
			            $a_cp=$alumni_res['alumni_cp'];
			            $a_ws=$alumni_res['alumni_ws'];
			            $a_date=$alumni_res['created_dt'];
			            
			            $a_regno=$alumni_res['alumni_regno'];
			            $a_dob=$alumni_res['alumni_dob'];
			            $a_gender=$alumni_res['alumni_gender'];
			            $a_file=$alumni_res['alumni_file'];
			            $photo_link='';
			            if($a_file)
			            {
			              $photo_link='<a href="alumni/alumni_photos/'.$a_file.'" target="new">View</a>';  
			            }
			           
			            if($a_dob!="0000-00-00")
			            {
			                $a_dob=date('d-m-Y',strtotime($a_dob));
			            }
			            else
			            {
			                $a_dob="";
			            }
			            
			            $a_date=date('d-m-Y',strtotime($a_date));
			            
			            $a_ws=stripslashes($a_ws);
			            $a_pgd=stripslashes($a_pgd);
			            $a_cp=stripslashes($a_cp);
			            
			            $counter++;
			            
			            	$sql_section=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$a_dept.'" ORDER BY c_order ASC'));
			            	
			            		$degree_name=$sql_section['degree_name'];
                                			$department_name=$sql_section['department_name'];
			            
			            echo '<tr>
			            <td style="border:1px solid black">'.$counter.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_regno.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_name.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_dob.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_gender.'</td>
			            <td style="text-align:left;border:1px solid black">'.$degree_name.' - '.$department_name.'</td>
			            <td style="text-align:right;border:1px solid black">'.$a_yop.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_pgd.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_cp.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_ws.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_email.'</td>
			            <td style="text-align:right;border:1px solid black">'.$a_mobile.'</td>
			            <td style="text-align:right;border:1px solid black">'.$a_date.'</td>
			            <td style="text-align:left;border:1px solid black">'.$a_address.'</td>
			            <td style="text-align:left;border:1px solid black">'.$photo_link.'</td>
			            
			            
			            </tr>';
			        }
			    }
			     else
			    {
			        echo '<tr class="odd gradeX"><td colspan="11">No data available</td> </tr>';
			    }
			    ?>
                          </table>
                            
                        </div>
                          <table class="table table-hover " id="sample_1">
                              <thead>
                             <tr>
			        
			        <th>Register No</th>
			        <th>Name</th>
			        <th>Date of Birth</th>
			        <th>Gender</th>
			         <th>Course</th>
			          <th>Year Of Pass</th>
			          <th style="width:200px">PG Details</th>
			          <th style="width:200px">Clinical Practice</th>
			          <th style="width:200px">Working Status</th>
			         <th>Email</th>
			          <th>Mobile No</th>
			          <th>Registered Date</th>
			           <th>Address</th>
			           <th>Photo</th>
			    </tr>
			    </thead>
			    <?PHP
			    
			    $academic_year_str='';
			    
			    if($academic_year_ref)
			    {
			       $academic_year_str=' AND alumni_yop="'.$academic_year_ref.'"' ;
			    }
			    
			    $course_id_str='';
			    
			    if($course_id)
			    {
			       $course_id_str=' AND alumni_dept="'.$course_id.'"'; 
			    }
			    
			    $alumni_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM alumni_tb WHERE del=1 '.$academic_year_str.' '.$course_id_str.' '.$str_date_ref.'  LIMIT '.$start.','.$limit );
			    $counter=0;
			    if(mysqli_num_rows($alumni_sel)>0)
			    {
			        while(($alumni_res=mysqli_fetch_array($alumni_sel))!=false)
			        {
			            $a_name=$alumni_res['alumni_name'];
			            $a_email=$alumni_res['alumni_email'];
			            $a_mobile=$alumni_res['alumni_mobile'];
			            $a_address=$alumni_res['alumni_address'];
			            $a_yop=$alumni_res['alumni_yop'];
			            $a_course=$alumni_res['alumni_course'];
			            $a_dept=$alumni_res['alumni_dept'];
			            $a_pgd=$alumni_res['alumni_pgd'];
			            $a_cp=$alumni_res['alumni_cp'];
			            $a_ws=$alumni_res['alumni_ws'];
			            $a_date=$alumni_res['created_dt'];
			            
			            $a_regno=$alumni_res['alumni_regno'];
			            $a_dob=$alumni_res['alumni_dob'];
			            $a_gender=$alumni_res['alumni_gender'];
			            $a_file=$alumni_res['alumni_file'];
			            $photo_link='';
			            if($a_file)
			            {
			              $photo_link='<a href="alumni/alumni_photos/'.$a_file.'" target="new">View</a>';  
			            }
			           
			            if($a_dob!="0000-00-00")
			            {
			                $a_dob=date('d-m-Y',strtotime($a_dob));
			            }
			            else
			            {
			                $a_dob="";
			            }
			            
			            $a_date=date('d-m-Y',strtotime($a_date));
			            
			            $a_ws=stripslashes($a_ws);
			            $a_pgd=stripslashes($a_pgd);
			            $a_cp=stripslashes($a_cp);
			            
			            $counter++;
			            
			            	$sql_section=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM basic_setup_course_tb WHERE  del=1 AND id="'.$a_dept.'" ORDER BY c_order ASC'));
			            	
			            		$degree_name=$sql_section['degree_name'];
                                			$department_name=$sql_section['department_name'];
			            
			            echo '<tr>
			            <td style="text-align:right">'.$a_regno.'</td>
			            <td style="text-align:left">'.$a_name.'</td>
			            <td style="text-align:right">'.$a_dob.'</td>
			            <td style="text-align:right">'.$a_gender.'</td>
			            <td style="text-align:left">'.$degree_name.' - '.$department_name.'</td>
			            <td style="text-align:right">'.$a_yop.'</td>
			            <td style="text-align:left">'.$a_pgd.'</td>
			            <td style="text-align:left">'.$a_cp.'</td>
			            <td style="text-align:left">'.$a_ws.'</td>
			            <td style="text-align:left">'.$a_email.'</td>
			            <td style="text-align:right">'.$a_mobile.'</td>
			            <td style="text-align:right">'.$a_date.'</td>
			            <td style="text-align:left">'.$a_address.'</td>
			            <td style="text-align:right">'.$photo_link.'</td>
			            
			            
			            </tr>';
			        }
			    }
			    else
			    {
			        echo '<tr class="odd gradeX"><td colspan="10">No data available</td> </tr>';
			    }
			    ?>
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


              </div>



          </section>
      </section>
      <!--main content end-->
  </section>


     </section>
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
