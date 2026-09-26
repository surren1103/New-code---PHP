<?PHP

function get_special_day_override($override_date) {
  if(!isset($GLOBALS["__CIS_MYSQLI"]) || !$GLOBALS["__CIS_MYSQLI"]) {
    return null;
  }
  $sql="SELECT * FROM staff_special_day_override WHERE override_date='$override_date'";
  $result=@mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  if(!$result) {
    return null;
  }
  if(@mysqli_num_rows($result) > 0) {
    return @mysqli_fetch_array($result);
  }
  return null;
}

function get_staff_time_for_date($staff_id, $override_date) {
  $override = get_special_day_override($override_date);
  if($override) {
    return array(
      'in_time' => $override['in_time'],
      'out_time' => $override['out_time'],
      'is_override' => true,
      'day_name' => $override['day_name']
    );
  }

  if(!isset($GLOBALS["__CIS_MYSQLI"]) || !$GLOBALS["__CIS_MYSQLI"]) {
    return null;
  }

  $dayName = date('l', strtotime($override_date));
  $sql="SELECT in_time, out_time, days FROM staff_att_time
        WHERE staff_id='$staff_id' AND del=1
        AND from_date <= '$override_date'
        AND (to_date >= '$override_date' OR to_date='0000-00-00')
        ORDER BY id DESC LIMIT 1";

  $result=@mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  if(!$result || @mysqli_num_rows($result) == 0) {
    return null;
  }
  $row=@mysqli_fetch_array($result);
  $days = $row['days'];
  if(strpos($days, $dayName) !== false) {
    return array(
      'in_time' => $row['in_time'],
      'out_time' => $row['out_time'],
      'is_override' => false,
      'day_name' => $dayName
    );
  }

  return null;
}

function get_all_active_staff() {
  if(!isset($GLOBALS["__CIS_MYSQLI"]) || !$GLOBALS["__CIS_MYSQLI"]) {
    return null;
  }
  $sql="SELECT id, staff_id, staff_name, staff_initial, staff_title FROM staff_profile_tb
        WHERE del=1 AND (releaving_date='0000-00-00' OR releaving_date>DATE(NOW()))
        ORDER BY staff_name ASC";
  $result=@mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  return $result;
}

function get_override_by_id($id) {
  if(!isset($GLOBALS["__CIS_MYSQLI"]) || !$GLOBALS["__CIS_MYSQLI"]) {
    return null;
  }
  $sql="SELECT * FROM staff_special_day_override WHERE id='$id'";
  $result=@mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  if(!$result || @mysqli_num_rows($result) == 0) {
    return null;
  }
  return @mysqli_fetch_array($result);
}

function check_override_exists($override_date) {
  if(!isset($GLOBALS["__CIS_MYSQLI"]) || !$GLOBALS["__CIS_MYSQLI"]) {
    return false;
  }
  $sql="SELECT id FROM staff_special_day_override WHERE override_date='$override_date'";
  $result=@mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  if(!$result) {
    return false;
  }
  return @mysqli_num_rows($result) > 0;
}

function get_override_for_date_range($from_date, $to_date) {
  if(!isset($GLOBALS["__CIS_MYSQLI"]) || !$GLOBALS["__CIS_MYSQLI"]) {
    return array();
  }
  $sql="SELECT * FROM staff_special_day_override
        WHERE override_date BETWEEN '$from_date' AND '$to_date'
        ORDER BY override_date ASC";
  $result=@mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql);
  $overrides = array();
  if(!$result) {
    return $overrides;
  }
  while($row=@mysqli_fetch_array($result)) {
    $overrides[$row['override_date']] = $row;
  }
  return $overrides;
}

?>
