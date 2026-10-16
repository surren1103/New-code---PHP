-- Rollback of 005_special_allowance.sql (drops all three spl_allowance columns it added - salary_tb, staff_payroll_tb and basic_setup_payroll_tb; the application falls back to the behaviour before Special Allowance existed).
-- WARNING: this deletes any Special Allowance amounts entered after the migration. Export salary_tb / staff_payroll_tb first if any were saved.
SET SESSION sql_mode = '';

ALTER TABLE salary_tb DROP COLUMN spl_allowance;
ALTER TABLE staff_payroll_tb DROP COLUMN spl_allowance;
ALTER TABLE basic_setup_payroll_tb DROP COLUMN spl_allowance;
