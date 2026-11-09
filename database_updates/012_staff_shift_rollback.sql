-- ---------------------------------------------------------------------------
-- Rollback of 012_staff_shift.sql: removes ONLY what 012 created - the table att_staff_shift_day and the 'Staff Shift' menu row
-- (created_by = 'migration-012'). 008's, 009's, 009b's, 010's and 011's tables and menu rows, and every existing table and row, are not
-- touched. The history of Staff Shift changes in att_shift_audit_log (009's table) is kept. Attendance and payroll never read the 012 table,
-- so nothing they compute changes.
-- NOT executed automatically. Run BEFORE removing this part's application files (so no menu entry points to a missing page), and BEFORE the
-- rollbacks of 010, 009b, 009 and 008 (the table references att_shift_master). Run it while nobody uses the Staff Shift page.
--
-- DATA PROTECTION: while att_staff_shift_day contains a row this rollback REFUSES and changes nothing. To roll back WITH data:
--   1. export the table and the menu tables first:
--        mysqldump <db> att_staff_shift_day basic_admin_menu_tb authentication_tb att_shift_audit_log > pre_012_rollback_staff_shift.sql
--   2. confirm the data loss explicitly in the SAME session, then run this file:
--        SET @cis_012_drop_data = 'DROP STAFF SHIFT DATA';
--        SOURCE 012_staff_shift_rollback.sql;
--      (in phpMyAdmin: put the SET line above the file's contents in the same SQL box / import)
-- The confirmation must be exactly that text (upper case, no extra spaces); it is cleared at the end of the run. With an empty table no
-- confirmation is needed. Re-running after a completed rollback is harmless.
--
-- The protection does NOT depend on the client stopping at an error. Every change below is itself conditional:
--   - the table is dropped only when it is empty at that moment (counted again right before the drop) or the data loss was confirmed;
--   - the menu row is deleted only when the table no longer exists, so the menu and the table are removed together or not at all.
-- A refused run additionally fails one statement on purpose ("Subquery returns more than 1 row") so the refusal is visible: batch mode
-- (mariadb <db> < file) and phpMyAdmin stop there; interactive SOURCE, mariadb --force and clients that continue after an error run the
-- remaining statements, which then change nothing. Values left in the session by an earlier run are reset first and never reused.
--
-- PRE-CHECK (read-only):
--   SELECT COUNT(*) FROM att_staff_shift_day;
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php'
--     AND created_by = 'migration-012');     -- rights are left in place, as the earlier rollbacks do (menu ids are not reused)
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ guard (nothing is changed above the removal section)
SET @t012 = NULL, @n012 = NULL, @c012 = NULL, @ok012 = NULL, @d012 = NULL;
SET @t012 = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day');
SET @q012 = IF(@t012 = 1, 'SELECT COUNT(*) INTO @n012 FROM `att_staff_shift_day`', 'SET @n012 = 0');
PREPARE s012 FROM @q012; EXECUTE s012; DEALLOCATE PREPARE s012;

-- allowed: the table is empty (or absent), or the data loss is confirmed; an unknown count (NULL) is never allowed without the confirmation
SET @c012 = (HEX(COALESCE(@cis_012_drop_data, '')) = HEX('DROP STAFF SHIFT DATA'));   -- exact: case and spaces count
SET @ok012 = (COALESCE(@n012 = 0, 0) OR @c012);
SELECT IF(@ok012, CONCAT('rollback 012: allowed (', @n012, ' rows in att_staff_shift_day)'),
          CONCAT('rollback 012 REFUSED: ', COALESCE(@n012, 'unknown'), ' rows in att_staff_shift_day - nothing was changed. Export them and confirm the data loss (see the header).')) AS `step`;
-- refused: this statement fails on purpose ("Subquery returns more than 1 row"); clients that stop at an error stop here
SET @stop012 = (SELECT 1 FROM (SELECT 1 AS x UNION ALL SELECT 2) g WHERE NOT @ok012);

-- ============================================================ removal (each statement changes nothing unless allowed)

-- the table: counted again right before the drop; dropped only when still empty or the data loss is confirmed
SET @n012 = NULL;
SET @t012 = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day');
SET @q012 = IF(@t012 = 1, 'SELECT COUNT(*) INTO @n012 FROM `att_staff_shift_day`', 'SET @n012 = 0');
PREPARE s012 FROM @q012; EXECUTE s012; DEALLOCATE PREPARE s012;
SET @d012 = IF(@ok012 AND @t012 = 1 AND (COALESCE(@n012 = 0, 0) OR @c012), 'DROP TABLE IF EXISTS `att_staff_shift_day`', 'DO 0');
PREPARE d012 FROM @d012; EXECUTE d012; DEALLOCATE PREPARE d012;

-- the menu row: deleted only when the table is gone
SET @t012 = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day');
DELETE FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_staff_shift.php' AND `created_by` = 'migration-012' AND @ok012 AND @t012 = 0;

SELECT IF(@t012 = 0, 'rollback 012: done (table and menu row removed)', 'rollback 012: nothing was changed') AS `step`;
SET @cis_012_drop_data = NULL;

-- VERIFICATION (read-only)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day';   -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php';                              -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling';                                  -- 4 (unchanged)
