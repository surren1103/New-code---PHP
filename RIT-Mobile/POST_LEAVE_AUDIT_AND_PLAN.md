# Post-Leave (Defaulter Request): audit and plan

Status: **Phase A implemented locally** (see [POST_LEAVE_IMPLEMENTATION.md](POST_LEAVE_IMPLEMENTATION.md)). Phase B is not started.
This file was written from the audit delivered before Phase A. It was never saved at the time, so it is reconstructed here from that audit and from the code.
Statements marked **OWNER DECISION REQUIRED** are business rules the code does not settle; Phase A preserved current behaviour for all of them and invented nothing.

## 1. What Post-Leave is

A staff member regularises **past** days on which attendance shows Absent, Late or Permission. The staff web portal flow:

1. `staff/defaulter_request.php` builds a list of "entries" from a day-by-day attendance scan (server side) and shows a **Go** button per entry.
2. Go loads the form (type Unauthorized/Others; for Absent: Personal / OD / OFF, OD type, reason). Every change calls `defaulter_request_more.php` **flag 1**, which returns the per-day preview HTML.
3. Submit calls **flag 2**, which writes `att_defaulter` (header), `att_defaulter_more` (one row per day) and `att_leave_task` (timetable rows) and returns the receipt HTML. **Flag 3** re-prints a receipt.
4. HOD approval is in `staff/staff_defaulter_approve.php` (status 1 approved / 2 rejected; can rewrite the per-day `m_att`/`e_att`). There is no staff-side cancel.

Statuses: 0 Pending, 1 Approved, 2 Rejected, 3 Cancelled. Tables are MyISAM (no transactions).

## 2. Rules (kept exactly)

Entry list (`defaulter_request.php`)
- Scan from `today - defaulter_apply days`, never before 2016-08-17 and not before the joining date.
- Each day: `getAttendance()` gives a status per session. Sessions covered by a pending/approved Pre-Leave row become `le`; a pending/approved permission request covering the punch times marks `p`.
- Holidays (`s='h'`) are skipped (and can be bridged by a run). Same-status sessions form runs; a run is closed only when the status changes, **so the run still in progress on the last day is never listed**.
- Listed: runs whose type is not `p`/`le`. State comes from `att_defaulter` (same staff, from, to, from-session, type, status<=1; `t_session` is ignored): none = open, pending = "Waiting for Approval", approved = hidden, rejected/cancelled = open again.

Preview (flag 1) and submit data
- Calendar from `getAttendanceTime()` (index 4 = `w`). Day count honours `inc_lr_holiday` for Absent.
- Absent: `c_datediff = floor((today - entry end date)/86400)` against `cl/el/od_defaulter_days` (reversed against Pre-Leave: the older the entry the fewer types are allowed). EL needs `min_el`, balance, `max_el`, no CL taken, and a 3-day range may not start on Saturday. CL excludes Monday and needs `taken + day <= allow_leave`. OD and OFF fall back to LOP; OFF is capped by `allow_off` and has no Monday rule. Otherwise LOP.
- Late/Permission: one row per **working** day, type `la`/`pe`, counted 1 each, no balance used; session text from `getAttendance()` punch times.
- Per-day row: full day writes `m_att` and `e_att`, forenoon only `m_att`, afternoon only `e_att`; `a_matt`/`a_eatt` mirror them; counters 0.5/1.
- Request number = highest `request_id` among `del=1` rows + 1.

## 3. Defects found in the web handler (all fixed in Phase A unless noted)

| # | Defect | Phase A |
|---|---|---|
| 1 | `att_leave_type[]` reached the INSERT unescaped (SQL injection) | fixed: prepared statements, type comes from the server plan |
| 2 | Flag 3 `id` unescaped (SQL injection) | fixed: digits only |
| 3 | No page-right check in the AJAX handler (relied on `header.php`, which loads after the handler) | fixed: `cis_staff_page_allowed('defaulter_request.php')` for every flag |
| 4 | Browser-supplied dates, sessions, types, totals and task rows trusted | fixed: server rebuilds entry, rules, plan and tasks; posted rows must equal the plan |
| 5 | No CSRF protection | fixed for submit (web token in the form); flag 3 not changed (the UI never calls it) |
| 6 | Request number race (two requests could get the same number) | fixed for web and API: named lock `cis_post_leave_request` |
| 7 | On an empty table the first request was silently not inserted | fixed: first number is 1 |
| 8 | `status` and `comments` not set in the INSERT | fixed: explicit 0 and '' |
| 9 | Reason printed unescaped on the receipt | fixed: escaped |
| 10 | Flag 3 rewrites task rows (re-activates the first soft-deleted row) | **not changed** (behaviour kept; owner decision) |
| 11 | Same logic duplicated in `attendance/defaulter_more.php` and `hostel/defaulter.php` | **not changed** (Phase B) |
| 12 | Race with those two legacy copies: they still allocate numbers without the lock | open (Phase B) |

