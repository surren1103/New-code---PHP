<?PHP
/*
 * Shared helpers for the scheduled-announcement admin pages
 * (hrms_announcement_add.php / hrms_announcement_edit.php).
 *
 * - one Asia/Kolkata time source (never bare MySQL NOW())
 * - strict date parsing, link validation, session CSRF token
 * - fail-closed admin access check
 * - prepared-statement helpers
 * - the attachment upload rules (unchanged: jpg/jpeg/png/gif/pdf, 2 MB, random file name)
 */

if (!defined('CIS_ANNOUNCEMENT_UPLOAD_DIR')) {
    define('CIS_ANNOUNCEMENT_UPLOAD_DIR', __DIR__ . '/files/announcement/');
}
if (!defined('CIS_ANNOUNCEMENT_MAX_BYTES')) {
    define('CIS_ANNOUNCEMENT_MAX_BYTES', 2 * 1024 * 1024); // 2MB
}

/* ---------------------------------------------------------------- time */

function cis_ann_tz()
{
    $name = (defined('ADMIN_TIME_ZONE') && ADMIN_TIME_ZONE) ? ADMIN_TIME_ZONE : 'Asia/Kolkata';
    try {
        return new DateTimeZone($name);
    } catch (Exception $e) {
        return new DateTimeZone('Asia/Kolkata');
    }
}

/** "now" in the application timezone as 'Y-m-d H:i:s'; bound as a parameter, never concatenated. */
function cis_ann_now()
{
    $dt = new DateTime('now', cis_ann_tz());
    return $dt->format('Y-m-d H:i:s');
}

/**
 * Strictly parse an admin-entered date/time. Returns 'Y-m-d H:i:s' or null.
 * A date without a time is 00:00:00 for a start and 23:59:59 for an end.
 */
function cis_ann_parse_dt($value, $is_end)
{
    $value = trim((string)$value);
    if ($value === '' || strlen($value) > 25) {
        return null;
    }
    $formats = array(
        'Y-m-d H:i:s' => false, 'Y-m-d H:i' => false, 'd-m-Y H:i:s' => false, 'd-m-Y H:i' => false,
        'Y-m-d' => true, 'd-m-Y' => true,
    );
    foreach ($formats as $fmt => $date_only) {
        $dt = DateTime::createFromFormat('!' . $fmt, $value, cis_ann_tz());
        $err = DateTime::getLastErrors();
        if ($dt && (!$err || ($err['warning_count'] == 0 && $err['error_count'] == 0)) && $dt->format($fmt) === $value) {
            if ($date_only && $is_end) {
                $dt->setTime(23, 59, 59);
            }
            return $dt->format('Y-m-d H:i:s');
        }
    }
    return null;
}

/* ---------------------------------------------------------------- link */

/**
 * Optional action link. Allowed: https://host/... or a relative staff page such as
 * circular.php or leave_request.php?x=1 that exists in staff/. Everything else
 * (javascript:, data:, vbscript:, http:, protocol-relative, ...) is rejected.
 * Returns array('ok'=>bool, 'value'=>string|null, 'error'=>string).
 */
function cis_ann_validate_link($url)
{
    $url = trim((string)$url);
    if ($url === '') {
        return array('ok' => true, 'value' => null, 'error' => '');
    }
    if (strlen($url) > 500) {
        return array('ok' => false, 'value' => null, 'error' => 'Link is too long (500 characters maximum).');
    }
    if (preg_match('/[\x00-\x20\x7f<>"\'`\\\\]/', $url)) {
        return array('ok' => false, 'value' => null, 'error' => 'Link contains characters that are not allowed.');
    }
    if (preg_match('/^https:\/\//i', $url)) {
        $p = parse_url($url);
        if ($p === false || empty($p['host']) || isset($p['user']) || isset($p['pass'])
            || !preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $p['host'])) {
            return array('ok' => false, 'value' => null, 'error' => 'Link is not a valid https:// address.');
        }
        return array('ok' => true, 'value' => $url, 'error' => '');
    }
    if (preg_match('/^([a-z0-9_]+\.php)(\?[A-Za-z0-9_=&%.\-]*)?$/', $url, $m)) {
        if (is_file(__DIR__ . '/staff/' . $m[1])) {
            return array('ok' => true, 'value' => $url, 'error' => '');
        }
        return array('ok' => false, 'value' => null, 'error' => 'That staff page does not exist.');
    }
    return array('ok' => false, 'value' => null, 'error' => 'Link must start with https:// or be the name of a staff page (for example circular.php).');
}

/* ---------------------------------------------------------------- CSRF */

