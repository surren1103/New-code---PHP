<?PHP
/*
 * Regression test: authentication, authorisation, the course_name filter and the header labels of staff_profile_export_xls.php (security batch 6).
 *
 * Bug covered: the Excel export redirected requests without an admin session to "logout" but did not exit and applied no page permission, so a request
 * without a session received the staff workbook with any chosen columns (bank, PAN, Aadhaar, ...); course_name was put into the staff query unescaped.
 * Expected now: no session / expired / staff-portal / student-portal session -> nothing emitted (GET and POST); non-Global administrator without the
 * staff_profile_export.php permission (menu 46) or with it set to 0 -> nothing emitted (cis_admin_page_gate); Global and permitted administrators -> a valid
 * .xlsx whose data rows match the database for the category filter; quoted / SQL-like course_name values are matched as text only; formula-like
 * list_text labels are stored as text. Optional HTTP part (no session): AUTH_TEST_BASE_URL=http://127.0.0.1:8090.
 *
 * The workbook is read in memory only (row counts, header row, formula cells); no cell content is printed.
 * Temporary rows: authentication_tb rows for synthetic administrator ids 99991-99993 (unused), snapshotted (journalled) and removed by restore_all() in the
 * shutdown handler, AUTO_INCREMENT reset. DISPOSABLE database only (name must end in _test).   php regression/payroll/staff_export_xls_auth_test.php
 */
require __DIR__ . '/_payroll_test_lib.php';
require __DIR__ . '/_app_child.php';
$root = dirname(__DIR__, 2);
$EP = 'staff_profile_export_xls.php';
$maxLog = (int)one("SELECT COALESCE(MAX(id),0) FROM log_tb");   // audit rows written during this run by its synthetic users are removed at the end
register_shutdown_function(function () { q("DELETE FROM log_tb WHERE id>" . (int)$GLOBALS['maxLog'] . " AND log_username LIKE 'auth-test-%'"); });

$menuId = (int)one("SELECT id FROM basic_admin_menu_tb WHERE del=1 AND menu_enable=1 AND sub_menu_link='staff_profile_export.php' ORDER BY id LIMIT 1");
t('fixture: staff_profile_export.php has an enabled admin menu row (the gate applies)', $menuId > 0);
$cat = rowsOf("SELECT job_category, COUNT(*) n FROM staff_profile_tb WHERE del=1 AND job_category!='' GROUP BY job_category ORDER BY n DESC LIMIT 2");
t('fixture: two staff categories exist', count($cat) === 2);
if (!$menuId || count($cat) < 2) { echo "\n$pass passed, $fail failed\n"; exit(1); }

$U_OK = 99991; $U_NONE = 99992; $U_ZERO = 99993;
t('fixture: the synthetic administrator ids are unused', (int)one("SELECT COUNT(*) FROM authentication_tb WHERE user_id IN ($U_OK,$U_NONE,$U_ZERO)") === 0);
$ai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='authentication_tb'");
echo "INFO authentication_tb checksum before the temporary rows: " . rowsOf("CHECKSUM TABLE authentication_tb")[0]['Checksum'] . "\n";
snapshot('authentication_tb', "user_id IN ($U_OK,$U_NONE,$U_ZERO)");
register_shutdown_function(function () use ($ai) { restore_all(); q("ALTER TABLE authentication_tb AUTO_INCREMENT=$ai"); });
q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_OK, 0, $menuId, 1, '127.0.0.1', 'auth-test', '', '', 1)");
q("INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del) VALUES ($U_ZERO, 0, $menuId, 0, '127.0.0.1', 'auth-test', '', '', 1)");

