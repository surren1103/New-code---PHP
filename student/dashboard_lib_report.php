<?PHP
session_start();
if(!$_SESSION['suclgusername_login']){
header("location:logout");
}
$a_username=$_SESSION['suclgusername_login'];
ini_set('memory_limit', '-1');
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$d_flag=$_GET['flag'];
if($d_flag==1)
{
  $cat=$_REQUEST['cat'];
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['ctype'];
  $sval=0;
  if($atype=='In')
  {
        $sval=1;
        $academic_course_name_label='Staff Library In';
  }
  else if($atype=='Out')
  $academic_course_name_label='Staff Library Out';

  if($cdate && $atype)
  {
    $cat_str='';
    if($cat){
    
    $f_report_title.='<br><p>Category:   <strong>'.$cat.'</strong></p>';
    
    $sql_cat=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT id FROM  edu_setup_tb WHERE sub_category="'.$cat.'"');
    while(($row_cat=mysqli_fetch_array($sql_cat))!=false)
    {
    $cat_str.=' A.job_category="'.$row_cat[0].'" OR';
    }
    if($cat_str)$cat_str=" AND (".substr($cat_str,0,-2).")";
    }
    $f_report_title.='<br><p>Date: <strong>'.date('d-m-Y',strtotime($cdate)).'</strong></p>';


    $field_name_list_label="<br>
    <table cellpadding='3' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>S.ID</th>
    <th width='250' nowrap height='30' align='left'>Staff Name</th>
    <th width='150' nowrap height='30' align='left'>Time</th>
    </tr></thead><tbody>";
mysqli_query($GLOBALS["__CIS_MYSQLI"], "SET SQL_BIG_SELECTS=1");
      $ref_inout=array();
 $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, B.p_date, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN library_attendance AS B ON (A.staff_id=B.tktno OR CONCAT('0',A.staff_id)=B.tktno) WHERE A.del=1   AND date(B.p_date)='$cdate' $cat_str GROUP BY B.id ORDER BY B.p_date ASC");
   $counter=0;
if(mysqli_num_rows($sql_l)>0)
{
      while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {

            $st_id=$row_staff[0];
            $st_date=$row_staff[1];
            $staff_id=$row_staff[2];
            $name_title=$row_staff[3];
            $staff_name=$row_staff[4];
            $staff_initial=$row_staff[5];

           if(trim($name_title))
           $name_title=$name_title.'. ';
           else
           $name_title='';
           $staff_name=trim($name_title.$staff_name.' '.$staff_initial);
      $ref_inout[$st_id]++;
      $sflag=0;
      
       if($atype=='In' && $ref_inout[$st_id]%2==1)
       $sflag=1;
       else if($atype=='Out' && $ref_inout[$st_id]%2==0)
       $sflag=1;

      if($sflag==1){
          $field_name_list_label.="<tr>
          <td nowrap valign='top'>".(++$counter)."</td>
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
          <td nowrap valign='top' >".date('d-m-Y h:i a',strtotime($st_date))."&nbsp;</td>
          </tr>";
      }
    }
}
    $field_name_list_label.="</tbody></table>";

  }
}
else if($d_flag==2)
{
  $course=$_REQUEST['course'];
  $cyear=$_REQUEST['cyear'];
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['ctype'];
  $sval=0;
  if($atype=='In')
  {
        $sval=1;
        $academic_course_name_label=$course.' Student Library In';
  }
  else if($atype=='Out')
     $academic_course_name_label=$course.' Student Library Out';

  if($cdate && $atype && $course)
  {
  $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
  $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
  $row_c_academic=mysqli_fetch_array($result_c_academic);
  $academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
  $academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];
  $ac_year=$academic_year_ref[$course];
  $course_id_str='';
  $sql_section="SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name='$course' ORDER BY c_order ASC";
  $tyear=0;
  $syear=1;
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $course_duration=$row_section['course_duration'];
  if($course_duration>$tyear)
  $tyear=$course_duration;
  $course_id_str.=" B.course_id='$c_id' OR";
  }
  $ftyear=$tyear;
  if($cyear)
  {
      if($course=='U.G' && $cyear==$ftyear)
      $f_report_title.='<br><p>Year: <strong>'.convertNYear($cyear,$course).'</strong></p>';
      else
      $f_report_title.='<br><p>Year: <strong>'.convertNYear($cyear,$course).' Year</strong></p>';

       $syear=$tyear=$cyear;
 }

    $f_report_title.='<br><p>Academic Year: <strong>'.$ac_year.'</strong></p>';
    $f_report_title.='<br><p>Date: <strong>'.date('d-m-Y',strtotime($cdate)).'</strong></p>';


    $field_name_list_label="<br>
    <table cellpadding='3' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>Roll No.</th>
    <th width='250' nowrap height='30' align='left'>Student Name</th>
    <th width='50' nowrap height='30' align='left'>Year</th>
    <th width='150' nowrap height='30' align='left'>Time</th>
    </tr></thead><tbody>";
    $counter=0;
    if($course_id_str){
    $course_id_str=' AND ('.substr($course_id_str,0,-2).') ';
    for($i=$syear;$i<=$tyear;$i++)
    {
        if($course=='U.G' && $i==$ftyear)
        {
             $c_year=convertNYear($i,$course);
             $f_course_id_str=$course_id_str;
        }
      else
      {
               $c_year=convertNYear($i,$course).' Year ';
               $f_course_id_str=$course_id_str." AND B.academic_year='$ac_year' ";
      }
mysqli_query($GLOBALS["__CIS_MYSQLI"], "SET SQL_BIG_SELECTS=1");
    $ref_inout=array();
$sql_lquery="SELECT A.id, A.p_date, B.register_no, C.student_title, C.student_name, C.student_initial, B.current_year, B.academic_year, C.id FROM library_attendance AS A INNER JOIN student_academic_tb AS B ON  A.tktno=B.register_no INNER JOIN student_profile_tb AS C ON  B.register_no=C.register_no  WHERE   DATE(A.p_date)='$cdate'   AND B.del=1 $f_course_id_str AND B.current_year='$i' AND B.register_no!='' AND C.del=1 GROUP BY A.id ORDER BY A.p_date ASC";
$sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lquery);
if(mysqli_num_rows($sql_l)>0)
{
       while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {

            $st_id=$row_staff[0];
            $st_date=$row_staff[1];
            $student_id=$row_staff[2];
            $name_title=$row_staff[3];
            $student_name=$row_staff[4];
            $student_initial=$row_staff[5];
            $current_year=$row_staff[6];
            $academic_year=$row_staff[7];
            $sid=$row_staff[8];
            if(trim($name_title))
            $name_title=$name_title.'. ';
            else
            $name_title='';
            $student_name=$name_title.$student_name.' '.$student_initial;
            
            $ref_inout[$sid]++;
      $sflag=0;
      
       if($atype=='In' && $ref_inout[$sid]%2==1)
       $sflag=1;
       else if($atype=='Out' && $ref_inout[$sid]%2==0 && $ref_inout[$sid]>0)
       $sflag=1;
       
       if($sflag==1){
      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($student_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($student_name)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($c_year)."&nbsp;</td>
      <td nowrap valign='top' >".date('d-m-Y h:i a',strtotime($st_date))."&nbsp;</td>
      </tr>";
       }
}
}
    }}
    $field_name_list_label.="</tbody></table>";

  }
}
else if($d_flag==3)
{
  $cat=$_REQUEST['cat'];
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['ctype'];

  $search_str='check_out_date';
  $order_str='created_dt';
  $header_table="";
  $search_dstr='';
  if($atype=='Issued')
  {
      $academic_course_name_label='Staff | Book Issued';
      $search_str='check_out_date';
  }
  else if($atype=='Return')
  {
      $academic_course_name_label='Staff | Book Return';
      $search_str='check_in_date';
     $order_str='updated_dt';
    $header_table="<th width='100' nowrap height='30' align='left'>Return Date</th> ";
  }
  else if($atype=='Due')
  {
      $academic_course_name_label='Staff | Book Due';
      $search_str='due_date';
      $search_dstr=" AND DATE(A.check_in_date)='0000-00-00' ";
  }

  if($cdate && $atype)
  {
    $cat_str='';
    if($cat){
    $sql_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE id="'.$cat.'"'));
    $f_report_title.='<br><p>Category:   <strong>'.$sql_cat[0].'</strong></p>';
    $cat_str=' AND B.job_category="'.$cat.'" ';
    }
    $f_report_title.='<br><p>Date: <strong>'.date('d-m-Y',strtotime($cdate)).'</strong></p>';


    $field_name_list_label="<br>
    <table cellpadding='3' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>S.ID</th>
    <th width='250' nowrap height='30' align='left'>Staff Name</th>
    <th width='150' nowrap height='30' align='left'>Accession No.</th>
    <th width='350' nowrap height='30' align='left'>Book</th>
   <th width='100' nowrap height='30' align='left'>Issued Date</th>
   <th width='100' nowrap height='30' align='left'>Due Date</th>
   $header_table
    </tr></thead><tbody>";
mysqli_query($GLOBALS["__CIS_MYSQLI"], "SET SQL_BIG_SELECTS=1");
    $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.book_id, A.check_out_date, A.check_in_date, A.due_date, B.staff_id, B.staff_title, B.staff_name, B.staff_initial, C.resource_name FROM library_transaction_tb AS A INNER JOIN staff_profile_tb AS B ON A.register_no=B.staff_id  INNER JOIN book_tb AS C ON A.book_id=C.accession_no WHERE A.del=1 AND DATE(A.$search_str)='$cdate' $search_dstr AND B.del=1 $cat_str AND C.del=1 ORDER BY A.$order_str ASC");


    $counter=0;
if(mysqli_num_rows($sql_l)>0)
{
      while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {
            $t_id=$row_staff[0];
            $st_bid=$row_staff[1];
            $st_cout_date=$row_staff[2];
            $st_cin_date=$row_staff[3];
            $st_due_date=$row_staff[4];
            $staff_id=$row_staff[5];
            $name_title=$row_staff[6];
            $staff_name=$row_staff[7];
            $staff_initial=$row_staff[8];
            $resource_name=$row_staff[9];

           if(trim($name_title))
           $name_title=$name_title.'. ';
           else
           $name_title='';
           $staff_name=trim($name_title.$staff_name.' '.$staff_initial);
           if($st_cout_date!='0000-00-00' && $st_cout_date)
           $st_cout_date=date('d-m-Y',strtotime($st_cout_date));
           else
           $st_cout_date='';
           if($st_cin_date!='0000-00-00' && $st_cin_date)
           $st_cin_date=date('d-m-Y',strtotime($st_cin_date));
           else
           $st_cin_date='';
           if($st_due_date!='0000-00-00' && $st_due_date)
           $st_due_date=date('d-m-Y',strtotime($st_due_date));
           else
           $st_due_date='';

      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($st_bid)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($resource_name)."&nbsp;</td>
      <td nowrap valign='top' >".($st_cout_date)."&nbsp;</td>
      <td nowrap valign='top' >".($st_due_date)."&nbsp;</td>
      ".($header_table?"<td nowrap valign='top' >".($st_cin_date)."&nbsp;</td>":"")."
      </tr>";
    }
}
    $field_name_list_label.="</tbody></table>";

  }
}
else if($d_flag==4)
{
  $course=$_REQUEST['course'];
  $cyear=$_REQUEST['cyear'];
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['ctype'];

  $search_str='check_out_date';
  $order_str='created_dt';
  $header_table="";
  $search_dstr='';
  if($atype=='Issued')
  {
      $academic_course_name_label=$course.' Student | Book Issued';
      $search_str='check_out_date';
  }
  else if($atype=='Return')
  {
      $academic_course_name_label=$course.' Student | Book Return';
      $search_str='check_in_date';
      $order_str='updated_dt';
    $header_table="<th width='100' nowrap height='30' align='left'>Return Date</th> ";
  }
  else if($atype=='Due')
  {
      $academic_course_name_label=$course.' Student | Book Due';
      $search_str='due_date';
      $search_dstr=" AND DATE(A.check_in_date)='0000-00-00' ";
  }



  if($cdate && $atype && $course)
  {
  $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
  $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
  $row_c_academic=mysqli_fetch_array($result_c_academic);
  $academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
  $academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];
  $ac_year=$academic_year_ref[$course];
  $course_id_str='';
  $sql_section="SELECT * FROM basic_setup_course_tb WHERE  del=1 AND course_name='$course' ORDER BY c_order ASC";
  $tyear=0;
  $syear=1;
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
  $c_id=$row_section['id'];
  $course_duration=$row_section['course_duration'];
  if($course_duration>$tyear)
  $tyear=$course_duration;
  $course_id_str.=" B.course_id='$c_id' OR";
  }
  $ftyear=$tyear;
  if($cyear)
  {
      if($course=='U.G' && $cyear==$ftyear)
      $f_report_title.='<br><p>Year: <strong>'.convertNYear($cyear,$course).'</strong></p>';
      else
      $f_report_title.='<br><p>Year: <strong>'.convertNYear($cyear,$course).' Year</strong></p>';

       $syear=$tyear=$cyear;
 }

    $f_report_title.='<br><p>Academic Year: <strong>'.$ac_year.'</strong></p>';
    $f_report_title.='<br><p>Date: <strong>'.date('d-m-Y',strtotime($cdate)).'</strong></p>';


    $field_name_list_label="<br>
    <table cellpadding='3' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>Roll No.</th>
    <th width='250' nowrap height='30' align='left'>Student Name</th>
    <th width='50' nowrap height='30' align='left'>Year</th>
    <th width='150' nowrap height='30' align='left'>Accession No.</th>
    <th width='350' nowrap height='30' align='left'>Book</th>
   <th width='100' nowrap height='30' align='left'>Issued Date</th>
   <th width='100' nowrap height='30' align='left'>Due Date</th>
   $header_table
    </tr></thead><tbody>";
    $counter=0;
    if($course_id_str){
    $course_id_str=' AND ('.substr($course_id_str,0,-2).') ';
    for($i=$syear;$i<=$tyear;$i++)
    {
        if($course=='U.G' && $i==$ftyear)
        {
             $c_year=convertNYear($i,$course);
             $f_course_id_str=$course_id_str;
        }
      else
      {
               $c_year=convertNYear($i,$course).' Year ';
               $f_course_id_str=$course_id_str." AND B.academic_year='$ac_year' ";
      }

mysqli_query($GLOBALS["__CIS_MYSQLI"], "SET SQL_BIG_SELECTS=1");
$sql_lquery="SELECT DISTINCT(A.id), A.book_id,  A.check_out_date, A.check_in_date, A.due_date, B.register_no, C.student_title, C.student_name, C.student_initial, B.current_year, B.academic_year, D.resource_name FROM library_transaction_tb AS A INNER JOIN student_academic_tb AS B ON  A.register_no=B.register_no INNER JOIN student_profile_tb AS C ON  A.register_no=C.register_no INNER JOIN book_tb AS D ON A.book_id=D.accession_no  WHERE A.del=1 AND  DATE(A.$search_str)='$cdate' $search_dstr AND B.del=1 $f_course_id_str AND B.current_year='$i' AND C.del=1 AND D.del=1  ORDER BY A.$order_str ASC";

   $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lquery);

if(mysqli_num_rows($sql_l)>0)
{

       while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {
           $t_id=$row_staff[0];
            $st_bid=$row_staff[1];
            $st_cout_date=$row_staff[2];
            $st_cin_date=$row_staff[3];
            $st_due_date=$row_staff[4];
            $student_id=$row_staff[5];
            $name_title=$row_staff[6];
            $student_name=$row_staff[7];
            $student_initial=$row_staff[8];
            $current_year=$row_staff[9];
            $academic_year=$row_staff[10];
            $resource_name=$row_staff[11];
            if(trim($name_title))
            $name_title=$name_title.'. ';
            else
            $name_title='';
            $student_name=$name_title.$student_name.' '.$student_initial;
           if($st_cout_date!='0000-00-00' && $st_cout_date)
           $st_cout_date=date('d-m-Y',strtotime($st_cout_date));
           else
           $st_cout_date='';
           if($st_cin_date!='0000-00-00' && $st_cin_date)
           $st_cin_date=date('d-m-Y',strtotime($st_cin_date));
           else
           $st_cin_date='';
           if($st_due_date!='0000-00-00' && $st_due_date)
           $st_due_date=date('d-m-Y',strtotime($st_due_date));
           else
           $st_due_date='';
      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($student_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($student_name)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($c_year)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($st_bid)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($resource_name)."&nbsp;</td>
      <td nowrap valign='top' >".($st_cout_date)."&nbsp;</td>
      <td nowrap valign='top' >".($st_due_date)."&nbsp;</td>
      ".($header_table?"<td nowrap valign='top' >".($st_cin_date)."&nbsp;</td>":"")."
      </tr>";
}
}
    }}
    $field_name_list_label.="</tbody></table>";

  }
}
else if($d_flag==5)
{
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['ctype'];
  $acat=$_REQUEST['cat'];
 
  $order_str='A.created_dt';
  $header_table="";
  $search_dstr='';
  
  if($atype=='I')
  {
      $academic_course_name_label='Book Issued';  
  }
  else if($atype=='R')
  {
      $academic_course_name_label='Book Return'; 
     $order_str='A.updated_dt';
   $header_table="<th width='100' nowrap height='30' align='left'>Return Date</th> ";
 }
 else if($atype=='D')
 {
     $academic_course_name_label='Book Due'; 
     $search_dstr=" AND DATE(A.check_in_date)='0000-00-00' ";
 }
 $academic_course_name_label=$acat.' '.$academic_course_name_label;



  if($cdate && $atype && $acat)
  {
      
    $current_date=date('Y-m-d',strtotime($cdate)) ;
    $this_week_from=$this_week_to='';
    $last_week_from=$last_week_to='';
    $this_month_from=$this_month_to='';
    $last_month_from=$last_month_to='';
    $yesterday=date('Y-m-d',strtotime($current_date." -1 day "));
    
    $this_month_from=date('Y-m',strtotime($current_date)).'-01';
    $this_month_to=$current_date;
    
    $last_month_from=date('Y-m',strtotime($this_month_from.' -1 month')).'-01';
    $last_month_to=date('Y-m-t',strtotime($last_month_from));
    
    if(date('w',strtotime($current_date))=='1')
    {
        $this_week_from=$this_week_to=$current_date;
    }
    else
    {
        $this_week_from=date('Y-m-d',strtotime($current_date." Last Monday "));
        $this_week_to=$current_date;
    }
    $last_week_from=date('Y-m-d',strtotime($this_week_from." -7 day "));
    $last_week_to=date('Y-m-d',strtotime($this_week_from." -1 day "));
    
    $day_list=array(
        "Today" => array( "I" => " AND A.check_out_date = '".$current_date."' ",  "R" => " AND A.check_in_date = '".$current_date."' ",  "D" => " AND A.due_date = '".$current_date."' "), 
        "Yesterday" => array( "I" => " AND A.check_out_date = '".$yesterday."' ",  "R" => " AND A.check_in_date = '".$yesterday."' ",  "D" => " AND A.due_date = '".$yesterday."' "), 
        "This Week" => array( "I" => " AND A.check_out_date >= '".$this_week_from."' AND A.check_out_date <= '".$this_week_to."' ", 
                              "R" => " AND A.check_in_date >= '".$this_week_from."' AND A.check_in_date <= '".$this_week_to."' ", 
                              "D" => " AND A.due_date >= '".$this_week_from."' AND A.due_date <= '".$this_week_to."' " ),
                              
        "Last Week" => array( "I" => " AND A.check_out_date >= '".$last_week_from."' AND A.check_out_date <= '".$last_week_to."' ", 
                              "R" => " AND A.check_in_date >= '".$last_week_from."' AND A.check_in_date <= '".$last_week_to."' ", 
                              "D" => " AND A.due_date >= '".$last_week_from."' AND A.due_date <= '".$last_week_to."' " ), 
                              
        "This Month" => array( "I" => " AND A.check_out_date >= '".$this_month_from."' AND A.check_out_date <= '".$this_month_to."' ", 
                               "R" => " AND A.check_in_date >= '".$this_month_from."' AND A.check_in_date <= '".$this_month_to."' ", 
                               "D" => " AND A.due_date >= '".$this_month_from."' AND A.due_date <= '".$this_month_to."' " ), 
                              
        "Last Month" => array( "I" => " AND A.check_out_date >= '".$last_month_from."' AND A.check_out_date <= '".$last_month_to."' ",  
                               "R" => " AND A.check_in_date >= '".$last_month_from."' AND A.check_in_date <= '".$last_month_to."' ", 
                               "D" => " AND A.due_date >= '".$last_month_from."' AND A.due_date <= '".$last_month_to."' " ), 
                              
        "Total" => array( "I" => "",  
                               "R" => "", 
                               "D" => "" )
        );
        
    $search_dstr.=$day_list[$acat][$atype];
       $f_report_title.='<br><p>Date: <strong>'.date('d-m-Y',strtotime($cdate)).'</strong></p>';

    $field_name_list_label="<br>
    <table cellpadding='3' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>S.ID</th>
    <th width='250' nowrap height='30' align='left'>Name</th>
    <th width='150' nowrap height='30' align='left'>Category/Year</th>
    <th width='150' nowrap height='30' align='left'>Accession No.</th>
    <th width='350' nowrap height='30' align='left'>Book</th>
   <th width='100' nowrap height='30' align='left'>Issued Date</th>
   <th width='100' nowrap height='30' align='left'>Due Date</th>
   $header_table
    </tr></thead><tbody>";
mysqli_query($GLOBALS["__CIS_MYSQLI"], "SET SQL_BIG_SELECTS=1");
 $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(A.id), A.book_id, A.check_out_date, A.check_in_date, A.due_date, A.register_no, B.resource_name FROM library_transaction_tb AS A  INNER JOIN book_tb AS B ON A.book_id=B.accession_no WHERE A.del=1  $search_dstr AND B.del=1 ORDER BY  $order_str ASC");
      $counter=0;
if(mysqli_num_rows($sql_l)>0)
{
      while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {

           $t_id=$row_staff[0];
            $st_bid=$row_staff[1];
            $st_cout_date=$row_staff[2];
            $st_cin_date=$row_staff[3];
            $st_due_date=$row_staff[4];
            $register_no=$row_staff[5];
            $resource_name=$row_staff[6];


           $gname=getNameDetails($register_no);
          if($st_cout_date!='0000-00-00' && $st_cout_date)
          $st_cout_date=date('d-m-Y',strtotime($st_cout_date));
          else
          $st_cout_date='';
          if($st_cin_date!='0000-00-00' && $st_cin_date)
          $st_cin_date=date('d-m-Y',strtotime($st_cin_date));
          else
          $st_cin_date='';
          if($st_due_date!='0000-00-00' && $st_due_date)
          $st_due_date=date('d-m-Y',strtotime($st_due_date));
          else
          $st_due_date='';

      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($register_no)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($gname[0])."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($gname[1])."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($st_bid)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($resource_name)."&nbsp;</td>
      <td nowrap valign='top' >".($st_cout_date)."&nbsp;</td>
      <td nowrap valign='top' >".($st_due_date)."&nbsp;</td>
      ".($header_table?"<td nowrap valign='top' >".($st_cin_date)."&nbsp;</td>":"")."
      </tr>";
    }
}
    $field_name_list_label.="</tbody></table>";
  }
}
else if($d_flag==6)
{
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['ctype'];


$academic_course_name_label='Books';
if($atype!='Other')
$sql_section='SELECT * FROM  book_category_tb WHERE category="Department" AND id="'.$atype.'"  AND del=1 ORDER BY category_order ASC';
else
$sql_section='SELECT * FROM  book_category_tb WHERE category="Department" AND del=1 ORDER BY category_order ASC';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$department_not_like='';
$search_string='';
$ref_cat_name='';
$department_not_like='';
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
     $s_id=$row_section['id'];
     $category_name=$row_section['category_name'];
     $department_not_like.=" AND resource_department!='$s_id' AND resource_department NOT LIKE '$s_id%,' AND resource_department NOT LIKE ',%$s_id' AND resource_department NOT LIKE ',%$s_id%,' ";
     $department_like=" AND (resource_department='$s_id'
     OR resource_department LIKE '$s_id%,' OR resource_department LIKE ',%$s_id' OR resource_department LIKE ',%$s_id%,') ";
     $ref_cat_name=stripslashes($category_name);
}
if($atype!='Other')
{
     $search_string=$department_like;
}
else
{
     $search_string=$department_not_like;
     $ref_cat_name='Other';
}
if($cdate && $search_string)
{

$sql_section='SELECT id, category_name FROM  book_category_tb WHERE del="1" AND category="Resource"';
$result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
$resource_cat=array();
while(($row_section=mysqli_fetch_array($result_section))!=false)
{
$s_id=$row_section['id'];
$book_genre=$row_section['category_name'];
$resource_cat[$s_id]=stripslashes($book_genre);
}






       $f_report_title.='<br><p>Branch: <strong>'.$ref_cat_name.'</strong></p>';

    $field_name_list_label="<br>
    <table cellpadding='3' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>Accession No.</th>
    <th width='250' nowrap height='30' align='left'>Name</th>
    <th width='150' nowrap height='30' align='left'>Resource</th>
    <th width='350' nowrap height='30' align='left'>Author</th>
    </tr></thead><tbody>";

     $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT(id), accession_no, resource_name, resource_type, author_name FROM book_tb WHERE del=1 $search_string ORDER BY accession_no ASC");


      $counter=0;
if(mysqli_num_rows($sql_l)>0)
{
      while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {

            $st_id=$row_staff[0];
            $accession_no=$row_staff[1];
            $resource_name=$row_staff[2];
            $resource_type=$row_staff[3];
            $author_name=$row_staff[4];
            $resource_name=stripslashes($resource_name);
            $author_name=stripslashes($author_name);
            $accession_no=stripslashes($accession_no);




      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".($accession_no)."&nbsp;</td>
      <td nowrap valign='top' >".($resource_name)."&nbsp;</td>
      <td nowrap valign='top' >".($resource_cat[$resource_type])."&nbsp;</td>
      <td nowrap valign='top' >".($author_name)."&nbsp;</td>
      </tr>";
    }
}
    $field_name_list_label.="</tbody></table>";
  }
}
else if($d_flag==7)
{ 
  $cdate=$_REQUEST['cdate'];
  $atype=$_REQUEST['ctype']; 
  if($atype=='In')
  { 
        $academic_course_name_label='Attendance Library In';
  }
  else if($atype=='Out')
  $academic_course_name_label='Attendance Library Out';

  if($cdate && $atype)
  {
    
    $f_report_title.='<br><p>Date: <strong>'.date('d-m-Y',strtotime($cdate)).'</strong></p>';


    $field_name_list_label="<br>
    <table cellpadding='3' cellspacing='0' class='table table-bordered'>
    <thead>
    <tr bgcolor='#CCCCCC'>
    <th width='50' nowrap height='30' align='left'>S.No.</th>
    <th width='50' nowrap height='30' align='left'>S.ID</th>
    <th width='250' nowrap height='30' align='left'>Name</th>
    <th width='150' nowrap height='30' align='left'>Time</th>
    </tr></thead><tbody>";
mysqli_query($GLOBALS["__CIS_MYSQLI"], "SET SQL_BIG_SELECTS=1");
      $ref_inout=array();
         $counter=0; 
$sql_lquery="SELECT A.id, A.p_date, B.register_no, B.student_title, B.student_name, B.student_initial, B.id FROM library_attendance AS A INNER JOIN student_profile_tb AS B ON  A.tktno=B.register_no  WHERE   DATE(A.p_date)='$cdate'   AND B.del=1  AND B.register_no!='' GROUP BY A.id ORDER BY A.p_date ASC";
$sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_lquery);
if(mysqli_num_rows($sql_l)>0)
{
       while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {

            $st_id=$row_staff[0];
            $st_date=$row_staff[1];
            $student_id=$row_staff[2];
            $name_title=$row_staff[3];
            $student_name=$row_staff[4];
            $student_initial=$row_staff[5];
            $sid=$row_staff[6];
            if(trim($name_title))
            $name_title=$name_title.'. ';
            else
            $name_title='';
            $student_name=$name_title.$student_name.' '.$student_initial;
            
            $ref_inout[$sid]++;
      $sflag=0;
      
       if($atype=='In' && $ref_inout[$sid]%2==1)
       $sflag=1;
       else if($atype=='Out' && $ref_inout[$sid]%2==0 && $ref_inout[$sid]>0)
       $sflag=1;
       
       if($sflag==1){
      $field_name_list_label.="<tr>
      <td nowrap valign='top'>".(++$counter)."</td>
      <td nowrap valign='top' >".stripslashes($student_id)."&nbsp;</td>
      <td nowrap valign='top' >".stripslashes($student_name)."&nbsp;</td>
      <td nowrap valign='top' >".date('d-m-Y h:i a',strtotime($st_date))."&nbsp;</td>
      </tr>";
       }
}
}        
   
    $ref_inout=array();      
 $sql_l=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id, B.p_date, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN library_attendance AS B ON (A.staff_id=B.tktno OR CONCAT('0',A.staff_id)=B.tktno) WHERE A.del=1   AND date(B.p_date)='$cdate' GROUP BY B.id ORDER BY B.p_date ASC");
if(mysqli_num_rows($sql_l)>0)
{
      while(($row_staff=mysqli_fetch_array($sql_l))!=false)
      {

            $st_id=$row_staff[0];
            $st_date=$row_staff[1];
            $staff_id=$row_staff[2];
            $name_title=$row_staff[3];
            $staff_name=$row_staff[4];
            $staff_initial=$row_staff[5];

           if(trim($name_title))
           $name_title=$name_title.'. ';
           else
           $name_title='';
           $staff_name=trim($name_title.$staff_name.' '.$staff_initial);
      $ref_inout[$st_id]++;
      $sflag=0;
      
       if($atype=='In' && $ref_inout[$st_id]%2==1)
       $sflag=1;
       else if($atype=='Out' && $ref_inout[$st_id]%2==0)
       $sflag=1;

      if($sflag==1){
          $field_name_list_label.="<tr>
          <td nowrap valign='top'>".(++$counter)."</td>
          <td nowrap valign='top' >".stripslashes($staff_id)."&nbsp;</td>
          <td nowrap valign='top' >".stripslashes($staff_name)."&nbsp;</td>
          <td nowrap valign='top' >".date('d-m-Y h:i a',strtotime($st_date))."&nbsp;</td>
          </tr>";
      }
    }
}
    $field_name_list_label.="</tbody></table>";

  }
}



