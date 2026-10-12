// Staff Attendance "Reports Month" (teaching_staff_att_report.php) - report generation loop.
// Local only: a PHP server on a disposable *_test database (see playwright.config.js). Production is never contacted.
//
// The page lists every eligible staff member as <input name="s_staff[]"> and the browser then asks
// teaching_staff_att_report_more.php for one staff member at a time. To keep the suite fast the tests keep only the first N
// inputs (E2E_STAFF, default 10) in the page the server sent; set E2E_FULL=1 to run every eligible employee instead.
// Expected counts are always taken from the page itself - nothing here hard-codes a staff count.
const { test, expect } = require('@playwright/test');

const BASE = process.env.E2E_BASE;
const SID = process.env.E2E_SID;
const FULL = !!process.env.E2E_FULL;
const SUBSET = parseInt(process.env.E2E_STAFF || '10', 10);
const ENDPOINT = '**/teaching_staff_att_report_more.php*';
const CATEGORY_NAME = 'RIT - Academic';
const FROM = '26-08-2026';
const TO = '25-09-2026';
// local staff whose policy leaves yearly EL blank, who has an opening-balance row and joined within the last year (the former TypeError case)
const BLANK_EL_STAFF_PK = process.env.E2E_BLANK_EL_PK || '1701';

test.beforeEach(async ({ context }) => {
  await context.addCookies([{ name: 'PHPSESSID', value: SID, domain: '127.0.0.1', path: '/' }]);
});

/** Opens the report form, fills it like a user and submits. `keep(ids)` chooses which employees stay in the generated page. */
async function generate(page, { rtype = 'Overall', keep } = {}) {
  await page.route('**/teaching_staff_att_report.php', async (route) => {
    if (route.request().method() !== 'POST' || FULL && !keep) return route.continue();
    const res = await route.fetch();
    let html = await res.text();
    const inputs = html.match(/<input type="hidden" name="s_staff\[\]" value="[^"]*" \/>/g) || [];
    const wanted = keep ? keep(inputs.map((x) => x.match(/value="([^"]*)"/)[1])) : inputs.slice(0, SUBSET).map((x) => x.match(/value="([^"]*)"/)[1]);
    for (const x of inputs) {
      const id = x.match(/value="([^"]*)"/)[1];
      if (!wanted.includes(id)) html = html.replace(x, '');
    }
    await route.fulfill({ response: res, body: html });
  });
  await page.goto('/teaching_staff_att_report.php');
  await page.evaluate(({ rtype, FROM, TO, CATEGORY_NAME }) => {
    const sel = document.getElementById('search_category');
    for (const o of sel.options) o.selected = (o.text.trim() === CATEGORY_NAME);
    document.querySelectorAll('input[name=report_type]').forEach((r) => { r.checked = (r.value === rtype); });
    document.getElementById('from_date').value = FROM;
    document.getElementById('to_date').value = TO;
  }, { rtype, FROM, TO, CATEGORY_NAME });
  await Promise.all([
    page.waitForResponse((r) => r.url().includes('/teaching_staff_att_report.php') && r.request().method() === 'POST'),
    page.evaluate(() => document.querySelector('button[name=Submit][value=Generate]').click()), // the bootstrap theme overlays the button, so click it in the page
  ]);
  await page.waitForSelector('#fmonth', { state: 'attached' }); // only the generated page has it
}

const staffInputs = (page) => page.locator('input[name="s_staff[]"]');
/** rows the endpoint added to the report: first cell is the entry number, plus the attendance and summary cells (Overall has fewer cells than Monthly) */
const reportRowCounters = (page) => page.evaluate(() => Array.from(document.querySelectorAll('table#payroll tr')).filter((tr) => tr.cells.length > 8 && /^\d+$/.test(tr.cells[0].textContent.trim())).map((tr) => tr.cells[0].textContent.trim()));

function watch(page) {
  const seen = { consoleErrors: [], pageErrors: [], endpoint: [] };
  page.on('console', (m) => { if (m.type() === 'error' && !/Failed to load resource/.test(m.text())) seen.consoleErrors.push(m.text()); });
  page.on('pageerror', (e) => seen.pageErrors.push(e.message));
  page.on('response', (r) => {
    if (r.url().includes('teaching_staff_att_report_more.php')) {
      const u = new URL(r.url());
      seen.endpoint.push({ id: u.searchParams.get('id'), status: r.status(), type: r.headers()['content-type'] });
    }
  });
  return seen;
}