function cnt($sql, $params = array()) { global $db; $r = mysqli_execute_query($db, $sql, $params); $x = $r ? mysqli_fetch_row($r) : null; return $x ? (int)$x[0] : -1; }
function xlsx($bin)
{
    if (substr($bin, 0, 2) !== 'PK') return null;
    $tmp = tempnam(sys_get_temp_dir(), 'xt'); file_put_contents($tmp, $bin);
    $z = new ZipArchive(); if ($z->open($tmp) !== true) { unlink($tmp); return null; }
    $p = array('sheet' => (string)$z->getFromName('xl/worksheets/sheet1.xml'), 'strings' => (string)$z->getFromName('xl/sharedStrings.xml'));
    $z->close(); unlink($tmp);
    preg_match('#<row r="1"[^>]*>(.*?)</row>#s', $p['sheet'], $m); $p['row1'] = $m[1] ?? '';
    preg_match_all('#<si>(.*?)</si>#s', $p['strings'], $m); $p['ss'] = array_map(function ($s) { return html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_XML1, 'UTF-8'); }, $m[1]);
    $p['data_rows'] = max(0, preg_match_all('#<row #', $p['sheet']) - 1);
    $p['formulas'] = preg_match_all('#<f[ >]#', $p['sheet']);
    return $p;
}
function run_ep($ep, $session, $params, $method = 'GET')
{
    $o = array('session' => $session);
    if ($method === 'POST') $o['post'] = $params; else $o['get'] = $params;
    return app_run($ep, $o);
}
$q = function ($course, $list = 'Staff ID,Gender,') { return array('flag' => '1', 'course_name' => $course, 'academic_year' => '', 'list_text' => $list, 'report_title' => 'auth test', 's_no' => '1', 'header' => '1', 'discontinued' => ''); };
$G = array('empusername_login' => 'auth-test-global', 'empuserauth_login' => 'Global', 'empuserid_login' => '0');
$OK = array('empusername_login' => 'auth-test-ok', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_OK);
$denied = array(
    'no session'                                => array(),
    'expired session (admin variables cleared)' => array('empusername_login' => '', 'empuserauth_login' => '', 'empuserid_login' => ''),
    'staff-portal session only'                 => array('stclguserid_login' => '1', 'stclgusername_login' => 'auth-test-staff', 'stclgusername_session_id' => '1'),
    'student-portal session only'               => array('suclgusername_login' => 'auth-test-student', 'suclguserid_login' => '1'),
    'non-Global administrator WITHOUT the permission'       => array('empusername_login' => 'auth-test-none', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_NONE),
    'non-Global administrator with the permission set to 0' => array('empusername_login' => 'auth-test-zero', 'empuserauth_login' => 'Staff', 'empuserid_login' => (string)$U_ZERO),
);

/* ---- a / b: denied - nothing is emitted (no workbook, no HTML fallback page) ---- */
foreach ($denied as $label => $s) foreach (array('GET', 'POST') as $method) foreach (array('all categories' => '', 'one category' => (string)$cat[0]['job_category']) as $cl => $c) {
    $out = run_ep($EP, $s, $q($c, 'Staff ID,Staff Name,A/c No.,PAN No.,Aadhar No,'), $method);
    t("[$label, $method, $cl]: denied - nothing is emitted", $out === '', array('bytes' => strlen($out), 'xlsx' => substr($out, 0, 2) === 'PK'));
}

/* ---- c / e: allowed - a valid workbook, data rows as in the database ---- */
$H = 'zz_tmp_xls_head_' . $EP;
file_put_contents("$root/$H", shell_exec('git -C ' . escapeshellarg($root) . ' show HEAD:' . $EP));
register_shutdown_function(function () use ($root, $H) { @unlink("$root/$H"); });
$all = cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1");
foreach (array('Global administrator' => $G, 'non-Global administrator WITH the permission' => $OK) as $label => $s) {
    foreach (array('all categories ("All Category")' => array('', $all), 'category A' => array((string)$cat[0]['job_category'], (int)$cat[0]['n']), 'category B' => array((string)$cat[1]['job_category'], (int)$cat[1]['n'])) as $cl => $c) {
        $x = xlsx(run_ep($EP, $s, $q($c[0])));
        t("[$label, $cl]: valid .xlsx with the header row and {$c[1]} data rows (database count)", $x && $x['row1'] !== '' && $x['data_rows'] === $c[1], array('data_rows' => $x ? $x['data_rows'] : null));
        if ($label === 'Global administrator') {
            $r = xlsx(run_ep($H, $G, $q($c[0])));
            $a = $x ? $x['ss'] : array(); $b = $r ? $r['ss'] : array(); sort($a); sort($b);
            t("[$cl]: same header row, row count and cell texts as the committed export", $x && $r && $x['row1'] === $r['row1'] && $x['data_rows'] === $r['data_rows'] && $a === $b, array($x ? $x['data_rows'] : null, $r ? $r['data_rows'] : null));
        }
    }
}
$x = xlsx(run_ep($EP, $G, array_merge($q((string)$cat[0]['job_category']), array('discontinued' => 'Regular'))));
$e = cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND job_category=? AND (releaving_date='0000-00-00' OR releaving_date>=DATE(NOW()))", array((string)$cat[0]['job_category']));
t("category A + discontinued=Regular: $e data rows (database count; both filters still applied)", $x && $x['data_rows'] === $e, array('data_rows' => $x ? $x['data_rows'] : null));

