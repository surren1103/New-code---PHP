-- Rollback of 007_new_dashboard_menu.sql: removes ONLY what 007 created - the New Dashboard category, its menu row, and the permission rows
-- 007 inserted (created_by = 'migration-007'; the rights page keeps created_by when an administrator later switches such a row on or off).
-- NOT executed automatically. Run BEFORE removing the New Dashboard code (so no menu entry ever points to a missing page).
-- The existing Dashboard category, menu row and permissions are not touched.
--
-- BACKUP before running:  mysqldump <db> admin_menu_category_tb basic_admin_menu_tb authentication_tb > pre_007_rollback.sql
--
-- PRE-CHECK (read-only): permission rows an administrator ADDED for the New Dashboard menu after 007 (rights page, created_by = their name).
-- They are left in place: once the menu row is gone no page or sidebar reads them (a new 007 run would create a new menu id).
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id = (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'hr_dashboard.php'
--     AND created_by = 'migration-007' ORDER BY id LIMIT 1) AND created_by <> 'migration-007';

SET SESSION sql_mode = '';

SET @nd_menu_id = (SELECT `id` FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'hr_dashboard.php' AND `created_by` = 'migration-007' ORDER BY `id` LIMIT 1);
SET @nd_cat_id  = (SELECT `id` FROM `admin_menu_category_tb` WHERE `category_name` = 'New Dashboard' AND `created_by` = 'migration-007' ORDER BY `id` LIMIT 1);

DELETE FROM `authentication_tb`      WHERE @nd_menu_id IS NOT NULL AND `menu_id` = @nd_menu_id AND `created_by` = 'migration-007';
DELETE FROM `basic_admin_menu_tb`    WHERE @nd_menu_id IS NOT NULL AND `id` = @nd_menu_id AND `created_by` = 'migration-007';
-- the category goes only when no menu row uses it any more (a row an administrator added by hand keeps it)
DELETE FROM `admin_menu_category_tb` WHERE @nd_cat_id IS NOT NULL AND `id` = @nd_cat_id AND `created_by` = 'migration-007'
   AND NOT EXISTS (SELECT 1 FROM `basic_admin_menu_tb` m WHERE m.`category_id` = @nd_cat_id);

-- VERIFICATION (read-only)
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'hr_dashboard.php';      -- 0
--   SELECT COUNT(*) FROM admin_menu_category_tb WHERE category_name = 'New Dashboard';      -- 0
--   SELECT COUNT(*) FROM authentication_tb WHERE created_by = 'migration-007';              -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'dashboard.php';         -- 1, unchanged
