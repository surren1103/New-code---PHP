# RIT Staff mobile app: analysis (Phase 1)

Date: 2026-10-07. Scope: STAFF app only. Organization: RIT. No GG Hospital naming exists in the project (searched `RIT-Mobile` and the PHP root; zero matches).

> Location note: these docs live in `RIT-Mobile/docs/`, not in a root `docs/` folder. The web image copies the repository root into the Apache document root; `RIT-Mobile/` is excluded by `.dockerignore`, a root `docs/` would not be, and security notes would then be web-readable.

## 1. Key finding: the app already exists

This is not a greenfield build. The repository already contains a working RIT Staff app. Phase 1 therefore compares the request against what exists.

| Item | Current state (verified) |
|---|---|
| Projects | `rit_core` (shared package), `rit_staff` (thin Android app), `rit_admin` (separate admin app) |
| Android application ID / namespace | `com.rit.staff` (already set; no conflict inside this repo; Play Store uniqueness can only be confirmed at first upload) |
| Launcher label | `RIT-Staff` (request: `RIT Staff`) |
| Version | `1.0.0+1`, in `rit_staff/pubspec.yaml` only |
| State management | Provider + `ChangeNotifier` controllers |
| Secure storage | `flutter_secure_storage` (session id only; cleared on logout, on 401, on invalid session) |
| Network | `http`; one `ApiClient`; HTTPS only in release (`usesCleartextTraffic=false`); `RIT_ORIGIN` override ignored in release; production origin `https://cis.ritchennai.edu.in` compiled in |
| Permissions | `INTERNET` only; `allowBackup=false` |
| Firebase / FCM / biometrics | none in any pubspec, gradle or manifest |
| Tests | `rit_core` 294 pass, `rit_staff` 1 pass; `flutter analyze` clean in both (run today) |
| Signing | `build.gradle.kts` reads `android/key.properties` if present; **no keystore exists**; release builds currently use the DEBUG key |
| Existing artifacts | `RIT-Mobile/dist/` (4 Oct 2026): staff and admin debug and release APK/AAB. They predate the 6 Oct staff changes and are debug-signed. |
| Existing docs | `RIT-Mobile/*.md` (architecture, security, API matrix, release, signing, testing, audits). `PROJECT_STATUS.md` is stale: it says `mobile_api` is not deployed, but it is in production image `91c4ee8`. |

Wording to fix: `rit_staff/pubspec.yaml` and `rit_core/pubspec.yaml` descriptions say "RIT Hospital ..." (not GG, but the request wants plain RIT).

## 2. Backend architecture

PHP (mod_php) HRMS on Kubernetes; MySQL/MariaDB (MyISAM tables, named locks for writes). Authentication is a **PHP session cookie**; there is no token API. The app signs in through the real web form (GET login page for the CSRF field, POST `/staff/index.php`) and carries `PHPSESSID`. Sessions are files on the shared PVC (`/var/www/html/storage/sessions`), so any pod can serve any request. Server is the authorization boundary (`admin_staff_authentication_tb` rights per menu; fail-closed 401/403).

Consequence for the request: "secure token management / refresh tokens" maps to the session cookie. A token API would be new backend work and is **NOT CURRENTLY SUPPORTED BY BACKEND**.

## 3. Available APIs (`mobile_api/`, committed, in production image 91c4ee8)

| Area | Endpoint | Method | Status |
|---|---|---|---|
| Session check / user | `me.php` | GET | exists |
| Menus / permissions | `modules.php` | GET | exists |
| CSRF token | `csrf.php` | GET | exists |
| Profile | `staff_profile.php` | GET | exists (no salary, bank, PAN, Aadhaar, PIN, address) |
| Attendance | `staff_attendance.php` (`m1`,`m2`, max 62 days) | GET | exists; verified equal to web for 3 staff |
| Leave balance and requests | `staff_leave.php` | GET | exists (balance + last 60 days) |
| Pre-Leave | `pre_leave_options.php`, `pre_leave_preview.php`, `pre_leave_submit.php` | GET/POST | exists; server decides leave types; CSRF + single-use preview token; rate limits |
| Post-Leave | `post_leave_options.php`, `post_leave_preview.php`, `post_leave_submit.php` | GET/POST | exists (see `POST_LEAVE_IMPLEMENTATION.md`) |
| Payslips | `staff_payslips.php` | GET | months list only; amounts deliberately not exposed |
| Circulars | `staff_circulars.php` | GET | exists |
| Announcements | `announcements.php` | GET | exists |
| Help | `staff_help.php` | GET | exists (admin-authored text) |
| Org chart / photos | `orgchart.php`, `photo.php` | GET | exists |
| Change PIN | `pin_change.php` | POST | exists |

## 4. Requested features versus backend

