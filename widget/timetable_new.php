<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include_once('config.php');
date_default_timezone_set(ADMIN_TIME_ZONE);

function getTimeTable($course_name,$degree_name,$ac_year, $course_year,$year_term, $academic_type)
{
  $days = array('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday');
  $temp_period_array=array();
  $final_period_array=array();
  $final_period_time_array=array();
  $sql_section='SELECT * FROM  period_set_up_v1 WHERE course_name="'.$course_name.'" AND  academic_year="'.$ac_year.'" AND  year_year="'.$course_year.'"  AND  semester_year="'.$year_term.'" AND  academic_type="'.$academic_type.'" AND from_time!="00:00:00" AND to_time!="00:00:00"  AND del!=0 ORDER BY p_days ASC, p_order ASC';
  
  $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
  $max_period=0;
  $break_period_check=array();
  while(($row_section=mysqli_fetch_array($result_section))!=false)
  {
       $s_id=$row_section['id'];
       $period_no=$row_section['period_no'];
       $from_time=$row_section['from_time'];
       $to_time=$row_section['to_time'];
       $prd_days=$row_section['p_days'];
       $prd_order=$row_section['p_order'];
       $period_no=stripslashes($period_no);
       $from_time=stripslashes($from_time);
       $to_time=stripslashes($to_time);
       if($from_time && $from_time!='00:00:00'){
       $from_time=date('Y-m-d ').$from_time;
       $from_time=date('h:i a',strtotime($from_time));
       }
       else
         $from_time='00:00';
       if($to_time && $to_time!='00:00:00'){
       $to_time=date('Y-m-d ').$to_time;
       $to_time=date('h:i a',strtotime($to_time));
       }
       else
         $to_time='00:00';

       $prd_days_array=explode(',',$prd_days);
       foreach($prd_days_array as $p_day)
       {
           $temp_period_array[$p_day][$prd_order]['period']=$period_no;
           $temp_period_array[$p_day][$prd_order]['ftime']=$from_time;
           $temp_period_array[$p_day][$prd_order]['ttime']=$to_time;
           if($max_period<$prd_order)
           $max_period=$prd_order;
           if(strtolower($period_no)=='break')
           {
           $break_period_check['period'][$prd_order]=$prd_order;
           $break_period_check['day'][$p_day][$prd_order]['time']=$from_time.$to_time;
           }

           $temp_period_array[$p_day]['comp'].=$prd_order.'-'.$from_time.'-'.$to_time;
           $temp_period_array[$p_day]['split'][$prd_order]=$prd_order.'-'.$from_time.'-'.$to_time;

       }
  }
  /////////////Sort Period Order/////////////////////
  $first_day='';
  for($d=0;$d<sizeof($days);$d++)
  {
    $day_details=$temp_period_array[$days[$d]];
    if(sizeof($day_details)>0)
    {
      if($first_day=='')
      $first_day=$days[$d];
      ksort($day_details);
      $final_period_array[$days[$d]]=$day_details;
    }
  }
  /////////////Merge Same Time Period /////////////////////
  $temp_prev_day='';
  foreach($final_period_array as $day => $day_period)
  {
  $final_period_array[$day]['row']=1;
  if($temp_prev_day=='')
  $temp_prev_day=$day;
  else
  {
   if($final_period_array[$day]['comp']!=$final_period_array[$temp_prev_day]['comp'])
   $final_period_array[$day]['row']=2;
   $temp_prev_day=$day;
  }
  foreach($day_period as $porder => $ptimes)
  {
   $cfrom_time=$ptimes['ftime'];
   $cto_time=$ptimes['ttime'];
   $cord=$porder+1;
   $colspan=0;
   for($i=$cord;$i<=$max_period;$i++)
   {
     if($cfrom_time==$day_period[$cord]['ftime'] && $cto_time==$day_period[$cord]['ttime'])
     $colspan++;
     $cord++;
   }
   if($colspan>0)
   $final_period_array[$day][$porder]['col']=$colspan;
  }

  }


  /////////////  Check Break Continuous /////////////////////
    foreach($break_period_check['period'] as $porder)
    {
      $same_period=0;
      $p_ptime='';
      $p_sday='';
      foreach($final_period_array as $day => $day_period)
      {
        $c_ptime=$break_period_check['day'][$day][$porder]['time'];
        if($p_ptime==''){
        $p_ptime=$c_ptime;
        $same_period=$final_period_array[$day]['row'];
        $p_sday=$day;
        }
        else if($p_ptime!=$c_ptime)
        {
          $final_period_array[$p_sday][$porder]['row']=$same_period;
          $p_ptime=$c_ptime;
          $same_period=$final_period_array[$day]['row'];
          $p_sday=$day;
        }
        else {
           $same_period+=$final_period_array[$day]['row'];
           $final_period_array[$day][$porder]['row']='-1';
        }
      }
        $final_period_array[$p_sday][$porder]['row']=$same_period;

    }
    $fresult['max']=$max_period;
    $fresult['first']=$first_day;
    $fresult['time']=$final_period_array;

return $fresult;
}

 ?>
