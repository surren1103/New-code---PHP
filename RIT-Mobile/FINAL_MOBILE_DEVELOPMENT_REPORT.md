# Final mobile development report

**STATUS: PRE-PRODUCTION.** Production mobile API: NOT DEPLOYED. Production Staff login: NOT TESTED. Production Admin login: NOT TESTED. Production signed release validation: BLOCKED (production is down and no release keystore exists). Nothing here claims production readiness. Not committed, not pushed, not deployed.

## 1. Module counts
TOTAL STAFF WEB MODULES: 42 / STAFF MOBILE IMPLEMENTED: 8 (Dashboard, Profile, Attendance, Leave read-only, Payslip months, Circulars, Change PIN, Pre-Leave; plus 2 mobile-only: Announcements, Organization chart) / STAFF MOBILE EXCLUDED: 34
TOTAL ADMIN WEB MODULES: 521 (136 live) / ADMIN MOBILE IMPLEMENTED: 5 / ADMIN MOBILE EXCLUDED: 516

| | Staff (42) | Admin (521, 136 live) |
|---|---|---|
| A implemented | 8 | 5 |
| C needs a new mobile API | **23** | 28 (all 28 live) |
| D unsuitable for mobile | **6** | 170 (16 live; 158 rows point to missing files) |
| G business decision / intentionally excluded | 5 | 318 (87 live) |

Correction found during this audit: earlier figures for staff were C=25, D=5. The analyzer did not read a page's companion `.js` or the endpoints it calls; after fixing `tools/analyze_menus.py`, Pre-Leave Request and Post-Leave Request were found to be write forms that print a receipt, so they moved from C to D (23 / 7). The admin totals did not change (the fix changed the reason text of 4 disabled/other rows only). Every row, including all excluded ones, is in `STAFF_MENU_AUDIT.md` / `ADMIN_MENU_AUDIT.md` with its reason; no row was removed and the web menu was not touched.

## 2. Implemented modules
- Staff: Home (dashboard), Profile, Attendance, Leave (read-only), Payslips (months only, no amounts), Circulars, Announcements, Organization chart.
- Admin: Overview (dashboard), Announcements, Organization chart, Staff directory, Daily attendance.

## 3. Excluded modules and API gaps
- Staff: 23 API gaps (profile data entry 7, lecture class 2, attendance schedule 1, library 3, UG/student reports 2, planning 2, exam 3, affidavits 2, help 1); 7 unsuitable; 6 excluded (Pin Change, and others; reasons in the audit).
- Admin live: 28 API gaps (Dashboard 1, Staff 12, Staff Att. 13, Circular 1, Info 1); 16 unsuitable; 87 business decision (payroll/salary, approvals, masters/config/accounts/permissions).
- Excluded modules open the web portal in the app with the reason. Payroll amounts are never exposed.

## 4. Tests
| Check | Status |
|---|---|
| `flutter analyze` rit_core, rit_staff, rit_admin | PASS |
| `flutter test` rit_core | PASS (135) |
| `flutter test` rit_staff, rit_admin | PASS (1 smoke each) |
| API authorization matrix, 13 endpoints x 5 accounts | PASS (95/95) |
| Attendance API vs web | PASS (31/31 days, 3 staff) |
| Emulator, local TLS: staff flow; admin Global menu; earlier data/empty/down/limited modes | PASS |
| Admin OTP sign-in | NOT TESTED |
| Physical device; every screen size 320-412 | NOT TESTED |
| iOS | NOT TESTED |
| Production sign-in / API | NOT TESTED / BLOCKED |

## 5. Security audit (RIT-Mobile searched for localhost, 127.0.0.1, 10.0.2.2, 192.168., 172., password, passwd, secret, api_key, token, private keys)
- App source and release configuration: PASS. No hardcoded credentials, no logging calls, `10.0.2.2` only in a debug-manifest comment, release `usesCleartextTraffic=false`. Release libapp contains the production hostname, no `LOCAL_CA`/local-TLS code; its one "localhost" string is a Flutter framework symbol.
- FIXED: test PINs, usernames and absolute scratch paths in `local-test/api_check_https.py` and `api_authz_matrix.py` (git-ignored dir) replaced by `RIT_TEST_*` environment variables; a test account name removed from a report; `RIT_ORIGIN` override now ignored in release builds (`rit_core/lib/src/core/config.dart`).
- `mobile_api/` review fixes: accounts that are relieved/deleted after sign-in now get 401 on every endpoint (previously only some); uncaught errors return a generic JSON 500; `page` bounded. Re-verified: authorization matrix 95/95, revoked-account checks, malformed-input checks, release build ignores `RIT_ORIGIN` (override string absent from the binary).
- Private keys exist only in `local-test/certs/` (git-ignored, throw-away CA). `.env`, `*.pem`, `*.key`, `*.sql`, `*.dump`, `key.properties`, `*.jks`, `*.keystore` are ignored.
- Open items: no certificate pinning, no root detection, `mobile_api/` not independently reviewed.

