<?PHP
/**
 * Biometric Attendance Processing Library
 * Handles biometric punch data processing for employee attendance
 *
 * CRITICAL MATCHING:
 * punchtimedetails.tktno (biometric ID) ↔ staff_profile_tb.staff_bio_id
 *
 * NOT staff_id - that's the employee code
 */

class BiometricAttendance {

    private $conn;
    private $debug_mode = false;
    private $errors = array();
    private $log_queries = false;

    public function __construct($mysqli_connection, $debug = false) {
        $this->conn = $mysqli_connection;
        $this->debug_mode = $debug;
    }

    public function enableQueryLogging($enable = true) {
        $this->log_queries = $enable;
    }

    public function getErrors() {
        return $this->errors;
    }

    /**
     * Validate and generate punch table name
     * Table names: punchtimedetails_YYYYQ where Q = ceil(month/4)
     * Examples: punchtimedetails_20261 (Q1), punchtimedetails_20263 (Q3)
     */
    public function getPunchTableName($date) {
        $this->errors = array();

        if (!$this->isValidDate($date)) {
            $this->errors[] = "Invalid date format: $date (expected YYYY-MM-DD)";
            return false;
        }

        $year = date('Y', strtotime($date));
        $month = date('m', strtotime($date));
        $quarter = ceil($month / 4);

        $tbl_name = 'punchtimedetails_' . $year . $quarter;

        if (!$this->tableExists($tbl_name)) {
            $this->errors[] = "Punch table does not exist: $tbl_name";
            return false;
        }

        return $tbl_name;
    }

    /**
     * Get all punch tables for a date range
     */
    public function getPunchTablesByDateRange($from_date, $to_date) {
        $this->errors = array();
        $tables = array();

        if (!$this->isValidDate($from_date) || !$this->isValidDate($to_date)) {
            $this->errors[] = "Invalid date range";
            return array();
        }

        $from_time = strtotime($from_date . ' 00:00:00');
        $to_time = strtotime($to_date . ' 23:59:59');

        $current_time = $from_time;
        while ($current_time <= $to_time) {
            $current_date = date('Y-m-d', $current_time);
            $tbl = $this->getPunchTableName($current_date);

            if ($tbl && !in_array($tbl, $tables)) {
                $tables[] = $tbl;
            }

            $current_time = strtotime(date('Y-m-d', $current_time) . ' +1 day');
        }

        return $tables;
    }