/* ---- d: quoted / SQL-like course_name values are matched as text only ---- */
$c0 = (string)$cat[0]['job_category'];
foreach (array('single quote' => "zz'q", 'double quote' => 'zz"q', 'quote then OR-clause' => "$c0' OR '1'='1", 'quote then comment' => "$c0' -- x", 'UNION-like text' => "$c0' UNION SELECT 1 -- ", 'backslash' => 'zz\\', 'category then semicolon' => "$c0;") as $label => $v) {
    $x = xlsx(run_ep($EP, $G, $q($v)));
    $e = cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE del=1 AND job_category=?", array($v));
    t("course_name [$label]: valid .xlsx, $e data rows (the value is compared as text), no SQL error", $x && $x['data_rows'] === $e, array('data_rows' => $x ? $x['data_rows'] : null));
}

/* ---- f: formula-like list_text labels stay text ---- */
$labels = array('Staff ID', '=1+2', '=HYPERLINK("http://example.invalid/")', '+1-2', '@SUM(1)', '-3+4');
$x = xlsx(run_ep($EP, $G, $q('zz-no-such-category', implode(',', $labels) . ',')));
t('list_text formula-like labels: no formula cell in the workbook', $x && $x['formulas'] === 0, array('formulas' => $x ? $x['formulas'] : null));
foreach ($labels as $l) t('list_text label stored exactly as text: ' . json_encode($l), $x && in_array($l, $x['ss'], true));

/* ---- g: database-derived cells (batch 7): formula-like stored text is written as text, numbers / dates / empty values keep their types ----
   Two synthetic staff rows in a synthetic category (removed by restore_all, AUTO_INCREMENT reset). Only cell types and synthetic values are compared. */
