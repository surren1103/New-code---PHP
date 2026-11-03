-- Monthly Staff Shift Scheduling - part 2: SHIFT GROUPS, ROTATION PATTERNS, STAFF SCHEDULING CONFIGURATION, AUDIT HISTORY, and the
-- "Shift Groups" menu row (in the "Shift Scheduling" main menu that 008 created)
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Requires 008_shift_scheduling.sql (Shift Master) to be applied first. Review, back up the menu tables (see
-- BACKUP), then run ONCE per database, AFTER the application code of this part is deployed.
-- Rollback: 009_shift_groups_rollback.sql.
--
-- !! ROLLBACK ORDER: roll back 009 BEFORE 008. 009's tables reference att_shift_master with foreign keys; 008's rollback run while
-- !! 009's tables exist deletes 008's menu row and att_shift_scope and then STOPS at "DROP TABLE att_shift_master" (referenced table),
-- !! leaving a half-rolled-back database. Always: 009_shift_groups_rollback.sql, then 008_shift_scheduling_rollback.sql.
--
-- What it does
--   A. creates SIX new tables (InnoDB, utf8mb4_general_ci):
--        att_shift_group          shift groups (code, name, optional home department, active, version)
--        att_shift_group_shift    the shifts a group may use
--        att_shift_pattern        rotation patterns of ONE group: a cycle of whole weeks (7, 14, ... 56 days) starting on a Monday
--        att_shift_pattern_day    one row per cycle day: a shift of the group's allowed list, or a weekly off
--        att_staff_schedule_cfg   Fixed / Rotational configuration of an employee, with effective dates
--        att_shift_audit_log      append-only change history of groups, allowed shifts, patterns and configurations
--   B. adds ONE menu row: 'Shift Groups' (att_shift_group.php) in the same main menu and category as 008's 'Shift Master' row (found by
--      its link, never by a hard-coded id), listed second, with the SAME enabled status (menu_enable) as that row.
-- What it does NOT do
--   - no ALTER of any existing table (008's tables included); no existing row is changed;
--   - NO configuration rows: an employee WITHOUT a row in att_staff_schedule_cfg is FIXED - exactly today's behaviour (Staff Working Time);
--     no existing employee becomes Rotational; rows are created only by an explicit save in the application;
--   - NO groups, patterns or permission rows: only 'Global' accounts can open the new page until an administrator grants its menu row.
-- Nothing in attendance, payroll, leave, roster or calendar processing reads these tables.
--
-- Integrity enforced by the database (in addition to the application rules):
--   - a pattern's shifts must be in its group's allowed list (composite FK pattern_day(group_id, shift_id) -> group_shift), so a shift
--     cannot be removed from a group while a pattern uses it;
--   - a configuration's pattern must belong to the configuration's group (composite FK cfg(pattern_id, shift_group_id) -> pattern);
--   - FIXED rows carry no group / pattern; ROTATIONAL rows always carry a group; effective_to >= effective_from;
--   - pattern cycles are 7, 14, 21, 28, 35, 42, 49 or 56 days; the pattern anchor date is a Monday; the start offset is in whole weeks;
--   - one configuration row per employee and start date (overlap of date ranges: application, under a row lock).
--   Shifts referenced by att_shift_group_shift / att_shift_pattern_day are "in use" for the Shift Master (008 code), so their times and
--   break can no longer change.
--
-- Target server: MariaDB 10.4+ (CHECK constraints are enforced from 10.2; no 10.5+ syntax). SET SESSION sql_mode = '' (session only).
--
-- BACKUP before running (MyISAM menu tables, no transaction to roll back):
--   mysqldump <db> basic_admin_menu_tb authentication_tb > pre_009_menu_and_rights.sql
--
-- PRE-CHECKS (read-only; expected results in the comments):
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
--     AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope');                                                    -- 2 (008 applied)
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_group',
--     'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log');   -- 0
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'att_period_lock';   -- 1 (writes
--     of the application fail closed without it)
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_link, menu_enable, del, created_by
--     FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_master.php';             -- exactly 1 row, 'Shift Scheduling', del=1
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_group.php';                             -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling';                                -- 1
-- If a menu check differs, part B adds nothing (guards below). If 008 is not applied, part A stops at att_shift_group_shift (its foreign
-- key to att_shift_master cannot be created) after att_shift_group was created: run 009_shift_groups_rollback.sql, apply 008, then 009.
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ A. tables (parents first)

