<?PHP
/*
 * Common navigation of the Shift Scheduling pages (Staff Att. > Shift Scheduling): Shift Master, Shift Groups, Rotation Patterns,
 * Shift Allocation, Staff Shift. Each page echoes cis_shift_nav(basename(__FILE__)) - the page is identified by its own file name,
 * never by request values.
 *
 * Access: the current page is always shown (its own gate has already let the account in); every other page is linked only when
 * cis_admin_page_allowed($page, true) allows it - the same strict rule that page applies itself - so no link leads to a refusal.
 * Needs page_gate.php (required by every Shift Scheduling page before this file).
 */
require_once(__DIR__ . '/page_gate.php');

if (!function_exists('cis_shift_nav')) {
    function cis_shift_nav($current)
    {
        $pages = array(
            'att_shift_master.php'     => 'Shift Master',
            'att_shift_group.php'      => 'Shift Groups',
            'att_shift_pattern.php'    => 'Rotation Patterns',
            'att_shift_allocation.php' => 'Shift Allocation',
            'att_staff_shift.php'      => 'Staff Shift',
        );
        $current = (string)$current;
        if (!isset($pages[$current])) return '';
        $e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
        $out = '<nav class="shn-nav" aria-label="Shift scheduling">';
        foreach ($pages as $page => $label) {
            if ($page === $current) {
                $out .= '<a class="btn btn-sm shn-on" href="' . $e($page) . '" aria-current="page">' . $e($label) . '</a>';
            } elseif (cis_admin_page_allowed($page, true)) {
                $out .= '<a class="btn btn-sm shn-link" href="' . $e($page) . '">' . $e($label) . '</a>';
            }
        }
        return $out . '</nav>';
    }
}
