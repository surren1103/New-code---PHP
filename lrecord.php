<?PHP 

/* JPEGCam Test Script */
/* Receives JPEG webcam submission and saves to local file. */
/* Make sure your directory has permission to write files as your web server user! */
$rand=rand(00000,99999).date('dmyHis');
$filename = $rand.'.jpg';
$full_path='files/library_att/'.$filename;
$result = file_put_contents( 'files/library_att/'.$filename, file_get_contents('php://input') );
if (!$result) {
	print "ERROR: Failed to write data to $filename, check permissions\n";
	exit();
}

/*include "FaceDetector.php";

$detector = new Face_Detector('detection.dat');
$detector->face_detect($full_path);
$detector->toJpeg($full_path);*/



$url =  $filename;
print "$url";

?>
