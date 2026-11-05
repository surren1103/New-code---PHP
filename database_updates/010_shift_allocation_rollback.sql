-- ---------------------------------------------------------------------------
-- Rollback of 010_shift_allocation.sql: removes ONLY what 010 created - its four tables (schedule days, publication states, published
-- versions and their snapshots), the four immutability triggers (trg010_*) and the 'Shift Allocation' menu row (created_by = 'migration-010').
-- The triggers reject UPDATE / DELETE of versions and snapshots; they do NOT block this rollback (DROP TRIGGER / DROP TABLE are not DML),
-- which is why the data-protection guard below stays mandatory.
-- 008's, 009's and 009b's tables and menu rows, and every existing table and row, are not touched. The history of schedule changes in
-- att_shift_audit_log (009's table) is kept. Attendance and payroll never read the 010 tables, so nothing they compute changes.
-- NOT executed automatically. Run BEFORE removing this part's application files (so no menu entry points to a missing page).
--
-- !! ORDER: run THIS rollback BEFORE 009b_rotation_patterns_menu_rollback.sql, 009_shift_groups_rollback.sql and
-- !! 008_shift_scheduling_rollback.sql (010's tables reference att_shift_group and att_shift_master).
--
-- DATA PROTECTION: while ANY of the four tables contains a row (allocations, publications, published snapshots) this rollback REFUSES
-- (it stops with an error before changing anything) - published schedules are not dropped by accident. To roll back WITH data:
--   1. export the four tables and the menu tables first:
--        mysqldump <db> att_shift_schedule_day att_shift_schedule_publish att_shift_schedule_version att_shift_schedule_snapshot \
--                  > pre_010_rollback_shift_allocation.sql
--        mysqldump <db> basic_admin_menu_tb authentication_tb att_shift_audit_log > pre_010_rollback_menu_and_history.sql
--   2. confirm the data loss explicitly in the SAME session, then run this file:
--        SET @cis_010_drop_data = 'DROP SHIFT ALLOCATION DATA';
--        SOURCE 010_shift_allocation_rollback.sql;
-- With empty tables no confirmation is needed. Re-running after a completed rollback is harmless.
--
-- PRE-CHECK (read-only): rows, and rights an administrator granted on the 'Shift Allocation' menu row. The rights are left in place, as the
-- 007 / 008 / 009 / 009b rollbacks do: once the menu row is gone no page or sidebar reads them (menu ids are not reused - AUTO_INCREMENT).
--   SELECT (SELECT COUNT(*) FROM att_shift_schedule_day) days, (SELECT COUNT(*) FROM att_shift_schedule_publish) units,
--          (SELECT COUNT(*) FROM att_shift_schedule_version) versions, (SELECT COUNT(*) FROM att_shift_schedule_snapshot) snapshot_rows;
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php'
--     AND created_by = 'migration-010');
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ guard (nothing is changed above this point)
-- Rows of each table that exists (a table that is already gone counts 0, so a second run passes).
SET @t010_day  = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_day');
SET @t010_pub  = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_publish');
SET @t010_ver  = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_version');
SET @t010_snap = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot');

SET @q010 = IF(@t010_day = 1, 'SELECT COUNT(*) INTO @n010_day FROM `att_shift_schedule_day`', 'SET @n010_day = 0');
PREPARE s010 FROM @q010; EXECUTE s010; DEALLOCATE PREPARE s010;
SET @q010 = IF(@t010_pub = 1, 'SELECT COUNT(*) INTO @n010_pub FROM `att_shift_schedule_publish`', 'SET @n010_pub = 0');
PREPARE s010 FROM @q010; EXECUTE s010; DEALLOCATE PREPARE s010;
SET @q010 = IF(@t010_ver = 1, 'SELECT COUNT(*) INTO @n010_ver FROM `att_shift_schedule_version`', 'SET @n010_ver = 0');
PREPARE s010 FROM @q010; EXECUTE s010; DEALLOCATE PREPARE s010;
SET @q010 = IF(@t010_snap = 1, 'SELECT COUNT(*) INTO @n010_snap FROM `att_shift_schedule_snapshot`', 'SET @n010_snap = 0');
PREPARE s010 FROM @q010; EXECUTE s010; DEALLOCATE PREPARE s010;

SET @n010  = @n010_day + @n010_pub + @n010_ver + @n010_snap;
SET @ok010 = (@n010 = 0 OR COALESCE(@cis_010_drop_data, '') = 'DROP SHIFT ALLOCATION DATA');
SELECT IF(@ok010, CONCAT('rollback 010: allowed (', @n010, ' rows in the 010 tables)'),
          CONCAT('rollback 010 REFUSED: ', @n010, ' rows in the 010 tables (days ', @n010_day, ', units ', @n010_pub, ', versions ', @n010_ver,
                 ', snapshot rows ', @n010_snap, ') - nothing was changed. Export them and confirm the data loss (see the header).')) AS `step`;
-- refused: this statement fails ("Subquery returns more than 1 row") and the client stops here, before any change
SET @stop010 = (SELECT 1 FROM (SELECT 1 AS x UNION ALL SELECT 2) g WHERE NOT @ok010);

-- ============================================================ removal

DELETE FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_allocation.php' AND `created_by` = 'migration-010';

-- the immutability triggers first (dropping a table would remove them too; dropped explicitly so the rollback states what it removes)
DROP TRIGGER IF EXISTS `trg010_snap_no_delete`;
DROP TRIGGER IF EXISTS `trg010_snap_no_update`;
DROP TRIGGER IF EXISTS `trg010_ver_no_delete`;
DROP TRIGGER IF EXISTS `trg010_ver_no_update`;

-- children before parents (foreign keys): snapshot -> version -> publish; schedule days (references 009 / 008 tables only)
DROP TABLE IF EXISTS `att_shift_schedule_snapshot`;
DROP TABLE IF EXISTS `att_shift_schedule_version`;
DROP TABLE IF EXISTS `att_shift_schedule_publish`;
DROP TABLE IF EXISTS `att_shift_schedule_day`;

SET @cis_010_drop_data = NULL;

-- VERIFICATION (read-only)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_schedule_day',
--     'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot');                     -- 0
--   SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%';   -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php';                       -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling';                                -- 3 (unchanged)
