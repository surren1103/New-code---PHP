# Local production-domain test report

Production (`cis.ritchennai.edu.in`) is DOWN and was never contacted for testing, changed or deployed to. The apps keep the production URLs. Nothing here shows that production works; `mobile_api/` is not deployed there.

| # | Item | Status | Notes |
|---|---|---|---|
| 1 | Windows hosts-file mapping of the production hostname | BLOCKED | Hosts file not writable (shell not elevated). Needed line: `127.0.0.1 cis.ritchennai.edu.in`. Replaced by a local DNS stub (`local-test/dns_stub.py`) and the emulator started with `-dns-server 127.0.0.1` (the emulator ignores the Windows hosts file anyway) |
| 2 | Public DNS not modified | PASS | Nothing changed |
| 3 | Local HRMS (copy, disposable `*_test` DB) serving the production hostname | PASS | Docker container behind an nginx TLS proxy |
| 4 | HTTPS on the production hostname | PASS | Local CA, trusted only in test entrypoints / test builds (`LOCAL_CA_PEM_B64`) |
| 5 | Flutter production URL unchanged | PASS | `AppConfig` still points at production |
| 6 | No insecure certificate bypass in production code | PASS | Release builds are HTTPS-only; the CA trust code is not exported and only in `main_local_tls.dart` |
| 7 | Web staff login from the local server | PASS | Headless Chrome loaded it |
| 8 | Web org chart | PASS | 4 nodes rendered |
| 9 | API authorization matrix | PASS | 95 checks, 0 failed |
| 10 | Staff sign-in (wrong PIN, right PIN, lockout shown, restart keeps session, logout clears it) | PASS | Emulator `flow` run (final build, staff 10024) |
| 11 | Admin sign-in (Global and limited) | PASS | Emulator `flow`/`menu_*` runs |
| 12 | Staff modules: profile, attendance, leave, payslips, circulars, announcements, org chart | PASS | Emulator `data`/`flow` runs. Attendance equals the web page for staff 10024, 10081, 40065 (0 mismatches over 31 days; totals identical) |
| 13 | Admin modules: overview, staff directory, daily attendance, announcements, org chart | PASS | Emulator `data` run |
| 14 | Module list per account | PASS | Staff 10024: 12 of 42; Global admin: 136 of 136; a limited admin account: 82 of 136 |
| 15 | Empty state and server-down state | PASS | `empty` and `down` modes |
| 16 | OTP-protected admin sign-in | NOT TESTED | Shows an `otpRequired` message; no OTP account in the test DB |
| 17 | Screen sizes 320/360/375/390/412 | PARTIAL | Widget tests cover small screens and the keyboard; emulator screenshots reviewed at the emulator size only. Physical devices NOT TESTED |
| 18 | Release build against production | NOT TESTED | Production is down and the API is undeployed; the release APKs reach the login screen only |
| 19 | iOS | NOT TESTED | No macOS toolchain |
| 20 | Real push notifications | NOT TESTED / not implemented | Deliberately not faked; announcements are pulled |
