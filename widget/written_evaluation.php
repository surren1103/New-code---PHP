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
if(sizeof($_POST['update'])>0)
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

/*if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id from web_account_postion where position='1' AND del=1 AND member_id='$a_username'"))==0)
{ 
	$member_postion_details='';
	$sql="SELECT position, department FROM   web_account_postion WHERE del=1 AND from_date <= '".date('Y-m-d')."' AND (to_date = '0000-00-00' OR to_date >= '".date('Y-m-d')."') AND member_id='".$a_username."'" ;

	$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	while(($row=mysqli_fetch_array($result))!=false)
	{
	$member_position=$row['position'];
	$member_department=$row['department'];
	$member_department_array=array();
	$member_department_array=explode(',',$member_department);
	foreach($member_department_array as $deptid)
	if($deptid){
		$mpos=$member_position.'D'.$deptid;
		$member_postion_details.=" (B.evaluated_by='$mpos' OR B.evaluated_by LIKE '$mpos,%' OR B.evaluated_by LIKE '%,$mpos' OR B.evaluated_by LIKE '%,$mpos,%') OR" ;
		}
	}
	$member_postion_details=" AND ".substr($member_postion_details,0,-3);
}*/
$member_postion_details='';
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic']; ?>
    <!-- HTML5 shim and Respond.js IE8 support of HTML5 tooltipss and media queries -->
    <!--[if lt IE 9]>
      <script src="js/html5shiv.js"></script>
      <script src="js/respond.min.js"></script>
    <![endif]-->
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->      
         <?PHP  require('sidebar.php'); ?>      
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>			 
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
					  
					  <?PHP  if($edit_row_id=='')
					  { ?> 
					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
					<div class="form-group ">
                       <label class="col-sm-1 no-padding-right"> Search</label>
                    <div class="col-sm-5"> 
										  <div class="col-xs-10 no-padding-right no-padding-left" >
										   <input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP echo $_REQUEST['search']; ?>" onKeyUp="dodacheckalphanum(this)"  />
										   </div>
										   <div class="col-xs-2 no-padding-left"> 
										   <button class="btn btn-md btn-info no-radius"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >&nbsp; <i class=" icon-search"></i> &nbsp; </button>  
										   </div>                                          
                                          </div>
										  
										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP
										
										if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
										{
										 
										  $search_string=" AND (job_title LIKE '%".addslashes($_REQUEST['search'])."%'  OR job_skill LIKE '%".addslashes($_REQUEST['search'])."%' OR created_by LIKE '%".addslashes($_REQUEST['search'])."%') ";
										  
										   $news_link_details="search=".addslashes($_REQUEST['search'])."&";
										} 
										
										 $sql_section_region='SELECT * FROM  job_post_tb WHERE del=1 AND job_enable=1  '.$search_string.' ORDER BY id DESC ';
										   $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
										  $limit=10;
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
					 
							 <div class="col-sm-12"> 				  
                          <div class="panel panel-default">
		<?PHP  
											
	  $sql_section='SELECT * FROM  job_post_tb WHERE del=1 AND job_enable=1  '.$search_string.' ORDER BY id DESC LIMIT '.$start.','.$limit; 
      $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
	   $row_count= mysqli_num_rows($result_section);
	  $counter=0;
	   
	  $priority_array=array('Low','Medium','High');
	  if($row_count>0){
	  while(($row_section=mysqli_fetch_array($result_section))!=false)
	   {			
			$p_id=$row_section['id']; 
			$t_job_ref_no=$row_section['job_ref_no'];
			$job_title=$row_section['job_title']; 
			$job_enable=$row_section['job_enable']; 
			$created_by=$row_section['created_by']; 
			
$question_to_evaluate='';	
$total_questions=0;
$category_array=array("SQ"=>"written_sq","PQ"=>"written_pq","FQ"=>"written_fq");
foreach($category_array as $cate => $ctable)
{
$sql_select_id="select A.id, A.marks_correct, B.id, B.problem_statement from written_exam_question AS A INNER JOIN $ctable AS B ON A.question_id=B.id where A.del=1 AND B.del=1 AND A.job_id='$p_id' AND A.question_type='$cate' $member_postion_details ORDER BY A.id ASC";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
while(($row_select_id=mysqli_fetch_array($result_select_id))!=false)
{
$exam_question_id=$row_select_id[0]; 
$exam_marks=$row_select_id[1]; 
$exam_problem_id=$row_select_id[2]; 
$exam_problem_statement=$row_select_id[3];
$exam_problem_statement=stripslashes($exam_problem_statement);
$exam_problem_statement=strip_tags($exam_problem_statement);
$exam_problem_statement=parseString($exam_problem_statement,35);  
$pending=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "select A.id from written_tests AS A INNER JOIN written_test_answer AS B ON A.id=B.test_id where A.del=1 AND B.del=1 AND A.job_id='$p_id' AND B.question_id='$exam_question_id' AND B.total_marks=''"))+0; 
$total_questions+=$pending;
$question_to_evaluate.='<tr class="odd gradeX">                
<td>'.$exam_problem_statement.'</td> 
<td>'.$cate.'</td>  
<td>'.$pending.'</td>                             
<td nowrap>  <button class="btn btn-sm btn-primary" name="update[]"  value="'.$exam_question_id.'" ><i class="icon-pencil"></i></button>  </td>                                
</tr>';					   
} 
}
if($total_questions>0)
$total_questions='<strong> - '.$total_questions.' pending</strong>';
else
$total_questions='';

		if($question_to_evaluate)
		{	 
			if($t_job_ref_no)$t_job_ref_no.=": "; 
			 echo '<div class="panel-heading " style="border-bottom:1px solid #ccc; background-color: #D9EDF7;">
                <h4 class="panel-title">
                    <a data-toggle="collapse" data-parent="#accordion" href="#collapse'.$counter.'" class="btn-block">'.$t_job_ref_no.stripslashes($job_title).' <span style="font-size:11px;">by '.stripslashes($created_by).'</span> '.$total_questions.'   <i class="icon-collapse pull-right"></i> </a>
                </h4>
            </div>
			<div id="collapse'.$counter.'" class="panel-collapse collapse in">
			<table class="table table-hover">
			'.$question_to_evaluate.'
			</table></div>';
			
			    $counter++;
				}
			}
			}else{
			echo '<tr class="odd gradeX"><td colspan="4">No data available</td> </tr>';
			
			}
			?>
                           
                          
                             
                            </div></div>
						  <div class="col-sm-12">
						   <div  class="text-center">
								<?PHP echo  $pagenation_details[0] ?>
                          </div>
						  </div>
						  </form>						  
				      <?PHP 
					  }
					  else
					  { 
					   
					  
					  ?>
				   
				   <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" action="#f_status" enctype="multipart/form-data">
								 <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.''.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div> 
    
	  <div class="form-group ">
							<div class="col-sm-12"> 				  
                          <div class="panel panel-default">
<?PHP   								
$sql_select_id="select * from written_exam_question  where del=1 AND id='$edit_row_id'";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
if(mysqli_num_rows($result_select_id)>0)
{
$row_select_id=mysqli_fetch_array($result_select_id); 
$question_type=$row_select_id['question_type']; 
$question_id=$row_select_id['question_id']; 
$marks_correct=$row_select_id['marks_correct']; 
$marks_wrong=$row_select_id['marks_wrong']; 
$qid=$row_select_id['id']; 
$job_id=$row_select_id['job_id'];  

if($question_type=='SQ')
{
$sql_select_id="select  problem_statement from written_sq where del=1  AND id='$question_id'";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id); 
$exam_problem_statement=$row_select_id[0];
$exam_problem_statement=stripslashes($exam_problem_statement); 
$exam_problem_statement1=strip_tags($exam_problem_statement);
$exam_problem_statement1=parseString($exam_problem_statement1,35); 
$exam_problem_title=$exam_problem_statement1;
}
else if($question_type=='PQ')
{
$sql_select_id="select   problem_title,  problem_statement, problem_explain, problem_attachment, problem_language from written_pq where del=1  AND id='$question_id'";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id); 
$ref_problem_title=$row_select_id[0];
$ref_problem_statement=$row_select_id[1];
$ref_problem_explain=$row_select_id[2];
$ref_problem_attachment=$row_select_id[3];
$ref_problem_language=$row_select_id[4];
$ref_problem_title=stripslashes($ref_problem_title);   
$ref_problem_statement=stripslashes($ref_problem_statement);   
$ref_problem_explain=stripslashes($ref_problem_explain); 
$ref_problem_attachment=stripslashes($ref_problem_attachment);  
$final_result='
<div class="form-group "><div class="col-sm-12"><h4>'.$ref_problem_title.'</h4>'.$ref_problem_statement.'</div></div>
<div class="form-group "><div class="col-sm-12">'.$ref_problem_explain.'</div></div>';
if($ref_problem_attachment) { 
$final_result.='<div class="form-group "><div class="col-sm-12"><a href="../download/events/'.$ref_problem_attachment.'" target="_blank">'.parseString($ref_problem_attachment,15).'</a></div></div>';
} 
$exam_problem_title=$ref_problem_title;
$exam_problem_statement=$final_result;
}
else if($question_type=='FQ')
{
$sql_select_id="select   problem_title,  problem_statement, problem_explain, problem_attachment, problem_language from written_fq where del=1  AND id='$question_id'";
$result_select_id=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_select_id);
$row_select_id=mysqli_fetch_array($result_select_id); 
$ref_problem_title=$row_select_id[0];
$ref_problem_statement=$row_select_id[1];
$ref_problem_explain=$row_select_id[2];
$ref_problem_attachment=$row_select_id[3];
$ref_problem_language=$row_select_id[4];
$ref_problem_title=stripslashes($ref_problem_title);   
$ref_problem_statement=stripslashes($ref_problem_statement);   
$ref_problem_explain=stripslashes($ref_problem_explain); 
$ref_problem_attachment=stripslashes($ref_problem_attachment);  
$final_result='
<div class="form-group "><div class="col-sm-12"><h4>'.$ref_problem_title.'</h4>'.$ref_problem_statement.'</div></div>
<div class="form-group "><div class="col-sm-12">'.$ref_problem_explain.'</div></div>';
if($ref_problem_attachment) { 
$final_result.='<div class="form-group "><div class="col-sm-12"><a href="../download/events/'.$ref_problem_attachment.'" target="_blank">'.parseString($ref_problem_attachment,15).'</a></div></div>';
} 
$exam_problem_title=$ref_problem_title;
$exam_problem_statement=$final_result;
}



 
 
