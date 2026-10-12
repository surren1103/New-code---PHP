// Available CL / EL / OD admin page (staff_cl_el.php) in a real browser. Local only (see playwright.config.js): a disposable *_test database.
// Selection controls, disabled Clear buttons with nothing selected, the server-built confirmation, the typed all-staff phrase.
// Only ONE employee is actually cleared (fixture employee 10024, CL), and the original opening balances are restored afterwards.
// The all-staff path is exercised up to the refusal; it is never executed.
const { test, expect } = require('@playwright/test');
const { execFileSync } = require('child_process');

const SID = process.env.E2E_SID;
const MYSQL = process.env.MYSQL_BIN || 'C:\\xampp\\mysql\\bin\\mysql.exe';
const DB = process.env.DB_NAME || 'cisapp_notif_test';
if (!/_test$/.test(DB)) throw new Error('refusing to run against ' + DB);
const sql = (q) => execFileSync(MYSQL, ['-u', process.env.DB_USER || 'root', DB, '-N', '-B', '-e', q], { encoding: 'utf8' }).trim();
const FIXTURE_CODE = '10024';

test.beforeEach(async ({ context }) => {
  await context.addCookies([{ name: 'PHPSESSID', value: SID, domain: '127.0.0.1', path: '/' }]);
});

const clearBtn = (page, t) => page.locator(`button.clel-clear[data-type="${t}"]`);

test('nothing selected: the three Clear buttons are disabled and the page says so', async ({ page }) => {
  await page.goto('/staff_cl_el.php');
  await page.evaluate(() => sessionStorage.clear());
  await page.reload();
  for (const t of ['CL', 'EL', 'OD']) await expect(clearBtn(page, t)).toBeDisabled();
  await expect(page.locator('#clel_selinfo')).toContainText('No employee selected');
  await expect(page.locator('th', { hasText: 'Available CL' })).toBeVisible();
  await expect(page.locator('th', { hasText: 'Opening CL' })).toBeVisible();
});

test('single, multiple, whole page, explicit all staff, clear selection - with accurate counts', async ({ page }) => {
  await page.goto('/staff_cl_el.php');
  await page.evaluate(() => sessionStorage.clear());
  await page.reload();
  const boxes = page.locator('.clel-sel');
  const onPage = await boxes.count();
  expect(onPage).toBeGreaterThan(2);
  await boxes.nth(0).check();
  await expect(page.locator('#clel_selinfo')).toContainText('1 employee(s) selected');
  await expect(clearBtn(page, 'CL')).toBeEnabled();
  await boxes.nth(1).check();
  await expect(page.locator('#clel_selinfo')).toContainText('2 employee(s) selected');
  await boxes.nth(0).uncheck();
  await boxes.nth(1).uncheck();
  await expect(clearBtn(page, 'EL')).toBeDisabled();

  await page.locator('#clel_select_menu').click();
  await page.locator('#clel_sel_page').click();
  await expect(page.locator('#clel_selinfo')).toContainText(`${onPage} employee(s) selected`);
  await expect(page.locator('#clel_check_page')).toBeChecked();

  // the page selection is not the same thing as "all staff": the second one is explicit and names the system-wide total
  const total = parseInt((await page.locator('#clel_sel_all').innerText()).match(/\((\d+) employees\)/)[1], 10);
  await page.locator('#clel_select_menu').click();
  await page.locator('#clel_sel_all').click();
  await expect(page.locator('#clel_selinfo')).toContainText('ALL STAFF');
  await expect(page.locator('#clel_selinfo')).toContainText(String(total));
  expect(total).toBeGreaterThanOrEqual(onPage);

  await page.locator('#clel_select_menu').click();
  await page.locator('#clel_sel_none').click();
  await expect(page.locator('#clel_selinfo')).toContainText('No employee selected');
  await expect(clearBtn(page, 'OD')).toBeDisabled();
});

