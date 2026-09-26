<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');
$upload_results='';
$ucount=0;
$uptime=date('dmHis');
$fileName= $_REQUEST['ufilename'];
$fileBatch= $_REQUEST['bid'];
$jresult[1]=$fileBatch;
if (isset($GLOBALS['HTTP_RAW_POST_DATA']) && $fileName)
{
$imageData=$GLOBALS['HTTP_RAW_POST_DATA'];
$filteredData=substr($imageData, strpos($imageData, ",")+1);
$unencodedData=base64_decode($filteredData);
$removechar = array(" ", "-", "(", ")","[","]","%","_","<",">","'","\"");

$fileName=str_replace($removechar,'',$fileName);
$fym=date('ym',strtotime($a_user_dt));
$fdir= "files/omr/".$fym;
if (!file_exists($fdir)) { mkdir($fdir); }


$new_file_name=$fym.'_'.$fileName;
$path= $fdir."/".$new_file_name;
if(file_exists($path))
{
$random_digit=date('dHis',strtotime($a_user_dt));
$new_file_name=$fym.'_'.$random_digit.$fileName;
$path= $fdir."/".$new_file_name;
}
$fp = fopen($path, 'wb' );
fwrite( $fp, $unencodedData);
fclose( $fp );
if(file_exists($path))
{
 /*
list($iwidth, $iheight,$ref_image_type) = getimagesize($path);
$newwidth = $iwidth;
$newheight = $iheight-20;
// Load
$thumb = imagecreatetruecolor($newwidth, $newheight);
if($ref_image_type==1)
$source = imagecreatefromgif($path);
else
$source = imagecreatefromjpeg($path);
// Resize
imagecopyresized($thumb, $source, 0, 0, 0, 0, $newwidth, $newheight, $iwidth, $iheight);
// Output
if($ref_image_type==1)
imagegif($thumb,$path);
else
imagejpeg($thumb,$path);
*/

$att_id=md5('rattach_'.$uptime.rand(1001,9999));
$upload_results.='<span id="'.$att_id.'"><p class="file_list"><a href="'.$path.'" target="_blank">'.$new_file_name.'</a><i onClick="document.getElementById(\''.$att_id.'\').innerHTML=\'\'" class="pull-right icon-remove-circle">&nbsp;Remove</i></p></span>';
$ucount++;
if($fileName && $new_file_name)
{
  $fileName=addslashes($fileName);
  $new_file_name=addslashes($new_file_name);
if($fileBatch)
{
  $f_batch=addslashes($fileBatch);
}
else {
  $sql_batch=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT batch_id FROM cia_omr_log_tb WHERE del=1 ORDER BY batch_id DESC'));
  $f_batch=$sql_batch[0]+1;
}
$jresult[1]=$f_batch;

mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO cia_omr_log_tb(batch_id, upload_sheet, store_sheet, c_flag, created_dt, created_ip, created_by)value ('$f_batch', '$fileName', '$new_file_name', '1', '$a_user_dt', '$a_user_ip', '$a_username')");
}
}
}
$jresult[0]=$ucount;
echo json_encode($jresult);
function shortFilename($filename)
{
 $filename_split=explode('.',$filename);
 $ext_id=(sizeof($filename_split)-1);
 $file_ext=$filename_split[$ext_id];
 unset($filename_split[$ext_id]);
 $filename_1=implode('.',$filename_split);
 return ((strlen($filename_1)>25)?substr($filename_1,0,25):$filename_1).'.'.$file_ext;
}
