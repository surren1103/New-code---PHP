# RIT Mobile (RIT Staff + RIT Admin)

**STATUS: PRE-PRODUCTION.** The production mobile API is not deployed and no production sign-in has been tested (production is currently down). Do not distribute these builds as a production release.

Native Flutter Android apps for the RIT HRMS. Documents:

| Document | Contents |
|---|---|
| `ARCHITECTURE.md` | layers, authentication, permissions, navigation |
| `API_REQUIREMENTS.md` | endpoints, API gaps (staff / admin) |
| `API_MODULE_MATRIX.md` | per-module API, permission, status |
| `STAFF_MENU_AUDIT.md`, `ADMIN_MENU_AUDIT.md` | every web menu row with class and reason |
| `SECURITY.md`, `TESTING.md` | security model, test results |
| `RELEASE.md`, `RELEASE_SIGNING.md` | build and signing (no release keystore yet) |
| `PROJECT_STATUS.md`, `FINAL_MOBILE_DEVELOPMENT_REPORT.md`, `LOCAL_PRODUCTION_DOMAIN_TEST_REPORT.md` | status and test reports |
| `ORGANIZATION_CHART_MOBILE.md`, `ORGANIZATION_CHART_REPORT.md` | org chart |

```
rit_core/    shared package (API client, auth, models, controllers, all screens)
rit_staff/   RIT Staff  (com.rit.staff)
rit_admin/   RIT Admin  (com.rit.admin)
tools/       menu audit generators (analyze_menus.py, build_catalog.py)
```
Backend: `mobile_api/` at the repository root (read-only JSON, GET only). It must be deployed with the HRMS before the apps work.

## Modules
| App | Implemented in the app | Everything else |
|---|---|---|
| Staff | Home (dashboard), Profile, Attendance, Leave (read-only), Payslips (months only, no amounts), Circulars, Change PIN and Pre-Leave Request (native write features, see `STAFF_NATIVE_WRITE_FEATURES.md`); plus mobile-only Announcements and Organization chart | opens the web portal with the reason |
| Admin | Overview (dashboard), Announcements, Organization chart, Staff directory, Daily attendance | opens the web portal with the reason |

The module list always comes from the server (`modules.php`), which reads the same permission tables as the web. Unimplemented modules stay listed (grouped by the real web categories) and open the web portal.

## Build and run
Requirements: Flutter 3.47.5 / Dart 3.13, Android SDK 36, JDK from Android Studio.
```
cd rit_staff && flutter pub get && flutter run          # production origin (the default)
flutter build apk --release                             # always production origin; see RELEASE.md / RELEASE_SIGNING.md
```
A different origin (`--dart-define=RIT_ORIGIN=...`) is honoured in debug/profile builds only; release builds ignore it.
Local testing is described in `TESTING.md`. The windows hosts file is NOT modified by this project; a local DNS stub was used for testing.
