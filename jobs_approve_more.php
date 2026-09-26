<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$last_msg_id=$_GET['id'];
$limits=$_GET['limit'];
$str1=ADMIN_PATH.'/jobs_approve';
$str2=$_SERVER["HTTP_REFERER"]; 
$str1=str_replace('https://www.','',$str1);
$str1=str_replace('https://','',$str1);
$str2=str_replace('https://www.','',$str2);
$str2=str_replace('https://','',$str2); 
$str2=substr($str2,0,strlen($str1));  
if(is_numeric($last_msg_id) && $last_msg_id && is_numeric($limits) && $limits && $str1==$str2)
{

if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
{ 
$search_string=" AND (job_ref_no LIKE '%".addslashes($_REQUEST['search'])."%'  ORjob_title LIKE '%".addslashes($_REQUEST['search'])."%'  OR job_skill LIKE '%".addslashes($_REQUEST['search'])."%' OR created_by LIKE '%".addslashes($_REQUEST['search'])."%') "; 
}  
if($last_msg_id=='') 
$last_msg_id=0; 
else
$last_msg_id++;
 
							  
$sql='SELECT * FROM  job_post_tb WHERE del=1  '.$search_string.' ORDER BY job_enable ASC LIMIT '.$last_msg_id.','.$limits;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$counter=$last_msg_id+0; 
while(($row=mysqli_fetch_array($result))!=false)
{ 
	$p_id=$row['id']; 
	$t_job_ref_no=$row['job_ref_no'];
	$job_title=$row['job_title']; 
	$job_enable=$row['job_enable']; 
	$created_by=$row['created_by']; 
	$deleted_option='';
	if($job_enable==1)
	$job_enable='Process';
	else if($job_enable==2)
	$job_enable='Closed';
	else if($job_enable==3)
	$job_enable='Rejected';
	else
	{
	$job_enable='Pending'; 
	} 
			
	echo ' 
	<div class="col-sm-3 grid_box" id="'.$counter.'" > 
	<section class="panel" > 
	<div class="panel-body  grid_box_body text-center"> 
	<h3 class="color-purple">'.$t_job_ref_no.'</h3>
	<h5><strong>'.stripslashes($job_title).'</strong></h5> 
	<p> by '.stripslashes($created_by).'</p> 
	<p><strong>'.$job_enable.'</strong></p>
	</div>
	<div class="grid_box_footer text-center">   
	<button class="btn btn-sm btn-primary" id="inline_save_'.$counter.'" name="update['.$counter.']"  value="'.$p_id.'" ><i class="icon-pencil"></i> Edit</button> 
	</div>
	</section> 
	</div>  ';
$counter++;

}	
}							
?>
