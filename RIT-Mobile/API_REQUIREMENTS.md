# API requirements and discovered endpoints

STATUS: PRE-PRODUCTION. Every `mobile_api/` endpoint below is written and tested locally but NOT DEPLOYED.

No secrets, cookies or credentials appear in this document.

## Production URLs (confirmed)
| App | Web base |
|---|---|
| Admin | `https://cis.ritchennai.edu.in/` |
| Staff | `https://cis.ritchennai.edu.in/staff/` |

## What already exists in the RIT HRMS (discovered by reading the source)
The HRMS is a server-rendered PHP application with PHP-session (cookie) authentication. It has **no mobile JSON API**: no token endpoint, and the dashboard, announcements and organization chart are HTML pages. The only JSON endpoints found are internal AJAX helpers (`staff/dashboard_more.php`, `staff/task_more.php`, …), a `save_fcm_token.php` endpoint (admin session, writes a push token) and `email_notification.php` (a session-liveness poll used by the web pages). None of them cover the modules the apps need, so they are not used.

| Purpose | Method + path | Parameters | Auth | Response | Used by the apps |
|---|---|---|---|---|---|
| Staff sign-in | `POST /staff/index.php` | form: `btnSubmit=Sign in`, `username-input`, `password-input`, `csrf_token` (hidden field of `GET /staff/index.php`) | none (sets `PHPSESSID`) | `302 → dashboard` on success, `200` HTML on failure | yes (real login form; same checks, throttle (5 failures / 5 min / IP) and audit as the browser) |
| Admin sign-in | `POST /index.php` | form: `btnSubmit=Sign in`, `a_username`, `a_password` | none | `302 → dashboard.php` (or `otp_request.php`) | yes |
| Sign-out | `GET /staff/logout.php`, `GET /logout.php` | – | session | `302`, destroys the session | yes |
| FCM token | `POST /save_fcm_token.php` | `fcm_token` | **admin** session | JSON | not used (see push notifications) |

## New read-only API added for the apps (`/mobile_api/`, this repository, **not yet deployed**)
Authentication is deliberately **not** re-implemented: the apps sign in through the real forms above and carry the PHP session cookie. Every endpoint below authorises from that session and, for admin pages, from the existing `authentication_tb` menu permissions (same rule as `page_gate.php`; an unknown page is denied). All endpoints are `GET` only (`405` otherwise), return `Cache-Control: no-store`, use prepared statements and write nothing.

| Path | Who | Right required | Result |
|---|---|---|---|
| `GET /mobile_api/me.php` | staff, admin | signed in | `{role, name, staff_id\|username, is_global, ...}` |
| `GET /mobile_api/modules.php` | staff, admin | signed in | permitted web modules grouped by real web category, each with `native`, `class`, `reason` (read live from the permission tables) |
| `GET /mobile_api/announcements.php` | staff; admin | admin: `hrms_announcement_edit.php` | active, published, in-window announcements (max 20), IST clock; links re-validated |
| `GET /mobile_api/orgchart.php` (`?parent=`, `?members=&page=`, `?q=`, `?issues=1`) | staff; admin | admin: `org_structure.php`; `?issues=1` admin only | roots, children, members (50/page), search, data-quality report |
| `GET /mobile_api/photo.php?pid=ID` | as org chart | as org chart | employee photo; staff code never in a URL |
| `GET /mobile_api/staff_profile.php` | staff | `profile_update.php` | own summary; no salary/bank/PAN/Aadhaar/PIN/address |
| `GET /mobile_api/staff_attendance.php?m1=&m2=` | staff | `att_report.php` | per-day status + totals for a payroll period (max 62 days); same logic as web |
| `GET /mobile_api/staff_leave.php` | staff | any of `cancel_request.php`, `leave_request.php`, `defaulter_request.php`, `permission_request.php` | balance, own leave / post-leave / permission requests (60 days); read-only |
| `GET /mobile_api/staff_payslips.php` | staff | `payslip.php` | completed salary months only; no amounts |
| `GET /mobile_api/staff_circulars.php` | staff | `circular.php` | general circulars with read flag |
| `GET /mobile_api/admin_overview.php` | admin | `dashboard.php` | active staff, by category, active announcements, pending request counts |
| `GET /mobile_api/admin_staff.php?q=&page=` | admin | `staff_profile_export.php` or `staff_profile_edit.php` | directory, 30/page; no contact details |
| `GET /mobile_api/admin_attendance.php?date=&type=&page=` | admin | `staff_daily_attendance.php` | daily attendance, 25/page; honours department restriction |

Error shape: `{"ok": false, "error": {"code": "...", "message": "..."}}` with `401 unauthenticated`, `403 forbidden`, `404 not_found`, `405 method_not_allowed`, `422 query_too_short`.

Field-level rules: staff users receive name, designation, department and a photo flag only. **`staff_id` is returned to administrators only.** No email, phone, salary, PIN or password is exposed.

## API gaps (web modules with no mobile API)
Class C in `STAFF_MENU_AUDIT.md` / `ADMIN_MENU_AUDIT.md`. A mobile API per module must reuse the web page's validation and permission checks, use prepared statements, and (for writes) be CSRF-safe with its own authorisation and tests. Until built these open the web portal.

**Staff: 23 modules** (42 rows: 8 native, 23 need an API, 6 unsuitable, 5 excluded): Profile data-entry (Seminars add/edit, Awards add/edit, Memberships add/edit, Biographic: 7), Lecture Class (Lecture Schedule, Schedule Report: 2), Attendance Schedule (1), Library (Dashboard, OPAC, Issue/Renew: 3), Admin (UG Attendance Report, Student Dashboard: 2), Planning (Minutes of Meeting, Report Submission: 2), Exam (Schedule Clinical, Schedule Theory, Mark Entry: 3), Affidavit (DCI, TNMGRMU: 2), Help (1).
Note: the earlier figure of 25 included Pre-Leave and Post-Leave Request; the corrected analyzer (it now reads each page's companion `.js` and the endpoints it calls) found these are write forms that print a receipt, so they are class D (7 unsuitable).

**Admin: 28 live modules** (136 live of 521 rows: 5 native, 28 need an API, 16 unsuitable, 87 business decision): Dashboard (1), Staff (12), Staff Attendance (13), Circular (1), Info (1).

**Intentional exclusions:** class G (payroll/salary, approvals, masters/config/accounts/permissions, disabled menus) and class D (print/PDF, upload-heavy forms, rows pointing to files that do not exist: 158 admin rows) are not planned for mobile; reasons per row in the audits.

## Remaining backend / release work
1. **Deploy `mobile_api/`** and the already-committed HRMS release to production (NOT DONE; production is down). Production previously served the old login page without a CSRF field, so the apps cannot sign in until it is deployed.
2. **Admin accounts requiring OTP** (`otp_request.php`): the apps report this and stop; an OTP step would need a JSON flow.
3. **Push notifications**: `save_fcm_token.php` is admin-only and no sender or Firebase configuration exists; not implemented (announcements are pulled).
4. **Optional web fix**: `orgchart.php` earlier selected employees with `releaving_date < today`; the API uses the correct rule (`= 0000-00-00 or > today`).
