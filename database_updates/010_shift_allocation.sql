-- ---------------------------------------------------------------------------
-- Monthly Staff Shift Scheduling - part 4: MONTHLY SHIFT ALLOCATION (the day-by-day schedule of Rotational employees), its DEPARTMENT
-- PUBLICATION (draft / published / amended, with published versions and their frozen snapshots), and the "Shift Allocation" menu row
-- (in the "Shift Scheduling" main menu of 008 / 009 / 009b)
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Requires 008_shift_scheduling.sql, 009_shift_groups.sql and 009b_rotation_patterns_menu.sql to be applied
-- first. Review, back up the menu tables (see BACKUP), then run ONCE per database, AFTER the application code of this part is deployed.
-- Rollback: 010_shift_allocation_rollback.sql.
--
-- !! ROLLBACK ORDER: roll back 010 BEFORE 009b, 009 and 008. 010's tables reference att_shift_group (009) and att_shift_master (008) with
-- !! foreign keys; 009's rollback run while 010's tables exist drops part of 009 and then STOPS at "DROP TABLE att_shift_group" (referenced
-- !! table), leaving a half-rolled-back database. Always: 010 rollback, then 009b, 009, 008.
--
-- What it does
--   A. creates FOUR new tables (InnoDB, utf8mb4_general_ci):
--        att_shift_schedule_day       one row per employee and date: a shift of the employee's group, a weekly off, or CLEARED
--        att_shift_schedule_publish   publication state of one department and one payroll month: DRAFT | PUBLISHED | AMENDED
--        att_shift_schedule_version   one row per publication of a department / payroll month (version 1, 2, ...)
--        att_shift_schedule_snapshot  the frozen content of each published version (what employees and HODs are shown, later part)
--   B. creates FOUR triggers that make published versions and snapshots immutable (UPDATE / DELETE rejected, SQLSTATE 45000):
--        trg010_ver_no_update, trg010_ver_no_delete    on att_shift_schedule_version
--        trg010_snap_no_update, trg010_snap_no_delete  on att_shift_schedule_snapshot
--   C. adds ONE menu row: 'Shift Allocation' (att_shift_allocation.php) in the same main menu and category as 009b's 'Rotation Patterns'
--      row (found by its link and creator, never by a hard-coded id), listed fourth, with the SAME enabled status (menu_enable) as that row.
-- What it does NOT do
--   - no ALTER of any existing table (008 / 009 tables included); no existing row is changed;
--   - NO schedule, publication or permission rows: only 'Global' accounts can open the new page until an administrator grants its menu row;
--   - no lock or payroll-close column or table: the editability of a date is decided live by the EXISTING Attendance Lock (att_period_lock,
--     leave_lock.php) and Payroll Close (staff_payroll_log.payroll_complete) through cis_plock_check() - nothing is copied or cached here.
-- Nothing in attendance, payroll, leave, roster, calendar or working-day (staff_att_working) processing reads these tables.
-- The Shift Master (008 code, cis_shift_usage()) already counts att_shift_schedule_day.shift_id: a shift used in a schedule keeps its
-- times and break.
--
-- Integrity enforced by the database (in addition to the application rules):
--   - ONE row per employee and date (uq_sd_staff_day): the department that saves the date first owns it (dept_id); the row is never
--     deleted - it is CLEARED, and a CLEARED row may later be taken over by another department (same row, no duplicate);
--   - a SHIFT day has a shift, a WEEKLY_OFF / CLEARED day has none; a shift on a holiday carries a note; payroll_month is the 1st of a month
--     and the date lies in the period window that month can have (payroll_start 1 .. 28: from the 1st of the previous month to its end);
--   - a department has ONE publication row per payroll month; DRAFT only before the first publication, PUBLISHED / AMENDED after it;
--   - version numbers are unique per publication; snapshot rows are unique per version, employee and date; versions and snapshots have
--     RESTRICT foreign keys, so a publication with versions and a version with snapshot rows cannot be deleted;
--   - groups and shifts referenced by a schedule day cannot be deleted (RESTRICT; the application never deletes them either);
--   - PUBLISHED DATA IS IMMUTABLE: four triggers (part B) reject every UPDATE and DELETE of att_shift_schedule_version and
--     att_shift_schedule_snapshot rows with SQLSTATE 45000 - for every account and every client, the application included. There is no
--     bypass. A correction after publication is a NEW version (republication); older versions stay exactly as published. Only the rollback
--     (DROP TABLE, with its data-loss confirmation) removes them.
--   NOT a foreign key on purpose: att_shift_schedule_day.cfg_id (att_staff_schedule_cfg.id) - the Phase 4C configuration screen deletes a
--   not-yet-started configuration row when it is cancelled; a key would make that cancel fail. A day whose cfg_id no longer matches the
--   employee's configuration is flagged by the application and blocks publication; it is never changed automatically.
--   staff_pk / dept_id refer to MyISAM tables (staff_profile_tb, staff_dept_master): no foreign key possible.
--
-- Target server: MariaDB 10.4+ (CHECK constraints are enforced from 10.2; CREATE TRIGGER IF NOT EXISTS from 10.1.4; no 10.5+ syntax).
-- SET SESSION sql_mode = '' (session only).
--
-- !! PRIVILEGES FOR THE TRIGGERS (part B) - check BEFORE a production deployment (DBA, read-only):
-- !!   SELECT @@log_bin, @@log_bin_trust_function_creators;
-- !!   SHOW GRANTS;
-- !! The account running this file needs the TRIGGER privilege on the database (besides CREATE / INSERT / REFERENCES). When binary
-- !! logging is ON (@@log_bin = 1) and @@log_bin_trust_function_creators = 0, MariaDB also requires the SUPER privilege to create a
-- !! trigger; without it part B fails (ERROR 1419) AFTER the four tables were created and BEFORE the menu row is added - then run
-- !! 010_shift_allocation_rollback.sql (empty tables: no confirmation needed), arrange the privilege with the DBA and run 010 again.
-- !! The triggers are created with DEFINER = the account running this file; that account must keep existing (a trigger whose definer is
-- !! dropped fails on use). mysqldump exports the triggers with the tables (default --triggers).
--
-- BACKUP before running (MyISAM menu tables, no transaction to roll back):
--   mysqldump <db> basic_admin_menu_tb authentication_tb > pre_010_menu_and_rights.sql
--
-- PRE-CHECKS (read-only; expected results in the comments):
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope',
--     'att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg',
--     'att_shift_audit_log');                                                                                         -- 8 (008 + 009 applied)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_schedule_day',
--     'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot');                     -- 0
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_period_lock';   -- 1 (writes
--     of the application fail closed without it)
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_link, menu_enable, del, created_by
--     FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_pattern.php';     -- exactly 1 row, 'Shift Scheduling', migration-009b, del=1
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php';                       -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling';                                -- 3
--   SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%';   -- 0
-- If a menu check differs, part C adds nothing (guards below). If 008 or 009 is not applied, part A stops at its FIRST statement (the
-- foreign keys of att_shift_schedule_day cannot be created) and nothing is created: apply 008, 009 and 009b, then 010.
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ A. tables (parents first)

