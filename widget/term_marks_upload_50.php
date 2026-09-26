<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if($_SERVER['REQUEST_METHOD']!='POST')
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}
$exam_name_ref=$_POST['exam_name'];
$course_name_ref=$_POST['course_name'];
$subject_name_ref=$_POST['subject_name'];

function rgbtograyscale($r,$g,$b)
{
return (($r*0.299)+($g*0.587)+($b*0.114));
}
function call_shade($im,$from_left,$from_top,$input_text,$input_orientation,$input_size,$line_space)
{
$limit=explode('-',$input_text);
$cx=$from_left;
$cy=$from_top;
$w=$input_size*2;
$shade_width=number_format((cos(45)*$input_size),0);
$shade_pre=number_format(((75/($shade_width*4))*100),0);
for($i=0;$i<sizeof($limit);$i++)
{
if($input_orientation=='H')
{
$cx1=($w*$i)+($i*$line_space)+$cx;
$cy1=$cy;
}
else
{
$cx1=$cx;
$cy1=($w*$i)+($i*$line_space)+$cy;
}
$sx=($cx1-$shade_width);
$sy=($cy1-$shade_width);
$ex=($cx1+$shade_width);
$ey=($cy1+$shade_width);
$color=0;
$nocolor=0;
for($p1=$sx;$p1<=$ex;$p1++)
{
for($p2=$sy;$p2<=$ey;$p2++)
{
$rgb_1 = imagecolorat($im, $p1, $p2);
$colors1 = imagecolorsforindex($im, $rgb_1);
$array = array_values($colors1);
if($array[0]!=255 && $array[1]!=255 && $array[2]!=255)
{
$color++;
}
else
{
$nocolor++;
}
}
}
if($color>$nocolor && $color>$shade_pre)
$color_count[$limit[$i]]=$color;
}

$overall_color_value=0;
$i_value='';
if(sizeof($color_count)==0)
{
$fresult[0]='';
$fresult[1]='1';
$fresult[2]='';
}
else if(sizeof($color_count)>1)
{
$fresult[0]='';
$fresult[1]='';
$fresult[2]='1';
}
else
{
foreach($color_count as $id=>$value)
{
if($value>0 && $value>$overall_color_value)
{
$overall_color_value=$value;
$i_value=$id;
}
}
$fresult[0]=$i_value;
$fresult[1]='';
$fresult[2]='';
}
return $fresult;
}
function barcode_decoder($im, $sx,$sy)
{
$x=$sx+30;
$bar_value='';
$white_px=0;
for($i=$x;$white_px<40;$i--)
{
$wcount=0;
$bcount=0;
for($p=22;$p<28;$p++)
{
$y=$sy+$p;
$rgb_1 = imagecolorat($im, $i, $y);
$colors1 = imagecolorsforindex($im, $rgb_1);
$array=array();
$array = array_values($colors1);
if($array[0]==0 && $array[1]==0 && $array[2]==0)
$bcount++;
else
$wcount++;
}
if($bcount>=$wcount)
{
$c_value.=1;
$white_px=0;
}
else
{
$c_value.=0;
$white_px++;
}
}
for($v=0;$v<strlen($c_value);$v++)
{
$val=strtoupper($c_value[$v]);
if($bar_value=='' && $val!=0)
$bar_value.=$val;
else if($bar_value!='')
$bar_value.=$val;
}
$c_value=$bar_value;
$bar_value='';
for($v=strlen($c_value);$v>=0;$v--)
{
$val=strtoupper($c_value[$v]);
if($bar_value=='' && $val!=0)
$bar_value.=$val;
else if($bar_value!='')
$bar_value.=$val;
}
for($v=3;$v<strlen($bar_value);$v+=7)
{
$val=strtoupper($bar_value[$v]);
$final_value.=$val;
}

$encTable=array("110110","110001","110011","110100","100100","100010","101010","100110","100011","111010","110010");
$startbar="111000";
$endbar="000111";
$final_value=substr($final_value,0,-6);
$t_count=strlen($final_value);
$final_value=substr($final_value,6);
for($i=0;$i<strlen($final_value);$i+=6)
{
$input=substr($final_value,($i),6);
for($a=0;$a<sizeof($encTable);$a++)
{
if($input==$encTable[$a])
{
$ouput_value.=$a;
break;
}
}

}
return $ouput_value;
}


