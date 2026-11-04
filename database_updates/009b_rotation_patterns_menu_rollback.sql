-- ---------------------------------------------------------------------------
-- Rollback of 009b_rotation_patterns_menu.sql: removes ONLY the 'Rotation Patterns' menu row (created_by = 'migration-009b').
-- No table and no pattern data is touched: the pattern tables belong to 009 and keep their rows (009's rollback removes them).
-- NOT executed automatically. Run BEFORE removing att_shift_pattern.php (so no menu entry points to a missing page).
--
-- !! ORDER: run THIS rollback BEFORE 009_shift_groups_rollback.sql.
--
-- PRE-CHECK (read-only): rights an administrator granted on the row. They are left in place, as the 007 / 008 / 009 rollbacks do: once the
-- menu row is gone no page or sidebar reads them (menu ids are not reused - AUTO_INCREMENT).
--   SELECT COUNT(*) FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_pattern.php'
--     AND created_by = 'migration-009b');
-- ---------------------------------------------------------------------------

DELETE FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'att_shift_pattern.php' AND `created_by` = 'migration-009b';

-- VERIFICATION (read-only)
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link = 'att_shift_pattern.php';                  -- 0
--   SELECT COUNT(*) FROM basic_admin_menu_tb WHERE sub_menu_link IN ('att_shift_master.php', 'att_shift_group.php');   -- 2 (unchanged)
