# Organization chart report

1. **Existing implementation.** Web: `org_structure.php` (launcher, admin menu 49), `org_chart_config.php` (admin menu 48, edits levels and "reports to" lines), `orgchart.php` (builds JSON from `web_positions_level` + `web_positions_dlevel`, renders with `js/jit.js` Spacetree; optional employee lists from `staff_profile_tb` + `staff_designation_tb`).
2. **Why it was not working.** The configuration page could not load, so no hierarchy could ever be saved; the chart page also broke when nothing was configured.
3. **Exact root cause.** `org_chart_config.php` line 55: a corrupted, half-deleted `UPDATE` statement (a stray `...` and an unterminated string) caused `PHP Parse error: syntax error, unexpected token "="` → HTTP 500. Present since the first commit. Reproduced in a test container and in the server error log. Secondary: `orgchart.php` printed `var json = ;` when `web_positions_dlevel` is empty (it is empty in the local database).
4. **Files involved.** `org_chart_config.php`, `orgchart.php`, `org_structure.php`, `js/jit.js`.
5. **Tables.** `web_positions_level`, `web_positions_dlevel`, `staff_dept_master`, `staff_desg_master`, `staff_profile_tb`, `staff_designation_tb`.
6. **Query problems.** `orgchart.php` selects employees with `releaving_date < today` (already-relieved staff included, future-relieving staff excluded) – reported, not changed. The `$dept_search` fragment mixes `AND`/`OR` without parentheses but is unused.
7. **Fixes performed (commit `f4e8263`).** Repaired the statement as `UPDATE web_positions_dlevel SET del="0", updated_dt, updated_ip, updated_by WHERE level_id=… AND del=1` (the surviving lines and the table's columns make this the only consistent reading); added an "empty structure" guard in `orgchart.php`.
8. **Mobile implementation.** See `ORGANIZATION_CHART_MOBILE.md`.
9. **Permission model.** Admin: `org_structure.php` menu right (or Global). Staff: reduced fields.
10. **Tests performed / 11. results.** Config page: 500 before, loads after; save, edit and soft-delete verified in a disposable DB copy. 32 API scenarios, controller and widget tests, device integration tests – all passed (see the final report). **Browser rendering of the Spacetree chart was not independently confirmed by me.**
12. **Remaining data-quality issues.** The real local database has **no organization structure configured**, so no real hierarchy problems could be listed. The `?issues=1` endpoint reports orphans, duplicates, cycles, self-parents and unknown ids for any database it is run against.
