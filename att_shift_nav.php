<?PHP
/*
 * Common navigation of the Shift Scheduling pages (Staff Att. > Shift Scheduling): Shift Allocation (monthly Duty Planning) and Staff Shift,
 * plus a separate "Shift Master" link for maintaining shift timings. Each page echoes cis_shift_nav(basename(__FILE__)) - the page is
 * identified by its own file name, never by request values. Shift Groups and Rotation Patterns are no longer used: they are never linked,
 * and their own pages (still reachable by their address) only show themselves as the current page.
 *
 * Access: the current page is always shown (its own gate has already let the account in); every other page is linked only when
 * cis_admin_page_allowed($page, true) allows it - the same strict rule that page applies itself - so no link leads to a refusal. With its
 * menu row switched off (database update 013) the Shift Master passes only for 'Global' accounts.
 * Needs page_gate.php (required by every Shift Scheduling page before this file).
 */
require_once(__DIR__ . '/page_gate.php');

if (!function_exists('cis_shift_nav')) {
    function cis_shift_nav($current)
    {
        $main = array(
            'att_shift_allocation.php' => 'Shift Allocation',
            'att_staff_shift.php'      => 'Staff Shift',
        );
        $legacy = array(
            'att_shift_group.php'      => 'Shift Groups',
            'att_shift_pattern.php'    => 'Rotation Patterns',
        );
        $tools = array(
            'att_shift_master.php'     => 'Shift Master',
        );
        $current = (string)$current;
        if (!isset($main[$current]) && !isset($legacy[$current]) && !isset($tools[$current])) return '';
        $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
        $link = function ($page, $label, $cls) use ($e, $current) {
            if ($page === $current) return '<a class="btn btn-sm shn-on' . $cls . '" href="' . $e($page) . '" aria-current="page">' . $e($label) . '</a>';
            if (cis_admin_page_allowed($page, true)) return '<a class="btn btn-sm shn-link' . $cls . '" href="' . $e($page) . '">' . $e($label) . '</a>';
            return '';
        };
        $out = '<nav class="shn-nav" aria-label="Shift scheduling">';
        foreach ($main as $page => $label) $out .= $link($page, $label, '');
        if (isset($legacy[$current])) $out .= $link($current, $legacy[$current], '');
        foreach ($tools as $page => $label) $out .= $link($page, $label, ' shn-tool');
        return $out . '</nav>';
    }
}
