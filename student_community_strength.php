<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE);
$a_username=$_SESSION['empusername_login'];
require('widget.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);


$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];





?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'] ?>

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
		   <?PHP   echo $breadcrumb_details ?>
		      <div class="row">
<?PHP echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">


<div class="col-lg-12">
  <section class="panel">
    <div class="row ">
    <div class="col-lg-8">
  <br> <button class="btn btn-info pull-right" name="Submit" type="button" value="Print" onClick="callPrintContent('printContent','1','')"><i class=" icon-printer" ></i> Print</button><br><br>
  </div>
</div>
  <div class="col-lg-12" id="printContent">
<?PHP


$att_header=array();
$att_header[0]='Community Strength';
callPrintHeader($att_header,'1'); 

$academic_date=date('Y-m-d');
$community_array=array();
$community_sarray=array();
$community_array_flag=array();
$sql_er_aided='SELECT id,category_name FROM  master_setup WHERE category="Community"  AND del!=0 ORDER BY category_order ASC';
//echo $sql_er_aided;
$result_er_aided=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_er_aided);
while(($rows=mysqli_fetch_array($result_er_aided))!=false)
{
$community_name=$rows[0];
$community_sname=$rows[1];
$community_array[]=$community_name;
$community_sarray[]=$community_sname;
}
$c_name_list=array("U.G","P.G");
$overall_community_count_array=array();
$overall_strength=0;
for($ct=0;$ct<sizeof($c_name_list);$ct++)
{
$course_community_count_array=array();
$course_wise_strength=0;
$final_result_list.='<tr bgcolor="#F8F8F8"><td colspan="'.((sizeof($community_array))+2).'" align="left" height="30"> <strong>'.$c_name_list[$ct].' Courses</strong> </td></tr>';

$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$c_name_list[$ct].'"  ORDER BY c_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$c_counter=0;
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
	 	 	$course_id=$row_section['id'];
			$ref_course_name=$row_section['course_name'];
			$degree_name=$row_section['degree_name'];
		    $department_name=$row_section['department_name'];
			$p_semester_per_year=$row_section['semester_per_year'];
            $p_course_duration=$row_section['course_duration'];
			$p_total_semester=$row_section['total_semester'];
			$degree_name=stripslashes($degree_name);
			$department_name=stripslashes($department_name);
			if(trim($department_name)!='' && trim($department_name)!='-')
			$department_name=' - '.$department_name;
			else
			$department_name='';
			$course_name_list=$degree_name.$department_name;
$community_count_array=array();
$strength=0;
for($com=0;$com<sizeof($community_array);$com++)
{

$a_year_temp1=explode('-',$class_academic_year_ref);
$a_year_1=$a_year_temp1[0];
$a_year_temp2=explode('-',$community_array[$com]);
$a_year_2=$a_year_temp2[0];
$year_diff=$a_year_1-$a_year_2;
if($year_diff>=$p_course_duration)
{
$to_sem=$p_total_semester;
$regular_sem=0;
}
else
{
$to_sem=($year_diff*$p_semester_per_year)+($di_semester_enable-1);
$regular_sem=($to_sem+1);
}
if($regular_sem!=0)
{
$community_array_flag[$com]=1;
$sql_er_aided='SELECT * FROM  student_profile_tb WHERE del=1 AND course_id="'.$course_id.'" AND (releaving_date="0000-00-00" OR releaving_date>"'.$academic_date.'") AND student_community="'.$community_array[$com].'"';
$result_er_aided=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_er_aided);
$community_count_array[$com]=mysqli_num_rows($result_er_aided);
$course_community_count_array[$com]+=$community_count_array[$com];
$overall_community_count_array[$com]+=$community_count_array[$com];
$strength+=$community_count_array[$com];
}
else
{
$community_count_array[$com]=0;
}

}
$course_wise_strength+=$strength;
if($c_counter%2==0)
$bgcolor=' bgcolor="#FFFFFF" ';
else
$bgcolor=' bgcolor="#F4F4F4" ';
$c_counter++;
$final_result_list.='<tr '.$bgcolor.'>
<td  nowrap  height="30">'.$course_name_list.'</td>';
for($com=0;$com<sizeof($community_array);$com++)
{
if($community_array_flag[$com]==1)
$final_result_list.='<td nowrap align="right">'.$community_count_array[$com].'</td>';
}
$final_result_list.='<td align="right">'.$strength.'</td></tr>';

}
$overall_strength+=$course_wise_strength;
if($c_counter>1)
{
$final_result_list.='<tr '.$c_counter.'>
<td height="30" nowrap style="border-top:solid 2px #999999; border-bottom:solid 1px #999999;">'.$c_name_list[$ct].' Total</td>';

for($com=0;$com<sizeof($community_array);$com++)
{
if($community_array_flag[$com]==1)
$final_result_list.='<td align="right" nowrap style="border-top:solid 2px #999999; border-bottom:solid 1px #999999; padding-right:7px;">'.$course_community_count_array[$com].'</td>';
}

$final_result_list.='
<td align="right" style="border-top:solid 2px #999999; border-bottom:solid 1px #999999; padding-right:7px;">'.$course_wise_strength.'</td></tr>';
}
}

$final_result_list.='<tr bgcolor="#F8F8F8">
<td height="30" nowrap style="border-bottom:solid 1px #999999;"><strong>Total</strong></td>';

for($com=0;$com<sizeof($community_array);$com++)
{
if($community_array_flag[$com]==1)
$final_result_list.='
<td align="right" nowrap style="border-bottom:solid 1px #999999; padding-right:7px;"><strong>'.$overall_community_count_array[$com].'</strong></td>';

}

$final_result_list.='
<td align="right" style="border-bottom:solid 1px #999999; padding-right:7px;"><strong>'.$overall_strength.'</strong></td></tr>';

$str_1=explode('-',$class_academic_year_ref);
$str_2=$str_1[0].'-'.substr($str_1[1],2);
$final_result_list_temp=$final_result_list;

$final_result_list='

             <table width="100%" border="0" cellpadding="5" cellspacing="0" class="table table-bordered">
			 <thead>
                      <tr>
					  <th width="41%" height="30" bgcolor="#CCCCCC" align="center" >Course</th>';

for($com=0;$com<sizeof($community_array);$com++)
{
if($community_array_flag[$com]==1)
$final_result_list.='<th width="7%" bgcolor="#CCCCCC" align="right" >'.$community_sarray[$com].'</th>';

}

$final_result_list.='
						<th width="10%" bgcolor="#CCCCCC" align="center" >Total</th>
                      </tr>
					  </thead>'.$final_result_list_temp.'
             </table>





';



echo $final_result_list;




 function cmp($a, $b)
{
    if ($a[0] == $b[0]) {
        return 0;
    }
    return ($a[0] < $b[0]) ? -1 : 1;
}


?></div>
</section>
   </div> </aside></div>
          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'] ?>

  </body>
</html>
