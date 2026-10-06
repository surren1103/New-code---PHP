<?PHP
/*
 * Early page-permission gate for the staff portal (see ../page_gate.php).
 *
 * staff/header.php denies a page the staff member has no right to, but it is
 * required AFTER a page's own POST handler runs. Call cis_staff_page_gate()
 * right after include('widget.php') on pages whose POST handler must not run
 * for denied users. Same rule as staff/header.php, and it never denies more:
 *   - 'Global' accounts always pass; dashboard.php is never gated;
 *   - only basic_st_admin_menu_ui_tb rows header.php would evaluate count
 *     (enabled rows whose main menu sits under a valid category);
 *   - rows flagged staff_menu=1 use a special header.php rule, so they are
 *     left to header.php (no early decision);
 *   - every other row needs an admin_staff_authentication_tb right
 *     (authentication=1) for the logged-in staff, otherwise redirect to
 *     dashboard.php before any output or write.
 */
if (!function_exists('cis_staff_page_allowed')) {
    /**
     * Pure form of the rule below (no redirect): true when the signed-in staff member may use $page.
     * cis_staff_page_gate() and AJAX handlers share it, so every entry point applies the same rule.
     */
    function cis_staff_page_allowed($page)
    {
        if (($_SESSION['empuserauth_login'] ?? '') === 'Global' || $page === 'dashboard.php') {
            return true;
        }
        $db = $GLOBALS["__CIS_MYSQLI"];
        $page = mysqli_real_escape_string($db, $page);
        $menus = mysqli_query($db, "SELECT u2.id, u2.staff_menu FROM basic_st_admin_menu_ui_tb u2 WHERE u2.menu_enable=1 AND u2.sub_menu_link='$page' AND u2.main_menu_name IN (SELECT u1.main_menu_name FROM basic_st_admin_menu_ui_tb u1 WHERE u1.menu_enable=1 AND u1.category_id IN (SELECT id FROM admin_staff_menu_category_tb WHERE del=1))");
        if (!$menus || mysqli_num_rows($menus) == 0) {
            return true;
        }
        $staff_id = mysqli_real_escape_string($db, (string)($_SESSION['stclguserid_login'] ?? ''));
        while (($menu = mysqli_fetch_assoc($menus)) != false) {
            if ((int)$menu['staff_menu'] === 1) {
                return true;
            }
            $res = mysqli_query($db, "SELECT authentication FROM admin_staff_authentication_tb WHERE menu_id='" . (int)$menu['id'] . "' AND del=1 AND staff_id='$staff_id' ORDER BY authentication DESC LIMIT 1");
            $row = $res ? mysqli_fetch_assoc($res) : null;
            if (!$row || (int)$row['authentication'] !== 1) {
                return false;
            }
        }
        return true;
    }
}
if (!function_exists('cis_staff_page_gate')) {
    function cis_staff_page_gate($page)
    {
        if (cis_staff_page_allowed($page)) {
            return;
        }
        if (headers_sent()) {
            echo '<script>window.location="dashboard.php";</script>';
        } else {
            header("location:dashboard.php");
        }
        exit;
    }
}
