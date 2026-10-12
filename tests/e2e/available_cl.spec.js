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
  await expect(page.locator('#sample_1 th', { hasText: 'Available CL' })).toBeVisible();
  await expect(page.locator('#sample_1 th', { hasText: 'Opening CL' })).toBeVisible();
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
  await expect(page.locator('.panel-heading', { hasText: 'Available CL / EL / OD' })).toBeVisible();
  for (const w of [1024, 768, 390]) {
    await page.setViewportSize({ width: w, height: 800 });
    await page.waitForTimeout(300);
    const m = await page.evaluate(() => {
      const r = [...document.querySelectorAll('.clel-toolbar > *')].map((e) => e.getBoundingClientRect());
      const overlap = r.some((a, i) => r.some((b, j) => i < j && a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1));
      const panel = document.querySelector('.clel-toolbar').closest('.panel').getBoundingClientRect();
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

// ---------- Category / Staff filter ----------
const CAT = sql('SELECT job_category FROM staff_profile_tb WHERE staff_id="' + FIXTURE_CODE + '" AND del=1 LIMIT 1');
const CAT_COUNT = parseInt(sql(`SELECT COUNT(*) FROM staff_profile_tb WHERE job_category=${CAT} AND del=1 AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00')`), 10);
const pickCategory = (page, id) => page.evaluate((v) => { $('#cl_category').multipleSelect('setSelects', [v]); $('#cl_category').trigger('change'); }, String(id));
const applyFilter = (page) => Promise.all([page.waitForURL(/cat/), page.locator('#clel_filter_go').click()]);
const showing = (page) => page.locator('.clel-meta');

test('filter panel: Category and Staff side by side with the staff list empty until a category is chosen; choosing a category loads its staff', async ({ page }) => {
  await page.setViewportSize({ width: 1366, height: 800 });
  await fresh(page);
  await expect(page.locator('.panel-heading', { hasText: 'Filter' }).first()).toBeVisible();
  await expect(page.locator('#cl_staff_info')).toContainText('Choose a category to list staff');
  expect(await page.locator('#cl_staff option').count()).toBe(0);
  const tops = await page.evaluate(() => ['#cl_category + .ms-parent', '#cl_staff + .ms-parent'].map((s) => Math.round(document.querySelector(s).getBoundingClientRect().top)));
  expect(tops[0]).toBe(tops[1]);                                               // same row on desktop
  await pickCategory(page, CAT);
  await expect.poll(() => page.locator('#cl_staff option').count()).toBe(CAT_COUNT);
  await expect(page.locator('#cl_staff_info')).toContainText(`All ${CAT_COUNT} staff of the chosen category`);
  await page.setViewportSize({ width: 600, height: 800 });                    // narrow: Staff stacks under Category
  await page.waitForTimeout(300);
  const t2 = await page.evaluate(() => ['#cl_category + .ms-parent', '#cl_staff + .ms-parent'].map((s) => Math.round(document.querySelector(s).getBoundingClientRect().top)));
  expect(t2[1]).toBeGreaterThan(t2[0]);
});

test('Go filters the table to the category; paging keeps the filter; the count matches; the selection survives paging under the same filter', async ({ page }) => {
  await fresh(page);
  await pickCategory(page, CAT);
  await expect.poll(() => page.locator('#cl_staff option').count()).toBe(CAT_COUNT);
  await applyFilter(page);
  await expect(showing(page)).toContainText(`of ${CAT_COUNT} entries`);
  await expect(page.locator('#clel_filterinfo')).toContainText('Filter on');
  const inCat = await page.locator('.clel-sel').evaluateAll((els) => els.map((e) => e.value));
  const bad = sql(`SELECT COUNT(*) FROM staff_profile_tb WHERE id IN (${inCat.join(',')}) AND job_category<>${CAT}`);
  expect(bad).toBe('0');
  await page.locator('.clel-sel').nth(1).check();
  if (CAT_COUNT > 50) {
    await page.locator('.pagination a', { hasText: '2' }).first().click();
    await expect(page).toHaveURL(/cat/);                                       // the filter is in the page-2 link
    await expect(showing(page)).toContainText(`of ${CAT_COUNT} entries`);
    await expect(info(page)).toContainText('1 employee(s) selected');        // the tick from page 1 is remembered
  }
});

test('staff filter: one and several staff, the table follows, the choice stays in the drop-down; Reset returns to the unfiltered page', async ({ page }) => {
  await fresh(page);
  await pickCategory(page, CAT);
  await expect.poll(() => page.locator('#cl_staff option').count()).toBe(CAT_COUNT);
  const ids = await page.evaluate(() => [$('#cl_staff option').eq(2).val(), $('#cl_staff option').eq(6).val()]);
  await page.evaluate((v) => { $('#cl_staff').multipleSelect('setSelects', v); $('#cl_staff').trigger('change'); $('#cl_staff').multipleSelect('refresh'); }, ids);
  await applyFilter(page);
  expect((await page.locator('.clel-sel').evaluateAll((els) => els.map((e) => e.value))).sort()).toEqual(ids.slice().sort());
  await expect(showing(page)).toContainText('of 2 entries');
  expect((await page.evaluate(() => $('#cl_staff').multipleSelect('getSelects'))).sort()).toEqual(ids.slice().sort());
  await Promise.all([page.waitForURL((u) => !/cat/.test(u.search)), page.locator('#clel_filter_reset').click()]);
  expect(await page.locator('.clel-sel').count()).toBe(50);                    // back to the default first page
});

test('changing the filter clears the old selection (never carried over, never all-staff); select all matching the filter selects exactly the filter scope', async ({ page }) => {
  await fresh(page);
  await page.locator('.clel-sel').nth(0).check();                              // an unfiltered selection
  await expect(info(page)).toContainText('1 employee(s) selected');
  await pickCategory(page, CAT);
  await expect.poll(() => page.locator('#cl_staff option').count()).toBe(CAT_COUNT);
  await applyFilter(page);
  await expect(info(page)).toContainText('No employee selected');
  await expect(info(page)).toContainText('The filter changed');
  await page.locator('#clel_select_menu').click();
  await expect(page.locator('#clel_sel_all')).toContainText('ignores the filter');
  await page.locator('#clel_sel_filter').click();
  await expect(info(page)).toContainText(`${CAT_COUNT} employee(s) selected`);
  await expect(info(page)).not.toContainText('ALL STAFF');
  const stored = await page.evaluate(() => JSON.parse(sessionStorage.getItem('clel_selection_v1')));
  expect(stored.all).toBe(false);
  expect(Object.keys(stored.ids).length).toBe(CAT_COUNT);
  // the same selection under a different filter is dropped
  await page.goto('/staff_cl_el.php');
  await expect(info(page)).toContainText('No employee selected');
});

test('empty and invalid filters: a clear message, no table of everybody', async ({ page }) => {
  await fresh(page);
  await page.goto('/staff_cl_el.php?cat%5B%5D=999999');
  await expect(page.locator('#clel_filterinfo')).toContainText('Filter not applied');
  await expect(page.locator('#clel_empty')).toContainText('could not be applied');
  expect(await page.locator('.clel-sel').count()).toBe(0);
  await page.goto('/staff_cl_el.php?cat%5B%5D=' + CAT + '&fs%5B%5D=abc');
  await expect(page.locator('#clel_filterinfo')).toContainText('Filter not applied');
  expect(await page.locator('.clel-sel').count()).toBe(0);
  const other = sql(`SELECT id FROM staff_profile_tb WHERE job_category<>${CAT} AND del=1 AND (releaving_date>DATE(NOW()) OR releaving_date='0000-00-00') LIMIT 1`);
  await page.goto(`/staff_cl_el.php?cat%5B%5D=${CAT}&fs%5B%5D=${other}`);
  await expect(page.locator('#clel_filterinfo')).toContainText('None of the selected staff');
  await expect(page.locator('#clel_empty')).toBeVisible();
});

test('clearing one employee under a filter: preview and result stay inside the filter, the page comes back filtered, the previewed employee only', async ({ page }) => {
  const orig = sql(`SELECT concat(id,"|",comp_cl,"|",comp_el,"|",comp_od,"|",updated_dt,"|",updated_ip,"|",updated_by) FROM staff_att_cl WHERE staff_id=(SELECT id FROM staff_profile_tb WHERE staff_id='${FIXTURE_CODE}' AND del=1) AND del=1 LIMIT 1`);
  const [rid, cl, el, od, udt, uip, uby] = orig.split('|');
  const others = sql(`SELECT group_concat(concat(id,":",comp_cl,"/",comp_el,"/",comp_od) order by id) FROM staff_att_cl WHERE id<>${rid}`);
  const maxLog = parseInt(sql('SELECT COALESCE(MAX(id),0) FROM log_tb'), 10);
  try {
    await page.goto('/staff_cl_el.php?cat%5B%5D=' + CAT);
    await page.evaluate(() => sessionStorage.clear()); await page.reload();
    const row = page.locator('tr', { has: page.locator(`td:text-is("${FIXTURE_CODE}")`) });
    await row.locator('.clel-sel').check();
    const reqP = page.waitForRequest((r) => r.method() === 'POST' && /action=preview/.test(r.postData() || ''));
    await page.locator('button.clel-clear[data-type="CL"]').click();
    const body = decodeURIComponent((await reqP).postData());
    expect(body).toContain('f_cat[]=' + CAT);                                    // the filter travels with the preview so the server can check the scope
    await expect(page.locator('#clel_modal')).toBeVisible();
    await expect(page.locator('#clel_modal_title')).toContainText('Clear CL for 1 selected');
    await Promise.all([page.waitForURL('**/staff_cl_el.php**'), page.locator('#clel_confirm_btn').click()]);
    await expect(page).toHaveURL(/cat/);                                         // back on the filtered view
    await expect(page.locator('.alert-success')).toContainText('removed for 1 employee(s)');
    expect(sql(`SELECT concat(comp_cl,"|",comp_el,"|",comp_od) FROM staff_att_cl WHERE id=${rid}`)).toBe(`|${el}|${od}`);
    expect(sql(`SELECT group_concat(concat(id,":",comp_cl,"/",comp_el,"/",comp_od) order by id) FROM staff_att_cl WHERE id<>${rid}`)).toBe(others);
    await expect(info(page)).toContainText('No employee selected');             // the executed operation forgot its selection
  } finally {
    sql(`UPDATE staff_att_cl SET comp_cl='${cl}', comp_el='${el}', comp_od='${od}', updated_dt='${udt}', updated_ip='${uip}', updated_by='${uby}' WHERE id=${rid}`);
    sql(`DELETE FROM log_tb WHERE id>${maxLog} AND log_page LIKE 'staff_cl_el%' AND log_operation LIKE 'Clear%'`);
  }
});

// ---------- Reset to Zero ----------
const resetBtn = (page) => page.locator('#clel_reset_btn');
const rowOf = (page, code) => page.locator('tr', { has: page.locator(`td:text-is("${code}")`) });

test('Reset to Zero: disabled with nothing selected and in all-staff mode; enabled for ticked employees; separate from the Clear buttons', async ({ page }) => {
  await fresh(page);
  await expect(resetBtn(page)).toBeDisabled();
  await expect(resetBtn(page)).toHaveText('Reset to Zero');
  await page.locator('.clel-sel').nth(0).check();
  await expect(resetBtn(page)).toBeEnabled();
  await page.locator('#clel_select_menu').click(); await page.locator('#clel_sel_all').click();
  await expect(info(page)).toContainText('ALL STAFF');
  await expect(resetBtn(page)).toBeDisabled();                                 // never automatic, never all staff
  await expect(resetBtn(page)).toHaveAttribute('title', /not on all staff/);
  await page.locator('#clel_select_menu').click(); await page.locator('#clel_sel_none').click();
  await expect(resetBtn(page)).toBeDisabled();
});

test('Reset to Zero preview: counts, current values, employees that cannot be processed, confirmation needed, Cancel changes nothing', async ({ page }) => {
  const rows0 = sql('SELECT COUNT(*) FROM staff_att_cl');
  const snap = sql('SELECT group_concat(concat(id,":",comp_cl,"/",comp_el,"/",comp_od) order by id) FROM staff_att_cl');
  await fresh(page);
  await rowOf(page, FIXTURE_CODE).locator('.clel-sel').check();
  await rowOf(page, '10001').locator('.clel-sel').check();                    // an employee without an opening-balance record
  const reqP = page.waitForRequest((r) => r.method() === 'POST' && /action=preview_reset/.test(r.postData() || ''));
  await resetBtn(page).click();
  const body = decodeURIComponent((await reqP).postData());
  expect(body).toContain('scope=selected');
  await expect(page.locator('#clel_reset_modal')).toBeVisible();
  await expect(page.locator('#clel_reset_text')).toContainText('2');
  await expect(page.locator('#clel_reset_text')).toContainText('cannot be processed');
  await expect(page.locator('#clel_reset_rows')).toContainText(FIXTURE_CODE);
  await expect(page.locator('#clel_reset_norec')).toBeVisible();
  await expect(page.locator('#clel_reset_norec_list')).toContainText('10001');
  await expect(page.locator('#clel_reset_confirm_btn')).toBeDisabled();        // explicit confirmation first
  await page.locator('#clel_reset_ack').check();
  await expect(page.locator('#clel_reset_confirm_btn')).toBeEnabled();
  await page.locator('#clel_reset_modal button', { hasText: 'Cancel' }).click();
  expect(sql('SELECT COUNT(*) FROM staff_att_cl')).toBe(rows0);
  expect(sql('SELECT group_concat(concat(id,":",comp_cl,"/",comp_el,"/",comp_od) order by id) FROM staff_att_cl')).toBe(snap);
});

test('Reset to Zero under a filter: confirm sets 0/0/0 for the ticked employee only, creates no record, keeps the filter and forgets the selection; then restored', async ({ page }) => {
  const orig = sql(`SELECT concat(id,"|",comp_cl,"|",comp_el,"|",comp_od,"|",updated_dt,"|",updated_ip,"|",updated_by) FROM staff_att_cl WHERE staff_id=(SELECT id FROM staff_profile_tb WHERE staff_id='${FIXTURE_CODE}' AND del=1) AND del=1 LIMIT 1`);
  const [rid, cl, el, od, udt, uip, uby] = orig.split('|');
  const others = sql(`SELECT group_concat(concat(id,":",comp_cl,"/",comp_el,"/",comp_od) order by id) FROM staff_att_cl WHERE id<>${rid}`);
  const rows0 = sql('SELECT COUNT(*) FROM staff_att_cl');
  const hist0 = sql('SELECT concat((SELECT COUNT(*) FROM att_leave_request_more),"/",(SELECT COUNT(*) FROM att_defaulter_more),"/",(SELECT COUNT(*) FROM staff_payroll_tb))');
  const maxLog = parseInt(sql('SELECT COALESCE(MAX(id),0) FROM log_tb'), 10);
  try {
    await page.goto('/staff_cl_el.php?cat%5B%5D=' + CAT);
    await page.evaluate(() => sessionStorage.clear()); await page.reload();
    await rowOf(page, FIXTURE_CODE).locator('.clel-sel').check();
    const reqP = page.waitForRequest((r) => r.method() === 'POST' && /action=preview_reset/.test(r.postData() || ''));
    await resetBtn(page).click();
    expect(decodeURIComponent((await reqP).postData())).toContain('f_cat[]=' + CAT);   // the filter travels with the preview
    await expect(page.locator('#clel_reset_title')).toContainText('for 1 employee');
    await expect(page.locator('#clel_reset_rows')).toContainText(cl);
    await page.locator('#clel_reset_ack').check();
    await Promise.all([page.waitForURL('**/staff_cl_el.php**'), page.locator('#clel_reset_confirm_btn').click()]);
    await expect(page).toHaveURL(/cat/);
    await expect(page.locator('.alert-success')).toContainText('set to 0 for 1 employee(s)');
    expect(sql(`SELECT concat(comp_cl,"|",comp_el,"|",comp_od) FROM staff_att_cl WHERE id=${rid}`)).toBe('0|0|0');
    expect(sql(`SELECT group_concat(concat(id,":",comp_cl,"/",comp_el,"/",comp_od) order by id) FROM staff_att_cl WHERE id<>${rid}`)).toBe(others);
    expect(sql('SELECT COUNT(*) FROM staff_att_cl')).toBe(rows0);
    expect(sql('SELECT concat((SELECT COUNT(*) FROM att_leave_request_more),"/",(SELECT COUNT(*) FROM att_defaulter_more),"/",(SELECT COUNT(*) FROM staff_payroll_tb))')).toBe(hist0);
    const row2 = rowOf(page, FIXTURE_CODE);
    await expect(row2.locator('input[name="comp_cl[]"]')).toHaveValue('0');
    await expect(row2.locator('input[name="comp_el[]"]')).toHaveValue('0');
    await expect(info(page)).toContainText('No employee selected');
    // the Clear buttons are a different action: blanking CL on the zeroed balance leaves EL and OD at 0
    await row2.locator('.clel-sel').check();
    await page.locator('button.clel-clear[data-type="CL"]').click();
    await expect(page.locator('#clel_modal')).toBeVisible();
    await page.locator('#clel_modal button', { hasText: 'Cancel' }).click();
  } finally {
    sql(`UPDATE staff_att_cl SET comp_cl='${cl}', comp_el='${el}', comp_od='${od}', updated_dt='${udt}', updated_ip='${uip}', updated_by='${uby}' WHERE id=${rid}`);
    sql(`DELETE FROM log_tb WHERE id>${maxLog} AND log_page LIKE 'staff_cl_el%' AND log_operation LIKE 'Reset%'`);
  }
});
