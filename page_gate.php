<?PHP
/*
 * Early page-permission gate for the admin application.
 *
 * sidebar.php already denies a page the user has no right to, but it is
 * required AFTER a page's own POST handler runs, so a denied user could still
 * trigger the page's writes. Call cis_admin_page_gate() right after
 * include('widget.php') on pages whose POST handler must not run for denied
 * users. It applies the same rule as sidebar.php and never denies more:
 *   - 'Global' accounts always pass;
 *   - welcome.php is never gated;
 *   - only menu rows sidebar.php would evaluate count: enabled rows whose
 *     main menu appears under a valid (del=1) admin_menu_category_tb category;
 *   - every such row for the page needs an authentication_tb right
 *     (authentication=1) for the logged-in user, otherwise redirect to
 *     welcome.php before any output or write.
 */
if (!function_exists('cis_admin_page_gate')) {
    function cis_admin_page_gate($page)
    {
        if (($_SESSION['empuserauth_login'] ?? '') === 'Global' || $page === 'welcome.php') {
            return;
        }
        $db = $GLOBALS["__CIS_MYSQLI"];
        $page = mysqli_real_escape_string($db, $page);
        $menus = mysqli_query($db, "SELECT m2.id FROM basic_admin_menu_tb m2 WHERE m2.del=1 AND m2.menu_enable=1 AND m2.sub_menu_link='$page' AND m2.main_menu_name IN (SELECT m1.main_menu_name FROM basic_admin_menu_tb m1 WHERE m1.del=1 AND m1.menu_enable=1 AND m1.category_id IN (SELECT id FROM admin_menu_category_tb WHERE del=1))");
        if (!$menus || mysqli_num_rows($menus) == 0) {
            return;
        }
        $user_id = mysqli_real_escape_string($db, (string)($_SESSION['empuserid_login'] ?? ''));
        while (($menu = mysqli_fetch_assoc($menus)) != false) {
            $res = mysqli_query($db, "SELECT authentication FROM authentication_tb WHERE menu_id='" . (int)$menu['id'] . "' AND del=1 AND user_id='$user_id' ORDER BY authentication DESC LIMIT 1");
            $row = $res ? mysqli_fetch_assoc($res) : null;
            if (!$row || (int)$row['authentication'] !== 1) {
                if (headers_sent()) {
                    echo '<script>window.location="welcome.php";</script>';
                } else {
                    header("location:welcome.php");
                }
                exit;
            }
        }
    }
}

if (!function_exists('cis_admin_page_allowed')) {
    /*
     * Boolean form of the cis_admin_page_gate() rule (same menu rows, same authentication_tb test), without redirecting. Used to reuse the
     * live permission of one page for another feature (Leave & Permission Lock follows Payroll Close).
     *   - 'Global' accounts pass;
     *   - every enabled menu row of $page (main menu under a valid category) needs authentication=1 for the logged-in user;
     *   - $strict = true: a page with NO such menu row is denied (the gate itself would let everybody through);
     *   - any query problem denies.
     */
    function cis_admin_page_allowed($page, $strict = false)
    {
        if (($_SESSION['empuserauth_login'] ?? '') === 'Global') {
            return true;
        }
        try {
            $db = $GLOBALS["__CIS_MYSQLI"];
            $page = mysqli_real_escape_string($db, $page);
            $menus = mysqli_query($db, "SELECT m2.id FROM basic_admin_menu_tb m2 WHERE m2.del=1 AND m2.menu_enable=1 AND m2.sub_menu_link='$page' AND m2.main_menu_name IN (SELECT m1.main_menu_name FROM basic_admin_menu_tb m1 WHERE m1.del=1 AND m1.menu_enable=1 AND m1.category_id IN (SELECT id FROM admin_menu_category_tb WHERE del=1))");
            if (!$menus) {
                return false;
            }
            if (mysqli_num_rows($menus) == 0) {
                return !$strict;
            }
            $user_id = mysqli_real_escape_string($db, (string)($_SESSION['empuserid_login'] ?? ''));
            while (($menu = mysqli_fetch_assoc($menus)) != false) {
                $res = mysqli_query($db, "SELECT authentication FROM authentication_tb WHERE menu_id='" . (int)$menu['id'] . "' AND del=1 AND user_id='$user_id' ORDER BY authentication DESC LIMIT 1");
                $row = $res ? mysqli_fetch_assoc($res) : null;
                if (!$row || (int)$row['authentication'] !== 1) {
                    return false;
                }
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}
