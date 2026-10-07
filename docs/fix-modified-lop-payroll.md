# Fix: Modified LOP not reflected in the Payroll Statement

Local work only (disposable database `cisapp_notif_test`). Nothing was deployed or run against production.

## 1. Root cause
`salary_statement.php` decides between two behaviours:

- **Closed payroll** (`staff_payroll_log.payroll_complete = 1`): show the frozen values stored in `staff_payroll_tb` (`lop_amount`, `net_pay`, ...).
- **Open payroll**: recalculate every row from `staff_payroll_tb` (`a_llp`, `f_llp`, `scheduled_days`) and the employee's salary setup, write the result back to `staff_payroll_tb`, and display it.

Commit `8e480f8` (2026-10-02, "Fix salary statement payroll-complete gate...") changed the test from `payroll_complete == 1` to "payroll rows exist for this month/category". Attendance generation (`generate_payroll_more.php`) creates those rows first, so the statement always took the *stored* branch and never recalculated. A Modified LOP saved afterwards updated `f_llp`, but nothing read it again: LOP, Earning Pay, T.Deduction and Net Pay stayed at whatever had been stored earlier. That commit went to production with image `91c4ee8` (6 Oct 2026).

## 2. Affected files
- `salary_statement.php` (the gate; fixed)
- `payroll_modified_lop.php` (writes the value; unchanged, works correctly)
- `regression/payroll/modified_lop_statement_test.php` (new regression test)
- `.dockerignore` (`docs/` added so this note is never copied into the web image)

## 3. Data involved
Table `staff_payroll_tb`, one row per employee and month (`staff_id` = `staff_profile_tb.id`, `payroll_month` = first day of the month).

| Column | Meaning |
|---|---|
| `a_llp` | original (attendance-derived) LOP days, written by payroll generation |
| `f_llp` | **Modified LOP** (final LOP days), `varchar NOT NULL`; empty string = not modified |
| `scheduled_days` | days used as the divisor |
| `total_amount` | gross, written by the statement |
| `lop_amount`, `net_pay` | written by the statement |

`payroll_modified_lop.php` runs `UPDATE staff_payroll_tb SET f_llp=... WHERE id=<pay_id> AND staff_id=<staff_id>`, so it is tied to one employee and one month row.

## 4. Existing calculation (unchanged)
```
effective LOP days = f_llp if it has been entered (a value of 0 counts as entered), else a_llp (+ join/relieving-day adjustments, only when f_llp is empty)
salary per day     = gross / scheduled_days
LOP deduction      = gross                              if LOP days >= scheduled_days
                   = round(LOP days * salary per day)   otherwise
                     (+ any rows in salary_lop_deductions for the employee/month)
Earning Pay        = gross - LOP deduction + arrear
PF / ESI           = computed on Earning Pay (when enabled for the employee)
Net Pay            = Earning Pay + advance - total deduction
```
The code already handled `f_llp`; it was simply not being executed for open payrolls. Modified LOP **replaces** the original LOP (no double deduction).

## 5. Fix
`salary_statement.php`: the stored-values branch is used only when `payroll_complete == 1`; open payrolls are recalculated on every view (the behaviour before 8e480f8). The formula, the Modified LOP page and the schema are untouched. `payroll_modified_lop.php` only lists open months, which matches this design.

## 6. Example (employee 10036, September, gross 2,20,000, 31 days, original LOP 3)
| Modified LOP | LOP deduction | Earning Pay | Net Pay (Prof. Tax 1,250) |
|---|---|---|---|
| not set (original 3) | 21,290 | 1,98,710 | 1,97,460 |
| 2 | 14,194 | 2,05,806 | 2,04,556 |
| 1 | 7,097 (asserted by the test) | 2,12,903 (arithmetic) | 2,11,653 (arithmetic) |
| 0 | 0 | 2,20,000 | 2,18,750 |

Before the fix the statement kept showing the stored value (LOP 2,20,000 on the local copy) for every setting.

## 7. Tests
`regression/payroll/modified_lop_statement_test.php` (host PHP, disposable DB only, refuses to run unless the DB name ends in `_test`). It drives the real `payroll_modified_lop.php` and `salary_statement.php` as a Global admin and checks: original LOP used when not modified; Modified LOP 2, 1 and 0 each applied (not added to the original); Earning Pay and Net Pay identities; stored `lop_amount`/`net_pay` refreshed; a second employee unaffected; the same employee in another month unaffected; clearing the value returns to the original LOP; a closed payroll still shows frozen values. It restores the rows it changes.

## 8. Result
Fixed code: 19 passed, 0 failed. Original code (`git show HEAD:salary_statement.php`): 14 passed, 5 failed (the LOP/Net checks), which proves the test catches the bug. The test restored `staff_payroll_tb` and `staff_payroll_log` to identical content.

## 9. Operational notes
- The statement must be opened (Go / Generate) after saving Modified LOP; that run recalculates and stores the new values. Other reports (consolidated, bank, PDF) read the stored values and stay stale until then.
- Payrolls already closed are not recalculated (by design).
- Salary statement views write to `staff_payroll_tb` for open payrolls (as before 8e480f8); open the statement only for the month you intend to process.
