<?PHP
/*
 * CIS HRMS - getAttendance() shadow-comparison harness (TEMPORARY).
 *
 * This file implements NOTHING that runs by default. It exists only to
 * prove, for real production data, whether a prefetch-batched version of
 * getAttendance() (staff_attendance.php:511) produces byte-identical
 * results to the original per-staff-query version.
 *
 * getAttendance() itself is NOT modified. This file only reads.
 *
 * Enable with:  CIS_SHADOW_ATTENDANCE_COMPARE=1 (env var), or by defining
 * the constant CIS_SHADOW_ATTENDANCE_COMPARE=true before including this
 * file. Default is OFF - including this file does nothing unless a caller
 * explicitly invokes cis_shadow_run_batch_test().
 *
 * The batched path never overwrites application behavior: the original
 * getAttendance() result is always what gets used/returned by any caller
 * that opts into comparison via cis_shadow_compare_one().
 */

if (!function_exists('cis_shadow_enabled')) {
    function cis_shadow_enabled() {
        if (defined('CIS_SHADOW_ATTENDANCE_COMPARE') && CIS_SHADOW_ATTENDANCE_COMPARE) return true;
        $env = getenv('CIS_SHADOW_ATTENDANCE_COMPARE');
        return $env === '1' || $env === 'true';
    }
}

/* ---------------------------------------------------------------------
 * Comma-separated staff_id matcher - proven equivalent (design report
 * Step 6) to:
 *   staff_id = 'X' OR staff_id LIKE 'X,%' OR staff_id LIKE '%,X' OR staff_id LIKE '%,X,%'
 * via explode(',', $stored) + in_array($needle, $tokens, true).
 * --------------------------------------------------------------------- */
if (!function_exists('cis_shadow_staff_id_matches')) {
    function cis_shadow_staff_id_matches($storedValue, $needle) {
        if ($storedValue === null || $storedValue === '') return false;
        $tokens = explode(',', (string)$storedValue);
        return in_array((string)$needle, $tokens, true);
    }
}

/* ---------------------------------------------------------------------
 * Prefetch structures for ONE attendance date. Every query here is the
 * SAME query the original code runs per-staff, just fetching ALL rows
 * for the date once instead of once per staff. Matching against a given
 * staff_id happens in PHP afterward using cis_shadow_staff_id_matches().
 * --------------------------------------------------------------------- */
