<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$slider_rte_enable=0;
$slider_content_enable=1;

if($_SERVER['REQUEST_METHOD']=="POST")
{

/******************************************/
$button = $_POST['button'];

if($button=="Update")
{
$h_a_image=$_POST['h_a_image'];

$a_order=$_POST['a_order'];
$s_image_enable=$_POST['s_image_enable'];
$id=$_POST['id'];
$o_type=$_POST['o_type'];
$hd_a_image=$_POST['hd_a_image'];
$hd_api_image=$_POST['h_api_image'];
$i_bg_color=$_POST['i_bg_color'];
$i_fore_color=$_POST['i_fore_color'];
$i_content_link=$_POST['i_content_link'];
$i_content_message=$_POST['i_content_message'];
$i_content_enable=$_POST['i_content_enable'];
$i_content_title=$_POST['i_content_title'];
$s_widget_enable=$_POST['s_widget_enable'];
$interval_sec=$_POST['interval_sec'];
$interval_sec=addslashes($interval_sec);


for($i=0; $i<sizeof($id); $i++)
{
$a_link[$i]=addslashes($a_link[$i]);

$attach_condition = $_FILES['a_image']['name'][$i];

/*********************Upload Condition One*********************/
if($attach_condition !="" && $o_type[$i]=='image')
{
   $path_info = pathinfo($_FILES['a_image']['name'][$i]);
    $fileSize = $_FILES['a_image']['size'][$i];
	 $fileSize= round($fileSize/1024);
	if($fileSize<=1024)
	{

	// remove escape characters from $_POST array
    $fileName = $_FILES['a_image']['name'][$i];
	$tmpName  = $_FILES['a_image']['tmp_name'][$i];
	$fileSize = $_FILES['a_image']['size'][$i];
	$fileType = $_FILES['a_image']['type'][$i];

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
$new_file_name=$random_digit.$fileName;
//echo "New_file_name".$new_file_name;
$path= "attendance/img/".$new_file_name;

// ***********************************
			//if(copy($HTTP_POST_FILES['i_photo']['tmp_name'], $path))
//compressImage($path, $path, 85);
			if(copy($_FILES['a_image']['tmp_name'][$i], $path))
				{  }
			else
				{
					echo "Error";
				}
				$attach_file_1 =str_replace(" ","%20",$new_file_name);
	}

	else// file size
	{
	$update_condition="1";
	echo '<script language="javascript">alert("File Size Must be less than 512 KB.")</script>';
	 $report = "<p classs='label'><span class='wrong'>File Size Must be less than 512 KB.</span></p>";
	}
}
	else // attachment condition
	{
	$attach_file_1 =$h_a_image[$i];
	if($o_type[$i]=='gallery')
	{

	$attach_file_1 =$hd_a_image[$i];
	}else if($o_type[$i]=='imageapi'){
    $attach_file_1 =$hd_api_image[$i];
    
}
	}
///////////////Second Image////////////


$i_content_link[$i]=addslashes($i_content_link[$i]);
$i_content_message[$i]=addslashes($i_content_message[$i]);
$i_content_title[$i]=addslashes($i_content_title[$i]);
//the submit button has been pressed
$query = 'UPDATE slider_animation_tb SET
object_type= "'.$o_type[$i].'",
interval_sec= "'.$interval_sec.'",
image_name= "'.addslashes($attach_file_1).'",
widget_enable= "'.$s_widget_enable[$i].'",
image_enable= "'.$s_image_enable[$i].'",
order_no= "'.$a_order[$i].'",
content_enable= "'.$i_content_enable[$i].'",
bg_color= "'.$i_bg_color[$i].'",
fore_color= "'.$i_fore_color[$i].'",
content_link= "'.$i_content_link[$i].'",
content_title= "'.$i_content_title[$i].'",
content_message= "'.$i_content_message[$i].'",
updated_dt= "'.$updated_dt.'",
updated_by= "'.$updated_by.'",
updated_ip= "'.$updated_ip.'"
where id = "'.$id[$i].'"';
//echo $query;
$updateresult = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query);
}
}
if($updateresult )
{//echo 'Rows affected by update: '.mysqli_affected_rows();
$report='<br><div class="alert alert-success fade in"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>Success!</strong> Your details are updated...</div>';
$des=implode(',',$id);
///////////////Update Log////////////////
$log_object=array($url_ref,'Update','Successful',$des,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}

}
else
{
$bs_post_data = print_r($_REQUEST, true);
$bs_post_data =addslashes($bs_post_data);
///////////////Update Log////////////////
$log_object=array($url_ref,'View','Successful',$bs_post_data,$a_user_dt,$a_user_ip,$a_user_os,$a_username);
insert_log($log_object);
}



