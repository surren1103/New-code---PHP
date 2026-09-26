<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$final_fee_collection='';

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);


//if($from_date_ref=='')
//$from_date_ref=date('d-m-Y');
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['drop_down']; ?>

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
     <div id="top_notification"><div class="top_notification_message"><?PHP  echo $report; ?></div></div>
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >






          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="panel-body">
          <div class="col-sm-12">
          <div class="form">
               <div class="form-group ">
              <label  class="control-label col-sm-1">
              From
              </label>
              <div class="col-sm-2">
                <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP  echo $from_date_ref ?>" />
              </div>

              <label  class="control-label col-sm-1">
              To
              </label>
              <div class="col-sm-2">
                <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP  echo $to_date_ref ?>" />
              </div>
                 <label  class="control-label col-sm-1">
              Search By
              </label>
              <div class="col-sm-2">
<input class="form-control " id="search" name="search" type="text" autocomplete="off" value="<?PHP  echo $_REQUEST['search']; ?>" onKeyUp="dodacheckalphanum(this)"  /></div>
                <div class="col-sm-1"> <input type="submit" name="Submit" value="Search"   class="btn btn-danger"  />
                </div>
               <?PHP /* if($_REQUEST['search'] || $_REQUEST['from_date'])
               {*/ ?> <div class="col-sm-1">
         <input type="button" name="Submit" value="Print" class="btn btn-info" onclick="callPrintContent('form_details_panel','1','fee_style_id')" /></div>
               <?PHP 
                

               $att_header=array();
               $att_header[0]='Courier Details';
               $att_header[1]=$from_date_ref.($to_date_ref?' to '.$to_date_ref:'');
               callPrintHeader($att_header,'1');

// } ?>

              </div>

             <div class="form-group ">
               <div class="col-sm-12"><br><br>
            <div class="col-sm-12" id="form_details_panel"><br>
               <table class="table table-hover" id="sample_1">
                            <thead>
                              <tr>

                                <th>Date </th>
								  <th>In/Out </th>
								    <th>From </th>
									  <th>To </th>
									  <th >Type</th>
								   <th >Department</th>
								   
								   <th >Courier No.</th>
								   <th >Company</th>
								   <th >Name</th>
								   <th >Designation</th>
								   <th >Item Name</th>
								   <th >Quantity</th>
								   <th >Receiver</th>
                                
                                <th></th>

                              </tr>
                            </thead>
                            <tbody>
		<?PHP 

	if (ctype_alnum(str_replace(' ','',$_REQUEST['search'])) || ctype_alnum(str_replace(',','',$_REQUEST['search'])) || ctype_alnum(str_replace('-','',$_REQUEST['search'])) || ctype_alnum(str_replace('.','',$_REQUEST['search'])))
										{

										   $search_string=" AND ( courier_inout LIKE '%".addslashes($_REQUEST['search'])."%' OR courier_from LIKE '%".addslashes($_REQUEST['search'])."%' OR courier_to LIKE '%".addslashes($_REQUEST['search'])."%'    ) ";
										   
										   
										
										    $news_link_details="search=".addslashes($_REQUEST['search'])."&";
}
 $from_date_ref=$_POST['from_date'];
     $to_date_ref=$_POST['to_date'];

      $from_date=$from_date_ref;
      $to_date=$to_date_ref;
      $str_date_ref='';
      if($from_date!='' && $to_date!='')
      {
     if($from_date!='')
     {
     $from_date=date('Y-m-d',strtotime($from_date));
     $search_date=" AND date(courier_date) >= '$from_date' ";
     }
     if($to_date!='')
     {
     $to_date=date('Y-m-d',strtotime($to_date));
     $search_date.="  AND date(courier_date) <= '$to_date' ";
     }
      }else if($from_date!=''){
       $from_date=date('Y-m-d',strtotime($from_date));
     $search_date=" AND date(courier_date) = '$from_date' ";   
          
      }
  $strt=$from_date_ref.' to '.$to_date_ref;
   $class_type_array=array("School", "Management", "Administration", "IT Dept", "Teaching Staff", "Non Teaching Staff", "Student", "Library", "Transport", "Others");
	 $c_type_array=array("Postal", "Courier", "Hand");

	 $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
     $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
      $department_array=array();
      while(($row_section=mysqli_fetch_array($result_section))!=false)
       {
         $s_id=$row_section['id'];
         $category_name=$row_section['name'];
         $category_name=stripslashes($category_name);
         $department_array[$s_id]=$category_name;
		
        }

   //$search_date=" AND DATE(courier_date) LIKE '%".date('Y-m-d',strtotime($_REQUEST['from_date']))."%'";
		$sql='SELECT * FROM  courier_tb WHERE del=1 '.$search_string.' '.$search_date.' ORDER BY courier_date DESC';
	    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
		
