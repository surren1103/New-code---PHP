<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $form_reset=$_POST['form_reset'];
  if($_SESSION['check_form_submit']!=$form_reset)
  {
  $_SESSION['check_form_submit']=$form_reset;


}
$department=$_POST['search_category'];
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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['drop_down']; ?>
  </head>
  <body>
  <section id="container" >
  <!--header start-->
  <?PHP   require('header.php'); ?>
  <!--header end-->
  <!--sidebar start-->
     <?PHP   require('sidebar.php'); ?>
  <!--sidebar end-->
  <!--main content start-->
  <section id="main-content">
      <section class=" wrapper">
  <?PHP   echo $breadcrumb_details ?>
          <div class="row">
		<?PHP 
	  if($bs_sidebar_details !='')
	  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
	  else
	  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
	   ?>
     <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

       <section class="panel">
         <div class="panel-body">
           <div class="form">
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
   <div class="form-group ">
      <div class="col-xs-3" id="category_search" <?PHP echo $hide_2 ?>>
          <label>Department</label>
      <select name="search_category[]" id="search_category" class="form-control" multiple>  <?PHP
       $sql_c_academic="Select DISTINCT(D.id),D.name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id INNER JOIN staff_designation_tb AS C ON C.staff_id=A.id INNER JOIN staff_dept_master AS D ON D.id=C.department  where A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' AND(A.job_category='255' OR A.job_category='271' OR  A.job_category='357') AND C.is_academic=1 ORDER BY A.job_category ASC ";
       $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
       $cat_array=array();
       while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
       {
         $ct_id=$row_c_academic[0];
         $category_name=$row_c_academic[1];
         $cat_array[$ct_id]=$category_name;
         //if(in_array($ct_id,$department)==true)
         if (in_array($ct_id, (array)($department ?? [])))
         echo '<option value="'.$ct_id.'"  selected>'.$category_name.'</option>';
         else
         echo '<option value="'.$ct_id.'"  >'.$category_name.'</option>';
       }
       ?>
        </select></div>      <div class="col-xs-1"><input name="Submit" type="submit" class="btn btn-lg btn-info btn-sm pull-right" value="Go"   /> </div>
	<?PHP if($_POST['search_category']){ ?>	<div class="col-xs-6  text-right">
            <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_span','1','')" />

          </div> <?PHP } ?></div>
<?PHP
$att_header=array();
$att_header[0]='DCI Staff Publication Report';
callPrintHeader($att_header,'1');  ?>
<div class="form-group ">
      <div class="col-sm-12" id="form_details_span">

      <?PHP