echo '<div class="form-group"> 
 <div class="col-sm-12" >
<div class="panel-heading " style="border-bottom:1px solid #ccc;">
<h4> <a data-toggle="collapse" data-parent="#accordion" href="#collapsetitle" class="btn-block collapsed"> '.$exam_problem_title.'  <i class="icon-collapse pull-right"></i> </a></h4>  </div>
<div id="collapsetitle" class="panel-collapse collapse">
<div class="form-group"><div class="col-sm-12"> <div class="col-sm-12" style="max-height:300px; overflow:auto;" >'.$exam_problem_statement.'</div></div></div>
</div></div> 
 <div class="col-sm-12" > Max. Marks: <strong>'.$marks_correct.'</strong> | Wrong: <strong>'.$marks_wrong.'</strong></div>  </div>';
		 
			
 
 $counter=0;
$result_written=mysqli_query($GLOBALS["__CIS_MYSQLI"], "select B.id, B.question_answer, B.total_marks from written_tests AS A INNER JOIN written_test_answer AS B ON A.id=B.test_id where A.del=1 AND B.del=1 AND A.job_id='$job_id' AND B.question_id='$qid' ORDER BY total_marks ASC"); 
while(($row_written=mysqli_fetch_array($result_written))!=false)
{
$ans_id=$row_written[0];
$ans_desc=$row_written[1];
$ans_marks=$row_written[2];

$ans_desc=stripslashes($ans_desc);
$ans_desc1=strip_tags($ans_desc);
$ans_desc1=parseString($ans_desc1,35);  

echo '<div class="panel-heading " style="border-bottom:1px solid #ccc; background-color: #D9EDF7;">
<div class="form-group">  <div class="col-sm-6"><a data-toggle="collapse" data-parent="#accordion" href="#collapse'.$counter.'" class="btn-block collapsed"><i class="icon-collapse"></i> '.$ans_desc1.'   </a></div>    
  <div class="col-sm-2"><input id="total_marks-'.$counter.'"  name="total_marks[]" type="text" class="form-control" autocomplete="off"   value="'.$ans_marks.'" ></div> 
  <div class="col-sm-2"> out of '.$marks_correct.' <span id="save_status-'.$counter.'" class="text-danger" style="font-size:10px;"></span></div>  
  <div class="col-sm-1"><button class="btn btn-sm btn-danger" type="button" name="save_marks[]" id="save_marks-'.$counter.'"  value="'.$ans_id.'" onclick="callSave(\''.$counter.'\',this.value)"><i class="icon-save"></i></button>
</div>       
</div></div>
<div id="collapse'.$counter.'" class="panel-collapse collapse">
<div class="form-group"><div class="col-sm-12">'.$ans_desc.'</div></div>
 </div>';
  $counter++;
}						   
 
} 
	 
			?> 
                            </div></div>	   	   
					</div> 					 
  <?PHP echo $report ?> 
									  <div class="form-group ">
                                        <div class="col-sm-12" style="text-align:right;"><a href="<?PHP   echo $url.''.$_REQUEST['page'].'&search='.$_REQUEST['search'] ?>" ><i class="icon-arrow-left"></i> Back</a></div>
                                  </div> 
                                  </form>
                              </div>
							   <?PHP  } ?>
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

   <?PHP  echo $basic_js_details_array['basic'];  ?>
 
   
<script>
function callSave(ID,AID) 
{  
if(ID && AID)
{  
$('#save_status-'+ID).html("Saving...");
var marks=$("#total_marks-"+ID).val();
$.ajax({
type:"GET",
url:"written_evaluation_more.php?id="+AID+"&marks="+encodeURIComponent(marks)+"&flag=1",
cache:false,
success:function(rsponse)
{		
if(rsponse==1)   
{ 
$('#save_status-'+ID).html("Saved");
$('#save_marks-'+ID ).addClass( "btn-primary" );
$('#save_marks-'+ID ).removeClass( "btn-danger" ); 
$('#save_status-'+ID).fadeIn(0).delay(2000).fadeOut(1500);
}
}
});
}  
}  
</script>  



  </body>
</html>
