-- Rollback of 009_shift_groups.sql: removes ONLY what 009 created - its six tables (WITH ALL THEIR ROWS: groups, allowed shifts, patterns,
-- staff scheduling configurations and their audit history) and the 'Shift Groups' menu row (created_by = 'migration-009').
-- 008's tables and menu row, and every existing table and row, are not touched. After this rollback every employee is FIXED again (no
-- configuration table), which is also what attendance and payroll always assumed - they never read these tables.
-- NOT executed automatically. Run BEFORE removing this part's application files (so no menu entry points to a missing page).
--
-- !! ORDER: run THIS rollback BEFORE 008_shift_scheduling_rollback.sql (009's tables reference att_shift_master).
--
-- DATA LOSS WARNING: export the six tables first:
--   mysqldump <db> att_shift_group att_shift_group_shift att_shift_pattern att_shift_pattern_day att_staff_schedule_cfg att_shift_audit_log \
--             > pre_009_rollback_shift_groups.sql
--   mysqldump <db> basic_admin_menu_tb authentication_tb > pre_009_rollback_menu.sql
--
-- PRE-CHECK (read-only): rights an administrator granted on the 'Shift Groups' menu row. They are left in place, as 007's and 008's rollbacks
-- do: once the menu row is gone no page or sidebar reads them (menu ids are not reused - AUTO_INCREMENT).
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_group.php'
--     AND created_by = 'migration-009');

SET SESSION sql_mode = '';

DELETE FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_group.php' AND `created_by` = 'migration-009';

-- children before parents (foreign keys): cfg -> pattern_day -> pattern -> group_shift -> group; the audit table has no keys
DROP TABLE IF EXISTS `att_staff_schedule_cfg`;
DROP TABLE IF EXISTS `att_shift_pattern_day`;
DROP TABLE IF EXISTS `att_shift_pattern`;
DROP TABLE IF EXISTS `att_shift_group_shift`;
DROP TABLE IF EXISTS `att_shift_group`;
DROP TABLE IF EXISTS `att_shift_audit_log`;

-- VERIFICATION (read-only)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_group',
--     'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log');   -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_group.php';                    -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_master.php';                   -- 1 (008's row, unchanged)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope');   -- 2
