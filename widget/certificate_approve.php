<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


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
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
	
	<style>
        body {
            font-family: "Times New Roman", Times, serif;
            margin: 20px;
            padding: 20px;
        }
        .certificate {
            border: 2px solid black;
            padding: 20px;
            max-width: 800px;
            margin: auto;
        }
        h2 {
            text-align: center;
            text-decoration: underline;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid black;
            padding: 5px;
            text-align: center;
        }
        th {
            background-color: #f2f2f2;
        }
        .footer {
            margin-top: 20px;
            text-align: right;
        }
         .footer1 {
            margin-top: 100px;
            text-align: left;
        }
    </style>
	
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
    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >




      <div class="col-sm-9" >
        <?PHP
          $from_date_ref=$_REQUEST['from_date'];
          $to_date_ref=$_REQUEST['to_date'];
          $status_ref=$_REQUEST['a_status'];
          $staffid_ref=$_REQUEST['a_student'];
          if($status_ref==="")
          {
            $status_ref='0';
          }
        ?>

          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">

            <header class="panel-heading">
            Filter
            </header>
          <div class="panel-body">
          <div class="form">
            <div class="form-group ">
              <label  class="control-label col-sm-1">
              Search By
              </label>
              <div class="col-sm-3">
                <input name="a_student" type="text" class="form-control" id="a_student"  value="<?PHP echo $staffid_ref ?>" placeholder="Roll No" />
              </div>
            <label  class="control-label col-sm-1">
            Date
            </label>
            <div class="col-sm-2">
              <input name="from_date" type="text" class="form-control calendar" id="from_date"  value="<?PHP echo $from_date_ref ?>" placeholder="From Date" />
            </div>

            <div class="col-sm-2">
              <input name="to_date" type="text" class="form-control calendar" id="to_date"  value="<?PHP echo $to_date_ref ?>" placeholder="To Date"/>
            </div>

          </div>
          <div class="form-group ">
          <?PHP
           $c1=$c2=$c3='';
           if($status_ref=='2')
           $c3=' checked ';
           else if($status_ref=='1')
           $c2=' checked ';
           else
           $c1=' checked ';
          ?>
          <label  class="control-label col-sm-1">
          Status
          </label>
            <div class="col-sm-5">
              <label><input name="a_status" type="radio" id="a_status1" <?PHP echo $c1 ?>  value="0" /> Pending</label>
              <label><input name="a_status" type="radio" id="a_status2" <?PHP echo $c2 ?>  value="1" /> Approved</label>
              <label><input name="a_status" type="radio" id="a_status3" <?PHP echo $c3 ?>  value="2" /> Rejected</label>
           &nbsp; &nbsp; &nbsp; <input type="submit" name="Submit" value="Search"   class="btn btn-info"  />
                <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111); ?>" />
              </div>
            <?PHP

             $from_date=$from_date_ref;
             $to_date=$to_date_ref;
             $str_date_ref='';
            if($from_date!='')
            {
            $from_date=date('Y-m-d',strtotime($from_date));
            $str_date_ref="AND  date(	A.application_date )>='$from_date' ";
            }
            if($to_date!='')
            {
            $to_date=date('Y-m-d',strtotime($to_date));
            $str_date_ref.="AND   date(	A.application_date )<='$to_date' ";
            }
            if($staffid_ref)
            {
                 $id_str='';
                 $sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1 AND name LIKE '%".$staffid_ref."%' ";
                 $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
                 while(($row_subc=mysqli_fetch_array($result_subc))!=false)
                 { 
                   $id_str.='OR A.apply_for="'.$row_subc['id'].'"'; 
                 }
                 
              $str_date_ref.=' AND (B.register_no="'.$staffid_ref.'" '.$id_str.') ';
            }
             $hidden_print_container='';
             if( $status_ref>=0 )
             {
            ?>
            <div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                               <div class="modal-dialog">
                                   <div class="modal-content">
                                       <div class="modal-header">
                                           <button type="button" class="close" data-dismiss="modal" aria-hidden="true" onclick="approve_content_data.innerHTML='';">&times;</button>
                                           <h4 class="modal-title">Approve</h4>
                                       </div>
                                       <div class="modal-body" id="approve_content_data">

                                       </div>
                                       <div class="modal-footer">
                                           <button data-dismiss="modal" class="btn btn-default" type="button" onclick="approve_content_data.innerHTML='';">Close</button>
                                           <button class="btn btn-danger" type="button" value="Confirm" name="update" onClick="callApproveSubmit()" >Confirm</button>
                                       </div>
                                   </div>
                               </div>
                           </div>

               <div  class="col-sm-6">
               <ul class="pagination pagination-sm pull-right">
            <?PHP
             $sql_section_region="SELECT A.id FROM certificate_receipt_tb AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt DESC";
		//	 echo  $sql_section_region;
              $total_pages=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section_region));
              $limit=20;
              $start=0;
              $page=$_REQUEST['page'];
              $news_link_details='a_status='.$status_ref.'&from_date='.$from_date_ref.'&to_date='.$to_date_ref.'&a_student='.$staffid_ref.'&';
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
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">
               <?PHP
               
            //   $pg_courses=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT department_name from basic_setup_course_tb where course_name='P.G' AND del=1 ");
            // if(mysqli_num_rows($pg_courses)>0)
            // {
            //     while(($pg_coureses_res=mysqli_fetch_array($pg_courses))!=false)
            //     {
            //         echo $pg_coureses_res[0]."<br>";
            //     }
            // }


               $s_no=1;
                $sql_fee="SELECT A.id, A.application_no, A.student_id, A.application_date, A.apply_for,  A.status, B.register_no, B.student_name, B.student_initial, B.student_title, B.student_gender, B.course_id, B.academic_year, A.comments, A.created_dt, A.certificate_content, A.address_type, A.relation_type,A.apply_reason,A.Anatomy_attempts, A.Phy_Bio_chemistry_attempts, A.Histology_attempts, A.Patho_Microbiology_attempts, A.Pharmacology_attempts, A.Dental_Materials_attempts, A.Pre_clinical_Endo_attempts, A.Pre_clinical_Prostho_attempts, A.General_Medicine_attempts, A.General_Surgery_attempts, A.Oral_Pathology_attempts, A.OMR_attempts, A.Pedo_attempts, A.Ortho_attempts, A.Perio_attempts, A.Prostho_attempts, A.Endo_attempts, A.DMFS_attempts, A.PHD_attempts,A.Anatomy_passing, A.Phy_Bio_chemistry_passing, A.Histology_passing, A.Patho_Microbiology_passing, A.Pharmacology_passing, A.Dental_Materials_passing, A.Pre_clinical_Endo_passing, A.Pre_clinical_Prostho_passing, A.General_Medicine_passing, A.General_Surgery_passing, A.Oral_Pathology_passing, A.OMR_passing, A.Pedo_passing, A.Ortho_passing, A.Perio_passing, A.Prostho_passing, A.Endo_passing, A.DMFS_passing, A.PHD_passing,A.year_of_completion,A.exam_month,A.exam_year,A.train_from_date,A.train_to_date,A.leave_from_date,A.leave_to_date,A.leave_days,A.conduct_char,A.transfered,A.transfer_from,A.transfer_year,A.mds1_attempts,A.mds2_attempts,A.mds3_attempts,A.mds1_passing,A.mds2_passing,A.mds3_passing ,A.mds_part1_attempts,A.mds_part1_passing FROM certificate_receipt_tb AS A INNER JOIN student_profile_tb AS B ON A.student_id=B.id where A.del=1 AND B.del=1 AND A.status='$status_ref' $str_date_ref ORDER BY A.created_dt DESC LIMIT  $start , $limit";
               $result_fee=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_fee);
               if(mysqli_num_rows($result_fee)>0)
               {

                 $sql_subc="SELECT * FROM  cer_subcategory_tb WHERE  del=1  ORDER BY c_order ASC";
                 $result_subc=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_subc);
                 while(($row_subc=mysqli_fetch_array($result_subc))!=false)
                 {
                   $r_certificate_name=$row_subc['name'];
                   $r_id=$row_subc['id'];
                   $r_certificate_name=stripslashes($r_certificate_name);
                   $final_scat_array[$r_id]=$r_certificate_name;
                 }


               echo '
               		 <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" id="certificate_req" >
               		 <thead>
               		 <tr bgcolor="#CCCCCC">
               		 <th width="10%">R.ID</th>
               		 <th width="25%">Student</th>
               		 <th width="15%">Date</th>
                   <th width="25%">Request For</th>
               		 <th width="15%">Status</th>
               		 <th width="10%"></th>
               		 <th width="10%"></th>
                   </tr></thead> ';
               $job_category_array=array();
               $counter=0;
               $status_name_array=array('Pending','Approved','Rejected');
               while(( $row_fee=mysqli_fetch_array($result_fee))!=false)
               {
               $r_id=$row_fee[0];
               $request_id=$row_fee[1];
               $st_id=$row_fee[2];
               $c_date=$row_fee[3];
               $c_apply_for=$row_fee[4];
               $c_status=$row_fee[5];
               $register_no=$row_fee[6];
               $student_name=$row_fee[7];
               $student_initial=$row_fee[8];
               $student_title=$row_fee[9];
               $student_gender=$row_fee[10];
               $course_id=$row_fee[11];
               $academic_year=$row_fee[12];
               $c_comments=$row_fee[13];
               $c_created_date=$row_fee[14];
               $certificate_content=$row_fee[15];
               $certificate_atype=$row_fee[16];
			   $relation_atype=$row_fee[17];
               $apply_reason_temp=$row_fee[18];
               $Anatomy_attempts = $row_fee['Anatomy_attempts'];
                $Phy_Bio_chemistry_attempts = $row_fee['Phy_Bio_chemistry_attempts'];
                $Histology_attempts = $row_fee['Histology_attempts'];
                $Patho_Microbiology_attempts = $row_fee['Patho_Microbiology_attempts'];
                $Pharmacology_attempts = $row_fee['Pharmacology_attempts'];
                $Dental_Materials_attempts = $row_fee['Dental_Materials_attempts'];
                $Pre_clinical_Endo_attempts = $row_fee['Pre_clinical_Endo_attempts'];
                $Pre_clinical_Prostho_attempts = $row_fee['Pre_clinical_Prostho_attempts'];
                $General_Medicine_attempts = $row_fee['General_Medicine_attempts'];
                $General_Surgery_attempts = $row_fee['General_Surgery_attempts'];
                $Oral_Pathology_attempts = $row_fee['Oral_Pathology_attempts'];
                $OMR_attempts = $row_fee['OMR_attempts'];
                $Pedo_attempts = $row_fee['Pedo_attempts'];
                $Ortho_attempts = $row_fee['Ortho_attempts'];
                $Perio_attempts = $row_fee['Perio_attempts'];
                $Prostho_attempts = $row_fee['Prostho_attempts'];
                $Endo_attempts = $row_fee['Endo_attempts'];
                $DMFS_attempts = $row_fee['DMFS_attempts'];
                $PHD_attempts = $row_fee['PHD_attempts'];
                
                $Anatomy_passing = explode(",", $row_fee['Anatomy_passing']);
                $Phy_Bio_chemistry_passing = explode(",", $row_fee['Phy_Bio_chemistry_passing']);
                $Histology_passing = explode(",", $row_fee['Histology_passing']);
                $Patho_Microbiology_passing = explode(",", $row_fee['Patho_Microbiology_passing']);
                $Pharmacology_passing = explode(",", $row_fee['Pharmacology_passing']);
                $Dental_Materials_passing = explode(",", $row_fee['Dental_Materials_passing']);
                $Pre_clinical_Endo_passing = explode(",", $row_fee['Pre_clinical_Endo_passing']);
                $Pre_clinical_Prostho_passing = explode(",", $row_fee['Pre_clinical_Prostho_passing']);
                $General_Medicine_passing = explode(",", $row_fee['General_Medicine_passing']);
                $General_Surgery_passing = explode(",", $row_fee['General_Surgery_passing']);
                $Oral_Pathology_passing = explode(",", $row_fee['Oral_Pathology_passing']);
                $OMR_passing = explode(",", $row_fee['OMR_passing']);
                $Pedo_passing = explode(",", $row_fee['Pedo_passing']);
                $Ortho_passing = explode(",", $row_fee['Ortho_passing']);
                $Perio_passing = explode(",", $row_fee['Perio_passing']);
                $Prostho_passing = explode(",", $row_fee['Prostho_passing']);
                $Endo_passing = explode(",", $row_fee['Endo_passing']);
                $DMFS_passing = explode(",", $row_fee['DMFS_passing']);
                $PHD_passing = explode(",", $row_fee['PHD_passing']);
                $yoc=$row_fee['year_of_completion'];
                $emonth_val=$row_fee['exam_month'];
                $eyear_val=$row_fee['exam_year'];
                $train_from_date=$row_fee['train_from_date'];
                $train_to_date=$row_fee['train_to_date'];
                $leave_from_date=$row_fee['leave_from_date'];
                $leave_to_date=$row_fee['leave_to_date'];
                $character=$row_fee['conduct_char'];
                $leave_days=$row_fee['leave_days'];
                $transfered=$row_fee['transfered'];
                $transfer_from=$row_fee['transfer_from'];
                $transfer_year=$row_fee['transfer_year'];
                
                $mds1_attempts=$row_fee['mds1_attempts'];
                $mds2_attempts=$row_fee['mds2_attempts'];
                $mds3_attempts=$row_fee['mds3_attempts'];
                
                $mds_part1_attempts= $row_fee['mds_part1_attempts'];
                
                $mds1_passing=explode(",", $row_fee['mds1_passing']);
                $mds2_passing=explode(",", $row_fee['mds2_passing']);
                $mds3_passing=explode(",", $row_fee['mds3_passing']);
                
                $mds_part1_passing=explode(",", $row_fee['mds_part1_passing']);
                
                //  $train_from_date = $train_from_date? date('mm/dd/yyyy', strtotime($train_from_date)) : '';
                // $train_to_date = $train_to_date? date('m/d/Y', strtotime($train_to_date)) : '';
                // $leave_from_date = $leave_from_date? date('m/d/Y', strtotime($leave_from_date)) : '';
                // $leave_to_date = $leave_to_date? date('m/d/Y', strtotime($leave_to_date)) : '';

               $c_comments=stripslashes($c_comments);
			   
			  /////////////photocopy/////////// 
			   $photo_str=explode(",", $apply_reason_temp);
			   $photocopy_name='';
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
			       }//for
