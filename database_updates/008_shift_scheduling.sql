-- Monthly Staff Shift Scheduling - part 1: SHIFT MASTER (tables att_shift_master, att_shift_scope) and its menu row in the existing "Staff Att." category
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Review, back up the menu tables (see BACKUP), then run ONCE per database, AFTER the application code
-- (att_shift_master.php, att_shift_master_more.php, att_shift_lib.php, assets/js/att_shift_master.js, assets/css/att_shift.css) is deployed.
-- Rollback: 008_shift_scheduling_rollback.sql
-- (Feature branch feature/monthly-rotational-shift-scheduling: later parts of the feature - scheduling type, shift groups, monthly schedules,
--  audit history - extend THIS file before it is released; it is released as one database update.)
--
-- What it does
--   A. creates TWO new tables (InnoDB, utf8mb4_general_ci):
--        att_shift_master  - the shifts: code (unique), name, type, start, end, break, cross-midnight, working minutes, colour, active, version
--        att_shift_scope   - department / staff-category eligibility of a shift (foreign key to att_shift_master)
--   B. adds ONE menu row: main menu 'Shift Scheduling' > 'Shift Master' (att_shift_master.php) in the category that holds staff_att_time.php
--      ("Staff Att."), found by link - never by a hard-coded id - listed after the category's existing main menus.
-- What it does NOT do
--   - no ALTER of any existing table; no existing row is changed (staff, attendance timing, rosters, calendar, policies, payroll, leave);
--   - NO shift rows (shifts are created by an administrator on the Shift Master page; suggestions taken from the current working times are
--     only shown there);
--   - NO permission rows: until an administrator grants the new menu row in the rights page, only 'Global' accounts can open the page
--     (the page and its endpoint check the right strictly).
-- Nothing in attendance or payroll reads the new tables.
--
-- Target server: MariaDB 10.4+ (no 10.5+ syntax). SET SESSION sql_mode = '' (session only, as 004-007).
--
-- BACKUP before running (MyISAM menu tables, no transaction to roll back):
--   mysqldump <db> basic_admin_menu_tb authentication_tb > pre_008_menu_and_rights.sql
--
-- PRE-CHECKS (read-only; expected results in the comments):
--   SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope');   -- 0
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_link, menu_enable, del
--     FROM basic_admin_menu_tb WHERE sub_menu_link = 'staff_att_time.php';             -- exactly 1 row, del=1, menu_enable=1 ("Staff Att." category)
--   SELECT id, category_name, del FROM admin_menu_category_tb WHERE id = <category_id above>;                                  -- Staff Att., del=1
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling';  -- 0 (the sidebar reads sub rows by main menu name alone)
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_master.php';                                     -- 0
-- If a menu check differs, part B adds nothing (guards below): fix the menu data first. Part A is safe to re-run (IF NOT EXISTS).
-- ---------------------------------------------------------------------------

SET SESSION sql_mode = '';

-- ============================================================ A. tables

