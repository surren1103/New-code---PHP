# Testing

STATUS: PRE-PRODUCTION. Everything below ran against a local copy of the HRMS (disposable `*_test` database). Production was not contacted.

## Results (latest run)
| Check | Result |
|---|---|
| `flutter analyze` rit_core / rit_staff / rit_admin | PASS (no issues) |
| `flutter test` rit_core | PASS, 190 tests (unit + widget, incl. small-screen/keyboard layouts; 38 are Pre-Leave) |
| `flutter test` rit_staff / rit_admin | PASS, 1 smoke test each (production configuration, login screen) |
| API authorization matrix (13 endpoints x 5 accounts + POST 405 + leak checks) | PASS, 95 checks, 0 failed |
| Relieved staff / deleted admin session after sign-in (4 and 3 endpoints) | PASS (401 everywhere; data restored) |
| Malformed input (array params, huge page, bad enums) | PASS (4xx or empty page, never 500) |
| Release build with `--dart-define=RIT_ORIGIN=...` | PASS (override ignored; production host only) |
| Pre-Leave phases A-E (shared library, web security/regression, mobile API, real Flutter client, web-vs-mobile equivalence) | PASS (see `STAFF_NATIVE_WRITE_FEATURES.md`; scripts in `local-test/`) |
| `flutter test` rit_core | PASS, 190 tests (152 + 38 Pre-Leave) |
| Attendance API vs web `att_report.php` | PASS, 31/31 days, identical totals (staff 10024, 10081, 40065) |
| Leave API vs web dashboard | PASS (balance 11, on-duty 5, pending request) |
| Emulator, local TLS on the production hostname: staff `flow` (sign-in, every native module, logout, restart keeps session) | PASS |
| Emulator: admin `menu_global` (Global admin sees all 136 live modules) | PASS |
| Earlier emulator runs: staff/admin `flow`, `data`, `menu_more`/`menu_limited`, `empty`, `down` | PASS |
| Admin sign-in with OTP | NOT TESTED |
| Physical devices; all of 320/360/375/390/412 dp on the emulator | NOT TESTED (widget tests cover small screens) |
| iOS | NOT TESTED |
| Production sign-in, production API | NOT TESTED / BLOCKED (production down, API not deployed) |

## Commands
```
cd rit_core  && flutter analyze && flutter test
cd rit_staff && flutter analyze && flutter test
cd rit_admin && flutter analyze && flutter test
```
Device/integration tests (`integration_test/local_scenarios_test.dart`, modes `flow|data|menu_more|menu_limited|menu_global|empty|down|shots`) need a local HRMS reachable on the production hostname with the test CA:
```
flutter test integration_test/local_scenarios_test.dart -d <device> --dart-define=MODE=flow \
  --dart-define=LOCAL_CA_PEM_B64=<base64 of the local test CA> \
  --dart-define=RIT_TEST_ID=<id> --dart-define=RIT_TEST_SECRET=<secret>
```
Credentials are never stored in the repository. The HRMS throttles sign-in (5 failures / 5 minutes / IP): each run makes one deliberate wrong-PIN attempt, so wait a few minutes between runs.

## Local test architecture (not part of the project's deliverable)
Docker container with the HRMS copy + MySQL test DB behind an nginx TLS proxy using a throw-away CA; a DNS stub (`local-test/dns_stub.py`, git-ignored) resolves `cis.ritchennai.edu.in` to 127.0.0.1 and the emulator runs with `-dns-server 127.0.0.1`. The Windows hosts file is NOT modified (not elevated); no hosts change is required. `local-test/api_authz_matrix.py` and `api_check_https.py` read test accounts from `RIT_TEST_*` environment variables.
