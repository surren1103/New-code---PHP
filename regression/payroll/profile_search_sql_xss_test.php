<?PHP
/*
 * Regression test: request-derived SQL and output encoding in the profile AJAX endpoints (security batch 3).
 *   searchByStaffId()  staff_profile_edit_more.php, staff_careers_profile_edit_more.php   flag 1 name LIKE, flag 2 staff_id list, flag 3 job_category LIKE
 *   searchByRollNo()   student_profile_edit_more.php, student_profile_temp_edit_more.php, alumni_profile_edit_more.php
 *                      flag 1 register-number list, flag 2 course___year, (alumni) flag 6 name LIKE; alumni flag 4 course list (a_year, course_name)
 *   staff_profile_export_more.php  list_text field labels printed in the report header cells
 * Bug covered: search values were concatenated into quoted SQL literals (staff: addslashes(), student/alumni: no escaping at all), so a quote in the search
 * text broke or changed the query; list_text was printed into <th> cells unescaped, so markup in it was rendered / executed.
 * Expected now: bound parameters - ordinary values give the same result as the committed endpoint and the database; quotes and other characters are matched
 * as text and cannot change the query; list_text is HTML-escaped and shown as text.
 * Synthetic search values only, apart from the fixtures' own values that are used inside requests and never printed. DISPOSABLE database only (name must end
 * in _test); nothing is written except the audit rows of the export, which are removed.   php regression/payroll/profile_search_sql_xss_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$G = array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");
register_shutdown_function(function () { q("DELETE FROM log_tb WHERE id>" . (int)$GLOBALS['maxLog'] . " AND log_username LIKE 'auth-test-%'"); });

function cnt($sql, $params = array()) { global $db; $r = mysqli_execute_query($db, $sql, $params); $x = $r ? mysqli_fetch_row($r) : null; return $x ? (int)$x[0] : -1; }
function run_ep($ep, $get) { global $G; return app_run($ep, array('session' => $G, 'get' => $get)); }
/* result buttons rendered by the search functions; when a result is found the student/alumni search first renders the selected record, which in this
   disposable database can stop on a missing table (student_certificate / student_profile_temp_tb) - counted as "found" */
