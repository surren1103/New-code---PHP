-- ---------------------------------------------------------------------------
-- Monthly Staff Shift Scheduling - part 6: SIMPLIFIED DUTY PLANNING (Regular / Rotational without shift groups)
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Requires 008, 009, 009b, 010, 011 and 012 to be applied first. Back up the two tables it touches (see BACKUP),
-- then run ONCE per database, AFTER the application code of this part is deployed. Rollback: 013_simplify_shift_scheduling_rollback.sql.
--
-- What it does
--   A. att_staff_schedule_cfg (009): a ROTATIONAL configuration no longer needs a shift group. The check constraint ck_cfg_type is replaced
--      by ck_cfg_kind:
--        FIXED       no group, no pattern, no anchor, offset 0                          (unchanged)
--        ROTATIONAL  a group is optional; a rotation pattern still needs its group    (the old rows with a group stay valid)
--      The new constraint is added BEFORE the old one is dropped, so the table is never without a type check.
--   B. basic_admin_menu_tb: the menu rows of Shift Master (att_shift_master.php), Shift Groups (att_shift_group.php) and Rotation Patterns
--      (att_shift_pattern.php) are switched off (menu_enable = 0) and marked updated_by = 'migration-013', so the rollback switches on exactly
--      these rows again. The rows are NOT deleted and no right (authentication_tb) is changed. The sidebar then shows only Shift Allocation
--      and Staff Shift. With its menu row switched off, a page opens only for 'Global' accounts (page_gate.php, strict): the Shift Master
--      stays available to them for maintaining shift timings (link on the Shift Scheduling pages).
-- What it does NOT do
--   - no table is created or dropped, no column is changed, no configuration, assignment, allocation, publication or audit row is changed
--     or deleted (historical rows of 010 and 012 stay exactly as they are);
--   - nothing in attendance, late marks, LOP, leave or payroll reads these tables - nothing they compute changes.
--
-- GUARDS (the file stops with an error BEFORE changing anything): 009 not applied (no att_staff_schedule_cfg) or 012 not applied (no
-- att_staff_shift_day). Re-running after it was applied is harmless (each step checks the current state first).
-- Target server: MariaDB 10.4+ (CHECK constraints, DROP CONSTRAINT). SET SESSION sql_mode = '' (session only).
--
-- PRE-CHECKS (read-only) - run them on the target database first and keep the output:
--   SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_group',
--     'att_staff_schedule_cfg', 'att_shift_schedule_day', 'att_shift_schedule_snapshot', 'att_staff_shift_day');      -- 6 rows (008 - 012)
--   SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_schedule_snapshot'
--     AND COLUMN_NAME IN ('employee_code', 'employee_name');                                                          -- 2 (011)
--   SELECT CONSTRAINT_NAME, CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()
--     AND TABLE_NAME = 'att_staff_schedule_cfg' ORDER BY CONSTRAINT_NAME;                       -- ck_cfg_type present, ck_cfg_kind absent
--   SELECT schedule_type, COUNT(*), SUM(shift_group_id IS NULL), SUM(pattern_id IS NOT NULL) FROM att_staff_schedule_cfg GROUP BY schedule_type;
--   SELECT COUNT(*) FROM att_shift_schedule_day;  SELECT COUNT(*) FROM att_staff_shift_day;  SELECT COUNT(*) FROM att_shift_audit_log;
--   SELECT id, sub_menu_name, sub_menu_link, sub_menu_order, menu_enable, del, created_by, updated_by FROM basic_admin_menu_tb
--     WHERE main_menu_name = 'Shift Scheduling' ORDER BY sub_menu_order;                                             -- 5 rows
--   SELECT m.sub_menu_link, COUNT(a.id) FROM basic_admin_menu_tb m LEFT JOIN authentication_tb a ON a.menu_id = m.id AND a.del = 1
--     AND a.authentication = 1 WHERE m.main_menu_name = 'Shift Scheduling' GROUP BY m.sub_menu_link;     -- who loses Shift Master / Groups / Patterns
-- BACKUP (before running):
--   mysqldump <db> att_staff_schedule_cfg basic_admin_menu_tb > pre_013_simplify_shift_scheduling.sql
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ guards (nothing is changed above this point)
SET @t013 = NULL, @ok013 = NULL;
SET @t013 = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_staff_schedule_cfg', 'att_staff_shift_day'));
SET @ok013 = (@t013 = 2);
SELECT IF(@ok013, 'migration 013: allowed',
          'migration 013 REFUSED: database updates 009 and 012 must be applied first (att_staff_schedule_cfg, att_staff_shift_day) - nothing was changed.') AS `step`;
