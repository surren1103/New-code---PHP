-- Admin menu entries + permissions for the scheduled-announcement pages
-- ---------------------------------------------------------------------------
-- NOT executed automatically. Review, then run once per database.
--
-- Why: hrms_announcement_add.php / hrms_announcement_edit.php had NO menu row, and
-- cis_admin_page_gate() lets any logged-in admin through a page that has no menu
-- row. The pages now also fail closed in code, so after deploying them nobody but
-- 'Global' accounts can open them until the permission rows below are granted.
--
-- Verified before writing: admin_menu_category_tb id 31 = 'Notification' (del=1),
-- currently holding only 'Mail Trigger' (basic_admin_menu_tb id 519, menu_id 1).
-- The sidebar groups sub-menus by main_menu_name alone, so the main menu name must
-- be unique across categories: 'Announcements' is already used by Kiosk (category 16)
-- for the legacy TV announcements, hence 'HRMS Announcements' here.
--
-- Pre-check (must return 0 rows):
--   SELECT id FROM basic_admin_menu_tb
--    WHERE sub_menu_link IN ('hrms_announcement_add.php','hrms_announcement_edit.php');
-- ---------------------------------------------------------------------------

INSERT INTO `basic_admin_menu_tb`
  (`category_id`, `menu_id`, `menu_icon`, `main_menu_name`, `main_menu_order`,
   `sub_menu_name`, `sub_menu_link`, `sub_menu_order`, `menu_enable`,
   `created_dt`, `created_by`, `del`)
SELECT 31, 2, '', 'HRMS Announcements', 2, 'New', 'hrms_announcement_add.php', 1, 1, NOW(), 'migration', 1
 WHERE NOT EXISTS (SELECT 1 FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'hrms_announcement_add.php');

INSERT INTO `basic_admin_menu_tb`
  (`category_id`, `menu_id`, `menu_icon`, `main_menu_name`, `main_menu_order`,
   `sub_menu_name`, `sub_menu_link`, `sub_menu_order`, `menu_enable`,
   `created_dt`, `created_by`, `del`)
SELECT 31, 2, '', 'HRMS Announcements', 2, 'Manage', 'hrms_announcement_edit.php', 2, 1, NOW(), 'migration', 1
 WHERE NOT EXISTS (SELECT 1 FROM `basic_admin_menu_tb` WHERE `sub_menu_link` = 'hrms_announcement_edit.php');

-- ---------------------------------------------------------------------------
-- PERMISSIONS - deliberately NOT granted to anyone by default.
-- Set @grant_user_id to the web_account_setup.id of each admin who should manage
-- announcements (repeat the block per user), then run the block. Leave it NULL to
-- grant nothing. 'Global' accounts bypass menu permissions and need no row.
-- ---------------------------------------------------------------------------
SET @grant_user_id = NULL;   -- e.g. SET @grant_user_id = 127;

INSERT INTO `authentication_tb` (`user_id`, `department`, `menu_id`, `authentication`, `created_dt`, `created_by`, `del`)
SELECT @grant_user_id, 0, m.`id`, 1, NOW(), 'migration', 1
  FROM `basic_admin_menu_tb` m
 WHERE @grant_user_id IS NOT NULL
   AND m.`del` = 1
   AND m.`sub_menu_link` IN ('hrms_announcement_add.php', 'hrms_announcement_edit.php')
   AND NOT EXISTS (SELECT 1 FROM `authentication_tb` a
                    WHERE a.`user_id` = @grant_user_id AND a.`menu_id` = m.`id` AND a.`del` = 1);

-- Verify:
--   SELECT id, sub_menu_name, sub_menu_link FROM basic_admin_menu_tb WHERE category_id = 31;
--   SELECT * FROM authentication_tb WHERE menu_id IN (SELECT id FROM basic_admin_menu_tb WHERE sub_menu_link LIKE 'hrms_announcement%');
