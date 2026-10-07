# Payroll calculation audit (Salary Statement)

Local work only (disposable database `cisapp_notif_test`); nothing was run against production. Builds on `fix-modified-lop-payroll.md` (commit 574ba66).

## 1. Architecture
1. **Attendance generation** (`generate_payroll.php` / `generate_payroll_more.php`) writes one `staff_payroll_tb` row per employee and month with the attendance results: `total_days`, `scheduled_days`, `working_days`, `a_present`, ..., `a_llp` (original LOP). It does not calculate money.
2. **Modified LOP** (`payroll_modified_lop.php`) writes `f_llp` on that row.
3. **Salary Statement** (`salary_statement.php`, "Go") is both the calculation and the report:
   - `staff_payroll_log` row (`payroll_type='Salary'`, per month) has `payroll_complete`.
   - **`payroll_complete = 1` (closed):** shows the stored values of `staff_payroll_tb` and writes nothing.
   - **otherwise (open):** recalculates every employee from the *current* master data, then writes the result back to `staff_payroll_tb` (`total_amount`, `lop_amount`, `gross_pay`, `pf_amount`, `esi_amount`, `loan_amount`, `other_deduction`, `rental_amount`, `hostel_amount`, `tds_amount`, `prof_tax`, `total_deduction`, `net_pay`, ...).
4. **`payroll_close.php`** sets `payroll_complete = 1` (freezes the month).
5. Every other payroll report reads the stored `staff_payroll_tb` values (section 7).

## 2. Dependency table
Payroll month `M` = first day of the month (`payroll_month_ref`). Period: `payroll_start` day of the previous month (or the 1st when `payroll_start = 1`) for one month.

| Payroll input | Source | Column | Used by | Recalculated? | Open payroll behavior | Closed payroll behavior |
|---|---|---|---|---|---|---|
| Employees listed | `staff_profile_tb` | `del`, `att_category`, `joined_date < first day of next month`, `releaving_date` (`0000-00-00` or `> M`) | statement list | yes, per view | live | stored rows shown |
| Pay components (Basic, Grade Pay, Spl. Al, HRA, Ph.D, Conveyance) | `salary_tb` (latest `del=1` row covering `M`) | `basic_pay`, `basic_margin`, `d_allowance`, `hra_allowance`, `m_allowance`, `c_allowance` | gross | yes | live | frozen |
| Which components count | `basic_setup_payroll_tb` (row = staff `att_category`) | `basic_pay`, `basic_margin`, `hra_allowance`, `d_allowance`, `m_allowance`, `c_allowance` (0/1) | gross | yes | live | frozen |
| PF applies | setup + `salary_tb` | `pf_calculation` (both must be 1) | PF | yes | live | frozen |
| PF amount | setup | `pf_percentage`, `salary_limit`, `pf_amount` | PF = `pf_amount` when Earning Pay >= `salary_limit`, else `round(Earning Pay * pf_percentage / 100)` | yes | live | frozen |
| ESI applies / amount | setup + `salary_tb`; `basic_pfesi_setup.esi_min` (window `from_month..to_month`) | `esi_calculation`, `esi_limit`, `esi_amount`; `esi_min` | ESI = `round(Earning Pay * esi_amount / 100)` when Earning Pay <= `esi_limit` and > `esi_min` | yes | live | frozen |
| TDS limit | setup | `tds_limit` | loaded into the array but **not used** by the statement | n/a | n/a | n/a |
| TDS amount | `salary_tds` | `tds_amount` (month) | TDS deduction | yes | live | frozen |
| Pay period / day counting | setup | `payroll_start`, `day_type` (1 = no joining/relieving day adjustment) | period start/end, joining and relieving adjustment | yes | live | frozen |
| Scheduled days, original LOP | `staff_payroll_tb` | `scheduled_days`, `a_llp` (written by attendance generation) | salary per day, LOP | **stored input** (re-generate attendance to refresh) | used as is | frozen |
| Modified LOP | `staff_payroll_tb` | `f_llp` | replaces `a_llp` when entered (0 counts) | yes | live | frozen |
| Joining adjustment | `staff_profile_tb` | `joined_date` | days from period start to joining added to LOP (only when `f_llp` is empty and `day_type != 1`) | yes | live | frozen |
| Resignation / relieving adjustment | `staff_profile_tb` | `releaving_date` ("Resignation Date"), `releaving_info`, `releaving_attachment` | days from the resignation date to the period end added to LOP when the date is inside the period (only when `f_llp` is empty) | yes | live | frozen |
| LOP deduction | calculated | - | gross if LOP days >= scheduled days, else `round(days * gross / scheduled days)`; plus `salary_lop_deductions.d_amount` | yes | live | frozen |
| Arrear | `salary_arrear` | `r_amount`, `r_close_amount`, month window | Earning Pay | yes | live | frozen |
| Loan / advance | `salary_advance` | `a_deduct_amount`, `salary_amount`, open/close month, `hold_month`, `status` | deduction | yes | live | frozen |
| Security deposit / refund | `security_deposit`; history of `staff_payroll_tb.security_deposit` | month window; refund in the month containing `releaving_date` | deduction / refund | yes | live | frozen |
| Other deduction | `salary_deductions` | `d_amount` (month) | deduction | yes | live | frozen |
| Rental / mess / free rental | `hostel_rental_tb`, `staff_hostel_tb` | `rental_amount`, month window | deductions | yes | live | frozen |
| Transport deduction | `staff_transport_setup_tb`, `transport_fee_tb` | `fee_amount`, `disc_date` | deduction | yes | live | frozen |
| Professional tax | calculated | stored `gross_pay` of earlier months in the half-year (`staff_payroll_tb`), relieving month | deduction (March / September, or the relieving month) | yes (history rows are stored inputs) | live | frozen |
| Net Pay | calculated | - | Earning Pay + advance - total deduction | yes | live | frozen |
| Payroll closed flag | `staff_payroll_log` | `payroll_complete` (type `Salary`, month) | chooses stored vs recalculate | - | `!= 1` | `= 1` |

