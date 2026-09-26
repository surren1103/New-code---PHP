<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
include("files/certificate/barcode.inc.php");
$final_status=array();
$final_status[0]=0;
$final_status[1]=0;
$final_status[2]='';
if($_SERVER['REQUEST_METHOD']=='POST')
{
  $flag=$_REQUEST['flag'];
  if($flag==1)
  {
  $att_status=$_POST['att_status'];
  $add_type=$_POST['add_type'];
  $relation_type=$_POST['relation_type'];
  $l_comments=$_POST['l_comments'];
  $rid=$_POST['rid'];
  $att_status=addslashes($att_status);
  $l_comments=addslashes($l_comments);
  $rid=addslashes($rid);

  $row_request= mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT generated_date FROM certificate_receipt_tb WHERE del=1 AND id='".$rid."'"));
  $approve_date_ref=$row_request['generated_date'];
  if($approve_date_ref && $approve_date_ref!='0000-00-00')
  $generated_date=$approve_date_ref;
  else
  $generated_date=date('Y-m-d');
  
  $subjects = [
                "Anatomy" => "Anatomy",
                "Phy_Bio_chemistry" => "Physiology & Bio-chemistry",
                "Histology" => "Histology",
                "Patho_Microbiology" => "Pathology & Microbiology",
                "Pharmacology" => "Pharmacology",
                "Dental_Materials" => "Dental Materials",
                "Pre_clinical_Endo" => "Pre-clinical Endo",
                "Pre_clinical_Prostho" => "Pre-clinical Prostho",
                "General_Medicine" => "General Medicine",
                "General_Surgery" => "General Surgery",
                "Oral_Pathology" => "Oral Pathology",
                "OMR" => "OMR",
                "Pedo" => "Pedo",
                "Ortho" => "Ortho",
                "Perio" => "Perio",
                "Prostho" => "Prostho",
                "Endo" => "Endo",
                "OMFS" => "OMFS",
                "PHD" => "PHD"
            ];
    
    // $attempt_cert_str='';
    // foreach($subjects as $skey=>$sval)
    // {
    //     $s_attempt=$_POST["'.$skey.'_attempt"];
    //     $s_passing=$_POST["'.$skey.'_month"]." ".$_POST["'.$skey.'_year"];
    //   $attempt_cert_str.=" '.$skey.'_attempts='.$s_attempt.','.$skey.'passing='.$s_passing.'," ;
    // }
    
    // if($attempt_cert_str)
    // {
    //     $attempt_cert_str=','.substr($attempt_cert_str,0,-1);
    // }
    
    $attempt_cert_str = '';

    foreach ($subjects as $skey => $sval) {
        // $s_attempt = $_POST[$skey . '_attempt'];
        // $s_passing = $_POST[$skey . '_month'] . " " . $_POST[$skey . '_year'];
        
    //     $s_attempt = $_POST[$skey . '_attempt'] ?? '';
    // $s_passing = ($_POST[$skey . '_month'] ?? '') . " " . ($_POST[$skey . '_year'] ?? '');
    
    $s_attempt = isset($_POST[$skey . '_attempt']) ? $_POST[$skey . '_attempt'] : '';

// 2. Safe extraction of month and year
$temp_month = isset($_POST[$skey . '_month']) ? $_POST[$skey . '_month'] : '';
$temp_year  = isset($_POST[$skey . '_year'])  ? $_POST[$skey . '_year']  : '';

// 3. Concatenate them together
$s_passing = trim($temp_month . " " . $temp_year);

        $s_attempt_name=$skey . '_attempts=';
        $s_passing_name=$skey . '_passing=';
    // Correct string concatenation
    // $attempt_cert_str .= $s_attempt_name."' . $s_attempt . ',"  . $s_passing_name"'.  $s_passing . ', ";
    $attempt_cert_str .= $s_attempt_name . '"' . $s_attempt . '", ' . $s_passing_name . '"' . $s_passing . '", ';

    }
    
    
    // $attempt_cert_str = rtrim($attempt_cert_str, ',');
    
    if($attempt_cert_str)
    {
        $attempt_cert_str=','.substr($attempt_cert_str,0,-1);
    }
    // $attempt_cert_str=stripslashes($attempt_cert_str);
    // $final_status[0]=1;
    // $final_status[1]=1;
    // $final_status[2]=$attempt_cert_str;
    // echo json_encode($final_status);
    
    $train_from_date = !empty($_POST['train_from_date']) ? date('Y-m-d', strtotime($_POST['train_from_date'])) : '';
$train_to_date = !empty($_POST['train_to_date']) ? date('Y-m-d', strtotime($_POST['train_to_date'])) : '';
$leave_from_date = !empty($_POST['leave_from_date']) ? date('Y-m-d', strtotime($_POST['leave_from_date'])) : '';


$leave_to_date = !empty($_POST['leave_to_date']) ? date('Y-m-d', strtotime($_POST['leave_to_date'])) : '';

$transfered=$_POST['transfered'];
$transfer_from=$_POST['transfer_from'];
$transfer_year=$_POST['transfer_year'];

if($transfered!=1)
{
  $transfer_from='';
$transfer_year='';  
}



  if($rid && is_numeric($rid)){
  $sql_query='UPDATE certificate_receipt_tb  SET
    generated_date="'.$generated_date.'",
    comments= "'.$l_comments.'",
  	address_type= "'.$add_type.'",
	relation_type= "'.$relation_type.'",
  	status= "'.$att_status.'",
  	updated_dt= "'.$a_user_dt.'",
  	updated_ip= "'.$a_user_ip.'",
  	updated_by= "'.$a_username.'",
  	Anatomy_attempts = "'.$_POST['Anatomy_attempts'].'",
    Phy_Bio_chemistry_attempts = "'.$_POST['Phy_Bio_chemistry_attempts'].'",
    Histology_attempts = "'.$_POST['Histology_attempts'].'",
    Patho_Microbiology_attempts = "'.$_POST['Patho_Microbiology_attempts'].'",
    Pharmacology_attempts = "'.$_POST['Pharmacology_attempts'].'",
    Dental_Materials_attempts = "'.$_POST['Dental_Materials_attempts'].'",
    Pre_clinical_Endo_attempts = "'.$_POST['Pre_clinical_Endo_attempts'].'",
    Pre_clinical_Prostho_attempts = "'.$_POST['Pre_clinical_Prostho_attempts'].'",
    General_Medicine_attempts = "'.$_POST['General_Medicine_attempts'].'",
    General_Surgery_attempts = "'.$_POST['General_Surgery_attempts'].'",
    Oral_Pathology_attempts = "'.$_POST['Oral_Pathology_attempts'].'",
    OMR_attempts = "'.$_POST['OMR_attempts'].'",
    Pedo_attempts = "'.$_POST['Pedo_attempts'].'",
    Ortho_attempts = "'.$_POST['Ortho_attempts'].'",
    Perio_attempts = "'.$_POST['Perio_attempts'].'",
    Prostho_attempts = "'.$_POST['Prostho_attempts'].'",
    Endo_attempts = "'.$_POST['Endo_attempts'].'",
    DMFS_attempts = "'.$_POST['OMFS_attempts'].'",
    PHD_attempts = "'.$_POST['PHD_attempts'].'",
    Anatomy_passing = "'.$_POST['Anatomy_month'].",".$_POST['Anatomy_year'].'",
Phy_Bio_chemistry_passing = "'.$_POST['Phy_Bio_chemistry_month'].",".$_POST['Phy_Bio_chemistry_year'].'",
Histology_passing = "'.$_POST['Histology_month'].",".$_POST['Histology_year'].'",
Patho_Microbiology_passing = "'.$_POST['Patho_Microbiology_month'].",".$_POST['Patho_Microbiology_year'].'",
Pharmacology_passing = "'.$_POST['Pharmacology_month'].",".$_POST['Pharmacology_year'].'",
Dental_Materials_passing = "'.$_POST['Dental_Materials_month'].",".$_POST['Dental_Materials_year'].'",
Pre_clinical_Endo_passing = "'.$_POST['Pre_clinical_Endo_month'].",".$_POST['Pre_clinical_Endo_year'].'",
Pre_clinical_Prostho_passing = "'.$_POST['Pre_clinical_Prostho_month'].",".$_POST['Pre_clinical_Prostho_year'].'",
General_Medicine_passing = "'.$_POST['General_Medicine_month'].",".$_POST['General_Medicine_year'].'",
General_Surgery_passing = "'.$_POST['General_Surgery_month'].",".$_POST['General_Surgery_year'].'",
Oral_Pathology_passing = "'.$_POST['Oral_Pathology_month'].",".$_POST['Oral_Pathology_year'].'",
OMR_passing = "'.$_POST['OMR_month'].",".$_POST['OMR_year'].'",
Pedo_passing = "'.$_POST['Pedo_month'].",".$_POST['Pedo_year'].'",
Ortho_passing = "'.$_POST['Ortho_month'].",".$_POST['Ortho_year'].'",
Perio_passing = "'.$_POST['Perio_month'].",".$_POST['Perio_year'].'",
Prostho_passing = "'.$_POST['Prostho_month'].",".$_POST['Prostho_year'].'",
Endo_passing = "'.$_POST['Endo_month'].",".$_POST['Endo_year'].'",
DMFS_passing = "'.$_POST['OMFS_month'].",".$_POST['OMFS_year'].'",
PHD_passing = "'.$_POST['PHD_month'].",".$_POST['PHD_year'].'",
year_of_completion="'.$_POST['yoc'].'",
exam_month="'.$_POST['exam_month'].'",
exam_year="'.$_POST['exam_year'].'",
train_from_date="'.$train_from_date.'",
train_to_date="'.$train_to_date.'",
leave_from_date="'.$leave_from_date.'",
leave_to_date="'.$leave_to_date.'",
leave_days="'.$_POST['leave_days'].'",
conduct_char="'.$_POST['character'].'",
transfered="'.$transfered.'",
transfer_from="'.$transfer_from.'",
transfer_year="'.$transfer_year.'",
mds1_attempts="'.$_POST['mds_sub1_attempts'].'",
mds2_attempts="'.$_POST['mds_sub2_attempts'].'",
mds3_attempts="'.$_POST['mds_sub3_attempts'].'",
mds_part1_attempts="'.$_POST['mds_part1_attempts'].'",
mds1_passing = "'.$_POST['mds_sub1_month'].",".$_POST['mds_sub1_year'].'",
mds2_passing = "'.$_POST['mds_sub2_month'].",".$_POST['mds_sub2_year'].'",
mds3_passing = "'.$_POST['mds_sub3_month'].",".$_POST['mds_sub3_year'].'",
mds_part1_passing = "'.$_POST['mds_part1_month'].",".$_POST['mds_part1_year'].'"

  	
  	
  	where id = "'.$rid.'"';
  	
//   	var_dump($sql_query);
  $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_query);
  }
  if($result)
  {
  if($att_status==1)
  {
    $final_status[1]=1;
    $final_status[2]=getPrintContent($rid);
  }
  $final_status[0]=1;
  $log_object=array($url_ref, 'Update', 'Successful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  else
  {
  $log_object=array($url_ref,'Update', 'Unsuccessful', $rid.' - '.$att_status, $a_user_dt, $a_user_ip, $a_user_os, $a_username);
  insert_log($log_object);
  }
  }
}

echo json_encode($final_status);


function getPrintContent($req_id)
{
  $final_content='';
  $row_request= mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM certificate_receipt_tb WHERE del=1 AND id='".$req_id."'"));
  $application_no=$row_request['application_no'];
  $student_id=$row_request['student_id'];
  $application_date=$row_request['application_date'];
  $apply_for=$row_request['apply_for'];
  $certificate_content=$row_request['certificate_content'];
  $generated_date=$row_request['generated_date'];
  $address_type=$row_request['address_type'];
  $relation_type=$row_request['relation_type'];
  $apply_reason_temp=$row_request['apply_reason'];
  $apply_comments=$row_request['comments'];
  $Anatomy_attempts = $row_request['Anatomy_attempts'];
                $Phy_Bio_chemistry_attempts = $row_request['Phy_Bio_chemistry_attempts'];
                $Histology_attempts = $row_request['Histology_attempts'];
                $Patho_Microbiology_attempts = $row_request['Patho_Microbiology_attempts'];
                $Pharmacology_attempts = $row_request['Pharmacology_attempts'];
                $Dental_Materials_attempts = $row_request['Dental_Materials_attempts'];
                $Pre_clinical_Endo_attempts = $row_request['Pre_clinical_Endo_attempts'];
                $Pre_clinical_Prostho_attempts = $row_request['Pre_clinical_Prostho_attempts'];
                $General_Medicine_attempts = $row_request['General_Medicine_attempts'];
                $General_Surgery_attempts = $row_request['General_Surgery_attempts'];
                $Oral_Pathology_attempts = $row_request['Oral_Pathology_attempts'];
                $OMR_attempts = $row_request['OMR_attempts'];
                $Pedo_attempts = $row_request['Pedo_attempts'];
                $Ortho_attempts = $row_request['Ortho_attempts'];
                $Perio_attempts = $row_request['Perio_attempts'];
                $Prostho_attempts = $row_request['Prostho_attempts'];
                $Endo_attempts = $row_request['Endo_attempts'];
                $DMFS_attempts = $row_request['DMFS_attempts'];
                $PHD_attempts = $row_request['PHD_attempts'];
                
                $Anatomy_passing = explode(",", $row_request['Anatomy_passing']);
                $Phy_Bio_chemistry_passing = explode(",", $row_request['Phy_Bio_chemistry_passing']);
                $Histology_passing = explode(",", $row_request['Histology_passing']);
                $Patho_Microbiology_passing = explode(",", $row_request['Patho_Microbiology_passing']);
                $Pharmacology_passing = explode(",", $row_request['Pharmacology_passing']);
                $Dental_Materials_passing = explode(",", $row_request['Dental_Materials_passing']);
                $Pre_clinical_Endo_passing = explode(",", $row_request['Pre_clinical_Endo_passing']);
                $Pre_clinical_Prostho_passing = explode(",", $row_request['Pre_clinical_Prostho_passing']);
                $General_Medicine_passing = explode(",", $row_request['General_Medicine_passing']);
                $General_Surgery_passing = explode(",", $row_request['General_Surgery_passing']);
                $Oral_Pathology_passing = explode(",", $row_request['Oral_Pathology_passing']);
                $OMR_passing = explode(",", $row_request['OMR_passing']);
                $Pedo_passing = explode(",", $row_request['Pedo_passing']);
                $Ortho_passing = explode(",", $row_request['Ortho_passing']);
                $Perio_passing = explode(",", $row_request['Perio_passing']);
                $Prostho_passing = explode(",", $row_request['Prostho_passing']);
                $Endo_passing = explode(",", $row_request['Endo_passing']);
                $DMFS_passing = explode(",", $row_request['DMFS_passing']);
                $PHD_passing = explode(",", $row_request['PHD_passing']);
                $year_of_completion=$row_request['year_of_completion'];
                $emonth_val=$row_request['exam_month'];
                $eyear_val=$row_request['exam_year'];
                $train_from_date=$row_request['train_from_date'];
                $train_to_date=$row_request['train_to_date'];
                $leave_from_date=$row_request['leave_from_date'];
                $leave_to_date=$row_request['leave_to_date'];
                $character=$row_request['conduct_char'];
                $leave_days=$row_request['leave_days'];
                
                $transfered=$row_request['transfered'];
                $transfer_from=$row_request['transfer_from'];
                $transfer_year=$row_request['transfer_year'];
                
                $mds1_attempts=$row_request['mds1_attempts'];
                $mds2_attempts=$row_request['mds2_attempts'];
                $mds3_attempts=$row_request['mds3_attempts'];
                
                $mds_part1_attempts=$row_request['mds_part1_attempts'];
                
                $mds1_passing=explode(",", $row_request['mds1_passing']);
                $mds2_passing=explode(",", $row_request['mds2_passing']);
                $mds3_passing=explode(",", $row_request['mds3_passing']);
                
                $mds_part1_passing=explode(",",$row_request['mds_part1_passing']);
                
  $certificate_content=trim(strip_tags($certificate_content));
  
  if($address_type==2)
  $addrs_type_str=' A.c_door_no, A.c_street, A.c_post, A.c_taluk, A.c_district, A.c_state, A.c_pincode, ';
  else
  $addrs_type_str=' A.door_no, A.street, A.post, A.taluk, A.district, A.state, A.pincode, ';


/*$photo_str=explode(",", $apply_reason_temp);
	   for($i=0;$i<=sizeof($photo_str);$i++)
	             {
				 if($photo_str[$i]!="")
				 {
	                $sql_pc='SELECT id, category_name   FROM  master_setup WHERE del=1 AND id="'.$photo_str[$i].'" ORDER BY category_order ASC'; 
					$result_pc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_pc);
                    while(($rows_pc=mysqli_fetch_array($result_pc))!=false)
	                  {
		          	 $cat_id=$rows_pc[0];
			         $cat_name.=$rows_pc[1].',';
			           }
					   $photocopy_name=" | ".$cat_name;
			       
				   }//if
			       }//for*/

  $b_data="CR".$application_no;
  $bar= new BARCODE();
  	if($bar==false)
  	{
  		die($bar->error());
  	}
  	$barnumber=$b_data;  // Data
  	$encode='CODE128';
  	$bar->setSymblogy($encode);
  	$bar->setHeight(30);  // Height
  	$bar->setScale(1);    // Scale
  	$bar->setHexColor('#230000','#FFFFFF');  // Font Color && Bg Color
  	$return = $bar->genBarCode($barnumber,'png',$b_data); //file_type, File Name
  	if($return==false)
  $barcode_image="<img src='files/certificate/images/$b_data.png' alt='Barcode'   />";

  if($certificate_content=='' || $certificate_content)
  {
    $sql_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.register_no, A.student_name, A.student_initial, A.student_title, A.student_gender, A.course_id,  A.academic_year, A.father_name,  $addrs_type_str  A.admission_source, B.degree_name, B.department_name, B.course_name, A.father_title, A.uregister_no, A.id, A.scholar_ship, A.caste_scholar_ship, A.first_graduate,A.mother_title,A.mother_name,A.guardian_name,A.id,A.admission_date FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id = B.id WHERE A.del=1 AND A.id='$student_id' AND B.del=1");
    $row_search=mysqli_fetch_array($sql_search);
    $register_no=$row_search[0];
    $student_name=$row_search[1];
    $student_initial=$row_search[2];
    $student_title=$row_search[3];
    $student_gender=$row_search[4];
    $course_id=$row_search[5];
    $admission_year=$row_search[6];
    $father_name=$row_search[7];
    $c_door_no=$row_search[8];
    $c_street=$row_search[9];
    $c_post=$row_search[10];
    $c_taluk=$row_search[11];
    $c_district=$row_search[12];
    $c_state=$row_search[13];
    $c_pincode=$row_search[14];
    $admission_source=$row_search[15];
    $degree_name=$row_search[16];
    $department_name=$row_search[17];
    $course_name=$row_search[18];
    $father_title=$row_search[19];
    $uregister_no=$row_search[20];
    $ustudent_id=$row_search[21];
	$scholar_ship=$row_search[22];
	$caste_scholar_ship=($row_search[24]==1?'firstgraduate':$row_search[23]);
	$mother_title=$row_search[25];
	$mother_name=$row_search[26];
	$guardian_name=$row_search[27];
	$std_id=$row_search[28];
	$admission_date=$row_search[29];
	if($admission_date!="0000-00-00")
	{
	   $admission_date=date('Y',strtotime($admission_date)); 
	}
     $uregister_no1=$uregister_no;
     
      if($uregister_no!='')
      $uregister_no='(Reg.No.: '.$uregister_no.')';
      else
      $uregister_no='(Roll.No.: '.$register_no.')';
       
      
    if($course_name=='U.G') $department_name=''; 
	
	$scholarship_details=array($admission_source, $scholar_ship, $caste_scholar_ship);
    
   

    /////////////////////////////Set Certificate Request Format////////////////////////////
    if(substr(trim($c_door_no),-1)==',') $c_door_no=substr(trim($c_door_no),0,-1);
    if(substr(trim($c_street),-1)==',') $c_street=substr(trim($c_street),0,-1);
    if(substr(trim($c_post),-1)==',') $c_post=substr(trim($c_post),0,-1);
    if(substr(trim($c_taluk),-1)==',') $c_taluk=substr(trim($c_taluk),0,-1);
    if(substr(trim($c_district),-1)==',') $c_district=substr(trim($c_district),0,-1);
    if(substr(trim($c_state),-1)==',') $c_state=substr(trim($c_state),0,-1);
    if(substr(trim($c_pincode),-1)==',') $c_pincode=substr(trim($c_pincode),0,-1);

    $caddress='';
    $schar_remove=array('-',',','.','--');
    if(trim($c_door_no) && in_array(trim($c_door_no),$schar_remove)==false) $caddress.=trim($c_door_no).', ';
    if(trim($c_street) && in_array(trim($c_street),$schar_remove)==false)  $caddress.=trim($c_street).', ';
    if(trim($c_post) && in_array(trim($c_post),$schar_remove)==false) $caddress.=($caddress?'<br>':'').trim($c_post).', ';
    if(trim($c_taluk) && in_array(trim($c_taluk),$schar_remove)==false) $caddress.=($caddress && trim($c_post)==''?'<br>':'').trim($c_taluk).', ';
    if(trim($c_district) && in_array(trim($c_district),$schar_remove)==false) $caddress.=($caddress?'<br>':'').trim($c_district).', ';
    if(trim($c_state) && in_array(trim($c_state),$schar_remove)==false) $caddress.=($caddress && trim($c_district)==''?'<br>':'').trim($c_state).', ';
    if(trim($c_pincode) && in_array(trim($c_pincode),$schar_remove)==false) $caddress.=trim($c_pincode).', ';
    if($caddress)
    $caddress=substr($caddress,0,-2).'.';
    if(strtolower($student_gender)=='female')
    {
    $f_relation='D/o';
    $f_gstr='her';
    $f_gstr1='she';
    $f_gstr2='Ladies';
    $f_gstr3='She';
    }
    else if(strtolower($student_gender)=='male')
    {
    $f_relation='S/o';
    $f_gstr='his';
    $f_gstr1='he';
    $f_gstr2='Gents';
    $f_gstr3='He';
    
    }
    else
    {
    $f_relation='D/o (or) S/o';
    $f_gstr='his/her';
    $f_gstr1='he/she';
    }

    if($student_title)$student_title.='. ';
    $student_name=trim(addslashes($student_title.' '.strtoupper(strtolower($student_name.' '.$student_initial))));
	
	
    if($father_title)$father_title.='. ';
    $father_name=trim(addslashes($father_title.' '.strtoupper(strtolower($father_name))));
	if($mother_title)$mother_title.='. ';
    $mother_name=trim(addslashes($mother_title.' '.strtoupper(strtolower($mother_name))));
	
	if($relation_type==0) 
    $relation_type_str=$father_name;
	else if($relation_type==1)
    $relation_type_str= $mother_name;     
	else
    $relation_type_str=$guardian_name;
	
    $department_name1=$department_name;
    if(trim($department_name))
    $department_name=' - '.$department_name;
    else
    $department_name='';


    $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
    $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
    $row_c_academic=mysqli_fetch_array($result_c_academic);
    $academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
    $academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
    $academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year']; 
    $ac_year=$academic_year_array[$course_name]['regular'];
    $ac_year_string=" AND academic_year='$ac_year' AND academic_batch='regular' ";
    
    $course_years=0;
    if($course_name=='U.G'){
    $ac_year_string=" AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='".$academic_year_array[$course_name]['additional']."' AND academic_batch='additional'))"; 
    $course_years=5;
    } 
    else
    {
        $course_years=2;
    }
    // $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$student_id'   AND course_id='$course_id' $ac_year_string  ORDER BY academic_year DESC, academic_batch DESC");
    $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$student_id'   AND course_id='$course_id'   ORDER BY academic_year DESC, academic_batch DESC"); 
    $row_subc=mysqli_fetch_array($result_subc);
    $r_current_year=$row_subc['current_year'];
    $r_academic_year=$row_subc['academic_year'];
    $r_academic_type=$row_subc['academic_type'];

    $sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1 AND id='$apply_for' ";
    $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
    $row_subc=mysqli_fetch_array($result_subc);
    $r_certificate_name=$row_subc['name'];
    $r_certificate_format=$row_subc['c_format'];
    $r_certificate_details=$row_subc['c_details'];
    
   
     $room_query="SELECT A.room_id, C.block_id, A.room_type FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id='$student_id'  AND (B.to_month>='$generated_date' OR B.to_month='0000-00-00') " ;
     $room_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query);
     $room_rows = mysqli_fetch_array($room_result);
     $room_id = $room_rows[0];
     $block_id = $room_rows[1];
     $r_type = $room_rows[2];
     
    $r_certificate_short=strtoupper(strtolower(substr($r_certificate_name,0,3)));
    
    
if($r_certificate_format=='tc')
{
}
else {
  $cn_tmp=strtolower(str_replace(' ','',$r_certificate_name));
  if($address_type>0)
  $bonafide_address_string='<span class="content1">'.ucwords($f_gstr).' residential address as per our records is given below.</span>
  <span class="content1"><strong>Residential address of '.$student_name.' :</strong> <br>'.$caddress.'</span>';
  else
  $bonafide_address_string='';
   
  if($r_certificate_details=='')
  $bonafide_purpose_string='This Bonafide Certificate is being issued at '.$f_gstr.' request for the purpose of '.$r_certificate_name.'.';
   else
///////////////////    $bonafide_purpose_string='<strong style="white-space:nowrap;">Covid-19 Pandemic Lockdown from 24.03.2020 to 25.09.2020.</strong>';
  $bonafide_purpose_string='This Bonafide Certificate is being issued at '.$f_gstr.' '.$r_certificate_details.'.';
  
if($r_certificate_format=='generalbonafide')
  $bonafide_purpose_string='This Bonafide Certificate is being issued at '.$f_gstr.' '.stripslashes($apply_comments);
    
  /////////////////////////Hostller Bonafide///////////////////////////////
   $hosteller_string='';
   $from_address_string="";
   $student_copy_string="Copy to:<br>
   1.Student file.";
   if($r_certificate_format=='bankloanfgra')
   {
        $bonafide_purpose_string='';
        $hosteller_string=' '.ucwords($f_gstr1).' '.$r_certificate_details.'.'; 
   }
   else if($r_certificate_format=='bankloantuition'){
       
        $hosteller_string=' This Bonafide Certificate is being issued at '.$f_gstr.' request to facilitate availing of Bank Loan.';
       $bonafide_address_string=' 
       </td></tr>
       <tr><td class="content" height="105" valign="top" >
       <strong style="font-size: 20px; border-bottom:double 3px #666; padding-top:5px;">SCHEDULE OF FEES: '.strtoupper(strtolower($degree_name)).' DEGREE COURSE (YEARLY PAYMENT)</strong>
       <br>'.getcoursefee($course_id, $course_name, $admission_year, $scholarship_details, $r_current_year, $room_id, $r_academic_type,$std_id, 'tuition').'
       </td></tr>
       <tr><td class="content" height="105" valign="top" ><br>
      <span class="content1"> <strong>Mode of payment:</strong><br>
       The payment shall be made through a Demand Draft(DD) favouring <strong>Adhiparasakthi Dental College and Hospital</strong>, payable at <strong>Melmaruvathur</strong>. For DD drawn at places other than Melmaruvathur, an additional amount of <strong>Rs.500/-</strong> should be included towards collection charges.</span>';
  $bonafide_purpose_string='';
      $from_address_string='<tr>
      <td width="50%" align="left" colspan="2"><p class="from_address"><strong>'.$student_name.'</br>'.$f_relation.' '.stripslashes($relation_type_str).'</strong></br>'.strtoupper(strtolower($caddress)).'</p></td>
     </tr>'; 

   } 
   else if($r_certificate_format=='bankloan'){
        $hosteller_string=' This Bonafide Certificate is being issued at '.$f_gstr.' request to facilitate availing of Bank Loan.';
       $bonafide_address_string=' 
       </td></tr>
       <tr><td class="content" height="105" valign="top" >
       <strong style="font-size: 20px; border-bottom:double 3px #666; padding-top:5px;">SCHEDULE OF FEES: '.strtoupper(strtolower($degree_name)).' DEGREE COURSE (YEARLY PAYMENT)</strong>
       <br>'.getcoursefee($course_id, $course_name, $admission_year, $scholarship_details, $r_current_year, $room_id, $r_academic_type,$std_id, '').'
       </td></tr>
       <tr><td class="content" height="105" valign="top" >'.($room_id?'<small>Note: Hostel Fees* Approximate Fees</small>':'').'<br>
      <span class="content1"> <strong>Mode of payment:</strong><br>
       The payment shall be made through a Demand Draft(DD) favouring <strong>Adhiparasakthi Dental College and Hospital</strong>, payable at <strong>Melmaruvathur</strong>. For DD drawn at places other than Melmaruvathur, an additional amount of <strong>Rs.500/-</strong> should be included towards collection charges.</span>';
  $bonafide_purpose_string='';
      $from_address_string='<tr>
      <td width="50%" align="left" colspan="2"><p class="from_address"><strong>'.$student_name.'</br>'.$f_relation.' '.stripslashes($relation_type_str).'</strong></br>'.strtoupper(strtolower($caddress)).'</p></td>
     </tr>'; 

   } 
   else if($r_certificate_format=='bankloanhostel'){
        $hosteller_string=' This Bonafide Certificate is being issued at '.$f_gstr.' request to facilitate availing of Bank Loan.';
       $bonafide_address_string=' 
       </td></tr>
       <tr><td class="content" height="105" valign="top" >
       <strong style="font-size: 20px; border-bottom:double 3px #666; padding-top:5px;">SCHEDULE OF FEES: '.strtoupper(strtolower($degree_name)).' DEGREE COURSE (YEARLY PAYMENT)</strong>
       <br>'.getcoursefee($course_id, $course_name, $admission_year, $scholarship_details, $r_current_year, $room_id, $r_academic_type,$std_id, 'hostel').'
       </td></tr>
       <tr><td class="content" height="105" valign="top" ><small>Note: Hostel Fees* Approximate Fees</small><br>
      <span class="content1"> <strong>Mode of payment:</strong><br>
       The payment shall be made through a Demand Draft(DD) favouring <strong>Adhiparasakthi Dental College and Hospital</strong>, payable at <strong>Melmaruvathur</strong>. For DD drawn at places other than Melmaruvathur, an additional amount of <strong>Rs.500/-</strong> should be included towards collection charges.</span>';
  $bonafide_purpose_string='';
      $from_address_string='<tr>
      <td width="50%" align="left" colspan="2"><p class="from_address"><strong>'.$student_name.'</br>'.$f_relation.' '.stripslashes($relation_type_str).'</strong></br>'.strtoupper(strtolower($caddress)).'</p></td>
     </tr>'; 

   } 
   else if($r_certificate_format=='it'){
        
     

 
	$rtypes_srch='';
	  
	if($scholar_ship==1 && $caste_scholar_ship)
	{ 
		$rtypes_srch.=" AND (A.fee_caste='' OR 
		(A.fee_include!='except' AND ( A.fee_caste='".$caste_scholar_ship."' OR  A.fee_caste LIKE '".$caste_scholar_ship.",%' OR  A.fee_caste LIKE '%,".$caste_scholar_ship."' OR A.fee_caste LIKE '%,".$caste_scholar_ship.",%' ) )  OR 
		(A.fee_include='except' AND  A.fee_caste!='".$caste_scholar_ship."' AND  A.fee_caste NOT LIKE '".$caste_scholar_ship.",%' AND  A.fee_caste NOT LIKE '%,".$caste_scholar_ship."' AND A.fee_caste NOT LIKE '%,".$caste_scholar_ship.",%'   ) 
		)";
	}
	else
	{ 
		$rtypes_srch.=" AND (A.fee_caste='' OR (A.fee_include='except' AND A.fee_caste!='' ) )";
	}  
	
		$rtypes_srch.=" AND ( A.academic_type='".$r_academic_type."' OR  A.academic_type LIKE '".$r_academic_type.",%' OR  A.academic_type LIKE '%,".$r_academic_type."' OR A.academic_type LIKE '%,".$r_academic_type.",%' ) ";
		
		
		if($r_type=='55'){
$room_fee_string=" AND (A.fee_name NOT IN ('8','24','25'))"; }
else if($r_type=='56'){
$room_fee_string=" AND (A.fee_name NOT IN ('23','24','25'))"; }
else if($r_type=='57'){
$room_fee_string=" AND (A.fee_name NOT IN ('8','24','23'))"; }
else if($r_type=='58'){
$room_fee_string=" AND (A.fee_name NOT IN ('8','23','25'))"; }
		
	//////////////////////Get Fee List////////////////////////////////////
	$sql_fee="SELECT  A.id, A.fee_amount,  B.fee_name,  A.fee_name  from fee_name_master AS A INNER JOIN fee_label_master AS B ON A.fee_name=B.id  WHERE A.del=1 AND A.course_id='$course_id'  AND A.admission_year='$admission_year'  AND (A.fee_for='$admission_source' OR A.fee_for='') AND A.class_year='$r_current_year' AND A.fee_amount>0 $rtypes_srch AND B.del=1 AND (B.fee_name LIKE 'Tution%' OR B.fee_name LIKE 'Tuition%') $room_fee_string";	 
    $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
    $rows_fee=mysqli_fetch_array($result_fee);
    $a_fee_name=$rows_fee[0];
    $a_fee_amount=$rows_fee[1]+0;
    $a_fee_name=$rows_fee[2];
    $a_fee_name_id=$rows_fee[3];
    
    
    $it_tution_fee_amount=$a_fee_amount?$a_fee_amount:0;
    
    $paid_amount=0;
    if($r_current_year==1 && $r_academic_type='regular') {
        $sql_fee_check1=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT s_amount FROM student_fee_dme WHERE del=1 AND course_id='$course_id' AND academic_year='$r_academic_year' AND academic_batch='$r_academic_type' AND current_year='$r_current_year' AND s_id='$student_id' ")); 
        $paid_amount+=$sql_fee_check1[0];
    }
    
    
    $sql_fee_check=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT SUM(fee_amount) FROM student_fee WHERE register_no='$register_no' AND course_id='$course_id' AND admission_year='$admission_year'  AND academic_year='$r_academic_year' AND class_year='$r_current_year' AND fee_name='$a_fee_name_id' AND  del=1"));
    $paid_amount+=$sql_fee_check[0];
    
    if($paid_amount==0)//if($a_fee_amount>$paid_amount) request from prabhu. Display full amount if student pay partial amount  
    $a_fee_amount=0;
    
    
    $hosteller_string= ' We have received <strong>Rs.'.get_money_indian_format($a_fee_amount).'/-</strong> ('.convertNumberToWords($a_fee_amount).') as Tuition fee. 
    This certificates is issued to enable <strong>'.stripslashes($relation_type_str).'</strong> to claim permissible deduction under <strong>Income Tax Act 1961</strong>.'; 
    $bonafide_purpose_string='';
   }
   else if($r_certificate_format=='bonafidehosteller'){


     

 
       $hosteller_string=''.ucwords($f_gstr1).' is staying in Block '.$block_id.', Room No. '.$room_id.', Adhiparasakthi '.$f_gstr2.' Hostel, Melmaruvathur 603 319.';  
     
 }
 
 
 $curyear=convertTYear($r_current_year, $course_name);
 
 ////////////  $bonafide_body_text='This is to certify that <strong style="white-space:nowrap;">'.$student_name.'</strong>  '.$uregister_no.' was a student of this Institution from 2015 - 2019 and that '.$f_gstr1.' has successfully completed the B.D.S. Course after having passed the Final B.D.S. Examination conducted by <strong>The Tamilnadu Dr.M.G.R. Medical University</strong> in <strong style="white-space:nowrap;">Aug-2019</strong>. '.ucwords($f_gstr1).' has completed the Compulsory Rotatory Internship (CRI) Program of twelve months from <strong>16.09.2019 to 23.03.2020 and 26.09.2020 to 20.03.2021</strong>.<br/>  '.ucwords($f_gstr).' conduct during this period is __________.';
 
 $select_academic=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT academic_year FROM `student_academic_tb` WHERE register_no='$register_no' AND del=1 order by academic_year desc limit 1 "));
 $select_academic_year=$select_academic[0];
 
 $it_tution_fee_sel=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT SUM(fee_amount) FROM student_fee WHERE register_no='$register_no' AND course_id='$course_id'   AND academic_year='$select_academic_year'  AND fee_name=1 AND  del=1"));
 $it_tution_fee=$it_tution_fee_sel[0];
 
 	$sql_fee="SELECT  A.id, A.fee_amount,  B.fee_name,  A.fee_name  from fee_name_master AS A INNER JOIN fee_label_master AS B ON A.fee_name=B.id  WHERE A.del=1 AND A.course_id='$course_id'  AND A.admission_year='$admission_year'  AND (A.fee_for='$admission_source' OR A.fee_for='') AND A.class_year='$r_current_year' AND A.fee_amount>0 $rtypes_srch AND B.del=1 AND (B.fee_name LIKE 'Tution%' OR B.fee_name LIKE 'Tuition%') $room_fee_string";	 
    $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
    $rows_fee=mysqli_fetch_array($result_fee);
    $a_fee_name=$rows_fee[0];
    $a_fee_amount=$rows_fee[1]+0;
    $a_fee_name=$rows_fee[2];
    $a_fee_name_id=$rows_fee[3];
    
 
 $it_certificate_str='';
 
 if($r_certificate_name=='IT Certificate')
 {
    $it_certificate_str=' We have received <strong>Rs.'.get_money_indian_format($a_fee_amount).'/-</strong> ('.convertNumberToWords($a_fee_amount).') as Tuition fee. This certificate is issued to enable <strong>'.stripslashes($relation_type_str).'</strong> to claim permissible deduction under <strong>Income Tax Act 1961</strong>.';
 }
 
    $bonafide_body_text='This is to certify that <strong style="white-space:nowrap;">'.$student_name.'</strong>  '.$uregister_no.' <strong style="white-space:nowrap;">'.$f_relation.' '.stripslashes($relation_type_str).'</strong> is currently studying in the <strong style="white-space:nowrap;">'.$curyear.' Year</strong> of '.$f_gstr.'  <strong style="white-space:nowrap;">'.$degree_name.$department_name.'</strong> Course in Adhiparasakthi Dental College and Hospital, Melmaruvathur - 603 319, during the academic year '.$r_academic_year.'.'.$it_certificate_str;

if($curyear=='Int.')
{
     $bonafide_body_text='This is to certify that <strong style="white-space:nowrap;">'.$student_name.'</strong>  '.$uregister_no.' <strong style="white-space:nowrap;">'.$f_relation.' '.stripslashes($relation_type_str).'</strong> 
is <strong>undergoing CRI training (Internship)</strong> in Adhiparasakthi Dental College and Hospital, Melmaruvathur - 603 319, during the academic year '.$r_academic_year.'.';

}
 

if($r_certificate_format=='medicalcounsel')
{
$bonafide_body_text='This is to certify that <strong style="white-space:nowrap;">'.$student_name.'</strong>  '.$uregister_no.' <strong style="white-space:nowrap;">'.$f_relation.' '.stripslashes($relation_type_str).'</strong> has joined <strong style="white-space:nowrap;">'.$degree_name.$department_name.'</strong> Course in Adhiparasakthi Dental College and Hospital, Melmaruvathur - 603 319. The following Orginal Certificates are in our Office.';

 $bonafide_address_string=getphotocopyList($ustudent_id).'<br><br>';
	    
 $bonafide_purpose_string=$r_certificate_details.'.';
} 

if($r_certificate_format=='swornaffidavit')
{
$bonafide_body_text='This is to certify that <strong style="white-space:nowrap;">'.$student_name.'</strong>  '.$uregister_no.' <strong style="white-space:nowrap;">'.$f_relation.' '.stripslashes($relation_type_str).'</strong> has joined <strong style="white-space:nowrap;">'.$degree_name.$department_name.'</strong> Course in Adhiparasakthi Dental College and Hospital, Melmaruvathur - 603 319. The following Orginal Certificates are in our Office.';

 $bonafide_address_string=getphotocopyList($ustudent_id).'<br><br>';
	    
 $bonafide_purpose_string=$r_certificate_details.'.';
} 


if($r_certificate_format=='photocopy')
{
$bonafide_body_text=''.$student_name.'</strong> '.$uregister_no;

 $bonafide_address_string=getphotocopyRequest($ustudent_id,$apply_reason_temp).'<br><br>';
	    
 $bonafide_purpose_string=$r_certificate_details.'.';
 
  $final_content='   <div id="total"><table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody>
		<tr><td><span class="bonafide_title_1">Photocopy</span></td></tr>
        <tr>
        <td class="content" height="105" valign="top" ><span class="content1"> '.$bonafide_body_text.$hosteller_string.'</span>
        '.$bonafide_address_string.'
        '.$bonafide_purpose_string.'</td>
        </tr>
        </tbody></table></div>';
 
} 



if($r_certificate_format!='photocopy')
{	   

$final_content='
    <div id="total">
<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
<tbody>
<tr>
<td valign="top">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody>
    <tr>
    <td width="50%" align="left">
    <p class="date_name">Ref: APDC&H/'.$r_certificate_short.'/'.$r_academic_year.'/CR'.$application_no.' </p></td>
    <td width="50%" align="right"><p class="date_name" >Date  &nbsp;: '.date('d M Y',strtotime($generated_date)).' </p></td>
    </tr>
    '.$from_address_string.'
    </tbody></table>
</td>
</tr>
<tr>
<td valign="top">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody>
    <tr>
    <td width="100%" align="center"><p class="bonafide_title"><span style="border-bottom: solid 3px #333; padding: 0px 25px; ">Certificate</span></p> <p class="bonafide_title_1">TO WHOM IT MAY CONCERN</p></td>
    </tr>
    
    </tbody></table>
</td>
</tr>

<tr>
<td style="padding-top:0px;" valign="top">
        <table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody>
        <tr>
        <td class="content" height="105" valign="top" ><span class="content1"> '.$bonafide_body_text.$hosteller_string.'</span>
        '.$bonafide_address_string.'
        '.$bonafide_purpose_string.'</td>
        </tr>
        </tbody></table>
</td>
</tr>
<tr>
<td>
    <table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
    <td width="33.3%" height="90" align="left"  valign="bottom" class="sign_name">'.$student_copy_string.'</td>
    <td width="33.3%"  align="center" valign="bottom">'.$barcode_image.'</td>
    <td width="33.3%" align="center" valign="bottom"><p class="sign_name">Principal</p></td>
    </tr>
    </tbody></table>

</td>
</tr>
<tr>
<td >
</td>
</tr>
</tbody></table>
</div>';
}

if($r_certificate_format=='attemptcertificate')
{
    $Anatomy_passing_month=$Anatomy_passing[0]?substr(date("F", mktime(0, 0, 0, $Anatomy_passing[0], 1)), 0, 3) :""; 
    $Phy_Bio_chemistry_passing_month=$Phy_Bio_chemistry_passing[0]?substr(date("F", mktime(0, 0, 0, $Phy_Bio_chemistry_passing[0], 1)), 0, 3) :"";
    $Histology_passing_month=$Histology_passing[0]?substr(date("F", mktime(0, 0, 0, $Histology_passing[0], 1)), 0, 3) :""; 
    $Patho_Microbiology_passing_month=$Patho_Microbiology_passing[0]?substr(date("F", mktime(0, 0, 0, $Patho_Microbiology_passing[0], 1)), 0, 3) :"";
    $Pharmacology_passing_month=$Pharmacology_passing[0]?substr(date("F", mktime(0, 0, 0, $Pharmacology_passing[0], 1)), 0, 3) :""; 
    $Dental_Materials_passing_month=$Dental_Materials_passing[0]?substr(date("F", mktime(0, 0, 0, $Dental_Materials_passing[0], 1)), 0, 3) :"";
    $Pre_clinical_Endo_passing_month=$Pre_clinical_Endo_passing[0]?substr(date("F", mktime(0, 0, 0, $Pre_clinical_Endo_passing[0], 1)), 0, 3) :""; 
    $Pre_clinical_Prostho_passing_month=$Pre_clinical_Prostho_passing[0]?substr(date("F", mktime(0, 0, 0, $Pre_clinical_Prostho_passing[0], 1)), 0, 3) :"";
    $General_Medicine_passing_month=$General_Medicine_passing[0]?substr(date("F", mktime(0, 0, 0, $General_Medicine_passing[0], 1)), 0, 3) :""; 
    $General_Surgery_passing_month=$General_Surgery_passing[0]?substr(date("F", mktime(0, 0, 0, $General_Surgery_passing[0], 1)), 0, 3) :"";
    
    $Oral_Pathology_passing_month=$Oral_Pathology_passing[0]?substr(date("F", mktime(0, 0, 0, $Oral_Pathology_passing[0], 1)), 0, 3) :""; 
    $OMR_passing_month=$OMR_passing[0]?substr(date("F", mktime(0, 0, 0, $OMR_passing[0], 1)), 0, 3) :"";
    $Pedo_passing_month=$Pedo_passing[0]?substr(date("F", mktime(0, 0, 0, $Pedo_passing[0], 1)), 0, 3) :""; 
    $Ortho_passing_month=$Ortho_passing[0]?substr(date("F", mktime(0, 0, 0, $Ortho_passing[0], 1)), 0, 3) :"";
    $Perio_passing_month=$Perio_passing[0]?substr(date("F", mktime(0, 0, 0, $Perio_passing[0], 1)), 0, 3) :""; 
    $Prostho_passing_month=$Prostho_passing[0]?substr(date("F", mktime(0, 0, 0, $Prostho_passing[0], 1)), 0, 3) :"";
    $Endo_passing_month=$Endo_passing[0]?substr(date("F", mktime(0, 0, 0, $Endo_passing[0], 1)), 0, 3) :""; 
    $DMFS_passing_month=$DMFS_passing[0]?substr(date("F", mktime(0, 0, 0, $DMFS_passing[0], 1)), 0, 3) :"";
    $PHD_passing_month=$PHD_passing[0]?substr(date("F", mktime(0, 0, 0, $PHD_passing[0], 1)), 0, 3) :"";
    
    $academic_batch=$admission_date."-".$year_of_completion;
    
    $row_count= mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM certificate_receipt_tb WHERE del=1 AND apply_for='".$apply_for."'"));
    $row_count=str_pad($row_count, 3, '0', STR_PAD_LEFT);
    $cur_date=date('d.m.Y');
    
    $degree_wise_data='';
    
    if($course_name=='U.G')
    {
        $degree_wise_data='<tr><td colspan="3"><strong>FIRST B.D.S</strong></td></tr>
            <tr><td class="text_leftt">General Anatomy including Embryology and Histology</td><td>'.$Anatomy_attempts.'</td><td>'.$Anatomy_passing_month.' '.$Anatomy_passing[1] .'</td></tr>
            <tr><td class="text_leftt">General Human Physiology and Bio-Chemistry</td><td>'.$Phy_Bio_chemistry_attempts.'</td><td>'.$Phy_Bio_chemistry_passing_month.' '.$Phy_Bio_chemistry_passing[1].'</td></tr>
            <tr><td class="text_leftt">Dental Anatomy, Embryology and Oral Histology</td><td>'.$Histology_attempts.'</td><td>'.$Histology_passing_month.' '.$Histology_passing[1].'</td></tr>

            <tr><td colspan="3"><strong>SECOND B.D.S</strong></td></tr>
            <tr><td class="text_leftt">General Pathology and Microbiology</td><td>'.$Patho_Microbiology_attempts.'</td><td>'.$Patho_Microbiology_passing_month.' '.$Patho_Microbiology_passing[1].'</td></tr>
            <tr><td class="text_leftt">General And Dental Pharmacology And Therapeutics</td><td>'.$Pharmacology_attempts.'</td><td>'.$Pharmacology_passing_month.' '.$Pharmacology_passing[1].'</td></tr>
            <tr><td class="text_leftt">Dental Materials</td><td>'.$Dental_Materials_attempts.'</td><td>'.$Dental_Materials_passing_month.' '.$Dental_Materials_passing[1].'</td></tr>
            <tr><td class="text_leftt">Pre-Clinical in Conservative Dentistry</td><td>'.$Pre_clinical_Endo_attempts.'</td><td>'.$Pre_clinical_Endo_passing_month.' '.$Pre_clinical_Endo_passing[1].'</td></tr>
            <tr><td class="text_leftt">Pre-Clinical in Prosthodontics</td><td>'.$Pre_clinical_Prostho_attempts.'</td><td>'.$Pre_clinical_Prostho_passing_month.' '.$Pre_clinical_Prostho_passing[1].'</td></tr>

            <tr><td colspan="3"><strong>THIRD B.D.S</strong></td></tr>
            <tr><td class="text_leftt">General Medicine</td><td>'.$General_Medicine_attempts.'</td><td>'.$General_Medicine_passing_month.' '.$General_Medicine_passing[1].'</td></tr>
            <tr><td class="text_leftt">General Surgery</td><td>'.$General_Surgery_attempts.'</td><td>'.$General_Surgery_passing_month.' '.$General_Surgery_passing[1].'</td></tr>
            <tr><td class="text_leftt">Oral Pathology & Oral Microbiology</td><td>'.$Oral_Pathology_attempts.'</td><td>'.$Oral_Pathology_passing_month.' '.$Oral_Pathology_passing[1].'</td></tr>

            <tr><td colspan="3"><strong>FINAL B.D.S</strong></td></tr>
            <tr><td class="text_leftt">Oral Medicine & Radiology</td><td>'.$OMR_attempts.'</td><td>'.$OMR_passing_month.' '.$OMR_passing[1].'</td></tr>
            <tr><td class="text_leftt">Paediatric and Preventive Dentistry</td><td>'.$Pedo_attempts.'</td><td>'.$Pedo_passing_month.' '.$Pedo_passing[1].'</td></tr>
            <tr><td class="text_leftt">Orthodontics and Dentofacial Orthopaedics</td><td>'.$Ortho_attempts.'</td><td>'.$Ortho_passing_month.' '.$Ortho_passing[1].'</td></tr>
            <tr><td class="text_leftt">Periodontology</td><td>'.$Perio_attempts.'</td><td>'.$Perio_passing_month.' '.$Perio_passing[1].'</td></tr>
            <tr><td class="text_leftt">Prosthodontics and Crown and Bridge</td><td>'.$Prostho_attempts.'</td><td>'.$Prostho_passing_month.' '.$Prostho_passing[1].'</td></tr>
            <tr><td class="text_leftt">Conservative Dentistry and Endodontics</td><td>'.$Endo_attempts.'</td><td>'.$Endo_passing_month.' '.$Endo_passing[1].'</td></tr>
            <tr><td class="text_leftt">Oral and Maxillofacial Surgery</td><td>'.$DMFS_attempts.'</td><td>'.$DMFS_passing_month.' '.$DMFS_passing[1].'</td></tr>
            <tr><td class="text_leftt">Public Health Dentistry</td><td>'.$PHD_attempts.'</td><td>'.$PHD_passing_month.' '.$PHD_passing[1].'</td></tr>';
    }
    
    $speciality_str='';
     if($course_name=='P.G')
    {
        
        $speciality_str='<div style="width: 100%; overflow: hidden;">
        <span style="display: inline-block;float:left">
        <strong>Speciality:'.$department_name1.'</strong> 
        </span>
        
        </div>';
        
        $mds1_passing_month=$mds1_passing[0]?substr(date("F", mktime(0, 0, 0, $mds1_passing[0], 1)), 0, 3) :"";
        $mds2_passing_month=$mds2_passing[0]?substr(date("F", mktime(0, 0, 0, $mds2_passing[0], 1)), 0, 3) :"";
        $mds3_passing_month=$mds3_passing[0]?substr(date("F", mktime(0, 0, 0, $mds3_passing[0], 1)), 0, 3) :"";
        $mds_part1_passing_moth=$mds_part1_passing[0]?substr(date("F", mktime(0, 0, 0, $mds_part1_passing[0], 1)), 0, 3) :"";
        
        $pg_subjects=[
                
                "Orthodontics and Dentofacial Orthopedics"=>"Orthodontic History, Concepts of Occlusion And Esthetics, Child And Adult Psychology, Etiology And Classification of Maloclusion, Dentofacial Anomalies, Diagnostic Procedures And Treatment Planning in Orthodontics, Practice Management in Orthodontic_Clinical Orthodontics_Descriptive and Analyzing Type Question",
                "Prosthodontics and Crown & Bridge"=>"Removable Prosthodontics And Implant Supported Prosthesis (Implantology), Geriatirc Dentistry And Cranio FacialProsthodontics_Fixed Prosthodontics, Occlusion, TMJ And Esthetics_Descriptive and Analyzing Type Question - Essays",
                "Periodontology"=>"Normal Periodontal Structure, Etiology & Pathogenesis of Periodontal Diseases, Epidemiology as Related to Periodontics_Periodontal Diagnosis, Therapy & Oral Implantology_Descriptive and Analyzing Type Question",
                "Oral & Maxillofacial Surgery"=>"Minor Oral Surgery And Taruma ; Maxillofacial Surgery_Maxillofacial Surgery_Descriptive and Analyzing Type Question",
                "Conservative Dentistry and Endodontics"=>"Conservative Dentistry_Endodontics_Descriptive and Analyzing Type Question",
                "Oral Pathology & Oral Microbiology"=>"Oral Pathology, Oral Microbiology And Immunology And Forensic Odontology_Laboratory Techniques And Diagnosis And Oral Oncology_Descriptive and Analyzing Type Question",
                "Paediatric and Preventive Dentistry"=>"Clinical Pedodontics_Preventive And Community Dentistry as Applied to Pediatric  Dentistry_Descriptive and Analyzing Type Question"
                ];
        $pg_subkey="$department_name1";
                        // echo $pg_subkey;
        $pg_subjects_ind=explode("_",$pg_subjects[$pg_subkey]);
                        
        $degree_wise_data='<tr><td class="text_leftt"><strong>M.D.S</strong></td>
       
        </tr>
        
        <tr>
        <td class="text_leftt"><strong>Part - I</strong></td>
        </tr>
        
        <tr>
        <td class="text_leftt">1.Applied Basic Sciences</td>
         <td >'.$mds_part1_attempts.'</td>
        <td >'.$mds_part1_passing_moth.' '.$mds_part1_passing[1].' </td>
        </tr>
        <tr>
        <td class="text_leftt"><strong>Part - II</strong></td>
       
        </tr>
        
        <tr>
        <td class="text_leftt">1.'.$pg_subjects_ind[0].'</td>
        <td >'.$mds1_attempts.'</td>
        <td>'.$mds1_passing_month.' '.$mds1_passing[1].'</td>
        </tr>
        <tr><td class="text_leftt">2.'.$pg_subjects_ind[1].'</td>
        <td >'.$mds2_attempts.'</td>
        <td> '.$mds2_passing_month.' '.$mds2_passing[1].' </td>
        </tr>
        
        <tr>
        <td class="text_leftt">3.'.$pg_subjects_ind[2].'</td>
        <td >'.$mds3_attempts.'</td>
        <td>'.$mds3_passing_month.' '.$mds3_passing[1].'</td>
        </tr>
        
        ';
    }
    
    $final_content='<div class="certificate">
        <h2>'.$degree_name.' ATTEMPT CERTIFICATE</h2>
        <div style="width: 100%; overflow: hidden;">
        <span style="display: inline-block;float:left">
        <strong>Ref:</strong> APDC&H/Attem_Certi/'.$ac_year.'/'.$row_count.' 
        </span>
        <span style="display: inline-block;float:right">
        <strong>Date:</strong>'.$cur_date.' 
        </span>
        </div>
        
        <p style="text-align:justify">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;This is to certify that <strong>'.$student_name.'</strong> <strong>'.$f_relation.' '.stripslashes($relation_type_str).'</strong> was a bonafide student of Adhiparasakthi Dental College & Hospital, Melmaruvathur-603 319 during the academic years <strong>'.$academic_batch.'</strong> and has successfully completed the First to Final '.$degree_name.' Degree examinations of the Tamil Nadu Dr. MGR Medical University. The results of the University Examinations are as follows:</p>

        
        
        <div style="width: 100%; overflow: hidden;">
        <span style="display: inline-block;float:left">
        <strong>Name:</strong> '.$student_name.'
        </span>
        <span style="display: inline-block;float:right">
        <strong>Register No:</strong> '.$uregister_no1.' 
        </span>
        </div>
        
        <div style="width: 100%; overflow: hidden;">
        <span style="display: inline-block;float:left">
        <strong>Year of Joining:</strong> '.$admission_date.'
        </span>
        <span style="display: inline-block;float:right">
         <strong>Year of Completion:</strong> '.$year_of_completion.' 
        </span>
        </div>
        
        '.$speciality_str.'
        
        <table >
            <tr>
                <th>Subject</th>
                <th>No. of Attempts</th>
                <th>Month & Year of Passing</th>
            </tr>
            '.$degree_wise_data.'
        </table>

        <div >
            <p class="footer1"><strong>Seal</strong></p>
            <p class="footer"><strong>Principal</strong></p>
        </div>
    </div>';
}

if($r_certificate_name=='Course Completion')
{
    
       $train_from_date = $train_from_date? date('d.m.Y', strtotime($train_from_date)) : '';
                $train_to_date = $train_to_date? date('d.m.Y', strtotime($train_to_date)) : '';
                $leave_from_date = ($leave_from_date!='' && $leave_from_date!='0000-00-00')? date('d.m.Y', strtotime($leave_from_date)) : '';
                $leave_to_date = ($leave_to_date!='' && $leave_to_date!='0000-00-00')? date('d.m.Y', strtotime($leave_to_date)) : '';
                if($leave_from_date && $leave_to_date)
                $leave_dates=$leave_from_date.' to '.$leave_to_date;
                else
                $leave_dates='Nil';
                $academic_batch=$admission_date." to ".$year_of_completion;
                $monthName =strtoupper(date("F", mktime(0, 0, 0, $emonth_val, 1)));
                
                
                $transfered_str='';
                
                if($transfered==1)
                {
                    $transfered_str="transfered from $transfer_from to Adhiparasakthi Dental College and Hostel in $transfer_year Year.$f_gstr3 ";
                }
                
                $certificate_str='';
                
                if($course_name=='U.G')
                {
                    $certificate_str='<span class="content1"> &nbsp;&nbsp;&nbsp;&nbsp;Certified that <strong>'.$student_name.' '.$uregister_no.'</strong> '.$transfered_str.' was a student of this Institution from '.$academic_batch.' and '.$f_gstr1.' has successfully completed the '.$degree_name.' course after having passed the Final '.$degree_name.' Examination conducted by the Tamil Nadu Dr. M.G.R. Medical University in '.$monthName.'-'.$eyear_val.'. '.$f_gstr3.' has completed the Compulsory Rotatory Internship (CRI) Training Program of twelve months from '.$train_from_date.' to '.$train_to_date.'. '.ucfirst($f_gstr).' conduct during this period is <strong>'.$character.'</strong>.</span>
        <p>Leave taken on: '.$leave_dates.'</p>
<p>Reason for Extension of CRI: Personal, No. of days: '.($leave_days?$leave_days:'Nil').'</p>';
                }
                
                if($course_name=='P.G')
                {
                    $certificate_str='<span class="content1"> &nbsp;&nbsp;&nbsp;&nbsp;Certified that <strong>'.$student_name.' '.$uregister_no.'</strong>  was a bonafide student of Master of Dental Surgery <strong>Branch  '.$department_name.'</strong>,of this Institution from '.$academic_batch.' and that '.$f_gstr1.' has successfully completed the '.$degree_name.' course after having passed the Final '.$degree_name.' Examination conducted by the <strong>Tamil Nadu Dr. M.G.R. Medical University in '.$monthName.'-'.$eyear_val.'</strong>. '.ucfirst($f_gstr).' conduct during this period is <strong>'.$character.'</strong>.</span>';
                }
                
   $final_content='
    <div id="total"> <br> <br>
<table class="content_table" border="0" cellpadding="0" cellspacing="0" width="100%">
<tbody>
<tr>
<td valign="top">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody>
    <tr>
    <td width="50%" align="left">
    <p class="date_name">Ref: APDC&H/'.$r_certificate_short.'/'.$r_academic_year.'/CR'.$application_no.' </p></td>
    <td width="50%" align="right"><p class="date_name" >Date  &nbsp;: '.date('d M Y',strtotime($generated_date)).' </p></td>
    </tr>
    '.$from_address_string.'
    </tbody></table>
</td>
</tr>
<tr>
<td valign="top">
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody>
    <tr>
    <td width="100%" align="center"><p class="bonafide_title"><span style="border-bottom: solid 3px #333; padding: 0px 25px; ">'.$degree_name.' COURSE COMPLETION CERTIFICATE</span></p><br></td>
    </tr>
    
    </tbody></table>
</td>
</tr>

<tr>
<td style="padding-top:0px;" valign="top">
        <table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody>
        <tr>








        <td class="content" height="105" valign="top" >
        '.$certificate_str.'
        </td>
        </tr>
        </tbody></table>
</td>
</tr>
<tr>
<td>
    <table align="left" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tbody><tr>
    <td width="33.3%" height="90" align="left"  valign="bottom" class="sign_name">Seal</td>
    <td width="33.3%"  align="center" valign="bottom"></td>
    <td width="33.3%" align="right" valign="bottom"><p class="sign_name">Principal</p></td>
    </tr>
    </tbody></table>

</td>
</tr>
<tr>
<td >
</td>
</tr>
</tbody></table>
</div>'; 
}

}
$sql_query=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE certificate_receipt_tb  SET  certificate_content="'.addslashes($final_content).'" where id = "'.$req_id.'"');
}
else
{
    $final_content=stripslashes($certificate_content);
}


