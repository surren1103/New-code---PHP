-- ---------------------------------------------------------------------------
-- Monthly Staff Shift Scheduling - part 4b: FROZEN EMPLOYEE IDENTITY in the published schedule snapshot
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Requires 010_shift_allocation.sql. Run ONCE per database, AFTER the application code of this part is deployed
-- and BEFORE any schedule is published. Rollback: 011_shift_snapshot_identity_rollback.sql (run it BEFORE 010's rollback).
--
-- What it does: adds two columns to att_shift_schedule_snapshot (010), filled by the publication with the employee's code
-- (staff_profile_tb.staff_id) and display name (title. name initial) AT PUBLICATION TIME, so a published version keeps the identity it was
-- published with whatever happens to the profile later; both are part of the snapshot's content hash. A CHECK constraint requires both
-- to be non-empty in every snapshot row.
--   employee_code  VARCHAR(70)   (staff_profile_tb.staff_id is VARCHAR(70))
--   employee_name  VARCHAR(200)  (title 10 + '. ' + name 155 + ' ' + initial 10 = 178)
-- What it does NOT do: no other table or column is touched; the four immutability triggers of 010 (trg010_*) stay exactly as they are
-- (ALTER TABLE does not fire or change them); NO backfill - historical identity is never taken from today's profiles.
--
-- GUARDS (the file stops with an error BEFORE changing anything):
--   - 010 not applied (no att_shift_schedule_snapshot table);
--   - the snapshot table already contains rows (published versions exist): their identity cannot be reconstructed truthfully. Nothing is
--     changed; report it - a decision is needed (this migration never backfills from current profiles).
-- Re-running after it was applied is harmless (the columns / constraint are added only if missing).
-- Target server: MariaDB 10.4+ (ADD COLUMN IF NOT EXISTS, CHECK, no 10.5+ syntax). SET SESSION sql_mode = '' (session only).
--
-- PRE-CHECKS (read-only):
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot';   -- 1
--   SELECT COUNT(*) FROM att_shift_schedule_snapshot;                                                                                -- 0
--   SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%';            -- 4
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ guards (nothing is changed above this point)
SET @t011 = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot');
SET @c011 = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot' AND COLUMN_NAME IN ('employee_code', 'employee_name'));
SET @q011 = IF(@t011 = 1, 'SELECT COUNT(*) INTO @n011 FROM `att_shift_schedule_snapshot`', 'SET @n011 = 0');
PREPARE s011 FROM @q011; EXECUTE s011; DEALLOCATE PREPARE s011;
-- allowed: 010 applied, and either the columns are already there (re-run) or the snapshot table is empty
SET @ok011 = (@t011 = 1 AND (@c011 = 2 OR @n011 = 0));
SELECT IF(@ok011, CONCAT('migration 011: allowed (', @n011, ' snapshot rows, identity columns present: ', @c011, ')'),
          IF(@t011 = 0, 'migration 011 REFUSED: database update 010 is not applied (no att_shift_schedule_snapshot) - nothing was changed.',
             CONCAT('migration 011 REFUSED: att_shift_schedule_snapshot already contains ', @n011, ' published rows; their employee identity cannot be ',
                    'reconstructed truthfully (no backfill from current profiles) - nothing was changed. A decision is needed.'))) AS `step`;
-- refused: this statement fails ("Subquery returns more than 1 row") and the client stops here, before any change
SET @stop011 = (SELECT 1 FROM (SELECT 1 AS x UNION ALL SELECT 2) g WHERE NOT @ok011);

-- ============================================================ the columns and their constraint
ALTER TABLE `att_shift_schedule_snapshot`
  ADD COLUMN IF NOT EXISTS `employee_code` VARCHAR(70)  NOT NULL DEFAULT '' AFTER `staff_pk`,
  ADD COLUMN IF NOT EXISTS `employee_name` VARCHAR(200) NOT NULL DEFAULT '' AFTER `employee_code`;

SET @k011 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot' AND CONSTRAINT_NAME = 'ck_snap_identity');
SET @q011 = IF(@k011 = 0, 'ALTER TABLE `att_shift_schedule_snapshot` ADD CONSTRAINT `ck_snap_identity` CHECK (`employee_code` <> \'\' AND `employee_name` <> \'\')', 'DO 0');
PREPARE s011 FROM @q011; EXECUTE s011; DEALLOCATE PREPARE s011;

-- ---------------------------------------------------------------------------
-- VERIFICATION (read-only)
--   SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, ORDINAL_POSITION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
--     AND TABLE_NAME = 'att_shift_schedule_snapshot' AND COLUMN_NAME IN ('employee_code', 'employee_name');    -- 2 rows, positions 4 and 5
--   SELECT CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'ck_snap_identity';
--   SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%';   -- 4 (unchanged)
-- ---------------------------------------------------------------------------
