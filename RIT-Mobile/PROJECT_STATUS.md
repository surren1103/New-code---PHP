# Project status — PRE-PRODUCTION

| Item | Status |
|---|---|
| Shared core `rit_core`, Staff app, Admin app | built; analyze clean; 190 + 1 + 1 tests PASS |
| Sign-in / session / sign-out (local test server) | PASS |
| Staff modules | Home, Profile, Attendance, Leave (read-only), Payslips (months only), Circulars, Change PIN and Pre-Leave Request (native write features, local tests only), Announcements, Organization chart: implemented. Post-Leave and Permission requests: not started (`STAFF_NATIVE_WRITE_FEATURES.md`) |
| Admin modules | Overview, Announcements, Organization chart, Staff directory, Daily attendance: implemented |
| Staff web menu rows | 42: 8 native, 34 not native (23 need a new mobile API, 6 unsuitable for mobile, 5 business decision / excluded) |
| Admin web menu rows | 521 (136 live): 5 native, 516 not native. Live rows: 28 need a new API, 16 unsuitable, 87 business decision. All 521: 28 C, 170 D, 318 G |
| Backend `mobile_api/` | written, tested locally, **uncommitted, NOT DEPLOYED** |
| Production mobile API | NOT DEPLOYED |
| Production Staff login | NOT TESTED |
| Production Admin login | NOT TESTED |
| Release signing | NOT DONE: no keystore; release builds use the debug key (`RELEASE_SIGNING.md`) |
| Signed release validation on production | BLOCKED (production down + no keystore) |
| Push notifications, iOS, OTP admins | not implemented / NOT TESTED |
