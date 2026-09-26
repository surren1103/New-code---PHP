<?php    


  include_once "qrlib.php";  
	
	function create_qrcode($content,$errorCorrectionLevel,$matrixPointSize)
		{
 
		//$rand=rand(0000,9999);
 ///////////$errorCorrectionLevel - L M Q H 
 //////////$matrixPointSize 1-10 prefer 4
           $filename = 'img/img_'.$content.'.png';
		   $return_path='img/img_'.$content.'.png';
		 
		 QRcode::png($content, $filename, $errorCorrectionLevel, $matrixPointSize, 2);  
		 //QRtools::timeBenchmark();   
		 
		return $return_path;
		} 

	

?>