for (const rtype of ['Overall', 'Monthly']) {
  test(`A/F: successful generation (${rtype}) - every employee processed, completion shown, no 500, no JS error`, async ({ page }) => {
    const seen = watch(page);
    await generate(page, { rtype });
    const expected = await staffInputs(page).count();
    expect(expected).toBeGreaterThan(0);
    await expect(page.locator('#att_report_span')).toBeVisible({ timeout: FULL ? 1100000 : 100000 });
    await expect(page.locator('#gen-container')).toBeHidden();
    await expect(page.locator('#gen-incomplete')).toBeHidden();
    await expect(page.locator('#gen-error')).toBeHidden();
    const rows = await reportRowCounters(page);
    expect(rows.length).toBe(expected);
    expect(new Set(rows).size).toBe(expected); // no entry twice
    // every generated row lines up with the header (the Over All rows used to have one month cell too few for a cross-month range)
    const shape = await page.evaluate(() => {
      const head = Array.from(document.querySelectorAll('table#payroll tr')).find((tr) => tr.querySelector('th') && tr.cells.length > 10);
      const row = Array.from(document.querySelectorAll('table#payroll tr')).find((tr) => tr.cells.length > 8 && /^\d+$/.test(tr.cells[0].textContent.trim()));
      return { headerCells: head ? head.cells.length : -1, rowCells: row ? row.cells.length : -2 };
    });
    expect(shape.rowCells, 'row cells vs header cells').toBe(shape.headerCells);
    expect(seen.endpoint.length).toBe(expected);
    expect(seen.endpoint.filter((e) => e.status !== 200)).toEqual([]);
    expect(seen.endpoint.every((e) => /json|html|text/.test(e.type || ''))).toBeTruthy();
    expect(seen.consoleErrors).toEqual([]);
    expect(seen.pageErrors).toEqual([]);
  });
}

test('B: blank yearly EL employee does not break the endpoint and the report continues to later employees', async ({ page, request }) => {
  // direct call for the employee that used to crash getAvailableLeave() with "Unsupported operand types: string - null"
  const url = `/teaching_staff_att_report_more.php?fmonth=${Date.UTC(2026, 7, 26) / 1000}&tmonth=${Date.UTC(2026, 8, 25) / 1000}&rtype=Overall&id=0&s_staff=${BLANK_EL_STAFF_PK}&flag=1`;
  const res = await request.get(url, { headers: { Cookie: `PHPSESSID=${SID}` } });
  expect(res.status(), 'HTTP status for the blank-yearly-EL employee').toBe(200);
  const body = await res.text();
  expect(body).not.toMatch(/Fatal error|Uncaught|TypeError/);
  expect(JSON.parse(body)[0]).toContain('<tr>');

  // and inside the real page, with that employee in the middle of the list
  const seen = watch(page);
  await generate(page, { keep: (ids) => { const rest = ids.filter((x) => x !== BLANK_EL_STAFF_PK); return [...rest.slice(0, 3), BLANK_EL_STAFF_PK, ...rest.slice(3, 6)]; } });
  const expected = await staffInputs(page).count();
  await expect(page.locator('#att_report_span')).toBeVisible({ timeout: 100000 });
  expect((await reportRowCounters(page)).length).toBe(expected);
  expect(seen.endpoint.filter((e) => e.status !== 200)).toEqual([]);
});

test('C: HTTP 500 on one request - failed entry and status are shown, counter stays accurate, completion is NOT claimed', async ({ page }) => {
  let failAt = null;
  await page.route(ENDPOINT, (route) => {
    const id = new URL(route.request().url()).searchParams.get('id');
    if (id === '3') { failAt = id; return route.fulfill({ status: 500, contentType: 'text/html', body: 'Fatal error: Uncaught TypeError in /var/www/html/secret/path.php:391 password=hunter2' }); }
    return route.continue();
  });
  await generate(page);
  const total = await staffInputs(page).count();
  expect(total).toBeGreaterThan(4);
  await expect(page.locator('#gen-error')).toBeVisible({ timeout: 60000 });
  await expect(page.locator('#gen-error')).toContainText('Entry 4 of ' + total);
  await expect(page.locator('#gen-error')).toContainText('HTTP error 500');
  await expect(page.locator('#gen-error')).toContainText('NOT complete');
  await expect(page.locator('#gen-text')).toHaveText('3 of ' + total + ' Generated...');
  await expect(page.locator('#generated_last_id')).toBeVisible();
  await expect(page.locator('#gen-skip')).toBeVisible();
  await expect(page.locator('#att_report_span')).toBeHidden();
  await expect(page.locator('#gen-container')).toBeVisible();
  // no server internals reach the user
  const shown = await page.locator('#gen-error').innerText();
  expect(shown).not.toMatch(/secret|path\.php|hunter2|TypeError|\/var\/www/);
  expect(failAt).toBe('3');
  expect((await reportRowCounters(page)).length).toBe(3);
});