| Request | Native screen today | Backend |
|---|---|---|
| Login / logout / session expiry | yes | session cookie (no token API) |
| Forgot password | no | NOT CURRENTLY SUPPORTED BY BACKEND (no reset API) |
| Dashboard (photo, name, ID, dept, designation) | Home screen | partly: `me.php`, `staff_profile.php`, `photo.php` |
| Dashboard: today's in/out/working hours | via attendance | derivable from `staff_attendance.php`; to confirm |
| Profile (view) | yes | supported, read-only |
| Profile edit | no | web only; each edit form needs a mobile write API |
| Reporting manager | not shown | not confirmed in `staff_profile.php`; to verify |
| Attendance (month, history, status) | yes | supported |
| Attendance punch in/out from phone | no | NOT CURRENTLY SUPPORTED BY BACKEND (punches come from devices) |
| Leave balance, history | yes (read-only) | supported |
| Apply leave | yes (Pre-Leave) | supported |
| Cancel leave | no | web only (`cancel_request.php`); needs a new API |
| Leave attachments | no | not confirmed; to verify |
| Post-Leave | yes | supported |
| Notification center (read/unread, count) | no | NOT CURRENTLY SUPPORTED BY BACKEND (no staff API; `save_fcm_token.php` is admin-only) |
| Push (FCM) | no | NOT CURRENTLY SUPPORTED: no Firebase project, no staff token endpoint, no sender |
| Announcements | yes | supported |
| Help | yes (text) | supported; no support-request API, no FAQ API |
| Documents | no | web has `staff_document_download.php` (session-gated); no list API for mobile: needs a new API |
| Payslip amounts / PDF | months list only | amounts NOT exposed by design; PDF NOT CURRENTLY SUPPORTED; needs a business decision |
| Biometric / face attendance | no | NOT CURRENTLY SUPPORTED BY BACKEND (`docs/biometric-integration-plan.md` in Phase 10) |
| Dark theme | to verify | not audited |
| Offline handling | partial (error states with retry) | to verify against the checklist |

## 5. Flows

- **Auth:** GET login page, parse one-time CSRF, POST credentials, receive session cookie, store session id in secure storage, `me.php` validates; 401 clears storage and returns to login. Web throttle (5 failures / 5 min / IP) applies.
- **Attendance:** `staff_attendance.php` computes payroll-cycle totals with the same code as web `att_report.php`.
- **Leave / Post-Leave:** options, then server-side preview (issues a 10-minute single-use token), then submit; the server recomputes every field; limits 10 submits per staff per hour.
- **Profile, announcements, circulars, help:** read-only GETs, plain-text rendering.
- **Notifications, documents, payslip PDF:** no mobile flow.

## 6. Roles and permissions
Per-staff menu rights in `admin_staff_authentication_tb`; `dashboard.php` is open to every signed-in staff member; a `Global` account bypasses. `modules.php` returns only the permitted modules, so the UI never decides access.

## 7. Required backend changes (none done; each needs approval first)
1. Staff notification list / mark-read API (and a staff FCM token endpoint plus a sender) for Phase 7.
2. Documents list + secure download API for Phase 9.
3. Payslip PDF or amounts: business decision first.
4. Cancel-leave write API (optional).
5. Password reset flow (optional; may stay web-only).
6. Biometric/face: see Phase 10 plan.

## 8. Security considerations
HTTPS only in release; session id only in secure storage; no passwords stored or logged; `allowBackup=false`; server fail-closed. Known gaps (from `SECURITY.md`): no certificate pinning, no root detection. Release signing does not exist yet, so current "release" builds are not store-ready. Keystore and passwords must be created by RIT IT and never committed (`.gitignore` already covers `key.properties`, `*.jks`, `*.keystore`).

## 9. Risks and dependencies
- A rewrite to the requested `features/` layout or a different state library would put 295 passing tests at risk for no functional gain.
- Notification, documents and payslip PDF are blocked on backend work in the production PHP app.
- Release signing needs a keystore and password decisions from RIT.
- Production staff login from the app has not been tested on the real domain.
- Play Store needs a privacy policy URL, screenshots and a data-safety declaration (Phase 28).

## 10. Proposed plan (phase-by-phase, existing code kept)
| Phase | Plan |
|---|---|
| 2 | Keep Provider and the current `rit_core` layout; document the choice. Rename label to `RIT Staff`; fix "Hospital" wording. No folder rewrite. |
| 3 | Auth already implemented; review gaps only (forgot password stays web). |
| 4–6 | Dashboard, profile, attendance, leave, Post-Leave exist; verify against the checklist, fix gaps. |
| 7 | Announcements exist; notifications and FCM blocked on backend (document only unless approved). |
| 8 | Help exists; add contact actions only if data exists. |
| 9 | Documents and payslip: blocked on backend and business decisions. |
| 10 | Write `docs/biometric-integration-plan.md`; no implementation. |
| 11–14 | Hardening review; tests for session expiry and API failures; central version doc; signing doc and Gradle already read `key.properties`. |
| 15 | Build AAB; produce a debug-signed AAB only until RIT supplies a keystore. |