return $final_content;
}




function getcoursefee($course_id, $course_name, $admission_year, $scholarship_details, $current_year, $roomid, $r_academic_type,$ureg_no,$rtypes){

$admission_source=$scholarship_details[0];
$scholar_ship=$scholarship_details[1]; 
$caste_scholar_ship=$scholarship_details[2];
//////////////////Get Fee Type/////////////////////////////
$sql="SELECT * from fee_type_master WHERE del=1  ORDER BY fee_order ASC";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
$forder_str='';
while(($rows=mysqli_fetch_array($result))!=false)
{
$id=$rows['id'];
$fee_id=$rows['fee_id'];
$fee_type=$rows['fee_type'];
$fee_order=$rows['fee_order'];
$fee_type_details[$id]=stripslashes($fee_type);
$forder_str.=$id.', ';
}
if($forder_str)
$forder_str=" FIELD (A.fee_type, ".substr($forder_str,0,-2).") ASC, ";
$rtypes_srch='';
if($rtypes=='hostel') 
$rtypes_srch=' AND B.fee_name Like "'.$rtypes.'%" ';
else if($rtypes=='tuition') 
$rtypes_srch=' AND (B.fee_name Like "tuition%" OR B.fee_name Like "tution%") ';
else if($roomid=='')
$rtypes_srch=' AND B.fee_name NOT Like "hostel%" ';
 
if($scholar_ship==1 && $caste_scholar_ship)
{ 
	$rtypes_srch.=" AND (A.fee_caste='' OR 
	(A.fee_include!='except' AND ( A.fee_caste='".$caste_scholar_ship."' OR  A.fee_caste LIKE '".$caste_scholar_ship.",%' OR  A.fee_caste LIKE '%,".$caste_scholar_ship."' OR A.fee_caste LIKE '%,".$caste_scholar_ship.",%' ) )  OR 
	(A.fee_include='except' AND  A.fee_caste!='".$caste_scholar_ship."' AND  A.fee_caste NOT LIKE '".$caste_scholar_ship.",%' AND  A.fee_caste NOT LIKE '%,".$caste_scholar_ship."' AND A.fee_caste NOT LIKE '%,".$caste_scholar_ship.",%'   ) 
	)";
}
else
{ 
	$rtypes_srch.=" AND (A.fee_caste='' OR (A.fee_include='except' AND A.fee_caste!='' ) )";
} 

	$rtypes_srch.=" AND ( A.academic_type='".$r_academic_type."' OR  A.academic_type LIKE '".$r_academic_type.",%' OR  A.academic_type LIKE '%,".$r_academic_type."' OR A.academic_type LIKE '%,".$r_academic_type.",%' ) ";

