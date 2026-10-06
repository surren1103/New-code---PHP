# Post-Leave implementation (Phase A backend + Phase B native Staff app)

Local only. Nothing was deployed, committed or pushed, and production was not touched. Audit and rules: [POST_LEAVE_AUDIT_AND_PLAN.md](POST_LEAVE_AUDIT_AND_PLAN.md).

## 1. Architecture

- `staff_postleave_lib.php` holds all Post-Leave logic: `cis_pl_entries`, `cis_pl_plan`, `cis_pl_find_conflict`, `cis_pl_validate`, `cis_pl_submit`, `cis_pl_load_request`. It reuses the safe helpers of `staff_leave_lib.php` (prepared statements, staff/policy lookup, class lookup, web CSRF) but not `cis_leave_plan()`: Post-Leave rules differ.
- Two attendance engines are kept as the web uses them: the entry list uses `getAttendance()`, the plan uses `getAttendanceTime()` (plus `getAttendance()` for Late/Permission punch text).
- `staff/defaulter_request_more.php`: flag 1 (preview HTML) unchanged apart from the permission gate; flag 2 now validates the posted values and writes through `cis_pl_submit()`; the receipt HTML is unchanged except the reason is HTML-escaped.
- Mobile API: `mobile_api/post_leave_options.php`, `post_leave_preview.php`, `post_leave_submit.php` + `_post_leave.php`.
- Flutter: `post_leave_models.dart`, `post_leave_controller.dart`, `post_leave_screen.dart` (rit_core), repository methods, a "New Post-Leave request" button on the history screen.

## 2. Endpoints

| Endpoint | Method | Purpose |
|---|---|---|
| `post_leave_options.php` | GET | today, window, eligible entries (`entry_id` opaque, type, dates, sessions, state), applications, kinds, OD types, reason max |
| `post_leave_preview.php` | POST JSON | read-only calculation; returns request info, per-day plan, totals, balances, classes, `can_submit`, single-use `preview_token`, `expires_in` |
| `post_leave_submit.php` | POST JSON | same intent + `preview_token`; creates the request |

Request body (preview and submit): `entry_id`, `leave_apply` (Unauthorized|Others), `kind` (Personal|OD|OFF, Absent entries only), `od_type`, `reason` (max 500). Nothing else is read.

Auth: staff session, active staff, page right `defaulter_request.php` (menu 26), checked in the endpoint and again inside the submit lock. CSRF: `X-CSRF-Token` from `csrf.php` (write endpoints only). Web: submit needs the page CSRF token (hidden field) and the page right.

Server-authoritative (never accepted from the client): staff id, entry dates and sessions, per-day leave types, counters, totals, status, comments, request number, reference, timetable rows.

Errors: 401 unauthenticated, 403 forbidden/csrf_failed, 405, 413, 415, 409 `request_exists` / `preview_stale` / `preview_invalid` / `preview_used` / `preview_expired` / `preview_mismatch`, 422 `validation_error` (with `fields`) / `no_days` / `preview_required`, 429 `too_many_requests` (+Retry-After), 503 `busy` (+Retry-After), 500 `server_error`.

## 3. Rate limits, lock and clean-up

- Preview 60/hour/session (session counter `ppl_prev`), submit 10/hour/staff (counted from `staff_log_tb`: page `defaulter`, Add, Successful). Token store `ppl_tokens` is separate from Pre-Leave's.
- Submit holds `GET_LOCK('cis_post_leave_request', 10)` for the whole write: re-auth, permission, rebuild entries, find entry, validate, duplicate/overlap, plan, fingerprint, per-day compare (web), rate limit, request number (highest `request_id` of `del=1` rows + 1, 1 on an empty table), header, day rows, task rows, audit row; the lock is released in `finally`.
- MyISAM cannot roll back, so any failure deletes exactly the rows that call created (tasks by `req_type='defaulter'` and `req_id`, days by `request_id`, header by id).
- Crash-safe `del=0` staging was **not implemented**: flag 3 and the approver already treat `del=0` task rows specially (flag 3 re-activates the first soft-deleted row of a request), so staging would change consumer behaviour. The compensating clean-up is used instead. A process killed mid-write can still leave partial rows (same exposure as Pre-Leave).

## 4. Intentional differences from the old web behaviour

Forged or invalid input that the old handler accepted is now refused: entries not in the server's list, per-day types/sessions/dates that differ from the server plan (forced EL, SQL in `att_leave_type[]`), invalid applications/kinds/OD types, non-string values, reasons over 500 characters, missing CSRF token, missing page right. Also: first request on an empty table now works (number 1); `status=0`/`comments=''` explicit; conflict dates listed in date order; OD only offered when the policy lists an OD type (the old submit already required one); the receipt escapes the reason; an anonymous POST no longer logs a PHP warning. Pages loaded before deployment lack the new hidden token and must be reloaded once.

## 5. Phase A tests (local, disposable DB `cisapp_notif_test`, container `cis-notif-test`)

- `RIT-Mobile/backend_tests/post_leave/pl_unit_tests.php`: **165 passed, 0 failed** (fake attendance engines + real MyISAM tables, strict SQL mode; entry list, sessions, CL/EL/OD/OFF/LOP, Late/Permission, validation, clash rules, submit rows, request numbers incl. empty table, rate limit, SQL-injection payloads, forced failure and audit-step failure clean-up, lock released, busy, 9 concurrent submissions of 6 entries, state restore).
- `RIT-Mobile/backend_tests/post_leave/pl_http_tests.py`: **165 passed, 0 failed** (real engines over HTTP: API auth/permission/CSRF/405/413/415/422, token rules, stale/expired/replay, busy 503, rate limits 429, web hardening with forged input, flag 3 id payloads, receipt, no secrets in logs, state restore).
- Golden comparison: the web page's entry list equals the API's open entries; web flag 1 versus the API plan for every (entry × kind) combination (days, sessions, types, totals, balances, session times); for 6-7 cases the ORIGINAL handler (git HEAD, throw-away copy), the hardened handler and the API produce identical header, day, task and audit rows, and identical receipt HTML. The original handler was also shown accepting a forged EL, breaking on a quote in `att_leave_type[]`, and writing for a staff member without the right.
- Limitation: the local database has no timetable for the test staff, so task rows were compared with 0 rows in the golden run; task rows are covered by the unit tests with fake classes. Production policy values are unknown; golden runs used the local policy row.

Run: copy `pl_unit_tests.php` into the container and run it as `www-data`; `python pl_http_tests.py` on the host (needs the container, port 8099 and the local MySQL).

## 6. Phase B (Flutter) tests

- `rit_core/test/post_leave_test.dart`: 48 tests (models, repository intent JSON, controller, screens). Totals: rit_core **260 passed**, rit_staff 1 passed, `flutter analyze` clean in rit_core, rit_staff, rit_admin.

## 7. Remaining

Owner decisions listed in the plan (section 7); Phase B items for `attendance/defaulter_more.php` and `hostel/defaulter.php` (same flaws, not touched; they still allocate request numbers without the lock); route web flag 1 through `cis_pl_plan`; run against production-like policy and timetable data before release.
