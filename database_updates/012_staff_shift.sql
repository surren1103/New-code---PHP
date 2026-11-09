-- ---------------------------------------------------------------------------
-- Monthly Staff Shift Scheduling - part 5: STAFF SHIFT (att_staff_shift.php: Staff Shift calendar, Shift Edit, link to the Shift Master)
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Requires 008, 009, 009b and 010 to be applied first. Review, back up the menu tables (see BACKUP), then run
-- ONCE per database, AFTER the application code of this part is deployed. Rollback: 012_staff_shift_rollback.sql.
--
-- Why a new table: the Staff Shift module assigns ANY active Shift Master shift (or a weekly off) to ANY active employee, Regular or
-- Rotational, for a date. att_shift_schedule_day (010) cannot hold these assignments: its rows require a Rotational configuration (cfg_id)
-- and a shift group (group_id NOT NULL, foreign key to att_shift_group), are owned by one department and belong to the department's
-- publication. Changing 010 would change the approved Shift Allocation rules; this part leaves 010 exactly as it is.
--
-- What it does
--   A. creates ONE new table (InnoDB, utf8mb4_general_ci):
--        att_staff_shift_day   one row per employee and date: a Shift Master shift, a weekly off, or CLEARED (an assignment removed later)
--   B. adds ONE menu row: 'Staff Shift' (att_staff_shift.php) in the 'Shift Scheduling' main menu (found by the link and creator of 010's
--      'Shift Allocation' row, never by a hard-coded id), listed fifth, with the SAME enabled status (menu_enable) as that row.
-- What it does NOT do
--   - no ALTER of any existing table (008 / 009 / 010 / 011 tables included); no existing row is changed;
--   - NO assignment or permission rows: only 'Global' accounts can open the new page until an administrator grants its menu row;
--   - no lock or payroll-close column: the editability of a date is decided live by the EXISTING Attendance Lock (att_period_lock) and
--     Payroll Close (staff_payroll_log.payroll_complete) through cis_plock_check().
-- Nothing in attendance, late marks, LOP, leave, payroll, roster, the Individual Calendar or working-day (staff_att_working) processing
-- reads this table. A shift referenced here cannot be deleted (foreign key); the Shift Master's "in use" count (cis_shift_usage(), Phase 3
-- code, unchanged) does not include this table, so a shift's times can still be edited after it was assigned here.
--
-- Integrity enforced by the database (in addition to the application rules, att_staff_shift_lib.php):
--   - ONE row per employee and date (uq_ssd_staff_day); the row is never deleted - removing an assignment makes it CLEARED;
--   - a SHIFT day has a shift, a WEEKLY_OFF / CLEARED day has none (ck_ssd_kind);
--   - a referenced shift cannot be deleted (RESTRICT; the application never deletes shifts either).
--   staff_pk refers to a MyISAM table (staff_profile_tb): no foreign key possible.
-- Every change is recorded in att_shift_audit_log (009's table; entity STAFF_SHIFT, before / after of every changed date) and in log_tb.
--
-- Target server: MariaDB 10.4+ (CHECK constraints are enforced from 10.2; no 10.5+ syntax). SET SESSION sql_mode = '' (session only).
--
-- BACKUP before running (MyISAM menu tables, no transaction to roll back):
--   mysqldump <db> basic_admin_menu_tb authentication_tb > pre_012_menu_and_rights.sql
--
-- PRE-CHECKS (read-only; expected results in the comments):
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_audit_log',
--     'att_shift_schedule_day');                                                                                       -- 3 (008, 009, 010 applied)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day';    -- 0
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_link, menu_enable, del, created_by
--     FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php';    -- exactly 1 row, 'Shift Scheduling', migration-010, del=1
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php';                             -- 0
-- If a menu check differs, part B adds nothing (guards below): fix the menu data first. Part A is safe to re-run (IF NOT EXISTS).
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ A. table