if (!function_exists('cis_shadow_prefetch_for_date')) {
    function cis_shadow_prefetch_for_date($att_date) {
        $db = $GLOBALS["__CIS_MYSQLI"];
        $prefetch = array();
        $prefetch['query_count'] = 0;

        // 1. staff_att_working - exact same WHERE, minus the staff_id
        //    equality (fetched for ALL staff on this date, keyed by sid).
        $prefetch['working_by_sid'] = array();
        $r = mysqli_query($db, "SELECT id, staff_id FROM staff_att_working WHERE del=1 AND att_date='" . mysqli_real_escape_string($db, $att_date) . "'");
        $prefetch['query_count']++;
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['working_by_sid'][(string)$row['staff_id']] = true;
            }
        }

        // 2. calendar_tb - single row for the date, identical query.
        $r = mysqli_query($db, "SELECT academic_events, comments, academic_category FROM calendar_tb WHERE academic_date='" . mysqli_real_escape_string($db, $att_date) . "' AND del=1");
        $prefetch['query_count']++;
        $prefetch['calendar_row'] = $r ? mysqli_fetch_assoc($r) : null;

        // 3. staff_profile_tb.job_category - fetched for ALL staff at once
        //    (this is the "redundant re-fetch" identified in the design;
        //    batching it here still counts as one query instead of N).
        $prefetch['job_category_by_sid'] = array();
        $prefetch['bio_id_by_sid'] = array();
        $r = mysqli_query($db, "SELECT id, job_category, staff_bio_id FROM staff_profile_tb");
        $prefetch['query_count']++;
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['job_category_by_sid'][(string)$row['id']] = $row['job_category'];
                $prefetch['bio_id_by_sid'][(string)$row['id']] = $row['staff_bio_id'];
            }
        }

        // 4/5. staff_att_transport_tb arrival + departure - fetch all rows
        //    for the date, match staff membership in PHP.
        $prefetch['transport_rows'] = array();
        $r = mysqli_query($db, "SELECT arrival_staff, arrival_time, departure_staff, departure_time FROM staff_att_transport_tb WHERE attendance_date='" . mysqli_real_escape_string($db, $att_date) . "' AND del=1");
        $prefetch['query_count']++;
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['transport_rows'][] = $row;
            }
        }

        // 6. staff_att_override + config - date-scoped, group-scoped only
        //    (not staff-filtered in SQL today either - matches original).
        $prefetch['override_rows'] = array();
        $r = @mysqli_query($db, "SELECT A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') AS days FROM staff_att_override AS A INNER JOIN staff_att_override_config AS B ON A.ref_id=B.id WHERE A.del=1 AND B.del=1 AND A.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND A.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' AND B.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND B.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' GROUP BY A.att_group ORDER BY A.att_group ASC");
        $prefetch['query_count']++;
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['override_rows'][] = $row;
            }
        }

        // 7/8. staff_hroster + config - date-scoped, staff_id_like applied
        //    in PHP against the raw staff_id column of each row.
        $prefetch['hroster_rows'] = array();
        $r = mysqli_query($db, "SELECT A.staff_id, A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') AS days FROM staff_hroster AS A INNER JOIN staff_hroster_config AS B ON A.ref_id=B.id WHERE A.del=1 AND B.del=1 AND A.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND A.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' AND B.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND B.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' GROUP BY A.att_group ORDER BY A.att_group ASC");
        $prefetch['query_count']++;
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['hroster_rows'][] = $row;
            }
        }

        // 9. staff_att_time - date-scoped default schedule rows.
        $prefetch['att_time_rows'] = array();
        $r = mysqli_query($db, "SELECT A.staff_id, A.from_time, A.to_time, GROUP_CONCAT(A.days SEPARATOR ',') AS days FROM staff_att_time AS A WHERE A.del=1 AND A.from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND A.to_date>='" . mysqli_real_escape_string($db, $att_date) . "' GROUP BY A.att_group ORDER BY A.att_group ASC");
        $prefetch['query_count']++;
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['att_time_rows'][] = $row;
            }
        }

        // 10. staff_att_comp - date-scoped, keyed exactly by staff_id
        //     (this one is a true 1:1 key, no comma-pattern in original).
        $prefetch['comp_by_sid'] = array();
        $r = mysqli_query($db, "SELECT staff_id, from_time, to_time, comp_date FROM staff_att_comp WHERE del=1 AND att_date='" . mysqli_real_escape_string($db, $att_date) . "'");
        $prefetch['query_count']++;
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['comp_by_sid'][(string)$row['staff_id']] = $row;
            }
        }

        // Payroll grace-period config - small, bounded set, keyed by payroll_id.
        $prefetch['grace_rows'] = array();
        $r = mysqli_query($db, "SELECT payroll_id, grace_time, from_date, to_date FROM basic_setup_payroll_graceperiod WHERE del=1 AND from_date<='" . mysqli_real_escape_string($db, $att_date) . "' AND to_date>='" . mysqli_real_escape_string($db, $att_date) . "' ORDER BY from_date DESC");
        $prefetch['query_count']++;
        if ($r) {
            while (($row = mysqli_fetch_assoc($r)) !== null && $row !== false) {
                $prefetch['grace_rows'][] = $row;
            }
        }

        // Biometric punch table name is quarter-specific - resolved once
        // per date, not per staff. Punch rows are still fetched per-staff
        // inside the shadow function below (bio_id lookups are cheap and
        // this file does not change getBiomericAtt()'s own behavior).
        $prefetch['punch_table'] = 'punchtimedetails_' . date('Y', strtotime($att_date)) . ceil(date('m', strtotime($att_date)) / 4);

        return $prefetch;
    }
}

/* ---------------------------------------------------------------------
 * Shadow version of getAttendance(). Mirrors staff_attendance.php:511
 * line-for-line in control flow; the only difference is that every
 * per-staff SQL query is replaced by a lookup into $prefetch, using
 * cis_shadow_staff_id_matches() wherever the original used the
 * staff_id='X' OR ... LIKE ... chain.
 *
 * getBiomericAtt() and getManualAtt() (and the special-day-override
 * lookup) are called UNCHANGED from staff_attendance.php - this shadow
 * does not attempt to batch those in this pass, matching the design
 * report's scope (they were flagged but not required for the harness).
 * --------------------------------------------------------------------- */
