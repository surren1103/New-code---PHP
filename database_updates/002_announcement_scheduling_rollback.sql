-- Rollback for 002_announcement_scheduling.sql
-- NOT executed automatically. Back up announcement_tb first.
-- Dropping the columns discards status / priority / link data; is_active (kept in
-- step with status by the application) still carries the published flag, so the
-- previous code keeps working after the rollback.

-- announcement_tb.updated_dt is `timestamp NOT NULL DEFAULT '0000-00-00 00:00:00'`. Any ALTER
-- rebuilds the table and is rejected under NO_ZERO_DATE (verified: ERROR 1067). The application
-- itself drops these modes per connection (config.php), so do the same for this session only.
SET SESSION sql_mode = REPLACE(REPLACE(REPLACE(REPLACE(@@SESSION.sql_mode, 'NO_ZERO_DATE', ''), 'NO_ZERO_IN_DATE', ''), 'STRICT_TRANS_TABLES', ''), 'STRICT_ALL_TABLES', '');

ALTER TABLE `announcement_tb`
  DROP KEY `idx_ann_active_window`,
  DROP COLUMN `link_label`,
  DROP COLUMN `link_url`,
  DROP COLUMN `priority`,
  DROP COLUMN `status`;

-- Menu / permission rollback (only if 003_announcement_menu_permissions.sql was applied):
--   DELETE a FROM authentication_tb a
--     JOIN basic_admin_menu_tb m ON m.id = a.menu_id
--    WHERE m.sub_menu_link IN ('hrms_announcement_add.php','hrms_announcement_edit.php');
--   DELETE FROM basic_admin_menu_tb
--    WHERE sub_menu_link IN ('hrms_announcement_add.php','hrms_announcement_edit.php');
