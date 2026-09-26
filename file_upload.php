<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
$success='';
$error='';
  
$file_name = $_FILES['sg_file']['name'];
$file_size = $_FILES['sg_file']['size'];
$fname=explode('.',$file_name); 
$file_array=array("jpg", "jpeg", "png", "gif");
if(in_array(strtolower($fname[sizeof($fname)-1]),$file_array)==true)
{
    $file_size= $file_size/1024;
    if($fileSize<5121)
    {
        $file_path='files/certificate/sign/'.$file_name;
        if(file_exists($file_path))
        {
            $file_name=rand(1000,9999).$file_name;
            $file_path='files/certificate/sign/'.$file_name;
        }
        if(move_uploaded_file($_FILES['sg_file']['tmp_name'], $file_path))
        { 
           $success= $file_name;
        }
        else{
           $error='File not uploaded'; 
        } 
    }
    else{
        $error='File size should be less than 5mb';
    } 
}
else{
    $error='Invalid file format';
} 
if ($success) {
    $output = array("success" => true, "message" => "Success!", "files" => $success);
} else {
    $output = array("success" => false, "error" => "Oops!", "message" => $error);
}

header("Content-Type: application/json; charset=utf-8");
echo json_encode($output); 


?>