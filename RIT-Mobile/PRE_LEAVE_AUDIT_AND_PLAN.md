# Pre-Leave Request: web audit and native implementation plan

STATUS: AUDIT AND PLAN APPROVED AND IMPLEMENTED LOCALLY (see STAFF_NATIVE_WRITE_FEATURES.md for what was built and the test results). No migration was created and nothing is deployed or committed. Decisions approved: harden the web too (F1, F2, F3, F6, F8), store the reason in reason_for, production tables are MyISAM (confirmed read-only), so a named lock plus clean-up is used and no engine change is made. The audit text below is the state BEFORE the implementation.
Source of truth: the staff web portal as it is today. Findings marked **[PROVEN]** were reproduced on the disposable test database (rows removed afterwards); **[CODE]** means established by reading the code only.

---------------------------------------------------------------------------------------------------
# PART A: AUDIT OF THE EXISTING WEB IMPLEMENTATION

## A1. Files involved
| File | Lines | Role |
|---|---|---|
| `staff/leave_request.php` | 283 | Page: form shell; computes the start date, holiday list and date-picker limits; no POST handling |
| `staff/leave_request.js` | 315 | Client: shows/hides form parts, calls the handler with `flag=1` (preview) and `flag=2` (submit); `callLValid`/`elValid` are not wired to anything (dead code) |
| `staff/leave_request_more.php` | 1029 | AJAX handler. `flag=1` preview, `flag=2` submit, `flag=3` receipt re-print. Also defines `getAllocatedperiod()`, `getAllocatedexam()` (unused/broken), `convertNYear()` |
| `staff_attendance.php` (repo root) | 1800+ | Library: `getLPTime()` (policy row), `getAttendanceTime()` (working day / holiday for one staff and date), `getAvailableLeave()` (balances), `t_to_n()` |
| `staff/widget.php` | | Provides `$a_user_dt`, `$a_user_ip`, `$a_user_os`, `$a_username`, includes `staff/log.php` (`insert_log` into `staff_log_tb`), `config.php` |
| `staff/header.php` | | Menu permission check (right to the page) for the page itself |
| `staff/cancel_request.php`, `staff/staff_leave_approve.php`, `staff/staff_leave_request.php` | | Later life of a request (cancel, approve), see A16-A17 |

Not involved: any e-mail/SMS on submission, any file upload, any barcode (commented out).

