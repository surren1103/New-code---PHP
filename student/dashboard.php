<?PHP 
session_start();
if (!isset($_SESSION['suclgusername_login'])) {
    header("location:logout");
    exit();
}

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
include('widget.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_reset = $_POST['form_reset'];
    if ($_SESSION['check_form_submit'] != $form_reset) {
        $_SESSION['check_form_submit'] = $form_reset;
    }
} else {
    $bs_post_data = addslashes(print_r($_REQUEST, true));
    $log_object = [$url_ref, 'View', 'Successful', $bs_post_data, $a_user_dt, $a_user_ip, $a_user_os, $a_username];
    insert_log($log_object);
}

/*
 * Phase 8D - student announcement popup. Read-only query against
 * announcement_tb (Phase 8B/8C). Never fatal: on any DB error the
 * dashboard still renders exactly as before, the error is logged
 * server-side only, and no announcement is shown. No per-user
 * read-tracking (no announcement_read_tb) - an active announcement can
 * reappear on a later login while it remains within its active window,
 * by design, matching the Phase 8C staff behavior.
 */
$cis_student_announcements = [];
try {
    $cis_ann_sql = "SELECT id, title, message, attachment_path, attachment_type, attachment_name, target_audience, start_dt, expiry_dt
        FROM announcement_tb
        WHERE del = 1
          AND is_active = 1
          AND start_dt <= NOW()
          AND expiry_dt >= NOW()
          AND target_audience IN ('student', 'both')
        ORDER BY start_dt DESC, id DESC";
    $cis_ann_result = mysqli_query($GLOBALS['__CIS_MYSQLI'], $cis_ann_sql);
    if ($cis_ann_result) {
        while (($cis_ann_row = mysqli_fetch_assoc($cis_ann_result)) !== null) {
            $cis_student_announcements[] = $cis_ann_row;
        }
    } else {
        error_log('[CIS announcement popup] query failed: ' . mysqli_error($GLOBALS['__CIS_MYSQLI']));
    }
} catch (Throwable $cis_ann_e) {
    error_log('[CIS announcement popup] exception: ' . $cis_ann_e->getMessage());
    $cis_student_announcements = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= $basic_style_details_array['basic']; ?>
    <style>
        .shide { display:none; }
        .table thead > tr > th { background: none; border-bottom: 1px; }
        .lr_title { font-size:18px; color:#fff; text-align:left; padding:10px 10px; border-bottom: dotted 1px #F4F4F4; background-color:#D2259F; }
        .leave_request { border-bottom: dotted 1px #000; margin: 0px; padding:8px 10px; }
        .leave_request_id { font-size:16px; font-weight:bold; padding:0px; margin:0px; }
        .leave_request_status { font-size:14px; padding:0px; margin:0px; }
        .title .value { font-size:18px; line-height:28px; }
    </style>
</head>
<body>
<section id="container">
    <?PHP require('header.php'); ?>
    <?PHP require('sidebar.php'); ?>
    <section id="main-content">
        <section class="wrapper">
            <?= $breadcrumb_details ?>
            <div class="row">
                <?= $bs_sidebar_details ? $bs_sidebar_details . $pageloader . '<aside class="profile-info col-lg-9 page_container">' : $pageloader . '<aside class="profile-info col-lg-12 page_container">'; ?>
                <?PHP
                $a_colspan = '12';
                $sql_search = "SELECT * FROM student_profile_tb WHERE del=1 AND register_no='$a_username'";
                $result_search = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_search);
                $row_stu = mysqli_fetch_array($result_search);
                $u_sid = $row_stu['id'];
                $u_course_id = $row_stu['course_id'];
                $u_register_no = $row_stu['register_no'];
                $u_student_name = $row_stu['student_name'];
                $u_student_initial = $row_stu['student_initial'];

                $sql_course = 'SELECT course_name, degree_name, department_name, course_duration FROM basic_setup_course_tb WHERE id="' . $u_course_id . '"';
                $result_course = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_course);
                $row_course = mysqli_fetch_array($result_course);
                $bs_course_name = $row_course['course_name'];
                $bs_degree_name = stripslashes($row_course['degree_name']) . (trim($row_course['department_name']) ? " - " . stripslashes($row_course['department_name']) : "");

                $sql_c_academic = 'SELECT * FROM basic_setup_tb WHERE del=1';
                $result_c_academic = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_c_academic);
                $row_c_academic = mysqli_fetch_array($result_c_academic);
                $academic_year_array = [
                    'U.G' => ['regular' => $row_c_academic['ug_academic_year'], 'additional' => $row_c_academic['uga_academic_year']],
                    'P.G' => ['regular' => $row_c_academic['pg_academic_year']]
                ];

                $ac_year = $academic_year_array[$bs_course_name]['regular'];
                $ac_year_string = " AND academic_year='$ac_year' AND academic_batch='regular'";
                if ($bs_course_name == 'U.G') {
                    $ac_year_string = " AND ((academic_year='$ac_year' AND academic_batch='regular') OR (academic_year='" . $academic_year_array[$bs_course_name]['additional'] . "' AND academic_batch='additional'))";
                }

                $sql_ac = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM student_academic_tb WHERE del=1 AND s_id='$u_sid' $ac_year_string AND course_id='$u_course_id' ORDER BY academic_year DESC, academic_batch DESC");
                $row_ac = mysqli_fetch_array($sql_ac);
                $ua_current_year = $row_ac['current_year'];
                $ua_academic_batch = $row_ac['academic_batch'];

                $cid_str = $u_course_id . '___' . $ac_year . '___' . $ua_current_year;
                $current_dt = date('Y-m-d H:i:s');

                if ($ac_year && $bs_course_name && strtolower($ua_academic_batch) == 'regular' && $u_course_id && $ua_current_year && $u_register_no) {
                    $result_dept = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM subject_master WHERE del=1 AND category='Timetable' ORDER BY category_order ASC");
                    while ($row_dept = mysqli_fetch_array($result_dept)) {
                        $subject_subcat_array[$row_dept['id']] = stripslashes($row_dept['category_name']);
                    }

                    $sql_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT DISTINCT(A.id), A.title FROM feedback_master AS A INNER JOIN feedback_subject AS B ON A.id=B.f_id WHERE A.del=1 AND A.from_date<="' . $current_dt . '" AND A.to_date>="' . $current_dt . '" AND B.del=1 AND B.course_id="' . $cid_str . '" ORDER BY A.from_date ASC');
                    if (mysqli_num_rows($sql_section) > 0) {
                        $row_section = mysqli_fetch_array($sql_section);
                        $ref_feedback_id = $row_section[0];
                        $ref_feedback_title = $row_section[1];
                        $a_colspan = '6';

                        echo '<div class="col-sm-6">
                              <section class="panel">
                                  <div class="panel-body progress-panel">
                                      <div class="task-progress">
                                          <h1>Feedback <span style="color:#CCC; font-size:14px; font-weight:normal;">' . $ref_feedback_title . '</span></h1>
                                      </div>
                                  </div>
                                  <table class="table table-hover personal-task"><tbody>';

                        $final_feedback_array = ['pending' => '', 'completed' => ''];

                        $result_staff = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, staff_id, staff_title, staff_name, staff_initial FROM staff_profile_tb WHERE del=1 ORDER BY staff_name ASC, staff_initial ASC");
                        while ($row_staff = mysqli_fetch_array($result_staff)) {
                            $st_id = $row_staff['id'];
                            $final_staff_name_list[$st_id] = stripslashes(trim($row_staff['staff_title'] . '. ' . $row_staff['staff_initial'] . ' ' . $row_staff['staff_name']));
                        }

                        $sql_sub = "SELECT A.subject_id, A.subject_name, B.id, B.subject_id, B.subject_name, B.subject_category, B.s_batch, B.department, C.id, C.staff_id FROM basic_setup_subject_tb AS A INNER JOIN basic_subject_tt_tb AS B ON A.id=B.rid INNER JOIN feedback_subject AS C ON B.id=C.subject_id WHERE A.del=1 AND A.academic_year='$ac_year' AND A.course_id='$u_course_id' AND A.semester_no='$ua_current_year' AND B.del=1 AND C.del=1 AND C.f_id='$ref_feedback_id' AND C.course_id='$cid_str' AND C.staff_id!='' ORDER BY B.subject_category ASC, A.subject_order ASC";
                        $result_sub = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_sub);
                        while ($row_tsection = mysqli_fetch_array($result_sub)) {
                            $subject_id_tmp = $row_tsection['id'];
                            $t_subject_name = stripslashes($row_tsection['subject_name']);
                            $t_subject_category = $subject_subcat_array[$row_tsection['subject_category']];
                            $tt_staff_list = array_unique(explode(',', $row_tsection['staff_id']));
                            foreach ($tt_staff_list as $staff_id) {
                                $staff_id = trim($staff_id);
                                if ($staff_id && isset($final_staff_name_list[$staff_id])) {
                                    $sql_sel = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id, s_comments FROM feedback_tb WHERE del=1 AND feedback_id='$ref_feedback_id' AND course_id='$cid_str' AND subject_id='$subject_id_tmp' AND staff_id='$staff_id' AND student_id='$u_register_no'");
                                    if (mysqli_num_rows($sql_sel) == 0) {
                                        $final_feedback_array['pending'] .= '<tr>
                                            <td>' . $t_subject_name . ' <small style="color:#CCC;">' . $t_subject_category . '</small></td>
                                            <td>' . $final_staff_name_list[$staff_id] . '</td>
                                            <td><a href="feedback?fid=' . $row_tsection['id'] . '&staff=' . $staff_id . '&ref=' . md5($row_tsection['id'] . '_' . $staff_id) . '" class="badge bg-info"> Pending </a></td>
                                        </tr>';
                                    } else {
                                        $final_feedback_array['completed'] .= '<tr>
                                            <td>' . $t_subject_name . ' <small style="color:#CCC;">' . $t_subject_category . '</small></td>
                                            <td>' . $final_staff_name_list[$staff_id] . '</td>
                                            <td><span class="badge bg-success">Completed</span></td>
                                        </tr>';
                                    }
                                }
                            }
                        }
                        echo $final_feedback_array['pending'] . $final_feedback_array['completed'] . '</tbody></table></section></div>';
                    }
                }

                include_once('student_attendance.php');

                $status_string = [
                    '0' => '<span style="color:#FFF; background:#FD9000; padding:2px 5px; display:inline;">Pending</span>',
                    '1' => '<span style="color:#FFF; background:#337100; padding:2px 5px; display:inline;">Approved</span>',
                    '2' => '<span style="color:#FFF; background:#D20000; padding:2px 5px; display:inline;">Rejected</span>',
                    '3' => '<span style="color:#FFF; background:#FD00D5; padding:2px 5px; display:inline;">Cancelled</span>'
                ];

                $leave_request_status = $postleave_request_status = $od_request_status = $leave_request_statusp = '';

                // Pre-leave requests
                $result_fee = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_leave_request WHERE del=1 AND student_id='$u_sid' AND status<'4' ORDER BY created_dt DESC LIMIT 0,5");
                while ($row_fee = mysqli_fetch_array($result_fee)) {
                    $r_id = $row_fee['id'];
                    $leave_type_check = substr($row_fee['leave_type'], 0, 2);
                    $leave_date_string = '';
                    $sql_leave = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_leave_request_more WHERE del=1 AND request_id='$r_id'");
                    while ($row_leave = mysqli_fetch_array($sql_leave)) {
                        $leave_date_string .= date('d M', strtotime($row_leave['req_date'])) . (strtolower($row_leave['r_session']) != 'fullday' ? ' (' . strtoupper(substr($row_leave['r_session'], 0, 1)) . ')' : "") . " : " . ($row_leave['r_att'] == $row_leave['m_att'] || $row_fee['status'] != 1 ? $row_leave['r_att'] . ', ' : '<del>' . $row_leave['r_att'] . '</del> ' . $row_leave['m_att'] . ', ');
                    }
                    $leave_date_string = rtrim($leave_date_string, ', ');
                    $leave_block = '<div class="heading leave_request">
                        <p class="leave_request_id">LR' . $row_fee['request_id'] . ($row_fee['leave_type'] ? ' | ' . $row_fee['leave_type'] : '') . '</p>
                        <p class="leave_request_status">' . $status_string[$row_fee['status']] . ' ' . $leave_date_string . ($row_fee['comments'] ? '<br>' . $row_fee['comments'] : '') . '</p>
                    </div>';
                    if ($leave_type_check != "OD") {
                        $leave_request_status .= $leave_block;
                    } else {
                        $od_request_status .= $leave_block;
                    }
                }

                // Permission requests
                $result_fee = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_permission_request WHERE del=1 AND student_id='$u_sid' AND status<'4' ORDER BY created_dt DESC LIMIT 0,5");
                while ($row_fee = mysqli_fetch_array($result_fee)) {
                    $leave_request_statusp .= '<div class="heading leave_request">
                        <p class="leave_request_id">PR' . $row_fee['request_id'] . ' | ' . $row_fee['p_type'] . '</p>
                        <p class="leave_request_status">' . $status_string[$row_fee['status']] . ' ' . date('d M', strtotime($row_fee['from_date'])) . ' : ' . date('h:i a', strtotime($row_fee['from_date'])) . ' to ' . date('h:i a', strtotime($row_fee['to_date'])) . ($row_fee['comments'] ? '<br>' . $row_fee['comments'] : '') . '</p>
                    </div>';
                }

                // Post-leave (defaulter) requests
                $result_fee = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_att_defaulter WHERE del=1 AND student_id='$u_sid' ORDER BY created_dt DESC LIMIT 0,5");
                while ($row_fee = mysqli_fetch_array($result_fee)) {
                    $leave_date_string = '';
                    $sql_leave = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT * FROM stu_att_defaulter_more WHERE del=1 AND request_id='" . $row_fee['id'] . "' ORDER BY req_date ASC");
                    while ($row_leave = mysqli_fetch_array($sql_leave)) {
                        $leave_date_string .= date('d M', strtotime($row_leave['req_date'])) . (strtolower($row_leave['r_session']) != 'fullday' ? ' (' . strtoupper(substr($row_leave['r_session'], 0, 1)) . ')' : "") . " : " . ($row_leave['a_matt'] == $row_leave['m_att'] && $row_leave['a_eatt'] == $row_leave['e_att'] || $row_fee['status'] != 1 ? $row_leave['m_att'] : '<del>' . $row_leave['a_matt'] . '</del> ' . $row_leave['m_att']) . ', ';
                    }
                    $leave_date_string = rtrim($leave_date_string, ', ');
                    $postleave_request_status .= '<div class="heading leave_request">
                        <p class="leave_request_id">DR' . $row_fee['request_id'] . ' | ' . (isset($leave_type_array[$row_fee['leave_type']]) ? $leave_type_array[$row_fee['leave_type']] : $row_fee['leave_type']) . ($row_fee['leave_stype'] ? ' | ' . $row_fee['leave_stype'] : '') . '</p>
                        <p class="leave_request_status">' . $status_string[$row_fee['status']] . ' ' . $leave_date_string . ($row_fee['comments'] ? '<br>' . $row_fee['comments'] : '') . '</p>
                    </div>';
                }

                echo '<div class="row">
                    <div class="col-sm-4"><div class="panel green-chart" style="background-color:#ad2589;">
                        <div class="chart-tittle" style="background-color:#aa0a80;">
                            <h3 class="title" style="margin:0px;"><strong>Pre-Leave Request</strong></h3>
                        </div>
                        <div class="panel-body" style="height:317px; overflow-y:auto; padding:0;">
                            <div class="chart">' . $leave_request_status . '</div>
                        </div>
                    </div></div>
                    <div class="col-sm-4"><div class="panel green-chart" style="background-color:#ad7825;">
                        <div class="chart-tittle" style="background-color:#aa7a0a;">
                            <h3 class="title" style="margin:0px;"><strong>Post-Leave Request</strong></h3>
                        </div>
                        <div class="panel-body" style="height:317px; overflow-y:auto; padding:0;">
                            <div class="chart">' . $postleave_request_status . '</div>
                        </div>
                    </div></div>
                    <div class="col-sm-4"><div class="panel green-chart" style="background-color:#e59393;">
                        <div class="chart-tittle" style="background-color:#ed6464;">
                            <h3 class="title" style="margin:0px;"><strong>OD &amp; Permission Request</strong></h3>
                        </div>
                        <div class="panel-body" style="height:317px; overflow-y:auto; padding:0;">
                            <div class="chart">' . $leave_request_statusp . '<p class="lr_title">OD</p>' . $od_request_status . '</div>
                        </div>
                    </div></div>';

                // Circulars
                $today_date2 = date('Y-m-d');
                $circular_notification_str = '';
                $sql_chapter = "SELECT c.*, IF(cr.id IS NULL, 0, 1) AS is_read FROM circular_tb c LEFT JOIN circular_read_tb cr ON c.id = cr.circular_id AND cr.del = 1 AND cr.staff_id = '$a_username' AND cr.circular_from = 'general' WHERE c.del = 1 AND DATE(c.c_date) <= '$today_date2' AND DATE(c.to_date) >= '$today_date2' AND (c.a_for = 'all' OR c.a_for = 'student') AND c.c_status = 1 ORDER BY is_read ASC, c.c_date DESC";
                $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
                if (mysqli_num_rows($result_chapter) > 0) {
                    while (($row_chapter = mysqli_fetch_array($result_chapter)) != false) {
                        $event_id = $row_chapter['id'];
                        $event_stitle = stripslashes(utf8_decode($row_chapter['s_title']));
                        $event_title = $row_chapter['title'];
                        $circular_from_date = date('d-m-Y', strtotime($row_chapter['c_date']));
                        $event_c_attach = $row_chapter['c_attach'];

                        $sql_check_region = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SELECT id FROM circular_read_tb WHERE del=1 AND circular_id='$event_id' AND staff_id='$a_username' AND circular_from='general'");
                        $new_read = (mysqli_num_rows($sql_check_region) == 0) ? '<img src="../staff/circular_new_tag.gif" />' : '<sup style="font-size:13px;color:#1fa258;margin-left:10px;">Read</sup>';

                        $event_id_encoded = $event_id . '___' . md5($event_id . '__stu_cur');
                        $event_c_attach_str = $event_c_attach ? '<div style="font-size:11px;color:#000;">Attachment: <a href="../files/circular/' . $event_c_attach . '" target="_blank"><span style="color:blue;display:inline;text-decoration:underline">' . $event_c_attach . '</span></a></div>' : '';

                        $circular_notification_str .= '<div class="heading leave_request">
                            <p class="leave_request_id">
                                <div style="font-size:14px;color:#000;">' . $circular_from_date . '</div>
                                <h4 style="margin-bottom:0px;"><a href="circular.php?id=' . $event_id_encoded . '&c=c" style="color:#000 !important;">' . $event_stitle . ' - ' . $event_title . '</a>' . $new_read . '</h4>
                                ' . $event_c_attach_str . '
                                <a href="circular.php?id=' . $event_id_encoded . '&c=c"><span style="color:blue;font-weight:bold;">Read More</span></a>
                            </p>
                        </div>';
                    }
                }

                echo '<div class="col-sm-4"><div class="panel green-chart" style="background-color:#fff;">
                    <div class="chart-tittle" style="background-color:#b0baa8;">
                        <h3 class="title" style="margin:0px;"><strong>Latest Circular</strong></h3>
                        <span class="value"></span>
                    </div>
                    <div class="panel-body" style="height:317px; overflow-y:auto; padding:0;">
                        <div class="chart">' . $circular_notification_str . '</div>
                    </div>
                </div></div></div>';
                ?>

                <div class="col-sm-<?= $a_colspan ?>">
                    <section class="panel">
                        <div class="panel-body progress-panel">
                            <div class="task-progress">
                                <h1>Announcements</h1>
                            </div>
                            <table class="table table-hover personal-task">
                                <tbody>
                                <?PHP
                                $today_date = date('Y-m-d');
                                $sql_chapter = "SELECT title, description, from_date FROM staff_announcement WHERE del=1 AND (a_for='all' OR a_for='student') AND from_date<='$today_date' AND to_date>='$today_date' ORDER BY from_date DESC, id ASC";
                                $result_chapter = mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql_chapter);
                                while ($row_chapter = mysqli_fetch_array($result_chapter)) {
                                    echo '<tr>
                                        <td>
                                            <h4>' . stripslashes(utf8_decode($row_chapter['title'])) . '</h4>
                                            <div style="font-size:11px;">on ' . date('d-m-Y', strtotime($row_chapter['from_date'])) . '</div>
                                            ' . stripslashes($row_chapter['description']) . '
                                        </td>
                                        <td></td>
                                    </tr>';
                                }
                                ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

