# Security

STATUS: PRE-PRODUCTION. Security audit of this project (see the end of this file) found no secrets in source; production authentication has not been tested.

- **No database access from the apps.** Everything goes through the HRMS over HTTPS.
- **No credentials in source.** Passwords/PINs are typed by the user, sent once, never persisted or logged. Test credentials are supplied only via `--dart-define` (device tests) or environment variables (`local-test/` scripts) and are not stored in the repository.
- **Session storage.** Only the PHP session id, in `flutter_secure_storage`. Cleared on logout, on `401`, and when a stored session no longer validates.
- **Transport.** Release builds set `usesCleartextTraffic=false`. The cleartext allowance lives only in `android/app/src/debug/AndroidManifest.xml`.
- **Origin override.** `RIT_ORIGIN` is ignored in release builds; release always uses `https://cis.ritchennai.edu.in`.
- **Server is the authority.** Every `mobile_api` endpoint re-checks the session and the existing menu permissions (fail-closed, GET only, prepared statements, `Cache-Control: no-store`). 95 authorization checks passed (13 endpoints x 5 accounts, POST refused, no sensitive field names).
- **Data minimisation.** Staff receive no `staff_id` from the org chart (they get an internal `pid` used for the photo). A staff member's own profile (`staff_profile.php`) returns only their own name, gender, date of birth, joined date, email, mobile, category and assignments. Administrators' staff directory returns name, staff id, designation, department, category and a photo flag only. Nobody receives salary, bank, PAN, Aadhaar, PIN, password or address through the API. Payslips: months only.
- **Write endpoints** (`pin_change.php`; later the leave requests): POST only, staff session with an active account, same page right as the web, per-session CSRF token in `X-CSRF-Token`, JSON body limit, prepared statements, brute-force limit on the current PIN, PIN/passwords never logged, no automatic client retry of a write.
- **Pre-Leave** (`pre_leave_*.php` + `staff_leave_lib.php`, shared with the web handler): the server decides every leave type and recomputes it on submit (client per-date fields are ignored); preview is read only and issues a 10-minute, single-use, session-bound token that any attempt (even a tampered one) burns; the web handler now also requires the page right (403) and a CSRF token; dates, working days and the forenoon cut-off are enforced server-side; submissions are serialised with a named lock (production tables are MyISAM) and a failed submission removes what it created; 10 submissions per staff per hour, 60 previews per session per hour; reasons are stored as data (prepared statements).
- **Output.** Server text is rendered as plain `Text`. Links open only if `https://` or a relative HRMS staff page.
- **Local-TLS test builds.** `*-LOCAL-TLS-TEST-debug.apk` trust one extra throw-away CA (added anchor; validation stays on). Entrypoint `lib/main_local_tls.dart` and `rit_core/lib/local_test_support.dart` are not imported by production entrypoints. They share the application id with the real apps: never distribute them.
- **Release signing.** `key.properties`, `*.jks`, `*.keystore` are git-ignored (`RIT-Mobile/.gitignore`). No release keystore exists: release builds currently use the DEBUG key and are not store-ready (`RELEASE_SIGNING.md`).
- **Backups** disabled (`allowBackup=false`).
- **Known limitations:** no certificate pinning; no root detection; no OTP flow for OTP admins; the HRMS login throttle (5 failures / 5 min / IP) applies; the web `mobile_api` endpoints are unreviewed by a second party.

## `mobile_api/` review (pre-release)
Reviewed every file: session-only authentication, role separation (staff / admin sessions never mix), per-endpoint permission checks that mirror `page_gate.php` (fail-closed), prepared statements for all data (the few interpolated SQL fragments are integers or regex-validated lists), input validation (dates, ranges, node keys, enumerations, query length, array parameters), GET-only (405), `no-store`.
Fixed in this review:
- The role helper now also requires the account to still be active (staff not deleted / not relieved; admin not deleted). Before, only `me.php` and the staff data endpoints did, so an old session of a relieved or removed account could still read announcements, the org chart, photos and admin endpoints. Verified: relieved staff and deleted admin now get 401 everywhere.
- Uncaught errors now return a generic JSON 500 (`server_error`) and are logged server-side only.
- `page` is bounded (max 100000) so OFFSET cannot overflow.
Accepted behaviour: any signed-in staff member can read the org chart and employee photos (business decision, class G); staff `Global` bypass mirrors the web rule.

## Audit result (pre-release)
Searched RIT-Mobile for localhost, 127.0.0.1, 10.0.2.2, 192.168., 172., password, passwd, secret, api_key, token, BEGIN PRIVATE KEY.
- App source (`rit_core/lib`, `rit_*/lib`, Android config): only `10.0.2.2` in the DEBUG manifest comment, UI field names, the sign-in form field `password-input`, and session-token logic. No logging calls (`print`/`debugPrint`) exist.
- Found and fixed: PINs/usernames/absolute scratch paths in `local-test/api_check_https.py` and `api_authz_matrix.py` (git-ignored directory) now come from environment variables; the account name of a limited test admin removed from a report; `RIT_ORIGIN` override disabled for release builds.
- Private keys exist only under `local-test/certs/` (git-ignored, throw-away test CA).
