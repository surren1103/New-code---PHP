-- ---------------------------------------------------------------------------
-- Rollback of 012_staff_shift.sql: removes ONLY what 012 created - the table att_staff_shift_day and the 'Staff Shift' menu row
-- (created_by = 'migration-012'). 008's, 009's, 009b's, 010's and 011's tables and menu rows, and every existing table and row, are not
-- touched. The history of Staff Shift changes in att_shift_audit_log (009's table) is kept. Attendance and payroll never read the 012 table,
-- so nothing they compute changes.
-- NOT executed automatically. Run BEFORE removing this part's application files (so no menu entry points to a missing page), and BEFORE the
-- rollbacks of 010, 009b, 009 and 008 (the table references att_shift_master).
--
-- DATA PROTECTION: while att_staff_shift_day contains a row this rollback REFUSES (it stops with an error before changing anything). To roll
-- back WITH data:
--   1. export the table and the menu tables first:
--        mysqldump <db> att_staff_shift_day basic_admin_menu_tb authentication_tb att_shift_audit_log > pre_012_rollback_staff_shift.sql
--   2. confirm the data loss explicitly in the SAME session, then run this file:
--        SET @cis_012_drop_data = 'DROP STAFF SHIFT DATA';
--        SOURCE 012_staff_shift_rollback.sql;
-- With an empty table no confirmation is needed. Re-running after a completed rollback is harmless.
--
-- PRE-CHECK (read-only):
--   SELECT COUNT(*) FROM att_staff_shift_day;
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php'
--     AND created_by = 'migration-012');     -- rights are left in place, as the earlier rollbacks do (menu ids are not reused)
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ guard (nothing is changed above this point)
SET @t012 = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day');
SET @q012 = IF(@t012 = 1, 'SELECT COUNT(*) INTO @n012 FROM `att_staff_shift_day`', 'SET @n012 = 0');
PREPARE s012 FROM @q012; EXECUTE s012; DEALLOCATE PREPARE s012;

SET @ok012 = (@n012 = 0 OR COALESCE(@cis_012_drop_data, '') = 'DROP STAFF SHIFT DATA');
SELECT IF(@ok012, CONCAT('rollback 012: allowed (', @n012, ' rows in att_staff_shift_day)'),
          CONCAT('rollback 012 REFUSED: ', @n012, ' rows in att_staff_shift_day - nothing was changed. Export them and confirm the data loss (see the header).')) AS `step`;
-- refused: this statement fails ("Subquery returns more than 1 row") and the client stops here, before any change
SET @stop012 = (SELECT 1 FROM (SELECT 1 AS x UNION ALL SELECT 2) g WHERE NOT @ok012);

-- ============================================================ removal

DELETE FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_staff_shift.php' AND `created_by` = 'migration-012';
DROP TABLE IF EXISTS `att_staff_shift_day`;

SET @cis_012_drop_data = NULL;

-- VERIFICATION (read-only)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day';   -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php';                              -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling';                                  -- 4 (unchanged)