test('D: HTTP 200 with invalid JSON is handled visibly and the counter stays accurate', async ({ page }) => {
  await page.route(ENDPOINT, (route) => {
    const id = new URL(route.request().url()).searchParams.get('id');
    if (id === '2') return route.fulfill({ status: 200, contentType: 'text/html', body: '<b>Warning</b>: something<br>{"broken":' });
    return route.continue();
  });
  const seen = watch(page);
  await generate(page);
  const total = await staffInputs(page).count();
  await expect(page.locator('#gen-error')).toBeVisible({ timeout: 60000 });
  await expect(page.locator('#gen-error')).toContainText('Entry 3 of ' + total);
  await expect(page.locator('#gen-error')).toContainText('unreadable');
  await expect(page.locator('#gen-text')).toHaveText('2 of ' + total + ' Generated...');
  await expect(page.locator('#att_report_span')).toBeHidden();
  expect(seen.pageErrors, 'an unhandled JavaScript exception must not be the way this failure is reported').toEqual([]);
});

test('E: transient failure then Retry - resumes at the failed entry, no entry is duplicated, report completes', async ({ page }) => {
  const calls = {};
  await page.route(ENDPOINT, (route) => {
    const id = new URL(route.request().url()).searchParams.get('id');
    calls[id] = (calls[id] || 0) + 1;
    if (id === '4' && calls[id] === 1) return route.fulfill({ status: 500, contentType: 'text/html', body: 'temporary' });
    return route.continue();
  });
  await generate(page);
  const total = await staffInputs(page).count();
  await expect(page.locator('#gen-error')).toBeVisible({ timeout: 60000 });
  await expect(page.locator('#gen-text')).toHaveText('4 of ' + total + ' Generated...');
  // a double click must not send the entry twice
  await page.locator('#generated_last_id').dblclick();
  await expect(page.locator('#att_report_span')).toBeVisible({ timeout: 100000 });
  const rows = await reportRowCounters(page);
  expect(rows.length).toBe(total);
  expect(new Set(rows).size).toBe(total);
  expect(calls['4']).toBe(2); // failed once, retried once
  await expect(page.locator('#gen-incomplete')).toBeHidden();
});

test('Skip: only on an explicit click, and the finished report is marked INCOMPLETE', async ({ page }) => {
  await page.route(ENDPOINT, (route) => {
    const id = new URL(route.request().url()).searchParams.get('id');
    if (id === '1') return route.fulfill({ status: 500, contentType: 'text/html', body: 'x' });
    return route.continue();
  });
  await generate(page);
  const total = await staffInputs(page).count();
  await expect(page.locator('#gen-error')).toBeVisible({ timeout: 60000 });
  await expect(page.locator('#att_report_span')).toBeHidden(); // nothing is silently skipped
  await page.locator('#gen-skip').click();
  await expect(page.locator('#att_report_span')).toBeVisible({ timeout: 100000 });
  await expect(page.locator('#gen-incomplete')).toContainText('INCOMPLETE REPORT');
  await expect(page.locator('#gen-incomplete')).toContainText('entry 2 of ' + total);
  expect((await reportRowCounters(page)).length).toBe(total - 1);
});

test('request timeout is reported like any other failure (no silent stop)', async ({ page }) => {
  await page.route(ENDPOINT, (route) => {
    const id = new URL(route.request().url()).searchParams.get('id');
    if (id === '1') return route.abort('connectionfailed');
    return route.continue();
  });
  await generate(page);
  await expect(page.locator('#gen-error')).toBeVisible({ timeout: 60000 });
  await expect(page.locator('#gen-error')).toContainText('Entry 2 of');
  await expect(page.locator('#att_report_span')).toBeHidden();
});
