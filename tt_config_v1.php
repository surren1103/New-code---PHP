<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');


$course_name_ref=$_POST['course_name'];
$current_yr_ref=$_POST['current_yr'];
$term_ref=$_POST['term_sem'];

$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$course_name_ref.'-'.$current_yr_ref,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);

$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_array['U.G']['regular']=$row_c_academic['ug_academic_year'];
$academic_year_array['U.G']['additional']=$row_c_academic['uga_academic_year'];
$academic_year_array['P.G']['regular']=$row_c_academic['pg_academic_year'];

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?PHP   echo $basic_style_details_array['basic'] . $basic_style_details_array['date_picker'] . $basic_style_details_array['drop_down']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
.allocate_info{ clear:both; padding:0px; font-size:11px; color:#333; }
.ver_text{
  -webkit-transform-origin: 100% 100%;
  -webkit-transform: rotate(270deg);
  -moz-transform: rotate(270deg);
  -o-transform: rotate(270deg);
  height: 30px;
  font-size:30px;
  position: absolute;
  top: 50%;
}
.calendar {
    width: 90px;
    font-size: 10px !important;
    padding: 6px 2px !important;
}
.modal-dialog {
    width: 850px;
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
         <div id="top_notification"><div class="top_notification_message" id="top_tinfo"><?PHP echo $report; ?></div></div>


    <form class="cmxform form-horizontal tasi-form" enctype="multipart/form-data" id="signupForm" method="post" >




       <section class="panel">
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Course & Academic year <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
               <select name="course_name" id="course_name" class="form-control"  onchange="<?PHP echo $bstr ?> this.form.submit();">
          <option value="">--Select Course--</option>
          <?PHP
          $ref_course_id='';
          $ref_academic_year='';
          $ref_course_name='';
          $ref_academic_type='';

           $sql_section='SELECT * FROM basic_setup_course_tb WHERE  del=1 ORDER BY c_order ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);

             while(($row_section=mysqli_fetch_array($result_section))!=false)
               {
                $c_id=$row_section['id'];
                $course_name=$row_section['course_name'];
                $full_part_time=$row_section['full_part_time'];
                $degree_name=$row_section['degree_name'];
                $degree_short_name=$row_section['degree_short_name'];
                $department_name=$row_section['department_name'];
                $department_short_name=$row_section['department_short_name'];
                $year_of_start=$row_section['year_of_start'];
                $course_duration=$row_section['course_duration'];

                $degree_name=stripslashes($degree_name);
                $course_duration=stripslashes($course_duration);
                $department_name=stripslashes($department_name);
                $full_part_time=stripslashes($full_part_time);

                if(trim($department_name)!='' && trim($department_name)!='-')
                $department_name=' - '.$department_name;
                else
                $department_name='';
                $a_year_temp1=explode('-',$academic_year_array[$course_name]);
               $a_year_1=$a_year_temp1[0];
                 if($full_part_time=='Full Time')
                $full_part_time='FT';
                else
                $full_part_time='PT';



              //   for($i=$a_year_1;$i>=$year_of_start;$i--)
         // 	{
            $ac_year=$academic_year_array[$course_name]['regular'];//$i.'-'.($i+1);

            if($course_name_ref==$c_id.'___'.$ac_year.'___regular')
          {
           $ref_course_id=$c_id;
           $ref_academic_year=$ac_year;
           $ref_course_name=$course_name;
           $ref_academic_type='regular';
            echo '<option value="'.$c_id.'___'.$ac_year.'___regular" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';
          }
            else
            echo '<option value="'.$c_id.'___'.$ac_year.'___regular">'.$degree_name.$department_name.' | '.$ac_year.' (Regular)</option>';

          if($academic_year_array[$course_name]['additional']){
            $ac_year=$academic_year_array[$course_name]['additional']; 
            if($course_name_ref==$c_id.'___'.$ac_year.'___additional')
          {
           $ref_course_id=$c_id;
           $ref_academic_year=$ac_year;
           $ref_course_name=$course_name;
           $ref_academic_type='additional';
            echo '<option value="'.$c_id.'___'.$ac_year.'___additional" selected="selected">'.$degree_name.$department_name.' | '.$ac_year.' (Additional)</option>';
          }
            else
            echo '<option value="'.$c_id.'___'.$ac_year.'___additional">'.$degree_name.$department_name.' | '.$ac_year.' (Additional)</option>';
          }

          //	}

               }
               ?>
           </select>
             </div>
         </div>
         <?PHP
         if($ref_academic_year!='' && $ref_course_id!='')
         {
         ?>
         <div class="form-group ">
             <label   class="control-label col-sm-2">Year <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
               <?PHP

             $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $row_section=mysqli_fetch_array($result_section);
              $c_id=$row_section['id'];
              $total_semester=$row_section['total_semester'];
              for($i=1;$i<=$total_semester;$i++)
              {
              if($current_yr_ref==$i)
              echo '<label><input name="current_yr" type="radio" id="current_yr"  value="'.$i.'" onclick="'.$bstr.' this.form.submit();" checked> '.$i.' Year &nbsp; </label>';
              else
              echo '<label><input name="current_yr" type="radio" id="current_yr"  value="'.$i.'" onclick="'.$bstr.' this.form.submit()"> '.$i.' Year &nbsp; </label>';
              }
               ?>
             </div></div>
             
             <div class="form-group ">
             <label   class="control-label col-sm-2">Term <span class="text-danger" >*</span></label>
             <div class="col-sm-5">
               <?PHP

             $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$ref_course_id.'"  AND del=1 ORDER BY course_name ASC';
             $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
             $row_section=mysqli_fetch_array($result_section);
              $c_id=$row_section['id'];
              $total_semester=$row_section['semester_per_year'];
              for($i=1;$i<=($total_semester+1);$i++)
              {
                  if($i>$total_semester)$t='Ext';
                else $t=$i;
              if($term_ref==$i)
              echo '<label><input name="term_sem" type="radio" id="term_sem"  value="'.$i.'" onclick="'.$bstr.' this.form.submit();" checked> '.$t.' &nbsp; </label>';
              else
              echo '<label><input name="term_sem" type="radio" id="term_sem"  value="'.$i.'" onclick="'.$bstr.' this.form.submit()"> '.$t.' &nbsp; </label>';
              }
               ?>
             </div>
         </div>



           <?PHP
   }
         ?>

         <?PHP if($ref_academic_year!=''  && $ref_course_name!='' && $ref_course_id!=''  && $current_yr_ref!=''  && $term_ref!='')
         {
           $a_year_temp=$ref_academic_year;
           $course_name=$ref_course_name;
           $degree_name=$ref_course_id;
           $current_yr=$current_yr_ref;
           $academic_type=$ref_academic_type;
           $year_term=$term_ref;


           $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_no FROM basic_subject_batch_tb WHERE course_id="'.$degree_name.'" AND academic_year="'.$a_year_temp.'" AND current_year="'.$current_yr.'" AND academic_type="'.$academic_type.'" AND del=1 ORDER BY batch_no+0 DESC LIMIT 0,1'));
           $total_batch_ref=1;
           $f_batch_str=array();
           if($sql_batch[0]>0)
           $total_batch_ref=$sql_batch[0];
           $bstr='A';
           for($b=1;$b<=$total_batch_ref;$b++)
             $f_batch_str[$b]=$bstr++;

           $sql_section='SELECT * FROM blocks_tb WHERE  del=1   ORDER BY block_name ASC';
           $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
           $block_details_array=array();
           $block_details_string='';
           while(($row_section=mysqli_fetch_array($result_section))!=false)
           {
           	  $block_id=$row_section['id'];
           	  $blocks_name=$row_section['block_name'];
           	  $blocks_name=stripslashes($blocks_name);
              $sql_sroom='SELECT * FROM rooms_tb WHERE  del=1  AND block_id="'.$block_id.'" ORDER BY room_name ASC';
              $result_sroom=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sroom);
              if(mysqli_num_rows($result_sroom)>0){
           	  $block_details_array[$block_id]['name']=$blocks_name;
              $block_details_string.='<optgroup label="'.$blocks_name.'">';
              while(($row_sroom=mysqli_fetch_array($result_sroom))!=false)
              {
              	 $r_room_id=$row_sroom['id'];
                 $r_room_name= $row_sroom['room_name'];
              	 $r_room_name=stripslashes($r_room_name);
              	 $block_details_array[$block_id]['room'][$r_room_id]=$r_room_name;
                 $block_details_string.='<option value="'.$r_room_id.'">'.$r_room_name.'</option>';
              }
              $block_details_string.='</optgroup>';
              }

           }

           ?>
       <div class="form-group" id="timetable_disp">
       <div class="col-sm-12">
         <?PHP

        include("timetable_new.php");
        $fresult=getTimeTable($course_name,$degree_name,$a_year_temp,$current_yr,$year_term,$academic_type);
        $max_period=$fresult['max'];
        $first_day=$fresult['first'];
        $final_period_array=$fresult['time'];



        $subject_subcat_array=array();
        $result_dept=mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM  subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
        while(($row_dept=mysqli_fetch_array($result_dept))!=false)
        {
        $r_department_name=$row_dept['category_name'];
        $r_id=$row_dept['id'];
        $r_department_name=stripslashes($r_department_name);
        $subject_subcat_array[$r_id]=$r_department_name;
        }

        $subject_list_array=array();
        $subject_list_string='';
        $subject_list_string1='';
        $sql_sub="SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, B.short_subject_name FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid WHERE A.del=1 AND A.academic_year='$a_year_temp' AND A.course_id='$degree_name' AND A.semester_no='$current_yr' AND B.del=1 ORDER BY A.subject_order ASC";
        $result_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
        while(($row_tsection=mysqli_fetch_array($result_sub))!=false)
        {
            $subject_id=$row_tsection[0];
            $subject_name=$row_tsection[1];
            $t_sid=$row_tsection[2];
            $t_subject_id=$row_tsection[3];
            $t_subject_name=$row_tsection[4];
            $t_subject_cat=$row_tsection[5];
            $t_batch=$row_tsection[6];
            $t_dept=$row_tsection[7];
            $t_subject_sname=$row_tsection[8];

            $subject_id=stripslashes($subject_id);
            $subject_name=stripslashes($subject_name);
            $t_subject_id=stripslashes($t_subject_id);
            $t_subject_name=stripslashes($t_subject_name);
            $t_subject_sname=stripslashes($t_subject_sname);
            $t_subject_cat=$subject_subcat_array[$t_subject_cat];
            if($t_batch==1)
            $t_total_batch=$total_batch_ref;
            else
            $t_total_batch=1;

              $subject_id_tmp=$t_sid;
              $fname=$t_subject_id.' | '.$t_subject_name.' | '.$t_subject_cat;
              $sname=$t_subject_sname.' ('.substr($t_subject_cat,0,2).')';
              $subject_list_array[$subject_id_tmp]['name']=$fname;
              $subject_list_array[$subject_id_tmp]['sname']=$sname;
              $subject_list_array[$subject_id_tmp]['dept']=$t_dept;
              $subject_list_array[$subject_id_tmp]['batch']=$t_total_batch;
              $subject_list_string.='<option value="'.$subject_id_tmp.'">'.$fname.'</option>';
              $subject_list_string1.='
              <input value="'.$sname.'" type="hidden" id="short_'.$subject_id_tmp.'" />
              <input value="'.$t_total_batch.'" type="hidden" id="sbtch_'.$subject_id_tmp.'" />';

        }

        $sql_staff="SELECT A.id, A.staff_id, A.staff_title, A.staff_name, A.staff_initial FROM staff_profile_tb AS A INNER JOIN staff_designation_tb AS B ON A.id=B.staff_id WHERE A.del=1 AND (A.releaving_date ='0000-00-00' OR A.releaving_date>DATE(NOW())) AND B.del=1 AND B.is_academic=1  ORDER BY A.staff_id ASC";
        $result_staff=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_staff);
        $staff_id_array=array();
        while(($row_staff=mysqli_fetch_array($result_staff))!=false)
        {
            $st_id=$row_staff['id'];
            $staff_id=$row_staff['staff_id'];
            $subject_list_string1.='<input value="'.$staff_id.'" type="hidden" id="staff_'.$st_id.'" />';
            $staff_id_array[$st_id]=$staff_id;
        }


         echo '
         <input type="hidden" name="tt_course" id="tt_course" value="'.$degree_name.'" />
         <input type="hidden" name="tt_ayear" id="tt_ayear" value="'.$a_year_temp.'" />
         <input type="hidden" name="tt_cyear" id="tt_cyear" value="'.$current_yr.'" />
         <input type="hidden" name="tt_cacademic" id="tt_cacademic" value="'.$academic_type.'" />

         <table width="100%" border="0" cellspacing="0" cellpadding="5" class="table-bordered">
   	    <tr bgcolor="#AAAAAA">
         <td width="10%" nowrap="nowrap" >Day/Time </td> ';
         $day_period=$final_period_array[$first_day];
         for($i=1;$i<=$max_period;$i++)
         {
           $ptimes=$day_period[$i];
           $colspan='';
           if($ptimes['col']>0){
           $colspan=" colspan='".($ptimes['col']+1)."' ";
           $i+=$ptimes['col'];
           }
           echo '<td '.$colspan.' class="text-center">'.$ptimes['ftime'].' - <br> '.$ptimes['ttime'].'</td>';
         }
         echo '</tr>';


         $prev_day='';
         $counter=0;
         $pcounter=0;
         foreach($final_period_array as $day => $day_period)
         {
           $trow_span=0;
           $subrow_span=$trow_txt='';
           if($final_period_array[$day]['row']==2 && $prev_day ){
           $trow_span=2;
           $trow_txt=" rowspan='2' ";
           }
           if($pcounter%2==0)
           $bgcolor=" bgcolor='#F4F4F4' ";
           else
           $bgcolor=" bgcolor='#D4D4D4' ";
           $pcounter++;

           echo ' <tr '.$bgcolor.'>
           <td valign="top" nowrap="nowrap" '.$trow_txt.' >'.ucwords($day).'</td>';

           for($i=1;$i<=$max_period;$i++)
           {
             $ptimes=$day_period[$i];
             $c_prd=$ptimes['period'];
             if($ptimes['row']!='-1'){

               $time_table_current='';
               $time_table_current1='';
              if(strtolower($ptimes['period'])!='break' && $ptimes['period']){

              $time_table_current='
              <input type="hidden" id="tmp_day_'.$counter.'" value="'.$day.'" />
              <input type="hidden" id="tmp_period_'.$counter.'" value="'.$c_prd.'" />
              ';

              $temp_sub_list=array();
              $sql_tsub="SELECT id, subject_id, staff_id, batch_no,topic_id FROM timetable_tb_new WHERE del=1 AND course_id='$degree_name' AND academic_year='$a_year_temp' AND current_year='$current_yr' AND academic_type='$academic_type' AND t_day='$day' AND period='$c_prd'  ORDER BY id ASC";
              $result_tsub=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_tsub);
              $scount=0;
              while(($row_tt=mysqli_fetch_array($result_tsub))!=false)
              {
                $tt_id=$row_tt['id'];
                $tt_subject_id=$row_tt['subject_id'];
                $tt_staff_id=$row_tt['staff_id'];
                $tt_batch_no=$row_tt['batch_no'];
                $tt_topic_id=$row_tt['topic_id'];



                $tt_staff_id_list=explode(',',$tt_staff_id);
                $tt_sub_staff='';
                foreach($tt_staff_id_list as $stf_id)
                {
                    $stf_id=trim($stf_id);
                    if($stf_id)
                    $tt_sub_staff.=$staff_id_array[$stf_id].', ';
                }
                $tt_sub_staff=substr($tt_sub_staff,0,-2);
                $tmp_btch_no=$subject_list_array[$tt_subject_id]['sname'];
                if($subject_list_array[$tt_subject_id]['batch']>1 && $f_batch_str[$tt_batch_no])
                $tmp_btch_no.=" <small>(#".$f_batch_str[$tt_batch_no].")</small>";
                $temp_sub_list[]="<strong>$tmp_btch_no:</strong><small> $tt_sub_staff</small><br>";

                $scount++;
              }
              $temp_sub_list1='';
              if(sizeof($temp_sub_list)>5)
              {
                for($t=0;$t<5;$t++)
                {
                  $temp_sub_list1.=$temp_sub_list[$t];
                }
                $temp_sub_list1.="+".(sizeof($temp_sub_list)-5)." more...";
              }
              else
              $temp_sub_list1=implode('',$temp_sub_list);

               $time_table_current='
               <input type="checkbox" name="gp_update[]" id="gp_update_'.$counter.'" value="'.$counter.'"  style="float:left; margin:2px;" />
               <i class="icon-pencil edit_icon1" id="edit1_btn_'.$counter.'" style="float:left; font-size: 10px; background-color: #6B2D40; color:#FFF; padding:3px; margin:2px; display:none;" onclick="callUpdate(\'group\',0)"> G.Edit</i>

               <span onclick="callUpdate('.$counter.',0)" >
               <i class="icon-pencil edit_icon" id="edit_btn_'.$counter.'" style="float:left; font-size: 10px; background-color: #FE859E; color:#FFF; padding:3px; margin:2px;"></i>  <p class="allocate_info"><span id="updated_info_'.$counter.'">'.$temp_sub_list1.'</span>'.$time_table_current.'</p></span>';
               $time_table_current1=$counter;
               $counter++;
             }
             else if($ptimes['period']){
               $time_table_current="<p class='ver_text'>Break</p>";
             }

             $colspan='';
             $rowspan='';
             if($ptimes['col']>0){
             $colspan=" colspan='".($ptimes['col']+1)."' ";
             $i+=$ptimes['col'];
             }
             if($ptimes['row']>1)
             $rowspan=" rowspan='".($ptimes['row'])."' ";

             if($final_period_array[$day]['split'][$i]!=$final_period_array[$prev_day]['split'][$i] && $prev_day && $final_period_array[$day]['split'][$i]){
             echo '<td valign="top" '.$colspan.$rowspan.' class="text-center" bgcolor="#AAAAAA">'.$ptimes['ftime'].' -  '.$ptimes['ttime'].'</td>';
             $subrow_span.='<td  height="50" valign="top" '.$colspan.' style="padding:0px; cursor:pointer;" class="gc_block" id="gc_'.$time_table_current1.'" onclick="callgroupcheck()">'.$time_table_current.'</td>';
             }
             else {
               if($trow_span>0 || $ptimes['row']>1)
               $rowspan=" rowspan='".($ptimes['row']+$trow_span)."' ";
             echo '<td height="50" valign="top" '.$colspan.$rowspan.' style="padding:0px; cursor:pointer;" class="gc_block" id="gc_'.$time_table_current1.'" onclick="callgroupcheck()">'.$time_table_current.'</td>';
             }
           }
           }

            $prev_day=$day;

           echo '</tr>';
           if($trow_span>0)
           echo '<tr '.$bgcolor.'>'.$subrow_span.'</tr>';
         }
         echo '</table>';



         ?>
      </div>
      </div>
      <div class="form-group" id="timetable_data" style="display:none;">
        <div class="col-sm-offset-2 col-sm-6 padding-tb15 text-right">
    <a class="btn btn-info" onclick="closeTimetable()" href="#"> &lt;&lt; Back</a>
    </div>

        <div class="col-sm-8" id="timetable_period"> </div>

      </div>