## 3. Payroll Setup (`staff_payroll_setup.php` -> `basic_setup_payroll_tb`)
The page INSERTs a row and then UPDATEs it with every field posted (components, PF, ESI, TDS limit, pay start, day type, leave rules). The statement loads the whole table into an array on every run (`WHERE del=1`) and picks the row by the employee's `att_category`; nothing is cached and there is no effective date: **a setup change applies to every open month of that payroll type** and never to closed months. `tds_limit` is stored but not read by the statement.

## 4. Salary Setup
`salary_tb` holds each employee's components with `from_date`/`to_date`; the statement takes the newest `del=1` row covering the month, on every run. Open months follow salary-setup changes; closed months do not.

## 5. Resignation handling (existing rules)
Column: `staff_profile_tb.releaving_date` (set in the profile page as "Resignation Date"; reason `releaving_info`, letter `releaving_attachment`).
- Statement list: an employee is included only if `releaving_date` is `0000-00-00` or **later than the first day of the payroll month**. Attendance generation applies the same filter to who is generated, and counts a day as working when `releaving_date >= day`.
- Inside the period (`releaving_date` < period end), and when `day_type != 1` and `f_llp` is empty: the days from the resignation date to the period end are added to LOP. A resignation date at or after the period end adds nothing.
- Security deposit refund and relieving-month professional tax apply in the payroll month that contains the date.
- Clean-up: employees excluded by the list rule have their payroll row soft-deleted (`del=0`) when the statement runs.