function calMarks($i_marks, $v_marks, $e_marks, $p_marks)
{
  $tot_marks=0;
  $pass_status='';
  $cal_flag=0;
  if(strtolower(trim($i_marks))=='a' || (is_numeric($i_marks) && $i_marks!=''))
  {
    if(strtolower(trim($i_marks))!='a')
    $tot_marks+=$i_marks;
    $cal_flag++;
  }
  if(strtolower(trim($v_marks))=='a' || (is_numeric($v_marks) && $v_marks!=''))
  {
    if(strtolower(trim($v_marks))!='a')
    $tot_marks+=$v_marks;
    $cal_flag++;
  }
  if(strtolower(trim($e_marks))=='a')
  {
    $tot_marks='A';
    $cal_flag++;
  }
  else if(is_numeric($e_marks) && $e_marks!='')
  {
    $tot_marks+=$e_marks;
    $cal_flag++;
  }
  if($cal_flag==3)
  {
      if($tot_marks=='A')
        $pass_status='AB';
      else if($tot_marks<$p_marks)
        $pass_status='FAIL';
      else if($tot_marks>=$p_marks)
        $pass_status='PASS';
  }
  else {
    $tot_marks='';
    $pass_status='';
  }
  $result=array($i_marks,$v_marks,$e_marks,$tot_marks,$pass_status);
  return $result;
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic']; ?>
<style>
.marks{ width:50px; padding-left:5px; padding-right:2px;}
.ms-drop {width: 250px; }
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

      <section class="panel">
       <div class="panel-body">
       <div class="form">
         <div class="form-group ">
             <label for="course_name" class="control-label col-sm-2">Attach Marksheet <span class="text-danger" >*</span></label>
             <div class="col-sm-3">
          <input type="file" name="upload[]" multiple class="form-control" >
             </div>
         </div>
         <div class="form-group"  id="f_status">
                  <div class="col-sm-offset-2 col-sm-10">
                      <button class="btn btn-danger btn-lg" name="Submit" type="submit" value="Upload">Upload Mark Sheet</button>
     								  <input type="hidden" name="form_reset" value="<?PHP echo date('His').rand(0000,1111);?>" />
                 </div>
       </div>

       <?PHP 

       if($_POST['Submit']=='Upload')
       {
       $input_px_1='0,0::20,40:::0,1528::20,1568:::0,3170::20,3210:::2260,0::2280,40:::2260,1528::2280,1568:::2260,3170::2280,3210';
       $input_px_total='(1477,95,18,20,V,1-2-3-4-0)(1477,169,18,20,V,1-2-3-4-5-6-7-8-9-0)(1477,243,18,20,V,1-2-3-4-5-6-7-8-9-0)(1477,317,18,20,V,1-2-3-4-5-6-7-8-9-0)';
       $input_px_marks='(96,835,18,62,H,A)(96,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(96,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(158,835,18,62,H,A)(158,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(158,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(220,835,18,62,H,A)(220,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(220,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(282,835,18,62,H,A)(282,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(282,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(344,835,18,62,H,A)(344,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(344,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(406,835,18,62,H,A)(406,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(406,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(468,835,18,62,H,A)(468,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(468,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(530,835,18,62,H,A)(530,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(530,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(592,835,18,62,H,A)(592,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(592,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(654,835,18,62,H,A)(654,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(654,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(716,835,18,62,H,A)(716,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(716,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(778,835,18,62,H,A)(778,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(778,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(840,835,18,62,H,A)(840,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(840,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(902,835,18,62,H,A)(902,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(902,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(964,835,18,62,H,A)(964,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(964,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1026,835,18,62,H,A)(1026,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1026,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1088,835,18,62,H,A)(1088,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1088,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1150,835,18,62,H,A)(1150,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1150,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1212,835,18,62,H,A)(1212,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1212,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1274,835,18,62,H,A)(1274,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1274,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1336,835,18,62,H,A)(1336,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1336,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1398,835,18,62,H,A)(1398,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1398,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1460,835,18,62,H,A)(1460,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1460,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1522,835,18,62,H,A)(1522,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1522,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1584,835,18,62,H,A)(1584,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1584,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1708,835,18,62,H,A)(1708,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1708,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1770,835,18,62,H,A)(1770,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1770,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1832,835,18,62,H,A)(1832,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1832,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1894,835,18,62,H,A)(1894,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1894,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1956,835,18,62,H,A)(1956,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(1956,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2018,835,18,62,H,A)(2018,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2018,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2080,835,18,62,H,A)(2080,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2080,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2142,835,18,62,H,A)(2142,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2142,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2204,835,18,62,H,A)(2204,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2204,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2266,835,18,62,H,A)(2266,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2266,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2328,835,18,62,H,A)(2328,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2328,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2390,835,18,62,H,A)(2390,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2390,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2452,835,18,62,H,A)(2452,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2452,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2514,835,18,62,H,A)(2514,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2514,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2576,835,18,62,H,A)(2576,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2576,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2638,835,18,62,H,A)(2638,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2638,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2700,835,18,62,H,A)(2700,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2700,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2762,835,18,62,H,A)(2762,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2762,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2824,835,18,62,H,A)(2824,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2824,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2886,835,18,62,H,A)(2886,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2886,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2948,835,18,62,H,A)(2948,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(2948,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(3010,835,18,62,H,A)(3010,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(3010,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(3072,835,18,62,H,A)(3072,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(3072,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(3134,835,18,62,H,A)(3134,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(3134,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(3196,835,18,62,H,A)(3196,915,18,27,H,1-2-3-4-5-6-7-8-9-0)(3196,1581,18,27,H,1-2-3-4-5-6-7-8-9-0)';

       //////////////////////////////20 MARKS///////////////////////////
       $input_px_20_marks='(96,835,18,62,H,A)(96,915,18,27,H,1-2-0)(96,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(158,835,18,62,H,A)(158,915,18,27,H,1-2-0)(158,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(220,835,18,62,H,A)(220,915,18,27,H,1-2-0)(220,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(282,835,18,62,H,A)(282,915,18,27,H,1-2-0)(282,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(344,835,18,62,H,A)(344,915,18,27,H,1-2-0)(344,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(406,835,18,62,H,A)(406,915,18,27,H,1-2-0)(406,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(468,835,18,62,H,A)(468,915,18,27,H,1-2-0)(468,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(530,835,18,62,H,A)(530,915,18,27,H,1-2-0)(530,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(592,835,18,62,H,A)(592,915,18,27,H,1-2-0)(592,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(654,835,18,62,H,A)(654,915,18,27,H,1-2-0)(654,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(716,835,18,62,H,A)(716,915,18,27,H,1-2-0)(716,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(778,835,18,62,H,A)(778,915,18,27,H,1-2-0)(778,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(840,835,18,62,H,A)(840,915,18,27,H,1-2-0)(840,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(902,835,18,62,H,A)(902,915,18,27,H,1-2-0)(902,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(964,835,18,62,H,A)(964,915,18,27,H,1-2-0)(964,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1026,835,18,62,H,A)(1026,915,18,27,H,1-2-0)(1026,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1088,835,18,62,H,A)(1088,915,18,27,H,1-2-0)(1088,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1150,835,18,62,H,A)(1150,915,18,27,H,1-2-0)(1150,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1212,835,18,62,H,A)(1212,915,18,27,H,1-2-0)(1212,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1274,835,18,62,H,A)(1274,915,18,27,H,1-2-0)(1274,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1336,835,18,62,H,A)(1336,915,18,27,H,1-2-0)(1336,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1398,835,18,62,H,A)(1398,915,18,27,H,1-2-0)(1398,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1460,835,18,62,H,A)(1460,915,18,27,H,1-2-0)(1460,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1522,835,18,62,H,A)(1522,915,18,27,H,1-2-0)(1522,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1584,835,18,62,H,A)(1584,915,18,27,H,1-2-0)(1584,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1708,835,18,62,H,A)(1708,915,18,27,H,1-2-0)(1708,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1770,835,18,62,H,A)(1770,915,18,27,H,1-2-0)(1770,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1832,835,18,62,H,A)(1832,915,18,27,H,1-2-0)(1832,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1894,835,18,62,H,A)(1894,915,18,27,H,1-2-0)(1894,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(1956,835,18,62,H,A)(1956,915,18,27,H,1-2-0)(1956,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2018,835,18,62,H,A)(2018,915,18,27,H,1-2-0)(2018,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2080,835,18,62,H,A)(2080,915,18,27,H,1-2-0)(2080,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2142,835,18,62,H,A)(2142,915,18,27,H,1-2-0)(2142,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2204,835,18,62,H,A)(2204,915,18,27,H,1-2-0)(2204,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2266,835,18,62,H,A)(2266,915,18,27,H,1-2-0)(2266,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2328,835,18,62,H,A)(2328,915,18,27,H,1-2-0)(2328,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2390,835,18,62,H,A)(2390,915,18,27,H,1-2-0)(2390,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2452,835,18,62,H,A)(2452,915,18,27,H,1-2-0)(2452,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2514,835,18,62,H,A)(2514,915,18,27,H,1-2-0)(2514,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2576,835,18,62,H,A)(2576,915,18,27,H,1-2-0)(2576,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2638,835,18,62,H,A)(2638,915,18,27,H,1-2-0)(2638,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2700,835,18,62,H,A)(2700,915,18,27,H,1-2-0)(2700,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2762,835,18,62,H,A)(2762,915,18,27,H,1-2-0)(2762,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2824,835,18,62,H,A)(2824,915,18,27,H,1-2-0)(2824,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2886,835,18,62,H,A)(2886,915,18,27,H,1-2-0)(2886,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(2948,835,18,62,H,A)(2948,915,18,27,H,1-2-0)(2948,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(3010,835,18,62,H,A)(3010,915,18,27,H,1-2-0)(3010,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(3072,835,18,62,H,A)(3072,915,18,27,H,1-2-0)(3072,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(3134,835,18,62,H,A)(3134,915,18,27,H,1-2-0)(3134,1581,18,27,H,1-2-3-4-5-6-7-8-9-0):::(3196,835,18,62,H,A)(3196,915,18,27,H,1-2-0)(3196,1581,18,27,H,1-2-3-4-5-6-7-8-9-0)';
       $final_results_details='';
       $iwidth=2394;
       $iheight=3324;
       $shade_width=20;
       $shade_height=40;
       $margin=57;
       $xcrop=$margin*2;
       $ycrop=$margin*2;

       $gallery_array = sizeof($_FILES['upload']['name']);
       if($gallery_array>0)
       {
       include_once('files/qr/lib/QrReader.php');
       for($gallery=0;$gallery<$gallery_array;$gallery++)
       {
       $upload_status=0;
       /*********************Upload Condition One*********************/
       $attach_condition1= $_FILES['upload']['name'][$gallery];
       $attach_file_1='';
       $attach_file_2='';
       $new_file_name='';
       $allow_count=1;
       if( $attach_condition1 !="")
       {
       $path_info = pathinfo($_FILES['upload']['name'][$gallery]);
       // remove escape characters from $_POST array
       $fileSize = $_FILES['upload']['size'][$gallery];
       $fileSize= $fileSize/1024;
       if($fileSize<10240)
       {
       if (!in_array(strtolower($path_info['extension']),array('jpeg','jpg','gif')))//array('jpeg','gif','jpg')
       {
       $report = "<div id='bottom_error_message'><p class='wrong'>Please Upload  jpg  Formats...</p></div>";
       }else{
       // remove escape characters from $_POST array
       $fileName = $_FILES['upload']['name'][$gallery];
       $tmpName  = $_FILES['upload']['tmp_name'][$gallery];
       $fileSize = $_FILES['upload']['size'][$gallery];
       $fileType = $_FILES['upload']['type'][$gallery];
       $fp      = fopen($tmpName, 'r');
       $content = fread($fp, filesize($tmpName));
       $content = addslashes($content);
       fclose($fp);
       if(!get_magic_quotes_gpc())
       {
       $fileName = addslashes($fileName);
       }
       //generate random number
       $random_digit=rand(0000,9999);
       $ref_file_name=$fileName;
       $new_file_name=$random_digit.date('dmyHis').'.'.$path_info['extension'];

       $fdir= "files/omr/".date('ym');
       if (!file_exists($fdir)) { mkdir($fdir); }
       $path= $fdir."/".$new_file_name;
       $path1= $fdir."/c_".$new_file_name;
       if(copy($_FILES['upload']['tmp_name'][$gallery], $path))
       {
       $attach_file_1 =$path;
       $attach_file_2 =$path1;
       

       }
       }
       }

       $class_name='';
       $section_name='';
       $subject_id='';
       $page_no='';
       $total_marks='';
       $subject_id_ref='';

       if($attach_file_1!='' && $allow_count==1)
       {


       $completed=0;
      // $baw=$_POST['baw'];
       //if($baw==2)
      // $m_baw=2;
       //else
       $m_baw=1;
       list($twidth,$theight,$ref_image_type) = getimagesize($path);

       do
       {	   
	   ////////////////////// QR CODE READER////////////////////////
	   if($ref_image_type==1)
       $qr_source = imagecreatefromgif($attach_file_1);
       else
       $qr_source = imagecreatefromjpeg($attach_file_1);
       $qr_size = getimagesize($attach_file_1);
       $qr_width = $qr_size[0];
       $qr_height = $qr_size[1];
       $qr_crop_w=600;
       $qr_crop_h=600;
       $src_x=120;
       $src_y=490;
       $qr_crop_w1=($qr_crop_w/100)*35;
       $qr_crop_h1=($qr_crop_h/100)*35;
       $qr_output = imagecreatetruecolor( $qr_crop_w1, $qr_crop_h1);
       imagecopyresized ( $qr_output, $qr_source,  0, 0, $src_x, $src_y,  $qr_crop_w1, $qr_crop_h1, $qr_crop_w, $qr_crop_h);
       imagedestroy($qr_source);
       if($ref_image_type==1)
       {
       imagefilter($qr_output, IMG_FILTER_GRAYSCALE); //first, convert to grayscale
       imagefilter($qr_output, IMG_FILTER_CONTRAST, -255); //then, apply a full contrast
       imagegif($qr_output,$attach_file_2);
       }
       else
       {
       imagefilter($qr_output, IMG_FILTER_GRAYSCALE); //first, convert to grayscale
       imagefilter($qr_output, IMG_FILTER_CONTRAST, -255); //then, apply a full contrast
       imagejpeg($qr_output,$attach_file_2);
       }
       $qrcode = new QrReader($attach_file_2);
       $cache_field_value = $qrcode->text();
       echo $cache_field_value.'---';
       unlink($attach_file_2);
	   
	   

       imagedestroy($qr_output);
       $ref_folio_number=$ref_exam_id=$ref_page=$ref_mopt=$ref_course_id=$ref_ayear=$ref_cyear=$ref_atype=$ref_subject_id='';
       $ref_ayear_str=$ref_atype_str='';
       if($cache_field_value){
       $tempval=explode('ZZZ',$cache_field_value);
       $ref_folio_number=$tempval[0];
       $ref_exam_id=$tempval[1];
       $ref_page=$tempval[2];
       $ref_schedule_id=$tempval[3];
       /*$ref_mopt=$tempval[3];
       $ref_course_id=$tempval[4];
       $ref_ayear=$tempval[5];
       $ref_cyear=$tempval[6];
       $ref_atype=$tempval[7];
       $ref_schedule_id=$tempval[8];
       $ref_subject_id=$tempval[9];
       $ref_ayear_str=$ref_ayear."-".($ref_ayear+1);
       if($ref_atype=='Reg')
       $ref_atype_str='Regular';
       else if($ref_atype=='Add')
       $ref_atype_str='Additional';*/
       }

       if($ref_folio_number)
       {
       $sql_sub=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM cia_omr_sheet_50_tb WHERE del=1 AND id="'.$ref_folio_number.'"  ');
       $row_sub=mysqli_fetch_array($sql_sub);
       $folio_number=$row_sub['id'];

       $f_exam_name=$row_sub['exam_name'];
       $f_course_id=$row_sub['course_id'];
       $f_academic_year=$row_sub['academic_year'];
       $f_current_year=$row_sub['current_year'];
       $f_academic_type=$row_sub['academic_type'];
       $f_subject_id=$row_sub['subject_id'];
       $f_page_no=$row_sub['page_no'];
       $f_mark_type=$row_sub['mark_type'];
       $f_status=$row_sub['status'];
       $f_reg_no=$row_sub['register_no'];
       $f_schedule_id=$row_sub['schedule_id'];
	/*if($f_exam_name==$ref_exam_id && $f_course_id==$ref_course_id && substr($f_academic_year,0,4)==$ref_ayear && substr($f_academic_type,0,1)==$ref_atype && $f_current_year==$ref_cyear && $f_subject_id==$ref_subject_id && $f_page_no==$ref_page && $f_mark_type==$ref_mopt&& $f_schedule_id==$ref_schedule_id)*/ 
  
	if($f_exam_name==$ref_exam_id && $f_page_no==$ref_page && $f_schedule_id==$ref_schedule_id)
       {
	   
	   if($f_status==0)
       {
	   
	   ///////////////////////////OMR POINTS READER///////////////////
       $allow=1;
       $sw_f=$shade_width/4;
       $sh_f=$shade_height/8;
       $input_file=$attach_file_1;
/***********ORGINAL SIZE ***************/

if($ref_image_type==1)
$im = imagecreatefromgif($input_file);
else
$im = imagecreatefromjpeg($input_file);
list($width,$height) = getimagesize($input_file);


/***********RESIZE SIZE ***************/
/*list($iwidth, $iheight) = getimagesize($input_file);
$width = $iwidth;
$height = $iheight-20;
// Load
$im = imagecreatetruecolor($width, $height);
if($ref_image_type==1)
$source = imagecreatefromgif($input_file);
else
$source = imagecreatefromjpeg($input_file);
// Resize
imagecopyresized($im, $source, 0, 0, 0, 0, $width, $height, $iwidth, $iheight);*/
/***********RESIZE END ***************/

       for($x=5;$x<450;$x++)
       {
       for($y=5;$y<450;$y++)
       {
       $allow=1;
       $icon_px_1=explode(':::',$input_px_1);
       $icon_px_11=explode('::',$icon_px_1[0]);
       $icon_px_12=explode('::',$icon_px_1[1]);
       $icon_px_13=explode('::',$icon_px_1[2]);
       $icon_px_14=explode('::',$icon_px_1[3]);
       $icon_px_15=explode('::',$icon_px_1[4]);
       $icon_px_16=explode('::',$icon_px_1[5]);

       ////////////////////////12/////////////////////////////////////////
       $i1_temp_111=explode(',',$icon_px_11[0]);
       $i1_temp_112=explode(',',$icon_px_11[1]);
       $i1_px_0=($i1_temp_111[0])+$x;
       $i1_py_0=($i1_temp_111[1])+$y;

       $i1_px_1=($i1_temp_111[0]+$sw_f)+$x;
       $i1_py_1=($i1_temp_111[1]+$sh_f)+$y;
       $i1_px_2=($i1_temp_112[0]-$sw_f)+$x;
       $i1_py_2=($i1_temp_112[1]-$sh_f)+$y;
       for($p1=$i1_px_1;$p1<=$i1_px_2;$p1++)
       {
       for($p2=$i1_py_1;$p2<=$i1_py_2;$p2++)
       {
       if($p1<$width && $p2<$height)
       {
       $rgb_1 = imagecolorat($im, $p1, $p2);
       $colors1 = imagecolorsforindex($im, $rgb_1);
       $array = array_values($colors1);
       if($array[0]!=0 && $array[1]!=0 && $array[2]!=0)
       {
       $allow=0;
       break;
       }
       }
       }
       }

       /////////////////////////34//////////////////////////////////////////////
       $i1_temp_121=explode(',',$icon_px_12[0]);
       $i1_temp_122=explode(',',$icon_px_12[1]);
       $i1_px_3=($i1_temp_121[0]+$sw_f)+$x;
       $i1_py_3=($i1_temp_121[1]+$sh_f)+$y;
       $i1_px_4=($i1_temp_122[0]-$sw_f)+$x;
       $i1_py_4=($i1_temp_122[1]-$sh_f)+$y;
       for($p1=$i1_px_3;$p1<=$i1_px_4;$p1++)
       {
       for($p2=$i1_py_3;$p2<=$i1_py_4;$p2++)
       {
       if($p1<$width && $p2<$height)
       {
       $rgb_1 = imagecolorat($im, $p1, $p2);
       $colors1 = imagecolorsforindex($im, $rgb_1);
       $array = array_values($colors1);
       if($array[0]!=0 && $array[1]!=0 && $array[2]!=0)
       {
       $allow=0;
       break;
       }
       }
       }
       }

       //////////////////////////56//////////////////////////////////////////////
       $i1_temp_131=explode(',',$icon_px_13[0]);
       $i1_temp_132=explode(',',$icon_px_13[1]);
       $i1_px_5=($i1_temp_131[0]+$sw_f)+$x;
       $i1_py_5=($i1_temp_131[1]+$sh_f)+$y;
       $i1_px_6=($i1_temp_132[0]-$sw_f)+$x;
       $i1_py_6=($i1_temp_132[1]-$sh_f)+$y;
       for($p1=$i1_px_5;$p1<=$i1_px_6;$p1++)
       {
       for($p2=$i1_py_5;$p2<=$i1_py_6;$p2++)
       {
       if($p1<$width && $p2<$height)
       {
       $rgb_1 = imagecolorat($im, $p1, $p2);
       $colors1 = imagecolorsforindex($im, $rgb_1);
       $array = array_values($colors1);
       if($array[0]!=0 && $array[1]!=0 && $array[2]!=0)
       {
       $allow=0;
       break;
       }
       }
       }
       }

       ///////////////////////////78////////////////////////////////////////////////////
       $i1_temp_141=explode(',',$icon_px_14[0]);
       $i1_temp_142=explode(',',$icon_px_14[1]);
       $i1_px_7=($i1_temp_141[0]+$sw_f)+$x;
       $i1_py_7=($i1_temp_141[1]+$sh_f)+$y;
       $i1_px_8=($i1_temp_142[0]-$sw_f)+$x;
       $i1_py_8=($i1_temp_142[1]-$sh_f)+$y;
       for($p1=$i1_px_7;$p1<=$i1_px_8;$p1++)
       {
       for($p2=$i1_py_7;$p2<=$i1_py_8;$p2++)
       {
       if($p1<$width && $p2<$height)
       {
       $rgb_1 = imagecolorat($im, $p1, $p2);
       $colors1 = imagecolorsforindex($im, $rgb_1);
       $array = array_values($colors1);
       if($array[0]!=0 && $array[1]!=0 && $array[2]!=0)
       {
       $allow=0;
       break;
       }
       }
       }
       }
       ///////////////////////910//////////////////////////////////////
       $i1_temp_151=explode(',',$icon_px_15[0]);
       $i1_temp_152=explode(',',$icon_px_15[1]);
       $i1_px_9=($i1_temp_151[0]+$sw_f)+$x;
       $i1_py_9=($i1_temp_151[1]+$sh_f)+$y;
       $i1_px_10=($i1_temp_152[0]-$sw_f)+$x;
       $i1_py_10=($i1_temp_152[1]-$sh_f)+$y;
       for($p1=$i1_px_9;$p1<=$i1_px_10;$p1++)
       {
       for($p2=$i1_py_9;$p2<=$i1_py_10;$p2++)
       {
       if($p1<$width && $p2<$height)
       {
       $rgb_1 = imagecolorat($im, $p1, $p2);
       $colors1 = imagecolorsforindex($im, $rgb_1);
       $array = array_values($colors1);
       if($array[0]!=0 && $array[1]!=0 && $array[2]!=0)
       {
       $allow=0;
       break;
       }
       }
       }
       }
       ////////////////////////1112////////////////////////////////////////////
       $i1_temp_161=explode(',',$icon_px_16[0]);
       $i1_temp_162=explode(',',$icon_px_16[1]);
       $i1_px_11=($i1_temp_161[0]+$sw_f)+$x;
       $i1_py_11=($i1_temp_161[1]+$sh_f)+$y;
       $i1_px_12=($i1_temp_162[0]-$sw_f)+$x;
       $i1_py_12=($i1_temp_162[1]-$sh_f)+$y;
       for($p1=$i1_px_11;$p1<=$i1_px_12;$p1++)
       {
       for($p2=$i1_py_11;$p2<=$i1_py_12;$p2++)
       {
       if($p1<$width && $p2<$height)
       {
       $rgb_1 = imagecolorat($im, $p1, $p2);
       $colors1 = imagecolorsforindex($im, $rgb_1);
       $array = array_values($colors1);
       if($array[0]!=0 && $array[1]!=0 && $array[2]!=0)
       {
       $allow=0;
       break;
       }
       }
       }
       }
       if($allow==1)
       {
       break;
       }
       }
       if($allow==1)
       {
       break;
       }

       }
       if($allow==1)
       {
       //$final_results_details.=$i1_px_0.'-'.$i1_py_0.'<br>';
       //$final_results_details.=$i1_px_1.'-'.$i1_py_1.'<br>';
       //////////////Box1///////////////////////////////////////
       $start_px=$i1_px_1;
       $start_py=$i1_py_1;

       //echo $i1_px_1.'-'.$i1_py_1.'<br>';

       if($ref_image_type==1)
       $source = imagecreatefromgif($input_file);
       else
       $source = imagecreatefromjpeg($input_file);
       $im = imagecreatetruecolor( $iwidth-$xcrop, ($iheight+30)-$ycrop);
       imagecopyresampled( $im, $source, 0, 0, $start_px , $start_py,  $iwidth-$xcrop, ($iheight+30)-$ycrop, $iwidth-$xcrop, ($iheight+30)-$ycrop);
       //$im=imagerotate($im, 270, 1);
      //imagegif($im,'testfile.gif');
       $start_px=0;
       $start_py=0;
       $omr_status=0;
       ////////////////Total Marks////////////////////////
         $total_marks='';
         $content_text=array();
         $content_text=explode(')',$input_px_total);
         for($c=0;$c<sizeof($content_text);$c++)
         {
         $content_text[$c]=substr($content_text[$c],1);
         if($content_text[$c])
         {
         $column_list=explode('::',$content_text[$c]);
         $column_1=explode(',',$column_list[0]);
         $res_arr=array();
         $res_arr=call_shade($im,$column_1[1],($column_1[0]),$column_1[5],$column_1[4],$column_1[2],$column_1[3]);
         if($res_arr[1]==1)
         $res_arr=call_shade($im,$column_1[1],($column_1[0]-10),$column_1[5],$column_1[4],$column_1[2],$column_1[3]);
         $total_marks.=$res_arr[0];
         if($res_arr[1]==1)
         $omr_status=1;
         else if($res_arr[2]==1)
         $omr_status=2;
         if($omr_status!=0)
         break;
         }
         }
       if($omr_status==0)
       {

        $sql_cmark=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM cia_schedule_tb WHERE del=1  AND academic_year ='$f_academic_year'  AND current_year ='$f_current_year'  AND academic_type ='$f_academic_type'  AND course_id ='$f_course_id' AND  exam_name='$f_exam_name' AND  subject_id='$f_subject_id' "));
        $final_pass_mark=$sql_cmark['pass_mark'];
        $final_max_mark=0;
        if($f_mark_type=='I')
        $final_max_mark=$sql_cmark['internal_max'];
        if($f_mark_type=='V')
        $final_max_mark=$sql_cmark['viva_max'];
        if($f_mark_type=='E')
        $final_max_mark=$sql_cmark['external_max'];


       $f_reg_no_list=explode(',',$f_reg_no);
       //////////////////////Read Marks///////////////////////////////////////////
       $student_mark_details=array();
       $total_marks_temp=0;
       $limit=sizeof($f_reg_no_list);

       if($f_mark_type=='E')
       $content_text_1=explode(':::',$input_px_marks);
       else
       $content_text_1=explode(':::',$input_px_20_marks);

       for($r=0;$r<$limit;$r++)
       {
       $rw=20*$r;
       $content_text=array();
       $content_text=explode(')',$content_text_1[$r]);
       $tmark='';
       for($c=0;$c<sizeof($content_text);$c++)
       {
       $content_text[$c]=substr($content_text[$c],1);
       if($content_text[$c])
       {
       $column_list=explode('::',$content_text[$c]);
       $column_1=explode(',',$column_list[0]);

       $res_arr=array();
       $res_arr=call_shade($im,$column_1[1],$column_1[0],$column_1[5],$column_1[4],$column_1[2],$column_1[3]);
      if($res_arr[1]==1)
       $res_arr=call_shade($im,$column_1[1],($column_1[0]-10),$column_1[5],$column_1[4],$column_1[2],$column_1[3]);
       $tmark.=$res_arr[0];

       if($res_arr[1]==1  && $c!=0 && substr($tmark,0,1)!='A')
       $omr_status=1;
       else if($res_arr[2]==1)
       $omr_status=2;
       else if(strlen($tmark)>1 && substr($tmark,0,1)=='A')
       $omr_status=2;
       if($omr_status!=0)
       break;
       ///////////Write Total In Excel //////////////////////
       }
       }
       $student_mark_details[]=$tmark;
       if(is_numeric($tmark))
       {
          $total_marks_temp+=$tmark;
          if($tmark>$final_max_mark)
          $omr_status=3;
       }
       if($omr_status!=0)
       break;
       }
       $last_row=($r+1);

       $sql_exam=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT exam_name, course_name, exam_internal, exam_viva, exam_external, mark_option FROM cia_setup WHERE del=1 AND id="'.$f_exam_name.'"');
       $row_exam=mysqli_fetch_array($sql_exam);
       $exam_name=$row_exam[0];
       $course_name=$row_exam[1];
       $ref_exam_internal=$row_exam[2];
       $ref_exam_viva=$row_exam[3];
       $ref_exam_external=$row_exam[4];
       $ref_mark_option=$row_exam[5];

       $ref_exam_type=strtolower($row_exam[2]);
       $ref_mark_option=$row_exam[3];
       if($ref_exam_internal==0 && $f_mark_type=='I')
       $omr_status=4;
       if($ref_exam_viva==0 && $f_mark_type=='V')
       $omr_status=4;
       if($ref_exam_external==0 && $f_mark_type=='E')
       $omr_status=4;

       if($omr_status==1)
       {

       echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Marks empty in '.$last_row.' row...</div></div></div>';
       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', 'Marks Empty', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       }
       else if($omr_status==2)
       {
         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Marks multiple shaded in '.$last_row.' row...</div></div></div>';

       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', 'Marks Multiple Shaded', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       }
       else if($omr_status==3)
       {
         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Shaded mark greater than '.$final_max_mark.' in '.$last_row.' row...</div></div></div>';

       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', 'Shaded mark greater', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       }
       else if($omr_status==4)
       {
         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': '.$f_mark_type.'.marks not allowed...</div></div></div>';

       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', '".$f_mark_type.".marks not allowed', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       }
       else if($total_marks_temp!=0 && $total_marks_temp!=$total_marks )
       {
         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Total mark does not match...</div></div></div>';
       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', 'Total mark does not match', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       }
       else if($omr_status==0)
       {
         mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE  cia_omr_sheet_50_tb SET
         status='1',
         updated_dt='$a_user_dt',
         updated_ip='$a_user_ip',
         updated_by='$a_username'
         WHERE id='$folio_number'");



         $sql_section='SELECT * FROM basic_setup_course_tb WHERE id="'.$f_course_id.'"  AND del=1 ';
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $row_section=mysqli_fetch_array($result_section);
         $degree_name=$row_section['degree_name'];
         $department_name=$row_section['department_name'];

         $degree_name=stripslashes($degree_name);
         $department_name=stripslashes($department_name);
         if(trim($department_name)!='' && trim($department_name)!='-')
         $department_name=' - '.$department_name;
         else
         $department_name='';


         $sql_section="SELECT A.subject_id, A.subject_name FROM basic_subject_marks_tb AS A INNER JOIN basic_setup_subject_tb AS B ON A.rid=B.id WHERE A.del=1  AND A.subject_id='$f_subject_id' AND B.del=1 AND B.academic_year='$f_academic_year' AND B.course_id='$f_course_id' AND B.semester_no='$f_current_year' AND B.subject_enable=1 ";
         $result_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_section);
         $row_section=mysqli_fetch_array($result_section);
         $subject_id=$row_section[0];
         $subject_name=$row_section[1];
         $subject_id=stripslashes($subject_id);
         $subject_name=stripslashes($subject_name);

         echo  '
         <div class="form-group ">  <div class="col-sm-12">
         <div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> '.$ref_file_name.'file ('.$new_file_name.'): Output...</div>
         </div></div>

         <div class="form-group ">  <div class="col-sm-6">
         <table  border="0" cellpadding="0" cellspacing="0" class="table table-bordered">
             <tr><td height="30">Course & Exam</td> <td>'.$course_name.' - '.$exam_name.'</td></tr>
             <tr><td height="30">Degree</td> <td>'.convertNYear($f_current_year,$course_name).' - '.$degree_name.$department_name.'</td></tr>
             <tr><td height="30">Academic Year</td> <td>'.$f_academic_year.' - '.$f_academic_type.'</td></tr>
             <tr><td height="30">Subject</td> <td>'.$subject_id.' - '.$subject_name.'</td></tr>
             <tr><td height="30">Total Marks</td> <td>'.$total_marks.'</td></tr>
             <tr><td height="30">Page No</td> <td>'.$f_page_no.'</td></tr>
             </table>
             <table  border="0" cellpadding="0" cellspacing="0" class="table table-bordered">
             <tr>
             <td height="30" ><strong>S.No.</strong></td>
             <td height="30" ><strong>Roll No.</strong></td>
             <td height="30" ><strong>Register No.</strong></td>
             <td height="30" ><strong>Name</strong></td>
             <td height="30" ><strong>'.($f_mark_type=='E'?'T':$f_mark_type).'.Marks</strong></td>
             </tr>';
         for($r=0;$r<sizeof($f_reg_no_list);$r++)
         {
         $reg_no=$f_reg_no_list[$r];

         $sql_sname="Select register_no, uregister_no, student_name, student_initial from student_profile_tb where register_no='$reg_no' AND del=1";
         $result_sname=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sname);
         $row_sname=mysqli_fetch_array($result_sname);
         $register_no=$row_sname['register_no'];
         $uregister_no=$row_sname['uregister_no'];
         $student_name=$row_sname['student_name'];
         $student_initial=$row_sname['student_initial'];



         $ref_i_marks='';
         $ref_v_marks='';
         $ref_e_marks='';
         $sql_marks='SELECT id, i_marks, v_marks, e_marks FROM cia_marks_tb WHERE del=1 AND exam_name="'.$f_exam_name.'" AND course_id="'.$f_course_id.'" AND academic_year="'.$f_academic_year.'" AND current_year="'.$f_current_year.'" AND academic_type="'.$f_academic_type.'" AND subject_id="'.$f_subject_id.'" AND register_no="'.$register_no.'" ';
         $result_marks=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_marks);
         $row_marks=mysqli_fetch_array($result_marks);
         $ref_stu_id=$row_marks['id'];
         $ref_i_marks=$row_marks['i_marks'];
         $ref_v_marks=$row_marks['v_marks'];
         $ref_e_marks=$row_marks['e_marks'];


         if($ref_exam_internal==0) $ref_i_marks=0;
         if($ref_exam_viva==0) $ref_v_marks=0;
         if($ref_exam_external==0) $ref_e_marks=0;


         $internal_marks='';
         $viva_marks='';
         $external_marks='';
         $total_marks='';
         $pass_status='';

           if($f_mark_type=='I')
           {
             $internal_marks=$student_mark_details[$r];
             $viva_marks=$ref_v_marks;
             $external_marks=$ref_e_marks;
           }
           else if($f_mark_type=='V')
           {
             $internal_marks=$ref_i_marks;
             $viva_marks=$student_mark_details[$r];
             $external_marks=$ref_e_marks;
           }
           else if($f_mark_type=='E')
           {
             $internal_marks=$ref_i_marks;
             $viva_marks=$ref_v_marks;
             $external_marks=$student_mark_details[$r];
           }

           $tmp_mark=calMarks($internal_marks, $viva_marks, $external_marks, $final_pass_mark);
           $internal_marks=$tmp_mark[0];
           $viva_marks=$tmp_mark[1];
           $external_marks=$tmp_mark[2];
           $total_marks=$tmp_mark[3];
           $pass_status=$tmp_mark[4];


         if($ref_stu_id=='')
         {
         $sql_uquery="INSERT INTO cia_marks_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, register_no, i_marks, v_marks, e_marks, t_marks, p_status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."',  '$register_no', '$internal_marks', '$viva_marks', '$external_marks', '$total_marks', '$pass_status',  '$a_user_dt', '$a_user_ip','$a_username')";
         $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
         }
         else
         {
         $sql_uquery="UPDATE cia_marks_tb SET
         i_marks='".$internal_marks."',
         v_marks='".$viva_marks."',
         e_marks='".$external_marks."',
         t_marks='".$total_marks."',
         p_status='".$pass_status."',
         updated_dt='$a_user_dt',
         updated_ip='$a_user_ip',
         updated_by='$a_username'
         where
         id='$ref_stu_id' ";
         $result_uquery=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_uquery);
         }
         echo '<tr>
             <td height="30" valign="top" nowrap="nowrap">'.($r+1).'</td>
             <td height="30" valign="top" nowrap="nowrap">'.$register_no.'</td>
             <td height="30" valign="top" nowrap="nowrap">'.$uregister_no.'</td>
             <td height="30" valign="top" nowrap="nowrap">'.$student_name.' '.$student_initial.'</td>
             <td height="30" valign="top" nowrap="nowrap">'.$student_mark_details[$r].'</td>
             </tr>';

         }
         echo '</table></div></div>';
         mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', 'Completed', '$a_user_dt', '$a_user_ip', '$a_username')");
         $upload_status=1;

         }
       }
       else if($omr_status==1)
       {

         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Total mark empty...</div></div></div>';

       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', 'Total Marks Empty', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       }
       else if($omr_status==2)
       {
         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Total marks multiple shaded...</div></div></div>';


       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', 'Total Multi Shade', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       }
       
       

       $completed=2;
       }
       else
       $completed++;
	   
	   }
       else
       {
         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Already uploaded...</div></div></div>';

       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$f_exam_name', '$f_course_id', '$f_academic_year', '$f_current_year', '$f_academic_type', '".$f_subject_id."', '".$f_schedule_id."', '".$f_mark_type."', '".$f_page_no."', '".$folio_number."', '".$ref_file_name."','".$new_file_name."', 'Already Upload', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       $completed=2;
       }
	   
	   }
       else
       {

         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Subject ID, Page No invalid...</div></div></div>';

       mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$ref_exam_id', '$ref_course_id', '".$ref_ayear_str."', '$ref_cyear', '$ref_atype_str', '".$ref_subject_id."', '".$ref_schedule_id."', '".$ref_mopt."', '".$ref_page."', '".$ref_folio_number."', '".$ref_file_name."','".$new_file_name."', 'Subject Id Invalid', '$a_user_dt', '$a_user_ip', '$a_username')");
       $upload_status=1;
       $completed=2;
       }
	   
       }
       else
       {
         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Qr Code not recognize. Try again...</div></div></div>';
		  mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(exam_name, course_id, academic_year, current_year, academic_type, subject_id, schedule_id, mark_type, page_no, foil_sheet_no, upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('$ref_exam_id', '$ref_course_id', '".$ref_ayear_str."', '$ref_cyear', '$ref_atype_str', '".$ref_subject_id."', '".$ref_schedule_id."', '".$ref_mopt."', '".$ref_page."', '".$ref_folio_number."', '".$ref_file_name."','".$new_file_name."', 'Qr Code not recognize', '$a_user_dt', '$a_user_ip', '$a_username')"); 
       $upload_status=1;
       $completed=2;
       }
       imagedestroy($im);
       }while($completed<$m_baw);
       } //Upladed Image Check
       if($upload_status==0)
       {
         echo '<div class="form-group ">  <div class="col-sm-12"><div class="alert alert-danger fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Error!</strong> '.$ref_file_name.': Sheet Skewed. Try again...</div></div></div>';

         mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(upload_sheet, store_sheet, status, created_dt, created_ip, created_by) VALUES ('".$ref_file_name."','".$new_file_name."', 'Sheet Skewed', '$a_user_dt', '$a_user_ip', '$a_username')");
       }
       }///Image Check
       }////Image Loop
       }///Image Count Check
       }


           ?>
        </div>
       </div>
       </section>







                    </form>
                    </aside>
			 </div>
		 </section>
      </section>
      <!--main content end-->
  </section>
<span id="mark_sheet_container" style="display:none;"><?PHP echo $print_container ?></span>
<?PHP 
   echo $basic_js_details_array['basic'].$basic_js_details_array['date_picker']; ?>

  </body>
</html>
</html>