if($_SERVER['REQUEST_METHOD']=='POST')
        {


              $search_string=$_POST['search_category'];
              
              $search_input_list='';
              
              foreach($search_string as $did)
              {
                $search_input_list.=' C.department='.$did.' OR' ; 
              }

			  if ($search_input_list)
			  {
			      $search_input_list=substr($search_input_list,0,-2);
			      $search_input_list= ' AND ( '.$search_input_list.')';
			  }
			  
		      //echo $search_input_list;
              


  $final_student_profile='<div class="row" id="print_content"><div class="col-sm-12 student_container2" >
'.$hd_input_value.'
<table cellpadding="3" cellspacing="0" class="table table-bordered" style="background-color:#fff;">
<thead>
<tr bgcolor="#DDDDDD">
<th width="3%" align="center" height="35">S.No.</th>
<th width="10%" align="center" height="35">Faculty Name & Designation</th>
<th width="15%" align="center" height="35">Name of the Journal</th>
<th width="3%" align="center" height="35">Category<br> I/II/III</th>
<th width="3%" align="center">Year of Publication</th>
<th width="3%" align="center" >Points</th>


</tr>
</thead><tbody>';
$staff_order=getstaffOrder();
$staff_order_str="";
if($staff_order)
$staff_order_str=" ORDER BY FIELD(A.id, $staff_order)";

$designation_arr=array();
 $sql_section='SELECT * FROM  staff_desg_master WHERE  del=1 ORDER BY d_order ASC';
 $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
 while(($row_section=mysqli_fetch_array($result_section))!=false)
 {
 $c_id=$row_section['id'];
 $category_name=$row_section['name'];
 $category_name=stripslashes($category_name);
 $designation_arr[$c_id]=$category_name;
 
 }

 $sql_c_academic="Select DISTINCT(D.id),D.name from staff_profile_tb AS A INNER JOIN edu_setup_tb AS B ON A.job_category = B.id INNER JOIN staff_designation_tb AS C ON C.staff_id=A.id INNER JOIN staff_dept_master AS D ON D.id=C.department INNER JOIN staff_publication_tb AS E ON E.staff_id=A.id where A.del=1 AND B.del=1 AND C.del=1 AND D.del=1 AND E.del=1 AND (A.releaving_date > DATE(NOW()) OR A.releaving_date='0000-00-00') AND B.category='Category' AND(A.job_category='255' OR A.job_category='271' OR  A.job_category='357') AND C.is_academic=1 $search_input_list  ";
       $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
       $category_arr=array("1"=>"I","2"=>"II","3"=>"III");
     if(mysqli_num_rows($result_c_academic)>0)
     {
        while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
       {
         $ct_id=$row_c_academic[0];
         $category_name=$row_c_academic[1];
         $cat_array[$ct_id]=$category_name;
         
          if(mysqli_num_rows($result_c_academic)>0)
            {
             $final_student_profile.='<tr>
             <td colspan="13" style="font-weight:bold">'.$category_name.'</td>
             </tr>';
            }
         
        $sql_stu="SELECT A.id,A.staff_id,A.staff_name,A.staff_initial,A.staff_title,A.job_category,A.staff_dob,A.joined_date FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id INNER JOIN edu_setup_tb AS C ON A.job_category=C.id INNER JOIN staff_publication_tb AS E ON E.staff_id=A.id INNER JOIN staff_desg_master AS D ON D.id=B.designation WHERE A.del=1 AND B.del=1 AND C.del=1 AND  D.del=1 AND E.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.is_academic=1 AND C.category='Category' AND(A.job_category='255' OR A.job_category='271' OR  A.job_category='357') AND B.department='$ct_id' GROUP BY A.id  ORDER BY D.d_order,A.joined_date ASC ";
             //echo $sql_stu;
            //$sql_stu="SELECT * FROM staff_profile_tb WHERE del=1";
            $result_stu=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_stu);
            
            if(mysqli_num_rows($result_stu)>0)
            {
            $wcounter=0;
        
             while(($row_search=mysqli_fetch_array($result_stu))!=false)
                {
                    $total_points=0;
             // $row_search=mysqli_fetch_array($result_stu);
              $st_id=$row_search['id'];
              $staff_id=$row_search['staff_id'];
              $staff_name=$row_search['staff_name'];
              $staff_initial=$row_search['staff_initial'];
              $staff_title=$row_search['staff_title'];
              $job_category=$row_search['job_category'];
              $dob=$row_search['staff_dob'];
              $joined_date=$row_search['joined_date'];
              $joined_date=date("d-m-Y",strtotime($joined_date));
            
              $st_id=stripslashes($st_id);
              $staff_id=stripslashes($staff_id);
              $staff_name=stripslashes($staff_name);
              $staff_initial=stripslashes($staff_initial);
              $staff_title=stripslashes($staff_title);
              if($staff_title)$staff_title.='. ';
            
            
            $final_student_profile_temp='';
            $final_student_profile_temp1='';
            
            
            
            
            $sql_search2="SELECT * FROM staff_publication_tb WHERE del=1 AND staff_id='$st_id'  ORDER BY id ASC";
            $result_search2=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search2);
            if(mysqli_num_rows($result_search2)>0)
            {
            $ecounter=0;
            while(($row_search2=mysqli_fetch_array($result_search2))!=false)
            {
                $p_journal_name=$row_search2['p_journal_name'];
                $p_category=$row_search2['p_category'];
                $p_year=$row_search2['p_year'];
                $p_points=$row_search2['p_points'];
            
            //$total_points+=$p_points;
            $total_points += is_numeric($p_points) ? (float)$p_points : 0;
            if($final_student_profile_temp=='')
            $final_student_profile_temp='
                <td valign="middle" >'.$p_journal_name.'</td>
             	   <td valign="middle" nowrap="nowrap">'.$category_arr[$p_category].'</td>
             	   <td valign="middle" nowrap="nowrap" style="text-align:right">'.$p_year.'</td>
             	   <td valign="middle" nowrap="nowrap" style="text-align:right">'.$p_points.'</td>
             	   
             	    ';
            else
            $final_student_profile_temp1.='<tr>
            <td valign="middle" >'.$p_journal_name.'</td>
             	   <td valign="middle" nowrap="nowrap">'.$category_arr[$p_category].'</td>
             	   <td valign="middle" nowrap="nowrap" style="text-align:right">'.$p_year.'</td>
             	   <td valign="middle" nowrap="nowrap" style="text-align:right">'.$p_points.'</td>
             	   
             	    </tr>';
            $ecounter++;
            }
            }
            
           
            
            
            
            $rowspan='';
            $rowspan_count=0;
            
            
            if($ecounter>1)
            {
                $rowspan_count=$ecounter;
                $rowspan=" rowspan='$ecounter' ";
            }
            
            
            if($dob!="0000-00-00")
            {
                $dob=date("d-m-Y",strtotime($dob));
            }
            
            
            $sql_search2=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT * FROM staff_designation_tb WHERE del=1 AND staff_id='$st_id' and is_academic=1 ORDER BY id ASC"));
            $e_designation=$sql_search2['designation'];
            
             $final_student_profile.='<tr>
             <td  height="30"   '.$rowspan.'>'.($wcounter+1).'</td>
            
            <td '.$rowspan.' valign="middle">'.trim($staff_title.$staff_name.' '.$staff_initial).'<br>'.$designation_arr[$e_designation].' </td>
            
            '.$final_student_profile_temp.'</tr>
            '.$final_student_profile_temp1;
            
            if($final_student_profile_temp1 || $rowspan_count>1)
            {
                $final_student_profile.='<tr>
                <td valign="middle" nowrap="nowrap"></td>
             	   <td valign="middle" nowrap="nowrap"></td>
             	   <td valign="middle" nowrap="nowrap"></td>
             	   <td valign="middle" nowrap="nowrap"></td>
             	   
             	   <td valign="middle" nowrap="nowrap" style="text-align:center"><strong>Total Points</strong></td>
             	   <td valign="middle" nowrap="nowrap" style="text-align:right"><strong>'.$total_points.'</strong></td>
                </tr>';
            }
            
            // $years = $total_exp->y;
            // $months = $total_exp->m;
            // $days = $total_exp->d;
            
            // // Construct the result string
            // $result = '';
            
            // if ($years > 0) {
            //     $result .= $years . ' year' . ($years > 1 ? 's ' : ' ');
            // }
            
            // if ($months > 0) {
            //     $result .= $months . ' month' . ($months > 1 ? 's ' : ' ');
            // }
            
            // if ($days > 0) {
            //     $result .= $days . ' day' . ($days > 1 ? 's' : '');
            // }
            
            // Calculate years
            
            
             $wcounter++;
            
            }//last while
            
            
            }//last if 
       }//while ending
        $final_student_profile.='</tbody></table>';
            echo $final_student_profile;
     }//if block ending


 



echo '';
}//post if

      ?>
      </div>
      </div>
    </form>

            </div>
          </div>
        </section>
  </aside>
  </div>

  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span>
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down']; ?>
<script>
    $(document).ready(function() {
         $('#search_category').multipleSelect({ });
    });
</script>

  </body>
</html>
