# Organization chart (mobile)

Data: `web_positions_level` / `web_positions_dlevel` (node key `departmentId___designationId`, `level_head` = parent key), people from `staff_profile_tb` + `staff_designation_tb` (current academic assignment), names from `staff_dept_master` / `staff_desg_master`.

Rules: active people are `del=1` with `releaving_date = 0000-00-00 or > today`. (The legacy web chart uses `< today`, which is wrong; reported, not changed.)

Endpoints: roots, `?parent=`, `?members=&page=`, `?q=`, `?issues=1` (admin). Orphans, duplicates, cycles and self-parents are never repaired silently: orphans/cycle members are not shown as roots and are listed by `?issues=1` with the exact keys.

Permissions: staff – name/designation/department/photo; admin (needs the `org_structure.php` menu right) – plus staff ID.

Tests: 32 PHP scenarios (all passed on a disposable DB copy), 8 controller tests, 7 widget tests, device integration test.
Limitations: the web chart's browser rendering was not independently confirmed; no real hierarchy is configured in the local database; large-hierarchy behaviour tested with 250 children under one node.