///////////////////// Hostel Room Query ///////////////////////////

     $room_query1="SELECT A.room_id, C.block_id, A.room_type FROM hostel_rooms_tb AS A INNER JOIN  student_hostel_tb AS B ON A.id=B.room_no INNER JOIN hostel_blocks_tb AS C ON B.block_no=C.id where  A.del =1 AND B.del =1 AND C.del =1 AND B.s_id=$ureg_no " ;
// AND A.room_id=$roomid
     $room_result1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $room_query1);
     $room_rows1 = mysqli_fetch_array($room_result1);
     $r_type1 = $room_rows1[2];
if($r_type1=='55'){
$room_fee_string=" AND (A.fee_name NOT IN ('8','24','25'))"; }
else if($r_type1=='56'){
$room_fee_string="AND(A.fee_name NOT IN ('23','24','25'))"; }
else if($r_type1=='57'){
$room_fee_string=" AND (A.fee_name NOT IN ('8','24','23'))"; }
else if($r_type1=='58'){
$room_fee_string=" AND (A.fee_name NOT IN ('8','23','25'))"; }
		
//////////////////////Get Fee List////////////////////////////////////
$sql_fee="SELECT A.fee_name, A.fee_amount, A.fee_type, A.class_year, B.fee_name  from fee_name_master AS A INNER JOIN fee_label_master AS B ON A.fee_name=B.id  WHERE A.del=1 AND A.course_id='$course_id'  AND A.admission_year='$admission_year'  AND (A.fee_for='$admission_source' OR A.fee_for='')  AND A.class_year>='$current_year' AND A.fee_amount>0 AND B.fee_name NOT LIKE 'examination%' AND B.del=1 $rtypes_srch $room_fee_string ORDER BY $forder_str A.class_year ASC, A.fee_order ASC";
// echo $sql_fee;
$result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
$fee_details=array();
while(($rows_fee=mysqli_fetch_array($result_fee))!=false)
{
$a_fee_name=$rows_fee[0];
$a_fee_amount=$rows_fee[1];
$a_fee_type=$rows_fee[2];
$a_class_year=$rows_fee[3];
$a_fee_name=$rows_fee[4];
$fee_name=stripslashes($fee_name);
if($a_fee_amount>0){
$fee_details[0][$a_fee_type][$a_fee_name][$a_class_year]=$a_fee_amount;
$fee_details[1][$a_class_year]=$a_class_year;
$fee_details[2][$a_fee_type][$a_class_year]['total']+=$a_fee_amount;
$fee_details[3][$a_class_year]['total']+=$a_fee_amount;
$fee_details[4][$a_fee_type]=$a_fee_type;
}
} 
if($course_name=='U.G' && sizeof($fee_details[1])>0){
  $fee_details[1][5]=5;  
}
$fee_table_details='';
if(sizeof($fee_details[1])>0){
ksort($fee_details[1]);
 
//////////////////////////Set Table Header//////////////////////////
$fee_table_details='<table border="0" cellpadding="2" cellspacing="0"  class="table table-bordered fee_content">
<thead><tr class="b_btdouble" bgcolor="#f0f0f0"><td width="30">S.No.</td><td width="180">Fee Particulars</td>';
foreach($fee_details[1] as $f_year)
{
$fee_table_details.='<td width="100" align="center">'.convertNYear($f_year, $course_name).' Year</td>';
}
$fee_table_details.='</tr></thead><tbody>';
$fee_count=1;
//////////////////////////display fee details category wise//////////////////////////
foreach($fee_details[0] as $f_ftype => $f_fee_temp)
{
//////////////////////////display fee details //////////////////////////
   foreach($f_fee_temp as $f_fname => $f_fyear)
   {
   
   $f_approx='';
   $fee_table_details.='<tr style="height: 35px;vertical-align: middle;"><td align="center">'.$fee_count.'</td><td style="padding-left: 10px;">'.$f_fname.'</td>';
   foreach($fee_details[1] as $f_year)
   {
     $fee_table_details.='<td align="center">'.($f_fyear[$f_year]>0?get_money_indian_format($f_fyear[$f_year]):'-').$f_approx.'</td>';
     if(strstr(strtolower($f_fname),'hostel')==true)
      $f_approx='*';
   }
  
   
   $fee_table_details.='</tr>';
   $fee_count++;
   }
 /*  if(sizeof($fee_details[4])>1){
   //////////////////////////display  category wise total //////////////////////////
   $fee_table_details.='<tr class="b_topdouble"  bgcolor="#efefef"><td> </td><td><strong>Total</strong></td>';
   foreach($fee_details[1] as $f_year)
   {
     $type_total=$fee_details[2][$f_ftype][$f_year]['total']+0;
     $fee_table_details.='<td align="right"><strong>'.($type_total>0?get_money_indian_format($type_total):'-').'</strong></td>';
   }
   $fee_table_details.='</tr>';
   } */
}
//////////////////////////display  category wise total //////////////////////////
if($fee_count>2){
$fee_table_details.='<tr class="b_topdouble"  bgcolor="#ececec"><td> </td><td style="padding-left: 10px;"><strong>Grand Total</strong></td>';
foreach($fee_details[1] as $f_year)
{
  $type_total=$fee_details[3][$f_year]['total']+0;
  $fee_table_details.='<td align="center"><strong>'.($type_total>0?get_money_indian_format($type_total):'Nil').'</strong></td>';
}
$fee_table_details.='</tr>';
}
$fee_table_details.='</tbody></table>';

}

