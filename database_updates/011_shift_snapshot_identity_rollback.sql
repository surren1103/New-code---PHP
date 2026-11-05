-- ---------------------------------------------------------------------------
-- Rollback of 011_shift_snapshot_identity.sql: removes ONLY what 011 added - the columns employee_code / employee_name of
-- att_shift_schedule_snapshot and their constraint ck_snap_identity. Nothing else is touched; the four immutability triggers of 010 stay.
-- NOT executed automatically. Run BEFORE 010_shift_allocation_rollback.sql and before removing this part's application code (the
-- publication of this part requires the columns).
--
-- DATA PROTECTION: when the snapshot table contains rows, dropping the columns DESTROYS the employee identity those published versions
-- were frozen with (it cannot be restored from today's profiles). The rollback then REFUSES (it stops with an error before changing
-- anything). To roll back WITH published data:
--   1. export first:  mysqldump <db> att_shift_schedule_publish att_shift_schedule_version att_shift_schedule_snapshot > pre_011_rollback.sql
--   2. confirm the loss explicitly in the SAME session, then run this file:
--        SET @cis_011_drop_identity = 'DROP FROZEN EMPLOYEE IDENTITY';
--        SOURCE 011_shift_snapshot_identity_rollback.sql;
-- With an empty snapshot table no confirmation is needed. Re-running after a completed rollback is harmless.
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ guard (nothing is changed above this point)
SET @t011 = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot');
SET @q011 = IF(@t011 = 1, 'SELECT COUNT(*) INTO @n011 FROM `att_shift_schedule_snapshot`', 'SET @n011 = 0');
PREPARE s011 FROM @q011; EXECUTE s011; DEALLOCATE PREPARE s011;
SET @ok011 = (@n011 = 0 OR COALESCE(@cis_011_drop_identity, '') = 'DROP FROZEN EMPLOYEE IDENTITY');
SELECT IF(@ok011, CONCAT('rollback 011: allowed (', @n011, ' snapshot rows)'),
          CONCAT('rollback 011 REFUSED: ', @n011, ' published snapshot rows would lose their frozen employee identity - nothing was changed. ',
                 'Export them and confirm the loss (see the header).')) AS `step`;
SET @stop011 = (SELECT 1 FROM (SELECT 1 AS x UNION ALL SELECT 2) g WHERE NOT @ok011);

-- ============================================================ removal (only when the table exists; DDL fires no trigger)
SET @k011 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot' AND CONSTRAINT_NAME = 'ck_snap_identity');
SET @q011 = IF(@k011 = 1, 'ALTER TABLE `att_shift_schedule_snapshot` DROP CONSTRAINT `ck_snap_identity`', 'DO 0');
PREPARE s011 FROM @q011; EXECUTE s011; DEALLOCATE PREPARE s011;
SET @q011 = IF(@t011 = 1, 'ALTER TABLE `att_shift_schedule_snapshot` DROP COLUMN IF EXISTS `employee_name`, DROP COLUMN IF EXISTS `employee_code`', 'DO 0');
PREPARE s011 FROM @q011; EXECUTE s011; DEALLOCATE PREPARE s011;

SET @cis_011_drop_identity = NULL;

-- VERIFICATION (read-only)
--   SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot'
--     AND COLUMN_NAME IN ('employee_code', 'employee_name');                                                            -- 0
--   SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%';   -- 4 (unchanged)