?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?PHP  echo $basic_style_details_array['basic'].$basic_style_details_array['date_picker'].$basic_style_details_array['date_range']; ?>
<style>
div.mce-edit-area { height:200px !important; }
</style>
  </head>

  <body>

  <section id="container" class="">
      <!--header start-->
      <?PHP  $allow_gallery='none';
             require('header.php'); ?>
      <!--header end-->
      <!--sidebar start-->
         <?PHP  require('sidebar.php'); ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
          <section class=" wrapper">
		     <?PHP  echo $breadcrumb_details ;	?>
              <div class="row">
			 <?PHP 
			  if($bs_sidebar_details !='')
			  echo $bs_sidebar_details.$pageloader.'<aside class="profile-info col-lg-9 page_container">';
			  else
			  echo $pageloader.'<aside class="profile-info col-lg-12 page_container">';
			   ?>

	          <div class="col-lg-12">
				  <section class="panel">

                          <div class="panel-body">

						  <div class="form">


			 <form method='post' class="cmxform form-horizontal tasi-form"  onSubmit='return validate_form(this)' enctype='multipart/form-data' >

	<?PHP




	$query2="SELECT * FROM slider_animation_tb  where  del!=0 ORDER BY order_no ASC LIMIT 0,7 " ;
   $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query2);
    $counter=0;
	while(($rows = mysqli_fetch_array($result)) != false)
		{
		$id[$counter] = $rows['id'];
		$a_type[$counter] = $rows['object_type'];
		$a_attach[$counter] = $rows['image_name'];
		$a_order[$counter]= $rows['order_no'];
		$i_enable[$counter]= $rows['image_enable'];
		$i_content_enable[$counter]= $rows['content_enable'];
		$i_bg_color[$counter]= $rows['bg_color'];
		$i_fore_color[$counter]= $rows['fore_color'];
		$i_content_link[$counter]= $rows['content_link'];
		$i_content_message[$counter]= $rows['content_message'];
		$i_widget[$counter]= $rows['widget_enable'];
		$i_content_title[$counter]= $rows['content_title'];
    $i_interval_sec= $rows['interval_sec'];

		if($i_widget[$counter]==1)
		{
		$widget_enable='<input name="s_widget_enable['.$counter.']" type="checkbox" value="1" checked="checked"/>';
		}
		else
		{
		$widget_enable='<input name="s_widget_enable['.$counter.']" type="checkbox" value="1"/>';
		}

		if($i_enable[$counter]==1)
		{
		$image_enable='<input name="s_image_enable['.$counter.']" type="checkbox" value="1" checked="checked"/>';
		}
		else
		{
		$image_enable='<input name="s_image_enable['.$counter.']" type="checkbox" value="1"/>';
		}
		if($i_content_enable[$counter]==1)
		{
		$content_enable='<input name="i_content_enable['.$counter.']" type="checkbox" value="1" checked="checked"/>';
		}
		else
		{
		$content_enable='<input name="i_content_enable['.$counter.']" type="checkbox" value="1"/>';
		}
        $i_content_link[$counter]=stripslashes($i_content_link[$counter]);
		$i_content_title[$counter]=stripslashes($i_content_title[$counter]);
		$i_content_message[$counter]=stripslashes($i_content_message[$counter]);
		$a_link[$counter]=stripslashes($a_link[$counter]);
	   $slider_sample='';
$slider_sample1='';
	   if($a_attach[$counter]!='')
           {
		     if($a_type[$counter]!='video')
             {
	        
			  if($a_type[$counter]=='imageapi')
             {
    	         $a_attach_link[$counter]="<img src='$a_attach[$counter]' width='75' height='75'>";
                 $slider_sample=" <img src='$a_attach[$counter]' width='70' height='30'>";
                 $slider_sample1=" <img src='$a_attach[$counter]' width='200' height='150'>";
             }
             else{
			  $a_attach_link[$counter]="<img src='attendance/img/$a_attach[$counter]' width='75' height='75'>";
             $slider_sample=" <img src='attendance/img/$a_attach[$counter]' width='70' height='30'>";
             $slider_sample1=" <img src='attendance/img/$a_attach[$counter]' width='200' height='150'>";/*
	         $a_attach_link[$counter]="<img src='../images/page_gallery/$a_attach[$counter]' width='75' height='75'>";
             $slider_sample=" <img src='../images/page_gallery/$a_attach[$counter]' width='70' height='30'>";
             $slider_sample1=" <img src='../images/page_gallery/$a_attach[$counter]' width='200' height='150'>";*/
             }
			 }
			 
           }



$c1='';
$c2='';
$c3='';
$c4='';
$d1=' style="display:none;"';
$d2=' style="display:none;"';
$d3=' style="display:none;"';
$d4=' style="display:none;"';
        if($a_type[$counter]=='video')
        {
		$c3=' checked="checked" ';
		$d3='';
		}
		else if($a_type[$counter]=='imageapi')
        {
		$c4=' checked="checked" ';
		$d4='';
		}
		else
		{
		 $c1=' checked="checked" ';
		 $d1='';
		}



	$sel='<select class="input" name="hd_a_image[]" name="hd_a_image[]" style="width:200px; height:70px; background-size: auto 100%; background-repeat: no-repeat; background-position: left top;" onchange="call_bgset('.$counter.')" ><option value="">--sel--</option>'.$albumdetails."</select>";

if($counter==0){

?>
<div class="form-group ">
    <label for="caste" class="control-label col-sm-2">
      Interval (sec)
    </label>
    <div class="col-sm-8">
      <input name='interval_sec' type="text" class="form-control dtime" id='interval_sec' value='<?PHP echo $i_interval_sec ?>' size="5" maxlength='5' >
    </div>
    </div>
<div class="form-group ">
<div class="col-sm-8">

<?PHP }  ?>

<div class="panel panel-default">
            <div class="panel-heading " style="border-bottom:1px solid #ccc; background-color: #D9EDF7;">
                <h4 class="panel-title">
                    <a data-content="<?PHP echo $slider_sample1 ?>" data-placement="left" data-trigger="hover"  data-toggle="collapse" data-html="true"  data-parent="#accordion" href="#collapse<?PHP echo $id[$counter] ?>" class="btn-block popovers"><?PHP echo $slider_sample; ?> Slider  <?PHP echo $a_order[$counter] ?> <i class="icon-plus pull-right"></i> </a>
                </h4>
            </div>
			 <div id="collapse<?PHP echo $id[$counter] ?>" class="panel-collapse collapse">
<table width="464"  class="table table-bordered" >
  <tr>
   <td width="93" align="left" bgcolor="#F4F4F4" class="dashboard_title">Slider Enable</td>
   <td align="left" bgcolor="#F4F4F4" class="dashboard_title"><span >
     <?PHP echo $widget_enable; ?>    </span></td>
     <?PHP if( $slider_content_enable==0) echo '</tr><tr>'; ?>
    <td height="35" bgcolor="#F4F4F4"><span >Order</span></td>
    <td align="center" bgcolor="#F4F4F4" class="dashboard_title">
	<div class="col-sm-12">
	 <input name='a_order[]' type="text" class="form-control" id='a_order[]' value='<?PHP echo $a_order[$counter] ?>' size="1" maxlength='2' ></div>	 </td>
  </tr>
   <tr>
    <td height="35" bgcolor="#F4F4F4"><span >Image Enable</span></td>
    <td width="96"  class="dashboard_title" bgcolor="#F4F4F4"><span >
      <?PHP echo $image_enable; ?>
    </span></td>
    <?PHP if( $slider_content_enable==1) { ?>
    <td width="114"  class="dashboard_title">Content Enable </td>
    <td width="324"  class="dashboard_title"><?PHP echo $content_enable; ?></td>
    <?PHP } ?>
   </tr>
   <?PHP if( $slider_content_enable==1) { ?>
   <tr>
     <td height="35" rowspan="3"  valign="top" nowrap bgcolor="#F4F4F4" >Object Type </td>
     <td rowspan="3" valign="top" bgcolor="#F4F4F4" ><input name="o_type[<?PHP echo $counter ?>]" id="o_type_0<?PHP echo $counter ?>" <?PHP echo $c1 ?> type="radio" value="image" onClick="call_type(<?PHP echo $counter ?>)">
       Image<br>

 <input name="o_type[<?PHP echo $counter ?>]" id="o_type_3<?PHP echo $counter ?>" <?PHP echo $c4 ?> type="radio" value="imageapi" onClick="call_type(<?PHP echo $counter ?>)">
       Image API<br> 
       <input name="o_type[<?PHP echo $counter ?>]" id="o_type_2<?PHP echo $counter ?>" <?PHP echo $c3 ?> type="radio" value="video" onClick="call_type(<?PHP echo $counter ?>)">
       Video</td>
     <td valign="top" >Background</td>
     <td valign="top" ><div class="col-sm-6">
       <input name='i_bg_color[]' type="text" class="form-control color" id='i_bg_color[]' value='<?PHP echo $i_bg_color[$counter] ?>' size="5" maxlength='6' >
     </div></td>
   </tr>
   <tr>
    <td valign="top" >Title</td>
    <td valign="top" ><div class="col-sm-12">
      <input name='i_content_title[]' type="text" class="form-control" id='i_content_title[]' value='<?PHP echo $i_content_title[$counter]; ?>' size="19" maxlength='155' >
    </div></td>
  </tr>
  <tr>
    <td valign="top" >Title Color</td>
    <td valign="top" ><div class="col-sm-6">
      <input name='i_fore_color[]' type="text" class="form-control color" id='i_fore_color[]' value='<?PHP echo $i_fore_color[$counter] ?>' size="5" maxlength='6' >
    </div></td>
  </tr>
    <?PHP } else { ?>
      <tr>
        <td height="35"  valign="top" nowrap bgcolor="#E4E4E4" >Object Type </td>
        <td  valign="top" bgcolor="#E4E4E4" ><input name="o_type[<?PHP echo $counter ?>]" id="o_type_0<?PHP echo $counter ?>" <?PHP echo $c1 ?> type="radio" value="image" onClick="call_type(<?PHP echo $counter ?>)">
          Image<br>
<input name="o_type[<?PHP echo $counter ?>]" id="o_type_3<?PHP echo $counter ?>" <?PHP echo $c4 ?> type="radio" value="imageapi" onClick="call_type(<?PHP echo $counter ?>)">
       Image API<br> 

          <input name="o_type[<?PHP echo $counter ?>]" id="o_type_2<?PHP echo $counter ?>" <?PHP echo $c3 ?> type="radio" value="video" onClick="call_type(<?PHP echo $counter ?>)">
          Video</td>
      </tr>
      <?PHP } ?>


  <?PHP if($slider_rte_enable==1 && $slider_content_enable==1) { ?>
  <tr >
    <td height="150"  valign="top" nowrap colspan="2"  bgcolor="#F4F4F4"><p >Image / Video

    <input name="id[]" size="5" type="hidden" id="id[]" value="<?PHP echo $id[$counter] ?>"/>
    </p>
	<span id="opt_0<?PHP echo $counter ?>" <?PHP echo $d1 ?>>
	<div class="col-sm-10">
      <input name='a_image[]' type="file" class='form-control' id='a_image[]' size="10" ></div>
		<div class="col-sm-10">
      <?PHP echo $a_attach_link[$counter] ?></div> </span>
	<span id="opt_1<?PHP echo $counter ?>"  <?PHP echo $d2 ?>>
	  <?PHP echo $sel ?>	</span>
	<span id="opt_2<?PHP echo $counter ?>"  <?PHP echo $d3 ?>> <div class="col-sm-10">
<textarea name='h_a_image[]' id='h_a_image[]' class='form-control'  rows='4'><?PHP echo stripslashes($a_attach[$counter]) ?></textarea>
</div>
	</span>	
	<span id="opt_3<?PHP echo $counter ?>"  <?PHP echo $d4 ?>> <div class="col-sm-10">
<textarea name='h_api_image[]' id='h_api_image[]' class='form-control'  rows='4'><?PHP echo stripslashes($a_attach[$counter]) ?></textarea>
</div>
	</span>	  </td>
    <td colspan="2" valign="top" ><textarea class='form-control rte-small' name='i_content_message[]' id='i_content_message[]'  cols='35' rows='4'><?PHP echo stripslashes($i_content_message[$counter]) ?></textarea></td>
  </tr>
  <?PHP } else if($slider_rte_enable==0 && $slider_content_enable==1) { ?>
    <tr >
      <td height="150"  valign="top" nowrap   bgcolor="#F4F4F4"><p >Image / Video

      <input name="id[]" size="5" type="hidden" id="id[]" value="<?PHP echo $id[$counter] ?>"/>
      </p>
    </td> <td height="150"  valign="top" nowrap colspan="3" bgcolor="#F4F4F4"  >
    <span id="opt_0<?PHP echo $counter ?>" <?PHP echo $d1 ?>>
    <div class="col-sm-10">
        <input name='a_image[]' type="file" class='form-control' id='a_image[]' size="10" ></div>
      <div class="col-sm-10">
        <?PHP echo $a_attach_link[$counter] ?></div> </span>
    <span id="opt_1<?PHP echo $counter ?>"  <?PHP echo $d2 ?>>
      <?PHP echo $sel ?>	</span>
    <span id="opt_2<?PHP echo $counter ?>"  <?PHP echo $d3 ?>> <div class="col-sm-10">
<textarea name='h_a_image[]' id='h_a_image[]' class='form-control'  rows='4'><?PHP echo stripslashes($a_attach[$counter]) ?></textarea> </div>
    </span>	
	 <span id="opt_3<?PHP echo $counter ?>"  <?PHP echo $d4 ?>> <div class="col-sm-10">
<textarea name='h_api_image[]' id='h_api_image[]' class='form-control'  rows='4'><?PHP echo stripslashes($a_attach[$counter]) ?></textarea>
</div>
	</span>	  </td>
    </tr>

    <?PHP } else  { ?>
      <tr >
        <td height="150"  valign="top" nowrap   bgcolor="#F4F4F4"><p >Image / Video

        <input name="id[]" size="5" type="hidden" id="id[]" value="<?PHP echo $id[$counter] ?>"/>
        </p>
      </td> <td height="150"  valign="top" nowrap   bgcolor="#F4F4F4" >
      <span id="opt_0<?PHP echo $counter ?>" <?PHP echo $d1 ?>>
      <div class="col-sm-10">
          <input name='a_image[]' type="file" class='form-control' id='a_image[]' size="10" ></div>
        <div class="col-sm-10">
          <?PHP echo $a_attach_link[$counter] ?></div> </span>
      <span id="opt_1<?PHP echo $counter ?>"  <?PHP echo $d2 ?>>
        <?PHP echo $sel ?>	</span>
      <span id="opt_2<?PHP echo $counter ?>"  <?PHP echo $d3 ?>> <div class="col-sm-10">
<textarea name='h_a_image[]' id='h_a_image[]' class='form-control'  rows='4'><?PHP echo stripslashes($a_attach[$counter]) ?></textarea>
</div>
      </span>
	  <span id="opt_3<?PHP echo $counter ?>"  <?PHP echo $d4 ?>> <div class="col-sm-10">
<textarea name='h_api_image[]' id='h_api_image[]' class='form-control'  rows='4'><?PHP echo stripslashes($a_attach[$counter]) ?></textarea>
</div>
	</span>		  </td>
      </tr>
      <?PHP }  ?>
  <tr bgcolor="#F4F4F4" >
    <td height="35"><span >Link </span></td>
    <td  class="dashboard_title"<?PHP if( $slider_content_enable==1) echo ' colspan="3" '; ?> ><input name='i_content_link[]' type="text" class="form-control" id='i_content_link[]' value='<?PHP echo $i_content_link[$counter] ?>' size="19" maxlength='155' ></td>
  </tr>
</table>
</div>
<?PHP
++$counter;
}


	?>
  </div>
  </div>

 <input   type="submit" name="button" id="button"  value="Update" class='btn btn-danger'>
	</form>





                              </div>
						  <?PHP  echo $report ?>
						   </div>
                      </section></div>



				 </aside>

              </div>



          </section>
      </section>
      <!--main content end-->
  </section>

   <?PHP  echo $basic_js_details_array['basic'].$basic_js_details_array['color_picker'].$basic_js_details_array['date_picker'].$basic_js_details_array['date_range'].$basic_js_details_array['advance'].$basic_js_details_array['jcolor'];  ?>