<?PHP
// Publications
$c_type_publication_array = ["National Journal", "International Journal", "National Conference", "International Conference", "National Seminar", "International Seminar", "National Workshop", "International Workshop", "National Symposium", "International Symposium", "Book", "Patency", "Copyright", "Other"];
$pheader = '';
foreach ($c_type_publication_array as $cyarr) {
    $pheader .= '<th width="10%">' . $cyarr . '</th>';
}
$publication_str = '<table class="table table-bordered" width="100%"><tr style="background-color:grey;color:white;"><th>/</th>' . $pheader . '</tr>';

// Seminar/Workshop/Conference combined
$c_scwtgctype_array = ["Seminar", "Workshop", "Conference", "Training", "Guest Lecture", "Camp"];
$stype_array = ["National", "International"];
$scwxheader = $scwheader = '';
foreach ($c_scwtgctype_array as $scwarr) {
    $scwheader .= '<th colspan="2">' . $scwarr . '</th>';
    foreach ($stype_array as $scwharr) {
        $scwxheader .= '<th>' . $scwharr . '</th>';
    }
}
$semiconfwork_str = '<table class="table table-bordered" width="100%"><tr style="background-color:grey;color:white;"><th rowspan="2">/</th>' . $scwheader . '</tr><tr>' . $scwxheader . '</tr>';

