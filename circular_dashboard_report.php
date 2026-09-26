<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
$a_username=$_SESSION['empusername_login'];
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
date_default_timezone_set('Asia/Kolkata');
$a_user_ip=$_SERVER['REMOTE_ADDR'];
$a_user_dt=date("Y-m-d H:i:s");
//////////////Log////////////
include('widget.php');
$a_user_os=$_SERVER['HTTP_USER_AGENT'];
$url_ref=$_SERVER['REQUEST_URI'];
////////////////////HEADER///////////////////////



$d_flag=$_GET['flag'];
$date_type=$_GET['cat'];
$cdate=$_GET['cdate'];
$ctype=$_GET['ctype'];
$dept_id=$_GET['did'];

if($d_flag==1)
{
    
    $department_array=array();
                            $sql_section='SELECT * FROM  staff_dept_master WHERE   del=1 ORDER BY d_order ASC';
                            $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
                            while(($row_section=mysqli_fetch_array($result_section))!=false)
                            {
                            $c_id=$row_section['id'];
                            $category_name=$row_section['name'];
                            $category_name=stripslashes($category_name);
                            $department_array[$c_id]=$category_name;
                            
                            }
    
    $departments_arr=array();
        
        $department_sel=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT B.id,B.name FROM circular_tb AS A INNER JOIN staff_dept_master AS B ON A.c_from=B.id WHERE A.del=1 AND  B.del=1 AND A.c_from!='' order by B.d_order ASC ");
        while(($department_res=mysqli_fetch_array($department_sel))!=false)
        {
            $did=$department_res[0];
            $dname=$department_res[1];
            $dname=stripslashes($dname);
            
               $departments_arr[$did]=$dname;
            
            
        }
        
        //for payroll year
    $payroll_year_res=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT academic_start FROM `basic_setup_payroll_tb` WHERE payroll_type='Professor' AND del=1"));
    $payroll_year_date=date("Y")."-".$payroll_year_res[0];
    // echo $payroll_year;
    
    $this_week_from=$this_week_to='';
    $last_week_from=$last_week_to='';
    $this_month_from=$this_month_to='';
    $last_month_from=$last_month_to='';
    $yesterday=date('Y-m-d',strtotime($current_date." -1 day "));
    
    $last_7days=date('Y-m-d',strtotime('-7 days'));
    $last_15days=date('Y-m-d',strtotime('-15 days'));
    $last_1month=date('Y-m-d',strtotime('-1 month'));
    // echo $last_7days."-".$last_15days."-".$last_1month;
    
    $yesterday=$payroll_year_date<=$yesterday?$yesterday:"0000-00-00";
    
    $this_month_from=date('Y-m',strtotime($current_date)).'-01';
    $this_month_to=$current_date;
    
    $last_month_from=date('Y-m',strtotime($this_month_from.' -1 month')).'-01';
    $last_month_to=date('Y-m-t',strtotime($last_month_from));
    
    $last_3month_from=date('Y-m-d', strtotime('-3 months'));
    $last_6month_from=date('Y-m-d', strtotime('-6 months'));
    
    
    $last_3month_from=$payroll_year_date<=$last_3month_from?$last_3month_from:$payroll_year_date;
    
     $last_6month_from=$payroll_year_date<=$last_6month_from?$last_6month_from:$payroll_year_date;
   
    
    if(date('w',strtotime($current_date))=='1')
    {
        $this_week_from=$this_week_to=$current_date;
    }
    else
    {
        $this_week_from=date('Y-m-d',strtotime($current_date." Last Monday "));
        $this_week_to=$current_date;
    }
    
    $this_week_from=$payroll_year_date<=$this_week_from?$this_week_from:$payroll_year_date;
    
    
    $last_week_from=date('Y-m-d',strtotime($this_week_from." -7 day "));
    $last_week_to=date('Y-m-d',strtotime($this_week_from." -1 day "));
    
    $last_week_from=$payroll_year_date<=$last_week_from?$last_week_from:$payroll_year_date;
        
        $current_date=date('Y-m-d');
        
        $day_list=array(
        "Total" => array( "M" => " AND c_date >= '".$payroll_year_date."' AND c_date <= '".$current_date."' "),
        "Today" => array( "M" => " AND  c_date = '".$current_date."' "), 
        "Yesterday" => array( "M" => " AND c_date = '".$yesterday."' "), 
        "last7days" => array( "M" => " AND c_date >= '".$last_7days."'  " ),
                              
        "last15days" => array( "M" => " AND c_date >= '".$last_15days."'  "), 
                              
                              
        "Last1Month" => array( "M" => " AND c_date >= '".$last_1month."'  "),
        "Last 3 Month" => array( "M" => " AND c_date >= '".$last_3month_from."' "),
        "Last 6 Month" => array( "M" => " AND c_date >= '".$last_6month_from."' ")
        );
        
    $final_result_str='';
    
    $circular_for='';
    
    // echo $day_list[$date_type]['M'];
    $counter=0;
    if($ctype=='overall')
    {
        $circular_for='For Overall';
        foreach($departments_arr as $did=>$dname)
        {
            // $rows_count=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM circular_tb where  del =1 ".$srch_str["M"]." AND c_from='$did' ") ;
            
            		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM circular_tb where  del =1 ".$day_list[$date_type]["M"]." AND c_from='$did' ");
            // 		echo "SELECT * FROM circular_tb where  del =1 ".$day_list[$date_type['M']]." AND c_from='$did' ";
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $rows['id'];
			 $p_title= $rows['title'];
			  $p_from_date= $rows['c_date'];
			 $p_a_for= $rows['a_for'];
            $p_c_status=$rows['c_status'];
            $p_from_dept=$rows['c_from'];
            $p_to_dept=$rows['to_dept'];
            $p_to_staff=$rows['to_staff'];
            
            $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
              $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
              $row_c_academic=mysqli_fetch_array($result_c_academic);
              $ugr_ayear=$row_c_academic['ug_academic_year'];
              $uga_ayear=$row_c_academic['uga_academic_year'];
              $pg_ayear=$row_c_academic['pg_academic_year'];
              
            
            $department_list=array();
            if($p_from_dept)
            {
                $department_list=explode(",",$p_to_dept);
                
            }
            
            $staff_list=array();
            
            if($p_to_staff)
            {
              $staff_list=explode(",",$p_to_staff);  
            }
            
            $to_dept_list="";
            
            $department_id_str='';
            $i=0;
            foreach($department_list as $did)
            {
                if($department_array[$did]!="")
                {
                   $i++;
                    if($i<=3)
                    {
                   $to_dept_list.= $department_array[$did].",";
                    } 
                }
            //   $to_dept_list.= $department_array[$did].",";
               $department_id_str.=' B.department="'.$did.'" OR';  
            }
            
            if($department_id_str)
            {
                $department_id_str=" AND (".substr($department_id_str,0,-2).")";
            }
            
            $staff_count=0;
            
            $student_count=0;
            
            $cur_date=date("Y-m-d");
            
            $total_viewed_count=0;
            
            $viewed_staff_count=0;
            $viewed_student_count=0;
            
            if($p_a_for=="all" || $p_a_for=='staff')
            {
                if($p_to_dept=="")
                {
                    $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM staff_profile_tb WHERE del=1 AND(releaving_date='0000-00-00' OR releaving_date>$cur_date)"));
                }
                
                if($p_to_dept)
                {
                    if($p_to_staff=="")
                    {
                      $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select A.id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id WHERE  A.del=1 AND B.del=1 AND (A.releaving_date="0000-00-00" or A.releaving_date>"'.$cur_date.'") '.$department_id_str.' '));   
                    }
                    
                    if($p_to_staff)
                    {
                        $staff_count=sizeof($staff_list);
                    }
                   
                }
                
                if($p_a_for=="all")
                {
                   
                   $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G'  AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                }
                
                
                $viewed_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
                $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
            }
            
            
             if($p_a_for=="student")
                {
                   
                //   $student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ")) ;
                   
                //   echo  "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ";
                
                    $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular' AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional' AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G' AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                   
                   $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                }
                
                 
            
            $total_viewed_count=$viewed_student_count+$viewed_staff_count;
            
            $total_viewers=0;
            
            $total_viewers=$student_count+$staff_count;
            
            $to_dept_list=$to_dept_list?substr($to_dept_list,0,-1):"";
            $dept_name=$department_array[$p_from_dept];
            
            if($i>3)
            {
              $to_dept_list=$to_dept_list."...........";  
            } 
            
            $counter++;
            
			$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    $final_result_str.= '<tr class="odd gradeX" >
                        <td align="center">'.$counter.'</td>
					      <td >'.ucwords($p_title).'</td>
                                
                                <td align="right">'.$p_from_date.'</td>
								
								 
								 <td >'.($p_c_status==1?'Approved':'Pending').'</td>
								 
								 <td >'.$dept_name.'</td>
								 <td >'.$to_dept_list.'</td>
								 
                                  <td >'.ucwords($p_a_for).'</td>
                                  <td align="right">'.$total_viewers.'</td>
                                  <td align="right">'.$total_viewed_count.'</td>
                                  <td align="right">'.($total_viewers-$total_viewed_count).'</td>
                                  
								
                           </tr>';
						   
			}

			}
            
        }
        
    }
    
    
    if($ctype=='staff')
    {
        $circular_for='For Staff';
        foreach($departments_arr as $did=>$dname)
        {
            // $rows_count=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM circular_tb where  del =1 ".$srch_str["M"]." AND c_from='$did' ") ;
            
            		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM circular_tb where  del =1 ".$day_list[$date_type]["M"]." AND c_from='$did' AND(a_for='all' OR a_for='staff') ");
            // 		echo "SELECT * FROM circular_tb where  del =1 ".$day_list[$date_type['M']]." AND c_from='$did' ";
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $rows['id'];
			 $p_title= $rows['title'];
			  $p_from_date= $rows['c_date'];
			 $p_a_for= $rows['a_for'];
            $p_c_status=$rows['c_status'];
            $p_from_dept=$rows['c_from'];
            $p_to_dept=$rows['to_dept'];
            $p_to_staff=$rows['to_staff'];
            
            $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
              $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
              $row_c_academic=mysqli_fetch_array($result_c_academic);
              $ugr_ayear=$row_c_academic['ug_academic_year'];
              $uga_ayear=$row_c_academic['uga_academic_year'];
              $pg_ayear=$row_c_academic['pg_academic_year'];
              
            
            $department_list=array();
            if($p_from_dept)
            {
                $department_list=explode(",",$p_to_dept);
                
            }
            
            $staff_list=array();
            
            if($p_to_staff)
            {
              $staff_list=explode(",",$p_to_staff);  
            }
            
            $to_dept_list="";
            
            $department_id_str='';
            $i=0;
            foreach($department_list as $did)
            {
                if($department_array[$did]!="")
                {
                   $i++;
                    if($i<=3)
                    {
                   $to_dept_list.= $department_array[$did].",";
                    } 
                }
            //   $to_dept_list.= $department_array[$did].",";
               $department_id_str.=' B.department="'.$did.'" OR';  
            }
            
            if($department_id_str)
            {
                $department_id_str=" AND (".substr($department_id_str,0,-2).")";
            }
            
            $staff_count=0;
            
            $student_count=0;
            
            $cur_date=date("Y-m-d");
            
            $total_viewed_count=0;
            
            $viewed_staff_count=0;
            $viewed_student_count=0;
            
            if($p_a_for=="all" || $p_a_for=='staff')
            {
                if($p_to_dept=="")
                {
                    $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM staff_profile_tb WHERE del=1 AND(releaving_date='0000-00-00' OR releaving_date>$cur_date)"));
                }
                
                if($p_to_dept)
                {
                    if($p_to_staff=="")
                    {
                      $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select A.id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id WHERE  A.del=1 AND B.del=1 AND (A.releaving_date="0000-00-00" or A.releaving_date>"'.$cur_date.'") '.$department_id_str.' '));   
                    }
                    
                    if($p_to_staff)
                    {
                        $staff_count=sizeof($staff_list);
                    }
                   
                }
                
                if($p_a_for=="all")
                {
                   
                   $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G'  AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                }
                
                
                $viewed_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
                $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
            }
            
            
             if($p_a_for=="student")
                {
                   
                //   $student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ")) ;
                   
                //   echo  "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ";
                
                    $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular' AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional' AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G' AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                   
                   $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                }
                
                 
            
            $total_viewed_count=$viewed_student_count+$viewed_staff_count;
            
            $total_viewers=0;
            
            $total_viewers=$student_count+$staff_count;
            
            $to_dept_list=$to_dept_list?substr($to_dept_list,0,-1):"";
            $dept_name=$department_array[$p_from_dept];
            
            if($i>3)
            {
              $to_dept_list=$to_dept_list."...........";  
            } 
            
            $counter++;
            
			$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    $final_result_str.= '<tr class="odd gradeX" >
                        <td align="center">'.$counter.'</td>
					      <td >'.ucwords($p_title).'</td>
                                
                                <td align="right">'.$p_from_date.'</td>
								
								 
								 <td >'.($p_c_status==1?'Approved':'Pending').'</td>
								 
								 <td >'.$dept_name.'</td>
								 <td >'.$to_dept_list.'</td>
								 
                                  <td >'.ucwords($p_a_for).'</td>
                                  <td align="right">'.$total_viewers.'</td>
                                  <td align="right">'.$total_viewed_count.'</td>
                                  <td align="right">'.($total_viewers-$total_viewed_count).'</td>
                                  
								
                           </tr>';
						   
			}

			}
            
        }
        
    }
    
     if($ctype=='student')
    {
        $circular_for='For Student';
        foreach($departments_arr as $did=>$dname)
        {
            // $rows_count=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM circular_tb where  del =1 ".$srch_str["M"]." AND c_from='$did' ") ;
            
            		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM circular_tb where  del =1 ".$day_list[$date_type]["M"]." AND c_from='$did' AND(a_for='all' OR a_for='student') ");
            // 		echo "SELECT * FROM circular_tb where  del =1 ".$day_list[$date_type['M']]." AND c_from='$did' ";
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $rows['id'];
			 $p_title= $rows['title'];
			  $p_from_date= $rows['c_date'];
			 $p_a_for= $rows['a_for'];
            $p_c_status=$rows['c_status'];
            $p_from_dept=$rows['c_from'];
            $p_to_dept=$rows['to_dept'];
            $p_to_staff=$rows['to_staff'];
            
            $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
              $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
              $row_c_academic=mysqli_fetch_array($result_c_academic);
              $ugr_ayear=$row_c_academic['ug_academic_year'];
              $uga_ayear=$row_c_academic['uga_academic_year'];
              $pg_ayear=$row_c_academic['pg_academic_year'];
              
            
            $department_list=array();
            if($p_from_dept)
            {
                $department_list=explode(",",$p_to_dept);
                
            }
            
            $staff_list=array();
            
            if($p_to_staff)
            {
              $staff_list=explode(",",$p_to_staff);  
            }
            
            $to_dept_list="";
            
            $department_id_str='';
            $i=0;
            foreach($department_list as $did)
            {
                if($department_array[$did]!="")
                {
                   $i++;
                    if($i<=3)
                    {
                   $to_dept_list.= $department_array[$did].",";
                    } 
                }
            //   $to_dept_list.= $department_array[$did].",";
               $department_id_str.=' B.department="'.$did.'" OR';  
            }
            
            if($department_id_str)
            {
                $department_id_str=" AND (".substr($department_id_str,0,-2).")";
            }
            
            $staff_count=0;
            
            $student_count=0;
            
            $cur_date=date("Y-m-d");
            
            $total_viewed_count=0;
            
            $viewed_staff_count=0;
            $viewed_student_count=0;
            
            if($p_a_for=="all" || $p_a_for=='staff')
            {
                if($p_to_dept=="")
                {
                    $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM staff_profile_tb WHERE del=1 AND(releaving_date='0000-00-00' OR releaving_date>$cur_date)"));
                }
                
                if($p_to_dept)
                {
                    if($p_to_staff=="")
                    {
                      $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select A.id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id WHERE  A.del=1 AND B.del=1 AND (A.releaving_date="0000-00-00" or A.releaving_date>"'.$cur_date.'") '.$department_id_str.' '));   
                    }
                    
                    if($p_to_staff)
                    {
                        $staff_count=sizeof($staff_list);
                    }
                   
                }
                
                if($p_a_for=="all")
                {
                   
                   $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G'  AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                }
                
                
                $viewed_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
                $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
            }
            
            
             if($p_a_for=="student")
                {
                   
                //   $student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ")) ;
                   
                //   echo  "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ";
                
                    $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular' AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional' AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G' AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                   
                   $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                }
                
                 
            
            $total_viewed_count=$viewed_student_count+$viewed_staff_count;
            
            $total_viewers=0;
            
            $total_viewers=$student_count+$staff_count;
            
            $to_dept_list=$to_dept_list?substr($to_dept_list,0,-1):"";
            $dept_name=$department_array[$p_from_dept];
            
            if($i>3)
            {
              $to_dept_list=$to_dept_list."...........";  
            } 
            
            $counter++;
            
			$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    $final_result_str.= '<tr class="odd gradeX" >
                        <td align="center">'.$counter.'</td>
					      <td >'.ucwords($p_title).'</td>
                                
                                <td align="right">'.$p_from_date.'</td>
								
								 
								 <td >'.($p_c_status==1?'Approved':'Pending').'</td>
								 
								 <td >'.$dept_name.'</td>
								 <td >'.$to_dept_list.'</td>
								 
                                  <td >'.ucwords($p_a_for).'</td>
                                  <td align="right">'.$total_viewers.'</td>
                                  <td align="right">'.$total_viewed_count.'</td>
                                  <td align="right">'.($total_viewers-$total_viewed_count).'</td>
                                  
								
                           </tr>';
						   
			}

			}
            
        }
        
    }
    
    if($ctype=='department')
    {
        $circular_for='For '.$department_array[$dept_id];
        
            // $rows_count=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM circular_tb where  del =1 ".$srch_str["M"]." AND c_from='$did' ") ;
            
            		$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM circular_tb where  del =1 ".$day_list[$date_type]["M"]." AND c_from='$dept_id' ");
            // 		echo "SELECT * FROM circular_tb where  del =1 ".$day_list[$date_type['M']]." AND c_from='$did' ";
 $row_count= mysqli_num_rows($result);
 if($row_count>0){
		while(($rows=mysqli_fetch_array($result))!=false)
	   {
			$p_id = $rows['id'];
			 $p_title= $rows['title'];
			  $p_from_date= $rows['c_date'];
			 $p_a_for= $rows['a_for'];
            $p_c_status=$rows['c_status'];
            $p_from_dept=$rows['c_from'];
            $p_to_dept=$rows['to_dept'];
            $p_to_staff=$rows['to_staff'];
            
            $sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
              $result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
              $row_c_academic=mysqli_fetch_array($result_c_academic);
              $ugr_ayear=$row_c_academic['ug_academic_year'];
              $uga_ayear=$row_c_academic['uga_academic_year'];
              $pg_ayear=$row_c_academic['pg_academic_year'];
              
            
            $department_list=array();
            if($p_from_dept)
            {
                $department_list=explode(",",$p_to_dept);
                
            }
            
            $staff_list=array();
            
            if($p_to_staff)
            {
              $staff_list=explode(",",$p_to_staff);  
            }
            
            $to_dept_list="";
            
            $department_id_str='';
            $i=0;
            foreach($department_list as $did)
            {
                if($department_array[$did]!="")
                {
                   $i++;
                    if($i<=3)
                    {
                   $to_dept_list.= $department_array[$did].",";
                    } 
                }
            //   $to_dept_list.= $department_array[$did].",";
               $department_id_str.=' B.department="'.$did.'" OR';  
            }
            
            if($department_id_str)
            {
                $department_id_str=" AND (".substr($department_id_str,0,-2).")";
            }
            
            $staff_count=0;
            
            $student_count=0;
            
            $cur_date=date("Y-m-d");
            
            $total_viewed_count=0;
            
            $viewed_staff_count=0;
            $viewed_student_count=0;
            
            if($p_a_for=="all" || $p_a_for=='staff')
            {
                if($p_to_dept=="")
                {
                    $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id FROM staff_profile_tb WHERE del=1 AND(releaving_date='0000-00-00' OR releaving_date>$cur_date)"));
                }
                
                if($p_to_dept)
                {
                    if($p_to_staff=="")
                    {
                      $staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],'select A.id FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON B.staff_id=A.id WHERE  A.del=1 AND B.del=1 AND (A.releaving_date="0000-00-00" or A.releaving_date>"'.$cur_date.'") '.$department_id_str.' '));   
                    }
                    
                    if($p_to_staff)
                    {
                        $staff_count=sizeof($staff_list);
                    }
                   
                }
                
                if($p_a_for=="all")
                {
                   
                   $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional'  AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G'  AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                }
                
                
                $viewed_staff_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM staff_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.staff_id=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
                $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                
            }
            
            
             if($p_a_for=="student")
                {
                   
                //   $student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ")) ;
                   
                //   echo  "SELECT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id WHERE A.del=1  AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND (B.academic_year='$ugr_ayear' OR B.academic_year='$uga_ayear' OR B.academic_year='$pg_ayear') ";
                
                    $ugr_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$ugr_ayear' AND B.academic_batch='regular' AND C.course_name='U.G' AND C.del=1 ")) ;
                   
                   $uga_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$uga_ayear' AND B.academic_batch='additional' AND C.course_name='U.G' AND C.del=1 ")) ;
                   $pg_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT DISTINCT A.id FROM student_profile_tb AS A INNER JOIN student_academic_tb AS B ON A.id=B.s_id INNER JOIN basic_setup_course_tb AS C ON C.id=B.course_id WHERE A.del=1 AND B.del=1 AND (A.releaving_date='0000-00-00' OR A.releaving_date>'$cur_date') AND B.academic_year='$pg_ayear' AND B.academic_batch='regular' AND C.course_name='P.G' AND C.del=1 ")) ;
                   $student_count=$ugr_count+$uga_count+$pg_count;
                   
                   $viewed_student_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT A.id FROM student_profile_tb AS A INNER JOIN circular_read_tb AS B ON A.register_no=B.staff_id WHERE A.del=1 AND B.del=1 AND B.c_read=2 AND B.circular_id='$p_id' "));
                }
                
                 
            
            $total_viewed_count=$viewed_student_count+$viewed_staff_count;
            
            $total_viewers=0;
            
            $total_viewers=$student_count+$staff_count;
            
            $to_dept_list=$to_dept_list?substr($to_dept_list,0,-1):"";
            $dept_name=$department_array[$p_from_dept];
            
            if($i>3)
            {
              $to_dept_list=$to_dept_list."...........";  
            } 
            
            $counter++;
            
			$p_from_date = date("d-m-Y",strtotime ($p_from_date)); 
                    $final_result_str.= '<tr class="odd gradeX" >
                        <td align="center">'.$counter.'</td>
					      <td >'.ucwords($p_title).'</td>
                                
                                <td align="right">'.$p_from_date.'</td>
								
								 
								 <td >'.($p_c_status==1?'Approved':'Pending').'</td>
								 
								 <td >'.$dept_name.'</td>
								 <td >'.$to_dept_list.'</td>
								 
                                  <td >'.ucwords($p_a_for).'</td>
                                  <td align="right">'.$total_viewers.'</td>
                                  <td align="right">'.$total_viewed_count.'</td>
                                  <td align="right">'.($total_viewers-$total_viewed_count).'</td>
                                  
								
                           </tr>';
						   
			}

			}
            
        
        
    }
    
    
    
    if($final_result_str=='')
    {
        
			$final_result_str= '<tr class="odd gradeX"><td colspan="10">No data available</td> </tr>';

			
    }
    
  
}




