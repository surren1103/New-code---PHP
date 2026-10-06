# Staff native write features: audit and status

STATUS: PRE-PRODUCTION. Local tests only; nothing here is deployed. Order of work: PIN Change, Pre-Leave, Post-Leave, Permission / Attendance Correction, other staff pages. One feature is finished and verified before the next one starts.

## Architecture (all write features)
```
Flutter screen -> Controller -> Repository -> ApiClient.postJson (CSRF) -> mobile_api/<feature>.php -> shared PHP service (also used by the web page) -> database
```
- Business rules live in a shared server-side file that BOTH the web page and the mobile endpoint include. Flutter holds no business rules.
- Every write endpoint: POST only (`define('API_WRITE', true)`), staff session required (and the account must still be active), page right checked with the same rule as `staff/page_gate.php`, `X-CSRF-Token` header checked against a per-session token (`csrf.php`), JSON body (max 16 KB), prepared statements, JSON errors, a generic 500 that never shows SQL, safe audit rows in `staff_log_tb`.
- The client fetches a fresh token before each write, never retries a write automatically, and refreshes a stale token once.

## 1. PIN Change: DONE (local tests only)

### Feature matrix (from the web implementation, the source of truth)
| Item | Web implementation (`staff/account_edit.php`) |
|---|---|
| Page / handler / JS | `account_edit.php` posts to itself; no JS beyond the form; no AJAX |
| Table / columns | `staff_profile_tb`: `a_pin` (plain text, as the web login compares it), `pin_change_date`, `updated_ip`, `updated_by` |
| Validation | new PIN and confirmation each numeric and length 4; old PIN equals stored `a_pin`; new equals confirmation |
| Messages | "Password Changed...", "Incorrect Password...", "Password Should be numeric & equal to 4 digit..." |
| Permission | `cis_staff_page_gate('account_edit.php')`: right on menu "Pin Change" (id 2; hidden in the nav but gated) |
| Session | `stclgusername_login` / `stclguserid_login` (staff id taken from the session, never from the request) |
| CSRF | none; `form_reset` is only a double-submit guard |
| Throttle | none on wrong old PIN (only the login form is throttled) |
| Transactions / reference / uploads | single UPDATE; no reference number; no upload |
| After success | the web page logs the user out |
| Audit | `staff_log_tb` rows (view, update successful, update incorrect password) |