$tpub_cnt = [];
$tscwt_cnt = [];

$result_section = mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM basic_setup_course_tb WHERE del=1 AND id="' . $u_course_id . '" ORDER BY c_order ASC');
while (($row_section = mysqli_fetch_array($result_section)) != false) {
    $c_id = $row_section['id'];
    $course_duration = (int)stripslashes($row_section['course_duration']);

    for ($i = 1; $i <= $course_duration; $i++) {
        $cyear = $i;

        // Publications row
        $publication_str .= '<tr><td nowrap>' . $cyear . ' Year</td>';
        foreach ($c_type_publication_array as $cyarr) {
            $sql = "SELECT count(A.id) FROM student_publication_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1 AND A.p_journal='$cyarr' AND B.s_id='$u_sid' AND B.current_year='$cyear' AND B.course_id='$c_id'";
            $rows = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql));
            $pub_cnt = isset($rows[0]) ? $rows[0] : 0;
            $publication_str .= '<td align="center">' . $pub_cnt . '</td>';
            $tpub_cnt[$cyarr] = (isset($tpub_cnt[$cyarr]) ? $tpub_cnt[$cyarr] : 0) + $pub_cnt;
        }
        $publication_str .= '</tr>';

        // Seminar/conf/workshop row
        $semiconfwork_str .= '<tr><td nowrap>' . $cyear . ' Year</td>';
        foreach ($c_scwtgctype_array as $scwarr) {
            foreach ($stype_array as $styarr) {
                $sql = "SELECT count(A.id) FROM student_seminar_tb AS A INNER JOIN student_academic_tb AS B ON A.student_id=B.s_id WHERE A.del=1 AND B.del=1 AND A.category='$scwarr' AND A.ntype='$styarr' AND B.s_id='$u_sid' AND B.current_year='$cyear' AND B.course_id='$c_id'";
                $rows = mysqli_fetch_array(mysqli_query($GLOBALS["__CIS_MYSQLI"], $sql));
                $scwt_cnt = isset($rows[0]) ? $rows[0] : 0;
                $semiconfwork_str .= '<td align="center">' . $scwt_cnt . '</td>';
                $tscwt_cnt[$scwarr][$styarr] = (isset($tscwt_cnt[$scwarr][$styarr]) ? $tscwt_cnt[$scwarr][$styarr] : 0) + $scwt_cnt;
            }
        }
        $semiconfwork_str .= '</tr>';
    }
}