## A2. Form fields (page) and what the handler receives
Page fields: `leave_types` (Personal / OD / OFF), `od_types` (only when the staff category's policy defines OD types), `leave_day` (`lessone` = one day, full or half; `moreone` = more than one day), `from_date`, `to_date` (dd-mm-yyyy), `leave_session` (`fullday` | `forenoon` | `afternoon`, only for `lessone`), `leave_reason` (textarea).
Preview request (`flag=1`): `leave`, `fdate`, `tdate`, `leave_type`, `lsession`.
Submit request (`flag=2`): the whole form plus `f_leave`, `f_fdate`, `f_tdate`, `f_lsession` and the **hidden per-date arrays produced by the preview**: `leave_dt[]`, `leave_session[]`, `att_leave_type[]`.

## A3. Two-step workflow
1. Staff fills leave kind / day mode / date(s) / session. As soon as the fields are complete the client calls `flag=1`.
2. The **server** computes, for every date, which leave type applies (CL, EL, OD, OFF, or LOP) and shows a table plus available/taken counts and "Lecture Class" (classes affected). Only if at least one date qualifies is the Submit button shown.
3. Submit (`flag=2`) writes the request. The server does NOT recompute: it saves what the browser posted back (see A19, finding F1).

## A4. Validation rules (server side, in order)
Preview (`flag=1`):
1. Active staff by session username: `staff_profile_tb` `del=1` and not relieved; otherwise the "Invalid Staff ID..." error.
2. `fdate` required; `lessone` needs a session; `moreone` needs `tdate`; `moreone` with `tdate < fdate` is "Invalid Input...". For `lessone`, `tdate = fdate`. Session defaults to `fullday`.
3. Existing request check on the table `att_leave_request_more` (`del=1`, `status<=1`, i.e. pending or approved):
   - `lessone`: same date already requested -> "Leave request exist on <date>", except a half-day request may coexist with an existing request for the other half. The rule in the preview is: conflict unless (new is FN/AN and the existing session is neither `fullday` nor the same session).
   - `moreone`: any existing request on any date in the range -> "Leave request exist on dd-mm, dd-mm."
4. Per-date qualification (see A5). If no date qualifies -> "Wrong!! Please Try Again".
Submit (`flag=2`): required-field check ("Please fill all fields..."), `moreone` date order ("Invalid date selection..."), non-empty `leave_dt[]`, then the duplicate check again, with a **different** half-day rule (finding F3). Nothing else is validated.
Dates are parsed with `strtotime`; there is no explicit format check and no check that the dates lie in the allowed window (the window exists only in the browser date picker).

## A5. Leave-type rules and per-date calculation (the core business logic, `flag=1`)
Policy comes from `getLPTime($att_category)` = one row of `basic_setup_payroll_tb` (the staff's attendance category, falling back to row 1). Fields used: `leave_apply_days` (how many days ahead may be requested), `od_type` (comma list of OD kinds), `day_type`, `allow_leave` (max CL per request), `allow_off` (max OFF per request), `cl_apply_days` / `el_apply_days` / `od_apply_days` (minimum notice in days), `inc_leave_holiday`, `inc_od_holiday`, `inc_el_holiday`, `inc_off_holiday`, `inc_lr_holiday` (whether holidays count), `min_el`, `max_el`, `max_leave`, `monthly_leave`, `yearly_el`, `max_od`, `payroll_start`, `academic_start`.
Balances come from `getAvailableLeave($st_id, $fdate, $late_permission)`: `a_cl`, `a_el`, `a_od`, `a_off` (available) and `m_*` (taken in the current payroll month). CL is further capped by `max_leave - m_cl`. The library contains hard-coded dates (2026-08-01 default join date, 2026-08-21 for OFF, 2026-08/2025-01 breakpoints) which are part of the policy and must be reused, never re-implemented.
Calendar: `getAttendanceTime()` returns the working/holiday flag for the staff and date (`W` = working). Dates that are not working days are skipped unless `inc_lr_holiday=1`.
For each date in the range (`$leave_lmt` = 1 for full day, 0.5 for FN/AN):
- **OD**: OD if enough OD balance (or Unlimited), (`inc_od_holiday=1` or working day) and notice days `>= od_apply_days`; otherwise LOP. Date always qualifies.
- **OFF**: OFF if enough OFF balance, not a Monday, (`inc_off_holiday` or working), and OFF already taken in this request `< allow_off`; otherwise LOP. Always qualifies.
- **Personal**: EL if enough EL balance, EL already taken `< max_el`, the EL window is allowed (`el_allow_flag`: request length >= `min_el`, EL balance >= `min_el`, enough working days, and not exactly the 3-day Saturday-start case), no CL already used in this request, (`inc_el_holiday` or working), notice `>= el_apply_days`. Else CL if enough CL balance, not a Monday, no EL used, (`inc_cl_holiday` or working), CL taken `< allow_leave`, notice `>= cl_apply_days`. Else LOP if the date is a working day or holidays are included. 
- Within one request EL and CL are mutually exclusive (EL after CL is not allowed and vice versa).
Output of the preview: ordered list of date + session + assigned type, totals (CL/EL/OD/OFF/LOP taken, total), available balances.

## A6. From/to-date handling
Page: start date = today, or tomorrow if the staff's evening start has passed (`$evening_start < now`). Window = start .. start + `leave_apply_days`. Non-working days are disabled in the date picker. For `moreone` the from-date starts from the next working day. If the start date is today and the morning has already begun, the "Forenoon" choice is hidden (`$morning_hidden`). **These limits exist only in the browser (finding F2).**

## A7. Per-date sessions
Supported values: `fullday`, `forenoon`, `afternoon`. A session is chosen only for single-day requests (`lessone`); a multi-day request is always `fullday` for every date. Each saved day stores `r_session`. Half days count 0.5.

## A8. Reference number generation
`att_leave_request.request_id` = (highest `request_id` among `del=1` rows) + 1, computed inside the INSERT ... SELECT. The user-visible receipt number is `'LR' + request_id`. `req_reference` = `CONCAT('', <id of that highest row> + 1, '')`. There is no lock and no transaction, so two simultaneous submissions can receive the same `request_id`; if the table has no rows the INSERT ... SELECT inserts nothing.

## A9. Task / class allocation
Not chosen by the user. `getAllocatedperiod()` looks up the staff member's timetable (`timetable_tb` joined with `basic_subject_tt_tb`, `basic_setup_course_tb`, `period_set_up`, `subject_master`) for the weekday of each leave date (and the session for half days) and **inserts one `att_leave_task` row per class period** (`req_type='leave'`, `req_id`, date, course, year, subject, period, times). The classes are printed on the receipt with an empty "Allocated to" column that the staff member fills in by hand and signs. The `allocated_to` column of `att_leave_task` is written later by another page (`staff_leave_request.php`/approval side). `getAllocatedexam()` is dead and broken (references undefined variables).
**[CODE] Finding F4:** in the preview the function is also called (line 317) with undefined arguments, so a preview INSERTs `att_leave_task` rows with an empty `req_id` for staff who have timetable entries, and the function `echo`es its table rows into the response, which can corrupt the `status^^^^^html` response that the JavaScript parses. The test database has no timetable data, so this could not be executed here.

## A10. Tables READ
`staff_profile_tb`, `basic_setup_payroll_tb` (+ `basic_setup_payroll_graceperiod`), `staff_att_working`, `calendar_tb`, `staff_att_transport_tb`, `staff_hroster` / `staff_hroster_config`, `staff_att_time`, `staff_att_comp`, `staff_att_cl`, `att_leave_request_more`, `att_defaulter_more`, `staff_designation_tb`, `staff_desg_master`, `edu_setup_tb`, `timetable_tb`, `basic_subject_tt_tb`, `basic_setup_course_tb`, `period_set_up`, `subject_master`, `admin_staff_authentication_tb` (header only).

## A11. Tables WRITTEN and every write
1. `INSERT INTO att_leave_request(request_id, staff_id, staff_img, leave_for, from_date, to_date, leave_type, req_reference, created_dt, created_ip, created_by) SELECT (request_id+1), <staff pk>, '', <lessone|moreone>, <fdate>, <tdate>, <'Personal'|'OFF'|'OD : <od type>'>, CONCAT(...), ... FROM att_leave_request WHERE del=1 ORDER BY request_id+0 DESC LIMIT 0,1`. Columns not listed take defaults: `status=0` (pending), `l_session`, `reason_for`, `comments`, `req_comments` empty, `del=1`.
2. Re-read of the new row: `SELECT id, request_id, req_reference ... WHERE staff_id, staff_img='', created_dt, created_ip, created_by` (identifies the row by timestamp, not by insert id).
3. For each date: `INSERT INTO att_leave_request_more(request_id=<row id>, staff_id, req_date, r_session, r_att, m_att, cl_days, el_days, od_days, lop_days, off_days, created_*)` with the posted type; `status` default 0.
4. For each date: `INSERT INTO att_leave_task(...)` per timetable period (A9).
5. `staff_log_tb`: one audit row (`leave_request`, `Add`, `Successful`, receipt id).
There are no UPDATE or DELETE statements in this handler. (`leave_reason` is **not saved anywhere**: F5.)

## A12. Transaction behaviour
None. Statements are separate autocommit queries and failures are not checked, so a request can end up with a header and missing day rows. **[PROVEN on the local copy]** `att_leave_request`, `att_leave_request_more` and `att_leave_task` use the **MyISAM** engine, which ignores `BEGIN/COMMIT/ROLLBACK`; the production engine must be confirmed (read-only query) before any design that relies on transactions.

## A13. Authorization
- `leave_request.php`: session check, then `header.php` checks the page right after the page logic.
- `leave_request_more.php`: **no right check at all**, only "is a staff member logged in" (F6, **[PROVEN]**: staff 10001, who holds only the dashboard right, successfully created a request).
- The staff identity comes from the session (`stclgusername_login`), never from the request (good). Relieved or deleted staff are rejected by the lookup.

## A14. Session variables
`stclgusername_login` (staff id), `stclguserid_login` (pk), `stclgusername_session_id` (audit), `empuserauth_login` ('Global' bypass for the menu).

## A15. CSRF / double submit
None. No token, no `form_reset` guard. The only protection against a double click is the duplicate-date check, which is not atomic.

## A16. Error messages (exact)
"Invalid Staff ID...", "Invalid Input...", "Leave request exist on <date>", "Leave request exist on dd-mm, dd-mm.", "Wrong!! Please Try Again" (no qualifying date), "Please fill all fields...", "Invalid date selection...", "Leave request exist...". Client: "Please fill all fields...", "Processing...", "Leave request added...".

## A17. Success flow and resulting status
Response `1^^^^^<receipt HTML>`: a printable receipt "Leave Request / LR<request_id>" with staff name, id, designation, leave summary ("CL: 1, LOP: 2"), a blank "Reason for applying leave" box, the class table, and Staff / Principal / Att. signature blocks. The browser clears the form and says "Leave request added...". The request is stored with `status=0` (Pending). No e-mail, SMS or push is sent on submission.
Later life: `staff/staff_leave_approve.php` (approver) sets `status` 1 Approved / 2 Rejected with comments and per-day `m_att`, and sends a WhatsApp notification (`whatsapp_api.php`); `staff/cancel_request.php` lets the requester set `status=3` (Cancelled) on the request and its days (`status<=1` rows are what count against balances and duplicates).

## A18. Special leave types and edge cases
OD with OD-type sub-kinds from policy (`od_type` list; saved as `OD : <kind>`); OFF (not on Mondays, limited by `allow_off`, balance from `staff_hroster.off_cal`); EL needs `min_el` consecutive eligible days; CL never on Monday; LOP is the fallback when a balance or notice rule fails (still a valid request); half-day requests (0.5 each, FN/AN only for one day); non-working days skipped unless `inc_lr_holiday`; request lead time per type; when the first day is today and the morning has begun, FN is not offered.

## A19. Client-side versus server-side validation
| Rule | Browser | Server |
|---|---|---|
| Allowed date window (`leave_apply_days`), no holidays, start date, hide FN | enforced by the date picker | **not enforced** (F2) |
| Required fields | yes | yes |
| Per-date leave type / balances | n/a (read-only table) | computed in preview, **not re-checked on submit** (F1) |
| Duplicate request | no | yes (two slightly different rules, F3) |
| Right to use the page | n/a | **not checked in the handler** (F6) |

## A20. Dependencies on other HRMS functions
`staff_attendance.php` (`getLPTime`, `getAttendanceTime`, `getAvailableLeave`, `t_to_n`), `igCache.php`/`staff_attendance_batch_prefetch.php` (caching used by the library), `staff/log.php` (`insert_log`), `config.php` (`ADMIN_TIME_ZONE`, `ADMIN_TITLE*`, `ADMIN_ADDRESS` for the receipt), the timetable tables, the approval pages (consume the saved rows) and `getAvailableLeave` consumers (dashboard, attendance report) which depend on the saved `*_days` columns.

## Findings in the web implementation (for the owner)
| # | Finding | Impact |
|---|---|---|
| F1 | Submit trusts the posted per-date leave types, sessions and dates [PROVEN: preview said LOP, CL, CL; a posted OD, OD, OD was stored] | Anyone can bypass balances, notice days and type rules; wrong leave balances |
| F2 | Allowed window, holidays and "no forenoon after the morning has started" exist only in the browser | Past dates, far-future dates, holidays can be submitted |
| F3 | Preview and submit use different half-day conflict rules | A forenoon request can be saved on a day that already has a full-day request |
| F4 | Preview calls the task-allocation function, which INSERTs and `echo`es [CODE] | Junk `att_leave_task` rows and a possibly corrupted response |
| F5 | The Reason textarea is collected but never stored (`reason_for` column exists, nothing reads or writes it) [PROVEN] | Approvers never see the reason |
| F6 | The handler has no page-right check [PROVEN: staff with no leave right created a request] | Authorization gap |
| F7 | `request_id` = MAX+1 without lock; INSERT ... SELECT inserts nothing on an empty table; no transaction; MyISAM | Duplicate numbers under concurrency; partial requests |
| F8 | No CSRF token | Cross-site submission possible from a browser session |

---------------------------------------------------------------------------------------------------
# PART B: SHARED BUSINESS LOGIC (proposal, nothing changed yet)

Principle: one server-side implementation of the rules, called by the web handler and by the mobile API. Nothing is copied into Flutter or into the mobile endpoint.

New file `staff_leave_lib.php` in the repository root (next to `staff_attendance.php`), no output, no HTML, no `echo`:

| Proposed function | Extracted from | Inputs | Outputs | DB effects | Web caller | Mobile caller |
|---|---|---|---|---|---|---|
| `cis_leave_staff($db, $username)` | the staff lookup repeated 3 times in `leave_request_more.php` (lines 19, 414, 688) | staff id from the session | staff row (pk, id, names, categories) or null | read | flag 1/2/3 | pre_leave.php |
| `cis_leave_find_conflict($db, $staff_pk, $mode, $fdate, $tdate, $session)` | duplicate checks at lines 62-86 (preview) and 482-502 (submit) | staff, mode, dates, session | null or conflict dates | read | flag 1 and flag 2 | both endpoints |
| `cis_leave_policy($db, $staff, $fdate)` | lines 91-128 | staff, first date | policy row + balances (`a_*`, `m_*`) using `getLPTime` / `getAvailableLeave` unchanged | read | flag 1 | `pre_leave_options.php` |
| `cis_leave_plan($db, $staff, $mode, $fdate, $tdate, $session, $kind, $od_type)` | lines 173-337 (the per-date CL/EL/OD/OFF/LOP loop), moved without changing the rules | request description | `{ok, error, days:[{date, weekday, session, type, working}], available, taken, total}` | read only | flag 1 renders the same table from this data | preview + submit |
| `cis_leave_classes($db, $staff_pk, $date, $session)` | the SELECT in `getAllocatedperiod` (lines 879-897) | staff, date, session | list of class periods (subject, course, year, period, times) | read only | flag 1/2/3 (display) | preview |
| `cis_leave_validate_window($db, $staff, $fdate, $tdate, $session)` | rules currently only in `leave_request.php` lines 25-57 | dates | list of violations (start date, window, holidays, forenoon cut-off) | read | optional new strict check (needs owner approval, F2) | submit |
| `cis_leave_submit($db, $staff, $request, $ctx)` | lines 507-580 | request description + context (ip, user, time) | `{ok, request_id, receipt_id, reference, days, tasks}` or an error code | the writes of A11 (1-4), serialised and cleaned up on failure | flag 2 | pre_leave.php |
| `cis_leave_receipt($db, $request_pk, $staff)` | flag 3 lines 712-800 | request | data for the receipt (the web still renders HTML; the app shows a summary) | read | flag 3 | detail view |

Notes:
- `cis_leave_submit` does NOT accept leave types from the caller. It calls `cis_leave_plan` itself and stores the result. This is the one deliberate difference from today's web behaviour (F1) and it is what keeps web and mobile identical: **both would then store exactly what `cis_leave_plan` computes.**
- `getAllocatedperiod`'s INSERT moves into `cis_leave_submit` (done once, with the real request id). The preview no longer writes (F4).
- The existing web handler is reduced to rendering HTML from these functions. Its HTML, messages and receipt stay the same.

### Decisions needed from the owner before any web code is touched
1. **Web hardening (F1, F2, F3, F6, F8):** the shared submit makes the web handler recompute and re-check, and adds the missing page-right check. This changes web behaviour for tampered/forged requests only. Options: (a) apply to web and mobile (recommended), (b) apply to mobile only and leave the web as is (then web and mobile can disagree for tampered requests).
2. **Reason (F5):** store the entered reason in `att_leave_request.reason_for` (column exists, unused) so approvers can see it? The web does not store it today. Recommendation: yes, for mobile and web together, but this is a business decision.
3. **Transactions/engine (F7, A12):** confirm the production engine of the three tables. If MyISAM: use a named lock (`GET_LOCK`) to serialise submissions (fixes duplicate request numbers and the duplicate-check race) plus compensating cleanup on failure; converting the tables to InnoDB is a separate DBA decision (not planned here).
4. **Policy dates inside `getAvailableLeave`** (hard-coded 2026 dates) are reused as they are; flagging for the owner only.

---------------------------------------------------------------------------------------------------
# PART C: MOBILE API CONTRACT (proposal)

Existing APIs that already help: `staff_leave.php` (balances and own requests), `csrf.php`, `staff_attendance.php`. Everything else below is new.

| Endpoint | Method | Purpose |
|---|---|---|
| `pre_leave_options.php` | GET | Policy-driven form data: leave kinds, OD types, earliest/latest date, non-working dates in the window, session rules (FN allowed today?), balances, notice rules |
| `pre_leave.php?action=preview` | POST | Server calculation only: returns the per-date table, totals and affected classes. Writes nothing |
| `pre_leave.php?action=submit` | POST | Creates the request. Server recomputes; the client sends intent only |
| `staff_leave.php` (existing) | GET | List of own requests (status) after submission; no change needed |

Two POST actions on one file is avoided if the project prefers separate files: `pre_leave_preview.php` and `pre_leave.php`.

**Request (preview and submit share the fields):**
`{ "kind": "Personal|OD|OFF", "od_type": "<policy value or null>", "mode": "single|multi", "from_date": "YYYY-MM-DD", "to_date": "YYYY-MM-DD|null", "session": "fullday|forenoon|afternoon|null", "reason": "text up to 500", "preview_token": "<submit only>" }`
The client never sends per-date leave types or class lists.
**Preview response:** `{ ok, days:[{date, weekday, session, leave_type, label, working}], taken:{CL,EL,OD,OFF,LOP,total}, available:{CL,EL,OD,OFF}, classes:[{date, subject, course, year, period, from, to}], can_submit, preview_token }`
**Submit response:** `{ ok:true, message, request:{ id, receipt_id:"LR<n>", reference, status:0, status_label:"Pending", days:[...], classes_count } }`
**Errors:** `401 unauthenticated` (no/expired session or relieved staff), `403 forbidden` (no right to the Pre-Leave page), `403 csrf_failed`, `405`, `415`, `422 validation_error` with `fields` (`kind`, `od_type`, `from_date`, `to_date`, `session`, `reason`) and the web's own messages (e.g. "Leave request exist on 2026-10-12"), `409 request_exists`, `409 preview_stale` (balances or calendar changed since the preview), `429 too_many_requests`, `500 server_error` (generic). 
**Authentication/authorization:** staff session with an active account; right `leave_request.php` using the same rule as `page_gate.php`; staff identity only from the session.
**CSRF:** `X-CSRF-Token` from `csrf.php` (same mechanism as PIN change).
**Rate limiting:** previews 60 per hour, submits 10 per hour per staff (counted in `staff_log_tb`); a duplicate submit within 60 seconds of an identical successful one returns the existing request instead of a new one.
**Transactions:** all writes inside `cis_leave_submit`, serialised with a named lock; on any failure the rows created in that call are removed so a partial request is never left behind (and a real transaction if the tables are InnoDB). Every query is a prepared statement.
**preview_token:** a server-side hash of (staff, parameters, computed day list) stored in the session; submit must present it. If the recomputation differs, submit fails with `preview_stale`, so the user always confirms exactly what will be saved.

---------------------------------------------------------------------------------------------------
# PART D: FLUTTER DESIGN

Files (following the existing structure): `models/leave_models.dart` (options, preview, request result), `data/repositories.dart` (`StaffRepository.preLeaveOptions/preview/submit`), `state/controllers.dart` (`PreLeaveController`: loading options, form state, preview, submit; guards against double submit), `ui/pre_leave_screen.dart` (+ small widgets), entry in Modules (native key `pre_leave`) and a button on the Leave screen ("New request").
Flow (a stepper, not one long desktop form):
1. **Type:** segmented control Personal / OD / OFF; when the policy has OD types, a second choice list appears.
2. **When:** "One day" vs "More than one day"; one date picker (single) or a date range picker (multi) limited to the server's window with the server's non-working dates disabled; for one day a segmented control Full day / Forenoon / Afternoon (Forenoon hidden when the server says so).
3. **Reason:** text field (limit 500) once the owner decides on storing it.
4. **Review (preview):** calls preview; shows a list/card per date with the server-assigned type chip (CL/EL/OD/OFF/LOP, LOP highlighted with an explanation), totals vs available balances, and a "Classes affected" section per date. The staff cannot edit types because the server decides (same as the web).
5. **Confirm:** a confirmation dialog summarising the request; Submit is disabled while sending (duplicate-submit protection) and the call is never retried automatically.
6. **Result:** success page with the receipt number (LR<n>), status "Pending", and the list of classes that need cover (printing the signed paper receipt remains a web function; the plan is to show the same information on screen and offer "Open receipt on web portal" as a convenience, not a requirement).
States for every step: loading, empty (no allowed dates), error with retry, unauthorized (no right), session expired (returns to sign-in), conflict ("Leave request exist on ...") with the conflicting dates highlighted. Back navigation keeps the form values; leaving the form after a successful submit clears them. Pull-to-refresh on options.

---------------------------------------------------------------------------------------------------
# PART E: SECURITY CHECKLIST (all enforced server-side)
Authenticated staff session; active/not relieved on every call (already in `api_role`); page right `leave_request.php`; POST only for writes; CSRF header; JSON size limit; strict validation of every field (enumerations, ISO dates, date window, length limits); prepared statements only; named lock + cleanup; generic 500; audit rows without sensitive data; rate limits; Flutter validation is convenience only; no balances or other staff data beyond the caller's own are returned.

---------------------------------------------------------------------------------------------------
# PART F: TEST MATRIX (before implementation)

Each case runs against the web handler (as it will behave after the shared-logic refactor) and the mobile API, on a disposable database copy, and compares the stored rows.
| # | Case | Expected |
|---|---|---|
| 1 | Valid single full day (working day) | 1 request, 1 day row, type per plan, status 0 |
| 2 | Valid multi-day (CL/EL/LOP mix) | day rows equal the web preview for the same input |
| 3 | FN request / AN request | 0.5 counts, `r_session` stored |
| 4 | Mixed sessions (single day FN then AN on the same date) | allowed, 2 requests |
| 5 | FN on a day with a full-day request | rejected (F3 resolved) |
| 6 | Invalid kind / OD type not in policy | 422 |
| 7 | Malformed date, to < from, past date, beyond window, holiday | 422 (web: same after hardening) |
| 8 | Balance exhausted (CL, EL, OD, OFF) | LOP assigned exactly as in the web |
| 9 | Notice-day rules per type | LOP/OD/CL/EL per `*_apply_days` |
| 10 | Monday CL/OFF rule, EL min/max rule, Saturday 3-day EL rule | identical to web |
| 11 | Duplicate submission (double tap, replay of the same body) | one request only |
| 12 | Concurrent submissions (two parallel) | distinct `request_id`s, no partial rows |
| 13 | Staff without the page right | 403, nothing written |
| 14 | Relieved / deleted staff after sign-in | 401, nothing written |
| 15 | Tampered client data (types sent by client, other staff id) | ignored/422, stored rows equal the plan |
| 16 | Session expiry mid-flow; CSRF missing/wrong | 401 / 403, nothing written |
| 17 | Database failure mid-way (forced failure on the day insert) | no leftover header/day/task rows |
| 18 | Class/task rows | one `att_leave_task` per timetable period, none created by preview |
| 19 | Preview writes nothing | row counts unchanged |
| 20 | Existing web regression | web preview HTML/receipt equal to the current output for 20 recorded inputs; balances in dashboard/attendance unchanged |
**Web vs mobile equivalence:** a script submits the same logical request through the web handler (browser-style POST) and through the mobile API for two identical test staff (or the same staff after rolling back the first request), then compares: `att_leave_request` (leave_for, dates, leave_type, status), `att_leave_request_more` (date, session, `r_att`, `*_days`), `att_leave_task` (count and content), the resulting `getAvailableLeave` figures and the dashboard balance. A fixed input table (about 25 requests covering all kinds, sessions and calendar cases) is used for both paths; any difference fails the run. Before the refactor, the same table is run against the current web code once and saved as the golden baseline, so the refactor is proven not to change legitimate web results.

---------------------------------------------------------------------------------------------------
# PART G: IMPLEMENTATION STEPS AFTER YOUR APPROVAL (not started)
1. Record the golden baseline (web preview + submit outputs for the fixed input table).
2. Add `staff_leave_lib.php` with `cis_leave_plan` and friends; switch web `flag=1` to render from it; compare with the baseline (no behaviour change, F4 fixed).
3. Add `cis_leave_submit`; switch web `flag=2` to it (after you approve decision 1); re-run the baseline.
4. Add `pre_leave_options.php`, `pre_leave.php`; API tests (Part F) and the web-vs-mobile comparison.
5. Flutter: models, repository, controller, screen, tests (unit, widget), real-client test against the local server, emulator run.
6. Documentation and sign-off; Post-Leave is the next phase.
