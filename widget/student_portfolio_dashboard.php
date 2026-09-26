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

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array1['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array1['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array1['P.G']['regular']=$row_c_academic['pg_academic_year']; 

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'] ?>
  <style>
   .clevent{ cursor:pointer; }
   .dashboard-panel{ height:auto; }
    .panel-body-height{padding:15px;height: 150px;}
   .pie-foot.lib{width:100%; white-space:nowrap; overflow:hidden; text-overflow: ellipsis; }
      .library_count{ height:70px; }
      .library_count p{font-size: 20px; line-height: 20px; clear: both; color: #333; }
      .library_count p small{ font-size: 15px; color:#999;  }
      .library_count p.subFee{font-size: 15px; line-height:17px; clear: both; color: #333; font-weight: normal;  padding: 0px; margin:0px; }
      .library_count p.subFee small{ color:#999;  }
   </style>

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
      <form class="cmxform form-horizontal tasi-form" id="signupForm" method="post" >
		   <?PHP   echo $breadcrumb_details ?>
     </form>
     <div class="row">
<?PHP echo   $pageloader ?>
	 <aside class="profile-info container col-lg-12 page_container">
     <div class="col-lg-12"> 
         <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data"  method="post" >
         <div class="row">
             <div class="col-lg-7"></div>
          <div class="col-lg-5">
            <div class="input-group input-group-md">
                <span class="input-group-addon" id="sizing-addon1">U.G</span>
                <select class="form-control" name="ug_regular" aria-describedby="sizing-addon1">
                    <?PHP 
                        $year_list=array('2017','2018','2018');
                        $academic_year_array=$academic_year_array1;
                        for($i=substr($academic_year_array1['U.G']['regular'],0,4);$i>=$year_list[0];$i--){
                            $ac_year=$i.'-'.($i+1);
                            if($ac_year==$_POST['ug_regular']){
                             $academic_year_array['U.G']['regular']=$ac_year;
                             echo '<option value="'.$ac_year.'" selected>'.$ac_year.'</option>';
                            }
                            else
                            echo '<option value="'.$ac_year.'">'.$ac_year.'</option>';
                        }
                    ?>
                </select>
             <!--   <span class="input-group-addon" id="sizing-addon2">U.G(A)</span>
                <select class="form-control" name="ug_additional" aria-describedby="sizing-addon2">
                    <?PHP 
                        for($i=substr($academic_year_array1['U.G']['additional'],0,4);$i>=$year_list[1];$i--){
                            $ac_year=$i.'-'.($i+1);
                            if($ac_year==$_POST['ug_additional']){
                             $academic_year_array['U.G']['additional']=$ac_year;
                             echo '<option value="'.$ac_year.'" selected>'.$ac_year.'</option>';
                            }
                            else
                            echo '<option value="'.$ac_year.'">'.$ac_year.'</option>';
                        }
                    ?>
                </select>  -->
                <span class="input-group-addon" id="sizing-addon3">PG </span>
                <select class="form-control" name="pg_regular" aria-describedby="sizing-addon3">
                    <?PHP 
                        for($i=substr($academic_year_array1['P.G']['regular'],0,4);$i>=$year_list[1];$i--){
                            $ac_year=$i.'-'.($i+1);
                            if($ac_year==$_POST['pg_regular']){
                             $academic_year_array['P.G']['regular']=$ac_year;
                             echo '<option value="'.$ac_year.'" selected>'.$ac_year.'</option>';
                            }
                            else
                            echo '<option value="'.$ac_year.'">'.$ac_year.'</option>';
                        }
                    ?>
                </select>
                
              <span class="input-group-btn">
                <button class="btn btn-info" type="submit" >Go</button>
              </span>
            </div><!-- /input-group -->
              <br>
          </div>
         </div>
         </form>
<?PHP


////$c_type_confer_array=array("National Seminar", "International Seminar", "National Workshop", "International Workshop", "National Conference", "International Conference", "Short Term Course", "Training", "Guest Lecture", "Other");

///$acyear=$academic_year_array['P.G']['regular'];

$c_type_publication_array=array( "National Journal", "International Journal", "National Conference", "International Conference", "National Seminar", "International Seminar", "National Workshop", "International Workshop", "National Symposium", "International Symposium", "Book", "Patency", "Copyright", "Other" );         
$pheader='';
foreach($c_type_publication_array as $cyarr)
	{
	    $pheader.='<th width="10%">'.$cyarr.'</th>';
	}

$publication_str='<table class="table table-bordered" width="100%"><tr style="background-color: grey;color: white;"><th>/</th>'.$pheader.'</tr>'; 
          

$c_type_seminar_array=array("National", "International");

$sheader='';
foreach($c_type_seminar_array as $cysarr)
	{
	    $sheader.='<th width="10%">'.$cysarr.'</th>';
	}

$seminarcon_str='<table class="table table-bordered" width="100%"><tr style="background-color: grey;color: white;"><th>/</th>'.$sheader.'</tr>'; 

$c_type_confer_array=array("National", "International");

$cheader='';
foreach($c_type_confer_array as $cycarr)
	{
	    $cheader.='<th width="10%">'.$cycarr.'</th>';
	}

$conference_str='<table class="table table-bordered" width="100%"><tr style="background-color: grey;color: white;"><th>/</th>'.$cheader.'</tr>'; 

$c_type_work_array=array("National", "International");

$wheader='';
foreach($c_type_work_array as $cywarr)
	{
	    $wheader.='<th width="10%">'.$cywarr.'</th>';
	}

$workshop_str='<table class="table table-bordered" width="100%"><tr style="background-color: grey;color: white;"><th>/</th>'.$wheader.'</tr>'; 

///$course_array=array("U.G___regular","U.G___additional","P.G___regular");
$course_array=array("U.G___regular","P.G___regular");
$current_date=date('Y-m-d');
foreach($course_array as $crs_abatch)
{
    $crs_abatch_list=explode('___',$crs_abatch); 
    $crs_name = $crs_abatch_list[0];
    $crs_type = $crs_abatch_list[1]; 

	$sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name="'.$crs_name.'" ORDER BY c_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
	$final_course_wise_fee=array();
	$acyear=$academic_year_array[$crs_name][$crs_type]; 
 
 $publication_str.='<tr bgcolor="#cccccc"><td colspan="'.(sizeof($c_type_publication_array)+1).'">'.$crs_name.'</td></tr>';
 
 $seminarcon_str.='<tr bgcolor="#cccccc"><td colspan="'.(sizeof($c_type_seminar_array)+1).'">'.$crs_name.'</td></tr>';
 
 $conference_str.='<tr bgcolor="#cccccc"><td colspan="'.(sizeof($c_type_confer_array)+1).'">'.$crs_name.'</td></tr>';
 
 $workshop_str.='<tr bgcolor="#cccccc"><td colspan="'.(sizeof($c_type_work_array)+1).'">'.$crs_name.'</td></tr>';
 
 $tpub_cnt = $tsemi_cnt = $tconfe_cnt = $twork_cnt = [];
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
		$c_id=$row_section['id'];
		$course_name=$row_section['course_name'];
		$full_part_time=$row_section['full_part_time'];
		$degree_name=$row_section['degree_name'];
		$degree_short_name=$row_section['degree_short_name'];
		$department_name=$row_section['department_name'];
		$department_short_name=$row_section['department_short_name'];
		$course_sname=$row_section['dept_sname'];
		$year_of_start=$row_section['year_of_start'];
		$course_duration=$row_section['course_duration'];

		$degree_name=stripslashes($degree_name);
		$course_duration=stripslashes($course_duration);
		$department_name=stripslashes($department_name);
		$full_part_time=stripslashes($full_part_time);
	
	
	$publication_str.='<tr><td nowrap>'.$course_sname.'</td>';
	foreach($c_type_publication_array as $cyarr){
	    $sql='SELECT count(A.id) FROM  student_publication_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1 AND A.p_journal="'.$cyarr.'" AND B.academic_year="'.$acyear.'" AND B.course_id="'.$c_id.'" ';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $pub_cnt = $rows[0]??0;
        
	    $publication_str.='<td align="center">'.$pub_cnt.'</td>';
	    
	    
	    $tpub_cnt[$cyarr]=$tpub_cnt[$cyarr]+$pub_cnt;
	}
	$publication_str.='</tr>';
	
	$seminarcon_str.='<tr><td nowrap>'.$course_sname.'</td>';
	foreach($c_type_seminar_array as $cysarr){
	    $sql='SELECT count(A.id) FROM  student_seminar_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1 AND A.category="Seminar" AND B.academic_year="'.$acyear.'" AND B.course_id="'.$c_id.'" ';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $semi_cnt = $rows[0]??0;
        
	    $seminarcon_str.='<td align="center">'.$semi_cnt.'</td>';
	    
	    $tsemi_cnt[$cysarr]=$tsemi_cnt[$cysarr]+$semi_cnt;
	}
	$seminarcon_str.='</tr>';
	
	$conference_str.='<tr><td nowrap>'.$course_sname.'</td>';
	foreach($c_type_confer_array as $cycarr){
	    $sql='SELECT count(A.id) FROM  student_seminar_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1 AND A.category="Conference" AND B.academic_year="'.$acyear.'" AND B.course_id="'.$c_id.'" ';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $semi_cnt = $rows[0]??0;
        
	    $conference_str.='<td align="center">'.$semi_cnt.'</td>';
	    
	    $tconfe_cnt[$cycarr]=$tconfe_cnt[$cycarr]+$semi_cnt;
	}
	$conference_str.='</tr>';
	
	$workshop_str.='<tr><td nowrap>'.$course_sname.'</td>';
	foreach($c_type_work_array as $cywarr){
	    $sql='SELECT count(A.id) FROM  student_seminar_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1 AND A.category="Workshop" AND B.academic_year="'.$acyear.'" AND B.course_id="'.$c_id.'" ';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $semi_cnt = $rows[0]??0;
        
	    $workshop_str.='<td align="center">'.$semi_cnt.'</td>';
	    
	    $twork_cnt[$cywarr]=$twork_cnt[$cywarr]+$semi_cnt;
	}
	$workshop_str.='</tr>';
	
		 
 $cnt=0;
	}

} 



$pub_footer='';
foreach($c_type_publication_array as $cysarr)
	{
	    $pub_footer.='<td align="center">'.$tpub_cnt[$cysarr].'</td>';
	}

$publication_str.='<tr style="
    background-color: #eeeeee;
    font-size: 14px;
    font-weight: bold;
    border-top: 4px solid #cccccc !important;!i;!;
"><td>Total</td>'.$pub_footer.'</tr></table>';

$semi_footer='';
foreach($c_type_seminar_array as $cysarr)
	{
	    $semi_footer.='<td align="center">'.$tsemi_cnt[$cysarr].'</td>';
	    $overall_semi+=$tsemi_cnt[$cysarr];
	}
$seminarcon_str.='<tr style="
    background-color: #eeeeee;
    font-size: 14px;
    font-weight: bold;
    border-top: 4px solid #cccccc !important;!i;!;
"><td>Total</td>'.$semi_footer.'</tr></table>';

$conf_footer='';
foreach($c_type_confer_array as $cycarr)
	{
	    $conf_footer.='<td align="center">'.$tconfe_cnt[$cycarr].'</td>';
	    $overall_conf+=$tconfe_cnt[$cycarr];
	}
$conference_str.='<tr style="
    background-color: #eeeeee;
    font-size: 14px;
    font-weight: bold;
    border-top: 4px solid #cccccc !important;!i;!;
"><td>Total</td>'.$conf_footer.'</tr></table>';

$work_footer='';
foreach($c_type_work_array as $cywarr)
	{
	    $work_footer.='<td align="center">'.$twork_cnt[$cywarr].'</td>';
	    $overall_work+=$twork_cnt[$cywarr];
	}
$workshop_str.='<tr style="
    background-color: #eeeeee;
    font-size: 14px;
    font-weight: bold;
    border-top: 4px solid #cccccc !important;!i;!;
"><td>Total</td>'.$work_footer.'</tr></table>';




$today=date('Y-m-d');
$yesterday=date('Y-m-d',strtotime($today.' -1 day'));
$this_week=date('Y-m-d',strtotime($today.' -6 day'));
$this_month=date('Y-m').'-01';
$last_month=date('Y-m',strtotime($today.' -1 month')).'-01';
$prevlast_month=date('Y-m',strtotime($today.' -2 month')).'-02';


$sql='SELECT count(A.id) FROM  student_publication_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1  AND B.academic_year="'.$acyear.'"  ';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $overall_pub = $rows[0]??0;

// $sql='SELECT count(A.id) FROM  student_seminar_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1  AND B.academic_year="'.$acyear.'"  ';
// 	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
// 	    $rows=mysqli_fetch_array($result);
//         $overall_semi = $rows[0]??0;

// $sql='SELECT count(A.id) FROM  student_seminar_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1  AND B.academic_year="'.$acyear.'"  ';
// 	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
// 	    $rows=mysqli_fetch_array($result);
//         $overall_conf = $rows[0]??0;

$sql_today=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date='$today' GROUP BY receipt_no) AS feecollection"));
$sql_yday=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date='$yesterday' GROUP BY receipt_no) AS feecollection"));
$sql_tweek=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date>='$this_week'  AND  paid_date<='$today' GROUP BY receipt_no) AS feecollection"));
$sql_tmonth=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date>='$this_month'  AND  paid_date<='$today' GROUP BY receipt_no) AS feecollection"));
$sql_pmonth=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date>='$last_month'  AND  paid_date<'$this_month' GROUP BY receipt_no) AS feecollection"));
$sql_prevmonth=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM( t_collect )
FROM (SELECT total_amount AS t_collect FROM  student_fee WHERE del=1 AND  paid_date>='$prevlast_month'  AND  paid_date<'$last_month' GROUP BY receipt_no) AS feecollection"));


           echo '<div class="row">
		   
     <div class="col-sm-2">
          <section class="panel">
              <div class="panel-body">
               <div class="row"> <div class="col-xs-12">
                  <div class="library_count">'.($overall_pub+$overall_semi+$overall_conf).'</div>
               </div></div>
              </div>
              <footer class="pie-foot lib" style="background:#ff7a00;">
               Overall
              </footer>
          </section>
      </div>
	  <div class="col-sm-2">
          <section class="panel">
              <div class="panel-body">
               <div class="row"> <div class="col-xs-12">
                  <div class="library_count">'.$overall_pub.'</div>
               </div></div>
              </div>
              <footer class="pie-foot lib" style="background:#ff7a00;">
               Publications
              </footer>
          </section>
      </div>
	  <div class="col-sm-2">
          <section class="panel">
              <div class="panel-body">
               <div class="row"> <div class="col-xs-12">
                  <div class="library_count">'.$overall_semi.'</div>
               </div></div>
              </div>
              <footer class="pie-foot lib" style="background:#ff7a00;">
               Seminars
              </footer>
          </section>
      </div>
      <div class="col-sm-2">
          <section class="panel">
              <div class="panel-body">
               <div class="row"> <div class="col-xs-12">
                  <div class="library_count">'.$overall_conf.'</div>
               </div></div>
              </div>
              <footer class="pie-foot lib" style="background:#ff7a00;">
               Conference
              </footer>
          </section>
      </div>
      <div class="col-sm-2">
          <section class="panel">
              <div class="panel-body">
               <div class="row"> <div class="col-xs-12">
                  <div class="library_count">'.$overall_work.'</div>
               </div></div>
              </div>
              <footer class="pie-foot lib" style="background:#ff7a00;">
               Workshops
              </footer>
          </section>
      </div>
	  
	  
	  
	  
	  </div>
	  <div class="row">
		  <div class="col-sm-12 " >
             <section class="panel" >
             <header class="panel-heading">
                 <strong>Publications</strong>
             </header>
             <div class="dashboard-panel">
			 '.$publication_str.'
			 </div>
			 </section>
		  </div>
		</div>
		
	  <div class="row">
		     <div class="col-sm-4 " >
             <section class="panel" >
             <header class="panel-heading">
                 <strong>Seminars</strong>
             </header>
             <div class="dashboard-panel">
			 '.$seminarcon_str.'
			 </div>
			 </section>
			 </div>
            
		     <div class="col-sm-4 " >
             <section class="panel" >
             <header class="panel-heading">
                 <strong>Conferences</strong>
             </header>
             <div class="dashboard-panel">
			 '.$conference_str.'
			 </div>
			 </section>
			 </div>
            
		     <div class="col-sm-4 " >
             <section class="panel" >
             <header class="panel-heading">
                 <strong>Workshop</strong>
             </header>
             <div class="dashboard-panel">
			 '.$workshop_str.'
			 </div>
			 </section>
			 </div>
            </div>';









?>



                  </div> </aside></div>
          </section>
      </section>
      <!--main content end-->
  </section>

  <?PHP   echo $basic_js_details_array['basic'] ?>
<!--<script>-->
<!--function callFeeReport(course,ayear,atype,cyear,ctype,fcat,hostel,examination,stationary)-->
<!--{-->
<!--	var url="fee_dashboard_report_1.php?course="+course+"&ayear="+ayear+"&atype="+atype+"&cyear="+cyear+"&ctype="+ctype+"&fcat="+fcat+"&hostel="+hostel+"&examination="+examination+"&stationary="+stationary+"&flag=1";-->
<!--	var pwin=window.open(url,'Report','scrollbars=1');-->
<!--	pwin.focus();-->
<!--}-->
<!--</script>-->
  </body>
</html>
