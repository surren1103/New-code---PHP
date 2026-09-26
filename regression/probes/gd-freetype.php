<?php
// Phase 4C regression probe: GD/FreeType functional test using the app's own real font.
$font = '/var/www/html/attendance/assets/barcode/FreeSansBold.ttf';
$im = imagecreatetruecolor(50, 20);
$black = imagecolorallocate($im, 0, 0, 0);
$box = @imagettftext($im, 10, 0, 2, 15, $black, $font, 'x');
echo $box ? 'OK' : 'FAIL';
