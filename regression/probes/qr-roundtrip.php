<?php
// Phase 4C regression probe: full QR encode/decode round trip, the exact path
// fixed by BitMatrix.php / DecodedBitStreamParser.php / GDLuminanceSource.php.
error_reporting(E_ERROR | E_PARSE);
chdir('/var/www/html');
require 'files/qr/qrlib.php';
require 'files/qr/lib/QrReader.php';
$text = 'REGRESSION-TEST-4C';
@unlink('/tmp/regress_qr.png');
QRcode::png($text, '/tmp/regress_qr.png', 'M', 6, 2);
try {
    $r = new QrReader('/tmp/regress_qr.png');
    echo ($r->text() === $text) ? 'OK' : 'MISMATCH';
} catch (Throwable $e) {
    echo 'THREW:' . $e->getMessage();
}
