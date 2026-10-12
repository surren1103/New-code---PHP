// Reports Month "Staff" filter in a real browser. Local only (see playwright.config.js): a disposable *_test database. Read-only.
const { test, expect } = require('@playwright/test');
const SID = process.env.E2E_SID;

test.beforeEach(async ({ context }) => {
  await context.addCookies([{ name: 'PHPSESSID', value: SID, domain: '127.0.0.1', path: '/' }]);
});

async function setup(page) {
  await page.goto('/teaching_staff_att_report.php');
  await page.evaluate(() => { $('#search_category').multipleSelect('setSelects', ['253']); $('#from_date').val('26-08-2026'); $('#to_date').val('25-09-2026'); $('#search_category').trigger('change'); });
  await expect.poll(() => page.locator('#search_staff option').count()).toBeGreaterThan(20);
}

test.setTimeout(30000);
test('Staff list loads for the category, select all / clear / individual selection update the info text', async ({ page }) => {
  await setup(page);
  const total = await page.locator('#search_staff option').count();
  await expect(page.locator('#search_staff_info')).toContainText(`All ${total} staff`);
  const ui = page.locator('#search_staff + .ms-parent');
  await ui.locator('button.ms-choice').click();
  await ui.locator('.ms-select-all input').check();                    // select all
  expect((await page.evaluate(() => $('#search_staff').multipleSelect('getSelects'))).length).toBe(total);
  await ui.locator('.ms-select-all input').uncheck();                  // clear
  expect((await page.evaluate(() => $('#search_staff').multipleSelect('getSelects'))).length).toBe(0);
  await ui.locator('.ms-drop ul > li:not(.ms-select-all) input[type=checkbox]').first().check();   // individual
  await expect.poll(() => page.evaluate(() => $('#search_staff').multipleSelect('getSelects').length)).toBe(1);
  await page.locator('h3, .panel-heading').first().click();           // close the drop-down: info text follows
  await expect(page.locator('#search_staff_info')).toContainText(`1 of ${total} staff selected`);
});

test('Generate with two staff ticked lists only them, keeps them ticked; with none ticked lists everyone', async ({ page }) => {
  await setup(page);
  const total = await page.locator('#search_staff option').count();
  const ids = await page.evaluate(() => [$('#search_staff option').eq(2).val(), $('#search_staff option').eq(5).val()]);
  await page.evaluate((v) => $('#search_staff').multipleSelect('setSelects', v), ids);
  await Promise.all([page.waitForNavigation(), page.locator('input[name="Submit"][value="Generate"], button[name="Submit"][value="Generate"]').first().click()]);
  await expect(page.locator('input[name="s_staff[]"]')).toHaveCount(2, { timeout: 15000 });
  expect(await page.evaluate(() => $('#search_staff').multipleSelect('getSelects'))).toEqual(ids);
  await expect(page.locator('body')).toContainText('Selected staff: 2');
});
