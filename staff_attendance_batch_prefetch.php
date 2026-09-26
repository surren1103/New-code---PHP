<?PHP
/*
 * CIS HRMS - production batched-prefetch implementation for getAttendance().
 *
 * Only active when CIS_BATCH_ATTENDANCE=1 (see staff_attendance.php).
 * This mirrors getAttendance_original() (staff_attendance.php) line-for-line
 * in control flow. The only difference is that date-level data (schedule
 * rows, calendar row, transport rows, overrides, roster, staff_att_time,
 * compensation rows, job_category/bio_id) is fetched once per att_date via
 * cis_batch_prefetch_for_date() instead of once per staff member.
 *
 * getBiomericAtt() and getManualAtt() (and the special-day-override lookup)
 * are called UNCHANGED - not batched in this pass, matching the validated
 * shadow design (biometric batching was explicitly deferred as lower
 * confidence; correctness was prioritized over maximum query reduction).
 *
 * Comma-separated staff_id matching uses cis_batch_staff_id_matches(),
 * proven equivalent to:
 *   staff_id = 'X' OR staff_id LIKE 'X,%' OR staff_id LIKE '%,X' OR staff_id LIKE '%,X,%'
 * via explode(',', $stored) + in_array($needle, $tokens, true).
 */

if (!function_exists('cis_batch_staff_id_matches')) {
    function cis_batch_staff_id_matches($storedValue, $needle) {
        if ($storedValue === null || $storedValue === '') return false;
        $tokens = explode(',', (string)$storedValue);
        return in_array((string)$needle, $tokens, true);
    }
}

if (!function_exists('cis_batch_prefetch_for_date')) {
    function cis_batch_prefetch_for_date($att_date) {
        $db = $GLOBALS["__CIS_MYSQLI"];
        $prefetch = array();

        // 1. staff_att_working - all staff for this date.
        $prefetch['working_by_sid'] = array();
        $r = mysqli_query($db, "SELECT id, staff_id FROM staff_att_working WHERE del=1 AND att_date='" . mysqli_real_escape_string($db, $att_date) . "'");
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['working_by_sid'][(string)$row['staff_id']] = true;
            }
        }

        // 2. calendar_tb - single row for the date.
        $r = mysqli_query($db, "SELECT academic_events, comments, academic_category FROM calendar_tb WHERE academic_date='" . mysqli_real_escape_string($db, $att_date) . "' AND del=1");
        $prefetch['calendar_row'] = $r ? mysqli_fetch_assoc($r) : null;

        // 3. staff_profile_tb job_category + bio_id for all staff.
        $prefetch['job_category_by_sid'] = array();
        $prefetch['bio_id_by_sid'] = array();
        $r = mysqli_query($db, "SELECT id, job_category, staff_bio_id FROM staff_profile_tb");
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['job_category_by_sid'][(string)$row['id']] = $row['job_category'];
                $prefetch['bio_id_by_sid'][(string)$row['id']] = $row['staff_bio_id'];
            }
        }

        // 4/5. staff_att_transport_tb arrival + departure rows for the date.
        $prefetch['transport_rows'] = array();
        $r = mysqli_query($db, "SELECT arrival_staff, arrival_time, departure_staff, departure_time FROM staff_att_transport_tb WHERE attendance_date='" . mysqli_real_escape_string($db, $att_date) . "' AND del=1");
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['transport_rows'][] = $row;
            }
        }

        // 6. staff_att_override + config - date-scoped (not staff-filtered
        //    in the original SQL either).
        $prefetch['override_rows'] = array();
        $r = @mysqli_query($db, "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') AS days FROM staff_att_override AS A INNER JOIN staff_att_override_config AS B ON A.ref_id=B.id WHERE A.del=1 AND B.del=1 AND A.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND A.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' AND B.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND B.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' GROUP BY A.att_group ORDER BY A.att_group ASC");
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['override_rows'][] = $row;
            }
        }

        // 7/8. staff_hroster + config - date-scoped, staff_id matched in PHP.
        $prefetch['hroster_rows'] = array();
        $r = mysqli_query($db, "SELECT A.staff_id, A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') AS days FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id WHERE A.del=1 AND B.del=1 AND A.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND A.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' AND B.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND B.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' GROUP BY A.att_group ORDER BY A.att_group ASC");
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['hroster_rows'][] = $row;
            }
        }

        // 9. staff_att_time - date-scoped default schedule rows.
        $prefetch['att_time_rows'] = array();
        $r = mysqli_query($db, "SELECT A.staff_id, A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') AS days FROM staff_att_time AS A WHERE A.del=1 AND A.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND A.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' GROUP BY A.att_group ORDER BY A.att_group ASC");
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['att_time_rows'][] = $row;
            }
        }

        // 10. staff_att_comp - date-scoped, keyed by staff_id (1:1, no comma pattern).
        $prefetch['comp_by_sid'] = array();
        $r = mysqli_query($db, "SELECT staff_id, from_time, to_time, comp_date FROM staff_att_comp WHERE del=1 AND att_date='" . mysqli_real_escape_string($db, $att_date) . "'");
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['comp_by_sid'][(string)$row['staff_id']] = $row;
            }
        }

        return $prefetch;
    }
}