    /**
     * Get staff information by BIOMETRIC ID (staff_bio_id)
     * This is the correct matching field!
     */
    public function getStaffByBiometricId($biometric_id) {
        $this->errors = array();

        $biometric_id = trim($biometric_id);

        $stmt = $this->conn->prepare("
            SELECT
                id,
                staff_id,
                staff_bio_id,
                staff_old_id,
                staff_name,
                staff_initial,
                staff_title,
                job_category,
                unit_type,
                joined_date,
                releaving_date,
                del
            FROM staff_profile_tb
            WHERE del = 1
            AND staff_bio_id = ?
            LIMIT 1
        ");

        if (!$stmt) {
            $this->errors[] = "Prepare failed: " . $this->conn->error;
            return array();
        }

        $stmt->bind_param("s", $biometric_id);

        if (!$stmt->execute()) {
            $this->errors[] = "Execute failed: " . $stmt->error;
            $stmt->close();
            return array();
        }

        $result = $stmt->get_result();
        $staff = array();

        if ($result && $row = $result->fetch_assoc()) {
            $staff = $row;
        }

        $stmt->close();
        return $staff;
    }

    /**
     * Get punches for staff on specific date
     * Matches using staff_bio_id correctly
     */
    public function getPunchesForStaffOnDate($staff_id, $date) {
        $this->errors = array();
        $punches = array();

        if (!$this->isValidDate($date)) {
            $this->errors[] = "Invalid date: $date";
            return array();
        }

        $tbl_name = $this->getPunchTableName($date);
        if (!$tbl_name) {
            return array();
        }

        $staff_id = intval($staff_id);

        // Get staff's biometric ID
        $staff_bio_id = $this->getStaffBioId($staff_id);
        if (!$staff_bio_id) {
            $this->errors[] = "Staff biometric ID not found for staff ID: $staff_id";
            return array();
        }

        // CORRECT MATCHING: tktno = staff_bio_id
        $query = sprintf("
            SELECT
                id,
                tktno,
                p_date,
                in_out,
                flag,
                upload_dt,
                sno
            FROM %s
            WHERE tktno = '%s'
            AND DATE(p_date) = '%s'
            ORDER BY p_date ASC
        ", $tbl_name, $this->conn->real_escape_string($staff_bio_id), $date);

        if ($this->log_queries) {
            error_log("[BiometricAttendance] getPunchesForStaffOnDate: " . $query);
        }

        $result = $this->conn->query($query);

        if (!$result) {
            $this->errors[] = "Query failed: " . $this->conn->error;
            return array();
        }

        while ($row = $result->fetch_assoc()) {
            $punches[] = $row;
        }

        return $punches;
    }

    /**
     * Calculate daily attendance for an employee
     */
    public function calculateAttendance($staff_id, $date, $options = array()) {
        $this->errors = array();

        $staff_id = intval($staff_id);
        if ($staff_id <= 0) {
            $this->errors[] = "Invalid staff ID";
            return $this->getEmptyAttendance();
        }

        if (!$this->isValidDate($date)) {
            $this->errors[] = "Invalid date: $date";
            return $this->getEmptyAttendance();
        }

        // Get punches
        $punches = $this->getPunchesForStaffOnDate($staff_id, $date);

        $attendance = array(
            'staff_id' => $staff_id,
            'date' => $date,
            'punch_count' => count($punches),
            'punches' => $punches,
            'first_punch_time' => null,
            'last_punch_time' => null,
            'in_time' => null,
            'out_time' => null,
            'hours_worked' => 0,
            'status' => 'Absent',
            'in_out_status' => null,
            'duplicate_removed_count' => 0
        );

        if (count($punches) === 0) {
            return $attendance;
        }

        // Remove duplicates
        $filtered_punches = $this->removeDuplicatePunches($punches);
        $attendance['duplicate_removed_count'] = count($punches) - count($filtered_punches);
        $attendance['punches'] = $filtered_punches;
        $punches = $filtered_punches;

        if (count($punches) === 0) {
            return $attendance;
        }

        $attendance['first_punch_time'] = $punches[0]['p_date'];
        $attendance['last_punch_time'] = $punches[count($punches) - 1]['p_date'];

        // Determine IN and OUT times
        if (count($punches) >= 2) {
            $attendance['in_time'] = $punches[0]['p_date'];
            $attendance['out_time'] = $punches[count($punches) - 1]['p_date'];
            $attendance['in_out_status'] = 'Both IN & OUT';
        } else {
            $punch_hour = intval(date('H', strtotime($punches[0]['p_date'])));

            if ($punch_hour < 12) {
                $attendance['in_time'] = $punches[0]['p_date'];
                $attendance['in_out_status'] = 'IN only';
            } else {
                $attendance['out_time'] = $punches[0]['p_date'];
                $attendance['in_out_status'] = 'OUT only';
            }
        }

        // Calculate hours
        if ($attendance['in_time'] && $attendance['out_time']) {
            $in_time = strtotime($attendance['in_time']);
            $out_time = strtotime($attendance['out_time']);
            $seconds = $out_time - $in_time;
            $hours = $seconds / 3600;
            $attendance['hours_worked'] = round($hours, 2);
        }

        // Determine status
        if (count($punches) >= 2) {
            $attendance['status'] = 'Present';
        } else if (count($punches) === 1) {
            $attendance['status'] = 'Incomplete';
        }

        return $attendance;
    }

    /**
     * Get attendance report for date range
     */
    public function getAttendanceReport($from_date, $to_date, $filters = array()) {
        $this->errors = array();
        $report = array();

        if (!$this->isValidDate($from_date) || !$this->isValidDate($to_date)) {
            $this->errors[] = "Invalid date range";
            return array();
        }

        $staff_list = $this->getStaffList($filters);
        if (empty($staff_list)) {
            $this->errors[] = "No staff found matching criteria";
            return array();
        }

        $from_time = strtotime($from_date);
        $to_time = strtotime($to_date);
        $current_time = $from_time;

        while ($current_time <= $to_time) {
            $current_date = date('Y-m-d', $current_time);

            foreach ($staff_list as $staff) {
                $attendance = $this->calculateAttendance($staff['id'], $current_date);

                $attendance['staff_name'] = $staff['staff_name'];
                $attendance['staff_id'] = $staff['staff_id'];
                $attendance['staff_bio_id'] = $staff['staff_bio_id'];
                $attendance['unit_type'] = $staff['unit_type'];

                $report[] = $attendance;
            }

            $current_time = strtotime(date('Y-m-d', $current_time) . ' +1 day');
        }

        return $report;
    }

    /**
     * Diagnostic report: Find mapping issues
     * 1. Punches with no matching staff (orphan biometric IDs)
     * 2. Staff with no punches
     * 3. Staff without biometric ID configured
     */
    public function getDiagnosticReport() {
        $this->errors = array();

        $report = array(
            'timestamp' => date('Y-m-d H:i:s'),
            'staff_total' => 0,
            'staff_with_biometric_id' => 0,
            'staff_without_biometric_id' => 0,
            'punches_without_matching_staff' => 0,
            'staff_without_punches' => 0,
            'duplicate_punches_today' => 0,
            'orphan_biometric_ids' => array(),
            'staff_without_punches_list' => array(),
            'recent_punches_sample' => array(),
            'biometric_id_distribution' => array()
        );

        // Count staff
        $result = $this->conn->query("SELECT COUNT(*) as cnt FROM staff_profile_tb WHERE del=1");
        if ($result) {
            $row = $result->fetch_assoc();
            $report['staff_total'] = intval($row['cnt']);
        }

        // Staff with biometric ID
        $result = $this->conn->query("
            SELECT COUNT(*) as cnt
            FROM staff_profile_tb
            WHERE del=1 AND staff_bio_id IS NOT NULL AND staff_bio_id != ''
        ");
        if ($result) {
            $row = $result->fetch_assoc();
            $report['staff_with_biometric_id'] = intval($row['cnt']);
        }

        $report['staff_without_biometric_id'] = $report['staff_total'] - $report['staff_with_biometric_id'];

        // Get latest punch tables
        $tables = $this->getPunchTablesByDateRange(
            date('Y-m-01', strtotime('-2 months')),
            date('Y-m-d')
        );

        // Find orphan biometric IDs
        foreach ($tables as $tbl) {
            $result = $this->conn->query("
                SELECT DISTINCT p.tktno, COUNT(*) as cnt
                FROM $tbl p
                WHERE NOT EXISTS (
                    SELECT 1 FROM staff_profile_tb s
                    WHERE s.del=1 AND s.staff_bio_id = p.tktno
                )
                GROUP BY p.tktno
                LIMIT 50
            ");

            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $report['orphan_biometric_ids'][] = array(
                        'tktno' => $row['tktno'],
                        'punch_count' => $row['cnt'],
                        'table' => $tbl
                    );
                }
            }
        }

        $report['punches_without_matching_staff'] = count($report['orphan_biometric_ids']);

        // Find staff without recent punches
        $recent_date = date('Y-m-d', strtotime('-30 days'));
        $result = $this->conn->query("
            SELECT s.id, s.staff_id, s.staff_name, s.staff_bio_id
            FROM staff_profile_tb s
            WHERE s.del=1
            AND s.staff_bio_id IS NOT NULL
            AND s.staff_bio_id != ''
            AND NOT EXISTS (
                SELECT 1 FROM punchtimedetails_20263 p
                WHERE p.tktno = s.staff_bio_id
                AND DATE(p.p_date) >= '$recent_date'
            )
            LIMIT 50
        ");

        if ($result) {
            $count = 0;
            while ($row = $result->fetch_assoc()) {
                $report['staff_without_punches_list'][] = $row;
                $count++;
            }
            $report['staff_without_punches'] = $count;
        }

        // Sample of recent punches
        $latest_table = end($tables);
        if ($latest_table) {
            $result = $this->conn->query("
                SELECT tktno, p_date, flag, in_out
                FROM $latest_table
                ORDER BY p_date DESC
                LIMIT 20
            ");

            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $report['recent_punches_sample'][] = $row;
                }
            }
        }

        return $report;
    }

    /**
     * Find biometric ID by staff ID or name for mapping verification
     */
    public function findStaffBiometricMapping($search_term) {
        $this->errors = array();
        $results = array();

        $search_term = trim($search_term);
        if (strlen($search_term) < 2) {
            $this->errors[] = "Search term too short (minimum 2 characters)";
            return array();
        }

        $search = $this->conn->real_escape_string($search_term);

        $query = "
            SELECT
                id,
                staff_id,
                staff_bio_id,
                staff_name,
                unit_type,
                releaving_date
            FROM staff_profile_tb
            WHERE del = 1
            AND (
                staff_id LIKE '%$search%'
                OR staff_name LIKE '%$search%'
                OR staff_bio_id LIKE '%$search%'
            )
            ORDER BY staff_name ASC
            LIMIT 50
        ";

        if ($this->log_queries) {
            error_log("[BiometricAttendance] findStaffBiometricMapping: " . $query);
        }

        $result = $this->conn->query($query);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }

        return $results;
    }

    // ============ PRIVATE HELPER FUNCTIONS ============

    private function isValidDate($date) {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    private function tableExists($tbl_name) {
        // Validate format: punchtimedetails_YYYYQ (5 digits at end)
        if (!preg_match('/^punchtimedetails_\d{5}$/', $tbl_name)) {
            return false;
        }

        $result = $this->conn->query("SHOW TABLES LIKE '$tbl_name'");
        return $result && $result->num_rows > 0;
    }

    private function getEmptyAttendance() {
        return array(
            'staff_id' => null,
            'date' => null,
            'punch_count' => 0,
            'punches' => array(),
            'first_punch_time' => null,
            'last_punch_time' => null,
            'in_time' => null,
            'out_time' => null,
            'hours_worked' => 0,
            'status' => 'No Data',
            'in_out_status' => null,
            'duplicate_removed_count' => 0
        );
    }

    private function getStaffBioId($staff_id) {
        $stmt = $this->conn->prepare("
            SELECT staff_bio_id FROM staff_profile_tb
            WHERE id = ? AND del = 1 LIMIT 1
        ");

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $staff_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $bio_id = $row['staff_bio_id'];
            $stmt->close();
            return $bio_id;
        }

        $stmt->close();
        return null;
    }

    private function removeDuplicatePunches($punches) {
        if (count($punches) <= 1) {
            return $punches;
        }

        $filtered = array();
        $last_minute = null;

        foreach ($punches as $punch) {
            $punch_minute = date('Y-m-d H:i', strtotime($punch['p_date']));

            if ($punch_minute !== $last_minute) {
                $filtered[] = $punch;
                $last_minute = $punch_minute;
            }
        }

        return $filtered;
    }

    private function getStaffList($filters = array()) {
        $where = "WHERE del = 1 AND staff_bio_id IS NOT NULL AND staff_bio_id != ''";

        if (isset($filters['staff_id']) && $filters['staff_id']) {
            $staff_id = intval($filters['staff_id']);
            $where .= " AND id = $staff_id";
        }

        if (isset($filters['biometric_id']) && $filters['biometric_id']) {
            $bio_id = $this->conn->real_escape_string($filters['biometric_id']);
            $where .= " AND staff_bio_id = '$bio_id'";
        }

        if (isset($filters['unit_type']) && $filters['unit_type']) {
            $unit = $this->conn->real_escape_string($filters['unit_type']);
            $where .= " AND unit_type = '$unit'";
        }

        $query = "
            SELECT id, staff_id, staff_name, staff_bio_id, unit_type, job_category
            FROM staff_profile_tb
            $where
            ORDER BY staff_name ASC
        ";

        $result = $this->conn->query($query);
        $staff = array();

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $staff[] = $row;
            }
        }

        return $staff;
    }
}

?>
