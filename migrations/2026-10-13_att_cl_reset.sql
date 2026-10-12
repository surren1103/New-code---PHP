-- att_cl_reset: switch and effective date of the optional CL reset (see cis_cl_reset_config() in staff_attendance.php).
--
-- NOT APPLIED. Run it only after DBA approval, in the order of the rollout plan (code deployed first, switch off).
-- It is additive: nothing reads this table until staff_attendance.php of this change is deployed, and without a row with enabled=1 the
-- balances are exactly what they were before. The code treats a missing table as "reset off".
--
-- One row is used: the newest row with del=1. effective_date is any date inside the first payroll month of the new CL cycle; it is aligned
-- to every policy's own payroll start day by the code. enabled=0 (or removing the row) switches the reset off again at once for every
-- replica; it does NOT undo opening balances that were entered while it was on (see the rollout notes).

CREATE TABLE IF NOT EXISTS `att_cl_reset` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `effective_date` date NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `note` varchar(255) NOT NULL DEFAULT '',
  `created_dt` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(70) NOT NULL DEFAULT '',
  `updated_dt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_by` varchar(70) NOT NULL DEFAULT '',
  `del` int(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- ---- operating the switch (examples only - NOT executed by this file; run each by hand when its step of the rollout is reached) ----
-- 1) schedule it OFF:     INSERT INTO att_cl_reset (effective_date, enabled, note, created_by, updated_by) VALUES ('<YYYY-MM-DD>', 0, 'CL reset', '<admin>', '<admin>');
-- 2) switch it ON:        UPDATE att_cl_reset SET enabled=1, updated_by='<admin>', updated_dt=NOW() WHERE del=1 ORDER BY id DESC LIMIT 1;
-- 3) switch it OFF:       UPDATE att_cl_reset SET enabled=0, updated_by='<admin>', updated_dt=NOW() WHERE del=1 ORDER BY id DESC LIMIT 1;
-- 4) check the state:     SELECT id, effective_date, enabled, updated_by, updated_dt FROM att_cl_reset WHERE del=1 ORDER BY id DESC LIMIT 1;