## 6. Classification of what can be stale
| | Item | Result |
|---|---|---|
| A | Components, salary setup, pay-component flags, PF, ESI, TDS, arrears, advance/loan, other deduction, rentals, transport, Modified LOP, joining adjustment, resignation adjustment, LOP, Earning Pay, total deduction, Net Pay, stored columns | recalculated on every open view (after 574ba66) |
| B | All of the above | frozen when `payroll_complete = 1` (tested) |
| C (fixed) | Statement treated "rows exist" as closed | fixed in 574ba66 |
| C (fixed) | Joining adjustment leaked to the next employee: `$join_date_deduction` was added to LOP before it was reset for the current employee | fixed |
| C (fixed) | Employee excluded by a resignation date was soft-deleted (`del=0`), and when the date was later corrected or cleared the row with `a_llp`, `f_llp`, `scheduled_days` stayed hidden: an empty row was inserted, the whole salary was deducted (Net Pay -1,250 in the test) | fixed: the hidden row is restored |
| C (fixed) | Clean-up used `releaving_date < M` while the list excludes `<= M`: an employee with date = first of month disappeared from the statement but kept a visible stale stored row (still seen by downstream reports) | fixed: clean-up uses `<=` |
| C (fixed) | Relieving-month professional tax used `releaving_date >= M` with no upper bound: a resignation date in a later month charged Prof. Tax in earlier open months (month isolation) | fixed: only when the date is inside the payroll month |
| D | Resignation date on the first day of the month removes the employee from that month; with `payroll_start = 26` a date from 26-Aug to 31-Aug is before the 1st of September, so those days are in the September period but the employee is not paid in September (list filter uses the calendar month start, the period starts on the 26th) | existing rule kept; needs a business decision |
| D | Attendance generation counts the relieving day as working, the statement excludes an employee whose date equals the first of the month | needs a business decision |
| D | `(int)` cast of LOP days when the joining adjustment applies (a half day is dropped) | existing behaviour, not changed |
| D | `a_llp` / `scheduled_days` are stored attendance results; changing joining or resignation data does not regenerate them (the statement adds the adjustments on top) | by design (separate step) |
| D | `payroll_report.php` runs its own calculation from `a_llp` and ignores `f_llp`; downstream "LOP" day columns show `a_llp` (original days) while amounts use Modified LOP | not changed |

## 7. Downstream reports (all read stored `staff_payroll_tb`; none recalculate)
`payroll_consolidated_report.php`, `payroll_dashboard.php`, `payroll_group_report.php`, `payroll_individual_report*.php`, `payroll_monthly_report.php`, `payroll_pdf_widget.php`, `salary_summary.php`, `staff_payroll_widget.php`, `staff_tax_report*.php`, staff `payslip*.php`. They show the values of the last statement run for an open month, so after any master-data change the statement must be opened (Go) once to refresh them; closed months are final. `payroll_report.php` is the exception described above (own calculation, original LOP).

## 8. Fixes implemented (`salary_statement.php`, open-payroll branch only)
1. Per-employee reset of `$join_date_deduction` / `$releaving_date_deduction`.
2. Restore a payroll row hidden by the relieving-date clean-up when the employee is listed again (only when no visible row exists for the month).
3. Clean-up condition `releaving_date <= M` (matches the list rule).
4. Relieving-month professional tax only when the resignation date is inside the payroll month.
No formula, schema or closed-payroll behaviour changed.

## 9. Tests (host, disposable DB, restores everything it changes)
- `regression/payroll/modified_lop_statement_test.php` (19 checks, existing).
- `regression/payroll/master_data_statement_test.php` (new, 52 checks): original LOP; Payroll Setup (PF amount, PF percentage and limit, PF off, component off); salary component; resignation dates 02-Sep, 10-Sep, 24-Sep, period end, 30-Sep, 15-Oct, 01-Sep, 15-Aug, change and clear; joining date; Modified LOP 0 and 1; employee, month and stored-value checks; closed payroll freeze for setup, salary, Modified LOP and resignation changes.
- Against the code of commit 574ba66 the new test fails 10 checks (the four fixes above); with the fixes all pass.
- ESI is not exercised (no test employee has ESI enabled).

## 10. Remaining concerns
- Business decisions in section 6 (class D), notably the resignation boundary and the 26th-start period.
- Payroll Setup changes apply to every open month at once (no effective date).
- Opening a statement for an open month rewrites its stored values.
- Modified LOP page validation (not part of this change): `addslashes` instead of prepared statements, free text accepted, no 0..days range, closed months can still be written to, the update sets `del=1`.
- Payroll already viewed with the 6 Oct build in production froze at that moment; open months need the statement opened again after deployment.

