-- Rollback of 008_shift_scheduling.sql (part 1: Shift Master): removes ONLY what 008 created - the two tables att_shift_scope and
-- att_shift_master (WITH THEIR SHIFT ROWS) and the 'Shift Scheduling' menu row (created_by = 'migration-008').
-- No existing table or row is touched: 008 and the Shift Master never write staff, attendance, roster, calendar, policy or payroll data.
-- NOT executed automatically. Run BEFORE removing the Shift Master files (so no menu entry ever points to a missing page).
--
-- DATA LOSS WARNING: the DROPs delete every shift and its eligibility. Export them first:
--   mysqldump <db> att_shift_master att_shift_scope > pre_008_rollback_shift_data.sql
--   mysqldump <db> basic_admin_menu_tb authentication_tb > pre_008_rollback_menu.sql
--
-- PRE-CHECK (read-only): rights an administrator granted on the new menu row. They are left in place, as 007's rollback does: once the
-- menu row is gone no page or sidebar reads them (menu ids are not reused - AUTO_INCREMENT).
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling'
--     AND created_by = 'migration-008');

SET SESSION sql_mode = '';

DELETE FROM `basic_admin_menu_tb` WHERE `main_menu_name` = 'Shift Scheduling' AND `created_by` = 'migration-008';

-- child first (foreign key fk_scope_shift)
DROP TABLE IF EXISTS `att_shift_scope`;
DROP TABLE IF EXISTS `att_shift_master`;

-- VERIFICATION (read-only)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope');   -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling';                    -- 0
--   SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link = 'staff_att_time.php';                          -- unchanged