### What was built
- `staff_pin_lib.php` (repository root): `cis_staff_pin_change()`, the single implementation of the rules. `staff/account_edit.php` now calls it (same messages, same logout behaviour). Deliberate tightening: prepared statements and a strict timing-safe comparison of the old PIN instead of loose `==` (identical for real 4-digit PINs).
- `mobile_api/csrf.php` (GET) and `mobile_api/pin_change.php` (POST `{old_pin,new_pin,confirm_pin}`). Extra protection the web page lacks: CSRF token; exactly four digits (stricter than the web's numeric check, so values like `1e10` are refused); 5 wrong current-PIN attempts per staff member per 15 minutes (HTTP 429). PINs are never logged.
- Flutter: `PinChangeScreen`, `PinChangeController`, `StaffRepository.changePin`, `ApiClient.postJson`, native key `pin_change` (Modules, Profile, Pin Change). After success the user must sign in again, as on the web. Session expiry during any module now returns the user to the sign-in screen.
- Existing sessions on other devices are not ended by a PIN change (same as the web).

### Test results (local disposable database)
| Check | Result |
|---|---|
| PHP API + web regression (`local-test/pin_change_check.py`): no session 401, no right 403, admin 403, GET 405, CSRF missing/wrong/foreign 403, form body 415, bad JSON 422, oversized 413, 7 validation cases 422, mismatch 422, wrong old PIN x5 then 429, success + DB check, replay refused, web login with old/new PIN, audit rows contain no PIN, logout invalidates, relieved account 401, refactored web page (4 cases) | PASS 42/42 |
| Authorization matrix incl. `csrf.php` | PASS 102/102 |
| Revoked-account and malformed-input checks | PASS |
| Flutter unit + widget tests (17 new, 152 total in rit_core) | PASS |
| Real Flutter client against the real local PHP server (`rit_core/test_local/pin_change_e2e_test.dart`): sign-in, rejected requests, real change, old PIN refused, new PIN works, change back | PASS |
| Emulator run of the new screen | NOT TESTED (emulator was shut down after the previous phase) |
| Production | NOT DEPLOYED, NOT TESTED |

## 2. Pre-Leave Request: DONE (local tests only)
Full audit and design: `PRE_LEAVE_AUDIT_AND_PLAN.md` (approved by the owner). The web page is the source of truth; its rules were moved, unchanged, into one shared PHP library that both the web handler and the mobile API call.

### Shared business logic: `staff_leave_lib.php` (repository root)
| Function | Purpose | Writes? |
|---|---|---|
| `cis_leave_staff` | active staff lookup (replaces 3 copies in the old handler) | no |
| `cis_leave_normalize` / `cis_leave_validate` | strict input rules; date window, working days, forenoon cut-off, OD type (F2) | no |
| `cis_leave_find_conflict` | ONE duplicate/half-day rule for preview and submit (F3) | no |
| `cis_leave_plan` | the original CL/EL/OD/OFF/LOP calculation for every date | no (read only) |
| `cis_leave_classes` | classes of the staff member on each leave date | no (read only) |
| `cis_leave_submit` | the only writer: named lock, re-validation, conflict check, rate limit, **recomputed plan**, request number, header + day + task rows, audit row, clean-up on failure | yes |
| `cis_leave_web_csrf_*` | CSRF token for the web page (F8) | session only |
`staff/page_gate.php` gained `cis_staff_page_allowed()` (the same rule as the gate, without the redirect) so the AJAX handler can refuse with HTTP 403 (F6).

### Security and behaviour fixes (web and mobile)
| # | Fix |
|---|---|
| F1 | The server recomputes every leave type on submit; browser/app per-date fields are ignored |
| F2 | Date window, non-working days and "no forenoon after the morning started" are enforced on the server |
| F3 | Preview and submit use the same conflict rule |
| F4 | Preview is read only (the old preview could insert task rows) |
| F5 | The Reason is stored in `reason_for` (max 500 characters) for web and mobile |
| F6 | The handler checks the page right (HTTP 403) |
| F7 | Request numbers: named lock + MAX+1 over all rows (an empty table starts at 1); format and reference unchanged; production tables are MyISAM (confirmed), so failed submissions remove what they created |
| F8 | CSRF token on web submit; CSRF header on the mobile endpoints |
Web receipt HTML and preview HTML are unchanged (verified against the recorded baseline); the old preview/receipt code that wrote `att_leave_task` rows on every call was removed (the receipt re-print is read only too).

### Mobile API
`pre_leave_options.php` (GET), `pre_leave_preview.php` (POST, read only, issues a 10-minute single-use preview token held in the caller's session and bound to the staff member and to the exact request and plan), `pre_leave_submit.php` (POST; token burned by any attempt; recomputes the plan; 409 `preview_stale` if it differs from what the user reviewed). Limits: 60 previews per session per hour, 10 submissions per staff per hour.

### Flutter
`PreLeaveScreen` + `PreLeaveController` + models + repository methods; six steps (Type, When, Reason, Server review, Confirm, Result). The user chooses kind, OD type, one/many days, dates (calendar limited by the server's window and non-working days), session and reason; the review step shows the server-decided type (CL/EL/OD/OFF/LOP) per date, totals, balances and affected classes. Entry points: Modules > Pre-Leave request and a button on the Leave screen. Android back steps back through the form.

### Test results (local disposable database)
| Phase | Result |
|---|---|
| A: shared library (`run_phase_a.py`): plan equals the recorded web baseline for 76 variant/case pairs, read-only proofs, validation, conflict matrix, submit rows, reason, numbering, rate limit, injection, empty table, forced failure clean-up, 6-way concurrency | PASS (62 + 4 + 4 tests + concurrency) |
| B: web security and regression (`phase_b_web_tests.py`): F1, F2, F3, F6, F8, duplicate, concurrency, injection, expiry, relieved staff, re-print | PASS 50/50 |
| Web baseline (`prelave_baseline.py compare`): 88 preview outputs and 28 submissions identical to the original handler | PASS (0 differences; only the deliberate Sunday rejection) |
| C: mobile API (`phase_c_api_tests.py`): auth, F6, CSRF, validation, read-only preview, token rules (used, expired, foreign session, tampered, stale), concurrency, rate limits, forced DB failure, no leaks | PASS 91/91 |
| D: real Flutter client against the real PHP server (`run_phase_d.py`) | PASS |
| E: web vs mobile equivalence (`phase_e_equivalence.py`): 88 comparisons, 396 class/task rows | PASS, 0 differences |
| Flutter: 38 new Pre-Leave unit/widget tests; `rit_core` total 190 | PASS |
| Authorization matrix 109 checks; PIN Change 42 checks | PASS |
| Emulator run of the Pre-Leave screen | NOT TESTED |
| Production (deployment, real accounts) | NOT DEPLOYED, NOT TESTED |
Known limits: OFF leave could only be exercised as LOP on the test data (no roster balance); the preview-writes defect (F4) could not be reproduced on the old code because the test data had no timetable (shown by code reading).

## 3. Post-Leave Request: NOT STARTED
`defaulter_request.php` 500 lines, `defaulter_request_more.php` 1130, `defaulter_request.js` 153; writes `att_defaulter`, `att_defaulter_more`, `att_leave_task`.

## 4. Permission / Attendance Correction: NOT STARTED
`permission_request.php` 348 lines, `permission_request_more.php` 206.

## 5. Other staff functions: NOT STARTED
23 API-gap pages (see `API_REQUIREMENTS.md`).