## 4. Design (Phase A)

- `staff_postleave_lib.php`: `cis_pl_entries`, `cis_pl_plan`, `cis_pl_find_conflict`, `cis_pl_validate`, `cis_pl_submit`, `cis_pl_load_request` (+ small helpers). Reuses `cis_leave_q/x`, `cis_leave_staff`, `cis_leave_policy`, `cis_leave_classes`, `cis_leave_od_types`, the web CSRF helper. Does **not** reuse `cis_leave_plan()` (different rules).
- API: `mobile_api/post_leave_options.php` (GET), `post_leave_preview.php`, `post_leave_submit.php` (POST JSON, `X-CSRF-Token`), helpers in `_post_leave.php`.
- The client sends **intent only** (`entry_id`, `leave_apply`, `kind`, `od_type`, `reason`). `entry_id` is an opaque hash re-derived from the server's list on every call.
- Submit order: named lock, re-auth, permission, rebuild entries, verify entry_id, intent validation, duplicate/overlap, recompute plan, compare fingerprint (409 `preview_stale`), rate limit, request number, header, day rows, tasks, audit row, release lock in `finally`; compensating clean-up of exactly the rows created.
- Rate limits: preview 60/hour/session, submit 10/hour/staff.

## 5. Phase A checklist

- [x] Harden `staff/defaulter_request_more.php`: SQL injection (flag 2 types, flag 3 id), page-right check, server-side validation of every posted value, rebuild before write, explicit `status=0`/`comments=''`, locked request number starting at 1
- [x] `staff_postleave_lib.php` with the six functions
- [x] `post_leave_options.php`, `post_leave_preview.php`, `post_leave_submit.php` with token, CSRF, rate limits, error codes
- [x] MyISAM safety: named lock, ordered writes, compensating clean-up, lock released in `finally`
- [x] Local tests (unit, HTTP, security, database, concurrency, golden comparison)
- [x] Documentation (`POST_LEAVE_IMPLEMENTATION.md`)
- [ ] Crash-safe `del=0` staging: **not implemented** (it would change what flag 3 and the approver see; see implementation doc section 9)
- [ ] Flutter submission UI (explicitly out of Phase A)

## 6. Phase B (not started)

1. Flutter screens (options, form, preview, submit, receipt) on the new API.
2. Route the web preview (flag 1) through `cis_pl_plan` so the rules exist once.
3. Fix `attendance/defaulter_more.php` and `hostel/defaulter.php` (same injection, no right check, no lock) or retire them.
4. Optional staff cancel/withdraw for a pending request.
5. Decide the open questions below.

## 7. OWNER DECISION REQUIRED (all preserved as-is in Phase A)

1. Meaning of `leave_auth` (Unauthorized/Others) and whether it should affect anything (today it is stored and printed only).
2. Rejected/cancelled entries reappear and can be raised again (kept). Confirm that is intended.
3. No staff cancel/withdraw for Post-Leave.
4. Duplicate key ignores `t_session` and the window compares the entry **end** date for every day (kept).
5. Two attendance engines (`getAttendance` for the list, `getAttendanceTime` for the plan) (kept).
6. The run still in progress is never listed, so the most recent absence cannot be regularised until the next status change (kept).
7. Flag 3 re-activates soft-deleted task rows (kept).
8. Phase B scope for the two legacy copies.
9. Production policy values (`defaulter_apply`, `*_defaulter_days`, `allow_off`, `od_type`) are unknown; local tests used the local row.
10. Performance of the entry scan (up to `defaulter_apply` days of attendance queries per call).
11. OD offered only when the policy lists at least one OD type (the web submit already required one).
