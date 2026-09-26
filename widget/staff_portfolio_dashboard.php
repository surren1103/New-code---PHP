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
     <?PHP  
          
            if($_SERVER['REQUEST_METHOD']=="POST")
          {
          $from_date_ref=$_REQUEST['from_date'];
          $frm_dt=date('d-m-Y',strtotime($from_date_ref));
          $to_date_ref=$_REQUEST['to_date'];
          $to_dt=date('d-m-Y',strtotime($to_date_ref));
          
          }
          else
          {

            $from_date_ref=date('Y').'-01-01';
            $to_date_ref=date('Y-m-d');
            $frm_dt=date('d-m-Y',strtotime($from_date_ref));
            $to_dt=date('d-m-Y',strtotime($to_date_ref));
            
          }
          
           
        ?>
         <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data"  method="post" >
         <div class="row">
            <!--<div class="col-lg-8"></div><div class="col-lg-4">
                <div style="width:140px;float:left;" >
                    <label class="control-label">From Date</label>
                    <input name="from_date" type="text" class="form-control calendar" id="from_date" autocomplete="off" value="<?PHP echo $frm_dt ?>" /></div>
                <div style="width:140px;float:left;" >
                    <label class="control-label">From Date</label>
                    <input name="to_date" type="text" class="form-control calendar" id="to_date" autocomplete="off"  value="<?PHP echo $to_dt ?>" />  </div>
                <div class="input-group-btn" style="width:40px;float:left;">
                <label class="control-label">&nbsp;</label><br>
                <button class="btn btn-info" type="submit" >Go</button>
              </div>      
           </div> 
          </div> -->
          <div class="col-lg-9"></div>
          <div class="col-lg-3">
            <div class="input-group input-group-md">
         
                <span class="input-group-addon" id="sizing-addon3"> Year </span>
                <select class="form-control" name="pg_regular" onchange= "this.form.submit()" aria-describedby="sizing-addon3">
                    <?PHP 
                    $acyear=date('Y');
        for($i=date('Y');$i>=2016;$i--){
                            $ac_year=$i;
                            if($ac_year==$_POST['pg_regular']){
                             $acyear=$ac_year;
                             echo '<option value="'.$ac_year.'" selected>'.$ac_year.'</option>';
                            }
                            else
                            echo '<option value="'.$ac_year.'">'.$ac_year.'</option>';
                        }
                    ?>
                </select>
                
              
            </div><!-- /input-group -->
              <br>
          </div>
         </div>
         <div class="row">
             <div class="col-lg-9"><h3>Date : <?PHP echo '01-01-'.$acyear.' to '.($acyear==date('Y')?date('d-m-Y'):'31-12-'.$acyear) ?></h3></div>
         </div>
         </form>
<?PHP


///$from_date_ref;
///$to_date_ref;



$c_type_publication_array=array( "National Journal", "International Journal", "National Conference", "International Conference", "National Seminar", "International Seminar", "National Workshop", "International Workshop", "National Symposium", "International Symposium", "Book", "Patency", "Copyright", "Other" );         
$pheader='';
foreach($c_type_publication_array as $cyarr)
	{
	    $pheader.='<th width="10%">'.$cyarr.'</th>';
	}

$publication_str='<table class="table table-bordered" width="100%"><tr><th>/</th>'.$pheader.'</tr>'; 
          

$c_type_seminar_array=array("National Seminar", "International Seminar", "National Workshop", "International Workshop", "National Conference", "International Conference", "Short Term Course", "Training", "Guest Lecture", "Other");

$sheader='';
foreach($c_type_seminar_array as $cysarr)
	{
	    $sheader.='<th width="10%">'.$cysarr.'</th>';
	}

$seminarcon_str='<table class="table table-bordered" width="100%"><tr><th>/</th>'.$sheader.'</tr>'; 

