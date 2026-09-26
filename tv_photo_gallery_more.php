<?PHP
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

$flag=$_REQUEST['flag'];

if($flag==1)
{
$last_msg_id=$_GET['id'];
$limits=$_GET['limit'];
if(is_numeric($last_msg_id) && $last_msg_id && is_numeric($limits) && $limits )
{
if($last_msg_id=='')
$last_msg_id=0;
else
$last_msg_id++;
$counter=$last_msg_id+0;
$start=$last_msg_id;


$about_query="SELECT * FROM  web_photo_gallery where del = 1 ORDER BY from_date DESC  LIMIT $start, $limits";
$about_result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $about_query);
while(($rows= mysqli_fetch_array($about_result))!=false)
{
		$p_id = $rows['id'];
		$p_title= $rows['title'];
		$p_description= $rows['description'];
		$p_from_date= $rows['from_date'];
		$p_to_date= $rows['to_date'];

		$p_title=stripslashes($p_title);
		$p_description=stripslashes($p_description);
		if($p_from_date!='0000-00-00 00:00:00' && $p_from_date)
		$p_from_date=date('d-m-y h:i a',strtotime($p_from_date));
		else
		$p_from_date='';
		if($p_to_date!='0000-00-00 00:00:00' && $p_to_date)
		$p_to_date=date('d-m-y h:i a',strtotime($p_to_date));
		else
		$p_to_date='';

$query_1="SELECT * FROM web_photo WHERE del =1 AND ref_id='$p_id' AND g_type='photo' ORDER BY photo_order ASC" ;
$result_1=mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_1);
$result_count = mysqli_num_rows($result_1);
$rows_1 = mysqli_fetch_array($result_1);
$gallery_photo = $rows_1["attachment"];
if($gallery_photo=='' || !file_exists('img/gallery/'.$gallery_photo))
$gallery_photo='empty_image.gif';


echo  '
<div class="grid-list col-lg-3" id="'.$counter.'"><section class="panel">
<div class="panel-body" style="height:300px; overflow:hidden; cursor:pointer;" onclick="callGallery(\''.$p_id.'\')">
	<img src="img/gallery/'.$gallery_photo.'"  width="100%" height="200px" />
	<p><small>'.$p_from_date.' to '.$p_to_date.' (I#'.$result_count.')</small><br>'.$p_title.'</p>
</div> </section></div>';

$counter++;


}

}

}
else if($flag==2)
{
	$req_id=$_REQUEST['id'];
	$final_result[0]=0;
	if($req_id)
	{
			$sql='SELECT * FROM  web_photo_gallery WHERE del=1 and id="'.$req_id.'" ';
			$result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
			if(mysqli_num_rows($result)>0){
				$rows=mysqli_fetch_array($result);
				$p_id = $rows['id'];
				$p_title= $rows['title'];
				$p_from_date= $rows['from_date'];
				$p_to_date= $rows['to_date'];

				$p_title=stripslashes($p_title);
				$p_description=stripslashes($p_description);
				if($p_from_date!='0000-00-00 00:00:00' && $p_from_date)
				$p_from_date=date('d-m-Y H:i',strtotime($p_from_date));
				else
				$p_from_date='';
				if($p_to_date!='0000-00-00 00:00:00' && $p_to_date)
				$p_to_date=date('d-m-Y H:i',strtotime($p_to_date));
				else
				$p_to_date='';
				$final_result[0]=1;
				$final_result[1]=$p_id;
				$final_result[2]=$p_title;
				$final_result[3]=$p_from_date;
				$final_result[4]=$p_to_date;
				
				 
				$query_photo_check = "SELECT * FROM web_photo WHERE  del=1 AND ref_id =".$p_id." AND g_type='photo' ORDER BY photo_order ASC";
		 	    $result_photo_check = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_photo_check);
		 		$count_photo = mysqli_num_rows($result_photo_check);
				$gallery_content='';
		 		if($count_photo > 0)
		 		{

		 		$counter=0;
		 		 while(($row_photo = mysqli_fetch_array($result_photo_check)) != false)
		 		{
		 		$photo_id=$row_photo['id'];
		 		$compress_image=$row_photo['attachment'];
		 		$photo_order=$row_photo['photo_order'];
		 		$photo_order=stripslashes($photo_order);

		 		$gallery_content.='<div class="col-sm-3" style=" border: 1px solid #d5d8df;" id="photo_list_'.$counter.'">
				<div class="row">
		 	  <div class=" col-sm-12">
		 	 <table width="100%"><tr>
			 <td width="20%">O:</td>
			 <td width="60%"><input name="img_order[]" type="text" class="form-control  input-sm " value="'.$photo_order.'" style="width:50px"/>
			 <input name="img_id[]" type="hidden"  value="'.$photo_id.'" /></td>
			 <td width="20%"><button type="button" name="del" class="btn btn-xs btn-info" title="Trash"  onClick="callPRemove(\''.$counter.'\')"><i class="icon-trash " ></i></button></td></tr></table>
		 	</div>
		 	  <div class=" col-sm-12"> <img src="img/gallery/'.$compress_image.'" style="margin-top:5px;" width="80%" height="40px"  border="0" /></div></div>
		 	</div>';

		 $counter++;

		   }



		 	}
				$final_result[5]=$gallery_content;
				/*
				$query_photo_check = "SELECT * FROM web_photo WHERE  del=1 AND ref_id =".$p_id." AND g_type='video' ORDER BY photo_order ASC";
		 	    $result_photo_check = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_photo_check);
		 	    $row_photo = mysqli_fetch_array($result_photo_check);
		 		$final_result[6]=$row_photo['id'];
		 		$final_result[7]=$row_photo['attachment']; */
		 		
 	    }
	}
	echo json_encode($final_result);
}

?>
