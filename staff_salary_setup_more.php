<?PHP
session_start();
if(empty($_SESSION['empusername_login'])){
header("location:logout");
exit;   // stop here: without exit the script went on and returned employee salary / bank details to requests without a session
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('widget.php');
require_once(dirname(__FILE__) . '/page_gate.php');
cis_admin_page_gate('staff_salary_setup.php');   // AJAX endpoint (and include) of that page: same menu permission, checked before flags 1-4 run (the gate exits when denied)
require_once(dirname(__FILE__) . '/payroll_statutory_lib.php');
if($_SERVER['REQUEST_METHOD']=="GET")
{
$flag=$_GET['flag'];
$search_str=$_GET['search_str'];
if($flag==1)
{
echo searchByStaffId($search_str, 1, '');
}
else if($flag==2)
{
echo searchByStaffId($search_str, 2, '');
}
else if($flag==3)
{
echo searchByStaffId($search_str, 3, '');
}
else if($flag==4)
{
$s_id=$_GET['sid'];
$student_subject_details=staff_profile_details($s_id);
if($student_subject_details=='')
$student_subject_details="<p class='wrong'>No details found...</p>";
echo $student_subject_details;
}
}


function searchByStaffId($search_input, $soption, $student_id)
{
  $sql_sub='';
  $sql_params=array();
	// $search_input is bound as a parameter below (previously addslashes() inside quoted literals)
  if($soption==2 && $search_input)
  {
  $search_input_temp=explode(',',$search_input);
  for($i=0;$i<sizeof($search_input_temp);$i++)
  {
  $search_input_temp[$i]=trim($search_input_temp[$i]);
  if($search_input_temp[$i]!='')
  {
  $search_input_list.= ' staff_id=? OR';
  $sql_params[]=$search_input_temp[$i];
  }
  }
  if($search_input_list)
  {
  $search_input_list=substr($search_input_list,0,-2);
  $search_input_list=" AND ( $search_input_list ) ";
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_id ASC, staff_name ASC, staff_initial ASC";
  }
  }
  else if($soption==1 && $search_input)
  {
  $search_input_list= ' AND staff_name LIKE ? ';
  $sql_params[]='%'.$search_input.'%';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  else if($soption==3 && $search_input)
  {
  $search_input_list= ' AND job_category LIKE ? ';
  $sql_params[]='%'.$search_input.'%';
  $sql_sub="SELECT * FROM staff_profile_tb WHERE del=1 AND (releaving_date ='0000-00-00' OR releaving_date>DATE(NOW())) $search_input_list ORDER BY staff_name ASC, staff_initial ASC";
  }
  $student_subject_details='';
  if($sql_sub)
  {
  $stmt_sub=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], $sql_sub);   // search values are bound parameters (all compared as text, as the quoted literals were)
  if($sql_params) mysqli_stmt_bind_param($stmt_sub, str_repeat('s', count($sql_params)), ...$sql_params);
  mysqli_stmt_execute($stmt_sub);
  $result_sub=mysqli_stmt_get_result($stmt_sub);
  $staff_name_details=array();
  $subject_details_array=array();
  $f_fill=0;
  while(($row_section=mysqli_fetch_array($result_sub))!=false)
    {
        $s_id=$row_section['id'];
  			$staff_id=$row_section['staff_id'];
  			$staff_title=$row_section['staff_title'];
  			$staff_name=$row_section['staff_name'];
  			$staff_initial=$row_section['staff_initial'];

				if($staff_title)$staff_title.='. ';
  			$staff_name=stripslashes(trim($staff_title.$staff_name.' '.$staff_initial));

        $st_color='';
        if($student_id==$s_id)
        {
        $student_subject_details=staff_profile_details($s_id);
        $st_color=' style="color:#7AB12C;"';
        $f_fill=1;
        }

        $st_class='filled';
        if(mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM salary_tb WHERE del=1 AND staff_id='$s_id' AND (to_date>=DATE(NOW()) OR to_date='0000-00-00')"))==0){
        $st_class='pending';
        if($st_color=='')
        $st_color=' style="color:#FF0000;"';
        }
        if($staff_name_details[$st_class]['id']=='')
        {
          $staff_name_details[$st_class]['id']=$s_id;
          $staff_name_details[$st_class]['name']=$staff_id.' - '.$staff_name;
        }
        else{
  			$subject_details_array[$st_class].='<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result'.($st_class=='pending'?' pending':'').'" '.$st_color.' >'.$staff_id.' - '.$staff_name.'</button>';
        }
    }
    $st_class='';
    if($staff_name_details['pending']['id']!='')
    {
      $s_id=$staff_name_details['pending']['id'];
      $s_name=$staff_name_details['pending']['name'];
      $st_color=' style="color:#FF0000;"';
      if($f_fill==0){
      $student_subject_details=staff_profile_details($s_id);
      $st_color=' style="color:#7AB12C;"';
      $f_fill=1;
      }
      $subject_details.='<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result pending" '.$st_color.' >'.$s_name.'</button>';
    }
    $subject_details.=$subject_details_array['pending'];
    if($staff_name_details['filled']['id']!='')
    {
      $s_id=$staff_name_details['filled']['id'];
      $s_name=$staff_name_details['filled']['name'];
      $st_color='';
      if($f_fill==0){
      $student_subject_details=staff_profile_details($s_id);
      $st_color=' style="color:#7AB12C;"';
      $f_fill=1;
      }
      $subject_details.='<button type="button" onclick="getStaff(\''.$s_id.'\')" id="st_'.$s_id.'" class="btn_result" '.$st_color.' >'.$s_name.'</button>';
    }
    $subject_details.=$subject_details_array['filled'];
  }
  if($student_subject_details=='')
  $student_subject_details="<p class='text-danger'>No details found...</p>";
  return $subject_details."^^^^^".$student_subject_details;
}