return $fee_table_details;
}

function getphotocopyList($ustudent_id)
{
	
    $pdstr=" AND (category_name  LIKE 'Transfer%' OR category_name  LIKE 'SSLC%' OR category_name  LIKE 'HSC%' OR category_name  LIKE 'Community%')"; 

    if($pdstr)
    {
       $sql_pc=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, category_name   FROM  master_setup WHERE del=1 '.$pdstr.' ORDER BY category_order ASC'); 
	   
	   $fee_table_details='<table border="0" cellpadding="3" cellspacing="0"  class="table table-bordered fee_content">
       <tbody>';
       $fee_count=1;
	   while(($rows_pc=mysqli_fetch_array($sql_pc))!=false)
	   {
			$cat_id=$rows_pc[0];
			$cat_name=$rows_pc[1];
			
			 $sql_att=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT attach_no FROM  student_attachment_tb WHERE del=1 AND attach_id="'.$cat_id.'"  AND  s_id="'.$ustudent_id.'"'));  
			 $attach_no=$sql_att['attach_no'];
			
			 $fee_table_details.='<tr>
			 <td align="center" width="30">'.$fee_count.'</td>
			 <td width="250">'.stripslashes($cat_name).'</td>
			 <td width="250">'.stripslashes($attach_no).'</td>
			 </tr>';
		$fee_count++;
	   }
	   $fee_table_details.='</table>'; 
	}
return $fee_table_details;
}