<input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111) ?>" />

  <div id="update_message"></div>
<?PHP } ?>
<?PHP   echo $report ?>
        </div>
       </div>
       </section>





<?PHP echo $time_table_data ?>

                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="update_script">  </span>
<textarea id="subject_text" style="display:none; width:10px; height:10x" cols="1" rows="1"><?PHP echo htmlentities($subject_list_string,ENT_QUOTES); ?></textarea>
<textarea id="roomno_text" style="display:none; width:10px; height:10x" cols="1" rows="1"><?PHP echo htmlentities($block_details_string,ENT_QUOTES); ?></textarea>
<textarea id="update_id_list" style="display:none; width:10px; height:10x" cols="1" rows="1"></textarea>


<?PHP echo $subject_list_string1 ?>
 <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['drop_down'].$basic_js_details_array['date_picker']; ?>
<script>
function closeTimetable(){
  $('#timetable_disp').css('display','block');
  $('#timetable_data').css('display','none');
}
function tsubject_types()
{
  $('#prd_count').css('display','block');
  if(document.getElementById('period_type').checked==true)
  $('#prd_count').css('display','none');
  $('#btn_go').css('display','block');
  $('#tt_entry').css('display','none');
}
function callgroupcheck(){
var gp_update=document.getElementsByName('gp_update[]');
var gp_list=0;
$(".edit_icon").css("display","block");
$(".edit_icon1").css("display","none");
$(".gc_block").css("background-color","inherit");


for(var i=0;i<gp_update.length;i++)
{
  if(gp_update[i].checked==true)
  {
  gp_list=1;
  $("#edit_btn_"+gp_update[i].value).css("display","none");
  $("#edit1_btn_"+gp_update[i].value).css("display","block");
  $("#gc_"+gp_update[i].value).css("background-color","#90E34E");
  }
}

}