-- refused: this statement fails on purpose ("Subquery returns more than 1 row"); clients that stop at an error stop here
SET @stop013 = (SELECT 1 FROM (SELECT 1 AS x UNION ALL SELECT 2) g WHERE NOT @ok013);

-- ============================================================ A. the configuration check (new constraint first, then the old one goes)
SET @k013 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_kind');
SET @q013 = IF(@ok013 AND @k013 = 0, 'ALTER TABLE `att_staff_schedule_cfg` ADD CONSTRAINT `ck_cfg_kind` CHECK (
        (`schedule_type` = \'FIXED\' AND `shift_group_id` IS NULL AND `pattern_id` IS NULL AND `pattern_anchor` IS NULL AND `pattern_offset_weeks` = 0)
     OR (`schedule_type` = \'ROTATIONAL\' AND (`pattern_id` IS NULL OR `shift_group_id` IS NOT NULL)))', 'DO 0');
PREPARE s013 FROM @q013; EXECUTE s013; DEALLOCATE PREPARE s013;

SET @k013 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_kind');
SET @o013 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_type');
SET @q013 = IF(@ok013 AND @k013 = 1 AND @o013 = 1, 'ALTER TABLE `att_staff_schedule_cfg` DROP CONSTRAINT `ck_cfg_type`', 'DO 0');
PREPARE s013 FROM @q013; EXECUTE s013; DEALLOCATE PREPARE s013;

-- ============================================================ B. the sidebar: only Shift Allocation and Staff Shift
UPDATE `basic_admin_menu_tb`
   SET `menu_enable` = 0, `updated_dt` = NOW(), `updated_ip` = '', `updated_by` = 'migration-013'
 WHERE `sub_menu_link` IN ('att_shift_master.php', 'att_shift_group.php', 'att_shift_pattern.php')
   AND `main_menu_name` = 'Shift Scheduling' AND `del` = 1 AND `menu_enable` = 1 AND @ok013;

SELECT IF(@ok013, CONCAT('migration 013: done (ck_cfg_kind present: ',
          (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_kind'),
          ', ck_cfg_type present: ',
          (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_type'),
          ', menu rows switched off by 013: ', (SELECT COUNT(*) FROM `basic_admin_menu_tb` WHERE `updated_by` = 'migration-013' AND `menu_enable` = 0), ')'),
          'migration 013: nothing was changed') AS `step`;

-- ---------------------------------------------------------------------------
-- VERIFICATION (read-only)
--   SELECT CONSTRAINT_NAME, CHECK_CLAUSE FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()
--     AND TABLE_NAME = 'att_staff_schedule_cfg' ORDER BY CONSTRAINT_NAME;            -- ck_cfg_kind present, ck_cfg_type absent, the other 4 unchanged
--   SELECT sub_menu_name, sub_menu_link, menu_enable, updated_by FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling' ORDER BY sub_menu_order;
--        -- Shift Master, Shift Groups, Rotation Patterns: 0 / migration-013; Shift Allocation, Staff Shift: unchanged
--   SELECT COUNT(*) FROM att_staff_schedule_cfg;  SELECT COUNT(*) FROM att_shift_schedule_day;  SELECT COUNT(*) FROM att_staff_shift_day;
--        -- the same counts as in the pre-check
-- ---------------------------------------------------------------------------
