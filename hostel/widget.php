<?PHP
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING); 
require_once("inner_widget.php");

echo '<script type="text/javascript" src="js/slider.js"></script>';
echo '<div id="home_slider_widget">'.inner_widget("slider").'</div>';


?>