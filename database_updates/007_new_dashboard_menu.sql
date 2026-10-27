-- New Dashboard: its OWN sidebar entry for hr_dashboard.php, directly after the existing Dashboard (which is not changed in any way)
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Review, back up the three tables it writes to (see BACKUP), then run ONCE per database, AFTER the application code
-- (hr_dashboard.php, hr_dashboard_api.php, hr_dashboard_lib.php, assets) is deployed. Rollback: 007_new_dashboard_menu_rollback.sql
--
-- Why a separate category (and not a second entry in the Dashboard category)
--   sidebar.php shows a category as a DIRECT LINK when the user can open exactly one main menu in it, and as an expandable GROUP otherwise.
--   The Dashboard category holds Dashboard and Log Dashboard. Adding New Dashboard there would turn the one-click Dashboard link into a group
--   for every user who today holds only the Dashboard right (38 of the 57 holders on the local restore). And with the same main_menu_order as
--   Dashboard, index.php's first-page-after-login query (ORDER BY category_order, main_menu_order LIMIT 1) would tie between dashboard.php and
--   hr_dashboard.php. A category of its own avoids both: the Dashboard entry, its group and the login page stay exactly as they are.
--
-- What it does (and what it does NOT do)
--   A. adds ONE category 'New Dashboard' (admin_menu_category_tb) with category_order = Dashboard category order + 1 (2 today; the next category
--      is 10), so it is listed right after Dashboard in the sidebar, in the rights page (authentication_add.php) and in the mobile module list.
--      Icon and colours are copied from the Dashboard category. Nothing is added if that order is already taken.
--   B. adds ONE menu row in it: main menu 'New Dashboard', sub_menu_link 'hr_dashboard.php', main_menu_order 1.
--   C. grants the new row to the ELIGIBLE, ACTIVE accounts only: users holding authentication=1 on the dashboard.php menu row whose account
--      can log in - web_account_setup row with del=1 (index.php logs in only del=1 accounts; there is no other active / disabled flag in that
--      table). Rights rows of deleted or missing accounts get nothing (on the local restore: 8 active holders, 49 rights rows of accounts that
--      no longer exist). A user who already has ANY row for the new menu (for example an administrator set it to 0) is left alone, so a
--      re-run never re-grants a removed right. 'Global' accounts bypass menu permissions anyway.
--   It does NOT change any table structure, any existing menu / category / permission row, any staff / attendance / leave / payroll record,
--   or the existing dashboard.
--
-- Access rule in the application (hr_dashboard_lib.php, hrd_access_allowed): the Dashboard right AND - once this row exists - the right on this
-- row. An administrator can hide the New Dashboard from a user by setting that user's row to 0, without touching the Dashboard right.
-- First page after login: users holding the Dashboard right still land on dashboard.php (its category sorts first).
--
-- Target server: MariaDB 10.4 (same constraints as 006: no 10.5+ syntax).  SET SESSION sql_mode = '' (session only, as 004-006).
--
-- BACKUP before running (MyISAM tables, no transaction to roll back):
--   mysqldump <db> admin_menu_category_tb basic_admin_menu_tb authentication_tb > pre_007_menu_and_rights.sql
-- (web_account_setup is only read, to tell active accounts apart.)
--
-- PRE-CHECKS (expected results in the comments):
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_link, menu_enable, del
--     FROM basic_admin_menu_tb WHERE sub_menu_link = 'dashboard.php';                          -- exactly 1 row, menu_enable=1, del=1
--   SELECT id, category_name, category_order FROM admin_menu_category_tb WHERE id = <category_id above>;   -- Dashboard, order 1
--   SELECT COUNT(*) FROM admin_menu_category_tb WHERE del = 1 AND category_order = <that order + 1>;     -- 0
--   SELECT COUNT(*) FROM admin_menu_category_tb WHERE category_name = 'New Dashboard';         -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'hr_dashboard.php';         -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE main_menu_name = 'New Dashboard';           -- 0 (the sidebar reads sub rows by name alone)
-- If any check differs, A-C add nothing (guards below): fix the menu data first.
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- the existing Dashboard row and its category (found by link, never by a hard-coded id)
SET @db_rows    = (SELECT COUNT(*) FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'dashboard.php' AND `del` = 1 AND `menu_enable` = 1);
SET @db_menu_id = (SELECT `id` FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'dashboard.php' AND `del` = 1 AND `menu_enable` = 1 ORDER BY `id` LIMIT 1);
SET @db_cat_id  = (SELECT `category_id` FROM `basic_admin_menu_tb` WHERE `id` = @db_menu_id);
SET @nd_order   = (SELECT `category_order` + 1 FROM `admin_menu_category_tb` WHERE `id` = @db_cat_id AND `del` = 1);
SET @order_free = (SELECT COUNT(*) = 0 FROM `admin_menu_category_tb` WHERE `del` = 1 AND `category_order` = @nd_order);