-- A1. Shift groups. Deactivated, never deleted once referenced (FK RESTRICT). Code unique among all groups (application: stored upper
--     case, A-Z 0-9 _ -); name unique among active groups (application). dept_id = optional home department (staff_dept_master.id).
CREATE TABLE IF NOT EXISTS `att_shift_group` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_code`  VARCHAR(20)  NOT NULL,
  `group_name`  VARCHAR(100) NOT NULL,
  `dept_id`     INT          NULL DEFAULT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `row_version` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_dt`  DATETIME     NOT NULL,
  `created_by`  VARCHAR(70)  NOT NULL DEFAULT '',
  `created_ip`  VARCHAR(45)  NOT NULL DEFAULT '',
  `updated_dt`  DATETIME     NULL DEFAULT NULL,
  `updated_by`  VARCHAR(70)  NOT NULL DEFAULT '',
  `updated_ip`  VARCHAR(45)  NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_group_code` (`group_code`),
  KEY `ix_group_active` (`is_active`),
  CONSTRAINT `ck_group_active` CHECK (`is_active` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A2. Shifts a group may use. Adding a shift makes it "in use" for the Shift Master (times locked). A row cannot be deleted while a pattern
--     day of the group uses that shift (FK from att_shift_pattern_day).
CREATE TABLE IF NOT EXISTS `att_shift_group_shift` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id`   INT UNSIGNED NOT NULL,
  `shift_id`   INT UNSIGNED NOT NULL,
  `created_dt` DATETIME     NOT NULL,
  `created_by` VARCHAR(70)  NOT NULL DEFAULT '',
  `created_ip` VARCHAR(45)  NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_group_shift` (`group_id`, `shift_id`),
  KEY `ix_gs_shift` (`shift_id`),
  CONSTRAINT `fk009_gs_group` FOREIGN KEY (`group_id`) REFERENCES `att_shift_group` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk009_gs_shift` FOREIGN KEY (`shift_id`) REFERENCES `att_shift_master` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A3. Rotation patterns. Exactly one group (never changes: composite FKs below). The cycle is a whole number of weeks; day 1 of the cycle