-- A1. Schedule days. duty_date = the date the shift STARTS (a cross-midnight shift belongs to its start date, as in the Shift Master).
--     payroll_month = the employee's payroll month of duty_date (cis_payroll_month_ref_for_date() with the employee's OWN policy) when the
--     row was saved; the application re-checks it live (a policy change flags the day). dept_id = the owning department (staff_dept_master.id).
--     cfg_id / group_id = the Rotational configuration row and its group in effect on duty_date when saved. source: how the cell was filled
--     (MANUAL by hand, PATTERN from the rotation pattern, COPY from the employee's previous payroll period). is_holiday / holiday_kind: the
--     holiday state of the date for the employee when saved (ROSTER = staff holiday roster, CALENDAR = calendar_tb); note: mandatory for a
--     shift on a holiday (application and ck_sd_holiday_note). Never deleted: day_kind CLEARED removes an allocation (audit history kept).
CREATE TABLE IF NOT EXISTS `att_shift_schedule_day` (
  `id`            BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `staff_pk`      INT              NOT NULL,                           -- staff_profile_tb.id (MyISAM table: no FK possible)
  `duty_date`     DATE             NOT NULL,
  `payroll_month` DATE             NOT NULL,                           -- 1st of the payroll month (same key as staff_payroll_log / att_period_lock)
  `dept_id`       INT              NOT NULL,                           -- owning department, staff_dept_master.id (MyISAM: no FK)
  `cfg_id`        INT UNSIGNED     NOT NULL,                           -- att_staff_schedule_cfg.id when saved (no FK on purpose: see header)
  `group_id`      INT UNSIGNED     NOT NULL,
  `day_kind`      VARCHAR(12)      NOT NULL,                           -- SHIFT | WEEKLY_OFF | CLEARED
  `shift_id`      INT UNSIGNED     NULL DEFAULT NULL,
  `source`        VARCHAR(10)      NOT NULL DEFAULT 'MANUAL',          -- MANUAL | PATTERN | COPY
  `is_holiday`    TINYINT(1)       NOT NULL DEFAULT 0,
  `holiday_kind`  VARCHAR(12)      NOT NULL DEFAULT '',                -- '' | ROSTER | CALENDAR
  `note`          VARCHAR(255)     NOT NULL DEFAULT '',
  `row_version`   INT UNSIGNED     NOT NULL DEFAULT 1,                 -- optimistic concurrency: +1 on every change
  `created_dt`    DATETIME         NOT NULL,
  `created_by`    VARCHAR(70)      NOT NULL DEFAULT '',
  `created_ip`    VARCHAR(45)      NOT NULL DEFAULT '',
  `updated_dt`    DATETIME         NULL DEFAULT NULL,
  `updated_by`    VARCHAR(70)      NOT NULL DEFAULT '',
  `updated_ip`    VARCHAR(45)      NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sd_staff_day` (`staff_pk`, `duty_date`),
  KEY `ix_sd_unit` (`dept_id`, `payroll_month`, `staff_pk`),
  KEY `ix_sd_shift` (`shift_id`),
  KEY `ix_sd_cfg` (`cfg_id`),
  KEY `ix_sd_group` (`group_id`, `duty_date`),
  CONSTRAINT `fk010_sd_group` FOREIGN KEY (`group_id`) REFERENCES `att_shift_group` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk010_sd_shift` FOREIGN KEY (`shift_id`) REFERENCES `att_shift_master` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_sd_kind` CHECK ((`day_kind` = 'SHIFT' AND `shift_id` IS NOT NULL) OR (`day_kind` IN ('WEEKLY_OFF', 'CLEARED') AND `shift_id` IS NULL)),
  CONSTRAINT `ck_sd_source` CHECK (`source` IN ('MANUAL', 'PATTERN', 'COPY')),
  CONSTRAINT `ck_sd_holiday` CHECK ((`is_holiday` = 0 AND `holiday_kind` = '') OR (`is_holiday` = 1 AND `holiday_kind` IN ('ROSTER', 'CALENDAR'))),
  CONSTRAINT `ck_sd_holiday_note` CHECK (NOT (`day_kind` = 'SHIFT' AND `is_holiday` = 1 AND `note` = '')),
  CONSTRAINT `ck_sd_month` CHECK (DAYOFMONTH(`payroll_month`) = 1 AND `duty_date` >= `payroll_month` - INTERVAL 1 MONTH AND `duty_date` <= LAST_DAY(`payroll_month`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A2. Publication of one department and one payroll month (the rows of att_shift_schedule_day with that dept_id and payroll_month; each
--     employee keeps the dates of his / her own payroll period). Created as DRAFT by the first save of the unit; published_version = the
--     latest published version (0 = never published). A save after publication needs a reason and sets AMENDED (the last published
--     version stays what employees and HODs see until it is republished). Never back to DRAFT once published.
CREATE TABLE IF NOT EXISTS `att_shift_schedule_publish` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dept_id`           INT          NOT NULL,                           -- staff_dept_master.id (MyISAM: no FK)
  `payroll_month`     DATE         NOT NULL,
  `status`            VARCHAR(10)  NOT NULL DEFAULT 'DRAFT',           -- DRAFT | PUBLISHED | AMENDED
  `published_version` INT UNSIGNED NOT NULL DEFAULT 0,
  `published_dt`      DATETIME     NULL DEFAULT NULL,
  `published_by`      VARCHAR(70)  NOT NULL DEFAULT '',
  `amended_dt`        DATETIME     NULL DEFAULT NULL,
  `amended_by`        VARCHAR(70)  NOT NULL DEFAULT '',
  `amend_reason`      VARCHAR(500) NOT NULL DEFAULT '',
  `row_version`       INT UNSIGNED NOT NULL DEFAULT 1,
  `created_dt`        DATETIME     NOT NULL,
  `created_by`        VARCHAR(70)  NOT NULL DEFAULT '',
  `created_ip`        VARCHAR(45)  NOT NULL DEFAULT '',
  `updated_dt`        DATETIME     NULL DEFAULT NULL,
  `updated_by`        VARCHAR(70)  NOT NULL DEFAULT '',
  `updated_ip`        VARCHAR(45)  NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pub_unit` (`dept_id`, `payroll_month`),
  KEY `ix_pub_month` (`payroll_month`, `status`),
  CONSTRAINT `ck_pub_status` CHECK (`status` IN ('DRAFT', 'PUBLISHED', 'AMENDED')),
  CONSTRAINT `ck_pub_version` CHECK ((`status` = 'DRAFT' AND `published_version` = 0) OR (`status` IN ('PUBLISHED', 'AMENDED') AND `published_version` >= 1)),
  CONSTRAINT `ck_pub_month` CHECK (DAYOFMONTH(`payroll_month`) = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A3. Published versions. One row per publication (1, 2, ...): who, when, from where, the republication note, and a fingerprint of the
--     snapshot (counts + content hash). Inserted only: UPDATE and DELETE are rejected by triggers (part B).
CREATE TABLE IF NOT EXISTS `att_shift_schedule_version` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `publish_id`   INT UNSIGNED NOT NULL,
  `version_no`   INT UNSIGNED NOT NULL,
  `note`         VARCHAR(500) NOT NULL DEFAULT '',                     -- mandatory for a republication (application)
  `staff_count`  INT UNSIGNED NOT NULL DEFAULT 0,
  `day_count`    INT UNSIGNED NOT NULL DEFAULT 0,
  `content_hash` CHAR(32)     NOT NULL DEFAULT '',
  `published_dt` DATETIME     NOT NULL,
  `published_by` VARCHAR(70)  NOT NULL DEFAULT '',
  `published_ip` VARCHAR(45)  NOT NULL DEFAULT '',
  `user_agent`   VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ver_no` (`publish_id`, `version_no`),
  CONSTRAINT `fk010_ver_publish` FOREIGN KEY (`publish_id`) REFERENCES `att_shift_schedule_publish` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_ver_no` CHECK (`version_no` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A4. Snapshot of a published version: the unit's SHIFT and WEEKLY_OFF days (CLEARED days are not published) with the shift's code, name,
--     type, times, break and colour COPIED, so a published version stays exactly as published whatever happens later. Inserted only:
--     UPDATE and DELETE are rejected by triggers (part B).
--     shift_id is informational (no FK on purpose: the snapshot does not depend on any other row).
CREATE TABLE IF NOT EXISTS `att_shift_schedule_snapshot` (
  `id`               BIGINT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `version_id`       INT UNSIGNED      NOT NULL,
  `staff_pk`         INT               NOT NULL,
  `duty_date`        DATE              NOT NULL,
  `day_kind`         VARCHAR(12)       NOT NULL,                       -- SHIFT | WEEKLY_OFF
  `shift_id`         INT UNSIGNED      NULL DEFAULT NULL,
  `shift_code`       VARCHAR(20)       NOT NULL DEFAULT '',
  `shift_name`       VARCHAR(100)      NOT NULL DEFAULT '',
  `shift_type`       VARCHAR(10)       NOT NULL DEFAULT '',
  `start_time`       TIME              NULL DEFAULT NULL,
  `end_time`         TIME              NULL DEFAULT NULL,
  `break_minutes`    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `crosses_midnight` TINYINT(1)        NOT NULL DEFAULT 0,
  `work_minutes`     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `display_color`    CHAR(7)           NOT NULL DEFAULT '',
  `is_holiday`       TINYINT(1)        NOT NULL DEFAULT 0,
  `note`             VARCHAR(255)      NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_snap_day` (`version_id`, `staff_pk`, `duty_date`),
  KEY `ix_snap_staff` (`staff_pk`, `duty_date`),
  CONSTRAINT `fk010_snap_version` FOREIGN KEY (`version_id`) REFERENCES `att_shift_schedule_version` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_snap_kind` CHECK ((`day_kind` = 'SHIFT' AND `shift_id` IS NOT NULL AND `start_time` IS NOT NULL AND `end_time` IS NOT NULL AND `shift_code` <> '')
                                OR (`day_kind` = 'WEEKLY_OFF' AND `shift_id` IS NULL AND `start_time` IS NULL AND `end_time` IS NULL AND `shift_code` = ''))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================ B. immutability of published data (no bypass)
-- BEFORE UPDATE / BEFORE DELETE triggers that always fail: a published version and its snapshot rows can only be INSERTED. They fire for
-- every row of every UPDATE / DELETE statement, whoever runs it. Single-statement bodies (no DELIMITER needed). DROP TABLE (the rollback)
-- does not fire them and removes them with the table.

CREATE TRIGGER IF NOT EXISTS `trg010_ver_no_update` BEFORE UPDATE ON `att_shift_schedule_version` FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published shift schedule versions are immutable: att_shift_schedule_version rows cannot be updated.';

CREATE TRIGGER IF NOT EXISTS `trg010_ver_no_delete` BEFORE DELETE ON `att_shift_schedule_version` FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published shift schedule versions are immutable: att_shift_schedule_version rows cannot be deleted.';

CREATE TRIGGER IF NOT EXISTS `trg010_snap_no_update` BEFORE UPDATE ON `att_shift_schedule_snapshot` FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published shift schedule snapshots are immutable: att_shift_schedule_snapshot rows cannot be updated.';

CREATE TRIGGER IF NOT EXISTS `trg010_snap_no_delete` BEFORE DELETE ON `att_shift_schedule_snapshot` FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Published shift schedule snapshots are immutable: att_shift_schedule_snapshot rows cannot be deleted.';

-- ============================================================ C. menu row (no permissions)
-- Copies category, group number, icon, main menu order and enabled status of 009b's 'Rotation Patterns' row; inserted only while exactly
-- one live such row exists and no row links att_shift_allocation.php (re-running adds nothing).

SET @sp_rows  = (SELECT COUNT(*) FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_pattern.php' AND `created_by` = 'migration-009b' AND `del` = 1);
SET @sp_id    = (SELECT `id` FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_pattern.php' AND `created_by` = 'migration-009b' AND `del` = 1 ORDER BY `id` LIMIT 1);
SET @sa_free  = (SELECT COUNT(*) = 0 FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_allocation.php');

INSERT INTO `basic_admin_menu_tb`
  (`category_id`, `menu_id`, `menu_icon`, `main_menu_name`, `main_menu_order`, `sub_menu_name`, `sub_menu_link`, `sub_menu_order`, `menu_enable`,
   `created_dt`, `created_ip`, `created_by`, `updated_ip`, `updated_by`, `del`)
SELECT p.`category_id`, p.`menu_id`, p.`menu_icon`, p.`main_menu_name`, p.`main_menu_order`, 'Shift Allocation', 'att_shift_allocation.php', 4, p.`menu_enable`,
       NOW(), '', 'migration-010', '', '', 1
  FROM `basic_admin_menu_tb` p
 WHERE p.`id` = @sp_id
   AND @sp_rows = 1
   AND @sa_free = 1
   AND p.`main_menu_name` = 'Shift Scheduling';

-- ---------------------------------------------------------------------------
-- VERIFICATION (read-only)
--   SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN
--     ('att_shift_schedule_day', 'att_shift_schedule_publish', 'att_shift_schedule_version', 'att_shift_schedule_snapshot');
--        -- 4 rows, InnoDB, utf8mb4_general_ci
--   SELECT CONSTRAINT_NAME, TABLE_NAME, REFERENCED_TABLE_NAME, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
--     WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME LIKE 'fk010%';                                       -- 4 rows, RESTRICT
--   SELECT TRIGGER_NAME, EVENT_MANIPULATION, ACTION_TIMING, EVENT_OBJECT_TABLE FROM information_schema.TRIGGERS
--     WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'trg010%' ORDER BY TRIGGER_NAME;                    -- 4 rows, BEFORE
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_name, sub_menu_link, sub_menu_order, menu_enable, created_by
--     FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling' ORDER BY sub_menu_order;
--        -- 4 rows: Shift Master (008), Shift Groups (009), Rotation Patterns (009b), Shift Allocation (010, same category / group / icon /
--        -- menu_enable as Rotation Patterns)
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_allocation.php');  -- 0
-- ---------------------------------------------------------------------------
