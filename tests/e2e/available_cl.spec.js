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

// ---------- selection state: individual rows, header checkbox, pagination, all-staff transition ----------
const fresh = async (page, url = '/staff_cl_el.php') => { await page.goto('/staff_cl_el.php'); await page.evaluate(() => sessionStorage.clear()); await page.goto(url); };
const info = (page) => page.locator('#clel_selinfo');

test('individual rows: select, deselect, three at once; header checkbox is checked / indeterminate / unchecked', async ({ page }) => {
  await fresh(page);
  const boxes = page.locator('.clel-sel');
  const hdr = page.locator('#clel_check_page');
  await boxes.nth(0).check(); await expect(info(page)).toContainText('1 employee(s) selected');
  expect(await hdr.evaluate((e) => e.indeterminate)).toBe(true);
  await boxes.nth(0).uncheck(); await expect(info(page)).toContainText('No employee selected');
  expect(await hdr.evaluate((e) => e.indeterminate)).toBe(false);
  await boxes.nth(1).check(); await boxes.nth(4).check(); await boxes.nth(7).check();
  await expect(info(page)).toContainText('3 employee(s) selected');
  const n = await boxes.count();
  await hdr.check(); await expect(info(page)).toContainText(`${n} employee(s) selected`); await expect(hdr).toBeChecked();
  expect(await hdr.evaluate((e) => e.indeterminate)).toBe(false);
  await hdr.uncheck(); await expect(info(page)).toContainText('No employee selected');
  // clicking the cell around the checkbox toggles it too
  await page.locator('td.clel-selcell').nth(2).click({ position: { x: 2, y: 2 } });
  await expect(boxes.nth(2)).toBeChecked();
});

test('selection survives page changes: ids from several pages are kept without duplicates; this-page adds only the current page; Clear selection empties everything', async ({ page }) => {
  await fresh(page);
  const code1 = await page.locator('.clel-sel').nth(0).inputValue();
  await page.locator('.clel-sel').nth(0).check();
  await page.goto('/staff_cl_el.php?page=2');
  const code2 = await page.locator('.clel-sel').nth(3).inputValue();
  await expect(page.locator('.clel-sel').nth(0)).not.toBeChecked();
  await expect(info(page)).toContainText('1 employee(s) selected');          // the page-1 selection is still counted
  await page.locator('.clel-sel').nth(3).check();
  await page.locator('.clel-sel').nth(3).uncheck(); await page.locator('.clel-sel').nth(3).check();   // toggling never duplicates
  await expect(info(page)).toContainText('2 employee(s) selected');
  await expect(info(page)).toContainText('on other pages');
  await page.goto('/staff_cl_el.php');                                        // back to page 1: the earlier tick is still ticked
  await expect(page.locator('.clel-sel').nth(0)).toBeChecked();
  const stored = await page.evaluate(() => JSON.parse(sessionStorage.getItem('clel_selection_v1')));
  expect(Object.keys(stored.ids).sort()).toEqual([code1, code2].sort());
  expect(stored.all).toBe(false);
  await page.locator('#clel_select_menu').click(); await page.locator('#clel_sel_page').click();
  const onPage = await page.locator('.clel-sel').count();
  await expect(info(page)).toContainText(`${onPage + 1} employee(s) selected`);   // this page (code1 included) + the one kept from page 2
  await page.locator('#clel_select_menu').click(); await page.locator('#clel_sel_none').click();
  await expect(info(page)).toContainText('No employee selected');
  await page.goto('/staff_cl_el.php?page=2');
  await expect(page.locator('.clel-sel').nth(3)).not.toBeChecked();          // nothing left on the other page either
});