// Totals row - publications
$pub_footer = '';
foreach ($c_type_publication_array as $cysarr) {
    $pub_footer .= '<td align="center">' . (isset($tpub_cnt[$cysarr]) ? $tpub_cnt[$cysarr] : 0) . '</td>';
}
$publication_str .= '<tr style="background-color:#eeeeee;font-size:14px;font-weight:bold;border-top:4px solid #cccccc;"><td>Total</td>' . $pub_footer . '</tr></table>';

// Totals row - seminar/conf/workshop
$scwt_footer = '';
foreach ($c_scwtgctype_array as $scwarr) {
    foreach ($stype_array as $styarr) {
        $scwt_footer .= '<td align="center">' . (isset($tscwt_cnt[$scwarr][$styarr]) ? $tscwt_cnt[$scwarr][$styarr] : 0) . '</td>';
    }
}
$semiconfwork_str .= '<tr style="background-color:#eeeeee;font-size:14px;font-weight:bold;border-top:4px solid #cccccc;"><td>Total</td>' . $scwt_footer . '</tr></table>';
?>

                <div class="col-sm-12">
                    <section class="panel">
                        <div class="panel-body progress-panel">
                            <div class="task-progress"><h1>Publications</h1></div>
                            <?PHP echo $publication_str; ?>
                        </div>
                    </section>
                </div>

                <div class="col-sm-12">
                    <section class="panel">
                        <div class="panel-body progress-panel">
                            <div class="task-progress"><h1>Seminar</h1></div>
                            <?PHP echo $semiconfwork_str; ?>
                        </div>
                    </section>
                </div>

            </div>
        </section>
    </section>