test('all-staff clear needs the typed phrase: a wrong phrase is blocked in the browser, Cancel changes nothing', async ({ page }) => {
  const before = sql('SELECT group_concat(concat(id,":",comp_cl,"/",comp_el,"/",comp_od) order by id) FROM staff_att_cl');
  await page.goto('/staff_cl_el.php');
  await page.evaluate(() => sessionStorage.clear());
  await page.reload();
  await page.locator('#clel_select_menu').click();
  await page.locator('#clel_sel_all').click();
  await clearBtn(page, 'CL').click();
  await expect(page.locator('#clel_modal')).toBeVisible();
  await expect(page.locator('#clel_modal_title')).toContainText('Clear CL for');
  await expect(page.locator('#clel_modal_text')).toContainText('Leave applications, attendance records and leave history are not changed');
  await expect(page.locator('#clel_modal_all')).toBeVisible();
  let alertText = '';
  page.on('dialog', async (d) => { alertText = d.message(); await d.dismiss(); });
  await page.locator('#clel_all_text').fill('clear all staff');
  await page.locator('#clel_confirm_btn').click();
  await expect.poll(() => alertText).toContain('CLEAR ALL STAFF');
  await page.locator('#clel_modal button', { hasText: 'Cancel' }).click();
  expect(sql('SELECT group_concat(concat(id,":",comp_cl,"/",comp_el,"/",comp_od) order by id) FROM staff_att_cl')).toBe(before);
});

test('one employee: preview shows the current value, confirm clears only CL, the page refreshes with the result; then restored', async ({ page }) => {
  const orig = sql(`SELECT concat(id,"|",comp_cl,"|",comp_el,"|",comp_od,"|",updated_dt,"|",updated_ip,"|",updated_by) FROM staff_att_cl WHERE staff_id=(SELECT id FROM staff_profile_tb WHERE staff_id='${FIXTURE_CODE}' AND del=1) AND del=1 LIMIT 1`);
  expect(orig).not.toBe('');
  const [rid, cl, el, od, udt, uip, uby] = orig.split('|');
  const maxLog = parseInt(sql('SELECT COALESCE(MAX(id),0) FROM log_tb'), 10);
  try {
    await page.goto('/staff_cl_el.php');
    await page.evaluate(() => sessionStorage.clear());
    await page.reload();
    const row = page.locator('tr', { has: page.locator(`td:text-is("${FIXTURE_CODE}")`) });
    await row.locator('.clel-sel').check();
    await clearBtn(page, 'CL').click();
    await expect(page.locator('#clel_modal')).toBeVisible();
    await expect(page.locator('#clel_modal_title')).toContainText('Clear CL for 1 selected');
    await expect(page.locator('#clel_modal_rows')).toContainText(FIXTURE_CODE);
    await expect(page.locator('#clel_modal_rows')).toContainText(cl);
    await expect(page.locator('#clel_modal_all')).toBeHidden();
    await Promise.all([page.waitForURL('**/staff_cl_el.php**'), page.locator('#clel_confirm_btn').click()]);
    await expect(page.locator('.alert-success')).toContainText('removed for 1 employee(s)');
    expect(sql(`SELECT concat(comp_cl,"|",comp_el,"|",comp_od) FROM staff_att_cl WHERE id=${rid}`)).toBe(`|${el}|${od}`);
    const row2 = page.locator('tr', { has: page.locator(`td:text-is("${FIXTURE_CODE}")`) });
    await expect(row2.locator('input[name="comp_cl[]"]')).toHaveValue('');
    await expect(row2.locator('input[name="comp_el[]"]')).toHaveValue(el);
    await expect(row2.locator('.clel-bal').first()).not.toHaveText('');   // the balance is still calculated and shown
  } finally {
    // put the row back exactly as it was (values AND the who/when stamp) and remove the audit row this test caused
    sql(`UPDATE staff_att_cl SET comp_cl='${cl}', comp_el='${el}', comp_od='${od}', updated_dt='${udt}', updated_ip='${uip}', updated_by='${uby}' WHERE id=${rid}`);
    sql(`DELETE FROM log_tb WHERE id>${maxLog} AND log_page LIKE 'staff_cl_el%' AND log_operation LIKE 'Clear%'`);
  }
});
