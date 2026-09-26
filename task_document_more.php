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
if($flag==1)
{
    $task_id=$_POST['tid'];
    if($task_id && is_numeric($task_id)){
        $file_name = $_FILES['tattach']['name'];
        $file_size = $_FILES['tattach']['size'];
        $fname=explode('.',$file_name);  
        $attach_id=date('Ym').'01';
        $path= "files/task_document/$attach_id";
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
                    $sql_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT count(id) FROM `t_document` WHERE del=1 AND t_id='$task_id'  ORDER BY id DESC")); 
                    $d_order=$sql_id[0]+1;  
                    $file_name=$attach_id.'/'.$file_name;
                       
                    $sql="INSERT INTO t_document(t_id, title, d_attach, d_order, created_dt, created_ip, created_by)VALUES
                    ('$task_id', '$file_title', '$file_name', '$d_order', '$a_user_dt', '$a_user_ip', '$a_username_id')"; 
                    $result=mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql); 
                    if($result){ 
                       $sql_id=mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM `t_document` WHERE del=1 AND t_id='$task_id' AND d_attach='$file_name' AND created_dt='$a_user_dt' AND created_ip='$a_user_ip' AND created_by='$a_username_id' ORDER BY id DESC")); 
                       if($sql_id['id']){
                          $success=true; 
                          $d_id=$sql_id['id'];
                          $d_attach=$sql_id['d_attach'];
                          $d_title=$sql_id['title'];
                          $d_order=$sql_id['d_order'];
                          $d_attach_label="";
                          if($d_attach){
                            $d_attach_label="<a href='files/task_document/".$d_attach."' target='_blank'>Attachment</a>";
                          }
                          $frow_data[0]='<tr>
                                  <td><input type="text" class="form-control" name="d_order[]" value="'.$d_order.'" />
                                  <input type="hidden"   name="d_id[]" value="'.$d_id.'" /></td>
                                  <td><input type="text" class="form-control" name="d_title[]" value="'.$d_title.'" /></td>';
                                  
                          $frow_data[1]='
                                  <td><input type="hidden" class="form-control" name="d_attach[]" value="'.$d_attach.'" />'.$d_attach_label.'</td>
                                  <td><a class="btn btn-sm btn-danger padding_8" data-toggle="modal" href="#myModal3" onClick="document.getElementById(\'confirm\').value=\''.$d_id.'\'"><i class="icon-trash "></i></a></td>
                                  </tr>';
                       }  
                    }     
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
    else{ 
        $error='Invalid task';
    }  
}
else if($flag==2)
{ 
    $file_name = $_FILES['tattach']['name'];
    $file_size = $_FILES['tattach']['size'];
    $fname=explode('.',$file_name);  
    $attach_id=date('Ym').'01';
    $path= "files/task_document/$attach_id";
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
else if($flag==3)
{ 
    $file_name = $_FILES['mattach']['name'];
    $file_size = $_FILES['mattach']['size'];
    $fname=explode('.',$file_name);  
    $attach_id=date('Ym').'01';
    $path= "files/task_document/$attach_id";
    if (!file_exists($path)) { mkdir($path); }
    $path.='/';
    $file_array=array("jpg", "jpeg", "png", "gif", "pdf", "doc", "docx", "xls","xlsx", "ppt", "pptx", "zip"  );
    $image_array=array("jpg", "jpeg", "png", "gif" );
    $imgPreview=strtolower($fname[sizeof($fname)-1]);
    $file_title=substr($file_name, 0, -(strlen($imgPreview)+1));
    if(in_array($imgPreview,$file_array)==true)
    {
        if(in_array($imgPreview,$image_array)==false)
        $file_type='attach';
        $fileSize= $file_size/1024;
        if($fileSize<6000)
        {
            $fileFname=$file_name;
            $file_name=str_replace(array(' ','(',')',','),'_',$file_name);
            $file_path=$path.$file_name; 
            if(file_exists($file_path)){
                $file_name=date('ymdHis').rand(1000,9999).$file_name;
                $file_path=$path.$file_name; 
            } 
            if(move_uploaded_file($_FILES['mattach']['tmp_name'], $file_path))
            {   
                $success=$attach_id.'/'.$file_name;    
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
}

if ($success) {
    $output = array("success" => true, "message" => "Success!", "fileUrl" => $success, "ftype" => $file_type);
} else {
    $output = array("success" => false, "error" => "Oops!", "message" => $error, "ftype" => $file_type);
}

header("Content-Type: application/json; charset=utf-8");
echo json_encode($output); 
?>
