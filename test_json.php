<?php
// Ultra-simple JSON test - no includes, no buffering tricks
header('Content-Type: application/json');
echo json_encode(array("status" => "ok", "test" => "working"));
exit;
?>
