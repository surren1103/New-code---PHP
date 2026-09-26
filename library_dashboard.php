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



$academic_date=$_POST['attendance_date'];
if($academic_date=='')
$academic_date=date('d-m-Y');
else
$academic_date=date('d-m-Y',strtotime($academic_date));

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>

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


<form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
        <div class="col-sm-12">
        <section class="panel">
          <div class="panel-body">
         <div class="row">
             <div class="col-xs-9">
               <h3> Date: <?PHP echo $academic_date ?> </h3>
             </div>
             <div class="col-xs-3">
                 <input name="attendance_date" type="text" class="form-control calendar" id="attendance_date"  value="<?PHP echo $academic_date ?>" onchange="this.form.submit()" />
             </div>
         </div>
     </div>
        </section>
        </div>
</form>
<?PHP
if($academic_date)
{
$from_date=$academic_date;
$staff_enable=1;
$student_enable=1;

$search_final_label.=$from_date;
$from_date=date('Y-m-d',strtotime($from_date));
$from_date_details="AND date(entry_date_time)>='$from_date'";

$query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  book_tb  where  del =1  ") ;
$total_books_count=mysqli_num_rows($query2);
$query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  where  A.del =1 AND A.check_out_date = '$from_date' AND B.del=1  ") ;
$total_check_out=mysqli_num_rows($query2);
$query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  where  A.del =1 AND A.check_in_date = '$from_date' AND B.del=1  ") ;
$total_check_in=mysqli_num_rows($query2);

$query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM library_transaction_tb AS A INNER JOIN book_tb AS B ON A.book_id=B.accession_no  where  A.del =1 AND A.due_date = '$from_date' AND B.del=1  ") ;
$total_due_date=mysqli_num_rows($query2);

?>




  <div class="row state-overview">


    <div class="col-sm-12">



                  <div class="col-lg-3 col-sm-6">
                      <section class="panel">
                          <div class="symbol terques">
                              <i class="icon-notebook"></i>
                          </div>
                          <div class="value">
                              <h1><?PHP echo $total_books_count; ?></h1>
                              <p>Total Books</p>
                          </div>
                      </section>
                  </div>
                  <div class="col-lg-3 col-sm-6">
                      <section class="panel">
                          <div class="symbol red">
                              <i class="icon-logout"></i>
                          </div>
                          <div class="value">
                              <h1><?PHP echo ($total_check_out+0); ?></h1>
                              <p>Issued</p>
                          </div>
                      </section>
                  </div>
                  <div class="col-lg-3 col-sm-6">
                      <section class="panel">
                          <div class="symbol yellow">
                              <i class="icon-login"></i>
                          </div>
                          <div class="value">
                              <h1><?PHP echo ($total_check_in+0); ?></h1>
                              <p>Return</p>
                          </div>
                      </section>
                  </div>
                  <div class="col-lg-3 col-sm-6">
                      <section class="panel">
                          <div class="symbol blue">
                              <i class="icon-bar-chart"></i>
                          </div>
                          <div class="value">
                              <h1><?PHP echo $total_due_date+0; ?></h1>
                              <p>Today Due</p>
                          </div>
                      </section>
                  </div>
              </div>
</div>


    <div class="col-xs-12">
    <section class="panel">
      <div class="panel-body">
     <div class="row">
         <div class="col-xs-12">
           <h3> Branch </h3>
         </div>
       </div>
     </div>
    </section>
    </div>
<?PHP


$department_not_like="";
 $sql_section='SELECT * FROM  book_category_tb WHERE category="Department"  AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
echo '<div class="row"><div class="col-sm-12">';
$dcount=0;
$color_array=array("#6CCAC9", "#0CAEDC", "#F8D347", "#57C8F2");
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
		$s_id=$row_section['id'];
		$category_name=$row_section['category_name'];
$department_not_like.=" AND resource_department!='$s_id' AND resource_department NOT LIKE '$s_id%,' AND resource_department NOT LIKE ',%$s_id' AND resource_department NOT LIKE ',%$s_id%,' ";
$query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  book_tb  where  del =1  AND (resource_department='$s_id'
OR resource_department LIKE '$s_id%,' OR resource_department LIKE ',%$s_id' OR resource_department LIKE ',%$s_id%,') ") ;
$total_books_count=mysqli_num_rows($query2);

echo ' <div class="col-sm-3">
     <section class="panel">
         <div class="panel-body">
           <div class="row"> <div class="col-xs-12">
             <div class="library_count">'.($total_books_count+0).'</div>
           </div> </div>
         </div>
         <footer class="pie-foot" style="background-color:'.$color_array[($dcount%4)].'">
            '.stripslashes($category_name).'
         </footer>
     </section>
 </div> ';
$dcount++;
if($dcount%4==0)
echo '</div></div><div class="row"><div class="col-sm-12">';
}
$query2=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM  book_tb  where  del =1  $department_not_like ") ;
$total_books_count=mysqli_num_rows($query2);
echo ' <div class="col-sm-3">
     <section class="panel">
         <div class="panel-body">
           <div class="row"> <div class="col-xs-12">
             <div class="library_count">'.($total_books_count+0).'</div>
           </div> </div>
         </div>
         <footer class="pie-foot" style="background-color:'.$color_array[($dcount%4)].'">
            Others
         </footer>
     </section>
 </div> </div></div>';

?>
<!--
              <div class="row">


    <div class="col-xs-4">
        <section class="panel">
            <div class="panel-body">
              <div class="row"> <div class="col-xs-6">
                <div class="lib_count"><?PHP echo ($total_check_out+0); ?></div>
              </div> </div>
            </div>
            <footer class="pie-foot">
                Issued
            </footer>
        </section>
    </div>

     <div class="col-xs-4">
         <section class="panel">
             <div class="panel-body">
               <div class="row"> <div class="col-xs-6">
                 <div class="lib_count"><?PHP echo ($total_check_in+0).'<span>/'.$total_due_date.'</span>'; ?></div>
               </div> </div>
             </div>
             <footer class="pie-foot">
                 Return
             </footer>
         </section>
     </div>


 </div> -->


<?PHP } ?>
        </aside>
      </div>
      </section>
      </section>
      <!--main content end-->
  </section>
 <?PHP   echo $basic_js_details_array['basic'] . $basic_js_details_array['color_picker'] . $basic_js_details_array['date_picker']; ?>
<script>
$( "#attendance_date" ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
</script>
  </body>
</html>