-- Time stamps (created_dt / updated_dt) are UTC (UTC_TIMESTAMP()), as in the tables of 010; the page shows them in IST with a label.
CREATE TABLE IF NOT EXISTS `att_staff_shift_day` (
  `id`            BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `staff_pk`      INT              NOT NULL,                           -- staff_profile_tb.id (MyISAM table: no FK possible)
  `duty_date`     DATE             NOT NULL,
  `day_kind`      VARCHAR(12)      NOT NULL,                           -- SHIFT | WEEKLY_OFF | CLEARED
  `shift_id`      INT UNSIGNED     NULL DEFAULT NULL,
  `note`          VARCHAR(255)     NOT NULL DEFAULT '',                -- the reason given for the latest change ('' when none was needed)
  `row_version`   INT UNSIGNED     NOT NULL DEFAULT 1,                 -- optimistic concurrency: +1 on every change
  `created_dt`    DATETIME         NOT NULL,
  `created_by`    VARCHAR(70)      NOT NULL DEFAULT '',
  `created_ip`    VARCHAR(45)      NOT NULL DEFAULT '',
  `updated_dt`    DATETIME         NULL DEFAULT NULL,
  `updated_by`    VARCHAR(70)      NOT NULL DEFAULT '',
  `updated_ip`    VARCHAR(45)      NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ssd_staff_day` (`staff_pk`, `duty_date`),
  KEY `ix_ssd_date` (`duty_date`),
  KEY `ix_ssd_shift` (`shift_id`),
  CONSTRAINT `fk012_ssd_shift` FOREIGN KEY (`shift_id`) REFERENCES `att_shift_master` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_ssd_kind` CHECK ((`day_kind` = 'SHIFT' AND `shift_id` IS NOT NULL) OR (`day_kind` IN ('WEEKLY_OFF', 'CLEARED') AND `shift_id` IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================ B. menu row (no permissions)
-- Copies category, group number, icon, main menu order and enabled status of 010's 'Shift Allocation' row; inserted only while exactly
-- one live such row exists and no row links att_staff_shift.php (re-running adds nothing).

SET @sa_rows  = (SELECT COUNT(*) FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_allocation.php' AND `created_by` = 'migration-010' AND `del` = 1);
SET @sa_id    = (SELECT `id` FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_allocation.php' AND `created_by` = 'migration-010' AND `del` = 1 ORDER BY `id` LIMIT 1);
SET @ss_free  = (SELECT COUNT(*) = 0 FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_staff_shift.php');

INSERT INTO `basic_admin_menu_tb`
  (`category_id`, `menu_id`, `menu_icon`, `main_menu_name`, `main_menu_order`, `sub_menu_name`, `sub_menu_link`, `sub_menu_order`, `menu_enable`,
   `created_dt`, `created_ip`, `created_by`, `updated_ip`, `updated_by`, `del`)
SELECT a.`category_id`, a.`menu_id`, a.`menu_icon`, a.`main_menu_name`, a.`main_menu_order`, 'Staff Shift', 'att_staff_shift.php', 5, a.`menu_enable`,
       NOW(), '', 'migration-012', '', '', 1
  FROM `basic_admin_menu_tb` a
 WHERE a.`id` = @sa_id
   AND @sa_rows = 1
   AND @ss_free = 1
   AND a.`main_menu_name` = 'Shift Scheduling';

-- ---------------------------------------------------------------------------
-- VERIFICATION (read-only)
--   SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_staff_shift_day';
--        -- 1 row, InnoDB, utf8mb4_general_ci
--   SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
--     WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk012_ssd_shift';                                  -- 1 row, att_shift_master, RESTRICT
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_name, sub_menu_link, sub_menu_order, menu_enable, created_by
--     FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling' ORDER BY sub_menu_order;
--        -- 5 rows: Shift Master (008), Shift Groups (009), Rotation Patterns (009b), Shift Allocation (010), Staff Shift (012, same category /
--        -- group / icon / menu_enable as Shift Allocation)
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id = (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_staff_shift.php');  -- 0
-- ---------------------------------------------------------------------------
