<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$file = file_get_contents('assets/json/uploadconfig.json', true);
$output_config=(array) json_decode($file, true);
$attachment_config=array(); 
$images_config=array();
$images_config=$output_config['images'];
$images_config_label = join($images_config,", ");

if($_SERVER['REQUEST_METHOD']=='POST')
{
  $ref_committee_id=$_POST['committee_title'];
 
}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

$current_date=date('Y-m-d');

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker']; ?>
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
			   <!-- Popup message-->
         <div id="top_notification"><div class="top_notification_message"><?PHP echo $report; ?></div></div>

                  <div class="col-lg-12"><section class="panel">
                       <div class="panel-body">

						  <div class="form">
                     <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >
<div class="modal fade" id="myModal2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
                                  <div class="modal-dialog">
                                      <div class="modal-content">
                                          <div class="modal-header">
                                              <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                              <h4 class="modal-title">Confirm</h4>
                                          </div>
                                          <div class="modal-body">

                                              Are you sure to delete...

                                          </div>
                                          <div class="modal-footer">
                                              <button data-dismiss="modal" class="btn btn-default" type="button">Close</button>
											  <input type="hidden" id="confirm" name="confirm" value=""/>
                                              <button class="btn btn-warning" type="submit" value="Confirm" name="delete" >Confirm</button>
                                          </div>
                                      </div>
                                  </div>
                              </div>
                    <div class="form-group ">
                   		 <label for="committee_title" class="control-label col-sm-2"> Committee  <span class="text-danger">*</span></label>
                   		 <div class="col-sm-3"> <select name="committee_title"  class="form-control" id="committee_title" onchange="this.form.submit();">
                   		     <option value="">--Select--</option>
                   		     <?PHP 
                   		        $ref_cmt_id='';
                   		        $f_cd=array();
                   		     	$sql='SELECT * FROM  t_committee WHERE del=1 ORDER BY title ASC';
                                $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql); 
                                while(($rows=mysqli_fetch_array($result))!=false)
                                {
                                    $p_id = $rows['id'];
                                    $p_title= $rows['title']; 
                                    $p_title=stripslashes($p_title);
                                    if($ref_committee_id==$p_id){
                                        $ref_cmt_id=$p_id;
                                        $f_cd=$rows;
                                        echo '<option value="'.$p_id.'" selected>'.$p_title.'</option>';
                                    }
                                    else{ 
                                        echo '<option value="'.$p_id.'"  >'.$p_title.'</option>';
                                    } 
                                }
                   		     ?>
                   		     </select>
                   		 </div><div class="col-sm-3">
                   		 <input name="Submit" type="submit" class="btn btn-primary"  value="Go" />
                   		  <?PHP if($ref_cmt_id){ ?> &nbsp; 
                   		 <input name="Submit2" type="button" class="btn btn-info" id="Submit" onclick="callPrintContent('committee_details_span','0','')" value="Print" />
                   		  <?PHP } ?>
                   		  </div>
                    </div>  
					 <?PHP if($ref_cmt_id){ 
					  
                        $p_id = $f_cd['id'];
                        $p_title= $f_cd['title'];
                        $p_description= $f_cd['description'];
                        $p_category= explode(',',$f_cd['c_category']);
                        $attachment= $f_cd['c_logo']; 
                        $p_description = stripslashes($p_description);
                        
                        $sql_section = 'SELECT * FROM  t_client_master WHERE del=1  ORDER BY client_name ASC';
            			$event_cat_array = array();
            			$result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
            			while (($row_section = mysqli_fetch_array($result_section)) != false) {
            				$c_id = $row_section['id'];
            				$category_name = $row_section['client_name'];
            				$category_name = stripslashes($category_name);
            				$event_cat_array[$c_id] = $category_name;
            			}
            			
            			 $sql_section='SELECT * FROM  master_setup WHERE category="Committee Designation"  AND del=1 ORDER BY category_order ASC';
                        $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section); 
                        $designation_array=array();
                        while(($row_section=mysqli_fetch_array($result_section))!=false)
                	   {
                		    $s_id=$row_section['id'];
                			$category_name=$row_section['category_name'];
                			$category_name=stripslashes($category_name); 
                			$designation_array[$s_id]=$category_name;
                	   }
       
                        $sql_search="SELECT * FROM staff_profile_tb WHERE del=1   ORDER BY staff_id ASC";
                        $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search); 
                        $staff_name_array=array();
                        while(($row_search=mysqli_fetch_array($result_search))!=false)
                        {
                        $st_id=$row_search['id'];
                        $staff_id=$row_search['staff_id'];
                        $staff_name=$row_search['staff_name'];
                        $staff_initial=$row_search['staff_initial'];
                        $staff_title=$row_search['staff_title'];
                        
                        $st_id=stripslashes($st_id);
                        $staff_id=stripslashes($staff_id);
                        $staff_name=stripslashes($staff_name);
                        $staff_initial=stripslashes($staff_initial);
                        $staff_title=stripslashes($staff_title);
                        $staff_name='<strong>'.$staff_id.'</strong><br>'.trim($staff_title.' '.$staff_name.' '.$staff_initial);  
                		$staff_name_array[$st_id]=$staff_name;
                		$staff_image_array[$st_id]=$staff_id;
                        }
                    
            			
            			$category_list='';
            			foreach($p_category as $cid){
            			    $category_list.=$event_cat_array[$cid].', ';
            			}
            			$category_list=($category_list?substr($category_list,0,-2):''); 
            			$logo_link='';
            			if($attachment) $logo_link="<img src='files/committee/".$attachment."' width='100' />";
            			
        			 
                        echo '<div id="committee_details_span">
                        <div style="width:980px"> 
                            <div style="width:100%;">
                               <div style="float:left; width:70%;">
                                <h3 style="padding:0px; margin:0px; margin-bottom:5px;">'.$p_title.'</h3>
                                <p style="padding:0px; margin:0px;"><small>'.$category_list.'</small></p> 
                                </div>
                               <div style="float:left; width:30%;">
                                '.$logo_link.'
                                </div>
                            </div>  
                                '.$p_description.' 
                                <div style="clear:both; width:100%">
                            ';
                            
                             $sql_search="SELECT * FROM t_committee_member WHERE del=1 AND committee_id='$p_id' AND 
                             from_date<='$current_date' AND (to_date>='$current_date' OR to_date='0000-00-00') ORDER BY s_order ASC";
                             $result_search=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
                             if(mysqli_num_rows($result_search)>0)
                             {
                             $ecounter=0;
                             while(($row_search=mysqli_fetch_array($result_search))!=false)
                             {
                             $e_id=$row_search['id'];
                             $e_staff_id=$row_search['staff_id'];
                             $e_designation=$row_search['designation'];
                             $e_from_date=$row_search['from_date'];
                             $e_to_date=$row_search['to_date'];
                             $e_sorder=$row_search['s_order'];
                                     
                             $e_staff_id=stripslashes($e_staff_id);
                             $e_designation=stripslashes($e_designation);
                            
                             $staff_name=$staff_name_array[$e_staff_id];
                             $staff_image=$staff_image_array[$e_staff_id];
                             $staff_designation=$designation_array[$e_designation];
                             $file_name='';
                             
                             $file_name1="files/staff_idcard/".strtoupper(strtolower($staff_image)).".png";
                             $file_name2="files/staff_idcard/".strtoupper(strtolower($staff_image)).".JPG";
                             if(file_exists($file_name1))
                             $file_name='<img src="'.$file_name1.'" width="100%" height="160px" />';
                             else if(file_exists($file_name2))
                             $file_name='<img src="'.$file_name2.'" width="100%" height="160px" />';
                             
                             
                              
                              
                            
                             echo '<div style="width:170px; height:250px; margin:5px; border:solid 1px #000; float:left; padding:3px;">
                                <div style="width:100%; float:left; height:165px;">'.$file_name.'</div>
                                <p style="text-align:center; padding:0px; margin:0px; padding-bottom:5px; font-size: 14px; line-height:15px;">'.$staff_name.'</p> 
                                <p style="text-align:center; padding:0px; margin:0px; font-size: 14px; line-height:15px;"><strong>'.$staff_designation.'</strong></p>
                            </div>';
                            
                             $ecounter++;
                             }
                            }
                          echo '</div></div></div>';
                            
                    ?>
					 
					 
					 
					  
                <?PHP } ?>
                                  </form>
                              </div>
						  <?PHP   echo $report ?>
						   </div>
                      </section></div>    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
  
 <textarea id="c_name_str" style="display:none;"><?PHP echo $staff_name_str ?></textarea> 
 <textarea id="c_designation_str" style="display:none;"><?PHP echo $designation_str ?></textarea>