function saveTimetable(){
      dataString = $("#signupForm").serialize();
      $('#update_message').html('<div class="alert alert-warning fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Updating!</strong> Please wait...</div>');
      $('#top_tinfo').html('<div class="alert alert-warning fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Updating!</strong> Please wait...</div>');

      $.ajax({
        type: "POST",
        url: "tt_config_more_v1.php",
        data: dataString+"&Save=Save",
        success: function(responseText) {
  			var obj = JSON.parse(responseText);
		if(obj[0]==1){
		 $('#update_message').html('<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>');
 		 $('#top_tinfo').html('<div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>');
  //   $('#timetable_disp').css('display','block');
  //   $('#timetable_data').css('display','none');
     var gp_list_tmp=$('#update_id_list').html();
     if(gp_list_tmp){
       var gp_list=gp_list_tmp.split(',');
       for(var i=0;i<gp_list.length;i++)
       {
         if(gp_list[i]>=0)
         $('#updated_info_'+gp_list[i]).html(obj[2]);
       }
     }
   }
   else {
    $('#update_message').html('<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>');
    $('#top_tinfo').html('<div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Oops!</strong> Please try again...</div>');
  //  $('#timetable_disp').css('display','block');
  //  $('#timetable_data').css('display','none');

   }
   }
        });
}

