# Project status

Last reviewed: 2026-10-07. Only facts confirmed from the repository or by a harmless unauthenticated request are stated here. Anything not confirmed is marked.

| Item | Status |
|---|---|
| Shared core `rit_core`, Staff app, Admin app | built; `flutter analyze` clean; `rit_core` 294 tests, `rit_staff` 1, `rit_admin` 1 (2026-10-07, staff and core re-run) |
| Staff modules (native) | Home, Profile, Attendance, Leave (read-only), Payslips (months only), Circulars, Change PIN, Pre-Leave Request, Post-Leave Request, Announcements, Help, Organization chart |
| Admin modules (native) | Overview, Announcements, Organization chart, Staff directory, Daily attendance |
| Staff web menu rows | 42 audited (`STAFF_MENU_AUDIT.md`); counts there predate Post-Leave and Help becoming native |
| Admin web menu rows | 521 audited (`ADMIN_MENU_AUDIT.md`) |
| Backend `mobile_api/` | **committed** (`fd8c727`, `8fbd9a0`, `91c4ee8`; 27 files) and **present in production image `91c4ee8`**. An unauthenticated `GET https://cis.ritchennai.edu.in/mobile_api/me.php` returns HTTP 401 JSON `unauthenticated` (checked 2026-10-07), so the endpoint is served in production. |
| Production Staff sign-in from the app | not confirmed in this document (needs a real staff account) |
| Production Admin sign-in from the app | not confirmed; OTP admins not supported |
| Release signing | **NOT DONE**: no release keystore; release builds use the debug key (`docs/android-signing.md`). Not Play Store ready. |
| Existing APK/AAB in `dist/` | stale (4 Oct 2026, before Help and attendance changes, debug-signed); git-ignored |
| Not implemented | push notifications / notification centre, mobile documents, payslip amounts and PDF, biometric or face attendance, forgot password, mobile leave cancellation, iOS |

Older statements in other documents that say the API is "not deployed" or "uncommitted" (for example `FINAL_MOBILE_DEVELOPMENT_REPORT.md`, `API_MODULE_MATRIX.md`, `SECURITY.md`, `RELEASE.md`) describe the earlier pre-production state and have not yet been reviewed line by line.
