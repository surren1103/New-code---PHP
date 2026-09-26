<?php
// Phase 4C regression probe: the confirmed-live PHPExcel Excel2007 export path.
error_reporting(E_ERROR | E_PARSE);
chdir('/var/www/html');
require 'assets/excel/PHPExcel.php';
$o = new PHPExcel();
$o->setActiveSheetIndex(0)->setCellValue('A1', 'x');
$w = PHPExcel_IOFactory::createWriter($o, 'Excel2007');
ob_start();
$w->save('php://output');
$out = ob_get_clean();
echo (strlen($out) > 1000 && substr($out, 0, 2) === 'PK') ? 'OK' : 'FAIL';