-- A. the category, right after Dashboard
INSERT INTO `admin_menu_category_tb`
  (`category_name`, `menu_icon`, `category_order`, `d_fore_color`, `d_bg_color`, `a_fore_color`, `a_bg_color`,
   `created_dt`, `created_ip`, `created_by`, `updated_ip`, `updated_by`, `del`)
SELECT 'New Dashboard', c.`menu_icon`, @nd_order, c.`d_fore_color`, c.`d_bg_color`, c.`a_fore_color`, c.`a_bg_color`,
       NOW(), '', 'migration-007', '', '', 1
  FROM `admin_menu_category_tb` c
 WHERE c.`id` = @db_cat_id
   AND @db_rows = 1
   AND @order_free = 1
   AND NOT EXISTS (SELECT 1 FROM `admin_menu_category_tb` z WHERE z.`category_name` = 'New Dashboard')
   AND NOT EXISTS (SELECT 1 FROM `basic_admin_menu_tb` z WHERE z.`sub_menu_link` = 'hr_dashboard.php' OR z.`main_menu_name` = 'New Dashboard');

-- only a category this migration created is used (a hand-made 'New Dashboard' category stops the migration instead)
SET @nd_cat_id = (SELECT `id` FROM `admin_menu_category_tb` WHERE `category_name` = 'New Dashboard' AND `created_by` = 'migration-007' AND `del` = 1 ORDER BY `id` LIMIT 1);

-- B. the menu row in that category
INSERT INTO `basic_admin_menu_tb`
  (`category_id`, `menu_id`, `menu_icon`, `main_menu_name`, `main_menu_order`, `sub_menu_name`, `sub_menu_link`, `sub_menu_order`, `menu_enable`,
   `created_dt`, `created_ip`, `created_by`, `updated_ip`, `updated_by`, `del`)
SELECT @nd_cat_id,
       (SELECT MAX(x.`menu_id`) + 1 FROM `basic_admin_menu_tb` x),
       d.`menu_icon`,
       'New Dashboard',
       1,
       '', 'hr_dashboard.php', 1, 1,
       NOW(), '', 'migration-007', '', '', 1
  FROM `basic_admin_menu_tb` d
 WHERE d.`id` = @db_menu_id
   AND @db_rows = 1
   AND @nd_cat_id IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM `basic_admin_menu_tb` z WHERE z.`sub_menu_link` = 'hr_dashboard.php' OR z.`main_menu_name` = 'New Dashboard');

-- C. permissions: the Dashboard holders with an ACTIVE account only (safe to re-run; never touches a user who already has a row for the new menu)
SET @nd_menu_id = (SELECT `id` FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'hr_dashboard.php' AND `created_by` = 'migration-007' AND `del` = 1 ORDER BY `id` LIMIT 1);

INSERT INTO `authentication_tb`
  (`user_id`, `department`, `menu_id`, `authentication`, `created_dt`, `created_ip`, `created_by`, `updated_ip`, `updated_by`, `del`)
SELECT a.`user_id`, MIN(a.`department`), @nd_menu_id, 1, NOW(), '', 'migration-007', '', '', 1
  FROM `authentication_tb` a
 WHERE @nd_menu_id IS NOT NULL
   AND @db_menu_id IS NOT NULL
   AND a.`menu_id` = @db_menu_id
   AND a.`authentication` = 1
   AND a.`del` = 1
   AND EXISTS (SELECT 1 FROM `web_account_setup` w WHERE w.`id` = a.`user_id` AND w.`del` = 1)
   AND NOT EXISTS (SELECT 1 FROM `authentication_tb` b WHERE b.`user_id` = a.`user_id` AND b.`menu_id` = @nd_menu_id AND b.`del` = 1)
 GROUP BY a.`user_id`;

-- ---------------------------------------------------------------------------
-- VERIFICATION (all read-only)
--   SELECT id, category_name, category_order, created_by FROM admin_menu_category_tb WHERE category_name = 'New Dashboard';   -- 1 row, order 2
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_link, menu_enable, created_by
--     FROM basic_admin_menu_tb WHERE sub_menu_link = 'hr_dashboard.php';                                  -- 1 row, in that category
--   SELECT
--     (SELECT COUNT(DISTINCT a.user_id) FROM authentication_tb a JOIN web_account_setup w ON w.id = a.user_id AND w.del = 1
--       WHERE a.menu_id = @db_menu_id AND a.authentication = 1 AND a.del = 1) AS active_dashboard_users,
--     (SELECT COUNT(*) FROM authentication_tb WHERE menu_id = @nd_menu_id AND authentication = 1 AND del = 1 AND created_by = 'migration-007') AS granted;
--                                                                                                       -- the two numbers are equal (first run)
--   SELECT COUNT(*) FROM authentication_tb a WHERE a.menu_id = @nd_menu_id
--      AND NOT EXISTS (SELECT 1 FROM web_account_setup w WHERE w.id = a.user_id AND w.del = 1);           -- 0: no inactive account was granted
--   SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link = 'dashboard.php';                             -- unchanged
--   SELECT * FROM admin_menu_category_tb WHERE id = @db_cat_id;                                          -- unchanged
-- ---------------------------------------------------------------------------
