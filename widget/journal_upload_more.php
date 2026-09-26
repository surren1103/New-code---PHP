<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 

$flag=$_REQUEST['flag']; 
$success=false;
$frow_data=array();
$file_title='';
$file_type='image';
$error='Try Again Later...';
if($flag==2)
{ 
    $file_name = $_FILES['tattach']['name'];
    $file_size = $_FILES['tattach']['size'];
    $fname=explode('.',$file_name);  
    $attach_id=date('Ym').'01';
    $path= "files/journal/$attach_id";
    if (!file_exists($path)) { mkdir($path); }
    $path.='/';
    $file_array=array("jpg", "jpeg", "png", "gif" );
    $imgPreview=strtolower($fname[sizeof($fname)-1]);
    $file_title=substr($file_name, 0, -(strlen($imgPreview)+1));
    if(in_array($imgPreview,$file_array)==true)
    {
        $file_type='image';
        $fileSize= $file_size/1024;
        if($fileSize<51201)
        {
            $fileFname=$file_name;
            $file_name=str_replace(array(' ','(',')',','),'_',$file_name);
            $file_path=$path.$file_name; 
            if(file_exists($file_path)){
                $file_name=date('ymdHis').rand(1000,9999).$file_name;
                $file_path=$path.$file_name; 
            } 
            if(move_uploaded_file($_FILES['tattach']['tmp_name'], $file_path))
            {   
                $success=$attach_id.'/'.$file_name;    
            }
            else{
               $error='File not uploaded'; 
            } 
        }
        else{
            $error='File size should be less than 50mb';
        } 
    }
    else{
        $error='Invalid file format';
    } 
}
if($flag==3)
{ 
    $file_name = $_FILES['tattach']['name'];
    $file_size = $_FILES['tattach']['size'];
    $fname=explode('.',$file_name);  
    $attach_id=date('Ym').'01';
    $path= "files/journal/$attach_id";
    if (!file_exists($path)) { mkdir($path, 0777); }
    $path.='/';
    $file_array=array( "doc", "docx", "pdf" );
    $imgPreview=strtolower($fname[sizeof($fname)-1]);
    $file_title=substr($file_name, 0, -(strlen($imgPreview)+1));
    if(in_array($imgPreview,$file_array)==true)
    {
        $fileSize= $file_size/1024;
        if($fileSize<51201)
        {
            $fileFname=$file_name;
            $file_name=date('ymdHis').rand(1000,9999).str_replace(array(' ','(',')'),'_',$file_name);
            $file_path=$path.$file_name; 
            if(file_exists($file_path)){
                $file_name=date('ymdHis').rand(1000,9999).$file_name;
                $file_path=$path.$file_name; 
            } 
            if(move_uploaded_file($_FILES['tattach']['tmp_name'], $file_path))
            {   
                $success=$attach_id.'/'.$file_name;    
            }
            else{
               $error='File not uploaded'; 
            } 
        }
        else{
            $error='File size should be less than 50mb';
        } 
    }
    else{
        $error='Invalid file format';
    } 
}

if ($success) {
    $output = array("success" => true, "message" => "Success!", "fileUrl" => $success, "ftype" => $file_type);
} else {
    $output = array("success" => false, "error" => "Oops!", "message" => $error, "ftype" => $file_type);
}

header("Content-Type: application/json; charset=utf-8");
echo json_encode($output); 
?>