$TC = 'zz-xls-formula-test';
t('fixture: the synthetic category is unused', cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE job_category=?", array($TC)) === 0);
$sai = (int)one("SELECT AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='staff_profile_tb'");
$schk = rowsOf("CHECKSUM TABLE staff_profile_tb")[0]['Checksum'];
snapshot('staff_profile_tb', "job_category='$TC'");
register_shutdown_function(function () use ($sai) { q("ALTER TABLE staff_profile_tb AUTO_INCREMENT=$sai"); });
function synthetic_staff($vals)
{
    $cols = array(); $v = array();
    foreach (rowsOf("SHOW COLUMNS FROM staff_profile_tb") as $c) {
        if (strpos($c['Extra'], 'auto_increment') !== false) continue;
        $f = $c['Field'];
        if (array_key_exists($f, $vals)) $x = $vals[$f];
        else if ($c['Default'] !== null || $c['Null'] === 'YES') continue;
        else if (preg_match('/int|decimal|float|double/i', $c['Type'])) $x = 0;
        else if (preg_match('/^date/i', $c['Type'])) $x = '0000-00-00';
        else $x = '';
        $cols[] = "`$f`"; $v[] = $x === null ? 'NULL' : "'" . esc($x) . "'";
    }
    q("INSERT INTO staff_profile_tb (" . implode(',', $cols) . ") VALUES (" . implode(',', $v) . ")");
}
$A = array('job_category' => $TC, 'del' => 1, 'staff_id' => '=1+2', 'staff_name' => '=HYPERLINK("http://example.invalid/")', 'staff_initial' => '@SUM(1)',
           'door_no' => '+1-2', 'street' => '-3+4', 'post' => 'Main Road, Block-7', 'father_name' => "Ann O'Neil", 'mobile_1' => '09876500001', 'pincode' => '600001',
           'staff_dob' => '1990-01-15', 'email_id' => '', 'releaving_date' => '0000-00-00',
           // synthetic identifiers (batch 8): leading zeros and digit strings longer than Excel's 15 exact digits
           'aadhar_no' => '012345678901', 'b_ac_no' => '000123456789012345678', 'mobile_2' => '9876500002', 'esi_no' => '00012345678901234', 'pan_no' => 'ABCDE1234F',
           'b_ifsc' => 'ZZZB0001234', 'passport_no' => 'Z0123456', 'driving_lic' => '0120190001234567', 'voter_id' => 'ZZZ0123456', 'eb_proof' => '0123456789012345',
           'identity_proof_id' => '000111222333', 'pf_ac_no' => '00012345678901234567');
$B = array('job_category' => $TC, 'del' => 1, 'staff_id' => 'ZZT-002', 'staff_name' => 'Test Person', 'staff_initial' => 'R.', 'door_no' => '12', 'street' => 'First Street',
           'post' => 'Post', 'father_name' => 'Synthetic Father', 'mobile_1' => '', 'pincode' => '600002', 'staff_dob' => '0000-00-00', 'email_id' => 'x@example.invalid',
           'releaving_date' => '0000-00-00');
synthetic_staff($A); synthetic_staff($B);
t('fixture: two synthetic staff rows inserted', cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE job_category=?", array($TC)) === 2);

/* cells of the first sheet: [row][header label] => array(type, value); type s = text, n = number, f = formula, e = error, '' = empty */
function xcells($bin)
{
    $p = xlsx($bin); if (!$p) return null;
    preg_match_all('#<si>(.*?)</si>#s', $p['strings'], $m);
    $ss = array_map(function ($s) { return html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_XML1, 'UTF-8'); }, $m[1]);
    $grid = array();
    preg_match_all('#<c r="([A-Z]+)(\d+)"([^>]*?)(/>|>(.*?)</c>)#s', $p['sheet'], $cm, PREG_SET_ORDER);
    foreach ($cm as $c) {
        $attrs = $c[3]; $inner = $c[5] ?? '';
        preg_match('#t="([a-z]+)"#', $attrs, $tm); $t = $tm[1] ?? 'n';
        $hasF = (bool)preg_match('#<f[ >]#', $inner);
        preg_match('#<v>(.*?)</v>#s', $inner, $vm); $v = isset($vm[1]) ? html_entity_decode($vm[1], ENT_QUOTES | ENT_XML1, 'UTF-8') : null;
        if ($hasF) $type = 'f'; else if ($t === 's') { $type = 's'; $v = $ss[(int)$v] ?? null; } else if ($t === 'e') $type = 'e'; else if ($v === null) $type = ''; else $type = 'n';
        $grid[(int)$c[2]][$c[1]] = array($type, $v);
    }
    $out = array();
    foreach ($grid as $r => $cells) { if ($r === 1) continue; foreach ($cells as $col => $cv) { $lab = $grid[1][$col][1] ?? $col; $out[$r][$lab] = $cv; } }
    return $out;
}
$fields = 'Staff ID,Staff Name,Staff Initial,Door No.,Street,Post,Father Name,Mobile1,Pincode,DOB,Age,Email,Full Address,'
        . 'A/c No.,Aadhar No,Mobile2,ESI No.,PAN No.,IFSC Code,Passport No,Driving License,Voter-ID No,Electricity Service No.,Identity Proof ID,PF Acc.No.,';
/* identifier columns written as text since batch 8 (label => staff_profile_tb column) */
$IDCOLS = array('A/c No.' => 'b_ac_no', 'Aadhar No' => 'aadhar_no', 'Mobile1' => 'mobile_1', 'Mobile2' => 'mobile_2', 'ESI No.' => 'esi_no', 'PAN No.' => 'pan_no',
                'IFSC Code' => 'b_ifsc', 'Passport No' => 'passport_no', 'Driving License' => 'driving_lic', 'Voter-ID No' => 'voter_id',
                'Electricity Service No.' => 'eb_proof', 'Identity Proof ID' => 'identity_proof_id', 'PF Acc.No.' => 'pf_ac_no');   // PF: batch 9 (was the non-existent pfa_no)
$g = xcells(run_ep($EP, $G, $q($TC, $fields)));
t('g: the synthetic-category export is a valid workbook with 2 data rows', $g !== null && count($g) === 2, array('rows' => $g ? count($g) : null));
$rowA = null; $rowB = null;
foreach ((array)$g as $r) { if (($r['Staff Name'][1] ?? '') === $A['staff_name']) $rowA = $r; if (($r['Staff ID'][1] ?? '') === 'ZZT-002') $rowB = $r; }
t('g: both synthetic rows found by their synthetic values', $rowA !== null && $rowB !== null);
$formulas = 0; foreach ((array)$g as $r) foreach ($r as $cv) if ($cv[0] === 'f') $formulas++;
t('g: no formula cell anywhere in the data rows', $g !== null && $formulas === 0, array('formulas' => $formulas));
$expectText = array('Staff ID' => '=1+2', 'Staff Name' => '=HYPERLINK("http://example.invalid/")', 'Staff Initial' => '@SUM(1)', 'Door No.' => '+1-2', 'Street' => '-3+4',
                    'Post' => 'Main Road, Block-7', 'Father Name' => "Ann O'Neil", 'DOB' => '15-01-1990');
foreach ($expectText as $lab => $v) t("g: \"$lab\" " . json_encode($v) . " stored as text, unchanged", $rowA && ($rowA[$lab] ?? null) === array('s', $v), array('type' => $rowA[$lab][0] ?? null));
t('g: "Full Address" built from formula-like parts is text', $rowA && ($rowA['Full Address'][0] ?? null) === 's' && strpos($rowA['Full Address'][1], '+1-2') === 0);
t('g: S.No. is still a number', $rowA && ($rowA['S.No.'][0] ?? null) === 'n' && $rowB && ($rowB['S.No.'][0] ?? null) === 'n');
foreach ($IDCOLS as $lab => $col)
    t("g: identifier \"$lab\" stored as text with every digit and leading zero kept", $rowA && ($rowA[$lab] ?? null) === array('s', $A[$col]), array('type' => $rowA[$lab][0] ?? null, 'same_length' => strlen((string)($rowA[$lab][1] ?? '')) === strlen($A[$col])));
t('g: identifiers that are empty stay empty (row B)', $rowB && (string)($rowB['A/c No.'][1] ?? '') === '' && (string)($rowB['Aadhar No'][1] ?? '') === '' && (string)($rowB['Mobile1'][1] ?? '') === '');
/* batch 9: the HTML export (staff_profile_export_more.php) shows the same PF account number - its label was "PF Acc.No.." and its column pfa_no */
$html = app_run('staff_profile_export_more.php', array('session' => $G, 'get' => array('t' => 'ajax', 'flag' => '1', 'course_name' => $TC, 'academic_year' => '', 'list_text' => 'Staff ID,PF Acc.No.,', 'report_title' => 'x', 's_no' => '1', 'header' => '1', 'discontinued' => '')));
t('g: HTML export shows the PF account number of the synthetic row in the PF Acc.No. column', strpos($html, ">PF Acc.No.</th>") !== false && strpos($html, ">00012345678901234567 &nbsp;</td>") !== false);
t('g: Pincode digits are still a number (unchanged; not an identifier with leading zeros)', $rowA && ($rowA['Pincode'] ?? null) === array('n', '600001'));
$hA = null; foreach ((array)xcells(run_ep($H, $G, $q($TC, $fields))) as $r) if (($r['Street'][1] ?? '') === $A['street']) $hA = $r;   // the committed export turns the name into a formula
echo 'INFO committed export, synthetic row A: A/c No. ' . json_encode($hA['A/c No.'][0] ?? null) . ' type, leading zeros kept=' . json_encode(($hA['A/c No.'][1] ?? '') === $A['b_ac_no'])
   . '; Mobile1 ' . json_encode($hA['Mobile1'][0] ?? null) . ' type, leading zero kept=' . json_encode(($hA['Mobile1'][1] ?? '') === $A['mobile_1']) . "\n";
$age = (int)date('Y') - 1990 - (date('md') < '0115' ? 1 : 0);
t('g: Age is still a number', $rowA && ($rowA['Age'] ?? null) === array('n', (string)$age), array('type' => $rowA['Age'][0] ?? null));
t('g: empty values stay empty text cells (Email of row A, Mobile1 / DOB of row B)', $rowA && in_array($rowA['Email'][0] ?? '', array('s', ''), true) && (string)($rowA['Email'][1] ?? '') === ''
  && $rowB && (string)($rowB['Mobile1'][1] ?? '') === '' && (string)($rowB['DOB'][1] ?? '') === '');
t('g: ordinary row B values unchanged (name, initial, e-mail, door no. as number)', $rowB && ($rowB['Staff Name'] ?? null) === array('s', 'Test Person') && ($rowB['Staff Initial'] ?? null) === array('s', 'R.')
  && ($rowB['Email'] ?? null) === array('s', 'x@example.invalid') && ($rowB['Door No.'] ?? null) === array('n', '12'));
$h = xcells(run_ep($H, $G, $q($TC, $fields)));
$hf = 0; foreach ((array)$h as $r) foreach ($r as $cv) if ($cv[0] === 'f') $hf++;
echo "INFO committed export: formula cells for the synthetic rows = $hf\n";
/* normal exports: every non-identifier cell keeps the committed export's type and value (sorted multiset per column, row order ignored); identifier
   columns are text and hold exactly the stored database values (the committed export rounded / stripped some of them as numbers) */
$cA = (string)$cat[0]['job_category'];
foreach (array('Staff ID,Staff Name,Gender,Mobile1,Pincode,DOB,Age,', 'Staff Full Name,Joined Date,Category,Email,A/c No.,Aadhar No,ESI No.,') as $lt) {
    $a = xcells(run_ep($EP, $G, $q($cA, $lt))); $b = xcells(run_ep($H, $G, $q($cA, $lt)));
    $sig = function ($g) use ($IDCOLS) { $o = array(); foreach ((array)$g as $r) foreach ($r as $lab => $cv) if ($lab !== 'S.No.' && !isset($IDCOLS[$lab])) $o[] = $lab . "\t" . $cv[0] . "\t" . $cv[1]; sort($o); return md5(implode("\n", $o)); };
    t('normal export [' . substr_count($lt, ',') . ' fields]: non-identifier cells identical in type and value to the committed export (row order ignored)', $a && $b && count($a) === count($b) && $sig($a) === $sig($b), array(count((array)$a), count((array)$b)));
    foreach ($IDCOLS as $lab => $col) {
        if (strpos(",$lt", ",$lab,") === false) continue;
        $got = array(); $types = array(); foreach ((array)$a as $r) { $got[] = (string)($r[$lab][1] ?? ''); $types[$r[$lab][0] ?? ''] = 1; }
        $stored = array_map(function ($x) { return stripslashes((string)$x['v']); }, rowsOf("SELECT $col v FROM staff_profile_tb WHERE del=1 AND job_category='" . esc($cA) . "'"));
        sort($got); sort($stored); unset($types['']);
        t("normal export: \"$lab\" cells are text and equal the stored values exactly", $got === $stored && !isset($types['n']) && !isset($types['f']), array('types' => array_keys($types)));
    }
}
q("DELETE FROM staff_profile_tb WHERE job_category='" . esc($TC) . "'"); q("ALTER TABLE staff_profile_tb AUTO_INCREMENT=$sai");   // the shutdown restore_all() also covers this
t('g: staff_profile_tb restored (checksum unchanged, synthetic rows removed)', rowsOf("CHECKSUM TABLE staff_profile_tb")[0]['Checksum'] === $schk && cnt("SELECT COUNT(*) FROM staff_profile_tb WHERE job_category=?", array($TC)) === 0);

/* ---- optional HTTP part (no session) ---- */
$base = getenv('AUTH_TEST_BASE_URL');
if ($base && preg_match('#^http://(127\.0\.0\.1|localhost):\d+$#', $base)) {
    foreach (array('GET', 'POST') as $method) foreach (array('all categories' => '', 'one category' => $c0) as $cl => $c) {
        $qs = http_build_query($q($c, 'Staff ID,Staff Name,A/c No.,'));
        $hdr = "Connection: close\r\n" . ($method === 'POST' ? "Content-Type: application/x-www-form-urlencoded\r\n" : '');
        $ctx = stream_context_create(array('http' => array('method' => $method, 'header' => $hdr, 'content' => $method === 'POST' ? $qs : '', 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 60)));
        $body = @file_get_contents("$base/$EP" . ($method === 'GET' ? "?$qs" : ''), false, $ctx);
        $h = isset($http_response_header) ? $http_response_header : array();
        $status = isset($h[0]) && preg_match('#\s(\d{3})\s#', $h[0], $mm) ? (int)$mm[1] : 0;
        $loc = ''; $ctype = ''; foreach ($h as $line) { if (stripos($line, 'Location:') === 0) $loc = trim(substr($line, 9)); if (stripos($line, 'Content-Type:') === 0) $ctype = trim(substr($line, 13)); }
        t("HTTP $method [$cl, no session]: 302 to logout, empty body, no spreadsheet", $status === 302 && $loc === 'logout' && (string)$body === '' && stripos($ctype, 'spreadsheet') === false,
          array('status' => $status, 'location' => $loc, 'bytes' => strlen((string)$body)));
    }
} else echo "INFO HTTP part skipped (AUTH_TEST_BASE_URL not set)\n";

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