function tsubject_addRow(ropt)
{
  var tbl = document.getElementById('mySubTable');
  var lastRow = tbl.rows.length;
  if(ropt==1){
    var iteration = Math.floor((lastRow/2));
    var subject_list=document.getElementsByName('sgroup_head_sub[]');
    var s_len=subject_list.length;
    var row = tbl.insertRow(lastRow);
    row.style.verticalAlign ='top';
    var i=iteration-1;


    var cellTwo = row.insertCell(0);
    cellTwo.rowSpan =2;
    cellTwo.innerHTML=iteration;

    var cellTwo = row.insertCell(1);
    cellTwo.rowSpan =2;
    cellTwo.innerHTML='<input type="text" name="fdate[]" id="fdate_'+i+'" class="form-control calendar" />';

    var cellTwo = row.insertCell(2);
    cellTwo.rowSpan =2;
    cellTwo.innerHTML='<input type="text" name="tdate[]" id="tdate_'+i+'" class="form-control calendar" />';

    var cellTwo = row.insertCell(3);
    cellTwo.innerHTML='Batch';
    cellTwo.backgroundColor ="#F4F4F4";
    var r=4, c=0;
    for(var len=0;len<s_len;len++)
    {
      var cellTwo = row.insertCell(r);
      cellTwo.id='td_batch_'+i+'_'+c;
      cellTwo.style.backgroundColor ="#F4F4F4";
      cellTwo.innerHTML=create_batch('tsub_batch_'+i+'_'+c,c);
      $("select#tsub_batch_"+i+"_"+c).multipleSelect({ });
      r++; c++;
    }

    var row = tbl.insertRow(lastRow+1);
    var cellTwo = row.insertCell(0);
    cellTwo.innerHTML='Staff';
    var r=1, c=0;
    for(var len=0;len<s_len;len++)
    {
      var cellTwo = row.insertCell(r);
      cellTwo.id='td_staff_'+i+'_'+c;
      cellTwo.innerHTML=create_staff('tsub_staff_'+i+'_'+c,c);
      $("select#tsub_staff_"+i+"_"+c).multipleSelect({ });
      r++; c++;
    }
    setDatepicker('#fdate_'+i,'#tdate_'+i);
  }
  else {
  var iteration = lastRow;
  var row = tbl.insertRow(lastRow);
  row.style.verticalAlign ='top';
  var i=iteration-1;
  var cellTwo = row.insertCell(0);
  cellTwo.innerHTML=iteration;

  var cellTwo = row.insertCell(1);
  cellTwo.innerHTML='<select name="tsub_id[]" id="tsub_id_'+i+'" class="form-control" onchange="callStaff('+i+')"  ><option value="">--Subject--</option>'+document.getElementById('subject_text').value+'</select>';

  var cellTwo = row.insertCell(2);
  cellTwo.id = 'topic_con_'+i;

  var cellTwo = row.insertCell(3);
  cellTwo.id = 'batch_con_'+i;

  var cellTwo = row.insertCell(4);
  cellTwo.id = 'dept_con_'+i;

  var cellTwo = row.insertCell(5);
  cellTwo.innerHTML='<input type="text" name="fdate[]" id="fdate_'+i+'" class="form-control calendar" />';

  var cellTwo = row.insertCell(6);
  cellTwo.innerHTML='<input type="text" name="tdate[]" id="tdate_'+i+'" class="form-control calendar" />';


  setDatepicker('#fdate_'+i,'#tdate_'+i);

  }

}
function create_batch(btch_id,b_col)
{
 var bstr=new Array('','A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q', 'R','S','T',
 'U','V','W','X','Y','Z');
 var subject_list=document.getElementsByName('sgroup_head_sub[]');
 var sub_val=subject_list[b_col];
 var sub_batch='<input name="'+btch_id+'[]" id="'+btch_id+'" type="hidden" >';
 if(sub_val)
 {
   var batch_len=subject_list[b_col].options[subject_list[b_col].selectedIndex].title;
   if(batch_len==1)
   {
   sub_batch='<input name="'+btch_id+'[]" id="'+btch_id+'" type="hidden" value="1" >';
   }
   else if(batch_len>1) {
    sub_batch='<select name="'+btch_id+'[]" id="'+btch_id+'" class="form-control mcheck_'+b_col+'" multiple="multiple" >';
    for(b=1;b<=batch_len;b++)
    {
      sub_batch+='<option value="'+b+'">'+bstr[b]+'</option>';
    }
    sub_batch+='</select>';
   }

 }
 return sub_batch;

}

