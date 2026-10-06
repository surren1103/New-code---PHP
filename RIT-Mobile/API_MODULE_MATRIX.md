# API / Module Matrix

All endpoints live in `mobile_api/` (untracked, NOT deployed to production). All are GET-only (POST gives 405), use prepared statements, send `Cache-Control: no-store`, and fail closed: 401 with no session, 403 for the wrong role or a missing right. The 95 authorization checks in `local-test/api_authz_matrix.py` pass (5 accounts x 13 endpoints, POST refusal, no sensitive-field leaks).

## Endpoints

| Module | Staff/Admin | Existing API | New API | Method | Auth | Permission | Status |
|---|---|---|---|---|---|---|---|
| Sign in (staff) | Staff | `/staff/index.php` web form (csrf + `username-input`/`password-input`) | - | POST (form) | none -> session | PIN throttle (web) | Implemented, reused as is |
| Sign in (admin) | Admin | `/index.php` web form (`a_username`/`a_password`) | - | POST (form) | none -> session | OTP admins get `otpRequired` | Implemented, reused as is |
| Session / role check | Both | - | `me.php` | GET | session | any signed-in user | Implemented |
| Module catalog (menus) | Both | tables `basic_st_admin_menu_ui_tb` / `basic_admin_menu_tb` + `admin_staff_authentication_tb` / `authentication_tb` | `modules.php` | GET | session | read live from the web permission tables | Implemented |
| Home | Both | `staff/dashboard.php` | uses `modules.php`, `staff_leave.php`, `admin_overview.php` | GET | session | open to every signed-in staff | Implemented |
| Announcements | Both | HRMS announcements table (scheduled) | `announcements.php` | GET | session | admin: `hrms_announcement_edit.php`; staff: any | Implemented |
| Organization chart | Both | `org_structure.php` / `orgchart.php` | `orgchart.php` (`?parent=`, `?members=&page=`, `?q=`, `?issues=1`) | GET | session | admin: `org_structure.php`; `?issues=1` admin only; staff never receive `staff_id` | Implemented (staff exposure = business decision G) |
| Member photo | Both | - | `photo.php` | GET | session | same as org chart | Implemented |
| CSRF token | Staff, Admin | - | `csrf.php` | GET | session | signed in | Implemented |
| Change PIN | Staff | `staff/account_edit.php` | `pin_change.php` (shared `staff_pin_lib.php`) | POST | session + CSRF header | `account_edit.php`; 5 wrong attempts / 15 min | Implemented, local tests only |
| Pre-Leave options | Staff | `staff/leave_request.php` | `pre_leave_options.php` | GET | session | `leave_request.php` | Implemented, local tests only |
| Pre-Leave review | Staff | `staff/leave_request_more.php` (flag 1) | `pre_leave_preview.php` (shared `staff_leave_lib.php`) | POST (read only) | session + CSRF header | `leave_request.php`; 60 previews/session/hour | Implemented, local tests only |
| Pre-Leave submit | Staff | `staff/leave_request_more.php` (flag 2) | `pre_leave_submit.php` (shared `staff_leave_lib.php`) | POST | session + CSRF header + single-use preview token | `leave_request.php`; 10 submits/staff/hour | Implemented, local tests only |
| My profile | Staff | `staff/profile_update.php` | `staff_profile.php` | GET | session | `profile_update.php` | Implemented (no salary, bank, PAN, Aadhaar, PIN, address) |
| My attendance | Staff | `staff/att_report.php`, lib `staff_attendance.php` | `staff_attendance.php` (`m1`,`m2`, max 62 days) | GET | session | `att_report.php` | Implemented; verified identical to web (staff 10024, 10081, 40065) |
| Leave | Staff | `staff/cancel_request.php`, `leave_request.php`, `defaulter_request.php`, `permission_request.php` | `staff_leave.php` | GET | session | any of those four rights | Implemented, read-only (balance + last 60 days of requests); applying/cancelling stays on web |
| Payslips | Staff | `staff/payslip.php` | `staff_payslips.php` | GET | session | `payslip.php` | Implemented as months list only; amounts deliberately not exposed (sensitive, G) |
| Circulars | Staff | `staff/circular.php` | `staff_circulars.php` | GET | session | `circular.php` | Implemented |
| Dashboard overview | Admin | `dashboard.php` | `admin_overview.php` | GET | session | `dashboard.php` | Implemented |
| Staff directory | Admin | `staff_profile_export.php` | `admin_staff.php` (search, 30/page) | GET | session | `staff_profile_export.php` or `staff_profile_edit.php`; no contact details | Implemented |
| Daily attendance | Admin | `staff_daily_attendance.php` | `admin_attendance.php` (date, type, 25/page) | GET | session | `staff_daily_attendance.php`; honours department restriction | Implemented |
| All other web modules | Both | web page only | none | - | - | - | Not in mobile: opened through "Open in web portal" with the reason (classes C, D, G) |

## Classification of the web menus

| Class | Meaning | Staff (42) | Admin (521; 136 live) |
|---|---|---|---|
| A | Implemented natively | 8 (Pin Change and Pre-Leave added) | 5 |
| B | API exists, screen needed | 0 | 0 |
| C | Needs a new mobile API (not built, listed in `API_REQUIREMENTS.md`) | 23 | 28 (all 521 rows; 28 live) |
| D | Not suitable for mobile (print/PDF, file page missing, upload-heavy) | 6 (incl. Post-Leave Request: form that prints a receipt) | 170 (16 live; 158 point to files that do not exist) |
| G | Business decision or intentionally excluded (payroll, approvals, masters/config, accounts, disabled) | 5 | 318 (87 live) |

Per-row reasons: `STAFF_MENU_AUDIT.md`, `ADMIN_MENU_AUDIT.md`.