$current_date=date('Y-m-d');


	$sql_section='SELECT * FROM staff_dept_master WHERE  del=1 AND college="dental" AND category="academic" ORDER BY d_order ASC';
	$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
	$final_course_wise_fee=array();

 
 $publication_str.='<tr bgcolor="#cccccc"><td colspan="'.(sizeof($c_type_publication_array)+1).'">'.$crs_name.'</td></tr>';
 
 $seminarcon_str.='<tr bgcolor="#cccccc"><td colspan="'.(sizeof($c_type_seminar_array)+1).'">'.$crs_name.'</td></tr>';
 $tpub_cnt = $tsemi_cnt = [];
	while(($row_section=mysqli_fetch_array($result_section))!=false)
	{
		$c_id=$row_section['id'];
		$course_sname=$row_section['s_name'];
		$course_sname=stripslashes($course_sname);
	
	$publication_str.='<tr><td nowrap>'.$course_sname.'</td>';
	
	foreach($c_type_publication_array as $cyarr)
	{
	    $sql='SELECT count(A.id) FROM  staff_publication_tb AS A INNER JOIN staff_designation_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.is_academic=1 AND A.p_journal="'.$cyarr.'" AND B.department="'.$c_id.'" AND A.p_year="'.$acyear.'" ';
	 ///   echo $sql.'<br>';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $pub_cnt = $rows[0]??0;
        
	    $publication_str.='<td align="center">'.$pub_cnt.'</td>';
	    
	    
	    $tpub_cnt[$cyarr]=$tpub_cnt[$cyarr]+$pub_cnt;
	}
	
	$publication_str.='</tr>';
	
	$seminarcon_str.='<tr><td nowrap>'.$course_sname.'</td>';
	
	foreach($c_type_seminar_array as $cysarr)
	{
	    $sql='SELECT count(A.id) FROM  staff_seminar_tb AS A INNER JOIN staff_designation_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.is_academic=1 AND A.seminar_type="'.$cysarr.'" AND B.department="'.$c_id.'" AND YEAR(A.s_from_date)="'.$acyear.'" ';
	 //   echo $sql.'<br>';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $semi_cnt = $rows[0]??0;
        
	    $seminarcon_str.='<td align="center">'.$semi_cnt.'</td>';
	    
	    $tsemi_cnt[$cysarr]=$tsemi_cnt[$cysarr]+$semi_cnt;
	}
	
	$seminarcon_str.='</tr>';
	
		 
 $cnt=0;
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
	}
$seminarcon_str.='<tr style="
    background-color: #eeeeee;
    font-size: 14px;
    font-weight: bold;
    border-top: 4px solid #cccccc !important;!i;!;
"><td>Total</td>'.$semi_footer.'</tr></table>';

$today=date('Y-m-d');
$yesterday=date('Y-m-d',strtotime($today.' -1 day'));
$this_week=date('Y-m-d',strtotime($today.' -6 day'));
$this_month=date('Y-m').'-01';
$last_month=date('Y-m',strtotime($today.' -1 month')).'-01';
$prevlast_month=date('Y-m',strtotime($today.' -2 month')).'-02';


$sql='SELECT count(A.id) FROM  staff_publication_tb AS A WHERE A.del=1 AND A.p_year="'.$acyear.'" ';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $overall_pub = $rows[0]??0;

$sql='SELECT count(A.id) FROM  staff_seminar_tb AS A WHERE A.del=1 AND YEAR(A.s_from_date)="'.$acyear.'"';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
	    $rows=mysqli_fetch_array($result);
        $overall_semi = $rows[0]??0;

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
                  <div class="library_count">'.($overall_pub+$overall_semi).'</div>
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
               Seminar\'s & Conference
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
		     <div class="col-sm-12 " >
             <section class="panel" >
             <header class="panel-heading">
                 <strong>Seminars/Conferences</strong>
             </header>
             <div class="dashboard-panel">
			 '.$seminarcon_str.'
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

  <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'] ?>
<!--<script>-->
<!--function callFeeReport(course,ayear,atype,cyear,ctype,fcat,hostel,examination,stationary)-->
<!--{-->
<!--	var url="fee_dashboard_report_1.php?course="+course+"&ayear="+ayear+"&atype="+atype+"&cyear="+cyear+"&ctype="+ctype+"&fcat="+fcat+"&hostel="+hostel+"&examination="+examination+"&stationary="+stationary+"&flag=1";-->
<!--	var pwin=window.open(url,'Report','scrollbars=1');-->
<!--	pwin.focus();-->
<!--}-->
<!--</script>-->
<script>
setDatepicker("#from_date","#to_date");

function setDatepicker(frange,trange)
{

$( frange ).datepicker( "remove" );
$( trange ).datepicker( "remove" );

var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
else{
  $(frange ).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0  });
}
if(frval)
{
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'"  , endDate: "<?PHP echo date('d-m-Y') ?>" });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0 , endDate: "<?PHP echo date('d-m-Y') ?>"   });
}


$(frange+", "+trange).change(function(){
var frval=$(frange).val();
var trval=$(trange).val();
if(trval)
{
$( frange ).datepicker( "remove" );
$(frange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
endDate: "'"+trval+"'" });
}
if(frval)
{
$( trange ).datepicker( "remove" );
$(trange).datepicker({format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, startView: 0,
startDate: "'"+frval+"'" , endDate: "<?PHP echo date('d-m-Y') ?>"  });
}
});

}
    
</script>
  </body>
</html>