if (!function_exists('getAttendance_batched_shadow')) {
    function getAttendance_batched_shadow($sid, $staff_id, $att_date, $late_permission, $att_type, $prefetch) {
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
            if ($trans_ftime === '' && cis_shadow_staff_id_matches($trow['arrival_staff'], $staff_id) && $trow['arrival_time'] && $trow['arrival_time'] != '00:00:00') {
                $trans_ftime = $trow['arrival_time'];
            }
            if ($trans_ttime === '' && cis_shadow_staff_id_matches($trow['departure_staff'], $staff_id) && $trow['departure_time'] && $trow['departure_time'] != '00:00:00') {
                $trans_ttime = $trow['departure_time'];
            }
        }
        // NOTE: original uses mysqli_fetch_array on an ORDER-less SELECT,
        // i.e. "first row MySQL returns" - since neither query has an
        // ORDER BY, row order is not guaranteed by SQL semantics in either
        // version; this is flagged as a known non-determinism inherited
        // from the original code, not introduced by the shadow.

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
                if (cis_shadow_staff_id_matches($hrow['staff_id'], $sid)) $hr_matches[] = $hrow;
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
                    if (cis_shadow_staff_id_matches($arow['staff_id'], $sid)) $at_matches[] = $arow;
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

/* ---------------------------------------------------------------------
 * Masking helper - never log raw staff IDs.
 * --------------------------------------------------------------------- */
if (!function_exists('cis_shadow_mask_id')) {
    function cis_shadow_mask_id($id) {
        return substr(md5('cis_shadow_salt_' . (string)$id), 0, 10);
    }
}

/* ---------------------------------------------------------------------
 * Compare one staff/date. Returns array with match flag + diff.
 * Never modifies application state. $original is always what a real
 * caller would use - this function only reports, it does not decide.
 * --------------------------------------------------------------------- */
if (!function_exists('cis_shadow_compare_one')) {
    function cis_shadow_compare_one($sid, $staff_id, $att_date, $late_permission, $att_type, $prefetch) {
        $fields = array('s','m','e','total','mt','et','mpu','epu','cmd','time','frmtime','totime','swork','h_str');

        $q_before = cis_shadow_query_count();
        $original = getAttendance($sid, $staff_id, $att_date, $late_permission, $att_type);
        $q_after_original = cis_shadow_query_count();

        $shadow = getAttendance_batched_shadow($sid, $staff_id, $att_date, $late_permission, $att_type, $prefetch);
        $q_after_shadow = cis_shadow_query_count();

        $diff = array();
        foreach ($fields as $f) {
            $ov = $original[$f] ?? null;
            $sv = $shadow[$f] ?? null;
            if ($ov !== $sv) {
                $diff[$f] = array('original' => $ov, 'shadow' => $sv);
            }
        }

        return array(
            'match' => count($diff) === 0,
            'diff' => $diff,
            'staff_hash' => cis_shadow_mask_id($sid),
            'date' => $att_date,
            'original_query_delta' => $q_after_original - $q_before,
            'shadow_query_delta' => $q_after_shadow - $q_after_original,
        );
    }
}

/* ---------------------------------------------------------------------
 * DB query counter (uses SHOW GLOBAL STATUS LIKE 'Questions', same
 * technique used throughout this project's performance investigation).
 * --------------------------------------------------------------------- */
if (!function_exists('cis_shadow_query_count')) {
    function cis_shadow_query_count() {
        $r = mysqli_query($GLOBALS["__CIS_MYSQLI"], "SHOW GLOBAL STATUS LIKE 'Questions'");
        $row = mysqli_fetch_assoc($r);
        return (int)$row['Value'];
    }
}

/* ---------------------------------------------------------------------
 * Controlled batch test entry point. NOT auto-invoked by any page.
 * Must be called explicitly (e.g. from a CLI script) with a specific
 * date and staff list. Runs entirely read-only against real data.
 * --------------------------------------------------------------------- */
if (!function_exists('cis_shadow_run_batch_test')) {
    function cis_shadow_run_batch_test($att_date, $staff_rows, $late_permission, $att_type = 'actual') {
        if (!cis_shadow_enabled()) {
            return array('error' => 'CIS_SHADOW_ATTENDANCE_COMPARE is not enabled');
        }

        $start = microtime(true);
        $q_start = cis_shadow_query_count();

        $prefetch = cis_shadow_prefetch_for_date($att_date);

        $results = array();
        $matches = 0;
        $mismatches = 0;
        $mismatch_details = array();
        $orig_query_total = 0;
        $shadow_query_total = 0;

        foreach ($staff_rows as $row) {
            $sid = $row['id'];
            $staff_id = $row['staff_id'];
            $cmp = cis_shadow_compare_one($sid, $staff_id, $att_date, $late_permission, $att_type, $prefetch);
            $orig_query_total += $cmp['original_query_delta'];
            $shadow_query_total += $cmp['shadow_query_delta'];
            if ($cmp['match']) {
                $matches++;
            } else {
                $mismatches++;
                $mismatch_details[] = $cmp;
            }
        }

        $elapsed = microtime(true) - $start;
        $q_end = cis_shadow_query_count();

        return array(
            'staff_count' => count($staff_rows),
            'exact_matches' => $matches,
            'mismatches' => $mismatches,
            'mismatch_details' => $mismatch_details,
            'original_query_count' => $orig_query_total,
            'shadow_query_count' => $shadow_query_total + $prefetch['query_count'],
            'prefetch_query_count' => $prefetch['query_count'],
            'total_query_count_delta' => $q_end - $q_start,
            'execution_time_seconds' => round($elapsed, 4),
        );
    }
}
