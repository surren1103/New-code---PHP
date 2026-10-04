# Architecture

STATUS: PRE-PRODUCTION (production API not deployed).

```
Flutter UI (rit_core/lib/src/ui)
   ↓ Provider + ChangeNotifier controllers (rit_core/lib/src/state)
Repositories (rit_core/lib/src/data/repositories.dart)
   ↓
ApiClient (rit_core/lib/src/data/api_client.dart)  ── session cookie in secure storage
   ↓ HTTPS
Existing RIT HRMS (PHP)  ──  login forms + read-only /mobile_api/*.php  ──  existing database
```

The apps never talk to a database. The HRMS remains the source of truth and the authorisation boundary.

## Projects
| Project | Role |
|---|---|
| `rit_core/` | shared Flutter package: config, errors, models, API client, repositories, controllers, theme, all screens |
| `rit_staff/` | thin Android app `com.rit.staff` ("RIT Staff"): `main.dart` + manifest + signing |
| `rit_admin/` | thin Android app `com.rit.admin` ("RIT Admin"): same code with `AppRole.admin` |

Two independent installable apps, one code base. State management: **Provider** only (`ChangeNotifier`).

## Authentication
The HRMS authenticates with a PHP session cookie; there is no token API. The apps sign in exactly like the browser: `GET` the login page (one-time CSRF field), `POST` the same form fields (staff `username-input`/`password-input`; admin `a_username`/`a_password`), and keep only `PHPSESSID` in `flutter_secure_storage`. The PIN/password is sent once and never stored or logged. After the redirect the client calls `/mobile_api/me.php` and refuses the session if the identity is not the app's role. `401` clears the session and returns to the login screen. Logout calls the web logout and clears local storage even when offline. Admin accounts with OTP get an `otpRequired` message (not supported).

## Authorisation and permissions
The server is authoritative; the UI is not the security boundary.
- Staff: `admin_staff_authentication_tb` (`staff_id`, `menu_id` of `basic_st_admin_menu_ui_tb`, `authentication=1`). Rows with `del=2` are hidden from the web nav but still gated. `dashboard.php` is open to every signed-in staff member.
- Admin: `authentication_tb` (`user_id`, `menu_id` of `basic_admin_menu_tb`); `Global` bypasses. An unknown page is denied.
- Every endpoint answers 401 without a session, 403 for the wrong role or a missing right (fail-closed). Matrix: 95 checks, 0 failures.

## Navigation and modules
Bottom tabs: Home / Modules / Announcements (hidden if the account cannot read them) / Account.
`modules.php` returns the modules the user may open, grouped by the real web menu categories (no invented categories), each with `title`, `page`, `native`, `class`, `reason`. A module with a native screen is pushed as a route; any other shows a "Web portal" sheet with the reason and an "Open in web portal" button. Search filters the list.

| App | Native screens (endpoint) |
|---|---|
| Staff | Home (`modules`, `staff_leave`, `announcements`), Profile (`staff_profile`), Attendance (`staff_attendance`), Leave (`staff_leave`), Payslips (`staff_payslips`), Circulars (`staff_circulars`), Announcements, Organization chart |
| Admin | Overview (`admin_overview`), Staff directory (`admin_staff`), Daily attendance (`admin_attendance`), Announcements, Organization chart |

Per-session controllers (`Loader<T>`, `PagedController<T>`, attendance controllers) live in `ScopeHolder`/`AppScope`, created after sign-in and disposed on sign-out. Every module screen has loading, empty, error, unauthorised and retry states.

## Announcements
`announcements.php`: active, published, in-window (scheduled) announcements, IST clock, max 20; links re-validated.

## Organization chart
Built from `web_positions_level` / `web_positions_dlevel` (node key `department___designation`, `level_head` = parent key), loaded lazily (roots, `?parent=`, `?members=&page=`, `?q=`). Hierarchy problems are reported by `?issues=1` (admin only) rather than silently repaired. Staff receive no `staff_id`. Showing the chart to staff is a business decision (class G).

## Attendance, leave, payslips, circulars
- Attendance: same payroll-cycle logic and totals as web `att_report.php`; verified identical for 3 staff (31/31 days).
- Leave: balances and own requests (last 60 days) read-only; applying/cancelling stays on the web.
- Payslips: list of completed months only; no amounts (sensitive).
- Circulars: general circular list with read flag.

## Configuration
Production origin `https://cis.ritchennai.edu.in` is the compiled default. `--dart-define=RIT_ORIGIN` is honoured only when not a release build (`dart.vm.product`). Release builds are HTTPS-only (`usesCleartextTraffic=false`); only the debug manifest allows cleartext. No local IP/hostname is in release configuration.