function staff_profile_details($s_id)
{
$s_id=(int)$s_id;   // flag=4 passes the request value sid: staff ids are integers; the salary_tb lookups further down reuse $s_id
$stmt_stu=mysqli_prepare($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM staff_profile_tb WHERE del=1 and id=?");
mysqli_stmt_bind_param($stmt_stu, 'i', $s_id);
mysqli_stmt_execute($stmt_stu);
$result_stu=mysqli_stmt_get_result($stmt_stu);

if(mysqli_num_rows($result_stu)>0)
{
  $row_search=mysqli_fetch_array($result_stu);
  $st_id=$row_search['id'];
  $staff_id=$row_search['staff_id'];
  $staff_name=$row_search['staff_name'];
  $staff_initial=$row_search['staff_initial'];
  $staff_title=$row_search['staff_title'];
  $att_category=$row_search['att_category'];

  $b_ac_no=$row_search['b_ac_no'];
  $b_ac_name =$row_search['b_ac_name'];
  $b_name =$row_search['b_name'];
  $b_branch=$row_search['b_branch'];
  $b_ifsc=$row_search['b_ifsc'];
  $s_pan_no=$row_search['pan_no'];
  $s_pf_ac_no=$row_search['pf_ac_no'];
  $s_pf_uan=$row_search['pf_uan'];
  $s_esi_no=$row_search['esi_no'];
  
    
  
    


  $st_id=stripslashes($st_id);
  $staff_id=stripslashes($staff_id);
  $staff_name=stripslashes($staff_name);
  $staff_initial=stripslashes($staff_initial);
  $staff_title=stripslashes($staff_title);
  if($staff_title)$staff_title.='. ';

  $b_ac_no=stripslashes($b_ac_no);
  $b_ac_name=stripslashes($b_ac_name);
  $b_name=stripslashes($b_name);
  $b_branch=stripslashes($b_branch);
  $b_ifsc=stripslashes($b_ifsc);
  $s_pan_no=stripslashes($s_pan_no);
  $s_pf_ac_no=stripslashes($s_pf_ac_no);
  $s_pf_uan=stripslashes($s_pf_uan);
  $s_esi_no=stripslashes($s_esi_no);
 

  $path1="files/staff_idcard/".$staff_id.".png";
  if(file_exists($path1))
  $student_photo_link="<img src='$path1' width=80 height=100 />";

  $ptStr=array('b_pay' => 1, 'b_margin' => 1, 'hra' => 1, 'da' => 1, 'ma' => 1, 'ca' => 1, 'pf' => 1, 'esi' => 1);

   $sql_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM basic_setup_payroll_tb WHERE del=1 AND id="'.$att_category.'" ');
   if(mysqli_num_rows($sql_cat)>0){
   $rows_cat = mysqli_fetch_array($sql_cat);

   $ptStr['b_pay']=$rows_cat['basic_pay'];
   $ptStr['b_margin']=$rows_cat['basic_margin'];
   $ptStr['hra']=$rows_cat['hra_allowance'];
   $ptStr['da']=$rows_cat['d_allowance'];
   $ptStr['spl']=$rows_cat['spl_allowance'] ?? 0;   // Special Allowance flag (database_updates/005)
   $ptStr['ma']=$rows_cat['m_allowance'];
   $ptStr['ca']=$rows_cat['c_allowance'];
   $ptStr['pf']=$rows_cat['pf_calculation'];
   $ptStr['esi']=$rows_cat['esi_calculation'];

   }

if($ptStr['b_pay']==1)$ptStr['b_pay']='text'; else $ptStr['b_pay']='hidden';
if($ptStr['b_margin']==1)$ptStr['b_margin']='text'; else $ptStr['b_margin']='hidden';
if($ptStr['hra']==1)$ptStr['hra']='text'; else $ptStr['hra']='hidden';
if($ptStr['da']==1)$ptStr['da']='text'; else $ptStr['da']='hidden';
if($ptStr['spl']==1)$ptStr['spl']='text'; else $ptStr['spl']='hidden';
$spl_col=cis_spl_columns_exist()['salary'] && cis_spl_columns_exist()['policy'];   // the Special Allowance column exists only after database_updates/005
if($ptStr['ma']==1)$ptStr['ma']='text'; else $ptStr['ma']='hidden';
if($ptStr['ca']==1)$ptStr['ca']='text'; else $ptStr['ca']='hidden';
if($ptStr['pf']==1)$ptStr['pf']='checkbox'; else $ptStr['pf']='hidden';
if($ptStr['esi']==1)$ptStr['esi']='checkbox'; else $ptStr['esi']='hidden';

$hd_input_value='
<input id="t_bp" type="hidden" value="'.$ptStr['b_pay'].'"/>
<input id="t_bm" type="hidden" value="'.$ptStr['b_margin'].'"/>
<input id="t_hra" type="hidden" value="'.$ptStr['hra'].'"/>
<input id="t_da" type="hidden" value="'.$ptStr['da'].'"/>'.($spl_col?'<input id="t_spl" type="hidden" value="'.$ptStr['spl'].'"/>':'').'
<input id="t_ma" type="hidden" value="'.$ptStr['ma'].'"/>
<input id="t_ca" type="hidden" value="'.$ptStr['ca'].'"/>
<input id="t_pf" type="hidden" value="'.$ptStr['pf'].'"/>
<input id="t_esi" type="hidden" value="'.$ptStr['esi'].'"/>
';


  ////////////////////////////////Admission //////////////////////////////
  $final_student_profile='  <div class="row"><div class="col-sm-12 student_container2">
'.$hd_input_value.'
<section class="panel">
  <header class="panel-heading">
  Staff
  </header>
  <div class="panel-body">
  <div class="form">
  <div class="form-group ">
     <div class="col-sm-6">
     <div class="form-group ">
    <label class="control-label col-sm-4">
      Name
    </label>
    <div class="col-sm-7">
       '.trim($staff_title.$staff_name.' '.$staff_initial).' | '.$staff_id.'
    </div>
    </div>

    <div class="form-group ">
    <label  for="pan_no" class="control-label col-sm-4">
    PAN No.
    </label>
    <div class="col-sm-5">
      <input name="pan_no" type="text" class="form-control" id="pan_no" value="'.$s_pan_no.'"  maxlength="70" />
    </div>
    </div>

    <div class="form-group ">
    <label  for="b_ac_no" class="control-label col-sm-4">
    Bank  A/c No.
    </label>
    <div class="col-sm-5">
       <input name="b_ac_no" type="text"  class="form-control" id="b_ac_no"  maxlength="255"  value="'.$b_ac_no.'" />
    </div>
    </div>

    </div>
    <div class="col-sm-6 text-center">
      '.$student_photo_link.'
    </div>
        </div>
     

       <div class="form-group ">
       <label for="b_ac_name" class="control-label col-sm-2">
       A/c Name
     </label>
     <div class="col-sm-3">
     <input name="b_ac_name" type="text" class="form-control" id="b_ac_name" maxlength="70" value="'.$b_ac_name.'" />
     </div>
     <label  for="b_branch" class="control-label col-sm-2">
     Branch
     </label>
     <div class="col-sm-3">
      <input name="b_branch" type="text" class="form-control" id="b_branch" value="'.$b_branch.'"  maxlength="70" />
     </div>

       </div>

       <div class="form-group "> 
       <label for="b_name" class="control-label col-sm-2">
       Bank Name
       </label>
       <div class="col-sm-3">
       <select name="b_name" id="b_name"  class="form-control"  ><option value=""  >--Select--</option>';

       $sql_b=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  edu_setup_tb WHERE category="Bank"  AND del=1 ORDER BY category_order ASC');
       while(($row_b=mysqli_fetch_array($sql_b))!=false)
       {
                 $b_id=$row_b['id'];
                 $b_category_name=$row_b['category_name'];
                 $b_category_sname=$row_b['category_sname'];
                 $b_sub_category=$row_b['sub_category'];
                 $b_category_name=stripslashes($b_category_name);
                 $b_category_sname=stripslashes($b_category_sname);
                 $b_sub_category=stripslashes($b_sub_category);

            if($b_name==$b_id)
            $final_student_profile.="<option value='$b_id'  selected>".htmlentities($b_category_name,ENT_QUOTES)."</option>";
            else
            $final_student_profile.="<option value='$b_id' >".htmlentities($b_category_name,ENT_QUOTES)."</option>";
       }

       $final_student_profile.=' </select>
       </div>

       <label for="b_ifsc" class="control-label col-sm-2">
       IFSC Code
       </label>
       <div class="col-sm-3">
       <input name="b_ifsc" type="text" class="form-control" id="b_ifsc" value="'.$b_ifsc.'"  maxlength="70"/>
       </div>
       </div>

  <div class="form-group ">
       <label for="bpfa_no"  class="control-label col-sm-2">
          PF Acc.No.
       </label>
       <div class="col-sm-3">
      <input name="pfa_no" type="text" class="form-control" id="pfa_no" value="'.$s_pf_ac_no.'"  maxlength="70" />
       </div>
  <label for="bpfa_no"  class="control-label col-sm-2">
          PF UAN
       </label>
       <div class="col-sm-3">
      <input name="pf_uan" type="text" class="form-control" id="pf_uan" value="'.$s_pf_uan.'"  maxlength="70" />
       </div> 
       </div>
       
        <div class="form-group ">
       <label for="esi_no"  class="control-label col-sm-2">
          ESI Number
       </label>
       <div class="col-sm-3">
      <input name="esi_no" type="text" class="form-control" id="esi_no" value="'.$s_esi_no.'"  maxlength="70" />
       </div>
       </div>
   
       
          </div>
  </div>
  </section>
  </div></div>';
 ////////////////////////////////Register //////////////////////////////
 $final_student_profile.='<div class="row"><div class="col-sm-12">
 <section class="panel">
 <header class="panel-heading">
 Salary
 </header>
 <div class="panel-body">
 <div class="form">




  <div class="form-group ">
    <div class="col-sm-12">
    <table cellpadding="3" cellspacing="0" id="ex_mySampleTable" class="table-bordered">
<tr bgcolor="#DDDDDD">
<td width="5%" align="center" height="35">S.No.</td>
<td width="10%" align="center">From</td>
<td width="10%" align="center">To</td>
<td width="2%" align="center">PF</td>
<td width="2%" align="center">ESI</td>

<td width="10%" align="center">Basic Pay</td>
<td width="10%" align="center">Academic Grade Pay</td>

<td width="10%" align="center">DA</td>
'.($spl_col?'<td width="10%" align="center">Spl. Allowance</td>
':'').'<td width="10%" align="center">HRA</td>
<td width="10%" align="center">Ph.D Allowance</td>
<td width="10%" align="center">Conveyance</td>
<td width="10%" align="center">Gross Wages</td>
<td width="10%"> </td>
</tr>';

 $sql_group="SELECT * FROM salary_tb  WHERE del=1 AND staff_id='$st_id' ORDER BY from_date ASC";
 $result_group=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_group);
 if(mysqli_num_rows($result_group)>0)
 {
 $ecounter=0;
 while(($row_group=mysqli_fetch_array($result_group))!=false)
 {
 $g_id=$row_group['id'];
 $g_from_date=$row_group['from_date'];
 $g_to_date=$row_group['to_date'];

 $g_basic_pay=$row_group['basic_pay'];
 $g_basic_margin=$row_group['basic_margin'];
 $g_d_allowance=$row_group['d_allowance'];
 $g_spl_allowance=$row_group['spl_allowance'] ?? 0;
 $g_hra_allowance=$row_group['hra_allowance'];
 $g_m_allowance=$row_group['m_allowance'];
 $g_c_allowance=$row_group['c_allowance'];
 $g_total_amount=$row_group['total_amount'];
 $g_pf_calculation=$row_group['pf_calculation'];
 $g_esi_calculation=$row_group['esi_calculation'];

 if($g_from_date && $g_from_date!='0000-00-00')
 $g_from_date=date('m-Y',strtotime($g_from_date));
 else
 $g_from_date='';

 if($g_to_date && $g_to_date!='0000-00-00')
 $g_to_date=date('m-Y',strtotime($g_to_date));
 else
 $g_to_date='';

 if($ptStr['b_pay']=='hidden')$g_basic_pay=0;
 if($ptStr['b_margin']=='hidden')$g_basic_margin=0;
 if($ptStr['hra']=='hidden')$g_hra_allowance=0;
 if($ptStr['da']=='hidden')$g_d_allowance=0;
 if($ptStr['spl']=='hidden')$g_spl_allowance=0;
 if($ptStr['ma']=='hidden')$g_m_allowance=0;
 if($ptStr['ca']=='hidden')$g_c_allowance=0;
 if($ptStr['pf']=='hidden')$g_pf_calculation=0;
 if($ptStr['esi']=='hidden')$g_esi_calculation=0;



 $final_student_profile.='<tr>
 	  <td height="30" valign="middle" nowrap="nowrap">'.($ecounter+1).'</td>
 	   <td valign="middle"> <input name="g_id[]" id="g_id[]" type="hidden" value="'.$g_id.'" />
        <input name="from_date[]" id="from_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="mm-yyyy"  value="'.$g_from_date.'" readonly /></td>

 	   <td align="center"><input name="to_date[]" id="to_date_'.$ecounter.'" class="form-control calendar" type="text" maxlength="10" placeholder="mm-yyyy"  value="'.$g_to_date.'" readonly /></td>

        <td align="center"> <input name="pf_calculation['.$ecounter.']"  type="'.$ptStr['pf'].'"  value="'.($ptStr['pf']=='checkbox'?1:'').'" '.($g_pf_calculation==1?'checked':'').'  /> </td>

        <td align="center"> <input name="esi_calculation['.$ecounter.']"  type="'.$ptStr['esi'].'"  value="'.($ptStr['esi']=='checkbox'?1:'').'" '.($g_esi_calculation==1?'checked':'').'  /> </td>

        <td align="center"> <input name="basic_pay[]" class="form-control dtime" type="'.$ptStr['b_pay'].'" maxlength="10" value="'.$g_basic_pay.'" onkeyup="validateamount(this); callTotal('.$ecounter.');" autocomplete="off" /> </td>

        <td align="center"> <input name="basic_margin[]" class="form-control dtime" type="'.$ptStr['b_margin'].'" maxlength="10" value="'.$g_basic_margin.'" onkeyup="validateamount(this); callTotal('.$ecounter.');" autocomplete="off" /> </td>

 	   <td align="center"> <input name="d_allowance[]" class="form-control dtime" type="'.$ptStr['da'].'" maxlength="10" value="'.$g_d_allowance.'" onkeyup="validateamount(this); callTotal('.$ecounter.');" autocomplete="off" /> </td>

	   '.($spl_col?'<td align="center"> <input name="spl_allowance[]" class="form-control dtime" type="'.$ptStr['spl'].'" maxlength="10" value="'.$g_spl_allowance.'" onkeyup="validateamount(this); callTotal('.$ecounter.');" autocomplete="off" /> </td>':'').'

 	   <td align="center"> <input name="hra_allowance[]" class="form-control dtime" type="'.$ptStr['hra'].'" maxlength="10" value="'.$g_hra_allowance.'" onkeyup="validateamount(this); callTotal('.$ecounter.');" autocomplete="off" /> </td>

 	   <td align="center"> <input name="m_allowance[]" class="form-control dtime" type="'.$ptStr['ma'].'" maxlength="10" value="'.$g_m_allowance.'" onkeyup="validateamount(this); callTotal('.$ecounter.');" autocomplete="off" /> </td>

 	   <td align="center"> <input name="c_allowance[]" class="form-control dtime" type="'.$ptStr['ca'].'" maxlength="10" value="'.$g_c_allowance.'" onkeyup="validateamount(this); callTotal('.$ecounter.');" autocomplete="off" /> </td>

 	   <td align="center"> <input name="total_amount[]" class="form-control dtime" type="text" maxlength="10" value="'.$g_total_amount.'" readonly /> </td>

        <td> <a class="btn btn-sm btn-danger padding_8" title="Trash"  data-toggle="modal" href="#myModal2" onClick="document.getElementById(\'confirm\').value=\''.$g_id.'\'"><i class="icon-trash " ></i></a> </td>
       </tr>';
 $ecounter++;
 }
 }
 else
 {
   $temp_day_str='';
  foreach($days as  $d_label)
  {
  $temp_day_str.='<option value="'.$d_label.'" >'.ucwords($d_label).'</option>';
  }

 $final_student_profile.='<tr>
 	  <td height="30" valign="middle" nowrap="nowrap">1</td>

     <td valign="middle" nowrap="nowrap">
     <input name="from_date[]" id="from_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="mm-yyyy" readonly  /></td>

     <td align="center" nowrap="nowrap"><input name="to_date[]" id="to_date_0" class="form-control calendar" type="text" maxlength="10" placeholder="mm-yyyy" readonly  /></td>

     <td align="center"> <input name="pf_calculation[0]"  type="'.$ptStr['pf'].'"  value="'.($ptStr['pf']=='checkbox'?1:'').'"  /> </td>

     <td align="center"> <input name="esi_calculation[0]"  type="'.$ptStr['esi'].'"  value="'.($ptStr['esi']=='checkbox'?1:'').'"  /> </td>


     <td align="center"> <input name="basic_pay[]" class="form-control dtime" type="'.$ptStr['b_pay'].'" maxlength="10"  onkeyup="validateamount(this); callTotal(0);" autocomplete="off" /> </td>

     <td align="center"> <input name="basic_margin[]" class="form-control dtime" type="'.$ptStr['b_margin'].'" maxlength="10" onkeyup="validateamount(this); callTotal(0);" autocomplete="off" /> </td>

     <td align="center"> <input name="d_allowance[]" class="form-control dtime" type="'.$ptStr['da'].'" maxlength="10" onkeyup="validateamount(this); callTotal(0);" autocomplete="off" /> </td>

     '.($spl_col?'<td align="center"> <input name="spl_allowance[]" class="form-control dtime" type="'.$ptStr['spl'].'" maxlength="10" onkeyup="validateamount(this); callTotal(0);" autocomplete="off" /> </td>':'').'

     <td align="center"> <input name="hra_allowance[]" class="form-control dtime" type="'.$ptStr['hra'].'" maxlength="10" onkeyup="validateamount(this); callTotal(0);" autocomplete="off" /> </td>

     <td align="center"align="center"> <input name="m_allowance[]" class="form-control dtime" type="'.$ptStr['ma'].'" maxlength="10" onkeyup="validateamount(this); callTotal(0);" autocomplete="off" /> </td>

     <td align="center"> <input name="c_allowance[]" class="form-control dtime" type="'.$ptStr['ca'].'" maxlength="10" onkeyup="validateamount(this); callTotal(0);" autocomplete="off" /> </td>

     <td align="center"> <input name="total_amount[]" class="form-control dtime" type="text" maxlength="10"  readonly /> </td>
     <td></td>
     </tr>';
 }
 $final_student_profile.='
 </table>
 </div>
<br>
  <div class="col-sm-12 text-right">
  <input name="button3" class="btn btn-sm btn-info" onclick="ex_subject_addRow()" title="Add Row" value="+" type="button">
  </div>
  </div>
 </div>
 </div>
 </section>
 </div>


 </div>

 <div class="row">

   <div class="col-sm-12">
   <section class="panel">  <div class="form">
     <div class="form-group ">
   <div class="col-sm-offset-2 col-sm-10 padding-tb15">
         <button class="btn btn-lg btn-danger" name="Submit" type="submit" value="Update">Save</button>
         <input type="hidden" name="form_reset" value="'.date('His').rand(0000,1111).'" />
         	<input name="st_id" type="hidden" class="form-control"  value="'.$st_id.'"/>
   </div>  </div>  </div>
   </section>
   </div>
 </div>

 ';

return $final_student_profile;

}



return  '';
}


?>
