-- ---------------------------------------------------------------------------
-- Database update 009b - Monthly Staff Shift Scheduling, part 2b: menu row of the ROTATION PATTERNS page (att_shift_pattern.php).
--
-- Adds ONE row to basic_admin_menu_tb: 'Rotation Patterns' under 'Shift Scheduling' (sub_menu_order 3), copying category, group number,
-- icon, main menu order AND the enabled status (menu_enable) of the 'Shift Groups' row of migration 009. Nothing else:
--   - no table, column, index or key is created or changed (the pattern tables att_shift_pattern / att_shift_pattern_day are 009's);
--   - NO rights are granted (authentication_tb is not touched): until an administrator grants the right, only 'Global' accounts can open
--     the page (strict page gate). An administrator grants it like any other page right;
--   - re-running is harmless: the row is inserted only while no row for att_shift_pattern.php exists and exactly one live Shift Groups row
--     of migration 009 exists.
-- Nothing in attendance, late marks, LOP, leave or payroll reads the menu or the pattern tables.
--
-- !! ORDER: apply AFTER 009_shift_groups.sql. Roll back (009b_rotation_patterns_menu_rollback.sql) BEFORE 009's rollback.
-- NOT executed automatically.
--
-- PRE-CHECK (read-only):
--   SELECT id, menu_enable, del, created_by FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_group.php';   -- 1 row, migration-009
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_pattern.php';                        -- 0
-- ---------------------------------------------------------------------------

SET @sg_rows  = (SELECT COUNT(*) FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_group.php' AND `created_by` = 'migration-009' AND `del` = 1);
SET @sg_id    = (SELECT `id` FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_group.php' AND `created_by` = 'migration-009' AND `del` = 1 ORDER BY `id` LIMIT 1);
SET @sp_free  = (SELECT COUNT(*) = 0 FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_pattern.php');

INSERT INTO `basic_admin_menu_tb`
  (`category_id`, `menu_id`, `menu_icon`, `main_menu_name`, `main_menu_order`, `sub_menu_name`, `sub_menu_link`, `sub_menu_order`, `menu_enable`,
   `created_dt`, `created_ip`, `created_by`, `updated_ip`, `updated_by`, `del`)
SELECT g.`category_id`, g.`menu_id`, g.`menu_icon`, g.`main_menu_name`, g.`main_menu_order`, 'Rotation Patterns', 'att_shift_pattern.php', 3, g.`menu_enable`,
       NOW(), '', 'migration-009b', '', '', 1
  FROM `basic_admin_menu_tb` g
 WHERE g.`id` = @sg_id
   AND @sg_rows = 1
   AND @sp_free = 1
   AND g.`main_menu_name` = 'Shift Scheduling';

-- ---------------------------------------------------------------------------
-- VERIFICATION (read-only)
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_name, sub_menu_link, sub_menu_order, menu_enable, created_by
--     FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling' ORDER BY sub_menu_order;
--        -- 3 rows: Shift Master (008), Shift Groups (009), Rotation Patterns (009b, same category / group / icon / menu_enable as Shift Groups)
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id = (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_pattern.php');  -- 0
-- ---------------------------------------------------------------------------
