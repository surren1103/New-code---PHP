<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/payroll_statutory_lib.php');

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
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
                  <div class="col-lg-12">
				  <section class="panel">
                      <div class="panel-body">

					<form class="cmxform form-horizontal tasi-form" id="signupForm" method="get" >

							 <div class="form-group ">
                                      <div class="col-sm-6">
										  <div class="col-sm-6">
										   <input class="form-control " id="search" name="search" type="text" placeholder="Search by Staff ID or Name" autocomplete="off" value="<?PHP echo htmlentities($_REQUEST['search'] ?? '', ENT_QUOTES); ?>" />
										   </div>
										   <div class="col-sm-2" style="padding-left:0px;">
										   <button class="btn btn-sm btn-info icon-search"   title="Search" id="searchbtn" name="searchbtn"  value="Search" >
										 </button>
										   </div>
                                      </div>
										   <div  class="col-sm-6">
										   <ul class="pagination pagination-sm pull-right">
										   <?PHP
										$search_string='';
										$news_link_details='';
										$search_ref=$_REQUEST['search'] ?? '';
										if(ctype_alnum(str_replace(array(' ',',','-','.'),'',$search_ref)))
										{
										   $search_string=" AND ( A.staff_id LIKE '%".addslashes($search_ref)."%' OR A.staff_name LIKE '%".addslashes($search_ref)."%' ) ";
										   $news_link_details="search=".addslashes($search_ref)."&";
										}

										$active_only_ref=$_REQUEST['active_only'] ?? '1';
										$active_string='';
										if($active_only_ref=='1')
										{
										$active_string=" AND (B.to_date='0000-00-00' OR B.to_date>=DATE(NOW())) ";
										$news_link_details.="active_only=1&";
										}

										 $sql_section_region='SELECT A.id FROM salary_tb AS B INNER JOIN staff_profile_tb AS A ON A.id=B.staff_id WHERE B.del=1 AND A.del=1 '.$search_string.$active_string;
										  $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
										  $limit=20;
										  $start=0;
										  $page=(int)($_REQUEST['page'] ?? 0);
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
							   <div class="form-group ">
							   <div class="col-sm-6">
							   <label> <input type="checkbox" name="active_only" value="1" onclick="this.form.submit()" <?PHP if($active_only_ref=='1') echo 'checked'; ?> /> Active salary records only (To Date blank or in the future)</label>
							   </div>
							   </div>
                      <table class="table table-hover" id="sample_1">
                        <thead>
                          <tr>
                            <th>Staff ID</th>
							 <th>Staff Name</th>
							 <th>From Date</th>
							 <th>To Date</th>
							 <th>Basic Pay</th>
							 <th>Basic Margin</th>
							 <th>HRA</th>
							 <th>DA</th>
							 <th>Spl. Allowance</th>
							 <th>MA</th>
							 <th>CA</th>
							 <th>Total Amount</th>
							 <th>PF</th>
							 <th>ESI</th>
                          </tr>
                        </thead>
                        <tbody>
		<?PHP
$counter=0;
$sql='SELECT B.staff_id, B.from_date, B.to_date, B.basic_pay, B.basic_margin, B.hra_allowance, B.d_allowance, B.m_allowance, B.c_allowance, B.total_amount, B.pf_calculation, B.esi_calculation'.(cis_spl_columns_exist()['salary'] ? ', B.spl_allowance' : '').', A.staff_id AS staff_code, A.staff_title, A.staff_name, A.staff_initial FROM salary_tb AS B INNER JOIN staff_profile_tb AS A ON A.id=B.staff_id WHERE B.del=1 AND A.del=1 '.$search_string.$active_string.' ORDER BY A.staff_name ASC, A.staff_initial ASC, B.from_date DESC LIMIT '.$start.','.$limit;
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$row_count= mysqli_num_rows($result);
if($row_count>0){
while(($rows=mysqli_fetch_array($result))!=false)
{
$from_date = $rows['from_date'];
$to_date = $rows['to_date'];
$basic_pay = $rows['basic_pay'];
$basic_margin = $rows['basic_margin'];
$hra_allowance = $rows['hra_allowance'];
$d_allowance = $rows['d_allowance'];
$spl_allowance = $rows['spl_allowance'] ?? 0;
$m_allowance = $rows['m_allowance'];
$c_allowance = $rows['c_allowance'];
$total_amount = $rows['total_amount'];
$pf_calculation = $rows['pf_calculation'];
$esi_calculation = $rows['esi_calculation'];
$staff_code = $rows['staff_code'];
$staff_title = $rows['staff_title'];
$staff_name = $rows['staff_name'];
$staff_initial = $rows['staff_initial'];

if($staff_title)$staff_title.='. ';
$staff_name_display=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial));

if($from_date && $from_date!='0000-00-00')
$from_date_display=date('d-m-Y',strtotime($from_date));
else
$from_date_display='';

if($to_date && $to_date!='0000-00-00')
$to_date_display=date('d-m-Y',strtotime($to_date));
else
$to_date_display='';

$pf_display=$pf_calculation?'Yes':'No';
$esi_display=$esi_calculation?'Yes':'No';

   echo '<tr class="odd gradeX" >
   <td >'.htmlentities($staff_code, ENT_QUOTES).'</td>
		 <td >'.htmlentities($staff_name_display, ENT_QUOTES).'</td>
		 <td >'.htmlentities($from_date_display, ENT_QUOTES).'</td>
		<td >'.htmlentities($to_date_display, ENT_QUOTES).'</td>
		 <td >'.htmlentities($basic_pay, ENT_QUOTES).'</td>
		 <td >'.htmlentities($basic_margin, ENT_QUOTES).'</td>
		 <td >'.htmlentities($hra_allowance, ENT_QUOTES).'</td>
		 <td >'.htmlentities($d_allowance, ENT_QUOTES).'</td>
		 <td >'.htmlentities($spl_allowance, ENT_QUOTES).'</td>
		 <td >'.htmlentities($m_allowance, ENT_QUOTES).'</td>
		 <td >'.htmlentities($c_allowance, ENT_QUOTES).'</td>
		 <td >'.htmlentities($total_amount, ENT_QUOTES).'</td>
		 <td >'.htmlentities($pf_display, ENT_QUOTES).'</td>
		 <td >'.htmlentities($esi_display, ENT_QUOTES).'</td>
   </tr>';
					   $counter++;
		}
		}else{
		echo '<tr class="odd gradeX"><td colspan="14">No data available</td> </tr>';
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
			  </div>
              </section>
              </div>
            </aside>
          </div>
          </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>

   <?PHP   echo $basic_js_details_array['basic']; ?>

  </body>
</html>
