-- Menu entry "Staff Transport Report" under the Staff menu (category 8), and (optionally) the same access rights as "Staff Transport Setup".
--
-- NOT APPLIED. The application's menu and rights are DATABASE rows (basic_admin_menu_tb / authentication_tb), so adding a menu item is a data change that an
-- administrator runs deliberately; it is separate from deploying the code. It is idempotent: running it twice adds nothing.
-- Until it is applied, only 'Global' accounts can open staff_transport_report.php: the page refuses everybody else when it has no menu entry.
--
-- Part 1 adds the menu row (same category, icon and style as the Staff Transport Setup row, placed after the last Staff menu item).
-- Part 2 gives the new page the same rights as Staff Transport Setup (a user who may open the Setup page may open the Report, a user who is denied stays denied).
-- Skip Part 2 if you prefer to grant the right to people one by one in the application's user-rights screen.

-- Part 1: the menu entry
INSERT INTO basic_admin_menu_tb (category_id, menu_id, menu_icon, main_menu_name, main_menu_order, sub_menu_name, sub_menu_link, sub_menu_order, menu_enable, created_ip, created_by, updated_ip, updated_by, del)
SELECT s.category_id,
       (SELECT MAX(x.menu_id) + 1 FROM basic_admin_menu_tb x),
       s.menu_icon, 'Staff Transport Report',
       (SELECT MAX(y.main_menu_order) + 1 FROM basic_admin_menu_tb y WHERE y.category_id = s.category_id AND y.del = 1),
       '', 'staff_transport_report.php', 1, 1, '', 'migration', '', '', 1
FROM basic_admin_menu_tb s
WHERE s.sub_menu_link = 'staff_transport_setup.php' AND s.del = 1
  -- fail safe: do nothing unless the Setup menu row is found exactly once (missing or ambiguous -> no insert, see the check query below)
  AND (SELECT COUNT(*) FROM basic_admin_menu_tb c WHERE c.sub_menu_link = 'staff_transport_setup.php' AND c.del = 1) = 1
  AND NOT EXISTS (SELECT 1 FROM basic_admin_menu_tb z WHERE z.sub_menu_link = 'staff_transport_report.php' AND z.del = 1)
LIMIT 1;

-- Part 2: the same rights as Staff Transport Setup
INSERT INTO authentication_tb (user_id, department, menu_id, authentication, created_ip, created_by, updated_ip, updated_by, del)
SELECT a.user_id, MAX(a.department), n.id, MAX(a.authentication), '', 'migration', '', '', 1
FROM authentication_tb a
INNER JOIN basic_admin_menu_tb o ON o.id = a.menu_id AND o.sub_menu_link = 'staff_transport_setup.php' AND o.del = 1
INNER JOIN basic_admin_menu_tb n ON n.sub_menu_link = 'staff_transport_report.php' AND n.del = 1
WHERE a.del = 1
  -- fail safe: exactly one Setup row and exactly one Report row, otherwise nothing is copied
  AND (SELECT COUNT(*) FROM basic_admin_menu_tb c WHERE c.sub_menu_link = 'staff_transport_setup.php' AND c.del = 1) = 1
  AND (SELECT COUNT(*) FROM basic_admin_menu_tb c WHERE c.sub_menu_link = 'staff_transport_report.php' AND c.del = 1) = 1
  AND NOT EXISTS (SELECT 1 FROM authentication_tb b WHERE b.menu_id = n.id AND b.user_id = a.user_id AND b.del = 1)
GROUP BY a.user_id, n.id;

-- check (expect exactly 1 Setup row and 1 Report row):  SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link IN ('staff_transport_setup.php') AND del=1;
-- check:  SELECT id, menu_id, category_id, main_menu_name, main_menu_order FROM basic_admin_menu_tb WHERE sub_menu_link='staff_transport_report.php';
-- remove: UPDATE basic_admin_menu_tb SET menu_enable=0 WHERE sub_menu_link='staff_transport_report.php';   (hides the menu entry and closes the page to non-Global users)
