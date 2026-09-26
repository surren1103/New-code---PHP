<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$sql_c_academic='SELECT * FROM basic_setup_tb WHERE del=1 AND del=1';
$result_c_academic=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
$row_c_academic=mysqli_fetch_array($result_c_academic);
$academic_year_ref['U.G']=$row_c_academic['ug_academic_year'];
$academic_year_ref['P.G']=$row_c_academic['pg_academic_year'];

if($_SERVER['REQUEST_METHOD']=='POST')
{
     $final_output='';
     if($_POST['Search']=='Search')
     {
     $search_by_a_no=$_POST['search_by_a_no'];
     $photo_width=$_POST['photo_width'];
     $photo_height=$_POST['photo_height'];
     $photo_bgcolor=$_POST['photo_bgcolor'];
     $photo_margin=$_POST['photo_margin']+0;
     $template_id=$_POST['template_id'];

     $row_count=$_POST['row_count'];
     $column_count=$_POST['column_count'];


     $merge_a_no=$_POST['merge_a_no'];
     $merge_box=$_POST['merge_box'];
     $m_width=$_POST['m_width'];
     $m_height=$_POST['m_height'];
     $m_bgcolor=$_POST['m_bgcolor'];
     $m_template_id=$_POST['m_template_id'];


     $name_enable=$_POST['name_enable'];
     $name_size=$_POST['name_size'];
     $name_height=$_POST['name_height'];
     $name_color=$_POST['name_color'];

     $m_name_enable=$_POST['m_name_enable'];
     $m_name_size=$_POST['m_name_size'];
     $m_name_height=$_POST['m_name_height'];
     $m_name_color=$_POST['m_name_color'];

     $extended_height=0;
     if($name_enable==1)
     $extended_height=$name_height;
     if($m_name_enable==1 && $extended_height<$m_name_height)
     $extended_height=$m_name_height;


     $merge_box_list=array();
     $merge_position=array();
     if($merge_box)
     {
       $admin_no_list=explode(',',$merge_a_no);
       $merge_box_tmp=explode(')',$merge_box);
       $r=1;
       for($m=0;$m<sizeof($merge_box_tmp);$m++)
       {
     	  $mb=substr($merge_box_tmp[$m],1);
     	  if($mb)
     	  {
     	  $mb_list=explode(',',$mb);
     	  foreach($mb_list as $m_cell)
     	  $merge_position[$m_cell]=$r;

     	  $merge_box_list[$r]['box']=$mb_list;
     	  $merge_box_list[$r]['ano']=$admin_no_list[($r-1)];
     	  $merge_box_list[$r]['status']='';
     	  $r++;
     	  }
       }
     }


     if($search_by_a_no!='')
     {
     $pbg=hex2rgb($photo_bgcolor);
     $mbg=hex2rgb($m_bgcolor);

     $template_img=0;
     if($template_id)
     {
      $sql_t =mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT image_filename FROM colage_image_tb WHERE  id='$template_id'"));
      $template_image=$sql_t[0];
      $template_path='files/cage/cimg/'.$template_image;
     if(file_exists($template_path) && $template_image)
     {
     	$size = getimagesize($template_path);
          $s_width = $size[0];
          $s_height = $size[1];
          $s_type = $size[2];
     	if($s_type==1)
     	$t_source = imagecreatefromgif($template_path);
     	else if($s_type==2)
     	$t_source = imagecreatefromjpeg($template_path);
     	else if($s_type==3)
     	$t_source = imagecreatefrompng($template_path);

          $t_output = imagecreatetruecolor($photo_width, $photo_height);
     	imagesavealpha($t_output, true);
     	$transparent = imagecolorallocatealpha($t_output, 0, 0, 0, 127);
     	imagefill($t_output, 0, 0, $transparent);
          imagecopyresized ( $t_output, $t_source,  0, 0, 0, 0, $photo_width, $photo_height,  $s_width, $s_height);
     	imagedestroy($t_source);
     	$template_img=1;
     }
     }

     $template_mimg=0;
     if($m_template_id)
     {
      $sql_t =mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT image_filename FROM colage_image_tb WHERE  id='$m_template_id'"));
      $template_image=$sql_t[0];
      $template_path='files/cage/cimg/'.$template_image;
     if(file_exists($template_path) && $template_image)
     {
     	$size = getimagesize($template_path);
          $s_width = $size[0];
          $s_height = $size[1];
          $s_type = $size[2];
     	if($s_type==1)
     	$t_source = imagecreatefromgif($template_path);
     	else if($s_type==2)
     	$t_source = imagecreatefromjpeg($template_path);
     	else if($s_type==3)
     	$t_source = imagecreatefrompng($template_path);

          $tm_output = imagecreatetruecolor($m_width, $m_height);
          imagesavealpha($tm_output, true);
     	$transparent = imagecolorallocatealpha($tm_output, 0, 0, 0, 127);
     	imagefill($tm_output, 0, 0, $transparent);
          imagecopyresized ( $tm_output, $t_source,  0, 0, 0, 0, $m_width, $m_height,  $s_width, $s_height);
     	imagedestroy($t_source);
     	$template_mimg=1;
     }
     }




     $total_width=(($column_count*$photo_width)+($column_count*$photo_margin*2));
     $total_height=(($row_count*$photo_height)+($row_count*$photo_margin*2)+($row_count*$extended_height));

     $out_x=$photo_margin;
     $out_y=$photo_margin;
     $r_count=0;
     $s_count=0;
     $total_cell=$column_count*$row_count;

     $output = imagecreatetruecolor($total_width, $total_height);
     imagesavealpha($output, true);
     $transparent = imagecolorallocatealpha($output, 255, 255, 255, 0);
     imagefill($output, 0, 0, $transparent);

     if($name_enable)
     {
     	$nclr=hex2rgb($name_color);
     	$name_color= imagecolorallocate($output, 0, 0, 0);
     }

     if($m_name_enable)
     {
     	$nclr=hex2rgb($m_name_color);
     	$m_name_color= imagecolorallocate($output, 0, 0, 0);
     }


     $font_name='FreeSansBold.ttf';
     $a_no_temp=explode(',',$search_by_a_no);
     for($c=0;$c<$total_cell;$c++)
     {
     	$row_increment=0;
     	$fill_status=0;
     	$ref_r=$merge_position[($r_count+1)];
     	if($ref_r)
     	{

     		$mb_info=$merge_box_list[$ref_r];
          	$fill_status=1;
     		if($mb_info['status']=='')
     		{
     			$merge_box_list[$ref_r]['status']='fill';
     			$row_increment=1;
     			$rows_student=getStudent($mb_info['ano'], $academic_year_ref);
     			$s_no=$rows_student[0];
     			$s_name=$rows_student[1];
     			$s_initial=$rows_student[2];
     			$s_class=$rows_student[3];
     			$s_section=$rows_student[4];
     			$s_type=$rows_student[5];
     			$s_path='files/'.$s_type."/".$s_no.".png";
     			$s_name=$s_name.' '.$s_initial;
     			if($s_no && file_exists($s_path))
     			{
     			$row_increment=1;
     			$size = getimagesize($s_path);
     			$s_width = $size[0];
     			$s_height = $size[1];
     			$stu_isrc = imagecreatefrompng($s_path);
     			$stu_iout = imagecreatetruecolor($m_width, $m_height);
     			imagesavealpha($stu_iout, true);
     			$transparent = imagecolorallocatealpha($stu_iout, $mbg[0], $mbg[1], $mbg[2], 0);
     			imagefill($stu_iout, 0, 0, $transparent);
     			imagecopyresized ( $stu_iout, $stu_isrc,  0, 0, 0, 0, $m_width, $m_height,  $s_width, $s_height);
     			if($template_mimg==1)
     			{
     			imagecopyresized($stu_iout, $tm_output, 0, 0, 0, 0, $m_width, $m_height, $m_width, $m_height);
     			}
     			imagecopymerge($output, $stu_iout, $out_x, $out_y, 0, 0, $m_width, $m_height, 100);
     			if($m_name_enable){
     				$text_box = imagettfbbox($m_name_size,0,$font_name,$s_name);
     				// Get your Text Width and Height
     				$text_width = $text_box[2]-$text_box[0];
     				//$text_height = $text_box[7]-$text_box[1];

     				if($m_width>$text_width)
     				$t_x=$out_x+floor(($m_width-$text_width)/2);
     				else
     				$t_x =$out_x;
     				$t_y =($out_y+$m_height+$m_name_height);
     				imagettftext($output, $m_name_size, 0, $t_x,$t_y, $m_name_color, $font_name, $s_name);
     			}

     			imagedestroy($stu_isrc);
     			imagedestroy($stu_iout);
     			}
     		}
     	}

     	if($fill_status==0){
     	$a_no=trim($a_no_temp[$s_count]);
     	$rows_student=getStudent($a_no, $academic_year_ref);
     	$s_no=$rows_student[0];
     	$s_name=$rows_student[1];
     	$s_initial=$rows_student[2];
     	$s_class=$rows_student[3];
     	$s_section=$rows_student[4];
     	$s_type=$rows_student[5];
     	$s_path='files/'.$s_type."/".$s_no.".png";
     	$s_name=$s_name.' '.$s_initial;

     	if($s_no && file_exists($s_path))
     	{
     	$row_increment=1;
     	$size = getimagesize($s_path);
     	$s_width = $size[0];
     	$s_height = $size[1];
     	$stu_isrc = imagecreatefrompng($s_path);
          $stu_iout = imagecreatetruecolor($photo_width, $photo_height);
     	imagesavealpha($stu_iout, true);
     	$transparent = imagecolorallocatealpha($stu_iout, $pbg[0], $pbg[1], $pbg[2], 0);
     	imagefill($stu_iout, 0, 0, $transparent);
       	imagecopyresized ( $stu_iout, $stu_isrc,  0, 0, 0, 0, $photo_width, $photo_height,  $s_width, $s_height);
     	if($template_img==1)
     	{
     	imagecopyresized($stu_iout, $t_output, 0, 0, 0, 0, $photo_width, $photo_height, $photo_width, $photo_height);
     	}
     	imagecopymerge($output, $stu_iout, $out_x, $out_y, 0, 0, $photo_width, $photo_height, 100);
     	if($name_enable)
     	{
     		$text_box = imagettfbbox($name_size,0,$font_name,$s_name);
     		// Get your Text Width and Height
     		$text_width = $text_box[2]-$text_box[0];
     		//$text_height = $text_box[7]-$text_box[1];

     		if($photo_width>$text_width)
     		$t_x=$out_x+floor(($photo_width-$text_width)/2);
     		else
     		$t_x =$out_x;
     		$t_y =($out_y+$photo_height+$name_height);

     		imagettftext($output, $name_size, 0, $t_x, $t_y , $name_color, $font_name, $s_name);

     	}


     	imagedestroy($stu_isrc);
     	imagedestroy($stu_iout);
     	}
     	//else
     	//$c--;
     	$s_count++;
     	}
     	else {
     		$row_increment=1;
     	}

     	if($row_increment==1)
     	{
     	$out_x+=$photo_width+($photo_margin*2);
     	$r_count++;
     	if($r_count%$column_count==0)
     	{
     		$out_x=$photo_margin;
     		$out_y+=$photo_height+$name_height+($photo_margin*2);
     	}
     	}


     //	echo $r_count.'--'.$out_y.', ';

     }

     $final_output='files/cage/output/col'.date(dmyHis).'.jpg';
     imagejpeg($output,$final_output,99);
     imagedestroy($output);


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

$_POST['search_by_a_no']='1314083,1314084,1314085,1314086,1314087,1314088,1314089,1314090,1314091,1314092,1314093,1314094,1314095,1314096,1314097,1314098,1314099,1415001,1415002,1415003,1415004,1415005,1415006,1415007,1415008,1415009,1415010,1415011,1415012,1415013,1415014,1415015,10048,10049,10053,10054,10055,10056,10057,10058,10059';
$_POST['photo_width']=250;
$_POST['photo_height']=240;
$_POST['photo_bgcolor']='FFFFFF';
$_POST['photo_margin']=5;

$_POST['row_count']=6;
$_POST['column_count']=6;


$_POST['merge_a_no']='1415007';
$_POST['merge_box']='(15,16,21,22)';
$_POST['m_width']='510';
$_POST['m_height']='500';
$_POST['m_bgcolor']='FF9233';

$_POST['name_enable']=1;
$_POST['name_size']='14';
$_POST['name_height']='25';
$_POST['name_color']='333333';

$_POST['m_name_enable']=1;
$_POST['m_name_size']='25';
$_POST['m_name_height']='30';
$_POST['m_name_color']='333333';
}


function hex2rgb($color)
{
    list($r, $g, $b) = array($color[0].$color[1],
                             $color[2].$color[3],
                             $color[4].$color[5]);
    $r = hexdec($r); $g = hexdec($g); $b = hexdec($b);
    return array($r, $g, $b);
}

function getStudent($a_no, $academic_year_ref)
{
	$sql_student='';
	$rows_student=array();
	if($a_no)
	{
	    $sql_student="Select register_no, student_name,  student_initial, student_title, course_id, 'student_idcard'  from student_profile_tb  where register_no='$a_no' AND del=1 ";
	    $result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
          if(mysqli_num_rows($result_student)>0)
          {
     		$rows_student=mysqli_fetch_array($result_student);
          }
     	else {

	     $sql_student="Select staff_id, staff_name, staff_initial, staff_title, job_category, 'staff_idcard'  from staff_profile_tb where staff_id='$a_no' AND del=1   ";
		$result_student=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_student);
		        $rows_student=mysqli_fetch_array($result_student);
	    }
	}

	return $rows_student;
}

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP   echo $basic_style_details_array['basic'].$basic_style_details_array['jcolor']; ?>
     <style>
     .i_label{
     	font-family: Arial, Helvetica, sans-serif;
     	color:#333333;
     	font-size:10px;
     	margin: 0px;
     	padding: 0px;
     	text-align:center;
     }
     .form-control.i-sm{ width:40px; float:left; padding:5px 3px; font-size:12px; }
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



    <div class="col-sm-3">

      <section class="panel">
      <header class="panel-heading">
      Filter
      </header>
      <div class="panel-body">
      <div class="col-sm-12">
      <div class="form">



      <div class="form-group ">
           <table height="100%" cellpadding="2" cellspacing="0" class="table">

   <tr>
   <td  nowrap="nowrap"  height="30"  colspan="2" ><strong>Display</strong></td>
   </tr>
   <tr>
   <td nowrap="nowrap"  height="30"  >RxC,M</td><td>
    <input name="row_count" type="text" class="form-control i-sm"  placeholder="Row"  size="2" id="row_count" onkeyup="inputfilter(this); drawTable();"  maxlength="2" value="<?PHP echo $_POST['row_count'] ?>" />
   <input name="column_count" type="text" class="form-control i-sm" placeholder="Column"   size="2" id="column_count" onkeyup="inputfilter(this); drawTable();" maxlength="2" value="<?PHP echo $_POST['column_count'] ?>">
   <input name="photo_margin" type="text" class="form-control i-sm" placeholder="Margin"   size="2" id="photo_margin" value="<?PHP echo $_POST['photo_margin'] ?>"></td>
   </tr>
   <tr>
   <td height="30" colspan="2" nowrap="nowrap"  ><strong>Photo</strong></td>
   </tr>
   <tr>
   <td height="30" nowrap="nowrap"  > A.No </td>
   <td nowrap="nowrap"  >
   <input name="search_by_a_no" type="text" class="form-control"    size="13" id="search_by_a_no"  value="<?PHP echo $_POST['search_by_a_no'] ?>"/>
   </td>
   </tr>

   <tr>
   <td height="30" nowrap="nowrap"  >WxH,BG: </td>
   <td  nowrap="nowrap"  >
   <input name="photo_width" type="text" class="form-control i-sm"   id="photo_width" onkeyup="inputfilter(this)"  maxlength="4" value="<?PHP echo $_POST['photo_width'] ?>" />
   <input name="photo_height" type="text" class="form-control i-sm" id="photo_height" onkeyup="inputfilter(this)" maxlength="4" value="<?PHP echo $_POST['photo_height'] ?>">
   <input name="photo_bgcolor" type="text" class="color form-control i-sm"   id="photo_bgcolor" value="<?PHP echo $_POST['photo_bgcolor'] ?>"></td>
   </tr>

   <tr>
   <td height="30" nowrap="nowrap" >Name </td>
   <td  nowrap="nowrap"  >
   <input name="name_enable" type="checkbox"  id="name_enable" value="1"
   <?PHP if($_POST['name_enable']==1) echo "checked";  ?> />
   <input name="name_size" type="text" class="form-control i-sm" id="name_size" onkeyup="inputfilter(this)" maxlength="4" value="<?PHP echo $_POST['name_size'] ?>">
   <input name="name_height" type="text" class="form-control i-sm" id="name_height" onkeyup="inputfilter(this)" maxlength="4" value="<?PHP echo $_POST['name_height'] ?>">
   <input name="name_color" type="text" class="color form-control i-sm"   id="name_color" value="<?PHP echo $_POST['name_color'] ?>"></td>
   </tr>

   <tr>
   <td  height="30" nowrap="nowrap" >Template: </td>
   <td nowrap="nowrap"  >
   <select name="template_id" class="form-control" >
   <option value="">--None--</option>
   <?PHP
   $m_template_id_ref='';
   $query_photo = "SELECT * FROM colage_image_tb WHERE  del=1  ORDER BY id ASC";
   $result_photo = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_photo);
   while(($row_photo = mysqli_fetch_array($result_photo)) != false)
   {
   $photo_id=$row_photo['id'];
   $image_title=$row_photo['image_title'];
   $compress_gallery_picture=$row_photo['image_filename'];
   $image_title=stripslashes($image_title);
   if($photo_id==$_POST['template_id'])
   {
   echo " <option value='".$photo_id."' selected style=\"background:url('files/cage/cimg/".$compress_gallery_picture."');background-size: auto 100%; background-repeat: no-repeat; background-position: left top; height:30px;\"> $image_title </option>";

   }
   else
   {
   echo " <option value='".$photo_id."' style=\"background:url('files/cage/cimg/".$compress_gallery_picture."');background-size: auto 100%; background-repeat: no-repeat; background-position: left top; height:30px;\"> $image_title </option>";
   }


   if($photo_id==$_POST['m_template_id'])
   {
   $m_template_id_ref.=" <option value='".$photo_id."' selected style=\"background:url('files/cage/cimg/".$compress_gallery_picture."');background-size: auto 100%; background-repeat: no-repeat; background-position: left top; height:30px;\"> $image_title </option>";

   }
   else
   {
   $m_template_id_ref.=" <option value='".$photo_id."' style=\"background:url('files/cage/cimg/".$compress_gallery_picture."');background-size: auto 100%; background-repeat: no-repeat; background-position: left top; height:30px;\"> $image_title </option>";
   }

   }
   ?>
   </select>
   </td>
   </tr>


   <tr>
   <td height="30" colspan="2" nowrap="nowrap" ><strong>Merge</strong></td>
   </tr>
   <tr>
   <td height="30" nowrap="nowrap"  > A.No </td>
   <td nowrap="nowrap"  >
   <input name="merge_a_no" type="text" class="form-control" size="13" id="merge_a_no" value="<?PHP echo $_POST['merge_a_no'] ?>" placeholder="2356,4323"/>
   </td>
   </tr>
   <tr>
   <td height="30" nowrap="nowrap"  > Merge Box  </td>
   <td nowrap="nowrap"  >
   <input name="merge_box" type="text" class="form-control"  size="13" id="merge_box"  value="<?PHP echo $_POST['merge_box'] ?>" placeholder="Eg: (5,6)(9,10)"/>
   </td>
   </tr>
   <tr>
   <td height="30" nowrap="nowrap"  >WxH,BG:  </td>
   <td  nowrap="nowrap"  >
   <input name="m_width" type="text" class="form-control i-sm" id="m_width" onkeyup="inputfilter(this)"  maxlength="4" value="<?PHP echo $_POST['m_width'] ?>" />
   <input name="m_height" type="text" class="form-control i-sm" id="m_height" onkeyup="inputfilter(this)" maxlength="4" value="<?PHP echo $_POST['m_height'] ?>">
   <input name="m_bgcolor" type="text" class="color form-control i-sm" id="m_bgcolor" value="<?PHP echo $_POST['m_bgcolor'] ?>"></td>
   </tr>

   <tr>
   <td height="30" nowrap="nowrap" >Name </td>
   <td  nowrap="nowrap"  >
   <input name="m_name_enable" type="checkbox"  id="m_name_enable" value="1"
   <?PHP if($_POST['m_name_enable']==1) echo "checked";  ?> />
   <input name="m_name_size" type="text" class="form-control i-sm" id="m_name_size" onkeyup="inputfilter(this)" maxlength="4" value="<?PHP echo $_POST['m_name_size'] ?>">
   <input name="m_name_height" type="text" class="form-control i-sm" id="m_name_height" onkeyup="inputfilter(this)" maxlength="4" value="<?PHP echo $_POST['m_name_height'] ?>">
   <input name="m_name_color" type="text" class="color form-control i-sm"   id="m_name_color" value="<?PHP echo $_POST['m_name_color'] ?>"></td>
   </tr>
   <tr>
   <td  height="30" nowrap="nowrap"  >Template: </td>
   <td nowrap="nowrap"  >
   <select name="m_template_id" class="form-control" >
   <option value="">--None--</option>
   <?PHP
   echo $m_template_id_ref;
   ?>
   </select>
   </td>
   </tr>
   <tr>
   <td  height="30" colspan="2" align="center" nowrap="nowrap"  >
   <input name="Search" type="submit" class="btn btn-danger" value="Search"  /></td>
   </tr>
                 </table>
      </div>


      </div>
      </div>
      </div>
      </section>
    </div>
      <div class="col-sm-9" >


          <div class="row"><div class="col-sm-12 student_container2">
          <section class="panel">
          <div class="panel-body">
          <div class="col-sm-12">
          <div class="form">

             <div class="form-group ">
               <div class="col-sm-12">
            <div class="col-sm-12" id="form_details_panel">

                 <span id="form_table_span">
                 </span>
                 <span id="form_details_span">
                 <?PHP if($final_output) echo '<img src="'.$final_output.'?v=1" width="700" />'; ?>
                 </span>

            </div>
            </div>
            </div>
                </div>
          </div>
    </div>
          </section>
          </div></div>
        </div>


  </form>
  </aside>
  </div>
  </section>
  </section>
  <!--main content end-->
  </section>
  <span id="update_script">  </span> <?PHP   echo $basic_js_details_array['basic'].$basic_js_details_array['jcolor'] ?>
   <script>

   function inputfilter(xxxxx) {
        var maintainplus = '';
       var numval = xxxxx.value
       curphonevar = numval.replace(/[\\A-Za-z!"$%^&+*_={};:'.@#~\-\/<>?|`\]\[]/g,'');
       xxxxx.value = maintainplus + curphonevar;
       var maintainplus = '';
       xxxxx.focus;
   }





   function drawTable() {

   var rows=document.getElementById('row_count').value;
   var cols=document.getElementById('column_count').value;
   var table_details='<table  border="0" cellspacing="0" cellpadding="0" class="table-bordered">';
   var fstr=1;
   var h_r=rows/2;
   var h_c=cols/2;

   var h_r1=h_r2=h_c1=h_c2='';

   if(Math.floor(h_r)==h_r)
   {
   h_r1=Math.floor(h_r)-1;
   h_r2=h_r;
   }
   else
   h_r1=h_r2=Math.ceil(h_r)-1;

   if(Math.floor(h_c)==h_c)
   {
   h_c1=Math.floor(h_c)-1;
   h_c2=h_c;
   }
   else
   h_c1=h_c2=Math.ceil(h_c)-1;


   for(var r=0; r<rows; r++)
   {
   table_details+='<tr>';
   for(var c=0; c<cols; c++)
   {
   	bgclr='';
   	if((h_r1==r && (h_c1==c || h_c2==c)) || (h_r2==r && (h_c1==c || h_c2==c)) )
   	bgclr=' bgcolor="#CCC" ';

   	table_details+='<td width="22" height="22" valign="middle" '+bgclr+' class="i_label">'+fstr+'</td>';
   	fstr++;
   }
   table_details+='</tr>';
   }
   table_details+='</table>';

   document.getElementById('form_table_span').innerHTML=table_details;
   }

   $(document).ready(function(){ drawTable(); });


   </script>

  </body>
</html>
