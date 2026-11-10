# Staff Shift module

Staff Att. › Shift Scheduling › **Staff Shift** (`att_staff_shift.php`). Two tabs:

| Tab | What it does |
|---|---|
| Staff Shift | Department filter, searchable staff list (ID, name, designation), the month calendar of one employee with Prev / Next. Each date shows shift, Shift Allocation, week off, holiday, unassigned or not employed; the Regular duty timing (Att. Time) in grey for information. |
| Shift Edit | **By Individual**: selected staff, a shift / Week off / Remove assignment, a date range and weekdays; existing assignments are kept unless "Replace existing" is ticked. **By Department**: monthly grid (employees × dates of the payroll period) with a shift per cell, Process (Off Day as week off, optionally the previous month's shift of the same weekday, empty dates only), row / date fill, Save / Cancel / Close. Both modes show a preview (current → new for every date) and save only after confirmation. |

The Shift Master (create, edit, activate / deactivate shifts) and the other Shift Scheduling pages are reached through the common navigation below.

## Navigation

The five Shift Scheduling pages – Shift Master, Shift Groups, Rotation Patterns, Shift Allocation, Staff Shift – show the same bar of links in that order, in the panel heading below the page title (`att_shift_nav.php`, `cis_shift_nav(basename(__FILE__))`; styles `.shn-*` in `assets/css/att_shift.css`).

- The current page is highlighted (`aria-current="page"`) and always shown.
- Every other page is linked only when `cis_admin_page_allowed($page, true)` allows it – the same strict check that page applies when it is opened – so an account never sees a link it would be refused on. Global accounts see all five; a Limit account sees the pages it has an enabled right for, on an enabled menu row.
- The bar only links; each page keeps its own access check. The page is identified by its own file name, never by request values.
- Page-specific tabs are unchanged (Staff Shift's Staff Shift / Shift Edit; the detail tabs of Shift Groups and Rotation Patterns).

## Files

- `att_staff_shift.php` – page shell; `att_staff_shift_more.php` – JSON endpoint; `att_staff_shift_lib.php` – all rules
- `att_shift_nav.php` – common navigation of the five Shift Scheduling pages
- `assets/js/att_staff_shift.js`, `assets/css/att_staff_shift.css`
- `database_updates/012_staff_shift.sql` and `012_staff_shift_rollback.sql`
- `regression/payroll/staff_shift_test.php`, `regression/payroll/staff_shift_rollback_test.php`, `regression/payroll/shift_nav_test.php`

## Rules

- Any **active** Shift Master shift (or a week off) can be assigned to any active employee the account may see (Global: everybody; Limit: the `dept_authentication.dept_staff` list when populated).
- A date cannot be changed when the employee is not employed on it, the payroll period cannot be determined safely, the period is locked (Attendance Lock) or closed (Payroll Close), or the date has a Shift Allocation day (change it in Shift Allocation).
- Shown on a date: Shift Allocation day › Staff Shift assignment › holiday › unassigned.
- A change is previewed first; the save uses the preview's token, so anything changed in between makes it a conflict and nothing is saved. Only the selected employees and dates are written. Rows are never deleted (removing an assignment makes it `CLEARED`).
- A reason is required when a date before today changes. Every save is recorded in `att_shift_audit_log` (entity `STAFF_SHIFT`, before / after) and `log_tb`.
- **Not changed:** attendance, late marks, LOP, leave, payroll and the Individual Calendar do not read these assignments; they still use Time Schedule › Att. Time.

## Database update 012

One new table `att_staff_shift_day` (one row per employee and date; shift foreign key RESTRICT; kind check) and one menu row (`Staff Shift`, copied from the Shift Allocation row, no rights). No existing table is altered. Apply after 008, 009, 009b, 010 (and 011); roll back 012 **before** 010 / 009b / 009 / 008.

### Rollback safety

`012_staff_shift_rollback.sql` refuses while `att_staff_shift_day` has rows, unless the data loss is confirmed in the same session with exactly `SET @cis_012_drop_data = 'DROP STAFF SHIFT DATA';` (upper case, no extra spaces; cleared at the end of the run). Export the table first (command in the file header).

The protection does not depend on the client stopping at an error:

- the drop is a conditional statement: the table is counted again right before it and dropped only when it is still empty or the loss is confirmed;
- the menu row is deleted only after the table is gone, so the table and the menu row are removed together or not at all;
- values left in the session by an earlier run are reset first.

A refused run also fails one statement on purpose (`#1242 Subquery returns more than 1 row`) so the refusal is visible. Batch mode (`mariadb <db> < file`) and phpMyAdmin stop there; interactive `SOURCE` and `mariadb --force` continue, and the remaining statements change nothing. Run the rollback while nobody uses the Staff Shift page.

Why a new table: `att_shift_schedule_day` (010) requires a Rotational configuration and a shift group and belongs to the department publication, so it cannot hold assignments for any employee.

## Known limitation – shift times after assignment

The Shift Master's "in use" check (`cis_shift_usage()` in `att_shift_lib.php`) does not count `att_staff_shift_day`. `att_shift_lib.php` is frozen Phase 3 code and is intentionally not changed, so:

- a shift's **start time, end time and break can still be edited** in the Shift Master after it was assigned in Staff Shift;
- the existing assignments then show the **new** times (the assignment stores the shift, not a copy of its times);
- a shift that is assigned **cannot be deleted** (foreign key), and deactivating it keeps existing assignments but removes it from the choices.

Until this is addressed separately, change the times of a shift in use by creating a new shift instead of editing it.

## Tests

`staff_shift_test.php` needs 008 – 010 and 012 applied with empty shift tables. `staff_shift_rollback_test.php` needs 012 applied with an empty `att_staff_shift_day`; it runs the rollback as a client that continues after an error, one that stops at the first error, and as one multi-statement call, with the table populated and empty, and applies 012 again at the end. **Do not run `shift_master_test.php` while 010 or 012 are applied**: it rolls back and re-applies 008, which fails on their foreign keys after deleting the Shift Master menu row. Run the full shift suite in this order: roll back 012, 011, 010, 009b, 009 → `shift_master_test` → apply 009, 009b → `shift_group_test`, `shift_pattern_test`, `staff_shift_cfg_test` → apply 010, 011 → `shift_alloc_read_test`, `shift_alloc_save_test`, `shift_alloc_prefill_test`, `shift_alloc_publish_test`, `shift_alloc_page_test`, `shift_rows_lock_test` → apply 012 → `staff_shift_test`, `staff_shift_rollback_test`, `shift_nav_test` (needs 008 – 012 applied).