--     is a Monday (the anchor dates of the configurations are Mondays), so weekly offs always fall on the same weekdays.
CREATE TABLE IF NOT EXISTS `att_shift_pattern` (
  `id`           INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `pattern_code` VARCHAR(20)      NOT NULL,
  `pattern_name` VARCHAR(100)     NOT NULL,
  `group_id`     INT UNSIGNED     NOT NULL,
  `cycle_days`   TINYINT UNSIGNED NOT NULL,                            -- 7, 14, 21, 28, 35, 42, 49 or 56
  `is_active`    TINYINT(1)       NOT NULL DEFAULT 1,
  `row_version`  INT UNSIGNED     NOT NULL DEFAULT 1,
  `created_dt`   DATETIME         NOT NULL,
  `created_by`   VARCHAR(70)      NOT NULL DEFAULT '',
  `created_ip`   VARCHAR(45)      NOT NULL DEFAULT '',
  `updated_dt`   DATETIME         NULL DEFAULT NULL,
  `updated_by`   VARCHAR(70)      NOT NULL DEFAULT '',
  `updated_ip`   VARCHAR(45)      NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pattern_code` (`pattern_code`),
  UNIQUE KEY `uq_pattern_group` (`id`, `group_id`),                    -- target of the composite FKs (pattern belongs to that group)
  KEY `ix_pattern_group` (`group_id`),
  CONSTRAINT `fk009_pattern_group` FOREIGN KEY (`group_id`) REFERENCES `att_shift_group` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_pattern_cycle` CHECK (`cycle_days` IN (7, 14, 21, 28, 35, 42, 49, 56)),
  CONSTRAINT `ck_pattern_active` CHECK (`is_active` IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A4. Pattern days: exactly one row per cycle day 1..cycle_days (completeness: application, in the same transaction as the pattern).
--     group_id is the pattern's group (FK pair to att_shift_pattern(id, group_id)); a SHIFT day's shift must be in that group's allowed list
--     (FK pair to att_shift_group_shift(group_id, shift_id)); a WEEKLY_OFF day has no shift.
CREATE TABLE IF NOT EXISTS `att_shift_pattern_day` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `pattern_id` INT UNSIGNED     NOT NULL,
  `group_id`   INT UNSIGNED     NOT NULL,
  `day_no`     TINYINT UNSIGNED NOT NULL,                              -- 1 = the Monday the cycle starts on
  `day_kind`   VARCHAR(12)      NOT NULL,                              -- SHIFT | WEEKLY_OFF
  `shift_id`   INT UNSIGNED     NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pattern_slot` (`pattern_id`, `day_no`),
  KEY `ix_pd_pattern_group` (`pattern_id`, `group_id`),
  KEY `ix_pd_group_shift` (`group_id`, `shift_id`),
  KEY `ix_pd_shift` (`shift_id`),
  CONSTRAINT `fk009_pd_pattern` FOREIGN KEY (`pattern_id`, `group_id`) REFERENCES `att_shift_pattern` (`id`, `group_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk009_pd_group_shift` FOREIGN KEY (`group_id`, `shift_id`) REFERENCES `att_shift_group_shift` (`group_id`, `shift_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk009_pd_shift` FOREIGN KEY (`shift_id`) REFERENCES `att_shift_master` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_pd_day` CHECK (`day_no` BETWEEN 1 AND 56),
  CONSTRAINT `ck_pd_kind` CHECK ((`day_kind` = 'SHIFT' AND `shift_id` IS NOT NULL) OR (`day_kind` = 'WEEKLY_OFF' AND `shift_id` IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A5. Scheduling configuration of an employee, dated. NO ROW = FIXED (Staff Working Time decides the times, as today).
--     effective_from = first day of one of the employee's OWN payroll periods (application, from the employee's attendance policy);
--     effective_to NULL = open. The date ranges of one employee never overlap (application, in a transaction with SELECT ... FOR UPDATE on
--     the employee's rows; the unique key refuses two rows starting the same day). An explicit FIXED row only ends a Rotational one.
--     ROTATIONAL: a group, optionally a pattern of THAT group (composite FK), a Monday anchor date (day 1 of the cycle) and an offset in whole
--     weeks (staggers employees on the same pattern, weekly offs stay on the same weekdays).
CREATE TABLE IF NOT EXISTS `att_staff_schedule_cfg` (
  `id`                   INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `staff_pk`             INT              NOT NULL,                    -- staff_profile_tb.id (MyISAM table: no FK possible)
  `schedule_type`        VARCHAR(12)      NOT NULL,                    -- FIXED | ROTATIONAL
  `shift_group_id`       INT UNSIGNED     NULL DEFAULT NULL,
  `pattern_id`           INT UNSIGNED     NULL DEFAULT NULL,
  `pattern_anchor`       DATE             NULL DEFAULT NULL,           -- a Monday
  `pattern_offset_weeks` TINYINT UNSIGNED NOT NULL DEFAULT 0,          -- 0 .. (cycle_days / 7) - 1 (application)
  `effective_from`       DATE             NOT NULL,
  `effective_to`         DATE             NULL DEFAULT NULL,
  `reason`               VARCHAR(255)     NOT NULL DEFAULT '',
  `row_version`          INT UNSIGNED     NOT NULL DEFAULT 1,
  `created_dt`           DATETIME         NOT NULL,
  `created_by`           VARCHAR(70)      NOT NULL DEFAULT '',
  `created_ip`           VARCHAR(45)      NOT NULL DEFAULT '',
  `updated_dt`           DATETIME         NULL DEFAULT NULL,
  `updated_by`           VARCHAR(70)      NOT NULL DEFAULT '',
  `updated_ip`           VARCHAR(45)      NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cfg_start` (`staff_pk`, `effective_from`),
  KEY `ix_cfg_group` (`shift_group_id`, `effective_from`),
  KEY `ix_cfg_pattern_group` (`pattern_id`, `shift_group_id`),
  CONSTRAINT `fk009_cfg_group` FOREIGN KEY (`shift_group_id`) REFERENCES `att_shift_group` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk009_cfg_pattern` FOREIGN KEY (`pattern_id`, `shift_group_id`) REFERENCES `att_shift_pattern` (`id`, `group_id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_cfg_type` CHECK (
        (`schedule_type` = 'FIXED' AND `shift_group_id` IS NULL AND `pattern_id` IS NULL AND `pattern_anchor` IS NULL AND `pattern_offset_weeks` = 0)
     OR (`schedule_type` = 'ROTATIONAL' AND `shift_group_id` IS NOT NULL)),
  CONSTRAINT `ck_cfg_pattern` CHECK ((`pattern_id` IS NULL AND `pattern_anchor` IS NULL AND `pattern_offset_weeks` = 0) OR (`pattern_id` IS NOT NULL AND `pattern_anchor` IS NOT NULL)),
  CONSTRAINT `ck_cfg_anchor` CHECK (`pattern_anchor` IS NULL OR WEEKDAY(`pattern_anchor`) = 0),
  CONSTRAINT `ck_cfg_offset` CHECK (`pattern_offset_weeks` <= 7),
  CONSTRAINT `ck_cfg_dates` CHECK (`effective_to` IS NULL OR `effective_to` >= `effective_from`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A6. Audit history. APPEND-ONLY: the application only inserts (no UPDATE / DELETE statement for this table exists in the code - checked by
--     the regression test). One batch_id per request. No foreign keys on purpose: history survives deactivation and rollback of other rows.
CREATE TABLE IF NOT EXISTS `att_shift_audit_log` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `batch_id`   CHAR(32)        NOT NULL,
  `entity`     VARCHAR(12)     NOT NULL,                               -- GROUP | GROUPSHIFT | PATTERN | CFG
  `entity_id`  BIGINT UNSIGNED NULL DEFAULT NULL,
  `staff_pk`   INT             NULL DEFAULT NULL,
  `action`     VARCHAR(20)     NOT NULL,                               -- CREATE | UPDATE | ACTIVATE | DEACTIVATE | SET_SHIFTS | SAVE | CANCEL | ASSIGN
  `before_json` LONGTEXT       NULL,
  `after_json`  LONGTEXT       NULL,
  `reason`     VARCHAR(500)    NOT NULL DEFAULT '',
  `page`       VARCHAR(100)    NOT NULL DEFAULT '',
  `changed_by` VARCHAR(70)     NOT NULL DEFAULT '',
  `changed_ip` VARCHAR(45)     NOT NULL DEFAULT '',
  `changed_dt` DATETIME        NOT NULL,
  `user_agent` VARCHAR(255)    NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `ix_audit_entity` (`entity`, `entity_id`, `changed_dt`),
  KEY `ix_audit_staff` (`staff_pk`, `changed_dt`),
  KEY `ix_audit_batch` (`batch_id`),
  KEY `ix_audit_dt` (`changed_dt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================ B. menu row (no permissions)

SET @sm_rows  = (SELECT COUNT(*) FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_master.php' AND `del` = 1);
SET @sm_id    = (SELECT `id` FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_master.php' AND `del` = 1 ORDER BY `id` LIMIT 1);
SET @sg_free  = (SELECT COUNT(*) = 0 FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_group.php');

INSERT INTO `basic_admin_menu_tb`
  (`category_id`, `menu_id`, `menu_icon`, `main_menu_name`, `main_menu_order`, `sub_menu_name`, `sub_menu_link`, `sub_menu_order`, `menu_enable`,
   `created_dt`, `created_ip`, `created_by`, `updated_ip`, `updated_by`, `del`)
SELECT m.`category_id`, m.`menu_id`, m.`menu_icon`, m.`main_menu_name`, m.`main_menu_order`, 'Shift Groups', 'att_shift_group.php', 2, m.`menu_enable`,
       NOW(), '', 'migration-009', '', '', 1
  FROM `basic_admin_menu_tb` m
 WHERE m.`id` = @sm_id
   AND @sm_rows = 1
   AND @sg_free = 1
   AND m.`main_menu_name` = 'Shift Scheduling';

-- ---------------------------------------------------------------------------
-- VERIFICATION (read-only)
--   SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN
--     ('att_shift_group', 'att_shift_group_shift', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg', 'att_shift_audit_log');
--                                                                                                -- 6 rows, InnoDB, utf8mb4_general_ci
--   SELECT CONSTRAINT_NAME, TABLE_NAME, REFERENCED_TABLE_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS
--    WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME LIKE 'fk009\_%';                    -- 8 foreign keys
--   SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()
--      AND TABLE_NAME IN ('att_shift_group', 'att_shift_pattern', 'att_shift_pattern_day', 'att_staff_schedule_cfg');   -- 10 check constraints
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_name, sub_menu_link, sub_menu_order, menu_enable, created_by
--     FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling' ORDER BY sub_menu_order;   -- 2 rows: Shift Master (008), Shift Groups (009)
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id = (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_group.php');  -- 0
--   SELECT (SELECT COUNT(*) FROM att_staff_schedule_cfg) cfg, (SELECT COUNT(*) FROM att_shift_group) grp,
--          (SELECT COUNT(*) FROM att_shift_pattern) pat, (SELECT COUNT(*) FROM att_shift_audit_log) aud;   -- 0, 0, 0, 0 (everyone stays Fixed)
--   SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_master.php';                -- unchanged
-- ---------------------------------------------------------------------------
