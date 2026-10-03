-- Scheduled Staff notifications: additive extension of announcement_tb
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Review, back up announcement_tb, then run once.
-- Rollback: 002_announcement_scheduling_rollback.sql
--
-- Verified schema before writing this file (announcement_tb, InnoDB, utf8mb4):
--   id, title, message, attachment_path, attachment_type, attachment_name,
--   target_audience, start_dt, expiry_dt, is_active, del, created_by,
--   created_dt, created_ip, updated_by, updated_dt, updated_ip
--   PRIMARY KEY (id) only - no other index.
-- None of the new columns/index below exist yet.
--
-- Pre-check (must return 0 rows; if it returns rows the migration was already applied):
--   SELECT column_name FROM information_schema.columns
--    WHERE table_schema = DATABASE() AND table_name = 'announcement_tb'
--      AND column_name IN ('status','priority','link_url','link_label');
--   SELECT index_name FROM information_schema.statistics
--    WHERE table_schema = DATABASE() AND table_name = 'announcement_tb'
--      AND index_name = 'idx_ann_active_window';
--
-- Semantics
--   status   : 0 = Draft, 1 = Published        (TINYINT, not ENUM)
--   priority : 0 = Normal, 1 = Important, 2 = Urgent
--   Start/expiry (start_dt / expiry_dt) are Asia/Kolkata wall-clock times; the
--   application compares them with an Asia/Kolkata "now" bound as a parameter.
--   is_active is kept in step with status by the application (1 = published) so
--   the other readers of announcement_tb (e.g. the student dashboard) keep working.
-- ---------------------------------------------------------------------------

-- announcement_tb.updated_dt is `timestamp NOT NULL DEFAULT '0000-00-00 00:00:00'`. Any ALTER
-- rebuilds the table and is rejected under NO_ZERO_DATE (verified: ERROR 1067). The application
-- itself drops these modes per connection (config.php), so do the same for this session only.
SET SESSION sql_mode = REPLACE(REPLACE(REPLACE(REPLACE(@@SESSION.sql_mode, 'NO_ZERO_DATE', ''), 'NO_ZERO_IN_DATE', ''), 'STRICT_TRANS_TABLES', ''), 'STRICT_ALL_TABLES', '');

ALTER TABLE `announcement_tb`
  ADD COLUMN `status`     TINYINT(1)   NOT NULL DEFAULT 0 AFTER `is_active`,
  ADD COLUMN `priority`   TINYINT(1)   NOT NULL DEFAULT 0 AFTER `status`,
  ADD COLUMN `link_url`   VARCHAR(500) NULL     AFTER `priority`,
  ADD COLUMN `link_label` VARCHAR(60)  NULL     AFTER `link_url`,
  -- active-window query: del = 1 AND status = 1 AND target_audience IN (..) AND start_dt <= ? AND expiry_dt >= ?
  ADD KEY `idx_ann_active_window` (`del`, `status`, `target_audience`, `start_dt`, `expiry_dt`);

-- Existing rows keep their current behaviour: an active row becomes Published.
UPDATE `announcement_tb` SET `status` = IF(`is_active` = 1, 1, 0);

-- Verify:
--   SHOW COLUMNS FROM announcement_tb;
--   SHOW INDEX FROM announcement_tb;