function cis_ann_csrf_token()
{
    if (empty($_SESSION['cis_ann_csrf']) || !is_string($_SESSION['cis_ann_csrf'])) {
        $_SESSION['cis_ann_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['cis_ann_csrf'];
}

function cis_ann_csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(cis_ann_csrf_token(), ENT_QUOTES, 'UTF-8') . '" />';
}

function cis_ann_csrf_ok()
{
    $posted = $_POST['csrf_token'] ?? '';
    return is_string($posted) && $posted !== '' && !empty($_SESSION['cis_ann_csrf'])
        && is_string($_SESSION['cis_ann_csrf']) && hash_equals($_SESSION['cis_ann_csrf'], $posted);
}

/* -------------------------------------------------------------- access */

/**
 * Fail-closed access check, in addition to cis_admin_page_gate() (which lets a page
 * with no menu row through). 'Global' always passes; anyone else needs an enabled
 * menu row for this page AND an authentication_tb right on it.
 */
function cis_ann_require_access($page)
{
    if (($_SESSION['empuserauth_login'] ?? '') === 'Global') {
        return;
    }
    $db = $GLOBALS['__CIS_MYSQLI'];
    $allowed = false;
    try {
        $uid = (int)($_SESSION['empuserid_login'] ?? 0);
        $stmt = mysqli_prepare($db, 'SELECT m.id FROM basic_admin_menu_tb m WHERE m.del=1 AND m.menu_enable=1 AND m.sub_menu_link=?');
        mysqli_stmt_bind_param($stmt, 's', $page);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $menu_ids = array();
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $menu_ids[] = (int)$r['id'];
        }
        mysqli_stmt_close($stmt);
        if ($uid > 0 && count($menu_ids) > 0) {
            $allowed = true;
            foreach ($menu_ids as $mid) {
                $stmt = mysqli_prepare($db, 'SELECT authentication FROM authentication_tb WHERE menu_id=? AND del=1 AND user_id=? ORDER BY authentication DESC LIMIT 1');
                mysqli_stmt_bind_param($stmt, 'ii', $mid, $uid);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $row = $res ? mysqli_fetch_assoc($res) : null;
                mysqli_stmt_close($stmt);
                if (!$row || (int)$row['authentication'] !== 1) {
                    $allowed = false;
                    break;
                }
            }
        }
    } catch (Throwable $e) {
        error_log('[CIS announcement] access check failed: ' . $e->getMessage());
        $allowed = false;
    }
    if (!$allowed) {
        if (headers_sent()) {
            echo '<script>window.location="welcome.php";</script>';
        } else {
            header('location:welcome.php');
        }
        exit;
    }
}

/* ------------------------------------------------------ prepared SQL */

