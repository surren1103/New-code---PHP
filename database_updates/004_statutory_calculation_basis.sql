-- Statutory Calculation Basis (Payroll Setup)
--
-- basic_setup_payroll_tb.statutory_basis : which salary figure the PF/ESI limits and percentages use for this payroll policy.
--                                          'GROSS' (default = behaviour before this setting existed) or 'BASIC_DA' (Basic Pay + DA).
-- staff_payroll_tb.statutory_base        : the figure that was actually used when that month was processed (so the EPF reports of closed months
--                                          never change when the setting is changed later). '' = processed before the setting existed -> gross pay.
--
-- Run once. The application works without it (it behaves as before and the new setting is not saved), so this can be applied before or after the
-- code is deployed. SET SESSION sql_mode is needed because these tables have zero-date defaults that a strict sql_mode refuses to ALTER.
-- Existing rows are not changed: every existing policy reads as 'GROSS'.

SET SESSION sql_mode = '';

ALTER TABLE basic_setup_payroll_tb
    ADD COLUMN statutory_basis VARCHAR(10) NOT NULL DEFAULT 'GROSS';

ALTER TABLE staff_payroll_tb
    ADD COLUMN statutory_base VARCHAR(12) NOT NULL DEFAULT '';
