-- Special Allowance as a salary component separate from DA (d_allowance)
--
-- salary_tb.spl_allowance                : the employee's Special Allowance amount (same VARCHAR(12) style as the other salary components).
--                                          Existing rows get '0'. Nothing is copied from d_allowance and no existing amount is changed.
-- basic_setup_payroll_tb.spl_allowance   : Payroll Setup show/hide flag for the component (1 = used, like d_allowance / m_allowance).
--                                          Existing policies get 0 (hidden), so no existing salary entry, gross wage, PF or ESI figure changes
--                                          until someone ticks the component in Payroll Setup and enters amounts.
-- staff_payroll_tb.spl_allowance         : the Special Allowance of a processed month (like d_allowance there), so closed months in the Salary Statement
--                                          keep showing the amount that was paid. Existing rows get '0'.
--
-- NOT executed automatically. Review, then BACK UP ALL THREE tables it alters - salary_tb, staff_payroll_tb and basic_setup_payroll_tb - and run once.
-- Rollback: 005_special_allowance_rollback.sql
-- Not idempotent: it fails with "Duplicate column name" if a column is already there (ADD COLUMN IF NOT EXISTS needs MariaDB 10.0.2+; this
-- server is 10.4, but the file stays plain ALTERs to match 004).
--
-- Checked against the schema: salary_tb is MyISAM (so the ALTER copies the table, a few hundred rows) and has zero-date values (to_date
-- '0000-00-00' on most rows). The server sql_mode contains NO_ZERO_DATE, which makes that table copy fail, hence SET SESSION sql_mode = ''
-- (session only, same as 004). Without those zero dates it would not be needed.
-- Tested on MariaDB 10.4.32 only. It uses plain ADD COLUMN statements, but it has not been run on MySQL 5.7 or any other server version, so verify there first.
-- Default impact: every existing salary_tb / staff_payroll_tb row reads spl_allowance = '0' and every existing policy reads the flag 0. The application also works
-- before this is applied (it behaves as before; the Special Allowance field is just not shown or saved).

SET SESSION sql_mode = '';

ALTER TABLE salary_tb
    ADD COLUMN spl_allowance VARCHAR(12) NOT NULL DEFAULT '0' AFTER d_allowance;

ALTER TABLE basic_setup_payroll_tb
    ADD COLUMN spl_allowance INT(1) NOT NULL DEFAULT 0;

ALTER TABLE staff_payroll_tb
    ADD COLUMN spl_allowance VARCHAR(12) NOT NULL DEFAULT '0' AFTER d_allowance;