////////////photocopy end/////
               if($student_title)$student_title.='. ';
               $student_name=trim(addslashes($student_title.' '.$student_initial.' '.$student_name));
               if($c_date!='0000-00-00' && $c_date)
               $c_date=date('Y-m-d',strtotime($c_date));
               else $c_date='';

               if($course_name_array[$course_id]=='' && $course_id)
               {
               $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT degree_name, department_short_name, course_name,department_name FROM basic_setup_course_tb WHERE del=1 AND id="'.$course_id.'"'));
               $degree_name=$row_cat['degree_name'];
               $department_name=$row_cat['department_short_name'];
               $department_name1=$row_cat['department_name'];
               $course_name=$row_cat['course_name'];
               if(trim($department_name))
               $department_name=' - '.$department_name;
               else
               $department_name='';
               $course_name_array[$course_id]=$degree_name.$department_name;

               }
               $degree_name=$course_name_array[$course_id];
                
                $a1=$a2=$a3='';
                if($certificate_atype==2) $a3=' checked ';
                else if($certificate_atype==1) $a2=' checked ';
                else $a1=' checked ';
                $address_type_str='
                  <label><input name="add_type" type="radio" id="add_type2" value="1" '.$a2.' /> Permanent </label>
                  <label><input name="add_type" type="radio" id="add_type3" value="2" '.$a3.' /> Communication </label>
                  <label><input name="add_type" type="radio" id="add_type1" value="0" '.$a1.' /> No Address</label>';

                $f1=$f2=$f3='';
                if($relation_atype==1) $f3=' checked ';
                else if($relation_atype==0) $f2=' checked ';
                else $f1=' checked ';
                $relation_type_str='
                  <label><input name="relation_type" type="radio" id="relation_type2" value="0" '.$f2.' /> Father </label>
                  <label><input name="relation_type" type="radio" id="relation_type3" value="1" '.$f3.' /> Mother </label>
                  <label><input name="relation_type" type="radio" id="relation_type1" value="2" '.$f1.' /> Guardian</label>';

                $app_status='';
                $submit_hidden='';
                $print_hidden=' style="display:none;" ';
                if($c_status=='2')
                {
                  $app_status='<label><input name="att_status" type="radio" id="att_status1" value="0"  /> Pending</label>
                  <label><input name="att_status" type="radio" id="att_status2" value="1" /> Approved & Print</label>
                  <label><input name="att_status" type="radio" id="att_status3" value="2" checked /> Rejected</label>';
                }
                else if($c_status=='1')
                {
                  $app_status='
                  <label><input name="att_status" type="radio" id="att_status2" value="1" checked/> Approved & Regenerate Print</label>
                  <label><input name="att_status" type="radio" id="att_status3" value="2"  /> Rejected</label>';
                  $submit_hidden=' style="display:none;" ';
                  $print_hidden='';
                }
                else
                {
                  $app_status='<label><input name="att_status" type="radio" id="att_status1" value="0" checked /> Pending</label>
                  <label><input name="att_status" type="radio" id="att_status2" value="1" /> Approved & Print</label>
                  <label><input name="att_status" type="radio" id="att_status3" value="2" /> Rejected</label>';
                }
                
                  
                
                
                $textArray = [
                        "First", "Second", "Third", "Fourth", "Fifth"
                    ];
                
                
                
                $subjects = [
                "Anatomy" => "Anatomy",
                "Phy_Bio_chemistry" => "Physiology & Bio-Chemistry",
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
            
            
            $pg_subjects=[
                
                "Orthodontics and Dentofacial Orthopedics"=>"Orthodontic History, Concepts of Occlusion And Esthetics, Child And Adult Psychology, Etiology And Classification of Maloclusion, Dentofacial Anomalies, Diagnostic Procedures And Treatment Planning in Orthodontics, Practice Management in Orthodontic_Clinical Orthodontics_Descriptive and Analyzing Type Question",
                "Prosthodontics and Crown & Bridge"=>"Removable Prosthodontics And Implant Supported Prosthesis (Implantology), Geriatirc Dentistry And Cranio FacialProsthodontics_Fixed Prosthodontics, Occlusion, TMJ And Esthetics_Descriptive and Analyzing Type Question - Essays",
                "Periodontology"=>"Normal Periodontal Structure, Etiology & Pathogenesis of Periodontal Diseases, Epidemiology as Related to Periodontics_Periodontal Diagnosis, Therapy & Oral Implantology_Descriptive and Analyzing Type Question",
                "Oral & Maxillofacial Surgery"=>"Minor Oral Surgery And Taruma ; Maxillofacial Surgery_Maxillofacial Surgery_Descriptive and Analyzing Type Question",
                "Conservative Dentistry and Endodontics"=>"Conservative Dentistry_Endodontics_Descriptive and Analyzing Type Question",
                "Oral Pathology & Oral Microbiology"=>"Oral Pathology, Oral Microbiology And Immunology And Forensic Odontology_Laboratory Techniques And Diagnosis And Oral Oncology_Descriptive and Analyzing Type Question",
                "Paediatric and Preventive Dentistry"=>"Clinical Pedodontics_Preventive And Community Dentistry as Applied to Pediatric  Dentistry_Descriptive and Analyzing Type Question"
                ];
            

                
                $course_completion_str='';
                
                if($final_scat_array[$c_apply_for]=='Course Completion')
                {
                    $year_str='';
                
                        $currentYear = date("Y");
                        for ($y = $currentYear; $y >= $currentYear - 50; $y--) {
                            
                            if($yoc==$y)
                            {
                            $year_str.= "<option value='$y' selected>$y</option>";
                            }
                            else
                            {
                                $year_str.= "<option value='$y'>$y</option>";
                            }
                        }
                        
                        $month_str=''; 
                        for ($m = 1; $m <= 12; $m++) {
                            $monthName = date("F", mktime(0, 0, 0, $m, 1));
                            
                            if($emonth_val==$m)
                            {
                                $month_str.= "<option value='$m' selected>$monthName</option>";
                            }
                            else
                            {
                                $month_str.= "<option value='$m'>$monthName</option>";
                            }
                            
                        }
                        
                        $year_str='';
                
                        $currentYear = date("Y");
                        for ($y = $currentYear; $y >= $currentYear - 50; $y--) {
                            
                            if($eyear_val==$y)
                            {
                            $year_str.= "<option value='$y' selected>$y</option>";
                            }
                            else
                            {
                                $year_str.= "<option value='$y'>$y</option>";
                            }
                        }
                        
                        $character_array=["Good"];
                        
                        $character_str='';
                        
                        foreach($character_array as $char)
                        {
                            
                            if($character==$char)
                            {
                               $character_str.= "<option value='$char' selected>$char</option>";
                            }
                            else
                            {
                                $character_str.= "<option value='$char'>$char</option>";
                            }
                        }
                        
                        $transfer_from_str='';
                        
                        $transfer_check='';
                        
                        $transfer_display='style="display:none"';
                        
                        if($transfered==1)
                        {
                            $transfer_check="checked";
                            $transfer_display='';
                        }
                        
                        // $trans_list=["First","Second","Third","Fourth","Fifth"];
                        
                        $trans_year_str='';
                        
                        foreach($textArray as $text)
                        {
                            if($transfer_year==$text)
                            {
                              $trans_year_str.="<option value='$text' selected>$text</option>";  
                            }
                            else
                            {
                                $trans_year_str.="<option value='$text'>$text</option>";
                            }
                        }
                        
                        
                         $course_completion_str='
                         
                         <tr>
                    <td>Transfered</td>
                    <td><input type="checkbox" value="1" name="transfered" id="transfered" '.$transfer_check.' onclick="transferCheck()"> Yes</td>
                    </tr>
                    
                    <tr '.$transfer_display.' class="transfer">
                    <td>Transfered From</td>
                    <td><input type="text" value="'.$transfer_from.'" name="transfer_from" id="transfer_from" style="width:100%"></td>
                    </tr>
                    
                    <tr '.$transfer_display.' class="transfer">
                    <td>Transfered Year</td>
                    <td>
                    <select name="transfer_year" id="transfer_year">
                    <option value="" >--Select Year--</option>
                    '.$trans_year_str.'
                    </select>
                    </td>
                    </tr>
                    
                    
                         <tr>
                    <td>Year of Completion</td>
                    <td><select  name="yoc" required>
                    <option value="">--Select Year--</option>
                    '.$year_str.'
                    </select>
                    </td>
                    </tr>
                    
                    <tr>
                    <td>Exam Completion</td>
                    <td>
                    <select name="exam_month" required>
                       <option value="">--Select Month--</option>
                       '.$month_str.'</select>
                       <select name="exam_year" required>
                       <option value="">--Select Year--</option>
                       '.$year_str.'
                        </select>
                    </td>
                    </tr>
                    
                    <tr>
                    <td>Internship From & To Date</td>
                    <td>
                   <input name="train_from_date" type="date" class="form-control calendar" style="display:inline-block" id="train_from_date"   placeholder="From Date" value="'.$train_from_date.'" />
                    <input name="train_to_date" type="date" class="form-control calendar" id="train_to_date" style="display:inline-block"  placeholder="To Date" value="'.$train_to_date.'" />
                    </td>
                    </tr>
                    
                    <tr>
                    <td>
                    Character
                    </td>
                    <td>
                    <select name="character" required>
                       <option value="">--Select--</option>
                    '.$character_str.'
                    </select>
                    </tr>
                    </tr>
                    
                    <tr>
                    <td>Leave From & To Date</td>
                    <td>
                   <input name="leave_from_date" type="date" class="form-control calendar" id="leave_from_date" style="display:inline-block"  placeholder="From Date" value="'.$leave_from_date.'" />
                    <input name="leave_to_date" type="date" class="form-control calendar" id="leave_to_date" style="display:inline-block"  placeholder="To Date" value="'.$leave_to_date.'" />
                    </td>
                    </tr>
                    
                    <tr>
                    <td>Leave Days</td>
                    <td>
                   <input name="leave_days" type="text"  value="'.$leave_days.'"  />
                   </tr>
                    
                    ';
                }
                
                
                $attempt_certificate_str='';
                
                if($final_scat_array[$c_apply_for]=='ATTEMPT CERTIFICATE' || $final_scat_array[$c_apply_for]=='MDS ATTEMPT CERTIFICATE')
                {
                    $year_str='';
                
                        $currentYear = date("Y");
                        for ($y = $currentYear; $y >= $currentYear - 50; $y--) {
                            
                            if($yoc==$y)
                            {
                            $year_str.= "<option value='$y' selected>$y</option>";
                            }
                            else
                            {
                                $year_str.= "<option value='$y'>$y</option>";
                            }
                        }
                        
                    $attempt_certificate_str='<tr>
                    <td>Year of Completion</td>
                    <td><select  name="yoc" required>
                    <option value="">--Select Year--</option>
                    '.$year_str.'
                    </select>
                    </td>
                    </tr>';
                    
                    if($course_name=='U.G')
                    {
                        foreach($subjects as $skey=>$sval)
                        {
                            $val=${$skey.'_attempts'};
                            $month_val=${$skey.'_passing'}[0];
                            $year_val=${$skey.'_passing'}[1];
                            
                            $attempts_str='';
                            foreach($textArray as $text)
                            {
                                if($val==$text)
                                {
                                  $attempts_str.="<option value='$text' selected>$text</option>";  
                                }
                                else
                                {
                                    $attempts_str.="<option value='$text'>$text</option>";
                                }
                                
                            }
                            
                            
                            $month_str=''; 
                            for ($m = 1; $m <= 12; $m++) {
                                $monthName = date("F", mktime(0, 0, 0, $m, 1));
                                
                                if($month_val==$m)
                                {
                                    $month_str.= "<option value='$m' selected>$monthName</option>";
                                }
                                else
                                {
                                    $month_str.= "<option value='$m'>$monthName</option>";
                                }
                                
                            }
                            
                            $year_str='';
                    
                            $currentYear = date("Y");
                            for ($y = $currentYear; $y >= $currentYear - 50; $y--) {
                                
                                if($year_val==$y)
                                {
                                $year_str.= "<option value='$y' selected>$y</option>";
                                }
                                else
                                {
                                    $year_str.= "<option value='$y'>$y</option>";
                                }
                            }
                            
                            $attempt_certificate_str.=' <tr><td>'.$sval.' </td><td>
                           <select name="'.$skey.'_attempts" required>
                           '.$attempts_str.'</select>
                           <select name="'.$skey.'_month" required>
                           <option value="">--Select Month--</option>
                           '.$month_str.'</select>
                           <select name="'.$skey.'_year" required>
                           <option value="">--Select Year--</option>
                           '.$year_str.'
                            </select>
                           </td></tr>';
                        }
                    }
                    
                    if($course_name=='P.G')
                    {
                        $pg_subkey="$department_name1";
                        // echo $pg_subkey;
                        $pg_subjects_ind=explode("_",$pg_subjects[$pg_subkey]);
                        
                        
                        $attempts_str='';
                        
                        foreach($textArray as $text)
                            {
                                if($mds_part1_attempts==$text)
                                {
                                  $attempts_str.="<option value='$text' selected>$text</option>";  
                                }
                                else
                                {
                                    $attempts_str.="<option value='$text'>$text</option>";
                                }
                                
                            }
                            
                            
                            $month_str=''; 
                            for ($m = 1; $m <= 12; $m++) {
                                $monthName = date("F", mktime(0, 0, 0, $m, 1));
                                
                                if($mds_part1_passing[0]==$m)
                                {
                                    $month_str.= "<option value='$m' selected>$monthName</option>";
                                }
                                else
                                {
                                    $month_str.= "<option value='$m'>$monthName</option>";
                                }
                                
                            }
                            
                            $year_str='';
                    
                            $currentYear = date("Y");
                            for ($y = $currentYear; $y >= $currentYear - 50; $y--) {
                                
                                if($mds_part1_passing[1]==$y)
                                {
                                $year_str.= "<option value='$y' selected>$y</option>";
                                }
                                else
                                {
                                    $year_str.= "<option value='$y'>$y</option>";
                                }
                            }
                        
                        $attempt_certificate_str.=' <tr><td>Applied Basic Sciences</td><td>
                           <select name="mds_part1_attempts" required>
                           '.$attempts_str.'
                           </select>
                           <select name="mds_part1_month" required>
                           <option value="">--Select Month--</option>
                           '.$month_str.'
                           </select>
                           <select name="mds_part1_year" required>
                           <option value="">--Select Year--</option>
                           '.$year_str.'
                            </select>
                           </td></tr>';
                        
                        $attempts_str='';
                        
                        foreach($textArray as $text)
                            {
                                if($mds1_attempts==$text)
                                {
                                  $attempts_str.="<option value='$text' selected>$text</option>";  
                                }
                                else
                                {
                                    $attempts_str.="<option value='$text'>$text</option>";
                                }
                                
                            }
                            
                            
                            $month_str=''; 
                            for ($m = 1; $m <= 12; $m++) {
                                $monthName = date("F", mktime(0, 0, 0, $m, 1));
                                
                                if($mds1_passing[0]==$m)
                                {
                                    $month_str.= "<option value='$m' selected>$monthName</option>";
                                }
                                else
                                {
                                    $month_str.= "<option value='$m'>$monthName</option>";
                                }
                                
                            }
                            
                            $year_str='';
                    
                            $currentYear = date("Y");
                            for ($y = $currentYear; $y >= $currentYear - 50; $y--) {
                                
                                if($mds1_passing[1]==$y)
                                {
                                $year_str.= "<option value='$y' selected>$y</option>";
                                }
                                else
                                {
                                    $year_str.= "<option value='$y'>$y</option>";
                                }
                            }
                        
                        $attempt_certificate_str.=' <tr><td>'.$pg_subjects_ind[0].' </td><td>
                           <select name="mds_sub1_attempts" required>
                           '.$attempts_str.'
                           </select>
                           <select name="mds_sub1_month" required>
                           <option value="">--Select Month--</option>
                           '.$month_str.'
                           </select>
                           <select name="mds_sub1_year" required>
                           <option value="">--Select Year--</option>
                           '.$year_str.'
                            </select>
                           </td></tr>';
                           
                           $attempts_str='';
                        
                        foreach($textArray as $text)
                            {
                                if($mds2_attempts==$text)
                                {
                                  $attempts_str.="<option value='$text' selected>$text</option>";  
                                }
                                else
                                {
                                    $attempts_str.="<option value='$text'>$text</option>";
                                }
                                
                            }
                            
                            
                            $month_str=''; 
                            for ($m = 1; $m <= 12; $m++) {
                                $monthName = date("F", mktime(0, 0, 0, $m, 1));
                                
                                if($mds2_passing[0]==$m)
                                {
                                    $month_str.= "<option value='$m' selected>$monthName</option>";
                                }
                                else
                                {
                                    $month_str.= "<option value='$m'>$monthName</option>";
                                }
                                
                            }
                            
                            $year_str='';
                    
                            $currentYear = date("Y");
                            for ($y = $currentYear; $y >= $currentYear - 50; $y--) {
                                
                                if($mds2_passing[1]==$y)
                                {
                                $year_str.= "<option value='$y' selected>$y</option>";
                                }
                                else
                                {
                                    $year_str.= "<option value='$y'>$y</option>";
                                }
                            }
                           
                           $attempt_certificate_str.=' <tr><td>'.$pg_subjects_ind[1].' </td><td>
                           <select name="mds_sub2_attempts" required>
                           '.$attempts_str.'
                           </select>
                           <select name="mds_sub2_month" required>
                           <option value="">--Select Month--</option>
                           '.$month_str.'
                           </select>
                           <select name="mds_sub2_year" required>
                           <option value="">--Select Year--</option>
                           '.$year_str.'
                            </select>
                           </td></tr>';
                           
                            $attempts_str='';
                        
                        foreach($textArray as $text)
                            {
                                if($mds3_attempts==$text)
                                {
                                  $attempts_str.="<option value='$text' selected>$text</option>";  
                                }
                                else
                                {
                                    $attempts_str.="<option value='$text'>$text</option>";
                                }
                                
                            }
                            
                            
                            $month_str=''; 
                            for ($m = 1; $m <= 12; $m++) {
                                $monthName = date("F", mktime(0, 0, 0, $m, 1));
                                
                                if($mds3_passing[0]==$m)
                                {
                                    $month_str.= "<option value='$m' selected>$monthName</option>";
                                }
                                else
                                {
                                    $month_str.= "<option value='$m'>$monthName</option>";
                                }
                                
                            }
                            
                            $year_str='';
                    
                            $currentYear = date("Y");
                            for ($y = $currentYear; $y >= $currentYear - 50; $y--) {
                                
                                if($mds3_passing[1]==$y)
                                {
                                $year_str.= "<option value='$y' selected>$y</option>";
                                }
                                else
                                {
                                    $year_str.= "<option value='$y'>$y</option>";
                                }
                            }
                           
                            $attempt_certificate_str.=' <tr><td>'.$pg_subjects_ind[2].' </td><td>
                           <select name="mds_sub3_attempts" required>
                           '.$attempts_str.'
                           </select>
                           <select name="mds_sub3_month" required>
                           <option value="">--Select Month--</option>
                           '.$month_str.'
                           </select>
                           <select name="mds_sub3_year" required>
                           <option value="">--Select Year--</option>
                           '.$year_str.'
                           
                            </select>
                           </td></tr>';
                        
                    }
                    
                   
                }

               $approve_html='<table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
               <tr><td>Request ID</td><td>CR'.$request_id.'</td></tr>
               <tr><td>Student</td><td><strong>'.$student_name.'</strong><br>
               '.$register_no.' | '.$degree_name.'  | '.$current_year.' </td></tr>
               <tr><td>R.Date</td><td>'.$c_date.'</td></tr>
               <tr><td>Certificate For</td><td>'.$final_scat_array[$c_apply_for].' '.$photocopy_name.'
               
               </td></tr>
			    <tr><td>Relation </td><td>'.$relation_type_str.'</td></tr>
               <tr><td>Address</td><td>'.$address_type_str.'</td></tr>
               <tr><td>Status</td><td>'.$app_status.'</td></tr>
               <tr><td>Comments</td><td><textarea name="l_comments" class="form-control" >'.$c_comments.'</textarea><input type="hidden" name="rid" id="rid" value="'.$r_id.'" /> </td>
               '.$attempt_certificate_str.'
               '.$course_completion_str.'
               </tr>
               </table> ';
               $approve_content_data.='
               <textarea id="approve_count_'.$counter.'" style="display:none;">'.htmlentities($approve_html, ENT_QUOTES).'</textarea>
               <textarea id="print_content_'.$r_id.'" style="display:none;">'.htmlentities(stripslashes($certificate_content), ENT_QUOTES).'</textarea>';

               echo  '
                <tr id="app_row_'.$r_id.'">
                <td height="35">CR'.$request_id.'</td>
                <td><strong>'.$student_name.'</strong><br>
                '.$register_no.' | '.$degree_name.' | '.$current_year.' </td>
                <td>'.$c_date.'</td>
               	<td>'.$final_scat_array[$c_apply_for].'
               	<input type="hidden" id="cert_for'.$r_id.'" value="'.$final_scat_array[$c_apply_for].'">
               	</td>
               	<td>'.$status_name_array[$c_status].'</td>
               	<td><button type="button" class="btn btn-sm btn-danger padding_8 cbtn_'.$r_id.'" title="Approve" onClick="callApprove(\'approve_count_'.$counter.'\')" id="c_submit_'.$r_id.'" > Approve / Reject</button><button type="button" class="btn btn-sm btn-danger padding_8 cbtn_'.$r_id.'"  onClick="callClose(\''.$r_id.'\')" id="c_close_'.$r_id.'" style="display:none;"> Close</button></td>
                <td>
                <button type="button" class="btn btn-sm btn-info padding_8 cbtn_'.$r_id.'"  onClick="callPrint(\''.$r_id.'\')" id="c_print_'.$r_id.'" style="display:none;"> Print</button>
                <span class="text-danger" id="c_info_'.$r_id.'">'.(trim($certificate_content)?'<button type="button" class="btn btn-sm btn-info padding_8"  onClick="callPrint(\''.$r_id.'\')"  > Print</button>':'').'</span></td>
                </tr>';


               $counter++;
               }
               echo '</table>';
             }
             else {
               echo "<p class='text-danger'> No data found...</p>";
             }


               ?>
            </div>
            </div>
            </div>
            <?PHP }
            else { ?>
            </div>
            <?PHP } ?>
            <div class="form-group ">
            <div class="col-sm-12">
            <div  class="text-center">
             <?PHP echo  $pagenation_details[0]; ?>
                       </div>
           </div>