function t_to_m($time)
{
  $time_array=explode(':',$time);
  return (($time_array[0]*60)+$time_array[1])+0;
}



?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>Student Report</title>
 <link href="css/style_print.css?v=<?PHP echo date('dmyH;is'); ?>" rel="stylesheet"> 
<style>
h1, h2, h3, h4, h5, h6, p {margin: 5px 0px; }
#printHeaderpanel, .header_table{ width:850px; }
<?PHP if($d_flag==8) echo '@media print{ table tbody tr { background:none!important; } table tr td{ background:none; color:#333; } }'; ?>
</style>
</head>
<body   style="padding-left:50px;">
<div style="width:850px; margin:20px 10px 20px 30px;">
<?PHP 

$att_header=array();
$att_header[0]='Circular Report '.$circular_for;

$date_str='';

if($cdate)
{
    if($cdate==$current_date)
    {
       $date_str=date('d-m-Y',strtotime($cdate)); 
    }
    else if($cdate==date('Y-m-d',strtotime($current_date." -1 day ")))
    {
        $date_str=date('d-m-Y',strtotime($cdate)); 
    }
    else
    {
       $date_str=date('d-m-Y',strtotime($cdate))." To ".date('d-m-Y',strtotime($current_date));  
    }
    
}

$att_header[1]=$date_str;
$print_setup=array();
$header_text1=callPrintHeader($att_header,$print_setup,'large','pass');
echo $header_text1[0]; 
          
          
   echo stripslashes($f_report_title) ?>
   
   <table border="0" cellpadding="5" cellspacing="0" class="table table-bordered" id="sample_1">
        <thead>
            <tr>
            <th>S NO</th>
            <th>Circular Title </th>
    								 
    		<th>Circular Date</th>
    		<th>Circular Status</th>
    		<th>Circular From Dept</th>
    		<th>Circular To Dept</th>
    		<th>Circular For</th>
    		<th>Tt.No.of Viewers</th>
    		<th>Viewed Viewer</th>
    		<th>Pending Viewers</th>
                                      
    		 </tr>                      
        </thead>
        <tbody>
            <?PHP
            echo $final_result_str;
            ?>
        </tbody>
        
    </table>
                                
   
  
</div>
</body>
</html>