function buttons($out) { return preg_match_all('/ id="st_[^"]*" class="btn_result"/', $out); }
function missing_table($out) { return (bool)preg_match("/Table '[^']+' doesn't exist/", $out); }
function found($out) { return buttons($out) > 0 || missing_table($out); }
function sql_syntax($out) { return stripos($out, 'error in your SQL syntax') !== false || stripos($out, 'Unknown column') !== false; }
function fatal_other($out) { return stripos($out, 'Fatal error') !== false && !missing_table($out); }
$norm = function ($o) {
    $o = preg_replace('/name="form_reset" value="[0-9]*"/', 'name="form_reset" value="*"', str_replace(array("\r", 'zz_tmp_xss_head_'), '', $o));
    return preg_replace(array('/(\.php)([:(])\d+/', '/on line (<b>)?\d+/', '/mysqli_(prepare|query|stmt_execute)\(\)/'), array('$1$2N', 'on line N', 'mysqli_X()'), $o);
};
$heads = array();
register_shutdown_function(function () use (&$heads, $root) { foreach ($heads as $h) @unlink("$root/$h"); });
function head_of($ep) { global $root, $heads; $h = 'zz_tmp_xss_head_' . $ep; if (!in_array($h, $heads)) { $heads[] = $h; file_put_contents("$root/$h", shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:' . $ep)); } return $h; }

$emp = rowsOf("SELECT id, staff_id, staff_name, job_category FROM staff_profile_tb WHERE del=1 AND staff_name!='' AND staff_id!='' ORDER BY id LIMIT 2");
$stu = rowsOf("SELECT id, register_no, course_id, academic_year FROM student_profile_tb WHERE del=1 AND register_no!='' AND course_id!='' ORDER BY id LIMIT 2");
$alu = rowsOf("SELECT id, alumni_regno, alumni_name FROM alumni_tb WHERE del=1 AND alumni_regno!='' AND alumni_name!='' ORDER BY id LIMIT 1")[0] ?? null;
$crs = rowsOf("SELECT course_name, year_of_start FROM basic_setup_course_tb WHERE del=1 AND course_name!='' ORDER BY id LIMIT 1")[0] ?? null;
t('fixture: two staff, two students, an alumni record and a course exist', count($emp) === 2 && count($stu) === 2 && $alu && $crs);
if (count($emp) < 2 || count($stu) < 2 || !$alu || !$crs) { echo "\n$pass passed, $fail failed\n"; exit(1); }
/* quote / metacharacter inputs (synthetic); each is a plain search value and must only ever be matched as text */
$quoted = array('double quote' => 'zz"q', 'single quote' => "zz'q", 'quote then OR-clause' => 'zz" OR "1"="1', 'single quote then OR-clause' => "zz' OR '1'='1",
                'backslash' => 'zz\\', 'semicolon and comment' => 'zz"; -- x');

/* ---------------- searchByStaffId ---------------- */
foreach (array('staff_profile_edit_more.php', 'staff_careers_profile_edit_more.php') as $EP) {
    $H = head_of($EP);
    $prefix = substr(trim($emp[0]['staff_name']), 0, 3);
    $valid = array(
        'flag 1 name fragment'          => array(array('flag' => '1', 'search_str' => $prefix), cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND staff_name LIKE ?", array("%$prefix%"))),
        'flag 2 one staff id'           => array(array('flag' => '2', 'search_str' => $emp[0]['staff_id']), cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND staff_id=?", array($emp[0]['staff_id']))),
        'flag 2 two ids, spaces, empty' => array(array('flag' => '2', 'search_str' => ' ' . $emp[0]['staff_id'] . ' ,, ' . $emp[1]['staff_id'] . ' ,'), cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND staff_id IN (?,?)", array($emp[0]['staff_id'], $emp[1]['staff_id']))),
        'flag 3 category'               => array(array('flag' => '3', 'search_str' => $emp[0]['job_category']), cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND job_category LIKE ?", array('%' . $emp[0]['job_category'] . '%'))),
        'flag 1 apostrophe (names like O\'x)' => array(array('flag' => '1', 'search_str' => "'"), cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND staff_name LIKE ?", array("%'%"))),
        'flag 1 harmless characters . - space' => array(array('flag' => '1', 'search_str' => '. -'), cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND staff_name LIKE ?", array('%. -%'))),
        'flag 1 empty string'           => array(array('flag' => '1', 'search_str' => ''), 0),
    );
    foreach ($valid as $label => $c) {
        list($get, $expect) = $c;
        $out = run_ep($EP, $get); $ref = run_ep($H, $get);
        t("$EP [$label]: " . $expect . " expected result(s) rendered, no SQL error", buttons($out) === $expect && !fatal_other($out) && !sql_syntax($out), array('buttons' => buttons($out)));
        // staff_careers_profile_edit_more.php: the committed code stops with the staff_award() TypeError whenever a result is found (fixed in batch 8),
        // so there is no committed output to compare with for those cases - the result count above is checked against the database instead
        if ($EP === 'staff_careers_profile_edit_more.php' && strpos($ref, 'staff_award()') !== false && strpos($ref, 'TypeError') !== false)
            echo "INFO $EP [$label]: committed endpoint stops with the staff_award() TypeError (fixed in batch 8) - compared with the database only\n";
        else t("$EP [$label]: same output as the committed endpoint (addslashes semantics preserved)", $norm($out) === $norm($ref), array(strlen($out), strlen($ref)));
    }
    foreach ($quoted as $label => $v) foreach (array('1', '2', '3') as $flag) {
        $out = run_ep($EP, array('flag' => $flag, 'search_str' => $v));
        $col = $flag === '2' ? 'staff_id=?' : ($flag === '1' ? 'staff_name LIKE ?' : 'job_category LIKE ?');
        $expect = cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND $col", array($flag === '2' ? $v : "%$v%"));
        t("$EP flag $flag [$label]: matched as text only ($expect), no SQL error", buttons($out) === $expect && !sql_syntax($out) && !fatal_other($out), array('buttons' => buttons($out)));
    }
}

/* ---------------- searchByRollNo ---------------- */
$roll = array(
    'student_profile_edit_more.php'      => array('table' => 'student_profile_tb', 'col' => 'register_no', 'nameFlag' => null),
    'student_profile_temp_edit_more.php' => array('table' => null, 'col' => 'register_no', 'nameFlag' => null),   // student_profile_temp_tb is missing here
    'alumni_profile_edit_more.php'       => array('table' => 'alumni_tb', 'col' => 'alumni_regno', 'nameFlag' => '6'),
);
foreach ($roll as $EP => $cfg) {
    $H = head_of($EP);
    $r1 = $EP === 'alumni_profile_edit_more.php' ? $alu['alumni_regno'] : $stu[0]['register_no'];
    $r2 = $EP === 'alumni_profile_edit_more.php' ? $alu['alumni_regno'] : $stu[1]['register_no'];
    $cases = array(
        'flag 1 one register number'            => array('flag' => '1', 'search_str' => $r1),
        'flag 1 two numbers, spaces, empty item' => array('flag' => '1', 'search_str' => " $r1 ,, $r2 ,"),
        'flag 1 empty string'                    => array('flag' => '1', 'search_str' => ''),
        'flag 2 course___year'                   => array('flag' => '2', 'search_str' => $stu[0]['course_id'] . '___' . $stu[0]['academic_year']),
        'flag 2 course without year'             => array('flag' => '2', 'search_str' => (string)$stu[0]['course_id']),
    );
    if ($cfg['nameFlag']) $cases['flag 6 name fragment'] = array('flag' => '6', 'search_str' => substr(trim($alu['alumni_name']), 0, 3));
    foreach ($cases as $label => $get) {
        $out = run_ep($EP, $get); $ref = run_ep($H, $get);
        t("$EP [$label]: same output as the committed endpoint, no SQL syntax error", $norm($out) === $norm($ref) && !sql_syntax($out) && !fatal_other($out), array(strlen($out), strlen($ref)));
    }
    if ($cfg['table']) {
        $exp1 = cnt("SELECT COUNT(*) FROM {$cfg['table']} WHERE del=1 AND {$cfg['col']}=?", array($r1));
        t("$EP flag 1 one register number: found exactly as in the database", found(run_ep($EP, array('flag' => '1', 'search_str' => $r1))) === ($exp1 > 0), array('db' => $exp1));
    }
    foreach ($quoted as $label => $v) foreach (array_filter(array('1', '2', $cfg['nameFlag'])) as $flag) {
        $sv = $flag === '2' ? $v . '___' . $v : $v;
        $out = run_ep($EP, array('flag' => $flag, 'search_str' => $sv));
        if ($cfg['table'] === null) { t("$EP flag $flag [$label]: no SQL syntax error (table missing here)", !sql_syntax($out) && !fatal_other($out)); continue; }
        if ($flag === '1') $e = cnt("SELECT COUNT(*) FROM {$cfg['table']} WHERE del=1 AND {$cfg['col']}=?", array($v));
        else if ($flag === '2') $e = cnt("SELECT COUNT(*) FROM student_profile_tb WHERE del=1 AND course_id=? AND academic_year=?", array($v, $v));
        else $e = cnt("SELECT COUNT(*) FROM alumni_tb WHERE del=1 AND alumni_name LIKE ?", array("%$v%"));
        t("$EP flag $flag [$label]: matched as text only (" . ($e > 0 ? 'found' : 'nothing found') . "), no SQL error", found($out) === ($e > 0) && !sql_syntax($out) && !fatal_other($out), array('buttons' => buttons($out), 'db' => $e));
    }
}
/* alumni flag 4: course list for a year and degree name */
$H = head_of('alumni_profile_edit_more.php');
$y = (int)$crs['year_of_start'] + 1;
$get = array('flag' => '4', 'a_year' => $y . '-' . ($y + 1), 'course_name' => $crs['course_name']);
$out = run_ep('alumni_profile_edit_more.php', $get);
$e = cnt("SELECT COUNT(*) FROM basic_setup_course_tb WHERE year_of_start<=? AND course_name=? AND del=1", array((string)$y, $crs['course_name']));
t("alumni_profile_edit_more.php flag 4 course list: $e option(s) as in the database, same output as the committed endpoint",
  preg_match_all('/<option value="\d+"/', $out) === $e && $norm($out) === $norm(run_ep($H, $get)), array('options' => preg_match_all('/<option value="\d+"/', $out)));
foreach ($quoted as $label => $v) {
    $out = run_ep('alumni_profile_edit_more.php', array('flag' => '4', 'a_year' => $v, 'course_name' => $v));
    $e = cnt("SELECT COUNT(*) FROM basic_setup_course_tb WHERE year_of_start<=? AND course_name=? AND del=1", array($v, $v));
    t("alumni_profile_edit_more.php flag 4 [$label]: matched as text only ($e), no SQL error", preg_match_all('/<option value="\d+"/', $out) === $e && !sql_syntax($out) && !fatal_other($out));
}

/* ---------------- list_text output encoding (staff_profile_export_more.php) ---------------- */
$EP = 'staff_profile_export_more.php'; $H = head_of($EP);
$base = array('t' => 'ajax', 'flag' => '1', 'course_name' => (string)$emp[0]['job_category'], 'academic_year' => '', 'report_title' => 'auth test', 's_no' => '1', 'header' => '1', 'discontinued' => '');
$payload = '<script>alert(1)</script>';
$out = run_ep($EP, $base + array('list_text' => 'Department,<b>x</b>,' . $payload . ',a"b\'c&d,Designation,'));
t('list_text: a synthetic script payload is shown as text (escaped), not emitted as markup', strpos($out, $payload) === false && strpos($out, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false);
t('list_text: HTML tags and quotes are escaped (&lt;b&gt;, &quot;, &#039;, &amp;)', strpos($out, '<b>x</b>') === false && strpos($out, '&lt;b&gt;x&lt;/b&gt;') !== false && strpos($out, 'a&quot;b&#039;c&amp;d') !== false);
t('list_text: ordinary labels still appear unchanged and their columns are still filled', strpos($out, ">Department</th>") !== false && strpos($out, ">Designation</th>") !== false && !fatal_other($out));
/* the labels are still compared raw (no HTML escaping applied to values used in logic / SQL): same output as the committed endpoint for plain labels */
foreach (array('Department,Designation,Category,', 'Staff ID,Staff Name,Gender,') as $lt) {
    $o = run_ep($EP, $base + array('list_text' => $lt)); $r = run_ep($H, $base + array('list_text' => $lt));
    $rows = function ($x) use ($norm) { $x = $norm($x); preg_match_all('#<tr\b.*?</tr>#s', $x, $m); $r = array_map(function ($y) { return preg_replace("#^(<tr\b[^>]*>\s*)<td[^>]*>\s*\d+\s*</td>#", '$1', $y); }, $m[0]); sort($r); return preg_replace('#<tr\b.*?</tr>#s', '', $x) . implode("\n", $r); };
    t("list_text plain labels [" . substr_count($lt, ',') . " fields]: same report as the committed endpoint (row order ignored)", $rows($o) === $rows($r), array(strlen($o), strlen($r)));
}

/* ---------------- report_title output encoding (staff_profile_export_more.php, batch 4) ----------------
   output 1: header=1 -> <p class="label"> TITLE</p>;  output 2: header=0 -> Title row <strong>TITLE</strong> (shown only when the title is not empty) */
$plain = array('list_text' => 'Department,Designation,');
$title = function ($t, $header) use ($EP, $base, $plain) { return run_ep($EP, array_merge($base, $plain, array('report_title' => $t, 'header' => $header))); };
$at = function ($out, $header, $html) { return (string)$header === '1' ? strpos($out, '<p class="label"> ' . $html . '</p>') !== false : strpos($out, '<strong>' . $html . '</strong>') !== false; };
foreach (array('1' => 'output 1 (header=1, p.label)', '0' => 'output 2 (header=0, Title row)') as $h => $loc) {
    $o = $title('Staff Report 2026 - Dept. A (Regular)', $h);
    t("report_title $loc: an ordinary title renders unchanged", $at($o, $h, 'Staff Report 2026 - Dept. A (Regular)') && !fatal_other($o));
    $o = $title('R&D <Unit> \'A\' "B"', $h);
    t("report_title $loc: & < > ' \" are escaped (&amp; &lt; &gt; &#039; &quot;)", $at($o, $h, 'R&amp;D &lt;Unit&gt; &#039;A&#039; &quot;B&quot;') && strpos($o, '<Unit>') === false);
    $o = $title('T ' . $payload, $h);
    t("report_title $loc: a synthetic script payload is shown as text, not emitted as markup", strpos($o, $payload) === false && $at($o, $h, 'T &lt;script&gt;alert(1)&lt;/script&gt;'));
    $o = $title("O\\'Neil", $h);
    t("report_title $loc: stripslashes() still applied before escaping (O\\'Neil -> O&#039;Neil)", $at($o, $h, 'O&#039;Neil'));
    $o = $title('Café – 2026', $h);
    t("report_title $loc: UTF-8 characters are kept", $at($o, $h, 'Café – 2026'));
}
$o = $title('', '0');
t('report_title empty (header=0): the Title row is still omitted', strpos($o, '> Title </p>') === false && !fatal_other($o));
$o = $title('auth test', '0');
t('report_title set (header=0): the Title row is shown', strpos($o, '> Title </p>') !== false);
foreach (array('1', '0') as $h) {
    $get = array_merge($base, $plain, array('report_title' => 'Staff Report 2026 - Dept. A', 'header' => $h));
    $o = run_ep($EP, $get); $r = run_ep($H, $get);
    t("report_title ordinary title, header=$h: same report as the committed endpoint (row order ignored)", $rows($o) === $rows($r), array(strlen($o), strlen($r)));
}
$o2 = run_ep($EP, array_merge($base, array('list_text' => 'Department,' . $payload . ',', 'report_title' => 'T ' . $payload)));
t('report_title and list_text payloads together: both escaped, no raw script tag in the response', strpos($o2, '<script>alert(1)') === false && substr_count($o2, '&lt;script&gt;alert(1)&lt;/script&gt;') >= 2);

/* ---------------- course_name label (staff_profile_export_more.php line 1134, header=1, batch 5) ----------------
   the label is the request course_name; it is also the SQL filter (escaped there since batch 2), so synthetic values simply match no staff */
$label = function ($cn) use ($EP, $base, $plain) { return run_ep($EP, array_merge($base, $plain, array('course_name' => $cn, 'header' => '1'))); };
$span = function ($out, $html) { return strpos($out, '<span class="note_content"> ' . $html . '</span>') !== false; };
$o = $label((string)$emp[0]['job_category']);
t('course_name label: an ordinary category value renders unchanged', $span($o, (string)$emp[0]['job_category']) && !fatal_other($o));
$o = $label('');
t('course_name label: empty course_name still shows "All Category"', $span($o, 'All Category'));
$o = $label('Café – Dept');
t('course_name label: UTF-8 characters are kept', $span($o, 'Café – Dept'));
$o = $label('R&D <x> \'a\' "b"');
t('course_name label: & < > are escaped and quotes are entity-encoded, no raw markup', strpos($o, '<x>') === false && strpos($o, 'R&amp;D &lt;x&gt;') !== false && strpos($o, '&#039;a') !== false && strpos($o, '&quot;b') !== false);
$o = $label('C ' . $payload);
t('course_name label: a synthetic script payload is shown as text, not emitted as markup', strpos($o, $payload) === false && $span($o, 'C &lt;script&gt;alert(1)&lt;/script&gt;'));
$get = array_merge($base, $plain, array('header' => '1'));
t('course_name label: normal export (header=1) still identical to the committed endpoint (row order ignored)', $rows(run_ep($EP, $get)) === $rows(run_ep($H, $get)));

/* ---------------- staff_profile_export_xls.php (xlsx via PHPExcel, batch 5) ----------------
   the only request value written to the workbook is the list_text field label (header row). PHPExcel stores a string starting with "=" as a formula,
   so the labels are now written as explicit text. The workbook is read in memory only; no cell content is printed. */
$XLS = 'staff_profile_export_xls.php'; $XH = head_of($XLS);
function xlsx_parts($bin)
{
    if (substr($bin, 0, 2) !== 'PK') return null;
    $tmp = tempnam(sys_get_temp_dir(), 'xt'); file_put_contents($tmp, $bin);
    $z = new ZipArchive(); $z->open($tmp);
    $p = array('sheet' => (string)$z->getFromName('xl/worksheets/sheet1.xml'), 'strings' => (string)$z->getFromName('xl/sharedStrings.xml'));
    $z->close(); unlink($tmp);
    preg_match('#<row r="1"[^>]*>(.*?)</row>#s', $p['sheet'], $m); $p['row1'] = $m[1] ?? '';
    preg_match_all('#<si>(.*?)</si>#s', $p['strings'], $m); $p['ss'] = array_map(function ($s) { return html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_XML1, 'UTF-8'); }, $m[1]);
    $p['rows'] = preg_match_all('#<row #', $p['sheet']);
    return $p;
}
$xget = array('flag' => '1', 'course_name' => (string)$emp[0]['job_category'], 'academic_year' => '', 'report_title' => 'auth test', 's_no' => '1', 'header' => '1', 'discontinued' => '');
$adv = array('Staff ID', '=1+2', '=HYPERLINK("http://example.invalid/")', '+1-2', '@SUM(1)', 'Café & <b>x</b> \'q\' "d"', $payload);
$x = xlsx_parts(app_run($XLS, array('session' => $G, 'get' => $xget + array('list_text' => implode(',', $adv) . ','))));
t('xlsx: the export with adversarial labels is still a valid workbook', $x !== null && $x['row1'] !== '');
if ($x) {
    t('xlsx: no formula cell in the header row (labels starting with = are text)', strpos($x['row1'], '<f>') === false && strpos($x['row1'], '<f ') === false);
    foreach ($adv as $a) t('xlsx: header label kept exactly as text: ' . json_encode(substr($a, 0, 12)), in_array($a, $x['ss'], true));
}
foreach (array('Staff ID,Gender,Department,', 'Staff Name,Category,Designation,') as $lt) {
    $a = xlsx_parts(app_run($XLS, array('session' => $G, 'get' => $xget + array('list_text' => $lt))));
    $b = xlsx_parts(app_run($XH, array('session' => $G, 'get' => $xget + array('list_text' => $lt))));
    $ssa = $a ? $a['ss'] : array(); $ssb = $b ? $b['ss'] : array(); sort($ssa); sort($ssb);
    t('xlsx plain labels [' . substr_count($lt, ',') . ' fields]: same header row, row count and cell texts as the committed export', $a && $b && $a['row1'] === $b['row1'] && $a['rows'] === $b['rows'] && $ssa === $ssb, array($a ? $a['rows'] : -1, $b ? $b['rows'] : -1));
}
$bx = xlsx_parts(app_run($XH, array('session' => $G, 'get' => $xget + array('list_text' => 'Staff ID,=1+2,'))));
echo 'INFO committed xlsx export stores "=1+2" as a formula: ' . json_encode($bx && strpos($bx['row1'], '<f>') !== false) . "\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