function getNameDetails($register_no)
{
  $results=array('','');
  $register_no=addslashes($register_no);
  $sql_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT  staff_id, staff_name, staff_initial, staff_title, job_category FROM staff_profile_tb WHERE del=1 AND  staff_id='$register_no' ");
  if(mysqli_num_rows($sql_sub)>0)
  {
    $row_staff=mysqli_fetch_array($sql_sub);
    $staff_id=$row_staff[0];
    $staff_name=$row_staff[1];
    $staff_initial=$row_staff[2];
    $name_title=$row_staff[3];
    $job_category=$row_staff[4];

    if(trim($name_title))
    $name_title=$name_title.'. ';
    else
    $name_title='';
    $staff_name=trim($name_title.$staff_name.' '.$staff_initial);

     $row_cat=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT category_name FROM  edu_setup_tb WHERE category="Category"  AND id="'.$job_category.'" ORDER BY category_order ASC'));
     $job_designation=$row_cat['category_name'];
     $results[0]=$staff_name;
     $results[1]=$job_designation;
  }
  else
  {
  $sql_sub="SELECT A.student_name, A.student_initial, A.register_no, A.course_id, A.academic_year, B.degree_name, B.department_short_name, B.course_duration, B.course_name , A.id, A.student_title   FROM student_profile_tb AS A INNER JOIN basic_setup_course_tb AS B ON A.course_id=B.id WHERE A.del=1 AND B.del=1   AND  A.register_no='$register_no' ";
  $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
  if(mysqli_num_rows($result_sub)>0)
  {
  $row_section=mysqli_fetch_array($result_sub);
  $student_name=$row_section[0];
  $student_initial=$row_section[1];
  $register_no=$row_section[2];
  $course_id=$row_section[3];
  $academic_year =$row_section[4];
  $degree_name=$row_section[5];
  $department_name=$row_section[6];
  $course_duration=$row_section[7];
  $ref_course_name=$row_section[8];
  $ref_sid=$row_section[9];
  $name_title=$row_section[10];


  if(trim($name_title))
  $name_title=$name_title.'. ';
  else
  $name_title='';



  $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND id=1';
  $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
  $row_c_academic=mysqli_fetch_array($result_c_academic);
  $academic_year_array['U.G']=$row_c_academic['ug_academic_year'];
  $academic_year_array['P.G']=$row_c_academic['pg_academic_year'];
  $academic_year_ref=$academic_year_array[$ref_course_name];
  $sql_ac=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND  s_id='$ref_sid' AND academic_year='$academic_year_ref' AND course_id='$course_id'");
  $row_ac=mysqli_fetch_array($sql_ac);
  $ua_current_year=$row_ac['current_year'];
  $s_year='';
  if($ua_current_year=='5' && $ref_course_name=='U.G')
  $s_year=convertNYear($ua_current_year,$ref_course_name);
  else
  $s_year=convertNYear($ua_current_year,$ref_course_name).' Year';


  $degree_name=stripslashes($degree_name);
  if(trim($department_name)!='' && trim($department_name)!='-')
  $department_name=' - '.$department_name;
  else
  $department_name='';
  $student_name=trim($name_title.stripslashes($student_name).' '.stripslashes($student_initial));

  $results[0]=$student_name;
  $results[1]=$s_year.($s_year?' | ':'').$degree_name.$department_name;
  }
  }
  return $results;
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>Student Report</title>
<link href="css/bootstrap.min.css" rel="stylesheet">
<link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
<link href="assets/simple-line-icons/css/simple-line-icons.css" rel="stylesheet" />
<link href="css/style.css" rel="stylesheet">
<link href="css/print_style.css" rel="stylesheet">
<style>
@media print {
thead { display: table-header-group;}
tfoot { display: table-footer-group; }
body {counter-reset:section;}
#print_page_no {	font-family: Arial, Helvetica, sans-serif;	font-size: 14px;	color: #333333;	margin: 0px;	padding: 0px;}
#print_page_no:after{counter-increment:section;content: "Page: " counter(section);}
}
</style>
</head>
<body   style="padding-left:50px;">
<div style="width:850px; margin:20px 10px 20px 30px;">
<?PHP
echo '<h3>'.$academic_course_name_label.'</h3>';
 echo stripslashes($f_report_title) ?>
  <?PHP

 echo $field_name_list_label; ?>
</div>
</body>
</html>
