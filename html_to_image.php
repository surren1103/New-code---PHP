<?PHP
// HTML content to convert to image
$html = '<html><body><h1>Hello, World!</h1><p>This is a test HTML content.</p></body></html>';

// Create a GD image resource
$image = imagecreatetruecolor(400, 200);

// Set background color (white)
$white = imagecolorallocate($image, 255, 255, 255);
imagefill($image, 0, 0, $white);
$font_path='https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap';
// Render HTML content onto the image
$black = imagecolorallocate($image, 0, 0, 0);
imagettftext($image, 12, 0, 10, 30, $black,$font_path,  'Hello, World!');
imagettftext($image, 12, 0, 10, 60, $black,$font_path,  'This is a test HTML content.');

// Save the image as PNG file
imagepng($image, 'output.png');

// Output success message
echo "Image saved as output.png";
?>
