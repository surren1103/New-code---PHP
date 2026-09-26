<?PHP 
session_start();
if(!$_SESSION['empusername_login']){
header("location:logout");
}
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php'); 
$ucount=0;  
$fileName= $_REQUEST['ufilename']; 
$fileow= $_REQUEST['ow'];   
$fileut= $_REQUEST['ut'];  
$imageData=file_get_contents("php://input"); 
if ($imageData && $fileName)
{ 
    
    $filteredData=substr($imageData, strpos($imageData, ",")+1); 
    $unencodedData=base64_decode($filteredData); 
    $removechar = array(" ", "-", "(", ")","[","]"); 
    $fileName=str_replace($removechar,'',$fileName); 
    $new_file_name=$fileName; 
    
    if($fileut=='staff')
        $path= "files/staff_idcard/".$new_file_name;  
    else if($fileut=='student')
        $path= "files/student_idcard/".$new_file_name;  
    else if($fileut=='document')
        $path= "files/documents/".$new_file_name;  
    
    if($path && (!file_exists($path) || $fileow==1))
    {   
        $fp = fopen($path, 'wb' );
        fwrite( $fp, $unencodedData);
        fclose( $fp );  
        $ucount=1;
    }   
} 
$jresult[0]=$ucount; 
echo json_encode($jresult);

?>