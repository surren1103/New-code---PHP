-- Rollback of 004_statutory_calculation_basis.sql (drops the two columns; the application falls back to the original behaviour).
SET SESSION sql_mode = '';

ALTER TABLE basic_setup_payroll_tb DROP COLUMN statutory_basis;
ALTER TABLE staff_payroll_tb DROP COLUMN statutory_base;