/** Run a prepared SELECT; returns array of rows. */
function cis_ann_fetch_all($sql, $types, $params)
{
    $db = $GLOBALS['__CIS_MYSQLI'];
    $stmt = mysqli_prepare($db, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = array();
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $rows[] = $r;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

/** Run a prepared write; returns affected rows, or false on failure. */
function cis_ann_exec($sql, $types, $params)
{
    $db = $GLOBALS['__CIS_MYSQLI'];
    try {
        $stmt = mysqli_prepare($db, $sql);
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        $ok = mysqli_stmt_execute($stmt);
        $n = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return $ok ? $n : false;
    } catch (Throwable $e) {
        error_log('[CIS announcement] write failed: ' . $e->getMessage());
        return false;
    }
}

/* ------------------------------------------------------------ labels */

function cis_ann_priority_labels()
{
    return array(0 => 'Normal', 1 => 'Important', 2 => 'Urgent');
}

function cis_ann_target_labels()
{
    return array('staff' => 'All Staff', 'student' => 'Students', 'both' => 'Staff and Students');
}

/** Draft / Scheduled / Active / Expired from stored status + window, evaluated at $now. */
function cis_ann_derived_status($row, $now)
{
    if ((int)$row['status'] !== 1) {
        return 'Draft';
    }
    if ($row['start_dt'] > $now) {
        return 'Scheduled';
    }
    if ($row['expiry_dt'] < $now) {
        return 'Expired';
    }
    return 'Active';
}

/** Audit through the application's existing logger (log_tb). Descriptions carry ids only, never message text. */
function cis_ann_audit($operation, $status, $description)
{
    global $url_ref, $a_user_dt, $a_user_ip, $a_user_os, $a_username;
    insert_log(array($url_ref, $operation, $status, $description, $a_user_dt, $a_user_ip, $a_user_os, $a_username));
}

/* --------------------------------------------------------- dashboard */

/**
 * Announcements that are active right now: not deleted, published (status=1) and inside their
 * window - the same rule as staff/dashboard.php and mobile_api/announcements.php, most important
 * first. Read only. $audiences = null shows every audience (admin view); otherwise a list such as
 * array('staff','both'). Never throws: on any error it logs and returns an empty list.
 */
function cis_ann_active($limit = 20, $audiences = null)
{
    try {
        $now = cis_ann_now();
        $sql = 'SELECT id, title, message, priority, link_url, link_label, attachment_path, attachment_name, target_audience, start_dt, expiry_dt
                  FROM announcement_tb
                 WHERE del = 1 AND status = 1 AND start_dt <= ? AND expiry_dt >= ?';
        $types = 'ss';
        $params = array($now, $now);
        if (is_array($audiences) && count($audiences) > 0) {
            $sql .= ' AND target_audience IN (' . implode(',', array_fill(0, count($audiences), '?')) . ')';
            $types .= str_repeat('s', count($audiences));
            $params = array_merge($params, array_values($audiences));
        }
        $sql .= ' ORDER BY priority DESC, start_dt DESC, id DESC LIMIT ' . max(1, (int)$limit);
        return cis_ann_fetch_all($sql, $types, $params);
    } catch (Throwable $e) {
        error_log('[CIS announcement] active list failed: ' . $e->getMessage());
        return array();
    }
}

/**
 * Link target for the admin dashboard, or null. Uses the same validation as the admin form.
 * A staff-page link (circular.php) is relative to the staff portal, so it is prefixed with staff/.
 * Returns array(href, opens_in_new_tab).
 */
function cis_ann_dashboard_link($url)
{
    $v = cis_ann_validate_link($url);
    if (!$v['ok'] || $v['value'] === null) {
        return null;
    }
    if (preg_match('/^https:\/\//i', $v['value'])) {
        return array($v['value'], true);
    }
    return array('staff/' . $v['value'], true);
}

/** Attachment URL relative to the application root (the stored name is a random file name; anything else is refused). */
function cis_ann_attachment_href($stored)
{
    $stored = (string)$stored;
    if (!preg_match('/^[A-Za-z0-9_.\-]+$/', $stored) || strpos($stored, '..') !== false) {
        return '';
    }
    return 'files/announcement/' . rawurlencode($stored);
}

/* ------------------------------------------------------------ upload */

function cis_announcement_allowed_types()
{
    return array(
        'jpg'  => array('type' => 'image', 'mime' => array('image/jpeg')),
        'jpeg' => array('type' => 'image', 'mime' => array('image/jpeg')),
        'png'  => array('type' => 'image', 'mime' => array('image/png')),
        'gif'  => array('type' => 'image', 'mime' => array('image/gif')),
        'pdf'  => array('type' => 'pdf',   'mime' => array('application/pdf')),
    );
}

function cis_announcement_handle_upload($file)
{
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array('ok' => true, 'attachment_path' => null, 'attachment_type' => null, 'attachment_name' => null, 'replaced' => false);
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'error' => 'Upload failed (error code ' . $file['error'] . ').');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return array('ok' => false, 'error' => 'Invalid upload.');
    }

    $original_name = basename($file['name']);
    if ($original_name === '' || $original_name === '.' || $original_name === '..') {
        return array('ok' => false, 'error' => 'Invalid file name.');
    }

    if ($file['size'] <= 0 || $file['size'] > CIS_ANNOUNCEMENT_MAX_BYTES) {
        return array('ok' => false, 'error' => 'File must be a non-empty file no larger than 2 MB.');
    }

    $lower_name = strtolower($original_name);
    $dangerous_ext = array('php','phtml','php3','php4','php5','php7','phar','pht','htaccess','htm','html','js','shtml','cgi','exe','sh');
    foreach ($dangerous_ext as $bad) {
        if (preg_match('/\.' . preg_quote($bad, '/') . '(\.|$)/', $lower_name)) {
            return array('ok' => false, 'error' => 'File type not allowed.');
        }
    }

    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $allowed = cis_announcement_allowed_types();
    if (!isset($allowed[$ext])) {
        return array('ok' => false, 'error' => 'Allowed file types: jpg, jpeg, png, gif, pdf.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detected_mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) finfo_close($finfo);
    if (!$detected_mime || !in_array($detected_mime, $allowed[$ext]['mime'], true)) {
        return array('ok' => false, 'error' => 'File content does not match its extension.');
    }

    if (!is_dir(CIS_ANNOUNCEMENT_UPLOAD_DIR)) {
        if (!mkdir(CIS_ANNOUNCEMENT_UPLOAD_DIR, 0755, true) && !is_dir(CIS_ANNOUNCEMENT_UPLOAD_DIR)) {
            return array('ok' => false, 'error' => 'Could not create upload directory.');
        }
    }

    $stored_name = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest_path = CIS_ANNOUNCEMENT_UPLOAD_DIR . $stored_name;
    $real_dir = realpath(CIS_ANNOUNCEMENT_UPLOAD_DIR);
    if ($real_dir === false || strpos($stored_name, '/') !== false || strpos($stored_name, '\\') !== false) {
        return array('ok' => false, 'error' => 'Invalid destination path.');
    }

    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        return array('ok' => false, 'error' => 'Could not save uploaded file.');
    }

    return array(
        'ok' => true,
        'attachment_path' => $stored_name,
        'attachment_type' => $allowed[$ext]['type'],
        'attachment_name' => $original_name,
        'replaced' => true,
    );
}

/** Delete an attachment of THIS module only when no other live row still references it. */
function cis_announcement_safe_delete_attachment($stored_name, $exclude_id)
{
    if (!$stored_name) return;
    $rows = cis_ann_fetch_all('SELECT id FROM announcement_tb WHERE attachment_path=? AND id<>? AND del=1 LIMIT 1', 'si', array($stored_name, (int)$exclude_id));
    if (count($rows) > 0) return;
    $real_dir = realpath(CIS_ANNOUNCEMENT_UPLOAD_DIR);
    $target = realpath(CIS_ANNOUNCEMENT_UPLOAD_DIR . $stored_name);
    if ($real_dir && $target && strpos($target, $real_dir) === 0) {
        @unlink($target);
    }
}

/* ------------------------------------------------- form validation */

/**
 * Validate the announcement form fields shared by the add and edit pages.
 * $publish = true when the Publish button was used.
 * Returns array('errors'=>[], 'data'=>[title,message,target,priority,start,expiry,link_url,link_label]).
 */
function cis_ann_validate_form($post, $publish, $now, $allowed_targets)
{
    $errors = array();
    $title = trim((string)($post['title'] ?? ''));
    $message = trim(str_replace("\r\n", "\n", (string)($post['message'] ?? '')));
    $target = (string)($post['target_audience'] ?? '');
    $priority = (string)($post['priority'] ?? '0');
    $link_label = trim((string)($post['link_label'] ?? ''));

    if ($title === '') $errors[] = 'Title is required.';
    if (mb_strlen($title) > 255) $errors[] = 'Title must be 255 characters or fewer.';
    if ($message === '') $errors[] = 'Message is required.';
    if (mb_strlen($message) > 5000) $errors[] = 'Message must be 5000 characters or fewer.';
    if (!in_array($target, $allowed_targets, true)) $errors[] = 'Target audience is required.';
    if (!in_array($priority, array('0', '1', '2'), true)) { $errors[] = 'Priority is invalid.'; $priority = '0'; }

    $start = cis_ann_parse_dt($post['start_dt'] ?? '', false);
    $expiry = cis_ann_parse_dt($post['expiry_dt'] ?? '', true);
    if ($start === null) $errors[] = 'A valid start date/time is required.';
    if ($expiry === null) $errors[] = 'A valid end date/time is required (an end date/time is required for every notification).';
    if ($start !== null && $expiry !== null && $expiry <= $start) $errors[] = 'End date/time must be after the start date/time.';
    if ($publish && $expiry !== null && $expiry < $now) $errors[] = 'A notification whose end date/time is already in the past cannot be published.';

    if (mb_strlen($link_label) > 60) $errors[] = 'Link label must be 60 characters or fewer.';
    $link = cis_ann_validate_link($post['link_url'] ?? '');
    if (!$link['ok']) $errors[] = $link['error'];
    if ($link['ok'] && $link['value'] === null) {
        $link_label = '';
    } elseif ($link['ok'] && $link_label === '') {
        $link_label = 'Open';
    }

    return array(
        'errors' => $errors,
        'data' => array(
            'title' => $title, 'message' => $message, 'target' => $target, 'priority' => (int)$priority,
            'start' => $start, 'expiry' => $expiry,
            'link_url' => $link['ok'] ? $link['value'] : null,
            'link_label' => ($link['ok'] && $link['value'] !== null) ? $link_label : null,
        ),
    );
}

function cis_ann_alert($kind, $text)
{
    $cls = $kind === 'ok' ? 'alert alert-success fade in' : 'alert alert-block alert-danger fade in';
    $lead = $kind === 'ok' ? 'Success!' : 'Error:';
    return '<div class="' . $cls . '"><button data-dismiss="alert" class="close close-sm" type="button"><i class="icon-remove"></i></button><strong>' . $lead . '</strong> ' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</div>';
}