test('all-staff mode is separate and visibly different; rows are not locked; a click ends it with a notice and never expands the selection', async ({ page }) => {
  await fresh(page);
  await page.locator('.clel-sel').nth(0).check();
  await page.locator('#clel_select_menu').click(); await page.locator('#clel_sel_all').click();
  await expect(info(page)).toContainText('ALL STAFF');
  await expect(info(page)).toHaveClass(/alert-danger/);
  expect(await page.evaluate(() => JSON.parse(sessionStorage.getItem('clel_selection_v1')).ids)).toEqual({});   // all-staff mode does not carry individual ids
  await expect(page.locator('.clel-sel').nth(0)).toBeEnabled();                // the old page disabled every row here, so individual selection was impossible
  await page.goto('/staff_cl_el.php?page=3');                                  // all-staff mode survives a page change, still clearly shown
  await expect(info(page)).toContainText('ALL STAFF');
  await page.locator('.clel-sel').nth(2).click();
  await expect(info(page)).toContainText('All-staff mode ended');
  await expect(info(page)).not.toContainText('ALL STAFF');
  await expect(info(page)).toContainText('No employee selected');
  await page.locator('.clel-sel').nth(2).check();
  await expect(info(page)).toContainText('1 employee(s) selected');
  await expect(info(page)).toHaveClass(/alert-success/);
});

test('the preview request carries exactly the selected ids; an empty selection sends nothing and the server refuses a hand-made one', async ({ page }) => {
  await fresh(page);
  const a = await page.locator('.clel-sel').nth(0).inputValue(), b = await page.locator('.clel-sel').nth(5).inputValue();
  await page.locator('.clel-sel').nth(0).check(); await page.locator('.clel-sel').nth(5).check();
  const reqP = page.waitForRequest((r) => r.method() === 'POST' && /action=preview/.test(r.postData() || ''));
  await page.locator('button.clel-clear[data-type="OD"]').click();
  const body = decodeURIComponent((await reqP).postData()).replace(/\+/g, ' ');
  const sent = body.split('&').filter((p) => p.startsWith('staff[]=')).map((p) => p.slice(8)).sort();
  expect(sent).toEqual([a, b].sort());
  expect(body).toContain('scope=selected'); expect(body).toContain('leave_type=OD');
  await page.locator('#clel_modal button', { hasText: 'Cancel' }).click();
  await page.locator('#clel_select_menu').click(); await page.locator('#clel_sel_none').click();
  await expect(page.locator('button.clel-clear[data-type="OD"]')).toBeDisabled();
  const csrf = await page.evaluate(() => document.querySelector('input[name=csrf_token]').value);
  const r = await page.request.post('/staff_cl_el.php', { form: { csrf_token: csrf, action: 'preview', leave_type: 'OD', scope: 'selected' } });
  expect(r.status()).toBe(422);
  expect((await r.json()).ok).toBe(false);
});

test('layout: toolbar in one row at desktop width, wraps without overlap on narrow screens, the table never pushes the page sideways', async ({ page }) => {
  await page.setViewportSize({ width: 1366, height: 800 });
  await fresh(page);
  await page.waitForTimeout(1500);
  const tops = await page.locator('.clel-toolbar > *').evaluateAll((els) => els.map((e) => Math.round(e.getBoundingClientRect().top)));
  expect(new Set(tops).size).toBe(1);                                          // Select Staff, Clear CL/EL/OD and Refresh share a row
  await expect(page.locator('.panel-heading')).toContainText('Available CL / EL / OD');
  for (const w of [1024, 768, 390]) {
    await page.setViewportSize({ width: w, height: 800 });
    await page.waitForTimeout(300);
    const m = await page.evaluate(() => {
      const r = [...document.querySelectorAll('.clel-toolbar > *')].map((e) => e.getBoundingClientRect());
      const overlap = r.some((a, i) => r.some((b, j) => i < j && a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1));
      const panel = document.querySelector('.panel').getBoundingClientRect();
      return { overlap, scrollW: document.documentElement.scrollWidth, innerW: window.innerWidth, outside: r.some((e) => e.right > panel.right + 1 || e.left < panel.left - 1) };
    });
    expect(m.overlap, 'toolbar overlap at ' + w).toBe(false);
    expect(m.outside, 'toolbar outside the panel at ' + w).toBe(false);
    expect(m.scrollW, 'page scrolls sideways at ' + w).toBeLessThanOrEqual(m.innerW + 1);
  }
  await page.setViewportSize({ width: 1366, height: 800 });
  await page.locator('#clel_select_menu').click();
  await expect(page.locator('#clel_sel_page')).toBeVisible();
  await page.mouse.click(700, 120);
  await expect(page.locator('#clel_sel_page')).toBeHidden();                   // opens and closes
  await page.screenshot({ path: 'shots/clel_after.png' });
});
