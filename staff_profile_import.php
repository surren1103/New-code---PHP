<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
exit;
}
ini_set('max_execution_time', 5 );
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate(basename(__FILE__)); // deny before any POST/write below runs

if($_SERVER['REQUEST_METHOD']=='POST')
{
$form_reset=$_POST['form_reset'];
if($_SESSION['check_form_submit']!=$form_reset)
{
    if($_POST['Submit']=='Go' || $_POST['Submit']=='Upload')
    {
        $staff_category_list=array();
        $sql_c_academic='SELECT * FROM  edu_setup_tb WHERE category="Category"  AND del!=0 ORDER BY category_order ASC';
        $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_c_academic);
        while(($row_c_academic=mysqli_fetch_array($result_c_academic))!=false)
        {
            $c_id=$row_c_academic['id'];                                            
            $category_name=$row_c_academic['category_name']; 
            $staff_category_list[$c_id]=stripslashes($category_name); 
        } 
        $staff_name_title_list=array();
        $sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT * FROM  edu_setup_tb WHERE category="Staff Name Title"  AND del!=0 ORDER BY category_order ASC'); 
        while(($row_section=mysqli_fetch_array($sql_section))!=false)
        {
            $c_id=$row_section['id'];
            $category_name=$row_section['category_name']; 
            $staff_name_title_list[$c_id]=stripslashes($category_name);
        }
        $staff_genter_list=array("Male", "Female", "Transgender");

        $staff_attendance_list=array();
        $sql_student="SELECT * FROM basic_setup_payroll_tb WHERE del=1 order by payroll_type ASC";
        $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_student);
        while(($rows_student=mysqli_fetch_array($result_student))!=false)
        {
            $c_id=$rows_student['id'];
            $category_name=$rows_student['payroll_type'];  
            $staff_attendance_list[$c_id]=stripslashes($category_name);
        }


    } 
    if($_POST['Submit']=='Upload')
    {
        $attach_condition = $_FILES['db_file']['name'];
        /*********************Upload Condition One*********************/
        if($attach_condition != "")
        {
            $path_info = pathinfo($_FILES['db_file']['name']);
            $fileSize = $_FILES['db_file']['size'];
            $fileSize= round($fileSize/1024); 
              if($fileSize<10248)
            { 
                if (!in_array(strtolower($path_info['extension']),array('xlsx'))) 
                {
                    $update_condition="1"; 
                    $report = "<div id='bottom_error_message'><p class='wrong'>.xlsx file only supported...</p></div>";
                    $report_top = "<p class='top_wrong'>.xlsx file only supported...</p>";	
                }else{ 
                    $fileName = $_FILES['db_file']['name'];
                    $tmpName  = $_FILES['db_file']['tmp_name'];     
                    $fileName = addslashes($fileName);  
                    $random_digit=rand(0000,9999);
                    $new_file_name=$random_digit.str_replace(array(" ","(",")","[","]"),"",$fileName);
                    $path= "assets/excel/files/".$new_file_name; 
                    if(copy($_FILES['db_file']['tmp_name'], $path))
                    {
                       
                        require_once 'assets/excel/PHPExcel/IOFactory.php';  
                        $objPHPExcel = PHPExcel_IOFactory::load($path);
                        $sheet = $objPHPExcel->getActiveSheet(); 
                        $highestRow = $sheet->getHighestRow(); 
                        $highestColumn = $sheet->getHighestColumn(); 
                        $rowData = $sheet->rangeToArray('A' . 1 . ':' . $highestColumn . 1,
                                            NULL,
                                            TRUE,
                                            FALSE);
                        $data_array=array();
                        $max_column=13;
                        $colAlpha='A';
                ///// reading header////// 
                        for ($j = 0; $j < $max_column; $j++) 
                        {
                            $data_array[$j]=trim(strtolower($rowData[0][$j])); 
                            $data_array[$j]=preg_replace('/\s/', '', $data_array[$j]); 
                            $data_array[$j]= preg_replace('/[^A-Z\_a-z\_0-9]/', '', $data_array[$j]);	
                            $colAlpha++; 
                        }   
                        if($data_array[0]=="staffid" && $data_array[1]=="nametitle" && 
                        $data_array[2]=="staffname" && $data_array[3]=="staffinitial" && 
                        $data_array[4]=="dateofbirth" && $data_array[5]=="gender" && 
                        $data_array[6]=="joineddate" && $data_array[7]=="category" && 
                        $data_array[8]=="department" && $data_array[9]=="designation" && 
                        $data_array[10]=="attendancepolicy"  && 
                        $data_array[11]=="mobile" && $data_array[12]=="email") 
                        { 

 


                            $row_count=0;
                            $empty_count=0; 
                            $error_message=''; 
                            $import_timestamp=date('dmyHis').rand(10001,99999);
                            for ($i = 2; $i <= $highestRow; $i++) {
                                $data_array=array();
                                $rowData = $sheet->rangeToArray('A' . $i . ':' . $colAlpha . $i,
                                    NULL,
                                    TRUE,
                                    FALSE);  
                                for ($j = 0; $j < $max_column; $j++)   $data_array[$j]=trim($rowData[0][$j]);  
                                $staff_id=addslashes($data_array[0]);
                                $staff_ntitle=addslashes($data_array[1]);
                                $staff_name=addslashes($data_array[2]);
                                $staff_initial=addslashes($data_array[3]); 
                                $staff_dob=addslashes($data_array[4]);
                                $staff_gender=addslashes($data_array[5]);
                                $joined_date=addslashes($data_array[6]);
                                $staff_category=addslashes($data_array[7]);
                                $staff_department=addslashes($data_array[8]);
                                $staff_designation=addslashes($data_array[9]);
                                $staff_attendance=addslashes($data_array[10]); 

                                $staff_qualification=addslashes($data_array[11]); 
                                $staff_mobile=addslashes($data_array[12]); 
                                $staff_email=addslashes($data_array[13]); 

                                if($staff_id!="" && $staff_category!="" && $staff_department!=""&& $staff_designation!="" && $staff_attendance!=""){ 
                                    $staff_ntitle_id=array_search($staff_ntitle,$staff_name_title_list);
                                    $staff_category_id=array_search($staff_category,$staff_category_list);
                                    $staff_attendance_id=array_search($staff_attendance,$staff_attendance_list);
                                    $staff_gender_id=in_array($staff_gender,$staff_genter_list);
                                    if($joined_date){
                                        $dateTimeObject = PHPExcel_Shared_Date::ExcelToPHPObject($joined_date);
                                        $joined_date= $dateTimeObject->format('Y-m-d');
                                    }
                                    else
                                        $joined_date='';

                                    if($staff_dob){
                                        $dateTimeObject = PHPExcel_Shared_Date::ExcelToPHPObject($staff_dob);
                                        $staff_dob= $dateTimeObject->format('Y-m-d');
                                    }
                                    else
                                        $staff_dob=''; 
                                if( is_numeric($staff_ntitle_id) && is_numeric($staff_category_id) && is_numeric($staff_attendance_id) && 
                                ( $staff_gender_id==true || $staff_gender=='')){
                                    
                                    $result_desg=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT  A.id, B.id  
                                    FROM staff_dept_master AS A 
                                    INNER JOIN staff_desg_master AS B ON A.id=B.d_id    
                                    WHERE  A.del=1 AND B.del=1 AND A.name="'.$staff_department.'" AND B.name="'.$staff_designation.'" '));  
                                    $department_id=$result_desg[0];
                                    $designation_id=$result_desg[1];
                                    $login_pin=generate_pin(4); 
                                    if($department_id && $designation_id){
                                        $sql_validate="SELECT * FROM staff_profile_tb WHERE del=1 AND staff_id='$staff_id'  ORDER BY created_dt DESC";
                                        $result_validate=mysqli_query($GLOBALS["__CIS_MYSQLI"],$sql_validate); 
                                        if(mysqli_num_rows($result_validate)==0)
                                        { 
                                             

                                            $result=mysqli_query($GLOBALS["__CIS_MYSQLI"],"INSERT INTO staff_profile_tb(staff_id, joined_date, staff_name, staff_initial, staff_title, staff_gender, staff_dob, job_category, att_category, mobile_1, email_id, a_pin, created_dt, created_ip, created_by) VALUES('$staff_id', '$joined_date', '$staff_name', '$staff_initial','$staff_ntitle', '$staff_gender', '$staff_dob', '$staff_category_id', '$staff_attendance_id', '$staff_mobile', '$staff_email', '$login_pin',  '$a_user_dt', '$a_user_ip', '$a_username');"); 
                                            if($result){
                                                $row_count++;	
                                                $sql_section=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT id FROM staff_profile_tb WHERE staff_id="'.$staff_id.'"  AND created_dt="'.$a_user_dt.'"  AND created_ip="'.$a_user_ip.'"  AND created_by="'.$a_username.'"  AND del=1 ORDER BY id DESC')); 
                                                $s_id=$sql_section['id']; 

                                                mysqli_query($GLOBALS["__CIS_MYSQLI"],"INSERT INTO staff_designation_tb( staff_id, department, designation, is_academic, from_date, created_dt, created_ip, created_by ) VALUES ('$s_id','$department_id', '$designation_id', '1', '$joined_date',  '$a_user_dt', '$a_user_ip', '$a_username')"); 
                                            } 
                                        }
                                        else{
                                            $error_message='Row '.($row_count+2).' : Staff ID already exists.';
                                            $empty_count++;
                                        } 
                                    }
                                    else{
                                        $error_message='Row '.($row_count+2).' : Department (or) Desigantion (or) Attendance Policy not matched.';
                                        $empty_count++;
                                    } 
                                }
                                else{
                                    $error_message='Row '.($row_count+2).' : Name Title (or) Gender (or) Category  not matched';
                                    $empty_count++;
                                } 
                                if($empty_count>0) break;
                                }
                                else{
                                    $error_message="Row ".($row_count+2)." :Staff ID (or) Category (or) Department (or) Desigantion (or) Attendance Policy Empty";
                                    break;
                                }
                            }
                            if($error_message){
                                $log_object=array($url_ref,'Import','Unuccessful',$row_count,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
                                insert_log($log_object); 
                                $report = '<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> '.$error_message.'</div>'; 
                            }
                            else{
                            $log_object=array($url_ref,'Import','Successful',$row_count,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
                            insert_log($log_object); 
                            $report = '<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> '.$row_count.' row(s): Import Successfully...</div>';
                            } 
                        } 
                        else
                        { 
                            $log_object=array($url_ref,'Import','Unsuccessful','Invalid Format',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
                            insert_log($log_object); 
                            $report = '<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> Invalid Format...</div>';  
                        }
                    }
                    else
                    {
                        $log_object=array($url_ref,'Import','Unsuccessful','File upload Error',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
                        insert_log($log_object);
                        $report = '<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> File upload Error...</div>'; 
                    }
                }
            }
            else
            {
                $log_object=array($url_ref,'Import','Unsuccessful','size less than 10 MB',$a_user_dt,$a_user_ip,$a_user_os,$a_username);
                insert_log($log_object);
                $report='<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> File size less than 10 MB...</div>'; 
            }
        }
    }
    else if($_POST['Submit']=='Go' )
    {
        $dept_name_list=array();
        $result_desg=mysqli_query($GLOBALS["__CIS_MYSQLI"],'SELECT  A.name, B.name, B.id  
        FROM staff_dept_master AS A 
        INNER JOIN staff_desg_master AS B ON A.id=B.d_id    
        WHERE  A.del=1 AND B.del=1 
        ORDER BY A.d_order ASC,  B.d_order ASC');  
        while(($row_desg=mysqli_fetch_array($result_desg))!=false)
        {
            $desg_id=$row_desg[2]; 
            $dept_name_list[$desg_id]=$row_desg;
        } 
        require_once 'assets/excel/PHPExcel.php'; 
        //$save_file_name='assets/excel/files/staff_profile.xlsx';
        $objPHPExcel = new PHPExcel(); 
        $objPHPExcel->getProperties()->setCreator(ADMIN_TITLE)
                                    ->setLastModifiedBy(ADMIN_TITLE)
                                    ->setTitle("Staff Profile")
                                    ->setSubject("Staff Profile")
                                    ->setDescription(ADMIN_TITLE." Staff Profile")
                                    ->setKeywords("Staff Profile"); 

        $objPHPExcel->setActiveSheetIndex(0); 
        $objPHPExcel->getActiveSheet()->setTitle("Staff Profile"); 
        $objPHPExcel->getActiveSheet()->setCellValue('A1', "Staff ID*")
                                ->setCellValue('B1', "Name Title*")
                                ->setCellValue('C1', "Staff Name*")
                                ->setCellValue('D1', "Staff Initial")
                                ->setCellValue('E1', "Date of Birth")
                                ->setCellValue('F1', "Gender")
                                ->setCellValue('G1', "Joined Date")
                                ->setCellValue('H1', "Category*")
                                ->setCellValue('I1', "Department*")
                                ->setCellValue('J1', "Designation*")
                                ->setCellValue('K1', "Attendance Policy*")
                                ->setCellValue('L1', "Mobile")
                                ->setCellValue('M1', "Email");

        foreach($dept_name_list as $dept_name_ref)break;
        foreach($staff_category_list as $staff_cat_ref)break;
        foreach($staff_attendance_list as $staff_att_ref)break;

        $objPHPExcel->getActiveSheet()->setCellValue('A2', '100001')
                                      ->setCellValue('B2', 'Mr')
                                      ->setCellValue('C2', 'Sample Name')
                                      ->setCellValue('D2', 'S')
                                      ->setCellValue('E2', '02-12-1980')
                                      ->setCellValue('F2', 'Male')
                                      ->setCellValue('G2', '03-11-2011')
                                      ->setCellValue('H2', $staff_cat_ref)
                                      ->setCellValue('I2', $dept_name_ref[0])
                                      ->setCellValue('J2', $dept_name_ref[1])
                                      ->setCellValue('K2', $staff_att_ref)
                                  
                                      ->setCellValue('L2', "9999999999")
                                      ->setCellValue('M2', "sample@domain.com");

        $objPHPExcel->createSheet();
        $objPHPExcel->setActiveSheetIndex(1); 
        $objPHPExcel->getActiveSheet()->setTitle("Reference");
        $objPHPExcel->getActiveSheet()->setCellValue('B1', "Name Title")
                                      ->setCellValue('F1', "Gender")
                                      ->setCellValue('H1', "Category")
                                      ->setCellValue('I1', "Department") 
                                      ->setCellValue('J1', "Designation")
                                      ->setCellValue('K1', "Attendance Policy"); 
        $styleArray = array(
            'font' => array(
                'bold' => true,
            )
        );  
        $objPHPExcel->getActiveSheet()->getStyle('A1:J1')->applyFromArray($styleArray);
          
        $init_row=2;
        foreach($staff_name_title_list as $row_name){
            $objPHPExcel->getActiveSheet()->setCellValue('B'.$init_row, $row_name);
            $init_row++;
        }
 
        $init_row=2;
        foreach($staff_genter_list as $row_name){
            $objPHPExcel->getActiveSheet()->setCellValue('F'.$init_row, $row_name);
            $init_row++;
        } 

        $init_row=2;
        foreach($staff_category_list as $row_name){
            $objPHPExcel->getActiveSheet()->setCellValue('H'.$init_row, $row_name);
            $init_row++;
        }

        $init_row=2;
        foreach($dept_name_list as $row_name){
            $objPHPExcel->getActiveSheet()->setCellValue('I'.$init_row, stripslashes($row_name[0]))
                                        ->setCellValue('J'.$init_row, stripslashes($row_name[1]));
            $init_row++;
        }  


        $init_row=2;
        foreach($staff_attendance_list as $row_name){
            $objPHPExcel->getActiveSheet()->setCellValue('K'.$init_row, $row_name);
            $init_row++;
        }

        $objPHPExcel->setActiveSheetIndex(0);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="staff_profile.xlsx"');  
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
        exit; 

        /* $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save($save_file_name);*/
        
    } 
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
function generate_pin( $length = 4 ) {
    $chars = "0123456789";
    $password = substr( str_shuffle( $chars ), 0, $length );
    if(strlen($password)==$length)
    return $password;
    else
    generate_pin( $length );
    }
 
$ref_download_option=$_REQUEST['download_option'];

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP    echo $basic_style_details_array['basic']; ?>
    <style>
     <?PHP echo ($ref_download_option=='format'?'.i_upload':'.i_format').'{display:none;}'  ?>
    </style>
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

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                                  <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >



          <div class="form-group ">
              <label for="course_name" class="control-label col-sm-1">Option <span class="text-danger" >*</span></label>
              <div class="col-sm-6"> 
             <label> <input name="download_option" type="radio" onclick="callImportOption()" value="upload" <?PHP  if($ref_download_option!='format') echo "checked" ?>/> Upload </label>
             <label> <input name="download_option" type="radio" onclick="callImportOption()" value="format" <?PHP  if($ref_download_option=='format') echo "checked" ?> /> Download format </label> 
              </div>
          </div>
          <div class="form-group i_upload">
              <label for="course_name" class="control-label col-sm-1">Upload  </label>
              <div class="col-sm-3"> 
              <input name="db_file" type="file"  class="form-control" />
              </div>
          </div>

          <div class="form-group i_upload"> 
              <div class="col-sm-offset-1 col-sm-3"> 
              <input type="submit" name="Submit" value="Upload" class="btn btn-danger btn-lg" />
              <input type="hidden" name="form_reset" value="<?PHP  echo date('His').rand(0000,1111);?>" />
              </div>
          </div>


          <div class="form-group i_format"> 
              <div class="col-sm-offset-1 col-sm-3"> 
              <input type="submit" name="Submit" value="Go" class="btn btn-danger btn-lg" /> 
              </div>

              <div class="col-sm-3"> 
              <?PHP  if($save_file_name) echo "<a href='$save_file_name' target='_blank'>Click to download</a>";  ?>
              </div>

          </div>





        
 
                                  </form>
                              </div>
						  <?PHP    echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span> 
  <?PHP    echo $basic_js_details_array['basic']; ?>
  <script>
        function callImportOption() {
            var iopt = $("input[name='download_option']:checked").val();
            if (iopt == 'upload') {
                $(".i_format").css("display", "none");
                $(".i_upload").css("display", "block");
            } else if (iopt == 'format') {
                $(".i_format").css("display", "block");
                $(".i_upload").css("display", "none");
            }
        }
 </script>
  </body>
</html>