</div>

          </div>
    </div>
          </section>
          </div></div>
        </div>


            <div class="col-sm-3">

              <section class="panel">
              <header class="panel-heading">
              Report
              </header>
              <div class="panel-body">
              <div class="col-sm-12">
              <div class="form">


              <div class="form-group" id="sResult_pane">

                <table cellpadding="0" cellspacing="0" border="0" width="100%"  class="table table-bordered" >
                  <?PHP
                   $sql_report=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT status, count(status) FROM certificate_receipt_tb WHERE del=1 GROUP BY status order by status ASC");
                   $status_array=array();
                   $total_req=0;
                   while(($row_report=mysqli_fetch_array($sql_report))!=false)
                   {
                     $status_id=$row_report[0];
                     $status_count=$row_report[1];
                     $status_array[$status_id]=$status_count;
                     $total_req+=$status_count;
                   }
                   echo '
                   <tr><td>Total</td><td>'.$total_req.'</td></tr>
                   <tr><td>Approve</td><td>'.($status_array[1]+0).'</td></tr>
                   <tr><td>Pending</td><td>'.($status_array[0]+0).'</td></tr>
                   <tr><td>Rejected</td><td>'.($status_array[2]+0).'</td></tr>';

                  ?>

              </table>
              </div>

              </div>
              </div>
              </div>
              </section>
            </div>
  </form>
  <?PHP echo $approve_content_data ?>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'] ?>
   <script type="text/javascript">
