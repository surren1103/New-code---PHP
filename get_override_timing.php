<?PHP
// Ultra-clean API for Special Day Override timing
// Similar structure to test_json.php - no complex includes, no JSON issues

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
ini_set('display_errors', 0);
session_start();

if(!$_SESSION['empusername_login']){
  header('Content-Type: application/json');
  echo json_encode(array('error' => 'Unauthorized'));
  exit;
}

$override_date = isset($_REQUEST['date']) ? $_REQUEST['date'] : date('Y-m-d');
$result = array();

try {
  if(!isset($GLOBALS["__CIS_MYSQLI"]) || !$GLOBALS["__CIS_MYSQLI"]) {
    throw new Exception("Database not connected");
  }

  // Get override for the requested date
  $sql = "SELECT id, override_date, day_name, in_time, out_time, description
          FROM staff_special_day_override
          WHERE override_date='$override_date' AND id > 0
          LIMIT 1";

  $query_result = @mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);

  if($query_result && @mysqli_num_rows($query_result) > 0) {
    $row = @mysqli_fetch_array($query_result);
    $result = array(
      'exists' => true,
      'id' => $row['id'],
      'date' => $row['override_date'],
      'day_name' => $row['day_name'],
      'in_time' => $row['in_time'],
      'out_time' => $row['out_time'],
      'description' => $row['description']
    );
  } else {
    $result = array('exists' => false);
  }
} catch (Exception $e) {
  $result = array('error' => $e->getMessage());
}

// Output ONLY JSON - identical to test_json.php
header('Content-Type: application/json');
echo json_encode($result);
exit;
?>