function create_staff(btch_id,b_col)
{
 var subject_list=document.getElementsByName('sgroup_head_sub[]');
 var sub_val=subject_list[b_col];
 var batch_val='';
 var sub_batch='<input name="'+btch_id+'[]" id="'+btch_id+'" type="hidden" >';
 if(sub_val)
 {
   var staff_list=document.getElementById('sgroup_head_department_'+b_col);
   if(staff_list!=null && staff_list.length>0)
   {
   var sel_list=$("#sgroup_head_department_"+b_col).val();
   if(sel_list!=null && sel_list.length>0)
   {
   if(sel_list.length==1)
   {
   sub_batch='<input name="'+btch_id+'[]" id="'+btch_id+'" type="hidden" value="'+sel_list[0]+'" >';
   }
   else if(sel_list.length>1) {
    sub_batch='<select name="'+btch_id+'[]" id="'+btch_id+'" class="form-control mcheck_'+b_col+'" multiple="multiple" >';
    for(b=0;b<staff_list.length;b++)
    {
      if(sel_list.indexOf(staff_list.options[b].value)>=0){
      var staff_id=staff_list.options[b].value;
      var staff_label=staff_list.options[b].text;
      sub_batch+='<option value="'+staff_id+'">'+staff_label+'</option>';
      }
    }
    sub_batch+='</select>';
   }
   }
   }

 }
 return sub_batch;

}
function create_topic(btch_id,b_col)
{
// console.log(b_col, document.getElementById('subject_header_'+b_col).value)
  var  sub_batch='<select name="'+btch_id+'[]" id="'+btch_id+'" class="form-control mcheck_'+b_col+'" multiple="multiple" >'+document.getElementById('subject_header_'+b_col).value+ '</select>';
   


 return sub_batch;

}
function callStaffGroup(col_id)
{
 var subject_list=document.getElementsByName('sgroup_head_sub[]');
 var sub_val=subject_list[col_id].value;
 var op_id='#staff_mhead_'+col_id;
if(sub_val)
{
 $(op_id).html('<select name="sgroup_head_department_'+col_id+'[]" onchange="callColChanges('+col_id+')" id="sgroup_head_department_'+col_id+'" class="form-control multiple_check" multiple="multiple" > <select>');
$.ajax({
type:"GET",
url:"tt_config_more_v1.php?sid="+sub_val+"&flag=1",
cache:false,
success:function(responseText)
  {
  var obj = JSON.parse(responseText);
    if(obj[0]==1)
    {
      var rsponse='<select name="sgroup_head_department_'+col_id+'[]" onchange="callColChanges('+col_id+')" id="sgroup_head_department_'+col_id+'" class="form-control multiple_check" multiple="multiple" >'+obj[1]+'<select>';
      $(op_id).html(rsponse);
      $('#sgroup_head_department_'+col_id).multipleSelect({ });
    }
    else {
      $(op_id).html('<select name="sgroup_head_department_'+col_id+'[]" onchange="callColChanges('+col_id+')" id="sgroup_head_department_'+col_id+'" class="form-control multiple_check" multiple="multiple" > <select>');
    }
  }
});
}
else {
  var rsponse='<select name="sgroup_head_department_'+col_id+'[]" onchange="callColChanges('+col_id+')" id="sgroup_head_department_'+col_id+'" class="form-control multiple_check" multiple="multiple" >'+obj[1]+'<select>';
  $(op_id).html(rsponse);
}
callColChanges(col_id);
}