## 11. Performance: prefetch (Salary Statement spinner)
Opening an open payroll used to run about 20 queries per employee (5,453 queries for 279 employees, 8,760 for 453), which on a remote database kept the page on the spinner. The open-payroll branch of `salary_statement.php` now loads the lookup tables once per run (salary, designation, payroll rows, arrears, advances, security deposits, deductions, LOP deductions, TDS, hostel/rental, transport, cheque, professional-tax history) with the same WHERE conditions minus the employee, and evaluates each employee from memory: 447 queries for 279 employees, 622 for 453 (local: 4.69 s to 0.32 s). Payroll formulas, business rules, recalculation on every Go and the stored result columns are unchanged; the updates to `staff_payroll_tb` are still one per employee.

The same change releases the PHP session lock (`session_write_close()`) after the header and sidebar have read the session in `salary_statement.php`, and after `widget.php` in `email_notification.php`, so a long statement no longer blocks the user's other requests.

Verified locally: old and new code give identical displayed rows and identical stored `staff_payroll_tb` columns for July, August and September on seeded edge cases (arrears, advances with hold months, security deposits and refunds, deductions, TDS, cheque, hostel/quarters/free rental, transport, newer salary rows, duplicate and hidden payroll rows, resignations, joiners). One early run showed a different displayed Net Pay for one test employee; it did not reproduce in four later runs (including old code against itself) and the stored values were identical. Rows that match more than once in a table (duplicates) are read in table order, so the order of id lists in stored columns could differ from the old per-employee query order; amounts are not affected.

## 12. PHP 8.4 hardening of the open-payroll statement
The amount columns read by the statement are varchar. Under PHP 8.4 an empty or non-numeric value in an arithmetic addition throws a TypeError that ends the request, so one such value in the master data left the page blank with the loader spinning (the page is cut off after its title). The additions for LOP deductions, arrears, advances (loan, advance pay), security deposits, hostel/quarters/free rental and the transport fee now cast the stored amount to a number first: empty or non-numeric values count as 0 again, valid numbers are unchanged. Separately, the security-deposit refund query used a connection variable (`mysqli_pms`) that is not defined anywhere in the application; it now falls back to the main connection when it is undefined, so an employee whose resignation date is inside the payroll month and who has a security-deposit row no longer stops the statement. No payroll formula, business rule or stored column changed; the refund logic itself is untouched.

Verified locally: valid seeded data gives identical displayed rows and identical stored `staff_payroll_tb` columns before and after the change, the 14 bad-value cases no longer end the page, and the resignation-with-security-deposit case completes. Note: a bad amount now counts as 0 without any warning, so the amount-entry pages should validate numbers (separate follow-up).

## 13. Resignation eligibility follows the payroll period
A payroll month covers a payroll *period* that starts on the payroll type's `payroll_start` day: the 1st of the month when `payroll_start` is 1, otherwise that day of the previous month (`payroll_start` 26: the September payroll is 26-Aug to 25-Sep). Whether a resigned employee is part of a payroll month is decided by that period, not by the calendar-month 1st:
- `payroll_start` > 1: resignation date on or after the period start is eligible (26-Aug to 25-Sep for September; the days after the resignation date are deducted by the existing LOP rule), before the period start is excluded (25-Aug and earlier). An employee who left on 26-Aug to 01-Sep worked part of the September period and is now listed and paid for those days; August's payroll already ended on 25-Aug.
- `payroll_start` 1 (and an unknown payroll type): unchanged, a resignation date after the 1st of the month is eligible.
- One shared helper (`payroll_period_lib.php`: `cis_payroll_period_start()`, `cis_resign_eligible_sql()`) is used by the Salary Statement (list, category dropdown and the clean-up of stale payroll rows, which are exact complements), attendance generation (`generate_payroll.php`) and the payroll-period report and entry pages (individual, summary, PDF, PF/payment lists, Modified LOP, TDS, deduction, LOP deduction, cheque, professional tax, group and tax range reports). Range reports use the inclusive first month variant, as they always did.
- Calendar-month pages intentionally stay calendar-month based: the consolidated report's "resigned in the month" counts, dashboard headcounts, the security-deposit refund window, and the advance, arrear and security-deposit entry pages (staff active today).
- The resignation LOP formula, the Modified LOP override (an entered `f_llp`, even 0, replaces the automatic resignation days) and closed-payroll freezing are unchanged. Tests: `regression/payroll/resignation_period_statement_test.php`.
