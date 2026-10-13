<?PHP
/*
 * Staff Report - "Staff Transport Details" fields, shared by the print page (staff_profile_export_more.php) and the Excel export (staff_profile_export_xls.php).
 * READ ONLY. The report stays one row per staff member; the transport values of a staff member are looked up in a map that is loaded ONCE per report, and only when
 * at least one transport field was chosen.
 *
 * Data (verified against the schema and the Staff Transport Setup page):
 *   staff_transport_setup_tb   one row per allocation: staff_id = staff_profile_tb.id (text), enable_disable, bus_no (= transport_tb.transport_number), trip_no,
 *                              stoping_name (= transport_stopping_tb.id, text), journey_up (Pickup), journey_down (Drop), journey_discontinue, disc_date, del
 *   transport_tb               vehicle: transport_type, reg_number, transport_route        (matched on transport_number, del=1)
 *   transport_stopping_tb      stop: stopping_name, stopping_km                             (matched on id, del=1)
 *   transport_fee_tb           fee per STOPPING POINT: fee_amount (text)                    (matched on stop_id, del=1)
 * If a bus or a stop appears on more than one active master row, the first row (lowest id) is used, the same row the salary statement reads for the fee.
 *
 * A staff member with several active allocations gets "; "-separated values in allocation-id order; the Nth value of every transport column belongs to the Nth allocation.
 */

/** the field labels of the group, in display order (the labels travel as a comma separated list: no commas, no & # +) */
function cis_spx_fields()
{
    return array('Transport Facility', 'Transport Status', 'Transport Bus No.', 'Transport Vehicle Type', 'Transport Vehicle Reg. No.', 'Transport Route',
                 'Transport Trip', 'Transport Stopping Point', 'Transport Stopping KM', 'Transport Pickup', 'Transport Drop', 'Transport Stopping Fee');
}

function cis_spx_is_field($label)
{
    return in_array(trim((string)$label), cis_spx_fields(), true);
}

/** true when at least one of the chosen labels is a transport field */
function cis_spx_any($labels)
{
    foreach ((array)$labels as $l) if (cis_spx_is_field($l)) return true;
    return false;
}

/**
 * Load every active allocation once (no per-staff query): array(staff_profile_tb.id => list of allocation arrays in allocation-id order).
 * A bus / stop / fee that does not exist simply leaves its columns blank.
 */
function cis_spx_load($db)
{
    $sql = "SELECT t.id, t.staff_id, t.enable_disable, t.journey_discontinue, t.disc_date, t.bus_no, t.trip_no, t.journey_up, t.journey_down,
                   ts.stopping_name AS stop_name, ts.stopping_km AS stop_km, b.transport_type AS v_type, b.reg_number AS v_reg, b.transport_route AS v_route, f.fee_amount AS fee
            FROM staff_transport_setup_tb t
            LEFT JOIN transport_stopping_tb ts ON ts.id = t.stoping_name AND ts.del = 1
            LEFT JOIN (SELECT transport_number, MIN(id) AS first_id FROM transport_tb WHERE del = 1 GROUP BY transport_number) bf ON bf.transport_number = t.bus_no
            LEFT JOIN transport_tb b ON b.id = bf.first_id
            LEFT JOIN (SELECT stop_id, MIN(id) AS first_id FROM transport_fee_tb WHERE del = 1 GROUP BY stop_id) ff ON ff.stop_id = t.stoping_name
            LEFT JOIN transport_fee_tb f ON f.id = ff.first_id
            WHERE t.del = 1
            ORDER BY t.id ASC";
    $res = mysqli_query($db, $sql);
    $map = array();
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $pk = trim((string)$r['staff_id']);
        if ($pk === '' || !ctype_digit($pk)) continue;                       // an allocation that cannot be tied to a staff record
        $map[(int)$pk][] = $r;
    }
    return $map;
}

/** status text of one allocation */
function cis_spx_status($a)
{
    if ((int)$a['journey_discontinue'] === 1) {
        $d = (string)$a['disc_date'];
        return 'Discontinued' . ($d !== '' && $d !== '0000-00-00' ? ' ' . date('d-m-Y', strtotime($d)) : '');
    }
    return (int)$a['enable_disable'] === 1 ? 'Enabled' : 'Disabled';
}

/** value of ONE field for ONE staff member (plain text; the caller escapes it for HTML or writes it as an Excel text cell) */
function cis_spx_value($map, $staff_pk, $label)
{
    $allocs = isset($map[(int)$staff_pk]) ? $map[(int)$staff_pk] : array();
    if ($label === 'Transport Facility') {
        foreach ($allocs as $a) if ((int)$a['enable_disable'] === 1 && (int)$a['journey_discontinue'] !== 1) return 'Yes';
        return 'No';
    }
    $vals = array();
    foreach ($allocs as $a) {
        switch ($label) {
            case 'Transport Status':            $v = cis_spx_status($a); break;
            case 'Transport Bus No.':           $v = stripslashes((string)$a['bus_no']); break;
            case 'Transport Vehicle Type':      $v = stripslashes((string)$a['v_type']); break;
            case 'Transport Vehicle Reg. No.':  $v = stripslashes((string)$a['v_reg']); break;
            case 'Transport Route':             $v = stripslashes((string)$a['v_route']); break;
            case 'Transport Trip':              $v = (int)$a['trip_no'] > 0 ? (string)(int)$a['trip_no'] : ''; break;
            case 'Transport Stopping Point':    $v = stripslashes((string)$a['stop_name']); break;
            case 'Transport Stopping KM':       $v = (int)$a['stop_km'] > 0 ? (string)(int)$a['stop_km'] : ''; break;
            case 'Transport Pickup':            $v = (int)$a['journey_up'] === 1 ? 'Yes' : 'No'; break;
            case 'Transport Drop':              $v = (int)$a['journey_down'] === 1 ? 'Yes' : 'No'; break;
            case 'Transport Stopping Fee':      $v = trim((string)$a['fee']); break;
            default:                            $v = '';
        }
        $vals[] = trim($v);
    }
    if (!$vals) return '';
    if (!array_filter($vals, function ($x) { return $x !== ''; })) return '';      // every value blank -> a blank cell, not "; "
    return implode('; ', $vals);
}

/** HTML-escape a transport value for the print page. ENT_SUBSTITUTE: bytes that are not valid UTF-8 (legacy latin1 data) show as a replacement character instead of the whole value silently turning into an empty string */
function cis_spx_html($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