function callColChanges(cid)
{
  var fdate=document.getElementsByName('fdate[]');

  var subject_list=document.getElementsByName('sgroup_head_sub[]');
  var blen=subject_list[cid].options[subject_list[cid].selectedIndex].title;
  var slen=$("#sgroup_head_department_"+cid).val();

  for(var r=0;r<fdate.length;r++)
  {
    var bid='tsub_batch_'+r+'_'+cid;
    var sid='tsub_staff_'+r+'_'+cid;
    var tid='ttopic_'+r+'_'+cid;
    var bval=$("#"+bid).val();
    var sval=$("#"+sid).val();
    var tval=$("#"+tid).val();
    var batch_txt=create_batch(bid,cid);
    $("#td_batch_"+r+"_"+cid).html(batch_txt);
    var staff_txt=create_staff(sid,cid);
    $("#td_staff_"+r+"_"+cid).html(staff_txt);
    var topic_txt=create_topic(tid,cid);
    $("#td_topic_"+r+"_"+cid).html(topic_txt);
    if(tlen>1) $("#"+tid).val(tval); else  $("#"+tid).val("");
    if(blen>1) $("#"+bid).val(bval); else  $("#"+bid).val(1);
    if(slen!=null){
      if(slen.length>1) $("#"+sid).val(sval);
      else if(slen.length==1) $("#"+sid).val(slen[0]);
    }
    $("select#tsub_batch_"+r+"_"+cid).multipleSelect({ });
    $("select#tsub_staff_"+r+"_"+cid).multipleSelect({ });
    $("select#ttopic_"+r+"_"+cid).multipleSelect({ });
  }
}


