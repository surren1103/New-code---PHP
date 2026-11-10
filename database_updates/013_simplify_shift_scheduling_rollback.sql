-- ---------------------------------------------------------------------------
-- Rollback of 013_simplify_shift_scheduling.sql: restores the check constraint ck_cfg_type of att_staff_schedule_cfg (a ROTATIONAL
-- configuration needs a shift group) and switches on again exactly the menu rows 013 switched off (updated_by = 'migration-013').
-- No configuration, assignment, allocation or audit row is changed or deleted.
-- NOT executed automatically. Run it AFTER the application code of this part was replaced by the previous version (the previous code
-- expects every Rotational configuration to have a group), and BEFORE the rollbacks of 012 .. 008.
--
-- DATA PROTECTION: Rotational configurations saved after 013 have no shift group, and the old constraint cannot hold them. While such a row
-- exists this rollback REFUSES and changes nothing (there is no override: a group cannot be invented for them). Decide first, per employee,
-- in the previous application version or with a reviewed statement, which group they get - or end them with a Regular configuration and
-- cancel them where allowed - then run this file again.
--
-- The protection does NOT depend on the client stopping at an error: the constraint is restored only when the rows fit it (counted again
-- right before), and the menu rows are switched on only when that succeeded. A refused run also fails one statement on purpose
-- ("Subquery returns more than 1 row"). Re-running after a completed rollback is harmless.
--
-- PRE-CHECK (read-only):
--   SELECT COUNT(*) FROM att_staff_schedule_cfg WHERE schedule_type = 'ROTATIONAL' AND shift_group_id IS NULL;     -- must be 0
--   SELECT id, sub_menu_name, menu_enable, updated_by FROM basic_admin_menu_tb WHERE updated_by = 'migration-013';   -- the rows to switch on
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ guard
SET @t013 = NULL, @n013 = NULL, @ok013 = NULL;
SET @t013 = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg');
SET @q013 = IF(@t013 = 1, 'SELECT COUNT(*) INTO @n013 FROM `att_staff_schedule_cfg` WHERE `schedule_type` = \'ROTATIONAL\' AND `shift_group_id` IS NULL', 'SET @n013 = NULL');
PREPARE s013 FROM @q013; EXECUTE s013; DEALLOCATE PREPARE s013;
SET @ok013 = COALESCE(@n013 = 0, 0);
SELECT IF(@ok013, 'rollback 013: allowed (0 Rotational configurations without a shift group)',
          CONCAT('rollback 013 REFUSED: ', COALESCE(@n013, 'unknown (no att_staff_schedule_cfg)'), ' Rotational configuration(s) without a shift group - nothing was changed. See the header.')) AS `step`;
SET @stop013 = (SELECT 1 FROM (SELECT 1 AS x UNION ALL SELECT 2) g WHERE NOT @ok013);

-- ============================================================ the constraint (counted again right before; old one first, then the new one goes)
SET @n013 = NULL;
SET @q013 = IF(@ok013, 'SELECT COUNT(*) INTO @n013 FROM `att_staff_schedule_cfg` WHERE `schedule_type` = \'ROTATIONAL\' AND `shift_group_id` IS NULL', 'SET @n013 = NULL');
PREPARE s013 FROM @q013; EXECUTE s013; DEALLOCATE PREPARE s013;
SET @ok013 = COALESCE(@ok013 AND @n013 = 0, 0);
SET @o013 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_type');
SET @q013 = IF(@ok013 AND @o013 = 0, 'ALTER TABLE `att_staff_schedule_cfg` ADD CONSTRAINT `ck_cfg_type` CHECK (
        (`schedule_type` = \'FIXED\' AND `shift_group_id` IS NULL AND `pattern_id` IS NULL AND `pattern_anchor` IS NULL AND `pattern_offset_weeks` = 0)
     OR (`schedule_type` = \'ROTATIONAL\' AND `shift_group_id` IS NOT NULL))', 'DO 0');
PREPARE s013 FROM @q013; EXECUTE s013; DEALLOCATE PREPARE s013;

SET @o013 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_type');
SET @k013 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_kind');
SET @q013 = IF(@ok013 AND @o013 = 1 AND @k013 = 1, 'ALTER TABLE `att_staff_schedule_cfg` DROP CONSTRAINT `ck_cfg_kind`', 'DO 0');
PREPARE s013 FROM @q013; EXECUTE s013; DEALLOCATE PREPARE s013;

-- ============================================================ the menu rows: only when the old constraint is back
SET @o013 = (SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg' AND CONSTRAINT_NAME = 'ck_cfg_type');
UPDATE `basic_admin_menu_tb`
   SET `menu_enable` = 1, `updated_dt` = NOW(), `updated_ip` = '', `updated_by` = 'migration-013-rollback'
 WHERE `updated_by` = 'migration-013' AND `menu_enable` = 0 AND `del` = 1 AND @ok013 AND @o013 = 1;

SELECT IF(@ok013 AND @o013 = 1, 'rollback 013: done (ck_cfg_type restored, menu rows switched on again)', 'rollback 013: nothing was changed') AS `step`;

-- VERIFICATION (read-only)
--   SELECT CONSTRAINT_NAME FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_schedule_cfg'
--     ORDER BY CONSTRAINT_NAME;                                                       -- ck_cfg_anchor, ck_cfg_dates, ck_cfg_offset, ck_cfg_pattern, ck_cfg_type
--   SELECT sub_menu_name, menu_enable, updated_by FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling' ORDER BY sub_menu_order;   -- all 1