</section>
<span id="update_script"></span>
<?= $basic_js_details_array['basic']; ?>
<?PHP if (!empty($cis_student_announcements)) { ?>
<!-- Phase 8D: student announcement popup (announcement_tb) - vanilla JS/CSS only, no new dependency (student portal uses Bootstrap 3 + jQuery; kept fully independent of it to avoid any collision). -->
<style>
#cisStudentAnnouncementOverlay { display:flex; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:99999; align-items:center; justify-content:center; }
#cisStudentAnnouncementModal { background:#fff; border-radius:4px; max-width:520px; width:92%; max-height:85vh; overflow-y:auto; box-shadow:0 4px 18px rgba(0,0,0,0.3); }
.cisStudentAnnouncementHeader { display:flex; align-items:center; justify-content:space-between; padding:14px 18px; border-bottom:1px solid #e5e5e5; }
.cisStudentAnnouncementHeader h4 { margin:0; font-size:18px; }
.cisStudentAnnouncementClose { background:none; border:none; font-size:22px; line-height:1; cursor:pointer; color:#666; padding:0 4px; }
.cisStudentAnnouncementClose:hover { color:#000; }
.cisStudentAnnouncementBody { padding:16px 18px; }
.cisStudentAnnouncementBody h5 { margin-top:0; }
.cisStudentAnnouncementBody p { white-space:pre-wrap; word-wrap:break-word; }
.cisStudentAnnouncementAttachment img { max-width:100%; max-height:300px; display:block; margin-top:10px; }
.cisStudentAnnouncementAttachment { margin-top:10px; }
.cisStudentAnnouncementFooter { display:flex; align-items:center; justify-content:space-between; padding:12px 18px; border-top:1px solid #e5e5e5; }
.cisStudentAnnouncementNav button { background:#f2f2f2; border:1px solid #ccc; border-radius:3px; padding:5px 12px; cursor:pointer; }
.cisStudentAnnouncementNav button:disabled { opacity:0.5; cursor:default; }
.cisStudentAnnouncementNav span { margin:0 10px; font-size:13px; color:#555; }
.cisStudentAnnouncementPdfBtn { display:inline-block; margin-left:8px; padding:4px 10px; background:#337100; color:#fff !important; text-decoration:none; border-radius:3px; font-size:13px; }
</style>
<div id="cisStudentAnnouncementOverlay">
  <div id="cisStudentAnnouncementModal" role="dialog" aria-labelledby="cisStudentAnnouncementTitle">
    <div class="cisStudentAnnouncementHeader">
      <h4 id="cisStudentAnnouncementTitle">Announcement</h4>
      <button type="button" class="cisStudentAnnouncementClose" id="cisStudentAnnouncementCloseBtn" aria-label="Close">&times;</button>
    </div>
    <div class="cisStudentAnnouncementBody">
<?PHP
$cis_ann_count = count($cis_student_announcements);
for ($cis_ann_i = 0; $cis_ann_i < $cis_ann_count; $cis_ann_i++) {
    $cis_ann = $cis_student_announcements[$cis_ann_i];
    $cis_ann_title = htmlspecialchars($cis_ann['title'], ENT_QUOTES, 'UTF-8');
    $cis_ann_message = nl2br(htmlspecialchars($cis_ann['message'], ENT_QUOTES, 'UTF-8'));
    $cis_ann_display = ($cis_ann_i === 0) ? '' : ' style="display:none;"';
?>
      <div class="cisStudentAnnouncementItem"<?PHP echo $cis_ann_display; ?> data-cis-ann-index="<?PHP echo $cis_ann_i; ?>">
        <h5><?PHP echo $cis_ann_title; ?></h5>
        <p><?PHP echo $cis_ann_message; ?></p>
<?PHP
    // attachment_path is only ever the randomized filename Phase 8B's
    // upload handler generated (no path separators, no user input) -
    // rebuilt into a path under files/announcement/ only, never trusted
    // as a full path from anywhere else.
    $cis_ann_attach_path = $cis_ann['attachment_path'];
    if ($cis_ann_attach_path
        && strpos($cis_ann_attach_path, '/') === false
        && strpos($cis_ann_attach_path, '\\') === false
        && strpos($cis_ann_attach_path, '..') === false) {
        $cis_ann_attach_url = '../files/announcement/' . rawurlencode($cis_ann_attach_path);
        $cis_ann_attach_name = htmlspecialchars((string)$cis_ann['attachment_name'], ENT_QUOTES, 'UTF-8');
        if ($cis_ann['attachment_type'] === 'image') {
?>
        <div class="cisStudentAnnouncementAttachment">
          <img src="<?PHP echo $cis_ann_attach_url; ?>" alt="<?PHP echo $cis_ann_attach_name; ?>">
        </div>
<?PHP
        } elseif ($cis_ann['attachment_type'] === 'pdf') {
?>
        <div class="cisStudentAnnouncementAttachment">
          <span>&#128196; <?PHP echo $cis_ann_attach_name; ?></span>
          <a href="<?PHP echo $cis_ann_attach_url; ?>" target="_blank" rel="noopener" class="cisStudentAnnouncementPdfBtn">View PDF</a>
        </div>
<?PHP
        }
    }
?>
      </div>
<?PHP } ?>
    </div>
    <div class="cisStudentAnnouncementFooter">
<?PHP if ($cis_ann_count > 1) { ?>
      <div class="cisStudentAnnouncementNav">
        <button type="button" id="cisStudentAnnPrev">Previous</button>
        <span id="cisStudentAnnPosition">1 / <?PHP echo $cis_ann_count; ?></span>
        <button type="button" id="cisStudentAnnNext">Next</button>
      </div>
<?PHP } else { ?>
      <div></div>
<?PHP } ?>
      <button type="button" class="cisStudentAnnouncementPdfBtn" style="background:#666;" id="cisStudentAnnouncementCloseBtn2">Close</button>
    </div>
  </div>
</div>
<script>
(function () {
    var overlay = document.getElementById('cisStudentAnnouncementOverlay');
    if (!overlay) { return; }
    var items = overlay.querySelectorAll('.cisStudentAnnouncementItem');
    var current = 0;
    var posEl = document.getElementById('cisStudentAnnPosition');

    function showItem(idx) {
        for (var i = 0; i < items.length; i++) {
            items[i].style.display = (i === idx) ? '' : 'none';
        }
        if (posEl) { posEl.textContent = (idx + 1) + ' / ' + items.length; }
    }

    function closeOverlay() {
        overlay.parentNode.removeChild(overlay);
    }

    var prevBtn = document.getElementById('cisStudentAnnPrev');
    var nextBtn = document.getElementById('cisStudentAnnNext');
    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            current = (current - 1 + items.length) % items.length;
            showItem(current);
        });
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            current = (current + 1) % items.length;
            showItem(current);
        });
    }

    var closeBtn1 = document.getElementById('cisStudentAnnouncementCloseBtn');
    var closeBtn2 = document.getElementById('cisStudentAnnouncementCloseBtn2');
    if (closeBtn1) { closeBtn1.addEventListener('click', closeOverlay); }
    if (closeBtn2) { closeBtn2.addEventListener('click', closeOverlay); }
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) { closeOverlay(); }
    });
})();
</script>
<?PHP } ?>
</body>
</html>