/////////////////////Remove Row////////////////////////////
function tsubject_deleteRow(ropt)
{
    // grab the element again!
    var tbl = document.getElementById('mySubTable');
    // grab the length!
    var lastRow = tbl.rows.length;
    if ((ropt==1 && lastRow >4) || (ropt==0 && lastRow > 1)){
    var r=confirm("Confirm to remove!");
    if (r==true)
    {
     tbl.deleteRow(lastRow-1);
     if(ropt==1)
     {
       var tbl = document.getElementById('mySubTable');
       var lastRow = tbl.rows.length;
       tbl.deleteRow(lastRow-1);
     }
    }
    }
}
function callUpdate(rowid,eopt)
{
  var allow_status=0;
  if(rowid=='group')
  {
    var gp_update=document.getElementsByName('gp_update[]');
    var p_day_list='';
    var p_no_list='';
    for(var i=0;i<gp_update.length;i++)
    {
      if(gp_update[i].checked==true)
      {
        var rid=gp_update[i].value
        p_day_list=p_day_list+""+document.getElementById('tmp_day_'+rid).value+",";
        p_no_list=p_no_list+""+document.getElementById('tmp_period_'+rid).value+",";
      }
    }
    if(p_day_list && p_no_list)
    allow_status=1;
  }
  else {
  var gp_update=document.getElementById('gp_update_'+rowid).checked;
  var p_day_list=document.getElementById('tmp_day_'+rowid).value;
  var p_no_list=document.getElementById('tmp_period_'+rowid).value;
  if(p_day_list && p_no_list && gp_update==false)
  allow_status=1;
  }
  var t_course=document.getElementById('tt_course').value;
  var t_ayear=document.getElementById('tt_ayear').value;
  var t_cyear=document.getElementById('tt_cyear').value;
  var t_cacademic=document.getElementById('tt_cacademic').value;
  var t_extra='';
  if(eopt==1)
  {
    var period_type=document.getElementsByName('period_type');
    for(var p=0;p<period_type.length;p++)
    {
      if(period_type[p].checked==true)
      t_extra="&ptype="+period_type[p].value;
    }
    t_extra=t_extra+"&sgp="+document.getElementById('total_subject').value;
  }

  $('#update_id_list').html('');
  $('#timetable_period').html('');
   $('#update_message').html('');
 if(allow_status==1)
 {
   $('#timetable_period').html('<img src="img/loading.gif" width="20" /> Loading...');
 $('#timetable_disp').css('display','none');
 $('#timetable_data').css('display','block');
   $.ajax({
   type:"GET",
   url:"tt_config_more_v1.php?pday="+encodeURIComponent(p_day_list)+"&pno="+encodeURIComponent(p_no_list)+"&tcourse="+encodeURIComponent(t_course)+"&tayear="+encodeURIComponent(t_ayear)+"&tcyear="+encodeURIComponent(t_cyear)+"&tcacademic="+encodeURIComponent(t_cacademic)+"&eopt="+rowid+t_extra+"&flag=2",
   cache:false,
   success:function(responseText)
   {
   var obj = JSON.parse(responseText);
   if(obj[0]==1)
   {
     $('#timetable_period').html(obj[1]);
     $('.multiple_check').multipleSelect({ });
     callUpdateDP();
     if(rowid=='group')
     {
       var gp_update=document.getElementsByName('gp_update[]');
       var gp_list='';
       for(var i=0;i<gp_update.length;i++)
       {
         if(gp_update[i].checked==true)
         {
           var rid=gp_update[i].value;
           $('#updated_info_'+rid).html(obj[2]);
           gp_list=gp_list+""+rid+',';
         }
       }
       $('#update_id_list').html(gp_list);
     }
     else {
       $('#updated_info_'+rowid).html(obj[2]);
       $('#update_id_list').html(rowid);
     }
   }
   else {
     $('#timetable_period').html('Please Try Later');
   }
   }
   });
 }
}