## 6. Builds (`dist/`, git-ignored, `SHA256SUMS.txt` for 8 files)
| Artifact | Status |
|---|---|
| rit-staff-debug.apk, rit-admin-debug.apk | READY (development) |
| rit-staff-release.apk / .aab, rit-admin-release.apk / .aab | built, signed with the DEBUG key: NOT store-ready |
| rit-*-LOCAL-TLS-TEST-debug.apk | TEST ONLY: trust a local test CA; share the app id; never distribute (`dist/README_TEST_ARTIFACTS.txt`) |

Release artifacts were rebuilt after the config hardening above.

## 7. Signing
Release keystore: NOT PRESENT. No fake keystore or password was created. `key.properties.example` added for each app; `RELEASE_SIGNING.md` lists what is required. Signed release validation: BLOCKED.

## 8. Local testing architecture
Disposable copy of the HRMS and a `*_test` database in Docker, nginx TLS proxy with a throw-away CA, a DNS stub resolving `cis.ritchennai.edu.in` to 127.0.0.1, Android emulator with `-dns-server 127.0.0.1`. Windows hosts file: NOT MODIFIED (not elevated), local DNS stub used; no hosts change is needed by the project. Production was never contacted or modified.

## 9. Temporary infrastructure cleanup
Stopped: container `cis-local-tls` (removed), container `cis-notif-test` (stopped, kept so tests can be re-run), `dns_stub.py`, the Android emulator started with `-dns-server`. Not touched: `cis-pristine`, `cis-portal`, `cis-hrms-23`, `cis-phpmyadmin` and all other containers. The disposable database `cisapp_notif_test` on the local MySQL was left in place (data, not a service). Source and test artifacts kept.

## 10. Next production steps
1. Review the `mobile_api/` code; commit the mobile release (list in the hand-off message).
2. When production is available: deploy the HRMS release plus `mobile_api/` (NOT DONE).
3. Create the real keystores, build signed AABs (`RELEASE_SIGNING.md`).
4. Test Staff and Admin sign-in and each module on production with real accounts (limited and Global), including an OTP admin.
5. Decide the business questions (staff org chart, payslip amounts, write modules) before building more APIs for the 23 + 28 gaps.

## Branding Change

- Staff: RIT-Staff
- Admin: RIT-Admin
- Locations changed:
  - `rit_core/lib/src/core/config.dart`: `AppConfig.appName` (one source for the shared UI). This changes the MaterialApp title, the login screen heading and version line, the Home app bar, the Account/About card (`RIT-Staff v1.0.0` / `RIT-Admin v1.0.0`), the HTTP `User-Agent` prefix and the "This account cannot be used in ..." message.
  - `rit_staff/android/app/src/main/AndroidManifest.xml`: `android:label` "RIT HRMS" -> "RIT-Staff" (launcher name).
  - `rit_admin/android/app/src/main/AndroidManifest.xml`: `android:label` "RIT HRMS" -> "RIT-Admin" (launcher name).
  - Tests that assert the names: `rit_core/test/widget_test.dart`, `rit_staff/test/app_smoke_test.dart`, `rit_admin/test/app_smoke_test.dart`.
  - Deliberately NOT changed: package/application IDs (`com.rit.staff`, `com.rit.admin`), API URLs, authentication, module names and permissions, the About subtitle "Connected to RIT HRMS" (names the backend system, not the app), backend PHP, documentation, menu-audit tools, production configuration.
- Tests: `flutter analyze` clean in rit_core, rit_staff and rit_admin; rit_core 190/190, rit_staff 1/1, rit_admin 1/1 pass. Both debug APKs were built with `RIT_ORIGIN=http://10.0.2.2:8099`, installed on the emulator and launched.
- Result: the Staff app shows RIT-Staff (header, About card, launcher label); the Admin app shows RIT-Admin (login screen, header after local sign-in, About card, launcher label). Both About cards report the local origin `http://10.0.2.2:8099`; the production default in `config.dart` is unchanged and no new endpoint was added. Nothing committed, pushed or deployed.