-- A1. Shifts. Never deleted once in use: deactivated (is_active = 0). Rules (application, att_shift_lib.php): code A-Z 0-9 _ - (stored upper
--     case) unique among all shifts; name unique among active shifts; no two active shifts with the same start, end and break; start <> end;
--     end <= start = the shift ends on the next day (crosses_midnight = 1); 0 <= break < span; work_minutes = span - break.
CREATE TABLE IF NOT EXISTS `att_shift_master` (
  `id`               INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `shift_code`       VARCHAR(20)       NOT NULL,
  `shift_name`       VARCHAR(100)      NOT NULL,
  `shift_type`       VARCHAR(10)       NOT NULL DEFAULT 'GENERAL',     -- GENERAL | MORNING | EVENING | NIGHT
  `start_time`       TIME              NOT NULL,
  `end_time`         TIME              NOT NULL,
  `break_minutes`    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `crosses_midnight` TINYINT(1)        NOT NULL DEFAULT 0,
  `work_minutes`     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `display_color`    CHAR(7)           NOT NULL DEFAULT '',            -- #RRGGBB or empty
  `is_active`        TINYINT(1)        NOT NULL DEFAULT 1,
  `source_note`      VARCHAR(255)      NOT NULL DEFAULT '',            -- e.g. 'suggested from current working times (451 employees, 2026-11-03)'
  `row_version`      INT UNSIGNED      NOT NULL DEFAULT 1,             -- optimistic concurrency: +1 on every change
  `created_dt`       DATETIME          NOT NULL,
  `created_by`       VARCHAR(70)       NOT NULL DEFAULT '',
  `created_ip`       VARCHAR(45)       NOT NULL DEFAULT '',
  `updated_dt`       DATETIME          NULL DEFAULT NULL,
  `updated_by`       VARCHAR(70)       NOT NULL DEFAULT '',
  `updated_ip`       VARCHAR(45)       NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shift_code` (`shift_code`),
  KEY `ix_shift_active` (`is_active`),
  KEY `ix_shift_times` (`start_time`, `end_time`, `break_minutes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A2. Eligibility. No rows = every department and category. DEPT: staff_dept_master.id; CATEGORY: edu_setup_tb.id (category = 'Category',
--     the staff_profile_tb.job_category values). Rows of both types: both must match.
CREATE TABLE IF NOT EXISTS `att_shift_scope` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shift_id`    INT UNSIGNED NOT NULL,
  `scope_type`  VARCHAR(10)  NOT NULL,                                 -- DEPT | CATEGORY
  `scope_value` INT          NOT NULL,
  `created_dt`  DATETIME     NOT NULL,
  `created_by`  VARCHAR(70)  NOT NULL DEFAULT '',
  `created_ip`  VARCHAR(45)  NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_scope` (`shift_id`, `scope_type`, `scope_value`),
  KEY `ix_scope_value` (`scope_type`, `scope_value`),
  CONSTRAINT `fk_scope_shift` FOREIGN KEY (`shift_id`) REFERENCES `att_shift_master` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================ B. menu row (no permissions)

SET @at_rows  = (SELECT COUNT(*) FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'staff_att_time.php' AND `del` = 1 AND `menu_enable` = 1);
SET @at_id    = (SELECT `id` FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'staff_att_time.php' AND `del` = 1 AND `menu_enable` = 1 ORDER BY `id` LIMIT 1);
SET @at_cat   = (SELECT m.`category_id` FROM `basic_admin_menu_tb` m JOIN `admin_menu_category_tb` c ON c.`id` = m.`category_id` AND c.`del` = 1 WHERE m.`id` = @at_id);
SET @sm_free  = (SELECT COUNT(*) = 0 FROM `basic_admin_menu_tb` WHERE `main_menu_name` = 'Shift Scheduling' OR `sub_menu_link` = 'att_shift_master.php');
SET @sm_menu  = (SELECT MAX(`menu_id`) + 1 FROM `basic_admin_menu_tb`);                                                 -- the main menu's group number
SET @sm_order = (SELECT MAX(`main_menu_order`) + 1 FROM `basic_admin_menu_tb` WHERE `category_id` = @at_cat AND `del` = 1);   -- after the existing main menus

INSERT INTO `basic_admin_menu_tb`
  (`category_id`, `menu_id`, `menu_icon`, `main_menu_name`, `main_menu_order`, `sub_menu_name`, `sub_menu_link`, `sub_menu_order`, `menu_enable`,
   `created_dt`, `created_ip`, `created_by`, `updated_ip`, `updated_by`, `del`)
SELECT @at_cat, @sm_menu, t.`menu_icon`, 'Shift Scheduling', @sm_order, 'Shift Master', 'att_shift_master.php', 1, 1,
       NOW(), '', 'migration-008', '', '', 1
  FROM `basic_admin_menu_tb` t
 WHERE t.`id` = @at_id
   AND @at_rows = 1
   AND @at_cat IS NOT NULL
   AND @sm_free = 1;

-- ---------------------------------------------------------------------------
-- VERIFICATION (read-only)
--   SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
--     AND TABLE_NAME IN ('att_shift_master', 'att_shift_scope');                                            -- 2 rows, InnoDB, utf8mb4_general_ci
--   SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'att_shift_scope';  -- fk_scope_shift
--   SELECT id, category_id, menu_id, main_menu_name, main_menu_order, sub_menu_name, sub_menu_link, menu_enable, created_by
--     FROM basic_admin_menu_tb WHERE main_menu_name = 'Shift Scheduling';                                   -- 1 row, the category of staff_att_time.php
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id = (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_master.php');   -- 0
--   SELECT COUNT(*) FROM att_shift_master;                                                                  -- 0
--   SELECT * FROM basic_admin_menu_tb WHERE sub_menu_link = 'staff_att_time.php';                           -- unchanged
-- ---------------------------------------------------------------------------