function callStaff(rowid)
{
  var subject=document.getElementsByName('tsub_id[]');
  var op_id="#dept_con_"+rowid;
  var ob_id="#batch_con_"+rowid;
  var tp_id="#topic_con_"+rowid;
  $(op_id).html('');
  $(ob_id).html('');
  $(tp_id).html('');
  if(subject[rowid].value!='')
  {

    var tot_batch_str=$("#sbtch_"+subject[rowid].value).val();
    var tsub_batch_details='';
    if(tot_batch_str<=1 || tot_batch_str=='')
    {
      tsub_batch_details='<input name="tsub_batch_'+rowid+'[]" type="hidden" value="1">';
      $(ob_id).html(tsub_batch_details);
    }
    else if(tot_batch_str>1){
      tsub_batch_details='<select name="tsub_batch_'+rowid+'[]" id="tsub_batch_'+rowid+'"  class="form-control" multiple="multiple" >';
      var bt_tmp='A';
      for(var bt=1;bt<=tot_batch_str;bt++){
      tsub_batch_details=tsub_batch_details+'<option value="'+bt+'">'+bt_tmp+'</option>';
       bt_tmp=generate_next(bt_tmp);
    }
      tsub_batch_details=tsub_batch_details+'</select>';
      $(ob_id).html(tsub_batch_details);
      $('#tsub_batch_'+rowid).multipleSelect({ });
    }

var tot_topic_str=$("#stopic_"+subject[rowid].value).val();
    var ttopic_details='';
    if(tot_topic_str<=1 || ttopic_details=='')
    {
      ttopic_details='<input name="ttopic_'+rowid+'[]" type="hidden" value="1">';
      $(tp_id).html(ttopic_details);
    }
    else if(tot_topic_str>1){
      ttopic_details='<select name="ttopic_'+rowid+'[]" id="ttopic_'+rowid+'"  class="form-control" multiple="multiple" >';
     
      for(var bt=1;bt<=tot_batch_str;bt++){
      ttopic_details=ttopic_details+'<option value="'+bt+'">'+bt_tmp+'</option>';
         }
      ttopic_details=ttopic_details+'</select>';
      $(tp_id).html(ttopic_details);
      $('#ttopic_'+rowid).multipleSelect({ });
    }

   $(op_id).html('<img src="img/loading.gif" width="20" /> Loading...');
  $.ajax({
  type:"GET",
  url:"tt_config_more_v1.php?sid="+subject[rowid].value+"&flag=1",
  cache:false,
  success:function(responseText)
    {
    var obj = JSON.parse(responseText);
      if(obj[0]==1)
      {
        var rsponse='<select name="tsub_department_'+rowid+'[]" id="tsub_department_'+rowid+'" class="form-control multiple_check" multiple="multiple" >'+obj[1]+'<select>';
        var tsponse='<select name="ttopic_'+rowid+'[]" id="ttopic_'+rowid+'" class="form-control"   >'+obj[2]+'<select>';
        $(tp_id).html(tsponse);
        $(op_id).html(rsponse);
        $('#tsub_department_'+rowid).multipleSelect({ });
        $('#ttopic_'+rowid).multipleSelect({ });
         $('#tsub_batch_'+rowid).multipleSelect({ });
      }
      else {
        $(op_id).html('<span class="text-danger">Try later..</span>');
      }
    }
  });
  }
}
$(document).ready(function() {
  $('.multiple_check').multipleSelect({ });
  callUpdateDP();
});
function callUpdateDP()
{
  var fdate='', tdate='';

  var f_dt=document.getElementsByName('fdate[]');
  var t_dt=document.getElementsByName('tdate[]');
  for(var d=0; d< f_dt.length; d++)
  {
    fdate='#fdate_'+d;
    tdate='#tdate_'+d;
    setDatepicker(fdate,tdate);
  }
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


function generate_next(str)
{
  var alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('');
  var chars = [];
  for(var i = 0; i < str.length; i++)
  {
    chars.push(alphabet.indexOf(str[i]));
  }
  for(var i = chars.length - 1; i >= 0 ; i--)
  {
    var tmp = chars[i];
    if(tmp >= 0 && tmp < 25) {
      chars[i]++;
      break;
    }
    else{chars[i] = 0;}
  }
  var newstr = '';
  for(var i = 0; i < chars.length; i++)
  {
    newstr += alphabet[chars[i]];
  }
  return newstr;
}
</script>
  </body>
</html>
