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


$about_query="SELECT * FROM  web_api_gallery where del = 1 ORDER BY from_date DESC  LIMIT $start, $limits";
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

 

        $result_count=mysqli_num_rows(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM web_photo WHERE del =1 AND ref_id='$p_id' AND g_type='api' ")) ;
                
          echo  '
          <div class="grid-list col-lg-3" id="'.$counter.'"><section class="panel">
           <div class="panel-body text-center" style="height:300px; overflow:hidden; cursor:pointer;" onclick="callGallery(\''.$p_id.'\')"> 
           <h3>'.$p_title.'</h3>
              <p>'.$p_from_date.' to '.$p_to_date.'<br><strong>(I#'.$result_count.')</strong></p>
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
			$sql='SELECT * FROM  web_api_gallery WHERE del=1 and id="'.$req_id.'" ';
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
				
				 
				$query_photo_check = "SELECT * FROM web_photo WHERE  del=1 AND ref_id =".$p_id." AND g_type='api' ORDER BY photo_order ASC";
		 	    $result_photo_check = mysqli_query($GLOBALS["__CIS_MYSQLI"], $query_photo_check);
		 		$count_photo = mysqli_num_rows($result_photo_check);
				$gallery_content='
				<table width="100%" border="0" cellspacing="0" cellpadding="5" class="table table-bordered" id="gallerytable">
                  <tr bgcolor="#CCCCCC"><td width="10%">Order</td><td width="40%"> API</td><td  width="10%"></td></tr><tr>
                  ';
		 		if($count_photo > 0)
		 		{

		 		$counter=0;
		 		 while(($row_photo = mysqli_fetch_array($result_photo_check)) != false)
		 		{
		 		$photo_id=$row_photo['id'];
		 		$compress_image=$row_photo['attachment'];
		 		$c_from_time=$row_photo['from_time'];
		 		$c_to_time=$row_photo['to_time'];
		 		$photo_order=$row_photo['photo_order'];
		 		$photo_order=stripslashes($photo_order);
		 		
		 	 

		 		$gallery_content.='
		 		<tr id="row_id_'.$counter.'">
		 		<td  >
		 		<input name="video_id[]" type="hidden" class="form-control" id="video_id[]"  value="'.$photo_id.'" />
		 		<input name="video_order[]" type="text" class="form-control" id="video_order[]" value="'.$photo_order.'"  /></td>
               <td  ><small>https://www.api.scaledraw.com/6xcau2721g87u/</small>
               <input name="video_api[]" type="text" class="form-control" id="video_api[]"  value="'.$compress_image.'" /> 
    		   </td>  
    		 
    		   
         	 <td><button type="button" name="del" class="btn btn-xs btn-info" title="Trash"  onClick="callPRemove(\''.$counter.'\')"><i class="icon-trash " ></i></button> </td>
    		  </tr> ';

		 $counter++;

		   }



		 	}
		 	else
		 	{
		 	    	$gallery_content.='
		 		<tr>
		 		<td  > 
		 		<input name="video_order[]" type="text" class="form-control" id="video_order[]" value="1"  /></td>
               <td  ><small>youtube.com/watch?v=</small>
               <input name="video_api[]" type="text" class="form-control" id="video_api[]"   /> 
    		   </td>  
    		   <td> <input name="video_from[]" type="text" class="form-control" id="video_from[]"  placeholder="MM:SS"   /> </td><td><input name="video_to[]" type="text" class="form-control" id="video_to[]" placeholder="MM:SS" /> </td>
         	 <td> </td>
    		  </tr> ';
		 	}
		 	$gallery_content.='</table>';
				$final_result[5]=$gallery_content;
				
			
		 		
 	    }
	}
	echo json_encode($final_result);
}

?>