<script type="text/javascript" src="assets/texteditor/texteditor.min.js"></script>
<script type="text/javascript" src="assets/texteditor/texteditor_small.js"></script>

<script type="text/javascript">



function call_type(id)
{
if(document.getElementById('o_type_0'+id).checked==true)
{
document.getElementById('opt_0'+id).style.display='block';
document.getElementById('opt_1'+id).style.display='none';
document.getElementById('opt_2'+id).style.display='none';
document.getElementById('opt_3'+id).style.display='none';
}
/*else if(document.getElementById('o_type_1'+id).checked==true)
{
document.getElementById('opt_1'+id).style.display='block';
document.getElementById('opt_0'+id).style.display='none';
document.getElementById('opt_2'+id).style.display='none';
document.getElementById('opt_3'+id).style.display='none';
}*/
else if(document.getElementById('o_type_3'+id).checked==true)
{
document.getElementById('opt_1'+id).style.display='none';
document.getElementById('opt_0'+id).style.display='none';
document.getElementById('opt_2'+id).style.display='none';
document.getElementById('opt_3'+id).style.display='block';
}
else
{
document.getElementById('opt_0'+id).style.display='none';
document.getElementById('opt_2'+id).style.display='block';
document.getElementById('opt_1'+id).style.display='none';
document.getElementById('opt_3'+id).style.display='none';
}

}
function call_bgset(cid)
{
var hd_a_image=document.getElementsByName('hd_a_image[]');
hd_a_image[cid].style.backgroundImage='url(attendance/img/'+hd_a_image[cid].value+')';
}
</script>

  </body>
</html>