//     $(document).ready(function(){
//       resetCalendar();
//   });

//   function resetCalendar(){
//       // Destroy previous datepicker instance to avoid conflicts
//       $('#train_from_date').datepicker('destroy'); 

//       // Reinitialize datepicker
//       $('#train_from_date').datepicker({
//           format: "dd-mm-yyyy",
//           weekStart: 1,
//           autoclose: true, // Corrected
//           todayHighlight: true, // Corrected
//           startView: 0
//       });
//   }

 $(document).ready(function(){
      $("#train_from_date").datepicker({
          dateFormat: "dd-mm-yy",
          maxDate: 0
      });
  });
  
   
   setDatepicker("#from_date","#to_date");
   
   
   
    // $("#train_from_date").datepicker();
  
   
function callApprove(appid)
{
 $("#approve_content_data").html($("#"+appid).val());
   $("#myModal2").modal("show");
}
function callApproveSubmit()
{
 var dataString = $("#signupForm").serialize();
 var req_id=$("#rid").val();
 $("#myModal2").modal("hide");
 $("#approve_content_data").html("");
 if(req_id){
 dataString=dataString+"&req_id="+req_id+"&flag=1";
 $('.cbtn_'+req_id).css('display','none');
 $('#c_info_'+req_id).html('Processing...');

 $.ajax({
   type: "POST",
   url: "certificate_approve_more.php",
   data: dataString,
   cache:false,
   async: false,
   success:function(responseText)
   {
   var obj = JSON.parse(responseText);
   if(obj[0]==1)
   {
      $('#c_info_'+req_id).html('');
      $('#c_close_'+req_id).css('display','block');
      if(obj[1]==1 && obj[2]!='')
      {
        $('#c_print_'+req_id).css('display','block');
        $('#print_content_'+req_id).html(obj[2]);
        callPrint(req_id);
      }
   }
   else {
     $('#c_submit_'+req_id).css('display','block');
     $('#c_info_'+req_id).html('try later...');
   }
   }
 });
 }
}
function callPrint(req_id)
{
  var content=document.getElementById('print_content_'+req_id).value;
  var cert_for=document.getElementById('cert_for'+req_id).value;
//   console.log(cert_for);
  var pwin=window.open('','print_content',"scrollbars=yes");
  pwin.document.open();
  
  if(cert_for=='ATTEMPT CERTIFICATE' || cert_for=='MDS ATTEMPT CERTIFICATE')
  {
      pwin.document.write('<html><link href="css/bonafide.css?v=<?PHP echo date('dmhi'); ?>'+req_id+'" rel="stylesheet" type="text/css" /><style>body {font-family: "Times New Roman", Times, serif; margin: 20px; padding: 20px;} .certificate { padding: 20px; max-width: 800px; margin: auto;margin-top:40px} h2 {text-align: center; text-decoration: underline;} table {width: 100%;border: 2px solid black; border-collapse: collapse; margin-top: 20px;} th, td {border: 2px solid black; padding: 5px;text-align: center; } th {background-color: #f2f2f2;} .footer {margin-top: -30px; text-align: right;} .footer1 {margin-top: 100px; text-align: left;}.text_leftt{text-align: left;}</style> <body onload="window.print()">'+content+'</body></html>');
  }
  else
  {
    pwin.document.write('<html><link href="css/bonafide.css?v=<?PHP echo date('dmhi'); ?>'+req_id+'" rel="stylesheet" type="text/css" /><body onload="window.print()">'+content+'</body></html>');  
  }
  
  pwin.document.close();
  setTimeout(function(){},10000);
}
function callClose(req_id)
{
$('#app_row_'+req_id).css("display","none");
}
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

function transferCheck()
{
    let checkbox = document.getElementById("transfered");

     let elements = document.getElementsByClassName("transfer");
     
     if(!checkbox.checked)
     {
         document.getElementById("transfer_year").value="";
         document.getElementById("transfer_from").value="";
     }

    for (let i = 0; i < elements.length; i++) {
        elements[i].style.display = checkbox.checked ? "" : "none";
    }
}

   </script>

  </body>
</html>
