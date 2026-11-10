# Shift Scheduling: Duty Planning and Staff Shift

Staff Att. › Shift Scheduling has two menus (database update 013):

| Menu | What it does |
|---|---|
| **Shift Allocation** (`att_shift_allocation.php`) | Monthly duty planning of a department's **Rotational** employees. Selection: Department, Month, Year, Off Day, Previous Month Shift, Employee ID / Name – Process, Cancel, Close. Process shows the schedule "Duty Planning – Month Year": employees as rows, the dates of the payroll period (the organisation's payroll start, 26th – 25th) as columns, a Shift Master shift or WEEKOFF per cell. Process fills only empty, changeable dates (Off Day as WEEKOFF; ticked: the previous month's shift of the same weekday). Row / date fill; Save shows a preview of every change and saves only after confirmation (a reason for dates before today); Cancel discards, Close returns to the selection. The grid scrolls horizontally with fixed employee names and date headers. |
| **Staff Shift** (`att_staff_shift.php`) | Two tabs. **Staff Shift**: department, searchable staff list (every employee, tagged Rotational / Regular), the month calendar of one employee. **Shift Edit**: a shift / Week off / Remove assignment for a date range and weekdays of selected **Rotational** employees (Regular employees cannot be ticked); preview and confirmation as above. |

Both save the same assignments (`att_staff_shift_day`, database update 012), so a duty planned in Shift Allocation is what Staff Shift shows, and the reverse.

**Shift type (Employee Profile › Shift Configuration):** only *Regular – Existing college attendance working hours* (the default, no row; no shift assignment is needed) and *Rotational – Eligible for rotational duty planning*. Each change has an effective date in the employee's own payroll periods; the panel shows the current type, a scheduled change and the history. A Rotational configuration has no shift group and no rotation pattern (013); configurations saved earlier with a group stay valid and count as Rotational.

**Rotational → Regular:** nothing is deleted. Duties already planned from the effective date stay as history and become read only (the save message and the panel give their number).

**Shift Master** (`att_shift_master.php`) stays the place where shift timings are maintained. It is not a menu any more (013 switches its menu row off), so only Global accounts can open it, through the "Shift Master" link at the right of the common navigation. **Shift Groups** and **Rotation Patterns** are no longer used: their menu rows are off, they are never linked, and the earlier group-based allocation (010 / 011: `att_shift_schedule_day`, publication) is kept as history – its days are shown read only ("Earlier allocation").

## Navigation

The Shift Scheduling pages show the same bar in the panel heading below the page title (`att_shift_nav.php`, `cis_shift_nav(basename(__FILE__))`; styles `.shn-*` in `assets/css/att_shift.css`): Shift Allocation, Staff Shift, and on the right the Shift Master link.

- The current page is highlighted (`aria-current="page"`) and always shown; Shift Groups / Rotation Patterns (reachable by address only) show only themselves as current.
- Every other page is linked only when `cis_admin_page_allowed($page, true)` allows it – the same strict check that page applies when it is opened – so an account never sees a link it would be refused on.
- The bar only links; each page keeps its own access check. The page is identified by its own file name, never by request values.

## Files

- `att_shift_allocation.php` – Duty Planning page shell; `att_shift_allocation_more.php` – its JSON endpoint (grid cells only); `assets/js/att_shift_allocation.js`, `assets/css/att_shift_allocation.css`
- `att_staff_shift.php` – Staff Shift page shell; `att_staff_shift_more.php` – its JSON endpoint (date range only); `assets/js/att_staff_shift.js`, `assets/css/att_staff_shift.css` (also the grid styles)
- `att_staff_shift_lib.php` – all planning rules (both pages); `att_staff_shift_cfg_lib.php` – Shift Configuration (Regular / Rotational)
- `att_shift_nav.php` – common navigation
- `database_updates/012_staff_shift.sql`, `013_simplify_shift_scheduling.sql` and their rollbacks
- `regression/payroll/staff_shift_test.php`, `staff_shift_cfg_test.php`, `shift_alloc_page_test.php`, `shift_nav_test.php`, `shift_013_test.php`, `staff_shift_rollback_test.php`

## Rules

- Any **active** Shift Master shift (or a week off) can be assigned to an active employee the account may see (Global: everybody; Limit: the `dept_authentication.dept_staff` list when populated) on a date the employee is **Rotational**. Every employee can be viewed.
- A date cannot be changed when the employee is Regular on it, is not employed on it, the payroll period cannot be determined safely, the period is locked (Attendance Lock) or closed (Payroll Close), or the date has a day of the earlier group-based allocation (history).
- Shown on a date: earlier allocation day › Duty Planning / Staff Shift assignment › holiday › unassigned.
- A change is previewed first; the save uses the preview's token, so anything changed in between makes it a conflict and nothing is saved. Only the selected employees and dates are written. Rows are never deleted (removing an assignment makes it `CLEARED`).
- A reason is required when a date before today changes. Every save is recorded in `att_shift_audit_log` (entity `STAFF_SHIFT`, before / after, with the page it was made on) and `log_tb`.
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

## Database update 013

Two changes, nothing created, dropped or deleted:

1. `att_staff_schedule_cfg`: the check `ck_cfg_type` (Rotational needs a group) is replaced by `ck_cfg_kind` (Rotational without group allowed; a pattern still needs its group). The new check is added before the old one is dropped.
2. `basic_admin_menu_tb`: the Shift Master, Shift Groups and Rotation Patterns rows are switched off (`menu_enable = 0`, `updated_by = 'migration-013'`); no row deleted, no right changed.

It refuses (and changes nothing) while 009 or 012 is missing. Run the read-only pre-checks in the file header on the target database first. Apply after 008 – 012 and after deploying this code; re-running is harmless.

**Rollback** (`013_simplify_shift_scheduling_rollback.sql`): restores `ck_cfg_type` and switches on exactly the rows marked by 013. It refuses while a Rotational configuration without a group exists (the old check cannot hold it; there is no override – decide a group for each, or end them, first). Deploy the previous code before running it.

## Known limitation – shift times after assignment

The Shift Master's "in use" check (`cis_shift_usage()` in `att_shift_lib.php`) does not count `att_staff_shift_day`. `att_shift_lib.php` is frozen Phase 3 code and is intentionally not changed, so:

- a shift's **start time, end time and break can still be edited** in the Shift Master after it was assigned in Staff Shift;
- the existing assignments then show the **new** times (the assignment stores the shift, not a copy of its times);
- a shift that is assigned **cannot be deleted** (foreign key), and deactivating it keeps existing assignments but removes it from the choices.

Until this is addressed separately, change the times of a shift in use by creating a new shift instead of editing it.

## Tests

`staff_shift_test.php` needs 008 – 013 applied with empty shift tables. **Do not run `shift_master_test.php` while 010 – 013 are applied**: it rolls back and re-applies 008, which fails on their foreign keys after deleting the Shift Master menu row. Run the full shift suite in this order: roll back 013, 012, 011, 010, 009b, 009 → `shift_master_test` → apply 009, 009b → `shift_group_test`, `shift_pattern_test` → apply 010, 011 → `shift_alloc_read_test`, `shift_alloc_save_test`, `shift_alloc_prefill_test`, `shift_alloc_publish_test` (the earlier group-based libraries, kept as history) → apply 012 → `staff_shift_rollback_test` → apply 013 → `staff_shift_cfg_test`, `shift_rows_lock_test`, `staff_shift_test`, `shift_alloc_page_test`, `shift_nav_test`, `shift_013_test`.