$p_id = $rows['id'];
$rc_date=$rows['courier_date'];
$rc_io=$rows['courier_inout'];
$rc_category=$rows['category'];
$rc_from=$rows['courier_from'];
$rc_to=$rows['courier_to'];
$c_type=$rows['c_type'];
$rc_no=$rows['courier_no'];
$rc_company=$rows['courier_company'];
$h_name=$rows['h_name'];
$h_designation=$rows['h_designation'];
$item_name=$rows['item_name'];
$quantity=$rows['quantity'];
$c_receiver=$rows['courier_receiver'];

foreach($department_array as $deptid => $deptname)
{
if($deptid==$rc_category)
$i_category_details.=$deptname;
}
for($x=0;$x<sizeof($c_type_array);$x++)
{
if($c_type_array[$x]==$c_type)
 $c_type_details.=$c_type_array[$x];
}
if($rc_io=='in')
{
$op_1_check=" checked='checked'";
$op_2_check="";
$cate_2_details= $i_category_details;
$cate_1_details='';

}
else
{
$op_1_check="";
$op_2_check=" checked='checked' ";
$cate_2_details='';
$cate_1_details= $i_category_details;
}
$rc_date = date("d-m-Y H:i",strtotime ($rc_date));
$rc_from=stripslashes($rc_from);
 $rc_to=stripslashes($rc_to);

                echo '<tr class="odd gradeX" >
                                <td >'.$rc_date.'</td>
								 <td >'.ucwords($rc_io).'</td>
								  <td >'.$rc_from.'</td>
								   <td >'.$rc_to.'</td>
								   <td >'.$c_type_details.'</td>
								   <td >'.$i_category_details.'</td>
								   
								   <td >'.$rc_no.'</td>
								   <td >'.$rc_company.'</td>
								   <td >'.$h_name.'</td>
								   <td >'.$h_designation.'</td>
								   <td >'.$item_name.'</td>
								   <td >'.$quantity.'</td>
								   <td >'.$c_receiver.'</td>
                                
                           </tr>';
						   $counter++;
			}

			}else{
			echo '<tr class="odd gradeX"><td colspan="3">No data available</td> </tr>';

			}



			?>



                            </tbody>
                          </table>

            </div>
            </div>
            </div>
                </div>
          </div>
    </div>
          </section>
          </div>
        </div>


  </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>

  <textarea id="fee_style_id" style="display:none;"><?PHP  $style_txt="<link href='css/exam.css?v=1' rel='stylesheet' type='text/css' />"; echo htmlentities($style_txt, ENT_QUOTES); ?></textarea>
  <span id="update_script">  </span> <?PHP    echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script>
   $(function(){
    $('.multiple_check').change(function(){}).multipleSelect({ });
    setDatepicker("#from_date","#to_date");
 });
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
startDate: "'"+frval+"'"  });
}
else {
  $( trange ).datepicker({ format: "dd-mm-yyyy",	weekStart: 1,  autoclose: 1, todayHighlight: 0, startView: 0   });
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
startDate: "'"+frval+"'"  });
}
});

}

   </script>

  </body>
</html>