/*     Photocopy     */
function getphotocopyRequest($ustudent_id,$apply_reason_temp)
{
	 
	   $fee_table_details='<table border="0" cellpadding="3" cellspacing="0"  class="table table-bordered fee_content">
       <tbody>';
	   $pdstr=explode(",", $apply_reason_temp);
	   for($i=0;$i<=sizeof($pdstr);$i++)
	   {
	    if($pdstr[$i]!="")
				 {
	   $sql_pc=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id, category_name   FROM  master_setup WHERE del=1 AND id="'.$pdstr[$i].'" ORDER BY category_order ASC'); 
       $fee_count=1;
	    
	   while(($rows_pc=mysqli_fetch_array($sql_pc))!=false)
	   {
			$cat_id=$rows_pc[0];
			$cat_name=$rows_pc[1];
			
			 $sql_att=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT attach_no,attach_file FROM  student_attachment_tb WHERE del=1 AND attach_id="'.$cat_id.'"  AND  s_id="'.$ustudent_id.'"'));  
			 $attach_no=$sql_att['attach_no'];
			  $attach_file=$sql_att['attach_file'];
			  $attach_link= "files/student_attachment/".$attach_file;
			 $fee_table_details.='<tr>
			 <td align="center" width="30">'.$fee_count.'</td>
			 <td width="250">'.stripslashes($cat_name).'</td>
			 <td width="250">'.stripslashes($attach_no).'<a href='.$attach_link.'>'.$attach_file.'</a></td>
			 </tr>';
		$fee_count++;
	   }
	   }//if
	   }//for
	   $fee_table_details.='</table>'; 
	
return $fee_table_details;
}


function convertTYear($year, $ctype='1')
{
if(strtolower($ctype)=="u.g")
$year_label_array=array('','First','Second','Third','Fourth','Int.','Sixth','Seventh','Eighth','IX','X');
else if(strtolower($ctype)=="p.g")
$year_label_array=array('','First','Second','Third','Fourth','Fifth','Sixth','Seventh','Eighth','IX','X');
else
$year_label_array=array('','First','Second','Third','Fourth','Fifth','Sixth','Seventh','Eighth','IX','X');

return $year_label_array[$year];
}

function get_money_indian_format($amount){

    setlocale(LC_MONETARY, 'en_IN');
    if (ctype_digit($amount) ) {
         // is whole number
         // if not required any numbers after decimal use this format
         $amount = money_format('%!.0n', $amount);
    }
    else {
         // is not whole number
         $amount = money_format('%!i', $amount);
    }

      return $amount;

}

?>