if (!function_exists('getAttendance_batched')) {
    function getAttendance_batched($sid, $staff_id, $att_date, $late_permission, $att_type, $prefetch) {
        $f_results = array();

        $schedule_type = $late_permission['o']['day_type'];
        $schedule_working = 1;
        if ($schedule_type == 1) {
            $schedule_working = isset($prefetch['working_by_sid'][(string)$sid]) ? 1 : 0;
        }

        $attendance_day = strtolower(date('l', strtotime($att_date)));
        $attendance_status = array('', '', '');

        $row_academic_aca = $prefetch['calendar_row'];
        $academic_events1 = $row_academic_aca['academic_events'] ?? null;
        $academic_comments = $row_academic_aca['comments'] ?? null;
        $academic_category = $row_academic_aca['academic_category'] ?? null;
        $academic_events = strtolower(substr($academic_events1 ?? '', 0, 7));
        $category_contain = 0;
        if ($academic_category) {
            $job_category = $prefetch['job_category_by_sid'][(string)$sid] ?? null;
            $academic_category_array = explode(',,,', $academic_category);
            if (in_array($job_category, $academic_category_array) == true) $category_contain = 1;
        } else {
            $category_contain = 1;
        }

        $academic_events_str = '';
        if ($academic_events == 'holiday' && $category_contain == 1) {
            $academic_events_tmp = explode('-', $academic_events1);
            $academic_events_str = substr($academic_events_tmp[0], 0, 1);
            if ($academic_events_tmp[1] ?? null) $academic_events_str .= substr($academic_events_tmp[1], 0, 1);
        }

        $trans_ftime = $trans_ttime = '';
        foreach ($prefetch['transport_rows'] as $trow) {
            if ($trans_ftime === '' && cis_batch_staff_id_matches($trow['arrival_staff'], $staff_id) && $trow['arrival_time'] && $trow['arrival_time'] != '00:00:00') {
                $trans_ftime = $trow['arrival_time'];
            }
            if ($trans_ttime === '' && cis_batch_staff_id_matches($trow['departure_staff'], $staff_id) && $trow['departure_time'] && $trow['departure_time'] != '00:00:00') {
                $trans_ttime = $trow['departure_time'];
            }
        }

        $override_matched = 0;
        @include_once(__DIR__ . "/staff_special_day_override_more.php");
        if (function_exists('get_special_day_override')) {
            $special_day_timing = @get_special_day_override(date('Y-m-d', strtotime($att_date)));
            if ($special_day_timing && isset($special_day_timing['in_time']) && isset($special_day_timing['out_time'])) {
                $attendance_status = array('W', $special_day_timing['in_time'], $special_day_timing['out_time']);
                $override_matched = 1;
            }
        }

        if ($override_matched == 0) {
            foreach ($prefetch['override_rows'] as $row_ov) {
                $ov_day_list = explode(',', strtolower($row_ov['days']));
                if (in_array($attendance_day, $ov_day_list) == true) {
                    $attendance_status = array('W', $row_ov['from_time'], $row_ov['to_time']);
                    $override_matched = 1;
                }
            }
        }

        $from_time = $to_time = null;
        if ($override_matched == 0) {
            $hr_matches = array();
            foreach ($prefetch['hroster_rows'] as $hrow) {
                if (cis_batch_staff_id_matches($hrow['staff_id'], $sid)) $hr_matches[] = $hrow;
            }
            if (count($hr_matches) > 0) {
                $hstatus = 0;
                foreach ($hr_matches as $row_hr) {
                    $from_time = $row_hr['from_time'];
                    $to_time = $row_hr['to_time'];
                    $att_day_list = explode(',', strtolower($row_hr['days']));
                    if (in_array($attendance_day, $att_day_list) == true) {
                        if ($trans_ftime) $from_time = $trans_ftime;
                        if ($trans_ttime) $to_time = $trans_ttime;
                        $attendance_status = array('W', $from_time, $to_time);
                        $hstatus = 1;
                    }
                }
                if ($hstatus == 0) $attendance_status[0] = 'H';
            } elseif ((($academic_events == 'working' && $category_contain == 1) || ($academic_events == 'holiday' && $category_contain == 0)) && $schedule_working == 1) {
                $at_matches = array();
                foreach ($prefetch['att_time_rows'] as $arow) {
                    if (cis_batch_staff_id_matches($arow['staff_id'], $sid)) $at_matches[] = $arow;
                }
                if (count($at_matches) > 0) {
                    $hstatus = 0;
                    foreach ($at_matches as $row_hr) {
                        $from_time = $row_hr['from_time'];
                        $to_time = $row_hr['to_time'];
                        $att_day_list = explode(',', strtolower($row_hr['days']));
                        if (in_array($attendance_day, $att_day_list) == true) {
                            if ($trans_ftime) $from_time = $trans_ftime;
                            if ($trans_ttime) $to_time = $trans_ttime;
                            $attendance_status = array('W', $from_time, $to_time);
                            $hstatus = 1;
                        }
                    }
                    if ($hstatus == 0) $attendance_status[0] = 'H';
                } else {
                    $attendance_status[0] = 'H';
                }
            } else {
                $attendance_status[0] = 'H';
            }
        }

        $att_results = array();
        $att_status = '';
        $m_flag = '';
        $e_flag = '';
        $total_days = array('m' => 0, 'e' => 0);
        $matt_results = array();
        if ($attendance_status[0] == 'W') {
            $att_comp = $att_date;
            $comp_row = $prefetch['comp_by_sid'][(string)$sid] ?? null;
            if ($comp_row) {
                $from_time = $comp_row['from_time'];
                $to_time = $comp_row['to_time'];
                $att_comp = $comp_row['comp_date'];
                if ($trans_ftime) $from_time = $trans_ftime;
                if ($trans_ttime) $to_time = $trans_ttime;
                $attendance_status = array('W', $from_time, $to_time);
            }
            // getBiomericAtt() and getManualAtt() intentionally called
            // UNCHANGED (not batched in this pass - see file header).
            $att_results = getBiomericAtt($sid, $staff_id, $att_comp, $late_permission, $attendance_status);
            $m_flag = $att_results['m'];
            $e_flag = $att_results['e'];
            $total_days['m'] = 0.5;
            $total_days['e'] = 0.5;
            $matt_results = $total_days;
            $matt_results['tc'] = $total_days['m'] + $total_days['e'];
        }

        if (strtolower($att_type) != 'actual') {
            $matt_results = array();
            $matt_results = getManualAtt($sid, $staff_id, $att_date, $total_days);
            if ($matt_results['m']) $m_flag = $matt_results['m'];
            if ($matt_results['e']) $e_flag = $matt_results['e'];
        }
        if ($m_flag != '' || $e_flag != '') {
            $att_status = call_attendance_report($m_flag, $e_flag);
        } else {
            $att_status = $attendance_status[0];
        }

        $f_results['s'] = $att_status;
        $f_results['m'] = $m_flag;
        $f_results['e'] = $e_flag;
        $f_results['total'] = $matt_results['tc'] ?? null;
        $f_results['mt'] = $att_results['mt'] ?? '';
        $f_results['et'] = $att_results['et'] ?? '';
        $f_results['mpu'] = $att_results['mpu'] ?? '';
        $f_results['epu'] = $att_results['epu'] ?? '';
        $f_results['cmd'] = $academic_comments;
        $f_results['time'] = $attendance_status;
        $f_results['frmtime'] = $from_time;
        $f_results['totime'] = $to_time;
        $f_results['swork'] = $matt_results;
        $f_results['h_str'] = $academic_events_str;

        if (!isset($f_results['s'])) $f_results['s'] = '';
        if (!isset($f_results['m'])) $f_results['m'] = '';
        if (!isset($f_results['e'])) $f_results['e'] = '';
        if (!isset($f_results['mt'])) $f_results['mt'] = '';
        if (!isset($f_results['et'])) $f_results['et'] = '';

        return $f_results;
    }
}
