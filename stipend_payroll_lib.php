<?PHP
/*
 * Stipend payroll generation (stipend_generate_payroll.php -> stipend_generate_payroll_more.php): request checks of the page's form and of the endpoint,
 * completed-period checks, the two writes and the audit entries of refused requests. Every request value is bound as a statement parameter, never put into
 * the SQL text.
 *
 * Completed stipend periods. stipend_payroll_log keeps one row per payroll month and payroll type; payroll_complete=1 marks a row completed. Two existing rules
 * read it, and generation honours both:
 *   - the whole month: a 'Salary' row with payroll_complete=1 (stipend_generate_payroll.php does not offer that month for generation);
 *   - one category: a category row (ug_<year>_<academic year> / pg_<year>_<academic year>, the values of the page's Category list) with payroll_complete=1
 *     (stipend_salary_statement.php then shows the stored stipend_payroll_tb figures of its students and no longer re-stamps that row).
 * A month whose state cannot be read, or a completed row of an unknown type, counts as completed: nothing is written.
 */

if (!function_exists('cis_stipend_categories')) {

/* the trimmed, non-empty values of a comma-separated Category list (s_cate) */
function cis_stipend_categories($s_cate)
{
    $out = array();
    foreach (explode(',', (string)$s_cate) as $c) {
        $c = trim($c);
        if ($c !== '') $out[] = $c;
    }
    return $out;
}

/* a Category value as stipend_generate_payroll.php builds it: course (ug/pg) _ year of study _ academic year (basic_setup_tb, e.g. 2026-2027) */
function cis_stipend_category_valid($c)
{
    return is_string($c) && preg_match('/^(ug|pg)_[0-9]{1,2}_[0-9]{4}(-[0-9]{2,4})?$/', $c) === 1;
}

/* the first invalid parameter of a generation request, '' when all are valid. flag 1 = one student's month, flag 2 = stamp the generation of the listed
   categories. The values are the ones stipend_generate_payroll.php sends: pmonth = the first day of the month, tmonth = the last day of the same month (both as
   timestamps of 00:00 in the application time zone), s_staff = a register number (numeric, as before), ac_year = an academic year */
function cis_stipend_invalid_param($flag, $req)
{
    foreach (array('pmonth', 's_staff', 'tmonth', 'ac_year', 's_cate') as $k) {
        if (isset($req[$k]) && !is_string($req[$k])) return $k;
    }
    $pmonth = (string)($req['pmonth'] ?? '');
    if (!ctype_digit($pmonth) || date('j', (int)$pmonth) !== '1') return 'pmonth';
    if ($flag == 1) {
        $s = (string)($req['s_staff'] ?? '');
        if ($s === '' || !is_numeric($s)) return 's_staff';
        $t = (string)($req['tmonth'] ?? '');
        if (!ctype_digit($t) || date('Y-m-d', (int)$t) !== date('Y-m-t', (int)$pmonth)) return 'tmonth';
        if (!preg_match('/^[0-9]{4}(-[0-9]{2,4})?$/', (string)($req['ac_year'] ?? ''))) return 'ac_year';
        return '';
    }
    $list = cis_stipend_categories($req['s_cate'] ?? '');
    if (!$list) return 's_cate';
    foreach ($list as $c) {
        if (!cis_stipend_category_valid($c)) return 's_cate';
    }
    return '';
}

/* a request value as it may appear in an audit entry: at most 60 characters, anything but letters, digits and _-,.:/ replaced by '?' */
function cis_stipend_log_value($v)
{
    return is_string($v) ? preg_replace('#[^0-9A-Za-z_\-,.:/ ]#', '?', substr($v, 0, 60)) : gettype($v);
}

/* true when $type is one of $types (compared like the database does: case-insensitive, trailing spaces ignored) */
function cis_stipend_type_in($type, $types)
{
    foreach ($types as $t) {
        if (strcasecmp(rtrim($t), rtrim($type)) === 0) return true;
    }
    return false;
}

/* completed state of one stipend payroll month ('Y-m-d', the first day): array('error' => true) when it cannot be read, otherwise
   array('error' => false, 'month' => the whole month is completed, 'types' => the completed category types) */
function cis_stipend_month_state($db, $month_ref)
{
    try {
        $st = mysqli_prepare($db, "SELECT payroll_type FROM stipend_payroll_log WHERE del=1 AND payroll_month=? AND payroll_complete=1");
        if (!$st || !mysqli_stmt_bind_param($st, 's', $month_ref) || !mysqli_stmt_execute($st) || !($res = mysqli_stmt_get_result($st))) return array('error' => true);
        $out = array('error' => false, 'month' => false, 'types' => array());
        while (($r = mysqli_fetch_row($res)) != false) {
            if (strcasecmp(rtrim((string)$r[0]), 'Salary') === 0) $out['month'] = true;
            else $out['types'][] = (string)$r[0];
        }
        return $out;
    } catch (Throwable $e) {
        return array('error' => true);
    }
}

/* whether a student (register number) belongs to one of the completed category types - the test stipend_salary_statement.php uses to list a category:
   course (U.G / P.G), year of study and academic year in student_academic_tb. true / false, or null when that cannot be decided (a completed type of another
   form, or a query problem) */
function cis_stipend_student_completed($db, $register_no, $types)
{
    try {
        foreach ($types as $t) {
            if (!preg_match('/^(ug|pg)_([0-9]{1,2})_(.+)$/i', rtrim($t), $m)) return null;
            $course = strtolower($m[1]) === 'ug' ? 'U.G' : 'P.G';
            $register_no = (string)$register_no;
            $st = mysqli_prepare($db, "SELECT COUNT(*) FROM student_academic_tb AS A INNER JOIN basic_setup_course_tb AS C ON C.id=A.course_id WHERE A.del=1 AND C.del=1 AND C.course_name=? AND A.current_year=? AND A.academic_year=? AND A.register_no=?");
            if (!$st || !mysqli_stmt_bind_param($st, 'ssss', $course, $m[2], $m[3], $register_no) || !mysqli_stmt_execute($st) || !($res = mysqli_stmt_get_result($st))) return null;
            $n = mysqli_fetch_row($res);
            if (!$n) return null;
            if ((int)$n[0] > 0) return true;
        }
        return false;
    } catch (Throwable $e) {
        return null;
    }
}

/* flag 1: stores one student's month in stipend_payroll_tb - an insert, or an update of the existing live row - with the same columns and values as before
   (bound as text, as the quoted literals were). $v: total_days, working_days, a_present, a_late, a_permission, a_leave, a_absent, p_from_date, p_to_date,
   att_statement (the JSON itself, not escaped) */
function cis_stipend_payroll_save($db, $student_pk, $month_ref, $v, $user, $dt, $ip)
{
    $student_pk = (string)$student_pk;
    $st = mysqli_prepare($db, "SELECT id FROM stipend_payroll_tb WHERE del=1 AND staff_id=? AND payroll_month=?");
    mysqli_stmt_bind_param($st, 'ss', $student_pk, $month_ref);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_row(mysqli_stmt_get_result($st));
    $id = $row ? (string)$row[0] : '';
    $vals = array((string)$v['total_days'], (string)$v['total_days'], (string)$v['working_days'], (string)$v['a_present'], (string)$v['a_late'], (string)$v['a_permission'],
        (string)$v['a_leave'], (string)$v['a_absent'], (string)$v['a_absent'], (string)$v['p_from_date'], (string)$v['p_to_date'], (string)$v['att_statement'], (string)$dt, (string)$ip, (string)$user);
    if ($id === '') {
        $params = array_merge(array($student_pk, $month_ref), $vals);
        $st = mysqli_prepare($db, "INSERT INTO stipend_payroll_tb(staff_id, payroll_month, total_days, scheduled_days, working_days, a_present, a_late, a_permission, a_leave, a_absent, a_llp, p_from_date, p_to_date, att_statement, created_dt, created_ip, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    } else {
        $params = array_merge($vals, array($id));
        $st = mysqli_prepare($db, "UPDATE stipend_payroll_tb SET total_days=?, scheduled_days=?, working_days=?, a_present=?, a_late=?, a_permission=?, a_leave=?, a_absent=?, a_llp=?, p_from_date=?, p_to_date=?, att_statement=?, updated_dt=?, updated_ip=?, updated_by=? WHERE id=?");
    }
    mysqli_stmt_bind_param($st, str_repeat('s', count($params)), ...$params);
    return mysqli_stmt_execute($st);
}

/* flag 2: stamps the generation of one category on stipend_payroll_log - an insert, or an update of the existing live row - as before; a completed row is
   never re-stamped (as in stipend_salary_statement.php) */
function cis_stipend_log_stamp($db, $type, $month_ref, $user, $dt, $ip)
{
    $type = (string)$type; $user = (string)$user; $dt = (string)$dt; $ip = (string)$ip;
    $st = mysqli_prepare($db, "SELECT id FROM stipend_payroll_log WHERE del=1 AND payroll_month=? AND payroll_type=?");
    mysqli_stmt_bind_param($st, 'ss', $month_ref, $type);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_row(mysqli_stmt_get_result($st));
    if (!$row) {
        $st = mysqli_prepare($db, "INSERT INTO stipend_payroll_log(payroll_type, payroll_month, generated_by, generated_on, generated_ip, updated_dt, updated_ip, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($st, 'ssssssss', $type, $month_ref, $user, $dt, $ip, $dt, $ip, $user);
    } else {
        $id = (string)$row[0];
        $st = mysqli_prepare($db, "UPDATE stipend_payroll_log SET generated_by=?, generated_on=?, generated_ip=?, updated_dt=?, updated_ip=?, updated_by=? WHERE id=? AND payroll_complete<>1");
        mysqli_stmt_bind_param($st, 'sssssss', $user, $dt, $ip, $dt, $ip, $user, $id);
    }
    return mysqli_stmt_execute($st);
}

/* audit entry of a refused request in the admin log (log_tb). $ctx = array(date time, ip, user agent, user name) as set by widget.php; $page / $operation:
   the refusing file and what was refused (the generation endpoint by default) */
function cis_stipend_log_blocked($status, $detail, $ctx, $page = 'stipend_generate_payroll_more.php', $operation = 'Generate')
{
    // as text: widget.php leaves the ip unset for most addresses (null), which insert_log() would pass to addslashes()
    if (function_exists('insert_log')) insert_log(array($page, $operation, $status, substr($detail, 0, 250), (string)$ctx[0], (string)$ctx[1], (string)$ctx[2], (string)$ctx[3]));
}

/* the Category values stipend_generate_payroll.php offers: CRRI (ug_5_) with the UG academic year and the three PG years (pg_1_ .. pg_3_) with the PG academic
   year, both from the first live basic_setup_tb row - the page's own query, which also builds the list it shows. Empty when that cannot be read */
function cis_stipend_page_categories($db)
{
    try {
        $r = mysqli_query($db, 'SELECT * FROM basic_setup_tb WHERE del=1 AND del=1');
        $row = $r ? mysqli_fetch_array($r) : null;
    } catch (Throwable $e) {
        $row = null;
    }
    if (!$row) return array();
    return array('ug_5_' . $row['ug_academic_year'], 'pg_1_' . $row['pg_academic_year'], 'pg_2_' . $row['pg_academic_year'], 'pg_3_' . $row['pg_academic_year']);
}

/* the first invalid field of a stipend_generate_payroll.php form post, '' when all are valid: search_category = values of the page's Category list ($categories),
   payroll_month = a month the page offers ('mm-yyyy', from $first_month to $last_month, both 'Y-m-01'), g_staff_list = comma-separated register numbers
   (letters and digits - the form of every register number in the database copies - at most the 70 characters of the column) */
function cis_stipend_page_invalid_param($post, $categories, $first_month, $last_month)
{
    foreach (array('payroll_month', 'g_staff_list', 'Submit') as $k) {
        if (isset($post[$k]) && !is_string($post[$k])) return $k;
    }
    if (isset($post['search_category'])) {
        if (!is_array($post['search_category'])) return 'search_category';
        foreach ($post['search_category'] as $c) {
            if (!is_string($c) || !in_array($c, $categories, true)) return 'search_category';
        }
    }
    $m = (string)($post['payroll_month'] ?? '');
    if ($m !== '') {
        if (!preg_match('/^(0[1-9]|1[0-2])-([0-9]{4})$/', $m, $x)) return 'payroll_month';
        $ref = $x[2] . '-' . $x[1] . '-01';
        if ($ref < $first_month || $ref > $last_month) return 'payroll_month';
    }
    foreach (explode(',', (string)($post['g_staff_list'] ?? '')) as $r) {
        $r = trim($r);
        if ($r !== '' && !preg_match('/^[0-9A-Za-z]{1,70}$/', $r)) return 'g_staff_list';
    }
    return '';
}

/* refuses a generation request: audit entry, then the JSON answer the page reads (flag 1: a row for the progress table; otherwise 0) and the reason code; stops */
function cis_stipend_refuse($flag, $code, $msg, $status, $detail, $ctx)
{
    cis_stipend_log_blocked($status, $detail, $ctx);
    echo json_encode(array(($flag == 1) ? '<tr><td colspan="12" class="text-danger">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</td></tr>' : 0, $code));
    exit;
}

}
