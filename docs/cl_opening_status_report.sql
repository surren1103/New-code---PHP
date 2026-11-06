-- CL opening-balance status report - READ-ONLY (SELECT only). Not a schema change and not a migration; nothing to apply.
-- Which calculation getAvailableLeave() uses for each active employee (staff_attendance.php, cis_cl_baseline(), CIS_CL_OPENING_DATE = 2026-10-25).
-- The monthly credit (minimum_leave, every payroll_start day after 25 Oct 2026) applies to everyone whether or not an opening is entered;
-- "NOT ENTERED" employees count from an opening of 0 until HR enters their actual CL balance at the end of 25 Oct 2026 on the
-- Available CL / EL / OD page.
SET SESSION TRANSACTION READ ONLY;
SET @opening := DATE('2026-10-25');

SELECT x.code, x.policy, x.monthly_cl, x.joined_date, x.opening_cl,
       CASE
         WHEN x.policy IS NULL                      THEN 'NO VALID POLICY (attendance category) - fix the category first'
         WHEN x.monthly_cl = '-1'                   THEN 'unlimited CL - unchanged'
         WHEN x.joiner = 1 AND x.opening_cl <> ''   THEN 'joiner after the opening month - typed opening is IGNORED (check it)'
         WHEN x.joiner = 1                          THEN 'joiner after the opening month - no opening needed'
         WHEN x.opening_cl = ''                     THEN 'NOT ENTERED - counted as 0, monthly credit continues'
         WHEN x.opening_cl NOT REGEXP '^[0-9]{1,3}(\\.[0-9]{1,2})?$' THEN 'INVALID opening value - counted as 0, monthly credit continues'
         ELSE 'opening entered'
       END AS cl_basis
FROM (
  SELECT p.staff_id AS code, b.id AS policy, TRIM(b.minimum_leave) AS monthly_cl, p.joined_date, TRIM(IFNULL(c.comp_cl, '')) AS opening_cl,
         -- joiner = the first accrual month (payroll month starting on payroll_start of the joining calendar month) is after the opening one
         (p.joined_date <> '0000-00-00' AND
          DATE_FORMAT(p.joined_date, '%Y%m') >
          DATE_FORMAT(IF(DAY(@opening) >= (TRIM(b.payroll_start) + 0), @opening, @opening - INTERVAL 1 MONTH), '%Y%m')) AS joiner
  FROM staff_profile_tb p
  LEFT JOIN basic_setup_payroll_tb b ON b.id = NULLIF(TRIM(p.att_category), '') AND b.del = 1
  LEFT JOIN staff_att_cl c ON c.staff_id = CAST(p.id AS CHAR) AND c.del = 1
  WHERE p.del = 1 AND (p.releaving_date = '0000-00-00' OR p.releaving_date > CURDATE())
) x
ORDER BY cl_basis, x.code;