<span id="update_script">  </span>
 
   <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker'];?>
 <script>
     
function ex_subject_addRow()
{
	var tbl = document.getElementById('ex_mySampleTable');
	var lastRow = tbl.rows.length;
	var iteration = lastRow;
	var row = tbl.insertRow(lastRow);
	row.style.verticalAlign ='top';
	row.style.height ='30px';

	var i=iteration-1;
	var cellTwo = row.insertCell(0);
	cellTwo.innerHTML='<input name="s_order[]" id="s_order[]" class="form-control" type="text" value="'+iteration+'" maxlength="3"  />'; 

	var cellTwo = row.insertCell(1);
	cellTwo.innerHTML='<select name="staff_id[]" id="staff_id[]" class="form-control" ><option value="">--Select--</option>'+document.getElementById('c_name_str').value+'</select>';

	var cellTwo = row.insertCell(2); 
	cellTwo.innerHTML='<select name="designation[]" id="designation[]" class="form-control" ><option value="">--Select--</option>'+document.getElementById('c_designation_str').value+'</select>';

	var cellTwo = row.insertCell(3);
	cellTwo.innerHTML='<input name="from_date[]" id="from_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10"  />';

	var cellTwo = row.insertCell(4);
	cellTwo.innerHTML='<input name="to_date[]" id="to_date_'+i+'" class="form-control calendar" type="text" size="10" maxlength="10"  />';
  
  var cellTwo = row.insertCell(5);
  setDatepicker("#from_date_"+i,"#to_date_"+i);

}


function callDatepicker()
{
  var from_date=document.getElementsByName('from_date[]');
  for(var i=0;i<from_date.length;i++)
  setDatepicker("#from_date_"+i,"#to_date_"+i);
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

 <?PHP if($ref_cmt_id) echo ' $(document).ready(function() { callDatepicker() }); '; ?>
 </script>
  </body>
</html>
